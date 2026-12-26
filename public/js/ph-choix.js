/**
 * Fenêtres de réglage des éditeurs (modèles, police, espacement, mise en page, couleurs, style, animations) :
 * dès qu'un choix est fait, la fenêtre se ferme et l'aperçu reste visible. Règle unique pour le CV, la lettre et le portfolio.
 *  - bouton de choix : fermeture tout de suite ; onglet (role="tab") : il change seulement de liste, la fenêtre reste ouverte ;
 *  - curseur ou couleur libre : fermeture quand on relâche ; au clavier, elle reste ouverte jusqu'à Entrée ou Échap.
 */
(function () {
  'use strict';
  window.phFermerAuChoix = function (fenetre, fermer) {
    if (!fenetre || fenetre._phChoix) { return; }
    fenetre._phChoix = true;
    var clavier = false;
    fenetre.addEventListener('pointerdown', function () { clavier = false; }, true);
    fenetre.addEventListener('keydown', function (e) {
      clavier = e.key !== 'Enter';
      if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.value) { setTimeout(fermer, 0); }
    }, true);
    fenetre.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('button,[role="option"],[role="radio"]') : null;
      if (b && !b.disabled && b.getAttribute('role') !== 'tab') { setTimeout(fermer, 0); }
    });
    fenetre.addEventListener('change', function (e) {
      var t = e.target.type;
      if ((t === 'range' && !clavier) || t === 'color') { setTimeout(fermer, 0); }
    });
  };
})();
