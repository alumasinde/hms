<?php
// models/QueueEntry.php

class QueueEntry extends Model
{
    protected $table = 'queue_entries';

    /**
     * Next queue number for a department on a date
     */
    public function nextQueueNo($orgId, $departmentId, $date)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(MAX(queue_no), 0) + 1 AS n FROM {$this->table}
             WHERE organization_id = :o AND department_id = :d AND queue_date = :q"
        );
        $stmt->execute(['o' => $orgId, 'd' => $departmentId, 'q' => $date]);
        return (int)$stmt->fetch()->n;
    }

    /**
     * Today's board, optionally filtered by stage/status
     */
    public function getBoard($orgId, $date = null, $stage = null)
    {
        $date = $date ?: date('Y-m-d');
        $sql = "SELECT q.*, p.name AS patient_name, p.patient_no,
                       d.name AS department_name, u.name AS called_by_name,
                       v.status AS visit_status
                FROM {$this->table} q
                JOIN patients p ON q.patient_id = p.id
                JOIN departments d ON q.department_id = d.id
                LEFT JOIN users u ON q.called_by = u.id
                LEFT JOIN visits v ON q.visit_id = v.id
                WHERE q.organization_id = :o AND q.queue_date = :qdate";
        $params = ['o' => $orgId, 'qdate' => $date];
        if ($stage) {
            $sql .= " AND q.stage = :stage";
            $params['stage'] = $stage;
        }
        $sql .= " ORDER BY FIELD(q.status,'called','in-progress','waiting'),
                          FIELD(q.priority,'emergency','urgent','normal'),
                          q.queue_no";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getActiveByVisit($visitId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM {$this->table}
             WHERE visit_id = :v AND status IN ('waiting','called','in-progress')
             ORDER BY id DESC LIMIT 1"
        );
        $stmt->execute(['v' => $visitId]);
        return $stmt->fetch();
    }

    public function setStatus($id, $status, $extra = [])
    {
        $data = array_merge(['status' => $status], $extra);
        return $this->update($id, $data);
    }

    /**
     * Move a visit to the next queue stage: closes the active entry
     * and opens a new one at $toStage. Returns the new entry id.
     */
    public function advance($visitId, $toStage, $orgId, $departmentId = null, $priority = 'normal')
    {
        $stmt = $this->pdo->prepare("SELECT patient_id, department_id FROM visits WHERE id = :v");
        $stmt->execute(['v' => $visitId]);
        $visit = $stmt->fetch();
        if (!$visit) return false;

        $active = $this->getActiveByVisit($visitId);
        if ($active) {
            if ($active->stage === $toStage) return (int)$active->id;
            $this->setStatus($active->id, 'done', ['completed_at' => date('Y-m-d H:i:s')]);
            if (!$departmentId) $departmentId = $active->department_id;
        }
        if (!$departmentId) $departmentId = $visit->department_id ?: 1;

        $date = date('Y-m-d');
        return $this->create([
            'organization_id' => $orgId,
            'patient_id' => $visit->patient_id,
            'visit_id' => $visitId,
            'department_id' => $departmentId,
            'queue_no' => $this->nextQueueNo($orgId, $departmentId, $date),
            'queue_date' => $date,
            'stage' => $toStage,
            'priority' => $priority,
            'status' => 'waiting'
        ]);
    }

    /**
     * Department id for a queue stage, matched by name
     * (laboratory -> Laboratory, pharmacy -> Pharmacy), or null.
     */
    public function departmentForStage($stage)
    {
        $map = [
            'laboratory' => 'Laborator%',
            'pharmacy' => 'Pharmacy%',
            'radiology' => 'Radiolog%',
            'triage' => 'Outpatient%',
            'consultation' => 'Outpatient%',
        ];
        if (!isset($map[$stage])) return null;
        $stmt = $this->pdo->prepare("SELECT id FROM departments WHERE name LIKE :n LIMIT 1");
        $stmt->execute(['n' => $map[$stage]]);
        $row = $stmt->fetch();
        return $row ? (int)$row->id : null;
    }
}
