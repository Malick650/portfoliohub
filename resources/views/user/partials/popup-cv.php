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
  .ojcv-art{display:flex;flex-direction:column;justify-content:center;gap:12px;padding:24px 30px;background:linear-gradient(160deg,#173dff,#0d1f8f)}
  /* les vrais modèles de CV se succèdent, le Classique d'abord : la feuille suivante entre par la droite */
  .ojcv-art{overflow:hidden}
  .ojcv-pile{position:relative;width:100%;aspect-ratio:720/1004}
  .ojcv-pile img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:top;border-radius:6px;background:#fff;box-shadow:0 16px 34px rgba(3,8,50,.38);opacity:0;transform:translateX(112%);transition:transform .7s cubic-bezier(.22,.8,.24,1),opacity .7s}
  .ojcv-pile img.vu{opacity:1;transform:none}
  .ojcv-pile img.parti{opacity:0;transform:translateX(-112%)}
}
@media (prefers-reduced-motion:reduce){.ojcv{transition:none}}
/* Téléphone : le menu du bas reste visible et utilisable. */
@media(max-width:900px){body:has(#phsBar) .ojcv{z-index:299;bottom:calc(var(--phs-bar-h,64px) + env(safe-area-inset-bottom,0px))}}
</style>
<div class="ojcv" id="ojcv" hidden>
  <div class="ojcv-box" role="dialog" aria-modal="true" aria-labelledby="ojcvTitre">
    <div class="ojcv-art" aria-hidden="true">
      <div class="ojcv-pile"><?php foreach (['classique', 'moderne', 'navy', 'twocol', 'green', 'orange', 'teal', 'rouge', 'gray'] as $i => $ojcvM):
          $ojcvF = 'img/galerie/cv-' . $ojcvM . '.webp';
          if (! is_file(public_path($ojcvF))) { continue; }
          $ojcvU = $ojcvBase . '/' . $ojcvF . '?v=' . (int) @filemtime(public_path($ojcvF)); ?><img <?= $i === 0 ? 'class="vu" loading="lazy" src' : 'data-src' ?>="<?= $ojcvU ?>" alt="" width="720" height="1004" decoding="async"><?php endforeach; ?></div>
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
    defiler();
  }
  // Modèles à la suite, sur ordinateur seulement ; chaque image est chargée juste avant son tour. Animations réduites : le Classique reste.
  function defiler() {
    var im = m.querySelectorAll('.ojcv-pile img'), n = 0;
    if (im.length < 2 || !im[0].offsetParent || matchMedia('(prefers-reduced-motion:reduce)').matches) { return; }
    function charger(i) { var x = im[i % im.length]; if (x.dataset.src) { x.src = x.dataset.src; x.removeAttribute('data-src'); } return x; }
    charger(1);
    var tour = setInterval(function () {
      if (m.hidden) { clearInterval(tour); return; }
      var s = charger(n + 1);
      if (document.hidden || !s.complete || !s.naturalWidth) { return; }   // pas encore prête : on garde la feuille en place
      im.forEach(function (x, k) { if (k !== n) { x.classList.remove('parti'); } });
      void s.offsetWidth;
      im[n].classList.replace('vu', 'parti'); s.classList.add('vu');
      n = (n + 1) % im.length; charger(n + 1);
    }, 2600);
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
