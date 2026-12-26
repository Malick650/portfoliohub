/**
 * CV STUDIO — module « dialog » : fenêtre modale et petit menu contextuel partagés
 * ─────────────────────────────────────────────────────────────────────────────
 * Utilisé par la fenêtre Photo (studio.photo.js) et par les imports (studio.import.js). La fenêtre Signature
 * (studio.extras.js) a son propre code et n'est pas modifiée.
 *
 *   Studio.dialog.open({ title, label, cls, onClose })  → { dlg, body, actions, close, setBusy }
 *       Fenêtre centrée sur fond assombri : ✕ en haut à droite, Échap, clic sur le fond, piège du focus,
 *       défilement de la page bloqué, focus rendu au bouton d'origine. Aucun HTML n'est interprété ici :
 *       l'appelant ajoute des NŒUDS (textContent / value), jamais de chaînes HTML venant de l'utilisateur.
 *   Studio.dialog.menu(items, anchorRect, btn, onClose) → ouvre le menu ; onClose est rappelé à sa fermeture (items : [{icon,label,run,danger}])
 *   Studio.dialog.closeMenu()                           → ferme le menu ouvert, s'il y en a un
 *       Même habillage que le menu ⋮ des rubriques (classes .cvm*).
 *   Studio.dialog.confirm({ title, text, ok })          → Promise<boolean> : confirmation d'une suppression. « Annuler » a le focus au départ
 *       (Entrée ne supprime jamais par accident) ; Échap, ✕ et clic sur le fond = annuler. Textes passés tels quels (déjà traduits par l'appelant).
 *   Studio.dialog.icon.<nom>                            → icônes SVG statiques (close, camera, cameraPlus, upload, rotate, pencil, trash, linkedin…)
 */
