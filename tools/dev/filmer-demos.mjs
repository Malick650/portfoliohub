/**
 * Films des démonstrations et des modèles (D-117, D-118) : joue la VRAIE page dans un Chrome à part, l'enregistre au ralenti et écrit
 * public/img/demos/{nom}.mp4 (H.264) et {nom}.webp (première image). Site local allumé, puis : node tools/dev/filmer-demos.mjs <noms>
 *   cv lettre portfolio offres                       démonstration de l'outil, téléphone (un tour complet)
 *   cv-ordi lettre-ordi portfolio-ordi offres-ordi   la même, ordinateur
 *   site-mack site-nova …                            modèle de portfolio parcouru de haut en bas, pour les cartes de la page Modèles
 *   site-mack-tel site-nova-tel …                    le même sur téléphone (cartes du téléphone et de l'accueil, D-123)
 * À relancer quand un de ces écrans change d'apparence.
 */
import { spawn, execFileSync } from 'child_process';
import fs from 'fs';
import path from 'path';

const ECRANS = process.argv.slice(2), BASE = process.env.SITE || 'http://127.0.0.1:8000';
const RALENTI = 4, MAX = 420000;                       // filmé 4 fois au ralenti, puis remis à vitesse normale : mouvement net
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const dors = (ms) => new Promise((r) => setTimeout(r, ms));

/** Taille de la page et de l'image. Téléphone : 340 px, largeur du cadre sur un écran de 390 px. */
function format(nom) {
  if (/^site-.+-tel$/.test(nom)) { return { l: 390, h: 650, z: 1.2, tel: true, url: `/template/${nom.slice(5, -4)}/demo` }; }
  if (nom.startsWith('site-')) { return { l: 1440, h: 915, z: 2 / 3, tel: false, url: `/template/${nom.slice(5)}/demo` }; }
  if (nom.endsWith('-ordi')) { return { l: 1440, h: 800, z: 1, tel: false, url: `/accueil/demo/${nom.slice(0, -5)}` }; }
  return { l: 340, h: 680, z: 2, tel: true, url: `/accueil/demo/${nom}` };
}

