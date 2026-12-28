/**
 * PROJETS SUR LA BASE DE MACK (D-129) — cartes empilées comme des dossiers : les titres des projets déjà vus restent en haut, un clic y ramène.
 * Vue : resources/views/portfolio/_mack.php. Le mouvement est celui du modèle (data-effet) ; autonome, sans dépendance.
 */
(function () {
  'use strict';
  function go() {
    var D = document, S = D.getElementById('pm'); if (!S || S.dataset.pret) { return; } S.dataset.pret = '1';
    var O = [].slice.call(S.querySelectorAll('.pm-o')), C = O.map(function (o) { return o.firstElementChild; }), n = O.length;
    S.addEventListener('click', function (e) { var b = e.target.closest('[data-photos]'), i = b && b.closest('.pm-c').querySelector('.pm-z img'); if (i) { e.stopPropagation(); i.click(); } });
    var mode = window.matchMedia('(prefers-reduced-motion:reduce)').matches ? 'none' : (D.documentElement.getAttribute('data-pf-motion') || 'full');
    if (mode === 'none' || S.querySelector('[data-ph-group]')) { return; }
    var H = 0, W = 0, pile = false, prevu = false, vu = [], hauts = [];
    function borne(v) { return v < 0 ? 0 : v > 1 ? 1 : v; }
    function sort(v) { return 1 - Math.pow(1 - borne(v), 3); }
    /* r : 1 = pas encore arrivée, 0 = en place ; q : 1 = recouverte par la suivante ; s : côté */
    var EFFETS = {
      envol: function (r, q, s) { return ['translate3d(' + s * r * 78 + 'vw,' + -r * 9 + 'vh,0) rotate(' + (s * r * 20 - s * q * .5) + 'deg) scale(' + (1 - q * .02) + ')']; },
      manege: function (r, q, s) { return ['perspective(1500px) translate3d(' + s * r * 46 + 'vw,0,' + (-r * 320 - q * 60) + 'px) rotateY(' + -s * r * 82 + 'deg)']; },
      rideau: function (r, q) { return ['scale(' + (1 - q * .02) + ')', 'inset(0 ' + r * 48 + '% round 22px)']; },
      tunnel: function (r, q) { return ['perspective(1200px) translateZ(' + (-r * 1900 - q * 26) + 'px)', '', 1 - r * r]; },
      fenetre: function (r, q) { return ['translateY(' + r * 6 + 'vh) scale(' + (1 - q * .02) + ')', 'inset(' + r * 30 + '% ' + r * 34 + '% round ' + (22 + r * 80) + 'px)']; },
      bascule: function (r, q) { return ['perspective(1500px) translate3d(0,' + r * 160 + 'px,' + (-r * 260 - q * 30) + 'px) rotateX(' + -r * 58 + 'deg)']; },
      glisse: function (r, q, s) { return ['translate3d(' + -s * r * 105 + '%,0,0) skewX(' + s * r * 10 + 'deg) scale(' + (1 - q * .02) + ')']; }
    }, F = EFFETS[S.dataset.effet] || EFFETS.bascule;
    function mesurer() {
      W = window.innerWidth; H = window.innerHeight;
      pile = mode === 'full' && n > 1 && W > 900 && H >= 600;
      S.style.setProperty('--pas', Math.min(52, Math.floor(H * .27 / Math.max(1, n - 1))) + 'px');
      S.classList.toggle('pile', pile); S.classList.toggle('bouge', mode === 'full'); vu = [];
      hauts = O.map(function (o) { return pile ? parseFloat(getComputedStyle(o).top) || 0 : 0; }); jouer();
    }
    function jouer() {
      prevu = false; if (mode !== 'full') { return; }
      var b = S.getBoundingClientRect(); if (b.bottom < -H || b.top > H * 2) { return; }
      var e = O.map(function (o, i) { var t = o.getBoundingClientRect().top; return pile ? borne((H * .98 - t) / (H * .98 - hauts[i] - 6)) : borne((H - t) / (H * .5)); });
      C.forEach(function (c, i) {
        var q = pile && i < n - 1 ? e[i + 1] : 0, k = e[i].toFixed(4) + '|' + q.toFixed(4); if (vu[i] === k) { return; } vu[i] = k;
        var r = 1 - sort(e[i]); if (!pile) { r *= .55; }
        var x = r || q ? F(r, q, i % 2 ? -1 : 1) : [''];
        c.style.transform = x[0]; c.style.clipPath = r ? x[1] || '' : ''; c.style.opacity = r && x[2] !== undefined ? x[2].toFixed(3) : '';
        c.style.setProperty('--e', sort(e[i] * 1.05).toFixed(4)); c.style.setProperty('--nuit', (q * .55).toFixed(3));
      });
    }
    S.addEventListener('click', function (ev) {
      var t = ev.target.closest('.pm-h'), i = t && pile ? C.indexOf(t.parentNode) : -1; if (i < 0) { return; }
      var y = S.getBoundingClientRect().top + window.scrollY; for (var k = 0; k < i; k++) { y += O[k].offsetHeight + H * .46; }
      window.scrollTo({ top: y - hauts[i] + 2, behavior: 'smooth' });
    });
    window.addEventListener('scroll', function () { if (!prevu) { prevu = true; requestAnimationFrame(jouer); } }, { passive: true });
    window.addEventListener('resize', function () { if (window.innerWidth === W && Math.abs(window.innerHeight - H) < 140) { return; } mesurer(); });
    window.addEventListener('load', mesurer); mesurer();
  }
  function lancer() { if (window.phApres) { window.phApres.push(go); } else { go(); } }
  if (document.readyState === 'complete') { lancer(); } else { document.addEventListener('DOMContentLoaded', function () { setTimeout(lancer, 0); }); }
})();
