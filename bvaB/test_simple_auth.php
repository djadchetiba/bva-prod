<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing simple authentication...\n";
    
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
    
    echo "User found: " . $user->name . "\n";
    
    // Test token creation
    $token = $user->createToken('test-token');
    echo "Token created successfully\n";
    
    // Test token validation
    $accessToken = \Laravel\Sanctum\PersonalAccessToken::find($token->accessToken->id);
    echo "Token found: " . ($accessToken ? 'yes' : 'no') . "\n";
    
    // Test user relationship from token
    $tokenUser = $accessToken->tokenable;
    echo "Token user: " . ($tokenUser ? $tokenUser->name : 'null') . "\n";
    
    // Test if this causes recursion
    $userJson = json_encode($tokenUser);
    echo "User JSON serialization: successful\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
