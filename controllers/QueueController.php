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
        $roles = [ROLE_ADMIN, ROLE_SECRETARY, ROLE_NURSE, ROLE_DOCTOR];
        return [
            'board'    => $roles,
            'call'     => $roles,
            'start'    => $roles,
            'complete' => $roles,
            'skip'     => $roles,
            'recall'   => $roles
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
     * Mark service done
     */
    public function complete($id)
    {
        $id = validateId($id, 'queue/board');
        $this->queueModel->setStatus($id, 'done', [
            'completed_at' => date('Y-m-d H:i:s')
        ]);
        Session::flash('success', 'Queue entry completed');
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
