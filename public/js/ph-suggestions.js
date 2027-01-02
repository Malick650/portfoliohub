/*
 * Propositions par métier dans les formulaires CV et portfolio (D-133) : dès que le titre est écrit, des puces « + mot » apparaissent
 * sous « Compétences », « Logiciels » et « Centres d'intérêt ». Un appui ajoute ; ne rien toucher = ne rien ajouter.
 * Métier connu : réponse immédiate sans IA. Autre métier : une demande à l'IA, gardée sur le serveur pour tout le monde.
 * Après une lecture automatique, manquants() demande s'il faut préparer ce que le document ne disait pas.
 */
(function () {
  'use strict';
  var d = document, cv = !!d.getElementById('inp-titre'), titre = d.getElementById(cv ? 'inp-titre' : 'inp-title');
  if (!titre || !d.getElementById('competenceSect')) { return; }
  var BASE = String(typeof BASE_PATH === 'string' ? BASE_PATH : '').replace(/\/$/, ''), MAX = 8;
  var S = null, recu = null, demande = '', minuterie = null;
  var CSS = '.phsug{display:flex;flex-wrap:wrap;gap:8px;margin:4px 0 14px}.phsug[hidden],.phsug.cvs-acc-hidden{display:none}.phsug-t{flex:1 0 100%;font-size:.875rem;color:var(--text-2,#4b5563)}'
    + '.phsug-b{min-height:38px;max-width:100%;padding:6px 12px;display:inline-flex;align-items:center;border:1px solid var(--text-3,#8a93a6);border-radius:8px;background:transparent;color:var(--text,#111827);font:inherit;font-size:.875rem;text-align:left;cursor:pointer}'
    + '.phsug-b:hover,.phsug-b:focus-visible{border-color:#173dff;box-shadow:0 0 0 1px #173dff;outline:0}@media(max-width:768px){.phsug-b{min-height:42px}}';
  var style = d.createElement('style'); style.textContent = CSS; d.head.appendChild(style);
  function studio() { S = window.PHCvStudio && window.PHCvStudio.form ? window.PHCvStudio : S; return S; }   // l'atelier du CV peut finir de se charger après ce fichier
  function val(id) { var e = d.getElementById(id); return e ? String(e.value || '').trim() : ''; }
  function simple(s) { s = String(s || '').toLowerCase(); return (s.normalize ? s.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : s).replace(/[^a-z0-9+#]+/g, ' ').trim(); }

  var LISTES = cv ? [
    { k: 'competences', nom: 'Compétences', sect: 'competenceSect', champ: '[data-key="nom"]', add: function (t) { window.addCompetence({ nom: t, niveau: '3' }); } },
    { k: 'logiciels', nom: 'Logiciels', sect: 'projetSect', champ: '[data-key="nom"]', add: function (t) { window.addProjet({ nom: t, niveau: '3' }); } },
    { k: 'interets', nom: 'Centres d’intérêt', sect: 'interetSect', champ: '[data-key="interet"]', add: function (t) { window.addInteret({ interet: t }); } },
    { k: 'diplomes', plus: 'formations', sect: 'formationSect', champ: '[data-key="diplome"]', add: function (t) { window.addFormation({ diplome: t }); } },
    { k: 'langues', plus: 'langues', sect: 'langueSect', champ: '[data-key="langue"]', add: function (t) { window.addLangue({ langue: t }); } }
  ] : [
    { k: 'competences', nom: 'Compétences', sect: 'competenceSect', champ: '.comp-nom', add: function (t) { window.addDynItem('competence', { nom: t }); } },
    { k: 'langues', plus: 1, sect: 'langueSect', champ: '.lang-nom', add: function (t) { window.addDynItem('langue', { nom: t }); } },
    { k: 'atouts', plus: 1, sect: 'whySect', champ: 'input', add: function (t) { window.addDynItem('why', { titre: t }); } },
    { k: 'diplomes', plus: 1, sect: 'formationSect', champ: 'input[type=text]', add: function (t) { window.addDynItem('formation', { diplome: t }); } },
    { k: 'services', plus: 1, sect: 'serviceSect', champ: 'input', add: function (t) { window.addDynItem('service', { titre: t }); } },
    { k: 'questions', plus: 1, sect: 'faqSect', champ: '.faq-question', add: function (t) { window.addDynItem('faq', { question: t }); } }
  ];
  var TITRES = { atouts: 'Touchez ce qui est vrai pour vous', services: 'Services souvent proposés dans votre métier', questions: 'Questions que les clients posent souvent', diplomes: 'Touchez les diplômes que vous avez', langues: 'Touchez les langues que vous parlez' };

  function presents(l) { return [].map.call(d.querySelectorAll('#' + l.sect + ' ' + l.champ), function (i) { return simple(i.value); }).filter(Boolean); }
  function restants(l) {
    var deja = presents(l), mots = (recu && recu[l.k]) || [];
    if (l.k === 'competences' && !cv && recu) { mots = mots.concat(recu.logiciels || []); }
    return mots.filter(function (m) { return deja.indexOf(simple(m)) < 0; });
  }
  /** La ligne vide laissée par « Ajouter » sert d'abord : pas de ligne sans nom au-dessus du mot choisi. */
  function ajouter(l, t) {
    if (!cv) {
      [].forEach.call(d.querySelectorAll('#' + l.sect + ' .dyn-item:not([data-sep])'), function (b) {
        var plein = [].some.call(b.querySelectorAll('input:not([type=file]),textarea,select'), function (i) { return String(i.value).trim() !== ''; });
        if (!plein && !b.querySelector('.media-thumb,video,iframe,img')) { b.remove(); }
      });
    }
    l.add(t); studio();
    if (S && S.bus) { S.bus.emit('form:changed', { source: 'suggestion' }); }
    if (cv && typeof window.updateCvPreview === 'function') { try { window.updateCvPreview(); } catch (e) { /* aperçu : sans effet ici */ } }
    if (!cv) { d.dispatchEvent(new CustomEvent('ph:formulaire')); ['renderCompLangPreview', 'updatePreview'].forEach(function (f) { if (typeof window[f] === 'function') { try { window[f](); } catch (e) { /* idem */ } } }); }
  }
  function peindre() {
    studio();
    LISTES.forEach(function (l) {
      var sect = d.getElementById(l.sect); if (!sect) { return; }
      var z = d.getElementById('phsug-' + l.k);
      if (!z) {
        z = d.createElement('div'); z.id = 'phsug-' + l.k; z.className = 'phsug'; z.hidden = true;
        sect.parentNode.insertBefore(z, sect);
        if (S && S.sections && S.sections.mount) { S.sections.mount(typeof l.plus === 'string' ? l.plus : l.k, z); }   // suit le pli de la rubrique
      }
      var mots = restants(l).slice(0, l.plus ? 6 : MAX), cle = mots.join('|');
      if (z.getAttribute('data-l') === cle) { return; }
      z.setAttribute('data-l', cle); z.textContent = ''; z.hidden = !mots.length;
      if (!mots.length) { return; }
      var t = d.createElement('span'); t.className = 'phsug-t'; t.textContent = TITRES[l.k] || 'Suggestions à ajouter si elles vous correspondent'; z.appendChild(t);
      mots.forEach(function (m) {
        var b = d.createElement('button'); b.type = 'button'; b.className = 'phsug-b'; b.textContent = '+ ' + m; b.setAttribute('aria-label', 'Ajouter ' + m);
        b.addEventListener('click', function () { ajouter(l, m); peindre(); });
        z.appendChild(b);
      });
    });
  }

  function json(r) { return r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status)); }
  /** @return Promise des propositions du métier écrit (mémoire de la page d'abord) */
  function charger(ia) {
    var poste = titre.value.trim().slice(0, 80);
    if (simple(poste).length < 3) { return Promise.resolve(null); }
    if (recu && demande === poste && (recu.complet || !ia)) { return Promise.resolve(recu); }
    demande = poste;
    var tete = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, url = BASE + '/api/utilisateur/suggestions-metier';
    function garder(r) { if (r && r.success && demande === poste) { recu = r; peindre(); } return recu; }
    return fetch(url + '?poste=' + encodeURIComponent(poste), { credentials: 'same-origin', headers: tete }).then(json).then(function (r) {
      garder(r);
      if (r.complet || !ia || demande !== poste) { return recu; }
      var m = d.querySelector('meta[name="csrf-token"]'); tete['Content-Type'] = 'application/json'; if (m) { tete['X-CSRF-TOKEN'] = m.content; }
      return fetch(url, { method: 'POST', credentials: 'same-origin', headers: tete, body: JSON.stringify({ poste: poste }) }).then(json).then(garder);
    }).catch(function () { return recu; });   // suggestion absente : rien ne s'affiche, le formulaire reste utilisable
  }
  // l'IA n'est demandée que lorsque le titre est terminé (sortie du champ), jamais à chaque lettre
  titre.addEventListener('input', function () { clearTimeout(minuterie); minuterie = setTimeout(function () { charger(false); }, 700); });
  titre.addEventListener('change', function () { clearTimeout(minuterie); charger(true); });
  d.addEventListener('change', function (e) { if (recu && e.target.closest && LISTES.some(function (l) { return e.target.closest('#' + l.sect); })) { peindre(); } });

  function ecrire(id, v) { var e = d.getElementById(id); if (!e || !v) { return; } e.value = v; e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); }
  /** Profil ou présentation : trois textes proposés par l'IA du site, le premier est mis dans le champ vide. */
  function profil() {
    var id = cv ? 'inp-profil' : 'inp-bio';
    if (val(id)) { return Promise.resolve(); }
    studio();
    var m = d.querySelector('meta[name="csrf-token"]'), corps, url = BASE + (cv ? '/api/utilisateur/cv/ai/suggest' : '/api/utilisateur/portfolio/ai/suggest');
    corps = cv && S ? { field: 'profil_resume', cv: S.form.collect({ photo: 'mode' }), lang: 'fr' } : { field: 'bio', facts: ['Job title: ' + titre.value.trim()].concat(presents(LISTES[0]).slice(0, 8)) };
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': m ? m.content : '' }, body: JSON.stringify(corps) })
      .then(json).then(function (r) { var t = r && r.suggestions && r.suggestions[0]; if (t && !val(id)) { ecrire(id, cv ? t : String(t).slice(0, 300)); } });
  }
  function manquants() {
    var R = window.PHRemplir; if (!R || !R.manques) { return Promise.resolve(); }
    var auto = [], seul = [], premier = '', poste = titre.value.trim();
    [[titre.id, 'le titre ou poste'], ['inp-email', 'l’e-mail'], [cv ? 'inp-telephone' : 'inp-phone', 'le téléphone'], [cv ? 'inp-localisation' : 'inp-location', 'la ville']].forEach(function (x) { if (d.getElementById(x[0]) && !val(x[0])) { seul.push(x[1]); premier = premier || x[0]; } });
    if (poste) {
      if (!val(cv ? 'inp-profil' : 'inp-bio')) { auto.push({ k: 'profil', nom: cv ? 'Profil' : 'Présentation' }); }
      LISTES.forEach(function (l) { if (!l.plus && !presents(l).length && d.getElementById(l.sect)) { auto.push({ k: l.k, nom: l.nom }); } });
    }
    if (!auto.length && !seul.length) { return Promise.resolve(); }
    return R.manques(auto, seul).then(function (choix) {
      if (!choix) { return null; }
      function fin() {
        if (premier) { var e = d.getElementById(premier); if (e) { e.scrollIntoView({ block: 'center', behavior: 'smooth' }); e.focus({ preventScroll: true }); } }
        if (choix.length && typeof window.showToast === 'function') { window.showToast('C’est rempli. Relisez et retirez ce qui ne vous correspond pas.', 'success'); }
      }
      if (!choix.length) { fin(); return null; }
      if (typeof window.showToast === 'function') { window.showToast('Préparation en cours…', 'info'); }
      return charger(true).then(function () {
        LISTES.forEach(function (l) { if (choix.indexOf(l.k) >= 0) { restants(l).slice(0, l.k === 'competences' ? 6 : 4).forEach(function (m) { ajouter(l, m); }); } });
        peindre();
        return choix.indexOf('profil') >= 0 ? profil().catch(function () { /* le champ reste vide, à écrire */ }) : null;
      }).then(fin);
    });
  }
  window.PHSuggestions = { manquants: manquants, charger: charger };
  function suivre() { if (studio() && S.bus) { S.bus.on('form:changed', function () { if (recu) { setTimeout(peindre, 60); } }); } }
  if (!cv || studio()) { suivre(); } else { window.addEventListener('load', suivre); }
  if (titre.value.trim()) { (window.requestIdleCallback || function (f) { setTimeout(f, 600); })(function () { charger(!cv && window.PH_PF_IA !== false); }); }

  /* Témoignages (D-097 : aucun avis inventé) : un message tout prêt pour en demander un vrai à un client. */
  (function () {
    var sect = cv ? null : d.getElementById('temoignageSect'); if (!sect) { return; }
    var MSG = 'Bonjour, je mets à jour mon portfolio. Pouvez-vous m’écrire deux phrases sur le travail que j’ai fait pour vous, avec votre nom et votre métier ? Merci beaucoup.';
    var z = d.createElement('div'); z.className = 'phsug'; z.id = 'phsug-avis';
    var t = d.createElement('span'); t.className = 'phsug-t'; t.textContent = 'Pas encore d’avis ? Demandez-en un, le message est prêt'; z.appendChild(t);
    var w = d.createElement('a'); w.className = 'phsug-b'; w.textContent = 'Envoyer par WhatsApp'; w.href = 'https://wa.me/?text=' + encodeURIComponent(MSG); w.target = '_blank'; w.rel = 'noopener noreferrer'; w.style.textDecoration = 'none'; z.appendChild(w);
    var c = d.createElement('button'); c.type = 'button'; c.className = 'phsug-b'; c.textContent = 'Copier le message';
    c.addEventListener('click', function () {
      var fin = function (ok) { c.textContent = ok ? 'Message copié' : 'Copie impossible'; setTimeout(function () { c.textContent = 'Copier le message'; }, 2200); };
      if (navigator.clipboard) { navigator.clipboard.writeText(MSG).then(function () { fin(true); }, function () { fin(false); }); } else { fin(false); }
    });
    z.appendChild(c); sect.parentNode.insertBefore(z, sect);
  })();
})();
