<?php
// config/app.php
// Application settings are read from the installation's .env file.
// Env::load() is called in index.php before this file is required.

define('APP_NAME', Env::get('APP_NAME', 'Hospital Information Management System'));
define('APP_VERSION', Env::get('APP_VERSION', '1.0.0'));
define('APP_ENV', Env::get('APP_ENV', 'production'));
define('APP_DEBUG', Env::bool('APP_DEBUG', false));
define('APP_SECRET', Env::get('APP_SECRET', ''));


// Directory paths
define('CONFIG_PATH', ROOT_PATH . 'config' . DS);
define('CORE_PATH', ROOT_PATH . 'core' . DS);
define('CONTROLLERS_PATH', ROOT_PATH . 'controllers' . DS);
define('MODELS_PATH', ROOT_PATH . 'models' . DS);
define('VIEWS_PATH', ROOT_PATH . 'views' . DS);
define('PUBLIC_PATH', ROOT_PATH . 'public' . DS);
define('STORAGE_PATH', ROOT_PATH . 'storage' . DS);


// Base paths
define('PDF_PATH', STORAGE_PATH . 'pdf/');
define('LOG_PATH', STORAGE_PATH . 'logs/');
define('BASE_URL', rtrim(Env::get('APP_URL', 'http://localhost/hms/'), '/') . '/');
define('PUBLIC_URL', BASE_URL . 'public/');
define('CSS_URL', PUBLIC_URL . 'css/');
define('JS_URL', PUBLIC_URL . 'js/');
define('IMAGES_URL', PUBLIC_URL . 'images/');



date_default_timezone_set(Env::get('APP_TIMEZONE', 'Africa/Nairobi'));
