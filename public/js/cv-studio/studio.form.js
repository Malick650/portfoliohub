/**
 * CV STUDIO — module « form » : le pont avec le formulaire existant
 * ─────────────────────────────────────────────────────────────────────────────
 * C'est LE SEUL fichier du studio qui connaît les détails internes de l'éditeur
 * (resources/views/user/cv-editor.php) : identifiants des champs (inp-…), fonction
 * getDynFromDOM(), tableaux globaux (experiences, formations…) et leurs fonctions renderXxx(),
 * état de la photo (photoDataUrl / existingPhotoPath).
 * Tous les autres modules passent par l'API ci-dessous : si l'éditeur change, on n'adapte que ce fichier.
 *
 * API publique (Studio.form) :
 *   collect(opts)        charge utile complète du CV (même format que l'API d'enregistrement)
 *                        opts.photo = 'data' (enregistrement : photo_data) | 'mode' (aperçu : photo_mode)
 *   snapshot()           copie complète de l'état du formulaire (pour annuler/refaire)
 *   restore(snapshot)    remet le formulaire dans l'état d'une copie
 *   getTemplateId()      identifiant du modèle choisi        setTemplate(id)  choisit un modèle
 *   photoDataUrl()       photo choisie mais pas encore enregistrée (data:image/…) ou null
 *   applyTranslations(map)  applique des textes traduits (chemins « experiences.0.poste » → texte) au formulaire
 *   isDirty()            vrai si le formulaire OU les réglages de design diffèrent du dernier état enregistré / chargé
 *   markSaved()          mémorise l'état courant comme « enregistré » (émet form:saved : le nuage de la barre du haut repasse au vert)
 *
 * Émet : form:changed (saisie / ajout / suppression / notify()), template:changed.
 */
