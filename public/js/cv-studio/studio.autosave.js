/**
 * CV STUDIO — module « autosave » : enregistrement automatique du CV (lot B, DECISIONS.md D-036)
 * ─────────────────────────────────────────────────────────────────────────────
 * Le CV s'enregistre tout seul : plus de bouton « Enregistrer ».
 *   • 1,5 s après la dernière modification (formulaire, modèle, design, sections), si quelque chose a changé ;
 *   • un seul envoi à la fois ; une modification faite pendant l'envoi relance un enregistrement à la fin ;
 *   • en quittant l'onglet (pagehide / onglet masqué) : envoi immédiat (keepalive) ; si des modifications restent, le navigateur prévient.
 * L'enregistrement lui-même est window.saveCV(false, { silent: true }) (cv-editor.php) : mêmes données, mêmes règles serveur
 * (prénom + nom obligatoires, e-mail valide). Aucun contrôle d'abonnement ici : ils ont lieu au téléchargement (studio.download.js).
 *
 * État affiché à côté du nuage de la barre du haut (.cv-tb-center) :
 *   « Enregistrement… » · « Enregistré » · « Ajoutez votre nom et prénom pour enregistrer » · « E-mail à corriger » · « Pas de connexion, nouvel essai… »
 *
 * API (Studio.autosave) : flush() → Promise<boolean> (enregistre maintenant s'il reste des modifications ; true = tout est enregistré)
 *                         state() → 'saved' | 'pending' | 'saving' | 'needs-name' | 'invalid-email' | 'error'
 * Événements écoutés : form:changed, template:changed, design:changed, secopts:changed, history:changed. Émet : autosave:state { state }.
 */
PHCvStudio.define('autosave', function (Studio) {
  'use strict';
  var U = Studio.util;
  var form = Studio.form;
  if (!form || typeof window.saveCV !== 'function') { return {}; }
  var readOnly = !!(Studio.boot && Studio.boot.readOnly) || document.body.classList.contains('cv-readonly');

  var DELAY = 1500, RETRY = 8000;
  var timer = null, saving = null, again = false, current = 'saved';

  var LABELS = {
    saved: 'Enregistré',
    pending: 'Modifications en cours…',
    saving: 'Enregistrement…',
    'needs-name': 'Ajoutez votre nom et prénom pour enregistrer',
    'invalid-email': 'E-mail à corriger pour enregistrer',
    error: 'Pas de connexion, nouvel essai…',
  };

  /* ── affichage de l'état ── */
  var cloud = U.$('.cv-tb-center');
  var label = null;
  if (cloud) {
    label = U.el('span', { class: 'cv-as-label', 'aria-live': 'polite' });
    cloud.appendChild(label);
  }
  function setState(s) {
    current = s;
    if (cloud) {
      ['saving', 'needs-name', 'invalid-email', 'error'].forEach(function (k) { cloud.classList.toggle('as-' + k, s === k); });
      cloud.setAttribute('title', U.tr(LABELS[s] || ''));
    }
    if (label) { label.textContent = U.tr(LABELS[s] || ''); }
    Studio.bus.emit('autosave:state', { state: s });
  }

  function dirty() { return !!(form.isDirty && form.isDirty()); }

  /* ── enregistrement ── */
  function run(opts) {
    if (readOnly) { return Promise.resolve(true); }
    clearTimeout(timer); timer = null;
    if (saving) { again = true; return saving; }
    if (!dirty()) { setState('saved'); return Promise.resolve(true); }
    setState('saving');
    saving = Promise.resolve(window.saveCV(false, { silent: true, keepalive: !!(opts && opts.keepalive) }))
      .catch(function () { return false; })
      .then(function (ok) {
        saving = null;
        if (ok) {
          if (again || dirty()) { again = false; schedule(); setState('pending'); } else { setState('saved'); }
          return true;
        }
        again = false;
        var issue = window.cvSaveIssue || 'error';
        setState(LABELS[issue] ? issue : 'error');
        if (issue === 'error') { timer = setTimeout(run, RETRY); }   // réseau : nouvel essai
        return false;
      });
    return saving;
  }

  function schedule() {
    if (readOnly) { return; }
    clearTimeout(timer);
    timer = setTimeout(run, DELAY);
    if (!saving && current !== 'needs-name' && current !== 'invalid-email') { setState('pending'); }
  }

  ['form:changed', 'template:changed', 'design:changed', 'secopts:changed', 'history:changed'].forEach(function (ev) {
    Studio.bus.on(ev, function () { if (dirty()) { schedule(); } });
  });
  // Filet de sécurité : certaines saisies de l'éditeur d'origine ne passent pas par le bus.
  document.addEventListener('input', function (e) {
    if (e.target && e.target.closest && e.target.closest('.cv-form-col')) { schedule(); }
  }, true);
  document.addEventListener('change', function (e) {
    if (e.target && e.target.closest && e.target.closest('.cv-form-col')) { schedule(); }
  }, true);

  /* ── départ de la page ── */
  function leaving() { if (dirty() && !saving) { run({ keepalive: true }); } }
  window.addEventListener('pagehide', leaving);
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') { leaving(); } });
  window.addEventListener('beforeunload', function (e) {
    if (readOnly || (!dirty() && !saving)) { return; }
    leaving();
    e.preventDefault(); e.returnValue = '';   // le navigateur demande confirmation : des modifications sont encore en route
  });

  setState('saved');

  return {
    flush: function () { return run(); },
    state: function () { return current; },
  };
});
