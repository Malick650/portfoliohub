/**
 * Vrais modèles dans les cartes et fenêtre « en grand » (public/js/ph-vrai.js, D-105).
 * Lancer : node tests/cv-studio/js/vrai.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const src = fs.readFileSync(path.resolve(__dirname, '../../../public/js/ph-vrai.js'), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const feuille = '<span class="vrai" data-l="794" data-vrai="http://127.0.0.1:9/f"><img></span>';
  const w = new JSDOM('<body>' + feuille.repeat(4) + '<a id="p" href="/template/clair/demo" data-grand="site" data-adresse="about:blank#site" data-nom="Portfolio, modèle Clair" data-creer="Créer mon portfolio" data-creer-lien="/utilisateur/portfolios"><span class="vrai" data-l="1440" data-l-tel="390" data-defile data-vrai="about:blank#s"><img></span></a><a id="n" href="/x">x</a></body>', { runScripts: 'outside-only', url: 'http://127.0.0.1/modeles', pretendToBeVisual: true }).window, d = w.document;
  let vus; w.matchMedia = () => ({ matches: false });
  w.IntersectionObserver = class { constructor(f) { vus = { f, l: [] }; } observe(e) { vus.l.push(e); } };
  Object.defineProperty(w.HTMLElement.prototype, 'clientWidth', { get: () => 397 }); Object.defineProperty(w.HTMLElement.prototype, 'clientHeight', { get: () => 561 });
  w.HTMLDialogElement.prototype.showModal = function () { this.setAttribute('open', ''); };
  w.HTMLDialogElement.prototype.close = function () { this.removeAttribute('open'); this.dispatchEvent(new w.Event('close')); };
  w.eval(src); w.dispatchEvent(new w.Event('load')); await attendre(20);
  const F = [...d.querySelectorAll('[data-l="794"]')], P = d.querySelector('[data-defile]');
  t('feuilles surveillées, portfolio laissé en image', F.every((e) => vus.l.includes(e)) && !vus.l.includes(P) && !d.querySelector('iframe'));
  vus.f(F.map((e) => ({ target: e, isIntersecting: true })));
  t('deux modèles chargés à la fois', d.querySelectorAll('iframe').length === 2);
  const f = F[0].querySelector('iframe');
  t('taille d\'origine, réduite à la carte', f.style.width === '794px' && /^scale\(0\.50*\)$/.test(f.style.transform) && f.style.height === '1122px');
  t('feuille : aucun script autorisé, hors du parcours clavier', f.getAttribute('sandbox') === 'allow-same-origin' && f.tabIndex === -1 && f.getAttribute('aria-hidden') === 'true');
  w.PHVrai.jouer(P, true);
  t('portfolio devant : lui seul devient vivant', P.querySelectorAll('iframe').length === 1 && P.querySelector('iframe').style.width === '1440px');
  w.PHVrai.jouer(P, false); await attendre(400);
  t('portfolio quitté : son image revient', !P.querySelector('iframe'));
  w.innerWidth = 390; w.PHVrai.jouer(P, true);
  t('téléphone : aucun site vivant dans une carte, l\'image reste (D-116)', !P.querySelector('iframe')); w.innerWidth = 1024;
  // Portfolio avec son film (D-118, D-123) : joué dès que sa carte est à l'écran, sans la souris
  Object.defineProperty(w.HTMLMediaElement.prototype, 'paused', { get() { return !this.enLecture; } });
  let joue = 0, arrete = 0; w.HTMLMediaElement.prototype.play = function () { joue++; this.enLecture = true; this.dispatchEvent(new w.Event('playing')); return Promise.resolve(); }; w.HTMLMediaElement.prototype.pause = function () { arrete++; this.enLecture = false; };
  const carte = (nom, haut) => { const X = d.createElement('span'); X.className = 'vrai'; X.setAttribute('data-defile', ''); X.setAttribute('data-film', '/' + nom + '.mp4'); X.setAttribute('data-film-tel', '/' + nom + '-tel.mp4'); X.setAttribute('data-vrai', 'about:blank');
    X.haut = haut; X.getBoundingClientRect = () => ({ top: X.haut, bottom: X.haut + 200, left: 10, right: 210, width: 200, height: 200 }); d.body.appendChild(X); w.PHVrai.suivre(X); return X; };
  const X = carte('s', 900), Y = carte('t', 2000), Z = carte('u', 100);
  vus.f([X, Z].map((e) => ({ target: e, isIntersecting: true }))); const V = X.querySelector('video');
  t('film préparé avant l\'arrivée de la carte, l\'autre pas encore demandé', V && V.preload === 'auto' && V.muted && V.loop && V.getAttribute('src') === '/s.mp4' && !Y.querySelector('video'));
  await attendre(250);
  t('carte à l\'écran : son film part seul ; carte plus bas : non', joue === 1 && Z.querySelector('video').classList.contains('est-la') && !V.classList.contains('est-la'));
  X.haut = 300; w.dispatchEvent(new w.Event('scroll')); await attendre(250);
  t('ordinateur : toutes les cartes visibles défilent, aucun site chargé', joue === 2 && V.classList.contains('est-la') && !X.querySelector('iframe'));
  Z.haut = -500; w.dispatchEvent(new w.Event('scroll')); await attendre(250);
  t('carte sortie de l\'écran : film en pause', arrete === 1);
  w.innerWidth = 390; w.innerHeight = 800; Z.haut = 60; X.haut = 320; d.elementFromPoint = (x, y) => (y > 300 ? X : Z); w.dispatchEvent(new w.Event('resize')); await attendre(250);
  t('téléphone : un seul film, celui de la carte du milieu, en format téléphone', X.querySelector('video').getAttribute('src') === '/s-tel.mp4' && joue === 3 && arrete <= 2);
  w.innerWidth = 1024; w.innerHeight = 768;
  const clic = (e, o) => { const x = new w.MouseEvent('click', Object.assign({ bubbles: true, cancelable: true }, o)); e.dispatchEvent(x); return x.defaultPrevented; };
  t('Ctrl + clic : nouvel onglet comme partout', !clic(d.getElementById('p'), { ctrlKey: true }) && !d.querySelector('dialog'));
  t('« Visiter la démo » : fenêtre par-dessus la page, sans la quitter', clic(d.getElementById('p')) && d.querySelector('dialog[open]') && d.querySelector('#vraiNom').textContent === 'Portfolio, modèle Clair'
    && d.querySelector('.vrai-corps iframe').src === 'about:blank#site' && d.querySelector('.vrai-creer').getAttribute('href') === '/utilisateur/portfolios' && w.location.pathname === '/modeles');
  w.dispatchEvent(new w.PopStateEvent('popstate'));
  t('bouton Retour : ferme la fenêtre', !d.querySelector('dialog[open]') && !d.querySelector('.vrai-corps iframe') && !d.documentElement.classList.contains('vrai-ouvert'));
  console.log('\n' + ok + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
})();
