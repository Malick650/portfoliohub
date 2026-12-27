'use strict';
/* Lecture d'une photo dans le navigateur (D-091) : seconde chance d'un import refusé, ordre des colonnes, allègement avant l'envoi. */
const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');
let bons = 0, mauvais = 0;
const ok = (c, m) => { if (c) { bons++; console.log('  ✔ ' + m); } else { mauvais++; console.log('  ✘ ' + m); } };
const code = fs.readFileSync(path.join(__dirname, '../../../public/js/ph-lire-photo.js'), 'utf8');

(async () => {
  const dom = new JSDOM('<!doctype html><head><meta name="csrf-token" content="J"></head><body></body>', { url: 'https://site.test/utilisateur/cv', runScripts: 'outside-only' });
  const w = dom.window;
  w.WebAssembly = WebAssembly;
  const ligne = (t, h, x0) => ({ text: t, bbox: { x0, x1: x0 + 200, y0: 0, y1: h }, rowAttributes: { rowHeight: h } });
  const bloc = (x0, l) => ({ text: l.map((e) => e[0]).join('\n'), bbox: { x0, x1: x0 + 200 }, paragraphs: [{ lines: l.map((e) => ligne(e[0], e[1], x0)) }] });
  let rendu = { confidence: 90, text: '', blocks: [bloc(0, [['COMPÉTENCES', 16], ['Gestion de stock et inventaire', 12]]), bloc(400, [['KOFFI YAO', 30], ['Magasinier cariste', 12]])] };
  let langues = null;
  w.Tesseract = { createWorker: async (l) => { langues = l; return { setParameters: async () => {}, recognize: async () => ({ data: rendu }) }; } };
  const envois = [];
  w.fetch = async (u, o) => { envois.push([u, o]); return { json: async () => ({ success: true, data: { prenom: 'Koffi' } }) }; };
  w.eval(code);
  const P = w.PHPhoto;

  const deja = { success: true };
  ok(await P.secours(deja, null) === deja, 'import réussi : rien à relire');
  const refus = { success: false, error: 'x' };
  ok(await P.secours(refus, null) === refus, 'refus sans page à lire : message du serveur gardé');
  const t = await P.lire(['data:image/jpeg;base64,AA']);
  ok(t.indexOf('KOFFI YAO') === 0, 'la colonne du nom passe avant la colonne latérale');
  ok(Array.isArray(langues) && langues[0] === 'fra', 'français chargé en premier');
  const r = await P.secours({ success: false, pages: ['p'] }, { url: '/api/ai/extract', type: 'portfolio' });
  ok(r.success && envois[0][1].body.get('form_type') === 'portfolio' && /KOFFI/.test(envois[0][1].body.get('text_input')) && envois[0][1].headers['X-CSRF-TOKEN'] === 'J', 'texte lu renvoyé au formulaire demandé');
  await P.secours({ success: false, pages: ['p'] }, { url: '/o', type: 'offre' });
  ok(/KOFFI/.test(envois[1][1].body.get('texte')) && !envois[1][1].body.has('form_type'), 'offre : texte renvoyé pour trouver le poste');
  rendu = { confidence: 20, text: 'zz', blocks: [] };
  const f = await P.secours({ success: false, pages: ['p'] }, { url: '/o', type: 'cv' });
  ok(!f.success && /illisible/.test(f.error) && envois.length === 2, 'photo illisible : dit clairement, rien n\'est envoyé');
  const doc = new w.File(['x'], 'cv.pdf', { type: 'application/pdf' }), petite = new w.File(['x'], 'a.jpg', { type: 'image/jpeg' });
  const a = await P.alleger([doc, petite]);
  ok(a[0] === doc && a[1] === petite, 'document ou petite photo : envoyé tel quel');
  console.log(`\n${bons} réussis, ${mauvais} échoués`);
  process.exit(mauvais ? 1 : 0);
})();
