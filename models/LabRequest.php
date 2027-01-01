<?php
// models/LabRequest.php

class LabRequest extends Model
{
    protected $table = 'lab_requests';

    private function worklistQuery($orgId, $status = null)
    {
        $sql = "SELECT r.*, p.name AS patient_name, p.patient_no,
                       u.name AS doctor_name,
                       (SELECT COUNT(*) FROM lab_request_items i WHERE i.request_id = r.id) AS item_count,
                       (SELECT COUNT(*) FROM lab_request_items i WHERE i.request_id = r.id AND i.status = 'verified') AS verified_count
                FROM {$this->table} r
                JOIN patients p ON r.patient_id = p.id
                JOIN users u ON r.doctor_id = u.id
                WHERE r.organization_id = :o";
        $params = ['o' => $orgId];
        if ($status) {
            $sql .= " AND r.status = :s";
            $params['s'] = $status;
        }
        $sql .= " ORDER BY FIELD(r.priority,'stat','urgent','routine'), r.created_at";
        return [$sql, $params];
    }

    public function getWorklist($orgId, $status = null)
    {
        [$sql, $params] = $this->worklistQuery($orgId, $status);
        $stmt = $this->pdo->prepare($sql);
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
            "SELECT r.*, p.name AS patient_name, p.patient_no, p.gender, p.birth_date,
                    u.name AS doctor_name, v.complaint AS visit_complaint
             FROM {$this->table} r
             JOIN patients p ON r.patient_id = p.id
             JOIN users u ON r.doctor_id = u.id
             LEFT JOIN visits v ON r.visit_id = v.id
             WHERE r.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getItems($requestId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT i.*, t.code, t.name AS test_name, t.specimen_type, t.unit,
                    t.reference_range, t.price, t.department_category,
                    cu.name AS collected_by_name,
                    ru.name AS resulted_by_name,
                    vu.name AS verified_by_name
             FROM lab_request_items i
             JOIN lab_tests t ON i.lab_test_id = t.id
             LEFT JOIN users cu ON i.collected_by = cu.id
             LEFT JOIN users ru ON i.resulted_by = ru.id
             LEFT JOIN users vu ON i.verified_by = vu.id
             WHERE i.request_id = :r
             ORDER BY i.id"
        );
        $stmt->execute(['r' => $requestId]);
        return $stmt->fetchAll();
    }

    public function addItem($requestId, $testId)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO lab_request_items (request_id, lab_test_id) VALUES (:r, :t)"
        );
        return $stmt->execute(['r' => $requestId, 't' => $testId]);
    }

    public function updateItem($itemId, $data)
    {
        $set = [];
        foreach (array_keys($data) as $col) {
            $set[] = "$col = :$col";
        }
        $data['id'] = $itemId;
        $stmt = $this->pdo->prepare(
            "UPDATE lab_request_items SET " . implode(',', $set) . " WHERE id = :id"
        );
        return $stmt->execute($data);
    }

    public function getItem($itemId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT i.*, t.name AS test_name, t.unit, t.reference_range,
                    t.department_category
             FROM lab_request_items i
             JOIN lab_tests t ON i.lab_test_id = t.id
             WHERE i.id = :id"
        );
        $stmt->execute(['id' => $itemId]);
        return $stmt->fetch();
    }

    /**
     * Recompute request status from its items
     */
    public function refreshStatus($requestId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS total,
                SUM(status IN ('collected','resulted','verified')) AS collected_plus,
                SUM(status = 'resulted') AS resulted,
                SUM(status = 'verified') AS verified
             FROM lab_request_items WHERE request_id = :r"
        );
        $stmt->execute(['r' => $requestId]);
        $c = $stmt->fetch();
        if (!$c || $c->total == 0) return;

        $status = 'requested';
        if ($c->verified == $c->total) $status = 'verified';
        elseif ($c->resulted + $c->verified == $c->total) $status = 'completed';
        elseif ($c->collected_plus > 0) $status = 'in-progress';
        elseif ($c->collected_plus == $c->total) $status = 'collected';

        $this->update($requestId, ['status' => $status]);
    }

    public function getByVisit($visitId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table} WHERE visit_id = :v ORDER BY created_at DESC"
        );
        $stmt->execute(['v' => $visitId]);
        return $stmt->fetchAll();
    }
}
