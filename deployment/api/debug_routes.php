<?php
/**
 * DEBUG ROUTES SCRIPT
 */
header('Content-Type: text/plain');
ini_set('display_errors', 1);

$basePath = realpath(__DIR__ . '/../../laravel');
require $basePath . '/vendor/autoload.php';
$app = require_once $basePath . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$router = $app->make('router');
$routes = $router->getRoutes();

echo "REGISTERED ROUTES:\n";
echo str_repeat("-", 40) . "\n";
foreach ($routes as $route) {
    echo implode('|', $route->methods()) . " /" . $route->uri() . "\n";
}

echo "\n\nAPP.PHP CONTENT:\n";
echo str_repeat("-", 40) . "\n";
echo file_get_contents($basePath . '/bootstrap/app.php');
