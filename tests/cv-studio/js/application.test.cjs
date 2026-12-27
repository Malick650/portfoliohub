/**
 * Tests unitaires de l'application installable (PWA, 20/12/2026) :
 *  - public/sw.js : réseau d'abord, page « Pas de connexion » seulement hors ligne, rien d'autre gardé, anciens caches supprimés ;
 *  - public/js/ph-installer.js : bouton « Installer l'application » (Chrome / Android), marche à suivre (iPhone), rien dans un cadre.
 * Lancer : node tests/cv-studio/js/application.test.cjs   (ou .\tools\dev\tests.ps1 -Js -Filtre application)
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path'), vm = require('vm');
const lire = (f) => fs.readFileSync(path.resolve(__dirname, '../../../', f), 'utf8');
let ok = 0, ko = 0;
const t = (name, cond) => { if (cond) { ok++; console.log('  ✔ ' + name); } else { ko++; console.log('  ✘ ' + name); } };
const attendre = (ms) => new Promise((r) => setTimeout(r, ms));

(async () => {
  // ── 1) Programme d'arrière-plan ──
  {
    const ecoute = {}; const stock = {}; let supprimes = [];
    const caches = {
      open: async (n) => ({ addAll: async (l) => { stock[n] = l.slice(); } }),
      keys: async () => Object.keys(stock).concat(['ph-app-0', 'autre']),
      delete: async (n) => { supprimes.push(n); return true; },
      match: async (u) => ({ horsLigne: u }),
    };
    let reseau = 'ok';
    const ctx = {
      self: { addEventListener: (t, f) => { ecoute[t] = f; }, skipWaiting: async () => {}, clients: { claim: async () => {} }, registration: { navigationPreload: { enable: async () => { ecoute.precharge = true; } } } },
      caches, fetch: async (r) => { if (reseau === 'ko') { throw new TypeError('Failed to fetch'); } return { page: r.url }; }, Promise, console,
    };
    vm.runInNewContext(lire('public/sw.js'), ctx);
    let attente; ecoute.install({ waitUntil: (p) => { attente = p; } }); await attente;
    const nom = Object.keys(stock)[0];
    t('installation : seuls la page hors ligne et deux icônes sont gardés', JSON.stringify(stock[nom]) === JSON.stringify(['/hors-ligne.html', '/img/app/icone-192.png', '/img/app/favicon-32.png']));
    ecoute.activate({ waitUntil: (p) => { attente = p; } }); await attente;
    t('activation : les anciens caches sont supprimés, pas le cache courant', supprimes.includes('ph-app-0') && supprimes.includes('autre') && !supprimes.includes(nom));
    const appel = (req) => { let rep = null; ecoute.fetch({ request: req, respondWith: (p) => { rep = p; } }); return rep; };
    t('requêtes de données (fetch, POST, images) : jamais interceptées', appel({ method: 'GET', mode: 'cors', url: '/api/x' }) === null && appel({ method: 'POST', mode: 'navigate', url: '/x' }) === null && appel({ method: 'GET', mode: 'no-cors', url: '/a.png' }) === null);
    const enLigne = await appel({ method: 'GET', mode: 'navigate', url: '/utilisateur/cv' });
    t('page en ligne : toujours servie par le réseau (jamais une copie)', enLigne && enLigne.page === '/utilisateur/cv');
    reseau = 'ko';
    const horsLigne = await appel({ method: 'GET', mode: 'navigate', url: '/utilisateur/cv' });
    t('page hors ligne : « Pas de connexion »', horsLigne && horsLigne.horsLigne === '/hors-ligne.html');
  }

  // ── 2) Bouton « Installer l'application » ──
  const page = (ua, opts = {}) => {
    const dom = new JSDOM(`<body${opts.editeur ? ' data-ph-sans-installer' : ''}><footer><ul><li><a href="#installer">Installer l'application</a></li></ul></footer></body>`, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://votre-site.alwaysdata.net/' });
    const w = dom.window;
    Object.defineProperty(w.navigator, 'userAgent', { value: ua, configurable: true });
    w.matchMedia = (q) => ({ matches: !!opts.installee && q.includes('standalone') });
    let enregistre = null;
    Object.defineProperty(w.navigator, 'serviceWorker', { value: { register: (u, o) => { enregistre = [u, o.scope]; return Promise.resolve(); } }, configurable: true });
    if (opts.cadre) {
      // page affichée dans un cadre (démonstrations de l'accueil) : le script tourne dans le cadre
      const f = w.document.createElement('iframe'); w.document.body.appendChild(f);
      const fw = f.contentWindow;
      fw.matchMedia = w.matchMedia;
      Object.defineProperty(fw.navigator, 'userAgent', { value: ua, configurable: true });
      Object.defineProperty(fw.navigator, 'serviceWorker', { value: { register: () => { enregistre = 'cadre'; return Promise.resolve(); } }, configurable: true });
      fw.eval(lire('public/js/ph-installer.js'));
      return { w: fw, d: fw.document, enregistre: () => enregistre };
    }
    w.eval(lire('public/js/ph-installer.js'));
    return { w, d: w.document, enregistre: () => enregistre };
  };
  const chrome = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131 Mobile Safari/537.36';
  const iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1';
  {
    const { w, d, enregistre } = page(chrome);
    await attendre(900);
    t('programme d\'arrière-plan enregistré sur tout le site (/sw.js, portée /)', JSON.stringify(enregistre()) === '["/sw.js","/"]');
    t('Chrome : bouton proposé dès l\'arrivée (22/12/2026)', !!d.querySelector('.phi-pill'));
    let demande = 0; const e = new w.Event('beforeinstallprompt', { cancelable: true });
    e.prompt = () => { demande++; }; e.userChoice = Promise.resolve({ outcome: 'accepted' });
    w.dispatchEvent(e);
    const pil = d.querySelector('.phi-pill');
    t('Chrome : bouton « Installer l\'application » affiché, fenêtre du navigateur retenue', pil && e.defaultPrevented && pil.textContent.includes('Installer l\'application'));
    pil.querySelector('.phi-go').click(); await attendre(10);
    t('clic : fenêtre d\'installation du navigateur ouverte, bouton retiré une fois installé', demande === 1 && !d.querySelector('.phi-pill'));
  }
  {
    const { w, d } = page(chrome);
    const e = new w.Event('beforeinstallprompt', { cancelable: true }); e.prompt = () => {}; e.userChoice = Promise.resolve({ outcome: 'dismissed' });
    w.dispatchEvent(e);
    d.querySelector('.phi-x').click();
    t('× : bouton retiré de la page', !d.querySelector('.phi-pill') && w.localStorage.getItem('ph_app_installee') === null);
    w.dispatchEvent(Object.assign(new w.Event('beforeinstallprompt', { cancelable: true }), { prompt() {}, userChoice: Promise.resolve({}) }));
    t('× : pas de nouveau bouton sur la même page', !d.querySelector('.phi-pill'));
  }
  {
    const { d } = page(iphone);
    await attendre(1600);
    const pil = d.querySelector('.phi-pill');
    t('iPhone (Safari) : bouton proposé', !!pil);
    pil.querySelector('.phi-go').click();
    const box = d.querySelector('.phi-ov');
    t('iPhone : marche à suivre Partager → « Sur l\'écran d\'accueil »', box && box.getAttribute('role') === 'dialog' && box.textContent.includes('Sur l\'écran d\'accueil') && box.textContent.includes('Partager'));
    box.querySelector('button').click();
    t('« J\'ai compris » ferme la marche à suivre', !d.querySelector('.phi-ov'));
  }
  {
    const { d } = page('Mozilla/5.0 (Windows NT 10.0) Gecko/20100101 Firefox/133.0');
    d.querySelector('a[href="#installer"]').click();
    t('autre navigateur : le lien du pied de page ouvre la marche à suivre générale', d.querySelector('.phi-ov') && d.querySelector('.phi-ov').textContent.includes('Chrome ou Edge'));
  }
  {
    const { d } = page(iphone, { installee: true });
    await attendre(1600);
    t('application déjà installée : ni bouton ni lien', !d.querySelector('.phi-pill') && d.querySelector('a[href="#installer"]').closest('li').style.display === 'none');
  }
  {
    const { d, enregistre } = page(iphone, { cadre: true });
    await attendre(1600);
    t('dans un cadre (démonstrations de l\'accueil) : rien', !d.querySelector('.phi-pill') && enregistre() === null);
  }
  {
    const { w, d } = page(chrome, { editeur: true });
    w.dispatchEvent(Object.assign(new w.Event('beforeinstallprompt', { cancelable: true }), { prompt() {}, userChoice: Promise.resolve({}) }));
    t('éditeurs plein écran : bouton proposé, placé au-dessus de la barre du bas', !!d.querySelector('.phi-pill') && /function placer\(/.test(lire('public/js/ph-installer.js')));
  }
  // D-096 : pastille absente quand l'application est installée, registre des vraies installations
  const reg = (opts) => {
    const w = new JSDOM('<body></body>', { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://x.test/' }).window, envois = [];
    Object.defineProperty(w.navigator, 'userAgent', { value: opts.ua, configurable: true });
    w.matchMedia = (q) => ({ matches: !!opts.dedans && q.includes('standalone') });
    if (opts.bip) { w.onbeforeinstallprompt = null; }
    if (opts.retenue) { w.localStorage.setItem('ph_app_installee', '1'); }
    if (opts.croix) { w.localStorage.setItem('ph_app_plus_tard', String(Date.now() + 1e9)); }
    w.fetch = async (u, o) => { const b = JSON.parse(o.body); envois.push(b); return { ok: true, json: async () => ({ installee: !!opts.connue }) }; };
    w.eval(lire('public/js/ph-installer.js'));
    return { w, d: w.document, envois };
  };
  const invite = (w, choix) => { const e = new w.Event('beforeinstallprompt', { cancelable: true }); e.prompt = () => {}; e.userChoice = Promise.resolve({ outcome: choix }); w.dispatchEvent(e); };
  {
    const { d, envois } = reg({ ua: chrome, bip: true }); await attendre(60);
    t('Chrome qui ne propose rien (application déjà installée) : aucune pastille, rien de compté', !d.querySelector('.phi-pill') && !envois.length);
  }
  {
    const { d, envois } = reg({ ua: iphone, connue: true }); await attendre(60);
    t('iPhone dont le compte ouvre déjà l\'application : aucune pastille', !d.querySelector('.phi-pill') && envois[0].etat === 'question');
    const b = reg({ ua: iphone, croix: true }); await attendre(60);
    t('croix : pastille absente pendant une semaine', !b.d.querySelector('.phi-pill'));
  }
  {
    const { w, d, envois } = reg({ ua: chrome, bip: true }); await attendre(20); invite(w, 'accepted');
    d.querySelector('.phi-go').click(); await attendre(20);
    t('clic et accord : rien de compté tant que le navigateur ne confirme pas', !envois.length && !!d.querySelector('.phi-barre'));
    d.querySelector('.phi-box button').click();
    t('fenêtre fermée avant la fin : le chargement reste en bas de l\'écran', /en cours/.test(d.querySelector('.phi-pill').textContent));
    w.dispatchEvent(new w.Event('appinstalled')); await attendre(1300);
    t('confirmation du navigateur : installation comptée et annoncée', envois.length === 1 && envois[0].etat === 'installee' && /^[0-9a-f-]{36}$/.test(envois[0].appareil) && /installée/.test(d.querySelector('.phi-pill').textContent));
  }
  {
    const { d, envois } = reg({ ua: chrome, bip: true, dedans: true }); await attendre(20);
    t('dans l\'application : ouverture comptée, aucune pastille', envois.map((x) => x.etat).join() === 'ouverte' && !d.querySelector('.phi-pill'));
    const b = reg({ ua: chrome, bip: true, retenue: true }); invite(b.w, 'dismissed'); await attendre(20);
    t('le navigateur repropose l\'installation : désinstallation signalée, pastille de retour', b.envois[0].etat === 'retiree' && !!b.d.querySelector('.phi-pill'));
  }
  {
    const src = lire('public/js/ph-installer.js');
    t('texte toujours inséré en texte (jamais en HTML)', !/innerHTML\s*=/.test(src));
  }
  console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`);
  process.exit(ko ? 1 : 0);
})();
