/**
 * PAGE « LETTRES DE MOTIVATION » — comportement de la liste (grille / liste, vignettes, menu ⋮, création, renommer, supprimer, aperçu, partage)
 * ─────────────────────────────────────────────────────────────────────────────
 * Balisage : resources/views/user/partials/letter-list.php · Styles : public/css/letter-list.css (+ cv-list.css pour le menu ⋮ et les fenêtres) · Doc : docs/LETTRES.md
 * Autonome (ES5, aucune dépendance) : la page n'embarque pas le « CV Studio ». La fenêtre « Partager » est celle de public/js/share-modal.js.
 *
 * Données de la page : window.PH_LETTERS = { base, urls:{create, rename, duplicate, remove, offers, offer}, cvs:[{id,label}], langs:{fr:'Français',…}, max, autoNew }
 *   — les adresses contenant {id} sont complétées ici ; rien n'est construit à partir de texte saisi.
 *
 * Présentations : tiles = grille (défaut) · rows = liste ; classe `ll-mode-<mode>` posée sur <body> (script en tête du composant, avant l'affichage) ;
 *   choix mémorisé dans localStorage `ph_letter_view` (toujours en try/catch : le stockage peut être indisponible ; l'ancienne valeur « cards » = grille).
 * Vignettes : chaque carte contient la VRAIE lettre (cadre de même origine, taille réelle de la feuille) ; fit() la réduit (transform: scale) à la largeur de la carte.
 * « Modifié il y a … » : recalculé ici toutes les minutes à partir de l'attribut datetime du <time>.
 * Écouteurs DÉLÉGUÉS sur document : la zone data-live="letterList" est remplacée par le rafraîchissement en direct (PH_LIVE) — des écouteurs
 *   posés sur les boutons seraient perdus. Après chaque remplacement (événement `live:updated`) on ré-applique l'état du sélecteur.
 * Tout texte inséré dans le DOM l'est avec textContent (jamais innerHTML avec une donnée du serveur).
 */
