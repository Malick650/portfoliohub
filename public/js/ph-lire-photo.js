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
    var b = (d.blocks || []).filter(function (x) { return x.text && x.text.trim(); }), g = 0, max = 0, haut = [], deux = separer(b);
    if (deux) { return deux; }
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

  /**
   * Deux colonnes lues comme une seule (D-131) : un grand vide au même endroit sur plusieurs lignes sépare la gauche de la droite.
   * Des dates alignées à droite ne font pas une colonne : il faut de vraies phrases des deux côtés.
   */
  function separer(blocs) {
    var l = []; blocs.forEach(function (x) { (x.paragraphs || []).forEach(function (p) { (p.lines || []).forEach(function (n) { l.push(n); }); }); });
    l.sort(function (a, b) { return a.bbox.y0 - b.bbox.y0; });
    if (l.length < 8 || !l.every(function (n) { return n.words && n.bbox; })) { return null; }
    var hs = l.map(function (n) { return n.bbox.y1 - n.bbox.y0; }).sort(function (a, b) { return a - b; }), h = hs[hs.length >> 1] || 1, debuts = [], ys = [];
    l.forEach(function (n) { for (var i = 1; i < n.words.length; i++) { if (n.words[i].bbox.x0 - n.words[i - 1].bbox.x1 > 1.1 * h) { debuts.push(n.words[i].bbox.x0); ys.push([n.words[i].bbox.x0, n.bbox.y0]); break; } } });
    if (debuts.length < 4) { return null; }
    var mieux = 0, X = 0;
    debuts.forEach(function (d) { var k = debuts.filter(function (e) { return e >= d - 2 && e <= d + 1.5 * h; }).length; if (k > mieux) { mieux = k; X = d - 0.4 * h; } });
    if (mieux < 4) { return null; }
    ys = ys.filter(function (e) { return e[0] >= X && e[0] <= X + 2 * h; }).map(function (e) { return e[1]; });   // hauteur où les deux colonnes se côtoient
    var hautZ = Math.min.apply(null, ys) - 4 * h, basZ = Math.max.apply(null, ys) + 4 * h;
    var g = [], dr = [], sortie = [], phrases = 0, lignesD = 0;
    function vider() { sortie = sortie.concat(g, dr); g = []; dr = []; }
    l.forEach(function (n) {
      var a = [], b = [], coupe = false;
      n.words.forEach(function (m) { if (m.bbox.x0 >= X) { b.push(m.text); } else { a.push(m.text); if (m.bbox.x1 > X + 2 * h) { coupe = true; } } });
      if (a.length && b.length && (n.bbox.y0 < hautZ || n.bbox.y0 > basZ)) { coupe = true; }
      if (coupe) { vider(); sortie.push(n.text.trim()); return; }   // ligne sur toute la largeur
      if (a.length) { g.push(a.join(' ')); }
      if (b.length) { dr.push(b.join(' ')); lignesD++; if ((b.join(' ').match(/\p{L}{3,}/gu) || []).length >= 2 && !/^\D{0,12}(19|20)\d{2}/.test(b.join(' '))) { phrases++; } }
    });
    vider();
    return lignesD >= 4 && phrases >= 0.6 * lignesD ? sortie.join('\n') : null;
  }

  /** Moyenne autour de chaque point (rayon r), en temps constant : sert à l'éclairage de la page et à la netteté. */
  function moyenne(g, l, h, r) {
    var t = new Float32Array(g.length), o = new Float32Array(g.length), x, y, s, n;
    for (y = 0; y < h; y++) {
      for (x = 0, s = 0, n = 0; x < r && x < l; x++) { s += g[y * l + x]; n++; }
      for (x = 0; x < l; x++) { if (x + r < l) { s += g[y * l + x + r]; n++; } if (x - r - 1 >= 0) { s -= g[y * l + x - r - 1]; n--; } t[y * l + x] = s / n; }
    }
    for (x = 0; x < l; x++) {
      for (y = 0, s = 0, n = 0; y < r && y < h; y++) { s += t[y * l + x]; n++; }
      for (y = 0; y < h; y++) { if (y + r < h) { s += t[(y + r) * l + x]; n++; } if (y - r - 1 >= 0) { s -= t[(y - r - 1) * l + x]; n--; } o[y * l + x] = s / n; }
    }
    return o;
  }

  /** Inclinaison du texte en degrés (de -12 à 12) : l'angle où l'encre se range le mieux en lignes. 0 si rien de net. */
  function pente(g, l, h) {
    var pas = Math.max(1, Math.round(Math.max(l, h) / 700)), pts = [], f = moyenne(g, l, h, Math.max(4, Math.round(h / 60))), x, y;
    for (y = 2 * pas; y < h - 2 * pas; y += pas) { for (x = Math.round(l * .06); x < l * .94; x += pas) { if (g[y * l + x] < f[y * l + x] - 28) { pts.push(x / pas, y / pas); } } }
    if (pts.length < 600) { return 0; }
    function note(a) {
      var t = Math.tan(a * Math.PI / 180), c = new Uint32Array(Math.ceil((h + l) / pas) + 400), i, s = 0;
      for (i = 0; i < pts.length; i += 2) { c[Math.round(pts[i + 1] - pts[i] * t) + 200 + 0]++; }
      for (i = 1; i < c.length; i++) { s += (c[i] - c[i - 1]) * (c[i] - c[i - 1]); }
      return s;
    }
    var droit = note(0), mieux = 0, max = droit, a;
    for (a = -12; a <= 12; a += 1) { var v = note(a); if (v > max) { max = v; mieux = a; } }
    for (var k = -.75, base = mieux; k <= .75; k += .25) { var w = note(base + k); if (w > max) { max = w; mieux = base + k; } }
    return max > 1.15 * droit ? mieux : 0;
  }

  /**
   * Photo difficile (D-131, D-136) : agrandie, redressée, ombres et éclairage retirés, contraste étiré, remise au net, puis relue.
   * o = { flou: force de la netteté, tour: 180 pour une page à l'envers }
   */
  function renforcer(page, o) {
    o = o || {};
    return new Promise(function (ok) {
      var im = new Image(); setTimeout(function () { ok(null); }, 9000); im.onerror = function () { ok(null); };
      im.onload = function () {
        try {
          var k = Math.min(2.5, Math.max(1, 2200 / Math.max(im.naturalWidth, im.naturalHeight))), c = document.createElement('canvas'), x, l, h, g;
          function gris(angle) {
            l = c.width = Math.round(im.naturalWidth * k); h = c.height = Math.round(im.naturalHeight * k);
            x = c.getContext('2d', { willReadFrequently: true }); x.imageSmoothingQuality = 'high'; x.fillStyle = '#999'; x.fillRect(0, 0, l, h);
            x.translate(l / 2, h / 2); x.rotate(angle * Math.PI / 180); x.drawImage(im, -l / 2, -h / 2, l, h); x.setTransform(1, 0, 0, 1, 0, 0);
            var p = x.getImageData(0, 0, l, h).data; g = new Float32Array(l * h);
            for (var i = 0; i < g.length; i++) { g[i] = (p[4 * i] * 77 + p[4 * i + 1] * 150 + p[4 * i + 2] * 29) / 256; }
          }
          gris(0);
          var a = o.pente !== undefined ? o.pente : pente(g, l, h), i, v, n = l * h, t, H = new Uint32Array(256), bas = 0, haut = 255;
          o.pente = a; if (a || o.tour) { gris((o.tour || 0) - a); }
          // lumière du papier autour de chaque point : moyenne des points plus clairs que leur voisinage
          var m = moyenne(g, l, h, Math.round(h / 45)), q = new Float32Array(n);
          for (i = 0; i < n; i++) { q[i] = g[i] > m[i] ? g[i] : m[i]; }
          m = moyenne(q, l, h, Math.round(h / 45));
          for (i = 0; i < n; i++) { g[i] = Math.min(255, 235 * g[i] / Math.max(12, m[i])); }
          if (o.flou) { m = moyenne(moyenne(g, l, h, o.rayon || 3), l, h, o.rayon || 3); for (i = 0; i < n; i++) { g[i] = Math.max(0, Math.min(255, g[i] + o.flou * (g[i] - m[i]))); } }
          for (i = 0; i < n; i++) { H[g[i] | 0]++; }
          for (i = 0, v = 0; i < 256; i++) { v += H[i]; if (v > 0.015 * n) { bas = i; break; } }
          for (i = 255, v = 0; i >= 0; i--) { v += H[i]; if (v > 0.3 * n) { haut = i; break; } }
          t = x.createImageData(l, h);
          for (i = 0; i < n; i++) { v = 255 * (g[i] - bas) / Math.max(30, haut - bas); t.data[4 * i] = t.data[4 * i + 1] = t.data[4 * i + 2] = v; t.data[4 * i + 3] = 255; }
          x.putImageData(t, 0, 0); ok(c.toDataURL('image/jpeg', 0.92));
        } catch (e) { ok(null); }
      };
      im.src = page;
    });
  }

  /** Mots d'au moins trois lettres réellement lus */
  function mots(d) { return (String(d.text || '').match(/\p{L}{3,}/gu) || []).length; }

  /** Essais successifs, du plus simple au plus fort ; s'arrête dès que la page est bien lue. Rend la meilleure lecture. */
  function insister(page, a, passe, bon, max) {
    var o = {}, essais = [{}, { flou: 2.5, rayon: 3 }, { flou: 5, rayon: 5 }, { tour: 180 }].slice(0, max || 4);
    return essais.reduce(function (p, e, i) {
      return p.then(function (m) {
        if (m.confidence >= bon && (i > 0 || mots(m) >= 90)) { return m; }   // peu de mots : page peut-être lue en partie, un essai de plus
        return renforcer(page, Object.assign({}, e, o.pente !== undefined ? { pente: o.pente } : {})).then(function (u) {
          if (!u) { return m; }
          return passe(u).then(function (b) { return b.confidence >= 40 && b.confidence * mots(b) > 1.05 * m.confidence * mots(m) ? b : m; });
        });
      });
    }, Promise.resolve(a));
  }

  /** Texte des pages, dans l'ordre. suivi(0 → 1) facultatif. */
  function lire(pages, suivi, exige) {
    var textes = [], n = pages.length;
    return preparer(null).then(function (w) {
      return pages.reduce(function (p, page, i) {
        return p.then(function () {
          moteur.suivi = suivi ? function (x) { suivi((i + x) / n); } : null;
          var passe = function (u) { return w.recognize(u, {}, { text: true, blocks: true }).then(function (r) { return r.data; }); };
          return passe(page).then(function (a) {
            return a.confidence >= (exige || 70) && mots(a) >= 90 ? a : insister(page, a, passe, exige || 70, exige ? 2 : 4);
          }).then(function (r) {
            if (exige && r.confidence < exige) { throw new Error('Pas assez net'); }
            return r;
          }).then(function (r) { if (r.confidence >= 40) { textes.push(ordre(r).trim()); } });
        });
      }, Promise.resolve());
    }).then(function () {
      var t = textes.join('\n').trim();
      if (t.length < 40) { throw new Error('Photo illisible. Reprenez-la bien à plat, nette et bien éclairée, ou envoyez le fichier Word ou PDF.'); }
      return t;
    });
  }

  /**
   * Photos d'un document imprimé : lues d'abord sur l'appareil (gratuit, quelques secondes), l'IA ne sert qu'aux photos difficiles (D-131).
   * Rend le texte, ou « » si ce n'est pas assez net ou trop long à lire : l'envoi normal suit alors.
   */
  function dabord(fichiers, suivi) {
    var l = [].slice.call(fichiers);
    if (!l.length || l.length > 4 || !window.WebAssembly || !l.every(function (f) { return /^image\/(jpeg|png|webp)$/.test(f.type); })) { return Promise.resolve(''); }
    var vite = new Promise(function (ok) { setTimeout(function () { ok(''); }, 9000 + 4000 * l.length); });
    var lu = Promise.all(l.map(function (f) { return new Promise(function (ok, non) { var r = new FileReader(); r.onload = function () { ok(r.result); }; r.onerror = non; r.readAsDataURL(f); }); }))
      .then(function (pages) { return lire(pages, suivi, 78); }).then(function (t) { return t.length >= 250 ? t : ''; }).catch(function () { return ''; });
    return Promise.race([lu, vite]);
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

  /**
   * Envoi d'un document à lire, répété UNE fois tout seul si le réseau ou le serveur a flanché (D-136). Rend { statut, json } ; json null = réponse illisible.
   * Un vrai refus du serveur (limite, document vide…) n'est jamais répété.
   */
  function envoyer(url, fd, fait) {
    var t0 = Date.now(), o = { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
    return window.fetch(url, o).then(function (r) { return r.text().then(function (t) { var j = null; try { j = JSON.parse(t); } catch (e) { j = null; } return { statut: r.status, json: j }; }); }, function () { return { statut: 0, json: null }; })
      .then(function (r) {
        if (r.json || fait || Date.now() - t0 > 40000 || (r.statut && r.statut < 500)) { return r; }
        return new Promise(function (ok) { setTimeout(ok, 1200); }).then(function () { return envoyer(url, fd, true); });
      });
  }

  window.PHPhoto = { envoyer: envoyer, lire: lire, secours: secours, dabord: dabord, alleger: alleger };
})();
