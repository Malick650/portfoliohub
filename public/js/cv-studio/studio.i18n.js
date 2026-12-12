/**
 * CV STUDIO — module « i18n » : le formulaire s'affiche dans la langue choisie pour le CV
 * ─────────────────────────────────────────────────
 * Quand la langue du CV change (menu langue de la barre du haut → réglage `lang` de Studio.design), tous les
 * textes de l'INTERFACE (titres, libellés, boutons, placeholders, info-bulles) passent dans cette langue,
 * sans recharger la page et sans toucher aux données saisies.
 *
 * Fonctionnement
 *  • Le français est la langue source : le texte français exact sert de clé (voir config/cv_studio_ui.php).
 *  • Le dictionnaire est demandé au serveur (GET urls.ui, mis en cache ici et dans sessionStorage).
 *  • On parcourt le DOM : nœuds texte + attributs placeholder / title / aria-label / alt, et on mémorise le français
 *    d'origine sur l'élément pour pouvoir revenir au français ou changer de langue sans perte.
 *  • Un MutationObserver traduit aussi ce que le JavaScript ajoute plus tard (nouvelles entrées, fenêtres, menus).
 *
 * Sécurité : le dictionnaire n'est jamais injecté en HTML — uniquement via nodeValue / setAttribute (texte brut).
 * Ce qui est saisi par l'utilisateur n'est jamais traduit : on saute <textarea>, <input>, les éditeurs de texte
 * enrichi, tout [contenteditable], les <iframe> (aperçu) et tout élément marqué data-no-i18n.
 *
 * API (Studio.i18n) : apply(code) → promesse    current()    t(texteFrançais) → texte dans la langue courante
 * Message émis une fois la langue appliquée : 'i18n:changed' { lang } (voir docs/CV_STUDIO.md §Messages).
 */