(function () {
  'use strict';
  var CFG = window.PH_LETTERS || {};
  var URLS = CFG.urls || {};
  var KEY = 'ph_letter_view';
  var MODES = ['tiles', 'rows'];
  var doc = document;

  /* ───────────────────────────── utilitaires ───────────────────────────── */
  function $(sel, ctx) { return (ctx || doc).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); }
  function closest(node, sel) {
    while (node && node.nodeType === 1) { if (node.matches ? node.matches(sel) : node.msMatchesSelector(sel)) { return node; } node = node.parentNode; }
    return null;
  }
  function el(tag, attrs, kids) {
    var n = doc.createElement(tag), k;
    for (k in (attrs || {})) {
      if (!Object.prototype.hasOwnProperty.call(attrs, k)) { continue; }
      if (k === 'text') { n.textContent = attrs[k]; } else if (k === 'html') { n.innerHTML = attrs[k]; } else if (attrs[k] === true) { n.setAttribute(k, ''); } else if (attrs[k] !== false && attrs[k] != null) { n.setAttribute(k, attrs[k]); }
    }
    (kids || []).forEach(function (c) { if (c) { n.appendChild(c); } });
    return n;
  }
  function url(tpl, id) { return String(tpl || '').replace('{id}', encodeURIComponent(id)); }
  function isSheet() { return window.matchMedia && window.matchMedia('(max-width:640px)').matches; }
  function isTouch() { return window.matchMedia && window.matchMedia('(pointer:coarse)').matches; }
  function toast(msg, type) {
    if (typeof window.showToast === 'function') { window.showToast(msg, type); return; }
    var t = $('#toast'); if (!t) { return; }
    var m = $('#toastMsg'); (m || t).textContent = msg;
    t.className = 'toast show ' + (type || 'success');
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.remove('show'); }, 3200);
  }
  function api(method, u, body) {
    var opt = { method: method, headers: { Accept: 'application/json' } };
    if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(u, opt).then(function (r) {
      return r.json().catch(function () { return { success: false, message: 'Réponse inattendue du serveur.' }; });
    });
  }
  function refreshList() {
    if (window.PH_LIVE && typeof window.PH_LIVE.refresh === 'function') {
      try { window.PH_LIVE.broadcast({ kind: 'lettre' }); } catch (e) { /* sans canal : seule cette page est mise à jour */ }
      window.PH_LIVE.refresh();
    } else { window.location.reload(); }
  }
  function svg(inner) {
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + inner + '</svg>';
  }
  var ICON = {
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    eye: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    share: '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
    type: '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/>',
    copy: '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/>',
    download: '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
    trash: '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>',
    x: '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
    ext: '<path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>'
  };

  /* ───────────────────────────── présentation ───────────────────────────── */
  function norm(v) { return MODES.indexOf(v) > -1 ? v : 'tiles'; }
  function read() { try { return norm(localStorage.getItem(KEY)); } catch (e) { return 'tiles'; } }
  function write(v) { try { localStorage.setItem(KEY, v); } catch (e) { /* stockage indisponible : on ignore */ } }
  function apply(mode) {
    mode = norm(mode);
    MODES.forEach(function (m) { doc.body.classList.toggle('ll-mode-' + m, m === mode); });
    $$('.ll .ll-switch button[data-view]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-view') === mode ? 'true' : 'false'); });
    fit();
  }

  /* ───────────────────────────── vignettes + dates ───────────────────────────── */
  /** Réduit chaque feuille (taille réelle de la page) à la largeur de sa carte. */
  function fit() {
    $$('.ll .ll-sheet').forEach(function (sh) {
      var box = sh.parentNode && sh.parentNode.parentNode;   // .ll-open → .ll-media
      var w = box ? box.clientWidth : 0, pw = parseInt(sh.getAttribute('data-pw'), 10) || 794;
      if (w > 0) { sh.style.transform = 'scale(' + (w / pw).toFixed(5) + ')'; }
    });
  }
  /** « il y a 3 minutes » (même règle que le serveur : au-delà de 30 jours, la date). */
  function rel(iso) {
    var t = Date.parse(iso); if (isNaN(t)) { return ''; }
    var d = Math.max(0, Math.floor((Date.now() - t) / 1000)), n;
    if (d < 60) { return 'il y a quelques secondes'; }
    if (d < 3600) { n = Math.floor(d / 60); return 'il y a ' + (n <= 1 ? 'une minute' : n + ' minutes'); }
    if (d < 86400) { n = Math.floor(d / 3600); return 'il y a ' + (n <= 1 ? 'une heure' : n + ' heures'); }
    if (d < 86400 * 30) { n = Math.floor(d / 86400); return 'il y a ' + (n <= 1 ? 'un jour' : n + ' jours'); }
    var x = new Date(t); function p(v) { return (v < 10 ? '0' : '') + v; }
    return 'le ' + p(x.getDate()) + '/' + p(x.getMonth() + 1) + '/' + x.getFullYear();
  }
  function ages() {
    $$('.ll time[datetime]').forEach(function (n) { var r = rel(n.getAttribute('datetime')); if (r) { n.textContent = 'Modifié ' + r; } });
  }

  /* ───────────────────────────── données d'une ligne ───────────────────────────── */
  function readItem(li) {
    return {
      id: parseInt(li.getAttribute('data-lt-id'), 10) || 0,
      name: li.getAttribute('data-name') || '',
      edit: li.getAttribute('data-edit') || '',
      view: li.getAttribute('data-view') || '',
      print: li.getAttribute('data-print') || '',
      shared: li.getAttribute('data-shared') === '1',
      canDup: li.getAttribute('data-can-dup') === '1'
    };
  }

  /* ───────────────────────────── actions simples ───────────────────────────── */
  function edit(d) { if (d.edit) { window.location.href = d.edit; } }
  function share(d) { if (typeof window.openCollabModal === 'function') { window.openCollabModal('lettre', d.id, d.name || 'Lettre'); } }
  function download(d) { if (d.print) { window.open(d.print, '_blank', 'noopener'); } }

  var busy = false;
  function duplicate(d) {
    if (busy) { return; }
    busy = true;
    api('POST', url(URLS.duplicate, d.id), {}).then(function (r) {
      if (!r || !r.success) { throw new Error((r && r.message) || 'Échec'); }
      toast('Lettre dupliquée.', 'success');
      refreshList();
    }).catch(function (e) { toast(e.message || 'Échec', 'error'); })
      .then(function () { busy = false; });
  }

  /* ───────────────────────────── menu ⋮ ───────────────────────────── */
  var menu = null, scrim = null, mctx = null;

  function ensureMenu() {
    if (menu) { return; }
    scrim = el('div', { class: 'cvl-scrim', hidden: true });
    menu = el('div', { class: 'cvl-menu', role: 'menu', 'aria-label': 'Actions de la lettre', hidden: true });
    doc.body.appendChild(scrim);
    doc.body.appendChild(menu);
    scrim.addEventListener('click', function () { closeMenu(); });
    menu.addEventListener('click', function (e) {
      var b = closest(e.target, '[data-mi]');
      if (!b) { return; }
      var d = mctx && mctx.d;
      closeMenu(true);
      if (!d) { return; }
      var k = b.getAttribute('data-mi');
      if (k === 'edit') { edit(d); } else if (k === 'view') { preview(d); } else if (k === 'share') { share(d); }
      else if (k === 'rename') { openRename(d); } else if (k === 'duplicate') { duplicate(d); }
      else if (k === 'download') { download(d); } else if (k === 'delete') { openDelete(d); }
    });
    menu.addEventListener('keydown', function (e) {
      var items = $$('[data-mi]', menu), i = items.indexOf(doc.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); items[(i + 1) % items.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
      else if (e.key === 'Home') { e.preventDefault(); items[0].focus(); }
      else if (e.key === 'End') { e.preventDefault(); items[items.length - 1].focus(); }
      else if (e.key === 'Tab') { closeMenu(); }
    });
  }

  /** [clé, libellé, icône, variante] — « Supprimer » est séparé et en rouge ; réservé au propriétaire. */
  function menuItems(d) {
    // Même ordre que cv.fr : Modifier · Renommer · Aperçu │ Partager · Dupliquer · Télécharger │ Supprimer
    var l = [];
    if (d.edit) { l.push(['edit', 'Modifier', 'edit']); }
    if (!d.shared) { l.push(['rename', 'Renommer', 'type']); }
    l.push(['view', 'Aperçu', 'eye']);
    if (!d.shared) {
      l.push(['sep']);
      l.push(['share', 'Partager', 'share']);
      if (d.canDup) { l.push(['duplicate', 'Dupliquer', 'copy']); }
      l.push(['download', 'Télécharger', 'download']);
      l.push(['sep']);
      l.push(['delete', 'Supprimer', 'trash', 'danger']);
    } else {
      l.push(['download', 'Télécharger', 'download']);
    }
    return l;
  }

  function openMenu(d, btn) {
    ensureMenu();
    if (mctx && mctx.btn === btn) { closeMenu(); return; }   // second clic sur ⋮ = fermer
    closeMenu();
    mctx = { d: d, btn: btn };
    menu.textContent = '';
    menu.appendChild(el('div', { class: 'cvl-menu-head' }, [el('strong', { text: d.name })]));
    menuItems(d).forEach(function (it) {
      if (it[0] === 'sep') { menu.appendChild(el('div', { class: 'cvl-menu-sep', role: 'separator' })); return; }
      var b = el('button', { type: 'button', class: 'cvl-mi' + (it[3] === 'danger' ? ' cvl-mi--danger' : ''), role: 'menuitem', 'data-mi': it[0], html: svg(ICON[it[2]]) });
      b.appendChild(el('span', { text: it[1] }));
      menu.appendChild(b);
    });
    menu.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    if (isSheet()) {
      scrim.hidden = false;
      menu.style.left = menu.style.top = '';
    } else {
      var r = btn.getBoundingClientRect(), w = menu.offsetWidth, h = menu.offsetHeight, vw = window.innerWidth, vh = window.innerHeight;
      var left = Math.min(Math.max(8, r.right - w), vw - w - 8), top = r.bottom + 6;
      if (top + h > vh - 8) { top = Math.max(8, r.top - h - 6); }
      menu.style.left = left + 'px';
      menu.style.top = top + 'px';
    }
    var first = $('[data-mi]', menu);
    if (first) { try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); } }
  }

  function closeMenu(keepFocus) {
    if (!menu || menu.hidden) { mctx = null; return; }
    menu.hidden = true;
    scrim.hidden = true;
    if (mctx && mctx.btn) {
      mctx.btn.setAttribute('aria-expanded', 'false');
      if (keepFocus !== true && doc.body.contains(mctx.btn)) { try { mctx.btn.focus(); } catch (e) { /* bouton remplacé */ } }
    }
    mctx = null;
  }

  /* ───────────────────────────── fenêtres simples (renommer, supprimer) ───────────────────────────── */
  var dlgOv = null, dlgForm = null, dlgState = null;   // une seule fenêtre à la fois ; dlgState = { kind, d, ok, input, err }

  function closeDlg() {
    if (dlgOv) { dlgOv.hidden = true; dlgOv.textContent = ''; }
    var back = dlgState && dlgState.back;
    dlgState = null;
    if (back && doc.body.contains(back)) { try { back.focus(); } catch (e) { /* remplacé */ } }
  }
  function openDlg(kind, d, title, intro, withInput, okLabel, okClass) {
    if (!dlgOv) { dlgOv = el('div', { class: 'cvl-dlg-ov', hidden: true }); doc.body.appendChild(dlgOv); dlgOv.addEventListener('mousedown', function (e) { if (e.target === dlgOv) { closeDlg(); } }); }
    dlgOv.textContent = '';
    var err = el('div', { class: 'cvl-dlg-err', role: 'alert' });
    var input = withInput ? el('input', { type: 'text', id: 'llDlgInput', maxlength: '120', autocomplete: 'off' }) : null;
    var ok = el('button', { type: 'submit', class: 'phb ' + okClass, text: okLabel });
    var cancel = el('button', { type: 'button', class: 'phb phb--line', text: 'Annuler' });
    var form = el('form', { class: 'cvl-dlg', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'llDlgTtl', novalidate: true }, [
      el('h2', { id: 'llDlgTtl', text: title }),
      el('p', { class: withInput ? '' : 'll-confirm-txt', text: intro }),
      withInput ? el('label', { class: 'shr-label', for: 'llDlgInput', text: 'Nom de la lettre' }) : null,
      input, err,
      el('div', { class: 'cvl-dlg-actions' }, [cancel, ok])
    ]);
    dlgOv.appendChild(form);
    dlgOv.hidden = false;
    dlgState = { kind: kind, d: d, ok: ok, input: input, err: err, back: doc.activeElement };
    cancel.addEventListener('click', closeDlg);
    form.addEventListener('submit', function (e) { e.preventDefault(); if (kind === 'rename') { submitRename(); } else { submitDelete(); } });
    if (input) {
      input.value = d.name;
      input.addEventListener('input', function () { err.textContent = ''; });
      if (!isTouch()) { input.focus(); input.select(); }
    } else { try { cancel.focus(); } catch (e) { /* ignoré */ } }
  }

  function openRename(d) {
    openDlg('rename', d, 'Renommer la lettre', 'Ce nom n’apparaît que dans votre liste de lettres. Laissez vide pour reprendre le nom automatique.', true, 'Enregistrer', 'phb--primary');
  }
  function submitRename() {
    var s = dlgState; if (!s || s.ok.disabled) { return; }
    var v = s.input.value.replace(/\s+/g, ' ').trim();
    if (v.length > 120) { s.err.textContent = '120 caractères au maximum.'; return; }
    s.ok.disabled = true;
    api('POST', url(URLS.rename, s.d.id), { name: v }).then(function (r) {
      if (!r || !r.success) { throw new Error((r && r.message) || 'Échec'); }
      closeDlg();
      toast('Lettre renommée.', 'success');
      refreshList();
    }).catch(function (e) { if (dlgState === s) { s.err.textContent = 'Impossible de renommer : ' + e.message; s.ok.disabled = false; } });
  }

  function openDelete(d) {
    openDlg('delete', d, 'Supprimer cette lettre ?', '« ' + d.name + ' » sera supprimée définitivement. Les personnes avec qui elle est partagée perdront l’accès. Cette action est irréversible.', false, 'Supprimer', 'phb--danger-solid');
  }
  function submitDelete() {
    var s = dlgState; if (!s || s.ok.disabled) { return; }
    s.ok.disabled = true;
    api('POST', url(URLS.remove, s.d.id), {}).then(function (r) {
      if (!r || !r.success) { throw new Error((r && r.message) || 'Échec'); }
      closeDlg();
      toast('Lettre supprimée.', 'success');
      refreshList();
    }).catch(function (e) { if (dlgState === s) { s.err.textContent = 'Impossible de supprimer : ' + e.message; s.ok.disabled = false; } });
  }

  /* ───────────────────────────── aperçu ───────────────────────────── */
  var prev = null, prevFrame = null, prevTitle = null, prevTab = null, prevPrint = null, prevBack = null;

  function ensurePreview() {
    if (prev) { return; }
    prevTitle = el('h2', { class: 'll-prev-ttl', id: 'llPrevTtl' });
    prevTab = el('a', { class: 'phb phb--line phb--sm', target: '_blank', rel: 'noopener', html: svg(ICON.ext) + '<span>Nouvel onglet</span>' });
    prevPrint = el('button', { type: 'button', class: 'phb phb--soft phb--sm', html: svg(ICON.download) + '<span>Télécharger</span>' });
    var close = el('button', { type: 'button', class: 'phb phb--primary phb--sm phb--icon', 'aria-label': 'Fermer l’aperçu', title: 'Fermer', html: svg(ICON.x) });
    prevFrame = el('iframe', { class: 'll-prev-frame', title: 'Aperçu de la lettre', referrerpolicy: 'no-referrer' });
    prev = el('div', { class: 'll-prev', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'llPrevTtl', hidden: true }, [
      el('div', { class: 'll-prev-bar' }, [prevTitle, prevTab, prevPrint, close]), prevFrame
    ]);
    doc.body.appendChild(prev);
    close.addEventListener('click', closePreview);
    prevPrint.addEventListener('click', function () { if (prev.getAttribute('data-print')) { window.open(prev.getAttribute('data-print'), '_blank', 'noopener'); } });
  }
  function preview(d) {
    ensurePreview();
    prevBack = doc.activeElement;
    prevTitle.textContent = d.name || 'Aperçu';
    prevTab.setAttribute('href', d.view);
    prev.setAttribute('data-print', d.print || '');
    prevPrint.hidden = !d.print;
    prevFrame.src = 'about:blank';
    window.requestAnimationFrame(function () { prevFrame.src = d.view; });   // rechargement complet, jamais un contenu périmé
    prev.hidden = false;
    doc.body.style.overflow = 'hidden';
  }
  function closePreview() {
    if (!prev || prev.hidden) { return; }
    prev.hidden = true;
    prevFrame.src = 'about:blank';
    doc.body.style.overflow = '';
    if (prevBack && doc.body.contains(prevBack)) { try { prevBack.focus(); } catch (e) { /* remplacé */ } }
    prevBack = null;
  }

  /* ───────────────────────────── création ───────────────────────────── */
  var cr = null, crForm = null, crErr = null, crOk = null, crCv = null, crLang = null, crSearch = null, crOffers = null, crTimer = 0, crSeq = 0, crOfferId = 0;

  function crSource() { var c = $('input[name="llSrc"]:checked', cr); return c ? c.value : 'blank'; }

  function buildCreate() {
    var cvs = CFG.cvs || [], langs = CFG.langs || { fr: 'Français' };
    var opts = [['blank', 'Partir de zéro', 'Une lettre vide : vous écrivez tout, ou l’assistant la rédige.'],
                ['cv', 'À partir d’un de mes CV', 'Vos coordonnées et le poste visé sont repris du CV.'],
                ['offre', 'Pour une offre d’emploi', 'Entreprise, poste et annonce repris d’une offre publiée.']];
    var srcWrap = el('div', { class: 'll-src', role: 'radiogroup', 'aria-label': 'Point de départ' });
    opts.forEach(function (o, i) {
      var inp = el('input', { type: 'radio', name: 'llSrc', value: o[0] }); if (i === 0) { inp.checked = true; }
      srcWrap.appendChild(el('label', { class: 'll-opt' }, [inp, el('span', {}, [el('b', { text: o[1] }), el('small', { text: o[2] })])]));
    });

    crCv = el('select', { id: 'llCv' });
    var cvPanel = el('div', { class: 'll-panel', 'data-p': 'cv', hidden: true }, [
      el('label', { class: 'll-field' }, [el('span', { text: cvs.length ? 'Votre CV' : 'Aucun CV' }), crCv])
    ]);
    if (!cvs.length) {
      cvPanel.appendChild(el('p', { class: 'll-hint', text: 'Vous n’avez pas encore de CV : créez-en un, ou choisissez une autre façon de commencer.' }));
    }
    cvs.forEach(function (c) { var o = el('option', { value: String(c.id), text: c.label }); crCv.appendChild(o); });

    crSearch = el('input', { type: 'search', id: 'llSearch', placeholder: 'Titre du poste ou entreprise', autocomplete: 'off', maxlength: '80' });
    crOffers = el('div', { class: 'll-offers', role: 'radiogroup', 'aria-label': 'Offres d’emploi' });
    var offPanel = el('div', { class: 'll-panel', 'data-p': 'offre', hidden: true }, [
      el('label', { class: 'll-field' }, [el('span', { text: 'Rechercher une offre' }), crSearch]), crOffers
    ]);

    crLang = el('select', { id: 'llLang' });
    Object.keys(langs).forEach(function (k) { crLang.appendChild(el('option', { value: k, text: langs[k] })); });
    crErr = el('div', { class: 'll-err', role: 'alert' });
    crOk = el('button', { type: 'submit', class: 'phb phb--primary', text: 'Créer la lettre' });
    var cancel = el('button', { type: 'button', class: 'phb phb--line', text: 'Annuler' });
    var x = el('button', { type: 'button', class: 'shr-x', 'aria-label': 'Fermer', html: svg(ICON.x) });

    crForm = el('form', { class: 'll-dlg', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'llCrTtl', novalidate: true }, [
      el('div', { class: 'll-dlg-head' }, [
        el('div', {}, [el('h2', { id: 'llCrTtl', text: 'Nouvelle lettre de motivation' }), el('p', { text: 'Choisissez comment la commencer. Vous pourrez tout modifier ensuite.' })]), x
      ]),
      el('div', { class: 'll-dlg-body' }, [
        srcWrap, cvPanel, offPanel,
        el('label', { class: 'll-field' }, [el('span', { text: 'Langue de la lettre' }), crLang]),
        crErr
      ]),
      el('div', { class: 'll-dlg-foot' }, [cancel, crOk])
    ]);
    cr = el('div', { class: 'll-ov', hidden: true }, [crForm]);
    doc.body.appendChild(cr);

    cancel.addEventListener('click', closeCreate);
    x.addEventListener('click', closeCreate);
    cr.addEventListener('mousedown', function (e) { if (e.target === cr) { closeCreate(); } });
    crForm.addEventListener('submit', function (e) { e.preventDefault(); submitCreate(); });
    srcWrap.addEventListener('change', syncSource);
    crSearch.addEventListener('input', function () { clearTimeout(crTimer); crTimer = setTimeout(function () { loadOffers(crSearch.value); }, 280); });
    crOffers.addEventListener('change', function (e) { if (e.target && e.target.name === 'llOffer') { crOfferId = parseInt(e.target.value, 10) || 0; crErr.textContent = ''; } });
  }

  function syncSource() {
    var s = crSource();
    $$('.ll-panel', cr).forEach(function (p) {
      var k = p.getAttribute('data-p');
      p.hidden = !(s === k);
    });
    crErr.textContent = '';
    if (s === 'offre' && !crOffers.children.length) { loadOffers(''); }
  }

  function loadOffers(q) {
    var seq = ++crSeq;
    crOffers.textContent = '';
    crOffers.appendChild(el('div', { class: 'll-offers-empty', text: 'Recherche…' }));
    api('GET', URLS.offers + '?q=' + encodeURIComponent(q || '')).then(function (r) {
      if (seq !== crSeq) { return; }   // une recherche plus récente a pris le relais
      crOffers.textContent = '';
      var list = (r && r.success && r.offres) || [];
      if (!list.length) { crOffers.appendChild(el('div', { class: 'll-offers-empty', text: 'Aucune offre trouvée.' })); return; }
      list.forEach(function (o) {
        var inp = el('input', { type: 'radio', name: 'llOffer', value: String(o.id) });
        if (o.id === crOfferId) { inp.checked = true; }
        crOffers.appendChild(el('label', { class: 'll-offer' }, [inp, el('span', {}, [el('b', { text: o.titre }), el('small', { text: [o.employeur, o.lieu].filter(Boolean).join(' · ') })])]));
      });
    }).catch(function () { if (seq === crSeq) { crOffers.textContent = ''; crOffers.appendChild(el('div', { class: 'll-offers-empty', text: 'Impossible de charger les offres.' })); } });
  }

  function openCreate() {
    if (!cr) { buildCreate(); }
    crErr.textContent = '';
    crOk.disabled = false;
    cr._back = doc.activeElement;
    var first = $('input[name="llSrc"][value="blank"]', cr); if (first) { first.checked = true; }
    crOfferId = 0;
    syncSource();
    cr.hidden = false;
    doc.body.style.overflow = 'hidden';
    var f = $('input[name="llSrc"]:checked', cr); if (f && !isTouch()) { f.focus(); }
  }
  function closeCreate() {
    if (!cr || cr.hidden) { return; }
    cr.hidden = true;
    doc.body.style.overflow = '';
    if (cr._back && doc.body.contains(cr._back)) { try { cr._back.focus(); } catch (e) { /* remplacé */ } }
  }
  function submitCreate() {
    if (crOk.disabled) { return; }
    var s = crSource(), body = { source: s, lang: crLang.value };
    if (s === 'cv') {
      if (!crCv.value) { crErr.textContent = 'Choisissez un de vos CV.'; return; }
      body.cv_id = parseInt(crCv.value, 10);
    } else if (s === 'offre') {
      if (!crOfferId) { crErr.textContent = 'Choisissez une offre dans la liste.'; return; }
      body.offre_id = crOfferId;
      if (crCv.value && (CFG.cvs || []).length) { body.cv_id = parseInt(crCv.value, 10); }
    }
    crOk.disabled = true;
    api('POST', URLS.create, body).then(function (r) {
      if (!r || !r.success) { throw new Error((r && r.message) || 'Échec'); }
      window.location.href = (CFG.base || '') + r.edit_url;
    }).catch(function (e) { crErr.textContent = e.message || 'Échec'; crOk.disabled = false; });
  }

  /* ───────────────────────────── écouteurs (délégués) ───────────────────────────── */
  doc.addEventListener('click', function (e) {
    // Menu ⋮ ouvert sur ordinateur : un clic ailleurs le referme (sur téléphone, c'est le fond assombri).
    if (menu && !menu.hidden && !closest(e.target, '.cvl-menu') && !closest(e.target, '[data-ll-act="menu"]')) { closeMenu(true); }
    var sw = closest(e.target, '.ll .ll-switch button[data-view]');
    if (sw) { var m = norm(sw.getAttribute('data-view')); write(m); apply(m); return; }
    var a = closest(e.target, '.ll [data-ll-act]');
    if (!a) { return; }
    var k = a.getAttribute('data-ll-act');
    if (a.tagName === 'A' && (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1)) { return; }
    e.preventDefault();
    if (k === 'new') { openCreate(); return; }
    var li = closest(a, '.ll-item');
    if (!li) { return; }
    var d = readItem(li);
    if (k === 'menu') { openMenu(d, a); } else if (k === 'view') { preview(d); } else if (k === 'share') { share(d); } else if (k === 'download') { download(d); }
  });

  doc.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    if (dlgOv && !dlgOv.hidden) { closeDlg(); return; }
    if (cr && !cr.hidden) { closeCreate(); return; }
    if (prev && !prev.hidden) { closePreview(); return; }
    if (menu && !menu.hidden) { closeMenu(); }
  });
  window.addEventListener('resize', function () { closeMenu(true); fit(); });
  window.addEventListener('scroll', function () { if (menu && !menu.hidden && !isSheet()) { closeMenu(true); } }, true);

  // Rafraîchissement en direct : la zone est remplacée → on ré-applique le sélecteur et on referme le menu.
  doc.addEventListener('live:updated', function (e) {
    if (e.detail && (e.detail.id === 'letterList' || e.detail.id === 'letterShared')) { apply(read()); ages(); closeMenu(true); }
  });

  doc.documentElement.classList.add('ll-js');
  apply(read());
  ages();
  setInterval(function () { if (!doc.hidden) { ages(); } }, 60000);
  if (doc.fonts && doc.fonts.ready) { doc.fonts.ready.then(fit); }
  window.addEventListener('load', fit);
  if (CFG.autoNew) { openCreate(); }

  window.PHLetterList = { apply: apply, mode: read, openCreate: openCreate, closeMenu: closeMenu, fit: fit };
})();
