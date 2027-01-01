<?php
// controllers/api/ApiV1Lis.php
// Laboratory Information System (analyzer middleware) interface.
//
//   GET  /api/v1/lis/worklist   pending + collected request items
//   POST /api/v1/lis/results    push analyzer results
//
// Token scope: lis_interface.
// Results are recorded as "resulted" - human verification is still
// required before they reach the clinician (LabController::verify).

class ApiV1Lis extends ApiV1Base
{
    /**
     * GET /api/v1/lis/worklist
     * Query: ?status=collected|requested|any (default: non-final)
     */
    public function getWorklist()
    {
        if (!$this->requirePerm('lis_interface')) return;

        $orgId = ApiAuth::user()->organization_id;
        $stmt = $this->pdo->prepare(
            "SELECT i.id AS item_id, r.request_no, r.priority, r.clinical_notes,
                    i.status AS item_status, t.code AS test_code, t.name AS test_name,
                    t.specimen_type, t.unit, t.reference_range,
                    p.patient_no, p.gender, p.birth_date
             FROM lab_request_items i
             JOIN lab_requests r ON i.request_id = r.id
             JOIN lab_tests t ON i.lab_test_id = t.id
             JOIN patients p ON r.patient_id = p.id
             WHERE r.organization_id = :o
               AND i.status IN ('pending','collected')
             ORDER BY FIELD(r.priority,'stat','urgent','routine'), r.id"
        );
        $stmt->execute(['o' => $orgId]);

        $items = array_map(function ($r) {
            return [
                'item_id' => (int)$r->item_id,
                'request_no' => $r->request_no,
                'priority' => $r->priority,
                'status' => $r->item_status,
                'test' => [
                    'code' => $r->test_code, 'name' => $r->test_name,
                    'specimen' => $r->specimen_type, 'unit' => $r->unit,
                    'reference_range' => $r->reference_range,
                ],
                'patient' => [
                    'patient_no' => $r->patient_no, 'gender' => $r->gender,
                    'age' => $r->birth_date
                        ? (int)date_diff(date_create($r->birth_date), date_create('today'))->y
                        : null,
                ],
            ];
        }, $stmt->fetchAll());

        $this->ok(['items' => $items, 'count' => count($items)]);
    }

    /**
     * POST /api/v1/lis/results
     * {
     *   "request_no": "LAB-2026-0001",
     *   "analyzer": "Sysmex XN-550",
     *   "results": [
     *     {"test_code": "FBC", "value": "5.2", "unit": "x10^9/L",
     *      "flag": "normal", "remarks": ""},
     *     {"item_id": 123, "value": "positive", "flag": "abnormal"}
     *   ]
     * }
     */
    public function postResults()
    {
        if (!$this->requirePerm('lis_interface')) return;

        $body = $this->body();
        $requestNo = trim($body['request_no'] ?? '');
        $results = $body['results'] ?? [];
        $orgId = ApiAuth::user()->organization_id;
        $userId = ApiAuth::user()->id;

        if ($requestNo === '' || !is_array($results) || !$results) {
            $this->error(422, 'validation_failed',
                'request_no and a non-empty results array are required');
            return;
        }

        $req = $this->pdo->prepare(
            "SELECT * FROM lab_requests WHERE request_no = :n AND organization_id = :o"
        );
        $req->execute(['n' => $requestNo, 'o' => $orgId]);
        $req = $req->fetch();

        $log = $this->pdo->prepare(
            "INSERT INTO lis_messages (organization_id, direction, message_type,
                                       request_no, analyzer, payload, status, error)
             VALUES (:o, 'in', 'results', :n, :a, :p, :s, :e)"
        );

        if (!$req) {
            $log->execute([
                'o' => $orgId, 'n' => $requestNo,
                'a' => $body['analyzer'] ?? null, 'p' => json_encode($body),
                's' => 'rejected', 'e' => 'unknown request_no',
            ]);
            $this->error(404, 'not_found', "No lab request $requestNo");
            return;
        }

        // Resolve the items: by item_id or by test code within the request
        $updated = [];
        $errors = [];
        foreach ($results as $i => $r) {
            $value = trim((string)($r['value'] ?? ''));
            if ($value === '') {
                $errors[] = "result[$i]: empty value";
                continue;
            }
            $item = null;
            if (!empty($r['item_id'])) {
                $q = $this->pdo->prepare(
                    "SELECT * FROM lab_request_items WHERE id = :i AND request_id = :r"
                );
                $q->execute(['i' => $r['item_id'], 'r' => $req->id]);
                $item = $q->fetch();
            } elseif (!empty($r['test_code'])) {
                $q = $this->pdo->prepare(
                    "SELECT i.* FROM lab_request_items i
                     JOIN lab_tests t ON i.lab_test_id = t.id
                     WHERE t.code = :c AND i.request_id = :r
                     ORDER BY i.id LIMIT 1"
                );
                $q->execute(['c' => $r['test_code'], 'r' => $req->id]);
                $item = $q->fetch();
            }
            if (!$item) {
                $errors[] = "result[$i]: no matching item";
                continue;
            }
            if (in_array($item->status, ['verified', 'rejected'], true)) {
                $errors[] = "result[$i]: item already {$item->status}";
                continue;
            }

            $flag = in_array($r['flag'] ?? 'normal', ['normal', 'abnormal', 'critical'], true)
                ? $r['flag'] : 'normal';
            $this->pdo->prepare(
                "UPDATE lab_request_items
                 SET status = 'resulted', result_value = :v, result_flag = :f,
                     remarks = :rem, resulted_by = :u, resulted_at = NOW()
                 WHERE id = :id"
            )->execute([
                'v' => $value, 'f' => $flag,
                'rem' => trim((string)($r['remarks'] ?? '')) ?: null,
                'u' => $userId, 'id' => $item->id,
            ]);
            $updated[] = (int)$item->id;
        }

        // Roll up request status when every item is resulted/verified
        $pending = $this->pdo->prepare(
            "SELECT COUNT(*) FROM lab_request_items
             WHERE request_id = :r AND status NOT IN ('resulted','verified','rejected')"
        );
        $pending->execute(['r' => $req->id]);
        if ((int)$pending->fetchColumn() === 0 && $req->status !== 'verified') {
            $this->pdo->prepare("UPDATE lab_requests SET status = 'completed' WHERE id = :r")
                ->execute(['r' => $req->id]);
        }

        $log->execute([
            'o' => $orgId, 'n' => $requestNo,
            'a' => $body['analyzer'] ?? null, 'p' => json_encode($body),
            's' => $errors ? 'error' : 'accepted',
            'e' => $errors ? implode('; ', $errors) : null,
        ]);

        if ($updated) {
            Notify::send($orgId, 'Analyzer results received',
                "$requestNo: " . count($updated) . ' item(s) resulted - pending verification',
                ['perm' => 'manage_lab', 'type' => 'info', 'link' => 'lab/views/' . $req->id]);
            Webhook::dispatch($orgId, 'lab.resulted', [
                'request_id' => (int)$req->id, 'request_no' => $requestNo,
                'items_resulted' => $updated,
            ]);
        }

        $this->ok([
            'request_no' => $requestNo,
            'items_updated' => $updated,
            'errors' => $errors,
        ], ['accepted' => empty($errors)]);
    }
}
