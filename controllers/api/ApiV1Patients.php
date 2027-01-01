<?php
// controllers/api/ApiV1Patients.php

class ApiV1Patients extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('view_patient_history')) return;

        $where = 'WHERE 1=1';
        $params = [];
        if (($q = trim($_GET['q'] ?? '')) !== '') {
            $where .= ' AND (name LIKE :q OR patient_no LIKE :q OR national_id LIKE :q OR phone LIKE :q)';
            $params['q'] = "%$q%";
        }
        if (($g = $_GET['gender'] ?? '') !== '') {
            $where .= ' AND gender = :g';
            $params['g'] = $g;
        }

        list($rows, $meta) = $this->paginate('patients', $where, $params);
        $this->ok($rows, $meta);
    }

    public function show($id)
    {
        if (!$this->requirePerm('view_patient_history')) return;

        $patient = (new Patient())->find($id);
        if (!$patient) {
            $this->notFound('Patient');
            return;
        }
        $model = new Patient();
        $patient->next_of_kin = $model->getNextOfKin($id);
        $patient->allergies = $model->getAllergies($id);
        $patient->conditions = $model->getConditions($id);
        $patient->insurance = (new PatientInsurance())->getByPatient($id);

        Audit::log('api.patient_viewed', 'Patient #' . $id . ' via API token ' . ApiAuth::token()->id);
        $this->ok($patient);
    }

    public function store()
    {
        if (!$this->requirePerm('create_patient')) return;

        $b = $this->body();
        if (trim($b['name'] ?? '') === '' || trim($b['phone'] ?? '') === '') {
            $this->error(422, 'validation', 'name and phone are required');
            return;
        }
        if (isset($b['gender']) && !in_array($b['gender'], ['male', 'female'], true)) {
            $this->error(422, 'validation', 'gender must be male or female');
            return;
        }

        $id = (new Patient())->create([
            'national_id' => $b['national_id'] ?? null,
            'name' => trim($b['name']),
            'birth_date' => $b['birth_date'] ?? null,
            'phone' => trim($b['phone']),
            'gender' => $b['gender'] ?? null,
            'blood_type' => $b['blood_type'] ?? null,
            'address' => $b['address'] ?? null,
            'county' => $b['county'] ?? null,
            'sub_county' => $b['sub_county'] ?? null,
            'created_by' => ApiAuth::user()->id,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if (!$id) {
            $this->error(500, 'internal_error', 'Could not create patient');
            return;
        }

        $patientNo = 'PT-' . str_pad($id, 6, '0', STR_PAD_LEFT);
        (new Patient())->update($id, ['patient_no' => $patientNo]);

        Audit::log('api.patient_created', "Patient $patientNo via API token " . ApiAuth::token()->id);
        $this->created((new Patient())->find($id));
    }

    public function update($id)
    {
        if (!$this->requirePerm('create_patient')) return;

        $patient = (new Patient())->find($id);
        if (!$patient) {
            $this->notFound('Patient');
            return;
        }

        $b = $this->body();
        $allowed = ['national_id', 'name', 'birth_date', 'phone', 'gender',
                    'blood_type', 'address', 'county', 'sub_county'];
        $data = [];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $b)) $data[$f] = $b[$f];
        }
        if (isset($data['gender']) && !in_array($data['gender'], ['male', 'female'], true)) {
            $this->error(422, 'validation', 'gender must be male or female');
            return;
        }
        if (isset($data['name']) && trim($data['name']) === '') {
            $this->error(422, 'validation', 'name cannot be empty');
            return;
        }

        if ($data) {
            (new Patient())->update($id, $data);
            Audit::log('api.patient_updated', "Patient #$id via API token " . ApiAuth::token()->id);
        }
        $this->ok((new Patient())->find($id));
    }

    /** GET /patients/{id}/visits */
    public function getVisits($id)
    {
        if (!$this->requirePerm('view_patient_history')) return;
        if (!(new Patient())->find($id)) {
            $this->notFound('Patient');
            return;
        }
        $this->ok((new Visit())->getByPatient($id));
    }

    /** GET /patients/{id}/prescriptions */
    public function getPrescriptions($id)
    {
        if (!$this->requirePerm('view_prescription')) return;
        if (!(new Patient())->find($id)) {
            $this->notFound('Patient');
            return;
        }
        $this->ok((new Prescription())->getByPatient($id, 50));
    }
}
