// Banc d'essai navigateur : alignement (gauche / centré / droite) des rubriques ajoutées — signature, stages, qualités…
//   • formulaire de la signature : 3 boutons-icônes, état actif, même réglage que le menu ⋮ › Alignement
//   • menu ⋮ des rubriques ajoutées : groupe « Alignement » (✓ sur le choix actif) ; absent des rubriques natives
//   • aperçu RÉEL (modèles PHP) : la rubrique prend la classe d'alignement et le texte se place bien à gauche / au centre / à droite
//   • annuler / refaire, téléphone (boutons sur toute la largeur, pas de débordement)
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=<node_modules puppeteer> [SHOT_DIR=/tmp/shots] node tests/cv-studio/e2e/browser/align.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

async function addPill(p, re) {
  await p.evaluate((src) => { const pill = [...document.querySelectorAll('.cvx-pill')].find(b => new RegExp(src).test(b.textContent)); if (pill) { pill.click(); } }, re.source); await sleep(350);
}
/** Mesure dans l'aperçu (iframe de devant) : la rubrique « key » → classe d'alignement + alignement calculé du texte. */
async function inPreview(p, key) {
  const fr = await (await p.$('.cv-live-frame.is-front')).contentFrame();
  return fr.evaluate((k) => {
    const sec = document.querySelector('[data-cv-section="' + k + '"]'); if (!sec) { return null; }
    const box = sec.querySelector('.cvx-sec'); if (!box) { return { found: false }; }
    // position du TEXTE lui-même (pas de sa boîte, qui occupe toute la largeur) : plage sur le contenu du premier bloc de texte
    const line = box.querySelector('.cvx-s') || box, rg = document.createRange(); rg.selectNodeContents(line);
    const r = box.getBoundingClientRect(), tr = rg.getBoundingClientRect(), ls = getComputedStyle(box);
    return { found: true, cls: box.className, ta: ls.textAlign, left: tr.left - r.left, right: r.right - tr.right, w: r.width, tw: tr.width };
  }, key);
}
async function waitPreview(p, test, ms = 6000) {
  const t0 = Date.now();
  while (Date.now() - t0 < ms) { const v = await test(); if (v) { return v; } await sleep(200); }
  return null;
}

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  for (const [vw, vh, label] of [[1440, 900, 'Ordinateur 1440 × 900'], [390, 844, 'Téléphone 390 × 844']]) {
    console.log(label);
    const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.setViewport({ width: vw, height: vh, deviceScaleFactor: 1 }); await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2400);

    await addPill(p, /Signature/);
    // — Formulaire de la signature
    const f = await p.evaluate(() => {
      const wrap = document.querySelector('.cvx-panel[data-extra=signature] .cvx-alignfield'); if (!wrap) { return null; }
      const btns = [...wrap.querySelectorAll('.cvx-segbtn')], seg = wrap.querySelector('.cvx-seg').getBoundingClientRect(), panel = document.querySelector('.cvx-panel[data-extra=signature]').getBoundingClientRect();
      return { n: btns.length, labels: btns.map(x => x.getAttribute('aria-label')), on: btns.map(x => x.getAttribute('aria-checked')), role: wrap.querySelector('.cvx-seg').getAttribute('role'),
        h: btns.map(x => Math.round(x.getBoundingClientRect().height)), w: btns.map(x => Math.round(x.getBoundingClientRect().width)), segW: seg.width, panelW: panel.width, boxW: document.querySelector('.cvx-panel[data-extra=signature] .cvx-sigbox').getBoundingClientRect().width, over: document.documentElement.scrollWidth > innerWidth + 1,
        label: wrap.querySelector('.form-label').textContent };
    });
    ok(f && f.n === 3 && f.label === 'Alignement', 'formulaire : « Alignement » avec 3 boutons', f);
    ok(f && f.labels.join('|') === 'Aligné à gauche|Centré|Aligné à droite', 'boutons nommés (lecteur d\'écran) : Aligné à gauche | Centré | Aligné à droite', f && f.labels);
    ok(f && f.on.join('|') === 'true|false|false', 'au départ : « à gauche » (rendu d\'origine)', f && f.on);
    ok(f && f.role === 'radiogroup', 'groupe de boutons radio (accessibilité)');
    ok(f && f.h.every(x => x >= 36), 'boutons assez hauts pour le doigt (≥ 36 px)', f && f.h);
    if (vw < 600) {
      ok(f && Math.abs(f.segW - f.boxW) <= 2, 'téléphone : la commande occupe toute la largeur, comme le cadre de signature juste au-dessus', f && [f.segW, f.boxW]);
      ok(f && !f.over, 'téléphone : aucun défilement horizontal');
    }
    if (vw >= 600) {
    // — Aperçu : par défaut rien de spécial
    // la signature a besoin d'une ville pour exister dans l'aperçu
    await p.evaluate(() => { const i = document.querySelector('.cvx-panel[data-extra=signature] input[type=text]'); i.focus(); i.value = 'Ouidah'; i.dispatchEvent(new Event('input', { bubbles: true })); }); await sleep(900);
    let pv = await waitPreview(p, async () => { const r = await inPreview(p, 'signature'); return r && r.found ? r : null; });
    ok(pv && pv.cls === 'cvx-sec' && pv.ta === 'start' || (pv && pv.ta === 'left'), 'aperçu : signature à gauche au départ', pv);
    // — Clic « Centré »
    await p.evaluate(() => document.querySelector('.cvx-panel[data-extra=signature] .cvx-segbtn[data-align=center]').click());
    pv = await waitPreview(p, async () => { const r = await inPreview(p, 'signature'); return r && /cvx-al-center/.test(r.cls) ? r : null; });
    ok(!!pv && pv.ta === 'center', 'clic « Centré » : l\'aperçu centre la signature (texte au milieu)', pv);
    ok(!!pv && Math.abs(pv.left - pv.right) < 3 && pv.left > 10, 'texte réellement centré dans la colonne (marges gauche ≈ droite)', pv && [pv.left, pv.right]);
    let st = await p.evaluate(() => [...document.querySelectorAll('.cvx-panel[data-extra=signature] .cvx-segbtn')].map(x => x.getAttribute('aria-checked')).join('|'));
    ok(st === 'false|true|false', 'le bouton « Centré » devient actif', st);
    await p.screenshot({ path: SHOT + '/align-' + vw + '-center.png' });
    // — Clic « À droite »
    await p.evaluate(() => document.querySelector('.cvx-panel[data-extra=signature] .cvx-segbtn[data-align=right]').click());
    pv = await waitPreview(p, async () => { const r = await inPreview(p, 'signature'); return r && /cvx-al-right/.test(r.cls) ? r : null; });
    ok(!!pv && pv.ta === 'right' && pv.right < 3 && pv.left > 10, 'clic « À droite » : texte collé au bord droit de la colonne', pv);
    // — Retour « À gauche » : l'écart d'origine disparaît de la configuration
    await p.evaluate(() => document.querySelector('.cvx-panel[data-extra=signature] .cvx-segbtn[data-align=left]').click());
    pv = await waitPreview(p, async () => { const r = await inPreview(p, 'signature'); return r && r.cls === 'cvx-sec' ? r : null; });
    ok(!!pv, 'retour « À gauche » : classe d\'alignement retirée', pv);
    const cfg0 = await p.evaluate(() => PHCvStudio.secopts.toConfig());
    ok(!cfg0.opts || !cfg0.opts.signature || !('align' in cfg0.opts.signature), 'retour « À gauche » : rien n\'est envoyé au serveur (rendu d\'origine)', cfg0.opts);

    }   // fin des mesures dans l'aperçu (sur téléphone l'aperçu est un volet ouvert à la demande : couvert par le rendu serveur)
    // — Menu ⋮ : groupe « Alignement », synchronisé avec les boutons
    await p.evaluate(() => PHCvStudio.secopts.set('signature', { align: 'right' })); await sleep(200);
    st = await p.evaluate(() => [...document.querySelectorAll('.cvx-panel[data-extra=signature] .cvx-segbtn')].map(x => x.getAttribute('aria-checked')).join('|'));
    ok(st === 'false|false|true', 'réglage fait ailleurs (menu ⋮) : les boutons du formulaire le suivent', st);
    const menu = await p.evaluate(() => {
      PHCvStudio.secopts.openMenu('signature', { left: 40, right: 300, top: 200, bottom: 230 }, 'form');
      const m = document.querySelector('.cvm'); if (!m) { return null; }
      const groups = [...m.querySelectorAll('.cvm-group')].map(g => g.textContent);
      const radios = [...m.querySelectorAll('.cvm-radio')].map(r => ({ t: r.textContent.trim(), on: r.getAttribute('aria-checked') }));
      return { groups, radios };
    });
    ok(menu && menu.groups.includes('Alignement') && menu.groups.includes('Taille de la signature'), 'menu ⋮ de la signature : « Taille de la signature » et « Alignement »', menu && menu.groups);
    const al = menu && menu.radios.filter(r => /Aligné|Centré/.test(r.t));
    ok(al && al.map(r => r.t).join('|') === 'Aligné à gauche|Centré|Aligné à droite' && al.map(r => r.on).join('|') === 'false|false|true', 'menu ⋮ : 3 choix, « Aligné à droite » coché', al);
    await p.evaluate(() => { [...document.querySelectorAll('.cvm .cvm-radio')].find(r => /Centré/.test(r.textContent)).click(); }); await sleep(250);
    st = await p.evaluate(() => [...document.querySelectorAll('.cvx-panel[data-extra=signature] .cvx-segbtn')].map(x => x.getAttribute('aria-checked')).join('|'));
    ok(st === 'false|true|false', 'choix « Centré » dans le menu ⋮ : les boutons du formulaire suivent', st);
    await p.evaluate(() => PHCvStudio.secopts.closeMenu());

    // — Rubrique native : pas d'alignement dans son menu
    const nat = await p.evaluate(() => { PHCvStudio.secopts.openMenu('profil', { left: 40, right: 300, top: 200, bottom: 230 }, 'form'); const m = document.querySelector('.cvm'); const g = m ? [...m.querySelectorAll('.cvm-group')].map(x => x.textContent) : null; PHCvStudio.secopts.closeMenu(); return g; });
    ok(nat && !nat.includes('Alignement'), 'rubrique native (Profil) : pas de groupe « Alignement » (le modèle décide)', nat);

    // — Autre rubrique ajoutée (Stages) : par le menu ⋮ uniquement
    await addPill(p, /Stages/);
    await p.evaluate(() => PHCvStudio.secopts.set('stages', { align: 'center' })); await sleep(300);
    const cfg1 = await p.evaluate(() => PHCvStudio.secopts.toConfig());
    ok(cfg1.opts && cfg1.opts.stages && cfg1.opts.stages.align === 'center' && cfg1.opts.signature && cfg1.opts.signature.align === 'center', 'configuration envoyée : alignement de chaque rubrique', cfg1.opts);

    // — Annuler / refaire (restore d'un instantané)
    const snapA = await p.evaluate(() => PHCvStudio.secopts.toConfig());
    await p.evaluate(() => PHCvStudio.secopts.set('signature', { align: 'right' }));
    await p.evaluate((s) => PHCvStudio.secopts.restore(s), snapA); await sleep(200);
    const back = await p.evaluate(() => PHCvStudio.secopts.get('signature').align);
    ok(back === 'center', 'annuler : l\'alignement revient à « Centré »', back);
    const bad = await p.evaluate(() => { PHCvStudio.secopts.restore({ added: ['signature'], extras: { signature: {} }, opts: { signature: { align: '<script>' }, profil: { align: 'center' } } }); return [PHCvStudio.secopts.get('signature').align, PHCvStudio.secopts.get('profil').align]; });
    ok(bad[0] === 'left' && bad[1] === 'left', 'configuration piégée ou hors liste : ramenée à « à gauche »', bad);

    ok(errs.length === 0, 'aucune erreur JavaScript', errs);
    await p.close();
  }
  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échoués');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
