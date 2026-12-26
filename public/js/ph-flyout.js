/* Sous-menus du menu du compte (Thème, Langue, Aide) : panneau à droite sur ordinateur,
 * dépliés sur place quand l'écran est trop étroit. Utilisé par l'espace utilisateur et l'administration. */
window.phFly = function (menu, attr) {
  var btns = Array.prototype.slice.call(menu.querySelectorAll('[' + attr + ']'));
  var souris = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;
  function sub(b) { return document.getElementById(b.getAttribute(attr)); }
  function fermer(sauf) {
    btns.forEach(function (b) { if (b !== sauf) { sub(b).hidden = true; b.setAttribute('aria-expanded', 'false'); } });
  }
  function cocher() {
    var p = window.phTheme ? window.phTheme.get() : 'system';
    menu.querySelectorAll('[data-fly-theme]').forEach(function (o) {
      o.setAttribute('aria-checked', o.getAttribute('data-fly-theme') === p ? 'true' : 'false');
    });
  }
  function ouvrir(b) {
    var s = sub(b);
    fermer(b); cocher();
    s.hidden = false; b.setAttribute('aria-expanded', 'true');
    s.classList.remove('ph-fly'); s.style.left = s.style.top = '';
    var m = menu.getBoundingClientRect(), largeur = 220;
    if (m.right + largeur + 12 > window.innerWidth) { return; }
    s.classList.add('ph-fly');
    var r = b.getBoundingClientRect(), x = m.right + 4;
    var y = Math.max(8, Math.min(r.top - 6, window.innerHeight - s.offsetHeight - 8));
    s.style.left = x + 'px'; s.style.top = y + 'px';
    var v = s.getBoundingClientRect(); /* un parent transformé décale position:fixed */
    s.style.left = (2 * x - v.left) + 'px'; s.style.top = (2 * y - v.top) + 'px';
  }
  btns.forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.stopPropagation();
      if (sub(b).hidden || souris) { ouvrir(b); } else { fermer(); }
    });
    if (souris) { b.addEventListener('mouseenter', function () { ouvrir(b); }); }
  });
  if (souris) {
    Array.prototype.forEach.call(menu.children, function (el) {
      if (el.tagName !== 'DIV' && !el.hasAttribute(attr)) { el.addEventListener('mouseenter', function () { fermer(); }); }
    });
  }
  menu.querySelectorAll('[data-fly-theme]').forEach(function (o) {
    o.addEventListener('click', function (e) {
      e.stopPropagation();
      if (window.phTheme) { window.phTheme.set(o.getAttribute('data-fly-theme')); cocher(); }
    });
  });
  /* Une option choisie (thème, langue, lien, action) referme la fenêtre du compte. Écoute en phase de capture : les options de
     thème arrêtent la propagation. La fermeture est différée pour laisser l'option s'exécuter d'abord. */
  menu.addEventListener('click', function (e) {
    var choix = e.target.closest('a[href], button, [aria-current="true"]');
    if (!choix || !menu.contains(choix) || choix.hasAttribute(attr)) { return; }
    setTimeout(function () { fermer(); menu.dispatchEvent(new CustomEvent('ph:choix')); }, 0);
  }, true);
  document.addEventListener('click', function (e) { if (!menu.contains(e.target)) { fermer(); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermer(); } });
  window.addEventListener('resize', function () { fermer(); });
};
