<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing authenticated request...\n";
    
    // Create a user and token for testing
    $user = \App\Models\User::first();
    if (!$user) {
        echo "No user found, creating test user...\n";
        $user = \App\Models\User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active'
        ]);
    }
    
    $token = $user->createToken('test-token')->plainTextToken;
    echo "Created token for user: " . $user->name . "\n";
    
    // Test authenticated request
    $request = \Illuminate\Http\Request::create('/api/services', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
    ]);
    
    // Process the request through the entire Laravel stack
    $response = $app->handle($request);
    
    echo "Request processed successfully\n";
    echo "Response status: " . $response->getStatusCode() . "\n";
    echo "Response content: " . $response->getContent() . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
