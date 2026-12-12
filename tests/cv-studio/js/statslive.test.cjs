/* NODE_PATH=/tmp/jt/node_modules node tests/cv-studio/js/statslive.test.cjs */
const { JSDOM } = require('jsdom'); const fs = require('fs'); const path = require('path');
let ok = 0, ko = 0; const t = (n, c) => { c ? ok++ : (ko++, console.log('ÉCHEC:', n)); };
const page = v => `<div class="content"><div class="stat-pill-val"> ${v} </div><div class="rv">Il y a ${v} min</div></div>`;
const dom = new JSDOM('<body>' + page(5) + '</body>', { runScripts: 'outside-only', pretendToBeVisual: true, url: 'http://localhost/utilisateur/stats' });
const w = dom.window, d = w.document; let served = page(5), applied = 0, fetched = 0, fail = false;
w.fetch = () => { fetched++; return fail ? Promise.reject(new Error('x')) : Promise.resolve({ ok: true, text: () => Promise.resolve('<html><body>' + served + '</body></html>') }); };
w.PH_LIVE = { applyDoc(doc) { applied++; d.querySelector('.content').innerHTML = doc.querySelector('.content').innerHTML; } };
w.buildUrl = () => '?tab=portfolios';
w.eval(fs.readFileSync(path.join(__dirname, '../../../public/js/ph-stats-live.js'), 'utf8'));
const sleep = ms => new Promise(r => setTimeout(r, ms)), kick = () => w.dispatchEvent(new w.Event('online'));
(async () => {
  t('pastille montée', !!d.querySelector('.ph-live'));
  kick(); await sleep(50); t('aucun changement → aucune mise à jour', fetched === 1 && applied === 0);
  served = page(5).replace('Il y a 5 min', 'Il y a 9 min'); kick(); await sleep(50);
  t('durée relative seule → ignorée', applied === 0);
  served = page(7); kick(); await sleep(50); t('vrai changement → mise à jour', applied === 1);
  t('pastille remontée après remplacement', !!d.querySelector('.ph-live'));
  const hold = d.createElement('input'); d.body.appendChild(hold); hold.focus(); served = page(9); kick(); await sleep(50);
  t('champ de saisie actif → pas de mise à jour', applied === 1); hold.blur(); hold.remove();
  d.body.insertAdjacentHTML('beforeend', '<div class="modal-bg open"></div>'); kick(); await sleep(50); t('fenêtre ouverte → pas de mise à jour', applied === 1);
  d.querySelector('.modal-bg').remove(); fail = true; for (let i = 0; i < 3; i++) { d.dispatchEvent(new w.Event('visibilitychange')); await sleep(40); }
  t('échecs répétés → état d’erreur affiché', d.querySelector('.ph-live').classList.contains('is-error'));
  fail = false; kick(); await sleep(50); t('reprise après coupure', !d.querySelector('.ph-live').classList.contains('is-error'));
  console.log(ok + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
})();
