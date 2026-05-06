<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Testing Service model serialization...\n";
    $service = \App\Models\Service::first();
    if ($service) {
        echo "Found service: " . $service->name . "\n";
        $json = json_encode($service);
        echo "JSON serialization successful\n";
    } else {
        echo "No services found in database\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
