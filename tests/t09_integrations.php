<?php
// t09 - integrations: document counters, SMS/message log, M-Pesa
// settlement path, LIS result intake, MOH report bucketing.

require __DIR__ . '/bootstrap.php';

section('t09: Integrations');

$pdo = db();
$org = testOrgId();
$uid = testUserId();

// ---------- DocumentCounter: atomic, sequential, org-scoped ----------
$doc = new DocumentCounter();
$dt = 'zz' . substr(bin2hex(random_bytes(3)), 0, 6);
$n1 = $doc->next($dt, $org);
$n2 = $doc->next($dt, $org);
check('counter sequential', substr($n2, -4) === str_pad((int)substr($n1, -4) + 1, 4, '0', STR_PAD_LEFT), "$n1 -> $n2");
// Different doc_type gets an independent sequence (org scoping uses a
// foreign key, so an unknown org id can't be probed directly)
$other = $doc->next($dt . 'x', $org);
check('counter per doc_type', substr($other, -4) === '0001');
cleanup(function () use ($dt, $org) {
    db()->exec("DELETE FROM document_counters WHERE doc_type = '$dt'");
});

// Rapid calls must not duplicate (unique key + atomic upsert)
$ids = [];
for ($i = 0; $i < 5; $i++) {
    $ids[] = $doc->next($dt, $org);
}
check('counter unique under burst', count(array_unique($ids)) === 5);

// ---------- Sms: log provider writes message_log ----------
$pid = makePatient();
$logId = Sms::send('0700111222', 'ZZTEST message', $org, 'test');
check('sms returns log id', $logId > 0);
$row = $pdo->query("SELECT * FROM message_log WHERE id = $logId")->fetch();
check('sms logged', $row && in_array($row->status, ['logged', 'sent', 'failed'], true));
check('sms channel', $row->channel === 'sms');
check('phone normalized to 254', $row->recipient === '254700111222');
cleanup(fn() => db()->exec("DELETE FROM message_log WHERE id = $logId"));

check('normalizePhone handles +254', Sms::normalizePhone('+254 711 000 111') === '254711000111');
check('isSendable rejects short', !Sms::isSendable('123'));

// ---------- M-Pesa settlement via handleCallback ----------
$vid = makeVisit($pid);
// settle() advances the visit to checkout, leaving a queue row behind
cleanup(fn() => db()->exec("DELETE FROM queue_entries WHERE visit_id = $vid"));
$invNo = uniq('ZZ-INV');
$pdo->prepare(
    "INSERT INTO invoices (organization_id, invoice_no, patient_id, visit_id, status,
                           subtotal, discount, tax, total, paid_amount, balance, created_by)
     VALUES (:o, :n, :p, :v, 'open', 800.00, 0, 0, 800.00, 0, 800.00, :u)"
)->execute(['o' => $org, 'n' => $invNo, 'p' => $pid, 'v' => $vid, 'u' => $uid]);
$invId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM invoices WHERE id = $invId"));
cleanup(fn() => db()->exec("DELETE FROM notifications WHERE link = 'billing/views/$invId'"));

$checkout = uniq('ws_CO_');
$pdo->prepare(
    "INSERT INTO mpesa_transactions
     (organization_id, invoice_id, phone, amount, checkout_request_id, status, initiated_by)
     VALUES (:o, :i, '254700111222', 800.00, :c, 'pending', :u)"
)->execute(['o' => $org, 'i' => $invId, 'c' => $checkout, 'u' => $uid]);
$txnId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM mpesa_transactions WHERE id = $txnId"));

$handled = Mpesa::handleCallback([
    'Body' => ['stkCallback' => [
        'MerchantRequestID' => uniq('mr_'),
        'CheckoutRequestID' => $checkout,
        'ResultCode' => 0,
        'ResultDesc' => 'The service request is processed successfully.',
        'CallbackMetadata' => ['Item' => [
            ['Name' => 'Amount', 'Value' => 800],
            ['Name' => 'MpesaReceiptNumber', 'Value' => 'ZZTESTRCPT1'],
            ['Name' => 'PhoneNumber', 'Value' => 254700111222],
        ]],
    ]],
]);
check('callback handled', $handled === true);

