// Banc d'essai navigateur : confirmation avant toute suppression d'un élément du formulaire (compétence, expérience, formation…).
//   • clic sur la corbeille → une fenêtre demande confirmation ; l'élément est encore là tant qu'on n'a pas répondu
//   • « Annuler », Échap ou clic à côté → rien n'est supprimé       • « Supprimer » → l'élément disparaît, l'aperçu est mis à jour
//   • le titre cite l'élément (« Supprimer « Photoshop » ? ») ; champ vide → titre générique ; texte jamais interprété comme du HTML
//   • « Effacer le contenu » (menu ⋮ de la rubrique) ne rouvre PAS une fenêtre par élément
//   • téléphone : la fenêtre est une feuille pleine largeur, boutons pleine largeur, au pouce
// Le code testé est extrait de resources/views/user/cv-editor.php (le vrai bouton corbeille et le vrai écouteur), pas recopié.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=<node_modules puppeteer> [SHOT_DIR=/tmp/shots] node tests/cv-studio/e2e/browser/delete-confirm.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const fs = require('fs'), path = require('path'), os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

// ── Extraction du vrai code de la page ────────────────────────────────────────────────────────────────────────────
const SRC = fs.readFileSync(path.join(__dirname, '../../../../resources/views/user/cv-editor.php'), 'utf8');
const i0 = SRC.indexOf('function dynItemLabel(el) {'), i1 = SRC.indexOf('window.syncArrFromDOM = function');
const HANDLER = (i0 > 0 && i1 > i0) ? SRC.slice(i0, i1) : '';
const BTN = (SRC.match(/<button class="btn-dyn-remove"[^>]*>[\s\S]*?<\/button>/) || [''])[0];
// Les règles CSS du bouton (écrites en ligne dans cv-editor.php) : la taille mesurée au pouce est celle du vrai site.
const CSS = (SRC.match(/\.btn-dyn-remove[^{}]*\{[^}]*\}|@media \(max-width: 768px\) \{ \.btn-dyn-remove[^\n]*\}/g) || []).join('\n');
const btnFor = (sect, id) => BTN.replace(/data-sect="[^"]*"/, 'data-sect="' + sect + '"').replace(/data-id="[^"]*"/, 'data-id="' + id + '"');

/** Prépare la page : branche le vrai écouteur et construit 3 compétences (la dernière a un nom piégé) avec le vrai bouton corbeille. */
async function setup(p) {
  await p.evaluate(() => { window.__sync = []; window.__upd = 0; window.syncArrFromDOM = (id) => window.__sync.push(id); window.updateCvPreview = () => { window.__upd++; }; });
  await p.addScriptTag({ content: HANDLER });
  await p.addStyleTag({ content: '.dyn-item-header{display:flex;justify-content:flex-end}' + CSS });
  await p.evaluate((btn1, btn2, btn3, btn4) => {
    const box = document.getElementById('competenceSect'); box.innerHTML = '';
    [['c1', 'Photoshop', btn1], ['c2', 'Excel', btn2], ['c3', '<img src=x onerror="window.__xss=1">', btn3], ['c4', '', btn4]].forEach(([id, v, b]) => {
      const d = document.createElement('div'); d.className = 'dyn-item'; d.id = id;
      d.innerHTML = '<div class="dyn-item-header">' + b + '</div><input type="text" data-key="nom">'; box.appendChild(d); d.querySelector('input').value = v;
    });
    window.PHCvStudio.sections.open('competences');
  }, btnFor('competenceSect', 'c1'), btnFor('competenceSect', 'c2'), btnFor('competenceSect', 'c3'), btnFor('competenceSect', 'c4'));
}
const exists = (p, id) => p.evaluate((id) => !!document.getElementById(id), id);
const dlgInfo = (p) => p.evaluate(() => {
  const o = document.querySelectorAll('.cvai-overlay'); if (!o.length) { return null; }
  const d = o[o.length - 1].querySelector('.cvai-dialog, [role=dialog]') || o[o.length - 1];
  const btns = [...d.querySelectorAll('.cvd-actions button, .cvai-actions button')];
  return { count: o.length, cls: d.className, title: (d.querySelector('.cvai-title, h2, [id*=title]') || {}).textContent || '', text: (d.querySelector('.cvc-txt') || {}).textContent || '', imgs: d.querySelectorAll('img').length,
    btns: btns.map(b => b.textContent.trim()), danger: !!d.querySelector('.cvai-danger .cvc-btnic svg'), activeText: document.activeElement ? document.activeElement.textContent.trim() : '', ico: !!d.querySelector('.cvc-ico svg') };
});
const clickTrash = (p, id) => p.evaluate((id) => document.querySelector('#' + id + ' .btn-dyn-remove').click(), id);
const clickDlgBtn = (p, label) => p.evaluate((label) => { const b = [...document.querySelectorAll('.cvai-overlay:last-of-type button')].find(x => x.textContent.trim() === label); if (b) { b.click(); } return !!b; }, label);

