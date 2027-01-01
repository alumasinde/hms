<?php
// t05 - billing: invoice creation, totals refresh, payment
// allocation, charge capture on the billing queue stage.

require __DIR__ . '/bootstrap.php';

section('t05: Billing & charge capture');

$pdo = db();
$invoice = new Invoice();
$org = testOrgId();

$pid = makePatient();
$vid = makeVisit($pid);

// --- Manual invoice with items ---
$invNo = uniq('ZZ-INV');
$pdo->prepare(
    "INSERT INTO invoices (organization_id, invoice_no, patient_id, visit_id, status,
                           subtotal, discount, tax, total, paid_amount, balance, created_by)
     VALUES (:o, :n, :p, :v, 'open', 1500.00, 0, 0, 1500.00, 0, 1500.00, :u)"
)->execute(['o' => $org, 'n' => $invNo, 'p' => $pid, 'v' => $vid, 'u' => testUserId()]);
$invId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM invoices WHERE id = $invId"));

$pdo->prepare(
    "INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total)
     VALUES (:i, 'ZZTEST service', 3, 500.00, 1500.00)"
)->execute(['i' => $invId]);
cleanup(function () use ($invId) {
    db()->exec("DELETE FROM invoice_items WHERE invoice_id = $invId");
});

$items = $invoice->getItems($invId);
check('invoice items retrievable', count($items) === 1 && (float)$items[0]->total === 1500.00);

// --- Partial payment keeps invoice open ---
$pdo->prepare(
    "INSERT INTO payments (organization_id, receipt_no, payer_type, patient_id, method, amount, paid_at)
     VALUES (:o, :r, 'patient', :p, 'cash', 500.00, NOW())"
)->execute(['o' => $org, 'r' => uniq('ZZ-RCP'), 'p' => $pid]);
$payId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM payments WHERE id = $payId"));

$pdo->prepare(
    "INSERT INTO payment_allocations (payment_id, invoice_id, amount) VALUES (:p, :i, 500.00)"
)->execute(['p' => $payId, 'i' => $invId]);
cleanup(function () use ($payId) {
    db()->exec("DELETE FROM payment_allocations WHERE payment_id = $payId");
});

$invoice->refreshTotals($invId);
$inv = $invoice->find($invId);
check('partial payment: status partially-paid', $inv->status === 'partially-paid', "status {$inv->status}");
check('partial payment: balance 1000', abs((float)$inv->balance - 1000.00) < 0.01);

// --- Full payment settles the invoice ---
// payment_allocations is UNIQUE(payment_id, invoice_id): use a second payment.
$pdo->prepare(
    "INSERT INTO payments (organization_id, receipt_no, payer_type, patient_id, method, amount, paid_at)
     VALUES (:o, :r, 'patient', :p, 'mpesa', 1000.00, NOW())"
)->execute(['o' => $org, 'r' => uniq('ZZ-RCP'), 'p' => $pid]);
$payId2 = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM payments WHERE id = $payId2"));

$pdo->prepare(
    "INSERT INTO payment_allocations (payment_id, invoice_id, amount) VALUES (:p, :i, 1000.00)"
)->execute(['p' => $payId2, 'i' => $invId]);
$invoice->refreshTotals($invId);
$inv = $invoice->find($invId);
check('full payment: status paid', $inv->status === 'paid');
check('full payment: balance zero', abs((float)$inv->balance) < 0.01);

// --- Charge capture: advancing a visit to billing auto-drafts an invoice ---
$vid2 = makeVisit($pid);
$queue = new QueueEntry();
$dept = testDeptId();
$qe1 = $queue->advance($vid2, 'registration', $org, $dept);
$qe2 = $queue->advance($vid2, 'billing', $org);
cleanup(function () use ($qe1, $qe2) {
    foreach ([$qe1, $qe2] as $id) {
        if ($id) db()->exec("DELETE FROM queue_entries WHERE id = " . (int)$id);
    }
});

$draft = $pdo->prepare("SELECT * FROM invoices WHERE visit_id = :v AND status != 'cancelled'");
$draft->execute(['v' => $vid2]);
$draft = $draft->fetch();
check('reaching billing auto-drafts invoice', $draft !== false);
if ($draft) {
    cleanup(function () use ($draft) {
        db()->exec("DELETE FROM invoice_items WHERE invoice_id = " . (int)$draft->id);
        db()->exec("DELETE FROM invoices WHERE id = " . (int)$draft->id);
    });
    $draftItems = $invoice->getItems($draft->id);
    check('auto-drafted invoice has priced items', count($draftItems) >= 1);
    check('auto-drafted invoice has positive total', (float)$draft->total > 0);
}

summary();
