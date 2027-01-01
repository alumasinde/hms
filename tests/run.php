<?php
// tests/run.php - runs every tests/t*.php file in its own process.
//   php tests/run.php
// Exit 0 when all suites pass.

if (PHP_SAPI !== 'cli') exit('CLI only');

$files = glob(__DIR__ . DIRECTORY_SEPARATOR . 't*.php');
sort($files);

if (!$files) {
    echo "No test files found\n";
    exit(1);
}

$failed = [];
foreach ($files as $file) {
    echo "=== " . basename($file) . " ===\n";
    passthru(PHP_BINARY . ' ' . escapeshellarg($file), $code);
    if ($code !== 0) {
        $failed[] = basename($file);
    }
    echo "\n";
}

echo str_repeat('=', 40) . "\n";
if ($failed) {
    echo "FAILED suites: " . implode(', ', $failed) . "\n";
    exit(1);
}
echo "All " . count($files) . " test suites passed\n";
exit(0);
