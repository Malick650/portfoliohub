// Visites guidées (public/js/ph-visite.js, D-084) : étapes de la page, éléments absents sautés, clavier, mémoire des refus.
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const code = fs.readFileSync(path.join(__dirname, '../../../public/js/ph-visite.js'), 'utf8');
let bons = 0, mauvais = 0;
const ok = (c, m) => { if (c) { bons++; } else { mauvais++; console.log('  ✘ ' + m); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
function page(url, html) {
  const d = new JSDOM('<!DOCTYPE html><head></head><body>' + html + '</body>', { url: 'https://exemple.test' + url, runScripts: 'outside-only', pretendToBeVisual: true });
  const w = d.window;
  w.Element.prototype.getClientRects = function () { return this.closest('[hidden]') ? [] : [1]; };
  w.Element.prototype.getBoundingClientRect = function () { return { left: 50, top: 100, right: 150, bottom: 140, width: 100, height: 40 }; };
  w.Element.prototype.scrollIntoView = function () {};
  w.eval(code);
  return w;
}
const touche = (w, key) => w.document.activeElement.dispatchEvent(new w.KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }));
(async () => {
  const boutons = '<button id="aide" data-ph-visite>Visite</button>';
  let w = page('/utilisateur/cv', boutons + '<section class="cvl"><a class="phb phb--primary" href="#">Nouveau CV</a><input class="cvl-search-input"></section><nav class="phs-bar"></nav>');
  let doc = w.document;
  doc.getElementById('aide').focus(); doc.getElementById('aide').click(); await attendre(320);
  ok(doc.querySelector('.phv [role="dialog"]'), 'le bouton ouvre la visite');
  ok(doc.querySelector('.phv-n').textContent === '1 sur 2', 'liste vide : recherche et options de document sautées');
  ok(/Commencez ici/.test(doc.querySelector('.phv p').textContent), 'liste vide : texte pour débuter');
  touche(w, 'ArrowRight'); ok(doc.querySelector('.phv-n').textContent === '2 sur 2' && doc.querySelector('.phv-ok').textContent === 'Terminer', 'flèche droite : étape suivante');
  touche(w, 'ArrowLeft'); ok(doc.querySelector('.phv-n').textContent === '1 sur 2', 'flèche gauche : étape précédente');
  touche(w, 'Escape'); ok(!doc.querySelector('.phv') && doc.activeElement.id === 'aide', 'Échap ferme et rend le focus');

  w = page('/utilisateur/cv', '<section class="cvl"><a class="phb phb--primary" href="#">Nouveau CV</a><input class="cvl-search-input"><button aria-label="Plus d’actions pour A">⋯</button></section>');
  w.phVisite.lancer(); doc = w.document;
  ok(doc.querySelector('.phv-n').textContent === '1 sur 3' && /Ajoutez-en un autre/.test(doc.querySelector('.phv p').textContent), 'liste remplie : autres étapes, autre texte');
  doc.querySelector('.cvl-search-input').remove(); doc.querySelector('.phv-ok').click();
  ok(doc.querySelector('.phv h2').textContent === 'Tout faire depuis la liste', 'élément disparu pendant la visite : étape sautée');

  w = page('/utilisateur/paiement', boutons); ok(!w.document.querySelector('[data-ph-visite]'), 'page sans visite : entrée retirée du menu');

  w = page('/utilisateur/stats', '<div id="presetBtns"></div>'); await attendre(2700); doc = w.document;
  ok(doc.querySelector('.phv-p'), 'première venue : visite proposée');
  doc.querySelectorAll('.phv-p button')[1].click();
  ok(!doc.querySelector('.phv-p') && /non/.test(w.localStorage.getItem('ph_visites')), 'refus retenu');
  console.log(`${bons} réussis, ${mauvais} échoués`);
  process.exit(mauvais ? 1 : 0);
})();
