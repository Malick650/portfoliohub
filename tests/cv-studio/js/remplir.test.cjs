'use strict';
/* Import dans un formulaire déjà rempli (D-092) : garder, ajouter à la suite ou remplacer, sans jamais effacer ce que le document ne dit pas. */
const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');
let bons = 0, mauvais = 0;
const ok = (c, m) => { if (c) { bons++; console.log('  ✔ ' + m); } else { mauvais++; console.log('  ✘ ' + m); } };
const code = fs.readFileSync(path.join(__dirname, '../../../public/js/ph-remplir.js'), 'utf8');

(async () => {
  const w = new JSDOM('<!doctype html><body><button id="b">x</button></body>', { url: 'https://site.test/utilisateur/cv', runScripts: 'outside-only' }).window;
  w.eval(code);
  const R = w.PHRemplir;
  const avant = { prenom: 'Awa', email: '', telephone: '01', profil_resume: 'Comptable rigoureuse.', langues: [], competences: [{ nom: 'Excel' }], experiences: [{ poste: 'Comptable', entreprise: 'Distrib' }], cv_id: 7, section_config: { a: 1 } };
  const lu = { prenom: 'Mariam', email: 'm@x.test', telephone: '', profil_resume: 'Dix ans de cabinet.', langues: [{ langue: 'Français' }], competences: [{ nom: 'EXCEL' }, { nom: 'Sage' }], experiences: [{ poste: 'Comptable', entreprise: 'Horizon' }], cv_id: 9, section_config: {} };
  const g = R.fusion(avant, lu, 'vides'), a = R.fusion(avant, lu, 'ajouter'), r = R.fusion(avant, lu, 'remplacer');
  ok(g.prenom === 'Awa' && g.email === 'm@x.test' && g.langues.length === 1 && g.competences.length === 1 && g.profil_resume === avant.profil_resume, 'garder : seuls les champs vides sont complétés');
  ok(a.prenom === 'Awa' && a.profil_resume === 'Comptable rigoureuse.\nDix ans de cabinet.' && a.competences.map((x) => x.nom).join() === 'Excel,Sage' && a.experiences.length === 2, 'ajouter : textes et listes à la suite, sans doublon');
  ok(r.prenom === 'Mariam' && r.telephone === '01' && r.competences.length === 2 && r.experiences[0].entreprise === 'Horizon', 'remplacer : ce que le document ne dit pas reste');
  ok(r.cv_id === 7 && r.section_config.a === 1, 'identifiant et réglages du CV jamais touchés');
  ok(R.fusion(a, lu, 'ajouter').profil_resume === a.profil_resume && R.fusion(a, lu, 'ajouter').competences.length === 2, 'même document importé deux fois : rien en double');
  ok(R.conflits({ prenom: '', competences: [] }, lu).length === 0 && R.conflits(lu, lu).length === 0, 'formulaire vide ou identique : pas de question');
  ok(R.conflits(avant, lu).join() === 'prénom,profil,compétences,expériences', 'rubriques concernées nommées');
  ok(await R.choisir([]) === 'remplacer' && !w.document.querySelector('.phr-ov'), 'rien à perdre : aucune fenêtre');
  w.document.getElementById('b').focus();
  let p = R.choisir(['nom']);
  ok(w.document.querySelectorAll('.phr button').length === 4 && w.document.activeElement.dataset.mode === 'vides', 'fenêtre : trois choix et Annuler, le choix sans risque en premier');
  w.document.querySelector('[data-mode=ajouter]').click();
  ok(await p === 'ajouter' && !w.document.querySelector('.phr-ov') && w.document.activeElement.id === 'b', 'choix rendu, fenêtre fermée, retour au bouton');
  p = R.choisir(['nom'], { ajouter: false });
  ok(!w.document.querySelector('[data-mode=ajouter]'), 'lettre : pas de « à la suite » pour des coordonnées');
  w.document.dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
  ok(await p === null, 'Échap : rien ne change');
  console.log(`\nRÉSULTAT : ${bons} réussis, ${mauvais} échoués`);
  process.exit(mauvais ? 1 : 0);
})();
