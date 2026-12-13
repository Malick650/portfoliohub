// Banc d'essai navigateur : fenêtre « CV enregistré / publié » (studio.savedialog.js) — mise en page, polices, boutons, copie, sécurité.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=<node_modules puppeteer> node tests/cv-studio/e2e/browser/save-dialog.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

const OPEN = (o) => `PHCvStudio.savedialog.show(${JSON.stringify(o)})`;
const measure = () => {
  const d = document.querySelector('.cvsv-dlg'); if (!d) { return null; }
  const r = d.getBoundingClientRect(), cs = getComputedStyle, h2 = d.querySelector('h2'), btns = [...d.querySelectorAll('.cvd-actions .cvai-btn')];
  const b = (e) => { const q = e.getBoundingClientRect(), c = cs(e); return { w: q.width, h: q.height, x: q.x, y: q.y, fs: parseFloat(c.fontSize), fw: c.fontWeight, bg: c.backgroundColor, ff: c.fontFamily, r: parseFloat(c.borderTopLeftRadius), label: e.textContent.trim(), tag: e.tagName, href: e.getAttribute('href') }; };
  const link = d.querySelector('.cvsv-link'), copy = d.querySelector('.cvsv-copy');
  return {
    x: r.x, y: r.y, w: r.width, h: r.height, vw: innerWidth, vh: innerHeight,
    title: h2.textContent, h2fs: parseFloat(cs(h2).fontSize), h2fw: cs(h2).fontWeight, h2ff: cs(h2).fontFamily, bodyFf: cs(document.body).fontFamily,
    text: d.querySelector('.cvsv-text').textContent, ico: d.querySelector('.cvsv-ico').className,
    btns: btns.map(b), link: link ? { w: link.getBoundingClientRect().width, url: d.querySelector('.cvsv-url').textContent } : null, copy: copy ? b(copy) : null,
    overflowX: document.documentElement.scrollWidth > innerWidth, focus: document.activeElement && document.activeElement.textContent.trim(),
  };
};

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));

  console.log('Ordinateur 1440 × 900');
  await p.setViewport({ width: 1440, height: 900 }); await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(1200);
  await p.evaluate(OPEN({ url: 'https://exemple.test/cv/awa-diallo', payUrl: '/utilisateur/payer_cv/awa-diallo', published: false, templateChanged: false })); await sleep(300);
  let m = await p.evaluate(measure);
  ok(m && Math.abs(m.w - 560) < 1, 'fenêtre de 560 px de large', m && m.w);
  ok(m && Math.abs(m.x + m.w / 2 - m.vw / 2) < 1 && Math.abs(m.y + m.h / 2 - m.vh / 2) < 2, 'fenêtre centrée sur l\'écran (plus de bandeau pleine largeur)');
  ok(m.title === 'CV enregistré !' && /Procédez au paiement/.test(m.text), 'état « enregistré » : titre et message');
  ok(m.h2fs === 20 && Number(m.h2fw) >= 700, 'titre : 20 px gras (plus de police d\'affichage fine)', [m.h2fs, m.h2fw]);
  ok(m.h2ff === m.bodyFf, 'même famille de police que la page', [m.h2ff, m.bodyFf]);
  const prim = m.btns.find(x => /Payer pour publier/.test(x.label)), sec = m.btns.find(x => /Fermer/.test(x.label));
  ok(prim && sec && m.btns.length === 2, 'deux boutons : Fermer et continuer à éditer · Payer pour publier mon CV', m.btns.map(x => x.label));
  ok(prim && prim.tag === 'A' && prim.href === '/utilisateur/payer_cv/awa-diallo', 'le paiement est un vrai lien', prim);
  ok(prim && prim.h === 42 && sec.h === 42 && prim.r === 4, 'boutons de 42 px, angles de 4 px (gabarit des fenêtres Photo / Signature)', [prim.h, sec.h, prim.r]);
  ok(prim && prim.fs >= 15 && Number(prim.fw) >= 700 && sec.fs >= 15, 'police des boutons ≥ 15 px gras', [prim.fs, prim.fw, sec.fs]);
  ok(prim && prim.x > sec.x && Math.abs(prim.y - sec.y) < 1 && Math.abs((m.x + m.w - 20) - (prim.x + prim.w)) < 2, 'boutons alignés à droite, sur une ligne, action principale en dernier');
  ok(prim && /rgb\(79, 70, 229\)|rgb\(37, 99, 235\)/.test(prim.bg) || prim.bg !== 'rgba(0, 0, 0, 0)', 'bouton principal plein (couleur d\'accent)', prim.bg);
  ok(m.link && /exemple\.test\/cv\/awa-diallo/.test(m.link.url) && m.copy === null, 'adresse affichée ; pas de bouton Copier tant que le CV n\'est pas en ligne');
  ok(/is-ok/.test(m.ico), 'pastille verte');
  ok(!m.overflowX, 'pas de défilement horizontal');
  ok(m.btns.every(x => x.x >= m.x + 19), 'aucun bouton ne déborde de la fenêtre', m.btns.map(x => x.x - m.x));
  ok(m.focus === prim.label, 'le focus est sur l\'action principale', m.focus);
  await p.screenshot({ path: SHOT + '/save-enregistre-1440.png' });
  await p.keyboard.press('Escape'); await sleep(150);
  ok(await p.evaluate(() => !document.querySelector('.cvsv-dlg')), 'Échap ferme la fenêtre');

  console.log('Modèle changé (abonnement gratuit)');
  await p.evaluate(OPEN({ url: 'https://exemple.test/cv/awa', payUrl: '/utilisateur/payer_cv/awa', published: false, templateChanged: true })); await sleep(200);
  m = await p.evaluate(measure);
  ok(/Modèle changé/.test(m.title) && /is-warn/.test(m.ico) && m.btns.some(x => /Payer pour republier/.test(x.label)), 'état « modèle changé » : pastille orange, bouton Payer pour republier');
  await p.screenshot({ path: SHOT + '/save-modele-1440.png' });
  await p.click('.cvsv-dlg .cvai-close'); await sleep(150);
  ok(await p.evaluate(() => !document.querySelector('.cvsv-dlg')), 'le ✕ ferme la fenêtre');

  console.log('Publié');
  await p.evaluate(() => { window.__clip = null; Object.defineProperty(navigator, 'clipboard', { configurable: true, value: { writeText: (t) => { window.__clip = t; return Promise.resolve(); } } }); window.__opened = []; window.openInlinePreview = (u, t) => window.__opened.push([u, t]); });
  await p.evaluate(OPEN({ url: 'https://exemple.test/cv/awa', payUrl: '/utilisateur/payer_cv/awa', published: true, templateChanged: false })); await sleep(200);
  m = await p.evaluate(measure);
  ok(m.title === 'CV enregistré !' && /is-live/.test(m.ico) && /Partagez votre lien/.test(m.text), 'état « publié »');
  const view = m.btns.find(x => /Voir mon CV en ligne/.test(x.label));
  ok(view && view.tag === 'BUTTON', 'bouton « Voir mon CV en ligne »');
  ok(m.copy && m.copy.h === 32 && m.copy.w >= 100 && m.copy.fs >= 13, 'bouton « Copier le lien » de 32 px', m.copy);
  await p.screenshot({ path: SHOT + '/save-publie-1440.png' });
  await p.click('.cvsv-copy'); await sleep(200);
  ok(await p.evaluate(() => window.__clip) === 'https://exemple.test/cv/awa', 'l\'adresse publique est copiée');
  ok(await p.evaluate(() => document.querySelector('.cvsv-copy').textContent.trim()) === 'Lien copié', 'confirmation « Lien copié »');
  await p.evaluate(() => [...document.querySelectorAll('.cvsv-dlg .cvai-btn')].find(x => /Voir mon CV/.test(x.textContent)).click()); await sleep(200);
  ok(await p.evaluate(() => window.__opened.length === 1 && window.__opened[0][0] === 'https://exemple.test/cv/awa') && await p.evaluate(() => !document.querySelector('.cvsv-dlg')), 'ouvre l\'aperçu en ligne et ferme la fenêtre');

  console.log('Sécurité : adresses douteuses');
  await p.evaluate(OPEN({ url: 'javascript:alert(1)', payUrl: 'javascript:alert(2)', published: false })); await sleep(200);
  m = await p.evaluate(measure);
  ok(m.link === null && !m.btns.some(x => /Payer/.test(x.label)), 'adresses javascript: ignorées (ni lien, ni bouton de paiement)', m.btns.map(x => x.label));
  await p.keyboard.press('Escape'); await sleep(100);
  await p.evaluate(OPEN({ url: '//evil.test/x', payUrl: '//evil.test/p', published: false })); await sleep(150);
  ok(await p.evaluate(() => !document.querySelector('.cvsv-dlg a.cvai-primary')), 'adresse « //hôte » (protocole relatif) refusée');
  await p.evaluate(OPEN({ url: 'https://exemple.test/cv/<img src=x onerror=alert(1)>', payUrl: '/p', published: true })); await sleep(150);
  ok(await p.evaluate(() => !document.querySelector('.cvsv-dlg img')), 'aucune balise injectée par l\'adresse');
  await p.keyboard.press('Escape'); await sleep(100);

  console.log('Téléphone 390 × 800');
  await p.setViewport({ width: 390, height: 800, isMobile: true, hasTouch: true });
  await p.evaluate(OPEN({ url: 'https://exemple.test/cv/un-identifiant-assez-long-pour-deborder-awa-diallo-2026', payUrl: '/utilisateur/payer_cv/x', published: true })); await sleep(250);
  m = await p.evaluate(measure);
  ok(m && Math.abs(m.w - m.vw) < 1 && Math.abs((m.y + m.h) - m.vh) < 2, 'panneau du bas, pleine largeur (pas de vide sur les côtés)', [m.w, m.vw, m.y + m.h]);
  ok(!m.overflowX, 'pas de défilement horizontal malgré une adresse très longue');
  ok(m.btns.every(x => Math.abs(x.w - (m.w - 28)) < 2), 'boutons pleine largeur', m.btns.map(x => x.w));
  ok(m.copy && m.copy.w > 200, 'bouton Copier pleine largeur', m.copy && m.copy.w);
  await p.screenshot({ path: SHOT + '/save-publie-390.png' });

  ok(errs.length === 0, 'aucune erreur JavaScript', errs);
  await b.close();
  console.log(`\n${pass} réussis, ${fail} échoués`); process.exit(fail ? 1 : 0);
})();
