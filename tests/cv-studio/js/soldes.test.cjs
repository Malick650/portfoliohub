/* Soldes des passerelles (D-101) : jamais d'ancien montant après un échec, textes du prestataire jamais lus comme du code, clé effacée. */
const { JSDOM } = require('jsdom'); const fs = require('fs'); const path = require('path');
const racine = path.resolve(__dirname, '../../..');
let n = 0, ko = 0; const ok = (c, m) => { c ? n++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + m); };
const page = fs.readFileSync(racine + '/app/Legacy/admin__soldes.php', 'utf8');
const js = fs.readFileSync(racine + '/public/js/ph-soldes.js', 'utf8');
const carte = c => '<article data-passerelle="' + c + '"><span class="sd-heure"></span><div class="sd-corps"></div><button data-cle></button></article>';
const fen = page.slice(page.indexOf('<dialog'), page.indexOf('</dialog>') + 9);
const pause = () => new Promise(r => setTimeout(r, 5));
const ligne = (nom, affiche, devise, nul) => ({ nom, affiche, devise, nul: !!nul });
const lu = (lignes, total = null) => ({ etat: 'ok', message: '', lignes, total, lu_le: '2026-12-27T12:42:07+00:00' });
function ouvrir(reponses, chef = true) {
  const w = new JSDOM('<!doctype html><section id="phSoldes"><button id="sdActualiser"></button>' + carte('pawapay') + carte('fedapay') + '</section>' + (chef ? fen : ''), { runScripts: 'outside-only', url: 'https://x.test/' }).window;
  w.appels = []; w.reponses = reponses; w.setInterval = () => 0;
  if (chef) { const d = w.document.getElementById('sdFenetre'); d.showModal = () => { d.open = true; }; d.close = () => { d.open = false; d.dispatchEvent(new w.Event('close')); }; }
  w.fetch = (u, o) => { w.appels.push([u, o]); const p = /cle$/.test(u) ? 'cle' : /pawapay/.test(u) ? 'pawapay' : 'fedapay'; const r = w.reponses[p]; return typeof r === 'function' ? r(u) : r instanceof Error ? Promise.reject(r) : Promise.resolve({ ok: true, json: () => Promise.resolve(p === 'cle' ? r : { solde: r }) }); };
  const p = { pawapay: { nom: 'PawaPay', note: 'Note', cle: 'Jeton', page: { live: 'https://a.test/', sandbox: 'https://b.test/' } }, fedapay: { nom: 'FedaPay', note: '', cle: 'Clé', page: { live: 'https://c.test/', sandbox: 'https://d.test/' } } };
  w.PH_SOLDES = { base: '', jeton: 'j', chef, passerelles: p }; w.eval(js);
  return { w, c: x => w.document.querySelector('[data-passerelle=' + x + ']'), $: i => w.document.getElementById(i) };
}
(async () => {
  const sansCle = { etat: 'cle', message: 'Pas encore relié.', lignes: [], total: null };
  let f = ouvrir({ pawapay: lu([ligne('Cameroun', '2 976,97', 'XAF'), ligne('Bénin', '0', 'XOF', true)]), fedapay: sansCle, cle: { success: false, message: 'Clé non enregistrée.' } }); await pause();
  let t = f.c('pawapay').textContent;
  ok(/2 976,97 FCFA/.test(t) && /Cameroun/.test(t) && t.includes('Lu à ' + new Date('2026-12-27T12:42:07Z').toLocaleTimeString('fr-FR')), 'montant, pays et heure de l\'appareil affichés');
  ok(f.c('pawapay').querySelector('details') && /portefeuille à 0/.test(t), 'portefeuilles à 0 repliés');
  ok(/Relier FedaPay/.test(f.c('fedapay').textContent) && !/\b0\b/.test(f.c('fedapay').textContent), 'passerelle non reliée : bouton, jamais « 0 »');
  f.c('fedapay').querySelector('.sd-corps button').click(); ok(f.$('sdFenetre').open && f.$('sdFenAide').querySelector('a').href === 'https://c.test/', 'fenêtre de la clé ouverte, lien du bon mode');
  f.$('sdForme').dispatchEvent(new f.w.Event('submit', { cancelable: true })); ok(!f.$('sdErr').hidden && f.w.appels.length === 2, 'clé vide : rien n\'est envoyé');
  f.$('sdCle').value = 'sk_live_x'; const envoi = () => f.$('sdForme').dispatchEvent(new f.w.Event('submit', { cancelable: true })); envoi(); envoi();
  ok(f.w.appels.filter(a => /cle$/.test(a[0])).length === 1, 'un seul envoi malgré deux appuis'); await pause();
  ok(f.$('sdFenetre').open && /non enregistrée/.test(f.$('sdErr').textContent) && !f.$('sdOk').disabled, 'refus affiché dans la fenêtre');
  f.w.reponses.cle = { success: true, message: 'ok' }; envoi(); await pause(); ok(!f.$('sdFenetre').open && f.$('sdCle').value === '', 'clé effacée de la page après enregistrement');
  f.w.reponses.pawapay = { etat: 'erreur', message: 'Clé refusée (401).', lignes: [], total: null }; f.$('sdActualiser').click(); await pause();
  t = f.c('pawapay').textContent; ok(/Clé refusée/.test(t) && !/976/.test(t), 'échec : l\'ancien montant disparaît');
  f.w.reponses.pawapay = new Error('réseau'); f.$('sdActualiser').click(); await pause(); ok(/ne répond pas/.test(f.c('pawapay').textContent), 'réseau coupé : dit clairement');
  f.w.reponses.pawapay = lu([ligne('<img src=x onerror=1>', '5', 'XOF')]); f.$('sdActualiser').click(); await pause(); ok(!f.c('pawapay').querySelector('img'), 'texte du prestataire jamais lu comme du code');
  f.w.reponses.fedapay = lu([ligne('MTN', '952', 'XOF'), ligne('Moov', '48', 'XOF')], '1 000'); f.$('sdActualiser').click(); await pause(); t = f.c('fedapay').textContent; ok(/1 000 FCFA/.test(t) && /MTN952 FCFA/.test(t), 'total et détail par moyen de paiement');
  // une réponse lente du mode réel ne doit jamais s'afficher en mode essai
  let lent; f.w.reponses.pawapay = u => /live/.test(u) ? new Promise(r => { lent = r; }) : Promise.resolve({ ok: true, json: () => Promise.resolve({ solde: lu([ligne('Bénin', '77', 'XOF')]) }) });
  f.$('sdActualiser').click(); f.w.phSoldesMode('sandbox'); await pause(); lent({ ok: true, json: () => Promise.resolve({ solde: lu([ligne('Bénin', '999', 'XOF')]) }) }); await pause();
  ok(/77/.test(f.c('pawapay').textContent) && !/999/.test(f.c('pawapay').textContent), 'réel et essai jamais mélangés');
  f = ouvrir({ pawapay: sansCle, fedapay: sansCle }, false); await pause(); ok(!f.c('pawapay').querySelector('.sd-corps button'), 'administrateur simple : pas de bouton de clé');
  console.log('\nRÉSULTAT : ' + n + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
})();
