/**
 * Tests unitaires (jsdom) D-060 : champs qui s'agrandissent (public/js/ph-champ-auto.js), volet « Détail de la transaction »
 * (public/js/ph-tx-volet.js) et boutons verrouillés pendant leur action (fin de app/Support/Legacy/ph_live.js).
 * Lancer : node tests/cv-studio/js/d060.test.cjs   (ou .\tools\dev\tests.ps1 -Js -Filtre d060)
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const lire = (f) => fs.readFileSync(path.resolve(__dirname, '../../../', f), 'utf8');
let ok = 0, ko = 0;
const t = (name, cond) => { if (cond) { ok++; console.log('  ✔ ' + name); } else { ko++; console.log('  ✘ ' + name); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));

(async () => {
  // ── 1) Champs qui s'agrandissent ──
  {
    const dom = new JSDOM(`<body><form>
      <input type="text" class="form-input" id="titre" name="titre" value="Cheffe de projet" placeholder="Titre">
      <input type="text" class="form-input" id="email" name="email" value="a@b.c">
      <input type="text" class="form-input" id="date_debut" value="2024">
      <input type="text" class="cvs-input" data-champ-fixe id="fixe" value="x">
      <textarea class="form-textarea" id="zone">Bonjour</textarea>
      <div id="liste"></div></form></body>`, { runScripts: 'outside-only', pretendToBeVisual: true });
    const w = dom.window, d = w.document;
    w.ResizeObserver = class { observe() {} disconnect() {} };
    w.eval(lire('public/js/ph-champ-auto.js'));
    await attendre(20);
    const titre = d.getElementById('titre'), ta = titre.nextElementSibling;
    t('un champ d\'une ligne est doublé d\'une zone qui s\'agrandit', ta && ta.tagName === 'TEXTAREA' && ta.classList.contains('ph-champ-auto') && ta.value === 'Cheffe de projet');
    t('le champ d\'origine reste dans le formulaire (même nom), caché aux lecteurs d\'écran', titre.name === 'titre' && titre.getAttribute('aria-hidden') === 'true' && titre.tabIndex === -1);
    t('le texte d\'aide est repris', ta.getAttribute('placeholder') === 'Titre');
    t('e-mail, date et champ marqué fixe : jamais transformés', ['email', 'date_debut', 'fixe'].every((id) => { const n = d.getElementById(id).nextElementSibling; return !n || !n.classList.contains('ph-champ-auto'); }));
    let recu = 0; titre.addEventListener('input', () => recu++);
    ta.value = 'Cheffe de projet\ndigital'; ta.dispatchEvent(new w.Event('input', { bubbles: true }));
    t('saisie : recopiée dans le champ d\'origine, retour à la ligne remplacé par une espace, événement transmis', titre.value === 'Cheffe de projet digital' && recu === 1);
    const e = new w.KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }); ta.dispatchEvent(e);
    t('Entrée ne crée pas de ligne', e.defaultPrevented);
    titre.value = 'Valeur posée par un script';
    t('valeur posée par un script : affichée dans la zone', ta.value === 'Valeur posée par un script');
    const nouveau = d.createElement('input'); nouveau.type = 'text'; nouveau.className = 'form-input'; nouveau.id = 'poste2';
    d.getElementById('liste').appendChild(nouveau);
    await attendre(30);
    t('champ ajouté plus tard (nouvelle expérience) : pris en charge', nouveau.nextElementSibling && nouveau.nextElementSibling.classList.contains('ph-champ-auto'));
    nouveau.remove(); await attendre(30);
    t('champ retiré : sa zone disparaît aussi', !d.querySelector('#liste .ph-champ-auto'));
  }

  // ── 2) Volet « Détail de la transaction » ──
  {
    const dom = new JSDOM(`<body><table><tr data-tx-idx="0" tabindex="0"><td id="c">3 125 XOF</td><td><button id="b">Autre</button></td></tr></table></body>`, { runScripts: 'outside-only', pretendToBeVisual: true });
    const w = dom.window, d = w.document;
    w.eval(lire('public/js/ph-tx-volet.js'));
    const volet = { titre: 'Abonnement · Pro', montant: '3 125 XOF', sous_montant: 'dont 125 XOF de frais', statut: 'Réussi', ton: 'ok', copier: 'py_1',
      sections: [{ titre: 'Moyen de paiement', lignes: [['Moyen', 'MTN MoMo Benin', false], ['Numéro', '+229 97123480', true], ['Référence', '<img src=x onerror=alert(1)>', true]] }] };
    w.PHTxVolet.brancher((i) => (i === '0' ? volet : null));
    d.getElementById('c').dispatchEvent(new w.MouseEvent('click', { bubbles: true }));
    const ov = d.querySelector('.txv-ov');
    t('clic sur la ligne : le volet s\'ouvre', ov && !ov.hidden && ov.classList.contains('open'));
    t('titre, montant, statut et numéro complet affichés', d.getElementById('txvT').textContent === 'Abonnement · Pro' && d.querySelector('.txv-montant').textContent === '3 125 XOF'
      && d.querySelector('.txv-statut.ok').textContent === 'Réussi' && d.querySelector('.txv-b').textContent.includes('+229 97123480'));
    t('donnée piégée affichée en texte, jamais interprétée', !d.querySelector('.txv-b img') && d.querySelector('.txv-b').textContent.includes('<img src=x'));
    t('fenêtre accessible (dialog, aria-modal)', d.querySelector('.txv-dr').getAttribute('role') === 'dialog' && d.querySelector('.txv-dr').getAttribute('aria-modal') === 'true');
    d.dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
    await attendre(200);
    t('Échap ferme le volet', ov.hidden);
    d.getElementById('b').dispatchEvent(new w.MouseEvent('click', { bubbles: true }));
    t('clic sur un bouton de la ligne : n\'ouvre pas le volet', ov.hidden);
    d.querySelector('tr').dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
    t('Entrée sur la ligne : ouvre le volet (clavier)', !ov.hidden);
  }

  // ── 3) Boutons verrouillés pendant leur action ──
  {
    const live = lire('app/Support/Legacy/ph_live.js');
    const verrou = live.slice(live.indexOf('/* ───────── D-060 : boutons verrouillés'));
    const dom = new JSDOM(`<body><button id="enr">Enregistrer</button><button id="onglet" class="tab">Onglet</button><button id="undo" title="Annuler">↶</button>
      <div data-ph-libre><button id="libre">Libre</button></div></body>`, { runScripts: 'outside-only', pretendToBeVisual: true });
    const w = dom.window, d = w.document;
    let fin = null, envois = 0;
    w.fetch = () => { envois++; return new Promise((r) => { fin = r; }); };
    w.eval(verrou);
    const enr = d.getElementById('enr');
    let actions = 0;
    enr.addEventListener('click', () => { actions++; w.fetch('/api/x', { method: 'POST' }); });
    enr.click(); enr.click(); enr.click();
    t('3 clics rapides : une seule action, un seul envoi', actions === 1 && envois === 1);
    t('bouton marqué occupé pendant l\'envoi', enr.getAttribute('data-ph-occupe') === '1' && enr.getAttribute('aria-busy') === 'true');
    fin({ ok: true }); await attendre(300);
    t('réponse reçue : le bouton redevient cliquable', !enr.hasAttribute('data-ph-occupe'));
    enr.click();
    t('clic suivant : nouvelle action', actions === 2);
    fin({ ok: true }); await attendre(300);
    let n = 0; const onglet = d.getElementById('onglet'); onglet.addEventListener('click', () => { n++; w.fetch('/page'); });
    onglet.click(); onglet.click();
    t('lecture seule (GET) : jamais verrouillé', n === 2 && !onglet.hasAttribute('data-ph-occupe'));
    let u = 0; const undo = d.getElementById('undo'); undo.addEventListener('click', () => { u++; w.fetch('/api/save', { method: 'POST' }); });
    undo.click(); undo.click();
    t('annuler / rétablir : jamais verrouillé', u === 2);
    let l = 0; const libre = d.getElementById('libre'); libre.addEventListener('click', () => { l++; w.fetch('/api/y', { method: 'POST' }); });
    libre.click(); libre.click();
    t('exclusion data-ph-libre respectée', l === 2);
    const b2 = d.createElement('button'); d.body.appendChild(b2);
    b2.addEventListener('click', () => { setTimeout(() => w.fetch('/api/z', { method: 'POST' }), 1000); });
    b2.click(); await attendre(1100);
    t('écriture lancée longtemps après le clic : le bouton n\'est pas tenu pour responsable', !b2.hasAttribute('data-ph-occupe'));
  }

  console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`);
  process.exit(ko ? 1 : 0);
})();
