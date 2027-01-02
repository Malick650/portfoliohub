<?php
/**
 * D-071 — Retour de Moneroo pour un paiement lancé depuis l'application installée. Page PUBLIQUE : le téléphone peut l'ouvrir dans son
 * navigateur, où la personne n'est pas connectée. Elle ne confirme rien et ne montre aucune donnée : l'application, elle, vérifie
 * auprès du serveur (qui interroge Moneroo).
 *  - ouverte DANS l'application : elle continue aussitôt vers la page du paiement ;
 *  - ouverte dans le navigateur : elle prévient l'application et propose d'y revenir.
 * Variable : $suite (adresse interne de la page du paiement).
 */
$__h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Retour à l'application</title>
<link rel="stylesheet" href="/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:1.5rem;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;background:#f6f7fb;color:#101828}
main{width:100%;max-width:23.75rem;text-align:center}
img{width:4rem;height:4rem;border-radius:1rem;margin-bottom:1.125rem}
h1{font-size:1.2rem;font-weight:600;margin:0 0 .5rem}
p{font-size:.95rem;color:#475467;line-height:1.55;margin:0 0 1.375rem}
a{display:block;padding:.875rem 1.125rem;border-radius:.75rem;font-weight:600;font-size:.95rem;text-decoration:none}
.fort{background:#173dff;color:#fff}
.autre{margin-top:.5rem;color:#475467}
[hidden]{display:none!important}
@media (prefers-color-scheme:dark){body{background:#12141a;color:#eef0f5}p,.autre{color:#a3a9b8}}
</style>
</head>
<body>
<main hidden>
  <img src="<?= htmlspecialchars(\App\Services\Marque::url('icone-192.png')) ?>" alt="">
  <h1>Revenez dans l'application</h1>
  <p id="aide"><?= htmlspecialchars(\App\Models\Setting::platformName()) ?> vérifie votre paiement et affiche le résultat dans l'application.</p>
  <a class="fort" id="ouvrir" href="<?= $__h($suite) ?>">Ouvrir l'application</a>
  <a class="autre" href="<?= $__h($suite) ?>">Continuer dans ce navigateur</a>
</main>
<script>
(function () {
  var suite = <?= json_encode($suite, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>, ua = navigator.userAgent || '';
  if (navigator.standalone === true || (window.matchMedia && matchMedia('(display-mode: standalone), (display-mode: minimal-ui)').matches)) { location.replace(suite); return; }
  document.querySelector('main').hidden = false;
  try { new BroadcastChannel('ph-paiement').postMessage({ type: 'ph-paiement-retour-app' }); } catch (e) {}
  var ouvrir = document.getElementById('ouvrir'), aide = document.getElementById('aide');
  if (/Android/.test(ua)) {
    // Android remet l'adresse à l'application installée ; sans application, le navigateur continue.
    ouvrir.href = 'intent://' + location.host + suite + '#Intent;scheme=https;action=android.intent.action.VIEW;S.browser_fallback_url=' + encodeURIComponent(location.origin + suite) + ';end';
  } else if (/iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1)) {
    // Apple ne permet à aucun site d'ouvrir une application web installée.
    ouvrir.hidden = true;
    aide.textContent = 'Touchez « OK » ou « Terminé » en haut de l\'écran, ou rouvrez l\'application depuis votre écran d\'accueil : le résultat du paiement s\'y affiche.';
  }
})();
</script>
</body>
</html>
