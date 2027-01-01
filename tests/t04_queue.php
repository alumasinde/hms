<?php
// t04 - queue engine: queue numbers, stage advancement,
// next-stage routing rules.

require __DIR__ . '/bootstrap.php';

section('t04: Queue engine');

$pdo = db();
$queue = new QueueEntry();
$org = testOrgId();
$dept = testDeptId();

// --- Queue numbering increments per dept/day ---
$date = date('Y-m-d');
$n1 = $queue->nextQueueNo($org, $dept, $date);
$n2 = $queue->nextQueueNo($org, $dept, $date);
check('nextQueueNo returns positive int', $n1 >= 1);
check('nextQueueNo is monotonic', $n2 === $n1, "both read MAX+1 without insert: $n1 vs $n2");

// --- Stage advancement ---
$pid = makePatient();
$vid = makeVisit($pid);
$created = [];

$e1 = $queue->advance($vid, 'registration', $org, $dept);
$created[] = $e1;
check('advance creates registration entry', is_int($e1) && $e1 > 0);

$entry = $queue->find($e1);
check('entry is waiting at registration',
    $entry->stage === 'registration' && $entry->status === 'waiting');

$e2 = $queue->advance($vid, 'triage', $org);
$created[] = $e2;
check('advance to triage creates new entry', is_int($e2) && $e2 !== $e1);

$old = $queue->find($e1);
check('previous entry marked done',
    $old->status === 'done' && $old->completed_at !== null);

$new = $queue->find($e2);
check('new entry waiting at triage',
    $new->stage === 'triage' && $new->status === 'waiting');

// --- Same-stage advance is idempotent ---
$e3 = $queue->advance($vid, 'triage', $org);
check('same-stage advance returns existing entry', $e3 === $e2);

// --- Routing rules ---
check('registration routes to triage', $queue->nextStageFor((object)['stage' => 'registration', 'visit_id' => null]) === 'triage');
check('triage routes to consultation', $queue->nextStageFor((object)['stage' => 'triage', 'visit_id' => null]) === 'consultation');
check('consultation without pending work routes to billing',
    $queue->nextStageFor((object)['stage' => 'consultation', 'visit_id' => $vid]) === 'billing');
check('pharmacy routes to billing', $queue->nextStageFor((object)['stage' => 'pharmacy', 'visit_id' => null]) === 'billing');
check('billing routes to checkout', $queue->nextStageFor((object)['stage' => 'billing', 'visit_id' => null]) === 'checkout');
check('checkout ends journey', $queue->nextStageFor((object)['stage' => 'checkout', 'visit_id' => null]) === null);
check('departmentForStage resolves', $queue->departmentForStage('pharmacy') !== null);

// --- Board views ---
$counts = $queue->getStageCounts($org, $date);
check('getStageCounts returns array', is_array($counts));

$active = $queue->getActiveByVisit($vid);
check('getActiveByVisit finds triage entry', $active && (int)$active->id === $e2);

cleanup(function () use ($created) {
    foreach ($created as $id) {
        db()->exec("DELETE FROM queue_entries WHERE id = " . (int)$id);
    }
});

summary();
