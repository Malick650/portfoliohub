/**
 * Service non compris dans le plan, mais vendu à l'unité (D-144).
 * Le serveur répond 403 avec « achat » (nom, prix, contenu, adresse) : cette fenêtre propose de payer. Le prix affiché vient du serveur,
 * et il est relu en base au moment du paiement : rien ici ne décide d'un droit ou d'un montant.
 */
(function () {
  'use strict';
  if (window.PHAchat) { return; }
  var ouverte = null, origine = window.fetch;

  function el(tag, classe, texte) { var n = document.createElement(tag); if (classe) { n.className = classe; } if (texte) { n.textContent = texte; } return n; }

  function styles() {
    if (document.getElementById('ph-achat-css')) { return; }
    var s = el('style'); s.id = 'ph-achat-css';
    s.textContent = '.pha{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(10,14,30,.6)}'
      + '.pha-f{width:min(440px,100%);max-height:calc(100dvh - 32px);overflow:auto;box-sizing:border-box;padding:24px;border-radius:16px;background:#fff;color:#101828;font-family:var(--ph-font,Inter,system-ui,sans-serif);box-shadow:0 24px 60px rgba(0,0,0,.35)}'
      + '.pha-f h2{margin:0 0 8px;font-size:1.2rem;font-weight:600;line-height:1.35;color:inherit}.pha-f p{margin:0;font-size:.9375rem;line-height:1.55;color:#475467}'
      + '.pha-p{margin:18px 0;padding:16px;border:1px solid #d0d5dd;border-radius:12px}.pha-p b{display:block;font-size:1.5rem;font-weight:600;line-height:1.2;color:#101828}.pha-p span{display:block;margin-top:4px;font-size:.9375rem;line-height:1.5;color:#475467}'
      + '.pha-a{display:grid;gap:10px}.pha-a a,.pha-a button{display:flex;align-items:center;justify-content:center;box-sizing:border-box;width:100%;min-height:48px;padding:10px 16px;border:1px solid #d0d5dd;border-radius:10px;background:transparent;color:#101828;font:inherit;font-size:.9375rem;font-weight:600;text-align:center;text-decoration:none;cursor:pointer}'
      + '.pha-a .pha-ok{border-color:#173dff;background:#173dff;color:#fff}.pha-a .pha-ok:hover{background:#0f2fd1}.pha-a :focus-visible{outline:2px solid #173dff;outline-offset:2px}'
      + '@media(prefers-color-scheme:dark){html[data-theme="auto"] .pha-f{background:#1b1d24;color:#f2f4f7}}html[data-theme="dark"] .pha-f{background:#1b1d24;color:#f2f4f7}'
      + 'html[data-theme="dark"] .pha-f p,html[data-theme="dark"] .pha-p span{color:#b6bcc8}html[data-theme="dark"] .pha-p{border-color:#3a3f4b}html[data-theme="dark"] .pha-p b,html[data-theme="dark"] .pha-a a:not(.pha-ok),html[data-theme="dark"] .pha-a button{color:#f2f4f7;border-color:#3a3f4b}';
    document.head.appendChild(s);
  }

  function fermer() {
    if (!ouverte) { return; }
    document.removeEventListener('keydown', ouverte.touche, true);
    ouverte.fond.remove();
    if (ouverte.avant && ouverte.avant.focus) { try { ouverte.avant.focus({ preventScroll: true }); } catch (e) { /* élément disparu */ } }
    ouverte = null;
  }

  /** achat = { nom, prix, contenu, url } ; message = pourquoi l'action est refusée. */
  function proposer(achat, message) {
    if (!achat || typeof achat.url !== 'string' || !/^\/utilisateur\/service\/[a-z]{3,20}$/.test(achat.url)) { return; }
    fermer(); styles();
    var fond = el('div', 'pha'), f = el('div', 'pha-f'), titre = el('h2', '', achat.nom), prix = el('div', 'pha-p'), a = el('div', 'pha-a');
    titre.id = 'pha-t'; f.setAttribute('role', 'dialog'); f.setAttribute('aria-modal', 'true'); f.setAttribute('aria-labelledby', 'pha-t');
    prix.appendChild(el('b', '', achat.prix)); prix.appendChild(el('span', '', 'Vous recevez : ' + achat.contenu + '.'));
    var payer = el('a', 'pha-ok', 'Payer ' + achat.prix), plans = el('a', '', 'Voir les abonnements'), non = el('button', '', 'Pas maintenant');
    payer.href = achat.url + '?retour=' + encodeURIComponent(location.pathname + location.search); plans.href = '/utilisateur/abonnement'; non.type = 'button';
    non.addEventListener('click', fermer);
    [payer, plans, non].forEach(function (b) { a.appendChild(b); });
    [titre, el('p', '', message || ''), prix, a].forEach(function (n) { f.appendChild(n); });
    fond.appendChild(f);
    fond.addEventListener('click', function (e) { if (e.target === fond) { fermer(); } });
    var touche = function (e) {
      if (e.key === 'Escape') { e.stopPropagation(); fermer(); return; }
      if (e.key !== 'Tab') { return; }
      var b = a.children, premier = b[0], dernier = b[b.length - 1];
      if (e.shiftKey && document.activeElement === premier) { e.preventDefault(); dernier.focus(); } else if (!e.shiftKey && document.activeElement === dernier) { e.preventDefault(); premier.focus(); }
    };
    ouverte = { fond: fond, touche: touche, avant: document.activeElement };
    document.addEventListener('keydown', touche, true);
    document.body.appendChild(fond); payer.focus();
  }

  // Toutes les pages passent par fetch : une seule surveillance, sans toucher à la réponse lue par la page.
  window.fetch = function () {
    return origine.apply(this, arguments).then(function (r) {
      if (r && r.status === 403 && typeof r.clone === 'function') {
        r.clone().json().then(function (d) { if (d && d.plan_limite && d.achat) { proposer(d.achat, d.message); } }, function () { /* réponse sans données */ });
      }
      return r;
    });
  };
  window.PHAchat = { proposer: proposer, fermer: fermer };
})();
