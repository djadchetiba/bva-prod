<?php
/**
 * ROUTE MATCHER DEBUGGER
 */
header('Content-Type: text/plain');

$basePath = realpath(__DIR__ . '/../../laravel');
require $basePath . '/vendor/autoload.php';
$app = require_once $basePath . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

use Symfony\Component\HttpFoundation\Request as SymfonyRequest;
use Illuminate\Http\Request;

// Simulate exactly what index.php does
$server = $_SERVER;
$server['REQUEST_URI'] = '/api/auth/login';
$server['SCRIPT_NAME'] = '/index.php';
$server['REQUEST_METHOD'] = 'POST';

$request = Request::createFromBase(new SymfonyRequest([], [], [], [], [], $server));
$app->instance('request', $request);
$kernel->bootstrap();

$router = $app->make('router');

echo "Simulated Request Path Info: " . $request->getPathInfo() . "\n";
echo "Simulated Request Method: " . $request->getMethod() . "\n";
echo str_repeat("-", 40) . "\n";

try {
    $route = $router->getRoutes()->match($request);
    echo "SUCCESS! MATCHED ROUTE: " . $route->uri() . "\n";
} catch (\Exception $e) {
    echo "FAILED TO MATCH ROUTE!\n";
    echo "Error: " . get_class($e) . " - " . $e->getMessage() . "\n";
    
    echo "\nLet's see what routes ARE available:\n";
    foreach ($router->getRoutes() as $r) {
        if (strpos($r->uri(), 'login') !== false) {
            echo "Found candidate: " . implode('|', $r->methods()) . " /" . $r->uri() . "\n";
        }
    }
}
