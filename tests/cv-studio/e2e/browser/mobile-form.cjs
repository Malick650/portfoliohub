// Banc d'essai navigateur : FORMULAIRE DU CV SUR TÉLÉPHONE (VRAI éditeur : resources/views/user/cv-editor.php rendu sans base de données).
// Contrôle : accordéon + ⋮ sur chaque rubrique (comme sur ordinateur), anciens blocs retirés, titre de rubrique COLLÉ sous la barre du haut jusqu'au
// dernier élément, « Voir le CV » + bouton « Modèles » (rangée horizontale, se referme au choix), croix des fenêtres de la barre, deux boutons sur
// une ligne, boutons « Ajouter » pleine largeur, textes lisibles, palette bleue (aucun violet).
// Lancer : node tests/cv-studio/e2e/browser/server.cjs   puis   NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/mobile-form.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const URL_ = 'http://localhost:8791/__editor_real';

async function open(b, w, h) {
  const p = await b.newPage(); const errs = [];
  await p.setViewport({ width: w, height: h, deviceScaleFactor: 2, isMobile: w < 1025, hasTouch: w < 1025 });
  p.on('pageerror', e => errs.push(e.message)); p.on('console', m => { if (m.type() === 'error' && !/ERR_TUNNEL|Failed to load resource/.test(m.text())) { errs.push(m.text()); } });
  await p.goto(URL_, { waitUntil: 'networkidle0' }); await sleep(1500);
  p.errs = errs; return p;
}
const head = (p, re) => p.evaluate(src => { const h = [...document.querySelectorAll('.cvs-acc-head')].find(x => new RegExp(src).test(x.textContent)); if (!h) { return null; } const r = h.getBoundingClientRect(), cs = getComputedStyle(h); return { top: Math.round(r.top * 10) / 10, bottom: Math.round(r.bottom), h: Math.round(r.height), w: Math.round(r.width), pos: cs.position, cls: h.className, tf: h.style.transform }; }, re.source);
const clickHead = (p, re) => p.evaluate(src => [...document.querySelectorAll('.cvs-acc-head')].find(x => new RegExp(src).test(x.textContent)).click(), re.source);

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });

  for (const [W, H] of [[390, 844], [320, 640]]) {
    console.log(`\nTéléphone ${W} × ${H}`);
    const p = await open(b, W, H);
    const bar = await p.evaluate(() => document.querySelector('.topbar').getBoundingClientRect().bottom);

    console.log('1) Accordéon + ⋮ comme sur ordinateur ; anciens blocs retirés');
    const acc = await p.evaluate(() => {
      const open = document.querySelector('.cvs-acc-head.is-open');
      const more = open && open.querySelector('.cvs-acc-more'), chev = open && open.querySelector('.cvs-acc-btn');
      const vis = e => { if (!e) { return false; } const r = e.getBoundingClientRect(); return r.width > 20 && r.height > 20 && getComputedStyle(e).display !== 'none'; };
      const d = s => { const e = document.querySelector(s); return e ? getComputedStyle(e).display : 'absent'; };
      return { heads: document.querySelectorAll('.cvs-acc-head').length, moreVis: vis(more), chevVis: vis(chev), models: d('.cv-panel-models'), sections: d('.cv-panel-sections'), moreW: more && Math.round(more.getBoundingClientRect().width) };
    });
    ok(acc.heads >= 9, 'chaque rubrique a son titre repliable (accordéon)', acc.heads);
    ok(acc.moreVis && acc.chevVis, 'la rubrique dépliée montre le ⋮ ET le chevron', acc);
    ok(acc.moreW >= 38, 'le ⋮ a une taille de doigt (≥ 38 px)', acc.moreW);
    ok(acc.models === 'none' && acc.sections === 'none', 'plus de bloc « Choisir un modèle » ni « Sections du CV / renommer » en bas', acc);

    // ⋮ d'une rubrique ouvre le menu de la rubrique
    await clickHead(p, /Compétences/); await sleep(700);
    await p.tap('.cvs-acc-head.is-open .cvs-acc-more'); await sleep(500);
    const menu = await p.evaluate(() => { const m = document.querySelector('.cvm'); if (!m) { return null; } const r = m.getBoundingClientRect(); return { l: r.left, r: r.right, vw: innerWidth, txt: m.textContent.includes('Renommer la rubrique') && m.textContent.includes('Insérer un saut de page') }; });
    ok(menu && menu.txt, 'le ⋮ de la rubrique ouvre « Renommer la rubrique · Saut de page · Effacer… »', menu);
    ok(menu && menu.l >= 0 && menu.r <= menu.vw + 0.5, 'le menu tient dans l’écran', menu);
    await p.mouse.click(4, 400); await sleep(300);

    console.log('2) Titre de rubrique collé sous la barre du haut');
    const anc = await p.evaluate(() => { const h = document.querySelector('.cvs-acc-head.is-open'); const bad = []; for (let e = h.parentElement; e && e !== document.body; e = e.parentElement) { const cs = getComputedStyle(e); if (!['visible', 'clip'].includes(cs.overflowX) || !['visible', 'clip'].includes(cs.overflowY)) { bad.push(e.className || e.tagName); } } return bad; });
    ok(anc.length === 0, 'aucun ancêtre en overflow hidden/auto (sinon position:sticky ne marche pas)', anc);
    await clickHead(p, /Formation/); await sleep(500);
    for (let i = 0; i < 6; i++) { await p.evaluate(() => document.querySelector('#formationSect').closest('.panel').querySelector('.btn-add-dyn').click()); await sleep(100); }
    await sleep(300);
    const h0 = await head(p, /Formation/);
    ok(h0 && h0.pos === 'sticky', 'la rubrique dépliée a un titre « sticky »', h0);
    ok(h0 && h0.top >= bar && h0.top <= bar + 24, 'à l’ouverture la rubrique se place sous la barre du haut', { h0, bar });
    const panelBox = await p.evaluate(() => { const r = document.querySelector('#formationSect').closest('.panel').getBoundingClientRect(); return { top: r.top + pageYOffset, bottom: r.bottom + pageYOffset }; });
    // au milieu de la liste
    await p.evaluate(y => window.scrollTo(0, y), panelBox.top + 700); await sleep(350);
    const mid = await head(p, /Formation/);
    ok(mid && Math.abs(mid.top - bar) <= 1.5, 'au milieu des formations le titre reste FIXE sous la barre (pas besoin de remonter)', { mid, bar });
    ok(mid && /is-stuck/.test(mid.cls), 'classe is-stuck (ombre) posée quand il est collé', mid && mid.cls);
    ok(mid && mid.w >= W - 14, 'le titre collé occupe toute la largeur de la carte', mid);
    const topEl = await p.evaluate(b2 => { const e = document.elementFromPoint(innerWidth / 2, b2 + 6); return e ? (e.closest('.cvs-acc-head') ? 'titre' : e.className) : null; }, bar);
    ok(topEl === 'titre', 'le titre est bien AU-DESSUS des champs qui défilent (z-index)', topEl);
    // le ⋮ du titre collé reste utilisable
    await p.tap('.cvs-acc-head.is-open .cvs-acc-more'); await sleep(450);
    ok(await p.evaluate(() => !!document.querySelector('.cvm')), 'le ⋮ du titre collé ouvre le menu de la rubrique sans remonter');
    await p.mouse.click(4, 400); await sleep(250);
    // après le dernier élément : le titre s'en va avec la carte
    await p.evaluate(y => window.scrollTo(0, y), panelBox.bottom + 40); await sleep(350);
    const past = await head(p, /Formation/);
    ok(past && past.bottom <= bar + 2, 'après le dernier élément de la rubrique, le titre disparaît (il ne reste pas collé)', { past, bar });
    // identité / profil : le titre « Informations personnelles » cède la place au titre suivant
    await p.evaluate(() => window.scrollTo(0, 0)); await sleep(200);
    await clickHead(p, /Informations personnelles/); await sleep(600);
    const prof = await p.evaluate(() => { const hs = [...document.querySelectorAll('.cvs-acc-head')]; return hs[1].getBoundingClientRect().top + pageYOffset; });
    await p.evaluate(y => window.scrollTo(0, y), prof - bar - 20); await sleep(400);
    const pair = await p.evaluate(() => { const hs = [...document.querySelectorAll('.cvs-acc-head')]; return hs.slice(0, 2).map(h => { const r = h.getBoundingClientRect(); return { top: Math.round(r.top), bottom: Math.round(r.bottom) }; }); });
    ok(pair[0].bottom <= pair[1].top + 1, '« Informations personnelles » ne chevauche pas le titre « Profil » qui arrive', pair);
    // ouvrir une autre rubrique : on la voit sous la barre
    await p.evaluate(() => window.scrollTo(0, 0)); await sleep(200);
    await clickHead(p, /Compétences/); await sleep(900);
    const hc = await head(p, /Compétences/);
    ok(hc && hc.top >= bar - 1 && hc.top <= bar + 30, 'ouvrir une rubrique l’amène sous la barre du haut', { hc, bar });
    const subs = await p.evaluate(() => [...document.querySelectorAll('.cvs-sub-collapsed')].length);
    ok(subs >= 3, 'rubriques repliées : le sous-titre est masqué (place gagnée)', subs);

    console.log('3) Boutons « Ajouter » pleine largeur, textes lisibles');
    await p.evaluate(() => { const b2 = document.querySelector('#competenceSect').closest('.panel').querySelector('.cvai-listrow > .btn-add-dyn'); b2 && b2.scrollIntoView({ block: 'center' }); }); await sleep(300);
    const wd = await p.evaluate(() => { const row = document.querySelector('#competenceSect').closest('.panel').querySelector('.cvai-listrow'); const add = row.querySelector('.btn-add-dyn'), sug = row.querySelector('.cv-rte-actiongroup .cv-rte-action'); const a = add.getBoundingClientRect(), r = row.getBoundingClientRect(), s = sug.getBoundingClientRect(); return { row: Math.round(r.width), add: Math.round(a.width), sug: Math.round(s.width), addH: Math.round(a.height), sugH: Math.round(s.height), fs: getComputedStyle(add).fontSize }; });
    ok(wd.add >= wd.row - 2, '« Ajouter une compétence » couvre toute la largeur (comme « Suggestions de l’IA »)', wd);
    ok(Math.abs(wd.add - wd.sug) <= 2 && Math.abs(wd.addH - wd.sugH) <= 2, 'même largeur et même hauteur que « Suggestions de l’IA »', wd);
    await clickHead(p, /Expériences/); await sleep(600);
    const wd2 = await p.evaluate(() => { const pn = document.querySelector('#experienceSect').closest('.panel'); const add = pn.querySelector('.btn-add-dyn'); const a = add.getBoundingClientRect(), pr = pn.getBoundingClientRect(); return { panel: Math.round(pr.width), add: Math.round(a.width), h: Math.round(a.height) }; });
    ok(wd2.add >= wd2.panel - 30 && wd2.h >= 46, '« Ajouter une expérience » : pleine largeur et haute de 46 px au moins', wd2);
    const sz = await p.evaluate(() => { const vis = e => e.getBoundingClientRect().height > 0; const l = [...document.querySelectorAll('.form-label')].find(vis), i = [...document.querySelectorAll('.form-input')].find(vis); const mv = [...document.querySelectorAll('.dyn-move-btn')].find(vis); return { label: parseFloat(getComputedStyle(l).fontSize), input: parseFloat(getComputedStyle(i).fontSize), inputH: Math.round(i.getBoundingClientRect().height), mv: mv ? Math.round(mv.getBoundingClientRect().width) : null }; });
    ok(sz.label >= 14 && sz.input >= 16 && sz.inputH >= 48, 'libellés ≥ 14 px, champs ≥ 16 px (pas de zoom iOS) et hauts de 48 px', sz);
    const wide = await p.evaluate(() => { const i = [...document.querySelectorAll('.form-input')].find(e => e.getBoundingClientRect().height > 0); const r = i.getBoundingClientRect(); return { w: Math.round(r.width), vw: innerWidth }; });
    ok(wide.w >= wide.vw * 0.8, 'les champs occupent au moins 80 % de la largeur de l’écran (espace utilisé)', wide);

    console.log('4) « Voir le CV » + bouton « Modèles » à sa gauche');
    await p.evaluate(() => window.scrollTo(0, 0)); await sleep(200);
    const dock = await p.evaluate(() => { const f = document.querySelector('.cv-mp-fab'), m = document.querySelector('.cv-mp-models'); const fr = f.getBoundingClientRect(), mr = m.getBoundingClientRect(), mc = getComputedStyle(m); return { fab: f.textContent.trim(), fabL: Math.round(fr.left), fabR: Math.round(fr.right), mod: m.textContent.trim(), modR: Math.round(mr.right), modL: Math.round(mr.left), same: Math.round(mr.top) === Math.round(fr.top), bg: mc.backgroundImage + mc.backgroundColor, color: mc.color, vw: innerWidth }; });
    ok(dock.fab === 'Voir le CV', 'le bouton flottant s’appelle « Voir le CV » (plus « Aperçu »)', dock.fab);
    ok(dock.mod === 'Modèles' && dock.modR <= dock.fabL && dock.same, 'le bouton « Modèles » est à GAUCHE de « Voir le CV », sur la même ligne', dock);
    ok(/rgb\(255, 255, 255\)/.test(dock.color) && /23, 61, 255|58, 91, 255/.test(dock.bg), 'le bouton « Modèles » a un fond bleu et une écriture blanche', { color: dock.color, bg: dock.bg });
    ok(dock.fabR <= dock.vw && dock.modL >= 0, 'les deux boutons tiennent dans l’écran', dock);
    const dbgDock = await p.evaluate(() => { const d = document.querySelector('.cv-mp-dock'), r = d.getBoundingClientRect(); return { disp: getComputedStyle(d).display, vis: getComputedStyle(d).visibility, r: [r.left, r.top, r.width, r.height].map(Math.round), html: document.documentElement.className, body: document.body.className, scrollY: pageYOffset, vh: innerHeight, over: (() => { const e = document.elementFromPoint(r.left + 20, r.top + 20); return e && (e.id || e.className); })() }; });
    ok(dbgDock.disp === 'flex', 'le bouton « Modèles » est affiché (état avant ouverture)', dbgDock);
    await p.tap('#cvMpModels'); await sleep(600);
    const sh = await p.evaluate(() => { const w = document.querySelector('.cv-mps'), l = document.querySelector('.cv-mps-list'); const cs = getComputedStyle(l); const cards = [...l.querySelectorAll('.cv-mps-card')]; const tops = new Set(cards.map(c => Math.round(c.getBoundingClientRect().top))); return { shown: !w.hidden && getComputedStyle(w).display !== 'none', disp: cs.display, ox: cs.overflowX, scrollable: l.scrollWidth > l.clientWidth + 10, n: cards.length, rows: tops.size, sel: l.querySelectorAll('.is-selected').length, dockHidden: getComputedStyle(document.querySelector('.cv-mp-dock')).display === 'none', x: !!w.querySelector('.cv-mps-x'), lastVisible: (() => { const r = cards[cards.length - 1].getBoundingClientRect(); return r.left < innerWidth; })() }; });
    ok(sh.shown && sh.x, 'la feuille « Modèles » s’ouvre avec une croix de fermeture', sh);
    ok(sh.disp === 'flex' && sh.ox === 'auto' && sh.rows === 1, 'les modèles sont sur UNE rangée qui défile à l’horizontale (pas de grille)', sh);
    ok(sh.scrollable && sh.n >= 5 && !sh.lastVisible, 'la rangée déborde : on fait défiler sur le côté pour voir les autres', sh);
    ok(sh.sel === 1, 'le modèle actuel est marqué', sh.sel);
    await p.screenshot({ path: SHOT + `/mf-${W}-sheet.png` });
    await p.evaluate(() => { document.querySelector('.cv-mps-list').scrollLeft = 99999; }); await sleep(250);
    ok(await p.evaluate(() => { const c = [...document.querySelectorAll('.cv-mps-card')].pop().getBoundingClientRect(); return c.right <= innerWidth + 1 && c.left >= 0; }), 'défilement horizontal : le dernier modèle devient visible');
    await p.evaluate(() => { document.querySelector('.cv-mps-list').scrollLeft = 0; }); await sleep(150);
    const before = await p.evaluate(() => PHCvStudio.form.getTemplateId());
    await p.tap('.cv-mps-card[data-id="3"]'); await sleep(600);
    const af = await p.evaluate(() => ({ id: PHCvStudio.form.getTemplateId(), hidden: document.querySelector('.cv-mps').hidden, dock: getComputedStyle(document.querySelector('.cv-mp-dock')).display }));
    ok(before !== 3 && af.id === 3, 'choisir un modèle l’applique', { before, af });
    ok(af.hidden && af.dock !== 'none', 'et la fenêtre se referme toute seule', af);
    const cover = await p.evaluate(() => { const r = document.querySelector('#cvMpModels').getBoundingClientRect(), e = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2); return e && (e.closest('#cvMpModels') ? 'modeles' : (e.id || e.className)); });
    ok(cover === 'modeles', 'la notification « modèle appliqué » ne recouvre pas le bouton « Modèles » (on peut le retaper aussitôt)', cover);
    await p.tap('#cvMpModels'); await sleep(400); await p.tap('.cv-mps-x'); await sleep(350);
    ok(await p.evaluate(() => document.querySelector('.cv-mps').hidden), 'la croix referme la feuille sans rien changer');
    await p.tap('#cvMpModels'); await sleep(400); await p.mouse.click(W / 2, 40); await sleep(350);
    ok(await p.evaluate(() => document.querySelector('.cv-mps').hidden), 'un appui à côté (fond) referme aussi la feuille');
    await p.tap('#cvMpFab'); await sleep(700);
    ok(await p.evaluate(() => document.body.classList.contains('cv-mob-prev')), '« Voir le CV » ouvre toujours l’aperçu plein écran');
    await p.tap('.cv-mp-back'); await sleep(500);

    console.log('5) Croix de fermeture des fenêtres de la barre ; boutons sur une ligne');
    await p.evaluate(() => window.scrollTo(0, 0)); await sleep(200);
    await p.tap('[data-studio-action=lang]'); await sleep(450);
    const lg = await p.evaluate(() => { const pop = document.querySelector('.cv-tb-pop'), x = pop && pop.querySelector('.cv-tb-x'); if (!x) { return null; } const pr = pop.getBoundingClientRect(), xr = x.getBoundingClientRect(); return { right: Math.round(pr.right - xr.right), top: Math.round(xr.top - pr.top), w: Math.round(xr.width), dup: [...pop.querySelectorAll('.cv-tb-dup')].map(e => getComputedStyle(e).display) }; });
    ok(lg && lg.right <= 16 && lg.top <= 16 && lg.w >= 40, 'fenêtre « langue » : croix en haut à droite, taille de doigt', lg);
    ok(lg && lg.dup[0] === 'none', 'le titre d’origine n’est pas répété à côté de la croix', lg);
    await p.tap('.cv-tb-pop .cv-tb-x'); await sleep(300);
    ok(await p.evaluate(() => !document.querySelector('.cv-tb-pop')), 'la croix referme la fenêtre « langue »');
    await p.tap('[data-studio-action=menu]'); await sleep(450);
    const mn = await p.evaluate(() => { const m = document.getElementById('cvTbMenu'), x = m.querySelector('.cv-tb-x'); const mr = m.getBoundingClientRect(), xr = x.getBoundingClientRect(); return { open: m.classList.contains('open'), right: Math.round(mr.right - xr.right), top: Math.round(xr.top - mr.top), items: [...m.querySelectorAll('[role=menuitem]')].length, l: Math.round(mr.left), vw: innerWidth }; });
    ok(mn.open && mn.right <= 12 && mn.top <= 12, 'menu ⋮ de la barre : croix en haut à droite', mn);
    ok(mn.items >= 3 && mn.l >= 0, 'les actions du menu sont toujours là et visibles', mn);
    await p.tap('.cv-tb-menu .cv-tb-x'); await sleep(300);
    ok(await p.evaluate(() => !document.getElementById('cvTbMenu').classList.contains('open')), 'la croix referme le menu ⋮');
    await p.evaluate(() => { PHCvStudio.boot.ai = { enabled: true }; PHCvStudio.modules.ai.offerTranslation('en', 'English'); }); await sleep(450);
    const duo = await p.evaluate(() => [...document.querySelectorAll('.cvai-actions .cvai-btn')].map(b2 => { const r = b2.getBoundingClientRect(); return { top: Math.round(r.top), w: Math.round(r.width) }; }));
    ok(duo.length === 2 && duo[0].top === duo[1].top, 'fenêtre « Traduire ? » : les deux boutons sont sur la MÊME ligne', duo);
    ok(duo.length === 2 && Math.abs(duo[0].w - duo[1].w) <= 2 && duo[0].w >= 100, 'et de largeur égale', duo);
    ok(await p.evaluate(() => !!document.querySelector('.cvai-dialog .cvai-close')), 'avec sa croix en haut à droite');
    await p.screenshot({ path: SHOT + `/mf-${W}-duo.png` });
    await p.keyboard.press('Escape'); await sleep(200);

    console.log('6) Palette bleue');
    const pal = await p.evaluate(() => { const r = [], chk = (sel, prop) => { const e = document.querySelector(sel); if (e) { r.push([sel, getComputedStyle(e)[prop]]); } }; chk('.cv-mp-fab', 'backgroundImage'); chk('.cv-tb-dl', 'backgroundImage'); chk('.cvs-acc-head.is-open .cvs-acc-more svg', 'color'); chk('.dyn-item-num', 'backgroundImage'); chk('.btn-add-dyn', 'color'); const acc = getComputedStyle(document.body).getPropertyValue('--accent').trim(); return { r, acc, theme: document.body.getAttribute('data-phb-theme') }; });
    const violet = /(102,\s*126,\s*234|118,\s*75,\s*162|124,\s*58,\s*237|139,\s*92,\s*246)/;
    ok(pal.acc === '#173dff' && pal.theme === 'blue', 'accent de la page = #173dff et thème de boutons « blue »', pal);
    ok(pal.r.every(x => !violet.test(x[1])), 'aucun violet sur le bouton flottant, le bouton Télécharger, le ⋮, la pastille numérotée, « Ajouter »', pal.r);
    ok(p.errs.length === 0, 'aucune erreur JavaScript', p.errs);
    await p.close();
  }

  console.log('\nOrdinateur 1365 × 800 : rien de ce qui est réservé au téléphone n’apparaît');
  const d = await open(b, 1365, 800);
  const dk = await d.evaluate(() => { const dd = s => { const e = document.querySelector(s); return e ? getComputedStyle(e).display : 'absent'; }; const open = document.querySelector('.cvs-acc-head.is-open'); return { dock: dd('.cv-mp-dock'), sheet: dd('.cv-mps'), pophead: dd('.cv-tb-pophead'), pos: getComputedStyle(open).position, more: !!open.querySelector('.cvs-acc-more') && getComputedStyle(open.querySelector('.cvs-acc-more')).display, sub: [...document.querySelectorAll('.cvs-sub-collapsed')].map(e => getComputedStyle(e).display) }; });
  ok(dk.dock === 'none' && (dk.sheet === 'none' || dk.sheet === 'absent'), 'ordinateur : ni rangée « Modèles / Voir le CV » ni feuille des modèles', dk);
  ok(dk.pophead === 'none', 'ordinateur : pas de croix dans les petites fenêtres de la barre', dk);
  ok(dk.pos === 'relative' && dk.more !== 'none', 'ordinateur : le titre n’est pas collé (sa propre colonne défile) et garde son ⋮', dk);
  ok(dk.sub.every(s => s !== 'none'), 'ordinateur : les sous-titres des rubriques repliées restent affichés', dk.sub);
  await d.tap ? 0 : 0;
  await d.click('[data-studio-action=lang]'); await sleep(350);
  ok(await d.evaluate(() => getComputedStyle(document.querySelector('.cv-tb-pop .cv-tb-dup')).display !== 'none'), 'ordinateur : la fenêtre « langue » garde son titre « Format de date »');
  ok(d.errs.length === 0, 'aucune erreur JavaScript', d.errs);
  await d.close();

  await b.close();
  console.log(`\n${pass} ok, ${fail} échec(s)`);
  process.exit(fail ? 1 : 0);
})();
