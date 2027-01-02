/* Onglet « Détecteur » : rendu côté navigateur, tous les textes échappés, aucune valeur secrète reçue.
   Utilise post(), showToast(), customConfirm() et BASE_PATH de la page. */
(function () {
  'use strict';
  var root = document.getElementById('detBody');
  if (!root) return;

  var VUES = [['accueil','Tableau de bord'],['sources','Sources'],['formules','Requêtes'],['chercheurs','Canaux'],['chasses','Recherches faites'],['eclaireur','Suggestions IA'],['catalogue','Catalogue'],['reglages','Réglages']];
  var INTRO = {
    accueil:'Le détecteur cherche tout seul des offres sur Internet pour vos utilisateurs. Au quotidien, votre seul travail est de publier ou rejeter les offres « À vérifier ».',
    sources:'Les sites, pages et chaînes où le détecteur trouve des offres. Il apprend lesquels sont utiles. Vous pouvez en ajouter, en mettre en pause ou en rejeter.',
    formules:'Les phrases de recherche que le détecteur tape pour trouver des offres. Celles qui ne donnent rien peuvent être désactivées.',
    chercheurs:'Les canaux fouillés (Google, Facebook, LinkedIn…). Coupez un canal qui ne rapporte rien, partout ou pour un seul pays.',
    chasses:'Le journal des 60 dernières recherches lancées : ce qui a été cherché, ce que cela a coûté et ce qui a été trouvé.',
    eclaireur:'L’IA propose de nouvelles sources et de nouvelles requêtes, puis les vérifie. Cette page montre ses propositions et leur résultat.',
    catalogue:'La répartition des offres publiées, les nouveaux métiers repérés et les offres mal classées à corriger.',
    reglages:'Les limites de dépense, les durées et les seuils. Les valeurs proposées conviennent : ne changez que ce que vous comprenez.'
  };
  var VAL = {depot:'Formulaire recruteur',sites_web:'Sites web',decouverte:'Découverte',depart:'Liste de départ',admin:'Administrateur',eclaireur:'Éclaireur IA',candidat:'À vérifier',actif:'Active',active:'Active',pause:'En pause',rejete:'Rejetée',rejetee:'Rejetée',terminee:'Terminée',en_cours:'En cours',attente:'En attente',erreur:'Erreur',delai:'Délai dépassé',duree:'Durée maximale atteinte',fini:'Tout fouillé',objectif:'Objectif atteint',budget:'Budget épuisé',admin_valide:'Validée par vous',observee:'Observée',emploi:'Emploi',stage:'Stage',bourse:'Bourse',tout:'Tout',web:'Site web',facebook:'Facebook',telegram:'Telegram',linkedin:'LinkedIn',whatsapp:'WhatsApp',instagram:'Instagram',tiktok:'TikTok',x:'X',ats:'Page carrières',reliefweb:'ReliefWeb',google:'Google',google_jobs:'Google Jobs',google_web:'Google',sites:'Sites du pays',lecture:'Lecture directe',ia:'IA',base:'De base',apprise:'Apprise'};
  var ETATS = {deconnecte:'Déconnecté',qr:'En attente du scan du code QR',connecte:'Connecté',reconnexion:'Reconnexion…',bloque:'Bloqué par WhatsApp',erreur:'Erreur'};
  var SECRETS = {pont_secret:'Secret du pont (code QR)',cloud_jeton_verification:'Jeton de vérification du webhook Cloud',cloud_secret_app:'Secret de l’application Meta (Cloud)',cloud_jeton_acces:'Jeton d’accès Cloud (images et PDF)'};
  var FILTRES = {canal:'Tous les canaux',pays:'Tous les pays',service:'Tous les services',statut:'Tous les statuts',chercheur:'Tous les canaux'};
  var GROUPES = [
    ['Budget et nombre d’appels', ['serp_par_chasse','serp_par_palier_suivant','serp_par_utilisateur_jour','serp_global_jour','ia_par_chasse','ia_global_jour','exploration_part','visiteur_recherches_ip_jour','solde_relecture_minutes']],
    ['Déroulement d’une recherche', ['cache_heures','cache_requetes_heures','chasse_duree_max_s','chasse_objectif_offres','paliers_max','note_minimale_affichage','duree_vie_offre_jours','historique_max_par_utilisateur']],
    ['Lecture des sites et des sources', ['telegram_max_canaux','lecture_directe_max','liste_decouverte_max','liste_reessai_jours','lecture_offres_par_source','lecture_delai_ms','lecture_timeout_s','lecture_duree_max_s','ats_max_par_chasse','recolte_max_par_chasse','verification_max_par_chasse','rejet_jours','reexamen_jours','reliefweb_appname']],
    ['WhatsApp', ['whatsapp_pays_defaut','whatsapp_pont_ips']]
  ];
  var REG = {
    cache_heures:['Réutiliser une recherche identique (heures)','La même recherche ne relance pas les appels payants pendant ce délai.'],
    chasse_duree_max_s:['Durée maximale d’une recherche (secondes)'], chasse_objectif_offres:['Offres visées par recherche','La recherche s’arrête quand ce nombre de bonnes offres est atteint.'],
    serp_par_chasse:['Appels Google par recherche'], serp_par_palier_suivant:['Appels Google en plus par palier'], serp_par_utilisateur_jour:['Appels par jour d’un abonnement pas encore réglé'],
    serp_global_jour:['Appels Google par jour, tout le site','Plafond de sécurité des dépenses.'], ia_par_chasse:['Appels IA par recherche'], ia_global_jour:['Appels IA par jour, tout le site'],
    exploration_part:['Part d’exploration','Part du budget pour essayer de nouvelles sources (0,2 = 20 %).'], visiteur_recherches_ip_jour:['Recherches par jour d’un visiteur sans compte'],
    paliers_max:['Paliers de recherche','Nombre de fois qu’une recherche peut s’élargir.'], note_minimale_affichage:['Note minimale pour afficher une offre','Sur 100.'],
    duree_vie_offre_jours:['Durée de vie d’une offre sans date limite (jours)'], cache_requetes_heures:['Réutiliser une même requête Google (heures)'], historique_max_par_utilisateur:['Recherches gardées par utilisateur'],
    telegram_max_canaux:['Chaînes Telegram lues par recherche'], lecture_directe_max:['Sites lus directement par recherche'], liste_decouverte_max:['Pages de liste cherchées par recherche'],
    liste_reessai_jours:['Nouvel essai d’une page de liste (jours)'], lecture_offres_par_source:['Offres lues par source et par recherche'], lecture_delai_ms:['Délai entre deux lectures d’un même site (ms)'],
    lecture_timeout_s:['Attente maximale d’une page (secondes)'], lecture_duree_max_s:['Temps de lecture gratuite par recherche (secondes)'], ats_max_par_chasse:['Pages carrières lues par recherche'],
    recolte_max_par_chasse:['Nouvelles sources notées par recherche'], verification_max_par_chasse:['Sources vérifiées par recherche'], rejet_jours:['Mise à l’écart d’une source rejetée (jours)'],
    reexamen_jours:['Nouvel essai d’une source en pause (jours)'], solde_relecture_minutes:['Relecture du solde de la clé Google (minutes)'], whatsapp_pays_defaut:['Pays par défaut des offres WhatsApp','Code pays, par exemple BJ.'],
    whatsapp_pont_ips:['Adresses autorisées du pont WhatsApp','Séparées par des virgules.'], reliefweb_appname:['Nom d’application ReliefWeb','Vide : ReliefWeb n’est pas lu.']
  };

  var vue = 'accueil', filtres = {}, choixVus = {}, lignes = [], donnees = null, montre = 30, jeton = 0;
  try { var v0 = sessionStorage.getItem('ph_det_vue'); if (VUES.some(function (v) { return v[0] === v0; })) vue = v0; } catch (e) {}

  function esc(s) { return (s == null ? '' : String(s)).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function val(v) {
    if (v == null || v === '') return '—';
    var k = String(v), m;
    if (Object.prototype.hasOwnProperty.call(VAL, k)) return VAL[k];
    if ((m = /^([a-z_]+) \(([a-z_]+)\)$/.exec(k))) return val(m[1]) + ' (' + val(m[2]).toLowerCase() + ')';
    if ((m = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?/.exec(k))) return m[3] + '/' + m[2] + (m[4] ? ' à ' + m[4] : '/' + m[1]);
    return k;
  }
  function ton(t) {
    t = String(t).toLowerCase();
    if (/coup|rejet|erreur|bloqu|déconnect/.test(t)) return 'bad';
    if (/pause|à vérifier|candidat|observ|attente|cours|délai|budget|désactiv/.test(t)) return 'warn';
    if (/activ|actif|termin|valid|service|publi|connect|traite/.test(t)) return 'ok';
    return '';
  }
  function badge(t) { return '<span class="dx-badge ' + ton(t) + '">' + esc(t) + '</span>'; }
  function faits(liste) { return '<dl class="dx-facts">' + liste.map(function (f) { return '<div' + (f[2] ? ' class="dx-wide"' : '') + '><dt>' + esc(f[0]) + '</dt><dd>' + esc(f[1]) + '</dd></div>'; }).join('') + '</dl>'; }
  function panneau(titre, sous, corps, id) { return '<section class="dx-panel"' + (id ? ' id="' + id + '"' : '') + '><h3>' + titre + '</h3>' + (sous ? '<p class="dx-sub">' + sous + '</p>' : '') + corps + '</section>'; }
  function champ(id, libelle, controle, aide, large) { return '<div class="dx-field' + (large ? ' dx-wide' : '') + '"><label for="' + id + '">' + esc(libelle) + '</label>' + controle + (aide ? '<span class="dx-hint">' + aide + '</span>' : '') + '</div>'; }
  function entree(id, attrs) { return '<input class="dx-in" id="' + id + '" ' + (attrs || 'type="text"') + '>'; }
  function liste(id, options, courant) { return '<select class="dx-in" id="' + id + '">' + options.map(function (o) { return '<option value="' + esc(o[0]) + '"' + (String(o[0]) === String(courant) ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>'; }
  function bouton(texte, attrs, classe) { return '<button type="button" class="dx-btn' + (classe ? ' ' + classe : '') + '" ' + attrs + '>' + esc(texte) + '</button>'; }
  function vide(t) { return '<div class="dx-empty">' + t + '</div>'; }
  function $(id) { return document.getElementById(id); }

  root.innerHTML = '<div class="dx-nav" role="tablist" aria-label="Sections du détecteur">' + VUES.map(function (v) { return '<button type="button" role="tab" data-vue="' + v[0] + '">' + v[1] + '</button>'; }).join('') + '</div>'
    + '<div class="dx-tools"></div><div class="dx-view" aria-live="polite"></div>';
  var nav = root.querySelector('.dx-nav'), tools = root.querySelector('.dx-tools'), view = root.querySelector('.dx-view');

  function hauteurs() { if (nav.offsetHeight) root.style.setProperty('--dx-nav-h', nav.offsetHeight + 'px'); }
  if (window.ResizeObserver) new ResizeObserver(hauteurs).observe(nav);

  function marquerNav() {
    nav.querySelectorAll('button').forEach(function (b) {
      var on = b.dataset.vue === vue; b.setAttribute('aria-selected', on);
      if (on) nav.scrollLeft = b.offsetLeft - nav.offsetLeft - (nav.clientWidth - b.offsetWidth) / 2;
    });
  }

  /* ── Chargement ── */
  async function charger(garder) {
    var moi = ++jeton, y = window.scrollY, v = vue;
    marquerNav();
    if (!garder) { tools.innerHTML = ''; view.innerHTML = vide('Chargement…'); montre = 30; }
    var j = v === 'accueil' ? await post('detecteur', {}) : await post('detSection', {nom: v, filtres: JSON.stringify(filtres)});
    if (moi !== jeton) return;
    if (!j || !j.success) { view.innerHTML = vide(esc((j && j.message) || 'Chargement impossible.') + '<br><br>' + bouton('Réessayer', 'data-recharger')); return; }
    donnees = v === 'accueil' ? j.donnees : j.section;
    lignes = donnees.lignes || [];
    var recherche = $('dxQ') ? $('dxQ').value : '', ouvert = !!tools.querySelector('.dx-filters.open');
    if (v === 'accueil') { tools.innerHTML = ''; accueil(); }
    else {
      barre(recherche, ouvert);
      if (v === 'reglages') reglages(); else dessiner();
    }
    if (garder) window.scrollTo(0, y);
  }

  function barre(recherche, ouvert) {
    var f = donnees.filtres || [];
    var choix = f.map(function (k) {
      var vus = choixVus[vue + k] || (choixVus[vue + k] = {});
      if (k === 'statut') ['actif','candidat','pause','rejete'].forEach(function (x) { vus[x] = VAL[x]; });
      if (k === 'service') ['emploi','stage','bourse'].forEach(function (x) { vus[x] = VAL[x]; });
      lignes.forEach(function (l) {
        if (k === 'chercheur') { if (l.chercheur_cle) vus[l.chercheur_cle] = l.chercheur; }
        else if (l[k] && l[k] !== 'observée') vus[l[k]] = val(l[k]);
      });
      var opts = Object.keys(vus).sort().map(function (x) { return [x, vus[x]]; });
      return liste('dxF-' + k, [['', FILTRES[k] || k]].concat(opts), filtres[k] || '').replace('<select ', '<select data-filtre="' + k + '" aria-label="' + esc(FILTRES[k] || k) + '" ');
    }).join('');
    var n = Object.keys(filtres).length;
    tools.innerHTML = '<input type="search" class="dx-in dx-search" id="dxQ" placeholder="Rechercher…" aria-label="Rechercher" value="' + esc(recherche) + '">'
      + (f.length ? bouton('Filtres' + (n ? ' (' + n + ')' : ''), 'data-filtres aria-expanded="' + ouvert + '"', 'dx-toggle') + '<div class="dx-filters' + (ouvert ? ' open' : '') + '">' + choix + '</div>' : '')
      + (vue === 'sources' || vue === 'formules' ? '<button type="button" class="dx-btn dx-primary dx-add" data-vers="dxAjout">Ajouter<span class="dx-long">&nbsp;' + (vue === 'sources' ? 'une source' : 'une requête') + '</span></button>' : '')
      + (vue === 'catalogue' ? '<button type="button" class="dx-btn dx-add" data-reclasser>Reclasser<span class="dx-long">&nbsp;les offres</span></button>' : '');
  }

  /* ── Tableau de bord ── */
  function accueil() {
    var t = donnees.tableau, w = donnees.whatsapp, av = donnees.a_verifier;
    var h = '<p class="dx-intro">' + INTRO.accueil + '</p><div class="dx-kpis">' + [['Recherches aujourd’hui', t.chasses_jour], ['Offres nouvelles', t.offres_nouvelles_jour], ['Alertes envoyées', t.alertes_jour], ['Offres déposées', t.depots_jour], ['À vérifier', t.a_verifier]]
      .map(function (x) { return '<div class="dx-kpi"><span>' + x[0] + '</span><b>' + esc(x[1]) + '</b></div>'; }).join('') + '</div>';
    if (t.recherches.length) h += panneau('Recherches les plus fréquentes', 'Sur les 7 derniers jours.', '<div class="dx-chips">' + t.recherches.map(function (r) { return '<span class="dx-chip">' + esc(r.requete) + ' (' + esc(r.pays) + ') : ' + esc(r.n) + '</span>'; }).join('') + '</div>');
    h += panneau('À vérifier (' + av.length + ')', 'Offres reçues de recruteurs ou par WhatsApp, à relire avant publication.', av.length ? '<div class="dx-list">' + av.map(function (o) {
      var louche = (o.liens || []).some(function (x) { return x.alertes.length; }), r = louche ? 'Lien suspect' : o.arnaque != null ? 'Risque ' + o.arnaque + '/100' : '';
      return '<article class="dx-item"><div class="dx-top"><span class="dx-name">' + esc(o.titre) + '</span>' + (r ? '<span class="dx-badge ' + (louche || o.arnaque >= 60 ? 'bad' : o.arnaque >= 40 ? 'warn' : 'ok') + '">' + esc(r) + '</span>' : '') + '</div>'
        + faits([['Employeur', o.employeur || '—'], ['Lieu', [o.lieu, o.pays].filter(Boolean).join(', ') || '—'], ['Contact', o.contact || '—'], ['Reçue par', val(o.canal)]]) + liens(o.liens) + '<p class="dx-text dx-annonce">' + esc(o.extrait) + '</p>'
        + '<div class="dx-actions">' + bouton('Publier', 'data-publier="' + esc(o.id) + '"', 'dx-primary') + bouton('Rejeter', 'data-rejeter="' + esc(o.id) + '"', 'dx-danger') + '</div></article>';
    }).join('') + '</div>' : vide('Aucune offre à vérifier.'));
    var rc = donnees.recruteurs || [];
    h += panneau('Offres de recruteurs (' + rc.length + ')', 'Relisez l’annonce, son lien et ses contacts avant d’ouvrir sa page publique : elle sera visible dans Google.', rc.length ? '<div class="dx-list">' + rc.map(function (o) {
      return '<article class="dx-item"><div class="dx-top"><span class="dx-name">' + esc(o.titre) + '</span>' + (o.ouverte ? '<span class="dx-badge ok">Page ouverte</span>' : '') + '</div>'
        + faits([['Employeur', o.employeur || '—'], ['Lieu', [o.lieu, o.pays].filter(Boolean).join(', ') || '—'], ['Lien', o.lien || '—']]) + '<p class="dx-text">' + esc(o.extrait) + '</p>'
        + '<div class="dx-actions">' + (o.ouverte ? '<a class="dx-btn" href="' + esc(o.chemin) + '" target="_blank" rel="noopener">Voir la page</a>' + bouton('Retirer la page', 'data-page-fermer="' + esc(o.id) + '"', 'dx-danger') : bouton('Ouvrir la page publique', 'data-page-ouvrir="' + esc(o.id) + '"', 'dx-primary')) + '</div></article>';
    }).join('') + '</div>' : vide('Aucune offre déposée par un recruteur.'));
    if (w.pret) h += whatsapp(w);
    view.innerHTML = h;
  }

  function whatsapp(w) {
    var qr = w.qr && /^data:image\/png;base64,[A-Za-z0-9+\/]+={0,2}$/.test(w.qr);
    var h = panneau('WhatsApp', 'Un numéro dédié qui reçoit seulement les offres que vous lui transférez. Aucune réponse, aucun envoi, aucun groupe lu.',
      '<div class="dx-row"><span>' + badge(ETATS[w.etat] || w.etat) + ' ' + esc(w.numero || '') + (w.dernier_message_le ? ' · dernier message le ' + esc(val(w.dernier_message_le)) : '') + '</span>' + (w.etat !== 'deconnecte' ? bouton('Déconnecter', 'data-wa-off', 'dx-danger') : '') + '</div>'
      + (w.erreur ? '<p class="dx-text" style="color:#dc2626">' + esc(w.erreur) + '</p>' : '')
      + (qr ? '<div class="dx-qr"><img src="' + w.qr + '" alt="Code QR à scanner avec WhatsApp" width="220" height="220"><span class="dx-hint">Sur le téléphone : WhatsApp, Appareils connectés, Connecter un appareil, puis scannez ce code.</span></div>' : ''));
    h += panneau('Messages reçus', '', w.messages.length ? w.messages.map(function (m) {
      return '<div class="dx-row"><span>' + esc(val(m.recu_le)) + ' · ' + esc(m.type) + (m.statut === 'traite' ? ' · ' + esc(m.offres_creees) + ' créée(s), ' + esc(m.offres_fusionnees) + ' fusionnée(s), ' + esc(m.offres_a_verifier) + ' à vérifier' : '') + (m.motif ? ' · ' + esc(m.motif) : '') + '</span>' + badge(m.statut) + '</div>';
    }).join('') : vide('Aucun message reçu.'));
    h += panneau('Numéros autorisés', 'Seuls ces numéros sont lus. Ils sont enregistrés hachés.',
      (w.expediteurs.length ? w.expediteurs.map(function (x) { return '<div class="dx-row"><span><b>' + esc(x.numero_masque) + '</b> ' + esc(x.libelle || '') + '</span>' + badge(x.actif ? 'actif' : 'désactivé') + bouton(x.actif ? 'Désactiver' : 'Réactiver', 'data-exp="' + esc(x.id) + '" data-actif="' + (x.actif ? 0 : 1) + '"') + '</div>'; }).join('') : '')
      + '<h4 class="dx-h">Autoriser un numéro</h4><div class="dx-grid">' + champ('dxNum', 'Numéro WhatsApp', entree('dxNum', 'type="tel" placeholder="+229 …"'), 'Avec l’indicatif du pays.') + champ('dxLib', 'Nom (facultatif)', entree('dxLib', 'type="text" maxlength="80"')) + '</div><div class="dx-actions">' + bouton('Autoriser ce numéro', 'data-exp-ajout', 'dx-primary') + '</div>');
    h += panneau('Connexion WhatsApp', 'À régler une seule fois.',
      '<div class="dx-grid"><label class="dx-choice"><input type="radio" name="dxPas" value="qr"' + (w.passerelle === 'qr' ? ' checked' : '') + '><span><b>Code QR</b><small>Pont <code>whatsapp-pont/</code> sur un serveur Node</small></span></label>'
      + '<label class="dx-choice"><input type="radio" name="dxPas" value="cloud"' + (w.passerelle === 'cloud' ? ' checked' : '') + '><span><b>API officielle WhatsApp Cloud</b><small>Compte Meta for Developers</small></span></label></div>'
      + (w.passerelle === 'cloud' ? '<p class="dx-hint">Adresse du webhook à déclarer chez Meta : <code>' + esc(w.webhook) + '</code></p>' : '')
      + '<h4 class="dx-h">Secrets</h4><div class="dx-grid">' + Object.keys(SECRETS).map(function (k) {
        return champ('dxS-' + k, SECRETS[k], '<div class="dx-inline">' + entree('dxS-' + k, 'type="password" autocomplete="new-password" placeholder="Nouvelle valeur"') + bouton('Enregistrer', 'data-secret="' + k + '"') + '</div>', w.secrets[k] ? 'Valeur déjà définie.' : 'Pas encore définie.');
      }).join('') + '</div>');
    return h;
  }

  /* ── Listes ── */
  function actions(l, i) {
    if (!l._actions || !l._actions.length) return '';
    return l._actions.map(function (a, k) {
      var saisies = '';
      if (a.demande) saisies = '<div class="dx-grid">' + Object.keys(a.demande).map(function (d) {
        var id = 'dxD-' + i + '-' + d, m = /^(.*?)\s*\((.*)\)\s*$/.exec(a.demande[d]), libelle = m ? m[1] : a.demande[d];
        if (d === 'domaine' && m) return champ(id, libelle, liste(id, [['', 'Ne pas changer']].concat(m[2].split(', ').concat('Autres').map(function (x) { return [x, x]; })), ''), '', true);
        return champ(id, libelle, entree(id, 'type="text" placeholder="' + esc(m ? m[2] : '') + '"'), '', true);
      }).join('') + '</div>';
      var b = bouton(a.libelle, 'data-ligne="' + i + '" data-action="' + k + '"', /Rejeter|Couper|Désactiver/.test(a.libelle) ? 'dx-danger' : '');
      return a.demande ? saisies + '<div class="dx-actions">' + b + '</div>' : b;
    }).join('');
  }
  function carte(nom, etat, f, l, i, extra) {
    var simples = '', riches = '';
    (l._actions || []).forEach(function (a, k) { var seul = {_actions: [a]}; var h = actions(seul, i).replace('data-action="0"', 'data-action="' + k + '"'); if (a.demande) riches += h; else simples += h; });
    return '<article class="dx-item"><div class="dx-top"><span class="dx-name">' + esc(nom) + '</span>' + (etat ? badge(etat) : '') + '</div>' + faits(f) + (extra || '') + riches + (simples ? '<div class="dx-actions">' + simples + '</div>' : '') + '</article>';
  }
  var CARTES = {
    sources: function (l, i) { return carte(l.identifiant, val(l.statut), [['Canal', val(l.canal)], ['Pays', val(l.pays)], ['Service', val(l.service)], ['Offres', l.offres], ['Rendement', l.rendement], ['Fiabilité', l.fiabilite], ['Dernière offre', val(l.derniere)], ['Origine', val(l.origine)]], l, i); },
    formules: function (l, i) { return carte(l.modele, val(l.etat), [['Canal', l.chercheur], ['Pays', l.pays === '*' ? 'Tous' : val(l.pays)], ['Service', val(l.service)], ['Utilisations', l.utilisations], ['Offres', l.offres], ['Rendement', l.rendement], ['Origine', val(l.origine)]], l, i); },
    chasses: function (l, i) { return carte(l.requete, val(l.statut), [['Début', val(l.date)], ['Pays', val(l.pays)], ['Service', val(l.service)], ['Palier', l.palier], ['Durée', l.duree], ['Offres', l.offres], ['Appels', l.appels], ['Détail par canal', l.detail || '—', true]], l, i); },
    eclaireur: function (l, i) { return carte(l.proposition, l.resultat, [['Type', l.type], ['Date', val(l.date)], ['Pays', val(l.pays)], ['Service', val(l.service)], ['Offres', l.offres]], l, i); }
  };

  function correspond(l, q) {
    return !q || Object.keys(l).some(function (k) { return k.charAt(0) !== '_' && (String(l[k]) + ' ' + val(l[k])).toLowerCase().indexOf(q) !== -1; });
  }
  function dessiner() {
    var q = $('dxQ') ? $('dxQ').value.trim().toLowerCase() : '';
    var sel = lignes.map(function (l, i) { return [l, i]; }).filter(function (x) {
      return correspond(x[0], q) && Object.keys(filtres).every(function (k) { return k === 'chercheur' || x[0][k] === filtres[k]; });
    });
    var h = '<p class="dx-intro">' + INTRO[vue] + '</p>';
    var rien = q || Object.keys(filtres).length ? 'Aucun résultat avec ces critères.' : 'Rien à afficher pour le moment.';
    if (vue === 'chercheurs') h += canaux(q) || vide(rien);
    else if (vue === 'catalogue') h += catalogue(sel) || vide(rien);
    else {
      h += sel.length ? '<div class="dx-list">' + sel.slice(0, montre).map(function (x) { return CARTES[vue](x[0], x[1]); }).join('') + '</div>' : vide(rien);
      if (sel.length > montre) h += '<div class="dx-more">' + bouton('Afficher plus (' + (sel.length - montre) + ' restants)', 'data-plus') + '</div>';
    }
    if (vue === 'sources' || vue === 'formules') h += formulaire();
    var saisies = {};
    view.querySelectorAll('[id^="dxA-"],[id^="dxD-"]').forEach(function (x) { saisies[x.id] = x.value; });
    view.innerHTML = h;
    Object.keys(saisies).forEach(function (id) { if ($(id)) $(id).value = saisies[id]; });
  }

  function canaux(q) {
    var groupes = [];
    lignes.forEach(function (l, i) {
      if (l.pays === 'tous') groupes.push({tete: l, i: i, pays: []});
      else if (groupes.length) groupes[groupes.length - 1].pays.push([l, i]);
    });
    groupes = groupes.filter(function (g) { return correspond(g.tete, q) || g.pays.some(function (p) { return correspond(p[0], q); }); });
    return groupes.length ? '<div class="dx-list">' + groupes.map(function (g) {
      return '<article class="dx-item"><div class="dx-top"><span class="dx-name">' + esc(g.tete.chercheur) + '</span>' + badge(g.tete.etat) + '</div>'
        + (g.pays.length ? '<div>' + g.pays.map(function (p) { var l = p[0]; return '<div class="dx-row"><span><b>' + esc(l.pays) + '</b> · ' + esc(val(l.service)) + '<br><span class="dx-hint">' + esc(l.appels) + ' appels, ' + esc(l.offres) + ' offres, rendement ' + esc(l.rendement) + '</span></span>' + badge(l.etat) + actions(l, p[1]) + '</div>'; }).join('') + '</div>' : '<span class="dx-hint">Pas encore de chiffres pour ce canal.</span>')
        + '<div class="dx-actions">' + actions(g.tete, g.i) + '</div></article>';
    }).join('') + '</div>' : '';
  }

  function catalogue(sel) {
    function de(types) { return sel.filter(function (x) { return types.indexOf(x[0].type) !== -1; }); }
    var h = '', corriger = de(['non classée', 'faible confiance']), metiers = de(['nouveau métier']), rep = de(['répartition']), demande = de(['en hausse', 'demande non servie']);
    if (corriger.length) h += panneau('Offres à corriger (' + corriger.length + ')', 'Offres non classées ou dont le classement est peu sûr.', '<div class="dx-list">' + corriger.slice(0, montre).map(function (x) { var l = x[0]; return carte(l.offre, l.type, [['Pays', val(l.pays)], ['Domaine', l.domaine], ['Entreprise', l.employeur || '—'], ['Note', l.note]], l, x[1]); }).join('') + '</div>');
    if (metiers.length) h += panneau('Nouveaux métiers repérés (' + metiers.length + ')', 'Validez, rejetez ou fusionnez avec un métier existant.', '<div class="dx-list">' + metiers.map(function (x) { return carte(x[0].offre, '', [['Offres', x[0].note]], x[0], x[1]); }).join('') + '</div>');
    if (demande.length) h += panneau('Demande', 'Métiers en hausse et recherches qui trouvent trop peu d’offres.', demande.map(function (x) { var l = x[0]; return '<div class="dx-row"><span><b>' + esc(l.offre) + '</b> ' + esc(l.pays) + ' · ' + esc(l.note) + '</span>' + badge(l.type) + '</div>'; }).join(''));
    if (rep.length) h += panneau('Offres publiées par domaine', 'Les groupes les plus fournis en premier.', rep.map(function (x) { var l = x[0]; return '<div class="dx-row"><span><b>' + esc(l.domaine) + '</b><br><span class="dx-hint">' + esc(val(l.pays)) + ' · ' + esc(val(l.service)) + '</span></span><b>' + esc(l.offre) + '</b></div>'; }).join(''));
    return h;
  }

  function formulaire() {
    var services = [['emploi','Emploi'],['stage','Stage'],['bourse','Bourse']];
    if (vue === 'sources') return panneau('Ajouter une source', 'Un site, une page Facebook ou une chaîne Telegram où paraissent des offres.',
      '<div class="dx-grid">' + champ('dxA-url', 'Adresse de la source', entree('dxA-url', 'type="url" placeholder="https://… ou t.me/…"'), '', true)
      + champ('dxA-pays', 'Pays', entree('dxA-pays', 'type="text" maxlength="2" autocapitalize="characters" placeholder="BJ"'), 'Code à 2 lettres : BJ, TG, SN, CI…')
      + champ('dxA-service', 'Type d’offres', liste('dxA-service', services, 'emploi'))
      + champ('dxA-liste', 'Page qui liste les offres (facultatif)', entree('dxA-liste', 'type="url" placeholder="https://…"'), 'Permet de lire le site directement.', true)
      + '</div><div class="dx-actions">' + bouton('Ajouter la source', 'data-ajouter="sourceAjouter"', 'dx-primary') + '</div>', 'dxAjout');
    var ch = donnees.choix_chercheurs || {};
    return panneau('Ajouter une requête', 'La phrase que le détecteur tapera. Les mots entre accolades sont remplacés automatiquement.',
      '<div class="dx-grid">' + champ('dxA-chercheur', 'Canal', liste('dxA-chercheur', Object.keys(ch).map(function (k) { return [k, ch[k]]; }), ''))
      + champ('dxA-service', 'Type d’offres', liste('dxA-service', services, 'emploi'))
      + champ('dxA-pays', 'Pays', entree('dxA-pays', 'type="text" maxlength="2" placeholder="BJ" value="*"'), 'Code à 2 lettres, ou * pour tous les pays.')
      + champ('dxA-modele', 'Requête', entree('dxA-modele', 'type="text" maxlength="500" placeholder="{metier} recrutement {pays_nom}"'), 'Disponibles : {metier}, {synonymes_or}, {pays_nom}, {ville}, {sites_or}, {groupes_or}.', true)
      + '</div><div class="dx-actions">' + bouton('Ajouter la requête', 'data-ajouter="formuleAjouter"', 'dx-primary') + '</div>', 'dxAjout');
  }

  /* ── Réglages ── */
  function reglages() {
    var parCle = {}; lignes.forEach(function (l, i) { parCle[l.cle] = [l, i]; });
    var classes = {}; GROUPES.forEach(function (g) { g[1].forEach(function (k) { classes[k] = 1; }); });
    var groupes = GROUPES.concat([['Autres réglages', Object.keys(parCle).filter(function (k) { return !classes[k]; })]]);
    view.innerHTML = '<p class="dx-intro">' + INTRO.reglages + '</p>' + groupes.map(function (g) {
      var champs = g[1].filter(function (k) { return parCle[k]; }).map(function (k) {
        var l = parCle[k][0], i = parCle[k][1], r = REG[k] || [k], id = 'dxR-' + i, diff = String(l.valeur) !== String(l.defaut);
        var c = (l.defaut === 'oui' || l.defaut === 'non') ? liste(id, [['oui','Oui'],['non','Non']], l.valeur) : entree(id, 'type="text"' + (/^-?[\d.]+$/.test(l.defaut) ? ' inputmode="decimal"' : '') + ' value="' + esc(l.valeur) + '"');
        c = c.replace('class="dx-in"', 'class="dx-in" data-reg="' + i + '" data-initial="' + esc(l.valeur) + '"');
        return champ(id, r[0], c, (r[1] ? esc(r[1]) + ' ' : '') + (diff ? 'Par défaut : ' + esc(l.defaut || 'vide') + '. <button type="button" class="dx-btn" data-defaut="' + esc(k) + '">Rétablir</button>' : ''));
      }).join('');
      return champs ? panneau(g[0], '', '<div class="dx-grid">' + champs + '</div>') : '';
    }).join('') + '<div class="dx-save" hidden><span></span>' + bouton('Enregistrer les réglages', 'data-enregistrer', 'dx-primary') + '</div>';
    chercherReglage();
  }
  function chercherReglage() {
    var q = $('dxQ') ? $('dxQ').value.trim().toLowerCase() : '';
    view.querySelectorAll('.dx-panel').forEach(function (p) {
      var n = 0;
      p.querySelectorAll('.dx-field').forEach(function (f) { var ok = !q || f.textContent.toLowerCase().indexOf(q) !== -1; f.hidden = !ok; if (ok) n++; });
      p.hidden = !n;
    });
  }
  function modifies() { return Array.prototype.filter.call(view.querySelectorAll('[data-reg]'), function (x) { return x.value !== x.dataset.initial; }); }
  function suivre() {
    var barreSave = view.querySelector('.dx-save'); if (!barreSave) return;
    view.querySelectorAll('[data-reg]').forEach(function (x) { x.closest('.dx-field').classList.toggle('changed', x.value !== x.dataset.initial); });
    var n = modifies().length; barreSave.hidden = !n;
    barreSave.querySelector('span').textContent = n + (n > 1 ? ' modifications non enregistrées' : ' modification non enregistrée');
  }

  /* ── Actions : la page n'est rechargée qu'en cas de succès (rien de saisi n'est perdu sur une erreur) ── */
  async function envoyer(btn, action, data) {
    if (btn) btn.disabled = true;
    var j = await post(action, data);
    showToast(j.message, j.success ? 'success' : 'error');
    if (btn) btn.disabled = false;
    return j.success;
  }
  /* Liens d'une annonce (D-185) : écrits, jamais cliquables, avec ce qui doit alerter. */
  function liens(l) {
    if (!l || !l.length) return '<p class="dx-liens ok">Aucun lien dans cette annonce.</p>';
    var mauvais = l.some(function (x) { return x.alertes.length; });
    return '<div class="dx-liens' + (mauvais ? ' bad' : '') + '"><b>' + (mauvais ? 'Vérifiez ces liens avant de publier' : 'Liens de l’annonce') + '</b>'
      + l.map(function (x) { return '<div>' + esc(x.lien) + (x.alertes.length ? '<em>' + esc(x.alertes.join(', ')) + '</em>' : '') + '</div>'; }).join('') + '</div>';
  }
  function agir(btn, quoi, params) { return envoyer(btn, 'detAgir', {quoi: quoi, params: JSON.stringify(params)}); }
  function vider(prefixe) { view.querySelectorAll('[id^="' + prefixe + '"]').forEach(function (x) { if (x.tagName === 'INPUT') x.value = x.defaultValue; }); }

  root.addEventListener('click', async function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var d = b.dataset, ok = false;
    if (d.vue) { if (d.vue === vue) return; vue = d.vue; filtres = {}; try { sessionStorage.setItem('ph_det_vue', vue); } catch (x) {}
      var haut = root.getBoundingClientRect().top + window.scrollY - (parseFloat(getComputedStyle(nav).top) || 0);
      if (window.scrollY > haut) window.scrollTo(0, haut);
      return charger(); }
    if ('recharger' in d) return charger();
    if ('filtres' in d) { var f = tools.querySelector('.dx-filters'); b.setAttribute('aria-expanded', f.classList.toggle('open')); return; }
    if (d.vers) { var cible = $(d.vers); if (cible) { cible.scrollIntoView({behavior: 'smooth'}); var c = cible.querySelector('input,select'); if (c) c.focus({preventScroll: true}); } return; }
    if ('plus' in d) { montre += 30; return dessiner(); }
    if ('reclasser' in d) ok = await agir(b, 'catalogueReclasser', {});
    else if (d.publier) ok = await envoyer(b, 'aVerifier', {id: d.publier, decision: 'publier'});
    else if (d.pageOuvrir) ok = await envoyer(b, 'pageOffre', {id: d.pageOuvrir, decision: 'ouvrir'});
    else if (d.pageFermer) ok = await envoyer(b, 'pageOffre', {id: d.pageFermer, decision: 'fermer'});
    else if (d.rejeter) { if (!await customConfirm('Cette offre ne sera pas publiée.', {title: 'Rejeter l’offre ?', okText: 'Rejeter'})) return; ok = await envoyer(b, 'aVerifier', {id: d.rejeter, decision: 'rejeter'}); }
    else if ('waOff' in d) { if (!await customConfirm('Les messages transférés ne seront plus reçus.', {title: 'Déconnecter WhatsApp ?', okText: 'Déconnecter'})) return; ok = await envoyer(b, 'waDeconnecter', {}); }
    else if (d.exp) ok = await envoyer(b, 'waExpediteurActif', {id: d.exp, actif: d.actif});
    else if ('expAjout' in d) { ok = await envoyer(b, 'waExpediteur', {numero: $('dxNum').value, libelle: $('dxLib').value}); }
    else if (d.secret) { var s = $('dxS-' + d.secret); ok = await envoyer(b, 'waSecret', {nom: d.secret, valeur: s.value}); if (ok) s.value = ''; }
    else if (d.ajouter) { var p = {}; view.querySelectorAll('[id^="dxA-"]').forEach(function (x) { p[x.id.slice(4)] = x.value.trim(); }); ok = await agir(b, d.ajouter, p); if (ok) vider('dxA-'); }
    else if (d.ligne !== undefined) {
      var a = lignes[d.ligne]._actions[d.action], params = Object.assign({}, a);
      delete params.action; delete params.libelle; delete params.demande;
      if (a.demande) Object.keys(a.demande).forEach(function (k) { params[k] = $('dxD-' + d.ligne + '-' + k).value; });
      if (/Rejeter/.test(a.libelle) && !await customConfirm('Cet élément ne sera plus proposé.', {title: 'Rejeter ?', okText: 'Rejeter'})) return;
      ok = await agir(b, a.action, params);
    }
    else if (d.defaut) ok = await agir(b, 'reglageDefaut', {cle: d.defaut});
    else if ('enregistrer' in d) {
      var liste_ = modifies(), rates = 0; b.disabled = true;
      for (var n = 0; n < liste_.length; n++) {
        var j = await post('detAgir', {quoi: 'reglage', params: JSON.stringify({cle: lignes[liste_[n].dataset.reg].cle, valeur: liste_[n].value})});
        if (j.success) liste_[n].dataset.initial = liste_[n].value;
        else { rates++; showToast((REG[lignes[liste_[n].dataset.reg].cle] || ['Réglage'])[0] + ' : ' + j.message, 'error'); }
      }
      b.disabled = false; suivre();
      if (!rates) { showToast('Réglages enregistrés.', 'success'); ok = true; }
    }
    else return;
    if (ok) charger(true);
  });
  root.addEventListener('change', async function (e) {
    var x = e.target;
    if (x.dataset.filtre) { if (x.value) filtres[x.dataset.filtre] = x.value; else delete filtres[x.dataset.filtre]; montre = 30; return charger(true); }
    if (x.name === 'dxPas') { if (await envoyer(null, 'waPasserelle', {passerelle: x.value})) charger(true); }
    if (x.dataset.reg !== undefined) suivre();
  });
  root.addEventListener('input', function (e) {
    if (e.target.id === 'dxQ') { montre = 30; if (vue === 'reglages') chercherReglage(); else if (donnees) dessiner(); }
    if (e.target.dataset.reg !== undefined) suivre();
  });

  var lance = false;
  window.detCharger = function () { if (!lance) { lance = true; charger(); } else charger(true); hauteurs(); };
  if (document.getElementById('pane-detecteur').classList.contains('active')) window.detCharger();
})();
