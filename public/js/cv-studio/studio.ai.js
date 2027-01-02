/**
 * CV STUDIO — module « ai » : traduction du texte et suggestions de rédaction
 * ─────────────────────────────────────────────────────────────────────────────
 * Deux fonctions, toutes deux optionnelles (proposées seulement si l'assistant IA est configuré sur le site :
 * Studio.boot.ai.enabled) :
 *
 *   1. TRADUCTION — quand l'utilisateur change la langue du CV (menu de la barre du haut), une fenêtre propose
 *      « Conserver mon texte » ou « Traduire avec l'IA ». Les titres de sections sont déjà traduits par le serveur ;
 *      l'IA traduit le TEXTE saisi (profil, expériences, formations…). Noms, coordonnées et dates ne sont jamais
 *      envoyés ni modifiés. Le résultat est appliqué au formulaire en UNE modification : annulable d'un clic (↶).
 *
 *   2. SUGGESTIONS — bouton « Suggestions de l'IA » (comme cv.fr) :
 *        • champs de TEXTE (résumé, objectif, description d'une expérience / formation / stage / cours…) : 3 cartes ; un clic
 *          insère la suggestion. Champ VIDE : insertion directe. Champ DÉJÀ REMPLI : une fenêtre demande « Ajouter à la suite »
 *          (le texte de l'utilisateur est conservé) ou « Remplacer le texte » ; « Annuler » laisse tout intact et garde les
 *          suggestions affichées. Les deux choix sont annulables d'un clic (↶) ;
 *        • listes de MOTS (compétences, qualités) : des puces « + mot » ; un clic ajoute l'élément à la liste.
 *      États : chargement · avertissement « Remplissez le champ en surbrillance… » (rien à proposer tant que le champ clé est vide) ·
 *      erreur (phrase simple « La suggestion IA n'a pas abouti… » : jamais de message technique) · ⟳ « Nouvelles suggestions » collé à droite du bouton.
 *
 * Le navigateur n'écrit rien en base : tout passe par le formulaire, que l'utilisateur relit et enregistre.
 * API (Studio.ai) : offerTranslation(code, nom)   translate(code)   suggest(textarea)   suggestList(clé)   enabled()
 *
 * Brancher un champ de texte sur l'IA : lui poser  data-ai="<type>"  (voir TEXT_KINDS) et, hors formulaire d'origine, une propriété
 * ta._aiSpec = { keyEl: () => champ clé, ctx: () => contexte envoyé }  (studio.extras.js le fait pour les rubriques ajoutées).
 */
