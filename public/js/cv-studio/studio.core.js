/**
 * CV STUDIO — socle commun
 * ─────────────────────────────────────────────────────────────────────────────
 * Rôle : créer l'espace de noms unique `window.PHCvStudio`, fournir un petit bus d'événements et des
 * utilitaires, et offrir `Studio.define(nom, fabrique)` pour enregistrer les modules.
 *
 * Architecture (voir docs/CV_STUDIO.md) — les modules se chargent dans cet ordre :
 *   core      socle (ce fichier)
 *   form      « pont » avec le formulaire existant (SEUL module qui connaît ses détails internes)
 *   design    état des réglages de design (police, couleurs, espacements…)
 *   preview   aperçu en direct (vrai rendu du modèle) + clic vers le formulaire
 *   sections  accordéon du formulaire + focus d'une section
 *   history   annuler / refaire
 *   richtext  champs de texte enrichi (gras, listes, liens, alignement…)
 *   toolbar   barre d'outils sous l'aperçu (Modèles, Police, Espacement, Mise en page, Couleurs)
 *   topbar    barre du haut (renommer, dupliquer, langue, partager, télécharger…)
 *
 * Événements émis sur le bus (Studio.bus) :
 *   form:changed       le contenu du formulaire a changé (saisie, ajout/suppression d'un élément)
 *   form:saved         le formulaire vient d'être marqué « enregistré » (l'état « modifications non enregistrées » disparaît)
 *   template:changed   un autre modèle a été choisi
 *   design:changed     un réglage de design a changé
 *   preview:rendered   l'aperçu vient d'être mis à jour
 *   section:focus      l'utilisateur a cliqué une section dans l'aperçu ({ section })
 *   history:changed    l'historique annuler/refaire a changé
 *
 * Aucune dépendance externe. Code volontairement en ES5 (compatible avec tous les navigateurs de l'hébergement).
 */
