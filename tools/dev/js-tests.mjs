// Lance tous les tests JavaScript (jsdom) de tests/cv-studio/js et affiche un résumé court.
// Usage : npm run test:js            (tous les fichiers)
//         npm run test:js -- situation (seulement les fichiers dont le nom contient « situation »)
// Prérequis : npm install (jsdom est une dépendance de développement du projet).
import { readdirSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const dir = join(root, 'tests', 'cv-studio', 'js');
const filter = (process.argv[2] || '').toLowerCase();
const files = readdirSync(dir).filter(f => f.endsWith('.test.cjs') && f.toLowerCase().includes(filter)).sort();
const verbose = process.env.VERBOSE === '1';

let failedFiles = 0;
for (const f of files) {
  const r = spawnSync(process.execPath, [join(dir, f)], { cwd: root, encoding: 'utf8' });
  const out = (r.stdout || '') + (r.stderr || '');
  const ok = r.status === 0;
  if (!ok) failedFiles++;
  const summary = (out.match(/\d+ réussis, \d+ échoués/g) || []).pop() || (ok ? 'réussi' : 'arrêt sur erreur');
  console.log(`${ok ? '✔' : '✘'} ${f} — ${summary}`);
  if (!ok || verbose) {
    // Seulement les lignes utiles : échecs et erreur éventuelle (économise la lecture).
    out.split('\n').filter(l => /✘|Error|at .*\.cjs:\d+/.test(l)).slice(0, 25).forEach(l => console.log('    ' + l.trim()));
  }
}
console.log(`\nRÉSULTAT JS : ${files.length - failedFiles} fichier(s) réussi(s), ${failedFiles} en échec, sur ${files.length}`);
process.exit(failedFiles ? 1 : 0);
