/**
 * MODÈLE « RAS » — mises en scène (D-065). Socle : portfolio-scene.js. Vue : resources/views/portfolio/templates/ras.php.
 * Un seul nuage de points (WebGL) derrière la page. Chaque élément [data-p] demande une forme ; entre deux éléments, les points voyagent de l'une
 * à l'autre au rythme du défilement. « portrait » relit la photo, « nom » relit le nom écrit dans la page. Sans WebGL, la page reste complète.
 */
(function () {
  'use strict';
  var D = document, PF = window.PF, $ = PF.$, tous = PF.tous, borne = PF.borne, MODE = PF.mode, PLEIN = MODE === 'full';
  var PI2 = Math.PI * 2;

  function hasard(i) { var x = Math.sin(i * 127.1 + 311.7) * 43758.5453; return x - Math.floor(x); }

  function nuee() {
    var toile = $('nuee'), gl = toile.getContext('webgl', { alpha: true, antialias: false, premultipliedAlpha: true, powerPreference: 'low-power' });
    if (!gl) { return null; }
    var petit = window.innerWidth < 800, N = petit ? 6000 : 13000, W = 0, H = 0, k = 1;

    /* Formes, dans un repère où 1 = demi-côté. c : 0 = couleur principale, 1 = rose ; négatif = gris de la photo */
    var F = {
      sphere: function (i) { var y = 1 - 2 * (i + .5) / N, r = Math.sqrt(1 - y * y), a = i * 2.39996, b = 1 + (hasard(i) - .5) * .05 + Math.sin(a * 3 + y * 6) * .025; return [Math.cos(a) * r * b, y * b, Math.sin(a) * r * b, borne(.5 - y * .6)]; },
      anneau: function (i) { var a = hasard(i) * PI2, b = hasard(i + 9e4) * PI2, t = .07 + .05 * hasard(i + 5e4), R = i % 3 ? 1.02 : .74; return [Math.cos(a) * (R + Math.cos(b) * t), Math.sin(b) * t + (i % 3 ? 0 : Math.sin(a * 2) * .1), Math.sin(a) * (R + Math.cos(b) * t), i % 3 ? .15 : .9]; },
      noeud: function (i) { var a = i / N * PI2 * 2, b = hasard(i) * PI2, t = .13 * Math.sqrt(hasard(i + 3e4)), r = .62 + .24 * Math.cos(1.5 * a); return [Math.cos(a) * r + Math.cos(b) * t, Math.sin(a) * r + Math.sin(b) * t, .34 * Math.sin(1.5 * a) + Math.sin(b * 2) * t, .5 + .5 * Math.sin(a)]; },
      vague: function (i) { var c = Math.ceil(Math.sqrt(N * 1.9)), x = (i % c) / c * 2 - 1, z = Math.floor(i / c) / (N / c) * 2 - 1; return [x * 2.6, -.72, z * 1.5, .5 + .5 * Math.sin(x * 5 + z * 3)]; },
      helice: function (i) { var y = (i / N * 2 - 1) * 1.5, br = i % 2 ? 0 : Math.PI, a = y * 4.2 + br, r = .3, b = hasard(i); if (i % 9 === 0) { var m = b * 2 - 1; a = Math.round(y * 9) / 9 * 4.2; y = Math.round(y * 9) / 9; return [Math.cos(a) * r * m, y, Math.sin(a) * r * m, .9]; } return [Math.cos(a) * r + (b - .5) * .05, y + (hasard(i + 7e4) - .5) * .04, Math.sin(a) * r + (hasard(i + 2e4) - .5) * .05, br ? .1 : .7]; },
      tunnel: function (i) { var a = hasard(i) * PI2, z = hasard(i + 4e4) * 5 - 3.2, r = 1.25 + Math.sin(z * 3) * .12; return [Math.cos(a) * r, Math.sin(a) * r, z, borne((z + 3) / 5)]; },
      cube: function (i) { var f = i % 6, a = hasard(i) * 2 - 1, b = hasard(i + 6e4) * 2 - 1, s = f % 2 ? 1 : -1, g = 9; a = Math.round(a * g) / g; var p = f < 2 ? [s, a, b] : f < 4 ? [a, s, b] : [a, b, s]; return [p[0] * .7, p[1] * .7, p[2] * .7, f / 6]; }
    };
    var cache = {};
    function remplir(f) { var p = new Float32Array(N * 4); for (var i = 0; i < N; i++) { var q = f(i); p[i * 4] = q[0]; p[i * 4 + 1] = q[1]; p[i * 4 + 2] = q[2]; p[i * 4 + 3] = q[3]; } return p; }
    /** Points tirés d'une image : plus la zone est claire (ou opaque pour un texte), plus elle en reçoit */
    function image(dessin, w, h, texte) {
      var c = D.createElement('canvas'), x = c.getContext('2d', { willReadFrequently: true }), g = texte ? 520 : 150; c.width = g; c.height = Math.max(8, Math.round(g * h / w)); dessin(x, c.width, c.height);
      var d; try { d = x.getImageData(0, 0, c.width, c.height).data; } catch (e) { return null; }   // photo d'un autre site : illisible
      var L = [], somme = 0, m = Math.max(w, h);
      for (var i = 0; i < d.length; i += 4) { var v = texte ? (d[i + 3] > 120 ? 1 : 0) : Math.pow((d[i] * .3 + d[i + 1] * .59 + d[i + 2] * .11) / 255, 1.3) + .06; if (!texte) { var px = (i / 4 % c.width) / c.width - .5, py = Math.floor(i / 4 / c.width) / c.height - .45; v *= borne((.56 - Math.hypot(px, py)) * 7); } somme += v; L.push(somme); }
      if (somme < 10) { return null; }
      var p = new Float32Array(N * 4), j = 0;
      for (var n = 0; n < N; n++) {
        var but = (n + hasard(n)) / N * somme; while (j < L.length - 1 && L[j] < but) { j++; }
        var X = (j % c.width + hasard(n + 1e4)) / c.width, Y = (Math.floor(j / c.width) + hasard(n + 2e4)) / c.height, lum = (d[j * 4] * .3 + d[j * 4 + 1] * .59 + d[j * 4 + 2] * .11) / 255, q = ((n * 7919) % N) * 4;   // mélangés : les points se croisent
        p[q] = (X * 2 - 1) * w / m; p[q + 1] = (1 - Y * 2) * h / m; p[q + 2] = texte ? (hasard(n) - .5) * .05 : (lum - .5) * .22; p[q + 3] = texte ? X : -.05 - lum;
      }
      return p;
    }
    function forme(el) {
      var n = el.getAttribute('data-p');
      if (n === 'portrait') {
        var im = el.querySelector('img'); if (!im.complete || !im.naturalWidth) { return points('sphere'); }
        if (cache.portrait === undefined) { var r = el.getBoundingClientRect(); cache.portrait = image(function (x, w, h) { var s = Math.max(w / im.naturalWidth, h / im.naturalHeight), iw = im.naturalWidth * s, ih = im.naturalHeight * s; x.drawImage(im, (w - iw) / 2, (h - ih) * .25, iw, ih); }, r.width, r.height); }
        return cache.portrait || points('noeud');
      }
      if (n === 'nom') {
        if (!cache.nom) { var b = el.getBoundingClientRect(), st = getComputedStyle(el); cache.nom = image(function (x, w, h) { x.font = st.fontWeight + ' ' + parseFloat(st.fontSize) * w / b.width + 'px ' + st.fontFamily; if ('letterSpacing' in x) { x.letterSpacing = parseFloat(st.letterSpacing) * w / b.width + 'px'; } x.textAlign = 'center'; x.textBaseline = 'middle'; var li = tous('span', el), hl = parseFloat(st.lineHeight) * w / b.width; if (!li.length) { li = [el]; } li.forEach(function (s, i) { x.fillText(s.textContent, w / 2, h / 2 + (i - (li.length - 1) / 2) * hl); }); }, b.width, b.height, true); }
        return cache.nom || points('vague');
      }
      return points(n);
    }
    function points(n) { return cache[n] || (cache[n] = remplir(F[n] || F.sphere)); }

    var VS = 'attribute vec4 a,b;attribute float r;uniform float m,t,k,al,dv;uniform vec2 ta,tb,ca,cb,rot,ec,pt;uniform vec2 onde;varying vec4 v;varying float g;' +
      'vec3 tourne(vec3 p,float s){float c=cos(s),n=sin(s);p=vec3(p.x*c+p.z*n,p.y,-p.x*n+p.z*c);return p;}' +
      'void main(){vec3 A=a.xyz,B=b.xyz;A.y+=onde.x*(sin(A.x*3.+t*.9)*.12+sin(A.z*4.+t*1.3)*.09);B.y+=onde.y*(sin(B.x*3.+t*.9)*.12+sin(B.z*4.+t*1.3)*.09);' +
      'A=tourne(A,rot.x);B=tourne(B,rot.y);float q=smoothstep(0.,1.,clamp((m-r*.35)/.65,0.,1.)),d=q*(1.-q)*4.;' +
      'vec3 P=mix(A,B,q);P+=d*.34*vec3(sin(r*40.+t*.7),cos(r*70.+t*.6),sin(r*90.));P+=.006*vec3(sin(t+r*60.),cos(t*1.2+r*80.),0.);' +
      'float per=2.6/max(.35,2.6-P.z);vec2 S=mix(ta,tb,q),C=mix(ca,cb,q);vec2 e=C+P.xy*S*per/ec;' +
      'vec2 f=e-pt;f.x*=ec.x/ec.y;float l=length(f);e+=normalize(f+.0001)*vec2(ec.y/ec.x,1.)*max(0.,.22-l)*.35;' +
      'gl_Position=vec4(e,0.,1.);gl_PointSize=(1.5+r*r*2.6)*k*clamp(per,.5,2.4)*(1.+d*.5);' +
      'float c=mix(a.w,b.w,q);g=al*clamp(per*per*.8,.16,1.)*(c<0.?.25-c*.95:.8);v=vec4(c<0.?.3+c*-.5:c,0.,0.,0.);}';
    var FS = 'precision mediump float;varying vec4 v;varying float g;uniform vec3 c1,c2;void main(){float d=length(gl_PointCoord-.5);if(d>.5)discard;float o=clamp(g,0.,1.)*smoothstep(.5,.2,d);gl_FragColor=vec4(mix(c1,c2,clamp(v.x,0.,1.))*o,o);}';
    function sh(t, s) { var o = gl.createShader(t); gl.shaderSource(o, s); gl.compileShader(o); return o; }
    var pr = gl.createProgram(); gl.attachShader(pr, sh(gl.VERTEX_SHADER, VS)); gl.attachShader(pr, sh(gl.FRAGMENT_SHADER, FS)); gl.linkProgram(pr);
    if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) { return null; }
    gl.useProgram(pr); gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE); gl.clearColor(0, 0, 0, 0);
    var U = {}; ['m', 't', 'k', 'al', 'ta', 'tb', 'ca', 'cb', 'rot', 'ec', 'pt', 'onde', 'c1', 'c2'].forEach(function (n) { U[n] = gl.getUniformLocation(pr, n); });
    var T = {}; ['a', 'b', 'r'].forEach(function (n) { T[n] = { b: gl.createBuffer(), l: gl.getAttribLocation(pr, n), d: null }; gl.enableVertexAttribArray(T[n].l); });
    function charger(n, d, s) { if (T[n].d === d) { return; } T[n].d = d; gl.bindBuffer(gl.ARRAY_BUFFER, T[n].b); gl.bufferData(gl.ARRAY_BUFFER, d, gl.STATIC_DRAW); gl.vertexAttribPointer(T[n].l, s, gl.FLOAT, false, 0, 0); }
    var al = new Float32Array(N); for (var i = 0; i < N; i++) { al[i] = hasard(i + 8e4); } charger('r', al, 1);
    function coul(n) { var s = D.createElement('i'); s.style.color = 'var(' + n + ')'; D.body.appendChild(s); var c = (getComputedStyle(s).color.match(/[\d.]+/g) || [94, 234, 212]).map(Number); s.remove(); return c; }
    var c1 = coul('--ac'), c2 = coul('--rose'); gl.uniform3f(U.c1, c1[0] / 255, c1[1] / 255, c1[2] / 255); gl.uniform3f(U.c2, c2[0] / 255, c2[1] / 255, c2[2] / 255);

    var S = tous('[data-p]').map(function (el) { return { el: el, p: el.getAttribute('data-p'), a: parseFloat(el.getAttribute('data-a') || '1'), suit: el.hasAttribute('data-suit'), sec: el.closest('section') }; });
    var img = D.querySelector('[data-p="portrait"] img'); if (img && !img.complete) { img.addEventListener('load', function () { cache.portrait = undefined; }); }
    var TOURNE = { sphere: 1, anneau: 1, noeud: .8, vague: 0, helice: 1.2, tunnel: 0, cube: .7, portrait: 0, nom: 0 };

    function cadre(s, pr) {
      var u = Math.min(W, H) / 2;
      if (s.suit) { var r = s.el.getBoundingClientRect(), z = s.p === 'anneau' ? Math.min(r.width * .5, W * .5) : Math.max(r.width, r.height) / 2; return { c: [(r.left + r.width / 2) / W * 2 - 1, 1 - (r.top + r.height / 2) / H * 2], t: z }; }
      if (s.p === 'sphere') { return { c: [0, -.98 + pr * .98], t: Math.max(u * 1.02, Math.min(W * .34, H * .62)) * (1 + pr * .5) }; }
      if (s.p === 'helice') { return { c: [0, 0], t: H * .5 }; }
      if (s.p === 'vague') { return { c: [0, -.25], t: Math.max(W, H) * .5 }; }
      if (s.p === 'tunnel') { return { c: [0, 0], t: Math.max(W, H) * .42 }; }
      return { c: [W > 900 ? .5 : 0, 0], t: u * .9 };
    }
    function taille() { k = Math.min(petit ? 2 : 1.75, window.devicePixelRatio || 1); W = window.innerWidth; H = toile.clientHeight || window.innerHeight; toile.width = W * k; toile.height = H * k; gl.viewport(0, 0, toile.width, toile.height); cache.nom = null; cache.portrait = undefined; }
    var px = 9, py = 9, abP = $('abP');
    function dessiner(t) {
      var h = window.innerHeight, i = 0;
      for (var j = 1; j < S.length; j++) { var tp = (S[j].suit ? S[j].el : S[j].sec).getBoundingClientRect().top; if (tp < h * .98) { i = j; } }
      var B = S[i], A = S[Math.max(0, i - 1)], bt = (B.suit ? B.el : B.sec).getBoundingClientRect().top, course = h * (B.suit ? .72 : .62);
      if (i === S.length - 1) { course = Math.min(course, Math.max(60, h * .98 - bt + D.documentElement.scrollHeight - h - window.scrollY - 30)); }   // le nom est formé quand la page s'arrête
      var m = i === 0 ? 1 : borne((h * .98 - bt) / course);
      var her = PF.avance($('hero'), h), ca = cadre(A, her), cb = cadre(B, her), s = t / 1000;
      charger('a', forme(A.el), 4); charger('b', forme(B.el), 4);
      gl.uniform1f(U.m, m); gl.uniform1f(U.t, s); gl.uniform1f(U.k, k); gl.uniform1f(U.al, (A.a + (B.a - A.a) * m) * 1.3);
      gl.uniform2f(U.ta, ca.t, ca.t); gl.uniform2f(U.tb, cb.t, cb.t); gl.uniform2f(U.ca, ca.c[0], ca.c[1]); gl.uniform2f(U.cb, cb.c[0], cb.c[1]);
      var tr = s * .16 + window.scrollY / 2400, inc = PF.pointeur.x * .25;
      gl.uniform2f(U.rot, TOURNE[A.p] ? tr * TOURNE[A.p] + inc : inc * .6, TOURNE[B.p] ? tr * TOURNE[B.p] + inc : inc * .6);
      gl.uniform2f(U.onde, A.p === 'vague' ? 1 : 0, B.p === 'vague' ? 1 : 0); gl.uniform2f(U.ec, W / 2, H / 2);
      if (PF.souris) { var ox = PF.pointeur.x * 2, oy = -PF.pointeur.y * 2; px = px > 5 ? ox : px + (ox - px) * .12; py = py > 5 ? oy : py + (oy - py) * .12; }
      gl.uniform2f(U.pt, px, py);
      gl.clear(gl.COLOR_BUFFER_BIT); gl.drawArrays(gl.POINTS, 0, N);
      if (abP) { var r = abP.getBoundingClientRect(); abP.style.setProperty('--vis', T.a.d && cache.portrait ? borne((h * .34 - r.top) / (h * .3)).toFixed(3) : 1); }   // les points dessinent le portrait, puis la vraie photo apparaît
    }
    toile.addEventListener('webglcontextlost', function (e) { e.preventDefault(); actif = false; toile.style.display = 'none'; D.documentElement.classList.remove('points'); if (abP) { abP.style.removeProperty('--vis'); } });
    var actif = true, avant = 0, lent = 0;
    PF.mesure(function () { taille(); });
    (function boucle(t) {
      if (!actif) { return; }
      if (!D.hidden && W) { dessiner(t); if (avant && t - avant > 50 && t - avant < 400) { lent++; } else if (lent > 0) { lent -= .2; } avant = t; if (lent > 40 && N > 2500) { N = Math.round(N * .6); lent = 0; cache = {}; T.a.d = T.b.d = null; } }   // appareil lent : moins de points
      requestAnimationFrame(boucle);
    })(performance.now());
    D.documentElement.classList.add('points');
    return true;
  }

  function globe() {
    var z = $('skZ'), li = z ? tous('li', z) : []; if (li.length < 4) { return; }
    var n = li.length, R = 0, H = 0, o = li.map(function (el, i) { return { el: el, y: 1 - 2 * (i + .5) / n, a: i * 2.39996 }; }), rot = 0, vit = 0, dy = window.scrollY;
    PF.mesure(function () { var w = z.clientWidth, f = Math.max(17, Math.min(34, w * .03 + 7)); H = Math.max(Math.min(w * .9, 420), Math.min(n, 26) * f * 1.45); z.style.setProperty('--ft', f.toFixed(1) + 'px'); z.style.setProperty('--hz', H.toFixed(0) + 'px'); R = Math.min(w * .3, 380); z.classList.add('globe'); });
    PF.boucle(z, function (t, d) {
      var y = window.scrollY; vit += ((y - dy) * .0011 - vit) * .1; dy = y; rot += d * .00022 + vit;
      o.forEach(function (p) { var r = Math.sqrt(1 - p.y * p.y) * .75 + .25, x = Math.sin(p.a + rot) * r, q = Math.cos(p.a + rot) * r, s = .78 + q * .26; p.el.style.transform = 'translate(-50%,-50%) translate3d(' + (x * R).toFixed(1) + 'px,' + ((.5 - p.y * .47) * H).toFixed(1) + 'px,0) scale(' + s.toFixed(3) + ')'; p.el.style.opacity = (.24 + borne((q + .9) / 1.8) * .76).toFixed(3); p.el.style.zIndex = Math.round(q * 50) + 60; });
    });
  }

  PF.pret(function () {
    PF.titres();
    if (PLEIN) { try { nuee(); } catch (e) { D.documentElement.classList.remove('points'); } globe(); }
    PF.vu(tous('.pi-c,.pc-i,.fo-c'), function (x) { x.classList.add('vu'); });
    if (PF.souris) { tous('.pi-c').forEach(function (c) { c.addEventListener('pointermove', function (e) { var r = c.getBoundingClientRect(); c.style.setProperty('--mx', e.clientX - r.left + 'px'); c.style.setProperty('--my', e.clientY - r.top + 'px'); }); }); }
    else if (PLEIN) { var pi = tous('.pi-c'); PF.defile(function (h) { pi.forEach(function (c) { var r = c.getBoundingClientRect(), q = borne((h - r.top) / (h + r.height)); c.style.setProperty('--mx', (q * 120 - 10).toFixed(0) + '%'); c.style.setProperty('--my', (100 - q * 100).toFixed(0) + '%'); c.style.setProperty('--lum', (1 - Math.abs(q - .5) * 1.6).toFixed(2)); }); }); }

    var pjS = $('pjS'), pj = tous('.pj-c');
    if (pjS) {
      var cad = pj.map(function (c) { var g = c.querySelector('.proj-gallery'); PF.ratio(g, .85, 1.7); return g; });
      PF.mesure(function () {
        var fixe = PLEIN && pj.length > 1 && window.innerHeight >= 560 && !pjS.querySelector('[data-ph-group]');
        pjS.classList.toggle('fixe', fixe); pjS.style.setProperty('--np', pj.length);
        pj.forEach(function (c) { if (!fixe) { c.style.cssText = ''; c.classList.remove('actif'); } });
      });
      PF.defile(function (h) {
        if (!pjS.classList.contains('fixe')) { return; }
        var n = pj.length, p = PF.avance(pjS, h) * (n - .3), a = Math.min(n - 1, Math.floor(p + .25));
        pj.forEach(function (c, i) {
          var d = p - i, s, o;                                             // d < 0 : au fond ; 0 → 0,6 : lisible ; ensuite : passe devant l'écran
          if (i === n - 1 && d > 0) { d = Math.min(d, .5); }
          if (d < 0) { var e = PF.doux(1 + d / .42); s = .22 + e * .78; o = e; } else if (d < .58) { s = 1 + d * .05; o = 1; } else { var f = borne((d - .58) / .36); s = 1.029 + f * f * 2.6; o = 1 - f; }
          c.style.transform = 'scale(' + s.toFixed(4) + ')'; c.style.opacity = o.toFixed(3); c.style.visibility = o < .01 ? 'hidden' : ''; c.style.zIndex = n - i; c.classList.toggle('actif', i === a);
        });
        PF.photo(cad[a], Math.floor(borne((p - a) / .58) * tous(':scope > img', cad[a]).length * .999));
      });
    }

    var av = $('av');
    if (av && PLEIN && PF.souris && PF.grand() && tous('.testi-card', av).length > 3 && !av.querySelector('.pfi,[data-ph-group]')) {
      tous('.av-k', av).forEach(function (c) {
        var l = tous('.testi-card', c), pas = l[l.length - 1].offsetTop + l[l.length - 1].offsetHeight + 18 - l[0].offsetTop;
        for (var t = 0; t < window.innerHeight + pas; t += pas) { l.forEach(function (x) { var y = x.cloneNode(true); y.setAttribute('aria-hidden', 'true'); c.appendChild(y); }); }
        c.style.setProperty('--pas', pas); c.style.setProperty('--nk', l.length);
      });
      av.classList.add('coule');
    }
  });
})();
