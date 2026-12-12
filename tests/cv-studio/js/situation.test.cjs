/**
 * Test unitaire (jsdom) : situation matrimoniale — liste + saisie libre (« Autre (je précise) »).
 * Lancer :  NODE_PATH=<dossier node_modules contenant jsdom> node tests/cv-studio/js/situation.test.cjs
 *
 * Le code testé est le VRAI code de resources/views/user/cv-editor.php : on en découpe le balisage du champ et le script
 * (entre des repères stables). Les quelques balises PHP du balisage sont évaluées ici à la main (même logique que la vue).
 *
 * Ce qu'on vérifie : le <select> garde son identifiant ; sa propriété « value » renvoie la clé de la liste OU le texte saisi ;
 * l'écriture programmatique (import IA, annuler/refaire) d'un texte inconnu bascule sur « Autre » ; le texte est borné à 30
 * caractères ; un texte contenant du balisage reste du texte (jamais interprété).
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const view = fs.readFileSync(path.resolve(__dirname, '../../../resources/views/user/cv-editor.php'), 'utf8');
let ok = 0, ko = 0;
const t = (name, cond, extra) => { if (cond) { ok++; console.log('  ✔ ' + name); } else { ko++; console.log('  ✘ ' + name + (extra !== undefined ? '  → ' + JSON.stringify(extra) : '')); } };

function slice(from, to) {
  const i = view.indexOf(from);
  if (i < 0) throw new Error('repère introuvable : ' + from);
  const j = view.indexOf(to, i + from.length);
  if (j < 0) throw new Error('repère introuvable : ' + to);
  return view.slice(i, j);
}

/* ── Balisage réel du champ, balises PHP évaluées pour une valeur serveur donnée ── */
const KNOWN = ['celibataire', 'celibataire_sans_enfant', 'celibataire_avec_enfant', 'marie', 'divorce', 'veuf', 'concubinage', 'pacse'];
const rawMarkup = slice('<?php $__smKnown', '<div class="form-group"> <label class="form-label">Localisation</label>');
function markup(serverValue) {
  const custom = serverValue !== '' && !KNOWN.includes(serverValue);
  return rawMarkup
    .replace(/<\?php \$__smKnown[\s\S]*?\?>/, '')
    .replace(/<\?= \$pfSituationMatrimoniale==='(\w+)'\?'selected':'' \?>/g, (_, k) => (serverValue === k ? 'selected' : ''))
    .replace(/<\?= \$__smCustom\?'selected':'' \?>/g, custom ? 'selected' : '')
    .replace(/<\?= \$__smCustom\?'':'style="display:none"' \?>/g, custom ? '' : 'style="display:none"')
    .replace(/<\?= \$__smCustom \? \$pfSituationMatrimoniale : '' \?>/g, custom ? serverValue : '');
}
t('le balisage extrait ne contient plus aucune balise PHP après évaluation', !/<\?/.test(markup('marie')), markup('marie').match(/<\?[^>]*>/));

/* ── Script réel du champ ── */
const script = slice('/* ═══ Situation matrimoniale : liste + saisie libre', ' // Vérification des éléments DOM requis pour le payload');
t('le script extrait ne contient aucune balise PHP', !/<\?/.test(script));

function boot(serverValue) {
  const dom = new JSDOM('<!doctype html><body><form class="cv-form-col">' + markup(serverValue) + '</form></body>', { runScripts: 'outside-only', pretendToBeVisual: true });
  dom.window.eval(script);
  const d = dom.window.document;
  const sel = d.getElementById('inp-situation-matrimoniale'), txt = d.getElementById('inp-situation-matrimoniale-custom'), wrap = d.getElementById('smCustomWrap');
  return { dom, w: dom.window, d, sel, txt, wrap, visible: () => wrap.style.display !== 'none' };
}
const type = (e, v) => { e.value = v; e.dispatchEvent(new e.ownerDocument.defaultView.Event('input', { bubbles: true })); };

console.log('Structure');
{
  const a = boot('');
  t('le select garde son identifiant historique', !!a.sel && a.sel.tagName === 'SELECT');
  t('la liste a 8 choix + « Non précisé » + « Autre (je précise) » en dernier', a.sel.options.length === 10 && a.sel.options[9].textContent.trim() === 'Autre (je précise)' && a.sel.options[0].value === '');
  t('le champ libre est limité à 30 caractères (taille de la colonne en base)', a.txt.maxLength === 30);
  t('le champ libre est masqué au départ', !a.visible());
  t('le champ libre a une étiquette liée (accessibilité)', !!a.d.querySelector('label[for="inp-situation-matrimoniale-custom"]'));
  t('valeur vide → select.value === \'\'', a.sel.value === '');
}

console.log('Valeur du serveur : clé connue');
{
  const a = boot('marie');
  t('« marie » → sélectionné, champ libre masqué, value = marie', a.sel.value === 'marie' && !a.visible());
}