$txn = $pdo->query("SELECT * FROM mpesa_transactions WHERE id = $txnId")->fetch();
check('txn settled', $txn->status === 'success');
check('receipt recorded', $txn->mpesa_receipt === 'ZZTESTRCPT1');
check('payment linked', (int)$txn->payment_id > 0);
cleanup(fn() => db()->exec("DELETE FROM payments WHERE id = {$txn->payment_id}"));
cleanup(fn() => db()->exec("DELETE FROM payment_allocations WHERE payment_id = {$txn->payment_id}"));

$inv = (new Invoice())->find($invId);
check('invoice settled by callback', $inv->status === 'paid', "status {$inv->status}");
check('balance zero', abs((float)$inv->balance) < 0.01);

$pay = $pdo->query("SELECT * FROM payments WHERE id = {$txn->payment_id}")->fetch();
check('payment method mpesa', $pay->method === 'mpesa');
check('payment tied to patient', (int)$pay->patient_id === $pid);

// Idempotent: a duplicate callback must not double-pay
$handled2 = Mpesa::handleCallback([
    'Body' => ['stkCallback' => [
        'CheckoutRequestID' => $checkout,
        'ResultCode' => 0, 'ResultDesc' => 'retry',
        'CallbackMetadata' => ['Item' => []],
    ]],
]);
$payCount = (int)$pdo->query(
    "SELECT COUNT(*) FROM payment_allocations WHERE invoice_id = $invId"
)->fetchColumn();
check('repeat callback idempotent', $handled2 === true && $payCount === 1);

// Failure path
$checkout2 = uniq('ws_CO_');
$pdo->prepare(
    "INSERT INTO mpesa_transactions
     (organization_id, invoice_id, phone, amount, checkout_request_id, status)
     VALUES (:o, :i, '254700111222', 800.00, :c, 'pending')"
)->execute(['o' => $org, 'i' => $invId, 'c' => $checkout2]);
$txn2 = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM mpesa_transactions WHERE id = $txn2"));

Mpesa::handleCallback([
    'Body' => ['stkCallback' => [
        'CheckoutRequestID' => $checkout2,
        'ResultCode' => 1032,
        'ResultDesc' => 'Request cancelled by user',
    ]],
]);
$t2 = $pdo->query("SELECT * FROM mpesa_transactions WHERE id = $txn2")->fetch();
check('cancelled push marked failed', $t2->status === 'failed' && $t2->result_code === 1032);

// Unknown checkout id: must not settle anything
$handled3 = Mpesa::handleCallback([
    'Body' => ['stkCallback' => [
        'CheckoutRequestID' => 'ws_CO_DOESNOTEXIST',
        'ResultCode' => 0,
        'CallbackMetadata' => ['Item' => []],
    ]],
]);
check('unknown callback ignored', $handled3 === false);

// ---------- LIS-style result intake (same SQL as ApiV1Lis) ----------
$reqNo = uniq('ZZ-LAB-');
$labTestId = (int)$pdo->query("SELECT id FROM lab_tests LIMIT 1")->fetchColumn();
check('lab test exists for fixture', $labTestId > 0);

$pdo->prepare(
    "INSERT INTO lab_requests (organization_id, request_no, visit_id, patient_id, doctor_id, status)
     VALUES (:o, :r, :v, :p, :d, 'collected')"
)->execute(['o' => $org, 'r' => $reqNo, 'v' => $vid, 'p' => $pid, 'd' => $uid]);
$reqId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM lab_requests WHERE id = $reqId"));

$pdo->prepare(
    "INSERT INTO lab_request_items (request_id, lab_test_id, status) VALUES (:r, :t, 'collected')"
)->execute(['r' => $reqId, 't' => $labTestId]);
$itemId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM lab_request_items WHERE id = $itemId"));

