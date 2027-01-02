/* Suggestions par métier et éléments manquants (D-133). */
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom');
let ok = 0, ko = 0; const t = (n, c) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + n); };
const lire = f => fs.readFileSync(path.join(__dirname, '../../../public/js/' + f), 'utf8'), w = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const win = new JSDOM(`<!doctype html><head><meta name="csrf-token" content="x"></head><body><input id="inp-title" value=""><input id="inp-email" value="a@b.c"><input id="inp-phone" value=""><input id="inp-location" value="Cotonou"><textarea id="inp-bio"></textarea>
    <div><div class="dynamic-section" id="competenceSect"></div></div></body>`, { runScripts: 'outside-only', url: 'http://localhost/', pretendToBeVisual: true }).window, d = win.document;
  const appels = [];
  win.Element.prototype.scrollIntoView = () => {};
  win.fetch = (u, o) => { appels.push([(o && o.method) || 'GET', String(u)]);
    const r = /suggest$/.test(u) ? { success: true, suggestions: ['Texte proposé'] } : (o && o.method === 'POST') ? { success: true, complet: true, competences: ['Semis', '<img src=x>'], logiciels: ['Excel'], interets: [] } : { success: true, complet: false, competences: [], logiciels: [], interets: [] };
    return Promise.resolve({ ok: true, json: () => Promise.resolve(r) }); };
  win.addDynItem = (k, v) => { const i = d.createElement('input'); i.className = 'comp-nom'; i.value = v.nom; d.getElementById('competenceSect').appendChild(i); };
  win.eval(lire('ph-remplir.js')); win.eval(lire('ph-suggestions.js'));
  const titre = d.getElementById('inp-title');
  titre.value = 'Pépiniériste'; titre.dispatchEvent(new win.Event('input', { bubbles: true })); await w(800);
  t('pendant la frappe : lecture simple, jamais l’IA', appels.length === 1 && appels[0][0] === 'GET');
  titre.dispatchEvent(new win.Event('change', { bubbles: true })); await w(40);
  t('titre terminé, métier inconnu : une demande à l’IA', appels.filter(a => a[0] === 'POST').length === 1);
  const z = d.getElementById('phsug-competences');
  t('puces affichées comme du texte, jamais comme du HTML', z.querySelectorAll('button').length === 3 && !z.querySelector('img'));
  z.querySelector('button').click();
  t('un appui ajoute le mot et retire la puce', d.querySelector('.comp-nom').value === 'Semis' && z.querySelectorAll('button').length === 2);
  d.getElementById('competenceSect').textContent = '';
  const p = win.PHSuggestions.manquants(); await w(20);
  const f = d.querySelector('.phr');
  t('fenêtre : présentation et compétences proposées, téléphone à écrire soi-même', f.querySelectorAll('input').length === 2 && /téléphone/.test(f.textContent) && !/e-mail/.test(f.textContent));
  f.querySelector('.phr-oui').click(); await p;
  t('« Remplir pour moi » : champs remplis', d.getElementById('inp-bio').value === 'Texte proposé' && d.querySelectorAll('.comp-nom').length === 3);
  d.getElementById('competenceSect').textContent = '';
  const q = win.PHSuggestions.manquants(); await w(20); d.querySelector('.phr-non').click(); await q;
  t('« Ignorer » : rien n’est ajouté', d.querySelectorAll('.comp-nom').length === 0);
  console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
