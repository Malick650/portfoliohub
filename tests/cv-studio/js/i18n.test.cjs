/* Test du module i18n (jsdom) : NODE_PATH=/tmp/jt/node_modules node tests/cv-studio/js/i18n.test.cjs */
const { JSDOM } = require('jsdom'); const fs = require('fs'); const path = require('path');
let ok = 0, ko = 0; const t = (n, c) => { c ? ok++ : (ko++, console.log('ÉCHEC:', n)); };
const html = `<body><h2>Langues</h2><label>Nom complet</label><input placeholder="Prénom(s)" value="Prénom(s)">
<textarea>Compétences</textarea><div id="rte" contenteditable="true">Profil</div><button title="Annuler">Annuler</button>
<span data-no-i18n>Enregistrer</span><div id="box"></div><select><option>Célibataire</option></select><p>Développeur Web</p><input placeholder="Développeur Web"></body>`;
const dom = new JSDOM(html, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'http://localhost/' });
const w = dom.window; w.sessionStorage.clear();
const listeners = {}, emitted = []; let designLang = 'fr';
w.PHCvStudio = { util: { toast() {}, ready: f => f() }, boot: { urls: { ui: '/ui/{lang}' }, options: { defaultLanguage: 'fr' } },
  bus: { on: (e, f) => { (listeners[e] = listeners[e] || []).push(f); }, emit: (e, d) => { emitted.push([e, d && d.lang]); } }, design: { value: () => designLang },
  define(n, f) { this.modules = this.modules || {}; this.modules[n] = f(this); this[n] = this.modules[n]; } };
let calls = 0;
w.fetch = (u) => { calls++; return Promise.resolve({ json: () => Promise.resolve({ success: true, lang: 'en', dict: { 'Langues': 'Languages', 'Nom complet': 'Full name', 'Prénom(s)': 'First name(s)', 'Compétences': 'Skills', 'Profil': 'Profile', 'Annuler': 'Cancel', 'Enregistrer': 'Save', 'Célibataire': 'Single', 'Développeur Web': 'Web Developer', 'Ajouter une langue': 'Add a language' } }) }); };
w.eval(fs.readFileSync(path.join(__dirname, '../../../public/js/cv-studio/studio.i18n.js'), 'utf8'));
const S = w.PHCvStudio, d = w.document, sleep = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  await S.i18n.apply('en');
  t('titre', d.querySelector('h2').textContent === 'Languages');
  t('label', d.querySelector('label').textContent === 'Full name');
  t('placeholder', d.querySelector('input').getAttribute('placeholder') === 'First name(s)');
  t('valeur saisie intacte', d.querySelector('input').value === 'Prénom(s)');
  t('textarea intact', d.querySelector('textarea').textContent === 'Compétences');
  t('contenteditable intact', d.getElementById('rte').textContent === 'Profil');
  t('title', d.querySelector('button').getAttribute('title') === 'Cancel' && d.querySelector('button').textContent === 'Cancel');
  t('data-no-i18n', d.querySelector('[data-no-i18n]').textContent === 'Enregistrer');
  t('option', d.querySelector('option').textContent === 'Single');
  t('exemple: texte non traduit', d.querySelector('p').textContent === 'Développeur Web');
  t('exemple: placeholder traduit', d.querySelectorAll('input')[1].getAttribute('placeholder') === 'Web Developer');
  d.getElementById('box').innerHTML = '<button>Ajouter une langue</button>'; await sleep(60);
  t('ajout dynamique', d.querySelector('#box button').textContent === 'Add a language');
  t('lang attr', d.documentElement.getAttribute('data-ui-lang') === 'en');
  await S.i18n.apply('fr');
  t('message i18n:changed émis à chaque changement de langue', emitted.length === 2 && emitted[0][0] === 'i18n:changed' && emitted[0][1] === 'en' && emitted[1][1] === 'fr');
  t('retour fr titre', d.querySelector('h2').textContent === 'Langues');
  t('retour fr placeholder', d.querySelector('input').getAttribute('placeholder') === 'Prénom(s)');
  t('retour fr dynamique', d.querySelector('#box button').textContent === 'Ajouter une langue');
  await S.i18n.apply('en'); await S.i18n.apply('fr'); await S.i18n.apply('en');
  t('un seul appel réseau (cache)', calls === 1);
  t('t()', S.i18n.t('Annuler') === 'Cancel' && S.i18n.t('Inconnu') === 'Inconnu');
  designLang = 'fr'; (listeners['design:changed'] || []).forEach(f => f()); await sleep(30);
  t('bus design:changed → fr', d.querySelector('h2').textContent === 'Langues');
  console.log(ok + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
})();
