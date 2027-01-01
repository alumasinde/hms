<?php
// cron.php — background job runner.
//
//   php cron.php           process due jobs once and exit
//   php cron.php --loop    keep running (checks every 30s)
//
// Schedule it with Windows Task Scheduler or crontab:
//   * * * * * php C:\xampp\htdocs\hms\cron.php
//   or:     php cron.php --loop   (as a service / pm2-style runner)

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', __DIR__ . DS);

require_once ROOT_PATH . 'core' . DS . 'Env.php';
Env::load(ROOT_PATH . '.env');
require_once ROOT_PATH . 'config' . DS . 'constants.php';
require_once ROOT_PATH . 'config' . DS . 'database.php';
require_once ROOT_PATH . 'config' . DS . 'app.php';
require_once ROOT_PATH . 'core' . DS . 'helpers.php';

date_default_timezone_set(Env::get('APP_TIMEZONE', 'Africa/Nairobi'));

spl_autoload_register(function ($class) {
    foreach (['core', 'models'] as $dir) {
        $file = ROOT_PATH . $dir . DS . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// -------------------- job handlers --------------------

/**
 * Appointment reminders: notify reception staff of appointments in the
 * next `appointment_reminder_hours` hours that haven't been reminded.
 */
function job_appointment_reminders()
{
    $pdo = Database::getInstance();
    $hours = (int)setting('appointment_reminder_hours', '24') ?: 24;

    $rows = $pdo->prepare(
        "SELECT a.*, p.name AS patient_name, p.phone AS patient_phone FROM appointments a
         JOIN patients p ON a.patient_id = p.id
         WHERE a.status = 'scheduled' AND a.reminder_sent = 0
           AND a.scheduled_at BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL :h HOUR)"
    );
    $rows->execute(['h' => $hours]);

    $sent = 0;
    $sms = setting('sms_reminders', '0') === '1';
    $facility = setting('facility_name', 'the hospital');
    $mark = $pdo->prepare("UPDATE appointments SET reminder_sent = 1 WHERE id = :id");
    foreach ($rows->fetchAll() as $a) {
        $when = date('d M Y H:i', strtotime($a->scheduled_at));
        Notify::send($a->organization_id, 'Appointment reminder',
            $a->patient_name . ' · ' . date('d M H:i', strtotime($a->scheduled_at)),
            ['perm' => 'manage_appointments', 'type' => 'info', 'link' => 'appointment/list']);
        if ($sms && !empty($a->patient_phone)) {
            Sms::send($a->patient_phone,
                "Dear {$a->patient_name}, reminder: appointment at {$facility} on {$when}.",
                $a->organization_id, 'Appointment reminder');
        }
        $mark->execute(['id' => $a->id]);
        $sent++;
    }
    return $sent;
}

/** Settle/cancel pending M-Pesa STK pushes (callback-unreachable sites). */
function job_mpesa_poll()
{
    if (!Mpesa::isConfigured()) {
        return 'not configured';
    }
    $r = Mpesa::pollPending(90);
    return "settled={$r['settled']} failed={$r['failed']} pending={$r['pending']}";
}

/**
 * Inventory digests: one notification each for low stock and near-expiry.
 */
function job_inventory_digests()
{
    $meds = new Medicine();
    $low = $meds->getLowStock();
    $critical = $meds->getCriticalStock();
    $expiring = $meds->getNearExpiry(30);

    $orgs = Database::getInstance()
        ->query("SELECT id FROM organizations")->fetchAll(PDO::FETCH_COLUMN);

    $n = 0;
    foreach ($orgs as $orgId) {
        if (count($low) + count($critical) > 0) {
            Notify::send($orgId, 'Stock alert',
                count($critical) . ' critical, ' . count($low) . ' low-stock medicine(s)',
                ['perm' => 'manage_inventory', 'type' => 'warning', 'link' => 'medicine/alerts']);
            $n++;
        }
        if (count($expiring) > 0) {
            Notify::send($orgId, 'Expiring stock',
                count($expiring) . ' batch(es) expire within 30 days',
                ['perm' => 'manage_inventory', 'type' => 'warning', 'link' => 'report/expiry']);
            $n++;
        }
    }
    return $n;
}

/** Flush pending webhook deliveries. */
function job_webhooks()
{
    return Webhook::deliverPending(50);
}

/** Daily operational digest for admins. */
function job_reports_daily()
{
    $pdo = Database::getInstance();
    $orgs = $pdo->query("SELECT id FROM organizations")->fetchAll(PDO::FETCH_COLUMN);
    $n = 0;
    foreach ($orgs as $orgId) {
        $stmt = $pdo->prepare(
            "SELECT (SELECT COUNT(*) FROM visits WHERE DATE(visit_date) = CURDATE()) AS visits,
                    (SELECT COALESCE(SUM(amount),0) FROM payments
                     WHERE organization_id = :o1 AND DATE(paid_at) = CURDATE()) AS collected,
                    (SELECT COUNT(*) FROM invoices
                     WHERE organization_id = :o2 AND status IN ('open','partially-paid')) AS open_invoices"
        );
        $stmt->execute(['o1' => $orgId, 'o2' => $orgId]);
        $s = $stmt->fetch();
        Notify::send($orgId, 'Daily digest',
            "Visits today: {$s->visits} · Collected: " . number_format((float)$s->collected, 0)
            . " · Open invoices: {$s->open_invoices}",
            ['perm' => 'view_reports', 'type' => 'info', 'link' => 'report/finance']);
        $n++;
    }
    return $n;
}

/** Database backup via mysqldump into storage/backups/. */
function job_backup($payload)
{
    $dir = ROOT_PATH . 'storage' . DS . 'backups';
    if (!is_dir($dir)) mkdir($dir, 0750, true);

    $file = $dir . DS . 'hms-backup-' . date('Ymd-His') . '.sql';
    $cmd = sprintf(
        '%s --host=%s --user=%s %s %s > %s',
        escapeshellarg(Env::get('MYSQLDUMP_PATH', 'mysqldump')),
        escapeshellarg(Env::get('DB_HOST', '127.0.0.1')),
        escapeshellarg(Env::get('DB_USERNAME', 'root')),
        Env::get('DB_PASSWORD', '') !== '' ? '--password=' . escapeshellarg(Env::get('DB_PASSWORD')) : '',
        escapeshellarg(Env::get('DB_NAME', 'hospital_system')),
        escapeshellarg($file)
    );
    exec($cmd . ' 2>&1', $out, $code);
    if ($code !== 0 || !is_file($file) || filesize($file) === 0) {
        throw new Exception('mysqldump failed: ' . implode("\n", $out));
    }
    return $file;
}

$HANDLERS = [
    'appointments.reminders' => 'job_appointment_reminders',
    'inventory.digests' => 'job_inventory_digests',
    'webhooks.deliver' => 'job_webhooks',
    'reports.daily' => 'job_reports_daily',
    'system.backup' => 'job_backup',
    'mpesa.poll' => 'job_mpesa_poll',
];

// -------------------- runner --------------------

function runOnce($handlers)
{
    // Keep the recurring schedule alive
    $orgs = Database::getInstance()->query("SELECT id FROM organizations")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($orgs as $orgId) {
        JobQueue::scheduleRecurring((int)$orgId);
    }

    $ran = 0;
    while ($job = JobQueue::claimNext()) {
        $ran++;
        $payload = $job->payload ? json_decode($job->payload, true) : [];
        $handler = $handlers[$job->type] ?? null;
        try {
            if (!$handler) {
                throw new Exception("No handler for job type {$job->type}");
            }
            $result = $handler($payload);
            JobQueue::done($job->id);
            echo "[done] {$job->type} #{$job->id}" . (is_scalar($result) ? " ($result)" : '') . "\n";
        } catch (Throwable $e) {
            JobQueue::fail($job, $e->getMessage());
            echo "[fail] {$job->type} #{$job->id}: {$e->getMessage()}\n";
        }

        // Reschedule recurring jobs for their next slot
        if (!empty($payload['recurring'])) {
            $next = match ($job->type) {
                'webhooks.deliver' => date('Y-m-d H:i:s', time() + 300),
                'mpesa.poll' => date('Y-m-d H:i:s', time() + 120),
                default => date('Y-m-d H:i:s', strtotime('tomorrow ' . '06:00')),
            };
            JobQueue::enqueue($job->type, ['recurring' => true], $next, $job->organization_id);
        }
    }
    return $ran;
}

$loop = in_array('--loop', $argv, true);
do {
    $n = runOnce($HANDLERS);
    if ($n === 0 && !$loop) {
        echo "No due jobs.\n";
    }
    if ($loop) {
        sleep(30);
    }
} while ($loop);
