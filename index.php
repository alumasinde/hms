<?php

// ========== Basic security settings ==========
define('DS', DIRECTORY_SEPARATOR);
define('ROOT_PATH', __DIR__ . DS);

// Load environment variables from .env first
require_once ROOT_PATH . 'core' . DS . 'env.php';
Env::load(ROOT_PATH . '.env');


require_once ROOT_PATH . 'config' . DS . 'constants.php';
require_once ROOT_PATH . 'config' . DS . 'database.php';
require_once ROOT_PATH . 'config' . DS . 'app.php';
// Load helpers after the configuration files
require_once ROOT_PATH . 'core' . DS . 'helpers.php';



// Error display settings (should be disabled in production)
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', 1);
ini_set('error_log', ROOT_PATH . 'storage' . DS . 'logs' . DS . 'error.log');

// Timezone
date_default_timezone_set(Env::get('APP_TIMEZONE', 'Africa/Nairobi'));

// Secure session settings
session_name(Env::get('SESSION_NAME', 'HIMSSESSID'));
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', Env::bool('SESSION_SECURE_COOKIE', false) ? '1' : '0');
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);

// Start the session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}



spl_autoload_register(function ($class) {
    $direc = ['core', 'controllers', 'models'];
    foreach ($direc as $dir) {
        $file = ROOT_PATH . $dir . DS . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});


try {

    $router = new Router();

    $url = $_GET['url'] ?? '';

    $router->dispatch($url);
} catch (Exception $e) {
    error_log($e->getMessage());
}

$title = "Index";

?>
