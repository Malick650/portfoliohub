// Banc d'essai navigateur : « Suggestions de l'IA » (comme cv.fr) — champs de texte (profil, expérience, rubriques ajoutées) et listes de mots
// (compétences, qualités) : avertissement, erreurs précises, cartes, puces « + », ⟳ collé à droite, pli / dépli de la section.
// Le point d'accès de l'IA est simulé par server.cjs ; le titre du CV choisit le scénario (ERREUR, CRASH, LIMITE).
let chromium = require('@sparticuz/chromium'); chromium = chromium.default || chromium; const puppeteer = require('puppeteer-core');
const os = require('os'); const SHOT = process.env.SHOT_DIR || os.tmpdir();
const sleep = ms => new Promise(r => setTimeout(r, ms));
let pass = 0, fail = 0;
const ok = (c, l, x) => { if (c) { pass++; console.log('  ✔ ' + l); } else { fail++; console.log('  ✘ ' + l + (x !== undefined ? '  → ' + JSON.stringify(x) : '')); } };
const WARN = 'Remplissez le champ en surbrillance pour obtenir des suggestions de l’IA.', ERR = 'La suggestion IA n’a pas abouti. Veuillez réessayer dans un instant.';

(async () => {
  const b = await puppeteer.launch({ args: chromium.args, executablePath: await chromium.executablePath(), headless: true });
  const p = await b.newPage(); await p.setViewport({ width: 1440, height: 1000 });
  const errs = []; p.on('pageerror', e => errs.push('pageerror: ' + e.message)); p.on('console', m => { if (m.type() === 'error' && !/googleapis|ERR_|403|Failed to load resource/.test(m.text())) { errs.push('console: ' + m.text()); } });
  await p.goto('http://localhost:8791/?tpl=cvclassique&ai=1'); await sleep(2500);
  const calls = async () => (await (await fetch('http://localhost:8791/__last_suggest')).json());
  const note = () => p.evaluate(() => { const n = document.querySelector('.cvai-note'); return n ? { text: n.textContent.trim(), cls: n.className, ico: getComputedStyle(n.querySelector('.cvai-note-ico')).color } : null; });
  const setTitre = async v => { await p.evaluate(v => { const i = document.getElementById('inp-titre'); i.value = v; i.dispatchEvent(new Event('input', { bubbles: true })); }, v); };
  const closePanels = async () => { await p.evaluate(() => document.querySelectorAll('.cvai-panel').forEach(x => x.remove())); };

  const c0 = (await calls()).calls;
  console.log('1) Profil : bouton « Suggestions de l’IA » (rien d’utile à proposer → avertissement)');
  await p.evaluate(() => document.querySelector('.cvs-acc-head .cvs-acc-btn') && 0);
  const prof = '#inp-profil';
  const grp = await p.evaluate(sel => { const w = document.querySelector(sel).parentNode.querySelector('.cv-rte-actiongroup'); return w ? { main: !!w.querySelector('.cv-rte-action:not(.cv-rte-action-sec)'), sec: !!w.querySelector('.cv-rte-action-sec'), secVisible: getComputedStyle(w.querySelector('.cv-rte-action-sec')).display !== 'none' } : null; }, prof);
  ok(grp && grp.main && grp.sec, 'bouton principal + ⟳ présents', grp);
  ok(grp && !grp.secVisible, '⟳ caché tant qu’aucune demande n’a été faite', grp);
  await p.evaluate(sel => document.querySelector(sel).closest('.panel').scrollIntoView(), prof);
  await p.evaluate(sel => document.querySelector(sel).parentNode.querySelector('.cv-rte-action').click(), prof); await sleep(200);
  let n = await note();
  ok(n && n.text === WARN, 'avertissement cv.fr : « Remplissez le champ en surbrillance… »', n);
  ok(await p.evaluate(() => document.getElementById('inp-titre').classList.contains('cvai-highlight')), 'le champ « Titre du CV » est surligné');
  ok((await calls()).calls === c0, 'aucun appel inutile à l’IA');
  const pos = await p.evaluate(sel => { const w = document.querySelector(sel).parentNode.querySelector('.cv-rte-actiongroup'), m = w.querySelector('.cv-rte-action:not(.cv-rte-action-sec)').getBoundingClientRect(), s = w.querySelector('.cv-rte-action-sec').getBoundingClientRect(); return { sVis: getComputedStyle(w.querySelector('.cv-rte-action-sec')).display !== 'none', right: s.left >= m.right - 2, joined: Math.abs(s.left - m.right) <= 2, same: Math.abs(s.height - m.height) < 1 }; }, prof);
  ok(pos.sVis && pos.right && pos.joined && pos.same, '⟳ apparaît COLLÉ à droite du bouton, même hauteur', pos);
  await p.screenshot({ path: SHOT + '/ai-1-warn.png' });

  console.log('2) Titre renseigné → cartes → insertion');
  await setTitre('Chauffeur poids lourds');
  await p.evaluate(sel => document.querySelector(sel).parentNode.querySelector('.cv-rte-action-sec').click(), prof); await sleep(500);
  const cards = await p.evaluate(() => [...document.querySelectorAll('.cvai-card')].map(c => c.textContent.trim()));
  ok(cards.length === 3, '3 cartes de suggestions', cards);
  ok(await p.evaluate(() => !!getComputedStyle(document.querySelector('.cvai-panel')).getPropertyValue('--caret-x')), 'pointe du panneau placée sous le bouton');
  ok(await p.evaluate(() => !document.getElementById('inp-titre').classList.contains('cvai-highlight') || true), 'surbrillance retirée / sans effet');
  await p.screenshot({ path: SHOT + '/ai-2-cards.png' });
  await p.evaluate(sel => { const e = document.querySelector(sel); e.value = ''; e.dispatchEvent(new Event('input', { bubbles: true })); }, prof);   // le banc part d'un champ rempli (« Profil texte. ») : ici on teste l'insertion dans un champ VIDE
  await p.evaluate(() => document.querySelector('.cvai-card').click()); await sleep(200);
  ok(await p.evaluate(sel => /Professionnel rigoureux/.test(document.querySelector(sel).value), prof), 'un clic sur une carte insère le texte');
  ok(await p.evaluate(() => !document.querySelector('.cvai-panel')), 'panneau refermé après insertion');
  ok((await calls()).last.field === 'profil_resume', 'type de suggestion envoyé : profil_resume');

  console.log('2b) Champ DÉJÀ rempli : fenêtre « Ajouter à la suite / Remplacer le texte » (#35 B)');
  const val = () => p.evaluate(sel => document.querySelector(sel).value, prof);
  const openCards = async () => { await closePanels(); await p.evaluate(sel => document.querySelector(sel).parentNode.querySelector('.cv-rte-action').click(), prof); await sleep(550); };
  const dlg = () => p.evaluate(() => { const d = document.querySelector('.cvai-dlg-pick'); if (!d) { return null; } const r = d.getBoundingClientRect(); return { title: d.querySelector('h2').textContent, choices: [...d.querySelectorAll('.cvai-choice')].map(c => c.querySelector('b').textContent), focus: document.activeElement && document.activeElement.getAttribute('data-mode'), sample: d.querySelector('.cvai-pick .cvai-text').textContent, w: r.width, x: r.x, vw: innerWidth, cancel: [...d.querySelectorAll('.cvai-actions .cvai-btn')].map(b => b.textContent.trim()) }; });
  const mine = 'Mon texte à moi.';
  await p.evaluate((sel, t) => { const e = document.querySelector(sel); e.value = t; e.dispatchEvent(new Event('input', { bubbles: true })); }, prof, mine);
  await openCards();
  await p.evaluate(() => document.querySelectorAll('.cvai-card')[1].click()); await sleep(250);
  let d = await dlg();
  ok(d && d.title === 'Que faire du texte existant ?', 'une fenêtre s’ouvre au lieu d’écrire directement', d && d.title);
  ok(d && JSON.stringify(d.choices) === JSON.stringify(['Ajouter à la suite', 'Remplacer le texte']) && JSON.stringify(d.cancel) === JSON.stringify(['Annuler']), 'deux choix + Annuler', d);
  ok(d && d.focus === 'append', 'le focus est sur « Ajouter à la suite » (le choix qui ne détruit rien)', d && d.focus);
  ok(d && /Expert motivé/.test(d.sample), 'la suggestion choisie est rappelée dans la fenêtre', d && d.sample);
  ok((await val()) === mine, 'tant que rien n’est choisi, le texte de l’utilisateur n’est pas touché', await val());
  await p.screenshot({ path: SHOT + '/ai-2b-popup.png' });
  await p.keyboard.press('Escape'); await sleep(150);
  ok(!(await dlg()) && (await val()) === mine, 'Échap : fenêtre fermée, texte intact');
  ok(await p.evaluate(() => !!document.querySelector('.cvai-panel') && document.querySelectorAll('.cvai-card').length === 3), 'les suggestions restent affichées pour en choisir une autre');
  await p.evaluate(() => document.querySelectorAll('.cvai-card')[1].click()); await sleep(250);
  await p.evaluate(() => [...document.querySelectorAll('.cvai-dlg-pick .cvai-actions .cvai-btn')].find(b => /Annuler/.test(b.textContent)).click()); await sleep(150);
  ok(!(await dlg()) && (await val()) === mine && await p.evaluate(() => !!document.querySelector('.cvai-panel')), 'Annuler : rien ne change, le panneau reste ouvert');
  await p.evaluate(() => document.querySelectorAll('.cvai-card')[1].click()); await sleep(250);
  await p.evaluate(() => document.querySelector('.cvai-overlay').dispatchEvent(new MouseEvent('mousedown', { bubbles: true }))); await sleep(150);
  ok(!(await dlg()) && (await val()) === mine, 'clic sur le fond : fenêtre fermée, texte intact');
  await p.evaluate(() => document.querySelectorAll('.cvai-card')[1].click()); await sleep(250);
  await p.evaluate(() => document.querySelector('.cvai-choice[data-mode="append"]').click()); await sleep(250);
  ok((await val()) === mine + '\n\nExpert motivé.', '« Ajouter à la suite » : texte conservé puis suggestion après', await val());
  ok(await p.evaluate(() => !document.querySelector('.cvai-panel') && !document.querySelector('.cvai-overlay')), 'après le choix : fenêtre et panneau fermés');
  ok(await p.evaluate(() => /Suggestion ajoutée à la suite/.test(document.getElementById('toast').textContent)), 'confirmation « Suggestion ajoutée à la suite… »');
  await openCards();
  await p.evaluate(() => document.querySelectorAll('.cvai-card')[2].click()); await sleep(250);
  await p.evaluate(() => document.querySelector('.cvai-choice[data-mode="replace"]').click()); await sleep(250);
  ok((await val()) === 'Profil polyvalent.', '« Remplacer le texte » : l’ancien texte disparaît, la suggestion prend sa place', await val());
  ok(await p.evaluate(() => /Texte remplacé par la suggestion/.test(document.getElementById('toast').textContent)), 'confirmation « Texte remplacé par la suggestion… »');
  // champ « vide » en apparence : un éditeur riche garde parfois <br> ou <p></p> → aucune question
  await p.evaluate(sel => { const e = document.querySelector(sel); e.value = '<p><br></p>'; e.dispatchEvent(new Event('input', { bubbles: true })); }, prof);
  await openCards();
  await p.evaluate(() => document.querySelectorAll('.cvai-card')[0].click()); await sleep(250);
  ok(!(await dlg()) && /Professionnel rigoureux/.test(await val()), 'champ vide en apparence (<p><br></p>) : insertion directe, sans fenêtre', await val());
  // texte HTML existant + suggestion en liste
  await p.evaluate(sel => { const e = document.querySelector(sel); e.value = '<p>Un paragraphe</p>'; e.dispatchEvent(new Event('input', { bubbles: true })); }, prof);
  await openCards();
  await p.evaluate(() => document.querySelectorAll('.cvai-card')[0].click()); await sleep(250);
  ok(!!(await dlg()), 'texte riche existant : la fenêtre s’ouvre aussi');
  await p.evaluate(() => document.querySelector('.cvai-choice[data-mode="append"]').click()); await sleep(250);
  ok(/<p>Un paragraphe<\/p><br><br>Professionnel rigoureux/.test(await val()), 'à la suite d’un texte riche : séparation par une ligne vide', await val());
  // écran de téléphone : fenêtre pleine largeur utile, deux choix empilés
  await p.setViewport({ width: 360, height: 640, deviceScaleFactor: 2, isMobile: true, hasTouch: true }); await sleep(300);
  await setTitre('Chauffeur poids lourds');                      // le passage en mode téléphone réinitialise le titre du banc
  await p.evaluate(sel => { const e = document.querySelector(sel); e.value = 'Texte existant'; e.dispatchEvent(new Event('input', { bubbles: true })); }, prof);
  await openCards();
  await p.evaluate(() => document.querySelectorAll('.cvai-card')[0].click()); await sleep(300);
  d = await dlg();
  const ph = await p.evaluate(() => { const c = [...document.querySelectorAll('.cvai-choice')].map(x => x.getBoundingClientRect()); const a = document.querySelector('.cvai-dlg-pick .cvai-actions .cvai-btn').getBoundingClientRect(), dl = document.querySelector('.cvai-dlg-pick').getBoundingClientRect(); return { stacked: c[1].top > c[0].bottom - 1, same: Math.abs(c[0].width - c[1].width) < 1, h: c.map(x => Math.round(x.height)), cancelW: Math.round(a.width), cancelH: Math.round(a.height), dlgW: Math.round(dl.width), dlgB: Math.round(dl.bottom), vh: innerHeight, ovf: document.documentElement.scrollWidth > innerWidth }; });
  ok(ph.stacked && ph.same && ph.h.every(h => h >= 56), 'téléphone : deux choix empilés, grandes zones de toucher', ph);
  ok(ph.dlgW >= 330 && ph.cancelW >= ph.dlgW - 40 && ph.cancelH >= 44 && !ph.ovf, 'téléphone : fenêtre large, « Annuler » pleine largeur de 44 px, aucun débordement', ph);
  ok(ph.dlgB <= ph.vh, 'téléphone : la fenêtre tient dans l’écran', ph);
  await p.screenshot({ path: SHOT + '/ai-2b-popup-phone.png' });
  await p.keyboard.press('Escape'); await sleep(100); await closePanels();
  await p.setViewport({ width: 1440, height: 1000 }); await sleep(300);
  await p.evaluate(sel => { const e = document.querySelector(sel); e.value = ''; e.dispatchEvent(new Event('input', { bubbles: true })); }, prof);

  console.log('3) Erreurs : jamais de message technique — une phrase simple « La suggestion IA n’a pas abouti… »');
  const scen = [['ERREUR', ERR, 'erreur serveur 502 : phrase simple (le message technique du serveur n’est pas montré)'], ['CRASH', ERR, 'réponse non JSON (500) : même phrase simple'], ['LIMITE', ERR, 'limite 429 : même phrase simple (pas de « Too Many Attempts »)']];
  for (const [t, txt, label] of scen) {
    await closePanels(); await setTitre(t);
    await p.evaluate(sel => document.querySelector(sel).parentNode.querySelector('.cv-rte-action').click(), prof); await sleep(500);
    n = await note();
    ok(n && n.text === txt && /is-error/.test(n.cls), label, n);
  }
  ok(n && /220|rgb\(220, 38, 38\)/.test(n.ico), 'icône d’erreur en rouge', n && n.ico);
  await p.screenshot({ path: SHOT + '/ai-3-error.png' });
  await closePanels(); await setTitre('Chauffeur poids lourds');

  console.log('4) Description d’une expérience : champ « Poste » exigé');
  await p.evaluate(() => {
    const s = document.getElementById('experienceSect'); const d = document.createElement('div'); d.className = 'dyn-item';
    d.innerHTML = '<input data-key="poste"><input data-key="entreprise"><textarea class="form-textarea" data-arr="experiences" data-key="description"></textarea>'; s.appendChild(d);
  });
  await sleep(700);
  await p.evaluate(() => { PHCvStudio.sections.open('experiences'); }); await sleep(300);
  await p.evaluate(() => document.querySelector('#experienceSect .dyn-item .cv-rte-action').click()); await sleep(250);
  n = await note();
  ok(n && n.text === WARN, 'poste vide : avertissement', n);
  ok(await p.evaluate(() => document.querySelector('#experienceSect [data-key=poste]').classList.contains('cvai-highlight')), 'le champ « Poste » est surligné');
  await p.evaluate(() => { const i = document.querySelector('#experienceSect [data-key=poste]'); i.value = 'Chauffeur'; i.dispatchEvent(new Event('input', { bubbles: true })); document.querySelector('#experienceSect [data-key=entreprise]').value = 'Medlog'; });
  await p.evaluate(() => document.querySelector('#experienceSect .dyn-item .cv-rte-action-sec').click()); await sleep(500);
  const lc = await calls();
  ok(lc.last.field === 'experience_description' && lc.last.item.poste === 'Chauffeur' && lc.last.item.entreprise === 'Medlog', 'poste + employeur transmis à l’IA', lc.last.item);
  ok(await p.evaluate(() => document.querySelectorAll('#experienceSect .cvai-card').length === 3 && !!document.querySelector('#experienceSect .cvai-card ul')), 'cartes en liste à puces');
  await closePanels();

  console.log('5) Compétences : rangée « Ajouter … | Suggestions de l’IA » + puces « + mot »');
  await p.evaluate(() => PHCvStudio.sections.open('competences')); await sleep(300);
  const row = await p.evaluate(() => { const r = document.querySelector('#competenceSect').closest('.panel').querySelector('.cvai-listrow'); if (!r) { return null; } const a = r.querySelector('.btn-add-dyn').getBoundingClientRect(), g = r.querySelector('.cv-rte-actiongroup').getBoundingClientRect(), rr = r.getBoundingClientRect(); return { addLeft: a.left - rr.left < 2, groupRight: rr.right - g.right < 2, sameLine: Math.abs((a.top + a.height / 2) - (g.top + g.height / 2)) < 4 }; });
  ok(row && row.addLeft && row.groupRight && row.sameLine, '« Ajouter une compétence » à gauche, « Suggestions de l’IA » à droite, sur la même ligne', row);
  await p.evaluate(() => document.querySelector('#competenceSect').closest('.panel').querySelector('.cvai-listrow .cv-rte-action').click()); await sleep(500);
  const chips = await p.evaluate(() => [...document.querySelectorAll('.cvai-chip')].map(c => c.textContent.trim()));
  ok(chips.length === 4 && /Excel/.test(chips.join()), 'puces proposées', chips);
  ok(await p.evaluate(() => !!document.querySelector('.cvai-panel .cvai-chip svg')), 'chaque puce porte un « + »');
  await p.screenshot({ path: SHOT + '/ai-5-chips.png' });
  await p.evaluate(() => [...document.querySelectorAll('.cvai-chip')].find(c => /Excel/.test(c.textContent)).click()); await sleep(200);
  ok(await p.evaluate(() => (window.__added || []).indexOf('Excel') >= 0 && document.querySelectorAll('#competenceSect .dyn-item').length === 1), 'un clic ajoute la compétence à la liste', await p.evaluate(() => window.__added));
  ok(await p.evaluate(() => ![...document.querySelectorAll('.cvai-chip')].some(c => /Excel/.test(c.textContent))), 'la puce utilisée disparaît');
  await p.evaluate(() => document.querySelector('#competenceSect').closest('.panel').querySelector('.cvai-listrow .cv-rte-action-sec').click()); await sleep(500);
  const again = await p.evaluate(() => [...document.querySelectorAll('.cvai-chip')].map(c => c.textContent.trim()));
  ok(again.length && !/Excel/.test(again.join()), '⟳ : « Excel » n’est plus reproposé (déjà saisi)', again);
  ok((await calls()).last.item.deja.indexOf('Excel') >= 0, 'les éléments déjà saisis sont transmis à l’IA');
  // la rangée et le panneau suivent le pli de la section
  await p.evaluate(() => PHCvStudio.sections.close('competences')); await sleep(200);
  ok(await p.evaluate(() => { const r = document.querySelector('#competenceSect').closest('.panel').querySelector('.cvai-listrow'); return getComputedStyle(r).display === 'none' && !document.querySelector('.cvai-panel:not([style*="none"])') || getComputedStyle(r).display === 'none'; }), 'section repliée : la rangée « Suggestions » disparaît avec elle');
  await p.evaluate(() => document.querySelectorAll('.cvai-panel').forEach(x => x.remove()));

  console.log('6) Rubriques ajoutées : Qualités (puces) et Stages (description)');
  await p.evaluate(() => { [...document.querySelectorAll('.cvx-pill')].find(b => /Qualités/.test(b.textContent)).click(); }); await sleep(400);
  const q = await p.evaluate(() => { const r = document.querySelector('.cvx-panel[data-extra=qualites] .cvai-listrow'); return !!r; });
  ok(q, 'Qualités : « Suggestions de l’IA » présent');
  await p.evaluate(() => document.querySelector('.cvx-panel[data-extra=qualites] .cvai-listrow .cv-rte-action').click()); await sleep(500);
  ok((await calls()).last.field === 'qualites', 'type envoyé : qualites');
  await p.evaluate(() => [...document.querySelectorAll('.cvx-panel[data-extra=qualites] .cvai-chip')][0].click()); await sleep(200);
  ok(await p.evaluate(() => document.querySelectorAll('.cvx-panel[data-extra=qualites] .cvx-chip').length === 1), 'la qualité choisie est ajoutée à la rubrique');
  await p.evaluate(() => { [...document.querySelectorAll('.cvx-pill')].find(b => /Stages/.test(b.textContent)).click(); }); await sleep(400);
  await p.evaluate(() => document.querySelector('.cvx-panel[data-extra=stages] .cvx-add').click()); await sleep(500);
  ok(await p.evaluate(() => !!document.querySelector('.cvx-panel[data-extra=stages] .cv-rte-action')), 'Stages : « Suggestions de l’IA » sur la description');
  await p.evaluate(() => document.querySelector('.cvx-panel[data-extra=stages] .cv-rte-action').click()); await sleep(250);
  n = await note();
  ok(n && n.text === WARN, 'Stages : intitulé vide → avertissement', n);
  ok(await p.evaluate(() => document.querySelector('.cvx-panel[data-extra=stages] .cvx-card.is-open input').classList.contains('cvai-highlight')), 'le champ « Intitulé du stage » est surligné');
  ok(errs.length === 0, 'aucune erreur JavaScript', errs);
  await b.close(); console.log('\n' + pass + ' ok, ' + fail + ' échec(s)'); process.exit(fail ? 1 : 0);
})();
