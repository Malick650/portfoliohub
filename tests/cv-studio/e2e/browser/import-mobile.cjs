// Banc d'essai navigateur : IMPORT DU CV SUR TÉLÉPHONE — bloc d'accueil explicite (3 choix empilés, toute la largeur),
// « Prendre une photo » (appareil photo du téléphone) et « Choisir dans ma galerie », réduction des photos lourdes, envoi.
// Prérequis : node tests/cv-studio/e2e/browser/server.cjs (port 8791). Lancer :
//   NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/import-mobile.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const fs = require('fs'), path = require('path'), os = require('os');
const png = require('./png.cjs');
const sleep = ms => new Promise(r => setTimeout(r, ms));
const SHOT = process.env.SHOT_DIR || os.tmpdir();
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'cvimm-'));
const write = (name, buf) => { const f = path.join(TMP, name); fs.writeFileSync(f, buf); return f; };
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  for (const [W, H] of [[390, 844], [320, 640]]) {
    console.log(`Téléphone ${W} × ${H}`);
    const p = await b.newPage(); const errs = [];
    p.on('pageerror', e => errs.push(e.message)); p.on('console', m => { if (m.type() === 'error' && !/googleapis|ERR_|403|Failed to load resource/.test(m.text())) { errs.push(m.text()); } });
    await p.setViewport({ width: W, height: H, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
    await p.goto('http://localhost:8791/?tpl=cvclassique&imp=1&mob=1'); await sleep(1500);
    const get = async (u) => await (await fetch('http://localhost:8791' + u)).json();

    const bar = await p.evaluate(() => { const bar = document.querySelector('.cvi-bar'); const r = bar.getBoundingClientRect(); const bt = [...bar.querySelectorAll('button')]; return { n: bt.length, lbl: bt[0].querySelector('.cvi-lbl').textContent, sub: bt[0].querySelector('.cvi-sub').textContent, w: Math.round(bt[0].getBoundingClientRect().width), h: Math.round(bt[0].getBoundingClientRect().height), barW: Math.round(r.width), txt: bar.textContent, over: document.documentElement.scrollWidth > document.documentElement.clientWidth, left: Math.round(r.left), right: Math.round(innerWidth - r.right) }; });
    ok(bar.n === 1, 'téléphone : UN SEUL bouton (plus de photo / fichier / texte séparés)', bar.n);
    ok(bar.lbl === 'Importez votre ancien CV, prenez-le en photo ou collez ses informations' && bar.sub === 'Si vous avez les informations de votre CV, collez-les ici.' && !/Bientôt|Adapter mon CV/.test(bar.txt), 'le bouton parle (importer / photo / coller) ; plus de « Adapter mon CV… Bientôt »', bar);
    ok(bar.w >= bar.barW - 32 - 2, 'le bouton occupe toute la largeur du bloc (pas de vide sur les côtés)', bar);
    ok(bar.h >= 56, 'zone de toucher ≥ 56 px', bar.h);
    ok(!bar.over && bar.left <= 12 && bar.right <= 12, 'aucun débordement, marges de 12 px au plus de chaque côté', bar);
    await p.screenshot({ path: SHOT + `/impm-1-bar-${W}.png` });

    // Le bouton unique ouvre la fenêtre, sur l'onglet photo (téléphone)
    await p.evaluate(() => document.querySelector('.cvi-bar button').click()); await sleep(300);
    ok(await p.evaluate(() => [...document.querySelectorAll('.cvi-dlg .cvd-seg-btn.is-on')].map(e => e.textContent).join() === 'Prendre une photo'), 'le bouton ouvre la fenêtre sur l’onglet « Prendre une photo »');
    await p.keyboard.press('Escape'); await sleep(300);

    // « Prendre une photo » → fenêtre sur l'onglet photo
    await p.evaluate(() => PHCvStudio.importer.open('camera')); await sleep(300);
    const d = await p.evaluate(() => { const dl = document.querySelector('.cvi-dlg'); const bt = [...dl.querySelectorAll('.cvi-bigrow .cvai-btn')]; return { tabs: [...dl.querySelectorAll('.cvd-seg-btn')].map(e => e.textContent), on: [...dl.querySelectorAll('.cvd-seg-btn.is-on')].map(e => e.textContent), lead: (dl.querySelector('.cvi-pane:not([hidden]) .cvi-lead') || {}).textContent, btns: bt.map(e => e.textContent), bw: bt.map(e => Math.round(e.getBoundingClientRect().width)), bh: bt.map(e => Math.round(e.getBoundingClientRect().height)), dw: Math.round(dl.getBoundingClientRect().width), vw: innerWidth, cap: !!dl.querySelector('input[capture=environment]'), capAcc: (dl.querySelector('input[capture]') || {}).accept, gal: (dl.querySelector('input[type=file][multiple][accept="image/*"]') || {}).multiple, how: (dl.querySelector('.cvi-how') || {}).textContent, go: dl.querySelector('.cvd-actions .cvai-primary').disabled }; });
    ok(JSON.stringify(d.tabs) === JSON.stringify(['Prendre une photo', 'Importer un fichier', 'Coller du texte']) && JSON.stringify(d.on) === JSON.stringify(['Prendre une photo']), 'fenêtre : 3 onglets, « Prendre une photo » ouvert', d);
    ok(/Photographiez votre CV papier/.test(d.lead) && /Comment ça marche/.test(d.how), 'phrases d’explication affichées', [d.lead, d.how && d.how.slice(0, 30)]);
    ok(JSON.stringify(d.btns) === JSON.stringify(['Prendre une photo', 'Choisir dans ma galerie']) && d.bw.every(w => w === d.bw[0]) && d.bh.every(h => h >= 54), 'deux gros boutons : appareil photo et galerie (pleine largeur, ≥ 54 px)', d);
    ok(d.cap && d.capAcc === 'image/*' && d.gal === true, 'appareil photo du téléphone (capture) et galerie (plusieurs images)', d);
    ok(d.dw === d.vw && d.go === true, 'fenêtre pleine largeur ; « Analyser » inactif tant qu’aucune photo', d);
    await p.screenshot({ path: SHOT + `/impm-2-photo-${W}.png` });

    // photo prise avec l'appareil : lourde (3000 × 2000) → réduite à 2000 px, JPEG
    const cap = await p.$('.cvi-dlg input[capture]');
    const big = write('IMG_0001.png', png(3000, 2000, (x, y) => [(x * 7 + y * 3) % 256, (x ^ y) % 256, (x * y) % 251]));
    await cap.uploadFile(big);
    for (let i = 0; i < 40 && !(await p.evaluate(() => document.querySelectorAll('.cvi-thumb').length === 1)); i++) { await sleep(300); }   // la réduction de la photo est asynchrone
    await sleep(150);
    const t1 = await p.evaluate(() => { const im = document.querySelector('.cvi-thumb img'); return { n: document.querySelectorAll('.cvi-thumb').length, w: im ? im.naturalWidth : 0, h: im ? im.naturalHeight : 0, go: document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').disabled, err: document.querySelector('.cvai-error').hidden }; });
    ok(t1.n === 1 && t1.w === 2000 && t1.h === 1333 && t1.go === false && t1.err, 'photo lourde (3000 × 2000) réduite à 2000 × 1333, « Analyser » actif', t1);
    // galerie : 2 images + 1 format refusé
    const gal = await p.$('.cvi-dlg input[type=file][multiple][accept="image/*"]');
    await gal.uploadFile(write('a.png', png(400, 300, (x, y) => [x % 256, y % 256, 50])), write('b.png', png(500, 400, (x, y) => [200, x % 256, y % 256]))); await sleep(900);
    ok(await p.evaluate(() => document.querySelectorAll('.cvi-thumb').length === 3), 'galerie : 2 photos ajoutées (3 au total)');
    await gal.uploadFile(write('anim.gif', Buffer.from('GIF89a'))); await sleep(500);
    ok(await p.evaluate(() => /JPG, PNG ou WebP/.test(document.querySelector('.cvai-error:not([hidden])').textContent) && document.querySelectorAll('.cvi-thumb').length === 3), 'un GIF est refusé avec un message clair');
    await p.evaluate(() => document.querySelector('.cvi-thumb-rm').click());
    ok(await p.evaluate(() => document.querySelectorAll('.cvi-thumb').length === 2), 'une photo peut être retirée');
    await p.screenshot({ path: SHOT + `/impm-3-thumbs-${W}.png` });
    // envoi
    await p.evaluate(() => document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').click()); await sleep(900);
    const ex = await get('/__last_extract');
    ok(ex && (ex.text.match(/name="files\[\]"; filename="photo-\d\.(jpg|png)"/g) || []).length === 2 && !/name="text_input"/.test(ex.text), 'envoi de 2 photos sous files[] (photo-N.jpg / .png)', ex && ex.text.slice(0, 260));
    const bigSize = fs.statSync(big).size;
    ok(ex && ex.text.length < bigSize / 2, 'envoi allégé : moins de la moitié du poids de la photo d’origine (' + Math.round(bigSize / 1048576) + ' Mo)', ex && [ex.text.length, bigSize]);

    // autres choix
    await p.keyboard.press('Escape'); await sleep(200);
    await p.evaluate(() => PHCvStudio.importer.open('file')); await sleep(250);
    ok(await p.evaluate(() => /Touchez ici/.test(document.querySelector('.cvi-droptxt').textContent) && /PDF ou un document Word/.test(document.querySelector('.cvi-pane:not([hidden]) .cvi-lead').textContent)), 'fichier : texte adapté au doigt (« Touchez ici »), pas de « glisser-déposer »');
    await p.screenshot({ path: SHOT + `/impm-4-file-${W}.png` });
    await p.keyboard.press('Escape'); await sleep(200);
    await p.evaluate(() => PHCvStudio.importer.open('paste')); await sleep(250);
    ok(await p.evaluate(() => document.querySelector('.cvi-dlg .cvd-seg-btn.is-on').textContent === 'Coller du texte' && !document.querySelector('.cvi-text').closest('.cvi-pane').hidden), 'texte : l’onglet « Coller du texte » s’ouvre');
    ok(await p.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth), 'aucun défilement horizontal');
    ok(errs.length === 0, 'aucune erreur JavaScript', errs);
    await p.close();
  }
  await b.close();
  console.log(`\n${pass} ok, ${fail} échec(s)`);
  process.exit(fail ? 1 : 0);
})();
