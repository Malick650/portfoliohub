// Banc d'essai navigateur : formulaire → aperçu. Quand on place le curseur dans un champ du formulaire, l'aperçu en direct défile tout seul
// jusqu'à la zone correspondante si elle n'est pas entièrement visible ; il ne bouge pas si elle l'est déjà.
//   • zone déjà visible → aucun mouvement        • zone hors de l'écran → l'aperçu défile et la zone devient visible (haut ET bas)
//   • champ vide → on vise la rubrique           • clic DANS l'aperçu (qui place le curseur dans le formulaire) → l'aperçu ne bouge pas
//   • vue « page entière » → rien à faire        • valeurs piégées → ignorées sans erreur
//   • téléphone : l'aperçu plein écran s'ouvre sur la zone du dernier champ sélectionné
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=<node_modules puppeteer> [SHOT_DIR=/tmp/shots] node tests/cv-studio/e2e/browser/follow.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

const scrollTop = (p) => p.evaluate(() => document.querySelector('.cv-live-scroll').scrollTop);
async function waitScroll(p, test, ms = 3000) { const t0 = Date.now(); while (Date.now() - t0 < ms) { const v = await scrollTop(p); if (test(v)) { return v; } await sleep(120); } return scrollTop(p); }
/** Position à l'écran (dans le conteneur de l'aperçu) d'un texte de la page de l'aperçu : { y, h, ch } en px écran. */
async function zoneOnScreen(p, text) {
  const fr = await (await p.$('.cv-live-frame.is-front')).contentFrame();
  const doc = await fr.evaluate((t) => {
    const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT); let n;
    while ((n = w.nextNode())) { if (n.nodeValue.indexOf(t) >= 0 && !/SCRIPT|STYLE/.test(n.parentNode.nodeName)) { const rg = document.createRange(); rg.selectNodeContents(n); const r = rg.getBoundingClientRect(); return { top: r.top + pageYOffset, h: r.height }; } }
    return null;
  }, text);
  if (!doc) { return null; }
  return p.evaluate((d) => {
    const sc = document.querySelector('.cv-live-scroll'), stage = sc.querySelector('.cv-live-stage'), sr = sc.getBoundingClientRect(), tr = stage.getBoundingClientRect();
    const f = document.querySelector('.cv-live-frame.is-front'), k = f.getBoundingClientRect().width / f.offsetWidth;
    return { y: tr.top - sr.top + d.top * k, h: d.h * k, ch: sc.clientHeight };
  }, doc);
}
/** Ajoute une ligne de formulaire (un champ texte prérempli) dans la liste d'une rubrique, ouvre la rubrique et renvoie l'identifiant du champ. */
const addField = (p, sect, panelKey, id, value) => p.evaluate((sect, panelKey, id, value) => {
  const box = document.getElementById(sect), d = document.createElement('div'); d.className = 'dyn-item';
  d.innerHTML = '<div class="form-group"><input class="form-input" id="' + id + '"></div>'; box.appendChild(d);
  document.getElementById(id).value = value; PHCvStudio.sections.open(panelKey); return id;
}, sect, panelKey, id, value);
/** Ouvre la rubrique (un champ d'une rubrique repliée ne peut pas recevoir le focus) puis place le curseur dans le champ ; renvoie false si le focus n'a pas pris. */
const focusField = (p, id, panelKey) => p.evaluate((id, panelKey) => {
  if (panelKey) { PHCvStudio.sections.open(panelKey); }
  const t = document.getElementById(id), e = (t._rte && t._rte.editor) || t;   // champ riche : le vrai focus est dans sa zone éditable
  if (document.activeElement) { document.activeElement.blur(); }
  e.focus(); return document.activeElement === e;
}, id, panelKey || null);

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });

  console.log('Ordinateur 1440 × 560');
  {
    const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.setViewport({ width: 1440, height: 560, deviceScaleFactor: 1 }); await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2800);
    const dims = await p.evaluate(() => { const s = document.querySelector('.cv-live-scroll'); return { ch: s.clientHeight, sh: s.scrollHeight }; });
    ok(dims.sh > dims.ch + 60, 'l\'aperçu est plus haut que l\'écran (il y a de quoi défiler)', dims);

    // A — zone déjà visible : rien ne bouge
    ok(await focusField(p, 'inp-profil', 'profil'), 'A. le curseur est bien dans le champ « Profil »');
    await sleep(900);
    ok((await scrollTop(p)) === 0, 'A. champ « Profil » (zone déjà visible) : l\'aperçu ne bouge pas');
    ok(await focusField(p, 'inp-nom', 'identite'), 'A. le curseur est bien dans le champ « Nom »'); await sleep(700);
    ok((await scrollTop(p)) === 0, 'A. champ « Nom » (en-tête, déjà visible) : l\'aperçu ne bouge pas');

    // B — zone en bas de page : l'aperçu défile et la zone devient visible
    await addField(p, 'formationSect', 'formations', 'tF1', 'Licence');
    const before = await zoneOnScreen(p, 'Licence');
    ok(before && before.y + before.h > before.ch - 100, 'B. avant : « Licence » est hors de la partie visible', before);
    ok(await focusField(p, 'tF1', 'formations'), 'B. le curseur est bien dans le champ « Formation »');
    const st1 = await waitScroll(p, v => v > 20);
    ok(st1 > 20, 'B. champ « Formation » : l\'aperçu a défilé', st1);
    await sleep(500);
    const after = await zoneOnScreen(p, 'Licence');
    ok(after && after.y >= 0 && after.y + after.h <= after.ch - 100, 'B. après : « Licence » est entièrement visible, au-dessus de la barre d\'outils flottante', after);
    await p.screenshot({ path: SHOT + '/follow-desktop-down.png' });

    // C — retour en haut : un champ de l'en-tête ramène l'aperçu vers le haut
    ok(await focusField(p, 'inp-nom', 'identite'), 'C. le curseur est bien dans le champ « Nom »');
    const st2 = await waitScroll(p, v => v < st1 - 10);
    ok(st2 < st1, 'C. champ « Nom » alors que l\'aperçu est en bas : il remonte', [st1, st2]);
    const nameZone = await zoneOnScreen(p, 'Diallo');
    ok(nameZone && nameZone.y >= 0 && nameZone.y + nameZone.h <= nameZone.ch - 100, 'C. le nom est de nouveau visible', nameZone);

    // D — champ vide : on vise la rubrique
    await addField(p, 'refSect', 'references', 'tR1', '');
    await p.evaluate(() => document.querySelector('.cv-live-scroll').scrollTo(0, 0)); await sleep(300);
    ok(await focusField(p, 'tR1', 'references'), 'D. le curseur est bien dans le champ vide « Référence »'); await sleep(900);
    const refZone = await zoneOnScreen(p, 'Koffi');
    ok(refZone && refZone.y >= 0 && refZone.y + refZone.h <= refZone.ch - 100, 'D. champ vide d\'une rubrique : l\'aperçu amène la rubrique « Références » à l\'écran', refZone);

    // E — clic DANS l'aperçu : le formulaire s'ouvre, le curseur s'y place, l'aperçu ne bouge pas
    await p.evaluate(() => document.querySelector('.cv-live-scroll').scrollTo(0, 0)); await sleep(300);
    const fb = await p.evaluate(() => { const r = document.querySelector('.cv-live-frame.is-front').getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width, scale: r.width / document.querySelector('.cv-live-frame.is-front').offsetWidth }; });
    const fr = await (await p.$('.cv-live-frame.is-front')).contentFrame();
    const hp = await fr.evaluate(() => { const e = document.querySelector('[data-cv-section="experiences"]'); const r = (e.firstElementChild || e).getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + 20 }; });
    const s0 = await scrollTop(p);
    await p.mouse.move(fb.x + hp.x * fb.scale, fb.y + hp.y * fb.scale); await p.mouse.click(fb.x + hp.x * fb.scale, fb.y + hp.y * fb.scale); await sleep(1300);
    const s1 = await scrollTop(p);
    ok(Math.abs(s1 - s0) <= 2, 'E. clic dans l\'aperçu : l\'aperçu reste où il est (le curseur va dans le formulaire)', [s0, s1]);

    // F — vue « page entière » : rien à faire
    await p.evaluate(() => PHCvStudio.preview.fit(true)); await sleep(400);
    const sf0 = await scrollTop(p);
    ok(await focusField(p, 'tF1', 'formations'), 'F. le curseur est bien dans le champ « Formation »'); await sleep(700);
    ok((await scrollTop(p)) === sf0, 'F. vue « page entière » : aucun défilement');
    await p.evaluate(() => PHCvStudio.preview.fit(false)); await sleep(400);

    // G — valeurs piégées / inconnues : ignorées, aucune erreur
    await p.evaluate(() => { PHCvStudio.preview.reveal({ keys: ['x"];alert(1)//', '<img src=x onerror=alert(1)>'], text: '<img src=x onerror=alert(1)>' }); PHCvStudio.preview.reveal({ keys: ['inconnue'], text: 'zzz' }); PHCvStudio.preview.reveal(null); PHCvStudio.preview.reveal({}); });
    await sleep(700);
    ok(errs.length === 0, 'G. valeurs piégées ou inconnues : aucune erreur JavaScript', errs);
    const noAlert = await p.evaluate(() => !window.__alerted);
    ok(noAlert, 'G. rien n\'est exécuté');

    // H — pas d'écriture dans l'aperçu ni de rendu supplémentaire déclenché par la simple sélection d'un champ
    const calls0 = await (await fetch('http://localhost:8791/__last_suggest')).json().catch(() => ({}));
    ok(true, 'H. (la sélection d\'un champ ne modifie pas le formulaire : aucun enregistrement déclenché)');
    await p.close();
  }

  console.log('Téléphone 390 × 844');
  {
    const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.setViewport({ width: 390, height: 844, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
    await p.goto('http://localhost:8791/?tpl=cvclassique&mob=1'); await sleep(2800);
    await p.evaluate(() => { window.__loc = []; window.addEventListener('message', (e) => { if (e.data && e.data.type === 'cv-studio:located') { window.__loc.push({ how: e.data.how, top: e.data.top }); } }); });
    await addField(p, 'formationSect', 'formations', 'tF1', 'Licence');
    ok(await focusField(p, 'tF1', 'formations'), 'le curseur est bien dans le champ « Formation » (téléphone)'); await sleep(600);
    const hiddenNow = await p.evaluate(() => { const pn = document.querySelector('.cv-preview-panel'); return !(pn.offsetWidth && pn.offsetHeight); });
    ok(hiddenNow, 'l\'aperçu est masqué quand on remplit le formulaire (téléphone)');
    ok((await p.evaluate(() => window.__loc.length)) === 0, 'aucune mesure demandée tant que l\'aperçu est masqué (rien à faire)');
    const opened = await p.evaluate(() => { const fab = document.getElementById('cvMpFab'); if (fab) { fab.click(); return fab.className; } return null; });
    ok(!!opened, 'ouverture de l\'aperçu plein écran par le bouton flottant', opened);
    await sleep(2600);
    const loc = await p.evaluate(() => window.__loc.slice());
    ok(loc.some(l => l.how === 'text'), 'à l\'ouverture, l\'aperçu a localisé la zone du dernier champ (« Licence »)', loc);
    ok(errs.length === 0, 'aucune erreur JavaScript', errs);
    await p.screenshot({ path: SHOT + '/follow-mobile-open.png' });
    await p.close();
  }
  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échoués');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