PHCvStudio.define('form', function (Studio) {
  'use strict';
  var U = Studio.util;
  var doc = document;

  /** Champs simples : clé de la charge utile → identifiant du champ ; « nullable » = null quand vide. */
  var FIELDS = [
    ['prenom', 'inp-prenom'], ['nom', 'inp-nom'], ['titre_poste', 'inp-titre'],
    ['email', 'inp-email'], ['telephone', 'inp-telephone'], ['whatsapp', 'inp-whatsapp'],
    ['localisation', 'inp-localisation'], ['nationalite', 'inp-nationalite'],
    ['date_naissance', 'inp-ddn', true], ['lieu_naissance', 'inp-lieu-naissance', true],
    ['genre', 'inp-genre', true], ['situation_matrimoniale', 'inp-situation-matrimoniale', true],
    ['profil_resume', 'inp-profil'], ['objectif_professionnel', 'inp-objectif'],
    ['linkedin', 'inp-linkedin'], ['github', 'inp-github'], ['portfolio_url', 'inp-portfolio-url'],
  ];

  /** Listes dynamiques : clé de la charge utile → [id de la section, tableau global, fonction de rendu]. */
  var LISTS = [
    ['competences', 'competenceSect', 'competences', 'renderCompetences'],
    ['langues', 'langueSect', 'langues', 'renderLangues'],
    ['formations', 'formationSect', 'formations', 'renderFormations'],
    ['experiences', 'experienceSect', 'experiences', 'renderExperiences'],
    ['projets', 'projetSect', 'projets', 'renderProjets'],
    ['certifications', 'certifSect', 'certifications', 'renderCertifications'],
    ['centres_interet', 'interetSect', 'centresInteret', 'renderInterets'],
    ['references_pro', 'refSect', 'referencesPro', 'renderReferences'],
  ];

  function field(id) { return doc.getElementById(id); }
  function val(id) { var e = field(id); return e ? String(e.value || '') : ''; }

  /**
   * État interne de l'éditeur, exposé par la vue (resources/views/user/cv-editor.php, bloc « Pont vers le CV Studio »).
   * Les variables « let » de la vue ne sont pas des propriétés de window : la vue les expose donc explicitement.
   */
  function S() { return window.CvEditorState || {}; }

  function readList(sectId, key) {
    var getDyn = window.getDynFromDOM;
    var rows;
    try { rows = typeof getDyn === 'function' ? getDyn(sectId) : []; } catch (e) { rows = []; }
    if (key === 'langues') {
      // Niveau « personnalisé » : le texte libre remplace la valeur de la liste (même règle que l'enregistrement).
      rows = rows.map(function (l) {
        if (l.niveau === 'personnalise') { return { langue: l.langue, niveau: String(l.niveau_texte || '').trim(), niveau_mode: 'custom' }; }
        return { langue: l.langue, niveau: l.niveau };
      });
    }
    return rows;
  }

  var api = {
    /** Photo choisie mais pas encore enregistrée (data URI) — ou null. */
    photoDataUrl: function () { return S().photoDataUrl || null; },

    getTemplateId: function () { return parseInt(val('selectedTemplateId'), 10) || 0; },

    /** Choisit un modèle en réutilisant la logique de l'éditeur (cartes, verrouillage, résumé). */
    setTemplate: function (id) {
      var card = doc.getElementById('cv-tpl-btn-' + id);
      if (card && typeof window.selectCvTplCard === 'function') { window.selectCvTplCard(card); return true; }
      return false;
    },

    /**
     * Charge utile du CV.
     * @param {{photo?: 'data'|'mode'}} opts  'data' = format d'enregistrement ; 'mode' = format d'aperçu (sans l'image)
     */
    collect: function (opts) {
      opts = opts || {};
      var p = {
        cv_id: parseInt(S().cvId, 10) || 0,
        portfolio_id: S().portfolioId || null,
        template_id: api.getTemplateId(),
      };
      FIELDS.forEach(function (f) {
        var v = val(f[1]).trim();
        p[f[0]] = f[2] ? (v || null) : v;
      });
      LISTS.forEach(function (l) { p[l[0]] = readList(l[1], l[0]); });

      var cfg = window.collectCvSectionConfig;
      p.section_config = typeof cfg === 'function' ? cfg() : null;

      var dataUrl = api.photoDataUrl();
      var existing = S().existingPhotoPath || null;
      if (opts.photo === 'mode') {
        p.photo_mode = dataUrl ? 'new' : (existing ? 'keep' : 'none');
        if (!dataUrl && existing) { p.photo_path = existing; }
      } else {
        // photo_data : nouvelle photo en base64, OU chemin existant pour la conserver, OU null
        p.photo_data = dataUrl || existing || null;
        // retrait voulu (⋮ › Supprimer) : signal explicite, un champ vide ne supprime jamais la photo enregistrée
        if (!p.photo_data && S().photoRemoved) { p.remove_photo = 1; }
        if (Studio.offreAdaptee) { p.offre_adaptee = Studio.offreAdaptee; }   // offre à laquelle ce CV vient d'être adapté (D-180)
      }
      return p;
    },

    /** État complet du formulaire (données + modèle) — utilisé par l'historique annuler/refaire. */
    snapshot: function () {
      return api.collect({ photo: 'mode' });
    },

    /** Remet le formulaire dans l'état d'un snapshot (champs, listes, modèle). Ne touche ni à la photo ni au design. */
    restore: function (snap) {
      muted = true;
      try {
        FIELDS.forEach(function (f) {
          var e = field(f[1]);
          if (!e) { return; }
          var v = snap[f[0]];
          e.value = v == null ? '' : v;   // le champ de texte enrichi suit grâce à son hook de « value »
        });
        LISTS.forEach(function (l) {
          if (!Array.isArray(snap[l[0]])) { return; }
          if (S().setList) { S().setList(l[2], U.clone(snap[l[0]])); }
          var render = window[l[3]];
          if (typeof render === 'function') { render(); }
        });
        if (snap.template_id && snap.template_id !== api.getTemplateId()) { api.setTemplate(snap.template_id); }
        // Styles, options, sections ajoutées et sauts de page (annuler / refaire les couvre aussi).
        if (Studio.secopts && snap.section_config) { Studio.secopts.restore(snap.section_config); }
      } finally {
        muted = false;
      }
      Studio.bus.emit('form:changed', { source: 'restore' });
    },

    /**
     * Applique des textes traduits. `map` : chemin → texte (ex. { 'titre_poste': '…', 'experiences.0.poste': '…' }).
     * Un seul changement pour l'historique : l'utilisateur peut tout annuler d'un clic.
     * @returns {number} nombre de textes appliqués
     */
    applyTranslations: function (map) {
      var snap = api.snapshot();
      var applied = 0;
      var SAFE = /^[a-z_][a-z0-9_]*$/i, ITEM_FIELDS = { poste: 1, nom: 1, description: 1, niveau: 1 };
      Object.keys(map || {}).forEach(function (path) {
        var parts = path.split('.');
        var text = String(map[path]);
        // Rubriques ajoutées (cours, stages, qualités, réalisations, rubriques libres) : x.<clé>.title|html  ou  x.<clé>.<n°>.<champ>
        if (parts[0] === 'x') {
          var cfg = snap.section_config, ex = cfg && cfg.extras && SAFE.test(parts[1] || '') && Object.prototype.hasOwnProperty.call(cfg.extras, parts[1]) ? cfg.extras[parts[1]] : null;
          if (!ex || typeof ex !== 'object') { return; }
          if (parts.length === 3 && (parts[2] === 'title' || parts[2] === 'html')) { ex[parts[2]] = text; applied++; }
          else if (parts.length === 4 && ITEM_FIELDS[parts[3]] && Array.isArray(ex.items) && ex.items[+parts[2]] && typeof ex.items[+parts[2]] === 'object') {
            ex.items[+parts[2]][parts[3]] = text; applied++;
          }
          return;
        }
        if (!SAFE.test(parts[0])) { return; }
        if (parts.length === 1) {
          if (typeof snap[parts[0]] === 'string' || snap[parts[0]] === null) { snap[parts[0]] = text; applied++; }
        } else if (parts.length === 3 && Array.isArray(snap[parts[0]]) && snap[parts[0]][+parts[1]] && typeof snap[parts[0]][+parts[1]] === 'object') {
          snap[parts[0]][+parts[1]][parts[2]] = text; applied++;
        }
      });
      if (applied) {
        api.restore(snap);
        Studio.bus.emit('form:changed', { source: 'translate' });   // enregistré comme UNE modification dans l'historique
      }
      return applied;
    },

    /** Vrai si le formulaire diffère de l'état mémorisé (chargement ou dernier enregistrement). */
    isDirty: function () { return savedState !== null && !U.equal(savedState, stateForDirty()); },
    markSaved: function () { savedState = stateForDirty(); Studio.bus.emit('form:saved'); },
    /**
     * Signale une modification faite SANS événement de saisie (ex. un clic sur un segment de niveau : ni « input » ni « change »).
     * Même chemin que la saisie : aperçu mis à jour, historique, indicateur « non enregistré ». Regroupe les appels rapprochés.
     */
    notify: function (source) { emitChanged(source || 'api'); },
  };

  /* ───────────────────────── détection des changements ───────────────────────── */
  var muted = false;
  var savedState = null;
  // Les réglages de design (police, couleurs, tailles…) comptent aussi : sans eux, un changement de design seul n'était jamais
  // enregistré automatiquement et disparaissait au rechargement (corrigé le 19/12/2026).
  function designState() {
    if (Studio.design && Studio.design.toPayload) { return Studio.design.toPayload(); }
    var d = Studio.boot && Studio.boot.cv && Studio.boot.cv.design;
    return (d && typeof d === 'object' && !Array.isArray(d)) ? U.clone(d) : {};
  }
  function stateForDirty() { var s = api.snapshot(); delete s.cv_id; s.__design = designState(); return s; }

  var emitChanged = U.debounce(function (source) {
    if (!muted) { Studio.bus.emit('form:changed', { source: source }); }
  }, 60);

  var col = U.$('.cv-form-col') || doc.body;
  // Saisie dans n'importe quel champ (y compris ceux créés dynamiquement : délégation d'événements).
  col.addEventListener('input', function (e) {
    if (e.target && e.target.closest && e.target.closest('.cv-rte-toolbar')) { return; }
    emitChanged('input');
  }, true);
  col.addEventListener('change', function () { emitChanged('change'); }, true);

  // Ajout / suppression / déplacement d'un élément de liste : on observe les sections dynamiques.
  // Les lignes « Saut de page » du formulaire (studio.secopts.js) ne sont pas des entrées : leur (dés)affichage n'est pas une modification.
  function onlyBreakRows(nodes) {
    for (var j = 0; j < nodes.length; j++) {
      if (!(nodes[j].classList && nodes[j].classList.contains('cvs-break-row'))) { return false; }
    }
    return true;
  }
  var mo = new MutationObserver(function (muts) {
    for (var i = 0; i < muts.length; i++) {
      var m = muts[i];
      if (m.type === 'childList' && (m.addedNodes.length || m.removedNodes.length) && !(onlyBreakRows(m.addedNodes) && onlyBreakRows(m.removedNodes))) { emitChanged('list'); return; }
    }
  });
  LISTS.forEach(function (l) {
    var sect = field(l[1]);
    if (sect) { mo.observe(sect, { childList: true }); }
  });

  // Changement de modèle : le champ caché est mis à jour par selectCvTplCard() puis déclenche « change ».
  var tplInput = field('selectedTemplateId');
  var lastTpl = api.getTemplateId();
  function checkTemplate() {
    var now = api.getTemplateId();
    if (now && now !== lastTpl) { lastTpl = now; Studio.bus.emit('template:changed', { id: now }); emitChanged('template'); }
  }
  if (tplInput) { tplInput.addEventListener('change', checkTemplate); }
  // L'éditeur change la valeur du champ caché SANS émettre d'événement, puis appelle cvsRebuild() : on s'y accroche
  // (la fonction d'origine est conservée et appelée en premier).
  if (typeof window.cvsRebuild === 'function') {
    var originalRebuild = window.cvsRebuild;
    window.cvsRebuild = function () {
      var result = originalRebuild.apply(this, arguments);
      checkTemplate();
      return result;
    };
  }
  // Filet de sécurité : si le champ est modifié sans événement, on le détecte à chaque changement de formulaire.
  Studio.bus.on('form:changed', checkTemplate);

  // Photo : l'éditeur remplace l'aperçu de la photo quand l'utilisateur confirme le recadrage.
  var lastPhoto = api.photoDataUrl();
  function checkPhoto() {
    var now = api.photoDataUrl();
    if (now !== lastPhoto) { lastPhoto = now; emitChanged('photo'); }
  }
  setInterval(checkPhoto, 700); // la variable photoDataUrl n'émet aucun événement : on la surveille légèrement

  // État « enregistré » initial : après le premier rendu complet du formulaire.
  setTimeout(function () { api.markSaved(); }, 800);

  return api;
});
