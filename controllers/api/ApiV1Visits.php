<?php
// controllers/api/ApiV1Visits.php

class ApiV1Visits extends ApiV1Base
{
    public function index()
    {
        if (!$this->requirePerm('view_patient_history')) return;

        $where = 'WHERE 1=1';
        $params = [];
        if (($pid = (int)($_GET['patient_id'] ?? 0)) > 0) {
            $where .= ' AND patient_id = :pid';
            $params['pid'] = $pid;
        }
        if (($s = $_GET['status'] ?? '') !== '') {
            $where .= ' AND status = :s';
            $params['s'] = $s;
        }
        if (($d = $_GET['date'] ?? '') !== '') {
            $where .= ' AND DATE(visit_date) = :d';
            $params['d'] = $d;
        }

        list($rows, $meta) = $this->paginate('visits', $where, $params, 'visit_date DESC');
        $this->ok($rows, $meta);
    }

    public function show($id)
    {
        if (!$this->requirePerm('view_patient_history')) return;

        $visit = (new Visit())->getWithDetails($id);
        if (!$visit) {
            $this->notFound('Visit');
            return;
        }
        $visit->prescriptions = (new Prescription())->getByVisit($id);
        $this->ok($visit);
    }

    public function store()
    {
        if (!$this->requirePerm('create_visit')) return;

        $b = $this->body();
        $patientId = (int)($b['patient_id'] ?? 0);
        if (!(new Patient())->find($patientId)) {
            $this->error(422, 'validation', 'valid patient_id is required');
            return;
        }

        $type = in_array($b['visit_type'] ?? '', ['opd', 'ipd', 'emergency', 'review'], true)
            ? $b['visit_type'] : 'opd';

        $id = (new Visit())->create([
            'patient_id' => $patientId,
            'doctor_id' => (int)($b['doctor_id'] ?? 0) ?: ApiAuth::user()->id,
            'department_id' => ($b['department_id'] ?? '') ?: null,
            'visit_type' => $type,
            'complaint' => $b['complaint'] ?? '',
            'diagnosis' => $b['diagnosis'] ?? '',
            'notes' => $b['notes'] ?? '',
            'status' => 'waiting',
            'visit_date' => $b['visit_date'] ?? date('Y-m-d H:i:s'),
        ]);

        if (!$id) {
            $this->error(500, 'internal_error', 'Could not create visit');
            return;
        }

        // Optionally enqueue the patient into a queue stage
        $stage = $b['enqueue'] ?? null;
        $validStages = ['registration', 'triage', 'consultation', 'laboratory',
                        'radiology', 'pharmacy', 'billing', 'checkout'];
        if (in_array($stage, $validStages, true)) {
            $queue = new QueueEntry();
            $orgId = ApiAuth::organizationId();
            $deptId = (int)($b['department_id'] ?? 0) ?: 1;
            $today = date('Y-m-d');
            $queue->create([
                'organization_id' => $orgId,
                'patient_id' => $patientId,
                'visit_id' => $id,
                'department_id' => $deptId,
                'queue_no' => $queue->nextQueueNo($orgId, $deptId, $today),
                'queue_date' => $today,
                'stage' => $stage,
                'priority' => in_array($b['priority'] ?? '', ['emergency', 'urgent', 'normal'], true)
                    ? $b['priority'] : 'normal',
                'status' => 'waiting',
            ]);
        }

        Audit::log('api.visit_created', "Visit #$id for patient #$patientId via API");
        $this->created((new Visit())->getWithDetails($id));
    }

    public function update($id)
    {
        if (!$this->requirePerm('create_visit')) return;

        $visit = (new Visit())->find($id);
        if (!$visit) {
            $this->notFound('Visit');
            return;
        }

        $b = $this->body();
        $data = [];
        foreach (['complaint', 'diagnosis', 'notes'] as $f) {
            if (array_key_exists($f, $b)) $data[$f] = $b[$f];
        }
        if (isset($b['status'])) {
            if (!in_array($b['status'], ['waiting', 'in-progress', 'completed', 'cancelled'], true)) {
                $this->error(422, 'validation', 'invalid status');
                return;
            }
            $data['status'] = $b['status'];
        }
        if (isset($b['doctor_id'])) $data['doctor_id'] = (int)$b['doctor_id'];
        if (isset($b['department_id'])) $data['department_id'] = (int)$b['department_id'] ?: null;

        if ($data) {
            (new Visit())->update($id, $data);
            Audit::log('api.visit_updated', "Visit #$id via API");
        }
        $this->ok((new Visit())->getWithDetails($id));
    }
}
