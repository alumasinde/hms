<?php
// models/Appointment.php

class Appointment extends Model
{
    protected $table = 'appointments';

    public function getList($orgId, $date = null, $status = null)
    {
        $sql = "SELECT a.*, p.name AS patient_name, p.patient_no, p.phone AS patient_phone,
                       u.name AS doctor_name, d.name AS department_name
                FROM {$this->table} a
                JOIN patients p ON a.patient_id = p.id
                LEFT JOIN users u ON a.doctor_id = u.id
                LEFT JOIN departments d ON a.department_id = d.id
                WHERE a.organization_id = :o";
        $params = ['o' => $orgId];
        if ($date) {
            $sql .= " AND DATE(a.scheduled_at) = :dt";
            $params['dt'] = $date;
        }
        if ($status) {
            $sql .= " AND a.status = :s";
            $params['s'] = $status;
        }
        $sql .= " ORDER BY a.scheduled_at";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getUpcoming($orgId, $limit = 10)
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, p.name AS patient_name, u.name AS doctor_name
             FROM {$this->table} a
             JOIN patients p ON a.patient_id = p.id
             LEFT JOIN users u ON a.doctor_id = u.id
             WHERE a.organization_id = :o
               AND a.status IN ('scheduled','confirmed')
               AND a.scheduled_at >= NOW()
             ORDER BY a.scheduled_at LIMIT :lim"
        );
        $stmt->bindValue('o', $orgId);
        $stmt->bindValue('lim', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
