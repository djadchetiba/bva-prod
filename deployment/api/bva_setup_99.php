<?php
/**
 * BVA SETUP 99 - CACHE BUSTER
 */
header('Content-Type: text/plain');

// 1. Clear OPcache
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "OPcache cleared successfully!\n";
} else {
    echo "OPcache reset function not available.\n";
}

$phpPath = '/usr/local/bin/ea-php85'; // Force PHP 8.5
$basePath = realpath(__DIR__ . '/../../laravel');

function runArtisan($command) {
    global $phpPath, $basePath;
    $cmd = "$phpPath $basePath/artisan $command 2>&1";
    echo "Running: $cmd\n";
    $output = shell_exec($cmd);
    echo $output . "\n" . str_repeat("-", 40) . "\n";
}

// 1.5 Revert app.php
$appPhpPath = $basePath . '/bootstrap/app.php';
if (file_exists($appPhpPath)) {
    $appPhp = file_get_contents($appPhpPath);
    if (strpos($appPhp, "apiPrefix") !== false) {
        $appPhp = preg_replace("/\s*apiPrefix:\s*'',/", "", $appPhp);
        file_put_contents($appPhpPath, $appPhp);
        echo "Successfully reverted bootstrap/app.php!\n";
    }
}
echo str_repeat("-", 40) . "\n";

echo "BVA ERP SYSTEM SETUP 99\n";
echo "=======================\n\n";

// 2. Clear Caches
runArtisan('optimize:clear');

// 3. Cache Config and Routes
runArtisan('config:cache');
runArtisan('route:cache');

echo "\nSetup Complete.\n";
