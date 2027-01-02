/**
 * CV STUDIO — module « list » : page « Mes CV » (présentations, menu ⋮, renommer, dupliquer, partager)
 * ─────────────────────────────────────────────────────────────────────────────
 * Markup : resources/views/user/partials/cv-list.php  ·  Styles : public/css/cv-list.css  ·  Doc : docs/CV_STUDIO.md § 26.
 *
 * PRÉSENTATIONS — trois, une seule structure HTML :
 *   cards (par défaut) · tiles (grille grise façon cv.fr) · rows (une ligne par CV).
 *   Le choix est mémorisé dans localStorage (clé `ph_cv_view`, toujours en try/catch : le stockage peut être indisponible) et se traduit
 *   par la classe `cvl-mode-<mode>` sur <body> (le petit script placé en tête du composant la pose AVANT l'affichage : pas de saut visuel).
 *   Anciennes valeurs « grid » et « list » (version précédente) : lues comme cards et rows.
 *
 * ACTIONS — chaque bouton porte data-cvl-act="view|share|menu" et vit dans un <li class="cvl-item" data-cv-id data-name data-edit data-view…>.
 *   Les écouteurs sont DÉLÉGUÉS sur document : la zone data-live="cvCarousel" est remplacée par le rafraîchissement en direct (app/Support/Legacy/ph_live.js)
 *   — des écouteurs posés sur les boutons seraient perdus. Après chaque remplacement (événement `live:updated`) on ré-applique l'état du sélecteur.
 *   Menu ⋮ : un seul élément, construit ici et posé dans <body> (il survit aux remplacements) ; menu flottant sur ordinateur, feuille du bas ≤ 640 px.
 *   Renommer : POST urls.rename · Dupliquer : POST urls.duplicate · Supprimer : POST urls.delete (formule payante, CV à soi, plus partagé :
 *   CvService::delete, mêmes règles que la page Statistiques ; l'élément n'apparaît que si data-can-del="1") · Partager : window.openCollabModal (page).
 *
 * API (Studio.list) : mode()  setMode(m)  apply(m)  closeMenu()
 */
