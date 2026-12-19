<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités : chasses (spécification § 4.2, 000004 et 000005) et verrous partagés.
 *  - chasses : une recherche déclenchée par un utilisateur inscrit (R1), réutilisée 12 h par tous (R4) ;
 *  - chasse_offres : offres trouvées par chaque chasse, avec le chercheur qui les a trouvées ;
 *  - opportunites_verrous : verrous en base, valables sur plusieurs serveurs derrière un répartiteur de charge
 *    (le cache « file » de Laravel ne verrouille qu'un seul serveur).
 * Idempotente et additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('chasses')) {
            Schema::create('chasses', function (Blueprint $t) {
                $t->increments('id');
                $t->char('ulid', 26)->unique('uq_chasse_ulid');
                $t->char('cle', 40);
                $t->integer('user_id')->nullable();
                $t->char('pays', 2);
                $t->string('service', 10);
                $t->string('requete', 160)->default('');
                $t->string('ville', 120)->default('');
                $t->tinyInteger('palier')->default(1);
                $t->string('statut', 12)->default('attente');   // attente | en_cours | terminee | erreur
                $t->text('contexte')->nullable();               // JSON : métier, synonymes, mots isolés, famille, langue
                $t->text('plan')->nullable();                   // JSON : requêtes payantes par chercheur
                $t->text('canaux')->nullable();                 // JSON : chercheurs en cours / finis (affichage « Je cherche sur… »)
                $t->integer('taches_restantes')->default(0);
                $t->integer('appels_serp')->default(0);
                $t->integer('appels_ia')->default(0);
                $t->integer('budget_serp')->default(0);
                $t->integer('offres_trouvees')->default(0);
                $t->integer('offres_nouvelles')->default(0);
                $t->string('motif_fin', 40)->nullable();
                $t->dateTime('debut_le')->nullable();
                $t->dateTime('fin_le')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->dateTime('updated_at')->nullable();
                $t->index(['cle', 'statut', 'created_at'], 'idx_chasse_cle');
                $t->index(['user_id', 'created_at'], 'idx_chasse_user');
            });
        }
        if (! Schema::hasTable('chasse_offres')) {
            Schema::create('chasse_offres', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('chasse_id');
                $t->integer('offre_id');
                $t->string('chercheur', 20);
                $t->boolean('nouvelle')->default(false);
                $t->tinyInteger('note')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->unique(['chasse_id', 'offre_id'], 'uq_chasse_offre');
                $t->index(['chasse_id', 'created_at'], 'idx_chasse_offre_date');
            });
        }
        if (! Schema::hasTable('opportunites_verrous')) {
            Schema::create('opportunites_verrous', function (Blueprint $t) {
                $t->string('cle', 120)->primary();
                $t->string('jeton', 40);
                $t->dateTime('expire_le');
            });
        }
    }

    public function down(): void
    {
    }
};
