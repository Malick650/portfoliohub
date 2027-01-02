/* Import dans un formulaire DÉJÀ rempli (D-092) : une fenêtre demande quoi faire avant de toucher à quoi que ce soit.
     « vides »     : seuls les champs vides sont complétés ; ce qui est écrit ne change pas ;
     « ajouter »   : les textes longs et les listes reçoivent la suite, sans doublon ; un nom ou une adresse déjà écrits restent ;
     « remplacer » : les informations du document prennent la place ; ce que le document ne dit pas n'est JAMAIS effacé.
   Même règle pour le CV, le portfolio et la lettre. Fermer la fenêtre = ne rien changer. */
(function (racine) {
  'use strict';
  var LONGS = /^(profil|profil_resume|objectif|objectif_professionnel|bio|body|description)$/;
  var LISTES = { competences: 'compétences', langues: 'langues', formations: 'formations', experiences: 'expériences', projets: 'projets ou logiciels', certifications: 'certifications', centres_interet: 'centres d’intérêt', references_pro: 'références' };
  var NOMS = { prenom: 'prénom', nom: 'nom', titre: 'titre', titre_poste: 'poste', email: 'e-mail', telephone: 'téléphone', whatsapp: 'WhatsApp', localisation: 'ville', nationalite: 'nationalité', profil_resume: 'profil', bio: 'présentation',
    objectif_professionnel: 'objectif', date_naissance: 'date de naissance', lieu_naissance: 'lieu de naissance', adresse: 'adresse', ville: 'ville', poste: 'poste', photo: 'photo', linkedin: 'LinkedIn', github: 'GitHub', facebook: 'Facebook',
    instagram: 'Instagram', portfolio_url: 'site', genre: 'genre', situation_matrimoniale: 'situation', entreprise: 'entreprise', objet: 'objet' };
  var IGNORE = /^(cv_id|portfolio_id|template_id|section_config|photo_mode|photo_data|design|form_type|id)$/;

  function simple(v) {
    v = String(v === undefined || v === null ? '' : v).replace(/<[^>]*>/g, ' ').toLowerCase();
    if (v.normalize) { v = v.normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
    return v.replace(/[^\p{L}\p{N}@+]+/gu, ' ').trim();
  }
  function vide(v) { return Array.isArray(v) ? v.length === 0 : simple(v) === ''; }
  /** Ce qui reconnaît un élément de liste : son nom, et l'entreprise ou l'école (deux postes identiques ailleurs ne sont pas des doublons). */
  function cle(x) {
    if (typeof x === 'string') { return simple(x); }
    x = x || {};
    var t = simple(x.nom || x.langue || x.filiere || x.diplome || x.poste || x.titre || x.interet || x.lieu || ''), l = simple(x.entreprise || x.etablissement || x.ecole || x.organisme || (x.poste ? x.lieu : '') || '');
    return t + '|' + l + '|' + (x.poste ? simple(x.date_debut).slice(-4) : '');
  }
  function sansDoublon(avant, neufs) {
    var vus = {}; avant.forEach(function (x) { vus[cle(x)] = 1; });
    return neufs.filter(function (x) { var k = cle(x); if (vus[k]) { return false; } vus[k] = 1; return true; });
  }
  function suite(a, b) {
    var sa = simple(a), sb = simple(b);
    if (sa.indexOf(sb) >= 0) { return a; }
    return sb.indexOf(sa) >= 0 ? b : String(a).replace(/\s+$/, '') + (/<(p|div|ul|br)\b/i.test(a) ? '<br>' : '\n') + b;
  }
  function un(k, a, b, mode) {
    if (vide(b)) { return a; }
    if (vide(a)) { return b; }
    if (mode === 'remplacer') { return b; }
    if (mode === 'ajouter') {
      if (Array.isArray(a) && Array.isArray(b)) { return a.concat(sansDoublon(a, b)); }
      if (LONGS.test(k)) { return suite(a, b); }
    }
    return a;
  }
  /** avant = formulaire d'origine, lu = formulaire tel que l'import le remplirait. */
  function fusion(avant, lu, mode) {
    var o = {}; Object.keys(avant).forEach(function (k) { o[k] = avant[k]; });
    Object.keys(lu).forEach(function (k) { if (!IGNORE.test(k)) { o[k] = un(k, avant[k], lu[k], mode); } });
    return o;
  }
  /** Rubriques déjà remplies que l'import changerait. @return string[] noms lisibles */
  function conflits(avant, lu) {
    // formulaire neuf : seul l'e-mail du compte y est déjà, il n'y a rien à protéger
    var remplis = Object.keys(avant).filter(function (k) { return !IGNORE.test(k) && (k in lu) && !vide(avant[k]); });
    if (remplis.length === 1 && remplis[0] === 'email') { return []; }
    return Object.keys(lu).filter(function (k) {
      if (IGNORE.test(k) || vide(avant[k]) || vide(lu[k])) { return false; }
      if (Array.isArray(avant[k]) && Array.isArray(lu[k])) { return sansDoublon(avant[k], lu[k]).length > 0 || avant[k].length !== lu[k].length; }
      return simple(avant[k]) !== simple(lu[k]);
    }).map(function (k) { return LISTES[k] || NOMS[k] || k.replace(/_/g, ' '); }).filter(function (n, i, t) { return t.indexOf(n) === i; });
  }

  var CSS = '.phr-ov{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(10,12,20,.55)}'
    + '.phr{box-sizing:border-box;width:min(440px,100%);max-height:calc(100vh - 32px);max-height:calc(100dvh - 32px);overflow:auto;padding:22px;border-radius:14px;background:#fff;color:#111827;font:400 .9375rem/1.5 inherit;font-family:inherit;box-shadow:0 20px 50px rgba(0,0,0,.3)}'
    + '.phr h2{margin:0 0 6px;font-size:1.125rem;font-weight:600;line-height:1.3;color:inherit}.phr p{margin:0 0 14px;font-size:.875rem;color:#4b5563}'
    + '.phr button{display:block;box-sizing:border-box;width:100%;margin:0 0 10px;padding:11px 14px;min-height:48px;border:1.5px solid #d1d5db;border-radius:10px;background:transparent;color:inherit;font:inherit;text-align:left;cursor:pointer}'
    + '.phr button b{display:block;font-weight:600}.phr button small{display:block;font-size:.8125rem;color:#4b5563}.phr button:hover,.phr button:focus-visible{border-color:#173dff;outline:0;box-shadow:0 0 0 3px rgba(23,61,255,.15)}'
    + '.phr fieldset{margin:0 0 14px;padding:0;border:0}.phr legend{padding:0;margin:0 0 4px;font-size:.875rem;font-weight:600}.phr-c{display:flex;align-items:center;gap:10px;min-height:40px;cursor:pointer}.phr-c input{flex:none;width:20px;height:20px;margin:0;accent-color:#173dff;-webkit-appearance:auto!important;appearance:auto!important}'
    + '.phr button.phr-oui{border-color:#173dff;background:#173dff;color:#fff;font-weight:600;text-align:center}'
    + '.phr button.phr-non{margin:0;border-color:transparent;text-align:center;color:#4b5563}'
    + 'html[data-theme="dark"] .phr{background:#0b0d12;color:#e5e7eb;border:1px solid rgba(255,255,255,.14)}html[data-theme="dark"] .phr p,html[data-theme="dark"] .phr small,html[data-theme="dark"] .phr button.phr-non{color:#a3aab8}html[data-theme="dark"] .phr button{border-color:rgba(255,255,255,.2)}';

  /** @param {string[]} noms rubriques concernées @param {{ajouter?:boolean}} o @return Promise<'vides'|'ajouter'|'remplacer'|null> */
  function choisir(noms, o) {
    if (!noms.length) { return Promise.resolve('remplacer'); }   // rien à perdre : pas de question
    o = o || {};
    return new Promise(function (ok) {
      var d = document, avant = d.activeElement;
      if (!d.getElementById('phr-css')) { var s = d.createElement('style'); s.id = 'phr-css'; s.textContent = CSS; d.head.appendChild(s); }
      var ov = d.createElement('div'), b = d.createElement('div'); ov.className = 'phr-ov'; b.className = 'phr';
      b.setAttribute('role', 'dialog'); b.setAttribute('aria-modal', 'true'); b.setAttribute('aria-labelledby', 'phr-t');
      var h = d.createElement('h2'); h.id = 'phr-t'; h.textContent = 'Votre formulaire contient déjà des informations';
      var p = d.createElement('p'); p.textContent = 'Déjà rempli : ' + noms.slice(0, 6).join(', ') + (noms.length > 6 ? ' et ' + (noms.length - 6) + ' autres' : '') + '. Que voulez-vous faire ?';
      b.appendChild(h); b.appendChild(p);
      function fin(v) { d.removeEventListener('keydown', touche, true); ov.remove(); if (avant && avant.focus) { try { avant.focus(); } catch (e) { /* élément retiré */ } } ok(v); }
      function bouton(v, t, x, c) {
        var e = d.createElement('button'); e.type = 'button'; e.className = c || ''; if (v) { e.setAttribute('data-mode', v); }
        var g = d.createElement('b'); g.textContent = t; e.appendChild(g);
        if (x) { var m = d.createElement('small'); m.textContent = x; e.appendChild(m); }
        e.addEventListener('click', function () { fin(v); }); b.appendChild(e); return e;
      }
      var un = bouton('vides', 'Garder mes informations', 'Seuls les champs vides sont complétés.');
      if (o.ajouter !== false) { bouton('ajouter', 'Ajouter à la suite', 'Les textes et les listes sont complétés, sans doublon.'); }
      bouton('remplacer', 'Remplacer', 'Les nouvelles informations prennent la place des anciennes.');
      bouton(null, 'Annuler', '', 'phr-non');
      function touche(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); fin(null); return; }
        if (e.key !== 'Tab') { return; }
        var l = b.querySelectorAll('button'), i = [].indexOf.call(l, d.activeElement);
        e.preventDefault(); l[(i + (e.shiftKey ? l.length - 1 : 1)) % l.length].focus();
      }
      d.addEventListener('keydown', touche, true);
      ov.appendChild(b); d.body.appendChild(ov); un.focus();
    });
  }

  /**
   * Une offre d'emploi a été envoyée à la place d'un CV (D-131). La personne coche ce qu'elle possède vraiment : rien n'est ajouté sans elle.
   * @return Promise<{data:{titre,competences,logiciels}, offre}|null>
   */
  function offre(o) {
    return new Promise(function (ok) {
      var d = document, avant = d.activeElement;
      if (!d.getElementById('phr-css')) { var s = d.createElement('style'); s.id = 'phr-css'; s.textContent = CSS; d.head.appendChild(s); }
      var ov = d.createElement('div'), b = d.createElement('div'); ov.className = 'phr-ov'; b.className = 'phr';
      b.setAttribute('role', 'dialog'); b.setAttribute('aria-modal', 'true'); b.setAttribute('aria-labelledby', 'phr-t');
      function mot(t, txt, c) { var e = d.createElement(t); if (txt) { e.textContent = txt; } if (c) { e.className = c; } return e; }
      var h = mot('h2', 'Ce document est une offre d’emploi'); h.id = 'phr-t'; b.appendChild(h);
      b.appendChild(mot('p', [o.titre, o.employeur, o.lieu].filter(Boolean).join(', ') + '. Préparez votre candidature : cochez ce que vous savez vraiment faire.'));
      var boites = [];
      function groupe(titre, l, type) {
        if (!l || !l.length) { return; }
        var f = mot('fieldset', '', 'phr-g'); f.appendChild(mot('legend', titre));
        l.forEach(function (x) {
          var c = mot('label', '', 'phr-c'), i = d.createElement('input'); i.type = 'checkbox'; i.value = x; i.checked = type === 'titre'; i.setAttribute('data-genre', type);
          c.appendChild(i); c.appendChild(mot('span', x)); f.appendChild(c); boites.push(i);
        });
        b.appendChild(f);
      }
      groupe('Titre du CV', o.titre ? [o.titre] : [], 'titre'); groupe('Compétences demandées', o.competences, 'competences'); groupe('Logiciels demandés', o.logiciels, 'logiciels'); groupe('Langues demandées', o.langues, 'langues');
      function fin(v) { d.removeEventListener('keydown', touche, true); ov.remove(); if (avant && avant.focus) { try { avant.focus(); } catch (e) { /* élément retiré */ } } ok(v); }
      function pris(t) { return boites.filter(function (i) { return i.checked && i.getAttribute('data-genre') === t; }).map(function (i) { return i.value; }); }
      var oui = mot('button', 'Ajouter à mon document', 'phr-oui'); oui.type = 'button';
      oui.addEventListener('click', function () {
        var n = function (x) { return { nom: x }; };
        fin({ offre: o, data: { titre: pris('titre')[0] || '', competences: pris('competences').map(n), logiciels: pris('logiciels').map(n), langues: pris('langues').map(n) } });
      });
      var non = mot('button', 'Annuler', 'phr-non'); non.type = 'button'; non.addEventListener('click', function () { fin(null); });
      b.appendChild(oui); b.appendChild(non);
      function touche(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); fin(null); return; }
        if (e.key !== 'Tab') { return; }
        var l = b.querySelectorAll('input,button'), i = [].indexOf.call(l, d.activeElement);
        e.preventDefault(); l[(i + (e.shiftKey ? l.length - 1 : 1)) % l.length].focus();
      }
      d.addEventListener('keydown', touche, true);
      ov.appendChild(b); d.body.appendChild(ov); (boites[0] || oui).focus();
    });
  }

  /**
   * Éléments attendus qui manquent après une lecture automatique (D-133). auto = [{k, nom}] que le site peut préparer ; seul = noms à écrire soi-même.
   * @return Promise<string[]|null> clés cochées ; null = « je le ferai moi-même »
   */
  function manques(auto, seul) {
    return new Promise(function (ok) {
      var d = document, avant = d.activeElement;
      if (!d.getElementById('phr-css')) { var s = d.createElement('style'); s.id = 'phr-css'; s.textContent = CSS; d.head.appendChild(s); }
      var ov = d.createElement('div'), b = d.createElement('div'); ov.className = 'phr-ov'; b.className = 'phr';
      b.setAttribute('role', 'dialog'); b.setAttribute('aria-modal', 'true'); b.setAttribute('aria-labelledby', 'phr-t');
      function mot(t, txt, c) { var e = d.createElement(t); if (txt) { e.textContent = txt; } if (c) { e.className = c; } return e; }
      var h = mot('h2', 'Il manque des informations'); h.id = 'phr-t'; b.appendChild(h);
      var boites = [];
      if (auto.length) {
        b.appendChild(mot('p', 'Votre document ne les contient pas. Voulez-vous que nous les préparions d’après votre métier ? Vous relisez et gardez seulement ce qui est vrai.'));
        var f = mot('fieldset', '', 'phr-g');
        auto.forEach(function (x) {
          var c = mot('label', '', 'phr-c'), i = d.createElement('input'); i.type = 'checkbox'; i.value = x.k; i.checked = true;
          c.appendChild(i); c.appendChild(mot('span', x.nom)); f.appendChild(c); boites.push(i);
        });
        b.appendChild(f);
      }
      if (seul.length) { b.appendChild(mot('p', 'À écrire vous-même : ' + seul.join(', ') + '.')); }
      function fin(v) { d.removeEventListener('keydown', touche, true); ov.remove(); if (avant && avant.focus) { try { avant.focus(); } catch (e) { /* élément retiré */ } } ok(v); }
      var oui = mot('button', auto.length ? 'Remplir pour moi' : 'Compléter maintenant', 'phr-oui'); oui.type = 'button';
      oui.addEventListener('click', function () { fin(boites.filter(function (i) { return i.checked; }).map(function (i) { return i.value; })); });
      var non = mot('button', 'Ignorer, je le ferai moi-même', 'phr-non'); non.type = 'button'; non.addEventListener('click', function () { fin(null); });
      b.appendChild(oui); b.appendChild(non);
      function touche(e) {
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); fin(null); return; }
        if (e.key !== 'Tab') { return; }
        var l = b.querySelectorAll('input,button'), i = [].indexOf.call(l, d.activeElement);
        e.preventDefault(); l[(i + (e.shiftKey ? l.length - 1 : 1)) % l.length].focus();
      }
      d.addEventListener('keydown', touche, true);
      ov.appendChild(b); d.body.appendChild(ov); oui.focus();
    });
  }

  var api = { offre: offre, manques: manques, fusion: fusion, conflits: conflits, choisir: choisir, sansDoublon: sansDoublon, un: un, vide: vide };
  racine.PHRemplir = api;
  if (typeof module === 'object' && module.exports) { module.exports = api; }
})(typeof window !== 'undefined' ? window : globalThis);