let numero = 0;
async function ouvrir() {
  const port = 20000 + (process.pid * 7 + numero++ * 3) % 20000, profil = path.join(process.env.TEMP || '/tmp', 'ph-film-' + port);
  const p = spawn(CHROME, ['--headless=new', '--remote-debugging-port=' + port, '--user-data-dir=' + profil, '--no-first-run', '--hide-scrollbars', 'about:blank'], { stdio: 'ignore' });
  let cible;
  for (let i = 0; i < 60 && !cible; i++) { await dors(250); try { cible = (await (await fetch(`http://127.0.0.1:${port}/json`)).json()).find((x) => x.type === 'page'); } catch { /* pas encore prêt */ } }
  const ws = new WebSocket(cible.webSocketDebuggerUrl); await new Promise((r) => { ws.onopen = r; });
  let n = 0; const att = {}, ecoute = {};
  ws.onmessage = (m) => { const d = JSON.parse(m.data); if (d.id) { att[d.id](d.result || d); delete att[d.id]; } else if (ecoute[d.method]) { ecoute[d.method](d.params); } };
  const c = (method, params = {}) => new Promise((r) => { const id = ++n; att[id] = r; ws.send(JSON.stringify({ id, method, params })); });
  const js = async (expression) => { const r = await c('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true }); if (r.exceptionDetails) { throw new Error(JSON.stringify(r.exceptionDetails).slice(0, 400)); } return r.result?.value; };
  return { c, js, ecoute, fermer: async () => { ws.close(); p.kill(); await dors(500); try { fs.rmSync(profil, { recursive: true, force: true }); } catch { /* Windows garde parfois un fichier */ } } };
}

/** Un tour complet : liste de [milliseconde, image JPEG en base64]. */
async function filmer(ecran) {
  const F = format(ecran), site = ecran.startsWith('site-');
  const { c, js, ecoute, fermer } = await ouvrir();
  await c('Page.enable'); await c('Emulation.setDeviceMetricsOverride', { width: F.l, height: F.h, deviceScaleFactor: F.z, mobile: F.tel });
  // Compte les tours sans toucher au script du site.
  await c('Fetch.enable', { patterns: [{ urlPattern: '*accueil-ecran.js*', requestStage: 'Response' }] });
  ecoute['Fetch.requestPaused'] = async (e) => {
    const b = await c('Fetch.getResponseBody', { requestId: e.requestId });
    const s = Buffer.from(b.body, b.base64Encoded ? 'base64' : 'utf8').toString('utf8').replace(/await tour\(\)/g, '(window.__tour=(window.__tour||0)+1,await tour())')
      .replace(/await scenario\(/g, 'window.__tour=(window.__tour||0)+1;await scenario(').replace('var i = 1; ;', 'var i = 1; ; ');
    c('Fetch.fulfillRequest', { requestId: e.requestId, responseCode: 200, responseHeaders: [{ name: 'Content-Type', value: 'text/javascript; charset=utf-8' }], body: Buffer.from(s).toString('base64') });
  };
  await c('Page.addScriptToEvaluateOnNewDocument', { source: 'window.__k=1;document.addEventListener(\'DOMContentLoaded\',function(){var w=document.createTreeWalker(document.body,4),x;while((x=w.nextNode())){if(x.data.indexOf(location.host)>-1){x.data=x.data.split(location.origin).join(\'https://jobespace.com\').split(location.host).join(\'jobespace.com\')}}var s=document.createElement(\'style\');s.textContent=\'.phi-pill{display:none!important}\';document.head.appendChild(s)});(function(){var s=window.setTimeout;window.setTimeout=function(f,d){var a=[].slice.call(arguments,2);return s.apply(window,[f,(d||0)*window.__k].concat(a))}})()' });
  const images = []; let garde = false;
  ecoute['Page.screencastFrame'] = (e) => { c('Page.screencastFrameAck', { sessionId: e.sessionId }); if (garde) { images.push([e.metadata.timestamp * 1000, e.data]); } };
  await c('Page.navigate', { url: BASE + F.url });
  await dors(1500);
  await c('Page.startScreencast', { format: 'jpeg', quality: 90, maxWidth: Math.round(F.l * F.z), maxHeight: Math.round(F.h * F.z) });
  const jusque = async (n) => { const t = Date.now(); while ((await js('window.__tour||0')) < n) { if (Date.now() - t > MAX) { throw new Error(ecran + ' : aucun tour complet'); } await dors(60); } };
  if (site) {
    // Tout le temps de la page passe au ralenti (scripts compris), puis elle descend à vitesse constante (14 s au plus).
    await c('Animation.enable'); await dors(4500);
    await js(`(()=>{const K=${RALENTI},p=performance,vrai=p.now.bind(p),t0=vrai(),d0=Date.now(),raf=window.requestAnimationFrame.bind(window);
      window.__temps=()=>t0+(vrai()-t0)/K;p.now=window.__temps;Date.now=()=>d0+(window.__temps()-t0);window.__k=K;
      window.requestAnimationFrame=(f)=>{let n=K;const un=()=>{if(--n>0)raf(un);else f(window.__temps())};return raf(un)};
      const m=document.documentElement;m.style.scrollBehavior='auto';let y=0,a=0;const deb=window.__temps();
      const pas=(t)=>{const bas=m.scrollHeight-innerHeight;if(t-deb>350)y+=Math.min(60,t-(a||t))*0.36;a=t;scrollTo({top:y,behavior:'instant'});if(y>=bas||t-deb>14000){window.__fin=1}else{requestAnimationFrame(pas)}};requestAnimationFrame(pas)})()`);
    await c('Animation.setPlaybackRate', { playbackRate: 1 / RALENTI }); garde = true; const debut = Date.now();
    while (!(await js('window.__fin||0'))) { if (Date.now() - debut > MAX) { throw new Error(ecran + ' : trop long'); } await dors(80); }
    await dors(400); garde = false; await c('Page.stopScreencast'); await fermer(); const t0 = images[0][0];
    return { duree: (Date.now() - debut) / RALENTI, images: images.map(([t, d]) => [(t - t0) / RALENTI, d]) };
  }
  await c('Animation.enable'); await jusque(2); await js('window.__k=' + RALENTI); await c('Animation.setPlaybackRate', { playbackRate: 1 / RALENTI }); garde = true;                              // deuxième tour : tout est chargé, rien ne clignote
  const debut = Date.now(); await jusque(3); garde = false;
  await c('Page.stopScreencast'); await fermer();
  if (!images.length) { throw new Error(ecran + ' : aucune image'); }
  const t0 = images[0][0];
  return { duree: (Date.now() - debut) / RALENTI, images: images.map(([t, d]) => [(t - t0) / RALENTI, d]) };
}

/** Dans Chrome : images → H.264 (WebCodecs), puis paquets renvoyés pour l'écriture du fichier MP4. */
async function encoder(images, debit, W, H) {
  const { js, c, fermer } = await ouvrir();
  await c('Page.navigate', { url: BASE + '/robots.txt' }); await dors(600);      // origine sûre : WebCodecs y est ouvert
  await js(`(async()=>{const W=${W},H=${H};window.P=[];window.S=null;window.E='';const k=new OffscreenCanvas(W,H),x=k.getContext('2d');
    const e=new VideoEncoder({output:(p,m)=>{if(m&&m.decoderConfig&&m.decoderConfig.description&&!S)S=Array.from(new Uint8Array(m.decoderConfig.description));const b=new Uint8Array(p.byteLength);p.copyTo(b);let s='';for(let i=0;i<b.length;i+=8192)s+=String.fromCharCode.apply(null,b.subarray(i,i+8192));P.push([p.timestamp,p.type==='key',btoa(s)])},error:(r)=>{E=String(r)}});
    e.configure({codec:'avc1.4d0028',width:W,height:H,bitrate:${debit},bitrateMode:'variable',framerate:30,latencyMode:'quality',avc:{format:'avc'}});
    window.der=-1e9;window.nb=0;window.mets=async(t,d,fin)=>{const b=await createImageBitmap(new Blob([Uint8Array.from(atob(d),(z)=>z.charCodeAt(0))],{type:'image/jpeg'}));x.drawImage(b,0,0,W,H);const f=new VideoFrame(k,{timestamp:Math.round(t*1000)});e.encode(f,{keyFrame:t-der>8000});if(t-der>8000)der=t;f.close();while(e.encodeQueueSize>6)await new Promise(r=>setTimeout(r,5))};window.finir=async()=>{await e.flush();return JSON.stringify({p:P,s:S,e:E})}})()`);
  for (const [t, d] of images) { await js(`mets(${t.toFixed(1)},${JSON.stringify(d)})`); }
  const r = JSON.parse(await js('finir()')); await fermer();
  if (r.e || !r.s) { throw new Error('encodage : ' + r.e); }
  return r;
}

const u32 = (...v) => { const b = Buffer.alloc(v.length * 4); v.forEach((x, i) => b.writeUInt32BE(x >>> 0, i * 4)); return b; };
const u16 = (...v) => { const b = Buffer.alloc(v.length * 2); v.forEach((x, i) => b.writeUInt16BE(x, i * 2)); return b; };
const boite = (nom, ...c) => { const d = Buffer.concat(c.map((x) => (typeof x === 'string' ? Buffer.from(x, 'latin1') : x))); return Buffer.concat([u32(d.length + 8), Buffer.from(nom), d]); };
const MATRICE = u32(0x10000, 0, 0, 0, 0x10000, 0, 0, 0, 0x40000000);

/** Fichier MP4 simple : une piste vidéo, l'index avant les images (lecture immédiate, iPhone compris). */
function mp4({ p, s }, dureeMs, W, HH) {
  const donnees = p.map((x) => Buffer.from(x[2], 'base64')), t = p.map((x) => Math.round(x[0] / 1000));
  const pas = t.map((x, i) => Math.max(1, (i + 1 < t.length ? t[i + 1] : dureeMs) - x)), duree = pas.reduce((a, b) => a + b, 0);
  const stts = []; pas.forEach((d) => { const k = stts.at(-1); if (k && k[1] === d) { k[0]++; } else { stts.push([1, d]); } });
  const cles = p.map((x, i) => (x[1] ? i + 1 : 0)).filter(Boolean);
  const moov = (debut) => boite('moov',
    boite('mvhd', u32(0, 0, 0, 1000, duree, 0x10000), u16(0x100, 0), u32(0, 0), MATRICE, u32(0, 0, 0, 0, 0, 0, 2)),
    boite('trak',
      boite('tkhd', u32(3, 0, 0, 1, 0, duree, 0, 0, 0, 0), MATRICE, u32(W * 65536, HH * 65536)),
      boite('mdia', boite('mdhd', u32(0, 0, 0, 1000, duree), u16(0x55c4, 0)), boite('hdlr', u32(0, 0), 'vide', u32(0, 0, 0), 'film\0'),
        boite('minf', boite('vmhd', u32(1), u16(0, 0, 0, 0)), boite('dinf', boite('dref', u32(0, 1), boite('url ', u32(1)))),
          boite('stbl',
            boite('stsd', u32(0, 1), boite('avc1', u32(0), u16(0, 1), u32(0, 0, 0, 0), u16(W, HH), u32(0x480000, 0x480000, 0), u16(1), Buffer.alloc(32), u16(24, 0xffff), boite('avcC', Buffer.from(s)))),
            boite('stts', u32(0, stts.length), ...stts.map((x) => u32(...x))), boite('stss', u32(0, cles.length, ...cles)),
            boite('stsc', u32(0, 1, 1, donnees.length, 1)), boite('stsz', u32(0, 0, donnees.length, ...donnees.map((d) => d.length))), boite('stco', u32(0, 1, debut)))))));
  const tete = boite('ftyp', 'isom', u32(512), 'isomiso2avc1mp41'), taille = moov(0).length;
  return Buffer.concat([tete, moov(tete.length + taille + 8), boite('mdat', ...donnees)]);
}

for (const ecran of ECRANS) {
  const F = format(ecran), W = Math.round(F.l * F.z), HI = Math.round(F.h * F.z);
  // Images brutes gardées dans le dossier temporaire : régler le poids (DEBIT) ne demande pas de refilmer. REFAIRE=1 pour refilmer.
  const brut = path.join(process.env.TEMP || '/tmp', `ph-film-${ecran}.json`);
  if (process.env.REFAIRE || !fs.existsSync(brut)) { const n = await filmer(ecran), un = new Map(); n.images.forEach((x) => un.set(Math.floor(x[0] / 33), x)); n.images = [...un.values()]; fs.writeFileSync(brut, JSON.stringify(n)); }   // une image par pas : un long film dépassait la taille d'un texte
  const f = JSON.parse(fs.readFileSync(brut, 'utf8')), cases = new Map();
  f.images.sort((a, b) => a[0] - b[0]).forEach(([t, d]) => cases.set(Math.floor(t / 33), d));      // 30 images par seconde ; la dernière de chaque pas
  const images = [...cases].map(([k, d]) => [k * 33, d]);
  const r = await encoder(images, +(process.env.DEBIT || (ecran.endsWith('-tel') ? 340000 : ecran.startsWith('site-') ? 700000 : F.tel ? 300000 : 420000)), W, HI);
  const b = mp4(r, f.duree, W, HI); fs.writeFileSync(`public/img/demos/${ecran}.mp4`, b);
  fs.writeFileSync(`public/img/demos/${ecran}.jpg`, Buffer.from(images[0][1], 'base64'));
  execFileSync('php', ['-r', `$i=imagecreatefromjpeg('public/img/demos/${ecran}.jpg');imagewebp($i,'public/img/demos/${ecran}.webp',80);unlink('public/img/demos/${ecran}.jpg');`]);
  console.log(ecran, `${(f.duree / 1000).toFixed(1)} s, ${images.length} images, ${Math.round(b.length / 1024)} Ko`);
}
process.exit(0);
