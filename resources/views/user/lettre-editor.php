<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<?php /* « $__ver » et non « $__v » : le composant partials/letter-editor.php redéfinit cette variable pour lire un champ du formulaire ; avec ce nom, tous les ?v= des scripts
   placés après le composant sortaient VIDES, le navigateur gardait donc un ancien script en cache après chaque mise à jour. */ ?>
<?php $__base = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/'); $__e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); $__ver = static fn (string $f): int => (int) @filemtime(public_path($f)); ?>
<title><?= $__e($letter['doc_name']) ?> – Lettre de motivation – <?= $__e($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= $__base ?>/css/ph-typography.css?v=<?= $__ver('css/ph-typography.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-buttons.css?v=<?= $__ver('css/ph-buttons.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-toast.css?v=<?= $__ver('css/ph-toast.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/cv-list.css?v=<?= $__ver('css/cv-list.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/letter-editor.css?v=<?= $__ver('css/letter-editor.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/signature-pad.css?v=<?= $__ver('css/signature-pad.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/letter-toolbar.css?v=<?= $__ver('css/letter-toolbar.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-uniform.css?v=<?= $__ver('css/ph-uniform.css') ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-taille-formulaires.css?v=<?= (int) @filemtime(public_path('css/ph-taille-formulaires.css')) ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-sidebar.css?v=<?= $__ver('css/ph-sidebar.css') ?>">
<link rel="stylesheet" href="<?= $__base ?>/css/ph-editeurs.css?v=<?= $__ver('css/ph-editeurs.css') ?>">
<?= \App\Support\Ui\Theme::head() ?>
<link rel="preload" as="font" type="font/woff2" crossorigin href="<?= $__base ?>/fonts/signature/dancing-script.woff2">
<style>
@font-face{font-family:'Dancing Script';font-weight:100 900;font-display:swap;src:url(<?= $__base ?>/fonts/signature/dancing-script.woff2) format('woff2')}
@font-face{font-family:'Great Vibes';font-weight:100 900;font-display:swap;src:url(<?= $__base ?>/fonts/signature/great-vibes.woff2) format('woff2')}
@font-face{font-family:'Kaushan Script';font-weight:100 900;font-display:swap;src:url(<?= $__base ?>/fonts/signature/kaushan-script.woff2) format('woff2')}
</style>
<!-- D-060 : champs qui s'agrandissent quand le texte dépasse la largeur -->
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-champ-auto.css?v=<?= (int) @filemtime(public_path('css/ph-champ-auto.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-champ-auto.js?v=<?= (int) @filemtime(public_path('js/ph-champ-auto.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-popups.css?v=<?= @filemtime(public_path('css/ph-popups.css')) ?>">
</head>
<body class="cv-page lt-editor-page">
<?php
/**
 * ESPACE UTILISATEUR — Éditeur de lettre de motivation (plein écran, comme l'éditeur de CV : pas de menu latéral ; « ← Lettres » ramène à la liste).
 *
 * Contrôleur : App\Http\Controllers\User\LetterController@edit
 * Variables  : $letter, $previewHtml, $readOnly, $letterAccess, $cvChoices, $letterTemplates, $letterFonts, $letterAccents,
 *              $letterLangs, $signatureFonts, $letterTexts, $maxBody, $maxAnnonce.
 * Composants : partials/letter-editor.php (barre, formulaire, feuille) · partials/share-modal.php (propriétaire) · public/js/letter/letter-editor.js · docs/LETTRES.md
 */
$__api = $__base . '/api/utilisateur/lettres';
$__d = (array) $letter['design'];
$__boot = [
    'id' => (int) $letter['id'],
    'base' => $__base,
    'readOnly' => ! empty($readOnly),
    'brouillon' => ! empty($brouillon),   // au-delà de la formule : pas de téléchargement (D-074)
    'filigrane' => ! empty($filigrane),   // formule gratuite : mention « BROUILLON » (D-069)
    'access' => (string) ($letterAccess ?? 'owner'),
    'docName' => (string) $letter['doc_name'],
    'urls' => [
        'save' => $__api . '/' . (int) $letter['id'] . '/save',
        'rename' => $__api . '/' . (int) $letter['id'] . '/rename',
        'preview' => $__api . '/preview',
        'generate' => $__api . '/ai/generate',
        'translate' => $__api . '/ai/translate',
        'offers' => $__api . '/offres',
        'offer' => $__api . '/offres/{id}',
        'offerList' => $__base . '/api/utilisateur/cv/offres',
        'offerImport' => $__base . '/api/utilisateur/cv/offre-import',
        'cv' => $__api . '/cv/{id}',
        'photo' => $__api . '/photo',
            'cvImport' => $__api . '/cv-import',
            'rewrite' => $__api . '/ai/rewrite',
        'list' => $__base . '/utilisateur/lettres',
        'sample' => $__base . '/utilisateur/lettres/modele/',
    ],
    'init' => [
        'template' => (string) $letter['template'],
        'langue' => (string) $letter['langue'],
        'cv_id' => (int) $letter['cv_id'],
        'design' => [
            'accent' => (string) ($__d['accent'] ?? ''), 'font' => (string) ($__d['font'] ?? ''), 'lh' => (float) ($__d['lh'] ?? 1.5),
            'margin' => (string) ($__d['margin'] ?? 'm'), 'align' => (string) ($__d['align'] ?? 'left'), 'page' => (string) ($__d['page'] ?? 'a4'),
        ],
    ],
    'templates' => array_map(static fn ($t) => ['name' => (string) $t['name'], 'accent' => (string) $t['accent'], 'font' => (string) $t['font']], (array) $letterTemplates),
    'langs' => (array) $letterLangs,
    'texts' => (array) ($letterTexts ?? []),
    'maxBody' => (int) ($maxBody ?? 6000),
];
?>

<?php include resource_path('views/user/partials/letter-editor.php'); ?>

<?php if (($letterAccess ?? 'owner') === 'owner') { include resource_path('views/user/partials/share-modal.php'); } ?>
<div id="toast" role="status" aria-live="polite"><span id="toastMsg"></span></div>

<script>window.PH_LETTER = <?= json_encode($__boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;</script>
<script src="<?= $__base ?>/js/ph-toast.js?v=<?= $__ver('js/ph-toast.js') ?>"></script>
<?php if (($letterAccess ?? 'owner') === 'owner'): ?><script src="<?= $__base ?>/js/share-modal.js?v=<?= $__ver('js/share-modal.js') ?>"></script><?php endif; ?>
<script>
/* Filet de sécurité : si le script de l'éditeur n'a pas démarré après 2,5 s (fichier introuvable, ancien fichier gardé en cache, erreur de script),
   on le dit clairement avec la cause, et les rubriques restent dépliables pour que le formulaire ne soit jamais « mort ». */
(function () {
  var errs = [];
  window.addEventListener('error', function (e) { errs.push((e.message || 'erreur') + (e.filename ? ' (' + String(e.filename).split('/').pop().split('?')[0] + ':' + (e.lineno || 0) + ')' : '')); });
  setTimeout(function () {
    var root = document.getElementById('leRoot');
    if (!root || window.__leReady) { return; }
    var box = document.createElement('div');
    box.className = 'le-boot-err'; box.setAttribute('role', 'alert');
    var t = document.createElement('strong'); t.textContent = 'L’éditeur ne s’est pas chargé correctement. ';
    var s = document.createElement('span'); s.textContent = 'Rechargez la page en vidant le cache (Ctrl + Maj + R, ou « Actualiser » deux fois sur téléphone). Si le message revient, transmettez-le au support : ' + (errs[0] || 'fichier de l’éditeur introuvable ou ancien') + '.';
    box.appendChild(t); box.appendChild(s); root.insertBefore(box, root.firstChild);
    if (window.__leSecBound) { return; }
    var heads = root.querySelectorAll('.le-sec-h');
    Array.prototype.forEach.call(heads, function (h) {
      h.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('.le-sec-more')) { return; }
        var sec = h.parentNode, body = document.getElementById('leB-' + sec.getAttribute('data-sec')), open = !sec.classList.contains('is-open');
        sec.classList.toggle('is-open', open); if (body) { body.hidden = !open; }
      });
    });
  }, 2500);
})();
</script>
<?php /* Menu du bas sur téléphone (le même que sur les autres pages) ; la barre latérale reste masquée dans l’éditeur. */ $ph_nav_active = 'lettre'; include resource_path('views/user/partials/sidebar.php'); ?>
<script src="<?= $__base ?>/js/signature-pad.js?v=<?= $__ver('js/signature-pad.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-editeurs.js?v=<?= $__ver('js/ph-editeurs.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-apercu-garde.js?v=<?= $__ver('js/ph-apercu-garde.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-choix.js?v=<?= $__ver('js/ph-choix.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-pdf.js?v=<?= $__ver('js/ph-pdf.js') ?>"></script>
<link rel="stylesheet" href="<?= $__base ?>/css/ph-progression.css?v=<?= @filemtime(public_path('css/ph-progression.css')) ?>">
<script src="<?= $__base ?>/js/ph-progression.js?v=<?= @filemtime(public_path('js/ph-progression.js')) ?>"></script>
<script src="<?= $__base ?>/js/letter/letter-editor.js?v=<?= $__ver('js/letter/letter-editor.js') ?>"></script>
<!-- Après letter-editor.js : la barre lit window.PHLetter, exposé par l'éditeur -->
<script src="<?= $__base ?>/js/letter/letter-toolbar.js?v=<?= $__ver('js/letter/letter-toolbar.js') ?>"></script>
<?php if (\App\Support\Visiteur::enabled() && \App\Support\Visiteur::is(auth()->user())): ?>
<!-- Compte visiteur (D-040) : cette page plein écran n'a pas le menu, on charge ici le bandeau et la fenêtre « Créez votre compte » -->
<link rel="stylesheet" href="<?= $__base ?>/css/ph-guest.css?v=<?= $__ver('css/ph-guest.css') ?>">
<script>window.PH_GUEST = { base: <?= json_encode($__base) ?> };</script>
<script src="<?= $__base ?>/js/ph-guest.js?v=<?= $__ver('js/ph-guest.js') ?>" defer></script>
<?php endif; ?>
</body>
</html>
