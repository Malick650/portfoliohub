/**
 * CV STUDIO — module « extras » : sections AJOUTÉES sous le formulaire
 * ─────────────────────────────────────────────────────────────────────────────
 * Boutons « + » en bas du formulaire (comme sur le site de référence) : Cours, Stages, Activités extra-professionnelles,
 * Qualités, Réalisations, Signature, Bas de page, « Rubrique personnalisée ⌄ » (Description / Entrées / Compétences / Liste).
 * (Références et Certificats existent déjà comme rubriques du formulaire : ils n'ont donc pas de bouton.)
 * Chaque bouton disparaît une fois la section ajoutée ; la section devient une ligne de l'accordéon (⋮, ⠿, renommer…).
 *
 * Données : tout vit dans Studio.secopts (extras[clé]) et part avec section_config ; le serveur re-valide tout
 * (App\Support\Cv\CvSections::sanitize). Ce module n'écrit JAMAIS de HTML venu de l'utilisateur : tout passe par
 * textContent / value ; seuls les champs de texte enrichi (studio.richtext.js) contiennent du HTML, nettoyé côté serveur.
 *
 *   entrée  (Cours, Stages, Activités, rubrique « Entrées »)  carte repliée (titre gras, sous-titre gris, crayon) ou déployée
 *                                                              (champs, corbeille, « ✓ Valider »), « Ajouter … », lignes « Saut de page »
 *   qualité (Qualités, rubriques « Compétences » / « Liste »)   puces à saisir (Entrée) et à supprimer
 *   texte   (Réalisations, Bas de page, rubrique « Description »)   éditeur de texte enrichi
 *   signature                                                  Ville, Date, cadre de signature → fenêtre Dessiner / Taper / Importer
 *
 * API (Studio.extras) : rename(clé)  clear(clé)  signatureDialog(clé)
 */
