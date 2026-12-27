'use strict';
/* Modèle Mack « cinéma » (D-115) : le contenu reste lisible et revient à l'identique ; rien ne démarre quand la personne ne veut pas d'animations. */
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom');
const lire = (f) => fs.readFileSync(path.join(__dirname, '../../../public', f), 'utf8');
let bons = 0, mauvais = 0;
const ok = (c, m) => { if (c) { bons++; console.log('  ✔ ' + m); } else { mauvais++; console.log('  ✘ ' + m); } };
const PAGE = (attr) => `<!doctype html><html${attr} class="mk-cine"><body><div class="mk-hero-piste"><section class="mk-hero" id="hero"><div class="mk-hero-grid"></div><div class="mk-hero-content"><h1 class="mk-hero-name">AWA <span class="line2">KOUASSI</span></h1></div><div class="mk-hero-img-frame"></div></section></div>
<section class="mk-section" id="about"><div class="mk-inner"><h2 class="mk-sec-title">Qui <span>suis-je ?</span></h2><p class="mk-about-bio">Je crée des sites clairs.<br>À Cotonou.</p></div></section>
<section class="mk-section" id="why"><div class="mk-inner"><div class="mk-why-grid"><div class="mk-why-card">Rapide</div><div class="mk-why-card">Sérieux</div></div></div></section>
<section class="mk-section" id="faq"><div class="mk-inner"><div class="mk-faq-list"><div class="mk-faq-item">Délai ?</div></div></div></section>
<footer class="mk-footer"><div class="mk-footer-cta"><div class="mk-inner"><div class="mk-footer-cta-title">Prêt à<br>démarrer ?</div></div></div></footer></body></html>`;
function ouvrir(attr, calme) {
  const dom = new JSDOM(PAGE(attr), { runScripts: 'outside-only', pretendToBeVisual: true }), w = dom.window;
  w.matchMedia = (q) => ({ matches: calme && /reduced-motion/.test(q), addEventListener() {} });
  w.scrollTo = () => {}; w.Element.prototype.animate = () => ({});
  const cx = new Proxy({}, { get: (o, k) => (k in o ? o[k] : () => {}), set: (o, k, v) => { o[k] = v; return true; } });
  w.HTMLCanvasElement.prototype.getContext = (t) => (t === '2d' ? cx : null);
  const avant = w.document.body.innerHTML, texte = w.document.body.textContent.replace(/\s+/g, ' ');
  w.eval(lire('js/ph-mack-phenix.js')); w.eval(lire('js/ph-mack.js'));
  return { w, d: w.document, avant, texte };
}
(async () => {
  let p = ouvrir('', false);
  ok(p.d.documentElement.classList.contains('mk-pret') && p.d.querySelectorAll('h1 .mkc').length === 10, 'sans carte graphique (WebGL refusé) : les animations démarrent quand même');
  ok(p.d.body.textContent.replace(/\s+/g, ' ') === p.texte, 'aucun mot perdu ni ajouté');
  ok(p.d.querySelector('h1').getAttribute('aria-label') === 'AWA KOUASSI', 'titre découpé : lu en entier par les lecteurs d’écran');
  p.d.querySelector('.mk-about-bio').textContent = 'Nouvelle présentation';
  p.d.dispatchEvent(new p.w.CustomEvent('ph:livepatched'));
  ok(p.d.querySelector('.mk-about-bio').textContent === 'Nouvelle présentation' && p.d.querySelectorAll('.mk-tunnel').length === 1, 'texte modifié en direct : repris, sans décor en double');
  p.w.phMack.arreter();
  ok(!p.d.querySelector('.mkw,.mkm,.mk-tunnel,canvas,.mk-mv') && !p.d.documentElement.classList.contains('mk-cine'), 'arrêt (impression) : tout le décor est retiré');
  ok([...p.d.querySelectorAll('[style]')].every((e) => !e.style.transform && !e.style.clipPath && (!e.style.opacity || +e.style.opacity === 1)), 'arrêt : aucun élément déplacé ou caché');
  p = ouvrir(' data-pf-motion="none"', false);
  ok(p.d.body.innerHTML === p.avant && !p.d.documentElement.classList.contains('mk-cine'), 'réglage « animations » de l’éditeur : page d’origine, intacte');
  p = ouvrir('', true);
  ok(p.d.body.innerHTML === p.avant && !p.d.documentElement.classList.contains('mk-cine'), '« réduire les animations » : page d’origine, intacte');
  console.log(`\nRÉSULTAT : ${bons} réussis, ${mauvais} échoués`);
  process.exit(mauvais ? 1 : 0);
})();
