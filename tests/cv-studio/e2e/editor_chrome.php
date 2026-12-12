<?php
/**
 * Banc d'essai (mode « ?mob=1 » de browser/page.html) : extrait de resources/views/user/cv-editor.php le balisage RÉEL de la
 * barre du haut et de la barre d'outils de l'aperçu, sans base de données. Le test mobile vérifie donc le vrai balisage de la vue,
 * pas une copie qui pourrait diverger.
 * Sortie : JSON {"topbar": "<header…>", "toolbar": "<div class=\"cv-prev-toolbar\">…", "css": règles de base .topbar* / .btn-save-topbar*} ; les balises PHP sont neutralisées.
 */
$src = (string) file_get_contents(dirname(__DIR__, 3) . '/resources/views/user/cv-editor.php');
$clean = static function (string $html): string {
    $html = preg_replace('#<\?php\s*(?:if|elseif|else|endif|foreach|endforeach)\b.*?\?>#s', '', $html);
    $html = preg_replace('#<\?=\s*BASE_PATH\s*\?>#', '', $html);
    $html = preg_replace('#<\?=.*?\?>#s', 'CV sans titre', $html);
    return (string) $html;
};
$ok1 = preg_match('#<header class="topbar">.*?</header>#s', $src, $top);
$ok2 = preg_match('#<div class="cv-prev-toolbar">.*?</div>(?=\s*<div class="cv-prev-header">)#s', $src, $bar);
// Règles de base de la barre du haut (même feuille que la vue) : sans elles le banc n'aurait pas la mise en page de la vraie page.
$ok3 = preg_match('#\.topbar \{.*?(?=\.content\{padding:24px 28px)#s', $src, $css);
if (! $ok1 || ! $ok2 || ! $ok3) { fwrite(STDERR, "balisage introuvable dans cv-editor.php\n"); exit(1); }
echo json_encode(['topbar' => $clean($top[0]), 'toolbar' => $clean($bar[0]), 'css' => $css[0]], JSON_UNESCAPED_UNICODE);
