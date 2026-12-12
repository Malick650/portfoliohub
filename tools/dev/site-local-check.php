<?php
/**
 * Contrôle utilisé par site-local.ps1 avant de démarrer le site local : affiche « hôte|base|mailer » de la configuration chargée.
 * Le site ne démarre que si c'est exactement « 127.0.0.1|portfoliohub_local|log » (jamais la base de production).
 */
$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$d = config('database.default');
echo config("database.connections.$d.host"), '|', config("database.connections.$d.database"), '|', config('mail.default');
