/*
 * PORTFOLIOHUB — page « Support » (utilisateur) : conversation en direct avec l'équipe, façon Messenger.
 * ─────────────────────────────────────────────────────────────────────────────────────────────────────
 * Données fournies par resources/views/user/support.php dans window.PH_SUPPORT :
 *   { base, lastId, messages:[…], files:{max,maxBytes,accept,imageExt,docExt},
 *     user:{avatar,initials,prenom}, admin:{name,email,avatar,initials} }
 *   message = { id, sender:'user'|'admin', message, created_at, attachments:[{name,size,mime,image,url}] }
 * Interfaces serveur :
 *   POST {base}/api/utilisateur/support/send   multipart : message (texte, facultatif si fichiers) + files[]   -> { success, message, error? }
 *   GET  {base}/api/utilisateur/support/messages?after=ID                                                    -> { messages:[…] }
 *   GET  {url d'une pièce jointe}  (réservée au propriétaire de la conversation, voir App\Support\Chat\SupportAttachments)
 * Les dates serveur sont en UTC (« 2026-12-04 10:11:12 ») ; l'affichage (heure, séparateurs de jour) est calculé dans le
 * fuseau de l'utilisateur, ici, côté navigateur.
 *
 * Sécurité : tout texte reçu est inséré avec textContent (jamais innerHTML) ; les liens http(s) sont créés un à un
 * (rel="noopener noreferrer nofollow") ; les adresses d'images/fichiers sont filtrées (même origine ou blob:).
 *
 * Organisation : 1. outils · 2. dessin des messages (texte, images, fichiers, emoji) · 3. mise en page (groupes, jours, heures) ·
 * 4. fichiers choisis (plateau) · 5. envoi (XHR, progression réelle, échec/réessai) · 6. réception en direct · 7. saisie ·
 * 8. emoji · 9. glisser-déposer / coller · 10. visionneuse d'images · 11. aide (panneau mobile) · 12. clavier mobile.
 */
