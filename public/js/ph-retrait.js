/* D-095 — Formulaire de retrait : un numéro enregistré se choisit d'un appui ; un nouveau, c'est un réseau puis le numéro.
 * La devise, l'indicatif et le code Moneroo suivent le réseau ; le serveur les recalcule de son côté. */
(function () {
  'use strict';
  var C = window.PH_RETRAIT; if (!C) return;
  var $ = function (i) { return document.getElementById(i); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var e = { mode: 'live', pays: 'BJ', methode: '', numero: 0, passerelle: 'moneroo', nouveau: false, envoi: false, exact: 0 };
  var solde = function () { return Math.max(0, Math.floor((typeof SOLDE_DISPONIBLE === 'object' ? SOLDE_DISPONIBLE : {})[e.mode] || 0)); };
  var fcfa = function (n) { return Math.round(n).toLocaleString('fr-FR').replace(/ /g, ' ') + ' FCFA'; };
  /* Le montant se tape dans la devise choisie sur la page ; ce qui part est toujours un nombre entier de francs CFA, écrit avant de confirmer. */
  var dev = function () { return window.PH_DEVISE || { code: 'XOF', nom: 'FCFA', par: 1, dec: 0 }; };
  var essai = function () { return e.nouveau && e.methode === C.essai; };   // réseau de test Moneroo : dollars d'essai
  var saisi = function () { return Number($('rtMontant').value || 0); };
  /* Le solde affiché est arrondi au centime : le taper en entier retire exactement le solde, jamais un franc de plus ou de moins. */
  var arrondi = function (fcfa) { var p = Math.pow(10, dev().dec); return Math.round(fcfa / dev().par * p) / p; };
  var envoi = function () { return essai() ? saisi() : (e.exact || (saisi() && saisi() === arrondi(solde()) ? solde() : Math.round(saisi() * dev().par))); };
  var ecrit = function (n) { var d = dev(); return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: d.dec, maximumFractionDigits: d.dec }).replace(/ /g, ' ') + ' ' + d.nom; };
  var somme = function () { return essai() ? saisi() + ' $ US d’essai' : (dev().code === 'XOF' ? fcfa(envoi()) : ecrit(saisi()) + ' (' + fcfa(envoi()) + ')'); };
  var logo = function (r) { return '<span class="rt-logo" style="background:' + r.fond + ';color:' + r.encre + '" aria-hidden="true">' + esc(r.court) + '</span>'; };
  function reseau(code) {
    var t = null;
    Object.keys(C.pays).forEach(function (p) { C.pays[p].reseaux.forEach(function (r) { if (r.code === code) t = Object.assign({ pays: p }, r); }); });
    return t;
  }
  function choisi() { return C.numeros.filter(function (n) { return n.id === e.numero; })[0]; }

  function numeros() {
    var b = $('rtNumeros'); $('rtBlocNumeros').hidden = !C.numeros.length;
    b.innerHTML = C.numeros.map(function (n) {
      var r = reseau(n.methode);
      return '<div class="rt-num' + (n.id === e.numero ? ' est' : '') + '"><button type="button" class="rt-num-c" data-num="' + n.id + '" aria-pressed="' + (n.id === e.numero) + '">' + logo(r)
        + '<span class="rt-num-t"><b>' + esc(n.numero || n.masque) + '</b><small>' + esc(n.reseau + ', ' + C.pays[n.pays].nom + (n.nom ? ' (' + n.nom + ')' : '')) + '</small></span></button>'
        + '<button type="button" class="rt-num-x" data-retirer="' + n.id + '" aria-label="Retirer ce numéro de la liste" title="Retirer de la liste">'
        + '<svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div>';
    }).join('') + (e.nouveau ? '' : '<button type="button" class="rt-lien" data-nouveau>Utiliser un autre numéro</button>');
  }
  function reseaux() {
    var p = C.pays[e.pays];
    var liste = p.reseaux.slice();
    if (e.mode === 'sandbox') liste.push({ code: C.essai, nom: 'Test Moneroo', court: 'Test', fond: '#64748b', encre: '#ffffff' });
    if (!liste.some(function (r) { return r.code === e.methode; })) e.methode = '';
    $('rtReseaux').innerHTML = liste.map(function (r) {
      return '<button type="button" role="radio" class="rt-res' + (r.code === e.methode ? ' est' : '') + '" aria-checked="' + (r.code === e.methode) + '" data-res="' + r.code + '">' + logo(r) + '<span>' + esc(r.nom) + '</span></button>';
    }).join('');
    $('rtIndicatif').textContent = e.methode === C.essai ? 'Test' : '+' + p.indicatif;
    $('rtMsisdn').placeholder = e.methode === C.essai ? '4149518161' : p.exemple;
  }
  /* D-154 : numéros d'essai publiés par les passerelles, à choisir par leur résultat ; en mode essai seulement. */
  function essais() {
    var l = (C.essais || {})[e.methode], ici = $('rtMsisdn').value.replace(/\D+/g, '');
    $('rtBlocEssais').hidden = e.mode !== 'sandbox' || !e.methode;
    $('rtEssais').hidden = !l;
    $('rtEssais').innerHTML = (l || []).map(function (n, i) { return '<button type="button" data-essai="' + n + '" aria-pressed="' + (ici === n) + '">' + ['Réussi', 'Échoué', 'En attente'][i] + '</button>'; }).join('');
    $('rtEssaisNote').textContent = !l ? 'Aucun numéro d\'essai n\'est publié pour ce réseau. Choisissez « Test Moneroo ».'
      : (e.methode === C.essai ? 'Numéros donnés par Moneroo. Montant en dollars d\'essai.' : 'Numéros donnés par PawaPay : il doit être relié à Moneroo en mode essai. Sinon, choisissez « Test Moneroo ».');
  }
  /* D-156 : la passerelle qui envoie l'argent est toujours écrite ; un appui ouvre la liste. */
  function listePass(o) { $('rtPassL').hidden = !o; $('rtPassB').setAttribute('aria-expanded', o); }
  function passerelle(b) {
    e.passerelle = b.dataset.pass;
    $('rtPassL').querySelectorAll('[data-pass]').forEach(function (x) { x.setAttribute('aria-checked', x === b); });
    $('rtPassI').src = b.querySelector('img').src; $('rtPassN').textContent = $('rtRecapPass').textContent = b.dataset.nom;
    listePass(false); etat(); $('rtPassB').focus();
  }
  function passer(mode) {
    e.mode = mode; $('rtMsisdn').value = '';   // un numéro d'essai ne reste jamais dans le champ du mode réel
    var s = mode === 'sandbox';
    e.nouveau = s || !C.numeros.length; e.numero = e.nouveau ? 0 : C.numeros[0].id; e.methode = s ? C.essai : '';
  }
  function numeroOk() {
    var n = $('rtMsisdn').value.replace(/\D+/g, ''), p = C.pays[e.pays];
    if (e.methode === C.essai) return n.length >= 6;
    if (n.slice(0, 2) === '00') n = n.slice(2);
    return p.longueurs.indexOf(n.length) >= 0 || (n.indexOf(p.indicatif) === 0 && p.longueurs.indexOf(n.length - 3) >= 0);
  }
  /* Numéro tapé, remis au propre : c'est celui-là qu'on relit avant d'envoyer. */
  function tape() {
    var n = $('rtMsisdn').value.replace(/\D+/g, ''), p = C.pays[e.pays];
    if (!n || e.methode === C.essai) return n;
    if (n.slice(0, 2) === '00') n = n.slice(2);
    if (n.indexOf(p.indicatif) === 0 && p.longueurs.indexOf(n.length - 3) >= 0) n = n.slice(3);
    var i = n.length % 2;
    return '+' + p.indicatif + ' ' + ((i ? n[0] + ' ' : '') + (n.slice(i).match(/../g) || []).join(' ')).trim();
  }
  function recap(m, s, n) {
    var num = n && !e.nouveau ? n.numero || n.masque : (e.nouveau ? tape() : ''), r = n && !e.nouveau ? reseau(n.methode) : (e.nouveau && e.methode ? reseau(e.methode) || { nom: 'Test Moneroo' } : null), d = dev();
    $('rtPart').classList.toggle('vide', !m || !num);
    $('rtRecapMontant').textContent = m ? (essai() ? saisi() + ' $ US' : fcfa(m)) : 'Aucun montant';
    $('rtRecapNumero').textContent = num || 'Aucun numéro';
    $('rtRecapReseau').textContent = r ? r.nom + (r.pays ? ', ' + C.pays[r.pays].nom : '') : 'À choisir';
    $('rtRecapReste').textContent = essai() ? 'Essai' : (m > s ? 'Solde dépassé' : (d.code === 'XOF' ? fcfa(s - m) : ecrit((s - m) / d.par)));
  }
  /* Le bouton dit toujours « Retirer » ; ce qui manque est écrit juste au-dessus. Appuyer trop tôt amène au champ à remplir. */
  var champ = '';
  function etat() {
    champ = 'rtMontant';
    var s = solde(), m = envoi(), b = $('rtSubmitBtn'), n = choisi(), manque = '';
    var d = dev(), autre = d.code !== 'XOF' && !essai();
    $('rtSolde').textContent = d.code === 'XOF' ? fcfa(s) : ecrit(s / d.par);
    $('rtUnite').textContent = essai() ? '$ US' : d.nom;
    $('rtEnvoi').hidden = !(autre && m); $('rtEnvoi').textContent = autre && m ? 'Le numéro recevra ' + fcfa(m) + '.' : '';
    $('rtBlocNouveau').hidden = !e.nouveau;
    $('rtMode').querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x.dataset.mode === e.mode); });
    $('rtModeNote').hidden = e.mode === 'live';
    var garde = e.nouveau && e.mode === 'live';
    essais();
    $('rtBlocGarde').hidden = !garde;
    if (!m) manque = 'Indiquez le montant';
    else if (m < 1 || ((essai() || dev().code === 'XOF') && saisi() % 1)) manque = 'Montant entier, sans virgule';
    else if (m > s) manque = 'Le montant dépasse le solde';
    else if (!e.nouveau && !n) manque = 'Choisissez un numéro';
    else if (e.nouveau && !e.methode) manque = 'Choisissez le réseau';
    else if (e.nouveau && !numeroOk()) manque = 'Complétez le numéro';
    $('rtMontant').setAttribute('aria-invalid', m > s);
    recap(m, s, n);
    if (m && m <= s) champ = e.nouveau ? (e.methode ? 'rtMsisdn' : 'rtReseaux') : 'rtNumeros';
    b.disabled = e.envoi; b.dataset.pret = manque ? '' : '1';
    $('rtManque').textContent = manque; $('rtManque').hidden = !manque; $('rtManque').classList.remove('appel');
    var vers = n && !e.nouveau ? n.reseau : ((reseau(e.methode) || {}).nom || 'Test Moneroo');
    b.textContent = e.envoi ? 'Envoi en cours…' : (manque ? 'Retirer' + (m && m <= s ? ' ' + somme() : '') : 'Retirer ' + somme() + ' vers ' + vers);
  }
  function tout() { numeros(); reseaux(); etat(); }
  function erreur(t) { var z = $('rtErreur'); z.hidden = !t; z.textContent = t || ''; if (t) z.scrollIntoView({ block: 'nearest' }); }

  window.openNewRetrait = function () {
    $('retraitForm').reset(); e.envoi = false; listePass(false);
    passer(typeof currentRevMode !== 'undefined' && currentRevMode === 'sandbox' ? 'sandbox' : 'live'); e.exact = 0; $('rtPays').value = e.pays; erreur(''); tout();
    $('newRetraitOverlay').classList.add('open'); document.body.style.overflow = 'hidden';
    if (window.matchMedia('(min-width:760px)').matches) $('rtMontant').focus();
  };
  window.closeNewRetrait = function () { $('newRetraitOverlay').classList.remove('open'); document.body.style.overflow = ''; };
  document.addEventListener('keydown', function (k) { if (k.key === 'Escape' && $('newRetraitOverlay').classList.contains('open')) window.closeNewRetrait(); });

  function poster(url, d) {
    d.csrf_token = C.jeton;
    return fetch(C.base + url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(d) }).then(function (r) { return r.json(); });
  }
  $('newRetraitOverlay').addEventListener('click', function (v) {
    var b = v.target.closest('button'); if (!b) return;
    if (b.id === 'rtPassB') { listePass($('rtPassL').hidden); return; }
    if (b.dataset.pass) { passerelle(b); return; }
    if (b.dataset.mode) { passer(b.dataset.mode); tout(); }
    else if (b.dataset.essai) { $('rtMsisdn').value = b.dataset.essai; etat(); }
    else if (b.dataset.num) { e.numero = +b.dataset.num; e.nouveau = false; tout(); }
    else if ('nouveau' in b.dataset) { e.nouveau = true; e.numero = 0; tout(); $('rtBlocNouveau').scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
    else if (b.dataset.res) { if (e.mode === 'sandbox') $('rtMsisdn').value = ''; e.methode = b.dataset.res; reseaux(); etat(); $('rtMsisdn').focus(); }
    else if (b.dataset.retirer) {
      if (!b.classList.contains('sur')) { b.classList.add('sur'); b.textContent = 'Retirer ?'; setTimeout(function () { if (b.isConnected) numeros(); }, 3500); return; }
      poster('/api/admin/retraits/numeros', { id: +b.dataset.retirer }).then(function (d) {
        C.numeros = d.numeros || C.numeros;
        if (!choisi()) { e.numero = C.numeros.length ? C.numeros[0].id : 0; e.nouveau = !C.numeros.length; }
        tout();
      }).catch(function () { erreur('Connexion impossible : le numéro n\'a pas été retiré.'); });
    }
  });
  /* Nouvelle devise : le montant déjà tapé est converti, pas remis à zéro. */
  var avant = dev();
  document.addEventListener('ph:devise', function () {
    var m = e.exact || Math.round(saisi() * avant.par), p = Math.pow(10, dev().dec); avant = dev();
    if (m && !essai()) { $('rtMontant').value = Math.floor(m / dev().par * p) / p; e.exact = m; }
    etat();
  });
  $('rtPays').addEventListener('change', function () { e.pays = this.value; e.methode = ''; reseaux(); etat(); });
  $('retraitForm').addEventListener('input', function (v) { if (v.target.id === 'rtMontant') e.exact = 0; erreur(''); etat(); });
  /* D-153 : « Retirer » ouvre la demande de mot de passe ; rien ne part avant. */
  var code = $('rtCode');
  function codeErreur(t) { var z = $('rtCodeErreur'); z.hidden = !t; z.textContent = t || ''; }
  function fermerCode() { $('rtMdp').value = ''; codeErreur(''); if (code.open) code.close(); }
  function envoyant(o) { e.envoi = o; $('rtCodeOui').disabled = $('rtCodeNon').disabled = o; $('rtCodeOui').textContent = o ? 'Envoi en cours…' : 'Confirmer'; etat(); }
  $('retraitForm').addEventListener('submit', function (v) {
    v.preventDefault(); etat(); if (e.envoi) return;
    if (!$('rtSubmitBtn').dataset.pret) {
      $('rtManque').classList.add('appel'); var c = $(champ); c.scrollIntoView({ block: 'center', behavior: 'smooth' });
      if (c.tagName !== 'INPUT') c = c.querySelector('button'); if (c) c.focus({ preventScroll: true });
      return;
    }
    erreur(''); codeErreur('');
    $('rtCodeMontant').textContent = somme();
    $('rtCodeVers').textContent = 'vers ' + $('rtRecapNumero').textContent + ' (' + $('rtRecapReseau').textContent + '), par ' + $('rtPassN').textContent;
    code.showModal(); $('rtMdp').focus();
  });
  $('rtCodeNon').addEventListener('click', fermerCode);
  code.addEventListener('cancel', function (v) { v.preventDefault(); if (!e.envoi) fermerCode(); });
  code.addEventListener('keydown', function (k) { if (k.key === 'Escape') k.stopPropagation(); });   // Échap ferme la demande, pas le formulaire derrière
  /* D-158 : accepté par Moneroo ne veut pas dire versé. On relit la passerelle jusqu'à sa vraie réponse, montrée mot pour mot. */
  var suite = $('rtSuite'), lecture = 0;
  function montrer(x) {
    $('rtSuiteI').dataset.ton = x.ton; $('rtSuiteT').textContent = x.titre; $('rtSuiteX').textContent = x.explication || '';
    $('rtSuiteP').hidden = !x.passerelle; $('rtSuiteP').textContent = x.passerelle || '';
  }
  function attendre(r) {
    var moi = ++lecture, essais = 0;
    $('rtSuiteM').textContent = $('rtCodeMontant').textContent; $('rtSuiteV').textContent = $('rtCodeVers').textContent;
    montrer({ ton: 'cours', titre: 'Réponse de la passerelle…', explication: 'Moneroo a reçu la demande. Nous attendons la confirmation.' });
    if (!suite.open) suite.showModal();
    (function lire() {
      setTimeout(function () {
        if (moi !== lecture) return;
        poster('/api/admin/retraits/verify', { id: r.id }).catch(function () { return {}; }).then(function (d) {
          if (moi !== lecture) return;
          var x = d.ecran, fini = x && (x.statut === 'success' || x.statut === 'failed' || x.statut === 'doute');
          if (fini || ++essais >= 8) {
            montrer(x || { ton: 'attente', titre: 'Statut pas encore connu', explication: 'La lecture du statut n’a pas abouti. Il se mettra à jour dans la liste. Ne refaites pas ce retrait.' });
            if (window.phRefreshRetraits) window.phRefreshRetraits();
          } else lire();
        });
      }, essais ? 2500 : 1500);
    })();
  }
  $('rtSuiteF').addEventListener('click', function () { suite.close(); });
  suite.addEventListener('close', function () { lecture++; });
  suite.addEventListener('keydown', function (k) { if (k.key === 'Escape') k.stopPropagation(); });
  $('rtCodeForm').addEventListener('submit', function (v) {
    v.preventDefault(); if (e.envoi) return;
    if (!$('rtMdp').value) { codeErreur('Entrez votre mot de passe.'); $('rtMdp').focus(); return; }
    codeErreur(''); envoyant(true);
    var d = { passerelle: e.passerelle, montant: envoi(), mode: e.mode, mot_de_passe: $('rtMdp').value };
    if (!essai() && dev().code !== 'XOF') { d.saisi = saisi(); d.devise_saisie = dev().code; }
    if (e.nouveau) { d.methode = e.methode; d.msisdn = $('rtMsisdn').value; d.enregistrer = $('rtGarder').checked; } else d.numero_id = e.numero;
    poster('/api/admin/retraits/create', d).then(function (r) {
      envoyant(false);
      if (r.numeros) C.numeros = r.numeros;
      if (r.champ === 'mot_de_passe') { $('rtMdp').value = ''; codeErreur(r.message); $('rtMdp').focus(); return; }
      fermerCode();
      if (r.success) {
        attendre(r);
        window.closeNewRetrait();
      } else {
        erreur(r.message || 'Le retrait n\'a pas été envoyé.');
        if (r.technique) console.error('[Retrait] ' + r.technique);
      }
      if (window.phRefreshRetraits) window.phRefreshRetraits();
    }).catch(function () { envoyant(false); fermerCode(); erreur('Connexion interrompue : vérifiez la liste des retraits avant de recommencer.'); if (window.phRefreshRetraits) window.phRefreshRetraits(); });
  });
})();
