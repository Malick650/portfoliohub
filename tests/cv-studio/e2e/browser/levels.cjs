// Banc d'essai navigateur : SÉLECTEURS DE NIVEAU du formulaire de CV (compétences, logiciels, langues).
// Le CSS et le JavaScript sont EXTRAITS de resources/views/user/cv-editor.php (vrai code, pas une copie) puis exécutés dans Chrome
// à 320, 390 et 1280 px : gabarit plein largeur, zones de toucher, aucun débordement, états visuels, clic réel.
// Lancer : NODE_PATH=/tmp/pt/node_modules SHOT_DIR=/tmp/shots node tests/cv-studio/e2e/browser/levels.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const fs = require('fs'), path = require('path'), os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const view = fs.readFileSync(path.resolve(__dirname, '../../../../resources/views/user/cv-editor.php'), 'utf8');
const cut = (a, b) => { const i = view.indexOf(a), j = view.indexOf(b, i + a.length); if (i < 0 || j < 0) { throw new Error('repère introuvable : ' + a + ' / ' + b); } return view.slice(i, j); };

const root = cut(':root {', '\n}\n') + '\n}';
const css = cut('/* Niveau — compétences et logiciels', '@media (prefers-reduced-motion: reduce) { .level-btn, .lvl-chip') + '@media (prefers-reduced-motion: reduce) { .level-btn, .lvl-chip { transition: none; } }';
const js = [
  cut('// ═══ SÉLECTEURS DE NIVEAU', '// COMPÉTENCES\nwindow.addCompetence'),
  cut('window.addCompetence = function addCompetence', '// LANGUES'),
  cut('window.addLangue = function addLangue', '// LOGICIELS'),
  cut('window.addProjet = function addProjet', '// CERTIFICATIONS'),
].join('\n');

const page = `<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<style>${root}
*{box-sizing:border-box} body{margin:0;font-family:Nunito,system-ui,sans-serif;background:var(--bg);color:var(--text)}
.panel{background:#fff;border:1px solid var(--border-card);border-radius:16px;padding:16px 12px;margin:10px}
.dyn-item{border:1px solid var(--border);border-radius:12px;padding:12px;margin-bottom:10px}
.form-group{margin-bottom:12px} .form-label{display:block;font-size:.8rem;font-weight:700;margin-bottom:6px}
.form-input,.form-select{width:100%;height:42px;border:1.5px solid var(--border);border-radius:10px;padding:0 12px;font:inherit}
.dyn-item-header,.btn-dyn-remove,.dyn-drag-handle,.dyn-move-btn{display:none}
${css}</style></head><body><div class="panel"><div id="competenceSect"></div><div id="projetSect"></div><div id="langueSect"></div></div>
<script>
var dynCounters={competence:0,langue:0,projet:0},competences=[],langues=[],projets=[],previews=0;
window.updateCvPreview=function(){previews++};window.initDragFromHandle=function(){};window.moveDynItem=function(){};
document.addEventListener('change',function(e){var el=e.target,a=el.dataset.arr;if(!a)return;var arr=({competences:competences,langues:langues,projets:projets})[a];var i=parseInt(el.dataset.idx,10);if(arr&&arr[i]){arr[i][el.dataset.key]=el.value}window.updateCvPreview()});
${js}
addCompetence({nom:'JavaScript',niveau:'3'});addCompetence({nom:'Photoshop',niveau:'5'});addProjet({nom:'Excel',niveau:'2'});
addLangue({langue:'Français',niveau:'natif'});addLangue({langue:'Anglais',niveau:'intermediaire'});
</script></body></html>`;

const rect = (p, sel, i = 0) => p.evaluate((s, k) => { const e = document.querySelectorAll(s)[k]; if (!e) { return null; } const r = e.getBoundingClientRect(); return { x: r.x, y: r.y, w: r.width, h: r.height, r: r.right, b: r.bottom }; }, sel, i);

