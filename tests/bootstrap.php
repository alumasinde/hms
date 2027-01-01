<?php
// tests/bootstrap.php - shared harness for DB-backed module tests.
// Loads the real application stack (env, constants, DB, autoloader).
// Each test file runs in its own process via tests/run.php.

if (PHP_SAPI !== 'cli') exit('CLI only');

// Buffer output so session_start() inside core classes never hits
// "headers already sent" in CLI test runs.
ob_start();

define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', dirname(__DIR__) . DS);

require ROOT_PATH . 'core' . DS . 'Env.php';
Env::load(ROOT_PATH . '.env');
require ROOT_PATH . 'config' . DS . 'constants.php';
require ROOT_PATH . 'config' . DS . 'database.php';

spl_autoload_register(function ($class) {
    foreach (['core', 'models', 'controllers', 'controllers' . DS . 'api'] as $dir) {
        $file = ROOT_PATH . $dir . DS . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});
require_once ROOT_PATH . 'core' . DS . 'helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// ---------- assertions ----------
$GLOBALS['t_pass'] = 0;
$GLOBALS['t_fail'] = 0;

function check($name, $cond, $detail = '')
{
    if ($cond) {
        $GLOBALS['t_pass']++;
        echo "  PASS  $name\n";
    } else {
        $GLOBALS['t_fail']++;
        echo "  FAIL  $name" . ($detail !== '' ? "  ($detail)" : '') . "\n";
    }
}

function section($name)
{
    echo "\n$name\n";
}

function summary()
{
    echo "\n{$GLOBALS['t_pass']} passed, {$GLOBALS['t_fail']} failed\n";
    exit($GLOBALS['t_fail'] === 0 ? 0 : 1);
}

// ---------- fixture cleanup (runs even on fatal) ----------
$GLOBALS['cleanup'] = [];

function cleanup(callable $fn)
{
    $GLOBALS['cleanup'][] = $fn;
}

register_shutdown_function(function () {
    foreach (array_reverse($GLOBALS['cleanup']) as $fn) {
        try {
            $fn();
        } catch (Throwable $e) {
            // best-effort cleanup
        }
    }
});

// ---------- shared helpers ----------
function db()
{
    return Database::getInstance();
}

function testOrgId()
{
    return (int)db()->query("SELECT id FROM organizations ORDER BY id LIMIT 1")->fetchColumn();
}

function testDeptId()
{
    return (int)db()->query("SELECT id FROM departments ORDER BY id LIMIT 1")->fetchColumn();
}

function testUserId()
{
    return (int)db()->query("SELECT id FROM users ORDER BY id LIMIT 1")->fetchColumn();
}

function uniq($prefix)
{
    return $prefix . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
}

function makePatient(array $over = [])
{
    $data = array_merge([
        'patient_no' => uniq('ZZ-PT'),
        'name' => 'ZZTEST Patient',
        'birth_date' => '1990-01-01',
        'gender' => 'male',
        'phone' => '0700000000',
        'created_by' => testUserId(),
    ], $over);

    db()->prepare(
        "INSERT INTO patients (patient_no, name, birth_date, gender, phone, created_by)
         VALUES (:patient_no, :name, :birth_date, :gender, :phone, :created_by)"
    )->execute($data);

    $id = (int)db()->lastInsertId();
    cleanup(function () use ($id) {
        db()->exec("DELETE FROM patients WHERE id = $id");
    });
    return $id;
}

function makeVisit($patientId, array $over = [])
{
    $id = (new Visit())->create(array_merge([
        'patient_id' => $patientId,
        'doctor_id' => testUserId(),
        'department_id' => testDeptId(),
        'visit_type' => 'opd',
        'complaint' => 'ZZTEST visit',
    ], $over));
    cleanup(function () use ($id) {
        db()->exec("DELETE FROM visits WHERE id = $id");
    });
    return $id;
}
