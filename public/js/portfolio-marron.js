/**
 * MODÈLE « MARRON » — mises en scène (D-065). Socle : portfolio-scene.js. Vue : resources/views/portfolio/templates/marron.php.
 *   ouverture   nuage d'images en profondeur : le défilement avance DANS le nuage, le nom recule et se trouble
 *   à propos    la photo s'agrandit, le texte passe du flou au net      compétences  les mots s'allument
 *   atouts      cartes empilées                                        parcours     l'année reste fixe à gauche
 *   projets     image fixe au centre qui change au défilement          formations   défilement horizontal
 *   avis        bande lente                                            contact      le nuage se referme autour du message
 */
(function () {
  'use strict';
  var D = document, PF = window.PF, $ = PF.$, tous = PF.tous, borne = PF.borne, MODE = PF.mode;

  var tuiles = []; try { tuiles = JSON.parse($('mrTuiles').textContent) || []; } catch (e) { tuiles = []; }
  function nuage(zone) {
    var hero = zone.hasAttribute('data-ouverture'), scene = zone.closest('section'), hote = zone.parentNode, texte = hote.querySelector('.hero-t,.in'), T = [], W, H, rx, ry, t0 = 0, angle = 0, cx = 0, cy = 0;
    if (!tuiles.length) { return; }
    function mesurer() {
      W = zone.clientWidth; H = zone.clientHeight;
      var petit = W < 700, larg = 0;
      tous('h1 span,.sec-title,.hero-b', texte).forEach(function (x) { larg = Math.max(larg, x.offsetWidth || 0); });
      rx = petit ? W * (hero ? .47 : .56) : Math.min(Math.max(larg / 2 + 90, W * .3), W * .4);
      ry = Math.max(petit ? H * .4 : H * .36, Math.min(texte.offsetHeight / 2 + (petit ? 34 : 60), H * .62));   // jamais sur le texte, même avec un nom très long
      var rangs = petit ? [7, 11, 14] : [8, 10, 12, 18], k = 0;
      if (T.length === rangs.reduce(function (a, b) { return a + b; }, 0)) { return; }
      zone.textContent = ''; T = [];
      rangs.forEach(function (nb, r) {
        for (var i = 0; i < nb; i++, k++) {
          var d = tuiles[k % tuiles.length], el = D.createElement('div'), loin = r === rangs.length - 1; el.className = 'tu';
          el.style.setProperty('--t', ((petit ? 48 : 78) + ((k * 37) % 5) * (petit ? 6 : 13) + r * (petit ? 6 : 12)) + 'px');
          if (d.i) {
            var im = new Image(); im.alt = ''; im.decoding = 'async'; im.style.objectPosition = ((k * 29) % 100) + '% ' + ((k * 53) % 100) + '%';
            el.style.visibility = 'hidden'; im.onload = function () { this.parentNode.style.visibility = ''; }; el.appendChild(im); im.src = d.i;
          } else { el.className += ' mot' + (k % 3 === 0 ? ' b' : ''); el.textContent = d.m; }
          zone.appendChild(el);
          // dernier rang : tuiles lointaines, invisibles au départ, qui arrivent du fond pendant la traversée
          T.push({ el: el, a: (i / nb) * Math.PI * 2 + r * .37, f: loin ? .7 + (i % 5) * .28 : 1 + r * .36 + ((k * 13) % 7) * .012, z: 1 - r * .12, v: 1 - r * .22, prof: loin ? 2.3 + (i % 6) * .4 : 1 + r * .12, loin: loin });
        }
      });
    }
    function dessiner(t, d) {
      var h = window.innerHeight, r = scene.getBoundingClientRect(), p = hero ? (scene.classList.contains('fixe') ? PF.avance(scene, h) : borne(-r.top / r.height) * .4) : 0, fin = hero ? 0 : borne(r.top / h);
      if (!t0) { t0 = t; }
      var e = MODE === 'full' && !PF.calme && hero ? 1 - Math.pow(1 - borne((t - t0) / 1900), 4) : 1;
      if (MODE === 'full') { angle += d * .000032; }
      cx += (PF.pointeur.x - cx) * .06; cy += (PF.pointeur.y - cy) * .06;
      var camera = p * 3.4;
      T.forEach(function (o) {
        var dist = o.prof - camera * (o.loin ? 1 : .42) - fin * .45;
        if (dist < .12) { o.el.style.opacity = 0; return; }
        var s = 1 / dist, ref = o.loin ? s : s * o.prof;               // perspective : plus près = plus grand et plus écarté
        var a = o.a + (angle + p * .35 - fin * .5 - (1 - e) * 1.1) * o.v, ec = (.3 + .7 * e) * ref;
        var x = Math.cos(a) * rx * o.f * ec + cx * 30 * ref, y = Math.sin(a) * ry * o.f * ec + cy * 20 * ref;
        o.el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0) rotate(' + (Math.sin(a * 2) * 17).toFixed(2) + 'deg) scale(' + Math.min(9, o.z * (.4 + .6 * e) * ref).toFixed(3) + ')';
        o.el.style.zIndex = Math.round(100 / dist);
        o.el.style.opacity = (e * borne((dist - .12) * 4) * (o.loin ? borne((2.3 - dist) * 1.6) : 1)).toFixed(3);
      });
      if (hero && MODE === 'full') {
        texte.style.transform = 'scale(' + (1 - p * .3).toFixed(4) + ')';
        texte.style.opacity = borne(1 - p * 2.1).toFixed(3); texte.style.filter = p > .02 ? 'blur(' + (p * 16).toFixed(1) + 'px)' : ''; texte.style.visibility = p > .5 ? 'hidden' : '';
      }
    }
    PF.mesure(function () { mesurer(); dessiner(performance.now(), 0); });
    PF.boucle(scene, dessiner);
  }

  PF.pret(function () {
    var hero = $('hero'); if (hero && MODE === 'full' && tuiles.length) { hero.classList.add('fixe'); }
    tous('[data-cercle]').forEach(nuage);
    PF.titres();

    /* ── photo de présentation ── */
    var abM = $('abM');
    if (abM) {
      var img = abM.querySelector('img');
      var cadrer = function () {
        if (!img.naturalWidth) { return; }
        var ratio = img.naturalWidth / img.naturalHeight;
        abM.style.setProperty('--ar', ratio < .95 ? 1.12 : Math.min(ratio, 1.9));
        abM.style.setProperty('--mw', Math.max(420, Math.round(img.naturalWidth * 1.35)) + 'px');   // une petite photo n'est pas étirée jusqu'au flou
      };
      if (img.complete) { cadrer(); } else { img.addEventListener('load', cadrer); }
      if (MODE === 'full') { PF.defile(function (h) { var r = abM.getBoundingClientRect(); if (r.bottom > -h && r.top < h * 2) { abM.style.setProperty('--p', borne((h - r.top) / (h * .5 + r.height * .5)).toFixed(4)); } }); }
    }
    var bio = $('abBio');
    if (bio && MODE === 'full') {
      var mb = PF.couper(bio), vus = 0; mb.forEach(function (w) { w.style.setProperty('--i', 0); });
      PF.defile(function (h) { var r = bio.getBoundingClientRect(), n = Math.ceil(borne((h * .86 - r.top) / (r.height + h * .3)) * mb.length); while (vus < n) { mb[vus++].classList.add('on'); } });
    }

    /* ── compétences ── */
    var sk = tous('#skL li');
    if (MODE === 'none') { sk.forEach(function (x) { x.classList.add('on'); }); }
    else if (sk.length) { PF.defile(function (h) { sk.forEach(function (x) { x.classList.toggle('on', x.getBoundingClientRect().top < h * .68); }); }); }

    /* ── atouts : une carte plus haute que l'écran ne se fixe pas ── */
    var pi = tous('.pi-c');
    if (pi.length) {
      PF.mesure(function () { pi.forEach(function (c) { c.classList.toggle('haut', MODE !== 'full' || c.offsetHeight > window.innerHeight - 170); }); });
      if (MODE === 'full') {
        PF.defile(function (h) {
          for (var i = 0; i < pi.length - 1; i++) {
            if (pi[i].classList.contains('haut')) { pi[i].style.removeProperty('--s'); continue; }
            pi[i].style.setProperty('--s', (1 - borne((h - pi[i + 1].getBoundingClientRect().top) / (h - 110)) * .05).toFixed(4));
          }
        });
      }
    }

    /* ── parcours : l'année affichée est celle de l'étape au milieu de l'écran ── */
    var pcA = $('pcA'), etp = tous('.pc-i');
    if (pcA && etp.length) {
      var sp = pcA.firstElementChild, an = null, att = 0;
      var plus = Math.max.apply(null, etp.map(function (x) { return (x.getAttribute('data-an') || '').length; }));
      pcA.style.setProperty('--fs', Math.max(2.6, Math.min(7, 62 / Math.max(4, plus))).toFixed(2) + 'vw');
      PF.defile(function (h) {
        var cur = etp[0]; etp.forEach(function (x) { if (x.getBoundingClientRect().top < h * .5) { cur = x; } });
        var v = cur.getAttribute('data-an') || '';
        if (v === an) { return; }
        if (an === null || MODE !== 'full') { sp.textContent = v; } else { pcA.classList.add('change'); clearTimeout(att); att = setTimeout(function () { sp.textContent = v; pcA.classList.remove('change'); }, 220); }
        an = v;
      });
    }

    /* ── projets ── */
    var pjS = $('pjS'), pj = tous('.pj-c');
    if (pjS) {
      var cadres = pj.map(function (c) { var g = c.querySelector('.proj-gallery'); PF.ratio(g, .75, 1.6); return g; }), no = $('pjNo');
      PF.mesure(function () {
        // titres de groupe ajoutés par la personne : la liste reste en défilement simple pour qu'ils gardent leur place
        var fixe = MODE === 'full' && PF.grand() && pj.length > 1 && !pjS.querySelector('[data-ph-group]');
        pjS.classList.toggle('fixe', fixe); pjS.style.setProperty('--np', pj.length);
        if (!fixe) { pj.forEach(function (c, i) { c.classList.remove('actif', 'avant', 'apres'); PF.photo(cadres[i], 0); }); }
      });
      PF.defile(function (h) {
        if (!pjS.classList.contains('fixe')) {   // téléphone : chaque image s'ouvre en entrant dans l'écran
          if (MODE === 'full') { cadres.forEach(function (g) { var q = g.getBoundingClientRect(); if (q.bottom > -h && q.top < h * 2) { g.style.setProperty('--p', borne((h - q.top) / (h * .55)).toFixed(3)); } }); }
          return;
        }
        var p = PF.avance(pjS, h) * pj.length, a = Math.min(pj.length - 1, Math.floor(p));
        pj.forEach(function (c, i) { c.classList.toggle('avant', i < a); c.classList.toggle('actif', i === a); c.classList.toggle('apres', i > a); });
        PF.photo(cadres[a], Math.floor((p - a) * tous(':scope > img', cadres[a]).length));
        no.textContent = (a + 1) + ' sur ' + pj.length;
      });
    }

    /* ── formations ── */
    var foS = $('foS');
    if (foS) {
      var fo = foS.querySelector('.fo'), dx = 0;
      PF.mesure(function () {
        foS.classList.remove('fixe'); dx = 0;
        if (MODE !== 'full' || !PF.grand()) { return; }
        foS.classList.add('fixe'); dx = Math.ceil(fo.scrollWidth - window.innerWidth);
        if (dx < 80 || fo.offsetHeight > window.innerHeight - 90) { foS.classList.remove('fixe'); dx = 0; } else { foS.style.setProperty('--dx', dx); }
      });
      PF.defile(function (h) { if (dx) { fo.style.setProperty('--x', (PF.avance(foS, h) * dx).toFixed(1)); } });
      // clavier : l'élément atteint reste à l'écran
      fo.addEventListener('focusin', function (e) { if (dx) { var c = e.target.closest('.fo-c'); foS.querySelector('.fo-v').scrollLeft = 0; window.scrollTo(0, window.scrollY + foS.getBoundingClientRect().top + Math.min(dx, c.offsetLeft - 60)); } });
    }

    /* ── avis ── */
    var av = $('av');
    if (av && MODE === 'full' && PF.souris && !av.querySelector('.pfi,[data-ph-group]') && tous('.testi-card', av).length > 2) { PF.bande(av, '.testi-card', 24); }
  });
})();
