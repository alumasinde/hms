<?php
// controllers/InsuranceController.php

class InsuranceController extends Controller
{
    private $insurerModel;
    private $patientInsuranceModel;
    private $claimModel;

    public function __construct()
    {
        $this->insurerModel = new Insurer();
        $this->patientInsuranceModel = new PatientInsurance();
        $this->claimModel = new InsuranceClaim();
    }

    public function middleware()
    {
        $staff = ['perm:manage_insurance'];
        return [
            'insurers'         => $staff,
            'storeInsurer'     => $staff,
            'updateInsurer'    => $staff,
            'assign'           => $staff,
            'storeAssignment'  => $staff,
            'toggleAssignment' => $staff,
            'claims'           => $staff,
            'claimView'        => $staff,
            'createClaim'      => $staff,
            'storeClaim'       => $staff,
            'updateClaimStatus' => $staff
        ];
    }

    /**
     * Insurer registry (SHA + private payers)
     */
    public function insurers()
    {
        $this->view('insurance.insurers', [
            'insurers' => $this->insurerModel->getAllForOrg($_SESSION['organization_id'])
        ]);
    }

    public function storeInsurer()
    {
        $name = trim($_POST['name'] ?? '');
        $payerType = $_POST['payer_type'] ?? 'private';

        if ($name === '' || !in_array($payerType, ['sha', 'private', 'corporate', 'county'])) {
            Session::flash('error', 'Invalid insurer details');
            $this->redirect('insurance/insurers');
            return;
        }

        $this->insurerModel->create([
            'organization_id' => $_SESSION['organization_id'],
            'name' => $name,
            'payer_type' => $payerType,
            'contact_phone' => trim($_POST['contact_phone'] ?? '') ?: null,
            'contact_email' => trim($_POST['contact_email'] ?? '') ?: null,
            'address' => trim($_POST['address'] ?? '') ?: null,
            'is_active' => 1
        ]);

        Session::flash('success', 'Insurer added');
        $this->redirect('insurance/insurers');
    }

