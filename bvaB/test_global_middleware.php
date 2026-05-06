<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Foundation\Http\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing global middleware stack...\n";
    
    // Get the global middleware from the kernel
    $reflection = new ReflectionClass($kernel);
    $middlewareProperty = $reflection->getProperty('middleware');
    $middlewareProperty->setAccessible(true);
    $globalMiddleware = $middlewareProperty->getValue($kernel);
    
    echo "Global middleware count: " . count($globalMiddleware) . "\n";
    
    // Create request
    $request = \Illuminate\Http\Request::create('/api/services', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_CONTENT_TYPE' => 'application/json',
    ]);
    
    // Test each middleware individually
    foreach ($globalMiddleware as $index => $middlewareClass) {
        echo "Testing middleware [$index]: " . $middlewareClass . "\n";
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
