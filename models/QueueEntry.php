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
     * Today's board, optionally filtered by stage and statuses
     */
    public function getBoard($orgId, $date = null, $stage = null, $statuses = null)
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
        if (is_array($statuses) && $statuses) {
            $in = [];
            foreach (array_values($statuses) as $i => $s) {
                $k = 'st' . $i;
                $in[] = ':' . $k;
                $params[$k] = $s;
            }
            $sql .= " AND q.status IN (" . implode(',', $in) . ")";
        }
        $sql .= " ORDER BY FIELD(q.status,'called','in-progress','waiting','skipped','done','cancelled'),
                          FIELD(q.priority,'emergency','urgent','normal'),
                          q.queue_no";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Live entry counts per stage (waiting + called + in-progress)
     */
    public function getStageCounts($orgId, $date)
    {
        $stmt = $this->pdo->prepare(
            "SELECT stage,
                    SUM(status = 'waiting') AS waiting,
                    SUM(status IN ('called','in-progress')) AS serving,
                    COUNT(*) AS live
             FROM {$this->table}
             WHERE organization_id = :o AND queue_date = :d
               AND status IN ('waiting','called','in-progress','skipped')
             GROUP BY stage"
        );
        $stmt->execute(['o' => $orgId, 'd' => $date]);
        $out = [];
        foreach ($stmt->fetchAll() as $r) {
            $out[$r->stage] = [
                'waiting' => (int)$r->waiting,
                'serving' => (int)$r->serving,
                'live'    => (int)$r->live,
            ];
        }
        return $out;
    }

    /**
     * Patients currently being served (called or in-progress) per stage
     */
    public function getNowServing($orgId, $date)
    {
        $stmt = $this->pdo->prepare(
            "SELECT q.stage, q.queue_no, q.status, p.name AS patient_name, u.name AS called_by_name
             FROM {$this->table} q
             JOIN patients p ON q.patient_id = p.id
             LEFT JOIN users u ON q.called_by = u.id
             WHERE q.organization_id = :o AND q.queue_date = :d
               AND q.status IN ('called','in-progress')
             ORDER BY q.stage, FIELD(q.status,'in-progress','called')"
        );
        $stmt->execute(['o' => $orgId, 'd' => $date]);
        $out = [];
        foreach ($stmt->fetchAll() as $r) {
            $out[$r->stage][] = $r;
        }
        return $out;
    }

    /**
     * Next waiting patient at a stage (priority, then queue order)
     */
    public function getNextWaiting($orgId, $date, $stage)
    {
        $stmt = $this->pdo->prepare(
            "SELECT q.id, q.queue_no, q.priority, p.name AS patient_name
             FROM {$this->table} q
             JOIN patients p ON q.patient_id = p.id
             WHERE q.organization_id = :o AND q.queue_date = :d
               AND q.stage = :s AND q.status = 'waiting'
             ORDER BY FIELD(q.priority,'emergency','urgent','normal'), q.queue_no
             LIMIT 1"
        );
        $stmt->execute(['o' => $orgId, 'd' => $date, 's' => $stage]);
        return $stmt->fetch() ?: null;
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

        // Two users can read the same MAX(queue_no) concurrently; the
        // uq_queue_no unique key rejects the loser with SQLSTATE 23000.
        // Recompute and retry rather than surfacing a raw error.
        $date = date('Y-m-d');
        $entryId = null;
        for ($attempt = 0; $attempt < 4; $attempt++) {
            try {
                $entryId = $this->create([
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
                break;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000' || $attempt === 3) {
                    throw $e;
                }
            }
        }

        // Reaching billing auto-drafts an invoice from the visit's charges
        if ($entryId && $toStage === 'billing') {
            ChargeCapture::draftForVisit($visitId, $orgId, $active ? $active->called_by : null);
        }

        return $entryId;
    }

    /**
     * Decide the next stage when an entry is completed, based on
     * the visit's outstanding work (labs waiting verification,
     * prescriptions awaiting dispensing, unpaid invoices).
     */
    public function nextStageFor($entry)
    {
        $visitId = $entry->visit_id;
        switch ($entry->stage) {
            case 'registration':
                return 'triage';
            case 'triage':
                return 'consultation';
            case 'consultation':
                if ($visitId && $this->countPendingLabRequests($visitId) > 0) return 'laboratory';
                if ($visitId && $this->countPendingPrescriptions($visitId) > 0) return 'pharmacy';
                return 'billing';
            case 'laboratory':
            case 'radiology':
                return 'consultation';
            case 'pharmacy':
                return 'billing';
            case 'billing':
                return 'checkout';
            default:
                return null; // checkout = discharged
        }
    }

    public function countPendingLabRequests($visitId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS c FROM lab_requests
             WHERE visit_id = :v AND status NOT IN ('verified','cancelled')"
        );
        $stmt->execute(['v' => $visitId]);
        return (int)$stmt->fetch()->c;
    }

    public function countPendingPrescriptions($visitId)
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS c FROM prescriptions
             WHERE visit_id = :v AND status IN ('pending','partial')"
        );
        $stmt->execute(['v' => $visitId]);
        return (int)$stmt->fetch()->c;
    }

    /**
     * Move an active entry to a different stage (manual transfer).
     * Closes the current entry and opens a new one at $stage.
     */
    public function transfer($entryId, $stage, $priority = null)
    {
        $entry = $this->find($entryId);
        if (!$entry || !in_array($entry->status, ['waiting','called','in-progress','skipped'])) {
            return false;
        }
        if ($entry->stage === $stage) return (int)$entry->id;

        $this->setStatus($entry->id, 'done', ['completed_at' => date('Y-m-d H:i:s')]);

        $deptId = $this->departmentForStage($stage) ?: $entry->department_id;
        $date = date('Y-m-d');
        return $this->create([
            'organization_id' => $entry->organization_id,
            'patient_id' => $entry->patient_id,
            'visit_id' => $entry->visit_id,
            'department_id' => $deptId,
            'queue_no' => $this->nextQueueNo($entry->organization_id, $deptId, $date),
            'queue_date' => $date,
            'stage' => $stage,
            'priority' => $priority ?: $entry->priority,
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
