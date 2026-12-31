<?php
// controllers/QueueController.php

class QueueController extends Controller
{
    private $queueModel;

    public function __construct()
    {
        $this->queueModel = new QueueEntry();
    }

    /**
     * Role -> queue station map. First matching role wins.
     */
    private const STATION_MAP = [
        'Nurse'          => 'triage',
        'Doctor'         => 'consultation',
        'Lab Technician' => 'laboratory',
        'Pharmacist'     => 'pharmacy',
        'Cashier'        => 'billing',
        'Secretary'      => 'registration',
    ];

    /**
     * The queue stage this signed-in user is staffing, or null.
     */
    private function myStation()
    {
        $roles = $_SESSION['user_roles'] ?? [];
        if (in_array('Admin', $roles, true)) {
            return null; // administrators oversee all stations
        }
        foreach (self::STATION_MAP as $role => $stage) {
            if (in_array($role, $roles, true)) {
                return $stage;
            }
        }
        return null;
    }

    public function middleware()
    {
        $perm = ['perm:manage_queue'];
        return [
            'board'    => $perm,
            'status'   => $perm,
            'call'     => $perm,
            'callNext' => $perm,
            'start'    => $perm,
            'complete' => $perm,
            'transfer' => $perm,
            'skip'     => $perm,
            'recall'   => $perm
        ];
    }

    /**
     * Today's queue board, filterable by stage.
     * Today defaults to live entries only; history via ?all=1 or past dates.
     */
    public function board()
    {
        $stage = $_GET['stage'] ?? null;
        $date = $_GET['date'] ?? date('Y-m-d');
        $isToday = ($date === date('Y-m-d'));
        $showAll = !$isToday || isset($_GET['all']);
        $orgId = $_SESSION['organization_id'];
        $myStage = $this->myStation();

        // Staff land on their own station by default on today's board
        if (!$stage && $isToday && $myStage && !isset($_GET['all_stages'])) {
            $stage = $myStage;
        }

        $statuses = $showAll ? null : ['waiting', 'called', 'in-progress', 'skipped'];
        $entries = $this->queueModel->getBoard($orgId, $date, $stage ?: null, $statuses);
        $doneCount = 0;
        if ($isToday && !$showAll) {
            $doneCount = count($this->queueModel->getBoard($orgId, $date, $stage ?: null)) - count($entries);
        }

        $this->view('queue.board', [
            'entries'    => $entries,
            'stage'      => $stage,
            'date'       => $date,
            'isToday'    => $isToday,
            'showAll'    => $showAll,
            'doneCount'  => $doneCount,
            'counts'     => $this->queueModel->getStageCounts($orgId, $date),
            'serving'    => $this->queueModel->getNowServing($orgId, $date),
            'myStage'    => $myStage,
            'nextAtMine' => $myStage ? $this->queueModel->getNextWaiting($orgId, $date, $myStage) : null,
        ]);
    }

    /**
     * JSON snapshot for live alerts: per-stage counts, who is being
     * served, and the next waiting patient at the caller's station.
     */
    public function status()
    {
        $orgId = $_SESSION['organization_id'];
        $date = date('Y-m-d');
        $myStage = $this->myStation();

        $serving = $this->queueModel->getNowServing($orgId, $date);
        $servingOut = [];
        foreach ($serving as $s => $rows) {
            $servingOut[$s] = array_map(function ($r) {
                return ['queue_no' => (int)$r->queue_no, 'patient' => $r->patient_name, 'status' => $r->status];
            }, $rows);
        }

        $next = $myStage ? $this->queueModel->getNextWaiting($orgId, $date, $myStage) : null;

        $this->json([
            'date'     => $date,
            'counts'   => $this->queueModel->getStageCounts($orgId, $date),
            'serving'  => $servingOut,
            'myStage'  => $myStage,
            'nextMine' => $next ? ['id' => (int)$next->id, 'queue_no' => (int)$next->queue_no, 'patient' => $next->patient_name] : null,
            'total'    => array_sum(array_column($this->queueModel->getStageCounts($orgId, $date), 'live')),
        ]);
    }

    /**
     * Call the next waiting patient at a stage in one click
     */
    public function callNext($stage)
    {
        $orgId = $_SESSION['organization_id'];
        $next = $this->queueModel->getNextWaiting($orgId, date('Y-m-d'), $stage);
        if ($next) {
            $this->queueModel->setStatus($next->id, 'called', [
                'called_by' => Auth::id(),
                'called_at' => date('Y-m-d H:i:s')
            ]);
            Session::flash('success', 'Called #' . $next->queue_no . ' ' . $next->patient_name);
        } else {
            Session::flash('error', 'No one waiting at this stage');
        }
        $this->redirect('queue/board?stage=' . urlencode($stage));
    }

    /**
     * Call the next patient
     */
    public function call($id)
    {
        $id = validateId($id, 'queue/board');
        $this->queueModel->setStatus($id, 'called', [
            'called_by' => Auth::id(),
            'called_at' => date('Y-m-d H:i:s')
        ]);
        Session::flash('success', 'Patient called');
        $this->redirect('queue/board');
    }

    /**
     * Mark service started
     */
    public function start($id)
    {
        $id = validateId($id, 'queue/board');
        $this->queueModel->setStatus($id, 'in-progress', [
            'started_at' => date('Y-m-d H:i:s')
        ]);
        $this->redirect('queue/board');
    }

    /**
     * Mark service done and route the patient to the next stage
     * based on their outstanding work (pending labs, prescriptions)
     */
    public function complete($id)
    {
        $id = validateId($id, 'queue/board');
        $entry = $this->queueModel->find($id);
        if (!$entry) {
            $this->redirect('queue/board');
            return;
        }

        $next = $this->queueModel->nextStageFor($entry);
        if ($next) {
            $this->queueModel->transfer($id, $next);
            Session::flash('success', 'Done; patient moved to ' . ucfirst($next));
        } else {
            $this->queueModel->setStatus($id, 'done', [
                'completed_at' => date('Y-m-d H:i:s')
            ]);
            Session::flash('success', 'Queue entry completed; patient discharged');
        }
        $this->redirect('queue/board');
    }

    /**
     * Manually move a patient to another stage
     */
    public function transfer($id)
    {
        $id = validateId($id, 'queue/board');
        $stage = $_POST['stage'] ?? '';
        $valid = ['registration','triage','consultation','laboratory','radiology','pharmacy','billing','checkout'];

        if (!in_array($stage, $valid)) {
            Session::flash('error', 'Invalid destination stage');
            $this->redirect('queue/board');
            return;
        }

        if ($this->queueModel->transfer($id, $stage)) {
            Session::flash('success', 'Patient moved to ' . ucfirst($stage));
        } else {
            Session::flash('error', 'Could not move this queue entry');
        }
        $this->redirect('queue/board');
    }

    /**
     * Skip (no-show) an entry
     */
    public function skip($id)
    {
        $id = validateId($id, 'queue/board');
        $this->queueModel->setStatus($id, 'skipped');
        $this->redirect('queue/board');
    }

    /**
     * Return a skipped entry to waiting
     */
    public function recall($id)
    {
        $id = validateId($id, 'queue/board');
        $this->queueModel->setStatus($id, 'waiting', [
            'called_by' => null,
            'called_at' => null,
            'started_at' => null
        ]);
        $this->redirect('queue/board');
    }
}
