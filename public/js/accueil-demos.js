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

  function lancer() {
    var boites = Array.prototype.slice.call(document.querySelectorAll('.dm-ecran'));
    if (!boites.length) { return; }
    var tout = function () { boites.forEach(ajuster); };
    tout();
    var t = null;
    window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(tout, 150); });
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', lancer); } else { lancer(); }
})();
