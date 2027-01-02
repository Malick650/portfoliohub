<?php

/** Historique retirable, réglages gardés (D-168), notifications par appareil (D-169), passerelle jamais prise pour un attaquant (D-170), phrases (D-171). */

use App\Services\Opportunites\Apprentissage\Historique;
use App\Services\Opportunites\Apprentissage\ProfilRecherche;
use App\Services\Opportunites\Recherche\Phrase;
use App\Services\PushService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tables nécessaires, seulement si elles manquent : ce fichier peut s'exécuter seul. */
$tables168 = static function () use ($root): void {
    foreach (['users' => static fn ($t) => [$t->id(), $t->boolean('is_guest')->default(0)],
        'settings' => static fn ($t) => [$t->string('setting_key')->primary(), $t->text('setting_value')->nullable()],
        'cv' => static fn ($t) => [$t->id(), $t->integer('user_id'), $t->string('titre_poste')->nullable(), $t->string('localisation')->nullable(), $t->text('competences')->nullable(), $t->timestamps()]] as $nom => $def) {
        if (! Schema::hasTable($nom)) {
            Schema::create($nom, function ($t) use ($def) { $def($t); });
        }
    }
    foreach (['journal_securite' => '2026_12_26_000002_journal_securite', 'adresses_bloquees' => '2026_12_27_000003_centre_de_commandement', 'recherches_historique' => '2026_12_15_000005_opportunites_profils'] as $nom => $m) {
        if (! Schema::hasTable($nom)) {
            (require $root . '/database/migrations/' . $m . '.php')->up();
        }
    }
    if (! Schema::hasColumn('profils_recherche', 'cv_empreinte')) {
        (require $root . '/database/migrations/2026_12_19_000003_opportunites_profil.php')->up();
    }
};

group('Recherches retirées une par une, réglages respectés (D-168)', function () use ($root, $tables168) {
    $tables168();
    $u = 9168;
    DB::table('users')->insertOrIgnore(['id' => $u, 'is_guest' => 0]);
    foreach (['recherches_historique', 'profils_recherche'] as $t) {
        DB::table($t)->where('user_id', $u)->delete();
    }
    $p = ProfilRecherche::charger($u);
    eq(ProfilRecherche::pourAffichage($p)['manque'], ['metiers', 'villes', 'competences'], 'profil vide : ce qui manque est dit');
    foreach ([['Soudeur', 'BJ', ''], ['Soudeur', 'TG', ''], ['Comptable', 'BJ', 'Cotonou']] as [$q, $pays, $v]) {
        Historique::enregistrer($u, $q, $pays, 'tout', $v);
    }
    ProfilRecherche::recherche($u, 'Soudeur');
    eq(Historique::retirer($u, 'soudeur', 'TG', 'tout', ''), 1, 'une recherche retirée : seulement celle-là');
    ok(isset(ProfilRecherche::charger($u)['poids']['metiers']['soudeur']) && count(Historique::recentes($u)) === 2, 'le même métier cherché ailleurs reste');
    Historique::retirer($u, 'Soudeur', 'BJ', 'tout', '');
    ok(! isset(ProfilRecherche::charger($u)['poids']['metiers']['soudeur']), 'dernière recherche de ce métier retirée : elle ne choisit plus les offres');
    eq([Historique::retirer($u + 1, 'Comptable', 'BJ', 'tout', 'Cotonou'), count(Historique::recentes($u))], [0, 1], 'jamais la recherche d\'un autre compte');

    // ce que la personne retire ne revient pas avec ses CV
    ProfilRecherche::modifier($u, ['competences' => ['Soudure', 'Lecture de plans', 'Meulage'], 'metiers' => ['Soudeur']]);
    ProfilRecherche::modifier($u, ['competences' => ['Soudure', 'Meulage']]);
    DB::table('cv')->insert(['user_id' => $u, 'titre_poste' => 'Soudeur', 'localisation' => 'Cotonou', 'competences' => json_encode(['Soudure', 'Lecture de plans', 'Tuyauterie'])]);
    $c = ProfilRecherche::charger($u)['poids']['competences'];
    ok(isset($c['tuyauterie'], $c['meulage']) && ! isset($c['lecture de plans']), 'nouveau CV : la nouvelle compétence entre, celle qui a été retirée reste dehors');
    $p = ProfilRecherche::modifier($u, ['competences' => ['Soudure', 'Lecture de plans']]);
    ok(isset($p['poids']['competences']['lecture de plans']), 'remise à la main : elle revient');
    DB::table('cv')->where('user_id', $u)->delete();
    $v = (string) file_get_contents($root . '/app/Legacy/user_offres_emploi.php');
    ok(str_contains($v, 'id="jsPrRech"') && str_contains($v, 'data-hx') && str_contains($v, 'setTimeout(inviter'), 'page : recherches visibles et retirables, fenêtre « complétez vos réglages »');
});

