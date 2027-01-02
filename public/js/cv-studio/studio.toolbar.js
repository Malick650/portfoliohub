/**
 * CV STUDIO — module « toolbar » : barre d'outils sous l'aperçu
 * ─────────────────────────────────────────────────────────────────────────────
 * Boutons (repérés par data-studio="…" dans la vue) et panneaux qu'ils ouvrent, au-dessus de la barre :
 *
 *   models   panneau PLEIN LARGEUR qui se superpose à l'aperçu : les modèles côte à côte (défilement horizontal)
 *   font     taille de police + police de caractères
 *   spacing  hauteur de ligne, espacement des paragraphes / sections, marges de page
 *   layout   disposition des colonnes + motif de fond
 *   colors   couleur principale, texte, fond
 *   full     aperçu en plein écran
 *
 * Chaque panneau lit / écrit UNIQUEMENT via Studio.design (réglages) ou Studio.form (modèle) : il ne rend rien
 * lui-même, l'aperçu se met à jour tout seul à l'événement design:changed / template:changed.
 *
 * Un seul panneau est ouvert à la fois ; clic en dehors ou Échap pour fermer.
 * Ajouter un panneau : écrire une fonction buildXxx() qui renvoie { el, update } et l'inscrire dans BUILDERS.
 */
PHCvStudio.define('toolbar', function (Studio) {
  'use strict';
  var U = Studio.util;
  var opts = Studio.boot.options || {};
  var panel = U.$('.cv-preview-panel');
  var bar = U.$('.cv-prev-toolbar');
  if (!panel || !bar) { return {}; }
  var D = Studio.design;

  var pop = U.el('div', { class: 'cv-pop', hidden: true, role: 'dialog' });
  panel.appendChild(pop);
  var openName = null;
  var current = null;     // { el, update } du panneau ouvert

  /* ─────────────────────────────── composants communs ─────────────────────────────── */
  function title(text) { return U.el('div', { class: 'cv-pop-title', text: text }); }

  /** Curseur à valeurs discrètes (S / M / L…). `levels` = liste de clés ; renvoie { el, set(clé) }. */
  function stepper(levels, labels, onPick) {
    var input = U.el('input', { type: 'range', min: '0', max: String(levels.length - 1), step: '1', value: '0', class: 'cv-range' });
    var out = U.el('span', { class: 'cv-range-out' });
    input.addEventListener('input', function () { var k = levels[+input.value]; out.textContent = labels(k); onPick(k); });
    return {
      el: U.el('div', { class: 'cv-range-row' }, [input, out]),
      set: function (key) { var i = Math.max(0, levels.indexOf(key)); input.value = String(i); out.textContent = labels(levels[i]); },
    };
  }

  function row(label, control, resetFn) {
    var reset = resetFn ? U.el('button', { type: 'button', class: 'cv-pop-reset', text: 'Réinitialiser', onclick: resetFn }) : null;
    return U.el('div', { class: 'cv-pop-row' }, [U.el('div', { class: 'cv-pop-rowhead' }, [U.el('span', { class: 'cv-pop-label', text: label }), reset]), control]);
  }

  /* ───────────────────────────────── MODÈLES ───────────────────────────────── */
  function buildModels() {
    var list = U.el('div', { class: 'cv-models-list', role: 'listbox', 'aria-label': 'Modèles de CV' });
    var cards = {};
    (Studio.boot.templates || []).forEach(function (t) {
      var thumb = t.thumb
        ? U.el('img', { src: t.thumb, alt: '', loading: 'lazy', draggable: 'false' })
        : U.el('span', { class: 'cv-model-mock', style: 'background:' + ((t.defaults && t.defaults.accent) || '#64748b') }, [U.el('b', { text: (t.name || '?').charAt(0) })]);
      var badge = t.locked ? U.el('span', { class: 'cv-model-badge', title: U.tr('Abonnement supérieur : {0}', [t.planName || 'Premium']), text: t.planName || 'Premium' }) : null;
      var card = U.el('button', { type: 'button', class: 'cv-model', role: 'option', 'data-id': t.id, 'aria-selected': 'false' }, [
        U.el('span', { class: 'cv-model-thumb' }, [thumb, badge]),
        U.el('span', { class: 'cv-model-name', text: t.name }),
      ]);
      card.addEventListener('click', function () {
        if (!Studio.form.setTemplate(t.id)) { U.toast('Ce modèle n’est pas disponible.', 'error'); return; }
        close();   // choix fait : le panneau se referme tout seul (lot A)
      });
      cards[t.id] = card;
      list.appendChild(card);
    });

    function scrollBy(dx) { list.scrollBy ? list.scrollBy({ left: dx, behavior: 'smooth' }) : (list.scrollLeft += dx); }
    var prev = U.el('button', { type: 'button', class: 'cv-models-nav is-prev', 'aria-label': 'Modèles précédents', html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>', onclick: function () { scrollBy(-list.clientWidth * 0.8); } });
    var next = U.el('button', { type: 'button', class: 'cv-models-nav is-next', 'aria-label': 'Modèles suivants', html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>', onclick: function () { scrollBy(list.clientWidth * 0.8); } });
    var el = U.el('div', { class: 'cv-models' }, [U.el('div', { class: 'cv-models-head' }, [U.el('span', { class: 'cv-pop-title', text: 'Modèles' }), U.el('span', { class: 'cv-models-hint', text: 'Choisissez un modèle, puis personnalisez-le (couleurs, police…)' })]), prev, list, next]);

    function update() {
      var id = Studio.form.getTemplateId();
      Object.keys(cards).forEach(function (k) {
        var on = String(k) === String(id);
        cards[k].classList.toggle('is-selected', on);
        cards[k].setAttribute('aria-selected', on ? 'true' : 'false');
      });
      var sel = cards[id];
      if (sel && sel.scrollIntoView && !sel._seen) { sel._seen = true; list.scrollLeft = Math.max(0, sel.offsetLeft - list.clientWidth / 2 + sel.clientWidth / 2); }
    }
    return { el: el, update: function () { update(); if (!el.hidden && Studio.preview && Studio.preview.prepare) { Studio.preview.prepare(); } }, wide: true };
  }

  /* ───────────────────────────────── POLICE ───────────────────────────────── */
  var fontsLoaded = false;
  function loadWebFonts() {
    if (fontsLoaded) { return; }
    fontsLoaded = true;
    document.head.appendChild(U.el('link', { rel: 'stylesheet', href: '/css/polices.css?v=1' }));
  }

  function buildFont() {
    loadWebFonts();
    var sizes = (opts.fontSizes || []).map(function (s) { return s.key; });
    var size = stepper(sizes, function (k) { return String(k).toUpperCase(); }, function (k) { D.set('font_size', k); });
    var list = U.el('div', { class: 'cv-fontlist', role: 'listbox' });
    var items = {};
    function add(key, label, stack) {
      var b = U.el('button', { type: 'button', class: 'cv-fontitem', role: 'option', 'data-key': key || '', style: stack ? 'font-family:' + stack : '' }, [
        U.el('span', { class: 'cv-check', html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' }),
        U.el('span', { text: label }),
      ]);
      b.addEventListener('click', function () { D.set('font', key || null); });
      items[key || ''] = b;
      list.appendChild(b);
    }
    add('', 'Police d’origine du modèle', null);
    (opts.fonts || []).forEach(function (f) { add(f.key, f.label, f.stack); });

    // Tailles de l'en-tête (19/12/2026) : nom et prénom, titre du poste, coordonnées, chacun à part (curseur continu, 1 = d'origine)
    var hs = opts.headerSizes || {};
    var heads = [['size_name', 'name', 'Nom et prénom'], ['size_title', 'title', 'Titre du poste'], ['size_contact', 'contact', 'Coordonnées']].map(function (h) {
      var b = hs[h[1]] || { min: 0.7, max: 2, step: 0.05 };
      var input = U.el('input', { type: 'range', class: 'cv-range', min: String(b.min), max: String(b.max), step: String(b.step), value: '1', 'aria-label': h[2] });
      var out = U.el('span', { class: 'cv-range-out' });
      input.addEventListener('input', function () { var v = parseFloat(input.value); out.textContent = Math.round(v * 100) + ' %'; D.set(h[0], Math.abs(v - 1) < 0.001 ? null : v); });
      return { key: h[0], input: input, out: out, el: row(h[2], U.el('div', { class: 'cv-range-row' }, [input, out]), function () { D.set(h[0], null); }) };
    });

    var el = U.el('div', { class: 'cv-fontpop' }, [title('Taille de police'), size.el, U.el('div', { class: 'cv-pop-sep' }),
      title('Taille de l\'en-tête')].concat(heads.map(function (h) { return h.el; })).concat([U.el('div', { class: 'cv-pop-sep' }), title('Police de caractères'), list]));
    function update() {
      size.set(D.value('font_size') || 'm');
      heads.forEach(function (h) { var v = D.value(h.key) || 1; h.input.value = String(v); h.out.textContent = Math.round(v * 100) + ' %'; });
      var cur = D.value('font') || '';
      Object.keys(items).forEach(function (k) { items[k].classList.toggle('is-on', k === cur); items[k].setAttribute('aria-selected', k === cur ? 'true' : 'false'); });
    }
    return { el: el, update: update };
  }

  /* ─────────────────────────────── ESPACEMENT ─────────────────────────────── */
  function buildSpacing() {
    var lh = opts.lineHeight || { min: 0.8, max: 1.4, step: 0.05 };
    var lhInput = U.el('input', { type: 'range', class: 'cv-range', min: String(lh.min), max: String(lh.max), step: String(lh.step), value: '1' });
    var lhOut = U.el('span', { class: 'cv-range-out' });
    lhInput.addEventListener('input', function () { var v = parseFloat(lhInput.value); lhOut.textContent = Math.round(v * 100) + ' %'; D.set('line_height', Math.abs(v - 1) < 0.001 ? null : v); });
    var lhRow = U.el('div', { class: 'cv-range-row' }, [lhInput, lhOut]);

    var labels = function (k) { return String(k).toUpperCase(); };
    var para = stepper(opts.spacing.paragraph, labels, function (k) { D.set('gap_paragraph', k); });
    var sect = stepper(opts.spacing.section, labels, function (k) { D.set('gap_section', k); });
    var marg = stepper(opts.spacing.margins, labels, function (k) { D.set('margins', k); });

    var el = U.el('div', {}, [
      row('Hauteur de ligne', lhRow),
      row('Espacement entre les paragraphes', para.el),
      row('Espacement entre les sections', sect.el),
      row('Marges de page', marg.el),
      U.el('button', { type: 'button', class: 'cv-pop-resetall', text: 'Tout réinitialiser', onclick: function () {
        ['line_height', 'gap_paragraph', 'gap_section', 'margins'].forEach(function (k) { D.set(k, null); });
      } }),
    ]);
    function update() {
      var v = D.value('line_height') || 1;
      lhInput.value = String(v); lhOut.textContent = Math.round(v * 100) + ' %';
      para.set(D.value('gap_paragraph') || 'm'); sect.set(D.value('gap_section') || 'm'); marg.set(D.value('margins') || 'm');
    }
    return { el: el, update: update };
  }

  /* ────────────────────────────── MISE EN PAGE ────────────────────────────── */
  function buildLayout() {
    var native = U.el('button', { type: 'button', class: 'cv-layoutcard', 'aria-label': 'Colonne latérale à gauche', html: '<i class="a"></i><i class="b"></i>' });
    var swapped = U.el('button', { type: 'button', class: 'cv-layoutcard is-swapped', 'aria-label': 'Colonne latérale à droite', html: '<i class="b"></i><i class="a"></i>' });
    // Choix de la disposition : appliqué puis panneau refermé (lot A). Le motif de fond, lui, laisse le panneau ouvert pour comparer.
    native.addEventListener('click', function () { D.set('columns', null); close(); });
    swapped.addEventListener('click', function () { D.set('columns', 'swap'); close(); });
    var note = U.el('div', { class: 'cv-pop-note', text: 'Ce modèle n’a qu’une disposition.', hidden: true });

    var bgGrid = U.el('div', { class: 'cv-bggrid' });
    var bgItems = {};
    function addBg(id, label, thumb) {
      var b = U.el('button', { type: 'button', class: 'cv-bgitem', title: label, 'aria-label': label, 'data-id': id }, [thumb ? U.el('img', { src: thumb, alt: '' }) : U.el('span', { text: 'Aucun' })]);
      b.addEventListener('click', function () { D.set('background', id || null); });
      bgItems[id] = b; bgGrid.appendChild(b);
    }
    addBg('', 'Aucun motif', null);
    (opts.backgrounds || []).forEach(function (b) { addBg(b.id, b.label, b.thumb); });

    var el = U.el('div', {}, [title('Disposition des colonnes'), U.el('div', { class: 'cv-layoutrow' }, [native, swapped]), note, U.el('div', { class: 'cv-pop-sep' }), title('Motif de fond'), bgGrid]);
    function update() {
      var ok = D.templateSupportsSwap();
      native.disabled = swapped.disabled = !ok;
      note.hidden = ok;
      var isSwap = D.value('columns') === 'swap' && ok;
      native.classList.toggle('is-on', !isSwap);
      swapped.classList.toggle('is-on', isSwap);
      var cur = D.value('background') || '';
      Object.keys(bgItems).forEach(function (k) { bgItems[k].classList.toggle('is-on', k === cur); });
    }
    return { el: el, update: update };
  }

  /* ──────────────────────────────── COULEURS ──────────────────────────────── */
  var TABS = [
    { key: 'accent', label: 'Couleur principale', swatches: null },
    { key: 'ink', label: 'Texte', swatches: ['#111827', '#1f2937', '#334155', '#0f172a', '#000000'] },
    { key: 'paper', label: 'Couleur de fond', swatches: ['#ffffff', '#fffdf5', '#f8fafc', '#faf7f1', '#f1f5f9'] },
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

  function buildColors() {
    var active = TABS[0];
    var tabs = U.el('div', { class: 'cv-tabs', role: 'tablist' });
    var tabBtns = {};
    TABS.forEach(function (t) {
      var b = U.el('button', { type: 'button', class: 'cv-tab', role: 'tab', text: t.label });
      b.addEventListener('click', function () { active = t; update(); });
      tabBtns[t.key] = b; tabs.appendChild(b);
    });

    var swatches = U.el('div', { class: 'cv-swatches' });
    var picker = U.el('input', { type: 'color', class: 'cv-colorinput', 'aria-label': 'Choisir une couleur' });
    var hex = U.el('input', { type: 'text', class: 'cv-hexinput', maxlength: '7', placeholder: '#000000', 'aria-label': 'Code couleur' });
    var chip = U.el('span', { class: 'cv-colorchip' });
    var reset = U.el('button', { type: 'button', class: 'cv-pop-reset', text: 'Couleur d’origine du modèle' });
    var warn = U.el('div', { class: 'cv-pop-warn', role: 'alert', hidden: true });
    var fix = U.el('button', { type: 'button', class: 'cv-pop-fix', text: 'Rendre lisible', hidden: true });

    function apply(v) { var c = normalizeHex(v); if (c) { D.set('colors.' + active.key, c); } }
    picker.addEventListener('input', function () { apply(picker.value); });
    // Pendant la frappe on n'applique que les codes COMPLETS (#rrggbb) : un code abrégé (#abc) est pris en compte à la validation.
    hex.addEventListener('input', function () {
      var full = /^#[0-9a-fA-F]{6}$/.test(hex.value.trim());
      hex.classList.toggle('is-invalid', !full && hex.value.trim().length >= 7);
      if (full) { apply(hex.value); }
    });
    function commitHex() { var c = normalizeHex(hex.value); if (c) { hex.classList.remove('is-invalid'); apply(c); } else { hex.classList.add('is-invalid'); } }
    hex.addEventListener('change', commitHex);
    hex.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); commitHex(); } });
    reset.addEventListener('click', function () { D.set('colors.' + active.key, null); });

    /** Garde la teinte choisie : fond ramené à une version claire, couleur principale foncée juste ce qu'il faut. */
    fix.addEventListener('click', function () {
      function mix(h, to, k) { return '#' + [1, 3, 5].map(function (i) { var c = parseInt(h.substr(i, 2), 16); return ('0' + Math.round(c + (to - c) * k).toString(16)).slice(-2); }).join(''); }
      var paper = D.effectiveColor('paper'), acc = D.effectiveColor('accent'), k;
      if (luminance(paper) < 0.35) { paper = mix(paper, 255, 0.94); D.set('colors.paper', paper); }
      if (contrast(D.effectiveColor('ink'), paper) < 4.5) { D.set('colors.ink', '#111827'); }
      if (D.value('colors.accent')) {
        for (k = 0; k < 1 && Math.min(contrast(mix(acc, 0, k), '#ffffff'), contrast(mix(acc, 0, k), paper)) < 4.5; k += 0.04) { /* on fonce peu à peu */ }
        if (k > 0) { D.set('colors.accent', mix(acc, 0, k)); }
      }
      update();
    });

    var el = U.el('div', {}, [tabs, swatches, U.el('div', { class: 'cv-colorrow' }, [picker, chip, hex]), reset, warn, fix]);

    function update() {
      TABS.forEach(function (t) { tabBtns[t.key].classList.toggle('is-on', t === active); tabBtns[t.key].setAttribute('aria-selected', t === active ? 'true' : 'false'); });
      var cur = D.effectiveColor(active.key);
      picker.value = cur; chip.style.background = cur;
      if (document.activeElement !== hex) { hex.value = cur; hex.classList.remove('is-invalid'); }   // ne pas réécrire le champ pendant la saisie
      swatches.innerHTML = '';
      (active.swatches || opts.palettes || []).forEach(function (c) {
        var s = U.el('button', { type: 'button', class: 'cv-swatch' + (c.toLowerCase() === cur.toLowerCase() ? ' is-on' : ''), style: 'background:' + c, 'aria-label': c, title: c });
        s.addEventListener('click', function () { D.set('colors.' + active.key, c); });
        swatches.appendChild(s);
      });
      reset.hidden = !D.value('colors.' + active.key);
      var ink = D.effectiveColor('ink'), paper = D.effectiveColor('paper');
      var msg = '';
      if (contrast(ink, paper) < 4.5 || luminance(paper) < 0.35) { msg = 'Contraste faible entre le texte et le fond : le CV sera difficile à lire.'; }
      else if (D.value('colors.accent') && Math.min(contrast(D.effectiveColor('accent'), '#ffffff'), contrast(D.effectiveColor('accent'), paper)) < 3) { msg = 'Couleur principale trop claire : les titres du CV seront difficiles à lire.'; }
      warn.hidden = !msg; fix.hidden = !msg;
      warn.textContent = msg;
    }
    return { el: el, update: update };
  }

  var BUILDERS = { models: buildModels, font: buildFont, spacing: buildSpacing, layout: buildLayout, colors: buildColors };

  /* ───────────────────────── ouverture / fermeture / position ───────────────────────── */
  function buttons() { return U.$$('[data-studio]', bar); }

  function position(btn, wide) {
    pop.classList.toggle('is-wide', !!wide);
    if (wide) { pop.style.left = ''; pop.style.right = ''; return; }
    var pr = panel.getBoundingClientRect(), br = btn.getBoundingClientRect();
    pop.style.right = 'auto';
    var w = pop.offsetWidth || 320;
    var left = br.left - pr.left + br.width / 2 - w / 2;
    pop.style.left = Math.max(12, Math.min(left, pr.width - w - 12)) + 'px';
  }

  function close() {
    openName = null; current = null;
    pop.hidden = true; pop.innerHTML = '';
    buttons().forEach(function (b) { b.classList.remove('is-open'); b.setAttribute('aria-expanded', 'false'); });
  }

  function open(name, btn) {
    if (openName === name) { close(); return; }
    close();
    var built = BUILDERS[name]();
    current = built;
    openName = name;
    pop.className = 'cv-pop cv-pop-' + name;
    pop.appendChild(built.el);
    pop.hidden = false;
    built.update();
    position(btn, built.wide);
    btn.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true');
  }

  if (window.phFermerAuChoix) { window.phFermerAuChoix(pop, close); }   // un choix fait ferme la fenêtre
  buttons().forEach(function (b) {
    var name = b.getAttribute('data-studio');
    if (name === 'full') { b.addEventListener('click', function () { document.body.classList.toggle('cv-pane-full'); close(); }); return; }
    if (!BUILDERS[name]) { return; }
    b.setAttribute('aria-haspopup', 'dialog'); b.setAttribute('aria-expanded', 'false');
    b.addEventListener('click', function (e) { e.stopPropagation(); open(name, b); });
  });

  /* Fermeture au clic ailleurs. Phase de capture + appui (pas « clic ») : un élément de la page qui arrête la propagation du clic ne peut plus
     laisser le volet ouvert. Les boutons de la barre gèrent eux-mêmes leur bascule (second clic = fermer). */
  document.addEventListener('pointerdown', function (e) {
    var t = e.target;
    if (openName && !pop.contains(t) && !(t.closest && t.closest('[data-studio]'))) { close(); }
  }, true);
  Studio.bus.on('ui:dismiss', function () { if (openName) { close(); } });      // appui dans l'aperçu (autre document)
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    close();
    document.body.classList.remove('cv-pane-full');
  });
  window.addEventListener('resize', U.debounce(function () { if (openName) { var b = U.$('[data-studio="' + openName + '"]', bar); if (b) { position(b, current && current.wide); } } }, 100));

  /* Taille de l'en-tête DANS LE FORMULAIRE (21/12/2026, D-055) : les mêmes curseurs que le panneau « Police » et le menu ⋮,
     visibles directement sous « Informations personnelles » (avant, on ne les trouvait pas). */
  var formHead = (function () {
    var zone = document.querySelector('.cvopt-chips[data-cvopt-zone="perso"]');
    if (!zone || !zone.parentNode) { return null; }
    var hs = opts.headerSizes || {};
    var rows = [['size_name', 'name', 'Nom et prénom'], ['size_title', 'title', 'Titre du poste'], ['size_contact', 'contact', 'Coordonnées']].map(function (h) {
      var b = hs[h[1]] || { min: 0.7, max: 2, step: 0.05 };
      var input = U.el('input', { type: 'range', class: 'cv-range', min: String(b.min), max: String(b.max), step: String(b.step), value: '1', 'aria-label': 'Taille : ' + h[2] });
      var out = U.el('span', { class: 'cv-range-out', text: '100 %' });
      input.addEventListener('input', function () { var v = parseFloat(input.value); out.textContent = Math.round(v * 100) + ' %'; D.set(h[0], Math.abs(v - 1) < 0.001 ? null : v); });
      // gras / italique (D-055) : boutons B et I à côté du libellé
      var role = h[0].replace('size_', '');
      var fmt = [['bold_' + role, 'B', 'Gras'], ['italic_' + role, 'I', 'Italique']].map(function (s) {
        var b = U.el('button', { type: 'button', class: 'cvs-hs-fmt cvs-hs-' + s[1].toLowerCase(), text: s[1], title: s[2] + ' : ' + h[2], 'aria-label': s[2] + ' : ' + h[2], 'aria-pressed': 'false' });
        b.addEventListener('click', function (e) { e.preventDefault(); D.set(s[0], D.value(s[0]) ? null : true); });
        return { key: s[0], el: b };
      });
      var head = U.el('div', { class: 'cvs-hs-top' }, [U.el('span', { class: 'cvs-hs-lbl', text: h[2] }), U.el('span', { class: 'cvs-hs-fmts' }, fmt.map(function (x) { return x.el; }))]);
      return { key: h[0], input: input, out: out, fmt: fmt, el: U.el('div', { class: 'cvs-hs-row' }, [head, U.el('div', { class: 'cv-range-row' }, [input, out])]) };
    });
    var reset = U.el('button', { type: 'button', class: 'cvs-hs-reset', text: 'Taille d’origine' });
    reset.addEventListener('click', function () { rows.forEach(function (r) { D.set(r.key, null); r.fmt.forEach(function (x) { D.set(x.key, null); }); }); });
    var box = U.el('div', { class: 'cvs-headsize', role: 'group', 'aria-label': 'Taille de l’en-tête' }, [
      U.el('div', { class: 'cvs-hs-head' }, [U.el('span', { class: 'cvs-hs-title', text: 'Taille de l’en-tête' }), reset]),
    ].concat(rows.map(function (r) { return r.el; })));
    zone.parentNode.insertBefore(box, zone.nextSibling);
    function update() {
      var any = false;
      rows.forEach(function (r) {
        var v = D.value(r.key) || 1; if (Math.abs(v - 1) > 0.001) { any = true; } r.input.value = String(v); r.out.textContent = Math.round(v * 100) + ' %';
        r.fmt.forEach(function (x) { var on = !!D.value(x.key); if (on) { any = true; } x.el.classList.toggle('is-on', on); x.el.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      });
      reset.hidden = !any;
      box.querySelector('.cvs-hs-title').textContent = 'Taille et style de l’en-tête';
    }
    update();
    return { update: update };
  })();
  if (formHead) { ['design:changed', 'template:changed', 'history:changed'].forEach(function (ev) { Studio.bus.on(ev, formHead.update); }); }

  // Garde le panneau ouvert synchronisé avec l'état (annuler/refaire, changement de modèle…).
  function refresh() { if (current && current.update) { current.update(); } }
  Studio.bus.on('design:changed', refresh);
  Studio.bus.on('template:changed', refresh);
  Studio.bus.on('history:changed', refresh);

  // Les modèles non branchés au design ne proposent ni couleurs ni réglages : les boutons sont grisés.
  function syncAvailability() {
    var t = (Studio.boot.templates || []).filter(function (x) { return x.id === Studio.form.getTemplateId(); })[0];
    var supported = !t || t.studio !== false;
    ['font', 'spacing', 'layout', 'colors'].forEach(function (n) {
      var b = U.$('[data-studio="' + n + '"]', bar);
      if (b) { b.disabled = !supported; b.title = supported ? b.getAttribute('data-title') || b.title : 'Ce modèle ne se personnalise pas'; }
    });
  }
  buttons().forEach(function (b) { b.setAttribute('data-title', b.title || ''); });
  Studio.bus.on('template:changed', syncAvailability);
  syncAvailability();

  return { open: function (n) { var b = U.$('[data-studio="' + n + '"]', bar); if (b && BUILDERS[n]) { if (openName !== n) { open(n, b); } } }, close: close, current: function () { return openName; } };
});