// Item appears in the worklist filter used by getWorklist
$wl = $pdo->prepare(
    "SELECT COUNT(*) FROM lab_request_items i JOIN lab_requests r ON i.request_id = r.id
     WHERE r.organization_id = :o AND i.status IN ('pending','collected') AND i.id = :i"
);
$wl->execute(['o' => $org, 'i' => $itemId]);
check('item visible on LIS worklist', (int)$wl->fetchColumn() === 1);

// Result it, then roll up the request
$pdo->prepare(
    "UPDATE lab_request_items SET status = 'resulted', result_value = '5.4',
            result_flag = 'normal', resulted_by = :u, resulted_at = NOW() WHERE id = :i"
)->execute(['u' => $uid, 'i' => $itemId]);
$pending = $pdo->query(
    "SELECT COUNT(*) FROM lab_request_items
     WHERE request_id = $reqId AND status NOT IN ('resulted','verified','rejected')"
)->fetchColumn();
check('result posted', (int)$pending === 0);
$pdo->exec("UPDATE lab_requests SET status = 'completed' WHERE id = $reqId");
check('request rolled up', $pdo->query("SELECT status FROM lab_requests WHERE id = $reqId")->fetchColumn() === 'completed');

// lis_messages audit write works
$pdo->prepare(
    "INSERT INTO lis_messages (organization_id, direction, message_type, request_no, payload, status)
     VALUES (:o, 'in', 'results', :n, '{}', 'accepted')"
)->execute(['o' => $org, 'n' => $reqNo]);
$lisId = (int)$pdo->lastInsertId();
check('lis message audited', $lisId > 0);
cleanup(fn() => db()->exec("DELETE FROM lis_messages WHERE id = $lisId"));

// ---------- MOH 705 bucketing ----------
$m = new ReflectionMethod('ReportController', 'bucketFor');
$m->setAccessible(true);
$buckets = (new ReflectionMethod('ReportController', 'diseaseBuckets'));
$buckets->setAccessible(true);
$bk = $buckets->invoke(null);
check('malaria buckets', $m->invoke(null, 'Confirmed malaria', $bk) === 'Malaria');
check('unknown buckets to Other', $m->invoke(null, 'Zebra syndrome', $bk) === 'Other');
check('case-insensitive bucket', $m->invoke(null, 'MALARIA + UTI', $bk) === 'Malaria');

// Queue advance retry: occupy today's next queue_no with a DIFFERENT visit
// (same visit_id would be seen as this visit's own entry and returned).
$stageDept = (new QueueEntry())->departmentForStage('triage');
$occVid = makeVisit($pid);
cleanup(fn() => db()->exec("DELETE FROM queue_entries WHERE visit_id = $occVid"));
$maxNo = (int)$pdo->query(
    "SELECT COALESCE(MAX(queue_no), 0) FROM queue_entries
     WHERE department_id = " . (int)$stageDept . " AND queue_date = CURDATE()"
)->fetchColumn();
$occNo = $maxNo + 1;
$pdo->prepare(
    "INSERT INTO queue_entries (organization_id, patient_id, visit_id, department_id,
                                queue_no, queue_date, stage, status)
     VALUES (:o, :p, :v, :d, :n, CURDATE(), 'triage', 'waiting')"
)->execute(['o' => $org, 'p' => $pid, 'v' => $occVid, 'd' => $stageDept, 'n' => $occNo]);
$occId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM queue_entries WHERE id = $occId"));

$newId = (new QueueEntry())->advance($vid, 'triage', $org, $stageDept);
check('advance retries past taken number', $newId > 0);
$no = (int)$pdo->query("SELECT queue_no FROM queue_entries WHERE id = $newId")->fetchColumn();
check('retry got a different number', $no !== $occNo && $no === $occNo + 1, "got $no");
cleanup(fn() => db()->exec("DELETE FROM queue_entries WHERE id = $newId"));

summary();
