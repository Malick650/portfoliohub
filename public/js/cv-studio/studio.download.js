/**
 * CV STUDIO — module « download » : bouton « Télécharger » (lot B, DECISIONS.md D-036)
 * ─────────────────────────────────────────────────────────────────────────────
 * 1. Recommandations : si des éléments importants manquent au CV (titre visé, coordonnées, profil, expérience, formation,
 *    compétences, langues), une fenêtre les liste. « Compléter » amène au bon endroit du formulaire ; « Télécharger quand même »
 *    continue. La fenêtre revient à CHAQUE téléchargement tant qu'un élément manque (demande du propriétaire, 13/12/2026).
 *    Un bloc ajouté mais laissé vide (expérience, formation…) ne compte pas comme rempli.
 * 2. Enregistrement : les dernières modifications sont envoyées (Studio.autosave.flush()).
 * 3. Contrôles d'abonnement côté serveur : POST urls.download { cv_id } (CvService::prepareDownload) — nombre de CV, modèle de
 *    la formule, paiement, limite de versions téléchargées. Bloqué : fenêtre claire + bouton qui débloque (paiement / formules).
 * 4. Autorisé : AUCUN nouvel onglet. La fenêtre « CV publié ! » (lien public + Copier) s'affiche ; « Télécharger en PDF »
 *    charge la page d'impression dans un cadre caché (Studio.savedialog.printInPage), qui ouvre « Enregistrer en PDF ».
 *
 * API (Studio.download) : start()  — appelé par studio.topbar.js (bouton Télécharger de la barre du haut et de l'écran Aperçu).
 * Aucun texte venant de l'utilisateur ou du serveur n'est inséré comme HTML (textContent uniquement).
 */
