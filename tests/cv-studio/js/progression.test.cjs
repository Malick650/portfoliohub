/* Suivi de l'extraction du portfolio et de la lettre. */
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom'), { webcrypto } = require('crypto');
const src = fs.readFileSync(path.join(__dirname, '../../../public/js/ph-progression.js'), 'utf8');
let ok = 0, ko = 0; const t = (c, m) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + m); };
(async () => {
  const w = new JSDOM('<div id="z"></div>', { runScripts: 'dangerously', url: 'https://exemple.test/' }).window, z = w.document.getElementById('z');
  Object.defineProperty(w, 'crypto', { value: webcrypto }); w.Element.prototype.scrollIntoView = () => {};
  let adresse = ''; w.fetch = async u => { adresse = u; return { ok: true, json: async () => ({ stage: 'analysing', pct: 60, label: '<b>Analyse</b>' }) }; };
  w.eval(src);
  let s = w.PHProgression.ouvrir(z, { titre: 'Analyse' });
  t(/^[0-9a-f]{24}$/.test(s.id) && z.querySelectorAll('.cvip-step').length === 4, 'panneau ouvert, quatre étapes, identifiant au hasard');
  s.suivre(); await new Promise(r => setTimeout(r, 1200));
  t(adresse.endsWith('id=' + s.id) && z.querySelector('.cvip-pct').textContent === '60 %', 'étape réelle lue sur le serveur');
  t(!z.querySelector('.cvip-msg b'), 'message affiché en texte, jamais en HTML');
  s.avancer(20); t(z.querySelector('.cvip-pct').textContent === '60 %', 'ne recule jamais');
  s.fermer(); t(!z.querySelector('.cvip'), 'erreur : le panneau disparaît');
  s = w.PHProgression.ouvrir(z, { titre: 'A' }); s.fin('Fait'); t(z.querySelectorAll('[data-state=done]').length === 4, 'fin : tout est coché');
  console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
