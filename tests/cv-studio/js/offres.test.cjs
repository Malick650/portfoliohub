/* « Adapter mon CV » et « Partager » sur les offres (D-173, D-174). */
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom');
let ok = 0, ko = 0; const t = (n, c) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + n); };
const lire = f => fs.readFileSync(path.join(__dirname, '../../../public/js/' + f), 'utf8'), w = ms => new Promise(r => setTimeout(r, ms));
/* petit IndexedDB en mémoire, commun aux deux pages */
function memoire() {
  const m = new Map(), plus = f => setTimeout(f, 0);
  return { open() { const r = {}; plus(() => { r.result = { createObjectStore() {}, close() {}, transaction() {
    const tr = {}; plus(() => plus(() => tr.oncomplete && tr.oncomplete()));
    tr.objectStore = () => ({ put: (v, k) => m.set(k, v), delete: k => m.delete(k), get: k => { const q = { result: m.get(k) }; plus(() => q.onsuccess && q.onsuccess()); return q; } });
    return tr; } }; r.onupgradeneeded && r.onupgradeneeded(); r.onsuccess(); }); return r; } };
}
function page(rep, idb) {
  const win = new JSDOM('<!doctype html><body><button id="b">x</button></body>', { runScripts: 'outside-only', url: 'https://site.test/utilisateur/offres-emploi' }).window;
  win.fetch = () => Promise.resolve({ json: () => Promise.resolve(rep) });
  if (idb) { Object.defineProperty(win, 'indexedDB', { value: idb }); }
  win.eval(lire('ph-adapter-cv.js')); win.eval(lire('ph-partager-offre.js'));
  win.vers = []; win.PHAdapterCv.aller = u => win.vers.push(u);
  return win;
}
const offre = { id: 7, titre: 'Soudeur <b>', employeur: 'Atelier', partage: 'emploi/7-soudeur' };
const choisir = (win, sel, f) => { const i = win.document.querySelector(sel); Object.defineProperty(i, 'files', { value: f, configurable: true }); i.dispatchEvent(new win.Event('change')); };
(async () => {
  const idb = memoire();
  let win = page({ success: true, cv: [{ id: 3, nom: '<img src=x>', poste: 'Soudeur', date: '' }, { id: 4, nom: 'Autre', poste: '', date: '' }], tarif: 'Comprise.' }, idb), d = win.document, q = s => d.querySelector(s);
  win.PHAdapterCv.ouvrir(offre, ''); await w(20);
  t('dernier CV déjà choisi, noms affichés comme du texte', q('[data-id="3"]').getAttribute('aria-checked') === 'true' && !q('.acv img') && !q('.acv-o b') && !q('.acv-ok').disabled);
  q('[data-id="4"]').click(); q('.acv-ok').click(); await w(20);
  t('CV existant : son formulaire, avec l’offre', win.vers[0] === '/utilisateur/cv/4/edit?offre=7');
  win = page({ success: true, cv: [], tarif: '' }, idb); d = win.document;
  win.PHAdapterCv.ouvrir(offre, ''); await w(20);
  t('aucun CV : rien à continuer tant que rien n’est choisi', q('.acv-ok').disabled && /pas encore de CV/.test(q('.acv').textContent));
  choisir(win, '.acv input[multiple]', [new win.File(['x'], 'virus.exe')]);
  t('fichier refusé : dit, et rien n’est gardé', q('.acv-ok').disabled && !q('.acv-e').hidden);
  choisir(win, '.acv input[multiple]', [new win.File(['mon cv'], 'cv.pdf')]);
  q('.acv-ok').click(); await w(60);
  t('fichier : nouveau CV qui le lira', win.vers[0] === '/utilisateur/cv?nouveau=1&offre=7&lire=file');
  const suite = page({}, idb);
  t('offre différente : le fichier n’est pas donné', await suite.PHAdapterCv.prendre(8) === null);
  await win.PHAdapterCv.poser(7, 'file', [{ name: 'cv.pdf' }]);
  const pris = await suite.PHAdapterCv.prendre(7);
  t('fichier repris une seule fois, puis effacé', pris && pris.fichiers[0].name === 'cv.pdf' && await suite.PHAdapterCv.prendre(7) === null);
  win = page({ success: true, cv: [{ id: 3, nom: 'A', poste: '', date: '' }], tarif: '', plein: true }, idb); d = win.document;
  win.PHAdapterCv.ouvrir(offre, ''); await w(20);
  t('nombre de CV atteint : pas d’import proposé, le CV existant reste possible', q('.acv-b').hidden && /nombre de CV/.test(q('.acv').textContent) && !q('.acv-ok').disabled);
  q('.acv-non').click();
  // partage
  win.PHPartagerOffre.ouvrir(offre, '');
  const l = [...d.querySelectorAll('.pof a')].map(a => a.getAttribute('href')), u = encodeURIComponent('https://site.test/emploi/7-soudeur');
  t('sept destinations, toutes avec le lien de l’offre', l.length === 7 && l.every(x => x.includes(u) && /^(https|mailto|sms):/.test(x)));
  t('liens ouverts à part, titre en texte', [...d.querySelectorAll('.pof a')].every(a => a.rel === 'noopener noreferrer') && q('.pof-v b').textContent === 'Soudeur <b>');
  let copie = ''; Object.defineProperty(win, 'isSecureContext', { value: true }); Object.defineProperty(win.navigator, 'clipboard', { value: { writeText: x => { copie = x; return Promise.resolve(); } } });
  q('.pof-l button').click(); await w(10);
  t('copier le lien', copie === 'https://site.test/emploi/7-soudeur' && /copié/.test(q('.pof-l button').textContent));
  console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
