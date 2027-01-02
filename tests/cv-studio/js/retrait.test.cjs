/* Formulaire de retrait (D-095) : ce qui manque est dit sur le bouton, le numéro enregistré suffit, la devise n'est jamais envoyée. */
const { JSDOM } = require('jsdom'); const fs = require('fs'); const path = require('path');
const racine = path.resolve(__dirname, '../../..');
let n = 0, ko = 0; const ok = (c, m) => { c ? n++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + m); };
const page = fs.readFileSync(racine + '/app/Legacy/admin_retrait.php', 'utf8');
const forme = page.slice(page.indexOf('<div class="rt-voile" id="newRetraitOverlay"'), page.indexOf('</dialog>', page.indexOf('id="rtSuite"')) + 9).replace(/<\?php[\s\S]*?\?>|<\?=[\s\S]*?\?>/g, '');
const pays = { BJ: { nom: 'Bénin', indicatif: '229', devise: 'XOF', longueurs: [10, 8], exemple: '01 97 12 34 56', reseaux: [{ code: 'mtn_bj', nom: 'MTN MoMo', court: 'MTN', fond: '#fc0', encre: '#111' }] } };
function ouvrir(numeros) {
  const w = new JSDOM('<!doctype html><body>' + forme, { runScripts: 'outside-only', url: 'https://x.test/' }).window;
  w.HTMLDialogElement.prototype.showModal = function () { this.open = true; }; w.HTMLDialogElement.prototype.close = function () { this.open = false; };
  w.matchMedia = () => ({ matches: false }); w.Element.prototype.scrollIntoView = () => {}; w.showToast = () => {}; w.envois = [];
  w.fetch = (u, o) => { if (/verify/.test(u)) { w.lus = (w.lus || 0) + 1; return Promise.resolve({ json: () => Promise.resolve({ success: true, ecran: w.ecrans.shift() }) }); } w.envois.push([u, JSON.parse(o.body)]); return Promise.resolve({ json: () => Promise.resolve({ success: true, message: 'ok', numeros: [] }) }); };
  w.PH_RETRAIT = { pays, essai: 'demo', numeros, jeton: 'j', base: '' };
  const s = w.document.getElementById('rtPays'); s.innerHTML = '<option value="BJ">Bénin</option>';
  w.eval("var SOLDE_DISPONIBLE={live:3200,sandbox:0}, currentRevMode='live';" + fs.readFileSync(racine + '/public/js/ph-devise.js', 'utf8') + fs.readFileSync(racine + '/public/js/ph-retrait.js', 'utf8'));
  w.openNewRetrait();
  const $ = i => w.document.getElementById(i), ecrire = (i, v) => { $(i).value = v; $(i).dispatchEvent(new w.Event('input', { bubbles: true })); };
  return { w, $, ecrire, bouton: () => $('rtSubmitBtn'), pret: () => !!$('rtSubmitBtn').dataset.pret, manque: () => $('rtManque').textContent, code: m => { $('rtSubmitBtn').click(); $('rtMdp').value = m; $('rtCodeOui').click(); } };
}
let f = ouvrir([]);
ok(!f.pret() && /montant/.test(f.manque()), 'sans montant : le bouton le demande');
ok(f.bouton().textContent === 'Retirer' && !f.bouton().disabled, 'le bouton « Retirer » se voit dès l\'ouverture');
f.bouton().click(); ok(!f.$('rtCode').open && f.w.envois.length === 0 && f.w.document.activeElement === f.$('rtMontant'), 'appuyé trop tôt : on va au champ à remplir, rien ne part');
f.ecrire('rtMontant', '99999'); ok(!f.pret() && /dépasse/.test(f.manque()), 'montant au-dessus du solde refusé');
f.ecrire('rtMontant', '500'); ok(/réseau/.test(f.manque()), 'puis le réseau');
f.w.document.querySelector('[data-res=mtn_bj]').click(); f.ecrire('rtMsisdn', '01 97'); ok(/numéro/.test(f.manque()), 'numéro incomplet signalé');
f.ecrire('rtMsisdn', '01 97 12 34 56'); ok(f.$('rtRecapNumero').textContent === '+229 01 97 12 34 56', 'numéro relu en entier avant d\'envoyer');
ok(f.pret() && /^Retirer 500 FCFA vers MTN MoMo/.test(f.bouton().textContent), 'le bouton dit exactement ce qui va partir');
f.bouton().click(); ok(f.$('rtCode').open && f.w.envois.length === 0, '« Retirer » demande le mot de passe, rien ne part avant');
f.$('rtCodeOui').click(); ok(f.w.envois.length === 0 && !f.$('rtCodeErreur').hidden, 'mot de passe vide : rien ne part');
f.$('rtMdp').value = 'x'; f.$('rtCodeOui').click(); f.$('rtCodeOui').click();
ok(f.w.envois.length === 1 && f.w.envois[0][1].passerelle === 'moneroo' && f.w.envois[0][1].mot_de_passe === 'x' && !('devise' in f.w.envois[0][1]) && f.w.envois[0][1].enregistrer === true, 'un seul envoi, sans devise, numéro à enregistrer');
f = ouvrir([{ id: 7, methode: 'mtn_bj', reseau: 'MTN MoMo', pays: 'BJ', masque: '+229 01 •• •• 56', nom: '<img src=x onerror=1>' }]);
ok(!f.w.document.querySelector('#rtNumeros img'), 'nom enregistré : jamais lu comme du code');
ok(!f.w.document.querySelector('[data-part],#newRetraitOverlay select[data-devise]'), 'fenêtre : ni pourcentages ni choix de devise');
ok(f.$('rtPassL').hidden, 'liste des passerelles fermée'); f.$('rtPassB').click(); ok(!f.$('rtPassL').hidden && f.$('rtPassB').getAttribute('aria-expanded') === 'true', 'un appui ouvre la liste des passerelles');
f.ecrire('rtMontant', '3200'); ok(f.pret(), 'numéro enregistré : le montant suffit');
f.code('x'); ok(f.w.envois[0][1].numero_id === 7 && !f.w.envois[0][1].msisdn, 'seul l\'identifiant du numéro est envoyé');
f = ouvrir([{ id: 7, methode: 'mtn_bj', reseau: 'MTN MoMo', pays: 'BJ', masque: 'x', nom: '' }]);
const devise = d => { f.w.PH_DEVISE = d; f.w.document.dispatchEvent(new f.w.CustomEvent('ph:devise')); };
f.ecrire('rtMontant', '3000'); devise({ code: 'EUR', nom: '€', par: 655.957, dec: 2 });
ok(f.$('rtMontant').value === '4.57' && f.$('rtSolde').textContent === '4,88 €' && /^Retirer 4,57 € \(3.000 FCFA\) vers/.test(f.bouton().textContent), 'euro : montant déjà tapé converti, somme exacte en FCFA écrite sur le bouton');
{ const g = {}; new Function('window', 'document', fs.readFileSync(racine + '/public/js/ph-devise.js', 'utf8'))(g, { addEventListener() {} });
  const e = (v, d) => g.phMonnaie(v, d).replace(/\u00a0/g, '_');
  ok(e(12500000, { nom: 'FCFA', dec: 0 }) === '12_500_000 FCFA' && e(12500000.5, { nom: '€', dec: 2 }) === '12_500_000,50 €' && e(12500000.5, { nom: '$ US', devant: '$', dec: 2 }) === '$12,500,000.50' && e(-0.001, { nom: '€', dec: 2 }) === '0,00 €', 'grands montants : séparateurs propres à chaque monnaie'); }
