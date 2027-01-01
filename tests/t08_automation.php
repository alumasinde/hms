<?php
// t08 - automation: job queue, notifications, webhook dispatch.

require __DIR__ . '/bootstrap.php';

section('t08: Automation');

$pdo = db();
$org = testOrgId();
$uid = testUserId();
$type = uniq('test.job');

// ---------- Job queue ----------
$jobId = JobQueue::enqueue($type, ['k' => 'v'], null, $org);
check('job enqueued', $jobId > 0);
cleanup(fn() => db()->exec("DELETE FROM jobs WHERE id = $jobId"));

$row = $pdo->query("SELECT * FROM jobs WHERE id = $jobId")->fetch();
check('job starts pending', $row->status === 'pending');
check('job payload is valid JSON',
    json_decode($row->payload, true) === ['k' => 'v']);

// Not-yet-due jobs must not be claimed
$futureId = JobQueue::enqueue($type . '.future', [], date('Y-m-d H:i:s', time() + 3600), $org);
cleanup(fn() => db()->exec("DELETE FROM jobs WHERE id = $futureId"));
$claimed = JobQueue::claimNext();
check('claimNext returns a due job', $claimed !== null);
if ($claimed) {
    check('claimed job is due', strtotime($claimed->run_at) <= time() + 1);
    check('claimed job marked running',
        $pdo->query("SELECT status FROM jobs WHERE id = " . (int)$claimed->id)->fetchColumn() === 'running');
    if ((int)$claimed->id === $jobId) {
        check('payload decodes on claim', json_decode($claimed->payload, true) === ['k' => 'v']);
        JobQueue::done($claimed->id);
        check('done() completes job',
            $pdo->query("SELECT status FROM jobs WHERE id = $jobId")->fetchColumn() === 'done');
    } else {
        // Pre-existing due job claimed first: restore it untouched.
        db()->exec("UPDATE jobs SET status = 'pending', locked_at = NULL, attempts = attempts - 1 WHERE id = " . (int)$claimed->id);
    }
}

$futureRow = $pdo->query("SELECT status FROM jobs WHERE id = $futureId")->fetch();
check('future job stays pending', $futureRow->status === 'pending');

// ---------- Notifications ----------
$title = uniq('ZZTEST notice');
Notify::send($org, $title, 'body text', [
    'user_id' => $uid, 'type' => 'info', 'link' => 'queue/board',
]);
cleanup(function () use ($title) {
    db()->prepare("DELETE FROM notifications WHERE title = :t")->execute(['t' => $title]);
});

$unread = Notify::unreadForUser($uid, $org);
$mine = array_filter($unread, fn($n) => $n->title === $title);
check('unread notification delivered to user', count($mine) === 1);

if ($mine) {
    $n = array_values($mine)[0];
    Notify::markRead($n->id, $uid);
    $reread = Notify::unreadForUser($uid, $org);
    check('markRead clears it from unread',
        count(array_filter($reread, fn($x) => (int)$x->id === (int)$n->id)) === 0);
}

// Perm-keyed notification respects permission target
Notify::send($org, uniq('ZZTEST perm'), 'perm-targeted', [
    'perm' => 'manage_lab', 'type' => 'warning',
]);
check('perm-targeted notification persisted',
    (int)$pdo->query("SELECT COUNT(*) FROM notifications WHERE perm_key = 'manage_lab' AND title LIKE 'ZZTEST perm%'")->fetchColumn() >= 1);
cleanup(function () {
    db()->exec("DELETE FROM notifications WHERE title LIKE 'ZZTEST perm%'");
});

// ---------- Webhooks ----------
$pdo->prepare(
    "INSERT INTO webhook_endpoints (organization_id, url, secret, events, is_active)
     VALUES (:o, 'https://example.invalid/hook', 's3cr3t', '[\"*\"]', 1)"
)->execute(['o' => $org]);
$epId = (int)$pdo->lastInsertId();
cleanup(function () use ($epId) {
    db()->exec("DELETE FROM webhook_deliveries WHERE endpoint_id = $epId");
    db()->exec("DELETE FROM webhook_endpoints WHERE id = $epId");
});

$queued = Webhook::dispatch($org, 'test.event', ['hello' => 'world']);
check('dispatch queues a delivery for wildcard endpoint', $queued === 1, "queued=$queued");

$del = $pdo->query(
    "SELECT * FROM webhook_deliveries WHERE endpoint_id = $epId ORDER BY id DESC LIMIT 1"
)->fetch();
check('delivery row pending', $del && $del->status === 'pending');
$payload = json_decode($del->payload ?? '', true);
check('delivery payload carries event + data',
    $payload['event'] === 'test.event' && $payload['data']['hello'] === 'world');

// Non-matching event is not queued
$queued2 = Webhook::dispatch($org, 'test.other', []);
check('event filter still delivers to wildcard', $queued2 === 1);

// Scoped endpoint does not receive unmatched events
$pdo->prepare(
    "INSERT INTO webhook_endpoints (organization_id, url, events, is_active)
     VALUES (:o, 'https://example.invalid/scoped', '[\"lab.verified\"]', 1)"
)->execute(['o' => $org]);
$ep2 = (int)$pdo->lastInsertId();
cleanup(function () use ($ep2) {
    db()->exec("DELETE FROM webhook_deliveries WHERE endpoint_id = $ep2");
    db()->exec("DELETE FROM webhook_endpoints WHERE id = $ep2");
});
Webhook::dispatch($org, 'unrelated.event', []);
check('scoped endpoint skips unmatched event',
    (int)$pdo->query("SELECT COUNT(*) FROM webhook_deliveries WHERE endpoint_id = $ep2")->fetchColumn() === 0);
Webhook::dispatch($org, 'lab.verified', []);
check('scoped endpoint receives matching event',
    (int)$pdo->query("SELECT COUNT(*) FROM webhook_deliveries WHERE endpoint_id = $ep2")->fetchColumn() === 1);

summary();
