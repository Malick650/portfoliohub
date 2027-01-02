/**
 * Aperçus non payés (D-149) : quand on quitte la fenêtre, change d'onglet ou appuie sur une touche de capture, d'impression ou
 * d'enregistrement, l'éditeur demande à ses aperçus de se masquer. Seul un aperçu portant le filigrane obéit (App\Support\Filigrane::garde) ;
 * un document payé ne change jamais.
 */
(function (w, d) {
  'use strict';
  if (w.phApercuGarde) { return; }
  var vue = false, cache = false, touche = 0;
  function diffuser(oui) {
    [].forEach.call(d.querySelectorAll('iframe'), function (f) {
      try { f.contentWindow.postMessage({ type: 'ph-masque', oui: oui }, '*'); } catch (e) { /* cadre pas encore prêt */ }
    });
  }
  function etat() {
    var ici = !d.hidden && (!d.hasFocus || d.hasFocus());
    if (ici) { vue = true; }
    // « vue » : certains navigateurs intégrés n'annoncent jamais le focus ; on ne masque alors rien
    var oui = d.hidden || (vue && !ici) || Date.now() < touche;
    if (oui || cache) { diffuser(oui); }      // répété tant que c'est masqué : un nouvel aperçu a pu arriver entre-temps
    cache = oui;
  }
  function clavier(e) {
    var k = String(e.key || '').toLowerCase();
    if (k === 'printscreen' || ((e.ctrlKey || e.metaKey) && /^[ps]$/.test(k)) || (e.metaKey && e.shiftKey && /^[345]$/.test(k))) { touche = Date.now() + 1500; etat(); }
  }
  w.phApercuGarde = { etat: etat };
  w.addEventListener('blur', function () { setTimeout(etat, 0); });
  w.addEventListener('focus', etat);
  w.addEventListener('beforeprint', function () { diffuser(true); cache = true; });
  d.addEventListener('visibilitychange', etat);
  d.addEventListener('keydown', clavier, true);
  d.addEventListener('keyup', clavier, true);
  setInterval(etat, 300);
})(window, document);
