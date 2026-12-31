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
            // Sanitize the URL to prevent attacks
            return explode('/', filter_var(rtrim($_GET['url'], '/'), FILTER_SANITIZE_URL));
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


        // Resolve the method
        if (!empty($this->url) && isset($this->url[1])) {
            $methodName = $this->url[1];
            if (method_exists($this->controller, $methodName)) {
                $this->method = $methodName;
                unset($this->url[1]);
            }
        }

        // Resolve the parameters
        $this->params = !empty($this->url) ? array_values($this->url) : [];
        

        if (method_exists($this->controller, 'middleware')) {
            $middleware = $this->controller->middleware();
         

            if (isset($middleware[$this->method])) {
                $requiredRoles = $middleware[$this->method];
                if (!is_array($requiredRoles)) {
                    die('Error');
                }
                if (!empty($requiredRoles) ) {
                    Middleware::requir_Any_role($requiredRoles);
                }
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Middleware::requireCsrfToken();
        }
        call_user_func_array([$this->controller, $this->method], $this->params);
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
