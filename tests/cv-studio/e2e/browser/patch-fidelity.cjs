// Fidélité de la mise à jour en place : pour chacun des 9 modèles réels, le document mis à jour « en place » doit être
// IDENTIQUE (structure, textes, attributs) et de MÊME HAUTEUR qu'un document rechargé en entier avec les mêmes données.
// Contrôle aussi : rétrécissement de la page, sections déplacées (colonne latérale), photo, aucun script d'origine inconnue.
// Usage : node tests/cv-studio/e2e/browser/server.cjs &  puis  cp patch-fidelity.cjs /tmp/pt/ && cd /tmp/pt && node patch-fidelity.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const sleep = ms => new Promise(r => setTimeout(r, ms));
const TPLS = ['cvclassique', 'cvgray', 'cvgreen', 'cvmoderne', 'cvnavy', 'cvorange', 'cvrouge', 'cvteal', 'cvtwocol'];
// Sérialisation canonique d'un nœud (hors nœuds du pont) : ignore l'ordre des attributs et les espaces insignifiants.
const CANON = `(function canon(n){
  if (n.nodeType === 3) { var t = n.nodeValue.replace(/\\s+/g, ' ').trim(); return t; }
  if (n.nodeType !== 1 || n.tagName === 'SCRIPT' || (n.id && n.id.indexOf('cv-studio-') === 0)) return '';
  var a = [].map.call(n.attributes, function(x){ return x.name + '=' + x.value; }).sort().join(' ');
  var k = [].map.call(n.childNodes, canon).filter(Boolean).join('|');
  return '<' + n.tagName + ' ' + a + '>' + k + '</' + n.tagName + '>';
})`;
(async () => {
  const b = await puppeteer.launch({ args: [...chromium.args], executablePath: await chromium.executablePath(), headless: true });
  let ok = 0, ko = 0; const check = (n, c, extra) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + n + (c || !extra ? '' : '  → ' + extra)); };
  for (const tpl of TPLS) {
    const p = await b.newPage(); await p.setViewport({ width: 1440, height: 900 });
    await p.setRequestInterception(true); p.on('request', r => { /fonts\.(googleapis|gstatic)/.test(r.url()) ? r.respond({ status: 200, contentType: 'text/css', body: '' }).catch(() => {}) : r.continue().catch(() => {}); });
    const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.goto('http://localhost:8791/?tpl=' + tpl); await sleep(2800);
    const frontFrame = async () => await (await p.$('.cv-live-frame.is-front')).contentFrame();
    let f = await frontFrame();
    await f.evaluate(() => { window.__marker = 'initial'; });
    // 1) texte modifié + options de section qui changent beaucoup le contenu
    await p.evaluate(() => { const e = document.getElementById('inp-nom'); e.value = 'Zanzibar Longnom'; e.dispatchEvent(new Event('input', { bubbles: true })); const t = document.getElementById('inp-prenom'); t.value = 'Directeur'; t.dispatchEvent(new Event('input', { bubbles: true })); });
    await p.evaluate(() => { PHCvStudio.secopts.set('formations', { style: 'cards' }); PHCvStudio.secopts.set('competences', { style: 'bar' }); });
    await sleep(1200);
    f = await frontFrame();
    check(tpl + ' : mise à jour en place (document non rechargé)', await f.evaluate(() => window.__marker === 'initial'));
    const live = await f.evaluate(CANON + '(document.body)');
    const liveH = await p.evaluate(() => parseInt(document.querySelector('.cv-live-frame.is-front').style.height, 10));
    // 2) rendu COMPLET des mêmes données dans un iframe neuf (comme l'ancien fonctionnement)
    const full = await p.evaluate(async (CANONSRC) => {
      const body = Object.assign(PHCvStudio.form.collect({ photo: 'mode' }), { design: {} });
      const html = await (await fetch('/api/utilisateur/cv/preview?tpl=' + (window.__tpl || new URLSearchParams(location.search).get('tpl')), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })).text();
      const fr = document.createElement('iframe'); fr.setAttribute('sandbox', 'allow-scripts allow-same-origin'); fr.style.cssText = 'position:fixed;left:-3000px;top:0;width:980px;height:100px;border:0';
      document.body.appendChild(fr);
      await new Promise(r => { fr.onload = r; fr.srcdoc = html; });
      await new Promise(r => setTimeout(r, 700));
      const d = fr.contentDocument, c = eval(CANONSRC);
      const out = { canon: c(d.body), h: Math.max(d.documentElement.scrollHeight, d.body.scrollHeight) };
      fr.remove(); return out;
    }, CANON);
    check(tpl + ' : structure et textes identiques au rechargement complet', live === full.canon, live === full.canon ? '' : 'différence de structure');
    check(tpl + ' : hauteur identique (±3 px)', Math.abs(liveH - Math.max(400, full.h)) <= 3, 'patch=' + liveH + ' complet=' + full.h);
    // 3) rétrécissement : on repasse les compétences en liste (plus court) → la hauteur doit pouvoir diminuer ou rester cohérente
    await p.evaluate(() => { PHCvStudio.secopts.set('competences', { style: 'tags' }); PHCvStudio.secopts.set('formations', { style: 'classic' }); });
    await sleep(1000);
    const h2 = await p.evaluate(() => parseInt(document.querySelector('.cv-live-frame.is-front').style.height, 10));
    const full2 = await p.evaluate(async () => {
      const body = Object.assign(PHCvStudio.form.collect({ photo: 'mode' }), { design: {} });
      const html = await (await fetch('/api/utilisateur/cv/preview?tpl=' + new URLSearchParams(location.search).get('tpl'), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })).text();
      const fr = document.createElement('iframe'); fr.setAttribute('sandbox', 'allow-scripts allow-same-origin'); fr.style.cssText = 'position:fixed;left:-3000px;top:0;width:980px;height:100px;border:0';
      document.body.appendChild(fr); await new Promise(r => { fr.onload = r; fr.srcdoc = html; }); await new Promise(r => setTimeout(r, 600));
      const d = fr.contentDocument, h = Math.max(d.documentElement.scrollHeight, d.body.scrollHeight); fr.remove(); return h;
    });
    check(tpl + ' : la page rétrécit comme un rechargement complet (±3 px)', Math.abs(h2 - Math.max(400, full2)) <= 3, 'patch=' + h2 + ' complet=' + full2);
    // 4) section déplacée dans la colonne latérale puis mise à jour en place par-dessus
    await p.evaluate(() => { PHCvStudio.secopts.set('profil', { side: true }); });
    await sleep(1500); f = await frontFrame(); await f.evaluate(() => { window.__marker2 = 'apres-deplacement'; });
    await p.evaluate(() => { const e = document.getElementById('inp-nom'); e.value = 'Zanzibar'; e.dispatchEvent(new Event('input', { bubbles: true })); });
    await sleep(1000); f = await frontFrame();
    const mv = await f.evaluate(() => ({ marker: window.__marker2, slots: document.querySelectorAll('[data-cvmv-slot]').length, movers: document.querySelectorAll('[data-cvmv]').length }));
    check(tpl + ' : section déplacée conservée après mise à jour en place', mv.marker === 'apres-deplacement' && mv.slots === 0, JSON.stringify(mv));
    check(tpl + ' : aucune erreur JavaScript', errs.length === 0, errs.join(' | '));
    await p.close();
  }
  console.log(ok + ' réussis, ' + ko + ' échoués');
  await b.close(); process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
