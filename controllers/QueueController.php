<?php
// controllers/QueueController.php

class QueueController extends Controller
{
    private $queueModel;

    public function __construct()
    {
        $this->queueModel = new QueueEntry();
    }

    public function middleware()
    {
        $perm = ['perm:manage_queue'];
        return [
            'board'    => $perm,
            'call'     => $perm,
            'start'    => $perm,
            'complete' => $perm,
            'transfer' => $perm,
            'skip'     => $perm,
            'recall'   => $perm
        ];
    }

    /**
     * Today's queue board, filterable by stage
     */
    public function board()
    {
        $stage = $_GET['stage'] ?? null;
        $date = $_GET['date'] ?? date('Y-m-d');

        $entries = $this->queueModel->getBoard(
            $_SESSION['organization_id'],
            $date,
            $stage ?: null
        );

        $this->view('queue.board', [
            'entries' => $entries,
            'stage' => $stage,
            'date' => $date
        ]);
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
