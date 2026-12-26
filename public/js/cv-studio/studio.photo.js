/**
 * CV STUDIO — module « photo » : fenêtre Photo (importer / prendre une photo / profil, recadrage) et menu Modifier / Supprimer
 * ─────────────────────────────────────────────────────────────────────────────
 *   Clic sur la photo du formulaire        → fenêtre « Photo » (recadrage de la photo actuelle si elle existe)
 *   ⋮ à côté de la photo (si elle existe)  → menu Modifier / Supprimer (le même s'ouvre depuis la photo de l'aperçu, au survol)
 *
 * Fenêtre « Photo » (mêmes dimensions que cv.fr : 512 px de large, marges 20 px, recadrage 472 × 238 px) :
 *   onglets  Importer | Prendre une photo | Profil
 *   recadrage carré : glisser pour cadrer, Zoom (curseur / molette), Pivoter (90°), « Importer l'image » (autre image), Confirmer
 *
 * Champ « Photo » du formulaire (balisage dans cv-editor.php, bloc .cvp-id ; styles : cv-studio.css section 14) :
 *   libellé « Photo » + ⋮ (visible seulement si une photo existe) / zone .photo-upload-area (128 px) → clic = fenêtre Photo.
 *   L'image de la zone est écrite par paintPhotoBox() (cv-editor.php) qui émet l'événement document « cv:photo-painted ».
 *
 * L'image finale est un carré JPEG redessiné par le navigateur (≤ ~700 Ko) : tout contenu étranger du fichier d'origine
 * (métadonnées, SVG, scripts) disparaît. Elle est remise à l'éditeur par window.CvEditorState.setPhoto(), comme une photo
 * choisie avec l'ancien bouton : l'enregistrement et l'aperçu fonctionnent comme avant. « Supprimer » ne retire la photo du
 * CV enregistré qu'à l'enregistrement suivant (remove_photo).
 *
 * SÉCURITÉ : fichiers filtrés par type et taille, décodés par le navigateur (<img>), jamais injectés comme HTML ;
 * les flux caméra sont arrêtés à la fermeture ; les noms de fichiers ne sont jamais affichés.
 *
 * API (Studio.photo) : open(mode?)  mode = 'import' | 'camera' | 'profile' | 'edit'     remove()     has()
 */
