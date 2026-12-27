// La démo est prête dès son chargement : on retire l'écran d'attente du vrai éditeur.
document.body.classList.add('cvs-ready', 'pfs-ready');
/* ═══════════════════════════════════════════════════════════════════════════
   Démonstrations de l'accueil (D-058) : joue la démonstration DANS le vrai écran (page /accueil/demo/{écran}).
   Le balisage et les styles sont ceux de l'éditeur ; ce script ne fait que ce que l'utilisateur ferait :
   le curseur va sur un champ, tape, ouvre les vrais panneaux (Modèles, Police, Couleurs), choisit.
   Les aperçus sont les vrais rendus du serveur (modèle de CV en mode studio, lettre, modèle de portfolio).
   Pause quand l'écran sort de la vue ou que l'onglet est caché ; « animations réduites » : état final, sans mouvement.
   ═══════════════════════════════════════════════════════════════════════════ */
(function () {
  'use strict';

  var ECRAN = (document.currentScript && document.currentScript.getAttribute('data-ecran')) || '';
  var D = {}; try { D = JSON.parse((document.getElementById('dmDonnees') || {}).textContent || '{}'); } catch (e) { D = {}; }
  var REDUIT = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var dormir = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  /* ─────────── États :hover et :focus des VRAIS styles, recopiés en .dm-hover / .dm-focus ─────────── */
  function recopierEtats() {
    var out = [], re = /:hover|:focus-within|:focus(?![-\w])/;
    function parcourir(regles, sortie) {
      for (var i = 0; i < regles.length; i++) {
        var r = regles[i];
        if (r.type === 1 && re.test(r.selectorText)) {
          var sel = r.selectorText.split(',').filter(function (p) { return re.test(p); }).map(function (p) {
            return p.replace(/:hover/g, '.dm-hover').replace(/:focus-within/g, '.dm-focus-within').replace(/:focus(?![-\w])/g, '.dm-focus');
          }).join(',');
          sortie.push(sel + '{' + r.style.cssText + '}');
        } else if (r.type === 4 && r.cssRules) {
          var dedans = []; parcourir(r.cssRules, dedans);
          if (dedans.length) { sortie.push('@media ' + r.conditionText + '{' + dedans.join('') + '}'); }
        }
      }
    }
    for (var i = 0; i < document.styleSheets.length; i++) {
      var regles = null; try { regles = document.styleSheets[i].cssRules; } catch (e) { regles = null; }
      if (regles) { parcourir(regles, out); }
    }
    var st = document.createElement('style'); st.textContent = out.join('\n'); document.head.appendChild(st);
  }

  /* ─────────── Lecteur : pause hors de la vue, reprise au retour ─────────── */
  var L = (function () {
    var vis = !('IntersectionObserver' in window), att = [];
    function reveil() { if (!vis || document.hidden) { return; } var a = att; att = []; a.forEach(function (f) { f(); }); }
    // visible = au moins 120 px de l'écran à la vue (pas un pourcentage : la page de l'outil peut être bien plus haute que la fenêtre)
    if (!vis) { new IntersectionObserver(function (es) { var e = es[0]; vis = e.isIntersecting && e.intersectionRect.height >= Math.min(120, window.innerHeight * 0.3); reveil(); }, { threshold: [0, 0.005, 0.01, 0.02, 0.05, 0.1, 0.2, 0.4] }).observe(document.body); }
    document.addEventListener('visibilitychange', reveil);
    function pret() { return vis && !document.hidden ? Promise.resolve() : new Promise(function (r) { att.push(r); }); }
    return {
      pret: pret,
      pause: async function (ms) { await pret(); await dormir(ms); },
      /** Tape `txt` dans le vrai champ, lettre par lettre ; `apres(v)` à chaque lettre. */
      taper: async function (el, txt, apres, vite) {
        await C.surChamp(el);
        focus(el, true);
        for (var i = 1; i <= txt.length; i++) {
          await pret();
          el.value = txt.slice(0, i);
          if (el.tagName === 'TEXTAREA') { el.scrollTop = el.scrollHeight; }
          if (apres) { apres(el.value); }
          await dormir(vite ? 12 : (txt.charAt(i - 1) === ' ' ? 70 : 34 + Math.random() * 42));
        }
        focus(el, false);
      },
      /** Défile doucement un bloc (ou la page) jusqu'à `haut` en `ms`. */
      defiler: async function (el, haut, ms, gauche) {
        var prop = gauche ? 'scrollLeft' : 'scrollTop', depart = el[prop], n = Math.max(1, Math.round(ms / 30));
        for (var i = 1; i <= n; i++) {
          await pret();
          var t = i / n; t = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
          el[prop] = depart + (haut - depart) * t;
          await dormir(30);
        }
      }
    };
  })();
  function focus(el, on) {
    el.classList.toggle('dm-focus', on);
    for (var p = el.parentElement; p; p = p.parentElement) { p.classList.toggle('dm-focus-within', on); }
  }
  /** Bloc qui fait défiler `el` (sinon la page). */
  function zoneDe(el) {
    for (var p = el.parentElement; p && p !== document.body; p = p.parentElement) {
      var o = getComputedStyle(p).overflowY;
      if ((o === 'auto' || o === 'scroll') && p.scrollHeight > p.clientHeight + 2) { return p; }
    }
    return document.scrollingElement || document.documentElement;
  }
  /** Partie visible d'un bloc : son cadre, réduit à la fenêtre. */
  function cadreDe(z) {
    if (z === document.scrollingElement || z === document.documentElement) { return { left: 0, top: 0, right: window.innerWidth, bottom: window.innerHeight }; }
    var r = z.getBoundingClientRect();
    return { left: Math.max(0, r.left), top: Math.max(0, r.top), right: Math.min(window.innerWidth, r.right), bottom: Math.min(window.innerHeight, r.bottom) };
  }
  /** Tous les blocs qui font défiler `el`, du plus proche à la page, en hauteur (y) ou en largeur (x). */
  function zonesDe(el, x) {
    var out = [];
    for (var p = el.parentElement; p && p !== document.body && p !== document.documentElement; p = p.parentElement) {
      var o = getComputedStyle(p)[x ? 'overflowX' : 'overflowY'];
      if ((o === 'auto' || o === 'scroll') && (x ? p.scrollWidth > p.clientWidth + 2 : p.scrollHeight > p.clientHeight + 2)) { out.push(p); }
    }
    if (!x) { out.push(document.scrollingElement || document.documentElement); }
    return out;
  }
  /** Barre fixe (en-tête, barre du bas) posée sur le point, sinon null. */
  function couvre(el, x, y) {
    var t = document.elementFromPoint(x, y);
    if (!t || el.contains(t) || t.contains(el)) { return null; }
    for (var p = t; p && p !== document.body; p = p.parentElement) {
      if (p.contains(el)) { return null; }
      var o = getComputedStyle(p).position; if (o === 'fixed' || o === 'sticky') { return p.getBoundingClientRect(); }
    }
    return null;
  }
  /** Amène un élément à l'écran, s'il n'y est pas, comme l'utilisateur le ferait avec la molette : blocs emboîtés, listes en largeur, barres fixes. */
  async function montrer(el, marge) {
    var m = marge == null ? 90 : marge, zs = zonesDe(el), i, r, c;
    for (i = 0; i < zs.length; i++) {
      r = el.getBoundingClientRect(); c = cadreDe(zs[i]); if (!r.width || r.height > (c.bottom - c.top) * 0.8) { continue; }
      if (r.top < c.top + 10 || r.bottom > c.bottom - 10) { await L.defiler(zs[i], Math.max(0, zs[i].scrollTop + r.top - c.top - Math.min(m, Math.max(12, c.bottom - c.top - r.height - 20))), 520); }
    }
    zs = zonesDe(el, true);
    for (i = 0; i < zs.length; i++) {
      r = el.getBoundingClientRect(); c = cadreDe(zs[i]);
      if (r.width && (r.left < c.left || r.right > c.right)) { await L.defiler(zs[i], Math.max(0, zs[i].scrollLeft + r.left - c.left - Math.max(8, (c.right - c.left - r.width) / 2)), 520, true); }
    }
    r = el.getBoundingClientRect(); var z = zoneDe(el), h = couvre(el, r.left + r.width / 2, r.top + 4), b = null;
    if (!h) { [0.15, 0.5, 0.85].forEach(function (k) { b = b || couvre(el, r.left + r.width * k, r.bottom + 6); }); }
    if (h) { await L.defiler(z, Math.max(0, z.scrollTop - (h.bottom - r.top) - 14), 320); } else if (b) { await L.defiler(z, z.scrollTop + (r.bottom - b.top) + 14, 320); }
  }

  /* ─────────── Curseur : il va sur la cible, et la suit si elle a bougé pendant le trajet ─────────── */
  var C = (function () {
    var el = $('.dm-cursor'), survol = null, vise = null;
    function point() {
      var c = vise.el.getBoundingClientRect(); if (!c.width || !c.height) { return null; }
      return [Math.min(window.innerWidth - 6, Math.max(4, c.left + c.width * vise.fx)), Math.min(window.innerHeight - 6, Math.max(4, c.top + c.height * vise.fy))];
    }
    function poser(p, ms) { vise.x = p[0]; vise.y = p[1]; el.style.transitionDuration = ms + 'ms, 250ms'; el.style.transform = 'translate(' + Math.round(p[0]) + 'px,' + Math.round(p[1]) + 'px)'; }
    /** La page a bougé (contenu arrivé, défilement) : le curseur rejoint sa cible avant d'agir. */
    async function rattraper() {
      for (var i = 0; i < 3 && vise; i++) {
        var p = point(); if (!p || Math.abs(p[0] - vise.x) + Math.abs(p[1] - vise.y) < 3) { return; }
        poser(p, 220); await L.pause(230);
      }
    }
    var moi = {
      aller: async function (cible, fx, fy, vite) {
        if (!cible || !el) { return; }
        await montrer(cible);
        vise = { el: cible, fx: fx == null ? 0.5 : fx, fy: fy == null ? 0.55 : fy };
        var p = point(); if (!p) { vise = null; return; }
        el.classList.add('is-on');
        if (survol && survol !== cible) { survol.classList.remove('dm-hover'); }
        poser(p, vite ? 300 : 700);
        await L.pause(vite ? 310 : 720);
        await rattraper();
        survol = cible; cible.classList.add('dm-hover');
      },
      /** Avant de taper dans un champ, le curseur doit s'y trouver. */
      surChamp: async function (champ) {
        if (!el || !el.classList.contains('is-on')) { return; }
        if (vise && vise.el === champ) { await rattraper(); return; }
        await moi.aller(champ, 0.2, champ.tagName === 'TEXTAREA' ? 0.3 : 0.55, true); await moi.clic(null);
      },
      clic: async function (cible) {
        if (!el) { return; }
        await rattraper();
        el.classList.remove('is-click'); void el.offsetWidth; el.classList.add('is-click');
        if (cible) { cible.classList.add('dm-press'); await dormir(160); cible.classList.remove('dm-press'); }
        await L.pause(220);
      },
      cacher: function () { if (el) { el.classList.remove('is-on'); } moi.quitter(); },
      quitter: function () { vise = null; if (survol) { survol.classList.remove('dm-hover'); survol = null; } }
    };
    return moi;
  })();
  async function cliquer(cible, fx, fy) { if (!cible) { return; } await montrer(cible); await C.aller(cible, fx, fy); await C.clic(cible); }

  function toast(texte) {
    var t = $('.dm-toast');
    if (!t) { t = document.createElement('div'); t.className = 'dm-toast'; t.setAttribute('aria-hidden', 'true'); document.body.appendChild(t); }
    t.textContent = texte; t.classList.add('is-on');
    return L.pause(2000).then(function () { t.classList.remove('is-on'); });
  }

  /* ─────────── Panneaux de la barre sous l'aperçu (Modèles, Police, Couleurs) : position du vrai script ─────────── */
  function ouvrirPanneau(nom, bouton, cadre) {
    var p = $('[data-dm-pop="' + nom + '"]'); if (!p) { return null; }
    $$('[data-dm-pop]').forEach(function (x) { x.hidden = true; });
    if (p.parentNode !== cadre) { cadre.appendChild(p); }   // comme le vrai script : le panneau vit dans le cadre de l'aperçu
    p.hidden = false;
    if (!p.classList.contains('is-wide')) {
      var pr = cadre.getBoundingClientRect(), br = bouton.getBoundingClientRect(), w = p.offsetWidth || 320;
      p.style.right = 'auto';
      p.style.left = Math.max(12, Math.min(br.left - pr.left + br.width / 2 - w / 2, pr.width - w - 12)) + 'px';
    }
    bouton.classList.add('is-open'); bouton.setAttribute('aria-expanded', 'true');
    return p;
  }
  function fermerPanneaux() {
    $$('[data-dm-pop]').forEach(function (x) { x.hidden = true; });
    $$('.cv-pt-btn.is-open').forEach(function (b) { b.classList.remove('is-open'); b.setAttribute('aria-expanded', 'false'); });
  }
  /** Le curseur survole quelques options puis choisit la dernière. */
  async function parcourirOptions(options, choix) {
    for (var i = 0; i < options.length; i++) { await C.aller(options[i], 0.5, 0.5); await L.pause(120); }
    await C.clic(choix);
  }

  /* ─────────── Aperçu dans une iframe de même origine : textes réécrits lettre par lettre ─────────── */
  /**
   * @param scene   conteneur des iframes
   * @param champs  { clé: valeur affichée par le rendu fictif }
   * @param classe  classe des iframes (celle du vrai écran quand il en a une)
   */
  function Apercu(scene, champs, classe) {
    this.scene = scene; this.champs = champs || {}; this.classe = classe || 'dm-frame';
    this.cadres = {}; this.devant = null; this.valeurs = Object.assign({}, this.champs); this.style = { css: '', google: null };
  }
  Apercu.prototype.charger = function (url) {
    var self = this;
    if (this.cadres[url]) { return this.cadres[url].pret; }
    var f = document.createElement('iframe');
    f.className = this.classe; f.setAttribute('tabindex', '-1'); f.setAttribute('aria-hidden', 'true'); f.setAttribute('scrolling', 'no');
    var rec = { el: f, noeuds: [] };
    rec.pret = new Promise(function (ok) {
      var fait = false;
      function pret() { if (fait) { return; } fait = true; try { self.preparer(rec); } catch (e) { /* rendu montré tel quel */ } ok(rec); }
      f.addEventListener('load', pret, { once: true });
      setTimeout(function () { var d = f.contentDocument; if (d && d.body && d.readyState !== 'loading' && d.URL !== 'about:blank') { pret(); } }, 6000);   // une police ou une image qui n'arrive pas ne bloque pas la démonstration
    });
    this.cadres[url] = rec;
    f.src = url;
    this.scene.appendChild(f);
    if (this.ajuster) { this.ajuster(); }
    return rec.pret;
  };
  Apercu.prototype.preparer = function (rec) {
    var doc = rec.el.contentDocument, champs = this.champs, cles = Object.keys(champs);
    if (!doc || !doc.body) { return; }
    var calme = doc.createElement('style');
    calme.textContent = '*,*::before,*::after{animation-duration:0s!important;animation-delay:0s!important;transition:none!important}html{scroll-behavior:auto!important;scrollbar-width:none}html::-webkit-scrollbar{display:none}';
    doc.head.appendChild(calme);
    // comme le vrai aperçu du portfolio : les blocs « à révéler » sont montrés, les liens ne mènent nulle part
    $$('.reveal,.reveal-l,.reveal-r,[data-aos],.fade-up,.animate', doc).forEach(function (el) { el.classList.add('vis', 'visible', 'aos-animate'); });
    var w = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT), n;
    while ((n = w.nextNode())) {
      var v = n.nodeValue;
      if (v && v.trim() && cles.some(function (k) { return champs[k] && v.indexOf(champs[k]) !== -1; })) { rec.noeuds.push({ n: n, orig: v }); }
    }
    rec.design = doc.createElement('style'); doc.head.appendChild(rec.design);
    this.peindre(rec);
  };
  Apercu.prototype.peindre = function (rec) {
    rec = rec || this.devant;
    if (!rec || !rec.design) { return; }
    var champs = this.champs, valeurs = this.valeurs;
    rec.noeuds.forEach(function (x) {
      var v = x.orig;
      Object.keys(champs).forEach(function (k) { if (champs[k]) { v = v.split(champs[k]).join(valeurs[k]); } });
      if (x.n.nodeValue !== v) { x.n.nodeValue = v; }
    });
    if (rec.design.textContent !== this.style.css) { rec.design.textContent = this.style.css; }
    var doc = rec.el.contentDocument, g = this.style.google;
    if (doc && g && !doc.querySelector('link[data-dm-font="' + g + '"]')) {
      var l = doc.createElement('link'); l.rel = 'stylesheet'; l.href = g; l.setAttribute('data-dm-font', g); doc.head.appendChild(l);
    }
  };
  Apercu.prototype.poser = function (k, v) { this.valeurs[k] = v; this.peindre(); };
  Apercu.prototype.vider = function () { var s = this; Object.keys(this.champs).forEach(function (k) { s.valeurs[k] = ''; }); };
  Apercu.prototype.montrer = async function (url) {
    var rec = await this.charger(url), self = this;
    this.devant = rec; this.peindre(rec);
    Object.keys(this.cadres).forEach(function (u) {
      var on = self.cadres[u] === rec;
      self.cadres[u].el.classList.toggle('is-front', on);
      if (on) { self.cadres[u].el.removeAttribute('aria-hidden'); } else { self.cadres[u].el.setAttribute('aria-hidden', 'true'); }
    });
    if (this.ajuster) { this.ajuster(); }
    return rec;
  };

  /* ═════════════ Offres d'emploi (vraie page : user_offres_emploi.php) ═════════════ */
  function demoOffres() {
    var cas = D.cas || [];
    if (!cas.length) { return; }
    var q = $('#jsQ'), pays = $('.js-combo input[type="text"]'), go = $('.js-go'), list = $('#jsList'), top = $('#jsTop'),
        ov = $('#jsOv'), drT = $('#jsDrT'), drB = $('#jsDrB'), page = document.scrollingElement || document.documentElement;
    // mêmes éléments que la vraie page (fonctions logo, card, facts, openDrawer)
    var COLORS = ['#1f4fff', '#2f5bd8', '#173dff', '#3b6cf6', '#1e40af', '#2563eb', '#1d4ed8', '#3451b2'];
    var STAR = '<svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>';
    var PIN = '<svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
    var DOC = '<svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>';
    var CLOCK = '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
    function logo(o) {
      var name = (o.employeur || o.titre || '?').trim(), col = COLORS[(name.charCodeAt(0) || 0) % COLORS.length];
      return '<span class="js-logo js-logo--l" style="background:' + col + '">' + esc(name.charAt(0).toUpperCase()) + '</span>';
    }
    function card(o, i) {
      return '<article class="js-card dm-in" style="animation-delay:' + (i * 70) + 'ms">' + logo(o)
        + '<div class="js-c"><h3>' + esc(o.titre) + '</h3><p class="js-emp">' + esc(o.employeur) + '</p>'
        + (o.resume ? '<p class="js-res">' + esc(o.resume) + (o.resume.length >= 255 ? '…' : '') + '</p>' : '')
        + '<div class="js-meta">' + (o.lieu ? '<span>' + PIN + esc(o.lieu) + '</span>' : '') + (o.contrat ? '<span>' + DOC + esc(o.contrat) + '</span>' : '')
        + (o.quand ? '<span class="js-ago">' + CLOCK + esc(o.quand) + '</span>' : '') + '</div></div>'
        + '<button type="button" class="js-star" aria-pressed="false" aria-label="Sauvegarder l’offre">' + STAR + '</button></article>';
    }
    function facts(o, paysNom) {
      var rows = [];
      function row(k, v) { if (v) { rows.push('<div class="js-fact"><dt>' + k + '</dt><dd>' + v + '</dd></div>'); } }
      row('Source', esc(o.reseau || o.source));
      row(o.reseau ? 'Publié par' : 'Entreprise', esc(o.employeur && o.employeur !== o.reseau ? o.employeur : ''));
      row('Lieu', esc([o.lieu, paysNom].filter(function (x, i, a) { return x && a.indexOf(x) === i && !(i && a[0].indexOf(x) >= 0); }).join(', ')));
      row('Contrat', esc(o.contrat));
      row('Publiée', esc(o.quand));
      if (o.domaine) { row('Domaine', esc(o.domaine)); }
      return '<dl class="js-facts">' + rows.join('') + '</dl>';
    }
    function descHtml(t) { return String(t).split(/\n{2,}/).map(function (p) { return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>'; }).join(''); }
    function detail(o, paysNom) {
      drT.textContent = o.titre;
      drB.innerHTML = '<div class="js-dr-top">' + logo(o) + '<div><h2>' + esc(o.titre) + '</h2><p class="js-emp">' + esc(o.employeur) + '</p></div></div>'
        + facts(o, paysNom)
        + '<h3 class="js-dr-sub">' + (o.reseau ? 'Texte de la publication' : 'Description') + '</h3>'
        + '<div class="js-desc">' + descHtml(o.description || o.resume || 'Description complète sur le site d’origine.') + '</div>'
        + (o.reseau ? '<p class="js-dr-note">Publication ' + esc(o.reseau) + ' : le texte complet, les commentaires et la façon de postuler se trouvent sur la publication (« Voir l’offre »). Les coordonnées repérées dans le texte sont reprises ci-dessus.</p>' : '');
      drB.scrollTop = 0;
    }
    if (top) {
      var m = D.metiers || [];
      top.hidden = !m.length;
      top.innerHTML = m.length ? '<span>Métiers qui recrutent le plus en ce moment :</span>' + m.map(function (x) { return '<button type="button">' + esc(x[0]) + ' <small>' + (+x[1] || 0) + '</small></button>'; }).join('') : '';
    }
    function rendre(c) { list.innerHTML = c.offres.map(card).join(''); }
    async function scenario(c, saisir) {
      if (saisir) {
        await L.defiler(page, 0, 500);
        await C.aller(q, 0.85, 0.6); await C.clic(null);
        focus(q, true); while (q.value) { await L.pret(); q.value = q.value.slice(0, -1); await dormir(16); } focus(q, false);
        await L.taper(q, c.q); await L.pause(220);
        if (pays) { await C.aller(pays, 0.5, 0.6); await C.clic(null); focus(pays, true); pays.value = ''; await L.pause(150); await L.taper(pays, c.paysNom, null, true); focus(pays, false); }
        await C.aller(go); await C.clic(go);
        list.style.opacity = '.35'; await L.pause(650); list.style.opacity = '';
        rendre(c);
        await L.pause(900);
      }
      var cartes = $$('.js-card', list);
      if (!cartes.length) { return; }
      for (var k = 0; k < Math.min(3, cartes.length); k++) { await montrer(cartes[k], 160); await C.aller(cartes[k], 0.35, 0.4); await L.pause(380); }
      await montrer(cartes[0], 160); await C.aller(cartes[0], 0.3, 0.35); await C.clic(null);
      detail(c.offres[0], c.paysNom); ov.hidden = false; void ov.offsetWidth; ov.classList.add('open'); C.quitter();
      await L.pause(900);
      await C.aller(drB, 0.55, 0.55);
      var max = drB.scrollHeight - drB.clientHeight;
      if (max > 0) { await L.defiler(drB, max, Math.min(5200, 1400 + max * 6)); }
      await L.pause(700);
      var x = $('.js-x', ov); await C.aller(x); await C.clic(x);
      ov.classList.remove('open'); await dormir(220); ov.hidden = true; C.quitter();
      await L.pause(600);
    }
    rendre(cas[0]); q.value = cas[0].q; if (pays) { pays.value = cas[0].paysNom; }
    if (REDUIT) { return; }
    (async function () {
      await L.pause(900);
      await scenario(cas[0], false);
      for (var i = 1; ; i++) { await scenario(cas[i % cas.length], true); }
    })();
  }

  /* ═════════════ CV (vrai éditeur : cv-editor.php + CV Studio) ═════════════ */
  function demoCv() {
    var modeles = D.modeles || [];
    if (!modeles.length) { return; }
    var MOB = window.innerWidth < 1024;
    var panel = $('.cv-preview-panel'), scroll = $('.cv-live-scroll'), stage = $('.cv-live-stage'), tb = $('.cv-prev-toolbar');
    var btn = function (k) { return $('.cv-pt-btn[data-studio="' + k + '"]', tb); };
    var nomDoc = $('#cvTbName'), nomTpl = $('#cvPrevTplName'), slug = $('#cvPrevSlug');
    var tape = D.tape || {}, A = new Apercu(stage, tape, 'dm-frame');
    var reglages = {}, modele = modeles[0];
    var parId = {}; modeles.forEach(function (m) { parId[m.id] = m; });
    // même mise à l'échelle que le vrai aperçu (studio.preview.js) : page de 980 px, réduite à la largeur du panneau
    A.ajuster = function () {
      var rec = A.devant; if (!rec) { return; }
      var w = scroll.clientWidth, s = Math.min(1.25, (w - 24) / 980), h = 1386;
      try { h = Math.max(1386, rec.el.contentDocument.documentElement.scrollHeight); } catch (e) { /* hauteur A4 */ }
      Object.keys(A.cadres).forEach(function (u) { var f = A.cadres[u].el; f.style.width = '980px'; f.style.height = h + 'px'; f.style.transform = 'scale(' + s.toFixed(4) + ')'; });
      stage.style.width = Math.round(980 * s) + 'px'; stage.style.height = Math.round(h * s) + 'px';
    };
    window.addEventListener('resize', function () { A.ajuster(); });
    async function appliquer() {
      try {
        var r = await fetch(D.style + encodeURIComponent(modele.cle) + '?r=' + encodeURIComponent(JSON.stringify(reglages)), { headers: { Accept: 'application/json' } });
        A.style = await r.json();
      } catch (e) { A.style = { css: '', google: null }; }
      A.peindre();
    }
    async function choisirModele(m) { modele = m; await A.montrer(m.url); await appliquer(); if (nomTpl) { nomTpl.textContent = m.nom; } }
    function majNom() { var p = ($('#inp-prenom') || {}).value || '', n = ($('#inp-nom') || {}).value || ''; if (nomDoc) { nomDoc.textContent = (p + ' ' + n).trim() || 'CV sans titre'; } }
    function etatModeles() { $$('.cv-model').forEach(function (b) { var on = +b.getAttribute('data-id') === modele.id; b.classList.toggle('is-selected', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); }); }
    function etatPolice(cle) {
      $$('[data-dm-pop="font"] .cv-fontitem').forEach(function (b) { var on = (b.getAttribute('data-key') || '') === cle; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
      var lib = $('span', btn('font')), f = (D.polices || []).filter(function (x) { return x.cle === cle; })[0];
      if (lib) { lib.textContent = f ? f.nom : 'Arial'; }
    }
    function etatCouleur(c) { $$('[data-dm-pop="colors"] .cv-swatch').forEach(function (s) { s.classList.toggle('is-on', (s.getAttribute('title') || '') === c); }); }
    var taille = $('input[aria-label="Taille : Nom et prénom"]'), gras = $('[aria-label="Gras : Nom et prénom"]');
    function majTaille(v) {
      [taille, $('[data-dm-pop="font"] input[aria-label="Nom et prénom"]')].forEach(function (r) {
        if (!r) { return; } r.value = String(v); var o = r.parentNode.querySelector('.cv-range-out'); if (o) { o.textContent = Math.round(v * 100) + ' %'; }
      });
    }
    function majGras(on) { if (gras) { gras.classList.toggle('is-on', on); gras.setAttribute('aria-pressed', on ? 'true' : 'false'); } }
    async function ouvrirApercu() { if (!MOB) { return; } await cliquer($('.cv-mp-dock button:last-child') || $('.cv-mp-dock button')); document.body.classList.add('cv-mob-prev'); C.quitter(); await L.pause(500); A.ajuster(); }
    async function fermerApercu() { if (!MOB) { return; } await cliquer($('.cv-mp-back')); document.body.classList.remove('cv-mob-prev'); C.quitter(); await L.pause(400); }

    async function depart() {
      Object.keys(tape).forEach(function (id) { var el = document.getElementById(id); if (el) { el.value = ''; } });
      Object.keys(D.prerempli || {}).forEach(function (id) { var el = document.getElementById(id); if (el) { el.value = D.prerempli[id]; } });
      if (slug) { slug.textContent = 'jeandupont'; }
      reglages = {}; majTaille(1); majGras(false); etatPolice(''); etatCouleur(''); fermerPanneaux();
      document.body.classList.remove('cv-mob-prev');
      A.vider(); await choisirModele(modeles[0]); etatModeles(); majNom();
      $$('.cv-form-col, .cv-form-grid > :first-child').forEach(function (z) { z.scrollTop = 0; });
      (document.scrollingElement || document.documentElement).scrollTop = 0;
    }
    async function tour() {
      await depart();
      await L.pause(900);
      for (var id of ['inp-prenom', 'inp-nom', 'inp-titre', 'inp-localisation']) {
        var el = document.getElementById(id); if (!el) { continue; }
        await montrer(el); await C.aller(el, 0.2, 0.55); await C.clic(null);
        await L.taper(el, tape[id], function (v) { A.poser(id, v); majNom(); });
        await L.pause(160);
      }
      // taille et gras du nom (réglage de l'en-tête du formulaire)
      if (taille) {
        await montrer(taille, 160); await C.aller(taille, 0.23, 0.5); await C.clic(null);
        for (var i = 1; i <= 8; i++) {
          await L.pret(); var v = Math.round((1 + 0.5 * i / 8) * 20) / 20; majTaille(v); reglages.size_name = v;
          await C.aller(taille, 0.23 + 0.385 * (v - 1), 0.5); await appliquer();
        }
      }
      if (gras) { await C.aller(gras); await C.clic(gras); majGras(true); reglages.bold_name = true; await appliquer(); await L.pause(500); }
      for (var id2 of ['inp-email', 'inp-telephone']) {
        var el2 = document.getElementById(id2); if (!el2) { continue; }
        await montrer(el2); await C.aller(el2, 0.2, 0.55); await C.clic(null);
        await L.taper(el2, tape[id2], function (v) { A.poser(id2, v); });
        await L.pause(160);
      }
      await ouvrirApercu();
      // Police : le vrai panneau, la vraie liste des polices
      var bf = btn('font');
      if (bf) {
        await cliquer(bf); var pf = ouvrirPanneau('font', bf, panel);
        var items = pf ? $$('.cv-fontitem', pf) : [], georgia = items.filter(function (b) { return b.getAttribute('data-key') === 'georgia'; })[0];
        if (georgia) {
          var liste = georgia.closest('.cv-fontlist') || zoneDe(georgia);
          await L.defiler(liste, Math.max(0, georgia.offsetTop - liste.clientHeight / 2), 600);
          await parcourirOptions(items.filter(function (b) { var r = b.getBoundingClientRect(), z = liste.getBoundingClientRect(); return r.top >= z.top && r.bottom <= z.bottom && b !== georgia; }).slice(0, 3), georgia);
          reglages.font = 'georgia'; etatPolice('georgia'); await appliquer();
        }
        await L.pause(700); fermerPanneaux(); C.quitter();
      }
      // Couleurs : le vrai nuancier
      var bc = btn('colors');
      if (bc) {
        await cliquer(bc); var pc = ouvrirPanneau('colors', bc, panel);
        var sw = pc ? $$('.cv-swatch', pc) : [];
        if (sw[1]) { await parcourirOptions([sw[3], sw[2]].filter(Boolean), sw[1]); reglages.colors = { accent: sw[1].getAttribute('title') }; etatCouleur(reglages.colors.accent); await appliquer(); }
        await L.pause(900); fermerPanneaux(); C.quitter();
      }
      // Modèles : le vrai carrousel, deux modèles essayés
      var bm = btn('models');
      if (bm) {
        for (var essai of [3, 7]) {
          await cliquer(bm); var pm = ouvrirPanneau('models', bm, panel);
          var cartes = pm ? $$('.cv-model', pm) : [], cible = cartes[Math.min(essai, cartes.length - 1)], lst = pm && $('.cv-models-list', pm);
          if (!cible || !parId[+cible.getAttribute('data-id')]) { fermerPanneaux(); break; }
          if (lst) { await L.defiler(lst, Math.max(0, cible.offsetLeft - lst.clientWidth / 2 + cible.offsetWidth / 2), 700, true); }
          await C.aller(cible, 0.5, 0.45); await C.clic(cible);
          await choisirModele(parId[+cible.getAttribute('data-id')]); etatModeles();
          await L.pause(500); fermerPanneaux(); C.quitter();
          await L.pause(1600);
        }
      }
      // défilement de l'aperçu, puis téléchargement
      await C.aller(scroll, 0.5, 0.5);
      await L.defiler(scroll, Math.min(scroll.scrollHeight - scroll.clientHeight, 520), 1500); await L.pause(500); await L.defiler(scroll, 0, 900);
      await fermerApercu();
      var dl = $('#btnDownloadTop'); await C.aller(dl); await C.clic(dl);
      await toast('Votre CV est prêt : PDF téléchargé');
      C.cacher(); await L.pause(1500);
    }
    (async function () {
      await depart();
      if (REDUIT) { return; }
      modeles.slice(1, 4).forEach(function (m) { A.charger(m.url); });   // modèles essayés ensuite : chargés en avance
      for (;;) { await tour(); }
    })();
  }

  /* ═════════════ Portfolio (vrai éditeur : portfolio-editor.php + aperçu en direct) ═════════════ */
  function demoPortfolio() {
    var tape = D.tape || {}, MOB = window.innerWidth < 1100;
    var pane = $('.pfs-pane'), holder = $('.pfs-stage'), pop = $('.pfs-models'), btnModeles = $('.pfs-models-btn'), cur = $('.pfs-models-cur');
    var nomDoc = $('#pfTbName'), url = $('#slugPreviewUrl'), photo = $('#photoPreview'), save = $('.btn-publish');
    var cartes = pop ? $$('.template-item', pop) : [];
    var modeles = cartes.map(function (c) { var d = {}; try { d = JSON.parse(c.getAttribute('data-tpl') || '{}'); } catch (e) { d = {}; } return { el: c, slug: d.slug, nom: d.name }; }).filter(function (m) { return m.slug; });
    if (MOB) { document.body.classList.remove('pfs-split'); if (pane) { pane.remove(); } pane = null; }
    var A = pane && modeles.length ? new Apercu(holder, tape, 'dm-frame') : null, DEV = 'desktop';
    if (A) {
      // même mise à l'échelle que le vrai aperçu (portfolio-editor-studio.js, fit) : 1024 px réduit, ou téléphone 390 px à taille réelle
      A.ajuster = function () {
        var W = DEV === 'mobile' ? 390 : 1024, m = DEV === 'mobile' ? 24 : 0, k = Math.min(1, (holder.clientWidth - m) / W);
        Object.keys(A.cadres).forEach(function (u) {
          var f = A.cadres[u].el;
          f.style.width = W + 'px'; f.style.height = Math.ceil((holder.clientHeight - m) / k) + 'px';
          f.style.left = DEV === 'mobile' ? Math.max(0, (holder.clientWidth - W * k) / 2) + 'px' : '0'; f.style.top = DEV === 'mobile' ? '12px' : '0';
          f.style.transform = 'scale(' + k + ')';
        });
        holder.classList.toggle('is-mobile', DEV === 'mobile');
        $$('[data-pfs-dev]', pane).forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-pfs-dev') === DEV ? 'true' : 'false'); });
      };
      window.addEventListener('resize', function () { A.ajuster(); });
    }
    function anneau(p) { var fg = $('#ringFg'), t = $('#ringPct'); if (fg) { fg.style.strokeDashoffset = 163.4 - (163.4 * p / 100); } if (t) { t.textContent = p + '%'; } }
    function initiales() {
      if (!photo) { return; }
      var n = photo.firstChild; if (!n || n.nodeType !== 3) { n = document.createTextNode(''); photo.insertBefore(n, photo.firstChild); }
      var p = ($('#inp-firstname') || {}).value || '', o = ($('#inp-lastname') || {}).value || '';
      n.nodeValue = ' ' + ((p.charAt(0) + o.charAt(0)).toUpperCase()) + ' ';
    }
    function majNom() { var p = ($('#inp-firstname') || {}).value || '', o = ($('#inp-lastname') || {}).value || ''; if (nomDoc) { nomDoc.textContent = (p + ' ' + o).trim() || 'Portfolio sans titre'; } initiales(); }
    var slugDe = function (s) { return (s.normalize ? s.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : s).toLowerCase().trim().replace(/[^a-z0-9]+/g, '').slice(0, 40); };
    var base = url ? url.textContent.replace(/votreSlug\s*$/, '') : '';
    function choisir(m) {
      cartes.forEach(function (c) {
        var on = c === m.el; c.classList.toggle('selected', on); c.setAttribute('aria-selected', on ? 'true' : 'false');
        $$('.tpl-selected-mark,.tpl-chosen-tag', c).forEach(function (x) { if (!on) { x.remove(); } });
        if (on) {
          var foot = $('.tpl-item-footer', c);
          if (foot && !$('.tpl-chosen-tag', foot)) { var tg = document.createElement('span'); tg.className = 'tpl-chosen-tag'; tg.textContent = 'Sél.'; foot.appendChild(tg); }
          if (!$('.tpl-selected-mark', c)) { var mk = document.createElement('div'); mk.className = 'tpl-selected-mark'; mk.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>'; c.appendChild(mk); }
        }
      });
      if (cur) { cur.textContent = 'Modèle : ' + m.nom; }
      return A ? A.montrer(D.demo + encodeURIComponent(m.slug) + '/demo') : Promise.resolve();
    }
    /** Modèles essayés : deux modèles sans script extérieur (animations), sinon les suivants de la liste. */
    function essais() {
      var pris = ['lima', 'marron'].map(function (s) { return modeles.filter(function (m) { return m.slug === s; })[0]; }).filter(Boolean);
      return pris.length === 2 ? pris : modeles.slice(1, 3);
    }
    async function vue(dev) { DEV = dev; if (A) { A.ajuster(); } }
    /** Le curseur fait défiler le site dans l'aperçu, puis remonte. */
    async function parcourirSite() {
      var rec = A && A.devant, z = null;
      try { z = rec.el.contentDocument.scrollingElement; } catch (e) { z = null; }
      if (!z) { await L.pause(1500); return; }
      await C.aller(holder, 0.55, 0.5);
      await L.defiler(z, Math.min(z.scrollHeight - z.clientHeight, 1400), 2600); await L.pause(500); await L.defiler(z, 0, 1000);
    }
    async function depart() {
      Object.keys(tape).concat(['inp-slug']).forEach(function (id) { var el = document.getElementById(id); if (el) { el.value = ''; } });
      if (url) { url.textContent = base + 'votreSlug'; }
      majNom(); anneau(10); if (pop) { pop.hidden = true; } if (btnModeles) { btnModeles.setAttribute('aria-expanded', 'false'); }
      if (A) { A.vider(); await vue('desktop'); await choisir(modeles[0]); }
      $$('.dash-grid > :first-child').forEach(function (z) { z.scrollTop = 0; });
      (document.scrollingElement || document.documentElement).scrollTop = 0;
    }
    async function tour() {
      await depart();
      await L.pause(900);
      var etapes = { 'inp-firstname': 25, 'inp-lastname': 40, 'inp-title': 55, 'inp-location': 70 };
      for (var id of Object.keys(tape)) {
        var el = document.getElementById(id); if (!el) { continue; }
        await montrer(el); await C.aller(el, 0.2, 0.55); await C.clic(null);
        await L.taper(el, tape[id], function (v) { if (A) { A.poser(id, v); } majNom(); });
        anneau(etapes[id] || 70); await L.pause(160);
      }
      var s = $('#inp-slug');
      if (s) {
        await montrer(s); await C.aller(s, 0.2, 0.55); await C.clic(null);
        await L.taper(s, slugDe((tape['inp-firstname'] || '') + (tape['inp-lastname'] || '')), function (v) { if (url) { url.textContent = base + v; } });
        anneau(85); await L.pause(500);
      }
      if (A) {
        var tel = $('[data-pfs-dev="mobile"]', pane), ord = $('[data-pfs-dev="desktop"]', pane);
        await C.aller(tel); await C.clic(tel); await vue('mobile'); await L.pause(2200);
        await C.aller(ord); await C.clic(ord); await vue('desktop'); await L.pause(900);
        for (var m of essais()) {
          await C.aller(btnModeles); await C.clic(btnModeles); pop.hidden = false; btnModeles.setAttribute('aria-expanded', 'true');
          await L.pause(300);
          var liste = $('.pfs-models-list', pop) || pop;
          await L.defiler(liste, Math.max(0, m.el.offsetTop - 20), 600);
          await C.aller(m.el, 0.5, 0.4); await C.clic(m.el);
          await choisir(m); pop.hidden = true; btnModeles.setAttribute('aria-expanded', 'false'); C.quitter();
          await L.pause(900);
          await parcourirSite();
        }
      }
      anneau(100);
      if (save) { await C.aller(save); await C.clic(save); }
      await toast('Portfolio enregistré : votre site est en ligne');
      C.cacher(); await L.pause(1500);
    }
    (async function () {
      await depart();
      if (REDUIT) { return; }
      if (A) { essais().forEach(function (m) { A.charger(D.demo + encodeURIComponent(m.slug) + '/demo'); }); }
      for (;;) { await tour(); }
    })();
  }

  /* ═════════════ Lettre de motivation (vrai éditeur : partials/letter-editor.php) ═════════════ */
  function demoLettre() {
    var root = $('#leRoot'), stage = $('#leStage'), tb = $('#leTb'), panel = tb ? tb.parentNode : null, MOB = window.innerWidth <= 1024;
    if (!root || !stage) { return; }
    var corps = D.corps || [], design = { accent: '', police: '' }, etape = 0;
    var champsCorps = {}; corps.forEach(function (p, i) { champsCorps['p' + i] = p; });
    var A = new Apercu(stage, champsCorps, 'le-frame');
    function adresse(e) { return D.apercu + '?etape=' + e + '&accent=' + encodeURIComponent(design.accent) + '&police=' + encodeURIComponent(design.police); }
    async function rendre(e) { etape = e; await A.montrer(adresse(e)); }
    function section(nom, ouvrir) {
      var sec = $('.le-sec[data-sec="' + nom + '"]'), body = document.getElementById('leB-' + nom);
      if (sec) { sec.classList.toggle('is-open', ouvrir); } if (body) { body.hidden = !ouvrir; }
    }
    function remplirVide() {
      $$('input.le-in, textarea', $('#leForm')).forEach(function (el) { if (el.type !== 'hidden' && el.id !== 'lf-salutation' && el.id !== 'lf-date') { el.value = ''; } });
      var n = $('#leBodyN'); if (n) { n.textContent = '0'; }
    }
    function pick(btnId, txtId, xId, texte) {
      var t = document.getElementById(txtId), x = document.getElementById(xId), b = document.getElementById(btnId);
      if (t) { t.textContent = texte || (btnId === 'leCvBtn' ? 'Importer mes informations' : 'Sélectionner une offre'); }
      if (x) { x.hidden = !texte; } if (b) { b.classList.toggle('is-set', !!texte); }
    }
    async function remplir(champs) {
      for (var id of Object.keys(champs)) {
        var el = document.getElementById(id); if (!el) { continue; }
        await L.taper(el, champs[id], null, true);
      }
    }
    function etatPolice(cle) {
      $$('[data-dm-pop="font"] .cv-fontitem').forEach(function (b) { var on = (b.getAttribute('data-key') || '') === cle; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
      var it = $('[data-dm-pop="font"] .cv-fontitem[data-key="' + cle + '"]'), nom = $('#leFontName');
      if (nom && it) { nom.textContent = it.textContent.trim(); }
    }
    async function ouvrirApercu() { if (!MOB) { return; } await cliquer($('#leDockPrev')); root.setAttribute('data-pane', 'preview'); C.quitter(); await L.pause(500); }
    async function fermerApercu() { if (!MOB) { return; } await cliquer($('#lePrevBack')); root.setAttribute('data-pane', 'form'); C.quitter(); await L.pause(400); }
    async function depart() {
      remplirVide(); pick('leCvBtn', 'leCvBtnT', 'leCvX', ''); pick('leOfferBtn', 'leOfferBtnT', 'leOfferX', '');
      section('perso', true); section('dest', false); section('contenu', false);
      var nom = $('#leName'); if (nom) { nom.textContent = 'Lettre sans nom'; }
      design = { accent: '', police: '' }; etatPolice(''); fermerPanneaux(); root.setAttribute('data-pane', 'form');
      $('#leForm').scrollTop = 0; (document.scrollingElement || document.documentElement).scrollTop = 0;
      A.vider(); await rendre(0);
    }
    async function tour() {
      await depart();
      await L.pause(900);
      // 1. le CV choisi remplit les coordonnées
      await cliquer($('#leCvBtn'));
      pick('leCvBtn', 'leCvBtnT', 'leCvX', 'CV · ' + (D.cv['lf-sender-prenom'] || '') + ' ' + (D.cv['lf-sender-nom'] || '') + ', ' + (D.cv['lf-sender-poste'] || ''));
      C.quitter(); await remplir(D.cv); await rendre(1); await L.pause(600);
      // 2. l'offre choisie remplit le destinataire et l'objet
      var bo = $('#leOfferBtn'); await L.defiler($('#leForm'), 0, 500); await cliquer(bo);
      pick('leOfferBtn', 'leOfferBtnT', 'leOfferX', (D.offre['lf-objet'] || '').replace(/^Candidature au poste de /, '') + ' · ' + (D.offre['lf-recipient-entreprise'] || ''));
      var nom = $('#leName'); if (nom) { nom.textContent = 'Lettre · ' + (D.offre['lf-recipient-entreprise'] || ''); }
      C.quitter(); section('dest', true); section('contenu', true);
      await remplir(D.offre); await rendre(2); await L.pause(600);
      // 3. l'assistant rédige le texte, mot par mot, dans le vrai champ ; l'aperçu suit
      var ai = $('#leAiBtn'), body = $('#lf-body'), n = $('#leBodyN');
      if (ai && body) {
        await cliquer(ai); ai.classList.add('is-busy'); await L.pause(1000); ai.classList.remove('is-busy'); C.quitter();
        A.vider(); await rendre(3);
        await C.surChamp(body); focus(body, true);
        var deja = '';
        for (var i = 0; i < corps.length; i++) {
          var mots = corps[i].split(' '), acc = '';
          for (var m = 0; m < mots.length; m++) {
            await L.pret();
            acc += (m ? ' ' : '') + mots[m];
            body.value = deja + acc; body.scrollTop = body.scrollHeight; if (n) { n.textContent = String(body.value.length); }
            A.poser('p' + i, acc);
            await dormir(32);
          }
          deja += acc + '\n\n';
        }
        focus(body, false);
        await L.pause(600);
      }
      await ouvrirApercu();
      // 4. couleur puis police, dans les vrais panneaux
      var bc = $('[data-ltb="colors"]', tb);
      if (bc && panel) {
        await cliquer(bc); var pc = ouvrirPanneau('colors', bc, panel), sw = pc ? $$('.cv-swatch', pc) : [];
        if (sw[1]) { await parcourirOptions([sw[3]].filter(Boolean), sw[1]); sw.forEach(function (s) { s.classList.toggle('is-on', s === sw[1]); }); design.accent = sw[1].getAttribute('title') || ''; await rendre(3); }
        await L.pause(900); fermerPanneaux(); C.quitter();
      }
      var bf = $('[data-ltb="font"]', tb);
      if (bf && panel) {
        await cliquer(bf); var pf = ouvrirPanneau('font', bf, panel), items = pf ? $$('.cv-fontitem', pf) : [];
        var cible = items.filter(function (b) { return b.getAttribute('data-key') && /georgia|garamond|serif/i.test(b.getAttribute('data-key')); })[0] || items[2];
        if (cible) { await parcourirOptions(items.slice(1, 3).filter(function (b) { return b !== cible; }), cible); design.police = cible.getAttribute('data-key') || ''; etatPolice(design.police); await rendre(3); }
        await L.pause(1000); fermerPanneaux(); C.quitter();
      }
      await fermerApercu();
      var dl = $('#lePrint'); await C.aller(dl); await C.clic(dl);
      await toast('Lettre prête : PDF téléchargé');
      C.cacher(); await L.pause(1500);
    }
    (async function () {
      await depart();
      if (REDUIT) { return; }
      A.charger(adresse(1)); A.charger(adresse(2)); A.charger(adresse(3));
      for (;;) { await tour(); }
    })();
  }

  function lancer() {
    recopierEtats();
    try {
      if (ECRAN === 'offres') { demoOffres(); } else if (ECRAN === 'cv') { demoCv(); } else if (ECRAN === 'portfolio') { demoPortfolio(); } else if (ECRAN === 'lettre') { demoLettre(); }
    } catch (e) { if (window.console) { console.warn('démonstration :', e); } }
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', lancer); } else { lancer(); }
})();
