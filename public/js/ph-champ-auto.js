/*
 * PORTFOLIOHUB — champs qui s'agrandissent (D-060), comme un champ « Intitulé du poste » de LinkedIn :
 * quand le texte dépasse la largeur, il passe à la ligne et le champ grandit vers le bas.
 *
 * Principe (aucun code existant à modifier) :
 *   - le <input> d'origine RESTE dans la page, avec son id, ses data-*, ses écouteurs : l'enregistrement, l'aperçu,
 *     l'import, l'IA et les tests le lisent comme avant. Il est rendu invisible (mais focalisable, pour les libellés
 *     et la validation du navigateur).
 *   - une zone de texte d'une ligne (<textarea rows=1>) prend sa place à l'écran, avec les mêmes classes : c'est elle
 *     qu'on voit et qu'on tape. Chaque frappe est recopiée dans l'input et y déclenche « input » (puis « change »).
 *   - une valeur posée par le code sur l'input (import, IA, annuler) est recopiée dans la zone.
 *   - une seule ligne logique : Entrée n'ajoute pas de saut de ligne, un saut de ligne collé devient une espace,
 *     la longueur maximale reste celle de l'input.
 * Les zones de texte déjà présentes (descriptions) grandissent aussi, sans descendre sous leur hauteur d'origine.
 *
 * Champs exclus : autres types qu'un texte libre (e-mail, téléphone, lien, date), et tout champ dont le nom évoque une
 * date, une année, un lien ou un identifiant (liste ci-dessous) ; un champ peut aussi être exclu par data-champ-fixe.
 * Portée : les champs .form-input, .le-in, .cvs-input des pages qui chargent ce fichier (éditeurs du CV, de la lettre,
 * du portfolio). API : window.PHChampAuto = { ameliorer(racine), taille(champ) }.
 */
