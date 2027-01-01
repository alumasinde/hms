<?php
// controllers/PatientController.php

class PatientController extends Controller
{
    private $patientModel;

    public function __construct()
    {
        $this->patientModel = new Patient();
    }

    /**
     * Fetch all patients from the database
     */
    private function all()
    {
        return $this->patientModel->all();
    }

    /**
     * Fetch real patient statistics
     */
    private function getPatientStats()
    {
        $pdo = Database::getInstance();

        // Total patients
        $total = $pdo->query("SELECT COUNT(*) as count FROM patients")->fetch()->count;

        // Male patients
        $males = $pdo->query("SELECT COUNT(*) as count FROM patients WHERE gender = 'male'")->fetch()->count;

        // Female patients
        $females = $pdo->query("SELECT COUNT(*) as count FROM patients WHERE gender = 'female'")->fetch()->count;

        // New patients registered today
        $today = $pdo->query("
            SELECT COUNT(*) as count 
            FROM patients 
            WHERE DATE(created_at) = CURDATE()
        ")->fetch()->count;

        // Children (under 18 years)
        $children = $pdo->query("
            SELECT COUNT(*) as count 
            FROM patients 
            WHERE birth_date IS NOT NULL 
            AND TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) < 18
        ")->fetch()->count;

        // Elderly (over 60 years)
        $elderly = $pdo->query("
            SELECT COUNT(*) as count 
            FROM patients 
            WHERE birth_date IS NOT NULL 
            AND TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) > 60
        ")->fetch()->count;

        // Returning patients (more than one visit)
        $repeatStmt = $pdo->query("
            SELECT patient_id, COUNT(*) as visit_count
            FROM visits
            GROUP BY patient_id
            HAVING visit_count > 1
        ");
        $repeat = $repeatStmt->rowCount();

        return [
            'total' => $total,
            'males' => $males,
            'females' => $females,
            'today' => $today,
            'children' => $children,
            'elderly' => $elderly,
            'repeat' => $repeat
        ];
    }

    /**
     * Fetch the age distribution
     */
    private function getAgeDistribution()
    {
        $pdo = Database::getInstance();

        $stmt = $pdo->query("
            SELECT 
                CASE 
                    WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) BETWEEN 0 AND 17 THEN 'Child'
                    WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) BETWEEN 18 AND 30 THEN 'Young adult'
                    WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) BETWEEN 31 AND 50 THEN 'Adult'
                    WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) BETWEEN 51 AND 70 THEN 'Middle-aged'
                    WHEN TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) > 70 THEN 'Elderly'
                    ELSE 'Unknown'
                END as age_group,
                COUNT(*) as count
            FROM patients
            WHERE birth_date IS NOT NULL
            GROUP BY age_group
        ");

        $distribution = [];
        while ($row = $stmt->fetch()) {
            $distribution[$row->age_group] = $row->count;
        }

        return $distribution;
    }

    public function middleware()
    {
        $clinical = ['perm:create_visit', 'perm:create_patient'];
        return [
            'list' => ['perm:view_patient_history', 'perm:create_patient'],
            'create' => ['perm:create_patient'],
            'store' => ['perm:create_patient'],
            'views' => ['perm:view_patient_history', 'perm:manage_billing'],
            'edit' => ['perm:create_patient'],
            'update' => ['perm:create_patient'],
            'addKin' => $clinical,
            'deleteKin' => $clinical,
            'addAllergy' => $clinical,
            'deleteAllergy' => $clinical,
            'addCondition' => $clinical,
            'deleteCondition' => $clinical,
            'uploadDocument' => $clinical,
            'document' => $clinical,
            'deleteDocument' => $clinical
        ];
    }

    /**
     * Show the patient list
     */
    public function list()
    {
        // Paginated patient list (25/page) - the stats panel still needs
        // whole-table counts, which are indexed and cheap
        [$patients, $pager] = paginate(
            Database::getInstance(),
            "SELECT * FROM patients ORDER BY id DESC"
        );

        // Fetch real statistics
        $stats = $this->getPatientStats();
        $ageDistribution = $this->getAgeDistribution();

        $this->view('patients.list', [
            'patients' => $patients,
            'pager' => $pager,
            'stats' => $stats,
            'ageDistribution' => $ageDistribution
        ]);
    }

    /**
     * Show the add-patient page
     */
    public function create()
    {
        $this->view('patients.create');
    }

    /**
     * Save a new patient
     */
    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('patient/list');
        }

        if (!CSRF::validate($_POST['csrf_token'] ?? '')) {
            Session::flash('error', 'Invalid security token');
            $this->redirect('patient/create');
            return;
        }

        // Validate the input
        $validation = new Validation($_POST);
        $validation->required('name')->required('phone');

        if (!$validation->passes()) {
            Session::flash('error', $validation->errors()[0][0] ?? 'Please check your input');
            $this->redirect('patient/create');
        }

        $data = [
            'national_id' => $_POST['national_id'] ?? null,
            'name' => $_POST['name'],
            'birth_date' => $_POST['birth_date'] ?? null,
            'phone' => $_POST['phone'],
            'gender' => $_POST['gender'] ?? null,
            'created_by' => Auth::id(),
            'created_at' => date('Y-m-d H:i:s'),
            'blood_type' => $_POST['blood_type'] ?? null,
            'address' => $_POST['address'] ?? null,
            'county' => $_POST['county'] ?? null,
            'sub_county' => $_POST['sub_county'] ?? null
        ];


        if (empty($data['name'])) {
            Session::flash('error', 'Name is required');
            $this->redirect('patient/create');
            return;
        }

        if (empty($data['phone'])) {
            Session::flash('error', 'Phone number is required');
            $this->redirect('patient/create');
            return;
        }



        $newId = $this->patientModel->create($data);
        if ($newId) {
            // Assign the facility patient number
            $this->patientModel->update($newId, [
                'patient_no' => 'PT-' . str_pad($newId, 6, '0', STR_PAD_LEFT)
            ]);
            Session::flash('success', 'Patient added successfully');
        } else {
            Session::flash('error', 'An error occurred while adding the patient');
        }

        $this->redirect('patient/list');
    }

    /**
     * Show a single patient's page
     */

    public function views($id)
    {
        if (!is_numeric($id) || $id <= 0) {
            session::flash('error', 'Invalid ID');
            $this->redirect('patient/list');
        }
        
        $id = (int)$id;
        
        $patient = $this->patientModel->getWithVisits($id);

        if (!$patient) {
            Session::flash('error', 'Patient not found');
            $this->redirect('patient/list');
            return;
        }
        

        // Fetch visits separately if not included by getWithVisits
        if (!isset($patient->visits)) {
            try {
                $pdo = Database::getInstance();
                $stmt = $pdo->prepare("
                    SELECT v.*, u.name as doctor_name
                    FROM visits v
                    LEFT JOIN users u ON v.doctor_id = u.id
                    WHERE v.patient_id = ?
                    ORDER BY v.visit_date DESC
                ");
                $stmt->execute([$id]);
                $patient->visits = $stmt->fetchAll();
            } catch (Exception $e) {
                error_log("Error fetching visits: " . $e->getMessage());
                $patient->visits = [];
            }
        }

        // Fetch the patient's previous prescriptions
        try {
            $prescriptionModel = new Prescription();
            $patient->prescriptions = $prescriptionModel->getByPatient($id, 5);
        } catch (Exception $e) {
            error_log("Error fetching prescriptions: " . $e->getMessage());
            $patient->prescriptions = [];
        }

        // Extended patient record
        $patient->kin = $this->patientModel->getNextOfKin($id);
        $patient->allergies = $this->patientModel->getAllergies($id);
        $patient->conditions = $this->patientModel->getConditions($id);
        $patient->documents = $this->patientModel->getDocuments($id);
        $patient->insurance = (new PatientInsurance())->getByPatient($id);

        Audit::log('patient.record_viewed', 'Patient #' . $id . ' (' . $patient->name . ')');
        $this->view('patients.view', ['patient' => $patient]);
    }

    /**
     * Add a next-of-kin contact
     */
    public function addKin($patientId)
    {
        $patientId = validateId($patientId, 'patient/list');
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $relationship = trim($_POST['relationship'] ?? '');

        if ($name === '' || $phone === '' || $relationship === '') {
            Session::flash('error', 'Name, relationship and phone are required');
            $this->redirect('patient/views/' . $patientId);
            return;
        }

        $this->patientModel->addNextOfKin([
            'patient_id' => $patientId,
            'name' => $name,
            'relationship' => $relationship,
            'phone' => $phone,
            'is_primary' => isset($_POST['is_primary']) ? 1 : 0
        ]);

        Session::flash('success', 'Next of kin added');
        $this->redirect('patient/views/' . $patientId);
    }

    public function deleteKin($patientId, $id)
    {
        $patientId = validateId($patientId, 'patient/list');
        $this->patientModel->deleteNextOfKin(validateId($id, 'patient/list'), $patientId);
        Session::flash('success', 'Contact removed');
        $this->redirect('patient/views/' . $patientId);
    }

    /**
     * Record an allergy
     */
    public function addAllergy($patientId)
    {
        $patientId = validateId($patientId, 'patient/list');
        $allergen = trim($_POST['allergen'] ?? '');
        $severity = in_array($_POST['severity'] ?? '', ['mild', 'moderate', 'severe'])
            ? $_POST['severity'] : 'moderate';

        if ($allergen === '') {
            Session::flash('error', 'Allergen is required');
            $this->redirect('patient/views/' . $patientId);
            return;
        }

        $this->patientModel->addAllergy([
            'patient_id' => $patientId,
            'allergen' => $allergen,
            'reaction' => trim($_POST['reaction'] ?? '') ?: null,
            'severity' => $severity,
            'noted_by' => Auth::id()
        ]);

        Session::flash('success', 'Allergy recorded');
        $this->redirect('patient/views/' . $patientId);
    }

    public function deleteAllergy($patientId, $id)
    {
        $patientId = validateId($patientId, 'patient/list');
        $this->patientModel->deleteAllergy(validateId($id, 'patient/list'), $patientId);
        Session::flash('success', 'Allergy removed');
        $this->redirect('patient/views/' . $patientId);
    }

    /**
     * Record a chronic condition
     */
    public function addCondition($patientId)
    {
        $patientId = validateId($patientId, 'patient/list');
        $name = trim($_POST['condition_name'] ?? '');

        if ($name === '') {
            Session::flash('error', 'Condition name is required');
            $this->redirect('patient/views/' . $patientId);
            return;
        }

        $this->patientModel->addCondition([
            'patient_id' => $patientId,
            'condition_name' => $name,
            'status' => ($_POST['status'] ?? '') === 'resolved' ? 'resolved' : 'active',
            'diagnosed_at' => ($_POST['diagnosed_at'] ?? '') ?: null,
            'notes' => trim($_POST['notes'] ?? '') ?: null
        ]);

        Session::flash('success', 'Condition recorded');
        $this->redirect('patient/views/' . $patientId);
    }

    public function deleteCondition($patientId, $id)
    {
        $patientId = validateId($patientId, 'patient/list');
        $this->patientModel->deleteCondition(validateId($id, 'patient/list'), $patientId);
        Session::flash('success', 'Condition removed');
        $this->redirect('patient/views/' . $patientId);
    }

    /**
     * Upload a patient document (national ID, referral letter, insurance card)
     */
    public function uploadDocument($patientId)
    {
        $patientId = validateId($patientId, 'patient/list');

        if (empty($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', 'Please choose a file to upload');
            $this->redirect('patient/views/' . $patientId);
            return;
        }

        $file = $_FILES['document'];
        $allowed = ['national-id', 'referral-letter', 'insurance-card', 'consent', 'lab-form', 'other'];
        $docType = in_array($_POST['doc_type'] ?? '', $allowed) ? $_POST['doc_type'] : 'other';
        $title = trim($_POST['title'] ?? '') ?: basename($file['name']);

        if ($file['size'] > 5 * 1024 * 1024) {
            Session::flash('error', 'File exceeds the 5MB limit');
            $this->redirect('patient/views/' . $patientId);
            return;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
            Session::flash('error', 'Only PDF, JPG and PNG files are allowed');
            $this->redirect('patient/views/' . $patientId);
            return;
        }

        // Verify the real content type, not just the file extension
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $allowedMime = [
                'pdf'  => ['application/pdf'],
                'jpg'  => ['image/jpeg'],
                'jpeg' => ['image/jpeg'],
                'png'  => ['image/png']
            ];
            if (!in_array($mime, $allowedMime[$ext] ?? [], true)) {
                Session::flash('error', 'File content does not match its extension');
                $this->redirect('patient/views/' . $patientId);
                return;
            }
        }

        $dir = STORAGE_PATH . 'documents' . DS . $patientId;
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $filename = uniqid('doc_') . '.' . $ext;
        $path = $dir . DS . $filename;

        if (!move_uploaded_file($file['tmp_name'], $path)) {
            Session::flash('error', 'Upload failed');
            $this->redirect('patient/views/' . $patientId);
            return;
        }

        $this->patientModel->addDocument([
            'patient_id' => $patientId,
            'doc_type' => $docType,
            'title' => $title,
            'file_path' => 'documents/' . $patientId . '/' . $filename,
            'notes' => trim($_POST['notes'] ?? '') ?: null,
            'uploaded_by' => Auth::id()
        ]);

        Session::flash('success', 'Document uploaded');
        $this->redirect('patient/views/' . $patientId);
    }

    /**
     * Serve a stored document to authorized staff only
     */
    public function document($id)
    {
        $doc = $this->patientModel->getDocument(validateId($id, 'patient/list'));
        $path = $doc ? STORAGE_PATH . str_replace('/', DS, $doc->file_path) : null;

        if (!$doc || !$path || !is_file($path)) {
            Session::flash('error', 'Document not found');
            $this->redirect('patient/list');
            return;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'][$ext] ?? 'application/octet-stream';

        Audit::log('patient.document_served', 'Doc #' . $doc->id . ' for patient #' . $doc->patient_id);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . basename($doc->title) . '.' . $ext . '"');
        readfile($path);
        exit;
    }

    public function deleteDocument($patientId, $id)
    {
        $patientId = validateId($patientId, 'patient/list');
        $doc = $this->patientModel->getDocument(validateId($id, 'patient/list'));

        if ($doc && (int)$doc->patient_id === $patientId) {
            $path = STORAGE_PATH . str_replace('/', DS, $doc->file_path);
            if (is_file($path)) unlink($path);
            $this->patientModel->deleteDocument($doc->id, $patientId);
            Session::flash('success', 'Document removed');
        }

        $this->redirect('patient/views/' . $patientId);
    }

    /**
     * Show the edit-patient page
     */
    public function edit($id)
    {

        if (!is_numeric($id) || $id <= 0) {
            session::flash('error', 'Invalid ID');
            $this->redirect('patient/list');
        }

        $id = (int)$id;

        $patient = $this->patientModel->find($id);
        if (!$patient) {
            Session::flash('error', 'Patient not found');
            $this->redirect('patient/list');
        }
        $this->view('patients.edit', ['patient' => $patient]);
    }

    /**
     * Update a patient
     */
    public function update($id)
    {

        if (!is_numeric($id) || $id <= 0) {
            session::flash('error', 'Invalid ID');
            $this->redirect('patient/list');
        }

        $id = (int)$id;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('patient/list');
        }

        if (!CSRF::validate($_POST['csrf_token'] ?? '')) {
            Session::flash('error', 'Invalid security token');
            $this->redirect('patient/edit/' . $id);
            return;
        }

        error_log("Updating patient ID: " . $id);

        $data = [
            'national_id' => $_POST['national_id'] ?? null,
            'name' => $_POST['name'],
            'birth_date' => $_POST['birth_date'] ?? null,
            'phone' => $_POST['phone'],
            'gender' => $_POST['gender'] ?? null,
            'blood_type' => $_POST['blood_type'] ?? null,
            'address' => $_POST['address'] ?? null,
            'county' => $_POST['county'] ?? null,
            'sub_county' => $_POST['sub_county'] ?? null
        ];

        if (empty($data['name'])) {
            Session::flash('error', 'Name is required');
            $this->redirect('patient/edit/' . $id);
            return;
        }

        if (empty($data['phone'])) {
            Session::flash('error', 'Phone number is required');
            $this->redirect('patient/edit/' . $id);
            return;
        }

        if ($this->patientModel->update($id, $data)) {
            Audit::log('patient.updated', 'Patient #' . $id . ' (' . $data['name'] . ')');
            Session::flash('success', 'Patient details updated');
        } else {
            Session::flash('error', 'An error occurred while updating');
        }

        $this->redirect('patient/views/' . $id);
    }
}
