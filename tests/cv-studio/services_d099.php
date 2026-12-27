<?php

/** Carnet des services extérieurs (D-099). */
group('Services extérieurs — carnet de l’administration (D-099)', function () {
    $S = \App\Support\Ui\ServicesExterieurs::class;
    $schema = \Illuminate\Support\Facades\Schema::getFacadeRoot();
    $creee = ! $schema->hasTable('settings');
    if ($creee) {
        $schema->create('settings', function ($t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value')->nullable();
            $t->timestamps();
        });
    }
    $avant = \Illuminate\Support\Facades\Cache::get('ph.settings');
    \Illuminate\Support\Facades\Cache::forget('ph.settings');
    try {
        ok(count($S::fiches()) === count($S::LISTE) && $S::fiches()['google']['lien'] === $S::LISTE['google']['console'], 'chaque service a sa fiche et son adresse');
        eq($S::enregistrer(['service' => 'google', 'compte' => 'equipe@exemple.test', 'lien' => 'https://console.cloud.google.com/', 'renouvellement' => '2027-02-01', 'notes' => "Projet <b>JobEspace</b>\nValidation en deux étapes"]), '', 'fiche enregistrée');
        eq($S::enregistrer(['service' => 'domaine', 'compte' => 'client LWS', 'lien' => '']), '', 'deuxième fiche enregistrée');
        $f = $S::fiches();
        eq([$f['google']['compte'], $f['google']['notes'], $f['domaine']['compte'], $f['domaine']['lien']], ['equipe@exemple.test', "Projet JobEspace\nValidation en deux étapes", 'client LWS', 'https://panel.lws.fr'], 'relecture : rien de perdu, balises retirées, lien vide = lien habituel');
        foreach (['GOCSPX-abcdefgh', 'clé : sk-or-v1-123', 'mot de passe : azerty', 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6'] as $x) {
            ok($S::enregistrer(['service' => 'google', 'notes' => $x]) !== '', 'refusé, ressemble à un secret : ' . mb_substr($x, 0, 12) . '…');
        }
        foreach (['Changer le mot de passe tous les ans', 'https://console.cloud.google.com/auth/clients/711787232060-abcdefghijklmnop123456', 'Client no 1793573761709262'] as $x) {
            ok(! $S::ressembleAUnSecret($x), 'accepté : ' . mb_substr($x, 0, 36));
        }
        ok($S::enregistrer(['service' => 'google', 'lien' => 'javascript:alert(1)']) !== '' && $S::enregistrer(['service' => 'google', 'lien' => 'http://exemple.test']) !== '', 'lien sans https refusé');
        ok($S::enregistrer(['service' => 'google', 'renouvellement' => '2027-02-31']) !== '' && $S::enregistrer(['service' => 'autre']) !== '' && $S::enregistrer(['service' => ['x']]) !== '', 'date impossible et service inconnu refusés');
        eq($S::fiches()['google']['compte'], 'equipe@exemple.test', 'un refus ne change pas la fiche');
        eq([$S::echeance(''), $S::echeance('2027-01-05', '2027-01-06')['jours'], $S::echeance('2027-01-07', '2027-01-06')['texte'], $S::echeance('2027-03-01', '2027-01-06')['texte']], [null, -1, 'À renouveler demain', 'Jusqu’au 01/03/2027'], 'dates à surveiller');
        config(['portfoliohub.oauth.google.client_id' => 'x', 'portfoliohub.oauth.google.client_secret' => 'VALEUR-SECRETE']);
        ok($S::etat('google')['ok'] === true && ! str_contains(json_encode(array_map($S::etat(...), array_combine(array_keys($S::LISTE), array_keys($S::LISTE)))), 'VALEUR'), 'état affiché sans jamais montrer une clé');
    } finally {
        $creee ? $schema->drop('settings') : \Illuminate\Support\Facades\DB::table('settings')->where('setting_key', 'services_exterieurs')->delete();
        $avant === null ? \Illuminate\Support\Facades\Cache::forget('ph.settings') : \Illuminate\Support\Facades\Cache::put('ph.settings', $avant, 60);
    }
    $src = file_get_contents(app_path('Legacy/admin_settings.php'));
    ok(str_contains($src, "'save_service' && \$isSuperAdmin"), 'enregistrement réservé au super administrateur');
});
