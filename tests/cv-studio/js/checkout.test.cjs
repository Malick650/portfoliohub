/* NODE_PATH=/tmp/jt/node_modules node tests/cv-studio/js/checkout.test.cjs */
const { JSDOM } = require('jsdom'); const fs = require('fs'); const path = require('path');
let ok = 0, ko = 0; const t = (n, c) => { c ? ok++ : (ko++, console.log('ÉCHEC:', n)); };
const dom = new JSDOM('<div class="page-inner"><div class="pay-box"><div class="secure-note">x</div></div></div><div id="payModal"></div><div id="resultModal"></div>', { runScripts: 'outside-only', url: 'http://localhost/' });
const w = dom.window, d = w.document; w.eval(fs.readFileSync(path.join(__dirname, '../../../public/js/ph-checkout.js'), 'utf8'));
const sleep = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const lis = () => [...d.querySelectorAll('.ph-steps li')];
  t('3 étapes', lis().length === 3); t('étape 1', lis()[0].classList.contains('is-current'));
  t('bloc « Paiement sécurisé »', !!d.querySelector('.secure-note .ph-secu-tete') && d.querySelectorAll('.secure-note li').length === 3);
  d.getElementById('payModal').classList.add('open'); await sleep(20);
  t('étape 2', lis()[0].classList.contains('is-done') && lis()[1].classList.contains('is-current'));
  d.getElementById('payModal').classList.remove('open');
  const r = d.getElementById('resultModal'); r.innerHTML = '<div class="result-icon-wrap success"></div>'; r.classList.add('open'); await sleep(20);
  t('étape 3', lis().every(l => l.classList.contains('is-done')));
  console.log(ok + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
})();