f.ecrire('rtMontant', '2'); ok(/1.312 FCFA/.test(f.$('rtEnvoi').textContent) && f.pret(), 'ce que le numéro recevra est annoncé');
f.ecrire('rtMontant', '5'); ok(!f.pret() && /dépasse/.test(f.manque()), '5 € dépassent 3 200 FCFA');
f.ecrire('rtMontant', '4.88'); f.code('x');
ok(f.w.envois[0][1].montant === 3200 && f.w.envois[0][1].saisi === 4.88 && f.w.envois[0][1].devise_saisie === 'EUR', 'solde affiché tapé en euros : 3 200 FCFA exactement, avec ce qui a été tapé');
(async () => {
  const g = ouvrir([{ id: 7, methode: 'mtn_bj', reseau: 'MTN MoMo', pays: 'BJ', numero: '+229 01 97 12 34 56', nom: 'A' }]);
  g.w.setTimeout = (fn) => { setImmediate(fn); return 1; };
  g.w.ecrans = [{ statut: 'pending', ton: 'attente', titre: 'En attente' }, { statut: 'failed', ton: 'ko', titre: 'Retrait échoué', passerelle: '<b>Unknown error (code 401)</b>', explication: 'Reconnectez la passerelle.' }];
  let verts = 0; g.w.showToast = (m, t) => { if (t !== 'error') verts++; };
  g.ecrire('rtMontant', '500'); g.code('x'); for (let i = 0; i < 100 && g.$('rtSuiteI').dataset.ton !== 'ko'; i++) await new Promise(r => setTimeout(r, 50));
  ok(g.$('rtSuite').open && g.w.lus === 2 && g.$('rtSuiteI').dataset.ton === 'ko' && g.$('rtSuiteT').textContent === 'Retrait échoué', 'après l\'envoi : la passerelle est relue jusqu\'à sa réponse, l\'échec est annoncé comme un échec');
  ok(g.$('rtSuiteP').textContent === '<b>Unknown error (code 401)</b>' && !g.$('rtSuiteP').querySelector('b') && verts === 0, 'message de la passerelle mot pour mot, jamais de message vert de succès');
console.log('\nRÉSULTAT : ' + n + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
})();
