<?php
/**
 * Pages de connexion et d'inscription : trois vrais modèles du site en éventail (D-105), à la place des anciennes photos qui portaient
 * l'ancien nom. $evTel = true : version téléphone, sous le titre, avant le formulaire. Dessin des modèles : public/js/ph-vrai.js.
 */
$evB = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$evV = static fn (string $f) => $evB . $f . '?v=' . (int) @filemtime(public_path(ltrim($f, '/')));
if (empty($evFait)): $evFait = true; ?>
<link rel="stylesheet" href="<?= $evV('/css/ph-vrai.css') ?>">
<style>
.ev{position:relative;z-index:1;flex:1;min-height:min(46vw,27.5rem);margin:0 auto;width:100%;max-width:40rem}
.ev .vrai{position:absolute;top:6%;left:29%;width:42%;border-radius:.625rem;box-shadow:0 0 0 1px rgba(255,255,255,.5),0 26px 60px rgba(5,14,92,.45);animation:evOuvre .9s cubic-bezier(.22,1,.36,1) backwards}
.ev .vrai:nth-child(1){transform:translateX(-62%) rotate(-8deg);animation-delay:.15s}
.ev .vrai:nth-child(2){transform:translateX(62%) rotate(8deg);animation-delay:.25s}
.ev .vrai:nth-child(3){top:0;z-index:1}
@keyframes evOuvre{from{opacity:0;transform:translateY(60px) scale(.9)}}
.ev-tel{display:none}
@media(max-width:860px){.ev-tel{display:block;position:relative;height:clamp(11.875rem,54vw,21.25rem);margin-bottom:1.625rem;border-radius:.875rem;overflow:hidden;background:#1534d6}.ev-tel .ev{position:absolute;inset:1.375rem 0 auto;height:100%;max-width:32.5rem}}
@media(prefers-reduced-motion:reduce){.ev .vrai{animation:none}}
</style>
<script src="<?= $evV('/js/ph-vrai.js') ?>" defer></script>
<?php endif;
if (! empty($evTel)): ?><div class="ev-tel"><?php endif; ?>
<div class="ev" aria-hidden="true"><?php foreach (['lettre-bandeau' => ['lettre', 'bandeau'], 'cv-classique' => ['cv', 'cvclassique'], 'cv-moderne' => ['cv', 'cvmoderne']] as $evF => [$evT, $evM]): ?><span class="vrai" data-vrai="<?= $evB . \App\Services\Seo\Galerie::vrai($evT, $evM) ?>" data-l="794"><img src="<?= $evV("/img/galerie/$evF.webp") ?>" alt=""></span><?php endforeach; ?></div>
<?php if (! empty($evTel)): ?></div><?php endif; ?>
