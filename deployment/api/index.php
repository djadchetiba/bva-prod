<?php

/**
 * PRODUCTION ENTRY POINT - BVA ERP
 * --------------------------------
 * This file forces the detection of Authorization headers
 * which are often stripped by shared hosting providers.
 */

if (isset($_SERVER['HTTP_X_AUTHORIZATION'])) {
    $_SERVER['HTTP_AUTHORIZATION'] = $_SERVER['HTTP_X_AUTHORIZATION'];
} elseif (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
    $_SERVER['HTTP_AUTHORIZATION'] = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
} elseif (isset($_SERVER['REDIRECT_HTTP_X_AUTHORIZATION'])) {
    $_SERVER['HTTP_AUTHORIZATION'] = $_SERVER['REDIRECT_HTTP_X_AUTHORIZATION'];
}

// FIX: Force Laravel to think it is running from the root domain.
// This prevents Laravel from stripping the `/api` folder name from the URL,
// meaning `/api/auth/login` will match exactly with the registered routes!
$_SERVER['SCRIPT_NAME'] = '/index.php';

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Register the Composer autoloader...
require __DIR__.'/../../laravel/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../../laravel/bootstrap/app.php';

$app->handleRequest(Request::capture());
