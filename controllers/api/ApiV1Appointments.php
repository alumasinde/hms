<?php
// controllers/api/ApiV1Appointments.php

class ApiV1Appointments extends ApiV1Base
{
    private static $statuses = ['scheduled', 'confirmed', 'checked-in', 'completed', 'cancelled', 'no-show'];

    public function index()
    {
        if (!$this->requirePerm('manage_appointments')) return;

        $where = 'WHERE organization_id = :o';
        $params = ['o' => ApiAuth::organizationId()];
        if (($s = $_GET['status'] ?? '') !== '') {
            $where .= ' AND status = :s';
            $params['s'] = $s;
        }
        if (($d = $_GET['date'] ?? '') !== '') {
            $where .= ' AND DATE(scheduled_at) = :d';
            $params['d'] = $d;
        }
        if (($pid = (int)($_GET['patient_id'] ?? 0)) > 0) {
            $where .= ' AND patient_id = :pid';
            $params['pid'] = $pid;
        }

        list($rows, $meta) = $this->paginate('appointments', $where, $params, 'scheduled_at ASC');
        $this->ok($rows, $meta);
    }

    public function show($id)
    {
        if (!$this->requirePerm('manage_appointments')) return;

        $appt = (new Appointment())->find($id);
        if (!$appt || (int)$appt->organization_id !== ApiAuth::organizationId()) {
            $this->notFound('Appointment');
            return;
        }
        $this->ok($appt);
    }

    public function store()
    {
        if (!$this->requirePerm('manage_appointments')) return;

        $b = $this->body();
        $patientId = (int)($b['patient_id'] ?? 0);
        $at = trim($b['scheduled_at'] ?? '');

        if (!(new Patient())->find($patientId) || $at === '') {
            $this->error(422, 'validation', 'patient_id and scheduled_at are required');
            return;
        }
        if (!strtotime($at)) {
            $this->error(422, 'validation', 'scheduled_at must be a valid datetime');
            return;
        }

        $pdo = $this->pdo;
        try {
            $pdo->beginTransaction();
            $no = (new DocumentCounter())->next('appointment', ApiAuth::organizationId());
            $id = (new Appointment())->create([
                'organization_id' => ApiAuth::organizationId(),
                'appointment_no' => $no,
                'patient_id' => $patientId,
                'doctor_id' => ($b['doctor_id'] ?? '') ?: null,
                'department_id' => ($b['department_id'] ?? '') ?: null,
                'scheduled_at' => date('Y-m-d H:i:s', strtotime($at)),
                'reason' => trim($b['reason'] ?? '') ?: null,
                'status' => 'scheduled',
                'notes' => trim($b['notes'] ?? '') ?: null,
                'created_by' => ApiAuth::user()->id,
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log('API appointment error: ' . $e->getMessage());
            $this->error(500, 'internal_error', 'Could not create appointment');
            return;
        }

        Audit::log('api.appointment_created', "Appointment $no via API");
        $this->created((new Appointment())->find($id));
    }

    public function update($id)
    {
        if (!$this->requirePerm('manage_appointments')) return;

        $appt = (new Appointment())->find($id);
        if (!$appt || (int)$appt->organization_id !== ApiAuth::organizationId()) {
            $this->notFound('Appointment');
            return;
        }

        $b = $this->body();
        $data = [];
        if (isset($b['status'])) {
            if (!in_array($b['status'], self::$statuses, true)) {
                $this->error(422, 'validation', 'invalid status');
                return;
            }
            $data['status'] = $b['status'];
        }
        if (isset($b['scheduled_at']) && strtotime($b['scheduled_at'])) {
            $data['scheduled_at'] = date('Y-m-d H:i:s', strtotime($b['scheduled_at']));
        }
        foreach (['reason', 'notes', 'doctor_id', 'department_id'] as $f) {
            if (array_key_exists($f, $b)) $data[$f] = $b[$f];
        }

        if ($data) (new Appointment())->update($id, $data);
        $this->ok((new Appointment())->find($id));
    }
}