PHCvStudio.define('photo', function (Studio) {
  'use strict';
  var U = Studio.util, D = Studio.dialog, I = D ? D.icon : {};
  var area = U.$('.photo-upload-area');
  if (!area || !D) { return {}; }

  function S() { return window.CvEditorState || {}; }
  function has() { return !!(Studio.form.photoDataUrl() || S().existingPhotoPath); }
  var OK_TYPES = /^image\/(jpeg|png|webp)$/;
  var MAX_BYTES = 40 * 1024 * 1024, MAX_PIXELS = 60e6, WORK_MAX = 2000;
  // Zone de recadrage en px écran : adaptée à la largeur de la fenêtre et à la hauteur disponible (voir fit()). Cadre carré = toute la hauteur.
  var VW = 472, VH = 238, FS = 238;

  /* ───────────────────────────── image : chargement sûr ───────────────────────────── */
  /** Charge une source (File, Blob ou URL) et renvoie { cv: canvas ≤ 2000 px, w, h }. */
  function loadImage(srcOrBlob) {
    return new Promise(function (resolve, reject) {
      var obj = typeof srcOrBlob === 'string' ? null : URL.createObjectURL(srcOrBlob);
      var img = new Image();
      img.onload = function () {
        if (obj) { URL.revokeObjectURL(obj); }
        var w = img.naturalWidth, h = img.naturalHeight;
        if (!w || !h || w < 40 || h < 40) { reject(new Error('Image trop petite ou illisible.')); return; }
        if (w * h > MAX_PIXELS) { reject(new Error('Image trop grande (plus de 60 millions de pixels).')); return; }
        var k = Math.min(1, WORK_MAX / Math.max(w, h));
        var c = document.createElement('canvas'); c.width = Math.max(1, Math.round(w * k)); c.height = Math.max(1, Math.round(h * k));
        try { c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); c.getContext('2d').getImageData(0, 0, 1, 1); }       // getImageData échoue si l'image « souille » le canvas (autre origine)
        catch (e) { reject(new Error('Cette image ne peut pas être recadrée ici. Importez-la depuis votre appareil.')); return; }
        resolve({ cv: c, w: c.width, h: c.height });
      };
      img.onerror = function () { if (obj) { URL.revokeObjectURL(obj); } reject(new Error('Image illisible ou format non pris en charge.')); };
      img.src = obj || srcOrBlob;
    });
  }
  function checkFile(f) {
    if (!f) { return 'Aucun fichier.'; }
    if (!OK_TYPES.test(f.type)) { return 'Format non pris en charge. Utilisez une image JPG, PNG ou WebP.'; }
    if (f.size > MAX_BYTES) { return 'Cette photo est trop lourde. Essayez-en une autre.'; }
    if (f.size === 0) { return 'Le fichier est vide.'; }
    return '';
  }

  /* ───────────────────────────────────── fenêtre ───────────────────────────────────── */
  var current = null;

  function open(mode) {
    if (current) { return; }
    var stream = null, tab = 'import', view = 'tabs';
    var img = null, rot = 0, zoom = 1, offX = 0, offY = 0;
    var win = D.open({ title: 'Photo', label: 'Photo', cls: 'cvfr-dlg cvp-dlg', onClose: function () { window.removeEventListener('resize', fit); stopCamera(); current = null; } });
    current = win;

    var err = U.el('div', { class: 'cvai-error', role: 'alert', hidden: '' });
    function showErr(m) { err.textContent = m || ''; err.hidden = !m; }

    /* ———— vue 1 : onglets ———— */
    var tabsBar = U.el('div', { class: 'cvd-seg', role: 'tablist' }), tabBtns = {};
    [['import', 'Importer'], ['camera', 'Prendre une photo'], ['profile', 'Profil']].forEach(function (t) {
      var b = U.el('button', { type: 'button', class: 'cvd-seg-btn', role: 'tab', 'aria-selected': 'false', text: t[1] });
      b.addEventListener('click', function () { pickTab(t[0]); });
      tabBtns[t[0]] = b; tabsBar.appendChild(b);
    });

    var picker = U.el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp', hidden: '', tabindex: '-1', 'aria-hidden': 'true' });
    var drop = U.el('div', { class: 'cvd-drop cvp-drop', tabindex: '0', role: 'button', 'aria-label': 'Choisir une image' }, [
      U.el('span', { class: 'cvd-dropico', html: I.cameraPlus, 'aria-hidden': 'true' }),
      U.el('p', { text: 'Faites glisser et déposez votre image ici ou cliquez pour l’importer.' }),
      U.el('button', { type: 'button', class: 'cvai-btn', text: 'Importer l’image', tabindex: '-1' }),
    ]);
    var paneImport = U.el('div', { class: 'cvp-pane' }, [drop, picker]);

    var video = U.el('video', { class: 'cvp-video', autoplay: '', playsinline: '', 'aria-label': 'Aperçu de la caméra' }); video.muted = true;
    var camMsg = U.el('p', { class: 'cvi-hint', text: '' });
    var shoot = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', text: 'Prendre une photo' });
    var paneCam = U.el('div', { class: 'cvp-pane' }, [U.el('div', { class: 'cvp-camarea' }, [video]), camMsg, U.el('div', { class: 'cvp-camact' }, [shoot])]);

    var profImg = U.el('img', { class: 'cvp-prof', alt: 'Photo de profil de votre compte', hidden: '' });
    var profMsg = U.el('p', { class: 'cvi-hint', text: '' });
    var profUse = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', text: 'Utiliser cette photo', hidden: '' });
    var panePro = U.el('div', { class: 'cvp-pane cvp-profile' }, [profImg, profMsg, profUse]);

    var panes = { import: paneImport, camera: paneCam, profile: panePro };
    var tabsView = U.el('div', { class: 'cvp-tabsview' }, [tabsBar, paneImport, paneCam, panePro]);

    /* ———— vue 2 : recadrage ———— */
    var stage = U.el('canvas', { class: 'cvp-stage', tabindex: '0',
      'aria-label': 'Zone de recadrage : glissez pour cadrer, flèches pour déplacer, + et − pour zoomer' });
    var ctx = stage.getContext('2d');
    var rotBtn = U.el('button', { type: 'button', class: 'cvp-rot', 'aria-label': 'Pivoter de 90 degrés', title: 'Pivoter', html: I.rotate });
    var range = U.el('input', { type: 'range', class: 'cvp-range', min: '100', max: '400', step: '1', value: '100', 'aria-label': 'Zoom' });
    var cropView = U.el('div', { class: 'cvp-cropview', hidden: '' }, [
      U.el('div', { class: 'cvp-stagewrap' }, [stage]),
      U.el('div', { class: 'cvp-ctrls' }, [                 // grille 2 × 2 : libellés centrés au-dessus de leur contrôle
        U.el('span', { class: 'cvp-lbl', text: 'Pivoter' }), U.el('span', { class: 'cvp-lbl', text: 'Zoom' }),
        rotBtn, range,
      ]),
    ]);
    var changeBtn = U.el('button', { type: 'button', class: 'cvp-change' }, [U.el('span', { html: I.cameraPlus, 'aria-hidden': 'true' }), document.createTextNode(' Importer l’image')]);
    var okBtn = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', text: 'Confirmer' });

    /* ———— géométrie du recadrage ———— */
    function dims() {
      var w = rot % 2 ? img.h : img.w, h = rot % 2 ? img.w : img.h;
      var k = Math.max(FS / w, FS / h) * zoom;
      return { w: w, h: h, k: k };
    }
    function clamp() {
      var d = dims(), mx = Math.max(0, (d.w * d.k - FS) / 2), my = Math.max(0, (d.h * d.k - FS) / 2);
      offX = Math.max(-mx, Math.min(mx, offX)); offY = Math.max(-my, Math.min(my, offY));
    }
    function draw() {
      if (!img) { return; }
      clamp();
      var d = dims(), x0 = (VW - FS) / 2;
      ctx.setTransform(stage.width / VW, 0, 0, stage.height / VH, 0, 0);
      ctx.fillStyle = '#808080'; ctx.fillRect(0, 0, VW, VH);                 // fond gris uni (comme cv.fr)
      function paint() { ctx.save(); ctx.translate(VW / 2 + offX, VH / 2 + offY); ctx.rotate(rot * Math.PI / 2); ctx.scale(d.k, d.k); ctx.drawImage(img.cv, -img.w / 2, -img.h / 2); ctx.restore(); }
      paint();
      ctx.fillStyle = 'rgba(0,0,0,.35)';                                     // la partie de l'image HORS cadre est assombrie, pas le fond gris
      ctx.save(); ctx.translate(VW / 2 + offX, VH / 2 + offY); ctx.rotate(rot * Math.PI / 2); ctx.scale(d.k, d.k);
      ctx.fillRect(-img.w / 2, -img.h / 2, img.w, img.h); ctx.restore();
      ctx.save(); ctx.beginPath(); ctx.rect(x0, 0, FS, VH); ctx.clip(); paint(); ctx.restore();      // dans le cadre : image nette
      ctx.strokeStyle = 'rgba(255,255,255,.55)'; ctx.lineWidth = 1; ctx.beginPath();
      for (var i = 0; i <= 3; i++) { var gx = Math.min(x0 + FS - .5, x0 + .5 + (FS - 1) * i / 3), gy = Math.min(VH - .5, .5 + (VH - 1) * i / 3); ctx.moveTo(gx, 0); ctx.lineTo(gx, VH); ctx.moveTo(x0, gy); ctx.lineTo(x0 + FS, gy); }   // bords du cadre + grille des tiers
      ctx.stroke();
    }
    /** Dimensionne la zone selon l'écran (téléphone, paysage, ordinateur) pour que photo, réglages et boutons tiennent ensemble. */
    function fit() {
      if (!img || view !== 'crop') { return; }
      var w = stage.parentNode.clientWidth;
      if (!w) { return; }
      var ctrls = cropView.querySelector('.cvp-ctrls'), head = win.body.previousElementSibling;
      var reserve = (head ? head.offsetHeight : 54) + win.actions.offsetHeight + ctrls.offsetHeight
        + (parseFloat(getComputedStyle(ctrls).marginTop) || 0) + 40 + (window.innerWidth > 700 ? 34 : 0);
      var h = Math.round(Math.max(120, Math.min(w, 420, window.innerHeight - reserve)));
      var k = h / FS;
      offX *= k; offY *= k;
      VW = w; VH = FS = h;
      var ratio = Math.min(3, Math.max(2, window.devicePixelRatio || 1));
      stage.width = Math.round(VW * ratio); stage.height = Math.round(VH * ratio);
      stage.style.height = VH + 'px';
      draw();
    }
    window.addEventListener('resize', fit);

    function setImage(im) {
      img = im; rot = 0; zoom = 1; offX = 0; offY = 0; range.value = '100';
      setView('crop'); fit(); stage.focus({ preventScroll: true });
    }
    function setView(v) {
      view = v;
      tabsView.hidden = v !== 'tabs'; cropView.hidden = v !== 'crop';
      win.actions.hidden = v !== 'crop';                               // pied (Importer l'image / Confirmer) seulement pendant le recadrage
      showErr('');
    }

    /* glisser pour cadrer (souris, doigt, stylet) */
    var drag = null;
    stage.addEventListener('pointerdown', function (e) {
      if (!img) { return; }
      e.preventDefault(); try { stage.setPointerCapture(e.pointerId); } catch (x) { /* ignoré */ }
      drag = { x: e.clientX, y: e.clientY, ox: offX, oy: offY }; stage.classList.add('is-drag');
    });
    stage.addEventListener('pointermove', function (e) {
      if (!drag) { return; }
      var r = stage.getBoundingClientRect(), f = VW / r.width;
      offX = drag.ox + (e.clientX - drag.x) * f; offY = drag.oy + (e.clientY - drag.y) * f; draw();
    });
    function endDrag() { drag = null; stage.classList.remove('is-drag'); }
    stage.addEventListener('pointerup', endDrag); stage.addEventListener('pointercancel', endDrag);
    stage.addEventListener('wheel', function (e) { if (!img) { return; } e.preventDefault(); setZoom(zoom * (e.deltaY < 0 ? 1.08 : 1 / 1.08)); }, { passive: false });
    stage.addEventListener('keydown', function (e) {
      var st = 8, hit = true;
      if (e.key === 'ArrowLeft') { offX += st; } else if (e.key === 'ArrowRight') { offX -= st; }
      else if (e.key === 'ArrowUp') { offY += st; } else if (e.key === 'ArrowDown') { offY -= st; }
      else if (e.key === '+' || e.key === '=') { setZoom(zoom * 1.1); }
      else if (e.key === '-' || e.key === '_') { setZoom(zoom / 1.1); }
      else { hit = false; }
      if (hit) { e.preventDefault(); draw(); }
    });
    function setZoom(z) { zoom = Math.max(1, Math.min(4, z)); range.value = String(Math.round(zoom * 100)); draw(); }
    range.addEventListener('input', function () { zoom = Math.max(1, Math.min(4, (+range.value || 100) / 100)); draw(); });
    rotBtn.addEventListener('click', function () { rot = (rot + 1) % 4; offX = 0; offY = 0; draw(); });

    /* ———— export : carré JPEG ———— */
    function exportSquare() {
      var d = dims(), size = Math.max(200, Math.min(640, Math.round(FS / d.k)));
      for (var attempt = 0; attempt < 5; attempt++) {
        var c = document.createElement('canvas'); c.width = size; c.height = size;
        var g = c.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, size, size);
        g.translate(size / 2, size / 2); g.scale(size / FS, size / FS); g.translate(offX, offY);
        g.rotate(rot * Math.PI / 2); g.scale(d.k, d.k); g.drawImage(img.cv, -img.w / 2, -img.h / 2);
        var q = [0.9, 0.82, 0.74, 0.66][Math.min(attempt, 3)], url = c.toDataURL('image/jpeg', q);
        if (url.length * 0.75 <= 700 * 1024) { return url; }
        size = Math.max(200, Math.round(size * 0.85));
      }
      return null;
    }
    okBtn.addEventListener('click', function () {
      if (!img) { return; }
      var url = exportSquare();
      if (!url) { showErr('Image trop volumineuse après recadrage. Choisissez-en une plus petite.'); return; }
      apply(url); win.close();
    });
    changeBtn.addEventListener('click', function () { setView('tabs'); pickTab('import'); picker.click(); });

    /* ———— sources ———— */
    function fromBlob(b) {
      var m = checkFile(b); if (m) { showErr(m); return; }
      showErr(''); loadImage(b).then(setImage).catch(function (e) { showErr(e.message); });
    }
    drop.addEventListener('click', function () { picker.click(); });
    drop.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); picker.click(); } });
    picker.addEventListener('change', function () { var f = picker.files && picker.files[0]; picker.value = ''; if (f) { fromBlob(f); } });
    ['dragenter', 'dragover'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (n) { drop.addEventListener(n, function (e) { e.preventDefault(); drop.classList.remove('is-over'); }); });
    drop.addEventListener('drop', function (e) { var f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]; if (f) { fromBlob(f); } });

    function stopCamera() { if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; } try { video.srcObject = null; } catch (e) { /* ignoré */ } }
    function startCamera() {
      if (stream) { return; }
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.isSecureContext) {
        camMsg.textContent = 'La caméra n’est pas disponible ici (navigateur ou page non sécurisée). Importez plutôt une image.'; shoot.disabled = true; return;
      }
      camMsg.textContent = 'Autorisez l’accès à la caméra…';
      navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 1280 } }, audio: false }).then(function (s) {
        if (tab !== 'camera' || !current) { s.getTracks().forEach(function (t) { t.stop(); }); return; }
        stream = s; video.srcObject = s; shoot.disabled = false; camMsg.textContent = '';
        var pr = video.play(); if (pr && pr.catch) { pr.catch(function () { /* lecture automatique refusée : sans importance */ }); }
      }).catch(function () { camMsg.textContent = 'Impossible d’accéder à la caméra (autorisation refusée ou aucune caméra). Importez plutôt une image.'; shoot.disabled = true; });
    }
    shoot.addEventListener('click', function () {
      if (!stream || !video.videoWidth) { return; }
      var c = U.el('canvas', { width: String(video.videoWidth), height: String(video.videoHeight) });
      c.getContext('2d').drawImage(video, 0, 0);
      c.toBlob(function (b) { if (b) { stopCamera(); loadImage(b).then(setImage).catch(function (e) { showErr(e.message); }); } }, 'image/jpeg', 0.92);
    });

    var profileUrl = (Studio.boot && Studio.boot.profilePhoto) || '';
    function initProfile() {
      var ok = false;
      try {                                              // même origine seulement (une image d'un autre site fausserait le recadrage)
        var pu = new URL(profileUrl, location.href);
        ok = !!profileUrl && /^https?:$/.test(pu.protocol) && pu.origin === location.origin;
        if (ok) { profileUrl = pu.href; }
      } catch (e) { ok = false; }
      if (!ok) { profMsg.textContent = 'Aucune photo de profil n\u2019est associ\u00e9e \u00e0 votre compte.'; return; }
      profImg.src = profileUrl; profImg.hidden = false; profUse.hidden = false;
      profImg.onerror = function () { profImg.hidden = true; profUse.hidden = true; profMsg.textContent = 'La photo de profil de votre compte est introuvable.'; };
    }
    profUse.addEventListener('click', function () { showErr(''); loadImage(profileUrl).then(setImage).catch(function (e) { showErr(e.message); }); });

    function pickTab(k) {
      tab = k; showErr('');
      Object.keys(tabBtns).forEach(function (n) { tabBtns[n].classList.toggle('is-on', n === k); tabBtns[n].setAttribute('aria-selected', n === k ? 'true' : 'false'); panes[n].hidden = n !== k; });
      if (k === 'camera') { startCamera(); } else { stopCamera(); }
    }

    win.body.appendChild(tabsView); win.body.appendChild(cropView); win.body.appendChild(err);
    win.actions.appendChild(changeBtn); win.actions.appendChild(okBtn);
    initProfile();
    setView('tabs');
    pickTab(mode === 'camera' ? 'camera' : (mode === 'profile' ? 'profile' : 'import'));

    // « Modifier » : on reprend la photo actuelle pour la recadrer
    if (mode === 'edit' && has()) {
      var cur = Studio.form.photoDataUrl() || (U.$('#photoPreview img') || {}).src || '';
      if (cur) { loadImage(cur).then(setImage).catch(function () { /* on reste sur les onglets */ }); }
    }
  }

  /* ───────────────────────────── remise à l'éditeur ───────────────────────────── */
  function apply(dataUrl) {
    if (typeof S().setPhoto === 'function') { S().setPhoto(dataUrl); }
    else if (typeof window.handlePhotoUpload === 'function') {                // repli : ancienne fonction de l'éditeur
      var bin = atob(dataUrl.split(',')[1] || ''), arr = new Uint8Array(bin.length);
      for (var i = 0; i < bin.length; i++) { arr[i] = bin.charCodeAt(i); }
      window.handlePhotoUpload({ files: [new Blob([arr], { type: 'image/jpeg' })] });
    }
    Studio.bus.emit('form:changed', { source: 'photo' });
    syncMore();
  }
  function remove() {
    if (typeof S().setPhoto === 'function') { S().setPhoto(null); Studio.bus.emit('form:changed', { source: 'photo' }); syncMore(); }
  }

  /* ───────────────────────── ⋮ du formulaire et de l'aperçu ───────────────────────── */
  /** Menu commun (formulaire ET aperçu) : Modifier / Supprimer, couleurs neutres comme sur cv.fr. */
  function items() {
    return [
      { icon: I.pencil, label: 'Modifier', run: function () { open('edit'); } },
      { icon: I.trash, label: 'Supprimer', run: remove },
    ];
  }
  var lbl = U.$('#cvpPhotoLbl') || area;                                       // le ⋮ se range à droite du libellé « Photo » (repli : dans la zone)
  var more = U.el('button', { type: 'button', class: 'cvf-more', 'aria-label': 'Options de la photo', 'aria-haspopup': 'menu', 'aria-expanded': 'false', title: 'Options de la photo', html: I.dots });
  more.hidden = true;
  lbl.appendChild(more);
  area.setAttribute('tabindex', '0'); area.setAttribute('role', 'button'); area.setAttribute('aria-label', 'Modifier la photo');
  function syncMore() { more.hidden = !has(); }
  area.addEventListener('click', function (e) {                                // capture : remplace l'ouverture directe du sélecteur de fichier
    e.preventDefault(); e.stopPropagation(); open(has() ? 'edit' : 'import');
  }, true);
  area.addEventListener('keydown', function (e) {
    if (e.target === area && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); open(has() ? 'edit' : 'import'); }
  });
  more.addEventListener('click', function () { D.menu(items(), more.getBoundingClientRect(), more); });
  Studio.bus.on('form:changed', syncMore);
  document.addEventListener('cv:photo-painted', syncMore);                     // photo posée par l'éditeur (import, profil du portfolio…)
  syncMore();

  // ⋮ sur la photo de l'aperçu (message du pont : coordonnées de l'iframe → fenêtre). Un second clic sur ce ⋮ referme le menu.
  var previewMenuOpen = false;
  Studio.bus.on('photo:menu', function (d) {
    if (!d || !d.anchor || !has()) { return; }
    if (previewMenuOpen) { D.closeMenu(); return; }
    var box = Studio.preview && Studio.preview.frameBox ? Studio.preview.frameBox() : { left: 0, top: 0, scale: 1 };
    var a = d.anchor;
    previewMenuOpen = true;
    D.menu(items(), { left: box.left + a.left * box.scale, right: box.left + a.right * box.scale, top: box.top + a.top * box.scale, bottom: box.top + a.bottom * box.scale }, null, function () {
      previewMenuOpen = false;
      if (Studio.preview && Studio.preview.postToFront) { Studio.preview.postToFront({ type: 'cv-studio:photo-menu-closed' }); }
    });
  });

  return { open: open, remove: remove, has: has };
});
