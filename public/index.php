<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Site tout juste déposé : lire des milliers de fichiers pour la première fois peut dépasser 30 s (D-095). Plus de temps, jusqu'au premier démarrage réussi.
$demarre = __DIR__.'/../storage/framework/demarre';
$premiere = ! is_file($demarre);
if ($premiere) {
    @set_time_limit(300);
    // Certains hébergeurs coupent une page muette après 40 s : une page d'attente répond aussitôt et prépare le site derrière (D-096).
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && ! isset($_GET['ph_demarre']) && is_writable(dirname($demarre))) {
        http_response_code(503);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        header('Retry-After: 30');
        readfile(__DIR__.'/../resources/demarrage.html');
        exit;
    }
    @ignore_user_abort(true);   // l'hébergeur ou le visiteur coupe : la préparation va quand même au bout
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
