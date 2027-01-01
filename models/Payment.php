<?php
// models/Payment.php

class Payment extends Model
{
    protected $table = 'payments';

    public function getWithAllocations($id)
    {
        $payment = $this->find($id);
        if (!$payment) return null;

        $stmt = $this->pdo->prepare(
            "SELECT a.*, i.invoice_no, p2.name AS patient_name
             FROM payment_allocations a
             JOIN invoices i ON a.invoice_id = i.id
             JOIN patients p2 ON i.patient_id = p2.id
             WHERE a.payment_id = :p"
        );
        $stmt->execute(['p' => $id]);
        $payment->allocations = $stmt->fetchAll();
        return $payment;
    }

    public function getRecent($orgId, $limit = 50)
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, pt.name AS patient_name, u.name AS received_by_name
             FROM {$this->table} p
             LEFT JOIN patients pt ON p.patient_id = pt.id
             LEFT JOIN users u ON p.received_by = u.id
             WHERE p.organization_id = :o
             ORDER BY p.created_at DESC LIMIT :lim"
        );
        $stmt->bindValue('o', $orgId);
        $stmt->bindValue('lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Paginated variant: returns [rows, pager] for views/partials/pagination.php */
    public function getRecentPage($orgId, $per = 25)
    {
        return paginate(
            $this->pdo,
            "SELECT p.*, pt.name AS patient_name, u.name AS received_by_name
             FROM {$this->table} p
             LEFT JOIN patients pt ON p.patient_id = pt.id
             LEFT JOIN users u ON p.received_by = u.id
             WHERE p.organization_id = :o
             ORDER BY p.created_at DESC",
            ['o' => $orgId],
            $per
        );
    }
}
