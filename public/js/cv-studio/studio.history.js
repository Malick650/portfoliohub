/**
 * CV STUDIO — module « history » : annuler / refaire
 * ─────────────────────────────────────────────────────────────────────────────
 * Garde une pile d'états du CV (contenu du formulaire + modèle + réglages de design). Un état est ajouté
 * après une courte pause de saisie (pas à chaque lettre) et seulement s'il diffère du précédent.
 *
 *   annuler  → restaure l'état précédent via Studio.form.restore() et Studio.design.replace()
 *   refaire  → rejoue l'état suivant (la pile « refaire » est vidée dès qu'une nouvelle modification est faite)
 *
 * Raccourcis : Ctrl/Cmd+Z, Ctrl/Cmd+Y, Ctrl/Cmd+Maj+Z — uniquement hors d'un champ de saisie (un champ a déjà
 * son propre annuler/refaire natif, qu'on ne remplace pas).
 *
 * API (Studio.history) : undo()  redo()  canUndo()  canRedo()  reset()
 * Émet : history:changed
 */
PHCvStudio.define('history', function (Studio) {
  'use strict';
  var U = Studio.util;
  var LIMIT = 100;

  var stack = [];        // états, du plus ancien au plus récent
  var index = -1;        // état courant
  var traduit = false;   // le prochain état vient d'une traduction
  var applying = false;  // vrai pendant une restauration : on ne l'enregistre pas comme une modification

  function capture() {
    return { form: Studio.form.snapshot(), design: Studio.design.get() };
  }

  function sameAs(entry, other) { return U.equal(entry.form, other.form) && U.equal(entry.design, other.design); }

  function notify() { Studio.bus.emit('history:changed', { canUndo: api.canUndo(), canRedo: api.canRedo() }); }

  /** Enregistre l'état courant s'il a changé. */
  function record() {
    if (applying || index < 0) { return; }
    var now = capture();
    if (sameAs(stack[index], now)) { return; }
    // Langue puis traduction du texte : une seule étape, un seul « Annuler » remet le CV dans sa langue d'origine (D-133)
    if (traduit && index > 0 && index === stack.length - 1 && stack[index].design.lang !== stack[index - 1].design.lang && U.equal(stack[index].form, stack[index - 1].form)) {
      traduit = false; stack[index] = now; notify(); return;
    }
    traduit = false;
    stack = stack.slice(0, index + 1);   // une nouvelle modification efface le « refaire »
    stack.push(now);
    if (stack.length > LIMIT) { stack.shift(); }
    index = stack.length - 1;
    notify();
  }
  var recordSoon = U.debounce(record, 500);

  function go(target) {
    if (target < 0 || target >= stack.length) { return; }
    var entry = stack[target];
    applying = true;
    try {
      Studio.design.replace(entry.design, true);
      Studio.form.restore(entry.form);
      index = target;
    } finally {
      // on libère le verrou après les événements différés déclenchés par la restauration
      setTimeout(function () { applying = false; }, 200);
    }
    if (Studio.preview) { Studio.preview.refresh(0); }
    notify();
  }

  var api = {
    undo: function () { recordSoon.cancel(); record(); go(index - 1); },
    redo: function () { go(index + 1); },
    canUndo: function () { return index > 0; },
    canRedo: function () { return index >= 0 && index < stack.length - 1; },
    /** Repart d'un historique vide (après un enregistrement par exemple). */
    reset: function () { stack = [capture()]; index = 0; notify(); },
  };

  Studio.bus.on('form:changed', function (d) { if (d && d.source === 'translate') { traduit = true; } if (!(d && d.source === 'restore')) { recordSoon(); } });
  Studio.bus.on('design:changed', function () { recordSoon(); });
  Studio.bus.on('template:changed', function () { recordSoon(); });

  document.addEventListener('keydown', function (e) {
    if (!(e.ctrlKey || e.metaKey)) { return; }
    var t = e.target;
    if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) { return; }
    var k = String(e.key).toLowerCase();
    if (k === 'z' && !e.shiftKey) { e.preventDefault(); api.undo(); }
    else if (k === 'y' || (k === 'z' && e.shiftKey)) { e.preventDefault(); api.redo(); }
  });

  // État de départ : une fois le formulaire entièrement initialisé.
  setTimeout(function () { stack = [capture()]; index = 0; notify(); }, 900);

  return api;
});
