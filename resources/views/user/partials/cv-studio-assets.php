<?php
/**
 * CV STUDIO — chargement des scripts de l'éditeur de CV (ordinateur ET mobile : le code est inactif sans aperçu).
 *
 * Variables attendues (fournies par resources/views/user/cv-editor.php) :
 *   $cvId, $pf (ligne du CV), $cvTemplates, $userCvTemplateIds
 *
 * L'ORDRE des scripts est important : chaque module peut dépendre de ceux qui le précèdent
 * (voir l'en-tête de public/js/cv-studio/studio.core.js). Pour ajouter un module : l'ajouter à $modules.
 */
$__studioBoot = \App\Support\Cv\CvStudioBoot::build((int) $cvId, (array) ($pf ?? []), (array) $cvTemplates, (array) $userCvTemplateIds, defined('BASE_PATH') ? (string) BASE_PATH : '');
// Photo de profil du compte (onglet « Profil » de la fenêtre Photo) : simple adresse, vérifiée côté navigateur (même origine).
$__studioBoot['profilePhoto'] = isset($user_avatar_url) && is_string($user_avatar_url) ? $user_avatar_url : '';
$__modules = ['core', 'list', 'form', 'design', 'dialog', 'preview', 'secopts', 'sections', 'placement', 'target', 'sectionmenu', 'richtext', 'ai', 'extras', 'importer', 'photo', 'savedialog', 'history', 'autosave', 'download', 'toolbar', 'topbar', 'mobile', 'i18n'];   // autosave + download : lot B (D-036)
$__v = static fn (string $f): string => (string) @filemtime(public_path($f));
$__base = defined('BASE_PATH') ? rtrim((string) BASE_PATH, '/') : '';
?>
<script>window.CV_STUDIO_BOOT = <?= json_encode($__studioBoot, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;</script>
<script src="<?= $__base ?>/js/ph-adapter-cv.js?v=<?= $__v('js/ph-adapter-cv.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-editeurs.js?v=<?= $__v('js/ph-editeurs.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-apercu-garde.js?v=<?= $__v('js/ph-apercu-garde.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-choix.js?v=<?= $__v('js/ph-choix.js') ?>"></script>
<script src="<?= $__base ?>/js/ph-pdf.js?v=<?= $__v('js/ph-pdf.js') ?>"></script>
<?php foreach ($__modules as $__m): $__f = "js/cv-studio/studio.$__m.js"; if (! is_file(public_path($__f))) { continue; } ?>
<script src="<?= $__base ?>/<?= $__f ?>?v=<?= $__v($__f) ?>"></script>
<?php endforeach; ?>
