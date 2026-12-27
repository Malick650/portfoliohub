/* Page « Modèles » (D-104) : les cartes de chaque gamme tournent en arc au défilement, chaque gamme à sa façon.
   Téléphone : la gamme reste fixée et les modèles passent un par un (défilement, doigt ou appui sur une carte).
   Ordinateur : la gamme se déploie en entrant à l'écran ; la carte survolée passe devant.
   Sans ce script, ou avec « Réduire les animations » : simple grille, tout reste visible. */
(function () {
  'use strict';
  function borne(v, a, b) { return Math.max(a, Math.min(b, v)); }
  /** Carte au centre (0 à n - 1) selon l'avancement p : un temps d'arrêt sur chacune, puis le passage à la suivante. */
  function centre(p, n) {
    var x = borne(p, 0, 1) * (n - 0.6), i = Math.min(n - 1, Math.floor(x)), f = i === n - 1 ? 0 : borne((x - i - 0.35) / 0.65, 0, 1);
    return i + f * f * (3 - 2 * f);
  }
  function r(v) { return Math.round(v * 100) / 100; }
  function t(x, y, tour, taille, plus) { return 'translate(' + r(x) + '%,' + r(y) + '%)' + (plus || '') + ' rotate(' + r(tour) + 'deg) scale(' + r(taille) + ')'; }

  // ZOOM : grossissement de la carte survolée sur ordinateur.
  var ZOOM = 1.14, LARGE = { roue: 0.78, cascade: 0.8, livre: 1.04, eventail: 0.6, pont: 0.78, tambour: 0.8, balancier: 0.54, orbite: 0.76, horizon: 0.88 };   // LARGE : écart entre deux cartes, en part de carte
  /* tel(d) : place d'une carte à d rangs du centre. ordi(d, a) : place dans la gamme déployée, a = |d|. [x, y en % de la carte, rotation, taille, 3D] */
  var GESTES = {
    roue: { origine: '50% 175%', tel: function (d) { return t(0, 0, d * 24, 1); }, ordi: function (d, a) { return [d * 78, a * a * 2.4, d * 5, 1]; } },
    cascade: { origine: '50% 50%', dessus: true, tel: function (d) { return d > 0 ? t(d * 34, d * 118, d * 14, 1) : t(d * 5, d * 5, d * 4, 1 + d * 0.07); }, ordi: function (d) { return [d * 80, d * 5, 0, 1]; } },
    livre: { origine: '50% 50%', tel: function (d) { return t(d * 74, 0, 0, 1, ' rotateY(' + r(d * -62) + 'deg)'); }, ordi: function (d) { return [d * 104, 0, 0, 1, -d * 26]; } },
    eventail: { origine: '0% 125%', tel: function (d) { return t(0, 0, d * 34, 1); }, ordi: function (d, a) { return [d * 60, a * a * 2.6, d * 6, 1]; } },
    pont: { origine: '50% -75%', tel: function (d) { return t(0, 0, d * -26, 1); }, ordi: function (d, a) { return [d * 78, a * a * -2.4, d * -4, 1]; } },
    tambour: { origine: '50% 50%', tel: function (d) { return t(0, Math.sin(borne(d, -1.5, 1.5)) * 92, 0, 1 - Math.abs(d) * 0.12, ' rotateX(' + r(d * -52) + 'deg)'); }, ordi: function (d, a) { return [d * 80, 0, 0, 1 + a * 0.04, -d * 20]; } },
    balancier: { origine: '-70% 50%', tel: function (d) { return t(0, 0, d * 40, 1); }, ordi: function (d, a, i) { return [d * 54, i % 2 ? 16 : -16, i % 2 ? 2.5 : -2.5, 1]; } },
    orbite: { origine: '50% 50%', tel: function (d) { var g = d * 1.15; return t(Math.sin(g) * 105, -(1 - Math.cos(g)) * 62, d * 5, 0.62 + 0.38 * Math.cos(g)); }, ordi: function (d, a) { return [d * 76, a * -17, d * 3, 1 - a * 0.13]; } },
    horizon: { origine: '50% 50%', tel: function (d) { return d > 0 ? t(d * 26, d * -78, d * 8, Math.max(0.3, 1 - d * 0.5)) : t(d * 26, d * -125, d * -6, 1 - d * 0.3); }, ordi: function (d) { return [d * 88, d * -13, 0, 1 - d * 0.12]; } }
  };

  function gamme(boite) {
    var g = GESTES[boite.getAttribute('data-geste')], fixe = boite.querySelector('.mo-fixe'), pile = boite.querySelector('.mo-pile');
    var cartes = Array.prototype.slice.call(pile.children), n = cartes.length; if (!g || !n) { return null; }
    var petit = window.matchMedia('(max-width: 900px)'), pos = 0, but = 0, enCours = false, devant = -1, doigt = null, glisse = false, points = null, sens = 1, joue = -1;

    if (n > 1) {
      points = document.createElement('div'); points.className = 'mo-points'; points.setAttribute('aria-hidden', 'true');
      cartes.forEach(function () { points.appendChild(document.createElement('i')); }); fixe.insertBefore(points, pile.nextSibling);   // les repères sous les cartes, puis le bouton d'action
    }
    function peindre() {
      var tel = petit.matches;
      cartes.forEach(function (c, i) {
        var d, a, o;
        if (tel) {
          d = i - pos; a = Math.abs(d);
          c.style.transformOrigin = g.origine; c.style.transform = g.tel(d);
          c.style.opacity = a > 1.9 ? 0 : 1; c.style.zIndex = g.dessus ? i + 1 : 20 - Math.round(a * 4);
          c.classList.toggle('est-devant', a < 0.5); return;
        }
        d = i - (n - 1) / 2; a = Math.abs(d); o = g.ordi(d, a, i);
        var haut = i === devant, ecart = devant >= 0 && !haut ? (i < devant ? -8 : 8) : 0;   // la carte survolée grandit au centre de sa place, les autres s'écartent
        c.style.transformOrigin = '50% 50%';
        c.style.transform = t((o[0] + ecart) * pos, (haut ? 0 : o[1]) * pos + (1 - pos) * 16 * sens, haut ? 0 : o[2] * pos, haut ? ZOOM : o[3], o[4] && !haut ? ' rotateY(' + r(o[4] * pos) + 'deg)' : '');
        c.style.opacity = 1; c.style.zIndex = haut ? 40 : 20 - Math.round(a * 2); c.classList.toggle('est-devant', haut);
      });
      if (points) { Array.prototype.forEach.call(points.children, function (e, i) { e.classList.toggle('actif', i === Math.round(pos)); }); }
    }
    /** Portfolios : la carte devant fait défiler son contenu, les autres reviennent en haut (public/js/ph-vrai.js). */
    function montrer(i) {
      if (i === joue || !window.PHVrai) { return; } joue = i;
      cartes.forEach(function (c, k) { var b = c.querySelector('[data-defile]'); if (b && (k === i || b.__joue)) { window.PHVrai.jouer(b, k === i); } });
    }
    function boucle() {
      pos += (but - pos) * (petit.matches ? 0.22 : 0.1);
      if (Math.abs(but - pos) < 0.002) { pos = but; enCours = false; if (petit.matches && joue >= 0) { montrer(Math.round(pos)); } } else { requestAnimationFrame(boucle); }
      peindre();
    }
    function viser(v) { but = v; if (!enCours && but !== pos) { enCours = true; requestAnimationFrame(boucle); } }
    function suivre() {
      var b = boite.getBoundingClientRect(), H = window.innerHeight;
      if (b.bottom < -H || b.top > 2 * H) { return; }
      if (!petit.matches) { var bas = (H * 0.92 - b.top) / (H * 0.5), haut = (b.bottom - H * 0.1) / (H * 0.4); sens = haut < bas ? -1 : 1; viser(borne(Math.min(bas, haut), 0, 1)); return; }
      montrer(b.top < H * 0.4 && b.bottom > H * 0.6 ? Math.round(pos) : -1);
      if (!glisse) { viser(centre(-b.top / Math.max(1, b.height - fixe.offsetHeight), n)); }
    }
    function aller(i) {
      var b = boite.getBoundingClientRect(), course = b.height - fixe.offsetHeight;
      window.scrollTo({ top: window.pageYOffset + b.top + course * (borne(i, 0, n - 1) + 0.15) / (n - 0.6), behavior: 'instant' });
      viser(borne(i, 0, n - 1));
    }
    cartes.forEach(function (c, i) {
      c.addEventListener('pointerenter', function (e) { if (!petit.matches && e.pointerType === 'mouse') { devant = i; montrer(i); peindre(); } });
      c.addEventListener('focusin', function () { if (petit.matches) { if (Math.round(but) !== i && c.matches(':has(:focus-visible)')) { aller(i); } } else { devant = i; peindre(); } });
      c.addEventListener('click', function (e) { if (petit.matches && Math.round(pos) !== i) { e.preventDefault(); aller(i); } });
    });
    pile.addEventListener('pointerleave', function () { if (!petit.matches) { devant = -1; montrer(-1); peindre(); } });
    pile.addEventListener('focusout', function () { if (!petit.matches) { devant = -1; peindre(); } });
    /* Au doigt : de gauche à droite et de droite à gauche. Un geste vertical laisse la page défiler. */
    pile.addEventListener('pointerdown', function (e) { if (petit.matches && e.isPrimary) { doigt = { id: e.pointerId, x: e.clientX, y: e.clientY, de: Math.round(pos), dx: 0 }; glisse = false; } });
    pile.addEventListener('pointermove', function (e) {
      if (!doigt || e.pointerId !== doigt.id) { return; }
      var dx = e.clientX - doigt.x;
      if (!glisse && (Math.abs(dx) < 8 || Math.abs(dx) < Math.abs(e.clientY - doigt.y))) { return; }
      if (!glisse) { glisse = true; try { pile.setPointerCapture(e.pointerId); } catch (x) { /* doigt déjà levé */ } }
      doigt.dx = dx; viser(borne(doigt.de - dx / (pile.clientWidth * 0.7), -0.2, n - 0.8));
    });
    function lever() {
      if (!doigt) { return; } var k = doigt; doigt = null;
      if (glisse) { glisse = false; aller(k.de + (k.dx < -36 ? 1 : k.dx > 36 ? -1 : 0)); }
    }
    pile.addEventListener('pointerup', lever); pile.addEventListener('pointercancel', lever);
    pile.addEventListener('dragstart', function (e) { e.preventDefault(); });
    return { suivre: suivre, mesurer: function () {
      devant = -1;
      if (petit.matches) { pile.style.removeProperty('--c'); } else {   // la plus grande carte qui tient : en largeur toutes côte à côte, en hauteur dans l'écran
        var plat = boite.closest('.mo-portfolio'), place = pile.clientWidth - 40;
        pile.style.setProperty('--c', Math.round(borne(place / (1 + (n - 1) * LARGE[boite.getAttribute('data-geste')]), 220, plat ? window.innerHeight * 0.95 : window.innerHeight * 0.58)) + 'px');
      }
       suivre(); pos = but; peindre(); } };
  }

  function lancer() {
    if (!window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }
    var page = document.querySelector('.mo'); if (!page) { return; }
    page.classList.add('anime');
    var l = Array.prototype.map.call(page.querySelectorAll('.mo-g'), gamme).filter(Boolean);
    var suivre = function () { l.forEach(function (g) { g.suivre(); }); }, mesurer = function () { l.forEach(function (g) { g.mesurer(); }); };
    mesurer(); window.addEventListener('scroll', suivre, { passive: true }); window.addEventListener('resize', mesurer); window.addEventListener('load', mesurer);
  }
  window.PHModeles = { centre: centre, gestes: GESTES };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', lancer); } else { lancer(); }
})();
