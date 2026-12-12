// Banc d'essai navigateur : éditeur de PORTFOLIO — confirmation avant de supprimer un élément (compétence, projet…), comme dans l'éditeur de CV.
//   • clic sur la corbeille → la popup demande confirmation, l'élément est encore là     • « Annuler » → conservé     • « Supprimer » → retiré, aperçu mis à jour
//   • le titre cite l'élément ; champ vide → titre générique ; nom piégé → affiché comme texte, jamais exécuté
//   • même règle pour les éléments « séparés » (removeSepItem)
// Le code testé est extrait de resources/views/user/portfolio-editor.php (popup, balisage, fonctions), pas recopié. Aucun serveur de banc nécessaire.
// Lancer : NODE_PATH=<node_modules puppeteer> node tests/cv-studio/e2e/browser/portfolio-delete.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const fs = require('fs'), path = require('path');
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };

const SRC = fs.readFileSync(path.join(__dirname, '../../../../resources/views/user/portfolio-editor.php'), 'utf8');
const cut = (from, to) => { const i = SRC.indexOf(from); if (i < 0) { return ''; } const j = SRC.indexOf(to, i + from.length); return j < 0 ? '' : SRC.slice(i, j); };
const POPUP_CSS = cut('.cconfirm-overlay{display:none', '</style>');
const POPUP_HTML = cut('<div class="cconfirm-overlay" id="cconfirmOverlay">', '<script>');
const CONFIRM_FN = cut('function customConfirm(message, opts = {}) {', '</script>');
const REMOVE_FNS = cut("// Nom de l'élément à retirer", '\n// \n// DRAG & DROP');
const SEP_FN = cut('async function removeSepItem(btn){', '\n}\n') + '\n}';

(async () => {
  ok(POPUP_CSS.length > 200 && POPUP_HTML.includes('cconfirmOkBtn') && CONFIRM_FN.includes('resolve') && REMOVE_FNS.includes('async function removeDynItem') && SEP_FN.includes('confirmItemRemoval'),
    'popup, fonctions de confirmation et de suppression extraites de portfolio-editor.php', { css: POPUP_CSS.length, html: POPUP_HTML.length, fn: CONFIRM_FN.length, rm: REMOVE_FNS.length, sep: SEP_FN.length });
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.setViewport({ width: 1100, height: 700 });
  await p.setContent('<!doctype html><meta charset="utf-8"><style>' + POPUP_CSS + '</style><body><div id="list"></div>' + POPUP_HTML + '</body>');
  await p.evaluate(() => { window.__prev = []; window.__sort = []; window.renderDynPreview = (t) => window.__prev.push(t); window.updateSortHint = (t) => window.__sort.push(t); });
  await p.addScriptTag({ content: CONFIRM_FN + '\n' + REMOVE_FNS + '\n' + SEP_FN });
  await p.evaluate(() => {
    const box = document.getElementById('list');
    [['dyn-competences-0', 'Photoshop'], ['dyn-competences-1', ''], ['dyn-competences-2', '<img src=x onerror="window.__xss=1">']].forEach(([id, v]) => {
      const d = document.createElement('div'); d.className = 'dyn-item'; d.id = id; d.innerHTML = '<input type="text" value="">'; d.querySelector('input').value = v; box.appendChild(d);
    });
    const s = document.createElement('div'); s.className = 'dyn-item'; s.id = 'sep1'; s.dataset.sepType = 'projets'; s.innerHTML = '<input type="text"><button id="sepbtn" type="button" onclick="removeSepItem(this)">x</button>'; s.querySelector('input').value = 'Mon site'; box.appendChild(s);
  });
  const dlg = () => p.evaluate(() => { const o = document.getElementById('cconfirmOverlay'); return { open: o.classList.contains('active'), title: document.getElementById('cconfirmTitle').textContent, msg: document.getElementById('cconfirmMsg').textContent, ok: document.getElementById('cconfirmOkBtn').textContent, imgs: o.querySelectorAll('img').length }; });
  const has = (id) => p.evaluate((id) => !!document.getElementById(id), id);
  // (les appels ne renvoient jamais la promesse : elle ne se résout qu'après la réponse de l'utilisateur, l'attendre bloquerait le test)
  const press = (id) => p.evaluate((id) => { document.getElementById(id).click(); }, id);

  await p.evaluate(() => { removeDynItem('competences', 0); }); await sleep(200);
  let d = await dlg();
  ok(d.open && d.title === 'Supprimer « Photoshop » ?' && d.ok === 'Supprimer' && d.msg === 'Cet élément sera retiré de votre portfolio.', '1. la popup s\'ouvre, cite l\'élément et propose « Supprimer »', d);
  ok(await has('dyn-competences-0'), '1. l\'élément est encore là tant qu\'on n\'a pas répondu');
  await press('cconfirmCancelBtn'); await sleep(450);
  ok(!(await dlg()).open && await has('dyn-competences-0') && (await p.evaluate(() => window.__prev.length)) === 0, '2. « Annuler » : popup fermée, élément conservé, aperçu inchangé');
  await p.evaluate(() => { removeDynItem('competences', 0); }); await sleep(200); await press('cconfirmOkBtn'); await sleep(700);
  ok(!(await has('dyn-competences-0')), '3. « Supprimer » : l\'élément disparaît');
  ok((await p.evaluate(() => window.__prev.join())) === 'competences' && (await p.evaluate(() => window.__sort.join())) === 'competences', '3. l\'aperçu et l\'indicateur de tri sont mis à jour');
  await p.evaluate(() => { removeDynItem('competences', 1); }); await sleep(200); d = await dlg();
  ok(d.open && d.title === 'Supprimer cet élément ?', '4. champ vide : titre générique', d);
  await press('cconfirmCancelBtn'); await sleep(400);
  await p.evaluate(() => { removeDynItem('competences', 2); }); await sleep(200); d = await dlg();
  ok(d.open && d.imgs === 0 && d.title.includes('<img') && !(await p.evaluate(() => window.__xss)), '5. nom piégé : affiché comme texte, rien n\'est exécuté', d);
  await press('cconfirmCancelBtn'); await sleep(400);
  await p.evaluate(() => { removeDynItem('competences', 99); }); await sleep(150);
  ok(!(await dlg()).open, '6. élément inexistant : aucune popup, aucune erreur');
  await press('sepbtn'); await sleep(250); d = await dlg();
  ok(d.open && d.title === 'Supprimer « Mon site » ?' && await has('sep1'), '7. élément « séparé » : même confirmation, élément conservé en attendant', d);
  await press('cconfirmCancelBtn'); await sleep(400);
  ok(await has('sep1'), '7. « Annuler » : conservé');
  await press('sepbtn'); await sleep(250); await press('cconfirmOkBtn'); await sleep(500);
  ok(!(await has('sep1')) && (await p.evaluate(() => window.__prev.includes('projets'))), '7. « Supprimer » : retiré et aperçu mis à jour');
  ok(errs.length === 0, 'aucune erreur JavaScript', errs);
  await b.close();
  console.log('\n' + pass + ' réussis, ' + fail + ' échoués');
  process.exit(fail ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });
