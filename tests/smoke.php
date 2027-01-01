<?php
// tests/smoke.php - end-to-end smoke tests against a running dev server.
//
//   php tests/smoke.php [base-url]     (default: http://127.0.0.1:8899)
//
// Requires .env (seeded admin creds + DB access to mint an API token).
// Exit code 0 = all checks passed, 1 = failures.

if (PHP_SAPI !== 'cli') exit('CLI only');

define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', dirname(__DIR__) . DS);

$base = rtrim($argv[1] ?? 'http://127.0.0.1:8899', '/');

require ROOT_PATH . 'core' . DS . 'Env.php';
Env::load(ROOT_PATH . '.env');
require ROOT_PATH . 'config' . DS . 'database.php';

$email = Env::get('SEED_ADMIN_EMAIL', 'admin@hospital.co.ke');
$pass  = Env::get('SEED_ADMIN_PASSWORD', 'Admin@123');

$passed = 0;
$failed = 0;

function check($name, $cond, $detail = '')
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  PASS  $name\n";
    } else {
        $failed++;
        echo "  FAIL  $name" . ($detail !== '' ? "  ($detail)" : '') . "\n";
    }
}

$jar = tempnam(sys_get_temp_dir(), 'hms-cookies-');

function req($method, $url, $post = null, $headers = [])
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_NOBODY => $method === 'HEAD',
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 15,
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    } elseif ($method !== 'GET' && $method !== 'HEAD') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        return ['code' => 0, 'body' => '', 'headers' => ''];
    }
    $hsize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [
        'code' => $code,
        'headers' => substr($raw, 0, $hsize),
        'body' => substr($raw, $hsize),
    ];
}

echo "Smoke tests against $base\n\n";

// --- 1. Unauthenticated access is bounced to login ---
$r = req('GET', "$base/");
check('unauthenticated / redirects to login',
    in_array($r['code'], [302, 303]) && stripos($r['headers'], 'auth/login') !== false,
    "code {$r['code']}");

$r = req('GET', "$base/patient/list");
check('unauthenticated /patient/list redirects',
    in_array($r['code'], [302, 303]), "code {$r['code']}");

// --- 2. Deny-by-default: unmapped method gets 403/302, never 200 ---
$r = req('GET', "$base/prescription/views/1");
check('deny-by-default route is not publicly reachable',
    $r['code'] !== 200, "code {$r['code']}");

// --- 3. Login page + CSRF token ---
$r = req('GET', "$base/auth/login");
check('login page renders', $r['code'] === 200, "code {$r['code']}");
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $r['body'], $m)
    || preg_match('/value="([^"]+)"[^>]*name="csrf_token"/', $r['body'], $m);
$csrf = $m[1] ?? null;
check('CSRF token present on login form', $csrf !== null);

// --- 4. Login with seeded admin ---
$r = req('POST', "$base/auth/login",
    http_build_query(['csrf_token' => $csrf, 'email' => $email, 'password' => $pass]));
check('admin login accepted', in_array($r['code'], [302, 303]), "code {$r['code']}");

// --- 5. Authenticated pages render ---
$r = req('GET', "$base/dashboard");
check('dashboard renders when authenticated', $r['code'] === 200, "code {$r['code']}");

$r = req('GET', "$base/queue/board");
check('queue board renders', $r['code'] === 200, "code {$r['code']}");

// --- 6. GET queue mutations are rejected (POST-only) ---
$r = req('GET', "$base/queue/callNext/consultation");
check('GET queue mutation rejected', $r['code'] !== 200, "code {$r['code']}");

// --- 7. API requires Bearer token ---
$r = req('GET', "$base/api/v1/me");
check('/api/v1/me rejects missing token', $r['code'] === 401, "code {$r['code']}");
$body = json_decode($r['body'], true);
check('/api/v1/me returns JSON error envelope',
    isset($body['error']['code']) || isset($body['error']),
    $r['body'] !== '' ? substr($r['body'], 0, 80) : 'empty body');

// --- 8. Mint a real API token in the DB, call the API ---
$pdo = Database::getInstance();
$user = $pdo->query("SELECT id, organization_id FROM users ORDER BY id LIMIT 1")->fetch();
check('seeded admin user exists', $user !== false);

$token = 'hms_ci_' . bin2hex(random_bytes(16));
$pdo->prepare(
    "INSERT INTO api_tokens (user_id, organization_id, name, token_prefix, token_hash, scopes, rate_limit)
     VALUES (:u, :o, 'ci-smoke', :p, :h, NULL, 600)"
)->execute([
    'u' => $user->id,
    'o' => $user->organization_id,
    'p' => substr($token, 0, 12),
    'h' => hash('sha256', $token),
]);

$r = req('GET', "$base/api/v1/me", null, ["Authorization: Bearer $token"]);
check('/api/v1/me accepts Bearer token', $r['code'] === 200, "code {$r['code']}");
$body = json_decode($r['body'], true);
check('/api/v1/me returns user data', isset($body['data']['id']) || isset($body['data']['user']['id']));

$r = req('GET', "$base/api/v1/patients", null, ["Authorization: Bearer $token"]);
check('/api/v1/patients returns data', $r['code'] === 200, "code {$r['code']}");

$r = req('GET', "$base/api/v1/nonexistent", null, ["Authorization: Bearer $token"]);
check('unknown API resource returns 404', $r['code'] === 404, "code {$r['code']}");

// --- Cleanup ---
$pdo->prepare("DELETE FROM api_tokens WHERE token_hash = :h")
    ->execute(['h' => hash('sha256', $token)]);
@unlink($jar);

echo "\n$passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
