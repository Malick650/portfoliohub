/**
 * CV STUDIO — module « richtext » : champs de texte enrichi
 * ─────────────────────────────────────────────────────────────────────────────
 * Transforme les zones de texte longues du formulaire (résumé, objectif, description d'une expérience,
 * d'une formation…) en éditeurs avec barre d'outils : gras, italique, souligné, lien, liste à puces,
 * liste numérotée et alignement.
 *
 * Principe : le <textarea> d'origine RESTE la source de vérité (le reste de l'éditeur le lit et l'écrit comme
 * avant : enregistrement, import IA, annuler/refaire…). L'éditeur visuel n'est qu'une « vue » :
 *     frappe dans l'éditeur  →  textarea.value = HTML  →  événement `input` (donc aperçu en direct)
 *     textarea.value = '…'   →  l'éditeur se met à jour (hook sur la propriété `value` du champ)
 *
 * Compatibilité : un texte brut déjà enregistré s'affiche tel quel dans l'éditeur ; il ne devient du HTML qu'à la
 * première mise en forme. Le HTML est assaini côté serveur (App\Support\Cv\CvRichText) : ce module ne le « sécurise »
 * pas, il se contente de produire un balisage propre.
 *
 * Champs concernés : SELECTOR ci-dessous (ajouter data-rich="1" sur un <textarea> pour l'activer ailleurs).
 * API (Studio.richtext) : enhance(textarea)   addAction(textarea, { label, icon, onClick })
 */
