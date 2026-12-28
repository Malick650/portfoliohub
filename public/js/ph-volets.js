/*
 * Volets côte à côte de l'administration : chacun défile seul, sans entraîner l'autre ni la page.
 * Hauteur calée sur le bas de l'écran ; sous 901 px (volets l'un sous l'autre) la page défile normalement.
 * Téléphone : « overscroll-behavior: contain » interdit, il bloque le doigt posé sur une liste qui n'a rien à faire défiler.
 */
(function () {
  'use strict';
  var SEL = '.settings-grid, .df-grid', MARGE = 20, MIN = 320;
  var s = document.createElement('style');
  s.textContent = '@media(min-width:901px){'
    + 'html body .ph-volets{height:var(--ph-volets-h);align-items:start;margin-bottom:0}'
    + 'html body .content .ph-volets>*{max-height:100%;overflow-y:auto!important;overscroll-behavior:contain;scrollbar-width:thin;position:static;margin-bottom:0}'
    + '}@media(min-width:769px){.user-list,.cp-body,.conv-list,.chat-messages{overscroll-behavior:contain}}';
  document.head.appendChild(s);

  function caler() {
    document.querySelectorAll(SEL).forEach(function (g) {
      if (!g.offsetParent) { return; }   // onglet fermé
      var haut = g.getBoundingClientRect().top + window.scrollY, h = Math.floor(window.innerHeight - haut - MARGE);
      var seul = !g.parentElement || g.parentElement.querySelectorAll(':scope > .settings-grid, :scope > .df-grid').length < 2;   // plusieurs grilles de suite : la page défile, pas chaque carte
      var actif = seul && g.children.length > 1 && h >= MIN && window.innerWidth > 900;
      g.classList.toggle('ph-volets', actif);
      if (!actif) { return; }
      g.style.setProperty('--ph-volets-h', h + 'px');
      // Place pour ce qui suit (bouton « Enregistrer », marges) : la page elle-même ne défile plus.
      var trop = document.documentElement.scrollHeight - window.innerHeight;
      if (trop > 0) { g.style.setProperty('--ph-volets-h', Math.max(MIN, h - trop) + 'px'); }
    });
  }
  window.addEventListener('resize', caler);
  caler(); window.addEventListener('load', caler);
  // Onglet ouvert, bandeau refermé : la zone de contenu change de taille.
  if (window.ResizeObserver) {
    var tmr, ro = new ResizeObserver(function () { clearTimeout(tmr); tmr = setTimeout(caler, 40); });
    document.querySelectorAll(SEL + ', .tab-panel').forEach(function (e) { ro.observe(e); });
  }
})();
