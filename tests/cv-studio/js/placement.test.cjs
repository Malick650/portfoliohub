/**
 * Test (jsdom) : module « placement » (studio.placement.js) — modèle des colonnes, application, fenêtre « Emplacement de la section »,
 * menu ⋮ (entrée « Emplacement… » + options Masquer / Garder / Saut de page avant) et pastille « Masquée » du formulaire.
 * Lancer :  NODE_PATH=<dossier node_modules contenant jsdom> node tests/cv-studio/js/placement.test.cjs
 */
const { JSDOM } = require('jsdom');
const fs = require('fs'), path = require('path');
const root = path.resolve(__dirname, '../../../public/js/cv-studio');
let ok = 0, ko = 0;
const t = (name, cond) => { if (cond) { ok++; } else { ko++; console.log('  ✘ ' + name); } };
const read = (f) => fs.readFileSync(path.join(root, f), 'utf8');

const panel = (title, id, add) => `<div class="panel"><div class="section-block-title"><svg viewBox="0 0 24 24"></svg> ${title}</div><div class="section-block-sub">sub</div><div class="dynamic-section" id="${id}"></div><p class="dyn-sort-hint"></p><button type="button" class="btn-add-dyn">${add}</button></div>`;
const html = `<body class="cv-editor-mode"><div class="cv-form-col">
  <div class="panel"><div class="panel-header"><div><div class="panel-title">Informations personnelles</div></div></div>
    <input id="inp-nom"><input id="inp-prenom"><div class="panel-divider"></div>
    <div class="section-block-title"><svg></svg> Profil professionnel</div><div class="section-block-sub">x</div><textarea id="inp-profil"></textarea></div>
  ${panel('Expériences professionnelles', 'experienceSect', 'Ajouter une expérience')}
  ${panel('Formations académiques', 'formationSect', 'Ajouter une formation')}
  ${panel('Compétences', 'competenceSect', 'Ajouter une compétence')}
  ${panel('Références professionnelles', 'refSect', 'Ajouter une référence')}
  <div id="cvsBody"></div>
</div></body>`;

function boot(cols, saved) {
  const dom = new JSDOM(html, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'http://localhost/' });
  const w = dom.window;
  const layout = cols || [
    { key: 'profil', label: 'Profil', col: 'main' }, { key: 'experiences', label: 'Expériences', col: 'main' },
    { key: 'formations', label: 'Formation', col: 'main' }, { key: 'competences', label: 'Compétences', col: 'side' },
    { key: 'references', label: 'Références', col: 'side' },
  ];
  w.cvsLayout = () => layout;
  w.cvsExtSaved = saved || {};
  const titles = {};
  w.cvsApi = {
    info: (k) => { const i = layout.findIndex(s => s.key === k); return i < 0 ? null : { title: titles[k] || layout[i].label, def: layout[i].label, canUp: i > 0, canDown: i < layout.length - 1 }; },
    rename: () => {}, move: () => {}, order: () => layout.map(s => s.key),
  };
  w.showToast = () => {};
  w.HTMLElement.prototype.scrollIntoView = function () {};
  w.eval(read('studio.core.js'));
  ['studio.dialog.js', 'studio.secopts.js', 'studio.sections.js', 'studio.placement.js', 'studio.extras.js', 'studio.sectionmenu.js'].forEach(f => w.eval(read(f)));
  w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
  return { w, d: w.document, S: w.PHCvStudio };
}
const click = (w, el) => el.dispatchEvent(new w.MouseEvent('click', { bubbles: true, cancelable: true }));
const keys = (cl, c) => cl.lists[c].join(',');

/* ── 1. Listes de colonnes (miroir de l'algorithme serveur) ─────────────────────────────────────── */
{
  const { S } = boot();
  const P = S.placement;
  const cl = P._columnLists();
  t('colonnes : principale = main, latérale = side', cl.main === 'main' && cl.side === 'side');
  t('colonne principale dans l\'ordre du modèle', keys(cl, 'main') === 'profil,experiences,formations');
  t('barre latérale dans l\'ordre du modèle', keys(cl, 'side') === 'competences,references');
  t('applyPlacement : tout en haut', P._applyPlacement(['a', 'b', 'c'], { c: '' }).join() === 'c,a,b');
  t('applyPlacement : après une autre', P._applyPlacement(['a', 'b', 'c'], { a: 'c' }).join() === 'b,c,a');
  t('applyPlacement : ancre absente → fin de colonne', P._applyPlacement(['a', 'b', 'c'], { a: 'zz' }).join() === 'b,c,a');
  t('applyPlacement : emplacement mv:<clé> retrouvé', P._applyPlacement(['a', 'mv:b', 'c'], { b: '' }).join() === 'mv:b,a,c');
}

