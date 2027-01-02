/* Centre de commandement (D-095) : la page se redessine toute seule, sans rechargement. Direct toutes les 5 s, chiffres toutes les 60 s, rien quand l'onglet est caché. */
(function () {
  'use strict';
  var $ = function (i) { return document.getElementById(i); }, jeton = document.querySelector('meta[name=csrf-token]').content;
  var E = { periode: '30j', du: '', au: '', mode: 'live', courbe: 'ventes', filtre: '', tableau: false, c: null, d: null, vus: null, onglet: 'ensemble' };
  try { var g = JSON.parse(localStorage.getItem('ph_commande') || '{}'); ['periode', 'du', 'au', 'mode', 'courbe'].forEach(function (k) { if (typeof g[k] === 'string') { E[k] = g[k]; } }); } catch (e) {}
  function garder() { try { localStorage.setItem('ph_commande', JSON.stringify({ periode: E.periode, du: E.du, au: E.au, mode: E.mode, courbe: E.courbe })); } catch (e) {} }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function nb(n) { return Math.round(n || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0'); }
  /* Montant : autant de décimales que la devise choisie. */
  function ar(n) {
    var v = (E.c && E.c.ventes) || {}, x = Number(n || 0), p = Math.abs(x).toFixed(v.decimales || 0).split('.'), m = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, v.devant ? ',' : '\u00a0');
    return (x < 0 ? '-' : '') + (v.devant || '') + m + (p[1] ? (v.devant ? '.' : ',') + p[1] : '') + (v.devant ? '' : ' ' + (v.devise || ''));
  }
  function s(n) { return n > 1 ? 's' : ''; }
  function dire(m, ok) { if (typeof window.showToast === 'function') { window.showToast(m, ok ? 'success' : 'error'); } }
  function envoyer(b, delai) {
    var a = new AbortController(), t = setTimeout(function () { a.abort(); }, delai || 15000);
    return fetch(location.pathname, { method: 'POST', credentials: 'same-origin', signal: a.signal, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': jeton, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(b) })
      .then(function (r) { if (r.status === 401 || r.status === 419) { location.reload(); } return r.json(); }).catch(function () { return { success: false, message: 'Connexion au site perdue. Nouvel essai automatique.', coupe: true }; }).then(function (r) { clearTimeout(t); return r; });
  }
  /* Une zone n'est redessinée que si son contenu change : la lecture et le défilement ne sautent pas. */
  function poser(id, h) { var z = $(id); if (z && z.__h !== h) { z.__h = h; var y = z.scrollTop; z.innerHTML = h; z.scrollTop = y; } }
  var vide = function (t) { return '<p class="cc-vide">' + t + '</p>'; };

  /* ───────── En direct ───────── */
  var APP = { mobile: 'Téléphone', tablet: 'Tablette', desktop: 'Ordinateur' };
  function dessinerDirect() {
    var d = E.d, graves = d.alertes.filter(function (a) { return a.niveau === 'grave'; }).length, n = d.alertes.length;
    $('ccEtat').setAttribute('data-etat', graves ? 'grave' : (n ? 'attention' : 'bon'));
    $('ccPhrase').textContent = graves ? (graves > 1 ? graves + ' urgences à traiter' : 'Une urgence à traiter') : (n ? (n > 1 ? n + ' points à regarder' : 'Un point à regarder') : 'Tout est calme');
    var e = d.enligne;
    $('ccSous').textContent = (e.membres + e.visiteurs) + ' personne' + s(e.membres + e.visiteurs) + ' sur le site, à jour à ' + d.heure;
    poser('ccAlertes', d.alertes.map(function (a) {
      return '<div class="cc-alerte"><div><b>' + esc(a.titre) + '</b><span>' + esc(a.texte) + '</span></div><span class="cc-marque ' + (a.niveau === 'grave' ? 'grave' : '') + '">' + (a.niveau === 'grave' ? 'Urgent' : 'À regarder') + '</span>'
        + (a.action.type === 'aller' ? '<a class="cc-btn" href="' + esc(a.action.valeur) + '">' + esc(a.action.label) + '</a>' : (a.action.type === 'bloquer' ? (a.action.valeur === d.mon_ip ? '<span class="cc-info">C’est votre propre adresse</span>' : '<button type="button" class="cc-btn cc-btn--plein" data-bloquer="' + esc(a.action.valeur) + '" data-h="24">' + esc(a.action.label) + '</button>')
          : '<a class="cc-btn" href="#' + esc(a.action.valeur) + '">' + esc(a.action.label) + '</a>')) + '</div>';
    }).join(''));
    $('ccNbEnLigne').textContent = e.membres + ' membre' + s(e.membres) + ', ' + e.visiteurs + ' visiteur' + s(e.visiteurs);
    poser('ccEnLigne', e.liste.map(function (p) {
      return '<div class="cc-ligne"><b>' + esc(p.nom) + (p.admin ? ' (administration)' : '') + '</b><span class="cc-d">arrivée ' + esc(p.depuis) + '</span><small>Page ' + esc(p.page) + ', ' + p.pages + ' page' + s(p.pages) + ' vue' + s(p.pages) + '</small><small>'
        + esc([APP[p.appareil], p.navigateur, p.pays, p.source ? 'origine ' + p.source : '', p.ip].filter(Boolean).join(', ')) + '</small></div>';
    }).join('') || vide('Personne pour le moment.'));
    dessinerFil();
    poser('ccSuspects', d.suspects.map(function (x) {
      return '<div class="cc-suspect"><div><b>' + esc(x.ip) + '</b><small>' + x.nb + ' tentative' + s(x.nb) + ', dernière ' + esc(x.dernier) + '</small><span class="cc-marque ' + (x.gravite >= 3 ? 'grave' : '') + '">' + (x.gravite >= 3 ? 'Dangereux' : (x.gravite === 2 ? 'Suspect' : 'À surveiller')) + '</span></div>'
        + '<div>' + esc(x.genres.join(', ')) + '<small>' + esc(x.chemins.join('  ')) + '</small>' + (x.comptes ? '<small>Attention : ' + x.comptes + ' compte' + s(x.comptes) + ' du site utilise' + (x.comptes > 1 ? 'nt' : '') + ' aussi cette adresse.</small>' : '') + '</div>'
        + '<div class="cc-acts">' + (x.bloquee ? '<span class="cc-marque bon">Bloquée jusqu’au ' + esc(x.bloquee) + '</span>' : (x.ip === d.mon_ip ? '<span class="cc-info">Votre adresse</span>'
          : '<select aria-label="Durée du blocage"><option value="1">1 heure</option><option value="24" selected>24 heures</option><option value="168">7 jours</option></select><button type="button" class="cc-btn" data-bloquer="' + esc(x.ip) + '">Bloquer</button>')) + '</div></div>';
    }).join('') || vide('Aucune adresse suspecte depuis 24 heures.'));
    poser('ccCibles', d.cibles.length ? barres(d.cibles.map(function (x) { return { nom: x.chemin, val: x.nb }; })) : vide('Aucun fichier interdit demandé cette semaine.'));
    poser('ccBloquees', d.bloquees.map(function (x) { return '<div class="cc-ligne"><b>' + esc(x.ip) + '</b><button type="button" class="cc-btn" data-debloquer="' + esc(x.ip) + '">Débloquer</button><small>Jusqu’au ' + esc(x.jusqu_au) + '</small></div>'; }).join('') || vide('Aucune.'));
    // Mots de passe et codes essayés, par adresse puis par compte visé (D-187)
    [['ccEssaisIp', 'ip'], ['ccEssaisCible', 'cible']].forEach(function (c) {
      poser(c[0], ((d.essais || {})[c[1]] || []).map(function (x) {
        var act = c[1] !== 'ip' ? '' : (x.bloquee ? '<span class="cc-marque bon">Bloquée</span>' : (x.nom === d.mon_ip ? '<span class="cc-info">Votre adresse</span>' : '<button type="button" class="cc-btn" data-bloquer="' + esc(x.nom) + '" data-h="24">Bloquer</button>'));
        return '<div class="cc-ligne"><b>' + esc(x.nom) + '</b>' + (act || '<span class="cc-d">' + esc(x.dernier) + '</span>') + '<small>' + x.nb + ' essai' + s(x.nb) + ' refusé' + s(x.nb) + (!x.autres ? '' : c[1] === 'ip' ? ', ' + x.autres + ' compte' + s(x.autres) + ' visé' + s(x.autres) : ', depuis ' + x.autres + ' adresse' + s(x.autres)) + (act ? ', ' + esc(x.dernier) : '') + '</small>'
          + (x.limites.length ? '<small>Limite atteinte : ' + esc(x.limites.join(' ; ')) + '</small>' : '') + '</div>';
      }).join('') || vide('Aucun essai refusé depuis 24 heures.'));
    });
    poser('ccConnexions', d.connexions.map(function (x) {
      return '<div class="cc-ligne' + (x.ok ? '' : ' grave') + '"><b>' + esc(x.nom) + '</b><time title="' + esc(x.date) + '">' + esc(x.date) + '</time><small>' + (x.ok ? 'Connexion réussie' : 'Connexion refusée' + (x.nb > 1 ? ' ' + x.nb + ' fois' : '')) + (x.admin ? ', administration' : '') + (x.email ? ', ' + esc(x.email) : '') + '</small><small>' + esc([x.appareil, x.ip].filter(Boolean).join(', ')) + '</small></div>';
    }).join('') || vide('Aucune connexion enregistrée. Elles apparaîtront ici dès la prochaine.'));
    poser('ccSante', d.sante.map(function (x) {
      return '<div class="cc-ligne"><b>' + esc(x.nom) + '</b><span class="cc-marque ' + (x.etat === 'attention' ? '' : x.etat) + '">' + (x.etat === 'bon' ? 'Bon' : (x.etat === 'grave' ? 'Arrêté' : 'À regarder')) + '</span><small>' + esc(x.texte) + (x.lien ? '. <a href="' + esc(x.lien) + '">Ouvrir</a>' : '') + '</small></div>';
    }).join(''));
  }
  function dessinerFil() {
    var l = E.d.fil.filter(function (x) { return !E.filtre || x.famille === E.filtre; }).slice(0, 60), avant = E.vus;
    poser('ccFil', l.map(function (x) {
      var k = x.t + x.titre + x.texte;
      return '<div class="cc-ligne' + (x.famille === 'attaque' && x.gravite >= 2 ? ' grave' : '') + (avant && !avant[k] ? ' neuf' : '') + '"><b>' + esc(x.titre) + '</b><time title="' + esc(x.heure) + '">' + esc(x.ilya) + '</time><small>' + esc(x.texte) + '</small></div>';
    }).join('') || vide('Rien dans cette catégorie.'));
    E.vus = {}; E.d.fil.forEach(function (x) { E.vus[x.t + x.titre + x.texte] = 1; });
  }
  var enDirect = false;
  function direct(force) {
    if (enDirect || (document.hidden && !force)) { return Promise.resolve(); }
    enDirect = true;
    return envoyer({ action: 'direct' }).then(function (r) {
      enDirect = false; $('cc').classList.toggle('cc-coupe', !r.success);
      if (r.success) { E.d = r; dessinerDirect(); } else { $('ccSous').textContent = r.message || 'Lecture impossible.'; }
    });
  }

  /* ───────── Chiffres ───────── */
  function table(t, l) { return '<table class="cc-table">' + (t.length ? '<thead><tr>' + t.map(function (x) { return '<th>' + esc(x) + '</th>'; }).join('') + '</tr></thead>' : '') + '<tbody>' + l.map(function (r) { return '<tr>' + r.map(function (x) { return '<td>' + esc(x) + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table>'; }
  function va(n) { return E.courbe === 'ventes' ? ar(n) : nb(n); }
    function evol(x) {
    if (x.evolution === null) { return '<em>' + (x.total_avant ? '' : 'rien à comparer') + '</em>'; }
    if (x.evolution === 0) { return '<em>stable</em>'; }
    var mieux = E.sens === 'attaques' ? x.evolution < 0 : x.evolution > 0;
    return '<em class="' + (mieux ? 'haut' : 'bas') + '">' + (x.evolution > 0 ? '+' : '−') + nb(Math.abs(x.evolution)) + ' % sur la période d’avant</em>';
  }
  function dessinerChiffres() {
    var c = E.c, v = c.ventes, a = c.ventes_avant; $('ccPeriodeNom').textContent = c.periode.nom;
    poser('ccTuiles', Object.keys(c.courbes).map(function (k) { E.sens = k; var x = c.courbes[k]; return '<button type="button" class="cc-tuile" data-c="' + k + '" aria-pressed="' + (k === E.courbe) + '"><small>' + esc(x.nom) + '</small><b>' + (k === 'ventes' ? ar(x.total) : nb(x.total)) + '</b>' + evol(x) + '</button>'; }).join(''));
    if (E.onglet === 'ensemble') { graphe(); }
    var argent = function (l) { return l.map(function (x) { return { nom: x.nom, val: x.montant, dit: ar(x.montant), note: x.nb ? x.nb + ' vente' + s(x.nb) : '' }; }); }, simple = function (l) { return l.map(function (x) { return { nom: APP[x.nom] || x.nom, val: x.nb }; }); };
    poser('ccVentes', gros([[E.mode === 'live' ? 'Argent encaissé' : 'Argent d’essai (fictif)', ar(v.ca), 'avant : ' + ar(a.ca)], ['Paiements reçus', nb(v.nb), 'avant : ' + nb(a.nb)], ['Paiement moyen', ar(v.panier), nb(v.payeurs) + ' client' + s(v.payeurs)],
      ['Tentatives réussies', v.reussite === null ? '–' : v.reussite + ' %', v.essais ? nb(v.nb) + ' sur ' + nb(v.essais) : 'aucune tentative', v.reussite !== null && v.reussite < 50 ? 'attention' : ''], ['Frais de Moneroo', ar(v.frais), '']]));
    poser('ccFormules', barres(argent(v.par_plan), 'Aucun abonnement vendu sur cette période.')); poser('ccTypes', barres(argent(v.par_type), 'Aucune vente sur cette période.')); poser('ccMoyens', barres(argent(v.par_moyen), 'Aucun paiement sur cette période.'));
    poser('ccAbonnes', barres([{ nom: 'Abonnés en cours', val: c.abonnes.actifs }, { nom: 'Se terminent sous 7 jours', val: c.abonnes.bientot }, { nom: 'Comptes gratuits', val: c.abonnes.gratuits }]));
    var t = c.trafic, vi = c.courbes.visiteurs;
    poser('ccVisites', gros([['Visiteurs', nb(vi.total), 'avant : ' + nb(vi.total_avant)], ['Pages vues', nb(t.pages), virg(t.par_visite) + ' par visite'], ['Visites de portfolios', nb(t.vues_portfolio), 'pages publiques'], ['Visites de CV', nb(t.vues_cv), 'pages publiques'], ['Inscriptions', nb(c.courbes.inscriptions.total), 'avant : ' + nb(c.courbes.inscriptions.total_avant)]])
      + (t.debut ? '<p class="cc-info">Visiteurs comptés depuis le ' + esc(t.debut) + '. Les robots ne sont pas comptés.</p>' : ''));
    poser('ccSources', barres(simple(t.sources), 'Pas encore de visite.')); poser('ccPays', barres(simple(t.pays), 'Pas encore de visite.')); poser('ccEntrees', barres(simple(t.entrees), 'Pas encore de visite.')); poser('ccAppareils', barres(simple(t.appareils), 'Pas encore de visite.'));
    poser('ccDocs', barres([{ nom: 'CV', val: c.contenus.cv }, { nom: 'Lettres', val: c.contenus.lettres }, { nom: 'Portfolios', val: c.contenus.portfolios }]));
    poser('ccPhrases', c.phrases.map(function (p) { return '<li><span class="cc-marque ' + (p.ton === 'bon' ? 'bon' : '') + '"' + (p.ton === 'info' ? ' style="color:var(--text-3)"' : '') + '>' + ({ bon: 'Bien', attention: 'Attention', info: 'À savoir' }[p.ton]) + '</span><span>' + esc(p.texte) + '</span></li>'; }).join(''));
  }
  /* Trois briques seulement : gros chiffres, barres comparées, lignes. La même chose se lit toujours de la même façon. */
  function virg(n) { return String(n).replace('.', ','); }
  function duree(ms) { return ms == null ? '–' : (ms < 1000 ? nb(ms) + ' ms' : virg((ms / 1000).toFixed(1)) + ' s'); }
  function gros(l) { return l.map(function (x) { return '<div class="cc-g"><small>' + esc(x[0]) + '</small><b class="' + (x[3] || '') + '">' + esc(x[1]) + '</b><span>' + esc(x[2] || '') + '</span></div>'; }).join(''); }
  function barres(l, rien) {
    if (!l.length) { return vide(rien || 'Rien sur cette période.'); }
    var m = Math.max.apply(null, l.map(function (x) { return x.max || x.val; }).concat([1])), tot = l.reduce(function (a, x) { return a + x.val; }, 0);
    return '<ul class="cc-barres">' + l.map(function (x) { return '<li title="' + esc(x.titre || (tot && !x.dit ? Math.round(100 * x.val / tot) + ' % du total' : '')) + '"><span>' + esc(x.nom) + (x.note ? '<small>' + esc(x.note) + '</small>' : '') + '</span><b>' + esc(x.dit || nb(x.val)) + '</b><i class="' + (x.ton || '') + '"><u style="width:' + (x.val ? Math.max(1.5, 100 * x.val / m) : 0).toFixed(1) + '%"></u></i></li>'; }).join('') + '</ul>';
  }

  /* ───────── Parcours des inscrits (D-159) ───────── */
  function dessinerParcours(p) {
    var ligne = function (titre, droite, texte, grave, id) { return '<div class="cc-ligne' + (grave ? ' grave' : '') + '"><b>' + (id ? '<button type="button" class="cc-nom" data-suivre="' + id + '">' + esc(titre) + '</button>' : esc(titre)) + '</b><span class="cc-d">' + esc(droite) + '</span><small>' + esc(texte) + '</small></div>'; }, n = p.inscrits, l = p.laisses;
    poser('ccPaGros', gros([['Inscrits', nb(n), 'sur la période'], ['Pages ouvertes', p.pages === null ? '–' : virg(p.pages), 'en moyenne par inscrit'], ['Paiements abandonnés', nb(p.abandons.nb), nb(p.abandons.personnes) + ' personne' + s(p.abandons.personnes), p.abandons.nb ? 'attention' : ''], ['Montant abandonné', p.abandons.total, E.mode === 'live' ? 'demandé, jamais payé' : 'fictif'], ['Documents laissés', nb(l.cv + l.portfolios), nb(l.cv) + ' CV, ' + nb(l.portfolios) + ' portfolio' + s(l.portfolios)]]));
    poser('ccPaEtapes', n ? barres(p.etapes.map(function (x) { return { nom: x.nom, val: x.nb, max: n, dit: nb(x.nb) + ' (' + Math.round(100 * x.nb / n) + ' %)', note: '' }; })) : vide('Personne ne s’est inscrit sur cette période.'));
    poser('ccPaDerniers', p.derniers.map(function (x) { return ligne(x.nom, x.quand, x.etape + (x.pages ? ', ' + nb(x.pages) + ' page' + s(x.pages) + ' ouverte' + s(x.pages) : '') + (x.derniere ? ', vu en dernier sur : ' + x.derniere : ''), false, x.id); }).join('') || vide('Personne ne s’est inscrit sur cette période.'));
    poser('ccPaAbandons', p.abandons.liste.map(function (x) { return ligne(x.nom, x.quand, x.montant + ', ' + x.quoi + (x.essais > 1 ? ', ' + nb(x.essais) + ' essais' : '') + '. ' + (x.refuse ? 'Refusé : ' : '') + x.raison + (x.explication ? ' ' + x.explication : ''), x.refuse, x.id); }).join('') || vide('Aucun paiement abandonné sur cette période.'));
    poser('ccPaLaisses', l.liste.map(function (x) { return ligne(x.nom, x.quand, x.quoi + ', rempli à ' + x.rempli + ' %', false, x.id); }).join('') || vide('Aucun document laissé en chemin sur cette période.'));
  }

  /* ───────── Suivre une personne (D-163) ───────── */
  var qui = 0, quiT = 0;
  $('ccQui').addEventListener('input', function () {
    var q = this.value.trim(), moi = ++quiT; if (q.length < 2) { poser('ccQuiListe', ''); return; }
    setTimeout(function () { if (moi !== quiT) { return; } envoyer({ action: 'chercher', q: q }).then(function (r) { if (moi !== quiT || !r.success) { return; }
      poser('ccQuiListe', r.personnes.length ? '<div class="cc-gens">' + r.personnes.map(function (p) { return '<button type="button" class="cc-btn" data-suivre="' + p.id + '">' + esc(p.nom) + (p.nom !== p.email ? '<small>' + esc(p.email) + '</small>' : '') + '</button>'; }).join('') + '</div>' : vide('Personne avec ce nom.')); }); }, 250);
  });
  function suivre(id, doux) {
    qui = id; if (!doux) { poser('ccQuiListe', ''); $('ccSuivi').innerHTML = '<p class="cc-info">Lecture…</p>'; $('ccQui').scrollIntoView({ block: 'center', behavior: 'smooth' }); }
    return envoyer({ action: 'suivre', id: id, mode: E.mode }).then(function (r) {
      if (qui !== id) { return; } if (!r.success) { $('ccSuivi').innerHTML = vide(r.message || 'Lecture impossible.'); return; }
      var p = r.suivi, jour = '';
      poser('ccSuivi', '<div class="cc-qui"><div><b>' + esc(p.nom) + '</b><small>' + esc([p.nom !== p.email ? p.email : '', 'plan ' + p.plan, 'inscription le ' + p.inscrit].filter(Boolean).join(', ')) + '</small></div><span class="cc-marque ' + (p.en_ligne ? 'bon' : '') + '">' + esc(p.en_ligne ? 'En ligne' : 'Vu ' + p.vu) + '</span><button type="button" class="cc-btn" data-suivre="0">Fermer</button></div>'
        + '<div class="cc-gros">' + gros([['Pages ouvertes', nb(p.pages), 'les 30 derniers jours'], ['Vitesse de ses pages', p.ms === null ? '–' : duree(p.ms), 'travail du serveur', p.ms > 1500 ? 'attention' : ''], ['Analyses réussies', p.ia.nb ? Math.round(100 * p.ia.ok / p.ia.nb) + ' %' : '–', p.ia.nb ? nb(p.ia.ok) + ' sur ' + nb(p.ia.nb) : 'aucune', p.ia.nb && p.ia.ok / p.ia.nb < 0.7 ? 'attention' : ''], ['Recherches d’offres', nb(p.recherches), '']]) + '</div>'
        + (p.preferees.length ? '<h3>Pages les plus ouvertes</h3>' + barres(p.preferees.map(function (x) { return { nom: x.nom, val: x.nb }; })) : '')
        + '<h3>Pas à pas</h3>' + (p.pas.length ? '<ol class="cc-pas">' + p.pas.map(function (x) { var t = x.jour !== jour ? '<li class="jour">' + esc(x.jour) + '</li>' : ''; jour = x.jour; return t + '<li class="' + esc(x.ton) + '"><time>' + esc(x.heure) + '</time><b>' + esc(x.titre) + '</b>' + (x.texte ? '<small>' + esc(x.texte) + '</small>' : '') + '</li>'; }).join('') + '</ol>' : vide('Rien d’enregistré pour cette personne.')));
    });
  }

  /* ───────── Recherches d'offres (D-163) ───────── */
  function dessinerRecherches(d) {
    var r = d.recherches, ligne = function (t, droite, texte) { return '<div class="cc-ligne"><b>' + esc(t) + '</b><span class="cc-d">' + esc(droite) + '</span><small>' + esc(texte) + '</small></div>'; }, pc = function (a, b) { return b ? Math.round(100 * a / b) : 0; };
    poser('ccReGros', gros([['Recherches', nb(r.nb), nb(r.personnes) + ' personne' + s(r.personnes)], ['Offres par recherche', r.moyenne === null ? '–' : virg(r.moyenne), 'en moyenne'], ['Sans résultat', r.mesurees ? pc(r.vides, r.mesurees) + ' %' : '–', nb(r.vides) + ' recherche' + s(r.vides), pc(r.vides, r.mesurees) > 15 ? 'attention' : ''],
      ['Relancées', r.nb ? pc(r.relances, r.nb) + ' %' : '–', 'même recherche dans la journée', pc(r.relances, r.nb) > 20 ? 'attention' : ''], ['Suivies d’une offre ouverte', r.nb ? pc(r.ouvertes, r.nb) + ' %' : '–', ''], ['Durée complète', d.site.duree === null ? '–' : duree(d.site.duree * 1000), 'les premières offres arrivent avant']]));
    poser('ccReReseaux', barres(d.reseaux.map(function (x) { return { nom: x.nom, val: x.nb, dit: nb(x.nb) + ' offre' + s(x.nb), note: nb(x.nouvelles) + ' nouvelle' + s(x.nouvelles) + ', utile dans ' + x.utile + ' % des recherches' + (x.appels ? ', ' + nb(x.valides) + ' offres gardées en ' + nb(x.appels) + ' appels depuis le début' : ''), ton: x.nb ? '' : 'attention' }; }), 'Aucune recherche sur cette période.'));
    poser('ccReFaibles', d.faibles.map(function (x) { return ligne(x.nom, nb(x.nb) + ' fois', [x.vides ? nb(x.vides) + ' sans résultat' : '', x.relances ? nb(x.relances) + ' relancée' + s(x.relances) : ''].filter(Boolean).join(', ')); }).join('') || vide('Aucune recherche mal servie sur cette période.'));
    var c = d.cron; poser('ccReCron', '<div class="cc-gros">' + gros([['Passages', nb(c.nb), ''], ['Offres nouvelles', nb(c.nouvelles), 'sur ' + nb(c.offres) + ' trouvées'], ['Passages vides', nb(c.vides), '', c.nb && c.vides > c.nb / 2 ? 'attention' : ''], ['Jamais terminés', nb(c.inacheves), '', c.inacheves ? 'attention' : ''], ['Durée', c.duree === null ? '–' : duree(c.duree * 1000), 'd’habitude']]) + '</div>');
    poser('ccReDerniers', d.derniers.map(function (x) { return ligne(x.quoi, x.quand, x.fin ? 'pas terminé (' + x.fin + ')' : nb(x.offres) + ' offre' + s(x.offres) + ', dont ' + nb(x.nouvelles) + ' nouvelle' + s(x.nouvelles)); }).join('') || vide('Aucun passage sur cette période.'));
  }

  /* ───────── Performances ───────── */
  function dessinerPages(p) {
    poser('ccVitesse', gros([['Affichage chez le visiteur', duree(p.vu), 'page entièrement chargée', p.vu > 4000 ? 'attention' : ''], ['Travail du serveur', duree(p.ms), 'en moyenne', p.ms > 1500 ? 'attention' : ''], ['Demandes servies', nb(p.nb), ''], ['Demandes lentes', nb(p.lentes), 'plus de 1,5 s', p.lentes > p.nb / 10 ? 'attention' : ''], ['Pages en erreur', nb(p.erreurs), 'réponses 500', p.erreurs ? 'grave' : '']])
      + (p.debut ? '<p class="cc-info">Mesuré depuis le ' + esc(p.debut) + ', à chaque page ouverte.</p>' : ''));
    poser('ccLentes', p.pages.length ? '<div class="cc-pages"><div class="cc-pages-t"><span>Page</span><span>Chez le visiteur</span><span>Serveur</span><span>Le pire</span><span>Fois</span><span>Avis</span></div>' + p.pages.map(function (x) {
      var g = x.erreurs || x.ms > 3000 || x.vu > 8000, m = x.ms > 1500 || x.vu > 4000;
      return '<div><b>' + esc(x.page) + '</b><span data-t="Chez le visiteur">' + duree(x.vu) + '</span><span data-t="Serveur">' + duree(x.ms) + '</span><span data-t="Le pire">' + duree(x.max) + '</span><span data-t="Fois">' + nb(x.nb) + '</span><span data-t="Avis" class="cc-marque ' + (g ? 'grave' : (m ? '' : 'bon')) + '">' + (x.erreurs ? x.erreurs + ' erreur' + s(x.erreurs) : (g ? 'Très lente' : (m ? 'Lente' : 'Rapide'))) + '</span></div>';
    }).join('') + '</div>' : vide('Pas encore de mesure sur cette période.'));
    poser('ccFautes', p.fautes.map(function (x) {
      return '<div class="cc-faute"><div><b>' + esc(x.message) + '</b><small>' + esc([x.lieu ? 'À corriger dans ' + x.lieu : '', x.page ? 'vue sur ' + x.page : ''].filter(Boolean).join(', ')) + '</small><small>' + esc(x.origine) + ', ' + nb(x.nb) + ' fois, dernière ' + esc(x.ilya) + '</small></div><button type="button" class="cc-btn" data-corrigee="' + x.id + '">Corrigée</button></div>';
    }).join('') || vide('Aucune erreur en attente.'));
  }

  /* ───────── Intelligence artificielle ───────── */
  function dessinerIa(d) {
    var ligne = function (l) { return l.map(function (x) { return { nom: x.nom, val: x.nb, dit: x.reussite + ' % réussies', note: nb(x.nb) + ' fois, ' + duree(x.ms) + (x.cout ? ', ' + virg(x.cout.toFixed(4)) + ' $' : ''), ton: x.reussite < 50 ? 'grave' : (x.reussite < 80 ? 'attention' : '') }; }); }, rien = 'Aucune analyse sur cette période.';
    poser('ccIaGros', gros([['Tentatives', nb(d.nb), d.gens + ' personne' + s(d.gens)], ['Réussies', d.reussite === null ? '–' : d.reussite + ' %', '', d.reussite !== null && d.reussite < 70 ? 'attention' : ''], ['Temps de réponse', d.ms ? duree(d.ms) : '–', 'en moyenne'], ['Dépense', virg(d.cout.toFixed(d.cout && d.cout < 1 ? 4 : 2)) + ' $', nb(d.jetons) + ' jetons'], ['Mode en service', d.mode, 'réglé dans la page API']]));
    poser('ccIaActions', barres(d.actions.map(function (x) { return { nom: x.nom, val: x.reussite, max: 100, dit: x.reussite + ' % réussies', note: nb(x.nb) + ' demande' + s(x.nb) + ', ' + x.premier + ' % du premier coup, ' + duree(x.ms), ton: x.reussite < 70 ? 'grave' : (x.reussite < 90 ? 'attention' : '') }; }), rien));
    poser('ccIaServices', barres(ligne(d.services), rien)); poser('ccIaModeles', barres(ligne(d.modeles), rien)); poser('ccIaCles', barres(ligne(d.cles), rien));
    poser('ccIaRaisons', barres(d.raisons.map(function (x) { return { nom: x.nom, val: x.nb }; }), 'Aucun échec sur cette période.')); poser('ccIaGens', barres(d.gros.map(function (x) { return { nom: x.nom, val: x.nb }; }), rien));
    poser('ccIaDernier', d.dernier.map(function (x) { return '<div class="cc-ligne"><b>' + esc(x.qui) + '</b><span class="cc-marque ' + (x.ok ? 'bon' : 'grave') + '">' + (x.ok ? 'Réussie' : esc(x.raison || 'Échec')) + '</span><small>' + esc(x.service) + ', ' + esc(x.ilya) + '</small><small>' + esc([x.modele, 'clé : ' + x.cle, x.mode === 'optimise' ? 'mode optimisé' : 'mode gratuit', duree(x.ms), x.jetons ? nb(x.jetons) + ' jetons' : ''].filter(Boolean).join(', ')) + '</small></div>'; }).join('') || vide('Les prochaines analyses apparaîtront ici.'));
  }

  /* ───────── Application installée ───────── */
  function dessinerApp(d) {
    var E3 = { active: ['Utilisée', 'bon'], neuve: ['Pas encore ouverte', ''], dort: ['Plus ouverte depuis 30 jours', ''], retiree: ['Désinstallée', 'grave'] };
    poser('ccAppGros', gros([['Appareils équipés', nb(d.appareils), 'application installée'], ['Personnes', nb(d.personnes), 'avec un compte'], ['Utilisées', nb(d.actives), 'ouvertes depuis 30 jours'], ['Aujourd’hui', nb(d.aujourdhui), 'ouvertes'], ['Désinstallées', nb(d.retirees), 'signalées par le navigateur']]));
    poser('ccAppSys', barres(d.systemes.map(function (x) { return { nom: x.nom, val: +x.nb }; }), 'Aucune installation pour le moment.'));
    poser('ccAppListe', d.liste.map(function (x) { var e = E3[x.etat]; return '<div class="cc-ligne"><b>' + esc(x.qui) + '</b><span class="cc-marque ' + e[1] + '">' + e[0] + '</span><small>' + esc([x.mail, x.ou].filter(Boolean).join(', ')) + '</small><small>' + esc('Installée le ' + x.installee + (x.ouverte ? ', ouverte ' + x.fois + ' fois, la dernière ' + x.ouverte : '')) + '</small></div>'; }).join('') || vide('Personne n’a encore installé l’application.'));
  }

  /* ───────── Contrôles ───────── */
  function dessinerControles(r) {
    var g = r.controles.filter(function (x) { return x.etat !== 'bon'; }).length;
    $('ccControlesHeure').textContent = (g ? g + ' contrôle' + s(g) + ' à regarder' : 'Tout est en ordre') + ', ' + (r.mode === 'live' ? 'paiements réels' : 'paiements d’essai') + ', à jour à ' + r.heure;
    poser('ccControles', r.controles.slice().sort(function (a, b) { var o = { grave: 0, attention: 1, bon: 2 }; return o[a.etat] - o[b.etat]; }).map(function (x) {
      return '<details class="cc-controle"' + (x.etat === 'grave' ? ' open' : '') + '><summary><b>' + esc(x.titre) + '</b><span class="cc-marque ' + (x.etat === 'attention' ? '' : x.etat) + '">' + (x.etat === 'bon' ? 'Aucun' : nb(x.nb) + ' cas') + '</span></summary><p>' + esc(x.explique) + '</p>'
        + x.cas.map(function (c) { return '<div class="cc-cas"><span>' + esc(c.texte) + '</span>' + (c.reconnaitre ? '<button type="button" class="cc-btn" data-reconnaitre="' + c.reconnaitre + '">Je le connais</button>' : '') + '<a class="cc-btn" href="' + esc(c.lien) + '">Ouvrir</a></div>'; }).join('') + (x.nb > x.cas.length ? '<p>Et ' + nb(x.nb - x.cas.length) + ' autres.</p>' : '') + '</details>';
    }).join(''));
  }

  /* ───────── Onglets : un sujet à la fois, l'adresse le retient ───────── */
  var AVEC_PERIODE = { ensemble: 1, ventes: 1, parcours: 1, visiteurs: 1, recherches: 1, performances: 1, ia: 1 }, AVEC_MODE = { ensemble: 1, ventes: 1, parcours: 1, controles: 1 };
  function ouvrir(o, doux) {
    if (!$('p-' + o)) { o = 'ensemble'; }
    E.onglet = o;
    document.querySelectorAll('.cc-page').forEach(function (p) { p.hidden = p.id !== 'p-' + o; });
    document.querySelectorAll('.cc-nav [data-o]').forEach(function (b) { var ici = b.dataset.o === o; b.setAttribute('aria-selected', ici); b.tabIndex = ici ? 0 : -1; if (ici) { var n = b.parentNode; n.scrollLeft = b.offsetLeft - n.clientWidth / 2 + b.offsetWidth / 2; } });
    $('ccBarre').hidden = !AVEC_PERIODE[o] && !AVEC_MODE[o]; $('ccPeriodes').hidden = !AVEC_PERIODE[o]; $('ccModes').hidden = !AVEC_MODE[o]; if (!AVEC_PERIODE[o]) { $('ccDates').hidden = true; }
    if (doux && location.hash !== '#' + o) { history.replaceState(null, '', '#' + o); }
    charger();
  }
  function charger(frais) {
    var o = E.onglet; boutons();
    if (o === 'ensemble' || o === 'ventes' || o === 'visiteurs') { return chiffres(); }
    if (o !== 'parcours' && o !== 'recherches' && o !== 'performances' && o !== 'ia' && o !== 'controles' && o !== 'application') { return Promise.resolve(); }
    var moi = ++tour;
    return envoyer({ action: o === 'performances' ? 'pages' : o, periode: E.periode, du: E.du, au: E.au, mode: E.mode, frais: frais ? 1 : 0 }).then(function (r) {
      if (moi !== tour || !r.success) { return; }
      if (o === 'parcours') { dessinerParcours(r.parcours); if (qui) { suivre(qui, true); } } else if (o === 'recherches') { dessinerRecherches(r.recherches); } else if (o === 'performances') { dessinerPages(r.pages); } else if (o === 'ia') { dessinerIa(r.ia); } else if (o === 'application') { dessinerApp(r.application); } else { dessinerControles(r); }
    });
  }
  function palier(m) { var p = Math.pow(10, Math.floor(Math.log10(m))), r = [1, 2, 5, 10].map(function (x) { return x * p; }); for (var i = 0; i < 4; i++) { if (r[i] >= m) { return r[i]; } } return m; }
  function graphe() {
    var z = $('ccGraphe'), c = E.c, x = c.courbes[E.courbe], n = x.valeurs.length, W = Math.max(260, z.clientWidth), H = window.innerWidth < 769 ? 200 : 240, G = 8, D = 8, B = 26, T = 18;
    if (E.tableau) { z.__h = null; z.innerHTML = '<div class="cc-tabl">' + table(['Quand', 'Avant', x.nom], c.libelles.map(function (l, i) { return [l, va(x.avant[i]), va(x.valeurs[i])]; })) + '</div>' + legende(x); return; }
    var max = Math.max.apply(null, x.valeurs.concat(x.avant).concat([0])), pas = max > 0 ? palier(max / 3) : 1; if (E.courbe !== 'ventes') { pas = Math.max(1, pas); }
    var haut = Math.max(pas, Math.ceil(max / pas) * pas), y = function (v) { return T + (H - T - B) * (1 - v / haut); }, l = (W - G - D) / n, h = '';
    for (var v = 0; v <= haut + 1e-6; v += pas) { h += '<line class="grille" x1="' + G + '" x2="' + (W - D) + '" y1="' + y(v) + '" y2="' + y(v) + '"/>' + (v ? '<text x="' + G + '" y="' + (y(v) - 5) + '">' + va(v) + '</text>' : ''); }
    var saut = Math.max(1, Math.ceil(n / (W / 64))), larg = Math.max(1, Math.min(28, l - 2));
    x.valeurs.forEach(function (v, i) {
      var cx = G + l * i + l / 2, r = Math.min(4, larg / 2, y(0) - y(v));
      if (v > 0) { h += '<path class="ici" d="M' + (cx - larg / 2) + ' ' + y(0) + 'V' + (y(v) + r) + 'q0 ' + (-r) + ' ' + r + ' ' + (-r) + 'H' + (cx + larg / 2 - r) + 'q' + r + ' 0 ' + r + ' ' + r + 'V' + y(0) + 'Z"/>'; }
      if (i % saut === 0) { h += '<text x="' + cx + '" y="' + (H - 6) + '" text-anchor="' + (i === 0 && l < 30 ? 'start' : 'middle') + '">' + esc(c.libelles[i]) + '</text>'; }
    });
    if (x.avant.some(function (v) { return v > 0; })) { h += '<polyline class="avant" points="' + x.avant.map(function (v, i) { return (G + l * i + l / 2) + ',' + y(v); }).join(' ') + '"/>'; }
    h += '<line class="grille" id="ccFil1" y1="' + T + '" y2="' + y(0) + '" visibility="hidden" style="stroke:var(--cc-avant)"/>';
    z.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" tabindex="0" aria-label="' + esc(x.nom + ', ' + c.periode.nom + ' : ' + va(x.total)) + '. Flèches gauche et droite pour lire chaque valeur.">' + h + '</svg><div class="cc-bulle" hidden></div>' + legende(x);
    var svg = z.querySelector('svg'), b = z.querySelector('.cc-bulle'), f = z.querySelector('#ccFil1'), cur = -1;
    function lire(i) {
      if (i < 0 || i >= n) { return; } cur = i; var cx = G + l * i + l / 2;
      f.setAttribute('x1', cx); f.setAttribute('x2', cx); f.setAttribute('visibility', 'visible'); b.hidden = false;
      b.innerHTML = '<b>' + esc(c.libelles[i]) + '</b><br>' + va(x.valeurs[i]) + '<br>Avant : ' + va(x.avant[i]); b.style.left = Math.max(0, Math.min(W - b.offsetWidth, cx - b.offsetWidth / 2)) + 'px';
    }
    function finir() { b.hidden = true; f.setAttribute('visibility', 'hidden'); cur = -1; }
    svg.addEventListener('pointermove', function (e) { var r = svg.getBoundingClientRect(); lire(Math.max(0, Math.min(n - 1, Math.floor((e.clientX - r.left - G) / l)))); });
    svg.addEventListener('pointerdown', function (e) { var r = svg.getBoundingClientRect(); lire(Math.max(0, Math.min(n - 1, Math.floor((e.clientX - r.left - G) / l)))); });
    svg.addEventListener('pointerleave', finir); svg.addEventListener('blur', finir);
    svg.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') { e.preventDefault(); lire(cur < 0 ? 0 : Math.max(0, Math.min(n - 1, cur + (e.key === 'ArrowRight' ? 1 : -1)))); } });
  }
  function legende(x) { return '<figcaption class="cc-legende"><span><i></i>' + esc(x.nom) + '</span><span><i class="a"></i>Période d’avant (' + va(x.total_avant) + ')</span><button type="button" data-tableau>' + (E.tableau ? 'Voir la courbe' : 'Voir en tableau') + '</button></figcaption>'; }
  var tour = 0;
  function chiffres() {
    var moi = ++tour; boutons();
    return envoyer({ action: 'chiffres', periode: E.periode, du: E.du, au: E.au, mode: E.mode }).then(function (r) {
      if (moi !== tour) { return; }   // une période choisie entre-temps passe devant
      if (!r.success) { dire(r.message || 'Lecture impossible.', false); return; }
      E.c = r.chiffres; if (!E.c.courbes[E.courbe]) { E.courbe = 'ventes'; } dessinerChiffres();
    });
  }
  function boutons() {
    document.querySelectorAll('#ccPeriodes button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.p === E.periode); });
    document.querySelectorAll('#ccModes button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.m === E.mode); });
    var f = $('ccDates'); f.hidden = !AVEC_PERIODE[E.onglet] || (E.periode !== 'dates' && !f.__ouvert); if (E.du && !f.du.value) { f.du.value = E.du; f.au.value = E.au; }
  }

  document.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b || !$('cc').contains(b)) { return; }
    if (b.dataset.o) { ouvrir(b.dataset.o, true); return; }
    if (b.dataset.suivre !== undefined) { if (+b.dataset.suivre) { suivre(+b.dataset.suivre); } else { qui = 0; $('ccSuivi').innerHTML = ''; $('ccQui').value = ''; } return; }
    if (b.id === 'ccRecontroler') { b.disabled = true; charger(true).then(function () { b.disabled = false; }); return; }
    if (b.dataset.corrigee || b.dataset.reconnaitre) { b.disabled = true; envoyer(b.dataset.corrigee ? { action: 'corrigee', id: +b.dataset.corrigee } : { action: 'reconnaitre', id: +b.dataset.reconnaitre }).then(function (r) { dire(r.message, r.success); b.disabled = false; charger(true); }); return; }
    if (b.dataset.p) {
      $('ccDates').__ouvert = b.dataset.p === 'dates';
      if (b.dataset.p === 'dates' && !E.du) { $('ccDates').hidden = false; $('ccDates').du.focus(); return; }
      E.periode = b.dataset.p; $('ccIa').hidden = true; garder(); charger();
    } else if (b.dataset.m) { E.mode = b.dataset.m; $('ccIa').hidden = true; garder(); charger(); }
    else if (b.dataset.c) { E.courbe = b.dataset.c; garder(); dessinerChiffres(); var n = document.querySelector('.cc-tuile[data-c="' + E.courbe + '"]'); if (n) { n.focus({ preventScroll: true }); } }
    else if (b.hasAttribute('data-tableau')) { E.tableau = !E.tableau; graphe(); }
    else if (b.dataset.f !== undefined) { E.filtre = b.dataset.f; document.querySelectorAll('#ccFiltres button').forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); if (E.d) { $('ccFil').scrollTop = 0; dessinerFil(); } }
    else if (b.dataset.bloquer || b.dataset.debloquer) {
      var sel = b.parentNode.querySelector('select'); b.disabled = true;
      envoyer(b.dataset.bloquer ? { action: 'bloquer', ip: b.dataset.bloquer, heures: +(b.dataset.h || (sel ? sel.value : 24)) } : { action: 'debloquer', ip: b.dataset.debloquer }).then(function (r) { dire(r.message, r.success); b.disabled = false; direct(true); });
    } else if (b.id === 'ccAnalyser') {
      var z = $('ccIa'); b.disabled = true; b.textContent = 'Analyse en cours…'; z.hidden = false; z.innerHTML = '<p>Lecture des chiffres…</p>';
      envoyer({ action: 'analyse', periode: E.periode, du: E.du, au: E.au, mode: E.mode }, 95000).then(function (r) {
        b.disabled = false; b.textContent = 'Analyser avec l’IA';
        z.innerHTML = r.success ? r.texte.split(/\n+/).map(function (l) { l = l.trim(); return !l ? '' : (/^(en bref|ce qui va bien|ce qui inquiète|à faire en premier)\s*:?$/i.test(l) ? '<h4>' + esc(l.replace(/\s*:$/, '')) + '</h4>' : '<p>' + esc(l) + '</p>'); }).join('') : '<p>' + esc(r.message || 'L’IA n’a pas répondu.') + ' Les phrases ci-dessus restent exactes : elles sont calculées par le site.</p>';
      });
    }
  });
  $('ccDates').addEventListener('submit', function (e) { e.preventDefault(); E.du = this.du.value; E.au = this.au.value; E.periode = 'dates'; $('ccIa').hidden = true; garder(); charger(); });
  document.addEventListener('change', function (e) { if (e.target.matches('.cc-suspect select')) { e.target.blur(); } });
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { if (E.c && E.onglet === 'ensemble') { graphe(); } }, 150); });
  function tourner() { if (!(document.activeElement && document.activeElement.matches('.cc-suspect select'))) { direct(); } }
  window.addEventListener('hashchange', function () { ouvrir(location.hash.slice(1)); window.scrollTo(0, 0); });
  document.querySelector('.cc-nav').addEventListener('keydown', function (e) {
    var l = [].slice.call(this.querySelectorAll('[data-o]')), i = l.indexOf(document.activeElement), j = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: l.length - 1 }[e.key];
    if (i < 0 || j === undefined) { return; } e.preventDefault(); var b = l[(j + l.length) % l.length]; ouvrir(b.dataset.o, true); b.focus({ preventScroll: true });
  });
  direct(true); ouvrir(location.hash.slice(1) || 'ensemble'); setInterval(tourner, 5000); setInterval(function () { if (!document.hidden) { charger(); } }, 30000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) { direct(); charger(); } });
})();
