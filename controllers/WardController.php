<?php
// controllers/WardController.php
// Inpatient (IPD): ward/bed board, admissions and discharge.

class WardController extends Controller
{
    private $admissionModel;
    private $patientModel;

    public function __construct()
    {
        $this->admissionModel = new Admission();
        $this->patientModel = new Patient();
    }

    public function middleware()
    {
        $ipd = ['perm:manage_ipd'];
        return [
            'board'        => $ipd,
            'admit'        => $ipd,
            'discharge'    => $ipd,
            'setBedStatus' => $ipd,
            'admissions'   => $ipd,
        ];
    }

    /**
     * Ward board: beds with live admissions.
     */
    public function board()
    {
        $this->view('ward.board', [
            'wards' => $this->admissionModel->getWardBoard($_SESSION['organization_id']),
            'patients' => $this->patientModel->all(),
        ]);
    }

    /**
     * Recent admissions / discharges.
     */
    public function admissions()
    {
        $this->view('ward.admissions', [
            'admissions' => $this->admissionModel->getRecent($_SESSION['organization_id'])
        ]);
    }

    /**
     * Admit a patient to a free bed.
     */
    public function admit()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('ward/board');
        }

        $bedId = (int)($_POST['bed_id'] ?? 0);
        $patientId = (int)($_POST['patient_id'] ?? 0);
        $visitId = ($_POST['visit_id'] ?? '') ?: null;

        $bed = Database::getInstance()->prepare("SELECT * FROM beds WHERE id = :b");
        $bed->execute(['b' => $bedId]);
        $bed = $bed->fetch();

        if (!$bed || $bed->status !== 'free' || !$this->patientModel->find($patientId)) {
            Session::flash('error', 'Pick a free bed and a patient');
            $this->redirect('ward/board');
            return;
        }

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            if ($this->admissionModel->getLiveByBed($bedId)) {
                throw new Exception('Bed already occupied');
            }

            $this->admissionModel->create([
                'organization_id' => $_SESSION['organization_id'],
                'patient_id' => $patientId,
                'visit_id' => $visitId,
                'bed_id' => $bedId,
                'reason' => trim($_POST['reason'] ?? '') ?: null,
                'status' => 'admitted',
                'admitted_by' => Auth::id(),
                'admitted_at' => date('Y-m-d H:i:s'),
            ]);
            $pdo->prepare("UPDATE beds SET status = 'occupied' WHERE id = :b")
                ->execute(['b' => $bedId]);

            $pdo->commit();
            Audit::log('ipd.admitted', "Patient #$patientId to bed #$bedId");
            Session::flash('success', 'Patient admitted');
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Admit error: ' . $e->getMessage());
            Session::flash('error', 'Could not admit the patient');
        }
        $this->redirect('ward/board');
    }

    /**
     * Discharge the admission on a bed, with a summary.
     */
    public function discharge($admissionId)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('ward/board');
        }
        $admissionId = validateId($admissionId, 'ward/board');

        $admission = $this->admissionModel->find($admissionId);
        if (!$admission || $admission->status !== 'admitted') {
            Session::flash('error', 'Admission not found');
            $this->redirect('ward/board');
            return;
        }

        $summary = trim($_POST['discharge_summary'] ?? '');
        if ($summary === '') {
            Session::flash('error', 'A discharge summary is required');
            $this->redirect('ward/board');
            return;
        }

        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();
            $this->admissionModel->update($admissionId, [
                'status' => 'discharged',
                'discharged_by' => Auth::id(),
                'discharged_at' => date('Y-m-d H:i:s'),
                'discharge_summary' => $summary,
            ]);
            $pdo->prepare("UPDATE beds SET status = 'cleaning' WHERE id = :b")
                ->execute(['b' => $admission->bed_id]);
            $pdo->commit();
            Audit::log('ipd.discharged', "Admission #$admissionId (patient #{$admission->patient_id})");
            Session::flash('success', 'Patient discharged; bed flagged for cleaning');
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Discharge error: ' . $e->getMessage());
            Session::flash('error', 'Could not discharge');
        }
        $this->redirect('ward/board');
    }

    /**
     * Mark a bed free / blocked / cleaning.
     */
    public function setBedStatus($bedId)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('ward/board');
        }
        $bedId = validateId($bedId, 'ward/board');
        $status = $_POST['status'] ?? '';
        if (!in_array($status, ['free', 'cleaning', 'blocked'], true)) {
            $this->redirect('ward/board');
            return;
        }

        if ($this->admissionModel->getLiveByBed($bedId)) {
            Session::flash('error', 'Bed has a live admission');
            $this->redirect('ward/board');
            return;
        }

        Database::getInstance()->prepare("UPDATE beds SET status = :s WHERE id = :b")
            ->execute(['s' => $status, 'b' => $bedId]);
        $this->redirect('ward/board');
    }
}