(function () {
  'use strict';

  var C = window.PH_SUPPORT || {};
  var base = (C.base || '').replace(/\/$/, '');
  var R = C.files || { max: 5, maxBytes: 10 * 1024 * 1024, imageExt: ['jpg', 'jpeg', 'png', 'gif', 'webp'], docExt: ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'txt', 'csv'] };
  var MAX = 2000;
  var doc = document;
  var $ = function (id) { return doc.getElementById(id); };

  var list = $('chatMessages');
  var input = $('messageInput');
  var sendBtn = $('sendBtn');
  var downBtn = $('spDown');
  var flash = $('spFlash');
  var counter = $('spCount');
  var tray = $('spTray');
  var dropZone = $('spDrop');
  if (!list || !input || !sendBtn) return;

  var lastMessageId = parseInt(C.lastId, 10) || 0;
  var unseen = 0;
  var uid = 0;
  var staged = [];           // fichiers choisis, pas encore envoyés : { id, file, preview }
  var stick = true;          // la conversation est collée en bas : les nouveaux messages / images la font défiler
  var blobs = [];            // adresses blob: à libérer en quittant la page
  var coarse = !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);

  /* ── 1. Outils ───────────────────────────────────────────────────────── */
  function parseUtc(s) {               // « 2026-12-04 10:11:12 » (UTC) -> Date
    if (!s) return new Date();
    return new Date(String(s).replace(' ', 'T') + (/[zZ]|[+-]\d\d:?\d\d$/.test(s) ? '' : 'Z'));
  }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function utcString(d) {              // Date -> « 2026-12-04 10:11:12 » (UTC)
    return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()) + ' ' + pad(d.getUTCHours()) + ':' + pad(d.getUTCMinutes()) + ':' + pad(d.getUTCSeconds());
  }
  function dayKey(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function dayLabel(d) {
    var now = new Date();
    if (dayKey(d) === dayKey(now)) return "Aujourd'hui";
    var y = new Date(now.getFullYear(), now.getMonth(), now.getDate() - 1);
    if (dayKey(d) === dayKey(y)) return 'Hier';
    var o = { weekday: 'long', day: 'numeric', month: 'long' };
    if (d.getFullYear() !== now.getFullYear()) o.year = 'numeric';
    return d.toLocaleDateString('fr-FR', o);
  }
  function el(tag, cls, text) {
    var e = doc.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }
  function svg(path, cls) {            // icône à contenu statique uniquement (jamais de donnée utilisateur)
    var s = el('span', cls || '');
    s.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true">' + path + '</svg>';
    return s;
  }
  var URL_RE = /(https?:\/\/[^\s<>"']+[^\s<>"'.,;:!?)\]])/g;
  function multiline(node, text) {     // retours à la ligne + liens http(s) cliquables, sans innerHTML
    String(text == null ? '' : text).split('\n').forEach(function (line, i) {
      if (i) node.appendChild(doc.createElement('br'));
      var last = 0, m;
      URL_RE.lastIndex = 0;
      while ((m = URL_RE.exec(line))) {
        if (m.index > last) node.appendChild(doc.createTextNode(line.slice(last, m.index)));
        var a = el('a', '', m[0]);
        a.href = m[0]; a.target = '_blank'; a.rel = 'noopener noreferrer nofollow';
        node.appendChild(a);
        last = m.index + m[0].length;
      }
      if (last < line.length) node.appendChild(doc.createTextNode(line.slice(last)));
    });
    return node;
  }
  function safeUrl(u) {                // même origine, chemin relatif ou blob: — rien d'autre n'est affiché
    u = String(u || '');
    if (u === '') return '';            // (une chaîne vide se résoudrait en l'adresse de la page elle-même)
    if (/^blob:/.test(u)) return u;
    if (u.charAt(0) === '/' && u.charAt(1) !== '/') return u;
    try { var x = new URL(u, window.location.href); return x.origin === window.location.origin ? x.href : ''; } catch (e) { return ''; }
  }
  function extOf(name) { var m = /\.([A-Za-z0-9]{1,6})$/.exec(String(name || '')); return m ? m[1].toLowerCase() : ''; }
  function fmtSize(n) {
    n = Number(n) || 0;
    if (n >= 1048576) return (n / 1048576).toFixed(1).replace('.', ',') + ' Mo';
    return Math.max(1, Math.round(n / 1024)) + ' Ko';
  }
  var EMOJI_RE = null;
  try { EMOJI_RE = new RegExp('^(?:\\p{Extended_Pictographic}|\\p{Emoji_Modifier}|\\uFE0F|\\u200D|\\u20E3|\\s)+$', 'u'); } catch (e) { EMOJI_RE = null; }
  function isEmojiOnly(t) {            // 1 à 3 emoji, rien d'autre : affichés en grand, sans bulle
    t = String(t || '').trim();
    if (!t || !EMOJI_RE || !EMOJI_RE.test(t)) return false;
    var plain = t.replace(/\s/g, ''), n;
    try { n = (window.Intl && Intl.Segmenter) ? Array.from(new Intl.Segmenter(undefined, { granularity: 'grapheme' }).segment(plain)).length : Array.from(plain).length; }
    catch (e) { n = Array.from(plain).length; }
    return n >= 1 && n <= 3;
  }
  var CHECK = '<path d="M20 6L9 17l-5-5"/>';
  var ICON_DL = '<path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/>';

  /* ── 2. Dessin d'un message ─────────────────────────────────────────── */
  function avatarNode(isUser) {
    var a = el('span', 'sp-av');
    var src = isUser ? (C.user && C.user.avatar) : (C.admin && C.admin.avatar);
    if (src && safeUrl(src)) { var img = doc.createElement('img'); img.src = safeUrl(src); img.alt = ''; a.appendChild(img); }
    else a.textContent = (isUser ? (C.user && C.user.initials) : (C.admin && C.admin.initials)) || '';
    return a;
  }
  function imageThumb(a, index, total) {
    var b = el('button', 'sp-ph');
    b.type = 'button';
    b.setAttribute('data-full', safeUrl(a.url) || safeUrl(a.preview));
    b.setAttribute('data-name', a.name || 'image');
    b.setAttribute('aria-label', 'Ouvrir la photo ' + (a.name || ''));
    var img = doc.createElement('img');
    img.alt = a.name || '';
    img.src = safeUrl(a.preview) || safeUrl(a.url);
    var follow = function () { if (stick) list.scrollTop = list.scrollHeight; };   // l'image change la hauteur : on reste collé en bas
    img.addEventListener('load', follow); img.addEventListener('error', follow);
    b.appendChild(img);
    if (index >= 4) b.hidden = true;                               // au-delà de 4 : cachées, toujours dans la visionneuse
    if (index === 3 && total > 4) b.appendChild(el('span', 'sp-ph-more', '+' + (total - 3)));
    return b;
  }
  function fileCard(a) {
    var url = safeUrl(a.url);
    var card = url ? el('a', 'sp-file') : el('div', 'sp-file');
    if (url) { card.href = url; card.setAttribute('download', a.name || 'fichier'); card.title = 'Télécharger ' + (a.name || ''); }
    card.appendChild(el('span', 'sp-file-ic', (extOf(a.name) || 'fichier').slice(0, 4)));
    var tx = el('span', 'sp-file-tx');
    tx.appendChild(el('b', '', a.name || 'fichier'));
    tx.appendChild(el('i', '', fmtSize(a.size)));
    card.appendChild(tx);
    if (url) card.appendChild(svg(ICON_DL, 'sp-file-dl'));
    return card;
  }
  function appendAttachments(wrap, atts) {
    // Une « image » sans adresse sûre (autre site, javascript:…) n'est jamais chargée : elle apparaît comme un simple fichier.
    var isShown = function (a) { return a.image && (safeUrl(a.preview) || safeUrl(a.url)); };
    var imgs = atts.filter(isShown);
    var docs = atts.filter(function (a) { return !isShown(a); });
    if (imgs.length) {
      var media = el('div', 'sp-media sp-media--n' + Math.min(imgs.length, 4));
      imgs.forEach(function (a, i) { media.appendChild(imageThumb(a, i, imgs.length)); });
      wrap.appendChild(media);
    }
    if (docs.length) {
      var files = el('div', 'sp-files');
      docs.forEach(function (a) { files.appendChild(fileCard(a)); });
      wrap.appendChild(files);
    }
  }
  /** msg = { id, sender, message, created_at, attachments:[…] } ; opts.pending = en cours d'envoi. */
  function buildRow(msg, opts) {
    opts = opts || {};
    var isUser = msg.sender === 'user';
    var atts = msg.attachments || [];
    var text = String(msg.message == null ? '' : msg.message);
    var row = el('div', 'sp-row ' + (isUser ? 'is-user' : 'is-admin') + (opts.pending ? ' is-pending' : ''));
    row.setAttribute('data-id', msg.id);
    row.setAttribute('data-ts', msg.created_at || utcString(new Date()));
    if (!atts.length && isEmojiOnly(text)) row.classList.add('is-emoji');
    if (text.trim() === '👍') row.classList.add('is-like');
    row.appendChild(avatarNode(isUser));
    var wrap = el('div', 'sp-msg');
    if (!isUser) wrap.appendChild(el('div', 'sp-who', (C.admin && C.admin.name) || 'Support'));
    appendAttachments(wrap, atts);
    if (text.trim() !== '') wrap.appendChild(multiline(el('div', 'sp-bubble'), text));
    if (opts.pending) {
      var prog = el('div', 'sp-prog'); prog.appendChild(el('span')); wrap.appendChild(prog);
      var fail = el('div', 'sp-fail');
      fail.appendChild(el('span', 'sp-fail-tx', "Échec de l'envoi."));
      var retry = el('button', '', 'Réessayer'); retry.type = 'button'; retry.setAttribute('data-act', 'retry');
      var drop = el('button', '', 'Supprimer'); drop.type = 'button'; drop.setAttribute('data-act', 'remove');
      fail.appendChild(retry); fail.appendChild(drop);
      wrap.appendChild(fail);
    }
    var meta = el('div', 'sp-meta');
    meta.appendChild(el('span', 'sp-time'));
    if (isUser) meta.appendChild(svg(CHECK, 'sp-tick'));
    wrap.appendChild(meta);
    row.appendChild(wrap);
    return row;
  }

  /* ── 3. Mise en page : séparateurs de jour, groupes, heures ─────────── */
  var skew = window.PH_SUPPORT && window.PH_SUPPORT.now ? window.PH_SUPPORT.now * 1000 - Date.now() : 0;   // horloge du serveur
  /** Une page qui a mis du temps à arriver décale l'horloge : chaque réponse du serveur la corrige (la moins retardée est la plus juste). */
  function regler(maintenant) {
    var k = maintenant * 1000 - Date.now();
    if (maintenant && k > skew + 500) { skew = k; refreshTimes(); }
  }
  function timeLabel(d) {
    var s = Math.floor((Date.now() + skew - d.getTime()) / 1000);
    if (s < 10) return "À l'instant";
    if (s < 60) return 'Il y a ' + s + ' s';
    if (s < 3600) return 'Il y a ' + Math.floor(s / 60) + ' min';
    if (s < 86400) return 'Il y a ' + Math.floor(s / 3600) + ' h';
    return pad(d.getHours()) + ':' + pad(d.getMinutes());          // le jour est donné par le séparateur
  }
  var today = new Date().toDateString();
  function refreshTimes() {
    if (new Date().toDateString() !== today) { today = new Date().toDateString(); layout(); return; }   // passage de minuit
    Array.prototype.forEach.call(list.querySelectorAll('.sp-row'), function (row) {
      var t = row.querySelector('.sp-time');
      if (t) t.textContent = timeLabel(parseUtc(row.getAttribute('data-ts')));
    });
  }
  setInterval(refreshTimes, 5000);
  doc.addEventListener('visibilitychange', function () { if (!doc.hidden) refreshTimes(); });

  function layout() {
    Array.prototype.slice.call(list.querySelectorAll('.sp-day')).forEach(function (d) { d.remove(); });
    var rows = Array.prototype.slice.call(list.querySelectorAll('.sp-row'));
    var prevDay = '', prevSender = '';
    rows.forEach(function (row, i) {
      var d = parseUtc(row.getAttribute('data-ts'));
      var k = dayKey(d);
      var sender = row.classList.contains('is-user') ? 'user' : 'admin';
      var newDay = k !== prevDay;
      if (newDay) {
        var sep = el('div', 'sp-day'); sep.appendChild(el('span', '', dayLabel(d)));
        list.insertBefore(sep, row);
      }
      row.classList.toggle('is-first', newDay || sender !== prevSender);
      var next = rows[i + 1];
      var last = !next || sender !== (next.classList.contains('is-user') ? 'user' : 'admin') || dayKey(parseUtc(next.getAttribute('data-ts'))) !== k;
      row.classList.toggle('is-last', last);
      var t = row.querySelector('.sp-time');
      if (t) { t.textContent = timeLabel(d); t.title = d.toLocaleString('fr-FR', { dateStyle: 'full', timeStyle: 'short' }); }
      prevDay = k; prevSender = sender;
    });
    var empty = $('chatEmpty');
    if (empty) empty.style.display = rows.length ? 'none' : '';
  }

  function atBottom() { return list.scrollHeight - list.scrollTop - list.clientHeight < 80; }
  function scrollToBottom(smooth) {
    stick = true;
    if (smooth === false || !list.scrollTo) list.scrollTop = list.scrollHeight;
    else list.scrollTo({ top: list.scrollHeight, behavior: 'smooth' });
    unseen = 0; updateDown();
  }
  function updateDown() {
    if (!downBtn) return;
    var far = list.scrollHeight - list.scrollTop - list.clientHeight > 160;
    downBtn.classList.toggle('is-show', far);
    var badge = downBtn.querySelector('i');
    if (badge) { badge.hidden = !(far && unseen > 0); badge.textContent = unseen > 9 ? '9+' : String(unseen); }
  }
  list.addEventListener('scroll', function () { stick = atBottom(); if (stick) unseen = 0; updateDown(); }, { passive: true });
  // La zone change de hauteur (plateau de fichiers, message d'erreur, clavier du téléphone…) : si on était en bas, on y reste.
  if (window.ResizeObserver) new ResizeObserver(function () { if (stick) list.scrollTop = list.scrollHeight; updateDown(); }).observe(list);
  if (downBtn) downBtn.addEventListener('click', function () { scrollToBottom(true); });
  window.scrollToBottom = scrollToBottom;   // compatibilité avec l'ancien code de la page

  function showFlash(text) {
    if (!flash) return;
    $('spFlashText').textContent = text;
    flash.classList.add('is-show');
    clearTimeout(showFlash.t);
    showFlash.t = setTimeout(function () { flash.classList.remove('is-show'); }, 6000);
  }

  function rowExists(id) { return !!list.querySelector('.sp-row[data-id="' + String(id).replace(/"/g, '') + '"]'); }
  function appendRow(row) {
    var typing = $('typingIndicator');
    list.insertBefore(row, typing || null);
  }

  /* ── 4. Fichiers choisis (plateau au-dessus de la saisie) ───────────── */
  function isImageExt(ext) { return (R.imageExt || []).indexOf(ext) !== -1; }
  function isAllowedExt(ext) { return isImageExt(ext) || (R.docExt || []).indexOf(ext) !== -1; }
  function blobUrl(file) { var u = URL.createObjectURL(file); blobs.push(u); return u; }
  function normalizeFile(f) {          // captures d'écran collées : nom vide ou sans extension -> « image.png »
    if (extOf(f.name) || !/^image\//.test(f.type || '')) return f;
    var ext = (f.type.split('/')[1] || 'png').replace('jpeg', 'jpg').replace(/[^a-z0-9]/g, '');
    try { return new File([f], 'image.' + ext, { type: f.type, lastModified: f.lastModified }); } catch (e) { return f; }
  }
  function addFiles(fileList) {
    var errors = [];
    Array.prototype.slice.call(fileList || []).forEach(function (raw) {
      var f = normalizeFile(raw), ext = extOf(f.name);
      if (staged.length >= R.max) { errors.push('Vous pouvez joindre ' + R.max + ' fichiers au maximum par message.'); return; }
      if (!isAllowedExt(ext)) { errors.push('« ' + f.name + ' » : ce type de fichier n\'est pas accepté (images, PDF, Word, Excel, PowerPoint, texte).'); return; }
      if (f.size > R.maxBytes) { errors.push('« ' + f.name + ' » est trop lourd (' + fmtSize(R.maxBytes) + ' au maximum par fichier).'); return; }
      if (f.size === 0) { errors.push('« ' + f.name + ' » est vide.'); return; }
      if (staged.some(function (s) { return s.file.name === f.name && s.file.size === f.size && s.file.lastModified === f.lastModified; })) return;
      staged.push({ id: ++uid, file: f, preview: isImageExt(ext) ? blobUrl(f) : '' });
    });
    renderTray(); updateMode();
    if (errors.length) showFlash(errors[0] + (errors.length > 1 ? ' (+' + (errors.length - 1) + ' autre' + (errors.length > 2 ? 's' : '') + ')' : ''));
    else if (flash) flash.classList.remove('is-show');
  }
  function unstage(id) {
    staged = staged.filter(function (s) { return s.id !== id; });
    renderTray(); updateMode();
  }
  function renderTray() {
    if (!tray) return;
    tray.textContent = '';
    staged.forEach(function (s) {
      var isImg = !!s.preview;
      var chip = el('div', 'sp-chipf ' + (isImg ? 'sp-chipf--img' : 'sp-chipf--doc'));
      chip.setAttribute('data-id', s.id);
      if (isImg) {
        var im = doc.createElement('img'); im.src = s.preview; im.alt = s.file.name; chip.appendChild(im);
      } else {
        chip.appendChild(el('span', 'sp-file-ic', (extOf(s.file.name) || 'fichier').slice(0, 4)));
        var tx = el('span', 'sp-file-tx'); tx.appendChild(el('b', '', s.file.name)); tx.appendChild(el('i', '', fmtSize(s.file.size)));
        chip.appendChild(tx);
      }
      var x = el('button', 'sp-chipf-x'); x.type = 'button'; x.setAttribute('aria-label', 'Retirer ' + s.file.name); x.setAttribute('data-act', 'unstage');
      x.appendChild(svg('<path d="M6 6l12 12M18 6L6 18"/>'));
      chip.appendChild(x);
      tray.appendChild(chip);
    });
    tray.hidden = staged.length === 0;
    var attach = $('spAttach');
    if (attach) attach.classList.toggle('is-full', staged.length >= R.max);
  }
  if (tray) tray.addEventListener('click', function (e) {
    var x = e.target.closest ? e.target.closest('[data-act="unstage"]') : null;
    if (!x) return;
    var chip = x.closest('.sp-chipf');
    if (chip) unstage(parseInt(chip.getAttribute('data-id'), 10));
  });

  /* ── 5. Envoi : XHR (pourcentage réel), échec -> « Réessayer » ───────── */
  function csrfToken() { var m = doc.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : ''; }
  function setProgress(row, pct) {
    var bar = row.querySelector('.sp-prog > span');
    if (bar) bar.style.width = Math.max(0, Math.min(100, pct)) + '%';
  }
  function failRow(row, text) {
    row.classList.remove('is-uploading'); row.classList.add('is-failed');
    var tx = row.querySelector('.sp-fail-tx');
    if (tx) tx.textContent = text;
    showFlash(text);
    if (stick) list.scrollTop = list.scrollHeight;
  }
  function httpError(xhr) {
    if (xhr.status === 419 || xhr.status === 401) return 'Votre session a expiré. Rechargez la page puis réessayez.';
    if (xhr.status === 413) return 'Les fichiers sont trop volumineux (' + fmtSize(R.maxBytes) + ' au maximum par fichier).';
    if (xhr.status === 429) return 'Trop de messages envoyés. Patientez une minute puis réessayez.';
    return "Erreur lors de l'envoi. Réessayez.";
  }
  function upload(row, payload) {
    row.classList.remove('is-failed'); row.classList.add('is-pending');
    if (payload.files.length) { row.classList.add('is-uploading'); setProgress(row, 0); }
    var fd = new FormData();
    fd.append('message', payload.text);
    payload.files.forEach(function (f) { fd.append('files[]', f, f.name); });
    var xhr = new XMLHttpRequest();
    xhr.open('POST', base + '/api/utilisateur/support/send');
    xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken());
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.timeout = 180000;
    if (xhr.upload) xhr.upload.onprogress = function (e) { if (e.lengthComputable) setProgress(row, Math.round(e.loaded / e.total * 100)); };
    xhr.onload = function () {
      var data = null;
      try { data = JSON.parse(xhr.responseText); } catch (e) { data = null; }
      if (xhr.status >= 200 && xhr.status < 300 && data && data.success && data.message) return delivered(row, payload, data.message);
      failRow(row, (data && data.error) || httpError(xhr));
    };
    xhr.onerror = function () { failRow(row, 'Erreur réseau. Vérifiez votre connexion puis réessayez.'); };
    xhr.ontimeout = function () { failRow(row, "L'envoi a pris trop de temps. Vérifiez votre connexion puis réessayez."); };
    xhr.send(fd);
  }
  function delivered(row, payload, msg) {
    lastMessageId = Math.max(lastMessageId, parseInt(msg.id, 10) || 0);
    if (rowExists(msg.id)) { row.remove(); layout(); return; }           // déjà reçu par la réception en direct
    // On garde l'aperçu local des images (aucun clignotement) ; la visionneuse et le téléchargement utilisent l'adresse du serveur.
    (msg.attachments || []).forEach(function (a, i) { if (a.image && payload.previews[i]) a.preview = payload.previews[i]; });
    var real = buildRow(msg, { pending: false });
    if (row.parentNode) row.parentNode.replaceChild(real, row);
    layout();
    if (stick) scrollToBottom(false);
  }
  function submit(payload) {
    var local = payload.files.map(function (f, i) {
      var ext = extOf(f.name);
      return { name: f.name, size: f.size, image: isImageExt(ext), url: '', preview: payload.previews[i] || '' };
    });
    var row = buildRow({ id: 'tmp-' + (++uid) + '-' + Date.now(), sender: 'user', message: payload.text, created_at: utcString(new Date()), attachments: local }, { pending: true });
    row._payload = payload;
    appendRow(row); layout(); scrollToBottom(true);
    upload(row, payload);
  }
  function sendMessage() {
    var text = input.value.trim();
    var files = staged.map(function (s) { return s.file; });
    var previews = staged.map(function (s) { return s.preview; });
    if (!text && !files.length) text = '👍';                               // bouton « pouce » : rien d'écrit
    if (text.length > MAX) { showFlash('Votre message dépasse ' + MAX + ' caractères.'); return; }
    input.value = ''; staged = []; renderTray(); autosize(); closeEmoji();
    submit({ text: text, files: files, previews: previews });
    if (!coarse) input.focus({ preventScroll: true });
  }
  window.sendMessage = sendMessage;       // compatibilité (attribut onclick historique)
  sendBtn.addEventListener('click', sendMessage);

  list.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-act]') : null;
    if (b) {
      var row = b.closest('.sp-row');
      if (!row) return;
      if (b.getAttribute('data-act') === 'retry' && row._payload) upload(row, row._payload);
      if (b.getAttribute('data-act') === 'remove') { row.remove(); layout(); }
      return;
    }
    var ph = e.target.closest ? e.target.closest('.sp-ph') : null;
    if (ph) openLightbox(ph);
  });

  /* ── 6. Réception en direct ──────────────────────────────────────────── */
  var polling = false; // jamais deux requêtes en même temps
  function poll() {
    if (doc.hidden || polling) return;
    polling = true;
    var stop = window.AbortController ? new AbortController() : null;      // une demande perdue ne bloque pas les suivantes
    var garde = setTimeout(function () { if (stop) stop.abort(); }, 12000);
    fetch(base + '/api/utilisateur/support/messages?after=' + lastMessageId, { cache: 'no-store', signal: stop ? stop.signal : undefined, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (data) {
        if (data && data.maintenant) regler(data.maintenant);
        if (!data || !data.messages || !data.messages.length) return;
        var wasStuck = stick, added = 0;
        data.messages.forEach(function (m) {
          lastMessageId = Math.max(lastMessageId, parseInt(m.id, 10) || 0);
          if (rowExists(m.id)) return;
          appendRow(buildRow(m, {})); added++;
        });
        if (!added) return;
        layout();
        if (wasStuck) scrollToBottom(true); else { unseen += added; updateDown(); }
      }).catch(function () { /* silencieux : on réessaie au prochain passage */ })
      .then(function () { clearTimeout(garde); polling = false; });
  }
  setInterval(poll, 2000);
  doc.addEventListener('visibilitychange', function () { if (!doc.hidden) poll(); });

  /* ── 7. Saisie ───────────────────────────────────────────────────────── */
  function updateMode() {              // 👍 quand rien n'est écrit, flèche d'envoi dès qu'il y a du texte ou un fichier
    var has = input.value.trim().length > 0 || staged.length > 0;
    sendBtn.setAttribute('data-mode', has ? 'send' : 'like');
    sendBtn.setAttribute('aria-label', has ? 'Envoyer' : 'Envoyer un pouce levé');
  }
  function autosize() {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight, 140) + 'px';
    var n = input.value.length;
    updateMode();
    if (counter) {
      counter.classList.toggle('is-show', n >= MAX - 300);
      counter.classList.toggle('is-max', n >= MAX);
      counter.textContent = n + ' / ' + MAX;
    }
  }
  input.addEventListener('input', autosize);
  input.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.isComposing) return;
    // Ordinateur : Entrée envoie, Maj + Entrée = nouvelle ligne (comme Messenger). Téléphone : Entrée = nouvelle ligne.
    // Ctrl / ⌘ + Entrée envoie toujours (comportement historique de la page).
    if (e.ctrlKey || e.metaKey || (!coarse && !e.shiftKey)) { e.preventDefault(); sendMessage(); }
  });
  Array.prototype.forEach.call(doc.querySelectorAll('[data-sp-prefill]'), function (b) {
    b.addEventListener('click', function () {
      input.value = b.getAttribute('data-sp-prefill'); autosize(); input.focus();
      input.setSelectionRange(input.value.length, input.value.length);
    });
  });
  var fileAny = $('spFileAny'), fileImg = $('spFileImg');
  function bindPicker(btnId, inputEl) {
    var btn = $(btnId);
    if (!btn || !inputEl) return;
    btn.addEventListener('click', function () { inputEl.click(); });
    inputEl.addEventListener('change', function () { addFiles(inputEl.files); inputEl.value = ''; });
  }
  bindPicker('spAttach', fileAny);
  bindPicker('spPhoto', fileImg);

  /* ── 8. Emoji ────────────────────────────────────────────────────────── */
  var EMOJI = [
    ['😀', ['😀', '😃', '😄', '😁', '😆', '😅', '😂', '🤣', '😊', '😇', '🙂', '🙃', '😉', '😌', '😍', '🥰', '😘', '😋', '😛', '😜', '🤪', '🤗', '🤭', '🤔', '😐', '😏', '🙄', '😬', '😴', '😷', '🤒', '🤯', '🥳', '😎', '🤓', '😕', '🙁', '😮', '😳', '🥺', '😢', '😭', '😱', '😖', '😩', '😤', '😡', '😠']],
    ['👍', ['👍', '👎', '👌', '✌️', '🤞', '🤟', '🤘', '🤙', '👈', '👉', '👆', '👇', '☝️', '✋', '🖐️', '🖖', '👋', '🤝', '🙏', '👏', '🙌', '👐', '🤲', '💪', '🙋', '🤷', '🤦', '🙇', '👀', '🧠', '👤', '👥']],
    ['❤️', ['❤️', '🧡', '💛', '💚', '💙', '💜', '🖤', '🤍', '🤎', '💔', '❣️', '💕', '💞', '💓', '💗', '💖', '💘', '💝', '✨', '⭐', '🌟', '💫', '🔥', '🎉', '🎊', '🎈', '🎁', '🏆', '🌈', '☀️', '🌸', '🌹']],
    ['💻', ['💻', '📱', '📧', '📩', '📎', '📁', '📄', '📝', '📊', '📈', '✅', '❌', '⚠️', '❓', '❗', '💡', '🔒', '🔑', '⏰', '📅', '🛠️', '🐞', '🚀', '🌍', '💳', '💰', '🔔', '📷', '🔍', '🗑️', '✏️', '📌']]
  ];
  var emojiPanel = $('spEmoji'), emojiBtn = $('spEmojiBtn');
  var emojiBuilt = false;
  function buildEmoji() {
    if (emojiBuilt || !emojiPanel) return;
    emojiBuilt = true;
    var tabs = el('div', 'sp-emoji-tabs'); tabs.setAttribute('role', 'tablist');
    var grid = el('div', 'sp-emoji-grid');
    function show(i) {
      Array.prototype.forEach.call(tabs.children, function (t, k) { t.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
      grid.textContent = '';
      EMOJI[i][1].forEach(function (e) {
        var b = el('button', '', e); b.type = 'button'; b.setAttribute('data-emoji', e); b.setAttribute('aria-label', e);
        grid.appendChild(b);
      });
    }
    EMOJI.forEach(function (c, i) {
      var t = el('button', '', c[0]); t.type = 'button'; t.setAttribute('role', 'tab');
      t.addEventListener('click', function () { show(i); });
      tabs.appendChild(t);
    });
    grid.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('[data-emoji]') : null;
      if (b) insertAtCursor(b.getAttribute('data-emoji'));
    });
    emojiPanel.appendChild(tabs); emojiPanel.appendChild(grid);
    show(0);
  }
  function insertAtCursor(text) {
    var s = input.selectionStart == null ? input.value.length : input.selectionStart;
    var e = input.selectionEnd == null ? s : input.selectionEnd;
    if (input.value.length - (e - s) + text.length > MAX) { showFlash('Votre message dépasse ' + MAX + ' caractères.'); return; }
    input.value = input.value.slice(0, s) + text + input.value.slice(e);
    var pos = s + text.length;
    input.focus({ preventScroll: true });
    try { input.setSelectionRange(pos, pos); } catch (err) { /* champ non focalisable */ }
    autosize();
  }
  function closeEmoji() {
    if (!emojiPanel || emojiPanel.hidden) return;
    emojiPanel.hidden = true;
    if (emojiBtn) emojiBtn.setAttribute('aria-expanded', 'false');
  }
  if (emojiBtn && emojiPanel) {
    emojiBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (!emojiPanel.hidden) { closeEmoji(); return; }
      buildEmoji();
      emojiPanel.hidden = false;
      emojiBtn.setAttribute('aria-expanded', 'true');
    });
    doc.addEventListener('click', function (e) {
      if (!emojiPanel.hidden && !emojiPanel.contains(e.target) && e.target !== emojiBtn && !emojiBtn.contains(e.target)) closeEmoji();
    });
  }

  /* ── 9. Glisser-déposer et coller ───────────────────────────────────── */
  var chat = list.closest('.sp-chat');
  var dragDepth = 0;
  function hasFiles(e) { var t = e.dataTransfer && e.dataTransfer.types; return !!t && Array.prototype.indexOf.call(t, 'Files') !== -1; }
  function showDrop(on) { if (dropZone) { dropZone.hidden = !on; dropZone.setAttribute('aria-hidden', on ? 'false' : 'true'); } }
  if (chat && dropZone) {
    chat.addEventListener('dragenter', function (e) { if (!hasFiles(e)) return; e.preventDefault(); dragDepth++; showDrop(true); });
    chat.addEventListener('dragover', function (e) { if (!hasFiles(e)) return; e.preventDefault(); if (e.dataTransfer) e.dataTransfer.dropEffect = 'copy'; });
    chat.addEventListener('dragleave', function (e) { if (!hasFiles(e)) return; dragDepth = Math.max(0, dragDepth - 1); if (!dragDepth) showDrop(false); });
    chat.addEventListener('drop', function (e) {
      if (!hasFiles(e)) return;
      e.preventDefault(); dragDepth = 0; showDrop(false);
      addFiles(e.dataTransfer.files);
      input.focus({ preventScroll: true });
    });
  }
  input.addEventListener('paste', function (e) {   // capture d'écran / image copiée : ajoutée au plateau
    var files = e.clipboardData && e.clipboardData.files;
    if (files && files.length) { e.preventDefault(); addFiles(files); }
  });

  /* ── 10. Visionneuse d'images ───────────────────────────────────────── */
  var lb = null, lbItems = [], lbIndex = 0, lbOpener = null;
  function buildLightbox() {
    lb = el('div', 'sp-lb'); lb.hidden = true;
    lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true'); lb.setAttribute('aria-label', 'Visionneuse de photos');
    var top = el('div', 'sp-lb-top');
    var name = el('div', 'sp-lb-name');
    var dl = el('a', 'sp-lb-btn'); dl.title = 'Télécharger'; dl.setAttribute('aria-label', 'Télécharger'); dl.appendChild(svg(ICON_DL));
    var close = el('button', 'sp-lb-btn'); close.type = 'button'; close.title = 'Fermer'; close.setAttribute('aria-label', 'Fermer'); close.appendChild(svg('<path d="M6 6l12 12M18 6L6 18"/>'));
    top.appendChild(name); top.appendChild(dl); top.appendChild(close);
    var stage = el('div', 'sp-lb-stage');
    var img = doc.createElement('img'); img.alt = '';
    var prev = el('button', 'sp-lb-btn sp-lb-nav sp-lb-nav--prev'); prev.type = 'button'; prev.setAttribute('aria-label', 'Photo précédente'); prev.appendChild(svg('<path d="M15 18l-6-6 6-6"/>'));
    var next = el('button', 'sp-lb-btn sp-lb-nav sp-lb-nav--next'); next.type = 'button'; next.setAttribute('aria-label', 'Photo suivante'); next.appendChild(svg('<path d="M9 18l6-6-6-6"/>'));
    stage.appendChild(img); stage.appendChild(prev); stage.appendChild(next);
    lb.appendChild(top); lb.appendChild(stage);
    doc.body.appendChild(lb);
    lb._r = { name: name, dl: dl, close: close, img: img, prev: prev, next: next, stage: stage };
    close.addEventListener('click', closeLightbox);
    prev.addEventListener('click', function () { showLightbox(lbIndex - 1); });
    next.addEventListener('click', function () { showLightbox(lbIndex + 1); });
    stage.addEventListener('click', function (e) { if (e.target === stage) closeLightbox(); });
    var x0 = null;
    lb.addEventListener('touchstart', function (e) { x0 = e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (x0 == null || !e.changedTouches.length) return;
      var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 50) showLightbox(lbIndex + (dx < 0 ? 1 : -1));
    }, { passive: true });
  }
  function showLightbox(i) {
    if (!lbItems.length) return;
    lbIndex = (i + lbItems.length) % lbItems.length;
    var it = lbItems[lbIndex], r = lb._r;
    r.img.src = it.full; r.img.alt = it.name;
    r.name.textContent = it.name;
    if (lbItems.length > 1) r.name.appendChild(el('i', '', (lbIndex + 1) + ' / ' + lbItems.length));
    r.dl.href = it.full; r.dl.setAttribute('download', it.name);
    r.prev.hidden = r.next.hidden = lbItems.length < 2;
  }
  function openLightbox(btn) {
    var start = 0;
    lbItems = [];
    Array.prototype.forEach.call(list.querySelectorAll('.sp-ph'), function (b) {
      var full = b.getAttribute('data-full');
      if (!full) return;
      if (b === btn) start = lbItems.length;
      lbItems.push({ full: full, name: b.getAttribute('data-name') || 'image' });
    });
    if (!lbItems.length) return;
    if (!lb) buildLightbox();
    lbOpener = btn;
    lb.hidden = false; doc.body.style.overflow = 'hidden';
    showLightbox(start);
    lb._r.close.focus();
  }
  function closeLightbox() {
    if (!lb || lb.hidden) return;
    lb.hidden = true; lb._r.img.removeAttribute('src');
    doc.body.style.overflow = '';
    if (lbOpener && lbOpener.focus) lbOpener.focus({ preventScroll: true });
  }
  doc.addEventListener('keydown', function (e) {
    if (lb && !lb.hidden) {
      if (e.key === 'Escape') closeLightbox();
      else if (e.key === 'ArrowLeft') showLightbox(lbIndex - 1);
      else if (e.key === 'ArrowRight') showLightbox(lbIndex + 1);
      return;
    }
    if (e.key === 'Escape') closeEmoji();
  });

  /* ── 11. Aide : panneau plein écran sur téléphone ────────────────────── */
  var aside = $('spAside');
  window.openMobileFaq = function () { if (aside) { aside.classList.add('is-open'); doc.body.style.overflow = 'hidden'; } };
  window.closeMobileFaq = function () { if (aside) { aside.classList.remove('is-open'); doc.body.style.overflow = ''; } };
  doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') window.closeMobileFaq(); });
  if (window.matchMedia) {
    var mq = window.matchMedia('(min-width: 1025px)');
    var closeAside = function (ev) { if (ev.matches) window.closeMobileFaq(); };
    if (mq.addEventListener) mq.addEventListener('change', closeAside);
  }

  /* ── 12. Clavier mobile : hauteur réellement visible ─────────────────── */
  var vv = window.visualViewport;
  function syncVh() {
    doc.documentElement.style.setProperty('--sp-vh', (vv ? vv.height : window.innerHeight) + 'px');
    if (doc.documentElement.classList.contains('phs-typing')) scrollToBottom(false);
  }
  if (vv) { vv.addEventListener('resize', syncVh); }
  window.addEventListener('orientationchange', syncVh);
  syncVh();
  window.addEventListener('pagehide', function () { blobs.forEach(function (u) { try { URL.revokeObjectURL(u); } catch (e) { /* déjà libérée */ } }); });

  /* ── Démarrage ──────────────────────────────────────────────────────── */
  (C.messages || []).forEach(function (m) { appendRow(buildRow(m, {})); });
  layout();
  autosize();
  renderTray();
  list.classList.add('is-ready');
  scrollToBottom(false);
  updateDown();
})();
