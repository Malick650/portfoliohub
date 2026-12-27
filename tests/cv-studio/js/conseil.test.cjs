/** Test unitaire (jsdom) : fenêtre « prenez plutôt un plan » public/js/ph-conseil.js (D-098). */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const src = fs.readFileSync(path.resolve(__dirname, '../../../public/js/ph-conseil.js'), 'utf8');
let ok = 0, ko = 0;
const t = (nom, c) => { if (c) { ok++; console.log('  ✔ ' + nom); } else { ko++; console.log('  ✘ ' + nom); } };
const D = { titre: '<img src=x onerror=alert(1)>', unite: { nom: 'Ce CV seul', prix: '1 000 FCFA', detail: 'Paiement unique' }, plan: { nom: 'Plan Standard', prix: '3 000 XOF', detail: 'Pour 30 jours' },
  avantages: ['Un', 'Deux'], note: 'Note', accepter: 'Prendre', ignorer: 'Ignorer', url: '/utilisateur/paiement/2?retour=x', type: 'cv', id: 5 };
function page() {
  const w = new JSDOM('<body><button id="b">Payer</button></body>', { url: 'https://site.test/', runScripts: 'outside-only' }).window;
  const envois = [], paye = { n: 0 };
  w.fetch = (u, o) => { envois.push(JSON.parse(o.body).choix); return Promise.reject(new Error('réseau coupé')); };
  w.eval(src);
  w.document.getElementById('b').focus();
  return { w, envois, paye, ouvrir: (d = D) => w.PHConseil(d, () => { paye.n++; }), q: (s) => w.document.querySelector(s), touche: (k) => w.document.dispatchEvent(new w.KeyboardEvent('keydown', { key: k, bubbles: true, cancelable: true })) };
}
let P = page();
P.ouvrir(null);
t('rien à conseiller : paiement direct', P.paye.n === 1 && !P.q('.phc'));
P = page();
P.ouvrir(); P.ouvrir();
t('une seule fenêtre, aucun paiement lancé', P.w.document.querySelectorAll('.phc').length === 1 && P.paye.n === 0);
t('texte jamais lu comme du HTML', !P.q('.phc img') && P.q('.phc h2').textContent === D.titre);
t('prix jamais coupé en deux lignes', P.q('.phc-prix strong').textContent === '1\u00a0000\u00a0FCFA');
t('accepter mène au plan', P.q('.phc a').getAttribute('href') === D.url);
P.touche('Escape');
t('Échap : fermée sans payer, focus rendu', !P.q('.phc') && P.paye.n === 0 && P.w.document.activeElement.id === 'b');
P.ouvrir();
P.q('.phc-croix').click();
t('croix : fermée sans payer', !P.q('.phc') && P.paye.n === 0);
P.ouvrir();
P.q('button.phc-b').click();
t('ignorer : paiement ouvert dans le clic, même réseau coupé', P.paye.n === 1 && !P.q('.phc'));
P.ouvrir();
t('les deux boutons dans la barre toujours visible', /pied\.appendChild\(oui\)/.test(src) && /pied\.appendChild\(non\)/.test(src));
t('déjà ignorée : paiement direct', P.paye.n === 2 && !P.q('.phc'));
{ const Q = page(); Q.ouvrir(); Q.q('.phc-prix:not(.is-plan)').click(); t('toucher son propre prix : paiement à ce prix', Q.paye.n === 1 && !Q.q('.phc')); }
t('réponses envoyées', JSON.stringify(P.envois) === JSON.stringify([null, 'ferme', null, 'ferme', null, 'ignore']));
setTimeout(() => { console.log(`\n${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0); }, 20);
