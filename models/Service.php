<?php
// models/Service.php

class Service extends Model
{
    protected $table = 'service_catalogue';

    public function getActive($orgId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table}
             WHERE organization_id = :o AND is_active = 1
             ORDER BY category, name"
        );
        $stmt->execute(['o' => $orgId]);
        return $stmt->fetchAll();
    }

    public function getAllForOrg($orgId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT s.*, d.name AS department_name FROM {$this->table} s
             LEFT JOIN departments d ON s.department_id = d.id
             WHERE s.organization_id = :o
             ORDER BY s.category, s.name"
        );
        $stmt->execute(['o' => $orgId]);
        return $stmt->fetchAll();
    }
}
