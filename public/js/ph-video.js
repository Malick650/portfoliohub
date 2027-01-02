/* Vidéos des portfolios (D-128) : fond flou posé après la miniature, fichiers chargés près de l'écran, connexion ouverte avant le clic. */
(function () {
  'use strict';
  if (window.phVideo) return;
  var HOTES = { youtube: ['https://www.youtube.com', 'https://i.ytimg.com'], vimeo: ['https://player.vimeo.com'], dailymotion: ['https://www.dailymotion.com'], tiktok: ['https://www.tiktok.com'], facebook: ['https://www.facebook.com'], instagram: ['https://www.instagram.com'], drive: ['https://drive.google.com'] }, faits = {};
  var CARTES = '.pfi,.dk-vp';
  function connecter(c) {
    (HOTES[c.dataset.platform] || []).forEach(function (h) {
      if (faits[h]) return; faits[h] = 1;
      var l = document.createElement('link'); l.rel = 'preconnect'; l.href = h; document.head.appendChild(l);
    });
  }
  function fond(img) {
    var b = img.parentNode && img.parentNode.querySelector('.pfi-bg,.dk-vp-bg');
    if (b && img.naturalWidth) b.style.backgroundImage = 'url("' + img.currentSrc.replace(/"/g, '%22') + '")';
  }
  function preparer(c) {
    var v = c.querySelector('video[data-src]');
    if (v) { v.preload = 'metadata'; v.src = v.dataset.src + '#t=0.1'; v.removeAttribute('data-src'); }
  }
  document.addEventListener('load', function (e) { if (e.target.matches && e.target.matches('.pfi-img,.dk-vp-img')) fond(e.target); }, true);
  ['pointerover', 'touchstart', 'focusin'].forEach(function (n) {
    document.addEventListener(n, function (e) { var c = e.target.closest && e.target.closest(CARTES); if (c) { connecter(c); preparer(c); } }, { passive: true });
  });
  var o = 'IntersectionObserver' in window ? new IntersectionObserver(function (l) {
    l.forEach(function (x) { if (x.isIntersecting) { o.unobserve(x.target); connecter(x.target); preparer(x.target); } });
  }, { rootMargin: '300px' }) : null;
  function lancer() {
    document.querySelectorAll(CARTES).forEach(function (c) { if (o) o.observe(c); else preparer(c); });
    document.querySelectorAll('.pfi-img,.dk-vp-img').forEach(function (i) { if (i.complete) fond(i); });
    /* vidéos ouvertes dans une fenêtre (Mack, Nova, Side) : la connexion au lecteur est ouverte dès que leur miniature est dans la page */
    document.querySelectorAll('img[src*="img.youtube.com"],img[src*="i.ytimg.com"],[data-video],[data-video-url],[onclick*="youtu"],[onclick*="vimeo"]').forEach(function (e) {
      var u = [e.getAttribute('src'), e.getAttribute('data-video'), e.getAttribute('data-video-url'), e.getAttribute('onclick')].join(' ');
      var m = /(youtu|ytimg|vimeo|dailymotion|tiktok|facebook|instagram|drive\.google)/i.exec(u);
      if (m) { connecter({ dataset: { platform: { youtu: 'youtube', ytimg: 'youtube', 'drive.google': 'drive' }[m[1].toLowerCase()] || m[1].toLowerCase() } }); }
    });
  }
  /* mise à jour en direct du portfolio : les nouvelles cartes sont préparées à leur tour */
  var att = 0;
  new MutationObserver(function (l) {
    if (l.some(function (m) { return m.addedNodes.length && !(m.target.closest && m.target.closest(CARTES)); })) { clearTimeout(att); att = setTimeout(lancer, 200); }
  }).observe(document.documentElement, { childList: true, subtree: true });
  window.phVideo = { lancer: lancer, preparer: preparer };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', lancer); else lancer();
})();
