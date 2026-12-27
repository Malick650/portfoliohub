/* ═══════════════════════════════════════════════════════════════════════════
   Page d'accueil : écrans des démonstrations (D-057, D-058)
   Chaque section montre le VRAI écran de l'outil (/accueil/demo/{écran}) dans une iframe, joué par public/js/accueil-ecran.js.
   Ici, seulement la taille :
     - sur ordinateur, l'écran est rendu à sa taille d'origine (data-w × data-h, ex. 1440 × 860) puis réduit à la largeur de la section :
       la mise en page est celle que voit l'utilisateur de l'outil ;
     - sur téléphone, l'iframe prend la largeur réelle de l'écran : l'outil s'affiche dans sa vraie mise en page de téléphone.
   Passer d'un mode à l'autre recharge l'écran (sa démonstration s'adapte au mode au démarrage).
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
  'use strict';

  var TELEPHONE = 760;      // en dessous : vraie mise en page de téléphone
  var HAUT_TEL = 680;

  function ajuster(boite) {
    var f = boite.querySelector('iframe'); if (!f) { return; }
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
    if (avant && avant !== mode) { f.src = f.src; }     // la démonstration repart dans la bonne mise en page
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
    var l = boites.map(function (b) { return b.querySelector('iframe[loading="lazy"]'); }).filter(Boolean);
    (function suivant() {
      var f = l.shift(); if (!f) { return; }
      var fait = false, apres = function () { if (!fait) { fait = true; setTimeout(suivant, 400); } };
      f.addEventListener('load', apres, { once: true }); setTimeout(apres, 6000); f.loading = 'eager';
    })();
  }

  function lancer() {
    var boites = Array.prototype.slice.call(document.querySelectorAll('.dm-ecran'));
    if (!boites.length) { return; }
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
