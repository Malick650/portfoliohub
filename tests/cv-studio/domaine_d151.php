<?php

/** D-151 : une clé se reconnaît à son début et sa fin ; l'ancienne adresse du site n'envoie plus de notifications. */
group('Clés lisibles, ancienne adresse sans notifications (D-151)', function () use ($root) {
    $h = (string) file_get_contents("$root/public/.htaccess");
    ok((bool) preg_match('/RewriteCond %\{HTTP_HOST\} \(\^\|\\\\\.\)alwaysdata\\\\\.net\$ \[NC\]\s+RewriteRule \^sw\\\\\.js\$ sw-ancien\.js \[L\]/', $h), 'sw.js remplacé sur l’ancien domaine seulement');
    $s = (string) file_get_contents("$root/public/sw-ancien.js");
    ok(str_contains($s, 'unsubscribe()') && str_contains($s, 'registration.unregister()') && ! str_contains($s, 'showNotification'), 'ancien appareil : désinscrit, programme retiré, aucune notification');
    $a = (string) file_get_contents("$root/app/Legacy/admin_api.php");
    ok(str_contains($a, "cle(k.masked, k.hint)") && str_contains($a, 'class="ak-chiffres"') && ! str_contains($a, 'ak-court'), 'page API : nom entier, début et fin de la clé');
});
