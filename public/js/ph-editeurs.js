/**
 * PH_EDITEURS — comportements communs aux trois éditeurs (CV, lettre, portfolio), D-148.
 *   defiler(liste)         flèches ‹ › autour d'une rangée qui défile, molette et glisser à la souris ; au doigt : geste habituel
 *   passage(el, conteneur) pose .is-wrapped sur `el` quand il passe à la ligne : la feuille de style l'étire alors sur toute la largeur
 * Styles : public/css/ph-editeurs.css.
 */
(function () {
  'use strict';
  var win = window, doc = document;

  function fleche(sens, libelle, liste) {
    var b = doc.createElement('button');
    b.type = 'button'; b.className = 'ph-defile-b'; b.setAttribute('aria-label', libelle);
    b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="' + (sens < 0 ? '15 18 9 12 15 6' : '9 18 15 12 9 6') + '"/></svg>';
    b.addEventListener('click', function (e) {
      e.preventDefault(); e.stopPropagation();   // ce n'est pas un choix : la fenêtre reste ouverte (ph-choix.js)
      var dx = sens * Math.max(liste.clientWidth * 0.8, 120);
      if (liste.scrollBy) { liste.scrollBy({ left: dx, behavior: 'smooth' }); } else { liste.scrollLeft += dx; }
    });
    return b;
  }

  function defiler(liste) {
    if (!liste || !liste.parentNode) { return null; }
    if (liste._phDefile) { return liste._phDefile; }
    var cadre = doc.createElement('div'); cadre.className = 'ph-defile';
    liste.parentNode.insertBefore(cadre, liste);
    var avant = fleche(-1, 'Modèles précédents', liste), apres = fleche(1, 'Modèles suivants', liste);
    cadre.appendChild(avant); cadre.appendChild(liste); cadre.appendChild(apres);
    function maj() {
      var reste = liste.scrollWidth - liste.clientWidth;
      cadre.classList.toggle('is-court', reste <= 2);
      avant.disabled = liste.scrollLeft <= 2; apres.disabled = liste.scrollLeft >= reste - 2;
    }
    liste.addEventListener('scroll', maj, { passive: true });
    liste.addEventListener('wheel', function (e) {
      if (Math.abs(e.deltaY) <= Math.abs(e.deltaX) || liste.scrollWidth - liste.clientWidth <= 2) { return; }
      e.preventDefault(); liste.scrollLeft += e.deltaMode === 1 ? e.deltaY * 32 : e.deltaY;
    }, { passive: false });
    // Glisser à la souris ; le clic qui termine un glissement ne choisit rien
    var x0 = null, s0 = 0, glisse = false;
    liste.addEventListener('pointerdown', function (e) { if (e.pointerType === 'mouse' && e.button === 0) { x0 = e.clientX; s0 = liste.scrollLeft; glisse = false; } });
    win.addEventListener('pointermove', function (e) {
      if (x0 === null) { return; }
      if (!glisse && Math.abs(e.clientX - x0) > 6) { glisse = true; liste.classList.add('is-glisse'); }
      if (glisse) { liste.scrollLeft = s0 - (e.clientX - x0); }
    });
    win.addEventListener('pointerup', function () { x0 = null; liste.classList.remove('is-glisse'); setTimeout(function () { glisse = false; }, 0); });
    liste.addEventListener('dragstart', function (e) { e.preventDefault(); });
    liste.addEventListener('click', function (e) { if (glisse) { e.preventDefault(); e.stopPropagation(); } }, true);
    if (typeof win.ResizeObserver === 'function') { new win.ResizeObserver(maj).observe(liste); } else { win.addEventListener('resize', maj); }
    maj();
    return (liste._phDefile = { maj: maj });
  }

  function passage(el, conteneur) {
    var raf = 0;
    function voir() {
      var premier = conteneur.firstElementChild;
      el.classList.remove('is-wrapped');
      if (premier && premier !== el && el.firstChild) { el.classList.toggle('is-wrapped', el.offsetTop > premier.offsetTop + 4); }
    }
    function plusTard() { win.cancelAnimationFrame(raf); raf = win.requestAnimationFrame(voir); }
    if (typeof win.ResizeObserver === 'function') { new win.ResizeObserver(plusTard).observe(conteneur); } else { win.addEventListener('resize', plusTard); }
    plusTard();
    return plusTard;
  }

  /** Bouton « Traduire » : langue actuelle du document écrite en entier (« Portugais », jamais « PT »). */
  function langue(btn, mot, code, debut) {
    var nom = '';
    try { nom = new Intl.DisplayNames(['fr'], { type: 'language' }).of(code) || ''; } catch (e) { /* ancien navigateur : le code suffit */ }
    nom = nom && nom !== code ? nom.charAt(0).toUpperCase() + nom.slice(1) : String(code).toUpperCase();
    mot.textContent = nom; mot.classList.add('ph-langue');
    if (btn) { btn.title = debut + ' : ' + nom + '. Cliquez pour changer de langue.'; btn.setAttribute('aria-label', btn.title); }
  }

  win.PHEditeurs = { defiler: defiler, passage: passage, langue: langue };
})();
