/**
 * Fenêtre « Signature » autonome (Dessiner / Taper / Importer) — même fonctionnement que celle du CV Studio
 * (public/js/cv-studio/studio.extras.js, signatureDialog) pour les pages qui n'embarquent pas le studio (lettres).
 *   Dessiner  souris / doigt / stylet, « Effacer »
 *   Taper     le texte s'écrit dans la zone grise, dans la police choisie (liste qui s'ouvre vers le haut)
 *   Importer  glisser-déposer ou clic ; une couleur autre que le noir remplace l'encre
 * Résultat : PNG transparent recadré, ≤ 150 Ko (le serveur re-valide : PNG, 1200 × 600 px, 150 Ko au plus).
 * API : window.PHSignaturePad.open({ onDone: function (dataUrl) {} })
 * Sécurité : aucun innerHTML avec une donnée saisie ; seules des icônes fixes sont insérées en balisage.
 */
(function () {
  'use strict';
  var doc = document;
  var COLORS = [['#000000', 'Noir'], ['#0000ff', 'Bleu'], ['#ff0000', 'Rouge']];
  var FONTS = [['Dancing Script', '"Dancing Script","Brush Script MT","Segoe Script",cursive'],
               ['Great Vibes', '"Great Vibes","Snell Roundhand","Apple Chancery",cursive'],
               ['Kaushan Script', '"Kaushan Script","Marker Felt","Comic Sans MS",cursive']];
  var CW = 600, CH = 300, MAX_BYTES = 150000;
  var ICON = {
    x: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>',
    check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    chev: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>',
    eraser: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 20H9L4 15a2 2 0 0 1 0-3L13 3a2 2 0 0 1 3 0l4 4a2 2 0 0 1 0 3l-9 9"/></svg>',
    pen: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>'
  };

  function el(tag, attrs, kids) {
    var e = doc.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      var v = attrs[k];
      if (v === null || v === undefined || v === false) { return; }
      if (k === 'text') { e.textContent = v; } else if (k === 'html') { e.innerHTML = v; } else { e.setAttribute(k, v === true ? '' : v); }
    });
    (kids || []).forEach(function (c) { if (c) { e.appendChild(c); } });
    return e;
  }

  function exportPng(canvas) {
    var c = canvas, url = c.toDataURL('image/png');
    for (var n = 0; n < 5 && url.length * 0.75 > MAX_BYTES; n++) {
      var s = doc.createElement('canvas');
      s.width = Math.max(120, Math.round(c.width * 0.75)); s.height = Math.max(60, Math.round(c.height * 0.75));
      s.getContext('2d').drawImage(c, 0, 0, s.width, s.height);
      c = s; url = c.toDataURL('image/png');
    }
    return url.length * 0.75 <= MAX_BYTES ? url : null;
  }
  function trim(canvas) {
    var ctx = canvas.getContext('2d'), w = canvas.width, h = canvas.height, d;
    try { d = ctx.getImageData(0, 0, w, h).data; } catch (e) { return canvas; }
    var x0 = w, y0 = h, x1 = -1, y1 = -1;
    for (var y = 0; y < h; y++) { for (var x = 0; x < w; x++) { if (d[(y * w + x) * 4 + 3] > 8) { if (x < x0) { x0 = x; } if (x > x1) { x1 = x; } if (y < y0) { y0 = y; } if (y > y1) { y1 = y; } } } }
    if (x1 < 0) { return null; }
    var pad = 8, sx = Math.max(0, x0 - pad), sy = Math.max(0, y0 - pad), sw = Math.min(w, x1 + pad) - sx, sh = Math.min(h, y1 + pad) - sy;
    var out = doc.createElement('canvas'); out.width = sw; out.height = sh;
    out.getContext('2d').drawImage(canvas, sx, sy, sw, sh, 0, 0, sw, sh);
    return out;
  }
  function recolor(src, hex) {
    if (hex === COLORS[0][0]) { return src; }
    var c = doc.createElement('canvas'); c.width = src.width; c.height = src.height;
    var g = c.getContext('2d'), im; g.drawImage(src, 0, 0);
    try { im = g.getImageData(0, 0, c.width, c.height); } catch (e) { return src; }
    var d = im.data, r = parseInt(hex.slice(1, 3), 16), gr = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    for (var i = 0; i < d.length; i += 4) {
      var lum = (d[i] * 0.299 + d[i + 1] * 0.587 + d[i + 2] * 0.114) / 255;
      d[i + 3] = Math.round(d[i + 3] * Math.min(1, (1 - lum) * 1.5)); d[i] = r; d[i + 1] = gr; d[i + 2] = b;
    }
    g.putImageData(im, 0, 0);
    return c;
  }

  function open(opts) {
    opts = opts || {};
    var color = COLORS[0][0], tab = 'draw', fontIdx = 0, typed = '', imported = null, dirty = false, back = doc.activeElement;

    var ok = el('button', { type: 'button', class: 'sgp-ok', text: 'Valider', disabled: true });
    var erase = el('button', { type: 'button', class: 'sgp-btn sgp-erase' }, [el('span', { html: ICON.eraser, 'aria-hidden': 'true' }), doc.createTextNode(' Effacer')]);
    var err = el('div', { class: 'sgp-err', role: 'alert', hidden: true });
    function setReady(v) { if (v) { ok.removeAttribute('disabled'); } else { ok.setAttribute('disabled', ''); } }
    function showErr(m) { err.textContent = m || ''; err.hidden = !m; }
    function family() { return FONTS[fontIdx][1]; }
    function whenFont(cb) { if (!doc.fonts || !doc.fonts.load) { cb(); return; } doc.fonts.load('64px ' + family().split(',')[0]).then(cb, cb); }

    /* Dessiner */
    var canvas = el('canvas', { class: 'sgp-canvas', width: String(CW), height: String(CH), 'aria-label': 'Zone de dessin de la signature' });
    var ctx = canvas.getContext('2d'), drawing = false, last = null;
    function pos(e) { var r = canvas.getBoundingClientRect(); return { x: (e.clientX - r.left) * CW / r.width, y: (e.clientY - r.top) * CH / r.height }; }
    canvas.addEventListener('pointerdown', function (e) {
      e.preventDefault(); drawing = true; last = pos(e);
      try { canvas.setPointerCapture(e.pointerId); } catch (x2) { /* ignoré */ }
      ctx.fillStyle = color; ctx.beginPath(); ctx.arc(last.x, last.y, 2, 0, 6.283); ctx.fill();
      dirty = true; setReady(true);
    });
    canvas.addEventListener('pointermove', function (e) {
      if (!drawing) { return; }
      var p2 = pos(e);
      ctx.strokeStyle = color; ctx.lineWidth = 4; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
      ctx.beginPath(); ctx.moveTo(last.x, last.y); ctx.lineTo(p2.x, p2.y); ctx.stroke(); last = p2;
    });
    function stop() { drawing = false; }
    canvas.addEventListener('pointerup', stop); canvas.addEventListener('pointercancel', stop); canvas.addEventListener('pointerleave', stop);
    erase.addEventListener('click', function () { ctx.clearRect(0, 0, CW, CH); dirty = false; setReady(false); });

    /* Taper */
    var txt = el('input', { type: 'text', class: 'sgp-text', maxlength: '40', placeholder: 'Tapez votre nom', autocomplete: 'off', spellcheck: 'false', 'aria-label': 'Texte de la signature' });
    if (opts.name) { txt.value = String(opts.name).slice(0, 40); typed = txt.value.replace(/\s+/g, ' ').trim(); }
    var measure = doc.createElement('canvas').getContext('2d');
    function applyTyped() {
      var w = (txt.clientWidth || 440) - 32, size = 104;
      txt.style.fontFamily = family(); txt.style.color = color;
      if (typed) { do { measure.font = size + 'px ' + family(); size -= 4; } while (measure.measureText(typed).width > w && size > 28); }
      txt.style.fontSize = size + 'px';
    }
    txt.addEventListener('input', function () { typed = txt.value.replace(/\s+/g, ' ').trim(); applyTyped(); setReady(!!typed); });
    function renderTyped() {
      var c = doc.createElement('canvas'), g, size = 150; c.width = CW; c.height = CH; g = c.getContext('2d');
      g.fillStyle = color; g.textBaseline = 'middle'; g.textAlign = 'center';
      do { g.font = size + 'px ' + family(); size -= 6; } while (g.measureText(typed).width > CW - 40 && size > 24);
      g.fillText(typed, CW / 2, CH / 2);
      return c;
    }

    /* Police de caractères (liste vers le haut) */
    var fontBtn = el('button', { type: 'button', class: 'sgp-fontbtn', 'aria-haspopup': 'listbox', 'aria-expanded': 'false' }, [
      el('span', { class: 'sgp-aa', text: 'Aa', 'aria-hidden': 'true' }), el('span', { class: 'sgp-fontlbl', text: 'Police de caractères' }),
      el('span', { class: 'sgp-chev', html: ICON.chev, 'aria-hidden': 'true' })
    ]);
    var fontList = el('ul', { class: 'sgp-fontlist', role: 'listbox', 'aria-label': 'Police de caractères', hidden: true });
    var fontWrap = el('div', { class: 'sgp-fontwrap' }, [fontBtn, fontList]);
    function closeList() { fontList.hidden = true; fontBtn.setAttribute('aria-expanded', 'false'); }
    function pickFont(i) { fontIdx = i; closeList(); applyTyped(); whenFont(applyTyped); setReady(!!typed); txt.focus(); }
    function buildList() {
      fontList.textContent = '';
      FONTS.forEach(function (f, i) {
        var li = el('li', { class: 'sgp-fontopt', role: 'option', tabindex: '-1', 'aria-selected': i === fontIdx ? 'true' : 'false', 'aria-label': f[0] }, [
          el('span', { class: 'sgp-tick', html: i === fontIdx ? ICON.check : '', 'aria-hidden': 'true' }),
          el('span', { class: 'sgp-sample', text: typed || 'Signature', style: 'font-family:' + f[1] })
        ]);
        li.addEventListener('click', function () { pickFont(i); });
        li.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pickFont(i); }
          else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var n = li[e.key === 'ArrowDown' ? 'nextSibling' : 'previousSibling']; if (n) { n.focus(); } }
        });
        fontList.appendChild(li);
      });
    }
    fontBtn.addEventListener('click', function () {
      if (fontList.hidden) { buildList(); fontList.hidden = false; fontBtn.setAttribute('aria-expanded', 'true'); var s = fontList.querySelector('[aria-selected="true"]'); if (s) { s.focus(); } }
      else { closeList(); }
    });

    /* Importer */
    var file = el('input', { type: 'file', accept: 'image/png,image/jpeg,image/webp', hidden: true });
    var thumb = el('img', { class: 'sgp-imp', alt: 'Image importée', hidden: true });
    var drop = el('div', { class: 'sgp-drop', tabindex: '0', role: 'button', 'aria-label': 'Importer une image de signature' }, [
      el('span', { class: 'sgp-dropico', html: ICON.pen, 'aria-hidden': 'true' }),
      el('p', { text: 'Faites glisser et déposez votre image ici ou cliquez pour l’importer.' }),
      el('span', { class: 'sgp-ok sgp-fake', text: 'Importer l’image' }),
      thumb
    ]);
    function takeFile(f) {
      showErr('');
      if (!f) { return; }
      if (!/^image\/(png|jpeg|webp)$/.test(f.type) || f.size > 6 * 1024 * 1024) { showErr('Image refusée : PNG, JPEG ou WebP, 6 Mo maximum.'); return; }
      var url = URL.createObjectURL(f), im = new Image();
      im.onload = function () {
        var k = Math.min(1, CW / im.width, CH / im.height), c = doc.createElement('canvas');
        c.width = Math.max(1, Math.round(im.width * k)); c.height = Math.max(1, Math.round(im.height * k));
        c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
        URL.revokeObjectURL(url);
        imported = c; thumb.src = c.toDataURL('image/png'); thumb.hidden = false; drop.classList.add('has-img'); setReady(true);
      };
      im.onerror = function () { URL.revokeObjectURL(url); showErr('Impossible de lire cette image.'); };
      im.src = url;
    }
    drop.addEventListener('click', function () { file.click(); });
    drop.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); file.click(); } });
    file.addEventListener('change', function () { takeFile(file.files && file.files[0]); file.value = ''; });
    ['dragenter', 'dragover'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
    drop.addEventListener('drop', function (e) { takeFile(e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]); });

    /* Couleurs */
    var swatches = el('div', { class: 'sgp-colors', role: 'radiogroup', 'aria-label': 'Couleur' });
    COLORS.forEach(function (c) {
      var b = el('button', { type: 'button', class: 'sgp-color' + (c[0] === color ? ' is-on' : ''), role: 'radio', 'aria-checked': c[0] === color ? 'true' : 'false', 'aria-label': c[1], title: c[1], style: 'background:' + c[0], html: ICON.check });
      b.addEventListener('click', function () {
        color = c[0];
        Array.prototype.forEach.call(swatches.children, function (o) { var on = o === b; o.classList.toggle('is-on', on); o.setAttribute('aria-checked', on ? 'true' : 'false'); });
        applyTyped();
      });
      swatches.appendChild(b);
    });

    /* Onglets */
    var tabs = {}, panes = {
      draw: el('div', { class: 'sgp-pane' }, [canvas]),
      type: el('div', { class: 'sgp-pane sgp-typearea' }, [txt]),
      up: el('div', { class: 'sgp-pane' }, [drop, file])
    };
    var tabBar = el('div', { class: 'sgp-seg', role: 'tablist' });
    [['draw', 'Dessiner'], ['type', 'Taper'], ['up', 'Importer']].forEach(function (t) {
      var b = el('button', { type: 'button', class: 'sgp-seg-btn', role: 'tab', 'aria-selected': 'false', text: t[1] });
      b.addEventListener('click', function () { selectTab(t[0]); });
      tabs[t[0]] = b; tabBar.appendChild(b);
    });
    function selectTab(name) {
      tab = name; showErr(''); closeList();
      Object.keys(tabs).forEach(function (k) {
        tabs[k].classList.toggle('is-on', k === name); tabs[k].setAttribute('aria-selected', k === name ? 'true' : 'false');
        panes[k].hidden = k !== name;
      });
      fontWrap.hidden = name !== 'type'; erase.hidden = name !== 'draw';
      setReady(name === 'draw' ? dirty : (name === 'type' ? !!typed : !!imported));
      if (name === 'type') { applyTyped(); whenFont(applyTyped); txt.focus(); }
    }

    /* Fenêtre */
    var x = el('button', { type: 'button', class: 'sgp-x', 'aria-label': 'Fermer', html: ICON.x });
    var dlg = el('div', { class: 'sgp-dlg', role: 'dialog', 'aria-modal': 'true', 'aria-label': 'Signature' }, [
      el('div', { class: 'sgp-head' }, [el('h2', { text: 'Signature' }), x]),
      tabBar, panes.draw, panes.type, panes.up, err,
      el('div', { class: 'sgp-actions' }, [swatches, fontWrap, erase, ok])
    ]);
    var ov = el('div', { class: 'sgp-ov' }, [dlg]);
    function onKey(e) {
      if (e.key !== 'Escape') { return; }
      e.preventDefault(); e.stopPropagation();
      if (!fontList.hidden) { closeList(); fontBtn.focus(); } else { close(); }
    }
    function onDown(e) { if (!fontList.hidden && !fontWrap.contains(e.target)) { closeList(); } }
    function close() {
      doc.removeEventListener('keydown', onKey, true); doc.removeEventListener('mousedown', onDown, true);
      if (ov.parentNode) { ov.parentNode.removeChild(ov); }
      doc.body.style.overflow = '';
      if (back && doc.body.contains(back)) { try { back.focus(); } catch (e) { /* ignoré */ } }
    }
    x.addEventListener('click', close);
    ov.addEventListener('mousedown', function (e) { if (e.target === ov) { close(); } });
    doc.addEventListener('keydown', onKey, true); doc.addEventListener('mousedown', onDown, true);
    ok.addEventListener('click', function () {
      function finish() {
        var src = tab === 'draw' ? canvas : (tab === 'type' ? renderTyped() : recolor(imported, color));
        var t = src && trim(src), url = t ? exportPng(t) : null;
        if (!url) { showErr('La signature est vide ou trop volumineuse.'); return; }
        close();
        if (typeof opts.onDone === 'function') { opts.onDone(url); }
      }
      if (tab === 'type') { whenFont(finish); } else { finish(); }
    });

    doc.body.appendChild(ov);
    doc.body.style.overflow = 'hidden';
    selectTab('draw');
    try { tabs.draw.focus(); } catch (e) { /* ignoré */ }
    return { close: close };
  }

  window.PHSignaturePad = { open: open, COLORS: COLORS, FONTS: FONTS };
})();