    public function updateInsurer($id)
    {
        $id = validateId($id, 'insurance/insurers');
        $data = [
            'name' => trim($_POST['name'] ?? ''),
            'contact_phone' => trim($_POST['contact_phone'] ?? '') ?: null,
            'contact_email' => trim($_POST['contact_email'] ?? '') ?: null,
            'address' => trim($_POST['address'] ?? '') ?: null,
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        if ($data['name'] === '') {
            Session::flash('error', 'Name is required');
            $this->redirect('insurance/insurers');
            return;
        }

        $this->insurerModel->update($id, $data);
        Session::flash('success', 'Insurer updated');
        $this->redirect('insurance/insurers');
    }

    /**
     * Assign a scheme to a patient
     */
    public function assign()
    {
        $patientId = $_GET['patient_id'] ?? null;
        $patient = $patientId ? (new Patient())->find($patientId) : null;

        $this->view('insurance.assign', [
            'patient' => $patient,
            'patients' => (new Patient())->all(),
            'insurers' => $this->insurerModel->getActive($_SESSION['organization_id'])
        ]);
    }

    public function storeAssignment()
    {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $insurerId = (int)($_POST['insurer_id'] ?? 0);
        $memberNo = trim($_POST['member_no'] ?? '');

        if (!$patientId || !$insurerId || $memberNo === '') {
            Session::flash('error', 'Patient, insurer and member number are required');
            $this->redirect('insurance/assign');
            return;
        }

        $relationship = $_POST['relationship'] ?? 'self';
        if (!in_array($relationship, ['self', 'spouse', 'child', 'parent', 'other'])) {
            $relationship = 'self';
        }

        $this->patientInsuranceModel->create([
            'patient_id' => $patientId,
            'insurer_id' => $insurerId,
            'member_no' => $memberNo,
            'policy_name' => trim($_POST['policy_name'] ?? '') ?: null,
            'principal_member' => trim($_POST['principal_member'] ?? '') ?: null,
            'relationship' => $relationship,
            'benefit_limit' => ($_POST['benefit_limit'] ?? '') !== '' ? (float)$_POST['benefit_limit'] : null,
            'valid_from' => ($_POST['valid_from'] ?? '') ?: null,
            'valid_to' => ($_POST['valid_to'] ?? '') ?: null,
            'is_active' => 1
        ]);

        Session::flash('success', 'Insurance assigned to patient');
        $this->redirect('patient/views/' . $patientId);
    }

    public function toggleAssignment($id)
    {
        $id = validateId($id, 'insurance/insurers');
        $row = $this->patientInsuranceModel->find($id);
        if ($row) {
            $this->patientInsuranceModel->update($id, ['is_active' => $row->is_active ? 0 : 1]);
            Session::flash('success', 'Coverage updated');
            $this->redirect('patient/views/' . $row->patient_id);
            return;
        }
        $this->redirect('insurance/insurers');
    }

    /**
     * Claims list
     */
    public function claims()
    {
        $status = $_GET['status'] ?? null;
        [$claims, $pager] = $this->claimModel->getListPage(
            $_SESSION['organization_id'], $status ?: null
        );
        $this->view('insurance.claims', [
            'claims' => $claims,
            'pager' => $pager,
            'status' => $status
        ]);
    }

    /**
     * New claim form: pick an invoice that has an insurer payer
     */
    public function createClaim()
    {
        $invoiceId = $_GET['invoice_id'] ?? null;
        $invoice = $invoiceId ? (new Invoice())->getWithDetails($invoiceId) : null;
        $patientInsurance = $invoice
            ? $this->patientInsuranceModel->getActiveForPatient($invoice->patient_id)
            : [];

        $this->view('insurance.claim_create', [
            'invoice' => $invoice,
            'patientInsurance' => $patientInsurance
        ]);
    }

    public function storeClaim()
    {
        $invoiceId = (int)($_POST['invoice_id'] ?? 0);
        $piId = (int)($_POST['patient_insurance_id'] ?? 0);
        $amount = (float)($_POST['amount_claimed'] ?? 0);

        $invoice = (new Invoice())->find($invoiceId);
        $pi = $piId ? $this->patientInsuranceModel->find($piId) : null;

        if (!$invoice || !$pi || (int)$pi->patient_id !== (int)$invoice->patient_id || $amount <= 0) {
            Session::flash('error', 'Invalid claim details');
            $this->redirect('insurance/claims');
            return;
        }

        $orgId = $_SESSION['organization_id'];
        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();
            $claimNo = (new DocumentCounter())->next('claim', $orgId);

            $claimId = $this->claimModel->create([
                'organization_id' => $orgId,
                'claim_no' => $claimNo,
                'insurer_id' => $pi->insurer_id,
                'patient_insurance_id' => $pi->id,
                'patient_id' => $invoice->patient_id,
                'invoice_id' => $invoiceId,
                'amount_claimed' => $amount,
                'status' => 'draft',
                'preauth_code' => trim($_POST['preauth_code'] ?? '') ?: null,
                'created_by' => Auth::id()
            ]);

            $pdo->commit();
            Session::flash('success', "Claim $claimNo created");
            $this->redirect('insurance/claimView/' . $claimId);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Claim store error: ' . $e->getMessage());
            Session::flash('error', 'Could not create the claim');
            $this->redirect('insurance/claims');
        }
    }

    public function claimView($id)
    {
        $id = validateId($id, 'insurance/claims');
        $claim = $this->claimModel->getWithDetails($id);

        if (!$claim) {
            Session::flash('error', 'Claim not found');
            $this->redirect('insurance/claims');
            return;
        }

        $this->view('insurance.claim', ['claim' => $claim]);
    }

