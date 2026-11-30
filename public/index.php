<?php

declare(strict_types=1);

use App\Container;
use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\ProductApiController;
use App\Controllers\AuthController;
use App\Controllers\ProductsController;
use App\Controllers\PurchasesController;
use App\Request;
use App\Router;

require dirname(__DIR__) . '/src/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$debug = (bool) config('debug');
ini_set('display_errors', $debug ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set((string) (config('timezone') ?: 'UTC'));

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => base_path() === '' ? '/' : base_path(),
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => $https,
]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$request = Request::fromGlobals();

if ($request->path === '/favicon.ico') {
    http_response_code(204);
    exit;
}

try {
    $router = new Router(
        [
            ProductsController::class,
            AuthController::class,
            PurchasesController::class,
            AuthApiController::class,
            ProductApiController::class,
        ],
        new Container(),
    );
    $router->dispatch($request);
} catch (\Throwable $error) {
    http_response_code(500);
    if (str_starts_with($request->path, '/api/')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'error' => $debug ? $error->getMessage() : 'Something went wrong.',
        ]);
        exit;
    }

    if ($debug) {
        echo '<h1>Something went wrong</h1><pre>'
            . htmlspecialchars($error->getMessage() . "\n\n" . $error->getTraceAsString(), ENT_QUOTES, 'UTF-8')
            . '</pre>';
        exit;
    }

    echo 'Something went wrong.';
}
