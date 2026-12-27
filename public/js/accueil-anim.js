/* ═══════════════════════════════════════════════════════════════════════════
   Page d'accueil : mouvements au défilement (26/12/2026, D-064)
   1. Ordinateur : les trois cartes montent, restent fixées au centre pendant que leur document change en fondu, puis s'inclinent
      en s'écartant et partent vers le haut avec la page.
   1 bis. Téléphone : la scène reste fixe, les cartes glissent vers la gauche l'une après l'autre au rythme du défilement (D-066),
          ou au doigt, de gauche à droite et de droite à gauche (D-102).
   2. Grands titres : apparition lettre par lettre, de droite à gauche.
   3. Écrans, textes, offres et témoignages : entrée en glissant quand ils arrivent à l'écran.
   Rien n'est caché sans ce script. « Réduire les animations » (réglage de l'appareil) : aucun mouvement.
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
  'use strict';
  if (!window.matchMedia || !window.IntersectionObserver || window.matchMedia('(prefers-reduced-motion: reduce)').matches) { return; }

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

    function peindre() {
      var pas = cartes[1].offsetLeft - cartes[0].offsetLeft;
      pile.style.transform = 'translate3d(' + (-pos * pas).toFixed(1) + 'px,0,0)';
      cartes.forEach(function (c, i) {
        var d = borne(i - pos, -1.2, 1.2);
        c.style.transform = 'translateY(' + (Math.abs(d) * 22).toFixed(1) + 'px) rotate(' + (d * 7).toFixed(2) + 'deg) scale(' + (1 - Math.abs(d) * 0.08).toFixed(4) + ')';
      });
      Array.prototype.forEach.call(points.children, function (e, i) { e.classList.toggle('actif', i === Math.round(pos)); });
    }
    function boucle() {
      pos += (but - pos) * 0.24;
      if (Math.abs(but - pos) < 0.001) { pos = but; enCours = false; } else { requestAnimationFrame(boucle); }
      if (active) { peindre(); }
    }
    function suivre() {
      if (!active) { return; }
      var r = sc.getBoundingClientRect();
      base = centre(-r.top / Math.max(1, r.height - fixe.offsetHeight), n);
      if (r.bottom < 0 || r.top > window.innerHeight) { ecart = 0; }   // scène hors de l'écran : elle repart au rythme du défilement
      ecart = borne(ecart, -base, n - 1 - base);
      if (!doigt || !doigt.pris) { viser(base + ecart); }
    }
    function viser(v) {
      but = v;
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
      var avant = active; active = tel.matches;
      sc.classList.toggle('est-glisse', active);
      if (!active) { if (avant) { sc.style.marginTop = ''; pile.style.transform = ''; cartes.forEach(function (c) { c.style.transform = ''; }); } return; }
      sc.style.setProperty('--n', n);
      if (!points) { points = document.createElement('div'); points.className = 'mq-points'; points.setAttribute('aria-hidden', 'true'); cartes.forEach(function () { points.appendChild(document.createElement('i')); }); fixe.appendChild(points); gestes(); }
      // Les cartes arrivent juste sous les boutons, comme sur ordinateur : la moitié de l'écran laissée vide au-dessus d'elles est reprise.
      sc.style.marginTop = -Math.max(0, Math.round(pile.getBoundingClientRect().top - fixe.getBoundingClientRect().top - 30)) + 'px';
      suivre(); pos = but; peindre();
    }
    mesurer();
    window.addEventListener('scroll', suivre, { passive: true });
    window.addEventListener('resize', mesurer);
    window.addEventListener('load', mesurer);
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
        Array.from(mot).forEach(function (l) { var e = document.createElement('i'); e.className = 'mq-lettre-anim'; e.textContent = l; m.appendChild(e); lettres.push(e); });
        ligne.appendChild(m);
      });
      x[0].parentNode.replaceChild(ligne, x[0]);
      lignes.push(lettres);
    });
    lignes.forEach(function (l, k) { l.forEach(function (e, i) { e.style.transitionDelay = (k * 160 + (l.length - 1 - i) * 24) + 'ms'; }); });
    // Lecteurs d'écran : le titre complet, une seule fois.
    var lu = document.createElement('i'); lu.className = 'mq-lu'; lu.textContent = texte; titre.insertBefore(lu, titre.firstChild);
    return true;
  }

  /* ── 3. Entrées ──────────────────────────────────────────────────────── */
  function entrees() {
    var titres = new IntersectionObserver(function (l) {
      l.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add('mq-ecrit'); titres.unobserve(x.target); } });
    }, { rootMargin: '0px 0px -12% 0px' });
    document.querySelectorAll('.dm-title, .section-title, .cta-title').forEach(function (h) { if (decouper(h)) { h.classList.add('mq-a-ecrire'); titres.observe(h); } });

    var entree = new IntersectionObserver(function (l) {
      l.forEach(function (x) {
        if (!x.isIntersecting) { return; }
        entree.unobserve(x.target); x.target.style.opacity = '';
        var d = x.target.__mq;
        x.target.animate([{ opacity: 0, transform: d[0] }, { opacity: 1, transform: 'none' }], { duration: d[2] || 800, delay: d[1], easing: 'cubic-bezier(.22,1,.36,1)', fill: 'backwards' });
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    function entrer(e, depuis, retard, duree) { if (!e || !e.animate) { return; } e.__mq = [depuis, retard, duree]; e.style.opacity = '0'; entree.observe(e); }

    document.querySelectorAll('.mq-grille').forEach(function (g, i) {
      entrer(g.querySelector('.mq-ecran'), 'translateY(70px) scale(.94) rotate(' + (i % 2 ? '-1.5' : '1.5') + 'deg)', 0, 1000);
      g.querySelectorAll('.dm-sub, .mq-texte li, .mq-texte .btn').forEach(function (e, k) { entrer(e, 'translateY(18px)', 150 + k * 80); });
    });
    // Cartes des offres et des témoignages : elles arrivent de la droite, l'une après l'autre.
    ['#tarifs .ab-plan', '#temoignages .testi-card'].forEach(function (s) {
      document.querySelectorAll(s).forEach(function (e, k) { e.classList.remove('fade-up'); e.style.transitionDelay = ''; entrer(e, 'translateX(' + (window.innerWidth > 760 ? 90 : 30) + 'px)', (k % 4) * 110); });
    });
  }

  function lancer() { scene(); glisse(); entrees(); }
  window.PHAccueilAnim = { vue: vue, pose: pose, centre: centre, cible: cible };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', lancer); } else { lancer(); }
})();
