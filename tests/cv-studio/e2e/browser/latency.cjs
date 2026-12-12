// Mesure de latence de l'aperçu en direct (vrai Chrome, vrais modèles PHP) :
//   • écho immédiat (texte tapé visible avant la réponse du serveur) ;
//   • mise à jour en place (rendu serveur appliqué sans recharger le document) ;
//   • rechargement complet (changement de modèle) avec des polices Google LENTES (700 ms simulées), pour comparaison.
// Usage : node tests/cv-studio/e2e/browser/server.cjs &  puis  cp latency.cjs /tmp/pt/ && cd /tmp/pt && node latency.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const sleep = ms => new Promise(r => setTimeout(r, ms));
const FONT_DELAY = +(process.env.FONT_DELAY || 700);
(async () => {
  const b = await puppeteer.launch({ args: [...chromium.args], executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); await p.setViewport({ width: 1440, height: 900 });
  await p.setRequestInterception(true);
  let fontReq = 0;
  p.on('request', r => {
    if (/fonts\.(googleapis|gstatic)\.com/.test(r.url())) { fontReq++; setTimeout(() => r.respond({ status: 200, contentType: 'text/css', body: '' }).catch(() => {}), FONT_DELAY); }
    else r.continue().catch(() => {});
  });
  const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(3500);
  const front = async () => await (await p.$('.cv-live-frame.is-front')).contentFrame();
  const R = {}; let ok = 0, ko = 0;
  const check = (n, c) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + n); };

  // ── frappe dans « Nom » : temps jusqu'à l'écho, puis jusqu'au rendu serveur confirmé
  await p.evaluate(() => { document.getElementById('inp-nom').value = 'Diallo'; });
  await p.focus('#inp-nom');
  await p.evaluate(() => { window.__t = { n: 0 }; PHCvStudio.bus.on('preview:rendered', () => { window.__t.rendered = performance.now(); }); });
  const fr = await front();
  const t0 = await p.evaluate(() => { window.__t.start = performance.now(); return window.__t.start; });
  await p.evaluate(() => { const e = document.getElementById('inp-nom'); e.setSelectionRange(e.value.length, e.value.length); });   // curseur à la fin
  await p.keyboard.type('X');
  // écho : le texte « DialloX » est-il visible dans l'iframe ?
  let echoMs = null, srvMs = null;
  for (let i = 0; i < 300; i++) {
    const has = await fr.evaluate(() => document.body.innerText.toUpperCase().includes('DIALLOX')).catch(() => false);
    const rendered = await p.evaluate(() => window.__t.rendered || 0);
    if (has && echoMs === null) echoMs = (await p.evaluate(() => performance.now())) - t0;
    if (rendered > t0 && srvMs === null) { srvMs = rendered - t0; }
    if (echoMs !== null && srvMs !== null) break;
    await sleep(5);
  }
  R.echoMs = echoMs && Math.round(echoMs); R.serverRenderedMs = srvMs && Math.round(srvMs);
  check('écho : le texte tapé apparaît en moins de 120 ms', echoMs !== null && echoMs < 120);
  check('rendu serveur appliqué en moins de 1 s', srvMs !== null && srvMs < 1000);
  const same = await p.evaluate(() => document.querySelector('.cv-live-frame.is-front') === document.querySelectorAll('.cv-live-frame')[0] ? 0 : 1);
  const loadedBefore = await fr.evaluate(() => window.__marker === undefined);
  await fr.evaluate(() => { window.__marker = 'doc-initial'; });
  await p.keyboard.type('Y'); await sleep(900);
  const fr2 = await front();
  const marker = await fr2.evaluate(() => window.__marker).catch(() => 'perdu');
  check('mise à jour en place : le document n\'est pas rechargé (repère conservé)', marker === 'doc-initial');
  check('le texte final est « DialloXY » dans l\'aperçu', await fr2.evaluate(() => /DialloXY/i.test(document.body.innerText)));
  const bar = await p.evaluate(() => document.querySelector('.cv-live').getAttribute('data-state'));
  check('aucune barre de chargement pour un rendu normal', bar !== 'loading');

  // ── comparaison : changement de modèle = rechargement complet avec polices lentes
  await p.evaluate(() => { window.__tplT = performance.now(); });
  await p.evaluate(() => { window.__tpl = 'cvmoderne'; PHCvStudio.bus.emit('template:changed', { id: 2 }); });
  const before = await p.evaluate(() => window.__t.rendered || 0);
  let full = null;
  for (let i = 0; i < 800; i++) { const r = await p.evaluate(() => window.__t.rendered || 0); if (r > before) { full = r - (await p.evaluate(() => window.__tplT)); break; } await sleep(10); }
  R.fullReloadMs = full && Math.round(full);
  console.log(JSON.stringify(R), 'requêtes polices:', fontReq);
  check('rechargement complet mesuré (référence de l\'ancien fonctionnement)', full !== null);
  check('aucune erreur JavaScript', errs.length === 0);
  if (errs.length) console.log(errs.join('\n'));
  console.log(ok + ' réussis, ' + ko + ' échoués');
  await b.close(); process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
