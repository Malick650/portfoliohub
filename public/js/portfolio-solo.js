/**
 * MODÈLE « SOLO » — mises en scène (D-065). Socle : portfolio-scene.js. Vue : resources/views/portfolio/templates/solo.php.
 *   paysage      montagnes en couches dessinées sur une toile fixe ; l'heure avance avec la page : crépuscule → nuit étoilée → aube au contact
 *   compétences  constellation : chaque mot est une étoile, les traits se tirent     atouts  reliefs empilés
 *   parcours     ligne de crête suivie par un marcheur     projets  fenêtre qui s'ouvre     avis  un à la fois, dans la nuit
 */
(function () {
  'use strict';
  var D = document, PF = window.PF, $ = PF.$, tous = PF.tous, borne = PF.borne, MODE = PF.mode, PLEIN = MODE === 'full';

  function hasard(i) { var x = Math.sin(i * 91.7 + 47.3) * 43758.5453; return x - Math.floor(x); }
  function rgb(n) { var s = D.createElement('i'); s.style.color = 'var(' + n + ')'; D.body.appendChild(s); var c = (getComputedStyle(s).color.match(/[\d.]+/g) || [23, 23, 33]).slice(0, 3).map(Number); s.remove(); return c; }
  function mele(a, b, t) { return [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t, a[2] + (b[2] - a[2]) * t]; }
  function css(c, o) { return 'rgba(' + Math.round(c[0]) + ',' + Math.round(c[1]) + ',' + Math.round(c[2]) + ',' + (o === undefined ? 1 : o) + ')'; }

  function paysage() {
    var toile = $('ciel'), x = toile.getContext('2d'), W = 0, H = 0, k = 1, NB = 6, L = [], bruit = null;
    var fond = rgb('--bg'), ac = rgb('--ac');
    /* Heures : haut du ciel, milieu, horizon, brume. Teintées par la couleur principale. */
    var CREP = [[34, 40, 92], [104, 98, 176], [246, 178, 160], [226, 172, 190]], NUIT = [[9, 10, 24], [18, 21, 48], [38, 47, 98], [48, 58, 116]], AUBE = [[40, 62, 146], [92, 108, 196], [255, 198, 160], [226, 184, 196]];
    [CREP, NUIT, AUBE].forEach(function (h) { h[0] = mele(h[0], ac, .1); h[1] = mele(h[1], ac, .18); });
    /** Ligne de crête : grandes masses, arêtes cassées, puis détail de roche ; plus fin et plus sombre vers l'avant */
    function crete(i, n) {
      var P = [], amp = [.2, .19, .15, .13, .12, .1][i], g = i * 1000 + 13;
      function v(u, s) { var a = Math.floor(u), f = u - a; return hasard(a + s) * (1 - f) + hasard(a + 1 + s) * f; }
      for (var j = 0; j <= n; j++) { var u = j / n * (W / H + .7) + .3; P.push((v(u * (1.5 + i * .25), g) * .6 + v(u * (4 + i), g + 99) * .24 + v(u * 13, g + 300) * .1 + v(u * 38, g + 600) * .045 + v(u * 100, g + 900) * .018) * amp * 1.5); }
      return P;
    }
    function dessinerCouche(i) {
      var c = D.createElement('canvas'), m = Math.ceil(W * 1.16), n = Math.round(m / 2.5), P = crete(i, n), g = c.getContext('2d'); c.width = m * k; c.height = H * .8 * k; g.scale(k, k);
      g.beginPath(); g.moveTo(0, H); for (var j = 0; j <= n; j++) { g.lineTo(j / n * m, H * .34 - P[j] * H); } g.lineTo(m, H); g.closePath(); g.fillStyle = '#000'; g.fill();
      return { c: c, m: m, P: P };
    }
    function taille() {
      k = Math.min(1.5, window.devicePixelRatio || 1); var w = window.innerWidth, h = toile.clientHeight || window.innerHeight; if (w === W && Math.abs(h - H) < 130 && L.length) { return; }
      W = w; H = h; toile.width = W * k; toile.height = H * k; L = []; for (var i = 0; i < NB; i++) { L.push(dessinerCouche(i)); }
      bruit = D.createElement('canvas'); bruit.width = bruit.height = 256; var b = bruit.getContext('2d'), g = b.createRadialGradient(128, 128, 0, 128, 128, 128); g.addColorStop(0, 'rgba(255,255,255,1)'); g.addColorStop(.5, 'rgba(255,255,255,.35)'); g.addColorStop(1, 'rgba(255,255,255,0)'); b.fillStyle = g; b.fillRect(0, 0, 256, 256);
    }
    var ETO = []; for (var i = 0; i < 260; i++) { ETO.push([hasard(i), Math.pow(hasard(i + 500), 1.3) * .8, .4 + hasard(i + 900) * 1.2, hasard(i + 1300) * 6]); }
    var tampon = D.createElement('canvas');
    function teinte(l, coul, bas) {                                                       // couche recolorée, avec de la brume à son pied
      if (tampon.width !== l.c.width || tampon.height !== l.c.height) { tampon.width = l.c.width; tampon.height = l.c.height; }
      var g = tampon.getContext('2d'); g.globalCompositeOperation = 'copy'; g.drawImage(l.c, 0, 0); g.globalCompositeOperation = 'source-in';
      var d = g.createLinearGradient(0, 0, 0, tampon.height * .85); d.addColorStop(0, css(coul)); d.addColorStop(.35, css(coul)); d.addColorStop(1, css(bas)); g.fillStyle = d; g.fillRect(0, 0, tampon.width, tampon.height);
      return tampon;
    }
    var ct = $('contact'), hero = $('hero'), sx = 0, sy = 0;
    function dessiner(t) {
      if (!W) { return; }
      var h = window.innerHeight, y = window.scrollY, p = PLEIN ? borne(y / Math.max(1, hero.offsetHeight - h * .35)) : 0, r = ct.getBoundingClientRect(), fin = borne((h * 1.05 - r.top) / Math.min(r.height, h * 1.05));
      var n = PF.doux(p * 1.15), heure = [0, 1, 2, 3].map(function (i) { var c = mele(CREP[i], NUIT[i], n); return fin > 0 ? mele(c, AUBE[i], PF.doux(fin)) : c; }), nuit = n * (1 - PF.doux(fin * 1.6));
      sx += ((PF.souris ? PF.pointeur.x : 0) - sx) * .05; sy += ((PF.souris ? PF.pointeur.y : 0) - sy) * .05;
      x.setTransform(k, 0, 0, k, 0, 0);
      var g = x.createLinearGradient(0, 0, 0, H * .82); g.addColorStop(0, css(heure[0])); g.addColorStop(.5, css(heure[1])); g.addColorStop(1, css(heure[2])); x.fillStyle = g; x.fillRect(0, 0, W, H);
      /* étoiles + astre */
      if (nuit > .02) { x.fillStyle = '#fff'; ETO.forEach(function (e) { x.globalAlpha = nuit * (.35 + .65 * Math.abs(Math.sin(t / 1400 + e[3]))) * (1 - e[1] * .7); var d = e[2]; x.fillRect(((e[0] * W + t * .0012 * d + sx * 10 * d) % W + W) % W, e[1] * H - p * 30 * d, d, d); }); x.globalAlpha = 1; }
      var ax = W * (W > 900 ? .73 : .7), ay = fin > 0 ? H * (.74 - fin * .34) : H * (.4 + p * .5), ar = Math.max(H, W * .5) * (fin > 0 ? .55 : .42);
      x.globalCompositeOperation = 'lighter'; x.globalAlpha = (fin > 0 ? .3 : .5) * (1 - nuit); x.drawImage(bruit, ax - ar, ay - ar, ar * 2, ar * 2); x.globalAlpha = 1; x.globalCompositeOperation = 'source-over';
      /* montagnes : l'avant défile plus vite que l'arrière */
      L.forEach(function (l, i) {
        var q = i / (NB - 1), pr = Math.pow(q, 1.5), base = H * (.3 + q * .43), dep = fin > 0 ? (1 - fin) * H * .3 * pr : -p * H * (.04 + pr * .2), ech = 1 + p * pr * .22;
        var coul = mele(mele(heure[1], heure[2], .3 * (1 - q)), fond, .16 + q * .84), brume = mele(coul, heure[3], (.62 - q * .5) * (1 - nuit * .35));
        var c = teinte(l, coul, i === NB - 1 ? fond : brume), w = l.m * ech, hh = H * .8 * ech, dx = (W - w) / 2 - sx * 46 * pr, dy = base + dep - H * .12 - sy * 16 * pr;
        x.drawImage(c, dx, dy, w, hh); if (dy + hh < H) { x.fillStyle = css(i === NB - 1 ? fond : brume); x.fillRect(0, dy + hh - 1, W, H - dy - hh + 1); }
        /* nappes de brume entre les plans */
        if (i > 0 && i < NB - 1) { var et = W * (.9 + hasard(i) * .5), v = (t * .006 * (1 + i * .5) + hasard(i + 7) * W * 2) % (W + et * 2) - et * 1.5; x.globalAlpha = (.24 - q * .1) * (1 - nuit * .55); x.drawImage(bruit, v, dy + H * .16, et * 1.6, H * .2); x.globalAlpha = 1; }
      });
      /* voile sombre derrière les textes posés sur le ciel */
      var voile = Math.max(nuit * .36, fin * .3); if (voile > 0) { x.fillStyle = css(fond, voile); x.fillRect(0, 0, W, H); }
    }
    PF.mesure(function () { taille(); dessiner(performance.now()); });
    if (!PLEIN) { PF.defile(function () { dessiner(0); }); return; }
    var zones = tous('.hero,.vue-ciel');
    (function boucle(t) { if (!D.hidden) { var h = window.innerHeight; if (zones.some(function (z) { var r = z.getBoundingClientRect(); return r.bottom > -60 && r.top < h + 60; })) { dessiner(t); } } requestAnimationFrame(boucle); })(performance.now());
  }

  function constellation() {
    var z = $('skZ'), li = z ? tous('li', z) : []; if (li.length < 4 || z.querySelector('[data-ph-group]')) { return; }
    var c = z.querySelector('canvas'), x = c.getContext('2d'), k = Math.min(2, window.devicePixelRatio || 1), P = [], W = 0, H = 0, liens = [], sx = 0, sy = 0;
    z.classList.add('etoiles');
    PF.mesure(function () {
      W = z.clientWidth; var col = W > 1000 ? 4 : W > 620 ? 3 : 2, lig = Math.ceil(li.length / col), ph = W > 620 ? 118 : 88; H = lig * ph + 30; z.style.setProperty('--hz', H + 'px'); c.width = W * k; c.height = H * k;
      P = li.map(function (el, i) {
        var l = Math.floor(i / col), q = i % col, cw = W / col, n = l % 2 ? col - 1 - q : q; el.style.maxWidth = cw - 30 + 'px';
        var w = Math.min(el.offsetWidth, cw - 30), jeu = Math.max(0, cw - w - 30);
        return { el: el, x: n * cw + 6 + hasard(i + 3) * jeu, y: l * ph + 24 + (hasard(i + 40) - .5) * Math.min(46, ph - 60) + (n % 2 ? 14 : 0), d: .4 + hasard(i + 70) };
      });
      liens = []; P.forEach(function (a, i) { if (i) { liens.push([i - 1, i]); } if (i > col && hasard(i + 200) > .62) { liens.push([i, i - col - (i % 2)]); } });
    });
    PF.boucle(z, function (t) {
      var r = z.getBoundingClientRect(), h = window.innerHeight, p = borne((h * .92 - r.top) / Math.min(r.height * .8 + h * .1, h * .8)) * (li.length + .5);
      sx += (PF.pointeur.x - sx) * .06; sy += (PF.pointeur.y - sy) * .06;
      P.forEach(function (a) { a.cx = a.x + sx * 22 * a.d + Math.sin(t / 1900 + a.x) * 3; a.cy = a.y + sy * 16 * a.d + Math.cos(t / 2300 + a.y) * 3; });
      x.setTransform(k, 0, 0, k, 0, 0); x.clearRect(0, 0, W, H); x.lineWidth = 1; x.strokeStyle = 'rgba(200,206,255,.42)';
      liens.forEach(function (l) { var a = P[l[0]], b = P[l[1]], q = PF.doux(p - Math.max(l[0], l[1]) + .6); if (q <= 0) { return; } if (l[0] > l[1]) { var s = a; a = b; b = s; } x.beginPath(); x.moveTo(a.cx, a.cy); x.lineTo(a.cx + (b.cx - a.cx) * q, a.cy + (b.cy - a.cy) * q); x.stroke(); });
      P.forEach(function (a, i) {
        var q = borne(p - i + .4), s = 1 + .35 * Math.sin(t / 700 + i * 2), g; a.el.style.transform = 'translate3d(' + a.cx.toFixed(1) + 'px,' + (a.cy + 9).toFixed(1) + 'px,0)'; a.el.classList.toggle('on', q > .3);
        if (q <= 0) { return; } g = x.createRadialGradient(a.cx, a.cy, 0, a.cx, a.cy, 13 * s); g.addColorStop(0, 'rgba(235,238,255,' + q + ')'); g.addColorStop(.18, 'rgba(180,190,255,' + q * .7 + ')'); g.addColorStop(1, 'rgba(120,135,255,0)'); x.fillStyle = g; x.beginPath(); x.arc(a.cx, a.cy, 13 * s, 0, 7); x.fill();
      });
    });
  }

  function crete() {
    var pc = $('pc'); if (!pc) { return; }
    var svg = pc.firstElementChild, f = svg.querySelector('.fond'), tr = svg.querySelector('.trace'), g = svg.querySelector('g'), m = svg.querySelector('.marcheur'), et = tous('.pc-i', pc), ys = [], lg = 0, pts = [];
    PF.mesure(function () {
      var b = pc.getBoundingClientRect(), w = svg.getBoundingClientRect().width, d = 'M' + w * .5 + ' 0', px = w * .5, py = 0, xs = []; g.textContent = ''; ys = [];
      et.forEach(function (e, i) {
        var q = e.querySelector('h3').getBoundingClientRect(), y = q.top - b.top + Math.min(q.height, 40) / 2, X = w * (.93 - (i % 2 ? .06 : 0)), c = w * (.08 + hasard(i + 5) * .25), my = (py + y) / 2;   // un sommet à chaque étape, une vallée entre deux
        d += 'L' + (px + (c - px) * .55).toFixed(1) + ' ' + (py + (my - py) * .42).toFixed(1) + 'L' + (px + (c - px) * .62 + w * .07).toFixed(1) + ' ' + (py + (my - py) * .62).toFixed(1) + 'L' + c.toFixed(1) + ' ' + my.toFixed(1) + 'L' + (c + (X - c) * .5).toFixed(1) + ' ' + (my + (y - my) * .38).toFixed(1) + 'L' + (c + (X - c) * .48 - w * .05).toFixed(1) + ' ' + (my + (y - my) * .6).toFixed(1) + 'L' + X.toFixed(1) + ' ' + y.toFixed(1);
        px = X; py = y; ys.push(y); xs.push(X); var o = D.createElementNS('http://www.w3.org/2000/svg', 'circle'); o.setAttribute('cx', X); o.setAttribute('cy', y); o.setAttribute('r', 5); g.appendChild(o);
      });
      d += 'L' + w * .3 + ' ' + (py + (b.height - py) * .6) + 'L' + w * .5 + ' ' + b.height; f.setAttribute('d', d); tr.setAttribute('d', d); lg = tr.getTotalLength(); tr.style.strokeDasharray = lg;
      pts = []; for (var i = 0; i <= 160; i++) { var p = tr.getPointAtLength(lg * i / 160); pts.push(p.y); }
    });
    PF.defile(function (h) {
      var y = PLEIN ? h * .62 - pc.getBoundingClientRect().top : 1e6, i = 0; while (i < 160 && pts[i + 1] < y) { i++; }
      var u = i >= 160 ? 1 : borne((i + borne((y - pts[i]) / Math.max(1, pts[i + 1] - pts[i]))) / 160), p = tr.getPointAtLength(lg * u);
      tr.style.strokeDashoffset = lg * (1 - u); m.setAttribute('cx', p.x); m.setAttribute('cy', p.y); m.style.display = PLEIN ? '' : 'none';
      et.forEach(function (e, j) { e.classList.toggle('on', y > ys[j] - 30); });
    });
  }

  PF.pret(function () {
    paysage(); PF.titres(); if (PLEIN) { constellation(); } crete();
    var hs = D.querySelector('.hero-s'), h1 = hs.querySelector('h1'), sous = tous('.hero-job,.hero-a', hs), abP = $('abP'), pi = tous('.pi-c'), cad = tous('.pj-c .proj-gallery'), fo = $('fo'), av = $('av'), ca = av ? tous('.testi-card', av) : [];
    cad.forEach(function (g) { if (g.classList.contains('is-vert')) { g.style.maxWidth = 'min(100%,460px)'; g.style.margin = '0 auto'; } });
    PF.mesure(function () { var haut = pi.some(function (c) { return c.offsetHeight > window.innerHeight - 110; }); pi.forEach(function (c) { c.style.position = haut ? 'relative' : ''; c.style.top = haut ? 'auto' : ''; }); });   // texte plus haut que l'écran : pas d'empilement, il resterait caché
    if (PLEIN) {
      PF.defile(function (h) {
        var p = PF.avance($('hero'), h);                                                  // le nom s'enfonce derrière la brume pendant que la caméra monte
        sous.forEach(function (z) { z.style.opacity = borne(1 - p * 5).toFixed(3); z.style.visibility = p > .2 ? 'hidden' : ''; });
        h1.style.transform = 'translate3d(0,' + (p * h * .3).toFixed(1) + 'px,0) scale(' + (1 - p * .14).toFixed(4) + ')'; hs.style.opacity = borne(1.5 - p * 2.1).toFixed(3); hs.style.visibility = p > .72 ? 'hidden' : '';
        if (abP) { var r = abP.getBoundingClientRect(), q = PF.doux((h * .95 - r.top) / (h * .55)); abP.style.setProperty('--cp', ((1 - q) * 34).toFixed(2) + '%'); abP.firstElementChild.style.transform = 'translateY(' + (-10 * borne((h - r.top) / (h + r.height))).toFixed(2) + '%) scale(' + (1.25 - q * .25).toFixed(3) + ')'; }
        pi.forEach(function (c, i) { if (i === pi.length - 1) { return; } var n = pi[i + 1].getBoundingClientRect(), a = c.getBoundingClientRect(), q = borne(1 - (n.top - a.top - 18) / c.offsetHeight); c.style.transform = 'scale(' + (1 - q * .05 * Math.min(3, pi.length - 1 - i)).toFixed(4) + ')'; });
        cad.forEach(function (g) {
          var r = g.getBoundingClientRect(); if (r.bottom < -80 || r.top > h + 80) { return; }
          var q = PF.doux((h - r.top) / (h * .62)), c = (1 - q), im = tous(':scope > img', g); g.style.clipPath = 'inset(' + (c * 26).toFixed(2) + '% ' + (c * 24).toFixed(2) + '% round ' + (18 + c * 60).toFixed(0) + 'px)';
          im.forEach(function (x) { x.style.transform = 'scale(' + (1.22 - q * .16).toFixed(3) + ') translateY(' + ((r.top + r.height / 2 - h / 2) / h * -5).toFixed(2) + '%)'; });
          if (im.length > 1) { PF.photo(g, Math.min(im.length - 1, Math.floor(borne((h * .42 - r.top) / (r.height * .75)) * im.length))); }
        });
      });
    }
    if (fo && !fo.classList.contains('grille')) {
      var im = tous('.fo-i img', fo), gl = function () { if (!PLEIN) { return; } im.forEach(function (i) { var r = i.parentNode.getBoundingClientRect(); i.style.transform = 'translateX(' + ((r.left + r.width / 2) / window.innerWidth - .5).toFixed(3) * -12 + '%)'; }); };
      fo.addEventListener('scroll', function () { requestAnimationFrame(gl); }, { passive: true }); PF.mesure(gl);
      if (PF.souris) { var dx = null, sl = 0; fo.style.cursor = 'grab'; fo.addEventListener('pointerdown', function (e) { if (e.pointerType === 'mouse' && !e.target.closest('a')) { dx = e.clientX; sl = fo.scrollLeft; fo.style.scrollSnapType = 'none'; e.preventDefault(); } }); window.addEventListener('pointermove', function (e) { if (dx !== null) { fo.scrollLeft = sl - (e.clientX - dx); } }); window.addEventListener('pointerup', function () { if (dx !== null) { dx = null; fo.style.scrollSnapType = ''; } }); }
    }
    if (av) {
      PF.mesure(function () {
        av.classList.remove('fixe'); ca.forEach(function (c) { c.style.cssText = ''; }); var h = window.innerHeight;
        av.classList.toggle('fixe', PLEIN && ca.length > 1 && !av.querySelector('[data-ph-group]') && ca.every(function (c) { return c.offsetHeight < h - 130; })); av.style.setProperty('--na', ca.length);
      });
      PF.defile(function (h) {
        if (!av.classList.contains('fixe')) { return; } var p = PF.avance(av, h) * ca.length;
        ca.forEach(function (c, i) {
          var d = p - i, e = i === 0 ? 1 : PF.doux((d + .12) / .3), s = i === ca.length - 1 ? 0 : PF.doux((d - .82) / .24), o = e * (1 - s);
          c.style.opacity = o.toFixed(3); c.style.visibility = o < .02 ? 'hidden' : ''; c.style.filter = o > .98 ? '' : 'blur(' + ((1 - o) * 12).toFixed(1) + 'px)'; c.style.transform = 'translateY(calc(-50% + ' + ((1 - e) * 90 - s * 90).toFixed(1) + 'px)) scale(' + (1 - (1 - e) * .12 + s * .08).toFixed(3) + ')';
        });
      });
    }
    /* coins arrondis là où un panneau rencontre le paysage */
    var secs = tous('body > section'); function coins() { secs.forEach(function (s, i) { var c = s.classList.contains('vue-ciel') || s.id === 'hero', a = secs[i - 1], b = secs[i + 1]; if (c) { return; } var v = function (z) { return z && (z.classList.contains('vue-ciel') || z.id === 'hero'); }; s.classList.toggle('nappe', !!v(a)); s.classList.toggle('nappe-f', !!v(b)); }); } coins();
  });
})();
