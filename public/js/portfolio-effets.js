/**
 * EFFETS D'UN PORTFOLIO CHOISIS PAR LE MEMBRE (D-135) : chargé seulement quand un effet est réglé, pour tous les modèles.
 * Réglages lus dans <html data-pf-effets> (JSON déjà vérifié par App\Support\Portfolio\PortfolioDesign) :
 *   { effets: { tout|titres|<partie>|<partie>:<n°> : apparition }, survol: { tout|<partie>|<partie>:<n°> : effet de carte } }
 *
 * Les mouvements utilisent translate, rotate et scale, distincts de « transform » : ils s'ajoutent à la mise en scène du modèle sans la casser.
 * Une apparition terminée ne laisse rien derrière elle. Sans script, à l'impression ou avec « réduire les animations » : tout est visible, immobile.
 */
(function () {
  'use strict';
  var D = document, R = D.documentElement, C;
  try { C = JSON.parse(R.getAttribute('data-pf-effets') || ''); } catch (e) { return; }
  if (!C || R.getAttribute('data-pf-motion') === 'none' || window.matchMedia('(prefers-reduced-motion:reduce)').matches || !D.body.animate) { return; }
  var effets = C.effets || {}, survol = C.survol || {}, calme = !!D.getElementById('pfs-calme'), souris = window.matchMedia('(hover:hover)').matches;

  /** Parties du site et leurs cartes, mêmes noms que dans l'éditeur */
  var PARTIES = {
    competences: ['#competences,#skills', ''],
    why: ['#why', '.pi-c,.mk-why-card,.dk-why-card,.why-card'],
    parcours: ['#parcours', '.pc-i,.mk-tl-item,.dk-tl-item,.tl-item,.timeline-item'],
    projets: ['#projets,#projects', '.pm-o,.mk-stack-outer,.dk-stack-outer'],
    services: ['#services', '.sv > li,.mk-svc-card,.dk-svc-card,.svc-card,.service-card'],
    offres: ['#formations,#formations-proposees,#courses', '.fo-c,.mk-fp-card,.dk-fp-card,.fp-card,.course-card'],
    temoignages: ['#temoignages', '.testi-card,.av-k,.mk-testi-card,.dk-testi-card'],
    faq: ['#faq', 'details,.mk-faq-item,.dk-faq-item,.faq-card,.faq-item'],
    contact: ['#contact', '.mk-contact-item,.dk-ct-item,.c-card,.contact-item']
  };
  var SORTIE = 'cubic-bezier(.16,1,.3,1)';
  /** i : rang de la carte, pour alterner les côtés */
  var ENTREES = {
    montee: function () { return [{ opacity: 0, translate: '0 64px' }]; },
    chute: function (i) { return [{ opacity: 0, translate: '0 -90px', rotate: (i % 2 ? 5 : -5) + 'deg' }]; },
    cotes: function (i) { return [{ opacity: 0, translate: (i % 2 ? 90 : -90) + 'px 0' }]; },
    zoom: function () { return [{ opacity: 0, scale: '.78' }]; },
    rebond: function () { return [{ opacity: 0, scale: '.6', translate: '0 40px' }, { opacity: 1, scale: '1.05', translate: '0 -8px', offset: .6 }, { scale: '.985', translate: '0 2px', offset: .82 }]; },
    eventail: function (i) { return [{ opacity: 0, translate: (i % 2 ? 70 : -70) + 'px 50px', rotate: (i % 2 ? 11 : -11) + 'deg' }]; },
    pliage: function (i) { return [{ opacity: 0, rotate: 'y ' + (i % 2 ? 80 : -80) + 'deg' }]; },
    volet: function () { return [{ clipPath: 'inset(0 100% 0 0)' }, { clipPath: 'inset(0 0 0 0)' }]; },
    rideau: function () { return [{ clipPath: 'inset(100% 0 0 0)', translate: '0 40px' }, { clipPath: 'inset(0 0 0 0)' }]; },
    brume: function () { return [{ opacity: 0, filter: 'blur(16px)', scale: '1.06' }, { filter: 'blur(0px)' }]; }
  };

  var attente = [], cartes = [];
  function regle(t, partie, n) { return t[partie + ':' + n] || t[partie] || (partie === 'titres' ? '' : t.tout) || ''; }

  Object.keys(PARTIES).forEach(function (p) {
    [].forEach.call(D.querySelectorAll(PARTIES[p][0]), function (sec) {
      if (!PARTIES[p][1]) { return; }
      sec.classList.add('pfx-sec');
      var n = 0;
      [].forEach.call(sec.querySelectorAll(PARTIES[p][1]), function (x) {
        if (x.getAttribute('aria-hidden') === 'true' || (x.parentElement && x.parentElement.closest(PARTIES[p][1]))) { return; }   // copie d'une bande qui défile, carte dans une carte
        n++;
        var e = regle(effets, p, n), s = regle(survol, p, n);
        if (ENTREES[e]) { attente.push({ x: x, e: e, i: n - 1, p: p }); }
        if (s && s !== 'modele') { cartes.push({ x: x, s: s }); }
      });
    });
  });
  if (ENTREES[effets.titres]) {
    [].forEach.call(D.querySelectorAll('section h2, section .sec-title'), function (t, i) {
      if (!t.parentElement.closest('h2,.sec-title') && !t.closest('#hero')) { attente.push({ x: t, e: effets.titres, i: i, p: 'titres' }); }
    });
  }

  /** L'effet du membre remplace l'apparition prévue par le modèle */
  function poser(x) { x.classList.add('vis', 'visible', 'vu', 'pfx-pose'); }

  function preparer(a) {
    poser(a.x);
    a.an = a.x.animate(ENTREES[a.e](a.i), { duration: a.e === 'rebond' ? 950 : 850, easing: a.e === 'rebond' ? 'ease-out' : SORTIE, fill: 'backwards' });
    a.an.pause();
  }
  function jouer(a, retard) { if (a.an) { var n = a.an; a.an = null; setTimeout(function () { n.play(); }, retard); } }
  function tout() { attente.forEach(function (a) { if (a.an) { a.an.cancel(); a.an = null; } }); }

  function apparitions(liste) {
    if (!liste.length || !window.IntersectionObserver) { return; }
    liste.forEach(preparer);
    var o = new IntersectionObserver(function (es) {
      var k = 0;
      es.forEach(function (x) { if (!x.isIntersecting) { return; } o.unobserve(x.target); liste.forEach(function (a) { if (a.x === x.target) { jouer(a, Math.min(k++, 6) * 90); } }); });
    }, { rootMargin: '0px 0px -7% 0px' });
    liste.forEach(function (a) { o.observe(a.x); });
  }
  window.addEventListener('beforeprint', tout);

  // ── cartes : au passage de la souris ; au doigt, la carte arrivée au milieu de l'écran ──
  cartes.forEach(function (c) { c.x.classList.add('pfx', 'pfx-' + c.s); });
  if (cartes.length && souris) {
    cartes.forEach(function (c) {
      if (c.s !== 'incline' && c.s !== 'lueur') { return; }
      var prevu = false, ev;
      c.x.addEventListener('pointermove', function (e) {
        ev = e; if (prevu) { return; } prevu = true;
        requestAnimationFrame(function () {
          prevu = false; var r = c.x.getBoundingClientRect(), x = (ev.clientX - r.left) / r.width, y = (ev.clientY - r.top) / r.height;
          c.x.style.setProperty('--fx-x', x * 100 + '%'); c.x.style.setProperty('--fx-y', y * 100 + '%');
          if (c.s === 'incline') { var a = .5 - y, b = x - .5; c.x.style.rotate = a.toFixed(3) + ' ' + b.toFixed(3) + ' 0 ' + (Math.sqrt(a * a + b * b) * 16).toFixed(2) + 'deg'; }
        });
      });
      c.x.addEventListener('pointerleave', function () { c.x.style.rotate = ''; });
    });
  } else if (cartes.length && window.IntersectionObserver) {
    var m = new IntersectionObserver(function (es) { es.forEach(function (x) { x.target.classList.toggle('pfx-actif', x.isIntersecting); }); }, { rootMargin: '-42% 0px -42% 0px' });
    cartes.forEach(function (c) { m.observe(c.x); });
  }

  // ── aperçu de l'éditeur : rien ne se rejoue à chaque frappe, sauf la partie dont on vient de changer l'effet ──
  function demande() { try { return window.parent !== window && window.parent.PHPfEffetVu || ''; } catch (e) { return ''; } }
  if (!calme) { apparitions(attente); return; }
  var voulu = demande();
  if (!voulu) { return; }
  setTimeout(function () {
    try { if (!window.frameElement || !window.frameElement.classList.contains('is-front')) { return; } window.parent.PHPfEffetVu = ''; } catch (e) { return; }
    var l = attente.filter(function (a) { return voulu === 'tout' || a.p === voulu; }), c = (l[0] || cartes[0] || {}).x;
    var cible = (PARTIES[voulu] && D.querySelector(PARTIES[voulu][0])) || (c && (c.closest('section') || c)), touche = false;
    function aller() { if (cible && !touche) { window.scrollTo({ top: Math.max(0, cible.getBoundingClientRect().top + window.pageYOffset - 40), behavior: 'instant' }); } }
    ['wheel', 'touchstart', 'keydown'].forEach(function (n) { window.addEventListener(n, function () { touche = true; }, { passive: true, once: true }); });
    aller(); apparitions(l); [80, 220, 450].forEach(function (t) { setTimeout(aller, t); });   // les scènes du modèle prennent leur hauteur un peu après
  }, 120);
})();
