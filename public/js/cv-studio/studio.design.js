/**
 * CV STUDIO — module « design » : état des réglages de design du CV
 * ─────────────────────────────────────────────────────────────────────────────
 * Détient les réglages choisis par l'utilisateur (police, taille, espacements, couleurs, motif, colonnes,
 * langue, format de date, format de page). Il ne fait AUCUN rendu : il émet `design:changed` et l'aperçu
 * demande au serveur de refaire le rendu (le serveur reste l'unique source de vérité du CSS).
 *
 * Forme des données = celle de App\Support\Cv\CvDesign (on ne garde que les ÉCARTS par rapport au modèle) :
 *   { font, font_size, line_height, gap_paragraph, gap_section, margins,
 *     colors:{accent,ink,paper}, background, columns:'swap', lang, date_format, page:'Letter',
 *     size_name, size_title, size_contact (tailles de l'en-tête, 1 = d'origine) }
 *
 * API (Studio.design) :
 *   get() / toPayload()      copie des réglages            set(chemin, valeur)  ex. set('colors.accent', '#be123c')
 *   reset(chemin)            retire un réglage             resetAll()
 *   replace(cfg, silent)     remplace tout (annuler/refaire)
 *   value(chemin)            valeur choisie ou null        isNeutral()
 *   templateDefaults()       couleurs d'origine du modèle courant {accent, ink, paper}
 *   effectiveColor(nom)      couleur affichée (choisie, sinon celle d'origine du modèle)
 *   templateSupportsSwap()   le modèle courant permet-il d'inverser les colonnes ?
 */
PHCvStudio.define('design', function (Studio) {
  'use strict';
  var U = Studio.util;
  var boot = Studio.boot;
  var cfg = U.clone((boot.cv && boot.cv.design) || {}) || {};
  if (Array.isArray(cfg) || typeof cfg !== 'object') { cfg = {}; }   // PHP encode un tableau vide en [] : on exige un objet

  /** Valeurs « d'origine » qu'on ne stocke jamais (comme côté PHP : l'écart seul est conservé). */
  var NEUTRAL = { font_size: 'm', gap_paragraph: 'm', gap_section: 'm', margins: 'm', columns: 'default', page: 'A4', line_height: 1, size_name: 1, size_title: 1, size_contact: 1 };

  function parts(path) { return String(path).split('.'); }

  function read(path) {
    var o = cfg;
    var p = parts(path);
    for (var i = 0; i < p.length; i++) { if (o == null) { return null; } o = o[p[i]]; }
    return o == null ? null : o;
  }

  function write(path, value) {
    var p = parts(path);
    var o = cfg;
    for (var i = 0; i < p.length - 1; i++) {
      if (typeof o[p[i]] !== 'object' || o[p[i]] === null) { o[p[i]] = {}; }
      o = o[p[i]];
    }
    var last = p[p.length - 1];
    var neutral = p.length === 1 && Object.prototype.hasOwnProperty.call(NEUTRAL, last) && NEUTRAL[last] === value;
    if (value == null || value === '' || neutral) { delete o[last]; } else { o[last] = value; }
    if (p.length === 2 && cfg[p[0]] && !Object.keys(cfg[p[0]]).length) { delete cfg[p[0]]; }
  }

  function currentTemplate() {
    var id = Studio.form ? Studio.form.getTemplateId() : (boot.cv && boot.cv.templateId);
    var list = boot.templates || [];
    for (var i = 0; i < list.length; i++) { if (list[i].id === id) { return list[i]; } }
    return list[0] || null;
  }

  var api = {
    get: function () { return U.clone(cfg); },
    toPayload: function () { return U.clone(cfg); },
    value: read,
    isNeutral: function () { return !Object.keys(cfg).length; },

    set: function (path, value) {
      var before = U.clone(cfg);
      write(path, value);
      if (!U.equal(before, cfg)) { Studio.bus.emit('design:changed', { key: path }); }
    },
    reset: function (path) { api.set(path, null); },
    resetAll: function () {
      if (!Object.keys(cfg).length) { return; }
      cfg = {};
      Studio.bus.emit('design:changed', { key: '*' });
    },
    /** Remplace tous les réglages (annuler/refaire). `silent` évite de relancer un rendu. */
    replace: function (next, silent) {
      cfg = U.clone(next || {}) || {};
      if (Array.isArray(cfg)) { cfg = {}; }
      if (!silent) { Studio.bus.emit('design:changed', { key: '*' }); }
    },

    templateDefaults: function () {
      var t = currentTemplate();
      return (t && t.defaults) || { accent: '#2563eb', ink: '#1f2937', paper: '#ffffff' };
    },
    effectiveColor: function (name) { return read('colors.' + name) || api.templateDefaults()[name]; },
    templateSupportsSwap: function () { var t = currentTemplate(); return !!(t && t.swap); },
  };
  return api;
});