PHCvStudio.define('ai', function (Studio) {
  'use strict';
  var U = Studio.util;
  var boot = Studio.boot;
  var urls = boot.urls || {};
  function enabled() { return !!(boot.ai && boot.ai.enabled); }

  var TRANSLATE_ERR_TEXT = 'La traduction n’a pas abouti. Veuillez réessayer dans un instant.';
  var SPARKLES = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/></svg>';

  /* ───────────────────────────── fenêtre modale ───────────────────────────── */
  var openModal = null;

  /** Fenêtre centrée accessible (Échap ou clic sur le fond pour fermer). opts.focus = élément à focaliser d'abord. Renvoie { close, body, foot, dialog }. */
  function modal(titleText, bodyNodes, actions, opts) {
    if (openModal) { openModal.close(); }
    var previousFocus = document.activeElement;
    var closeBtn = U.el('button', { type: 'button', class: 'cvai-close', 'aria-label': 'Fermer', html: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>' });
    var body = U.el('div', { class: 'cvai-body' }, bodyNodes);
    var foot = U.el('div', { class: 'cvai-actions' + ((actions || []).length === 2 ? ' cvai-actions--duo' : '') }, actions);   // deux boutons : toujours sur la même ligne (téléphone compris)
    var dlg = U.el('div', { class: 'cvai-dialog', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'cvaiTitle' }, [
      U.el('div', { class: 'cvai-head' }, [U.el('h2', { id: 'cvaiTitle', text: titleText }), closeBtn]), body, foot,
    ]);
    var overlay = U.el('div', { class: 'cvai-overlay' }, [dlg]);
    document.body.appendChild(overlay);
    document.body.classList.add('cvai-open');

    function close() {
      overlay.remove();
      document.body.classList.remove('cvai-open');
      document.removeEventListener('keydown', onKey, true);
      openModal = null;
      if (previousFocus && previousFocus.focus) { try { previousFocus.focus(); } catch (e) { /* ignoré */ } }
    }
    function onKey(e) {
      if (e.key === 'Escape') { e.stopPropagation(); close(); }
      else if (e.key === 'Tab') {            // le focus reste dans la fenêtre
        var f = U.$$('button:not([disabled])', dlg);
        if (!f.length) { return; }
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    }
    document.addEventListener('keydown', onKey, true);
    closeBtn.addEventListener('click', close);
    overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) { close(); } });
    openModal = { close: close, body: body, foot: foot, dialog: dlg };
    var firstBtn = (opts && opts.focus) || U.$('.cvai-primary', foot) || closeBtn;
    setTimeout(function () { firstBtn.focus(); }, 30);
    return openModal;
  }

  function button(label, cls, onClick, icon) {
    var b = U.el('button', { type: 'button', class: 'cvai-btn ' + (cls || ''), html: (icon || '') + '<span>' + U.esc(label) + '</span>' });
    b.addEventListener('click', onClick);
    return b;
  }

  /* ──────────────────────────────── traduction ──────────────────────────────── */
  /** Y a-t-il du texte à traduire ? (évite de proposer l'IA sur un CV vide) */
  function hasTranslatableText() {
    var c = Studio.form.collect({ photo: 'mode' });
    if ((c.titre_poste || c.profil_resume || c.objectif_professionnel || '').trim()) { return true; }
    return ['experiences', 'formations', 'competences'].some(function (k) { return Array.isArray(c[k]) && c[k].length; });
  }

  /* Textes d'origine gardés avant chaque traduction (sur l'appareil, par CV) : revenir à la langue de départ les remet mot pour mot,
     sans rappeler l'IA. { de: langue d'origine, t: { texte traduit : texte d'origine } } */
  function cle() { var c = Studio.boot.cv || {}; return 'ph_cv_orig_' + (c.id || (window.CvEditorState && window.CvEditorState.cvId) || 0); }
  function memoire() { try { var m = JSON.parse(localStorage.getItem(cle()) || 'null'); return m && m.t ? m : null; } catch (e) { return null; } }
  function textes() {          // chemin → texte, mêmes chemins que la traduction
    var c = Studio.form.collect({ photo: 'mode' }), out = {};
    Object.keys(c).forEach(function (k) {
      if (typeof c[k] === 'string') { out[k] = c[k]; }
      else if (Array.isArray(c[k])) { c[k].forEach(function (it, i) { if (it && typeof it === 'object') { Object.keys(it).forEach(function (f) { if (typeof it[f] === 'string') { out[k + '.' + i + '.' + f] = it[f]; } }); } }); }
    });
    var x = (c.section_config && c.section_config.extras) || {};
    Object.keys(x).forEach(function (k) {
      if (!x[k] || typeof x[k] !== 'object') { return; }
      ['title', 'html'].forEach(function (f) { if (typeof x[k][f] === 'string') { out['x.' + k + '.' + f] = x[k][f]; } });
      (Array.isArray(x[k].items) ? x[k].items : []).forEach(function (it, i) { if (it && typeof it === 'object') { Object.keys(it).forEach(function (f) { if (typeof it[f] === 'string') { out['x.' + k + '.' + i + '.' + f] = it[f]; } }); } });
    });
    return out;
  }
  function plat(s) { return String(s).replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim(); }
  function retenir(avant, traductions, de) {
    var m = memoire() || { de: de, t: {} }, n = {};
    Object.keys(traductions).forEach(function (p) { if (avant[p] && plat(avant[p]) !== plat(traductions[p])) { n[plat(traductions[p])] = m.t[plat(avant[p])] || avant[p]; } });
    try { localStorage.setItem(cle(), JSON.stringify({ de: m.de, t: n })); } catch (e) { /* stockage plein ou refusé : l'IA reste possible */ }
  }
  /** Retour à la langue d'origine : remet les textes d'origine. Renvoie true si c'est fait. */
  function revenir(code) {
    var m = memoire();
    if (!m || m.de !== code) { return false; }
    var t = textes(), map = {};
    Object.keys(t).forEach(function (p) { var o = m.t[plat(t[p])]; if (t[p] && o) { map[p] = o; } });
    if (!Object.keys(map).length || !Studio.form.applyTranslations(map)) { return false; }
    try { localStorage.removeItem(cle()); } catch (e) { /* ignoré */ }
    return true;
  }

  function offerTranslation(code, name, de) {
    if (!hasTranslatableText()) { return; }
    try { name = new Intl.DisplayNames(['fr'], { type: 'language' }).of(code) || name; } catch (e) { /* nom de la liste */ }   // « en anglais », pas « en English »
    if (revenir(code)) { U.toast(U.tr('Votre CV est de nouveau en {0}, avec vos textes d’origine.', [name]), 'success'); return; }
    if (!(boot.ai && (boot.ai.traduction === undefined ? boot.ai.enabled : boot.ai.traduction))) { return; }   // comprise ou vendue à l'unité (D-144)
    var chosen = U.el('div', { class: 'cvai-error', role: 'alert', hidden: true });
    var go = button('Traduire avec l’IA', 'cvai-primary', function () { run(); }, SPARKLES);
    var keep = button('Conserver mon texte', '', function () { m.close(); });
    var m = modal(U.tr('Traduire en {0} ?', [name]), [
      U.el('p', { text: U.tr('Les titres de votre CV sont maintenant en {0}, mais le texte que vous avez rédigé n’a pas changé. L’IA peut le traduire pour vous. Les noms, les coordonnées et les dates restent inchangés, et vous pourrez annuler la traduction par la suite.', [name]) }),
      chosen,
    ], [keep, go]);

    function run() {
      go.disabled = keep.disabled = true;
      go.querySelector('span').textContent = 'Traduction en cours…';
      chosen.hidden = true;
      translate(code, de).then(function (n) { m.close(); U.toast(U.tr(n > 1 ? '{0} éléments traduits. Vous pouvez annuler avec le bouton ↶.' : '{0} élément traduit. Vous pouvez annuler avec le bouton ↶.', [n]), 'success'); })
        .catch(function (e) {
          go.disabled = keep.disabled = false;
          go.querySelector('span').textContent = 'Réessayer';
          chosen.textContent = e.message; chosen.hidden = false;
        });
    }
  }

  /** Traduit le texte du formulaire dans la langue `code` et l'applique. Promesse du nombre d'éléments traduits. */
  function translate(code, de) {
    var payload = { lang: code, cv: Studio.form.collect({ photo: 'mode' }) }, avant = textes();
    return U.postJson(urls.aiTranslate, payload).then(function (r) {
      if (!r || !r.success) { throw new Error(failureText(r, TRANSLATE_ERR_TEXT)); }
      var n = Studio.form.applyTranslations(r.translations);
      if (!n) { throw new Error(TRANSLATE_ERR_TEXT); }
      retenir(avant, r.translations, de || 'fr');
      return n;
    });
  }

  /* ──────────────────────────────── suggestions ──────────────────────────────── */
  var WARN_TEXT = 'Remplissez le champ en surbrillance pour obtenir des suggestions de l’IA.';
  /* Phrases affichées à l'utilisateur quand l'IA échoue : simples, sans terme technique (ni « erreur », ni code, ni détail du serveur). */
  var ERR_TEXT = 'La suggestion IA n’a pas abouti. Veuillez réessayer dans un instant.';

  /** Types de champs de TEXTE pris en charge (valeur de data-ai). Ajouter un type = l'ajouter ici ET dans CvAiService::suggest. */
  var TEXT_KINDS = { profil_resume: 1, objectif_professionnel: 1, experience_description: 1, formation_description: 1 };

  var PLUS = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>';
  var WARN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
  var REFRESH = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.5 9a9 9 0 0114.8-3.4L23 10M1 14l4.7 4.4A9 9 0 0020.5 15"/></svg>';

  /** Les faits dont l'IA part (miroir de la règle du serveur, CvAiService::suggest) : sans eux, inutile d'appeler l'IA. */
  function hasFacts(cv) {
    if (String(cv.titre_poste || '').trim()) { return true; }
    return [['competences', 'nom'], ['experiences', 'poste'], ['formations', 'diplome']].some(function (p) {
      return (cv[p[0]] || []).some(function (e) { return e && String(e[p[1]] || '').trim(); });
    });
  }

  /**
   * Message affiché quand la demande échoue. Seuls deux cas ont une phrase propre, parce que l'utilisateur peut agir :
   *   • session expirée (419) → recharger la page ;
   *   • consigne de saisie (422, ex. « Renseignez d'abord un poste… ») → le serveur l'a déjà rédigée pour l'utilisateur.
   * Tout le reste (service injoignable, quota, réponse illisible, configuration…) est technique : on ne le montre jamais,
   * on affiche la phrase simple `fallback`.
   */
  function failureText(r, fallback) {
    var st = r && r.__status;
    if (st === 419) { return 'Votre session a expiré. Rechargez la page puis réessayez.'; }
    if (st === 422 && r && typeof r.error === 'string' && r.error) { return r.error; }
    return fallback || ERR_TEXT;
  }

  /** Demande des suggestions : promesse du tableau de textes (rejette avec un message prêt à afficher). */
  function request(kind, item) {
    var body = { field: kind, lang: Studio.design.value('lang') || (boot.options && boot.options.defaultLanguage) || 'fr', cv: Studio.form.collect({ photo: 'mode' }), item: item || {} };
    return U.postJson(urls.aiSuggest, body).then(function (r) {
      if (!r || !r.success || !Array.isArray(r.suggestions)) { throw new Error(failureText(r)); }
      return r.suggestions;
    }, function () { throw new Error(ERR_TEXT); });
  }

  /** Surligne le champ à remplir (jusqu'à la première frappe) et y place le curseur. */
  function highlight(el) {
    if (!el) { return; }
    el.classList.add('cvai-highlight');
    el.addEventListener('input', function once() { el.classList.remove('cvai-highlight'); el.removeEventListener('input', once); });
    if (el.focus) { el.focus(); }
  }

  /** Affiche une suggestion dans `el` : liste / paragraphes si c'est du HTML (déjà assaini côté serveur, CvAiService), sinon du texte brut. */
  function showSuggestion(el, html) {
    if (/<(ul|ol|li|p|b|i|br)\b/i.test(html)) { el.innerHTML = html; } else { el.textContent = html; }
  }

  /** Le champ contient-il du TEXTE visible ? (un éditeur « vide » garde parfois <br> ou <p></p> : ce n'est pas du texte). Analyse sans rien charger (DOMParser). */
  function hasVisibleText(value) {
    var v = String(value || '');
    if (!/[<&]/.test(v)) { return v.trim() !== ''; }
    var d = new DOMParser().parseFromString(v, 'text/html');
    return (d.body.textContent || '').replace(/[\s ]+/g, '') !== '';
  }

  var ICON_APPEND = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="11" x2="13" y2="11"/><line x1="3" y1="16" x2="9" y2="16"/><line x1="17" y1="14" x2="17" y2="22"/><line x1="13" y1="18" x2="21" y2="18"/></svg>';
  var ICON_REPLACE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 014-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 01-4 4H3"/></svg>';

  /**
   * Fenêtre « Que faire du texte existant ? » : deux grands choix (à la suite / remplacer) + Annuler.
   * `done(mode)` est appelé avec 'append' ou 'replace'. Annuler / Échap / clic sur le fond : rien n'est modifié, le panneau de suggestions reste ouvert.
   * « Ajouter à la suite » vient en premier et prend le focus : c'est le choix qui ne détruit rien.
   */
  function askHowToInsert(html, done) {
    function choice(mode, icon, title, hint, primary) {
      var b = U.el('button', { type: 'button', class: 'cvai-choice' + (primary ? ' is-primary' : ''), 'data-mode': mode }, [
        U.el('span', { class: 'cvai-choice-ico', html: icon }),
        U.el('span', { class: 'cvai-choice-txt' }, [U.el('b', { text: U.tr(title) }), U.el('small', { text: U.tr(hint) })]),
      ]);
      b.addEventListener('click', function () { m.close(); done(mode); });
      return b;
    }
    var sample = U.el('div', { class: 'cvai-text' });
    showSuggestion(sample, html);
    var append = choice('append', ICON_APPEND, 'Ajouter à la suite', 'Votre texte est conservé ; la suggestion est placée juste après.', true);
    var replace = choice('replace', ICON_REPLACE, 'Remplacer le texte', 'Votre texte actuel est effacé et remplacé par la suggestion.', false);
    var cancel = button('Annuler', '', function () { m.close(); });
    var m = modal(U.tr('Que faire du texte existant ?'), [
      U.el('p', { text: U.tr('Ce champ contient déjà du texte. Vous pourrez annuler le choix avec le bouton ↶.') }),
      U.el('div', { class: 'cvai-pick' }, [U.el('span', { class: 'cvai-pick-lbl', text: U.tr('Suggestion choisie') }), sample]),
      U.el('div', { class: 'cvai-choices', role: 'group', 'aria-label': U.tr('Que faire du texte existant ?') }, [append, replace]),
    ], [cancel], { focus: append });
    m.dialog.classList.add('cvai-dlg-pick');
    return m;
  }

  /**
   * Panneau de suggestions collé à une zone : carte à bord arrondi avec une POINTE qui désigne le bouton « Suggestions de l'IA ».
   *   place(panel)  insère le panneau dans la page          trigger  bouton pointé
   *   owner         objet qui porte _aiPanel / _aiReload (un seul panneau ouvert par zone)
   * Renvoie { list, close, message(texte, 'warn'|'error'), loading(), caret() }.
   */
  function createPanel(place, trigger, owner, onClose) {
    var list = U.el('div', { class: 'cvai-suggestions', 'aria-live': 'polite' });
    var panel = U.el('div', { class: 'cvai-panel' }, [list]);
    place(panel);
    owner._aiPanel = panel;
    function caret() {
      if (!trigger || !panel.parentNode) { return; }
      var pr = panel.getBoundingClientRect(), tr = trigger.getBoundingClientRect();
      panel.style.setProperty('--caret-x', Math.max(18, Math.min(pr.width - 18, tr.left + tr.width / 2 - pr.left)) + 'px');
    }
    var api = {
      list: list, panel: panel, caret: caret,
      close: function () { panel.remove(); owner._aiPanel = null; owner._aiReload = null; if (onClose) { onClose(); } },
      message: function (text, kind) {
        list.innerHTML = '';
        list.appendChild(U.el('div', { class: 'cvai-note is-' + (kind || 'warn'), role: 'alert' }, [U.el('span', { class: 'cvai-note-ico', html: WARN }), U.el('span', { text: text })]));
        caret();
      },
      loading: function () { list.innerHTML = ''; list.appendChild(U.el('div', { class: 'cvai-loading' }, [U.el('span'), U.el('span'), U.el('span')])); caret(); },
    };
    caret();
    return api;
  }

  /* ───── champs de TEXTE (éditeur riche) ───── */

  /**
   * Description d'un champ de texte : { kind, keyEl(), ctx() } ou null.
   *   keyEl  champ à remplir d'abord (poste, diplôme…) ; null = aucun (le titre du CV est surligné s'il manque tout contexte)
   *   ctx    contexte envoyé à l'IA (poste + employeur, diplôme + établissement)
   */
  function specOf(ta) {
    if (ta._aiSpec) { return ta._aiSpec; }
    var kind = ta.getAttribute('data-ai');
    if (!kind) {                                                    // champs du formulaire d'origine, repérés par leur identité
      if (ta.id === 'inp-profil') { kind = 'profil_resume'; }
      else if (ta.id === 'inp-objectif') { kind = 'objectif_professionnel'; }
      else if (ta.getAttribute('data-key') === 'description' && ta.getAttribute('data-arr') === 'experiences') { kind = 'experience_description'; }
      else if (ta.getAttribute('data-key') === 'description' && ta.getAttribute('data-arr') === 'formations') { kind = 'formation_description'; }
    }
    if (!TEXT_KINDS[kind]) { return null; }
    var item = ta.closest && ta.closest('.dyn-item');
    function inItem(key) { return item ? item.querySelector('[data-key="' + key + '"]') : null; }
    function val(key) { var e = inItem(key); return e ? String(e.value || '').trim() : ''; }
    if (kind === 'experience_description') { return { kind: kind, keyEl: function () { return inItem('poste'); }, ctx: function () { return { poste: val('poste'), entreprise: val('entreprise') }; } }; }
    if (kind === 'formation_description') { return { kind: kind, keyEl: function () { return inItem('diplome'); }, ctx: function () { return { diplome: val('diplome'), etablissement: val('etablissement') }; } }; }
    return { kind: kind, keyEl: function () { return null; }, ctx: function () { return {}; } };
  }

  function suggest(ta) {
    var spec = specOf(ta), wrap = ta._rte && ta._rte.wrap, trigger = ta._aiAction;
    if (!spec || !wrap) { return; }
    if (ta._aiPanel && ta._aiPanel.isConnected) { ta._aiPanel.remove(); ta._aiPanel = null; ta._aiReload = null; return; }       // second clic : referme
    var P = createPanel(function (panel) { wrap.insertBefore(panel, ta._rte.bar); }, trigger, ta);       // entre le texte et la barre d'outils
    ta._aiReload = load;
    if (trigger && trigger._group) { trigger._group.classList.add('is-used'); }                         // ⟳ apparaît dès la première demande
    load();

    function load() {
      var key = spec.keyEl(), keyEmpty = key ? !String(key.value || '').trim() : false;
      var noContext = !key && !hasFacts(Studio.form.collect({ photo: 'mode' }));
      if (keyEmpty || noContext) {                                  // rien à proposer : on le dit, au lieu d'appeler l'IA pour rien
        P.message(WARN_TEXT, 'warn');
        highlight(keyEmpty ? key : U.$('#inp-titre'));
        return;
      }
      P.loading();
      request(spec.kind, spec.ctx()).then(function (items) {
        if (!ta._aiPanel) { return; }                               // fermé entre-temps
        P.list.innerHTML = '';
        items.forEach(function (html) {
          var text = U.el('div', { class: 'cvai-text' });
          showSuggestion(text, html);
          var card = U.el('button', { type: 'button', class: 'cvai-card', title: 'Ajouter cette suggestion' }, [U.el('span', { class: 'cvai-plus', html: PLUS }), text]);
          card.addEventListener('mousedown', function (e) { e.preventDefault(); });  // le champ garde le focus
          card.addEventListener('click', function () { apply(html); });
          P.list.appendChild(card);
        });
        P.caret();
      }).catch(function (e) { if (ta._aiPanel) { P.message(e.message, 'error'); } });
    }

    /** Un clic sur une carte : champ vide → on insère ; champ déjà rempli → on demande « à la suite » ou « remplacer ». */
    function apply(html) {
      if (!hasVisibleText(ta.value)) { insert(html, 'replace', 'Suggestion insérée. Vous pouvez la modifier ou annuler avec ↶.'); return; }
      askHowToInsert(html, function (mode) {
        insert(html, mode, mode === 'append' ? 'Suggestion ajoutée à la suite. Vous pouvez la modifier ou annuler avec ↶.' : 'Texte remplacé par la suggestion. Vous pouvez annuler avec ↶.');
      });
    }

    /** Écrit dans le champ (mode « append » = à la suite du texte existant, « replace » = à sa place) puis referme le panneau. */
    function insert(html, mode, doneText) {
      var current = String(ta.value || '').trim(), next = html;
      if (mode === 'append' && current) {
        var curIsHtml = /<[a-z][\s\S]*>/i.test(current), newIsHtml = /<[a-z][\s\S]*>/i.test(html);
        var asHtml = function (t) { return U.esc(t).replace(/\r?\n/g, '<br>'); };
        next = (curIsHtml || newIsHtml)
          ? (curIsHtml ? current : asHtml(current)) + '<br><br>' + (newIsHtml ? html : asHtml(html))
          : current + '\n\n' + html;
      }
      ta.value = next;                                              // le champ riche suit (hook sur « value »)
      ta.dispatchEvent(new Event('input', { bubbles: true }));
      if (ta._aiPanel === P.panel) { P.close(); }
      U.toast(U.tr(doneText), 'success');
      var ed = ta._rte && ta._rte.editor;                           // le curseur revient dans le texte, prêt à le retoucher
      if (ed && ed.focus) { try { ed.focus({ preventScroll: true }); } catch (e) { ed.focus(); } }
    }
  }

  /** Ajoute le bouton « Suggestions de l'IA » aux champs de texte concernés (y compris ceux créés plus tard). */
  function decorate() {
    if (!enabled() || !Studio.richtext) { return; }
    U.$$('textarea').forEach(function (ta) {
      if (ta._aiAction || !ta._rte || !specOf(ta)) { return; }
      ta._aiAction = Studio.richtext.addAction(ta, {
        label: 'Suggestions de l’IA', icon: SPARKLES, onClick: function () { suggest(ta); },
        secondary: { label: 'Nouvelles suggestions', icon: REFRESH, onClick: function () { if (ta._aiReload) { ta._aiReload(); } else { suggest(ta); } } },
      });
    });
  }

  /* ───── listes de MOTS (compétences, qualités) : puces « + mot » ───── */

  /**
   * Branche « Suggestions de l'IA » sur une liste de mots, à droite du bouton « Ajouter … ».
   *   o.kind     compétences | qualites | interets | logiciels (types de CvAiService::suggest)
   *   o.addBtn   bouton « Ajouter … » existant : il reste à gauche, le groupe IA se place à droite
   *   o.names()  éléments déjà saisis (pour ne pas les re-proposer)       o.add(texte)  ajoute un élément
   *   o.group    clé de studio.sections dont le pli / dépli doit aussi replier la rangée et le panneau
   * @returns {Element|null} la rangée créée
   */
  function suggestList(o) {
    if (!enabled() || !o || !o.addBtn || o.addBtn._aiRow) { return null; }
    var row = U.el('div', { class: 'cvai-listrow' }), owner = {};
    var main = U.el('button', { type: 'button', class: 'cv-rte-action', html: SPARKLES + '<span>Suggestions de l’IA</span>' });
    var sec = U.el('button', { type: 'button', class: 'cv-rte-action cv-rte-action-sec', 'aria-label': 'Nouvelles suggestions', title: 'Nouvelles suggestions', html: REFRESH });
    var group = U.el('div', { class: 'cv-rte-actiongroup' }, [main, sec]);
    main._group = group;
    o.addBtn.parentNode.insertBefore(row, o.addBtn);
    row.appendChild(o.addBtn); row.appendChild(group);
    o.addBtn._aiRow = row;
    U.watchWrap(group, row);                       // téléphone : s'il passe à la ligne, il prend toute la largeur (.is-wrapped)
    if (o.group && Studio.sections && Studio.sections.mount) { Studio.sections.mount(o.group, row, o.addBtn); }     // la rangée suit le pli / dépli de la section

    var P = null;
    function closePanel() { if (P) { P.close(); P = null; } }
    function load() {
      if (!hasFacts(Studio.form.collect({ photo: 'mode' }))) { P.message(WARN_TEXT, 'warn'); highlight(U.$('#inp-titre')); return; }
      P.loading();
      request(o.kind, { deja: o.names() }).then(function (items) {
        if (!P) { return; }
        P.list.innerHTML = '';
        var chips = U.el('div', { class: 'cvai-chips' });
        items.forEach(function (t) {
          var chip = U.el('button', { type: 'button', class: 'cvai-chip', title: U.tr('Ajouter « {0} »', [t]), html: PLUS });
          chip.appendChild(document.createTextNode(' ' + t));
          chip.addEventListener('click', function () { o.add(t); chip.remove(); if (!chips.children.length) { closePanel(); } });
          chips.appendChild(chip);
        });
        P.list.appendChild(chips); P.caret();
      }).catch(function (e) { if (P) { P.message(e.message, 'error'); } });
    }
    function open() {
      if (P) { closePanel(); return; }                               // second clic : referme
      P = createPanel(function (panel) {
        row.parentNode.insertBefore(panel, row);
        if (o.group && Studio.sections && Studio.sections.mount) { Studio.sections.mount(o.group, panel); }
      }, main, owner, function () { if (o.group && Studio.sections && Studio.sections.unmount) { Studio.sections.unmount(o.group, owner._lastPanel); } });
      owner._lastPanel = P.panel;
      group.classList.add('is-used');
      owner._aiReload = load;
      load();
    }
    main.addEventListener('click', open);
    sec.addEventListener('click', function () { if (P) { load(); } else { open(); } });
    return row;
  }

  /** Listes branchées automatiquement : compétences du formulaire d'origine (les rubriques ajoutées s'inscrivent via suggestList). */
  function decorateLists() {
    if (!enabled()) { return; }
    var sect = U.$('#competenceSect');
    var addBtn = sect && sect.closest('.panel') && sect.closest('.panel').querySelector('.btn-add-dyn');
    if (!addBtn || addBtn._aiRow) { return; }
    suggestList({
      kind: 'competences', addBtn: addBtn, group: 'competences',
      names: function () { return U.$$('[data-key="nom"]', sect).map(function (i) { return String(i.value || '').trim(); }).filter(Boolean); },
      add: function (t) {
        if (typeof window.addCompetence !== 'function') { return; }
        window.addCompetence({ nom: t, niveau: '3' });
        Studio.bus.emit('form:changed', { source: 'ai' });
        if (typeof window.updateCvPreview === 'function') { try { window.updateCvPreview(); } catch (e) { /* aperçu : sans effet ici */ } }
      },
    });
  }

  var decorateSoon = U.debounce(function () { decorate(); decorateLists(); }, 200);
  Studio.bus.on('form:changed', decorateSoon);
  Studio.bus.on('richtext:enhanced', decorateSoon);
  decorate(); decorateLists();

  return { enabled: enabled, offerTranslation: offerTranslation, translate: translate, suggest: suggest, suggestList: suggestList };
});
