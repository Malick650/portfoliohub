/**
 * Test unitaire (jsdom) : sélecteurs de niveau du formulaire de CV (compétences, logiciels, langues).
 * Lancer :  NODE_PATH=<dossier node_modules contenant jsdom> node tests/cv-studio/js/levels.test.cjs
 *
 * Le code testé est le VRAI code de resources/views/user/cv-editor.php : on en découpe les fonctions (entre des repères
 * stables) et on les exécute dans jsdom avec le strict minimum de décor (compteurs, tableaux, aperçu factice).
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const view = fs.readFileSync(path.resolve(__dirname, '../../../resources/views/user/cv-editor.php'), 'utf8');
let ok = 0, ko = 0;
const t = (name, cond) => { if (cond) { ok++; console.log('  ✔ ' + name); } else { ko++; console.log('  ✘ ' + name); } };

/** Texte compris entre deux repères (début inclus, fin exclue). */
function slice(from, to) {
  const i = view.indexOf(from);
  if (i < 0) throw new Error('repère introuvable : ' + from);
  const j = view.indexOf(to, i + from.length);
  if (j < 0) throw new Error('repère introuvable : ' + to);
  return view.slice(i, j);
}

const code = [
  slice('// ═══ SÉLECTEURS DE NIVEAU', '// COMPÉTENCES\nwindow.addCompetence'),
  slice('window.addCompetence = function addCompetence', '// LANGUES'),   // addCompetence + renderCompetences + setCompLevel
  slice('window.addLangue = function addLangue', '// LOGICIELS'),          // addLangue + setLangLevel + toggleLangCustom + renderLangues
  slice('window.addProjet = function addProjet', '// CERTIFICATIONS'),     // addProjet + renderProjets + setProjLevel
].join('\n');
t('le code extrait ne contient aucune balise PHP', !/<\?/.test(code));

const dom = new JSDOM(`<body><div id="competenceSect"></div><div id="langueSect"></div><div id="projetSect"></div></body>`, { runScripts: 'dangerously' });  // « dangerously » : exécute les onclick="…" du balisage, comme la page
const w = dom.window, d = w.document;
w.eval(`
  var dynCounters = { competence: 0, langue: 0, projet: 0 };
  var competences = [], langues = [], projets = [], previews = 0;
  window.updateCvPreview = function () { previews++; };
  window.initDragFromHandle = function () {}; window.moveDynItem = function () {};
  // même délégation « change » que la page : la valeur du <select> remonte dans le tableau
  document.addEventListener('change', function (e) { var el = e.target, a = el.dataset.arr; if (!a) return; var arr = ({competences: competences, langues: langues, projets: projets})[a]; var i = parseInt(el.dataset.idx, 10); if (arr && arr[i]) { arr[i][el.dataset.key] = el.value; } window.updateCvPreview(); });
  ${code}
`);
const ev = (s) => w.eval(s);

/* ---------- compétences ---------- */
ev(`addCompetence({ nom: 'JavaScript', niveau: '3' })`);
let item = d.querySelector('#competenceSect .dyn-item');
let btns = [...item.querySelectorAll('.level-btn')];
t('compétence : 5 segments numérotés 1 à 5', btns.length === 5 && btns.map(b => b.textContent).join('') === '12345');
t('compétence : le niveau 3 est actif, 1-2-3 allumés', btns.map(b => b.classList.contains('is-on')).join() === 'true,true,true,false,false' && btns[2].classList.contains('active') && item.querySelectorAll('.level-btn.active').length === 1);
t('compétence : mot et note en clair (« Intermédiaire » 3/5)', item.querySelector('.lvl-word').textContent === 'Intermédiaire' && item.querySelector('.lvl-num').textContent === '3/5');
t('compétence : accessibilité (groupe radio, étiquettes, état)', item.querySelector('[role=radiogroup]') && btns[2].getAttribute('role') === 'radio' && btns[2].getAttribute('aria-checked') === 'true' && btns[0].getAttribute('aria-checked') === 'false' && /Niveau 4 sur 5 : Avancé/.test(btns[3].getAttribute('aria-label')));
t('compétence : le contrat de collecte est conservé (.level-btn.active + data-val)', item.querySelector('.level-btn.active').dataset.val === '3' && btns[0].dataset.key === 'niveau');
btns[4].click();
btns = [...item.querySelectorAll('.level-btn')];
t('clic sur 5 : segment 5 actif, tous allumés', btns[4].classList.contains('active') && btns.every(b => b.classList.contains('is-on')) && item.querySelectorAll('.level-btn.active').length === 1);
t('clic sur 5 : « Expert » 5/5 et donnée mise à jour', item.querySelector('.lvl-word').textContent === 'Expert' && item.querySelector('.lvl-num').textContent === '5/5' && ev('competences[0].niveau') === '5');
t('clic : l\'aperçu est rafraîchi', ev('previews') >= 1);
btns[0].click();
t('clic sur 1 : un seul segment allumé, « Notions » 1/5', [...item.querySelectorAll('.level-btn.is-on')].length === 1 && item.querySelector('.lvl-word').textContent === 'Notions' && ev('competences[0].niveau') === '1');
t('le libellé du champ reste « Niveau » (la note est dans la légende)', item.querySelector('.form-label[id^="comp-lvl-lbl"]').textContent === 'Niveau');
// clavier
btns[0].focus();
btns[0].dispatchEvent(new w.KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true, cancelable: true }));
t('clavier : flèche droite = niveau suivant (2)', item.querySelector('.level-btn.active').dataset.val === '2' && ev('competences[0].niveau') === '2');
item.querySelector('.level-btn[data-val="2"]').dispatchEvent(new w.KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true, cancelable: true }));
t('clavier : flèche gauche = niveau précédent (1)', item.querySelector('.level-btn.active').dataset.val === '1');
item.querySelector('.level-btn[data-val="1"]').dispatchEvent(new w.KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true, cancelable: true }));
t('clavier : pas de sortie de l\'échelle (reste à 1)', item.querySelector('.level-btn.active').dataset.val === '1');
// valeurs anciennes ou invalides
ev(`addCompetence({ nom: 'Ancien', niveau: '80' })`);
const odd = d.querySelectorAll('#competenceSect .dyn-item')[1];
t('niveau invalide (80) : affichage sûr (3/5), une seule pastille active', odd.querySelectorAll('.level-btn.active').length === 1 && odd.querySelector('.lvl-num').textContent === '3/5');
ev(`addCompetence({ nom: 'Vide' })`);
t('niveau absent : 3/5 par défaut (comme avant)', d.querySelectorAll('#competenceSect .dyn-item')[2].querySelector('.lvl-num').textContent === '3/5');

