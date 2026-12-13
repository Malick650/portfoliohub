// Banc d'essai navigateur : changement de langue de l'interface (studio.i18n.js) avec le VRAI dictionnaire livré par le serveur
// (config/cv_studio_ui.php + resources/cv-i18n/, via /__ui/{lang}) — pour CHACUNE des 24 langues.
// Vérifie : titres et libellés du formulaire, textes composés (aria-label des sections), fenêtre « CV publié » (« Votre CV est publié ! »,
// « Voir en ligne → »), retour au français, saisies de l'utilisateur intactes, aucune erreur JavaScript.
// Lancer : node tests/cv-studio/e2e/browser/server.cjs &   puis   NODE_PATH=<node_modules puppeteer> node tests/cv-studio/e2e/browser/language-switch.cjs
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const LANGS = ['en', 'es', 'de', 'pt', 'it', 'nl', 'pl', 'ro', 'ru', 'uk', 'tr', 'sv', 'da', 'no', 'fi', 'cs', 'sk', 'hu', 'el', 'bg', 'hr', 'id', 'sw'];

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.setViewport({ width: 1440, height: 900 });
  await p.goto('http://localhost:8791/?tpl=cvclassique&i18n=1'); await sleep(1200);
  // une saisie de l'utilisateur qui ressemble à un texte de l'interface : elle ne doit JAMAIS être traduite
  await p.evaluate(() => { document.getElementById('inp-titre').value = 'Profil professionnel'; document.getElementById('inp-profil').value = 'Enregistrer'; });
  const fr = await p.evaluate(() => ({
    title: (() => { const e = document.querySelector('.panel-title').cloneNode(true); e.querySelectorAll('.cvs-badge').forEach(x => x.remove()); return e.textContent.trim(); })(),
    label: document.querySelector('.form-label').textContent.trim(),
    aria: document.querySelector('.cvs-acc-btn').getAttribute('aria-label'),
  }));
  ok(fr.title === 'Informations personnelles' && /^(Déplier|Replier|Ajouter dans) /.test(fr.aria), 'départ en français', fr);

  for (const l of LANGS) {
    const dict = (await (await fetch('http://localhost:8791/__ui/' + l)).json()).dict;
    await p.evaluate((code) => { window.__lang = code; return PHCvStudio.i18n.apply(code); }, l); await sleep(250);
    const r = await p.evaluate(() => {
      const first = document.querySelector('.cvs-acc-btn');
      return {
        title: (() => { const e = document.querySelector('.panel-title').cloneNode(true); e.querySelectorAll('.cvs-badge').forEach(x => x.remove()); return e.textContent.trim(); })(),
        label: document.querySelector('.form-label').textContent.trim(),
        aria: first ? first.getAttribute('aria-label') : '', more: first ? first.parentNode.querySelector('.cvs-acc-more').getAttribute('aria-label') : '',
        titre: document.getElementById('inp-titre').value, profil: document.getElementById('inp-profil').value,
        lang: document.documentElement.getAttribute('data-ui-lang'),
      };
    });
    ok(r.title === dict['Informations personnelles'] && r.label === dict['Nom'], l + ' : titre et libellé du formulaire traduits', r);
    ok(!/Déplier|Replier|Ajouter dans|Options de/.test(r.aria + ' ' + r.more) && r.aria.indexOf(dict['Informations personnelles']) >= 0 && r.more.indexOf(dict['Informations personnelles']) >= 0,
       l + ' : aria-label des boutons de section composés dans la langue (« ' + r.aria + ' »)', r);
    ok(r.titre === 'Profil professionnel' && r.profil === 'Enregistrer', l + ' : saisies de l\'utilisateur intactes');

    // Fenêtre « CV enregistré / publié »
    await p.evaluate(() => PHCvStudio.savedialog.show({ url: 'https://exemple.test/cv/awa', payUrl: '/payer', published: true, templateChanged: false })); await sleep(150);
    const d = await p.evaluate(() => { const e = document.querySelector('.cvsv-dlg'); return e ? { text: e.innerText, h2: e.querySelector('h2').textContent } : null; });
    const FR = ['Voir mon CV en ligne', 'Copier le lien', 'Fermer et continuer à éditer'];
    ok(d && d.h2 === dict['CV enregistré !'] && FR.every(t => d.text.indexOf(t) < 0), l + ' : fenêtre « CV publié » entièrement dans la langue', d && d.text.slice(0, 160));
    ok(d && FR.every(t => d.text.indexOf(dict[t]) >= 0), l + ' : boutons « Voir mon CV en ligne », « Copier le lien », « Fermer… » traduits');
    ok(!!dict['Votre CV est publié !'] && dict['Votre CV est publié !'] !== 'Votre CV est publié !' && !!dict['Voir en ligne →'] && dict['Voir en ligne →'] !== 'Voir en ligne →', l + ' : « Votre CV est publié ! » et « Voir en ligne → » ont une traduction');
    await p.keyboard.press('Escape'); await sleep(150);
    await p.evaluate(() => { const e = document.querySelector('.cvsv-dlg'); const c = e && e.closest('.cvd-overlay, .cvd-modal, [role=dialog]'); if (c && c.parentNode) { c.parentNode.removeChild(c); } });
  }

  // Retour au français : tout redevient exactement comme au départ
  await p.evaluate(() => { window.__lang = 'fr'; return PHCvStudio.i18n.apply('fr'); }); await sleep(250);
  const back = await p.evaluate(() => ({ title: (() => { const e = document.querySelector('.panel-title').cloneNode(true); e.querySelectorAll('.cvs-badge').forEach(x => x.remove()); return e.textContent.trim(); })(), label: document.querySelector('.form-label').textContent.trim(), aria: document.querySelector('.cvs-acc-btn').getAttribute('aria-label') }));
  ok(back.title === fr.title && back.label === fr.label && back.aria === fr.aria, 'retour au français : titre, libellé et aria-label d\'origine', back);
  ok(errs.length === 0, 'aucune erreur JavaScript', errs);
  console.log('\n' + pass + ' ok, ' + fail + ' échec(s)'); await b.close(); process.exit(fail ? 1 : 0);
})();
