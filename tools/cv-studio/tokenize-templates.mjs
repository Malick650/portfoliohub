#!/usr/bin/env node
/**
 * ─────────────────────────────────────────────────────────────────────────────
 *  CV STUDIO — « tokenisation » des modèles de CV
 * ─────────────────────────────────────────────────────────────────────────────
 *  Réécrit le CSS d'un modèle pour qu'il consomme les JETONS DE DESIGN du studio
 *  (variables CSS `--cv-*`), en gardant la valeur d'origine comme valeur de repli :
 *
 *      font-size:.9rem          →  font-size:calc(.9rem*var(--cv-fs,1))
 *      margin-bottom:18px       →  margin-bottom:calc(18px*var(--cv-gp,1))
 *      --ac:#1a3a6c             →  --ac:var(--cv-accent,#1a3a6c)
 *
 *  Tant qu'aucun jeton n'est défini (CV sans personnalisation), le rendu est donc
 *  STRICTEMENT identique à celui d'origine — c'est vérifié par comparaison de captures.
 *
 *  Usage
 *      node tools/cv-studio/tokenize-templates.mjs [--check] [--only=cvclassique,cvgray]
 *
 *      (sans option)  réécrit les fichiers resources/views/cv/templates/*.php
 *      --check        n'écrit rien : rapporte les entrées de token-maps.json sans correspondance
 *      --only=a,b     limite à certains modèles
 *
 *  L'outil est IDEMPOTENT : relancé sur un modèle déjà tokenisé, il ne change rien.
 *  La carte de chaque modèle est dans tools/cv-studio/token-maps.json (documentée dans
 *  docs/CV_STUDIO.md, §5 « Brancher un nouveau modèle »).
 *
 *  Ce que l'outil NE touche jamais : le code PHP (seuls le HTML et les blocs <style> sont réécrits).
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(HERE, '../..');
const TEMPLATES_DIR = path.join(ROOT, 'resources/views/cv/templates');
const MAPS = JSON.parse(fs.readFileSync(path.join(HERE, 'token-maps.json'), 'utf8'));

/**
 * Jetons de couleur émis par App\Support\Cv\CvDesign::tokens(). Cette liste DOIT rester identique aux constantes
 * ACCENT_LIGHT / ACCENT_DARK / INK_LIGHT / PAPER_DARK (un test PHP le vérifie : tests/Unit/CvDesignTest).
 */
const ALLOWED_TOKENS = new Set([
  'accent', 'accent-rgb',
  ...[10, 25, 50, 75, 88, 94].map((n) => `accent-l${n}`),
  ...[10, 20, 32, 45].map((n) => `accent-d${n}`),
  'ink', ...[35, 55].map((n) => `ink-l${n}`),
  'paper', ...[4, 8].map((n) => `paper-d0${n}`),
]);

/** Vérifie que la carte d'un modèle n'utilise que des jetons existants. Renvoie la liste des erreurs. */
function validateMap(key, map) {
  const errors = [];
  for (const group of ['vars', 'literals', 'rgba']) {
    for (const [from, tok] of Object.entries(map[group] || {})) {
      if (!ALLOWED_TOKENS.has(tok)) errors.push(`  ✗ ${key}.${group}[${from}] → jeton inconnu « ${tok} »`);
    }
  }
  return errors;
}

const args = process.argv.slice(2);
const CHECK = args.includes('--check');
const ONLY = (args.find((a) => a.startsWith('--only=')) || '').replace('--only=', '').split(',').filter(Boolean);

