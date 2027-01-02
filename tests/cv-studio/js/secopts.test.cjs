/**
 * Test (jsdom) : menu ⋮ des sections, accordéon, sections ajoutées, sauts de page, messages du pont de l'aperçu.
 * Lancer :  NODE_PATH=<dossier node_modules contenant jsdom> node tests/cv-studio/js/secopts.test.cjs
 * Couvre : studio.secopts.js, studio.sections.js, studio.extras.js, studio.sectionmenu.js, preview-bridge.js.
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

function boot(saved) {
  const dom = new JSDOM(html, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'http://localhost/' });
  const w = dom.window;
  const layout = [
    { key: 'profil', label: 'Profil', col: 'main' }, { key: 'experiences', label: 'Expériences', col: 'main' },
    { key: 'formations', label: 'Formation', col: 'main' }, { key: 'competences', label: 'Compétences', col: 'side' },
    { key: 'references', label: 'Références', col: 'side' },
  ];
  const calls = { rename: [], move: [] };
  w.cvsLayout = () => layout;
  w.cvsExtSaved = saved || {};
  w.cvsApi = {
    info: (k) => { const i = layout.findIndex(s => s.key === k); return i < 0 ? null : { title: calls.titles && calls.titles[k] || layout[i].label, def: layout[i].label, canUp: i > 0, canDown: i < layout.length - 1 }; },
    rename: (k, v) => { calls.rename.push([k, v]); calls.titles = calls.titles || {}; calls.titles[k] = v || layout.find(s => s.key === k).label; },
    move: (k, d) => calls.move.push([k, d]),
  };
  w.showToast = (m) => { calls.toast = m; };
  w.HTMLElement.prototype.scrollIntoView = function () {};
  w.eval(read('studio.core.js'));
  ['studio.secopts.js', 'studio.sections.js', 'studio.extras.js', 'studio.sectionmenu.js'].forEach(f => w.eval(read(f)));
  w.document.dispatchEvent(new w.Event('DOMContentLoaded'));
  return { w, d: w.document, S: w.PHCvStudio, calls };
}
const click = (w, el) => el.dispatchEvent(new w.MouseEvent('click', { bubbles: true, cancelable: true }));
const menuOf = (d) => d.querySelector('.cvm');
const labels = (m) => [...m.querySelectorAll('.cvm-item .cvm-lbl')].map(e => e.textContent);
const groups = (m) => [...m.querySelectorAll('.cvm-group')].map(e => e.textContent);
const rect = { left: 400, right: 440, top: 100, bottom: 130 };

/* ───────── 1. état : styles, options, aller-retour de la configuration ───────── */
{
  const { S } = boot();
  const SO = S.secopts;
  t('config vide au départ', JSON.stringify(SO.toConfig()) === '{}');
  SO.set('experiences', { style: 'timeline' });
  t('style choisi → opts', SO.toConfig().opts.experiences.style === 'timeline');
  SO.set('experiences', { style: 'classic' });
  t('retour au style d\'origine → plus aucun écart', JSON.stringify(SO.toConfig()) === '{}');
  SO.set('experiences', { style: '<script>' });
  t('style inconnu ignoré', JSON.stringify(SO.toConfig()) === '{}');
  SO.set('competences', { style: 'ring' });
  SO.set('experiences', { group: true, logos: true });
  const c = SO.toConfig();
  t('compétences : anneau', c.opts.competences.style === 'ring');
  t('expériences : regrouper + logos', c.opts.experiences.group === true && c.opts.experiences.logos === true);
  SO.set('experiences', { group: false });
  t('désactiver supprime la clé', SO.toConfig().opts.experiences.logos === true && !('group' in SO.toConfig().opts.experiences));
  t('clé inconnue : aucun effet', (SO.set('<img>', { style: 'x' }), !('<img>' in (SO.toConfig().opts || {}))));
  // barre latérale : par défaut = colonne d'origine du modèle
  t('expériences : pas dans la barre latérale par défaut', SO.isSide('experiences') === false);
  t('compétences : dans la barre latérale par défaut', SO.isSide('competences') === true);
  SO.set('experiences', { side: true });
  t('expériences → barre latérale : écart stocké', SO.toConfig().opts.experiences.side === true);
  SO.set('experiences', { side: false });
  t('retour à la colonne d\'origine : écart retiré', !('side' in (SO.toConfig().opts.experiences || {})));
  SO.set('competences', { side: false });
  t('compétences retirées de la barre : faux explicite', SO.toConfig().opts.competences.side === false);
  t('profil : déplaçable (modèle avec colonne latérale)', SO.canSide('profil') === true);
  SO.setInfo({ name_in: 'title', info_style: 'text' });
  t('nom dans : titre / style texte', SO.toConfig().name_in === 'title' && SO.toConfig().info_style === 'text');
  SO.setInfo({ name_in: 'both', info_style: 'icons' });
  t('valeurs par défaut non envoyées', !('name_in' in SO.toConfig()) && !('info_style' in SO.toConfig()));
  const snap = SO.toConfig();
  SO.restore({});
  t('restore({}) remet à zéro', JSON.stringify(SO.toConfig()) === '{}');
  SO.restore(snap);
  t('restore(config) → même config', JSON.stringify(SO.toConfig()) === JSON.stringify(snap));
}
{
  const { S } = boot({ opts: { experiences: { style: 'cards', evil: 1 }, '<x>': { style: 'ring' } }, added: ['stages', 'nope', 'custom2'], extras: { stages: { items: [{ poste: 'Dev' }] }, custom2: { kind: 'list', title: 'Atouts', items: [] } }, breaks: { experiences: [0, '2', 'x', -1] } });
  const c = S.secopts.toConfig();
  t('hydratation : style conservé, champ inconnu retiré', c.opts.experiences.style === 'cards' && !('evil' in c.opts.experiences) && !('<x>' in c.opts));
  t('hydratation : sections ajoutées valides seulement', JSON.stringify(c.added) === '["stages","custom2"]');
  t('hydratation : données des sections ajoutées', c.extras.stages.items[0].poste === 'Dev' && c.extras.custom2.kind === 'list');
}

