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
            'queue' => ['perm:dispense_medication'],
            'dispense' => ['perm:dispense_medication'],
            'inventory' => ['perm:manage_inventory']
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

        $this->view('pharmacy.queue', $data);
    }

    public function dispense($id)
    {
      

        if (!is_numeric($id) || $id <= 0) {
            session::flash('error', 'Invalid ID');
            $this->redirect('patient/list');
        }

        $id = (int)$id;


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

            Audit::log('prescription.dispensed', 'Prescription #' . $id);
            Notify::send($_SESSION['organization_id'], 'Prescription dispensed',
                'Prescription #' . $id . ' ready; patient sent to billing',
                ['user_id' => $prescription->doctor_id ?? null, 'type' => 'info', 'link' => 'prescription/views/' . $id]);
            Webhook::dispatch($_SESSION['organization_id'], 'prescription.dispensed', [
                'prescription_id' => (int)$id,
                'patient_id' => (int)$prescription->patient_id,
                'visit_id' => (int)($prescription->visit_id ?? 0) ?: null,
            ]);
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
