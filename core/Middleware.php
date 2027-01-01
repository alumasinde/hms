<?php

class Middleware
{
    /**
     * 
     * @return void
     */
    public static function requir_auth()
    {
        if (!Auth::check()) {
            if (self::isAjax()) {
                self::jsonError('Login required', 401);
            }
            header('Location:' . BASE_URL . 'auth/login');
            exit;
        }
    }


    /**
     * @return void
     */
    public static function requir_guest()
    {
        if (Auth::check()) {
            header('Location:' . BASE_URL . 'dashboard');
            exit;
        }
    }



    public static function requir_role($role)
    {
        self::requir_auth();

        if (!Auth::has_role($role)) {
            self::forbidden('You do not have permission to access this page');
        }
    }




    /**
     * Gate by roles and/or permissions. Entries may be:
     *   '__auth'  - any authenticated user
     *   'perm:x'  - permission key checked via Auth::can (dynamic, role-agnostic)
     *   other     - role name checked via Auth::hasAnyRole
     * Access is granted if ANY entry matches.
     */
    public static function requir_Any_role($rules)
    {
        if (!is_array($rules) || empty($rules)) {
            error_log("Middleware error: invalid roles array");
            self::forbidden('Permissions error');
            return;
        }

        self::requir_auth();

        if (in_array('__auth', $rules, true)) {
            return;
        }

        $roles = [];
        $perms = [];
        foreach ($rules as $r) {
            if (is_string($r) && strpos($r, 'perm:') === 0) {
                $perms[] = substr($r, 5);
            } else {
                $roles[] = $r;
            }
        }

        if ($roles && Auth::hasAnyRole($roles)) {
            return;
        }
        foreach ($perms as $p) {
            if (Auth::can($p)) {
                return;
            }
        }

        self::forbidden('You do not have permission to access this page');
    }



    public static function requir_all_role($roles)
    {
        self::requir_auth();
        if (!Auth::hasAllRole($roles)) {
            self::forbidden('You do not have sufficient permissions');
        }
    }

    public static function requirePermission($permission)
    {
        self::requir_auth();

        if (!Auth::can($permission)) {
            self::forbidden('You do not have permission to perform this action');
        }
    }

    public static function requirePost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::jsonError('Invalid request method', 405);
        }
    }


    public static function requireCsrfToken()
    {
        $methods = ['POST', 'PUT', 'DELETE', 'PATCH'];

        if (in_array($_SERVER['REQUEST_METHOD'], $methods)) {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

            if (!CSRF::validate($token)) {
                if (self::isAjax()) {
                    self::jsonError('Invalid CSRF token', 403);
                }

                error_log("CSRF validation failed for IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

                header('HTTP/1.0 403 Forbidden');
                die('Security check failed (CSRF). Please refresh the page and try again.');
            }
        }
    }

    /**
     * Public deny entry point used by the router for unmapped actions
     */
    public static function deny($message = 'Access denied')
    {
        self::forbidden($message);
    }

    /**
     * Access denied page
     */
    private static function forbidden($message = 'Access denied')
    {
        if (self::isAjax()) {
            self::jsonError($message, 403);
        }

        header('HTTP/1.0 403 Forbidden');

        if (file_exists(VIEWS_PATH . 'errors/403.php')) {
            require VIEWS_PATH . 'errors/403.php';
        } else {
            echo "<!DOCTYPE html>
            <html dir='ltr'>
            <head>
                <title>403 - Access Denied</title>
                <style>
                    body {
                        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                        background: #f8f9fa;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        height: 100vh;
                        margin: 0;
                    }
                    .error-container {
                        text-align: center;
                        background: white;
                        padding: 50px;
                        border-radius: 15px;
                        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
                    }
                    .error-code {
                        font-size: 72px;
                        font-weight: 800;
                        color: #dc3545;
                        margin: 0;
                    }
                    .error-message {
                        font-size: 24px;
                        color: #1e2b37;
                        margin: 20px 0;
                    }
                    .error-description {
                        color: #6c757d;
                        margin-bottom: 30px;
                    }
                    .btn-home {
                        background: #0066cc;
                        color: white;
                        padding: 12px 30px;
                        text-decoration: none;
                        border-radius: 8px;
                        display: inline-block;
                    }
                    .btn-home:hover {
                        background: #0052a3;
                    }
                </style>
            </head>
            <body>
                <div class='error-container'>
                    <h1 class='error-code'>403</h1>
                    <h2 class='error-message'>Access Denied</h2>
                    <p class='error-description'>$message</p>
                    <a href='" . BASE_URL . "dashboard' class='btn-home'>Back to Dashboard</a>
                </div>
            </body>
            </html>";
        }
        exit;
    }

    /**
     * Check whether the request is an AJAX request
     */
    private static function isAjax()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Return a JSON error
     */
    private static function jsonError($message, $code)
    {

        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['error' => true, 'message' => $message]);
        exit;
    }

}
