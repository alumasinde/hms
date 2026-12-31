<?php
// controllers/AppointmentController.php

class AppointmentController extends Controller
{
    private $appointmentModel;
    private $patientModel;
    private $queueModel;

    public function __construct()
    {
        $this->appointmentModel = new Appointment();
        $this->patientModel = new Patient();
        $this->queueModel = new QueueEntry();
    }

    public function middleware()
    {
        $staff = [ROLE_ADMIN, ROLE_SECRETARY, ROLE_NURSE];
        return [
            'list'         => array_merge($staff, [ROLE_DOCTOR]),
            'create'       => $staff,
            'store'        => $staff,
            'checkin'      => $staff,
            'updateStatus' => $staff
        ];
    }

    /**
     * Appointments list, defaults to today
     */
    public function list()
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        $status = $_GET['status'] ?? null;

        $appointments = $this->appointmentModel->getList(
            $_SESSION['organization_id'],
            $date === 'all' ? null : $date,
            $status ?: null
        );

        $this->view('appointments.list', [
            'appointments' => $appointments,
            'date' => $date,
            'status' => $status
        ]);
    }

    /**
     * Booking form
     */
    public function create()
    {
        $pdo = Database::getInstance();

        $departments = $pdo->query(
            "SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name"
        )->fetchAll();

        $doctors = (new User())->getByRoleName(ROLE_DOCTOR);
        $patients = $this->patientModel->all();

        $this->view('appointments.create', [
            'departments' => $departments,
            'doctors' => $doctors,
            'patients' => $patients,
            'patientId' => $_GET['patient_id'] ?? null
        ]);
    }

    /**
     * Save an appointment
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('appointment/list');
            return;
        }

        $validator = new Validation($_POST);
        $validator->required('patient_id')->numeric('patient_id')
                  ->required('scheduled_at');

        if (!$validator->passes()) {
            Session::flash('error', 'Please fill in the required fields');
            $this->redirect('appointment/create');
            return;
        }

        $patient = $this->patientModel->find((int)$_POST['patient_id']);
        if (!$patient) {
            Session::flash('error', 'Patient not found');
            $this->redirect('appointment/create');
            return;
        }

        $orgId = $_SESSION['organization_id'];
        $scheduled = date('Y-m-d H:i:s', strtotime($_POST['scheduled_at']));

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            $appointmentNo = (new DocumentCounter())->next('appointment', $orgId);

            $this->appointmentModel->create([
                'organization_id' => $orgId,
                'appointment_no' => $appointmentNo,
                'patient_id' => $patient->id,
                'doctor_id' => ($_POST['doctor_id'] ?? '') ?: null,
                'department_id' => ($_POST['department_id'] ?? '') ?: null,
                'scheduled_at' => $scheduled,
                'reason' => trim($_POST['reason'] ?? ''),
                'status' => 'scheduled',
                'notes' => trim($_POST['notes'] ?? ''),
                'created_by' => Auth::id()
            ]);

            $pdo->commit();
            Session::flash('success', "Appointment $appointmentNo booked");
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Appointment store error: ' . $e->getMessage());
            Session::flash('error', 'Could not save the appointment');
        }

        $this->redirect('appointment/list');
    }

    /**
     * Check a patient in: mark appointment, create visit + queue entry
     */
    public function checkin($id)
    {
        $id = validateId($id, 'appointment/list');
        $appt = $this->appointmentModel->find($id);

        if (!$appt) {
            Session::flash('error', 'Appointment not found');
            $this->redirect('appointment/list');
            return;
        }

        if ($appt->status === 'checked-in') {
            Session::flash('error', 'Patient is already checked in');
            $this->redirect('appointment/list');
            return;
        }

        $orgId = $_SESSION['organization_id'];
        $deptId = $appt->department_id ?: 1;
        $today = date('Y-m-d');

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            // Create the visit shell for the doctor to complete
            $visitStmt = $pdo->prepare(
                "INSERT INTO visits (patient_id, doctor_id, department_id, visit_type, complaint, status, visit_date)
                 VALUES (:p, :d, :dept, 'opd', '', 'waiting', NOW())"
            );
            $visitStmt->execute([
                'p' => $appt->patient_id,
                'd' => $appt->doctor_id ?: Auth::id(),
                'dept' => $deptId
            ]);
            $visitId = $pdo->lastInsertId();

            // Enqueue at triage: Kenyan OPD flow goes through vitals first
            $queueNo = $this->queueModel->nextQueueNo($orgId, $deptId, $today);
            $this->queueModel->create([
                'organization_id' => $orgId,
                'patient_id' => $appt->patient_id,
                'visit_id' => $visitId,
                'department_id' => $deptId,
                'queue_no' => $queueNo,
                'queue_date' => $today,
                'stage' => 'triage',
                'priority' => 'normal',
                'status' => 'waiting'
            ]);

            $this->appointmentModel->update($id, ['status' => 'checked-in']);

            $pdo->commit();
            Session::flash('success', "Checked in: queue number $queueNo");
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Checkin error: ' . $e->getMessage());
            Session::flash('error', 'Check-in failed');
        }

        $this->redirect('appointment/list');
    }

    /**
     * Confirm / cancel / no-show / complete
     */
    public function updateStatus($id)
    {
        $id = validateId($id, 'appointment/list');
        $status = $_POST['status'] ?? $_GET['status'] ?? '';
        $allowed = ['confirmed', 'cancelled', 'no-show', 'completed'];

        if (!in_array($status, $allowed)) {
            Session::flash('error', 'Invalid status');
            $this->redirect('appointment/list');
            return;
        }

        $this->appointmentModel->update($id, ['status' => $status]);
        Session::flash('success', 'Appointment updated');
        $this->redirect('appointment/list');
    }
}