console.log('Valeur du serveur : texte libre déjà enregistré');
{
  const a = boot('Union libre');
  t('« Autre » est sélectionné et le champ libre est visible', a.sel.options[a.sel.selectedIndex].textContent.trim() === 'Autre (je précise)' && a.visible());
  t('le champ libre est prérempli', a.txt.value === 'Union libre');
  t('select.value renvoie le texte saisi (c\'est ce que lit l\'enregistrement)', a.sel.value === 'Union libre', a.sel.value);
}

console.log('Choix de l\'utilisateur');
{
  const a = boot('celibataire');
  a.sel.focus();
  a.w.HTMLSelectElement.prototype.__lookup = 1;
  // l'utilisateur choisit « Autre » dans la liste
  const nativeSet = Object.getOwnPropertyDescriptor(a.w.HTMLSelectElement.prototype, 'value').set;
  nativeSet.call(a.sel, '__autre');
  a.sel.dispatchEvent(new a.w.Event('change', { bubbles: true }));
  t('le champ libre apparaît', a.visible());
  t('le curseur est placé dans le champ libre', a.d.activeElement === a.txt);
  t('tant que rien n\'est écrit, value est vide (rien n\'est envoyé)', a.sel.value === '');
  type(a.txt, '  Séparé(e)   de corps ');
  t('le texte saisi est la valeur du champ (espaces nettoyés)', a.sel.value === 'Séparé(e) de corps', a.sel.value);
  nativeSet.call(a.sel, 'veuf');
  a.sel.dispatchEvent(new a.w.Event('change', { bubbles: true }));
  t('revenir à une clé de la liste masque le champ libre', !a.visible() && a.sel.value === 'veuf');
  nativeSet.call(a.sel, '__autre');
  a.sel.dispatchEvent(new a.w.Event('change', { bubbles: true }));
  t('le texte déjà saisi est conservé quand on repasse sur « Autre »', a.visible() && a.sel.value === 'Séparé(e) de corps', a.sel.value);
}

console.log('Écritures programmatiques (import IA, annuler/refaire, traduction)');
{
  const a = boot('');
  a.sel.value = 'pacse';
  t('une clé de la liste la sélectionne', a.sel.value === 'pacse' && !a.visible());
  a.sel.value = 'Marié, 2 enfants';
  t('un texte inconnu bascule sur « Autre » et remplit le champ libre', a.sel.value === 'Marié, 2 enfants' && a.visible() && a.txt.value === 'Marié, 2 enfants');
  a.sel.value = '';
  t('une valeur vide revient à « Non précisé » et masque le champ', a.sel.value === '' && !a.visible() && a.sel.selectedIndex === 0);
  a.sel.value = 'X'.repeat(80);
  t('un texte trop long est coupé à 30 caractères', a.sel.value.length === 30 && a.txt.value.length === 30, a.sel.value.length);
  a.sel.value = null;
  t('null est traité comme vide', a.sel.value === '' && !a.visible());
  a.sel.value = '__autre';
  t('la clé interne « __autre » n\'est jamais renvoyée comme valeur', a.sel.value === '' && a.visible(), a.sel.value);
  // aller-retour exact : ce que lit « collect() » est ce que « restore() » réécrit
  a.sel.value = 'Concubinage notarié';
  const saved = a.sel.value; a.sel.value = 'divorce'; a.sel.value = saved;
  t('annuler/refaire : aller-retour sans perte', a.sel.value === 'Concubinage notarié' && a.visible());
}

console.log('Sécurité : le balisage saisi reste du texte');
{
  const a = boot('');
  a.sel.value = '<img src=x onerror=alert(1)>';
  t('aucun élément n\'est créé dans la page', a.d.querySelectorAll('img').length === 0);
  t('le texte est dans le champ libre (coupé à 30), jamais interprété', a.txt.value === '<img src=x onerror=alert(1)>'.slice(0, 30));
  // Valeur serveur : la vue l'échappe (CvController::$h) avant de l'écrire dans l'attribut value du champ.
  const b = boot('&lt;b&gt;gras&lt;/b&gt;');
  t('valeur serveur échappée : le champ contient le texte, aucune balise <b> n\'est créée', b.d.querySelectorAll('b').length === 0 && b.txt.value === '<b>gras</b>', b.txt.value);
  t('et select.value renvoie ce texte brut (le serveur le nettoie, les modèles l\'échappent)', b.sel.value === '<b>gras</b>');
}

console.log('Import IA : le texte non reconnu devient une saisie libre');
t('l\'import affecte le texte lui-même quand aucune clé ne correspond', /smEl\.value = smKey \|\| String\(d\.situation_matrimoniale\)\.trim\(\)/.test(view));

console.log('\n' + ok + ' réussis, ' + ko + ' échoués');
process.exit(ko ? 1 : 0);
