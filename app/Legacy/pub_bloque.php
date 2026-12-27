<?php
/**
 * Compte suspendu. Un compte bloqué est déconnecté AVANT d'arriver ici (EnsureAccountActive, LoginController) : la page ne dépend donc
 * d'aucune session (avant, elle renvoyait à l'accueil sans explication) et ne dit rien d'un compte précis.
 */
$msgOnglet = 'Compte suspendu';
$msgTitre = 'Votre compte est suspendu';
$msgTextes = ['Notre équipe a suspendu l\'accès à ce compte. Vos documents sont conservés.', 'Si vous pensez qu\'il s\'agit d\'une erreur, écrivez-nous : nous examinerons votre situation.'];
$wa = \App\Support\Ui\Plateforme::whatsapp();
$mail = \App\Support\Ui\Plateforme::email() ?? (string) config('mail.from.address');
$msgBoutons = array_values(array_filter([
    $wa ? [$wa, 'Nous écrire sur WhatsApp'] : null,
    filter_var($mail, FILTER_VALIDATE_EMAIL) ? ['mailto:' . $mail . '?subject=Compte%20suspendu', 'Écrire au support'] : null,
    ['/', 'Page d\'accueil'],
]));
require app_path('Legacy/pub__message.php');
