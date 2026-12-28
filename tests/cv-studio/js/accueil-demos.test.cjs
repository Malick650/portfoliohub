/**
 * Texte à côté des démonstrations : remplit la hauteur du cadre (public/js/accueil-demos.js, D-105).
 * Lancer : node tests/cv-studio/js/accueil-demos.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const src = fs.readFileSync(path.resolve(__dirname, '../../../public/js/accueil-demos.js'), 'utf8');
let ok = 0, ko = 0;
const t = (n, c) => { if (c) { ok++; console.log('  ✔ ' + n); } else { ko++; console.log('  ✘ ' + n); } };
// Mise en page simulée : la hauteur du texte grandit avec le carré de la taille, le mot le plus long avec la taille.
const page = (largeur, cadre, k, mot) => {
  const w = new JSDOM('<body><div><div class="mq-ecran"><div class="dm-ecran" data-w="1440" data-h="800"><iframe></iframe></div></div><p class="mq-dit">texte</p></div></body>', { runScripts: 'outside-only' }).window, d = w.document, p = d.querySelector('.mq-dit');
  w.innerWidth = largeur; const T = () => parseFloat(p.style.fontSize) || 20;
  Object.defineProperty(d.querySelector('.mq-ecran'), 'offsetHeight', { value: cadre });
  Object.defineProperty(p, 'offsetHeight', { get: () => k * T() * T() }); Object.defineProperty(p, 'clientWidth', { value: 280 }); Object.defineProperty(p, 'scrollWidth', { get: () => Math.max(280, mot * T()) });
  w.eval(src); if (d.readyState === 'loading') { d.dispatchEvent(new w.Event('DOMContentLoaded')); }
  return { w, p, T };
};
{
  const { p, T } = page(1366, 500, 0.5, 5);
  t('ordinateur : le texte remplit la hauteur sans la dépasser', p.offsetHeight <= 500 && p.offsetHeight > 480 && T() > 30);
  t('un mot long limite la taille : rien ne sort de la colonne', (() => { const x = page(1366, 500, 0.5, 11); return x.p.scrollWidth <= 280 && x.T() > 24; })());
  t('cadre très haut : taille limitée', page(1920, 5000, 0.5, 1).T() <= 46);
  t('téléphone et tablette : taille de la feuille de style', page(820, 500, 0.5, 5).p.style.fontSize === '');
}
{ // Téléphone (D-117) : un film à la place de l'outil vivant, joué seulement à l'écran
  const essai = (largeur, economie, ordi) => {
    const w = new JSDOM('<body><div><div class="mq-ecran"><div class="dm-ecran" data-w="1440" data-h="800" data-film="/f.mp4" data-affiche="/f.webp"' + (ordi ? ' data-film-ordi="/o.mp4" data-affiche-ordi="/o.webp"' : '') + '><iframe src="/accueil/demo/cv"></iframe></div></div></div></body>', { runScripts: 'outside-only' }).window;
    w.innerWidth = largeur; const obs = []; w.joue = 0; w.arrete = 0;
    w.IntersectionObserver = class { constructor(f) { this.f = f; obs.push(this); } observe(e) { this.e = e; } unobserve() {} };
    w.HTMLMediaElement.prototype.play = () => { w.joue++; return Promise.resolve(); }; w.HTMLMediaElement.prototype.pause = () => { w.arrete++; };
    if (economie) { Object.defineProperty(w.navigator, 'connection', { value: { saveData: true } }); }
    w.eval(src); if (w.document.readyState === 'loading') { w.document.dispatchEvent(new w.Event('DOMContentLoaded')); }
    return { w, d: w.document, voir: (oui) => obs.filter((o) => o.e && o.e.tagName === 'VIDEO').forEach((o) => o.f([{ target: o.e, isIntersecting: oui }])), film: obs.some((o) => o.e && o.e.tagName === 'VIDEO') };
  };
  const a = essai(390); const v = a.d.querySelector('video');
  t('téléphone : film muet en boucle, outil vivant jamais chargé', v && v.muted && v.loop && !v.hasAttribute('src') && a.d.querySelector('iframe').hidden && !a.d.querySelector('iframe').getAttribute('src'));
  a.voir(true); t('film chargé et joué à l\'écran', v.getAttribute('src') === '/f.mp4' && a.w.joue === 1);
  a.voir(false); t('film en pause hors de l\'écran', a.w.arrete === 1);
  const p = essai(1366, false, true); p.voir(true);
  t('ordinateur (D-118) : son propre film, outil vivant jamais chargé', p.d.querySelector('video').getAttribute('src') === '/o.mp4' && !p.d.querySelector('iframe').getAttribute('src') && p.w.joue === 1);
  p.w.innerWidth = 390; p.w.dispatchEvent(new p.w.Event('resize'));
  setTimeout(() => { t('fenêtre rétrécie : le film change de format', p.d.querySelectorAll('video').length === 1 && p.d.querySelector('video').getAttribute('data-de') === '/f.mp4'); console.log(`\n${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0); }, 300);
  t('économie de données : l\'image seule', !essai(390, true).film);
  const o = essai(1366); t('ordinateur sans film : l\'outil vivant reste', !o.d.querySelector('video') && o.d.querySelector('iframe').getAttribute('src') === '/accueil/demo/cv');
}
