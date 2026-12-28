/**
 * Liens publics en direct : l'auteur change la photo ou le modèle, la page ouverte chez un visiteur suit sans rechargement
 * (app/Support/Legacy/ph_live.js, D-120). Lancer : node tests/cv-studio/js/lien-public-direct.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const js = fs.readFileSync(path.resolve(__dirname, '../../../app/Support/Legacy/ph_live.js'), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
const page = (corps) => `<html><head><title>Awa</title></head><body>${corps}</body></html>`;

(async () => {
  const dom = new JSDOM(page('<main><img src="/a.jpg"><h1>Awa</h1></main>'), { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://exemple.test/portfolio/awa' }), w = dom.window, d = w.document;
  let version = { success: true, v: '1', m: 'mack', blocked: false }, html = page('<main><img src="/a.jpg"><h1>Awa</h1></main>');
  w.fetch = (u) => Promise.resolve(String(u).includes('/api/live/version') ? { ok: true, json: () => Promise.resolve(version) } : { ok: true, status: 200, text: () => Promise.resolve(html) });
  Object.defineProperty(d, 'hidden', { value: false }); w.scrollTo = () => {};
  w.eval(js); if (d.readyState === 'loading') { d.dispatchEvent(new w.Event('DOMContentLoaded')); }
  const photo = d.querySelector('img'), relais = () => d.querySelector('iframe[data-ph-relais]');
  await attendre(300);
  version = { ...version, v: '2' }; html = page('<main><img src="/b.jpg"><h1>Awa K.</h1></main>');
  w.dispatchEvent(new w.Event('focus')); await attendre(500);
  t('nouvelle photo et nouveau texte : mis à jour sur place', photo.getAttribute('src') === '/b.jpg' && d.querySelector('h1').textContent === 'Awa K.' && !relais());
  version = { ...version, v: '3', m: 'solo' };
  w.dispatchEvent(new w.Event('focus')); await attendre(500);
  t('nouveau modèle : page entière préparée derrière, invisible, adresse inchangée', !!relais() && relais().getAttribute('src') === '/portfolio/awa?direct=1' && relais().style.opacity === '0' && w.location.href === 'https://exemple.test/portfolio/awa');
  t('l\'ancienne page reste affichée tant que la nouvelle n\'est pas prête', !!d.querySelector('h1'));
  t('jamais de rechargement de la page dans la surveillance des liens publics', !js.slice(js.indexOf('function initDoc'), js.indexOf('function swap')).includes('location.reload'));
  console.log(`\n${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
