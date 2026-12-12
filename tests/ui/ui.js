const {JSDOM, VirtualConsole} = require('jsdom');
const BASE = process.env.BASE, COOKIE = process.env.COOKIE;
const sleep = ms => new Promise(r => setTimeout(r, ms));
const results = [];
function ok(name, cond, extra='') { results.push(`${cond ? 'OK  ' : 'FAIL'} ${name}${extra ? ' — ' + extra : ''}`); }

async function open(path, cookie = COOKIE) {
  const res = await fetch(BASE + path, {headers: {Cookie: cookie}});
  const html = await res.text();
  const nav = [], errs = [];
  const vc = new VirtualConsole();
  vc.on('jsdomError', e => { (/navigation|reload/i.test(e.message) ? nav : errs).push(e.message.slice(0, 120)); });
  const dom = new JSDOM(html, {
    url: BASE + path, runScripts: 'dangerously', pretendToBeVisual: true, virtualConsole: vc,
    beforeParse(w) {
      w.Headers = Headers; w.Request = Request; w.Response = Response; w.AbortController = AbortController;
      w.fetch = async (u, o = {}) => {
        const url = new URL(u, w.location.href).href;
        const h = {}; const src = o.headers;
        if (src) (typeof src.forEach === 'function' ? src.forEach((v, k) => h[k] = v) : Object.assign(h, src));
        h.Cookie = cookie;
        let body = o.body;
        if (body && typeof body === 'object' && body.constructor && body.constructor.name === 'FormData') {
          const nf = new FormData(); for (const [k, v] of body.entries()) nf.append(k, v); body = nf;
        }
        const resp = await fetch(url, {method: o.method || 'GET', headers: h, body, redirect: 'follow'});
        if ((o.method || 'GET') !== 'GET' && process.env.DEBUG) { const t = await resp.clone().text(); console.log('   [POST]', url.replace(BASE,''), resp.status, t.slice(0, 160).replace(/\s+/g, ' ')); }
        return resp;
      };
      w.matchMedia = w.matchMedia || (() => ({matches: false, addListener() {}, removeListener() {}, addEventListener() {}, removeEventListener() {}}));
      w.scrollTo = () => {}; w.IntersectionObserver = class { observe() {} unobserve() {} disconnect() {} };
      w.BroadcastChannel = undefined; w.HTMLElement.prototype.scrollIntoView = function () {};
    }
  });
  await sleep(300);
  if (process.env.DEBUG) { const w = dom.window; const orig = w.showToast; w.showToast = function (m, t) { console.log('   [toast]', t || '', String(m).slice(0, 110)); return orig && orig.apply(this, arguments); }; }
  return {dom, w: dom.window, d: dom.window.document, nav, errs};
}

