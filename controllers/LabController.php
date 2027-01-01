<?php
// controllers/LabController.php

class LabController extends Controller
{
    private $requestModel;
    private $testModel;
    private $patientModel;

    public function __construct()
    {
        $this->requestModel = new LabRequest();
        $this->testModel = new LabTest();
        $this->patientModel = new Patient();
    }

    public function middleware()
    {
        $lab = ['perm:manage_lab'];
        return [
            'list'       => $lab,
            'create'     => $lab,
            'store'      => $lab,
            'views'      => $lab,
            'collect'    => $lab,
            'saveResult' => $lab,
            'verify'     => $lab
        ];
    }

    /**
     * Lab worklist
     */
    public function list()
    {
        $status = $_GET['status'] ?? null;
        [$requests, $pager] = $this->requestModel->getWorklistPage(
            $_SESSION['organization_id'],
            $status ?: null
        );

        $this->view('lab.list', [
            'requests' => $requests,
            'pager' => $pager,
            'status' => $status
        ]);
    }

    /**
     * Test-order form; visit_id + patient_id link the request to an encounter
     */
    public function create()
    {
        $patientId = $_GET['patient_id'] ?? null;
        $visitId = $_GET['visit_id'] ?? null;

        $patient = null;
        if ($patientId) {
            $patient = $this->patientModel->find($patientId);
            if (!$patient) {
                Session::flash('error', 'Patient not found');
                $this->redirect('visit/list');
                return;
            }
        }

        $this->view('lab.create', [
            'tests' => $this->testModel->getActive($_SESSION['organization_id']),
            'patients' => $this->patientModel->all(),
            'patient' => $patient,
            'visitId' => $visitId
        ]);
    }

    /**
     * Save a lab request with its items
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('lab/list');
            return;
        }

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $testIds = $_POST['test_ids'] ?? [];

        $patient = $this->patientModel->find($patientId);
        if (!$patient || empty($testIds) || !is_array($testIds)) {
            Session::flash('error', 'Select a patient and at least one test');
            $this->redirect('lab/create');
            return;
        }

        $orgId = $_SESSION['organization_id'];
        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            $requestNo = (new DocumentCounter())->next('lab_request', $orgId);

            $visitId = ($_POST['visit_id'] ?? '') ?: null;

            $admitted = $pdo->prepare(
                "SELECT 1 FROM admissions WHERE patient_id = :p AND status = 'admitted' LIMIT 1"
            );
            $admitted->execute(['p' => $patientId]);

            $requestId = $this->requestModel->create([
                'organization_id' => $orgId,
                'request_no' => $requestNo,
                'visit_id' => $visitId,
                'patient_id' => $patientId,
                'encounter_type' => $admitted->fetch() ? 'INPATIENT' : 'OUTPATIENT',
                'doctor_id' => Auth::id(),
                'priority' => in_array($_POST['priority'] ?? '', ['routine', 'urgent', 'stat'])
                    ? $_POST['priority'] : 'routine',
                'status' => 'requested',
                'clinical_notes' => trim($_POST['clinical_notes'] ?? '')
            ]);

            foreach ($testIds as $testId) {
                $this->requestModel->addItem($requestId, (int)$testId);
            }

            if ($visitId) {
                $queue = new QueueEntry();
                $queue->advance($visitId, 'laboratory', $orgId, $queue->departmentForStage('laboratory'));
            }

            $pdo->commit();
            Session::flash('success', "Lab request $requestNo created");
            $this->redirect('lab/views/' . $requestId);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Lab store error: ' . $e->getMessage());
            Session::flash('error', 'Could not create the lab request');
            $this->redirect('lab/create');
        }
    }

    /**
     * Request detail: collect, result entry, verify
     */
    public function views($id)
    {
        $id = validateId($id, 'lab/list');
        $request = $this->requestModel->getWithDetails($id);

        if (!$request) {
            Session::flash('error', 'Request not found');
            $this->redirect('lab/list');
            return;
        }

        $this->view('lab.view', [
            'request' => $request,
            'items' => $this->requestModel->getItems($id)
        ]);
    }

    /**
     * Mark a specimen collected
     */
    public function collect($itemId)
    {
        $itemId = validateId($itemId, 'lab/list');
        $item = $this->requestModel->getItem($itemId);
        if (!$item || $item->status !== 'pending') {
            Session::flash('error', 'Item cannot be collected');
            $this->redirect('lab/list');
            return;
        }

        $this->requestModel->updateItem($itemId, [
            'status' => 'collected',
            'collected_by' => Auth::id(),
            'collected_at' => date('Y-m-d H:i:s'),
            'daily_lab_serial' => $this->dailySerial($item)
        ]);
        $this->requestModel->refreshStatus($item->request_id);
        $this->redirect('lab/views/' . $item->request_id);
    }

