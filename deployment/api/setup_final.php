<?php
/**
 * SETUP SCRIPT - BVA ERP
 */
header('Content-Type: text/plain');

$phpPath = '/usr/local/bin/ea-php85'; // Force PHP 8.5
$basePath = realpath(__DIR__ . '/../../laravel');
$publicPath = realpath(__DIR__ . '/../../public_html');

function runArtisan($command) {
    global $phpPath, $basePath;
    $cmd = "$phpPath $basePath/artisan $command 2>&1";
    echo "Running: $cmd\n";
    $output = shell_exec($cmd);
    echo $output . "\n" . str_repeat("-", 40) . "\n";
}

echo "BVA ERP SYSTEM SETUP\n";
echo "====================\n\n";

// 0. Ensure directories exist and are writable
echo "Checking and creating required directories...\n";
$dirs = [
    $basePath . '/bootstrap/cache',
    $basePath . '/storage',
    $basePath . '/storage/app',
    $basePath . '/storage/app/public',
    $basePath . '/storage/framework',
    $basePath . '/storage/framework/cache',
    $basePath . '/storage/framework/cache/data',
    $basePath . '/storage/framework/sessions',
    $basePath . '/storage/framework/views',
    $basePath . '/storage/logs',
];

foreach ($dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0775, true);
        echo "Created: $dir\n";
    } else {
        chmod($dir, 0775);
    }
}
echo str_repeat("-", 40) . "\n";

// 0.5 Force Nuke Old Cache Files
echo "Nuking old Laravel cache files...\n";
$cacheFiles = [
    $basePath . '/bootstrap/cache/config.php',
    $basePath . '/bootstrap/cache/routes-v7.php',
    $basePath . '/bootstrap/cache/packages.php',
    $basePath . '/bootstrap/cache/services.php',
];

foreach ($cacheFiles as $file) {
    if (file_exists($file)) {
        unlink($file);
        echo "Deleted: " . basename($file) . "\n";
    }
}
echo str_repeat("-", 40) . "\n";

// 1. Manual Storage Link (cPanel specific)
echo "Setting up storage link...\n";
$target = $basePath . '/storage/app/public';
$link = $publicPath . '/storage';

if (file_exists($link)) {
    echo "Storage link already exists.\n";
} else {
    if (symlink($target, $link)) {
        echo "Storage link created successfully at: $link\n";
    } else {
        echo "Failed to create storage link. Check permissions.\n";
    }
}
echo str_repeat("-", 40) . "\n";

// 1.5 Force Patch app.php
echo "Patching bootstrap/app.php to fix routing...\n";
$appPhpPath = $basePath . '/bootstrap/app.php';
if (file_exists($appPhpPath)) {
    $appPhp = file_get_contents($appPhpPath);
    if (strpos($appPhp, "apiPrefix") !== false) {
        $appPhp = preg_replace("/\s*apiPrefix:\s*'',/", "", $appPhp);
        file_put_contents($appPhpPath, $appPhp);
        echo "Successfully un-patched bootstrap/app.php!\n";
    } else {
        echo "bootstrap/app.php is already normal.\n";
    }
}
// 1.6 Clear OPcache
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "OPcache cleared!\n";
}
echo str_repeat("-", 40) . "\n";

// 2. Clear Caches
runArtisan('optimize:clear');

// 3. Run Migrations
runArtisan('migrate --force');

// 4. Cache Config for Speed
runArtisan('config:cache');
runArtisan('route:cache');

echo "\nSetup Complete. Please visit seed.php to create the admin user.\n";
