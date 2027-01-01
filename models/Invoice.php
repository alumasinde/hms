<?php
// models/Invoice.php

class Invoice extends Model
{
    protected $table = 'invoices';

    private function listQuery($orgId, $status = null, $search = null)
    {
        $sql = "SELECT i.*, p.name AS patient_name, p.patient_no,
                       u.name AS created_by_name, ins.name AS insurer_name
                FROM {$this->table} i
                JOIN patients p ON i.patient_id = p.id
                LEFT JOIN users u ON i.created_by = u.id
                LEFT JOIN insurers ins ON i.payer_insurance_id = ins.id
                WHERE i.organization_id = :o";
        $params = ['o' => $orgId];
        if ($status) {
            $sql .= " AND i.status = :s";
            $params['s'] = $status;
        }
        if ($search) {
            $sql .= " AND (i.invoice_no LIKE :q OR p.name LIKE :q OR p.patient_no LIKE :q)";
            $params['q'] = "%$search%";
        }
        $sql .= " ORDER BY i.created_at DESC";
        return [$sql, $params];
    }

    public function getList($orgId, $status = null, $search = null)
    {
        [$sql, $params] = $this->listQuery($orgId, $status, $search);
        $stmt = $this->pdo->prepare($sql . " LIMIT 200");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Paginated variant: returns [rows, pager] for views/partials/pagination.php */
    public function getListPage($orgId, $status = null, $search = null, $per = 25)
    {
        [$sql, $params] = $this->listQuery($orgId, $status, $search);
        return paginate($this->pdo, $sql, $params, $per);
    }

    public function getWithDetails($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT i.*, p.name AS patient_name, p.patient_no, p.phone AS patient_phone,
                    u.name AS created_by_name, ins.name AS insurer_name,
                    v.id AS visit_ref
             FROM {$this->table} i
             JOIN patients p ON i.patient_id = p.id
             LEFT JOIN users u ON i.created_by = u.id
             LEFT JOIN insurers ins ON i.payer_insurance_id = ins.id
             LEFT JOIN visits v ON i.visit_id = v.id
             WHERE i.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getItems($invoiceId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT it.*, s.code AS service_code
             FROM invoice_items it
             LEFT JOIN service_catalogue s ON it.service_id = s.id
             WHERE it.invoice_id = :i ORDER BY it.id"
        );
        $stmt->execute(['i' => $invoiceId]);
        return $stmt->fetchAll();
    }

    public function getPayments($invoiceId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*, a.amount AS allocated, u.name AS received_by_name
             FROM payment_allocations a
             JOIN payments p ON a.payment_id = p.id
             LEFT JOIN users u ON p.received_by = u.id
             WHERE a.invoice_id = :i ORDER BY p.paid_at"
        );
        $stmt->execute(['i' => $invoiceId]);
        return $stmt->fetchAll();
    }

    /**
     * Recompute paid_amount / balance / status from allocations
     */
    public function refreshTotals($invoiceId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(amount),0) AS paid FROM payment_allocations WHERE invoice_id = :i"
        );
        $stmt->execute(['i' => $invoiceId]);
        $paid = (float)$stmt->fetch()->paid;

        $inv = $this->find($invoiceId);
        if (!$inv) return false;

        $balance = max(0, (float)$inv->total - $paid);
        $status = $inv->status;
        if (!in_array($status, ['cancelled', 'waived', 'draft'])) {
            if ($balance <= 0.001 && (float)$inv->total > 0) $status = 'paid';
            elseif ($paid > 0) $status = 'partially-paid';
            else $status = 'open';
        }

        return $this->update($invoiceId, [
            'paid_amount' => $paid,
            'balance' => $balance,
            'status' => $status
        ]);
    }
}
