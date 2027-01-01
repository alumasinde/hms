<?php
// controllers/api/ApiV1Prescriptions.php

class ApiV1Prescriptions extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('view_prescription')) return;

        $where = 'WHERE 1=1';
        $params = [];
        if (($s = $_GET['status'] ?? '') !== '') {
            $where .= ' AND status = :s';
            $params['s'] = $s;
        }
        if (($pid = (int)($_GET['patient_id'] ?? 0)) > 0) {
            $where .= ' AND patient_id = :pid';
            $params['pid'] = $pid;
        }

        list($rows, $meta) = $this->paginate('prescriptions', $where, $params);
        $this->ok($rows, $meta);
    }

    public function show($id)
    {
        if (!$this->requirePerm('view_prescription')) return;

        $rx = (new Prescription())->getWithDetails($id);
        if (!$rx) {
            $this->notFound('Prescription');
            return;
        }
        $this->ok($rx);
    }
}
