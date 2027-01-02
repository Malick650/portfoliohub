/**
 * Captures du guide d'utilisation (D-160) : ouvre les VRAIS écrans du site local, en ordinateur et en téléphone, et note où se trouve chaque élément expliqué.
 * Lit resources/guide/guide.json, écrit public/img/guide/{ecran}-{ordi|tel}.webp et resources/guide/positions.json (positions en % de l'image).
 * Site local allumé, compte d'essai du site local dans GUIDE_COMPTE et GUIDE_MDP, puis : node tools/dev/photographier-guide.mjs [écran…]
 * « --liste /adresse » écrit les boutons d'une page au lieu de photographier. À relancer quand un écran change d'apparence.
 */
import { spawn } from 'child_process';
import fs from 'fs';
import path from 'path';

const args = process.argv.slice(2), BASE = process.env.SITE || 'http://localhost:8000', RACINE = path.resolve(import.meta.dirname, '../..');
if (!/^(localhost|127\.0\.0\.1|[\w-]+\.localhost)$/.test(new URL(BASE).hostname)) { throw new Error('Site local seulement.'); }
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const dors = (ms) => new Promise((r) => setTimeout(r, ms));
const FORMATS = { ordi: { l: 1280, h: 800, z: 1.5, tel: false }, tel: { l: 390, h: 780, z: 2, tel: true } };
const lire = (f, sinon) => { try { return JSON.parse(fs.readFileSync(path.join(RACINE, f), 'utf8')); } catch (e) { if (sinon === undefined) { throw e; } return sinon; } };

async function ouvrir(nom) {
  const port = 21000 + (process.pid * 3 + (nom === 'tel' ? 7 : 0)) % 20000, profil = path.join(process.env.TEMP || '/tmp', 'ph-guide-' + port);
  const p = spawn(CHROME, ['--headless=new', '--remote-debugging-port=' + port, '--user-data-dir=' + profil, '--no-first-run', '--disable-site-isolation-trials', '--disable-features=IsolateSandboxedIframes,IsolateOrigins,site-per-process', '--hide-scrollbars', 'about:blank'], { stdio: 'ignore' });
  let cible;
  for (let i = 0; i < 60 && !cible; i++) { await dors(250); try { cible = (await (await fetch(`http://127.0.0.1:${port}/json`)).json()).find((x) => x.type === 'page'); } catch { /* pas encore prêt */ } }
  const ws = new WebSocket(cible.webSocketDebuggerUrl); await new Promise((r) => { ws.onopen = r; });
  let n = 0; const att = {};
  ws.onmessage = (m) => { const d = JSON.parse(m.data); if (d.id) { att[d.id](d.result || d); delete att[d.id]; } };
  const c = (method, params = {}) => new Promise((r) => { const id = ++n; att[id] = r; ws.send(JSON.stringify({ id, method, params })); });
  const js = async (e) => { const r = await c('Runtime.evaluate', { expression: e, awaitPromise: true, returnByValue: true }); if (r.exceptionDetails) { throw new Error(r.exceptionDetails.exception?.description || 'script'); } return r.result.value; };
  const F = FORMATS[nom];
  await c('Page.enable'); await c('Emulation.setDeviceMetricsOverride', { width: F.l, height: F.h, deviceScaleFactor: F.z, mobile: F.tel });
  await c('Emulation.setEmulatedMedia', { features: [{ name: 'prefers-color-scheme', value: 'light' }, { name: 'prefers-reduced-motion', value: 'reduce' }] });
  // Ni visite guidée, ni proposition d'installation, ni bulle de discussion sur les images ; nom d'exemple à la place du compte d'essai.
  await c('Page.addScriptToEvaluateOnNewDocument', { source: `try{localStorage.setItem('theme','light');localStorage.setItem('ph_visites','{"a":"non","b":"non"}')}catch(e){}
    document.addEventListener('DOMContentLoaded',()=>{const s=document.createElement('style');s.textContent='.ph-chat-btn,.phi-pill,.phv-p,#oja,.ph-cookie,.cookie-banner,.phv-aide{display:none!important}*{caret-color:transparent!important}';document.head.append(s)});` });
  const aller = async (u) => { await c('Page.navigate', { url: BASE + u }); for (let i = 0; i < 60; i++) { await dors(250); if (await js("document.readyState==='complete'")) { break; } } await dors(2200); };
  return { c, js, aller, F, fermer: async () => { ws.close(); p.kill(); await dors(500); try { fs.rmSync(profil, { recursive: true, force: true }); } catch { /* Windows garde parfois un fichier */ } } };
}

