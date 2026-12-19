# Pont WhatsApp par code QR (détecteur d'opportunités)

Petit programme Node qui relie **un numéro dédié** de l'administrateur à la plateforme par code QR, puis transmet au site
les offres qu'on transfère à ce numéro (texte, images, PDF). Il **n'envoie jamais rien** : aucune réponse, aucun accusé de lecture,
aucun groupe lu (spécification § 12.3, décisions D-046 et D-047).

> ⚠️ La liaison par code QR utilise une bibliothèque non officielle (Baileys). WhatsApp peut bloquer un numéro utilisé ainsi :
> prendre un numéro **dédié**, jamais un numéro personnel. Sans ce risque : la passerelle officielle **WhatsApp Cloud**
> (onglet « Détecteur » → WhatsApp → API officielle).

## Mise en place (alwaysdata ou tout serveur avec Node 20 ou plus)

1. Dans l'administration (`/admin/offres-emploi` → Détecteur → Tableau de bord → WhatsApp) : choisir « code QR »,
   enregistrer un **Secret du pont** (16 caractères au moins), puis autoriser les numéros qui transféreront des offres.
2. Déposer ce dossier `whatsapp-pont/` sur le serveur, puis dans ce dossier : `npm install --omit=dev`.
3. Lancer le pont comme **service permanent** (alwaysdata : Avancé → Services → commande ci-dessous, dossier = `whatsapp-pont`) :

   ```
   PONT_SITE=https://votre-site PONT_SECRET=le-même-secret node pont.js
   ```

4. Dans l'administration, le **code QR** s'affiche : sur le téléphone du numéro dédié, WhatsApp → Appareils connectés →
   Connecter un appareil, puis scanner. L'état passe à « Connecté ».

## Variables

| Variable | Rôle |
|---|---|
| `PONT_SITE` | adresse du site (par défaut `http://127.0.0.1`) |
| `PONT_SECRET` | secret du pont, identique à celui de l'administration (signature HMAC de chaque appel) |
| `PONT_SESSION` | dossier privé des identifiants de liaison (par défaut `session/`, jamais publié) |
| `PONT_JOURNAL` | niveau du journal (`warn` par défaut) |

Le site n'accepte le pont que depuis `127.0.0.1`. Si l'hébergeur fait passer les appels par une autre adresse, l'ajouter dans
le réglage **whatsapp_pont_ips** (Détecteur → Réglages). Les messages refusés (403) sont signalés dans le journal du pont.

**Déconnecter** : bouton « Déconnecter » de l'administration (le pont ferme la session à son battement suivant, en moins d'une minute),
ou depuis le téléphone (Appareils connectés).
