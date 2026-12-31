
<?php
// ========== User roles ==========
define('ROLE_ADMIN', 'Admin');
define('ROLE_DOCTOR', 'Doctor');
define('ROLE_PHARMACIST', 'Pharmacist');
define('ROLE_SECRETARY', 'Secretary');
define('ROLE_NURSE', 'Nurse');
define('ROLE_PURCHASING', 'Purchasing');
define('ROLE_CASHIER', 'Cashier');
define('ROLE_LAB_TECHNICIAN', 'Lab Technician');

// Roles array
define('ROLES', [
    ROLE_ADMIN,
    ROLE_DOCTOR,
    ROLE_PHARMACIST,
    ROLE_SECRETARY,
    ROLE_NURSE,
    ROLE_PURCHASING,
    ROLE_CASHIER,
    ROLE_LAB_TECHNICIAN
]);

// ========== Prescription statuses ==========
define('STATUS_PENDING', 'pending');
define('STATUS_DISPENSED', 'dispensed');
define('STATUS_CANCELLED', 'cancelled');
define('STATUS_PARTIAL', 'partial');

// ========== Stock statuses ==========
define('STOCK_STATUS_NORMAL', 'normal');
define('STOCK_STATUS_LOW', 'low');
define('STOCK_STATUS_CRITICAL', 'critical');
define('STOCK_STATUS_EXPIRED', 'expired');
define('STOCK_STATUS_NEAR_EXPIRY', 'near_expiry');

// ========== Inventory movement types ==========
define('TRANSACTION_ADD', 'add');
define('TRANSACTION_REMOVE', 'remove');
define('TRANSACTION_ADJUST', 'adjust');

// ========== Notification types ==========
define('NOTIFICATION_LOW_STOCK', 'low_stock');
define('NOTIFICATION_CRITICAL_STOCK', 'critical_stock');
define('NOTIFICATION_EXPIRY', 'expiry');
define('NOTIFICATION_NEAR_EXPIRY', 'near_expiry');

// ========== Security settings ==========
define('BCRYPT_COST', 12);
define('SESSION_LIFETIME', Env::int('SESSION_LIFETIME', 7200)); // seconds
define('MAX_LOGIN_ATTEMPTS', Env::int('MAX_LOGIN_ATTEMPTS', 5));
define('LOGIN_TIMEOUT', Env::int('LOGIN_TIMEOUT', 900)); // 15 minutes

// ========== System settings ==========
define('PAGINATION_LIMIT', 20);
define('MIN_STOCK_ALERT_DAYS', 30); // alert 30 days before expiry
define('CRITICAL_STOCK_LEVEL', 5); // critical stock level
