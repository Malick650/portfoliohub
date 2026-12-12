/**
 * Éditeur de CV — champs facultatifs repliés en boutons « + Libellé » (comme cv.fr).
 * Un champ [data-cvopt="Libellé"][data-cvopt-zone="z"] VIDE est masqué et remplacé par un bouton dans .cvopt-chips[data-cvopt-zone="z"] ;
 * un clic l'affiche et y place le curseur. Un champ rempli reste toujours visible (aussi quand un import le remplit par script :
 * une vérification légère toutes les 1,5 s le fait réapparaître). Les identifiants des champs ne changent pas : rien d'autre n'est touché.
 */
(function () {
  'use strict';
  var opened = [];            // champs ouverts par l'utilisateur : restent visibles même vides

  function filled(g) {
    var els = g.querySelectorAll('input, select, textarea');
    for (var i = 0; i < els.length; i++) { if (String(els[i].value || '').trim() !== '') { return true; } }
    return false;
  }
  function show(g, focus) {
    g.hidden = false;
    if (opened.indexOf(g) < 0) { opened.push(g); }
    var chip = g._cvoptChip;
    if (chip && chip.parentNode) { chip.parentNode.removeChild(chip); }
    g._cvoptChip = null;
    if (focus) { var el = g.querySelector('input, select, textarea'); if (el) { el.focus(); } }
  }
  function chipFor(g, box) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'cvopt-chip';
    b.textContent = '+ ' + g.getAttribute('data-cvopt');
    b.addEventListener('click', function () { show(g, true); });
    g._cvoptChip = b;
    box.appendChild(b);
  }
  function init() {
    var groups = document.querySelectorAll('[data-cvopt]');
    for (var i = 0; i < groups.length; i++) {
      var g = groups[i], box = document.querySelector('.cvopt-chips[data-cvopt-zone="' + g.getAttribute('data-cvopt-zone') + '"]');
      if (!box || filled(g)) { continue; }
      g.hidden = true;
      chipFor(g, box);
    }
    setInterval(function () {
      for (var j = 0; j < groups.length; j++) { if (groups[j].hidden && filled(groups[j])) { show(groups[j], false); } }
    }, 1500);
  }
  window.cvOptionalFieldsShow = function (id) {            // ex. un autre script veut afficher un champ précis
    var el = document.getElementById(id), g = el && el.closest ? el.closest('[data-cvopt]') : null;
    if (g) { show(g, true); }
  };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
