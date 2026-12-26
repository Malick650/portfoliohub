/**
 * CV STUDIO — module « savedialog » : fenêtre affichée après « Enregistrer »
 * ─────────────────────────────────────────────────────────────────────────────
 * Remplace l'ancienne fenêtre pleine largeur de la vue (#saveModal). Même habillage que les fenêtres Photo et Signature
 * (Studio.dialog : centrée sur ordinateur, panneau du bas sur téléphone, ✕, Échap, piège du focus).
 *
 * Trois situations (comme avant, seul l'affichage change) :
 *   • published       le CV est en ligne            → « CV publié ! » + [Voir mon CV en ligne]
 *   • templateChanged l'abonnement est gratuit et le modèle a changé → « Modèle changé — Paiement requis » + [Payer mon CV]
 *   • sinon           enregistré, pas encore publié → « CV enregistré ! » + [Payer mon CV]
 *
 * API (Studio.savedialog)
 *   show({ url, payUrl, published, templateChanged, printUrl })   url = adresse publique du CV, payUrl = page de paiement,
 *        printUrl = page d'impression (« Télécharger ») : bouton « Télécharger en PDF », imprimé DANS la page (cadre caché), sans nouvel onglet
 *   printInPage(url)   charge la page d'impression dans un cadre caché ; elle lance elle-même la fenêtre « Enregistrer en PDF »
 *
 * Textes : écrits en français ; le module « i18n » les traduit tout seul (observateur du DOM), voir config/cv_studio_ui.php.
 *
 * Sécurité : aucun HTML n'est construit à partir des adresses (nœuds + textContent) ; une adresse qui n'est pas http(s) ou
 * un chemin du site est ignorée ; le bouton « Copier » n'écrit que l'adresse publique dans le presse-papiers.
 */
