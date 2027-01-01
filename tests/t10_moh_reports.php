<?php
// t10 - MOH reporting layer: indicator seeds, mappings, 706 aggregation
// rules, 717 tier x encounter grid, 240 register, serials, encounter_type.

require __DIR__ . '/bootstrap.php';

section('t10: MOH reports');

$pdo = db();
$org = testOrgId();
$uid = testUserId();

// ---------- Schema: reporting tables and new columns ----------
foreach (['moh_report_indicators', 'lab_moh_mappings', 'lab_test_parameters'] as $t) {
    check("table $t exists", (bool)$pdo->query("SHOW TABLES LIKE '$t'")->fetch());
}
$col = $pdo->query("SHOW COLUMNS FROM lab_tests LIKE 'service_tier'")->fetch();
check('lab_tests.service_tier exists', (bool)$col);
$col = $pdo->query("SHOW COLUMNS FROM lab_requests LIKE 'encounter_type'")->fetch();
check('lab_requests.encounter_type exists', (bool)$col);
$col = $pdo->query("SHOW COLUMNS FROM lab_request_items LIKE 'result_flag'")->fetch();
check('result_flag widened to varchar', $col && stripos($col->Type, 'varchar') !== false, $col->Type ?? 'missing');
foreach (['daily_lab_serial', 'is_referred_out', 'referral_lab_name'] as $c) {
    check("items.$c exists", (bool)$pdo->query("SHOW COLUMNS FROM lab_request_items LIKE '$c'")->fetch());
}

// ---------- Seeds ----------
$n706 = $pdo->query("SELECT COUNT(*) FROM moh_report_indicators WHERE form_code='MOH_706' AND form_version='2020_REV'")->fetchColumn();
check('MOH 706 indicators seeded', $n706 >= 30, "got $n706");
$n717 = $pdo->query("SELECT COUNT(*) FROM moh_report_indicators WHERE form_code='MOH_717' AND form_version='2020_REV'")->fetchColumn();
check('MOH 717 indicators seeded', $n717 == 4, "got $n717");

$nm = $pdo->query("SELECT COUNT(*) FROM lab_moh_mappings")->fetchColumn();
check('mappings seeded', $nm >= 30, "got $nm");
$unmapped = $pdo->query(
    "SELECT COUNT(*) FROM lab_moh_mappings m
     LEFT JOIN moh_report_indicators i ON i.id = m.moh_indicator_id
     WHERE i.id IS NULL"
)->fetchColumn();
check('all mappings resolve to indicators', $unmapped == 0);
$referred = $pdo->query(
    "SELECT COUNT(*) FROM lab_moh_mappings WHERE aggregation_rule = 'COUNT_REFERRED' AND lab_test_id IS NULL"
)->fetchColumn();
check('referral catch-all mapping exists', $referred >= 1);

// ---------- Fixtures: request + items ----------
$pid = makePatient();
$vid = makeVisit($pid);
// Each request holds one item (uq_request_test makes test per request unique)
$reqIds = [];
$mkRequest = function ($encounter = 'OUTPATIENT') use ($pdo, $org, $vid, $pid, $uid, &$reqIds) {
    $pdo->prepare(
        "INSERT INTO lab_requests (organization_id, request_no, visit_id, patient_id, doctor_id,
                                   encounter_type, status)
         VALUES (:o, :n, :v, :p, :u, :e, 'requested')"
    )->execute(['o' => $org, 'n' => uniq('ZZ-LR'), 'v' => $vid, 'p' => $pid, 'u' => $uid, 'e' => $encounter]);
    $id = (int)$pdo->lastInsertId();
    $reqIds[] = $id;
    cleanup(fn() => db()->exec("DELETE FROM lab_requests WHERE id = $id"));
    return $id;
};

$testId = (int)$pdo->query("SELECT id FROM lab_tests WHERE code = 'MAL-RDT' LIMIT 1")->fetchColumn();
check('MAL-RDT seeded test exists', $testId > 0);

$mkItem = function ($status, $flag, $verifiedAt, $extra = [], $encounter = 'OUTPATIENT')
        use ($pdo, $testId, $mkRequest) {
    $reqId = $mkRequest($encounter);
    $pdo->prepare(
        "INSERT INTO lab_request_items (request_id, lab_test_id, status, result_flag,
                                        result_value, verified_at, is_referred_out)
         VALUES (:request_id, :lab_test_id, :status, :result_flag, :result_value,
                 :verified_at, :referred)"
    )->execute([
        'request_id' => $reqId, 'lab_test_id' => $testId,
        'status' => $status, 'result_flag' => $flag,
        'result_value' => 'x', 'verified_at' => $verifiedAt,
        'referred' => $extra['is_referred_out'] ?? 0,
    ]);
    $id = (int)$pdo->lastInsertId();
    cleanup(fn() => db()->exec("DELETE FROM lab_request_items WHERE id = $id"));
    return $id;
};

