<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing ServiceController index method...\n";
    
    // Create a mock request
    $request = \Illuminate\Http\Request::create('/api/services', 'GET');
    
    // Create controller instance
    $controller = new \App\Http\Controllers\Api\ServiceController();
    
    // Call the index method
    $response = $controller->index();
    
    echo "Controller method executed successfully\n";
    echo "Response status: " . $response->getStatusCode() . "\n";
    echo "Response content: " . $response->getContent() . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
