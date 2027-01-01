<?php
// controllers/api/ApiV1Invoices.php

class ApiV1Invoices extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('manage_billing')) return;

        $where = 'WHERE organization_id = :o';
        $params = ['o' => ApiAuth::organizationId()];
        if (($s = $_GET['status'] ?? '') !== '') {
            $where .= ' AND status = :s';
            $params['s'] = $s;
        }
        if (($pid = (int)($_GET['patient_id'] ?? 0)) > 0) {
            $where .= ' AND patient_id = :pid';
            $params['pid'] = $pid;
        }

        list($rows, $meta) = $this->paginate('invoices', $where, $params);
        $this->ok($rows, $meta);
    }

    public function show($id)
    {
        if (!$this->requirePerm('manage_billing')) return;

        $model = new Invoice();
        $inv = $model->getWithDetails($id);
        if (!$inv || (int)$inv->organization_id !== ApiAuth::organizationId()) {
            $this->notFound('Invoice');
            return;
        }
        $inv->items = $model->getItems($id);
        $inv->payments = $model->getPayments($id);
        $this->ok($inv);
    }

    public function store()
    {
        if (!$this->requirePerm('manage_billing')) return;

        $b = $this->body();
        $patientId = (int)($b['patient_id'] ?? 0);
        $items = $b['items'] ?? [];

        if (!(new Patient())->find($patientId) || !is_array($items) || !$items) {
            $this->error(422, 'validation', 'patient_id and a non-empty items array are required');
            return;
        }

        $lines = [];
        $subtotal = 0;
        foreach ($items as $it) {
            $desc = trim($it['description'] ?? '');
            $qty = (float)($it['quantity'] ?? 1);
            $price = (float)($it['unit_price'] ?? 0);
            if ($desc === '' || $qty <= 0 || $price < 0) {
                $this->error(422, 'validation', 'each item needs description, quantity > 0, unit_price >= 0');
                return;
            }
            $line = $qty * $price;
            $subtotal += $line;
            $lines[] = [
                'service_id' => ($it['service_id'] ?? '') ?: null,
                'description' => $desc,
                'quantity' => $qty,
                'unit_price' => $price,
                'total' => $line,
                'source_type' => 'api',
                'source_id' => null,
            ];
        }

        $discount = max(0, (float)($b['discount'] ?? 0));
        $total = max(0, $subtotal - $discount);
        $orgId = ApiAuth::organizationId();
        $pdo = $this->pdo;

        try {
            $pdo->beginTransaction();
            $no = (new DocumentCounter())->next('invoice', $orgId);
            $id = (new Invoice())->create([
                'organization_id' => $orgId,
                'invoice_no' => $no,
                'patient_id' => $patientId,
                'visit_id' => ($b['visit_id'] ?? '') ?: null,
                'status' => 'open',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0,
                'total' => $total,
                'paid_amount' => 0,
                'balance' => $total,
                'payer_insurance_id' => ($b['payer_insurance_id'] ?? '') ?: null,
                'notes' => trim($b['notes'] ?? ''),
                'created_by' => ApiAuth::user()->id,
            ]);
            $stmt = $pdo->prepare(
                "INSERT INTO invoice_items
                 (invoice_id, service_id, description, quantity, unit_price, total, source_type, source_id)
                 VALUES (:invoice_id, :service_id, :description, :quantity, :unit_price, :total, :source_type, :source_id)"
            );
            foreach ($lines as $l) {
                $l['invoice_id'] = $id;
                $stmt->execute($l);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('API invoice error: ' . $e->getMessage());
            $this->error(500, 'internal_error', 'Could not create invoice');
            return;
        }

        Audit::log('api.invoice_created', "Invoice $no via API");
        $this->created((new Invoice())->getWithDetails($id));
    }

    /** POST /invoices/{id}/payments — record a payment against an invoice */
    public function postPayments($id)
    {
        if (!$this->requirePerm('manage_billing')) return;

        $model = new Invoice();
        $inv = $model->find($id);
        if (!$inv || (int)$inv->organization_id !== ApiAuth::organizationId()) {
            $this->notFound('Invoice');
            return;
        }
        if (in_array($inv->status, ['paid', 'cancelled', 'waived'], true)) {
            $this->error(422, 'state', 'Invoice cannot accept payments');
            return;
        }

        $b = $this->body();
        $amount = (float)($b['amount'] ?? 0);
        $method = $b['method'] ?? 'cash';
        $allowed = ['cash', 'mpesa', 'card', 'bank_transfer', 'cheque', 'insurance', 'waiver'];

        if (!in_array($method, $allowed, true)
            || $amount <= 0
            || $amount > (float)$inv->balance + 0.001) {
            $this->error(422, 'validation', 'Invalid payment amount or method');
            return;
        }
        if ($method === 'mpesa' && trim($b['transaction_code'] ?? '') === '') {
            $this->error(422, 'validation', 'M-Pesa payments need transaction_code');
            return;
        }

        $orgId = ApiAuth::organizationId();
        $pdo = $this->pdo;
        try {
            $pdo->beginTransaction();
            $receiptNo = (new DocumentCounter())->next('receipt', $orgId);
            $paymentId = (new Payment())->create([
                'organization_id' => $orgId,
                'receipt_no' => $receiptNo,
                'payer_type' => $method === 'insurance' ? 'insurer' : 'patient',
                'patient_id' => $inv->patient_id,
                'method' => $method,
                'amount' => $amount,
                'transaction_code' => trim($b['transaction_code'] ?? '') ?: null,
                'phone' => trim($b['phone'] ?? '') ?: null,
                'paid_at' => date('Y-m-d H:i:s'),
                'received_by' => ApiAuth::user()->id,
                'notes' => trim($b['notes'] ?? '') ?: null,
            ]);
            $pdo->prepare(
                "INSERT INTO payment_allocations (payment_id, invoice_id, amount)
                 VALUES (:p, :i, :a)"
            )->execute(['p' => $paymentId, 'i' => $id, 'a' => $amount]);

            $model->refreshTotals($id);
            $fresh = $model->find($id);
            if ($fresh && $fresh->status === 'paid' && $fresh->visit_id) {
                (new QueueEntry())->advance($fresh->visit_id, 'checkout', $orgId);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('API payment error: ' . $e->getMessage());
            $this->error(500, 'internal_error', 'Could not record payment');
            return;
        }

        Audit::log('api.payment_recorded', "Receipt $receiptNo on invoice #$id via API");
        $this->created((new Payment())->getWithAllocations($paymentId));
    }
}
