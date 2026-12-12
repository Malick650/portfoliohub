#!/usr/bin/env node
/**
 * CV STUDIO — génération des vignettes de modèles (public/img/cv-templates/<clé>.jpg)
 * ─────────────────────────────────────────────────────────────────────────────
 * Affiche chaque modèle avec un CV fictif complet (tools/cv-studio/demo-cv.json) et en prend une capture
 * au format A4. Ces images alimentent le panneau « Modèles » de l'éditeur.
 *
 * À relancer quand un modèle change d'apparence ou qu'un nouveau modèle est branché.
 *
 * Usage (l'application doit tourner et un compte utilisateur existe) :
 *   BASE_URL=http://127.0.0.1:8000 LOGIN_EMAIL=user@test.local LOGIN_PASSWORD='…' \
 *   CHROME_BIN=/chemin/vers/chrome  node tools/cv-studio/make-thumbnails.mjs
 *
 * Prérequis : « npm i puppeteer-core » et un navigateur Chrome/Chromium (CHROME_BIN).
 * Les captures sont réduites à ~300 px de large (JPEG, ≈ 20 Ko chacune).
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import puppeteer from 'puppeteer-core';

const HERE = path.dirname(fileURLToPath(import.meta.url));
const OUT = path.resolve(HERE, '../../public/img/cv-templates');
const BASE = process.env.BASE_URL || 'http://127.0.0.1:8000';
const demo = JSON.parse(fs.readFileSync(path.join(HERE, 'demo-cv.json'), 'utf8'));

const PAGE_W = 980;                 // largeur logique du modèle (identique à l'aperçu de l'éditeur)
const PAGE_H = Math.round(PAGE_W * 1.414);
const SCALE = 0.31;                 // 980 px → ≈ 300 px

/** Silhouette neutre (SVG) utilisée comme photo : aucune vraie photo dans les vignettes. */
const PHOTO = 'data:image/svg+xml,' + encodeURIComponent(
  '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 360"><rect width="300" height="360" fill="#cbd5e1"/><circle cx="150" cy="130" r="62" fill="#94a3b8"/><path d="M30 360c0-82 54-128 120-128s120 46 120 128z" fill="#94a3b8"/></svg>');

if (!process.env.CHROME_BIN || !process.env.LOGIN_EMAIL || !process.env.LOGIN_PASSWORD) {
  console.error('Variables requises : CHROME_BIN, LOGIN_EMAIL, LOGIN_PASSWORD (voir l’en-tête du fichier).');
  process.exit(2);
}

fs.mkdirSync(OUT, { recursive: true });
const browser = await puppeteer.launch({ executablePath: process.env.CHROME_BIN, args: ['--no-sandbox'], headless: 'shell' });
const page = await browser.newPage();
await page.goto(`${BASE}/login`, { waitUntil: 'networkidle0' });
await page.type('input[name=email]', process.env.LOGIN_EMAIL);
await page.type('input[name=password]', process.env.LOGIN_PASSWORD);
await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), page.click('button[type=submit]')]);
await page.goto(`${BASE}/utilisateur/cv`, { waitUntil: 'networkidle0' });

// Modèles disponibles : l'éditeur les expose dans CV_STUDIO_BOOT (id, clé de fichier).
await page.goto(`${BASE}/utilisateur/cv?nouveau=1`, { waitUntil: 'networkidle0' });
const templates = await page.evaluate(() => (window.CV_STUDIO_BOOT.templates || []).map((t) => ({ id: t.id, key: t.key })).filter((t) => t.key));

for (const t of templates) {
  const html = await page.evaluate(async (payload) => {
    const meta = document.querySelector('meta[name="csrf-token"]');
    const r = await fetch(window.CV_STUDIO_BOOT.urls.preview, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': meta ? meta.content : '', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify(payload),
    });
    return r.ok ? r.text() : '';
  }, { ...demo, template_id: t.id, photo_mode: 'new' });
  if (!html) { console.log(`✗ ${t.key} : rendu impossible`); continue; }

  const shot = await browser.newPage();
  await shot.setViewport({ width: PAGE_W, height: PAGE_H, deviceScaleFactor: SCALE });
  await shot.setRequestInterception(true);
  shot.on('request', (req) => (/^(data:|about:|blob:)/.test(req.url()) || req.url().startsWith(BASE) ? req.continue() : req.abort()));
  await shot.setContent(html.split('__CV_PHOTO__').join(PHOTO), { waitUntil: 'load' });
  await new Promise((r) => setTimeout(r, 400));
  const file = path.join(OUT, `${t.key}.jpg`);
  await shot.screenshot({ path: file, type: 'jpeg', quality: 82, clip: { x: 0, y: 0, width: PAGE_W, height: PAGE_H } });
  await shot.close();
  console.log(`✔ ${t.key}  (${(fs.statSync(file).size / 1024).toFixed(0)} Ko)`);
}
await browser.close();
