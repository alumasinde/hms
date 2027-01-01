<?php
/**
 * server.php - router for PHP's built-in web server.
 *
 * Emulates the Apache rewrite rules from .htaccess so the app can run
 * without Apache during development:
 *
 *   php -S localhost:8000 server.php
 *   or
 *   composer serve
 */

$root = __DIR__;
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
$path = rawurldecode($path);

// Same protection as .htaccess: block internals and dotfiles (.env etc.).
$first = explode('/', trim($path, '/'))[0] ?? '';
$blocked = ['config', 'core', 'controllers', 'models', 'storage', 'vendor', 'database', 'docs', 'tests', '.git'];
if (in_array($first, $blocked, true) || strpos($first, '.') === 0) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Serve real files (assets, index.php) directly.
$file = realpath($root . DIRECTORY_SEPARATOR . ltrim($path, '/'));
if ($file !== false && is_file($file) && strpos($file, $root) === 0) {
    return false;
}

// Point APP_URL at this server so generated links keep working.
$scheme = 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
putenv("APP_URL={$scheme}://{$host}/");
$_ENV['APP_URL'] = "{$scheme}://{$host}/";

// Everything else goes through the front controller, like
// RewriteRule ^(.*)$ index.php?url=$1
if (trim($path, '/') !== '') {
    $_GET['url'] = trim($path, '/');
}
require $root . DIRECTORY_SEPARATOR . 'index.php';
