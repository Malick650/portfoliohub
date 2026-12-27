<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Site tout juste déposé : lire des milliers de fichiers pour la première fois peut dépasser 30 s (D-095). Plus de temps, jusqu'au premier démarrage réussi.
$demarre = __DIR__.'/../storage/framework/demarre';
$premiere = ! is_file($demarre);
if ($premiere) {
    @set_time_limit(300);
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

if ($premiere && http_response_code() < 500) {
    @touch($demarre);
}
