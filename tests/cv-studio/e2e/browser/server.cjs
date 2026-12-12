// Banc d'essai : sert public/ du projet + une page « éditeur » minimale + l'aperçu RÉEL (modèles PHP) via render_cfg.php
// Usage : node tests/cv-studio/e2e/browser/server.cjs   (port 8791)
const http = require('http'), fs = require('fs'), path = require('path'), { spawnSync } = require('child_process');
const ROOT = path.resolve(__dirname, '../../../..'), PUB = path.join(ROOT, 'public');
const TYPES = { '.js': 'text/javascript', '.css': 'text/css', '.html': 'text/html', '.png': 'image/png', '.jpg': 'image/jpeg', '.svg': 'image/svg+xml', '.woff2': 'font/woff2' };
http.createServer((req, res) => {
  const u = new URL(req.url, 'http://x');
  if (req.method === 'POST' && u.pathname === '/api/utilisateur/cv/preview') {
    let body = ''; req.on('data', c => body += c); req.on('end', () => {
      let cfg = null, over = null; try { const j = JSON.parse(body); cfg = j.section_config; over = j; } catch (e) {}
      const tpl = u.searchParams.get('tpl') || 'cvclassique';
      const r = spawnSync('php', ['tests/cv-studio/e2e/render_cfg.php', tpl, JSON.stringify(cfg || null), 'studio', JSON.stringify(over || null)], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
      res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); res.end(r.status === 0 ? r.stdout : r.stderr);
    }); return;
  }
  // Simulation de l'API d'extraction IA (la vraie nécessite une clé et une base) : mémorise la dernière requête reçue
  if (req.method === 'POST' && u.pathname === '/api/ai/extract') {
    const chunks = []; req.on('data', c => chunks.push(c)); req.on('end', () => {
      const raw = Buffer.concat(chunks);
      globalThis.__lastExtract = { type: req.headers['content-type'] || '', csrf: req.headers['x-csrf-token'] || '', size: raw.length, text: raw.toString('latin1') };
      const ko = /MODE_ERREUR/.test(globalThis.__lastExtract.text);
      const slow = /MODE_LENT/.test(globalThis.__lastExtract.text);
      const pm = /name="progress_id"\r\n\r\n([A-Za-z0-9_-]+)/.exec(globalThis.__lastExtract.text);
      globalThis.__progress = globalThis.__progress || {}; if (pm) { globalThis.__progress[pm[1]] = Date.now(); }
      globalThis.__lastExtract.progressId = pm ? pm[1] : '';
      setTimeout(() => { res.writeHead(200, { 'Content-Type': 'application/json' });
        res.end(JSON.stringify(ko ? { success: false, error: 'Quota IA dépassé.' } : { success: true, data: { nom: 'Importé', prenom: 'Awa', titre: 'Développeuse', email: 'awa@example.com' }, form_type: 'cv' })); }, slow ? 6000 : 150);
    }); return;
  }
  // Simulation de la progression côté serveur (même forme que User\AiProgressController) : l'étape dépend du temps écoulé depuis l'envoi
  if (req.method === 'GET' && u.pathname === '/api/ai/extract/progress') {
    const t = (globalThis.__progress || {})[u.searchParams.get('id') || ''];
    globalThis.__progressHits = (globalThis.__progressHits || 0) + 1;
    const el = t ? Date.now() - t : -1;
    const st = el < 0 ? { stage: '', pct: 0, label: '' } : el < 1200 ? { stage: 'reading', pct: 36, label: 'Lecture du document 1 sur 2 : cv.pdf' } : el < 2600 ? { stage: 'analysing', pct: 48, label: 'Analyse de votre CV par l’IA…' } : { stage: 'analysing', pct: 60, label: 'Analyse de votre CV par l’IA… (nouvel essai 2 sur 5)' };
    res.writeHead(200, { 'Content-Type': 'application/json' }); return res.end(JSON.stringify(st));
  }
  // Options que le serveur donne à CV Studio (polices, tailles, espacements, palettes…) : la barre d'outils réelle en a besoin
  if (u.pathname === '/__boot_options') {
    const r = spawnSync('php', ['tests/cv-studio/e2e/boot_options.php'], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'application/json; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : '{}');
  }
  // Balisage RÉEL de la barre du haut et de la barre d'outils de l'éditeur (extrait de cv-editor.php) : mode page.html ?mob=1
  if (u.pathname === '/__editor_chrome') {
    const r = spawnSync('php', ['tests/cv-studio/e2e/editor_chrome.php'], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'application/json; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : '{}');
  }
  // VRAI éditeur de CV (resources/views/user/cv-editor.php) sans base de données : tests/cv-studio/e2e/render_editor_real.php
  if (u.pathname === '/__editor_real') {
    const r = spawnSync('php', ['tests/cv-studio/e2e/render_editor_real.php'], { cwd: ROOT, encoding: 'utf8', maxBuffer: 40 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : r.stderr);
  }
  // Page publique d'un CV (resources/views/cv/public.php) sans base de données : tests/cv-studio/e2e/render_cvpublic.php. ?s=visiteur|proprietaire-impaye|visiteur-impaye
  if (u.pathname === '/__cvpublic') {
    const r = spawnSync('php', ['tests/cv-studio/e2e/render_cvpublic.php', u.searchParams.get('s') || 'visiteur'], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : r.stderr);
  }
  // Page « Mes CV » : rend le VRAI composant de la liste + la VRAIE fenêtre « Partager » (tests/cv-studio/e2e/render_cvlist.php). ?s=normal|vide|limite|editeur
  if (u.pathname === '/__cvlist') {
    globalThis.__collabs = [{ id: 11, fullname: 'Kofi Mensah', email: 'kofi@example.com', access_level: 'view', avatar_url: '' }, { id: 12, fullname: '', email: 'ama.longue.adresse.de.test@exemple-entreprise.org', access_level: 'edit', avatar_url: '' }];
    globalThis.__cvApi = { renames: [], dups: 0 };
    const r = spawnSync('php', ['tests/cv-studio/e2e/render_cvlist.php', u.searchParams.get('s') || 'normal'], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : r.stderr);
  }
  // Bandeau « Votre CV est publié ! » : rend le VRAI composant partials/cv-published-banner.php (tests/cv-studio/e2e/render_pubbanner.php). ?s=normal|long|xss&m=liste|editeur
  if (u.pathname === '/__pubbanner') {
    const r = spawnSync('php', ['tests/cv-studio/e2e/render_pubbanner.php', u.searchParams.get('s') || 'normal', u.searchParams.get('m') || 'liste'], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : r.stderr);
  }
  // Menu réel (barre latérale + barre du bas du téléphone) : toute adresse /utilisateur/<page> rend le VRAI composant sidebar.php avec l'onglet actif
  // correspondant (tests/cv-studio/e2e/render_sidebar.php) ; les liens du menu mènent donc à d'autres pages du banc. ?unread=3 &o=fab,nobar
  if (/^\/utilisateur\/[a-z-]+\/?$/.test(u.pathname)) {   // pages du menu seulement (pas /utilisateur/lettres/1/preview, servi plus bas)
    const r = spawnSync('php', ['tests/cv-studio/e2e/render_sidebar.php', u.pathname, u.searchParams.get('unread') || '0', u.searchParams.get('o') || ''], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : r.stderr);
  }
  // Page « Mes lettres » : rend le VRAI composant de la liste (tests/cv-studio/e2e/render_letterlist.php). ?s=normal|vide|limite|xss  &auto=1 (fenêtre de création ouverte)
  if (u.pathname === '/__letterlist') {
    globalThis.__collabs = [{ id: 11, fullname: 'Kofi Mensah', email: 'kofi@example.com', access_level: 'view', avatar_url: '' }];
    globalThis.__lt = { calls: [] };
    const r = spawnSync('php', ['tests/cv-studio/e2e/render_letterlist.php', u.searchParams.get('s') || 'normal', u.searchParams.get('auto') ? 'auto' : ''], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : r.stderr);
  }
  // Éditeur de lettre : rend le VRAI composant (tests/cv-studio/e2e/render_letter_editor.php). ?s=normal|vide|lecture|edition|xss|long
  if (u.pathname === '/__lettereditor') {
    globalThis.__collabs = [{ id: 11, fullname: 'Kofi Mensah', email: 'kofi@example.com', access_level: 'view', avatar_url: '' }];
    globalThis.__lt = { calls: [] };
    const r = spawnSync('php', ['tests/cv-studio/e2e/render_letter_editor.php', u.searchParams.get('s') || 'normal', u.searchParams.get('real') ? 'real' : ''], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : r.stderr);
  }
  if (u.pathname === '/__photofail') { globalThis.__photoFail = u.searchParams.get('m') || ''; res.writeHead(200); return res.end('ok'); }
  if (u.pathname === '/__ltapi') { res.writeHead(200, { 'Content-Type': 'application/json' }); return res.end(JSON.stringify(globalThis.__lt || { calls: [] })); }
  // Aperçu d'une lettre : le VRAI rendu (lettre d'exemple). ?tpl=chrono &s=complet|vide|long|xss &mode=preview|thumb &design={"lh":1.8}
  // Adresses servies : /utilisateur/lettres/<id>/(preview|print) et /utilisateur/lettres/modele/<clé> (vignettes du sélecteur de modèle).
  const mLt = /^\/utilisateur\/lettres\/(?:(\d+)\/(?:preview|print)|modele\/([a-z]+))$/.exec(u.pathname);
  if (mLt) {
    const q = u.searchParams, BYID = { 1: 'classique', 2: 'moderne', 3: 'elegant', 4: 'minimal', 5: 'bandeau', 8: 'chrono', 9: 'luxe' };
    const tpl = mLt[2] || q.get('tpl') || BYID[mLt[1]] || 'chrono';
    const mode = q.get('thumb') ? 'thumb' : (q.get('mode') || (mLt[2] ? 'thumb' : ''));
    const r = spawnSync('php', ['tests/cv-studio/e2e/render_letter.php', tpl, q.get('s') || 'complet', q.get('lang') || 'fr', mode, q.get('design') || '{}'], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : r.stderr);
  }
  // Simulation de l'API des lettres (même forme que User\LetterApiController). Le NOM envoyé pilote le scénario : ERREUR → refus avec message.
  if (u.pathname.indexOf('/api/utilisateur/lettres/') === 0) {
    const chunks = []; req.on('data', c => chunks.push(c)); req.on('end', () => {
      let b = {}; try { b = JSON.parse(Buffer.concat(chunks).toString('utf8') || '{}'); } catch (e) {}
      const J = { 'Content-Type': 'application/json' }, out = (o, code) => { res.writeHead(code || 200, J); res.end(JSON.stringify(o)); };
      globalThis.__lt = globalThis.__lt || { calls: [] };
      globalThis.__lt.calls.push({ method: req.method, path: u.pathname, q: u.search, body: b });
      // — API de l'ÉDITEUR (mêmes formes que User\LetterApiController). Des mots-clés dans le contenu pilotent les scénarios d'échec.
      const txt = JSON.stringify(b);
      if (req.method === 'POST' && u.pathname === '/api/utilisateur/lettres/preview') {
        if (/PREVIEW_ERREUR/.test(txt)) { res.writeHead(500, { 'Content-Type': 'text/plain' }); return res.end('Erreur'); }
        const r = spawnSync('php', ['tests/cv-studio/e2e/render_letter_post.php'], { cwd: ROOT, input: txt, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
        const send = () => { res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' }); res.end(r.status === 0 ? r.stdout : r.stderr); };
        return /PREVIEW_LENT/.test(txt) ? setTimeout(send, 900) : send();
      }
      if (req.method === 'POST' && /^\/api\/utilisateur\/lettres\/\d+\/save$/.test(u.pathname)) {
        globalThis.__lt.saves = (globalThis.__lt.saves || 0) + 1;
        if (/SAVE_419/.test(txt)) { res.writeHead(419, { 'Content-Type': 'text/html' }); return res.end('<html>Page Expired</html>'); }
        if (/SAVE_ERREUR/.test(txt) && !globalThis.__lt.saveOk) return out({ success: false, message: 'Cette lettre est en lecture seule pour vous.' }, 403);
        const done = () => out({ success: true, updated_at: new Date().toISOString() });
        return /SAVE_LENT/.test(txt) ? setTimeout(done, 700) : done();
      }
      // Photo de la lettre : réponse du vrai contrôleur (chemin « uploads/cv/{id}/… ») ; ?photofail=1 sur /__ltapi n'est pas utilisé : un nom de fichier « ECHEC » est impossible côté client, on pilote par un drapeau global.
      if (req.method === 'POST' && u.pathname === '/api/utilisateur/lettres/photo') {
        globalThis.__lt.photoN = (globalThis.__lt.photoN || 0) + 1;
        if (globalThis.__photoFail === 'refus') return out({ success: false, message: 'Image non valide : choisissez une photo JPG, PNG ou WebP.' }, 422);
        if (globalThis.__photoFail === '413') { res.writeHead(413, { 'Content-Type': 'application/json' }); return res.end(JSON.stringify({ success: false, message: 'Requête trop volumineuse.' })); }
        return out({ success: true, path: 'uploads/cv/5/photo_lettre_t' + globalThis.__lt.photoN + '.jpg' });
      }
      if (req.method === 'POST' && u.pathname === '/api/utilisateur/lettres/ai/generate') {
        const poste = String((b.content && b.content.ctx && b.content.ctx.poste) || '');
        if (poste === 'IA_422') return out({ success: false, error: "Indiquez d'abord le poste visé, ou choisissez un CV." }, 422);
        if (poste === 'IA_ERREUR') return out({ success: false, error: "L'assistant n'a pas pu rédiger la lettre. Réessayez dans un instant." }, 502);
        if (poste === 'IA_LIMITE') { res.writeHead(429, { 'Content-Type': 'text/html' }); return res.end('Too Many Requests'); }
        const tone = b.tone || 'professionnel', lang = b.langue || 'fr';
        const long = poste === 'IA_LONG' ? ' ' + 'Phrase longue.'.repeat(420) : '';
        return setTimeout(() => out({ success: true, options: ['Madame, Monsieur,\n\nOption A (' + tone + ', ' + lang + ') pour le poste de ' + poste + '.' + long + '\n\nCordialement.', '<b>Option B</b> hostile <script>window.__xss=11</script>\n\nDeuxième proposition.'] }), 250);
      }
      if (req.method === 'GET' && /^\/api\/utilisateur\/lettres\/cv\/\d+$/.test(u.pathname)) {
        const id = parseInt(u.pathname.split('/').pop(), 10), lang = u.searchParams.get('langue') || 'fr';
        if (id === 99) return out({ success: false, message: 'CV introuvable : choisissez un de vos CV.' }, 404);
        const T = { fr: ['Candidature au poste de ', 'CV'], en: ['Application for the position of ', 'Résumé'] }[lang] || ['Candidature au poste de ', 'CV'];
        const poste = id === 32 ? 'Comptable' : 'Développeuse web';
        return out({ success: true, profil: { prenom: 'Awa', nom: id === 32 ? 'Koné (Comptable)' : 'Koné', email: 'awa.cv@exemple.com', telephone: '+229 96 11 22 33', adresse: '5 rue du Port', cp: '', ville: 'Porto-Novo', photo: id === 32 ? '' : 'uploads/photos/awa.jpg', poste, objet: T[0] + poste, pj: T[1] } });
      }
      if (req.method === 'GET' && /^\/api\/utilisateur\/lettres\/offres\/\d+$/.test(u.pathname)) {
        const id = parseInt(u.pathname.split('/').pop(), 10);
        if (id === 999) return out({ success: false, message: "Offre introuvable : elle n'est peut-être plus publiée." }, 404);
        const o = { 501: ['Développeur web', 'Banque Atlantique', 'Cotonou', 'Nous recherchons un développeur PHP.'], 502: ['Comptable senior', 'MTN Bénin', 'Cotonou', 'Tenue de la comptabilité.'], 503: ['<img src=x onerror=window.__xss=9>', 'Acme', '', '<script>window.__xss=10</script>'] }[id] || ['Offre', 'Société', '', ''];
        return out({ success: true, offre: { titre: o[0], employeur: o[1], lieu: o[2], annonce: o[3] } });
      }
      if (u.pathname === '/api/utilisateur/lettres/offres') {
        const q = (u.searchParams.get('q') || '').toLowerCase();
        const all = [{ id: 501, titre: 'Développeur web', employeur: 'Banque Atlantique', lieu: 'Cotonou' }, { id: 502, titre: 'Comptable senior', employeur: 'MTN Bénin', lieu: 'Cotonou' }, { id: 503, titre: '<img src=x onerror=window.__xss=9>', employeur: 'Acme', lieu: '' }];
        return out({ success: true, offres: all.filter(o => !q || (o.titre + ' ' + o.employeur).toLowerCase().indexOf(q) > -1) });
      }
      if (u.pathname === '/api/utilisateur/lettres/create') {
        if (b.source === 'offre' && b.offre_id === 999) return out({ success: false, message: "Offre introuvable : elle n'est peut-être plus publiée." }, 422);
        return out({ success: true, id: 77, edit_url: '/utilisateur/lettres/77/edit' });
      }
      if (/\/rename$/.test(u.pathname)) { if (b.name === 'ERREUR') return out({ success: false, message: "Vous n'avez pas la permission de renommer cette lettre." }, 403); return out({ success: true, doc_name: b.name || 'Lettre automatique' }); }
      if (/\/duplicate$/.test(u.pathname)) return out({ success: true, id: 78 });
      if (/\/delete$/.test(u.pathname)) { if (/\/4\/delete$/.test(u.pathname)) return out({ success: false, message: 'Lettre introuvable.' }, 404); return out({ success: true }); }
      out({ success: false }, 404);
    }); return;
  }
  if (u.pathname === '/__cvapi') { res.writeHead(200, { 'Content-Type': 'application/json' }); return res.end(JSON.stringify({ api: globalThis.__cvApi || null, collabs: globalThis.__collabs || [] })); }
  // Simulation de l'API des collaborateurs (même forme que User\CollaboratorController) et de renommer / dupliquer un CV
  if (u.pathname.indexOf('/api/utilisateur/collaborateurs/') === 0 || u.pathname === '/api/utilisateur/cv/rename' || u.pathname === '/api/utilisateur/cv/duplicate') {
    const chunks = []; req.on('data', c => chunks.push(c)); req.on('end', () => {
      let b = {}; try { b = JSON.parse(Buffer.concat(chunks).toString('utf8') || '{}'); } catch (e) {}
      const J = { 'Content-Type': 'application/json' }, out = o => { res.writeHead(200, J); res.end(JSON.stringify(o)); };
      globalThis.__collabs = globalThis.__collabs || []; globalThis.__cvApi = globalThis.__cvApi || { renames: [], dups: 0 };
      globalThis.__lastApi = { path: u.pathname, body: b };
      if (u.pathname.endsWith('/list')) return out({ success: true, collaborateurs: globalThis.__collabs });
      if (u.pathname.endsWith('/add')) {
        const added = [], errors = [];
        (b.emails || []).forEach(e => { if (!/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i.test(e)) { errors.push({ email: e, message: 'Adresse e-mail invalide' }); return; } const id = 100 + globalThis.__collabs.length; globalThis.__collabs.push({ id, fullname: '', email: e, access_level: b.access_level, avatar_url: '' }); added.push(e); });
        return out({ success: true, added, errors });
      }
      if (u.pathname.endsWith('/update')) { if (b.id === 99) return out({ success: false, message: 'Mise à jour refusée' }); const c = globalThis.__collabs.find(x => x.id === b.id); if (c) c.access_level = b.access_level; return out({ success: true }); }
      if (u.pathname.endsWith('/remove')) { globalThis.__collabs = globalThis.__collabs.filter(x => x.id !== b.id); return out({ success: true }); }
      if (u.pathname.endsWith('/rename')) { if (b.name === 'ERREUR') return out({ success: false, message: 'Vous n\'avez pas la permission de renommer ce CV.' }); globalThis.__cvApi.renames.push({ id: b.cv_id, name: b.name }); return out({ success: true, doc_name: String(b.name || '').trim() }); }
      if (u.pathname.endsWith('/duplicate')) { globalThis.__cvApi.dups++; return out({ success: true, cv_id: 900 + globalThis.__cvApi.dups, slug: 'copie' }); }
      out({ success: false });
    }); return;
  }
  // Dictionnaire de l'interface (même réponse que CvAiController::ui) : /__ui/ru → JSON du VRAI dictionnaire russe (mode page.html ?i18n=1)
  const mUi = /^\/__ui\/([a-z]{2})$/.exec(u.pathname);
  if (mUi) {
    const r = spawnSync('php', ['tests/cv-studio/e2e/ui_dict.php', mUi[1]], { cwd: ROOT, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
    res.writeHead(r.status === 0 ? 200 : 500, { 'Content-Type': 'application/json; charset=utf-8' }); return res.end(r.status === 0 ? r.stdout : '{"success":false}');
  }
  // Simulation de « Suggestions de l'IA » : le titre du CV pilote le scénario (ERREUR → 502 avec message, CRASH → 500 non JSON, LIMITE → 429)
  if (req.method === 'POST' && u.pathname === '/api/utilisateur/cv/ai/suggest') {
    const chunks = []; req.on('data', c => chunks.push(c)); req.on('end', () => {
      let b = {}; try { b = JSON.parse(Buffer.concat(chunks).toString('utf8')); } catch (e) {}
      globalThis.__lastSuggest = b; globalThis.__suggestCalls = (globalThis.__suggestCalls || 0) + 1;
      const t = (b.cv && b.cv.titre_poste) || '', J = { 'Content-Type': 'application/json' };
      if (t === 'ERREUR') { res.writeHead(502, J); return res.end(JSON.stringify({ success: false, error: "L'assistant IA n'a pas pu répondre. Réessayez dans un instant." })); }
      if (t === 'CRASH') { res.writeHead(500, { 'Content-Type': 'text/html' }); return res.end('<h1>boom</h1>'); }
      if (t === 'LIMITE') { res.writeHead(429, J); return res.end(JSON.stringify({ message: 'Too Many Attempts.' })); }
      const have = ((b.item && b.item.deja) || []).map(x => String(x).toLowerCase());
      const words = ['Gestion de projet', 'Excel', 'Négociation', 'Rigueur'].filter(w => have.indexOf(w.toLowerCase()) < 0);
      const lists = ['competences', 'qualites', 'interets', 'logiciels'];
      const items = lists.indexOf(b.field) >= 0 ? words
        : /description/.test(b.field) ? ['<ul><li>Suivi des livraisons</li><li>Respect des délais</li></ul>', '<ul><li>Gestion d\'équipe</li></ul>', '<ul><li>Reporting hebdomadaire</li></ul>']
        : ['Professionnel rigoureux, orienté résultats.', 'Expert motivé.', 'Profil polyvalent.'];
      setTimeout(() => { res.writeHead(200, J); res.end(JSON.stringify({ success: true, suggestions: items })); }, 120);
    }); return;
  }
  if (u.pathname === '/__last_suggest') { res.writeHead(200, { 'Content-Type': 'application/json' }); return res.end(JSON.stringify({ last: globalThis.__lastSuggest || null, calls: globalThis.__suggestCalls || 0 })); }
  if (u.pathname === '/__last_extract') { res.writeHead(200, { 'Content-Type': 'application/json' }); return res.end(JSON.stringify(globalThis.__lastExtract || null)); }
  if (u.pathname === '/uploads/photos/awa.jpg' || /^\/uploads\/cv\/5\/photo_lettre_[a-z0-9]+\.jpg$/.test(u.pathname)) { res.writeHead(302, { Location: '/__avatar.png' }); return res.end(); }
  if (u.pathname === '/uploads/sample-avatar.png') { res.writeHead(302, { Location: '/__avatar.png' }); return res.end(); }
  if (u.pathname === '/__avatar.png') { res.writeHead(200, { 'Content-Type': 'image/png' }); return res.end(require('./png.cjs')(240, 240, (x, y) => [40 + (x * 200 / 240) | 0, 120, 200 - (y * 150 / 240) | 0])); }
  const f = u.pathname === '/' ? path.join(__dirname, 'page.html') : path.join(PUB, path.normalize(u.pathname));
  if (!f.startsWith(PUB) && !f.startsWith(__dirname)) { res.writeHead(403); return res.end(); }
  fs.readFile(f, (e, d) => { if (e) { res.writeHead(404); return res.end('404'); } res.writeHead(200, { 'Content-Type': TYPES[path.extname(f)] || 'application/octet-stream' }); res.end(d); });
}).listen(8791, () => console.log('ok'));
