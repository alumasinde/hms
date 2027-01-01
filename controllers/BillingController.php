<?php
// controllers/BillingController.php

class BillingController extends Controller
{
    private $invoiceModel;
    private $paymentModel;
    private $serviceModel;
    private $patientModel;

    public function __construct()
    {
        $this->invoiceModel = new Invoice();
        $this->paymentModel = new Payment();
        $this->serviceModel = new Service();
        $this->patientModel = new Patient();
    }

    public function middleware()
    {
        $billing = ['perm:manage_billing'];
        return [
            'list'          => $billing,
            'create'        => $billing,
            'store'         => $billing,
            'views'         => $billing,
            'pay'           => $billing,
            'receipt'       => $billing,
            'cancel'        => ['perm:cancel_invoice'],
            'services'      => $billing,
            'storeService'  => $billing,
            'updateService' => $billing,
            'payments'      => $billing,
            'stkPush'       => $billing,
            'mpesaStatus'   => $billing,
            'invoicePdf'    => $billing
        ];
    }

    /**
     * Download the invoice as a PDF (requires dompdf via composer install).
     */
    public function invoicePdf($id)
    {
        $id = validateId($id, 'billing/list');
        $invoice = $this->invoiceModel->getWithDetails($id);
        if (!$invoice) {
            Session::flash('error', 'Invoice not found');
            $this->redirect('billing/list');
            return;
        }

        try {
            $html = Pdf::renderView('pdf.invoice', [
                'invoice' => $invoice,
                'items' => $this->invoiceModel->getItems($id),
                'payments' => $this->invoiceModel->getPayments($id),
                'facility' => [
                    'name' => setting('facility_name', APP_NAME ?? 'Hospital'),
                    'phone' => setting('facility_phone', ''),
                    'email' => setting('facility_email', ''),
                    'address' => setting('facility_address', ''),
                ],
            ]);
            Pdf::render($html, 'invoice-' . $invoice->invoice_no . '.pdf');
        } catch (Exception $e) {
            Session::flash('error', 'PDF failed: ' . $e->getMessage());
            $this->redirect('billing/views/' . $id);
        }
    }

    /**
     * Send an M-Pesa STK push to the payer's phone for this invoice.
     */
    public function stkPush($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('billing/list');
        }
        $id = validateId($id, 'billing/list');
        $invoice = $this->invoiceModel->find($id);

        if (!$invoice || in_array($invoice->status, ['paid', 'cancelled', 'waived'])) {
            Session::flash('error', 'Invoice cannot accept payments');
            $this->redirect('billing/list');
            return;
        }
        if (!Mpesa::isConfigured()) {
            Session::flash('error', 'M-Pesa Daraja is not configured (see docs/integrations.md)');
            $this->redirect('billing/views/' . $id);
            return;
        }

        $phone = trim($_POST['phone'] ?? '');
        $amount = (float)($_POST['amount'] ?? $invoice->balance);
        if ($phone === '' || $amount <= 0 || $amount > (float)$invoice->balance + 0.001) {
            Session::flash('error', 'A phone number and a valid amount are required');
            $this->redirect('billing/views/' . $id);
            return;
        }

