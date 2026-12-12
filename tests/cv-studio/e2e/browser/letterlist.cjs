// Banc d'essai navigateur : page « Mes lettres » (grille de vignettes de VRAIES lettres / liste, menu ⋮, création, Renommer, Dupliquer, Supprimer, Aperçu, Partager).
// Le balisage vient du VRAI composant (resources/views/user/partials/letter-list.php), la fenêtre « Partager » est le VRAI composant partagé
// (partials/share-modal.php + public/js/share-modal.js), CSS / JS = ceux de public/ (voir tests/cv-studio/e2e/render_letterlist.php).
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/letterlist.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'), http = require('http'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const BASE = 'http://localhost:8791/__letterlist?s=';
const OWN = '.ll:not(.ll--shared) .ll-item:not(.ll-item--new)';
const calls = () => new Promise((res, rej) => http.get('http://localhost:8791/__ltapi', r => { let d = ''; r.on('data', c => d += c); r.on('end', () => res(JSON.parse(d).calls)); }).on('error', rej));
const last = async (re) => { const c = (await calls()).filter(x => re.test(x.path)); return c[c.length - 1] || null; };

async function open(b, scen, w, h, seed, extra) {
  const p = await b.newPage(); p.errs = [];
  p.on('pageerror', e => p.errs.push(e.message));
  await p.setViewport({ width: w, height: h, deviceScaleFactor: 1, isMobile: w < 1025, hasTouch: w < 1025 });
  await p.evaluateOnNewDocument(s => {
    try { if (!sessionStorage.getItem('__seed')) { sessionStorage.setItem('__seed', '1'); localStorage.clear(); if (s) { localStorage.setItem('ph_letter_view', s); } } } catch (e) { /* stockage indisponible */ }
    window.__opened = []; window.open = function (u) { window.__opened.push(String(u)); return null; };
    // Remplace le script « temps réel » (ph_live.js), absent du banc : compte les rafraîchissements et les annonces aux autres onglets
    window.__refreshed = 0; window.__broadcasts = [];
    window.PH_LIVE = { refresh: function () { window.__refreshed++; return Promise.resolve(); }, broadcast: function (m) { window.__broadcasts.push(m); } };
  }, seed);
  await p.goto(BASE + scen + (extra || ''), { waitUntil: 'load' });
  await sleep(250);
  return p;
}
const rect = (p, sel, i = 0) => p.evaluate((s, k) => { const e = document.querySelectorAll(s)[k]; if (!e) { return null; } const r = e.getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right, b: r.bottom }; }, sel, i);
const vis = (p, sel, i = 0) => p.evaluate((s, k) => { const e = document.querySelectorAll(s)[k]; if (!e) { return false; } const c = getComputedStyle(e), r = e.getBoundingClientRect(); return c.display !== 'none' && c.visibility !== 'hidden' && r.width > 0 && r.height > 0 && !e.hidden; }, sel, i);
const cs = (p, sel, prop, i = 0) => p.evaluate((s, q, k) => { const e = document.querySelectorAll(s)[k]; return e ? getComputedStyle(e)[q] : null; }, sel, prop, i);
const bodyMode = p => p.evaluate(() => [...document.body.classList].filter(c => /^ll-mode-/.test(c)).join(','));
const noOverflow = p => p.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
const menuLabels = p => p.evaluate(() => [...document.querySelectorAll('.cvl-menu:not([hidden]) [data-mi]')].map(e => e.textContent.trim()));
async function until(p, fn, arg, ms = 3000) { const t = Date.now(); while (Date.now() - t < ms) { if (await p.evaluate(fn, arg)) { return true; } await sleep(60); } return false; }
const tap = (p, sel, i = 0) => p.evaluate((s, k) => document.querySelectorAll(s)[k].click(), sel, i);
const shot = (p, n) => p.screenshot({ path: SHOT + '/letterlist-' + n + '.png' });
const openMenu = async (p, i, root) => { await p.evaluate((s, k) => { const e = document.querySelectorAll(s)[k]; e.scrollIntoView({ block: 'center' }); }, (root || OWN) + ' .ll-more', i); await sleep(80); await tap(p, (root || OWN) + ' .ll-more', i); await sleep(380); };
const pick = async (p, key) => { await tap(p, '.cvl-menu:not([hidden]) [data-mi="' + key + '"]'); await sleep(200); };

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });

  // ═══════════════════════════ ORDINATEUR 1280 × 900 ═══════════════════════════
  console.log('Ordinateur 1280 × 900 — grille de vignettes, liste, mémorisation');
  let p = await open(b, 'normal', 1280, 900);
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  ok(await noOverflow(p), 'aucun défilement horizontal');
  ok((await bodyMode(p)) === 'll-mode-tiles', 'présentation par défaut : grille de vignettes', await bodyMode(p));
  ok(await p.evaluate(() => getComputedStyle(document.body).backgroundColor === 'rgb(243, 242, 239)'), 'page grise (comme cv.fr)');
  ok(await p.evaluate(() => document.querySelectorAll('.ll-switch button').length === 2 && document.querySelector('.ll-switch [data-view="tiles"]').getAttribute('aria-pressed') === 'true' && document.querySelector('.ll-switch [data-view="rows"]').getAttribute('aria-pressed') === 'false'), 'bascule à deux icônes : grille active, liste inactive');
  ok(await p.evaluate(() => { const a = getComputedStyle(document.querySelector('.ll-switch [data-view="tiles"]')); return a.color === 'rgb(255, 255, 255)' || /23, 61, 255/.test(a.backgroundColor + a.color); }), 'icône active en bleu');
  const sw = await rect(p, '.ll-switch'); ok(sw && sw.r > 1280 - 80, 'bascule à droite de la page', sw);
  ok((await cs(p, '.ll-item--new .ll-new', 'borderTopStyle')) === 'dashed' && (await p.evaluate(() => document.querySelector('.ll-grid').firstElementChild.classList.contains('ll-item--new'))), 'carte pointillée « Créer une nouvelle lettre de motivation » en premier');
  ok(await p.evaluate(() => document.querySelector('.ll-new-txt').textContent === 'Créer une nouvelle lettre de motivation' && !!document.querySelector('.ll-new-plus svg')), 'carte de création : texte et « + »');
  ok(await p.evaluate(() => document.querySelectorAll('.ll:not(.ll--shared) .ll-item:not(.ll-item--new)').length === 5), 'cinq lettres personnelles');
  const cols = await p.evaluate(() => { const ys = [...document.querySelectorAll('.ll:not(.ll--shared) .ll-item')].map(e => Math.round(e.getBoundingClientRect().y)); return ys.filter(y => y === ys[0]).length; });
  ok(cols >= 4, 'au moins 4 colonnes à 1280 px', cols);
  const grid = await rect(p, '.ll:not(.ll--shared) .ll-grid'), content = await rect(p, '.lt-content');
  ok(grid && content && grid.w >= content.w - 70, 'la grille occupe toute la largeur utile', { grid, content });
  // vignette = la VRAIE lettre
  ok(await until(p, () => { const f = document.querySelector('.ll-item[data-lt-id="1"] .ll-frame'); try { return f.contentDocument.body.innerText.indexOf('Banque Atlantique') > -1; } catch (e) { return false; } }, null, 8000), 'vignette de la lettre 1 : le vrai texte de la lettre est affiché');
  ok(await p.evaluate(() => { const sh = document.querySelector('.ll-item[data-lt-id="1"] .ll-sheet'); return /scale\(/.test(sh.style.transform) && sh.getAttribute('data-pw') === '794'; }), 'la feuille est réduite à la largeur de la carte (scale)');
  const med = await rect(p, OWN + ' .ll-media'); ok(med && Math.abs(med.w / med.h - 794 / 1123) < 0.03, 'vignette au format A4', med);
  const mb = await rect(p, OWN + ' .ll-more');
  ok(mb && med && mb.r <= med.r + 1 && mb.b <= med.b + 1 && med.r - mb.r < 20 && med.b - mb.b < 20, 'bouton ⋮ en bas à droite de la vignette', { mb, med });
  ok(await p.evaluate(() => document.querySelector('.ll-item[data-lt-id="1"] .ll-name').textContent.trim() === 'Lettre — Banque Atlantique' && getComputedStyle(document.querySelector('.ll-item[data-lt-id="1"] .ll-name')).fontWeight >= 600), 'titre en gras');
  ok(await p.evaluate(() => { const n = document.querySelector('.ll-item[data-lt-id="5"] .ll-name'); const a = n.querySelector('a') || n; return getComputedStyle(a).textOverflow === 'ellipsis' || getComputedStyle(n).textOverflow === 'ellipsis'; }), 'titre trop long : coupé avec des points de suspension');
  ok(await p.evaluate(() => /^Modifié /.test(document.querySelector('.ll-item[data-lt-id="1"] .ll-date').textContent.trim())), 'date : « Modifié il y a … »');
  ok(await p.evaluate(() => document.querySelector('.ll-item[data-lt-id="1"] .ll-open').getAttribute('href') === '/utilisateur/lettres/1/edit'), 'cliquer la vignette ouvre l\'éditeur de la lettre');
  ok(await p.evaluate(() => !!document.querySelector('.ll-frame[sandbox="allow-same-origin"]') && document.querySelectorAll('.ll-frame:not([sandbox])').length === 0), 'toutes les vignettes sont isolées (sandbox sans script)');
  await shot(p, 'd-tiles');

  await tap(p, '.ll-switch [data-view="rows"]'); await sleep(200);
  ok((await bodyMode(p)) === 'll-mode-rows' && (await p.evaluate(() => localStorage.getItem('ph_letter_view'))) === 'rows', 'clic « Liste » : mode lignes appliqué et mémorisé');
  ok(await p.evaluate(() => document.querySelector('.ll-switch [data-view="rows"]').getAttribute('aria-pressed') === 'true' && document.querySelector('.ll-switch [data-view="tiles"]').getAttribute('aria-pressed') === 'false'), 'la bascule suit');
  ok(await p.evaluate(() => { const r = [...document.querySelectorAll('.ll:not(.ll--shared) .ll-item:not(.ll-item--new)')].map(e => e.getBoundingClientRect().y); return new Set(r.map(Math.round)).size === r.length; }), 'liste : une ligne par lettre');
  ok(await vis(p, OWN + ' .ll-tools [data-ll-act="view"]') && await vis(p, OWN + ' .ll-tools [data-ll-act="share"]') && await vis(p, OWN + ' .ll-tools [data-ll-act="download"]') && await vis(p, OWN + ' .ll-tools .ll-ic--more'), 'liste : icônes Aperçu, Partager, Télécharger et ⋮ visibles sur la ligne');
  const mr = await rect(p, OWN + ' .ll-media'); ok(mr && mr.w <= 120, 'liste : petite vignette', mr);
  await shot(p, 'd-rows');
  await p.close();
  p = await open(b, 'normal', 1280, 900, 'rows');
  ok((await bodyMode(p)) === 'll-mode-rows', 'mémorisation : la page se rouvre en « Liste »');
  await p.close();
  p = await open(b, 'normal', 1280, 900, 'cards');
  ok((await bodyMode(p)) === 'll-mode-tiles', 'ancienne valeur ou valeur inconnue → grille (aucune erreur)');
  await p.close();

  // — Menu ⋮
  console.log('Menu ⋮ (ordinateur)');
  p = await open(b, 'normal', 1280, 900);
  await openMenu(p, 0);
  ok(await vis(p, '.cvl-menu'), 'menu : ouvert');
  ok(JSON.stringify(await menuLabels(p)) === JSON.stringify(['Modifier', 'Renommer', 'Aperçu', 'Partager', 'Dupliquer', 'Télécharger', 'Supprimer']), 'menu : Modifier · Renommer · Aperçu | Partager · Dupliquer · Télécharger | Supprimer', await menuLabels(p));
  ok(await p.evaluate(() => { const d = document.querySelector('.cvl-menu [data-mi="delete"]'); return d.classList.contains('cvl-mi--danger') && getComputedStyle(d).color === 'rgb(185, 28, 28)' && document.querySelectorAll('.cvl-menu .cvl-menu-sep').length === 2; }), 'menu : deux séparateurs, « Supprimer » en rouge');
  ok(await p.evaluate(() => document.querySelector('.ll-more[aria-expanded="true"]') !== null), 'menu : aria-expanded = true sur le bouton ⋮');
  await p.keyboard.press('Escape'); await sleep(120);
  ok(!(await vis(p, '.cvl-menu')), 'menu : Échap le ferme');
  await openMenu(p, 0); await p.mouse.click(5, 5); await sleep(150);
  ok(!(await vis(p, '.cvl-menu')), 'menu : un clic ailleurs le ferme');
  await openMenu(p, 0); await pick(p, 'edit');
  ok((await p.url()).endsWith('/utilisateur/lettres/1/edit'), 'menu → Modifier ouvre l\'éditeur de cette lettre', await p.url());
  await p.close();
  // même menu depuis le mode liste
  p = await open(b, 'normal', 1280, 900, 'rows');
  await p.evaluate(() => document.querySelectorAll('.ll:not(.ll--shared) .ll-ic--more')[0].click()); await sleep(300);
  ok(await vis(p, '.cvl-menu') && (await menuLabels(p)).length === 7, 'mode liste : le ⋮ de la ligne ouvre le même menu');
  await p.close();

  // — Aperçu, Télécharger
  console.log('Aperçu et téléchargement');
  p = await open(b, 'normal', 1280, 900);
  await tap(p, OWN + ' [data-ll-act="view"]', 0); await sleep(900);
  ok(await vis(p, '.ll-prev'), 'Aperçu : fenêtre plein écran ouverte');
  ok(await p.evaluate(() => document.querySelector('.ll-prev-ttl').textContent === 'Lettre — Banque Atlantique' && document.querySelector('.ll-prev-frame').getAttribute('src').endsWith('/utilisateur/lettres/1/preview')), 'Aperçu : titre de la lettre et page /preview');
  ok(await until(p, () => { try { return document.querySelector('.ll-prev-frame').contentDocument.body.textContent.includes('Banque Atlantique'); } catch (e) { return false; } }, null, 6000), 'Aperçu : la vraie lettre s\'affiche dans le cadre');
  ok(await p.evaluate(() => document.querySelector('.ll-prev-bar a').getAttribute('href').endsWith('/utilisateur/lettres/1/preview') && document.querySelector('.ll-prev-bar a').getAttribute('target') === '_blank'), 'Aperçu : « Nouvel onglet »');
  await shot(p, 'd-preview');
  await tap(p, '.ll-prev-bar .phb--soft'); await sleep(100);
  ok((await p.evaluate(() => window.__opened)).some(u => u.endsWith('/utilisateur/lettres/1/print')), 'Aperçu : « Télécharger » ouvre la page d\'impression (/print)');
  await p.keyboard.press('Escape'); await sleep(150);
  ok(!(await vis(p, '.ll-prev')) && (await p.evaluate(() => document.body.style.overflow)) !== 'hidden', 'Aperçu : Échap ferme et rend le défilement');
  await openMenu(p, 1); await pick(p, 'download');
  ok((await p.evaluate(() => window.__opened)).some(u => u.endsWith('/utilisateur/lettres/2/print')), 'menu → Télécharger : ouvre /utilisateur/lettres/2/print');
  await tap(p, OWN + ' [data-ll-act="download"]', 3); await sleep(100);
  ok((await p.evaluate(() => window.__opened)).some(u => u.endsWith('/utilisateur/lettres/4/print')), 'icône Télécharger de la ligne : ouvre /utilisateur/lettres/4/print');
  await openMenu(p, 2); await pick(p, 'view'); await sleep(500);
  ok(await vis(p, '.ll-prev') && (await p.evaluate(() => document.querySelector('.ll-prev-ttl').textContent)) === 'Application — Acme Ltd', 'menu → Aperçu : ouvre la fenêtre pour la bonne lettre');
  await p.keyboard.press('Escape'); await p.close();

  // — Renommer / Dupliquer / Supprimer
  console.log('Renommer, dupliquer, supprimer');
  p = await open(b, 'normal', 1280, 900);
  await openMenu(p, 0); await pick(p, 'rename');
  ok(await vis(p, '.cvl-dlg') && (await p.evaluate(() => document.getElementById('llDlgInput').value)) === 'Lettre — Banque Atlantique', 'Renommer : fenêtre avec le nom actuel');
  await p.evaluate(() => { document.getElementById('llDlgInput').value = 'ERREUR'; }); await p.click('.cvl-dlg button[type="submit"]'); await sleep(350);
  ok(await vis(p, '.cvl-dlg') && /permission/.test(await p.evaluate(() => document.querySelector('.cvl-dlg-err').textContent)), 'Renommer : refus du serveur → message dans la fenêtre, fenêtre conservée');
  await p.evaluate(() => { document.getElementById('llDlgInput').value = '  Ma   lettre   BAB '; }); await p.click('.cvl-dlg button[type="submit"]'); await sleep(400);
  let c = await last(/\/1\/rename$/);
  ok(c && c.body.name === 'Ma lettre BAB', 'Renommer : espaces réduits avant l\'envoi', c && c.body);
  ok(!(await vis(p, '.cvl-dlg')) && /renommée/.test(await p.evaluate(() => document.getElementById('toastMsg').textContent)), 'Renommer : fenêtre fermée et confirmation « Lettre renommée. »');
  ok((await p.evaluate(() => window.__refreshed)) === 1 && (await p.evaluate(() => JSON.stringify(window.__broadcasts))) === '[{"kind":"lettre"}]', 'Renommer : la liste est rafraîchie et les autres onglets sont prévenus (kind « lettre »)');
  await openMenu(p, 0); await pick(p, 'rename');
  await p.evaluate(() => { document.getElementById('llDlgInput').value = 'x'.repeat(121); }); await p.click('.cvl-dlg button[type="submit"]'); await sleep(150);
  ok(/120/.test(await p.evaluate(() => document.querySelector('.cvl-dlg-err').textContent)) && !(await last(/\/rename$/).then(x => x && x.body.name && x.body.name.length === 121)), 'Renommer : plus de 120 caractères refusé avant l\'envoi');
  await p.keyboard.press('Escape'); await sleep(100);
  ok(!(await vis(p, '.cvl-dlg')), 'Renommer : Échap ferme la fenêtre');

  await openMenu(p, 1); await pick(p, 'duplicate'); await sleep(350);
  c = await last(/\/2\/duplicate$/);
  ok(!!c && /dupliquée/.test(await p.evaluate(() => document.getElementById('toastMsg').textContent)), 'Dupliquer : requête envoyée et confirmation');
  ok((await p.evaluate(() => window.__refreshed)) === 2, 'Dupliquer : la liste est rafraîchie');

  await openMenu(p, 0); await pick(p, 'delete');
  ok(await vis(p, '.cvl-dlg') && (await p.evaluate(() => document.querySelector('.cvl-dlg h2').textContent)) === 'Supprimer cette lettre ?' && (await p.evaluate(() => document.querySelector('.cvl-dlg').textContent.includes('Lettre — Banque Atlantique') && document.querySelector('.cvl-dlg').textContent.includes('irréversible'))), 'Supprimer : fenêtre de confirmation avec le nom et la mention « irréversible »');
  ok(await p.evaluate(() => document.querySelector('.cvl-dlg button[type="submit"]').classList.contains('phb--danger-solid')), 'Supprimer : bouton de confirmation rouge');
  await p.evaluate(() => [...document.querySelectorAll('.cvl-dlg button')].find(x => x.textContent === 'Annuler').click()); await sleep(150);
  ok(!(await last(/\/1\/delete$/)) && !(await vis(p, '.cvl-dlg')), 'Supprimer : « Annuler » ne supprime rien');
  await openMenu(p, 0); await pick(p, 'delete'); await p.click('.cvl-dlg button[type="submit"]'); await sleep(350);
  ok(!!(await last(/\/1\/delete$/)) && /supprimée/.test(await p.evaluate(() => document.getElementById('toastMsg').textContent)), 'Supprimer : confirmé → requête /1/delete et message');
  await openMenu(p, 3); await pick(p, 'delete'); await p.click('.cvl-dlg button[type="submit"]'); await sleep(350);
  ok(await vis(p, '.cvl-dlg') && /introuvable/.test(await p.evaluate(() => document.querySelector('.cvl-dlg-err').textContent)), 'Supprimer : refus du serveur → message, fenêtre conservée');
  await p.keyboard.press('Escape'); await p.close();

  // — Partager
  console.log('Partager');
  p = await open(b, 'normal', 1280, 900);
  await tap(p, OWN + ' [data-ll-act="share"]', 0); await sleep(500);
  ok(await vis(p, '.shr') && (await p.evaluate(() => document.getElementById('collabTitle').textContent)) === 'Partager cette lettre', 'Partager : fenêtre « Partager cette lettre »');
  ok((await p.evaluate(() => document.getElementById('collabItemName').textContent)) === '« Lettre — Banque Atlantique »', 'Partager : nom de la lettre');
  ok(await until(p, () => document.querySelectorAll('#collabList .collab-item').length === 1), 'Partager : la personne ayant accès est listée');
  ok(await p.evaluate(() => /type=lettre|item_type=lettre/.test(performance.getEntriesByType('resource').map(e => e.name).filter(n => /collaborateurs\/list/.test(n)).join(' '))), 'Partager : la liste est demandée pour le type « lettre »');
  await p.keyboard.press('Escape'); await sleep(150);
  ok(!(await vis(p, '.shr')), 'Partager : Échap ferme');
  await openMenu(p, 1); await pick(p, 'share'); await sleep(300);
  ok(await vis(p, '.shr') && (await p.evaluate(() => document.getElementById('collabItemName').textContent)) === '« Lettre — MTN »', 'Partager depuis le menu ⋮ : bonne lettre');
  await p.keyboard.press('Escape'); await p.close();

  // — Création
  console.log('Création d\'une lettre');
  p = await open(b, 'normal', 1280, 900);
  await tap(p, '.ll-new'); await sleep(250);
  ok(await vis(p, '.ll-dlg') && (await p.evaluate(() => document.querySelector('.ll-dlg h2').textContent)) === 'Nouvelle lettre de motivation', 'Création : fenêtre ouverte depuis la carte pointillée');
  ok(await p.evaluate(() => [...document.querySelectorAll('.ll-opt b')].map(e => e.textContent).join('|') === 'Partir de zéro|À partir d’un de mes CV|Pour une offre d’emploi' && document.querySelector('input[name="llSrc"]:checked').value === 'blank'), 'Création : 3 points de départ, « Partir de zéro » coché');
  ok(await p.evaluate(() => [...document.getElementById('llLang').options].map(o => o.value).join(',') === 'fr,en,es,de,pt,it' && document.getElementById('llLang').value === 'fr'), 'Création : 6 langues, français par défaut');
  ok(!(await vis(p, '.ll-panel[data-p="cv"]')) && !(await vis(p, '.ll-panel[data-p="offre"]')), 'Création : aucun sélecteur de CV / d\'offre tant que non choisi');
  await shot(p, 'd-create');
  await p.select('#llLang', 'en'); await p.click('.ll-dlg-foot button[type="submit"]'); await sleep(500);
  c = await last(/lettres\/create$/);
  ok(c && c.body.source === 'blank' && c.body.lang === 'en' && c.body.cv_id === undefined, 'Création vierge : { source: blank, lang: en }', c && c.body);
  ok((await p.url()).endsWith('/utilisateur/lettres/77/edit'), 'Création : redirection vers l\'éditeur de la nouvelle lettre', await p.url());
  await p.close();

  p = await open(b, 'normal', 1280, 900);
  await tap(p, '.ll-new'); await sleep(250);
  await tap(p, 'input[name="llSrc"][value="cv"]'); await sleep(100);
  ok(await vis(p, '.ll-panel[data-p="cv"]') && (await p.evaluate(() => [...document.getElementById('llCv').options].map(o => o.textContent).join('|'))) === 'CV Développeuse|Awa Koné — Comptable', 'Création depuis un CV : liste des CV de l\'utilisateur');
  await p.select('#llCv', '32'); await p.click('.ll-dlg-foot button[type="submit"]'); await sleep(500);
  c = await last(/lettres\/create$/);
  ok(c && c.body.source === 'cv' && c.body.cv_id === 32, 'Création depuis un CV : { source: cv, cv_id: 32 }', c && c.body);
  await p.close();

  p = await open(b, 'normal', 1280, 900);
  await tap(p, '.ll-new'); await sleep(200);
  await tap(p, 'input[name="llSrc"][value="offre"]'); await sleep(500);
  ok(await vis(p, '.ll-panel[data-p="offre"]') && (await p.evaluate(() => document.querySelectorAll('.ll-offer').length)) === 3, 'Création depuis une offre : 3 offres listées');
  ok(await p.evaluate(() => !document.querySelector('.ll-offers img') && window.__xss === undefined), 'offre hostile : titre affiché comme texte, jamais interprété');
  await p.click('.ll-dlg-foot button[type="submit"]'); await sleep(120);
  ok(/Choisissez une offre/.test(await p.evaluate(() => document.querySelector('.ll-err').textContent)) && !(await last(/lettres\/create$/)), 'offre non choisie → message, rien n\'est envoyé');
  await p.type('#llSearch', 'compt'); await sleep(700);
  ok(await p.evaluate(() => document.querySelectorAll('.ll-offer').length === 1 && document.querySelector('.ll-offer b').textContent === 'Comptable senior'), 'recherche « compt » : une seule offre');
  c = await last(/lettres\/offres$/);
  ok(c && /q=compt/.test(c.q), 'la recherche est envoyée au serveur (q=compt)', c);
  await tap(p, '.ll-offer input'); await sleep(100); await p.select('#llCv', '31');
  await p.click('.ll-dlg-foot button[type="submit"]'); await sleep(500);
  c = await last(/lettres\/create$/);
  ok(c && c.body.source === 'offre' && c.body.offre_id === 502 && c.body.cv_id === 31, 'Création depuis une offre : { offre_id: 502, cv_id: 31 (CV joint) }', c && c.body);
  await p.close();

  p = await open(b, 'normal', 1280, 900, null, '&auto=1');
  ok(await vis(p, '.ll-dlg'), '?nouvelle=1 : la fenêtre de création s\'ouvre toute seule');
  await p.keyboard.press('Escape'); await sleep(150);
  ok(!(await vis(p, '.ll-dlg')) && (await p.evaluate(() => document.body.style.overflow)) !== 'hidden', 'Création : Échap ferme et rend le défilement');
  await p.close();

  // — Lettres partagées avec moi
  console.log('Partagées avec moi');
  p = await open(b, 'normal', 1280, 900);
  ok(await p.evaluate(() => document.querySelectorAll('.ll--shared .ll-item').length === 2 && document.querySelector('.ll--shared .ll-count').textContent.trim() === '2'), 'section « Partagées avec moi » : 2 lettres');
  ok(await p.evaluate(() => document.querySelector('.ll-item[data-lt-id="8"] .ll-open').getAttribute('href').endsWith('/8/edit') && document.querySelector('.ll-item[data-lt-id="9"] .ll-open').getAttribute('href').endsWith('/9/preview')), 'droit « Modification » : la vignette mène à l\'éditeur ; « Lecture seule » : à l\'aperçu');
  ok(await p.evaluate(() => /Lecture seule/.test(document.querySelector('.ll-item[data-lt-id="9"] .ll-date').textContent) && /Modification/.test(document.querySelector('.ll-item[data-lt-id="8"] .ll-date').textContent) && /Kofi Mensah/.test(document.querySelector('.ll-item[data-lt-id="8"] .ll-date').textContent)), 'droits et propriétaire affichés');
  await p.evaluate(() => document.querySelector('.ll-item[data-lt-id="8"] .ll-more').scrollIntoView({ block: 'center' })); await sleep(80);
  await tap(p, '.ll-item[data-lt-id="8"] .ll-more'); await sleep(200);
  ok(JSON.stringify(await menuLabels(p)) === JSON.stringify(['Modifier', 'Aperçu', 'Télécharger']), 'menu d\'une lettre partagée (modification) : pas de Partager / Renommer / Supprimer', await menuLabels(p));
  await p.keyboard.press('Escape'); await sleep(100);
  await tap(p, '.ll-item[data-lt-id="9"] .ll-more'); await sleep(200);
  ok(JSON.stringify(await menuLabels(p)) === JSON.stringify(['Aperçu', 'Télécharger']), 'menu d\'une lettre en lecture seule : Aperçu et Télécharger seulement', await menuLabels(p));
  await p.keyboard.press('Escape'); await p.close();

  // — Autres scénarios
  console.log('Cas limites');
  p = await open(b, 'vide', 1280, 900);
  ok(await p.evaluate(() => document.querySelector('.ll-empty').textContent.includes('Aucune lettre') && !!document.querySelector('.ll-item--new')), 'aucune lettre : message d\'accueil et carte « Créer »');
  await tap(p, '.ll-new'); await sleep(250); await tap(p, 'input[name="llSrc"][value="cv"]'); await sleep(100);
  ok(/Aucun CV|pas encore de CV/.test(await p.evaluate(() => document.querySelector('.ll-panel[data-p="cv"]').textContent)), 'sans CV : l\'option « depuis un CV » le dit clairement');
  await p.close();
  p = await open(b, 'limite', 1280, 900);
  ok(!(await p.evaluate(() => !!document.querySelector('.ll-item--new'))), 'limite de lettres atteinte : plus de carte « Créer »');
  await openMenu(p, 0);
  ok(!(await menuLabels(p)).includes('Dupliquer') && (await menuLabels(p)).includes('Renommer'), 'limite atteinte : « Dupliquer » n\'est plus proposé', await menuLabels(p));
  await p.close();
  p = await open(b, 'xss', 1280, 900);
  ok(await p.evaluate(() => window.__xss === undefined && !document.querySelector('.ll img') && document.querySelectorAll('.ll script').length === 1 && !document.querySelector('[onerror],[onmouseover]')), 'texte hostile : rien n\'est exécuté, aucun élément injecté', await p.evaluate(() => window.__xss));
  ok(await p.evaluate(() => document.querySelector('.ll-item[data-lt-id="1"] .ll-name').textContent.trim() === '<img src=x onerror=window.__xss=1>'), 'texte hostile : affiché tel quel, comme du texte');
  await p.close();

  // ═══════════════════════════ TÉLÉPHONE ═══════════════════════════
  for (const [w, h] of [[390, 844], [320, 640]]) {
    console.log('Téléphone ' + w + ' × ' + h);
    p = await open(b, 'normal', w, h);
    ok(p.errs.length === 0, w + ' : aucune erreur JavaScript', p.errs);
    ok(await noOverflow(p), w + ' : aucun défilement horizontal');
    const g = await rect(p, '.ll:not(.ll--shared) .ll-grid');
    ok(g && g.w >= w - 34, w + ' : la liste prend toute la largeur (pas de vide sur les côtés)', g);
    const nx = await p.evaluate(() => new Set([...document.querySelectorAll('.ll:not(.ll--shared) .ll-item')].map(e => Math.round(e.getBoundingClientRect().x))).size);
    ok(nx >= 1 && nx <= 2, w + ' : grille de 1 ou 2 colonnes', nx);
    const sb = await rect(p, '.ll-switch'); ok(sb && sb.r <= w && [...await p.evaluate(() => [...document.querySelectorAll('.ll-switch button')].map(x => x.getBoundingClientRect().height))].every(x => x >= 34), w + ' : bascule entièrement visible, zones tactiles ≥ 34 px', sb);
    const nm = await rect(p, '.ll-new'); ok(nm && nm.w >= (g ? g.w / 2 - 20 : 100), w + ' : carte pointillée bien visible', nm);
    const mo = await rect(p, OWN + ' .ll-more'); ok(mo && mo.w >= 32 && mo.r <= w, w + ' : ⋮ de la vignette de taille tactile', mo);
    await shot(p, 'm' + w + '-tiles');
    await tap(p, '.ll-switch [data-view="rows"]'); await sleep(200);
    ok(await noOverflow(p) && await vis(p, OWN + ' .ll-name') && await vis(p, OWN + ' .ll-tools'), w + ' : liste : titre et icônes visibles, aucun défilement horizontal');
    await shot(p, 'm' + w + '-rows');
    await tap(p, '.ll-switch [data-view="tiles"]'); await sleep(150);

    await openMenu(p, 0);
    const mr = await rect(p, '.cvl-menu');
    ok(mr && Math.abs(mr.r - w) <= 1 && mr.x <= 1 && Math.abs(mr.b - h) <= 2, w + ' : menu ⋮ = feuille collée en bas, pleine largeur', mr);
    ok(await vis(p, '.cvl-scrim'), w + ' : fond assombri');
    ok(await p.evaluate(() => [...document.querySelectorAll('.cvl-menu .cvl-mi')].every(e => e.getBoundingClientRect().height >= 44)), w + ' : lignes du menu ≥ 44 px');
    await tap(p, '.cvl-scrim'); await sleep(150);
    ok(!(await vis(p, '.cvl-menu')), w + ' : toucher le fond ferme le menu');

    await tap(p, '.ll-new'); await sleep(300);
    const dr = await rect(p, '.ll-dlg');
    ok(dr && Math.abs(dr.r - w) <= 1 && dr.x <= 1 && Math.abs(dr.b - h) <= 2, w + ' : création = feuille du bas pleine largeur', dr);
    ok(await p.evaluate(() => { const r = [...document.querySelectorAll('.ll-opt')].map(e => e.getBoundingClientRect()); return r.length === 3 && r[1].y > r[0].y && r[2].y > r[1].y && Math.abs(r[0].x - r[1].x) < 2; }), w + ' : les 3 choix sont empilés');
    ok(parseFloat(await cs(p, '#llLang', 'fontSize')) >= 16, w + ' : liste des langues à 16 px minimum (pas de zoom iPhone)');
    ok(await noOverflow(p), w + ' : création : aucun défilement horizontal');
    await tap(p, 'input[name="llSrc"][value="offre"]'); await sleep(500);
    ok(await vis(p, '#llSearch') && parseFloat(await cs(p, '#llSearch', 'fontSize')) >= 16 && (await rect(p, '.ll-dlg-foot')).b <= h + 1, w + ' : recherche d\'offres : champ à 16 px, boutons toujours visibles');
    await shot(p, 'm' + w + '-create');
    await p.keyboard.press('Escape'); await sleep(150);

    await tap(p, OWN + ' [data-ll-act="view"]', 0); await sleep(900);
    const pr = await rect(p, '.ll-prev');
    ok(pr && pr.w >= w - 1 && pr.h >= h - 1, w + ' : aperçu en plein écran');
    ok(await p.evaluate(() => [...document.querySelectorAll('.ll-prev-bar .phb')].every(b => b.getBoundingClientRect().width >= 38 && b.getBoundingClientRect().right <= innerWidth)), w + ' : barre de l\'aperçu : boutons tactiles, rien ne déborde');
    await shot(p, 'm' + w + '-preview');
    await p.keyboard.press('Escape'); await sleep(150);

    await tap(p, OWN + ' [data-ll-act="share"]', 0); await sleep(400);
    const sr = await rect(p, '.shr');
    ok(sr && sr.w >= w - 2, w + ' : « Partager » pleine largeur', sr);
    await p.keyboard.press('Escape'); await p.close();
  }
  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échecs');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