PHCvStudio.define('dialog', function (Studio) {
  'use strict';
  var U = Studio.util;

  var ICON = {
    close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    camera: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 4h-5L8 6H5a2 2 0 00-2 2v10a2 2 0 002 2h14a2 2 0 002-2v-4"/><circle cx="12" cy="13" r="3.5"/><path d="M18 3v4M16 5h4"/></svg>',
    cameraPlus: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h2l1.5-2H13"/><circle cx="12" cy="13" r="3.5"/><path d="M18 2.5v6M15 5.5h6"/></svg>',
    upload: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><polyline points="14 3 14 8 19 8"/><line x1="12" y1="17" x2="12" y2="11"/><polyline points="9.5 13 12 10.5 14.5 13"/></svg>',
    rotate: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 11-3-6.7"/><polyline points="21 3 21 8 16 8"/></svg>',
    pencil: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>',
    trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>',
    linkedin: '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M4.98 3.5a2.5 2.5 0 11-.02 5 2.5 2.5 0 01.02-5zM3 9.75h4V21H3zM9.75 9.75h3.8v1.54h.06c.53-1 1.82-2.06 3.75-2.06 4 0 4.74 2.63 4.74 6.05V21h-4v-4.9c0-1.17-.02-2.67-1.63-2.67-1.63 0-1.88 1.27-1.88 2.58V21h-4z"/></svg>',
    dots: '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.7"/><circle cx="12" cy="12" r="1.7"/><circle cx="12" cy="19" r="1.7"/></svg>',
    check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    user: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>',
  };

  var FOCUSABLE = 'button:not(:disabled):not([hidden]),input:not([hidden]):not(:disabled),select:not(:disabled),[tabindex="0"]';

  function open(opts) {
    opts = opts || {};
    var prevFocus = document.activeElement, closed = false;

    var closeBtn = U.el('button', { type: 'button', class: 'cvai-close', 'aria-label': 'Fermer', title: 'Fermer', html: ICON.close });
    var body = U.el('div', { class: 'cvd-body' });
    var actions = U.el('div', { class: 'cvai-actions cvd-actions' });
    var dlg = U.el('div', { class: 'cvai-dialog cvd-dialog ' + (opts.cls || ''), role: 'dialog', 'aria-modal': 'true', 'aria-label': opts.label || opts.title || 'Fenêtre' }, [
      U.el('div', { class: 'cvai-head' }, [U.el('h2', { text: opts.title || '' }), closeBtn]), body, actions,
    ]);
    var overlay = U.el('div', { class: 'cvai-overlay cvd-overlay', role: 'presentation' }, [dlg]);

    function close() {
      if (closed) { return; }
      closed = true;
      document.removeEventListener('keydown', onKey, true);
      if (overlay.parentNode) { overlay.parentNode.removeChild(overlay); }
      if (!document.querySelector('.cvai-overlay')) { document.body.classList.remove('cvai-open'); }
      if (typeof opts.onClose === 'function') { try { opts.onClose(); } catch (e) { /* un rappel défaillant ne doit pas bloquer la fermeture */ } }
      if (prevFocus && prevFocus.focus) { try { prevFocus.focus(); } catch (e2) { /* élément disparu */ } }
    }
    function onKey(e) {
      if (!overlay.parentNode) { return; }
      var top = document.querySelectorAll('.cvai-overlay'); if (top[top.length - 1] !== overlay) { return; }   // seule la fenêtre du dessus réagit
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(); return; }
      if (e.key !== 'Tab') { return; }
      var f = U.$$(FOCUSABLE, dlg).filter(function (n) { return n.offsetParent !== null; });
      if (!f.length) { return; }
      var i = f.indexOf(document.activeElement);
      if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && (i === f.length - 1 || i < 0)) { e.preventDefault(); f[0].focus(); }
    }
    closeBtn.addEventListener('click', close);
    /* Onglets (.cvd-seg) : placés dans un bloc opaque qui reste fixé sous le titre, dans toutes les fenêtres. */
    var fixer = new MutationObserver(function () {
      U.$$('.cvd-seg', body).forEach(function (seg) {
        if (seg.closest('.ph-fix')) { return; }
        var top = seg; while (top.parentNode !== body) { top = top.parentNode; }
        if (top !== seg) { if (top.children.length === 1) { top.classList.add('ph-fix'); } return; }
        var box = U.el('div', { class: 'ph-fix' });
        body.insertBefore(box, seg); box.appendChild(seg);
      });
    });
    fixer.observe(body, { childList: true, subtree: true });
    overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) { close(); } });
    document.addEventListener('keydown', onKey, true);
    document.body.classList.add('cvai-open');
    document.body.appendChild(overlay);
    closeBtn.focus();

    return {
      dlg: dlg, body: body, actions: actions, close: close, root: overlay,
      /** Désactive les boutons pendant un traitement. */
      setBusy: function (on) { U.$$('button', actions).forEach(function (b) { b.disabled = !!on; }); dlg.setAttribute('aria-busy', on ? 'true' : 'false'); },
    };
  }

  /* ───────────────────────────── petit menu contextuel (Modifier / Supprimer…) ───────────────────────────── */
  var menu = null, menuBtn = null, menuOnClose = null;
  function closeMenu() {
    if (menu && menu.parentNode) { menu.parentNode.removeChild(menu); }
    if (menuBtn) { menuBtn.classList.remove('is-open'); menuBtn.setAttribute('aria-expanded', 'false'); }
    var cb = menuOnClose; menu = null; menuBtn = null; menuOnClose = null;
    document.removeEventListener('mousedown', onOutside, true);
    document.removeEventListener('keydown', onMenuKey, true);
    window.removeEventListener('resize', closeMenu);
    if (typeof cb === 'function') { try { cb(); } catch (e) { /* rappel défaillant : sans effet sur la fermeture */ } }
  }
  function onOutside(e) { if (menu && !menu.contains(e.target) && !(menuBtn && menuBtn.contains(e.target))) { closeMenu(); } }
  function onMenuKey(e) {
    if (!menu) { return; }
    if (e.key === 'Escape') { e.preventDefault(); var b = menuBtn; closeMenu(); if (b && b.focus) { b.focus(); } return; }
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      var it = U.$$('.cvm-item:not(:disabled)', menu), i = it.indexOf(document.activeElement);
      e.preventDefault();
      if (it.length) { it[(i + (e.key === 'ArrowDown' ? 1 : -1) + it.length) % it.length].focus(); }
    }
  }
  /**
   * @param {Array<{icon:string,label:string,run:Function,danger?:boolean}>} items
   * @param {{left:number,top:number,right:number,bottom:number}} anchor  rectangle du bouton (px de la fenêtre)
   * @param {Element=} btn  bouton ⋮ (reçoit « is-open »)
   * @param {Function=} onClose  appelé à la fermeture du menu (quelle qu'en soit la cause) : sert au ⋮ de l'aperçu, hors de cette page
   */
  function openMenu(items, anchor, btn, onClose) {
    var same = btn && menuBtn === btn;
    closeMenu();
    if (same) { if (typeof onClose === 'function') { onClose(); } return; }                // second clic sur le même ⋮ : referme
    menuOnClose = typeof onClose === 'function' ? onClose : null;
    menu = U.el('div', { class: 'cvm cvm-preview cvm-small', role: 'menu', 'aria-label': 'Options' });
    items.forEach(function (a) {
      var b = U.el('button', { type: 'button', class: 'cvm-item cvm-action' + (a.danger ? ' is-danger' : ''), role: 'menuitem' }, [
        U.el('span', { class: 'cvm-ico', html: a.icon || '' }), U.el('span', { class: 'cvm-lbl', text: a.label }),
      ]);
      b.addEventListener('click', function () { closeMenu(); a.run(); });
      menu.appendChild(b);
    });
    document.body.appendChild(menu);
    if (btn) { menuBtn = btn; btn.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true'); }
    var vw = window.innerWidth, vh = window.innerHeight, w = menu.offsetWidth, h = menu.offsetHeight;
    var left = Math.max(8, Math.min(anchor.right - w, vw - w - 8));
    var top = anchor.bottom + 6;
    if (top + h > vh - 8) { top = Math.max(8, anchor.top - 6 - h); }
    menu.style.left = left + 'px'; menu.style.top = top + 'px';
    document.addEventListener('mousedown', onOutside, true);
    document.addEventListener('keydown', onMenuKey, true);
    window.addEventListener('resize', closeMenu);
    var first = menu.querySelector('.cvm-item'); if (first && first.focus) { first.focus({ preventScroll: true }); }
  }

  /* Appui dans l'aperçu (autre document : ses clics n'atteignent pas les écouteurs de cette page) → le menu se ferme comme au clic ailleurs. */
  Studio.bus.on('ui:dismiss', function () { if (menu) { closeMenu(); } });

  /** Confirmation d'une action destructive (voir l'en-tête du fichier). Les textes sont ajoutés avec textContent : aucune donnée n'est interprétée comme du HTML. */
  function confirmBox(o) {
    o = o || {};
    return new Promise(function (resolve) {
      var answered = false, w;
      function answer(v) { if (answered) { return; } answered = true; w.close(); resolve(v); }
      w = open({ title: o.title || 'Supprimer cet élément ?', label: o.title || 'Supprimer cet élément ?', cls: 'cvd-confirm', onClose: function () { if (!answered) { answered = true; resolve(false); } } });
      w.body.appendChild(U.el('div', { class: 'cvc-row' }, [
        U.el('span', { class: 'cvc-ico', 'aria-hidden': 'true', html: ICON.trash }),
        U.el('p', { class: 'cvc-txt', text: o.text || 'Cet élément sera retiré de votre CV.' }),
      ]));
      var cancel = U.el('button', { type: 'button', class: 'cvai-btn', text: o.cancel || 'Annuler' });
      var yes = U.el('button', { type: 'button', class: 'cvai-btn cvai-danger' }, [U.el('span', { class: 'cvc-btnic', 'aria-hidden': 'true', html: ICON.trash }), U.el('span', { text: o.ok || 'Supprimer' })]);
      cancel.addEventListener('click', function () { answer(false); });
      yes.addEventListener('click', function () { answer(true); });
      w.actions.appendChild(cancel); w.actions.appendChild(yes);
      cancel.focus();
    });
  }

  return { open: open, menu: openMenu, closeMenu: closeMenu, icon: ICON, confirm: confirmBox };
});
