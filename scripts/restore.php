<?php
// scripts/restore.php  -  restore this hospital's database from a dump.
//   php scripts/restore.php path/to/backup.sql
// WARNING: replaces all current data. Re-runs migrations afterwards.

if (php_sapi_name() !== 'cli') exit('CLI only');

$file = $argv[1] ?? null;
if (!$file || !is_file($file)) {
    fwrite(STDERR, "Usage: php scripts/restore.php <backup.sql>\n");
    exit(1);
}

define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', dirname(__DIR__) . DS);
require ROOT_PATH . 'core' . DS . 'Env.php';
Env::load(ROOT_PATH . '.env');

$db = Env::get('DB_NAME', 'hospital_system');
fwrite(STDERR, "About to OVERWRITE database `$db` from $file. Type YES to continue: ");
$confirm = trim(fgets(STDIN));
if ($confirm !== 'YES') {
    echo "Aborted.\n";
    exit(1);
}

$mysql = Env::get('MYSQL_PATH', 'mysql');
foreach ([
    'C:\\xampp\\mysql\\bin\\mysql.exe',
    '/Applications/XAMPP/xamppfiles/bin/mysql',
    '/usr/bin/mysql',
] as $candidate) {
    if (is_file($candidate)) { $mysql = $candidate; break; }
}

$pass = Env::get('DB_PASSWORD', '');
$cmd = sprintf(
    '%s --host=%s --port=%s --user=%s %s %s < %s 2>&1',
    escapeshellarg($mysql),
    escapeshellarg(Env::get('DB_HOST', '127.0.0.1')),
    escapeshellarg(Env::get('DB_PORT', '3306')),
    escapeshellarg(Env::get('DB_USERNAME', 'root')),
    $pass !== '' ? '--password=' . escapeshellarg($pass) : '',
    escapeshellarg($db),
    escapeshellarg($file)
);

exec($cmd, $lines, $code);
if ($code !== 0) {
    fwrite(STDERR, "Restore failed:\n" . implode("\n", $lines) . "\n");
    exit(1);
}

// Bring schema up to date in case the dump predates migrations
echo shell_exec('php ' . escapeshellarg(ROOT_PATH . 'database' . DS . 'migrate.php') . ' up 2>&1');
echo "Restore complete.\n";
