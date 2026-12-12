const { createRequire } = require('module'); const rq = createRequire('/tmp/pt/package.json'); let chromium = rq('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = rq('puppeteer-core');
const fs = require('fs'); const root = '/home/claude/work/portfoliohub-laravel/public/js/cv-studio/';
const bridge = fs.readFileSync(root + 'preview-bridge.js', 'utf8'), core = fs.readFileSync(root + 'studio.core.js', 'utf8'), target = fs.readFileSync(root + 'studio.target.js', 'utf8');
const templates = ['cvclassique','cvgray','cvgreen','cvmoderne','cvnavy','cvorange','cvrouge','cvteal','cvtwocol'];
const formHtml = `<div class="cv-form-col"><div id="experienceSect">
 <div class="dyn-item" id="e0"><input data-key="poste" value="Chauffeur camion"><input data-key="entreprise" value="Medlog Transport"><input data-key="date_debut" value="2020"><input data-key="date_fin" value=""><textarea data-key="description" id="d0"><ul><li>Livraison express</li></ul></textarea><div class="cv-rte"><div class="cv-rte-editor" id="rte0"></div></div></div>
 <div class="dyn-item" id="e1"><input data-key="poste" value="Chauffeur poids lourds"><input data-key="entreprise" value="Chez un particulier"><input data-key="date_debut" value="2015"><input data-key="date_fin" value="2019"><textarea data-key="description" id="d1"><ul><li>Transport huile</li><li>Securite routiere</li></ul></textarea><div class="cv-rte"><div class="cv-rte-editor" id="rte1"></div></div></div>
</div></div>`;
(async () => {
  const b = await puppeteer.launch({ args: [...chromium.args, '--allow-file-access-from-files'], executablePath: await chromium.executablePath(), headless: true });
  let ok = 0, ko = 0; const fails = [];
  for (const tpl of templates) {
    const html = fs.readFileSync(`/tmp/e2e/${tpl}.html`, 'utf8');
    const p = await b.newPage(); await p.setViewport({ width: 1000, height: 1400 });
    const srcdoc = html.replace('</body>', '<script>' + bridge.replace(/<\/script>/g, '<\\/script>') + '</script></body>');
    await p.setContent(`<body style="margin:0">${formHtml}<iframe id="f" style="width:900px;height:1300px;border:0" sandbox="allow-scripts"></iframe></body>`);
    await p.evaluate((s) => { document.getElementById('f').srcdoc = s; }, srcdoc);
    await new Promise(r => setTimeout(r, 700));
    await p.evaluate(core); await p.evaluate(target); await p.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
    await p.evaluate(() => { window.__msgs = []; window.addEventListener('message', e => window.__msgs.push(e.data)); });
    const frame = p.frames().find(f => f !== p.mainFrame());
    // point de clic sur une sous-chaîne d'un texte du modèle (ou null)
    async function pointFor(text, which) {
      return frame.evaluate((text, which) => {
        const walker = document.createTreeWalker(document.body, 4); let n;
        while ((n = walker.nextNode())) {
          const i = n.nodeValue.indexOf(text); if (i < 0) continue;
          if (!n.parentElement || /SCRIPT|STYLE/.test(n.parentElement.tagName)) continue;
          if (!document.querySelector('[data-cv-section]') || !n.parentElement.closest('[data-cv-section]')) continue;
          const r = document.createRange(); r.setStart(n, i); r.setEnd(n, i + text.length);
          const bb = r.getBoundingClientRect(); if (!bb.width) continue;
          return { x: bb.left + bb.width / 2, y: bb.top + bb.height / 2 };
        }
        return null;
      }, text, which);
    }
    const cases = [
      ['Chauffeur camion', 'e0', 'poste'], ['Chauffeur poids lourds', 'e1', 'poste'],
      ['Medlog Transport', 'e0', 'entreprise'], ['Chez un particulier', 'e1', 'entreprise'],
      ['2015', 'e1', 'date_debut'], ['2019', 'e1', 'date_fin'], ['2020', 'e0', 'date_debut'],
      ['Livraison express', 'e0', 'description'], ['Securite routiere', 'e1', 'description'],
    ];
    for (const [text, item, key] of cases) {
      const pt = await pointFor(text); const label = `${tpl}: « ${text} » → ${item}.${key}`;
      if (!pt) { fails.push(label + '  (texte introuvable dans le rendu)'); ko++; continue; }
      await p.evaluate(() => { window.__msgs.length = 0; });
      const off = await p.evaluate(() => { const r = document.getElementById('f').getBoundingClientRect(); return { x: r.left, y: r.top }; }); await p.mouse.click(pt.x + off.x, pt.y + off.y); await new Promise(r => setTimeout(r, 120));
      const res = await p.evaluate(() => {
        const m = window.__msgs.find(x => x && x.type === 'cv-studio:click'); if (!m) return { err: 'aucun message de clic' };
        const el = PHCvStudio.target.resolve({ def: { list: '#experienceSect' }, body: [] }, m);
        if (!el) return { err: 'aucun champ', m };
        const it = el.closest('.dyn-item');
        let k = el.dataset.key; if (!k) { const ta = it.querySelector('textarea'); if (el.closest('.cv-rte')) k = 'description'; }
        return { item: it && it.id, key: k, section: m.section };
      });
      if (res.item === item && res.key === key) ok++; else { ko++; fails.push(`${label}  ← obtenu ${JSON.stringify(res)}`); }
    }
    await p.close();
  }
  console.log(`${ok} réussis, ${ko} échoués`); fails.forEach(f => console.log('  ✘', f)); await b.close();
})();
