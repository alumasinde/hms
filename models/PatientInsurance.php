<?php
// models/PatientInsurance.php

class PatientInsurance extends Model
{
    protected $table = 'patient_insurance';

    public function getByPatient($patientId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT pi.*, i.name AS insurer_name, i.payer_type
             FROM {$this->table} pi
             JOIN insurers i ON pi.insurer_id = i.id
             WHERE pi.patient_id = :p
             ORDER BY pi.is_active DESC, pi.created_at DESC"
        );
        $stmt->execute(['p' => $patientId]);
        return $stmt->fetchAll();
    }

    public function getActiveForPatient($patientId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT pi.*, i.name AS insurer_name, i.payer_type
             FROM {$this->table} pi
             JOIN insurers i ON pi.insurer_id = i.id
             WHERE pi.patient_id = :p AND pi.is_active = 1
               AND (pi.valid_from IS NULL OR pi.valid_from <= CURDATE())
               AND (pi.valid_to IS NULL OR pi.valid_to >= CURDATE())
             ORDER BY pi.id"
        );
        $stmt->execute(['p' => $patientId]);
        return $stmt->fetchAll();
    }
}
