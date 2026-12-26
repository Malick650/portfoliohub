/**
 * CV STUDIO — module « topbar » : la barre du haut de l'éditeur
 * ─────────────────────────────────────────────────────────────────────────────
 * Les boutons sont repérés dans la vue par data-studio-action="…" :
 *   undo / redo    historique (Studio.history)
 *   lang           menu langue du CV + format de date + format de page  (réglages Studio.design)
 *   menu           menu ⋮ : Renommer, Partager, Dupliquer
 *   rename         renommer le document (le titre devient un champ de saisie)
 *   share          fenêtre de partage existante (openCollabModal)
 *   duplicate      copie complète du CV (API /api/utilisateur/cv/duplicate)
 *   download       téléchargement : flux d'impression existant de la page publique (version enregistrée)
 *
 * Le titre central affiche le nom du document ; sans nom, « Prénom Nom » (mis à jour à la frappe), sinon « CV sans titre ».
 * Le nom choisi est enregistré avec le CV (docName() est lu par l'enregistrement) ou tout de suite si le CV existe déjà.
 *
 * API (Studio.topbar) : docName()  title()  rename()  closeMenus()
 */
PHCvStudio.define('topbar', function (Studio) {
  'use strict';
  var U = Studio.util;
  var boot = Studio.boot;
  var urls = boot.urls || {};
  var opts = boot.options || {};
  var top = U.$('.topbar');
  if (!top) { return {}; }

  var D = Studio.design;
  var nameEl = U.$('#cvTbName', top);
  var customName = (boot.cv && boot.cv.docName) || '';
  var cvId = function () { return (boot.cv && boot.cv.id) || (window.CvEditorState && window.CvEditorState.cvId) || 0; };
  function act(name) { return U.$('[data-studio-action="' + name + '"]', top); }

  /* ───────────────────────────────── titre ───────────────────────────────── */
  function fullName() {
    var p = (U.$('#inp-prenom') || {}).value || '', n = (U.$('#inp-nom') || {}).value || '';
    return (p + ' ' + n).trim();
  }
  function title() { return customName || fullName() || 'CV sans titre'; }
  function renderTitle() { if (nameEl && !nameEl._editing) { nameEl.textContent = title(); } }
  Studio.bus.on('form:changed', renderTitle);

  /** « Renommer » : le titre devient un champ ; Entrée valide, Échap annule, le vide rétablit « Prénom Nom ». */
  function rename() {
    closeMenus();
    if (!nameEl || nameEl._editing) { return; }
    nameEl._editing = true;
    if (nameEl.parentNode) { nameEl.parentNode.classList.add('is-renaming'); }
    var input = U.el('input', { type: 'text', class: 'cv-tb-nameinput', maxlength: '120', value: customName || title(), 'aria-label': 'Nom du document' });
    nameEl.textContent = '';
    nameEl.appendChild(input);
    input.focus(); input.select();

    function finish(save) {
      if (!nameEl._editing) { return; }
      nameEl._editing = false;
      if (nameEl.parentNode) { nameEl.parentNode.classList.remove('is-renaming'); }
      var v = input.value.replace(/\s+/g, ' ').trim();
      nameEl.textContent = '';
      if (save && v !== customName && !(v === title() && !customName)) { commit(v); } else { renderTitle(); }
    }
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); finish(true); }
      else if (e.key === 'Escape') { e.preventDefault(); finish(false); }
    });
    input.addEventListener('blur', function () { finish(true); });
  }

  /** Mémorise le nom ; si le CV existe déjà il est enregistré immédiatement (sans toucher au reste du CV). */
  function commit(value) {
    var previous = customName;
    customName = value;
    renderTitle();
    if (!cvId()) { U.toast('Le nom sera enregistré avec votre CV.', 'success'); return; }
    U.postJson(urls.rename, { cv_id: cvId(), name: value }).then(function (r) {
      if (!r || !r.success) { throw new Error((r && r.message) || 'Échec'); }
      customName = r.doc_name || '';
      renderTitle();
      U.toast('CV renommé.', 'success');
    }).catch(function (e) {
      customName = previous; renderTitle();
      U.toast(U.tr('Impossible de renommer : {0}', [e.message]), 'error');
    });
  }

  /* ───────────────────────────── menu ⋮ et actions ───────────────────────────── */
  var menu = U.$('#cvTbMenu', top);
  var menuBtn = act('menu');

  /**
   * Croix de fermeture, en haut à droite d'une fenêtre de la barre (menu ⋮, langue du CV). Visible sur téléphone et tablette seulement
   * (feuille CSS, § 20) : sur ordinateur ces fenêtres sont de petites listes qui se referment au clic ailleurs.
   * `titleText` = titre de l'en-tête (facultatif). La croix est un bouton ordinaire : Entrée / Espace la déclenchent.
   */
  function closeHead(titleText, onClose) {
    var x = U.el('button', { type: 'button', class: 'cv-tb-x', 'aria-label': 'Fermer', title: 'Fermer', html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>' });
    x.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); onClose(); });
    return U.el('div', { class: 'cv-tb-pophead', role: 'presentation' }, [U.el('span', { class: 'cv-tb-poptitle', text: titleText || '' }), x]);
  }
  if (menu && !U.$('.cv-tb-pophead', menu)) { menu.insertBefore(closeHead('Plus d\'actions', closeMenus), menu.firstChild); }
  function closeMenus() {
    if (menu) { menu.classList.remove('open'); }
    if (menuBtn) { menuBtn.setAttribute('aria-expanded', 'false'); }
    closeLang();
  }
  function toggleMenu() {
    if (!menu) { return; }
    var willOpen = !menu.classList.contains('open');
    closeMenus();
    menu.classList.toggle('open', willOpen);
    if (menuBtn) { menuBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false'); }
  }

  function share() {
    closeMenus();
    if (!cvId()) { U.toast('Ajoutez votre nom et votre prénom : le CV s’enregistre alors tout seul, puis vous pourrez le partager.', 'error'); return; }
    if (typeof window.openCollabModal === 'function') { window.openCollabModal('cv', cvId(), title()); }
  }

  function duplicate() {
    closeMenus();
    // Lot B (D-036) : enregistrement automatique — on envoie d'abord les dernières modifications, puis on duplique.
    if (Studio.form.isDirty() && Studio.autosave && Studio.autosave.flush) {
      Studio.autosave.flush().then(function (ok) { if (ok) { duplicate(); } else { U.toast('Votre CV n’a pas pu être enregistré : réessayez dans un instant.', 'error'); } });
      return;
    }
    if (!cvId()) { U.toast('Ajoutez votre nom et votre prénom : le CV s’enregistre alors tout seul, puis vous pourrez le dupliquer.', 'error'); return; }
    U.postJson(urls.duplicate, { cv_id: cvId() }).then(function (r) {
      if (!r || !r.success) { throw new Error((r && r.message) || 'Échec'); }
      U.toast('CV dupliqué. Ouverture de la copie…', 'success');
      location.href = urls.edit.replace('{id}', r.cv_id);
    }).catch(function (e) { U.toast(e.message, 'error'); });
  }

  function download() {
    // Lot B (D-036) : recommandations, enregistrement des dernières modifications et contrôles d'abonnement → studio.download.js.
    if (Studio.download && Studio.download.start) { closeMenus(); Studio.download.start(); return; }
    // Repli (module absent) : ancien comportement.
    // Le lien public est généré par le serveur (CvSlug) ; il est connu dès que le CV est enregistré.
    var slug = (boot.cv && boot.cv.slug) || (window.CvEditorState && window.CvEditorState.slug) || '';
    if (!cvId() || !slug) { U.toast('Enregistrez d’abord votre CV pour le télécharger.', 'error'); return; }
    if (Studio.form.isDirty()) { U.toast('Le téléchargement reprend la version enregistrée : enregistrez vos dernières modifications pour les inclure.', 'error'); }
    window.open(urls.publicCv.replace('{slug}', encodeURIComponent(slug)) + '?print=1', '_blank', 'noopener');
  }

  /* ──────────────────────────── annuler / refaire ──────────────────────────── */
  function syncHistory() {
    var u = act('undo'), r = act('redo');
    if (u) { u.disabled = !Studio.history.canUndo(); u.title = 'Annuler'; }
    if (r) { r.disabled = !Studio.history.canRedo(); r.title = 'Rétablir'; }
  }
  Studio.bus.on('history:changed', syncHistory);

  /* ─────────────────────── langue · format de date · format de page ─────────────────────── */
  var langPop = null;
  function closeLang() {
    if (langPop) { langPop.remove(); langPop = null; }
    var b = act('lang'); if (b) { b.setAttribute('aria-expanded', 'false'); b.classList.remove('is-open'); }
  }

  function dateExample(style, lang) {
    var d = new Date();
    try {
      return style === 'numeric'
        ? new Intl.DateTimeFormat(lang, { month: '2-digit', year: 'numeric' }).format(d)
        : new Intl.DateTimeFormat(lang, { month: 'short', year: 'numeric' }).format(d);
    } catch (e) { return style === 'numeric' ? (('0' + (d.getMonth() + 1)).slice(-2) + '/' + d.getFullYear()) : String(d.getFullYear()); }
  }

  function option(label, selected, onClick, extra) {
    var b = U.el('button', { type: 'button', class: 'cv-langopt' + (selected ? ' is-on' : ''), role: 'option', 'aria-selected': selected ? 'true' : 'false' }, [
      U.el('span', { class: 'cv-check', html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' }),
      extra ? U.el('span', { class: 'cv-langcode', text: extra }) : null,
      U.el('span', { text: label }),
    ]);
    b.addEventListener('click', onClick);
    return b;
  }

  function openLang() {
    var btn = act('lang');
    if (!btn) { return; }
    if (langPop) { closeLang(); return; }
    closeMenus();
    var lang = D.value('lang') || opts.defaultLanguage || 'fr';

    var langs = (opts.languages || []).map(function (l) {
      return option(l.name, l.code === lang, function () {
        var changed = l.code !== lang;
        D.set('lang', l.code === (opts.defaultLanguage || 'fr') ? null : l.code);
        syncLangButton(); closeLang();
        if (changed && Studio.ai && Studio.ai.offerTranslation) { Studio.ai.offerTranslation(l.code, l.name); }
      }, l.code.toUpperCase());
    });

    langPop = U.el('div', { class: 'cv-tb-pop cv-langpop', role: 'listbox' }, [
      closeHead('Langue du CV', closeLang),
      U.el('div', { class: 'cv-pop-title cv-tb-dup', text: 'Langue du CV' }), U.el('div', { class: 'cv-langlist' }, langs),
    ]);
    btn.parentNode.appendChild(langPop);
    btn.setAttribute('aria-expanded', 'true'); btn.classList.add('is-open');
    var sel = langPop.querySelector('.cv-langlist .is-on');
    if (sel && sel.scrollIntoView) { sel.scrollIntoView({ block: 'nearest' }); }
  }

  /* ───────── dans le formulaire : longueur du CV (en haut) et format des dates (Expériences, Formations) ───────── */
  var syncers = [];
  function choice(label, key, items) {
    var btns = items.map(function (it) {
      var b = U.el('button', { type: 'button', class: 'cvo-btn', text: it.text });
      b.addEventListener('click', function (e) { e.preventDefault(); D.set(key, it.value); syncChoices(); });
      syncers.push(function () { var on = (D.value(key) || it.def) === it.value; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      return b;
    });
    return U.el('div', { class: 'cvo' }, [U.el('span', { class: 'cvo-lbl', text: label }), U.el('div', { class: 'cvo-seg' }, btns)]);
  }
  function syncChoices() { syncers.forEach(function (f) { f(); }); }
  function formOptions() {
    var first = U.$('#inp-prenom'), host = first && first.closest('.section-block, .form-section, section');
    var length = choice('Longueur du CV', 'one_page', [{ text: 'Plusieurs pages A4', value: null, def: null }, { text: 'Tenir sur 1 page', value: 1, def: null }]);
    if (host) { host.parentNode.insertBefore(length, host); }
    else if (first) { first.parentNode.parentNode.insertBefore(length, first.parentNode); }
    // « Longueur du CV » en haut du formulaire (téléphone et ordinateur), juste après les boutons d'import et d'adaptation.
    length.classList.add('cvo-longueur');
    var col = U.$('.cv-form-col');
    if (col) { var bar = col.querySelector('.cvi-bar'); col.insertBefore(length, bar ? bar.nextSibling : col.firstChild); }
    var lang = D.value('lang') || opts.defaultLanguage || 'fr';
    ['experienceSect', 'formationSect'].forEach(function (id) {
      var list = document.getElementById(id);
      if (list) { list.parentNode.insertBefore(choice('Format des dates', 'date_format', [{ text: dateExample('short', lang), value: 'short', def: null }, { text: dateExample('numeric', lang), value: 'numeric', def: null }]), list); }
    });
    syncChoices();
  }
  Studio.bus.on('design:changed', syncChoices);

  function syncLangButton() {
    var b = U.$('b', act('lang') || document.createElement('i'));
    if (b) { b.textContent = (D.value('lang') || opts.defaultLanguage || 'fr').toUpperCase(); }
  }
  Studio.bus.on('design:changed', syncLangButton);

  /* ─────────────────────────────── branchement ─────────────────────────────── */
  var ACTIONS = { undo: function () { Studio.history.undo(); }, redo: function () { Studio.history.redo(); }, lang: openLang,
                  menu: toggleMenu, rename: rename, share: share, duplicate: duplicate, download: download };
  top.addEventListener('click', function (e) {
    var el = e.target.closest ? e.target.closest('[data-studio-action]') : null;
    if (el && ACTIONS[el.getAttribute('data-studio-action')]) { e.stopPropagation(); ACTIONS[el.getAttribute('data-studio-action')](); }
  });
  if (nameEl) { nameEl.addEventListener('dblclick', rename); nameEl.setAttribute('title', 'Double-clic pour renommer'); }

  document.addEventListener('click', function (e) { if (!e.target.closest || !e.target.closest('.cv-tb-menu-wrap, .cv-tb-langwrap')) { closeMenus(); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenus(); } });
  Studio.bus.on('ui:dismiss', closeMenus);          // appui dans l'aperçu : menus ⋮ et langue se ferment

  // Avertit avant de quitter la page avec des modifications non enregistrées.
  window.addEventListener('beforeunload', function (e) {
    if (Studio.form && Studio.form.isDirty()) { e.preventDefault(); e.returnValue = ''; }
  });

  /* ───────────────── nuage « enregistré » ─────────────────
     À côté du titre : nuage normal = tout est enregistré ; nuage orangé + point = modifications non enregistrées.
     Sur mobile le titre est masqué (la barre doit tenir toutes les icônes) : ce nuage est alors le seul témoin de l'état. */
  var cloud = U.$('.cv-tb-center', top);
  function syncSaveState() {
    if (!cloud) { return; }
    var dirty = !!(Studio.form && Studio.form.isDirty && Studio.form.isDirty());
    cloud.classList.toggle('is-dirty', dirty);
    var svg = U.$('svg', cloud);
    if (svg) { svg.setAttribute('title', dirty ? 'Modifications non enregistrées' : 'Enregistré'); }
    cloud.setAttribute('title', dirty ? 'Modifications non enregistrées' : 'Enregistré');
    cloud.setAttribute('role', 'status');
  }
  Studio.bus.on('form:changed', syncSaveState);
  Studio.bus.on('form:saved', syncSaveState);

  formOptions();
  renderTitle();
  syncLangButton();
  syncHistory();
  syncSaveState();

  return { docName: function () { return customName; }, title: title, rename: rename, closeMenus: closeMenus };
});
