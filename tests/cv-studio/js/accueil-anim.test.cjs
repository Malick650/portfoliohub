/**
 * Page d'accueil : mouvements au défilement (public/js/accueil-anim.js, D-064) et suivi de l'installation (public/js/ph-installer.js).
 * Lancer : node tests/cv-studio/js/accueil-anim.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const lire = (f) => fs.readFileSync(path.resolve(__dirname, '../../../', f), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));

(async () => {
  const page = (reduit) => {
    const w = new JSDOM('<body><h2 class="dm-title">Un CV qui <span>décroche tout.</span></h2><div class="mq-scene"><div class="mq-pile">' + '<article class="mq-f"><img class="mq-vue est-vue"><img class="mq-vue" data-src="/2.webp"></article>'.repeat(3) + '</div></div></body>', { runScripts: 'outside-only', url: 'https://x.test/' }).window;
    w.matchMedia = (q) => ({ matches: q.includes('reduced') ? reduit : false });
    const vus = []; w.IntersectionObserver = class { constructor(f) { this.f = f; } observe(e) { vus.push([this, e]); } unobserve() {} };
    w.eval(lire('public/js/accueil-anim.js'));
    if (w.document.readyState === 'loading') { w.document.dispatchEvent(new w.Event('DOMContentLoaded')); }
    return { w, d: w.document, vus };
  };
  {
    const { w, d, vus } = page(false), A = w.PHAccueilAnim, h = d.querySelector('h2');
    const l = [...h.querySelectorAll('.mq-lettre-anim')], delai = (e) => parseInt(e.style.transitionDelay, 10);
    t('titre découpé : le texte complet reste lisible par les lecteurs d\'écran, une seule fois', h.querySelector('.mq-lu').textContent === 'Un CV qui décroche tout.' && h.querySelectorAll('.mq-ligne:not([aria-hidden])').length === 0);
    t('titre : la dernière lettre de la ligne apparaît avant la première', delai(l[0]) > delai(l[6]));
    vus.find((v) => v[1] === h)[0].f([{ isIntersecting: true, target: h }]);
    t('titre écrit quand il arrive à l\'écran', h.classList.contains('mq-ecrit') && !h.classList.contains('mq-monte'));
    const sortie = vus.filter((v) => v[1] === h)[1][0];
    sortie.f([{ isIntersecting: false, target: h }]);
    t('titre sorti de l\'écran : prêt à être rejoué (D-105)', !h.classList.contains('mq-ecrit'));
    w.pageYOffset = 900; w.dispatchEvent(new w.Event('scroll')); w.pageYOffset = 400; w.dispatchEvent(new w.Event('scroll'));
    vus.find((v) => v[1] === h)[0].f([{ isIntersecting: true, target: h }]);
    t('en remontant : titre réécrit autrement, de gauche à droite', h.classList.contains('mq-ecrit') && h.classList.contains('mq-monte') && delai(l[0]) < delai(l[6]));
    t('cartes : la lettre change avant le CV, le CV avant le portfolio', A.vue(0, 0.15) === 1 && A.vue(1, 0.15) === 0 && A.vue(1, 0.25) === 1 && A.vue(2, 0.25) === 0 && [0, 1, 2].every((i) => A.vue(i, 1) === 2));
    t('cartes : éventail d\'origine au départ (−4° / 4°), plus penchées à la fin', A.pose(0, 0).includes('rotate(-4.00deg)') && A.pose(2, 0).includes('rotate(4.00deg)') && A.pose(0, 1).includes('rotate(-19.00deg)'));
    t('téléphone : cartes non fixées, images suivantes non chargées', !d.querySelector('.est-fixe') && d.querySelectorAll('img[data-src]').length === 3);
  }
  {
    // Téléphone : les cartes sous les boutons et le glissement au doigt (D-102)
    const w = new JSDOM('<body><div class="mq-scene"><div class="mq-fixe"><div class="mq-pile">' + '<article class="mq-f"></article>'.repeat(3) + '</div></div></div></body>', { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://x.test/' }).window, d = w.document;
    w.matchMedia = (q) => ({ matches: q.includes('max-width: 760px') });
    w.IntersectionObserver = class { observe() {} unobserve() {} };
    const sc = d.querySelector('.mq-scene'), fixe = d.querySelector('.mq-fixe'), pile = d.querySelector('.mq-pile'), haut = { v: 530 };
    const vers = []; w.scrollTo = (o) => { vers.push(o); };
    sc.getBoundingClientRect = () => ({ top: haut.v, bottom: haut.v + 2000, height: 2000 });
    fixe.getBoundingClientRect = () => ({ top: Math.max(0, haut.v) }); pile.getBoundingClientRect = () => ({ top: Math.max(0, haut.v) + 187 });
    Object.defineProperty(fixe, 'offsetHeight', { value: 800 });
    [...d.querySelectorAll('.mq-f')].forEach((c, i) => Object.defineProperty(c, 'offsetLeft', { value: i * 300 }));
    w.eval(lire('public/js/accueil-anim.js'));
    if (w.document.readyState === 'loading') { d.dispatchEvent(new w.Event('DOMContentLoaded')); }
    const A = w.PHAccueilAnim, actif = () => [...d.querySelectorAll('.mq-points i')].findIndex((e) => e.classList.contains('actif'));
    const geste = async (dx, dy, fin) => {
      let x = 200, y = 400; const ev = (type) => { const e = new w.Event(type, { bubbles: true }); Object.assign(e, { pointerId: 1, isPrimary: true, clientX: x, clientY: y }); pile.dispatchEvent(e); };
      ev('pointerdown'); for (let k = 0; k < 5; k++) { x += dx / 5; y += dy / 5; await attendre(12); ev('pointermove'); } await attendre(100); ev(fin || 'pointerup'); await attendre(700);
    };
    t('téléphone : cartes remontées juste sous les boutons (187 px de vide ramenés à 30)', sc.style.marginTop === '-157px');
    t('carte visée : petit geste → même carte, vrai geste ou geste vif → voisine, jamais hors des bords', A.cible(0, 0.1, 0, 3) === 0 && A.cible(0, 0.3, 0, 3) === 1 && A.cible(1, 0.05, -0.8, 3) === 0 && A.cible(2, 0.4, 0, 3) === 2 && A.cible(0, -0.2, 0, 3) === 0);
    await geste(-150, 4);
    t('doigt vers la gauche : carte suivante, la page ne bouge pas en haut de l\'accueil', actif() === 1 && vers.length === 0);
    await geste(150, 4);
    t('doigt vers la droite : retour à la carte précédente', actif() === 0);
    await geste(-20, 160);
    t('geste vertical : les cartes ne bougent pas, la page défile', actif() === 0);
    haut.v = -10; w.dispatchEvent(new w.Event('scroll')); await geste(-150, 0);
    t('scène fixée : la page se cale sur la carte choisie, sans à-coup', vers.length === 1 && vers[0].behavior === 'instant' && Math.abs(A.centre((vers[0].top + 10) / 1200, 3) - 1) < 0.001);
    w.close();
  }
  {
    const { w, d } = page(true);
    t('« Réduire les animations » : page laissée telle quelle', !w.PHAccueilAnim && !d.querySelector('.mq-lettre-anim'));
  }

  // Suivi de l'installation
  const inst = async (choix) => {
    const w = new JSDOM('<body></body>', { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://x.test/' }).window;
    Object.defineProperty(w.navigator, 'userAgent', { value: 'Mozilla/5.0 (Linux; Android 14) Chrome/131', configurable: true });
    w.matchMedia = () => ({ matches: false }); w.eval(lire('public/js/ph-installer.js')); await attendre(20);
    const e = new w.Event('beforeinstallprompt', { cancelable: true }); e.prompt = () => {}; e.userChoice = Promise.resolve({ outcome: choix });
    w.dispatchEvent(e); w.document.querySelector('.phi-go').click(); await attendre(20);
    return { w, d: w.document };
  };
  {
    const { w, d } = await inst('accepted'), b = d.querySelector('.phi-box');
    t('installation acceptée : fenêtre de suivi, étape 2 en cours', b && b.textContent.includes('Installation en cours') && b.querySelectorAll('.fait').length === 1 && !!b.querySelector('.encours'));
    t('aucun pourcentage inventé ; pas encore retenue comme installée', !b.textContent.includes('%') && w.localStorage.getItem('ph_app_installee') === null);
    w.dispatchEvent(new w.Event('appinstalled')); await attendre(1300);
    t('« appinstalled » : trois étapes faites, où trouver l\'application', b.textContent.includes('Application installée') && b.querySelectorAll('.fait').length === 3 && b.textContent.includes('écran d\'accueil') && w.localStorage.getItem('ph_app_installee') === '1');
    b.querySelector('button').click();
    t('« Terminé » ferme le suivi', !d.querySelector('.phi-ov'));
    w.close();
  }
  {
    const { w, d } = await inst('dismissed');
    t('installation refusée : aucun suivi, bouton toujours là', !d.querySelector('.phi-ov') && !!d.querySelector('.phi-pill'));
    w.close();
  }
  console.log(`\n${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
