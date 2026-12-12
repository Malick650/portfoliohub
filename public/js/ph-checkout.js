/**
 * PORTFOLIOHUB — tunnel de paiement : indicateur d'étapes + pastilles de confiance
 * ─────────────────────────────────────────────────
 * Ne touche PAS à la logique de paiement de la page. Il observe seulement l'état visible :
 *   • étape 1 « Récapitulatif »  : par défaut ;
 *   • étape 2 « Paiement »       : la fenêtre #payModal est ouverte ;
 *   • étape 3 « Confirmation »   : la fenêtre #resultModal affiche un succès, ou la page indique « déjà payé ».
 * Tout texte est inséré avec textContent (aucun HTML construit à partir de données).
 */
(function () {
  'use strict';
  var inner = document.querySelector('.page-inner');
  if (!inner || inner.querySelector('.ph-steps')) { return; }

  var LABELS = ['Récapitulatif', 'Paiement', 'Confirmation'];
  var ol = document.createElement('ol');
  ol.className = 'ph-steps';
  ol.setAttribute('aria-label', 'Étapes du paiement');
  var items = LABELS.map(function (t) {
    var li = document.createElement('li'), s = document.createElement('span');
    s.textContent = t; li.appendChild(s); ol.appendChild(li); return li;
  });
  inner.insertBefore(ol, inner.firstChild);

  var payModal = document.getElementById('payModal');
  var resultModal = document.getElementById('resultModal');

  function current() {
    if (document.querySelector('.already-paid-banner')) { return 3; }
    if (resultModal && resultModal.classList.contains('open') && resultModal.querySelector('.result-icon-wrap.success')) { return 3; }
    if (payModal && payModal.classList.contains('open')) { return 2; }
    return 1;
  }
  function render() {
    var c = current();
    items.forEach(function (li, i) {
      li.classList.toggle('is-done', i + 1 < c || (c === 3 && i + 1 === 3));
      li.classList.toggle('is-current', i + 1 === c && c !== 3);
      if (i + 1 === c) { li.setAttribute('aria-current', 'step'); } else { li.removeAttribute('aria-current'); }
    });
  }
  render();
  [payModal, resultModal].forEach(function (el) {
    if (el) { new MutationObserver(render).observe(el, { attributes: true, attributeFilter: ['class'], childList: true, subtree: true }); }
  });

  // Pastilles de confiance sous le bouton de paiement (texte fixe).
  var note = document.querySelector('.secure-note');
  if (note && !document.querySelector('.ph-trust')) {
    var trust = document.createElement('div');
    trust.className = 'ph-trust';
    ['Connexion chiffrée', 'Cartes & Mobile Money', 'Activation dès confirmation'].forEach(function (t) {
      var s = document.createElement('span'); s.textContent = '✓ ' + t; trust.appendChild(s);
    });
    note.parentNode.insertBefore(trust, note.nextSibling);
  }
})();
