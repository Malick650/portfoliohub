/**
 * CV — déplacement des sections vers la colonne choisie (option « Section dans la barre latérale »).
 * Le serveur laisse, dans la colonne de destination, un repère [data-cvmv-slot="clé"] ; la section native, enveloppée
 * dans [data-cvmv="clé"], est déplacée à cet endroit. Sans JavaScript, la section reste à sa place d'origine (rien ne
 * disparaît). Aucune donnée n'est lue ni évaluée : on compare seulement des chaînes d'attributs.
 */
(function () {
  'use strict';
  function run() {
    var movers = document.querySelectorAll('[data-cvmv]');
    var slots = document.querySelectorAll('[data-cvmv-slot]');
    for (var i = 0; i < movers.length; i++) {
      for (var j = 0; j < slots.length; j++) {
        if (movers[i].getAttribute('data-cvmv') === slots[j].getAttribute('data-cvmv-slot') && slots[j].parentNode) {
          slots[j].parentNode.replaceChild(movers[i], slots[j]);
          break;
        }
      }
    }
  }
  window.cvSectionMoveRun = run;      // rappelé par l'aperçu en direct après une mise à jour en place (preview-bridge.js)
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
