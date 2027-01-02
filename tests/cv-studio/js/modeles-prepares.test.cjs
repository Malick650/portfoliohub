// D-138 : l'aperçu préparé d'un modèle reprend l'ordre et les titres que le CV aura une fois ce modèle choisi.
const fs = require('fs'), path = require('path'), vm = require('vm'), assert = require('assert');
const racine = path.join(__dirname, '..', '..', '..');
const vue = fs.readFileSync(path.join(racine, 'resources/views/user/cv-editor.php'), 'utf8');
const debut = vue.indexOf('window.collectCvSectionConfig = function'), fin = vue.indexOf("document.addEventListener('change'", debut);
assert(debut > 0 && fin > debut, 'fonction retrouvée dans la vue');
const s = (key, label, col) => ({ key, label, col });
const w = {
  CV_TPL_LAYOUT: { 1: 'a', 2: 'b' },
  CV_LAYOUTS: {
    a: [s('profil', 'Profil', 'm'), s('exp', 'Expériences', 'm'), s('comp', 'Compétences', 's')],
    b: [s('comp', 'Mes atouts', 's'), s('profil', 'Profil', 'm'), s('exp', 'Expériences', 'm')],
  },
  cvsState: { titles: { comp: 'mes atouts' }, order: ['exp', 'profil', 'comp'] }, choisi: 1, cvsSync() {},
};
w.window = w; w.cvsLayout = () => w.CV_LAYOUTS[w.CV_TPL_LAYOUT[w.choisi]];
vm.createContext(w); vm.runInContext(vue.slice(debut, fin), w);
const avant = JSON.stringify(w.cvsState), json = (x) => JSON.parse(JSON.stringify(x));
const prepare = json(w.collectCvSectionConfig(2));
assert.deepStrictEqual(prepare.order, ['comp', 'exp', 'profil'], 'ordre choisi gardé, colonnes du nouveau modèle');
assert.deepStrictEqual(prepare.titles, {}, 'titre identique à celui du nouveau modèle : pas un écart');
assert.strictEqual(JSON.stringify(w.cvsState), avant, 'préparer ne change rien au CV');
assert.deepStrictEqual(json(w.collectCvSectionConfig()).titles, { comp: 'mes atouts' }, 'modèle actuel : inchangé');
const ap = fs.readFileSync(path.join(racine, 'public/js/cv-studio/studio.preview.js'), 'utf8');
assert(/!t\.locked && t\.id !== actuel/.test(ap), 'modèles verrouillés jamais préparés');
assert(/demande\.nul = true; inflight = false;/.test(ap), 'autre modèle choisi : la demande en cours est abandonnée');
const pont = fs.readFileSync(path.join(racine, 'public/js/cv-studio/preview-bridge.js'), 'utf8');
const d2 = pont.indexOf('  var tailleEl = null;'), f2 = pont.indexOf('  function applyPatch(d) {');
const el = { textContent: '' }, bac = { document: { createElement: () => el, documentElement: { appendChild() {} } } };
vm.createContext(bac); vm.runInContext(pont.slice(d2, f2), bac);
bac.tailles([['.hd-c,.civil-item', 1.5], ['x}body{color:red', 2], ['.a', 99]]);
assert.strictEqual(el.textContent, '.hd-c,.civil-item{zoom:1.5!important}', 'taille appliquée ; sélecteur ou valeur hors liste ignorés');
console.log('modeles-prepares : OK');
