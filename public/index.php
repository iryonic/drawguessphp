<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Normalize SCRIPT_NAME when served from a subdirectory via parent .htaccess rewrite into public/
if (isset($_SERVER['SCRIPT_NAME'], $_SERVER['REQUEST_URI']) && str_ends_with($_SERVER['SCRIPT_NAME'], '/public/index.php')) {
    $parentBase = substr($_SERVER['SCRIPT_NAME'], 0, -strlen('/public/index.php'));
    $requestUri = $_SERVER['REQUEST_URI'];

    if ($parentBase !== '' && str_starts_with($requestUri, $parentBase) && ! str_starts_with($requestUri, $parentBase.'/public')) {
        $_SERVER['SCRIPT_NAME'] = $parentBase.'/index.php';
        $_SERVER['PHP_SELF'] = $parentBase.'/index.php';
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
