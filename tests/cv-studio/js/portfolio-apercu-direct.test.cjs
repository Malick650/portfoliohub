/**
 * Éditeur de portfolio : changement de modèle immédiat dans l'aperçu en direct (public/js/portfolio-editor-studio.js, D-119).
 * Lancer : node tests/cv-studio/js/portfolio-apercu-direct.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const lire = (f) => fs.readFileSync(path.resolve(__dirname, '../../../', f), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
const modele = (id, slug, cls) => `<div class="template-item ${cls || ''}" id="tpl-btn-${id}" data-tpl='{"id":${id},"slug":"${slug}","name":"${slug}"}'><div class="tpl-item-name">${slug}</div></div>`;

(async () => {
  const w = new JSDOM(`<body class="pf-editor-mode"><div class="dash-grid"><div><input id="selectedTemplateId" value="1"><div id="templateGrid">${modele(1, 'mack', 'selected')}${modele(2, 'solo')}${modele(3, 'nova', 'locked')}</div></div><div class="preview-panel"></div></div></body>`,
    { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://exemple.test/' }).window, d = w.document;
  w.matchMedia = (q) => ({ matches: q.includes('min-width:1100px') });
  w.Element.prototype.scrollIntoView = () => {};
  const charge = () => d.querySelectorAll('.pfs-stage iframe').forEach((f) => { if (f.onload) { f.onload(); } });   // jsdom n'ouvre pas srcdoc
  const demandes = []; let saisie = { nom: 'Awa', photo_data: 'data:image/png;base64,AAAA' };
  w.collectLivePreviewData = () => saisie;
  w.fetch = (u, o) => { demandes.push([String(u).match(/template\/(\w+)/)[1], JSON.parse(new w.URLSearchParams(o.body.toString()).get('form_data'))]); return Promise.resolve({ ok: true, headers: { get: () => 'uploads/tmp_preview/1/live_photo.png?t=1' }, text: () => Promise.resolve('<html><head><link href="/css/ph-x.css?v=1"></head><body>site</body></html>') }); };
  w.eval(lire('public/js/portfolio-editor-studio.js')); if (d.readyState !== 'complete') { d.dispatchEvent(new w.Event('DOMContentLoaded')); }
  await attendre(900); charge(); await attendre(60);
  t('ouverture : seul le modèle choisi est demandé', demandes.map((x) => x[0]).join() === 'mack');
  t('feuille du modèle demandée d\'avance', !!d.querySelector('link[rel=prefetch][href="/css/ph-x.css?v=1"]'));
  d.querySelector('.pfs-models-btn').click(); await attendre(60);
  t('liste ouverte : l\'autre modèle se prépare, jamais celui qui est verrouillé', demandes.map((x) => x[0]).join() === 'mack,solo');
  t('photo pas encore enregistrée : envoyée une seule fois', demandes[0][1].photo_data.startsWith('data:') && demandes[1][1].photo_data.startsWith('uploads/tmp_preview/1/'));
  d.querySelectorAll('.pfs-models-list .template-item')[1].click(); await attendre(120); charge(); await attendre(60);
  t('modèle choisi : aucune nouvelle demande au serveur', demandes.length === 2 && d.getElementById('selectedTemplateId').value === '2');
  saisie = { nom: 'Awa B', photo_data: saisie.photo_data }; d.querySelector('.dash-grid>div').dispatchEvent(new w.Event('change')); await attendre(700);
  t('saisie modifiée : rendu refait avec les nouveaux textes', demandes.length === 3 && demandes[2][0] === 'solo' && demandes[2][1].nom === 'Awa B');
  console.log(`\n${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
