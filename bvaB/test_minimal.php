<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing minimal API request without middleware...\n";
    
    // Create a mock request that bypasses middleware
    $request = \Illuminate\Http\Request::create('/api/services', 'GET');
    
    // Create the controller directly
    $controller = new \App\Http\Controllers\Api\ServiceController();
    
    // Call the method directly
    $response = $controller->index();
    
    echo "Controller method executed successfully\n";
    echo "Response: " . $response->getContent() . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
