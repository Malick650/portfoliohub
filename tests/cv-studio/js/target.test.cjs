/**
 * Test unitaire (jsdom) : clic dans l'aperçu → champ exact du formulaire.
 * Lancer :  NODE_PATH=<dossier node_modules contenant jsdom> node tests/cv-studio/js/target.test.cjs
 * Couvre public/js/cv-studio/preview-bridge.js (détail du clic) et studio.target.js (résolution du champ).
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const root = path.resolve(__dirname, '../../../public/js/cv-studio');
let ok = 0, ko = 0;
const t = (name, cond) => { if (cond) { ok++; console.log('  ✔ ' + name); } else { ko++; console.log('  ✘ ' + name); } };

/* ---------- 1. le pont de l'aperçu ---------- */
const prev = new JSDOM(`<body>
 <div data-cv-section="experiences"><div class="sec-t">Expériences</div>
  <div class="it"><b class="p">Chauffeur camion</b><span class="d">2020 - ce jour</span><ul><li>Livraison</li></ul></div>
  <div class="it"><b class="p">Chauffeur poids lourds</b><span class="d">2015 - 2020</span><ul><li>Transport d'huile</li><li>Sécurité</li></ul></div>
 </div></body>`, { runScripts: 'outside-only', pretendToBeVisual: true });
const sent = [];
prev.window.parent = { postMessage: (m) => sent.push(m) };
prev.window.eval(fs.readFileSync(path.join(root, 'preview-bridge.js'), 'utf8'));
const click = (sel, i = 0) => { sent.length = 0; prev.window.document.querySelectorAll(sel)[i].dispatchEvent(new prev.window.MouseEvent('click', { bubbles: true, cancelable: true })); return sent.find(m => m.type === 'cv-studio:click'); };
let m = click('.it:last-of-type li', 1);
t('bridge: section transmise', m && m.section === 'experiences');
t('bridge: texte de la puce cliquée', m && m.text === 'Sécurité');
t('bridge: rang de l\'entrée = 1 (2e)', m && m.itemIndex === 1);
t('bridge: texte de l\'entrée complet', m && /Chauffeur poids lourds/.test(m.itemText) && /2015 - 2020/.test(m.itemText));
m = click('.it .d', 0);
t('bridge: texte de la date', m && m.text === '2020 - ce jour');

/* ---------- 2. la résolution côté formulaire ---------- */
const form = new JSDOM(`<body><div class="cv-form-col">
 <div id="experienceSect">
  <div class="dyn-item" id="e0"><input data-key="poste" value="Chauffeur camion"><input data-key="entreprise" value="Medlog transport"><input data-key="date_debut" value="2020"><input data-key="date_fin" value=""><textarea data-key="description">&lt;p&gt;Livraison&lt;/p&gt;</textarea></div>
  <div class="dyn-item" id="e1"><input data-key="poste" value="Chauffeur poids lourds"><input data-key="entreprise" value="Chez un particulier"><input data-key="date_debut" value="2015"><input data-key="date_fin" value="2020"><div><textarea data-key="description" id="d1">&lt;ul&gt;&lt;li&gt;Transport d'huile&lt;/li&gt;&lt;li&gt;Sécurité&lt;/li&gt;&lt;/ul&gt;</textarea><div class="cv-rte" id="rte1"></div></div></div>
 </div></div></body>`, { runScripts: 'outside-only' });
