<?php /* Popup « Limite de recherches atteinte » : page Offres d'emploi. Ouverte par window.phQuota(quota, demandee). */
$ojqBase = rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/');
$ojqEtat = auth()->user() ? \App\Services\Billing\QuotaRecherche::etat(auth()->user()) : null; ?>
<style>
.ojq{position:fixed;inset:0;z-index:10001;display:flex;padding:1rem;overflow-y:auto;background:rgba(15,16,40,.55);opacity:0;transition:opacity .2s}
.ojq[hidden]{display:none}
.ojq.open{opacity:1}
.ojq-box{position:relative;margin:auto;width:100%;max-width:27.5rem;background:var(--bg-card);color:var(--text);border-radius:var(--radius-lg);box-shadow:var(--shadow-lg);display:grid;overflow:hidden}
.ojq-art{display:none}
.ojq-txt{padding:1.75rem 1.375rem 1.125rem;text-align:center}
.ojq h2{margin:0 0 .625rem;font-size:1.3rem;line-height:1.3;font-weight:700}
.ojq p{margin:0 0 .625rem;font-size:.9rem;line-height:1.55;color:var(--text-2)}
.ojq{--ojq-rouge:#c81e1e;--ojq-fond:#fdecec}
html[data-theme="dark"] .ojq{--ojq-rouge:#ff8a8a;--ojq-fond:rgba(255,80,80,.14)}
.ojq-box{border-top:6px solid var(--ojq-rouge)}
.ojq .ojq-badge{display:inline-block;margin:0 0 .75rem;padding:.375rem .875rem;border-radius:3.125rem;background:#c81e1e;color:#fff;font-size:.875rem;font-weight:700}
.ojq h2{color:var(--ojq-rouge)}
.ojq-bloc{margin:.75rem 0;padding:.75rem .875rem;border-radius:.75rem;text-align:left;border:1px solid rgba(127,127,160,.3)}
.ojq-bloc.non{background:var(--ojq-fond);border-color:var(--ojq-rouge)}
.ojq-bloc strong{display:block;margin-bottom:.25rem;font-size:.88rem}
.ojq-bloc.non strong{color:var(--ojq-rouge)}
.ojq .ojq-bloc p{margin:0;font-size:.875rem;color:var(--text)}
.ojq-btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:2.875rem;margin-top:.5rem;padding:.625rem 1rem;border-radius:.625rem;font-size:.9rem;font-weight:700;border:1px solid var(--accent);color:var(--accent-texte, var(--accent))}
.ojq-btn[hidden]{display:none}
.ojq-btn.main-cta{background:var(--accent);color:#fff}
.ojq-btn:hover{filter:brightness(.92)}
.ojq-later{margin-top:.5rem;padding:.5rem .875rem;font-size:.875rem;color:var(--text-3);text-decoration:underline}
.ojq :focus-visible{outline:3px solid rgba(23,61,255,.45);outline-offset:2px}
html[data-theme="dark"] .ojq-btn:not(.main-cta){color:#9fb0ff}
@media (min-width:860px){
  .ojq-box{max-width:48.75rem;grid-template-columns:18.75rem 1fr}
  .ojq-txt{padding:2.5rem 2.125rem 1.5rem;text-align:left}
  .ojq h2{margin:0 0 .75rem;font-size:1.45rem}
  .ojq-later{display:block;margin:.5rem auto 0}
  .ojq-art{display:flex;flex-direction:column;justify-content:center;gap:.75rem;padding:2rem 1.625rem;background:linear-gradient(160deg,#c81e1e,#7a0c0c);color:#fff}
  .ojq-art span{display:block;padding:.8125rem .875rem;border-radius:.875rem;background:#fff;color:#a31515;font-weight:700;font-size:.9rem;box-shadow:0 14px 30px rgba(3,8,50,.3)}
  .ojq-art span:nth-child(2){margin-left:1.5rem}
  .ojq-art span:nth-child(3){margin-left:.625rem}
}
@media (prefers-reduced-motion:reduce){.ojq{transition:none}}
</style>
<div class="ojq" id="ojq" hidden>
  <div class="ojq-box" role="dialog" aria-modal="true" aria-labelledby="ojqTitre">
    <div class="ojq-art" aria-hidden="true"><span>Offres d’emploi</span><span>Offres de stage</span><span>Bourses d’études</span></div>
    <div class="ojq-txt">
      <span class="ojq-badge">Limite de recherches atteinte</span>
      <h2 id="ojqTitre"></h2>
      <p id="ojqTexte"></p>
      <div class="ojq-bloc non">
        <strong>✕ Ce que nous ne pouvons plus faire pour vous</strong>
        <p>Quand vous quittez le site, nous ne pouvons plus continuer à chercher sur Internet les offres adaptées à votre profil, ni vous prévenir des nouvelles opportunités trouvées ainsi. Une offre faite pour vous peut paraître et expirer sans que vous le sachiez.</p>
      </div>
      <div class="ojq-bloc">
        <strong>✓ Ce que vous pouvez encore faire</strong>
        <p id="ojqPeut">Vous pouvez toujours lancer des recherches, mais uniquement parmi les offres déjà enregistrées sur la plateforme. Nous n’irons pas en chercher de nouvelles ailleurs sur Internet.</p>
      </div>
      <p id="ojqSuite"></p>
      <a class="ojq-btn main-cta" id="ojqCta" href="<?= $ojqBase ?>/utilisateur/abonnement">Passer à un abonnement supérieur</a>
      <button type="button" class="ojq-later" data-ojq-close>Continuer avec les offres enregistrées</button>
    </div>
  </div>
</div>
<script>
(function () {
  var m = document.getElementById('ojq'), avant = '', retour = null;
  var TXT = {
    recherches: ['Vos recherches du jour sont terminées', 'Vous avez fait toutes les recherches d’offres permises aujourd’hui par votre abonnement. Elles reviennent demain.'],
    jour: ['Vous ne pouvez plus rechercher sur Internet aujourd’hui', 'Vous avez utilisé toutes vos recherches en direct du jour. Elles reviennent demain.'],
    mois: ['Vous ne pouvez plus rechercher sur Internet ce mois-ci', 'Vous avez utilisé toutes vos recherches en direct du mois. Elles reviennent le mois prochain.'],
    plan: ['Votre abonnement ne permet pas la recherche sur Internet', 'La recherche en direct n’est pas comprise dans votre abonnement actuel.']
  };
  function fermer() { m.classList.remove('open'); m.hidden = true; document.body.style.overflow = avant; if (retour && retour.focus) { retour.focus(); } }
  window.phQuota = function (q) {
    if (!q || !q.motif || !TXT[q.motif] || !m.hidden) { return; }
    if (document.getElementById('oja')) { return; }   // avis d'alerte pas encore accepté
    var cv = document.getElementById('ojcv'); if (cv && !cv.hidden) { return; }
    var plus = !!q.superieur, fini = q.motif === 'recherches', peut = document.getElementById('ojqPeut');
    peut.dataset.t = peut.dataset.t || peut.textContent;
    peut.textContent = fini ? 'Vous gardez vos offres enregistrées, vos recommandations et les recherches déjà faites aujourd’hui.' : peut.dataset.t;
    m.querySelector('.ojq-bloc.non').hidden = fini;
    document.getElementById('ojqTitre').textContent = TXT[q.motif][0];
    document.getElementById('ojqTexte').textContent = TXT[q.motif][1];
    document.getElementById('ojqSuite').textContent = !plus
      ? 'Vous avez déjà l’abonnement qui donne le plus de recherches.'
      : (q.motif === 'plan'
        ? 'Avec un abonnement supérieur, nous cherchons pour vous sur Internet, même quand vous n’êtes pas là.'
        : 'N’attendez pas : avec un abonnement supérieur, vous obtenez plus de recherches et de chances d’être prévenu à temps.');
    document.getElementById('ojqCta').hidden = !plus;
    retour = document.activeElement; avant = document.body.style.overflow; document.body.style.overflow = 'hidden';
    m.hidden = false; void m.offsetWidth; m.classList.add('open');
    (plus ? document.getElementById('ojqCta') : m.querySelector('.ojq-later')).focus();
  };
  m.addEventListener('click', function (e) { if (e.target === m || e.target.closest('[data-ojq-close]')) { fermer(); } });
  document.addEventListener('keydown', function (e) {
    if (m.hidden) { return; }
    if (e.key === 'Escape') { fermer(); return; }
    if (e.key !== 'Tab') { return; }
    var f = Array.prototype.filter.call(m.querySelectorAll('a,button'), function (x) { return x.offsetParent !== null; });
    var i = f.indexOf(document.activeElement);
    e.preventDefault(); f[(i + (e.shiftKey ? -1 : 1) + f.length) % f.length].focus();
  });
  // À chaque arrivée sur la page en limite : la fenêtre s'ouvre (après l'avis d'alerte ou « Créez votre CV » s'ils sont affichés).
  var etat = <?= json_encode($ojqEtat, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  function arrivee() {
    var cv = document.getElementById('ojcv');
    if (document.getElementById('oja') || (cv && !cv.hidden)) { setTimeout(arrivee, 500); return; }
    window.phQuota(etat);
  }
  if (etat && etat.motif && <?= request()->query('offre') ? 'false' : 'true' /* venue pour une offre précise (D-174) */ ?>) { setTimeout(arrivee, 700); }
})();
</script>
