<?php
// models/Referral.php

class Referral extends Model
{
    protected $table = 'referrals';

    public function getList($orgId, $direction = null)
    {
        $sql = "SELECT r.*, p.name AS patient_name, p.patient_no,
                       u.name AS created_by_name, a.name AS accepted_by_name
                FROM {$this->table} r
                JOIN patients p ON r.patient_id = p.id
                LEFT JOIN users u ON r.created_by = u.id
                LEFT JOIN users a ON r.accepted_by = a.id
                WHERE r.organization_id = :o";
        $params = ['o' => $orgId];
        if ($direction) {
            $sql .= " AND r.direction = :d";
            $params['d'] = $direction;
        }
        $sql .= " ORDER BY r.created_at DESC LIMIT 200";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getWithDetails($id)
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, p.name AS patient_name, p.patient_no, p.phone AS patient_phone,
                    u.name AS created_by_name, a.name AS accepted_by_name,
                    v.complaint AS visit_complaint, v.diagnosis AS visit_diagnosis
             FROM {$this->table} r
             JOIN patients p ON r.patient_id = p.id
             LEFT JOIN users u ON r.created_by = u.id
             LEFT JOIN users a ON r.accepted_by = a.id
             LEFT JOIN visits v ON r.visit_id = v.id
             WHERE r.id = :id"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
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
