// Banc d'essai navigateur : contrôles qui apparaissent au survol de l'aperçu (cadre bleu, étiquette, ⠿ ⋮) et fermeture des menus
// au clic dans l'aperçu. Vérifie surtout la TAILLE À L'ÉCRAN (l'aperçu est réduit par transform: scale → le pont compense avec --cvk).
// Repères cv.fr mesurés sur les captures : boutons 32–34 px, cadre ~1–1,5 px, étiquette lisible (≥ 12 px à l'écran).
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  for (const vw of [1440, 1100]) {
    console.log('Fenêtre ' + vw + ' px');
    const p = await b.newPage(); await p.setViewport({ width: vw, height: 900, deviceScaleFactor: 1 });
    const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2500);
    const fb = await p.evaluate(() => { const f = document.querySelector('.cv-live-frame.is-front'); const r = f.getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width, h: r.height, scale: r.width / f.offsetWidth }; });
    ok(fb.scale < 1 && fb.scale > 0.2, 'l\'aperçu est bien réduit (échelle ' + fb.scale.toFixed(2) + ')', fb);
    // survol d'une section (au milieu de la page)
    // l'iframe est sandboxée sans same-origin : on mesure via l'API Puppeteer (frame)
    const fr = await (await p.$('.cv-live-frame.is-front')).contentFrame();
    const hp = await fr.evaluate(() => { const e = document.querySelector('[data-cv-section="experiences"]'); const r = (e.firstElementChild || e).getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + Math.min(r.height / 2, 30) }; });
    await p.mouse.move(fb.x + hp.x * fb.scale, fb.y + hp.y * fb.scale); await sleep(80); await p.mouse.move(fb.x + hp.x * fb.scale + 3, fb.y + hp.y * fb.scale + 3); await sleep(250);
    const info = await fr.evaluate(() => {
      const h = document.getElementById('cv-studio-hover'); if (!h || h.style.display === 'none') { return null; }
      const k = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--cvk')) || 1;
      const btn = h.querySelector('.cvh-btn').getBoundingClientRect(), tag = h.querySelector('span'), tg = getComputedStyle(tag), hb = getComputedStyle(h);
      return { k, btnW: btn.width, btnH: btn.height, border: parseFloat(hb.borderTopWidth), font: parseFloat(tg.fontSize), nb: h.querySelectorAll('.cvh-btn').length, label: tag.textContent };
    });
    ok(!!info, 'cadre de survol affiché', info);
    if (info) {
      const s = fb.scale;                        // taille à l'écran = taille dans la page × échelle
      ok(Math.abs(info.btnW * s - 34) < 1.5 && Math.abs(info.btnH * s - 32) < 1.5, 'boutons ⠿ ⋮ de 34 × 32 px à l\'écran', { w: info.btnW * s, h: info.btnH * s });
      ok(info.border * s >= 0.9 && info.border * s <= 1.8, 'filet fin du cadre (~1 px à l\'écran, arrondi au pixel par Chrome)', info.border * s);
      ok(info.font * s >= 12.5 && info.font * s <= 13.5, 'étiquette de 13 px à l\'écran', info.font * s);
      ok(info.nb === 2, 'deux boutons : déplacer et options', info.nb);
    }
    await p.screenshot({ path: SHOT + '/hover-' + vw + '.png', clip: { x: fb.x, y: fb.y, width: fb.w, height: 420 } });
    ok(errs.length === 0, 'aucune erreur JavaScript', errs);
    await p.close();
  }
  /* ── Fermeture des volets au clic ailleurs (formulaire ET aperçu) + ⋮ de l'accordéon ── */
  {
    console.log('Volets et menus : fermeture au clic ailleurs');
    const p = await b.newPage(); await p.setViewport({ width: 1440, height: 900 });
    const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.goto('http://localhost:8791/?tpl=cvclassique&tb=1'); await sleep(2500);
    const isOpen = () => p.evaluate(() => { const pop = document.querySelector('.cv-pop'); return !!pop && !pop.hidden; });
    const fb = await p.evaluate(() => { const r = document.querySelector('.cv-live-frame.is-front').getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width }; });
    for (const name of ['models', 'font', 'spacing', 'layout', 'colors']) {
      await p.evaluate(n => document.querySelector('[data-studio="' + n + '"]').click(), name); await sleep(120);
      const was = await isOpen();
      await p.mouse.click(fb.x + fb.w / 2, fb.y + 300); await sleep(200);          // clic DANS l'aperçu (iframe)
      ok(was && !(await isOpen()), name + ' : se ferme au clic dans l\'aperçu', { was });
    }
    await p.evaluate(() => document.querySelector('[data-studio="font"]').click()); await sleep(120);
    await p.mouse.click(300, 60); await sleep(150);                                  // clic dans le formulaire
    ok(!(await isOpen()), 'police : se ferme au clic dans le formulaire');
    await p.evaluate(() => document.querySelector('[data-studio="font"]').click()); await sleep(120);
    await p.evaluate(() => document.querySelector('[data-studio="font"]').click()); await sleep(120);
    ok(!(await isOpen()), 'second clic sur le même bouton : referme');
    // menu ⋮ d'une section (formulaire) : se ferme aussi au clic dans l'aperçu
    await p.evaluate(() => document.querySelector('.cvs-acc-head.is-open .cvs-acc-more').click()); await sleep(150);
    const menuOpen = await p.evaluate(() => !!document.querySelector('.cvm'));
    await p.mouse.click(fb.x + fb.w / 2, fb.y + 300); await sleep(200);
    ok(menuOpen && !(await p.evaluate(() => !!document.querySelector('.cvm'))), 'menu ⋮ de section : se ferme au clic dans l\'aperçu', { menuOpen });
    console.log('Accordéon : ⋮ seulement sur la section dépliée');
    const acc = await p.evaluate(() => [...document.querySelectorAll('.cvs-acc-head')].map(h => ({ open: h.classList.contains('is-open'), more: getComputedStyle(h.querySelector('.cvs-acc-more')).display !== 'none' })));
    ok(acc.length > 2 && acc.every(a => a.more === a.open), 'le ⋮ est visible si et seulement si la section est dépliée', acc);
    ok(errs.length === 0, 'aucune erreur JavaScript', errs);
    await p.close();
  }
  /* ── Clic dans l'aperçu : texte → champ du formulaire ; zone vide → loupe (page entière) ── */
  {
    console.log('Aperçu : clic sur du texte ≠ zone vide (loupe)');
    const p = await b.newPage(); await p.setViewport({ width: 1440, height: 900 });
    const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2800);
    const fb = await p.evaluate(() => { const f = document.querySelector('.cv-live-frame.is-front'), r = f.getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width, h: r.height, s: r.width / f.offsetWidth }; });
    const fr = await (await p.$('.cv-live-frame.is-front')).contentFrame();
    const pt = (sel, txt) => fr.evaluate((sel, txt) => { const els = [...document.querySelectorAll(sel)].filter(e => !txt || e.textContent.indexOf(txt) !== -1); const e = els[els.length - 1]; if (!e) { return null; } const rg = document.createRange(); rg.selectNodeContents(e); const r = rg.getBoundingClientRect(); return { x: r.left + Math.min(8, r.width / 2), y: r.top + r.height / 2, hasSection: !!e.closest('[data-cv-section]') }; }, sel, txt);
    const civil = await pt('.civil-item', 'Naissance');
    ok(civil && !civil.hasSection, 'le bandeau « Naissance : … » est bien HORS de toute section (cas du défaut)', civil);
    const fitBefore = await p.evaluate(() => document.getElementById('cvLive').classList.contains('is-fit'));
    await p.mouse.move(fb.x + civil.x * fb.s, fb.y + civil.y * fb.s); await sleep(120);
    ok(await fr.evaluate(() => !document.documentElement.className.match(/cvk-zoom/)), 'sur du texte : pas de curseur loupe');
    await p.mouse.click(fb.x + civil.x * fb.s, fb.y + civil.y * fb.s); await sleep(500);
    const afterText = await p.evaluate(() => ({ fit: document.getElementById('cvLive').classList.contains('is-fit'), open: [...document.querySelectorAll('.cvs-acc-head.is-open .cvs-acc-title')].map(e => e.textContent.trim()) }));
    ok(afterText.fit === fitBefore, 'clic sur du texte : la vue « page entière » ne bascule PAS', afterText);
    ok(afterText.open.length === 1 && /personnelles/i.test(afterText.open[0]), 'clic sur du texte : le groupe « Informations personnelles » est ouvert', afterText);
    const blank = await fr.evaluate(() => { const w = document.documentElement.clientWidth; return { x: w - 3, y: 5 }; });
    await p.mouse.move(fb.x + 2, fb.y + 2); await sleep(120);
    const cur = await fr.evaluate(() => document.documentElement.className);
    ok(/cvk-zoom-in/.test(cur), 'zone vide : curseur loupe « zoom avant »', cur);
    await p.mouse.click(fb.x + 2, fb.y + 2); await sleep(500);
    ok(await p.evaluate(() => document.getElementById('cvLive').classList.contains('is-fit')), 'zone vide : bascule en « page entière »');
    const fb2 = await p.evaluate(() => { const r = document.querySelector('.cv-live-frame.is-front').getBoundingClientRect(); return { x: r.x, y: r.y }; });
    await p.mouse.move(fb2.x + 2, fb2.y + 2); await sleep(150);
    ok(/cvk-zoom-out/.test(await fr.evaluate(() => document.documentElement.className)), 'en « page entière » : curseur loupe « zoom arrière »');
    await p.mouse.click(fb2.x + 2, fb2.y + 2); await sleep(500);
    ok(!(await p.evaluate(() => document.getElementById('cvLive').classList.contains('is-fit'))), 'nouveau clic : retour à la vue normale');
    ok(await fr.evaluate(() => getComputedStyle(document.body).userSelect === 'none'), 'texte de l\'aperçu non sélectionnable');
    ok(errs.length === 0, 'aucune erreur JavaScript', errs);
    await p.close();
  }
  await b.close(); console.log('\n' + pass + ' ok, ' + fail + ' échec(s)'); process.exit(fail ? 1 : 0);
})();
