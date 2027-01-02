/* Guide d'utilisation (D-160) : chapitre en cours, recherche, et lien entre un cercle et son explication. */
(function () {
  'use strict';
  var nav = document.querySelector('.gu-nav'), liens = [].slice.call(nav.querySelectorAll('a')), chaps = liens.map(function (a) { return document.getElementById(a.hash.slice(1)); });
  function suivre() {
    var ici = 0; chaps.forEach(function (c, i) { if (!c.hidden && c.getBoundingClientRect().top < innerHeight * .35) { ici = i; } });
    liens.forEach(function (a, i) { if (i === ici) { if (!a.hasAttribute('aria-current')) { a.setAttribute('aria-current', 'true'); var u = a.closest('ul'); u.scrollLeft = a.offsetLeft - u.clientWidth / 2 + a.offsetWidth / 2; } } else { a.removeAttribute('aria-current'); } });
  }
  var attend = false; addEventListener('scroll', function () { if (!attend) { attend = true; requestAnimationFrame(function () { attend = false; suivre(); }); } }, { passive: true }); suivre();
  // En-tête du site collant : les chapitres se placent juste dessous.
  function tete() { var t = document.getElementById('peEntete'), bas = t && /sticky|fixed/.test(getComputedStyle(t).position) ? Math.max(0, t.getBoundingClientRect().bottom) : 0; document.documentElement.style.setProperty('--gu-tete', Math.round(bas + 8) + 'px'); }
  tete(); addEventListener('resize', tete); addEventListener('scroll', tete, { passive: true });

  function plat(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[’']/g, ' '); }
  var q = document.getElementById('guQ'), nb = document.getElementById('guNb'), blocs = [].slice.call(document.querySelectorAll('.gu-ecran, .gu-champs dl > div, .gd-faq details')).map(function (e) { return [e, plat(e.textContent + ' ' + (e.matches('details') ? '' : ''))]; });
  function chercher() {
    var mots = plat(q.value).split(/\s+/).filter(function (m) { return m.length > 1; }), n = 0;
    blocs.forEach(function (b) { var ok = mots.every(function (m) { return b[1].indexOf(m) >= 0; }); b[0].hidden = !ok; if (ok && b[0].getClientRects().length) { n++; } });
    chaps.forEach(function (c, i) { var vide = mots.length > 0 && !c.querySelector('.gu-ecran:not([hidden]), details:not([hidden])'); c.hidden = vide; liens[i].parentNode.hidden = vide; });
    nb.textContent = mots.length ? (n ? n + ' réponse' + (n > 1 ? 's' : '') : 'Rien pour ces mots. Essayez un mot plus simple, comme « photo » ou « paiement ».') : '';
  }
  q.addEventListener('input', chercher);
  document.getElementById('guCherche').addEventListener('submit', function (e) { e.preventDefault(); var p = document.querySelector('.gu-chap:not([hidden])'); if (q.value && p) { p.scrollIntoView(); } });
  document.querySelectorAll('.gu-vue').forEach(function (v) {
    var z = v.querySelectorAll('.gu-z'), l = v.querySelectorAll('li');
    z.forEach(function (a, i) { [[a, l[i]], [l[i], a]].forEach(function (p) { p[0].addEventListener('pointerenter', function () { p[1].classList.add('vif'); }); p[0].addEventListener('pointerleave', function () { p[1].classList.remove('vif'); }); }); });
  });
})();