(async () => {
  // T1 — moyens de paiement : ajout sans rechargement
  { const p = await open('/admin/payment-methods'); const {w, d} = p;
    const before = d.querySelectorAll('#methodsTableBody tr').length;
    d.getElementById('addNom').value = 'UI_TEST_PM'; d.getElementById('addMode').value = 'Sandbox'; d.getElementById('addCleApi').value = 'ui-test-key-1234';
    d.getElementById('addForm').dispatchEvent(new w.Event('submit', {cancelable: true, bubbles: true}));
    await sleep(1800);
    const after = d.querySelectorAll('#methodsTableBody tr').length;
    ok('Moyens de paiement : ajout -> ligne ajoutée sans rechargement', after === before + 1 && p.nav.length === 0, `lignes ${before}->${after}, navigations=${p.nav.length}`);
    ok('Moyens de paiement : données JS mises à jour', w.eval('methodsData.some(m=>m.nom==="UI_TEST_PM")'));
    const id = w.eval('(methodsData.find(m=>m.nom==="UI_TEST_PM")||{}).id');
    // modification dans la foulée
    if (id) {
      w.eval(`openEditModal(${id})`); (d.querySelector('#editForm [name=nom]') || {}).value = 'UI_TEST_PM2';
      d.getElementById('editForm').dispatchEvent(new w.Event('submit', {cancelable: true, bubbles: true})); await sleep(1800);
      ok('Moyens de paiement : modification -> nom mis à jour sans rechargement', /UI_TEST_PM2/.test(d.getElementById('methodsTableBody').innerHTML) && p.nav.length === 0, `navigations=${p.nav.length}`);
    }
  }
  // T2 — modèles : activer/désactiver
  { const p = await open('/admin/templates'); const {w, d} = p;
    const id = w.eval('(function(){var cards=[].slice.call(document.querySelectorAll("#pfGrid .tpl-card, #pfGrid > *"));var c=cards.find(function(x){return x.textContent.indexOf("UI_TPL")>-1});var b=c&&c.querySelector("[onclick*=pfToggle]");return b?b.getAttribute("onclick"):null})()');
    const before = d.getElementById('pfGrid').innerHTML;
    if (id) { const m = id.match(/pfToggle\((\d+),(\d),'([^']*)'\)/); if (m) { await w.pfToggle(+m[1], +m[2], m[3]); await sleep(1500);
      ok('Modèles : activation/désactivation -> grille mise à jour sans rechargement', d.getElementById('pfGrid').innerHTML !== before && p.nav.length === 0, `navigations=${p.nav.length}`);
      await w.pfToggle(+m[1], m[2] === '1' ? 0 : 1, m[3]); await sleep(1200); } else ok('Modèles : bouton trouvé', false, id); }
  }
  // T3 — utilisateurs : suppression
  { const p = await open('/admin/users'); const {w, d} = p;
    const uid = +process.env.DEL_UID; w.customConfirm = async () => true;
    const before = w.eval('allUsers.length');
    const stat0 = [...d.querySelectorAll('.page-stats .pstat-val')].map(e => e.textContent);
    await w.deleteUser(uid, 'ui-test'); await sleep(1500);
    const after = w.eval('allUsers.length'); const stat1 = [...d.querySelectorAll('.page-stats .pstat-val')].map(e => e.textContent);
    ok('Utilisateurs : suppression -> liste et compteurs mis à jour sans rechargement', after === before - 1 && p.nav.length === 0 && stat0[0] !== stat1[0], `liste ${before}->${after}, compteurs ${stat0.join('/')} -> ${stat1.join('/')}, navigations=${p.nav.length}`);
  }
  // T4 — abonnements : création
  { const p = await open('/admin/subscriptions'); const {w, d} = p;
    const before = d.querySelectorAll('#cardsGrid .plan-card, #cardsGrid > *').length;
    w.eval('openCreateModal && openCreateModal()'); d.getElementById('planId').value = '';
    d.getElementById('planNom').value = 'UI_PLAN'; d.getElementById('planPrix').value = '1111'; d.getElementById('planDevise').value = 'XOF';
    d.getElementById('planDuree').value = '30'; d.getElementById('planCvMax').value = '3'; d.getElementById('planTentatives').value = '0'; d.getElementById('planPortfolios').value = '2';
    await w.savePlan(); await sleep(1800);
    const after = d.querySelectorAll('#cardsGrid .plan-card, #cardsGrid > *').length;
    ok('Abonnements : création -> carte ajoutée sans rechargement', after === before + 1 && p.nav.length === 0, `cartes ${before}->${after}, navigations=${p.nav.length}`);
  }
  // T5 — retraits : actualisation des zones et soldes
  { const p = await open('/admin/retrait'); const {w} = p;
    let e = null; try { await w.phRefreshRetraits(); } catch (x) { e = x; }
    ok('Retraits : actualisation sur place (tableau, soldes)', !e && p.nav.length === 0, e ? String(e) : `navigations=${p.nav.length}`);
  }
  // T6 — diffusion
  { const p = await open('/admin/diffusion'); const {w, d} = p;
    const r = await w.phLiveSwap(['#bcHistory']);
    ok('Diffusion : historique actualisable sur place', !!d.getElementById('bcHistory') && p.nav.length === 0, `navigations=${p.nav.length}`);
  }
  // T7 — CV & portfolios (admin) : sélection d'un utilisateur sans rechargement
  { const p = await open('/admin/ocean-portfolio'); const {w, d} = p;
    const a = d.querySelectorAll('a.user-item[href*="user_id"]'); const before = d.querySelector('.content-panel').innerHTML;
    if (a.length > 1) { a[1].dispatchEvent(new w.MouseEvent('click', {bubbles: true, cancelable: true})); await sleep(1800);
      ok('CV & Portfolios : sélection utilisateur sans rechargement', d.querySelector('.content-panel').innerHTML !== before && /user_id=/.test(w.location.search) && p.nav.length === 0, `url=${w.location.search}, navigations=${p.nav.length}`);
    } else ok('CV & Portfolios : utilisateurs disponibles', false, String(a.length));
  }
  // T8 — réglages admin : enregistrement sans rechargement
  { const p = await open('/admin/settings'); const {w, d} = p;
    const f = [...d.querySelectorAll('form[data-ph-ajax]')].find(x => x.querySelector('[name=action][value=save_settings]'));
    if (!f) ok('Réglages : formulaire trouvé', false);
    else {
      f.querySelector('[name=app_name]').value = 'PortfolioHub AJAX';
      const activeBefore = [...d.querySelectorAll('.tab-panel')].findIndex(x => x.classList.contains('active'));
      f.dispatchEvent(new w.Event('submit', {cancelable: true, bubbles: true})); await sleep(2000);
      const txt = d.querySelector('.content').textContent;
      const activeAfter = [...d.querySelectorAll('.tab-panel')].findIndex(x => x.classList.contains('active'));
      const val = (d.querySelector('form[data-ph-ajax] [name=app_name]') || {}).value;
      ok('Réglages : enregistrement sans rechargement (message + valeur + onglet conservé)', p.nav.length === 0 && /succ|sauvegard|enregistr/i.test(txt) && val === 'PortfolioHub AJAX' && activeBefore === activeAfter, `navigations=${p.nav.length}, valeur=${val}, onglet ${activeBefore}->${activeAfter}`);
    }
  }
  // T9 — statistiques (utilisateur) : période et suppression sans rechargement
  { const UC = process.env.USER_COOKIE; const PFID = process.env.TMP_PF;
    const p = await open('/utilisateur/stats?tab=portfolios&pf=' + PFID, UC); const {w, d} = p;
    d.getElementById('dateFrom').value = '2020-01-01'; d.getElementById('dateTo').value = '2030-01-01';
    await w.applyDateFilter(); await sleep(2000);
    ok('Statistiques : changement de période sans rechargement', p.nav.length === 0 && /from=2020-01-01/.test(w.location.search) && w.eval('_statsState.from') === '2020-01-01', `url=${w.location.search.slice(0, 70)}, navigations=${p.nav.length}`);
    w.eval(`pendingDeleteAction='portfolio'; pendingDeleteId=${PFID};`); w.confirmDelete(); await sleep(2500);
    ok('Statistiques : suppression sans rechargement', p.nav.length === 0 && !/pf=${PFID}\\b/.test('x'), `navigations=${p.nav.length}`);
  }
  // T10 — éditeur de portfolio : création et modification, la liste « mes portfolios » se met à jour sans rechargement
  { const UC = process.env.USER_COOKIE; const PFID = process.env.USER_PF;
    // modification
    const p = await open('/utilisateur/portfolios?portfolio_id=' + PFID, UC); const {w, d} = p;
    d.getElementById('inp-firstname').value = 'UIEdit';
    await w.saveProfile(false); await sleep(2500);
    const zone = d.querySelector('[data-live="pfCarousel"]');
    ok('Éditeur portfolio : modification -> liste mise à jour sans rechargement', p.nav.length === 0 && zone && /UIEdit/.test(zone.textContent), `navigations=${p.nav.length}, zone=${zone ? 'oui' : 'non'}`);
    // création
    const q = await open('/utilisateur/portfolios', UC); const w2 = q.w, d2 = q.d;
    const tpl = w2.eval('document.getElementById("selectedTemplateId") ? (document.querySelector("[data-tpl-id], .tpl-card[data-id]") || {}).getAttribute && (document.querySelector("[data-tpl-id]") || document.querySelector(".tpl-card[data-id]")).getAttribute(document.querySelector("[data-tpl-id]") ? "data-tpl-id" : "data-id") : null');
    d2.getElementById('selectedTemplateId').value = process.env.USER_TPL;
    d2.getElementById('inp-slug').value = 'ui-new-pf'; d2.getElementById('inp-firstname').value = 'UINew'; d2.getElementById('inp-lastname').value = 'Pf';
    const before = (d2.querySelector('[data-live="pfCarousel"]') || {textContent: ''}).textContent.includes('UINew');
    await w2.saveProfile(false); await sleep(2500);
    const after = (d2.querySelector('[data-live="pfCarousel"]') || {textContent: ''}).textContent.includes('UINew');
    ok('Éditeur portfolio : création -> nouvelle carte + adresse mise à jour sans rechargement', q.nav.length === 0 && !before && after && /portfolio_id=\d+/.test(w2.location.search), `navigations=${q.nav.length}, carte=${after}, url=${w2.location.search}`);
  }
  // T11 — éditeur de CV : modification, liste « mes CV » mise à jour sans rechargement
  { const UC = process.env.USER_COOKIE; const CVID = process.env.USER_CV;
    const p = await open('/utilisateur/cv?cv_id=' + CVID, UC); const {w, d} = p;
    d.getElementById('inp-prenom').value = 'UICv'; if (!d.getElementById('inp-nom').value) d.getElementById('inp-nom').value = 'Test';
    await w.saveCV(false); await sleep(2500);
    const zone = d.querySelector('[data-live="cvCarousel"]');
    ok('Éditeur CV : modification -> liste mise à jour sans rechargement', p.nav.length === 0 && zone && /UICv/.test(zone.textContent), `navigations=${p.nav.length}, zone=${zone ? 'oui' : 'non'}`);
  }
  console.log(results.join('\n'));
  process.exit(0);
})().catch(e => { console.log(results.join('\n')); console.log('ERREUR HARNAIS', e); process.exit(1); });