group('Toutes les compétences de tous les CV (D-168)', function () use ($tables168) {
    $tables168();
    $u = 9169;
    DB::table('users')->insertOrIgnore(['id' => $u, 'is_guest' => 0]);
    DB::table('cv')->insert([['user_id' => $u, 'titre_poste' => 'Comptable', 'competences' => json_encode(array_map(fn ($i) => 'Savoir ' . chr(64 + $i), range(1, 9)))],
        ['user_id' => $u, 'titre_poste' => 'Auditeur', 'competences' => json_encode(array_map(fn ($i) => 'Outil ' . chr(64 + $i), range(1, 9)))]]);
    $r = \App\Services\Jobs\JobSearchEngine::profile($u);
    eq([count($r['competences']), count($r['competences_toutes'])], [8, 18], 'huit pour lancer les recherches, toutes pour choisir les offres');
    DB::table('cv')->where('user_id', $u)->delete();
});

group('Notifications : chaque appareil vérifiable (D-169)', function () use ($root, $tables168) {
    $tables168();
    $u = new \App\Models\User();
    $u->id = 9168;
    ok(! PushService::essai($u, 'https://fcm.googleapis.com/fcm/send/inconnu') && ! PushService::essai($u, ''), 'essai refusé vers un appareil qui n\'est pas relié à ce compte');
    $c = (string) file_get_contents($root . '/public/js/ph-cloche.js');
    ok(str_contains($c, 'v.unsubscribe()') && str_contains($c, 'window.phNotifs'), 'ancien abonnement remplacé, état de l\'appareil lisible');
    ok(str_contains((string) file_get_contents($root . '/public/sw.js'), 'pushsubscriptionchange'), 'adresse renouvelée par le navigateur : enregistrée aussitôt');
    ok(str_contains((string) file_get_contents($root . '/app/Legacy/user_parametres.php'), 'id="npAppareil"'), 'paramètres : « Cet appareil » et bouton d\'essai');
});

group('Confirmation de paiement refusée : pas une attaque (D-170)', function () use ($tables168) {
    $tables168();
    DB::table('journal_securite')->where('ip', '203.0.113.77')->delete();
    DB::table('journal_securite')->insert(['type' => 'webhook_faux', 'gravite' => 3, 'ip' => '203.0.113.77', 'nb' => 500, 'chemin' => '/webhooks/x', 'created_at' => now(), 'updated_at' => now()]);
    $m = new ReflectionMethod(\App\Services\Commande\Garde::class, 'bloquer');
    ok(! in_array('203.0.113.77', $m->invoke(null), true), 'l\'adresse de la passerelle n\'est jamais bloquée automatiquement');
    eq(\App\Services\Commande\Securite::TYPES['webhook_faux'][1], 'autre', 'rangée hors des attaques');
    DB::table('journal_securite')->where('ip', '203.0.113.77')->delete();
});

