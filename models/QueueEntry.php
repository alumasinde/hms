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
}
