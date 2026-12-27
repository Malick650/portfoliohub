/**
 * Fenêtre « prenez plutôt un plan » avant un paiement à l'unité (D-098).
 * PHConseil(donnees, payer) : donnees = App\Services\Billing\ConseilAbonnement::pour() ou null ; payer() ouvre le paiement à l'unité.
 * « Ignorer » appelle payer() DANS le clic : sinon le navigateur bloquerait la fenêtre de paiement. Texte seulement, aucun HTML des données.
 */
(function () {
  'use strict';
  var ignore = false, ouverte = null;

  function el(tag, cls, texte) {
    var e = document.createElement(tag);
    if (cls) { e.className = cls; }
    if (texte) { e.textContent = texte.replace(/(\d) (?=\d{3}\b|(?:[A-Z]{3,4}\b|€|\$|£))/g, '$1\u00a0'); }   // « 8 000 FCFA » ne se coupe jamais
    return e;
  }
  // Suivi : ne retarde et ne bloque jamais le paiement.
  function noter(d, choix) {
    try {
      window.fetch('/api/utilisateur/conseil-abonnement', { method: 'POST', keepalive: true, headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: d.type, id: d.id, choix: choix }) }).catch(function () {});
    } catch (e) {}
  }
  function prix(o, cls) {
    var b = el('div', 'phc-prix' + cls);
    b.appendChild(el('span', 'phc-nom', o.nom));
    b.appendChild(el('strong', '', o.prix));
    b.appendChild(el('span', 'phc-detail', o.detail));
    return b;
  }

  window.PHConseil = function (d, payer) {
    if (!d || ignore) { payer(); return; }
    if (ouverte) { return; }
    var avant = document.activeElement;
    var fond = el('div', 'phc-fond'), boite = el('div', 'phc');
    ouverte = fond;
    boite.setAttribute('role', 'dialog');
    boite.setAttribute('aria-modal', 'true');
    boite.setAttribute('aria-labelledby', 'phc-t');

    function fermer(rendre) {
      document.removeEventListener('keydown', clavier, true);
      fond.remove();
      ouverte = null;
      if (rendre && avant && avant.focus) { avant.focus(); }
    }
    function quitter() { noter(d, 'ferme'); fermer(true); }
    function continuer() { ignore = true; noter(d, 'ignore'); fermer(true); payer(); }
    function clavier(e) {
      if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); quitter(); return; }
      if (e.key !== 'Tab') { return; }
      var f = boite.querySelectorAll('button,a[href]'), un = f[0], der = f[f.length - 1];
      if (e.shiftKey && (document.activeElement === un || document.activeElement === boite)) { e.preventDefault(); der.focus(); }
      else if (!e.shiftKey && document.activeElement === der) { e.preventDefault(); un.focus(); }
    }

    var tete = el('div', 'phc-tete'), titre = el('h2', '', d.titre), croix = el('button', 'phc-croix', '×');
    titre.id = 'phc-t';
    croix.type = 'button';
    croix.setAttribute('aria-label', 'Fermer sans payer');
    croix.addEventListener('click', quitter);
    tete.appendChild(titre);
    tete.appendChild(croix);
    boite.appendChild(tete);

    var duo = el('div', 'phc-duo');
    var seul = prix(d.unite, '');   // toucher son propre prix = continuer avec ce prix
    seul.addEventListener('click', continuer);
    duo.appendChild(seul);
    duo.appendChild(prix(d.plan, ' is-plan'));
    boite.appendChild(duo);

    var liste = el('ul', 'phc-liste');
    (d.avantages || []).forEach(function (a) { liste.appendChild(el('li', '', a)); });
    boite.appendChild(liste);
    if (d.note) { boite.appendChild(el('p', 'phc-note', d.note)); }

    // Toujours à l'écran : sur téléphone, le contenu défile au-dessus des deux boutons.
    var pied = el('div', 'phc-pied');
    var oui = el('a', 'phc-b is-fort', d.accepter), non = el('button', 'phc-b', d.ignorer);
    oui.href = d.url;
    oui.addEventListener('click', function () { noter(d, 'accepte'); });
    non.type = 'button';
    non.addEventListener('click', continuer);
    pied.appendChild(oui);
    pied.appendChild(non);
    boite.appendChild(pied);

    boite.tabIndex = -1;
    fond.appendChild(boite);
    document.body.appendChild(fond);
    document.addEventListener('keydown', clavier, true);
    boite.focus();
    noter(d, null);
  };
})();
