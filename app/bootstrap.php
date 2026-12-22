<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

spl_autoload_register(function (string $class): void {
    $prefixes = [
        'Core\\'        => APP_ROOT . '/app/Core/',
        'Controllers\\' => APP_ROOT . '/app/Controllers/',
        'Models\\'      => APP_ROOT . '/app/Models/',
        'Services\\'    => APP_ROOT . '/app/Services/',
        'Middleware\\'  => APP_ROOT . '/app/Middleware/',
        'Validation\\'  => APP_ROOT . '/app/Validation/',
    ];
    foreach ($prefixes as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require $file;
            }
            return;
        }
    }
});

require APP_ROOT . '/app/Core/functions.php';

# Global convenience alias for templates (controllers import Core\Auth directly).
class_alias(\Core\Auth::class, 'Auth');

// Load environment (secrets; never tracked in git).
$envFile = APP_ROOT . '/config/env.php';
if (is_file($envFile)) {
    foreach ((require $envFile) as $key => $value) {
        putenv("$key=$value");
        $_ENV[$key] = $value;
    }
}

\Core\Config::load();
date_default_timezone_set((string) config('app.timezone', 'UTC'));

if (config('app.debug')) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
}

set_exception_handler(function (\Throwable $e): void {
    $logDir = config('paths.logs');
    @file_put_contents(
        $logDir . '/error.log',
        '[' . date('c') . '] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n",
        FILE_APPEND | LOCK_EX
    );
    if (config('app.debug')) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        echo '<h1>Internal error</h1><pre>' . e($e->getMessage()) . "\n" . e($e->getTraceAsString()) . '</pre>';
        return;
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    try {
        echo (new \Core\View())->render('errors/500', ['title' => 'Server error'], 'public');
    } catch (\Throwable) {
        echo 'Internal server error.';
    }
});

\Core\Auth::bootstrap();

$request = new \Core\Request();

// CSRF protection for unsafe browser/fetch requests; public provider
// webhooks authenticate with signatures instead (see WebhookController).
if (!$request->isSafeMethod() && !str_starts_with($request->path(), '/webhooks/')) {
    \Core\Csrf::verify($request);
}

$router = new \Core\Router();
$routes = require APP_ROOT . '/routes/web.php';
$routes($router, $request);

$router->dispatch($request);
