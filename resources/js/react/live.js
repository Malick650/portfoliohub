/* Couche « temps réel » partagée : une seule boucle d'interrogation pour toute la page. */
const URL_SUMMARY = '/api/utilisateur/live/summary';
const store = { data: null, subs: new Set(), topics: new Set(), busy: false, again: false, timer: null, t: 0, vif: Date.now(), v: '' };

function topicsParam() { return Array.from(store.topics).join(','); }

/* Maintenance activée pendant que la page est ouverte : prévenue tout de suite, le travail affiché n'est pas perdu. */
function maintenance(on) {
  let b = document.getElementById('ph-maint');
  if (!on) { if (b) b.remove(); return; }
  if (b) return;
  b = document.createElement('div'); b.id = 'ph-maint'; b.setAttribute('role', 'status');
  b.style.cssText = 'position:fixed;left:12px;right:12px;top:12px;margin:auto;width:fit-content;max-width:calc(100% - 24px);z-index:2147482000;background:#173dff;color:#fff;border-radius:12px;padding:12px 18px;font:600 14px/1.45 Inter,system-ui,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.25)';
  b.textContent = 'Le site est en maintenance. Gardez cette page ouverte : elle reprendra toute seule.';
  document.body.appendChild(b);
}

export function poll() {
  if (store.busy) { store.again = true; return Promise.resolve(); }
  store.busy = true;
  return fetch(URL_SUMMARY + '?t=' + encodeURIComponent(topicsParam()), {
    credentials: 'same-origin', cache: 'no-store',
    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
  })
    .then((r) => {
      // Compte bloqué, supprimé ou déconnecté par l'administration : la page ouverte s'arrête aussitôt (D-082).
      if (r.redirected || r.status === 401) { location.replace(/\/bloque$/.test(r.url) ? '/bloque' : '/login'); return Promise.reject(401); }
      maintenance(r.status === 503);
      return r.ok ? r.json() : Promise.reject(r.status);
    })
    .then((d) => { if (d && d.success) { const v = JSON.stringify([d.v, d.badges]); if (v !== store.v) { store.v = v; store.vif = Date.now(); } store.data = d; store.subs.forEach((f) => { try { f(d); } catch (e) { console.warn('ph-react', e); } }); } })
    .catch(() => {})
    .then(() => { store.busy = false; if (store.again) { store.again = false; poll(); } });
}

export function soon(ms) { clearTimeout(store.t); store.t = setTimeout(poll, ms || 200); }

export function subscribe(topics, fn) {
  topics.forEach((t) => store.topics.add(t));
  store.subs.add(fn);
  if (store.data) fn(store.data);
  return () => { store.subs.delete(fn); };
}

/* Rythme (D-082) : 3 s tant que la personne agit ou que quelque chose change, puis 6 s, puis 15 s. */
function rythme() { const t = Date.now() - store.vif; return t < 120000 ? 3000 : (t < 600000 ? 6000 : 15000); }
function boucle() { store.timer = setTimeout(() => { if (!document.hidden) poll(); boucle(); }, rythme()); }

export function start() {
  if (store.timer) return;
  boucle();
  ['pointerdown', 'keydown'].forEach((n) => document.addEventListener(n, () => { store.vif = Date.now(); }, { passive: true }));
  document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
  window.addEventListener('focus', () => poll());
  window.addEventListener('online', () => poll());
  document.addEventListener('ph:changed', () => soon(150));
  // Autres onglets (même navigateur)
  if (window.PH_LIVE && window.PH_LIVE.onMessage) window.PH_LIVE.onMessage(() => soon(250));
  // Toute action réussie (POST/PUT/DELETE) faite par la page déclenche aussitôt une mise à jour.
  const orig = window.fetch;
  window.fetch = function (u, o) {
    const m = ((o && o.method) || (u && u.method) || 'GET').toUpperCase();
    const p = orig.apply(this, arguments);
    p.then((r) => { if (r && r.redirected && /\/bloque$/.test(r.url)) location.replace('/bloque'); }).catch(() => {});
    if (m !== 'GET' && m !== 'HEAD' && String(u && u.url ? u.url : u).indexOf(URL_SUMMARY) < 0) {
      p.then((r) => { if (r && r.ok) soon(350); }).catch(() => {});
    }
    return p;
  };
  poll();
}
