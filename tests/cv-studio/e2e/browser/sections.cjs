let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const sleep = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ args: [...chromium.args], executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); await p.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1 });
  const errs = []; p.on('pageerror', e => errs.push('pageerror: ' + e.message)); p.on('console', m => { if (m.type() === 'error' && !/googleapis|ERR_|403/.test(m.text())) errs.push('console: ' + m.text()); });
  await p.goto('http://localhost:8791/?tpl=cvclassique'); await sleep(2500);
  const front = async () => await (await p.$('.cv-live-frame.is-front')).contentFrame();
  const R = {};
  // 1) ⋮ du FORMULAIRE sur Formation
  await p.evaluate(() => { document.querySelector('#formationSect').closest('.panel').querySelector('.cvs-acc-btn').click(); });
  await sleep(300);
  await p.evaluate(() => { document.querySelector('#formationSect').closest('.panel').querySelector('.cvs-acc-more').click(); });
  await sleep(300);
  await p.screenshot({ path: (process.env.SHOT_DIR || '/tmp') + '/cvs-t1.png' });
  R.formMenuActions = await p.evaluate(() => [...document.querySelectorAll('.cvm .cvm-action .cvm-lbl')].map(e => e.textContent));
  // 2) option « barre latérale » pour Expériences + « Cartes » Formation
  await p.evaluate(() => { [...document.querySelectorAll('.cvm-radio')].find(b => /Cartes/.test(b.textContent)).click(); });
  await sleep(300);
  await p.keyboard.press('Escape');
  await p.evaluate(() => { PHCvStudio.secopts.set('competences', { side: false }); PHCvStudio.secopts.set('profil', { side: true }); });
  await sleep(2500);
  await p.screenshot({ path: (process.env.SHOT_DIR || '/tmp') + '/cvs-t2.png' });
  const f = await front();
  R.moved = await f.evaluate(() => ({ slotsLeft: document.querySelectorAll('[data-cvmv-slot]').length, mv: [...document.querySelectorAll('[data-cvmv]')].map(e => e.getAttribute('data-cvmv') + '@' + (e.closest('aside,.side,[class*=side]') ? 'side' : 'other')) }));
  // 3) Sections ajoutées : Stages
  await p.evaluate(() => { [...document.querySelectorAll('.cvx-pill')].find(b => /Stages/.test(b.textContent)).click(); });
  await sleep(300);
  await p.evaluate(() => { document.querySelector('.cvx-panel[data-extra=stages] .cvx-add').click(); });
  await sleep(300);
  const ins = await p.$$('.cvx-panel[data-extra=stages] .cvx-card.is-open input[type=text]');
  await ins[0].type('Stagiaire développeur'); await ins[1].type('ACME');
  await p.select('.cvx-panel[data-extra=stages] .cvx-card.is-open .cvx-date select:nth-child(2)', '2022');
  await sleep(2300);
  await p.screenshot({ path: (process.env.SHOT_DIR || '/tmp') + '/cvs-t3.png' });
  R.stagesInPreview = await (await front()).evaluate(() => ({ has: /Stagiaire développeur/.test(document.body.textContent), sec: !!document.querySelector('[data-cv-section=stages]') }));
  // 4) Signature : dessiner dans la fenêtre
  await p.evaluate(() => { [...document.querySelectorAll('.cvx-pill')].find(b => /Signature/.test(b.textContent)).click(); });
  await sleep(300);
  await p.evaluate(() => { document.querySelector('.cvx-panel[data-extra=signature] .cvx-sigbox').click(); });
  await sleep(300);
  const cv = await p.$('.cvx-canvas'); const bb = await cv.boundingBox();
  await p.mouse.move(bb.x + 40, bb.y + 90); await p.mouse.down();
  for (let i = 0; i < 25; i++) { await p.mouse.move(bb.x + 40 + i * 9, bb.y + 90 + Math.sin(i / 2) * 35); }
  await p.mouse.up();
  await sleep(200);
  await p.screenshot({ path: (process.env.SHOT_DIR || '/tmp') + '/cvs-t4.png' });
  R.validerEnabled = await p.evaluate(() => !document.querySelector('.cvx-sigdlg .cvx-ok').disabled);
  await p.evaluate(() => document.querySelector('.cvx-sigdlg .cvx-ok').click());
  await sleep(2500);
  const sig = await p.evaluate(() => { const e = PHCvStudio.secopts.extra('signature'); return e && e.image ? { len: e.image.length, ok: /^data:image\/png;base64,/.test(e.image) } : null; });
  R.signatureState = sig;
  R.signatureInPreview = await (await front()).evaluate(() => { const i = document.querySelector('img.cvx-sig'); return i ? { w: i.naturalWidth, h: i.naturalHeight } : null; });
  await p.screenshot({ path: (process.env.SHOT_DIR || '/tmp') + '/cvs-t5.png' });
  // 5) saut de page + vue « page entière » (clic dans le vide)
  // le formulaire du banc d'essai est vide : on y pose 2 entrées (comme le ferait l'éditeur) pour que la coupure ne soit pas écartée
  await p.evaluate(() => { var sect = document.getElementById('experienceSect'); for (var i = 0; i < 2; i++) { var d = document.createElement('div'); d.className = 'dyn-item'; d.innerHTML = '<input value="x' + i + '">'; sect.appendChild(d); } });
  await p.evaluate(() => { PHCvStudio.secopts.addBreak('experiences', 1); });
  await sleep(2300);
  R.breakInPreview = await (await front()).evaluate(() => document.querySelectorAll('.cvx-break').length);
  await p.setViewport({ width: 1440, height: 640 });   // fenêtre plus basse que la page : le mode « page entière » doit réduire l'échelle
  await sleep(400);
  const before = await p.evaluate(() => PHCvStudio.preview.frameBox().scale);
  await p.evaluate(() => document.querySelector('.cv-live-scroll').click());
  await sleep(500);
  const after = await p.evaluate(() => PHCvStudio.preview.frameBox().scale);
  R.fit = { before: +before.toFixed(3), after: +after.toFixed(3), isFit: await p.evaluate(() => document.querySelector('.cv-live').classList.contains('is-fit')) };
  await p.screenshot({ path: (process.env.SHOT_DIR || '/tmp') + '/cvs-t6.png' });
  await p.evaluate(() => document.querySelector('.cv-live-scroll').click()); await sleep(400);
  R.fitBack = +(await p.evaluate(() => PHCvStudio.preview.frameBox().scale)).toFixed(3);
  const cfgNow = await p.evaluate(() => PHCvStudio.secopts.toConfig());
  let ok = 0, ko = 0;
  const check = (name, cond) => { if (cond) { ok++; console.log('  ✔ ' + name); } else { ko++; console.log('  ✘ ' + name); } };
  check('menu ⋮ du formulaire : Renommer / Saut de page / Effacer / Emplacement…', JSON.stringify(R.formMenuActions) === JSON.stringify(['Renommer la rubrique', 'Couper la page après une entrée', 'Effacer le contenu', 'Emplacement…']));
  check('sections déplacées : profil → latérale, compétences → principale', R.moved.mv.indexOf('profil@side') >= 0 && R.moved.mv.indexOf('competences@other') >= 0);
  check('déplacement : aucun emplacement laissé vide', R.moved.slotsLeft === 0);
  check('rubrique « Stages » ajoutée visible dans l\'aperçu', R.stagesInPreview.has && R.stagesInPreview.sec);
  check('signature : bouton Valider actif après tracé', R.validerEnabled === true);
  check('signature : PNG en data-URI < 150 Ko', !!R.signatureState && R.signatureState.ok && R.signatureState.len < 150 * 1365);
  check('signature : image rendue dans l\'aperçu', !!R.signatureInPreview && R.signatureInPreview.w > 0);
  check('saut de page rendu dans l\'aperçu', R.breakInPreview === 1);
  check('saut de page envoyé au serveur', !!cfgNow.breaks && cfgNow.breaks.experiences && cfgNow.breaks.experiences[0] === 1);
  check('clic dans le vide : page entière (échelle réduite)', R.fit.isFit && R.fit.after < R.fit.before);
  check('second clic : retour à l\'échelle d\'origine', R.fitBack === R.fit.before);
  check('aucune erreur JavaScript', errs.length === 0);
  if (errs.length) { console.log(errs.join('\n')); }
  console.log(ok + ' réussis, ' + ko + ' échoués');
  await b.close();
  process.exit(ko ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });
