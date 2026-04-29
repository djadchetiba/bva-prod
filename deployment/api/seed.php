<?php
/**
 * SEED SCRIPT - BVA ERP
 */
header('Content-Type: text/plain');

$basePath = realpath(__DIR__ . '/../../laravel');
require $basePath . '/vendor/autoload.php';
$app = require_once $basePath . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Service;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

echo "BVA ERP DATA SEEDER\n";
echo "===================\n\n";

try {
    // 1. Create Admin
    if (!User::where('email', 'admin@bvaalger.com')->exists()) {
        User::create([
            'name' => 'Administrator',
            'email' => 'admin@bvaalger.com',
            'password' => Hash::make('BvaAlger2026!'),
            'role' => 'admin',
            'status' => 'active'
        ]);
        echo "CREATED: Admin User (admin@bvaalger.com / BvaAlger2026!)\n";
    } else {
        echo "SKIP: Admin User already exists.\n";
    }

    // 2. Initial Services
    $services = [
        ['name' => 'Visa France - Court Séjour', 'price' => 15000, 'category' => 'Visa', 'is_favorite' => true],
        ['name' => 'Visa Espagne - Court Séjour', 'price' => 12000, 'category' => 'Visa', 'is_favorite' => true],
        ['name' => 'Assurance Voyage - 30 Jours', 'price' => 2500, 'category' => 'Insurance', 'is_favorite' => false],
    ];

    foreach ($services as $s) {
        if (!Service::where('name', $s['name'])->exists()) {
            Service::create($s);
            echo "CREATED: Service (" . $s['name'] . ")\n";
        }
    }

    echo "\nSeeding Complete!\n";

} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
