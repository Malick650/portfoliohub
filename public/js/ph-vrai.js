/* Vrais modèles dans les cartes des pages publiques (D-105).
   Une carte porte data-vrai="adresse" : le modèle lui-même (du texte, pas une photo) y est affiché à sa taille d'origine puis réduit à la largeur
   de la carte, donc net partout, même agrandi. L'image de la carte ne sert que d'attente, et de secours sans script.
   - data-l : largeur d'origine en px (794 = feuille A4, 1440 = site sur ordinateur, 390 = site sur téléphone ; data-l-tel pour l'écran étroit).
   - data-defile : le contenu défile dans la carte, seul ou à la molette (portfolios).
   Les feuilles se chargent à l'approche de la carte, deux à la fois. Un portfolio, plus lourd et animé, n'est chargé que pour la carte devant
   (survolée, ou au centre sur téléphone) : un seul tourne à la fois, les autres montrent leur image en haute définition.
   Lien data-grand : ouvre le modèle dans une fenêtre par-dessus la page, sans quitter le site. */
(function () {
  'use strict';
  var calme = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var file = [], actifs = 0, pres = null;

  /* Téléphone (D-116) : les cartes gardent leur image, déjà deux fois et demie plus fine que l'écran. Un vrai site chargé et animé dans une carte
     pendant que le doigt fait défiler la page la faisait saccader. Le modèle vivant s'ouvre en grand, à l'appui. */
  function telephone() { return window.innerWidth <= 900; }
  function largeur(b) { return +(window.innerWidth <= 900 && b.getAttribute('data-l-tel') || b.getAttribute('data-l')) || 794; }
  function tailler(b) {
    var f = b.__vrai, l = largeur(b), w = b.clientWidth, h = b.clientHeight; if (!f || !w) { return; }
    var s = w / l;
    f.style.width = l + 'px'; f.style.height = Math.ceil(h / s) + 'px'; f.style.transform = 'scale(' + s.toFixed(5) + ')';
  }
  function suivant() {
    while (actifs < 2 && file.length) { charger(file.shift()); }
  }
  function charger(b) {
    if (b.__vrai || !b.__pres) { return; }
    var f = document.createElement('iframe'), fini = false; actifs++;
    f.className = 'vrai-page'; f.tabIndex = -1; f.setAttribute('aria-hidden', 'true'); f.setAttribute('scrolling', 'no'); f.title = '';
    // Feuille : aucun script. Portfolio : ses propres animations, sans pouvoir ouvrir de page ni changer celle-ci.
    f.setAttribute('sandbox', b.hasAttribute('data-defile') ? 'allow-same-origin allow-scripts' : 'allow-same-origin');
    function pret() { if (fini) { return; } fini = true; actifs--; suivant(); }
    f.addEventListener('load', function () {
      var d = null; try { d = f.contentDocument; } catch (e) { /* page refusée : l'image reste */ }
      if (d && d.body && d.body.children.length) {
        var voir = function () { f.classList.add('est-la'); if (b.__joue) { jouer(b, true); } };
        if (d.fonts && d.fonts.ready) { d.fonts.ready.then(voir, voir); } else { voir(); }
      }
      pret();
    });
    setTimeout(pret, 6000);                                       // une page lente ne bloque pas les suivantes
    b.__vrai = f; tailler(b); f.src = b.getAttribute('data-vrai'); b.appendChild(f);   // adresse avant l'ajout : sinon le navigateur annonce d'abord une page vide
  }
  function retirer(b) {
    var f = b.__vrai; if (!f) { return; }
    arreter(b); f.classList.remove('est-la'); b.__vrai = null; setTimeout(function () { f.remove(); }, 350);
  }

  /* ── Défilement du contenu dans la carte ─────────────────────────────── */
  function fenetre(b) { try { return b.__vrai && b.__vrai.classList.contains('est-la') ? b.__vrai.contentWindow : null; } catch (e) { return null; } }
  function reste(w) { return w.document.documentElement.scrollHeight - w.innerHeight - w.scrollY; }
  function aller(w, y) { w.scrollTo({ top: y, behavior: 'instant' }); }
  function arreter(b) { cancelAnimationFrame(b.__anim); b.__anim = 0; }
  /** Portfolio avec son film (D-118) : prêt avant l'arrivée de la souris, il part tout de suite. Le site vivant s'ouvre en grand, au clic. */
  function film(b) {
    if (!b.__film) {
      var v = b.__film = document.createElement('video');
      v.className = 'vrai-film'; v.muted = v.playsInline = true; v.setAttribute('muted', ''); v.setAttribute('playsinline', ''); v.preload = 'auto'; v.tabIndex = -1; v.setAttribute('aria-hidden', 'true'); v.disablePictureInPicture = true;
      v.addEventListener('playing', function () { if (b.__joue) { v.classList.add('est-la'); } });
      v.src = b.getAttribute('data-film'); b.appendChild(v);
    }
    return b.__film;
  }
  function jouerFilm(b, oui) {
    b.__joue = oui; if (calme) { return; }
    var v = film(b), p;
    if (!oui) { v.pause(); v.classList.remove('est-la'); return; }
    if (v.currentTime > 0) { v.currentTime = 0; }
    p = v.play(); if (p && p.catch) { p.catch(function () { /* lecture refusée : l'image reste */ }); }
  }
  /** Carte devant (oui) : elle attend un instant, puis descend doucement jusqu'en bas. Carte quittée (non) : son image revient. */
  function jouer(b, oui) {
    if (telephone()) { return; }
    if (b.hasAttribute('data-film')) { jouerFilm(b, oui); return; }
    b.__joue = b.__pres = oui; arreter(b);
    if (!oui) { retirer(b); return; }
    if (!b.__vrai) { charger(b); return; }                         // rappelé par charger() quand la page est prête
    var w = fenetre(b); if (!w) { return; }
    if (calme) { return; }
    var debut = 0, avant = 0, y = w.scrollY;
    function pas(t) {
      if (!debut) { debut = avant = t; }
      if (t - debut > 1100) { y += Math.min(60, t - avant) * 0.32; aller(w, y); }   // 320 px par seconde à la taille d'origine
      avant = t;
      if (reste(w) > 1) { b.__anim = requestAnimationFrame(pas); }
    }
    b.__anim = requestAnimationFrame(pas);
  }
  function molette(b, e) {
    var w = fenetre(b); if (!w || !b.__joue || e.ctrlKey) { return; }
    if (e.deltaY > 0 ? reste(w) <= 1 : w.scrollY <= 0) { return; }        // au bout : la page reprend son défilement
    e.preventDefault(); arreter(b);
    aller(w, w.scrollY + e.deltaY * (e.deltaMode === 1 ? 24 : 1) / Math.max(0.3, b.clientWidth / largeur(b)));
  }

  /* ── Fenêtre « en grand » ────────────────────────────────────────────── */
  var dlg = null, retour = false;
  function fermer() { if (dlg && dlg.open) { dlg.close(); } }
  function ouvrir(a) {
    if (!dlg) {
      dlg = document.createElement('dialog'); dlg.className = 'vrai-dlg'; dlg.setAttribute('aria-labelledby', 'vraiNom');
      dlg.innerHTML = '<div class="vrai-barre"><b id="vraiNom"></b><a class="vrai-creer"></a><button type="button" class="vrai-fermer">Fermer</button></div><div class="vrai-corps"></div>';
      document.body.appendChild(dlg);
      dlg.querySelector('.vrai-fermer').addEventListener('click', fermer);
      dlg.addEventListener('click', function (e) { if (e.target === dlg) { fermer(); } });
      dlg.addEventListener('close', function () {
        dlg.querySelector('.vrai-corps').textContent = ''; document.documentElement.classList.remove('vrai-ouvert');
        if (retour) { retour = false; history.back(); }
      });
      window.addEventListener('popstate', function () { if (retour) { retour = false; fermer(); } });   // bouton « Retour » du téléphone : ferme la fenêtre, reste sur la page
    }
    var corps = dlg.querySelector('.vrai-corps'), creer = dlg.querySelector('.vrai-creer'), f = document.createElement('iframe'), feuille = a.getAttribute('data-grand') === 'feuille';
    dlg.querySelector('#vraiNom').textContent = a.getAttribute('data-nom') || '';
    creer.textContent = a.getAttribute('data-creer') || ''; creer.href = a.getAttribute('data-creer-lien') || '#';
    dlg.classList.toggle('est-feuille', feuille);
    f.title = a.getAttribute('data-nom') || 'Modèle'; f.setAttribute('sandbox', feuille ? 'allow-same-origin' : 'allow-same-origin allow-scripts allow-popups');
    corps.textContent = ''; corps.appendChild(f);
    if (feuille) {
      var poser = function () {
        var d = f.contentDocument; if (!d || !d.body) { return; }
        var s = Math.min(1.25, corps.clientWidth / 794), h = Math.max(1123, d.body.scrollHeight);
        f.style.width = '794px'; f.style.height = h + 'px'; f.style.transform = 'scale(' + s + ')';
        f.style.marginLeft = Math.max(0, (corps.clientWidth - 794 * s) / 2) + 'px'; f.style.marginBottom = h * (s - 1) + 'px';
      };
      f.addEventListener('load', poser); window.addEventListener('resize', function () { if (f.isConnected) { poser(); } });
    }
    f.src = a.getAttribute('data-adresse');
    document.documentElement.classList.add('vrai-ouvert'); dlg.showModal();
    history.pushState({ vrai: 1 }, ''); retour = true;
  }

  function lancer() {
    document.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a[data-grand]');
      if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || !window.HTMLDialogElement) { return; }
      e.preventDefault(); ouvrir(a);
    });
    if (!window.IntersectionObserver) { return; }
    pres = new IntersectionObserver(function (x) {
      x.forEach(function (o) {
        var b = o.target, c = navigator.connection;
        if (b.hasAttribute('data-film')) { if (o.isIntersecting && ! calme && !(c && c.saveData)) { film(b); } return; }
        b.__pres = o.isIntersecting;
        if (o.isIntersecting) { if (!b.__vrai && file.indexOf(b) < 0) { file.push(b); } }
      });
      suivant();
    }, { rootMargin: '60% 0px 60% 0px' });
    document.querySelectorAll('[data-vrai]').forEach(suivre);
  }
  function suivre(b) {
    if (!pres || telephone()) { return; }
    if (b.hasAttribute('data-film')) { pres.observe(b); return; }
    if (!b.hasAttribute('data-defile')) { pres.observe(b); }
    if (window.ResizeObserver) { new ResizeObserver(function () { tailler(b); }).observe(b); }
    if (b.hasAttribute('data-defile')) { b.parentNode.addEventListener('wheel', function (e) { molette(b, e); }, { passive: false }); }
  }
  window.PHVrai = { suivre: suivre, jouer: jouer, ouvrir: ouvrir, fermer: fermer };
  // La page d'abord : les modèles se chargent quand tout le reste est affiché.
  if (document.readyState === 'complete') { lancer(); } else { window.addEventListener('load', lancer); }
})();
