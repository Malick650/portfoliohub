/**
 * Test unitaire (jsdom) : parcours de paiement commun public/js/ph-paiement.js (D-059).
 * Lancer : node tests/cv-studio/js/paiement.test.cjs   (ou .\tools\dev\tests.ps1 -Js -Filtre paiement)
 * Couvre : fenêtre ouverte dans le clic, croix ≠ échec (paiement annulé, « Relancer »),
 * messages d'un autre site ignorés, message de la page de fin → vérification serveur, page d'origine retenue, retour proposé.
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const src = fs.readFileSync(path.resolve(__dirname, '../../../public/js/ph-paiement.js'), 'utf8');
let ok = 0, ko = 0;
const t = (name, cond) => { if (cond) { ok++; console.log('  ✔ ' + name); } else { ko++; console.log('  ✘ ' + name); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));

function page(referrer) {
  const dom = new JSDOM(`<body>
    <button id="btnPay">Payer</button>
    <div class="modal-bg" id="payModal"><div class="pay-wait"><div class="pay-wait-spinner"></div><div class="pay-wait-title"></div>
      <div class="pay-wait-sub"></div><div class="pay-wait-actions"></div><div id="payWaitFallback" style="display:none"></div></div></div>
    <div id="resultBox"></div></body>`, { url: 'https://site.test/utilisateur/payer_cv/mon-cv', ...(referrer ? { referrer } : {}), runScripts: 'outside-only', pretendToBeVisual: true });
  const w = dom.window;
  const appels = [], fenetres = [];
  let reponseAbandon = null, reponseInit = null, reponseVerif = { success: true, payment_status: 'pending', etape: 'initiated' };
  w.fetch = (url, o) => {
    const corps = JSON.parse(o.body);
    appels.push({ url, corps });
    const r = url.endsWith('/init') ? reponseInit : url.endsWith('/abandon') ? reponseAbandon : reponseVerif;
    return Promise.resolve({ json: () => Promise.resolve(typeof r === 'function' ? r(corps) : r) });
  };
  w.open = (u, nom) => {
    const f = { url: u, nom, closed: false, location: { _h: u, set href(v) { this._h = v; f.url = v; }, get href() { return this._h; } }, close() { f.closed = true; }, focus() {}, document: { body: { childNodes: [], textContent: '' } } };
    fenetres.push(f);
    return f;
  };
  w.eval(src);
  const resultats = { succes: [], echec: [], attente: 0 };
  const PAY = w.PHPaiement.creer({
    base: '', initUrl: '/api/utilisateur/payer_cv/init', verifyUrl: '/api/utilisateur/payer_cv/verify',
    initBody: () => ({ cv_id: 5, cv_slug: 'mon-cv' }), verifyBody: (ref) => ({ transaction_ref: ref, cv_id: 5 }),
    succes: (d) => resultats.succes.push(d), echec: (m) => resultats.echec.push(m), attente: () => { resultats.attente++; },
  });
  return { w, PAY, appels, fenetres, resultats, setInit: (r) => { reponseInit = r; }, setAbandon: (r) => { reponseAbandon = r; }, setVerif: (r) => { reponseVerif = r; } };
}

(async () => {
  /* 1. Page d'origine retenue (même site seulement) */
  let P = page('https://site.test/utilisateur/cv/5/edit?onglet=design');
  t('retour : page précédente du même site retenue', P.PAY.retour() === '/utilisateur/cv/5/edit?onglet=design');
  t('retour : adresse interne seulement', P.w.PHPaiement._adresseInterne('https://pirate.example/x') === null && P.w.PHPaiement._adresseInterne('/utilisateur/paiement/2') === null);
  const P2 = page('https://pirate.example/page');
  t('retour : page d\'un autre site ignorée', P2.PAY.retour() === null);

  /* 2. Lancer : fenêtre ouverte dans le clic, puis remplie avec le lien Moneroo */
  P.setInit({ success: true, transaction_ref: 'pay_1', checkout_url: 'https://checkout.moneroo.io/pay_1', reprise: false });
  P.PAY.lancer();
  t('lancer : fenêtre ouverte immédiatement (pas bloquée)', P.fenetres.length === 1 && P.fenetres[0].nom === 'monerooCheckout');
  P.PAY.lancer();   // double clic
  await attendre(20);
  const inits = P.appels.filter((a) => a.url.endsWith('/init'));
  t('double clic : un seul lancement', inits.length === 1);
  t('lancer : page d\'origine et mode fenêtre envoyés', inits[0].corps.retour === '/utilisateur/cv/5/edit?onglet=design' && inits[0].corps.fenetre === true && inits[0].corps.cv_id === 5);
  t('lancer : fenêtre dirigée vers Moneroo', P.fenetres[0].url === 'https://checkout.moneroo.io/pay_1');
  t('lancer : fenêtre « paiement en cours » affichée', P.w.document.getElementById('payModal').classList.contains('open'));
  t('suivi conservé (rechargement de la page)', /pay_1/.test(P.w.sessionStorage.getItem('ph-paiement-ref:/utilisateur/payer_cv/mon-cv') || ''));

  /* 3. Fenêtre Moneroo fermée : paiement annulé tout de suite, « Relancer » (21/12/2026) */
  const abandons = () => P.appels.filter((a) => a.url.endsWith('/abandon'));
  P.setAbandon({ success: true, payment_status: 'cancelled' });
  await attendre(1600);   // une fenêtre fermée dans les 1,5 s n'est pas un geste du client
  P.fenetres[0].closed = true;
  await attendre(1000);
  const dlg = () => P.w.document.querySelector('.ph-pay-dlg');
  t('croix : « Paiement annulé », jamais un échec', !!dlg() && dlg().querySelector('h2').textContent === 'Paiement annulé' && P.resultats.echec.length === 0);
  t('croix : fenêtre d\'attente fermée, serveur prévenu une fois', !P.w.document.getElementById('payModal').classList.contains('open') && abandons().length === 1 && abandons()[0].url === '/api/utilisateur/payer_cv/abandon' && abandons()[0].corps.transaction_ref === 'pay_1');
  t('croix : boutons Relancer / Fermer', Array.from(dlg().querySelectorAll('button')).map((b) => b.textContent).join('|') === 'Relancer|Fermer');
  dlg().querySelector('button').click();
  await attendre(30);
  t('relancer : nouvelle fenêtre, même lien rendu par le serveur', P.fenetres.length === 2 && P.fenetres[1].url === 'https://checkout.moneroo.io/pay_1' && !dlg());

  /* 4. Fermer la fenêtre « en cours » : annulation aussi */
  P.PAY.masquer();
  await attendre(30);
  t('fermer : paiement annulé, fenêtre Moneroo fermée, bouton libéré', !!dlg() && P.fenetres[1].closed && abandons().length === 2);

  /* 5. Messages : autre site ignoré ; page de fin du même site → vérification serveur → succès */
  const nbVerif = () => P.appels.filter((a) => a.url.endsWith('/verify')).length;
  await attendre(1600);   // laisse passer l'anti-rebond des vérifications
  let n0 = nbVerif();
  P.w.dispatchEvent(new P.w.MessageEvent('message', { data: { type: 'ph-paiement-fin', ref: 'pay_1' }, origin: 'https://pirate.example' }));
  await attendre(20);
  t('message d\'un autre site : ignoré (aucune vérification déclenchée)', nbVerif() === n0 && P.resultats.succes.length === 0);
  P.w.dispatchEvent(new P.w.MessageEvent('message', { data: { type: 'ph-paiement-fin', ref: 'autre' }, origin: 'https://site.test' }));
  await attendre(20);
  t('message pour un autre paiement : ignoré', P.resultats.succes.length === 0);
  t('message pour un autre paiement : aucune vérification', nbVerif() === n0);
  P.setVerif({ success: true, payment_status: 'success', recu: { ref: 'R1' }, retour_url: '/utilisateur/cv/5/edit' });
  P.w.dispatchEvent(new P.w.MessageEvent('message', { data: { type: 'ph-paiement-fin', ref: 'pay_1', statut: 'success' }, origin: 'https://site.test' }));
  await attendre(30);
  t('page de fin (même après une annulation) : vérification SERVEUR puis succès affiché une seule fois', nbVerif() === n0 + 1 && P.resultats.succes.length === 1 && P.resultats.succes[0].retour_url === '/utilisateur/cv/5/edit');
  t('succès : fenêtre Moneroo fermée, bandeau retiré, suivi effacé', P.fenetres[1].closed && !P.w.document.querySelector('.ph-pay-bandeau') && !P.w.sessionStorage.getItem('ph-paiement-ref:/utilisateur/payer_cv/mon-cv'));
  P.w.dispatchEvent(new P.w.MessageEvent('message', { data: { type: 'ph-paiement-fin', ref: 'pay_1' }, origin: 'https://site.test' }));
  await attendre(30);
  t('succès : jamais affiché deux fois', P.resultats.succes.length === 1);

  /* 6. Retour proposé après la confirmation */
  const box = P.w.document.getElementById('resultBox');
  P.w.PHPaiement.proposerRetour(box, '/utilisateur/cv/5/edit', '', 5);
  const lien = box.querySelector('.ph-pay-retour a');
  t('retour : bouton « Revenir où j\'étais » vers la page d\'origine', lien && lien.getAttribute('href') === '/utilisateur/cv/5/edit');
  t('retour : jamais automatique (aucun compte à rebours)', !box.querySelector('.ph-pay-retour button') && !/setInterval/.test(src.slice(src.indexOf('function proposerRetour'), src.indexOf('function proposerRetour') + 900)));
  const box2 = P.w.document.createElement('div');
  P.w.PHPaiement.proposerRetour(box2, 'https://pirate.example/x', '', 5);
  t('retour : adresse d\'un autre site jamais proposée', !box2.querySelector('a'));

  /* 7. Échec au lancement : message, fenêtre préouverte refermée */
  const P3 = page('');
  P3.setInit({ success: false, message: 'Aucun moyen de paiement actif.' });
  P3.PAY.lancer();
  await attendre(20);
  t('échec du lancement : message affiché, fenêtre refermée', P3.resultats.echec[0] === 'Aucun moyen de paiement actif.' && P3.fenetres[0].closed);

  /* 8. Paiement déjà payé à la reprise : succès direct, aucune fenêtre laissée ouverte */
  const P4 = page('');
  P4.setInit({ success: true, payment_status: 'success', deja_paye: true, transaction_ref: 'pay_9', retour_url: '/utilisateur/dashboard' });
  P4.PAY.lancer();
  await attendre(20);
  t('déjà payé : succès affiché, fenêtre refermée', P4.resultats.succes.length === 1 && P4.fenetres[0].closed);

  console.log(`\n${ok} réussis, ${ko} échoués`);
  process.exit(ko ? 1 : 0);
})();
