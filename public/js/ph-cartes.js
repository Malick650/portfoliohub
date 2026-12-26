/* Cartes indicateurs : classe commune et couleur selon le sens (comme la page API). Suit les valeurs mises à jour en direct. */
(function () {
  'use strict';
  var SEL = '.stat-card,.scard,.stat-mini,.pstat,.summary-card,.gstat-card,.hero-stat,.stats>.stat';
  function peindre() {
    document.querySelectorAll(SEL).forEach(function (c) {
      var v = c.querySelector('[class$="-val"],[class*="-val "],[class$="-value"],[class*="-value "],[class$="-num"],[class$="-count"]');
      var l = c.querySelector('[class$="-lbl"],[class*="-lbl "],[class$="-label"],[class*="-label "]');
      if (!v || !l) {
        var f = Array.prototype.filter.call(c.querySelectorAll('div,span,b,strong,p'), function (e) { return !e.children.length && e.textContent.trim(); });
        v = v || f.filter(function (e) { return /^[\d–—]/.test(e.textContent.trim()); })[0] || f[0];
        l = l || f.filter(function (e) { return e !== v; })[0];
      }
      if (!v) return;
      c.querySelectorAll('.ph-v,.ph-l').forEach(function (e) { if (e !== v && e !== l) e.classList.remove('ph-v', 'ph-l'); });
      c.classList.add('ph-kpi'); v.classList.add('ph-v'); if (l) l.classList.add('ph-l');
      var t = (l ? l.textContent : '').toLowerCase();
      var n = parseFloat(v.textContent.replace(/[^\d,.-]/g, '').replace(',', '.'));
      var nul = !n && /^[\s0–—-]/.test(v.textContent.trim() || '-');
      var ton = nul ? '' : /échou|echec|échec|refus|annul|bloqu|inacti|expir|rejet|suppr|limite|erreur/.test(t) ? 'ph-bad'
        : /attente|en cours|suspend|non lu|masqu|brouillon/.test(t) ? 'ph-warn' : 'ph-ok';
      ['ph-ok', 'ph-warn', 'ph-bad'].forEach(function (k) { if (c.classList.contains(k) !== (k === ton)) c.classList.toggle(k, k === ton); });
    });
  }
  // Dès le chargement, sans attendre la fin de la page : l'ancien aspect n'est jamais affiché.
  new MutationObserver(peindre).observe(document.documentElement, { childList: true, subtree: true, characterData: true });
  peindre();
})();
