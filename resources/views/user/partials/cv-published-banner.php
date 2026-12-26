<?php
/**
 * Bandeau « Votre CV est enregistré ! — Voir en ligne → » (haut de la page d'un CV publié).
 *
 *   Entrées  : $pfSlug (string) lien public du CV, généré par le serveur · constante BASE_PATH
 *   Inclus par : resources/views/user/cv-editor.php, seulement si le CV existe ET est publié.
 *   Styles   : public/css/cv-studio.css § 19 (classes .cvpub-*). Ordinateur, tablette et téléphone.
 *   Textes   : « Votre CV est enregistré ! » et « Voir en ligne → » sont dans config/cv_studio_ui.php (traduits avec le reste de l'interface).
 *
 * Le bouton ouvre le CV public dans la fenêtre d'aperçu de la page (openInlinePreview). L'adresse affichée est le lien réel,
 * sans « https:// » ; elle est échappée, et passée au JavaScript par json_encode (jamais collée telle quelle dans un script).
 */
$__slug = (string) ($pfSlug ?? '');
if ($__slug === '') {
    return;
}
$__href = BASE_PATH . '/cv/' . rawurlencode($__slug);
$__origin = rtrim((string) (function_exists('request') ? request()->getSchemeAndHttpHost() : ''), '/');
$__shown = (string) preg_replace('#^https?://#i', '', $__origin . $__href);
$__js = htmlspecialchars('openInlinePreview(' . json_encode($__href, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ", 'Voir mon CV en ligne')", ENT_QUOTES, 'UTF-8');
?>
<div class="cvpub" role="status">
 <span class="cvpub-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" focusable="false"><polyline points="20 6 9 17 4 12"/></svg></span>
 <div class="cvpub-txt">
  <strong class="cvpub-title">Votre CV est enregistré !</strong>
  <span class="cvpub-url" dir="ltr" title="<?= htmlspecialchars($__shown, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($__shown, ENT_QUOTES, 'UTF-8') ?></span>
 </div>
 <button type="button" class="phb phb--primary phb--sm cvpub-go" onclick="<?= $__js ?>">Voir en ligne →</button>
</div>
