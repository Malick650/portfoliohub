# Tests d'interface (JavaScript réel, sans navigateur)

`ui.js` charge les pages d'administration et de statistiques dans jsdom (DOM + JavaScript de la page), effectue les actions
(ajout, modification, suppression, activation, changement de période…) et vérifie que **la page n'est jamais rechargée**
(aucune navigation) tout en mettant à jour la liste, les compteurs et les données JavaScript.

Usage (serveur de test lancé sur BASE, cookies de session fournis) :
    npm install jsdom@24 && BASE=http://127.0.0.1:8000 COOKIE="laravel_session=…; XSRF-TOKEN=…" USER_COOKIE="…" node ui.js
