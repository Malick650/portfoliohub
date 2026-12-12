// Banc d'essai navigateur : bandeau « Votre CV est publié ! — Voir en ligne → » (resources/views/user/partials/cv-published-banner.php).
// Le VRAI composant est rendu par render_pubbanner.php avec les VRAIES feuilles public/css/ph-buttons.css et cv-studio.css.
// Vérifie : mise en page (1 ligne ordinateur, bouton dessous sur téléphone), pleine largeur, couleurs du site (aucun vert), adresse tronquée,
// clic → aperçu en ligne, texte hostile, mode éditeur compact (≥ 1025 px), aucun débordement à 1280 / 768 / 390 / 320 px.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/pubbanner.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const BASE = 'http://localhost:8791/__pubbanner';

async function open(b, w, h, scen, mode) {
  const p = await b.newPage(); p.errs = []; p.on('pageerror', e => p.errs.push(e.message));
  await p.setViewport({ width: w, height: h, deviceScaleFactor: 2, isMobile: w < 1025, hasTouch: w < 1025 });
  await p.goto(BASE + '?s=' + (scen || 'normal') + '&m=' + (mode || 'liste'), { waitUntil: 'load' }); await sleep(250);
  return p;
}
const measure = p => p.evaluate(() => {
  const q = s => document.querySelector(s), r = e => { const b = e.getBoundingClientRect(); return { x: b.x, y: b.y, w: b.width, h: b.height, r: b.right, b: b.bottom, cy: b.y + b.height / 2 }; };
  const bn = q('.cvpub'), c = q('.content'), cs = getComputedStyle(bn), cc = getComputedStyle(c);
  const url = q('.cvpub-url');
  return {
    bn: r(bn), content: r(c), pad: [parseFloat(cc.paddingLeft), parseFloat(cc.paddingRight)], ico: r(q('.cvpub-ico')), txt: r(q('.cvpub-txt')), go: r(q('.cvpub-go')), title: r(q('.cvpub-title')),
    titleText: q('.cvpub-title').textContent.trim(), urlText: url.textContent.trim(), goText: q('.cvpub-go').textContent.trim(),
    urlTrunc: url.scrollWidth > url.clientWidth, border: cs.borderTopColor, bg: cs.backgroundImage, radius: parseFloat(cs.borderTopLeftRadius), margin: [cs.marginTop, cs.marginRight, cs.marginBottom, cs.marginLeft],
    icoBg: getComputedStyle(q('.cvpub-ico')).backgroundImage, icoRadius: getComputedStyle(q('.cvpub-ico')).borderTopLeftRadius, goBg: getComputedStyle(q('.cvpub-go')).backgroundImage,
    ovf: document.documentElement.scrollWidth > innerWidth, vw: innerWidth, role: bn.getAttribute('role'),
  };
});

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });

  console.log('Ordinateur 1280 × 800 — page ordinaire');
  let p = await open(b, 1280, 800); let m = await measure(p);
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  ok(m.titleText === 'Votre CV est publié !' && m.goText === 'Voir en ligne →', 'textes d\'origine conservés (traduisibles par l\'interface)', [m.titleText, m.goText]);
  ok(m.urlText === 'portfoliohub.example/cv/awa-kone', 'le lien réel du CV est affiché (sans https://)', m.urlText);
  ok(Math.abs(m.bn.w - (m.content.w - m.pad[0] - m.pad[1])) <= 1 && Math.abs(m.bn.x - (m.content.x + m.pad[0])) <= 1, 'le bandeau occupe toute la largeur de la page (pas de vide sur les côtés)', { bn: m.bn.w, content: m.content.w });
  ok(Math.abs(m.ico.cy - m.go.cy) <= 3 && Math.abs(m.txt.cy - m.go.cy) <= 3, 'une seule ligne : pastille, textes et bouton alignés au centre');
  ok(m.go.r <= m.bn.r - 10 && m.go.x > m.txt.x, 'le bouton est à droite, à l\'intérieur du bandeau');
  ok(Math.abs(m.ico.w - 40) < 1 && m.ico.h === m.ico.w && parseFloat(m.icoRadius) >= 20 && /linear-gradient/.test(m.icoBg), 'pastille ✓ ronde de 40 px, dégradé du site');
  ok(/linear-gradient/.test(m.goBg) && Math.abs(m.go.h - 34) < 1, 'bouton « phb » principal (dégradé du site, 34 px)', [m.goBg.slice(0, 40), m.go.h]);
  ok(/23, 61, 255/.test(m.border) && !/17, 153, 142/.test(m.border + m.bg + m.icoBg), 'couleurs bleues du CV (#173dff), plus de vert ni de violet', [m.border, m.bg.slice(0, 80)]);
  ok(m.role === 'status' && m.radius === 14, 'rôle « status » (annoncé aux lecteurs d\'écran), angles de 14 px');
  ok(!m.ovf, 'aucun défilement horizontal');
  await p.screenshot({ path: SHOT + '/pubbanner-d.png', clip: { x: 0, y: 0, width: 1280, height: 260 } });
  await p.click('.cvpub-go');
  ok(await p.evaluate(() => window.__preview && window.__preview.url === '/cv/awa-kone' && window.__preview.title === 'Voir mon CV en ligne'), 'le bouton ouvre le CV public dans la fenêtre d\'aperçu', await p.evaluate(() => window.__preview));
  await p.close();

  console.log('Ordinateur 1280 — éditeur (barre compacte)');
  p = await open(b, 1280, 800, 'normal', 'editeur'); m = await measure(p);
  ok(m.margin.join(' ') === '10px 16px 0px 16px', 'éditeur : mêmes marges que les autres bandeaux de l\'éditeur', m.margin);
  ok(m.bn.h <= 56 && Math.abs(m.ico.w - 34) < 1, 'éditeur : bandeau compact (' + Math.round(m.bn.h) + ' px) pour garder la place au formulaire', [m.bn.h, m.ico.w]);
  await p.screenshot({ path: SHOT + '/pubbanner-d-editor.png', clip: { x: 0, y: 0, width: 1280, height: 200 } });
  await p.close();

  console.log('Tablette 768 × 900');
  p = await open(b, 768, 900); m = await measure(p);
  ok(Math.abs(m.ico.cy - m.go.cy) <= 3 && !m.ovf, 'tablette : une seule ligne, aucun débordement');
  ok(Math.abs(m.bn.w - (m.content.w - m.pad[0] - m.pad[1])) <= 1, 'tablette : pleine largeur');
  await p.close();

  for (const [w, h] of [[390, 844], [320, 640]]) {
    console.log('Téléphone ' + w + ' × ' + h);
    p = await open(b, w, h); m = await measure(p);
    ok(Math.abs(m.bn.w - (m.content.w - m.pad[0] - m.pad[1])) <= 1 && m.bn.x >= m.content.x, 'pleine largeur de l\'écran (aucun vide sur les côtés)', { bn: m.bn.w, content: m.content.w });
    ok(m.go.y > m.txt.b - 1, 'le bouton passe sous le texte');
    ok(Math.abs(m.go.w - (m.bn.w - 24 - 2)) <= 2 && m.go.h >= 44, 'bouton pleine largeur du bandeau, 44 px de haut (zone de toucher)', [m.go.w, m.go.h, m.bn.w]);
    ok(!m.ovf && m.bn.r <= m.vw, 'aucun défilement horizontal');
    ok(m.titleText === 'Votre CV est publié !' && Math.abs(m.ico.cy - (m.txt.y + m.txt.h / 2)) <= 4, 'pastille alignée avec le texte');
    await p.screenshot({ path: SHOT + '/pubbanner-m' + w + '.png', clip: { x: 0, y: 0, width: w, height: 300 } });
    await p.close();
  }

  console.log('Cas limites : adresse très longue, texte hostile');
  p = await open(b, 390, 844, 'long'); m = await measure(p);
  ok(m.urlTrunc && !m.ovf && m.bn.r <= m.vw, 'adresse très longue : tronquée avec « … », le bandeau ne déborde pas (téléphone)');
  ok(await p.evaluate(() => document.querySelector('.cvpub-url').getAttribute('title').length > 60), 'l\'adresse complète reste lisible au survol (title)');
  await p.close();
  p = await open(b, 1280, 800, 'long'); m = await measure(p);
  ok(!m.ovf && m.go.r <= m.bn.r && m.go.w >= 100 && Math.abs(m.ico.cy - m.go.cy) <= 3, 'adresse très longue : le bouton garde sa place, une seule ligne (ordinateur)', m.go);
  await p.close();
  p = await open(b, 1280, 800, 'xss'); await p.click('.cvpub-go'); await sleep(100);
  ok(await p.evaluate(() => window.__xss === undefined && !document.querySelector('.cvpub img')), 'identifiant hostile : aucun script exécuté, aucune balise injectée');
  ok(await p.evaluate(() => /^\/cv\/x%27/.test(window.__preview.url) && window.__preview.url.indexOf('<') < 0 && window.__preview.url.indexOf('"') < 0), 'identifiant hostile : adresse encodée avant d\'être transmise à l\'aperçu', await p.evaluate(() => window.__preview.url));
  await p.close();

  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échecs');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
