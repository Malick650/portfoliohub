/* ═══════════════════════════════════════════════════════════════════════════
   Page d'accueil : démonstrations animées (D-057)
   Joue, comme une vidéo, les répliques des vrais écrans rendues par resources/views/accueil/demos/*.php :
     1. offres d'emploi : recherche tapée, résultats, curseur qui ouvre une offre, détail qui défile ;
     2. CV : formulaire rempli, VRAI modèle mis à jour à chaque lettre, taille et graisse de l'en-tête, police, modèles, PDF ;
     3. portfolio : formulaire rempli, VRAI modèle en direct, vue téléphone, modèles, enregistrement ;
     4. lettre : CV et offre choisis, texte proposé par l'assistant, couleurs, modèle, signature.
   Chaque démonstration ne joue que lorsqu'elle est à l'écran (et l'onglet visible) ; « animations réduites » : état final, sans mouvement.
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
  'use strict';

  var REDUIT = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var dormir = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var cle = function (root, k) { return root.querySelector('[data-k="' + k + '"]'); };
  var json = function (txt, defaut) { try { return JSON.parse(txt); } catch (e) { return defaut; } };

  /* ─────────── Lecteur : pause hors écran, reprise au retour ─────────── */
  function Lecteur(root) {
    var self = this;
    this.vis = false; this.att = [];
    if ('IntersectionObserver' in window) {
      new IntersectionObserver(function (es) { self.vis = es[0].isIntersecting; self.reveil(); }, { threshold: 0.25 }).observe(root);
    } else { this.vis = true; }
    document.addEventListener('visibilitychange', function () { self.reveil(); });
  }
  Lecteur.prototype.pret = function () {
    var self = this;
    if (this.vis && !document.hidden) { return Promise.resolve(); }
    return new Promise(function (r) { self.att.push(r); });
  };
  Lecteur.prototype.reveil = function () {
    if (!this.vis || document.hidden) { return; }
    var a = this.att; this.att = []; a.forEach(function (f) { f(); });
  };
  Lecteur.prototype.pause = async function (ms) { await this.pret(); await dormir(ms); };
  /** Tape `txt` dans `el` lettre par lettre ; `apres(v)` à chaque lettre. */
  Lecteur.prototype.taper = async function (el, txt, apres, vite) {
    el.classList.add('is-typing');
    for (var i = 1; i <= txt.length; i++) {
      await this.pret();
      el.textContent = txt.slice(0, i);
      if (apres) { apres(el.textContent); }
      await dormir(vite ? 14 : (txt.charAt(i - 1) === ' ' ? 70 : 32 + Math.random() * 44));
    }
    el.classList.remove('is-typing');
  };
  Lecteur.prototype.effacer = async function (el, apres) {
    el.classList.add('is-typing');
    while (el.textContent.length) {
      await this.pret();
      el.textContent = el.textContent.slice(0, -1);
      if (apres) { apres(el.textContent); }
      await dormir(16);
    }
    el.classList.remove('is-typing');
  };
  /** Défile doucement un bloc (overflow caché) jusqu'à `haut` en `ms`. */
  Lecteur.prototype.defiler = async function (el, haut, ms) {
    var depart = el.scrollTop, n = Math.max(1, Math.round(ms / 30));
    for (var i = 1; i <= n; i++) {
      await this.pret();
      var t = i / n; t = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
      el.scrollTop = depart + (haut - depart) * t;
      await dormir(30);
    }
  };
  /** Amène un champ à l'écran dans un formulaire qui ne défile pas tout seul (téléphone, formulaire long). */
  Lecteur.prototype.montrer = async function (zone, el) {
    var y = el.getBoundingClientRect().top - zone.getBoundingClientRect().top + zone.scrollTop;
    if (y < zone.scrollTop + 10 || y + el.offsetHeight > zone.scrollTop + zone.clientHeight - 10) {
      await this.defiler(zone, Math.max(0, y - 40), 450);
    }
  };

  /* ─────────── Curseur ─────────── */
  function Curseur(root, L) { this.root = root; this.L = L; this.el = cle(root, 'cursor'); }
  Curseur.prototype.aller = async function (cible, fx, fy) {
    if (!cible || !this.el) { return; }
    var r = this.root.getBoundingClientRect(), c = cible.getBoundingClientRect();
    var x = c.left - r.left + c.width * (fx == null ? 0.5 : fx), y = c.top - r.top + c.height * (fy == null ? 0.55 : fy);
    this.el.classList.add('is-on');
    this.el.style.transform = 'translate(' + Math.round(x) + 'px,' + Math.round(y) + 'px)';
    await this.L.pause(740);
  };
  Curseur.prototype.clic = async function (cible) {
    if (!this.el) { return; }
    this.el.classList.remove('is-click'); void this.el.offsetWidth; this.el.classList.add('is-click');
    if (cible) { cible.classList.add('is-press'); await dormir(170); cible.classList.remove('is-press'); }
    await this.L.pause(220);
  };
  Curseur.prototype.cacher = function () { if (this.el) { this.el.classList.remove('is-on'); } };

  /** Déclenche `demarrer` une fois, quand la démonstration approche de l'écran (rien n'est chargé avant). */
  function bientot(root, demarrer) {
    if (!('IntersectionObserver' in window)) { demarrer(); return; }
    var io = new IntersectionObserver(function (es) {
      if (es[0].isIntersecting) { io.disconnect(); demarrer(); }
    }, { rootMargin: '600px 0px' });
    io.observe(root);
  }

  /* ─────────── Miroir : un VRAI modèle (iframe de même origine) mis à jour à chaque lettre ─────────── */
  /**
   * @param stage   conteneur des iframes
   * @param champs  { clé: valeur fictive affichée par l'aperçu public }
   * @param largeur largeur de rendu du modèle (px) ; l'iframe est réduite pour tenir dans la scène
   */
  function Miroir(stage, champs, largeur) {
    this.stage = stage; this.champs = champs; this.largeur = largeur; this.frames = {}; this.front = null;
    this.valeurs = Object.assign({}, champs); this.echelle = 1; this.gras = false; this.policeFam = '';
    var self = this;
    window.addEventListener('resize', function () { self.ajuster(); });
  }
  Miroir.prototype.charger = function (url) {
    var self = this;
    if (this.frames[url]) { return this.frames[url].pret; }
    var f = document.createElement('iframe');
    f.setAttribute('tabindex', '-1'); f.setAttribute('title', ''); f.setAttribute('scrolling', 'no');
    var rec = { el: f, noeuds: [], noms: [] };
    rec.pret = new Promise(function (resolve) {
      f.addEventListener('load', function () {
        try { self.indexer(rec); } catch (e) { /* modèle d'une autre origine : affiché tel quel */ }
        resolve(rec);
      }, { once: true });
    });
    this.frames[url] = rec;
    f.src = url;
    this.stage.appendChild(f);
    this.ajuster();
    return rec.pret;
  };
  /** Repère les textes qui contiennent les valeurs fictives (nom, poste…) pour pouvoir les réécrire. */
  Miroir.prototype.indexer = function (rec) {
    var doc = rec.el.contentDocument, champs = this.champs, cles = Object.keys(champs);
    if (!doc || !doc.body) { return; }
    var w = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT), n, noms = [];
    while ((n = w.nextNode())) {
      var v = n.nodeValue;
      if (!v || !v.trim()) { continue; }
      var touche = cles.filter(function (k) { return v.indexOf(champs[k]) !== -1; });
      if (!touche.length) { continue; }
      rec.noeuds.push({ n: n, orig: v });
      if ((touche.indexOf('prenom') !== -1 || touche.indexOf('nom') !== -1) && n.parentElement && noms.indexOf(n.parentElement) === -1) { noms.push(n.parentElement); }
    }
    var win = rec.el.contentWindow;
    rec.noms = noms.map(function (el) { return { el: el, base: parseFloat(win.getComputedStyle(el).fontSize) || 16 }; });
    var st = doc.createElement('style'); st.id = 'dm-demo'; doc.head.appendChild(st); rec.style = st;
    // le modèle est montré tel quel, sans ses animations d'apparition
    var calme = doc.createElement('style');
    calme.textContent = '*,*::before,*::after{animation-duration:0s!important;animation-delay:0s!important;transition:none!important}html{scroll-behavior:auto!important}';
    doc.head.appendChild(calme);
    this.peindre(rec);
  };
  Miroir.prototype.peindre = function (rec) {
    rec = rec || this.front;
    if (!rec || !rec.style) { return; }
    var champs = this.champs, valeurs = this.valeurs;
    rec.noeuds.forEach(function (x) {
      var v = x.orig;
      Object.keys(champs).forEach(function (k) { v = v.split(champs[k]).join(valeurs[k]); });
      if (x.n.nodeValue !== v) { x.n.nodeValue = v; }
    });
    var f = this.echelle, g = this.gras;
    rec.noms.forEach(function (x) {
      x.el.style.setProperty('font-size', (x.base * f).toFixed(1) + 'px', 'important');
      if (g) { x.el.style.setProperty('font-weight', '700', 'important'); } else { x.el.style.removeProperty('font-weight'); }
    });
    rec.style.textContent = this.policeFam ? 'body,body *{font-family:' + this.policeFam + '!important}' : '';
  };
  Miroir.prototype.poser = function (k, v) { this.valeurs[k] = v; this.peindre(); };
  Miroir.prototype.vider = function () { var self = this; Object.keys(this.champs).forEach(function (k) { self.valeurs[k] = ''; }); this.peindre(); };
  Miroir.prototype.montrer = async function (url) {
    var rec = await this.charger(url);
    Object.keys(this.frames).forEach(function (u) { this.frames[u].el.classList.toggle('is-front', u === url); }, this);
    this.front = rec; this.peindre(rec);
    var attente = this.stage.querySelector('.dme-wait'); if (attente) { attente.remove(); }
  };
  Miroir.prototype.ajuster = function (largeur) {
    if (largeur) { this.largeur = largeur; }
    var W = this.stage.clientWidth, H = this.stage.clientHeight, lw = this.largeur;
    var s = Math.min(1, (W - 36) / lw);
    var self = this;
    Object.keys(this.frames).forEach(function (u) {
      var f = self.frames[u].el;
      f.style.width = lw + 'px';
      f.style.height = Math.ceil((H - 18) / s) + 'px';
      f.style.transform = 'translateX(-50%) scale(' + s.toFixed(4) + ')';
    });
  };

  /** Liste d'options dans une fenêtre surgissante (modèles, polices). */
  function remplirPop(pop, titre, options, actif) {
    pop.querySelector('p').textContent = titre;
    cle(pop, 'popList').innerHTML = options.map(function (o, i) {
      return '<div class="dme-opt' + (i === actif ? ' is-on' : '') + '" data-i="' + i + '"><i></i>' + esc(o) + '</div>';
    }).join('');
    return pop.querySelectorAll('.dme-opt');
  }
  async function choisirDansPop(C, L, pop, options, choix) {
    pop.classList.add('is-open');
    await L.pause(350);
    for (var i = 0; i <= choix; i++) { await C.aller(options[i], 0.5, 0.5); options[i].classList.add('is-hover'); await L.pause(200); options[i].classList.remove('is-hover'); }
    await C.clic(options[choix]);
    [].forEach.call(options, function (o, i) { o.classList.toggle('is-on', i === choix); });
    await L.pause(350);
    pop.classList.remove('is-open');
  }
  async function toast(L, root) {
    var t = cle(root, 'toast'); if (!t) { return; }
    t.classList.add('is-on'); await L.pause(1900); t.classList.remove('is-on');
  }

  /* ═════════════ 1. Offres d'emploi ═════════════ */
  function demoOffres(root) {
    var cas = json((document.getElementById('dmOffresData') || {}).textContent || '[]', []);
    if (!cas.length) { return; }
    var L = new Lecteur(root), C = new Curseur(root, L);
    var q = cle(root, 'q'), pays = cle(root, 'pays'), go = cle(root, 'go'), status = cle(root, 'status'), list = cle(root, 'list'),
        load = cle(root, 'load'), dr = cle(root, 'drawer'), drTitre = cle(root, 'drTitre'), drBody = cle(root, 'drBody'), drClose = cle(root, 'drClose'),
        res = root.querySelector('.dmo-results');
    var IC = {
      pin: '<svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
      doc: '<svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>',
      clock: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
      star: '<svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/></svg>'
    };
    var initiale = function (o) { return ((o.emp || o.titre || '?').replace(/^via /, '').charAt(0) || '?').toUpperCase(); };
    function carte(o, i) {
      return '<article class="dmo-card is-in" style="animation-delay:' + (i * 80) + 'ms"><span class="dmo-logo">' + esc(initiale(o)) + '</span><div class="dmo-c">'
        + '<h3>' + esc(o.titre) + '</h3>' + (o.emp ? '<p class="dmo-emp">' + esc(o.emp) + '</p>' : '')
        + (o.extrait ? '<p class="dmo-ext">' + esc(o.extrait) + '</p>' : '')
        + '<p class="dmo-meta">' + (o.contrat ? '<span>' + IC.doc + esc(o.contrat) + '</span>' : '') + (o.lieu ? '<span>' + IC.pin + esc(o.lieu) + '</span>' : '') + '</p></div>'
        + '<span class="dmo-star">' + IC.star + '</span>' + (o.quand ? '<span class="dmo-date">' + IC.clock + esc(o.quand) + '</span>' : '') + '</article>';
    }
    function rendre(c) {
      status.innerHTML = '<strong>' + c.total + '</strong> offres pour « ' + esc(c.q) + ' » · ' + esc(c.paysNom);
      list.innerHTML = c.offres.map(carte).join('');
      list.scrollTop = 0;
    }
    function detail(o) {
      var cell = function (t, v) { return v ? '<div><small>' + t + '</small><b>' + esc(v) + '</b></div>' : ''; };
      var grille = [cell('Source', o.source), cell('Lieu', o.lieu), cell('Publiée', o.quand), cell('Domaine', o.domaine), cell('Contrat', o.contrat), cell('Employeur', o.emp)].filter(Boolean).slice(0, 4);
      if (grille.length % 2) { grille.push('<div></div>'); }
      drTitre.textContent = o.titre;
      drBody.innerHTML = '<div class="dmo-dr-top"><span class="dmo-logo">' + esc(initiale(o)) + '</span><h4>' + esc(o.titre) + '</h4></div>'
        + (grille.length ? '<div class="dmo-grid">' + grille.join('') + '</div>' : '')
        + '<h5>Texte de la publication</h5><p>' + esc(o.texte || o.extrait || 'Le détail de l’offre, les coordonnées et la façon de postuler.') + '</p>';
      drBody.scrollTop = 0;
    }
    async function scenario(c, saisir) {
      if (saisir) {
        await C.aller(q, 0.85, 0.6);
        await L.effacer(q); await L.pause(180);
        await L.taper(q, c.q); await L.pause(260);
        await C.aller(pays, 0.6, 0.6); await C.clic(pays);
        pays.classList.add('dm-flash'); await L.pause(300); pays.textContent = c.paysNom; await L.pause(350); pays.classList.remove('dm-flash');
        await C.aller(go); await C.clic(go);
        list.classList.add('is-wait'); load.classList.remove('is-on'); void load.offsetWidth; load.classList.add('is-on');
        await L.pause(720);
        list.classList.remove('is-wait'); rendre(c);
        await L.pause(800);
      }
      var cartes = list.querySelectorAll('.dmo-card');
      if (!cartes.length) { return; }
      // le curseur parcourt les offres, puis ouvre la première
      for (var k = 0; k < Math.min(3, cartes.length); k++) {
        await C.aller(cartes[k], 0.3, 0.4); cartes[k].classList.add('is-hover'); await L.pause(420); cartes[k].classList.remove('is-hover');
      }
      await C.aller(cartes[0], 0.28, 0.35); cartes[0].classList.add('is-hover'); await C.clic(null);
      detail(c.offres[0]); dr.classList.add('is-open'); res.classList.add('has-drawer'); cartes[0].classList.remove('is-hover');
      await L.pause(800);
      await C.aller(drBody, 0.55, 0.55);
      var max = drBody.scrollHeight - drBody.clientHeight;
      if (max > 0) { await L.defiler(drBody, max, Math.min(5200, 1400 + max * 6)); }
      await L.pause(700);
      await C.aller(drClose); await C.clic(drClose);
      dr.classList.remove('is-open'); res.classList.remove('has-drawer');
      await L.pause(600);
    }
    if (REDUIT) { return; }
    (async function () {
      await L.pause(1000);
      await scenario(cas[0], false);
      for (var i = 1; ; i++) { await scenario(cas[i % cas.length], true); }
    })();
  }

  /* ═════════════ Formulaire tapé + vrai modèle (CV et portfolio) ═════════════ */
  function champsDuFormulaire(root, cles) {
    var o = {}; cles.forEach(function (k) { o[k] = cle(root, k); }); return o;
  }

  /* ═════════════ 2. CV ═════════════ */
  function demoCv(root) {
    var modeles = json(root.getAttribute('data-modeles') || '[]', []);
    if (!modeles.length) { return; }
    var L = new Lecteur(root), C = new Curseur(root, L), form = cle(root, 'form');
    var VAL = { prenom: 'Jean', nom: 'Dupont', titre: 'Développeur Web Full Stack', ville: 'Cotonou, Bénin', email: 'jean.dupont@email.com', tel: '+229 97 00 00 00' };
    var M = new Miroir(cle(root, 'stage'), VAL, 794);
    var F = champsDuFormulaire(root, Object.keys(VAL)), titreDoc = cle(root, 'titreDoc'), knob = cle(root, 'knob'), pct = cle(root, 'pct'),
        bold = cle(root, 'bold'), pop = cle(root, 'pop'), toolModeles = cle(root, 'models'), toolPolices = cle(root, 'fonts');
    var POLICES = [['Police du modèle', ''], ['Georgia', 'Georgia, "Times New Roman", serif'], ['Trebuchet', '"Trebuchet MS", Arial, sans-serif'], ['Verdana', 'Verdana, Geneva, sans-serif']];
    function curseurTaille(f) { // 100 % → 30 %, 200 % → 100 % de la piste
      knob.style.left = (30 + (f - 1) * 70) + '%'; pct.textContent = Math.round(f * 100) + ' %';
    }
    async function taper(k) {
      await L.montrer(form, F[k]);
      await L.taper(F[k], VAL[k], function (v) {
        M.poser(k, v);
        if (k === 'prenom' || k === 'nom') { titreDoc.textContent = ((k === 'prenom' ? v : F.prenom.textContent) + ' ' + (k === 'nom' ? v : F.nom.textContent)).trim() || 'Nouveau CV'; }
      });
      await L.pause(180);
    }
    async function tour() {
      // départ : formulaire vide, premier modèle
      Object.keys(F).forEach(function (k) { F[k].textContent = ''; });
      M.vider(); M.echelle = 1; M.gras = false; M.policeFam = ''; bold.classList.remove('is-on'); curseurTaille(1);
      await M.montrer(modeles[0].url); titreDoc.textContent = 'Nouveau CV'; form.scrollTop = 0;
      await L.pause(700);
      for (var k of ['prenom', 'nom', 'titre', 'ville']) { await taper(k); }
      // taille et graisse de l'en-tête
      await L.montrer(form, knob.parentNode.parentNode);
      await C.aller(knob); await C.clic(null);
      for (var i = 1; i <= 20; i++) {
        await L.pret(); var f = 1 + 0.6 * i / 20; curseurTaille(f); M.echelle = f; M.peindre();
        await C.aller(knob); await dormir(10);
      }
      await C.aller(bold); await C.clic(bold); bold.classList.add('is-on'); M.gras = true; M.peindre();
      await L.pause(500);
      for (var k2 of ['email', 'tel']) { await taper(k2); }
      // police
      await C.aller(toolPolices); await C.clic(toolPolices);
      var opts = remplirPop(pop, 'Police', POLICES.map(function (p) { return p[0]; }), 0);
      await choisirDansPop(C, L, pop, opts, 1);
      M.policeFam = POLICES[1][1]; M.peindre();
      await L.pause(900);
      // modèles : on en parcourt deux
      for (var m = 1; m < Math.min(3, modeles.length); m++) {
        await C.aller(toolModeles); await C.clic(toolModeles);
        var noms = remplirPop(pop, 'Modèles', modeles.map(function (x) { return x.nom; }), m - 1);
        await choisirDansPop(C, L, pop, noms, m);
        await M.montrer(modeles[m].url);
        await L.pause(1500);
      }
      // téléchargement
      await C.aller(cle(root, 'download')); await C.clic(cle(root, 'download'));
      await toast(L, root);
      C.cacher();
      await L.pause(1800);
    }
    bientot(root, async function () {
      await M.montrer(modeles[0].url);
      // les autres modèles se chargent ensuite, l'un après l'autre (rien de lourd au chargement de la page)
      for (var i = 1; i < Math.min(3, modeles.length); i++) { await M.charger(modeles[i].url); }
      if (REDUIT) { return; }
      for (;;) { await tour(); }
    });
  }

  /* ═════════════ 3. Portfolio ═════════════ */
  function demoPortfolio(root) {
    var modeles = json(root.getAttribute('data-modeles') || '[]', []);
    if (!modeles.length) { return; }
    var L = new Lecteur(root), C = new Curseur(root, L), form = cle(root, 'form');
    var VAL = { prenom: 'Marie', nom: 'Kouassi', titre: 'Designer UI/UX & Développeuse Front-End', ville: 'Cotonou, Bénin' };
    var stage = cle(root, 'stage'), M = new Miroir(stage, VAL, 1280);
    var F = champsDuFormulaire(root, Object.keys(VAL).concat(['slug'])), titreDoc = cle(root, 'titreDoc'), url = cle(root, 'url'), ini = cle(root, 'ini'),
        pct = cle(root, 'pct'), bar = cle(root, 'bar'), desk = cle(root, 'desk'), phone = cle(root, 'phone'), pop = cle(root, 'pop'),
        btnModeles = cle(root, 'models'), nomModele = cle(root, 'modelName');
    var progres = function (p) { pct.textContent = p + '%'; bar.style.width = p + '%'; };
    var slugDe = function (s) { return (s.normalize ? s.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : s).toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''); };
    var initiales = function () { return ((F.prenom.textContent.charAt(0) || '') + (F.nom.textContent.charAt(0) || '')).toUpperCase(); };
    function vue(mobile) {
      desk.classList.toggle('is-on', !mobile); phone.classList.toggle('is-on', mobile);
      M.ajuster(mobile ? 390 : 1280);
    }
    async function tour() {
      Object.keys(F).forEach(function (k) { F[k].textContent = ''; });
      M.vider(); vue(false); await M.montrer(modeles[0].url); nomModele.textContent = 'Modèle : ' + modeles[0].nom;
      titreDoc.textContent = 'Portfolio sans titre'; url.textContent = ''; ini.textContent = ''; progres(10); form.scrollTop = 0;
      await L.pause(700);
      var etapes = { prenom: 25, nom: 40, titre: 55, ville: 70 };
      for (var k of ['prenom', 'nom', 'titre', 'ville']) {
        await L.montrer(form, F[k]);
        await L.taper(F[k], VAL[k], function (v) {
          M.poser(k, v);
          if (k === 'prenom' || k === 'nom') { ini.textContent = initiales(); titreDoc.textContent = (F.prenom.textContent + ' ' + F.nom.textContent).trim() || 'Portfolio sans titre'; }
        });
        progres(etapes[k]); await L.pause(160);
      }
      var slug = slugDe(VAL.prenom + ' ' + VAL.nom);
      await L.montrer(form, F.slug);
      await L.taper(F.slug, slug, function (v) { url.textContent = v; });
      progres(85); await L.pause(500);
      // vue téléphone puis ordinateur
      await C.aller(phone); await C.clic(phone); vue(true); await L.pause(2200);
      await C.aller(desk); await C.clic(desk); vue(false); await L.pause(900);
      // modèles
      for (var m = 1; m < Math.min(3, modeles.length); m++) {
        await C.aller(btnModeles); await C.clic(btnModeles);
        var noms = remplirPop(pop, 'Modèles', modeles.map(function (x) { return x.nom; }), m - 1);
        await choisirDansPop(C, L, pop, noms, m);
        await M.montrer(modeles[m].url); nomModele.textContent = 'Modèle : ' + modeles[m].nom;
        await L.pause(1700);
      }
      progres(100);
      await C.aller(cle(root, 'publish')); await C.clic(cle(root, 'publish'));
      await toast(L, root);
      C.cacher();
      await L.pause(1800);
    }
    bientot(root, async function () {
      vue(false);
      await M.montrer(modeles[0].url); nomModele.textContent = 'Modèle : ' + modeles[0].nom;
      for (var i = 1; i < Math.min(3, modeles.length); i++) { await M.charger(modeles[i].url); }
      if (REDUIT) { return; }
      for (;;) { await tour(); }
    });
  }

  /* ═════════════ 4. Lettre de motivation ═════════════ */
  function demoLettre(root) {
    var corps = json(root.getAttribute('data-corps') || '[]', []);
    var L = new Lecteur(root), C = new Curseur(root, L), form = cle(root, 'form');
    var pickCv = cle(root, 'pickCv'), pickOffre = cle(root, 'pickOffre'), ai = cle(root, 'ai'), texte = cle(root, 'texte'), paper = cle(root, 'paper'),
        from = cle(root, 'from'), to = cle(root, 'to'), obj = cle(root, 'obj'), corpsEl = cle(root, 'corps'), sign = cle(root, 'sign'),
        colors = cle(root, 'colors'), sw = cle(root, 'swatches'), models = cle(root, 'models'), titreDoc = cle(root, 'titreDoc');
    var TEINTES = ['#1230d6', '#0f766e', '#7c2d12', '#111827'];
    async function tour() {
      // départ : lettre vide
      pickCv.classList.remove('is-set'); cle(root, 'cvLabel').textContent = 'Sélectionner un CV';
      pickOffre.classList.remove('is-set'); cle(root, 'offreLabel').textContent = 'Sélectionner une offre';
      [from, to, obj].forEach(function (e) { e.classList.add('dml-blank'); });
      texte.innerHTML = ''; corpsEl.innerHTML = ''; paper.classList.remove('is-alt'); paper.style.setProperty('--lc', TEINTES[0]);
      sign.classList.remove('is-draw'); sign.classList.add('is-off'); sw.classList.remove('is-open'); titreDoc.textContent = 'Nouvelle lettre'; form.scrollTop = 0;
      await L.pause(900);
      await C.aller(pickCv); await C.clic(pickCv);
      pickCv.classList.add('is-set'); cle(root, 'cvLabel').textContent = 'CV · Aïcha Dossou, Comptable'; from.classList.remove('dml-blank');
      await L.pause(700);
      await C.aller(pickOffre); await C.clic(pickOffre);
      pickOffre.classList.add('is-set'); cle(root, 'offreLabel').textContent = 'Comptable · Cabinet Lumière Audit, Cotonou';
      to.classList.remove('dml-blank'); obj.classList.remove('dml-blank'); titreDoc.textContent = 'Lettre · Comptable';
      await L.pause(700);
      // l'assistant rédige
      await C.aller(ai); await C.clic(ai);
      ai.classList.add('is-busy'); await L.pause(1100); ai.classList.remove('is-busy');
      C.cacher();
      for (var i = 0; i < corps.length; i++) {
        var pT = document.createElement('p'), pL = document.createElement('p');
        texte.appendChild(pT); corpsEl.appendChild(pL);
        var mots = corps[i].split(' '), acc = '';
        for (var m = 0; m < mots.length; m++) {
          await L.pret();
          acc += (m ? ' ' : '') + mots[m]; pT.textContent = acc; pL.textContent = acc;
          if (texte.scrollHeight > texte.clientHeight) { texte.scrollTop = texte.scrollHeight; }
          await dormir(38);
        }
      }
      await L.pause(600);
      // couleurs puis modèle
      await C.aller(colors); await C.clic(colors); sw.classList.add('is-open');
      var pastilles = sw.querySelectorAll('i');
      await C.aller(pastilles[1]); await C.clic(pastilles[1]);
      [].forEach.call(pastilles, function (p, k) { p.classList.toggle('is-on', k === 1); }); paper.style.setProperty('--lc', TEINTES[1]);
      await L.pause(900); sw.classList.remove('is-open');
      await C.aller(models); await C.clic(models); paper.classList.add('is-alt');
      await L.pause(900);
      // signature
      C.cacher(); sign.classList.remove('is-off'); void sign.getBoundingClientRect(); sign.classList.add('is-draw');
      await L.pause(1900);
      await C.aller(cle(root, 'download')); await C.clic(cle(root, 'download'));
      await toast(L, root);
      C.cacher();
      await L.pause(1800);
    }
    if (REDUIT || !corps.length) { return; }
    bientot(root, async function () { for (;;) { await tour(); } });
  }

  function lancer() {
    var r;
    if ((r = document.getElementById('dmOffres'))) { demoOffres(r); }
    if ((r = document.getElementById('dmCv'))) { demoCv(r); }
    if ((r = document.getElementById('dmPf'))) { demoPortfolio(r); }
    if ((r = document.getElementById('dmLettre'))) { demoLettre(r); }
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', lancer); } else { lancer(); }
})();
