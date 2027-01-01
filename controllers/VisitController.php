<?php
// controllers/VisitController.php

class VisitController extends Controller
{
    private $visitModel;
    private $patientModel;

    public function __construct()
    {
        $this->visitModel = new Visit();
        $this->patientModel = new Patient();
    }

    public function middleware()
    {
        return [
            'create' => ['perm:create_visit'],
            'store' => ['perm:create_visit'],
            'view' => ['perm:view_patient_history', 'perm:create_visit'],
            'views' => ['perm:view_patient_history', 'perm:create_visit'],
            'list' => ['perm:view_patient_history', 'perm:create_visit'],
            'updateStatus' => ['perm:create_visit'],
            'triage' => ['perm:record_vitals', 'perm:create_visit'],
            'storeTriage' => ['perm:record_vitals', 'perm:create_visit']
        ];
    }

    /**
     * Show the new-visit form
     */
    public function create()
    {
        $patientId = $_GET['patient_id'] ?? 0;

        if (!$patientId) {
            Session::flash('error', 'Please select a patient first');
            $this->redirect('patient/list');
            return;
        }

        $patient = $this->patientModel->find($patientId);

        if (!$patient) {
            Session::flash('error', 'Patient not found');
            $this->redirect('patient/list');
            return;
        }

        $pdo = Database::getInstance();
        $departments = $pdo->query(
            "SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name"
        )->fetchAll();

        $this->view('visit.create', ['patient' => $patient, 'departments' => $departments]);
    }

