<?php
// controllers/DashboardController.php

use FFI\Exception;

class DashboardController extends Controller
{
    // Middleware is declared first
    public function middleware()
    {
        return [
            'index' => [ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST, ROLE_SECRETARY],
            'stats' => [ROLE_ADMIN],
            'reports' => [ROLE_ADMIN, ROLE_DOCTOR]
        ];
    }

    // No __construct needed: the Router runs middleware before dispatching

    public function index()
    {
        if (!Auth::check()) {
            $this->redirect('auth/login');
            return;
        }
        try {
            // Fetch real data from the database
            $prescriptionModel = new Prescription();
            $medicineModel = new Medicine();
            $impactData = $this->getImpactData();

            $data = [
                'todayPrescriptions' => $prescriptionModel->getTodayCount(),
                'pendingPrescriptions' => $prescriptionModel->getPendingCount(),
                'totalItems' => count($medicineModel->getAllWithStock()),
                'weeklyAverage' => $this->calculateWeeklyAverage(),
                'recentActivities' => $this->getRecentActivities(),
                'impact_row' => $impactData['row'],
                'impact_quantity' => $impactData['quantity'],
                'impact_department' => $impactData['department'],
                'impact_category' => $impactData['category'],
                'impact_rating' => $impactData['rating'],
                'weeklySeries' => $this->getWeeklySeries(),
                'stockBuckets' => $this->getStockBuckets()
            ];
            $this->view('dashboard.index', $data);
        } catch (Exception $e) {
            error_log("Dashboard error: " . $e->getMessage());

            // Fallback data in case of error
            $this->view('dashboard.index', [
                'todayPrescriptions' => 0,
                'pendingPrescriptions' => 0,
                'totalItems' => 0,
                'weeklyAverage' => '30',
                'impact_row' => 0,
                'impact_quantity' => 0,
                'impact_department' => 0,
                'impact_category' => 0,
                'impact_rating' => 0,
                'weeklySeries' => [],
                'stockBuckets' => ['good' => 0, 'low' => 0, 'critical' => 0]
            ]);
        }
    }

    /**
     * Fetch request impact data from the database
     */
    private function getImpactData()
    {
        $pdo = Database::getInstance();

        // 1. Row count (prescriptions created today)
        $row = $pdo->query("SELECT COUNT(*) as count FROM prescriptions WHERE DATE(created_at) = CURDATE()")->fetch()->count;

        // 2. Quantity (total prescribed medicine quantity today)
        $quantity = $pdo->query("
            SELECT COALESCE(SUM(pi.quantity), 0) as total
            FROM prescription_items pi
            JOIN prescriptions p ON pi.prescription_id = p.id
            WHERE DATE(p.created_at) = CURDATE()
        ")->fetch()->total;

        // 3. Active departments (departments with prescriptions today)
        $department = $pdo->query("
            SELECT COUNT(DISTINCT v.department_id) as count
            FROM visits v
            JOIN prescriptions p ON v.id = p.visit_id
            WHERE DATE(p.created_at) = CURDATE()
        ")->fetch()->count;

        // 4. Categories (distinct medicines prescribed today)
        $category = $pdo->query("
            SELECT COUNT(DISTINCT pi.medicine_id) as count
            FROM prescription_items pi
            JOIN prescriptions p ON pi.prescription_id = p.id
            WHERE DATE(p.created_at) = CURDATE()
        ")->fetch()->count;

        // 5. Rating (average of today's evaluations, if any)
        $rating = $pdo->query("
            SELECT COALESCE(AVG(e.rating), 0) as avg
            FROM evaluations e
            WHERE DATE(e.created_at) = CURDATE()
        ")->fetch()->avg;

        return [
            'row' => $row,
            'quantity' => $quantity,
            'department' => $department > 0 ? $department : 1,
            'category' => $category > 0 ? $category : 1,
            'rating' => $rating > 0 ? round($rating, 1) : 5
        ];
    }

    public function stats()
    {
        // Only Admin can access this
        $this->view('dashboard.stats');
    }

    private function calculateWeeklyAverage()
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query("
                SELECT COALESCE(AVG(daily_count), 30) as avg_count
                FROM (
                    SELECT COUNT(*) as daily_count
                    FROM prescriptions
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    GROUP BY DATE(created_at)
                ) as daily
            ");
            $result = $stmt->fetch();
            return round($result->avg_count);
        } catch (Exception $e) {
            error_log("Error calculating average: " . $e->getMessage());
            return '30';
        }
    }

    private function getWeeklySeries()
    {
        try {
            $pdo = Database::getInstance();
            $rows = $pdo->query("
                SELECT DATE(created_at) as d, COUNT(*) as c
                FROM prescriptions
                WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                GROUP BY DATE(created_at)
            ")->fetchAll();
            $byDay = [];
            foreach ($rows as $r) {
                $byDay[$r->d] = (int)$r->c;
            }
            $out = [];
            for ($i = 6; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-$i day"));
                $out[] = ['label' => date('D', strtotime($d)), 'count' => $byDay[$d] ?? 0];
            }
            return $out;
        } catch (Exception $e) {
            error_log("Error building weekly series: " . $e->getMessage());
            return [];
        }
    }

    private function getStockBuckets()
    {
        try {
            $pdo = Database::getInstance();
            $r = $pdo->query("
                SELECT
                    SUM(CASE WHEN stock <= m.critical_quantity THEN 1 ELSE 0 END) as critical,
                    SUM(CASE WHEN stock > m.critical_quantity AND stock <= m.min_quantity THEN 1 ELSE 0 END) as low,
                    SUM(CASE WHEN stock > m.min_quantity THEN 1 ELSE 0 END) as good
                FROM (
                    SELECT m.id,
                           COALESCE(SUM(CASE WHEN it.type = 'add' THEN it.quantity ELSE 0 END), 0) -
                           COALESCE(SUM(CASE WHEN it.type = 'remove' THEN it.quantity ELSE 0 END), 0) as stock
                    FROM medicines m
                    LEFT JOIN inventory_transactions it ON it.medicine_id = m.id
                    GROUP BY m.id
                ) s
                JOIN medicines m ON m.id = s.id
            ")->fetch();
            return [
                'good' => (int)($r->good ?? 0),
                'low' => (int)($r->low ?? 0),
                'critical' => (int)($r->critical ?? 0)
            ];
        } catch (Exception $e) {
            error_log("Error building stock buckets: " . $e->getMessage());
            return ['good' => 0, 'low' => 0, 'critical' => 0];
        }
    }

    private function getRecentActivities()
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->query("
            SELECT it.*, u.name as user_name, m.name as medicine_name
            FROM inventory_transactions it
            JOIN users u ON it.user_id = u.id
            JOIN medicines m ON it.medicine_id = m.id
            ORDER BY it.created_at DESC
            LIMIT 10
        ");
        return $stmt->fetchAll();
    }
}
