/**
 * SOCLE DES MODÈLES DE PORTFOLIO ANIMÉS (D-065) : marron, clair, lima, ras, solo. Expose window.PF ; chaque modèle a son propre script ensuite.
 *   PF.mode    'full' | 'soft' (réglage « Douces » : ni scène fixe ni mouvement continu) | 'none' (réglage « Aucune » ou « réduire les animations » du système)
 *   PF.calme   aperçu de l'éditeur déjà affiché : pas d'entrée rejouée à chaque frappe
 *   PF.pret(fn)      démarre le modèle, après le script des titres de groupe
 *   PF.defile(fn)    fn(hauteurÉcran, y) à chaque image de défilement        PF.mesure(fn)  au chargement et au changement de taille
 *   PF.boucle(el,fn) fn(temps, écart) à chaque image, seulement quand el est à l'écran (une seule fois si mode ≠ full)
 *   PF.vu(els,fn)    une fois, quand l'élément entre dans l'écran                PF.couper(el,parLettre)  sépare les mots sans toucher au gras, à l'italique…
 *   PF.avance(el,h)  0 → 1 pendant la traversée d'une scène haute (contenu « sticky »)
 */
(function () {
  'use strict';
  var D = document, R = D.documentElement, etapes = [], mesures = [], PF = window.PF = {};
  PF.mode = window.matchMedia('(prefers-reduced-motion:reduce)').matches ? 'none' : (R.getAttribute('data-pf-motion') || 'full');
  PF.calme = !!D.getElementById('pfs-calme');
  R.classList.add('m-' + PF.mode);
  PF.$ = function (id) { return D.getElementById(id); };
  var tous = PF.tous = function (s, r) { return Array.prototype.slice.call((r || D).querySelectorAll(s)); };
  var borne = PF.borne = function (v) { return v < 0 ? 0 : v > 1 ? 1 : v; };
  PF.doux = function (v) { v = borne(v); return v * v * (3 - 2 * v); };
  PF.grand = function () { return window.innerWidth >= 900 && window.innerHeight >= 520; };
  PF.souris = window.matchMedia('(hover:hover)').matches;
  PF.defile = function (f) { etapes.push(f); };
  PF.mesure = function (f) { mesures.push(f); };
  PF.avance = function (el, h) { var r = el.getBoundingClientRect(); return borne(-r.top / Math.max(1, r.height - h)); };
  PF.vu = function (els, f, bas) {
    if (PF.mode === 'none') { els.forEach(f); return; }
    var o = new IntersectionObserver(function (es) { es.forEach(function (x) { if (x.isIntersecting) { o.unobserve(x.target); f(x.target); } }); }, { threshold: .12, rootMargin: '0px 0px -' + (bas || 8) + '% 0px' });
    els.forEach(function (x) { o.observe(x); });
  };
  PF.boucle = function (el, f) {
    var visible = false, avant = 0;
    function image(t) { if (!visible) { return; } var d = avant ? Math.min(60, t - avant) : 16; avant = t; f(t, d); if (PF.mode === 'full') { requestAnimationFrame(image); } }
    new IntersectionObserver(function (es) { var v = es[es.length - 1].isIntersecting; if (v && !visible) { visible = true; avant = 0; requestAnimationFrame(image); } visible = v; }).observe(el);
  };
  PF.couper = function (el, parLettre) {
    var w = D.createTreeWalker(el, NodeFilter.SHOW_TEXT), nodes = [], n, out = [];
    while ((n = w.nextNode())) { nodes.push(n); }
    nodes.forEach(function (t) {
      var f = D.createDocumentFragment();
      t.nodeValue.split(/(\s+)/).forEach(function (m) {
        if (!m) { return; }
        if (/^\s+$/.test(m)) { f.appendChild(D.createTextNode(m)); return; }
        var s = D.createElement('span'); s.className = 'w'; f.appendChild(s);
        if (!parLettre) { s.textContent = m; out.push(s); return; }
        // lettres : le mot entier reste lu par les lecteurs d'écran
        s.setAttribute('role', 'text'); s.setAttribute('aria-label', m);
        Array.from(m).forEach(function (c) { var l = D.createElement('span'); l.className = 'l'; l.setAttribute('aria-hidden', 'true'); l.textContent = c; s.appendChild(l); out.push(l); });
      });
      t.parentNode.replaceChild(f, t);
    });
    out.forEach(function (x, i) { x.style.setProperty('--i', i); });
    return out;
  };
  /** Titres de section découpés, classe « on » à l'entrée ; blocs .rv : classe « vu » */
  PF.titres = function (parLettre) {
    if (PF.mode !== 'none') { tous('.sec-title').forEach(function (t) { PF.couper(t, parLettre); }); }
    PF.vu(tous('.sec-title'), function (t) { t.classList.add('vu'); tous('.w,.l', t).forEach(function (w) { w.classList.add('on'); }); });
    PF.vu(tous('.rv'), function (x) { x.classList.add('vu'); });
  };
  /** Liste qui défile seule, copiée jusqu'à remplir l'écran (rail > cartes) */
  PF.bande = function (boite, sel, ecart) {
    var rail = boite.firstElementChild, c = tous(sel, rail);
    if (!c.length) { return; }
    var der = c[c.length - 1], pas = der.offsetLeft + der.offsetWidth + ecart - c[0].offsetLeft;
    for (var tot = pas; tot < window.screen.width + pas; tot += pas) { c.forEach(function (x) { var k = x.cloneNode(true); k.setAttribute('aria-hidden', 'true'); tous('[id]', k).forEach(function (y) { y.removeAttribute('id'); }); tous('[tabindex]', k).forEach(function (y) { y.removeAttribute('tabindex'); }); rail.appendChild(k); }); }
    rail.style.setProperty('--pas', pas); rail.style.setProperty('--na', c.length); boite.classList.add('bande');
  };
  /**
   * Cartes qui passent une à une pendant que la section reste fixée (mêmes gestes que la page Modèles, public/js/ph-modeles.js).
   * boite.sc > .sc-f (fixée) > [data-pile] > cartes. Aucun défilement horizontal ; sans animation, ou si une carte est plus haute que l'écran : simple liste.
   * surRang(i) : la carte de devant change ; -1 quand la liste est simple.
   */
  var GESTES = {
    roue: function (d, p) { return 'translate(' + d * (p ? 106 : 84) + '%,' + d * d * 3 + '%) rotate(' + d * 6 + 'deg) scale(' + (1 - Math.min(2, Math.abs(d)) * .06) + ')'; },
    livre: function (d, p) { return 'translate(' + d * (p ? 98 : 88) + '%,0%) rotateY(' + Math.max(-60, Math.min(60, d * -30)) + 'deg) scale(' + (1 - Math.min(2, Math.abs(d)) * .08) + ')'; },
    cascade: function (d) { return d > 0 ? 'translate(0%,calc(' + d * 112 + '% + ' + d * 24 + 'vh)) rotate(' + d * 5 + 'deg) scale(1)' : 'translate(0%,calc(' + d * 7 + '% + 0vh)) rotate(0deg) scale(' + (1 + Math.max(-3, d) * .06) + ')'; }
  };
  PF.cartes = function (boite, geste, surRang) {
    var f = boite.querySelector('.sc-f'), pile = boite.querySelector('[data-pile]'), c = Array.prototype.slice.call(pile.children), n = c.length, g = GESTES[geste];
    var fixe = false, rang = -2, haut = 0, liees = [], large = 0, taille = 0, points = D.createElement('div'), doigt = null;
    surRang = surRang || function () {};
    if (PF.mode !== 'full' || n < 2 || pile.querySelector('[data-ph-group]')) { surRang(-1); return; }
    points.className = 'sc-pts'; points.setAttribute('aria-hidden', 'true'); c.forEach(function () { points.appendChild(D.createElement('i')); }); pile.parentNode.insertBefore(points, pile.nextSibling);
    /** Carte au centre selon l'avancement : un temps d'arrêt sur chacune, puis le passage à la suivante */
    function centre(p) { var x = borne(p) * (n - .6), i = Math.min(n - 1, Math.floor(x)); return i + (i === n - 1 ? 0 : PF.doux((x - i - .35) / .65)); }
    function opacite(d) { return geste === 'cascade' ? borne(d < 0 ? 3.4 + d : 2 - d) : borne((PF.grand() ? 3 : 2) - Math.abs(d)); }
    function course() { return Math.max(1, boite.offsetHeight - f.offsetHeight); }
    function delier() { liees.forEach(function (a) { a.cancel(); }); liees = []; }
    function lier() {   // le navigateur joue le trajet au rythme du défilement : rien à recalculer à chaque image
      if (!window.ViewTimeline) { return; }
      var t = new window.ViewTimeline({ subject: boite, axis: 'block' }), pas = n * 14, tel = !PF.grand();
      try {
        liees = c.map(function (x, i) {
          var e = []; for (var k = 0; k <= pas; k++) { var d = i - centre(k / pas); e.push({ transform: g(d, tel), opacity: opacite(d) }); }
          return x.animate(e, { timeline: t, rangeStart: 'contain ' + haut + 'px', rangeEnd: 'contain 100%', fill: 'both', easing: 'linear' });
        });
      } catch (err) { delier(); }
    }
    function peindre() {
      if (!fixe) { return; }
      var pos = centre((-boite.getBoundingClientRect().top - haut) / course()), r = Math.round(pos);
      if (!liees.length) { c.forEach(function (x, i) { x.style.transform = g(i - pos, !PF.grand()); x.style.opacity = opacite(i - pos); }); }
      if (r === rang) { return; } rang = r;
      c.forEach(function (x, i) { x.style.zIndex = geste === 'cascade' ? i + 1 : 20 - Math.min(9, Math.abs(i - r)); x.classList.toggle('devant', i === r); points.children[i].className = i === r ? 'actif' : ''; });
      surRang(r);
    }
    function aller(i) { i = Math.max(0, Math.min(n - 1, i)); window.scrollTo({ top: window.pageYOffset + boite.getBoundingClientRect().top + haut + course() * (i + .15) / (n - .6), behavior: 'smooth' }); }
    PF.mesure(function () {
      if (fixe && large === window.innerWidth && taille === pile.offsetHeight) { return; }   // barre d'adresse du téléphone : rien à refaire
      delier(); boite.classList.add('fixe'); boite.style.height = ''; f.style.top = ''; large = window.innerWidth; taille = pile.offsetHeight; rang = -2;
      fixe = taille + 96 < window.innerHeight;
      if (!fixe) { boite.classList.remove('fixe'); c.forEach(function (x) { x.style.transform = x.style.opacity = x.style.zIndex = ''; }); surRang(-1); return; }
      haut = Math.max(0, f.offsetHeight - window.innerHeight);   // cadre plus haut que l'écran : il se fixe une fois le titre passé
      f.style.top = -haut + 'px'; boite.style.height = Math.round(f.offsetHeight + (n - .6) * window.innerHeight * .62) + 'px';
      lier(); peindre();
    });
    PF.defile(peindre);
    c.forEach(function (x, i) {
      x.addEventListener('click', function (e) { if (fixe && i !== rang) { e.preventDefault(); e.stopPropagation(); aller(i); } }, true);
      x.addEventListener('focusin', function () { if (fixe && i !== rang && x.matches(':has(:focus-visible)')) { aller(i); } });
    });
    // au doigt, de côté : une carte à la fois ; un geste vertical laisse la page défiler
    pile.addEventListener('touchstart', function (e) { doigt = e.touches.length === 1 ? { x: e.touches[0].clientX, y: e.touches[0].clientY } : null; }, { passive: true });
    pile.addEventListener('touchend', function (e) {
      if (!doigt || !fixe) { return; } var t = e.changedTouches[0], dx = t.clientX - doigt.x, dy = t.clientY - doigt.y; doigt = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.5) { aller(rang + (dx < 0 ? 1 : -1)); }
    }, { passive: true });
  };
  /** Pointeur, de -0,5 à 0,5, adouci par l'appelant */
  PF.pointeur = { x: 0, y: 0 };
  if (PF.souris) { window.addEventListener('pointermove', function (e) { PF.pointeur.x = e.clientX / window.innerWidth - .5; PF.pointeur.y = e.clientY / window.innerHeight - .5; }, { passive: true }); }

  function commun() {
    var nav = PF.$('nav'), volet = PF.$('volet'), navM = PF.$('navM'), dy = 0;
    if (nav && volet && navM) {
      var menu = function (o) { volet.classList.toggle('ouvert', o); R.classList.toggle('menu-ouvert', o); navM.setAttribute('aria-expanded', o ? 'true' : 'false'); navM.setAttribute('aria-label', o ? 'Fermer le menu' : 'Ouvrir le menu'); navM.querySelector('path').setAttribute('d', o ? 'M6 6l12 12M18 6L6 18' : 'M4 7h16M4 12h16M4 17h16'); D.body.style.overflow = o ? 'hidden' : ''; };
      navM.addEventListener('click', function () { menu(!volet.classList.contains('ouvert')); });
      volet.addEventListener('click', function (e) { if (e.target.closest('a')) { menu(false); } });
      D.addEventListener('keydown', function (e) { if (e.key === 'Escape' && volet.classList.contains('ouvert')) { menu(false); navM.focus(); } });
      PF.defile(function (h, y) { if (Math.abs(y - dy) > 6) { nav.classList.toggle('cache', y > dy && y > h * .6 && !volet.classList.contains('ouvert')); nav.classList.toggle('descendu', y > 40); dy = y; } });
    }
    PF.vu(tous('.sv li'), function (x) { x.classList.add('vu'); });   // services : entrée propre à chaque modèle
    /* questions : ouverture souple */
    if (PF.mode !== 'none' && D.body.animate) {
      tous('.fq details').forEach(function (d) {
        var s = d.querySelector('summary'), an = null;
        s.addEventListener('click', function (e) {
          e.preventDefault(); if (an) { an.cancel(); }
          var ferme = d.open, de = d.offsetHeight; d.open = true;
          var a = ferme ? s.offsetHeight + 1 : d.scrollHeight + 1;
          an = d.animate({ height: [de + 'px', a + 'px'] }, { duration: 420, easing: 'cubic-bezier(.16,1,.3,1)' });
          an.onfinish = function () { if (ferme) { d.open = false; } an = null; };
        });
      });
    }
    /* cadres vidéo : au format de la vidéo */
    function cadre(v) { var b = v.closest && v.closest('.proj-gallery,.testi-media'); if (!b || !v.videoWidth) { return; } var r = v.videoWidth / v.videoHeight; b.classList.toggle('is-vert', r < .8); if (r >= .8) { b.style.setProperty('--ar', Math.min(r, 1.8).toFixed(3)); } }
    D.addEventListener('loadedmetadata', function (e) { if (e.target.tagName === 'VIDEO') { cadre(e.target); } }, true);
    tous('.pfi-file').forEach(function (v) { if (v.readyState) { cadre(v); } });
  }

  PF.pret = function (modele) {
    function go() {
      modele(); commun();
      var prevu = false, larg = window.innerWidth, haut = window.innerHeight, tr = 0;
      function jouer() { prevu = false; var h = window.innerHeight, y = window.scrollY; etapes.forEach(function (f) { f(h, y); }); }
      function mesurer() { mesures.forEach(function (f) { f(); }); jouer(); }
      window.addEventListener('scroll', function () { if (!prevu) { prevu = true; requestAnimationFrame(jouer); } }, { passive: true });
      window.addEventListener('resize', function () {
        // sur téléphone, la barre d'adresse change la hauteur pendant le défilement : on ne remesure pas pour si peu
        if (window.innerWidth === larg && Math.abs(window.innerHeight - haut) < 140) { return; }
        larg = window.innerWidth; haut = window.innerHeight; clearTimeout(tr); tr = setTimeout(mesurer, 120);
      });
      window.addEventListener('load', mesurer);
      if (D.fonts && D.fonts.ready) { D.fonts.ready.then(mesurer); if (D.fonts.addEventListener) { D.fonts.addEventListener('loadingdone', mesurer); } }   // la police arrive après l'affichage
      mesurer();
    }
    // aperçu de l'éditeur, modèle qui vient d'être choisi (D-119) : la page se montre d'abord, sa mise en scène démarre juste après
    function lancer() { if (window.phApres) { window.phApres.push(go); } else { go(); } }
    if (D.readyState === 'complete') { lancer(); } else { D.addEventListener('DOMContentLoaded', function () { setTimeout(lancer, 0); }); }
  };
})();
