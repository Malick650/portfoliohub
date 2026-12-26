/**
 * « Tenir sur 1 page » : réduit le CV jusqu'à ce qu'il tienne sur une feuille A4 (actif si --cv-one-page vaut 1).
 * La largeur est compensée : la page reste remplie de bord à bord.
 */
window.cvFitOnePage = function (root, width) {
  if (!root) { return false; }
  ['zoom', 'width', 'min-height'].forEach(function (p) { if (root.dataset.cvFit) { root.style.removeProperty(p); } });
  delete root.dataset.cvFit;
  if (getComputedStyle(document.documentElement).getPropertyValue('--cv-one-page').trim() !== '1') { return false; }
  var W = width || document.documentElement.clientWidth, H = W * 297 / 210 - 2;
  var css = document.createElement('style');
  css.textContent = '.cv-fit-m,.cv-fit-m *{min-height:0!important}';
  document.head.appendChild(css);
  root.classList.add('cv-fit-m');
  function fits(k) { root.style.width = (W / k) + 'px'; return root.offsetHeight * k <= H; }
  var k = 1;
  if (!fits(1)) {
    var lo = 0.2, hi = 1;
    for (var i = 0; i < 12; i++) { var m = (lo + hi) / 2; if (fits(m)) { lo = m; } else { hi = m; } }
    k = lo;
  }
  root.classList.remove('cv-fit-m');
  css.remove();
  root.dataset.cvFit = '1';
  root.style.width = (W / k) + 'px';
  root.style.zoom = k;
  root.style.setProperty('min-height', Math.floor(H / k) + 'px', 'important');
  return true;
};
