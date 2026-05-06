<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing middleware stack isolation...\n";
    
    // Create a user and token for testing
    $user = \App\Models\User::first();
    $token = $user->createToken('test-token')->plainTextToken;
    
    // Create request with authentication
    $request = \Illuminate\Http\Request::create('/api/services', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        'HTTP_CONTENT_TYPE' => 'application/json',
    ]);
    
    // Get the route
    $route = $app->get('router')->getRoutes()->match($request);
    echo "Route found: " . $route->uri() . "\n";
    
    // Test each middleware individually
    $middleware = $route->gatherMiddleware();
    echo "Middleware count: " . count($middleware) . "\n";
    
    foreach ($middleware as $m) {
        echo "Testing middleware: " . $m . "\n";
        try {
            $instance = $app->make($m);
            $result = $instance->handle($request, function($req) {
                echo "Middleware passed\n";
                return new \Illuminate\Http\Response('OK');
            });
            echo "Middleware " . $m . " works\n";
        } catch (Exception $e) {
            echo "ERROR in middleware " . $m . ": " . $e->getMessage() . "\n";
            break;
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
