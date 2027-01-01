<?php
// controllers/api/ApiV1Medicines.php

class ApiV1Medicines extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('manage_medicines')) return;

        $where = 'WHERE organization_id = :o';
        $params = ['o' => ApiAuth::organizationId()];
        if (($q = trim($_GET['q'] ?? '')) !== '') {
            $where .= ' AND name LIKE :q';
            $params['q'] = "%$q%";
        }

        list($rows, $meta) = $this->paginate('medicines', $where, $params, 'name ASC');
        $med = new Medicine();
        foreach ($rows as $r) {
            $r->current_stock = $med->getCurrentStock($r->id);
        }
        $this->ok($rows, $meta);
    }

    public function show($id)
    {
        if (!$this->requirePerm('manage_medicines')) return;

        $med = new Medicine();
        $m = $med->find($id);
        if (!$m || (int)$m->organization_id !== ApiAuth::organizationId()) {
            $this->notFound('Medicine');
            return;
        }
        $m->current_stock = $med->getCurrentStock($id);
        $m->movements = $this->pdo->prepare(
            "SELECT * FROM inventory_transactions WHERE medicine_id = :id ORDER BY created_at DESC LIMIT 50"
        );
        $m->movements->execute(['id' => $id]);
        $m->movements = $m->movements->fetchAll();
        $this->ok($m);
    }

    /** GET /medicines/low-stock via action on collection? Use /medicines?filter=low */
    public function store()
    {
        $this->error(405, 'method_not_allowed', 'Medicine management via the API is read-only');
    }
}
