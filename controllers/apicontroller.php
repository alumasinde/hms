<?php
// controllers/ApiController.php

class ApiController extends Controller
{
    public function middleware()
    {
        return [
            'searchMedicines' => ['perm:manage_medicines', 'perm:view_prescription'],
            'checkMedicine' => ['perm:manage_medicines', 'perm:view_prescription'],
            'getNotifications' => ['__auth']
        ];
    }

    public function searchMedicines()
    {
        $keyword = $_GET['q'] ?? '';
        if (strlen($keyword) < 2) {
            $this->json([]);
        }

        $medicineModel = new Medicine();
        $results = $medicineModel->search($keyword);
        $this->json($results);
    }

    public function checkMedicine()
    {
        $medicineId = $_POST['medicine_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;

        $medicineModel = new Medicine();
        $currentStock = $medicineModel->getCurrentStock($medicineId);
        $medicine = $medicineModel->find($medicineId);

        $this->json([
            'available' => $currentStock >= $quantity,
            'current_stock' => $currentStock,
            'medicine_name' => $medicine->name ?? ''
        ]);
    }

    public function getNotifications()
    {
        // Demo data
        $notifications = [
            ['id' => 1, 'message' => 'You have 3 medicines with low stock', 'type' => 'warning'],
            ['id' => 2, 'message' => 'New prescription pending', 'type' => 'info']
        ];

        $this->json([
            'count' => count($notifications),
            'notifications' => $notifications
        ]);
    }
}
