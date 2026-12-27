'use strict';
/* De l'aperçu du portfolio au champ du formulaire (D-093). */
const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');
let bons = 0, mauvais = 0;
const ok = (c, m) => { if (c) { bons++; console.log('  ✔ ' + m); } else { mauvais++; console.log('  ✘ ' + m); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
const service = (n, d) => `<div class="dyn-item"><input value="${n}"><textarea>${d}</textarea></div>`;
const w = new JSDOM(`<!doctype html><body><div class="dash-grid"><div>
  <div class="pf-block"><input id="inp-firstname" value="Mariam"><input id="inp-ville" value="Bamako, Mali"><input type="number" id="inp-years" value="10"><textarea id="inp-bio">Je crée des tenues.</textarea></div>
  <div class="pf-block"><input id="st-t-services" value=""><div id="serviceSect2">${service('Couture', 'Robes de fête')}${service('Couture', 'Tenues de travail')}</div></div>
</div></div></body>`, { url: 'https://site.test/utilisateur/portfolio', runScripts: 'outside-only' }).window;
w.Element.prototype.scrollIntoView = () => {};
w.eval(fs.readFileSync(path.join(__dirname, '../../../public/js/portfolio-apercu-clic.js'), 'utf8'));
const vue = new JSDOM(`<!doctype html><body><section id="hero"><h1 id="t">Mariam</h1><p id="v">Bamako, Mali</p><b id="n">+10</b></section>
  <section id="services"><h2 id="h">Mes services</h2><article><h3>Couture</h3><p>Robes de fête</p></article><article><h3 id="c2">Couture</h3><p id="d2">Tenues de travail</p></article></section>
  <footer><p id="p">Une phrase écrite par le modèle</p><p id="pv">Bamako, Mali</p></footer></body>`, { pretendToBeVisual: true }).window;
const d = vue.document, $ = (i) => d.getElementById(i), T = w.PHPfClic.trouver, S = w.document.querySelectorAll('#serviceSect2 .dyn-item');
vue.Range.prototype.getClientRects = () => [{ left: 0, right: 50, top: 0, bottom: 20 }];

(async () => {
  ok(T($('t')).id === 'inp-firstname' && T($('v')).id === 'inp-ville', 'prénom et ville : champ exact');
  ok(T($('n')).id === 'inp-years', 'nombre « +10 » : années d’expérience');
  ok(T($('c2')) === S[1].querySelector('input') && T($('d2')) === S[1].querySelector('textarea'), 'deux services du même nom : le bon, d’après le reste de la carte');
  ok(T($('h')) === S[0].querySelector('input'), 'titre de section : premier champ de la section');
  ok(T($('p')) === null && T($('pv')).id === 'inp-ville', 'pied de page : seulement une valeur exacte');
  let mobile = false, ferme = 0;
  w.PHPfClic.lier(d, { mobile: () => mobile, fermer: () => { ferme++; } });
  const clic = (n) => n.dispatchEvent(new vue.MouseEvent('click', { bubbles: true, cancelable: true, clientX: 5, clientY: 5 }));
  clic($('v'));
  ok(w.document.activeElement.id === 'inp-ville', 'ordinateur : un clic place le curseur dans le champ');
  mobile = true; clic($('t'));
  ok($('phVise') && w.document.activeElement.id === 'inp-ville', 'téléphone : l’appui propose « Modifier » sans quitter l’aperçu');
  clic($('phVise')); await attendre(400);
  ok(ferme === 1 && w.document.activeElement.id === 'inp-firstname', '« Modifier » : retour au formulaire sur le bon champ');
  clic($('p'));
  ok(!$('phVise') || !$('phVise').isConnected, 'texte du modèle : pas de bouton');
  console.log(`\nRÉSULTAT : ${bons} réussis, ${mauvais} échoués`);
  process.exit(mauvais ? 1 : 0);
})();
