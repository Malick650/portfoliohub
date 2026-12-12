// Banc d'essai navigateur : barre du bas du téléphone (pilule de verre + arche qui glisse vers l'onglet choisi).
// Le balisage vient du VRAI composant (resources/views/user/partials/sidebar.php), CSS / JS = ceux de public/ (voir render_sidebar.php).
// Vérifie : arche pile sur l'onglet actif (4 largeurs de téléphone, tablette, paysage), ligne du bas raccordée aux pieds de l'arche,
// glissement au toucher (et sur la page suivante, depuis la position de la page précédente), feuille « Plus », page sans onglet actif,
// mouvement réduit, clavier ouvert, clic avec touche modificatrice, ordinateur (barre absente), aucune erreur JavaScript.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/tabbar.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const B = 'http://localhost:8791';
// page => rang attendu de l'onglet actif (CV 0, Portfolios 1, Offres 2, Lettre 3, « Plus » 4, aucun -1)
const PAGES = { '/utilisateur/cv': 0, '/utilisateur/portfolios': 1, '/utilisateur/offres-emploi': 2, '/utilisateur/lettres': 3, '/utilisateur/support': 4, '/utilisateur/inconnue': -1 };

async function open(b, url, w, h, opt) {
  opt = opt || {};
  const p = await b.newPage(); p.errs = [];
  p.on('pageerror', e => p.errs.push(e.message));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|404/.test(m.text())) p.errs.push(m.text()); });
  await p.setViewport({ width: w, height: h, deviceScaleFactor: 2, isMobile: w < 1025, hasTouch: w < 1025 });
  if (opt.reduce) await p.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'reduce' }]);
  if (opt.sampler) {   // enregistre la position de l'arche à chaque image dès que la page se construit
    await p.evaluateOnNewDocument(() => {
      window.__samples = []; const t0 = performance.now();
      (function f() { const a = document.querySelector('.phs-arch'); if (a) window.__samples.push([Math.round(performance.now() - t0), Math.round(a.getBoundingClientRect().x * 10) / 10]); if (performance.now() - t0 < 1500) requestAnimationFrame(f); })();
    });
  }
  await p.goto(B + url, { waitUntil: 'load' });
  return p;
}
// Mesures de la barre (coordonnées d'écran) : pilule, arche, pieds de l'arche, tronçons de ligne, onglets
const measure = p => p.evaluate(() => {
  const r = e => { const q = e.getBoundingClientRect(); return { x: q.x, y: q.y, w: q.width, h: q.height, r: q.right, b: q.bottom }; };
  const q = s => document.querySelector(s);
  const bar = q('#phsBar'); if (!bar) return null;
  const cs = getComputedStyle(bar);
  return {
    bar: r(bar), disp: cs.display, arch: r(q('.phs-arch')), cap: r(q('.phs-arch svg')), l: r(q('.phs-line--l')), rr: r(q('.phs-line--r')),
    archOp: getComputedStyle(q('.phs-arch')).opacity, i: bar.style.getPropertyValue('--i'), none: bar.classList.contains('is-none'),
    tabs: [...bar.querySelectorAll('.phs-tab')].map(t => Object.assign(r(t), { on: t.classList.contains('is-on'), act: t.classList.contains('is-active'), cur: t.getAttribute('aria-current'), tx: t.querySelector('.phs-tab-tx').scrollWidth <= t.querySelector('.phs-tab-tx').clientWidth + 1 })),
    vw: innerWidth, vh: innerHeight, docW: document.documentElement.scrollWidth, pb: parseFloat(getComputedStyle(document.body).paddingBottom),
  };
});
// La bosse (1,4 onglet) déborde de 0,2 onglet de chaque côté : on compare toujours des CENTRES (arche ↔ onglet)
const ac = m => m.arch.x + m.arch.w / 2, tc = t => t.x + t.w / 2;
const near = (a, b, t) => Math.abs(a - b) <= (t === undefined ? 1.5 : t);

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: 'shell' });

  // ── 1. Géométrie : l'arche est pile sur l'onglet actif, sur toutes les largeurs, pour toutes les pages ────────────────────────
  for (const [w, h] of [[320, 640], [360, 740], [390, 780], [428, 900], [768, 1024]]) {
    console.log('— ' + w + ' px');
    for (const [url, idx] of Object.entries(PAGES)) {
      const p = await open(b, url, w, h); await sleep(150);
      const m = await measure(p);
      const tag = w + ' px ' + url.split('/').pop();
      if (idx < 0) {
        ok(m.none && m.archOp === '0' && near(m.l.w, m.bar.w - 2, 2) && m.tabs.every(t => !t.on), tag + ' : aucun onglet actif => pas d\'arche, ligne continue', { none: m.none, op: m.archOp, lw: m.l.w, bw: m.bar.w });
      } else {
        const t = m.tabs[idx], cx = t.x + t.w / 2, ax = m.arch.x + m.arch.w / 2;
        ok(near(cx, ax, 1) && near(m.arch.w, t.w * 1.4, 1.5), tag + ' : bosse centrée sur l\'onglet ' + idx + ' (1,4 onglet de large)', { cx, ax, aw: m.arch.w, tw: t.w });
        ok(m.tabs.filter(x => x.on).length === 1 && t.on, tag + ' : un seul onglet « sous l\'arche »', m.tabs.map(x => x.on));
        ok(idx === 4 ? t.act : (t.act && t.cur === 'page'), tag + ' : onglet actif annoncé aux lecteurs d\'écran', { act: t.act, cur: t.cur });
        ok(near(m.l.r, m.cap.x + 1, 1.5) && near(m.rr.x, m.cap.r - 1, 1.5), tag + ' : lignes du bas raccordées aux pieds de la bosse', { lR: m.l.r, capX: m.cap.x, rrX: m.rr.x, capR: m.cap.r });
        ok(m.cap.b <= m.bar.b + .5 && m.cap.y >= m.bar.y && m.cap.x >= m.bar.x - 1 && m.cap.r <= m.bar.r + 1, tag + ' : la bosse reste dans la pilule (aussi pour le 1er et le dernier onglet)', { cap: m.cap, bar: m.bar });
      }
      ok(m.bar.x >= 9 && m.bar.r <= w - 9 && m.bar.w >= w - 24, tag + ' : pilule sur toute la largeur (gouttières de 10 px, pas de vide)', { x: m.bar.x, r: m.bar.r, w: m.bar.w });
      ok(m.tabs.every(t => t.h >= 44 && t.w >= 44) && m.tabs.every(t => t.tx), tag + ' : zones de toucher ≥ 44 px, libellés sans coupure', m.tabs.map(t => [Math.round(t.w), Math.round(t.h), t.tx]));
      ok(m.docW <= w, tag + ' : aucun défilement horizontal', { docW: m.docW });
      ok(m.pb >= m.bar.h + 8, tag + ' : le bas de page n\'est jamais caché par la barre', { pb: m.pb, h: m.bar.h });
      ok(p.errs.length === 0, tag + ' : aucune erreur JavaScript', p.errs);
      if (w === 390 && idx >= 0) { await p.screenshot({ path: SHOT + '/tabbar-' + idx + '.png', clip: { x: 0, y: h - 110, width: w, height: 110 } }); }
      await p.close();
    }
  }

  // ── 2. Le bas de la page défilée n'est pas recouvert ──────────────────────────────────────────────────────────────────────
  console.log('— bas de page');
  { const p = await open(b, '/utilisateur/cv', 390, 700); await p.evaluate(() => scrollTo(0, 1e5)); await sleep(150);
    const r = await p.evaluate(() => { const k = [...document.querySelectorAll('.k')].pop().getBoundingClientRect().bottom; return { k, bar: document.querySelector('#phsBar').getBoundingClientRect().top }; });
    ok(r.k <= r.bar - 8, 'dernière carte entièrement au-dessus de la barre', r); await p.close(); }

  // ── 3. Glissement au toucher, puis sur la page suivante ───────────────────────────────────────────────────────────────────
  console.log('— glissement');
  { const p = await open(b, '/utilisateur/cv', 390, 780); await sleep(200);
    const m0 = await measure(p), x0 = ac(m0), x3 = tc(m0.tabs[3]);
    await p.evaluate(() => { window.__t = []; const t0 = performance.now(); (function f() { window.__t.push(Math.round(document.querySelector('.phs-arch').getBoundingClientRect().x * 10) / 10); if (performance.now() - t0 < 140) requestAnimationFrame(f); })(); });
    const nav = p.waitForNavigation({ waitUntil: 'load' });
    await p.tap('.phs-tab[data-i="3"]');
    await sleep(40);
    const mid = await measure(p);
    ok(mid.i === '3' && mid.tabs[3].on && !mid.tabs[0].on, 'au toucher : l\'onglet et l\'arche passent tout de suite à « Lettre »', { i: mid.i });
    ok(ac(mid) > x0 + 4 && ac(mid) < x3 - 4, 'au toucher : l\'arche est EN COURS de glissement (pas de saut)', { x0, now: ac(mid), x3 });
    ok(mid.bar.y > 0 && mid.l.w > m0.l.w + 4, 'au toucher : le tronçon de ligne de gauche s\'allonge avec l\'arche', { avant: m0.l.w, maintenant: mid.l.w });
    await nav; await sleep(120);
    ok(p.url().endsWith('/utilisateur/lettres'), 'le lien est bien suivi après le glissement', p.url());
    const st = await p.evaluate(() => sessionStorage.getItem('phs.bar.i'));
    ok(st === '3', 'la position de l\'arche est mémorisée pour la page suivante', st);
    const m1 = await measure(p);
    ok(near(ac(m1), tc(m1.tabs[3]), 1) && m1.tabs[3].cur === 'page', 'page suivante : arche sur « Lettre »', { ax: ac(m1), tx: tc(m1.tabs[3]) });
    ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs); await p.close(); }

  console.log('— continuité d\'une page à l\'autre');
  { const p = await open(b, '/utilisateur/cv', 390, 780); await sleep(200);          // la page CV mémorise « arche en 0 » en la quittant
    await p.evaluateOnNewDocument(() => {
      window.__samples = []; const t0 = performance.now();
      (function f() { const a = document.querySelector('.phs-arch'); if (a) window.__samples.push([Math.round(performance.now() - t0), Math.round(a.getBoundingClientRect().x * 10) / 10, getComputedStyle(document.getElementById('phsBar')).visibility]); if (performance.now() - t0 < 1500) requestAnimationFrame(f); })();
    });
    await p.goto(B + '/utilisateur/offres-emploi', { waitUntil: 'load' }); await sleep(900);   // adresse tapée : quitte la page CV (arche en 0) => la nouvelle page démarre en 0
    const s = await p.evaluate(() => window.__samples), m = await measure(p);   // (le banc sans écran ne produit des images que par à-coups : on lit l'arrivée directement)
    const half = m.arch.w / 2, vis = s.filter(a => a[2] === 'visible'), xs = vis.map(a => a[1] + half), first = xs[0];   // échantillons = bord gauche de l'arche → centres
    ok(near(first, tc(m.tabs[0]), 2), 'la page démarre avec l\'arche là où était la page précédente (onglet CV), jamais à sa position finale d\'abord', { first, cv: tc(m.tabs[0]), echantillons: s.slice(0, 3) });
    ok(near(ac(m), tc(m.tabs[2]), 1) && xs.some(x => x > first + 10 && x < tc(m.tabs[2]) - 10), 'puis l\'arche glisse jusqu\'à « Offres » en passant par des positions intermédiaires', { first, fin: ac(m), n: xs.length });
    ok(m.tabs[2].on && !m.tabs[0].on, 'à l\'arrivée : seul « Offres » est sous l\'arche');
    ok(!(await p.evaluate(() => document.getElementById('phsBar').classList.contains('is-pending'))), 'la barre est révélée (plus « is-pending »)');
    await p.screenshot({ path: SHOT + '/tabbar-arrivee.png', clip: { x: 0, y: 670, width: 390, height: 110 } });
    ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs); await p.close(); }

  console.log('— mémoire absente / corrompue');
  for (const bad of ['abc', '99', '-3', '']) {      // la valeur est posée AVANT les scripts de la page (la page précédente n'a pas le temps de l'écraser)
    const p = await b.newPage(); p.errs = []; p.on('pageerror', e => p.errs.push(e.message));
    await p.setViewport({ width: 390, height: 780, deviceScaleFactor: 1, isMobile: true, hasTouch: true });
    await p.evaluateOnNewDocument(v => { try { sessionStorage.setItem('phs.bar.i', v); } catch (e) { /* ignoré */ } }, bad);
    await p.goto(B + '/utilisateur/lettres', { waitUntil: 'load' }); await sleep(120);
    const m = await measure(p);
    ok(m.i === '3' && near(ac(m), tc(m.tabs[3]), 1) && p.errs.length === 0, 'valeur mémorisée « ' + bad + ' » ignorée : arche directement sur « Lettre », sans erreur', { i: m.i, errs: p.errs });
    await p.close();
  }

  // ── 4. Feuille « Plus » : l'arche file vers « Plus » puis revient ─────────────────────────────────────────────────────────
  console.log('— feuille « Plus »');
  { const p = await open(b, '/utilisateur/cv', 390, 780); await sleep(200);
    await p.tap('#phsMoreBtn'); await sleep(700);
    let m = await measure(p);
    ok(m.i === '4' && m.tabs[4].on && !m.tabs[0].on && near(ac(m), tc(m.tabs[4]), 1), 'ouverture : l\'arche est sous « Plus »', { i: m.i });
    ok(await p.evaluate(() => document.getElementById('phsMoreBtn').getAttribute('aria-expanded') === 'true' && document.getElementById('phsSheet').classList.contains('is-open')), 'la feuille est ouverte');
    await p.tap('#phsSheetClose'); await sleep(700);
    m = await measure(p);
    ok(m.i === '0' && m.tabs[0].on && !m.tabs[4].on && near(ac(m), tc(m.tabs[0]), 1), 'fermeture : l\'arche revient sur l\'onglet de la page (CV)', { i: m.i });
    // lien de la feuille : on quitte la page DEPUIS « Plus » (la page suivante fait glisser l'arche depuis « Plus »)
    await p.tap('#phsMoreBtn'); await sleep(500);
    const href = await p.evaluate(() => { const a = document.querySelector('#phsSheet a[href]'); return a ? a.getAttribute('href') : null; });
    ok(!!href, 'la feuille contient au moins un lien de page', href);
    const nav = p.waitForNavigation({ waitUntil: 'load' });
    await p.evaluate(() => document.querySelector('#phsSheet a[href]').click());
    await nav; await sleep(100);
    ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs); await p.close(); }
  { const p = await open(b, '/utilisateur/support', 390, 780); await sleep(200);          // page « Plus » active
    let m = await measure(p);
    ok(m.i === '4' && m.tabs[4].on && m.tabs[4].act, 'page de la feuille « Plus » : arche sous « Plus » dès l\'ouverture');
    await p.tap('#phsMoreBtn'); await sleep(600); await p.tap('#phsSheetClose'); await sleep(600);
    m = await measure(p);
    ok(m.i === '4' && m.tabs[4].on, 'après ouverture/fermeture : l\'arche reste sous « Plus »'); await p.close(); }

  // ── 5. Retour par « Précédent » (cache du navigateur) ─────────────────────────────────────────────────────────────────────
  console.log('— retour arrière');
  { const p = await open(b, '/utilisateur/cv', 390, 780); await sleep(200);
    await p.evaluate(() => document.getElementById('phsBar').style.setProperty('--i', 2));
    await p.evaluate(() => { const e = new Event('pageshow'); e.persisted = true; window.dispatchEvent(e); }); await sleep(600);
    const m = await measure(p);
    ok(m.i === '0' && near(ac(m), tc(m.tabs[0]), 1) && m.tabs[0].on, 'pageshow (cache) : l\'arche revient à l\'onglet de la page', { i: m.i }); await p.close(); }

  // ── 6. Clic avec touche modificatrice : le navigateur garde la main (pas de glissement, pas de retard) ────────────────────
  console.log('— clic modifié');
  { const p = await open(b, '/utilisateur/cv', 390, 780); await sleep(200);
    const r = await p.evaluate(() => { const a = document.querySelector('.phs-tab[data-i="3"]'); const e = new MouseEvent('click', { bubbles: true, cancelable: true, ctrlKey: true }); a.addEventListener('click', ev => ev.preventDefault(), { once: true }); a.dispatchEvent(e); return document.getElementById('phsBar').style.getPropertyValue('--i'); });
    ok(r === '0', 'Ctrl + clic : l\'arche ne bouge pas (la page ne change pas)', r);
    const r2 = await p.evaluate(() => { const a = document.querySelector('.phs-tab[data-i="3"]'); a.addEventListener('click', ev => ev.preventDefault(), { once: true }); a.click(); return document.getElementById('phsBar').style.getPropertyValue('--i'); });
    ok(r2 === '3', 'clic simple : l\'arche part tout de suite', r2); await p.close(); }

  // ── 7. Mouvement réduit : pas d'animation, pas de retard avant le changement de page ──────────────────────────────────────
  console.log('— mouvement réduit');
  { const p = await open(b, '/utilisateur/cv', 390, 780, { reduce: true }); await sleep(200);
    const d = await p.evaluate(() => getComputedStyle(document.querySelector('.phs-arch')).transitionDuration);
    ok(parseFloat(d) < 0.02, 'durée de transition ≈ 0', d);
    const t0 = Date.now(); const nav = p.waitForNavigation({ waitUntil: 'load' }); await p.tap('.phs-tab[data-i="1"]'); await nav;
    ok(p.url().endsWith('/utilisateur/portfolios'), 'le lien est suivi'); await p.close(); }

  // ── 8. Clavier ouvert : la barre disparaît ─────────────────────────────────────────────────────────────────────────────────
  console.log('— clavier');
  { const p = await open(b, '/utilisateur/cv', 390, 780); await sleep(200);
    await p.focus('#champ'); await sleep(600);
    const m = await measure(p);
    ok(await p.evaluate(() => document.documentElement.classList.contains('phs-typing')) && m.bar.y >= m.vh, 'champ actif : la barre sort de l\'écran', { y: m.bar.y, vh: m.vh });
    await p.evaluate(() => document.activeElement.blur()); await sleep(600);
    const m2 = await measure(p);
    ok(m2.bar.y < m2.vh - 60, 'champ quitté : la barre revient', { y: m2.bar.y }); await p.close(); }

  // ── 9. Paysage : pilule basse, onglets côte à côte (icône à gauche du libellé) ───────────────────────────────────────────
  console.log('— paysage');
  for (const [w, h] of [[667, 375], [844, 390]]) {
    const p = await open(b, '/utilisateur/portfolios', w, h); await sleep(200);
    const m = await measure(p), t = m.tabs[1];
    const row = await p.evaluate(() => { const a = document.querySelector('.phs-tab[data-i="1"]'); return getComputedStyle(a).flexDirection; });
    ok(row === 'row' && m.bar.h <= 50, w + '×' + h + ' : pilule basse, icône et libellé sur une ligne', { row, h: m.bar.h });
    ok(near(m.arch.x + m.arch.w / 2, t.x + t.w / 2, 1) && m.cap.b <= m.bar.b + .5 && m.cap.y >= m.bar.y, w + '×' + h + ' : arche centrée sur l\'onglet et dans la pilule');
    ok(m.docW <= w && m.tabs.every(x => x.tx), w + '×' + h + ' : pas de débordement');
    if (w === 844) { await p.screenshot({ path: SHOT + '/tabbar-paysage.png', clip: { x: 0, y: h - 70, width: w, height: 70 } }); }
    await p.close();
  }

  // ── 10. Bouton « + » et notifications : jamais cachés par la barre ─────────────────────────────────────────────────────────
  console.log('— bouton « + »');
  { const p = await open(b, '/utilisateur/cv?o=fab', 390, 780); await sleep(200);
    const r = await p.evaluate(() => ({ fab: document.getElementById('phsFab').getBoundingClientRect().bottom, bar: document.getElementById('phsBar').getBoundingClientRect().top }));
    ok(r.fab <= r.bar - 8, 'le bouton « + » est au-dessus de la barre', r); await p.close(); }

  // ── 11. Ordinateur : pas de barre du bas ───────────────────────────────────────────────────────────────────────────────────
  console.log('— ordinateur');
  { const p = await open(b, '/utilisateur/cv', 1280, 800); await sleep(150);
    const r = await p.evaluate(() => ({ bar: getComputedStyle(document.getElementById('phsBar')).display, side: getComputedStyle(document.querySelector('.phs')).display }));
    ok(r.bar === 'none' && r.side !== 'none', 'ordinateur : barre du bas masquée, menu latéral affiché', r); await p.close(); }

  // ── 12. Page sans barre du bas (ph_nav_hide_mobile) ───────────────────────────────────────────────────────────────────────
  { const p = await open(b, '/utilisateur/cv?o=nobar', 390, 780); await sleep(150);
    const r = await p.evaluate(() => !document.getElementById('phsBar'));
    ok(r && p.errs.length === 0, 'page sans barre : rien n\'est rendu et aucun script ne plante', p.errs); await p.close(); }

  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échoués');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
