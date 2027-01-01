<?php
// t03 - patient module: registration data, search, clinical notes
// (allergies, conditions, next-of-kin), visit linkage.

require __DIR__ . '/bootstrap.php';

section('t03: Patients');

$patient = new Patient();

$pid = makePatient(['name' => 'ZZTEST Searchable Name']);

check('patient row created', $pid > 0);

$found = $patient->search('ZZTEST Searchable');
check('search() finds patient by name', count($found) >= 1);
check('search() returns the right patient',
    $found && (int)$found[0]->id === $pid);

$byNo = $patient->search('ZZ-PT');
check('search() finds patient by patient_no', count($byNo) >= 1);

$detail = $patient->getWithVisits($pid);
check('getWithVisits returns patient', $detail && (int)$detail->id === $pid);

// Clinical notes round-trip
$aid = $patient->addAllergy([
    'patient_id' => $pid, 'allergen' => 'ZZTEST allergen',
    'reaction' => 'rash', 'severity' => 'moderate', 'noted_by' => testUserId(),
]);
check('allergy added', $aid !== false);
$allergies = $patient->getAllergies($pid);
check('allergy retrievable', count($allergies) === 1 && $allergies[0]->allergen === 'ZZTEST allergen');
$patient->deleteAllergy($allergies[0]->id, $pid);
check('allergy deleted', count($patient->getAllergies($pid)) === 0);

$cid = $patient->addCondition([
    'patient_id' => $pid, 'condition_name' => 'ZZTEST condition',
    'status' => 'active', 'diagnosed_at' => '2025-01-01', 'notes' => 'test',
]);
check('condition added', $cid !== false);
$conds = $patient->getConditions($pid);
check('condition retrievable', count($conds) === 1);
$patient->deleteCondition($conds[0]->id, $pid);
check('condition deleted', count($patient->getConditions($pid)) === 0);

$nid = $patient->addNextOfKin([
    'patient_id' => $pid, 'name' => 'ZZTEST Kin',
    'relationship' => 'spouse', 'phone' => '0700000001', 'is_primary' => 1,
]);
check('next-of-kin added', $nid !== false);
check('next-of-kin retrievable', count($patient->getNextOfKin($pid)) === 1);

// Visit linkage
$vid = makeVisit($pid);
check('Visit::create returns real insert id', is_int($vid) && $vid > 1, "got $vid");
$byPatient = (new Visit())->getByPatient($pid);
check('visit linked to patient',
    $byPatient && (int)$byPatient[0]->patient_id === $pid);

summary();
