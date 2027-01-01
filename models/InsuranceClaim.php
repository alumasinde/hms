<?php
// models/InsuranceClaim.php

class InsuranceClaim extends Model
{
    protected $table = 'insurance_claims';

    private function listQuery($orgId, $status = null)
    {
        $sql = "SELECT c.*, p.name AS patient_name, p.patient_no,
                       i.name AS insurer_name, inv.invoice_no
                FROM {$this->table} c
                JOIN patients p ON c.patient_id = p.id
                JOIN insurers i ON c.insurer_id = i.id
                JOIN invoices inv ON c.invoice_id = inv.id
                WHERE c.organization_id = :o";
        $params = ['o' => $orgId];
        if ($status) {
            $sql .= " AND c.status = :s";
            $params['s'] = $status;
        }
        $sql .= " ORDER BY c.created_at DESC";
        return [$sql, $params];
    }

    public function getList($orgId, $status = null)
    {
        [$sql, $params] = $this->listQuery($orgId, $status);
        $stmt = $this->pdo->prepare($sql . " LIMIT 200");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Paginated variant: returns [rows, pager] for views/partials/pagination.php */
    public function getListPage($orgId, $status = null, $per = 25)
    {
        [$sql, $params] = $this->listQuery($orgId, $status);
        return paginate($this->pdo, $sql, $params, $per);
    }

    public function getWithDetails($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.*, p.name AS patient_name, p.patient_no,
                    i.name AS insurer_name, i.payer_type,
                    pi.member_no, pi.policy_name,
                    inv.invoice_no, inv.total AS invoice_total, inv.balance AS invoice_balance,
                    u.name AS created_by_name
             FROM {$this->table} c
             JOIN patients p ON c.patient_id = p.id
             JOIN insurers i ON c.insurer_id = i.id
             JOIN patient_insurance pi ON c.patient_insurance_id = pi.id
             JOIN invoices inv ON c.invoice_id = inv.id
             LEFT JOIN users u ON c.created_by = u.id
             WHERE c.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }
}
