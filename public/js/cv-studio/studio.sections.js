/**
 * CV STUDIO — module « sections » : accordéon du formulaire + ouverture de la bonne partie au clic dans l'aperçu
 * ─────────────────────────────────────────────────────────────────────────────
 * Le formulaire de l'éditeur est découpé en « groupes » (Informations personnelles, Profil, Expériences…).
 * Ce module :
 *   • repère chaque groupe dans le DOM existant SANS le déplacer (il masque/affiche ses éléments) ;
 *   • ajoute un bouton ⌄/⌃ (ou « + » quand la liste est vide) pour replier / déplier chaque groupe ;
 *   • à l'événement `section:focus` (clic dans l'aperçu), ouvre le groupe correspondant, ferme les autres,
 *     le fait défiler à l'écran et place le curseur dans le premier champ — sans rechargement de la page.
 *
 * La correspondance « clé de section du modèle → groupe du formulaire » est dans GROUPS (ci-dessous) : c'est
 * l'endroit à modifier si on ajoute une section (voir docs/CV_STUDIO.md).
 *
 * Chaque ligne reçoit, comme sur le site de référence : une poignée ⠿ (survol, à gauche), un bouton ⋮ (section dépliée) qui
 * ouvre le menu « Style de section / Options de mise en page » (studio.secopts.js) et le chevron ⌄/⌃ (ou « + » si vide).
 * Un seul groupe est déplié à la fois. Le survol d'une section dans l'aperçu surligne la ligne correspondante.
 *
 * Sur téléphone (≤ 1024 px) la page défile en entier : la rubrique DÉPLIÉE garde son titre fixe sous la barre du haut (position:sticky, § 20 de
 * cv-studio.css) jusqu'à son dernier élément, pour ne plus remonter chercher le ⋮ ou le chevron ; ce module ajoute la classe `is-stuck`
 * (ombre) et, pour « Informations personnelles » qui partage sa carte avec « Profil », fait glisser le titre vers le haut quand le titre
 * suivant arrive. Après un dépli, la page défile pour amener le titre de la rubrique sous la barre.
 *
 * API (Studio.sections) : open(clé)  close(clé)  toggle(clé)  focus(clé)  keys()  clear(clé)  count(clé)  rename(clé)
 *   register(def, éléments)  unregister(clé)  — pour les sections AJOUTÉES (studio.extras.js), qui ont leur propre panneau
 *   listEl(clé)    — élément contenant les entrées d'une section « liste » (sauts de page)
 */
