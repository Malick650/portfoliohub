/**
 * CV STUDIO — module « import » : bloc d'accueil du formulaire (« Gagnez du temps ») et fenêtre « Importer mon CV »
 * ───────────────────────────────────────────────────────────────────────────────────────────────────────────
 * Le bloc du haut s'adresse à quelqu'un qui n'a jamais utilisé l'outil : il EXPLIQUE (une phrase) puis propose UN SEUL bouton,
 * qui dit en toutes lettres ce qu'on peut faire (importer son ancien CV, le prendre en photo, ou coller ses informations) et
 * ouvre la fenêtre « Importer mon CV » ; c'est dans la fenêtre qu'on choisit (onglets Photo / Fichier / Texte). Pas de rangée de
 * boutons ni de bouton « bientôt » dans le formulaire (retirés à la demande de Malick, 07/12).
 *
 * La détection téléphone / ordinateur se fait avec le pointeur (pointer: coarse = doigt) : un ordinateur n'affiche donc pas de
 * « Prendre une photo » (importer la photo d'un CV papier = importer un fichier image) ; un téléphone ouvre directement
 * l'APPAREIL PHOTO du téléphone (<input capture>) ou la galerie, sans demander d'autorisation caméra à la page.
 *
 * Chaque choix ouvre la fenêtre sur le bon onglet ; la fenêtre commence par « Comment ça marche ? » et chaque onglet a sa
 * phrase d'explication. Onglets :
 *   · Prendre une photo (téléphone) : appareil photo ou galerie, plusieurs photos (une par page, 10 au maximum). Les photos de
 *                                     téléphone, souvent très lourdes, sont réduites (2000 px, JPEG) avant l'envoi : plus rapide et
 *                                     jamais « trop volumineux ».
 *   · Importer un fichier           : PDF, Word (.docx), texte ou images (JPG / PNG / WebP), plusieurs à la fois (glisser-déposer
 *                                     sur ordinateur)
 *   · Coller du texte               : texte du CV, d'un profil LinkedIn…
 * + « Ou partir d'un de vos portfolios » (si l'utilisateur en a) : liste fournie par window.cvPortfolioChoices() (cv-editor.php),
 *   remplissage par window.prefillFromPortfolio(id). C'est l'UNIQUE endroit de l'éditeur pour importer : les anciens blocs
 *   « Préremplir depuis un portfolio » et « Pré-remplissage automatique » ont été supprimés de la page.
 *
 * L'analyse utilise l'API POST /api/ai/extract (form_type=cv) ; le résultat remplit le formulaire avec fillCvForm().
 * Rien n'est enregistré ni publié tant que l'utilisateur ne clique pas sur « Enregistrer ».
 * L'import est enregistré comme UNE modification dans l'historique (annuler / rétablir).
 *
 * PROGRESSION (réelle, pas simulée) : pendant l'analyse la fenêtre affiche une barre + 4 étapes
 *   1. Envoi         : pourcentage réel de l'envoi (XMLHttpRequest.upload.onprogress)            0 → 30 %
 *   2. Lecture       : « Lecture du document 2 sur 3 : … »  (étape annoncée par le serveur)       30 → 47 %
 *   3. Analyse IA    : « Analyse de votre CV par l'IA… (nouvel essai 2 sur 5) »                    48 → 88 %
 *   4. Remplissage   : lecture de la réponse puis remplissage du formulaire                         92 → 100 %
 *   Les étapes 2 à 4 viennent du serveur : le navigateur envoie un « progress_id » aléatoire avec la requête et interroge
 *   GET /api/ai/extract/progress?id=… chaque seconde (app/Legacy/pub_api_ai_extract.php → aiProgress()). Le pourcentage
 *   n'affiche jamais moins qu'avant (monotone). Pendant une longue étape, le temps écoulé (0:23) prouve que l'analyse avance.
 *   Le bouton « Annuler l'analyse » abandonne la requête.
 *
 * SÉCURITÉ : tout texte affiché (noms de fichiers, messages du serveur) passe par textContent ; les fichiers sont filtrés
 * par extension / type et par taille avant l'envoi (le serveur revérifie).
 *
 * API (Studio.importer) : open(onglet?)  onglet = 'paste' | 'camera' | 'file'   ('camera' sur ordinateur = 'file')
 */
