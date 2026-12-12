/*
 * Conversation « Support » (public/js/user-support.js) : affichage des messages (texte, images, fichiers, emoji), plateau de fichiers,
 * 👍 ⇄ envoi, Entrée / Maj+Entrée, envoi par XHR (progression), échec + « Réessayer », sécurité des adresses et du texte.
 *
 *   NODE_PATH=/tmp/jt/node_modules node tests/cv-studio/js/support-chat.test.cjs
 * (jsdom 24 ; XMLHttpRequest est remplacé par une doublure qui enregistre les requêtes — aucun réseau.)
 */
const { JSDOM } = require('jsdom'); const fs = require('fs'); const path = require('path');
let ok = 0, ko = 0; const t = (n, c) => { c ? ok++ : (ko++, console.log('ÉCHEC:', n)); };
const sleep = ms => new Promise(r => setTimeout(r, ms));

const html = `<!DOCTYPE html><html><head><meta name="csrf-token" content="tok123"></head><body>
<div class="sp-chat">
  <div class="sp-stage">
    <div id="chatMessages" class="sp-msgs"><div id="chatEmpty" class="sp-empty"></div></div>
    <button id="spDown" class="sp-down"><i hidden>0</i></button>
    <div id="spDrop" class="sp-drop" hidden></div>
  </div>
  <div id="spFlash" class="sp-flash"><span id="spFlashText"></span></div>
  <form id="spComposer" class="sp-composer">
    <div id="spTray" class="sp-tray" hidden></div>
    <button type="button" id="spAttach"></button><button type="button" id="spPhoto"></button>
    <textarea id="messageInput" maxlength="2000"></textarea>
    <button type="button" id="spEmojiBtn" aria-expanded="false"></button>
    <button type="button" id="sendBtn" data-mode="like"></button>
    <div id="spCount"></div><div id="spEmoji" hidden></div>
    <input type="file" id="spFileAny" multiple hidden><input type="file" id="spFileImg" multiple hidden>
  </form>
</div><aside id="spAside"></aside></body></html>`;

