/* Formulaire de retrait (D-095) : ce qui manque est dit sur le bouton, le numéro enregistré suffit, la devise n'est jamais envoyée. */
const { JSDOM } = require('jsdom'); const fs = require('fs'); const path = require('path');
const racine = path.resolve(__dirname, '../../..');
let n = 0, ko = 0; const ok = (c, m) => { c ? n++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + m); };
const page = fs.readFileSync(racine + '/app/Legacy/admin_retrait.php', 'utf8');
const forme = page.slice(page.indexOf('<div class="detail-overlay" id="newRetraitOverlay"'), page.indexOf('</form>', page.indexOf('id="retraitForm"')) + 7).replace(/<\?php[\s\S]*?\?>|<\?=[\s\S]*?\?>/g, '');
const pays = { BJ: { nom: 'Bénin', indicatif: '229', devise: 'XOF', longueurs: [10, 8], exemple: '01 97 12 34 56', reseaux: [{ code: 'mtn_bj', nom: 'MTN MoMo', court: 'MTN', fond: '#fc0', encre: '#111' }] } };
function ouvrir(numeros) {
  const w = new JSDOM('<!doctype html><body>' + forme + '</div></div></div>', { runScripts: 'outside-only', url: 'https://x.test/' }).window;
  w.matchMedia = () => ({ matches: false }); w.Element.prototype.scrollIntoView = () => {}; w.showToast = () => {}; w.envois = [];
  w.fetch = (u, o) => { w.envois.push([u, JSON.parse(o.body)]); return Promise.resolve({ json: () => Promise.resolve({ success: true, message: 'ok', numeros: [] }) }); };
  w.PH_RETRAIT = { pays, essai: 'demo', numeros, jeton: 'j', base: '' };
  const s = w.document.getElementById('rtPays'); s.innerHTML = '<option value="BJ">Bénin</option>';
  w.eval("var SOLDE_DISPONIBLE={live:3200,sandbox:0}, currentRevMode='live';" + fs.readFileSync(racine + '/public/js/ph-retrait.js', 'utf8'));
  w.openNewRetrait();
  const $ = i => w.document.getElementById(i), ecrire = (i, v) => { $(i).value = v; $(i).dispatchEvent(new w.Event('input', { bubbles: true })); };
  return { w, $, ecrire, bouton: () => $('rtSubmitBtn') };
}
let f = ouvrir([]);
ok(f.bouton().disabled && /montant/.test(f.bouton().textContent), 'sans montant : le bouton le demande');
f.ecrire('rtMontant', '99999'); ok(f.bouton().disabled && /dépasse/.test(f.bouton().textContent), 'montant au-dessus du solde refusé');
f.ecrire('rtMontant', '500'); ok(/réseau/.test(f.bouton().textContent), 'puis le réseau');
f.w.document.querySelector('[data-res=mtn_bj]').click(); f.ecrire('rtMsisdn', '01 97'); ok(/numéro/.test(f.bouton().textContent), 'numéro incomplet signalé');
f.ecrire('rtMsisdn', '01 97 12 34 56'); ok(/mot de passe/.test(f.bouton().textContent), 'nouveau numéro : mot de passe demandé');
f.ecrire('rtMdp', 'x'); ok(!f.bouton().disabled && /500 XOF vers MTN MoMo/.test(f.bouton().textContent), 'le bouton dit exactement ce qui va partir');
f.bouton().click(); f.bouton().click();
ok(f.w.envois.length === 1 && !('devise' in f.w.envois[0][1]) && f.w.envois[0][1].enregistrer === true, 'un seul envoi, sans devise, numéro à enregistrer');
f = ouvrir([{ id: 7, methode: 'mtn_bj', reseau: 'MTN MoMo', pays: 'BJ', masque: '+229 01 •• •• 56', nom: '<img src=x onerror=1>' }]);
ok(!f.w.document.querySelector('#rtNumeros img'), 'nom enregistré : jamais lu comme du code');
f.w.document.querySelector('[data-part="100"]').click(); ok(f.$('rtMontant').value === '3200' && !f.bouton().disabled, 'numéro enregistré : « Tout » puis un appui suffit');
f.bouton().click(); ok(f.w.envois[0][1].numero_id === 7 && !f.w.envois[0][1].msisdn, 'seul l\'identifiant du numéro est envoyé');
console.log('\nRÉSULTAT : ' + n + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
