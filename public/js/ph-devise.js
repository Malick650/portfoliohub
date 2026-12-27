/* Devise des montants de l'administration (D-103) : tout se redessine sans recharger la page. Les calculs restent en francs CFA. */
(function () {
  'use strict';
  function champs() { return document.querySelectorAll('select[data-devise]'); }
  function poser() {
    champs().forEach(function (s) { s.value = window.PH_DEVISE.code; s.disabled = false; });
    document.querySelectorAll('[data-devise-note]').forEach(function (n) { n.textContent = window.PH_DEVISE.note; });
  }
  window.phArgent = function (n) {
    var d = window.PH_DEVISE;
    return (Number(n || 0) / d.par).toLocaleString('fr-FR', { minimumFractionDigits: d.dec, maximumFractionDigits: d.dec }) + ' ' + d.nom;
  };
  document.addEventListener('change', function (e) {
    var s = e.target.closest && e.target.closest('select[data-devise]'); if (!s) { return; }
    champs().forEach(function (x) { x.disabled = true; });
    fetch(window.PH_DEVISE.adresse, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ devise: s.value }) })
      .then(function (r) { return r.json(); }).catch(function () { return { success: false, message: 'Le site ne répond pas. La devise n’a pas changé.' }; })
      .then(function (d) {
        if (d.success) { window.PH_DEVISE = d.devise; }
        poser();
        if (!d.success) { if (window.showToast) { window.showToast(d.message || 'La devise n’a pas changé.', 'error'); } return; }
        document.dispatchEvent(new CustomEvent('ph:devise'));
      });
  });
})();
