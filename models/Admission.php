<?php
// models/Admission.php
// Inpatient wards, beds and admissions (IPD).

class Admission extends Model
{
    protected $table = 'admissions';

    /**
     * Wards with their beds and the live admission on each bed.
     */
    public function getWardBoard($orgId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT w.id AS ward_id, w.name AS ward_name, b.id AS bed_id, b.label, b.status,
                    a.id AS admission_id, a.admitted_at, a.reason,
                    p.name AS patient_name, p.patient_no, u.name AS admitted_by_name
             FROM wards w
             JOIN beds b ON b.ward_id = w.id
             LEFT JOIN admissions a ON a.bed_id = b.id AND a.status = 'admitted'
             LEFT JOIN patients p ON a.patient_id = p.id
             LEFT JOIN users u ON a.admitted_by = u.id
             WHERE w.organization_id = :o AND w.is_active = 1
             ORDER BY w.name, b.label"
        );
        $stmt->execute(['o' => $orgId]);

        $wards = [];
        foreach ($stmt->fetchAll() as $r) {
            $wards[$r->ward_id] ??= ['id' => $r->ward_id, 'name' => $r->ward_name, 'beds' => []];
            $wards[$r->ward_id]['beds'][] = $r;
        }
        return array_values($wards);
    }

    public function getLiveByBed($bedId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table} WHERE bed_id = :b AND status = 'admitted' LIMIT 1"
        );
        $stmt->execute(['b' => $bedId]);
        return $stmt->fetch() ?: null;
    }

    public function getRecent($orgId, $limit = 30)
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, p.name AS patient_name, p.patient_no,
                    b.label AS bed_label, w.name AS ward_name, u.name AS admitted_by_name
             FROM {$this->table} a
             JOIN patients p ON a.patient_id = p.id
             JOIN beds b ON a.bed_id = b.id
             JOIN wards w ON b.ward_id = w.id
             LEFT JOIN users u ON a.admitted_by = u.id
             WHERE a.organization_id = :o ORDER BY a.admitted_at DESC LIMIT :lim"
        );
        $stmt->bindValue('o', $orgId);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
