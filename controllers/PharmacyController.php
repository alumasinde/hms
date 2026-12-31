<?php
// controllers/PharmacyController.php

class PharmacyController extends Controller
{
    private $prescriptionModel;
    private $medicineModel;

    public function __construct()
    {
        $this->prescriptionModel = new Prescription();
        $this->medicineModel = new Medicine();
    }

    public function middleware()
    {
        return [
            'queue' => [ROLE_PHARMACIST, ROLE_ADMIN],
            'dispense' => [ROLE_PHARMACIST, ROLE_ADMIN],
            'inventory' => [ROLE_PHARMACIST, ROLE_ADMIN]
        ];
    }

    public function queue()
    {
        $pending = $this->prescriptionModel->getPending();
        $data = [
            'prescriptions' => $pending,
            'todayPrescriptions' => $this->prescriptionModel->getTodayCount(),
            'pendingPrescriptions' => $this->prescriptionModel->getPendingCount()
        ];

        // Note: the view directory is named 'pharmacys'
        $this->view('pharmacys.queue', $data);
    }

    public function dispense($id)
    {
      

        if (!is_numeric($id) || $id <= 0) {
            session::flash('error', 'Invalid ID');
            $this->redirect('patient/list');
        }

        $id = (int)$id;


        $medicine = $this->medicineModel->find($id);

        if (!$medicine) {
            Session::flash('error', 'Medicine not found');
            $this->redirect('medicine/list');
            return;
        }

        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $csrfToken = $headers['X-CSRF-TOKEN'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!CSRF::validate($csrfToken)) {
            $this->json(['error' => 'Invalid security token'], 403);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['error' => 'Invalid request method'], 405);
            return;
        }


        $prescription = $this->prescriptionModel->find($id);
        if (!$prescription) {
            $this->json(['error' => 'Prescription not found'], 404);
            return;
        }


        if ($prescription->status !== STATUS_PENDING) {
            $this->json(['error' => 'Prescription has already been dispensed'], 400);
            return;
        }

        // Verify stock availability
        $items = $this->prescriptionModel->getItems($id);

        if (empty($items)) {
            $this->json(['error' => 'Prescription contains no medicines'], 400);
            return;
        }

        $errors = [];

        foreach ($items as $item) {
            $currentStock = $this->medicineModel->getCurrentStock($item->medicine_id);
            if ($currentStock < $item->quantity) {
                $medicine = $this->medicineModel->find($item->medicine_id);
                $medicineName = $medicine ? $medicine->name : 'Unknown';
                $errors[] = "{$medicineName} is not available in the required quantity (required: {$item->quantity}, available: $currentStock)";
            }
        }
    

        if (!empty($errors)) {
            $this->json(['error' => implode('\n', $errors)], 400);
            return;
        }

        // Start a transaction
        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();

            // Deduct stock for each medicine
            foreach ($items as $item) {
                $deducted = $this->medicineModel->deductStock(
                    $item->medicine_id,
                    $item->quantity,
                    $id,
                    'prescription',
                    Auth::id()
                );

                if (!$deducted) {
                    throw new Exception("Failed to deduct stock for medicine ID: {$item->medicine_id}");
                }
            }
            

            // Update the prescription status
            $updated = $this->prescriptionModel->update($id, [
                'status' => STATUS_DISPENSED,
                'dispensed_by' => Auth::id(),
                'dispensed_at' => date('Y-m-d H:i:s')
            ]);

            if (!$updated) {
                throw new Exception("Failed to update prescription status");
            }

            // Dispensed: send the patient to billing
            if (!empty($prescription->visit_id) && !empty($_SESSION['organization_id'])) {
                (new QueueEntry())->advance($prescription->visit_id, 'billing', $_SESSION['organization_id']);
            }

            $pdo->commit();

            // Return a success response
            $this->json([
                'success' => true,
                'message' => 'Prescription dispensed successfully'
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Error dispensing prescription: " . $e->getMessage());
            $this->json(['error' => 'An error occurred while dispensing: ' . $e->getMessage()], 500);
        }
    }
}