PHCvStudio.define('sections', function (Studio) {
  'use strict';
  var U = Studio.util;
  var col = U.$('.cv-form-col');
  if (!col) { return {}; }

  /**
   * Groupes du formulaire.
   *  key      clé de section posée par les modèles (data-cv-section) ; plusieurs clés peuvent pointer un même groupe
   *  list     sélecteur de la section dynamique (null = groupe de champs simples)
   *  add      sélecteur du bouton « Ajouter » (utilisé quand on déplie une liste vide)
   *  focus    sélecteur du premier champ à activer
   */
  var GROUPS = [
    { key: 'identite',     keys: ['identite'],            label: 'Informations personnelles', focus: '#inp-prenom' },
    { key: 'profil',       keys: ['profil'],              label: 'Profil',                    focus: '#inp-profil' },
    { key: 'experiences',  keys: ['experiences'],         label: 'Expériences',               list: '#experienceSect' },
    { key: 'formations',   keys: ['formations'],          label: 'Formation',                 list: '#formationSect' },
    { key: 'competences',  keys: ['competences', 'competences_det'], label: 'Compétences',    list: '#competenceSect' },
    { key: 'logiciels',    keys: ['logiciels'],           label: 'Logiciels',                 list: '#projetSect' },
    { key: 'langues',      keys: ['langues'],             label: 'Langues',                   list: '#langueSect' },
    { key: 'certifications', keys: ['certifications'],    label: 'Certifications',           list: '#certifSect' },
    { key: 'interets',     keys: ['interets'],            label: 'Centres d’intérêt',         list: '#interetSect' },
    { key: 'references',   keys: ['references'],          label: 'Références',                list: '#refSect' },
  ];

  var CHEVRON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';
  var PLUS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>';

  var MORE = '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>';
  var COLS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/><path d="M13 12h5m-2-2 2 2-2 2"/></svg>';
  var GRIP = '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="5" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="9" cy="19" r="1.6"/><circle cx="15" cy="5" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="15" cy="19" r="1.6"/></svg>';

  var byKey = {};
  var built = [];

  /* ───────────────────────── repérage des groupes dans le DOM ───────────────────────── */

  /** Éléments d'un groupe de LISTE : tout le panneau sauf son titre et son sous-titre. */
  function listGroup(def) {
    var sect = U.$(def.list, col);
    var panel = sect && sect.closest('.panel');
    if (!panel) { return null; }
    var kids = [].slice.call(panel.children);
    var title = kids.filter(function (k) { return k.classList.contains('section-block-title'); })[0];
    if (!title) { return null; }
    var sub = kids.filter(function (k) { return k.classList.contains('section-block-sub'); })[0];
    var body = kids.filter(function (k) { return k !== title && k !== sub; });
    return { header: title, body: body, panel: panel, empty: function () { return !U.$('.dyn-item', sect); } };
  }

  /** Le panneau « Informations personnelles » contient deux groupes : identité/coordonnées, puis profil. */
  function personalGroups() {
    var nom = U.$('#inp-nom', col);
    var panel = nom && nom.closest('.panel');
    if (!panel) { return {}; }
    var kids = [].slice.call(panel.children);
    var head = kids.filter(function (k) { return k.classList.contains('panel-header'); })[0];
    var profTitle = kids.filter(function (k) { return k.classList.contains('section-block-title') && /profil/i.test(k.textContent); })[0];
    if (!head || !profTitle) { return {}; }
    var pi = kids.indexOf(profTitle);
    var sub = kids[pi + 1] && kids[pi + 1].classList.contains('section-block-sub') ? kids[pi + 1] : null;
    var divider = kids[pi - 1] && kids[pi - 1].classList.contains('panel-divider') ? kids[pi - 1] : null;
    var identityBody = kids.slice(kids.indexOf(head) + 1, divider ? kids.indexOf(divider) : pi);
    var profileBody = kids.slice(pi + 1).filter(function (k) { return k !== sub; });
    return {
      identite: { header: head, body: identityBody, panel: panel, limit: divider || profTitle, empty: function () { return false; } },
      profil: { header: profTitle, body: profileBody, panel: panel, empty: function () { return false; } },
    };
  }

  /* ────────────────────────────── construction ────────────────────────────── */
  function build() {
    var personal = personalGroups();
    GROUPS.forEach(function (def) {
      var found = def.list ? listGroup(def) : personal[def.key];
      if (found) { makeGroup(def, found); }
    });
    // État initial : tout est déplié, pour que personne ne passe à côté d'une rubrique (D-133). Chaque titre la replie.
    built.forEach(function (g) { apply(g, true); });
  }

  /** Crée le groupe (état + boutons) à partir de ses éléments DOM ; sert au formulaire d'origine ET aux sections ajoutées. */
  function makeGroup(def, found) {
    var g = { def: def, header: found.header, body: found.body, panel: found.panel, limit: found.limit || null, push: 0, isEmpty: found.empty, open: true,
              btn: null, more: null, titleEl: null, rename: found.rename || null };
    byKey[def.key] = g;
    (def.keys || [def.key]).forEach(function (k) { byKey[k] = g; });
    built.push(g);
    decorate(g);
    return g;
  }

  /** Remplace le dernier texte du titre par un <span> (qu'on peut masquer pour « Renommer la rubrique »). */
  function wrapTitle(header) {
    var walker = document.createTreeWalker(header, NodeFilter.SHOW_TEXT, null, false), last = null, n;
    while ((n = walker.nextNode())) { if (n.nodeValue.trim()) { last = n; } }
    if (!last) { return null; }
    var span = U.el('span', { class: 'cvs-acc-title', text: last.nodeValue.trim() });
    last.parentNode.replaceChild(span, last);
    return span;
  }

  /** Clé de section à utiliser pour le menu : celle que le modèle contient (ex. competences_det vs competences). */
  function menuKey(g) {
    var keys = g.def.keys || [g.def.key];
    if (window.cvsApi && window.cvsApi.info) {
      for (var i = 0; i < keys.length; i++) { if (window.cvsApi.info(keys[i])) { return keys[i]; } }
    }
    return g.def.key;
  }

  function decorate(g) {
    g.header.classList.add('cvs-acc-head');
    var nx = g.header.nextElementSibling;
    g.sub = nx && nx.classList.contains('section-block-sub') ? nx : null;
    g.titleEl = wrapTitle(g.header);
    g.origTitle = g.titleEl ? g.titleEl.textContent : '';
    g.grip = U.el('span', { class: 'cvs-acc-grip', title: 'Glisser pour déplacer la section', 'aria-hidden': 'true', html: GRIP });
    g.more = U.el('button', { type: 'button', class: 'cvs-acc-more', 'aria-label': U.tr('Options de {0}', [U.tr(g.def.label)]), 'aria-haspopup': 'menu', 'aria-expanded': 'false', html: MORE });
    g.btn = U.el('button', { type: 'button', class: 'cvs-acc-btn', 'aria-label': U.tr('Déplier {0}', [U.tr(g.def.label)]), 'aria-expanded': 'false' });
    // Bouton visible « Changer de colonne » (même effet que l'option du menu ⋮) : seulement si le modèle a deux colonnes.
    g.col = U.el('button', { type: 'button', class: 'cvs-acc-col', html: COLS });
    g.col.appendChild(U.el('span', { text: U.tr('Changer de colonne') }));
    g.col.hidden = true;
    g.col.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      var so = Studio.secopts, k = menuKey(g);
      if (!so || !so.canSide(k)) { return; }
      var toSide = !so.isSide(k);
      so.set(k, { side: toSide });
      syncCol(g);
      if (U.toast) { U.toast(U.tr(toSide ? 'Section placée dans la barre latérale' : 'Section placée dans la colonne principale')); }
    });
    g.tools = U.el('span', { class: 'cvs-acc-tools' }, [g.col, g.more, g.btn]);
    // Pastille « Masquée » (option « Masquer la section » du menu ⋮) : la ligne reste modifiable, mais n'apparaît pas dans le CV.
    g.badge = U.el('span', { class: 'cvs-badge', text: 'Masquée', title: 'Cette section n’apparaît pas dans le CV' });
    g.badge.hidden = true;
    if (g.titleEl && g.titleEl.parentNode) { g.titleEl.parentNode.insertBefore(g.badge, g.titleEl.nextSibling); }
    g.header.appendChild(g.grip);
    g.header.appendChild(g.tools);
    g.header.addEventListener('click', function (e) {
      // Un clic sur un bouton/lien déjà présent dans l'en-tête garde son comportement d'origine.
      if (e.target.closest('a,input,select,textarea') || (e.target.closest('button') && e.target.closest('button') !== g.btn)) { return; }
      if (e.target.closest('.cvs-acc-grip')) { return; }
      toggleByUser(g);
    });
    g.more.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();
      if (!Studio.secopts) { return; }
      Studio.secopts.openMenu(menuKey(g), g.more.getBoundingClientRect(), 'form', g.more);
    });
    g.grip.addEventListener('pointerdown', function (e) { startDrag(g, e); });
    syncTitle(g);
    syncBadge(g);
  }

  /** Montre le bouton « Changer de colonne » si le modèle le permet, avec une bulle qui dit où ira la section. */
  function syncCol(g) {
    if (!g.col) { return; }
    var so = Studio.secopts, k = menuKey(g), ok = false, side = false;
    try { ok = !!(so && so.canSide(k)); side = ok && so.isSide(k); } catch (e) { ok = false; }
    g.col.hidden = !ok;
    var tip = U.tr(side ? 'Mettre dans la colonne principale' : 'Mettre dans la barre latérale');
    g.col.title = tip; g.col.setAttribute('aria-label', tip);
  }

  /** Montre / cache la pastille « Masquée » d'après l'état du module « secopts ». */
  function syncBadge(g) {
    if (!g.badge) { return; }
    var so = Studio.secopts, hidden = false;
    try { hidden = !!(so && so.known(menuKey(g)) && so.get(menuKey(g)).hide); } catch (e) { hidden = false; }
    g.badge.hidden = !hidden;
  }

  /** Affiche dans le formulaire le titre personnalisé de la rubrique (celui du CV), sinon le titre d'origine du formulaire. */
  function syncTitle(g) {
    if (!g.titleEl || g.renaming) { return; }
    if (g.getTitle) { g.titleEl.textContent = g.getTitle() || g.origTitle; return; }
    var info = window.cvsApi && window.cvsApi.info ? window.cvsApi.info(menuKey(g)) : null;
    g.titleEl.textContent = info && info.title && info.title !== info.def ? info.title : g.origTitle;
  }

  /** « Renommer la rubrique » : le titre devient un champ ; Entrée valide, Échap annule, vide = titre d'origine. */
  function renameGroup(key) {
    var g = resolve(key);
    if (!g || !g.titleEl || g.renaming) { return; }
    toggleOpenOnly(g);
    g.renaming = true;
    var input = U.el('input', { type: 'text', class: 'cvs-acc-rename', maxlength: '60', value: g.titleEl.textContent, 'aria-label': 'Titre de la rubrique' });
    g.titleEl.style.display = 'none';
    g.titleEl.parentNode.insertBefore(input, g.titleEl.nextSibling);
    input.focus(); input.select();
    function finish(save) {
      if (!g.renaming) { return; }
      g.renaming = false;
      var v = input.value.replace(/\s+/g, ' ').trim();
      if (input.parentNode) { input.parentNode.removeChild(input); }
      g.titleEl.style.display = '';
      if (save) {
        if (g.rename) { g.rename(v); }
        else if (window.cvsApi && window.cvsApi.rename) { window.cvsApi.rename(menuKey(g), v); }
      }
      syncTitle(g);
    }
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); finish(true); } else if (e.key === 'Escape') { e.preventDefault(); finish(false); }
    });
    input.addEventListener('blur', function () { finish(true); });
    input.addEventListener('click', function (e) { e.stopPropagation(); });
  }

  /** Déplie le groupe en refermant les autres. */
  function toggleOpenOnly(g) {
    built.forEach(function (other) { if (other !== g && other.open) { apply(other, false); } });
    apply(g, true);
  }

  /**
   * ⠿ : glisser une ligne au-dessus / au-dessous d'une autre déplace la section dans le CV (même mécanisme que ⠿ dans
   * l'aperçu : window.cvsApi.move, d'un cran à la fois, dans la colonne du modèle).
   */
  function startDrag(g, e) {
    if (!window.cvsApi || !window.cvsApi.move || (e.button != null && e.button !== 0)) { return; }
    e.preventDefault(); e.stopPropagation();
    var key = menuKey(g);
    if (!window.cvsApi.info(key)) { U.toast('Cette section ne se déplace pas dans le modèle choisi.', 'error'); return; }
    document.documentElement.classList.add('cvs-dragging');
    g.header.classList.add('is-dragging');
    function onMove(ev) {
      var heads = built.filter(function (o) { return o.header.offsetParent !== null; });
      for (var i = 0; i < heads.length; i++) {
        var o = heads[i];
        if (o === g) { continue; }
        var r = o.header.getBoundingClientRect();
        if (ev.clientY >= r.top && ev.clientY <= r.bottom) {
          var before = heads.indexOf(o) < heads.indexOf(g);
          var info = window.cvsApi.info(key);
          if (info && ((before && info.canUp) || (!before && info.canDown))) { window.cvsApi.move(key, before ? -1 : 1); }
          return;
        }
      }
    }
    function end() {
      document.documentElement.classList.remove('cvs-dragging');
      g.header.classList.remove('is-dragging');
      document.removeEventListener('pointermove', onMove);
      document.removeEventListener('pointerup', end);
      document.removeEventListener('pointercancel', end);
    }
    document.addEventListener('pointermove', onMove);
    document.addEventListener('pointerup', end);
    document.addEventListener('pointercancel', end);
  }

  function apply(g, open) {
    g.open = open;
    g.body.forEach(function (el) { el.classList.toggle('cvs-acc-hidden', !open); });
    g.panel.classList.toggle('cvs-acc-open', open);
    g.header.classList.toggle('is-open', open);
    if (g.sub) { g.sub.classList.toggle('cvs-sub-collapsed', !open); }     // sous-titre masqué quand la rubrique est repliée (téléphone, § 20)
    refreshButton(g);
    queueStuck();
  }

  function refreshButton(g) {
    var empty = g.isEmpty();
    g.btn.innerHTML = (!g.open && empty) ? PLUS : CHEVRON;
    g.btn.setAttribute('aria-expanded', g.open ? 'true' : 'false');
    g.btn.setAttribute('aria-label', U.tr(g.open ? 'Replier {0}' : (empty ? 'Ajouter dans {0}' : 'Déplier {0}'), [U.tr(g.def.label)]));
    g.more.setAttribute('aria-label', U.tr('Options de {0}', [U.tr(g.def.label)]));
    g.header.classList.toggle('is-empty', empty && !g.open);
  }

  /* ─────────────── téléphone : titre collant + dépli qui amène la rubrique à l'écran ─────────────── */
  var mqMob = window.matchMedia ? window.matchMedia('(max-width:1024px)') : null;
  function isMobile() { return !!(mqMob && mqMob.matches); }

  /** Position (haut de la fenêtre) à laquelle le titre se colle : le `top` sticky donné par la feuille de style (hauteur de la barre du haut). */
  function stickTop(g) { return parseFloat(window.getComputedStyle(g.header).top) || 0; }

  /** Amène le titre de la rubrique sous la barre du haut (téléphone). `smooth` : défilement doux (dépli) ou immédiat (clic dans l'aperçu). */
  function revealHeader(g, smooth) {
    if (!isMobile()) { return; }
    var h = g.header, prevPos = h.style.position, prevTop = h.style.top, prevTf = h.style.transform;
    var stick = stickTop(g);                             // à lire AVANT de neutraliser « top »
    h.style.position = 'relative'; h.style.top = 'auto'; h.style.transform = 'none';   // mesure à la place naturelle (sans collage ni poussée), sans repeindre
    var natural = h.getBoundingClientRect().top;
    h.style.position = prevPos; h.style.top = prevTop; h.style.transform = prevTf;
    var y = Math.max(0, Math.round(natural + (window.pageYOffset || 0) - stick - 16));
    if (Math.abs(y - (window.pageYOffset || 0)) < 2) { return; }
    if (smooth && window.scrollTo && 'scrollBehavior' in document.documentElement.style) { window.scrollTo({ top: y, behavior: 'smooth' }); }
    else { window.scrollTo(0, y); }
  }

  /** Pose `is-stuck` sur le titre collé et pousse le titre « Informations personnelles » hors de l'écran quand le titre suivant arrive. */
  var stuckQueued = false;
  function syncStuck() {
    stuckQueued = false;
    var mobile = isMobile();
    built.forEach(function (g) {
      var stuck = false, push = 0;
      if (mobile && g.open && g.header.offsetParent !== null) {
        var cs = window.getComputedStyle(g.header);
        if (cs.position === 'sticky') {
          var top = parseFloat(cs.top) || 0, r = g.header.getBoundingClientRect();
          var natural = r.top - (g.push || 0);
          stuck = natural <= top + 1;
          if (stuck && g.limit && g.limit.offsetParent !== null) {
            var gap = g.limit.getBoundingClientRect().top - (top + g.header.offsetHeight);
            if (gap < 0) { push = gap; }
          }
        }
      }
      if (push !== g.push) { g.push = push; g.header.style.transform = push ? 'translateY(' + push + 'px)' : ''; }
      g.header.classList.toggle('is-stuck', stuck);
    });
  }
  function queueStuck() { if (!stuckQueued) { stuckQueued = true; (window.requestAnimationFrame || setTimeout)(syncStuck); } }
  window.addEventListener('scroll', queueStuck, { passive: true });
  window.addEventListener('resize', queueStuck);
  window.addEventListener('orientationchange', queueStuck);
  if (mqMob && mqMob.addEventListener) { mqMob.addEventListener('change', queueStuck); }

  /** Clic sur l'en-tête : plie/déplie ; une liste vide qu'on déplie reçoit un premier élément. */
  function toggleByUser(g) {
    var willOpen = !g.open;
    if (willOpen) { built.forEach(function (other) { if (other !== g && other.open) { apply(other, false); } }); }   // un seul groupe déplié
    apply(g, willOpen);
    var added = false;
    if (willOpen && g.def.list && g.isEmpty()) {
      var add = U.$('.btn-add-dyn', g.panel);
      if (add) { add.click(); added = true; }
      refreshButton(g);
    }
    // Téléphone : la rubrique dépliée se place sous la barre du haut (APRÈS l'ajout du premier élément, dont la mise au point fait défiler la page).
    if (willOpen) { if (added) { setTimeout(function () { revealHeader(g, false); }, 0); } else { revealHeader(g, true); } }
  }

  /* ───────────────────────────── ouverture / focus ───────────────────────────── */
  function resolve(key) { return byKey[key] || null; }

  function firstField(g) {
    if (g.first) { return g.first(); }
    if (g.def.list) {
      var first = U.$('.dyn-item', U.$(g.def.list, col));
      return first ? first.querySelector('input:not([type=hidden]):not([type=file]),textarea,select,.cv-rte') : null;
    }
    // Pour le profil, l'éditeur de texte enrichi remplace visuellement le champ.
    var f = U.$(g.def.focus, col);
    if (!f) { return null; }
    var rte = f.parentNode && f.parentNode.querySelector('.cv-rte');
    return rte || f;
  }

  /** Ouvre un groupe, ferme les autres (clic dans l'aperçu), le fait défiler et active son premier champ. */
  function focusSection(key, detail) {
    var g = resolve(key);
    if (!g) { return; }
    // Si le formulaire est masqué (aperçu en plein écran), on le réaffiche d'abord.
    document.body.classList.remove('cv-pane-full');
    built.forEach(function (other) { if (other !== g && other.open) { apply(other, false); } });
    apply(g, true);
    if (g.def.list && g.isEmpty()) { var add = U.$('.btn-add-dyn', g.panel); if (add) { add.click(); refreshButton(g); } }

    setTimeout(function () {
      var mobile = isMobile();      // téléphone : c'est la PAGE qui défile (la colonne du formulaire ne défile pas toute seule)
      if (mobile) { revealHeader(g, false); }
      else {
        var top = g.header.getBoundingClientRect().top - col.getBoundingClientRect().top + col.scrollTop - 12;
        col.scrollTo ? col.scrollTo({ top: Math.max(0, top), behavior: 'smooth' }) : (col.scrollTop = Math.max(0, top));
      }
      // Champ précis (module « target ») si le clic en désigne un ; sinon premier champ de la section.
      var field = (detail && Studio.target && Studio.target.resolve(g, detail)) || firstField(g);
      // clic sur un saut de page dans l'aperçu : on amène sa ligne « Saut de page » du formulaire (pour le déplacer ou le supprimer)
      if (detail && detail.breakIndex >= 0 && g.def.list) {
        var bl = U.$(g.def.list, col), rows = bl ? U.$$('.cvs-break-row', bl) : [];
        var brow = rows[detail.breakIndex] || null;
        if (brow) { field = brow.querySelector('.cvs-break-del') || brow; brow.classList.toggle('cvs-break-hit', false); void brow.offsetWidth; brow.classList.add('cvs-break-hit'); }
      }
      if (field && field.scrollIntoView && col.scrollTo && !mobile) {
        var fr = field.getBoundingClientRect(), cr = col.getBoundingClientRect();
        col.scrollTo({ top: Math.max(0, col.scrollTop + (fr.top - cr.top) - col.clientHeight / 3), behavior: 'smooth' });
      }
      if (field && field.focus) { try { field.focus({ preventScroll: true }); } catch (e) { field.focus(); } }
      flash(g);
    }, 40);
  }

  /** Halo discret pour montrer à l'utilisateur où il a atterri. */
  function flash(g) {
    g.panel.classList.remove('cvs-flash');
    void g.panel.offsetWidth;                  // relance l'animation CSS
    g.panel.classList.add('cvs-flash');
    setTimeout(function () { g.panel.classList.remove('cvs-flash'); }, 1400);
  }

  Studio.bus.on('section:focus', function (d) { focusSection(d.section, d); });

  // Un champ qui reçoit le focus dans un groupe replié (validation, annulation…) déplie ce groupe.
  col.addEventListener('focusin', function (e) {
    built.forEach(function (g) {
      if (!g.open && g.body.some(function (el) { return el.contains(e.target); })) { apply(g, true); }
    });
  });
  // Mise à jour du « + » quand on ajoute / supprime des éléments.
  Studio.bus.on('form:changed', function () { built.forEach(refreshButton); built.forEach(syncBadge); });
  Studio.bus.on('i18n:changed', function () { built.forEach(refreshButton); });   // aria-label composés (« Déplier {0} »…) dans la nouvelle langue
  Studio.bus.on('secopts:restored', function () { built.forEach(syncBadge); built.forEach(syncCol); });
  ['preview:rendered', 'template:changed', 'secopts:changed'].forEach(function (ev) { Studio.bus.on(ev, function () { built.forEach(syncCol); }); });

  /**
   * Efface le contenu d'une section (liste : toutes les entrées ; profil : le texte). Renvoie false si la section
   * n'est pas effaçable (ex. informations personnelles). L'enregistrement n'a lieu que si l'utilisateur enregistre.
   */
  function clearSection(key) {
    var g = resolve(key);
    if (!g) { return false; }
    if (g.clear) { return g.clear(); }
    if (g.def.list) {
      var btns = [].slice.call(U.$(g.def.list, col).querySelectorAll('.btn-dyn-remove'));
      // « Effacer le contenu » est déjà une demande explicite : on marque le clic pour que la confirmation d'un seul élément (cv-editor) ne s'ouvre pas pour chacun.
      btns.forEach(function (b) { b.setAttribute('data-confirmed', '1'); b.click(); b.removeAttribute('data-confirmed'); });
      setTimeout(function () { refreshButton(g); Studio.bus.emit('form:changed', { source: 'clear' }); }, 320);
      return true;
    }
    if (g.def.key === 'profil') {
      var ta = U.$(g.def.focus, col);
      if (!ta) { return false; }
      ta.value = '';
      ta.dispatchEvent(new Event('input', { bubbles: true }));
      return true;
    }
    return false;
  }

  /* ──────────────────────── surbrillance au survol d'une section dans l'aperçu ──────────────────────── */
  Studio.bus.on('section:hover', function (d) {
    built.forEach(function (g) { g.header.classList.remove('is-hover'); });
    var g = d && d.section ? resolve(d.section) : null;
    if (g) { g.header.classList.add('is-hover'); }
  });

  /* ───────────────────────────────────── sauts de page dans les listes ───────────────────────────────────── */
  function count(key) {
    var g = resolve(key);
    if (!g) { return 0; }
    if (g.count) { return g.count(); }
    return g.def.list ? U.$$('.dyn-item', U.$(g.def.list, col)).length : 0;
  }

  /** (Re)dessine les lignes « Saut de page » dans les listes d'entrées du formulaire (une ligne = un saut enregistré). */
  function decorateBreaks() {
    if (!Studio.secopts) { return; }
    built.forEach(function (g) {
      if (!g.def.list) { return; }
      var list = U.$(g.def.list, col);
      if (!list) { return; }
      U.$$('.cvs-break-row', list).forEach(function (r) { r.parentNode.removeChild(r); });
      var key = menuKey(g), items = U.$$('.dyn-item', list), n = items.length;
      // Sauts de page visibles AUSSI quand la rubrique est repliée (21/12/2026, D-056) : mêmes lignes (flèches, corbeille),
      // dans un bloc placé sous le titre, hors du contenu replié ; masqué quand la rubrique est ouverte (les lignes sont alors dans la liste).
      var fold = g.breakBox;
      if (!fold) {
        fold = g.breakBox = U.el('div', { class: 'cvs-break-folded', role: 'group', 'aria-label': 'Sauts de page de cette rubrique' });
        var after = g.sub && g.sub.parentNode === g.panel ? g.sub : g.header;
        g.panel.insertBefore(fold, after.nextSibling);
      }
      while (fold.firstChild) { fold.removeChild(fold.firstChild); }
      Studio.secopts.breaks(key).forEach(function (idx) {
        if (idx > n) { return; }
        var row = Studio.secopts.breakRow(key, idx, n);
        if (idx < n) { list.insertBefore(row, items[idx]); } else { list.appendChild(row); }
        var copy = Studio.secopts.breakRow(key, idx, n);
        var where = idx < n ? entryName(items[idx]) : '';
        copy.querySelector('.cvs-break-lbl').textContent = idx < n ? (where ? 'Saut de page avant « ' + where + ' »' : 'Saut de page avant l’entrée ' + (idx + 1)) : 'Saut de page après la dernière entrée';
        fold.appendChild(copy);
      });
      fold.hidden = !fold.firstChild;
    });
  }
  var redrawBreaks = U.debounce(decorateBreaks, 40);
  /** Premier texte saisi d'une entrée (intitulé, diplôme…), raccourci : sert à dire où se trouve le saut quand la rubrique est repliée. */
  function entryName(item) {
    var f = item ? U.$$('input[type=text],input:not([type]),textarea', item).filter(function (i) { return i.value.trim(); })[0] : null;
    var t = f ? f.value.trim() : '';
    return t.length > 40 ? t.slice(0, 39) + '…' : t;
  }
  Studio.bus.on('form:changed', redrawBreaks);
  Studio.bus.on('secopts:changed', redrawBreaks);
  Studio.bus.on('secopts:restored', function () { redrawBreaks(); built.forEach(syncTitle); });
  Studio.bus.on('form:changed', function () { built.forEach(syncTitle); });

  /* ───────────────────────────── sections ajoutées (studio.extras.js) ───────────────────────────── */
  /**
   * Inscrit un panneau créé par un autre module dans l'accordéon.
   * def : { key, label }   found : { header, body[], panel, empty(), first(), clear(), count(), rename(text), getTitle() }
   */
  function register(def, found) {
    if (byKey[def.key]) { return byKey[def.key]; }
    def.keys = def.keys || [def.key];
    var g = makeGroup(def, found);
    g.first = found.first || null; g.clear = found.clear || null; g.count = found.count || null;
    g.getTitle = found.getTitle || null;
    syncTitle(g);
    apply(g, true);
    return g;
  }
  function unregister(key) {
    var g = byKey[key];
    if (!g) { return; }
    built = built.filter(function (o) { return o !== g; });
    Object.keys(byKey).forEach(function (k) { if (byKey[k] === g) { delete byKey[k]; } });
  }

  /**
   * Rattache un élément ajouté après coup (rangée « Suggestions de l'IA »…) à un groupe : il suit désormais son pli / dépli.
   * `replaces` (facultatif) = élément du corps que le nouveau remplace (ex. le bouton « Ajouter » mis dans une rangée).
   */
  function mount(key, el, replaces) {
    var g = resolve(key);
    if (!g || !el) { return false; }
    var i = replaces ? g.body.indexOf(replaces) : -1;
    if (i >= 0) { g.body[i] = el; replaces.classList.remove('cvs-acc-hidden'); }     // l'ancien élément est désormais DANS le nouveau : c'est lui qui porte le pli
    else { g.body.push(el); }
    el.classList.toggle('cvs-acc-hidden', !g.open);
    return true;
  }
  function unmount(key, el) {
    var g = resolve(key);
    if (g) { g.body = g.body.filter(function (x) { return x !== el; }); }
  }

  build();
  queueStuck();

  return {
    mount: mount,
    unmount: unmount,
    clear: clearSection,
    count: count,
    rename: renameGroup,
    register: register,
    unregister: unregister,
    listEl: function (k) { var g = resolve(k); return g && g.def.list ? U.$(g.def.list, col) : null; },
    refresh: function (k) { var g = resolve(k); if (g) { refreshButton(g); syncTitle(g); } },
    keys: function () { return Object.keys(byKey); },
    isOpen: function (k) { var g = resolve(k); return !!(g && g.open); },
    open: function (k) { var g = resolve(k); if (g) { toggleOpenOnly(g); } },
    close: function (k) { var g = resolve(k); if (g) { apply(g, false); } },
    toggle: function (k) { var g = resolve(k); if (g) { toggleByUser(g); } },
    focus: function (k, detail) { focusSection(k, detail); },
    /**
     * Clés de section (data-cv-section des modèles) du groupe du formulaire qui CONTIENT `el`, ou [] : sert à faire défiler l'aperçu
     * jusqu'à la zone du champ sélectionné (studio.preview.js › follow). Les groupes « identité » et « profil » partagent un panneau :
     * on compare avec leur titre et leur corps, pas avec le panneau.
     */
    keysOf: function (el) {
      if (!el || !el.nodeType) { return []; }
      for (var i = 0; i < built.length; i++) {
        var g = built[i];
        if ((g.header && g.header.contains(el)) || (g.body || []).some(function (b) { return b && b.contains && b.contains(el); })) { return (g.def.keys || [g.def.key]).slice(); }
      }
      return [];
    },
  };
});
