<?php

/** D-159 : parcours des inscrits, paiements abandonnés, documents laissés. */

use App\Services\Commande\Parcours;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

group('Parcours des inscrits et paiements abandonnés (D-159)', function () {
    $avant = config('database.default');
    config(['database.connections.d159' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => false], 'database.default' => 'd159', 'cache.default' => 'array']);
    DB::purge('d159');
    try {
        Schema::create('settings', function ($t) { $t->string('setting_key')->primary(); $t->text('setting_value')->nullable(); $t->timestamps(); });
        Schema::create('users', function ($t) { $t->increments('id'); $t->string('fullname')->nullable(); $t->string('email')->nullable(); $t->integer('role')->default(1); $t->integer('is_guest')->default(0); $t->timestamp('created_at')->nullable(); });
        Schema::create('abonnements', function ($t) { $t->increments('id'); $t->string('nom'); });
        Schema::create('visites_site', function ($t) { $t->increments('id'); $t->integer('user_id')->nullable(); $t->integer('pages'); $t->string('page'); $t->timestamp('vu_le')->nullable(); });
        $texte = ['cv' => ['prenom', 'titre_poste', 'email', 'profil_resume', 'experiences', 'formations', 'competences', 'langues'], 'portfolios' => ['prenom', 'titre', 'email', 'bio', 'photo_path', 'projets', 'competences', 'services']];
        foreach ($texte as $table => $champs) {
            Schema::create($table, function ($t) use ($champs) { $t->increments('id'); $t->integer('user_id'); $t->string('doc_name')->nullable(); $t->integer('est_publie')->default(0); $t->timestamp('telecharge_le')->nullable(); $t->timestamps(); foreach ($champs as $c) { $t->text($c)->nullable(); } });
        }
        Schema::create('paiements', function ($t) { $t->increments('id'); $t->integer('user_id'); $t->integer('abonnement_id')->nullable(); $t->string('statut'); $t->string('mode')->nullable(); $t->string('moneroo_env')->nullable(); $t->string('motif_echec')->nullable(); $t->float('montant'); $t->string('devise')->default('XOF'); $t->timestamp('created_at')->nullable(); });
        $le = static fn (int $h) => date('Y-m-d H:i:s', time() - $h * 3600);
        foreach ([1, 2, 3, 4] as $i) { DB::table('users')->insert(['id' => $i, 'fullname' => "P$i", 'email' => "p$i@essai.test", 'created_at' => $le(90)]); }
        DB::table('users')->insert([['id' => 8, 'fullname' => 'Admin', 'email' => 'a@essai.test', 'role' => 0, 'is_guest' => 0, 'created_at' => $le(90)], ['id' => 9, 'fullname' => 'Visiteur', 'email' => 'v@essai.test', 'role' => 1, 'is_guest' => 1, 'created_at' => $le(90)]]);
        DB::table('abonnements')->insert(['id' => 1, 'nom' => 'STANDARD']);
        DB::table('cv')->insert(['user_id' => 1, 'doc_name' => 'Mon CV', 'prenom' => 'P', 'titre_poste' => 'Comptable', 'created_at' => $le(80), 'updated_at' => $le(70)]);
        DB::table('cv')->insert(['user_id' => 2, 'telecharge_le' => $le(60), 'created_at' => $le(80), 'updated_at' => $le(70)]);
        DB::table('visites_site')->insert([['user_id' => 1, 'pages' => 4, 'page' => '/utilisateur/cv', 'vu_le' => $le(80)], ['user_id' => 1, 'pages' => 2, 'page' => '/utilisateur/cv/12/edit', 'vu_le' => $le(70)]]);
        $pay = static fn (int $u, string $st, int $h, string $env = 'live', ?string $motif = null) => DB::table('paiements')->insert(['user_id' => $u, 'abonnement_id' => 1, 'statut' => $st, 'moneroo_env' => $env, 'motif_echec' => $motif, 'montant' => 3000, 'created_at' => $le($h)]);
        $pay(1, 'en_attente', 50);
        $pay(1, 'echec', 40, 'live', 'Insufficient balance');
        $pay(2, 'echec', 50);
        $pay(2, 'succes', 49);
        $pay(3, 'en_attente', 0);
        $pay(4, 'echec', 30, 'sandbox');

        $r = Parcours::lire(['du' => time() - 100 * 3600, 'au' => time() + 60, 'nom' => 'essai'], 'live');
        eq(array_column($r['etapes'], 'nb'), [4, 2, 1, 3, 1], 'étapes : inscrits, document commencé, terminé, paiement commencé, payé (administrateur et visiteur sans compte exclus)');
        eq([$r['abandons']['nb'], $r['abandons']['liste'][0]['id'], $r['abandons']['liste'][0]['essais']], [1, 1, 2], 'abandon : une ligne par achat ; payé ensuite ou encore en cours = pas un abandon');
        ok($r['abandons']['liste'][0]['quoi'] === 'Plan STANDARD' && $r['abandons']['liste'][0]['raison'] === 'Insufficient balance', 'abandon : ce qui était acheté et la raison exacte de la passerelle');
        eq([$r['laisses']['cv'], $r['laisses']['liste'][0]['rempli']], [1, 25], 'CV laissé : ni téléchargé ni publié, avec ce qui est déjà rempli');
        $p1 = array_values(array_filter($r['derniers'], fn ($x) => $x['id'] === 1))[0];
        eq([$p1['etape'], $p1['pages'], $p1['derniere']], ['A commencé un paiement', 6, 'Éditeur de CV'], 'chaque inscrit : étape atteinte, pages ouvertes, dernière page');
        eq(Parcours::lire(['du' => time() - 100 * 3600, 'au' => time() + 60, 'nom' => 'essai'], 'sandbox')['abandons']['nb'], 1, 'paiements d’essai comptés à part des vrais');
    } finally {
        config(['database.default' => $avant]);
    }
});
