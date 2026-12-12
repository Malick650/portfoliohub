// Banc d'essai navigateur : ÉDITEUR SUR TÉLÉPHONE ET TABLETTE — barre du haut (toutes les icônes, sans le nom du document) et
// aperçu plein écran (bouton flottant → écran « Aperçu » → sélection d'une section au toucher → panneaux en feuille).
// Le balisage de la barre du haut et de la barre d'outils est EXTRAIT de resources/views/user/cv-editor.php (page.html ?mob=1) : on teste le vrai
// balisage, avec les vrais modules (design, toolbar, topbar, mobile, preview…) et les vrais modèles PHP dans l'aperçu.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs   puis   NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/mobile-preview.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const URL_ = 'http://localhost:8791/?mob=1';

/** Rectangle (coordonnées de la fenêtre) d'un élément de la page. */
const box = (p, sel) => p.evaluate(s => { const e = document.querySelector(s); if (!e) { return null; } const r = e.getBoundingClientRect(), cs = getComputedStyle(e); return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right, b: r.bottom, shown: cs.display !== 'none' && cs.visibility !== 'hidden' && r.width > 0 }; }, sel);

async function open(b, w, h) {
  const p = await b.newPage(); const errs = [];
  await p.setViewport({ width: w, height: h, deviceScaleFactor: 2, isMobile: w < 1025, hasTouch: w < 1025 });
  p.on('pageerror', e => errs.push(e.message)); p.on('console', m => { if (m.type() === 'error' && !/ERR_TUNNEL|Failed to load resource/.test(m.text())) { errs.push(m.text()); } });
  await p.goto(URL_, { waitUntil: 'networkidle0' }); await sleep(500);
  p.errs = errs; return p;
}

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });

  /* ───────────────────────────── téléphone 390 × 844 ───────────────────────────── */
  console.log('Téléphone 390 × 844 — barre du haut');
  let p = await open(b, 390, 844);
  await sleep(1800);
  // Pastille rose VIDE posée sur l'aperçu de tous les modèles : le message d'erreur de l'aperçu était créé sans « hidden » (affiché dès le départ)
  ok(await p.evaluate(() => { const s = document.querySelector('.cv-live-status'); return !!s && s.hidden && getComputedStyle(s).display === 'none' && s.textContent === ''; }), 'aperçu : le message d\'erreur est masqué tant qu\'il n\'y a pas d\'erreur (plus de pastille vide)');
  ok(await p.evaluate(() => !document.querySelector('.cv-mp-tip').hidden && getComputedStyle(document.querySelector('.cv-mp-tip')).display !== 'none'), 'la bulle de découverte s\'affiche (une seule fois, quelques secondes après l\'arrivée)');
  const ids = await p.evaluate(() => ({ bell: !!document.getElementById('notifBtn'), prev: !!document.getElementById('btnPreviewTop'), name: getComputedStyle(document.getElementById('cvTbName')).display }));
  ok(!ids.bell, 'plus de cloche de notifications dans la barre');
  ok(!ids.prev, 'plus de bouton « Prévisualiser » dans la barre');
  ok(ids.name === 'none', 'le nom du document est masqué sur mobile', ids);
  const items = {};
  for (const [k, s] of [['back', '.cv-tb-back'], ['cloud', '.cv-tb-center'], ['undo', '[data-studio-action=undo]'], ['redo', '[data-studio-action=redo]'], ['lang', '[data-studio-action=lang]'], ['menu', '[data-studio-action=menu]'], ['save', '#btnSaveTopIcon'], ['dl', '#btnDownloadTop']]) { items[k] = await box(p, s); }
  ok(Object.values(items).every(v => v && v.shown), 'les 8 icônes sont affichées : retour, nuage, annuler, rétablir, langue, ⋮, enregistrer, télécharger', Object.keys(items).filter(k => !(items[k] && items[k].shown)));
  const bar = await box(p, '.topbar');
  ok(Object.values(items).every(v => v.x >= 0 && v.r <= 390 && v.y >= 0 && v.b <= bar.h + 1), 'toutes tiennent dans la barre (une seule ligne, aucun débordement)', { bar: bar.h, items });
  const order = ['back', 'cloud', 'undo', 'redo', 'lang', 'menu', 'save', 'dl'].map(k => items[k].x);
  ok(order.every((x, i) => i === 0 || x > order[i - 1]), 'ordre de gauche à droite respecté', order);
  ok(Math.min(items.undo.h, items.lang.h, items.menu.h, items.save.h, items.dl.h) >= 34, 'cibles tactiles d\'au moins 34 px de haut');
  ok(items.dl.r >= 380, 'télécharger collé au bord droit', items.dl.r);
  ok(await p.evaluate(() => document.documentElement.scrollWidth <= 390), 'aucun défilement horizontal de la page');

  console.log('Nuage « enregistré »');
  ok(await p.evaluate(() => !document.querySelector('.cv-tb-center').classList.contains('is-dirty')), 'propre au départ');
  await p.evaluate(() => { window.__dirty = true; PHCvStudio.bus.emit('form:changed', {}); });
  ok(await p.evaluate(() => document.querySelector('.cv-tb-center').classList.contains('is-dirty') && /non enregistr/.test(document.querySelector('.cv-tb-center').title)), 'modification → nuage orangé + « Modifications non enregistrées »');
  await p.evaluate(() => PHCvStudio.form.markSaved());
  ok(await p.evaluate(() => !document.querySelector('.cv-tb-center').classList.contains('is-dirty')), 'enregistrement → le nuage redevient normal');

  console.log('Menus de la barre');
  await p.tap('[data-studio-action=lang]'); await sleep(300);
  let lp = await box(p, '.cv-langpop');
  ok(lp && lp.x >= 0 && lp.r <= 390 && lp.y >= 50, 'menu langue entièrement visible', lp);
  await p.tap('[data-studio-action=lang]'); await sleep(200);
  await p.tap('[data-studio-action=menu]'); await sleep(300);
  const mp = await box(p, '#cvTbMenu');
  ok(mp && mp.shown && mp.x >= 0 && mp.r <= 390, 'menu ⋮ entièrement visible', mp);
  await p.tap('#cvTbMenu [data-studio-action=rename]'); await sleep(300);
  const rn = await p.evaluate(() => { const c = document.querySelector('.cv-tb-center'), i = c.querySelector('input'); const r = i && i.getBoundingClientRect(); return { renaming: c.classList.contains('is-renaming'), w: r && r.width, x: r && r.x, focus: document.activeElement === i }; });
  ok(rn.renaming && rn.w > 250 && rn.x >= 0 && rn.focus, 'Renommer : le champ prend la barre et reçoit le focus (le titre est masqué le reste du temps)', rn);
  await p.keyboard.press('Escape'); await sleep(200);
  ok(await p.evaluate(() => !document.querySelector('.cv-tb-center').classList.contains('is-renaming')), 'Échap referme le champ');

  console.log('Bouton flottant « Aperçu »');
  const fab = await box(p, '#cvMpFab');
  ok(fab && fab.shown && fab.r >= 370 && fab.b >= 800 && fab.h >= 46, 'bouton flottant en bas à droite', fab);
  await p.screenshot({ path: SHOT + '/mob-1-formulaire.png' });
  const cut = await p.evaluate(() => { const f = document.querySelector('.content'); return parseFloat(getComputedStyle(f).paddingBottom); });
  ok(cut >= 80, 'le formulaire garde une marge basse (le bouton ne cache pas le dernier champ)', cut);

  console.log('Écran « Aperçu »');
  await p.tap('#cvMpFab'); await sleep(2600);
  const st = await p.evaluate(() => { const pn = document.querySelector('.cv-preview-panel').getBoundingClientRect(); return { open: document.body.classList.contains('cv-mob-prev'), w: pn.width, h: pn.height, ov: getComputedStyle(document.body).overflow, fab: getComputedStyle(document.getElementById('cvMpFab')).display, tipHidden: document.querySelector('.cv-mp-tip').hidden || getComputedStyle(document.querySelector('.cv-mp-tip')).display === 'none', stored: localStorage.getItem('ph_cv_mp_tip'), hdr: document.querySelector('.cv-prev-header') ? getComputedStyle(document.querySelector('.cv-prev-header')).display : 'none' }; });
  ok(st.open && st.w === 390 && st.h === 844, 'le panneau couvre tout l\'écran', st);
  ok(st.ov === 'hidden', 'le formulaire ne défile plus derrière l\'aperçu');
  ok(st.fab === 'none' && st.tipHidden && st.stored === '1', 'bouton flottant et bulle masqués ; la bulle ne reviendra plus', st);
  ok(st.hdr === 'none', 'l\'ancien en-tête « Aperçu CV en temps réel » est remplacé par le nouvel en-tête');
  const head = { back: await box(p, '.cv-mp-back'), title: await p.evaluate(() => document.querySelector('.cv-mp-title').textContent), dl: await box(p, '.cv-mp-dl') };
  ok(head.back && head.back.shown && head.back.x < 20 && head.title === 'Aperçu' && head.dl && head.dl.shown && head.dl.r > 370, 'en-tête : flèche retour · « Aperçu » · Télécharger', head);
  const tb = await p.evaluate(() => [...document.querySelectorAll('.cv-prev-toolbar [data-studio]:not(.cv-pt-full)')].map(e => { const r = e.getBoundingClientRect(); return { n: e.dataset.studio, t: e.textContent.trim(), w: r.width, h: r.height, b: r.bottom, x: r.x, r: r.right, d: getComputedStyle(e).display }; }));
  ok(tb.length === 5 && tb.every(t => t.d !== 'none' && t.x >= 0 && t.r <= 390 && t.b <= 844 && t.h >= 44 && t.t.length > 1), 'barre du bas : Modèles · Police · Espacement · Mise en page · Couleurs (icône + libellé, ≥ 44 px)', tb);
  ok(await p.evaluate(() => getComputedStyle(document.querySelector('.cv-pt-full')).display === 'none'), 'le bouton « plein écran » de l\'ordinateur est masqué');
  const fr = await p.evaluate(() => { const f = document.querySelector('.cv-live-frame.is-front'); const r = f && f.getBoundingClientRect(); return r && { x: r.x, y: r.y, w: r.width, h: r.height, scale: r.width / 980 }; });
  ok(fr && fr.w > 340 && fr.w <= 390 && fr.x >= 0, 'le CV est rendu à la largeur de l\'écran, sans bande vide sur les côtés', fr);
  ok(await p.evaluate(() => !document.querySelector('.cv-mp-hint').hidden), 'indication « Touchez une section… » affichée à la première ouverture');
  await p.screenshot({ path: SHOT + '/mob-2-apercu.png' });

  console.log('Sélection d\'une section au toucher');
  const frame = await (await p.$('.cv-live-frame.is-front')).contentFrame();
  ok(await frame.evaluate(() => document.documentElement.classList.contains('cvk-touch')), 'l\'aperçu est en mode tactile');
  const pt = await frame.evaluate(() => { const e = document.querySelector('[data-cv-section="experiences"]'); const r = (e.firstElementChild || e).getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; });
  await p.touchscreen.tap(fr.x + pt.x * fr.scale, fr.y + pt.y * fr.scale); await sleep(500);
  const sel = await frame.evaluate(() => { const h = document.getElementById('cv-studio-hover'); const g = h.querySelector('.cvh-grip').getBoundingClientRect(), m = h.querySelector('.cvh-more').getBoundingClientRect(); return { d: h.style.display, tag: h.firstChild.textContent, grip: g.width, more: m.width, k: parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--cvk')) }; });
  ok(sel.d === 'block' && /Modifier/.test(sel.tag), 'un appui sélectionne la section : cadre + étiquette « ✎ Modifier »', sel);
  ok(sel.grip * fr.scale >= 28 && sel.more * fr.scale >= 28, 'poignée ⠿ et ⋮ ont une taille tactile à l\'écran (≥ 28 px)', { grip: sel.grip * fr.scale, more: sel.more * fr.scale });
  ok(await p.evaluate(() => document.body.classList.contains('cv-mob-prev')), 'l\'appui n\'a PAS refermé l\'aperçu (il ne saute pas au formulaire)');
  const mb = await frame.evaluate(() => { const r = document.querySelector('#cv-studio-hover .cvh-more').getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; });
  await p.touchscreen.tap(fr.x + mb.x * fr.scale, fr.y + mb.y * fr.scale); await sleep(500);
  const mnu = await box(p, '.cvm');
  ok(mnu && mnu.x >= 0 && mnu.r <= 390 && mnu.y >= 0 && mnu.b <= 844, 'le menu ⋮ de la section s\'ouvre, entièrement visible, au-dessus de l\'aperçu', mnu);
  await p.screenshot({ path: SHOT + '/mob-3-section.png' });
  await p.touchscreen.tap(372, 600); await sleep(300);
  ok(!(await box(p, '.cvm')), 'un appui ailleurs (hors du menu) referme le menu');

  console.log('Panneaux de la barre du bas (feuilles)');
  for (const n of ['models', 'font', 'spacing', 'layout', 'colors']) {
    await p.tap('.cv-prev-toolbar [data-studio="' + n + '"]'); await sleep(450);
    const pop = await p.evaluate(() => { const e = document.querySelector('.cv-pop:not([hidden])'); if (!e) { return null; } const r = e.getBoundingClientRect(), t = document.querySelector('.cv-prev-toolbar').getBoundingClientRect(); return { x: r.x, w: r.width, b: r.bottom, y: r.y, tbTop: t.top, pos: getComputedStyle(e).position }; });
    ok(pop && pop.x === 0 && pop.w === 390 && pop.b <= pop.tbTop + 1 && pop.y >= 54 && pop.pos === 'fixed', n + ' : feuille pleine largeur posée sur la barre du bas', pop);
    if (n === 'colors') { await p.screenshot({ path: SHOT + '/mob-4-couleurs.png' }); }
  }
  await p.touchscreen.tap(fr.x + 60, fr.y + 10); await sleep(300);
  ok(await p.evaluate(() => document.querySelector('.cv-pop').hidden), 'un appui dans l\'aperçu referme la feuille');

  console.log('« ✎ Modifier » → retour au formulaire');
  await p.touchscreen.tap(fr.x + pt.x * fr.scale, fr.y + pt.y * fr.scale); await sleep(400);
  const tg = await frame.evaluate(() => { const r = document.querySelector('#cv-studio-hover > span').getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; });
  await p.touchscreen.tap(fr.x + tg.x * fr.scale, fr.y + tg.y * fr.scale); await sleep(900);
  ok(await p.evaluate(() => !document.body.classList.contains('cv-mob-prev')), 'l\'étiquette « Modifier » referme l\'aperçu pour revenir au formulaire');
  ok(await p.evaluate(() => getComputedStyle(document.getElementById('cvMpFab')).display !== 'none'), 'le bouton flottant est de retour');

  console.log('Retour (flèche, geste du téléphone, Échap)');
  await p.tap('#cvMpFab'); await sleep(500);
  const len0 = await p.evaluate(() => history.length);
  await p.tap('.cv-mp-back'); await sleep(500);
  ok(await p.evaluate(() => !document.body.classList.contains('cv-mob-prev')), 'la flèche referme l\'aperçu');
  ok(await p.evaluate(() => location.search === '?mob=1'), 'et reste sur la page de l\'éditeur');
  await p.tap('#cvMpFab'); await sleep(500);
  await p.goBack(); await sleep(500);
  ok(await p.evaluate(() => !document.body.classList.contains('cv-mob-prev') && location.search === '?mob=1'), 'le geste « retour » du téléphone referme l\'aperçu sans quitter l\'éditeur');
  await p.tap('#cvMpFab'); await sleep(400);
  await p.keyboard.press('Escape'); await sleep(500);
  ok(await p.evaluate(() => !document.body.classList.contains('cv-mob-prev')), 'Échap referme l\'aperçu');
  ok(len0 > 0, 'historique cohérent');

  console.log('Télécharger depuis l\'aperçu');
  await p.evaluate(() => { window.__opened = []; window.open = function (u) { window.__opened.push(u); return null; }; });
  await p.tap('#cvMpFab'); await sleep(500);
  await p.tap('.cv-mp-dl'); await sleep(300);
  const opened = await p.evaluate(() => window.__opened);
  ok(opened.length === 0, 'CV pas encore enregistré : le même message que la barre du haut (pas d\'ouverture)', opened);
  await p.evaluate(() => { PHCvStudio.boot.cv = { id: 5, slug: 'awa-diallo' }; });
  await p.tap('.cv-mp-dl'); await sleep(300);
  const opened2 = await p.evaluate(() => window.__opened);
  ok(opened2.length === 1 && /\/cv\/awa-diallo\?print=1/.test(opened2[0]), 'CV enregistré : ouvre la version imprimable', opened2);

  console.log('Rotation / agrandissement de la fenêtre');
  await p.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1 }); await sleep(600);
  ok(await p.evaluate(() => !document.body.classList.contains('cv-mob-prev')), 'passage en largeur ordinateur : l\'écran « Aperçu » se referme tout seul');
  ok((await box(p, '#cvMpFab')).shown === false, 'le bouton flottant disparaît sur ordinateur');
  ok(await p.evaluate(() => getComputedStyle(document.getElementById('cvTbName')).display !== 'none'), 'le nom du document réapparaît sur ordinateur');
  ok(!(await p.evaluate(() => !!document.getElementById('btnPreviewTop'))), 'toujours aucun bouton « Prévisualiser » sur ordinateur');
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  await p.close();

  /* ───────────────────────────── petit téléphone 320 × 568 ───────────────────────────── */
  console.log('Petit téléphone 320 × 568');
  p = await open(b, 320, 568);
  const it = [];
  for (const s of ['.cv-tb-back', '.cv-tb-center', '[data-studio-action=undo]', '[data-studio-action=redo]', '[data-studio-action=lang]', '[data-studio-action=menu]', '#btnSaveTopIcon', '#btnDownloadTop']) { it.push(await box(p, s)); }
  ok(it.every(v => v && v.shown && v.x >= 0 && v.r <= 320), 'les 8 icônes tiennent sur 320 px', it.map(v => v && [Math.round(v.x), Math.round(v.r)]));
  ok(await p.evaluate(() => document.documentElement.scrollWidth <= 320), 'aucun défilement horizontal');
  await p.tap('#cvMpFab'); await sleep(1800);
  const tb2 = await p.evaluate(() => [...document.querySelectorAll('.cv-prev-toolbar [data-studio]:not(.cv-pt-full)')].map(e => { const r = e.getBoundingClientRect(); return r.x >= 0 && r.right <= 320 && r.width >= 54; }));
  ok(tb2.length === 5 && tb2.every(Boolean), 'barre du bas : cinq boutons de ≥ 54 px sur 320 px', tb2);
  await p.screenshot({ path: SHOT + '/mob-5-320.png' });
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  await p.close();

  /* ───────────────────────────── tablette 820 × 1180 ───────────────────────────── */
  console.log('Tablette 820 × 1180');
  p = await open(b, 820, 1180);
  const ft = await box(p, '#cvMpFab'), tbr = await box(p, '.topbar'), dl = await box(p, '#btnDownloadTop');
  ok(ft && ft.shown && tbr.h <= 60 && dl.shown && dl.r > 790, 'même barre du haut et même bouton flottant sur tablette', { ft: ft && ft.shown, bar: tbr.h });
  await p.tap('#cvMpFab'); await sleep(2200);
  const fr3 = await box(p, '.cv-live-frame.is-front');
  ok(fr3 && fr3.w > 760 && fr3.x >= 0 && fr3.r <= 820, 'sur tablette l\'aperçu occupe la largeur de l\'écran', fr3);
  await p.screenshot({ path: SHOT + '/mob-6-tablette.png' });
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  await p.close();

  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échoués');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
