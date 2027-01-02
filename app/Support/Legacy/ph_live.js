(function(){
  if (window.PH_LIVE) return;

  /* ───────── 0) Temps d'affichage et erreurs, pour le centre de commandement (D-095) : une mesure par page, 3 erreurs au plus ───────── */
  if (window.top === window) {
    var envoyees = 0, mesurer = function(d){ d.p = location.pathname; try { fetch('/api/mesure', {method:'POST', keepalive:true, credentials:'same-origin', headers:{'Content-Type':'application/json'}, body:JSON.stringify(d)}).catch(function(){}); } catch(e){} };
    window.addEventListener('load', function(){ setTimeout(function(){ var n = performance.getEntriesByType && performance.getEntriesByType('navigation')[0]; if (n && n.loadEventStart > 0 && n.type !== 'back_forward') mesurer(n.deliveryType === 'navigational-prefetch' ? {ms:Math.round(n.loadEventStart), v:1} : {ms:Math.round(n.loadEventStart)}); }, 1500); });
    window.addEventListener('error', function(e){ if (!e.filename || e.filename.indexOf(location.origin) !== 0 || envoyees++ >= 3) return; mesurer({e:String(e.message).slice(0,300), l:e.filename.replace(location.origin,'') + ':' + e.lineno}); });
    window.addEventListener('unhandledrejection', function(e){ var r = e.reason; if (!(r instanceof Error) || /abort|failed to fetch|networkerror|load failed/i.test(r.name + r.message) || envoyees++ >= 3) return; mesurer({e:r.message.slice(0,300), l:((r.stack || '').match(/\/[\w\/.-]+\.js[^\s)]*:\d+/) || [''])[0]}); });
  }
  /* ───────── 0 bis) Clic sur un lien : un trait avance en haut de l'écran tant que la page suivante n'est pas là (D-118) ───────── */
  if (window.top === window) {
    var trait = null, finTrait = 0;
    var oterTrait = function(){ clearTimeout(finTrait); if (trait) { trait.remove(); trait = null; } };
    window.addEventListener('click', function(e){
      var a = e.target.closest && e.target.closest('a[href]');
      if (!a || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.origin !== location.origin
        || (a.pathname === location.pathname && a.search === location.search)) return;
      setTimeout(function(){
        if (e.defaultPrevented || trait) return;
        trait = document.createElement('div'); trait.setAttribute('aria-hidden', 'true');
        trait.style.cssText = 'position:fixed;top:0;left:0;height:3px;width:100%;z-index:2147483600;pointer-events:none;background:#173dff;box-shadow:0 0 0 1px rgba(255,255,255,.5);transform-origin:0 0';
        document.body.appendChild(trait);
        if (trait.animate) trait.animate([{transform:'scaleX(.06)'},{transform:'scaleX(.6)',offset:.25},{transform:'scaleX(.94)'}], {duration:6000, fill:'forwards', easing:'ease-out'});
        finTrait = setTimeout(oterTrait, 9000);        // téléchargement ou départ refusé : le trait s'en va
      }, 0);
    });
    window.addEventListener('pageshow', oterTrait);
  }
  var busy = false, pending = false, listeners = [];

  /* ───────── 1 a) Mise à jour en place : seul ce qui a changé est touché (images, vignettes et cadres restent affichés). Rend true si la page a changé. ───────── */
  function cle(n){
    if (n.nodeType !== 1) return '';
    if (n.id) return '#' + n.id;
    for (var i = 0; i < n.attributes.length; i++) { var a = n.attributes[i]; if (/^data-([a-z]+-)?id$/.test(a.name) && a.value) return n.tagName + a.name + a.value; }
    return '';
  }
  function memeSorte(a, b){ return a.nodeType === b.nodeType && (a.nodeType !== 1 || (a.tagName === b.tagName && cle(a) === cle(b))); }
  function fondre(l, n){
    var change = false;
    if (l.__phOte) return false;   // suppression en cours : reste cachée
    if (l.nodeType !== 1) { if (l.data !== n.data) { l.data = n.data; change = l.nodeType === 3; } return change; }
    var cadre = l.tagName === 'IFRAME' || l.tagName === 'IMG', i, a;
    if (cadre && n.hasAttribute('data-src') && !n.hasAttribute('src') && l.hasAttribute('src') && l.getAttribute('data-src') !== n.getAttribute('data-src')) l.setAttribute('src', n.getAttribute('data-src'));   // document modifié : sa vignette suit
    for (i = 0; i < n.attributes.length; i++) { a = n.attributes[i]; if (l.getAttribute(a.name) !== a.value) { l.setAttribute(a.name, a.value); change = true; } }
    for (i = l.attributes.length - 1; i >= 0; i--) { a = l.attributes[i].name; if (!n.hasAttribute(a) && !(cadre && (a === 'src' || a === 'style' || a === 'class'))) { l.removeAttribute(a); change = true; } }   // adresse et échelle posées par la page : gardées
    if (l.tagName === 'INPUT') { if (l.type !== 'file' && l.value !== n.value) l.value = n.value; if (l.checked !== n.checked) l.checked = n.checked; return change; }
    if (l.tagName === 'SCRIPT' || l.tagName === 'STYLE' || l.tagName === 'TEXTAREA') { if (l.textContent !== n.textContent) { l.textContent = n.textContent; change = true; } if (l.tagName === 'TEXTAREA') l.value = n.value; return change; }
    var nk = Array.prototype.slice.call(n.childNodes), parCle = {}, cur, k, v;
    Array.prototype.forEach.call(l.childNodes, function(c){ k = cle(c); if (k) parCle[k] = c; });
    var gardees = {}; nk.forEach(function(c){ k = cle(c); if (k) gardees[k] = 1; });
    cur = l.firstChild;
    nk.forEach(function(c){
      k = cle(c); v = null;
      while (cur && cle(cur) && !gardees[cle(cur)]) { v = cur.nextSibling; l.removeChild(cur); cur = v; change = true; }   // carte supprimée : elle seule s'en va
      if (k && parCle[k] && parCle[k].parentNode === l && parCle[k].tagName === c.tagName) { v = parCle[k]; if (v !== cur) { l.insertBefore(v, cur); change = true; } delete parCle[k]; }
      else if (!k && cur && memeSorte(cur, c)) v = cur;
      else { l.insertBefore(document.importNode(c, true), cur); change = true; return; }
      if (fondre(v, c)) change = true;
      cur = v.nextSibling;
    });
    while (cur) { v = cur.nextSibling; l.removeChild(cur); cur = v; change = true; }
    if (l.tagName === 'SELECT' && l.value !== n.value) l.value = n.value;
    return change;
  }

  /* ───────── 1) Zones data-live : mise à jour sans recharger ───────── */
  function refresh(){
    var regs = document.querySelectorAll('[data-live]');
    if (!regs.length) return Promise.resolve(false);
    // Une mise à jour demandée pendant une autre n'est plus perdue : elle est rejouée juste après.
    if (busy) { pending = true; return Promise.resolve(false); }
    busy = true;
    return fetch(location.pathname + location.search, {credentials:'same-origin', cache:'no-store', headers:{'X-Requested-With':'XMLHttpRequest','X-PH-Live':'1','Accept':'text/html'}})
      .then(function(r){ if (!r.ok) throw 0; return r.text(); })
      .then(function(html){
        var doc = new DOMParser().parseFromString(html, 'text/html'), changed = false;
        regs.forEach(function(el){
          var id = el.getAttribute('data-live'), nu = doc.querySelector('[data-live="'+id+'"]');
          if (!nu || nu.innerHTML === el.innerHTML) return;
          var a = document.activeElement;
          if (a && el.contains(a) && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) return;
          if (!fondre(el, nu)) return;
          changed = true;
          el.dispatchEvent(new CustomEvent('live:updated', {bubbles:true, detail:{id:id}}));
        });
        return changed;
      })
      .catch(function(){ return false; })
      .then(function(v){ busy = false; if (pending) { pending = false; setTimeout(refresh, 50); } return v; });
  }

  /* ───────── 2) Canal entre onglets (instantané, même navigateur) ───────── */
  var chan = null;
  try { chan = new BroadcastChannel('ph-live'); } catch(e){}
  function dispatchMsg(m){ listeners.forEach(function(f){ try{ f(m||{}); }catch(e){} }); }
  if (chan) chan.onmessage = function(e){ dispatchMsg(e.data); };
  window.addEventListener('storage', function(e){
    if (e.key === 'ph-live-msg' && e.newValue) { try { dispatchMsg(JSON.parse(e.newValue)); } catch(x){} }
  });
  function broadcast(m){
    m = m || {}; m.t = Date.now();
    try { if (chan) chan.postMessage(m); } catch(e){}
    try { localStorage.setItem('ph-live-msg', JSON.stringify(m)); } catch(e){}
  }
  function onMessage(f){ listeners.push(f); }
  onMessage(function(m){ if (m.kind === 'offres' || m.kind === 'portfolio' || m.kind === 'cv' || m.kind === 'lettre') refresh(); });

  /* ───────── 3) Surveillance d'une zone (offres d'emploi) ───────── */
  function watch(o){
    var last = null, n = 0, every = o.every || 10, impEvery = o.importEvery || 60;
    var perImp = Math.max(1, Math.round(impEvery / every));
    function tick(){
      if (document.hidden) return;
      var sep = o.url.indexOf('?') > -1 ? '&' : '?';
      var url = o.url + (n++ % perImp === 0 ? sep + 'imp=1' : '');
      fetch(url, {credentials:'same-origin', cache:'no-store', headers:{'X-Requested-With':'XMLHttpRequest'}})
        .then(function(r){ return r.json(); })
        .then(function(d){
          if (!d || !d.success) return;
          var ch = (last !== null && d.v !== last) || d.nouvelles > 0;
          last = d.v; if (ch) refresh();
        }).catch(function(){});
    }
    tick(); setInterval(tick, every * 1000);
    document.addEventListener('visibilitychange', function(){ if (!document.hidden) tick(); });
    onMessage(function(m){ if (m.kind === 'offres') tick(); });
  }

  /* ───────── 4) Page ouverte dans un autre onglet (portfolio / CV / aperçu) ───────── */
  var SKIP = {SCRIPT:1, NOSCRIPT:1, LINK:1, META:1, TITLE:1, TEMPLATE:1};
  function kids(n){
    return Array.prototype.filter.call(n.childNodes, function(c){
      return c.nodeType === 1 || (c.nodeType === 3 && c.data.trim() !== '');
    });
  }
  function classMerge(b, n, l){
    var bs = (b.getAttribute('class')||'').split(/\s+/).filter(Boolean), ns = (n.getAttribute('class')||'').split(/\s+/).filter(Boolean);
    var cur = (l.getAttribute('class')||'').split(/\s+/).filter(Boolean);
    bs.forEach(function(c){ if (ns.indexOf(c) < 0) { var i = cur.indexOf(c); if (i > -1) cur.splice(i, 1); } });   // retirées côté serveur
    ns.forEach(function(c){ if (bs.indexOf(c) < 0 && cur.indexOf(c) < 0) cur.push(c); });                           // ajoutées côté serveur
    var v = cur.join(' '); if (v !== (l.getAttribute('class')||'')) { if (v) l.setAttribute('class', v); else l.removeAttribute('class'); }
    // les classes ajoutées par le JavaScript de la page (animations…) sont conservées
  }
  function attrs(b, n, l){
    var seen = {};
    Array.prototype.forEach.call(n.attributes, function(a){
      seen[a.name] = 1;
      if (a.name === 'class') return classMerge(b, n, l);
      if (b.getAttribute(a.name) !== a.value && l.getAttribute(a.name) !== a.value) l.setAttribute(a.name, a.value);
    });
    Array.prototype.forEach.call(b.attributes, function(a){
      if (!seen[a.name] && a.name !== 'class' && l.hasAttribute(a.name)) l.removeAttribute(a.name);
    });
    if (!n.hasAttribute('class') && b.hasAttribute('class')) classMerge(b, n, l);
  }
  /* Fusion à trois : b = version serveur précédente, n = nouvelle version serveur, l = page affichée */
  function patch(b, n, l){
    if (!l) return;
    if (b.nodeType !== n.nodeType || (b.nodeType === 1 && b.tagName !== n.tagName) || (l.nodeType !== n.nodeType)) {
      if (l.parentNode && !(n.nodeType === 1 && SKIP[n.tagName])) l.parentNode.replaceChild(document.importNode(n, true), l);
      return;
    }
    if (n.nodeType === 3) { if (b.data !== n.data) l.data = n.data; return; }
    if (n.nodeType !== 1 || SKIP[n.tagName]) return;
    if (n.tagName === 'STYLE') { if (b.textContent !== n.textContent) l.textContent = n.textContent; return; }
    attrs(b, n, l);
    var bk = kids(b), nk = kids(n), lk = kids(l);
    if (bk.length === nk.length && lk.length === bk.length) {
      for (var i = 0; i < nk.length; i++) patch(bk[i], nk[i], lk[i]);
    } else if (b.innerHTML !== n.innerHTML) {
      var keep = Array.prototype.filter.call(l.childNodes, function(c){ return c.nodeType === 1 && c.tagName === 'SCRIPT'; });
      while (l.firstChild) l.removeChild(l.firstChild);
      Array.prototype.forEach.call(n.childNodes, function(c){ if (!(c.nodeType === 1 && c.tagName === 'SCRIPT')) l.appendChild(document.importNode(c, true)); });
      keep.forEach(function(s){ l.appendChild(s); });
    }
  }
  /** Rend false si la page n'a plus la même construction : elle est alors remplacée en entier (relais). */
  function patchDocument(base, nd){
    var y = window.scrollY;
    // styles du <head> (couleurs, modèle…)
    var bs = base.head.querySelectorAll('style'), ns = nd.head.querySelectorAll('style'), ls = document.head.querySelectorAll('style');
    if (bs.length === ns.length && ls.length >= ns.length) {
      var off = ls.length - ns.length;   // styles ajoutés par des scripts : on aligne par la fin
      for (var i = 0; i < ns.length; i++) if (bs[i].textContent !== ns[i].textContent) ls[off + i].textContent = ns[i].textContent;
    }
    if (nd.title && nd.title !== document.title) document.title = nd.title;
    attrs(base.documentElement, nd.documentElement, document.documentElement);
    attrs(base.body, nd.body, document.body);
    var bk = kids(base.body), nk = kids(nd.body), lk = kids(document.body), fait = false;
    if (bk.length === nk.length && lk.length >= bk.length) {
      // le JavaScript de la page peut avoir ajouté des éléments : on repère les nôtres par leur position d'origine
      var map = [], j = 0;
      lk.forEach(function(el){ if (j < bk.length && el.tagName === bk[j].tagName) { map.push(el); j++; } });
      if (map.length === bk.length) { for (var k = 0; k < nk.length; k++) patch(bk[k], nk[k], map[k]); fait = true; }
    }
    window.scrollTo(0, y);
    document.dispatchEvent(new CustomEvent('ph:livepatched'));
    return fait;
  }
  /* ── Relais (D-120) : autre modèle choisi, ou construction différente. La nouvelle page entière (styles et scripts compris) se charge
     dans un cadre plein écran, invisible ; une fois prête elle passe devant, en fondu. Adresse inchangée, aucun rechargement visible. */
  function dansRelais(){ try { return window.parent !== window && !!window.frameElement && window.frameElement.hasAttribute('data-ph-relais'); } catch(e){ return false; } }
  function relais(y, fini){
    if (dansRelais()) { try { window.parent.PHRelais(y, fini); } catch(e){ fini(false); } return; }
    var vieux = document.querySelector('iframe[data-ph-relais]'), f = document.createElement('iframe'), clos = false;
    f.setAttribute('data-ph-relais', ''); f.title = document.title; f.setAttribute('allow', 'fullscreen; autoplay; clipboard-write');
    f.style.cssText = 'position:fixed!important;inset:0!important;width:100%!important;height:100%!important;border:0!important;margin:0!important;max-width:none!important;z-index:2147483000;background:transparent;opacity:0;pointer-events:none;transition:opacity .35s';
    function fin(ok){
      if (clos) return; clos = true; clearTimeout(garde);
      if (!ok) { f.remove(); fini(false); return; }
      var w = f.contentWindow;
      try { w.scrollTo(0, y || 0); document.title = w.document.title || document.title; } catch(e){}
      f.style.opacity = '1'; f.style.pointerEvents = 'auto';
      setTimeout(function(){
        if (vieux) vieux.remove(); else vider(f);
        try { w.focus(); } catch(e){}
      }, 400);
      fini(true);
    }
    var garde = setTimeout(function(){ fin(false); }, 20000);
    f.onload = function(){ var d = null; try { d = f.contentDocument; } catch(e){} fin(!!(d && d.body && d.body.children.length && f.contentWindow.__PH_DIRECT)); };
    f.src = location.pathname + (location.search ? location.search + '&' : '?') + 'direct=1';
    document.body.appendChild(f);
  }
  /* L'ancienne page, cachée derrière le relais : animations et minuteries arrêtées, contenu retiré. */
  function vider(f){
    var t = setTimeout(function(){}, 0); while (t > 0) { clearTimeout(t); clearInterval(t); t--; }
    window.requestAnimationFrame = function(){ return 0; };
    Array.prototype.slice.call(document.body.childNodes).forEach(function(n){ if (n !== f) n.remove(); });
    document.documentElement.style.overflow = 'hidden';
    // impression : tout le document, pas seulement l'écran visible
    window.addEventListener('beforeprint', function(){ var c = document.querySelector('iframe[data-ph-relais]'); try { c.style.setProperty('position', 'absolute', 'important'); c.style.setProperty('height', c.contentDocument.documentElement.scrollHeight + 'px', 'important'); document.documentElement.style.overflow = ''; } catch(e){} });
    window.addEventListener('afterprint', function(){ var c = document.querySelector('iframe[data-ph-relais]'); if (c) { c.style.setProperty('position', 'fixed', 'important'); c.style.setProperty('height', '100%', 'important'); } document.documentElement.style.overflow = 'hidden'; });
  }
  window.PHRelais = relais;
  if (dansRelais()) {
    window.__PH_DIRECT = true;
    try { history.replaceState(null, '', location.pathname + location.search.replace(/[?&]direct=1$/, '') + location.hash); } catch(e){}
    // un lien qui quitte la page la quitte vraiment (pas seulement le cadre)
    document.addEventListener('click', function(e){
      var a = e.target.closest && e.target.closest('a[href]');
      if (a && !a.target && !(a.pathname === location.pathname && a.origin === location.origin && a.hash)) a.target = '_top';
    }, true);
  }
  function initDoc(){
    var p = location.pathname, m = p.match(/^(.*)\/(portfolio|portfolio-preview|cv)\/([^\/?#]+)\/?$/), im = p.match(/^(.*)\/utilisateur\/(?:cv|lettres)\/(\d+)\/preview\/?$/), lettre = /\/lettres\//.test(p);
    if (!m && !im) return;
    // Lien public (portfolio / CV) : actif pour TOUS les visiteurs ; l'aperçu par identifiant exige une session.
    if (im && !window.__PH_AUTH) return;
    var basePath = m ? m[1] : im[1], kind = m ? (m[2] === 'cv' ? 'cv' : 'portfolio') : (lettre ? 'lettre' : 'cv');
    var slug = m ? decodeURIComponent(m[3]) : '', id = im ? im[2] : '';
    var lastV = null, lastM = null, base = null, busy = false, started = false, timer = null, lastChange = Date.now();
    function vurl(){ return basePath + '/api/live/version?k=' + kind + (slug ? '&s=' + encodeURIComponent(slug) : '&i=' + id); }
    function getV(){ return fetch(vurl(), {credentials:'same-origin', cache:'no-store'}).then(function(r){ return r.json(); }); }
    function getDoc(){
      return fetch(location.href, {credentials:'same-origin', cache:'no-store', headers:{'X-PH-Live':'1','Accept':'text/html'}})
        .then(function(r){ return r.text().then(function(h){ return {ok: r.ok, status: r.status, doc: new DOMParser().parseFromString(h, 'text/html')}; }); });
    }
    /* Rythme : 2 s pendant 2 minutes, puis 4 s, puis 6 s si rien ne bouge (ménage le serveur avec beaucoup de visiteurs). */
    function delay(){ var idle = Date.now() - lastChange; return idle < 120000 ? 2000 : (idle < 600000 ? 4000 : 6000); }
    /* Page supprimée, dépubliée ou bloquée : son message prend la place du contenu, sans rechargement (D-082). */
    function remplacer(nd){
      var t = setTimeout(function(){}, 0); while (t > 0) { clearTimeout(t); clearInterval(t); t--; }   // animations de l'ancienne page
      Array.prototype.forEach.call(document.querySelectorAll('head style, head link[rel="stylesheet"]'), function(e){ e.remove(); });
      Array.prototype.forEach.call(nd.head.querySelectorAll('style:not(#ph-voile), link[rel="stylesheet"]'), function(e){ document.head.appendChild(document.importNode(e, true)); });
      ['class', 'style', 'data-theme'].forEach(function(a){ [[document.documentElement, nd.documentElement], [document.body, nd.body]].forEach(function(c){
        if (c[1].hasAttribute(a)) c[0].setAttribute(a, c[1].getAttribute(a)); else if (a !== 'data-theme') c[0].removeAttribute(a); }); });
      document.body.innerHTML = nd.body.innerHTML; document.title = nd.title || document.title; window.scrollTo(0, 0);
    }
    function schedule(){ clearTimeout(timer); timer = setTimeout(check, delay()); }
    function wake(){ lastChange = Date.now(); setTimeout(check, 150); }
    function check(){
      if (!started || busy || lastV === null || document.hidden) { schedule(); return; }
      busy = true;
      getV().then(function(d){
        if (!d || !d.success || d.v === lastV) { busy = false; schedule(); return; }
        // relais : la page arrive entière et se surveille elle-même ; en cas d'échec, nouvel essai au passage suivant
        function remplacerPage(y){ relais(y, function(ok){ if (ok) { started = false; clearTimeout(timer); return; } busy = false; schedule(); }); }
        if (!d.blocked && (base === null || (lastM && d.m && d.m !== lastM))) { remplacerPage(0); return; }
        return getDoc().then(function(r){
          lastV = d.v; lastChange = Date.now();
          // La page est devenue indisponible (bloquée, dépubliée, supprimée) ou vient de redevenir disponible :
          // la mise en page est entièrement différente.
          if (!r.ok) { base = null; remplacer(r.doc); busy = false; schedule(); return; }
          var suite = true;
          try { suite = patchDocument(base, r.doc); } catch(e){ suite = false; if (window.console) console.warn('live patch', e); }
          if (!suite) { remplacerPage(window.scrollY); return; }   // section ajoutée ou retirée : même endroit de la page
          base = r.doc; busy = false; schedule();
        });
      }).catch(function(){ busy = false; schedule(); });
    }
    Promise.all([getV(), getDoc()]).then(function(r){
      if (r[0] && r[0].success) { lastV = r[0].v; lastM = r[0].m || null; }
      base = r[1].ok ? r[1].doc : null;   // page « indisponible » : pas de fusion possible, on rechargera dès qu'elle change
      if (!r[1].ok && r[1].doc.title !== document.title) remplacer(r[1].doc);   // supprimée pendant le chargement
      started = true; schedule();
    }).catch(function(){});
    onMessage(function(msg){
      if (msg.kind !== kind) return;
      // le lien public a changé (nom modifié) : on suit le nouveau lien sans recharger
      if (slug && msg.old && msg.slug && msg.old === slug && msg.slug !== msg.old) {
        slug = msg.slug;
        try { history.replaceState(null, '', p.replace(/[^\/]+\/?$/, encodeURIComponent(slug))); } catch(e){}
      }
      wake();
    });
    document.addEventListener('visibilitychange', function(){ if (!document.hidden) wake(); });
    window.addEventListener('focus', wake);
    window.addEventListener('online', wake);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initDoc); else initDoc();


  /* ───────── 5) Rafraîchissement ciblé (ajouté à la migration Laravel) ─────────
     PH_LIVE.swap(['#liste', '.stats'], {url}) : récupère la page (ou l'URL donnée), remplace le contenu des zones
     indiquées, sans recharger la page ni perdre l'état du JavaScript. Retourne {changed, doc, html}. */
  function swap(selectors, opt){
    opt = opt || {};
    var url = opt.url || (location.pathname + location.search);
    return fetch(url, {credentials:'same-origin', cache:'no-store', headers:{'X-Requested-With':'XMLHttpRequest','X-PH-Live':'1','Accept':'text/html'}})
      .then(function(r){ if (!r.ok) throw 0; return r.text(); })
      .then(function(html){
        var doc = new DOMParser().parseFromString(html, 'text/html'), changed = false;
        (selectors || []).forEach(function(sel){
          var olds = document.querySelectorAll(sel), news = doc.querySelectorAll(sel);
          olds.forEach(function(el, i){
            var nu = news[i]; if (!nu || nu.innerHTML === el.innerHTML) return;
            var a = document.activeElement;
            if (!opt.force && a && el.contains(a) && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) return;
            if (!fondre(el, nu)) return;
            changed = true;
            el.dispatchEvent(new CustomEvent('live:updated', {bubbles:true, detail:{selector:sel}}));
          });
        });
        return {changed: changed, doc: doc, html: html};
      });
  }


  /* ───────── 6) Formulaires envoyés sur place (ajouté à la migration Laravel) ─────────
     <form method="POST" data-ph-ajax data-ph-regions=".content">  : le formulaire est envoyé en arrière-plan,
     la réponse remplace seulement les zones indiquées (onglet actif conservé) ; aucun rechargement de page. */
  function tabState(root){
    var st = {panels: [], tabs: []};
    root.querySelectorAll('.tab-panel').forEach(function(el, i){ if (el.classList.contains('active')) st.panels.push(i); });
    root.querySelectorAll('.stab, .tab-btn, .tab').forEach(function(el, i){ if (el.classList.contains('active')) st.tabs.push(i); });
    return st;
  }
  function restoreTabs(root, st){
    var panels = root.querySelectorAll('.tab-panel'), tabs = root.querySelectorAll('.stab, .tab-btn, .tab');
    if (st.panels.length) { panels.forEach(function(el, i){ el.classList.toggle('active', st.panels.indexOf(i) > -1); }); }
    if (st.tabs.length) { tabs.forEach(function(el, i){ el.classList.toggle('active', st.tabs.indexOf(i) > -1); }); }
  }
  document.addEventListener('submit', function(e){
    var f = e.target;
    if (!f || !f.matches || !f.matches('form[data-ph-ajax]')) return;
    e.preventDefault();
    var fd = new FormData(f);
    if (e.submitter && e.submitter.name) fd.append(e.submitter.name, e.submitter.value);
    var btn = e.submitter || f.querySelector('button[type=submit],button:not([type])');
    if (btn) btn.disabled = true;
    fetch(f.getAttribute('action') || (location.pathname + location.search), {method:'POST', body:fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest','X-PH-Live':'1','Accept':'text/html'}})
      .then(function(r){ return r.text(); })
      .then(function(html){
        var doc = new DOMParser().parseFromString(html, 'text/html');
        (f.getAttribute('data-ph-regions') || '.content').split(',').forEach(function(sel){
          sel = sel.trim();
          var o = document.querySelector(sel), n = doc.querySelector(sel);
          if (!o || !n) return;
          var st = tabState(o);
          o.innerHTML = n.innerHTML;
          restoreTabs(o, st);
          if (f.hasAttribute('data-ph-scripts')) runScripts(o);
          o.dispatchEvent(new CustomEvent('live:updated', {bubbles:true, detail:{selector:sel}}));
        });
        if (f.hasAttribute('data-ph-scripts')) doc.querySelectorAll('script[data-ph-rerun]').forEach(function(old){ var sc = document.createElement('script'); sc.textContent = old.textContent; document.body.appendChild(sc); document.body.removeChild(sc); });
        if (typeof window.phAfterAjax === 'function') window.phAfterAjax(f);
      })
      .catch(function(){ f.removeAttribute('data-ph-ajax'); f.submit(); })
      .then(function(){ if (btn && document.contains(btn)) btn.disabled = false; });
  });


  /* ───────── 7) Navigation douce (ajouté à la migration Laravel) ─────────
     PH_LIVE.softNav(url, {regions:['.content']}) : charge la page demandée en arrière-plan, remplace les zones indiquées,
     ré-exécute leurs scripts (graphiques…) et ceux marqués data-ph-rerun, met à jour l'adresse (pushState) — sans rechargement. */
  /* Un script après l'autre, comme au chargement d'une page : un fichier (D-122) est attendu avant le suivant. */
  function runScripts(zone){
    var l = Array.prototype.slice.call(zone.querySelectorAll('script'));
    (function suite(){
      var old = l.shift(); if (!old) return;
      if (!old.parentNode) return suite();
      var s = document.createElement('script');
      if (old.src) { s.onload = s.onerror = suite; s.src = old.src; old.parentNode.replaceChild(s, old); return; }
      if (old.type) s.type = old.type;
      s.textContent = old.textContent; old.parentNode.replaceChild(s, old); suite();
    })();
  }
  function applyDoc(doc, regions, exec){
    regions.forEach(function(sel){
      var o = document.querySelector(sel), n = doc.querySelector(sel);
      if (!o || !n) throw new Error('zone ' + sel);
      var st = tabState(o);
      o.innerHTML = n.innerHTML;
      restoreTabs(o, st);
      if (exec) runScripts(o);
      o.dispatchEvent(new CustomEvent('live:updated', {bubbles:true, detail:{selector:sel}}));
    });
    if (exec) doc.querySelectorAll('script[data-ph-rerun]').forEach(function(old){
      var s = document.createElement('script'); s.textContent = old.textContent; document.body.appendChild(s); document.body.removeChild(s);
    });
    if (doc.title) document.title = doc.title;
  }
  function softNav(url, opt){
    opt = opt || {};
    return fetch(url, {credentials:'same-origin', cache:'no-store', headers:{'X-Requested-With':'XMLHttpRequest','X-PH-Live':'1','Accept':'text/html'}})
      .then(function(r){ if (!r.ok) throw new Error('http'); return r.text(); })
      .then(function(html){
        applyDoc(new DOMParser().parseFromString(html, 'text/html'), opt.regions || ['.content'], opt.scripts !== false);
        if (opt.push !== false) history.pushState({phSoft:1}, '', url);
      })
      .catch(function(){ location.href = url; });
  }

  window.addEventListener('pageshow', function(e){ if (e.persisted) location.reload(); });
  document.addEventListener('visibilitychange', function(){ if (!document.hidden) refresh(); });
  window.phLiveSwap = function(sels, opt){ var o = {force: true}; for (var k in (opt||{})) o[k] = opt[k]; return swap(sels, o).catch(function(){ location.reload(); }); };
  /* Suppression confirmée : l'élément disparaît tout de suite ; la fonction rendue le remet si le serveur refuse. */
  window.phOter = function(el){ if (!el) return function(){}; var d = el.style.display; el.style.display = 'none'; el.__phOte = true; return function(){ el.style.display = d; el.__phOte = false; }; };
  window.PH_LIVE = {softNav: softNav, applyDoc: applyDoc, swap: swap, refresh: refresh, watch: watch, broadcast: broadcast, onMessage: onMessage, _patchDocument: patchDocument};
})();
/* ───────── D-060 : boutons verrouillés pendant leur action ─────────
   Un bouton cliqué qui lance une requête d'écriture (POST, PUT, PATCH, DELETE) reste inactif jusqu'à la réponse
   (60 s au plus) : un second clic est ignoré, pas de double création, de double paiement ni de double envoi.
   Un formulaire envoyé normalement (sans JavaScript) ne part qu'une fois. Les clics qui ne lancent pas d'écriture
   (onglets, fermer, annuler/rétablir, +/−) ne sont jamais bloqués. Exclusion : data-ph-libre sur le bouton ou un parent. */
(function(){
  if (window.__phVerrou) return;
  window.__phVerrou = true;
  var DUREE_MAX = 60000, FENETRE = 120, courant = null, courantT = 0;
  var SEL = 'button, input[type=submit], input[type=button], [role=button]';

  function occupe(b){ return b && b.getAttribute && b.getAttribute('data-ph-occupe') === '1'; }
  function verrouiller(b){
    if (!b || occupe(b)) return;
    b.setAttribute('data-ph-occupe', '1'); b.setAttribute('aria-busy', 'true'); b.classList.add('ph-occupe');
    b.__phN = 0; b.__phMax = setTimeout(function(){ liberer(b, true); }, DUREE_MAX);
  }
  function liberer(b, force){
    if (!b) return;
    if (!force && --b.__phN > 0) return;
    clearTimeout(b.__phMax);
    b.removeAttribute('data-ph-occupe'); b.removeAttribute('aria-busy'); b.classList.remove('ph-occupe');
  }
  function boutonDuClic(){ return courant && (Date.now() - courantT) < FENETRE && document.contains(courant) ? courant : null; }
  function ecriture(m){ m = String(m || 'GET').toUpperCase(); return m !== 'GET' && m !== 'HEAD' && m !== 'OPTIONS'; }
  function suivre(b){ verrouiller(b); b.__phN = (b.__phN || 0) + 1; var debut = Date.now();
    return function(){ var reste = 250 - (Date.now() - debut); setTimeout(function(){ liberer(b); }, reste > 0 ? reste : 0); }; }

  if (!document.getElementById('ph-verrou-css')) {
    var st = document.createElement('style'); st.id = 'ph-verrou-css';
    st.textContent = '.ph-occupe{cursor:progress!important;opacity:.65;pointer-events:none}';
    (document.head || document.documentElement).appendChild(st);
  }

  // 1) Clic : un bouton occupé ignore les clics ; sinon il devient « le bouton du clic » pendant un court instant.
  document.addEventListener('click', function(e){
    var b = e.target && e.target.closest ? e.target.closest(SEL) : null;
    if (!b) return;
    if (occupe(b)) { e.preventDefault(); e.stopImmediatePropagation(); return; }
    if (b.closest('[data-ph-libre]') || b.disabled) return;
    // Boutons faits pour être cliqués à la suite (annuler/rétablir, zoom, +/−, flèches) : jamais verrouillés.
    var nom = ((b.id || '') + ' ' + (typeof b.className === 'string' ? b.className : '') + ' ' + (b.getAttribute('aria-label') || '') + ' ' + (b.getAttribute('title') || '')).toLowerCase();
    if (/(undo|redo|annuler|r[ée]tablir|zoom|incr|decr|plus|moins|monter|descendre|fl[eè]che|arrow|prev|next|suivant|pr[ée]c[ée]dent)/.test(nom) || /^[+−\-]$/.test((b.textContent || '').trim())) return;
    courant = b; courantT = Date.now();
  }, true);

  // 2) fetch : une écriture lancée juste après le clic verrouille le bouton jusqu'à la réponse.
  if (window.fetch) {
    var f0 = window.fetch;
    window.fetch = function(entree, opt){
      var m = (opt && opt.method) || (entree && typeof entree === 'object' && entree.method) || 'GET';
      var b = ecriture(m) ? boutonDuClic() : null;
      var p = f0.apply(this, arguments);
      if (b) { var fin = suivre(b); p.then(fin, fin); }
      return p;
    };
  }
  // 3) XMLHttpRequest (anciens scripts, envois de fichiers).
  if (window.XMLHttpRequest) {
    var o0 = XMLHttpRequest.prototype.open, s0 = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function(m){ this.__phM = m; return o0.apply(this, arguments); };
    XMLHttpRequest.prototype.send = function(){
      var b = ecriture(this.__phM) ? boutonDuClic() : null;
      if (b) { var fin = suivre(b); this.addEventListener('loadend', fin); }
      return s0.apply(this, arguments);
    };
  }
  // 4) Formulaire envoyé sans JavaScript : un seul envoi (le bouton est verrouillé, un second envoi est ignoré).
  document.addEventListener('submit', function(e){
    var form = e.target;
    if (!form || e.defaultPrevented || form.closest('[data-ph-libre]')) return;   // envoi pris en charge par un script
    if (form.__phEnvoye && Date.now() - form.__phEnvoye < 15000) { e.preventDefault(); return; }
    var b = e.submitter || form.querySelector('[type=submit]');
    // Décision après la fin de l'événement : un script inscrit plus tard peut encore l'annuler (envoi en JavaScript).
    setTimeout(function(){
      if (e.defaultPrevented) return;
      form.__phEnvoye = Date.now();
      if (b) { verrouiller(b); setTimeout(function(){ liberer(b, true); }, 15000); }   // après le départ (la valeur du bouton est envoyée)
    }, 0);
  });
  window.addEventListener('pageshow', function(){
    Array.prototype.forEach.call(document.querySelectorAll('[data-ph-occupe]'), function(b){ liberer(b, true); });
    Array.prototype.forEach.call(document.forms, function(f){ f.__phEnvoye = 0; });
  });
  window.PHVerrou = { verrouiller: verrouiller, liberer: function(b){ liberer(b, true); } };
})();
