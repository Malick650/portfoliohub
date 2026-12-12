// Banc d'essai navigateur : fenêtre « Signature » (studio.extras.js) — mesures du modèle (captures cv.fr), onglets, polices, couleurs, téléphone.
// Mesures de référence (ordinateur 1440 × 900) : fenêtre 512 px, ✕ 34 × 34, onglets 46 px, zone de dessin 472 × 236, pastilles de couleur 24 px,
// bouton « Police de caractères » 213 × 36, « Valider » 84 × 42, cadre du formulaire 256 × 128, liste de polices ouverte VERS LE HAUT avec 3 aperçus.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=<node_modules puppeteer> [SHOT_DIR=/tmp/shots] node tests/cv-studio/e2e/browser/signature-dialog.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const near = (a, b, t = 1.5) => Math.abs(a - b) <= t;
const box = (sel) => (s) => { const e = document.querySelector(s); if (!e) { return null; } const r = e.getBoundingClientRect(), c = getComputedStyle(e); return { x: r.x, y: r.y, w: r.width, h: r.height, bg: c.backgroundColor, fs: parseFloat(c.fontSize), ff: c.fontFamily, fw: c.fontWeight, disabled: e.disabled }; };

async function openSignature(p) {
  await p.evaluate(() => { const pill = [...document.querySelectorAll('.cvx-pill')].find(b => /Signature/.test(b.textContent)); if (pill) { pill.click(); } }); await sleep(300);   // la pastille disparaît une fois la rubrique ajoutée
  await p.evaluate(() => { document.querySelector('.cvx-panel[data-extra=signature] .cvx-sigbox').click(); }); await sleep(350);
}
async function draw(p) {
  const bb = await (await p.$('.cvx-canvas')).boundingBox();
  await p.mouse.move(bb.x + 40, bb.y + 90); await p.mouse.down();
  for (let i = 0; i < 25; i++) { await p.mouse.move(bb.x + 40 + i * 9, bb.y + 90 + Math.sin(i / 2) * 35); }
  await p.mouse.up(); await sleep(200);
}

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
  const M = (sel) => p.evaluate(box(sel), sel);

  console.log('Ordinateur 1440 × 900');
  await p.setViewport({ width: 1440, height: 900 }); await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2200);
  await p.evaluate(() => { [...document.querySelectorAll('.cvx-pill')].find(b => /Signature/.test(b.textContent)).click(); }); await sleep(400);
  const field = await M('.cvx-panel[data-extra=signature] .cvx-sigbox');
  ok(field && near(field.w, 256) && near(field.h, 128), 'cadre de signature du formulaire : 256 × 128', field && [field.w, field.h]);
  ok(field && field.bg === 'rgb(241, 241, 241)', 'cadre de signature : fond gris #f1f1f1 (comme la capture)', field && field.bg);
  await p.evaluate(() => { document.querySelector('.cvx-panel[data-extra=signature] .cvx-sigbox').click(); }); await sleep(350);

  const dlg = await M('.cvx-sigdlg');
  ok(dlg && near(dlg.w, 512, 2), 'fenêtre : 512 px de large', dlg && dlg.w);
  ok(dlg && dlg.x + dlg.w / 2 > 700 - 5 && dlg.x + dlg.w / 2 < 740 + 5, 'fenêtre centrée sur l\'écran', dlg && dlg.x);
  const x = await M('.cvx-sigdlg .cvai-close'); ok(x && near(x.w, 34) && near(x.h, 34), '✕ de fermeture : 34 × 34', x && [x.w, x.h]);
  const tabs = await p.evaluate(() => [...document.querySelectorAll('.cvx-sigdlg [role=tab]')].map(t => { const r = t.getBoundingClientRect(); return { h: r.height, w: r.width, label: t.textContent.trim(), sel: t.getAttribute('aria-selected') }; }));
  ok(tabs.length === 3 && tabs.map(t => t.label).join('|') === 'Dessiner|Taper|Importer', 'onglets : Dessiner | Taper | Importer', tabs);
  const seg = await M('.cvx-sigdlg .cvd-seg'); ok(seg && near(seg.h, 46) && near(seg.w, 472), 'barre d\'onglets : 472 × 46 (boutons de 44 px + bordure)', seg && [seg.w, seg.h]);
  ok(tabs[0] && tabs[0].sel === 'true', 'onglet « Dessiner » actif à l\'ouverture');
  const cv = await M('.cvx-canvas'); ok(cv && near(cv.w, 472) && near(cv.h, 236), 'zone de dessin : 472 × 236', cv && [cv.w, cv.h]);
  ok(cv && cv.bg === 'rgb(244, 244, 244)', 'zone de dessin : fond #f4f4f4', cv && cv.bg);
  const dots = await p.evaluate(() => [...document.querySelectorAll('.cvx-sigdlg .cvx-color')].map(d => { const r = d.getBoundingClientRect(); return { w: r.width, h: r.height, bg: getComputedStyle(d).backgroundColor, on: d.getAttribute('aria-checked') }; }));
  ok(dots.length === 3 && dots.every(d => near(d.w, 24) && near(d.h, 24)), 'pastilles de couleur : 3 de 24 × 24 (noir, bleu, rouge)', dots);
  ok(dots[0] && dots[0].on === 'true', 'noir sélectionné par défaut');
  const ok0 = await M('.cvx-sigdlg .cvx-ok'); ok(ok0 && ok0.disabled === true, '« Valider » désactivé tant que la signature est vide');
  ok(ok0 && near(ok0.w, 84, 2) && near(ok0.h, 42), '« Valider » : 84 × 42', ok0 && [ok0.w, ok0.h]);
  await p.screenshot({ path: SHOT + '/cvsig-draw.png' });

  await draw(p);
  const ok1 = await M('.cvx-sigdlg .cvx-ok'); ok(ok1 && ok1.disabled === false, '« Valider » actif après un tracé');
  // couleur bleue → le trait prend la couleur
  await p.evaluate(() => document.querySelectorAll('.cvx-sigdlg .cvx-color')[1].click()); await sleep(100);
  const blue = await p.evaluate(() => document.querySelectorAll('.cvx-sigdlg .cvx-color')[1].getAttribute('aria-checked')); ok(blue === 'true', 'pastille bleue sélectionnable');

  // Onglet « Taper »
  await p.evaluate(() => [...document.querySelectorAll('.cvx-sigdlg [role=tab]')][1].click()); await sleep(250);
  const ta = await M('.cvx-typearea'); ok(ta && near(ta.w, 472) && near(ta.h, 236), 'onglet Taper : zone 472 × 236', ta && [ta.w, ta.h]);
  const fb = await M('.cvx-fontbtn'); ok(fb && near(fb.w, 213) && near(fb.h, 36), 'bouton « Police de caractères » : 213 × 36', fb && [fb.w, fb.h]);
  const fb2 = await p.evaluate(() => { const b = document.querySelector('.cvx-fontbtn'), c = getComputedStyle(b), v = b.querySelector('.cvx-chev svg'); return { border: c.borderTopColor, alpha: /rgba\(.*, 0\)|transparent/.test(c.borderTopColor), down: getComputedStyle(v).transform === 'none' }; });
  ok(fb2.alpha && fb2.down, 'bouton « Police » au repos : sans bordure, flèche vers le bas (comme la capture)', fb2);
  await p.type('.cvx-sigtext', 'Awa Diallo'); await sleep(150);
  const fs = await p.evaluate(() => parseFloat(getComputedStyle(document.querySelector('.cvx-sigtext')).fontSize)); ok(fs >= 28 && fs <= 104, 'texte tapé : taille ajustée à la zone (28–104 px)', fs);
  await p.click('.cvx-fontbtn'); await sleep(250);
  const list = await p.evaluate(() => { const l = document.querySelector('.cvx-fontlist'), bt = document.querySelector('.cvx-fontbtn'); if (!l) { return null; } const a = l.getBoundingClientRect(), c = bt.getBoundingClientRect(); return { above: a.bottom <= c.top + 1, n: l.querySelectorAll('.cvx-fontopt').length, w: a.width, samples: [...l.querySelectorAll('.cvx-sample')].map(s => s.textContent + '|' + getComputedStyle(s).fontFamily.split(',')[0]), expanded: bt.getAttribute('aria-expanded') }; });
  ok(list && list.above && list.n === 3 && list.expanded === 'true', 'liste des polices : ouverte vers le haut, 3 aperçus', list);
  ok(list && list.samples.every(s => s.indexOf('Awa Diallo') === 0), 'aperçus : le texte tapé dans chaque police', list && list.samples);
  await p.screenshot({ path: SHOT + '/cvsig-type.png' });
  await p.keyboard.press('Escape'); await sleep(150);
  const stillOpen = await p.evaluate(() => !!document.querySelector('.cvx-sigdlg')); ok(stillOpen, 'Échap ferme la liste des polices, pas la fenêtre');
  // clic hors liste ferme la liste
  await p.click('.cvx-fontbtn'); await sleep(150); await p.click('.cvx-sigdlg h2'); await sleep(200);
  const listGone = await p.evaluate(() => !document.querySelector('.cvx-fontlist') || document.querySelector('.cvx-fontbtn').getAttribute('aria-expanded') === 'false'); ok(listGone, 'clic en dehors : la liste des polices se ferme');
  ok(await p.evaluate(() => !!document.querySelector('.cvx-sigdlg')), 'clic dans la fenêtre : elle reste ouverte');

  // Onglet « Importer »
  await p.evaluate(() => [...document.querySelectorAll('.cvx-sigdlg [role=tab]')][2].click()); await sleep(250);
  const drop = await M('.cvx-updrop'); ok(drop && drop.h >= 236 - 2, 'onglet Importer : zone pointillée de 236 px au moins', drop && drop.h);
  const imp = await p.evaluate(() => ({ txt: document.querySelector('.cvx-updrop').textContent, btn: !!document.querySelector('.cvx-updrop .cvai-btn') }));
  ok(/Faites glisser et déposez votre image ici ou cliquez pour l.importer/.test(imp.txt) && imp.btn, 'onglet Importer : texte de dépôt + bouton « Importer l\'image »', imp);
  await p.screenshot({ path: SHOT + '/cvsig-import.png' });
  await p.keyboard.press('Escape'); await sleep(200);
  ok(await p.evaluate(() => !document.querySelector('.cvx-sigdlg')), 'Échap ferme la fenêtre');

  console.log('Téléphone 390 × 800');
  await p.setViewport({ width: 390, height: 800, isMobile: true, hasTouch: true }); await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2000);
  await p.evaluate(() => { [...document.querySelectorAll('.cvx-pill')].find(b => /Signature/.test(b.textContent)).click(); }); await sleep(400);
  const mf = await M('.cvx-panel[data-extra=signature] .cvx-sigbox'); ok(mf && mf.w > 300, 'téléphone : cadre de signature sur toute la largeur du formulaire (pas de vide à droite)', mf && mf.w);
  await p.evaluate(() => { document.querySelector('.cvx-panel[data-extra=signature] .cvx-sigbox').click(); }); await sleep(400);
  const md = await M('.cvx-sigdlg'); ok(md && md.w >= 389 && md.y + md.h >= 799, 'téléphone : fenêtre pleine largeur collée en bas', md);
  ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'téléphone : aucun débordement horizontal');
  const mok = await M('.cvx-sigdlg .cvx-ok'); ok(mok && mok.w >= 330 && near(mok.h, 42), 'téléphone : « Valider » sur toute la largeur, 42 px de haut (non écrasé)', mok && [mok.w, mok.h]);
  const order = await p.evaluate(() => { const a = document.querySelector('.cvx-sigdlg .cvx-color'), v = document.querySelector('.cvx-sigdlg .cvx-ok'); return { dotsY: a.getBoundingClientRect().y, okY: v.getBoundingClientRect().y }; });
  ok(order.dotsY < order.okY, 'téléphone : couleurs au-dessus, « Valider » en dernier', order);
  await p.evaluate(() => [...document.querySelectorAll('.cvx-sigdlg [role=tab]')][1].click()); await sleep(250);
  const ord2 = await p.evaluate(() => { const f = document.querySelector('.cvx-fontbtn').getBoundingClientRect(), d = document.querySelector('.cvx-sigdlg .cvx-color').getBoundingClientRect(), v = document.querySelector('.cvx-sigdlg .cvx-ok').getBoundingClientRect(); return { fW: f.width, sameRow: Math.abs(f.y + f.height / 2 - (d.y + d.height / 2)) < 20, okBelow: v.y > f.y + f.height - 1 }; });
  ok(ord2.sameRow && ord2.okBelow && ord2.fW > 120, 'téléphone, onglet Taper : police à côté des couleurs, « Valider » dessous', ord2);
  await p.screenshot({ path: SHOT + '/cvsig-mobile.png' });

  ok(errs.length === 0, 'aucune erreur JavaScript', errs);
  console.log('\n' + pass + ' ok, ' + fail + ' échec(s)'); await b.close(); process.exit(fail ? 1 : 0);
})();
