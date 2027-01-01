<?php
// models/Visit.php

class Visit extends Model
{
    protected $table = 'visits';

    /**
     * Create a new visit
     */
    public function create($data)
    {
        $sql = "INSERT INTO {$this->table} 
                (patient_id, doctor_id, department_id, visit_type, complaint, diagnosis, notes, status, visit_date) 
                VALUES 
                (:patient_id, :doctor_id, :department_id, :visit_type, :complaint, :diagnosis, :notes, :status, :visit_date)";

        $stmt = $this->pdo->prepare($sql);
        $ok = $stmt->execute([
            'patient_id' => $data['patient_id'],
            'doctor_id' => $data['doctor_id'],
            'department_id' => $data['department_id'] ?? null,
            'visit_type' => $data['visit_type'] ?? 'opd',
            'complaint' => $data['complaint'] ?? '',
            'diagnosis' => $data['diagnosis'] ?? '',
            'notes' => $data['notes'] ?? '',
            'status' => $data['status'] ?? 'waiting',
            'visit_date' => $data['visit_date'] ?? date('Y-m-d H:i:s')
        ]);
        return $ok ? (int)$this->pdo->lastInsertId() : false;
    }

    /**
     * Save triage vitals recorded by the nurse
     */
    public function saveTriage($id, $data)
    {
        $sql = "UPDATE {$this->table} SET
                    triage_category = :triage_category,
                    triage_by = :triage_by,
                    triage_at = :triage_at,
                    temperature_c = :temperature_c,
                    bp_systolic = :bp_systolic,
                    bp_diastolic = :bp_diastolic,
                    pulse_bpm = :pulse_bpm,
                    resp_rate = :resp_rate,
                    spo2 = :spo2,
                    weight_kg = :weight_kg,
                    height_cm = :height_cm
                WHERE id = :id";
        $data['id'] = $id;
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($data);
    }

    /**
     * Fetch a visit with its details
     */
    /**
     * Fetch visits with patient and doctor details
     */
    public function getWithDetails($id)
    {
        $stmt = $this->pdo->prepare("
        SELECT v.*, 
               p.name as patient_name,
               p.national_id as patient_national_id,
               u.name as doctor_name
        FROM {$this->table} v
        JOIN patients p ON v.patient_id = p.id
        JOIN users u ON v.doctor_id = u.id
        WHERE v.id = :id
    ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Fetch visits for a given patient
     */
    public function getByPatient($patientId)
    {
        try {
            $stmt = $this->pdo->prepare("
            SELECT v.*, u.name as doctor_name
            FROM {$this->table} v
            JOIN users u ON v.doctor_id = u.id
            WHERE v.patient_id = :patient_id
            ORDER BY v.visit_date DESC
        ");
            $stmt->execute(['patient_id' => $patientId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error in getByPatient: " . $e->getMessage());
            return [];
        }
    }
    /**
     * Update a visit status
     */
    public function updateStatus($id, $status)
    {
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET status = :status WHERE id = :id");
        return $stmt->execute(['id' => $id, 'status' => $status]);
    }

    /**
     * Fetch today's visits
     */
    public function getTodayVisits()
    {
        $stmt = $this->pdo->query("
            SELECT v.*, p.name as patient_name, u.name as doctor_name
            FROM {$this->table} v
            JOIN patients p ON v.patient_id = p.id
            JOIN users u ON v.doctor_id = u.id
            WHERE DATE(v.visit_date) = CURDATE()
            ORDER BY v.visit_date ASC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Fetch visits for a given doctor
     */
    public function getByDoctor($doctorId, $limit = 20)
    {
        $stmt = $this->pdo->prepare("
            SELECT v.*, p.name as patient_name,u.name as doctor_name
            FROM {$this->table} v
            JOIN patients p ON v.patient_id = p.id
             JOIN users u ON v.doctor_id = u.id
            WHERE v.doctor_id = :doctor_id
            ORDER BY v.visit_date DESC
            LIMIT :limit
        ");
        $stmt->execute(['doctor_id' => $doctorId, 'limit' => $limit]);
        return $stmt->fetchAll();
    }
}
