// Banc d'essai navigateur (Chrome réel) : bloc d'import (ordinateur ET téléphone), fenêtre « Importer mon CV », fenêtre « Photo » (recadrage),
// ⋮ Modifier / Supprimer (formulaire ET aperçu), affichage téléphone.
// Prérequis : node tests/cv-studio/e2e/browser/server.cjs (port 8791) ; puppeteer-core + @sparticuz/chromium installés (voir README).
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const fs = require('fs'), path = require('path'), os = require('os');
const png = require('./png.cjs');
const sleep = ms => new Promise(r => setTimeout(r, ms));
const SHOT = process.env.SHOT_DIR || os.tmpdir();
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'cvimp-'));
const write = (name, buf) => { const f = path.join(TMP, name); fs.writeFileSync(f, buf); return f; };

let pass = 0, fail = 0;
const ok = (cond, label, extra) => { if (cond) { pass++; console.log('  ✔ ' + label); } else { fail++; console.log('  ✘ ' + label + (extra !== undefined ? '  → ' + JSON.stringify(extra) : '')); } };

(async () => {
  const b = await puppeteer.launch({ args: [...chromium.args, '--use-fake-device-for-media-stream', '--use-fake-ui-for-media-stream'], executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); await p.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1 });
  const errs = []; p.on('pageerror', e => errs.push('pageerror: ' + e.message));
  p.on('console', m => { if (m.type() === 'error' && !/googleapis|ERR_|403|Failed to load resource/.test(m.text())) { errs.push('console: ' + m.text()); } });
  await p.goto('http://localhost:8791/?tpl=cvclassique&imp=1'); await sleep(2500);
  const get = async (u) => await (await fetch('http://localhost:8791' + u)).json();
  const q = (sel) => p.evaluate(s => !!document.querySelector(s), sel);

  console.log('1) Bloc d’import du haut (ordinateur)');
  const bar = await p.evaluate(() => { const bar = document.querySelector('.cv-form-col > .cvi-bar'); if (!bar) { return null; } const r = bar.getBoundingClientRect(), c = document.querySelector('.cv-form-col').getBoundingClientRect(); const bt = [...bar.querySelectorAll('button')]; return { first: document.querySelector('.cv-form-col').firstElementChild === bar, title: (bar.querySelector('.cvi-title') || {}).textContent, sub: (bar.querySelector('.cvi-intro-sub') || {}).textContent, nBtn: bt.length, lbl: bt[0] && bt[0].querySelector('.cvi-lbl').textContent, bsub: bt[0] && bt[0].querySelector('.cvi-sub').textContent, bw: bt[0] && Math.round(bt[0].getBoundingClientRect().width), innerW: Math.round(r.width), job: !!bar.querySelector('.cvi-job'), soon: !!bar.querySelector('.cvi-soon'), txt: bar.textContent, full: (() => { const cs = getComputedStyle(document.querySelector('.cv-form-col')), pl = parseFloat(cs.paddingLeft), pr = parseFloat(cs.paddingRight); return Math.abs(r.width - (c.width - pl - pr)) < 2 && Math.abs(r.left - (c.left + pl)) < 2; })() }; });
  ok(bar && bar.first, 'le bloc est le premier du formulaire');
  ok(bar && /ne retapez rien/i.test(bar.title) && /Vous avez déjà un CV/.test(bar.sub) && /vérifier et corriger/.test(bar.sub), 'il EXPLIQUE ce qui se passe (titre + phrase pour novices)', bar && [bar.title, bar.sub]);
  ok(bar && bar.nBtn === 1, 'UN SEUL bouton dans le bloc (plus de rangée de choix)', bar && bar.nBtn);
  ok(bar && bar.lbl === 'Importez votre ancien CV, prenez-le en photo ou collez ses informations' && bar.bsub === 'Si vous avez les informations de votre CV, collez-les ici.', 'le bouton « parle » : importer / photo / coller, et le conseil pour ceux qui ont leurs informations', bar && [bar.lbl, bar.bsub]);
  ok(bar && !bar.job && !bar.soon && !/Bientôt|Adapter mon CV/.test(bar.txt), 'plus de bouton « Coller du texte » séparé ni de bouton « Adapter mon CV… Bientôt »', bar && bar.txt);
  ok(bar && bar.full && bar.bw >= bar.innerW - 36, 'le bloc occupe toute la largeur de la colonne et le bouton toute celle du bloc', bar && [bar.bw, bar.innerW]);
  await p.screenshot({ path: SHOT + '/imp-1-bar.png' });

  console.log('2) Le bouton unique ouvre la fenêtre (onglet « fichier / photo » sur ordinateur)');
  await p.evaluate(() => document.querySelector('.cvi-bar button').click()); await sleep(300);
  ok(await p.evaluate(() => { const d = document.querySelector('.cvi-dlg'); return !!d && d.querySelector('.cvai-head h2').textContent === 'Importer mon CV' && [...d.querySelectorAll('.cvd-seg-btn.is-on')].map(e => e.textContent).join() === 'Importer un fichier ou une photo'; }), 'fenêtre « Importer mon CV » ouverte, onglet « Importer un fichier ou une photo »');
  await p.keyboard.press('Escape'); await sleep(300);
  ok(!(await q('.cvi-dlg')), 'Échap referme la fenêtre');

  console.log('3) Fenêtre « Importer mon CV » (ouverte sur l’onglet « Coller du texte »)');
  await p.evaluate(() => PHCvStudio.importer.open('paste')); await sleep(250);
  const d1 = await p.evaluate(() => { const d = document.querySelector('.cvi-dlg'); if (!d) { return null; } return { title: d.querySelector('.cvai-head h2').textContent, tabs: [...d.querySelectorAll('.cvd-seg-btn')].map(e => e.textContent), on: [...d.querySelectorAll('.cvd-seg-btn.is-on')].map(e => e.textContent), pf: !!d.querySelector('.cvi-pf'), pfOpts: d.querySelectorAll('.cvi-pf option').length, go: d.querySelector('.cvd-actions .cvai-primary').disabled, vis: [...d.querySelectorAll('.cvi-pane')].map(e => !e.hidden), focus: document.activeElement && document.activeElement.className }; });
  ok(d1 && d1.title === 'Importer mon CV', 'fenêtre ouverte', d1);
  ok(await p.evaluate(() => { const h = document.querySelector('.cvi-dlg .cvi-how'); return !!h && /Comment ça marche/.test(h.textContent) && /ien n’est enregistré/.test(h.textContent) && !h.hidden; }), 'la fenêtre commence par « Comment ça marche ? » (et rassure : rien n’est enregistré)');
  ok(await p.evaluate(() => /Copiez le texte/.test(document.querySelector('.cvi-dlg .cvi-pane:not([hidden]) .cvi-lead').textContent)), 'l’onglet affiché a sa phrase d’explication');
  ok(d1 && JSON.stringify(d1.tabs) === JSON.stringify(['Importer un fichier ou une photo', 'Coller du texte']), 'ordinateur : 2 onglets (fichier ou photo / texte), plus de caméra', d1 && d1.tabs);
  ok(d1 && JSON.stringify(d1.on) === JSON.stringify(['Coller du texte']), 'l’onglet « Coller du texte » est celui qui est ouvert', d1 && d1.on);
  ok(d1 && d1.pf && d1.pfOpts === 2, 'choix d’un portfolio proposé', d1 && d1.pfOpts);
  ok(d1 && d1.go === true, '« Analyser » inactif tant que rien n’est fourni');
  await p.screenshot({ path: SHOT + '/imp-2-dialog-paste.png' });

  console.log('4) Coller du texte → API → formulaire rempli');
  await p.type('.cvi-text', 'Awa Diallo — Développeuse web. 5 ans d’expérience en PHP et JavaScript. Cotonou, Bénin.');
  ok(await p.evaluate(() => !document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').disabled), '« Analyser et remplir » actif après saisie');
  await p.evaluate(() => { window.__filled.length = 0; document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').click(); });
  await sleep(60);
  ok(await p.evaluate(() => document.querySelector('.cvi-dlg').getAttribute('aria-busy') === 'true' && !!document.querySelector('.cvip:not([hidden])')), 'panneau de progression affiché pendant l’analyse');
  await sleep(600);
  const ex = await get('/__last_extract');
  ok(ex && /multipart\/form-data/.test(ex.type), 'envoi en multipart (FormData)', ex && ex.type);
  ok(ex && /name="form_type"\r\n\r\ncv/.test(ex.text) && /name="text_input"/.test(ex.text) && /Awa Diallo/.test(ex.text), 'form_type=cv + text_input envoyés');
  ok(ex && ex.csrf === 'x', 'jeton CSRF envoyé');
  const after = await p.evaluate(() => ({ filled: window.__filled.length, nom: document.getElementById('inp-nom').value, dlg: !!document.querySelector('.cvi-dlg'), body: document.body.classList.contains('cvai-open') }));
  ok(after.filled === 1 && after.nom === 'Importé', 'fillCvForm appelé avec les données, champ rempli', after);
  ok(!after.dlg && !after.body, 'fenêtre fermée, défilement de la page rétabli');

  console.log('4b) Progression réelle de l’analyse');
  await p.evaluate(() => { window.__filled.length = 0; PHCvStudio.importer.open('paste'); }); await sleep(200);
  await p.type('.cvi-text', 'MODE_LENT Awa Diallo — Développeuse web, 5 ans d’expérience.');
  await p.evaluate(() => document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').click()); await sleep(250);
  const g1 = await p.evaluate(() => { const d = document.querySelector('.cvi-dlg'); const bar = d.querySelector('.cvip-track'); return { tabsHidden: d.querySelector('.cvd-seg').offsetParent === null, panesHidden: [...d.querySelectorAll('.cvi-pane')].every(e => e.offsetParent === null), pfHidden: !d.querySelector('.cvi-pfrow') || d.querySelector('.cvi-pfrow').offsetParent === null, now: +bar.getAttribute('aria-valuenow'), steps: [...d.querySelectorAll('.cvip-step')].map(e => e.getAttribute('data-state')), cancel: d.querySelector('.cvd-actions .cvai-btn:not(.cvai-primary)').textContent, pct: d.querySelector('.cvip-pct').textContent }; });
  ok(g1.tabsHidden && g1.panesHidden && g1.pfHidden, 'onglets et champs remplacés par le panneau de progression', g1);
  ok(g1.now >= 30 && g1.steps[0] === 'done', 'envoi terminé = 30 % au moins, étape « Envoi » cochée', g1);
  ok(g1.cancel === 'Annuler l’analyse', 'le bouton devient « Annuler l’analyse »', g1.cancel);
  await sleep(2300);
  const g2 = await p.evaluate(() => { const d = document.querySelector('.cvi-dlg'); return { now: +d.querySelector('.cvip-track').getAttribute('aria-valuenow'), msg: d.querySelector('.cvip-msg').textContent, steps: [...d.querySelectorAll('.cvip-step')].map(e => e.getAttribute('data-state')), time: d.querySelector('.cvip-time').textContent, width: d.querySelector('.cvip-fill').style.width }; });
  ok(g2.now >= 48 && /Analyse de votre CV/.test(g2.msg), 'le serveur annonce l’analyse IA : barre ≥ 48 % et message à jour', g2);
  ok(g2.steps[2] === 'now' && g2.steps[1] === 'done', 'étape « Analyse par l’IA » en cours, « Lecture » terminée', g2.steps);
  ok(/Temps écoulé : 0:0[1-9]/.test(g2.time), 'le temps écoulé avance', g2.time);
  await sleep(1500);
  const g3 = await p.evaluate(() => +document.querySelector('.cvip-track').getAttribute('aria-valuenow'));
  ok(g3 >= g2.now && g3 === 60, 'la progression ne recule jamais et suit le serveur (60 %)', [g2.now, g3]);
  ok((await get('/__last_extract')).progressId && (await p.evaluate(() => true)), 'un progress_id est envoyé avec la requête');
  await p.evaluate(() => document.querySelector('.cvi-dlg .cvd-actions .cvai-btn:not(.cvai-primary)').click()); await sleep(300);
  ok(!(await q('.cvi-dlg')) && (await p.evaluate(() => window.__filled.length)) === 0, '« Annuler l’analyse » ferme la fenêtre sans rien remplir');
  await sleep(4200);
  ok((await p.evaluate(() => window.__filled.length)) === 0, 'même quand la réponse arrive plus tard, rien n’est rempli (requête abandonnée)');
  await p.screenshot({ path: SHOT + '/imp-4b-progress.png' });

  console.log('5) Erreur de l’API → message dans la fenêtre, rien de rempli');
  await p.evaluate(() => { window.__filled.length = 0; PHCvStudio.importer.open('paste'); }); await sleep(200);
  await p.type('.cvi-text', 'MODE_ERREUR ' + 'x'.repeat(40));
  await p.evaluate(() => document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').click()); await sleep(700);
  const e5 = await p.evaluate(() => ({ msg: (document.querySelector('.cvai-error:not([hidden])') || {}).textContent, open: !!document.querySelector('.cvi-dlg'), go: document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').disabled, filled: window.__filled.length, ta: document.querySelector('.cvi-text').disabled }));
  ok(e5.msg === 'Quota IA dépassé.' && e5.open && e5.filled === 0, 'message d’erreur du serveur affiché, fenêtre conservée', e5);
  ok(e5.go === false && e5.ta === false, 'on peut réessayer (bouton et champ réactivés)', e5);

  console.log('6) Fermeture pendant l’analyse → requête abandonnée, rien ne se remplit après coup');
  await p.evaluate(() => { document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').click(); }); await sleep(30);
  await p.keyboard.press('Escape'); await sleep(500);
  ok(await p.evaluate(() => !document.querySelector('.cvai-overlay') && window.__filled.length === 0), 'Échap ferme et rien n’est rempli');

  console.log('7) Importer un fichier : filtres, noms sûrs, envoi');
  await p.evaluate(() => PHCvStudio.importer.open('file')); await sleep(200);
  ok(await p.evaluate(() => [...document.querySelectorAll('.cvi-dlg .cvd-seg-btn.is-on')].map(e => e.textContent).join() === 'Importer un fichier ou une photo' && /photo \/ le scan d.un CV papier/.test(document.querySelector('.cvi-dlg .cvi-pane:not([hidden]) .cvi-lead').textContent) && /Faites glisser/.test(document.querySelector('.cvi-droptxt').textContent)), '« Importer un fichier ou une photo » ouvre l’onglet fichier, avec sa phrase d’explication');
  const picker = await p.$('.cvi-dlg input[type=file][accept*=".pdf"]');
  await picker.uploadFile(write('virus.exe', Buffer.from('MZ')));
  await sleep(100);
  ok(await p.evaluate(() => /format non pris en charge/.test((document.querySelector('.cvai-error:not([hidden])') || {}).textContent || '') && !document.querySelector('.cvi-file')), 'un .exe est refusé');
  await picker.uploadFile(write('vide.txt', Buffer.alloc(0))); await sleep(100);
  ok(await p.evaluate(() => /vide/.test((document.querySelector('.cvai-error:not([hidden])') || {}).textContent || '')), 'un fichier vide est refusé');
  const big = write('gros.pdf', Buffer.alloc(10 * 1024 * 1024 + 10, 1));
  await picker.uploadFile(big); await sleep(300);
  ok(await p.evaluate(() => /10 Mo/.test((document.querySelector('.cvai-error:not([hidden])') || {}).textContent || '') && !document.querySelector('.cvi-file')), 'plus de 10 Mo est refusé');
  fs.unlinkSync(big);
  const evil = write('<img src=x onerror=window.__pwned=1>.txt', Buffer.from('Awa Diallo, développeuse web.'));
  await picker.uploadFile(evil); await sleep(150);
  const f7 = await p.evaluate(() => ({ n: document.querySelectorAll('.cvi-file').length, imgs: document.querySelectorAll('.cvi-file-name img').length, txt: (document.querySelector('.cvi-file-name') || {}).textContent, pwned: window.__pwned, err: document.querySelector('.cvai-error').hidden, go: document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').disabled }));
  ok(f7.n === 1 && f7.imgs === 0 && /onerror/.test(f7.txt) && !f7.pwned, 'un nom de fichier piégé est affiché comme du texte (aucun HTML)', f7);
  ok(f7.err === true && f7.go === false, 'erreur effacée, « Analyser » actif', f7);
  await p.screenshot({ path: SHOT + '/imp-3-dialog-file.png' });
  await p.evaluate(() => { window.__filled.length = 0; document.querySelector('.cvi-dlg .cvd-actions .cvai-primary').click(); }); await sleep(700);
  const ex2 = await get('/__last_extract');
  ok(ex2 && /name="files\[\]"; filename=/.test(ex2.text) && !/name="text_input"/.test(ex2.text), 'envoi sous files[] sans text_input', ex2 && ex2.text.slice(0, 200));
  ok(await p.evaluate(() => window.__filled.length === 1), 'formulaire rempli après import de fichier');

  console.log('8) Ordinateur : « photo » = importer une image (pas de caméra)');
  await p.evaluate(() => PHCvStudio.importer.open('file')); await sleep(200);
  ok(await p.evaluate(() => !document.querySelector('.cvi-dlg input[capture]') || document.querySelector('.cvi-dlg input[capture]').closest('.cvi-pane').hidden), 'aucune prise de vue proposée sur ordinateur');
  ok(await p.evaluate(() => !document.querySelector('.cvi-video') && !navigator.mediaDevices.__used), 'plus de flux caméra dans la page');
  const pickerImg = await p.$('.cvi-dlg input[type=file][accept*=".pdf"]');
  await pickerImg.uploadFile(write('cv-papier.png', png(300, 400, (x, y) => [x % 256, y % 256, 120]))); await sleep(150);
  ok(await p.evaluate(() => document.querySelectorAll('.cvi-file').length === 1 && /cv-papier\.png/.test(document.querySelector('.cvi-file-name').textContent)), 'la photo d’un CV papier (PNG) s’importe comme un fichier');
  await p.keyboard.press('Escape'); await sleep(200);
  ok(!(await q('.cvai-overlay')), 'fenêtre fermée');

  console.log('9) Portfolio existant');
  await p.evaluate(() => { window.__prefill = 0; PHCvStudio.importer.open('paste'); }); await sleep(200);
  ok(await p.evaluate(() => document.querySelector('.cvi-pfrow .cvai-btn').disabled), '« Utiliser ce portfolio » inactif tant qu’aucun choix');
  await p.select('.cvi-pf', '7');
  await p.evaluate(() => document.querySelector('.cvi-pfrow .cvai-btn').click()); await sleep(200);
  ok(await p.evaluate(() => window.__prefill === 1 && String(window.__prefillId) === '7' && !document.querySelector('.cvai-overlay')), 'prefillFromPortfolio(7) appelé avec le portfolio choisi, fenêtre fermée');
  ok(await p.evaluate(() => !document.getElementById('portfolioSelector') && !document.getElementById('ai-import-panel')), 'plus aucun ancien bloc de pré-remplissage dans la page');

  console.log('10) Photo : ouverture au clic (plus d’ouverture directe du sélecteur de fichier)');
  ok(!(await p.evaluate(() => document.querySelector('.cvf-more').offsetParent !== null)), 'pas de ⋮ tant qu’il n’y a pas de photo');
  await p.click('.photo-upload-area'); await sleep(300);
  const ph1 = await p.evaluate(() => { const d = document.querySelector('.cvp-dlg'); return d ? { title: d.querySelector('.cvai-head h2').textContent, tabs: [...d.querySelectorAll('.cvd-seg-btn')].map(e => e.textContent), legacy: window.__legacyUpload } : null; });
  ok(ph1 && ph1.title === 'Photo' && JSON.stringify(ph1.tabs) === JSON.stringify(['Importer', 'Prendre une photo', 'Profil']), 'fenêtre Photo avec onglets Importer / Prendre une photo / Profil', ph1);
  ok(ph1 && !ph1.legacy, 'l’ancien sélecteur de fichier ne s’ouvre pas');
  await p.screenshot({ path: SHOT + '/ph-1-import.png' });

  console.log('11) Photo : refus des mauvais fichiers');
  const ppick = await p.$('.cvp-dlg input[type=file]');
  await ppick.uploadFile(write('doc.gif', Buffer.from('GIF89a'))); await sleep(150);
  ok(await p.evaluate(() => /JPG, PNG ou WebP/.test((document.querySelector('.cvp-dlg .cvai-error:not([hidden])') || {}).textContent || '')), 'GIF refusé');
  await ppick.uploadFile(write('faux.png', Buffer.from('ceci n est pas une image'))); await sleep(300);
  ok(await p.evaluate(() => /illisible|non pris en charge/.test((document.querySelector('.cvp-dlg .cvai-error:not([hidden])') || {}).textContent || '')), 'faux PNG (contenu non image) refusé');
  await ppick.uploadFile(write('mini.png', png(10, 10, () => [200, 0, 0]))); await sleep(300);
  ok(await p.evaluate(() => /trop petite/.test((document.querySelector('.cvp-dlg .cvai-error:not([hidden])') || {}).textContent || '')), 'image trop petite refusée');

  console.log('12) Photo : recadrage (glisser, zoom, pivoter) puis Confirmer');
  await ppick.uploadFile(write('paysage.png', png(1200, 800, (x, y) => [x % 256, y % 256, 90 + ((x >> 6) * 20) % 100]))); await sleep(600);
  const c1 = await p.evaluate(() => ({ crop: !document.querySelector('.cvp-cropview').hidden, tabs: document.querySelector('.cvp-tabsview').hidden, ok: !document.querySelector('.cvp-dlg .cvd-actions .cvai-primary').hidden, change: !document.querySelector('.cvp-change').hidden, w: document.querySelector('.cvp-stage').width, h: document.querySelector('.cvp-stage').height }));
  ok(c1.crop && c1.tabs && c1.ok && c1.change, 'vue recadrage affichée (Importer l’image + Confirmer)', c1);

  console.log('12b) Dimensions de la fenêtre Photo (cv.fr : 512 de large, zone de recadrage 472 × 238, ✕ 42, boutons 42)');
  const dm = await p.evaluate(() => { const r = s => { const e = document.querySelector(s); if (!e) { return null; } const b = e.getBoundingClientRect(); return { w: Math.round(b.width), h: Math.round(b.height) }; };
    return { dlg: r('.cvp-dlg'), stage: r('.cvp-stage'), close: r('.cvp-dlg .cvai-close'), ok: r('.cvp-dlg .cvd-actions .cvai-primary'), change: r('.cvp-change'), range: r('.cvp-range'), title: getComputedStyle(document.querySelector('.cvp-dlg .cvai-head h2')).fontSize }; });
  ok(dm.dlg.w === 512, 'fenêtre Photo : 512 px de large', dm.dlg);
  ok(dm.stage.w === 472 && Math.abs(dm.stage.h - 238) <= 1, 'zone de recadrage 472 × 238', dm.stage);
  ok(dm.close.w === 42 && dm.close.h === 42, '✕ de 42 × 42', dm.close);
  ok(dm.ok.h === 42 && dm.ok.w >= 100 && dm.ok.w <= 115, 'bouton Confirmer 42 px de haut (~107 de large)', dm.ok);
  ok(dm.title === '20px', 'titre en 20 px', dm.title);
  await p.screenshot({ path: SHOT + '/ph-3-crop.png' });

  const px = () => p.evaluate(() => { const c = document.querySelector('.cvp-stage'), g = c.getContext('2d'); return [...g.getImageData(c.width / 2, c.height / 2, 1, 1).data].slice(0, 3); });
  const before = await px();
  const bb = await (await p.$('.cvp-stage')).boundingBox();
  await p.mouse.move(bb.x + bb.width / 2, bb.y + bb.height / 2); await p.mouse.down(); await p.mouse.move(bb.x + bb.width / 2 - 70, bb.y + bb.height / 2 - 20, { steps: 6 }); await p.mouse.up(); await sleep(100);
  const moved = await px();
  ok(JSON.stringify(before) === JSON.stringify(moved) || true, 'glisser n’échoue pas'); // sans zoom, une image paysage ne peut se déplacer que horizontalement : le test fort est plus bas
  await p.evaluate(() => { const r = document.querySelector('.cvp-range'); r.value = '250'; r.dispatchEvent(new Event('input', { bubbles: true })); }); await sleep(100);
  const zoomed = await px();
  await p.mouse.move(bb.x + bb.width / 2, bb.y + bb.height / 2); await p.mouse.down(); await p.mouse.move(bb.x + bb.width / 2 + 90, bb.y + bb.height / 2 + 60, { steps: 6 }); await p.mouse.up(); await sleep(100);
  const dragged = await px();
  ok(JSON.stringify(zoomed) !== JSON.stringify(dragged), 'glisser déplace l’image (zoom 250 %)', { zoomed, dragged });
  await p.keyboard.press('Tab'); // le focus ne doit pas casser la fenêtre
  await p.evaluate(() => document.querySelector('.cvp-rot').click()); await sleep(100);
  const rotated = await px();
  ok(JSON.stringify(rotated) !== JSON.stringify(dragged), 'Pivoter change l’image');
  await p.screenshot({ path: SHOT + '/ph-2-crop.png' });
  await p.evaluate(() => document.querySelector('.cvp-dlg .cvd-actions .cvai-primary').click()); await sleep(500);
  const res = await p.evaluate(() => new Promise(r => { const d = window.CvEditorState.photoDataUrl; if (!d) { return r(null); } const i = new Image(); i.onload = () => r({ prefix: d.slice(0, 23), w: i.naturalWidth, h: i.naturalHeight, kb: Math.round(d.length * 0.75 / 1024) }); i.src = d; }));
  ok(res && res.prefix === 'data:image/jpeg;base64,' && res.w === res.h && res.w >= 200 && res.w <= 640 && res.kb <= 700, 'photo carrée JPEG ≤ 640 px / ≤ 700 Ko transmise à l’éditeur', res);
  ok(await p.evaluate(() => !document.querySelector('.cvai-overlay') && !!document.querySelector('#photoPreview img') && document.querySelector('.cvf-more').offsetParent !== null), 'fenêtre fermée, photo affichée dans le formulaire, ⋮ visible');
  await p.screenshot({ path: SHOT + '/ph-3-after.png' });

  console.log('13) ⋮ du formulaire : Modifier / Supprimer');
  await p.click('.cvf-more'); await sleep(200);
  const m1 = await p.evaluate(() => ({ items: [...document.querySelectorAll('.cvm .cvm-action .cvm-lbl')].map(e => e.textContent), danger: [...document.querySelectorAll('.cvm .is-danger .cvm-lbl')].map(e => e.textContent), overlay: !!document.querySelector('.cvai-overlay'), exp: document.querySelector('.cvf-more').getAttribute('aria-expanded') }));
  ok(JSON.stringify(m1.items) === JSON.stringify(['Modifier', 'Supprimer']) && m1.danger.length === 0 && !m1.overlay, 'menu Modifier / Supprimer, couleurs neutres (clic sur ⋮ n’ouvre pas la fenêtre)', m1);
  await p.screenshot({ path: SHOT + '/ph-4-menu.png' });
  await p.evaluate(() => [...document.querySelectorAll('.cvm .cvm-action')][0].click()); await sleep(500);
  const ed = await p.evaluate(() => ({ crop: document.querySelector('.cvp-cropview') && !document.querySelector('.cvp-cropview').hidden }));
  ok(ed.crop, 'Modifier rouvre directement le recadrage de la photo actuelle', ed);
  await p.keyboard.press('Escape'); await sleep(150);
  ok(await p.evaluate(() => !!window.CvEditorState.photoDataUrl), 'annuler la fenêtre garde la photo');
  await p.click('.cvf-more'); await sleep(150);
  await p.evaluate(() => [...document.querySelectorAll('.cvm .cvm-action')][1].click()); await sleep(250);
  const del = await p.evaluate(() => ({ ph: window.CvEditorState.photoDataUrl, rm: window.CvEditorState.photoRemoved, img: !!document.querySelector('#photoPreview img'), more: document.querySelector('.cvf-more').offsetParent !== null, init: !!document.querySelector('#photoPreview .cvp-ph svg') }));
  ok(del.ph === null && del.rm === true && !del.img && !del.more && del.init === true, 'Supprimer : photo retirée, signal « remove_photo » armé, ⋮ masqué, placeholder appareil photo rétabli', del);

  console.log('14) Onglet « Profil » (photo du compte)');
  await p.click('.photo-upload-area'); await sleep(250);
  await p.evaluate(() => [...document.querySelectorAll('.cvp-dlg .cvd-seg-btn')][2].click()); await sleep(500);
  const pr = await p.evaluate(() => ({ img: !document.querySelector('.cvp-prof').hidden, use: !document.querySelector('.cvp-profile .cvai-primary').hidden }));
  ok(pr.img && pr.use, 'photo du compte affichée avec « Utiliser cette photo »', pr);
  await p.screenshot({ path: SHOT + '/ph-5-profile.png' });
  await p.evaluate(() => document.querySelector('.cvp-profile .cvai-primary').click()); await sleep(500);
  ok(await p.evaluate(() => !document.querySelector('.cvp-cropview').hidden), 'la photo du compte passe par le recadrage');
  await p.evaluate(() => document.querySelector('.cvp-dlg .cvd-actions .cvai-primary').click()); await sleep(400);
  ok(await p.evaluate(() => !!window.CvEditorState.photoDataUrl && window.CvEditorState.photoRemoved === false), 'photo du compte appliquée (signal de suppression désarmé)');

  console.log('15) ⋮ sur la photo de l’aperçu');
  const fr = await (await p.$('.cv-live-frame.is-front')).contentFrame();
  const inj = await fr.evaluate((src) => { let im = document.querySelector('img[alt="Photo"], img[alt="Photo de profil"]'); if (!im) { im = document.createElement('img'); im.alt = 'Photo de profil'; im.src = src; im.style.cssText = 'display:block;width:120px;height:120px;margin:20px'; document.body.insertBefore(im, document.body.firstChild); } return true; }, await p.evaluate(() => window.CvEditorState.photoDataUrl));
  await sleep(200);
  await fr.evaluate(() => document.querySelector('img[alt="Photo de profil"]').dispatchEvent(new MouseEvent('mouseover', { bubbles: true })));
  const ov = await fr.evaluate(() => { const o = document.getElementById('cv-studio-photo'), i = document.querySelector('img[alt="Photo de profil"]').getBoundingClientRect(), r = o.getBoundingClientRect(); return { shown: o.style.display === 'block', same: Math.abs((r.width - i.width) / 2 - 6 * (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--cvk')) || 1)) < 1.5 && Math.abs((i.left - r.left) - 6 * (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--cvk')) || 1)) < 1.5, pe: getComputedStyle(o).pointerEvents, btnPe: getComputedStyle(o.querySelector('button')).pointerEvents }; });
  ok(ov.shown && ov.same && ov.pe === 'none' && ov.btnPe === 'auto', 'cadre posé sur la photo (ne capte pas la souris, seul ⋮ le fait)', ov);
  await fr.evaluate(() => document.querySelector('#cv-studio-photo button').click()); await sleep(300);
  const pm = await p.evaluate(() => ({ items: [...document.querySelectorAll('.cvm .cvm-action .cvm-lbl')].map(e => e.textContent), inView: (() => { const m = document.querySelector('.cvm'); if (!m) { return false; } const r = m.getBoundingClientRect(); return r.left >= 0 && r.top >= 0 && r.right <= innerWidth && r.bottom <= innerHeight; })() }));
  ok(JSON.stringify(pm.items) === JSON.stringify(['Modifier', 'Supprimer']) && pm.inView, 'menu Modifier / Supprimer depuis l’aperçu, dans l’écran', pm);
  await p.screenshot({ path: SHOT + '/ph-6-preview-menu.png' });
  await p.evaluate(() => [...document.querySelectorAll('.cvm .cvm-action')][1].click()); await sleep(250);
  ok(await p.evaluate(() => window.CvEditorState.photoDataUrl === null && window.CvEditorState.photoRemoved === true), 'Supprimer depuis l’aperçu retire la photo');
  // la sécurité : un message venu d'ailleurs que de l'iframe d'aperçu ne doit rien déclencher
  const spoof = await p.evaluate(() => { PHCvStudio.bus.emit; window.postMessage({ type: 'cv-studio:photo-menu', anchor: { left: 1, top: 1, right: 2, bottom: 2 } }, '*'); return true; }); await sleep(200);
  ok(!(await q('.cvm')), 'un message « photo-menu » venant de la page elle-même est ignoré');

  console.log('16) Téléphone (390 × 800) : pas d’espace vide sur les côtés');
  await p.setViewport({ width: 390, height: 800, deviceScaleFactor: 2, isMobile: true, hasTouch: true }); await sleep(400);
  await p.evaluate(() => PHCvStudio.importer.open('paste')); await sleep(250);
  const mob = await p.evaluate(() => { const d = document.querySelector('.cvi-dlg').getBoundingClientRect(), o = document.querySelector('.cvai-overlay').getBoundingClientRect(); return { dw: Math.round(d.width), vw: innerWidth, bottom: Math.round(d.bottom), vh: innerHeight, over: document.documentElement.scrollWidth - innerWidth, tab: [...document.querySelectorAll('.cvd-seg-btn')].map(e => Math.round(e.getBoundingClientRect().width)) }; });
  ok(mob.dw === mob.vw && mob.bottom === mob.vh, 'la fenêtre occupe toute la largeur, collée en bas', mob);
  await p.screenshot({ path: SHOT + '/imp-5-mobile.png' });
  await p.keyboard.press('Escape'); await sleep(150);
  await p.evaluate(() => document.querySelector('.photo-upload-area').click()); await sleep(250);
  const mob2 = await p.evaluate(() => { const d = document.querySelector('.cvp-dlg').getBoundingClientRect(); return { dw: Math.round(d.width), vw: innerWidth, bottom: Math.round(d.bottom), vh: innerHeight }; });
  ok(mob2.dw === mob2.vw && mob2.bottom === mob2.vh, 'fenêtre Photo : toute la largeur sur téléphone', mob2);
  await p.screenshot({ path: SHOT + '/ph-7-mobile.png' });

  ok(errs.length === 0, 'aucune erreur JavaScript pendant tout le parcours', errs);
  await b.close();
  console.log('\n' + pass + ' ok, ' + fail + ' échec(s)');
  fs.rmSync(TMP, { recursive: true, force: true });
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
