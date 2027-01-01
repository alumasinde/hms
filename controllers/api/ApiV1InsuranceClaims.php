<?php
// controllers/api/ApiV1InsuranceClaims.php

class ApiV1InsuranceClaims extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('manage_insurance')) return;

        $where = 'WHERE organization_id = :o';
        $params = ['o' => ApiAuth::organizationId()];
        if (($s = $_GET['status'] ?? '') !== '') {
            $where .= ' AND status = :s';
            $params['s'] = $s;
        }

        list($rows, $meta) = $this->paginate('insurance_claims', $where, $params);
        $this->ok($rows, $meta);
    }

    public function show($id)
    {
        if (!$this->requirePerm('manage_insurance')) return;

        $claim = (new InsuranceClaim())->getWithDetails($id);
        if (!$claim || (int)$claim->organization_id !== ApiAuth::organizationId()) {
            $this->notFound('Claim');
            return;
        }
        $this->ok($claim);
    }
}
