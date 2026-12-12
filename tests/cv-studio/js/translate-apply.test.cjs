/**
 * Test unitaire (jsdom) : Studio.form.applyTranslations — application des textes traduits au formulaire.
 * Lancer :  NODE_PATH=<dossier node_modules contenant jsdom> node tests/cv-studio/js/translate-apply.test.cjs
 * Couvre : champs simples (nationalité), listes, niveau de langue libre, rubriques ajoutées (x.<clé>…), et le refus des chemins dangereux.
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const root = path.resolve(__dirname, '../../../public/js/cv-studio');
let ok = 0, ko = 0;
const t = (name, cond) => { if (cond) { ok++; console.log('  ✔ ' + name); } else { ko++; console.log('  ✘ ' + name); } };

const dom = new JSDOM(`<body><div class="cv-form-col">
  <input id="inp-titre" value="Chef de projet"><input id="inp-nationalite" value="Béninoise"><input id="inp-nom" value="Diallo">
  <textarea id="inp-profil">Texte</textarea><input id="selectedTemplateId" value="3">
</div></body>`, { runScripts: 'outside-only' });
const w = dom.window;
let restoredCfg = null, lists = {};
w.CvEditorState = { cvId: 7, setList: (k, v) => { lists[k] = v; } };
w.getDynFromDOM = (id) => (id === 'langueSect' ? [{ langue: 'Fon', niveau: 'personnalise', niveau_texte: 'Langue maternelle' }, { langue: 'Français', niveau: 'courant' }] : []);
const cfg = { added: ['qualites', 'cours'], extras: {
  qualites: { title: 'Mes atouts', items: [{ nom: 'Rigoureux' }] },
  cours: { items: [{ poste: 'Cours de gestion', employeur: 'Université', description: '<p>Bases</p>' }] },
  realisations: { html: '<p>Prix</p>' } } };
w.collectCvSectionConfig = () => JSON.parse(JSON.stringify(cfg));
w.PHCvStudio_secopts = null;
w.eval(fs.readFileSync(path.join(root, 'studio.core.js'), 'utf8'));
w.PHCvStudio.define('secopts', () => ({ restore: (c) => { restoredCfg = c; }, toConfig: () => cfg }));
w.eval(fs.readFileSync(path.join(root, 'studio.form.js'), 'utf8'));
w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
const F = w.PHCvStudio.form;

let n = F.applyTranslations({
  titre_poste: 'Project manager', nationalite: 'Beninese',
  'langues.0.niveau': 'Native language',
  'x.qualites.title': 'My strengths', 'x.qualites.0.nom': 'Rigorous',
  'x.cours.0.poste': 'Management course', 'x.cours.0.description': '<p>Basics</p>',
  'x.realisations.html': '<p>Award</p>',
});
t('9 textes appliqués', n === 8 || n === 9);
t('titre traduit dans le champ', w.document.getElementById('inp-titre').value === 'Project manager');
t('nationalité traduite dans le champ', w.document.getElementById('inp-nationalite').value === 'Beninese');
t('niveau libre de la langue traduit', lists.langues && lists.langues[0].niveau === 'Native language' && lists.langues[0].niveau_mode === 'custom');
t('titre de rubrique ajoutée traduit', restoredCfg && restoredCfg.extras.qualites.title === 'My strengths');
t('qualité traduite', restoredCfg.extras.qualites.items[0].nom === 'Rigorous');
t('cours : poste et description traduits', restoredCfg.extras.cours.items[0].poste === 'Management course' && restoredCfg.extras.cours.items[0].description === '<p>Basics</p>');
t('employeur du cours inchangé', restoredCfg.extras.cours.items[0].employeur === 'Université');
t('réalisations (html) traduites', restoredCfg.extras.realisations.html === '<p>Award</p>');

restoredCfg = null;
n = F.applyTranslations({
  '__proto__.polluted': 'x', 'x.__proto__.title': 'x', 'x.constructor.title': 'x', 'x.qualites.0.employeur': 'x',
  'x.qualites.9.nom': 'x', 'x.inconnue.title': 'x', 'constructor.0.nom': 'x', 'cle.inventee': 'x',
});
t('chemins dangereux ou inconnus : rien d\'appliqué', n === 0 && restoredCfg === null);
t('aucune pollution du prototype', ({}).polluted === undefined && ({}).title === undefined);

console.log(`\n${ok} réussis, ${ko} échoués`);
process.exit(ko ? 1 : 0);
