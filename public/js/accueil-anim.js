/* ═══════════════════════════════════════════════════════════════════════════
   Page d'accueil : mouvements au défilement (26/12/2026, D-064)
   1. Ordinateur : les trois cartes montent, restent fixées au centre pendant que leur document change en fondu, puis s'inclinent
      en s'écartant et partent vers le haut avec la page.
   1 bis. Téléphone : la scène reste fixe, les cartes glissent vers la gauche l'une après l'autre au rythme du défilement (D-066),
          ou au doigt, de gauche à droite et de droite à gauche (D-102).
   2. Grands titres : apparition lettre par lettre, de droite à gauche.
   3. Écrans, textes, offres et témoignages : entrée en glissant quand ils arrivent à l'écran.
      Les entrées 2 et 3 se rejouent à chaque passage, et sont différentes en remontant (D-105).
   Rien n'est caché sans ce script. « Réduire les animations » (réglage de l'appareil) : aucun mouvement.
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
  'use strict';
  if (!window.matchMedia || !window.IntersectionObserver || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }

  var ETROIT = window.innerWidth <= 760;                       // téléphone : titres mot par mot, entrées courtes, jouées une seule fois (D-116)
  function borne(v, a, b) { return Math.max(a, Math.min(b, v)); }

  /* ── 1. Les trois cartes ─────────────────────────────────────────────── */
  var MENU = 70, MARGE = 50;                                   // place prise par le menu du haut ; air autour des cartes
  var ETAPES = [[0.10, 0.52], [0.22, 0.64], [0.34, 0.76]];     // avancement où chaque carte change de document (lettre, CV, portfolio)
  var PENCHE = 0.60;                                           // avancement où les cartes commencent à s'incliner

  /** Document montré par la carte i (0, 1 ou 2) selon l'avancement p de la scène. */
  function vue(i, p) { return p >= ETAPES[i][1] ? 2 : p >= ETAPES[i][0] ? 1 : 0; }

  /** Position des cartes : t = 0 en éventail (comme à l'arrivée), t = 1 au moment de partir. */
  function pose(i, t) {
    if (i === 1) { return 'translateY(' + (-46 * t).toFixed(1) + 'px) scale(' + (1 - 0.05 * t).toFixed(4) + ')'; }
    var s = i === 0 ? -1 : 1;
    return 'translate(' + (s * 26 * t).toFixed(1) + 'px,' + (-14 * t).toFixed(1) + 'px) rotate(' + (s * (4 + 15 * t)).toFixed(2) + 'deg)';
  }

  function scene() {
    var sc = document.querySelector('.mq-scene'); if (!sc) { return; }
    var pile = sc.querySelector('.mq-pile'), cartes = Array.prototype.slice.call(sc.querySelectorAll('.mq-f'));
    var large = window.matchMedia('(min-width: 1081px) and (min-height: 540px)');
    var active = false, t = 0, but = 0, enCours = false, images = false;

    function chargerImages() {
      if (images) { return; } images = true;
      sc.querySelectorAll('img[data-src]').forEach(function (im) { im.src = im.getAttribute('data-src'); im.removeAttribute('data-src'); });
      sc.querySelectorAll('[data-vrai-tard]').forEach(function (b) { b.setAttribute('data-vrai', b.getAttribute('data-vrai-tard')); b.removeAttribute('data-vrai-tard'); if (window.PHVrai) { window.PHVrai.suivre(b); } });
    }
    function mesurer() {
      active = large.matches;
      sc.classList.toggle('est-fixe', active);
      if (!active) {
        sc.style.marginTop = ''; pile.style.transform = '';
        cartes.forEach(function (c) { c.style.transform = ''; montrer(c, 0); });
        return;
      }
      var h = window.innerHeight, haut = pile.offsetHeight, e = Math.min(1.2, (h - MENU - MARGE) / haut);
      pile.style.transform = 'scale(' + e.toFixed(4) + ')';
      sc.style.marginTop = Math.round(48 - MENU - (h - MENU - haut * e) / 2) + 'px';   // même écart sous le texte qu'avant
      suivre(); t = but; peindre();
    }
    function montrer(c, n) { c.querySelectorAll('.mq-vue').forEach(function (v, k) { v.classList.toggle('est-vue', k === n); }); }
    function peindre() { cartes.forEach(function (c, i) { c.style.transform = pose(i, t); }); }
    function boucle() {
      t += (but - t) * 0.16;
      if (Math.abs(but - t) < 0.002) { t = but; enCours = false; } else { requestAnimationFrame(boucle); }
      peindre();
    }
    function suivre() {
      if (!active) { return; }
      var r = sc.getBoundingClientRect(), p = -r.top / Math.max(1, r.height - window.innerHeight);
      if (p > -0.3) { chargerImages(); }
      cartes.forEach(function (c, i) { montrer(c, vue(i, p)); });
      but = borne((p - PENCHE) / (1.25 - PENCHE), 0, 1);       // l'inclinaison continue pendant le départ vers le haut
      if (!enCours && but !== t) { enCours = true; requestAnimationFrame(boucle); }
    }
    mesurer();
    window.addEventListener('scroll', suivre, { passive: true });
    window.addEventListener('resize', mesurer);
    window.addEventListener('load', mesurer);
  }

  /* ── 1 bis. Téléphone : les cartes glissent vers la gauche ─────────────── */
  /** Carte au centre (0 à n - 1, avec décimales) selon l'avancement p : un temps d'arrêt sur chacune, puis le passage à la suivante. */
  function centre(p, n) {
    var x = borne(p, 0, 1) * (n - 0.6), i = Math.min(n - 1, Math.floor(x)), f = i === n - 1 ? 0 : borne((x - i - 0.35) / 0.65, 0, 1);
    return i + f * f * (3 - 2 * f);
  }

  /** Carte visée quand le doigt se lève : `parcouru` = part d'une carte déjà glissée, `vitesse` en px/ms (positive vers la gauche). */
  function cible(depart, parcouru, vitesse, n) {
    var d = Math.round(depart), saut = Math.abs(parcouru) > 0.18 || Math.abs(vitesse) > 0.35 ? (Math.abs(vitesse) > 0.35 ? vitesse : parcouru) : 0;
    return borne(d + (saut > 0 ? 1 : saut < 0 ? -1 : 0), 0, n - 1);
  }

  function glisse() {
    var sc = document.querySelector('.mq-scene'); if (!sc) { return; }
    var fixe = sc.querySelector('.mq-fixe'), pile = sc.querySelector('.mq-pile'), cartes = Array.prototype.slice.call(sc.querySelectorAll('.mq-f')), n = cartes.length;
    if (!fixe || n < 2) { return; }
    var tel = window.matchMedia('(max-width: 760px) and (min-height: 480px)'), active = false, pos = 0, but = 0, enCours = false, points = null;
    var base = 0, ecart = 0, doigt = null;                      // carte donnée par le défilement ; ce que le doigt y ajoute ; geste en cours
    var liees = [], repere = -1, large = 0;                       // trajets joués par le navigateur au rythme du défilement (ViewTimeline, D-116)

    var pas = 0;
    function place(x) { return 'translate3d(' + (-x * pas).toFixed(1) + 'px,0,0)'; }
    function allure(i, x) {
      var d = borne(i - x, -1.2, 1.2);
      return 'translateY(' + (Math.abs(d) * 22).toFixed(1) + 'px) rotate(' + (d * 7).toFixed(2) + 'deg) scale(' + (1 - Math.abs(d) * 0.08).toFixed(4) + ')';
    }
    function reperer() {
      var i = Math.round(pos); if (i === repere) { return; } repere = i;
      Array.prototype.forEach.call(points.children, function (e, k) { e.classList.toggle('actif', k === i); });
    }
    function peindre() {
      pile.style.transform = place(pos);
      cartes.forEach(function (c, i) { c.style.transform = allure(i, pos); });
      reperer();
    }
    /** Le navigateur fait glisser les cartes lui-même : elles suivent le doigt sans attendre le script. */
    function lier() {
      if (liees.length || !window.ViewTimeline || !pile.animate) { return; }
      var temps = new window.ViewTimeline({ subject: sc, axis: 'block' }), t = n * 14, x = [];
      for (var k = 0; k <= t; k++) { x.push(centre(k / t, n)); }
      var o = { timeline: temps, rangeStart: 'contain 0%', rangeEnd: 'contain 100%', fill: 'both', easing: 'linear' };
      liees = [pile.animate(x.map(function (v) { return { transform: place(v) }; }), o)].concat(cartes.map(function (c, i) { return c.animate(x.map(function (v) { return { transform: allure(i, v) }; }), o); }));
    }
    function delier() { liees.forEach(function (a) { a.cancel(); }); liees = []; }
    function boucle() {
      pos += (but - pos) * 0.24;
      if (Math.abs(but - pos) < 0.001) { pos = but; enCours = false; } else { requestAnimationFrame(boucle); }
      if (active) { peindre(); if (!enCours && !doigt && ecart === 0) { lier(); } }
    }
    function suivre() {
      if (!active) { return; }
      var r = sc.getBoundingClientRect();
      base = centre(-r.top / Math.max(1, r.height - fixe.offsetHeight), n);
      if (r.bottom < 0 || r.top > window.innerHeight) { ecart = 0; }   // scène hors de l'écran : elle repart au rythme du défilement
      ecart = borne(ecart, -base, n - 1 - base);
      if (doigt && doigt.pris) { return; }
      if (ecart === 0 && liees.length) { but = pos = base; reperer(); return; }
      viser(base + ecart);
    }
    function viser(v) {
      but = v; if (but !== pos && liees.length) { peindre(); delier(); }
      if (!enCours && but !== pos) { enCours = true; requestAnimationFrame(boucle); }
    }
    /** Amène la carte i au centre. Scène fixée : la page se cale sur cette carte, pour que le défilement reprenne d'ici ; sinon la page ne bouge pas. */
    function aller(i) {
      var r = sc.getBoundingClientRect(), course = r.height - fixe.offsetHeight;
      ecart = i - base;
      if (r.top <= 0 && -r.top <= course) { ecart = 0; window.scrollTo({ top: window.pageYOffset + r.top + course * (i + 0.15) / (n - 0.6), behavior: 'instant' }); }
      viser(i);
    }
    function gestes() {
      pile.addEventListener('pointerdown', function (e) {
        if (active && e.isPrimary) { doigt = { id: e.pointerId, x: e.clientX, y: e.clientY, de: but, pris: false, dx: 0, t: e.timeStamp, v: 0 }; }
      });
      pile.addEventListener('pointermove', function (e) {
        if (!doigt || e.pointerId !== doigt.id) { return; }
        var dx = e.clientX - doigt.x, dy = e.clientY - doigt.y;
        if (!doigt.pris) {
          if (Math.abs(dx) < 8 || Math.abs(dx) < Math.abs(dy)) { return; }      // geste vertical : la page défile normalement
          doigt.pris = true; if (pile.setPointerCapture) { try { pile.setPointerCapture(e.pointerId); } catch (x) { /* doigt déjà levé */ } }
        }
        doigt.v = (doigt.dx - dx) / Math.max(1, e.timeStamp - doigt.t); doigt.dx = dx; doigt.t = e.timeStamp;
        viser(borne(doigt.de - dx / (cartes[1].offsetLeft - cartes[0].offsetLeft || 1), -0.25, n - 0.75));
      });
      function lever(e) {
        if (!doigt || e.pointerId !== doigt.id) { return; }
        var g = doigt; doigt = null;
        if (g.pris) { aller(cible(g.de, but - g.de, e.type === 'pointerup' && e.timeStamp - g.t < 80 ? g.v : 0, n)); }
      }
      pile.addEventListener('pointerup', lever); pile.addEventListener('pointercancel', lever);
      pile.addEventListener('dragstart', function (e) { if (active) { e.preventDefault(); } });
    }
    function mesurer() {
      var avant = active; active = tel.matches; large = window.innerWidth; delier(); repere = -1;
      sc.classList.toggle('est-glisse', active);
      if (!active) { if (avant) { sc.style.marginTop = ''; pile.style.transform = ''; cartes.forEach(function (c) { c.style.transform = ''; }); } return; }
      sc.style.setProperty('--n', n);
      cartes.forEach(function (c) { Array.prototype.forEach.call(c.querySelectorAll('.est-vue img[loading=lazy]'), function (im) { im.loading = 'eager'; }); });   // prêtes avant leur tour
      if (!points) { points = document.createElement('div'); points.className = 'mq-points'; points.setAttribute('aria-hidden', 'true'); cartes.forEach(function () { points.appendChild(document.createElement('i')); }); fixe.appendChild(points); gestes(); }
      // Les cartes arrivent juste sous les boutons, comme sur ordinateur : la moitié de l'écran laissée vide au-dessus d'elles est reprise.
      sc.style.marginTop = -Math.max(0, Math.round(pile.getBoundingClientRect().top - fixe.getBoundingClientRect().top - 30)) + 'px';
      pas = cartes[1].offsetLeft - cartes[0].offsetLeft;
      suivre(); pos = but; peindre(); if (ecart === 0) { lier(); }
    }
    mesurer();
    window.addEventListener('scroll', suivre, { passive: true });
    window.addEventListener('resize', function () { if (window.innerWidth !== large || window.innerWidth > 760) { mesurer(); } });   // barre d'adresse du téléphone : la hauteur change en plein geste, rien à refaire
    window.addEventListener('load', mesurer);
  }

  /** Ordre d'apparition des lettres : de droite à gauche en descendant, de gauche à droite en remontant. */
  function retarder(titre, monte) {
    titre.__lignes.forEach(function (l, k) { l.forEach(function (e, i) { e.style.transitionDelay = (k * 160 + (ETROIT ? i * 60 : (monte ? i : l.length - 1 - i) * 24)) + 'ms'; }); });
  }

  /* ── 2. Titres lettre par lettre ─────────────────────────────────────── */
  function decouper(titre) {
    var lignes = [], texte = titre.textContent.replace(/\s+/g, ' ').trim();
    var noeuds = [];
    Array.prototype.forEach.call(titre.childNodes, function (n) {
      if (n.nodeType === 3 && n.nodeValue.trim()) { noeuds.push([n, n.nodeValue]); }
      else if (n.nodeType === 1 && !n.children.length && n.textContent.trim()) { noeuds.push([n.firstChild, n.textContent]); }
    });
    if (!noeuds.length) { return false; }
    noeuds.forEach(function (x) {
      var ligne = document.createElement('i'), lettres = []; ligne.className = 'mq-ligne'; ligne.setAttribute('aria-hidden', 'true');
      x[1].trim().split(/\s+/).forEach(function (mot, k) {
        if (k) { ligne.appendChild(document.createTextNode(' ')); }
        var m = document.createElement('i'); m.className = 'mq-mot';      // un mot n'est jamais coupé en fin de ligne
        (ETROIT ? [mot] : Array.from(mot)).forEach(function (l) { var e = document.createElement('i'); e.className = 'mq-lettre-anim'; e.textContent = l; m.appendChild(e); lettres.push(e); });
        ligne.appendChild(m);
      });
      x[0].parentNode.replaceChild(ligne, x[0]);
      lignes.push(lettres);
    });
    titre.__lignes = lignes; retarder(titre, false);
    // Lecteurs d'écran : le titre complet, une seule fois.
    var lu = document.createElement('i'); lu.className = 'mq-lu'; lu.textContent = texte; titre.insertBefore(lu, titre.firstChild);
    return true;
  }

  /* ── 3. Entrées ──────────────────────────────────────────────────────── */
  var hauteur = window.pageYOffset || 0, monte = false;        // la personne remonte-t-elle la page ?
  window.addEventListener('scroll', function () { var y = window.pageYOffset; if (y !== hauteur) { monte = y < hauteur; hauteur = y; } }, { passive: true });

  function entrees() {
    var titres = new IntersectionObserver(function (l) {
      l.forEach(function (x) {
        var h = x.target; if (!x.isIntersecting || h.classList.contains('mq-ecrit')) { return; }
        if (ETROIT) { h.classList.add('mq-ecrit'); titres.unobserve(h); return; }
        retarder(h, monte); h.classList.toggle('mq-monte', monte); void h.offsetWidth; h.classList.add('mq-ecrit');
      });
    }, { rootMargin: '0px 0px -12% 0px' });

    var entree = new IntersectionObserver(function (l) {
      l.forEach(function (x) {
        var e = x.target, d = e.__mq; if (!x.isIntersecting || d.vu) { return; }
        d.vu = true; e.style.opacity = '';
        // `net` : part du mouvement au bout de laquelle l'élément est tout à fait visible (écrans des démonstrations : le pivot se voit).
        var de = { opacity: 0, transform: monte ? d.monte : d.descend };
        d.anim = e.animate(d.net ? [de, { opacity: 1, offset: d.net }, { opacity: 1, transform: 'none' }] : [de, { opacity: 1, transform: 'none' }],
          { duration: d.duree || 800, delay: monte ? d.retardMonte : d.retard, easing: 'cubic-bezier(.22,1,.36,1)', fill: 'backwards' });
        if (ETROIT) { entree.unobserve(e); return; }
        d.anim.onfinish = function () { d.anim = null; if (dehors(e)) { cacher(e); } };
      });
    }, { rootMargin: '0px 0px -8% 0px' });

    // Sortie complète de l'écran, en haut ou en bas : l'élément est remis en attente pour son prochain passage.
    function dehors(e) { var r = e.getBoundingClientRect(); return r.bottom <= 0 || r.top >= window.innerHeight; }
    function cacher(e) {
      if (e.__lignes) { e.classList.remove('mq-ecrit'); return; }
      if (e.__mq.anim) { return; }                               // en plein mouvement : décidé à la fin
      e.__mq.vu = false; e.style.opacity = '0';
    }
    var sortie = ETROIT ? { observe: function () {} } : new IntersectionObserver(function (l) { l.forEach(function (x) { if (!x.isIntersecting && (x.target.__lignes || x.target.__mq.vu)) { cacher(x.target); } }); });

    document.querySelectorAll('.dm-title, .section-title, .cta-title').forEach(function (h) { if (decouper(h)) { h.classList.add('mq-a-ecrire'); titres.observe(h); sortie.observe(h); } });

    /** o : descend et monte (positions de départ), retard, retardMonte, duree, vu (déjà à l'écran à l'ouverture de la page). */
    function entrer(e, o) {
      if (!e || !e.animate || (ETROIT && o.vu)) { return; }
      if (ETROIT) { o.descend = o.monte = 'translateY(24px)'; o.duree = 520; o.net = 0; o.retard = o.retardMonte = Math.min(120, o.retard); }
      if (o.retardMonte === undefined) { o.retardMonte = o.retard; }
      e.__mq = o; if (!o.vu) { e.style.opacity = '0'; } entree.observe(e); sortie.observe(e);
    }
    var ecart = window.innerWidth > 760 ? 90 : 30;

    // Haut de page : l'arrivée est faite par la feuille de style ; au retour, le texte redescend à sa place.
    document.querySelectorAll('.mq-hero>:not(.mq-scene)').forEach(function (e, k, t) {
      entrer(e, { descend: 'translateY(24px)', monte: 'translateY(-34px) scale(.96)', retard: k * 70, retardMonte: (t.length - 1 - k) * 80, vu: true });
    });
    document.querySelectorAll('.dm').forEach(function (g, i) {
      var s = i % 2 ? -1 : 1;
      entrer(g.querySelector('.mq-ecran'), { descend: 'perspective(1400px) translateY(60px) rotateX(24deg) scale(.88)', monte: 'perspective(1400px) translateY(-60px) rotateX(-24deg) scale(.88)', retard: 0, duree: 1200, net: 0.35 });
      g.querySelectorAll('.mq-appel .btn, .mq-dit, .mq-points-forts li').forEach(function (e, k, t) {
        entrer(e, { descend: 'translateY(22px)', monte: 'translateX(' + s * -34 + 'px)', retard: 60 + k * 70, retardMonte: 40 + (t.length - 1 - k) * 70 });
      });
    });
    // Cartes des offres et des témoignages : l'une après l'autre, de la droite en descendant, en s'ouvrant depuis la gauche en remontant.
    ['#tarifs .ab-plan', '#temoignages .testi-card'].forEach(function (s) {
      document.querySelectorAll(s).forEach(function (e, k) {
        e.classList.remove('fade-up'); e.style.transitionDelay = '';
        entrer(e, { descend: 'translateX(' + ecart + 'px)', monte: 'translate(' + -ecart / 2 + 'px,-40px) scale(.92)', retard: (k % 4) * 110, retardMonte: (3 - k % 4) * 90 });
      });
    });
    document.querySelectorAll('.fade-up').forEach(function (e) { e.classList.remove('fade-up'); entrer(e, { descend: 'translateY(30px)', monte: 'translateY(-30px)', retard: 0 }); });
  }

  function lancer() { scene(); glisse(); entrees(); }
  window.PHAccueilAnim = { vue: vue, pose: pose, centre: centre, cible: cible };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', lancer); } else { lancer(); }
})();
