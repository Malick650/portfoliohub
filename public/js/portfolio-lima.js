/**
 * MODÈLE « LIMA » — mises en scène (D-065). Socle : portfolio-scene.js. Vue : resources/views/portfolio/templates/lima.php.
 *   ouverture    lettres qui rebondissent, fuient le pointeur, puis s'éparpillent au défilement
 *   formes       un contour (cercle, fleur, carré, étoile, trèfle…) qui se transforme sans coupure ; elles suivent les atouts
 *   compétences  rangées géantes entraînées et penchées par la vitesse     parcours  balle qui saute d'étape en étape
 *   projets      manège en 3D     services  lettres mélangées qui se remettent en ordre     avis  cartes en éventail
 */
(function () {
  'use strict';
  var D = document, PF = window.PF, $ = PF.$, tous = PF.tous, borne = PF.borne, MODE = PF.mode, PLEIN = MODE === 'full';

  /* ── formes : rayon selon l'angle ; mélanger deux formes = mélanger deux rayons ── */
  function carre(a) { return 78 / Math.max(Math.abs(Math.cos(a)), Math.abs(Math.sin(a))); }
  var FORMES = [
    function (a) { return 62 + 30 * Math.abs(Math.cos(2 * a)); },                       // fleur à quatre pétales
    function (a) { return 74 + 20 * Math.cos(8 * a); },                                 // rosace
    function (a) { return Math.min(98, carre(a)); },                                    // carré
    function (a) { return 40 + 56 * Math.pow(Math.abs(Math.cos(2.5 * a)), 1.6); },      // étoile
    function () { return 86; },                                                         // disque
    function (a) { return 52 + 44 * Math.pow(Math.abs(Math.sin(1.5 * a)), .7); }        // trèfle
  ];
  function trace(p, ech) {
    var n = FORMES.length, i = Math.floor(p), t = PF.doux((p - i - .2) / .6), f = FORMES[((i % n) + n) % n], g = FORMES[(((i + 1) % n) + n) % n], d = '';
    for (var k = 0; k < 96; k++) { var a = k / 96 * Math.PI * 2, r = f(a) * (1 - t) + g(a) * t, x = Math.cos(a) * r, y = Math.sin(a) * r; if (ech) { x = .5 + x / 200; y = .5 + y / 200; } d += (k ? 'L' : 'M') + x.toFixed(ech ? 4 : 1) + ' ' + y.toFixed(ech ? 4 : 1); }
    return d + 'Z';
  }
  function forme(svg, p, rot) { var c = svg.firstElementChild; c.setAttribute('d', trace(p)); c.setAttribute('transform', 'rotate(' + rot.toFixed(1) + ')'); }

  function ouverture() {
    var hero = $('hero'), h1 = hero.querySelector('h1'), F = tous('.fo-m', hero), bas = hero.querySelector('.hero-b');
    if (!PLEIN) {
      PF.mesure(function () { placer(); F.forEach(function (s, i) { forme(s, +s.getAttribute('data-forme'), i * 20); s.style.transform = 'translate(' + s.px + 'px,' + s.py + 'px)'; }); }); return;
    }
    hero.classList.add('fixe');
    var L = PF.couper(h1, true).map(function (el, i) { return { el: el, i: i, x: 0, y: 0, vx: 0, vy: 0, dx: Math.sin(i * 12.9) * 1.3, dy: Math.cos(i * 7.3), r: Math.sin(i * 4.1) }; }), t0 = 0, souris = { x: -999, y: -999 };
    if (PF.souris) { hero.addEventListener('pointermove', function (e) { souris.x = e.clientX; souris.y = e.clientY; }); hero.addEventListener('pointerleave', function () { souris.x = -999; }); }
    /** Les formes se posent au bord des lignes du nom, là où il reste de la place */
    function placer() {
      var b = hero.firstElementChild.getBoundingClientRect(), l = tous(':scope > span', h1), a = l[0].getBoundingClientRect(), z = l[l.length - 1].getBoundingClientRect(), t = F[0].getBoundingClientRect().width;
      F[0].px = Math.min(b.width - t * .9, a.right - b.left + t * .1); F[0].py = Math.max(70, a.top - b.top - t * .25);
      F[1].px = l.length > 1 ? Math.max(-t * .2, z.left - b.left - t * 1.1) : b.width * .1; F[1].py = z.top - b.top + z.height * .25;
      if (l.length > 1 && z.left - b.left < t * 1.05) { var k = bas.getBoundingClientRect(); F[1].px = b.width > 760 ? (b.width - t) / 2 : b.width - t * 1.25; F[1].py = Math.min(b.height - t * 1.05, (b.width > 760 ? z.bottom + t * .12 : k.bottom + 16) - b.top); }   // pas la place à gauche : entre le métier et les boutons ; téléphone : sous les boutons
      F.forEach(function (s) { s.style.left = s.style.top = 0; });
    }
    function repos() { L.forEach(function (o) { o.el.style.transform = ''; }); placer(); L.forEach(function (o) { var r = o.el.getBoundingClientRect(); o.cx = r.left + r.width / 2; o.cy = r.top + r.height / 2; }); }
    /** Rebond à la pose d'une lettre */
    function rebond(x) { if (x >= 1) { return 1; } var n = 7.5625, d = 2.75; if (x < 1 / d) { return n * x * x; } if (x < 2 / d) { x -= 1.5 / d; return n * x * x + .75; } if (x < 2.5 / d) { x -= 2.25 / d; return n * x * x + .9375; } x -= 2.625 / d; return n * x * x + .984375; }
    var mesure = false;
    PF.mesure(function () { mesure = false; });
    PF.boucle(hero, function (t) {
      var h = window.innerHeight, w = window.innerWidth, p = PF.avance(hero, h);
      if (!mesure && p === 0) { repos(); mesure = true; }
      if (!t0) { t0 = t; }
      var q = PF.doux(p * 1.15);
      L.forEach(function (o) {
        var e = PF.calme ? 1 : rebond(borne((t - t0 - 120 - o.i * 55) / 1000)), fx = 0, fy = 0;
        if (o.cx !== undefined && p < .05) { var dx = o.cx - souris.x, dy = o.cy - souris.y, d = Math.hypot(dx, dy), R = 170; if (d < R && d > 1) { var f = (1 - d / R) * 70; fx = dx / d * f; fy = dy / d * f; } }
        o.vx = (o.vx + (fx - o.x) * .14) * .78; o.vy = (o.vy + (fy - o.y) * .14) * .78; o.x += o.vx; o.y += o.vy;
        o.el.style.transform = 'translate3d(' + (o.x + o.dx * q * w * .7).toFixed(1) + 'px,' + (o.y - (1 - e) * h * .75 + (o.dy * .55 - .35) * q * h * 1.3).toFixed(1) + 'px,0) rotate(' + (o.x * .25 + (1 - e) * o.r * 90 + o.r * q * 240).toFixed(1) + 'deg) scale(' + (1 + q * (1 + o.r) * .8).toFixed(3) + ')';
        o.el.style.opacity = borne(1.25 - q * 1.25).toFixed(3);
      });
      F.forEach(function (s, i) {
        var e = PF.calme ? 1 : PF.doux((t - t0 - 900 - i * 200) / 700), y = PF.pointeur;
        forme(s, +s.getAttribute('data-forme') + t / 2600 + p * 3, t / 40 * (i ? -1 : 1) + p * 260);
        s.style.transform = 'translate3d(' + (s.px + y.x * (i ? -40 : 40) + (i ? 1 : -1) * q * w * .3).toFixed(1) + 'px,' + (s.py + y.y * 30 + q * (i ? -h * .3 : h * .28)).toFixed(1) + 'px,0) scale(' + (e * (1 + q * 1.8)).toFixed(3) + ')';
      });
      bas.style.opacity = borne(1 - p * 3.5); bas.style.visibility = p > .32 ? 'hidden' : '';
    });
  }

  PF.pret(function () {
    ouverture(); PF.titres(true);

    var bio = $('abBio'), abP = $('abP'), cf = $('clipForme');
    if (bio && PLEIN) { var mb = PF.couper(bio); PF.defile(function (h) { var r = bio.getBoundingClientRect(), n = Math.round(borne((h * .82 - r.top) / (r.height + h * .25)) * mb.length); mb.forEach(function (w, i) { w.classList.toggle('on', i < n); }); }); }
    if (abP) {
      if (!PLEIN) { cf.setAttribute('d', trace(4, true)); abP.style.clipPath = 'none'; abP.style.clipPath = ''; }
      else { PF.boucle(abP, function (t) { var r = abP.getBoundingClientRect(); cf.setAttribute('d', trace(.5 + t / 3800 + r.top / window.innerHeight, true)); }); }
    }

    /* ── compétences ── */
    var rg = tous('.sk-r ul');
    if (PLEIN && rg.length) {
      rg.forEach(function (u) { var c = Array.prototype.slice.call(u.children), l = u.scrollWidth; if (!l) { return; } u.pas = l; for (var t = l; t < window.screen.width + l; t += l) { c.forEach(function (x) { var k = x.cloneNode(true); k.setAttribute('aria-hidden', 'true'); u.appendChild(k); }); } });
      var pos = 0, vit = 0, dy = window.scrollY;
      PF.mesure(function () { rg.forEach(function (u) { var n = u.querySelectorAll(':scope > li:not([aria-hidden])'); u.pas = n[n.length - 1].offsetLeft + n[n.length - 1].offsetWidth - n[0].offsetLeft; }); });
      PF.boucle($('competences'), function (t, d) {
        var y = window.scrollY; vit += ((y - dy) - vit) * .12; dy = y; pos += d * .05 + vit * .9;
        rg.forEach(function (u, i) { var x = pos * (1 + i * .18) % u.pas; if (x < 0) { x += u.pas; } u.style.transform = 'translate3d(' + (i % 2 ? x - u.pas : -x).toFixed(1) + 'px,0,0) skewX(' + Math.max(-16, Math.min(16, vit * (i % 2 ? .5 : -.5))).toFixed(2) + 'deg)'; });
      });
    }

    /* ── atouts ── */
    var pf = $('piF'), pc = tous('.pi-c');
    if (pf && pc.length) {
      var T = ['v', 'o', 'r', 'l', 'b'], dern = -1;
      var dess = function (t) {
        var h = window.innerHeight, a = 0;
        pc.forEach(function (x, i) { var r = x.getBoundingClientRect(); a = Math.max(a, i === 0 ? 0 : borne((h * .75 - r.top) / (h * .5)) * i > i - 1 ? i - 1 + borne((h * .75 - r.top) / (h * .5)) : 0); });
        forme(pf, a, (t || 0) / 60 + a * 90);
        var k = Math.round(a) % 5; if (k !== dern) { dern = k; pf.firstElementChild.setAttribute('fill', 'url(#g-' + T[k] + ')'); }
      };
      if (PLEIN) { PF.boucle($('pi'), dess); } else { PF.defile(function () { dess(0); }); }
    }

    /* ── parcours ── */
    var ba = $('balle'), bp = $('pc'), et = tous('.pc-i');
    if (ba && et.length) {
      var ys = [], tb = 0, lx = 0;
      PF.mesure(function () { var b = bp.getBoundingClientRect(); tb = ba.offsetWidth; lx = Math.max(0, parseFloat(getComputedStyle(bp).paddingLeft) - tb - 24); ys = et.map(function (x) { var q = x.querySelector('h3').getBoundingClientRect(); return q.top - b.top + 4; }); });
      PF.defile(function (h) {
        var b = bp.getBoundingClientRect(), y = h * .5 - b.top, i = 0;
        while (i < ys.length - 1 && y > ys[i + 1]) { i++; }
        var a = ys[i], z = ys[Math.min(ys.length - 1, i + 1)], q = z > a ? borne((y - a) / (z - a)) : 0;
        if (!PLEIN) { q = 0; }
        q = PF.doux((q - .25) / .6);
        var saut = Math.sin(q * Math.PI), ecr = 1 - Math.max(0, 1 - Math.min(q, 1 - q) * 9) * (q > 0 && q < 1 ? .22 : 0);
        ba.style.transform = 'translate3d(' + (saut * lx).toFixed(1) + 'px,' + (a + (z - a) * (q * q * .55 + q * .45) - saut * 40).toFixed(1) + 'px,0) scale(' + (2 - ecr).toFixed(3) + ',' + ecr.toFixed(3) + ') rotate(' + (q * 360).toFixed(0) + 'deg)';
      });
    }

    /* ── projets ── */
    var pjS = $('pjS'), pj = tous('.pj-c');
    if (pjS) {
      var cad = pj.map(function (c) { var g = c.querySelector('.proj-gallery'); PF.ratio(g, .75, 1.7); return g; }), R = 0, pas = 0;
      PF.mesure(function () {
        var w = window.innerWidth, h = window.innerHeight, fixe = PLEIN && pj.length > 1 && h >= 560 && !pjS.querySelector('[data-ph-group]');
        pjS.classList.toggle('fixe', fixe); pjS.style.setProperty('--np', pj.length);
        if (!fixe) { cad.forEach(function (g) { g.style.transform = ''; }); pj.forEach(function (c) { c.classList.remove('actif'); }); return; }
        var hc = Math.min(h * .5, w < 900 ? w * .92 : 520), lc = Math.min(w < 900 ? w * .78 : w * .46, hc * 1.5);
        pas = Math.PI * 2 / Math.max(6, pj.length); R = lc * .62 / Math.tan(pas / 2);
        pjS.style.setProperty('--hc', hc.toFixed(0) + 'px'); pjS.style.setProperty('--lc', lc.toFixed(0) + 'px'); pjS.style.setProperty('--lt', Math.max(lc, w < 900 ? 0 : 860).toFixed(0) + 'px'); pjS.style.setProperty('--per', (w < 900 ? 900 : 1500) + 'px');
      });
      PF.defile(function (h) {
        if (!pjS.classList.contains('fixe')) { return; }
        var n = pj.length, p = PF.avance(pjS, h) * n, i = Math.min(n - 1, Math.floor(p)), f = p - i, pos = Math.min(n - 1, i + PF.doux((f - .55) / .45)), act = Math.round(pos);
        cad.forEach(function (g, k) {
          var a = (k - pos) * pas, c = Math.cos(a);
          g.style.transform = 'translate3d(' + (Math.sin(a) * R).toFixed(1) + 'px,' + (Math.abs(Math.sin(a)) * -18).toFixed(1) + 'px,' + ((c - 1) * R).toFixed(1) + 'px) rotateY(' + (a * 180 / Math.PI).toFixed(2) + 'deg)';
          g.style.setProperty('--ombre', borne((1 - c) * 1.1).toFixed(3)); g.style.visibility = Math.abs(a) > Math.PI * .62 ? 'hidden' : '';
          pj[k].style.zIndex = k === act ? '' : Math.round(c * 2); pj[k].classList.toggle('actif', k === act);
        });
        PF.photo(cad[act], Math.floor(borne(f / .55) * tous(':scope > img', cad[act]).length * .999));
      });
    }

    /* ── services : le titre se remet en ordre ── */
    if (PLEIN && !PF.calme) {
      var ALP = 'abcdefghijklmnopqrstuvwxyz{}+*';
      PF.vu(tous('.sv-h > span:first-child'), function (s) {
        if (s.children.length) { return; }                                             // texte mis en forme par la personne : on n'y touche pas
        var txt = s.textContent, t0 = performance.now(); s.setAttribute('aria-label', txt); s.style.minHeight = s.offsetHeight + 'px';
        (function f(t) { var n = Math.floor((t - t0) / 1000 * Math.max(18, txt.length)), r = ''; for (var i = 0; i < txt.length; i++) { r += i < n || txt[i] === ' ' ? txt[i] : ALP[Math.floor(Math.random() * ALP.length)]; } s.textContent = r; if (n < txt.length) { requestAnimationFrame(f); } else { s.textContent = txt; s.removeAttribute('aria-label'); } })(t0);
      });
    }

    PF.vu(tous('.fo-c'), function (x) { x.classList.add('vu'); });

    /* ── avis : éventail ── */
    var av = $('av');
    if (av) {
      var ca = tous('.testi-card', av);
      var ev = function () { if (!PLEIN) { return; } var m = window.innerWidth / 2; ca.forEach(function (c) { var x = (c.offsetLeft - av.scrollLeft + c.offsetWidth / 2 - m) / window.innerWidth; c.style.transform = 'translateY(' + (x * x * 120).toFixed(1) + 'px) rotate(' + Math.max(-14, Math.min(14, x * 13)).toFixed(2) + 'deg) scale(' + (1 - Math.min(.16, Math.abs(x) * .16)).toFixed(3) + ')'; }); };
      av.addEventListener('scroll', function () { requestAnimationFrame(ev); }, { passive: true }); PF.mesure(ev);
      if (PF.souris) {                                                                   // à la souris : on attrape et on tire
        var sx = null, sl = 0; av.style.cursor = 'grab';
        av.addEventListener('pointerdown', function (e) { if (e.pointerType === 'mouse' && !e.target.closest('a,button,video,.pfi')) { sx = e.clientX; sl = av.scrollLeft; av.style.scrollSnapType = 'none'; e.preventDefault(); } });
        window.addEventListener('pointermove', function (e) { if (sx !== null) { av.scrollLeft = sl - (e.clientX - sx); } });
        window.addEventListener('pointerup', function () { if (sx !== null) { sx = null; av.style.scrollSnapType = ''; } });
      }
    }

    var fin = D.querySelector('.ct .fo-m');
    if (fin) { if (PLEIN) { PF.boucle($('contact'), function (t) { forme(fin, 1 + t / 2400, t / 50); }); } else { forme(fin, 1, 0); } }
  });
})();