    /**
     * Claim lifecycle: submit / preauthorize / approve / reject / pay / resubmit
     */
    public function updateClaimStatus($id)
    {
        $id = validateId($id, 'insurance/claims');
        $claim = $this->claimModel->find($id);
        $action = $_POST['action'] ?? '';

        if (!$claim) {
            Session::flash('error', 'Claim not found');
            $this->redirect('insurance/claims');
            return;
        }

        // Approving, rejecting or paying out a claim needs its own grant;
        // submit/preauthorize/resubmit stay under manage_insurance.
        if (in_array($action, ['approve', 'pay', 'reject'], true) && !Auth::can('approve_claim')) {
            Session::flash('error', 'You do not have permission to ' . $action . ' claims');
            $this->redirect('insurance/claimView/' . $id);
            return;
        }

        $data = [];
        switch ($action) {
            case 'submit':
                $data = ['status' => 'submitted', 'submitted_at' => date('Y-m-d H:i:s')];
                break;
            case 'preauthorize':
                $data = ['status' => 'preauthorized', 'preauth_code' => trim($_POST['preauth_code'] ?? '') ?: $claim->preauth_code];
                break;
            case 'approve':
                $data = ['status' => 'approved', 'amount_approved' => (float)($_POST['amount_approved'] ?? $claim->amount_claimed)];
                break;
            case 'pay':
                $data = ['status' => 'paid', 'amount_approved' => (float)($_POST['amount_approved'] ?? $claim->amount_claimed)];
                break;
            case 'reject':
                $data = ['status' => 'rejected', 'response_notes' => trim($_POST['response_notes'] ?? '')];
                break;
            case 'resubmit':
                $data = ['status' => 'resubmitted', 'submitted_at' => date('Y-m-d H:i:s')];
                break;
            default:
                Session::flash('error', 'Invalid action');
                $this->redirect('insurance/claimView/' . $id);
                return;
        }

        if (isset($_POST['response_notes']) && !isset($data['response_notes'])) {
            $data['response_notes'] = trim($_POST['response_notes']);
        }

        $orgId = $_SESSION['organization_id'];

        // Paying a claim settles its invoice via an insurance payment
        if ($action === 'pay' && $claim->invoice_id) {
            $pdo = Database::getInstance();
            try {
                $pdo->beginTransaction();
                $this->claimModel->update($id, $data);

                $invoice = (new Invoice())->find($claim->invoice_id);
                $amount = min((float)$data['amount_approved'], (float)$invoice->balance);
                if ($invoice && $amount > 0.001
                    && !in_array($invoice->status, ['paid', 'cancelled', 'waived'], true)) {
                    $receiptNo = (new DocumentCounter())->next('receipt', $orgId);
                    $paymentId = (new Payment())->create([
                        'organization_id' => $orgId,
                        'receipt_no' => $receiptNo,
                        'payer_type' => 'insurer',
                        'patient_id' => $invoice->patient_id,
                        'method' => 'insurance',
                        'amount' => $amount,
                        'transaction_code' => $claim->claim_no,
                        'paid_at' => date('Y-m-d H:i:s'),
                        'received_by' => Auth::id(),
                        'notes' => 'Claim ' . $claim->claim_no,
                    ]);
                    $pdo->prepare(
                        "INSERT INTO payment_allocations (payment_id, invoice_id, amount)
                         VALUES (:p, :i, :a)"
                    )->execute(['p' => $paymentId, 'i' => $claim->invoice_id, 'a' => $amount]);
                    (new Invoice())->refreshTotals($claim->invoice_id);
                }
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                error_log('Claim payment error: ' . $e->getMessage());
                Session::flash('error', 'Claim updated but the payment could not be recorded');
                $this->redirect('insurance/claimView/' . $id);
                return;
            }
        } else {
            $this->claimModel->update($id, $data);
        }

        Audit::log('claim.' . $action, "Claim #{$id} ({$claim->claim_no})");
        Webhook::dispatch($orgId, 'claim.status_changed', [
            'claim_id' => (int)$id, 'claim_no' => $claim->claim_no,
            'status' => $data['status'], 'amount_approved' => $data['amount_approved'] ?? null,
        ]);
        Session::flash('success', 'Claim updated');
        $this->redirect('insurance/claimView/' . $id);
    }
}
