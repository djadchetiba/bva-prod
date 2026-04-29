<?php
$requestUri = '/api/auth/login';
$scriptName = '/index.php'; // spoofed
$basePath = '';

// Laravel's path evaluation logic:
// It uses Symfony's Request::prepareRequestUri() and preparePathInfo()
require 'vendor/autoload.php';
use Symfony\Component\HttpFoundation\Request;

$server = [
    'REQUEST_URI' => $requestUri,
    'SCRIPT_NAME' => $scriptName,
    'SCRIPT_FILENAME' => '/var/www/public/index.php',
];
$request = new Request([], [], [], [], [], $server);
echo "Path Info: " . $request->getPathInfo() . "\n";
