<?php /* Popup « Créez votre CV » : page Offres d'emploi, tant que l'utilisateur n'a aucun CV. */
$ojcvBase = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/'); ?>
<style>
.ojcv{position:fixed;inset:0;z-index:10000;display:flex;padding:16px;overflow-y:auto;background:rgba(15,16,40,.55);opacity:0;transition:opacity .2s}
.ojcv[hidden]{display:none}
.ojcv.open{opacity:1}
.ojcv-box{position:relative;margin:auto;width:100%;max-width:440px;background:var(--bg-card);color:var(--text);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);display:grid;overflow:hidden}
.ojcv-art{display:none}
.ojcv-txt{padding:28px 22px 18px;text-align:center}
.ojcv h2{margin:0 0 10px;font-size:1.3rem;line-height:1.3;font-weight:700}
.ojcv p{margin:0 0 10px;font-size:.9rem;line-height:1.55;color:var(--text-2)}
.ojcv .ojcv-plus{font-size:.8125rem;font-weight:600;color:var(--accent-texte, var(--accent));margin-bottom:18px}
.ojcv-btn{display:flex;align-items:center;justify-content:center;min-height:46px;margin-top:8px;padding:10px 16px;border-radius:10px;font-size:.9rem;font-weight:700;border:1px solid var(--accent);color:var(--accent-texte, var(--accent))}
.ojcv-btn.main-cta{background:var(--accent);color:#fff}
.ojcv-btn:hover{filter:brightness(.92)}
.ojcv-later{margin-top:8px;padding:8px 14px;font-size:.8125rem;color:var(--text-3);text-decoration:underline}
.ojcv :focus-visible{outline:3px solid rgba(23,61,255,.45);outline-offset:2px}
html[data-theme="dark"] .ojcv-btn:not(.main-cta),html[data-theme="dark"] .ojcv .ojcv-plus{color:#9fb0ff}
/* Illustration : ordinateur seulement */
@media (min-width:860px){
  .ojcv-box{max-width:780px;grid-template-columns:320px 1fr}
  .ojcv-txt{padding:40px 34px 24px;text-align:left}
  .ojcv h2{margin:0 0 12px;font-size:1.5rem}
  .ojcv-later{display:block;margin:8px auto 0}
  .ojcv-art{display:flex;flex-direction:column;justify-content:center;gap:12px;padding:32px 26px;background:linear-gradient(160deg,#173dff,#0d1f8f)}
  .ojcv-cv,.ojcv-job{background:#fff;border-radius:14px;box-shadow:0 14px 30px rgba(3,8,50,.3)}
  .ojcv-cv{padding:18px;width:82%;transform:rotate(-3deg);margin-bottom:8px}
  .ojcv-job{display:flex;align-items:center;gap:10px;padding:12px}
  .ojcv-job.b{margin-left:30px}
  .ojcv-art i{display:block;height:7px;border-radius:4px;background:#dde2f5;margin-top:8px}
  .ojcv-head{display:flex;gap:10px;align-items:center;margin-bottom:8px}
  .ojcv-av{width:42px;height:42px;border-radius:50%;background:#c3ccff;flex-shrink:0}
  .ojcv-job b{width:30px;height:30px;border-radius:9px;background:#e6e9ff;color:#173dff;display:flex;align-items:center;justify-content:center;flex-shrink:0}
  .ojcv-grow{flex:1}
}
@media (prefers-reduced-motion:reduce){.ojcv{transition:none}}
/* Téléphone : le menu du bas reste visible et utilisable. */
@media(max-width:900px){body:has(#phsBar) .ojcv{z-index:299;bottom:calc(var(--phs-bar-h,64px) + env(safe-area-inset-bottom,0px))}}
</style>
<div class="ojcv" id="ojcv" hidden>
  <div class="ojcv-box" role="dialog" aria-modal="true" aria-labelledby="ojcvTitre">
    <div class="ojcv-art" aria-hidden="true">
      <div class="ojcv-cv">
        <div class="ojcv-head"><span class="ojcv-av"></span><span class="ojcv-grow"><i style="width:90%;background:#173dff"></i><i style="width:60%"></i></span></div>
        <i></i><i style="width:85%"></i><i style="width:40%;background:#173dff"></i><i></i><i style="width:70%"></i>
      </div>
      <div class="ojcv-job"><b>✓</b><span class="ojcv-grow"><i style="width:80%;margin:0;background:#9aa8ee"></i><i style="width:55%"></i></span></div>
      <div class="ojcv-job b"><b>✓</b><span class="ojcv-grow"><i style="width:65%;margin:0;background:#9aa8ee"></i><i style="width:80%"></i></span></div>
    </div>
    <div class="ojcv-txt">
      <h2 id="ojcvTitre">Créez votre CV, nous cherchons les offres pour vous</h2>
      <p>Nous vous recommandons de créer votre CV : vos compétences et votre parcours nous servent à vous proposer les offres les plus adaptées.</p>
      <p>Dès qu’il est créé, nous cherchons chaque jour pour vous sur Facebook, LinkedIn, Telegram et les sites locaux.</p>
      <p class="ojcv-plus">Prêt en quelques minutes, avec des modèles professionnels</p>
      <a class="ojcv-btn main-cta" href="<?= $ojcvBase ?>/utilisateur/cv">Créer mon CV</a>
      <?php if (! auth()->check() || ! \App\Services\Billing\PlanDroits::alertesPermises((int) auth()->id())): /* déjà abonné : rien à vendre (D-095) */ ?>
      <a class="ojcv-btn" href="<?= $ojcvBase ?>/utilisateur/abonnement">Voir les abonnements</a>
      <?php endif; ?>
      <button type="button" class="ojcv-later" data-ojcv-close>Plus tard</button>
    </div>
  </div>
</div>
<script>
(function () {
  var m = document.getElementById('ojcv'), avant = '';
  var VISITEUR = <?= \App\Support\Visiteur::is(auth()->user()) ? 'true' : 'false' ?>;   // sans compte : « Plus tard » est retenu un jour sur l'appareil
  try { if (VISITEUR && Date.now() - (+localStorage.getItem('ojcv.non') || 0) < 864e5) { return; } } catch (e) { /* ignoré */ }
  function fermer() { if (VISITEUR) { try { localStorage.setItem('ojcv.non', Date.now()); } catch (e) { /* ignoré */ } } m.classList.remove('open'); m.hidden = true; document.body.style.overflow = avant; }
  function ouvrir() {
    var q = document.getElementById('ojq'); if (q && !q.hidden) { return; }
    avant = document.body.style.overflow; document.body.style.overflow = 'hidden';
    m.hidden = false; void m.offsetWidth; m.classList.add('open');
    m.querySelector('.main-cta').focus();
  }
  // Une seule fenêtre à la fois : l'avis d'alerte d'abord, puis celle-ci.
  if (document.getElementById('oja')) { document.addEventListener('oja:ok', function () { setTimeout(ouvrir, 400); }, { once: true }); }
  else { setTimeout(ouvrir, 600); }
  m.addEventListener('click', function (e) { if (e.target === m || e.target.closest('[data-ojcv-close]')) { fermer(); } });
  document.addEventListener('keydown', function (e) {
    if (m.hidden) { return; }
    if (e.key === 'Escape') { fermer(); return; }
    if (e.key !== 'Tab') { return; }
    var f = Array.prototype.filter.call(m.querySelectorAll('a,button'), function (x) { return x.offsetParent !== null; });
    var i = f.indexOf(document.activeElement);
    e.preventDefault(); f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
  });
})();
</script>
