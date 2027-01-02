/**
 * ÉDITEUR DE LETTRE DE MOTIVATION — comportement
 * ─────────────────────────────────────────────────────────────────────────────
 * Balisage : resources/views/user/partials/letter-editor.php · Styles : public/css/letter-editor.css · Doc : docs/LETTRES.md
 * Autonome (ES5, aucune dépendance) : la page n'embarque pas le « CV Studio ».
 *
 * Données de la page : window.PH_LETTER = { id, base, readOnly, access, docName, urls:{save, rename, preview, generate, offers, offer, cv, list, sample},
 *                                           init:{template, langue, cv_id, design:{accent,font,lh,margin,align,page}},
 *                                           templates:{clé:{name,accent,font}}, langs:{fr:'Français',…}, texts:{fr:{salutation, closing, apply, cv, …}}, maxBody }
 *
 * Principe : les TEXTES vivent dans le formulaire. Chaque champ porte data-f="chemin" (ex. sender.nom) ; collect() relit le formulaire et fabrique la charge utile
 *   { content, template, design:{accent,font,lh,margin,align,page}, langue, cv_id } envoyée au serveur, qui la NORMALISE (texte brut, longueurs, listes fermées)
 *   avant d'enregistrer ou d'afficher. Le modèle, la police, les couleurs, l'espacement, la langue et le CV choisi sont tenus par l'objet S ci-dessous.
 * Aperçu : POST urls.preview → HTML rendu par le serveur (même rendu que l'impression) → placé dans l'iframe de l'ARRIÈRE-PLAN, puis échangé avec celle de l'avant
 *   quand elle est chargée : aucun clignotement, et la position de défilement est conservée.
 * Suivi du champ : le curseur entre dans un champ → la zone correspondante de la feuille est amenée dans la partie visible si elle ne l'est pas déjà (liste fermée ZONES).
 * Enregistrement : automatique 1,5 s après la dernière frappe, ou tout de suite (bouton, Ctrl/⌘ + S, départ de la page). Une demande à la fois ; si l'on tape
 *   pendant l'envoi, un nouvel enregistrement suit. En cas d'échec : message, nouvel essai automatique, rien n'est perdu (le formulaire reste tel quel).
 * Annuler / rétablir : instantanés de collect() pris 0,6 s après chaque modification (60 au plus) ; Ctrl/⌘ + Z et Ctrl/⌘ + Maj + Z hors des champs de saisie.
 * Tout texte inséré dans le DOM l'est avec textContent : aucune donnée du serveur ou de l'assistant n'est jamais interprétée comme du HTML.
 */
