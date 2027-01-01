<?php
// controllers/api/ApiV1Queue.php

class ApiV1Queue extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('view_queue')) return;

        $orgId = ApiAuth::organizationId();
        $date = $_GET['date'] ?? date('Y-m-d');
        $stage = $_GET['stage'] ?? null;

        $queue = new QueueEntry();
        $this->ok([
            'entries' => $queue->getBoard($orgId, $date, $stage),
            'stage_counts' => $queue->getStageCounts($orgId, $date),
            'now_serving' => $queue->getNowServing($orgId, $date),
        ], ['date' => $date, 'stage' => $stage]);
    }
}
