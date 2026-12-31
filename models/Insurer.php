<?php
// models/Insurer.php

class Insurer extends Model
{
    protected $table = 'insurers';

    public function getAllForOrg($orgId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table}
             WHERE organization_id = :o ORDER BY payer_type, name"
        );
        $stmt->execute(['o' => $orgId]);
        return $stmt->fetchAll();
    }

    public function getActive($orgId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table}
             WHERE organization_id = :o AND is_active = 1 ORDER BY name"
        );
        $stmt->execute(['o' => $orgId]);
        return $stmt->fetchAll();
    }
}
