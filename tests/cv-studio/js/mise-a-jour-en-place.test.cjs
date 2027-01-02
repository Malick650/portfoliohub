'use strict';
/* D-131 : une liste rafraîchie ne clignote plus. Seul ce qui change est touché (app/Support/Legacy/ph_live.js). */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const js = fs.readFileSync(path.resolve(__dirname, '../../../app/Support/Legacy/ph_live.js'), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
const carte = (id, nom) => `<article data-cv-id="${id}"><iframe data-src="/cv/${id}"></iframe><img src="/a${id}.jpg"><h3>${nom}</h3></article>`;
const page = (l) => `<html><head><title>x</title></head><body><section data-live="liste"><p>${l.length} CV</p>${l.map((x) => carte(...x)).join('')}</section></body></html>`;
(async () => {
  const dom = new JSDOM(page([[1, 'A'], [2, 'B'], [3, 'C']]), { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://x.test/utilisateur/cv' }), w = dom.window, d = w.document;
  let html = '';
  w.fetch = () => Promise.resolve({ ok: true, status: 200, url: w.location.href, redirected: false, headers: { get: () => 'text/html' }, text: () => Promise.resolve(html), json: () => Promise.resolve({}) });
  w.scrollTo = () => {};
  w.eval(js); if (d.readyState === 'loading') { d.dispatchEvent(new w.Event('DOMContentLoaded')); }
  let evts = 0; d.addEventListener('live:updated', () => evts++);
  const un = d.querySelector('[data-cv-id="1"]'), trois = d.querySelector('[data-cv-id="3"]'), cadre = trois.querySelector('iframe');
  cadre.setAttribute('src', '/cv/3'); cadre.style.transform = 'scale(.3)';   // vignette déjà chargée par la page
  let retires = 0; new w.MutationObserver((l) => l.forEach((m) => { retires += m.removedNodes.length; })).observe(d.querySelector('[data-live]'), { childList: true, subtree: true });
  html = page([[1, 'A'], [3, 'C']]);
  await w.PH_LIVE.refresh(); await new Promise((r) => setTimeout(r, 20));
  t('carte supprimée : elle seule s\'en va', !d.querySelector('[data-cv-id="2"]') && retires === 1);
  t('les autres cartes sont les mêmes éléments : rien n\'est redessiné', d.querySelector('[data-cv-id="1"]') === un && d.querySelector('[data-cv-id="3"]') === trois);
  t('vignette déjà chargée : ni rechargée ni redimensionnée', trois.querySelector('iframe') === cadre && cadre.getAttribute('src') === '/cv/3' && /scale\(0?\.3\)/.test(cadre.style.transform));
  t('le compteur est à jour', d.querySelector('p').textContent === '2 CV' && evts === 1);
  await w.PH_LIVE.refresh(); t('rien de nouveau : la page n\'est pas touchée', evts === 1);
  html = page([[4, 'D'], [1, 'A2'], [3, 'C']]); await w.PH_LIVE.refresh();
  t('nouvelle carte placée en tête, nom changé sur place', d.querySelectorAll('article')[0].getAttribute('data-cv-id') === '4' && un.querySelector('h3').textContent === 'A2' && d.querySelector('[data-cv-id="1"]') === un);
  const remettre = w.phOter(un); html = page([[4, 'D'], [1, 'A2'], [3, 'C2']]); await w.PH_LIVE.refresh();
  t('suppression en cours : la carte reste cachée pendant un rafraîchissement', un.style.display === 'none');
  remettre(); t('refus du serveur : elle revient', un.style.display === '');
  console.log(`\n${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
