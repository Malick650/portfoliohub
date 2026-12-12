// Banc d'essai navigateur : fenêtre « Emplacement de la section » (studio.placement.js) + options Masquer / Garder / Saut de page avant.
// Vérifie sur l'aperçu RÉEL (modèles PHP) que l'ordre des sections change, et que la fenêtre est lisible (ordinateur 1440 px, téléphone 390 px).
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=<node_modules puppeteer> [SHOT_DIR=/tmp/shots] node tests/cv-studio/e2e/browser/placement.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

/** Sections de l'aperçu avec leur colonne, dans l'ordre d'affichage (haut → bas, colonne par colonne). */
const SECS = () => [...document.querySelectorAll('[data-cv-section]')]
  .map(e => ({ k: e.getAttribute('data-cv-section'), side: !!e.closest('aside,.side,[class*=side]'), y: Math.round(e.getBoundingClientRect().top), h: Math.round(e.getBoundingClientRect().height) }));
const order = (arr, side) => arr.filter(s => s.side === side && s.k !== 'identite').sort((a, b) => a.y - b.y).map(s => s.k).join(',');

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
  const front = async () => await (await p.$('.cv-live-frame.is-front')).contentFrame();
  const secs = async () => (await front()).evaluate(SECS);

  console.log('Ordinateur 1440 × 900');
  await p.setViewport({ width: 1440, height: 900 }); await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2500);
  let s = await secs();
  ok(order(s, false) === 'profil,experiences,formations' && order(s, true) === 'competences,langues,references', 'ordre d\'origine du modèle', [order(s, false), order(s, true)]);

  // menu ⋮ du formulaire : « Emplacement… » présent
  await p.evaluate(() => { document.querySelector('#competenceSect').closest('.panel').querySelector('.cvs-acc-btn').click(); });
  await sleep(250);
  await p.evaluate(() => { document.querySelector('#competenceSect').closest('.panel').querySelector('.cvs-acc-more').click(); });
  await sleep(250);
  const items = await p.evaluate(() => [...document.querySelectorAll('.cvm .cvm-item .cvm-lbl')].map(e => e.textContent));
  ok(items.includes('Emplacement…'), 'menu ⋮ : « Emplacement… » proposé', items);
  ok(['Saut de page avant la section', 'Garder la section sur une seule page', 'Masquer la section'].every(x => items.includes(x)), 'menu ⋮ : options communes présentes', items);
  await p.evaluate(() => [...document.querySelectorAll('.cvm .cvm-item')].find(e => /Emplacement…/.test(e.textContent)).click());
  await sleep(300);

  const d = await p.evaluate(() => {
    const dlg = document.querySelector('.cvpl-dlg'); if (!dlg) { return null; }
    const r = dlg.getBoundingClientRect(), cs = getComputedStyle, h2 = dlg.querySelector('h2'), btns = [...dlg.querySelectorAll('.cvd-actions .cvai-btn')];
    const opt = dlg.querySelector('.cvpl-opt'), seg = dlg.querySelector('.cvd-seg-btn');
    return { w: r.width, h: r.height, x: r.x, y: r.y, vw: innerWidth, vh: innerHeight, h2fs: parseFloat(cs(h2).fontSize), h2fw: cs(h2).fontWeight, ff: cs(h2).fontFamily, bodyFf: cs(document.body).fontFamily,
      btns: btns.map(e => { const q = e.getBoundingClientRect(); return { l: e.textContent.trim(), h: q.height, w: q.width, r: parseFloat(cs(e).borderTopLeftRadius), fs: parseFloat(cs(e).fontSize) }; }),
      optH: opt.getBoundingClientRect().height, optFs: parseFloat(cs(opt).fontSize), segH: seg.getBoundingClientRect().height, segFs: parseFloat(cs(seg).fontSize),
      segs: [...dlg.querySelectorAll('.cvd-seg-btn')].map(e => e.textContent), opts: [...dlg.querySelectorAll('.cvpl-opt .cvpl-t')].map(e => e.textContent),
      sub: dlg.querySelector('.cvpl-sub').textContent, on: [...dlg.querySelectorAll('.cvpl-list input')].filter(i => i.checked).map(i => i.value),
      overflowX: document.documentElement.scrollWidth > innerWidth, listScroll: dlg.querySelector('.cvpl-list').scrollHeight > dlg.querySelector('.cvpl-list').clientHeight + 1 };
  });
  ok(d && Math.abs(d.w - 512) < 1, 'fenêtre de 512 px (gabarit cv.fr, comme Photo / Signature)', d && d.w);
  ok(d && Math.abs(d.x + d.w / 2 - d.vw / 2) < 1 && Math.abs(d.y + d.h / 2 - d.vh / 2) < 2, 'fenêtre centrée');
  ok(d.h2fs === 20 && Number(d.h2fw) >= 700 && d.ff === d.bodyFf, 'titre 20 px gras, police de la page', [d.h2fs, d.h2fw, d.ff]);
  ok(d.btns.length === 2 && d.btns.every(x => x.h === 42 && x.r === 4 && x.fs >= 15), 'boutons Annuler / Appliquer : 42 px, angles 4 px, ≥ 15 px', d.btns);
  ok(d.optH >= 44 && d.optFs >= 14, 'positions : lignes de 44 px mini, texte ≥ 14 px', [d.optH, d.optFs]);
  ok(d.segH === 44 && d.segs.join('|') === 'Colonne principale|Barre latérale', 'colonnes : segments de 44 px', [d.segH, d.segs]);
  ok(/Compétences/.test(d.sub), 'rappel : « Section « Compétences » »', d.sub);
  ok(d.segs.length === 2 && d.opts.length >= 2, 'positions listées', d.opts);
  ok(!d.overflowX, 'pas de défilement horizontal');
  await p.screenshot({ path: SHOT + '/placement-1440.png' });

  // 1) Colonne latérale, tout en haut
  await p.evaluate(() => { document.querySelector('.cvpl-list input[value=""]').click(); });
  await p.evaluate(() => { [...document.querySelectorAll('.cvpl-dlg .cvd-actions .cvai-btn')].find(e => /Appliquer/.test(e.textContent)).click(); });
  await sleep(2500);
  s = await secs();
  ok(order(s, true) === 'competences,langues,references', 'compétences déjà en tête : inchangé', order(s, true));

  // 2) « Références » tout en haut de la barre latérale
  await p.evaluate(() => { PHCvStudio.placement.open('references'); }); await sleep(250);
  await p.evaluate(() => { document.querySelector('.cvpl-list input[value=""]').click(); });
  await p.evaluate(() => { [...document.querySelectorAll('.cvpl-dlg .cvd-actions .cvai-btn')].find(e => /Appliquer/.test(e.textContent)).click(); });
  await sleep(2600);
  s = await secs();
  ok(order(s, true) === 'references,competences,langues', 'aperçu : « Références » passe tout en haut de la barre latérale', order(s, true));
  ok(order(s, false) === 'profil,experiences,formations', 'colonne principale inchangée', order(s, false));

  // 3) « Langues » vers la colonne principale, après « Profil »
  await p.evaluate(() => { PHCvStudio.placement.open('langues'); }); await sleep(250);
  await p.evaluate(() => { [...document.querySelectorAll('.cvpl-dlg .cvd-seg-btn')].find(e => /principale/.test(e.textContent)).click(); });
  await p.evaluate(() => { document.querySelector('.cvpl-list input[value="profil"]').click(); });
  await p.evaluate(() => { [...document.querySelectorAll('.cvpl-dlg .cvd-actions .cvai-btn')].find(e => /Appliquer/.test(e.textContent)).click(); });
  await sleep(2600);
  s = await secs();
  ok(order(s, false) === 'profil,langues,experiences,formations', 'aperçu : « Langues » passe en colonne principale, juste après « Profil »', order(s, false));
  ok(order(s, true) === 'references,competences', 'barre latérale sans « Langues »', order(s, true));
  const cfg = await p.evaluate(() => PHCvStudio.secopts.toConfig());
  ok(cfg.place && cfg.place.references === '' && cfg.place.langues === 'profil' && cfg.opts.langues.side === false, 'configuration envoyée au serveur', cfg);
  await p.screenshot({ path: SHOT + '/placement-apercu-1440.png' });

  // 4) Annuler (Ctrl+Z) via l'historique : retour à l'ordre d'origine
  await p.evaluate(() => { PHCvStudio.secopts.restore({}); PHCvStudio.bus.emit('form:changed', { source: 'test' }); });
  await sleep(2600);
  s = await secs();
  ok(order(s, false) === 'profil,experiences,formations' && order(s, true) === 'competences,langues,references', 'restauration : ordre d\'origine', [order(s, false), order(s, true)]);

  // 5) Masquer / Saut de page avant
  await p.evaluate(() => { PHCvStudio.secopts.set('experiences', { hide: true }); });
  await sleep(2600);
  s = await secs();
  ok(!s.some(x => x.k === 'experiences'), 'aperçu : « Masquer la section » retire la section du CV', s.map(x => x.k));
  const badge = await p.evaluate(() => [...document.querySelectorAll('.cvs-badge')].filter(e => !e.hidden && e.offsetParent !== null).map(e => e.closest('.panel') && e.closest('.panel').textContent.slice(0, 30)));
  ok(badge.length === 1, 'formulaire : pastille « Masquée » sur la section masquée', badge);
  await p.evaluate(() => { PHCvStudio.secopts.set('experiences', { hide: false }); PHCvStudio.secopts.set('formations', { pagebefore: true }); });
  await sleep(2600);
  const pb = await (await front()).evaluate(() => { const e = document.querySelector('[data-cv-section=formations]'); const br = e && e.querySelector('.cvx-break'); return br ? { first: e.firstElementChild === br, h: Math.round(br.getBoundingClientRect().height) } : null; });
  ok(pb && pb.first, 'aperçu : repère de saut de page avant « Formation » (début de la section)', pb);

  console.log('Téléphone 390 × 844');
  await p.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true, deviceScaleFactor: 2 }); await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2200);
  await p.evaluate(() => { PHCvStudio.placement.open('competences'); }); await sleep(350);
  const mb = await p.evaluate(() => {
    const dlg = document.querySelector('.cvpl-dlg'); if (!dlg) { return null; }
    const r = dlg.getBoundingClientRect(), btns = [...dlg.querySelectorAll('.cvd-actions .cvai-btn')].map(e => { const q = e.getBoundingClientRect(); return { x: q.x, w: q.width, h: q.height }; });
    const opt = [...dlg.querySelectorAll('.cvpl-opt')].map(e => e.getBoundingClientRect());
    return { x: r.x, w: r.width, vw: innerWidth, bottom: r.bottom, vh: innerHeight, btns, optsInside: opt.every(q => q.left >= r.left && q.right <= r.right + 0.5), minOptH: Math.min.apply(null, opt.map(q => q.height)), overflowX: document.documentElement.scrollWidth > innerWidth };
  });
  ok(mb && mb.w >= mb.vw - 1 && mb.x <= 1, 'téléphone : panneau pleine largeur (aucun vide sur les côtés)', mb && [mb.x, mb.w, mb.vw]);
  ok(mb && Math.abs(mb.bottom - mb.vh) <= 1, 'téléphone : panneau collé en bas', mb && [mb.bottom, mb.vh]);
  ok(mb && mb.btns.length === 2 && mb.btns.every(x => x.h >= 42) && mb.btns.every(x => x.x >= 0 && x.x + x.w <= mb.vw), 'téléphone : boutons ≥ 42 px dans l\'écran', mb && mb.btns);
  ok(mb && mb.optsInside && mb.minOptH >= 44, 'téléphone : positions ≥ 44 px, sans débordement', mb && [mb.optsInside, mb.minOptH]);
  ok(mb && !mb.overflowX, 'téléphone : pas de défilement horizontal');
  await p.screenshot({ path: SHOT + '/placement-390.png' });

  ok(errs.length === 0, 'aucune erreur JavaScript', errs);
  console.log(`\n${pass} réussis, ${fail} échoués`);
  await b.close(); process.exit(fail ? 1 : 0);
})();
