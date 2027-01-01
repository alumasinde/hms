<?php
// t01 - schema integrity: migrations recorded, new tables present,
// dead tables gone, added columns exist.

require __DIR__ . '/bootstrap.php';

section('t01: Schema integrity');

$pdo = db();

$migrationFiles = glob(ROOT_PATH . 'database' . DS . 'migrations' . DS . '*.up.sql');
$recorded = $pdo->query("SELECT COUNT(*) FROM migrations")->fetchColumn();
check('all migration files recorded as applied',
    (int)$recorded === count($migrationFiles),
    "$recorded recorded vs " . count($migrationFiles) . " files");

$tables = array_map('strtolower',
    $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN));

foreach ([
    'patients', 'visits', 'queue_entries', 'invoices', 'invoice_items',
    'payments', 'payment_allocations', 'medicines', 'inventory_transactions',
    'lab_requests', 'insurance_claims', 'appointments',
    'login_attempts', 'api_tokens', 'api_rate_limits',
    'wards', 'beds', 'admissions', 'imaging_orders',
    'suppliers', 'purchase_orders', 'purchase_order_items',
    'jobs', 'notifications', 'webhook_endpoints', 'webhook_deliveries',
    'activity_logs', 'service_catalogue', 'permissions', 'roles',
] as $t) {
    check("table exists: $t", in_array($t, $tables, true));
}

foreach (['achievements', 'evaluations', 'diagnoses', 'editors',
          'actions', 'productions', 'pharmacy_dispenses'] as $t) {
    check("dead table dropped: $t", !in_array($t, $tables, true));
}

$medCols = array_column($pdo->query("SHOW COLUMNS FROM medicines")->fetchAll(), 'Field');
check('medicines has price column', in_array('price', $medCols, true));

$itCols = array_column($pdo->query("SHOW COLUMNS FROM inventory_transactions")->fetchAll(), 'Field');
check('inventory_transactions has batch_expiry', in_array('batch_expiry', $itCols, true));

$fk = $pdo->query(
    "SELECT DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'visits' AND REFERENCED_TABLE_NAME = 'users'"
)->fetchColumn();
check('visits->users FK is RESTRICT not CASCADE',
    strtoupper((string)$fk) === 'RESTRICT', "rule: $fk");

$idx = $pdo->query("SHOW INDEX FROM login_attempts")->fetchAll();
check('login_attempts is indexed', count($idx) > 1);

$seededOrg = (int)$pdo->query("SELECT COUNT(*) FROM organizations")->fetchColumn() > 0;
check('organization seeded', $seededOrg);
check('admin user seeded',
    (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() > 0);
check('permissions seeded',
    (int)$pdo->query("SELECT COUNT(*) FROM permissions")->fetchColumn() > 20);
check('service catalogue seeded',
    (int)$pdo->query("SELECT COUNT(*) FROM service_catalogue")->fetchColumn() > 0);

summary();
