/**
 * CV STUDIO — module « target » : du clic dans l'aperçu au CHAMP exact du formulaire
 * ─────────────────────────────────────────────────────────────────────────────
 * Quand on clique un texte dans l'aperçu (un titre de poste, une année, une ligne de description…),
 * le pont de l'iframe (preview-bridge.js) envoie :
 *   section    clé de la section du modèle                    ex. « experiences »
 *   text       texte de l'élément cliqué                      ex. « Chauffeur poids lourds »
 *   itemIndex  rang de l'entrée dans sa liste (ou -1)         ex. 1
 *   itemText   texte de toute l'entrée                        ex. « Chez un particulier … 2015 - 2020 »
 *   frac       position horizontale du clic dans l'élément    0 (gauche) … 1 (droite)
 *
 * Ce module retrouve alors, dans le formulaire :
 *   1. l'ENTRÉE concernée : celle dont les valeurs saisies apparaissent le plus dans `itemText`
 *      (le rang `itemIndex` ne sert qu'en dernier recours : un modèle peut réordonner les entrées) ;
 *   2. le CHAMP concerné : celui dont la valeur correspond au texte cliqué (égalité, inclusion, année pour les dates).
 *
 * Aucun modèle n'a besoin d'être modifié : la correspondance se fait sur le texte, donc elle fonctionne aussi pour
 * les futurs modèles. Si rien ne correspond, on retombe sur le premier champ de la section (comportement d'avant).
 *
 * Groupes de champs SIMPLES (identité : nom, coordonnées, date et lieu de naissance, nationalité…) — pickStatic() :
 *   le texte affiché n'est presque jamais la valeur saisie (« 12 mai 1990 » pour 1990-05-12, « Célibataire » pour la valeur
 *   celibataire, « Naissance : … » avec son intitulé) ; on essaie donc, dans l'ordre : valeur (texte, option d'une liste), année d'une
 *   date, intitulé du champ dans le formulaire, mots-clés multilingues de l'intitulé affiché dans l'aperçu (LABELS).
 *   Ajouter un champ reconnu = ajouter une ligne à LABELS.
 *
 * SÉCURITÉ : les textes reçus viennent d'une iframe isolée ; ils ne sont JAMAIS injectés dans le DOM ni dans un
 * sélecteur — ils servent uniquement à des comparaisons de chaînes. Longueurs bornées (MAX).
 *
 * API (Studio.target) : resolve(groupe, détail) → élément à activer (ou null)
 */
