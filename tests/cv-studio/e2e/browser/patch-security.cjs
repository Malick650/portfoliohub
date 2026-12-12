// Sécurité de la mise à jour en place : un HTML hostile envoyé au pont ne doit ni exécuter de script, ni garder d'attribut
// on*, ni de lien javascript: ; un message venant d'une autre fenêtre que le parent est ignoré.
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const sleep = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ args: [...chromium.args], executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); await p.setViewport({ width: 1440, height: 900 });
  await p.setRequestInterception(true); p.on('request', r => /fonts\.(googleapis|gstatic)/.test(r.url()) ? r.respond({ status: 200, contentType: 'text/css', body: '' }).catch(() => {}) : r.continue().catch(() => {}));
  await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2800);
  let ok = 0, ko = 0; const check = (n, c) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + n); };
  const fr = async () => await (await p.$('.cv-live-frame.is-front')).contentFrame();
  let f = await fr();
  await f.evaluate(() => { window.__pwn = 0; });
  const evil = '<!doctype html><html><head><style>body{}</style></head><body><div id="x" onclick="parent.__pwn=1" data-a="1">Texte</div>'
    + '<img id="i" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=" onerror="window.__pwn=2" onload="window.__pwn=3">'
    + '<a id="l" href="javascript:window.__pwn=4">lien</a><script>window.__pwn=5</script><svg onload="window.__pwn=6" id="s"><circle r="2"/></svg></body></html>';
  await p.evaluate(h => { const w = document.querySelector('.cv-live-frame.is-front').contentWindow; w.postMessage({ type: 'cv-studio:patch', id: 9001, html: h }, '*'); }, evil);
  await sleep(500);
  const r = await f.evaluate(() => ({
    pwn: window.__pwn, hasScript: !!document.querySelector('script:not([src])'),
    onclick: document.getElementById('x') && document.getElementById('x').getAttribute('onclick'),
    onerror: document.getElementById('i') && document.getElementById('i').getAttribute('onerror'),
    onload: document.getElementById('i') && document.getElementById('i').getAttribute('onload'),
    href: document.getElementById('l') && document.getElementById('l').getAttribute('href'),
    svgOnload: document.getElementById('s') && document.getElementById('s').getAttribute('onload'),
    data: document.getElementById('x') && document.getElementById('x').getAttribute('data-a'),
    bridge: !!document.getElementById('cv-studio-hover'),
  }));
  check('le contenu valide est appliqué (texte et attribut data-*)', r.data === '1');
  check('aucun script exécuté (rien n\'a modifié window.__pwn)', !r.pwn);
  check('<script> ignoré', !r.hasScript);
  check('attributs on* supprimés (onclick, onerror, onload, svg onload)', !r.onclick && !r.onerror && !r.onload && !r.svgOnload);
  check('lien javascript: supprimé', !r.href);
  check('les nœuds du pont (cadre de survol) sont conservés', r.bridge);
  // un message venant d'une AUTRE fenêtre que le parent est ignoré
  const other = await p.evaluate(async () => {
    const x = document.createElement('iframe'); x.srcdoc = '<script>1</script>'; document.body.appendChild(x);
    await new Promise(r => { x.onload = r; });
    const target = document.querySelector('.cv-live-frame.is-front').contentWindow;
    x.contentWindow.eval("0"); // fenêtre voisine (même origine ici : suffit pour tester la vérification de la source)
    x.contentWindow.top === window; 
    x.contentWindow.__t = target;
    x.contentWindow.eval("window.__t.postMessage({type:'cv-studio:patch',id:77,html:'<!doctype html><body><p id=\"intrus\">x</p></body>'},'*')");
    await new Promise(r => setTimeout(r, 400)); x.remove(); return true;
  });
  f = await fr();
  check('message d\'une fenêtre non parente ignoré', !(await f.evaluate(() => !!document.getElementById('intrus'))));
  console.log(ok + ' réussis, ' + ko + ' échoués');
  await b.close(); process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
