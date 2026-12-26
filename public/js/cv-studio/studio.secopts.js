/**
 * CV STUDIO — module « secopts » : styles et options des sections (menu ⋮) + état des sections ajoutées
 * ─────────────────────────────────────────────────────────────────────────────
 * Ce module est la SOURCE UNIQUE, côté navigateur, de tout ce que le serveur sait rendre en plus des titres et de
 * l'ordre (voir app/Support/Cv/CvSections.php — les deux listes blanches doivent rester identiques) :
 *
 *   opts      { clé de section : { style, side, group, logos, size, align } }   menu ⋮ « Style de section » / « Alignement » / « Options de mise en page »
 *   name_in   'title' | 'info' | 'both'                                      Informations personnelles : où afficher le nom
 *   info_style 'icons' | 'labels' | 'text'                                   Informations personnelles : style de la liste
 *   added     ['cours', 'stages', …, 'custom1']                              sections ajoutées (boutons « + » sous le formulaire)
 *   extras    { clé ajoutée : données }                                      contenu de ces sections (géré par studio.extras.js)
 *   breaks    { clé de section : [index d'entrée avant laquelle couper] }    sauts de page ENTRE les entrées
 *   page_before [clés]                                                       saut de page AVANT la section (toutes, sauf « Informations personnelles »)
 *   place     { clé de section : clé de la section qui la PRÉCÈDE ('' = tout en haut) }   emplacement exact (fenêtre « Emplacement », studio.placement.js)
 *
 * Cet état est envoyé avec `section_config` (collectCvSectionConfig() de la vue appelle toConfig()) : il part donc avec
 * l'aperçu en direct et avec l'enregistrement, et il est annulable/rétablissable (Studio.form.restore → restore()).
 * Le serveur re-valide TOUT (liste blanche, longueurs, images) : rien de ce qui est construit ici n'est « de confiance ».
 *
 * Le menu ⋮ reproduit celui du site de référence : actions (formulaire seulement), « STYLE DE SECTION » avec ✓ à gauche
 * de l'option active, « OPTIONS DE MISE EN PAGE » avec interrupteurs bleus. Il s'ouvre depuis le ⋮ de l'accordéon
 * (mode « form ») ou depuis le ⋮ de la section survolée dans l'aperçu (mode « preview », sans les actions).
 *
 * « Classique » (ou « Complet » pour les références) = le rendu d'origine du modèle choisi : il n'est jamais réécrit.
 *
 * API (Studio.secopts) : openMenu(clé, ancre, mode)  closeMenu()  toConfig()  restore(config)  get(clé)
 *   set(clé, {style|side|group|logos|size|align})  setInfo({name_in|info_style})  isSide(clé)  canSide(clé)
 *   added()  has(clé)  addSection(clé)  removeSection(clé)  extra(clé)  setExtra(clé, données)  label(clé)
 *   breaks(clé)  addBreak(clé, index)  moveBreak(clé, de, vers)  removeBreak(clé, index)
 *   pageBefore(clé)  setPageBefore(clé, oui)  placeOf(clé)  setPlace(clé, après | null)  layoutInfo()  nativeColOf(clé)
 * Options communes à toutes les sections sauf Informations personnelles : hide (masquer), keep (ne pas couper entre deux pages).
 * Émet : form:changed { source: 'secopts' }, secopts:changed { key }
 */
