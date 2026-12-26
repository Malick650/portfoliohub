/* Facture PDF (A4), générée dans le navigateur, sans bibliothèque externe : PHFacture(volet). */
(function () {
  'use strict';
  var WIN = { '€': 128, '’': 146, '‘': 145, '“': 147, '”': 148, '–': 150, '—': 151, 'œ': 156, 'Œ': 140, '…': 133 };
  function octets(s) {
    return String(s).replace(/[\u00a0\u202f]/g, ' ').split('').map(function (c) {
      var n = c.charCodeAt(0); return String.fromCharCode(n < 128 || (n >= 160 && n < 256) ? n : (WIN[c] || 63));
    }).join('');
  }
  function largeur(s, t, gras) {
    var w = 0;
    String(s).split('').forEach(function (c) {
      w += /[ .,:;'|il!]/.test(c) ? 0.278 : /[0-9]/.test(c) ? 0.556 : /[MWm]/.test(c) ? 0.85 : /[A-Z]/.test(c) ? 0.68 : 0.53;
    });
    return w * t * (gras ? 1.04 : 1);
  }
  window.PHFacture = function (v) {
    var d = v.facture, lignes = {}, p = [];
    (v.sections || []).forEach(function (s) { s.lignes.forEach(function (l) { lignes[l[0]] = l[1]; }); });
    var ref = d.reference || lignes['Référence'] || v.copier || '', date = d.date || lignes['Date du paiement'] || lignes['Date'] || '';
    var BLEU = '0.09 0.24 1', NOIR = '0.07 0.09 0.15', GRIS = '0.42 0.45 0.5';
    function texte(x, y, s, t, gras, coul, droite) {
      if (droite) x -= largeur(s, t, gras);
      p.push('BT /' + (gras ? 'F2' : 'F1') + ' ' + t + ' Tf ' + (coul || NOIR) + ' rg ' + x.toFixed(1) + ' ' + y + ' Td (' + octets(s).replace(/([\\()])/g, '\\$1') + ') Tj ET');
    }
    function rect(x, y, w, h, coul) { p.push(coul + ' rg ' + x + ' ' + y + ' ' + w + ' ' + h + ' re f'); }
    function couper(s, max) { s = String(s); return s.length > max ? s.slice(0, max - 1) + '…' : s; }
    rect(0, 834, 595, 8, BLEU);
    texte(48, 780, couper(d.plateforme, 30), 22, true);
    texte(48, 762, d.site, 10, false, GRIS);
    texte(547, 780, 'REÇU', 22, true, BLEU, true);
    texte(547, 762, 'N° ' + ref, 10, false, GRIS, true);
    texte(547, 747, 'Date : ' + date, 10, false, GRIS, true);
    texte(48, 696, 'Reçu de', 10, false, GRIS);
    texte(48, 678, couper(d.client || d.email, 45), 13, true);
    texte(48, 662, couper(d.email, 55), 10);
    if (d.pays) texte(48, 647, d.pays, 10);
    rect(432, 668, 115, 26, '0.9 0.96 0.93');
    texte(465, 677, 'PAYÉ', 12, true, '0.02 0.46 0.28');
    rect(48, 590, 499, 26, '0.95 0.96 0.98');
    texte(60, 599, 'Désignation', 10, true, GRIS);
    texte(390, 599, 'Qté', 10, true, GRIS);
    texte(535, 599, 'Montant', 10, true, GRIS, true);
    texte(60, 568, couper(d.objet, 55), 11);
    texte(395, 568, '1', 11);
    texte(535, 568, v.montant, 11, false, NOIR, true);
    rect(48, 552, 499, 1, '0.89 0.9 0.92');
    rect(327, 500, 220, 34, BLEU);
    texte(339, 512, 'Total payé', 12, true, '1 1 1');
    texte(535, 512, v.montant, 13, true, '1 1 1', true);
    texte(48, 448, 'Moyen de paiement', 10, false, GRIS);
    texte(48, 432, d.moyen || lignes['Moyen de paiement'] || 'Paiement en ligne', 11);
    texte(48, 404, 'Référence', 10, false, GRIS);
    texte(48, 388, ref, 11);
    rect(48, 90, 499, 1, '0.89 0.9 0.92');
    texte(48, 70, 'Merci pour votre confiance.', 11, true);
    texte(48, 54, 'Document généré par ' + d.plateforme + '.', 9, false, GRIS);

    var flux = p.join('\n'), objs = [
      '<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
      '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
      '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
      '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
      '<< /Length ' + flux.length + ' >>\nstream\n' + flux + '\nendstream'];
    var pdf = '%PDF-1.4\n', pos = [];
    objs.forEach(function (o, i) { pos.push(pdf.length); pdf += (i + 1) + ' 0 obj\n' + o + '\nendobj\n'; });
    var x = pdf.length;
    pdf += 'xref\n0 ' + (objs.length + 1) + '\n0000000000 65535 f \n' + pos.map(function (n) { return ('000000000' + n).slice(-10) + ' 00000 n \n'; }).join('')
      + 'trailer\n<< /Size ' + (objs.length + 1) + ' /Root 1 0 R >>\nstartxref\n' + x + '\n%%EOF';
    var nom = 'Recu-' + (ref || 'paiement').replace(/[^\w-]+/g, '_') + '.pdf';
    // Vrai téléchargement servi par le site : les liens « blob: » échouent dans de nombreux navigateurs de téléphone.
    var jeton = document.querySelector('meta[name=csrf-token]');
    var form = document.createElement('form');
    form.method = 'POST'; form.action = (d.base || '') + '/recu/telecharger'; form.style.display = 'none';
    [['_token', jeton ? jeton.content : (window.__PH_CSRF || '')], ['nom', nom], ['pdf', btoa(pdf)]].forEach(function (c) {
      var i = document.createElement('input'); i.type = 'hidden'; i.name = c[0]; i.value = c[1]; form.appendChild(i);
    });
    document.body.appendChild(form); form.submit(); form.remove();
  };
})();