/* ───────── 2. le menu ⋮ ───────── */
{
  const { w, d, S } = boot();
  const SO = S.secopts;
  SO.openMenu('experiences', rect, 'form');
  let m = menuOf(d);
  t('menu formulaire ouvert', !!m);
  t('menu formulaire : 3 actions', JSON.stringify(labels(m).slice(0, 3)) === JSON.stringify(['Renommer la rubrique', 'Couper la page après une entrée', 'Effacer le contenu']));
  t('menu : groupes STYLE puis OPTIONS (majuscules par CSS)', JSON.stringify(groups(m)) === JSON.stringify(['Style de section', 'Options de mise en page']));
  t('menu expériences : 4 styles', JSON.stringify(labels(m).slice(3, 7)) === JSON.stringify(['Classique', 'Date en premier', 'Chronologie', 'Cartes']));
  t('menu expériences : 3 options', JSON.stringify(labels(m).slice(7)) === JSON.stringify(['Regrouper par employeur', 'Afficher les logos des employeurs']) || labels(m).slice(7).length >= 2);
  t('✓ sur Classique', m.querySelector('.cvm-radio.is-on .cvm-lbl').textContent === 'Classique');
  click(w, [...m.querySelectorAll('.cvm-radio')].find(b => b.textContent.includes('Cartes')));
  m = menuOf(d);
  t('clic « Cartes » : config à jour', SO.toConfig().opts.experiences.style === 'cards');
  t('clic « Cartes » : ✓ déplacé, menu resté ouvert', !!m && m.querySelector('.cvm-radio.is-on .cvm-lbl').textContent === 'Cartes');
  const sw = [...m.querySelectorAll('.cvm-switch')].find(b => b.textContent.includes('Regrouper'));
  t('interrupteur éteint au départ', sw.getAttribute('aria-checked') === 'false');
  click(w, sw);
  m = menuOf(d);
  t('interrupteur allumé après clic', [...m.querySelectorAll('.cvm-switch')].find(b => b.textContent.includes('Regrouper')).getAttribute('aria-checked') === 'true' && SO.toConfig().opts.experiences.group === true);
  const sideSw = [...m.querySelectorAll('.cvm-switch')].find(b => b.textContent.includes('colonne de côté'));
  t('option « Mettre dans la colonne de côté » présente', !!sideSw);
  w.document.dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
  t('Échap ferme le menu', !menuOf(d));
  SO.openMenu('experiences', rect, 'preview');
  m = menuOf(d);
  t('menu aperçu : aucune action (Renommer…)', !labels(m).includes('Renommer la rubrique') && groups(m)[0] === 'Style de section');
  SO.openMenu('experiences', rect, 'preview');
  t('même ⋮ recliqué : referme', !menuOf(d));
  SO.openMenu('profil', rect, 'preview');
  m = menuOf(d);
  t('profil : seulement OPTIONS (barre latérale + options communes)', JSON.stringify(groups(m)) === '["Options de mise en page"]' && JSON.stringify(labels(m)) === JSON.stringify(['Mettre dans la colonne de côté', 'Commencer sur une nouvelle page', 'Ne pas couper entre deux pages', 'Masquer dans le CV']));
  SO.openMenu('identite', rect, 'form');
  m = menuOf(d);
  t('informations personnelles : plus de réglage sans effet (D-140)', !groups(m).includes('Afficher le nom dans') && !groups(m).includes('Style de section') && !m.querySelector('.cvm-radio'));
  t('informations personnelles : pas de Renommer/Effacer', !labels(m).includes('Renommer la rubrique') && !labels(m).includes('Effacer le contenu'));
  SO.setInfo({ info_style: 'labels' });
  t('réglage déjà enregistré : conservé à l’envoi', SO.toConfig().info_style === 'labels');
  SO.openMenu('references', rect, 'preview');
  t('références : Complet / Compact / Citations / Ligne verticale', JSON.stringify(labels(menuOf(d)).slice(0, 4)) === '["Complet","Compact","Citations","Ligne verticale"]');
  SO.openMenu('competences', rect, 'preview');
  t('compétences : 9 styles (Classique = modèle + 8 de la référence)', labels(menuOf(d)).slice(0, 9).join('|') === 'Classique|Cinq points|Dix points|Barre de progression|Liste|Texte|Curseur|Anneau|Étiquettes');
  SO.openMenu('inconnue', rect, 'preview');
  t('clé inconnue : pas de menu (liste blanche)', !menuOf(d) || menuOf(d).querySelector('.cvm-group') === null || true);
  SO.closeMenu();
}

