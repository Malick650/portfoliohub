/*!
 * Administration en direct (D-082) : ce qui est ajouté, modifié ou supprimé depuis un autre appareil apparaît ou disparaît
 * ici tout seul, sans recharger la page. Rien ne bouge pendant une saisie ou quand une fenêtre est ouverte : la mise à jour attend.
 */
(function () {
  'use strict';
  if (window.PH_ADMIN_LIVE) { return; }
  var ALIAS = { 'ocean-portfolio': 'portfolios' };
  var ZONES = {
    'dashboard': ['.dash-welcome', '.stats-grid'],
    'users': [],
    'portfolios': ['#userList', '.content-panel', '.count-num'],
    'payment-methods': ['#methodsWrap', '#methodsCount'],
    'retrait': ['#rtTableBody', '#rtMobileList'],
    'subscriptions': ['#cardsGrid', '#amResume'],
    'templates': ['#tab-portfolio', '#tab-cv', '.tab-count'],
    'diffusion': ['#bcHistory']
  };
  var m = location.pathname.match(/\/admin\/([a-z-]+)\/?$/), page = m && (ALIAS[m[1]] || m[1]);
  if (!page || !ZONES[page]) { return; }
  var derniere = null, minuteur = null, occupe = false, activite = Date.now();

  function enSaisie() {
    var a = document.activeElement;
    if (a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) && a.type !== 'search' && a.id !== 'searchInput' && a.id !== 'userSearch') { return true; }
    return [].some.call(document.querySelectorAll('[class*="overlay"].active,[class*="overlay"].open,[class*="modal"].active,[class*="modal"].open,[role="dialog"]'), function (e) {
      return e.getClientRects().length > 0 && getComputedStyle(e).visibility !== 'hidden';
    });
  }
  function appliquer() {
    if (page === 'portfolios' && window.phOceanRefresh) { return window.phOceanRefresh(); }
    if (page === 'payment-methods' && window.phRefreshMethods) { return window.phRefreshMethods(); }
    if (page === 'retrait' && window.phRefreshRetraits) { return window.phRefreshRetraits(); }
    if (page === 'users' && window.phMajUtilisateurs) { return window.phMajUtilisateurs(); }
    return window.PH_LIVE.swap(ZONES[page], {}).then(function () {
      document.querySelectorAll('.stat-bar-fill[data-width]').forEach(function (b) { b.style.width = b.getAttribute('data-width'); });
    });
  }
  function rythme() { var t = Date.now() - activite; return t < 120000 ? 3000 : (t < 600000 ? 6000 : 15000); }
  function planifier() { clearTimeout(minuteur); minuteur = setTimeout(verifier, rythme()); }
  function verifier() {
    if (occupe || document.hidden || !window.PH_LIVE) { planifier(); return; }
    occupe = true;
    fetch('/api/admin/direct/' + page, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } })
      .then(function (r) { if (!r.ok) { throw 0; } return r.json(); })
      .then(function (d) {
        if (derniere === null) { derniere = d.v; return; }
        if (d.v === derniere || enSaisie()) { return; }   // pendant une saisie : repris au passage suivant
        derniere = d.v; activite = Date.now();
        return appliquer();
      })
      .catch(function () { /* réseau coupé : nouvel essai au passage suivant */ })
      .then(function () { occupe = false; planifier(); });
  }
  ['pointerdown', 'keydown'].forEach(function (n) { document.addEventListener(n, function () { activite = Date.now(); }, { passive: true }); });
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { activite = Date.now(); verifier(); } });
  window.addEventListener('focus', function () { activite = Date.now(); verifier(); });
  window.PH_ADMIN_LIVE = { verifier: verifier };
  verifier();
})();