    /**
     * Enter a result (collected -> resulted)
     */
    public function saveResult($itemId)
    {
        $itemId = validateId($itemId, 'lab/list');
        $item = $this->requestModel->getItem($itemId);

        if (!$item || !in_array($item->status, ['collected', 'resulted'])) {
            Session::flash('error', 'Item is not ready for result entry');
            $this->redirect('lab/list');
            return;
        }

        $flag = $_POST['result_flag'] ?? null;
        if (!in_array($flag, ['normal', 'abnormal', 'critical', 'positive', 'negative', 'indeterminate', null], true)) {
            $flag = null;
        }

        $this->requestModel->updateItem($itemId, [
            'status' => 'resulted',
            'result_value' => trim($_POST['result_value'] ?? ''),
            'result_flag' => $flag,
            'remarks' => trim($_POST['remarks'] ?? ''),
            'resulted_by' => Auth::id(),
            'resulted_at' => date('Y-m-d H:i:s')
        ]);
        $this->requestModel->refreshStatus($item->request_id);

        Session::flash('success', 'Result saved');
        $this->redirect('lab/views/' . $item->request_id);
    }

    /**
     * Verify a result. Requires the verify_lab_results permission;
     * the verifier must differ from the person who entered the result.
     */
    public function verify($itemId)
    {
        $itemId = validateId($itemId, 'lab/list');
        $item = $this->requestModel->getItem($itemId);

        if (!$item || $item->status !== 'resulted') {
            Session::flash('error', 'Only resulted items can be verified');
            $this->redirect('lab/list');
            return;
        }

        if (!Auth::can('verify_lab_results')) {
            Session::flash('error', 'You do not have permission to verify results');
            $this->redirect('lab/views/' . $item->request_id);
            return;
        }

        if ((int)$item->resulted_by === (int)Auth::id()) {
            Session::flash('error', 'Results must be verified by a different user');
            $this->redirect('lab/views/' . $item->request_id);
            return;
        }

        $this->requestModel->updateItem($itemId, [
            'status' => 'verified',
            'verified_by' => Auth::id(),
            'verified_at' => date('Y-m-d H:i:s')
        ]);
        $this->requestModel->refreshStatus($item->request_id);
        Audit::log('lab.result_verified', "Lab item #{$itemId} on request #{$item->request_id}");

        // All items verified: send the patient back to the doctor
        $request = $this->requestModel->find($item->request_id);
        if ($request && $request->status === 'verified') {
            Notify::send($_SESSION['organization_id'], 'Lab results verified',
                'Results ready for ' . ($request->request_no ?? 'a request'),
                ['user_id' => $request->doctor_id, 'type' => 'info', 'link' => 'lab/views/' . $request->id]);
            Webhook::dispatch($_SESSION['organization_id'], 'lab.request.verified',
                ['request_id' => $request->id, 'request_no' => $request->request_no,
                 'patient_id' => $request->patient_id]);
            if (setting('sms_lab_results', '0') === '1') {
                $pat = Database::getInstance()->prepare(
                    "SELECT phone FROM patients WHERE id = :p"
                );
                $pat->execute(['p' => $request->patient_id]);
                $phone = $pat->fetchColumn();
                if ($phone) {
                    Sms::send($phone,
                        'Your lab results are ready. Please visit the hospital for review.',
                        $_SESSION['organization_id'], 'Lab results ready');
                }
            }
        }
        if ($request && $request->status === 'verified' && $request->visit_id) {
            $queue = new QueueEntry();
            $queue->advance($request->visit_id, 'consultation', $_SESSION['organization_id'],
                $queue->departmentForStage('consultation'));
        }

        Session::flash('success', 'Result verified');
        $this->redirect('lab/views/' . $item->request_id);
    }

    /** MOH 240 bench-register serial: DEPT-yymmdd-itemId (e.g. PARA-270101-0004). */
    private function dailySerial($item)
    {
        $cat = strtoupper(preg_replace('/[^A-Z]/', '', (string)($item->department_category ?? 'GEN')));
        $prefix = substr($cat, 0, 4) ?: 'GEN';
        return $prefix . '-' . date('ymd') . '-' . str_pad((string)$item->id, 4, '0', STR_PAD_LEFT);
    }
}
