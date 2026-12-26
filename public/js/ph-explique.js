/* Fenêtre explicative avant une action (import, choix d'un CV ou d'une offre). « Continuer » relance le clic d'origine. */
(function () {
  if (window.__phExplique) return; window.__phExplique = true;
  var T = [
 [
  "[data-pfi-open]",
  "Votre portfolio, sans partir d’une page blanche",
  [
   [
    "",
    "Vous avez du talent. Montrons-le, sans vous faire passer des heures à tout taper."
   ],
   [
    "",
    "Votre ancien CV dort quelque part dans votre téléphone ? Réveillez-le ! Envoyez-le en PDF ou en Word, et nous remplissons votre portfolio à votre place."
   ],
   [
    "",
    "Pas de CV ? Aucun souci. Un autre document sur votre parcours fait aussi l’affaire, même une feuille écrite à la main que vous prenez en photo."
   ],
   [
    "",
    "Vous gardez toujours le dernier mot : vous relisez, vous ajustez, puis vous publiez."
   ]
  ],
  "Je remplis manuellement",
  "inp-firstname",
  "Envoyer mon document"
 ],
 [
  "[data-import=\"open\"]",
  "Votre CV, sans tout retaper",
  [
   [
    "",
    "Le plus dur, c’est de commencer. Alors laissez-nous faire le premier pas avec vous."
   ],
   [
    "",
    "Votre ancien CV dort quelque part dans votre téléphone ? Réveillez-le ! Envoyez-le en PDF ou en Word, et nous remplissons votre CV à votre place."
   ],
   [
    "",
    "Pas de CV ? Aucun souci. Un autre document sur votre parcours fait aussi l’affaire, même une feuille écrite à la main que vous prenez en photo."
   ],
   [
    "",
    "Vous gardez toujours le dernier mot : vous relisez, vous ajustez, puis vous téléchargez."
   ]
  ],
  "Je remplis manuellement",
  "inp-prenom",
  "Envoyer mon document"
 ],
 [
  ".cvi-offerw > .cvi-pick",
  "Faites dire au recruteur : « C’est ce profil qu’il nous faut »",
  [
   [
    "",
    "Un recruteur reconnaît vite un CV envoyé à tout le monde. Montrez-lui que vous avez écrit pour lui."
   ],
   [
    "",
    "Donnez-nous simplement l’annonce. Elle est sur notre plateforme ? Choisissez-la dans la liste. Vous l’avez vue ailleurs ? Envoyez le fichier, une photo, ou collez le texte."
   ],
   [
    "",
    "Nous mettons alors en avant, dans votre CV, ce que ce poste demande vraiment. Et tout reste vrai : nous partons de vos informations, et vous relisez avant d’envoyer."
   ],
   [
    "",
    "Pas d’annonce sous la main ? Continuez tranquillement, vous pourrez l’ajouter plus tard."
   ]
  ],
  "Non, merci",
  null,
  "Ajouter l’annonce"
 ],
 [
  "#leCvBtn",
  "Votre parcours a déjà tout à dire",
  [
   [
    "",
    "Une bonne lettre parle de vous, pas de formules toutes faites. Et ce que vous avez à raconter est sans doute déjà dans votre CV."
   ],
   [
    "",
    "Vous avez créé votre CV chez nous ? Choisissez-le, et nous reprenons vos informations. Il est plutôt dans votre téléphone ou votre ordinateur ? Envoyez-le."
   ],
   [
    "",
    "Pas encore de CV ? Ce n’est pas un problème, nous avançons ensemble, case par case."
   ],
   [
    "",
    "Et chaque phrase reste la vôtre : vous pouvez tout changer avant d’envoyer."
   ]
  ],
  "Je remplis manuellement",
  "lf-sender-prenom",
  "Reprendre mes informations"
 ],
 [
  "#leOfferBtn",
  "Une lettre qui donne envie de vous rencontrer",
  [
   [
    "",
    "Un recruteur reconnaît vite une lettre envoyée à tout le monde. Montrez-lui que vous avez écrit pour lui."
   ],
   [
    "",
    "Donnez-nous simplement l’annonce. Elle est sur notre plateforme ? Choisissez-la dans la liste. Vous l’avez vue ailleurs ? Envoyez le fichier, une photo, ou collez le texte."
   ],
   [
    "",
    "Votre lettre parle alors de ce poste, de cette entreprise, et de ce que vous pouvez leur apporter. Et tout reste vrai : nous partons de vos informations, et vous relisez avant d’envoyer."
   ],
   [
    "",
    "Pas d’annonce sous la main ? Continuez tranquillement, vous pourrez l’ajouter plus tard."
   ]
  ],
  "Non, merci",
  null,
  "Ajouter l’annonce"
 ]
];
  var laisser = false;
  function el(tag, css, texte) { var e = document.createElement(tag); e.style.cssText = css; if (texte) e.textContent = texte; return e; }
  function ouvrir(t, cible) {
    var sombre = document.documentElement.getAttribute('data-theme') === 'dark';
    var fond = el('div', 'position:fixed;inset:0;z-index:12000;background:rgba(10,12,20,.55);display:flex;align-items:center;justify-content:center;padding:16px');
    var b = el('div', 'box-sizing:border-box;width:min(520px,100%);max-height:100%;overflow:auto;padding:22px;border-radius:14px;box-shadow:0 20px 50px rgba(0,0,0,.3);background:' + (sombre ? '#17172a;color:#e5e7eb' : '#fff;color:#111827'));
    b.setAttribute('role', 'dialog'); b.setAttribute('aria-modal', 'true'); b.setAttribute('aria-label', t[1]);
    var ok = el('button', 'width:100%;min-height:46px;border:0;border-radius:9px;background:#173dff;color:#fff;font:inherit;font-weight:600;cursor:pointer', t[5] || 'Continuer');
    var non = el('button', 'width:100%;min-height:44px;margin-top:8px;border:1px solid rgba(127,127,160,.45);border-radius:9px;background:none;color:inherit;font:inherit;cursor:pointer', t[3]);
    ok.type = non.type = 'button';
    b.appendChild(el('h2', 'margin:0 0 10px;font-size:1.1rem;font-weight:600', t[1]));
    t[2].forEach(function (c) {
      if (c[0]) b.appendChild(el('h3', 'margin:12px 0 2px;font-size:.92rem;font-weight:700', c[0]));
      b.appendChild(el('p', 'margin:0 0 11px;line-height:1.6;font-size:.92rem', c[1]));
    });
    ok.style.marginTop = '18px';
    b.append(ok, non);
    fond.appendChild(b); document.body.appendChild(fond); ok.focus({ preventScroll: true });
    function fermer() { fond.remove(); document.removeEventListener('keydown', touche, true); }
    function touche(e) { if (e.key === 'Escape') { e.stopPropagation(); fermer(); cible.focus(); } }
    document.addEventListener('keydown', touche, true);
    non.onclick = function () {
      fermer();
      // « Je remplis manuellement » : le curseur va sur le premier champ du formulaire (sans délai, pour que le clavier s'ouvre sur téléphone).
      var champ = t[4] && document.getElementById(t[4]);
      if (!champ) { cible.focus(); return; }
      for (var d = champ.closest('details'); d; d = d.parentElement.closest('details')) d.open = true;
      champ.focus({ preventScroll: true });
      champ.scrollIntoView({ block: 'center', behavior: 'smooth' });
    };
    fond.addEventListener('click', function (e) { e.stopPropagation(); if (e.target === fond) fermer(); });
    ok.addEventListener('click', function (e) { e.stopPropagation(); fermer(); laisser = true; cible.click(); laisser = false; });
  }
  window.addEventListener('click', function (e) {
    if (laisser || !e.target.closest) return;
    for (var i = 0; i < T.length; i++) {
      var c = e.target.closest(T[i][0]);
      if (c) { e.preventDefault(); e.stopImmediatePropagation(); ouvrir(T[i], c); return; }
    }
  }, true);
})();
