<?php

/** Limites de recherche par formule d'abonnement, et apprentissage par pays, métier et réseau (D-085). */

use App\Models\User;
use App\Services\Billing\QuotaRecherche;
use App\Services\Opportunites\Apprentissage\Apprentissage;
use App\Services\Opportunites\Clients\SerpApiClient;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Requete;
use App\Services\Opportunites\Orchestration\Planificateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

group('Détecteur — limites par abonnement et apprentissage (D-085)', function () {
    foreach ([1, 2] as $_) {
        (require database_path('migrations/2026_12_26_000005_apprentissage_par_pays.php'))->up();   // deux fois : idempotente
    }
    // colonnes nécessaires, quel que soit l'ordre des autres groupes
    if (! Schema::hasTable('abonnements')) {
        Schema::create('abonnements', function ($t) { $t->increments('id'); $t->string('nom'); $t->decimal('prix', 10, 2)->default(0); });
    }
    foreach (['devise' => 'string', 'duree_jours' => 'integer', 'nombre_portfolios_max' => 'integer', 'lettres_max' => 'integer', 'lettres_ia_mois' => 'integer', 'traductions_mois' => 'integer', 'appels_jour' => 'integer', 'appels_mois' => 'integer',
        'prix_traduction' => 'integer', 'ia_active' => 'boolean', 'offres_temps_reel' => 'boolean', 'offres_alertes' => 'boolean'] as $c => $type) {
        if (! Schema::hasColumn('abonnements', $c)) {
            Schema::table('abonnements', fn ($t) => $t->{$type}($c)->nullable());
        }
    }
    foreach (['plan' => 'integer', 'plan_end_date' => 'dateTime'] as $c => $type) {
        if (! Schema::hasColumn('users', $c)) {
            Schema::table('users', fn ($t) => $t->{$type}($c)->nullable());
        }
    }
    if (! Schema::hasTable('usage_plan')) {
        Schema::create('usage_plan', function ($t) { $t->increments('id'); $t->integer('user_id'); $t->string('droit', 30); $t->string('periode', 7); $t->integer('n')->default(0); $t->unique(['user_id', 'droit', 'periode']); });
    }
    foreach (['chasses', 'chasse_offres', 'usage_utilisateur_jour', 'usage_plan', 'cache_requetes', 'api_usage_cles_jour', 'api_keys', 'stats_chercheurs', 'formules_stats'] as $t) {
        DB::table($t)->delete();
    }
    Reglages::forcer([]);
    oppFake(['serpapi.com/account.json*' => Http::response(['total_searches_left' => 5000]), 'serpapi.com/search*' => Http::response(['organic_results' => []])]);
    \App\Services\ApiKeyStore::add('serpapi', 'Clé', str_repeat('q', 40) . 'QQQQ', 1000, 200);
    $plan = (int) DB::table('abonnements')->insertGetId(['nom' => 'Essai quota', 'prix' => 1000, 'offres_temps_reel' => 1, 'appels_jour' => 3, 'appels_mois' => 5]);
    DB::table('users')->where('id', 501)->delete();
    DB::table('users')->insert(['id' => 501, 'is_guest' => 0, 'plan' => $plan, 'plan_end_date' => now()->addMonth()]);
    if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'plan_sceau')) {
        \App\Services\Payment\IntegritePaiements::scellerFormule(501);
    }
    $chasse = (int) DB::table('chasses')->insertGetId(['ulid' => (string) \Illuminate\Support\Str::ulid(), 'cle' => sha1('q'), 'pays' => 'BJ', 'service' => 'emploi', 'statut' => 'en_cours', 'budget_serp' => 100, 'created_at' => now()]);
    $n = 0;
    $lancer = function (int $fois) use ($chasse, &$n) {
        $faits = 0;
        for ($i = 0; $i < $fois; $i++) {
            $faits += SerpApiClient::chercher(Requete::google('facebook', 'essai ' . (++$n), new Contexte('BJ', 'emploi', 'x')), $chasse, 501)['erreur'] === '' ? 1 : 0;
        }

        return $faits;
    };
    eq(QuotaRecherche::limites(User::find(501)), ['jour' => 3, 'mois' => 5], 'limites du compte = valeurs réglées par l\'administrateur');
    eq($lancer(10), 3, '10 recherches demandées, limite 3 par jour : 3 envoyées, 7 refusées');
    eq(count(Http::recorded(fn ($r) => str_contains($r->url(), 'search.json'))), 3, 'aucun appel payant n\'est parti au-delà de la limite');
    eq(QuotaRecherche::etat(User::find(501))['motif'], 'jour', 'la page annonce la limite du jour');
    DB::table('abonnements')->where('id', $plan)->update(['appels_jour' => 4]);
    eq($lancer(5), 1, 'limite relevée de 3 à 4 par l\'administrateur : une seule recherche de plus, aussitôt');
    DB::table('usage_utilisateur_jour')->where('user_id', 501)->update(['jour' => date('Y-m-d', strtotime('-1 day')), 'serp' => 4]);
    if (date('j') !== '1') {
        eq($lancer(5), 1, 'lendemain : la limite du mois (5) arrête après 1 recherche');
        eq(QuotaRecherche::etat(User::find(501))['motif'], 'mois', 'la page annonce la limite du mois');
    }
    DB::table('usage_plan')->delete();
    DB::table('usage_utilisateur_jour')->delete();
    DB::table('abonnements')->where('id', $plan)->update(['offres_temps_reel' => 0]);
    eq($lancer(3), 0, 'recherche en direct retirée de la formule : plus aucun appel');

    // ── apprentissage par pays ──
    \App\Services\Opportunites\Chercheurs\Formules::semer();
    DB::table('formules')->update(['succes' => 0, 'echecs' => 0, 'utilisations' => 0, 'rendement' => 0, 'actif' => 1, 'offres_par_appel' => 1]);
    $id = fn (string $ch, string $code) => (int) DB::table('formules')->where(['chercheur' => $ch, 'service' => 'emploi', 'code' => $code])->value('id');
    $f1 = $id('facebook', 'F1');
    $l1 = $id('linkedin', 'L1');
    for ($i = 0; $i < 12; $i++) {
        Apprentissage::apresAppel($f1, 'facebook', 'DE', 'emploi', 10, 0, 0);
        Apprentissage::apresAppel($f1, 'facebook', 'TG', 'emploi', 10, 6, 3, 5, 'finance');
        Apprentissage::apresAppel($l1, 'linkedin', 'DE', 'emploi', 10, 6, 3, 5);
    }
    ok((int) DB::table('formules')->where('id', $f1)->value('actif') === 1, 'échec dans un seul pays : la formule reste active ailleurs');
    ok(! isset(Planificateur::unites(new Contexte('DE', 'emploi', 'comptable'))[(string) $f1]), 'Allemagne : Facebook F1 sans résultat, mis de côté');
    $tg = Planificateur::unites(new Contexte('TG', 'emploi', 'comptable', famille: 'finance'));
    $de = Planificateur::unites(new Contexte('DE', 'emploi', 'comptable'));
    ok($tg[(string) $f1]['a'] > 20 && $tg[(string) $f1]['b'] < 12, 'Togo : Facebook F1 garde son bon score (réussites ' . round($tg[(string) $f1]['a'], 1) . ')');
    ok($de[(string) $l1]['a'] > $tg[(string) $l1]['a'] + 5, 'LinkedIn réussit en Allemagne : simple indice au Togo');
    $sans = Planificateur::unites(new Contexte('TG', 'emploi', 'infirmier', famille: 'sante'));
    ok($tg[(string) $f1]['a'] > $sans[(string) $f1]['a'], 'même pays : la formule compte plus pour la famille de métiers où elle a réussi');
    DB::table('formules_stats')->where(['formule_id' => $f1, 'pays' => 'DE'])->update(['maj_le' => now()->subDays(31)]);
    ok(isset(Planificateur::unites(new Contexte('DE', 'emploi', 'comptable'))[(string) $f1]), 'après 30 jours, la formule est réessayée');
    $vus = [];
    for ($i = 0; $i < 12; $i++) {
        foreach (Planificateur::repartir(new Contexte('SN', 'emploi', 'comptable'), 5)['plan'] as $ch => $ids) {
            $vus[$ch] = true;
            Apprentissage::apresAppel($ids[0], $ch, 'SN', 'emploi', 5, 1, 0, 1);   // chaque essai est retenu, comme dans une vraie chasse
        }
    }
    ok(count(array_intersect(['linkedin', 'telegram', 'x', 'instagram', 'tiktok'], array_keys($vus))) === 5, 'chaque réseau a sa chance dans un pays où il n\'a pas encore été essayé : ' . implode(', ', array_keys($vus)));

    // ── ce que les gens font des offres ──
    $offre = (int) DB::table('job_offers')->insertGetId(['titre' => 'Comptable', 'statut' => 'actif', 'pays' => 'TG', 'empreinte' => sha1('retour'), 'created_at' => now(), 'updated_at' => now()]);
    $ct = (int) DB::table('chasses')->insertGetId(['ulid' => (string) \Illuminate\Support\Str::ulid(), 'cle' => sha1('r'), 'pays' => 'TG', 'service' => 'emploi', 'statut' => 'terminee', 'created_at' => now()]);
    DB::table('chasse_offres')->insert(['chasse_id' => $ct, 'offre_id' => $offre, 'chercheur' => 'facebook', 'nouvelle' => 1, 'formule_id' => $f1, 'created_at' => now()]);
    $s = fn (string $c) => (float) DB::table('formules_stats')->where(['formule_id' => $f1, 'pays' => 'TG', 'famille' => ''])->value($c);
    [$a, $b] = [$s('succes'), $s('echecs')];
    foreach (['sauvegarde', 'signale'] as $x) {
        \Illuminate\Support\Facades\Cache::forget("retour:501:$offre:$x");
    }
    Apprentissage::retour(501, $offre, 'sauvegarde');
    Apprentissage::retour(501, $offre, 'sauvegarde');
    ok(abs($s('succes') - $a - 0.7) < 0.01, 'offre gardée : la formule qui l\'a trouvée gagne, une seule fois par personne');
    Apprentissage::retour(501, $offre, 'signale');
    ok($s('echecs') > $b + 1, 'offre signalée : la formule perd');
    ok(\App\Services\Opportunites\Classement\Intitules::famille('Comptable') === 'finance', 'le métier cherché donne sa famille (comptable → finance)');
    DB::table('abonnements')->where('id', $plan)->delete();
    DB::table('job_offers')->where('id', $offre)->delete();
});
