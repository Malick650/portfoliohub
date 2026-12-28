/* ═══════════════════════════════════════════════════════════════════════════
   Page d'accueil : écrans des démonstrations (D-057, D-058)
   Chaque section montre le VRAI écran de l'outil (/accueil/demo/{écran}) dans une iframe, joué par public/js/accueil-ecran.js.
   Ici, seulement la taille :
     - films (D-117, D-118) : quand ils existent, la démonstration est un film du vrai écran, léger et prêt tout de suite ; sinon, l'écran vivant ;
     - sur ordinateur, l'écran vivant est rendu à sa taille d'origine (data-w × data-h, ex. 1440 × 860) puis réduit à la largeur de la section :
       la mise en page est celle que voit l'utilisateur de l'outil ;
     - sur téléphone, un film du même écran (data-film, enregistré par tools/dev/filmer-demos.mjs) : jouer l'outil entier figeait la page
       jusqu'à 2 secondes pendant le défilement (D-117). Sans film, l'iframe prend la largeur réelle de l'écran.
   Passer d'un mode à l'autre recharge l'écran (sa démonstration s'adapte au mode au démarrage).
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
  'use strict';

  var TELEPHONE = 760;      // en dessous : vraie mise en page de téléphone
  var HAUT_TEL = 680;

  /* Le film (D-117 sur téléphone, D-118 sur ordinateur) : chargé à l'approche, joué seulement à l'écran. Économie de données ou animations réduites : l'image seule. */
  var voit = null;
  function film(boite, tel) {
    var v = boite.querySelector('video'), f = boite.querySelector('iframe'), src = boite.getAttribute(tel ? 'data-film' : 'data-film-ordi');
    if (v && v.getAttribute('data-de') !== src) { if (voit) { voit.unobserve(v); } v.pause(); v.remove(); v = null; f.hidden = false; }      // téléphone tourné : l'autre film
    if (!src) { return false; }
    if (f.getAttribute('src')) { f.setAttribute('data-src', f.getAttribute('src')); f.removeAttribute('src'); }
    f.hidden = true;
    if (!v) {
      v = document.createElement('video'); v.muted = v.loop = v.playsInline = true; v.preload = 'none'; v.setAttribute('muted', ''); v.setAttribute('playsinline', '');
      v.setAttribute('data-de', src); v.poster = boite.getAttribute(tel ? 'data-affiche' : 'data-affiche-ordi') || ''; v.tabIndex = -1; v.setAttribute('aria-hidden', 'true'); v.disablePictureInPicture = true;
      boite.appendChild(v);
      var c = navigator.connection, calme = (c && c.saveData) || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
      if (!calme && window.IntersectionObserver) {
        voit = voit || new IntersectionObserver(function (l) {
          l.forEach(function (x) {
            var w = x.target; if (!x.isIntersecting) { w.pause(); return; }
            if (!w.getAttribute('src')) { w.src = w.getAttribute('data-de'); }
            var p = w.play(); if (p && p.catch) { p.catch(function () { /* lecture refusée (batterie faible) : l'image reste */ }); }
          });
        }, { threshold: 0.15 });
        voit.observe(v);
      }
    }
    return true;
  }

  function ajuster(boite) {
    var f = boite.querySelector('iframe'); if (!f) { return; }
    if (film(boite, window.innerWidth < TELEPHONE)) { boite.style.height = ''; boite.setAttribute('data-mode', window.innerWidth < TELEPHONE ? 'film' : 'film-ordi'); return; }
    var W = +boite.getAttribute('data-w') || 1440, H = +boite.getAttribute('data-h') || 860, l = boite.clientWidth;
    var tel = window.innerWidth < TELEPHONE, mode = tel ? 'tel' : 'ordi';
    if (tel) {
      f.style.width = l + 'px'; f.style.height = HAUT_TEL + 'px'; f.style.transform = 'none';
      boite.style.height = HAUT_TEL + 'px';
    } else {
      var s = l / W;
      f.style.width = W + 'px'; f.style.height = H + 'px'; f.style.transform = 'scale(' + s.toFixed(5) + ')';
      boite.style.height = Math.round(H * s) + 'px';
    }
    var avant = boite.getAttribute('data-mode');
    boite.setAttribute('data-mode', mode);
    if (!tel && f.hasAttribute('data-src')) { f.src = f.getAttribute('data-src'); f.removeAttribute('data-src'); }   // téléphone tourné
    if (avant && avant !== mode && f.getAttribute('src')) { f.src = f.src; }     // la démonstration repart dans la bonne mise en page
  }

  /* Ordinateur : le texte à côté du cadre prend la plus grande taille qui tient dans la hauteur du cadre (.mq-ecran, .mo-video). */
  var COTE = 1000, PETIT = 18, GRAND = 46;
  function remplir(cadre) {
    var p = cadre.parentNode.querySelector('.mq-dit, .mo-dit'); if (!p) { return; }
    p.style.fontSize = p.style.lineHeight = ''; if (window.innerWidth < COTE) { return; }
    var h = cadre.offsetHeight, bas = PETIT, haut = GRAND;
    if (!h) { return; }
    while (haut - bas > 0.25) {
      var m = (bas + haut) / 2; p.style.fontSize = m + 'px';
      if (p.offsetHeight <= h && p.scrollWidth <= p.clientWidth) { bas = m; } else { haut = m; }   // ni plus haut que le cadre, ni mot qui dépasse
    }
    p.style.fontSize = bas.toFixed(2) + 'px';
    // Dernier réglage par l'interligne : la première et la dernière ligne touchent le haut et le bas du cadre.
    var un = parseFloat(window.getComputedStyle(p).lineHeight), n = un ? Math.round(p.offsetHeight / un) : 0;
    if (n > 1) { p.style.lineHeight = Math.min(h / n, bas * 1.5).toFixed(2) + 'px'; }
  }

  /* Ordinateur : une fois la page affichée, les écrans se chargent d'avance, l'un après l'autre, pour être prêts à l'arrivée. Leur
     démonstration ne démarre qu'à l'écran. Téléphone ou économie de données : chargés seulement en approchant, comme avant. */
  function preparer(boites) {
    var c = navigator.connection; if (window.innerWidth < COTE || (c && c.saveData)) { return; }
    var l = boites.map(function (b) { return b.querySelector('iframe[loading="lazy"]:not([hidden])'); }).filter(Boolean);
    (function suivant() {
      var f = l.shift(); if (!f) { return; }
      var fait = false, apres = function () { if (!fait) { fait = true; setTimeout(suivant, 400); } };
      f.addEventListener('load', apres, { once: true }); setTimeout(apres, 6000); f.loading = 'eager';
    })();
  }

  /* Téléphone (D-116) : un écran de démonstration est une page entière. Chargé pendant le geste, il bloquait le défilement.
     Il attend que la page soit immobile et qu'il soit proche de l'écran. */
  function patienter(boites) {
    if (window.innerWidth >= TELEPHONE || !window.IntersectionObserver) { return; }
    var attente = [], minuteur = 0;
    function essayer() {
      clearTimeout(minuteur);
      minuteur = setTimeout(function () { var f = attente.shift(); if (f) { f.src = f.getAttribute('data-src'); f.removeAttribute('data-src'); if (attente.length) { essayer(); } } }, 260);
    }
    var pres = new IntersectionObserver(function (l) {
      l.forEach(function (x) {
        var f = x.target.querySelector('iframe'), k = attente.indexOf(f);
        if (x.isIntersecting && f.hasAttribute('data-src') && k < 0) { attente.push(f); essayer(); } else if (!x.isIntersecting && k >= 0) { attente.splice(k, 1); }
      });
    }, { rootMargin: '25% 0px' });
    boites.forEach(function (b) { var f = b.querySelector('iframe'); if (!b.hasAttribute('data-film') && f && f.getAttribute('src')) { f.setAttribute('data-src', f.getAttribute('src')); f.removeAttribute('src'); pres.observe(b); } });
    window.addEventListener('scroll', function () { if (attente.length) { essayer(); } }, { passive: true });
  }

  function lancer() {
    var boites = Array.prototype.slice.call(document.querySelectorAll('.dm-ecran'));
    if (!boites.length) { return; }
    patienter(boites);
    var cadres = document.querySelectorAll('.mq-ecran, .mo-video');
    var tout = function () { boites.forEach(ajuster); Array.prototype.forEach.call(cadres, remplir); };
    tout();
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(tout); }     // la vraie police change la longueur des lignes
    if (document.readyState === 'complete') { preparer(boites); } else { window.addEventListener('load', function () { setTimeout(function () { preparer(boites); }, 600); }); }
    var t = null;
    window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(tout, 150); });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', lancer); } else { lancer(); }
})();