/* ---------- curseur à paliers nommés (13/12/2026) ---------- */
{
  const it = d.querySelector('#competenceSect .dyn-item');
  const r = it.querySelector('.lvl-range');
  t('curseur : présent (1 à 5, pas de 1) et à la valeur du niveau', r && r.min === '1' && r.max === '5' && r.step === '1' && r.value === it.querySelector('.level-btn.active').dataset.val);
  t('curseur : 5 paliers nommés (Notions → Expert)', [...it.querySelectorAll('.lvl-tick')].map(x => x.textContent).join('|') === 'Notions|Débutant|Intermédiaire|Avancé|Expert');
  r.value = '4'; r.dispatchEvent(new w.Event('input', { bubbles: true }));
  t('curseur déplacé sur 4 : donnée « 4 », bouton actif, palier « Avancé » surligné', ev('competences[0].niveau') === '4' && it.querySelector('.level-btn.active').dataset.val === '4' && it.querySelector('.lvl-tick.on').textContent === 'Avancé' && r.getAttribute('aria-valuetext') === 'Avancé');
  it.querySelector('.lvl-tick[data-val="2"]').click();
  t('clic sur le palier « Débutant » : niveau 2, curseur suit', ev('competences[0].niveau') === '2' && r.value === '2');
}
/* ---------- logiciels ---------- */
ev(`addProjet({ nom: 'Photoshop', niveau: '4' })`);
const pj = d.querySelector('#projetSect .dyn-item');
t('logiciel : niveau 4 « Avancé » 4/5', pj.querySelector('.lvl-word').textContent === 'Avancé' && pj.querySelector('.lvl-num').textContent === '4/5');
pj.querySelector('.level-btn[data-val="2"]').click();
t('logiciel : clic sur 2 → donnée et affichage', ev('projets[0].niveau') === '2' && pj.querySelector('.lvl-word').textContent === 'Débutant' && pj.querySelector('.lvl-num').textContent === '2/5');
t('logiciel : libellé « Niveau de maîtrise »', pj.querySelector('.form-label[id^="proj-lvl-lbl"]').textContent === 'Niveau de maîtrise');

