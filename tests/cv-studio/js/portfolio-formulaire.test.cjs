/**
 * Éditeur de portfolio : présentation du formulaire (public/js/portfolio-editor-formulaire.js, D-065) ;
 * accueil sur téléphone : cartes qui glissent (public/js/accueil-anim.js, D-066).
 * Lancer : node tests/cv-studio/js/portfolio-formulaire.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const lire = (f) => fs.readFileSync(path.resolve(__dirname, '../../../', f), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
const carte = (n, v) => `<div class="dyn-item"><div class="dyn-item-header"><button class="dyn-drag-handle"></button><button class="dyn-move-btn" title="Monter"></button><button class="dyn-move-btn" title="Descendre"></button><div class="dyn-item-title">Point fort ${n}</div><div class="dyn-item-actions"><button class="btn-dyn-remove" onclick="1"></button></div></div><div class="form-group"><label class="form-label">Titre <span style="x">— ce que le client reçoit</span></label><input type="text" value="${v}"></div><div class="form-group"><label class="form-label">Texte <span style="x">— facultatif, mais recommandé</span></label><textarea></textarea></div></div>`;

(async () => {
  const w = new JSDOM(`<body class="pf-editor-mode"><div class="panel"><div class="pfs-sec"><div class="section-block-title pfs-title">Infos</div><div class="pfp"></div><div class="form-row"><input id="inp-firstname"></div><div class="form-group"><input id="inp-title"></div></div>
    <div class="pf-block"><div class="section-block-title pfs-title">Pourquoi<span class="pfs-tools"><button class="pfs-fold" aria-expanded="true"></button></span></div><div class="dynamic-section" id="l">${carte(1, 'A')}${carte(2, 'B')}</div></div></div></body>`, { runScripts: 'outside-only', pretendToBeVisual: true }).window;
  const d = w.document, pli = d.querySelector('.pfs-fold');
  pli.addEventListener('click', () => pli.setAttribute('aria-expanded', pli.getAttribute('aria-expanded') === 'true' ? 'false' : 'true'));
  const avant = [...d.querySelectorAll('#l input,#l textarea')];
  w.eval(lire('public/js/portfolio-editor-formulaire.js')); await attendre(120);
  const it = () => [...d.querySelectorAll('.dyn-item')], ordre = () => [...it()[0].querySelector('.pff-outils').children].map((b) => b.getAttribute('aria-label'));
  t('champs et ordre des champs inchangés (l\'enregistrement s\'appuie dessus)', [...d.querySelectorAll('#l input,#l textarea')].every((e, i) => e === avant[i]) && avant.length === 4);
  t('boutons à droite : monter, descendre, supprimer, replier', ordre().join() === 'Monter,Descendre,Supprimer,Replier');
  t('le premier ne monte pas, le dernier ne descend pas', it()[0].querySelector('.dyn-move-btn').disabled && it()[1].querySelectorAll('.dyn-move-btn')[1].disabled && !it()[1].querySelector('.dyn-move-btn').disabled);
  t('le nom saisi apparaît dans l\'en-tête', it()[1].querySelector('.pff-nom').textContent === 'B');
  t('explication placée sous le champ, « facultatif » gardé à côté du libellé', it()[0].querySelector('.form-group').lastElementChild.className === 'pff-aide' && it()[0].querySelector('.pff-mention').textContent === 'facultatif');
  t('section de liste repliée au départ, avec le nombre d\'éléments', pli.getAttribute('aria-expanded') === 'false' && d.querySelector('.pff-liste .pfs-tools').getAttribute('data-n') === '2');
  d.querySelector('.pff-liste').click(); t('un clic sur le titre déplie la section', pli.getAttribute('aria-expanded') === 'true');
  it()[0].querySelector('.pff-pli').click(); t('un élément se replie', it()[0].classList.contains('pff-replie'));
  d.getElementById('l').insertAdjacentHTML('beforeend', carte(3, 'C')); await attendre(80);
  t('élément ajouté ensuite : équipé et compté', !!it()[2].querySelector('.pff-pli') && d.querySelector('.pff-liste .pfs-tools').getAttribute('data-n') === '3' && !it()[1].querySelectorAll('.dyn-move-btn')[1].disabled);

  // Accueil : téléphone
  const a = new JSDOM('<body><div class="mq-scene"><div class="mq-fixe"><div class="mq-pile">' + '<article class="mq-f"></article>'.repeat(3) + '</div></div></div></body>', { runScripts: 'outside-only' }).window;
  a.matchMedia = (q) => ({ matches: q.includes('max-width: 760px') }); a.IntersectionObserver = class { observe() {} unobserve() {} };
  a.eval(lire('public/js/accueil-anim.js')); a.document.dispatchEvent(new a.Event('DOMContentLoaded'));
  const C = a.PHAccueilAnim.centre;
  t('cartes : la première au départ, la dernière à la fin, jamais en arrière', C(0, 3) === 0 && C(1, 3) === 2 && [...Array(50).keys()].every((i) => C((i + 1) / 50, 3) >= C(i / 50, 3)));
  t('cartes : un temps d\'arrêt sur chacune', C(0.05, 3) === 0 && C(0.45, 3) === 1 && C(0.9, 3) === 2);
  t('téléphone : scène fixée, un repère par carte', !!a.document.querySelector('.est-glisse') && a.document.querySelectorAll('.mq-points i').length === 3);
  console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
