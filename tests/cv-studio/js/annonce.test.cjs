'use strict';
/* Lecture automatique d'une annonce collée (D-089) : ce qui est tapé à la main n'est jamais remplacé. */
const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');
let bons = 0, mauvais = 0;
const ok = (c, m) => { if (c) { bons++; console.log('  ✔ ' + m); } else { mauvais++; console.log('  ✘ ' + m); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
const w = new JSDOM('<!doctype html><body><form id="f"><textarea id="x"></textarea><input name="poste"><input name="ville"><input name="employeur"><select name="type_contrat"><option value="">?</option><option>CDI</option></select><input type="checkbox" name="teletravail"></form></body>',
  { url: 'https://site.test/', runScripts: 'outside-only' }).window;
w.eval(fs.readFileSync(path.join(__dirname, '../../../public/js/ph-annonce.js'), 'utf8'));
const f = w.document.getElementById('f'), x = w.document.getElementById('x'), e = f.elements;
const taper = (c, v) => { c.value = v; const ev = new w.Event('input', { bubbles: true }); c.dispatchEvent(ev); };

(async () => {
  let rep = { champs: { poste: 'Comptable', ville: 'Bamako', employeur: 'Sahel', type_contrat: 'CDI', teletravail: true } }, demandes = [], fini = null;
  const A = w.phAnnonce({ texte: x, champ: (n) => e[n] || null, lire: (t, c) => { demandes.push([t, c]); return Promise.resolve(rep); }, fini: (r, l) => { fini = l; } });
  taper(x, 'court'); await attendre(700);
  ok(demandes.length === 0, 'texte trop court : aucune demande');
  e.ville.value = 'Kayes'; e.ville.dataset.main = '1';
  taper(x, 'Recrute comptable CDI à Bamako'); await attendre(700);
  ok(e.poste.value === 'Comptable' && e.type_contrat.value === 'CDI' && e.teletravail.checked, 'champs remplis d’après l’annonce');
  ok(e.ville.value === 'Kayes' && demandes[0][1].ville === 'Kayes', 'valeur saisie à la main gardée et transmise');
  ok(e.poste.classList.contains('lu') && fini.indexOf('poste') >= 0 && fini.indexOf('ville') < 0, 'champs lus signalés');
  taper(x, 'Recrute comptable CDI à Bamako'); await attendre(700);
  ok(demandes.length === 1, 'même texte : pas de seconde demande');
  rep = { champs: { poste: 'Infirmier', ville: '', employeur: '', type_contrat: '', teletravail: false } };
  taper(x, 'Autre annonce, un infirmier demandé'); await attendre(700);
  ok(e.poste.value === 'Infirmier' && e.employeur.value === '' && !e.teletravail.checked, 'nouvelle annonce : rien ne reste de l’ancienne');
  A.oublier();
  ok(!e.ville.dataset.main && !e.poste.classList.contains('lu'), 'remise à zéro');
  console.log(`\nRÉSULTAT : ${bons} réussis, ${mauvais} échoués`);
  process.exit(mauvais ? 1 : 0);
})();