const dom = new JSDOM(html, { runScripts: 'outside-only', pretendToBeVisual: true, url: 'http://localhost/utilisateur/support' });
const w = dom.window, d = w.document;
const now = new Date(); const ts = (min) => new Date(now.getTime() - min * 60000).toISOString().slice(0, 19).replace('T', ' ');
w.PH_SUPPORT = {
  base: '', lastId: 5,
  files: { max: 5, maxBytes: 10 * 1024 * 1024, imageExt: ['jpg', 'jpeg', 'png', 'gif', 'webp'], docExt: ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt'] },
  user: { avatar: '', initials: 'MI', prenom: 'Malick' }, admin: { name: 'Équipe Support', avatar: '', initials: 'ÉS', email: '' },
  messages: [
    { id: 1, sender: 'user', message: 'Bonjour https://exemple.com/aide, merci.\nLigne 2 <b>gras</b>', created_at: ts(50), attachments: [] },
    { id: 2, sender: 'user', message: 'javascript:alert(1)', created_at: ts(49), attachments: [] },
    { id: 3, sender: 'admin', message: '😊', created_at: ts(40), attachments: [] },
    { id: 4, sender: 'user', message: 'Voici', created_at: ts(30), attachments: [
      { name: 'a.png', size: 1000, mime: 'image/png', image: true, url: '/utilisateur/support/fichier/4/0' },
      { name: 'b.png', size: 1000, mime: 'image/png', image: true, url: '/utilisateur/support/fichier/4/1' },
      { name: 'c.png', size: 1000, mime: 'image/png', image: true, url: '/utilisateur/support/fichier/4/2' },
      { name: 'evil.png', size: 10, mime: 'image/png', image: true, url: 'javascript:alert(1)' },
      { name: 'facture.pdf', size: 523000, mime: 'application/pdf', image: false, url: '/utilisateur/support/fichier/4/4' }] },
    { id: 5, sender: 'user', message: '👍', created_at: ts(20), attachments: [] },
  ],
};
// Doublures : XHR (requêtes enregistrées), URL.createObjectURL.
const reqs = [];
w.XMLHttpRequest = function () {
  const x = { headers: {}, upload: {}, status: 0, responseText: '' };
  x.open = (m, u) => { x.method = m; x.url = u; };
  x.setRequestHeader = (k, v) => { x.headers[k] = v; };
  x.send = body => { x.body = body; reqs.push(x); };
  return x;
};
w.URL.createObjectURL = f => 'blob:http://localhost/' + encodeURIComponent(f.name);
w.URL.revokeObjectURL = () => {};
w.fetch = () => Promise.resolve({ ok: true, json: () => Promise.resolve({ messages: [] }) });
w.HTMLElement.prototype.scrollTo = function () {};
w.eval(fs.readFileSync(path.join(__dirname, '../../../public/js/user-support.js'), 'utf8'));

const $ = s => d.querySelector(s), $$ = s => Array.from(d.querySelectorAll(s));
const input = $('#messageInput'), send = $('#sendBtn');
const type = v => { input.value = v; input.dispatchEvent(new w.Event('input', { bubbles: true })); };
const key = (k, opt = {}) => { const e = new w.KeyboardEvent('keydown', Object.assign({ key: k, bubbles: true, cancelable: true }, opt)); input.dispatchEvent(e); return e; };
const file = (name, size, type = '') => { const f = new w.File(['x'], name, { type }); Object.defineProperty(f, 'size', { value: size }); return f; };
const pick = (id, files) => { const el = $(id); Object.defineProperty(el, 'files', { value: files, configurable: true }); el.dispatchEvent(new w.Event('change')); };
const respond = (x, status, obj) => { x.status = status; x.responseText = typeof obj === 'string' ? obj : JSON.stringify(obj); x.onload(); };

(async () => {
  // ── Affichage initial
  const rows = $$('.sp-row');
  t('5 messages dessinés depuis PH_SUPPORT', rows.length === 5);
  t('zone prête (visible)', $('#chatMessages').classList.contains('is-ready'));
  t('état vide masqué quand il y a des messages', $('#chatEmpty').style.display === 'none');
  t('lien http(s) devenu <a> sûr', (() => { const a = rows[0].querySelector('.sp-bubble a'); return !!a && a.href === 'https://exemple.com/aide' && /noopener/.test(a.rel) && a.target === '_blank'; })());
  t('retour à la ligne conservé (<br>)', rows[0].querySelectorAll('.sp-bubble br').length === 1);
  t('HTML reçu affiché comme texte (jamais interprété)', !rows[0].querySelector('.sp-bubble b') && /<b>gras<\/b>/.test(rows[0].querySelector('.sp-bubble').textContent));
  t('« javascript: » reste du texte', !rows[1].querySelector('a') && rows[1].querySelector('.sp-bubble').textContent === 'javascript:alert(1)');
  t('emoji seul : grand, sans bulle (classe)', rows[2].classList.contains('is-emoji'));
  t('👍 reçu : classe like', rows[4].classList.contains('is-like'));
  t('messages groupés par expéditeur (is-first / is-last)', rows[0].classList.contains('is-first') && !rows[0].classList.contains('is-last') && rows[1].classList.contains('is-last'));
  t('séparateur de jour', $$('.sp-day').length >= 1);
  const media = rows[3].querySelector('.sp-media');
  t('3 images sûres → grille « n3 »', !!media && media.classList.contains('sp-media--n3') && media.querySelectorAll('.sp-ph').length === 3);
  t('adresse sûre : image affichée', media.querySelector('img').getAttribute('src') === '/utilisateur/support/fichier/4/0');
  t('image à adresse javascript: → jamais chargée, affichée comme fichier', !$$('img').some(i => /javascript/.test(i.getAttribute('src') || '')) && rows[3].querySelectorAll('.sp-file').length === 2);
  const pdf = Array.from(rows[3].querySelectorAll('.sp-file')).find(f => /facture/.test(f.textContent));
  t('carte fichier : nom, taille, extension, téléchargement', !!pdf && /511 Ko/.test(pdf.textContent) && /PDF/i.test(pdf.querySelector('.sp-file-ic').textContent) && pdf.getAttribute('download') === 'facture.pdf');

  // ── 👍 ⇄ envoi
  t('champ vide : mode « like »', send.dataset.mode === 'like');
  type('Bonjour'); t('texte saisi : mode « send »', send.dataset.mode === 'send');
  type('   '); t('espaces seuls : mode « like »', send.dataset.mode === 'like');
  type('');

  // ── Plateau de fichiers
  pick('#spFileAny', [file('capture.png', 2048, 'image/png'), file('rapport.pdf', 4096, 'application/pdf'), file('virus.exe', 100), file('gros.pdf', 11 * 1024 * 1024)]);
  t('2 fichiers acceptés dans le plateau, 2 refusés', $$('#spTray .sp-chipf').length === 2);
  t('plateau visible', $('#spTray').hidden === false);
  t('image : vignette (aperçu local blob:)', /^blob:/.test($('#spTray .sp-chipf--img img').getAttribute('src')));
  t('document : carte avec nom', /rapport\.pdf/.test($('#spTray .sp-chipf--doc').textContent));
  t('refus expliqué à l\'utilisateur', $('#spFlash').classList.contains('is-show') && /virus\.exe|trop lourd/.test($('#spFlashText').textContent));
  t('fichier choisi, champ vide : mode « send »', send.dataset.mode === 'send');
  pick('#spFileImg', [file('b.png', 10, 'image/png'), file('c.png', 10, 'image/png'), file('d.png', 10, 'image/png'), file('e.png', 10, 'image/png')]);
  t('6e fichier refusé (5 au maximum)', $$('#spTray .sp-chipf').length === 5 && /5 fichiers au maximum/.test($('#spFlashText').textContent));
  $('#spTray .sp-chipf-x').click();
  t('retrait d\'un fichier (×)', $$('#spTray .sp-chipf').length === 4);
  while ($('#spTray .sp-chipf-x')) $('#spTray .sp-chipf-x').click();   // le plateau est redessiné après chaque retrait
  t('plateau vide → masqué, mode « like »', $('#spTray').hidden === true && send.dataset.mode === 'like');

  // ── Emoji
  type('Salut '); input.setSelectionRange(6, 6);
  $('#spEmojiBtn').click();
  t('sélecteur d\'emoji ouvert', $('#spEmoji').hidden === false && $$('#spEmoji .sp-emoji-grid button').length >= 24 && $('#spEmojiBtn').getAttribute('aria-expanded') === 'true');
  $('#spEmoji .sp-emoji-grid button').click();
  t('emoji inséré à la position du curseur', input.value === 'Salut 😀');
  $('#spEmojiBtn').click(); t('sélecteur refermé', $('#spEmoji').hidden === true);
  type('');

  // ── Envoi : fichiers + texte (XHR)
  pick('#spFileImg', [file('photo.png', 5000, 'image/png')]);
  type('Voici la capture');
  const before = $$('.sp-row').length;
  key('Enter');                                       // ordinateur : Entrée envoie
  const x1 = reqs[reqs.length - 1];
  t('Entrée envoie', !!x1 && x1.method === 'POST' && /\/api\/utilisateur\/support\/send$/.test(x1.url));
  t('jeton CSRF et en-tête Ajax envoyés', x1.headers['X-CSRF-TOKEN'] === 'tok123' && x1.headers['X-Requested-With'] === 'XMLHttpRequest');
  t('corps multipart : texte + fichier', x1.body.get('message') === 'Voici la capture' && x1.body.getAll('files[]').length === 1 && x1.body.getAll('files[]')[0].name === 'photo.png');
  const pending = $$('.sp-row')[before];
  t('message affiché tout de suite (en attente, envoi en cours)', !!pending && pending.classList.contains('is-pending') && pending.classList.contains('is-uploading'));
  t('champ et plateau vidés', input.value === '' && $('#spTray').hidden === true);
  x1.upload.onprogress({ lengthComputable: true, loaded: 40, total: 100 });
  t('progression réelle affichée (40 %)', pending.querySelector('.sp-prog > span').style.width === '40%');
  respond(x1, 200, { success: true, message: { id: 9, sender: 'user', message: 'Voici la capture', created_at: ts(0), attachments: [{ name: 'photo.png', size: 5000, mime: 'image/png', image: true, url: '/utilisateur/support/fichier/9/0' }] } });
  const real = $('.sp-row[data-id="9"]');
  t('réponse du serveur : message confirmé (plus en attente)', !!real && !real.classList.contains('is-pending') && !$('.sp-row.is-pending'));
  t('aperçu local conservé, adresse serveur pour la visionneuse', real.querySelector('.sp-ph img').getAttribute('src').startsWith('blob:') && real.querySelector('.sp-ph').getAttribute('data-full') === '/utilisateur/support/fichier/9/0');

  // ── Maj+Entrée = nouvelle ligne ; 👍
  type('ligne 1'); const nl = key('Enter', { shiftKey: true });
  t('Maj+Entrée : pas d\'envoi (nouvelle ligne)', nl.defaultPrevented === false && reqs.length === 1);
  type('');
  send.click();
  const x2 = reqs[reqs.length - 1];
  t('champ vide : le bouton envoie 👍', reqs.length === 2 && x2.body.get('message') === '👍' && x2.body.getAll('files[]').length === 0);
  respond(x2, 200, { success: true, message: { id: 10, sender: 'user', message: '👍', created_at: ts(0), attachments: [] } });
  t('👍 envoyé : affiché en grand', $('.sp-row[data-id="10"]').classList.contains('is-like'));

  // ── Échec, puis « Réessayer »
  type('Message important'); send.click();
  const x3 = reqs[reqs.length - 1];
  respond(x3, 200, { success: false, error: 'Trop de messages. Veuillez patienter une minute.' });
  const failed = $('.sp-row.is-failed');
  t('échec : message conservé, erreur claire dans la conversation', !!failed && /Trop de messages/.test(failed.querySelector('.sp-fail-tx').textContent));
  failed.querySelector('[data-act="retry"]').click();
  const x4 = reqs[reqs.length - 1];
  t('« Réessayer » renvoie le même message', reqs.length === 4 && x4 !== x3 && x4.body.get('message') === 'Message important' && !failed.classList.contains('is-failed'));
  respond(x4, 200, { success: true, message: { id: 11, sender: 'user', message: 'Message important', created_at: ts(0), attachments: [] } });
  t('réessai réussi', !!$('.sp-row[data-id="11"]') && !$('.sp-row.is-failed'));
  type('Autre'); send.click();
  const x5 = reqs[reqs.length - 1]; respond(x5, 419, '<html>Page Expired</html>');
  t('session expirée (419) : message explicite', /session a expiré/.test($('.sp-row.is-failed .sp-fail-tx').textContent));
  $('.sp-row.is-failed [data-act="remove"]').click();
  t('« Supprimer » retire le message en échec', !$('.sp-row.is-failed'));
  type('Dernier'); send.click();
  const x6 = reqs[reqs.length - 1]; x6.onerror();
  t('coupure réseau : message explicite', /réseau/i.test($('.sp-row.is-failed .sp-fail-tx').textContent));

  // ── Réception en direct (mêmes règles d'affichage)
  w.fetch = () => Promise.resolve({ ok: true, json: () => Promise.resolve({ messages: [{ id: 20, sender: 'admin', message: 'Bien reçu <i>merci</i>', created_at: ts(0), attachments: [{ name: 'guide.pdf', size: 2048, mime: 'application/pdf', image: false, url: '/utilisateur/support/fichier/20/0' }] }] }) });
  d.dispatchEvent(new w.Event('visibilitychange')); await sleep(60);
  const live = $('.sp-row[data-id="20"]');
  t('message reçu en direct (texte + fichier)', !!live && /Bien reçu/.test(live.textContent) && !live.querySelector('.sp-bubble i') && !!live.querySelector('a.sp-file'));

  console.log(ok + ' réussis, ' + ko + ' échoués'); process.exit(ko ? 1 : 0);
})();
