<?php
/**
 * D-059 — Fin du paiement DANS la fenêtre Moneroo (ordinateur) : Moneroo renvoie la fenêtre ici.
 * Cette page légère ne valide rien elle-même : elle prévient la page de paiement restée ouverte (même site uniquement),
 * qui interroge alors le serveur (le serveur interroge Moneroo), puis se ferme. Sans page de départ ouverte,
 * elle renvoie vers la page de paiement, qui vérifiera et ramènera le client là où il était.
 * Variables : $ref (référence Moneroo, caractères sûrs uniquement), $pageUrl (adresse interne).
 */
$__ref = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($ref ?? ''));
$__page = (string) ($pageUrl ?? '/utilisateur/transactions');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Paiement terminé</title>
<style>
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;background:#f6f7fb;color:#101828}
main{max-width:22.5rem;padding:2rem 1.5rem;text-align:center}
h1{font-size:1.15rem;font-weight:600;margin:0 0 .5rem}
p{font-size:.9rem;color:#475467;line-height:1.5;margin:0 0 1.25rem}
a{display:inline-block;padding:.625rem 1.125rem;border-radius:.625rem;background:#173dff;color:#fff;text-decoration:none;font-weight:600;font-size:.88rem}
.spin{width:1.75rem;height:1.75rem;margin:0 auto 1rem;border:3px solid #d0d5dd;border-top-color:#173dff;border-radius:50%;animation:t .8s linear infinite}
@keyframes t{to{transform:rotate(360deg)}}
</style>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css">
</head>
<body>
<main>
  <div class="spin" aria-hidden="true"></div>
  <h1>Paiement terminé</h1>
  <p id="phFinMsg">Retour à votre page de paiement…</p>
  <a id="phFinLien" href="<?= htmlspecialchars($__page . (str_contains($__page, '?') ? '&' : '?') . 'payment_return=1&paymentId=' . rawurlencode($__ref)) ?>">Continuer</a>
</main>
<script>
(function () {
  var ref = <?= json_encode($__ref) ?>, lien = document.getElementById('phFinLien').href, recu = false;
  var msg = { type: 'ph-paiement-fin', ref: ref };
  var bc = null;
  try {
    bc = new BroadcastChannel('ph-paiement');
    bc.onmessage = function (e) { if (e.data && e.data.type === 'ph-paiement-recu' && e.data.ref === ref) { recu = true; fermer(); } };
    bc.postMessage(msg);
  } catch (e) { bc = null; }
  var opener = null;
  try { opener = window.opener && !window.opener.closed ? window.opener : null; } catch (e) { opener = null; }
  if (opener) {
    try { opener.postMessage(msg, location.origin); recu = true; } catch (e) {}
  }
  function fermer() {
    try { window.close(); } catch (e) {}
    setTimeout(function () { document.getElementById('phFinMsg').textContent = 'Votre page de paiement est à jour : vous pouvez fermer cette fenêtre.'; }, 600);
  }
  if (recu) { setTimeout(fermer, 300); return; }
  // Aucune page de départ ouverte (fermée, autre appareil) : on y retourne dans cette fenêtre.
  setTimeout(function () { if (!recu) { location.replace(lien); } }, 2500);
})();
</script>
</body>
</html>