group('Phrases de tous les jours et quartiers (D-171)', function () {
    $l = function (string $q) {
        $r = Phrase::lire($q, '', 'BJ', 'tout');

        return [$r['q'], $r['lieu'], $r['pays']];
    };
    foreach ([['quelque chose dans l\'informatique aux alentours de Godomey', 'informatique', 'Abomey-Calavi', 'BJ'], ['besoin d\'un emploi de secrétaire bilingue', 'secrétaire bilingue', '', 'BJ'],
        ['recrutement ONG Bénin', 'ONG', '', 'BJ'], ['j\'ai une licence en droit, que puis-je faire à Cotonou', 'droit', 'Cotonou', 'BJ'], ['i am looking for a nurse job in Lagos', 'nurse', 'Lagos', 'NG'],
        ['technicien froid et climatisation avec 2 ans d\'expérience', 'technicien froid et climatisation', '', 'BJ'], ['chauffeur à Akpakpa', 'chauffeur', 'Cotonou', 'BJ'],
        ['un travail bien payé à Cotonou', '', 'Cotonou', 'BJ'], ['looking for accountant', 'accountant', '', 'BJ'], ['je veux un job de nuit', 'travail de nuit', '', 'BJ']] as [$q, $m, $v, $p]) {
        eq($l($q), [$m, $v, $p], $q);
    }
    foreach (['chargé de recrutement', 'formation professionnelle', 'développeur junior', 'agent de nettoyage de nuit', 'vente à distance', 'SUNU Bénin', 'aide à domicile'] as $q) {
        eq($l($q)[0], $q, 'laissé tel quel : ' . $q);
    }
});

group('IA : rien n\'est traduit deux fois ; cache périmé retiré (D-172)', function () {
    $ai = new class extends \App\Services\Ai\AiTextService {
        public array $vus = [];
        public bool $panne = false;
        public function __construct() {}
        public function complete(string $system, string $user, int $maxTokens = 1500, float $temperature = 0.3, string $service = '', array $images = [], ?callable $valide = null): array
        {
            $this->vus[] = $t = json_decode($user, true);

            return $this->panne ? ['success' => false, 'status' => 502, 'error' => 'panne'] : ['success' => true, 'text' => json_encode(array_map(fn ($v) => 'EN ' . $v, $t))];
        }
    };
    $net = fn (string $k, string $v) => trim($v);
    $tr = fn (array $c, string $consigne = 'vers l\'anglais') => (new \App\Services\Ai\Traducteur($ai))->traduire($c, $consigne, $net);
    $u = new \App\Models\User();
    $u->id = 9170;
    auth()->setUser($u);
    $cv = ['titre' => 'Comptable', 'profil' => 'Rigoureux'];
    $tr($cv);
    $ai->panne = true;
    $r = $tr($cv);
    ok($r['success'] && $r['translations']['titre'] === 'EN Comptable' && count($ai->vus) === 1, 'même CV traduit de nouveau : aucune demande à l\'IA, même si elle est en panne');
    $ai->panne = false;
    $r = $tr(['profil' => 'Rigoureux et calme'] + $cv);
    eq([array_values($ai->vus[1]), $r['translations']['titre']], [['Rigoureux et calme'], 'EN Comptable'], 'un seul texte corrigé : lui seul est envoyé');
    $tr($cv, 'vers l\'allemand');
    eq(count($ai->vus[2]), 2, 'autre langue : tout est traduit');
    $u2 = new \App\Models\User();
    $u2->id = 9171;
    auth()->setUser($u2);
    $tr($cv);
    eq(count($ai->vus), 4, 'autre personne : sa propre mémoire, jamais partagée');
    auth()->forgetGuards();

    $d = sys_get_temp_dir() . '/menage-' . uniqid();
    mkdir($d . '/ab', 0777, true);
    $f = fn (string $c) => $d . '/ab/' . sha1($c);
    file_put_contents($f('vieux'), (time() - 7200) . 's:1:"a";');
    file_put_contents($f('bon'), (time() + 7200) . 's:1:"a";');
    file_put_contents($f('toujours'), '9999999999s:1:"a";');
    file_put_contents($d . '/ab/autre.txt', (time() - 7200) . 'x');
    eq([\App\Support\MenageCache::passer($d), is_file($f('vieux')), is_file($f('bon')), is_file($f('toujours')), is_file($d . '/ab/autre.txt')], [1, false, true, true, true], 'seules les entrées périmées partent');
    array_map('unlink', glob($d . '/ab/*'));
    rmdir($d . '/ab');
    rmdir($d);
});
