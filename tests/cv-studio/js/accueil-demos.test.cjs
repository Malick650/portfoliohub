/**
 * Texte à côté des démonstrations : remplit la hauteur du cadre (public/js/accueil-demos.js, D-105).
 * Lancer : node tests/cv-studio/js/accueil-demos.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const src = fs.readFileSync(path.resolve(__dirname, '../../../public/js/accueil-demos.js'), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
// Mise en page simulée : la hauteur du texte grandit avec le carré de la taille, le mot le plus long avec la taille.
const page = (largeur, cadre, k, mot) => {
  const w = new JSDOM('<body><div><div class="mq-ecran"><div class="dm-ecran" data-w="1440" data-h="800"><iframe></iframe></div></div><p class="mq-dit">texte</p></div></body>', { runScripts: 'outside-only' }).window, d = w.document, p = d.querySelector('.mq-dit');
  w.innerWidth = largeur; const T = () => parseFloat(p.style.fontSize) || 20;
  Object.defineProperty(d.querySelector('.mq-ecran'), 'offsetHeight', { value: cadre });
  Object.defineProperty(p, 'offsetHeight', { get: () => k * T() * T() }); Object.defineProperty(p, 'clientWidth', { value: 280 }); Object.defineProperty(p, 'scrollWidth', { get: () => Math.max(280, mot * T()) });
  w.eval(src); if (d.readyState === 'loading') { d.dispatchEvent(new w.Event('DOMContentLoaded')); }
  return { w, p, T };
};
{
  const { p, T } = page(1366, 500, 0.5, 5);
  t('ordinateur : le texte remplit la hauteur sans la dépasser', p.offsetHeight <= 500 && p.offsetHeight > 480 && T() > 30);
  t('un mot long limite la taille : rien ne sort de la colonne', (() => { const x = page(1366, 500, 0.5, 11); return x.p.scrollWidth <= 280 && x.T() > 24; })());
  t('cadre très haut : taille limitée', page(1920, 5000, 0.5, 1).T() <= 46);
  t('téléphone et tablette : taille de la feuille de style', page(820, 500, 0.5, 5).p.style.fontSize === '');
}
console.log(`\n${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
