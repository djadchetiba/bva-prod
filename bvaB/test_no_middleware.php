<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing request bypassing all middleware...\n";
    
    // Create request
    $request = \Illuminate\Http\Request::create('/api/services', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_CONTENT_TYPE' => 'application/json',
    ]);
    
    // Get the router and resolve the route
    $router = $app->get('router');
    $route = $router->getRoutes()->match($request);
    
    // Run the route directly without middleware
    $response = $route->run();
    
    echo "Route executed successfully\n";
    echo "Response: " . $response->getContent() . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
