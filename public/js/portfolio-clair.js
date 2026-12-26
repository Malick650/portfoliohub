/**
 * MODÈLE « CLAIR » — mises en scène (D-065). Socle : portfolio-scene.js. Vue : resources/views/portfolio/templates/clair.php.
 *   ouverture    les lettres du nom sont percées dans le blanc ; le défilement fait passer À TRAVERS une lettre, jusqu'à la photo entière
 *   compétences  pastilles soumises à la gravité (Matter.js), qu'on attrape à la souris ou qu'on fait sauter du doigt
 *   atouts       panneaux qui s'ouvrent     parcours  un trait se dessine d'étape en étape     projets  pile de tirages qui s'envolent
 *   services     la couleur monte dans la ligne     formations  fiches qui se relèvent     avis  une voix à la fois     contact  sous la page
 */
(function () {
  'use strict';
  var D = document, PF = window.PF, $ = PF.$, tous = PF.tous, borne = PF.borne, MODE = PF.mode, PLEIN = MODE === 'full';

  /* ── ouverture ── */
  function fenetre() {
    var hero = $('hero'), toile = $('trou'), h1 = hero.querySelector('h1'), bas = hero.querySelector('.hero-b'), photo = hero.querySelector('.hero-f img'), c = toile.getContext('2d'), L = [], W, H, k, police, esp, cible, fond;
    if (!c) { return; }
    hero.classList.add('trou-pret'); if (PLEIN) { hero.classList.add('fixe'); }
    function mesurer() {
      var b = toile.getBoundingClientRect(), st = getComputedStyle(h1);
      W = b.width; H = b.height; k = Math.min(2, window.devicePixelRatio || 1); toile.width = W * k; toile.height = H * k;
      police = st.fontWeight + ' ' + st.fontSize + ' ' + st.fontFamily; esp = st.letterSpacing;
      fond = getComputedStyle(D.body).backgroundColor;
      c.setTransform(1, 0, 0, 1, 0, 0); regler(c);
      L = tous('span', h1).map(function (s) {
        var r = s.getBoundingClientRect(), t = s.textContent, m = c.measureText(t), a = m.fontBoundingBoxAscent || r.height * .8, d = m.fontBoundingBoxDescent || r.height * .2;
        return { t: t, x: r.left - b.left + (r.width - m.width) / 2, y: r.top - b.top + (r.height - a - d) / 2 + a };
      });
      cible = viser();
    }
    function regler(x) { x.font = police; if ('fontStretch' in x) { x.fontStretch = 'expanded'; } if ('letterSpacing' in x) { x.letterSpacing = esp; } }
    /** Le point le plus « épais » des lettres, au plus près du centre : c'est là qu'on traverse */
    function viser() {
      if (!(W > 0 && H > 0)) { return { s: -1, x: 0, y: 0 }; }   // page préparée cachée (aperçu de l'éditeur) : mesurée de nouveau à l'affichage
      var f = 220 / W, o = D.createElement('canvas'); o.width = 220; o.height = Math.max(1, Math.round(H * f));
      var x = o.getContext('2d', { willReadFrequently: true }); x.scale(f, f); regler(x); L.forEach(function (l) { x.fillText(l.t, l.x, l.y); });
      var d = x.getImageData(0, 0, o.width, o.height).data, best = { s: -1, x: W / 2, y: H / 2 }, w = o.width, h = o.height;
      function plein(i, j) { return i >= 0 && j >= 0 && i < w && j < h && d[(j * w + i) * 4 + 3] > 200; }
      for (var j = 0; j < h; j += 1) { for (var i = 0; i < w; i += 1) {
        if (!plein(i, j)) { continue; }
        var r = 1; while (r < 14 && plein(i + r, j) && plein(i - r, j) && plein(i, j + r) && plein(i, j - r)) { r++; }
        var s = r * 10 - Math.hypot(i - w / 2, j - h / 2) * .16; if (s > best.s) { best = { s: s, x: (i + .5) / f, y: (j + .5) / f }; }
      } }
      return best;
    }
    function dessiner(p) {
      var z = borne(p / .72), s = Math.exp(Math.pow(z, 1.5) * Math.log(70)), g = PF.doux(z);
      c.setTransform(k, 0, 0, k, 0, 0); c.globalCompositeOperation = 'source-over'; c.clearRect(0, 0, W, H);
      if (z < 1) {
        c.fillStyle = fond; c.fillRect(0, 0, W, H); c.globalCompositeOperation = 'destination-out';
        // la cible glisse vers le centre pendant l'agrandissement
        c.translate(cible.x + (W / 2 - cible.x) * g, cible.y + (H / 2 - cible.y) * g); c.scale(s, s); c.translate(-cible.x, -cible.y);
        regler(c); L.forEach(function (l) { c.fillText(l.t, l.x, l.y); });
      }
      if (!PLEIN) { return; }
      if (photo) { photo.style.transform = 'scale(' + (1.25 - PF.doux(p) * .25).toFixed(4) + ')'; }
      bas.style.opacity = borne(1 - p * 6); bas.style.visibility = p > .2 ? 'hidden' : '';
    }
    function refaire() { mesurer(); dessiner(PLEIN ? PF.avance(hero, window.innerHeight) : 0); }
    PF.mesure(refaire);
    if (window.MutationObserver) { new MutationObserver(refaire).observe(h1, { subtree: true, childList: true, characterData: true }); }   // nom réécrit en direct (démonstration de l'accueil)
    if (PLEIN) { PF.defile(function (h) { if (L.length && hero.getBoundingClientRect().bottom > -50) { dessiner(PF.avance(hero, h)); } }); }
  }

  /* ── compétences ── */
  function gravite() {
    var z = $('skZ'), M = window.Matter; if (!z || !M) { return; }
    var li = tous('li', z); if (li.length < 3) { return; }
    var E = M.Engine.create(), corps = [], murs = [], W, H, tenu = null, derY = window.scrollY;
    E.gravity.y = 1.1;
    function poser(premier) {
      z.classList.remove('chute'); M.Composite.clear(E.world, false); corps = []; tenu = null;
      W = z.clientWidth;
      var t = li.map(function (x) { x.style.whiteSpace = 'nowrap'; x.style.transform = ''; return { w: Math.min(W - 8, x.offsetWidth), h: x.offsetHeight }; });
      var aire = t.reduce(function (a, x) { return a + x.w * x.h; }, 0);
      H = Math.round(Math.max(260, Math.min(window.innerHeight * .72, aire / W * 1.9 + 150)));
      z.style.setProperty('--hz', H + 'px'); z.classList.add('chute');
      var o = { isStatic: true, friction: .6 };
      murs = [M.Bodies.rectangle(W / 2, H + 40, W + 400, 80, o), M.Bodies.rectangle(-40, H / 2 - 1500, 80, H + 4000, o), M.Bodies.rectangle(W + 40, H / 2 - 1500, 80, H + 4000, o)];
      li.forEach(function (x, i) {
        var a = t[i], b = M.Bodies.rectangle(a.w / 2 + 6 + ((i * 97) % 100) / 100 * Math.max(0, W - a.w - 12), -80 - i * 90, a.w, a.h, { chamfer: { radius: a.h / 2 - 1 }, restitution: .32, friction: .25, density: .0016, angle: ((i % 5) - 2) * .16 });
        x.style.width = a.w + 'px'; corps.push({ b: b, el: x, w: a.w, h: a.h });
      });
      M.Composite.add(E.world, murs.concat(corps.map(function (c) { return c.b; })));
      if (premier !== true) { for (var i = 0; i < 240; i++) { M.Engine.update(E, 16); } }
      peindre();
    }
    function peindre() { corps.forEach(function (c) { c.el.style.transform = 'translate(' + (c.b.position.x - c.w / 2).toFixed(1) + 'px,' + (c.b.position.y - c.h / 2).toFixed(1) + 'px) rotate(' + c.b.angle.toFixed(3) + 'rad)'; }); }
    function point(e) { var r = z.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
    li.forEach(function (x, i) {
      x.addEventListener('pointerdown', function (e) {
        var b = corps[i].b;
        if (e.pointerType !== 'mouse') { M.Body.setVelocity(b, { x: (i % 2 ? 5 : -5), y: -13 }); M.Body.setAngularVelocity(b, .12); return; }   // au doigt : un saut, la page continue de défiler
        e.preventDefault(); tenu = M.Constraint.create({ pointA: point(e), bodyB: b, stiffness: .12, damping: .1, length: 0 }); M.Composite.add(E.world, tenu);
      });
    });
    window.addEventListener('pointermove', function (e) { if (tenu) { tenu.pointA = point(e); } });
    window.addEventListener('pointerup', function () { if (tenu) { M.Composite.remove(E.world, tenu); tenu = null; } });
    var larg = 0;
    PF.mesure(function () { if (z.clientWidth !== larg) { var p = larg === 0 && !PF.calme; larg = z.clientWidth; poser(p); } });
    PF.boucle(z, function (t, d) {
      // le défilement secoue la pile
      var y = window.scrollY, dv = y - derY; derY = y;
      if (Math.abs(dv) > 30) { corps.forEach(function (c, i) { if ((i + Math.round(t)) % 3 === 0 && c.b.position.y > H * .4) { M.Body.applyForce(c.b, c.b.position, { x: 0, y: -Math.min(.03, Math.abs(dv) * .00022) * c.b.mass * .5 }); } }); }
      M.Engine.update(E, Math.min(20, d)); peindre();
    });
  }

  PF.pret(function () {
    fenetre(); PF.titres();

    tous('[data-compte]').forEach(function (b) {
      var n = +b.getAttribute('data-compte'); if (!PLEIN || PF.calme) { return; }
      b.textContent = '0';
      PF.vu([b], function () { var t0 = performance.now(); (function f(t) { var p = borne((t - t0) / 1600); b.textContent = Math.round(n * (1 - Math.pow(1 - p, 4))); if (p < 1) { requestAnimationFrame(f); } })(t0); });
    });
    if (PLEIN) { gravite(); }

    /* ── atouts ── */
    var pi = $('pi');
    if (pi) {
      var pc = tous('.pi-c', pi);
      if (pc.length > 5 || pi.querySelector('[data-ph-group]') || pc.some(function (x) { return x.textContent.length > 420; })) { pi.classList.add('liste'); }
      else { pc.forEach(function (x) { ['pointerenter', 'focus', 'click'].forEach(function (v) { x.addEventListener(v, function () { pc.forEach(function (y) { y.classList.toggle('actif', y === x); }); }); }); }); }
      if (!PF.grand()) {
        var o = new IntersectionObserver(function (es) { es.forEach(function (x) { x.target.classList.toggle('actif', x.isIntersecting); }); }, { root: pi, threshold: .7 });
        if (!pi.classList.contains('liste')) { pc.forEach(function (x) { o.observe(x); }); }
      }
    }

    /* ── parcours : courbe qui passe par chaque point ── */
    var bp = $('pc');
    if (bp) {
      var et = tous('.pc-i', bp), P = tous('path', bp), long = 0, ys = [];
      PF.mesure(function () {
        var b = bp.getBoundingClientRect(), pts = et.map(function (x) { var r = x.getBoundingClientRect(); return [r.left - b.left - 25, r.top - b.top + 17]; });
        ys = pts.map(function (p) { return p[1]; });
        var der = et[et.length - 1].getBoundingClientRect(), d = 'M' + pts[0].join(' ');
        pts.push([pts[pts.length - 1][0], der.bottom - b.top - 40]);
        for (var i = 1; i < pts.length; i++) { var m = (pts[i][1] + pts[i - 1][1]) / 2; d += ' C' + pts[i - 1][0] + ' ' + m + ' ' + pts[i][0] + ' ' + m + ' ' + pts[i].join(' '); }
        P.forEach(function (x) { x.setAttribute('d', d); }); long = P[1].getTotalLength(); P[1].style.strokeDasharray = long; if (!PLEIN) { P[1].style.strokeDashoffset = 0; et.forEach(function (x) { x.classList.add('on'); }); }
      });
      if (PLEIN) {
        PF.defile(function (h) {
          var b = bp.getBoundingClientRect(), y = h * .62 - b.top; if (b.bottom < -h || b.top > h * 2 || !long) { return; }
          // longueur du trait atteinte à cette hauteur
          var a = 0, z = long; for (var i = 0; i < 14; i++) { var m = (a + z) / 2; if (P[1].getPointAtLength(m).y < y) { a = m; } else { z = m; } }
          P[1].style.strokeDashoffset = long - a; et.forEach(function (x, i) { x.classList.toggle('on', ys[i] <= y + 4); });
        });
      }
    }

    /* ── projets : la carte du dessus s'envole ── */
    var pjS = $('pjS'), pj = tous('.pj-c');
    if (pjS) {
      var cad = pj.map(function (c) { var g = c.querySelector('.proj-gallery'); PF.ratio(g, .9, 1.7); return g; });
      PF.mesure(function () {
        var fixe = PLEIN && pj.length > 1 && window.innerHeight >= 560 && !pjS.querySelector('[data-ph-group]');
        pjS.classList.toggle('fixe', fixe); pjS.style.setProperty('--np', pj.length);
        pj.forEach(function (c, i) { c.style.zIndex = fixe ? pj.length - i : ''; if (!fixe) { c.style.transform = c.style.visibility = ''; } });
      });
      PF.defile(function (h) {
        if (!pjS.classList.contains('fixe')) { return; }
        var p = PF.avance(pjS, h) * (pj.length - .35), a = Math.min(pj.length - 1, Math.floor(p));
        pj.forEach(function (c, i) {
          var d = p - i, sens = i % 2 ? 1 : -1, t;
          if (d > 0 && i < pj.length - 1) { t = PF.doux((d - .35) / .65); c.style.transform = 'translate3d(' + (sens * t * 125).toFixed(2) + 'vw,' + (-t * 14).toFixed(2) + 'vh,0) rotate(' + (sens * t * 24).toFixed(2) + 'deg)'; c.style.visibility = t >= 1 ? 'hidden' : ''; }
          else { var n = Math.max(0, i - p), q = Math.min(3, Math.max(0, n - 0) - (n > 0 && i - a === 1 ? PF.doux((p - a - .35) / .65) - (p - a) : 0)); c.style.visibility = n > 3.2 ? 'hidden' : ''; c.style.transform = 'translate3d(0,' + (q * 15).toFixed(1) + 'px,0) scale(' + (1 - q * .035).toFixed(4) + ') rotate(' + (n > 0 ? sens * Math.min(1, q) * 1.6 : 0).toFixed(2) + 'deg)'; }
        });
        PF.photo(cad[a], Math.floor(borne((p - a) / .5) * tous(':scope > img', cad[a]).length * .999));
      });
    }

    /* ── services ── */
    var sv = tous('#sv li');
    if (sv.length) {
      if (PF.souris) { sv.forEach(function (x) { x.addEventListener('pointerenter', function () { x.classList.add('plein'); }); x.addEventListener('pointerleave', function () { x.classList.remove('plein'); }); }); }
      else if (MODE !== 'none') { PF.defile(function (h) { sv.forEach(function (x) { var r = x.getBoundingClientRect(); x.classList.toggle('plein', r.top < h * .5 && r.bottom > h * .5); }); }); }
    }

    tous('.fo-c').forEach(function (x, i) { x.style.setProperty('--k', i % 3); });
    PF.vu(tous('.fo-c'), function (x) { x.classList.add('vu'); });

    /* ── avis ── */
    var av = $('av'), ca = tous('.testi-card', av || D);
    if (av && ca.length > 1 && !av.querySelector('[data-ph-group]')) {
      var ix = 0, min = 0;
      var aller = function (n) { ix = (n + ca.length) % ca.length; ca.forEach(function (x, i) { x.classList.toggle('actif', i === ix); }); $('avN').textContent = (ix + 1) + ' sur ' + ca.length; };
      var auto = function () { clearInterval(min); if (PLEIN && !av.querySelector('.pfi')) { min = setInterval(function () { if (!av.matches(':hover,:focus-within') && !D.hidden) { $('avN').setAttribute('aria-live', 'off'); aller(ix + 1); } }, 6500); } };
      av.classList.add('un'); aller(0); auto();
      tous('[data-pas]', av).forEach(function (b) { b.addEventListener('click', function () { $('avN').setAttribute('aria-live', 'polite'); aller(ix + +b.getAttribute('data-pas')); auto(); }); });
      var x0 = null; av.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
      av.addEventListener('touchend', function (e) { var d = e.changedTouches[0].clientX - x0; if (Math.abs(d) > 50) { aller(ix + (d < 0 ? 1 : -1)); auto(); } }, { passive: true });
    }

    /* ── contact : fixé sous la page, seulement s'il tient dans l'écran ── */
    var ct = $('contact');
    PF.mesure(function () { ct.classList.toggle('dessous', PLEIN && ct.offsetHeight <= window.innerHeight); });
  });
})();
