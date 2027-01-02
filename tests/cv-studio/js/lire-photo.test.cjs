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
  w.Image = class { set src(v) { setTimeout(() => this.onerror(), 0); } };   // pas de dessin dans jsdom
  rendu = { confidence: 20, text: 'zz', blocks: [] };
  const f = await P.secours({ success: false, pages: ['p'] }, { url: '/o', type: 'cv' });
  ok(!f.success && /illisible/.test(f.error) && envois.length === 2, 'photo illisible : dit clairement, rien n\'est envoyé');
  // D-131 : deux colonnes lues comme une seule
  const mot = (text, x0, x1, y) => ({ text, bbox: { x0, x1, y0: y, y1: y + 20 } });
  const rang = (y, g, d) => { const words = [...g.map((m, i) => mot(m, 20 + i * 90, 100 + i * 90, y)), ...d.map((m, i) => mot(m, 440 + i * 90, 520 + i * 90, y))]; return { words, text: words.map((m) => m.text).join(' '), bbox: { x0: words[0].bbox.x0, x1: words[words.length - 1].bbox.x1, y0: y, y1: y + 20 } }; };
  const lignes = [['Missions', 'principales'], ['Produire', 'les', 'bilans'], ['Suivre', 'la', 'production'], ['Encadrer', 'les', 'équipes'], ['Veiller', 'au', 'respect'], ['Garantir', 'la', 'qualité'], ['Fixer', 'les', 'objectifs'], ['Participer', 'au', 'recrutement']];
  const droite = [['Compétences', 'requises'], ['Code', 'CIMA', 'maîtrisé'], ['Sens', 'de', 'rigueur'], ['Capacité', 'anticipation'], ['Discrétion', 'et', 'confidentialité'], [], [], []];
  rendu = { confidence: 92, text: 'x', blocks: [{ text: 'melange de lignes laissées entières comme le lecteur les rend', bbox: { x0: 20, x1: 800 }, paragraphs: [{ lines: lignes.map((g, i) => rang(i * 30, g, droite[i])) }] }] };
  const col = await P.lire(['p']);
  ok(col.indexOf('Participer au recrutement') < col.indexOf('Compétences requises') && /Code CIMA maîtrisé\nSens de rigueur/.test(col), 'deux colonnes mêlées : la gauche, puis la droite');
  rendu.blocks[0].paragraphs[0].lines = lignes.map((g, i) => rang(i * 30, g, i < 5 ? ['2019', '2021'] : []));
  ok(/^melange de lignes/.test(await P.lire(['p'])), 'dates alignées à droite : lignes laissées entières');
  const doc = new w.File(['x'], 'cv.pdf', { type: 'application/pdf' }), petite = new w.File(['x'], 'a.jpg', { type: 'image/jpeg' });
  const a = await P.alleger([doc, petite]);
  ok(a[0] === doc && a[1] === petite, 'document ou petite photo : envoyé tel quel');
  // D-136 : envoi répété une seule fois si le réseau ou le serveur flanche, jamais après un vrai refus
  let n = 0, suite = [];
  const essai = async (l) => { n = 0; suite = l; w.fetch = async () => { const r = suite[Math.min(n++, suite.length - 1)]; if (!r) { throw new Error('réseau'); } return { status: r[0], text: async () => r[1] }; }; return P.envoyer('/api/ai/extract', {}); };
  let e = await essai([null, [200, '{"success":true}']]);
  ok(e.json && e.json.success && n === 2, 'réseau coupé : un second envoi part tout seul');
  e = await essai([[502, '<html>'], [200, '{"success":true}']]);
  ok(e.json && n === 2, 'serveur en panne passagère : second envoi');
  e = await essai([[429, '{"success":false,"error":"limite"}']]);
  ok(e.statut === 429 && e.json.error === 'limite' && n === 1, 'vrai refus : jamais répété');
  e = await essai([null]);
  ok(e.statut === 0 && e.json === null && n === 2, 'toujours coupé : deux essais, puis un message');
  console.log(`\n${bons} réussis, ${mauvais} échoués`);
  process.exit(mauvais ? 1 : 0);
})();
