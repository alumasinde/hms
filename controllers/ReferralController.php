<?php
// controllers/ReferralController.php

class ReferralController extends Controller
{
    private $referralModel;
    private $patientModel;

    public function __construct()
    {
        $this->referralModel = new Referral();
        $this->patientModel = new Patient();
    }

    public function middleware()
    {
        $perm = ['perm:manage_referrals'];
        return [
            'list'         => ['perm:manage_referrals', 'perm:view_patient_history'],
            'create'       => $perm,
            'store'        => $perm,
            'views'        => ['perm:manage_referrals', 'perm:view_patient_history'],
            'updateStatus' => ['perm:manage_referrals', 'perm:record_vitals']
        ];
    }

    /**
     * Referrals in / out
     */
    public function list()
    {
        $direction = $_GET['direction'] ?? null;
        $this->view('referrals.list', [
            'referrals' => $this->referralModel->getList(
                $_SESSION['organization_id'],
                in_array($direction, ['in', 'out']) ? $direction : null
            ),
            'direction' => $direction
        ]);
    }

    /**
     * New referral form
     */
    public function create()
    {
        $patientId = $_GET['patient_id'] ?? null;
        $patient = $patientId ? $this->patientModel->find($patientId) : null;

        $this->view('referrals.create', [
            'patient' => $patient,
            'patients' => $this->patientModel->all(),
            'visitId' => $_GET['visit_id'] ?? null
        ]);
    }

    public function store()
    {
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $patient = $this->patientModel->find($patientId);
        $reason = trim($_POST['reason'] ?? '');

        if (!$patient || $reason === '') {
            Session::flash('error', 'Patient and reason are required');
            $this->redirect('referral/create');
            return;
        }

        $direction = $_POST['direction'] === 'in' ? 'in' : 'out';
        $levels = ['community', 'dispensary', 'health-centre', 'sub-county', 'county', 'national', 'private'];
        $fromLevel = in_array($_POST['from_level'] ?? '', $levels) ? $_POST['from_level'] : null;
        $toLevel = in_array($_POST['to_level'] ?? '', $levels) ? $_POST['to_level'] : null;

        $orgId = $_SESSION['organization_id'];
        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();
            $referralNo = (new DocumentCounter())->next('referral', $orgId);

            $id = $this->referralModel->create([
                'organization_id' => $orgId,
                'referral_no' => $referralNo,
                'patient_id' => $patientId,
                'visit_id' => ($_POST['visit_id'] ?? '') ?: null,
                'direction' => $direction,
                'from_facility' => trim($_POST['from_facility'] ?? ''),
                'to_facility' => trim($_POST['to_facility'] ?? ''),
                'from_level' => $fromLevel,
                'to_level' => $toLevel,
                'reason' => $reason,
                'clinical_summary' => trim($_POST['clinical_summary'] ?? '') ?: null,
                'referring_officer' => trim($_POST['referring_officer'] ?? '') ?: Auth::name(),
                'referral_date' => ($_POST['referral_date'] ?? '') ?: date('Y-m-d'),
                'status' => 'issued',
                'created_by' => Auth::id()
            ]);

            $pdo->commit();
            Session::flash('success', "Referral $referralNo issued");
            $this->redirect('referral/views/' . $id);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Referral store error: ' . $e->getMessage());
            Session::flash('error', 'Could not save the referral');
            $this->redirect('referral/create');
        }
    }

    public function views($id)
    {
        $id = validateId($id, 'referral/list');
        $referral = $this->referralModel->getWithDetails($id);

        if (!$referral) {
            Session::flash('error', 'Referral not found');
            $this->redirect('referral/list');
            return;
        }

        $this->view('referrals.view', ['referral' => $referral]);
    }

    /**
     * Accept (inbound) / complete / cancel
     */
    public function updateStatus($id)
    {
        $id = validateId($id, 'referral/list');
        $referral = $this->referralModel->find($id);
        $status = $_POST['status'] ?? '';

        if (!$referral || !in_array($status, ['accepted', 'completed', 'cancelled'])) {
            Session::flash('error', 'Invalid status');
            $this->redirect('referral/list');
            return;
        }

        $data = ['status' => $status];
        if ($status === 'accepted') {
            $data['accepted_by'] = Auth::id();
            $data['accepted_at'] = date('Y-m-d H:i:s');
        }

        $this->referralModel->update($id, $data);
        Session::flash('success', 'Referral updated');
        $this->redirect('referral/views/' . $id);
    }
}