        try {
            Mpesa::stkPush($id, $phone, $amount, $_SESSION['organization_id'], Auth::id());
            Session::flash('success', 'STK push sent. The payer will see a phone prompt.');
        } catch (Exception $e) {
            Session::flash('error', 'STK push failed: ' . $e->getMessage());
        }
        $this->redirect('billing/views/' . $id);
    }

    /**
     * Poll a pending STK transaction and settle it if Daraja confirms.
     * Used when the public callback URL cannot reach this server.
     */
    public function mpesaStatus($txnId)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('billing/list');
        }
        $txnId = validateId($txnId, 'billing/list');
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT * FROM mpesa_transactions WHERE id = :i");
        $stmt->execute(['i' => $txnId]);
        $txn = $stmt->fetch();
        if (!$txn) {
            Session::flash('error', 'Unknown transaction');
            $this->redirect('billing/list');
            return;
        }

        if ($txn->status === 'pending') {
            try {
                $q = Mpesa::stkQuery($txn->checkout_request_id);
                if ((string)($q['ResultCode'] ?? '') === '0') {
                    Mpesa::handleCallback(['Body' => ['stkCallback' => [
                        'CheckoutRequestID' => $txn->checkout_request_id,
                        'ResultCode' => 0,
                        'ResultDesc' => $q['ResultDesc'] ?? 'Success',
                        'CallbackMetadata' => ['Item' => []],
                    ]]]);
                    Session::flash('success', 'Payment confirmed and applied to the invoice');
                } else {
                    Session::flash('error', 'Still pending: ' . ($q['ResultDesc'] ?? 'awaiting customer'));
                }
            } catch (Exception $e) {
                Session::flash('error', 'Status check failed: ' . $e->getMessage());
            }
        } else {
            Session::flash('info', 'Transaction is already ' . $txn->status);
        }
        $this->redirect('billing/views/' . $txn->invoice_id);
    }

    /**
     * Invoice list
     */
    public function list()
    {
        $status = $_GET['status'] ?? null;
        $search = trim($_GET['q'] ?? '');

        [$invoices, $pager] = $this->invoiceModel->getListPage(
            $_SESSION['organization_id'],
            $status ?: null,
            $search ?: null
        );

        $this->view('billing.list', [
            'invoices' => $invoices,
            'pager' => $pager,
            'status' => $status,
            'search' => $search
        ]);
    }

    /**
     * New invoice form
     */
    public function create()
    {
        $patientId = $_GET['patient_id'] ?? null;
        $patient = $patientId ? $this->patientModel->find($patientId) : null;

        $this->view('billing.create', [
            'services' => $this->serviceModel->getActive($_SESSION['organization_id']),
            'patients' => $this->patientModel->all(),
            'patient' => $patient,
            'visitId' => $_GET['visit_id'] ?? null,
            'insurances' => $patient
                ? (new PatientInsurance())->getActiveForPatient($patient->id)
                : []
        ]);
    }

    /**
     * Save an invoice with line items
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('billing/list');
            return;
        }

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $descriptions = $_POST['item_description'] ?? [];
        $quantities = $_POST['item_qty'] ?? [];
        $prices = $_POST['item_price'] ?? [];
        $serviceIds = $_POST['item_service_id'] ?? [];

        $patient = $this->patientModel->find($patientId);
        if (!$patient || empty($descriptions) || !is_array($descriptions)) {
            Session::flash('error', 'Select a patient and add at least one line item');
            $this->redirect('billing/create');
            return;
        }

        // Build items and totals
        $items = [];
        $subtotal = 0;
        foreach ($descriptions as $i => $desc) {
            $desc = trim($desc);
            $qty = (float)($quantities[$i] ?? 1);
            $price = (float)($prices[$i] ?? 0);
            if ($desc === '' || $qty <= 0 || $price < 0) continue;
            $line = $qty * $price;
            $subtotal += $line;
            $items[] = [
                'service_id' => !empty($serviceIds[$i]) ? (int)$serviceIds[$i] : null,
                'description' => $desc,
                'quantity' => $qty,
                'unit_price' => $price,
                'total' => $line,
                'source_type' => 'manual',
                'source_id' => null
            ];
        }

        if (empty($items)) {
            Session::flash('error', 'Invoice needs at least one valid line item');
            $this->redirect('billing/create');
            return;
        }

        $discount = max(0, (float)($_POST['discount'] ?? 0));
        $total = max(0, $subtotal - $discount);
        $orgId = $_SESSION['organization_id'];

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            $invoiceNo = (new DocumentCounter())->next('invoice', $orgId);

            $invoiceId = $this->invoiceModel->create([
                'organization_id' => $orgId,
                'invoice_no' => $invoiceNo,
                'patient_id' => $patientId,
                'visit_id' => ($_POST['visit_id'] ?? '') ?: null,
                'status' => 'open',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0,
                'total' => $total,
                'paid_amount' => 0,
                'balance' => $total,
                'payer_insurance_id' => ($_POST['payer_insurance_id'] ?? '') ?: null,
                'notes' => trim($_POST['notes'] ?? ''),
                'created_by' => Auth::id()
            ]);

            $itemStmt = $pdo->prepare(
                "INSERT INTO invoice_items
                 (invoice_id, service_id, description, quantity, unit_price, total, source_type, source_id)
                 VALUES (:invoice_id, :service_id, :description, :quantity, :unit_price, :total, :source_type, :source_id)"
            );
            foreach ($items as $item) {
                $item['invoice_id'] = $invoiceId;
                $itemStmt->execute($item);
            }

            $pdo->commit();
            Audit::log('invoice.created', "Invoice $invoiceNo for patient #{$patientId}");
            Session::flash('success', "Invoice $invoiceNo created");
            $this->redirect('billing/views/' . $invoiceId);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Invoice store error: ' . $e->getMessage());
            Session::flash('error', 'Could not create the invoice');
            $this->redirect('billing/create');
        }
    }

    /**
     * Invoice detail + payment recording
     */
    public function views($id)
    {
        $id = validateId($id, 'billing/list');
        $invoice = $this->invoiceModel->getWithDetails($id);

        if (!$invoice) {
            Session::flash('error', 'Invoice not found');
            $this->redirect('billing/list');
            return;
        }

        $this->view('billing.view', [
            'invoice' => $invoice,
            'items' => $this->invoiceModel->getItems($id),
            'payments' => $this->invoiceModel->getPayments($id),
            'mpesaTxns' => Database::getInstance()->query(
                "SELECT * FROM mpesa_transactions WHERE invoice_id = " . (int)$id . " ORDER BY id DESC"
            )->fetchAll()
        ]);
    }

    /**
     * Record a payment against an invoice
     */
    public function pay($id)
    {
        $id = validateId($id, 'billing/list');
        $invoice = $this->invoiceModel->find($id);

        if (!$invoice || in_array($invoice->status, ['paid', 'cancelled', 'waived'])) {
            Session::flash('error', 'Invoice cannot accept payments');
            $this->redirect('billing/list');
            return;
        }

        $amount = (float)($_POST['amount'] ?? 0);
        $method = $_POST['method'] ?? 'cash';
        $allowed = ['cash', 'mpesa', 'card', 'bank_transfer', 'cheque', 'insurance', 'waiver'];

        if ($amount <= 0 || $amount > (float)$invoice->balance + 0.001 || !in_array($method, $allowed)) {
            Session::flash('error', 'Invalid payment amount or method');
            $this->redirect('billing/views/' . $id);
            return;
        }

        if ($method === 'mpesa' && trim($_POST['transaction_code'] ?? '') === '') {
            Session::flash('error', 'M-Pesa payments need the confirmation code');
            $this->redirect('billing/views/' . $id);
            return;
        }

        $orgId = $_SESSION['organization_id'];
        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            $receiptNo = (new DocumentCounter())->next('receipt', $orgId);

            $paymentId = $this->paymentModel->create([
                'organization_id' => $orgId,
                'receipt_no' => $receiptNo,
                'payer_type' => $method === 'insurance' ? 'insurer' : 'patient',
                'patient_id' => $invoice->patient_id,
                'method' => $method,
                'amount' => $amount,
                'transaction_code' => trim($_POST['transaction_code'] ?? '') ?: null,
                'phone' => trim($_POST['phone'] ?? '') ?: null,
                'paid_at' => date('Y-m-d H:i:s'),
                'received_by' => Auth::id(),
                'notes' => trim($_POST['payment_notes'] ?? '') ?: null
            ]);

            $pdo->prepare(
                "INSERT INTO payment_allocations (payment_id, invoice_id, amount)
                 VALUES (:p, :i, :a)"
            )->execute(['p' => $paymentId, 'i' => $id, 'a' => $amount]);

            $this->invoiceModel->refreshTotals($id);

            // Fully paid: send the patient to checkout
            $fresh = $this->invoiceModel->find($id);
            if ($fresh && $fresh->status === 'paid' && $fresh->visit_id) {
                (new QueueEntry())->advance($fresh->visit_id, 'checkout', $orgId);
            }

            $pdo->commit();
            Audit::log('payment.recorded', "Receipt $receiptNo, {$method} {$amount} on invoice #{$id}");
            Webhook::dispatch($orgId, 'payment.recorded', [
                'payment_id' => $paymentId, 'receipt_no' => $receiptNo,
                'invoice_id' => (int)$id, 'method' => $method, 'amount' => $amount,
                'patient_id' => (int)$invoice->patient_id,
            ]);
            Session::flash('success', "Payment recorded: receipt $receiptNo");
            if (setting('sms_receipts', '0') === '1') {
                $pat = $pdo->prepare("SELECT phone FROM patients WHERE id = :p");
                $pat->execute(['p' => $invoice->patient_id]);
                $phone = $pat->fetchColumn();
                if ($phone) {
                    Sms::send($phone,
                        "Payment of KES {$amount} received. Receipt {$receiptNo}.",
                        $orgId, 'Payment receipt');
                }
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Payment error: ' . $e->getMessage());
            Session::flash('error', 'Could not record the payment');
        }

        $this->redirect('billing/views/' . $id);
    }

    /**
     * Printable receipt for a payment
     */
    public function receipt($paymentId)
    {
        $paymentId = validateId($paymentId, 'billing/list');
        $payment = $this->paymentModel->getWithAllocations($paymentId);

        if (!$payment) {
            Session::flash('error', 'Receipt not found');
            $this->redirect('billing/list');
            return;
        }

        $patient = $payment->patient_id ? $this->patientModel->find($payment->patient_id) : null;
        $this->view('billing.receipt', [
            'payment' => $payment,
            'patient' => $patient
        ]);
    }

    /**
     * Recent payments list
     */
    public function payments()
    {
        [$payments, $pager] = $this->paymentModel->getRecentPage(
            $_SESSION['organization_id']
        );

        if (($_GET['export'] ?? '') === 'csv') {
            // Export the full current-page result set plus the rest via a
            // capped unbounded read - CSV exports ignore pagination
            $all = $this->paymentModel->getRecent($_SESSION['organization_id'], 5000);
            $rows = [];
            foreach ($all as $p) {
                $rows[] = [$p->receipt_no, $p->paid_at, $p->patient_name ?? 'Walk-in',
                           $p->method, $p->amount, $p->received_by_name ?? ''];
            }
            csv_download('payments-' . date('Y-m-d') . '.csv',
                ['Receipt', 'Paid at', 'Patient', 'Method', 'Amount KES', 'Received by'], $rows);
        }

        $this->view('billing.payments', [
            'payments' => $payments,
            'pager' => $pager
        ]);
    }

    /**
     * Cancel an unpaid invoice
     */
    public function cancel($id)
    {
        $id = validateId($id, 'billing/list');
        $invoice = $this->invoiceModel->find($id);

        if (!$invoice || (float)$invoice->paid_amount > 0) {
            Session::flash('error', 'Only unpaid invoices can be cancelled');
            $this->redirect('billing/list');
            return;
        }

        $this->invoiceModel->update($id, ['status' => 'cancelled']);
        Audit::log('invoice.cancelled', "Invoice #{$id}");
        Session::flash('success', 'Invoice cancelled');
        $this->redirect('billing/list');
    }

    /**
     * Service catalogue management
     */
    public function services()
    {
        $this->view('billing.services', [
            'services' => $this->serviceModel->getAllForOrg($_SESSION['organization_id'])
        ]);
    }

    public function storeService()
    {
        $name = trim($_POST['name'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $category = $_POST['category'] ?? 'other';
        $allowed = ['consultation', 'laboratory', 'radiology', 'pharmacy', 'procedure', 'bed', 'registration', 'other'];

        if ($name === '' || $price < 0 || !in_array($category, $allowed)) {
            Session::flash('error', 'Invalid service details');
            $this->redirect('billing/services');
            return;
        }

        $this->serviceModel->create([
            'organization_id' => $_SESSION['organization_id'],
            'code' => trim($_POST['code'] ?? '') ?: null,
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'department_id' => ($_POST['department_id'] ?? '') ?: null,
            'is_active' => 1
        ]);

        Session::flash('success', 'Service added');
        $this->redirect('billing/services');
    }

    public function updateService($id)
    {
        $id = validateId($id, 'billing/services');
        $data = [];
        if (isset($_POST['name'])) $data['name'] = trim($_POST['name']);
        if (isset($_POST['price'])) $data['price'] = (float)$_POST['price'];
        if (isset($_POST['is_active'])) $data['is_active'] = (int)$_POST['is_active'];

        if ($data) $this->serviceModel->update($id, $data);
        Session::flash('success', 'Service updated');
        $this->redirect('billing/services');
    }
}
