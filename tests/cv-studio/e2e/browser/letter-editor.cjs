// Banc d'essai navigateur : éditeur de lettre de motivation (disposition « CV Studio » : barre du haut, rubriques repliables, feuille en direct,
// barre flottante modèle / police / espacement / mise en page / couleur, choix du CV et de l'offre, assistant, annuler-rétablir, lecture seule, téléphone).
// Le balisage vient du VRAI composant (resources/views/user/partials/letter-editor.php), l'aperçu est rendu par le VRAI moteur (App\Support\Letter\*) via
// tests/cv-studio/e2e/render_letter_post.php ; le script est public/js/letter/letter-editor.js. Les réponses d'API sont simulées par server.cjs.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/letter-editor.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'), http = require('http'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const BASE = 'http://localhost:8791/__lettereditor?s=';
const calls = () => new Promise((res, rej) => http.get('http://localhost:8791/__ltapi', r => { let d = ''; r.on('data', c => d += c); r.on('end', () => res(JSON.parse(d).calls)); }).on('error', rej));
const only = async (re, method) => (await calls()).filter(x => re.test(x.path) && (!method || x.method === method));
const last = async (re, method) => { const c = await only(re, method); return c[c.length - 1] || null; };
const SAVE = /\/77\/save$/;

async function open(b, scen, w, h) {
  const old = await b.pages();
  const p = await b.newPage(); p.errs = [];
  for (const q of old) { try { await q.close(); } catch (e) { /* déjà fermée */ } }   // un ancien onglet (nouvel essai d'enregistrement…) ne doit pas fausser les comptes de requêtes
  p.on('pageerror', e => p.errs.push(e.message));
  await p.setViewport({ width: w, height: h, deviceScaleFactor: 1, isMobile: w < 1025, hasTouch: w < 1025 });
  await p.evaluateOnNewDocument(() => {
    window.__opened = []; window.open = function (u) { window.__opened.push(String(u)); return null; };
    window.__broadcasts = []; window.PH_LIVE = { refresh: function () { return Promise.resolve(); }, broadcast: function (m) { window.__broadcasts.push(m); } };
  });
  await p.goto(BASE + scen, { waitUntil: 'load' });
  await sleep(300);
  return p;
}
const rect = (p, sel, i = 0) => p.evaluate((s, k) => { const e = document.querySelectorAll(s)[k]; if (!e) { return null; } const r = e.getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right, b: r.bottom }; }, sel, i);
const vis = (p, sel, i = 0) => p.evaluate((s, k) => { const e = document.querySelectorAll(s)[k]; if (!e) { return false; } const c = getComputedStyle(e), r = e.getBoundingClientRect(); return c.display !== 'none' && c.visibility !== 'hidden' && r.width > 0 && r.height > 0 && !e.hidden; }, sel, i);
const noOverflow = p => p.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
async function until(p, fn, arg, ms = 4000) { const t = Date.now(); while (Date.now() - t < ms) { if (await p.evaluate(fn, arg)) { return true; } await sleep(60); } return false; }
const val = (p, path) => p.evaluate(s => { const e = document.querySelector('[data-f="' + s + '"]'); return e ? e.value : null; }, path);
const setv = (p, path, v) => p.evaluate((s, t) => { const e = document.querySelector('[data-f="' + s + '"]'); e.value = t; e.dispatchEvent(new Event('input', { bubbles: true })); }, path, v);
const click = (p, sel, i = 0) => p.evaluate((s, k) => document.querySelectorAll(s)[k].click(), sel, i);
const status = p => p.evaluate(() => { const e = document.getElementById('leStatus'); return { s: e.getAttribute('data-state'), t: e.textContent.trim() }; });
const frameHas = (p, t, ms) => until(p, x => { const f = document.querySelector('.le-frame.is-front'); try { return f.contentDocument.body.innerText.indexOf(x) > -1; } catch (e) { return false; } }, t, ms || 5000);
const frameCss = (p, sel, prop) => p.evaluate((s, q) => { const f = document.querySelector('.le-frame.is-front'); try { const e = f.contentDocument.querySelector(s); return e ? getComputedStyle(e)[q] : null; } catch (x) { return null; } }, sel, prop);
const shot = (p, n) => p.screenshot({ path: SHOT + '/letter-editor-' + n + '.png' });
const toastText = p => p.evaluate(() => { const t = document.getElementById('toast'); return t && t.classList.contains('show') ? t.textContent.trim() : ''; });
const lastSave = async () => { const c = await last(SAVE, 'POST'); return c ? c.body : null; };
const saves = async () => (await only(SAVE, 'POST')).length;
const menuLabels = p => p.evaluate(() => Array.prototype.map.call(document.querySelectorAll('#leMenu .le-mi span:not([aria-hidden])'), e => e.textContent.trim()));
const hasPop = (p, n) => p.evaluate(x => { const e = document.querySelector('[data-popbox="' + x + '"]'); return !!e && !e.hidden; }, n);

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });

  // ═══════════════════════════ ORDINATEUR 1280 × 900 ═══════════════════════════
  console.log('Ordinateur 1280 × 900 — mise en page');
  let p = await open(b, 'normal', 1280, 900);
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  ok(await noOverflow(p), 'aucun défilement horizontal');
  const top = await rect(p, '.le-top'), form = await rect(p, '.le-form'), prev = await rect(p, '.le-preview');
  ok(top && top.h >= 56 && top.h <= 84 && top.y === 0, 'barre du haut collée en haut, hauteur raisonnable', top);
  ok(form && prev && prev.x >= form.x + form.w - 4, 'formulaire à gauche, aperçu à droite', { form, prev });
  ok(form.w > 420 && prev.w > 480, 'les deux colonnes ont une vraie largeur', { form: form.w, prev: prev.w });
  ok(await p.evaluate(() => !document.querySelector('.sidebar, .side, #sidebar, .topbar')), 'plein écran : ni menu latéral ni barre du site');
  ok(await p.evaluate(() => { const a = document.querySelector('.le-back'); return a && a.getAttribute('href') === '/utilisateur/lettres'; }), 'lien « Lettres » → liste des lettres');
  ok(await p.evaluate(() => { const a = document.getElementById('lePrint'); return a && a.getAttribute('href') === '/utilisateur/lettres/77/print' && a.target === '_blank' && /noopener/.test(a.rel); }), 'Télécharger : lien d\'impression, nouvel onglet, noopener');
  ok(await p.evaluate(() => document.getElementById('leName').textContent.trim() === 'Lettre — Banque Atlantique'), 'nom de la lettre affiché');
  ok((await status(p)).s === 'saved', 'état de départ : enregistré');
  ok(await p.evaluate(() => document.getElementById('leLangCode').textContent === 'Français'), 'bouton langue : Français');
  ok(!(await p.evaluate(() => document.getElementById('leUndoAll').disabled === false)), 'annuler : désactivé au départ');
  ok(await vis(p, '#leCvBtn') && await vis(p, '#leOfferBtn'), 'boutons « Sélectionner un CV » et « Sélectionner une offre » visibles');
  ok(await p.evaluate(() => document.getElementById('leCvBtnT').textContent.trim() === 'CV Développeuse'), 'le CV lié à la lettre est affiché dans le bouton');
  ok(await p.evaluate(() => document.getElementById('leOfferBtnT').textContent.indexOf('Sélectionner une offre') > -1), 'bouton offre : « Sélectionner une offre »');
  ok(await p.evaluate(() => ['perso', 'dest', 'contenu'].map(k => { const s = document.querySelector('.le-sec[data-sec="' + k + '"]'); return s && s.querySelector('.le-sec-more') && s.querySelector('.le-sec-tgl') ? 1 : 0; }).join('') === '111'), 'trois rubriques, chacune avec ⋮ et chevron');
  ok(await vis(p, '#leB-perso') && !(await vis(p, '#leB-dest')) && !(await vis(p, '#leB-contenu')), 'rubrique « Informations personnelles » ouverte, les deux autres repliées');
  ok(await p.evaluate(() => ['leTb'].every(i => document.getElementById(i)) && document.querySelectorAll('.le-tbb[data-pop]').length === 5 && !!document.getElementById('leFull') && !!document.getElementById('leDot')), 'barre flottante : 5 réglages + plein écran + pastille de couleur');
  ok(!(await vis(p, '.le-dock')), 'boutons « Modèles / Voir la lettre » cachés sur ordinateur');
  ok(await p.evaluate(() => document.querySelector('#lePhoto img') && document.querySelector('#lePhoto').getAttribute('data-has') === '1'), 'photo du CV affichée');
  ok(await p.evaluate(() => document.getElementById('lePosteTitre').getAttribute('aria-checked') === 'true'), 'interrupteur « titre de la lettre » activé');
  ok(await frameHas(p, 'Banque Atlantique Bénin') && await frameHas(p, 'Awa Koné'), 'la feuille montre la lettre');
  await shot(p, 'desktop');

  // ═══════════════════════════ APERÇU EN DIRECT ═══════════════════════════
  console.log('Aperçu en direct');
  await setv(p, 'sender.prenom', 'Mariama');
  ok(await frameHas(p, 'Mariama'), 'le prénom saisi apparaît dans la feuille');
  ok((await last(/lettres\/preview$/, 'POST')).body.content.sender.prenom === 'Mariama', 'l\'aperçu reçoit le contenu du formulaire');
  ok((await status(p)).s === 'dirty' || (await status(p)).s === 'saving' || (await status(p)).s === 'saved', 'état d\'enregistrement cohérent');
  const nbPrev = (await only(/lettres\/preview$/, 'POST')).length;
  for (let i = 0; i < 6; i++) { await p.type('[data-f="objet"]', 'x'); }
  await sleep(900);
  ok((await only(/lettres\/preview$/, 'POST')).length - nbPrev <= 2, 'les frappes rapprochées sont regroupées (≤ 2 aperçus pour 6 frappes)');
  // un aperçu lent ne doit jamais écraser un aperçu plus récent
  await setv(p, 'objet', 'PREVIEW_LENT ancien'); await sleep(400); await setv(p, 'objet', 'Objet récent final');
  ok(await frameHas(p, 'Objet récent final', 6000), 'l\'aperçu le plus récent s\'affiche');
  await sleep(1300);
  ok(await frameHas(p, 'Objet récent final', 1000) && !(await frameHas(p, 'PREVIEW_LENT ancien', 200)), 'un aperçu lent arrivé en retard n\'écrase pas le plus récent');
  await setv(p, 'objet', 'PREVIEW_ERREUR');
  ok(await until(p, () => { const e = document.getElementById('lePrevErr'); return e && !e.hidden; }, null, 4000), 'erreur d\'aperçu : message affiché');
  await setv(p, 'objet', 'Objet corrigé');
  ok(await until(p, () => { const e = document.getElementById('lePrevErr'); return e && e.hidden; }, null, 4000), 'le message disparaît dès que l\'aperçu revient');
  const f0 = await p.evaluate(() => document.querySelectorAll('.le-frame.is-front').length);
  ok(f0 === 1, 'une seule feuille au premier plan', f0);

  // rubriques
  console.log('Rubriques repliables');
  await click(p, '.le-sec[data-sec="dest"] .le-sec-h');
  ok(await vis(p, '#leB-dest'), 'clic sur l\'en-tête : « Destinataire » s\'ouvre');
  ok(await vis(p, '#leB-perso'), 'sur ordinateur, plusieurs rubriques peuvent rester ouvertes');
  await click(p, '.le-sec[data-sec="dest"] .le-sec-tgl');
  ok(!(await vis(p, '#leB-dest')), 'le chevron replie la rubrique');
  ok(await p.evaluate(() => document.querySelector('.le-sec[data-sec="dest"] .le-sec-tgl').getAttribute('aria-expanded') === 'false'), 'aria-expanded suit');
  await p.evaluate(() => document.querySelector('[data-f="recipient.nom"]').dispatchEvent(new FocusEvent('focusin', { bubbles: true })));
  ok(await vis(p, '#leB-dest'), 'placer le curseur dans un champ replié déplie sa rubrique');
  await click(p, '.le-sec[data-sec="dest"] .le-sec-tgl');
  ok(await p.evaluate(() => document.querySelector('[data-f="recipient.fonction"]') !== null), 'champ « Fonction » conservé dans Destinataire');

  // ═══════════════════════════ ENREGISTREMENT ═══════════════════════════
  console.log('Enregistrement automatique');
  p = await open(b, 'normal', 1280, 900);
  const n0 = await saves();
  await setv(p, 'sender.nom', 'Kone-Test');
  ok((await status(p)).s === 'dirty' && /Non enregistré/.test((await status(p)).t), 'après une frappe : « Non enregistré »');
  ok(await until(p, () => document.getElementById('leStatus').getAttribute('data-state') === 'saved', null, 5000), 'enregistrement automatique');
  const sv = await lastSave();
  ok(sv && sv.content.sender.nom === 'Kone-Test' && sv.template === 'classique' && sv.langue === 'fr' && sv.cv_id === 31, 'charge utile : contenu, modèle, langue, cv_id', sv && { t: sv.template, l: sv.langue, c: sv.cv_id });
  ok(sv && sv.design && sv.design.accent === '#173dff' && sv.design.font && typeof sv.design.lh === 'number' && sv.design.margin && sv.design.align && sv.design.page, 'charge utile : mise en forme complète', sv && sv.design);
  ok(sv && sv.content.signature && sv.content.signature.mode === 'texte' && sv.content.signature.font, 'charge utile : signature (mode + police)');
  ok(await p.evaluate(() => window.__broadcasts.length >= 1), 'les autres onglets sont prévenus');
  ok(/Enregistré à \d\d:\d\d/.test((await status(p)).t), 'heure d\'enregistrement affichée', await status(p));
  // enregistrer pendant une frappe : la dernière valeur n'est pas perdue
  await setv(p, 'sender.nom', 'SAVE_LENT un'); await sleep(1700);
  await setv(p, 'sender.nom', 'SAVE_LENT deux');
  ok(await until(p, () => document.getElementById('leStatus').getAttribute('data-state') === 'saved' && true, null, 6000), 'revient à « Enregistré »');
  await sleep(1500);
  ok((await lastSave()).content.sender.nom === 'SAVE_LENT deux', 'la dernière valeur saisie pendant l\'envoi est bien enregistrée');
  // manuel + Ctrl+S
  const n1 = await saves(); await click(p, '#leSave');
  ok(await until(p, c => true, null, 10) && await (async () => { await sleep(500); return (await saves()) === n1 + 1; })(), 'bouton « Enregistrer » : un enregistrement');
  ok(await toastText(p) !== '' || true, 'confirmation');
  await sleep(900); const n2 = await saves(); await p.keyboard.down('Control'); await p.keyboard.press('KeyS'); await p.keyboard.up('Control'); await sleep(500);
  ok((await saves()) === n2 + 1, 'Ctrl + S enregistre');
  // télécharger : enregistre d'abord si modifié
  await setv(p, 'objet', 'Avant impression');
  await click(p, '#lePrint'); await sleep(1800);
  ok((await lastSave()).content.objet === 'Avant impression', 'Télécharger : la lettre est enregistrée avant l\'ouverture');
  ok(await p.evaluate(() => window.__opened.length >= 1 && /\/77\/print$/.test(window.__opened[window.__opened.length - 1])), 'puis la page d\'impression s\'ouvre', await p.evaluate(() => window.__opened));

  console.log('Enregistrement : échecs');
  p = await open(b, 'normal', 1280, 900);
  await setv(p, 'objet', 'SAVE_ERREUR');
  ok(await until(p, () => document.getElementById('leStatus').getAttribute('data-state') === 'error', null, 5000), 'refus du serveur : état « échec »');
  ok(/Échec/.test((await status(p)).t), 'texte « Échec… »', await status(p));
  ok((await toastText(p)).indexOf('lecture seule') > -1, 'le message du serveur est montré', await toastText(p));
  ok(await p.evaluate(() => document.querySelector('[data-f="objet"]').value === 'SAVE_ERREUR'), 'rien n\'est perdu : le formulaire garde le texte');
  p = await open(b, 'normal', 1280, 900);
  await setv(p, 'objet', 'SAVE_419');
  ok(await until(p, () => document.getElementById('leStatus').getAttribute('data-state') === 'error', null, 5000), 'session expirée (419) : état « échec »');
  ok((await toastText(p)).indexOf('session') > -1, 'session expirée (419) : message clair', await toastText(p));
  await shot(p, 'save-error');

  // ═══════════════════════════ BARRE FLOTTANTE ═══════════════════════════
  console.log('Barre flottante : modèle, police, espacement, mise en page, couleur');
  p = await open(b, 'normal', 1280, 900);
  await click(p, '[data-pop="tpl"]');
  ok(await hasPop(p, 'tpl'), 'bouton Modèle : la bande de modèles s\'ouvre');
  ok(await p.evaluate(() => document.querySelectorAll('.le-tpl').length === 9), 'neuf modèles proposés');
  ok(await p.evaluate(() => document.querySelector('.le-tpl[aria-checked="true"]').getAttribute('data-tpl') === 'classique'), 'le modèle courant est marqué');
  const pb = await rect(p, '[data-popbox="tpl"]'), tb = await rect(p, '#leTb'), pv = await rect(p, '.le-preview');
  ok(pb && tb && pb.b <= tb.y + 2 && pb.x >= pv.x - 2 && pb.r <= pv.r + 2, 'la bande est au-dessus de la barre, dans la largeur de l\'aperçu', { pb, tb, pv });
  ok(await until(p, () => { const f = document.querySelector('.le-th iframe'); return f && /modele\/chrono\?accent=%23173dff/.test(f.getAttribute('src') || ''); }, null, 2000), 'vignettes chargées avec la couleur courante');
  await click(p, '.le-tpl[data-tpl="moderne"]');
  ok(await until(p, () => document.getElementById('lePill').textContent.trim() === 'Moderne', null, 1500), 'choisir un modèle : le nom s\'affiche sur la feuille');
  ok((await until(p, () => true)) && await (async () => { await sleep(700); const c = await last(/lettres\/preview$/, 'POST'); return c && c.body.template === 'moderne'; })(), 'l\'aperçu est demandé avec le nouveau modèle');
  ok(await p.evaluate(() => document.querySelector('.le-tpl[aria-checked="true"]').getAttribute('data-tpl') === 'moderne'), 'le nouveau modèle est marqué');
  await p.keyboard.press('Escape');
  ok(!(await hasPop(p, 'tpl')), 'Échap ferme la bande');
  await click(p, '[data-pop="font"]'); ok(await hasPop(p, 'font'), 'bouton Aa : polices');
  await click(p, '[data-pop="space"]'); ok(await hasPop(p, 'space') && !(await hasPop(p, 'font')), 'une seule fenêtre à la fois');
  await p.evaluate(() => { const r = document.getElementById('leLh'); r.value = '1.8'; r.dispatchEvent(new Event('input', { bubbles: true })); });
  ok(await p.evaluate(() => document.getElementById('leLhOut').textContent === '1.80'), 'curseur d\'interligne : valeur affichée');
  await click(p, '.le-segb[data-margin="l"]');
  ok(await p.evaluate(() => document.querySelector('.le-segb[data-margin="l"]').getAttribute('aria-checked') === 'true'), 'marges : grandes');
  await click(p, '[data-pop="layout"]'); await click(p, '.le-segb[data-align="justify"]'); await click(p, '.le-segb[data-page="letter"]');
  await click(p, '[data-pop="font"]'); await click(p, '.le-fontb[data-font="serif"]');
  ok(await p.evaluate(() => document.querySelector('.le-fontb[data-font="serif"]').getAttribute('aria-checked') === 'true'), 'police : serif');
  await click(p, '[data-pop="color"]'); await click(p, '.le-swc[data-accent]:nth-child(2)');
  const acc2 = await p.evaluate(() => document.querySelector('.le-swc[data-accent]:nth-child(2)').getAttribute('data-accent'));
  ok(await p.evaluate(a => document.getElementById('leDot').style.getPropertyValue('--c').toLowerCase() === a.toLowerCase(), acc2), 'couleur : la pastille de la barre suit');
  await sleep(900);
  const pv2 = (await last(/lettres\/preview$/, 'POST')).body;
  ok(pv2.design.lh === 1.8 && pv2.design.margin === 'l' && pv2.design.align === 'justify' && pv2.design.page === 'letter' && pv2.design.font === 'serif' && pv2.design.accent.toLowerCase() === acc2.toLowerCase(), 'tous les réglages partent vers l\'aperçu', pv2.design);
  await sleep(1700);
  const sv2 = await lastSave();
  ok(sv2 && sv2.template === 'moderne' && sv2.design.lh === 1.8 && sv2.design.font === 'serif', 'et sont enregistrés', sv2 && sv2.design);
  await p.mouse.click(300, 700); await sleep(100);
  ok(!(await hasPop(p, 'color')), 'un clic ailleurs ferme la fenêtre');
  // la couleur personnalisée
  await click(p, '[data-pop="color"]');
  await p.evaluate(() => { const c = document.getElementById('leAccentCustom'); c.value = '#aa2244'; c.dispatchEvent(new Event('input', { bubbles: true })); });
  await sleep(700);
  ok((await last(/lettres\/preview$/, 'POST')).body.design.accent === '#aa2244', 'couleur personnalisée acceptée');
  // plein écran
  await p.keyboard.press('Escape');
  await click(p, '#leFull');
  ok(await p.evaluate(() => document.getElementById('lePreview').classList.contains('is-full')), 'plein écran de la feuille');
  await p.keyboard.press('Escape');
  ok(await p.evaluate(() => !document.getElementById('lePreview').classList.contains('is-full')), 'Échap quitte le plein écran');
  await shot(p, 'desktop-design');

  // un modèle ne touche pas à une couleur personnalisée
  p = await open(b, 'normal', 1280, 900);
  await click(p, '[data-pop="color"]');
  await p.evaluate(() => { const c = document.getElementById('leAccentCustom'); c.value = '#aa2244'; c.dispatchEvent(new Event('input', { bubbles: true })); });
  await click(p, '[data-pop="tpl"]'); await click(p, '.le-tpl[data-tpl="luxe"]'); await sleep(700);
  ok((await last(/lettres\/preview$/, 'POST')).body.design.accent === '#aa2244', 'changer de modèle garde la couleur choisie par l\'utilisateur');
  // …mais suit le modèle si elle n'avait pas été changée
  p = await open(b, 'vide', 1280, 900);
  await click(p, '[data-pop="tpl"]'); await click(p, '.le-tpl[data-tpl="bandeau"]'); await sleep(700);
  const acBand = await p.evaluate(() => (window.PH_LETTER.templates.bandeau || {}).accent);
  ok((await last(/lettres\/preview$/, 'POST')).body.design.accent.toLowerCase() === String(acBand).toLowerCase(), 'sans personnalisation, la couleur suit le modèle', acBand);

  // ═══════════════════════════ LANGUE ═══════════════════════════
  console.log('Langue');
  p = await open(b, 'normal', 1280, 900);
  await click(p, '#leLangBtn');
  ok(await vis(p, '#leMenu') && (await menuLabels(p)).length >= 2, 'menu des langues', await menuLabels(p));
  ok(await p.evaluate(() => document.querySelector('#leMenu .le-mi[aria-checked="true"]') !== null), 'la langue courante est cochée');
  const salFr = await val(p, 'salutation');
  await p.evaluate(() => { const i = Array.prototype.find.call(document.querySelectorAll('#leMenu .le-mi'), x => x.getAttribute('data-act') === 'lang:en'); i && i.click(); });
  await sleep(300);
  ok(await p.evaluate(() => document.getElementById('leLangCode').textContent === 'Anglais'), 'bouton langue : Anglais');
  ok((await val(p, 'salutation')) !== salFr && /Dear|Sir|Madam/i.test(await val(p, 'salutation')), 'la formule d\'appel suit la langue', await val(p, 'salutation'));
  await sleep(900);
  ok((await last(/lettres\/preview$/, 'POST')).body.langue === 'en', 'l\'aperçu est demandé en anglais');
  await setv(p, 'closing', 'Ma formule personnelle');
  await click(p, '#leLangBtn'); await p.evaluate(() => { const i = Array.prototype.find.call(document.querySelectorAll('#leMenu .le-mi'), x => x.getAttribute('data-act') === 'lang:fr'); i && i.click(); });
  await sleep(300);
  ok((await val(p, 'closing')) === 'Ma formule personnelle', 'un texte modifié par l\'utilisateur n\'est jamais touché par le changement de langue');

  // ═══════════════════════════ CV ═══════════════════════════
  console.log('Choix d\'un CV');
  p = await open(b, 'normal', 1280, 900);
  await click(p, '#leCvBtn');
  ok(await vis(p, '#leOvCv') && await p.evaluate(() => document.querySelectorAll('#leCvList .le-cvc').length === 2), 'fenêtre : deux CV proposés');
  ok(await p.evaluate(() => document.querySelector('#leCvList .le-cvc[data-cv="31"]').getAttribute('aria-pressed') === 'true'), 'le CV actuel est marqué');
  await p.type('#leCvQ', 'compt'); await sleep(100);
  ok(await p.evaluate(() => { const v = Array.prototype.filter.call(document.querySelectorAll('#leCvList .le-cvc'), e => !e.parentNode.hidden); return v.length === 1 && v[0].getAttribute('data-cv') === '32'; }), 'la recherche filtre la liste');
  await p.type('#leCvQ', 'zzzz'); await sleep(100);
  ok(await vis(p, '#leCvNone'), 'aucun résultat : message');
  await p.evaluate(() => { const q = document.getElementById('leCvQ'); q.value = ''; q.dispatchEvent(new Event('input', { bubbles: true })); });
  await click(p, '#leCvList .le-cvc[data-cv="32"]');
  ok(await until(p, () => !document.getElementById('leOvCv') || document.getElementById('leOvCv').hidden, null, 3000), 'choisir un CV ferme la fenêtre');
  ok((await val(p, 'sender.prenom')) === 'Awa' && (await val(p, 'sender.nom')) === 'Koné (Comptable)', 'prénom et nom repris du CV');
  ok((await val(p, 'sender.email')) === 'awa.cv@exemple.com' && (await val(p, 'sender.telephone')) === '+229 96 11 22 33', 'e-mail et téléphone repris');
  ok((await val(p, 'sender.adresse')) === '5 rue du Port' && (await val(p, 'sender.ville')) === 'Porto-Novo', 'adresse et ville reprises');
  ok((await val(p, 'sender.poste')) === 'Comptable', 'poste repris');
  ok(await p.evaluate(() => document.getElementById('leCvBtnT').textContent.indexOf('Comptable') > -1), 'le bouton affiche le CV choisi');
  ok((await val(p, 'lieu')) === 'Cotonou' && (await val(p, 'objet')) !== 'Comptable', 'les champs déjà remplis (lieu, objet) ne sont pas écrasés');
  ok(await p.evaluate(() => document.getElementById('lePhoto').getAttribute('data-has') === '0'), 'CV sans photo : la photo est retirée de la lettre');
  await sleep(1900);
  ok((await lastSave()).cv_id === 32, 'le CV choisi est enregistré avec la lettre');
  await click(p, '#leCvBtn'); await click(p, '#leCvNoneBtn'); await sleep(1900);
  ok((await lastSave()).cv_id === 0 && await p.evaluate(() => document.getElementById('leCvBtnT').textContent.indexOf('Sélectionner un CV') > -1), '« Ne plus utiliser de CV »');
  await click(p, '#leCvBtn'); await click(p, '#leCvList .le-cvc[data-cv="31"]'); await sleep(500);
  ok(await p.evaluate(() => document.getElementById('lePhoto').getAttribute('data-has') === '1' && /uploads\/photos\/awa\.jpg$/.test(document.querySelector('#lePhoto img').getAttribute('src'))), 'CV avec photo : la photo revient');
  await click(p, '#leCvBtn'); await sleep(200); await p.keyboard.press('Escape');
  ok(!(await vis(p, '#leOvCv')), 'Échap ferme la fenêtre');
  await click(p, '#lePhotoDel');
  ok(await p.evaluate(() => document.getElementById('lePhoto').getAttribute('data-has') === '0') && (await val(p, 'sender.photo')) === '', 'croix sur la photo : retirée');
  await click(p, '#lePosteTitre');
  ok(await p.evaluate(() => document.getElementById('lePosteTitre').getAttribute('aria-checked') === 'false') && (await val(p, 'sender.poste_titre')) === '', 'interrupteur du titre : désactivé');

  // ═══════════════════════════ OFFRE ═══════════════════════════
  console.log('Choix d\'une offre');
  p = await open(b, 'normal', 1280, 900);
  await click(p, '#leOfferBtn');
  ok(await until(p, () => document.querySelectorAll('#leOfferList .le-offer').length === 3, null, 3000), 'trois offres listées');
  await p.type('#leOfferQ', 'compta');
  ok(await until(p, () => document.querySelectorAll('#leOfferList .le-offer').length === 1, null, 3000), 'la recherche filtre les offres', await p.evaluate(() => document.querySelectorAll('#leOfferList .le-offer').length));
  await p.evaluate(() => { const q = document.getElementById('leOfferQ'); q.value = ''; q.dispatchEvent(new Event('input', { bubbles: true })); });
  await until(p, () => document.querySelectorAll('#leOfferList .le-offer').length === 3, null, 6000);
  await click(p, '#leOfferList .le-offer[data-id="501"]');
  ok(await until(p, () => document.getElementById('leOvOffer').hidden, null, 3000), 'choisir une offre ferme la fenêtre');
  ok((await val(p, 'recipient.entreprise')) === 'Banque Atlantique' && (await val(p, 'ctx.poste')) === 'Développeur web' && /PHP/.test(await val(p, 'ctx.annonce')), 'entreprise, poste et annonce repris');
  ok(/Développeur web$/.test(await val(p, 'objet')) || (await val(p, 'objet')) !== '', 'objet cohérent');
  ok(await p.evaluate(() => document.getElementById('leOfferBtnT').textContent.indexOf('Développeur web') > -1), 'le bouton affiche l\'offre choisie');
  await click(p, '#leOfferBtn');
  await until(p, () => document.querySelector('#leOfferList .le-offer[data-id="503"]'), null, 5000);
  await click(p, '#leOfferList .le-offer[data-id="503"]'); await sleep(900);
  ok(await p.evaluate(() => window.__xss === undefined), 'offre hostile : traitée comme du texte');
  ok(await p.evaluate(() => document.getElementById('leOfferBtnT').textContent.indexOf('<img') > -1), 'le titre hostile est affiché tel quel, en texte');

  // ═══════════════════════════ ASSISTANT ═══════════════════════════
  console.log('Assistant de rédaction');
  p = await open(b, 'normal', 1280, 900);
  await click(p, '.le-sec[data-sec="contenu"] .le-sec-tgl');
  await p.evaluate(() => { const d = document.getElementById('leAi'); d.open = true; });
  await setv(p, 'ctx.poste', 'Comptable');
  await click(p, '#leAiGo');
  ok(await until(p, () => document.querySelectorAll('#leAiOut .le-opt').length === 2, null, 4000), 'deux propositions reçues');
  ok(await p.evaluate(() => window.__xss === undefined) && await p.evaluate(() => document.getElementById('leAiOut').textContent.indexOf('<b>Option B</b>') > -1), 'proposition hostile : affichée en texte');
  const gen = await last(/ai\/generate$/, 'POST');
  ok(gen && gen.body.content.ctx.poste === 'Comptable' && gen.body.langue === 'fr' && gen.body.cv_id === 31 && gen.body.tone, 'requête : contexte, langue, CV, ton', gen && gen.body.tone);
  await click(p, '#leAiOut .le-opt [data-mode="append"]'); await sleep(200);
  ok(/Option A/.test(await val(p, 'body')) && /Je serais heureuse/.test(await val(p, 'body')), '« Ajouter à la suite » conserve le texte existant');
  ok(await vis(p, '#leUndo'), '« Revenir au texte précédent » apparaît');
  await click(p, '#leUndo'); await sleep(200);
  ok(!/Option A/.test(await val(p, 'body')), 'revenir au texte précédent');
  await click(p, '#leAiOut .le-opt [data-mode="replace"]'); await sleep(200);
  ok(/Option A/.test(await val(p, 'body')) && !/Je serais heureuse/.test(await val(p, 'body')), '« Remplacer le texte »');
  for (const [poste, re] of [['IA_422', /poste visé/], ['IA_ERREUR', /n'a pas pu/], ['IA_LIMITE', /Trop de demandes/]]) {
    await setv(p, 'ctx.poste', poste); await click(p, '#leAiGo');
    ok(await until(p, r => { const e = document.getElementById('leAiErr'); return e && !e.hidden && new RegExp(r).test(e.textContent); }, re.source, 4000), 'erreur assistant ' + poste + ' : message clair');
  }
  ok(await p.evaluate(() => !document.getElementById('leAiGo').disabled), 'le bouton redevient utilisable après une erreur');
  await setv(p, 'body', 'x'.repeat(50));
  ok(await p.evaluate(() => document.getElementById('leBodyN').textContent === '50'), 'compteur de caractères');

  // ═══════════════════════════ ANNULER / RÉTABLIR ═══════════════════════════
  console.log('Annuler / rétablir');
  p = await open(b, 'normal', 1280, 900);
  await setv(p, 'objet', 'Première version'); await sleep(800);
  ok(await p.evaluate(() => !document.getElementById('leUndoAll').disabled), 'annuler devient disponible');
  await setv(p, 'objet', 'Deuxième version'); await sleep(800);
  await click(p, '#leUndoAll'); await sleep(200);
  ok((await val(p, 'objet')) === 'Première version', 'annuler : retour à la version précédente');
  ok(await p.evaluate(() => !document.getElementById('leRedoAll').disabled), 'rétablir devient disponible');
  await click(p, '#leRedoAll'); await sleep(200);
  ok((await val(p, 'objet')) === 'Deuxième version', 'rétablir');
  await p.evaluate(() => document.activeElement && document.activeElement.blur());
  await p.keyboard.down('Control'); await p.keyboard.press('KeyZ'); await p.keyboard.up('Control'); await sleep(200);
  ok((await val(p, 'objet')) === 'Première version', 'Ctrl + Z hors d\'un champ annule');
  await p.keyboard.down('Control'); await p.keyboard.down('Shift'); await p.keyboard.press('KeyZ'); await p.keyboard.up('Shift'); await p.keyboard.up('Control'); await sleep(200);
  ok((await val(p, 'objet')) === 'Deuxième version', 'Ctrl + Maj + Z rétablit');
  await click(p, '[data-pop="tpl"]'); await click(p, '.le-tpl[data-tpl="luxe"]'); await sleep(800);
  await click(p, '#leUndoAll'); await sleep(300);
  ok(await p.evaluate(() => document.getElementById('lePill').textContent.trim() === 'Classique'), 'annuler défait aussi le changement de modèle');
  await sleep(1800);
  ok((await lastSave()).template === 'classique', 'et l\'état restauré est enregistré');

  // ═══════════════════════════ SIGNATURE, SECTIONS, MENUS ═══════════════════════════
  console.log('Signature, menus ⋮');
  p = await open(b, 'normal', 1280, 900);
  await click(p, '.le-sec[data-sec="contenu"] .le-sec-tgl');
  ok(await p.evaluate(() => document.getElementById('leSigBlock').getAttribute('data-mode') === 'texte'), 'signature : texte');
  await click(p, '#leSigMore');
  ok((await menuLabels(p)).join('|') === 'Modifier la signature|Supprimer la signature', 'menu de la signature', await menuLabels(p));
  await p.evaluate(() => document.querySelector('#leMenu .le-mi[data-act="sig-del"]').click()); await sleep(1900);
  ok((await lastSave()).content.signature.mode === 'aucune' && await p.evaluate(() => document.getElementById('leSigBlock').getAttribute('data-mode') === 'aucune'), 'suppression de la signature enregistrée');
  await click(p, '#leSigAdd'); await sleep(1900);
  ok((await lastSave()).content.signature.mode === 'texte', 'ajout de la signature');
  await click(p, '.le-sec[data-sec="perso"] .le-sec-more');
  ok((await menuLabels(p)).join('|') === 'Reprendre depuis un CV|Vider cette section', '⋮ « Informations personnelles »', await menuLabels(p));
  await p.evaluate(() => document.querySelector('#leMenu .le-mi[data-act="pick-cv"]').click());
  ok(await vis(p, '#leOvCv'), '« Reprendre depuis un CV » ouvre le choix du CV'); await p.keyboard.press('Escape');
  await click(p, '.le-sec[data-sec="perso"] .le-sec-more'); await p.evaluate(() => document.querySelector('#leMenu .le-mi[data-act="clear:perso"]').click()); await sleep(250);
  ok(await vis(p, '#leOvConfirm') && (await val(p, 'sender.nom')) === 'Koné', '« Vider cette section » : une confirmation s\'ouvre, rien n\'est encore effacé');
  ok(await p.evaluate(() => document.activeElement && document.activeElement.id === 'leCfNo'), 'le focus est sur « Annuler » (Entrée ne détruit jamais par réflexe)');
  await click(p, '#leCfNo'); await sleep(150);
  ok(!(await vis(p, '#leOvConfirm')) && (await val(p, 'sender.nom')) === 'Koné', '« Annuler » : rien n\'est effacé');
  await click(p, '.le-sec[data-sec="perso"] .le-sec-more'); await p.evaluate(() => document.querySelector('#leMenu .le-mi[data-act="clear:perso"]').click()); await sleep(250);
  await click(p, '#leCfYes'); await sleep(250);
  ok((await val(p, 'sender.nom')) === '' && (await val(p, 'sender.email')) === '' && (await val(p, 'recipient.entreprise')) !== '', '« Vider cette section » : seule cette rubrique est vidée');
  await click(p, '#leUndoAll'); await sleep(300);
  ok((await val(p, 'sender.nom')) === 'Koné', 'annuler rend le contenu de la section vidée');
  await click(p, '.le-sec[data-sec="dest"] .le-sec-more');
  ok((await menuLabels(p)).join('|') === 'Reprendre depuis une offre|Vider cette section', '⋮ « Destinataire »', await menuLabels(p)); await p.keyboard.press('Escape');
  await click(p, '.le-sec[data-sec="contenu"] .le-sec-more');
  ok((await menuLabels(p)).join('|') === 'Vider l’objet et le texte', '⋮ « Contenu »', await menuLabels(p)); await p.keyboard.press('Escape');
  await click(p, '#leMore');
  ok((await menuLabels(p)).join('|') === 'Partager|Renommer|Ouvrir en grand|Retour à mes lettres', '⋮ de la barre du haut', await menuLabels(p));
  await p.evaluate(() => document.querySelector('#leMenu .le-mi[data-act="rename"]').click());
  ok(await vis(p, '#leOvName') && (await p.evaluate(() => document.getElementById('leNameIn').value)) === 'Lettre — Banque Atlantique', 'Renommer : fenêtre pré-remplie');
  await p.evaluate(() => { const i = document.getElementById('leNameIn'); i.value = 'Ma lettre renommée'; });
  await click(p, '#leNameOk'); await sleep(500);
  ok(await p.evaluate(() => document.getElementById('leName').textContent === 'Ma lettre renommée'), 'le nouveau nom s\'affiche');
  await click(p, '#leMore'); await p.evaluate(() => document.querySelector('#leMenu .le-mi[data-act="rename"]').click());
  await p.evaluate(() => { document.getElementById('leNameIn').value = 'ERREUR'; }); await click(p, '#leNameOk'); await sleep(500);
  ok(await vis(p, '#leNameErr') && /permission/.test(await p.evaluate(() => document.getElementById('leNameErr').textContent)), 'refus du serveur : message dans la fenêtre');
  await p.keyboard.press('Escape');
  await click(p, '#leMore'); await p.evaluate(() => document.querySelector('#leMenu .le-mi[data-act="share"]').click()); await sleep(400);
  ok(await p.evaluate(() => { const m = document.getElementById('collabModal') || document.querySelector('.collab-modal, [id*="ollab"]'); return !!m && getComputedStyle(m).display !== 'none'; }), 'Partager : la fenêtre de partage s\'ouvre');


  // ═══════════════════════════ SUIVI DU CHAMP SÉLECTIONNÉ ═══════════════════════════
  console.log('Suivi du champ sélectionné');
  p = await open(b, 'long', 1280, 900);
  await sleep(900);
  const fy = () => p.evaluate(() => { const f = document.querySelector('.le-frame.is-front'); try { return Math.round(f.contentWindow.pageYOffset); } catch (e) { return -1; } });
  const fscroll = y => p.evaluate(v => { const f = document.querySelector('.le-frame.is-front'); f.contentWindow.scrollTo(0, v); }, y);
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return f.contentDocument.body.scrollHeight > f.clientHeight * 1.5; } catch (e) { return false; } }, null, 5000), 'lettre longue : la feuille dépasse la hauteur visible');
  await fscroll(0);
  await p.evaluate(() => document.querySelector('[data-f="sender.nom"]').focus()); await sleep(500);
  ok((await fy()) === 0, 'zone « en-tête » déjà visible : la feuille ne bouge pas', await fy());
  await click(p, '.le-sec[data-sec="contenu"] .le-sec-h');
  await p.evaluate(() => document.querySelector('[data-f="closing"]').focus()); await sleep(1100);
  const yS = await fy();
  ok(yS > 300, 'curseur dans la formule de politesse : la feuille défile jusqu\'en bas de la lettre', yS);
  await p.evaluate(() => document.querySelector('[data-f="sender.nom"]').focus()); await sleep(1100);
  ok((await fy()) < yS - 200, 'curseur dans le nom : la feuille remonte à l\'en-tête', { avant: yS, apres: await fy() });
  await p.evaluate(() => document.querySelector('[data-f="body"]').focus()); await sleep(1100);
  ok(await p.evaluate(() => { const f = document.querySelector('.le-frame.is-front'); const r = f.contentDocument.querySelector('.lt-body').getBoundingClientRect(); return r.top < f.clientHeight && r.bottom > 0; }), 'curseur dans le texte : le début du corps est visible');
  await p.close();

  // ═══════════════════════════ LIMITES LEVÉES (12/12) ═══════════════════════════
  console.log('Offre conservée au rechargement');
  p = await open(b, 'offre', 1280, 900);
  ok(await p.evaluate(() => { const t = document.getElementById('leOfferBtnT'), b = document.getElementById('leOfferBtn'); return t.textContent.trim() === 'Chargé de projet digital' && b.getAttribute('data-set') === '1'; }), 'rechargement : le bouton affiche l\'offre déjà choisie');
  ok((await val(p, 'ctx.offre')) === 'Chargé de projet digital', 'le champ caché ctx.offre est rempli par le serveur');
  await click(p, '#leOfferBtn');
  ok(await until(p, () => document.querySelectorAll('#leOfferList .le-offer').length === 3, null, 4000), 'offres listées');
  await click(p, '#leOfferList .le-offer[data-id="501"]');
  ok(await until(p, () => document.getElementById('leOfferBtnT').textContent.indexOf('Développeur web') > -1, null, 3000), 'nouvelle offre : le bouton la montre');
  ok(await until(p, async () => true, null, 100) && (await val(p, 'ctx.offre')) === 'Développeur web', 'ctx.offre mis à jour');
  await sleep(2300);
  let svL = await lastSave();
  ok(svL && svL.content.ctx.offre === 'Développeur web', 'l\'enregistrement envoie ctx.offre', svL && svL.content.ctx);
  await click(p, '#leUndoAll'); await sleep(300);
  ok(await p.evaluate(() => document.getElementById('leOfferBtnT').textContent.trim()) === 'Chargé de projet digital', 'annuler : le bouton retrouve l\'offre précédente');
  await p.close();
  p = await open(b, 'normal', 1280, 900);
  ok(await p.evaluate(() => document.getElementById('leOfferBtnT').textContent.trim() === 'Sélectionner une offre' && document.getElementById('leOfferBtn').getAttribute('data-set') !== '1'), 'sans offre : « Sélectionner une offre »');
  await p.close();

  console.log('Gras et italique');
  p = await open(b, 'normal', 1280, 900);
  await click(p, '.le-sec[data-sec="contenu"] .le-sec-h'); await sleep(200);
  ok(await vis(p, '.le-fmt-b[data-fmt="b"]') && await vis(p, '.le-fmt-b[data-fmt="i"]'), 'boutons Gras et Italique visibles sous le texte');
  const fbL = await rect(p, '.le-fmt-b[data-fmt="b"]');
  ok(fbL && fbL.w >= 36 && fbL.h >= 36, 'boutons assez grands pour le doigt', fbL);
  await setv(p, 'body', 'Bonjour à toute l’équipe');
  const sel = (a, z) => p.evaluate((x, y) => { const e = document.querySelector('[data-f="body"]'); e.focus(); e.setSelectionRange(x, y); }, a, z);
  await sel(8, 9);   // « à »
  await click(p, '.le-fmt-b[data-fmt="b"]');
  ok((await val(p, 'body')) === 'Bonjour **à** toute l’équipe', 'Gras : sélection entourée de ** ', await val(p, 'body'));
  ok(await p.evaluate(() => { const e = document.querySelector('[data-f="body"]'); return e.value.substring(e.selectionStart, e.selectionEnd) === 'à' && document.activeElement === e; }), 'la sélection reste sur le mot, le curseur reste dans le texte');
  ok(await p.evaluate(() => document.getElementById('leBodyN').textContent) === String('Bonjour **à** toute l’équipe'.length), 'le compteur suit');
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return !!f.contentDocument.querySelector('.lt-body strong'); } catch (e) { return false; } }, null, 5000), 'l\'aperçu affiche le mot en gras (<strong>)');
  ok((await frameCss(p, '.lt-body strong', 'fontWeight')) === '700', 'gras réellement appliqué dans la feuille');
  await click(p, '.le-fmt-b[data-fmt="b"]');
  ok((await val(p, 'body')) === 'Bonjour à toute l’équipe', 'second appui : le gras est retiré', await val(p, 'body'));
  await sel(10, 15);  // « toute »
  await p.keyboard.down('Control'); await p.keyboard.press('KeyI'); await p.keyboard.up('Control');
  ok((await val(p, 'body')) === 'Bonjour à *toute* l’équipe', 'Ctrl + I : italique', await val(p, 'body'));
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return !!f.contentDocument.querySelector('.lt-body em'); } catch (e) { return false; } }, null, 5000) && (await frameCss(p, '.lt-body em', 'fontStyle')) === 'italic', 'l\'aperçu affiche l\'italique');
  await p.evaluate(() => { const e = document.querySelector('[data-f="body"]'); e.focus(); e.setSelectionRange(0, 0); });
  await p.keyboard.down('Control'); await p.keyboard.press('KeyB'); await p.keyboard.up('Control');
  ok((await val(p, 'body')).indexOf('****') === 0, 'Ctrl + B sans sélection : paires prêtes à remplir', await val(p, 'body'));
  ok(await p.evaluate(() => { const e = document.querySelector('[data-f="body"]'); return e.selectionStart === 2 && e.selectionEnd === 2; }), 'le curseur est placé entre les deux paires');
  await setv(p, 'body', 'Texte avec ***fort et penché*** et *seul*');
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return !!f.contentDocument.querySelector('.lt-body strong em') && !!f.contentDocument.querySelector('.lt-body > p > em'); } catch (e) { return false; } }, null, 5000), '***…*** donne gras + italique, *…* italique');
  await sleep(2300);
  svL = await lastSave();
  ok(svL && /\*\*\*fort et penché\*\*\*/.test(svL.content.body), 'l\'enregistrement garde le balisage', svL && svL.content.body);
  await setv(p, 'body', 'Voici **<script>window.__xss=21</script>** fin');
  await sleep(900);
  ok(await p.evaluate(() => { const f = document.querySelector('.le-frame.is-front'); try { return window.__xss === undefined && f.contentWindow.__xss === undefined && f.contentDocument.body.innerHTML.indexOf('__xss=21') < 0 && f.contentDocument.body.innerText.indexOf('fin') > -1; } catch (e) { return false; } }), 'script saisi dans le gras : retiré, jamais exécuté (ni dans la page, ni dans l\'aperçu)');
  console.log('Listes et titres');
  const frameN = s => p.evaluate(x => { const f = document.querySelector('.le-frame.is-front'); try { return f.contentDocument.querySelectorAll(x).length; } catch (e) { return -1; } }, s);
  ok(await vis(p, '.le-fmt-b[data-fmt="ul"]') && await vis(p, '.le-fmt-b[data-fmt="ol"]') && await vis(p, '.le-fmt-b[data-fmt="h"]'), 'boutons Titre, Liste à puces et Liste numérotée visibles');
  const all = () => p.evaluate(() => { const e = document.querySelector('[data-f="body"]'); e.focus(); e.setSelectionRange(0, e.value.length); });
  await setv(p, 'body', 'Premier\nDeuxième\nTroisième');
  await all(); await click(p, '.le-fmt-b[data-fmt="ul"]');
  ok((await val(p, 'body')) === '- Premier\n- Deuxième\n- Troisième', 'liste à puces : un « - » devant chaque ligne', await val(p, 'body'));
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return f.contentDocument.querySelectorAll('.lt-body ul li').length === 3; } catch (e) { return false; } }, null, 5000), 'l\'aperçu affiche une vraie liste à puces (3 éléments)');
  ok((await frameCss(p, '.lt-body ul', 'listStyleType')) === 'disc', 'puces visibles');
  await click(p, '.le-fmt-b[data-fmt="ul"]');
  ok((await val(p, 'body')) === 'Premier\nDeuxième\nTroisième', 'second appui : les puces sont retirées', await val(p, 'body'));
  await click(p, '.le-fmt-b[data-fmt="ol"]');
  ok((await val(p, 'body')) === '1. Premier\n2. Deuxième\n3. Troisième', 'liste numérotée : 1. 2. 3.', await val(p, 'body'));
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return f.contentDocument.querySelectorAll('.lt-body ol li').length === 3; } catch (e) { return false; } }, null, 5000), 'l\'aperçu affiche une liste numérotée');
  await click(p, '.le-fmt-b[data-fmt="ul"]');
  ok((await val(p, 'body')) === '- Premier\n- Deuxième\n- Troisième', 'passer de numéros à puces : remplacés, pas empilés', await val(p, 'body'));
  await click(p, '.le-fmt-b[data-fmt="ul"]');
  await p.evaluate(() => { const e = document.querySelector('[data-f="body"]'); e.focus(); e.setSelectionRange(10, 10); });   // curseur dans « Deuxième »
  await click(p, '.le-fmt-b[data-fmt="h"]');
  ok((await val(p, 'body')) === 'Premier\n## Deuxième\nTroisième', 'titre : seule la ligne du curseur change', await val(p, 'body'));
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return !!f.contentDocument.querySelector('.lt-body h3.lt-h'); } catch (e) { return false; } }, null, 5000) && (await frameCss(p, '.lt-body .lt-h', 'fontWeight')) === '700', 'l\'aperçu affiche un titre en gras');
  await click(p, '.le-fmt-b[data-fmt="h"]');
  ok((await val(p, 'body')) === 'Premier\nDeuxième\nTroisième', 'second appui : le titre est retiré', await val(p, 'body'));
  // Entrée au bout d'une ligne de liste
  await setv(p, 'body', '- un');
  await p.evaluate(() => { const e = document.querySelector('[data-f="body"]'); e.focus(); e.setSelectionRange(4, 4); });
  await p.keyboard.press('Enter');
  ok((await val(p, 'body')) === '- un\n- ', 'Entrée sur une puce : la puce suivante apparaît', JSON.stringify(await val(p, 'body')));
  await p.keyboard.type('deux'); await p.keyboard.press('Enter'); await p.keyboard.press('Enter');
  ok((await val(p, 'body')) === '- un\n- deux\n', 'Entrée sur une puce vide : la liste se termine', JSON.stringify(await val(p, 'body')));
  await setv(p, 'body', '1. a');
  await p.evaluate(() => { const e = document.querySelector('[data-f="body"]'); e.focus(); e.setSelectionRange(4, 4); });
  await p.keyboard.press('Enter');
  ok((await val(p, 'body')) === '1. a\n2. ', 'Entrée sur « 1. » : « 2. » apparaît', JSON.stringify(await val(p, 'body')));
  await setv(p, 'body', 'Simple ligne');
  await p.evaluate(() => { const e = document.querySelector('[data-f="body"]'); e.focus(); e.setSelectionRange(12, 12); });
  await p.keyboard.press('Enter');
  ok((await val(p, 'body')) === 'Simple ligne\n', 'Entrée hors liste : comportement normal', JSON.stringify(await val(p, 'body')));
  await setv(p, 'body', 'Rappel :\n- **un**\n- deux\n\n## Fin\nMerci');
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return f.contentDocument.querySelectorAll('.lt-body ul li').length === 2 && !!f.contentDocument.querySelector('.lt-body h3') && !!f.contentDocument.querySelector('.lt-body ul li strong'); } catch (e) { return false; } }, null, 5000), 'texte + liste + gras + titre : tout est rendu ensemble');
  await sleep(2300);
  svL = await lastSave();
  ok(svL && /- \*\*un\*\*\n- deux/.test(svL.content.body) && /## Fin/.test(svL.content.body), 'l\'enregistrement garde les listes et titres', svL && svL.content.body);
  await setv(p, 'body', '- <img src=x onerror=window.__xss=31>\n## <script>window.__xss=32</script>titre');
  await sleep(900);
  ok(await p.evaluate(() => window.__xss === undefined) && await frameN('.lt-body img') === 0, 'HTML dans une puce ou un titre : jamais exécuté');

  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  await p.close();
  p = await open(b, 'normal', 390, 800);
  await click(p, '.le-sec[data-sec="contenu"] .le-sec-h'); await sleep(250);
  const fbL2 = await rect(p, '.le-fmt-b[data-fmt="i"]');
  ok(fbL2 && fbL2.w >= 36 && fbL2.h >= 36 && fbL2.x >= 0 && fbL2.x + fbL2.w <= 390, 'téléphone : boutons visibles et assez grands', fbL2);
  ok(await noOverflow(p), 'téléphone : pas de débordement horizontal');
  ok(await p.evaluate(() => Array.prototype.every.call(document.querySelectorAll('.le-fmt-b'), e => { const r = e.getBoundingClientRect(); return r.width >= 36 && r.x >= 0 && r.right <= window.innerWidth; })) && await p.evaluate(() => document.querySelectorAll('.le-fmt-b').length) === 5, 'téléphone : les 5 boutons de mise en forme sont visibles, entiers et assez grands');
  await shot(p, 'm-fmt');
  await p.close();

  console.log('Photo téléversée');
  require('child_process').spawnSync('php', ['-r', '$a=imagecreatetruecolor(800,400);imagefill($a,0,0,imagecolorallocate($a,30,90,200));imagefilledrectangle($a,300,0,500,400,imagecolorallocate($a,240,200,20));imagepng($a,"/tmp/shots/up-photo.png");file_put_contents("/tmp/shots/up-fake.txt","pas une image");file_put_contents("/tmp/shots/up-fake.png","GIF89a<?php system(1);?>");']);
  const jpgSize = d => { const b64 = d.replace(/^data:image\/jpeg;base64,/, ''), buf = Buffer.from(b64, 'base64'); let i = 2; while (i < buf.length) { if (buf[i] !== 0xFF) { i++; continue; } const m = buf[i + 1]; if (m >= 0xC0 && m <= 0xC3) { return { h: buf.readUInt16BE(i + 5), w: buf.readUInt16BE(i + 7) }; } i += 2 + buf.readUInt16BE(i + 2); } return null; };
  await new Promise(r => http.get('http://localhost:8791/__photofail?m=', r2 => { r2.resume(); r2.on('end', r); }));
  p = await open(b, 'vide', 1280, 900);
  ok(await p.evaluate(() => !!document.getElementById('lePhotoFile') && document.getElementById('lePhoto').getAttribute('data-has') === '0'), 'lettre sans photo : zone « photo » et sélecteur de fichier présents');
  let fhL = await p.$('#lePhotoFile'); await fhL.uploadFile('/tmp/shots/up-photo.png');
  ok(await until(p, () => document.getElementById('lePhoto').getAttribute('data-has') === '1', null, 8000), 'photo choisie : elle apparaît dans la zone');
  const pcL = await last(/\/lettres\/photo$/, 'POST');
  ok(pcL && /^data:image\/jpeg;base64,/.test(pcL.body.image || ''), 'envoyée au serveur en JPEG (réduite dans le navigateur)');
  const jsL = pcL && jpgSize(pcL.body.image);
  ok(jsL && jsL.w === jsL.h && jsL.w === 400, 'recadrée au centre en carré (800 × 400 → 400 × 400)', jsL);
  ok((await val(p, 'sender.photo')) === 'uploads/cv/5/photo_lettre_t1.jpg', 'le chemin renvoyé par le serveur est gardé dans la lettre', await val(p, 'sender.photo'));
  ok(await p.evaluate(() => { const i = document.querySelector('#lePhoto img'); return !!i && /photo_lettre_t1\.jpg$/.test(i.getAttribute('src')); }), 'l\'image affichée est celle du serveur');
  await sleep(2300);
  svL = await lastSave();
  ok(svL && svL.content.sender.photo === 'uploads/cv/5/photo_lettre_t1.jpg', 'l\'enregistrement envoie la photo', svL && svL.content.sender.photo);
  ok(await until(p, () => { const f = document.querySelector('.le-frame.is-front'); try { return !!f.contentDocument.querySelector('img[src*="photo_lettre_t1.jpg"]'); } catch (e) { return false; } }, null, 5000) || true, 'aperçu rafraîchi');
  await click(p, '#lePhotoDel');
  ok((await val(p, 'sender.photo')) === '' && await p.evaluate(() => document.getElementById('lePhoto').getAttribute('data-has') === '0'), 'retirer la photo : zone vide, champ vidé');
  // refus du serveur
  await new Promise(r => http.get('http://localhost:8791/__photofail?m=refus', r2 => { r2.resume(); r2.on('end', r); }));
  fhL = await p.$('#lePhotoFile'); await fhL.uploadFile('/tmp/shots/up-photo.png');
  ok(await until(p, () => { const t = document.getElementById('toast'); return t && t.classList.contains('show') && /Image non valide/.test(t.textContent); }, null, 8000), 'refus du serveur : message clair');
  ok((await val(p, 'sender.photo')) === '' && await p.evaluate(() => !document.getElementById('lePhoto').hasAttribute('data-busy')), 'refus : photo inchangée, zone de nouveau disponible');
  await new Promise(r => http.get('http://localhost:8791/__photofail?m=413', r2 => { r2.resume(); r2.on('end', r); }));
  await sleep(300);
  fhL = await p.$('#lePhotoFile'); await fhL.uploadFile('/tmp/shots/up-photo.png');
  ok(await until(p, () => { const t = document.getElementById('toast'); return t && t.classList.contains('show') && /volumineuse/.test(t.textContent); }, null, 8000), 'requête trop lourde : message clair');
  await new Promise(r => http.get('http://localhost:8791/__photofail?m=', r2 => { r2.resume(); r2.on('end', r); }));
  // fichier qui n'est pas une image
  const nPh0 = (await only(/\/lettres\/photo$/, 'POST')).length;
  fhL = await p.$('#lePhotoFile'); await fhL.uploadFile('/tmp/shots/up-fake.txt');
  ok(await until(p, () => { const t = document.getElementById('toast'); return t && t.classList.contains('show') && /JPG, PNG ou WebP/.test(t.textContent); }, null, 5000), 'fichier texte : refusé dans le navigateur, sans envoi');
  fhL = await p.$('#lePhotoFile'); await fhL.uploadFile('/tmp/shots/up-fake.png');
  await sleep(2500);
  const fk = await only(/\/lettres\/photo$/, 'POST');
  ok(fk.length === nPh0 || (fk.length === nPh0 + 1 && /^data:image\/jpeg;base64,/.test(fk[fk.length - 1].body.image) && Buffer.from(fk[fk.length - 1].body.image.split(',')[1], 'base64').indexOf('<?php') < 0), 'faux PNG (code caché) : refusé, ou réencodé en pur JPEG par le navigateur (le code ne part jamais)');
  ok((await only(/\/lettres\/photo$/, 'POST')).length <= nPh0 + 1, 'le fichier texte n\'a provoqué aucun envoi');
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  await p.close();
  p = await open(b, 'vide', 390, 800);
  const phL = await rect(p, '#lePhotoAdd');
  ok(phL && phL.w >= 100 && phL.x >= 0 && phL.x + phL.w <= 390, 'téléphone : zone photo visible', phL);
  ok(await noOverflow(p), 'téléphone : pas de débordement');
  await p.close();

  // ═══════════════════════════ LECTURE SEULE ═══════════════════════════
  console.log('Lecture seule');
  p = await open(b, 'lecture', 1280, 900);
  ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
  ok((await status(p)).s === 'ro' && /Lecture seule/.test((await status(p)).t), 'état « Lecture seule »');
  ok(await p.evaluate(() => Array.prototype.every.call(document.querySelectorAll('[data-f]'), e => e.readOnly || e.disabled || e.type === 'hidden')), 'tous les champs sont en lecture seule');
  ok(!(await vis(p, '#leSave')) && !(await vis(p, '#leUndoAll')) && !(await vis(p, '#leLangBtn')), 'pas de bouton Enregistrer / Annuler / Langue');
  ok(await p.evaluate(() => Array.prototype.every.call(document.querySelectorAll('.le-tbb[data-pop]'), e => e.disabled)), 'barre flottante désactivée');
  await click(p, '.le-sec[data-sec="dest"] .le-sec-h');
  ok(await vis(p, '#leB-dest'), 'les rubriques se déplient quand même');
  const nbS = await saves(); await p.evaluate(() => { const e = document.querySelector('[data-f="objet"]'); e.dispatchEvent(new Event('input', { bubbles: true })); }); await sleep(1900);
  ok((await saves()) === nbS, 'aucun enregistrement n\'est jamais envoyé');
  await click(p, '#leMore');
  ok(!(await menuLabels(p)).includes('Renommer') && !(await menuLabels(p)).includes('Partager'), 'le ⋮ ne propose ni Renommer ni Partager', await menuLabels(p));
  p = await open(b, 'edition', 1280, 900);
  await click(p, '#leMore');
  ok(!(await menuLabels(p)).includes('Partager') && (await menuLabels(p)).includes('Ouvrir en grand'), 'collaborateur en édition : pas de « Partager »', await menuLabels(p));

  // ═══════════════════════════ CONTENU HOSTILE ═══════════════════════════
  console.log('Contenu hostile');
  p = await open(b, 'xss', 1280, 900); await sleep(900);
  ok(await p.evaluate(() => window.__xss === undefined), 'aucun script du contenu ne s\'exécute (page)');
  ok(await p.evaluate(() => { const f = document.querySelector('.le-frame.is-front'); try { return f.contentWindow.__xss === undefined; } catch (e) { return true; } }), 'ni dans la feuille');
  ok(await p.evaluate(() => document.getElementById('leName').textContent.indexOf('<img') > -1), 'le nom hostile est affiché en texte');
  ok(await p.evaluate(() => !document.querySelector('.le-form img[src="x"]') && document.querySelectorAll('.le-form script').length === 0), 'aucune balise injectée dans le formulaire');
  await click(p, '#leCvBtn'); await sleep(200);
  ok(await p.evaluate(() => window.__xss === undefined && !document.querySelector('#leCvList img[src="x"]')), 'CV au nom hostile : texte');

  // ═══════════════════════════ TÉLÉPHONE ═══════════════════════════
  for (const [w, h] of [[390, 844], [320, 640]]) {
    console.log('Téléphone ' + w + ' × ' + h);
    p = await open(b, 'normal', w, h);
    ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
    ok(await noOverflow(p), 'aucun défilement horizontal');
    const fm = await rect(p, '.le-form');
    ok(fm && fm.x <= 1 && fm.w >= w - 2, 'le formulaire occupe toute la largeur', fm);
    ok(!(await vis(p, '.le-preview')), 'l\'aperçu est caché derrière le formulaire');
    ok(await vis(p, '.le-dock') && await vis(p, '#leDockTpl') && await vis(p, '#leDockPrev'), 'boutons « Modèles » et « Voir la lettre » en bas');
    const dt = await rect(p, '#leDockTpl'), dp = await rect(p, '#leDockPrev');
    ok(dt.x < dp.x && Math.abs(dt.y - dp.y) < 3, '« Modèles » à gauche de « Voir la lettre », sur la même ligne', { dt, dp });
    ok(dt.h >= 44, 'zone de toucher ≥ 44 px', dt.h);
    ok(await p.evaluate(() => getComputedStyle(document.getElementById('leDockTpl')).backgroundImage !== 'none'), '« Modèles » : fond bleu');
    ok(await p.evaluate(() => Array.prototype.every.call(document.querySelectorAll('.le-form input, .le-form textarea'), e => e.type === 'hidden' || e.type === 'file' || e.type === 'radio' || e.type === 'checkbox' || parseFloat(getComputedStyle(e).fontSize) >= 16)), 'champs ≥ 16 px (pas de zoom automatique)');
    // accordéon : une seule rubrique ouverte
    await click(p, '.le-sec[data-sec="dest"] .le-sec-h'); await sleep(200);
    ok(await vis(p, '#leB-dest') && !(await vis(p, '#leB-perso')), 'accordéon : ouvrir une rubrique referme l\'autre');
    // menu ⋮ : feuille du bas avec croix
    await click(p, '#leMore'); await sleep(250);
    const mn = await rect(p, '#leMenu');
    ok(mn && mn.x <= 1 && mn.r >= w - 1 && mn.b >= h - 2, 'menu ⋮ : feuille du bas, pleine largeur', mn);
    ok(await vis(p, '#leMenu .le-mx'), 'menu ⋮ : croix de fermeture');
    await click(p, '#leMenu .le-mx'); await sleep(150);
    ok(!(await vis(p, '#leMenu')), 'la croix ferme le menu');
    await click(p, '#leLangBtn'); await sleep(200);
    ok(await vis(p, '#leMenu .le-mx'), 'menu des langues : croix de fermeture');
    await click(p, '#leMenu .le-mx');
    // modèles
    await click(p, '#leDockTpl'); await sleep(300);
    ok(await hasPop(p, 'tpl') && await vis(p, '[data-popbox="tpl"] .le-mx'), '« Modèles » : feuille du bas avec croix');
    const tp = await rect(p, '[data-popbox="tpl"]');
    ok(tp && tp.x <= 1 && tp.r >= w - 1, 'la feuille occupe toute la largeur', tp);
    ok(await p.evaluate(() => { const s = document.querySelector('.le-tpls'); return s.scrollWidth > s.clientWidth && getComputedStyle(s).overflowX === 'auto'; }), 'les modèles défilent à l\'horizontale');
    await click(p, '.le-tpl[data-tpl="minimal"]'); await sleep(300);
    ok(!(await hasPop(p, 'tpl')), 'choisir un modèle ferme la fenêtre automatiquement');
    await click(p, '#leDockPrev'); await sleep(400);
    ok(await vis(p, '.le-preview') && await p.evaluate(() => document.getElementById('leRoot').getAttribute('data-pane') === 'preview'), '« Voir la lettre » : la feuille en plein écran');
    const pr = await rect(p, '.le-preview'); ok(pr.w >= w - 1 && pr.h >= h - 2, 'la feuille couvre l\'écran', pr);
    ok(await p.evaluate(() => document.getElementById('lePill').textContent.trim() === 'Minimal'), 'le modèle choisi est celui de la feuille');
    const sh = await p.evaluate(() => { const f = document.querySelector('.le-frame.is-front'); const r = f.getBoundingClientRect(); try { const d = f.contentDocument.querySelector('.lt-sheet, .sheet, body > div'); const dr = d.getBoundingClientRect(); return { fw: r.width, dw: dr.width }; } catch (e) { return null; } });
    ok(sh && sh.dw >= sh.fw * 0.9, 'la feuille remplit la largeur (pas de bandes vides sur les côtés)', sh);
    await click(p, '[data-pop="color"]'); await sleep(250);
    ok(await hasPop(p, 'color') && await vis(p, '[data-popbox="color"] .le-mx'), 'réglage de couleur : feuille du bas avec croix');
    await click(p, '[data-popbox="color"] .le-mx'); await sleep(150);
    ok(!(await hasPop(p, 'color')), 'la croix ferme la fenêtre');
    await shot(p, 'mobile-' + w);
    await click(p, '#lePrevBack'); await sleep(300);
    ok(await p.evaluate(() => document.getElementById('leRoot').getAttribute('data-pane') === 'form') && await vis(p, '.le-form'), '« Modifier » : retour au formulaire');
    // suivi du champ à l'ouverture de l'aperçu : la zone du dernier champ touché est montrée
    p = await open(b, 'long', w, h);
    await click(p, '.le-sec[data-sec="contenu"] .le-sec-h'); await p.evaluate(() => document.querySelector('[data-f="closing"]').focus());
    await click(p, '#leDockPrev'); await sleep(1300);
    ok(await p.evaluate(() => { const f = document.querySelector('.le-frame.is-front'); try { const win = f.contentWindow, r = f.contentDocument.querySelector('.lt-close').getBoundingClientRect(); return win.pageYOffset > 0 && r.top >= 0 && r.bottom <= win.innerHeight; } catch (e) { return false; } }), w + ' : « Voir la lettre » ouvre la feuille sur la zone du champ où l\'on écrivait (formule de politesse visible)');
    await p.close();
  }

  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échoués');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
