<?php
// core/ApiAuth.php
// Stateless Bearer-token authentication for /api/v1/* endpoints.
// Tokens act with the permissions of the issuing user, optionally
// narrowed by an explicit scope list (permission keys).

class ApiAuth
{
    private static $token = null;
    private static $user = null;
    private static $scopes = null;   // null = full user permissions
    private static $perms = null;    // resolved permission keys

    /**
     * Authenticate the current request. Returns true on success.
     * On failure sends a JSON error response and returns false.
     */
    public static function authenticate()
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

        if (function_exists('apache_request_headers') && $header === '') {
            $headers = array_change_key_case(apache_request_headers(), CASE_LOWER);
            $header = $headers['authorization'] ?? '';
        }

        if (!preg_match('/Bearer\s+(\S+)/i', $header, $m)) {
            self::reject(401, 'unauthorized', 'Missing Bearer token');
            return false;
        }

        $hash = hash('sha256', $m[1]);
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            "SELECT t.*, u.name AS user_name, u.email AS user_email, u.is_active AS user_active
             FROM api_tokens t JOIN users u ON t.user_id = u.id
             WHERE t.token_hash = :h AND t.revoked_at IS NULL"
        );
        $stmt->execute(['h' => $hash]);
        $token = $stmt->fetch();

        if (!$token) {
            self::reject(401, 'unauthorized', 'Invalid or revoked token');
            return false;
        }
        if ($token->expires_at && strtotime($token->expires_at) < time()) {
            self::reject(401, 'token_expired', 'Token has expired');
            return false;
        }
        if (!$token->user_active) {
            self::reject(403, 'user_inactive', 'Token owner account is inactive');
            return false;
        }
        if (!self::checkRateLimit($token)) {
            self::reject(429, 'rate_limited', 'Rate limit exceeded, retry shortly');
            return false;
        }

        self::$token = $token;
        self::$user = (object)[
            'id' => (int)$token->user_id,
            'name' => $token->user_name,
            'email' => $token->user_email,
            'organization_id' => (int)$token->organization_id,
        ];
        self::$scopes = $token->scopes
            ? json_decode($token->scopes, true)
            : null;

        $pdo->prepare(
            "UPDATE api_tokens SET last_used_at = NOW(), last_used_ip = :ip WHERE id = :id"
        )->execute(['ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'id' => $token->id]);

        return true;
    }

    /**
     * True when the token may use permission key $key:
     * the key must be inside the token scope list (when scopes are set)
     * and the owning user must hold the permission via their roles.
     */
    public static function can($key)
    {
        if (self::$user === null) {
            return false;
        }
        if (self::$scopes !== null && !in_array($key, self::$scopes, true)) {
            return false;
        }
        if (self::$perms === null) {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                "SELECT DISTINCT p.key_name FROM permissions p
                 JOIN role_permissions rp ON rp.permission_id = p.id
                 JOIN user_roles ur ON ur.role_id = rp.role_id
                 WHERE ur.user_id = :u"
            );
            $stmt->execute(['u' => self::$user->id]);
            self::$perms = array_map(function ($r) {
                return $r->key_name;
            }, $stmt->fetchAll());
        }
        return in_array($key, self::$perms, true);
    }

    public static function user()
    {
        return self::$user;
    }

    public static function token()
    {
        return self::$token;
    }

    public static function organizationId()
    {
        return self::$user ? self::$user->organization_id : 0;
    }

    private static function checkRateLimit($token)
    {
        $limit = max(1, (int)$token->rate_limit);
        $window = date('YmdHi'); // per-minute window
        $pdo = Database::getInstance();
        $pdo->prepare(
            "INSERT INTO api_rate_limits (token_id, window_key, hits)
             VALUES (:t, :w, 1)
             ON DUPLICATE KEY UPDATE hits = hits + 1"
        )->execute(['t' => $token->id, 'w' => $window]);

        $hits = $pdo->prepare(
            "SELECT hits FROM api_rate_limits WHERE token_id = :t AND window_key = :w"
        );
        $hits->execute(['t' => $token->id, 'w' => $window]);

        // Occasional pruning of old windows
        if (random_int(1, 50) === 1) {
            $pdo->prepare(
                "DELETE FROM api_rate_limits WHERE window_key < :w"
            )->execute(['w' => date('YmdHi', time() - 600)]);
        }

        return (int)$hits->fetch()->hits <= $limit;
    }

    private static function reject($status, $code, $message)
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['error' => ['code' => $code, 'message' => $message]]);
    }
}
