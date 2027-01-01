<?php
// core/ApiRouter.php
// Routes /api/v1/{resource}/{id?}/{action?} to Api\V1 controllers.
// Stateless: Bearer-token auth, JSON envelope, no session/CSRF.

class ApiRouter
{
    // resource => controller class (in controllers/api/)
    private static $resources = [
        'me' => 'ApiV1Me',
        'patients' => 'ApiV1Patients',
        'visits' => 'ApiV1Visits',
        'appointments' => 'ApiV1Appointments',
        'prescriptions' => 'ApiV1Prescriptions',
        'medicines' => 'ApiV1Medicines',
        'lab-requests' => 'ApiV1LabRequests',
        'invoices' => 'ApiV1Invoices',
        'queue' => 'ApiV1Queue',
        'services' => 'ApiV1Services',
        'insurance-claims' => 'ApiV1InsuranceClaims',
        'reports' => 'ApiV1Reports',
        'tokens' => 'ApiV1Tokens',
        'lis' => 'ApiV1Lis',
        'mpesa' => 'ApiV1Mpesa',
    ];

    // "resource/action" paths reachable without Bearer auth. Third-party
    // callbacks (Daraja) cannot hold our tokens; the handler must validate
    // the payload against known transaction ids instead.
    private static $publicPaths = [
        'mpesa/callback',
    ];

    /**
     * Machine-readable OpenAPI spec for client/AI codegen.
     * Public: it documents the API, it does not expose data.
     */
    private static function serveSpec()
    {
        $file = ROOT_PATH . 'docs' . DS . 'api' . DS . 'openapi.json';
        if (!is_file($file)) {
            self::error(404, 'not_found', 'Spec not installed');
            return;
        }
        header('Content-Type: application/json');
        readfile($file);
    }

    public static function dispatch(array $segments)
    {
        header('Content-Type: application/json');

        $version = $segments[1] ?? '';
        if ($version !== 'v1') {
            self::error(404, 'not_found', 'Unknown API version');
            return;
        }

        $resource = strtolower($segments[2] ?? '');
        $id = $segments[3] ?? null;
        $action = $segments[4] ?? null;
        $http = $_SERVER['REQUEST_METHOD'];

        // Public spec endpoint: GET /api/v1/openapi.json
        if ($resource === 'openapi.json' && $http === 'GET') {
            self::serveSpec();
            return;
        }

        $pathKey = $resource . '/' . strtolower((string)$id);
        if (!in_array($pathKey, self::$publicPaths, true) && !ApiAuth::authenticate()) {
            return;
        }

        $class = self::$resources[$resource] ?? null;
        if ($class === null || !class_exists($class)) {
            self::error(404, 'not_found', 'Unknown resource');
            return;
        }

        $controller = new $class();

        try {
            if ($id === null) {
                // Collection endpoints
                if ($http === 'GET') {
                    $controller->index();
                } elseif ($http === 'POST') {
                    $controller->store();
                } else {
                    self::error(405, 'method_not_allowed', 'Method not allowed');
                }
                return;
            }

            if ($action !== null) {
                // Sub-action endpoints: /resource/{id}/{action}
                $method = strtolower($http) . ucfirst($action); // e.g. postPayments
                if (!method_exists($controller, $method) || strpos($method, '_') === 0) {
                    self::error(404, 'not_found', 'Unknown action');
                    return;
                }
                $controller->$method((int)$id);
                return;
            }

            // Named collection actions: POST /lis/results -> postResults()
            if ($id !== null && !is_numeric($id)) {
                $method = strtolower($http) . ucfirst($id);
                if (!method_exists($controller, $method) || strpos($method, '_') === 0) {
                    self::error(404, 'not_found', 'Unknown action');
                    return;
                }
                $controller->$method();
                return;
            }

            // Single-resource endpoints
            if ($http === 'GET') {
                $controller->show((int)$id);
            } elseif ($http === 'PUT' || $http === 'PATCH') {
                $controller->update((int)$id);
            } elseif ($http === 'DELETE') {
                $controller->destroy((int)$id);
            } else {
                self::error(405, 'method_not_allowed', 'Method not allowed');
            }
        } catch (Throwable $e) {
            error_log('API v1 error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            self::error(500, 'internal_error', 'Internal server error');
        }
    }

    public static function error($status, $code, $message)
    {
        http_response_code($status);
        echo json_encode(['error' => ['code' => $code, 'message' => $message]]);
    }
}
