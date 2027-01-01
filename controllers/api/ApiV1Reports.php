<?php
// controllers/api/ApiV1Reports.php

class ApiV1Reports extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('view_reports')) return;

        $orgId = ApiAuth::organizationId();
        $date = $_GET['date'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->error(422, 'validation', 'date must be YYYY-MM-DD');
            return;
        }
        $p = ['o' => $orgId, 'd' => $date];

        $q = function ($sql, $params) {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetch();
        };

        $visits = $q(
            "SELECT COUNT(*) AS total,
                    SUM(visit_type = 'emergency') AS emergency,
                    SUM(visit_type = 'ipd') AS ipd
             FROM visits WHERE DATE(visit_date) = :d", ['d' => $date]);

        $revenue = $q(
            "SELECT COALESCE(SUM(amount),0) AS collected, COUNT(*) AS receipts
             FROM payments WHERE organization_id = :o AND DATE(paid_at) = :d", $p);

        $invoiced = $q(
            "SELECT COALESCE(SUM(total),0) AS invoiced,
                    COALESCE(SUM(balance),0) AS outstanding,
                    COUNT(*) AS invoices
             FROM invoices WHERE organization_id = :o AND DATE(created_at) = :d", $p);

        $queue = $this->pdo->prepare(
            "SELECT stage, status, COUNT(*) AS c FROM queue_entries
             WHERE organization_id = :o AND queue_date = :d GROUP BY stage, status");
        $queue->execute($p);

        $this->ok([
            'date' => $date,
            'visits' => $visits,
            'revenue' => $revenue,
            'billing' => $invoiced,
            'queue' => $queue->fetchAll(),
        ]);
    }
}