PHCvStudio.define('extras', function (Studio) {
  'use strict';
  var U = Studio.util, SO = Studio.secopts, SE = Studio.sections;
  var col = U.$('.cv-form-col');
  var ref = U.$('#refSect', col || document);
  var refPanel = ref && ref.closest('.panel');
  if (!col || !SO || !SE || !refPanel) { return {}; }

  var MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  var ICON = {
    plus: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>',
    pencil: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>',
    trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>',
    check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    eraser: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 20H9L3.6 14.6a2 2 0 010-2.8l8-8a2 2 0 012.8 0l6 6a2 2 0 010 2.8L13 20"/><path d="M7 11l6 6"/></svg>',
    chev: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>',
    close: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>',
    pen: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>',
    alignLeft: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>',
    alignCenter: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="12" x2="18" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>',
    alignRight: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="6" y1="18" x2="21" y2="18"/></svg>',
    list: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="3.5" cy="6" r="1"/><circle cx="3.5" cy="12" r="1"/><circle cx="3.5" cy="18" r="1"/></svg>',
  };

  /** Sections ajoutables : libellés du bouton, type d'éditeur, libellés des champs. */
  var DEF = {
    cours: { type: 'entry', title: 'Cours', add: 'Ajouter un cours', f: { poste: 'Cours', employeur: 'Établissement' } },
    stages: { type: 'entry', title: 'Stages', add: 'Ajouter un stage', f: { poste: 'Intitulé du stage', employeur: 'Employeur' } },
    activites: { type: 'entry', title: 'Activités extra-professionnelles', add: 'Ajouter une activité', f: { poste: 'Activité', employeur: 'Sous-titre' } },
    qualites: { type: 'quality', title: 'Qualités', add: 'Ajouter une qualité', ph: 'Ex. : Rigoureux' },
    realisations: { type: 'rich', title: 'Réalisations', label: 'Description' },
    signature: { type: 'signature', title: 'Signature' },
    pied: { type: 'rich', title: 'Bas de page', label: 'Contenu' },
  };
  var CUSTOM = { text: 'Description', entry: 'Entrées', skills: 'Compétences', list: 'Liste' };
  // « Stages » n'est plus proposé : un stage se saisit dans Expériences (champ « Type »). Une rubrique Stages déjà créée reste affichée et modifiable.
  var BAR = ['cours', 'activites', 'qualites', 'realisations', 'signature', 'pied'];
  var CUSTOM_RE = /^custom[1-9]$/;

  function defOf(key) {
    if (DEF[key]) { return DEF[key]; }
    var d = SO.extra(key) || {}, kind = d.kind || 'text';
    var t = kind === 'entry' ? 'entry' : (kind === 'text' ? 'rich' : 'quality');
    return { type: t, title: 'Rubrique personnalisée', add: kind === 'entry' ? 'Ajouter une entrée' : 'Ajouter', label: 'Description',
             f: { poste: 'Intitulé', employeur: 'Sous-titre' }, ph: kind === 'list' ? 'Ex. : Permis B' : 'Ex. : Gestion de projet' };
  }
  function titleOf(key) { var d = SO.extra(key) || {}; return d.title || defOf(key).title; }

  var panels = {};        // clé → { panel, body, open: index de la carte dépliée }
  var seq = 0;

  /* ─────────────────────────────────── utilitaires de champs ─────────────────────────────────── */
  function uid(key, name) { return 'cvx-' + key + '-' + name + '-' + (++seq); }

  function field(label, input, id) {
    return U.el('div', { class: 'form-group' }, [U.el('label', { class: 'form-label', for: id, text: label }), input]);
  }
  function textInput(value, ph, max, onInput, id) {
    var i = U.el('input', { type: 'text', class: 'form-input', id: id, maxlength: String(max), placeholder: ph || '' });
    i.value = value || '';
    i.addEventListener('input', function () { onInput(i.value); });
    return i;
  }
  function iconBtn(cls, html, label, onClick) {
    var b = U.el('button', { type: 'button', class: cls, 'aria-label': label, title: label, html: html });
    b.addEventListener('click', onClick);
    return b;
  }
  function notify() { Studio.bus.emit('form:changed', { source: 'extras' }); }

  /** Mois + année → « AAAA-MM » (ou « AAAA » seul, ou ''). */
  function dateField(label, value, onChange, key) {
    var m = /^(\d{4})(?:-(\d{2}))?$/.exec(value || ''), y = m ? m[1] : '', mo = m && m[2] ? m[2] : '';
    var sm = U.el('select', { class: 'form-select', 'aria-label': U.tr('{0} — mois', [label]), id: uid(key, 'm') });
    sm.appendChild(U.el('option', { value: '', text: 'Mois' }));
    MONTHS.forEach(function (n, i) { var v = ('0' + (i + 1)).slice(-2), o = U.el('option', { value: v, text: n }); if (v === mo) { o.selected = true; } sm.appendChild(o); });
    var sy = U.el('select', { class: 'form-select', 'aria-label': U.tr('{0} — année', [label]), id: uid(key, 'y') });
    sy.appendChild(U.el('option', { value: '', text: 'Année' }));
    for (var a = new Date().getFullYear() + 6; a >= 1960; a--) { var o = U.el('option', { value: String(a), text: String(a) }); if (String(a) === y) { o.selected = true; } sy.appendChild(o); }
    function emit() { onChange(sy.value ? (sy.value + (sm.value ? '-' + sm.value : '')) : ''); }
    sm.addEventListener('change', emit); sy.addEventListener('change', emit);
    return U.el('div', { class: 'form-group' }, [U.el('div', { class: 'form-label', text: label }), U.el('div', { class: 'cvx-date' }, [sm, sy])]);
  }
  function toggle(label, on, onChange, key) {
    var id = uid(key, 'tg'), cb = U.el('input', { type: 'checkbox', id: id, class: 'cvx-tgl' });
    cb.checked = !!on;
    cb.addEventListener('change', function () { onChange(cb.checked); });
    return U.el('label', { class: 'cvx-toggle', for: id }, [cb, U.el('span', { class: 'cvx-sw', 'aria-hidden': 'true' }, [U.el('i')]), U.el('span', { text: label })]);
  }
  /**
   * Champ de texte enrichi. `ai` (facultatif) = { kind, keyEl(), ctx() } : il reçoit le bouton « Suggestions de l'IA » (studio.ai.js lit
   * ta._aiSpec). keyEl = champ à remplir avant de pouvoir demander (poste…), ctx = contexte envoyé à l'IA.
   */
  function richField(label, html, onInput, key, ai) {
    var id = uid(key, 'rt'), ta = U.el('textarea', { class: 'form-textarea', id: id, 'data-rich': '1', rows: '4' });
    ta.value = html || '';
    ta.addEventListener('input', function () { onInput(ta.value); });
    if (ai) { ta._aiSpec = ai; }
    var g = field(label, ta, id);
    if (Studio.richtext && Studio.richtext.enhance) { Studio.richtext.enhance(ta); }
    return g;
  }

  /* ──────────────────────────────────────── éditeurs ──────────────────────────────────────── */
  function render(key) {
    var p = panels[key];
    if (!p) { return; }
    var d = defOf(key);
    p.body.textContent = '';
    if (d.type === 'entry') { renderEntries(key, d, p); }
    else if (d.type === 'quality') { renderQuality(key, d, p); }
    else if (d.type === 'rich') { renderRich(key, d, p); }
    else if (d.type === 'signature') { renderSignature(key, p); }
    SE.refresh(key);
  }

  function data(key) { return SO.extra(key) || {}; }
  function items(key) { var x = data(key); if (!Array.isArray(x.items)) { x.items = []; } return x.items; }

  function renderEntries(key, d, p) {
    var list = items(key), wrap = U.el('div', { class: 'cvx-items' });
    var brk = SO.breaks(key);
    list.forEach(function (it, i) {
      if (brk.indexOf(i) >= 0) { wrap.appendChild(SO.breakRow(key, i, list.length)); }
      wrap.appendChild(p.open === i ? entryForm(key, d, it, i) : entryCard(key, it, i));
    });
    if (brk.indexOf(list.length) >= 0 && list.length) { wrap.appendChild(SO.breakRow(key, list.length, list.length)); }
    p.body.appendChild(wrap);
    var add = U.el('button', { type: 'button', class: 'btn-add-dyn cvx-add', html: ICON.plus + ' ' });
    add.appendChild(document.createTextNode(d.add));
    add.addEventListener('click', function () {
      if (list.length >= 30) { U.toast('Limite de 30 entrées atteinte.', 'error'); return; }
      list.push({ poste: '', employeur: '', ville: '', debut: '', fin: '', en_cours: false, description: '' });
      p.open = list.length - 1; render(key); notify();
      var f = U.$('input,textarea', p.body.querySelector('.cvx-card.is-open')); if (f) { f.focus(); }
    });
    p.body.appendChild(add);
  }

  function entryCard(key, it, i) {
    var p = panels[key];
    var sub = [it.employeur, [it.debut, it.en_cours ? 'ce jour' : it.fin].filter(Boolean).join(' – ')].filter(Boolean).join(' · ');
    var card = U.el('div', { class: 'cvx-card' }, [
      U.el('div', { class: 'cvx-card-txt' }, [U.el('b', { text: it.poste || 'Sans titre' }), sub ? U.el('span', { text: sub }) : null]),
      iconBtn('cvx-sqbtn', ICON.pencil, 'Modifier', function () { p.open = i; render(key); }),
    ]);
    return card;
  }

  function entryForm(key, d, it, i) {
    var p = panels[key], list = items(key);
    var idP = uid(key, 'p'), idE = uid(key, 'e'), idV = uid(key, 'v');
    function sync(name) { return function (v) { it[name] = v; if (name === 'en_cours' && v) { it.fin = ''; } }; }
    var fin = dateField('Date de fin', it.fin, function (v) { it.fin = v; }, key);
    var tg = toggle('ce jour', it.en_cours, function (on) { it.en_cours = on; fin.classList.toggle('is-off', on); notify(); }, key);
    fin.classList.toggle('is-off', !!it.en_cours);
    var posteIn = textInput(it.poste, '', 120, sync('poste'), idP), employeurIn = textInput(it.employeur, '', 120, sync('employeur'), idE);
    // Suggestions de l'IA : « Cours » décrit une formation, les autres entrées (stage, activité, rubrique libre) un poste.
    var ai = key === 'cours'
      ? { kind: 'formation_description', keyEl: function () { return posteIn; }, ctx: function () { return { diplome: it.poste || '', etablissement: it.employeur || '' }; } }
      : { kind: 'experience_description', keyEl: function () { return posteIn; }, ctx: function () { return { poste: it.poste || '', entreprise: it.employeur || '' }; } };
    var form = U.el('div', { class: 'cvx-card is-open' }, [
      U.el('div', { class: 'form-row' }, [
        field(d.f.poste, posteIn, idP),
        field(d.f.employeur, employeurIn, idE),
      ]),
      U.el('div', { class: 'form-row' }, [field('Ville', textInput(it.ville, '', 80, sync('ville'), idV), idV)]),
      U.el('div', { class: 'form-row' }, [dateField('Date de début', it.debut, function (v) { it.debut = v; }, key), fin]),
      tg,
      richField('Description', it.description, function (v) { it.description = v; }, key, ai),
      U.el('div', { class: 'cvx-actions' }, [
        iconBtn('cvx-sqbtn cvx-del', ICON.trash, 'Supprimer', function () {
          // Confirmation avant de retirer l'entrée (on ne supprime jamais d'un seul toucher)
          var name = String(it.poste || '').replace(/\s+/g, ' ').trim();
          Studio.dialog.confirm({ title: name ? U.tr('Supprimer « {0} » ?', [name.length > 48 ? name.slice(0, 47) + '…' : name]) : U.tr('Supprimer cet élément ?'), text: U.tr('Cet élément sera retiré de votre CV.'), ok: U.tr('Supprimer'), cancel: U.tr('Annuler') }).then(function (yes) {
            if (!yes) { return; }
            var at = list.indexOf(it); if (at < 0) { return; }
            list.splice(at, 1); p.open = -1; render(key); notify();
          });
        }),
        U.el('button', { type: 'button', class: 'cvx-ok', html: ICON.check + ' ', onclick: function () { p.open = -1; render(key); notify(); } }, []),
      ]),
    ]);
    form.querySelector('.cvx-ok').appendChild(document.createTextNode('Valider'));
    return form;
  }

  function renderQuality(key, d, p) {
    var list = items(key), chips = U.el('div', { class: 'cvx-chips', role: 'list' });
    function draw() {
      chips.textContent = '';
      list.forEach(function (it, i) {
        chips.appendChild(U.el('span', { class: 'cvx-chip', role: 'listitem' }, [
          U.el('span', { text: it.nom }),
          iconBtn('cvx-chip-x', ICON.close, U.tr('Retirer {0}', [it.nom]), function () { list.splice(i, 1); draw(); notify(); SE.refresh(key); }),
        ]));
      });
    }
    var id = uid(key, 'q'), input = U.el('input', { type: 'text', class: 'form-input', id: id, maxlength: '80', placeholder: d.ph || '' });
    function commit() {
      var v = input.value.replace(/\s+/g, ' ').trim();
      if (!v) { return; }
      if (list.length >= 30) { U.toast('Limite de 30 éléments atteinte.', 'error'); return; }
      list.push({ nom: v }); input.value = ''; draw(); notify(); SE.refresh(key);
    }
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); commit(); } });
    var add = U.el('button', { type: 'button', class: 'btn-add-dyn cvx-add', html: ICON.plus + ' ' });
    add.appendChild(document.createTextNode(d.add));
    add.addEventListener('click', commit);
    draw();
    p.body.appendChild(chips);
    var qrow = U.el('div', { class: 'cvx-qrow' }, [input, add]);
    p.body.appendChild(qrow);
    // « Suggestions de l'IA » (puces « + mot ») : qualités et rubriques libres de type « Compétences » ; les listes libres n'ont pas de thème connu.
    var aiKind = key === 'qualites' ? 'qualites' : ((SO.extra(key) || {}).kind === 'skills' ? 'competences' : null);
    if (aiKind && Studio.ai && Studio.ai.suggestList) {
      Studio.ai.suggestList({
        kind: aiKind, addBtn: add, host: qrow,
        names: function () { return list.map(function (x) { return x.nom; }); },
        add: function (t) { if (list.length < 30 && !list.some(function (x) { return x.nom.toLowerCase() === t.toLowerCase(); })) { list.push({ nom: t }); draw(); notify(); SE.refresh(key); } },
      });
    }
  }

  function renderRich(key, d, p) {
    var x = data(key);
    p.body.appendChild(richField(d.label, x.html, function (v) { x.html = v; SE.refresh(key); }, key));
  }

  /**
   * Champ « Signature » du formulaire (cv.fr) : Ville | Date, puis le libellé « Signature » suivi d'un ⋮ (Modifier / Supprimer, visible
   * seulement quand une signature existe) et un cadre gris de 256 × 128 px (icône de stylo, ou la signature) → fenêtre Dessiner / Taper / Importer.
   */
  function renderSignature(key, p) {
    var x = data(key), idC = uid(key, 'c'), idD = uid(key, 'd'), D = Studio.dialog;
    var date = U.el('input', { type: 'date', class: 'form-input', id: idD });
    date.value = x.date || '';
    date.addEventListener('input', function () { x.date = date.value; });
    var box = U.el('button', { type: 'button', class: 'cvx-sigbox', 'aria-label': x.image ? 'Modifier la signature' : 'Ajouter une signature' });
    if (x.image && /^data:image\/png;base64,[A-Za-z0-9+\/=]+$/.test(x.image)) { box.appendChild(U.el('img', { alt: 'Signature', src: x.image })); }
    else { box.innerHTML = ICON.pen; }
    box.addEventListener('click', function () { signatureDialog(key); });
    var lbl = U.el('div', { class: 'cvf-lbl' }, [U.el('span', { class: 'form-label', text: 'Signature' })]);
    if (x.image && D) {
      var more = U.el('button', { type: 'button', class: 'cvf-more', 'aria-label': 'Options de la signature', 'aria-haspopup': 'menu', 'aria-expanded': 'false', title: 'Options de la signature', html: D.icon.dots });
      more.addEventListener('click', function () {
        D.menu([
          { icon: D.icon.pencil, label: 'Modifier', run: function () { signatureDialog(key); } },
          { icon: D.icon.trash, label: 'Supprimer', run: function () { delete x.image; render(key); notify(); } },
        ], more.getBoundingClientRect(), more);
      });
      lbl.appendChild(more);
    }
    p.body.appendChild(U.el('div', { class: 'form-row' }, [
      field('Ville', textInput(x.city, '', 60, function (v) { x.city = v; }, idC), idC), field('Date', date, idD),
    ]));
    p.body.appendChild(U.el('div', { class: 'form-group cvx-sigfield' }, [lbl, box]));
    p.body.appendChild(alignField(key));
  }

  /**
   * « Alignement » de la signature sur la feuille : gauche, centré ou droite (3 boutons-icônes). C'est le MÊME réglage que ⋮ › Alignement
   * (Studio.secopts, option « align ») : les deux se suivent, quel que soit celui qu'on utilise.
   */
  function alignField(key) {
    var wrap = U.el('div', { class: 'form-group cvx-alignfield' }, [U.el('div', { class: 'cvf-lbl' }, [U.el('span', { class: 'form-label', text: 'Alignement' })])]);
    var grp = U.el('div', { class: 'cvx-seg', role: 'radiogroup', 'aria-label': 'Alignement' }), btns = [];
    [['left', 'Aligné à gauche', ICON.alignLeft], ['center', 'Centré', ICON.alignCenter], ['right', 'Aligné à droite', ICON.alignRight]].forEach(function (a) {
      var b = U.el('button', { type: 'button', class: 'cvx-segbtn', role: 'radio', title: a[1], 'aria-label': a[1], html: a[2] });
      b.setAttribute('data-align', a[0]);
      b.addEventListener('click', function () { SO.set(key, { align: a[0] }); });
      btns.push(b); grp.appendChild(b);
    });
    function sync() {
      var cur = SO.get(key).align;
      btns.forEach(function (b) { var on = b.getAttribute('data-align') === cur; b.classList.toggle('is-on', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); });
    }
    sync();
    var off = Studio.bus.on('secopts:changed', function () { if (!wrap.isConnected) { off(); return; } sync(); });    // le formulaire est redessiné : on se désabonne
    wrap.appendChild(grp);
    return wrap;
  }

  /* ═══════════════════════════════ fenêtre « Signature » (Dessiner / Taper / Importer) ═══════════════════════════════
     Mise en page de cv.fr : fenêtre de 512 px (studio.dialog.js + classe .cvfr-dlg), onglets pleine largeur, zone grise de 472 × 236 px,
     puis une rangée  [pastilles de couleur] [Police de caractères ⌃ | Effacer] ............ [Valider].
       Dessiner  tracé à la souris / au doigt / au stylet (Pointer Events), « Effacer »
       Taper     le texte s'écrit directement dans la zone grise, dans la police choisie (liste qui s'ouvre vers le haut, aperçu de chaque police)
       Importer  zone pointillée (glisser-déposer ou clic) ; une couleur autre que le noir REMPLACE l'encre (le fond clair devient transparent)
     Résultat : PNG transparent recadré sur le tracé, ≤ 150 Ko (le serveur re-valide : 1200 × 600 px, 150 Ko, PNG uniquement). */
  var COLORS = [['#000000', 'Noir'], ['#0000ff', 'Bleu'], ['#ff0000', 'Rouge']];
  var FONTS = [['Dancing Script', '"Dancing Script","Brush Script MT","Segoe Script",cursive'],      // fichiers : public/fonts/signature (cv-studio.css, section 15)
               ['Great Vibes', '"Great Vibes","Snell Roundhand","Apple Chancery",cursive'],
               ['Kaushan Script', '"Kaushan Script","Marker Felt","Comic Sans MS",cursive']];
  var CW = 600, CH = 300;               // résolution du PNG exporté (le serveur accepte jusqu'à 1200 × 600 et 150 Ko)
  var MAX_BYTES = 150000;

  /** PNG data-URI ≤ 150 Ko : on réduit l'image jusqu'à ce qu'elle tienne. */
  function exportPng(canvas) {
    var c = canvas, url = c.toDataURL('image/png');
    for (var n = 0; n < 5 && url.length * 0.75 > MAX_BYTES; n++) {
      var s = document.createElement('canvas');
      s.width = Math.max(120, Math.round(c.width * 0.75)); s.height = Math.max(60, Math.round(c.height * 0.75));
      s.getContext('2d').drawImage(c, 0, 0, s.width, s.height);
      c = s; url = c.toDataURL('image/png');
    }
    return url.length * 0.75 <= MAX_BYTES ? url : null;
  }

  /** Recadre le dessin sur son contenu (marges transparentes retirées) pour que la signature remplisse son cadre. */
  function trim(canvas) {
    var ctx = canvas.getContext('2d'), w = canvas.width, h = canvas.height, d;
    try { d = ctx.getImageData(0, 0, w, h).data; } catch (e) { return canvas; }
    var x0 = w, y0 = h, x1 = -1, y1 = -1;
    for (var y = 0; y < h; y++) { for (var x = 0; x < w; x++) { if (d[(y * w + x) * 4 + 3] > 8) { if (x < x0) { x0 = x; } if (x > x1) { x1 = x; } if (y < y0) { y0 = y; } if (y > y1) { y1 = y; } } } }
    if (x1 < 0) { return null; }
    var pad = 8, sx = Math.max(0, x0 - pad), sy = Math.max(0, y0 - pad), sw = Math.min(w, x1 + pad) - sx, sh = Math.min(h, y1 + pad) - sy;
    var out = document.createElement('canvas'); out.width = sw; out.height = sh;
    out.getContext('2d').drawImage(canvas, sx, sy, sw, sh, 0, 0, sw, sh);
    return out;
  }

  /** Importer : couleur ≠ noir → l'encre prend cette couleur (plus l'image est sombre, plus elle est opaque). Noir = image inchangée. */
  function recolor(src, hex) {
    if (hex === COLORS[0][0]) { return src; }
    var c = document.createElement('canvas'); c.width = src.width; c.height = src.height;
    var g = c.getContext('2d'), im; g.drawImage(src, 0, 0);
    try { im = g.getImageData(0, 0, c.width, c.height); } catch (e) { return src; }
    var d = im.data, r = parseInt(hex.slice(1, 3), 16), gr = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    for (var i = 0; i < d.length; i += 4) {
      var lum = (d[i] * 0.299 + d[i + 1] * 0.587 + d[i + 2] * 0.114) / 255;
      d[i + 3] = Math.round(d[i + 3] * Math.min(1, (1 - lum) * 1.5)); d[i] = r; d[i + 1] = gr; d[i + 2] = b;
    }
    g.putImageData(im, 0, 0);
    return c;
  }

  function signatureDialog(key) {
    var D = Studio.dialog;
    if (!D) { return; }
    var x = data(key), color = COLORS[0][0], tab = 'draw', fontIdx = 0, typed = '', imported = null, dirty = false;
    var win = D.open({ title: 'Signature', label: 'Signature', cls: 'cvfr-dlg cvx-sigdlg', onClose: teardown });

    var tabs = {}, panes = {};
    var ok = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary cvx-ok', text: 'Valider', disabled: '' });
    var erase = U.el('button', { type: 'button', class: 'cvai-btn cvx-erase' }, [U.el('span', { html: ICON.eraser, 'aria-hidden': 'true' }), document.createTextNode(' Effacer')]);
    var err = U.el('div', { class: 'cvai-error', role: 'alert', hidden: '' });
    function setReady(v) { if (v) { ok.removeAttribute('disabled'); } else { ok.setAttribute('disabled', ''); } }
    function showErr(m) { err.textContent = m || ''; err.hidden = !m; }
    function family() { return FONTS[fontIdx][1]; }
    /** Les polices sont des fichiers : on attend leur chargement avant de dessiner dans un canvas (sinon police de secours). */
    function whenFont(cb) {
      if (!document.fonts || !document.fonts.load) { cb(); return; }
      document.fonts.load('64px ' + family().split(',')[0]).then(cb, cb);
    }

    /* ——— Dessiner : souris / doigt / stylet, trait lissé ——— */
    var canvas = U.el('canvas', { class: 'cvx-canvas', width: String(CW), height: String(CH), 'aria-label': 'Zone de dessin de la signature' });
    var ctx = canvas.getContext('2d');
    var drawing = false, last = null;
    function pos(e) { var r = canvas.getBoundingClientRect(); return { x: (e.clientX - r.left) * CW / r.width, y: (e.clientY - r.top) * CH / r.height }; }
    canvas.addEventListener('pointerdown', function (e) {
      if (tab !== 'draw') { return; }
      e.preventDefault(); drawing = true; last = pos(e);
      try { canvas.setPointerCapture(e.pointerId); } catch (x2) { /* ignoré */ }
      ctx.fillStyle = color; ctx.beginPath(); ctx.arc(last.x, last.y, 2, 0, 6.283); ctx.fill();
      dirty = true; setReady(true);
    });
    canvas.addEventListener('pointermove', function (e) {
      if (!drawing) { return; }
      var p2 = pos(e);
      ctx.strokeStyle = color; ctx.lineWidth = 4; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
      ctx.beginPath(); ctx.moveTo(last.x, last.y); ctx.lineTo(p2.x, p2.y); ctx.stroke(); last = p2;
    });
    function stop() { drawing = false; }
    canvas.addEventListener('pointerup', stop); canvas.addEventListener('pointercancel', stop); canvas.addEventListener('pointerleave', stop);
    erase.addEventListener('click', function () { ctx.clearRect(0, 0, CW, CH); dirty = false; setReady(false); });

    /* ——— Taper : le texte s'écrit dans la zone grise (WYSIWYG) ——— */
    var txt = U.el('input', { type: 'text', class: 'cvx-sigtext', maxlength: '40', placeholder: 'Tapez votre nom', autocomplete: 'off', spellcheck: 'false', 'aria-label': 'Texte de la signature' });
    var measure = document.createElement('canvas').getContext('2d');
    function applyTyped() {                                                    // police, couleur et taille (réduite si le texte déborde)
      var w = (txt.clientWidth || 440) - 32, size = 104;
      txt.style.fontFamily = family(); txt.style.color = color;
      if (typed) { do { measure.font = size + 'px ' + family(); size -= 4; } while (measure.measureText(typed).width > w && size > 28); }
      txt.style.fontSize = size + 'px';
    }
    txt.addEventListener('input', function () { typed = txt.value.replace(/\s+/g, ' ').trim(); applyTyped(); setReady(!!typed); });
    function renderTyped() {                                                    // même rendu, dans un canvas transparent pour l'export
      var c = document.createElement('canvas'), g, size = 150; c.width = CW; c.height = CH; g = c.getContext('2d');
      g.fillStyle = color; g.textBaseline = 'middle'; g.textAlign = 'center';
      do { g.font = size + 'px ' + family(); size -= 6; } while (g.measureText(typed).width > CW - 40 && size > 24);
      g.fillText(typed, CW / 2, CH / 2);
      return c;
    }

    /* ——— liste « Police de caractères » (s'ouvre vers le haut, chaque ligne montre le texte dans sa police) ——— */
    var fontBtn = U.el('button', { type: 'button', class: 'cvx-fontbtn', 'aria-haspopup': 'listbox', 'aria-expanded': 'false' }, [
      U.el('span', { class: 'cvx-aa', text: 'Aa', 'aria-hidden': 'true' }), U.el('span', { class: 'cvx-fontlbl', text: 'Police de caractères' }),
      U.el('span', { class: 'cvx-chev', html: ICON.chev, 'aria-hidden': 'true' }),
    ]);
    var fontList = U.el('ul', { class: 'cvx-fontlist', role: 'listbox', 'aria-label': 'Police de caractères', hidden: '' });
    var fontWrap = U.el('div', { class: 'cvx-fontwrap' }, [fontBtn, fontList]);
    function pickFont(i) { fontIdx = i; closeList(); applyTyped(); whenFont(applyTyped); setReady(!!typed); txt.focus(); }
    function buildList() {
      fontList.textContent = '';
      FONTS.forEach(function (f, i) {
        var li = U.el('li', { class: 'cvx-fontopt', role: 'option', tabindex: '-1', 'aria-selected': i === fontIdx ? 'true' : 'false', 'aria-label': f[0] }, [
          U.el('span', { class: 'cvx-tick', html: i === fontIdx ? ICON.check : '', 'aria-hidden': 'true' }),
          U.el('span', { class: 'cvx-sample', text: typed || 'Signature', style: 'font-family:' + f[1] }),
        ]);
        li.addEventListener('click', function () { pickFont(i); });
        li.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pickFont(i); }
          else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault(); var n = li[e.key === 'ArrowDown' ? 'nextSibling' : 'previousSibling']; if (n) { n.focus(); }
          }
        });
        fontList.appendChild(li);
      });
    }
    function openList() { buildList(); fontList.hidden = false; fontBtn.setAttribute('aria-expanded', 'true'); var sel = U.$('[aria-selected="true"]', fontList); if (sel) { sel.focus(); } }
    function closeList() { fontList.hidden = true; fontBtn.setAttribute('aria-expanded', 'false'); }
    fontBtn.addEventListener('click', function () { if (fontList.hidden) { openList(); } else { closeList(); } });
    function onDown(e) { if (!fontList.hidden && !fontWrap.contains(e.target)) { closeList(); } }
    function onWinKey(e) {                                                      // Échap referme d'abord la liste (écouteur « window » : passe avant celui de la fenêtre)
      if (e.key === 'Escape' && !fontList.hidden) { e.preventDefault(); e.stopPropagation(); closeList(); fontBtn.focus(); }
    }
    document.addEventListener('mousedown', onDown, true);
    window.addEventListener('keydown', onWinKey, true);
    function teardown() { document.removeEventListener('mousedown', onDown, true); window.removeEventListener('keydown', onWinKey, true); }

    /* ——— Importer ——— */
    var file = U.el('input', { type: 'file', accept: 'image/png,image/jpeg,image/webp', hidden: '' });
    var thumb = U.el('img', { class: 'cvx-imp', alt: 'Image importée', hidden: '' });
    var drop = U.el('div', { class: 'cvd-drop cvx-updrop', tabindex: '0', role: 'button', 'aria-label': 'Importer une image de signature' }, [
      U.el('span', { class: 'cvd-dropico cvx-dropico', html: ICON.pen, 'aria-hidden': 'true' }),
      U.el('p', { text: 'Faites glisser et déposez votre image ici ou cliquez pour l’importer.' }),
      U.el('span', { class: 'cvai-btn cvai-primary', text: 'Importer l’image' }),
      thumb,
    ]);
    function takeFile(f) {
      showErr('');
      if (!f) { return; }
      if (!/^image\/(png|jpeg|webp)$/.test(f.type) || f.size > 6 * 1024 * 1024) { showErr('Image refusée : PNG, JPEG ou WebP, 6 Mo maximum.'); return; }
      var url = URL.createObjectURL(f), im = new Image();
      im.onload = function () {
        var k = Math.min(1, CW / im.width, CH / im.height), c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(im.width * k)); c.height = Math.max(1, Math.round(im.height * k));
        c.getContext('2d').drawImage(im, 0, 0, c.width, c.height);
        URL.revokeObjectURL(url);
        imported = c; thumb.src = c.toDataURL('image/png'); thumb.hidden = false; drop.classList.add('has-img'); setReady(true);
      };
      im.onerror = function () { URL.revokeObjectURL(url); showErr('Impossible de lire cette image.'); };
      im.src = url;
    }
    drop.addEventListener('click', function () { file.click(); });
    drop.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); file.click(); } });
    file.addEventListener('change', function () { takeFile(file.files && file.files[0]); file.value = ''; });
    ['dragenter', 'dragover'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
    drop.addEventListener('drop', function (e) { takeFile(e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]); });

    /* ——— couleurs (toujours visibles, comme sur cv.fr) ——— */
    var swatches = U.el('div', { class: 'cvx-colors', role: 'radiogroup', 'aria-label': 'Couleur' });
    COLORS.forEach(function (c) {
      var b = U.el('button', { type: 'button', class: 'cvx-color' + (c[0] === color ? ' is-on' : ''), role: 'radio', 'aria-checked': c[0] === color ? 'true' : 'false', 'aria-label': c[1], title: c[1], style: 'background:' + c[0] });
      b.innerHTML = ICON.check;
      b.addEventListener('click', function () {
        color = c[0];
        U.$$('.cvx-color', swatches).forEach(function (o) { var on = o === b; o.classList.toggle('is-on', on); o.setAttribute('aria-checked', on ? 'true' : 'false'); });
        applyTyped();
      });
      swatches.appendChild(b);
    });

    /* ——— onglets ——— */
    panes.draw = U.el('div', { class: 'cvx-pane' }, [canvas]);
    panes.type = U.el('div', { class: 'cvx-pane cvx-typearea' }, [txt]);
    panes.up = U.el('div', { class: 'cvx-pane' }, [drop, file]);
    var tabBar = U.el('div', { class: 'cvd-seg', role: 'tablist' });
    [['draw', 'Dessiner'], ['type', 'Taper'], ['up', 'Importer']].forEach(function (t) {
      var b = U.el('button', { type: 'button', class: 'cvd-seg-btn', role: 'tab', 'aria-selected': 'false', text: t[1] });
      b.addEventListener('click', function () { selectTab(t[0]); });
      tabs[t[0]] = b; tabBar.appendChild(b);
    });
    function selectTab(name) {
      tab = name; showErr(''); closeList();
      Object.keys(tabs).forEach(function (k) {
        tabs[k].classList.toggle('is-on', k === name); tabs[k].setAttribute('aria-selected', k === name ? 'true' : 'false');
        panes[k].hidden = k !== name;
      });
      fontWrap.hidden = name !== 'type'; erase.hidden = name !== 'draw';
      setReady(name === 'draw' ? dirty : (name === 'type' ? !!typed : !!imported));
      if (name === 'type') { applyTyped(); whenFont(applyTyped); txt.focus(); }
    }

    ok.addEventListener('click', function () {
      function finish() {
        var src = tab === 'draw' ? canvas : (tab === 'type' ? renderTyped() : recolor(imported, color));
        var t = src && trim(src), url = t ? exportPng(t) : null;
        if (!url) { showErr('La signature est vide ou trop volumineuse.'); return; }
        x.image = url; win.close(); render(key); notify();
      }
      if (tab === 'type') { whenFont(finish); } else { finish(); }
    });

    win.body.appendChild(tabBar); win.body.appendChild(panes.draw); win.body.appendChild(panes.type); win.body.appendChild(panes.up); win.body.appendChild(err);
    win.actions.appendChild(swatches); win.actions.appendChild(fontWrap); win.actions.appendChild(erase); win.actions.appendChild(ok);
    selectTab('draw');
  }

  /* ═══════════════════════════════════ panneaux (accordéon) et barre « + » ═══════════════════════════════════ */
  function buildPanel(key) {
    var title = U.el('div', { class: 'section-block-title' }, [U.el('span', { html: ICON.list, class: 'cvx-ico' }), document.createTextNode(' ' + titleOf(key))]);
    var body = U.el('div', { class: 'cvx-body' });
    var panel = U.el('div', { class: 'panel cvx-panel', 'data-extra': key }, [title, body]);
    bar.parentNode.insertBefore(panel, bar);
    var p = panels[key] = { panel: panel, body: body, open: -1, header: title };
    render(key);
    SE.register({ key: key, label: defOf(key).title }, {
      header: title, body: [body], panel: panel,
      empty: function () { return isEmpty(key); },
      first: function () { return U.$('input,textarea,select,button.cvx-sigbox,.cv-rte', body); },
      clear: function () { return clear(key); },
      count: function () { return Array.isArray(data(key).items) ? data(key).items.length : 0; },
      rename: function (text) { var x = data(key); if (text && text !== defOf(key).title) { x.title = text; } else { delete x.title; } notify(); },
      getTitle: function () { return titleOf(key); },
    });
  }
  function isEmpty(key) {
    var x = data(key), t = defOf(key).type;
    if (t === 'signature') { return !x.image && !x.city && !x.date; }
    if (t === 'rich') { return !String(x.html || '').replace(/<[^>]*>/g, '').trim(); }
    return !(Array.isArray(x.items) && x.items.length);
  }
  function clear(key) {
    var x = data(key), t = defOf(key).type;
    if (t === 'signature') { delete x.image; x.city = ''; x.date = ''; }
    else if (t === 'rich') { x.html = ''; }
    else { x.items = []; if (panels[key]) { panels[key].open = -1; } }
    render(key); notify();
    return true;
  }
  function dropPanel(key) {
    var p = panels[key];
    if (!p) { return; }
    SE.unregister(key);
    if (p.panel.parentNode) { p.panel.parentNode.removeChild(p.panel); }
    delete panels[key];
  }

  /** Aligne les panneaux sur l'état (ajout, suppression, annulation / rétablissement). */
  function syncPanels() {
    var want = SO.added();
    Object.keys(panels).forEach(function (k) { if (want.indexOf(k) < 0) { dropPanel(k); } });
    want.forEach(function (k) { if (!panels[k]) { buildPanel(k); } });
    drawBar();
  }

  var bar = U.el('div', { class: 'cvx-bar', role: 'group', 'aria-label': 'Ajouter une rubrique' });
  refPanel.parentNode.insertBefore(bar, refPanel.nextSibling);
  var customMenu = null;

  function closeCustom() {
    if (customMenu && customMenu.parentNode) { customMenu.parentNode.removeChild(customMenu); }
    customMenu = null;
    document.removeEventListener('mousedown', outsideCustom, true);
  }
  Studio.bus.on('ui:dismiss', function () { if (customMenu) { closeCustom(); } });
  function outsideCustom(e) { if (customMenu && !customMenu.contains(e.target) && !e.target.closest('.cvx-custombtn')) { closeCustom(); } }

  function pill(label, onClick, extra) {
    var b = U.el('button', { type: 'button', class: 'cvx-pill' + (extra ? ' ' + extra : ''), html: ICON.plus + ' ' });
    b.appendChild(document.createTextNode(label));
    b.addEventListener('click', onClick);
    return b;
  }

  function addAndOpen(key) {
    if (!SO.addSection(key)) { return; }
    syncPanels();
    SE.open(key);
    var f = panels[key] && U.$('input,textarea,select,.cv-rte', panels[key].body);
    if (f && f.focus) { f.focus(); }
    if (panels[key]) { panels[key].panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
  }

  function drawBar() {
    closeCustom();
    bar.textContent = '';
    BAR.forEach(function (k) { if (!SO.has(k)) { bar.appendChild(pill(DEF[k].title, function () { addAndOpen(k); })); } });
    var used = SO.added().filter(function (k) { return CUSTOM_RE.test(k); }).length;
    if (used < 6) {
      var cb = pill('Rubrique personnalisée', function () {
        if (customMenu) { closeCustom(); return; }
        customMenu = U.el('div', { class: 'cvm cvx-custommenu', role: 'menu', 'aria-label': 'Type de rubrique' });
        Object.keys(CUSTOM).forEach(function (kind) {
          var it = U.el('button', { type: 'button', class: 'cvm-item cvm-action', role: 'menuitem' }, [U.el('span', { class: 'cvm-lbl', text: CUSTOM[kind] })]);
          it.addEventListener('click', function () {
            closeCustom();
            var k = SO.nextCustom();
            if (!k || !SO.addSection(k)) { return; }
            SO.setExtra(k, { kind: kind, title: '' }, true);
            dropPanel(k); syncPanels();                      // le panneau est reconstruit avec le bon type de rubrique
            SE.open(k); notify();
            var f = panels[k] && U.$('input,textarea,select,.cv-rte', panels[k].body); if (f && f.focus) { f.focus(); }
          });
          customMenu.appendChild(it);
        });
        document.body.appendChild(customMenu);
        var r = cb.getBoundingClientRect(), w = customMenu.offsetWidth, h = customMenu.offsetHeight;
        var top = r.bottom + 6 + h > window.innerHeight - 8 ? r.top - 6 - h : r.bottom + 6;
        customMenu.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
        customMenu.style.top = Math.max(8, top) + 'px';
        document.addEventListener('mousedown', outsideCustom, true);
      }, 'cvx-custombtn');
      cb.insertAdjacentHTML('beforeend', ' <span class="cvx-chev">' + ICON.chev + '</span>');
      bar.appendChild(cb);
    }
  }

  Studio.bus.on('secopts:changed', function (d) { if (d && d.key && !panels[d.key] && SO.has(d.key)) { syncPanels(); } else if (d && d.key && panels[d.key] && !SO.has(d.key)) { syncPanels(); } });
  Studio.bus.on('secopts:restored', function () { Object.keys(panels).forEach(dropPanel); syncPanels(); });
  Studio.bus.on('secopts:changed', function (d) {                    // un saut de page ajouté / déplacé redessine les lignes de la section
    if (d && d.key && panels[d.key] && defOf(d.key).type === 'entry') { render(d.key); }
  });

  syncPanels();

  return {
    rename: function (key) { SE.rename(key); },
    clear: clear,
    remove: function (key) { SO.removeSection(key); },
    signatureDialog: signatureDialog,
  };
});