PHCvStudio.define('i18n', function (Studio) {
  'use strict';
  var U = Studio.util;
  var boot = Studio.boot;
  var urls = boot.urls || {};
  var DEFAULT = (boot.options && boot.options.defaultLanguage) || 'fr';
  var ATTRS = ['placeholder', 'title', 'aria-label', 'alt'];
  var SKIP_TAGS = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, INPUT: 1, SELECT: 0, IFRAME: 1, NOSCRIPT: 1, CODE: 1, PRE: 1 };
  /* Exemples de saisie : traduits seulement comme placeholder, jamais comme texte affiché (ce pourrait être une saisie). */
  var ATTR_ONLY = { 'Développeur Web': 1, 'Directeur Technique': 1, 'Licence en Informatique': 1 };
  var CACHE_PREFIX = 'ph_cv_ui_';

  var dict = null;               // français → traduction pour la langue courante (null = français)
  var lang = DEFAULT;
  var memo = {};                 // code → dictionnaire déjà chargé
  var orig = new WeakMap();      // nœud / élément → texte français d'origine
  var token = 0;                 // protège contre une réponse arrivée après un nouveau changement de langue

  function norm(s) { return String(s).replace(/[’‘]/g, "'").replace(/\s+/g, ' ').trim(); }

  function editable(n) {
    if (n.isContentEditable) { return true; }
    var c = n.getAttribute && n.getAttribute('contenteditable');
    return c !== null && c !== undefined && c !== 'false';
  }
  /** Le CONTENU de cet élément ne doit pas être traduit (saisie de l'utilisateur, code, aperçu…). */
  function skipped(el) {
    for (var n = el; n && n.nodeType === 1; n = n.parentNode) {
      if (SKIP_TAGS[n.tagName] || editable(n)) { return true; }
      if (n.hasAttribute('data-no-i18n') || n.classList.contains('cv-rte-editor') || n.classList.contains('cv-rte-ed')) { return true; }
    }
    return false;
  }
  /** Les ATTRIBUTS de cet élément (placeholder, title…) : un champ de saisie garde son placeholder traduisible. */
  function attrsSkipped(el) {
    if (el.hasAttribute('data-no-i18n') || el.tagName === 'SCRIPT' || el.tagName === 'STYLE') { return true; }
    return skipped(el.parentNode);
  }

  /** Texte à afficher pour un original français, ou null s'il n'y a pas de traduction. */
  function lookup(fr, attr) {
    if (!dict) { return fr; }
    var k = norm(fr);
    if (!k) { return null; }
    if (!attr && ATTR_ONLY[k]) { return null; }
    var v = dict[k];
    return typeof v === 'string' && v ? v : null;
  }

  function doText(node) {
    var parent = node.parentNode;
    if (!parent || skipped(parent)) { return; }
    var fr = orig.has(node) ? orig.get(node) : node.nodeValue;
    // Un nœud déjà traduit dont le texte a changé depuis (le JS a réécrit la valeur) devient la nouvelle source.
    if (orig.has(node) && node.__phTr !== undefined && node.nodeValue !== node.__phTr) { fr = node.nodeValue; }
    if (!norm(fr)) { return; }
    var t = lookup(fr, false);
    if (t === null) {
      if (orig.has(node)) { orig.delete(node); delete node.__phTr; }
      return;
    }
    orig.set(node, fr);
    // On garde les espaces de début / fin du nœud d'origine (mise en page).
    var lead = (fr.match(/^\s*/) || [''])[0], trail = (fr.match(/\s*$/) || [''])[0];
    var out = dict ? lead + t + trail : fr;
    if (node.nodeValue !== out) { node.nodeValue = out; }
    node.__phTr = out;
  }

  function doAttrs(el) {
    if (el.nodeType !== 1 || attrsSkipped(el)) { return; }
    for (var i = 0; i < ATTRS.length; i++) {
      var a = ATTRS[i];
      if (!el.hasAttribute(a)) { continue; }
      var store = orig.get(el) || {};
      var cur = el.getAttribute(a);
      var fr = (a in store && store['__tr_' + a] === cur) ? store[a] : cur;
      var t = lookup(fr, true);
      if (t === null) { if (a in store) { delete store[a]; delete store['__tr_' + a]; } continue; }
      store[a] = fr; store['__tr_' + a] = dict ? t : fr;
      orig.set(el, store);
      if (cur !== store['__tr_' + a]) { el.setAttribute(a, store['__tr_' + a]); }
    }
  }

  function walk(root) {
    if (!root) { return; }
    if (root.nodeType === 3) { doText(root); return; }
    if (root.nodeType !== 1) { return; }
    doAttrs(root);
    if (skipped(root)) { return; }
    var w = document.createTreeWalker(root, 1 | 4, {
      acceptNode: function (n) {
        if (n.nodeType === 1 && (n.tagName === 'SCRIPT' || n.tagName === 'STYLE' || n.tagName === 'IFRAME' || n.hasAttribute('data-no-i18n') || editable(n))) { return 2; }
        return 1;
      }
    });
    var n;
    while ((n = w.nextNode())) {
      if (n.nodeType === 3) { doText(n); } else { doAttrs(n); }
    }
  }

  /* Observateur : ce que le JavaScript ajoute / modifie après coup est traduit à son tour (regroupé par image). */
  var pending = [], scheduled = false, busy = false;
  var observer = new MutationObserver(function (list) {
    if (busy) { return; }
    list.forEach(function (m) {
      if (m.type === 'childList') { for (var i = 0; i < m.addedNodes.length; i++) { pending.push(m.addedNodes[i]); } }
      else if (m.type === 'characterData') { pending.push(m.target); }
      else if (m.type === 'attributes') { pending.push(m.target); }
    });
    if (!scheduled && pending.length) { scheduled = true; requestAnimationFrame(flush); }
  });
  function flush() {
    scheduled = false;
    var items = pending; pending = [];
    busy = true;
    try { items.forEach(function (n) { if (n.isConnected !== false) { walk(n); } }); } finally { busy = false; observer.takeRecords(); }
  }
  function observe() {
    observer.observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS });
  }

  function run() {
    busy = true;
    try { walk(document.body); } finally { busy = false; observer.takeRecords(); }
    document.documentElement.setAttribute('data-ui-lang', lang);
  }

  /* ───────────────────────────── chargement du dictionnaire ───────────────────────────── */

  function fromSession(code) {
    try { var s = sessionStorage.getItem(CACHE_PREFIX + code); return s ? JSON.parse(s) : null; } catch (e) { return null; }
  }
  function toSession(code, d) { try { sessionStorage.setItem(CACHE_PREFIX + code, JSON.stringify(d)); } catch (e) { /* stockage indisponible */ } }

  function load(code) {
    if (memo[code]) { return Promise.resolve(memo[code]); }
    var s = fromSession(code);
    if (s) { memo[code] = s; return Promise.resolve(s); }
    var url = String(urls.ui || '').replace('{lang}', encodeURIComponent(code));
    if (!url) { return Promise.reject(new Error('no url')); }
    return fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json(); })
      .then(function (r) {
        if (!r || !r.success || !r.dict || typeof r.dict !== 'object') { throw new Error('bad'); }
        var d = {};
        Object.keys(r.dict).forEach(function (k) { if (typeof r.dict[k] === 'string') { d[norm(k)] = r.dict[k]; } });
        if (!r.fallback) { memo[code] = d; toSession(code, d); }
        return d;
      });
  }

  /** Passe l'interface dans la langue `code` (le français = retour à l'original). */
  function apply(code) {
    code = code || DEFAULT;
    var my = ++token;
    if (code === DEFAULT) { dict = null; lang = code; run(); Studio.bus.emit('i18n:changed', { lang: lang }); return Promise.resolve(); }
    document.documentElement.classList.add('cv-i18n-loading');
    return load(code).then(function (d) {
      if (my !== token) { return; }
      dict = d; lang = code; run();
      Studio.bus.emit('i18n:changed', { lang: lang });   // les modules qui composent des textes (aria-label…) les recalculent
    }).catch(function () {
      if (my === token) { U.toast('La traduction du formulaire est indisponible pour le moment.', 'error'); }
    }).then(function () { if (my === token) { document.documentElement.classList.remove('cv-i18n-loading'); } });
  }

  function t(fr) { var v = lookup(fr, true); return v === null ? fr : v; }

  observe();
  Studio.bus.on('design:changed', function () {
    var code = (Studio.design && Studio.design.value('lang')) || DEFAULT;
    if (code !== lang) { apply(code); }
  });
  // Au chargement : le CV a peut-être déjà une langue enregistrée.
  U.ready(function () {
    var code = (Studio.design && Studio.design.value('lang')) || DEFAULT;
    if (code !== DEFAULT) { apply(code); }
  });

  return { apply: apply, current: function () { return lang; }, t: t };
});
