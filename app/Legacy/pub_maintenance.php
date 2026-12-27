<?php
/** Page montrée aux visiteurs et aux utilisateurs pendant la maintenance (MaintenanceMode, réponse 503). */
$msgOnglet = 'Maintenance';
$msgTitre = 'Nous revenons dans quelques minutes';
$msgTextes = ['Le site est en maintenance. Vos portfolios, CV et lettres sont conservés.', 'Un paiement déjà effectué est bien pris en compte.'];
$waMaint = \App\Support\Ui\Plateforme::whatsapp();
$mailMaint = \App\Support\Ui\Plateforme::email();
$msgBoutons = array_values(array_filter([$waMaint ? [$waMaint, 'Nous écrire sur WhatsApp'] : null, $mailMaint ? ['mailto:' . $mailMaint, 'Nous écrire par e-mail'] : null]));
$msgPied = '<p class="r" role="status">Cette page se rouvre toute seule dès que le site est de retour.</p>'
    . "<script>setInterval(function(){fetch(location.href,{method:'HEAD',cache:'no-store',credentials:'same-origin'}).then(function(r){if(r.status!==503)location.reload()}).catch(function(){})},20000);</script>";
require app_path('Legacy/pub__message.php');
