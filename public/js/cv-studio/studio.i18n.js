/**
 * CV STUDIO — module « i18n » : les titres de sections du formulaire suivent la langue du CV (D-133)
 * ─────────────────────────────────────────────────
 * Seuls les titres de sections, ceux qu'on retrouve sur le CV, changent de langue. Le reste de la page (libellés, boutons,
 * aides, fenêtres) reste en français : la langue du site est un autre sujet. Le texte saisi est traduit par Studio.ai, à la demande.
 *
 *  • Le français est la langue source : le texte français exact sert de clé (dictionnaire GET urls.ui, gardé dans sessionStorage).
 *  • Le français d'origine est mémorisé sur chaque titre : revenir en français le remet exactement.
 *  • Un titre renommé par la personne n'est jamais traduit ici.
 *
 * Sécurité : le dictionnaire n'est jamais injecté en HTML, uniquement en texte brut.
 *
 * API (Studio.i18n) : apply(code) → promesse    current()    t(texteFrançais) → le même texte (la page est en français)
 * Message émis une fois la langue appliquée : 'i18n:changed' { lang } (voir docs/CV_STUDIO.md §Messages).
 */
PHCvStudio.define('i18n', function (Studio) {
  'use strict';
  var U = Studio.util;
  var boot = Studio.boot;
  var urls = boot.urls || {};
  var DEFAULT = (boot.options && boot.options.defaultLanguage) || 'fr';
  var TITRES = '.section-block-title .cvs-acc-title,.section-block-title.cvs-acc-title';   // pas la phrase d'aide des informations personnelles
  var CACHE_PREFIX = 'ph_cv_ui_';

  var dict = null;               // français → traduction pour la langue courante (null = français)
  var lang = DEFAULT;
  var memo = {};                 // code → dictionnaire déjà chargé
  var token = 0;                 // protège contre une réponse arrivée après un nouveau changement de langue

  function norm(s) { return String(s).replace(/[’‘]/g, "'").replace(/\s+/g, ' ').trim(); }

  function titre(el) {
    // texte changé depuis (rubrique renommée) : il devient la nouvelle source
    if (el.__phFr === undefined || el.textContent !== el.__phTr) { el.__phFr = el.textContent; }
    var v = dict && dict[norm(el.__phFr)], out = typeof v === 'string' && v ? v : el.__phFr;
    el.__phTr = out;
    if (el.textContent !== out) { el.textContent = out; }
  }
  function run() {
    [].forEach.call(document.querySelectorAll(TITRES), titre);
    document.documentElement.setAttribute('data-ui-lang', lang);
  }

  /* Rubrique ajoutée après coup : son titre est traduit à son tour. */
  new MutationObserver(function (list) {
    if (dict && list.some(function (m) { return [].some.call(m.addedNodes, function (n) { return n.nodeType === 1 && (n.matches(TITRES) || n.querySelector(TITRES)); }); })) { run(); }
  }).observe(document.body, { childList: true, subtree: true });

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
    return load(code).then(function (d) {
      if (my !== token) { return; }
      dict = d; lang = code; run();
      Studio.bus.emit('i18n:changed', { lang: lang });   // les modules qui composent des textes (aria-label…) les recalculent
    }).catch(function () {
      /* titres laissés en français : le CV, lui, est bien traduit par le serveur */
    });
  }

  function t(fr) { return fr; }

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