const TROUVER = `window.__v=e=>{if(!e||!e.getClientRects().length)return false;const r=e.getBoundingClientRect(),s=getComputedStyle(e);return r.width>6&&r.height>6&&s.visibility!=='hidden'&&+s.opacity>.05};
window.__o=e=>{const r=e.getBoundingClientRect();if(r.bottom<8||r.top>innerHeight-8||r.right<8||r.left>innerWidth-8)return false;const q=document.elementFromPoint(Math.min(innerWidth-2,Math.max(1,r.left+r.width/2)),Math.min(innerHeight-2,Math.max(1,r.top+Math.min(r.height/2,60))));return !q||e.contains(q)||q.contains(e)};
window.__t=(s,ecran)=>{for(const p of s.split('||')){const m=p.trim().match(/^(.*?)(?:@(\\d+))?(?:~(.+))?$/),l=[...document.querySelectorAll(m[1])].filter(__v).filter(e=>!m[3]||(e.innerText+' '+(e.getAttribute('aria-label')||'')+' '+(e.title||'')+' '+(e.dataset.tip||'')).toLowerCase().includes(m[3].toLowerCase())).filter(e=>!ecran||__o(e));const e=l[+(m[2]||0)];if(e)return e}return null};
window.__n=()=>{const w=document.createTreeWalker(document.body,4);let n;while(n=w.nextNode()){if(n.data.includes('localhost:8000'))n.data=n.data.replace(/https?:\\/\\/localhost:8000/g,'https://jobespace.com');if(/[\\w.]+@portfoliohub\\.test/.test(n.data))n.data=n.data.replace(/[\\w.]+@portfoliohub\\.test/g,'awa@exemple.com')}for(const i of document.querySelectorAll('input'))if(/@portfoliohub\\.test/.test(i.value))i.value='awa@exemple.com';for(const b of document.querySelectorAll('button'))if(/^Activer les notifications/.test(b.innerText)){let p=b;while(p.parentElement!==document.body&&getComputedStyle(p).position!=='fixed')p=p.parentElement;p.style.display='none'}};`;

/** Une seule connexion pour les deux formats, gardée une heure dans le dossier temporaire du poste. */
async function connexion() {
  const f = path.join(process.env.TEMP || '/tmp', 'ph-guide-session.json');
  try { if (Date.now() - fs.statSync(f).mtimeMs < 3600e3) { return JSON.parse(fs.readFileSync(f, 'utf8')); } } catch { /* première fois */ }
  const o = await ouvrir('ordi');
  try {
    await o.aller('/login');
    await o.js(`(()=>{const m=document.querySelector('input[type=password]'),f=m.form;f.querySelector('input[type=email],input[name=email],input[name=identifiant]').value=${JSON.stringify(process.env.GUIDE_COMPTE)};m.value=${JSON.stringify(process.env.GUIDE_MDP)};f.querySelector('button[type=submit]').click()})()`);
    for (let i = 0; i < 40 && (await o.js('location.pathname').catch(() => 'login')).includes('login'); i++) { await dors(300); }
    if ((await o.js('location.pathname')).includes('login')) { throw new Error('Connexion refusée : ' + (await o.js("document.body.innerText.match(/.*(incorrect|tentative|trop|robot).*/i)?.[0]||''"))); }
    const l = (await o.c('Network.getCookies', { urls: [BASE] })).cookies.map(({ name, value, domain, path: p, httpOnly }) => ({ name, value, domain, path: p, httpOnly }));
    fs.writeFileSync(f, JSON.stringify(l));
    return l;
  } finally { await o.fermer(); }
}

