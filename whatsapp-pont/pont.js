// Pont WhatsApp par code QR du détecteur d'opportunités (spécification § 12.3, D-046, correction du 19/12/2026).
//
// Ce que fait le pont, et rien d'autre :
//  - relie UN numéro dédié de l'administrateur par code QR (WhatsApp → Appareils connectés) ;
//  - transmet au site les messages PRIVÉS reçus (texte, image, PDF) : jamais les groupes, les statuts ni les chaînes ;
//  - n'envoie JAMAIS aucun message, aucun accusé de lecture, aucune présence (R6, R9) ;
//  - chaque appel au site est signé (HMAC-SHA256 du corps avec le secret du pont réglé dans l'administration).
// Le site filtre ensuite les expéditeurs autorisés (numéros hachés) et traite les offres dans sa file d'attente.
//
// Attention : la liaison par code QR repose sur une bibliothèque non officielle (Baileys). WhatsApp peut bloquer un numéro
// utilisé ainsi : n'utiliser qu'un numéro dédié, jamais un numéro personnel. La passerelle officielle WhatsApp Cloud n'a pas ce risque.

import makeWASocket, { useMultiFileAuthState, DisconnectReason, downloadMediaMessage, fetchLatestBaileysVersion } from '@whiskeysockets/baileys';
import QRCode from 'qrcode';
import pino from 'pino';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ICI = path.dirname(fileURLToPath(import.meta.url));
const SITE = (process.env.PONT_SITE || 'http://127.0.0.1').replace(/\/+$/, '');
const SECRET = process.env.PONT_SECRET || '';
const SESSION = process.env.PONT_SESSION || path.join(ICI, 'session');   // identifiants de liaison : dossier privé, jamais publié
const MAX_OCTETS = 10 * 1024 * 1024;
const TYPES_DOC = ['application/pdf'];

if (SECRET.length < 16) {
  console.error('PONT_SECRET manquant ou trop court (16 caractères au moins, le même que « Secret du pont » dans l’administration).');
  process.exit(1);
}

const journal = pino({ level: process.env.PONT_JOURNAL || 'warn' });
let sock = null;
let etat = 'deconnecte';

async function envoyer(chemin, donnees) {
  const corps = JSON.stringify(donnees);
  const signature = crypto.createHmac('sha256', SECRET).update(corps).digest('hex');
  try {
    const r = await fetch(SITE + chemin, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Pont-Signature': signature },
      body: corps,
      signal: AbortSignal.timeout(30000),
    });
    if (r.status === 403) console.error('Le site refuse le pont (403) : vérifier PONT_SECRET et le réglage « whatsapp_pont_ips ».');
    return await r.json().catch(() => ({}));
  } catch (e) {
    console.error('Site injoignable :', e.message);
    return {};
  }
}

async function signaler(nouvelEtat, extra = {}) {
  etat = nouvelEtat;
  const rep = await envoyer('/interne/whatsapp/etat', { etat: nouvelEtat, ...extra });
  if (rep && rep.commande === 'deconnecter' && sock) {
    console.log('Déconnexion demandée depuis l’administration.');
    try { await sock.logout(); } catch { /* déjà fermé */ }
  }
}

// battement toutes les 60 s : le site sait que le pont vit, et peut lui demander de se déconnecter
setInterval(() => { signaler(etat); }, 60000);

function texteDe(m) {
  const c = m.message || {};
  return c.conversation || c.extendedTextMessage?.text || '';
}

async function transmettre(m) {
  const jid = m.key?.remoteJid || '';
  // messages privés seulement : ni groupes (@g.us), ni statuts, ni chaînes (@newsletter), ni ses propres messages
  if (m.key?.fromMe || !jid.endsWith('@s.whatsapp.net')) return;
  const c = m.message || {};
  const image = c.imageMessage;
  const doc = c.documentMessage || c.documentWithCaptionMessage?.message?.documentMessage;
  const donnees = {
    wa_id: 'qr:' + m.key.id,
    de: '+' + jid.split('@')[0].split(':')[0],
    type: image ? 'image' : (doc ? 'document' : 'texte'),
    texte: texteDe(m),
    legende: image?.caption || doc?.caption || '',
    mime: image?.mimetype || doc?.mimetype || '',
  };
  if (donnees.type === 'texte' && !donnees.texte) return;
  const taille = Number(image?.fileLength || doc?.fileLength || 0);
  if ((image || (doc && TYPES_DOC.includes(doc.mimetype))) && taille <= MAX_OCTETS) {
    try {
      const binaire = await downloadMediaMessage(m, 'buffer', {}, { logger: journal, reuploadRequest: sock.updateMediaMessage });
      if (binaire.length <= MAX_OCTETS) donnees.media_base64 = binaire.toString('base64');
    } catch (e) {
      console.error('Média illisible :', e.message);
    }
  }
  const rep = await envoyer('/interne/whatsapp/message', donnees);
  if (!rep.ok && rep.statut !== 'deja_recu' && rep.statut !== 'ignore') console.error('Message non accepté par le site :', rep.statut || 'erreur');
}

async function demarrer() {
  fs.mkdirSync(SESSION, { recursive: true, mode: 0o700 });
  const { state, saveCreds } = await useMultiFileAuthState(SESSION);
  const { version } = await fetchLatestBaileysVersion();
  sock = makeWASocket({
    version, auth: state, logger: journal, printQRInTerminal: false,
    markOnlineOnConnect: false, syncFullHistory: false, browser: ['PortfolioHub', 'Pont', '1.0'],
    shouldIgnoreJid: (jid) => !jid.endsWith('@s.whatsapp.net'),
  });
  sock.ev.on('creds.update', saveCreds);
  sock.ev.on('connection.update', async (u) => {
    if (u.qr) {
      const image = await QRCode.toDataURL(u.qr, { width: 300, margin: 1 });
      await signaler('qr', { qr_image: image, expire_dans: 20 });
    }
    if (u.connection === 'open') {
      await signaler('connecte', { numero: '+' + String(sock.user?.id || '').split('@')[0].split(':')[0] });
      console.log('Numéro relié : le pont transmet les messages reçus.');
    }
    if (u.connection === 'close') {
      const code = u.lastDisconnect?.error?.output?.statusCode;
      if (code === DisconnectReason.loggedOut) {
        await signaler('deconnecte');
        fs.rmSync(SESSION, { recursive: true, force: true });   // liaison supprimée : un nouveau code QR sera proposé
        setTimeout(demarrer, 5000);
      } else if (code === DisconnectReason.forbidden || code === 403) {
        await signaler('bloque', { erreur: 'WhatsApp a refusé ce numéro (blocage possible).' });
      } else {
        await signaler('reconnexion');
        setTimeout(demarrer, 5000);
      }
    }
  });
  sock.ev.on('messages.upsert', async ({ messages, type }) => {
    if (type !== 'notify') return;   // seulement les nouveaux messages, jamais l'historique
    for (const m of messages) await transmettre(m);
  });
}

demarrer().catch((e) => { console.error(e); process.exit(1); });
