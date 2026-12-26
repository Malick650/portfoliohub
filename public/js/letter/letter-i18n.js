/* Éditeur de lettres : l'interface suit la langue de la lettre (même principe que studio.i18n.js pour le CV).
   Le français sert de clé ; la saisie de l'utilisateur n'est jamais traduite (valeurs des champs, [data-no-i18n]). */
(function () {
  'use strict';
  var ALL = (window.PH_LETTER || {}).ui || {}, ATTRS = ['placeholder', 'title', 'aria-label'];
  var dict = {}, texts = new WeakMap(), attrs = new WeakMap();
  function norm(s) { return String(s).replace(/[’‘]/g, "'").replace(/\s+/g, ' ').trim(); }
  function t(fr) { var v = dict[norm(fr)]; return v || fr; }
  function skip(el) { return !el || !!el.closest('script,style,iframe,[data-no-i18n]'); }
  function swap(store, key, cur) {
    var rec = store[key], fr = rec && rec.out === cur ? rec.fr : cur, v = dict[norm(fr)];
    var out = v ? fr.replace(fr.trim(), function () { return v; }) : fr;
    store[key] = { fr: fr, out: out };
    return out;
  }
  function text(n) {
    var p = n.parentNode;
    if (!p || p.tagName === 'TEXTAREA' || skip(p) || !n.nodeValue.trim()) { return; }
    var s = texts.get(n) || {}, out = swap(s, 'v', n.nodeValue);
    texts.set(n, s);
    if (out !== n.nodeValue) { n.nodeValue = out; }
  }
  function element(el) {
    if (skip(el)) { return; }
    var s = attrs.get(el) || {};
    ATTRS.forEach(function (a) { if (el.hasAttribute(a)) { var cur = el.getAttribute(a), out = swap(s, a, cur); if (out !== cur) { el.setAttribute(a, out); } } });
    attrs.set(el, s);
  }
  function walk(root) {
    if (root.nodeType === 3) { text(root); return; }
    if (root.nodeType !== 1) { return; }
    element(root);
    var w = document.createTreeWalker(root, 5), n;
    while ((n = w.nextNode())) { if (n.nodeType === 3) { text(n); } else { element(n); } }
  }
  new MutationObserver(function (list) {
    list.forEach(function (m) {
      if (m.type === 'childList') { Array.prototype.forEach.call(m.addedNodes, walk); } else { walk(m.target); }
    });
  }).observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS });
  window.PHLetterI18n = { t: t, apply: function (code) { dict = ALL[code] || {}; walk(document.body); } };
})();
