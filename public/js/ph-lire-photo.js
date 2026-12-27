/* Lecture d'une photo ou d'un scan DANS LE NAVIGATEUR (D-091), quand l'assistant IA n'est pas disponible.
   Le serveur renvoie alors { success:false, pages:["data:image/…"] } : les pages redressées et allégées. Le lecteur libre Tesseract
   (public/js/ocr/, chargé seulement à ce moment) en tire le texte, renvoyé au serveur comme un texte collé. Rien ne sort du site. */
(function () {
  'use strict';
  if (window.PHPhoto) { return; }
  var ici = (document.currentScript && document.currentScript.src || '').split('?')[0].replace(/[^/]*$/, '') || '/js/';
  var moteur = null;

  function script() {
    if (window.Tesseract) { return Promise.resolve(); }
    return new Promise(function (ok, non) {
      var s = document.createElement('script');
      s.src = ici + 'ocr/tesseract.min.js?v=7'; s.onload = ok;
      s.onerror = function () { s.remove(); non(new Error('Lecteur de photo indisponible. Vérifiez votre connexion puis réessayez.')); };
      document.head.appendChild(s);
    });
  }
  function preparer(suivi) {
    if (moteur) { moteur.suivi = suivi; return moteur.pret; }
    // instructions rapides du processeur : tous les navigateurs récents ; les anciens téléphones prennent l'autre version
    var rapide = window.WebAssembly.validate(new Uint8Array([0, 97, 115, 109, 1, 0, 0, 0, 1, 5, 1, 96, 0, 1, 123, 3, 2, 1, 0, 10, 10, 1, 8, 0, 65, 0, 253, 15, 253, 98, 11]));
    var langues = /^fr/i.test(navigator.language || 'fr') ? ['fra'] : ['fra', 'eng'];   // une langue de moins : deux fois plus rapide
    var m = moteur = { suivi: suivi, pret: null };
    m.pret = script().then(function () {
      return window.Tesseract.createWorker(langues, 1, {
        workerPath: ici + 'ocr/worker.min.js?v=7', corePath: ici + 'ocr/tesseract-core-' + (rapide ? 'simd-' : '') + 'lstm.wasm.js', langPath: ici + 'ocr', workerBlobURL: false, gzip: true,
        logger: function (e) { if (e.status === 'recognizing text' && m.suivi) { m.suivi(e.progress || 0); } }
      });
    }).then(function (w) {
      return w.setParameters({ tessedit_pageseg_mode: '3', preserve_interword_spaces: '0' }).then(function () { return w; });   // 3 = colonnes reconnues
    });
    m.pret.catch(function () { if (moteur === m) { moteur = null; } });
    return m.pret;
  }

  /** Colonne latérale lue avant le nom : la colonne qui porte le plus grand titre passe devant. */
  function ordre(d) {
    var b = (d.blocks || []).filter(function (x) { return x.text && x.text.trim(); }), g = 0, max = 0, haut = [];
    b.forEach(function (x, i) {
      (x.paragraphs || []).forEach(function (p) { (p.lines || []).forEach(function (l) {
        var h = (l.rowAttributes && l.rowAttributes.rowHeight) || (l.bbox.y1 - l.bbox.y0);
        if (!/\p{L}{3}/u.test(l.text)) { return; }
        haut.push(h); if (h > max) { max = h; g = i; }
      }); });
    });
    haut.sort(function (x, y) { return x - y; });
    var acote = b.slice(0, g).every(function (x) { return x.bbox.x1 <= b[g].bbox.x0 || x.bbox.x0 >= b[g].bbox.x1; });
    if (g > 0 && acote && max > 1.3 * haut[haut.length >> 1]) { b = b.slice(g).concat(b.slice(0, g)); }
    return b.length ? b.map(function (x) { return x.text.trim(); }).join('\n') : String(d.text || '');
  }

  /** Texte des pages, dans l'ordre. suivi(0 → 1) facultatif. */
  function lire(pages, suivi) {
    var textes = [], n = pages.length;
    return preparer(null).then(function (w) {
      return pages.reduce(function (p, page, i) {
        return p.then(function () {
          moteur.suivi = suivi ? function (x) { suivi((i + x) / n); } : null;
          return w.recognize(page, {}, { text: true, blocks: true }).then(function (r) {
            if (r.data.confidence >= 45) { textes.push(ordre(r.data).trim()); }
          });
        });
      }, Promise.resolve());
    }).then(function () {
      var t = textes.join('\n').trim();
      if (t.length < 40) { throw new Error('Photo illisible. Reprenez-la bien à plat, nette et bien éclairée, ou envoyez le fichier Word ou PDF.'); }
      return t;
    });
  }

  /**
   * Seconde chance d'un import refusé. rep = réponse du serveur ; envoi = { url, type } : « cv », « portfolio » (/api/ai/extract) ou « offre ».
   * Rend une réponse de même forme ; sans pages à lire, rend rep telle quelle.
   */
  function secours(rep, envoi, suivi) {
    if (!rep || rep.success || !Array.isArray(rep.pages) || !rep.pages.length || !window.WebAssembly) { return Promise.resolve(rep); }
    return lire(rep.pages, suivi).then(function (t) {
      if (!envoi) { return { success: true, text: t.slice(0, 8000), texte: t.slice(0, 8000), name: rep.name || 'CV photographié' }; }
      var fd = new FormData(), meta = document.querySelector('meta[name="csrf-token"]'), h = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (meta) { h['X-CSRF-TOKEN'] = meta.getAttribute('content'); }
      if (envoi.type === 'offre') { fd.append('texte', t.slice(0, 8000)); }
      else { fd.append('form_type', envoi.type); fd.append('text_input', t.slice(0, 30000)); }
      return fetch(envoi.url, { method: 'POST', credentials: 'same-origin', headers: h, body: fd }).then(function (r) { return r.json(); });
    }).catch(function (e) { return { success: false, error: (e && e.message) || rep.error || rep.message, message: (e && e.message) || rep.message }; });
  }

  /**
   * Photos allégées AVANT l'envoi : 8 Mo pris au téléphone deviennent 300 à 600 Ko, redressés, en JPEG (y compris le format HEIC des iPhone,
   * là où le navigateur sait l'ouvrir). Un fichier qui n'est pas une photo, ou qui ne s'ouvre pas, part tel quel.
   */
  function alleger(fichiers) {
    return Promise.all([].slice.call(fichiers).map(function (f) {
      var photo = /^image\//.test(f.type) || /\.(heic|heif)$/i.test(f.name);
      if (!photo || (f.size < 700 * 1024 && /^image\/(jpeg|png|webp)$/.test(f.type))) { return f; }
      return new Promise(function (fini) {
        var u = URL.createObjectURL(f), im = new Image(), garde = setTimeout(function () { fin(f); }, 15000);
        function fin(x) { clearTimeout(garde); URL.revokeObjectURL(u); fini(x); }
        im.onerror = function () { fin(f); };
        im.onload = function () {
          try {
            var k = Math.min(1, 2000 / Math.max(im.naturalWidth, im.naturalHeight)), c = document.createElement('canvas'), x;
            c.width = Math.max(1, Math.round(im.naturalWidth * k)); c.height = Math.max(1, Math.round(im.naturalHeight * k));
            x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(im, 0, 0, c.width, c.height);
            c.toBlob(function (b) { fin(b && b.size < f.size ? new File([b], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : f); }, 'image/jpeg', 0.85);
          } catch (e) { fin(f); }
        };
        im.src = u;
      });
    }));
  }

  window.PHPhoto = { lire: lire, secours: secours, alleger: alleger };
})();
