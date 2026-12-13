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
  var bar = U.el('section', { class: 'cvi-bar', 'aria-label': 'Importer mon CV' });
  bar.appendChild(U.el('div', { class: 'cvi-intro' }, [
    U.el('span', { class: 'cvi-intro-ico', html: ICON_MAGIC, 'aria-hidden': 'true' }),
    U.el('div', { class: 'cvi-intro-txt' }, [
      U.el('h2', { class: 'cvi-title', text: 'Gagnez du temps : ne retapez rien' }),
      U.el('p', { class: 'cvi-intro-sub', text: 'Vous avez déjà un CV ? Ajoutez-le et nous remplissons le formulaire à votre place. Vous pourrez tout vérifier et corriger avant d’enregistrer.' }),
    ]),
  ]));
  // L'UNIQUE bouton : une phrase qui parle (importer / photo / coller), et le conseil pour ceux qui ont déjà le texte de leur CV.
  var bImport = U.el('button', { type: 'button', class: 'cvi-btn cvi-one', 'data-import': 'open', 'aria-haspopup': 'dialog' }, [
    U.el('span', { class: 'cvi-ico', html: I.upload, 'aria-hidden': 'true' }),
    U.el('span', { class: 'cvi-txt' }, [
      U.el('span', { class: 'cvi-lbl', text: 'Importez votre ancien CV, prenez-le en photo ou collez ses informations' }),
      U.el('span', { class: 'cvi-sub', text: 'Si vous avez les informations de votre CV, collez-les ici.' }),
    ]),
    // appel à l'action visible sans survol : la zone entière reste cliquable, ce bouton dit quoi faire (13/12/2026)
    U.el('span', { class: 'cvi-cta', 'aria-hidden': 'true', html: I.upload + '<span>Importer mon CV</span>' }),
  ]);
  bar.appendChild(bImport);
  col.insertBefore(bar, col.firstChild);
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
    var timeEl = U.el('span', { class: 'cvip-time', text: 'Temps écoulé : 0:00' });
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
      reset: function () { shown = 0; step = 0; fill.style.width = '0%'; track.setAttribute('aria-valuenow', '0'); pctEl.textContent = '0 %'; msg.textContent = ''; timeEl.textContent = 'Temps écoulé : 0:00'; paintSteps(false); },
      /** pct : 0–100 (ne recule jamais) · text : message · st : numéro d'étape (0–3, ne recule jamais) */
      set: function (pct, text, st) {
        shown = Math.max(shown, Math.max(0, Math.min(100, Math.round(pct))));
        step = Math.max(step, Math.min(STEPS.length - 1, st | 0));
        fill.style.width = shown + '%'; track.setAttribute('aria-valuenow', String(shown)); pctEl.textContent = shown + ' %';
        if (text != null) { msg.textContent = text; }
        paintSteps(false);
      },
      finish: function (text) { shown = 100; fill.style.width = '100%'; track.setAttribute('aria-valuenow', '100'); pctEl.textContent = '100 %'; if (text) { msg.textContent = text; } paintSteps(true); },
      elapsed: function (sec) { timeEl.textContent = 'Temps écoulé : ' + clock(sec); },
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

  function open(start) {
    if (current) { return; }
    var tab = 'paste', files = [], shots = [], busy = false, xhr = null, pollTimer = null, clockTimer = null;
    var win = D.open({ title: 'Importer mon CV', label: 'Importer mon CV', cls: 'cvi-dlg', onClose: function () {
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
    var pick = U.el('button', { type: 'button', class: 'cvai-btn cvi-big' }, [U.el('span', { class: 'cvi-ico', html: ICON_IMAGE, 'aria-hidden': 'true' }), U.el('span', { text: 'Choisir dans ma galerie' })]);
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
    function addShots(list) {
      var i = 0, bad = '';
      showErr('');
      (function next() {
        if (i >= list.length) { if (bad) { showErr(bad); } drawThumbs(); refreshGo(); return; }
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
    shoot.addEventListener('click', function () { native.click(); });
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
    // Téléphone : photo, fichier, texte. Ordinateur : fichier (ou photo : un fichier image), texte.
    var seg = segmented(TOUCH ? [['camera', 'Prendre une photo'], ['file', 'Importer un fichier'], ['paste', 'Coller du texte']]
                              : [['file', 'Importer un fichier ou une photo'], ['paste', 'Coller du texte']], select);
    function select(k) {
      if (busy) { return; }
      if (k === 'camera' && !TOUCH) { k = 'file'; }          // pas d'appareil photo sur ordinateur : on importe l'image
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
        window.prefillFromPortfolio(sel.value);
        Studio.bus.emit('form:changed', { source: 'import' });
        win.close();
        if (typeof window.showToast === 'function') { window.showToast('Informations importées depuis votre portfolio. Vérifiez et complétez.', 'success'); }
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
      var sending = [];
      if (tab === 'paste') { fd.append('text_input', ta.value.trim().slice(0, MAX_TEXT)); }
      else { sending = (tab === 'camera' ? shots.map(function (s) { return s.file; }) : files); sending.forEach(function (f) { fd.append('files[]', f, f.name); }); }
      showErr(''); setBusy(true);
      prog.reset(); prog.set(0, sending.length ? U.tr('Envoi de {0} fichier(s)…', [sending.length]) : 'Envoi du texte…', 0);
      var t0 = Date.now(); startPolling(pid, t0);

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
      xhr.onerror = function () { fail('Erreur réseau. Vérifiez votre connexion puis réessayez.'); };
      xhr.ontimeout = function () { fail('L’analyse a pris trop de temps. Réessayez, avec moins de fichiers ou un document plus court.'); };
      xhr.onabort = function () { stopTimers(); };
      xhr.onload = function () {
        var status = xhr.status, text = xhr.responseText || '';
        xhr = null;
        var j; try { j = JSON.parse(text); } catch (e) { j = null; }
        if (!j) { fail(status === 413 ? 'Les fichiers sont trop volumineux pour le serveur. Envoyez-en moins ou des fichiers plus légers.' : status === 429 ? 'Trop d’analyses en peu de temps. Patientez quelques minutes puis réessayez.' : 'Réponse inattendue du serveur. Réessayez ou remplissez le formulaire manuellement.'); return; }
        if (!j.success) { fail(typeof j.error === 'string' && j.error ? j.error.slice(0, 400) : 'L’analyse a échoué. Réessayez ou remplissez le formulaire manuellement.'); return; }
        if (typeof window.fillCvForm !== 'function') { fail('Le formulaire n’est pas prêt. Rechargez la page.'); return; }
        stopTimers();
        prog.set(96, 'Remplissage de votre formulaire…', 3);
        try { window.fillCvForm(j.data); } catch (e) { fail('Le formulaire n’a pas pu être rempli. Réessayez.'); return; }
        Studio.bus.emit('form:changed', { source: 'import' });             // une seule entrée dans l'historique : tout peut être annulé
        setTimeout(function () {
          var tplField = document.getElementById('selectedTemplateId');
          if (tplField && !parseInt(tplField.value || '0', 10) && window.CV_DEFAULT_TEMPLATE_ID) { tplField.value = window.CV_DEFAULT_TEMPLATE_ID; if (typeof window.cvsRebuild === 'function') { window.cvsRebuild(); } }
        }, 200);
        prog.finish('Formulaire rempli !');
        setTimeout(function () {
          setBusy(false); win.close();
          if (typeof window.showToast === 'function') { window.showToast('Formulaire pré-rempli. Vérifiez et complétez si nécessaire.', 'success'); }
        }, 450);
      };
      xhr.send(fd);
    }

    win.body.appendChild(how); win.body.appendChild(seg);
    [paneTxt, paneCam, paneFile].forEach(function (p) { win.body.appendChild(p); });
    if (pfRow) { win.body.appendChild(pfRow); }
    win.body.appendChild(prog.root); win.body.appendChild(status); win.body.appendChild(err);
    win.actions.appendChild(cancel); win.actions.appendChild(go);
    select(start === 'camera' || start === 'file' || start === 'paste' ? start : (TOUCH ? 'camera' : 'file'));
  }

  return { open: open };
});
