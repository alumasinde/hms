<?php
// t06 - inventory: stock ledger math, FEFO batch deduction,
// low-stock detection.

require __DIR__ . '/bootstrap.php';

section('t06: Inventory & FEFO');

$pdo = db();
$med = new Medicine();
$user = testUserId();
$org = testOrgId();

// Fixture medicine with high min_quantity so it is not "low stock" initially
$medName = uniq('ZZTEST Med');
$pdo->prepare(
    "INSERT INTO medicines (organization_id, name, min_quantity, critical_quantity, price)
     VALUES (:o, :n, 5, 2, 120.00)"
)->execute(['o' => $org, 'n' => $medName]);
$mid = (int)$pdo->lastInsertId();
cleanup(function () use ($mid) {
    db()->exec("DELETE FROM inventory_transactions WHERE medicine_id = $mid");
    db()->exec("DELETE FROM medicines WHERE id = $mid");
});

check('new medicine has zero stock', $med->getCurrentStock($mid) === 0);

// Two batches: later expiry first, earlier expiry second
$med->addStock($mid, 50, '2030-12-31', $user);
$med->addStock($mid, 30, '2027-06-01', $user);
check('stock sums both batches', $med->getCurrentStock($mid) === 80);

// FEFO ordering: earliest expiry first
$batches = $med->fefoBatches($mid);
check('fefoBatches returns batches', count($batches) >= 2);
check('FEFO order: earliest expiry first',
    $batches[0]['expiry_date'] === '2027-06-01',
    "first: {$batches[0]['expiry_date']}");

// Deduct 40: drains 30 from the 2027 batch, then 10 from 2030
$med->deductStock($mid, 40, 1, 'prescription', $user);
check('stock after deduction', $med->getCurrentStock($mid) === 40);

$rows = $pdo->prepare(
    "SELECT quantity, batch_expiry FROM inventory_transactions
     WHERE medicine_id = :m AND type = 'remove' ORDER BY id"
);
$rows->execute(['m' => $mid]);
$rows = $rows->fetchAll();
check('deduction produced remove entries', count($rows) >= 1);
check('removal tagged to earliest-expiry batch',
    $rows[0]->batch_expiry === '2027-06-01',
    "batch_expiry: {$rows[0]->batch_expiry}");

// FEFO after deduction: 2027 batch exhausted, 2030 partially drained
$batches = $med->fefoBatches($mid);
check('exhausted batch dropped from FEFO list',
    count($batches) === 1 && $batches[0]['expiry_date'] === '2030-12-31'
    && (int)$batches[0]['remaining'] === 40,
    json_encode($batches));

// Low stock detection: drop stock below min_quantity
$med->deductStock($mid, 38, 1, 'prescription', $user);
check('stock at 2 after further deduction', $med->getCurrentStock($mid) === 2);
$low = array_filter($med->getLowStock(), fn($m) => (int)$m->id === $mid);
check('medicine flagged low-stock below threshold', count($low) === 1);

// Search
check('medicine search finds fixture',
    count($med->search('ZZTEST Med')) >= 1);

summary();