/* ---------- langues ---------- */
ev(`addLangue({ langue: 'Français', niveau: 'natif' })`);
const lg = d.querySelector('#langueSect .dyn-item');
const chips = [...lg.querySelectorAll('.lvl-chip')];
t('langue : 6 pastilles (Débutant … Natif + Autre)', chips.length === 6 && chips[0].textContent === 'Débutant' && chips[4].textContent === 'Natif' && /Autre/.test(chips[5].textContent));
t('langue : « Natif » actif, le <select> d\'origine suit', chips[4].classList.contains('active') && lg.querySelector('select[data-key="niveau"]').value === 'natif' && lg.querySelectorAll('.lvl-chip.active').length === 1);
t('langue : le <select> est masqué (pastilles = seule interface)', lg.querySelector('select.lvl-select') && lg.querySelector('select').getAttribute('aria-hidden') === 'true');
chips[2].click();
t('langue : clic « Avancé » → select, donnée et pastille', lg.querySelector('select').value === 'avance' && ev('langues[0].niveau') === 'avance' && chips[2].classList.contains('active') && !chips[4].classList.contains('active') && chips[2].getAttribute('aria-checked') === 'true');
const wrap = lg.querySelector('.lang-custom-wrap');
t('langue : le champ texte libre est caché pour un niveau standard', wrap.style.display === 'none');
chips[5].click();
t('langue : « Autre » affiche le champ « Texte affiché à côté de la langue »', wrap.style.display !== 'none' && ev('langues[0].niveau') === 'personnalise');
chips[1].click();
t('langue : retour à un niveau standard → champ texte recaché', wrap.style.display === 'none' && ev('langues[0].niveau') === 'intermediaire');
ev(`addLangue({ langue: 'Fon', niveau: 'Courant', niveau_mode: 'custom' })`);
const lg2 = d.querySelectorAll('#langueSect .dyn-item')[1];
t('langue personnalisée existante : « Autre » actif et texte conservé', lg2.querySelector('.lvl-chip.active').textContent.indexOf('Autre') === 0 && lg2.querySelector('input[data-key="niveau_texte"]').value === 'Courant');
t('langue : plus de liste déroulante visible dans la ligne « Niveau »', !lg.querySelector('.form-select:not(.lvl-select)'));

/* ---------- aperçu en direct : un clic sur un segment (ni « input » ni « change ») doit quand même rafraîchir ---------- */
const studioDir = path.resolve(__dirname, '../../../public/js/cv-studio');
const sd = new JSDOM(`<body><div class="cv-form-col"><input id="inp-prenom" value="Awa"><input id="inp-nom" value="Diallo"><input id="selectedTemplateId" value="1"><div id="competenceSect"></div></div></body>`, { runScripts: 'dangerously' });
sd.window.eval(fs.readFileSync(path.join(studioDir, 'studio.core.js'), 'utf8'));
sd.window.eval(fs.readFileSync(path.join(studioDir, 'studio.form.js'), 'utf8'));
sd.window.document.dispatchEvent(new sd.window.Event('DOMContentLoaded'));
const evts = [];
sd.window.PHCvStudio.bus.on('form:changed', (e) => evts.push(e && e.source));
t('le module « form » expose notify()', typeof sd.window.PHCvStudio.form.notify === 'function');
sd.window.PHCvStudio.form.notify('level');
sd.window.PHCvStudio.form.notify('level');
setTimeout(() => {
  t('notify() émet form:changed (source « level »), appels rapprochés regroupés en un seul', evts.length === 1 && evts[0] === 'level');
  t('la page appelle notify() après un clic sur un segment (compétences et logiciels)', (view.match(/phNotifyStudio\('level'\)/g) || []).length === 2 && /PHCvStudio\.form\.notify\(source\)/.test(view));
{
  ev(`addLangue({ langue: 'Anglais', niveau: 'intermediaire' })`);
  const li = [...d.querySelectorAll('#langueSect .dyn-item')].pop();
  const r = li.querySelector('.lvl-range');
  t('langue : curseur normé sur le Cadre européen (A1-A2, B1-B2, C1-C2, Bilingue, Natif)', [...li.querySelectorAll('.lvl-tick')].map(x => x.textContent).join('|') === 'A1-A2|B1-B2|C1-C2|Bilingue|Natif' && r.value === '2');
  t('langue : légende « Intermédiaire (B1-B2) »', li.querySelector('.lvl-word').textContent === 'Intermédiaire (B1-B2)');
  r.value = '3'; r.dispatchEvent(new w.Event('input', { bubbles: true }));
  t('langue : curseur sur C1-C2 → valeur « avance » (même valeur qu\'avant pour les modèles)', li.querySelector('select[data-key="niveau"]').value === 'avance' && li.querySelector('.lvl-word').textContent === 'Avancé (C1-C2)');
  li.querySelector('.lvl-chip[data-lang-level="personnalise"]').click();
  t('langue : « Autre : je l\'écris » grise le curseur et ouvre le texte libre', li.querySelector('.lvl--lang').classList.contains('lvl--custom') && li.querySelector('select[data-key="niveau"]').value === 'personnalise');
  li.querySelector('.lvl-tick[data-val="5"]').click();
  t('langue : retour sur un palier (Natif) → texte libre quitté', li.querySelector('select[data-key="niveau"]').value === 'natif' && !li.querySelector('.lvl--lang').classList.contains('lvl--custom'));
}

  console.log(`\n${ok} réussis, ${ko} échoués`);
  process.exit(ko ? 1 : 0);
}, 250);
