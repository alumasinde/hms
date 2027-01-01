<?php
// controllers/RadiologyController.php
// Imaging orders: request -> scan -> report -> verify (like the lab flow).

class RadiologyController extends Controller
{
    private $orderModel;
    private $patientModel;

    public function __construct()
    {
        $this->orderModel = new ImagingOrder();
        $this->patientModel = new Patient();
    }

    public function middleware()
    {
        $img = ['perm:manage_imaging'];
        return [
            'list'       => $img,
            'create'     => $img,
            'store'      => $img,
            'views'      => $img,
            'schedule'   => $img,
            'startScan'  => $img,
            'saveReport' => $img,
            'verify'     => $img,
            'cancel'     => $img,
        ];
    }

    public function list()
    {
        $status = $_GET['status'] ?? null;
        [$orders, $pager] = $this->orderModel->getWorklistPage(
            $_SESSION['organization_id'], $status ?: null
        );
        $this->view('radiology.list', [
            'orders' => $orders,
            'pager' => $pager,
            'status' => $status,
        ]);
    }

    public function create()
    {
        $patientId = $_GET['patient_id'] ?? null;
        $patient = $patientId ? $this->patientModel->find($patientId) : null;

        $this->view('radiology.create', [
            'patients' => $this->patientModel->all(),
            'patient' => $patient,
            'visitId' => $_GET['visit_id'] ?? null,
        ]);
    }

    public function store()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('radiology/list');
        }

        $patientId = (int)($_POST['patient_id'] ?? 0);
        $bodyPart = trim($_POST['body_part'] ?? '');
        $modality = in_array($_POST['modality'] ?? '', ['xray', 'ultrasound', 'ct', 'mri', 'mammogram', 'other'], true)
            ? $_POST['modality'] : 'xray';

        if (!$this->patientModel->find($patientId) || $bodyPart === '') {
            Session::flash('error', 'Patient and body part are required');
            $this->redirect('radiology/create');
            return;
        }

        $orgId = $_SESSION['organization_id'];
        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();
            $orderNo = (new DocumentCounter())->next('imaging_order', $orgId);
            $visitId = ($_POST['visit_id'] ?? '') ?: null;

            $id = $this->orderModel->create([
                'organization_id' => $orgId,
                'order_no' => $orderNo,
                'patient_id' => $patientId,
                'visit_id' => $visitId,
                'modality' => $modality,
                'body_part' => $bodyPart,
                'clinical_question' => trim($_POST['clinical_question'] ?? '') ?: null,
                'priority' => in_array($_POST['priority'] ?? '', ['routine', 'urgent', 'stat'], true)
                    ? $_POST['priority'] : 'routine',
                'status' => 'requested',
                'created_by' => Auth::id(),
            ]);

            if ($visitId) {
                $queue = new QueueEntry();
                $queue->advance((int)$visitId, 'radiology', $orgId, $queue->departmentForStage('radiology'));
            }

            $pdo->commit();
            Audit::log('imaging.ordered', "$orderNo for patient #$patientId");
            Session::flash('success', "Imaging order $orderNo created");
            $this->redirect('radiology/views/' . $id);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('Imaging order error: ' . $e->getMessage());
            Session::flash('error', 'Could not create the order');
            $this->redirect('radiology/create');
        }
    }

    public function views($id)
    {
        $id = validateId($id, 'radiology/list');
        $order = $this->orderModel->getWithDetails($id);
        if (!$order) {
            Session::flash('error', 'Order not found');
            $this->redirect('radiology/list');
            return;
        }
        $this->view('radiology.view', ['order' => $order]);
    }

    public function schedule($id)
    {
        $id = validateId($id, 'radiology/list');
        $order = $this->orderModel->find($id);
        $at = strtotime($_POST['scheduled_for'] ?? '');
        if (!$order || $order->status !== 'requested' || !$at) {
            Session::flash('error', 'Order cannot be scheduled');
            $this->redirect('radiology/views/' . $id);
            return;
        }
        $this->orderModel->update($id, [
            'status' => 'scheduled',
            'scheduled_for' => date('Y-m-d H:i:s', $at),
        ]);
        $this->redirect('radiology/views/' . $id);
    }

    public function startScan($id)
    {
        $id = validateId($id, 'radiology/list');
        $order = $this->orderModel->find($id);
        if ($order && in_array($order->status, ['requested', 'scheduled'], true)) {
            $this->orderModel->update($id, ['status' => 'scanning']);
        }
        $this->redirect('radiology/views/' . $id);
    }

    public function saveReport($id)
    {
        $id = validateId($id, 'radiology/list');
        $order = $this->orderModel->find($id);
        $report = trim($_POST['report_text'] ?? '');

        if (!$order || !in_array($order->status, ['scanning', 'reported'], true) || $report === '') {
            Session::flash('error', 'Order is not ready for a report');
            $this->redirect('radiology/views/' . $id);
            return;
        }

        $this->orderModel->update($id, [
            'status' => 'reported',
            'report_text' => $report,
            'reported_by' => Auth::id(),
            'reported_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::log('imaging.reported', "Order #{$id}");
        Session::flash('success', 'Report saved; awaiting verification');
        $this->redirect('radiology/views/' . $id);
    }

    /**
     * Verify a report; verifier must differ from the reporter.
     */
    public function verify($id)
    {
        $id = validateId($id, 'radiology/list');
        $order = $this->orderModel->find($id);

        if (!$order || $order->status !== 'reported') {
            Session::flash('error', 'Only reported orders can be verified');
            $this->redirect('radiology/views/' . $id);
            return;
        }
        if (!Auth::can('verify_imaging')) {
            Session::flash('error', 'You do not have permission to verify reports');
            $this->redirect('radiology/views/' . $id);
            return;
        }
        if ((int)$order->reported_by === (int)Auth::id()) {
            Session::flash('error', 'Reports must be verified by a different user');
            $this->redirect('radiology/views/' . $id);
            return;
        }

        $this->orderModel->update($id, [
            'status' => 'verified',
            'verified_by' => Auth::id(),
            'verified_at' => date('Y-m-d H:i:s'),
        ]);
        Audit::log('imaging.verified', "Order #$id");

        Notify::send($_SESSION['organization_id'], 'Imaging report verified',
            'Report ready for ' . $order->order_no,
            ['user_id' => $order->created_by, 'type' => 'info', 'link' => 'radiology/views/' . $id]);
        Webhook::dispatch($_SESSION['organization_id'], 'imaging.verified',
            ['order_id' => $id, 'order_no' => $order->order_no, 'patient_id' => $order->patient_id]);

        if ($order->visit_id) {
            $queue = new QueueEntry();
            $queue->advance($order->visit_id, 'consultation', $_SESSION['organization_id'],
                $queue->departmentForStage('consultation'));
        }

        Session::flash('success', 'Report verified');
        $this->redirect('radiology/views/' . $id);
    }

    public function cancel($id)
    {
        $id = validateId($id, 'radiology/list');
        $order = $this->orderModel->find($id);
        if ($order && !in_array($order->status, ['verified', 'cancelled'], true)) {
            $this->orderModel->update($id, ['status' => 'cancelled']);
            Audit::log('imaging.cancelled', "Order #$id");
        }
        $this->redirect('radiology/list');
    }
}