(function (win, doc) {
  'use strict';

  if (win.PHCvStudio) { return; }

  var Studio = win.PHCvStudio = {
    version: '1.0.0',
    /** Données fournies par le serveur (App\Support\Cv\CvStudioBoot). */
    boot: win.CV_STUDIO_BOOT || {},
    /** Modules enregistrés : nom → API publique. */
    modules: {},
    util: {},
  };

  /* ───────────────────────────── bus d'événements ───────────────────────────── */
  var listeners = {};
  Studio.bus = {
    /** S'abonne à un événement. Renvoie une fonction de désabonnement. */
    on: function (evt, fn) {
      (listeners[evt] = listeners[evt] || []).push(fn);
      return function () { Studio.bus.off(evt, fn); };
    },
    off: function (evt, fn) {
      listeners[evt] = (listeners[evt] || []).filter(function (f) { return f !== fn; });
    },
    /** Émet un événement ; l'erreur d'un abonné n'empêche jamais les autres de s'exécuter. */
    emit: function (evt, data) {
      (listeners[evt] || []).slice().forEach(function (fn) {
        try { fn(data); } catch (e) { if (win.console) { console.error('[CvStudio] abonné « ' + evt + ' » :', e); } }
      });
    },
  };

  /* ─────────────────────────────── utilitaires ─────────────────────────────── */
  var U = Studio.util;

  /** Retarde l'appel de fn jusqu'à `ms` ms après la dernière sollicitation. */
  U.debounce = function (fn, ms) {
    var t;
    var wrapped = function () {
      var ctx = this, args = arguments;
      clearTimeout(t);
      t = setTimeout(function () { fn.apply(ctx, args); }, ms);
    };
    wrapped.cancel = function () { clearTimeout(t); };
    return wrapped;
  };

  /**
   * Pose la classe `is-wrapped` sur `el` quand il n'est plus sur la PREMIÈRE ligne de son conteneur flex-wrap (il est passé à la ligne) :
   * le CSS peut alors l'étirer sur toute la largeur (téléphone). La mesure se fait classe retirée (étiré, il ne « tiendrait » jamais
   * sur la ligne du dessus). Suit la taille du conteneur.
   * @param {Element} el         l'élément surveillé
   * @param {Element} container  le conteneur dont la largeur change
   * @returns {function} à rappeler quand le contenu de `el` change (bouton ajouté, ⟳ qui apparaît)
   */
  U.watchWrap = function (el, container) {
    var raf = 0;
    function check() {
      var first = container.firstElementChild;
      if (!first || first === el || !el.firstChild) { el.classList.remove('is-wrapped'); return; }
      el.classList.remove('is-wrapped');
      el.classList.toggle('is-wrapped', el.offsetTop > first.offsetTop + 4);
    }
    function later() { cancelAnimationFrame(raf); raf = requestAnimationFrame(check); }
    if (typeof win.ResizeObserver === 'function') { new win.ResizeObserver(later).observe(container); }
    else { win.addEventListener('resize', later); }
    later();
    return later;
  };

  /** Échappement HTML (texte → HTML sûr). */
  U.esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  /** Copie profonde d'une donnée JSON. */
  U.clone = function (v) { return v === undefined ? undefined : JSON.parse(JSON.stringify(v)); };

  /** Égalité profonde de deux données JSON (ordre des clés ignoré). */
  U.equal = function (a, b) { return stable(a) === stable(b); };
  function stable(v) {
    if (v === null || typeof v !== 'object') { return JSON.stringify(v); }
    if (Array.isArray(v)) { return '[' + v.map(stable).join(',') + ']'; }
    return '{' + Object.keys(v).sort().map(function (k) { return JSON.stringify(k) + ':' + stable(v[k]); }).join(',') + '}';
  }

  U.$ = function (sel, root) { return (root || doc).querySelector(sel); };
  U.$$ = function (sel, root) { return Array.prototype.slice.call((root || doc).querySelectorAll(sel)); };

  /** Crée un élément : U.el('div', { class: 'x', onclick: fn }, [enfants]). */
  U.el = function (tag, attrs, children) {
    var node = doc.createElement(tag);
    Object.keys(attrs || {}).forEach(function (k) {
      var v = attrs[k];
      if (v == null || v === false) { return; }
      if (k === 'class') { node.className = v; }
      else if (k === 'html') { node.innerHTML = v; }
      else if (k === 'text') { node.textContent = v; }
      else if (k.slice(0, 2) === 'on' && typeof v === 'function') { node.addEventListener(k.slice(2), v); }
      else { node.setAttribute(k, v === true ? '' : v); }
    });
    [].concat(children || []).forEach(function (c) {
      if (c == null) { return; }
      node.appendChild(typeof c === 'string' ? doc.createTextNode(c) : c);
    });
    return node;
  };

  /**
   * Texte d'interface avec valeurs : U.tr('Après « {0} »', [titre]).
   * Le gabarit est écrit en français ; s'il a une traduction (module « i18n », config/cv_studio_ui.php) elle est utilisée, puis les
   * {0} {1}… sont remplacés. À utiliser pour tout texte COMPOSÉ à l'exécution (les textes entiers, eux, sont traduits tout seuls par
   * l'observateur du DOM). Sans module « i18n » : le français.
   */
  U.tr = function (fr, args) {
    var i18n = win.PHCvStudio && win.PHCvStudio.i18n;
    var t = i18n && typeof i18n.t === 'function' ? i18n.t(fr) : fr;
    return args ? String(t).replace(/\{(\d+)\}/g, function (m, n) { return args[n] !== undefined ? String(args[n]) : m; }) : t;
  };

  /** Notification à l'utilisateur : réutilise showToast() de la page, sinon console. */
  U.toast = function (message, type) {
    if (typeof win.showToast === 'function') { win.showToast(message, type || 'success'); }
    else if (win.console) { console.log('[CvStudio] ' + message); }
  };

  /** Requête JSON vers l'API (jeton CSRF Laravel inclus). Renvoie une promesse de l'objet JSON. */
  U.postJson = function (url, body, opts) {
    var meta = doc.querySelector('meta[name="csrf-token"]');
    var headers = { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (meta) { headers['X-CSRF-TOKEN'] = meta.getAttribute('content'); }
    return fetch(url, { method: 'POST', headers: headers, credentials: 'same-origin', body: JSON.stringify(body), signal: opts && opts.signal })
      .then(function (r) {
        var status = r.status;
        return r.json().then(function (j) {
          // Le code HTTP sert aux messages d'erreur précis (429 trop de demandes, 419 session expirée…) ; non énumérable : invisible à JSON.stringify.
          if (j && typeof j === 'object') { try { Object.defineProperty(j, '__status', { value: status }); } catch (e) { /* objet gelé : ignoré */ } }
          return j;
        });
      });
  };

  /** Exécute fn quand le DOM est prêt. */
  U.ready = function (fn) {
    if (doc.readyState === 'loading') { doc.addEventListener('DOMContentLoaded', fn); } else { fn(); }
  };

  /* ───────────────────────── enregistrement des modules ───────────────────────── */
  /**
   * Studio.define('nom', function (Studio) { return { …API publique… }; })
   * La fabrique est exécutée dès que le DOM est prêt ; son résultat est exposé dans Studio.modules.nom
   * ET comme raccourci Studio.nom.
   */
  Studio.define = function (name, factory) {
    U.ready(function () {
      try {
        var api = factory(Studio) || {};
        Studio.modules[name] = api;
        Studio[name] = api;
      } catch (e) {
        if (win.console) { console.error('[CvStudio] module « ' + name + ' » : échec au démarrage', e); }
      }
    });
  };
}(window, document));
