/* Partager une offre : copier son lien ou l'envoyer sur un réseau (D-174). Rien n'est publié sans un geste dans l'application choisie. */
(function () {
  'use strict';
  if (window.PHPartagerOffre) { return; }
  // logos officiels, dessinés ici : aucun fichier n'est demandé aux réseaux
  var LOGO = {
    WhatsApp: '<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>',
    Facebook: '<path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/>',
    LinkedIn: '<path d="M6.94 5a2 2 0 1 1-4-.002 2 2 0 0 1 4 .002zM7 8.48H3V21h4V8.48zm6.32 0H9.34V21h3.94v-6.57c0-3.66 4.77-4 4.77 0V21H22v-7.93c0-6.17-7.06-5.94-8.72-2.91l.04-1.68z"/>',
    Telegram: '<path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/>',
    X: '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>',
    'E-mail': '<path d="M3 5h18a1 1 0 0 1 1 1v.6l-10 6.2L2 6.6V6a1 1 0 0 1 1-1zm-1 4v9a1 1 0 0 0 1 1h18a1 1 0 0 0 1-1V9l-10 6.1z"/>',
    SMS: '<path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-5 4v-4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm3 6.3a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6zm5 0a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6zm5 0a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6z"/>',
    Plus: '<path d="M5 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/>'
  };
  function liens(u, t) {
    var U = encodeURIComponent(u), T = encodeURIComponent(t), TU = encodeURIComponent(t + '\n' + u);
    return [
      ['WhatsApp', '#1fa855', 'https://wa.me/?text=' + TU],
      ['Facebook', '#1877f2', 'https://www.facebook.com/sharer/sharer.php?u=' + U],
      ['LinkedIn', '#0a66c2', 'https://www.linkedin.com/sharing/share-offsite/?url=' + U],
      ['Telegram', '#229ed9', 'https://t.me/share/url?url=' + U + '&text=' + T],
      ['X', '#000', 'https://x.com/intent/post?url=' + U + '&text=' + T],
      ['SMS', '#0f8a7e', 'sms:?&body=' + TU],
      ['E-mail', '#5b6170', 'mailto:?subject=' + T + '&body=' + TU]
    ];
  }
  function rond(nom, couleur) { var r = el('span', { class: 'pof-r', 'aria-hidden': 'true' }); r.style.background = couleur; r.innerHTML = '<svg viewBox="0 0 24 24">' + LOGO[nom] + '</svg>'; return r; }
  function el(tag, a, texte) { var e = document.createElement(tag); Object.keys(a || {}).forEach(function (k) { e.setAttribute(k, a[k]); }); if (texte != null) { e.textContent = texte; } return e; }
  function copier(champ, u) {
    if (navigator.clipboard && window.isSecureContext) { return navigator.clipboard.writeText(u); }
    champ.focus(); champ.select();
    return document.execCommand && document.execCommand('copy') ? Promise.resolve() : Promise.reject(new Error('copie'));
  }
  /** @param {{titre:string,employeur?:string,partage:string}} o */
  function ouvrir(o, base) {
    var u = window.location.origin + base + '/' + o.partage, t = o.titre + (o.employeur ? ', ' + o.employeur : ''), avant = document.activeElement;
    var f = el('dialog', { class: 'acv pof', 'aria-labelledby': 'pofT' });
    f.appendChild(el('h2', { id: 'pofT' }, 'Partager cette offre'));
    // ce que les autres verront : l'offre en une carte
    var nom = (o.employeur || o.titre || '?').trim(), vu = el('div', { class: 'pof-v' }), vt = el('div', {});
    vu.appendChild(el('span', { class: 'pof-i', 'aria-hidden': 'true' }, nom.charAt(0).toUpperCase()));
    vt.appendChild(el('b', { dir: 'auto' }, o.titre)); vt.appendChild(el('span', { dir: 'auto' }, [o.employeur, o.lieu].filter(Boolean).join(', '))); vt.appendChild(el('small', {}, window.location.host));
    vu.appendChild(vt); f.appendChild(vu);
    var ligne = el('div', { class: 'pof-l' }), champ = el('input', { type: 'text', readonly: '', value: u, 'aria-label': 'Lien de l’offre' }), b = el('button', { type: 'button', class: 'acv-ok' }, 'Copier le lien');
    var dit = el('p', { class: 'acv-n', role: 'status' });
    champ.addEventListener('focus', function () { champ.select(); });
    b.addEventListener('click', function () {
      copier(champ, u).then(function () { b.textContent = 'Lien copié'; dit.textContent = 'Collez-le où vous voulez.'; setTimeout(function () { b.textContent = 'Copier le lien'; }, 2500); })
        .catch(function () { champ.focus(); champ.select(); dit.textContent = 'Copie refusée par le navigateur : le lien est sélectionné, copiez-le à la main.'; });
    });
    ligne.appendChild(champ); ligne.appendChild(b); f.appendChild(ligne); f.appendChild(dit);
    var g = el('div', { class: 'pof-g' });
    liens(u, t).forEach(function (x) {
      var a = el('a', { class: 'pof-b', href: x[2], target: '_blank', rel: 'noopener noreferrer' });
      a.appendChild(rond(x[0], x[1])); a.appendChild(el('span', {}, x[0])); g.appendChild(a);
    });
    if (navigator.share) {
      var n = el('button', { type: 'button', class: 'pof-b' }); n.appendChild(rond('Plus', '#3b4256')); n.appendChild(el('span', {}, 'Plus'));
      n.addEventListener('click', function () { navigator.share({ title: t, text: t, url: u }).catch(function () {}); });
      g.appendChild(n);
    }
    f.appendChild(g);
    var bas = el('div', { class: 'acv-p' }), q = el('button', { type: 'button', class: 'acv-non' }, 'Fermer');
    function fermer() { try { f.close(); } catch (e) { /* déjà fermée */ } f.remove(); if (avant && avant.focus) { avant.focus(); } }
    q.addEventListener('click', fermer); f.addEventListener('cancel', function (e) { e.preventDefault(); fermer(); }); f.addEventListener('click', function (e) { if (e.target === f) { fermer(); } });
    bas.appendChild(q); f.appendChild(bas); document.body.appendChild(f);
    if (f.showModal) { f.showModal(); } else { f.setAttribute('open', ''); }
    b.focus();
    return f;
  }
  window.PHPartagerOffre = { ouvrir: ouvrir, liens: liens };
})();
