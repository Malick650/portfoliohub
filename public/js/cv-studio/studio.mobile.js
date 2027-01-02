/**
 * CV STUDIO — module « mobile » : l'aperçu en plein écran sur téléphone et tablette (≤ 1024 px)
 * ─────────────────────────────────────────────────────────────────────────────
 * Sur ordinateur, le formulaire est à gauche et l'aperçu à droite. Sur un écran étroit il n'y a pas la place : le formulaire
 * occupe tout l'écran et l'aperçu s'ouvre SUR DEMANDE, en plein écran, comme sur l'application de référence :
 *
 *   • un bouton flottant « Voir le CV » en bas à droite (au-dessus du formulaire) et, à sa gauche, un bouton « Modèles » :
 *     il ouvre une feuille avec tous les modèles (une rangée qui défile à l'horizontale) ; un appui sur un modèle l'applique ET referme la feuille ;
 *   • l'écran « Aperçu » : flèche de retour, titre, bouton Télécharger, le CV en direct, et en bas la barre d'outils
 *     (Modèles · Police · Espacement · Mise en page · Couleurs) dont les panneaux s'ouvrent en feuille depuis le bas ;
 *   • un appui sur une section la SÉLECTIONNE (cadre + ⠿ pour la déplacer + ⋮ pour ses options) ; l'étiquette « ✎ Modifier »
 *     du cadre referme l'aperçu et amène au champ correspondant (le pont de l'iframe, preview-bridge.js, gère le mode tactile).
 *
 * Ce module ne rend rien lui-même : il réutilise l'aperçu (studio.preview.js), la barre d'outils (studio.toolbar.js) et le menu ⋮
 * des sections (studio.sectionmenu.js). Il ajoute seulement le bouton flottant, l'en-tête de l'écran et la logique ouvrir / fermer.
 *
 * Détails d'usage :
 *   • le geste « retour » du téléphone (ou Échap) referme l'aperçu au lieu de quitter l'éditeur (une entrée d'historique est ajoutée) ;
 *   • les deux indications (bulle sur le bouton, phrase dans l'aperçu) ne s'affichent qu'une fois (localStorage, facultatif) ;
 *   • si la fenêtre devient large (rotation d'une tablette), l'écran se referme tout seul : l'aperçu est alors à côté du formulaire.
 *
 * API (Studio.mobile) : open()  close()  isOpen()  openModels()  closeModels()  modelsOpen()
 * Aucun effet sur ordinateur : tout est masqué par la feuille de style (section 18 de cv-studio.css) et rien n'est écouté.
 */