    /**
     * Save a new visit
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('patient/list');
            return;
        }

        $visitType = in_array($_POST['visit_type'] ?? '', ['opd', 'ipd', 'emergency', 'review'])
            ? $_POST['visit_type'] : 'opd';

        $data = [
            'patient_id' => $_POST['patient_id'] ?? 0,
            'doctor_id' => Auth::id(),
            'department_id' => ($_POST['department_id'] ?? '') ?: null,
            'visit_type' => $visitType,
            'complaint' => $_POST['complaint'] ?? '',
            'diagnosis' => $_POST['diagnosis'] ?? '',
            'notes' => $_POST['notes'] ?? '',
            'status' => 'completed',
            'visit_date' => $_POST['visit_date'] ?? date('Y-m-d H:i:s')
        ];

        if (empty($data['patient_id'])) {
            Session::flash('error', 'Invalid data');
            $this->redirect('patient/list');
            return;
        }

        $visitId = $this->visitModel->create($data);
        if ($visitId) {
            Session::flash('success', 'Visit recorded successfully');
            $queue = new QueueEntry();
            $orgId = $_SESSION['organization_id'] ?? null;

            // Continue to a prescription if requested
            if (isset($_POST['create_prescription']) && $_POST['create_prescription'] == 1) {
                $this->redirect('prescription/create?patient_id=' . $data['patient_id'] . '&visit_id=' . $visitId);
            } else {
                // Consultation done with no prescription: send to billing
                if ($orgId) {
                    $queue->advance($visitId, 'billing', $orgId);
                }
                $this->redirect('patient/views/' . $data['patient_id']);
            }
        } else {
            Session::flash('error', 'An error occurred while recording the visit');
            $this->redirect('visit/create?patient_id=' . $data['patient_id']);
        }
    }
    /**
     * Show visit details
     */
    public function views($id)
    {
        $visit = $this->visitModel->getWithDetails($id);

        if (!$visit) {
            Session::flash('error', 'Visit not found');
            $this->redirect('visit/list');
            return;
        }

        // Fetch prescriptions linked to this visit
        $prescriptionModel = new Prescription();
        $visit->prescriptions = $prescriptionModel->getByVisit($id);

        $this->view('visit.view', ['visit' => $visit]);
    }
    /**
     * Show the visit list
     */
    public function list()
    {
        $filter = $_GET['filter'] ?? 'all';

        switch ($filter) {
            case 'today':
                $visits = $this->visitModel->getTodayVisits();
                break;
            case 'my':
                $visits = $this->visitModel->getByDoctor(Auth::id());
                break;
            default:
                $pdo = Database::getInstance();
                $stmt = $pdo->query("
                    SELECT v.*, p.name as patient_name, u.name as doctor_name
                    FROM visits v
                    JOIN patients p ON v.patient_id = p.id
                    JOIN users u ON v.doctor_id = u.id
                    ORDER BY v.visit_date DESC
                    LIMIT 50
                ");
                $visits = $stmt->fetchAll();
        }

        $this->view('visit.list', ['visits' => $visits, 'filter' => $filter]);
    }

    /**
     * Update a visit's status
     */
    public function updateStatus()
    {
        if (!$this->isAjax()) {
            $this->json(['error' => 'Invalid request'], 400);
            return;
        }

        $id = $_POST['id'] ?? 0;
        $status = $_POST['status'] ?? '';

        if (!in_array($status, ['waiting', 'in-progress', 'completed', 'cancelled'], true)) {
            $this->json(['error' => 'Invalid status'], 400);
            return;
        }

        if ($this->visitModel->updateStatus($id, $status)) {
            $this->json(['success' => true, 'message' => 'Status updated']);
        } else {
            $this->json(['error' => 'Update failed'], 500);
        }
    }

    /**
     * Triage form: nurse records vitals before the doctor consults
     */
    public function triage($id)
    {
        $visit = $this->visitModel->getWithDetails(validateId($id, 'queue/board'));

        if (!$visit) {
            Session::flash('error', 'Visit not found');
            $this->redirect('queue/board');
            return;
        }

        $this->view('visit.triage', ['visit' => $visit]);
    }

    /**
     * Save triage vitals and move the patient to the consultation queue
     */
    public function storeTriage($id)
    {
        $id = validateId($id, 'queue/board');
        $visit = $this->visitModel->find($id);

        if (!$visit) {
            Session::flash('error', 'Visit not found');
            $this->redirect('queue/board');
            return;
        }

        $category = in_array($_POST['triage_category'] ?? '', ['emergency', 'urgent', 'normal'])
            ? $_POST['triage_category'] : 'normal';

        $num = function ($key) {
            $v = trim($_POST[$key] ?? '');
            return $v === '' ? null : (float)$v;
        };

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            $this->visitModel->saveTriage($id, [
                'triage_category' => $category,
                'triage_by' => Auth::id(),
                'triage_at' => date('Y-m-d H:i:s'),
                'temperature_c' => $num('temperature_c'),
                'bp_systolic' => $num('bp_systolic'),
                'bp_diastolic' => $num('bp_diastolic'),
                'pulse_bpm' => $num('pulse_bpm'),
                'resp_rate' => $num('resp_rate'),
                'spo2' => $num('spo2'),
                'weight_kg' => $num('weight_kg'),
                'height_cm' => $num('height_cm')
            ]);

            // Advance the queue: finish triage stage, enqueue for consultation
            $queueModel = new QueueEntry();
            $entry = $queueModel->getActiveByVisit($id);
            $orgId = $_SESSION['organization_id'];
            $deptId = $visit->department_id ?: 1;
            $today = date('Y-m-d');

            if ($entry && $entry->stage === 'triage') {
                $queueModel->setStatus($entry->id, 'done', [
                    'completed_at' => date('Y-m-d H:i:s')
                ]);
            }

            $queueNo = $queueModel->nextQueueNo($orgId, $deptId, $today);
            $queueModel->create([
                'organization_id' => $orgId,
                'patient_id' => $visit->patient_id,
                'visit_id' => $id,
                'department_id' => $deptId,
                'queue_no' => $queueNo,
                'queue_date' => $today,
                'stage' => 'consultation',
                'priority' => $category,
                'status' => 'waiting'
            ]);

            $pdo->commit();
            Session::flash('success', "Vitals recorded; consultation queue no. $queueNo");
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Triage error: ' . $e->getMessage());
            Session::flash('error', 'Could not save vitals');
        }

        $this->redirect('queue/board');
    }
}
