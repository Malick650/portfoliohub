/**
 * PAGE « MES PORTFOLIOS » — présentations Cartes / Grille / Liste et menu ⋮ (D-051), calqués sur « Mes CV »
 * ─────────────────────────────────────────────────────────────────────────────
 * Markup : resources/views/user/partials/portfolio-list.php · Styles : public/css/cv-list.css (classes cvl-*, partagées avec les CV)
 * Choix de présentation mémorisé dans localStorage (clé `ph_pf_view`, try/catch : stockage parfois indisponible).
 * Écouteurs DÉLÉGUÉS sur document : la zone data-live="pfCarousel" est remplacée par le rafraîchissement en direct (D-009).
 * Menu ⋮ : Modifier, Voir le portfolio, Partager (openCollabModal de la page), Renommer, Statistiques, Supprimer (formule payante).
 * Renommer : POST /api/utilisateur/portfolio/rename · Supprimer : POST /api/utilisateur/portfolio/delete (PortfolioService).
 */
(function () {
  'use strict';
  var doc = document, KEY = 'ph_pf_view', MODES = ['cards', 'tiles', 'rows'];
  var cfg = window.PH_PFL || {}, base = cfg.base || '';
  if (!doc.querySelector('.cvl--pf')) { return; }

  function norm(v) { return MODES.indexOf(v) > -1 ? v : 'tiles'; }
  function read() { try { return norm(localStorage.getItem(KEY)); } catch (e) { return 'tiles'; } }
  function write(v) { try { localStorage.setItem(KEY, v); } catch (e) { /* stockage indisponible */ } }
  function apply(m) {
    m = norm(m);
    MODES.forEach(function (x) { doc.body.classList.toggle('cvl-mode-' + x, x === m); });
    [].forEach.call(doc.querySelectorAll('.cvl--pf .cvl-switch button[data-view]'), function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-view') === m ? 'true' : 'false');
    });
  }
  function toast(msg, type) { if (typeof window.showToast === 'function') { window.showToast(msg, type || 'success'); } }
  function refresh() {
    if (window.PH_LIVE && typeof window.PH_LIVE.refresh === 'function') { window.PH_LIVE.refresh(); } else { window.location.reload(); }
  }
  function post(url, body) {
    return fetch(base + url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body), credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { success: false, message: 'Réponse inattendue du serveur.' }; }); });
  }
  function el(tag, attrs, kids) {
    var n = doc.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      if (k === 'text') { n.textContent = attrs[k]; } else if (k === 'html') { n.innerHTML = attrs[k]; } else if (attrs[k] === true) { n.setAttribute(k, ''); } else if (attrs[k] !== false && attrs[k] != null) { n.setAttribute(k, attrs[k]); }
    });
    (kids || []).forEach(function (c) { n.appendChild(c); });
    return n;
  }
  function readItem(li) {
    return {
      id: parseInt(li.getAttribute('data-pf-id'), 10) || 0, name: li.getAttribute('data-name') || '',
      edit: li.getAttribute('data-edit') || '', view: li.getAttribute('data-view') || '', stats: li.getAttribute('data-stats') || '',
      shared: li.getAttribute('data-shared') === '1', canDel: li.getAttribute('data-can-del') === '1'
    };
  }

  /* ─────────── actions ─────────── */
  function preview(d) {
    if (!d.view) { return; }
    if (typeof window.openInlinePreview === 'function') { window.openInlinePreview(d.view, 'Aperçu du portfolio'); } else { window.open(d.view, '_blank', 'noopener'); }
  }
  function share(d) { if (typeof window.openCollabModal === 'function') { window.openCollabModal('portfolio', d.id, d.name || 'Portfolio'); } }
  var busy = false;
  function remove(d) {
    if (busy) { return; }
    confirmDlg('Supprimer ce portfolio ?', '« ' + (d.name || 'Portfolio') + ' » sera supprimé définitivement, avec son lien public et ses statistiques. Cette action est irréversible.', 'Supprimer', function () {
      busy = true;
      var cartes = [].filter.call(doc.querySelectorAll('[data-pf-id="' + d.id + '"]'), function (c) { return c.style.display !== 'none'; });
      cartes.forEach(function (c) { c.style.display = 'none'; });   // disparaît au clic ; revient si le serveur refuse
      post('/api/utilisateur/portfolio/delete', { portfolio_id: d.id }).then(function (r) {
        if (!r || !r.success) { throw new Error((r && r.message) || 'Échec de la suppression.'); }
        cartes.forEach(function (c) { c.remove(); }); toast('Portfolio supprimé.'); refresh();
      }).catch(function (e) { cartes.forEach(function (c) { c.style.display = ''; }); toast(e.message, 'error'); }).then(function () { busy = false; });
    });
  }

  /* ─────────── menu ⋮ ─────────── */
  var IC = {
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    eye: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    share: '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
    type: '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/>',
    chart: '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    trash: '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>'
  };
  function svg(n) { return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + IC[n] + '</svg>'; }
  var menu = null, scrim = null, ctx = null;
  function ensureMenu() {
    if (menu) { return; }
    scrim = el('div', { class: 'cvl-scrim', hidden: true });
    menu = el('div', { class: 'cvl-menu', role: 'menu', 'aria-label': 'Actions du portfolio', hidden: true });
    doc.body.appendChild(scrim); doc.body.appendChild(menu);
    scrim.addEventListener('click', function () { closeMenu(); });
    menu.addEventListener('click', function (e) {
      var b = e.target.closest('[data-mi]'); if (!b) { return; }
      var d = ctx && ctx.d, k = b.getAttribute('data-mi');
      closeMenu(true); if (!d) { return; }
      if (k === 'edit') { window.location.href = d.edit; } else if (k === 'view') { preview(d); } else if (k === 'share') { share(d); }
      else if (k === 'rename') { openRename(d); } else if (k === 'stats') { window.location.href = d.stats; } else if (k === 'delete') { remove(d); }
    });
    menu.addEventListener('keydown', function (e) {
      var items = [].slice.call(menu.querySelectorAll('[data-mi]')), i = items.indexOf(doc.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); items[(i + 1) % items.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
      else if (e.key === 'Tab') { closeMenu(); }
    });
  }
  function items(d) {
    var l = [];
    if (d.edit) { l.push(['edit', 'Modifier', 'edit']); }
    if (d.view) { l.push(['view', d.shared ? 'Aperçu' : 'Voir le portfolio', 'eye']); }
    if (!d.shared) {
      l.push(['share', 'Partager', 'share']);
      l.push(['rename', 'Renommer', 'type']);
      if (d.stats) { l.push(['stats', 'Statistiques', 'chart']); }
      if (d.canDel) { l.push(['delete', 'Supprimer', 'trash']); }
    }
    return l;
  }
  function openMenu(d, btn) {
    ensureMenu();
    if (ctx && ctx.btn === btn) { closeMenu(); return; }
    closeMenu();
    ctx = { d: d, btn: btn };
    menu.textContent = '';
    menu.appendChild(el('div', { class: 'cvl-menu-head' }, [el('strong', { text: d.name })]));
    items(d).forEach(function (it) {
      var b = el('button', { type: 'button', class: 'cvl-mi' + (it[0] === 'delete' ? ' is-danger' : ''), role: 'menuitem', 'data-mi': it[0], html: svg(it[2]) });
      b.appendChild(el('span', { text: it[1] }));
      menu.appendChild(b);
    });
    menu.hidden = false; btn.setAttribute('aria-expanded', 'true');
    if (window.matchMedia && window.matchMedia('(max-width:640px)').matches) { scrim.hidden = false; menu.style.left = menu.style.top = ''; }
    else {
      var r = btn.getBoundingClientRect(), w = menu.offsetWidth, h = menu.offsetHeight;
      var left = Math.min(Math.max(8, r.right - w), window.innerWidth - w - 8), top = r.bottom + 6;
      if (top + h > window.innerHeight - 8) { top = Math.max(8, r.top - h - 6); }
      menu.style.left = left + 'px'; menu.style.top = top + 'px';
    }
    var first = menu.querySelector('[data-mi]'); if (first) { first.focus(); }
  }
  function closeMenu(keepFocus) {
    if (!menu || menu.hidden) { ctx = null; return; }
    menu.hidden = true; scrim.hidden = true;
    if (ctx && ctx.btn) { ctx.btn.setAttribute('aria-expanded', 'false'); if (keepFocus !== true && doc.body.contains(ctx.btn)) { ctx.btn.focus(); } }
    ctx = null;
  }

  /* ─────────── fenêtres « Renommer » et confirmation ─────────── */
  function dialog(title, bodyNodes, okText, danger, onOk) {
    var ok = el('button', { type: 'submit', class: 'phb ' + (danger ? 'phb--danger' : 'phb--primary'), text: okText });
    var cancel = el('button', { type: 'button', class: 'phb phb--line', text: 'Annuler' });
    var form = el('form', { class: 'cvl-dlg', role: 'dialog', 'aria-modal': 'true', novalidate: true }, [el('h2', { text: title })].concat(bodyNodes).concat([el('div', { class: 'cvl-dlg-actions' }, [cancel, ok])]));
    var ov = el('div', { class: 'cvl-dlg-ov' }, [form]);
    function close() { ov.remove(); doc.removeEventListener('keydown', esc); }
    function esc(e) { if (e.key === 'Escape') { close(); } }
    cancel.addEventListener('click', close);
    ov.addEventListener('mousedown', function (e) { if (e.target === ov) { close(); } });
    form.addEventListener('submit', function (e) { e.preventDefault(); if (onOk(close) !== false) { close(); } });
    doc.addEventListener('keydown', esc);
    doc.body.appendChild(ov);
    var f = form.querySelector('input') || ok; f.focus();
    return form;
  }
  function confirmDlg(title, text, okText, onOk) { dialog(title, [el('p', { text: text })], okText, true, function () { onOk(); }); }
  function openRename(d) {
    var input = el('input', { type: 'text', class: 'cvl-dlg-input', id: 'pflRenameInput', maxlength: '120', autocomplete: 'off' });
    input.value = d.name === 'Portfolio sans nom' ? '' : d.name;
    var err = el('div', { class: 'cvl-dlg-err', role: 'alert' });
    dialog('Renommer le portfolio', [
      el('p', { text: 'Ce nom n’apparaît que dans votre liste de portfolios. Laissez vide pour reprendre « Prénom Nom ».' }),
      el('label', { class: 'shr-label', for: 'pflRenameInput', text: 'Nom du portfolio' }), input, err
    ], 'Enregistrer', false, function (close) {
      var v = input.value.trim();
      if (v.length > 120) { err.textContent = '120 caractères au maximum.'; return false; }
      post('/api/utilisateur/portfolio/rename', { portfolio_id: d.id, name: v }).then(function (r) {
        if (!r || !r.success) { throw new Error((r && r.message) || 'Échec'); }
        close(); toast('Portfolio renommé.'); refresh();
      }).catch(function (e) { err.textContent = e.message; });
      return false;
    });
  }

  /* ─────────── écouteurs délégués ─────────── */
  doc.addEventListener('click', function (e) {
    var sw = e.target.closest('.cvl--pf .cvl-switch button[data-view]');
    if (sw) { var m = norm(sw.getAttribute('data-view')); write(m); apply(m); return; }
    var b = e.target.closest('[data-pfl-act]');
    if (b) {
      var li = b.closest('.cvl-item'); if (!li) { return; }
      var d = readItem(li), act = b.getAttribute('data-pfl-act');
      if (act === 'menu') { e.preventDefault(); openMenu(d, b); } else if (act === 'view') { preview(d); } else if (act === 'share') { share(d); }
      return;
    }
    if (menu && !menu.hidden && !e.target.closest('.cvl-menu')) { closeMenu(true); }
  });
  doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeMenu(); } });
  window.addEventListener('resize', function () { closeMenu(true); });
  doc.addEventListener('live:updated', function () { closeMenu(true); apply(read()); });
  apply(read());
})();
