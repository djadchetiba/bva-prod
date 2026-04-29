<?php
require 'vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Spoof request
use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Illuminate\Http\Request;

$server = [
    'REQUEST_URI' => '/api/auth/login',
    'SCRIPT_NAME' => '/index.php',
    'REQUEST_METHOD' => 'POST',
];
$request = Request::createFromBase(new SymfonyRequest([], [], [], [], [], $server));
$app->instance('request', $request);
$kernel->bootstrap();

$router = $app->make('router');
try {
    $route = $router->getRoutes()->match($request);
    echo "MATCHED: " . $route->uri() . "\n";
} catch (\Exception $e) {
    echo "ERROR: " . get_class($e) . " - " . $e->getMessage() . "\n";
}
