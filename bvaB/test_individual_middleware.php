<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing individual middleware components...\n";
    
    // Create request
    $request = \Illuminate\Http\Request::create('/api/services', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_CONTENT_TYPE' => 'application/json',
    ]);
    
    // Get the HTTP kernel and its middleware
    $httpKernel = $app->make(Illuminate\Foundation\Http\Kernel::class);
    $reflection = new ReflectionClass($httpKernel);
    
    // Try to get the middleware priority list
    $middlewareProperty = $reflection->getProperty('middlewarePriority');
    $middlewareProperty->setAccessible(true);
    $middlewarePriority = $middlewareProperty->getValue($httpKernel);
    
    echo "Testing middleware priority list...\n";
    foreach ($middlewarePriority as $middlewareClass) {
        echo "Testing: " . $middlewareClass . "\n";
        try {
            $instance = $app->make($middlewareClass);
            $result = $instance->handle($request, function($req) {
                return new \Illuminate\Http\Response('OK');
            });
            echo "  - PASSED\n";
        } catch (Exception $e) {
            echo "  - FAILED: " . $e->getMessage() . "\n";
            if (strpos($e->getMessage(), 'Maximum call stack size') !== false) {
                echo "  - FOUND INFINITE RECURSION!\n";
                break;
            }
        }
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
