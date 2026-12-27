/**
 * Téléchargement direct d'un CV ou d'une lettre en PDF à VRAI TEXTE (D-068).
 *
 *   phPdf.telecharger(adresse, nom)   un clic = le fichier s'enregistre : ni nouvel onglet, ni redirection, ni fenêtre d'impression
 *   phPdf.creer(fenetre, nom)         même chose depuis une page déjà affichée (page publique du CV)
 *
 * Chaque mot est écrit dans le PDF avec sa police (copiable, convertible en Word, lu par les filtres ATS), à la place exacte qu'il
 * occupe à l'écran. Seul le DÉCOR (fonds, traits, icônes, photo) est une image, placée dessous et sans aucun texte.
 * Tout est hébergé sur le site (public/js/lib, public/fonts/pdf) : aucun service extérieur.
 */
window.phPdf = window.phPdf || (function () {
  'use strict';
  var RACINE = (document.currentScript && document.currentScript.src || '').replace(/\/js\/ph-pdf\.js.*$/, '');
  var A4 = [210, 297], ECH = 2, index = null, fichiers = {};
  /* Polices des appareils (non libres) → police libre aux mêmes proportions. */
  var EQUIV = { 'arial': 'arimo', 'helvetica': 'arimo', 'helvetica neue': 'arimo', 'calibri': 'carlito', 'courier new': 'cousine', 'courier': 'cousine',
    'dejavu sans': 'noto-sans', 'verdana': 'noto-sans', 'garamond': 'eb-garamond', 'georgia': 'gelasio', 'times new roman': 'tinos', 'times': 'tinos',
    'trebuchet ms': 'fira-sans', 'segoe ui': 'noto-sans', 'system-ui': 'inter', 'sans-serif': 'arimo', 'serif': 'tinos', 'monospace': 'cousine' };

  function script(src, pret) {
    if (pret()) { return Promise.resolve(); }
    return new Promise(function (ok, non) {
      var s = document.createElement('script');
      s.src = RACINE + src; s.onload = ok; s.onerror = function () { s.remove(); non(new Error('Chargement impossible : ' + src)); };
      document.head.appendChild(s);
    });
  }
  function outils() {
    return Promise.all([
      script('/js/lib/jspdf-4.2.1.umd.min.js', function () { return !!window.jspdf; }),
      script('/js/lib/html2canvas-1.4.1.min.js', function () { return !!window.html2canvas; }),
      index ? null : fetch(RACINE + '/fonts/pdf/index.json').then(function (r) { if (!r.ok) { throw new Error('polices'); } return r.json(); }).then(function (j) { index = j; })
    ]);
  }

  /* ── Polices ── */
  function famille(css) {
    var l = css.split(',');
    for (var i = 0; i < l.length; i++) {
      var n = l[i].trim().replace(/^["']|["']$/g, '').toLowerCase(), c = n.replace(/\s+/g, '-');
      if (index[c]) { return c; }
      if (EQUIV[n]) { return EQUIV[n]; }
    }
    return 'arimo';
  }
  function fichier(fam, graisse, italique) {
    var l = index[fam], mieux = null, ecart = 1e9;
    l.forEach(function (v) {      // « 400 », « 700i »
      var g = parseInt(v, 10), it = /i$/.test(v), e = Math.abs(g - graisse) + (it !== italique ? 2000 : 0);
      if (e < ecart) { ecart = e; mieux = v; }
    });
    return fam + '-' + mieux;
  }
  function lirePolice(nom) {
    fichiers[nom] = fichiers[nom] || fetch(RACINE + '/fonts/pdf/' + nom + '.ttf').then(function (r) { if (!r.ok) { throw new Error('police ' + nom); } return r.arrayBuffer(); })
      .then(function (b) { var u = new Uint8Array(b), s = ''; for (var i = 0; i < u.length; i += 32768) { s += String.fromCharCode.apply(null, u.subarray(i, i + 32768)); } return btoa(s); })
      .catch(function (e) { delete fichiers[nom]; throw e; });
    return fichiers[nom];
  }

  /* ── Lecture du document affiché ── */
  function rgba(c) { var m = c.match(/[\d.]+/g) || [0, 0, 0]; return [+m[0], +m[1], +m[2], m.length > 3 ? +m[3] : 1]; }
  function zoomDe(win, el) {
    if (typeof el.currentCSSZoom === 'number') { return el.currentCSSZoom; }
    for (var z = 1; el && el.nodeType === 1; el = el.parentElement) { z *= parseFloat(win.getComputedStyle(el).zoom) || 1; }
    return z;
  }
  function casse(t, mode, debut) {
    return mode === 'uppercase' ? t.toLocaleUpperCase() : mode === 'lowercase' ? t.toLocaleLowerCase() : mode === 'capitalize' && debut ? t.charAt(0).toLocaleUpperCase() + t.slice(1) : t;
  }
  /** Tous les mots visibles : texte, police, couleur, place exacte. */
  function mots(win, racine) {
    var doc = win.document, base = racine.getBoundingClientRect(), out = [], n, mesure = document.createElement('canvas').getContext('2d'), cache = new Map();
    var tw = doc.createTreeWalker(racine, 4), plage = doc.createRange();
    while ((n = tw.nextNode())) {
      if (!/\S/.test(n.data)) { continue; }
      var el = n.parentElement;
      if (!el || el.closest('script,style,noscript,svg,template')) { continue; }
      var st = cache.get(el);
      if (!st) {
        var s = win.getComputedStyle(el), op = 1;
        for (var p = el; p && p !== racine.parentElement; p = p.parentElement) { op *= +win.getComputedStyle(p).opacity; }
        var z = zoomDe(win, el), c = rgba(s.color), a = el.closest('a[href]');
        mesure.font = s.fontStyle + ' ' + s.fontWeight + ' 100px ' + s.fontFamily;
        var m = mesure.measureText('Hg'), h = m.fontBoundingBoxAscent + m.fontBoundingBoxDescent;
        st = { vu: s.visibility !== 'hidden' && op > 0.02 && c[3] > 0.02, taille: parseFloat(s.fontSize) * z, c: c, op: op * c[3], casse: s.textTransform,
          align: s.textAlign, asc: h ? m.fontBoundingBoxAscent / h : 0.8, fam: famille(s.fontFamily), g: parseInt(s.fontWeight, 10) || 400, it: s.fontStyle !== 'normal', pre: /pre/.test(s.whiteSpace),
          sou: /underline/.test(s.textDecorationLine || s.textDecoration), lien: a && /^(https?:|mailto:|tel:)/i.test(a.href) ? a.href : '', el: el };
        st.police = fichier(st.fam, st.g, st.it);
        cache.set(el, st);
      }
      if (!st.vu) { continue; }
      var re = /\S+/g, mot;
      while ((mot = re.exec(n.data))) {
        plage.setStart(n, mot.index); plage.setEnd(n, mot.index + mot[0].length);
        var r = plage.getClientRects(), bouts = [];
        if (r.length === 1) { bouts.push([mot[0], r[0]]); }
        else if (r.length > 1) {      // mot coupé sur deux lignes : lettre par lettre
          for (var i = 0, cur = null; i < mot[0].length; i++) {
            plage.setStart(n, mot.index + i); plage.setEnd(n, mot.index + i + 1);
            var q = plage.getClientRects()[0];
            if (!q) { continue; }
            if (cur && Math.abs(cur[1].top - q.top) < 2) { cur[0] += mot[0][i]; cur[1].width = q.right - cur[1].left; }
            else { cur = [mot[0][i], { left: q.left, top: q.top, width: q.width, height: q.height }]; bouts.push(cur); }
          }
        }
        bouts.forEach(function (b, k) {
          if (b[1].width < 0.3) { return; }
          out.push({ t: casse(b[0], st.casse, k === 0), x: b[1].left - base.left, y: b[1].top - base.top, w: b[1].width, h: b[1].height, s: st, noeud: n, fin: k === bouts.length - 1 });
        });
      }
    }
    return out;
  }
  /** Puces et numéros de listes : dessinés par le navigateur, absents du texte de la page. */
  function puces(win, racine, liste) {
    var base = racine.getBoundingClientRect(), par = new Map();
    liste.forEach(function (m) { for (var li = m.s.el.closest('li'); li; li = li.parentElement && li.parentElement.closest('li')) { if (!par.has(li)) { par.set(li, m); } } });
    par.forEach(function (m, li) {
      var s = win.getComputedStyle(li);
      if (s.display !== 'list-item' || s.listStyleType === 'none' || s.listStylePosition === 'inside' || !racine.contains(li)) { return; }
      var ol = /decimal/.test(s.listStyleType), t = '•';
      if (ol) { var k = parseInt(li.parentElement.getAttribute('start'), 10) || 1; for (var p = li.previousElementSibling; p; p = p.previousElementSibling) { if (p.tagName === 'LI') { k++; } } t = k + '.'; }
      liste.splice(liste.indexOf(m), 0, { t: t, x: li.getBoundingClientRect().left - base.left - m.s.taille * (ol ? 0.35 : 0.5), y: m.y, w: 0, h: m.h, s: m.s, puce: true, fin: true });
    });
  }

  /** Bandeau découpé en flèche (clip-path: polygon) : html2canvas ne sait pas le découper, il devient une image vectorielle. */
  function ruban(s, e) {
    var m = /^polygon\((?:\w+, )?(.*)\)$/.exec(s.clipPath || ''), c = s.backgroundColor;
    if (!m || rgba(c)[3] < 0.02 || s.backgroundImage !== 'none') { return ''; }
    var w = e.offsetWidth, h = e.offsetHeight;
    function val(t, total) { var v = 0; (t.match(/[+-]? ?[\d.]+(?:%|px)/g) || []).forEach(function (q) { q = q.replace(/ /g, ''); v += parseFloat(q) * (/%$/.test(q) ? total / 100 : 1); }); return v; }
    var pts = m[1].split(/,\s*/).map(function (p) { var q = p.match(/calc\([^)]*\)|\S+/g) || ['0', '0']; return val(q[0], w).toFixed(1) + ',' + val(q[1] || '0', h).toFixed(1); }).join(' ');
    return 'url("data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="' + w + '" height="' + h + '"><polygon fill="' + c + '" points="' + pts + '"/></svg>') + '") 0 0 / 100% 100% no-repeat';
  }

  /* ── Le décor, sans aucun texte ── */
  function decor(win, racine, large, garder) {
    racine.setAttribute('data-ph-pdf', '1');
    return window.html2canvas(racine, {
      scale: ECH, useCORS: true, backgroundColor: '#ffffff', logging: false, windowWidth: large,
      onclone: function (cl) {
        var r = cl.querySelector('[data-ph-pdf]'), v = cl.defaultView, l = [];
        r.querySelectorAll('*').forEach(function (e) {
          if (e.closest('svg') && e.tagName.toLowerCase() !== 'svg') { return; }
          l.push([e, v.getComputedStyle(e)]);
        });
        // 1) lire toutes les couleurs, 2) les figer (bordures, icônes), 3) rendre le texte invisible : le décor ne change pas.
        l = l.map(function (x) {
          var e = x[0], s = x[1], texte = false, av = v.getComputedStyle(e, '::before'), ap = v.getComputedStyle(e, '::after');
          e.childNodes.forEach(function (n) { if (n.nodeType === 3 && /\S/.test(n.data)) { texte = true; } });
          return { e: e, c: s.color, b: [s.borderTopColor, s.borderRightColor, s.borderBottomColor, s.borderLeftColor], texte: texte && !/^(svg|html2canvaspseudoelement)$/i.test(e.tagName) && !e.hasAttribute('data-ph-image'), li: s.display === 'list-item',
            pc: [av, ap].map(function (q) { return /^"[^"]+"/.test(q.content) ? q.color : ''; }), ruban: ruban(s, e) };
        });
        var regles = '';
        l.forEach(function (x, n) {
          if (x.ruban) { x.e.style.clipPath = 'none'; x.e.style.background = x.ruban; }
          x.pc.forEach(function (c, i) { if (c) { x.e.setAttribute('data-ph-p', n); regles += '[data-ph-p="' + n + '"]::' + (i ? 'after' : 'before') + '{color:' + c + '!important}'; } });
          ['Top', 'Right', 'Bottom', 'Left'].forEach(function (c, i) { x.e.style['border' + c + 'Color'] = x.b[i]; });
          x.e.style.color = x.texte ? 'rgba(0,0,0,0)' : x.c;
          if (x.texte) { x.e.style.textDecoration = 'none'; x.e.style.textShadow = 'none'; }
          if (x.li) { x.e.style.listStyleType = 'none'; }
        });
        if (regles) { var st = cl.createElement('style'); st.textContent = regles; cl.head.appendChild(st); }
      }
    }).finally(function () { racine.removeAttribute('data-ph-pdf'); garder.forEach(function (e) { e.removeAttribute('data-ph-image'); }); });
  }

  /**
   * Mise en pages (D-068) : un bloc (expérience, formation, référence, paragraphe) qui n'a pas la place en bas d'une feuille descend en entier
   * sur la suivante, avec son titre de rubrique. Chaque colonne est traitée séparément. Les marges ajoutées sont retirées par « defaire ».
   * @returns {{defaire:function, haut:number}}
   */
  function paginer(win, racine, page, marge) {
    var pousses = [], base = racine.getBoundingClientRect().top, zoom = zoomDe(win, racine);
    function boite(e) { var r = e.getBoundingClientRect(); return { h: r.top - base, b: r.bottom - base, t: r.height, w: r.width }; }
    function enfants(e) { return Array.prototype.filter.call(e.children, function (x) { if (/^(script|style|template|link)$/i.test(x.tagName)) { return false; } var s = win.getComputedStyle(x); return s.display !== 'none' && s.position !== 'absolute' && s.position !== 'fixed' && x.getBoundingClientRect().height > 0.5; }); }
    function insecable(e, b, liste) {
      if (b.t <= page * 0.3) { return true; }
      return b.t <= page * 0.7 && (!liste.length || liste.every(function (x) { return /^inline/.test(win.getComputedStyle(x).display); }));
    }
    function titre(e) {
      if (/^H[1-6]$/.test(e.tagName) || /titre|title|head|sec-t|label/i.test(String(e.className && e.className.baseVal === undefined ? e.className : ''))) { return true; }
      // titre dans un cadre décoré (pastille, vague) : c'est l'élément qui porte le texte qui dit s'il s'agit d'un titre
      if (e.textContent.trim().length >= 60) { return false; }
      for (var q = e, f; !Array.prototype.some.call(q.childNodes, function (n) { return n.nodeType === 3 && /\S/.test(n.data); });) { f = Array.prototype.filter.call(q.children, function (x) { return !/^svg$/i.test(x.tagName) && /\S/.test(x.textContent); }); if (f.length !== 1) { return false; } q = f[0]; }
      var s = win.getComputedStyle(q);
      var gras = parseInt(s.fontWeight, 10) >= 600, maj = s.textTransform === 'uppercase';
      return e.textContent.trim().length < 60 && ((gras && maj) || (!e.previousElementSibling && (gras || maj)));
    }
    // Élément à descendre : le bloc, ou le titre qui le précède quand c'est le premier bloc de sa rubrique.
    function depart(e) {
      for (var i = 0; i < 6 && e.parentElement && e.parentElement !== racine; i++) {
        var p = e.previousElementSibling, haut = boite(e).h;
        while (p && (boite(p).t < 0.5 || win.getComputedStyle(p).position === 'absolute')) { p = p.previousElementSibling; }
        if (p) {
          var bp = boite(p);
          if (bp.b <= haut + 2 && bp.t < page * 0.06 && titre(p)) { e = p; continue; }
          return e;
        }
        if (haut - boite(e.parentElement).h > page * 0.04) { return e; }
        e = e.parentElement;      // premier de son cadre : le cadre descend avec lui
      }
      return e;
    }
    function descendre(e, vers) {
      e = depart(e);
      var avant = e.style.getPropertyValue('margin-top'), imp = e.style.getPropertyPriority('margin-top'), m = parseFloat(win.getComputedStyle(e).marginTop) || 0, h = boite(e).h;
      if (h < vers - page * 0.6) { return; }                       // jamais plus de 60 % d'une feuille laissée vide
      pousses.push([e, avant, imp]);
      for (var i = 0; i < 3; i++) { var d = vers - boite(e).h; if (Math.abs(d) < 0.6) { break; } m += d / zoom; e.style.setProperty('margin-top', m + 'px', 'important'); }
      if (boite(e).h < h + 0.5) { e.style.setProperty('margin-top', avant, imp); pousses.pop(); }
    }
    function visiter(e, bas, vers) {
      enfants(e).forEach(function (x) {
        var b = boite(x);
        if (b.b <= bas || b.h >= vers - 1) { return; }
        var l = enfants(x);
        if (insecable(x, b, l) || !l.length) { descendre(x, vers); } else { visiter(x, bas, vers); }
      });
    }
    for (var n = 1; n < 12 && boite(racine).b > n * page + 1; n++) { visiter(racine, n * page - marge, n * page + marge); }
    return { haut: boite(racine).b, defaire: function () { pousses.reverse().forEach(function (p) { if (p[1]) { p[0].style.setProperty('margin-top', p[1], p[2]); } else { p[0].style.removeProperty('margin-top'); } }); } };
  }

  /**
   * CV : une ou deux feuilles, jamais trois. Le texte est réduit juste ce qu'il faut ; quelques lignes de trop sont ramenées sur la première
   * feuille (réduction de 10 % au plus) au lieu de laisser une deuxième page presque vide. Les colonnes vont jusqu'en bas de la feuille.
   */
  function deuxPages(win, cv, large, page, marge) {
    var p = paginer(win, cv, page, marge), zoom = 1, cadres = [], e = cv;
    function essai(z, max) { p.defaire(); zoom = z; cv.style.zoom = z; cv.style.width = (large / z) + 'px'; p = paginer(win, cv, page, marge); return p.haut <= max * page + 1; }
    function ajuster(max, bas) {
      if (p.haut <= max * page + 1) { return true; }
      if (!essai(bas, max)) { return false; }
      for (var i = 0, haut = 1, k; i < 6; i++) { k = (bas + haut) / 2; if (essai(k, max)) { bas = k; } else { haut = k; } }
      return essai(bas, max);
    }
    if (!ajuster(1, 0.9)) { essai(1, 2); ajuster(2, 0.5); }
    var feuilles = Math.max(1, Math.ceil((p.haut - 2) / page));
    // Cadres repérés AVANT d'être agrandis : une fois la feuille allongée, le modèle ne la remplit plus et sa colonne de couleur s'arrêtait en route.
    for (var i = 0; i < 4 && e; i++) { cadres.push([e, e.style.getPropertyValue('min-height'), e.style.getPropertyPriority('min-height')]); e = seul(win, e); }
    cadres.forEach(function (c) { c[0].style.setProperty('min-height', Math.floor((feuilles * page - 1) / zoom) + 'px', 'important'); });
    return function () {
      cadres.forEach(function (c) { if (c[1]) { c[0].style.setProperty('min-height', c[1], c[2]); } else { c[0].style.removeProperty('min-height'); } });
      p.defaire(); cv.style.removeProperty('zoom');
    };
  }
  /** Seul cadre contenu dans cet élément (le modèle dans sa page), sinon null. */
  function seul(win, e) {
    var l = Array.prototype.filter.call(e.children, function (x) { return !/^(script|style|link|template)$/i.test(x.tagName) && !/^(absolute|fixed)$/.test(win.getComputedStyle(x).position) && x.getBoundingClientRect().height > 0.5; });
    return l.length === 1 && l[0].getBoundingClientRect().height > e.getBoundingClientRect().height * 0.8 ? l[0] : null;
  }

  /** Repli : coupe entre deux lignes, jamais au milieu d'un mot ni d'une photo. */
  function coupes(win, racine, liste, haut, page, marge) {
    var base = racine.getBoundingClientRect(), z = liste.map(function (m) { return [m.y, m.y + m.h]; });
    racine.querySelectorAll('img,svg').forEach(function (e) { var r = e.getBoundingClientRect(); if (r.height < page * 0.5) { z.push([r.top - base.top, r.bottom - base.top]); } });
    var out = [0], y = 0;
    while (haut - y > page - (y ? marge : 0) + 6) {
      var c = y + page - (y ? marge : 0) - marge, min = c - page * 0.3, bon = c;
      for (var t = c; t > min; t -= 1) { if (!z.some(function (r) { return r[0] < t && r[1] > t; })) { bon = t; break; } }
      out.push(bon); y = bon;
    }
    return out;
  }

  /**
   * Espacement des lettres, limité au seuil où un lecteur ATS couperait le mot en lettres. Quand il est limité, les mots d'une même ligne
   * sont rapprochés d'autant : l'espace entre deux mots garde une largeur normale.
   */
  function espacer(pdf, liste, k) {
    var ligne = [];
    function poser() {
      if (ligne.length && ligne.some(function (m) { return m.serre; })) {
        var a = ligne[0], z = ligne[ligne.length - 1], x = a.x * k, large = (z.x + z.w) * k - x, i, total = 0;
        ligne.forEach(function (m, n) { total += m.lw + (n ? m.esp0 : 0); });
        if (/center/.test(a.s.align)) { x += (large - total) / 2; } else if (/right|end/.test(a.s.align)) { x += large - total; }
        for (i = 0; i < ligne.length; i++) { if (i) { x += ligne[i].esp0; } ligne[i].px = x; x += ligne[i].lw; }
      }
      ligne = [];
    }
    liste.forEach(function (m) {
      if (m.puce) { return; }
      var em = m.s.taille * k, max = em * 0.075;
      pdf.setFont(m.police, 'normal');
      var l = pdf.getStringUnitWidth(m.t) * em, e = (m.w * k - l) / Math.max(1, m.t.length);
      m.serre = e > max; m.esp = Math.max(Math.min(e, max), -max); m.lw = l + m.esp * m.t.length; m.esp0 = pdf.getStringUnitWidth(' ') * em + max; m.px = m.x * k;
      var p = ligne[ligne.length - 1];
      if (p && (p.s !== m.s || Math.abs(p.y - m.y) > 2 || m.x < p.x)) { poser(); }
      ligne.push(m);
    });
    poser();
  }

  function dessiner(pdf, m, k, dy) {
    var s = m.s, x = m.x * k, y = (m.y + m.h * s.asc) * k + dy, pt = s.taille * k * 72 / 25.4;
    pdf.setFont(m.police, 'normal'); pdf.setFontSize(pt); pdf.setTextColor(s.c[0], s.c[1], s.c[2]);
    var fondu = s.op < 0.98; if (fondu) { pdf.saveGraphicsState(); pdf.setGState(new pdf.GState({ opacity: s.op })); }
    var l = pdf.getStringUnitWidth(m.t) * pt * 25.4 / 72, w = m.w * k, o = { baseline: 'alphabetic' };
    if (m.puce) { pdf.text(m.t, x - l, y, o); }
    else {
      x = m.px;
      if (Math.abs(m.esp) > 0.001) { o.charSpace = m.esp; }
      pdf.text(m.t + (m.fin ? ' ' : ''), x, y, o);
      if (s.sou) { pdf.setDrawColor(s.c[0], s.c[1], s.c[2]); pdf.setLineWidth(pt * 0.018); pdf.line(m.x * k, y + pt * 0.04, m.x * k + w, y + pt * 0.04); }
      if (s.lien) { pdf.link(m.x * k, m.y * k + dy, w, m.h * k, { url: s.lien }); }
    }
    if (fondu) { pdf.restoreGraphicsState(); }
  }

  function connue(pdf, police, texte) {
    pdf.setFont(police, 'normal');
    var md = pdf.internal.getFont().metadata;
    for (var i = 0; i < texte.length; i++) { if (!md.characterToGlyph(texte.charCodeAt(i))) { return false; } }
    return true;
  }

  /** @returns {Promise<{pdf:object, texte:number, images:number}>} */
  function construire(win, racine, opts) {
    var large = racine.getBoundingClientRect().width, pdf, liste, garder = [], format = opts.format || A4;
    return outils().then(function () { return win.document.fonts ? Promise.race([win.document.fonts.ready, new Promise(function (r) { setTimeout(r, 4000); })]) : null; }).then(function () {
      pdf = new window.jspdf.jsPDF({ unit: 'mm', format: format, compress: true, putOnlyUsedFonts: true });
      liste = mots(win, racine); puces(win, racine, liste);
      var noms = { 'noto-sans-400': 1 };
      liste.forEach(function (m) { noms[m.s.police] = 1; });
      return Promise.all(Object.keys(noms).map(function (n) { return lirePolice(n).then(function (b) { pdf.addFileToVFS(n + '.ttf', b); pdf.addFont(n + '.ttf', n, 'normal', undefined, 'Identity-H'); }); }));
    }).then(function () {
      liste = liste.filter(function (m) {
        m.police = connue(pdf, m.s.police, m.t) ? m.s.police : 'noto-sans-400';
        if (m.police !== m.s.police && !connue(pdf, m.police, m.t)) {     // écriture absente de nos polices (arabe, chinois, émoji) : reste dans le décor
          if (garder.indexOf(m.s.el) < 0) { garder.push(m.s.el); m.s.el.setAttribute('data-ph-image', '1'); }
        }
        return true;
      }).filter(function (m) { return garder.indexOf(m.s.el) < 0; });
      return decor(win, racine, opts.fenetre || Math.ceil(large), garder);
    }).then(function (cv) {
      var haut = cv.height / ECH, k = format[0] / large, page = format[1] / k, une = opts.unePage || haut <= page + 6, x0 = 0;
      if (une && haut > page + 0.5) { k = format[1] / haut; x0 = 0; page = haut; }
      var marge = une ? 0 : 12 / k, c = [0];
      if (!une) {
        for (var q = page; q < haut - 6; q += page) { c.push(q); }
        // Texte trop long pour descendre en entier, ou collé au bord d'une feuille : coupe entre deux lignes, avec une marge.
        if (liste.some(function (o) { return c.some(function (y) { return y && o.y < y + marge * 0.7 && o.y + o.h > y - marge * 0.7; }); })) { c = coupes(win, racine, liste, haut, page, marge); } else { marge = 0; }
      }
      // Dernière page sans aucun texte (fond ou filet qui dépasse) : elle n'est pas ajoutée.
      while (!garder.length && c.length > 1 && !liste.some(function (o) { return o.y >= c[c.length - 1] - 1; })) { haut = c.pop(); }
      espacer(pdf, liste, k);
      c.forEach(function (y, i) {
        if (i) { pdf.addPage(format); }
        var fin = i + 1 < c.length ? c[i + 1] : haut, m = i ? marge : 0, t = document.createElement('canvas'), g;
        t.width = cv.width; t.height = Math.round(page * ECH); g = t.getContext('2d');
        g.fillStyle = '#fff'; g.fillRect(0, 0, t.width, t.height); g.imageSmoothingEnabled = false;
        var py = Math.round(y * ECH), ph = Math.min(cv.height - py, Math.round((fin - y) * ECH)), pm = Math.round(m * ECH), bas = pm + ph;
        g.drawImage(cv, 0, py, cv.width, ph, 0, pm, cv.width, ph);
        // Haut et bas de page prolongés par la couleur du bord : une colonne de couleur va jusqu'au bord de la feuille.
        if (pm) { g.drawImage(cv, 0, py, cv.width, 1, 0, 0, cv.width, pm); }
        if (bas < t.height) { g.drawImage(cv, 0, Math.max(0, Math.min(cv.height, py + ph) - 4), cv.width, 1, 0, bas - 3, cv.width, t.height - bas + 3); }
        pdf.addImage(t.toDataURL('image/jpeg', 0.9), 'JPEG', x0, 0, cv.width / ECH * k, page * k, undefined, 'FAST');
        liste.forEach(function (o) { if (o.y >= y - 1 && o.y < fin - 1) { dessiner(pdf, o, k, (m - y) * k); } });
      });
      pdf.setProperties({ title: opts.titre || opts.nom, author: opts.auteur || '', creator: (document.querySelector('meta[name="apple-mobile-web-app-title"]') || {}).content || window.location.hostname });
      pdf.setLanguage(win.document.documentElement.lang || 'fr');
      return { pdf: pdf, texte: liste.length, images: garder.length, pages: c.length };
    });
  }

  function propre(nom) { return (String(nom || '').replace(/[\\/:*?"<>|\x00-\x1f]+/g, ' ').replace(/\s+/g, ' ').trim() || 'document').replace(/\.pdf$/i, '') + '.pdf'; }

  /** Depuis une page déjà affichée. Le CV est mesuré à sa largeur d'origine, comme sur ordinateur. */
  function creer(win, nom, opts) {
    opts = opts || {};
    var doc = win.document; nom = nom || doc.documentElement.getAttribute('data-pdf-nom') || doc.title;
    var cv = doc.getElementById('cv-scale-root'), racine = cv || doc.querySelector('.sheet'), avant = null, larges = [], o = { nom: nom, titre: String(nom).replace(/\.pdf$/i, ''), auteur: doc.documentElement.getAttribute('data-pdf-auteur') || '' };
    if (!racine) { return Promise.reject(new Error('Document introuvable')); }
    if (cv && win.CV_IS_PAID === false) { return Promise.reject(new Error('CV non payé')); }
    if (cv) {
      avant = [cv.style.transform, cv.style.width, cv.style.marginLeft];
      cv.style.transform = 'none'; cv.style.width = '960px'; cv.style.marginLeft = '0';
      // Le modèle occupe toute la largeur de la feuille, sans marge blanche autour.
      for (var c = seul(win, cv), n = 0; c && n < 2; c = seul(win, c), n++) { larges.push([c, c.getAttribute('style')]); ['max-width:none', 'width:100%', 'margin-left:0', 'margin-right:0', 'box-shadow:none'].forEach(function (x) { x = x.split(':'); larges[larges.length - 1][0].style.setProperty(x[0], x[1], 'important'); }); }
      o.fenetre = 960; o.unePage = !!(win.cvFitOnePage && win.cvFitOnePage(cv, 960));
    } else {
      avant = [doc.body.style.zoom]; doc.body.style.zoom = '';
      doc.querySelectorAll('.lt-ph').forEach(function (e) { e.style.display = 'none'; });
      if (doc.documentElement.getAttribute('data-page') === 'letter') { o.format = [215.9, 279.4]; }
    }
    var remettre = null, pret = doc.fonts ? Promise.race([doc.fonts.ready, new Promise(function (r) { setTimeout(r, 4000); })]) : Promise.resolve();
    return pret.then(function () { return new Promise(function (r) { setTimeout(r, 80); }); }).then(function () {
      if (o.unePage) { return; }
      var f = o.format || A4, l = racine.getBoundingClientRect().width, h = f[1] * l / f[0], m = 12 * l / f[0];
      remettre = cv ? deuxPages(win, cv, 960, h, m) : paginer(win, racine, h, m).defaire;
    }).then(function () { return construire(win, racine, o); }).then(function (res) {
      if (opts.retour) { return res; }
      res.pdf.save(propre(nom));
      return res;
    }).finally(function () {
      if (remettre) { remettre(); }
      larges.forEach(function (x) { if (x[1] === null) { x[0].removeAttribute('style'); } else { x[0].setAttribute('style', x[1]); } });
      if (cv) {
        ['zoom', 'width', 'min-height'].forEach(function (p) { if (o.unePage) { cv.style.removeProperty(p); } });
        cv.style.transform = avant[0]; cv.style.width = avant[1]; cv.style.marginLeft = avant[2]; delete cv.dataset.cvFit;
        win.dispatchEvent(new win.Event('resize'));
      } else { doc.body.style.zoom = avant[0]; }
    });
  }

  /** Charge le document dans un cadre invisible de la page, puis enregistre le PDF. */
  function telecharger(adresse, nom, opts) {
    var u = new URL(adresse, location.href);
    if (u.origin !== location.origin) { return Promise.reject(new Error('Adresse refusée')); }
    u.searchParams.delete('print'); u.searchParams.set('pdf', '1');
    var f = document.createElement('iframe');
    f.setAttribute('aria-hidden', 'true'); f.tabIndex = -1; f.title = 'Préparation du PDF';
    f.style.cssText = 'position:fixed;left:-12000px;top:0;width:1100px;height:1400px;border:0;visibility:visible;pointer-events:none';
    return new Promise(function (ok, non) {
      var t = setTimeout(function () { non(new Error('Le document met trop de temps à se charger.')); }, 45000);
      function fini() { clearTimeout(t); clearInterval(v); ok(); }
      f.onload = fini;
      // Un service extérieur lent (polices) ne bloque pas le PDF : document lu depuis plus de 6 s → on continue avec ce qui est là.
      var lu = 0, v = setInterval(function () {
        var d = f.contentDocument;
        if (d && d.URL !== 'about:blank' && d.readyState !== 'loading') { lu = lu || Date.now(); if (Date.now() - lu > 6000) { fini(); } }
      }, 250);
      f.src = u.href; document.body.appendChild(f);
    }).then(function () { return creer(f.contentWindow, nom, opts); }).finally(function () { f.remove(); });
  }
  return { telecharger: telecharger, creer: creer };
})();