(function () {
  'use strict';
  var CFG = window.PH_LETTER || {};
  var URLS = CFG.urls || {};
  var TEXTS = CFG.texts || {};
  var TPL = CFG.templates || {};
  var LANGS = CFG.langs || { fr: 'Français' };
  var INIT = CFG.init || {};
  var RO = !!CFG.readOnly;
  var OWNER = (CFG.access || 'owner') === 'owner';
  var BASE = CFG.base || '', LETTRE_ID = CFG.id || 0;
  var doc = document;
  var root = doc.getElementById('leRoot');
  if (!root) { return; }
  var MOBILE = window.matchMedia ? window.matchMedia('(max-width: 1024px)') : { matches: false };

  /* ───────────────────────────── utilitaires ───────────────────────────── */
  function $(sel, ctx) { return (ctx || doc).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); }
  /** Icône SVG constante du fichier (jamais de texte saisi) : analysée en XML puis importée, sans insertion de HTML. */
  function svgInto(n, s) {
    if (String(s).indexOf('xmlns=') < 0) { s = String(s).replace('<svg', '<svg xmlns="http://www.w3.org/2000/svg"'); }
    try { var d = new window.DOMParser().parseFromString(s, 'image/svg+xml').documentElement; if (d && d.nodeName.toLowerCase() === 'svg') { n.appendChild(doc.importNode(d, true)); } } catch (e) { /* icône omise */ }
  }
  function el(tag, attrs, kids) {
    var n = doc.createElement(tag), k;
    for (k in (attrs || {})) {
      if (!Object.prototype.hasOwnProperty.call(attrs, k)) { continue; }
      if (k === 'text') { n.textContent = attrs[k]; } else if (k === 'html') { svgInto(n, attrs[k]); } else if (attrs[k] === true) { n.setAttribute(k, ''); } else if (attrs[k] !== false && attrs[k] != null) { n.setAttribute(k, attrs[k]); }
    }
    (kids || []).forEach(function (c) { if (c) { n.appendChild(c); } });
    return n;
  }
  function closest(n, sel) { while (n && n.nodeType === 1) { if (n.matches ? n.matches(sel) : n.msMatchesSelector(sel)) { return n; } n = n.parentNode; } return null; }
  function url(tpl, id) { return String(tpl || '').replace('{id}', encodeURIComponent(id)); }
  function toast(msg, type) { if (typeof window.showToast === 'function') { window.showToast(msg, type); } }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function hhmm() { var d = new Date(); return pad(d.getHours()) + ':' + pad(d.getMinutes()); }
  function clamp(v, a, b) { return Math.max(a, Math.min(b, v)); }
  /** Appel JSON → { ok, status, data } ; ne rejette que si le réseau est coupé. */
  function api(method, u, body, opt) {
    var o = { method: method, headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (body !== undefined) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(body); }
    if (opt && opt.keepalive) { o.keepalive = true; }
    return fetch(u, o).then(function (r) {
      return r.json().then(function (d) { return { ok: r.ok, status: r.status, data: d }; }, function () { return { ok: r.ok, status: r.status, data: null }; });
    });
  }
  function setPath(obj, path, value) {
    var keys = path.split('.'), cur = obj, i;
    for (i = 0; i < keys.length - 1; i++) { if (!cur[keys[i]] || typeof cur[keys[i]] !== 'object') { cur[keys[i]] = {}; } cur = cur[keys[i]]; }
    cur[keys[keys.length - 1]] = value;
  }
  function getPath(obj, path) {
    var keys = path.split('.'), cur = obj, i;
    for (i = 0; i < keys.length; i++) { if (cur == null || typeof cur !== 'object') { return ''; } cur = cur[keys[i]]; }
    return cur == null || typeof cur === 'object' ? '' : String(cur);
  }
  var ICONS = {
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    type: '<polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/>',
    eye: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    share: '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/>',
    trash: '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>',
    cv: '<path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="14" y2="17"/>',
    job: '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/>',
    back: '<polyline points="15 18 9 12 15 6"/>',
    ext: '<path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
    check: '<polyline points="20 6 9 17 4 12"/>',
    x: '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
    eraser: '<path d="M20 20H9l-5-5a2 2 0 010-2.8L13 3.2a2 2 0 012.8 0l5 5a2 2 0 010 2.8L12 20"/><line x1="8" y1="12" x2="14" y2="18"/>'
  };
  var SVGNS = 'http://www.w3.org/2000/svg';
  /** Icône SVG construite avec le DOM (jamais de HTML inséré) à partir des gabarits constants ci-dessus : <tag attr="…"/> */
  function icon(name, size) {
    var svg = doc.createElementNS(SVGNS, 'svg'), src = ICONS[name] || '', re = /<(\w+)([^>]*)\/>/g, m, ar = /([\w-]+)="([^"]*)"/g, a, node;
    svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('width', String(size || 18)); svg.setAttribute('height', String(size || 18));
    svg.setAttribute('fill', 'none'); svg.setAttribute('stroke', 'currentColor'); svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round'); svg.setAttribute('stroke-linejoin', 'round'); svg.setAttribute('focusable', 'false'); svg.setAttribute('aria-hidden', 'true');
    while ((m = re.exec(src))) {
      node = doc.createElementNS(SVGNS, m[1]); ar.lastIndex = 0;
      while ((a = ar.exec(m[2]))) { node.setAttribute(a[1], a[2]); }
      svg.appendChild(node);
    }
    return svg;
  }

  /* ───────────────────────────── état : modèle, mise en forme, langue, CV ───────────────────────────── */
  var D0 = INIT.design || {};
  var S = {
    tpl: TPL[INIT.template] ? INIT.template : 'chrono',
    langue: LANGS[INIT.langue] ? INIT.langue : 'fr',
    cvId: parseInt(INIT.cv_id, 10) || 0,
    design: {
      accent: /^#[0-9a-f]{6}$/i.test(D0.accent || '') ? String(D0.accent).toLowerCase() : '#173dff',
      font: D0.font || 'sans', lh: isFinite(parseFloat(D0.lh)) ? parseFloat(D0.lh) : 1.5, margin: D0.margin || 'm', align: D0.align || 'left', page: D0.page || 'a4',
      fs: D0.fs || 'm', gp: D0.gp || 'm', gs: D0.gs || 'm', bg: D0.bg || '', ink: D0.ink || '#1f2430', paper: D0.paper || '#ffffff'
    }
  };
  function defaultAlign(tpl) { return tpl === 'classique' || tpl === 'elegant' ? 'justify' : 'left'; }

  /* ───────────────────────────── champs ───────────────────────────── */
  var fields = {};
  $$('[data-f]', root).forEach(function (e) { fields[e.getAttribute('data-f')] = e; });
  function fv(p) { return fields[p] ? fields[p].value : ''; }
  var sigBlock = $('#leSigBlock'), photoBox = $('#lePhoto'), posteSw = $('#lePosteTitre');
  function checked(name) { var e = $('input[name="' + name + '"]:checked', root); return e ? e.value : ''; }
  function sigMode() { var m = sigBlock ? sigBlock.getAttribute('data-mode') : 'aucune'; return m === 'image' || m === 'texte' ? m : 'aucune'; }
  function collect() {
    var c = { sender: {}, recipient: {}, signature: {}, ctx: {} };
    Object.keys(fields).forEach(function (p) { setPath(c, p, fields[p].value); });
    c.signature.mode = sigMode();
    var d = S.design;
    return { content: c, template: S.tpl, design: { accent: d.accent, font: d.font, lh: d.lh, margin: d.margin, align: d.align, page: d.page, fs: d.fs, gp: d.gp, gs: d.gs, bg: d.bg, ink: d.ink, paper: d.paper }, langue: S.langue, cv_id: S.cvId };
  }

  /* ───────────────────────────── volets (téléphone), rubriques, plein écran ───────────────────────────── */
  var preview = $('#lePreview'), form = $('#leForm');
  function setPane(p) {
    root.setAttribute('data-pane', p);
    if (p === 'preview') { setTimeout(function () { if (lastZone) { revealZone(lastZone); } }, 80); }
  }
  var dockPrev = $('#leDockPrev'), prevBack = $('#lePrevBack');
  if (dockPrev) { dockPrev.addEventListener('click', function () { closePops(); setPane('preview'); }); }
  if (prevBack) { prevBack.addEventListener('click', function () { closePops(); if (full) { toggleFull(false); } setPane('form'); }); }
  if (window.matchMedia && MOBILE.addListener) { MOBILE.addListener(function () { if (!MOBILE.matches) { setPane('form'); } closePops(); closeMenu(true); }); }

  function secOf(key) { return $('.le-sec[data-sec="' + key + '"]', root); }
  function toggleSec(sec, open, quiet) {
    if (!sec) { return; }
    var key = sec.getAttribute('data-sec'), body = $('#leB-' + key), btn = $('.le-sec-tgl', sec);
    if (open === undefined) { open = !sec.classList.contains('is-open'); }
    sec.classList.toggle('is-open', open);
    if (body) { body.hidden = !open; }
    if (btn) { btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    if (open && !quiet && MOBILE.matches && form) {
      setTimeout(function () { form.scrollTop += sec.getBoundingClientRect().top - form.getBoundingClientRect().top - 8; }, 30);
    }
  }
  $$('.le-sec', root).forEach(function (sec) {
    var h = $('.le-sec-h', sec);
    h.addEventListener('click', function (e) {
      if (closest(e.target, '.le-sec-more')) { return; }   // le menu ⋮ a son propre gestionnaire
      toggleSec(sec);
    });
    toggleSec(sec, sec.classList.contains('is-open'), true);
  });
  window.__leSecBound = true;   // le filet de sécurité de la page (lettre-editor.php) sait que les rubriques sont branchées
  function openSecOf(input) { var s = closest(input, '.le-sec'); if (s && !s.classList.contains('is-open')) { toggleSec(s, true); } }

  var full = false, fullBtn = $('#leFull');
  function toggleFull(on) {
    full = on === undefined ? !full : !!on;
    if (preview) { preview.classList.toggle('is-full', full); }
    if (fullBtn) { fullBtn.setAttribute('aria-pressed', full ? 'true' : 'false'); fullBtn.title = full ? 'Quitter le plein écran' : 'Plein écran'; }
    closePops();
  }
  if (fullBtn) { fullBtn.addEventListener('click', function () { toggleFull(); }); }

  /* ───────────────────────────── menus ⋮ / langue ───────────────────────────── */
  var menu = $('#leMenu'), scrim = $('#leScrim'), menuCtx = null;
  function closeMenu(silent) {
    if (!menu || menu.hidden) { return; }
    menu.hidden = true; if (scrim) { scrim.hidden = true; }
    if (menuCtx && menuCtx.btn) { menuCtx.btn.setAttribute('aria-expanded', 'false'); if (!silent) { try { menuCtx.btn.focus(); } catch (e) { /* ignoré */ } } }
    menuCtx = null;
  }
  function menuItems(kind, ctx) {
    var l = [];
    if (kind === 'top') {
      if (OWNER) { l.push(['share', 'Partager', 'share']); }
      if (!RO && OWNER) { l.push(['rename', 'Renommer', 'type']); }
      l.push(['open', 'Ouvrir en grand', 'ext']);
      l.push(['sep']); l.push(['list', 'Retour à mes lettres', 'back']);
    } else if (kind === 'lang') {
      Object.keys(LANGS).forEach(function (k) { l.push(['lang:' + k, LANGS[k], null, '', k === S.langue]); });
    } else if (kind === 'sec') {
      if (ctx === 'perso') { l.push(['pick-cv', 'Reprendre depuis un CV', 'cv']); l.push(['sep']); l.push(['clear:perso', 'Vider cette section', 'eraser', 'danger']); }
      if (ctx === 'dest') { l.push(['pick-offer', 'Reprendre depuis une offre', 'job']); l.push(['sep']); l.push(['clear:dest', 'Vider cette section', 'eraser', 'danger']); }
      if (ctx === 'contenu') { l.push(['clear:contenu', 'Vider l’objet et le texte', 'eraser', 'danger']); }
    } else if (kind === 'sig') {
      l.push(['sig-edit', 'Modifier la signature', 'edit']); l.push(['sep']); l.push(['sig-del', 'Supprimer la signature', 'trash', 'danger']);
    }
    return l;
  }
  function openMenu(kind, btn) {
    if (!menu) { return; }
    var ctx = btn.getAttribute('data-sec') || '';
    if (menuCtx && menuCtx.btn === btn) { closeMenu(); return; }
    closeMenu(true); closePops();
    var items = menuItems(kind, ctx), title = kind === 'lang' ? 'Langue de la lettre' : kind === 'sig' ? 'Signature' : kind === 'sec' ? (btn.getAttribute('aria-label') || '').replace(/^Plus d’actions : /, '') : 'Lettre';
    menu.textContent = '';
    var mx = el('button', { type: 'button', class: 'le-mx', 'aria-label': 'Fermer' }); mx.appendChild(icon('x', 18));
    menu.appendChild(el('div', { class: 'le-mh' }, [el('strong', { text: title }), mx]));
    mx.addEventListener('click', function () { closeMenu(); });
    items.forEach(function (it) {
      if (it[0] === 'sep') { menu.appendChild(el('div', { class: 'le-msep', role: 'separator' })); return; }
      var b = el('button', { type: 'button', class: 'le-mi' + (it[3] === 'danger' ? ' le-mi--danger' : ''), role: kind === 'lang' ? 'menuitemradio' : 'menuitem', 'data-act': it[0] });
      if (kind === 'lang') { b.setAttribute('aria-checked', it[4] ? 'true' : 'false'); }
      if (it[2]) { b.appendChild(icon(it[2], 18)); }
      b.appendChild(el('span', { text: it[1] }));
      if (kind === 'lang' && it[4]) { var k = icon('check', 18); k.setAttribute('class', 'le-mi-k'); b.appendChild(k); }
      menu.appendChild(b);
    });
    menu.hidden = false; if (scrim && MOBILE.matches) { scrim.hidden = false; }
    btn.setAttribute('aria-expanded', 'true');
    menuCtx = { btn: btn, kind: kind, ctx: ctx };
    if (!MOBILE.matches) {
      var r = btn.getBoundingClientRect(), mw = menu.offsetWidth, mh = menu.offsetHeight, vw = window.innerWidth, vh = window.innerHeight;
      var left = clamp(r.right - mw, 8, vw - mw - 8), top = r.bottom + 6;
      if (top + mh > vh - 8) { top = Math.max(8, r.top - mh - 6); }
      menu.style.left = left + 'px'; menu.style.top = top + 'px';
    } else { menu.style.left = ''; menu.style.top = ''; }
    var f = $('.le-mi[aria-checked="true"]', menu) || $('.le-mi', menu);
    if (f) { try { f.focus(); } catch (e) { /* ignoré */ } }
  }
  if (menu) {
    menu.addEventListener('click', function (e) {
      var b = closest(e.target, '.le-mi');
      if (!b || b.disabled) { return; }
      var act = b.getAttribute('data-act'), ctx = menuCtx ? menuCtx.ctx : '';
      closeMenu(true);
      runAction(act, ctx);
    });
    menu.addEventListener('keydown', function (e) {
      var items = $$('.le-mi', menu), i = items.indexOf(doc.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); items[(i + 1) % items.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
      else if (e.key === 'Home') { e.preventDefault(); items[0].focus(); }
      else if (e.key === 'End') { e.preventDefault(); items[items.length - 1].focus(); }
      else if (e.key === 'Tab') { closeMenu(); }
    });
  }
  if (scrim) { scrim.addEventListener('click', function () { closeMenu(true); closePops(); }); }
  doc.addEventListener('click', function (e) {
    var t = e.target, mb = closest(t, '[data-menu]');
    if (mb) { e.preventDefault(); openMenu(mb.getAttribute('data-menu'), mb); return; }
    if (menu && !menu.hidden && !closest(t, '#leMenu')) { closeMenu(true); }
  });
  window.addEventListener('resize', function () { closeMenu(true); closePops(); });

  function runAction(act, ctx) {
    var m;
    if (act === 'share') { if (typeof window.openCollabModal === 'function') { window.openCollabModal('lettre', CFG.id, CFG.docName || 'Lettre'); } }
    else if (act === 'rename') { openRename(); }
    else if (act === 'open') { var a = $('#lePrevOpen'); if (a) { a.click(); } }
    else if (act === 'list') { whenSettled(function (ok) { if (ok || RO) { window.location.href = URLS.list || (BASE + '/utilisateur/lettres'); } }); }
    else if ((m = /^lang:([a-z]{2})$/.exec(act))) { setLang(m[1]); }
    else if (act === 'pick-cv') { openOv($('#leOvCv')); }
    else if (act === 'pick-offer') { openOffers(); }
    else if ((m = /^clear:(perso|dest|contenu)$/.exec(act))) { clearSection(m[1]); }
    else if (act === 'sig-edit') { editSig(); }
    else if (act === 'sig-del') { setField('signature.image', ''); setSigMode('aucune'); paintSig(); changed(); }
  }

  /* ───────────────────────────── fenêtres (CV, offre, renommer) ───────────────────────────── */
  var ovCur = null, ovBack = null;
  function openOv(o) {
    if (!o) { return; }
    closeMenu(true); closePops();
    if (ovCur && ovCur !== o) { ovCur.hidden = true; }
    ovCur = o; ovBack = doc.activeElement; o.hidden = false;
    var f = $('input:not([type="hidden"])', o) || $('.le-cvc', o) || $('button', o);   // le champ de recherche d'abord (jamais la croix de l'en-tête)
    setTimeout(function () { try { (f || o).focus(); } catch (e) { /* ignoré */ } }, 30);
  }
  function closeOv() {
    if (!ovCur) { return; }
    ovCur.hidden = true; ovCur = null;
    try { if (ovBack && ovBack.focus) { ovBack.focus(); } } catch (e) { /* ignoré */ }
  }
  $$('.le-ov', doc).forEach(function (o) {
    o.addEventListener('mousedown', function (e) { if (e.target === o) { closeOv(); } });
    o.addEventListener('click', function (e) { if (closest(e.target, '[data-close]')) { closeOv(); } });
    o.addEventListener('keydown', function (e) {
      if (e.key !== 'Tab') { return; }
      var f = $$('button, input, a[href], textarea', o).filter(function (x) { return !x.disabled && x.offsetParent !== null; });
      if (!f.length) { return; }
      if (e.shiftKey && doc.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && doc.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    });
  });

  /* ───────────────────────────── état d'enregistrement ───────────────────────────── */
  var statusEl = $('#leStatus'), statusT = statusEl ? $('.le-status-t', statusEl) : null, saveBtn = $('#leSave');
  var dirty = false, saving = false, saveTimer = null, retryTimer = null, failed = 0, dirtySince = 0;
  function setStatus(state, text) {
    if (!statusEl) { return; }
    statusEl.setAttribute('data-state', state); statusEl.setAttribute('title', text);
    if (statusT) { statusT.textContent = text; }
  }
  function broadcast() {
    try { if (window.PH_LIVE && typeof window.PH_LIVE.broadcast === 'function') { window.PH_LIVE.broadcast({ kind: 'lettre' }); } } catch (e) { /* sans canal : seule cette page est concernée */ }
  }
  /**
   * Envoie la lettre. Une seule demande à la fois : appelé pendant un envoi, il ne fait rien ; si l'on a modifié la lettre entre-temps, `dirty` est
   * redevenu vrai et un nouvel envoi est programmé dès la fin du premier (la dernière valeur n'est donc jamais perdue).
   */
  function save(manual, keepalive) {
    clearTimeout(saveTimer); clearTimeout(retryTimer);
    if (RO || saving || (!dirty && !manual)) { return Promise.resolve(); }
    saving = true; dirty = false; dirtySince = 0;
    setStatus('saving', 'Enregistrement…');
    if (saveBtn) { saveBtn.disabled = true; }
    return api('POST', URLS.save, collect(), { keepalive: !!keepalive }).then(function (r) {
      if (!r.ok || !r.data || !r.data.success) {
        throw new Error(r.status === 419 ? 'Votre session a expiré. Rechargez la page : vos modifications sont encore dans le formulaire.' : ((r.data && (r.data.message || r.data.error)) || 'Le serveur n’a pas pu enregistrer.'));
      }
      saving = false; failed = 0;
      if (saveBtn) { saveBtn.disabled = false; }
      if (dirty) {                                   // modifié pendant l'envoi : on enverra la suite
        setStatus('dirty', 'Non enregistré');
        clearTimeout(saveTimer); saveTimer = setTimeout(function () { save(false); }, 300);
      } else {
        setStatus('saved', tr('Enregistré à') + ' ' + hhmm());
        if (manual) { toast('Lettre enregistrée.', 'success'); }
      }
      broadcast();
    }).catch(function (e) {
      saving = false; dirty = true; failed++;
      if (saveBtn) { saveBtn.disabled = false; }
      setStatus('error', 'Échec : touchez pour réessayer');
      if (manual || failed === 1) { toast('Impossible d’enregistrer : ' + (e && e.message ? e.message : 'réessayez'), 'error'); }
      clearTimeout(retryTimer); retryTimer = setTimeout(function () { save(false); }, Math.min(30000, 8000 * failed));
    });
  }
  function markDirty() {
    dirty = true;
    if (!saving) { setStatus('dirty', 'Non enregistré'); }
    // Comme cv.fr : envoi 400 ms après la dernière frappe, et au plus tard 1,2 s après la première modification même si l'on tape sans arrêt.
    var now = Date.now(); if (!dirtySince) { dirtySince = now; }
    clearTimeout(saveTimer);
    saveTimer = setTimeout(function () { save(false); }, Math.max(0, Math.min(400, 1200 - (now - dirtySince))));
  }
  if (saveBtn) { saveBtn.addEventListener('click', function () { save(true); }); }
  if (statusEl) { statusEl.addEventListener('click', function () { if (statusEl.getAttribute('data-state') === 'error') { save(true); } }); }
  window.addEventListener('beforeunload', function (e) {
    if (dirty || saving) { e.preventDefault(); e.returnValue = ''; return ''; }
    return undefined;
  });
  function flush() { if (dirty && !saving) { save(false, true); } }
  window.addEventListener('pagehide', flush);
  doc.addEventListener('visibilitychange', function () { if (doc.hidden) { flush(); } });

  /**
   * « Télécharger » imprime la lettre ENREGISTRÉE : s'il reste des modifications, on les enregistre d'abord (whenSettled) ;
   * si l'enregistrement échoue, rien ne s'ouvre et le message d'échec reste affiché.
   */
  function whenSettled(cb) {
    var n = 0;
    (function tick() {
      if (!saving && !dirty) { cb(true); return; }
      if (RO) { cb(true); return; }
      if (!saving && dirty && statusEl && statusEl.getAttribute('data-state') === 'error') { cb(false); return; }
      if (!saving) { save(false); }
      if (n++ > 150) { cb(false); return; }
      setTimeout(tick, 80);
    })();
  }
  /** « Télécharger » : après l'enregistrement, un clic dans la fenêtre enregistre le PDF (vrai texte, D-068), sans onglet ni impression. */
  function readyDialog(href) {
    var ov = el('div', { class: 'le-ov', role: 'dialog', 'aria-modal': 'true', 'aria-label': 'Votre lettre est prête' });
    function close() { if (ov.parentNode) { ov.parentNode.removeChild(ov); } doc.removeEventListener('keydown', onKey); }
    function onKey(e) { if (e.key === 'Escape') { close(); } }
    var x = el('button', { type: 'button', class: 'le-btn', 'aria-label': 'Fermer', text: '✕' });
    var later = el('button', { type: 'button', class: 'le-btn', text: 'Non, merci, continuer à éditer' });
    var go = el('button', { type: 'button', class: 'le-cta le-cta--dl le-pulse', text: 'Télécharger en PDF' });   // onde légère : « cliquez ici »
    x.addEventListener('click', close); later.addEventListener('click', close);
    go.addEventListener('click', function () {
      go.disabled = true; go.classList.remove('le-pulse'); go.setAttribute('aria-busy', 'true'); go.textContent = 'Préparation du PDF…';
      window.phPdf.telecharger(href).then(function () { toast('Votre lettre est téléchargée.', 'success'); close(); })
        .catch(function (e) { if (window.console) { console.error('PDF :', e); } toast('Le PDF n’a pas pu être préparé. Vérifiez votre connexion puis réessayez.', 'error'); })
        .finally(function () { go.disabled = false; go.removeAttribute('aria-busy'); go.textContent = 'Télécharger en PDF'; });
    });
    ov.addEventListener('click', function (e) { if (e.target === ov) { close(); } });
    ov.appendChild(el('div', { class: 'le-dlg le-dlg--sm le-dlg--dl' }, [
      el('div', { class: 'le-dlg-h' }, [el('h2', { text: 'Votre lettre est prête' }), x]),
      el('div', { class: 'le-dlg-b' }, [el('p', { text: 'Votre lettre est enregistrée. Le PDF contient du vrai texte : il se copie et passe les filtres de recrutement (ATS).' }), CFG.filigrane ? el('p', { class: 'le-dlg-note' }, [el('span', { text: 'Avec votre plan actuel, la lettre porte la mention « BROUILLON ». ' }), el('a', { href: BASE + '/utilisateur/abonnement', text: 'Choisir une formule' })]) : null].filter(Boolean)),
      el('div', { class: 'le-dlg-f' }, [later, go])
    ]));
    doc.body.appendChild(ov);
    doc.addEventListener('keydown', onKey);
    setTimeout(function () { go.focus(); }, 30);
  }
  ['lePrint', 'lePrint2', 'lePrevOpen'].forEach(function (id) {
    var a = doc.getElementById(id);
    if (!a) { return; }
    a.addEventListener('click', function (e) {
      e.preventDefault();
      var href = a.getAttribute('href');
      if (id === 'lePrevOpen') { href = href.replace(/\/preview$/, '/print'); }
      if (CFG.brouillon) { toast('Cette lettre est un brouillon privé. Choisissez une formule pour la télécharger.', 'error'); return; }
      whenSettled(function (okSaved) { if (okSaved) { readyDialog(href); } });
    });
  });
  /* ───────────────────────────── aperçu en direct (deux iframes échangées) ───────────────────────────── */
  var frameA = $('#lePrevA'), frameB = $('#lePrevB'), front = frameA, back = frameB, prevErr = $('#lePrevErr');
  var pvTimer = null, pvSeq = 0, pvCtl = null;
  var bascule = 0;
  function swapFrames(html) {
    var moi = ++bascule;   // deux mises à jour rapprochées : seule la dernière passe devant (sinon page blanche, et clics sans effet)
    var y = 0, nb = back, old = front;
    try { y = old.contentWindow.pageYOffset || 0; } catch (e) { /* iframe pas encore prête */ }
    var fait = false, avant = null;
    try { avant = nb.contentDocument; } catch (e) { /* ignoré */ }
    function pret() {
      if (fait || moi !== bascule) { return; }
      fait = true; nb.onload = null;
      try { nb.contentWindow.scrollTo(0, y); } catch (e) { /* ignoré */ }
      try { pvDecorate(nb.contentDocument); } catch (e) { /* aperçu sans liaison : rien de grave */ }
      nb.classList.add('is-front'); nb.removeAttribute('aria-hidden'); nb.removeAttribute('tabindex');
      old.classList.remove('is-front'); old.setAttribute('aria-hidden', 'true'); old.setAttribute('tabindex', '-1');
      front = nb; back = old;
    }
    nb.onload = pret;
    nb.srcdoc = html;
    // Bascule dès que la page est lue : on n'attend pas les images
    (function guetter(n) {
      if (fait || moi !== bascule || n > 200) { return; }
      var d = null;
      try { d = nb.contentDocument; } catch (e) { d = null; }
      if (d && d !== avant && d.readyState !== 'loading' && d.body && d.body.firstElementChild) { pret(); return; }
      setTimeout(function () { guetter(n + 1); }, 10);
    })(0);
  }
  function renderPreview() {
    var seq = ++pvSeq;
    if (pvCtl && pvCtl.abort) { try { pvCtl.abort(); } catch (e) { /* ignoré */ } }
    pvCtl = window.AbortController ? new window.AbortController() : null;
    var o = { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'text/html' }, body: JSON.stringify(Object.assign({ id: CFG.id || 0 }, collect())) };
    if (pvCtl) { o.signal = pvCtl.signal; }
    fetch(URLS.preview, o).then(function (r) {
      if (!r.ok) { throw new Error('HTTP ' + r.status); }
      return r.text();
    }).then(function (html) {
      if (seq !== pvSeq) { return; }
      if (prevErr) { prevErr.hidden = true; }
      swapFrames(html);
    }).catch(function (e) {
      if (e && e.name === 'AbortError') { return; }
      if (seq === pvSeq && prevErr) { prevErr.hidden = false; }
    });
  }
  function schedulePreview() { clearTimeout(pvTimer); pvTimer = setTimeout(renderPreview, 50); }

  /* ───────────────────────────── annuler / rétablir ───────────────────────────── */
  var hist = [], hi = -1, recTimer = null, restoring = false, undoAll = $('#leUndoAll'), redoAll = $('#leRedoAll');
  function snap() { return JSON.stringify(collect()); }
  function histButtons() {
    if (undoAll) { undoAll.disabled = hi <= 0; }
    if (redoAll) { redoAll.disabled = hi >= hist.length - 1; }
  }
  function record() {
    clearTimeout(recTimer); recTimer = null;
    var s = snap();
    if (hist[hi] === s) { return; }
    hist = hist.slice(0, hi + 1); hist.push(s);
    if (hist.length > 60) { hist.shift(); }
    hi = hist.length - 1; histButtons();
  }
  function changed() {
    markDirty(); schedulePreview(); peindrePropositions();
    if (!restoring) { clearTimeout(recTimer); recTimer = setTimeout(record, 600); }
  }
  function restore(s) {
    var c; try { c = JSON.parse(s); } catch (e) { return; }
    restoring = true;
    Object.keys(fields).forEach(function (p) { fields[p].value = getPath(c.content || {}, p); });
    var sg = (c.content && c.content.signature) || {};
    setSigMode(sg.mode); paintSig();
    if (TPL[c.template]) { S.tpl = c.template; }
    if (LANGS[c.langue]) { S.langue = c.langue; }
    S.cvId = parseInt(c.cv_id, 10) || 0;
    var d = c.design || {};
    S.design.accent = /^#[0-9a-f]{6}$/i.test(d.accent || '') ? d.accent.toLowerCase() : S.design.accent;
    ['font', 'margin', 'align', 'page', 'ink', 'paper', 'fs', 'gp', 'gs'].forEach(function (k) { if (d[k]) { S.design[k] = d[k]; } });
    S.design.bg = typeof d.bg === 'string' ? d.bg : '';
    if (isFinite(parseFloat(d.lh))) { S.design.lh = parseFloat(d.lh); }
    paintAll(); updateCount(); updateSigSamples(); peindrePropositions();
    restoring = false; markDirty(); schedulePreview();
  }
  function redo() { if (hi < hist.length - 1) { hi++; restore(hist[hi]); histButtons(); } }
  if (undoAll) { undoAll.addEventListener('click', function () { record(); if (hi > 0) { hi--; restore(hist[hi]); histButtons(); } }); }
  if (redoAll) { redoAll.addEventListener('click', redo); }
  doc.addEventListener('keydown', function (e) {
    var mod = e.ctrlKey || e.metaKey, k = (e.key || '').toLowerCase();
    if (mod && k === 's') { e.preventDefault(); save(true); return; }
    if (e.key === 'Escape') {
      if (ovCur) { closeOv(); } else if (menu && !menu.hidden) { closeMenu(); } else if (openPop) { var b = $('[data-pop][aria-expanded="true"]', root); closePops(); if (b) { try { b.focus(); } catch (x) { /* ignoré */ } } } else if (full) { toggleFull(false); }
      return;
    }
    if (RO || !mod || (k !== 'z' && k !== 'y')) { return; }
    var t = e.target, tag = t && t.tagName ? t.tagName.toLowerCase() : '';
    if (tag === 'input' || tag === 'textarea' || tag === 'select' || (t && t.isContentEditable)) { return; }   // dans un champ : l'annulation native du navigateur
    e.preventDefault();
    if (k === 'y' || e.shiftKey) { redo(); } else { record(); if (hi > 0) { hi--; restore(hist[hi]); histButtons(); } }
  });

  /* ───────────────────────────── le champ sélectionné → la zone de la lettre qui lui correspond ─────────────────────────────
   * Comme dans l'éditeur de CV : quand le curseur entre dans un champ, la zone correspondante de la feuille est amenée dans la partie
   * visible de l'aperçu SI elle ne l'est pas entièrement ; si elle l'est déjà, rien ne bouge (pas de saut inutile).
   * Les sélecteurs viennent de cette liste fermée (clé = premier segment du chemin du champ) : aucune valeur saisie ne sert de sélecteur.
   * Plusieurs sélecteurs = repli dans l'ordre (une zone vide n'existe pas dans la feuille : on vise la zone voisine).
   */
  var ZONES = {
    sender: ['.lt-head'], recipient: ['.lt-recipient'], lieu: ['.lt-place', '.lt-recipient'], date: ['.lt-place', '.lt-recipient'],
    objet: ['.lt-subject'], salutation: ['.lt-salut', '.lt-subject'], body: ['.lt-body'], closing: ['.lt-close', '.lt-body'],
    signature: ['.lt-sign'], pj: ['.lt-pj', '.lt-sign']
  };
  var ZTOP = 16, ZBOTTOM = 24, lastZone = null;
  var reduced = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  function zoneOf(path) { var k = String(path || '').split('.')[0]; return Object.prototype.hasOwnProperty.call(ZONES, k) ? ZONES[k] : null; }
  /** Fait défiler la feuille de devant jusqu'à la zone. Sans effet si l'aperçu est masqué (téléphone, volet « formulaire »), pas prêt, ou si la zone est déjà entièrement visible. */
  function revealZone(sels) {
    var fr = front, d, win, node = null, i;
    if (!sels || !fr || !fr.offsetWidth || !fr.offsetHeight) { return false; }
    try { d = fr.contentDocument; win = fr.contentWindow; } catch (e) { return false; }
    if (!d || !d.body || !win) { return false; }
    for (i = 0; i < sels.length && !node; i++) { node = d.querySelector(sels[i]); }
    if (!node) { return false; }
    var r = node.getBoundingClientRect(), vh = win.innerHeight, to = null;
    if (r.height > vh - ZTOP - ZBOTTOM) {                       // zone plus haute que l'écran (corps d'une longue lettre) : on ne bouge que si son début est hors de vue
      if (r.bottom < ZTOP || r.top > vh - ZBOTTOM) { to = r.top + win.pageYOffset - ZTOP; }
    } else if (r.top < ZTOP) { to = r.top + win.pageYOffset - ZTOP; }
    else if (r.bottom > vh - ZBOTTOM) { to = r.bottom + win.pageYOffset - (vh - ZBOTTOM); }
    if (to === null) { return true; }
    try { win.scrollTo({ top: Math.max(0, to), behavior: reduced ? 'auto' : 'smooth' }); } catch (e) { win.scrollTo(0, Math.max(0, to)); }
    return true;
  }
  root.addEventListener('focusin', function (e) {
    var t = e.target, p = t && t.getAttribute ? t.getAttribute('data-f') : null, z = p ? zoneOf(p) : null;
    if (!z) { return; }
    lastZone = z; revealZone(z);
  });

  /* ───────────────────────────── lecture seule : rien d'autre à brancher ───────────────────────────── */
  if (RO) { window.PHLetterEditor = { readOnly: true }; window.__leReady = true; return; }

  /* ───────────────────────────── champs : saisie, compteur, signature, photo ───────────────────────────── */
  var body = fields.body, countN = $('#leBodyN'), countBox = $('#leBodyCount'), undoBtn = $('#leUndo'), undoBody = null;
  var MAXB = CFG.maxBody || 6000;
  function updateCount() {
    if (countN) { countN.textContent = String(body.value.length); }
    if (countBox) { countBox.classList.toggle('is-full', body.value.length >= MAXB); }
  }
  function sigName() {
    var full = (fv('sender.prenom') + ' ' + fv('sender.nom')).replace(/\s+/g, ' ').trim();
    return (fv('signature.text') || full).trim() || 'Votre nom';
  }
  function updateSigSamples() { var t = sigName(); $$('.le-sigs', root).forEach(function (s) { s.textContent = t; }); }
  function setSigMode(m) {
    if (!sigBlock) { return; }
    sigBlock.setAttribute('data-mode', m === 'image' || m === 'texte' ? m : 'aucune');
  }
  function hideUndo() { undoBody = null; if (undoBtn) { undoBtn.hidden = true; } }
  root.addEventListener('input', function (e) {
    var t = e.target;
    if (!t || !t.getAttribute || !t.getAttribute('data-f')) { return; }
    var p = t.getAttribute('data-f');
    if (p === 'body') { updateCount(); hideUndo(); }
    if (p === 'sender.prenom' || p === 'sender.nom' || p === 'signature.text') { updateSigSamples(); }
    changed();
  });

  function setField(path, v) { if (fields[path]) { fields[path].value = v; } }
  function fillEmpty(path, v) {
    var e = fields[path];
    if (!e || !v || e.value.trim() !== '') { return 0; }
    e.value = v; return 1;
  }
  /** Photo : uniquement un chemin « uploads/… » (le serveur valide la même forme) ; jamais d'adresse extérieure. */
  var photoOk = /^uploads\/[A-Za-z0-9_\-. %\/]+\.(?:jpe?g|png|webp|gif)$/i;
  function paintPhoto() {
    if (!photoBox) { return; }
    var v = fv('sender.photo'), ok = photoOk.test(v) && v.indexOf('..') < 0 && v.indexOf('//') < 0, img = $('img', photoBox), del = $('#lePhotoDel');
    if (img) { img.parentNode.removeChild(img); }
    if (ok) {
      img = el('img', { src: BASE + '/' + v, alt: 'Photo de la lettre', referrerpolicy: 'no-referrer' });
      photoBox.insertBefore(img, photoBox.firstChild);
    }
    photoBox.setAttribute('data-has', ok ? '1' : '0');
    if (del) { del.hidden = !ok; }
  }
  var photoAdd = $('#lePhotoAdd'), photoDel = $('#lePhotoDel');
  /* Téléversement : l'image est recadrée au centre en carré (≤ 640 px) et réduite dans le navigateur, puis envoyée en JPEG ;
     le serveur la décode et la réencode (voir LetterApiController::photo). Rien d'autre qu'un chemin « uploads/… » n'est gardé dans la lettre. */
  var photoFile = $('#lePhotoFile'), photoBusy = false;
  function photoFail(m) { photoBusy = false; if (photoBox) { photoBox.removeAttribute('data-busy'); } toast(m, 'error'); }
  function sendPhoto(file) {
    if (photoBusy || !file) { return; }
    if (!/^image\/(jpeg|png|webp|gif)$/i.test(file.type || '')) { toast('Choisissez une image JPG, PNG ou WebP.', 'error'); return; }
    if (file.size > 12 * 1024 * 1024) { toast('Cette image est trop lourde (12 Mo au plus).', 'error'); return; }
    if (!URLS.photo || !window.URL || !URL.createObjectURL) { toast('Le téléversement n’est pas disponible ici.', 'error'); return; }
    photoBusy = true; if (photoBox) { photoBox.setAttribute('data-busy', '1'); }
    var src = URL.createObjectURL(file), im = new Image();
    im.onerror = function () { URL.revokeObjectURL(src); photoFail('Cette image ne peut pas être lue.'); };
    im.onload = function () {
      URL.revokeObjectURL(src);
      var w = im.naturalWidth || im.width, h = im.naturalHeight || im.height, side = Math.min(w, h), size = Math.min(640, side), url = '';
      if (!side) { photoFail('Cette image ne peut pas être lue.'); return; }
      try {
        var cv = document.createElement('canvas'), g;
        cv.width = size; cv.height = size; g = cv.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, size, size);
        g.drawImage(im, Math.floor((w - side) / 2), Math.floor((h - side) / 2), side, side, 0, 0, size, size);
        url = cv.toDataURL('image/jpeg', 0.86);
      } catch (e) { url = ''; }
      if (url.indexOf('data:image/jpeg') !== 0) { photoFail('Cette image ne peut pas être traitée.'); return; }
      api('POST', URLS.photo, { image: url }).then(function (r) {
        photoBusy = false; if (photoBox) { photoBox.removeAttribute('data-busy'); }
        if (r.ok && r.data && r.data.success && photoOk.test(String(r.data.path || ''))) {
          setField('sender.photo', String(r.data.path)); paintPhoto(); changed();
        } else { toast(r.data && r.data.message ? r.data.message : 'La photo n’a pas pu être envoyée.', 'error'); }
      }).catch(function () { photoFail('Connexion impossible : la photo n’a pas été envoyée.'); });
    };
    im.src = src;
  }
  if (photoAdd) { photoAdd.addEventListener('click', function () { if (photoFile && !photoBusy) { photoFile.click(); } }); }
  if (photoFile) {
    photoFile.addEventListener('change', function () { var f = photoFile.files && photoFile.files[0]; photoFile.value = ''; if (f) { sendPhoto(f); } });
  }
  if (photoDel) { photoDel.addEventListener('click', function () { setField('sender.photo', ''); paintPhoto(); changed(); }); }
  function paintPoste() {
    if (!posteSw) { return; }
    posteSw.setAttribute('aria-checked', fv('sender.poste_titre') === '1' ? 'true' : 'false');
  }
  if (posteSw) {
    posteSw.addEventListener('click', function () { setField('sender.poste_titre', fv('sender.poste_titre') === '1' ? '' : '1'); paintPoste(); changed(); });
  }
  var hintAi = $('#leHintAi'), hintX = $('#leHintX');
  try { if (hintAi && localStorage.getItem('ph_le_hint_ai') === '1') { hintAi.hidden = true; } } catch (e) { /* stockage indisponible : le conseil reste affiché */ }
  if (hintX) { hintX.addEventListener('click', function () { hintAi.hidden = true; try { localStorage.setItem('ph_le_hint_ai', '1'); } catch (e) { /* ignoré */ } }); }

  /** « Vider cette section » : annulable avec le bouton « Annuler » de la barre du haut. */
  var CLEAR = {
    perso: ['sender.prenom', 'sender.nom', 'sender.poste', 'sender.poste_titre', 'sender.photo', 'sender.email', 'sender.telephone', 'sender.adresse', 'sender.cp', 'sender.ville'],
    dest: ['recipient.entreprise', 'recipient.nom', 'recipient.fonction', 'recipient.adresse', 'recipient.cp', 'recipient.ville'],
    contenu: ['objet', 'body']
  };
  var CLEAR_TXT = { perso: 'les informations personnelles (nom, coordonnées, photo…)', dest: 'les informations du destinataire', contenu: 'l’objet et le texte de la lettre' };
  function clearNow(key) {
    (CLEAR[key] || []).forEach(function (p) { setField(p, ''); });
    paintPhoto(); paintPoste(); updateCount(); updateSigSamples(); hideUndo(); changed();
    toast('Section vidée. Le bouton « Annuler » en haut permet de revenir en arrière.', 'success');
  }
  /** Vider une rubrique efface plusieurs champs d'un coup : on demande toujours confirmation (comme pour toute suppression). */
  var cfOv = $('#leOvConfirm'), cfYes = $('#leCfYes'), cfFn = null;
  function confirmDo(title, text, okLabel, fn) {
    if (!cfOv) { fn(); return; }
    $('#leCfT').textContent = title; $('#leCfP').textContent = text; cfYes.textContent = okLabel; cfFn = fn;
    openOv(cfOv);
    setTimeout(function () { var n = $('#leCfNo'); if (n && !cfOv.hidden) { try { n.focus(); } catch (e) { /* ignoré */ } } }, 40);   // le focus sur « Annuler » : Entrée ne détruit jamais par réflexe
  }
  if (cfYes) { cfYes.addEventListener('click', function () { var fn = cfFn; cfFn = null; closeOv(); if (fn) { fn(); } }); }
  function clearSection(key) {
    confirmDo('Vider cette section ?', 'Vous allez effacer ' + (CLEAR_TXT[key] || 'cette section') + '. Vous pourrez revenir en arrière avec le bouton « Annuler » en haut.', 'Vider', function () { clearNow(key); });
  }

  /* ───────────────────────────── barre flottante : modèle · police · espacement · mise en page · couleur ───────────────────────────── */
  var pillEl = $('#lePill'), dot = $('#leDot'), lhIn = $('#leLh'), lhOut = $('#leLhOut'), customColor = $('#leAccentCustom');
  function setChecked(list, attr, val) { list.forEach(function (b) { b.setAttribute('aria-checked', b.getAttribute(attr) === val ? 'true' : 'false'); }); }
  function paintTpl() {
    setChecked($$('.le-tpl', doc), 'data-tpl', S.tpl);
    if (pillEl) { pillEl.textContent = (TPL[S.tpl] && TPL[S.tpl].name) || ''; }
  }
  function paintAccent() {
    var a = S.design.accent, on = false;
    $$('.le-swc[data-accent]', doc).forEach(function (s) { var is = s.getAttribute('data-accent').toLowerCase() === a; s.setAttribute('aria-pressed', is ? 'true' : 'false'); if (is) { on = true; } });
    if (customColor) { customColor.value = a; if (customColor.parentNode) { customColor.parentNode.classList.toggle('is-on', !on); } }
    if (dot) { dot.style.setProperty('--c', a); }
  }
  var designListeners = [];
  function paintDesign() {
    var d = S.design;
    setChecked($$('.le-fontb', doc), 'data-font', d.font);
    setChecked($$('.le-segb[data-margin]', doc), 'data-margin', d.margin);
    setChecked($$('.le-segb[data-align]', doc), 'data-align', d.align);
    setChecked($$('.le-segb[data-page]', doc), 'data-page', d.page);
    if (lhIn) { lhIn.value = d.lh.toFixed(2); }
    if (lhOut) { lhOut.textContent = d.lh.toFixed(2); }
    $$('input[data-dz]', doc).forEach(function (r) { var k = r.getAttribute('data-dz'), n = +r.getAttribute('data-dzfmt'), o = $('#' + r.id + 'Out'); r.value = d[k].toFixed(n); if (o) { o.textContent = d[k].toFixed(n); } });
    $$('.le-swc[data-dzc]', doc).forEach(function (s) { s.setAttribute('aria-pressed', s.getAttribute('data-hex') === d[s.getAttribute('data-dzc')] ? 'true' : 'false'); });
    $$('input[data-dzi]', doc).forEach(function (i) { i.value = d[i.getAttribute('data-dzi')]; });
    paintAccent();
    designListeners.forEach(function (fn) { try { fn(); } catch (e) { /* ignoré */ } });
  }
  var langCode = $('#leLangCode');
  function paintLang() { if (langCode && window.PHEditeurs) { window.PHEditeurs.langue($('#leLangBtn'), langCode, S.langue, 'Langue de cette lettre'); } }   // la page reste en français, seule la lettre change (D-133)
  var cvBtn = $('#leCvBtn'), cvBtnT = $('#leCvBtnT'), aiCv = $('#leAiCv'), cvNoneBtn = $('#leCvNoneBtn');
  function cvLabel(id) { var b = $('.le-cvc[data-cv="' + id + '"] .le-cvc-t b', doc); return b ? b.textContent : ''; }
  function paintCv() {
    var lab = S.cvId > 0 ? cvLabel(S.cvId) : '', imp = fv('ctx.cv_name').trim();
    if (!lab && imp) { lab = tr('CV importé :') + ' ' + imp; }
    var ib = $('#leCvImp', doc), ibn = $('#leCvImpName', doc); if (ib) { ib.hidden = !imp; } if (ibn) { ibn.textContent = imp; }
    if (cvBtnT) { cvBtnT.textContent = lab || 'Importer mes informations'; }
    if (cvBtn) { cvBtn.setAttribute('data-set', lab ? '1' : '0'); }
    $$('.le-cvc', doc).forEach(function (b) { b.setAttribute('aria-pressed', parseInt(b.getAttribute('data-cv'), 10) === S.cvId ? 'true' : 'false'); });
    if (aiCv) { aiCv.textContent = lab ? tr('CV utilisé par l’assistant :') + ' ' + lab + '.' : 'CV utilisé : aucun. Choisissez-en un avec « Sélectionner un CV » pour une lettre qui vous ressemble.'; }
    if (cvNoneBtn) { cvNoneBtn.hidden = S.cvId < 1; }
    var x = $('#leCvX'); if (x) { x.hidden = !lab; }
  }
  /* Gras / italique : « **mot** » et « *mot* » autour de la sélection (bouton ou Ctrl/⌘ + B / I) ; un second appui retire la mise en forme. */
  function wrapBody(mark) {
    var t = body, v = t.value, s = t.selectionStart, e = t.selectionEnd, m = mark.length, out, a, b;
    if (t.readOnly || t.disabled || typeof s !== 'number') { return; }
    if (s >= m && v.substr(s - m, m) === mark && v.substr(e, m) === mark && v.charAt(s - m - 1) !== '*' && v.charAt(e + m) !== '*') { out = v.slice(0, s - m) + v.slice(s, e) + v.slice(e + m); a = s - m; b = e - m; }
    else if (e - s >= 2 * m && v.substr(s, m) === mark && v.substr(e - m, m) === mark) { out = v.slice(0, s) + v.slice(s + m, e - m) + v.slice(e); a = s; b = e - 2 * m; }
    else {
      if (v.length + 2 * m > MAXB) { toast('Limite de caractères atteinte.', 'info'); return; }
      out = v.slice(0, s) + mark + v.slice(s, e) + mark + v.slice(e); a = s + m; b = e + m;
    }
    t.value = out; t.setSelectionRange(a, b); t.focus();
    fireInput(t);
  }
  /* Titre / liste à puces / liste numérotée : préfixe de chaque ligne touchée par la sélection (« ## », « - », « 1. »). Un second appui sur les mêmes lignes le retire. */
  function fireInput(t) { var ev; try { ev = new Event('input', { bubbles: true }); } catch (x) { ev = document.createEvent('Event'); ev.initEvent('input', true, false); } t.dispatchEvent(ev); }
  function lineFmt(kind) {
    var t = body, v = t.value, s = t.selectionStart, e = t.selectionEnd;
    if (t.readOnly || t.disabled || typeof s !== 'number') { return; }
    var a = v.lastIndexOf('\n', s - 1) + 1, z = (e > s && v.charAt(e - 1) === '\n') ? e - 1 : v.indexOf('\n', e);
    if (z < 0) { z = v.length; }
    if (z < a) { z = a; }
    var re = kind === 'ul' ? /^(?:[-•*])\s+/ : kind === 'ol' ? /^\d{1,3}[.)]\s+/ : /^#{1,3}\s+/, lines = v.slice(a, z).split('\n');
    var used = lines.filter(function (l) { return l.trim() !== ''; }), allOn = used.length > 0 && used.every(function (l) { return re.test(l); }), n = 0;
    var out = lines.map(function (l) {
      if (l.trim() === '') { return l; }
      var bare = l.replace(/^(?:#{1,3}|[-•*]|\d{1,3}[.)])\s+/, '');
      if (allOn) { return bare; }
      n++;
      return (kind === 'ul' ? '- ' : kind === 'ol' ? n + '. ' : '## ') + bare;
    }).join('\n');
    if (v.length - (z - a) + out.length > MAXB) { toast('Limite de caractères atteinte.', 'info'); return; }
    t.value = v.slice(0, a) + out + v.slice(z); t.setSelectionRange(a, a + out.length); t.focus(); fireInput(t);
  }
  $$('[data-fmt]', root).forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.getAttribute('data-fmt');
      if (k === 'ul' || k === 'ol' || k === 'h') { lineFmt(k); } else { wrapBody(k === 'i' ? '*' : '**'); }
    });
  });
  /* Entrée au bout d'une ligne de liste : l'élément suivant arrive tout seul (numéro suivant) ; Entrée sur un élément vide termine la liste. */
  function continueList(e) {
    var t = body, v = t.value, s = t.selectionStart;
    if (e.key !== 'Enter' || e.shiftKey || e.ctrlKey || e.metaKey || e.altKey || e.isComposing || s !== t.selectionEnd) { return; }
    var a = v.lastIndexOf('\n', s - 1) + 1, z = v.indexOf('\n', s); if (z < 0) { z = v.length; }
    if (s !== z) { return; }
    var m = /^(?:([-•*])|(\d{1,3})([.)]))\s+(.*)$/.exec(v.slice(a, z));
    if (!m) { return; }
    e.preventDefault();
    if (m[4].trim() === '') { t.value = v.slice(0, a) + v.slice(z); t.setSelectionRange(a, a); fireInput(t); return; }
    var pre = m[1] ? m[1] + ' ' : (parseInt(m[2], 10) + 1) + m[3] + ' ', add = '\n' + pre;
    if (v.length + add.length > MAXB) { return; }
    t.value = v.slice(0, s) + add + v.slice(s); t.setSelectionRange(s + add.length, s + add.length); fireInput(t);
  }
  if (body) {
    body.addEventListener('keydown', continueList);
    body.addEventListener('keydown', function (e) {
      if (!(e.ctrlKey || e.metaKey) || e.altKey || e.shiftKey) { return; }
      var k = (e.key || '').toLowerCase();
      if (k === 'b') { e.preventDefault(); wrapBody('**'); } else if (k === 'i') { e.preventDefault(); wrapBody('*'); }
    });
  }

  function paintOffer() {
    var b = $('#leOfferBtn'), bt = $('#leOfferBtnT'), v = fv('ctx.offre').trim();
    if (bt) { bt.textContent = v || 'Sélectionner une offre'; }
    if (b) { b.setAttribute('data-set', v ? '1' : '0'); }
    var x = $('#leOfferX'); if (x) { x.hidden = !v; }
  }
  // Croix : retirer l'offre ou le CV choisis (l'IA ne s'en sert plus)
  var offerX = $('#leOfferX'), cvX = $('#leCvX');
  if (offerX) { offerX.addEventListener('click', function () { ['ctx.offre', 'ctx.poste', 'ctx.entreprise', 'ctx.annonce'].forEach(function (k) { setField(k, ''); }); paintOffer(); changed(); }); }
  if (cvX) { cvX.addEventListener('click', function () { S.cvId = 0; setField('ctx.cv_name', ''); setField('ctx.cv_text', ''); paintCv(); changed(); }); }
  /* Fenêtre du CV : onglets « Mes CV » / « Importer un CV ». L'import envoie le fichier au serveur, qui renvoie son texte (fichier non conservé). */
  $$('.le-cvtab', doc).forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.getAttribute('data-cvtab');
      $$('.le-cvtab', doc).forEach(function (x) { var on = x === b; x.classList.toggle('is-on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); });
      $$('[data-cvpane]', doc).forEach(function (p) { p.hidden = p.getAttribute('data-cvpane') !== k; });
      $$('[data-cvsearch]', doc).forEach(function (s) { s.hidden = k !== 'mine'; });
    });
  });
  var cvFile = $('#leCvFile', doc), cvDrop = $('#leCvDrop', doc), cvErrEl = $('#leCvErr', doc);
  /* photos allégées sur l'appareil avant l'envoi (D-091) */
  function alleger(l) { return window.PHPhoto ? window.PHPhoto.alleger(l) : Promise.resolve(l); }
  /* Le document importé donne aussi le nom, l'e-mail, le téléphone, la ville et le métier (D-095) : même question que pour un CV du site. */
  function coordonnees(d) {
    var x = d.data, pret = d.profil ? Promise.resolve(d.profil) : (x ? Promise.resolve({ prenom: x.prenom, nom: x.nom, email: x.email, telephone: x.telephone, ville: x.localisation, poste: x.titre }) : (function () {
      var fd = new FormData(); fd.append('texte', String(d.text || '').slice(0, 8000));
      return fetch(URLS.cvImport, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) { return (j && j.profil) || {}; }).catch(function () { return {}; });
    })());
    return pret.then(function (p) {
      closeOv();
      return appliquerProfil(p).then(function (n) {
        paintCv(); updateSigSamples(); changed();
        toast(n > 0 ? 'CV importé : vos coordonnées sont reprises et l’IA s’en servira pour écrire.' : 'CV importé : l’IA s’en servira pour proposer le texte.', 'success');
      });
    });
  }
  var cvLit = false;   // une lecture à la fois : le fichier ne change pas pendant l'analyse
  function cvVerrou(on) { cvLit = on; [cvDrop, camBtn].forEach(function (b) { if (b) { b.classList.toggle('is-busy', on); b.setAttribute('aria-disabled', on ? 'true' : 'false'); } }); }
  function cvImport(file) {
    if (!file || !URLS.cvImport || cvLit) { return; }
    if (cvErrEl) { cvErrEl.hidden = true; }
    if (file.size > 10 * 1024 * 1024 && !/^image\//.test(file.type)) { if (cvErrEl) { cvErrEl.textContent = 'Fichier trop lourd : 10 Mo au plus.'; cvErrEl.hidden = false; } return; }
    cvVerrou(true);
    alleger([file]).then(function (l) {
      var fd = new FormData(); fd.append('file', l[0], l[0].name);
      return window.PHPhoto.envoyer(URLS.cvImport, fd);
    }).then(function (r) { return r.json; }).then(function (d) { return window.PHPhoto ? window.PHPhoto.secours(d) : d; }).then(function (d) {
      var r = { data: d };
      if (!d || !d.success) { throw new Error((d && (d.error || d.message)) || 'Import impossible.'); }
      return siOffre(r.data.text).then(function (fait) {
        if (fait) { closeOv(); return; }
        setField('ctx.cv_name', r.data.name); setField('ctx.cv_text', r.data.text);
        return coordonnees(r.data);
      });
    }).catch(function (e) { if (cvErrEl) { cvErrEl.textContent = e.message || 'Import impossible.'; cvErrEl.hidden = false; } }).then(function () { cvVerrou(false); });
  }
  if (cvDrop && cvFile) {
    cvDrop.addEventListener('click', function () { if (!cvLit) { cvFile.click(); } });
    cvDrop.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); cvFile.click(); } });
    cvFile.addEventListener('change', function () { cvImport(cvFile.files && cvFile.files[0]); cvFile.value = ''; });
    ['dragenter', 'dragover'].forEach(function (n) { cvDrop.addEventListener(n, function (e) { e.preventDefault(); cvDrop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (n) { cvDrop.addEventListener(n, function (e) { e.preventDefault(); cvDrop.classList.remove('is-over'); }); });
    cvDrop.addEventListener('drop', function (e) { cvImport(e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]); });
  }
  /* « Prendre en photo » : les photos du CV papier partent vers l'extraction IA existante (/api/ai/extract, comme l'import du CV) ;
     les informations lues reviennent en JSON, rangées en texte dans ctx.cv_text. Les images ne sont pas conservées. */
  /** Une offre déposée à la place du CV (D-131) : elle devient l'offre visée par la lettre. */
  function siOffre(x) {
    if (x && typeof x === 'object') { closeOv(); applyOffer({ titre: x.titre, employeur: x.employeur, lieu: x.lieu, annonce: x.texte }); return Promise.resolve(true); }
    if (String(x || '').length < 80 || !URLS.offerImport) { return Promise.resolve(false); }
    var fd = new FormData(); fd.append('texte', String(x).slice(0, 8000));
    return fetch(URLS.offerImport, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: fd }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d || !d.success || !d.offre) { return false; }
      closeOv();
      applyOffer({ titre: d.titre, employeur: d.employeur, lieu: d.lieu, annonce: d.texte }); return true;
    }).catch(function () { return false; });
  }
  var cam = $('#leCvCam', doc), camBtn = $('#leCvCamBtn', doc), camMsg = $('#leCvCamMsg', doc);
  function camText(d, depth) {
    if (depth > 4 || d === null || d === undefined) { return ''; }
    if (typeof d !== 'object') { return String(d); }
    var out = [];
    Object.keys(d).forEach(function (k) { var v = camText(d[k], depth + 1).trim(); if (v) { out.push(Array.isArray(d) ? v : k + ' : ' + v); } });
    return out.join('\n');
  }
  if (cam && camBtn) {
    camBtn.addEventListener('click', function () { if (!cvLit) { cam.click(); } });
    camBtn.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); cam.click(); } });
    cam.addEventListener('change', function () {
      var files = Array.prototype.slice.call(cam.files || [], 0, 4).filter(function (f) { return /^image\//.test(f.type); });
      cam.value = '';
      if (!files.length || cvLit) { return; }
      cvVerrou(true);
      var fd = new FormData(); fd.append('form_type', 'cv');
      if (cvErrEl) { cvErrEl.hidden = true; }
      var suivi = window.PHProgression && camMsg ? window.PHProgression.ouvrir(camMsg.parentNode, { titre: 'Lecture de votre CV en cours', base: BASE || '', etapes: ['Envoi', 'Lecture des photos', 'Analyse par l’IA', 'Ajout à votre lettre'] }) : null;
      if (suivi) { fd.append('progress_id', suivi.id); }
      alleger(files).then(function (l) {
        // page imprimée et nette : lue sur l'appareil, sans attendre l'IA (D-131)
        return window.PHPhoto.dabord(l, function (x) { if (suivi) { suivi.avancer(5 + 60 * x, 'Lecture de la photo…', 1); } }).then(function (t) {
          if (t) { fd.append('text_input', t.slice(0, 30000)); } else { l.forEach(function (f) { fd.append('files[]', f, f.name); }); }
          if (suivi) { suivi.suivre(); }
          return window.PHPhoto.envoyer((BASE || '') + '/api/ai/extract', fd);
        });
      }).then(function (r) { return r.json; }).then(function (d) {
        return window.PHPhoto ? window.PHPhoto.secours(d, null, function (x) { if (suivi) { suivi.avancer(35 + 50 * x, 'Lecture de la photo sur votre appareil…', 1); } }) : d;
      }).then(function (d) {
        if (!d || !d.success) { throw new Error((d && (d.error || d.message)) || 'Lecture impossible.'); }
        if (d.offre || !d.data) { return siOffre(d.offre || String(d.text || '')).then(function (fait) { if (fait) { if (suivi) { suivi.fin('Offre lue !'); suivi = null; } return; } return ranger(d); }); }
        return ranger(d);
      }).catch(function (e) { if (cvErrEl) { cvErrEl.textContent = e.message || 'Lecture impossible.'; cvErrEl.hidden = false; } }).then(function () {
        if (suivi) { suivi.fermer(); }
        cvVerrou(false); if (camMsg) { camMsg.textContent = 'Les photos ne sont pas conservées : l’IA en lit le texte pour écrire votre lettre.'; }
      });
      function ranger(d) {
        var txt = (d.data ? camText(d.data, 0) : String(d.text || '')).slice(0, 6000);
        if (txt.trim().length < 40) { throw new Error('Rien de lisible sur ces photos. Reprenez-les bien à plat et éclairées.'); }
        setField('ctx.cv_name', 'photo du CV'); setField('ctx.cv_text', txt);
        if (suivi) { suivi.fin('CV lu !'); suivi = null; }
        return coordonnees(d);
      }
    });
  }  var cvImpDel = $('#leCvImpDel', doc);
  if (cvImpDel) { cvImpDel.addEventListener('click', function () { setField('ctx.cv_name', ''); setField('ctx.cv_text', ''); paintCv(); changed(); }); }
  function paintAll() { paintTpl(); paintDesign(); paintLang(); paintCv(); paintPhoto(); paintPoste(); paintOffer(); }

  /* — fenêtres de la barre */
  var pops = {}, openPop = null, thumbsLoaded = false, thumbsAccent = '', thumbTimer = null;
  $$('[data-popbox]', doc).forEach(function (p) {
    pops[p.getAttribute('data-popbox')] = p;
    // En-tête des feuilles du bas (téléphone) : titre + croix. Masqué sur ordinateur par la feuille de style.
    var px = el('button', { type: 'button', class: 'le-mx', 'aria-label': 'Fermer' }); px.appendChild(icon('x', 18));
    px.addEventListener('click', function () { closePops(); });
    p.insertBefore(el('div', { class: 'le-pop-h' }, [el('strong', { text: p.getAttribute('aria-label') || '' }), px]), p.firstChild);
  });
  function fitThumbs() {
    $$('.le-th', doc).forEach(function (th) {
      var f = $('iframe', th), w = th.clientWidth;
      if (f && w > 0) { f.style.transform = 'scale(' + (w / 794).toFixed(5) + ')'; }
    });
  }
  function loadThumbs() {
    thumbsAccent = S.design.accent; thumbsLoaded = true;
    $$('.le-th iframe', doc).forEach(function (f) {
      var s = f.getAttribute('data-src'); if (!s) { return; }
      f.src = s + '?accent=' + encodeURIComponent(S.design.accent);
    });
    fitThumbs();
  }
  function closePops() {
    if (!openPop) { return; }
    var p = pops[openPop]; if (p) { p.hidden = true; }
    $$('[data-pop]', root).forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
    if (scrim && (!menu || menu.hidden)) { scrim.hidden = true; }
    openPop = null;
  }
  function placePop(name, anchor) {
    var p = pops[name], tb = $('#leTb'), pv = preview;
    if (!p) { return; }
    if (MOBILE.matches) { p.style.left = ''; p.style.width = ''; p.style.bottom = ''; return; }
    var a = (anchor || tb).getBoundingClientRect(), t = tb.getBoundingClientRect(), v = pv.getBoundingClientRect(), vh = window.innerHeight;
    p.style.bottom = (vh - t.top + 10) + 'px';
    if (name === 'tpl') { p.style.left = (v.left + 12) + 'px'; p.style.width = (v.width - 24) + 'px'; }
    else {
      var w = 300, left = clamp(a.left + a.width / 2 - w / 2, v.left + 8, Math.max(v.left + 8, v.right - w - 8));
      p.style.width = w + 'px'; p.style.left = left + 'px';
    }
  }
  function togglePop(name, anchor, btnForAria) {
    if (openPop === name) { closePops(); return; }
    closeMenu(true); closePops();
    var p = pops[name]; if (!p) { return; }
    p.hidden = false; openPop = name;
    if (btnForAria) { btnForAria.setAttribute('aria-expanded', 'true'); }
    if (MOBILE.matches && scrim) { scrim.hidden = false; }
    placePop(name, anchor);
    if (name === 'tpl') {
      if (window.PHEditeurs) { window.PHEditeurs.defiler($('.le-tpls', p)).maj(); }
      if (!thumbsLoaded || thumbsAccent !== S.design.accent) { loadThumbs(); } else { fitThumbs(); }
      var sel = $('.le-tpl[aria-checked="true"]', p);
      if (sel && sel.parentNode) {   // le modèle choisi au centre de la bande, calé sur une carte entière (jamais une carte coupée sur le bord)
        var strip = sel.parentNode, step = sel.offsetWidth + 12, mid = sel.offsetLeft - (strip.clientWidth - sel.offsetWidth) / 2;
        strip.scrollLeft = Math.max(0, Math.round((mid - 4) / step) * step);
      }
    }
  }
  if (window.phFermerAuChoix) { Object.keys(pops).forEach(function (k) { window.phFermerAuChoix(pops[k], closePops); }); }
  $$('[data-pop]', root).forEach(function (b) { b.addEventListener('click', function () { togglePop(b.getAttribute('data-pop'), b, b); }); });
  var dockTpl = $('#leDockTpl');
  if (dockTpl) { dockTpl.addEventListener('click', function () { togglePop('tpl', dockTpl, null); }); }
  doc.addEventListener('mousedown', function (e) {
    if (!openPop) { return; }
    if (closest(e.target, '.le-pop') || closest(e.target, '[data-pop]') || closest(e.target, '#leDockTpl')) { return; }
    closePops();
  });
  doc.addEventListener('touchstart', function (e) {
    if (!openPop) { return; }
    if (closest(e.target, '.le-pop') || closest(e.target, '[data-pop]') || closest(e.target, '#leDockTpl')) { return; }
    closePops();
  }, { passive: true });
  window.addEventListener('resize', function () { if (openPop) { var b = $('[data-pop][aria-expanded="true"]', root); placePop(openPop, b); if (openPop === 'tpl') { fitThumbs(); } } });

  function applyTemplate(key) {
    if (!TPL[key]) { return; }
    if (key === S.tpl) { closePops(); return; }
    var a = TPL[S.tpl] || {}, b = TPL[key] || {}, d = S.design, oldAlign = defaultAlign(S.tpl);
    // La couleur, la police et l'alignement suivent le modèle chacun de leur côté, et seulement si l'utilisateur ne les avait pas personnalisés
    if (a.accent && b.accent && d.accent === String(a.accent).toLowerCase()) { d.accent = String(b.accent).toLowerCase(); }
    if (a.font && b.font && d.font === a.font) { d.font = b.font; }
    if (d.align === oldAlign) { d.align = defaultAlign(key); }
    S.tpl = key; paintTpl(); paintDesign(); changed(); closePops();
  }
  doc.addEventListener('click', function (e) {
    var t = e.target, b;
    if ((b = closest(t, '.le-tpl'))) { applyTemplate(b.getAttribute('data-tpl')); }
    else if ((b = closest(t, '.le-fontb'))) { S.design.font = b.getAttribute('data-font'); paintDesign(); changed(); }
    else if ((b = closest(t, '.le-segb[data-margin]'))) { S.design.margin = b.getAttribute('data-margin'); paintDesign(); changed(); }
    else if ((b = closest(t, '.le-segb[data-align]'))) { S.design.align = b.getAttribute('data-align'); paintDesign(); changed(); }
    else if ((b = closest(t, '.le-segb[data-page]'))) { S.design.page = b.getAttribute('data-page'); paintDesign(); changed(); }
    else if ((b = closest(t, '.le-swc[data-accent]'))) { setAccent(b.getAttribute('data-accent')); }
    else if ((b = closest(t, '.le-swc[data-dzc]'))) { S.design[b.getAttribute('data-dzc')] = b.getAttribute('data-hex'); paintDesign(); changed(); }
  });
  // Taille de police, espacements (curseurs) et couleurs libres du texte / du fond : mêmes réglages que la barre du CV
  doc.addEventListener('input', function (e) {
    var t = e.target, k;
    if (!t || !t.getAttribute) { return; }
    if ((k = t.getAttribute('data-dz'))) { var v = parseFloat(t.value), n = +t.getAttribute('data-dzfmt'), o = $('#' + t.id + 'Out'); if (!isFinite(v)) { return; } S.design[k] = v; if (o) { o.textContent = v.toFixed(n); } changed(); }
    else if ((k = t.getAttribute('data-dzi')) && /^#[0-9a-f]{6}$/i.test(t.value)) { S.design[k] = t.value.toLowerCase(); paintDesign(); changed(); }
  });
  function setAccent(hex) {
    if (!/^#[0-9a-f]{6}$/i.test(hex)) { return; }
    S.design.accent = hex.toLowerCase(); paintAccent(); changed();
    if (thumbsLoaded) { clearTimeout(thumbTimer); thumbTimer = setTimeout(function () { if (openPop === 'tpl') { loadThumbs(); } }, 300); }
  }
  if (customColor) { customColor.addEventListener('input', function () { setAccent(customColor.value); }); }
  if (lhIn) {
    lhIn.addEventListener('input', function () {
      var v = parseFloat(lhIn.value); if (!isFinite(v)) { return; }
      S.design.lh = Math.round(v * 20) / 20; if (lhOut) { lhOut.textContent = S.design.lh.toFixed(2); } changed();
    });
  }

  /* — langue */
  function setLang(code) {
    if (!LANGS[code]) { return; }
    if (code === S.langue) { if (code !== 'fr') { offerTranslation(code); } return; }   // rechoisir la langue repropose la traduction
    record();
    var de = S.langue, depart = hi;
    var A = TEXTS[S.langue] || {}, B = TEXTS[code] || {};
    // Les formules d'origine suivent la langue ; un texte modifié par l'utilisateur n'est jamais touché
    ['salutation', 'closing'].forEach(function (k) { if (fields[k] && A[k] && B[k] && fields[k].value === A[k]) { fields[k].value = B[k]; } });
    if (fields.pj && A.cv && B.cv && fields.pj.value === A.cv) { fields.pj.value = B.cv; }
    var poste = fv('ctx.poste').trim();
    if (fields.objet && poste && A.apply && B.apply && fields.objet.value === A.apply + poste) { fields.objet.value = B.apply + poste; }
    S.langue = code; paintLang(); changed();
    if (origine && origine.de === code) {          // retour à la langue de départ : les textes d'origine, mot pour mot, sans l'IA
      var n = 0;
      Object.keys(origine.t).forEach(function (k) { if (fv(k) === origine.t[k][1]) { setField(k, origine.t[k][0]); n++; } });
      origine = null;
      if (n) { updateCount(); hideUndo(); changed(); record(); toast('Votre lettre est de nouveau en ' + nomLangue(code) + ', avec vos textes d’origine.', 'success'); return; }
    }
    trDe = de; trDepart = depart;
    offerTranslation(code);
  }

  /* — traduction du texte rédigé par l'IA (même principe que l'éditeur de CV) */
  var ovTr = $('#leOvTr'), trGo = $('#leTrGo'), trKeep = $('#leTrKeep'), trErr = $('#leTrErr'), trCode = '', trDe = 'fr', trDepart = -1;
  var origine = null;   // textes d'avant la traduction : { de: langue, t: { champ: [origine, traduit] } }
  var TR_KEYS = ['objet', 'salutation', 'body', 'sender.poste', 'recipient.fonction', 'closing', 'pj'];
  var TR_FAIL = 'La traduction n’a pas abouti. Veuillez réessayer dans un instant.';
  function tr(s) { return s; }
  function trFields(code) {
    var out = {}, T = TEXTS[code] || {};
    TR_KEYS.forEach(function (k) { var v = fv(k); if (v.trim() && !((k === 'salutation' || k === 'closing') && v === T[k]) && !(k === 'pj' && v === T.cv)) { out[k] = v; } });
    return out;
  }
  function nomLangue(code) { try { return new Intl.DisplayNames(['fr'], { type: 'language' }).of(code) || LANGS[code]; } catch (e) { return LANGS[code]; } }   // « anglais », pas « English »
  function offerTranslation(code) {
    if (!ovTr || !Object.keys(trFields(code)).length) { return; }
    trCode = code; trErr.hidden = true; trGo.disabled = false; trGo.textContent = 'Traduire avec l’IA';
    $('#leTrT').textContent = tr('Traduire en {0} ?').replace('{0}', nomLangue(code));
    openOv(ovTr);
  }
  if (trGo) {
    trGo.addEventListener('click', function () {
      var code = trCode, sent = trFields(code);
      trGo.disabled = true; trGo.textContent = 'Traduction en cours…'; trErr.hidden = true;
      function fail(msg) { trGo.disabled = false; trGo.textContent = 'Réessayer'; trErr.textContent = msg || tr(TR_FAIL); trErr.hidden = false; }
      api('POST', URLS.translate, { lang: code, fields: sent, lettre_id: LETTRE_ID }).then(function (r) {
        if (!r.ok || !r.data || !r.data.success) { fail(r.data && (r.data.error || r.data.message)); return; }
        if (ovCur !== ovTr || S.langue !== code) { return; }   // fenêtre fermée entre-temps : on ne touche à rien
        record();
        // la langue et le texte forment une seule étape : un seul « Annuler » remet la lettre dans sa langue d'origine
        if (trDepart >= 0 && hi === trDepart + 1) { hist = hist.slice(0, hi); hi = trDepart; }
        trDepart = -1;
        var o = { de: origine ? origine.de : trDe, t: {} };
        Object.keys(r.data.translations).forEach(function (k) {
          if (sent[k] === undefined || fv(k) !== sent[k]) { return; }
          setField(k, r.data.translations[k]);
          o.t[k] = [origine && origine.t[k] && origine.t[k][1] === sent[k] ? origine.t[k][0] : sent[k], fv(k)];
        });
        origine = o;
        updateCount(); hideUndo(); changed(); record(); closeOv();
        toast(tr('Texte traduit. Vous pouvez annuler avec le bouton ↶.'), 'success');
      }).catch(function () { fail(); });
    });
  }

  /* ───────────────────────────── choix du CV ───────────────────────────── */
  var ovCv = $('#leOvCv'), cvErr = $('#leCvErr'), cvQ = $('#leCvQ'), cvNone = $('#leCvNone');
  if (cvBtn) { cvBtn.addEventListener('click', function () { if (cvErr) { cvErr.hidden = true; } openOv(ovCv); }); }
  if (cvQ) {
    cvQ.addEventListener('input', function () {
      var q = cvQ.value.trim().toLowerCase(), n = 0;
      $$('.le-cvc', ovCv).forEach(function (b) { var ok = q === '' || (b.getAttribute('data-q') || '').indexOf(q) > -1; b.parentNode.hidden = !ok; if (ok) { n++; } });
      if (cvNone) { cvNone.hidden = n > 0; }
    });
  }
  /** Coordonnées lues dans un CV, rangées dans la lettre. @return Promise<number|null> champs remplis ; null si la personne a fermé la question */
  function appliquerProfil(p) {
    var n = 0, R = window.PHRemplir, avant = {}, lu = {}, vers = {};
    [['sender.prenom', 'prenom'], ['sender.nom', 'nom'], ['sender.email', 'email'], ['sender.telephone', 'telephone'], ['sender.adresse', 'adresse'], ['sender.ville', 'ville'], ['sender.poste', 'poste']].forEach(function (m) {
      vers[m[1]] = m[0]; avant[m[1]] = fv(m[0]); lu[m[1]] = p[m[1]] || '';
    });
    // coordonnées déjà écrites et différentes : on demande (D-092) ; « ajouter à la suite » n'a pas de sens pour un nom ou un numéro
    return (R ? R.choisir(R.conflits(avant, lu), { ajouter: false }) : Promise.resolve('remplacer')).then(function (mode) {
      if (!mode) { return null; }
      Object.keys(vers).forEach(function (k) {
        var v = R ? R.un(k, avant[k], lu[k], mode) : lu[k];
        if (v && v !== avant[k]) { setField(vers[k], v); n++; }
      });
      // la photo suit le CV choisi : sans photo, celle de l'autre CV est retirée ; « garder » ne touche pas à une photo déjà là
      if (p.photo !== undefined && fv('sender.photo') !== (p.photo || '') && (mode === 'remplacer' || fv('sender.photo') === '')) { setField('sender.photo', p.photo || ''); n++; }
      n += fillEmpty('lieu', p.ville) + fillEmpty('ctx.poste', p.poste) + fillEmpty('objet', p.objet) + fillEmpty('pj', p.pj);
      return n;
    });
  }
  function applyCv(id) {
    if (cvErr) { cvErr.hidden = true; }
    var btns = $$('.le-cvc', ovCv); btns.forEach(function (b) { b.disabled = true; });
    api('GET', url(URLS.cv, id) + '?langue=' + encodeURIComponent(S.langue)).then(function (r) {
      if (!r.ok || !r.data || !r.data.success) { throw new Error((r.data && r.data.message) || 'CV introuvable.'); }
      return appliquerProfil(r.data.profil || {}).then(function (n) {
        if (n === null) { return; }
        var textes = (r.data.profil || {}).textes || [];
        if (textes.length && body.value.trim() === '') { body.value = textes[0]; updateCount(); hideUndo(); n++; if (aiBtn && !aiBtn.disabled) { aiCartes(textes.slice(1), true); } }   // lettre déjà écrite, autres textes proposés sous le champ
        S.cvId = id; paintCv(); paintPhoto(); updateSigSamples(); changed();
        closeOv();
        toast(n > 0 ? 'CV sélectionné : votre lettre est remplie. Relisez-la et adaptez-la.' : 'CV sélectionné. La lettre contenait déjà ces informations.', 'success');
      });
    }).catch(function (e) {
      if (cvErr) { cvErr.textContent = e && e.message ? e.message : 'Impossible de lire le CV.'; cvErr.hidden = false; }
    }).then(function () { btns.forEach(function (b) { b.disabled = false; }); });
  }
  if (ovCv) {
    ovCv.addEventListener('click', function (e) {
      var b = closest(e.target, '.le-cvc'); if (!b) { return; }
      var id = parseInt(b.getAttribute('data-cv'), 10) || 0; if (id > 0) { applyCv(id); }
    });
  }
  if (cvNoneBtn) { cvNoneBtn.addEventListener('click', function () { S.cvId = 0; paintCv(); changed(); closeOv(); }); }

  /* ───────────────────────────── choix d'une offre d'emploi ───────────────────────────── */
  var ovOffer = $('#leOvOffer'), offBtn = $('#leOfferBtn'), offBtnT = $('#leOfferBtnT'), offQ = $('#leOfferQ'), offList = $('#leOfferList'), offMsg = $('#leOfferMsg'), offSeq = 0, offTimer = null;
  function offerMsg(t) { if (offMsg) { offMsg.textContent = t || ''; } }
  var offTab = 'enregistrees';
  function loadOffers(q) {
    var seq = ++offSeq;
    offerMsg('Recherche…');
    api('GET', URLS.offerList + '?onglet=' + offTab + '&q=' + encodeURIComponent(q || '')).then(function (r) {
      if (seq !== offSeq) { return; }
      if (!r.ok || !r.data || !r.data.success) { throw new Error('Recherche impossible.'); }
      offList.textContent = '';
      var rows = r.data.offres || [];
      rows.forEach(function (o) {
        var b = el('button', { type: 'button', class: 'le-offer', 'data-id': String(parseInt(o.id, 10) || 0) }, [
          el('b', { text: String(o.titre || 'Offre') }),
          el('span', { text: [o.employeur, o.lieu].filter(Boolean).join(' · ') })
        ]);
        offList.appendChild(el('li', {}, [b]));
      });
      offerMsg(rows.length ? '' : (offTab === 'enregistrees' && !q ? 'Aucune offre enregistrée. Ouvrez « Autres offres » ou importez la vôtre.' : 'Aucune offre ne correspond.'));
    }).catch(function (e) { if (seq === offSeq) { offerMsg(e && e.message ? e.message : 'Recherche impossible.'); } });
  }
  function openOffers() { openOv(ovOffer); if (offQ) { selectOffTab(offTab); } }
  function selectOffTab(k) {
    offTab = k; offSeq++;
    $$('.le-offtab', doc).forEach(function (t) { var on = t.getAttribute('data-offtab') === k; t.classList.toggle('is-on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
    $$('[data-offpane]', doc).forEach(function (p) { p.hidden = (p.getAttribute('data-offpane') === 'import') !== (k === 'import'); });
    $$('[data-offsearch]', doc).forEach(function (s) { s.hidden = k === 'import'; });
    if (k !== 'import') { offList.textContent = ''; loadOffers(offQ.value); }
  }
  $$('.le-offtab', doc).forEach(function (t) { t.addEventListener('click', function () { selectOffTab(t.getAttribute('data-offtab')); }); });
  var offText = $('#leOfferText'), offTitle = $('#leOfferTitle'), offUse = $('#leOfferUse'), offImpMsg = $('#leOfferImpMsg');
  var offLu = null;   // poste, employeur et ville lus dans l'annonce importée
  function offReady() { offUse.disabled = offText.value.trim().length < 60; }
  function readOffer(input) {
    var f = input.files && input.files[0]; input.value = '';
    if (!f) { return; }
    offImpMsg.textContent = 'Lecture de l’offre…';
    alleger([f]).then(function (l) {
      var fd = new FormData(); fd.append('file', l[0], l[0].name);
      return fetch(URLS.offerImport, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: fd });
    })
      .then(function (r) { return r.json(); })
      .then(function (d) { return window.PHPhoto ? window.PHPhoto.secours(d, { url: URLS.offerImport, type: 'offre' }, function (x) { offImpMsg.textContent = 'Lecture de la photo… ' + Math.round(100 * x) + ' %'; }) : d; })
      .then(function (d) {
        if (!d || !d.success) { throw new Error((d && d.message) || ''); }
        offText.value = d.texte; offLu = d; if (d.titre && !offTitle.value.trim()) { offTitle.value = d.titre; } offImpMsg.textContent = 'Texte lu. Vérifiez-le puis continuez.'; offReady();
      })
      .catch(function (e) { offImpMsg.textContent = e.message || 'Lecture impossible. Collez le texte de l’offre.'; });
  }
  if (offUse) {
    ['File', 'Cam'].forEach(function (k) {
      var input = $('#leOffer' + k);
      $('#leOffer' + k + 'Btn').addEventListener('click', function () { input.click(); });
      input.addEventListener('change', function () { readOffer(input); });
    });
    offText.addEventListener('input', offReady);
    offUse.addEventListener('click', function () {
      var texte = offText.value.trim();
      var fini = function (d) {
        d = d && d.success ? d : {};
        applyOffer({ titre: offTitle.value.trim() || d.titre || texte.split('\n')[0].trim().slice(0, 70), employeur: d.employeur || '', lieu: d.lieu || '', annonce: texte }); closeOv();
      };
      if (offLu && offLu.texte === texte) { fini(offLu); return; }
      var fd = new FormData(); fd.append('texte', texte.slice(0, 8000));
      offUse.disabled = true;
      fetch(URLS.offerImport, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: fd })
        .then(function (r) { return r.json(); }).then(fini, function () { fini(null); }).then(function () { offReady(); });
    });
  }
  function applyOffer(o) {
    var T = TEXTS[S.langue] || {}, oldPoste = fv('ctx.poste').trim();
    var R = window.PHRemplir, avant = { entreprise: fv('recipient.entreprise'), ville: fv('recipient.ville'), objet: fv('objet').trim() };
    var lu = { entreprise: o.employeur || '', ville: o.lieu || '', objet: o.titre && T.apply ? T.apply + o.titre : '' };
    // entreprise reprise de l'offre précédente, objet écrit par l'éditeur lui-même : ils suivent la nouvelle offre sans question
    if (avant.entreprise && avant.entreprise === fv('ctx.entreprise')) { avant.entreprise = ''; }
    if (oldPoste && T.apply && avant.objet === T.apply + oldPoste) { avant.objet = ''; }
    (R ? R.choisir(R.conflits(avant, lu), { ajouter: false }) : Promise.resolve('vides')).then(function (mode) {
      if (!mode) { return; }
      var mis = function (k, a) { var v = R ? R.un(k, avant[k], lu[k], mode) : (avant[k] || lu[k]); if (v) { setField(a, v); } };
      mis('entreprise', 'recipient.entreprise'); mis('ville', 'recipient.ville'); mis('objet', 'objet');
      setField('ctx.poste', o.titre || ''); setField('ctx.entreprise', o.employeur || ''); setField('ctx.annonce', o.annonce || '');
      setField('ctx.offre', o.titre || ''); paintOffer();
      changed();
      toast('Offre reprise. Vérifiez le destinataire et l’objet.', 'success');
    });
  }
  if (offBtn) { offBtn.addEventListener('click', openOffers); }
  if (offQ) { offQ.addEventListener('input', function () { clearTimeout(offTimer); offTimer = setTimeout(function () { loadOffers(offQ.value); }, 300); }); }
  if (offList) {
    offList.addEventListener('click', function (e) {
      var b = closest(e.target, '.le-offer'); if (!b) { return; }
      var id = parseInt(b.getAttribute('data-id'), 10) || 0; if (id < 1) { return; }
      b.disabled = true;
      api('GET', url(URLS.offer, id)).then(function (r) {
        if (!r.ok || !r.data || !r.data.success) { throw new Error((r.data && r.data.message) || 'Offre introuvable.'); }
        applyOffer(r.data.offre || {}); closeOv();
      }).catch(function (err) { b.disabled = false; offerMsg(err && err.message ? err.message : 'Offre introuvable.'); });
    });
  }

  /* ───────────────────────────── renommer la lettre ───────────────────────────── */
  var ovName = $('#leOvName'), nameIn = $('#leNameIn'), nameErr = $('#leNameErr'), nameOk = $('#leNameOk'), nameEl = $('#leName');
  function openRename() {
    if (nameErr) { nameErr.hidden = true; }
    if (nameIn) { nameIn.value = CFG.docName || (nameEl ? nameEl.textContent : ''); }
    openOv(ovName); if (nameIn) { setTimeout(function () { try { nameIn.select(); } catch (e) { /* ignoré */ } }, 60); }
  }
  if (ovName) {
    ovName.addEventListener('submit', function (e) {
      e.preventDefault();
      nameOk.disabled = true; if (nameErr) { nameErr.hidden = true; }
      api('POST', URLS.rename, { name: nameIn.value }).then(function (r) {
        if (!r.ok || !r.data || !r.data.success) { throw new Error((r.data && r.data.message) || 'Impossible de renommer la lettre.'); }
        CFG.docName = String(r.data.doc_name || '');
        if (nameEl) { nameEl.textContent = CFG.docName; nameEl.title = CFG.docName; }
        try { doc.title = CFG.docName + ' – Lettre de motivation'; } catch (x) { /* ignoré */ }
        closeOv(); toast('Lettre renommée.', 'success'); broadcast();
      }).catch(function (err) { if (nameErr) { nameErr.textContent = err && err.message ? err.message : 'Impossible de renommer la lettre.'; nameErr.hidden = false; } }).then(function () { nameOk.disabled = false; });
    });
  }

  /* ───────────────────────────── « Suggestions de l'IA » : même fonctionnement que le champ de texte du CV (studio.ai.js) ─────────────────────────────
     Bouton à droite de la barre d'outils du champ ; panneau collé au champ (entre le texte et la barre), pointe vers le bouton ;
     une carte par proposition (clic = insérer ; champ déjà rempli → « Ajouter à la suite » ou « Remplacer ») ; ⟳ « Nouvelles suggestions »
     apparaît après la première demande. Utilise l'offre (poste, entreprise, annonce) et / ou le CV choisis en haut du formulaire. */
  var aiBtn = $('#leAiBtn'), aiAgain = $('#leAiAgain'), aiGroup = $('#leAiGroup'), rte = $('#leRte'), aiPanel = null;
  if (aiGroup && window.PHEditeurs) { window.PHEditeurs.passage(aiGroup.parentNode, aiGroup.parentNode.parentNode); }   // passé à la ligne : toute la largeur, comme le CV
  var IC_PLUS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>';
  var IC_WARN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16.5v.01"/></svg>';
  function aiClose() { if (aiPanel && aiPanel.parentNode) { aiPanel.parentNode.removeChild(aiPanel); } aiPanel = null; }
  function aiCaret() {
    if (!aiPanel || !aiBtn) { return; }
    var pr = aiPanel.getBoundingClientRect(), tr = aiBtn.getBoundingClientRect();
    aiPanel.style.setProperty('--caret-x', Math.max(18, Math.min(pr.width - 18, tr.left + tr.width / 2 - pr.left)) + 'px');
  }
  function aiList() {
    if (!aiPanel) {
      aiPanel = el('div', { class: 'le-aipanel' }, [el('div', { class: 'le-aisugs', 'aria-live': 'polite' })]);
      rte.insertBefore(aiPanel, $('.le-fmt', rte));
    }
    var l = aiPanel.firstChild; l.textContent = ''; return l;
  }
  function aiNote(msg, kind) {
    var l = aiList();
    l.appendChild(el('div', { class: 'le-ainote is-' + (kind || 'warn'), role: 'alert' }, [el('span', { class: 'le-ainote-ico', html: IC_WARN }), el('span', { text: msg })]));
    aiCaret();
  }
  function applyBody(text, mode) {
    var cur = body.value, next = (mode === 'append' && cur.trim() !== '') ? cur.replace(/\s+$/, '') + '\n\n' + text : text;
    if (next.length > MAXB) { toast(tr('Limite de caractères atteinte.') + ' (' + MAXB + ')', 'error'); return; }
    undoBody = cur; body.value = next; updateCount();
    if (undoBtn) { undoBtn.hidden = false; }
    changed(); aiClose();
    try { body.focus(); } catch (e) { /* ignoré */ }
    toast(mode === 'append' ? 'Suggestion ajoutée à la suite. Vous pouvez la modifier ou revenir en arrière.' : (cur.trim() ? 'Texte remplacé par la suggestion. Vous pouvez revenir en arrière.' : 'Suggestion insérée. Vous pouvez la modifier.'), 'success');
  }
  function askHow(text) {
    var l = aiList();
    var ap = el('button', { type: 'button', class: 'le-aichoice is-primary' }, [el('b', { text: 'Ajouter à la suite' }), el('small', { text: 'Votre texte reste en place, la suggestion vient après.' })]);
    var rp = el('button', { type: 'button', class: 'le-aichoice' }, [el('b', { text: 'Remplacer le texte' }), el('small', { text: 'Votre texte actuel est remplacé (retour arrière possible).' })]);
    ap.addEventListener('click', function () { applyBody(text, 'append'); });
    rp.addEventListener('click', function () { applyBody(text, 'replace'); });
    l.appendChild(ap); l.appendChild(rp); aiCaret();
  }
  /** Une carte par texte proposé ; `suite` : le bouton « Nouvelles suggestions » apparaît aussi (texte déjà mis depuis le CV). */
  function aiCartes(textes, suite) {
    if (!textes.length || !rte) { return; }
    var list = aiList();
    textes.forEach(function (text) {
      var card = el('button', { type: 'button', class: 'le-aicard', title: 'Ajouter cette suggestion' }, [el('span', { class: 'le-aiplus', html: IC_PLUS }), el('span', { class: 'le-aitext', text: text })]);
      card.addEventListener('mousedown', function (e) { e.preventDefault(); });
      card.addEventListener('click', function () { if (body.value.trim() === '') { applyBody(text, 'replace'); } else { askHow(text); } });
      list.appendChild(card);
    });
    if (suite && aiGroup) { aiGroup.classList.add('is-used'); }
    aiCaret();
  }

  /* ─────────────── propositions sous les champs courts (D-133) : un appui remplit le champ ; rien n'est envoyé à l'IA ─────────────── */
  function propositions(path) {
    var fr = S.langue === 'fr', p = (fv('ctx.poste') || fv('sender.poste')).trim(), nom = fv('recipient.nom').trim(), T = TEXTS[S.langue] || {};
    if (path === 'objet') { return !p ? [] : [(T.apply || '') + p].concat(fr ? ['Candidature spontanée : ' + p, 'Demande de stage : ' + p] : []); }
    if (path === 'salutation') { return fr ? (/^(mme|madame|m\.|monsieur)\b/i.test(nom) ? [(/^(mme|madame)/i.test(nom) ? 'Madame ' : 'Monsieur ') + nom.replace(/^\S+\s*/, '').split(' ').pop() + ','] : []).concat(['Madame, Monsieur,', 'Madame,', 'Monsieur,']) : [T.salutation].filter(Boolean); }
    if (path === 'recipient.fonction') { return fr ? ['Responsable des ressources humaines', 'Direction générale', 'Chef du service recrutement'] : []; }
    return [];
  }
  function peindrePropositions() {
    ['objet', 'salutation', 'recipient.fonction'].forEach(function (path) {
      var f = fields[path]; if (!f) { return; }
      var z = f.parentNode.querySelector('.le-puces');
      if (!z) { z = el('div', { class: 'le-puces', 'aria-label': 'Propositions' }); f.parentNode.appendChild(z); }
      var l = propositions(path).filter(function (v) { return v !== f.value.trim(); }), cle = l.join('|');
      if (z.getAttribute('data-l') === cle) { return; }
      z.setAttribute('data-l', cle); z.textContent = ''; z.hidden = !l.length;
      l.forEach(function (v) {
        var b = el('button', { type: 'button', class: 'le-puce', text: v });
        b.addEventListener('click', function () { setField(path, v); changed(); });
        z.appendChild(b);
      });
    });
  }
  function aiLoad() {
    var c = collect();
    if (!c.content.ctx.poste.trim() && !c.cv_id && !String(c.content.ctx.cv_text || '').trim() && !c.content.objet.trim()) {
      aiNote('Choisissez une offre ou un CV en haut du formulaire (ou remplissez l’objet) : l’IA s’en sert pour proposer le texte.', 'warn');
      return;
    }
    if (!c.content.ctx.poste.trim()) { c.content.ctx.poste = c.content.sender.poste || c.content.objet.trim() || ''; }
    var l = aiList(); l.appendChild(el('div', { class: 'le-ailoading' }, [el('span'), el('span'), el('span')])); aiCaret();
    if (aiGroup) { aiGroup.classList.add('is-used'); }
    aiBtn.disabled = true;
    api('POST', URLS.generate, { content: c.content, langue: c.langue, tone: 'professionnel', cv_id: c.cv_id, lettre_id: LETTRE_ID }).then(function (r) {
      if (!aiPanel) { return; }
      if (r.ok && r.data && r.data.success && r.data.options && r.data.options.length) {
        aiCartes(r.data.options);
        var list = aiPanel.firstChild;
        if (r.data.sans_ia) { list.appendChild(el('p', { class: 'le-ainote', text: 'L’IA est très demandée : ces textes sont composés avec votre CV et l’offre. Relisez-les.' })); }
        aiCaret(); return;
      }
      aiNote(r.status === 429 ? 'Trop de demandes en peu de temps. Réessayez dans quelques minutes.'
        : r.status === 419 ? 'Votre session a expiré. Rechargez la page puis réessayez.'
        : ((r.data && (r.data.error || r.data.message)) || 'L’IA n’a pas pu répondre. Réessayez dans un instant.'), 'error');
    }).catch(function () { if (aiPanel) { aiNote('Connexion impossible. Vérifiez votre réseau puis réessayez.', 'error'); } }).then(function () { aiBtn.disabled = false; });
  }
  peindrePropositions();
  if (aiBtn && rte) {
    aiBtn.addEventListener('click', function () { if (aiPanel) { aiClose(); return; } aiLoad(); });     // second clic : referme
    if (aiAgain) { aiAgain.addEventListener('click', aiLoad); }
    window.addEventListener('resize', aiCaret);
  }

  /* ───────────────────────────── signature (fenêtre Dessiner / Taper / Importer, identique au CV) ───────────────────────────── */
  var sigBox = $('#leSigBox'), sigMore = $('#leSigMore');
  function paintSig() {
    if (!sigBox) { return; }
    var v = fv('signature.image'), ok = /^data:image\/png;base64,[A-Za-z0-9+\/=]+$/.test(v) && sigMode() === 'image';
    sigBox.textContent = '';
    if (ok) { sigBox.appendChild(el('img', { alt: 'Signature', src: v })); }
    else { sigBox.appendChild(el('span', { class: 'le-sigpen', 'aria-hidden': 'true', html: '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>' })); }
    sigBox.setAttribute('aria-label', ok ? 'Modifier la signature' : 'Ajouter une signature');
    if (sigMore) { sigMore.hidden = sigMode() === 'aucune'; }
  }
  function editSig() {
    if (!window.PHSignaturePad) { toast('La fenêtre de signature n’a pas pu se charger. Rechargez la page.', 'error'); return; }
    window.PHSignaturePad.open({ onDone: function (url) { setField('signature.image', url); setSigMode('image'); paintSig(); changed(); } });
  }
  if (sigBox) { sigBox.addEventListener('click', editSig); }
  if (undoBtn) {
    undoBtn.addEventListener('click', function () {
      if (undoBody === null) { return; }
      body.value = undoBody; updateCount(); hideUndo(); changed();
      try { body.focus(); } catch (e) { /* ignoré */ }
    });
  }
  // Un champ qui reçoit le focus dans une rubrique repliée (ex. l'assistant) la déplie
  root.addEventListener('focusin', function (e) { if (e.target && e.target.getAttribute && e.target.getAttribute('data-f')) { openSecOf(e.target); } });

  /* ───────────── liaison formulaire ⇄ aperçu (comme cv.fr) ─────────────
     Champ qui a le curseur → le morceau de lettre correspondant est encadré dans l'aperçu (paragraphe exact pour le texte).
     Survol d'un morceau de l'aperçu → cadre léger ; clic → le champ correspondant reçoit le curseur (rubrique dépliée). */
  var PV_MAP = [
    ['.lt-name', ['sender.prenom', 'sender.nom']], ['.lt-jobtitle', ['sender.poste']], ['.lt-photo', ['sender.photo']],
    ['.lt-contact,.lt-info', ['sender.email', 'sender.telephone', 'sender.adresse', 'sender.cp', 'sender.ville', 'sender.prenom', 'sender.nom']],   // .lt-info : colonne « Informations » (Informel, Horizontal)
    ['.lt-recipient', ['recipient.entreprise', 'recipient.nom', 'recipient.fonction', 'recipient.adresse', 'recipient.cp', 'recipient.ville']],
    ['.lt-sidetitle', ['sender.prenom']], ['.lt-place', ['lieu', 'date']], ['.lt-subject', ['objet']], ['.lt-salut', ['salutation']], ['.lt-body', ['body']], ['.lt-sign', ['signature.image']]
  ];
  var pvFocus = '';
  function pvDoc() { try { return front.contentDocument; } catch (e) { return null; } }
  function pvSelFor(path) { for (var i = 0; i < PV_MAP.length; i++) { if (PV_MAP[i][1].indexOf(path) >= 0) { return PV_MAP[i][0]; } } return ''; }
  /** Index du paragraphe (séparés par une ligne vide) où se trouve le curseur du texte. */
  function bodyParaAt(pos) { var before = (fields.body ? fields.body.value : '').slice(0, pos); return (before.match(/\n{2,}/g) || []).length; }
  function pvHighlight() {
    var d = pvDoc(); if (!d) { return; }
    Array.prototype.forEach.call(d.querySelectorAll('.ph-hl'), function (n) { n.classList.remove('ph-hl'); });
    var sel = pvFocus ? pvSelFor(pvFocus) : ''; if (!sel) { return; }
    var t = d.querySelector(sel); if (!t) { return; }
    if (pvFocus === 'body' && fields.body) { var kids = t.children, k = kids[Math.min(bodyParaAt(fields.body.selectionStart || 0), kids.length - 1)]; if (k) { t = k; } }
    t.classList.add('ph-hl');
    try { var r = t.getBoundingClientRect(), wh = d.defaultView.innerHeight; if (r.top < 0 || r.bottom > wh) { t.scrollIntoView({ block: 'center', behavior: 'smooth' }); } } catch (e) { /* ignoré */ }
  }
  /**
   * Champ exact sous le curseur : le bloc des coordonnées réunit l'e-mail, le téléphone et l'adresse ; un appui sur le téléphone doit mener au téléphone.
   * On compare la position du clic dans la ligne aux valeurs saisies ; sans correspondance, le premier champ rempli du bloc.
   */
  function pvChamp(d, e, bloc) {
    var m = PV_MAP.filter(function (x) { return x[1][0] === bloc; })[0], cles = m ? m[1] : [bloc];
    if (cles.length < 2) { return bloc; }
    var plat = function (s) { return String(s || '').toLowerCase().replace(/\s+/g, ' ').trim(); }, r = null, texte = '', pos = 0;
    try {
      if (d.caretRangeFromPoint) { r = d.caretRangeFromPoint(e.clientX, e.clientY); if (r) { r = { n: r.startContainer, o: r.startOffset }; } }
      else if (d.caretPositionFromPoint) { r = d.caretPositionFromPoint(e.clientX, e.clientY); if (r) { r = { n: r.offsetNode, o: r.offset }; } }
    } catch (x) { r = null; }
    if (r && r.n && r.n.nodeType === 3) { texte = r.n.data.toLowerCase().replace(/\s/g, ' '); pos = r.o; } else { texte = plat(e.target.textContent); pos = -1; }
    var li = e.target.closest && e.target.closest('.lt-info'), lv = li && li.querySelector('.lt-info-v');
    if (lv && (!texte.trim() || !lv.contains(r && r.n))) { texte = plat(lv.textContent); pos = -1; }      // appui sur l'intitulé « Téléphone » : la valeur est à côté
    var mieux = '', long = 0;
    cles.forEach(function (k) {
      var v = plat(fv(k)); if (v.length < 2) { return; }
      var i = texte.indexOf(v);
      while (i >= 0) { if ((pos < 0 || (pos >= i && pos <= i + v.length)) && v.length > long) { mieux = k; long = v.length; } i = texte.indexOf(v, i + 1); }
    });
    if (mieux) { return mieux; }
    if (bloc === 'lieu' && fields.date && /\d{4}/.test(texte) && fv('lieu') && pos > plat(fv('lieu')).length) { return 'date'; }   // « Bamako, le 26 décembre 2026 »
    return cles.filter(function (k) { return fields[k] && plat(fv(k)); })[0] || bloc;
  }
  function pvDecorate(d) {
    if (!d || !d.body || d.getElementById('phPvLink')) { pvHighlight(); return; }
    var st = d.createElement('style'); st.id = 'phPvLink';
    st.textContent = '[data-ph-pick]{cursor:pointer;border-radius:3px;transition:box-shadow .12s,background-color .12s}'
      + '[data-ph-pick]:hover{box-shadow:0 0 0 1.5px rgba(23,61,255,.45);background-color:rgba(23,61,255,.04)}'
      + '.ph-hl{box-shadow:0 0 0 1.5px #173dff!important;background-color:rgba(23,61,255,.06)!important;border-radius:3px}'
      + '@media print{[data-ph-pick]{box-shadow:none!important;background:none!important}}';
    d.head.appendChild(st);
    PV_MAP.forEach(function (m) { Array.prototype.forEach.call(d.querySelectorAll(m[0]), function (n) { n.setAttribute('data-ph-pick', m[1][0]); }); });
    d.addEventListener('click', function (e) {
      var n = e.target, pick = null, para = -1;
      while (n && n.nodeType === 1) {
        if (n.parentNode && n.parentNode.classList && n.parentNode.classList.contains('lt-body')) { para = Array.prototype.indexOf.call(n.parentNode.children, n); }
        if (n.getAttribute('data-ph-pick')) { pick = n.getAttribute('data-ph-pick'); break; }
        n = n.parentNode;
      }
      if (e.target.closest && e.target.closest('a')) { e.preventDefault(); }   // un lien de la lettre ne doit pas remplacer l'aperçu
      if (!pick) { return; }
      e.preventDefault();
      if (full) { toggleFull(false); }
      if (MOBILE.matches) { closePops(); setPane('form'); }   // téléphone : le formulaire est derrière l'aperçu
      pick = pvChamp(d, e, pick);
      if (pick === 'sender.photo') { var pa = $('#lePhotoAdd'); if (pa) { openSecOf(pa); pa.focus(); } return; }
      if (pick === 'signature.image') { var sb = $('#leSigBox'); if (sb) { openSecOf(sb); sb.scrollIntoView({ block: 'center' }); sb.focus(); } return; }
      var f = fields[pick]; if (!f) { return; }
      openSecOf(f);
      try { f.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (x) { f.scrollIntoView(); }
      f.focus();
      if (pick === 'body' && para >= 0) {   // curseur au début du paragraphe cliqué
        var parts = f.value.split(/(\n{2,})/), pos = 0, i;
        for (i = 0; i < parts.length && i < para * 2; i++) { pos += parts[i].length; }
        try { f.setSelectionRange(pos, pos); } catch (x) { /* ignoré */ }
      }
      pvFocus = pick; pvHighlight();
    });
    pvHighlight();
  }
  // Premier aperçu chargé par la page elle-même (avant tout échange d'iframes)
  [frameA, frameB].forEach(function (fr) {
    if (!fr) { return; }
    fr.addEventListener('load', function () { try { pvDecorate(fr.contentDocument); } catch (e) { /* ignoré */ } });
    try { if (fr.contentDocument && fr.contentDocument.readyState === 'complete') { pvDecorate(fr.contentDocument); } } catch (e) { /* ignoré */ }
  });
  /** Nom du champ actif. Un champ court est remplacé à l'écran par une zone qui grandit (« data-ph-auto-de » = identifiant du vrai champ) : on remonte au vrai champ. */
  function cheminDe(n) {
    if (!n || !n.getAttribute) { return ''; }
    var de = n.getAttribute('data-ph-auto-de'), v = de ? doc.getElementById(de) : n;
    return (v && v.getAttribute('data-f')) || '';
  }
  root.addEventListener('focusin', function (e) { var p = cheminDe(e.target); if (p && pvSelFor(p)) { pvFocus = p; pvHighlight(); } });
  root.addEventListener('focusout', function () { setTimeout(function () { var p = cheminDe(doc.activeElement); if (!p || !pvSelFor(p)) { pvFocus = ''; pvHighlight(); } }, 0); });
  if (fields.body) { ['keyup', 'click', 'select'].forEach(function (ev) { fields.body.addEventListener(ev, function () { if (pvFocus === 'body') { pvHighlight(); } }); }); }

  /* ───────────── « Personnaliser avec l'IA » sur une phrase sélectionnée (comme cv.fr) ───────────── */
  var AIM = [
    ['Définir le ton', 'tone', [['formel', 'Plus formel'], ['amical', 'Plus amical'], ['enthousiasme', 'Ajouter de l’enthousiasme'], ['confiant', 'Paraître plus confiant(e)'], ['simple', 'Utiliser un langage plus simple']]],
    ['Améliorer le contenu', 'spark', [['etudes', 'Mettre l’accent sur le parcours éducatif'], ['experience', 'Mettre l’accent sur l’expérience professionnelle'], ['competences', 'Mettre l’accent sur les compétences et les réalisations'], ['valeurs', 'Mettre l’accent sur les valeurs personnelles']]],
    ['Ajuster la longueur', 'ruler', [['court', 'Raccourcir'], ['long', 'Ajouter plus de détails']]]
  ];
  var AIM_IC = {
    tone: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="M4 5h16v11H9l-5 4z"/></svg>',
    spark: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/></svg>',
    ruler: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="2.5" y="8" width="19" height="8" rx="1"/><path d="M6.5 8v3M10.5 8v4M14.5 8v3M18.5 8v4"/></svg>',
    chev: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>'
  };
  var aim = null, aimSel = null, aimBusy = false;
  function aimClose() { if (aim) { aim.parentNode.removeChild(aim); aim = null; } }
  function aimOpen(x, y) {
    aimClose();
    aim = el('div', { class: 'le-aim', role: 'menu', 'aria-label': 'Personnaliser avec l’IA' }, [el('div', { class: 'le-aim-h', text: 'Personnaliser avec l’IA' })]);
    AIM.forEach(function (g) {
      var sub = el('div', { class: 'le-aim-sub', hidden: 'hidden' });
      var head = el('button', { type: 'button', class: 'le-aim-g', 'aria-expanded': 'false' }, [el('span', { class: 'le-aim-ic', html: AIM_IC[g[1]] }), el('span', { text: g[0] }), el('span', { class: 'le-aim-chev', html: AIM_IC.chev })]);
      head.addEventListener('mousedown', function (e) { e.preventDefault(); });
      head.addEventListener('click', function () {
        var open = sub.hidden;
        Array.prototype.forEach.call(aim.querySelectorAll('.le-aim-sub'), function (s) { s.hidden = true; });
        Array.prototype.forEach.call(aim.querySelectorAll('.le-aim-g'), function (b) { b.setAttribute('aria-expanded', 'false'); });
        sub.hidden = !open; head.setAttribute('aria-expanded', open ? 'true' : 'false');
        aimPlace(x, y);
      });
      g[2].forEach(function (o) {
        var b = el('button', { type: 'button', class: 'le-aim-o', role: 'menuitem', 'data-aim': o[0], text: o[1] });
        b.addEventListener('mousedown', function (e) { e.preventDefault(); });
        b.addEventListener('click', function () { aimRun(o[0]); });
        sub.appendChild(b);
      });
      aim.appendChild(head); aim.appendChild(sub);
    });
    doc.body.appendChild(aim); aimPlace(x, y);
  }
  function aimPlace(x, y) {
    if (!aim) { return; }
    var w = aim.offsetWidth, h = aim.offsetHeight, vw = window.innerWidth, vh = window.innerHeight;
    aim.style.left = clamp(x, 8, vw - w - 8) + 'px';
    aim.style.top = (y + h + 12 > vh ? Math.max(8, y - h - 12) : y + 12) + 'px';
  }
  function aimRun(action) {
    var f = fields.body; if (!f || !aimSel || aimBusy || !URLS.rewrite) { return; }
    var s = aimSel, text = f.value.slice(s[0], s[1]);
    aimBusy = true; if (aim) { aim.classList.add('is-busy'); }
    api('POST', URLS.rewrite, { text: text, action: action, langue: S.langue, poste: fv('sender.poste') || fv('ctx.poste'), lettre_id: LETTRE_ID }).then(function (r) {
      aimBusy = false; aimClose();
      if (!(r.ok && r.data && r.data.success && r.data.text)) {
        toast(r.status === 429 ? 'Trop de demandes en peu de temps. Réessayez dans quelques minutes.' : ((r.data && (r.data.error || r.data.message)) || 'L’IA n’a pas pu répondre. Réessayez.'), 'error'); return;
      }
      if (f.value.slice(s[0], s[1]) !== text) { toast('Le texte a changé entre-temps : sélectionnez de nouveau la phrase.', 'error'); return; }
      var next = f.value.slice(0, s[0]) + r.data.text + f.value.slice(s[1]);
      if (next.length > MAXB) { toast(tr('Limite de caractères atteinte.') + ' (' + MAXB + ')', 'error'); return; }
      undoBody = f.value; f.value = next; updateCount(); if (undoBtn) { undoBtn.hidden = false; }
      changed();
      try { f.focus(); f.setSelectionRange(s[0], s[0] + r.data.text.length); } catch (x) { /* ignoré */ }
      toast('Passage réécrit. « Revenir au texte précédent » pour annuler.', 'success');
    }, function () { aimBusy = false; aimClose(); toast('Connexion perdue. Réessayez.', 'error'); });
  }
  if (fields.body) {
    var aimCheck = function (e) {
      var f = fields.body, a = f.selectionStart, b = f.selectionEnd;
      if (b - a < 8 || !f.value.slice(a, b).trim()) { aimSel = null; if (!aimBusy) { aimClose(); } return; }
      if (aimSel && aimSel[0] === a && aimSel[1] === b && aim) { return; }
      aimSel = [a, b];
      var r = f.getBoundingClientRect(), x = e && e.clientX ? e.clientX : r.left + 24, y = e && e.clientY ? e.clientY : r.top + 40;
      aimOpen(x, y);
    };
    fields.body.addEventListener('mouseup', function (e) { setTimeout(function () { aimCheck(e); }, 0); });
    fields.body.addEventListener('keyup', function (e) { if (e.shiftKey || e.key === 'Shift') { aimCheck(null); } });
    doc.addEventListener('mousedown', function (e) { if (aim && !aim.contains(e.target) && e.target !== fields.body) { aimClose(); } });
    doc.addEventListener('keydown', function (e) { if (e.key === 'Escape' && aim) { aimClose(); } });
    window.addEventListener('scroll', function () { if (aim && !aimBusy) { aimClose(); } }, true);
    var hint = $('#leAimHint'), hintX = $('#leAimHintX');
    try { if (hint && window.localStorage.getItem('ph_le_aimhint') === '0') { hint.hidden = true; } } catch (e) { /* ignoré */ }
    if (hintX) { hintX.addEventListener('click', function () { hint.hidden = true; try { window.localStorage.setItem('ph_le_aimhint', '0'); } catch (e) { /* ignoré */ } }); }
  }

  // Pont pour la barre d'outils copiée du CV (letter-toolbar.js)
  window.PHLetter = {
    d: function () { return S.design; },
    set: function (k, v) { S.design[k] = v; paintDesign(); changed(); },
    tpl: function () { return TPL[S.tpl] || {}; },
    on: function (fn) { designListeners.push(fn); },
    closePops: function () { if (openPop) { closePops(); } }
  };

  /* ───────────────────────────── démarrage ───────────────────────────── */
  paintAll(); updateCount(); updateSigSamples(); paintSig();
  hist = [snap()]; hi = 0; histButtons();
  window.PHLetterEditor = { collect: collect, save: save, renderPreview: renderPreview, state: S };
  window.__leReady = true;   // démarrage complet : le filet de sécurité de la page ne montre rien
})();
