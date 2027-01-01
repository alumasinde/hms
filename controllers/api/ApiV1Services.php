<?php
// controllers/api/ApiV1Services.php

class ApiV1Services extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('manage_billing')) return;

        $where = 'WHERE organization_id = :o';
        $params = ['o' => ApiAuth::organizationId()];
        if (($c = $_GET['category'] ?? '') !== '') {
            $where .= ' AND category = :c';
            $params['c'] = $c;
        }
        if (isset($_GET['active'])) {
            $where .= ' AND is_active = :a';
            $params['a'] = (int)$_GET['active'];
        }

        list($rows, $meta) = $this->paginate('service_catalogue', $where, $params, 'name ASC');
        $this->ok($rows, $meta);
    }
}
