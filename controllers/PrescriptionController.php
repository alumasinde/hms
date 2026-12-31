<?php
// controllers/PrescriptionController.php

class PrescriptionController extends Controller
{
    private $prescriptionModel;
    private $medicineModel;
    private $patientModel;

    public function __construct()
    {
        $this->prescriptionModel = new Prescription();
        $this->medicineModel = new Medicine();
        $this->patientModel = new Patient();
    }

    public function middleware()
    {
        return [
            'list' => [ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST],
            'create' => [ROLE_DOCTOR],
            'store' => [ROLE_DOCTOR],
            'view' => [ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST],
            'print' => [ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST]
        ];
    }

    public function list()
    {
        $prescriptions = $this->prescriptionModel->getAll();
        $this->view('prescriptions.list', ['prescriptions' => $prescriptions]);
    }

    public function create()
    {
        $patients = $this->patientModel->all();
        $medicines = $this->medicineModel->getAllWithStock();
        $this->view('prescriptions.create', [
            'patients' => $patients,
            'medicines' => $medicines
        ]);
    }

    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('prescriptions/list');
        }

        $patientId = $_POST['patient_id'] ?? 0;
        $items = $_POST['items'] ?? [];

        if (empty($patientId) || empty($items)) {
            Session::flash('error', 'Please select a patient and add medicines');
            $this->redirect('prescriptions/create');
        }

        $visitId = ($_POST['visit_id'] ?? '') ?: null;

        // Create the prescription
        $prescriptionData = [
            'patient_id' => $patientId,
            'visit_id' => $visitId,
            'doctor_id' => Auth::id(),
            'status' => STATUS_PENDING,
            'created_at' => date('Y-m-d H:i:s')
        ];

        $prescriptionId = $this->prescriptionModel->create($prescriptionData);
        if (!$prescriptionId) {
            Session::flash('error', 'An error occurred while creating the prescription');
            $this->redirect('prescriptions/create');
        }

        // Add the items
        foreach ($items as $item) {
            $this->prescriptionModel->addItem([
                'prescription_id' => $prescriptionId,
                'medicine_id' => $item['medicine_id'],
                'dosage' => $item['dosage'] ?? null,
                'quantity' => $item['quantity'] ?? 1,
                'instructions' => $item['instructions'] ?? null
            ]);
        }

        // Move the patient to the pharmacy queue stage
        if ($visitId && !empty($_SESSION['organization_id'])) {
            $queue = new QueueEntry();
            $queue->advance($visitId, 'pharmacy', $_SESSION['organization_id'],
                $queue->departmentForStage('pharmacy'));
        }

        Session::flash('success', 'Prescription created successfully');
        $this->redirect('prescription/views/' . $prescriptionId);
    }

    public function views($id)
    {

        if (!is_numeric($id) || $id <= 0) {
            session::flash('error', 'Invalid ID');
            $this->redirect('patient/list');
        }

        $id = (int)$id;

        $prescription = $this->prescriptionModel->getWithDetails($id);
        if (!$prescription) {
            $this->redirect('prescriptions/list');
        }
        $this->view('prescriptions.view', ['prescription' => $prescription]);
    }

    public function print($id)
    {

        if (!is_numeric($id) || $id <= 0) {
            session::flash('error', 'Invalid ID');
            $this->redirect('patient/list');
        }

        $id = (int)$id;

        $prescription = $this->prescriptionModel->getWithDetails($id);
        if (!$prescription) {
            $this->redirect('prescriptions/list');
        }
        $this->view('prescriptions.print', ['prescription' => $prescription]);
    }
}