PHCvStudio.define('mobile', function (Studio) {
  'use strict';
  var U = Studio.util;
  var doc = document, body = doc.body;
  var panel = U.$('.cv-preview-panel');
  if (!panel || !body.classList.contains('cv-editor-mode')) { return {}; }      // page « liste des CV » : pas d'éditeur, pas d'aperçu

  var OPEN = 'cv-mob-prev';
  var STORE_TIP = 'ph_cv_mp_tip', STORE_HINT = 'ph_cv_mp_hint';
  var mq = window.matchMedia ? window.matchMedia('(max-width:1024px)') : null;
  var isOpen = false, pushed = false, scrollY = 0;

  var ICON = {
    eye: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
    back: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>',
    models: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5"/></svg>',
    close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    down: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
  };

  /* ─────────────────────────── stockage facultatif (une seule fois) ─────────────────────────── */
  function seen(key) { try { return window.localStorage.getItem(key) === '1'; } catch (e) { return false; } }
  function remember(key) { try { window.localStorage.setItem(key, '1'); } catch (e) { /* stockage indisponible : l'indication reviendra */ } }

  /* ─────────────────────────────────── éléments ─────────────────────────────────── */
  var fab = U.el('button', { type: 'button', class: 'cv-mp-fab', id: 'cvMpFab', 'aria-label': 'Voir l’aperçu du CV', 'aria-haspopup': 'dialog' }, [
    U.el('span', { class: 'cv-mp-fab-ico', html: ICON.eye }), U.el('span', { class: 'cv-mp-fab-txt', text: 'Voir le CV' }),
  ]);
  // Bouton « Modèles » : à gauche de « Voir le CV » (même rangée flottante).
  var modelsBtn = U.el('button', { type: 'button', class: 'cv-mp-models', id: 'cvMpModels', 'aria-label': 'Modèles de CV', 'aria-haspopup': 'dialog', 'aria-expanded': 'false' }, [
    U.el('span', { class: 'cv-mp-models-ico', html: ICON.models }), U.el('span', { class: 'cv-mp-models-txt', text: 'Modèles' }),
  ]);
  var dock = U.el('div', { class: 'cv-mp-dock' }, [modelsBtn, fab]);
  var tip = U.el('div', { class: 'cv-mp-tip', role: 'status', hidden: true, text: 'Voyez votre CV se construire en direct' });
  var head = U.el('div', { class: 'cv-mp-head' }, [
    U.el('button', { type: 'button', class: 'cv-mp-back', 'data-mp': 'close', 'aria-label': 'Retour au formulaire', html: ICON.back }),
    U.el('span', { class: 'cv-mp-title', text: 'Aperçu' }),
    U.el('button', { type: 'button', class: 'cv-mp-dl', 'data-mp': 'download', 'aria-label': 'Télécharger le CV' }, [
      U.el('span', { class: 'cv-mp-dl-ico', html: ICON.down }), U.el('span', { class: 'cv-mp-dl-txt', text: 'Télécharger' }),
    ]),
  ]);
  var hint = U.el('div', { class: 'cv-mp-hint', role: 'status', hidden: true, text: 'Touchez une section pour la sélectionner, la déplacer ou la modifier.' });

  var editBtn = U.el('button', { type: 'button', class: 'cv-mp-edit', hidden: true, text: '✎ Modifier' });
  editBtn.addEventListener('click', function () { if (Studio.preview && Studio.preview.edit) { Studio.preview.edit(); } });
  Studio.bus.on('preview:selected', function (s) {
    editBtn.hidden = !isOpen || !s.section;
    if (!editBtn.hidden) { hint.hidden = true; }
    editBtn.textContent = '✎ Modifier' + (s.label ? ' · ' + s.label : '');
  });

  body.appendChild(dock);
  body.appendChild(tip);
  panel.insertBefore(head, panel.firstChild);
  panel.appendChild(hint);
  panel.appendChild(editBtn);
  panel.setAttribute('role', 'dialog');
  panel.setAttribute('aria-label', 'Aperçu du CV');


  /* ─────────────────── feuille « Modèles » (écran du formulaire) ───────────────────
     Un appui sur « Modèles » ouvre une feuille avec tous les modèles sur UNE rangée qui défile à l'HORIZONTALE (pas de grille) ;
     un appui sur l'un d'eux l'applique et referme la feuille.
     Le changement passe par Studio.form.setTemplate (mêmes règles que sur ordinateur : modèle verrouillé → fenêtre d'abonnement). */
  var sheet = null, sheetCards = {}, sheetOpen = false, sheetPushed = false;

  function buildSheet() {
    var grid = U.el('div', { class: 'cv-mps-list', role: 'listbox', 'aria-orientation': 'horizontal', 'aria-label': 'Modèles de CV' });
    (Studio.boot.templates || []).forEach(function (t) {
      var thumb = t.thumb
        ? U.el('img', { src: t.thumb, alt: '', loading: 'lazy', draggable: 'false' })
        : U.el('span', { class: 'cv-mps-mock', style: 'background:' + ((t.defaults && t.defaults.accent) || '#64748b') }, [U.el('b', { text: (t.name || '?').charAt(0) })]);
      var badge = t.locked ? U.el('span', { class: 'cv-mps-badge', text: t.planName || 'Premium' }) : null;
      var card = U.el('button', { type: 'button', class: 'cv-mps-card', role: 'option', 'data-id': t.id, 'aria-selected': 'false' }, [
        U.el('span', { class: 'cv-mps-thumb' }, [thumb, badge]),
        U.el('span', { class: 'cv-mps-name', text: t.name }),
      ]);
      card.addEventListener('click', function () {
        if (!Studio.form || !Studio.form.setTemplate(t.id)) { U.toast('Ce modèle n’est pas disponible.', 'error'); return; }
        closeModels();                                  // « on sélectionne, on referme »
      });
      sheetCards[t.id] = card;
      grid.appendChild(card);
    });
    var box = U.el('div', { class: 'cv-mps-box', role: 'dialog', 'aria-modal': 'true', 'aria-label': 'Modèles de CV' }, [
      U.el('div', { class: 'cv-mps-grab', 'aria-hidden': 'true' }),
      U.el('div', { class: 'cv-mps-head' }, [
        U.el('span', { class: 'cv-mps-title', text: 'Modèles' }),
        U.el('button', { type: 'button', class: 'cv-mps-x', 'data-mps': 'close', 'aria-label': 'Fermer', html: ICON.close }),
      ]),
      grid,
    ]);
    var wrap = U.el('div', { class: 'cv-mps', hidden: true }, [U.el('div', { class: 'cv-mps-back', 'data-mps': 'close' }), box]);
    wrap.addEventListener('click', function (e) {
      var c = e.target.closest ? e.target.closest('[data-mps="close"]') : null;
      if (c) { closeModels(); }
    });
    body.appendChild(wrap);
    return wrap;
  }

  function markSelected() {
    var id = Studio.form ? String(Studio.form.getTemplateId()) : '';
    Object.keys(sheetCards).forEach(function (k) {
      var on = String(k) === id;
      sheetCards[k].classList.toggle('is-selected', on);
      sheetCards[k].setAttribute('aria-selected', on ? 'true' : 'false');
    });
    return sheetCards[id] || null;
  }

  function openModels() {
    if (sheetOpen || isOpen) { return; }
    if (!sheet) { sheet = buildSheet(); }
    sheetOpen = true;
    if (Studio.preview && Studio.preview.prepare) { Studio.preview.prepare(); }   // chaque modèle est prêt avant d'être choisi (D-138)
    hideTip();
    if (Studio.topbar && Studio.topbar.closeMenus) { Studio.topbar.closeMenus(); }
    sheet.hidden = false;
    body.classList.add('cv-mps-open');
    modelsBtn.setAttribute('aria-expanded', 'true');
    var sel = markSelected();
    var list = sheet.querySelector('.cv-mps-list');
    if (sel && list) { list.scrollLeft = Math.max(0, sel.offsetLeft - (list.clientWidth - sel.offsetWidth) / 2); }   // le modèle choisi est centré dans la rangée
    // Le geste « retour » du téléphone referme la feuille (et non l'éditeur).
    try { window.history.pushState({ cvMobModels: true }, ''); sheetPushed = true; } catch (e) { sheetPushed = false; }
  }

  function hideModels() {
    if (!sheetOpen) { return; }
    sheetOpen = false;
    if (sheet) { sheet.hidden = true; }
    body.classList.remove('cv-mps-open');
    modelsBtn.setAttribute('aria-expanded', 'false');
  }

  function closeModels() {
    if (!sheetOpen) { return; }
    if (sheetPushed && window.history.state && window.history.state.cvMobModels) {
      sheetPushed = false;
      hideModels();
      window.history.back();                          // retire l'entrée d'historique ajoutée à l'ouverture
      return;
    }
    sheetPushed = false;
    hideModels();
  }
  window.addEventListener('popstate', function () { if (sheetOpen) { sheetPushed = false; hideModels(); } });
  modelsBtn.addEventListener('click', function () { if (sheetOpen) { closeModels(); } else { openModels(); } });
  // Modèle choisi : la carte se marque, puis la feuille se referme toute seule (lot A, 12/12/2026) — bref délai pour voir la sélection.
  Studio.bus.on('template:changed', function () { if (sheet) { markSelected(); } if (sheetOpen) { setTimeout(closeModels, 220); } });
  if (mq && mq.addEventListener) { mq.addEventListener('change', function () { if (!mq.matches && sheetOpen) { sheetPushed = false; hideModels(); } }); }

  /* ─────────────────────────────── ouvrir / fermer ─────────────────────────────── */
  function hideTip() { if (!tip.hidden) { tip.hidden = true; remember(STORE_TIP); } }

  function showHintOnce() {
    if (seen(STORE_HINT)) { return; }
    remember(STORE_HINT);
    hint.hidden = false;
    setTimeout(function () { hint.hidden = true; }, 6500);
  }

  function open() {
    if (isOpen) { return; }
    if (sheetOpen) { sheetPushed = false; hideModels(); }
    isOpen = true;
    tip.hidden = true; remember(STORE_TIP);            // l'utilisateur a trouvé le bouton : la bulle ne reviendra plus
    scrollY = window.pageYOffset || 0;
    body.classList.add(OPEN);
    fab.setAttribute('aria-expanded', 'true');
    if (Studio.topbar && Studio.topbar.closeMenus) { Studio.topbar.closeMenus(); }
    if (Studio.preview && Studio.preview.touch) { Studio.preview.touch(true); Studio.preview.refresh(0); }
    if (Studio.preview && Studio.preview.revealLast) { Studio.preview.revealLast(); }     // l'aperçu s'ouvre sur la zone du dernier champ modifié
    // Le geste « retour » du téléphone referme l'aperçu au lieu de quitter l'éditeur (les modifications non enregistrées seraient perdues).
    try { window.history.pushState({ cvMobPrev: true }, ''); pushed = true; } catch (e) { pushed = false; }
    showHintOnce();
  }

  /** Referme l'écran sans toucher à l'historique (appelée aussi par le geste retour). */
  function hide() {
    if (!isOpen) { return; }
    isOpen = false;
    body.classList.remove(OPEN);
    fab.setAttribute('aria-expanded', 'false');
    hint.hidden = true;
    editBtn.hidden = true;
    if (Studio.toolbar && Studio.toolbar.close) { Studio.toolbar.close(); }
    closeSectionMenu();
    if (Studio.preview && Studio.preview.touch) { Studio.preview.touch(false); }
    window.scrollTo(0, scrollY);                       // le formulaire est retrouvé où on l'avait laissé
  }

  function close() {
    if (!isOpen) { return; }
    if (pushed && window.history.state && window.history.state.cvMobPrev) {
      pushed = false;
      window.history.back();                           // déclenche popstate → hide()
      return;
    }
    pushed = false;
    hide();
  }

  window.addEventListener('popstate', function () { if (isOpen) { pushed = false; hide(); } });
  doc.addEventListener('keydown', function (e) { if (e.key === 'Escape' && sheetOpen) { closeModels(); return; } });
  doc.addEventListener('keydown', function (e) { if (e.key === 'Escape' && isOpen && !doc.querySelector('.cvm, .cv-pop:not([hidden])')) { close(); } });
  if (mq && mq.addEventListener) { mq.addEventListener('change', function () { if (!mq.matches && isOpen) { pushed = false; hide(); } }); }

  /* ─────────────────────────────────── boutons ─────────────────────────────────── */
  fab.addEventListener('click', open);
  head.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-mp]') : null;
    if (!b) { return; }
    if (b.getAttribute('data-mp') === 'close') { close(); }
    else if (b.getAttribute('data-mp') === 'download') {
      var dl = U.$('[data-studio-action="download"]');            // même action que le bouton de la barre du haut
      if (dl) { dl.click(); }
    }
  });
  tip.addEventListener('click', hideTip);

  /* Le menu ⋮ d'une section se referme au moindre appui ailleurs. Sur téléphone, le « mousedown » sur lequel s'appuie le menu n'est pas
     toujours émis (zone vide) : on ferme donc aussi à l'appui (« pointerdown ») sur la page, et à l'appui dans l'aperçu (autre document). */
  function closeSectionMenu() { if (Studio.sectionmenu && Studio.sectionmenu.close) { Studio.sectionmenu.close(); } }
  doc.addEventListener('pointerdown', function (e) {
    if (isOpen && !(e.target.closest && e.target.closest('.cvm'))) { closeSectionMenu(); }
  }, true);
  Studio.bus.on('ui:dismiss', function () { if (isOpen) { closeSectionMenu(); } });

  /* « ✎ Modifier » dans l'aperçu : on referme l'écran puis on amène au champ que le module « sections » vient d'activer. */
  Studio.bus.on('section:focus', function () {
    if (!isOpen) { return; }
    close();
    setTimeout(function () {
      var a = doc.activeElement;
      var editable = a && a !== body && (/^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName) || a.isContentEditable);
      if (editable && a.scrollIntoView) { a.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
    }, 260);
  });

  /* ───────── bulle de découverte sur le bouton flottant : une seule fois, après un court délai ───────── */
  if (mq && mq.matches && !seen(STORE_TIP)) {
    setTimeout(function () { if (!isOpen && tip.hidden) { tip.hidden = false; setTimeout(hideTip, 7000); } }, 1800);
  }
  // Dès que l'utilisateur écrit, la bulle n'a plus lieu d'être.
  doc.addEventListener('focusin', function (e) { if (e.target && /^(INPUT|TEXTAREA)$/.test(e.target.tagName)) { hideTip(); } });

  return { open: open, close: close, isOpen: function () { return isOpen; }, openModels: openModels, closeModels: closeModels, modelsOpen: function () { return sheetOpen; } };
});
