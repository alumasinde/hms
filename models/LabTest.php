<?php
// models/LabTest.php

class LabTest extends Model
{
    protected $table = 'lab_tests';

    public function getActive($orgId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table}
             WHERE organization_id = :o AND is_active = 1
             ORDER BY name"
        );
        $stmt->execute(['o' => $orgId]);
        return $stmt->fetchAll();
    }
}
