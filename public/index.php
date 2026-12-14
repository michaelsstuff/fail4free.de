<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

// Lokal ist __DIR__ bereits public/ (Default). Nach dem Deploy-Split liegt
// diese Datei in public_html/, während der Rest der App in ../laravel/ liegt
// — ohne diese Zeile würde Laravel Assets/Vite-Manifest unter laravel/public/
// suchen, das in diesem Layout gar nicht existiert.
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
