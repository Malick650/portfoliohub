/* Traduction du CV (D-133) : seuls les titres de sections changent de langue, la page reste en français ; retour exact ; une seule étape d'annulation. */
const { JSDOM } = require('jsdom'); const fs = require('fs'); const path = require('path');
let ok = 0, ko = 0; const t = (n, c) => { c ? ok++ : (ko++, console.log('ÉCHEC:', n)); };
const html = `<body><h2 class="section-block-title"><span class="cvs-acc-title">Langues</span></h2><h2 class="section-block-title"><span class="cvs-acc-title" id="perso">Mes passions</span></h2><label>Nom complet</label>
<input placeholder="Prénom(s)" value="Prénom(s)"><textarea>Compétences</textarea><button title="Annuler">Annuler</button><div id="box"></div></body>`;
const dom = new JSDOM(html, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'http://localhost/' });
const w = dom.window; w.sessionStorage.clear();
const listeners = {}, emitted = []; let designLang = 'fr', etat = { titre_poste: 'Comptable', experiences: [{ poste: 'Caissier' }] }, design = {};
const clone = o => JSON.parse(JSON.stringify(o));
const S = w.PHCvStudio = { util: { toast() {}, ready: f => f(), equal: (a, b) => JSON.stringify(a) === JSON.stringify(b), debounce(f) { f.cancel = () => {}; return f; }, tr: s => s, el: () => w.document.createElement('div'), esc: s => s, $: () => null, $$: () => [],
    postJson: () => Promise.resolve({ success: true, translations: { titre_poste: 'Accountant', 'experiences.0.poste': 'Cashier' } }) },
  boot: { cv: { id: 7 }, ai: { enabled: true }, urls: { ui: '/ui/{lang}' }, options: { defaultLanguage: 'fr' } },
  bus: { on: (e, f) => { (listeners[e] = listeners[e] || []).push(f); }, emit: (e, d) => { emitted.push(e); (listeners[e] || []).forEach(f => f(d)); } },
  design: { value: () => designLang, get: () => clone(design), replace: d => { design = clone(d); designLang = d.lang || 'fr'; } },
  form: { collect: () => clone(etat), snapshot: () => clone(etat), restore: s => { etat = clone(s); }, applyTranslations(m) { if (m.titre_poste) { etat.titre_poste = m.titre_poste; } if (m['experiences.0.poste']) { etat.experiences[0].poste = m['experiences.0.poste']; } S.bus.emit('form:changed', { source: 'translate' }); return Object.keys(m).length; } },
  define(n, f) { this[n] = f(this); } };
let calls = 0;
w.fetch = () => { calls++; return Promise.resolve({ json: () => Promise.resolve({ success: true, dict: { 'Langues': 'Languages', 'Nom complet': 'Full name', 'Prénom(s)': 'First name(s)', 'Annuler': 'Cancel', 'Compétences': 'Skills' } }) }); };
const lire = f => w.eval(fs.readFileSync(path.join(__dirname, '../../../public/js/cv-studio/' + f), 'utf8'));
['studio.i18n.js', 'studio.ai.js', 'studio.history.js'].forEach(lire);
const d = w.document, sleep = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  await S.i18n.apply('en');
  t('titre de section traduit', d.querySelector('.cvs-acc-title').textContent === 'Languages');
  t('titre renommé par la personne intact', d.getElementById('perso').textContent === 'Mes passions');
  t('libellé, aide, bouton et saisie restent en français', d.querySelector('label').textContent === 'Nom complet' && d.querySelector('input').placeholder === 'Prénom(s)' && d.querySelector('input').value === 'Prénom(s)'
    && d.querySelector('button').textContent === 'Annuler' && d.querySelector('button').title === 'Annuler' && d.querySelector('textarea').textContent === 'Compétences');
  t('messages en français', S.i18n.t('Annuler') === 'Annuler');
  d.getElementById('box').innerHTML = '<div class="section-block-title"><span class="cvs-acc-title">Compétences</span></div>'; await sleep(60);
  t('rubrique ajoutée ensuite', d.querySelector('#box span').textContent === 'Skills');
  await S.i18n.apply('fr');
  t('retour au français', d.querySelector('.cvs-acc-title').textContent === 'Langues' && d.querySelector('#box span').textContent === 'Compétences');
  await S.i18n.apply('en'); await S.i18n.apply('fr');
  t('un seul appel réseau', calls === 1);

  await sleep(950);                                   // l'historique démarre
  design = { lang: 'en' }; designLang = 'en'; S.bus.emit('design:changed');
  await S.ai.translate('en', 'fr');
  t('texte traduit', etat.titre_poste === 'Accountant' && etat.experiences[0].poste === 'Cashier');
  S.history.undo();
  t('un seul « Annuler » : textes et langue d\'origine', etat.titre_poste === 'Comptable' && etat.experiences[0].poste === 'Caissier' && !design.lang);
  await sleep(250); S.history.redo(); await sleep(250);
  t('rétablir', etat.titre_poste === 'Accountant' && design.lang === 'en');
  etat.experiences[0].poste = 'Head cashier';
  design = {}; designLang = 'fr'; S.ai.offerTranslation('fr', 'Français', 'en');
  t('rechoisir le français : textes d\'origine remis, texte réécrit gardé', etat.titre_poste === 'Comptable' && etat.experiences[0].poste === 'Head cashier');
  console.log(ok + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
})();
