<?php
/**
 * Écrit sur la sortie standard les « options » que le serveur donne à CV Studio (polices, tailles, espacements, fonds, palettes, langues…),
 * telles que CvStudioBoot les fabrique. Sert au banc d'essai navigateur (page.html ?tb=1) : la barre d'outils réelle en a besoin pour s'ouvrir.
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$m = new ReflectionMethod(App\Support\Cv\CvStudioBoot::class, 'options');
$m->setAccessible(true);
echo json_encode($m->invoke(null), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
