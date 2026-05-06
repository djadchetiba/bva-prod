<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing Laravel kernel middleware...\n";
    
    // Create a user and token for testing
    $user = \App\Models\User::first();
    $token = $user->createToken('test-token')->plainTextToken;
    
    // Create request with authentication
    $request = \Illuminate\Http\Request::create('/api/services', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        'HTTP_CONTENT_TYPE' => 'application/json',
    ]);
    
    // Get the kernel's middleware groups
    $reflection = new ReflectionClass($kernel);
    $middlewareGroupsProperty = $reflection->getProperty('middlewareGroups');
    $middlewareGroupsProperty->setAccessible(true);
    $middlewareGroups = $middlewareGroupsProperty->getValue($kernel);
    
    echo "API middleware group:\n";
    if (isset($middlewareGroups['api'])) {
        foreach ($middlewareGroups['api'] as $middleware) {
            echo "- " . $middleware . "\n";
        }
    } else {
        echo "No API middleware group found\n";
    }
    
    echo "\nWeb middleware group:\n";
    if (isset($middlewareGroups['web'])) {
        foreach ($middlewareGroups['web'] as $middleware) {
            echo "- " . $middleware . "\n";
        }
    } else {
        echo "No web middleware group found\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
