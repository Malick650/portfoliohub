// Site local (D-095) : le serveur PHP intégré ne traite qu'une page à la fois. Une recherche d'offres de 15 s bloquait donc tout le site.
// Ce petit répartiteur reçoit les pages et les confie au serveur PHP libre, comme l'hébergeur le fait en production.
// Usage : node repartiteur.mjs <adresse d'écoute> <port> <port1,port2,…>
import http from 'node:http';

const [, , hote, port, liste] = process.argv;
const serveurs = liste.split(',').map((p) => ({ port: +p, n: 0 }));
const agents = new http.Agent({ keepAlive: false });

http.createServer((q, r) => {
  // le travail de fond (recherche d'offres) n'occupe jamais les deux premiers serveurs : il reste toujours de la place pour les pages
  const lourd = /^\/interne\//.test(q.url);
  const choix = lourd && serveurs.length > 3 ? serveurs.slice(2) : serveurs;
  const s = choix.reduce((a, b) => (b.n < a.n ? b : a));
  s.n++;
  let rendu = false;
  const rendre = () => { if (!rendu) { rendu = true; s.n--; } };
  const p = http.request({ host: '127.0.0.1', port: s.port, method: q.method, path: q.url, agent: agents, headers: { ...q.headers, connection: 'close' } }, (x) => {
    r.writeHead(x.statusCode, x.rawHeaders.reduce((h, v, i, t) => { if (i % 2 === 0 && !/^connection$/i.test(v)) { h.push(v, t[i + 1]); } return h; }, []));
    x.pipe(r);
  });
  p.on('error', () => { rendre(); if (!r.headersSent) { r.writeHead(502, { 'Content-Type': 'text/plain; charset=utf-8' }); } r.end('Le site local redémarre, réessayez.'); });
  p.on('close', rendre);
  q.pipe(p);
}).listen(+port, hote, () => console.log(`Répartiteur : ${hote}:${port} vers ${serveurs.length} serveurs PHP`));
