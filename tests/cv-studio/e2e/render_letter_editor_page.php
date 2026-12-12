<?php
/**
 * Banc d'essai « page complète » de l'éditeur de lettre : rend la VRAIE vue resources/views/user/lettre-editor.php (menu latéral, barre du haut,
 * éditeur, fenêtre « Partager ») avec des données de démonstration, sans base de données. Usage : php render_letter_editor_page.php [owner|edit|view]
 * Sert aux tests PHP (menu actif, jeton CSRF, adresses de l'API) ; le comportement navigateur est testé avec render_letter_editor.php.
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Support\Letter\LetterContent; use App\Support\Letter\LetterTemplates;
$content = LetterContent::defaults('fr'); $design = LetterTemplates::design([], 'classique');
$letter = ['id' => 5, 'doc_name' => 'Ma lettre', 'template' => 'classique', 'langue' => 'fr', 'cv_id' => 0, 'content' => $content, 'design' => $design];
$data = [
 'user_name' => 'Awa Koné', 'user_email' => 'a@x.com', 'user_prenom' => 'Awa', 'user_avatar_url' => '', 'initials' => 'AK', 'user_plan_id' => 1, 'user_plan_name' => 'Gratuit', 'user_plan_prix' => 0, 'user_plan_display' => 'GRATUIT', 'is_premium_user' => false, 'premium_plan_nom' => 'Premium', 'jours_restants' => 0, 'duree_jours' => 30, 'nb_portfolios_max' => 1, 'nb_tentatives_modification' => 3, 'prix_creation_portfolio' => 0, 'devise_pf' => 'FCFA', 'dynamicAppName' => 'MaPlateforme', 'publicBaseUrl' => 'http://x', 'mediaBaseUrl' => '/', 'nb_notifs_unread' => 0, 'nb_support_unread' => 0,
 'letter' => $letter, 'previewHtml' => LetterTemplates::render($content, 'classique', $design, 'fr', ['preview' => true]),
 'letterTexts' => array_map(static fn (string $c) => LetterContent::texts($c), array_combine(array_keys(LetterContent::LANGS), array_keys(LetterContent::LANGS))),
 'letterAccess' => $argv[1] ?? 'owner', 'readOnly' => ($argv[1] ?? 'owner') === 'view', 'cvChoices' => [], 'letterTemplates' => LetterTemplates::TEMPLATES, 'letterFonts' => LetterTemplates::FONTS, 'letterAccents' => LetterTemplates::ACCENTS, 'letterLangs' => LetterContent::LANGS, 'signatureFonts' => LetterContent::SIGNATURE_FONTS, 'maxBody' => LetterContent::MAX_BODY, 'maxAnnonce' => LetterContent::MAX_ANNONCE,
];
echo view('user.lettre-editor', $data)->render();