PHCvStudio.define('target', function (Studio) {
  'use strict';
  var U = Studio.util;
  var MAX = 600;                                    // longueur maximale d'un texte reçu
  var FIELD_SEL = 'input:not([type=hidden]):not([type=file]):not([type=checkbox]),textarea,select';
  var NOW_RE = /ce jour|pr[ée]sent|present|actuel|current|today|aujourd/i;

  /** Minuscules, sans balises ni accents, espaces compactés : base de toutes les comparaisons. */
  function norm(s) {
    s = String(s == null ? '' : s).slice(0, MAX * 4);
    s = s.replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ');
    try { s = s.normalize('NFD').replace(/[̀-ͯ]/g, ''); } catch (e) { /* navigateur ancien */ }
    return s.toLowerCase().replace(/\s+/g, ' ').trim();
  }

  /** Valeur lisible d'un champ (le texte enrichi est stocké en HTML dans un textarea). */
  function valueOf(el) {
    if (el.tagName === 'SELECT') {
      var o = el.selectedOptions && el.selectedOptions[0];
      return o ? o.text + ' ' + el.value : el.value;
    }
    return el.value;
  }

  /** L'élément à activer pour un champ : l'éditeur riche s'il en existe un, sinon le champ lui-même. */
  function focusable(el) {
    // niveau (langue, compétence) : la liste est cachée derrière le curseur « A1-A2 … Natif », c'est lui qu'il faut activer
    if (el.tagName === 'SELECT' && el.getAttribute('aria-hidden') === 'true') {
      var it = el.closest ? el.closest('.dyn-item') : null, vis = it && it.querySelector('.lvl-range:not([disabled]),.lvl-chip');
      return vis || el;
    }
    if (el.tagName !== 'TEXTAREA') { return el; }
    if (el._rte && el._rte.editor) { return el._rte.editor; }       // posé par studio.richtext.js
    var sibs = el.parentNode ? el.parentNode.children : [];          // repli : éditeur frère (tests, autre intégration)
    for (var i = 0; i < sibs.length; i++) { if (sibs[i].classList && sibs[i].classList.contains('cv-rte')) { return sibs[i]; } }
    return el;
  }

  function years(s) { return (String(s).match(/(?:19|20)\d{2}/g) || []); }
  function isDateKey(k) { return /date|periode|annee|debut|fin/i.test(k || ''); }

  /** Champs d'une entrée (liste) ou d'un groupe de champs simples. */
  function fieldsOf(root) {
    return [].slice.call(root.querySelectorAll(FIELD_SEL));
  }

  /** Choisit l'entrée qui ressemble le plus au texte de l'entrée cliquée. */
  function pickItem(items, d) {
    if (!items.length) { return null; }
    var hay = norm(d.itemText || d.text), seul = norm(d.text), best = -1, bestScore = 0;
    items.forEach(function (it, i) {
      var score = 0;
      fieldsOf(it).forEach(function (f) {
        var v = norm(valueOf(f));
        if (seul && v === seul) { score += 1000; }                 // plusieurs entrées sur une même ligne (« Lecture · Natation ») : le texte touché décide
        if (v.length >= 3 && hay.indexOf(v) !== -1) { score += v.length; }
        else if (isDateKey(f.dataset && f.dataset.key)) { years(v).forEach(function (y) { if (hay.indexOf(y) !== -1) { score += 2; } }); }
      });
      if (score > bestScore) { bestScore = score; best = i; }
    });
    if (best >= 0) { return items[best]; }
    var idx = typeof d.itemIndex === 'number' ? d.itemIndex : -1;
    return items[idx] || items[0];
  }

  /**
   * Mots-clés (multilingues) des intitulés que les modèles affichent dans l'aperçu, par champ du formulaire (repéré par son id ou son name).
   * Sert quand la valeur affichée ne ressemble pas à la valeur saisie ou quand on clique l'intitulé lui-même (« Naissance : »).
   */
  var LABELS = [
    { field: /lieu.?naissance|birth_?place/i, label: /^\W*(?:lieu|place of birth|birth ?place|geburtsort|lugar|luogo|local de nasc)/i, s: 210 },   // « Lieu de naissance » contient aussi « naissance »
    { field: /ddn|date_naissance|birth_?date/i, label: /naissan|n[ée]e?\(?e?\)? le|born|birth|geboren|nacimiento|nascimento|nascita|doğum|dogum|generasyon/i },
    { field: /lieu.?naissance|birth_?place/i, label: /lieu|place of birth|birthplace|geburtsort|lugar|local de nasc|luogo/i },
    { field: /nationalit|citizen/i, label: /nationalit|citizen|staatsangeh|nacionalidad|nacionalidade|nazionalit|uyruk/i },
    { field: /genre|gender|sexe/i, label: /genre|gender|sexe|geschlecht|g[ée]nero|genere|cinsiyet/i },
    { field: /situation|matrimon|marital/i, label: /situation|famil|marital|civil|familienstand|estado civil|stato civile|medeni/i },
    { field: /permis|licen[cs]e/i, label: /permis|driv|licen[cs]e|f[üu]hrerschein|carnet|patente|ehliyet/i },
    { field: /email|mail/i, label: /e-?mail|courriel|correo|posta/i },
    { field: /whatsapp/i, label: /whatsapp/i },
    { field: /t[eé]l|phone/i, label: /t[eé]l|phone|telefon|tel[eé]fono|telefone|cellul/i },
    { field: /locali|adresse|address|ville|city/i, label: /adresse|address|ville|city|stadt|direcci|endere[cç]o|indirizzo|adres/i },
    { field: /linkedin/i, label: /linkedin/i },
    { field: /github/i, label: /github/i },
  ];

  function fieldName(f) { return String(f.id || '') + ' ' + String(f.name || '') + ' ' + String((f.dataset && f.dataset.key) || ''); }

  /** Valeurs à comparer pour un champ : la valeur saisie ET, pour une liste déroulante, le texte de l'option choisie. */
  function candidates(f) {
    var out = [];
    if (f.tagName === 'SELECT') {
      var o = f.selectedOptions && f.selectedOptions[0];
      if (o) { out.push(norm(o.text)); }
      out.push(norm(f.value));
    } else { out.push(norm(f.value)); }
    return out.filter(function (v) { return v; });
  }

  /** Champ « date » : type date, ou id/nom qui l'évoque (la valeur est alors AAAA-MM-JJ ou JJ/MM/AAAA). */
  function isDateField(f) { return f.type === 'date' || /ddn|date/i.test(fieldName(f)); }

  /** Intitulé du champ dans le formulaire (étiquette liée, ou étiquette du groupe qui le contient). */
  function formLabel(f) {
    var l = f.id && f.ownerDocument.querySelector('label[for="' + String(f.id).replace(/"/g, '') + '"]');
    if (!l && f.closest) { var g = f.closest('.form-group,.cvf-grp'); l = g && g.querySelector('label,.form-label'); }
    return l ? norm(l.textContent) : '';
  }

  /**
   * Champ le plus probable d'un groupe de champs simples pour le texte cliqué (voir l'en-tête du fichier).
   * @returns {Element|null}
   */
  function pickStatic(fields, d) {
    var t = norm(d.text), best = null, bestScore = 0;
    fields.forEach(function (f) {
      var s = 0, name = fieldName(f);
      if (isDateField(f)) {
        var ys = years(f.value);
        if (ys.length && ys.some(function (y) { return t.indexOf(y) !== -1; })) { s = 450; }
      } else {
        candidates(f).forEach(function (v) {
          var c = 0;
          if (v === t) { c = 1000 + v.length; }
          else if (t.length >= 3 && v.indexOf(t) !== -1) { c = 500 + t.length; }
          else if (v.length >= 3 && t.indexOf(v) !== -1) { c = 300 + v.length; }
          if (c > s) { s = c; }
        });
      }
      if (!s) {                                                   // pas de valeur reconnue : l'intitulé affiché désigne le champ
        LABELS.forEach(function (h) { if (h.field.test(name) && h.label.test(d.text || '')) { s = Math.max(s, h.s || 200); } });
      }
      if (!s) {                                                   // dernier recours : l'intitulé du formulaire apparaît dans le texte cliqué
        var fl = formLabel(f);
        if (fl.length >= 4 && (t.indexOf(fl) !== -1 || (t.length >= 4 && fl.indexOf(t) !== -1))) { s = 150; }
      }
      if (s > bestScore) { bestScore = s; best = f; }
    });
    return best;
  }

  /** Choisit le champ dont la valeur correspond au texte cliqué. */
  function pickField(root, d, isList) {
    var fields = fieldsOf(root);
    var t = norm(d.text);
    if (!fields.length) { return null; }
    if (!t) { return fields[0]; }
    if (!isList) { return pickStatic(fields, d) || fields[0]; }       // groupe de champs simples (identité, profil)

    // 1) dates : « 2015 - 2020 », « 2020 - ce jour » → début à gauche du clic, fin à droite
    var dateFields = fields.filter(function (f) { return isDateKey(f.dataset && f.dataset.key); });
    var wantsNow = NOW_RE.test(d.text || '');
    var hits = dateFields.filter(function (f) { return years(valueOf(f)).some(function (y) { return t.indexOf(y) !== -1; }); });
    if (wantsNow) {
      var fin = dateFields.filter(function (f) { return /fin|end/i.test(f.dataset.key || ''); })[0];
      if (fin && (!hits.length || (d.frac || 0) > 0.5)) { return fin; }
    }
    if (hits.length) {
      if (hits.length > 1) { return (d.frac || 0) > 0.5 ? hits[hits.length - 1] : hits[0]; }
      return hits[0];
    }

    // Niveau d'une langue écrit selon le Cadre européen (« C1-C2 ») ou « Langue maternelle » : la valeur saisie, elle, est « avance » ou « natif »
    var niveau = fields.filter(function (f) { return f.tagName === 'SELECT' && f.dataset && f.dataset.key === 'niveau'; })[0];
    if (niveau && (/^(a1-a2|b1-b2|c1-c2)$/.test(t) || (niveau.value === 'natif' && /^(natif|langue maternelle|native|mother tongue|muttersprache|nativo|madrelingua)$/.test(t)))) { return niveau; }

    // 2) texte : égalité > inclusion dans un sens ou dans l'autre
    var best = null, bestScore = 0;
    fields.forEach(function (f) {
      if (isDateKey(f.dataset && f.dataset.key)) { return; }
      var v = norm(valueOf(f));
      if (!v) { return; }
      var s = 0;
      if (v === t) { s = 1000 + v.length; }
      else if (t.length >= 3 && v.indexOf(t) !== -1) { s = 500 + t.length; }
      else if (v.length >= 3 && t.indexOf(v) !== -1) { s = 300 + v.length; }
      if (s > bestScore) { bestScore = s; best = f; }
    });
    return best || fields[0];
  }

  /**
   * @param g  groupe de studio.sections (def, panel, body…)
   * @param d  détail du clic (section, text, itemIndex, itemText, frac)
   * @returns  l'élément à activer, ou null (l'appelant retombe sur le premier champ)
   */
  function resolve(g, d) {
    if (!g || !d) { return null; }
    var root;
    if (g.def.list) {
      var list = U.$(g.def.list);
      var items = list ? [].slice.call(list.querySelectorAll('.dyn-item')) : [];
      root = pickItem(items, d);
    } else {
      // Groupe de champs simples : les champs sont répartis dans les éléments du corps du groupe.
      root = { querySelectorAll: function (sel) {
        var out = [];
        g.body.forEach(function (el) {
          if (el.matches && el.matches(sel)) { out.push(el); }
          if (el.querySelectorAll) { [].push.apply(out, el.querySelectorAll(sel)); }
        });
        return out;
      } };
    }
    if (!root) { return null; }
    var field = pickField(root, d, !!g.def.list);
    return field ? focusable(field) : null;
  }

  return { resolve: resolve, _norm: norm };
});