PHCvStudio.define('secopts', function (Studio) {
  'use strict';
  var U = Studio.util;

  /* ───────────────────────────── catalogue (libellés du site de référence) ───────────────────────────── */
  var ENTRY = [['classic', 'Classique'], ['date_first', 'Date en premier'], ['timeline', 'Chronologie'], ['cards', 'Cartes']];
  var SKILL = [['classic', 'Classique'], ['five', 'Cinq points'], ['ten', 'Dix points'], ['bar', 'Barre de progression'],
               ['list', 'Liste'], ['text', 'Texte'], ['slider', 'Curseur'], ['ring', 'Anneau'], ['tags', 'Étiquettes']];
  var PLAIN = [['classic', 'Classique'], ['list', 'Liste'], ['text', 'Texte'], ['tags', 'Étiquettes']];
  var REFS = [['full', 'Complet'], ['compact', 'Compact'], ['quotes', 'Citations'], ['vline', 'Ligne verticale']];
  var SIZES = [['s', 'S'], ['m', 'M'], ['l', 'L']];
  /** Alignement du contenu d'une rubrique AJOUTÉE (signature, stages, bas de page…) : « left » = rendu d'origine. */
  var ALIGNS = [['left', 'Aligné à gauche'], ['center', 'Centré'], ['right', 'Aligné à droite']];
  var NAME_IN = [['title', 'Titre'], ['info', 'Informations personnelles'], ['both', 'Les deux']];
  var INFO_STYLE = [['icons', 'Icônes'], ['labels', 'Libellés'], ['text', 'Texte']];
  var SIDE = ['side', 'Section dans la barre latérale'];
  /* Interrupteurs communs (toutes les sections sauf « Informations personnelles »). `pagebefore` est stocké à part (page_before). */
  var PAGE_BEFORE = ['pagebefore', 'Saut de page avant la section'];
  var KEEP = ['keep', 'Garder la section sur une seule page'];
  var HIDE = ['hide', 'Masquer la section'];
  var COMMON = [PAGE_BEFORE, KEEP, HIDE];

  /** clé de section → { label, styles, opts, size, info, breakable }. Les clés custom1…6 partagent « custom ». */
  var CAT = {
    identite: { label: 'Informations personnelles', info: true },
    profil: { label: 'Profil', opts: [SIDE].concat(COMMON) },
    experiences: { label: 'Expérience professionnelle', styles: ENTRY, breakable: true,
      opts: [SIDE, ['group', 'Regrouper par employeur'], ['logos', 'Afficher les logos des employeurs']].concat(COMMON) },
    formations: { label: 'Formation', styles: ENTRY, breakable: true,
      opts: [SIDE, ['group', 'Regrouper par établissement'], ['logos', 'Afficher les logos des établissements']].concat(COMMON) },
    certifications: { label: 'Certificats', styles: ENTRY, opts: [SIDE].concat(COMMON), breakable: true },
    competences: { label: 'Compétences', styles: SKILL, opts: [SIDE].concat(COMMON), breakable: true },
    competences_det: { label: 'Compétences', styles: SKILL, opts: [SIDE].concat(COMMON), breakable: true },
    logiciels: { label: 'Logiciels', styles: SKILL, opts: [SIDE].concat(COMMON), breakable: true },
    langues: { label: 'Langues', styles: SKILL, opts: [SIDE].concat(COMMON), breakable: true },
    interets: { label: 'Centres d’intérêt', styles: PLAIN, opts: [SIDE].concat(COMMON) },
    references: { label: 'Références', styles: REFS, opts: [SIDE].concat(COMMON), breakable: true },
    cours: { align: true, label: 'Cours', styles: ENTRY, opts: [SIDE].concat(COMMON), breakable: true },
    stages: { align: true, label: 'Stages', styles: ENTRY, opts: [SIDE].concat(COMMON), breakable: true },
    activites: { align: true, label: 'Activités extra-professionnelles', styles: ENTRY, breakable: true,
      opts: [SIDE, ['group', 'Regrouper par sous-titre']].concat(COMMON) },
    qualites: { align: true, label: 'Qualités', opts: [SIDE].concat(COMMON) },
    realisations: { align: true, label: 'Réalisations', opts: [SIDE].concat(COMMON) },
    signature: { align: true, label: 'Signature', size: true, opts: [SIDE].concat(COMMON) },
    pied: { align: true, label: 'Bas de page', opts: [SIDE].concat(COMMON) },
    custom: { align: true, label: 'Rubrique personnalisée', opts: [SIDE].concat(COMMON) },
  };
  var SIDE_COLS = ['side', 'left'], MAIN_COLS = ['main', 'right'];
  var CUSTOM_RE = /^custom[1-9]$/;

  function base(key) { return CUSTOM_RE.test(key) ? 'custom' : key; }
  function known(key) { return typeof key === 'string' && Object.prototype.hasOwnProperty.call(CAT, base(key)); }
  function isExtra(key) { return known(key) && ['cours', 'stages', 'activites', 'qualites', 'realisations', 'signature', 'pied'].indexOf(key) >= 0 || CUSTOM_RE.test(key); }

  /* ───────────────────────────────────────────── état ───────────────────────────────────────────── */
  var st = blank();
  function blank() { return { opts: {}, name_in: null, info_style: null, added: [], extras: {}, breaks: {}, pageBefore: [], place: {} }; }

  /** Reprend une configuration (déjà validée par le serveur, mais on re-filtre : liste blanche locale). */
  function hydrate(raw) {
    var n = blank();
    raw = raw && typeof raw === 'object' ? raw : {};
    if (Array.isArray(raw.added)) {
      raw.added.forEach(function (k) { if (isExtra(k) && n.added.indexOf(k) < 0) { n.added.push(k); } });
    }
    var rx = raw.extras && typeof raw.extras === 'object' ? raw.extras : {};
    n.added.forEach(function (k) { n.extras[k] = rx[k] && typeof rx[k] === 'object' ? U.clone(rx[k]) : {}; });
    var ro = raw.opts && typeof raw.opts === 'object' ? raw.opts : {};
    Object.keys(ro).forEach(function (k) {
      if (!known(k) || !ro[k] || typeof ro[k] !== 'object') { return; }
      if (isExtra(k) && n.added.indexOf(k) < 0) { return; }
      var o = {}, src = ro[k], b = CAT[base(k)];
      if (typeof src.style === 'string' && styleIds(b).indexOf(src.style) > 0) { o.style = src.style; }
      if (typeof src.side === 'boolean') { o.side = src.side; }
      if (src.group) { o.group = true; }
      if (src.logos) { o.logos = true; }
      if (k !== 'identite') { if (src.hide) { o.hide = true; } if (src.keep) { o.keep = true; } }
      if (b.size && ['s', 'l'].indexOf(src.size) >= 0) { o.size = src.size; }
      if (b.align && ['center', 'right'].indexOf(src.align) >= 0) { o.align = src.align; }
      if (Object.keys(o).length) { n.opts[k] = o; }
    });
    if (['title', 'info'].indexOf(raw.name_in) >= 0) { n.name_in = raw.name_in; }
    if (['labels', 'text'].indexOf(raw.info_style) >= 0) { n.info_style = raw.info_style; }
    var rb = raw.breaks && typeof raw.breaks === 'object' ? raw.breaks : {};
    Object.keys(rb).forEach(function (k) {
      if (!known(k) || !Array.isArray(rb[k])) { return; }
      var l = rb[k].map(function (i) { return parseInt(i, 10); }).filter(function (i) { return i >= 0 && i < 100; });
      if (l.length) { n.breaks[k] = l.filter(function (v, i) { return l.indexOf(v) === i; }).sort(function (a, b2) { return a - b2; }); }
    });
    if (Array.isArray(raw.page_before)) {
      raw.page_before.forEach(function (k) { if (known(k) && k !== 'identite' && n.pageBefore.indexOf(k) < 0 && (!isExtra(k) || n.added.indexOf(k) >= 0)) { n.pageBefore.push(k); } });
    }
    var rp = raw.place && typeof raw.place === 'object' && !Array.isArray(raw.place) ? raw.place : {};
    Object.keys(rp).forEach(function (k) {
      var a = rp[k];
      if (!known(k) || k === 'identite' || (isExtra(k) && n.added.indexOf(k) < 0)) { return; }
      if (a === '' || (typeof a === 'string' && a !== k && known(a) && a !== 'identite')) { n.place[k] = a; }
    });
    return n;
  }
  function styleIds(b) { return (b.styles || []).map(function (s) { return s[0]; }); }

  // État de départ : celui enregistré (fourni par la vue). Sans module, la vue renvoie ces mêmes valeurs telles quelles.
  st = hydrate(window.cvsExtSaved);

  /* ───────────────────────────── disposition du modèle (colonnes) ───────────────────────────── */
  function layout() { try { return typeof window.cvsLayout === 'function' ? window.cvsLayout() : null; } catch (e) { return null; } }
  function nativeCol(key) {
    var l = layout() || [];
    for (var i = 0; i < l.length; i++) { if (l[i].key === key) { return l[i].col; } }
    return null;
  }
  function cols() {
    var out = [];
    (layout() || []).forEach(function (s) { if (out.indexOf(s.col) < 0) { out.push(s.col); } });
    return out;
  }
  function has(list) { return cols().some(function (c) { return list.indexOf(c) >= 0; }); }

  /** Le modèle permet-il de déplacer cette section vers / depuis la barre latérale ? */
  function canSide(key) {
    if (!layout() || !has(SIDE_COLS)) { return false; }
    var nat = nativeCol(key);
    if (nat === null) { return isExtra(key); }
    return MAIN_COLS.indexOf(nat) >= 0 || has(MAIN_COLS);
  }
  function defaultSide(key) { var nat = nativeCol(key); return nat !== null && SIDE_COLS.indexOf(nat) >= 0; }
  /** Section d'un bandeau (profil du modèle Rouge, centres d'intérêt du modèle Navy) : ni colonne principale, ni barre latérale. */
  function isBand(key) { var nat = nativeCol(key); return nat !== null && SIDE_COLS.indexOf(nat) < 0 && MAIN_COLS.indexOf(nat) < 0; }
  /** Colonne choisie par l'utilisateur : true (latérale), false (principale) ou null (place d'origine). */
  function sideChoice(key) { var o = st.opts[key]; return o && typeof o.side === 'boolean' ? o.side : null; }
  function isSide(key) { var o = st.opts[key]; return o && typeof o.side === 'boolean' ? o.side : defaultSide(key); }

  /* ───────────────────────────────────── lecture / écriture ───────────────────────────────────── */
  function changed(key) {
    Studio.bus.emit('secopts:changed', { key: key || null });
    Studio.bus.emit('form:changed', { source: 'secopts' });
  }
  function prune(key) { if (st.opts[key] && !Object.keys(st.opts[key]).length) { delete st.opts[key]; } }

  function get(key) {
    var o = st.opts[key] || {}, b = CAT[base(key)] || {};
    return {
      style: o.style || (b.styles ? b.styles[0][0] : null),
      side: isSide(key), group: !!o.group, logos: !!o.logos, size: o.size || 'm', align: o.align || 'left',
      hide: !!o.hide, keep: !!o.keep, pagebefore: st.pageBefore.indexOf(key) >= 0,
    };
  }

  /** Change une option d'une section. `patch` : { style } | { side } | { group } | { logos } | { size } | { align } | { hide } | { keep } | { pagebefore } */
  function set(key, patch) {
    if (!known(key) || !patch) { return; }
    var b = CAT[base(key)], o = st.opts[key] = st.opts[key] || {};
    if ('style' in patch) {
      var ids = styleIds(b);
      if (ids.indexOf(patch.style) < 0) { return; }
      if (patch.style === ids[0]) { delete o.style; } else { o.style = patch.style; }
    }
    if ('side' in patch && canSide(key)) {
      if (patch.side === null || (!isBand(key) && !!patch.side === defaultSide(key))) { delete o.side; } else { o.side = !!patch.side; }
    }
    ['group', 'logos'].forEach(function (n) { if (n in patch) { if (patch[n]) { o[n] = true; } else { delete o[n]; } } });
    if (key !== 'identite') {
      ['hide', 'keep'].forEach(function (n) { if (n in patch) { if (patch[n]) { o[n] = true; } else { delete o[n]; } } });
      if ('pagebefore' in patch) { setPageBefore(key, !!patch.pagebefore, true); }
    }
    if ('size' in patch && b.size && ['s', 'm', 'l'].indexOf(patch.size) >= 0) {
      if (patch.size === 'm') { delete o.size; } else { o.size = patch.size; }
    }
    if ('align' in patch && b.align && ALIGNS.some(function (a) { return a[0] === patch.align; })) {
      if (patch.align === 'left') { delete o.align; } else { o.align = patch.align; }
    }
    prune(key);
    changed(key);
  }

  function setInfo(patch) {
    if (patch && 'name_in' in patch && ['title', 'info', 'both'].indexOf(patch.name_in) >= 0) { st.name_in = patch.name_in === 'both' ? null : patch.name_in; }
    if (patch && 'info_style' in patch && ['icons', 'labels', 'text'].indexOf(patch.info_style) >= 0) { st.info_style = patch.info_style === 'icons' ? null : patch.info_style; }
    changed('identite');
  }

  /* ───────────────────────────────────────── sections ajoutées ───────────────────────────────────────── */
  function addSection(key) {
    if (!isExtra(key) || st.added.indexOf(key) >= 0) { return false; }
    if (CUSTOM_RE.test(key) && st.added.filter(function (k) { return CUSTOM_RE.test(k); }).length >= 6) { return false; }
    st.added.push(key);
    st.extras[key] = st.extras[key] || {};
    changed(key);
    return true;
  }
  function removeSection(key) {
    var i = st.added.indexOf(key);
    if (i < 0) { return; }
    st.added.splice(i, 1);
    delete st.extras[key]; delete st.opts[key]; delete st.breaks[key]; delete st.place[key];
    st.pageBefore = st.pageBefore.filter(function (k) { return k !== key; });
    Object.keys(st.place).forEach(function (k) { if (st.place[k] === key) { delete st.place[k]; } });   // une ancre retirée : retour à la place naturelle
    changed(key);
  }
  /** Monte (-1) / descend (+1) une section ajoutée parmi les sections ajoutées. */
  function moveAdded(key, dir) {
    var i = st.added.indexOf(key), j = i + (dir < 0 ? -1 : 1);
    if (i < 0 || j < 0 || j >= st.added.length) { return false; }
    var t = st.added[i]; st.added[i] = st.added[j]; st.added[j] = t;
    changed(key);
    return true;
  }
  function extra(key) { return st.extras[key] || null; }
  /** Remplace les données d'une section ajoutée (le serveur re-nettoie tout). */
  function setExtra(key, data, silent) {
    if (st.added.indexOf(key) < 0) { return; }
    st.extras[key] = data && typeof data === 'object' ? data : {};
    if (!silent) { changed(key); }
  }
  /** Prochaine rubrique personnalisée libre (custom1…custom6) ou null. */
  function nextCustom() {
    for (var i = 1; i <= 6; i++) { if (st.added.indexOf('custom' + i) < 0) { return 'custom' + i; } }
    return null;
  }

  /* ─────────────────────────── saut de page avant la section · emplacement exact ─────────────────────────── */
  function pageBefore(key) { return st.pageBefore.indexOf(key) >= 0; }
  function setPageBefore(key, on, silent) {
    if (!known(key) || key === 'identite') { return; }
    var i = st.pageBefore.indexOf(key);
    if (on && i < 0) { st.pageBefore.push(key); } else if (!on && i >= 0) { st.pageBefore.splice(i, 1); } else { return; }
    if (!silent) { changed(key); }
  }
  /** Section qui précède `key` ('' = tout en haut), ou null = emplacement naturel du modèle. */
  function placeOf(key) { return Object.prototype.hasOwnProperty.call(st.place, key) ? st.place[key] : null; }
  /** Fixe (ou, avec null, efface) l'emplacement de `key`. La colonne se règle avec set(key, { side }). */
  function setPlace(key, after, silent) {
    if (!known(key) || key === 'identite') { return; }
    if (after === null) { delete st.place[key]; }
    else if (after === '' || (typeof after === 'string' && after !== key && known(after) && after !== 'identite')) { st.place[key] = after; }
    else { return; }
    if (!silent) { changed(key); }
  }

  /* ───────────────────────────────────────── sauts de page ───────────────────────────────────────── */
  function breaks(key) { return (st.breaks[key] || []).slice(); }
  function addBreak(key, index) {
    if (!known(key)) { return; }
    var l = st.breaks[key] = st.breaks[key] || [];
    index = Math.max(0, Math.min(99, parseInt(index, 10) || 0));
    if (l.indexOf(index) < 0) { l.push(index); l.sort(function (a, b) { return a - b; }); }
    changed(key);
  }
  function removeBreak(key, index) {
    var l = st.breaks[key] || [], i = l.indexOf(index);
    if (i < 0) { return; }
    l.splice(i, 1);
    if (!l.length) { delete st.breaks[key]; }
    changed(key);
  }
  function moveBreak(key, from, to) {
    var l = st.breaks[key] || [], i = l.indexOf(from);
    if (i < 0 || to < 0 || to > 99 || l.indexOf(to) >= 0) { return; }
    l[i] = to; l.sort(function (a, b) { return a - b; });
    changed(key);
  }
  function entryCount(key) {
    if (isExtra(key)) { var ex = st.extras[key]; return ex && Array.isArray(ex.items) ? ex.items.length : 0; }
    return Studio.sections && Studio.sections.count ? Studio.sections.count(key) : 0;
  }

  /* ───────────────────────────────────── envoi / restauration ───────────────────────────────────── */
  /** Écarts à envoyer avec section_config (même forme que celle que le serveur conserve). */
  function toConfig() {
    var out = {}, opts = {};
    Object.keys(st.opts).forEach(function (k) {
      if (isExtra(k) && st.added.indexOf(k) < 0) { return; }
      var o = st.opts[k], c = {};
      ['style', 'side', 'group', 'logos', 'size', 'align', 'hide', 'keep'].forEach(function (n) { if (o[n] !== undefined) { c[n] = o[n]; } });
      if (Object.keys(c).length) { opts[k] = c; }
    });
    if (Object.keys(opts).length) { out.opts = opts; }
    if (st.name_in) { out.name_in = st.name_in; }
    if (st.info_style) { out.info_style = st.info_style; }
    if (st.added.length) {
      out.added = st.added.slice();
      out.extras = {};
      st.added.forEach(function (k) { out.extras[k] = U.clone(st.extras[k] || {}); });
    }
    var br = {};
    Object.keys(st.breaks).forEach(function (k) {
      if (isExtra(k) && st.added.indexOf(k) < 0) { return; }
      var n = entryCount(k);
      var l = st.breaks[k].filter(function (i) { return i <= n; });      // une entrée supprimée ne laisse pas de coupure fantôme
      if (l.length) { br[k] = l; }
    });
    if (Object.keys(br).length) { out.breaks = br; }
    var live = function (k) { return !isExtra(k) || st.added.indexOf(k) >= 0; };
    var pb = st.pageBefore.filter(live);
    if (pb.length) { out.page_before = pb; }
    var pl = {};
    Object.keys(st.place).forEach(function (k) { if (live(k) && (st.place[k] === '' || live(st.place[k]))) { pl[k] = st.place[k]; } });
    if (Object.keys(pl).length) { out.place = pl; }
    return out;
  }
  function restore(cfg) { st = hydrate(cfg); Studio.bus.emit('secopts:restored', {}); }

  /* ═══════════════════════════════════════════════ menu ⋮ ═══════════════════════════════════════════════ */
  var ICON = {
    check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    tag: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.6 13.4l-7.2 7.2a2 2 0 01-2.8 0L3 13V3h10l7.6 7.6a2 2 0 010 2.8z"/><circle cx="7.5" cy="7.5" r="1.3"/></svg>',
    page: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8V4h9l4 4v4"/><path d="M6 16v4h12v-4"/><line x1="2" y1="12" x2="22" y2="12" stroke-dasharray="3 2"/></svg>',
    move: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="5 9 2 12 5 15"/><polyline points="9 5 12 2 15 5"/><polyline points="15 19 12 22 9 19"/><polyline points="19 9 22 12 19 15"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="12" y1="2" x2="12" y2="22"/></svg>',
    eraser: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 20H9l-5.3-5.3a2 2 0 010-2.8l8.2-8.2a2 2 0 012.8 0l5.3 5.3a2 2 0 010 2.8L11 20"/><line x1="7" y1="9" x2="15" y2="17"/></svg>',
  };

  var menu = null, menuKey = null, menuAnchorBtn = null;

  function closeMenu() {
    if (menu && menu.parentNode) { menu.parentNode.removeChild(menu); }
    if (menuAnchorBtn) { menuAnchorBtn.classList.remove('is-open'); menuAnchorBtn.setAttribute('aria-expanded', 'false'); }
    menu = null; menuKey = null; menuAnchorBtn = null;
    document.removeEventListener('mousedown', onOutside, true);
    document.removeEventListener('keydown', onKey, true);
    window.removeEventListener('resize', closeMenu);
    Studio.bus.emit('secopts:menu', { key: null });
  }
  function onOutside(e) {
    if (menu && !menu.contains(e.target) && !(menuAnchorBtn && menuAnchorBtn.contains(e.target))) { closeMenu(); }
  }
  /* Appui dans l'aperçu (autre document) : même effet qu'un clic en dehors du menu. */
  Studio.bus.on('ui:dismiss', function () { if (menu) { closeMenu(); } });
  function onKey(e) {
    if (!menu) { return; }
    if (e.key === 'Escape') { e.preventDefault(); var b = menuAnchorBtn; closeMenu(); if (b && b.focus) { b.focus(); } return; }
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      var items = U.$$('.cvm-item:not(:disabled)', menu), i = items.indexOf(document.activeElement);
      e.preventDefault();
      if (!items.length) { return; }
      items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length].focus();
    }
  }

  function group(title) { return U.el('div', { class: 'cvm-group', role: 'presentation', text: title }); }
  function sep() { return U.el('div', { class: 'cvm-sep', role: 'separator' }); }

  /** Option exclusive (style, taille…) : ✓ à gauche de l'option active. */
  function radioItem(label, on, onClick) {
    var b = U.el('button', { type: 'button', class: 'cvm-item cvm-radio' + (on ? ' is-on' : ''), role: 'menuitemradio', 'aria-checked': on ? 'true' : 'false' }, [
      U.el('span', { class: 'cvm-ico', html: on ? ICON.check : '' }), U.el('span', { class: 'cvm-lbl', text: label }),
    ]);
    b.addEventListener('click', onClick);
    return b;
  }
  /** Option à bascule : interrupteur à gauche (gris = non, bleu = oui). */
  function switchItem(label, on, onClick, disabled) {
    var b = U.el('button', { type: 'button', class: 'cvm-item cvm-switch' + (on ? ' is-on' : ''), role: 'menuitemcheckbox', 'aria-checked': on ? 'true' : 'false' }, [
      U.el('span', { class: 'cvm-sw', 'aria-hidden': 'true' }, [U.el('i')]), U.el('span', { class: 'cvm-lbl', text: label }),
    ]);
    if (disabled) { b.disabled = true; }
    b.addEventListener('click', onClick);
    return b;
  }
  function actionItem(icon, label, onClick, danger) {
    var b = U.el('button', { type: 'button', class: 'cvm-item cvm-action' + (danger ? ' is-danger' : ''), role: 'menuitem' }, [
      U.el('span', { class: 'cvm-ico', html: icon }), U.el('span', { class: 'cvm-lbl', text: label }),
    ]);
    b.addEventListener('click', onClick);
    return b;
  }

  /** Construit le contenu du menu (reconstruit après chaque choix pour refléter ✓ et interrupteurs). */
  function fill(key, mode) {
    menu.textContent = '';
    var b = CAT[base(key)], acts = mode === 'form' ? formActions(key) : [];

    if (acts.length) {
      acts.forEach(function (a) { menu.appendChild(actionItem(a.icon, a.label, function () { closeMenu(); a.run(); }, a.danger)); });
      menu.appendChild(sep());
    }

    var any = false;
    if (b.info) {
      any = true;
      menu.appendChild(group('Afficher le nom dans'));
      NAME_IN.forEach(function (o) {
        menu.appendChild(radioItem(o[1], (st.name_in || 'both') === o[0], function () { setInfo({ name_in: o[0] }); fill(key, mode); }));
      });
      menu.appendChild(sep());
      menu.appendChild(group('Style de section'));
      INFO_STYLE.forEach(function (o) {
        menu.appendChild(radioItem(o[1], (st.info_style || 'icons') === o[0], function () { setInfo({ info_style: o[0] }); fill(key, mode); }));
      });
      // Taille de l'en-tête (D-051) : les trois curseurs de D-049, aussi ici, dans le formulaire (même réglage que le menu « Aa » de l'aperçu)
      var D = Studio.design, hs = ((Studio.boot && Studio.boot.options) || {}).headerSizes || {};
      if (D && typeof D.set === 'function') {
        menu.appendChild(sep());
        menu.appendChild(group('Taille de l’en-tête'));
        [['size_name', 'name', 'Nom et prénom'], ['size_title', 'title', 'Titre du poste'], ['size_contact', 'contact', 'Coordonnées']].forEach(function (h) {
          var lim = hs[h[1]] || { min: 0.7, max: 2, step: 0.05 };
          var v0 = D.value(h[0]) || 1;
          var input = U.el('input', { type: 'range', class: 'cvm-range-in', min: String(lim.min), max: String(lim.max), step: String(lim.step), value: String(v0), 'aria-label': h[2] });
          var out = U.el('span', { class: 'cvm-range-out', text: Math.round(v0 * 100) + ' %' });
          input.addEventListener('input', function () { var v = parseFloat(input.value); out.textContent = Math.round(v * 100) + ' %'; D.set(h[0], Math.abs(v - 1) < 0.001 ? null : v); });
          input.addEventListener('click', function (e) { e.stopPropagation(); });
          menu.appendChild(U.el('div', { class: 'cvm-range' }, [U.el('span', { class: 'cvm-range-lbl', text: h[2] }), U.el('div', { class: 'cvm-range-row' }, [input, out])]));
        });
      }
    }
    if (b.styles) {
      any = true;
      menu.appendChild(group('Style de section'));
      var cur = get(key).style;
      b.styles.forEach(function (s) {
        menu.appendChild(radioItem(s[1], cur === s[0], function () { set(key, { style: s[0] }); fill(key, mode); }));
      });
    }
    if (b.size) {
      any = true;
      menu.appendChild(group('Taille de la signature'));
      var sz = get(key).size;
      SIZES.forEach(function (s) { menu.appendChild(radioItem(s[1], sz === s[0], function () { set(key, { size: s[0] }); fill(key, mode); })); });
    }
    if (b.align) {
      any = true;
      if (b.styles || b.size) { menu.appendChild(sep()); }
      menu.appendChild(group('Alignement'));
      var al = get(key).align;
      ALIGNS.forEach(function (a) { menu.appendChild(radioItem(a[1], al === a[0], function () { set(key, { align: a[0] }); fill(key, mode); })); });
    }
    var opts = (b.opts || []).filter(function (o) { return o[0] !== 'side' || canSide(key); });
    if (opts.length) {
      if (any) { menu.appendChild(sep()); }
      menu.appendChild(group('Options de mise en page'));
      if (Studio.placement && Studio.placement.available(key)) {      // fenêtre « Emplacement » (studio.placement.js)
        menu.appendChild(actionItem(ICON.move, 'Emplacement…', function () { closeMenu(); Studio.placement.open(key); }));
      }
      var g = get(key);
      opts.forEach(function (o) {
        menu.appendChild(switchItem(o[1], !!g[o[0]], function () { var p = {}; p[o[0]] = !g[o[0]]; set(key, p); fill(key, mode); }));
      });
    }
  }

  /** Actions du ⋮ du FORMULAIRE : renommer, saut de page, effacer (seulement celles qui s'appliquent à la section). */
  function formActions(key) {
    var out = [], S = Studio.sections, X = Studio.extras;
    if (key !== 'identite') {
      out.push({ icon: ICON.tag, label: 'Renommer la rubrique', run: function () {
        if (X && X.rename && isExtra(key)) { X.rename(key); } else if (S && S.rename) { S.rename(key); }
      } });
    }
    if (CAT[base(key)].breakable || (isExtra(key) && CAT[base(key)].styles)) {
      out.push({ icon: ICON.page, label: 'Insérer un saut de page', run: function () {
        var n = entryCount(key);
        if (n < 1) { U.toast('Ajoutez d’abord une entrée : le saut de page se place après une entrée.', 'error'); return; }
        // Comme cv.fr : APRÈS la dernière entrée par défaut (la suite du CV commence sur une nouvelle page) ;
        // les flèches de la ligne « Saut de page » le déplacent ensuite entre les entrées.
        var free = -1;
        for (var i = n; i >= 0; i--) { if (st.breaks[key] == null || st.breaks[key].indexOf(i) < 0) { free = i; break; } }
        if (free < 0) { U.toast('Chaque position a déjà un saut de page.', 'error'); return; }
        addBreak(key, free);
        if (S && S.open) { S.open(key); }
      } });
    }
    if (key !== 'identite') {
      out.push({ icon: ICON.eraser, label: 'Effacer le contenu', run: function () {
        var done = (X && X.clear && isExtra(key)) ? X.clear(key) : (S && S.clear ? S.clear(key) : false);
        if (done) { U.toast('Contenu effacé. Ctrl+Z pour annuler.', 'success'); }
      } });
    }
    if (isExtra(key)) {        // une rubrique ajoutée peut être retirée : son bouton « + » réapparaît sous le formulaire
      out.push({ icon: ICON.eraser, label: 'Supprimer la rubrique', danger: true, run: function () { removeSection(key); U.toast('Rubrique supprimée. Ctrl+Z pour annuler.', 'success'); } });
    }
    return out;
  }

  /**
   * Ouvre le menu d'une section.
   * @param {string} key    clé de section (liste blanche : CAT)
   * @param {{left:number,top:number,right:number,bottom:number}} anchor  rectangle du bouton ⋮ (px de la fenêtre)
   * @param {'form'|'preview'} mode
   * @param {Element=} btn  bouton ⋮ (reçoit « is-open »)
   */
  function openMenu(key, anchor, mode, btn) {
    if (!known(key)) { return; }
    if (menu && menuKey === key + '|' + mode) { closeMenu(); return; }      // second clic sur le même ⋮ : referme
    closeMenu();
    menuKey = key + '|' + mode;
    menu = U.el('div', { class: 'cvm cvm-' + mode, role: 'menu', 'aria-label': 'Options de la section' });
    fill(key, mode);
    document.body.appendChild(menu);
    if (btn) { menuAnchorBtn = btn; btn.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true'); }

    var vw = window.innerWidth, vh = window.innerHeight, w = menu.offsetWidth, h = menu.offsetHeight;
    var left = mode === 'form' ? anchor.left : anchor.right - w;
    left = Math.max(8, Math.min(left, vw - w - 8));
    var top = anchor.bottom + 6;
    if (top + h > vh - 8) {
      var above = anchor.top - 6 - h;
      if (above >= 8) { top = above; } else { top = Math.max(8, vh - h - 8); menu.style.maxHeight = (vh - 16) + 'px'; }
    }
    menu.style.left = left + 'px'; menu.style.top = top + 'px';
    document.addEventListener('mousedown', onOutside, true);
    document.addEventListener('keydown', onKey, true);
    window.addEventListener('resize', closeMenu);
    var first = menu.querySelector('.cvm-item:not(:disabled)');
    if (first && first.focus) { first.focus({ preventScroll: true }); }
    Studio.bus.emit('secopts:menu', { key: key });
  }

  /** Ligne « Saut de page » (libellé gris + trait + flèches + corbeille) — utilisée par le formulaire et les sections ajoutées. */
  function breakRow(key, index, count) {
    var row = U.el('div', { class: 'cvs-break-row', role: 'group', 'aria-label': 'Saut de page' });
    var up = U.el('button', { type: 'button', class: 'cvs-break-btn', title: 'Monter le saut de page', 'aria-label': 'Monter le saut de page', text: '↑' });
    var down = U.el('button', { type: 'button', class: 'cvs-break-btn', title: 'Descendre le saut de page', 'aria-label': 'Descendre le saut de page', text: '↓' });
    var del = U.el('button', { type: 'button', class: 'cvs-break-btn cvs-break-del', title: 'Supprimer le saut de page', 'aria-label': 'Supprimer le saut de page',
      html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>' });
    up.disabled = index <= 0; down.disabled = index >= count;
    up.addEventListener('click', function () { moveBreak(key, index, index - 1); });
    down.addEventListener('click', function () { moveBreak(key, index, index + 1); });
    del.addEventListener('click', function () { removeBreak(key, index); });
    row.appendChild(U.el('span', { class: 'cvs-break-lbl', text: 'Saut de page' }));
    row.appendChild(U.el('span', { class: 'cvs-break-line' }));
    row.appendChild(up); row.appendChild(down); row.appendChild(del);
    return row;
  }

  return {
    openMenu: openMenu, closeMenu: closeMenu, toConfig: toConfig, restore: restore, get: get, set: set, setInfo: setInfo,
    isSide: isSide, canSide: canSide, sideChoice: sideChoice, added: function () { return st.added.slice(); }, has: function (k) { return st.added.indexOf(k) >= 0; },
    addSection: addSection, removeSection: removeSection, moveAdded: moveAdded, extra: extra, setExtra: setExtra, nextCustom: nextCustom,
    label: function (k) { return known(k) ? CAT[base(k)].label : ''; },
    known: known, isExtra: isExtra, catalog: CAT,
    breaks: breaks, addBreak: addBreak, moveBreak: moveBreak, removeBreak: removeBreak, breakRow: breakRow,
    pageBefore: pageBefore, setPageBefore: setPageBefore, placeOf: placeOf, setPlace: setPlace,
    nativeColOf: nativeCol, layoutInfo: function () { return { layout: layout(), cols: cols() }; }, defaultSide: defaultSide,
  };
});
