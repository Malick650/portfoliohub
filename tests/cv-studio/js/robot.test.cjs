/* Case « Je ne suis pas un robot » : relève par la case du site à la moindre panne de Cloudflare (D-110). */
const fs = require('fs'), path = require('path'), { JSDOM } = require('jsdom'), { webcrypto, createHash } = require('crypto');
const php = fs.readFileSync(path.join(__dirname, '../../../app/Support/VerificationRobot.php'), 'utf8');
const src = php.match(/SCRIPT = <<<'JS'\n([\s\S]*?)\nJS;/)[1];
let ok = 0, ko = 0; const t = (c, m) => { c ? ok++ : ko++; console.log((c ? '  ✔ ' : '  ✘ ') + m); };
const dors = ms => new Promise(o => setTimeout(o, ms));
function page({ secours = false } = {}) {
  const w = new JSDOM('<body></body>', { runScripts: 'dangerously', url: 'https://exemple.test/' }).window, d = w.document;
  Object.defineProperty(w, 'crypto', { value: webcrypto }); w.TextEncoder = TextEncoder; w.DataView = DataView;
  const p = { w, d, envois: 0, minuteurs: [], retire: 0, script: null };
  const vrai = w.setTimeout.bind(w); w.setTimeout = (f, ms) => { if (ms >= 5000) { p.minuteurs.push([f, ms]); return -p.minuteurs.length; } return vrai(f, Math.min(ms || 0, 5)); };
  const annule = w.clearTimeout.bind(w); w.clearTimeout = i => { if (i < 0) p.minuteurs[-i - 1] = null; else annule(i); };
  const aj = d.head.appendChild.bind(d.head); d.head.appendChild = s => { if (s.tagName === 'SCRIPT' && s.src) { p.script = s; return s; } return aj(s); };
  const f = d.createElement('form');
  f.innerHTML = `<div class="ph-robot" data-sitekey="k" data-action="a" data-defi="1-a-b" data-bits="8"${secours ? ' data-secours="1"' : ''}><div class="ph-robot-cf"></div><label class="ph-robot-site" hidden><input type="checkbox"><span class="ph-robot-txt"></span></label><input type="hidden" name="ph-robot-reponse" value=""><p class="ph-robot-msg" hidden></p></div><style></style>`;
  d.body.appendChild(f); const s = d.createElement('script'); s.textContent = src; f.appendChild(s);
  const b = d.createElement('button'); b.type = 'submit'; f.appendChild(b);
  f.addEventListener('submit', e => { e.preventDefault(); p.envois++; });
  p.site = f.querySelector('.ph-robot-site'); p.msg = f.querySelector('.ph-robot-msg'); p.rep = f.querySelector('input[type=hidden]'); p.coche = p.site.querySelector('input'); p.b = b;
  p.cf = () => { w.turnstile = { render: (e, o) => { p.o = o; return 'id'; }, remove: () => p.retire++ }; w.phRobotPret(); };
  return p;
}
const releve = p => !p.site.hidden && !p.d.querySelector('.ph-robot-cf');
(async () => {
  let p = page(); p.cf(); p.b.click();
  t(p.envois === 0 && !p.msg.hidden, 'envoi trop rapide : retenu, message affiché');
  p.o.callback('jeton');
  t(p.envois === 1 && p.msg.hidden && p.site.hidden, 'Cloudflare répond : l\'envoi part tout seul, une seule fois');
  p = page(); p.script.onerror(); t(releve(p), 'script de Cloudflare bloqué → case du site');
  p = page(); t(p.minuteurs[0][1] === 8000, 'chargement surveillé'); p.minuteurs[0][0](); t(releve(p), 'Cloudflare ne charge pas en 8 s → case du site');
  for (const e of ['error-callback', 'unsupported-callback', 'timeout-callback']) { p = page(); p.cf(); p.o[e]('600010'); await dors(20); t(releve(p) && p.retire === 1 && p.msg.hidden, e + ' → case du site, aucune erreur affichée'); }
  p = page(); p.cf(); p.minuteurs.filter(Boolean).pop()[0](); t(releve(p), 'vérification sans fin → case du site');
  p = page(); p.cf(); p.o['before-interactive-callback'](); t(!p.minuteurs.filter(Boolean).length, 'case Cloudflare à cocher : la personne a tout son temps');
  p = page({ secours: true }); t(releve(p) && !p.script, 'après un refus : case du site tout de suite, Cloudflare pas chargé');
  p.b.click(); t(p.envois === 0 && /Cochez la case/.test(p.msg.textContent), 'envoi sans cocher : on demande de cocher');
  p.coche.click(); for (let i = 0; i < 100 && !p.envois; i++) await dors(20);
  t(p.envois === 1 && p.site.classList.contains('ok'), 'case cochée : vérification puis envoi tout seul');
  t(createHash('sha256').update(p.rep.value).digest()[0] === 0, 'le calcul demandé est réellement fait');
  p = page(); p.cf(); let parti = null; p.w.HTMLFormElement.prototype.submit = function () { parti = this; };
  const a = p.d.createElement('a'); a.href = 'https://exemple.test/auth/google?inscription=1&plan=2'; p.d.body.appendChild(a); a.click();
  t(!parti && !p.msg.hidden, 'Google sans la case : rien ne part'); p.o.callback('jeton-g');
  t(parti && parti.method === 'post' && parti.action === a.href && parti.querySelector('[name=cf-turnstile-response]').value === 'jeton-g', 'case validée : Google s\'ouvre avec la réponse à contrôler, plan gardé');
  console.log(`\nRÉSULTAT : ${ok} réussis, ${ko} échoués`); process.exit(ko ? 1 : 0);
})();