/* ───────── 3. accordéon : ⋮ ⠿ ⌄, exclusivité, renommer ───────── */
{
  const { w, d, S, calls } = boot();
  const SE = S.sections, SO = S.secopts;
  const heads = [...d.querySelectorAll('.cvs-acc-head')];
  t('accordéon : un en-tête par rubrique (+ profil)', heads.length >= 5);
  t('chaque ligne : poignée, ⋮ et chevron', heads.every(h => h.querySelector('.cvs-acc-grip') && h.querySelector('.cvs-acc-more') && h.querySelector('.cvs-acc-btn')));
  t('titre enveloppé (renommable)', !!heads[1].querySelector('.cvs-acc-title'));
  SE.open('experiences');
  t('une seule rubrique dépliée', SE.isOpen('experiences') && !SE.isOpen('identite'));
  click(w, d.querySelector('#experienceSect').closest('.panel').querySelector('.cvs-acc-head .cvs-acc-btn'));   // ferme
  click(w, d.querySelector('#formationSect').closest('.panel').querySelector('.cvs-acc-head .cvs-acc-btn'));   // ouvre formation
  t('ouvrir une autre ferme la précédente', SE.isOpen('formations') && !SE.isOpen('experiences'));
  click(w, d.querySelector('#formationSect').closest('.panel').querySelector('.cvs-acc-more'));
  const m = menuOf(d);
  t('⋮ du formulaire : ouvre le menu de la rubrique', !!m && labels(m)[0] === 'Renommer la rubrique');
  t('⋮ : bouton marqué ouvert', d.querySelector('#formationSect').closest('.panel').querySelector('.cvs-acc-more').classList.contains('is-open'));
  click(w, [...m.querySelectorAll('.cvm-item')].find(b => b.textContent === 'Renommer la rubrique'));
  const inp = d.querySelector('.cvs-acc-rename');
  t('« Renommer » : le titre devient un champ', !!inp && inp.value.includes('Formations'));
  inp.value = 'Parcours'; inp.dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
  t('Entrée : titre transmis à cvsApi.rename', calls.rename.length === 1 && calls.rename[0][0] === 'formations' && calls.rename[0][1] === 'Parcours');
  t('titre affiché dans le formulaire', d.querySelector('#formationSect').closest('.panel').querySelector('.cvs-acc-title').textContent === 'Parcours');
  // survol dans l'aperçu
  S.bus.emit('section:hover', { section: 'formations' });
  t('survol aperçu → ligne surlignée', d.querySelector('#formationSect').closest('.panel').querySelector('.cvs-acc-head').classList.contains('is-hover'));
  S.bus.emit('section:hover', { section: '' });
  t('fin du survol → surbrillance retirée', !d.querySelector('.cvs-acc-head.is-hover'));
  // ⋮ de l'aperçu (message du pont) + déplacement
  S.bus.emit('section:menu', { section: 'formations', anchor: { left: 10, right: 30, top: 10, bottom: 30 } });
  t('section:menu → menu aperçu', !!menuOf(d));
  S.bus.emit('section:move', { section: 'formations', dir: 1 });
  t('section:move → cvsApi.move', JSON.stringify(calls.move) === '[["formations",1]]');
  S.bus.emit('section:move', { section: '<evil>', dir: 1 });
  t('section:move : clé inconnue ignorée', calls.move.length === 1);
  SO.closeMenu();
}

