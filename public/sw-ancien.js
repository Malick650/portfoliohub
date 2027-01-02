/*
 * Ancienne adresse du site (D-151) : ce programme remplace sw.js sur l'ancien domaine seulement (voir .htaccess).
 * Un appareil inscrit avant le changement de nom recevait encore ses notifications au nom de l'ancienne adresse : il se désinscrit,
 * puis le programme se retire. Le serveur reçoit alors « 410 » et oublie l'appareil ; jobespace.com propose de l'activer à nouveau.
 */
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) {
  e.waitUntil(self.registration.pushManager.getSubscription()
    .then(function (a) { return a ? a.unsubscribe() : null; }).catch(function () {})
    .then(function () { return caches.keys(); })
    .then(function (cles) { return Promise.all(cles.map(function (k) { return caches.delete(k); })); }).catch(function () {})
    .then(function () { return self.registration.unregister(); }));
});