async function run(b, w, h, name) {
  console.log(`${name} ${w} × ${h}`);
  const p = await b.newPage(); const errs = [];
  p.on('pageerror', e => errs.push(e.message));
  await p.setViewport({ width: w, height: h, deviceScaleFactor: 2, isMobile: w < 1025, hasTouch: w < 1025 });
  await p.setContent(page, { waitUntil: 'load' });
  ok(errs.length === 0, 'aucune erreur JavaScript', errs);
  const group = await rect(p, '#competenceSect .form-group:nth-of-type(2)');   // le bloc « Niveau » : la jauge doit le remplir
  const track = await rect(p, '.lvl-track');
  ok(track && group && Math.abs(track.w - group.w) <= 1 && track.x >= group.x - 1, 'la jauge occupe toute la largeur du bloc (pas de vide sur les côtés)', { track, group });
  const bw = await p.evaluate(() => [...document.querySelectorAll('.lvl-track')[0].children].map(b => Math.round(b.getBoundingClientRect().width * 10) / 10));
  ok(bw.length === 5 && Math.max(...bw) - Math.min(...bw) <= 0.6, '5 segments de même largeur', bw);
  const bh = (await rect(p, '.lvl-track .level-btn')).h;
  ok(bh >= (w < 601 ? 44 : 40), 'zone de toucher suffisante (' + bh + ' px)', bh);
  ok(await p.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth), 'aucun défilement horizontal de la page');
  // états visuels : actif en dégradé, précédents teintés, suivants neutres
  const st = await p.evaluate(() => [...document.querySelectorAll('.lvl-track')[0].children].map(b => { const c = getComputedStyle(b); return { bg: c.backgroundImage !== 'none' ? 'grad' : c.backgroundColor, color: c.color }; }));
  ok(st[2].bg === 'grad' && st[2].color === 'rgb(255, 255, 255)', 'segment actif : dégradé du site, chiffre blanc', st[2]);
  ok(st[0].bg !== 'grad' && st[1].bg !== 'grad' && st[0].bg === st[1].bg && st[0].bg !== st[3].bg, 'segments précédents teintés, suivants neutres', st);
  // pastilles de langue : chaque ligne se remplit jusqu'au bord
  const chips = await p.evaluate(() => { const g = document.querySelectorAll('.lvl-chips')[0]; const gr = g.getBoundingClientRect(); const rows = {}; [...g.children].forEach(c => { const r = c.getBoundingClientRect(); const k = Math.round(r.y); (rows[k] = rows[k] || []).push(r.right); }); return { right: gr.right, rows: Object.values(rows).map(a => Math.max(...a)), n: g.children.length, h: g.children[0].getBoundingClientRect().height }; });
  ok(chips.n === 6 && chips.rows.every(rr => Math.abs(rr - chips.right) <= 1.5), 'pastilles de langue : chaque ligne va jusqu\'au bord (aucun vide)', chips);
  ok(chips.h >= (w < 601 ? 44 : 40), 'pastilles : zone de toucher suffisante (' + chips.h + ' px)', chips.h);
  ok(await p.evaluate(() => getComputedStyle(document.querySelector('select.lvl-select')).display === 'none'), 'la liste déroulante d\'origine est masquée');
  // vrai clic
  await p.evaluate(() => document.querySelectorAll('.lvl-track .level-btn')[3].scrollIntoView({ block: 'center' }));
  const seg4 = await rect(p, '.lvl-track .level-btn', 3);
  await p.mouse.click(seg4.x + seg4.w / 2, seg4.y + seg4.h / 2);
  const after = await p.evaluate(() => ({ active: document.querySelector('.lvl-track .level-btn.active').dataset.val, word: document.querySelector('.lvl-word').textContent, num: document.querySelector('.lvl-num').textContent, data: competences[0].niveau, lit: document.querySelectorAll('.lvl-track')[0].querySelectorAll('.is-on').length }));
  ok(after.active === '4' && after.word === 'Avancé' && after.num === '4/5' && after.data === '4' && after.lit === 4, 'vrai clic sur le segment 4 : actif, « Avancé 4/5 », donnée à jour, 4 segments allumés', after);
  const c2 = await p.evaluate(() => { document.querySelectorAll('.lvl-chips')[1].scrollIntoView({ block: 'center' }); const g = document.querySelectorAll('.lvl-chips')[1]; const r = g.children[3].getBoundingClientRect(); return { x: r.x + r.width / 2, y: r.y + r.height / 2 }; });
  await p.mouse.click(c2.x, c2.y);
  const lg = await p.evaluate(() => ({ v: langues[1].niveau, sel: document.querySelectorAll('select.lvl-select')[1].value, active: document.querySelectorAll('.lvl-chips')[1].querySelector('.active').textContent }));
  ok(lg.v === 'bilingue' && lg.sel === 'bilingue' && lg.active === 'Bilingue', 'vrai clic sur « Bilingue » : donnée, liste d\'origine et pastille à jour', lg);
  await new Promise(r => setTimeout(r, 450));   // laisse finir les transitions avant la capture
  await p.screenshot({ path: path.join(SHOT, `levels-${w}.png`), fullPage: true });
  await p.close();
}

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  await run(b, 390, 844, 'Téléphone');
  await run(b, 320, 700, 'Petit téléphone');
  await run(b, 1280, 800, 'Ordinateur');
  await b.close();
  console.log(`\n${pass} réussis, ${fail} échoués`);
  process.exit(fail ? 1 : 0);
})();
