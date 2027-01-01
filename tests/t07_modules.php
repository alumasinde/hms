<?php
// t07 - new modules: IPD (ward/bed/admission), radiology orders,
// procurement (suppliers, purchase orders, receiving).

require __DIR__ . '/bootstrap.php';

section('t07: IPD, radiology, procurement');

$pdo = db();
$org = testOrgId();
$uid = testUserId();
$pid = makePatient();
$vid = makeVisit($pid);

// ---------- IPD ----------
$wardCode = uniq('ZZ-W');
$pdo->prepare(
    "INSERT INTO wards (organization_id, name, code) VALUES (:o, 'ZZTEST Ward', :c)"
)->execute(['o' => $org, 'c' => $wardCode]);
$wardId = (int)$pdo->lastInsertId();
cleanup(function () use ($wardId) {
    db()->exec("DELETE FROM wards WHERE id = $wardId");
});

$pdo->prepare("INSERT INTO beds (ward_id, label) VALUES (:w, 'ZZ-01')")
    ->execute(['w' => $wardId]);
$bedId = (int)$pdo->lastInsertId();
cleanup(function () use ($bedId) {
    db()->exec("DELETE FROM beds WHERE id = $bedId");
});

$adm = new Admission();
check('bed free before admission', $adm->getLiveByBed($bedId) === null);

$pdo->prepare(
    "INSERT INTO admissions (organization_id, patient_id, visit_id, bed_id, reason, status, admitted_by, admitted_at)
     VALUES (:o, :p, :v, :b, 'ZZTEST admit', 'admitted', :u, NOW())"
)->execute(['o' => $org, 'p' => $pid, 'v' => $vid, 'b' => $bedId, 'u' => $uid]);
$admId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM admissions WHERE id = $admId"));
$pdo->exec("UPDATE beds SET status = 'occupied' WHERE id = $bedId");

$live = $adm->getLiveByBed($bedId);
check('live admission found by bed', $live && (int)$live->id === $admId);

$board = $adm->getWardBoard($org);
check('ward board lists wards', is_array($board) && count($board) >= 1);

// Discharge: admission closed, bed to cleaning
$pdo->prepare(
    "UPDATE admissions SET status = 'discharged', discharged_at = NOW(),
     discharge_summary = 'ZZTEST summary' WHERE id = :a"
)->execute(['a' => $admId]);
$pdo->exec("UPDATE beds SET status = 'cleaning' WHERE id = $bedId");
check('no live admission after discharge', $adm->getLiveByBed($bedId) === null);
$bedRow = $pdo->query("SELECT status FROM beds WHERE id = $bedId")->fetch();
check('bed flagged cleaning after discharge', $bedRow->status === 'cleaning');

// ---------- Radiology ----------
$img = new ImagingOrder();
$orderNo = uniq('ZZ-IMG');
$pdo->prepare(
    "INSERT INTO imaging_orders (organization_id, order_no, patient_id, visit_id,
                                 modality, body_part, priority, status, created_by)
     VALUES (:o, :n, :p, :v, 'xray', 'chest', 'routine', 'requested', :u)"
)->execute(['o' => $org, 'n' => $orderNo, 'p' => $pid, 'v' => $vid, 'u' => $uid]);
$imgId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM imaging_orders WHERE id = $imgId"));

check('pending order counted for visit',
    $img->countPendingByVisit($vid) >= 1);
$work = $img->getWorklist($org, 'requested');
check('order appears on requested worklist',
    count(array_filter($work, fn($r) => (int)$r->id === $imgId)) === 1);

$det = $img->getWithDetails($imgId);
check('order details join patient + staff names',
    $det && $det->patient_name === 'ZZTEST Patient' && $det->ordered_by_name !== null);

$pdo->exec("UPDATE imaging_orders SET status = 'verified' WHERE id = $imgId");
check('verified order no longer pending', $img->countPendingByVisit($vid) === 0);

// ---------- Procurement ----------
$po = new PurchaseOrder();
$pdo->prepare(
    "INSERT INTO suppliers (organization_id, name) VALUES (:o, 'ZZTEST Supplier')"
)->execute(['o' => $org]);
$supId = (int)$pdo->lastInsertId();
cleanup(fn() => db()->exec("DELETE FROM suppliers WHERE id = $supId"));

$poNo = uniq('ZZ-PO');
$pdo->prepare(
    "INSERT INTO purchase_orders (organization_id, po_no, supplier_id, status, created_by)
     VALUES (:o, :n, :s, 'submitted', :u)"
)->execute(['o' => $org, 'n' => $poNo, 's' => $supId, 'u' => $uid]);
$poId = (int)$pdo->lastInsertId();
cleanup(function () use ($poId) {
    db()->exec("DELETE FROM purchase_order_items WHERE po_id = $poId");
    db()->exec("DELETE FROM purchase_orders WHERE id = $poId");
});

$medId = (int)$pdo->query("SELECT id FROM medicines ORDER BY id LIMIT 1")->fetchColumn();

$po->addItem([
    'po_id' => $poId, 'medicine_id' => $medId,
    'description' => 'ZZTEST item', 'quantity' => 10, 'unit_cost' => 250.00,
]);
check('PO item added', count($po->getItems($poId)) === 1);

// Partial receive -> partially-received; full -> received
$pdo->exec("UPDATE purchase_order_items SET received_quantity = 5 WHERE po_id = $poId");
$po->refreshStatus($poId);
check('partial receipt sets partially-received',
    $po->find($poId)->status === 'partially-received');

$pdo->exec("UPDATE purchase_order_items SET received_quantity = 10 WHERE po_id = $poId");
$po->refreshStatus($poId);
check('full receipt sets received', $po->find($poId)->status === 'received');

summary();