async function serie(nom, ecrans, positions, cookies) {
  const o = await ouvrir(nom);
  try {
    await o.c('Network.setCookies', { cookies });
    if (args[0] === '--liste') {
      await o.aller(args[1]);
      if (process.env.VOIR) { const im = await o.c('Page.captureScreenshot', { format: 'png' }); fs.writeFileSync(path.join(process.env.TEMP, 'guide-' + nom + '.png'), Buffer.from(im.data, 'base64')); }
      console.log(nom + ' : ' + await o.js(TROUVER + `[...document.querySelectorAll('button,a,input,select,textarea,[role=button],summary,h2,section,iframe')].filter(__v).map(e=>e.tagName.toLowerCase()+(e.id?'#'+e.id:'')+(typeof e.className==='string'&&e.className?'.'+e.className.split(' ').slice(0,2).join('.'):'')+' «'+(e.getAttribute('aria-label')||e.placeholder||e.innerText||'').trim().replace(/\\s+/g,' ').slice(0,26)+'»').filter((x,i,a)=>a.indexOf(x)===i).join(' | ')`));
      return;
    }
    let avant = '';
    for (const e of ecrans) {
      const v = e[nom] === false ? null : { ...e, ...(e[nom] || {}) };
      if (!v) { continue; }
      if (avant !== v.url || v.neuf) { await o.aller(v.url); avant = v.url; }
      await o.js(TROUVER + "document.querySelectorAll('.ph-croix').forEach(b=>b.click());1");
      if (v.avant) { await o.js(`(async()=>{${v.avant}})()`); await dors(v.attente || 900); }
      if (v.voir) { for (let k = 0; k < 2; k++) { await o.js(`(()=>{const e=__t(${JSON.stringify(v.voir)});if(e){e.scrollIntoView({block:'start',behavior:'instant'});const de=e.getBoundingClientRect().top-${v.marge ?? 84};let p=e.parentElement;while(p&&p!==document.body){if(p.scrollHeight>p.clientHeight+4&&/auto|scroll/.test(getComputedStyle(p).overflowY)){p.scrollTop+=de;return}p=p.parentElement}scrollBy({top:de,behavior:'instant'})}})()`); await dors(450); } }
      if (v.survol) { const q = await o.js(`(()=>{const e=__t(${JSON.stringify(v.survol)});if(!e)return null;const r=e.getBoundingClientRect();return [r.left+r.width/2,r.top+Math.min(30,r.height/2)]})()`); if (q) { await o.c('Input.dispatchMouseEvent', { type: 'mouseMoved', x: q[0], y: q[1] }); await dors(900); } }
      await o.js('__n()');
      const r = await o.js(`(()=>{const W=innerWidth,H=innerHeight,z=${JSON.stringify(v.cadre || null)},b=z?{left:z[0]*W,top:z[1]*H,right:(z[0]+z[2])*W,bottom:(z[1]+z[3])*H}:{left:0,top:0,right:W,bottom:H};
        const g=Math.max(0,b.left),t=Math.max(0,b.top),l=Math.min(W,b.right)-g,h=Math.min(H,b.bottom)-t;
        return {dx:scrollX,dy:scrollY,clip:{x:g,y:t,width:l,height:h},points:${JSON.stringify(v.points.map((p) => p[nom === 'tel' ? 't' : 'o'] ?? p.s ?? ''))}.map(s=>{const e=s&&__t(s,${v.dessus ? 0 : 1});if(!e)return null;const r=e.getBoundingClientRect(),x1=Math.max(r.left-4,g+2),y1=Math.max(r.top-4,t+2),x2=Math.min(r.right+4,g+l-2),y2=Math.min(r.bottom+4,t+h-2);if(x2-x1<8||y2-y1<8)return null;return [x1-g,y1-t,x2-x1,y2-y1].map((n,i)=>+(100*n/(i%2?h:l)).toFixed(2))})}})()`);
      const im = await o.c('Page.captureScreenshot', { format: 'webp', quality: 82, clip: { ...r.clip, x: r.clip.x + r.dx, y: r.clip.y + r.dy, scale: 1 } });
      fs.writeFileSync(path.join(RACINE, `public/img/guide/${e.id}-${nom}.webp`), Buffer.from(im.data, 'base64'));
      (positions[e.id] ??= {})[nom] = { l: Math.round(r.clip.width), h: Math.round(r.clip.height), p: r.points };
      const absents = v.points.filter((p, i) => !r.points[i]).map((p) => p.n);
      console.log(`${e.id}-${nom} ${Math.round(im.data.length * .75 / 1024)} Ko${absents.length ? ' ; absents : ' + absents.join(', ') : ''}`);
    }
  } finally { await o.fermer(); }
}

fs.mkdirSync(path.join(RACINE, 'public/img/guide'), { recursive: true });
const g = args[0] === '--liste' ? { chapitres: [] } : lire('resources/guide/guide.json'), positions = lire('resources/guide/positions.json', {});
const ecrans = g.chapitres.flatMap((c) => c.ecrans || []).filter((e) => !args.length || args.includes(e.id));
const cookies = await connexion();
await Promise.all(Object.keys(FORMATS).map((n) => serie(n, ecrans, positions, cookies).catch((e) => { console.log(n + ' ✘ ' + e.message); process.exitCode = 1; })));
if (args[0] !== '--liste') { fs.writeFileSync(path.join(RACINE, 'resources/guide/positions.json'), JSON.stringify(positions) + '\n'); }
