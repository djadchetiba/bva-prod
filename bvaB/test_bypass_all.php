<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing route bypassing ALL middleware...\n";
    
    // Create request
    $request = \Illuminate\Http\Request::create('/api/services', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_CONTENT_TYPE' => 'application/json',
    ]);
    
    // Get the router and resolve the route
    $router = $app->get('router');
    $route = $router->getRoutes()->match($request);
    
    // Run the route directly without any middleware
    $response = $route->run();
    
    echo "SUCCESS: Route executed without middleware\n";
    echo "Response: " . $response->getContent() . "\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
