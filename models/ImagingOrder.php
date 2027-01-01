<?php
// models/ImagingOrder.php

class ImagingOrder extends Model
{
    protected $table = 'imaging_orders';

    private function worklistQuery($orgId, $status = null)
    {
        $sql = "SELECT i.*, p.name AS patient_name, p.patient_no, u.name AS ordered_by_name
                FROM {$this->table} i
                JOIN patients p ON i.patient_id = p.id
                LEFT JOIN users u ON i.created_by = u.id
                WHERE i.organization_id = :o";
        $params = ['o' => $orgId];
        if ($status) {
            $sql .= " AND i.status = :s";
            $params['s'] = $status;
        }
        $sql .= " ORDER BY FIELD(i.priority,'stat','urgent','routine'), i.created_at DESC";
        return [$sql, $params];
    }

    public function getWorklist($orgId, $status = null)
    {
        [$sql, $params] = $this->worklistQuery($orgId, $status);
        $stmt = $this->pdo->prepare($sql . " LIMIT 200");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Paginated variant: returns [rows, pager] for views/partials/pagination.php */
    public function getWorklistPage($orgId, $status = null, $per = 25)
    {
        [$sql, $params] = $this->worklistQuery($orgId, $status);
        return paginate($this->pdo, $sql, $params, $per);
    }

    public function getWithDetails($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT i.*, p.name AS patient_name, p.patient_no, p.birth_date, p.gender,
                    u.name AS ordered_by_name, r.name AS reported_by_name, v.name AS verified_by_name
             FROM {$this->table} i
             JOIN patients p ON i.patient_id = p.id
             LEFT JOIN users u ON i.created_by = u.id
             LEFT JOIN users r ON i.reported_by = r.id
             LEFT JOIN users v ON i.verified_by = v.id
             WHERE i.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function countPendingByVisit($visitId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS c FROM {$this->table}
             WHERE visit_id = :v AND status NOT IN ('verified','cancelled')"
        );
        $stmt->execute(['v' => $visitId]);
        return (int)$stmt->fetch()->c;
    }
}