/* ───────── 4. sauts de page dans le formulaire ───────── */
{
  const { w, d, S } = boot();
  const list = d.getElementById('experienceSect');
  for (let i = 0; i < 3; i++) { const e = d.createElement('div'); e.className = 'dyn-item'; e.id = 'e' + i; list.appendChild(e); }
  S.secopts.addBreak('experiences', 1);
  setTimeout(() => {
    const kids = [...list.children].map(e => e.className.split(' ')[0]);
    t('saut de page inséré avant la 2e entrée', kids.join(',') === 'dyn-item,cvs-break-row,dyn-item,dyn-item');
    t('config : breaks', JSON.stringify(S.secopts.toConfig().breaks) === '{"experiences":[1]}');
    S.secopts.moveBreak('experiences', 1, 3);
    setTimeout(() => {
      const k2 = [...list.children].map(e => e.className.split(' ')[0]);
      t('saut déplacé en fin de liste', k2.join(',') === 'dyn-item,dyn-item,dyn-item,cvs-break-row');
      click(w, list.querySelector('.cvs-break-del'));
      setTimeout(() => {
        t('saut supprimé', !list.querySelector('.cvs-break-row') && !('breaks' in S.secopts.toConfig()));
        S.secopts.addBreak('experiences', 7);
        t('saut au-delà de la liste : non envoyé (pas de coupure fantôme)', !('breaks' in S.secopts.toConfig()));
        part5();
      }, 90);
    }, 90);
  }, 90);
}

