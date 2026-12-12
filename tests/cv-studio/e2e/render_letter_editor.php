<?php
/**
 * Banc d'essai « éditeur de lettre » : rend le VRAI composant (resources/views/user/partials/letter-editor.php) avec le VRAI moteur de rendu
 * (App\Support\Letter\*) dans une page minimale (sans base de données ni menu réel). Le script de la page est le vrai public/js/letter/letter-editor.js.
 *
 * Usage : php tests/cv-studio/e2e/render_letter_editor.php [scénario]
 *   normal  : lettre complète du propriétaire, 2 CV disponibles
 *   vide    : lettre toute neuve (formulaire vide, aperçu avec repères grisés)
 *   lecture : lettre partagée en lecture seule
 *   edition : lettre partagée avec droit de modification (pas de bouton « Partager »)
 *   xss     : contenu hostile partout (tout doit rester du TEXTE)
 *   long    : texte très long (la feuille déborde sur 2 pages)
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
defined('BASE_PATH') or define('BASE_PATH', '');

use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;

$scn = $argv[1] ?? 'normal';
$content = LetterContent::defaults('fr');
if ($scn !== 'vide' && $scn !== 'sanscv') {
    $content['sender'] = ['prenom' => 'Awa', 'nom' => 'Koné', 'poste' => 'Développeuse web', 'poste_titre' => '1', 'photo' => 'uploads/photos/awa.jpg', 'adresse' => '12 rue des Cocotiers', 'cp' => '01 BP 123', 'ville' => 'Cotonou', 'email' => 'awa.kone@exemple.com', 'telephone' => '+229 97 00 11 22'];
    $content['recipient'] = ['nom' => 'Mme Aïcha Dossou', 'fonction' => 'Responsable des ressources humaines', 'entreprise' => 'Banque Atlantique Bénin', 'adresse' => 'Avenue Jean-Paul II', 'ville' => 'Cotonou'];
    $content['lieu'] = 'Cotonou';
    $content['date'] = '2026-12-07';
    $content['objet'] = 'Candidature au poste de développeuse web';
    $para = "Passionnée par la création d'applications web fiables, je souhaite aujourd'hui rejoindre votre équipe technique.";
    $content['body'] = $scn === 'long' ? implode("\n\n", array_fill(0, 14, $para . ' Mon parcours en développement full-stack m\'a permis de livrer plusieurs plateformes utilisées au quotidien par des milliers de personnes.')) : $para . "\n\nJe serais heureuse de vous exposer ma motivation lors d'un entretien.";
    $content['signature']['text'] = 'Awa Koné';
    $content['pj'] = 'CV';
    $content['ctx'] = ['poste' => 'Développeuse web', 'entreprise' => 'Banque Atlantique Bénin', 'annonce' => ''];
}
if ($scn === 'xss') {
    $content['sender']['nom'] = '<img src=x onerror=window.__xss=1>Awa'; $content['sender']['prenom'] = '"><script>window.__xss=12</script>';
    $content['objet'] = '"><script>window.__xss=2</script>';
    $content['body'] = "<b onmouseover=window.__xss=3>Texte</b>\n\n&lt;script&gt;window.__xss=4&lt;/script&gt;";
    $content['recipient']['entreprise'] = '" autofocus onfocus="window.__xss=5';
    $content['ctx']['poste'] = '</textarea><script>window.__xss=6</script>';
    $content['ctx']['offre'] = '"><script>window.__xss=8</script>';
}
if ($scn === 'offre') {
    $content['ctx']['offre'] = 'Chargé de projet digital';
    $content['body'] = "Je suis **très motivée** par ce poste et *curieuse* de vos projets.";
}
$content = LetterContent::normalize($content, 'fr');
$tpl = in_array($scn, ['vide', 'sanscv'], true) ? 'chrono' : 'classique';
$design = LetterTemplates::design(['accent' => '#173dff', 'font' => 'sans'], $tpl);
$letter = [
    'id' => 77,
    'doc_name' => $scn === 'xss' ? '<img src=x onerror=window.__xss=7>' : 'Lettre — Banque Atlantique',
    'template' => $tpl, 'langue' => 'fr', 'cv_id' => in_array($scn, ['vide', 'sanscv'], true) ? 0 : 31,
    'content' => $content, 'design' => $design,
];
$readOnly = $scn === 'lecture';
$letterAccess = $scn === 'lecture' ? 'view' : ($scn === 'edition' ? 'edit' : 'owner');
$previewHtml = LetterTemplates::render($content, $tpl, $design, 'fr', ['preview' => true]);
$cvChoices = [
    ['id' => 31, 'label' => 'CV Développeuse', 'poste' => 'Développeuse web', 'photo' => 'uploads/photos/awa.jpg', 'updated_at' => '2026-12-07 08:00:00'],
    ['id' => 32, 'label' => 'Awa Koné — Comptable', 'poste' => 'Comptable', 'photo' => '', 'updated_at' => '2026-12-01 10:00:00'],
];
if ($scn === 'sanscv') { $cvChoices = []; }   // compte sans aucun CV
if ($scn === 'xss') { $cvChoices[0]['label'] = '<img src=x onerror=window.__xss=13>'; }
$letterTemplates = LetterTemplates::TEMPLATES;
$letterFonts = LetterTemplates::FONTS;
$letterAccents = LetterTemplates::ACCENTS;
$letterLangs = LetterContent::LANGS;
$signatureFonts = LetterContent::SIGNATURE_FONTS;
$maxBody = LetterContent::MAX_BODY;
$maxAnnonce = LetterContent::MAX_ANNONCE;
$letterTexts = array_map(static fn (string $c) => LetterContent::texts($c), array_combine(array_keys(LetterContent::LANGS), array_keys(LetterContent::LANGS)));

// Mode « real » : rend la VRAIE page (resources/views/user/lettre-editor.php : feuilles de style, scripts, amorçage) puis y injecte, comme le
// middleware InjectLiveScript en production, le moteur PH_LIVE et la couche ph-react. Sert à vérifier la page telle que l'utilisateur la reçoit.
if (($argv[2] ?? '') === 'real') {
    defined('APP_NAME') or define('APP_NAME', 'PortfolioHub');
    app()->instance('session', new \Illuminate\Session\Store('t', new \Illuminate\Session\ArraySessionHandler(10)));
    $html = view('user.lettre-editor', compact('letter', 'previewHtml', 'readOnly', 'letterAccess', 'cvChoices', 'letterTemplates', 'letterFonts', 'letterAccents', 'letterLangs', 'signatureFonts', 'letterTexts', 'maxBody', 'maxAnnonce'))->render();
    $live = (string) file_get_contents($root . '/app/Support/Legacy/ph_live.js');
    $snippet = '<script>window.__PH_AUTH=1;</script><script>' . $live . '</script><script src="/js/ph-react.js" defer></script>';
    $pos = strripos($html, '</body>');
    echo substr($html, 0, $pos) . $snippet . substr($html, $pos);
    exit;
}

$__api = '/api/utilisateur/lettres';
$boot = [
    'id' => 77, 'base' => '', 'readOnly' => $readOnly, 'access' => $letterAccess, 'docName' => $letter['doc_name'],
    'urls' => ['save' => $__api . '/77/save', 'rename' => $__api . '/77/rename', 'preview' => $__api . '/preview', 'generate' => $__api . '/ai/generate', 'offers' => $__api . '/offres', 'offer' => $__api . '/offres/{id}', 'cv' => $__api . '/cv/{id}', 'photo' => $__api . '/photo', 'list' => '/__letterlist?s=normal', 'sample' => '/utilisateur/lettres/modele/'],
    'init' => ['template' => $tpl, 'langue' => 'fr', 'cv_id' => $letter['cv_id'], 'design' => $design],
    'templates' => array_map(static fn ($t) => ['name' => (string) $t['name'], 'accent' => (string) $t['accent'], 'font' => (string) $t['font']], $letterTemplates),
    'langs' => $letterLangs,
    'texts' => $letterTexts,
    'maxBody' => $maxBody,
];

ob_start();
include $root . '/resources/views/user/partials/letter-editor.php';
$editor = ob_get_clean();
ob_start();
include $root . '/resources/views/user/partials/share-modal.php';
$modal = ob_get_clean();
?><!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>Banc d'essai — Éditeur de lettre</title>
<link rel="stylesheet" href="/css/ph-buttons.css"><link rel="stylesheet" href="/css/ph-toast.css"><link rel="stylesheet" href="/css/cv-list.css"><link rel="stylesheet" href="/css/letter-editor.css">
</head>
<body class="cv-page lt-editor-page">
<?= $editor ?>
<?php if ($letterAccess === 'owner') { echo $modal; } ?>
<div id="toast" role="status" aria-live="polite"><span id="toastMsg"></span></div>
<script>window.PH_LETTER = <?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<script src="/js/ph-toast.js"></script><?php if ($letterAccess === 'owner') { ?><script src="/js/share-modal.js"></script><?php } ?><script src="/js/letter/letter-editor.js"></script>
</body></html>
