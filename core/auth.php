<?php
class Auth
{
    //private static $user = null;
    private static $permSet = null;

    public static function attempt($email, $password)
    {
        $pdo = Database::getInstance();

        if (!$pdo) {
            die("Database connection failed");
        }
        $stmt = $pdo->prepare("SELECT *FROM users WHERE email=:email AND is_active = 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();



        if ($user && password_verify($password, $user->password)) {
            $pdo->prepare("UPDATE users SET last_login =NOW() WHERE id =:id")->execute([":id" => $user->id]);
            $rolestmt = $pdo->prepare("SELECT r.name FROM user_roles ur JOIN roles r  ON ur.role_id=r.id WHERE ur.user_id=:user_id");
            $rolestmt->execute(['user_id' => $user->id]);
            $roles = $rolestmt->fetchAll(PDO::FETCH_COLUMN);

            // foreach($roles as $r){
            //     error_log($r);
            // }

            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->name;
            $_SESSION['user_email'] = $user->email;
            $_SESSION['organization_id'] = $user->organization_id;
            $_SESSION['user_roles'] = $roles;
            $_SESSION['login_time'] = time();


            session_regenerate_id(true);

            return true;
        }

        return false;
    }

    /**
     * Record a login outcome for rate limiting (failures only matter,
     * successes are recorded to reset the window).
     */
    public static function recordLoginAttempt($email, $success)
    {
        try {
            $pdo = Database::getInstance();
            $pdo->prepare(
                "INSERT INTO login_attempts (email, ip_address, success, attempted_at)
                 VALUES (:e, :ip, :s, NOW())"
            )->execute([
                'e' => substr($email, 0, 150),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                's' => $success ? 1 : 0
            ]);
        } catch (Exception $e) {
            error_log('login_attempts write failed: ' . $e->getMessage());
        }
    }

    /**
     * Has this email/IP exceeded the failure budget in the lockout window?
     * Returns the number of seconds until the lock expires, or 0.
     */
    public static function lockoutSeconds($email)
    {
        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                "SELECT COUNT(*) AS fails, MAX(attempted_at) AS last_fail
                 FROM login_attempts
                 WHERE email = :e AND ip_address = :ip AND success = 0
                   AND attempted_at > DATE_SUB(NOW(), INTERVAL :t SECOND)"
            );
            $stmt->execute([
                'e' => substr($email, 0, 150),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                't' => LOGIN_TIMEOUT
            ]);
            $row = $stmt->fetch();
            if ($row && (int)$row->fails >= MAX_LOGIN_ATTEMPTS) {
                $elapsed = time() - strtotime($row->last_fail);
                return max(1, LOGIN_TIMEOUT - $elapsed);
            }
        } catch (Exception $e) {
            error_log('lockout check failed: ' . $e->getMessage());
        }
        return 0;
    }

    /** Clear recorded failures for an identity after a successful login. */
    public static function clearLoginAttempts($email)
    {
        try {
            $pdo = Database::getInstance();
            $pdo->prepare("DELETE FROM login_attempts WHERE email = :e")
                ->execute(['e' => substr($email, 0, 150)]);
        } catch (Exception $e) {
            error_log('login_attempts cleanup failed: ' . $e->getMessage());
        }
    }

    public static function logout()
    {
        $_SESSION = [];
        session_destroy();
    }




    public static function check()
    {
        //error_log($_SESSION['user_id']);
        if (!isset($_SESSION['user_id'])) return false;

        if (time() - $_SESSION['login_time'] > SESSION_LIFETIME) {
            self::logout();
            return false;
        }

        return true;
    }


    public static function user($pdo, $id)
    {

        if (!self::check()) {
            return null;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");

        $stmt->execute(['id' => $_SESSION['user_id']]);

        return $stmt->fetch();
    }



    public static function has_role($role)
    {
        // return self::check() && in_array($role,[ROLE_ADMIN,ROLE_DOCTOR,ROLE_PHARMACIST,ROLE_SECRETARY]);
        return self::check() && in_array($role, $_SESSION['user_roles'] ?? []);
    }



    public static function hasAnyRole($roles)
    {
        if (!self::check()) return false;

        $userRoles= $_SESSION['user_roles'] ?? [];

        foreach ($roles as $role) {
            if (in_array($role,$userRoles)) {
                return true;
            }
        }
        return false;
    }




    public static function hasAllRole($roles)
    {
        if (!self::check()) return false;

        $userRoles = $_SESSION['user_roles'] ?? [];

        foreach ($roles as $role) {
            if (!in_array($role, $userRoles)) {
                return false;
            }
        }
        return true;
    }


    public static function can($permission)
    {
        if (!self::check()) return false;

        // Admin has every permission
        if (self::has_role(ROLE_ADMIN)) {
            return true;
        }

        return isset(self::permissions()[$permission]);
    }

    /**
     * The user's full permission set as a keyed map, loaded once per
     * request (previously one query per check - ~15+ queries per page).
     * Admins get every defined permission.
     */
    public static function permissions()
    {
        if (self::$permSet === null) {
            self::$permSet = [];
            $pdo = Database::getInstance();
            if (self::check() && self::has_role(ROLE_ADMIN)) {
                foreach ($pdo->query("SELECT key_name FROM permissions")->fetchAll(PDO::FETCH_COLUMN) as $key) {
                    self::$permSet[$key] = true;
                }
            } else {
                $stmt = $pdo->prepare("
                    SELECT p.key_name
                    FROM user_roles ur
                    JOIN role_permissions rp ON ur.role_id = rp.role_id
                    JOIN permissions p ON rp.permission_id = p.id
                    WHERE ur.user_id = ?
                ");
                $stmt->execute([$_SESSION['user_id'] ?? 0]);
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $key) {
                    self::$permSet[$key] = true;
                }
            }
        }
        return self::$permSet;
    }




    public static function id()
    {
        return $_SESSION['user_id'] ?? null;
    }



    public static function name()
    {
        return $_SESSION['user_name'] ?? null;
    }
}