PHCvStudio.define('download', function (Studio) {
  'use strict';
  var U = Studio.util;
  var boot = Studio.boot || {};
  var urls = boot.urls || {};
  var base = (boot.base || (window.BASE_PATH || '')).replace(/\/$/, '');

  function cvId() { return (window.CvEditorState && window.CvEditorState.cvId) || (boot.cv && boot.cv.id) || 0; }
  function val(id) { var e = document.getElementById(id); return e ? String(e.value || '').replace(/<[^>]*>/g, ' ').trim() : ''; }
  // Blocs réellement remplis : au moins un champ de texte non vide (les niveaux, listes et cases cochées seuls ne suffisent pas).
  function filled(item) {
    var fs = item.querySelectorAll('input:not([type]), input[type=text], input[type=email], input[type=url], input[type=search], input[type=month], input[type=date], textarea, [contenteditable=true]');
    for (var i = 0; i < fs.length; i++) { var v = fs[i].isContentEditable ? fs[i].textContent : fs[i].value; if (String(v || '').replace(/<[^>]*>/g, ' ').trim()) { return true; } }
    return false;
  }
  function count(sectId) { var s = document.getElementById(sectId); return s ? Array.prototype.filter.call(s.querySelectorAll('.dyn-item'), filled).length : 0; }

  /* ── 1. éléments importants manquants ── */
  var CHECKS = [
    { ok: function () { return !!val('inp-titre'); }, title: 'Le poste que vous visez', why: 'Le recruteur comprend en une seconde ce que vous cherchez.', field: 'inp-titre' },
    { ok: function () { return !!(val('inp-email') || val('inp-telephone')); }, title: 'Un moyen de vous contacter', why: 'Ajoutez au moins un e-mail ou un téléphone.', field: 'inp-email' },
    { ok: function () { return val('inp-profil').length >= 40; }, title: 'Quelques lignes de présentation', why: 'Deux ou trois phrases qui donnent envie de lire la suite.', field: 'inp-profil', section: 'profil' },
    { ok: function () { return count('experienceSect') > 0; }, title: 'Votre expérience', why: 'Emplois, stages, missions ou bénévolat : tout compte.', section: 'experiences', list: 'experienceSect' },
    { ok: function () { return count('formationSect') > 0; }, title: 'Votre formation', why: 'Diplôme, école ou formation suivie.', section: 'formations', list: 'formationSect' },
    { ok: function () { return count('competenceSect') > 0; }, title: 'Vos compétences', why: 'Ce que vous savez faire, en quelques mots.', section: 'competences', list: 'competenceSect' },
    { ok: function () { return count('langueSect') > 0; }, title: 'Les langues que vous parlez', why: 'Même votre langue maternelle.', section: 'langues', list: 'langueSect' },
  ];
  function missing() { return CHECKS.filter(function (c) { try { return !c.ok(); } catch (e) { return false; } }); }

  function goTo(c) {
    if (Studio.mobile && Studio.mobile.close) { Studio.mobile.close(); }
    if (c.section && Studio.sections && Studio.sections.open) { try { Studio.sections.open(c.section); } catch (e) { /* section absente */ } }
    var target = (c.field && document.getElementById(c.field)) || (c.list && document.getElementById(c.list));
    if (target) {
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      if (c.field && target.focus) { setTimeout(function () { try { target.focus({ preventScroll: true }); } catch (e) { target.focus(); } }, 350); }
    }
  }

  function showRecommendations(list) {
    var d = Studio.dialog.open({ title: U.tr('Avant de télécharger'), label: U.tr('Recommandations pour votre CV'), cls: 'cvdl-dlg' });
    d.body.appendChild(U.el('p', { class: 'cvdl-intro', text: U.tr('Votre CV peut déjà être téléchargé. Ces éléments le rendraient encore plus convaincant :') }));
    var ul = U.el('ul', { class: 'cvdl-list' });
    list.forEach(function (c) {
      var btn = U.el('button', { type: 'button', class: 'cvdl-item' }, [
        U.el('span', { class: 'cvdl-item-t', text: U.tr(c.title) }),
        U.el('span', { class: 'cvdl-item-w', text: U.tr(c.why) }),
        U.el('span', { class: 'cvdl-item-go', text: U.tr('Ajouter') }),
      ]);
      btn.addEventListener('click', function () { d.close(); goTo(c); });
      ul.appendChild(U.el('li', null, [btn]));
    });
    d.body.appendChild(ul);
    var later = U.el('button', { type: 'button', class: 'phb phb--line', text: U.tr('Télécharger quand même') });
    var fix = U.el('button', { type: 'button', class: 'phb phb--primary', text: U.tr('Compléter mon CV') });
    later.addEventListener('click', function () { d.close(); proceed(); });   // clic = geste utilisateur : l'onglet peut s'ouvrir
    fix.addEventListener('click', function () { d.close(); goTo(list[0]); });
    d.actions.appendChild(later); d.actions.appendChild(fix);
  }

  /* ── 3. blocage : fenêtre claire ── */
  function showBlocked(r) {
    var titles = { payment: 'Débloquer le téléchargement', template: 'Modèle d’une autre formule', cv_limit: 'Limite de CV de votre formule', limit: 'Nouvelle version à débloquer', forbidden: 'Téléchargement impossible' };
    var d = Studio.dialog.open({ title: U.tr(titles[r.reason] || 'Téléchargement impossible'), label: U.tr('Téléchargement'), cls: 'cvdl-dlg' });
    d.body.appendChild(U.el('p', { class: 'cvdl-intro', text: String(r.message || U.tr('Le téléchargement n’est pas disponible pour le moment.')) }));
    if (r.reason === 'template' && Studio.toolbar && Studio.toolbar.open) {
      var other = U.el('button', { type: 'button', class: 'phb phb--line', text: U.tr('Choisir un autre modèle') });
      other.addEventListener('click', function () { d.close(); Studio.toolbar.open('models'); });
      d.actions.appendChild(other);
    } else {
      var close = U.el('button', { type: 'button', class: 'phb phb--line', text: U.tr('Non, merci') });
      close.addEventListener('click', function () { d.close(); });
      d.actions.appendChild(close);
    }
    var url = String(r.action_url || '');
    if (/^\/[A-Za-z0-9_\-\/%.]*$/.test(url)) {   // seulement une adresse du site
      d.actions.appendChild(U.el('a', { class: 'phb phb--primary', href: base + url, text: String(r.action_label || U.tr('Continuer')) }));
    }
  }

  function showOpenLink(url) {
    var d = Studio.dialog.open({ title: U.tr('Votre CV est prêt'), label: U.tr('Téléchargement'), cls: 'cvdl-dlg' });
    d.body.appendChild(U.el('p', { class: 'cvdl-intro', text: U.tr('Ouvrez-le, puis choisissez « Enregistrer en PDF » dans la fenêtre d’impression.') }));
    var a = U.el('a', { class: 'phb phb--primary', href: url, target: '_blank', rel: 'noopener', text: U.tr('Ouvrir mon CV') });
    a.addEventListener('click', function () { setTimeout(d.close, 100); });
    d.actions.appendChild(a);
  }

  /* ── 2 + 3 + 4 ── */
  function proceed() {
    // Plus d'onglet ouvert : la fenêtre « CV publié ! » (lien + copier) s'affiche, et « Télécharger en PDF » imprime dans la page.
    function abandon() { /* rien à fermer */ }

    var flush = Studio.autosave && Studio.autosave.flush ? Studio.autosave.flush() : Promise.resolve(true);
    flush.then(function (saved) {
      if (!cvId()) {
        abandon();
        U.toast(window.cvSaveIssue === 'needs-name' ? U.tr('Ajoutez votre nom et votre prénom : votre CV s’enregistre alors et peut être téléchargé.') : U.tr('Votre CV n’a pas encore pu être enregistré. Réessayez dans un instant.'), 'error');
        return null;
      }
      if (!saved) { U.toast(U.tr('Vos dernières modifications ne sont pas encore enregistrées : le téléchargement reprend la dernière version enregistrée.'), 'error'); }
      return U.postJson(urls.download, { cv_id: cvId() });
    }).then(function (r) {
      if (!r) { return; }
      if (r.success && typeof r.url === 'string' && /^\/cv\//.test(r.url)) {
        var printUrl = base + r.url, pub = window.location.origin + base + r.url.replace(/\?.*$/, '');
        if (Studio.savedialog && Studio.savedialog.show) { Studio.savedialog.show({ url: pub, published: true, printUrl: printUrl }); }
        else { showOpenLink(printUrl); }
        if (r.counted && typeof r.remaining === 'number' && r.remaining <= 2) {
          U.toast(U.tr('Il vous reste {0} version(s) modifiée(s) à télécharger avec votre formule.', [r.remaining]), 'success');
        }
        return;
      }
      abandon();
      showBlocked(r);
    }).catch(function () {
      abandon();
      U.toast(U.tr('Téléchargement impossible pour le moment. Vérifiez votre connexion et réessayez.'), 'error');
    });
  }

  function start() {
    var list = missing();
    if (list.length) { showRecommendations(list); return; }
    proceed();
  }

  return { start: start, missing: missing };
});
