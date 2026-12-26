/* Volets côte à côte de l'administration : défilement indépendant (D-077). */
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom');
const src = fs.readFileSync(path.join(__dirname, '../../../public/js/ph-volets.js'), 'utf8');
let ok = 0, ko = 0; const t = (c, m) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + m); };
function page(largeur, haut, enfants, visible = true) {
  const d = new JSDOM('<body><div class="content"><div class="settings-grid">' + '<div>x</div>'.repeat(enfants) + '</div></div></body>', { runScripts: 'outside-only' }), w = d.window;
  w.innerWidth = largeur; w.innerHeight = 900;
  const g = w.document.querySelector('.settings-grid');
  g.getBoundingClientRect = () => ({ top: haut }); Object.defineProperty(g, 'offsetParent', { get: () => visible ? w.document.body : null });
  w.eval(src); return g;
}
let g = page(1366, 200, 2);
t(g.classList.contains('ph-volets') && g.style.getPropertyValue('--ph-volets-h') === '680px', 'ordinateur : hauteur calée sur le bas de l\'écran');
t(!page(390, 200, 2).classList.contains('ph-volets'), 'téléphone : la page défile normalement');
t(!page(1366, 200, 1).classList.contains('ph-volets'), 'un seul volet : inchangé');
t(!page(1366, 700, 2).classList.contains('ph-volets'), 'place trop faible : la page défile normalement');
t(!page(1366, 200, 2, false).classList.contains('ph-volets'), 'onglet fermé : ignoré');
console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
