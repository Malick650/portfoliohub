// Banc d'essai navigateur : page « Mes CV » (liste à 3 présentations, menu ⋮, Renommer, Dupliquer, fenêtre « Partager »).
// Le balisage vient du VRAI composant (resources/views/user/partials/cv-list.php), la fenêtre « Partager » et son JavaScript sont
// EXTRAITS de cv-editor.php, et le CSS / JS sont ceux de public/ : rien n'est recopié (voir tests/cv-studio/e2e/render_cvlist.php).
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/cvlist.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'), http = require('http'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const BASE = 'http://localhost:8791/__cvlist?s=';
const OWN = '.cvl:not(.cvl--shared) .cvl-item:not(.cvl-item--new)';
const api = () => new Promise((res, rej) => http.get('http://localhost:8791/__cvapi', r => { let d = ''; r.on('data', c => d += c); r.on('end', () => res(JSON.parse(d))); }).on('error', rej));

/** Ouvre la page de test. `seed` : valeur de ph_cv_view posée AVANT le chargement (null = rien ; le stockage est vidé à la 1re ouverture de l'onglet). */
async function open(b, scen, w, h, seed) {
  const p = await b.newPage(); p.errs = [];
  p.on('pageerror', e => p.errs.push(e.message));
  await p.setViewport({ width: w, height: h, deviceScaleFactor: 1, isMobile: w < 1025, hasTouch: w < 1025 });
  await p.evaluateOnNewDocument(s => { try { if (!sessionStorage.getItem('__seed')) { sessionStorage.setItem('__seed', '1'); localStorage.clear(); if (s) { localStorage.setItem('ph_cv_view', s); } } } catch (e) { /* stockage indisponible */ } }, seed || null);
  await p.goto(BASE + scen, { waitUntil: 'load' });
  await sleep(250);
  return p;
}
const rect = (p, sel, i = 0) => p.evaluate((s, k) => { const e = document.querySelectorAll(s)[k]; if (!e) { return null; } const r = e.getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right, b: r.bottom }; }, sel, i);
const vis = (p, sel, i = 0) => p.evaluate((s, k) => { const e = document.querySelectorAll(s)[k]; if (!e) { return false; } const c = getComputedStyle(e), r = e.getBoundingClientRect(); return c.display !== 'none' && c.visibility !== 'hidden' && r.width > 0 && r.height > 0; }, sel, i);
const cs = (p, sel, prop, i = 0) => p.evaluate((s, q, k) => { const e = document.querySelectorAll(s)[k]; return e ? getComputedStyle(e)[q] : null; }, sel, prop, i);
const bodyMode = p => p.evaluate(() => [...document.body.classList].filter(c => /^cvl-mode-/.test(c)).join(','));
const noOverflow = p => p.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
const menuLabels = p => p.evaluate(() => [...document.querySelectorAll('.cvl-menu:not([hidden]) [data-mi]')].map(e => e.textContent.trim()));
async function until(p, fn, arg, ms = 3000) { const t = Date.now(); while (Date.now() - t < ms) { if (await p.evaluate(fn, arg)) { return true; } await sleep(60); } return false; }
const tap = (p, sel, i = 0) => p.evaluate((s, k) => document.querySelectorAll(s)[k].click(), sel, i);
const shot = (p, n) => p.screenshot({ path: SHOT + '/cvlist-' + n + '.png' });

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });

  // ═══════════════════════════ ORDINATEUR 1280 × 900 ═══════════════════════════
  console.log('Ordinateur 1280 × 900 — présentation, modes, mémorisation');
  let p = await open(b, 'normal', 1280, 900);
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  ok(!(await vis(p, '#legacyForm')) && !(await vis(p, '.cv-preview-panel')), 'page « liste » : formulaire de création et aperçu masqués');
  ok((await vis(p, '.t-list')) && !(await vis(p, '.t-edit')), 'titre « Mes CV » (et non « Créer un CV »)');
  ok(!(await vis(p, '.btn-save-topbar')), 'pas de bouton Enregistrer sur la page liste');
  ok((await bodyMode(p)) === 'cvl-mode-cards', 'présentation par défaut : cartes', await bodyMode(p));
  ok(await p.evaluate(() => document.querySelector('.cvl-switch [data-view="cards"]').getAttribute('aria-pressed') === 'true' && document.querySelectorAll('.cvl-switch [aria-pressed="true"]').length === 1), 'un seul bouton du sélecteur actif (aria-pressed)');
  ok(await p.evaluate(() => { const t = document.querySelector('.cvl-title'); return t.textContent.replace(/\s+/g, ' ').trim().replace(/^\d+ /, '') === 'CV' && /^\d+$/.test(t.querySelector('.cvl-count').textContent.trim()); }), 'en-tête de la liste : le nombre de CV (« 3 CV »), sans répéter le titre « Mes CV »');
  ok(!(await vis(p, '.dash-welcome')), 'le grand titre « Mes CV » et sa phrase d\'accroche ne sont plus répétés au-dessus de la liste');
  ok(await p.evaluate(() => [...document.querySelectorAll('.topbar *, .main *')].filter(e => e.children.length === 0 && e.offsetParent !== null && /^Mes CV$/.test(e.textContent.trim())).length === 1), '« Mes CV » n\'apparaît qu\'une seule fois (barre du haut)');
  ok(await vis(p, '.cvl-head-new'), 'bouton « Nouveau CV » dans l\'en-tête');

  // — Cartes : colonnes qui remplissent toute la largeur
  const grid = await rect(p, '.cvl:not(.cvl--shared) .cvl-grid'), content = await rect(p, '.content');
  ok(grid && Math.abs(grid.w - (content.w - 56)) <= 2, 'cartes : la grille occupe toute la largeur utile (pas de vide sur les côtés)', { grid, content });
  const ys = await p.evaluate(() => [...document.querySelectorAll('.cvl:not(.cvl--shared) .cvl-item')].map(e => Math.round(e.getBoundingClientRect().y)));
  const firstRow = ys.filter(y => y === ys[0]).length;
  ok(firstRow >= 3, 'cartes : au moins 3 colonnes à 1280 px', ys);
  const lastOfRow = await rect(p, '.cvl:not(.cvl--shared) .cvl-item', firstRow - 1);
  ok(Math.abs(lastOfRow.r - grid.r) <= 1, 'cartes : la dernière colonne touche le bord droit de la grille', { lastOfRow, grid });
  ok((await p.evaluate(() => document.querySelector('.cvl-item--new').nextElementSibling.classList.contains('cvl-item'))) && (await p.evaluate(() => document.querySelector('.cvl-grid').firstElementChild.classList.contains('cvl-item--new'))), 'la carte « Nouveau CV » vient en premier');
  ok((await cs(p, '.cvl-item--new', 'borderTopStyle')) === 'dashed', 'carte « Nouveau CV » : bordure pointillée');
  ok(await p.evaluate(() => { const e = document.querySelector('.cvl-item:not(.cvl-item--new) .cvl-act-edit'); const h = e.getBoundingClientRect().height; return h >= 32 && e.classList.contains('phb'); }), 'boutons : même gabarit « phb » que le reste du site');
  await shot(p, 'd-cards');

  // — Les autres présentations
  await tap(p, '.cvl-switch [data-view="tiles"]'); await sleep(150);
  ok((await bodyMode(p)) === 'cvl-mode-tiles' && (await p.evaluate(() => localStorage.getItem('ph_cv_view'))) === 'tiles', 'clic « Grille » : mode tuiles appliqué et mémorisé');
  ok(await p.evaluate(() => document.querySelector('.cvl-switch [data-view="tiles"]').getAttribute('aria-pressed') === 'true' && document.querySelector('.cvl-switch [data-view="cards"]').getAttribute('aria-pressed') === 'false'), 'aria-pressed suit le mode');
  ok((await cs(p, '.cvl:not(.cvl--shared) .cvl-grid', 'backgroundColor')) === 'rgb(236, 238, 245)', 'tuiles : panneau gris clair du site');
  const paper = await rect(p, OWN + ' .cvl-media');
  ok(paper && Math.abs(paper.w / paper.h - 210 / 297) < 0.02, 'tuiles : feuille au format A4 (' + (paper && (paper.w / paper.h).toFixed(3)) + ')');
  const tg = await rect(p, '.cvl:not(.cvl--shared) .cvl-grid');
  const tl = await p.evaluate(() => { const g = [...document.querySelectorAll('.cvl:not(.cvl--shared) .cvl-item')].map(e => e.getBoundingClientRect()); return { r: Math.max(...g.map(x => x.right)), n: g.filter(x => Math.abs(x.y - g[0].y) < 2).length }; });
  ok(tl.n >= 4, 'tuiles : 4 colonnes ou plus à 1280 px', tl);
  ok(await p.evaluate(() => { const e = document.querySelector('.cvl-item:not(.cvl-item--new) .cvl-act-more'); const q = e.getBoundingClientRect(); return getComputedStyle(e).display !== 'none' && q.width >= 32 && q.height >= 32; }), 'tuiles : le bouton ⋮ est toujours visible');
  ok((await cs(p, OWN + ' .cvl-act-edit', 'opacity')) === '0', 'tuiles : Modifier / Voir cachés au repos');
  await p.hover(OWN + ' .cvl-media'); await sleep(350);
  ok((await cs(p, OWN + ' .cvl-act-edit', 'opacity')) === '1' && (await cs(p, OWN + ' .cvl-act-view', 'opacity')) === '1', 'tuiles : Modifier et Voir apparaissent au survol');
  await shot(p, 'd-tiles');
  await p.mouse.move(5, 5);

  await tap(p, '.cvl-switch [data-view="rows"]'); await sleep(150);
  ok((await bodyMode(p)) === 'cvl-mode-rows', 'clic « Liste » : mode lignes');
  const rows = await p.evaluate(() => [...document.querySelectorAll('.cvl:not(.cvl--shared) .cvl-item')].map(e => { const r = e.getBoundingClientRect(); return { x: Math.round(r.x), w: Math.round(r.width), h: Math.round(r.height), y: Math.round(r.y) }; }));
  ok(rows.every(r => r.x === rows[0].x && r.w === rows[0].w) && new Set(rows.map(r => r.y)).size === rows.length, 'lignes : une ligne par CV, toutes de la même largeur', rows);
  ok(Math.abs(rows[0].w - tg.w) <= 1, 'lignes : pleine largeur de la grille', [rows[0].w, tg.w]);
  ok(rows.slice(1).filter((r, i) => i !== 2).every(r => r.h < 100), 'lignes : hauteur compacte (< 100 px)', rows.map(r => r.h));
  await shot(p, 'd-rows');

  // — Mémorisation après rechargement
  await p.reload({ waitUntil: 'load' }); await sleep(250);
  ok((await bodyMode(p)) === 'cvl-mode-rows', 'après rechargement : la présentation choisie est conservée', await bodyMode(p));
  ok(await p.evaluate(() => document.querySelector('.cvl-switch [data-view="rows"]').getAttribute('aria-pressed') === 'true'), 'après rechargement : le bon bouton est actif');
  await p.close();

  for (const [seed, expect] of [['grid', 'cvl-mode-cards'], ['list', 'cvl-mode-rows'], ['n\'importe quoi', 'cvl-mode-cards']]) {
    p = await open(b, 'normal', 1280, 900, seed);
    ok((await bodyMode(p)) === expect, 'ancienne valeur « ' + seed + ' » → ' + expect, await bodyMode(p));
    await p.close();
  }

  // ═══════════════════════════ MENU ⋮ ═══════════════════════════
  console.log('Menu ⋮ (ordinateur)');
  p = await open(b, 'normal', 1280, 900);
  const more = id => '.cvl-item[data-cv-id="' + id + '"] .cvl-act-more';
  await p.click(more(1)); await sleep(150);
  ok(JSON.stringify(await menuLabels(p)) === JSON.stringify(['Modifier', 'Voir le CV', 'Partager', 'Renommer', 'Dupliquer']), 'CV publié : Modifier · Voir le CV · Partager · Renommer · Dupliquer', await menuLabels(p));
  ok(await p.evaluate(s => document.querySelector(s).getAttribute('aria-expanded') === 'true', more(1)), 'aria-expanded = true à l\'ouverture');
  ok(await p.evaluate(() => document.activeElement && document.activeElement.getAttribute('data-mi') === 'edit'), 'le focus passe sur le premier élément du menu');
  const mr = await rect(p, '.cvl-menu'), mb = await rect(p, more(1));
  ok(mr.x >= 0 && mr.r <= 1280 && mr.b <= 900 && Math.abs(mr.r - mb.r) <= 12, 'le menu reste dans l\'écran et s\'aligne sur le bouton ⋮', { mr, mb });
  await p.keyboard.press('ArrowDown'); ok(await p.evaluate(() => document.activeElement.getAttribute('data-mi') === 'view'), 'flèche bas : élément suivant');
  await p.keyboard.press('End'); ok(await p.evaluate(() => document.activeElement.getAttribute('data-mi') === 'duplicate'), 'Fin : dernier élément');
  await p.keyboard.press('Home'); ok(await p.evaluate(() => document.activeElement.getAttribute('data-mi') === 'edit'), 'Début : premier élément');
  await p.keyboard.press('ArrowUp'); ok(await p.evaluate(() => document.activeElement.getAttribute('data-mi') === 'duplicate'), 'flèche haut au début : revient au dernier');
  await p.keyboard.press('Escape'); await sleep(100);
  ok(!(await vis(p, '.cvl-menu')) && (await p.evaluate(s => document.activeElement === document.querySelector(s) && document.querySelector(s).getAttribute('aria-expanded') === 'false', more(1))), 'Échap : le menu se ferme et le focus revient sur ⋮');
  await p.click(more(1)); await sleep(100); await p.click(more(1)); await sleep(100);
  ok(!(await vis(p, '.cvl-menu')), 'second clic sur ⋮ : le menu se ferme');
  await p.click(more(1)); await sleep(100); await p.mouse.click(700, 60); await sleep(100);
  ok(!(await vis(p, '.cvl-menu')), 'clic à côté : le menu se ferme');
  await p.click(more(3)); await sleep(100);
  ok(JSON.stringify(await menuLabels(p)) === JSON.stringify(['Voir le CV', 'Partager', 'Renommer', 'Dupliquer']), 'CV bloqué (quota) : pas de « Modifier »', await menuLabels(p));
  await p.keyboard.press('Escape');
  await p.evaluate(s => document.querySelector(s).scrollIntoView({ block: 'center' }), more(21)); await sleep(250);   // le défilement ferme un menu ouvert : on se place d'abord
  await p.click(more(21)); await sleep(100);
  ok(JSON.stringify(await menuLabels(p)) === JSON.stringify(['Modifier', 'Aperçu']), 'CV partagé en modification : Modifier · Aperçu', await menuLabels(p));
  await p.keyboard.press('Escape');
  await p.click(more(22)); await sleep(100);
  ok(JSON.stringify(await menuLabels(p)) === JSON.stringify(['Aperçu']), 'CV partagé en lecture seule : Aperçu seulement', await menuLabels(p));
  await p.keyboard.press('Escape');
  // clavier : Entrée sur ⋮
  await p.focus(more(2)); await p.keyboard.press('Enter'); await sleep(120);
  ok(await vis(p, '.cvl-menu'), 'Entrée sur ⋮ ouvre le menu');
  await p.keyboard.press('Escape');

  // — Voir / aperçu
  await p.click(more(1)); await sleep(100); await p.click('.cvl-menu [data-mi="view"]'); await sleep(100);
  let pv = await p.evaluate(() => window.__preview);
  ok(pv && pv.url === '/cv/awa-kone', 'Voir le CV publié → lien public /cv/awa-kone', pv);
  await p.click('.cvl-item[data-cv-id="2"] .cvl-act-view'); await sleep(100); pv = await p.evaluate(() => window.__preview);
  ok(pv && pv.url === '/utilisateur/cv/2/preview', 'Voir un brouillon → aperçu privé', pv);
  ok(await p.evaluate(() => document.querySelector('.cvl-item[data-cv-id="2"] .cvl-act-edit').getAttribute('href') === '/utilisateur/cv/2/edit'), 'Modifier est un vrai lien vers l\'éditeur');

  // — CV bloqué
  ok(await p.evaluate(() => { const e = document.querySelector('.cvl-item[data-cv-id="3"] .cvl-act-edit'); return e.getAttribute('aria-disabled') === 'true' && !e.getAttribute('href'); }), 'CV bloqué : « Modifier » désactivé et sans lien');
  ok(await p.evaluate(() => { const a = document.querySelector('.cvl-item[data-cv-id="3"] .cvl-pay'); return a && a.getAttribute('href') === '/utilisateur/payer_cv/fatou-sow' && /Payer pour continuer/.test(a.textContent); }), 'CV bloqué : lien « Payer pour continuer à modifier »');

  // — Renommer
  console.log('Renommer / Dupliquer');
  await p.click(more(1)); await sleep(100); await p.click('.cvl-menu [data-mi="rename"]'); await sleep(150);
  ok(await vis(p, '.cvl-dlg') && (await p.evaluate(() => document.getElementById('cvlRenameInput').value)) === 'Awa Koné', 'Renommer : fenêtre ouverte avec le nom actuel');
  ok(await p.evaluate(() => document.activeElement === document.getElementById('cvlRenameInput')), 'Renommer : le champ a le focus');
  await p.evaluate(() => { document.getElementById('cvlRenameInput').value = 'ERREUR'; });
  await p.keyboard.press('Enter'); await sleep(300);
  ok(await vis(p, '.cvl-dlg') && /permission/.test(await p.evaluate(() => document.getElementById('cvlRenameErr').textContent)), 'Renommer : une erreur serveur est affichée et la fenêtre reste ouverte');
  await p.evaluate(() => { const i = document.getElementById('cvlRenameInput'); i.value = '  CV   Marketing  2026 '; i.dispatchEvent(new Event('input', { bubbles: true })); });
  await p.keyboard.press('Enter'); await sleep(350);
  let st = await api();
  ok(!(await vis(p, '.cvl-dlg')) && st.api.renames.length === 1 && st.api.renames[0].id === 1 && st.api.renames[0].name === 'CV Marketing 2026', 'Renommer : espaces normalisés, envoyé au serveur, fenêtre fermée', st.api);
  ok((await p.evaluate(() => document.querySelector('.cvl-item[data-cv-id="1"] .cvl-name').textContent.trim())) === 'CV Marketing 2026' && (await p.evaluate(() => document.querySelector('.cvl-item[data-cv-id="1"]').getAttribute('data-name'))) === 'CV Marketing 2026', 'Renommer : le nouveau nom s\'affiche immédiatement');
  ok((await p.evaluate(() => document.getElementById('toast').textContent)) === 'CV renommé.', 'Renommer : confirmation « CV renommé. »');
  await p.click(more(2)); await sleep(100); await p.click('.cvl-menu [data-mi="rename"]'); await sleep(150);
  await p.keyboard.press('Escape'); await sleep(100);
  ok(!(await vis(p, '.cvl-dlg')), 'Renommer : Échap ferme la fenêtre');

  // — Dupliquer (la page de test n'a pas de canal temps réel : la liste se recharge)
  await p.evaluate(() => { window.__refreshed = 0; window.PH_LIVE = { broadcast() {}, refresh() { window.__refreshed++; } }; });
  await p.click(more(2)); await sleep(100); await p.click('.cvl-menu [data-mi="duplicate"]'); await sleep(400);
  st = await api();
  ok(st.api.dups === 1, 'Dupliquer : une seule requête envoyée', st.api);
  ok((await p.evaluate(() => window.__refreshed)) === 1 && (await p.evaluate(() => document.getElementById('toast').textContent)) === 'CV dupliqué.', 'Dupliquer : message + liste rafraîchie en direct');
  ok(p.errs.length === 0, 'aucune erreur JavaScript pendant le menu', p.errs);
  await p.close();

  // ═══════════════════════════ FENÊTRE « PARTAGER » ═══════════════════════════
  console.log('Fenêtre « Partager » (ordinateur)');
  p = await open(b, 'normal', 1280, 900);
  await p.click('.cvl-item[data-cv-id="1"] .cvl-act-share'); await sleep(250);
  ok(await vis(p, '.shr') && (await p.evaluate(() => document.getElementById('collabItemName').textContent)) === '« Awa Koné »', 'Partager : fenêtre ouverte avec le nom du CV');
  ok(await until(p, () => document.querySelectorAll('#collabList .collab-item').length === 2 && document.getElementById('collabCount').textContent === '2'), 'Partager : 2 personnes listées, compteur = 2');
  ok((await p.evaluate(() => document.body.style.overflow)) === 'hidden', 'Partager : la page derrière ne défile plus');
  const sh = await rect(p, '.shr');
  ok(Math.abs(sh.x + sh.w / 2 - 640) < 2 && sh.w <= 560 && sh.w >= 380, 'Partager : fenêtre centrée sur ordinateur (' + Math.round(sh.w) + ' px)', sh);
  ok(await p.evaluate(() => document.querySelectorAll('.collab-item').length === 2 && [...document.querySelectorAll('.collab-access')].map(s => s.value).join() === 'view,edit'), 'Partager : droits de chaque personne affichés (lecture / modification)');
  ok(await p.evaluate(() => document.querySelector('input[name="collabRight"]:checked').value === 'view'), 'Partager : « Lecture seule » coché par défaut');
  await shot(p, 'd-share');
  // adresse invalide
  await p.type('#collabEmailsInput', 'pas-un-email'); await p.click('#collabAddBtn');
  ok(await until(p, () => /invalide/i.test(document.getElementById('collabErrors').textContent)), 'Partager : adresse invalide → message d\'erreur');
  // plusieurs adresses séparées par virgule / point-virgule / espace + droit « modification »
  await p.evaluate(() => { document.getElementById('collabEmailsInput').value = ''; });
  await p.type('#collabEmailsInput', 'nouveau@exemple.com');
  await p.evaluate(() => document.querySelector('input[name="collabRight"][value="edit"]').click());
  await p.click('#collabAddBtn');
  ok(await until(p, () => document.getElementById('collabCount').textContent === '3'), 'Partager : adresse valide ajoutée, compteur = 3');
  st = await api();
  ok(st.collabs.length === 3 && st.collabs[2].email === 'nouveau@exemple.com' && st.collabs[2].access_level === 'edit', 'Partager : droit « Modification » transmis au serveur', st.collabs[2]);
  // modification du droit d'une personne : enregistrement automatique
  await p.select('#collabList .collab-item:nth-child(1) .collab-access', 'edit'); await sleep(350);
  st = await api();
  ok(st.collabs.find(c => c.id === 11).access_level === 'edit', 'Partager : changer le droit d\'une personne l\'enregistre aussitôt', st.collabs.find(c => c.id === 11));
  // retrait
  await p.evaluate(() => { window.__confirmed = 0; });
  await p.click('#collabList .collab-item:nth-child(1) .collab-remove'); await sleep(450);
  st = await api();
  ok((await p.evaluate(() => window.__confirmed)) === 1 && st.collabs.length === 2 && (await p.evaluate(() => document.getElementById('collabCount').textContent)) === '2', 'Partager : retirer une personne demande confirmation puis met la liste à jour', { c: st.collabs.length });
  await p.keyboard.press('Escape'); await sleep(150);
  ok(!(await vis(p, '.shr')) && (await p.evaluate(() => document.body.style.overflow)) !== 'hidden', 'Partager : Échap ferme la fenêtre et rend le défilement');
  ok(await p.evaluate(() => document.activeElement && document.activeElement.classList.contains('cvl-act-share')), 'Partager : le focus revient sur le bouton Partager');
  // depuis le menu ⋮
  await p.click(more(2)); await sleep(100); await p.click('.cvl-menu [data-mi="share"]'); await sleep(250);
  ok(await vis(p, '.shr') && (await p.evaluate(() => document.getElementById('collabItemName').textContent)) === '« Moussa Diallo »', 'Partager depuis le menu ⋮ : bon CV');
  ok(p.errs.length === 0, 'aucune erreur JavaScript pendant le partage', p.errs);
  await p.close();

  // ═══════════════════════════ AUTRES SCÉNARIOS ═══════════════════════════
  console.log('Scénarios : vide, limite, éditeur, texte hostile');
  p = await open(b, 'vide', 1280, 900);
  ok(await vis(p, '.cvl-empty') && await vis(p, '.cvl-item--new'), 'aucun CV : message d\'accueil + carte « Nouveau CV »');
  ok((await p.evaluate(() => document.querySelectorAll('.cvl--shared').length)) === 0 || !(await vis(p, '.cvl--shared')), 'aucun CV partagé : pas de rubrique « Partagés avec moi »');
  await shot(p, 'd-vide'); await p.close();

  p = await open(b, 'limite', 1280, 900);
  ok(!(await vis(p, '.cvl-item--new')) && !(await vis(p, '.cvl-head-new')), 'limite de CV atteinte : ni carte ni bouton « Nouveau CV »');
  await p.click('.cvl-item:not(.cvl-item--new) .cvl-act-more'); await sleep(100);
  ok(!(await menuLabels(p)).includes('Dupliquer'), 'limite de CV atteinte : « Dupliquer » retiré du menu', await menuLabels(p));
  await p.close();

  p = await open(b, 'editeur', 1280, 900);
  ok(!(await vis(p, '.cvl')) && await vis(p, '#legacyForm'), 'mode éditeur : la liste est masquée, le formulaire est visible');
  ok((await vis(p, '.t-edit')) && !(await vis(p, '.t-list')) && (await vis(p, '.btn-save-topbar')), 'mode éditeur : titre « Créer un CV » et bouton Enregistrer');
  await p.close();

  p = await open(b, 'xss', 1280, 900);
  ok((await p.evaluate(() => window.__xss)) === undefined, 'texte hostile : aucun script exécuté', await p.evaluate(() => window.__xss));
  ok(await p.evaluate(() => !document.querySelector('.cvl img[src="x"]') && ![...document.querySelectorAll('script')].some(s => /__xss/.test(s.textContent)) && /<img/.test(document.querySelector('.cvl-name').textContent)), 'texte hostile : affiché comme texte, jamais comme balise');
  await p.click('.cvl-item:not(.cvl-item--new) .cvl-act-more'); await sleep(120);
  ok(await p.evaluate(() => !document.querySelector('.cvl-menu img, .cvl-menu script') && window.__xss === undefined), 'texte hostile : le menu ⋮ ne l\'interprète pas non plus');
  await p.keyboard.press('Escape');
  await p.click('.cvl-item:not(.cvl-item--new) .cvl-act-share'); await sleep(250);
  ok(await p.evaluate(() => !document.querySelector('#collabItemName img') && window.__xss === undefined), 'texte hostile : la fenêtre « Partager » ne l\'interprète pas');
  await p.close();

  // — Temps réel : la zone est remplacée par le serveur → le mode choisi doit être réappliqué
  p = await open(b, 'normal', 1280, 900, 'tiles');
  ok((await bodyMode(p)) === 'cvl-mode-tiles', 'temps réel : départ en mode tuiles');
  await p.evaluate(() => {
    const z = document.querySelector('[data-live="cvCarousel"]'); const fresh = z.cloneNode(true);
    fresh.querySelectorAll('.cvl-switch button').forEach(bt => bt.setAttribute('aria-pressed', bt.getAttribute('data-view') === 'cards' ? 'true' : 'false'));
    z.innerHTML = fresh.innerHTML; z.dispatchEvent(new CustomEvent('live:updated', { bubbles: true, detail: { id: 'cvCarousel' } }));
  });
  await sleep(150);
  ok(await p.evaluate(() => document.querySelector('.cvl-switch [data-view="tiles"]').getAttribute('aria-pressed') === 'true'), 'temps réel : après remplacement de la zone, le bon bouton reste actif');
  await p.click('.cvl-switch [data-view="rows"]'); await sleep(100);
  ok((await bodyMode(p)) === 'cvl-mode-rows', 'temps réel : le sélecteur fonctionne encore après le remplacement (écouteurs délégués)');
  await p.click(more(1)); await sleep(100);
  ok(await vis(p, '.cvl-menu'), 'temps réel : le menu ⋮ fonctionne encore après le remplacement');
  await p.close();

  // ═══════════════════════════ TÉLÉPHONES 390 et 320 ═══════════════════════════
  for (const [w, h] of [[390, 844], [320, 640]]) {
    console.log('Téléphone ' + w + ' × ' + h);
    p = await open(b, 'normal', w, h);
    ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
    ok(!(await vis(p, '#legacyForm')) && (await vis(p, '.t-list')), 'liste seule : formulaire masqué, titre « Mes CV »');
    ok(!(await vis(p, '.btn-save-topbar')) && !(await vis(p, '.btn-save-topbar-icon')), 'pas de bouton Enregistrer sur la liste');
    const sw = await p.evaluate(() => [...document.querySelectorAll('.cvl-switch button')].map(e => { const r = e.getBoundingClientRect(); return { w: Math.round(r.width), h: Math.round(r.height) }; }));
    ok(sw.length === 3 && sw.every(s => s.w >= 38 && s.h >= 38), 'sélecteur : 3 boutons de 38 px minimum', sw);
    for (const mode of ['cards', 'tiles', 'rows']) {
      await tap(p, '.cvl-switch [data-view="' + mode + '"]'); await sleep(200);
      ok(await noOverflow(p), mode + ' : aucun défilement horizontal');
      const g = await rect(p, '.cvl:not(.cvl--shared) .cvl-grid'), c = await rect(p, '.content');
      ok(g && g.x >= c.x - 1 && Math.abs(g.r - (c.r - (w <= 600 ? 10 : 16))) <= 2, mode + ' : la grille occupe toute la largeur de l\'écran (aucun vide sur les côtés)', { g, c });
      const cols = await p.evaluate(() => { const g = [...document.querySelectorAll('.cvl:not(.cvl--shared) .cvl-item')].map(e => e.getBoundingClientRect()); return g.filter(x => Math.abs(x.y - g[0].y) < 2).length; });
      ok(mode === 'tiles' ? cols === 2 : cols === 1, mode + ' : ' + (mode === 'tiles' ? '2 colonnes' : '1 colonne') + ' (' + cols + ')');
      const mt = await p.evaluate(() => { const e = document.querySelector('.cvl:not(.cvl--shared) .cvl-item:not(.cvl-item--new) .cvl-act-more'); const r = e.getBoundingClientRect(); return { w: Math.round(r.width), h: Math.round(r.height), disp: getComputedStyle(e).display }; });
      ok(mt.disp !== 'none' && mt.w >= 36 && mt.h >= 36, mode + ' : bouton ⋮ visible et facile à toucher', mt);
      if (mode === 'rows') {
        ok(!(await vis(p, OWN + ' .cvl-act-edit')) && !(await vis(p, OWN + ' .cvl-act-view')), 'lignes (téléphone) : seul ⋮ reste affiché, le reste est dans le menu');
      }
      await shot(p, 'm' + w + '-' + mode);
    }
    // menu = feuille du bas
    await tap(p, '.cvl-switch [data-view="cards"]'); await sleep(150);
    await p.evaluate(() => document.querySelector('.cvl-item[data-cv-id="1"] .cvl-act-more').click()); await sleep(250);
    const ms = await rect(p, '.cvl-menu');
    ok(ms && Math.abs(ms.b - h) <= 1 && ms.x <= 1 && Math.abs(ms.w - w) <= 1, 'menu : feuille collée en bas, pleine largeur', { ms, w, h });
    ok(await vis(p, '.cvl-scrim'), 'menu : fond assombri derrière');
    ok(await p.evaluate(() => [...document.querySelectorAll('.cvl-menu [data-mi]')].every(e => e.getBoundingClientRect().height >= 44)), 'menu : lignes de 44 px minimum');
    await shot(p, 'm' + w + '-menu');
    await p.mouse.click(w / 2, 40); await sleep(150);
    ok(!(await vis(p, '.cvl-menu')) && !(await vis(p, '.cvl-scrim')), 'menu : toucher le fond le ferme');
    // fenêtre Partager = feuille du bas
    await p.evaluate(() => document.querySelector('.cvl-item[data-cv-id="1"] .cvl-act-share').click()); await sleep(350);
    const sr = await rect(p, '.shr');
    ok(sr && Math.abs(sr.b - h) <= 1 && Math.abs(sr.w - w) <= 1, 'Partager : feuille collée en bas, pleine largeur', { sr, w, h });
    ok(await p.evaluate(() => { const r = [...document.querySelectorAll('.shr-right')].map(e => e.getBoundingClientRect()); return r.length === 2 && r[1].y > r[0].y; }), 'Partager : les deux droits sont empilés');
    ok((await cs(p, '#collabEmailsInput', 'fontSize')) === '16px' || parseFloat(await cs(p, '#collabEmailsInput', 'fontSize')) >= 16, 'Partager : champ à 16 px minimum (pas de zoom automatique sur iPhone)', await cs(p, '#collabEmailsInput', 'fontSize'));
    ok(await noOverflow(p), 'Partager : aucun défilement horizontal');
    ok(await p.evaluate(() => document.activeElement !== document.getElementById('collabEmailsInput')), 'Partager : pas de focus automatique au toucher (le clavier ne cache pas la liste)');
    await shot(p, 'm' + w + '-share');
    await p.keyboard.press('Escape'); await p.close();
  }

  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échecs');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