$from = '2026-12-01'; $end = '2027-01-01';
$inWindow = '2026-12-15 10:00:00';
$mkItem('verified', 'positive', $inWindow);           // counts examined + positive
$mkItem('verified', 'negative', $inWindow);           // counts examined only
$mkItem('resulted', 'positive', $inWindow);           // not verified, no count
$mkItem('verified', 'positive', '2026-11-15 10:00:00'); // outside window
$mkItem('verified', 'positive', $inWindow, ['is_referred_out' => 1]); // referred, excluded from examined
$refItem = $mkItem('collected', null, null, ['is_referred_out' => 1]); // referred, unverified still counts for sec 8
// referred items are counted on created_at; backdate both into the window
$pdo->exec("UPDATE lab_request_items SET created_at = '2026-12-15 10:00:00'
            WHERE is_referred_out = 1 AND request_id IN (
                SELECT id FROM lab_requests WHERE request_no LIKE 'ZZ-LR%')");

// ---------- Aggregation query mirrors ReportController::moh706 ----------
$agg = $pdo->prepare(
    "SELECT m.moh_indicator_id, m.aggregation_rule, i.id AS item_id, i.result_flag
     FROM lab_moh_mappings m
     JOIN lab_request_items i ON (m.lab_test_id IS NULL OR i.lab_test_id = m.lab_test_id)
     JOIN lab_requests r ON r.id = i.request_id AND r.organization_id = :o2
     WHERE m.organization_id = :o AND r.request_no LIKE 'ZZ-LR%'
       AND (
            (m.aggregation_rule = 'COUNT_REFERRED'
                AND i.is_referred_out = 1 AND i.created_at >= :f AND i.created_at < :t)
         OR (m.aggregation_rule != 'COUNT_REFERRED'
                AND i.status = 'verified' AND i.is_referred_out = 0
                AND i.verified_at >= :f2 AND i.verified_at < :t2
                AND (m.encounter_filter = 'ALL' OR r.encounter_type = m.encounter_filter))
       )"
);
$agg->execute(['o' => $org, 'o2' => $org, 'f' => $from, 't' => $end, 'f2' => $from, 't2' => $end]);
$counts = [];
foreach ($agg->fetchAll() as $r) {
    $hit = match ($r->aggregation_rule) {
        'COUNT_ALL_VERIFIED' => true,
        'COUNT_POSITIVE' => $r->result_flag === 'positive',
        'COUNT_ABNORMAL' => in_array($r->result_flag, ['abnormal', 'critical'], true),
        'COUNT_REFERRED' => true,
        default => false,
    };
    if ($hit) $counts[$r->moh_indicator_id][$r->item_id] = true;
}
$indId = function ($code) use ($pdo) {
    return (int)$pdo->query(
        "SELECT id FROM moh_report_indicators WHERE indicator_code = '$code' AND form_version = '2020_REV'"
    )->fetchColumn();
};

$examined = count($counts[$indId('706_2.2_EXAMINED')] ?? []);
$positive = count($counts[$indId('706_2.2_POSITIVE')] ?? []);
$referredN = count($counts[$indId('706_8.1_REFERRED')] ?? []);
check('examined counts verified in-window only', $examined === 2, "got $examined");
check('positive counts flag=positive only', $positive === 1, "got $positive");
check('referred counted regardless of verify', $referredN === 2, "got $referredN");

// ---------- MOH 717 grid: tier x encounter ----------
$mkItem('verified', 'normal', $inWindow, [], 'INPATIENT');
$grid = $pdo->prepare(
    "SELECT t.service_tier, r.encounter_type, COUNT(i.id) AS n
     FROM lab_request_items i
     JOIN lab_requests r ON r.id = i.request_id
     JOIN lab_tests t ON t.id = i.lab_test_id
     WHERE r.patient_id = :pid AND r.request_no LIKE 'ZZ-LR%'
       AND i.status = 'verified' AND i.is_referred_out = 0
       AND i.verified_at >= :f AND i.verified_at < :t
     GROUP BY t.service_tier, r.encounter_type"
);
$grid->execute(['pid' => $pid, 'f' => $from, 't' => $end]);
$rows = [];
foreach ($grid->fetchAll() as $g) { $rows[$g->service_tier . '/' . $g->encounter_type] = (int)$g->n; }
check('717 routine OP count', ($rows['ROUTINE/OUTPATIENT'] ?? 0) === 2, json_encode($rows));
check('717 routine IP count', ($rows['ROUTINE/INPATIENT'] ?? 0) === 1, json_encode($rows));

// ---------- encounter_type detection mirrors LabController::store ----------
$det = $pdo->prepare("SELECT 1 FROM admissions WHERE patient_id = :p AND status = 'admitted' LIMIT 1");
$det->execute(['p' => $pid]);
check('no admission -> outpatient', !$det->fetch());
$bedId = (int)$pdo->query("SELECT id FROM beds LIMIT 1")->fetchColumn();
if ($bedId) {
    $pdo->prepare("INSERT INTO admissions (organization_id, patient_id, bed_id, reason, status, admitted_by, admitted_at)
                   VALUES (:o,:p,:b,'ZZTEST','admitted',:u,NOW())")
        ->execute(['o' => $org, 'p' => $pid, 'b' => $bedId, 'u' => $uid]);
    $admId = (int)$pdo->lastInsertId();
    cleanup(fn() => db()->exec("DELETE FROM admissions WHERE id = $admId"));
    $det->execute(['p' => $pid]);
    check('active admission -> inpatient', (bool)$det->fetch());
}

// ---------- dailySerial format via reflection ----------
$ctrl = new LabController();
$m = new ReflectionMethod($ctrl, 'dailySerial');
$m->setAccessible(true);
$serial = $m->invoke($ctrl, (object)['department_category' => 'PARASITOLOGY', 'id' => 42]);
check('serial format DEPT-yymmdd-id', (bool)preg_match('/^PARA-\d{6}-0042$/', $serial), $serial);

// ---------- MOH 240 register ordering: NULL serials last ----------
$reg = $pdo->prepare(
    "SELECT i.daily_lab_serial FROM lab_request_items i
     JOIN lab_requests r ON r.id = i.request_id
     WHERE r.patient_id = :pid AND r.request_no LIKE 'ZZ-LR%'
     ORDER BY i.daily_lab_serial IS NULL, i.daily_lab_serial, i.id"
);
$reg->execute(['pid' => $pid]);
$serials = $reg->fetchAll(PDO::FETCH_COLUMN);
check('register rows returned', count($serials) === 7);
