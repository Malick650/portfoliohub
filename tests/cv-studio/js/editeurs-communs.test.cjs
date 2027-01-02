// D-148 : flèches des modèles et passage à la ligne, communs au CV, à la lettre et au portfolio
'use strict';
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom');
const R = path.join(__dirname, '../../..'), lire = f => fs.readFileSync(path.join(R, f), 'utf8');
let ko = 0; const ok = (n, v) => { console.log((v ? '  ✔ ' : '  ✘ ') + n); if (!v) { ko++; } };
const dom = new JSDOM('<div id="f"><div id="l"><button id="m" role="option">A</button></div></div><div id="b"><i></i><span id="x"><button>IA</button></span></div>', { runScripts: 'outside-only', pretendToBeVisual: true });
const w = dom.window, d = w.document;
w.eval(lire('public/js/ph-choix.js')); w.eval(lire('public/js/ph-editeurs.js'));
const l = d.getElementById('l'); let large = 1000, deplace = 0, ferme = 0;
Object.defineProperty(l, 'clientWidth', { get: () => 300 }); Object.defineProperty(l, 'scrollWidth', { get: () => large });
l.scrollBy = o => { l.scrollLeft += o.left; deplace++; l.dispatchEvent(new w.Event('scroll')); };
w.phFermerAuChoix(d.getElementById('f'), () => { ferme++; });
const api = w.PHEditeurs.defiler(l), [av, ap] = d.querySelectorAll('.ph-defile-b');
ok('au début : flèche gauche inactive, droite active', av.disabled && !ap.disabled);
ap.click();
(async () => {
  await new Promise(r => setTimeout(r, 20));
  ok('la flèche fait avancer la rangée', deplace === 1 && l.scrollLeft > 0 && !av.disabled);
  ok('la flèche ne ferme pas la fenêtre', ferme === 0);
  d.getElementById('m').click(); await new Promise(r => setTimeout(r, 20));
  ok('choisir un modèle la ferme', ferme === 1);
  large = 300; api.maj(); ok('tout est visible : pas de flèches', d.querySelector('.ph-defile').classList.contains('is-court'));
  ok('une seule installation par rangée', w.PHEditeurs.defiler(l) === api && d.querySelectorAll('.ph-defile-b').length === 2);
  const x = d.getElementById('x'), b = d.getElementById('b'); Object.defineProperty(x, 'offsetTop', { get: () => 40 });
  w.PHEditeurs.passage(x, b); await new Promise(r => setTimeout(r, 60));
  ok('bouton passé à la ligne : classe is-wrapped', x.classList.contains('is-wrapped'));
  for (const [n, f] of [['CV', 'public/js/cv-studio/studio.toolbar.js'], ['lettre', 'public/js/letter/letter-editor.js'], ['portfolio', 'public/js/portfolio-editor-studio.js']]) { ok(n + ' : mêmes flèches', lire(f).includes('PHEditeurs.defiler(')); }
  for (const f of ['public/js/letter/letter-editor.js', 'public/js/ph-portfolio-texte.js']) { ok(f + ' : « Suggestions de l’IA » sur toute la largeur', lire(f).includes('PHEditeurs.passage(')); }
  const bl = d.createElement('button'), mo = d.createElement('b'); w.PHEditeurs.langue(bl, mo, 'pt', 'Langue de ce CV');
  ok('langue du document écrite en entier', mo.textContent === 'Portugais' && bl.title.startsWith('Langue de ce CV : Portugais'));
  console.log(ko ? ko + ' échec(s)' : 'OK'); process.exit(ko ? 1 : 0);
})();