/** Valeur déjà tokenisée ? (idempotence) */
const isTokenised = (s) => /var\(--cv-/.test(s);

/** Sépare un fichier en segments PHP (<?php … ?>, <?= … ?>) et HTML : on ne réécrit que le HTML. */
function splitPhp(src) {
  const out = [];
  const re = /<\?(?:php|=)[\s\S]*?\?>|<\?(?:php|=)[\s\S]*$/g;
  let last = 0;
  let m;
  while ((m = re.exec(src))) {
    if (m.index > last) out.push({ php: false, text: src.slice(last, m.index) });
    out.push({ php: true, text: m[0] });
    last = m.index + m[0].length;
  }
  if (last < src.length) out.push({ php: false, text: src.slice(last) });
  return out;
}

/* ───────────────────────── transformations élémentaires ───────────────────────── */

const num = '(-?\\d*\\.?\\d+)';
/** Une déclaration se termine par ; } ou !important (ou la fin d'un attribut style="…"). */
const END = '(?=\\s*(?:;|\\}|!important|"|\'|$))';

/** font-size en px/rem → multiplié par --cv-fs. */
function tokeniseFontSize(css, stats) {
  return css.replace(new RegExp(`(?<![-\\w])(font-size\\s*:\\s*)${num}(px|rem)${END}`, 'g'), (m, p, n, u) => {
    stats.fs++;
    return `${p}calc(${n}${u}*var(--cv-fs,1))`;
  });
}

/** line-height SANS unité → multiplié par --cv-lh. */
function tokeniseLineHeight(css, stats) {
  return css.replace(new RegExp(`(?<![-\\w])(line-height\\s*:\\s*)${num}${END}`, 'g'), (m, p, n) => {
    stats.lh++;
    return `${p}calc(${n}*var(--cv-lh,1))`;
  });
}

/** font-family → var(--cv-font, <valeur d'origine>). Réservé aux blocs <style>. */
function tokeniseFontFamily(css, stats) {
  return css.replace(/(?<![-\w])(font-family\s*:\s*)([^;}!]+?)(\s*(?:;|\}|!important))/g, (m, p, v, e) => {
    if (isTokenised(v)) return m;
    stats.ff++;
    return `${p}var(--cv-font,${v.trim()})${e}`;
  });
}

/** Couleurs littérales listées dans la carte (#hex → jeton). Ignore celles déjà dans un var(--cv-…, #hex). */
function tokeniseLiterals(css, literals, stats) {
  if (!literals) return css;
  return css.replace(/(?<!var\(--cv-[\w-]+,)#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})(?![0-9a-fA-F\w])/g, (m, hex) => {
    const tok = literals[`#${hex.toLowerCase()}`];
    if (!tok) return m;
    stats.lit++;
    return `var(--cv-${tok},${m})`;
  });
}

/** rgba(r,g,b,α) listés → rgba(var(--cv-accent-rgb,r,g,b),α). */
function tokeniseRgba(css, rgbas, stats) {
  if (!rgbas) return css;
  return css.replace(/rgba\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*,/g, (m, r, g, b) => {
    const tok = rgbas[`${r},${g},${b}`];
    if (!tok) return m;
    stats.rgba++;
    return `rgba(var(--cv-${tok},${r},${g},${b}),`;
  });
}

/** Variables :root listées (--nom:valeur → --nom:var(--cv-jeton,valeur)). */
function tokeniseRootVars(css, vars, stats) {
  if (!vars) return css;
  return css.replace(/:root\s*\{([^}]*)\}/g, (full, body) => {
    const next = body.replace(/(--[\w-]+)(\s*:\s*)([^;}]+?)(\s*(?:;|$))/g, (m, name, colon, val, end) => {
      const tok = vars[name];
      if (!tok || isTokenised(val)) return m;
      stats.vars++;
      return `${name}${colon}var(--cv-${tok},${val.trim()})${end}`;
    });
    return full.replace(body, next);
  });
}

/** Transforme chaque nombre en px d'une valeur : 24px → calc(24px*var(--cv-ROLE,1)). 0 reste 0. */
function scaleLengths(value, role) {
  if (isTokenised(value)) return value;
  return value.replace(/(-?\d*\.?\d+)px/g, (m, n) => (parseFloat(n) === 0 ? m : `calc(${n}px*var(--cv-${role},1))`));
}

