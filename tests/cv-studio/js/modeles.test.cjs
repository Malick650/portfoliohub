/**
 * Page « Modèles » (public/js/ph-modeles.js, D-104) : cartes au défilement, au doigt, à l'appui ; mouvements réduits.
 * Lancer : node tests/cv-studio/js/modeles.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const src = fs.readFileSync(path.resolve(__dirname, '../../../public/js/ph-modeles.js'), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
const page = (o) => {
  const w = new JSDOM('<body><main class="mo"><div class="mo-g" data-geste="roue"><div class="mo-fixe"><ul class="mo-pile">' + '<li><a href="#x"><img></a></li>'.repeat(4) + '</ul></div></div></main></body>', { runScripts: 'outside-only', pretendToBeVisual: true }).window;
  const d = w.document, g = d.querySelector('.mo-g'), haut = { v: 0 }, vers = [];
  w.matchMedia = (q) => ({ matches: q.includes('reduced') ? !!o.reduit : !!o.tel });
  g.getBoundingClientRect = () => ({ top: haut.v, bottom: haut.v + 2200, height: 2200 });
  Object.defineProperty(d.querySelector('.mo-fixe'), 'offsetHeight', { value: 800 }); Object.defineProperty(d.querySelector('.mo-pile'), 'clientWidth', { value: 375 });
  Object.defineProperty(w, 'innerHeight', { value: 800 });
  w.scrollTo = (x) => { vers.push(x); haut.v -= x.top - w.pageYOffset; w.pageYOffset = 0; };
  w.eval(src); if (d.readyState === 'loading') { d.dispatchEvent(new w.Event('DOMContentLoaded')); }
  return { w, d, haut, vers, devant: () => [...d.querySelectorAll('li')].findIndex((e) => e.classList.contains('est-devant')) };
};
(async () => {
  {
    const { w } = page({ reduit: true, tel: true });
    t('mouvements réduits : simple grille, aucune carte déplacée', !w.document.querySelector('.anime') && !w.document.querySelector('li').style.transform);
    const c = w.PHModeles.centre;
    t('défilement : du premier au dernier modèle, avec un arrêt sur chacun', c(0, 4) === 0 && c(0.08, 4) === 0 && c(1, 4) === 3 && c(0.34, 4) === 1);
    let n = 0; for (let i = 0; i < 200; i++) { if (c((i + 1) / 200, 4) < c(i / 200, 4)) { n++; } }
    t('défilement : jamais de retour en arrière', n === 0);
    const G = w.PHModeles.gestes;
    t('neuf mouvements différents, tous droits au centre', Object.keys(G).length === 9 && new Set(Object.values(G).map((g) => g.tel(1))).size === 9 && Object.values(G).every((g) => /rotate\(0deg\) scale\(1\)/.test(g.tel(0))));
    t('téléphone : jamais de grande bascule (6 degrés au plus)', Object.values(G).every((g) => [-1, 1].every((x) => Math.abs(+g.tel(x).match(/rotate\((-?[\d.]+)deg/)[1]) <= 6)));
  }
  {
    const { w, d, haut, vers, devant } = page({ tel: true });
    t('téléphone : la première carte est devant, un repère par carte', devant() === 0 && d.querySelectorAll('.mo-points i').length === 4);
    haut.v = -1400; w.dispatchEvent(new w.Event('scroll')); await attendre(700);
    t('téléphone : défiler jusqu\'au bout amène la dernière carte', devant() === 3);
    const e = new w.Event('click', { bubbles: true, cancelable: true }); d.querySelectorAll('li')[2].dispatchEvent(e); await attendre(700);
    t('appui sur une carte de côté : elle vient devant, le lien ne s\'ouvre pas', e.defaultPrevented && vers.length === 1 && devant() === 2);
    const e2 = new w.Event('click', { bubbles: true, cancelable: true }); d.querySelectorAll('li')[2].dispatchEvent(e2);
    t('appui sur la carte de devant : le lien s\'ouvre', !e2.defaultPrevented);
    const pile = d.querySelector('.mo-pile'); let x = 200, y = 400;
    const ev = (n) => { const z = new w.Event(n, { bubbles: true }); Object.assign(z, { pointerId: 1, isPrimary: true, clientX: x, clientY: y }); pile.dispatchEvent(z); };
    ev('pointerdown'); x += 90; ev('pointermove'); ev('pointerup'); await attendre(700);
    t('doigt de gauche à droite : carte précédente', devant() === 1);
    ev('pointerdown'); y -= 120; ev('pointermove'); ev('pointerup'); await attendre(200);
    t('doigt vertical : la page défile, la carte ne change pas', devant() === 1 && vers.length === 2);
  }
  {
    const { w, d, devant } = page({ tel: false }), li = d.querySelectorAll('li');
    t('ordinateur : gamme déployée, aucune carte choisie d\'avance', devant() === -1 && li[0].style.transform !== li[3].style.transform);
    const e = new w.Event('pointerenter'); e.pointerType = 'mouse'; li[1].dispatchEvent(e);
    t('ordinateur : la carte survolée passe devant et se redresse', devant() === 1 && li[1].style.transform.includes('rotate(0deg)') && +li[1].style.zIndex > +li[0].style.zIndex);
  }
  console.log(`\n${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
