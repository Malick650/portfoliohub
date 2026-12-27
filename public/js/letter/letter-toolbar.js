/**
 * LETTRES — barre d'outils sous l'aperçu : COPIE de celle du CV (public/js/cv-studio/studio.toolbar.js), mêmes panneaux et mêmes classes cv-*.
 *   font     taille de police + police de caractères (« Police d'origine du modèle » en tête)
 *   spacing  hauteur de ligne (%), espacement des paragraphes / des blocs, marges de page, « Tout réinitialiser »
 *   layout   disposition (une seule pour les lettres), motif de fond, alignement du texte, format de page
 *   colors   onglets Couleur principale / Texte / Couleur de fond, nuancier, sélecteur, code #rrggbb, alerte de contraste
 * Seuls les modèles restent ceux des lettres (bouton data-pop="tpl", géré par letter-editor.js).
 * Lit / écrit l'état par window.PHLetter (exposé par letter-editor.js) : d() réglages, set(clé, valeur), tpl() modèle courant, on(fn).
 * Sécurité : innerHTML uniquement pour des icônes fixes ; tout texte passe par textContent.
 */
(function () {
  'use strict';
  var L = window.PHLetter, bar = document.getElementById('leTb'), cfgEl = document.getElementById('leTbCfg');
  if (!L || !bar || !cfgEl) { return; }
  var opts; try { opts = JSON.parse(cfgEl.textContent || '{}'); } catch (e) { return; }
  var panel = bar.parentNode;
  var CHECK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
  var DEF = { ink: '#1f2430', paper: '#ffffff' };

  function el(tag, attrs, kids) {
    var e = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      var v = attrs[k];
      if (v === null || v === undefined || v === false) { return; }
      if (k === 'text') { e.textContent = v; } else if (k === 'html') { e.innerHTML = v; } else if (k === 'onclick') { e.addEventListener('click', v); } else { e.setAttribute(k, v === true ? '' : v); }
    });
    (kids || []).forEach(function (c) { if (c) { e.appendChild(c); } });
    return e;
  }
  var pop = el('div', { class: 'cv-pop', hidden: true, role: 'dialog' });
  panel.appendChild(pop);
  var openName = null, current = null;

  function title(text) { return el('div', { class: 'cv-pop-title', text: text }); }
  function stepper(levels, labels, onPick) {
    var input = el('input', { type: 'range', min: '0', max: String(levels.length - 1), step: '1', value: '0', class: 'cv-range' });
    var out = el('span', { class: 'cv-range-out' });
    input.addEventListener('input', function () { var k = levels[+input.value]; out.textContent = labels(k); onPick(k); });
    return { el: el('div', { class: 'cv-range-row' }, [input, out]), set: function (key) { var i = Math.max(0, levels.indexOf(key)); input.value = String(i); out.textContent = labels(levels[i]); } };
  }
  function row(label, control) { return el('div', { class: 'cv-pop-row' }, [el('div', { class: 'cv-pop-rowhead' }, [el('span', { class: 'cv-pop-label', text: label })]), control]); }
  function upper(k) { return String(k).toUpperCase(); }
  function d() { return L.d(); }

  /* ── POLICE ── */
  var fontsLoaded = false;
  function loadWebFonts() {
    if (fontsLoaded) { return; }
    fontsLoaded = true;
    document.head.appendChild(el('link', { rel: 'stylesheet', href: '/css/polices.css?v=1' }));
  }
  function buildFont() {
    loadWebFonts();
    var size = stepper(opts.fontSizes || ['m'], upper, function (k) { L.set('fs', k); });
    var list = el('div', { class: 'cv-fontlist', role: 'listbox' }), items = {};
    function add(key, label, stack) {
      var b = el('button', { type: 'button', class: 'cv-fontitem', role: 'option', 'data-key': key, style: stack ? 'font-family:' + stack : null }, [el('span', { class: 'cv-check', html: CHECK }), el('span', { text: label })]);
      b.addEventListener('click', function () { L.set('font', key || (L.tpl().font || 'sans')); });
      items[key] = b; list.appendChild(b);
    }
    add('', 'Police d’origine du modèle', null);
    (opts.fonts || []).forEach(function (f) { add(f.key, f.label, f.stack); });
    var box = el('div', { class: 'cv-fontpop' }, [title('Taille de police'), size.el, el('div', { class: 'cv-pop-sep' }), title('Police de caractères'), list]);
    return { el: box, update: function () {
      size.set(d().fs || 'm');
      var cur = d().font === (L.tpl().font || 'sans') ? '' : d().font;
      Object.keys(items).forEach(function (k) { items[k].classList.toggle('is-on', k === cur); items[k].setAttribute('aria-selected', k === cur ? 'true' : 'false'); });
    } };
  }

  /* ── ESPACEMENT ── */
  function buildSpacing() {
    var lh = opts.lineHeight || { min: 0.8, max: 1.4, step: 0.05 }, BASE = 1.5;
    var lhInput = el('input', { type: 'range', class: 'cv-range', min: String(lh.min), max: String(lh.max), step: String(lh.step), value: '1' });
    var lhOut = el('span', { class: 'cv-range-out' });
    lhInput.addEventListener('input', function () { var v = parseFloat(lhInput.value); lhOut.textContent = Math.round(v * 100) + ' %'; L.set('lh', Math.round(v * BASE * 100) / 100); });
    var sp = opts.spacing || {};
    var para = stepper(sp.paragraph || ['m'], upper, function (k) { L.set('gp', k); });
    var sect = stepper(sp.section || ['m'], upper, function (k) { L.set('gs', k); });
    var marg = stepper(sp.margins || ['m'], upper, function (k) { L.set('margin', k); });
    var box = el('div', {}, [
      row('Hauteur de ligne', el('div', { class: 'cv-range-row' }, [lhInput, lhOut])),
      row('Espacement entre les paragraphes', para.el),
      row('Espacement entre les sections', sect.el),
      row('Marges de page', marg.el),
      el('button', { type: 'button', class: 'cv-pop-resetall', text: 'Tout réinitialiser', onclick: function () { L.set('lh', BASE); L.set('gp', 'm'); L.set('gs', 'm'); L.set('margin', 'm'); } })
    ]);
    return { el: box, update: function () {
      var v = (parseFloat(d().lh) || BASE) / BASE;
      lhInput.value = String(v); lhOut.textContent = Math.round(v * 100) + ' %';
      para.set(d().gp || 'm'); sect.set(d().gs || 'm'); marg.set(d().margin || 'm');
    } };
  }

  /* ── MISE EN PAGE ── */
  function seg(map, key) {
    var wrap = el('div', { class: 'cv-tabs', role: 'radiogroup' }), btns = {};
    Object.keys(map || {}).forEach(function (k) {
      var b = el('button', { type: 'button', class: 'cv-tab', role: 'radio', text: map[k] });
      b.addEventListener('click', function () { L.set(key, k); });
      btns[k] = b; wrap.appendChild(b);
    });
    return { el: wrap, set: function (v) { Object.keys(btns).forEach(function (k) { btns[k].classList.toggle('is-on', k === v); btns[k].setAttribute('aria-checked', k === v ? 'true' : 'false'); }); } };
  }
  function buildLayout() {
    var native = el('button', { type: 'button', class: 'cv-layoutcard is-on', 'aria-label': 'Une seule colonne', html: '<i class="b"></i>', disabled: true });
    var note = el('div', { class: 'cv-pop-note', text: 'Ce modèle n’a qu’une disposition.' });
    var bgGrid = el('div', { class: 'cv-bggrid' }), bgItems = {};
    function addBg(id, label, thumb) {
      var b = el('button', { type: 'button', class: 'cv-bgitem', title: label, 'aria-label': label, 'data-id': id }, [thumb ? el('img', { src: thumb, alt: '' }) : el('span', { text: 'Aucun' })]);
      b.addEventListener('click', function () { L.set('bg', id); });
      bgItems[id] = b; bgGrid.appendChild(b);
    }
    addBg('', 'Aucun motif', null);
    (opts.backgrounds || []).forEach(function (b) { addBg(b.id, b.label, b.thumb); });
    var align = seg(opts.aligns, 'align'), page = seg({}, 'page');
    var box = el('div', {}, [title('Disposition des colonnes'), el('div', { class: 'cv-layoutrow' }, [native]), note, el('div', { class: 'cv-pop-sep' }), title('Motif de fond'), bgGrid,
      el('div', { class: 'cv-pop-sep' }), title('Alignement du texte'), align.el]);
    return { el: box, update: function () {
      var cur = d().bg || '';
      Object.keys(bgItems).forEach(function (k) { bgItems[k].classList.toggle('is-on', k === cur); });
      align.set(d().align); page.set(d().page);
    } };
  }

  /* ── COULEURS ── */
  var TABS = [
    { key: 'accent', label: 'Couleur principale', swatches: null },
    { key: 'ink', label: 'Texte', swatches: ['#111827', '#1f2937', '#334155', '#0f172a', '#000000'] },
    { key: 'paper', label: 'Couleur de fond', swatches: ['#ffffff', '#fffdf5', '#f8fafc', '#faf7f1', '#f1f5f9'] }
  ];
  function normalizeHex(v) {
    v = String(v || '').trim().toLowerCase();
    if (/^#[0-9a-f]{3}$/.test(v)) { v = '#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3]; }
    return /^#[0-9a-f]{6}$/.test(v) ? v : null;
  }
  function luminance(hex) {
    var c = [1, 3, 5].map(function (i) { var x = parseInt(hex.substr(i, 2), 16) / 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); });
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  }
  function contrast(a, b) { var la = luminance(a), lb = luminance(b); return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05); }
  function origin(key) { return key === 'accent' ? (L.tpl().accent || '#173dff') : DEF[key]; }
  function buildColors() {
    var active = TABS[0], tabs = el('div', { class: 'cv-tabs', role: 'tablist' }), tabBtns = {};
    TABS.forEach(function (t) {
      var b = el('button', { type: 'button', class: 'cv-tab', role: 'tab', text: t.label });
      b.addEventListener('click', function () { active = t; update(); });
      tabBtns[t.key] = b; tabs.appendChild(b);
    });
    var swatches = el('div', { class: 'cv-swatches' });
    var picker = el('input', { type: 'color', class: 'cv-colorinput', 'aria-label': 'Choisir une couleur' });
    var hex = el('input', { type: 'text', class: 'cv-hexinput', maxlength: '7', placeholder: '#000000', 'aria-label': 'Code couleur' });
    var chip = el('span', { class: 'cv-colorchip' });
    var reset = el('button', { type: 'button', class: 'cv-pop-reset', text: 'Couleur d’origine du modèle' });
    var warn = el('div', { class: 'cv-pop-warn', role: 'alert', hidden: true });
    var fix = el('button', { type: 'button', class: 'cv-pop-fix', text: 'Rendre lisible', hidden: true });
    /** Garde la teinte : fond ramené à une version claire, texte remis en noir, couleur principale foncée juste ce qu'il faut. */
    fix.addEventListener('click', function () {
      function mix(h, to, k) { return '#' + [1, 3, 5].map(function (i) { var c = parseInt(h.substr(i, 2), 16); return ('0' + Math.round(c + (to - c) * k).toString(16)).slice(-2); }).join(''); }
      var paper = d().paper || DEF.paper, acc = d().accent || origin('accent'), k;
      if (luminance(paper) < 0.35) { paper = mix(paper, 255, 0.94); L.set('paper', paper); }
      if (contrast(d().ink || DEF.ink, paper) < 4.5) { L.set('ink', DEF.ink); }
      for (k = 0; k < 1 && Math.min(contrast(mix(acc, 0, k), '#ffffff'), contrast(mix(acc, 0, k), paper)) < 4.5; k += 0.04) { /* on fonce peu à peu */ }
      if (k > 0 && faible(acc, paper)) { L.set('accent', mix(acc, 0, k)); }
      update();
    });
    function faible(acc, paper) { return acc !== origin('accent') && Math.min(contrast(acc, '#ffffff'), contrast(acc, paper)) < 3; }
    function apply(v) { var c = normalizeHex(v); if (c) { L.set(active.key, c); } }
    picker.addEventListener('input', function () { apply(picker.value); });
    hex.addEventListener('input', function () {
      var full = /^#[0-9a-fA-F]{6}$/.test(hex.value.trim());
      hex.classList.toggle('is-invalid', !full && hex.value.trim().length >= 7);
      if (full) { apply(hex.value); }
    });
    function commitHex() { var c = normalizeHex(hex.value); if (c) { hex.classList.remove('is-invalid'); apply(c); } else { hex.classList.add('is-invalid'); } }
    hex.addEventListener('change', commitHex);
    hex.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); commitHex(); } });
    reset.addEventListener('click', function () { L.set(active.key, origin(active.key)); });
    var box = el('div', {}, [tabs, swatches, el('div', { class: 'cv-colorrow' }, [picker, chip, hex]), reset, warn, fix]);
    function update() {
      TABS.forEach(function (t) { tabBtns[t.key].classList.toggle('is-on', t === active); tabBtns[t.key].setAttribute('aria-selected', t === active ? 'true' : 'false'); });
      var cur = d()[active.key] || origin(active.key);
      picker.value = cur; chip.style.background = cur;
      if (document.activeElement !== hex) { hex.value = cur; hex.classList.remove('is-invalid'); }
      swatches.textContent = '';
      (active.swatches || opts.palettes || []).forEach(function (c) {
        var s = el('button', { type: 'button', class: 'cv-swatch' + (c.toLowerCase() === cur.toLowerCase() ? ' is-on' : ''), style: 'background:' + c, 'aria-label': c, title: c });
        s.addEventListener('click', function () { L.set(active.key, c); });
        swatches.appendChild(s);
      });
      reset.hidden = cur.toLowerCase() === origin(active.key).toLowerCase();
      var pap = d().paper || DEF.paper, msg = '';
      if (contrast(d().ink || DEF.ink, pap) < 4.5 || luminance(pap) < 0.35) { msg = 'Contraste faible entre le texte et le fond : la lettre sera difficile à lire.'; }
      else if (faible(d().accent || origin('accent'), pap)) { msg = 'Couleur principale trop claire : les titres seront difficiles à lire.'; }
      warn.hidden = !msg; fix.hidden = !msg;
      warn.textContent = msg;
    }
    return { el: box, update: update };
  }

  var BUILDERS = { font: buildFont, spacing: buildSpacing, layout: buildLayout, colors: buildColors };
  function buttons() { return Array.prototype.slice.call(bar.querySelectorAll('[data-ltb]')); }
  function position(btn) {
    var pr = panel.getBoundingClientRect(), br = btn.getBoundingClientRect(), w = pop.offsetWidth || 340;
    pop.style.right = 'auto';
    pop.style.left = Math.max(12, Math.min(br.left - pr.left + br.width / 2 - w / 2, pr.width - w - 12)) + 'px';
  }
  function close() {
    openName = null; current = null; pop.hidden = true; pop.textContent = '';
    buttons().forEach(function (b) { b.classList.remove('is-open'); b.setAttribute('aria-expanded', 'false'); });
  }
  function open(name, btn) {
    if (openName === name) { close(); return; }
    close();
    if (L.closePops) { L.closePops(); }
    current = BUILDERS[name](); openName = name;
    pop.className = 'cv-pop cv-pop-' + name;
    pop.appendChild(current.el); pop.hidden = false;
    current.update(); position(btn);
    btn.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true');
  }
  if (window.phFermerAuChoix) { window.phFermerAuChoix(pop, close); }   // un choix fait ferme la fenêtre
  buttons().forEach(function (b) {
    b.setAttribute('aria-haspopup', 'dialog'); b.setAttribute('aria-expanded', 'false');
    b.addEventListener('click', function (e) { e.stopPropagation(); open(b.getAttribute('data-ltb'), b); });
  });
  document.addEventListener('pointerdown', function (e) {
    var t = e.target;
    if (openName && !pop.contains(t) && !(t.closest && t.closest('[data-ltb]'))) { close(); }
  }, true);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && openName) { close(); } });
  window.addEventListener('resize', function () { if (openName) { var b = bar.querySelector('[data-ltb="' + openName + '"]'); if (b) { position(b); } } });

  // Nom de la police sur le bouton + panneau ouvert synchronisé (annuler / rétablir, changement de modèle…)
  var fontName = document.getElementById('leFontName');
  L.on(function () {
    if (fontName) { var f = (opts.fonts || []).filter(function (x) { return x.key === d().font; })[0]; fontName.textContent = f ? f.label : 'Police'; }
    if (current && current.update) { current.update(); }
  });
  window.PHLetterToolbar = { close: close };
})();
