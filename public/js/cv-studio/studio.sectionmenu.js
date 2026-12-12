/**
 * CV STUDIO — module « sectionmenu » : ⋮ et déplacement ⠿ d'une section, depuis l'aperçu
 * ─────────────────────────────────────────────────────────────────────────────
 * Le pont de l'iframe (preview-bridge.js) affiche ⠿ et ⋮ sur la section survolée et prévient la page :
 *   section:menu  { section, anchor }   clic sur ⋮  → on ouvre le menu « Style de section / Options de mise en page »
 *                                        (studio.secopts.js, mode « preview » : sans les actions de renommage / effacement,
 *                                        qui sont dans le ⋮ du formulaire — comme sur le site de référence)
 *   section:move  { section, dir }      ⠿ glissé au-delà d'une section voisine → on monte (-1) / descend (+1) la section
 *
 * SÉCURITÉ : la clé de section vient d'une iframe isolée ; elle n'est utilisée qu'après vérification dans la liste
 * blanche de studio.secopts.js (catalog) ; les coordonnées ne servent qu'à placer le menu.
 */
PHCvStudio.define('sectionmenu', function (Studio) {
  'use strict';

  function open(key, anchor) {
    if (!Studio.secopts || !Studio.secopts.known(key)) { return; }                    // clé inconnue : ignorée
    var box = Studio.preview && Studio.preview.frameBox ? Studio.preview.frameBox() : { left: 0, top: 0, scale: 1 };
    // Coordonnées de l'iframe (mise à l'échelle) → coordonnées de la fenêtre.
    var rect = {
      left: box.left + anchor.left * box.scale, right: box.left + anchor.right * box.scale,
      top: box.top + anchor.top * box.scale, bottom: box.top + anchor.bottom * box.scale,
    };
    Studio.secopts.openMenu(key, rect, 'preview');
  }

  Studio.bus.on('section:menu', function (d) { if (d && d.anchor) { open(d.section, d.anchor); } });
  Studio.bus.on('section:move', function (d) {
    if (!d || !Studio.secopts || !Studio.secopts.known(d.section)) { return; }
    var dir = d.dir === 1 ? 1 : -1;
    if (Studio.secopts.isExtra(d.section)) { Studio.secopts.moveAdded(d.section, dir); }      // sections ajoutées : entre elles
    else if (window.cvsApi) { window.cvsApi.move(d.section, dir); }
  });

  return { open: open, close: function () { if (Studio.secopts) { Studio.secopts.closeMenu(); } } };
});
