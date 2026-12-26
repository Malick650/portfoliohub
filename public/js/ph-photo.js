/*!
 * Photos trop lourdes acceptées partout (D-081). Une photo choisie ou déposée dans n'importe quel formulaire est allégée
 * sur l'appareil AVANT d'arriver au formulaire : aucune page n'a à refuser une photo de téléphone pour son poids,
 * et l'envoi est rapide même sur une connexion lente. En cas d'échec, la photo d'origine est laissée telle quelle.
 */
(function () {
  'use strict';
  if (window.PH_PHOTO || typeof DataTransfer !== 'function' || !HTMLCanvasElement.prototype.toBlob) { return; }
  var COTE = 2200, POIDS = 1200 * 1024, TYPES = /^image\/(jpe?g|png|webp|heic|heif|bmp|avif)$/i;
  function estLourde(f) { return !!f && TYPES.test(f.type || '') && (f.size > POIDS || /hei[cf]|bmp/i.test(f.type)); }

  function lire(f) {
    return new Promise(function (ok, ko) {
      var u = URL.createObjectURL(f), im = new Image();
      im.onload = function () { URL.revokeObjectURL(u); ok(im); };
      im.onerror = function () { URL.revokeObjectURL(u); ko(new Error('image illisible')); };
      im.src = u;
    });
  }
  function transparente(cx, l, h) {
    var d = cx.getImageData(0, 0, l, h).data, pas = Math.max(4, Math.floor(d.length / 4 / 40000) * 4);
    for (var i = 3; i < d.length; i += pas) { if (d[i] < 250) { return true; } }
    return false;
  }
  function alleger(f) {
    if (!estLourde(f)) { return Promise.resolve(f); }
    return lire(f).then(function (im) {
      var r = Math.min(1, COTE / Math.max(im.naturalWidth, im.naturalHeight));
      var c = document.createElement('canvas'), cx;
      c.width = Math.max(1, Math.round(im.naturalWidth * r)); c.height = Math.max(1, Math.round(im.naturalHeight * r));
      cx = c.getContext('2d');
      cx.drawImage(im, 0, 0, c.width, c.height);
      var png = /png|webp|avif/i.test(f.type) && transparente(cx, c.width, c.height);
      return new Promise(function (ok) { c.toBlob(ok, png ? 'image/png' : 'image/jpeg', 0.86); }).then(function (b) {
        c.width = c.height = 0;
        if (!b || (b.size >= f.size && !/hei[cf]|bmp/i.test(f.type))) { return f; }
        return new File([b], (f.name || 'photo').replace(/\.[^.]+$/, '') + (png ? '.png' : '.jpg'), { type: b.type, lastModified: f.lastModified });
      });
    }).catch(function () { return f; });
  }
  function tous(liste) {
    return Promise.all([].map.call(liste, alleger)).then(function (l) {
      var d = new DataTransfer(); l.forEach(function (f) { d.items.add(f); }); return d;
    });
  }
  function aTraiter(liste) { return !!liste && [].some.call(liste, estLourde); }

  // Écoute sur window, en phase de capture : passe avant tous les formulaires, quel que soit l'ordre de chargement.
  var rejoue = new WeakSet();
  function surChoix(e) {
    var i = e.target;
    if (rejoue.has(e) || !i || i.tagName !== 'INPUT' || i.type !== 'file' || !aTraiter(i.files)) { return; }
    e.stopImmediatePropagation();
    if (e.type === 'input') { return; }   // « change » suit toujours : un seul traitement
    var choisis = i.files;
    i.setAttribute('aria-busy', 'true');
    tous(choisis).then(function (d) {
      i.removeAttribute('aria-busy');
      if (i.files !== choisis && i.files.length && i.files[0] !== choisis[0]) { return; }   // autre photo choisie entre-temps
      try { i.files = d.files; } catch (x) { /* photo d'origine gardée */ }
      ['input', 'change'].forEach(function (n) { var ev = new Event(n, { bubbles: true }); rejoue.add(ev); i.dispatchEvent(ev); });
    });
  }
  window.addEventListener('input', surChoix, true);
  window.addEventListener('change', surChoix, true);
  window.addEventListener('drop', function (e) {
    var t = e.target, l = e.dataTransfer && e.dataTransfer.files;
    if (rejoue.has(e) || !aTraiter(l)) { return; }
    e.preventDefault(); e.stopImmediatePropagation();
    tous(l).then(function (d) {
      var ev = new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: d, clientX: e.clientX, clientY: e.clientY });
      rejoue.add(ev); t.dispatchEvent(ev);
    });
  }, true);
  window.PH_PHOTO = { alleger: alleger };
})();