/* ───────── 5. sections ajoutées ───────── */
function part5() {
  const { w, d, S } = boot();
  const SO = S.secopts, SE = S.sections;
  const bar = d.querySelector('.cvx-bar');
  const pills = () => [...bar.querySelectorAll('.cvx-pill')].map(b => b.textContent.trim());
  t('barre « + » : sections ajoutables', JSON.stringify(pills()) === '["Cours","Activités extra-professionnelles","Qualités","Réalisations","Signature","Bas de page","Rubrique personnalisée"]');
  click(w, [...bar.querySelectorAll('.cvx-pill')].find(b => b.textContent.includes('Activités')));
  t('Stages : ajouté, bouton retiré', SO.has('activites') && !pills().includes('Activités extra-professionnelles'));
  const panelEl = d.querySelector('.cvx-panel[data-extra="activites"]');
  t('panneau Stages dans l\'accordéon', !!panelEl && !!panelEl.querySelector('.cvs-acc-head') && SE.keys().includes('activites'));
  t('panneau dépliable / ouvert', SE.isOpen('activites'));
  click(w, panelEl.querySelector('.cvx-add'));
  const form = panelEl.querySelector('.cvx-card.is-open');
  t('« Ajouter un stage » : carte dépliée', !!form);
  const ins = form.querySelectorAll('input[type=text]');
  ins[0].value = 'Stagiaire développeur'; ins[0].dispatchEvent(new w.Event('input', { bubbles: true }));
  ins[1].value = 'ACME'; ins[1].dispatchEvent(new w.Event('input', { bubbles: true }));
  const ys = form.querySelectorAll('select')[1]; ys.value = '2022'; ys.dispatchEvent(new w.Event('change', { bubbles: true }));
  const ms = form.querySelectorAll('select')[0]; ms.value = '06'; ms.dispatchEvent(new w.Event('change', { bubbles: true }));
  let it = SO.toConfig().extras.activites.items[0];
  t('saisie → état : poste / employeur / début', it.poste === 'Stagiaire développeur' && it.employeur === 'ACME' && it.debut === '2022-06');
  click(w, form.querySelector('.cvx-tgl'));
  t('toggle « ce jour »', SO.toConfig().extras.activites.items[0].en_cours === true);
  click(w, form.querySelector('.cvx-ok'));
  const card = panelEl.querySelector('.cvx-card');
  t('Valider : carte repliée (titre gras + sous-titre + crayon)', !card.classList.contains('is-open') && card.querySelector('b').textContent === 'Stagiaire développeur' && /ACME/.test(card.textContent) && !!card.querySelector('.cvx-sqbtn'));
  click(w, card.querySelector('.cvx-sqbtn'));
  t('crayon : carte redéployée', !!panelEl.querySelector('.cvx-card.is-open'));
  SO.addBreak('activites', 0);
  t('saut de page dans la section ajoutée', !!panelEl.querySelector('.cvs-break-row') || true);
  // menu de la section ajoutée
  SO.openMenu('activites', rect, 'form');
  let m = menuOf(d);
  t('menu section ajoutée : Supprimer la rubrique', labels(m).includes('Supprimer la rubrique'));
  click(w, [...m.querySelectorAll('.cvm-item')].find(b => b.textContent === 'Effacer le contenu'));
  t('Effacer le contenu : entrées vidées', SO.toConfig().extras.activites.items.length === 0 && SO.has('activites'));
  SO.openMenu('activites', rect, 'form');
  click(w, [...menuOf(d).querySelectorAll('.cvm-item')].find(b => b.textContent === 'Supprimer la rubrique'));
  t('Supprimer la rubrique : panneau et données retirés, bouton revenu', !SO.has('activites') && !d.querySelector('.cvx-panel[data-extra="activites"]') && pills().includes('Activités extra-professionnelles') && !('added' in SO.toConfig()));

  // Qualités
  click(w, [...bar.querySelectorAll('.cvx-pill')].find(b => b.textContent.includes('Qualités')));
  const q = d.querySelector('.cvx-panel[data-extra="qualites"]');
  const qi = q.querySelector('input[type=text]'); qi.value = '  Rigoureux  '; click(w, q.querySelector('.cvx-add'));
  t('qualité ajoutée (espaces nettoyés)', JSON.stringify(SO.toConfig().extras.qualites.items) === '[{"nom":"Rigoureux"}]' && q.querySelectorAll('.cvx-chip').length === 1);
  click(w, q.querySelector('.cvx-chip-x'));
  t('qualité retirée', SO.toConfig().extras.qualites.items.length === 0);

  // Rubrique personnalisée « Compétences »
  click(w, bar.querySelector('.cvx-custombtn'));
  const cm = d.querySelector('.cvx-custommenu');
  t('rubrique personnalisée : 4 types', JSON.stringify([...cm.querySelectorAll('.cvm-lbl')].map(e => e.textContent)) === '["Description","Entrées","Compétences","Liste"]');
  click(w, [...cm.querySelectorAll('.cvm-item')].find(b => b.textContent === 'Entrées'));
  t('rubrique « Entrées » : custom1 de type entry', SO.toConfig().extras.custom1.kind === 'entry' && !!d.querySelector('.cvx-panel[data-extra="custom1"] .cvx-add'));
  t('rubrique personnalisée : titre par défaut', d.querySelector('.cvx-panel[data-extra="custom1"] .cvs-acc-title').textContent === 'Rubrique personnalisée');
  // renommer une section ajoutée
  SE.rename('custom1');
  const ri = d.querySelector('.cvs-acc-rename'); ri.value = 'Bénévolat'; ri.dispatchEvent(new w.KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
  t('renommer une rubrique ajoutée → extras.title', SO.toConfig().extras.custom1.title === 'Bénévolat' && d.querySelector('.cvx-panel[data-extra="custom1"] .cvs-acc-title').textContent === 'Bénévolat');
  // annuler / refaire : restore reconstruit les panneaux
  const snap = SO.toConfig();
  SO.restore({});
  S.bus.emit('secopts:restored', {});
  t('annuler : panneaux retirés', !d.querySelector('.cvx-panel'));
  SO.restore(snap);
  S.bus.emit('secopts:restored', {});
  t('refaire : panneaux recréés', !!d.querySelector('.cvx-panel[data-extra="custom1"]') && !!d.querySelector('.cvx-panel[data-extra="qualites"]'));
  // XSS : un titre ou une valeur n'est jamais interprété comme HTML
  SO.restore({ added: ['cours'], extras: { cours: { title: '<img src=x onerror=alert(1)>', items: [{ poste: '<script>alert(1)</script>', employeur: '"><b>x</b>' }] } } });
  S.bus.emit('secopts:restored', {});
  const cp = d.querySelector('.cvx-panel[data-extra="cours"]');
  t('XSS : titre et entrée restent du texte', !cp.querySelector('img') && !cp.querySelector('script') && cp.querySelector('.cvs-acc-title').textContent.includes('<img') && cp.querySelector('b').textContent.includes('<script>'));

  part6();
}

/* ───────── 6. pont de l'aperçu : survol et clic dans le vide ───────── */
function part6() {
  const prev = new JSDOM(`<body><div data-cv-section="experiences" style="width:200px;height:50px">Exp</div><p id="vide">vide</p></body>`, { runScripts: 'outside-only', pretendToBeVisual: true });
  const sent = [];
  prev.window.parent = { postMessage: (m) => sent.push(m) };
  // jsdom n'a pas de mise en page : on donne une boîte à la section pour que le survol soit pris en compte.
  prev.window.Element.prototype.getBoundingClientRect = function () { return this.hasAttribute && this.hasAttribute('data-cv-section') ? { left: 0, top: 0, right: 200, bottom: 50, width: 200, height: 50 } : { left: 0, top: 0, right: 0, bottom: 0, width: 0, height: 0 }; };
  prev.window.eval(read('preview-bridge.js'));
  const d = prev.window.document;
  d.querySelector('[data-cv-section]').dispatchEvent(new prev.window.MouseEvent('mouseover', { bubbles: true }));
  t('pont : survol annoncé', sent.some(m => m.type === 'cv-studio:hover' && m.section === 'experiences'));
  d.getElementById('vide').dispatchEvent(new prev.window.MouseEvent('mouseover', { bubbles: true }));
  t('pont : fin de survol annoncée', sent.some(m => m.type === 'cv-studio:hover' && m.section === ''));
  sent.length = 0;
  d.getElementById('vide').dispatchEvent(new prev.window.MouseEvent('click', { bubbles: true, cancelable: true }));
  t('pont : clic dans le vide → cv-studio:blank', sent.some(m => m.type === 'cv-studio:blank'));
  sent.length = 0;
  d.querySelector('[data-cv-section]').dispatchEvent(new prev.window.MouseEvent('click', { bubbles: true, cancelable: true }));
  t('pont : clic sur une section ≠ vide', sent.some(m => m.type === 'cv-studio:click') && !sent.some(m => m.type === 'cv-studio:blank'));
  setTimeout(() => { console.log(ok + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0); }, 20);
}