PHCvStudio.define('richtext', function (Studio) {
  'use strict';
  var U = Studio.util;
  var SELECTOR = '#inp-profil, #inp-objectif, textarea[data-key="description"], textarea[data-rich]';
  var nativeValue = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value');

  var ICONS = {
    bold: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 4h8a4 4 0 010 8H6zM6 12h9a4 4 0 010 8H6z"/></svg>',
    italic: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="19" y1="4" x2="10" y2="4"/><line x1="14" y1="20" x2="5" y2="20"/><line x1="15" y1="4" x2="9" y2="20"/></svg>',
    underline: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 3v7a6 6 0 006 6 6 6 0 006-6V3"/><line x1="4" y1="21" x2="20" y2="21"/></svg>',
    link: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>',
    ul: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="9" y1="6" x2="20" y2="6"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="18" x2="20" y2="18"/><circle cx="4.5" cy="6" r="1" fill="currentColor"/><circle cx="4.5" cy="12" r="1" fill="currentColor"/><circle cx="4.5" cy="18" r="1" fill="currentColor"/></svg>',
    ol: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><path d="M4 4h1.5v4M4 8h3M4 14.5c0-1 3-1 3 .2 0 1.2-3 1.5-3 3.3h3" stroke-width="1.4"/></svg>',
    left: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>',
    center: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="12" x2="18" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>',
    right: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="6" y1="18" x2="21" y2="18"/></svg>',
    justify: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
    chev: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>',
  };
  var ALIGNS = [['left', 'justifyLeft', 'Aligné à gauche'], ['center', 'justifyCenter', 'Centré'], ['right', 'justifyRight', 'Aligné à droite'], ['justify', 'justifyFull', 'Justifié']];

  /* ───────────────────────── conversions texte ⇄ HTML ───────────────────────── */
  var TAG = /<\/?(?:b|i|u|ul|ol|li|br|p|div|span|a|strong|em)\b[^>]*>/i;
  function isHtml(v) { return TAG.test(v || ''); }

  /** Valeur du champ → HTML de l'éditeur (texte brut : échappé, retours à la ligne conservés). */
  function toEditorHtml(value) {
    value = String(value == null ? '' : value);
    if (!value.trim()) { return ''; }
    return isHtml(value) ? value : U.esc(value).replace(/\r?\n/g, '<br>');
  }

  /** HTML de l'éditeur → valeur du champ : vide si l'éditeur ne contient aucun texte. */
  function toFieldValue(ed) {
    var hasContent = (ed.textContent || '').replace(/\u00a0/g, ' ').trim() !== '' || ed.querySelector('li');
    if (!hasContent) { return ''; }
    return ed.innerHTML.replace(/&nbsp;/g, ' ').replace(/(<br\s*\/?>\s*)+$/i, '').trim();
  }

  /* ───────────────────────────────── l'éditeur ───────────────────────────────── */
  function enhance(ta) {
    if (!ta || ta._rte) { return; }
    var disabled = ta.disabled || ta.readOnly;
    var ed = U.el('div', {
      class: 'cv-rte', contenteditable: disabled ? 'false' : 'true', role: 'textbox', 'aria-multiline': 'true',
      'aria-label': ta.getAttribute('aria-label') || (ta.closest('.form-group') && ta.closest('.form-group').textContent.trim().split('\n')[0]) || 'Texte',
      'data-placeholder': ta.getAttribute('placeholder') || '', spellcheck: 'true',
    });
    var bar = U.el('div', { class: 'cv-rte-toolbar', role: 'toolbar', 'aria-label': 'Mise en forme' });
    var extra = U.el('div', { class: 'cv-rte-extra' });
    var wrap = U.el('div', { class: 'cv-rte-wrap' + (disabled ? ' is-disabled' : '') }, [ed, bar]);
    ta.parentNode.insertBefore(wrap, ta);
    ta.classList.add('cv-rte-source');
    ta.setAttribute('tabindex', '-1');
    ta._rte = { editor: ed, bar: bar, extra: extra, wrap: wrap };
    setTimeout(function () { Studio.bus.emit('richtext:enhanced', { textarea: ta }); }, 0);    // permet aux modules (IA…) d'ajouter leurs actions

    var syncing = false;

    function pull() {                      // textarea → éditeur
      var html = toEditorHtml(nativeValue.get.call(ta));
      if (ed.innerHTML !== html) { ed.innerHTML = html; }
    }
    function push() {                      // éditeur → textarea
      if (syncing) { return; }
      syncing = true;
      var v = toFieldValue(ed);
      if (!v && ed.innerHTML !== '') { ed.innerHTML = ''; }   // supprime le <br> résiduel : le texte d'aide réapparaît
      nativeValue.set.call(ta, v);
      ta.dispatchEvent(new Event('input', { bubbles: true }));
      syncing = false;
    }

    // Les écritures programmatiques (restauration, import IA…) passent par ta.value = … : l'éditeur les suit.
    Object.defineProperty(ta, 'value', {
      configurable: true,
      get: function () { return nativeValue.get.call(this); },
      set: function (v) { nativeValue.set.call(this, v); if (!syncing) { pull(); } },
    });

    pull();
    ed.addEventListener('input', function () { push(); updateState(); });
    ed.addEventListener('blur', function () { push(); });

    // Collage / glisser-déposer : texte seul (évite d'importer le style d'un site ou d'un document Word).
    ed.addEventListener('paste', function (e) {
      e.preventDefault();
      var txt = (e.clipboardData || window.clipboardData).getData('text/plain');
      document.execCommand('insertText', false, txt);
    });
    ed.addEventListener('drop', function (e) {
      e.preventDefault();
      var txt = e.dataTransfer && e.dataTransfer.getData('text/plain');
      if (txt) { document.execCommand('insertText', false, txt); }
    });

    buildToolbar(ta, ed, bar, extra);
    function updateState() { refreshState(bar, ed); }
    ['keyup', 'mouseup', 'focus'].forEach(function (evt) { ed.addEventListener(evt, updateState); });
  }

  /* ─────────────────────────────── barre d'outils ─────────────────────────────── */
  function btn(icon, label, onClick, cls) {
    var b = U.el('button', { type: 'button', class: 'cv-rte-btn' + (cls ? ' ' + cls : ''), title: label, 'aria-label': label, html: icon });
    // mousedown : on garde la sélection du texte dans l'éditeur (un clic la ferait perdre)
    b.addEventListener('mousedown', function (e) { e.preventDefault(); });
    b.addEventListener('click', function (e) { e.preventDefault(); onClick(b); });
    return b;
  }
  function sep() { return U.el('span', { class: 'cv-rte-sep', 'aria-hidden': 'true' }); }

  function exec(ed, cmd, arg) {
    ed.focus();
    document.execCommand(cmd, false, arg || null);
    ed.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function buildToolbar(ta, ed, bar, extra) {
    var b = { bold: btn(ICONS.bold, 'Gras (Ctrl+B)', function () { exec(ed, 'bold'); }),
              italic: btn(ICONS.italic, 'Italique (Ctrl+I)', function () { exec(ed, 'italic'); }),
              underline: btn(ICONS.underline, 'Souligné (Ctrl+U)', function () { exec(ed, 'underline'); }) };
    var link = btn(ICONS.link, 'Insérer un lien', function () { toggleLinkForm(ed, bar, link); }, 'cv-rte-link');
    var ul = btn(ICONS.ul, 'Liste à puces', function () { exec(ed, 'insertUnorderedList'); });
    var ol = btn(ICONS.ol, 'Liste numérotée', function () { exec(ed, 'insertOrderedList'); });
    b.ul = ul; b.ol = ol; b.link = link;

    var alignBtn = btn(ICONS.left + ICONS.chev, 'Alignement', function () { alignMenu.classList.toggle('open'); }, 'cv-rte-align');
    var alignMenu = U.el('div', { class: 'cv-rte-menu', role: 'menu' }, ALIGNS.map(function (a) {
      var item = btn(ICONS[a[0]], a[2], function () { exec(ed, a[1]); alignMenu.classList.remove('open'); });
      item.setAttribute('role', 'menuitem');
      return item;
    }));
    var alignWrap = U.el('div', { class: 'cv-rte-alignwrap' }, [alignBtn, alignMenu]);
    document.addEventListener('click', function (e) { if (!alignWrap.contains(e.target)) { alignMenu.classList.remove('open'); } });

    [b.bold, b.italic, b.underline, sep(), link, sep(), ul, ol, sep(), alignWrap, extra].forEach(function (n) { bar.appendChild(n); });
    bar._buttons = b;
    // « Suggestions de l'IA » : sur téléphone, s'il ne tient plus à côté des icônes, il passe seul sur sa ligne et prend toute la largeur (.is-wrapped)
    bar._checkWrap = U.watchWrap(extra, bar);
  }

  /** Met en évidence les boutons actifs (gras, italique…) selon la sélection. */
  function refreshState(bar, ed) {
    var b = bar._buttons;
    if (!b || document.activeElement !== ed) { return; }
    try {
      b.bold.classList.toggle('is-on', document.queryCommandState('bold'));
      b.italic.classList.toggle('is-on', document.queryCommandState('italic'));
      b.underline.classList.toggle('is-on', document.queryCommandState('underline'));
      b.ul.classList.toggle('is-on', document.queryCommandState('insertUnorderedList'));
      b.ol.classList.toggle('is-on', document.queryCommandState('insertOrderedList'));
    } catch (e) { /* commande non supportée : ignoré */ }
  }

  /* ───────────────────────────────── liens ───────────────────────────────── */
  var savedRange = null;
  function saveSelection() {
    var s = window.getSelection();
    savedRange = s && s.rangeCount ? s.getRangeAt(0).cloneRange() : null;
  }
  function restoreSelection() {
    if (!savedRange) { return; }
    var s = window.getSelection();
    s.removeAllRanges();
    s.addRange(savedRange);
  }

  /** Adresse saisie → adresse complète (https:// ajouté ; mailto: et tel: acceptés). Vide si invalide. */
  function normalizeUrl(v) {
    v = String(v || '').trim();
    if (!v) { return ''; }
    if (/^(https?:\/\/|mailto:|tel:)/i.test(v)) { return v; }
    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { return 'mailto:' + v; }
    return /\s/.test(v) ? '' : 'https://' + v.replace(/^\/+/, '');
  }

  function toggleLinkForm(ed, bar, linkBtn) {
    var existing = bar.querySelector('.cv-rte-linkform');
    if (existing) { existing.remove(); return; }
    saveSelection();
    var current = null;
    var sel = window.getSelection();
    if (sel && sel.anchorNode) { var n = sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentNode; current = n && n.closest ? n.closest('a') : null; }
    var input = U.el('input', { type: 'text', class: 'cv-rte-linkinput', placeholder: 'https://exemple.com', 'aria-label': 'Adresse du lien', value: current ? current.getAttribute('href') : '' });
    var apply = U.el('button', { type: 'button', class: 'cv-rte-linkok', text: 'Appliquer' });
    var remove = U.el('button', { type: 'button', class: 'cv-rte-linkrm', text: 'Retirer' });
    var form = U.el('div', { class: 'cv-rte-linkform' }, [input, apply, current ? remove : null]);
    bar.appendChild(form);
    input.focus();

    function close() { form.remove(); ed.focus(); }
    apply.addEventListener('click', function () {
      var url = normalizeUrl(input.value);
      if (!url) { input.classList.add('is-invalid'); return; }
      restoreSelection();
      ed.focus();
      var s = window.getSelection();
      if (s && s.isCollapsed) { document.execCommand('insertHTML', false, '<a href="' + U.esc(url) + '">' + U.esc(url.replace(/^(https?:\/\/|mailto:|tel:)/i, '')) + '</a>'); }
      else { document.execCommand('createLink', false, url); }
      ed.dispatchEvent(new Event('input', { bubbles: true }));
      close();
    });
    remove.addEventListener('click', function () { restoreSelection(); ed.focus(); document.execCommand('unlink'); ed.dispatchEvent(new Event('input', { bubbles: true })); close(); });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); apply.click(); }
      else if (e.key === 'Escape') { e.preventDefault(); close(); }
    });
  }

  /* ───────────────────────── activation et actions additionnelles ───────────────────────── */
  function scan(root) { U.$$(SELECTOR, root || document).forEach(enhance); }
  scan(document);
  // Les descriptions d'expérience, de formation… sont créées dynamiquement : on observe l'ajout d'éléments.
  var col = U.$('.cv-form-col') || document.body;
  new MutationObserver(function (muts) {
    for (var i = 0; i < muts.length; i++) {
      for (var j = 0; j < muts[i].addedNodes.length; j++) {
        var n = muts[i].addedNodes[j];
        if (n.nodeType === 1) { if (n.matches && n.matches(SELECTOR)) { enhance(n); } else { scan(n); } }
      }
    }
  }).observe(col, { childList: true, subtree: true });

  return {
    enhance: enhance,
    /**
     * Ajoute un bouton d'action à la barre d'un champ (ex. « Suggestions de l'IA »).
     * Option `secondary: { icon, label, onClick }` : petit bouton ROND placé À GAUCHE du bouton principal (ex. « autres
     * suggestions » ↻). Toujours visible. Renvoie le bouton principal (`button._secondary` = le bouton rond).
     */
    addAction: function (ta, action) {
      enhance(ta);
      if (!ta._rte) { return null; }
      var group = U.el('div', { class: 'cv-rte-actiongroup' });
      var b = U.el('button', { type: 'button', class: 'cv-rte-action', html: (action.icon || '') + '<span>' + U.esc(action.label) + '</span>' });
      b.addEventListener('mousedown', function (e) { e.preventDefault(); });
      b.addEventListener('click', function (e) { e.preventDefault(); action.onClick(ta, b); });
      if (action.secondary) {
        var s2 = U.el('button', { type: 'button', class: 'cv-rte-action cv-rte-action-sec', 'aria-label': action.secondary.label, title: action.secondary.label, html: action.secondary.icon || '' });
        s2.addEventListener('mousedown', function (e) { e.preventDefault(); });
        s2.addEventListener('click', function (e) { e.preventDefault(); action.secondary.onClick(ta, s2); });
        b._secondary = s2;
      }
      group.appendChild(b);
      if (b._secondary) { group.appendChild(b._secondary); }       // ⟳ collé à DROITE du bouton principal (caché tant qu'aucune demande n'a été faite)
      b._group = group;
      ta._rte.extra.appendChild(group);
      if (ta._rte.bar._checkWrap) { ta._rte.bar._checkWrap(); }
      return b;
    },
  };
});
