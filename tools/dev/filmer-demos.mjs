/**
 * Films des démonstrations pour téléphone (D-117) : joue la VRAIE démonstration (/accueil/demo/{écran}) dans un Chrome à part, en format
 * téléphone, enregistre un tour complet et écrit public/img/demos/{écran}.mp4 (H.264) et {écran}.webp (première image utile).
 * Site local allumé, puis : node tools/dev/filmer-demos.mjs cv [lettre portfolio offres]
 * À relancer quand un de ces écrans change d'apparence.
 */
import { spawn, execFileSync } from 'child_process';
import fs from 'fs';
import path from 'path';

const ECRANS = process.argv.slice(2), BASE = process.env.SITE || 'http://127.0.0.1:8000';
const L = 340, H = 680, RALENTI = 4, MAX = 420000;                       // largeur du cadre sur un téléphone de 390 px (plus ou moins 2) ; filmé 4 fois au ralenti, puis remis à vitesse normale : mouvement net
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const dors = (ms) => new Promise((r) => setTimeout(r, ms));

async function ouvrir() {
  const port = 9400 + Math.floor(Math.random() * 900), profil = path.join(process.env.TEMP || '/tmp', 'ph-film-' + port);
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
  const { c, js, ecoute, fermer } = await ouvrir();
  await c('Page.enable'); await c('Emulation.setDeviceMetricsOverride', { width: L, height: H, deviceScaleFactor: 2, mobile: true });
  // Compte les tours sans toucher au script du site.
  await c('Fetch.enable', { patterns: [{ urlPattern: '*accueil-ecran.js*', requestStage: 'Response' }] });
  ecoute['Fetch.requestPaused'] = async (e) => {
    const b = await c('Fetch.getResponseBody', { requestId: e.requestId });
    const s = Buffer.from(b.body, b.base64Encoded ? 'base64' : 'utf8').toString('utf8').replace(/await tour\(\)/g, '(window.__tour=(window.__tour||0)+1,await tour())')
      .replace(/await scenario\(/g, 'window.__tour=(window.__tour||0)+1;await scenario(').replace('var i = 1; ;', 'var i = 1; ; ');
    c('Fetch.fulfillRequest', { requestId: e.requestId, responseCode: 200, responseHeaders: [{ name: 'Content-Type', value: 'text/javascript; charset=utf-8' }], body: Buffer.from(s).toString('base64') });
  };
  await c('Page.addScriptToEvaluateOnNewDocument', { source: 'window.__k=1;(function(){var s=window.setTimeout;window.setTimeout=function(f,d){var a=[].slice.call(arguments,2);return s.apply(window,[f,(d||0)*window.__k].concat(a))}})()' });
  const images = []; let garde = false;
  ecoute['Page.screencastFrame'] = (e) => { c('Page.screencastFrameAck', { sessionId: e.sessionId }); if (garde) { images.push([e.metadata.timestamp * 1000, e.data]); } };
  await c('Page.navigate', { url: `${BASE}/accueil/demo/${ecran}` });
  await dors(1500);
  await c('Page.startScreencast', { format: 'jpeg', quality: 90, maxWidth: L * 2, maxHeight: H * 2 });
  const jusque = async (n) => { const t = Date.now(); while ((await js('window.__tour||0')) < n) { if (Date.now() - t > MAX) { throw new Error(ecran + ' : aucun tour complet'); } await dors(60); } };
  await c('Animation.enable'); await jusque(2); await js('window.__k=' + RALENTI); await c('Animation.setPlaybackRate', { playbackRate: 1 / RALENTI }); garde = true;                              // deuxième tour : tout est chargé, rien ne clignote
  const debut = Date.now(); await jusque(3); garde = false;
  await c('Page.stopScreencast'); await fermer();
  if (!images.length) { throw new Error(ecran + ' : aucune image'); }
  const t0 = images[0][0];
  return { duree: (Date.now() - debut) / RALENTI, images: images.map(([t, d]) => [(t - t0) / RALENTI, d]) };
}

/** Dans Chrome : images → H.264 (WebCodecs), puis paquets renvoyés pour l'écriture du fichier MP4. */
async function encoder(images, debit) {
  const { js, c, fermer } = await ouvrir();
  await c('Page.navigate', { url: BASE + '/robots.txt' }); await dors(600);      // origine sûre : WebCodecs y est ouvert
  await js(`(async()=>{const W=${L * 2},H=${H * 2};window.P=[];window.S=null;window.E='';const k=new OffscreenCanvas(W,H),x=k.getContext('2d');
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
function mp4({ p, s }, dureeMs) {
  const donnees = p.map((x) => Buffer.from(x[2], 'base64')), t = p.map((x) => Math.round(x[0] / 1000)), W = L * 2, HH = H * 2;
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

await Promise.all(ECRANS.map(async (ecran) => {
  // Images brutes gardées dans le dossier temporaire : régler le poids (DEBIT) ne demande pas de refilmer. REFAIRE=1 pour refilmer.
  const brut = path.join(process.env.TEMP || '/tmp', `ph-film-${ecran}.json`);
  if (process.env.REFAIRE || !fs.existsSync(brut)) { fs.writeFileSync(brut, JSON.stringify(await filmer(ecran))); }
  const f = JSON.parse(fs.readFileSync(brut, 'utf8')), cases = new Map();
  f.images.sort((a, b) => a[0] - b[0]).forEach(([t, d]) => cases.set(Math.floor(t / 33), d));      // 30 images par seconde ; la dernière de chaque pas
  const images = [...cases].map(([k, d]) => [k * 33, d]);
  const r = await encoder(images, +(process.env.DEBIT || 300000));
  const b = mp4(r, f.duree); fs.writeFileSync(`public/img/demos/${ecran}.mp4`, b);
  fs.writeFileSync(`public/img/demos/${ecran}.jpg`, Buffer.from(images[0][1], 'base64'));
  execFileSync('php', ['-r', `$i=imagecreatefromjpeg('public/img/demos/${ecran}.jpg');imagewebp($i,'public/img/demos/${ecran}.webp',80);unlink('public/img/demos/${ecran}.jpg');`]);
  console.log(ecran, `${(f.duree / 1000).toFixed(1)} s, ${images.length} images, ${Math.round(b.length / 1024)} Ko`);
}));
process.exit(0);