PHCvStudio.define('importer', function (Studio) {
  'use strict';
  var U = Studio.util, D = Studio.dialog, boot = Studio.boot || {};
  var col = U.$('.cv-form-col');
  if (!col || !D) { return {}; }

  var EXT_OK = ['pdf', 'docx', 'txt', 'md', 'jpg', 'jpeg', 'png', 'webp'];
  var MAX_FILES = 10, MAX_BYTES = 10 * 1024 * 1024, MAX_TEXT = 30000;
  var url = (boot.urls && boot.urls.aiExtract) || '';
  var progressUrl = (boot.urls && boot.urls.aiProgress) || '';
  var STEPS = ['Envoi', 'Lecture du document', 'Analyse par l’IA', 'Remplissage du formulaire'];
  var STAGE_STEP = { received: 1, reading: 1, analysing: 2, parsing: 3, done: 3 };    // étape annoncée par le serveur → numéro d'étape

  var I = D.icon;

  /** Téléphone / tablette (doigt) ou ordinateur (souris) : décide si l'on propose « Prendre une photo ». */
  var TOUCH = !!((window.matchMedia && window.matchMedia('(pointer: coarse)').matches) || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || ''));
  var ICON_IMAGE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 9"/></svg>';
  var ICON_MAGIC = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 19L19 5"/><path d="M14 4l1 2 2 1-2 1-1 2-1-2-2-1 2-1z"/><path d="M5 9l.7 1.3L7 11l-1.3.7L5 13l-.7-1.3L3 11l1.3-.7z"/><path d="M17 15l.7 1.3L19 17l-1.3.7L17 19l-.7-1.3L15 17l1.3-.7z"/></svg>';

  /* ───────────────────────────────────────── bloc du haut ───────────────────────────────────────── */
  var bar = U.el('section', { class: 'cvi-bar', 'aria-label': 'Importer les informations du CV' });
  var ICON_JOB = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/></svg>';
  function pick(icon, label, attrs) {
    var t = U.el('span', { class: 'cvi-pick-t', text: label });
    attrs.type = 'button'; attrs.class = 'cvi-pick'; attrs['aria-haspopup'] = 'dialog';
    return U.el('button', attrs, [U.el('span', { class: 'cvi-pick-ico', html: icon, 'aria-hidden': 'true' }), t]);
  }
  var bImport = pick(I.upload, 'Importer les informations du CV', { 'data-import': 'open' });
  var LIB = 'Adapter le CV à une offre d’emploi';
  var offre = null;
  var bOffer = pick(ICON_JOB, LIB, {});
  var bClear = U.el('button', { type: 'button', class: 'cvi-offer-x', 'aria-label': 'Retirer l’offre choisie', title: 'Retirer l’offre choisie', hidden: '', html: I.close });
  var bAdapt = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary cvi-adapt', text: 'Adapter', hidden: '' });
  bar.appendChild(bImport);
  bar.appendChild(U.el('div', { class: 'cvi-offerw' }, [bOffer, bClear]));
  bar.appendChild(bAdapt);
  bOffer.addEventListener('click', openOffers);
  bClear.addEventListener('click', function () { setOffer(null); });
  bAdapt.addEventListener('click', askMode);

  function setOffer(o) {
    offre = o;
    bOffer.querySelector('.cvi-pick-t').textContent = o ? o.titre : LIB;
    if (o) { bOffer.setAttribute('data-set', '1'); } else { bOffer.removeAttribute('data-set'); }
    bClear.hidden = !o; bAdapt.hidden = !o;
    retenir(o);
  }

  // Offre venue de la page des offres (D-173) : retrouvée si la page se recharge ou après l'achat du service, pour ce CV seulement.
  function retenir(o) {
    try {
      if (o && o.id) { sessionStorage.setItem('ph_offre_cv', JSON.stringify({ id: o.id, titre: o.titre, cv: numero(), t: Date.now() })); } else { sessionStorage.removeItem('ph_offre_cv'); }
    } catch (e) { /* navigation privée */ }
  }
  function numero() { return +(/\/cv\/(\d+)\/edit/.exec(location.pathname) || [])[1] || (boot.cv && boot.cv.id) || 0; }
  function arrivee() {
    var o = boot.offre, lire = (/[?&]lire=(file|camera)\b/.exec(location.search) || [])[1];
    if (!o) {
      var v = null; try { v = JSON.parse(sessionStorage.getItem('ph_offre_cv') || 'null'); } catch (e) { /* illisible */ }
      // un nouveau CV vient de recevoir son numéro : l'offre choisie juste avant reste la sienne
      if (v && v.id && Date.now() - v.t < 36e5 && (v.cv === numero() || (!v.cv && Date.now() - v.t < 9e5))) { setOffer({ id: v.id, titre: String(v.titre || '') }); }
      return;
    }
    setOffer({ id: o.id, titre: o.titre });
    bar.scrollIntoView({ block: 'center' });
    bAdapt.classList.add('is-suite');
    // adresse nettoyée : recharger la page ne remet pas une offre retirée et ne relance pas la lecture
    try { var a = new URL(location.href); a.searchParams.delete('offre'); a.searchParams.delete('lire'); history.replaceState(history.state, '', a.pathname + a.search); } catch (e) { /* ancien navigateur */ }
    if (!lire) { return; }
    (window.PHAdapterCv ? window.PHAdapterCv.prendre(o.id) : Promise.resolve(null)).then(function (d) { open(lire, d ? d.fichiers : null); });
  }

  function base() { return String(typeof BASE_PATH !== 'undefined' ? BASE_PATH : '').replace(/\/$/, ''); }

  /** Copie du CV, ou remplacement dans le CV actuel ? */
  function askMode() {
    if (!offre) { return; }
    var saved = Studio.form.collect({ photo: 'mode' }).cv_id > 0;
    var win = D.open({ title: 'Adapter le CV', label: 'Adapter le CV' });
    var msg = U.el('p', { class: 'cvi-lead', role: 'status', text: Studio.i18n.t('Poste :') + ' ' + offre.titre + '. ' + Studio.i18n.t('Le titre visé, le profil, l’objectif, les expériences et l’ordre des compétences sont adaptés.') });
    var err = U.el('div', { class: 'cvai-error', role: 'alert', hidden: '' });
    var copy = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', text: 'Créer une copie adaptée' });
    var replace = U.el('button', { type: 'button', class: 'cvai-btn' + (saved ? '' : ' cvai-primary'), text: 'Remplacer dans ce CV' });
    var row = U.el('div', { class: 'cvi-modes' }, saved ? [copy, replace] : [replace]);
    win.body.appendChild(msg); win.body.appendChild(row); win.body.appendChild(err);
    copy.addEventListener('click', function () { run(true); });
    replace.addEventListener('click', function () { run(false); });

    /** Fin : ce que l'offre demande et qui manque au CV est montré avant de continuer. */
    function done(r, url) {
      var manque = r.manquants || [];
      win.setBusy(false);
      if (!manque.length && !r.sans_ia) {
        if (url) { window.location.href = url; } else { win.close(); U.toast('CV adapté à l’offre. Relisez-le avant de l’envoyer.'); }
        return;
      }
      msg.textContent = r.sans_ia ? 'L’IA n’est pas disponible. Le titre visé et l’ordre des compétences sont adaptés ; vos textes n’ont pas changé.' + (manque.length ? ' L’offre demande aussi ceci, absent de votre CV :' : '')
        : 'CV adapté. L’offre demande aussi ceci, absent de votre CV. Ajoutez-le seulement si c’est vrai :';
      var ok = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', text: url ? 'Ouvrir la copie' : (manque.length ? 'Non, merci' : 'Fermer') });
      ok.addEventListener('click', function () { if (url) { window.location.href = url; } else { win.close(); } });
      row.textContent = '';
      row.appendChild(U.el('ul', { class: 'cvi-manque' }, manque.map(function (m) { return U.el('li', { text: m }); })));
      row.appendChild(ok);
    }

    function run(asCopy) {
      var sent = Studio.form.collect({ photo: 'mode' });
      err.hidden = true; win.setBusy(true); copy.disabled = replace.disabled = true;
      msg.textContent = 'Adaptation en cours… (jusqu’à une minute)';
      U.postJson(base() + '/api/utilisateur/cv/ai/adapt', offre.texte ? { offre_titre: offre.titre, offre_texte: offre.texte, cv: sent } : { offre_id: offre.id, cv: sent })
        .then(function (r) {
          if (!r || !r.success) { throw new Error((r && r.message) || 'L’adaptation a échoué. Réessayez.'); }
          if (!asCopy) {
            var snap = Studio.form.snapshot();
            apply(snap, r);
            Studio.form.restore(snap);
            if (offre.id) { Studio.offreAdaptee = offre.id; }           // enregistré avec le CV : il sera marqué « déjà adapté »
            Studio.bus.emit('form:changed', { source: 'import' });      // une seule entrée d'historique : « Annuler » revient en arrière
            done(r, null);
            return null;
          }
          msg.textContent = 'Création de la copie…';
          return createCopy(r).then(function (id) { done(r, base() + '/utilisateur/cv/' + id + '/edit'); });
        })
        .catch(function (e) {
          win.setBusy(false); copy.disabled = replace.disabled = false;
          msg.textContent = Studio.i18n.t('Poste :') + ' ' + offre.titre;
          err.textContent = e.message || 'Erreur réseau. Réessayez.'; err.hidden = false;
        });
    }
  }

  /**
   * Formulaire déjà rempli : l'import est essayé, comparé, puis l'utilisateur choisit (D-092). Annuler remet tout comme avant.
   * @return Promise<string|null> choix fait, null si annulé
   */
  function remplir(action) {
    var avant, lu, R = window.PHRemplir;
    try { avant = JSON.parse(JSON.stringify(Studio.form.snapshot())); action(); lu = JSON.parse(JSON.stringify(Studio.form.snapshot())); } catch (e) { if (avant) { Studio.form.restore(avant); } return Promise.reject(e); }
    var noms = R ? R.conflits(avant, lu) : [];
    if (!R) { return Promise.resolve('remplacer'); }
    if (noms.length) { Studio.form.restore(avant); }                    // rien ne bouge derrière la question
    return R.choisir(noms).then(function (mode) {
      if (mode) { Studio.form.restore(R.fusion(avant, lu, mode)); }
      return mode;
    });
  }

  function apply(data, r) {
    Object.keys(r.map || {}).forEach(function (path) {
      var p = path.split('.');
      if (p.length === 1) { data[p[0]] = r.map[path]; } else if (data[p[0]] && data[p[0]][p[1]]) { data[p[0]][p[1]][p[2]] = r.map[path]; }
    });
    [['competences', r.competences], ['projets', r.logiciels]].forEach(function (p) {
      var old = data[p[0]];
      if (Array.isArray(old) && Array.isArray(p[1])) { data[p[0]] = p[1].map(function (i) { return old[i]; }).filter(Boolean); }
    });
  }

  /** Copie serveur (photo et réglages compris), puis écriture des textes adaptés dans la copie : l'original ne change pas. */
  function createCopy(r) {
    var data = Studio.form.collect({ photo: 'data' });
    var design = Studio.design && Studio.design.toPayload ? Studio.design.toPayload() : null;
    return U.postJson(base() + '/api/utilisateur/cv/duplicate', { cv_id: data.cv_id }).then(function (d) {
      if (!d || !d.success) { throw new Error((d && d.message) || 'La copie n’a pas pu être créée.'); }
      apply(data, r);
      data.cv_id = d.cv_id;
      if (offre.id) { data.offre_adaptee = offre.id; }
      // photo déjà enregistrée : la copie a son propre fichier ; une photo nouvellement choisie est envoyée
      if (String(data.photo_data || '').indexOf('data:image') !== 0) { data.photo_data = null; }
      if (design) { data.design = design; }
      data.doc_name = ('CV — ' + offre.titre).slice(0, 80);
      return U.postJson(base() + '/api/utilisateur/cv/save', data).then(function (s) {
        if (!s || !s.success) { throw new Error((s && s.message) || 'La copie n’a pas pu être enregistrée.'); }
        return d.cv_id;
      });
    });
  }

  /** Choisir une offre : mes offres enregistrées, les autres offres, ou une offre importée (fichier, photo, texte collé). */
  function openOffers() {
    var win = D.open({ title: 'Choisir une offre d’emploi', label: 'Choisir une offre d’emploi' });
    var tabs = U.el('div', { class: 'ph-tabs cvi-otabs', role: 'tablist' });
    var q = U.el('input', { type: 'search', class: 'form-input', placeholder: 'Poste ou entreprise…', 'aria-label': 'Rechercher une offre' });
    var msg = U.el('p', { class: 'cvi-lead', role: 'status' });
    var list = U.el('div', { class: 'cvi-offers' });
    var browse = U.el('div', {}, [msg, list]);
    var fix = U.el('div', { class: 'ph-fix' }, [tabs, q]);   // onglets + recherche : fixes pendant le défilement

    var titre = U.el('input', { type: 'text', class: 'form-input', maxlength: '120', placeholder: 'Intitulé du poste (facultatif)', 'aria-label': 'Intitulé du poste' });
    var picker = U.el('input', { type: 'file', accept: '.pdf,.docx,.txt,.jpg,.jpeg,.png,.webp', hidden: '' });
    var camera = U.el('input', { type: 'file', accept: 'image/*', capture: 'environment', hidden: '' });
    var bFile = pick(I.upload, 'Importer un fichier ou une photo', {});
    bFile.removeAttribute('aria-haspopup');
    var bCam = pick(I.camera, 'Prendre une photo', {});
    bCam.removeAttribute('aria-haspopup');
    var ta = U.el('textarea', { class: 'form-textarea cvi-text', rows: '8', maxlength: '8000', 'aria-label': 'Texte de l’offre', placeholder: 'Collez ici le texte de l’offre : poste, missions, profil recherché…' });
    var imsg = U.el('p', { class: 'cvi-hint', role: 'status', text: 'PDF, Word, texte ou photo (10 Mo au plus). Vérifiez le texte lu avant de continuer.' });
    var use = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', text: 'Utiliser cette offre', disabled: '' });
    var imp = U.el('div', { class: 'cvi-oimp', hidden: '' }, [U.el('div', { class: 'cvi-orow' }, TOUCH ? [bFile, bCam] : [bFile]), picker, camera, imsg, titre, ta, use]);

    var tab = 'enregistrees', seq = 0, timer = null, btns = {};
    [['enregistrees', 'Offres enregistrées'], ['autres', 'Autres offres'], ['import', 'Importer une offre']].forEach(function (t) {
      var b = U.el('button', { type: 'button', role: 'tab', text: t[1] });
      b.addEventListener('click', function () { select(t[0]); });
      btns[t[0]] = b; tabs.appendChild(b);
    });
    function select(k) {
      tab = k;
      Object.keys(btns).forEach(function (n) { btns[n].setAttribute('aria-selected', n === k ? 'true' : 'false'); });
      browse.hidden = q.hidden = k === 'import'; imp.hidden = k !== 'import';
      if (k !== 'import') { list.textContent = ''; search(); }
    }
    function search() {
      var n = ++seq;
      msg.textContent = 'Recherche…';
      fetch(base() + '/api/utilisateur/cv/offres?onglet=' + tab + '&q=' + encodeURIComponent(q.value), { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (!r.ok) { throw new Error(); } return r.json(); })
        .then(function (d) {
          if (n !== seq) { return; }
          list.textContent = '';
          var rows = d.offres || [];
          msg.textContent = rows.length ? '' : (tab === 'enregistrees' && !q.value ? 'Aucune offre enregistrée. Ouvrez « Autres offres » ou importez la vôtre.' : 'Aucune offre ne correspond.');
          rows.forEach(function (o) {
            var b = U.el('button', { type: 'button', class: 'cvi-offer' }, [U.el('strong', { text: o.titre }), U.el('span', { text: [o.employeur, o.lieu].filter(Boolean).join(', ') })]);
            b.addEventListener('click', function () { setOffer(o); win.close(); });
            list.appendChild(b);
          });
        })
        .catch(function () { if (n === seq) { msg.textContent = 'Recherche impossible. Réessayez.'; } });
    }
    function ready() { use.disabled = ta.value.trim().length < 60; }
    function read(input) {
      var f = input.files && input.files[0]; input.value = '';
      if (!f) { return; }
      var fd = new FormData(), meta = document.querySelector('meta[name="csrf-token"]');
      var headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (meta) { headers['X-CSRF-TOKEN'] = meta.getAttribute('content'); }
      bFile.disabled = bCam.disabled = true; imsg.textContent = 'Lecture de l’offre…';
      (window.PHPhoto ? window.PHPhoto.alleger([f]) : Promise.resolve([f])).then(function (l) { fd.append('file', l[0], l[0].name); return fetch(base() + '/api/utilisateur/cv/offre-import', { method: 'POST', credentials: 'same-origin', headers: headers, body: fd }); })
        .then(function (r) { return r.json(); })
        .then(function (d) { return window.PHPhoto ? window.PHPhoto.secours(d, { url: base() + '/api/utilisateur/cv/offre-import', type: 'offre' }, function (x) { imsg.textContent = U.tr('Lecture de la photo… {0} %', [Math.round(100 * x)]); }) : d; })
        .then(function (d) {
          if (!d || !d.success) { throw new Error((d && d.message) || ''); }
          ta.value = d.texte; if (d.titre && !titre.value.trim()) { titre.value = d.titre; } imsg.textContent = 'Texte lu. Vérifiez-le puis continuez.'; ready();
        })
        .catch(function (e) { imsg.textContent = e.message || 'Lecture impossible. Collez le texte de l’offre.'; })
        .then(function () { bFile.disabled = bCam.disabled = false; });
    }
    bFile.addEventListener('click', function () { picker.click(); });
    bCam.addEventListener('click', function () { camera.click(); });
    picker.addEventListener('change', function () { read(picker); });
    camera.addEventListener('change', function () { read(camera); });
    ta.addEventListener('input', ready);
    use.addEventListener('click', function () {
      var texte = ta.value.trim();
      var fini = function (nom) { setOffer({ titre: nom || texte.split('\n')[0].trim().slice(0, 70), texte: texte }); win.close(); };
      if (titre.value.trim()) { fini(titre.value.trim()); return; }
      // annonce collée sans titre : le poste est lu dans le texte (la première ligne est souvent le nom de l'entreprise)
      use.disabled = true;
      var fd = new FormData(), meta = document.querySelector('meta[name="csrf-token"]'), h = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
      if (meta) { h['X-CSRF-TOKEN'] = meta.getAttribute('content'); }
      fd.append('texte', texte.slice(0, 8000));
      fetch(base() + '/api/utilisateur/cv/offre-import', { method: 'POST', credentials: 'same-origin', headers: h, body: fd })
        .then(function (r) { return r.json(); }).then(function (d) { fini(d && d.success ? d.titre : ''); }, function () { fini(''); });
    });
    q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(search, 300); });
    [fix, browse, imp].forEach(function (e) { win.body.appendChild(e); });
    select('enregistrees');
  }
  col.insertBefore(bar, col.firstChild);
  // « Longueur du CV » vient juste après ce bloc.
  var longueur = col.querySelector('.cvo-longueur');
  if (longueur) { col.insertBefore(longueur, bar.nextSibling); }
  bImport.addEventListener('click', function () { open(); });       // sans onglet imposé : « photo » sur téléphone, « fichier » sur ordinateur (voir open())

  /* ───────────────────────────────────────── utilitaires ───────────────────────────────────────── */
  function ext(name) { var m = /\.([A-Za-z0-9]+)$/.exec(String(name || '')); return m ? m[1].toLowerCase() : ''; }
  function human(n) { return n > 1048576 ? (n / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(n / 1024)) + ' Ko'; }
  function csrf() { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : ''; }


  /** Identifiant aléatoire (24 caractères) qui relie la requête d'analyse à ses demandes de progression. */
  function newProgressId() {
    var a = new Uint8Array(12), out = '';
    if (window.crypto && window.crypto.getRandomValues) { window.crypto.getRandomValues(a); } else { for (var i = 0; i < a.length; i++) { a[i] = Math.floor(Math.random() * 256); } }
    for (var k = 0; k < a.length; k++) { out += (a[k] < 16 ? '0' : '') + a[k].toString(16); }
    return out;
  }
  function clock(sec) { return Math.floor(sec / 60) + ':' + (sec % 60 < 10 ? '0' : '') + (sec % 60); }

  /** Panneau « Analyse en cours » : barre, pourcentage, message, 4 étapes, temps écoulé. Tout texte passe par textContent. */
  function buildProgress() {
    var fill = U.el('span', { class: 'cvip-fill' });
    var track = U.el('div', { class: 'cvip-track', role: 'progressbar', 'aria-valuemin': '0', 'aria-valuemax': '100', 'aria-valuenow': '0', 'aria-label': 'Progression de l’analyse' }, [fill]);
    var pctEl = U.el('span', { class: 'cvip-pct', text: '0 %' });
    var timeEl = U.el('span', { class: 'cvip-time', text: Studio.i18n.t('Temps écoulé :') + ' 0:00' });
    var msg = U.el('p', { class: 'cvip-msg', role: 'status', 'aria-live': 'polite', text: '' });
    var note = U.el('p', { class: 'cvip-note', text: 'L’analyse peut prendre jusqu’à une minute. Ne fermez pas cette fenêtre — vous pouvez l’annuler à tout moment.' });
    var items = STEPS.map(function (t) { return U.el('li', { class: 'cvip-step', 'data-state': 'todo' }, [U.el('span', { class: 'cvip-dot', 'aria-hidden': 'true' }), U.el('span', { class: 'cvip-steptx', text: t })]); });
    var root = U.el('div', { class: 'cvip', hidden: '' }, [
      U.el('div', { class: 'cvip-head' }, [U.el('p', { class: 'cvip-title', text: 'Analyse de votre CV en cours' }), pctEl]),
      track, U.el('div', { class: 'cvip-sub' }, [msg, timeEl]),
      U.el('ol', { class: 'cvip-steps', 'aria-label': 'Étapes' }, items), note,
    ]);
    var shown = 0, step = 0;
    function paintSteps(allDone) {
      items.forEach(function (li, i) { li.setAttribute('data-state', allDone || i < step ? 'done' : (i === step ? 'now' : 'todo')); });
    }
    return {
      root: root,
      reset: function () { shown = 0; step = 0; fill.style.width = '0%'; track.setAttribute('aria-valuenow', '0'); pctEl.textContent = '0 %'; msg.textContent = ''; timeEl.textContent = Studio.i18n.t('Temps écoulé :') + ' 0:00'; paintSteps(false); },
      /** pct : 0–100 (ne recule jamais) · text : message · st : numéro d'étape (0–3, ne recule jamais) */
      set: function (pct, text, st) {
        shown = Math.max(shown, Math.max(0, Math.min(100, Math.round(pct))));
        step = Math.max(step, Math.min(STEPS.length - 1, st | 0));
        fill.style.width = shown + '%'; track.setAttribute('aria-valuenow', String(shown)); pctEl.textContent = shown + ' %';
        if (text != null) { msg.textContent = text; }
        paintSteps(false);
      },
      finish: function (text) { shown = 100; fill.style.width = '100%'; track.setAttribute('aria-valuenow', '100'); pctEl.textContent = '100 %'; if (text) { msg.textContent = text; } paintSteps(true); },
      elapsed: function (sec) { timeEl.textContent = Studio.i18n.t('Temps écoulé :') + ' ' + clock(sec); },
      value: function () { return shown; },
    };
  }

  /** Boutons de l'en-tête de la fenêtre : 3 onglets « segmentés ». */
  function segmented(items, onPick) {
    var wrap = U.el('div', { class: 'cvd-seg', role: 'tablist' }), btns = {};
    items.forEach(function (it) {
      var b = U.el('button', { type: 'button', class: 'cvd-seg-btn', role: 'tab', 'aria-selected': 'false', text: it[1] });
      b.addEventListener('click', function () { onPick(it[0]); });
      btns[it[0]] = b; wrap.appendChild(b);
    });
    wrap.select = function (k) { Object.keys(btns).forEach(function (n) { btns[n].classList.toggle('is-on', n === k); btns[n].setAttribute('aria-selected', n === k ? 'true' : 'false'); }); };
    return wrap;
  }

  /* ───────────────────────────────────────── fenêtre ───────────────────────────────────────── */
  var current = null;      // une seule fenêtre à la fois

  function open(start, recus) {
    if (current) { return; }
    var tab = 'paste', files = [], shots = [], busy = false, xhr = null, pollTimer = null, clockTimer = null;
    var win = D.open({ title: 'Importer les informations du CV', label: 'Importer les informations du CV', cls: 'cvi-dlg', onClose: function () {
      closed = true; stopCam();
      stopTimers();
      if (xhr) { try { xhr.abort(); } catch (e) { /* déjà terminée */ } }      // fenêtre fermée pendant l'analyse : on abandonne la requête
      revokeShots(); current = null;
    } });
    current = win;

    var err = U.el('div', { class: 'cvai-error', role: 'alert', hidden: '' });
    var status = U.el('div', { class: 'cvi-status', role: 'status', 'aria-live': 'polite', hidden: '' });
    function showErr(m) { err.textContent = m || ''; err.hidden = !m; }
    function showStatus(m) { status.textContent = m || ''; status.hidden = !m; }

    /* — 0. Explication (visible quel que soit l'onglet) — */
    var how = U.el('p', { class: 'cvi-how' }, [
      U.el('b', { text: 'Comment ça marche ? ' }),
      document.createTextNode('vous ajoutez votre ancien CV, le formulaire se remplit tout seul, puis vous vérifiez et corrigez. Rien n’est enregistré avant votre clic sur « Enregistrer ».'),
    ]);

    /* — 1. Coller du texte — */
    var ta = U.el('textarea', { class: 'form-textarea cvi-text', rows: '9', maxlength: String(MAX_TEXT), 'aria-label': 'Texte du CV',
      placeholder: 'Collez ici le texte de votre CV, de votre profil LinkedIn, de vos expériences… Nous extrayons et classons vos informations automatiquement.' });
    var paneTxt = U.el('div', { class: 'cvi-pane' }, [
      U.el('p', { class: 'cvi-lead', text: 'Copiez le texte de votre ancien CV (ou de votre profil LinkedIn), puis collez-le dans la zone ci-dessous.' }), ta,
      U.el('p', { class: 'cvi-hint', text: 'Astuce : ouvrez votre ancien document, sélectionnez tout le texte (Ctrl+A sur ordinateur, ou appui long sur le téléphone), copiez, puis collez ici.' })]);
    ta.addEventListener('input', refreshGo);

    /* — 2. Prendre une photo (téléphone et tablette) — */
    // Appareil photo du téléphone (<input capture>) ou galerie : plus simple et plus fiable qu'un flux vidéo dans la page,
    // et aucune autorisation « caméra » à accorder. Les photos lourdes sont réduites avant l'envoi (voir shrink).
    var native = U.el('input', { type: 'file', accept: 'image/*', capture: 'environment', hidden: '', tabindex: '-1', 'aria-hidden': 'true' });
    var gallery = U.el('input', { type: 'file', accept: 'image/*', multiple: '', hidden: '', tabindex: '-1', 'aria-hidden': 'true' });
    var shoot = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary cvi-big' }, [U.el('span', { class: 'cvi-ico', html: I.camera, 'aria-hidden': 'true' }), U.el('span', { text: 'Prendre une photo' })]);
    var pick = U.el('button', { type: 'button', class: 'cvai-btn cvi-big' }, [U.el('span', { class: 'cvi-ico', html: ICON_IMAGE, 'aria-hidden': 'true' }), U.el('span', { text: 'Importer une photo' })]);
    var thumbs = U.el('div', { class: 'cvi-thumbs', 'aria-label': 'Photos ajoutées' });
    var paneCam = U.el('div', { class: 'cvi-pane' }, [
      U.el('p', { class: 'cvi-lead', text: 'Photographiez votre CV papier, une page à la fois. Posez-le à plat, bien éclairé : le texte doit être lisible.' }),
      U.el('div', { class: 'cvi-bigrow' }, [shoot, pick]), native, gallery, thumbs,
      U.el('p', { class: 'cvi-hint', text: 'Plusieurs pages, diplômes ou attestations ? Ajoutez une photo par page (10 au maximum), puis appuyez sur « Analyser et remplir ».' }),
    ]);

    function revokeShots() { shots.forEach(function (s) { try { URL.revokeObjectURL(s.url); } catch (e) { /* déjà libérée */ } }); }
    /** Réduit une photo trop lourde (2000 px max, JPEG) ; en cas d'échec, renvoie l'original. done(blob) est toujours appelé. */
    function shrink(file, done) {
      var u = URL.createObjectURL(file), img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(u);
        var k = Math.min(1, 2000 / Math.max(img.naturalWidth, img.naturalHeight, 1));
        if (k === 1 && file.size <= 1.5 * 1048576) { done(file); return; }
        var c = U.el('canvas', { width: String(Math.max(1, Math.round(img.naturalWidth * k))), height: String(Math.max(1, Math.round(img.naturalHeight * k))) });
        try { c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); c.toBlob(function (b) { done(b && b.size < file.size ? b : file); }, 'image/jpeg', 0.86); } catch (e) { done(file); }
      };
      img.onerror = function () { URL.revokeObjectURL(u); done(file); };
      img.src = u;
    }
    /** Ajoute des photos (appareil photo ou galerie), une par une : contrôle du type, du nombre, réduction, puis miniature. */
    function addShots(list, fin) {
      var i = 0, bad = '';
      showErr('');
      (function next() {
        if (i >= list.length) { if (bad) { showErr(bad); } drawThumbs(); refreshGo(); if (fin) { fin(); } return; }
        var f = list[i++];
        if (!f || !/^image\/(jpeg|png|webp)$/.test(f.type)) { bad = 'Format d’image non pris en charge (JPG, PNG ou WebP).'; next(); return; }
        if (shots.length + files.length >= MAX_FILES) { bad = U.tr('Vous pouvez envoyer au plus {0} fichiers ou photos.', [MAX_FILES]); next(); return; }
        shrink(f, function (blob) {
          if (blob.size > MAX_BYTES) { bad = 'Cette photo est trop volumineuse (10 Mo maximum).'; }
          else {
            var ext = blob.type === 'image/png' ? 'png' : blob.type === 'image/webp' ? 'webp' : 'jpg';
            shots.push({ file: new File([blob], 'photo-' + (shots.length + 1) + '.' + ext, { type: blob.type || 'image/jpeg' }), url: URL.createObjectURL(blob) });
          }
          next();
        });
      })();
    }
    function drawThumbs() {
      thumbs.textContent = '';
      shots.forEach(function (s, i) {
        var img = U.el('img', { src: s.url, alt: U.tr('Photo {0}', [i + 1]) });
        var rm = U.el('button', { type: 'button', class: 'cvi-thumb-rm', 'aria-label': U.tr('Retirer la photo {0}', [i + 1]), title: 'Retirer', html: I.close });
        rm.addEventListener('click', function () { try { URL.revokeObjectURL(s.url); } catch (e) { /* ignoré */ } shots.splice(i, 1); drawThumbs(); refreshGo(); });
        thumbs.appendChild(U.el('div', { class: 'cvi-thumb' }, [img, rm]));
      });
    }
    // Téléphone : appareil photo du système. Ordinateur : caméra affichée dans la fenêtre (à défaut, choix d'un fichier image).
    var video = U.el('video', { class: 'cvi-video', playsinline: '', muted: '', hidden: '' });
    var snapBtn = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', text: 'Capturer', hidden: '' });
    var stream = null, closed = false;
    paneCam.insertBefore(video, thumbs); paneCam.insertBefore(snapBtn, thumbs);
    function stopCam() {
      if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
      video.hidden = true; snapBtn.hidden = true;
    }
    shoot.addEventListener('click', function () {
      if (TOUCH || !(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) { native.click(); return; }
      if (stream) { return; }
      showErr('');
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment', width: { ideal: 1920 } } }).then(function (s) {
        if (closed || tab !== 'camera' || stream) { s.getTracks().forEach(function (t) { t.stop(); }); return; }
        stream = s; video.srcObject = s; video.hidden = false; snapBtn.hidden = false; video.play();
      }).catch(function () { showErr('Caméra indisponible ou non autorisée. Utilisez « Importer une photo ».'); });
    });
    snapBtn.addEventListener('click', function () {
      if (!video.videoWidth) { return; }
      var c = U.el('canvas', { width: String(video.videoWidth), height: String(video.videoHeight) });
      c.getContext('2d').drawImage(video, 0, 0);
      c.toBlob(function (b) { if (b) { stopCam(); addShots([new File([b], 'photo.jpg', { type: 'image/jpeg' })]); } }, 'image/jpeg', 0.9);
    });
    pick.addEventListener('click', function () { gallery.click(); });
    native.addEventListener('change', function () { var l = [].slice.call(native.files || []); native.value = ''; addShots(l); });
    gallery.addEventListener('change', function () { var l = [].slice.call(gallery.files || []); gallery.value = ''; addShots(l); });

    /* — 3. Importer un fichier — */
    var picker = U.el('input', { type: 'file', multiple: '', accept: '.pdf,.docx,.txt,.md,.jpg,.jpeg,.png,.webp', hidden: '', tabindex: '-1', 'aria-hidden': 'true' });
    var drop = U.el('div', { class: 'cvd-drop cvi-drop', tabindex: '0', role: 'button', 'aria-label': 'Choisir des fichiers à importer' }, [
      U.el('span', { class: 'cvi-dropico', html: I.upload, 'aria-hidden': 'true' }),
      U.el('p', { class: 'cvi-droptxt', text: TOUCH ? 'Touchez ici pour choisir un fichier.' : 'Faites glisser et déposez vos fichiers ici, ou cliquez pour les choisir.' }),
      U.el('p', { class: 'cvi-hint', text: 'PDF, Word (.docx), texte, ou photo / scan (JPG, PNG, WebP) — 10 Mo maximum chacun.' }),
    ]);
    var list = U.el('ul', { class: 'cvi-files', 'aria-label': 'Fichiers choisis' });
    var paneFile = U.el('div', { class: 'cvi-pane' }, [
      U.el('p', { class: 'cvi-lead', text: TOUCH ? 'Choisissez votre ancien CV : un PDF ou un document Word.' : 'Choisissez votre ancien CV : un PDF, un document Word, ou la photo / le scan d’un CV papier.' }),
      drop, picker, list]);

    function addFiles(arr) {
      var bad = '';
      arr.forEach(function (f) {
        if (EXT_OK.indexOf(ext(f.name)) < 0) { bad = U.tr('« {0} » : format non pris en charge (PDF, DOCX, TXT, JPG, PNG, WebP).', [f.name]); return; }
        if (f.size > MAX_BYTES) { bad = U.tr('« {0} » dépasse 10 Mo.', [f.name]); return; }
        if (f.size === 0) { bad = U.tr('« {0} » est vide.', [f.name]); return; }
        if (files.some(function (x) { return x.name === f.name && x.size === f.size; })) { return; }
        if (files.length + shots.length >= MAX_FILES) { bad = U.tr('Vous pouvez envoyer au plus {0} fichiers ou photos.', [MAX_FILES]); return; }
        files.push(f);
      });
      showErr(bad); drawFiles(); refreshGo();
    }
    function drawFiles() {
      list.textContent = '';
      files.forEach(function (f, i) {
        var rm = U.el('button', { type: 'button', class: 'cvi-file-rm', 'aria-label': U.tr('Retirer {0}', [f.name]), title: 'Retirer', html: I.close });
        rm.addEventListener('click', function () { files.splice(i, 1); drawFiles(); refreshGo(); });
        list.appendChild(U.el('li', { class: 'cvi-file' }, [U.el('span', { class: 'cvi-file-name', text: f.name }), U.el('span', { class: 'cvi-file-size', text: human(f.size) }), rm]));
      });
    }
    drop.addEventListener('click', function () { picker.click(); });
    drop.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); picker.click(); } });
    picker.addEventListener('change', function () { addFiles([].slice.call(picker.files || [])); picker.value = ''; });
    ['dragenter', 'dragover'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
    drop.addEventListener('drop', function (e) { addFiles([].slice.call((e.dataTransfer && e.dataTransfer.files) || [])); });

    /* — onglets — */
    var panes = { paste: paneTxt, camera: paneCam, file: paneFile };
    var seg = segmented([['camera', 'Prendre une photo'], ['file', 'Importer un fichier'], ['paste', 'Coller du texte']], select);
    function select(k) {
      if (busy) { return; }
      if (k !== 'camera') { stopCam(); }
      tab = k; seg.select(k); showErr('');
      Object.keys(panes).forEach(function (n) { panes[n].hidden = n !== k; });
      refreshGo();
      // Ordinateur : le champ utile reçoit le focus. Téléphone : non (le clavier s'ouvrirait de lui-même et un contour s'afficherait sur le bouton).
      var f = k === 'paste' ? ta : (k === 'file' ? drop : shoot); if (!TOUCH && f && f.focus) { try { f.focus({ preventScroll: true }); } catch (e) { /* ignoré */ } }
    }

    /* — portfolio (si l'utilisateur en a) : liste et remplissage fournis par l'éditeur (cv-editor.php) — */
    var choices = typeof window.cvPortfolioChoices === 'function' ? window.cvPortfolioChoices() : [];
    var pfRow = null;
    if (choices.length && typeof window.prefillFromPortfolio === 'function') {
      var sel = U.el('select', { class: 'form-select cvi-pf', 'aria-label': 'Choisir un portfolio' });
      sel.appendChild(U.el('option', { value: '', text: '— Choisir un portfolio —' }));
      choices.forEach(function (c) { sel.appendChild(U.el('option', { value: String(c.id), text: c.label })); });
      var use = U.el('button', { type: 'button', class: 'cvai-btn', text: 'Utiliser ce portfolio', disabled: '' });
      sel.addEventListener('change', function () { if (sel.value) { use.removeAttribute('disabled'); } else { use.setAttribute('disabled', ''); } });
      use.addEventListener('click', function () {
        if (!sel.value) { return; }
        remplir(function () { window.prefillFromPortfolio(sel.value); }).then(function (mode) {
          if (!mode) { return; }
          if (typeof window.cvPhotoDuPortfolio === 'function') { window.cvPhotoDuPortfolio(sel.value, mode === 'remplacer'); }
          Studio.bus.emit('form:changed', { source: 'import' });
          win.close();
          if (typeof window.showToast === 'function') { window.showToast('Informations importées depuis votre portfolio. Vérifiez et complétez.', 'success'); }
        });
      });
      pfRow = U.el('div', { class: 'cvi-pfrow' }, [U.el('p', { class: 'cvi-pflbl', text: 'Ou partir d’un de vos portfolios' }), U.el('div', { class: 'cvi-row' }, [sel, use])]);
    }

    /* — pied de fenêtre : Annuler / Analyser — */
    var cancel = U.el('button', { type: 'button', class: 'cvai-btn', text: 'Annuler' });
    var go = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', text: 'Analyser et remplir', disabled: '' });
    cancel.addEventListener('click', function () { win.close(); });
    function ready() {
      if (tab === 'paste') { return ta.value.trim().length >= 20; }
      if (tab === 'camera') { return shots.length > 0; }
      return files.length > 0;
    }
    function refreshGo() { if (ready() && !busy) { go.removeAttribute('disabled'); } else { go.setAttribute('disabled', ''); } }
    go.addEventListener('click', run);

    var prog = buildProgress();
    function stopTimers() { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } if (clockTimer) { clearInterval(clockTimer); clockTimer = null; } }

    function setBusy(on) {
      if (on) { stopCam(); }
      busy = on; win.setBusy(on); ta.disabled = on; seg.classList.toggle('is-busy', on);
      // Pendant l'analyse : on remplace les onglets par le panneau de progression ; au retour (erreur) on remet tout.
      seg.hidden = on; how.hidden = on; [paneTxt, paneCam, paneFile].forEach(function (p) { p.hidden = on || p !== panes[tab]; });
      if (pfRow) { pfRow.hidden = on; }
      prog.root.hidden = !on;
      cancel.textContent = on ? 'Annuler l’analyse' : 'Annuler';
      go.textContent = on ? 'Analyse en cours…' : 'Analyser et remplir';
      if (on) { go.setAttribute('disabled', ''); showErr(''); showStatus(''); } else { stopTimers(); refreshGo(); }
      cancel.disabled = false;
    }

    /** Interroge le serveur chaque seconde : étape réelle atteinte (lecture d'un document, essai d'un modèle…). */
    function startPolling(pid, t0) {
      clockTimer = setInterval(function () { prog.elapsed(Math.round((Date.now() - t0) / 1000)); }, 1000);
      if (!progressUrl || !window.fetch) { return; }
      var inflight = false;
      pollTimer = setInterval(function () {
        if (inflight || !busy) { return; }
        inflight = true;
        fetch(progressUrl + (progressUrl.indexOf('?') < 0 ? '?' : '&') + 'id=' + encodeURIComponent(pid), { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (st) {
            if (!st || !busy || !st.stage || typeof st.pct !== 'number') { return; }
            prog.set(st.pct, String(st.label || ''), STAGE_STEP[st.stage] != null ? STAGE_STEP[st.stage] : 1);
          })
          .catch(function () { /* silencieux : on réessaie à la seconde suivante */ })
          .then(function () { inflight = false; });
      }, 1000);
    }

    function fail(message) { stopTimers(); xhr = null; setBusy(false); showErr(message); }

    function run() {
      if (busy || !ready()) { return; }
      if (!url) { showErr('L’import n’est pas disponible pour le moment.'); return; }
      var pid = newProgressId();
      var fd = new FormData();
      fd.append('form_type', 'cv');
      fd.append('progress_id', pid);
      var sending = [];   // les photos sont allégées sur l'appareil avant l'envoi (D-091)
      var allege = function (l) { return window.PHPhoto ? window.PHPhoto.alleger(l) : Promise.resolve(l); };
      if (tab === 'paste') { fd.append('text_input', ta.value.trim().slice(0, MAX_TEXT)); }
      else { sending = (tab === 'camera' ? shots.map(function (s) { return s.file; }) : files); }
      showErr(''); setBusy(true);
      prog.reset(); prog.set(0, sending.length ? U.tr('Envoi de {0} fichier(s)…', [sending.length]) : 'Envoi du texte…', 0);
      var t0 = Date.now(); startPolling(pid, t0);

      var repete = false;   // réseau ou serveur qui flanche : un second envoi part tout seul (D-136)
      function encore() {
        if (repete || !busy || Date.now() - t0 > 60000) { return false; }
        repete = true; prog.set(0, 'Connexion interrompue : nouvel envoi…', 0);
        setTimeout(function () { if (busy) { ouvrir(); xhr.send(fd); } }, 1200);
        return true;
      }
      function ouvrir() {
      xhr = new XMLHttpRequest();
      xhr.open('POST', url, true);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest'); xhr.setRequestHeader('Accept', 'application/json');
      if (csrf()) { xhr.setRequestHeader('X-CSRF-TOKEN', csrf()); }
      xhr.withCredentials = true; xhr.timeout = 180000;
      xhr.upload.onprogress = function (e) {
        if (!e.lengthComputable || !busy) { return; }
        prog.set(Math.round(30 * e.loaded / e.total), U.tr('Envoi en cours… {0} sur {1}', [human(e.loaded), human(e.total)]), 0);
      };
      xhr.upload.onload = function () { if (busy) { prog.set(30, 'Envoi terminé. Lecture de votre document…', 1); } };
      xhr.onerror = function () { if (encore()) { return; } fail('Erreur réseau. Vérifiez votre connexion puis réessayez.'); };
      xhr.ontimeout = function () { fail('L’analyse a pris trop de temps. Réessayez, avec moins de fichiers ou un document plus court.'); };
      xhr.onabort = function () { stopTimers(); };
      xhr.onload = function () {
        var status = xhr.status, text = xhr.responseText || '';
        xhr = null;
        var j; try { j = JSON.parse(text); } catch (e) { j = null; }
        if (!j && status >= 500 && encore()) { return; }
        if (!j) { fail(status === 413 ? 'Les fichiers sont trop volumineux pour le serveur. Envoyez-en moins ou des fichiers plus légers.' : status === 429 ? 'Trop d’analyses en peu de temps. Patientez quelques minutes puis réessayez.' : 'Réponse inattendue du serveur. Réessayez ou remplissez le formulaire manuellement.'); return; }
        // photo ou scan, IA indisponible : lecture dans le navigateur, puis le texte repart au serveur (D-091)
        if (!j.success && j.pages && window.PHPhoto && busy) {
          clearInterval(pollTimer);
          prog.set(35, 'Lecture de la photo sur votre appareil…', 1);
          window.PHPhoto.secours(j, { url: url, type: 'cv' }, function (x) { if (busy) { prog.set(35 + Math.round(50 * x), 'Lecture de la photo sur votre appareil…', 1); } })
            .then(function (k) { if (busy) { recu(k); } });
          return;
        }
        recu(j);
      };
      }
      ouvrir();
      function recu(j) {
        if (!j) { fail('L’analyse a échoué. Réessayez.'); return; }
        if (!j.success) { j.error = j.error || j.message; fail(typeof j.error === 'string' && j.error ? j.error.slice(0, 400) : 'L’analyse a échoué. Réessayez ou remplissez le formulaire manuellement.'); return; }
        if (typeof window.fillCvForm !== 'function') { fail('Le formulaire n’est pas prêt. Rechargez la page.'); return; }
        stopTimers();
        // une offre d'emploi à la place d'un CV (D-131) : la personne coche ce qu'elle possède, l'offre sert ensuite à « Adapter »
        if (j.offre && window.PHRemplir && window.PHRemplir.offre) {
          prog.set(96, 'Offre d’emploi reconnue', 3);
          window.PHRemplir.offre(j.offre).then(function (c) {
            if (!c) { setBusy(false); win.close(); return; }
            setOffer({ titre: j.offre.titre || 'Offre importée', texte: j.offre.texte });
            // ajoutées à la suite : rien de ce qui est déjà écrit ne change, sauf le titre visé coché par la personne
            var avant = JSON.parse(JSON.stringify(Studio.form.snapshot())), lu;
            window.fillCvForm(c.data); lu = JSON.parse(JSON.stringify(Studio.form.snapshot()));
            var suite = window.PHRemplir.fusion(avant, lu, 'ajouter');
            Object.keys(lu).forEach(function (k) { if (/^titre/.test(k) && c.data.titre && lu[k] === c.data.titre) { suite[k] = lu[k]; } });
            Studio.form.restore(suite);
            Studio.bus.emit('form:changed', { source: 'import' });
            prog.finish('Offre ajoutée !'); setBusy(false); win.close();
            if (typeof window.showToast === 'function') { window.showToast('Titre et compétences ajoutés. « Adapter à l’offre » règle maintenant votre CV sur ce poste.', 'success'); }
          }).catch(function () { fail('Le formulaire n’a pas pu être rempli. Réessayez.'); });
          return;
        }
        prog.set(96, 'Remplissage de votre formulaire…', 3);
        remplir(function () { window.fillCvForm(j.data); }).then(function (mode) { if (mode) { termine(j); } else { setBusy(false); win.close(); } },
          function () { fail('Le formulaire n’a pas pu être rempli. Réessayez.'); });
      }
      function termine(j) {
        Studio.bus.emit('form:changed', { source: 'import' });             // une seule entrée dans l'historique : tout peut être annulé
        setTimeout(function () {
          var tplField = document.getElementById('selectedTemplateId');
          if (tplField && !parseInt(tplField.value || '0', 10) && window.CV_DEFAULT_TEMPLATE_ID) { tplField.value = window.CV_DEFAULT_TEMPLATE_ID; if (typeof window.cvsRebuild === 'function') { window.cvsRebuild(); } }
        }, 200);
        prog.finish('Formulaire rempli !');
        setTimeout(function () {
          setBusy(false); win.close();
          if (window.PHSuggestions) { setTimeout(window.PHSuggestions.manquants, 500); }
          var reste = (j.data && j.data.non_ranges) || [];
          if (reste.length && typeof window.showToast === 'function') { window.showToast('Formulaire rempli. À recopier vous-même, faute de champ prévu : ' + reste.join(', ') + '.', 'info'); }
          else if (typeof window.showToast === 'function') { window.showToast(j.sans_ia ? 'Formulaire rempli sans l’IA, très demandée en ce moment. Relisez chaque rubrique.' : 'Formulaire pré-rempli. Vérifiez et complétez si nécessaire.', j.sans_ia ? 'info' : 'success'); }
        }, 450);
      }
      var envoi = xhr;
      allege(sending).then(function (l) {
        if (xhr !== envoi || !busy) { return; }   // annulé pendant l'allègement
        // photo d'un document imprimé : lue d'abord sur l'appareil, sans attendre l'IA (D-131)
        var lecture = window.PHPhoto && window.PHPhoto.dabord ? window.PHPhoto.dabord(l, function (x) { if (busy && xhr === envoi) { prog.set(5 + Math.round(60 * x), 'Lecture de la photo…', 1); } }) : Promise.resolve('');
        return lecture.then(function (t) {
          if (xhr !== envoi || !busy) { return; }
          if (t) { fd.append('text_input', t.slice(0, MAX_TEXT)); } else { l.forEach(function (f) { fd.append('files[]', f, f.name); }); }
          envoi.send(fd);
        });
      });
    }

    win.body.appendChild(how); win.body.appendChild(seg);
    [paneTxt, paneCam, paneFile].forEach(function (p) { win.body.appendChild(p); });
    if (pfRow) { win.body.appendChild(pfRow); }
    win.body.appendChild(prog.root); win.body.appendChild(status); win.body.appendChild(err);
    win.actions.appendChild(cancel); win.actions.appendChild(go);
    select(start === 'camera' || start === 'file' || start === 'paste' ? start : (TOUCH ? 'camera' : 'file'));
    if (recus && recus.length) {   // document déjà choisi sur la page des offres : lu sans nouveau clic
      if (start === 'camera') { addShots(recus, run); } else { addFiles(recus); run(); }
    }
  }

  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { setTimeout(arrivee, 0); }); } else { setTimeout(arrivee, 0); }

  return { open: open };
});
