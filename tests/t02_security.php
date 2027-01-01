<?php
// t02 - security primitives: CSRF tokens, login throttling, auth failure.

require __DIR__ . '/bootstrap.php';

section('t02: Security primitives');

// --- CSRF ---
$t1 = CSRF::generate();
check('CSRF token generated', is_string($t1) && strlen($t1) >= 32);
check('CSRF validate accepts own token', CSRF::validate($t1) === true);
check('CSRF validate rejects bogus token', CSRF::validate('bogus-' . $t1) === false);
$t2 = CSRF::regenerate();
check('CSRF regenerate produces different token', $t2 !== $t1);
check('CSRF field() renders hidden input',
    strpos(CSRF::field(), 'csrf_token') !== false);
check('CSRF metaTag() renders meta tag',
    strpos(CSRF::metaTag(), '<meta') !== false);

// --- Login throttling ---
// Unique email + IP so the test never interferes with real accounts.
$email = 'zztest-' . substr(bin2hex(random_bytes(4)), 0, 8) . '@throttle.test';
$_SERVER['REMOTE_ADDR'] = '203.0.113.99';

check('no lockout before threshold', Auth::lockoutSeconds($email) === 0);
for ($i = 0; $i < MAX_LOGIN_ATTEMPTS; $i++) {
    Auth::recordLoginAttempt($email, false);
}
check('lockout engages at threshold',
    Auth::lockoutSeconds($email) > 0, 'expected >0');
Auth::clearLoginAttempts($email);
check('lockout clears after clearLoginAttempts',
    Auth::lockoutSeconds($email) === 0);

cleanup(function () use ($email) {
    db()->prepare("DELETE FROM login_attempts WHERE email = :e")->execute(['e' => $email]);
});

// --- Auth failure path ---
check('Auth::attempt rejects bad credentials',
    Auth::attempt($email, 'WrongPassword!1') === false);

// --- Password hashing ---
$hash = password_hash('Test@123', PASSWORD_BCRYPT, ['cost' => 12]);
check('bcrypt verify works', password_verify('Test@123', $hash));
check('bcrypt rejects wrong password', !password_verify('Wrong', $hash));

// --- Audit log writes ---
$before = (int)db()->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
Audit::log('test.action', 'zztest audit entry');
$after = (int)db()->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
check('audit entry persisted', $after === $before + 1, "$before -> $after");
cleanup(function () {
    db()->exec("DELETE FROM activity_logs WHERE action = 'test.action'");
});

summary();
