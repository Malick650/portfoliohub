// D-149 : garde du filigrane dans l'aperçu non payé, et ordre de masquage donné par l'éditeur
'use strict';
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom');
const R = path.join(__dirname, '../../..'), lire = f => fs.readFileSync(path.join(R, f), 'utf8');
let ko = 0; const ok = (n, v) => { console.log((v ? '  ✔ ' : '  ✘ ') + n); if (!v) { ko++; } };
const dodo = ms => new Promise(r => setTimeout(r, ms));
const garde = lire('app/Support/Filigrane.php').split("<<<'JS'\n")[1].split('\nJS)')[0].replace('__CLASSE__', 'fx');
const dom = new JSDOM('<body><p>Awa</p><input id="i"><div class="fx" style="display:block;visibility:visible;opacity:1;background-image:url(data:image/svg+xml;base64,AA)"></div></body>', { runScripts: 'outside-only', pretendToBeVisual: true });
const w = dom.window, d = w.document, r = d.documentElement;
w.eval(garde);
const annule = (n, c = d.body) => { const e = new w.Event(n, { bubbles: true, cancelable: true }); c.dispatchEvent(e); return e.defaultPrevented; };
const touche = o => { const e = new w.KeyboardEvent('keydown', Object.assign({ bubbles: true, cancelable: true }, o)); d.body.dispatchEvent(e); return e.defaultPrevented; };
(async () => {
  d.querySelector('.fx').remove(); await dodo(30);
  ok('filigrane retiré : remis aussitôt', !!d.querySelector('.fx'));
  d.querySelector('.fx').style.display = 'none'; await dodo(900);
  ok('filigrane caché : remis', d.querySelectorAll('.fx').length === 1 && d.querySelector('.fx').style.display === 'block');
  ok('copie, clic droit, sélection et glisser bloqués', ['copy', 'contextmenu', 'selectstart', 'dragstart'].every(n => annule(n)));
  ok('un champ de saisie reste utilisable', !annule('copy', d.getElementById('i')));
  ok('touche de capture : page masquée', touche({ key: 'PrintScreen' }) && /blur/.test(r.style.filter));
  ok('impression et enregistrement bloqués', touche({ key: 'p', ctrlKey: true }) && touche({ key: 's', ctrlKey: true }) && !touche({ key: 'a' }));
  await dodo(1600); ok('la page revient ensuite', !r.style.filter);
  w.dispatchEvent(new w.Event('blur')); ok('fenêtre quittée : page masquée', /blur/.test(r.style.filter));
  w.dispatchEvent(new w.Event('focus')); ok('retour : page visible', !r.style.filter);

  const e = new JSDOM('<body><iframe id="f"></iframe></body>', { runScripts: 'outside-only', pretendToBeVisual: true }), x = e.window, y = x.document;
  let focus = true; y.hasFocus = () => focus; const recu = [];
  Object.defineProperty(y.getElementById('f'), 'contentWindow', { value: { postMessage: m => recu.push(m) } });
  x.eval(lire('public/js/ph-apercu-garde.js')); x.phApercuGarde.etat();
  ok('éditeur actif : aucun ordre', recu.length === 0);
  focus = false; x.phApercuGarde.etat(); ok('éditeur quitté : aperçus masqués', recu.length && recu[recu.length - 1].oui === true && recu[0].type === 'ph-masque');
  focus = true; x.phApercuGarde.etat(); ok('retour : aperçus visibles', recu[recu.length - 1].oui === false);
  console.log(ko ? ko + ' échec(s)' : 'OK'); process.exit(ko ? 1 : 0);
})();
