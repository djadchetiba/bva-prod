<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $order = App\Models\Order::first();
    if ($order) {
        $order->delete();
        echo "SUCCESS";
    } else {
        echo "NO ORDERS";
    }
} catch (\Exception $e) {
    echo $e->getMessage();
}