(async () => {
  ok(!!HANDLER && !!BTN && CSS.indexOf('max-width: 768px') > 0, 'le vrai écouteur, le vrai bouton corbeille et son CSS ont été extraits de cv-editor.php', { handler: HANDLER.length, btn: BTN.length, css: CSS.length });
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });

  console.log('Ordinateur 1440 × 800');
  {
    const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.setViewport({ width: 1440, height: 800, deviceScaleFactor: 1 }); await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2500);
    await setup(p);

    // 1 — le clic ouvre une fenêtre ; rien n'est supprimé
    await clickTrash(p, 'c1'); await sleep(300);
    let d = await dlgInfo(p);
    ok(d && /cvd-confirm/.test(d.cls), '1. clic sur la corbeille : une fenêtre de confirmation s\'ouvre', d);
    ok(d && d.title === 'Supprimer « Photoshop » ?', '1. le titre cite l\'élément à supprimer', d && d.title);
    ok(d && d.text === 'Cet élément sera retiré de votre CV.', '1. le texte explique ce qui va se passer', d && d.text);
    ok(d && d.btns.join('|') === 'Annuler|Supprimer', '1. deux boutons : Annuler puis Supprimer', d && d.btns);
    ok(d && d.activeText === 'Annuler', '1. le focus est sur « Annuler » (Entrée ne supprime jamais par accident)', d && d.activeText);
    ok(d && d.danger && d.ico, '1. icône corbeille dans le rond d\'en-tête et sur le bouton « Supprimer »', d);
    ok(await exists(p, 'c1'), '1. l\'élément est toujours là tant qu\'on n\'a pas répondu');
    await p.screenshot({ path: SHOT + '/delete-desktop.png' });

    // 2 — Annuler
    await clickDlgBtn(p, 'Annuler'); await sleep(450);
    ok((await dlgInfo(p)) === null, '2. « Annuler » ferme la fenêtre');
    ok(await exists(p, 'c1'), '2. « Annuler » : l\'élément est conservé');
    ok((await p.evaluate(() => window.__sync.length)) === 0, '2. « Annuler » : le formulaire n\'a pas été modifié (aucune resynchronisation)');

    // 3 — Échap
    await clickTrash(p, 'c1'); await sleep(250); await p.keyboard.press('Escape'); await sleep(450);
    ok((await dlgInfo(p)) === null && await exists(p, 'c1'), '3. Échap : la fenêtre se ferme et l\'élément est conservé');

    // 4 — clic à côté de la fenêtre
    await clickTrash(p, 'c1'); await sleep(250);
    await p.evaluate(() => { const o = document.querySelector('.cvai-overlay'); o.dispatchEvent(new MouseEvent('mousedown', { bubbles: true })); }); await sleep(450);
    ok((await dlgInfo(p)) === null && await exists(p, 'c1'), '4. clic à côté de la fenêtre : elle se ferme et l\'élément est conservé');

    // 5 — Supprimer
    await clickTrash(p, 'c1'); await sleep(250); await clickDlgBtn(p, 'Supprimer'); await sleep(700);
    ok(!(await exists(p, 'c1')), '5. « Supprimer » : l\'élément disparaît');
    ok((await p.evaluate(() => window.__sync.join())) === 'competenceSect' && (await p.evaluate(() => window.__upd)) >= 1, '5. le formulaire est resynchronisé et l\'aperçu mis à jour');
    ok(await exists(p, 'c2') && await exists(p, 'c3'), '5. les autres éléments ne sont pas touchés');

    // 6 — les autres éléments : champ vide → titre générique ; nom piégé → texte, jamais du HTML
    await clickTrash(p, 'c4'); await sleep(250); d = await dlgInfo(p);
    ok(d && d.title === 'Supprimer cet élément ?', '6. champ vide : titre générique « Supprimer cet élément ? »', d && d.title);
    await clickDlgBtn(p, 'Annuler'); await sleep(450);
    await clickTrash(p, 'c3'); await sleep(250); d = await dlgInfo(p);
    ok(d && d.imgs === 0 && !(await p.evaluate(() => window.__xss)) && d.title.indexOf('<img') >= 0, '6. nom piégé (<img onerror>) : affiché comme texte, rien n\'est exécuté', d);
    await clickDlgBtn(p, 'Annuler'); await sleep(450);

    // 7 — double clic rapide : une seule fenêtre à la fois (la fenêtre du dessus répond, Échap n'en ferme qu'une)
    await p.evaluate(() => { const b = document.querySelector('#c2 .btn-dyn-remove'); b.click(); b.click(); }); await sleep(300);
    d = await dlgInfo(p);
    await p.keyboard.press('Escape'); await sleep(300); const left1 = await dlgInfo(p); await p.keyboard.press('Escape'); await sleep(300);
    ok((await dlgInfo(p)) === null && await exists(p, 'c2'), '7. double clic : on peut tout fermer avec Échap, l\'élément est conservé', { opened: d && d.count, afterEsc1: left1 && left1.count });

    // 8 — « Effacer le contenu » : aucune fenêtre par élément
    await p.evaluate(() => { window.__sync.length = 0; });
    const cleared = await p.evaluate(() => PHCvStudio.sections.clear('competences'));
    await sleep(120);
    ok(cleared === true && (await dlgInfo(p)) === null, '8. « Effacer le contenu » : aucune fenêtre de confirmation par élément', { cleared });
    await sleep(700);
    ok((await p.evaluate(() => document.querySelectorAll('#competenceSect .dyn-item').length)) === 0, '8. « Effacer le contenu » : tous les éléments sont bien retirés');
    ok((await p.evaluate(() => document.querySelectorAll('#competenceSect [data-confirmed]').length)) === 0 && errs.length === 0, '8. aucune marque résiduelle, aucune erreur JavaScript', errs);

    // 9 — le marqueur ne s'attrape pas à la main : un vrai clic (sans marque) demande toujours confirmation
    await setup(p);
    await clickTrash(p, 'c2'); await sleep(250);
    ok((await dlgInfo(p)) !== null, '9. après « Effacer le contenu », un clic sur la corbeille demande de nouveau confirmation');
    await p.keyboard.press('Escape'); await sleep(300);
    await p.close();
  }

  console.log('Téléphone 390 × 844');
  {
    const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.setViewport({ width: 390, height: 844, deviceScaleFactor: 2, isMobile: true, hasTouch: true });
    await p.goto('http://localhost:8791/?tpl=cvclassique&mob=1'); await sleep(2500);
    await setup(p);
    await p.evaluate(() => document.querySelector('#c1 .btn-dyn-remove').scrollIntoView({ block: 'center' }));
    const btnBox = await p.evaluate(() => { const r = document.querySelector('#c1 .btn-dyn-remove').getBoundingClientRect(); return { w: r.width, h: r.height }; });
    ok(btnBox.w >= 40 && btnBox.h >= 40, 'la corbeille mesure au moins 40 × 40 px au pouce', btnBox);
    await p.tap('#c1 .btn-dyn-remove'); await sleep(450);
    const d = await dlgInfo(p);
    ok(d && d.title === 'Supprimer « Photoshop » ?', 'le toucher ouvre la confirmation', d);
    const geo = await p.evaluate(() => {
      const dlg = document.querySelector('.cvai-overlay .cvd-confirm'); const r = dlg.getBoundingClientRect();
      const bs = [...dlg.querySelectorAll('.cvd-actions button')].map(b => { const q = b.getBoundingClientRect(); return { w: Math.round(q.width), h: Math.round(q.height), t: Math.round(q.top) }; });
      return { left: Math.round(r.left), right: Math.round(r.right), bottom: Math.round(r.bottom), vw: innerWidth, vh: innerHeight, bs };
    });
    ok(geo.left <= 1 && geo.right >= geo.vw - 1, 'la fenêtre occupe toute la largeur du téléphone (pas d\'espace vide sur les côtés)', geo);
    ok(geo.bottom >= geo.vh - 1, 'la fenêtre est collée en bas de l\'écran (feuille)', geo);
    ok(geo.bs.length === 2 && geo.bs.every(x => x.w >= geo.vw - 40 && x.h >= 44), 'les deux boutons couvrent toute la largeur et mesurent au moins 44 px de haut', geo.bs);
    ok(geo.bs.length === 2 && geo.bs[0].t > geo.bs[1].t, 'le bouton « Supprimer » est au-dessus, « Annuler » en dessous (à portée du pouce)', geo.bs);
    await p.screenshot({ path: SHOT + '/delete-mobile.png' });
    await p.evaluate(() => { [...document.querySelectorAll('.cvai-overlay button')].find(x => x.textContent.trim() === 'Supprimer').click(); }); await sleep(700);
    ok(!(await exists(p, 'c1')), 'téléphone : « Supprimer » retire l\'élément');
    ok(errs.length === 0, 'aucune erreur JavaScript', errs);
    await p.close();
  }
  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échoués');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
