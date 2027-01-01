<?php
// controllers/api/ApiV1LabRequests.php

class ApiV1LabRequests extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('manage_lab')) return;

        $where = 'WHERE organization_id = :o';
        $params = ['o' => ApiAuth::organizationId()];
        if (($s = $_GET['status'] ?? '') !== '') {
            $where .= ' AND status = :s';
            $params['s'] = $s;
        }
        if (($pid = (int)($_GET['patient_id'] ?? 0)) > 0) {
            $where .= ' AND patient_id = :pid';
            $params['pid'] = $pid;
        }

        list($rows, $meta) = $this->paginate('lab_requests', $where, $params);
        $this->ok($rows, $meta);
    }

    public function show($id)
    {
        if (!$this->requirePerm('manage_lab')) return;

        $model = new LabRequest();
        $req = $model->getWithDetails($id);
        if (!$req || (int)$req->organization_id !== ApiAuth::organizationId()) {
            $this->notFound('Lab request');
            return;
        }
        $req->items = $model->getItems($id);
        $this->ok($req);
    }
}
