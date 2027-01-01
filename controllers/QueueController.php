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
     * Queue stages in patient-flow order. A user's "station" is the first
     * stage they hold manage_queue_<stage> permission for.
     */
    private const STAGE_ORDER = [
        'registration', 'triage', 'consultation', 'laboratory',
        'radiology', 'pharmacy', 'billing', 'checkout'
    ];

    /**
     * The queue stage this signed-in user is staffing, or null.
     * Derived from permissions, so it follows whatever roles the
     * user holds (and whatever the admin assigns via control/roles).
     */
    private function myStation()
    {
        $roles = $_SESSION['user_roles'] ?? [];
        if (in_array('Admin', $roles, true)) {
            return null; // administrators oversee all stations
        }
        foreach (self::STAGE_ORDER as $stage) {
            if (Auth::can('manage_queue_' . $stage)) {
                return $stage;
            }
        }
        return null;
    }

    /**
     * Can this user act on a queue entry at the given stage?
     */
    private function canManageStage($stage)
    {
        return Auth::can('manage_queue_' . $stage);
    }

    /**
     * Load an entry and verify the caller may act on its stage.
     * Returns the entry or null (redirect handled inside).
     */
    private function entryForAction($id)
    {
        $entry = $this->queueModel->find(validateId($id, 'queue/board'));
        if (!$entry) {
            $this->redirect('queue/board');
            return null;
        }
        if (!$this->canManageStage($entry->stage)) {
            Session::flash('error', 'You do not manage the ' . $entry->stage . ' queue');
            $this->redirect('queue/board');
            return null;
        }
        return $entry;
    }

    public function middleware()
    {
        $perm = ['perm:view_queue'];
        return [
            'board'    => $perm,
            'status'   => $perm,
            'call'     => $perm,
            'callNext' => $perm,
            'open'     => $perm,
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
     * Mutating actions must arrive via POST (CSRF-protected);
     * anything else is bounced back to the board.
     */
    private function postOnly()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('queue/board');
        }
    }

    /**
     * Call the next waiting patient at a stage in one click
     */
    public function callNext($stage)
    {
        $this->postOnly();
        if (!in_array($stage, self::STAGE_ORDER, true) || !$this->canManageStage($stage)) {
            Session::flash('error', 'You do not manage this queue stage');
            $this->redirect('queue/board');
            return;
        }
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
     * Open the work screen for this queue entry: marks the entry
     * in-progress and redirects to the page where the stage's
     * work actually happens (triage form, lab request, invoice...).
     */
    public function open($id)
    {
        $this->postOnly();
        $entry = $this->entryForAction($id);
        if (!$entry) return;

        if (in_array($entry->status, ['waiting', 'called', 'skipped'], true)) {
            $this->queueModel->setStatus($entry->id, 'in-progress', [
                'called_by'  => $entry->called_by ?: Auth::id(),
                'called_at'  => $entry->called_at ?: date('Y-m-d H:i:s'),
                'started_at' => date('Y-m-d H:i:s')
            ]);
        }
        $this->redirect($this->workUrlFor($entry));
    }

    /**
     * Where the work for a stage happens.
     */
    private function workUrlFor($entry)
    {
        $vid = $entry->visit_id;
        switch ($entry->stage) {
            case 'registration':
                return 'patient/views/' . $entry->patient_id;
            case 'triage':
                return $vid ? 'visit/triage/' . $vid : 'queue/board';
            case 'consultation':
            case 'checkout':
                return $vid ? 'visit/views/' . $vid : 'queue/board';
            case 'laboratory':
            case 'radiology': {
                $stmt = Database::getInstance()->prepare(
                    "SELECT id FROM lab_requests WHERE visit_id = :v
                     AND status NOT IN ('verified','cancelled')
                     ORDER BY id DESC LIMIT 1"
                );
                $stmt->execute(['v' => $vid]);
                $r = $stmt->fetch();
                return $r ? 'lab/views/' . $r->id : 'lab/list';
            }
            case 'pharmacy': {
                $stmt = Database::getInstance()->prepare(
                    "SELECT id FROM prescriptions WHERE visit_id = :v
                     AND status IN ('pending','partial')
                     ORDER BY id DESC LIMIT 1"
                );
                $stmt->execute(['v' => $vid]);
                $r = $stmt->fetch();
                return $r ? 'prescription/views/' . $r->id : 'pharmacy/queue';
            }
            case 'billing': {
                $stmt = Database::getInstance()->prepare(
                    "SELECT id FROM invoices WHERE visit_id = :v
                     AND status IN ('draft','open','partially-paid')
                     ORDER BY id DESC LIMIT 1"
                );
                $stmt->execute(['v' => $vid]);
                $r = $stmt->fetch();
                return $r ? 'billing/views/' . $r->id
                          : 'billing/create?patient_id=' . $entry->patient_id . ($vid ? '&visit_id=' . $vid : '');
            }
            default:
                return 'queue/board';
        }
    }

    /**
     * Call the next patient
     */
    public function call($id)
    {
        $this->postOnly();
        $entry = $this->entryForAction($id);
        if (!$entry) return;
        $this->queueModel->setStatus($entry->id, 'called', [
            'called_by' => Auth::id(),
            'called_at' => date('Y-m-d H:i:s')
        ]);
        Session::flash('success', 'Patient called');
        $this->redirect('queue/board?stage=' . $entry->stage);
    }

    /**
     * Mark service started
     */
    public function start($id)
    {
        $this->postOnly();
        $entry = $this->entryForAction($id);
        if (!$entry) return;
        $this->queueModel->setStatus($entry->id, 'in-progress', [
            'started_at' => date('Y-m-d H:i:s')
        ]);
        $this->redirect('queue/board?stage=' . $entry->stage);
    }

    /**
     * Mark service done and route the patient to the next stage
     * based on their outstanding work (pending labs, prescriptions)
     */
    public function complete($id)
    {
        $this->postOnly();
        $entry = $this->entryForAction($id);
        if (!$entry) return;

        $next = $this->queueModel->nextStageFor($entry);
        if ($next) {
            $this->queueModel->transfer($entry->id, $next);
            Session::flash('success', 'Done; patient moved to ' . ucfirst($next));
        } else {
            $this->queueModel->setStatus($entry->id, 'done', [
                'completed_at' => date('Y-m-d H:i:s')
            ]);
            Session::flash('success', 'Queue entry completed; patient discharged');
        }
        $this->redirect('queue/board?stage=' . $entry->stage);
    }

    /**
     * Manually move a patient to another stage
     */
    public function transfer($id)
    {
        $this->postOnly();
        $entry = $this->entryForAction($id);
        if (!$entry) return;
        $id = $entry->id;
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
        $this->postOnly();
        $entry = $this->entryForAction($id);
        if (!$entry) return;
        $this->queueModel->setStatus($entry->id, 'skipped');
        $this->redirect('queue/board?stage=' . $entry->stage);
    }

    /**
     * Return a skipped entry to waiting
     */
    public function recall($id)
    {
        $this->postOnly();
        $entry = $this->entryForAction($id);
        if (!$entry) return;
        $this->queueModel->setStatus($entry->id, 'waiting', [
            'called_by' => null,
            'called_at' => null,
            'started_at' => null
        ]);
        $this->redirect('queue/board?stage=' . $entry->stage);
    }
}