/* ── 2. Modèle d'une section ─────────────────────────────────────────────────────────────────────── */
{
  const { S } = boot();
  const P = S.placement;
  const m = P.model('experiences');
  t('modèle : section déplaçable', !!m && m.key === 'experiences' && m.canSide === true);
  t('modèle : deux colonnes proposées', m.cols.length === 2 && m.cols[0].id === 'main' && m.cols[1].id === 'side');
  t('modèle : libellés de colonnes', m.cols[0].label === 'Colonne principale' && m.cols[1].label === 'Barre latérale');
  t('modèle : la section ne se propose pas à elle-même', m.cols[0].items.map(i => i.key).join() === 'profil,formations');
  t('modèle : position actuelle = après le profil', m.current.col === 'main' && m.current.after === 'profil');
  t('modèle : identité sans emplacement', P.model('identite') === null && !P.available('identite'));
  t('modèle : clé inconnue refusée', P.model('nimporte') === null && P.model('__proto__') === null);
  t('available : vrai pour une section déplaçable', P.available('experiences') === true);
}

/* ── 3. Application : colonne + position, configuration minimale ───────────────────────────────── */
{
  const { S } = boot();
  const P = S.placement, SO = S.secopts;
  P.apply('formations', 'main', '');
  t('apply : « tout en haut » enregistré', SO.toConfig().place && SO.toConfig().place.formations === '');
  t('apply : listes mises à jour (formations en tête)', keys(P._columnLists(), 'main') === 'formations,profil,experiences');
  P.apply('formations', 'main', 'experiences');
  t('apply : retour à la place naturelle → aucun écart conservé', !SO.toConfig().place);
  P.apply('experiences', 'side', 'competences');
  t('apply : changement de colonne (barre latérale)', SO.get('experiences').side === true && keys(P._columnLists(), 'side') === 'competences,experiences,references');
  t('apply : écart enregistré après « competences »', SO.toConfig().place.experiences === 'competences' && SO.toConfig().opts.experiences.side === true);
  P.apply('experiences', 'main', 'profil');
  t('apply : retour colonne principale, place d\'origine : config vide', !SO.toConfig().place && !(SO.toConfig().opts || {}).experiences);
  t('apply : clé inconnue ignorée', P.apply('nimporte', 'main', '') === false);
  P.apply('formations', 'side', '');
  t('apply : tout en haut de la barre latérale', keys(P._columnLists(), 'side') === 'formations,competences,references');
  // restauration (annuler / rétablir) : l'état revient sans erreur
  SO.restore({});
  t('restore : emplacement effacé', !SO.toConfig().place && keys(P._columnLists(), 'main') === 'profil,experiences,formations');
}

/* ── 4. Modèle à une seule colonne ───────────────────────────────────────────────────────────────── */
{
  const { S } = boot([{ key: 'profil', label: 'Profil', col: 'main' }, { key: 'experiences', label: 'Expériences', col: 'main' }, { key: 'formations', label: 'Formation', col: 'main' }]);
  const m = S.placement.model('formations');
  t('une colonne : pas de choix de colonne', m && m.canSide === false && m.cols.length === 1);
  t('une colonne : positions proposées', S.placement.available('formations') === true);
  const solo = boot([{ key: 'profil', label: 'Profil', col: 'main' }]);
  t('une seule section : rien à proposer', solo.S.placement.available('profil') === false);
}

