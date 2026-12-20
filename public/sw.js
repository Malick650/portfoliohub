/*
 * PortfolioHub — programme d'arrière-plan de l'application installable.
 * Volontairement minimal : AUCUNE page ni donnée n'est gardée en cache (paiements, offres, temps réel toujours à jour, D-009).
 * Seuls la page « Pas de connexion » et les icônes sont gardées, pour s'afficher quand le réseau manque.
 * Changer VERSION quand ces fichiers changent : l'ancien cache est alors supprimé.
 */
var VERSION = 'ph-app-1';
var FICHIERS = ['/hors-ligne.html', '/img/app/icone-192.png', '/img/app/favicon-32.png'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(VERSION).then(function (c) { return c.addAll(FICHIERS); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (cles) {
    return Promise.all(cles.filter(function (k) { return k !== VERSION; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});

// Pages : toujours le réseau ; seulement en cas d'échec (hors ligne), la page « Pas de connexion ». Le reste n'est pas touché.
self.addEventListener('fetch', function (e) {
  var r = e.request;
  if (r.method !== 'GET' || r.mode !== 'navigate') { return; }
  e.respondWith(fetch(r).catch(function () { return caches.match('/hors-ligne.html'); }));
});
