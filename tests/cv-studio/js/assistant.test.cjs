/* Bulle d'aide : assistant (D-162). */
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom');
let ok = 0, ko = 0; const t = (n, c) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + n); };
const w = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const win = new JSDOM('<!doctype html><head><meta name="csrf-token" content="x"></head><body><a href="http://localhost/utilisateur/support">S</a><button data-assistant id="menu">Q</button></body>', { runScripts: 'outside-only', url: 'http://localhost/utilisateur/cv', pretendToBeVisual: true }).window, d = win.document;
  const envois = [];
  win.fetch = (u, o) => { u = String(u); if (o && o.method === 'POST') envois.push([u, JSON.parse(o.body)]);
    const r = /count/.test(u) ? { success: true, support: 0 } : (o && o.method === 'POST') ? { success: true, texte: '<img src=x> Touchez « Traduire »', liens: [['Mes CV', '/utilisateur/cv'], ['Piège', 'https://pub.test']] } : { success: true, propositions: ['Mon CV dépasse une page.'] };
    return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve(r) }); };
  win.eval(fs.readFileSync(path.join(__dirname, '../../../public/js/ph-chat.js'), 'utf8'));
  await w(60);
  d.querySelector('.ph-chat-btn').click(); await w(20);
  t('une seule icône, celle du support, qui ouvre le support', d.querySelectorAll('.ph-chat-btn').length === 1 && !!d.querySelector('iframe[name=ph-chat]') && !d.querySelector('.ph-as-fil'));
  d.querySelector('.ph-chat-x').click();
  d.getElementById('menu').click(); await w(20);
  t('« Assistant » du menu Aide ouvre l’assistant avec des questions proposées', d.querySelectorAll('.ph-as-idees button').length === 1 && !d.querySelector('iframe'));
  d.querySelector('.ph-as-idees button').click(); await w(30);
  const m = d.querySelectorAll('.ph-as-msg');
  t('question envoyée, réponse affichée comme du texte', envois.length === 1 && m.length === 3 && !d.querySelector('.ph-as-fil img'));
  t('liens : pages du site seulement', d.querySelectorAll('.ph-as-liens a').length === 1);
  d.querySelector('.ph-chat-x').click(); d.querySelector('.ph-chat-btn').click();
  t('puis l’icône : la discussion avec l’équipe', !!d.querySelector('iframe[name=ph-chat]'));
  d.querySelector('.ph-chat-x').click(); d.getElementById('menu').click(); await w(20);
  t('« Assistant » rouvert : conversation retrouvée', d.querySelectorAll('.ph-as-msg').length === 3);
  console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
