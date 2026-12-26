/* Met l'icône et le titre de chaque pop-up sur une même ligne, y compris celles créées après le chargement. */
(function () {
  'use strict';
  var POP = '[class*="modal"],[class*="popup"],[class*="dlg"],[class*="confirm"],[class*="paygate"],[class*="overlay"],[role="dialog"],[role="alertdialog"],dialog';
  function cls(n) { return n.getAttribute('class') || ''; }
  function isIcon(n) {
    if (/option|btn|close|spinner/i.test(cls(n)) || /^(BUTTON|A)$/.test(n.tagName)) { return false; }
    return n.tagName.toLowerCase() === 'svg' || /(^|[-_\s])(icon|ico|ic)([-_\s]|$)/i.test(cls(n)) || /Icon$/.test(n.id);
  }
  function isTitle(n) { return !!n && (/title|ttl/i.test(cls(n)) || /^H[1-4]$/.test(n.tagName)); }
  function run() {
    /* Déconnexion : même texte partout */
    document.querySelectorAll('#logoutModal .modal-sub:not([data-ph])').forEach(function (s) {
      s.setAttribute('data-ph', '1');
      s.textContent = 'Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.';
    });
    document.querySelectorAll('[class*="icon"],[class*="-ic"],[class*="-ico"],[id$="Icon"],[class*="title"],h1,h2,h3,h4').forEach(function (n) {
      var title = isTitle(n) ? n : n.nextElementSibling;
      var icon = title && title.previousElementSibling;
      if (!icon || !isTitle(title) || !isIcon(icon) || isTitle(icon)) { return; }
      var box = icon.parentElement;
      if (!box || box.classList.contains('ph-pop-row') || !box.closest(POP)) { return; }
      var row = document.createElement('div');
      row.className = 'ph-pop-row';
      box.insertBefore(row, icon);
      icon.classList.add('ph-pop-ic');
      title.classList.add('ph-pop-tt');
      row.appendChild(icon);
      row.appendChild(title);
    });
  }
  run();
  new MutationObserver(run).observe(document.body, { childList: true, subtree: true });
})();
