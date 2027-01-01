<?php
// scripts/backup.php  -  per-hospital database backup.
//   php scripts/backup.php [output.sql]
// Writes storage/backups/hms-backup-<timestamp>.sql when no path is given.

if (php_sapi_name() !== 'cli') exit('CLI only');

define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', dirname(__DIR__) . DS);
require ROOT_PATH . 'core' . DS . 'Env.php';
Env::load(ROOT_PATH . '.env');

$out = $argv[1] ?? ROOT_PATH . 'storage' . DS . 'backups' . DS
    . 'hms-backup-' . date('Ymd-His') . '.sql';
if (!is_dir(dirname($out))) mkdir(dirname($out), 0750, true);

$dump = Env::get('MYSQLDUMP_PATH', 'mysqldump');
// Common local fallbacks when not on PATH
foreach ([
    'C:\\xampp\\mysql\\bin\\mysqldump.exe',
    '/Applications/XAMPP/xamppfiles/bin/mysqldump',
    '/usr/bin/mysqldump',
] as $candidate) {
    if (is_file($candidate)) { $dump = $candidate; break; }
}

$pass = Env::get('DB_PASSWORD', '');
$cmd = sprintf(
    '%s --host=%s --port=%s --user=%s %s %s --single-transaction --routines > %s 2>&1',
    escapeshellarg($dump),
    escapeshellarg(Env::get('DB_HOST', '127.0.0.1')),
    escapeshellarg(Env::get('DB_PORT', '3306')),
    escapeshellarg(Env::get('DB_USERNAME', 'root')),
    $pass !== '' ? '--password=' . escapeshellarg($pass) : '',
    escapeshellarg(Env::get('DB_NAME', 'hospital_system')),
    escapeshellarg($out)
);

exec($cmd, $lines, $code);
if ($code !== 0 || !is_file($out) || filesize($out) === 0) {
    @unlink($out);
    fwrite(STDERR, "Backup failed:\n" . implode("\n", $lines) . "\n");
    exit(1);
}

echo "Backup written: $out (" . round(filesize($out) / 1024, 1) . " KB)\n";
