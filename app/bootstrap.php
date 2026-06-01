<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_PATH', APP_ROOT . '/app');
define('CONFIG_PATH', APP_ROOT . '/config');
define('STORAGE_PATH', APP_ROOT . '/storage');
define('PUBLIC_PATH', APP_ROOT . '/public');

require_once APP_PATH . '/Core/Env.php';
\App\Core\Env::load(APP_ROOT . '/.env');

spl_autoload_register(function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $relative = substr($class, 4);
    $path = APP_PATH . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) require_once $path;
});

require_once APP_PATH . '/Core/helpers.php';

date_default_timezone_set('UTC');

if ((\App\Core\Env::get('APP_DEBUG', 'false')) === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');
}

set_exception_handler(function (\Throwable $e): void {
    error_log('[unhandled] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if ((\App\Core\Env::get('APP_DEBUG', 'false')) === 'true') {
        http_response_code(500);
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
        return;
    }
    http_response_code(500);
    require APP_PATH . '/Views/errors/500.php';
});

\App\Core\Session::start();
