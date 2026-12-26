<?php
/** Page introuvable (réponse 404, bootstrap/app.php). Une adresse inconnue n'a pas de session : « Mon espace » mène au tableau de bord, ou à la connexion. */
$msgOnglet = 'Page introuvable';
$msgTitre = 'Cette page n\'existe pas';
$msgTextes = ['L\'adresse est peut-être incomplète, ou la page a été retirée par la personne qui l\'avait partagée.'];
$msgBoutons = [['/', 'Page d\'accueil'], ['/utilisateur/dashboard', 'Mon espace']];
$msgPiedDePage = true;   // pied de page commun : pub__footer_public.php
require app_path('Legacy/pub__message.php');