/* ── 5. Fenêtre « Emplacement de la section » ────────────────────────────────────────────────────── */
{
  const { w, d, S } = boot();
  S.placement.open('experiences');
  const dlg = d.querySelector('.cvpl-dlg');
  t('fenêtre ouverte, habillage cv.fr', !!dlg && dlg.classList.contains('cvfr-dlg'));
  t('fenêtre : titre', /Emplacement de la section/.test(dlg.textContent));
  t('fenêtre : rappel de la section', /Section « Expériences »/.test(dlg.querySelector('.cvpl-sub').textContent));
  const segs = [...dlg.querySelectorAll('.cvd-seg-btn')];
  t('fenêtre : deux boutons de colonne, principale active', segs.length === 2 && segs[0].classList.contains('is-on') && segs[0].getAttribute('aria-pressed') === 'true');
  const radios = () => [...dlg.querySelectorAll('.cvpl-list input')];
  t('fenêtre : positions de la colonne principale', radios().length === 3 && radios().map(r => r.value).join('|') === '|profil|formations');
  t('fenêtre : position actuelle cochée', radios().filter(r => r.checked).map(r => r.value).join() === 'profil');
  t('fenêtre : dernière position = « Tout en bas »', /Tout en bas/.test(dlg.querySelectorAll('.cvpl-opt')[2].textContent) && /Tout en haut/.test(dlg.querySelectorAll('.cvpl-opt')[0].textContent));
  click(w, segs[1]);
  t('fenêtre : colonne latérale → positions de la barre latérale', radios().map(r => r.value).join('|') === '|competences|references');
  t('fenêtre : par défaut « tout en bas » de l\'autre colonne', radios().filter(r => r.checked).map(r => r.value).join() === 'references');
  radios()[0].checked = true; radios()[0].dispatchEvent(new w.Event('change', { bubbles: true }));
  const buttons = [...dlg.querySelectorAll('.cvd-actions .cvai-btn')];
  t('fenêtre : boutons Annuler / Appliquer', buttons.length === 2 && /Annuler/.test(buttons[0].textContent) && /Appliquer/.test(buttons[1].textContent) && buttons[1].classList.contains('cvai-primary'));
  click(w, buttons[1]);
  t('Appliquer : fenêtre fermée', !d.querySelector('.cvpl-dlg'));
  t('Appliquer : section en tête de la barre latérale', keys(S.placement._columnLists(), 'side') === 'experiences,competences,references');
  t('Appliquer : configuration envoyée au serveur', S.secopts.toConfig().place.experiences === '' && S.secopts.toConfig().opts.experiences.side === true);

  S.placement.open('formations');
  const dlg2 = d.querySelector('.cvpl-dlg');
  click(w, dlg2.querySelectorAll('.cvd-actions .cvai-btn')[0]);
  t('Annuler : rien ne change', !d.querySelector('.cvpl-dlg') && S.secopts.toConfig().place.experiences === '' && !S.secopts.toConfig().place.formations);
  S.placement.open('formations'); S.placement.open('references');
  t('une seule fenêtre à la fois', d.querySelectorAll('.cvpl-dlg').length === 1);
}

/* ── 6. Menu ⋮ : Emplacement…, Masquer, Garder sur une page, Saut de page avant ───────────────────── */
{
  const { w, d, S } = boot();
  const sections = S.sections, SO = S.secopts;
  const g = d.querySelector('.cvs-acc-more');
  S.sections.open('experiences');
  SO.openMenu('experiences', { left: 10, top: 10, right: 30, bottom: 30 }, 'form');
  const m = d.querySelector('.cvm');
  const lbl = () => [...m.querySelectorAll('.cvm-item .cvm-lbl')].map(e => e.textContent);
  t('menu : entrée « Emplacement… »', lbl().indexOf('Emplacement…') >= 0);
  t('menu : options Masquer / Garder / Saut de page', lbl().some(x => /Masquer/.test(x)) && lbl().some(x => /Ne pas couper/.test(x)) && lbl().some(x => /nouvelle page/.test(x)));
  const sw = (re) => [...m.querySelectorAll('.cvm-item')].filter(x => re.test(x.textContent))[0];
  click(w, sw(/Masquer/));
  t('Masquer : option enregistrée', SO.get('experiences').hide === true && SO.toConfig().opts.experiences.hide === true);
  const badge = [...d.querySelectorAll('.cvs-badge')].filter(b => !b.hidden);
  t('Masquer : pastille « Masquée » dans le formulaire', badge.length === 1 && badge[0].textContent === 'Masquée');
  click(w, sw(/nouvelle page/));
  t('Saut de page avant : enregistré', SO.toConfig().page_before.join() === 'experiences');
  click(w, sw(/Ne pas couper/));
  t('Garder sur une seule page : enregistré', SO.toConfig().opts.experiences.keep === true);
  click(w, sw(/Masquer/));
  t('Démasquer : pastille retirée', [...d.querySelectorAll('.cvs-badge')].every(b => b.hidden) && !SO.toConfig().opts.experiences.hide);
  click(w, sw(/Emplacement…/));
  t('menu → « Emplacement… » ouvre la fenêtre et ferme le menu', !!d.querySelector('.cvpl-dlg') && !d.querySelector('.cvm'));
}

console.log(ok + ' réussis, ' + ko + ' échoués');
process.exit(ko ? 1 : 0);
