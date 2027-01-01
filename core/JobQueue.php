<?php
// core/jobs.php
// Durable job queue backed by the `jobs` table. cron.php claims and runs
// due jobs; application code enqueues work via JobQueue::enqueue().

class JobQueue
{
    public static function enqueue($type, $payload = [], $runAt = null, $orgId = null)
    {
        $pdo = Database::getInstance();
        $pdo->prepare(
            "INSERT INTO jobs (organization_id, type, payload, run_at, status)
             VALUES (:o, :t, :p, :r, 'pending')"
        )->execute([
            'o' => $orgId,
            't' => $type,
            'p' => $payload ? json_encode($payload) : null,
            'r' => $runAt ?: date('Y-m-d H:i:s'),
        ]);
        return (int)$pdo->lastInsertId();
    }

    /**
     * Atomically claim the next due job. Returns the row or null.
     */
    public static function claimNext()
    {
        $pdo = Database::getInstance();
        try {
            $pdo->beginTransaction();
            $row = $pdo->query(
                "SELECT * FROM jobs WHERE status = 'pending' AND run_at <= NOW()
                 ORDER BY run_at LIMIT 1 FOR UPDATE"
            )->fetch();
            if (!$row) {
                $pdo->commit();
                return null;
            }
            $pdo->prepare(
                "UPDATE jobs SET status = 'running', locked_at = NOW(), attempts = attempts + 1
                 WHERE id = :id"
            )->execute(['id' => $row->id]);
            $pdo->commit();
            return $row;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function done($id)
    {
        Database::getInstance()->prepare(
            "UPDATE jobs SET status = 'done', locked_at = NULL WHERE id = :id"
        )->execute(['id' => $id]);
    }

    /**
     * Retry with backoff, or fail permanently after 5 attempts.
     */
    public static function fail($job, $error)
    {
        $pdo = Database::getInstance();
        $attempts = (int)$job->attempts + 1;
        if ($attempts >= 5) {
            $pdo->prepare(
                "UPDATE jobs SET status = 'failed', last_error = :e, locked_at = NULL WHERE id = :id"
            )->execute(['e' => substr((string)$error, 0, 500), 'id' => $job->id]);
            return;
        }
        $retryAt = date('Y-m-d H:i:s', time() + 60 * $attempts * $attempts);
        $pdo->prepare(
            "UPDATE jobs SET status = 'pending', run_at = :r, last_error = :e, locked_at = NULL
             WHERE id = :id"
        )->execute(['r' => $retryAt, 'e' => substr((string)$error, 0, 500), 'id' => $job->id]);
    }

    /** Schedule recurring daily jobs so they always exist. */
    public static function scheduleRecurring($orgId)
    {
        $pdo = Database::getInstance();
        $recurring = [
            ['type' => 'appointments.reminders', 'hour' => 6],
            ['type' => 'inventory.digests', 'hour' => 7],
            ['type' => 'webhooks.deliver', 'every_minutes' => 5],
            ['type' => 'mpesa.poll', 'every_minutes' => 2],
            ['type' => 'reports.daily', 'hour' => 18],
        ];
        foreach ($recurring as $r) {
            $exists = $pdo->prepare(
                "SELECT COUNT(*) AS c FROM jobs
                 WHERE organization_id <=> :o AND type = :t AND status = 'pending'"
            );
            $exists->execute(['o' => $orgId, 't' => $r['type']]);
            if ((int)$exists->fetch()->c > 0) continue;

            $runAt = isset($r['every_minutes'])
                ? date('Y-m-d H:i:s')
                : date('Y-m-d ' . str_pad($r['hour'], 2, '0', STR_PAD_LEFT) . ':00:00',
                        strtotime('tomorrow'));
            self::enqueue($r['type'], ['recurring' => true], $runAt, $orgId);
        }
    }
}