PHCvStudio.define('list', function (Studio) {
  'use strict';
  var U = Studio.util;
  var KEY = 'ph_cv_view';
  var MODES = ['cards', 'tiles', 'rows'];
  var LEGACY = { grid: 'cards', list: 'rows' };
  var urls = (Studio.boot && Studio.boot.urls) || {};
  var doc = document;

  if (!doc.querySelector('.cvl')) { return {}; }   // pas la page « Mes CV »

  /* ───────────────────────────── présentation ───────────────────────────── */
  function norm(v) { v = LEGACY[v] || v; return MODES.indexOf(v) > -1 ? v : 'tiles'; }
  function read() { try { return norm(localStorage.getItem(KEY)); } catch (e) { return 'tiles'; } }
  function write(v) { try { localStorage.setItem(KEY, v); } catch (e) { /* stockage indisponible : on ignore */ } }

  function apply(mode) {
    mode = norm(mode);
    MODES.forEach(function (m) { doc.body.classList.toggle('cvl-mode-' + m, m === mode); });
    U.$$('.cvl-switch button[data-view]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-view') === mode ? 'true' : 'false');
    });
  }
  function mode() { return read(); }
  function setMode(m) { m = norm(m); write(m); apply(m); }

  /* ───────────────────────────── utilitaires ───────────────────────────── */
  function closest(node, sel) {
    while (node && node.nodeType === 1) { if (node.matches ? node.matches(sel) : node.msMatchesSelector(sel)) { return node; } node = node.parentNode; }
    return null;
  }
  function isSheet() { return window.matchMedia && window.matchMedia('(max-width:640px)').matches; }

  /** Lit les données d'un élément de liste au moment du clic (le DOM peut être remplacé ensuite : on garde une copie simple). */
  function readItem(li) {
    return {
      id: parseInt(li.getAttribute('data-cv-id'), 10) || 0,
      name: li.getAttribute('data-name') || '',
      edit: li.getAttribute('data-edit') || '',
      view: li.getAttribute('data-view') || '',
      shared: li.getAttribute('data-shared') === '1',
      canDup: li.getAttribute('data-can-dup') === '1',
      canDel: li.getAttribute('data-can-del') === '1'
    };
  }

  function refreshList() {
    if (window.PH_LIVE && typeof window.PH_LIVE.refresh === 'function') {
      try { window.PH_LIVE.broadcast({ kind: 'cv' }); } catch (e) { /* sans canal : seule cette page est mise à jour */ }
      window.PH_LIVE.refresh();
    } else { window.location.reload(); }
  }

  /* ───────────────────────────── actions ───────────────────────────── */
  function preview(d) {
    if (!d.view) { return; }
    if (typeof window.openInlinePreview === 'function') { window.openInlinePreview(d.view, U.tr('Voir le CV')); }
    else { window.open(d.view, '_blank', 'noopener'); }
  }
  function share(d) {
    if (typeof window.openCollabModal === 'function') { window.openCollabModal('cv', d.id, d.name || 'CV'); }
  }
  function edit(d) { if (d.edit) { window.location.href = d.edit; } }

  var busy = false;
  function duplicate(d) {
    if (busy) { return; }
    busy = true;
    U.postJson(urls.duplicate, { cv_id: d.id }).then(function (r) {
      if (!r || !r.success) { throw new Error((r && r.message) || U.tr('Échec')); }
      U.toast(U.tr('CV dupliqué.'), 'success');
      refreshList();
    }).catch(function (e) { U.toast(e.message || U.tr('Échec'), 'error'); })
      .then(function () { busy = false; });
  }

  /** « Supprimer » : visible seulement si le serveur l'autorise (formule payante, CV à soi) ; il revérifie tout (partage compris). */
  function remove(d) {
    if (busy || !urls['delete']) { return; }
    var ask = Studio.dialog && Studio.dialog.confirm
      ? Studio.dialog.confirm({ title: U.tr('Supprimer ce CV ?'), text: U.tr('« {0} » sera supprimé définitivement, avec son lien public. Cette action est irréversible.', [d.name || 'CV']), ok: U.tr('Supprimer') })
      : Promise.resolve(window.confirm(U.tr('Supprimer ce CV définitivement ?')));
    ask.then(function (yes) {
      if (!yes) { return; }
      busy = true;
      var cartes = [].filter.call(doc.querySelectorAll('[data-cv-id="' + d.id + '"]'), function (c) { return c.style.display !== 'none'; });
      cartes.forEach(function (c) { c.style.display = 'none'; });   // disparaît au clic ; revient si le serveur refuse
      return U.postJson(urls['delete'], { cv_id: d.id }).then(function (r) {
        if (!r || !r.success) { throw new Error((r && r.message) || U.tr('Échec')); }
        cartes.forEach(function (c) { c.remove(); });
        U.toast(U.tr('CV supprimé.'), 'success');
        refreshList();
      }).catch(function (e) { cartes.forEach(function (c) { c.style.display = ''; }); U.toast(e.message || U.tr('Échec'), 'error'); })
        .then(function () { busy = false; });
    });
  }

  /* ───────────────────────────── menu ⋮ ───────────────────────────── */
  var ICON = {
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    eye: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    share: '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
    type: '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/>',
    copy: '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/>',
    trash: '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>'
  };
  function svg(name) {
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + ICON[name] + '</svg>';
  }

  var menu = null, scrim = null, ctx = null;   // ctx = { d: données du CV, btn: bouton ⋮ }

  function ensureMenu() {
    if (menu) { return; }
    scrim = U.el('div', { class: 'cvl-scrim', hidden: true });
    menu = U.el('div', { class: 'cvl-menu', role: 'menu', 'aria-label': U.tr('Actions du CV'), hidden: true });
    doc.body.appendChild(scrim);
    doc.body.appendChild(menu);
    scrim.addEventListener('click', closeMenu);
    menu.addEventListener('click', function (e) {
      var b = closest(e.target, '[data-mi]');
      if (!b || b.getAttribute('aria-disabled') === 'true') { return; }
      var d = ctx && ctx.d;
      closeMenu(true);
      if (!d) { return; }
      var k = b.getAttribute('data-mi');
      if (k === 'edit') { edit(d); } else if (k === 'view') { preview(d); } else if (k === 'share') { share(d); }
      else if (k === 'rename') { openRename(d); } else if (k === 'duplicate') { duplicate(d); } else if (k === 'delete') { remove(d); }
    });
    menu.addEventListener('keydown', function (e) {
      var items = U.$$('[data-mi]:not([aria-disabled="true"])', menu), i = items.indexOf(doc.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); items[(i + 1) % items.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
      else if (e.key === 'Home') { e.preventDefault(); items[0].focus(); }
      else if (e.key === 'End') { e.preventDefault(); items[items.length - 1].focus(); }
      else if (e.key === 'Tab') { closeMenu(); }
    });
  }

  function menuItems(d) {
    var l = [];
    if (d.edit) { l.push(['edit', 'Modifier', 'edit']); }
    if (d.view) { l.push(['view', d.shared ? 'Aperçu' : 'Voir le CV', 'eye']); }
    if (!d.shared) {
      l.push(['share', 'Partager', 'share']);
      l.push(['rename', 'Renommer', 'type']);
      if (d.canDup) { l.push(['duplicate', 'Dupliquer', 'copy']); }
      if (d.canDel) { l.push(['delete', 'Supprimer', 'trash']); }
    }
    return l;
  }

  function openMenu(d, btn) {
    ensureMenu();
    if (ctx && ctx.btn === btn) { closeMenu(); return; }   // second clic sur ⋮ = fermer
    closeMenu();
    ctx = { d: d, btn: btn };
    menu.textContent = '';
    var head = U.el('div', { class: 'cvl-menu-head' }, [U.el('strong', { text: d.name })]);
    menu.appendChild(head);
    menuItems(d).forEach(function (it) {
      var b = U.el('button', { type: 'button', class: 'cvl-mi', role: 'menuitem', 'data-mi': it[0], html: svg(it[2]) });
      b.appendChild(U.el('span', { text: U.tr(it[1]) }));
      menu.appendChild(b);
    });
    menu.hidden = false;
    btn.setAttribute('aria-expanded', 'true');
    if (isSheet()) {
      scrim.hidden = false;
      menu.style.left = menu.style.top = '';
    } else {
      var r = btn.getBoundingClientRect(), w = menu.offsetWidth, h = menu.offsetHeight;
      var vw = window.innerWidth, vh = window.innerHeight;
      var left = Math.min(Math.max(8, r.right - w), vw - w - 8);
      var top = r.bottom + 6;
      if (top + h > vh - 8) { top = Math.max(8, r.top - h - 6); }
      menu.style.left = left + 'px';
      menu.style.top = top + 'px';
    }
    var first = menu.querySelector('[data-mi]');
    if (first) { try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); } }
  }

  function closeMenu(keepFocus) {
    if (!menu || menu.hidden) { ctx = null; return; }
    menu.hidden = true;
    scrim.hidden = true;
    if (ctx && ctx.btn) {
      ctx.btn.setAttribute('aria-expanded', 'false');
      if (keepFocus !== true && doc.body.contains(ctx.btn)) { try { ctx.btn.focus(); } catch (e) { /* bouton remplacé */ } }
    }
    ctx = null;
  }

  /* ───────────────────────────── renommer ───────────────────────────── */
  var dlg = null, dlgInput = null, dlgErr = null, dlgOk = null, dlgFor = null;

  function ensureDlg() {
    if (dlg) { return; }
    dlgInput = U.el('input', { type: 'text', id: 'cvlRenameInput', maxlength: '120', autocomplete: 'off', 'aria-describedby': 'cvlRenameErr' });
    dlgErr = U.el('div', { class: 'cvl-dlg-err', id: 'cvlRenameErr', role: 'alert' });
    dlgOk = U.el('button', { type: 'submit', class: 'phb phb--primary', text: U.tr('Enregistrer') });
    var cancel = U.el('button', { type: 'button', class: 'phb phb--line', text: U.tr('Annuler') });
    var form = U.el('form', { class: 'cvl-dlg', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'cvlRenameTtl', novalidate: true }, [
      U.el('h2', { id: 'cvlRenameTtl', text: U.tr('Renommer le CV') }),
      U.el('p', { text: U.tr('Ce nom n’apparaît que dans votre liste de CV. Laissez vide pour reprendre « Prénom Nom ».') }),
      U.el('label', { class: 'shr-label', for: 'cvlRenameInput', text: U.tr('Nom du CV') }),
      dlgInput, dlgErr,
      U.el('div', { class: 'cvl-dlg-actions' }, [cancel, dlgOk])
    ]);
    dlg = U.el('div', { class: 'cvl-dlg-ov', hidden: true }, [form]);
    doc.body.appendChild(dlg);
    cancel.addEventListener('click', closeRename);
    dlg.addEventListener('mousedown', function (e) { if (e.target === dlg) { closeRename(); } });
    form.addEventListener('submit', function (e) { e.preventDefault(); submitRename(); });
    dlgInput.addEventListener('input', function () { dlgErr.textContent = ''; });
  }

  function openRename(d) {
    ensureDlg();
    dlgFor = d;
    dlgInput.value = d.name;
    dlgErr.textContent = '';
    dlg.hidden = false;
    if (!(window.matchMedia && window.matchMedia('(pointer:coarse)').matches)) { dlgInput.focus(); dlgInput.select(); }
  }
  function closeRename() { if (dlg) { dlg.hidden = true; } dlgFor = null; }

  function submitRename() {
    if (!dlgFor || dlgOk.disabled) { return; }
    var v = dlgInput.value.replace(/\s+/g, ' ').trim();
    if (v.length > 120) { dlgErr.textContent = U.tr('120 caractères au maximum.'); return; }
    var id = dlgFor.id;
    dlgOk.disabled = true;
    U.postJson(urls.rename, { cv_id: id, name: v }).then(function (r) {
      if (!r || !r.success) { throw new Error((r && r.message) || U.tr('Échec')); }
      closeRename();
      U.toast(U.tr('CV renommé.'), 'success');
      var nm = r.doc_name || '';
      if (!nm) { refreshList(); return; }   // nom vidé : le serveur reprend « Prénom Nom », on recharge la liste
      U.$$('.cvl-item[data-cv-id="' + id + '"]:not([data-shared])').forEach(function (li) {
        li.setAttribute('data-name', nm);
        var t = li.querySelector('.cvl-name a, .cvl-name span');
        if (t) { t.textContent = nm; }
      });
    }).catch(function (e) { dlgErr.textContent = U.tr('Impossible de renommer : {0}', [e.message]); })
      .then(function () { dlgOk.disabled = false; });
  }

  /* ───────────────────────────── écouteurs (délégués) ───────────────────────────── */
  doc.addEventListener('click', function (e) {
    // Menu ⋮ ouvert sur ordinateur : un clic n'importe où ailleurs le referme (sur téléphone, c'est le fond assombri qui s'en charge).
    if (menu && !menu.hidden && !closest(e.target, '.cvl-menu') && !closest(e.target, '[data-cvl-act="menu"]')) { closeMenu(true); }
    var sw = closest(e.target, '.cvl-switch button[data-view]');
    if (sw) { setMode(sw.getAttribute('data-view')); return; }
    var a = closest(e.target, '.cvl [data-cvl-act]');
    if (!a) { return; }
    var li = closest(a, '.cvl-item');
    if (!li) { return; }
    var k = a.getAttribute('data-cvl-act'), d = readItem(li);
    if (a.tagName === 'A' && (e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1)) { return; }   // « ouvrir dans un onglet » conservé
    e.preventDefault();
    if (k === 'menu') { openMenu(d, a); }
    else if (k === 'view') { preview(d); }
    else if (k === 'share') { share(d); }
  });

  doc.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') { return; }
    if (dlg && !dlg.hidden) { closeRename(); return; }
    if (menu && !menu.hidden) { closeMenu(); }
  });
  window.addEventListener('resize', function () { closeMenu(true); });
  window.addEventListener('scroll', function () { if (menu && !menu.hidden && !isSheet()) { closeMenu(true); } }, true);

  /* Rafraîchissement en direct : la zone est remplacée → on ré-applique le sélecteur et on referme le menu. */
  doc.addEventListener('live:updated', function (e) {
    if (e.detail && (e.detail.id === 'cvCarousel' || e.detail.id === 'cvShared')) { apply(read()); closeMenu(true); }
  });

  apply(read());
  return { mode: mode, setMode: setMode, apply: apply, closeMenu: closeMenu };
});

/* Vignettes « Grille » : réduit chaque CV (960 px) à la largeur de sa feuille, y compris après un rafraîchissement en direct. */
(function () {
  'use strict';
  function fit() {
    Array.prototype.forEach.call(document.querySelectorAll('.cvl-thumb'), function (box) {
      var f = box.firstElementChild, w = box.clientWidth;
      if (f && w) { f.style.transform = 'scale(' + (w / 960) + ')'; f.style.visibility = 'visible'; }
    });
  }
  var pending = 0;
  function later() { if (!pending) { pending = window.requestAnimationFrame(function () { pending = 0; fit(); }); } }
  new MutationObserver(later).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'hidden'] });
  window.addEventListener('resize', later);
  window.addEventListener('load', later);
  later();
}());