PHCvStudio.define('savedialog', function (Studio) {
  'use strict';
  var U = Studio.util;

  var ICON = {
    ok: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>',
    warn: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    link: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 007.5.5l3-3a5 5 0 00-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 00-7.5-.5l-3 3a5 5 0 007 7l1.7-1.7"/></svg>',
    card: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>',
    eye: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
  };

  /** Adresse acceptée : http(s) absolue, ou chemin du site commençant par un seul « / ». Sinon chaîne vide. */
  function safeUrl(u) {
    u = String(u || '');
    if (/^https?:\/\/[^\s"'<>]+$/i.test(u)) { return u; }
    if (/^\/(?!\/)[^\s"'<>]*$/.test(u)) { return u; }
    return '';
  }

  /** Copie `text` : API moderne si disponible (page sécurisée), sinon sélection d'un champ temporaire. Promesse booléenne. */
  function copy(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(text).then(function () { return true; }, function () { return fallbackCopy(text); });
    }
    return Promise.resolve(fallbackCopy(text));
  }
  function fallbackCopy(text) {
    var ta = U.el('textarea', { readonly: 'readonly', 'aria-hidden': 'true', tabindex: '-1', style: 'position:fixed;left:-9999px;top:0;opacity:0' });
    ta.value = text;
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    ta.remove();
    return ok;
  }

  /** Impression sans nouvel onglet : la page publique « ?print=1 » se charge dans un cadre caché et s'imprime elle-même. */
  function printInPage(u) {
    u = safeUrl(u);
    if (!u) { return; }
    // Téléphone : l'impression d'un cadre caché y est mal gérée (mise en page de l'éditeur imprimée) — on ouvre la page du CV.
    if (window.matchMedia && window.matchMedia('(max-width:1024px) and (pointer:coarse)').matches) { window.location.href = u; return; }
    var old = document.getElementById('cvPrintFrame');
    if (old) { old.remove(); }
    var f = U.el('iframe', { id: 'cvPrintFrame', title: 'Impression du CV', 'aria-hidden': 'true', tabindex: '-1',
      style: 'position:fixed;right:0;bottom:0;width:794px;height:1123px;border:0;opacity:0;pointer-events:none;z-index:-1' });
    f.src = u;
    document.body.appendChild(f);
    U.toast('Préparation du PDF… la fenêtre d’impression va s’ouvrir.', 'success');
  }

  function show(opts) {
    opts = opts || {};
    var url = safeUrl(opts.url), payUrl = safeUrl(opts.payUrl);
    var state, title, text, primary;

    if (opts.published) {
      state = 'live'; title = 'CV enregistré !';                   // libellé voulu par l'utilisateur (13/12/2026), même si le CV est en ligne
      text = 'Votre CV est enregistré. Partagez votre lien dès maintenant !';
      primary = { label: 'Voir mon CV en ligne', icon: ICON.eye, view: true };
    } else if (opts.templateChanged) {
      state = 'warn'; title = 'Modèle changé — Paiement requis';
      text = 'Votre CV a été mis à jour avec le nouveau modèle. Un nouveau paiement est nécessaire pour republier votre CV.';
      primary = { label: 'Payer mon CV', icon: ICON.card, href: payUrl };
    } else {
      state = 'ok'; title = 'CV enregistré !';
      text = 'Votre CV a été sauvegardé. Procédez au paiement pour le publier.';
      primary = { label: 'Payer mon CV', icon: ICON.card, href: payUrl };
    }

    var dl = !!(opts.printUrl && safeUrl(opts.printUrl));            // fenêtre du bouton « Télécharger »
    if (dl && primary.view) { primary.label = 'Voir mon CV'; }
    var d = Studio.dialog.open({ title: title, label: title, cls: 'cvfr-dlg cvsv-dlg' + (dl ? ' cvsv-dl' : '') });

    /* Message : pastille d'état + phrase */
    d.body.appendChild(U.el('div', { class: 'cvsv-state' }, [
      U.el('span', { class: 'cvsv-ico is-' + state, 'aria-hidden': 'true', html: state === 'warn' ? ICON.warn : ICON.ok }),
      U.el('p', { class: 'cvsv-text', text: text }),
    ]));

    /* Adresse du CV (copiable seulement quand il est en ligne : sinon l'adresse ne répond pas encore) */
    if (url) {
      var copyBtn = null;
      var row = U.el('div', { class: 'cvsv-link' }, [
        U.el('span', { class: 'cvsv-linkico', 'aria-hidden': 'true', html: ICON.link }),
        U.el('span', { class: 'cvsv-url', text: url, title: url, dir: 'ltr' }),
      ]);
      if (opts.published) {
        copyBtn = U.el('button', { type: 'button', class: 'cvsv-copy' }, [U.el('span', { text: 'Copier le lien' })]);
        copyBtn.addEventListener('click', function () {
          copy(url).then(function (ok) {
            var label = copyBtn.firstChild;
            label.textContent = ok ? 'Lien copié' : 'Copie impossible';
            copyBtn.classList.toggle('is-done', !!ok);
            setTimeout(function () { if (copyBtn.isConnected) { label.textContent = 'Copier le lien'; copyBtn.classList.remove('is-done'); } }, 2200);
          });
        });
        row.appendChild(copyBtn);
      }
      d.body.appendChild(row);
    }

    /* Boutons : [Fermer et continuer à éditer]  [action principale] */
    var close = U.el('button', { type: 'button', class: 'cvai-btn' }, [U.el('span', { text: 'Non, merci, continuer à éditer' })]);
    close.addEventListener('click', d.close);
    d.actions.appendChild(close);

    var main;
    if (primary.view) {
      main = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary', html: primary.icon + '<span></span>' });
      main.lastChild.textContent = primary.label;
      main.addEventListener('click', function () {
        d.close();
        if (typeof window.openInlinePreview === 'function' && url) { window.openInlinePreview(url, 'Voir mon CV en ligne'); }
        else if (url) { window.open(url, '_blank', 'noopener'); }
      });
    } else if (primary.href) {
      main = U.el('a', { class: 'cvai-btn cvai-primary', href: primary.href, html: primary.icon + '<span></span>' });
      main.lastChild.textContent = primary.label;
    }
    if (main && dl) {        // « Télécharger » : voir en ligne (secondaire) + PDF (principal)
      main.className = 'cvai-btn';
      d.actions.appendChild(main);
      main = U.el('button', { type: 'button', class: 'cvai-btn cvai-primary ph-pulse' }, [U.el('span', { text: 'Télécharger en PDF' })]);   // onde légère : « cliquez ici »
      main.addEventListener('click', function () { d.close(); printInPage(opts.printUrl); });
    }
    if (main) { d.actions.appendChild(main); }
    setTimeout(function () { (main || close).focus(); }, 30);
    return d;
  }

  return { show: show, safeUrl: safeUrl, printInPage: printInPage };
});
