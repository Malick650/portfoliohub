/*
 * Modèle Mack « cinéma » (D-115) : la page se regarde comme un plan-séquence quand on la fait défiler.
 * Une seule boucle, aucune bibliothèque. Chaque section a SON mouvement, lié au défilement (il avance et recule avec lui) ;
 * à la fin du mouvement les réglages sont retirés : le texte est net, à sa place d'origine, et rien ne le gêne.
 * Rien ne démarre avec « réduire les animations », avec un réglage d'animations de l'éditeur (data-pf-motion), ni à l'impression.
 */
(function () {
  'use strict';
  var R = document.documentElement, $ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var calme = matchMedia('(prefers-reduced-motion:reduce)'), souris = matchMedia('(hover:hover) and (pointer:fine)').matches;
  var actif = false, plans = [], suivis = [], mesures = [], pendules = [];
  var H = 0, W = 0, max = 0, y = 0, vit = 0, avant = 0, sale = true, boucle = 0;
  var mx = 0, my = 0, tx = 0, ty = 0;

  function borne(v) { return v < 0 ? 0 : v > 1 ? 1 : v; }
  function sortie(p) { return 1 - Math.pow(1 - p, 3); }
  function ressort(p) { var c = 1.4; return 1 + (c + 1) * Math.pow(p - 1, 3) + c * Math.pow(p - 1, 2); }
  function hasard(i) { var s = Math.sin(i * 127.1 + 11.7) * 43758.5453; return (s - Math.floor(s)) * 2 - 1; }
  function decale(p, i, n, k) { return borne(p * (1 + k) - (n > 1 ? i / (n - 1) : 0) * k); }
  /* Position dans la page sans tenir compte des transformations en cours. */
  function haut(e) { var t = 0; while (e) { t += e.offsetTop; e = e.offsetParent; } return t; }
  function gauche(e) { var t = 0; while (e) { t += e.offsetLeft; e = e.offsetParent; } return t; }

  /* Un plan : de « le haut de l'élément est à a × écran » jusqu'à b × écran ; fn(p, élément). */
  function plan(e, a, b, fn, o) { if (e) { plans.push({ e: e, a: a, b: b, fn: fn, o: o || {}, p: -1 }); } }
  function pose(e, t, op) {
    e.style.transform = t; if (op !== undefined) { e.style.opacity = op; }
    if (!e.classList.contains('mk-mv')) { e.classList.add('mk-mv'); }
  }
  function libre(e) { e.style.transform = ''; e.style.opacity = ''; e.classList.remove('mk-mv'); }

  /* ── Lettres ── */
  function couper(racine, lettres) {
    var nds = [], w = document.createTreeWalker(racine, NodeFilter.SHOW_TEXT), n, out = [];
    while ((n = w.nextNode())) { if (n.data.trim()) { nds.push(n); } }
    if (lettres) { racine.setAttribute('aria-label', racine.textContent.replace(/\s+/g, ' ').trim()); if (!/^H\d$/.test(racine.tagName)) { racine.setAttribute('role', 'heading'); racine.setAttribute('aria-level', '2'); } }
    nds.forEach(function (n) {
      var f = document.createDocumentFragment();
      n.data.split(/(\s+)/).forEach(function (m) {
        if (!m) { return; }
        if (!m.trim()) { f.appendChild(document.createTextNode(m)); return; }
        var s = document.createElement('span'); s.className = lettres ? 'mkw' : 'mkm';
        if (lettres) {
          s.setAttribute('aria-hidden', 'true');
          Array.from(m).forEach(function (c) { var l = document.createElement('span'); l.className = 'mkc'; l.textContent = c; s.appendChild(l); out.push(l); });
        } else { s.textContent = m; out.push(s); }
        f.appendChild(s);
      });
      n.parentNode.replaceChild(f, n);
    });
    // Mot plus large que la page : il doit pouvoir passer à la ligne, comme dans le modèle d'origine.
    if (lettres) { $('.mkw', racine).forEach(function (s) { if (s.offsetWidth > racine.clientWidth + 2) { s.style.display = 'inline'; } }); }
    return out;
  }
  function recoller() {
    $('.mkw,.mkm').forEach(function (s) { var p = s.parentNode; p.replaceChild(document.createTextNode(s.textContent), s); p.normalize(); });
  }
  function titre(sel, fn, k) {
    var t = document.querySelector(sel); if (!t) { return; }
    var L = couper(t, true), n = L.length;
    plan(t, 1.0, 0.5, function (p) {
      L.forEach(function (l, i) {
        var q = decale(p, i, n, k === undefined ? 0.8 : k);
        if (q >= 1) { if (l.style.transform || l.style.opacity) { l.style.transform = l.style.opacity = ''; } return; }
        l.style.opacity = borne(q * 2.5); l.style.transform = fn(q, i, n, 1 - sortie(q));
      });
    });
  }

  /* ── 1. Accueil : le nom se lève, puis ses lettres traversent la caméra ── */
  function accueil() {
    var hero = document.getElementById('hero'), piste = hero && hero.parentNode; if (!hero) { return; }
    var nom = hero.querySelector('.mk-hero-name'), cadre = hero.querySelector('.mk-hero-img-frame'), fond = hero.querySelector('.mk-hero-bg-photo'), sol = hero.querySelector('.mk-hero-grid'), badge = hero.querySelector('.mk-hero-tag-badge');
    var L = couper(nom, true), reste = $('.mk-hero-content>:not(.mk-hero-name)', hero), long = 0;
    if (!accueil.vu) {
      accueil.vu = true;
      L.forEach(function (l, i) {
        l.animate([{ transform: 'translate3d(0,60%,-500px) rotateX(-95deg)', opacity: 0 }, { opacity: 1, offset: 0.45 }, { transform: 'none', opacity: 1 }],
          { duration: 1100, delay: 120 + i * 45, easing: 'cubic-bezier(.16,1,.3,1)', fill: 'backwards' });
      });
      cadre.animate([{ transform: 'perspective(1100px) translate3d(120px,0,-700px) rotateY(-75deg)', opacity: 0 }, { transform: 'none', opacity: 1 }],
        { duration: 1500, delay: 200, easing: 'cubic-bezier(.16,1,.3,1)', fill: 'backwards' });
    }
    mesures.push(function () {
      var grand = W > 860; long = grand ? H * 0.45 : 0;
      hero.style.top = grand ? Math.min(0, H - hero.offsetHeight) + 'px' : '';
      piste.style.height = grand ? hero.offsetHeight + long + 'px' : '';
    });
    suivis.push(function (dt, t) {
      var fin = hero.offsetHeight + long; if (y > fin) { return; }
      var h = borne(y / (long ? long + H * 0.5 : hero.offsetHeight)), n = L.length;
      sol.style.setProperty('--sol', ((y * 0.35 + (accueil.t || 0)) % 80).toFixed(1) + 'px');
      if (fond) { fond.style.transform = 'scale(' + (1.06 + h * 0.4) + ')'; }
      cadre.style.setProperty('--reflet', (-100 + ((mx + 1) * 40 + h * 160)) + '%');
      cadre.style.transform = 'perspective(1100px) translate3d(' + h * 60 + 'px,' + (Math.sin(t / 1100) * 9 * (1 - h)).toFixed(2) + 'px,' + -h * 520 + 'px) rotateY(' + (mx * 13 + Math.sin(t / 1700) * 5 - h * 74).toFixed(2) + 'deg) rotateX(' + (-my * 10).toFixed(2) + 'deg)';
      if (!long) { return; }
      cadre.style.opacity = 1 - borne((h - 0.7) / 0.3);
      if (badge) { badge.style.transform = h ? 'translate3d(' + h * h * 420 + 'px,0,0)' : ''; badge.style.opacity = 1 - borne((h - 0.35) / 0.4); }
      reste.forEach(function (e, i) { e.style.transform = h ? 'translate3d(0,' + -h * (50 + i * 26) + 'px,' + -h * 420 + 'px)' : ''; e.style.opacity = h ? 1 - borne(h * 2.1 - i * 0.08) : ''; });
      L.forEach(function (l, i) {
        if (!h) { l.style.transform = l.style.opacity = ''; return; }
        var c = n > 1 ? i / (n - 1) - 0.5 : 0, q = h * h;
        l.style.transform = 'translate3d(' + (c * 900 + hasard(i) * 160) * q + 'px,' + hasard(i + 40) * 420 * q + 'px,' + (h * 760 + hasard(i + 9) * 160 * h) + 'px) rotateY(' + hasard(i + 3) * 80 * q + 'deg) rotateZ(' + hasard(i + 7) * 36 * q + 'deg)';
        l.style.opacity = 1 - borne((h - 0.72) / 0.28);
      });
    });
  }

  /* ── 2. À propos : la photo se construit lame par lame, le texte s'allume mot à mot ── */
  function apropos() {
    titre('#about .mk-sec-title', function (q, i, n, r) { return 'perspective(600px) translateY(' + r * 90 + '%) rotateX(' + -r * 100 + 'deg)'; });
    var ph = document.querySelector('#about .mk-about-photo'); if (!ph) { return; }
    var img = ph.querySelector('img'), N = W > 860 ? 8 : 6, S = [];
    if (img) {
      for (var i = 0; i < N; i++) { var d = document.createElement('div'), c = document.createElement('img'); d.className = 'mk-lame'; d.setAttribute('aria-hidden', 'true'); c.alt = ''; c.src = img.currentSrc || img.src; d.appendChild(c); ph.appendChild(d); S.push(d); }
      mesures.push(function () { var w = ph.clientWidth, h = ph.clientHeight, l = w / N; S.forEach(function (d, i) { d.style.left = i * l + 'px'; d.style.width = l + 0.6 + 'px'; d.firstChild.style.cssText = 'width:' + w + 'px;height:' + h + 'px;left:' + -i * l + 'px'; }); });
    }
    plan(ph, 0.95, 0.28, function (p) {
      if (p >= 1) { libre(ph); S.forEach(function (d) { d.style.display = 'none'; }); return; }
      pose(ph, S.length ? '' : 'perspective(1200px) rotateY(' + (1 - p) * 70 + 'deg)');
      S.forEach(function (d, i) {
        var q = sortie(decale(p, i, N, 1)), r = 1 - q;
        d.style.display = ''; d.style.opacity = borne(q * 3);
        d.style.transform = 'perspective(1300px) translate3d(' + r * (i - N / 2) * 90 + 'px,' + r * (i % 2 ? 220 : -220) + 'px,' + r * 520 + 'px) rotateY(' + r * 180 + 'deg)';
      });
    });
    var acc = document.querySelector('#about .mk-about-accent');
    plan(acc, 0.98, 0.72, function (p) { if (p >= 1) { libre(acc); return; } var q = ressort(p); pose(acc, 'perspective(800px) translateZ(' + (1 - q) * 520 + 'px) rotateZ(' + (1 - q) * -34 + 'deg)', borne(p * 4)); });
    var bio = document.querySelector('#about .mk-about-bio'); if (!bio) { return; }
    var M = couper(bio, false), fait = -1;
    M.forEach(function (m) { m.style.opacity = 0.28; });
    plan(bio, 0.88, 0.68, function (p) {
      var k = Math.round(p * M.length); if (k === fait) { return; }
      for (var i = Math.max(0, Math.min(k, fait)); i < Math.min(M.length, Math.max(k, fait)); i++) { M[i].style.opacity = i < k ? '' : 0.28; }
      fait = k;
    }, { bas: true });
    M.forEach(function (m) { m.style.transition = 'opacity .35s'; });
  }

  /* ── 3. Compétences : les mots traversent l'espace et se posent à leur place ── */
  function competences() {
    titre('#competences .mk-sec-title', function (q, i, n, r) { return 'perspective(700px) translate3d(' + hasard(i) * 200 * r + 'px,' + hasard(i + 5) * 120 * r + 'px,' + hasard(i + 2) * 600 * r + 'px) rotateZ(' + hasard(i + 8) * 90 * r + 'deg)'; }, 0.4);
    $('#competences .mk-skill-item').forEach(function (e, i) {
      var pres = i % 2 === 0, X = hasard(i + 1), Y = hasard(i + 21);
      plan(e, 1.14, 0.46, function (p) {
        if (p >= 1) { libre(e); return; }
        var r = 1 - sortie(p);
        pose(e, 'perspective(900px) translate3d(' + X * W * (pres ? 0.16 : 0.5) * r + 'px,' + Y * H * 0.22 * r + 'px,' + (pres ? 640 : -2200) * r + 'px) rotateY(' + X * 70 * r + 'deg) rotateZ(' + Y * 28 * r + 'deg)', borne(p * (pres ? 1.6 : 3)));
      });
    });
  }

  /* ── 4. Langues : un manège qui se déroule, des médailles qui tournent ── */
  function langues() {
    titre('#langues .mk-sec-title', function (q, i, n, r) { return 'perspective(800px) translateZ(-260px) rotateY(' + r * (170 - i * 6) + 'deg) translateZ(260px)'; });
    var g = document.querySelector('#langues .mk-langs-grid'), C = $('#langues .mk-lang-card'), n = C.length, dx = []; if (!g) { return; }
    mesures.push(function () { var c = gauche(g) + g.offsetWidth / 2; dx = C.map(function (e) { return c - gauche(e) - e.offsetWidth / 2; }); });
    C.forEach(function (e, i) {
      var m = e.querySelector('.mk-lang-avatar');
      plan(e, 1.05, 0.36, function (p) {
        if (p >= 1) { libre(e); m.style.transform = ''; return; }
        var r = 1 - sortie(p), a = r * (300 + (i - (n - 1) / 2) * (360 / Math.max(n, 3)));
        pose(e, 'translateX(' + dx[i] * r + 'px) perspective(1100px) translateZ(' + -330 * r + 'px) rotateY(' + a + 'deg) translateZ(' + 330 * r + 'px)', borne(p * 4));
        m.style.transform = 'perspective(400px) rotateY(' + r * 1080 + 'deg)';
      });
    });
  }

  /* ── 5. Parcours : le laser descend, chaque étape s'ouvre comme une porte ── */
  function parcours() {
    titre('#parcours .mk-sec-title', function (q, i, n, r) { return 'perspective(500px) translateX(' + -r * 60 + 'px) rotateY(' + r * 95 + 'deg)'; }, 1.4);
    $('#parcours .mk-timeline').forEach(function (t) {
      plan(t, 0.78, 0.62, function (p) { t.style.setProperty('--t', p.toFixed(4)); t.style.setProperty('--tete', (p * t.offsetHeight).toFixed(1) + 'px'); t.style.setProperty('--feu', p > 0 && p < 1 ? 1 : 0); }, { bas: true });
      $('.mk-tl-item', t).forEach(function (e) {
        e.style.transformOrigin = '-22px 50%';
        plan(e, 0.96, 0.48, function (p) {
          e.classList.toggle('mk-on', p > 0.55);
          if (p >= 1) { libre(e); return; }
          pose(e, 'perspective(1000px) rotateY(' + (1 - sortie(p)) * 92 + 'deg)', borne(p * 3));
        });
      });
    });
  }

  /* ── 6. Pourquoi moi : un paquet de cartes distribué et retourné ── */
  function pourquoi() {
    titre('#why .mk-sec-title', function (q, i, n, r) { return 'perspective(700px) rotateY(' + r * 180 + 'deg) translateY(' + (i % 2 ? 1 : -1) * r * 40 + '%)'; }, 1);
    var g = document.querySelector('#why .mk-why-grid'), C = $('#why .mk-why-card'), P = []; if (!g) { return; }
    mesures.push(function () {
      var cx = gauche(g) + g.offsetWidth / 2, col = C.length > 1 && C[0].offsetTop !== C[1].offsetTop;
      P = C.map(function (e, i) { var r = i - i % 2; return col ? [(i % 2 ? 1 : -1) * W * 0.5, 70] : [cx - gauche(e) - e.offsetWidth / 2, 120 + (i - r) * 8]; });
    });
    C.forEach(function (e, i) {
      e.style.zIndex = C.length - i;
      plan(e, 1.0 - (i % 2) * 0.06, 0.34 - (i % 2) * 0.06, function (p) {
        if (p >= 1) { libre(e); e.style.setProperty('--dos', 0); return; }
        var q = sortie(p), r = 1 - q, a = 180 * (1 - borne(p * 1.25 - 0.15));
        e.style.setProperty('--dos', a > 90 ? 1 : 0);
        pose(e, 'perspective(1300px) translate3d(' + P[i][0] * r + 'px,' + P[i][1] * r + 'px,' + Math.sin(p * Math.PI) * 300 + 'px) rotateZ(' + (i % 2 ? 22 : -22) * r + 'deg) rotateY(' + a + 'deg)', borne(p * 6));
      });
    });
  }

  /* ── 7. Réalisations : chaque projet se relève comme un écran, l'ancien s'enfonce dans le noir ── */
  function projets() {
    titre('#projets .mk-sec-title', function (q, i, n, r) { return 'perspective(500px) translateZ(' + r * 420 + 'px)'; }, 0.5);
    var O = $('#projets .mk-stack-outer');
    O.forEach(function (o, i) {
      var e = o.firstElementChild, m = e.querySelector('.mk-stack-mosaic'), entre = 0, part = 0;
      function rendu() {
        var r = 1 - sortie(entre);
        e.style.setProperty('--nuit', (part * 0.62).toFixed(3));
        if (!r && !part) { libre(e); m.style.transform = ''; return; }
        pose(e, r ? 'perspective(1500px) translate3d(0,' + r * 220 + 'px,' + -r * 420 + 'px) rotateX(' + -r * 68 + 'deg)' : 'perspective(1500px) translateZ(' + -part * 300 + 'px) rotateX(' + part * 9 + 'deg)');
        m.style.transform = r ? 'perspective(900px) rotateY(' + r * 24 + 'deg) translateZ(' + r * 60 + 'px)' : '';
      }
      plan(o, 1, 0.3, function (p) { entre = p; rendu(); });
      if (O[i + 1]) { plan(O[i + 1], 0.95, 0.12, function (p) { part = W > 680 ? p : 0; rendu(); }); }
    });
  }

  /* ── 8. Services : un mur rouge dont chaque bloc roule sur lui-même ── */
  function services() {
    titre('#services .mk-sec-title', function (q, i, n, r) { return 'perspective(700px) translateZ(-.5em) rotateX(' + r * 180 + 'deg) translateZ(.5em)'; });
    var C = $('#services .mk-svc-card'), L = [], hs = [];
    mesures.push(function () { hs = C.map(function (e) { return e.offsetHeight / 2; }); L = C.map(function (e) { return borne(e.offsetLeft / Math.max(1, e.parentNode.offsetWidth)); }); });
    C.forEach(function (e, i) {
      plan(e, 0.94, 0.32, function (p) {
        if (p >= 1) { libre(e); return; }
        var q = borne(p * 1.7 - (L[i] || 0) * 1.05), r = 1 - sortie(q);
        if (!r) { libre(e); return; }
        pose(e, 'perspective(1100px) translateZ(' + -hs[i] + 'px) rotateX(' + -r * 90 + 'deg) translateZ(' + hs[i] + 'px)', q > 0 ? 1 : 0);
      });
    });
  }

  /* ── 9. Formations : la fiche arrive en vue éclatée et ses couches s'assemblent ── */
  function formations() {
    titre('#formations-proposees .mk-sec-title', function (q, i, n, r) { return 'perspective(600px) translate3d(' + r * 50 + 'px,' + -r * 50 + 'px,' + r * 240 + 'px) rotateX(' + r * 50 + 'deg) rotateZ(' + -r * 40 + 'deg)'; }, 0.6);
    $('#formations-proposees .mk-fp-card').forEach(function (e, i) {
      var K = [['.mk-fp-img', 300], ['.mk-fp-title', 210], ['.mk-fp-desc', 130], ['.mk-fp-footer', 60]].map(function (c) { return [e.querySelector(c[0]), c[1]]; }).filter(function (c) { return c[0]; });
      var d = (i % 3) * 0.05;
      plan(e, 1.0 - d, 0.24 - d, function (p) {
        if (p >= 1) { libre(e); K.forEach(function (c) { c[0].style.transform = ''; }); return; }
        var r = 1 - sortie(p), ec = 1 - sortie(borne(p * 1.6 - 0.6));
        pose(e, 'perspective(1500px) translateY(' + r * 170 + 'px) rotateX(' + r * 54 + 'deg) rotateZ(' + -r * 36 + 'deg)', borne(p * 4));
        K.forEach(function (c) { c[0].style.transform = 'translateZ(' + c[1] * ec + 'px)'; });
      });
    });
  }

  /* ── 10. Avis : les cartes sont suspendues, le défilement les fait balancer ── */
  function avis() {
    titre('#temoignages .mk-sec-title', function (q, i, n, r) { return 'perspective(500px) translateY(-60%) rotateX(' + Math.cos(q * 9) * r * 90 + 'deg) translateY(60%)'; });
    $('#temoignages .mk-testi-card').forEach(function (e, i) {
      $('.mk-testi-star', e).forEach(function (s, k) { s.style.setProperty('--n', k); });
      var o = { e: e, a: 0, v: 0, on: false, i: i };
      pendules.push(o);
      plan(e, 0.96, 0.9, function (p) {
        if (p > 0 && !o.on) { o.on = true; o.a = -82; o.v = 0; o.at = performance.now() + (i % 3) * 130; pose(e, 'perspective(1100px) rotateX(-82deg)', 0); e.classList.add('mk-on'); }
      });
    });
  }
  function balancer(dt) {
    pendules.forEach(function (o) {
      if (!o.on || performance.now() < o.at) { return; }
      if (Math.abs(vit) > 60) { o.v += Math.max(-1, Math.min(1, vit / 2600)) * 2.6 * (1 + (o.i % 3) * 0.25); }
      if (!o.a && !o.v) { return; }
      o.v += (-46 * o.a - 5.2 * o.v) * dt; o.a += o.v * dt;
      if (Math.abs(o.a) < 0.06 && Math.abs(o.v) < 0.4) { o.a = o.v = 0; libre(o.e); return; }
      pose(o.e, 'perspective(1100px) rotateX(' + o.a.toFixed(2) + 'deg)', 1);
    });
  }

  /* ── 11. Questions : la liste se déplie comme un papier plié en accordéon ── */
  function questions() {
    titre('#faq .mk-faq-side-title', function (q, i, n, r) { return 'perspective(500px) rotateX(' + (i % 2 ? 1 : -1) * r * 88 + 'deg) scaleY(' + (1 - r * 0.5) + ')'; });
    var l = document.querySelector('#faq .mk-faq-list'), I = $('#faq .mk-faq-item'), hs = []; if (!l) { return; }
    mesures.push(function () { hs = I.map(function (e) { return e.offsetHeight; }); });
    I.forEach(function (e, i) { e.style.transformOrigin = i % 2 ? '50% 100%' : '50% 0'; });
    plan(l, 0.9, 0.24, function (p) {
      if (p >= 1) { I.forEach(libre); l.style.clipPath = ''; return; }
      var a = (1 - sortie(p)) * 86, c = Math.cos(a * Math.PI / 180), s = 0;
      I.forEach(function (e, i) {
        // pli impair : charnière en bas, donc déjà remonté de sa propre hauteur perdue
        var perdu = hs[i] * (1 - c); s += i % 2 ? perdu : 0;
        pose(e, 'translateY(' + -s + 'px) perspective(1600px) rotateX(' + (i % 2 ? a : -a) + 'deg)');
        s += i % 2 ? 0 : perdu;
      });
      l.style.clipPath = 'inset(0 0 ' + s + 'px 0 round 14px)';
    });
  }

  /* ── 12. Contact : un laser trace le formulaire ── */
  function contact() {
    titre('#contact .mk-contact-info-title', function (q, i, n, r) { return 'perspective(600px) translate3d(0,' + -r * 160 + '%,' + -r * 300 + 'px)'; }, 1.6);
    var f = document.querySelector('#contact .mk-form-wrap');
    plan(f, 0.9, 0.22, function (p) {
      if (p >= 1) { libre(f); f.style.clipPath = ''; return; }
      var r = 1 - sortie(p);
      f.style.setProperty('--t', p.toFixed(4)); f.style.clipPath = 'inset(-60px -60px ' + ((1 - p) * 100).toFixed(2) + '% -60px)';
      pose(f, 'perspective(1500px) rotateY(' + -r * 48 + 'deg) rotateX(' + r * 24 + 'deg)');
    });
    $('#contact .mk-contact-item').forEach(function (e) {
      var ic = e.querySelector('.mk-contact-item-icon');
      plan(e, 1, 0.76, function (p) { ic.style.transform = p >= 1 ? '' : 'perspective(300px) rotateX(' + (1 - sortie(p)) * 540 + 'deg) scale(' + (0.4 + 0.6 * p) + ')'; });
    });
  }

  /* ── Entre deux scènes, la caméra quitte la section : jamais deux fois le même départ ── */
  function departs() {
    var D = {
      about: function (p) { return 'rotateY(' + p * 24 + 'deg) translate3d(-6%,0,' + -p * 420 + 'px)'; },
      competences: function (p) { return 'translateZ(' + p * 340 + 'px)'; },
      langues: function (p) { return 'rotateX(' + p * 52 + 'deg) translateZ(' + -p * 200 + 'px)'; },
      parcours: function (p) { return 'rotateY(' + -p * 26 + 'deg) translateZ(' + -p * 380 + 'px)'; },
      why: function (p) { return 'rotateZ(' + p * 7 + 'deg) translateZ(' + -p * 620 + 'px)'; },
      services: function (p) { return 'rotateX(' + -p * 34 + 'deg) translateZ(' + -p * 160 + 'px)'; },
      'formations-proposees': function (p) { return 'rotateX(' + p * 30 + 'deg) rotateZ(' + -p * 9 + 'deg) translateZ(' + -p * 320 + 'px)'; },
      temoignages: function (p) { return 'translate3d(0,' + -p * 90 + 'px,' + -p * 760 + 'px)'; },
      faq: function (p) { return 'rotateY(' + p * 16 + 'deg) rotateX(' + p * 18 + 'deg) translateZ(' + -p * 260 + 'px)'; }
    };
    Object.keys(D).forEach(function (id) {
      var b = document.querySelector('#' + id + '>.mk-inner'), mo = 1;
      mesures.push(function () { if (b) { mo = b.offsetHeight; b.style.transformOrigin = '50% ' + (mo - H * 0.2) + 'px'; } });
      // Seulement quand le bas de la section a passé le haut de l'écran aux deux tiers : la lecture est finie.
      plan(b, 0.36, -0.12, function (p) { if (!p) { libre(b); return; } pose(b, 'perspective(1400px) ' + D[id](p * p), 1 - p * 0.75); }, { bas: true, debutBas: true });
    });
  }

  /* ── Vie continue : la photo flotte, les médailles tournent, les mots respirent, les cartes suivent la souris ── */
  function vie() {
    var M = $('#langues .mk-lang-avatar'), I = $('#competences .mk-skill-name'), L = document.getElementById('langues'), C = document.getElementById('competences'), T = 0, a = 0, b = 0, ha = 0, hb = 0;
    I.forEach(function (e) { e.style.display = 'inline-block'; });
    mesures.push(function () { if (L) { a = haut(L); ha = L.offsetHeight; } if (C) { b = haut(C); hb = C.offsetHeight; } });
    suivis.push(function (dt) {
      T += dt;
      if (L && y + H > a && y < a + ha) { M.forEach(function (e, i) { if (e.closest('.mk-mv')) { return; } var q = (T * 0.22 + i * 0.17) % 1, r = q < 0.3 ? sortie(q / 0.3) * 360 : 0; e.style.transform = r ? 'perspective(400px) rotateY(' + r.toFixed(1) + 'deg)' : ''; }); }
      if (C && y + H > b && y < b + hb) { I.forEach(function (e, i) { var w = Math.sin(T * 1.3 - i * 0.7); e.style.transform = 'perspective(500px) translate3d(' + (w * 5).toFixed(2) + 'px,0,' + (w * 46).toFixed(1) + 'px)'; }); }
    });
    if (!souris) { return; }
    $('.mk-why-card,.mk-svc-card,.mk-fp-card,.mk-lang-card,.mk-form-wrap').forEach(function (e) {
      e.addEventListener('pointermove', function (ev) {
        if (!actif || e.classList.contains('mk-mv')) { return; }
        var r = e.getBoundingClientRect(), X = (ev.clientX - r.left) / r.width, Y = (ev.clientY - r.top) / r.height, f = e.classList.contains('mk-form-wrap') ? 3 : 11;
        e.style.transform = 'perspective(900px) rotateX(' + ((0.5 - Y) * f).toFixed(2) + 'deg) rotateY(' + ((X - 0.5) * f).toFixed(2) + 'deg)' + (f > 3 ? ' translateZ(18px)' : '');
        e.style.backgroundImage = 'radial-gradient(420px circle at ' + X * 100 + '% ' + Y * 100 + '%,color-mix(in srgb,var(--red) 26%,transparent),transparent 70%)';
      });
      e.addEventListener('pointerleave', function () { if (!e.classList.contains('mk-mv')) { e.style.transform = ''; } e.style.backgroundImage = ''; });
    });
  }

  /* ── 13. Fin : tunnel de lumière ── */
  function fin() {
    titre('.mk-footer-cta-title', function (q, i, n, r) { return 'perspective(400px) translateZ(' + -r * 3200 + 'px)'; }, 0.7);
    var c = document.querySelector('.mk-footer-cta'); if (!c) { return; }
    var t = document.createElement('div'); t.className = 'mk-tunnel'; t.setAttribute('aria-hidden', 'true');
    for (var i = 0; i < 7; i++) { t.appendChild(document.createElement('i')); }
    c.insertBefore(t, c.firstChild);
    var A = Array.prototype.slice.call(t.children), pos = 0, h0 = 0, hh = 0;
    mesures.push(function () { h0 = haut(c); hh = c.offsetHeight; });
    suivis.push(function (dt) {
      if (y + H < h0 || y > h0 + hh) { return; }
      pos += dt * 0.07 + Math.abs(vit) * dt * 0.0006;
      A.forEach(function (a, i) { var d = (i / A.length + pos) % 1; a.style.transform = 'scale(' + (0.06 + d * d * 1.5).toFixed(4) + ')'; a.style.opacity = (Math.sin(d * Math.PI) * 0.5).toFixed(3); });
    });
  }

  /* ── Le film du fond : un voile de soie rouge éclairé dans le noir, qui ondule sans arrêt derrière toute la page.
        Le défilement fait avancer la caméra et chaque section a son éclairage. Dessiné en petit puis agrandi : léger. ── */
  var SOIE = 'precision highp float;uniform vec2 r;uniform float t,s,k,v;uniform vec2 m;uniform vec3 a,b;'
    + 'float h(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}'
    + 'float n(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h(i),h(i+vec2(1,0)),f.x),mix(h(i+vec2(0,1)),h(i+vec2(1,1)),f.x),f.y);}'
    + 'float f(vec2 p){return n(p)*.62+n(p*2.03+7.1)*.27+n(p*4.1+3.7)*.11;}'
    + 'float e(vec2 p){vec2 q=vec2(f(p+vec2(0.,t*.10)),f(p+vec2(5.2,-t*.08)));vec2 w=p+q*(1.7+v)+vec2(s*.35,-s*.9);return sin((w.x*1.1+w.y*1.7+f(w*1.15+t*.05)*4.2)*2.3)*.5+.5;}'
    + 'void main(){vec2 u=(gl_FragCoord.xy-.5*r)/min(r.x,r.y);float c=cos(k),d=sin(k);vec2 p=mat2(c,-d,d,c)*u*(1.25+.25*sin(k*1.7));p.y*=.8;'
    + 'float o=.022,z=e(p),dx=e(p+vec2(o,0.))-z,dy=e(p+vec2(0.,o))-z;vec3 N=normalize(vec3(-dx/o*.34,-dy/o*.34,1.));'
    + 'vec3 L=normalize(vec3(cos(k*1.3+t*.13)*.9+m.x*.5,sin(k*.9+t*.11)*.7+m.y*.5,.55));float l=max(dot(N,L),0.),g=pow(max(dot(reflect(-L,N),vec3(0,0,1)),0.),22.);'
    + 'vec2 q=u-vec2(cos(k*2.1+t*.07)*.55*r.x/max(r.x,r.y),sin(k*1.3+t*.09)*.32);float j=smoothstep(1.15,.05,length(q*vec2(.8,1.)));'
    + 'float x=(l*l*.42*z+.03+g*.34)*(.16+.84*j);x*=.86+.14*n(vec2(t*1.3,2.));x+=(h(gl_FragCoord.xy+fract(t)*91.)-.5)*.018;'
    + 'gl_FragColor=vec4(mix(b,a,clamp(x,0.,.62))+vec3(g*j*.05),1.);}';
  function couleur(v) { var c = document.createElement('canvas').getContext('2d'); c.fillStyle = '#000'; c.fillStyle = getComputedStyle(R).getPropertyValue(v).trim() || '#000'; var x = /^#(..)(..)(..)/.exec(c.fillStyle); return x ? [parseInt(x[1], 16) / 255, parseInt(x[2], 16) / 255, parseInt(x[3], 16) / 255] : [0, 0, 0]; }
  /* Pas de carte graphique (ou pilote en panne) : le processeur dessine tout. Même film, même oiseau, mais dessinés bien plus petit et moins souvent. */
  var leger = (function () {
    var g = document.createElement('canvas').getContext('webgl', { failIfMajorPerformanceCaveat: true }); if (!g) { return true; }
    var x = g.getExtension('WEBGL_debug_renderer_info'), n = x ? String(g.getParameter(x.UNMASKED_RENDERER_WEBGL)) : ''; x = g.getExtension('WEBGL_lose_context'); if (x) { x.loseContext(); }
    return /basic render|swiftshader|llvmpipe|software/i.test(n);
  })();
  function film() {
    var c = document.createElement('canvas'); c.id = 'mkFilm'; c.setAttribute('aria-hidden', 'true');
    var g = c.getContext('webgl', { alpha: false, antialias: false, depth: false, powerPreference: 'low-power' }); if (!g) { return; }
    function part(ty, src) { var x = g.createShader(ty); g.shaderSource(x, src); g.compileShader(x); return x; }
    var P = g.createProgram(); g.attachShader(P, part(g.VERTEX_SHADER, 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}')); g.attachShader(P, part(g.FRAGMENT_SHADER, SOIE)); g.linkProgram(P);
    if (!g.getProgramParameter(P, g.LINK_STATUS)) { return; }
    g.useProgram(P); g.bindBuffer(g.ARRAY_BUFFER, g.createBuffer()); g.bufferData(g.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), g.STATIC_DRAW); g.enableVertexAttribArray(0); g.bindAttribLocation(P, 0, 'p'); g.vertexAttribPointer(g.getAttribLocation(P, 'p'), 2, g.FLOAT, false, 0, 0);
    var U = {}; ['r', 't', 's', 'k', 'v', 'm', 'a', 'b'].forEach(function (x) { U[x] = g.getUniformLocation(P, x); });
    document.body.appendChild(c);
    var ech = leger ? 0.07 : W > 860 ? 0.5 : 0.42, rythme = leger ? 130 : 30, temps = 40, der = 0, lent = 0, S = [], k = 0, souffle = 0, perdu = false;
    c.addEventListener('webglcontextlost', function (e) { e.preventDefault(); perdu = true; c.remove(); });
    function taille() { c.width = Math.max(2, Math.round(W * ech)); c.height = Math.max(2, Math.round(H * ech)); if (!perdu) { g.viewport(0, 0, c.width, c.height); } }
    mesures.push(function () {
      if (perdu) { return; } taille(); g.uniform3fv(U.a, couleur('--red')); g.uniform3fv(U.b, couleur('--black'));
      S = $('.mk-section,.mk-footer-cta').map(function (e) { return haut(e); });
    });
    suivis.push(function (dt, t) {
      // 30 images par seconde suffisent à ce mouvement lent ; appareil trop lent : dessin plus petit, puis arrêt.
      temps += dt; if (perdu || t - der < rythme) { return; }
      if (!leger && t - der > 90 && t - der < 1000) { if (++lent > 25) { lent = 0; ech *= 0.6; if (ech < 0.12) { perdu = true; c.style.opacity = 0; return; } taille(); } } else if (lent) { lent -= 0.5; }
      der = t;
      var i = 0; while (i < S.length && y + H * 0.5 > S[i]) { i++; }
      k += (i * 0.62 - k) * Math.min(1, dt * 1.6); souffle += (Math.min(1.1, Math.abs(vit) / 2600) - souffle) * 0.06;
      g.uniform2f(U.r, c.width, c.height); g.uniform1f(U.t, temps); g.uniform1f(U.s, y / 1500); g.uniform1f(U.k, k); g.uniform1f(U.v, souffle); g.uniform2f(U.m, mx, -my);
      g.drawArrays(g.TRIANGLES, 0, 3);
    });
    libererFilm = function () { var x = g.getExtension('WEBGL_lose_context'); perdu = true; if (x) { x.loseContext(); } };
  }
  var libererFilm = null;

  /* ── Le phénix : il naît dans « À propos » et grandit avec la page (ph-mack-phenix.js) ── */
  var oiseau = null;
  function phenix() {
    oiseau = window.phMackPhenix ? window.phMackPhenix(W <= 860 || leger, leger) : null; if (!oiseau) { return; }
    document.body.appendChild(oiseau.toile);
    var A = [0, 0, 0], B = [0, 0, 0], d = 0, f = 1, cta = 0, T = 0, ph = 0, g0 = 0, der = 0, temps = 0, px = 0;
    mesures.push(function () {
      var q = leger ? 0.5 : Math.min(W > 860 ? 1.5 : 1.75, window.devicePixelRatio || 1); oiseau.taille(Math.round(W * q), Math.round(H * q));
      A = couleur('--red'); B = couleur('--black');
      var S = $('.mk-section'), c = document.querySelector('.mk-footer-cta');
      d = S[0] ? haut(S[0]) - H * 0.55 : H * 0.3; f = S[0] ? Math.max(d + H * 0.7, haut(S[0]) + S[0].offsetHeight - H * 0.75) : H;
      cta = c ? Math.min(max0(), haut(c) + c.offsetHeight / 2 - H / 2) : max0();
    });
    function max0() { return Math.max(1, R.scrollHeight - innerHeight); }
    suivis.push(function (dt, t) {
      temps += dt; if (t - der < (leger ? 80 : 15)) { return; } der = t; dt = temps; temps = 0; T += dt;
      var na = borne((y - d) / (f - d)), vise = borne((y - f) / Math.max(1, cta - f));
      g0 += (vise - g0) * Math.min(1, dt * 3); var cr = g0, fin = borne((cr - 0.86) / 0.14); fin = fin * fin * (3 - 2 * fin);
      // Petit, il bat des ailes vite ; adulte, il plane à grands coups lents. Le défilement accélère le vol.
      ph += dt * (11 - 8.6 * Math.sqrt(cr)) * (1 + Math.min(0.9, Math.abs(vit) / 2200));
      var grand = W > 860, u = Math.min(W * (grand ? 0.27 : 0.36), H * (grand ? 0.37 : 0.27)), e = u * (0.46 + 0.54 * Math.pow(cr, 0.85)) * (1 + fin * 0.12), oeuf = u * 0.66;
      var k = borne((na - 0.75) * 4), taille = oeuf + (e - oeuf) * k;
      // Trajectoire : il traverse l'écran d'une section à l'autre et finit au centre, ailes ouvertes.
      var X = (grand ? 0.06 : 0) * (1 - k) + k * (1 - fin) * Math.sin(cr * 15 + 0.35) * (grand ? 0.5 : 0.36), Y = (grand ? -0.12 : -0.34) * (1 - k) + k * ((1 - fin) * Math.sin(cr * 23 + T * 0.5) * 0.16 + 0.05 + fin * 0.1);
      Y += Math.sin(ph) * -0.012 * k; var va = X - px; px = X;
      phenix.ro = (phenix.ro || 0) + (Math.max(-0.45, Math.min(0.45, -va * 26)) - (phenix.ro || 0)) * 0.07;
      oiseau.rendre({ t: T, na: na, cr: cr, ph: ph, am: 0.62 - 0.2 * cr, ya: k * ((1 - fin) * Math.cos(cr * 15) * 0.55 + mx * 0.22), ro: phenix.ro * k, op: grand ? 0.78 + fin * 0.14 : 0.66 + fin * 0.14, x: X, y: Y, sx: taille / W * 2, sy: taille / H * 2, a: A, b: B });
    });
  }

  /* ── Poussière de lumière : relie toutes les scènes, s'étire quand on défile vite ── */
  var toile, cx, G = [], teinte = '#f02', tic = 0;
  function poussiere() {
    toile = document.createElement('canvas'); toile.id = 'mkPoussiere'; toile.setAttribute('aria-hidden', 'true'); document.body.appendChild(toile); cx = toile.getContext('2d');
    G = []; for (var i = 0, n = W > 860 ? 130 : 55; i < n; i++) { G.push([hasard(i), hasard(i + 300), Math.random()]); }
    mesures.push(function () { var d = Math.min(1.5, window.devicePixelRatio || 1); if (toile.width !== Math.round(W * d) || toile.height !== Math.round(H * d)) { toile.width = Math.round(W * d); toile.height = Math.round(H * d); } cx.setTransform(d, 0, 0, d, 0, 0); teinte = getComputedStyle(R).getPropertyValue('--red').trim() || '#f02'; });
    suivis.push(function (dt) {
      if (Math.abs(vit) < 20 && ++tic % 2) { return; }
      var pas = dt * 0.03 + vit * dt * 0.00022;
      cx.clearRect(0, 0, W, H); cx.strokeStyle = teinte; cx.lineCap = 'round';
      G.forEach(function (g) {
        var z0 = g[2], z = z0 - pas; if (z <= 0.04) { z += 0.96; z0 = z; } else if (z > 1) { z -= 0.96; z0 = z; } g[2] = z;
        var k = 0.32 / z, k0 = 0.32 / (z0 + (z0 - z) * 2), X = W / 2 + g[0] * W * k, Y = H / 2 + g[1] * H * k;
        if (X < -20 || X > W + 20 || Y < -20 || Y > H + 20) { return; }
        cx.globalAlpha = Math.min(0.62, (1 - z) * 0.8); cx.lineWidth = Math.min(3.4, 0.95 / z);
        cx.beginPath(); cx.moveTo(W / 2 + g[0] * W * k0, H / 2 + g[1] * H * k0); cx.lineTo(X + 0.1, Y); cx.stroke();
      });
    });
  }

  function mesurer() {
    if (!actif || !innerHeight) { return; }
    // Téléphone : la barre d'adresse qui se cache ne doit pas faire sauter les mouvements.
    if (R.clientWidth !== W || Math.abs(innerHeight - H) > 130) { W = R.clientWidth; H = innerHeight; }
    mesures.forEach(function (f) { f(); });
    max = Math.max(0, R.scrollHeight - innerHeight);
    plans.forEach(function (s) {
      var t = haut(s.e);
      var b = s.o.bas ? s.e.offsetHeight : 0; s.d = t - s.a * H + (s.o.debutBas ? b : 0); s.f = t - s.b * H + b;
      // Bas de page : le mouvement doit être terminé avant la fin du défilement.
      if (s.f > max - 4 && !s.o.debutBas) { s.f = max - 4; s.d = Math.min(s.d, s.f - H * 0.25); }
      s.p = -1;
    });
    sale = true;
  }
  function image(t) {
    if (!actif) { return; }
    boucle = requestAnimationFrame(image);
    var dt = Math.min(0.05, (t - avant) / 1000 || 0.016), vise = window.scrollY, y0 = y; avant = t;
    y += (vise - y) * (1 - Math.exp(-dt / 0.085)); if (Math.abs(vise - y) < 0.4) { y = vise; }
    vit += ((y - y0) / dt - vit) * 0.35; if (Math.abs(vit) < 1) { vit = 0; }
    mx += (tx - mx) * 0.08; my += (ty - my) * 0.08; accueil.t = ((accueil.t || 0) + dt * 14) % 80;
    if (y !== y0 || sale) {
      sale = false;
      plans.forEach(function (s) { var p = s.f <= 0 || s.f <= s.d ? 1 : borne((y - s.d) / (s.f - s.d)); if (p !== s.p) { s.p = p; s.fn(p); } });
    }
    suivis.forEach(function (f) { f(dt, t); }); balancer(dt);
  }

  function demarrer() {
    if (actif || calme.matches || R.hasAttribute('data-pf-motion') || !innerHeight || !document.getElementById('hero')) { if (!actif) { R.classList.remove('mk-cine'); } return; }
    actif = true; R.classList.add('mk-cine'); W = R.clientWidth; H = innerHeight; y = window.scrollY; vit = 0;
    try {
      film(); phenix(); if (!leger) { poussiere(); }
      [accueil, apropos, competences, langues, parcours, pourquoi, projets, services, formations, avis, questions, contact, fin].concat(leger ? [] : [departs, vie]).forEach(function (f) { f(); });
      $('.mk-stripe').forEach(function (e) { plan(e, 1, 0.7, function (p) { e.style.setProperty('--t', p); }); });
      mesurer(); R.classList.add('mk-pret'); avant = performance.now(); boucle = requestAnimationFrame(image);
    } catch (e) { arreter(); if (window.console) { console.warn('mack', e); } }
  }
  /* Tout remettre comme dans le modèle d'origine. */
  function arreter() {
    actif = false; cancelAnimationFrame(boucle); R.classList.remove('mk-cine', 'mk-pret');
    plans.forEach(function (s) { libre(s.e); s.e.style.clipPath = ''; });
    $('.mk-mv').forEach(libre); $('.mk-on').forEach(function (e) { e.classList.remove('mk-on'); });
    $('.mk-lame,.mk-tunnel,#mkPoussiere,#mkFilm,#mkPhenix').forEach(function (e) { e.remove(); });
    $('.mk-hero-bg-photo,.mk-hero-img-frame,.mk-hero-content>*,.mk-hero-tag-badge,.mk-stack-mosaic,.mk-lang-avatar,.mk-contact-item-icon,.mk-skill-name,.mk-fp-card *,.mk-section>.mk-inner,.mk-form-wrap,.mk-why-card,.mk-svc-card,.mk-fp-card,.mk-lang-card').forEach(function (e) { e.style.transform = ''; if (!e.closest('.mk-testi-star')) { e.style.opacity = ''; } });
    var h = document.getElementById('hero'); if (h) { h.style.top = ''; h.parentNode.style.height = ''; }
    if (libererFilm) { libererFilm(); libererFilm = null; } if (oiseau) { oiseau.liberer(); oiseau = null; }
    recoller(); plans = []; suivis = []; mesures = []; pendules = [];
    $('.reveal,.reveal-l,.reveal-r').forEach(function (e) { e.classList.add('vis'); });
  }

  var att; function plusTard() { clearTimeout(att); att = setTimeout(mesurer, 120); }
  addEventListener('resize', plusTard); addEventListener('load', plusTard);
  if (window.ResizeObserver) { new ResizeObserver(plusTard).observe(document.body); }
  if (document.fonts && document.fonts.ready) { document.fonts.ready.then(plusTard); }
  if (souris) { addEventListener('pointermove', function (e) { tx = e.clientX / innerWidth * 2 - 1; ty = e.clientY / innerHeight * 2 - 1; }, { passive: true }); }
  addEventListener('beforeprint', arreter); addEventListener('afterprint', demarrer);
  document.addEventListener('ph:livepatched', function () { arreter(); demarrer(); });   // page modifiée en direct : on repart du nouveau contenu
  if (calme.addEventListener) { calme.addEventListener('change', function () { arreter(); demarrer(); }); }
  window.phMack = { demarrer: demarrer, arreter: arreter };
  demarrer();
})();
