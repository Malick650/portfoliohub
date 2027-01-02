/*
 * PortfolioHub — programme d'arrière-plan de l'application installable.
 * Volontairement minimal : AUCUNE page ni donnée n'est gardée en cache (paiements, offres, temps réel toujours à jour, D-009).
 * Seuls la page « Pas de connexion » et les icônes sont gardées, pour s'afficher quand le réseau manque.
 * Changer VERSION quand ces fichiers changent : l'ancien cache est alors supprimé.
 */
var VERSION = 'ph-app-7';
var FICHIERS = ['/hors-ligne.html', '/marque/icone-192.png'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(VERSION).then(function (c) { return c.addAll(FICHIERS); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (cles) {
    return Promise.all(cles.filter(function (k) { return k !== VERSION; }).map(function (k) { return caches.delete(k); }));
  }).then(function () {
    // La page est demandée au serveur pendant le réveil de l'application : ouverture plus rapide sur téléphone (D-083).
    return self.registration.navigationPreload ? self.registration.navigationPreload.enable() : null;
  }).then(function () { return self.clients.claim(); }));
});

// Pages : toujours le réseau ; seulement en cas d'échec (hors ligne), la page « Pas de connexion ». Le reste n'est pas touché.
self.addEventListener('fetch', function (e) {
  var r = e.request;
  if (r.method !== 'GET' || r.mode !== 'navigate') { return; }
  e.respondWith(Promise.resolve(e.preloadResponse).then(function (p) { return p || fetch(r); }).catch(function () { return caches.match('/hors-ligne.html'); }));
});

// Notifications sur l'appareil : le signal arrive, le texte est lu sur le serveur.
self.addEventListener('push', function (e) {
  e.waitUntil(self.registration.pushManager.getSubscription()
    .then(function (a) { return fetch('/api/push/message', { headers: { Accept: 'application/json', 'X-Appareil': a ? a.endpoint : '' } }); })
    .then(function (r) { return r.ok ? r.json() : {}; }).catch(function () { return {}; })
    .then(function (m) {
      return self.registration.showNotification(m.titre || self.location.hostname, { body: m.texte || 'Vous avez une nouvelle notification.', icon: '/marque/icone-192.png', badge: '/marque/icone-192.png', vibrate: [120, 60, 120], data: { url: m.url || '/' } });
    }));
});
// Le navigateur renouvelle parfois l'adresse de l'appareil : elle est enregistrée aussitôt, sinon les notifications s'arrêteraient sans prévenir (D-169).
self.addEventListener('pushsubscriptionchange', function (e) {
  e.waitUntil(fetch('/api/push/cle', { credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.ok ? r.json() : Promise.reject(); }).then(function (c) {
    var brut = atob(c.cle.replace(/-/g, '+').replace(/_/g, '/')), k = new Uint8Array(brut.length);
    for (var i = 0; i < brut.length; i++) { k[i] = brut.charCodeAt(i); }
    return self.registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: k }).then(function (s) {
      return fetch('/api/push/abonner', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': c.csrf }, body: JSON.stringify({ url: s.endpoint }) });
    });
  }).catch(function () {}));
});
// Au toucher : revient dans l'application déjà ouverte, sinon l'ouvre.
self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var url = new URL((e.notification.data && e.notification.data.url) || '/', self.location.origin);
  url = url.origin === self.location.origin ? url.href : self.location.origin + '/';   // jamais vers un autre site
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (l) {
    if (!l.length) return self.clients.openWindow(url);
    return l[0].focus().then(function (c) { return c.navigate(url); }).catch(function () { return self.clients.openWindow(url); });
  }));
});
