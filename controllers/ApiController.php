<?php
// controllers/ApiController.php
// Internal AJAX endpoints for the web UI. The versioned public REST
// surface lives in Api\V1\* (see core/ApiRouter.php, routed via /api/v1/...).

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
        // Accepts both form-encoded and JSON request bodies
        $body = request_body();
        $medicineId = (int)($body['medicine_id'] ?? 0);
        $quantity = (float)($body['quantity'] ?? 1);

        $medicineModel = new Medicine();
        $currentStock = $medicineModel->getCurrentStock($medicineId);
        $medicine = $medicineModel->find($medicineId);

        $this->json([
            'available' => $currentStock >= $quantity,
            'current_stock' => $currentStock,
            'medicine_name' => $medicine->name ?? ''
        ]);
    }

    /**
     * Live operational notifications for the signed-in user.
     * Counts come from real data; permission-scoped per area.
     */
    public function getNotifications()
    {
        $notifications = [];
        $pdo = Database::getInstance();
        $orgId = (int)($_SESSION['organization_id'] ?? 0);

        if (Auth::can('manage_medicines') || Auth::can('manage_inventory')) {
            $low = count((new Medicine())->getLowStock());
            if ($low > 0) {
                $notifications[] = [
                    'id' => 'low-stock', 'type' => 'warning',
                    'message' => "$low medicine(s) at or below minimum stock",
                    'link' => 'medicine/alerts'
                ];
            }
        }

        if (Auth::can('dispense_medication')) {
            $pending = (int)$pdo->query(
                "SELECT COUNT(*) AS c FROM prescriptions WHERE status = 'pending'"
            )->fetch()->c;
            if ($pending > 0) {
                $notifications[] = [
                    'id' => 'rx-pending', 'type' => 'info',
                    'message' => "$pending prescription(s) awaiting dispensing",
                    'link' => 'pharmacy/queue'
                ];
            }
        }

        if (Auth::can('manage_lab')) {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) AS c FROM lab_request_items i
                 JOIN lab_requests r ON i.request_id = r.id
                 WHERE r.organization_id = :o AND i.status = 'resulted'"
            );
            $stmt->execute(['o' => $orgId]);
            $unverified = (int)$stmt->fetch()->c;
            if ($unverified > 0) {
                $notifications[] = [
                    'id' => 'lab-unverified', 'type' => 'info',
                    'message' => "$unverified lab result(s) awaiting verification",
                    'link' => 'lab/list'
                ];
            }
        }

        if (Auth::can('manage_billing')) {
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) AS c FROM invoices
                 WHERE organization_id = :o AND status IN ('open','partially-paid')"
            );
            $stmt->execute(['o' => $orgId]);
            $open = (int)$stmt->fetch()->c;
            if ($open > 0) {
                $notifications[] = [
                    'id' => 'open-invoices', 'type' => 'info',
                    'message' => "$open open invoice(s) with outstanding balance",
                    'link' => 'billing/list'
                ];
            }
        }

        // Persistent notifications (from jobs and event hooks)
        foreach (Notify::unreadForUser(Auth::id(), $orgId) as $n) {
            $notifications[] = [
                'id' => 'n' . $n->id,
                'type' => $n->type,
                'message' => $n->title . ($n->body ? ' - ' . $n->body : ''),
                'link' => $n->link ?? 'notify/list',
            ];
        }

        $this->json([
            'count' => count($notifications),
            'notifications' => $notifications
        ]);
    }
}