const w = form.window;
w.eval(fs.readFileSync(path.join(root, 'studio.core.js'), 'utf8'));
w.eval(fs.readFileSync(path.join(root, 'studio.target.js'), 'utf8'));
w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
const T = w.PHCvStudio.target;
t('module target chargé', !!(T && T.resolve));
const g = { def: { list: '#experienceSect' }, body: [] };
const res = (d) => T.resolve(g, d);
let f = res({ text: 'Chauffeur poids lourds', itemText: 'Chauffeur poids lourds Chez un particulier 2015 - 2020 Transport', itemIndex: 0 });
t('titre de poste → bon champ de la bonne entrée (malgré un rang erroné)', f && f.dataset.key === 'poste' && f.closest('.dyn-item').id === 'e1');
f = res({ text: 'Chez un particulier', itemText: 'Chauffeur poids lourds Chez un particulier 2015 - 2020', itemIndex: 1 });
t('employeur → champ entreprise', f && f.dataset.key === 'entreprise');
f = res({ text: '2015 - 2020', itemText: 'Chauffeur poids lourds 2015 - 2020', itemIndex: 1, frac: 0.1 });
t('année : clic à gauche → date de début', f && f.dataset.key === 'date_debut');
f = res({ text: '2015 - 2020', itemText: 'Chauffeur poids lourds 2015 - 2020', itemIndex: 1, frac: 0.9 });
t('année : clic à droite → date de fin', f && f.dataset.key === 'date_fin');
f = res({ text: '2020 - ce jour', itemText: 'Chauffeur camion Medlog transport 2020 - ce jour', itemIndex: 0, frac: 0.9 });
t('« ce jour » à droite → date de fin de la 1re entrée', f && f.dataset.key === 'date_fin' && f.closest('.dyn-item').id === 'e0');
f = res({ text: 'Sécurité', itemText: 'Chauffeur poids lourds Transport d\'huile Sécurité', itemIndex: 1 });
t('puce de description → éditeur de texte enrichi', f && f.id === 'rte1');
f = res({ text: 'zzz inconnu', itemText: 'rien', itemIndex: 1 });
t('texte inconnu → repli sur l\'entrée au rang indiqué', f && f.closest('.dyn-item').id === 'e1');
f = res({ text: '<img src=x onerror=alert(1)>', itemText: '', itemIndex: 0 });
t('texte hostile : aucune exécution, résultat neutre', f && f.closest('.dyn-item'));
/* ---------- 3. groupe de champs simples (identité) : date de naissance, lieu, nationalité, listes déroulantes… ---------- */
const id = new JSDOM(`<body><div class="cv-form-col"><div class="panel" id="idp">
 <div class="form-group"><label class="form-label" for="inp-nom">Nom</label><input id="inp-nom" value="Diallo"></div>
 <div class="form-group"><label class="form-label" for="inp-email">Email</label><input id="inp-email" value="awa@example.com"></div>
 <div class="form-group"><label class="form-label" for="inp-ddn">Date de naissance</label><input type="date" id="inp-ddn" value="1990-05-12"></div>
 <div class="form-group"><label class="form-label" for="inp-lieu-naissance">Lieu de naissance</label><input id="inp-lieu-naissance" value="Cotonou"></div>
 <div class="form-group"><label class="form-label" for="inp-nationalite">Nationalité</label><input id="inp-nationalite" value="Béninoise"></div>
 <div class="form-group"><label class="form-label" for="inp-genre">Genre</label><select id="inp-genre"><option value="">—</option><option value="femme" selected>Femme</option></select></div>
 <div class="form-group"><label class="form-label" for="inp-situation-matrimoniale">Situation</label><select id="inp-situation-matrimoniale"><option value="">—</option><option value="celibataire" selected>Célibataire</option></select></div>
</div></div></body>`, { runScripts: 'outside-only' });
const iw = id.window;
iw.eval(fs.readFileSync(path.join(root, 'studio.core.js'), 'utf8'));
iw.eval(fs.readFileSync(path.join(root, 'studio.target.js'), 'utf8'));
iw.document.dispatchEvent(new iw.Event('DOMContentLoaded'));
const gs = { def: { key: 'identite' }, body: [iw.document.getElementById('idp')] };
const rs = (text) => iw.PHCvStudio.target.resolve(gs, { text, itemText: '', itemIndex: -1, frac: 0 });
t('identité : « 12 mai 1990 » (date formatée) → date de naissance', rs('Naissance : 12 mai 1990')?.id === 'inp-ddn');
t('identité : date seule « May 12, 1990 » → date de naissance', rs('May 12, 1990')?.id === 'inp-ddn');
t('identité : l\'intitulé seul « Naissance : » → date de naissance', rs('Naissance :')?.id === 'inp-ddn');
t('identité : « Born: » (modèle en anglais) → date de naissance', rs('Born:')?.id === 'inp-ddn');
t('identité : « Lieu : Cotonou » → lieu de naissance', rs('Lieu : Cotonou')?.id === 'inp-lieu-naissance');
t('identité : « Nationalité : Béninoise » → nationalité', rs('Nationalité : Béninoise')?.id === 'inp-nationalite');
t('identité : « Nationality: » seul → nationalité', rs('Nationality:')?.id === 'inp-nationalite');
t('identité : « Genre : Femme » (option de liste) → genre', rs('Genre : Femme')?.id === 'inp-genre');
t('identité : « Situation familiale : Célibataire » → situation', rs('Situation familiale : Célibataire')?.id === 'inp-situation-matrimoniale');
t('identité : e-mail affiché → champ e-mail', rs('awa@example.com')?.id === 'inp-email');
t('identité : nom affiché → champ nom', rs('Diallo')?.id === 'inp-nom');
t('identité : texte inconnu → repli sur le 1er champ', rs('zzz')?.id === 'inp-nom');

console.log(`\n${ok} réussis, ${ko} échoués`);
process.exit(ko ? 1 : 0);
