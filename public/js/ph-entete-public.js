/* En-tête unique des pages publiques (D-104) : menu du téléphone et hauteur du bandeau d'annonce. */
(function () {
  'use strict';
  var ham = document.getElementById('peHam'), menu = document.getElementById('peMenu'), entete = document.getElementById('peEntete'), bandeau = document.getElementById('topAnnounce');
  if (bandeau) {
    var mesurer = function () { document.documentElement.style.setProperty('--announce-h', bandeau.offsetHeight + 'px'); };
    mesurer(); window.addEventListener('resize', mesurer, { passive: true }); if (document.fonts && document.fonts.ready) { document.fonts.ready.then(mesurer); }
  }
  if (!ham || !menu) { return; }
  function ouvrir(oui) { menu.hidden = !oui; ham.setAttribute('aria-expanded', oui ? 'true' : 'false'); }
  ham.addEventListener('click', function () { ouvrir(menu.hidden); });
  document.addEventListener('click', function (e) { if (!entete.contains(e.target) || (e.target.closest && e.target.closest('.pe-menu a'))) { ouvrir(false); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !menu.hidden) { ouvrir(false); ham.focus(); } });
})();
