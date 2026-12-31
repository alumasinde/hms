<?php
// controllers/DashboardController.php

use FFI\Exception;

class DashboardController extends Controller
{
    // Middleware is declared first
    public function middleware()
    {
        return [
            'index' => ['__auth'],
            'stats' => ['perm:view_reports'],
            'reports' => ['perm:view_reports']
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

            $data = [
                'todayPrescriptions' => $prescriptionModel->getTodayCount(),
                'pendingPrescriptions' => $prescriptionModel->getPendingCount(),
                'totalItems' => count($medicineModel->getAllWithStock()),
                'weeklyAverage' => $this->calculateWeeklyAverage(),
                'recentActivities' => $this->getRecentActivities(),
                'snapshot' => $this->getTodaySnapshot(),
                'facilityName' => $this->getFacilityName(),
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
                'snapshot' => [
                    'visits' => 0, 'in_queue' => 0, 'lab_pending' => 0,
                    'unpaid' => 0, 'collected' => 0, 'appointments' => 0,
                    'claims' => 0, 'referrals' => 0, 'rx_pending' => 0
                ],
                'facilityName' => '',
                'weeklySeries' => [],
                'stockBuckets' => ['good' => 0, 'low' => 0, 'critical' => 0]
            ]);
        }
    }

    /**
     * Hospital-wide snapshot for today: visits, live queue,
     * pending lab work, billing position and collections
     */
    private function getTodaySnapshot()
    {
        $pdo = Database::getInstance();
        $orgId = (int)($_SESSION['organization_id'] ?? 0);

        $visits = $pdo->query(
            "SELECT COUNT(*) AS c FROM visits WHERE DATE(visit_date) = CURDATE()"
        )->fetch()->c;

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS c FROM queue_entries
             WHERE organization_id = :o AND queue_date = CURDATE()
               AND status IN ('waiting','called','in-progress')"
        );
        $stmt->execute(['o' => $orgId]);
        $inQueue = $stmt->fetch()->c;

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS c FROM lab_requests
             WHERE organization_id = :o
               AND status NOT IN ('verified','cancelled')"
        );
        $stmt->execute(['o' => $orgId]);
        $labPending = $stmt->fetch()->c;

        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(balance), 0) AS b FROM invoices
             WHERE organization_id = :o AND status IN ('open','partially-paid')"
        );
        $stmt->execute(['o' => $orgId]);
        $unpaid = $stmt->fetch()->b;

        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0) AS t FROM payments
             WHERE organization_id = :o AND DATE(paid_at) = CURDATE()"
        );
        $stmt->execute(['o' => $orgId]);
        $collected = $stmt->fetch()->t;

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS c FROM appointments
             WHERE organization_id = :o AND DATE(scheduled_at) = CURDATE()
               AND status IN ('scheduled','confirmed')"
        );
        $stmt->execute(['o' => $orgId]);
        $appts = $stmt->fetch()->c;

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS c FROM insurance_claims
             WHERE organization_id = :o AND status IN ('draft','submitted')"
        );
        $stmt->execute(['o' => $orgId]);
        $claims = $stmt->fetch()->c;

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS c FROM referrals
             WHERE organization_id = :o AND status = 'issued'"
        );
        $stmt->execute(['o' => $orgId]);
        $referrals = $stmt->fetch()->c;

        $rxPending = $pdo->query(
            "SELECT COUNT(*) AS c FROM prescriptions WHERE status = 'pending'"
        )->fetch()->c;

        return [
            'visits' => (int)$visits,
            'in_queue' => (int)$inQueue,
            'lab_pending' => (int)$labPending,
            'unpaid' => (float)$unpaid,
            'collected' => (float)$collected,
            'appointments' => (int)$appts,
            'claims' => (int)$claims,
            'referrals' => (int)$referrals,
            'rx_pending' => (int)$rxPending
        ];
    }

    private function getFacilityName()
    {
        $orgId = (int)($_SESSION['organization_id'] ?? 0);
        if (!$orgId) return '';
        $stmt = Database::getInstance()->prepare(
            "SELECT name FROM organizations WHERE id = :o"
        );
        $stmt->execute(['o' => $orgId]);
        $row = $stmt->fetch();
        return $row ? $row->name : '';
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