(function () {
  'use strict';
  if (window.PHChampAuto) return;

  var SELECTEUR = 'input.form-input, input.le-in, input.cvs-input';
  var SELECTEUR_ZONES = 'textarea.form-input, textarea.form-textarea, textarea.le-in';
  // Nom, id, classe ou data-key qui évoquent une valeur courte et structurée : on n'y touche pas.
  var EXCLUS = /(date|annee|année|year|duree|slug|url|lien|link|video|facebook|instagram|linkedin|github|twitter|tiktok|youtube|email|mail|tel|phone|whatsapp|code|search|recherche|ddn)/i;
  var VALEUR = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
  var VALEUR_ZONE = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value');

  function eligible(inp) {
    if (inp.__phAuto || inp.hasAttribute('data-champ-fixe') || inp.closest('[data-champ-fixe]')) return false;
    var type = (inp.getAttribute('type') || 'text').toLowerCase();
    if (type !== 'text') return false;
    var noms = [inp.id, inp.name, inp.className, inp.getAttribute('data-key'), inp.getAttribute('data-f'), inp.getAttribute('autocomplete')].join(' ');
    return !EXCLUS.test(noms);
  }

  function lireBordures(el) {
    var cs = getComputedStyle(el);
    return (parseFloat(cs.borderTopWidth) || 0) + (parseFloat(cs.borderBottomWidth) || 0);
  }

  /** Ajuste la hauteur de la zone à son contenu (jamais sous sa hauteur minimale). */
  function taille(ta) {
    if (!ta || !ta.isConnected || ta.offsetParent === null) return;
    var min = parseFloat(ta.getAttribute('data-ph-min')) || 0;
    if (!min) {
      // Première mesure visible : la hauteur d'une ligne = celle de l'input d'origine (ou de la zone elle-même).
      var ref = ta.__phSource;
      min = ref ? ref.__phHauteur || 0 : ta.offsetHeight;
      if (min) ta.setAttribute('data-ph-min', String(min));
    }
    ta.style.height = 'auto';
    var h = Math.max(ta.scrollHeight + lireBordures(ta), min);
    ta.style.height = h + 'px';
  }

  function recopierAttributs(inp, ta) {
    ['placeholder', 'maxlength', 'autocomplete', 'spellcheck', 'dir', 'lang', 'title', 'aria-label', 'aria-describedby', 'inputmode', 'autocapitalize'].forEach(function (a) {
      if (inp.hasAttribute(a)) ta.setAttribute(a, inp.getAttribute(a)); else ta.removeAttribute(a);
    });
    ta.disabled = inp.disabled;
    ta.readOnly = inp.readOnly;
  }

  function ameliorerChamp(inp) {
    if (!eligible(inp)) return;
    inp.__phAuto = true;
    // Hauteur d'une ligne, mesurée tant que l'input est encore affiché.
    inp.__phHauteur = inp.offsetHeight || 0;

    var ta = document.createElement('textarea');
    ta.rows = 1;
    ta.className = inp.className + ' ph-champ-auto';
    ta.setAttribute('data-ph-auto-de', inp.id || '');
    if (inp.getAttribute('style')) ta.setAttribute('style', inp.getAttribute('style'));
    var flex = getComputedStyle(inp).flex;
    if (flex && flex !== '0 1 auto') ta.style.flex = flex;
    recopierAttributs(inp, ta);
    ta.__phSource = inp;
    VALEUR_ZONE.set.call(ta, VALEUR.get.call(inp));

    // Libellé : la zone est annoncée par le même texte.
    if (inp.id) {
      var lab = document.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(inp.id) : inp.id) + '"]');
      if (lab) { if (!lab.id) lab.id = 'lbl-' + inp.id; ta.setAttribute('aria-labelledby', lab.id); }
    }

    inp.parentNode.insertBefore(ta, inp.nextSibling);
    inp.classList.add('ph-champ-auto-src');
    // L'input caché est en position absolue : sans repère, il sortait du cadre qui défile et la page glissait dans le vide (écran blanc au clic dans l'aperçu).
    if (getComputedStyle(inp.parentNode).position === 'static') { inp.parentNode.style.position = 'relative'; }
    inp.setAttribute('tabindex', '-1');
    inp.setAttribute('aria-hidden', 'true');

    // Valeur posée par le code sur l'input → recopiée dans la zone.
    Object.defineProperty(inp, 'value', {
      configurable: true,
      get: function () { return VALEUR.get.call(this); },
      set: function (v) {
        VALEUR.set.call(this, v);
        var s = VALEUR.get.call(this);
        if (VALEUR_ZONE.get.call(ta) !== s) { VALEUR_ZONE.set.call(ta, s); taille(ta); }
      },
    });
    // Le code qui « focalise » l'input (clic dans l'aperçu, erreurs) focalise la zone.
    inp.focus = function (o) { ta.focus(o); };
    inp.scrollIntoView = function (o) { ta.scrollIntoView(o); };
    inp.select = function () { ta.select(); };
    inp.setSelectionRange = function (a, b, d) { ta.setSelectionRange(a, b, d); };
    inp.addEventListener('focus', function () { ta.focus(); });

    function verserDansInput(evt) {
      var v = VALEUR_ZONE.get.call(ta);
      var propre = v.replace(/[\r\n]+/g, ' ');
      if (propre !== v) {
        var pos = ta.selectionStart;
        VALEUR_ZONE.set.call(ta, propre);
        try { ta.setSelectionRange(pos, pos); } catch (e) { /* zone masquée */ }
      }
      if (VALEUR.get.call(inp) !== propre) VALEUR.set.call(inp, propre);
      inp.dispatchEvent(new Event(evt, { bubbles: true }));
    }
    ta.addEventListener('input', function () { verserDansInput('input'); taille(ta); });
    ta.addEventListener('change', function () { inp.dispatchEvent(new Event('change', { bubbles: true })); });
    ta.addEventListener('focus', function () { inp.dispatchEvent(new FocusEvent('focus', { bubbles: false })); inp.dispatchEvent(new FocusEvent('focusin', { bubbles: true })); });
    ta.addEventListener('blur', function () { inp.dispatchEvent(new FocusEvent('blur', { bubbles: false })); inp.dispatchEvent(new FocusEvent('focusout', { bubbles: true })); });
    // Touches : transmises à l'input (raccourcis, « Entrée pour ajouter ») ; Entrée ne crée jamais de saut de ligne.
    ['keydown', 'keyup'].forEach(function (t) {
      ta.addEventListener(t, function (e) {
        var copie = new KeyboardEvent(t, { key: e.key, code: e.code, keyCode: e.keyCode, which: e.which, shiftKey: e.shiftKey, ctrlKey: e.ctrlKey, altKey: e.altKey, metaKey: e.metaKey, bubbles: true, cancelable: true });
        var ok = inp.dispatchEvent(copie);
        if (!ok || (t === 'keydown' && e.key === 'Enter')) e.preventDefault();
      });
    });

    // Attributs changés par le code (désactivé, lecture seule, texte d'aide) → recopiés.
    new MutationObserver(function () { recopierAttributs(inp, ta); }).observe(inp, { attributes: true, attributeFilter: ['disabled', 'readonly', 'placeholder', 'maxlength', 'aria-label', 'title'] });
    if (window.ResizeObserver) new ResizeObserver(function () { taille(ta); }).observe(ta);
    requestAnimationFrame(function () { taille(ta); });
  }

  function ameliorerZone(ta) {
    if (ta.__phAuto || ta.classList.contains('ph-champ-auto') || ta.hasAttribute('data-champ-fixe') || ta.closest('[data-champ-fixe]')) return;
    if (getComputedStyle(ta).display === 'none' && !ta.isConnected) return;
    ta.__phAuto = true;
    ta.classList.add('ph-zone-auto');
    var maj = function () {
      if (ta.offsetParent === null) return;
      if (!ta.getAttribute('data-ph-min')) ta.setAttribute('data-ph-min', String(ta.offsetHeight));
      taille(ta);
    };
    ta.addEventListener('input', maj);
    var desc = VALEUR_ZONE;
    try {
      Object.defineProperty(ta, 'value', { configurable: true, get: function () { return desc.get.call(this); }, set: function (v) { desc.set.call(this, v); requestAnimationFrame(maj); } });
    } catch (e) { /* propriété non redéfinissable : la hauteur suivra la frappe */ }
    if (window.ResizeObserver) new ResizeObserver(maj).observe(ta);
    requestAnimationFrame(maj);
  }

  function ameliorer(racine) {
    var r = racine || document;
    if (r.matches && r.matches(SELECTEUR)) ameliorerChamp(r);
    if (r.matches && r.matches(SELECTEUR_ZONES)) ameliorerZone(r);
    if (!r.querySelectorAll) return;
    r.querySelectorAll(SELECTEUR).forEach(ameliorerChamp);
    r.querySelectorAll(SELECTEUR_ZONES).forEach(ameliorerZone);
  }

  // Champs ajoutés plus tard (expériences, formations, rubriques…) et champs retirés (la zone part avec l'input).
  function surveiller() {
    new MutationObserver(function (lots) {
      lots.forEach(function (m) {
        m.addedNodes.forEach(function (n) { if (n.nodeType === 1) ameliorer(n); });
        m.removedNodes.forEach(function (n) {
          if (n.nodeType !== 1) return;
          var src = n.matches && n.matches('.ph-champ-auto-src') ? [n] : (n.querySelectorAll ? Array.prototype.slice.call(n.querySelectorAll('.ph-champ-auto-src')) : []);
          src.forEach(function (inp) {
            var ta = inp.nextElementSibling;
            if (!inp.isConnected && ta && ta.__phSource === inp && ta.isConnected) ta.remove();
          });
          // input retiré seul : sa zone, restée dans la page, est retirée aussi
          document.querySelectorAll('textarea.ph-champ-auto').forEach(function (ta) { if (ta.__phSource && !ta.__phSource.isConnected) ta.remove(); });
        });
      });
    }).observe(document.body, { childList: true, subtree: true });
    // Rubrique dépliée, onglet affiché : les zones qui étaient cachées prennent leur hauteur.
    document.addEventListener('click', function () { requestAnimationFrame(function () { document.querySelectorAll('textarea.ph-champ-auto, textarea.ph-zone-auto').forEach(taille); }); }, true);
    // Les tailles suivent la largeur de l'écran (D-147) : la hauteur minimale suit dans la même proportion.
    var base = function () { return parseFloat(getComputedStyle(document.documentElement).fontSize) || 16; }, avant = base();
    window.addEventListener('resize', function () {
      var b = base(), k = b / avant; avant = b;
      document.querySelectorAll('textarea.ph-champ-auto, textarea.ph-zone-auto').forEach(function (ta) {
        var min = parseFloat(ta.getAttribute('data-ph-min')) || 0;
        if (min && k !== 1) { ta.setAttribute('data-ph-min', String(min * k)); }
        if (ta.__phSource && ta.__phSource.__phHauteur && k !== 1) { ta.__phSource.__phHauteur *= k; }
        taille(ta);
      });
    });
  }

  function toutRemesurer() { document.querySelectorAll('textarea.ph-champ-auto, textarea.ph-zone-auto').forEach(taille); }
  function demarrer() {
    ameliorer(document); surveiller();
    // Polices et mise en page définitives : la largeur (donc le nombre de lignes) peut changer après le premier rendu.
    window.addEventListener('load', toutRemesurer);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(toutRemesurer);
    setTimeout(toutRemesurer, 400); setTimeout(toutRemesurer, 1500);
  }
  window.PHChampAuto = { ameliorer: ameliorer, taille: taille };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer); else demarrer();
})();
