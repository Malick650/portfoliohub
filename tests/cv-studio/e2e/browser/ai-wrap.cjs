// Banc d'essai navigateur : bouton « Suggestions de l'IA » du formulaire — sur téléphone, quand il ne tient plus sur la même ligne que les autres
// éléments (icônes de mise en forme, bouton « Ajouter … »), il passe sur sa propre ligne et prend TOUTE la largeur ; sur ordinateur il garde sa taille.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=<node_modules puppeteer> [SHOT_DIR=/tmp/shots] node tests/cv-studio/e2e/browser/ai-wrap.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

/** Géométrie du groupe « Suggestions » d'un champ de texte enrichi (#inp-profil) et de la rangée d'une liste (compétences). */
const geoRte = (p) => p.evaluate(() => {
  const bar = document.querySelector('#inp-profil').parentNode.querySelector('.cv-rte-toolbar'), extra = bar.querySelector('.cv-rte-extra'), g = extra.querySelector('.cv-rte-actiongroup'),
    main = g.querySelector('.cv-rte-action:not(.cv-rte-action-sec)'), prev = extra.previousElementSibling, br = bar.getBoundingClientRect(), gr = g.getBoundingClientRect(), mr = main.getBoundingClientRect();
  const cs = getComputedStyle(bar), padL = parseFloat(cs.paddingLeft), padR = parseFloat(cs.paddingRight);
  return { wrapped: extra.classList.contains('is-wrapped'), below: extra.offsetTop > prev.offsetTop + 4, groupW: gr.width, inner: br.width - padL - padR, mainW: mr.width, mainH: mr.height, left: gr.left - br.left - padL, right: br.right - padR - gr.right, scrollW: document.documentElement.scrollWidth, vw: innerWidth };
});
const geoList = (p) => p.evaluate(() => {
  const row = document.querySelector('#competenceSect').closest('.panel').querySelector('.cvai-listrow'), add = row.querySelector('.btn-add-dyn'), g = row.querySelector('.cv-rte-actiongroup'),
    main = g.querySelector('.cv-rte-action:not(.cv-rte-action-sec)'), rr = row.getBoundingClientRect(), gr = g.getBoundingClientRect(), mr = main.getBoundingClientRect();
  return { wrapped: g.classList.contains('is-wrapped'), below: g.offsetTop > add.offsetTop + 4, groupW: gr.width, rowW: rr.width, mainW: mr.width, mainH: mr.height, left: gr.left - rr.left, right: rr.right - gr.right, scrollW: document.documentElement.scrollWidth, vw: innerWidth };
});
const settle = async (p) => { await sleep(500); await p.evaluate(() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)))); await sleep(150); };

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  for (const [vw, vh, label] of [[1440, 900, 'Ordinateur 1440'], [390, 844, 'Téléphone 390'], [320, 640, 'Petit téléphone 320']]) {
    console.log(label);
    const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.setViewport({ width: vw, height: vh, deviceScaleFactor: 1 }); await p.goto('http://localhost:8791/?tpl=cvclassique&ai=1'); await sleep(2500); await settle(p);

    // — Champ de texte enrichi : « Suggestions de l'IA » à côté des icônes (ordinateur) ou seul sur sa ligne (téléphone)
    await p.evaluate(() => { PHCvStudio.sections.open('profil'); document.querySelector('#inp-profil').closest('.panel').scrollIntoView(); });
    await settle(p);
    let g = await geoRte(p);
    if (vw >= 1000) {
      ok(!g.wrapped && !g.below, 'ordinateur : le bouton reste sur la ligne des icônes', g);
      ok(g.groupW < g.inner / 2, 'ordinateur : il garde sa taille (pas étiré)', [g.groupW, g.inner]);
      ok(g.right < 2, 'ordinateur : collé à droite comme avant', g.right);
    } else {
      ok(g.below && g.wrapped, 'téléphone : le bouton est passé sur sa propre ligne ET marqué « pleine largeur »', g);
      ok(Math.abs(g.groupW - g.inner) <= 2 && g.left <= 2 && g.right <= 2, 'téléphone : il couvre toute la largeur de la barre (aucun vide à gauche ni à droite)', [g.groupW, g.inner, g.left, g.right]);
      ok(g.mainH >= 40, 'téléphone : bouton assez haut pour le doigt (≥ 40 px)', g.mainH);
      ok(g.scrollW <= g.vw + 1, 'téléphone : aucun défilement horizontal', [g.scrollW, g.vw]);
    }
    // — Après une demande, ⟳ apparaît : le bouton reste pleine largeur (téléphone), ⟳ collé à droite
    await p.evaluate(() => { const i = document.getElementById('inp-titre'); i.value = 'Chauffeur poids lourds'; i.dispatchEvent(new Event('input', { bubbles: true })); });
    await p.evaluate(() => document.querySelector('#inp-profil').parentNode.querySelector('.cv-rte-action').click()); await sleep(900); await settle(p);
    g = await geoRte(p);
    const sec = await p.evaluate(() => { const s = document.querySelector('#inp-profil').parentNode.querySelector('.cv-rte-action-sec'), r = s.getBoundingClientRect(), gr = s.parentNode.getBoundingClientRect(); return { vis: getComputedStyle(s).display !== 'none', h: r.height, rightGap: gr.right - r.right }; });
    ok(sec.vis, 'après une demande : ⟳ « Nouvelles suggestions » visible', sec);
    if (vw < 1000) { ok(g.below && Math.abs(g.groupW - g.inner) <= 2, 'téléphone : avec ⟳, le groupe couvre toujours toute la largeur', g); ok(sec.rightGap <= 1 && Math.abs(sec.h - g.mainH) <= 1, 'téléphone : ⟳ collé à droite, même hauteur que le bouton', sec); }
    await p.screenshot({ path: SHOT + '/aiwrap-rte-' + vw + '.png' });
    await p.evaluate(() => document.querySelectorAll('.cvai-panel').forEach(x => x.remove()));

    // — Rangée d'une liste : « Ajouter une compétence | Suggestions de l'IA »
    await p.evaluate(() => { PHCvStudio.sections.open('competences'); document.querySelector('#competenceSect').closest('.panel').scrollIntoView(); }); await settle(p);
    const l = await geoList(p);
    if (vw >= 1000) {
      ok(!l.below && !l.wrapped, 'ordinateur (liste) : « Suggestions » reste à droite de « Ajouter »', l);
      ok(l.groupW < l.rowW / 2, 'ordinateur (liste) : taille d\'origine', [l.groupW, l.rowW]);
    } else if (l.below) {
      ok(l.wrapped && Math.abs(l.groupW - l.rowW) <= 2 && l.left <= 1 && l.right <= 1, 'téléphone (liste) : passé à la ligne → pleine largeur', l);
      ok(l.mainH >= 40, 'téléphone (liste) : bouton de ≥ 40 px de haut', l.mainH);
    } else {
      ok(!l.wrapped, 'téléphone (liste) : il tient encore sur la ligne de « Ajouter » → taille normale', l);
    }
    ok(l.scrollW <= l.vw + 1, 'aucun défilement horizontal (liste)', [l.scrollW, l.vw]);
    await p.evaluate(() => document.querySelector('#competenceSect').closest('.panel').querySelector('.cvai-listrow').scrollIntoView({ block: 'center' })); await sleep(200);
    await p.screenshot({ path: SHOT + '/aiwrap-list-' + vw + '.png' });

    // — Redimensionnement : la classe suit la largeur disponible (pas de blocage)
    if (vw >= 1000) {
      await p.setViewport({ width: 390, height: 844 }); await settle(p);
      await p.evaluate(() => { PHCvStudio.sections.open('profil'); document.querySelector('#inp-profil').closest('.panel').scrollIntoView(); }); await settle(p);
      const small = await geoRte(p);
      ok(small.below && small.wrapped, 'réduction de la fenêtre à 390 px : le bouton passe en pleine largeur tout seul', small);
      await p.setViewport({ width: 1440, height: 900 }); await settle(p);
      const big = await geoRte(p);
      ok(!big.below && !big.wrapped, 'retour à 1440 px : le bouton reprend sa place et sa taille', big);
    }
    ok(errs.length === 0, 'aucune erreur JavaScript', errs);
    await p.close();
  }
  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échoués');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
