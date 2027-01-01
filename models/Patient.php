<?php

class Patient extends Model
{
    protected $table = 'patients';

    public function getWithVisits($id)
    {
        $stmt = $this->pdo->prepare("
            SELECT p.*, 
                   COUNT(v.id) as visits_count,
                   MAX(v.visit_date) as last_visit
            FROM patients p
            LEFT JOIN visits v ON p.id = v.patient_id
            WHERE p.id = :id
            GROUP BY p.id
        ");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function search($keyword)
    {
        $keyword = "%$keyword%";
        $stmt = $this->pdo->prepare("
            SELECT * FROM patients
            WHERE name LIKE :k1
               OR national_id LIKE :k2
               OR phone LIKE :k3
               OR patient_no LIKE :k4
            ORDER BY name
            LIMIT 20
        ");
        $stmt->execute([
            'k1' => $keyword, 'k2' => $keyword,
            'k3' => $keyword, 'k4' => $keyword,
        ]);
        return $stmt->fetchAll();
    }

    // ---------- Next of kin ----------

    public function getNextOfKin($patientId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM patient_next_of_kin WHERE patient_id = :p ORDER BY is_primary DESC, id"
        );
        $stmt->execute(['p' => $patientId]);
        return $stmt->fetchAll();
    }

    public function addNextOfKin($data)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO patient_next_of_kin (patient_id, name, relationship, phone, is_primary)
             VALUES (:patient_id, :name, :relationship, :phone, :is_primary)"
        );
        return $stmt->execute($data);
    }

    public function deleteNextOfKin($id, $patientId)
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM patient_next_of_kin WHERE id = :id AND patient_id = :p"
        );
        return $stmt->execute(['id' => $id, 'p' => $patientId]);
    }

    // ---------- Allergies ----------

    public function getAllergies($patientId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.name AS noted_by_name FROM patient_allergies a
             LEFT JOIN users u ON a.noted_by = u.id
             WHERE a.patient_id = :p ORDER BY FIELD(a.severity,'severe','moderate','mild'), a.id"
        );
        $stmt->execute(['p' => $patientId]);
        return $stmt->fetchAll();
    }

    public function addAllergy($data)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO patient_allergies (patient_id, allergen, reaction, severity, noted_by)
             VALUES (:patient_id, :allergen, :reaction, :severity, :noted_by)"
        );
        return $stmt->execute($data);
    }

    public function deleteAllergy($id, $patientId)
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM patient_allergies WHERE id = :id AND patient_id = :p"
        );
        return $stmt->execute(['id' => $id, 'p' => $patientId]);
    }

    // ---------- Chronic conditions ----------

    public function getConditions($patientId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM patient_conditions WHERE patient_id = :p ORDER BY id"
        );
        $stmt->execute(['p' => $patientId]);
        return $stmt->fetchAll();
    }

    public function addCondition($data)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO patient_conditions (patient_id, condition_name, status, diagnosed_at, notes)
             VALUES (:patient_id, :condition_name, :status, :diagnosed_at, :notes)"
        );
        return $stmt->execute($data);
    }

    public function deleteCondition($id, $patientId)
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM patient_conditions WHERE id = :id AND patient_id = :p"
        );
        return $stmt->execute(['id' => $id, 'p' => $patientId]);
    }

    // ---------- Documents ----------

    public function getDocuments($patientId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT d.*, u.name AS uploaded_by_name FROM patient_documents d
             LEFT JOIN users u ON d.uploaded_by = u.id
             WHERE d.patient_id = :p ORDER BY d.created_at DESC"
        );
        $stmt->execute(['p' => $patientId]);
        return $stmt->fetchAll();
    }

    public function addDocument($data)
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO patient_documents (patient_id, doc_type, title, file_path, notes, uploaded_by)
             VALUES (:patient_id, :doc_type, :title, :file_path, :notes, :uploaded_by)"
        );
        return $stmt->execute($data);
    }

    public function getDocument($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM patient_documents WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function deleteDocument($id, $patientId)
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM patient_documents WHERE id = :id AND patient_id = :p"
        );
        return $stmt->execute(['id' => $id, 'p' => $patientId]);
    }
}

?>