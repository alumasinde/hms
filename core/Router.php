<?php
// core/Router.php

class Router
{
    private $url;
    private $controller;
    private $method = 'index';
    private $params = [];

    public function __construct()
    {

        $this->url = $this->parseUrl();
    }

    private function parseUrl()
    {
        if (isset($_GET['url'])) {
            // Strip everything except path-safe characters
            $raw = rtrim($_GET['url'], '/');
            $raw = preg_replace('/[^a-zA-Z0-9\/_\-\.\?=&%]/', '', $raw);
            return explode('/', $raw);
        }
        return ['Dashboard'];
    }

    public function dispatch($url = null)
    {

        if ($url !== null) {
            $this->url = $this->parseUrl();
        }

        // Resolve the controller
        if (!empty($this->url) && isset($this->url[0])) {
            $controllerName = ucfirst(strtolower($this->url[0])) . 'Controller';
            $controllerFile = CONTROLLERS_PATH . $controllerName . '.php';

            if (file_exists($controllerFile)) {
                $this->controller = $controllerName;
                unset($this->url[0]);
            }
        }

        // Include the controller file
        $controllerFile = CONTROLLERS_PATH . $controllerName . '.php';
        if (!file_exists($controllerFile)) {
            $this->notFound();
        }


        require_once $controllerFile;



        // Instantiate the controller
        if (!class_exists($this->controller)) {
            $this->notFound();
        }
        $this->controller = new $this->controller();


        // Resolve the method. Reject anything that is not a real action:
        // magic/private internals and inherited plumbing are not routable.
        if (!empty($this->url) && isset($this->url[1])) {
            $methodName = $this->url[1];
            if (
                method_exists($this->controller, $methodName)
                && strpos($methodName, '_') !== 0
                && !in_array($methodName, ['middleware', 'view', 'json', 'redirect', 'isAjax'], true)
            ) {
                $this->method = $methodName;
                unset($this->url[1]);
            }
        }

        // Resolve the parameters
        $this->params = !empty($this->url) ? array_values($this->url) : [];


        // Access control is deny-by-default: a public method is only
        // reachable when the controller's middleware() map names it.
        //   'action' => []            -> public (no login required)
        //   'action' => [rules...]    -> roles / 'perm:key' / '__auth'
        $middleware = $this->controller->middleware();

        if (!array_key_exists($this->method, $middleware)) {
            if ($this->ajaxRequest()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['error' => true, 'message' => 'Access denied']);
                exit;
            }
            Middleware::deny('This action is not available');
        }

        $requiredRoles = $middleware[$this->method];
        if (!is_array($requiredRoles)) {
            Middleware::deny('Permissions error');
        }
        if (!empty($requiredRoles)) {
            Middleware::requir_Any_role($requiredRoles);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Middleware::requireCsrfToken();
        }
        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    private function ajaxRequest()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    private function notFound()
    {
        header("HTTP/1.0 404 Not Found");
        if (file_exists(VIEWS_PATH . 'errors/404.php')) {
            require VIEWS_PATH . 'errors/404.php';
        } else {
            echo "<h1>404 - Page Not Found</h1>";
        }
        exit;
    }
}