/** Parcourt les règles de premier niveau (hors @media) : [{ selector, start, end, body }]. */
function topLevelRules(css) {
  const rules = [];
  let depth = 0;
  let selStart = 0;
  let bodyStart = -1;
  let selector = '';
  let atRule = false;
  for (let i = 0; i < css.length; i++) {
    const c = css[i];
    if (c === '{') {
      if (depth === 0) {
        selector = css.slice(selStart, i).replace(/\/\*[\s\S]*?\*\//g, '').replace(/\s+/g, ' ').trim();
        atRule = selector.startsWith('@');
        bodyStart = i + 1;
      }
      depth++;
    } else if (c === '}') {
      depth--;
      if (depth === 0) {
        if (!atRule) rules.push({ selector, start: bodyStart, end: i, body: css.slice(bodyStart, i) });
        selStart = i + 1;
      }
    }
  }
  return rules;
}

/** Applique un rôle d'espacement (gm/gs/gp) à une liste [[sélecteur, propriété], …]. */
function tokeniseSpacing(css, map, stats, report) {
  const edits = [];
  for (const role of ['gm', 'gs', 'gp']) {
    for (const [sel, prop] of map[role] || []) {
      const wanted = sel.replace(/\s+/g, ' ').trim();
      let hit = false;
      for (const r of topLevelRules(css)) {
        if (r.selector !== wanted) continue;
        const re = new RegExp(`(^|[;\\s])(${prop.replace(/[-]/g, '\\-')}\\s*:\\s*)([^;}]+)`, 'g');
        let m;
        while ((m = re.exec(r.body))) {
          const scaled = scaleLengths(m[3], role);
          if (scaled !== m[3]) {
            edits.push({ at: r.start + m.index + m[1].length + m[2].length, len: m[3].length, text: scaled });
            stats[role]++;
          }
          hit = true;
        }
      }
      if (!hit) report.push(`  ⚠ ${role}: « ${wanted} » { ${prop} } introuvable`);
    }
  }
  // dédoublonne (même position) puis applique de la fin vers le début
  const seen = new Set();
  const uniq = edits.filter((e) => (seen.has(e.at) ? false : (seen.add(e.at), true))).sort((a, b) => b.at - a.at);
  for (const e of uniq) css = css.slice(0, e.at) + e.text + css.slice(e.at + e.len);
  return css;
}

/** Réécrit un bloc <style> complet. */
function tokeniseStyleBlock(css, map, stats, report) {
  css = tokeniseRootVars(css, map.vars, stats);
  css = tokeniseLiterals(css, map.literals, stats);
  css = tokeniseRgba(css, map.rgba, stats);
  css = tokeniseFontSize(css, stats);
  css = tokeniseLineHeight(css, stats);
  css = tokeniseFontFamily(css, stats);
  css = tokeniseSpacing(css, map, stats, report);
  return css;
}

/** Attributs de présentation SVG (fill / stroke / stop-color = "#hex") : var() y est valide dans les navigateurs modernes. */
function tokeniseSvgAttrs(html, literals, stats) {
  if (!literals) return html;
  return html.replace(/(\b(?:fill|stroke|stop-color)=")(#[0-9a-fA-F]{6}|#[0-9a-fA-F]{3})(")/g, (m, a, hex, b) => {
    const tok = literals[hex.toLowerCase()];
    if (!tok) return m;
    stats.lit++;
    return `${a}var(--cv-${tok},${hex})${b}`;
  });
}

/** Réécrit un fragment HTML : blocs <style> (complet) + attributs style="…" (taille, interligne, couleurs) + attributs SVG. */
function tokeniseHtml(html, map, stats, report) {
  html = html.replace(/(<style[^>]*>)([\s\S]*?)(<\/style>)/gi, (m, a, css, b) => a + tokeniseStyleBlock(css, map, stats, report) + b);
  html = html.replace(/(\sstyle\s*=\s*")([^"]*)(")/gi, (m, a, v, b) => {
    let s = tokeniseFontSize(v, stats);
    s = tokeniseLineHeight(s, stats);
    s = tokeniseLiterals(s, map.literals, stats);
    s = tokeniseRgba(s, map.rgba, stats);
    return a + s + b;
  });
  return tokeniseSvgAttrs(html, map.literals, stats);
}

/* ─────────────────────────────────── main ─────────────────────────────────── */
let problems = 0;
for (const key of Object.keys(MAPS)) {
  if (key.startsWith('_')) continue;
  if (ONLY.length && !ONLY.includes(key)) continue;
  const file = path.join(TEMPLATES_DIR, `${key}.php`);
  if (!fs.existsSync(file)) {
    console.log(`✗ ${key} : fichier introuvable`);
    problems++;
    continue;
  }
  const mapErrors = validateMap(key, MAPS[key]);
  if (mapErrors.length) {
    console.log(`✗ ${key} : carte invalide`);
    mapErrors.forEach((e) => console.log(e));
    problems += mapErrors.length;
    continue;
  }
  const src = fs.readFileSync(file, 'utf8');
  const stats = { fs: 0, lh: 0, ff: 0, vars: 0, lit: 0, rgba: 0, gm: 0, gs: 0, gp: 0 };
  const report = [];
  const out = splitPhp(src).map((seg) => (seg.php ? seg.text : tokeniseHtml(seg.text, MAPS[key], stats, report))).join('');
  const changed = out !== src;
  if (!CHECK && changed) fs.writeFileSync(file, out);
  console.log(`${changed ? '✎' : '='} ${key.padEnd(12)} ` + Object.entries(stats).map(([k, v]) => `${k}:${v}`).join(' ') + (CHECK ? '  (vérification, rien écrit)' : ''));
  for (const r of report) console.log(r);
  problems += report.length;
}
process.exit(problems ? 1 : 0);
