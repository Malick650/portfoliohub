<?php
/**
 * Écrit sur la sortie standard la réponse de l'API « dictionnaire de l'interface » (CvAiController::ui) pour la langue passée en argument :
 *   php tests/cv-studio/e2e/ui_dict.php ru   →   {"success":true,"lang":"ru","dict":{"Enregistrer":"Сохранить", …}}
 * Sert au banc d'essai navigateur (page.html ?i18n=1) : le dictionnaire est le VRAI (config + resources/cv-i18n), pas une copie.
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$code = App\Support\Cv\CvI18n::normalize((string) ($argv[1] ?? ''));
if ($code === null) {
    echo json_encode(['success' => false, 'error' => 'Langue inconnue.']);
    exit(0);
}
echo json_encode(['success' => true, 'lang' => $code, 'dict' => App\Support\Cv\CvI18n::ui($code) ?: new stdClass()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
