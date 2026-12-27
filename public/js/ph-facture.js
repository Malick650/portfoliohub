/* Reçu de paiement : le PDF est produit par le serveur (D-096). PHFacture(volet) le télécharge sans quitter la page. */
(function () {
  'use strict';
  window.PHFacture = function (v) {
    var lien = v && v.facture && v.facture.lien;
    if (!lien) { return; }
    var a = document.createElement('a');
    a.href = lien; a.download = ''; a.style.display = 'none';
    document.body.appendChild(a); a.click(); a.remove();
  };
})();
