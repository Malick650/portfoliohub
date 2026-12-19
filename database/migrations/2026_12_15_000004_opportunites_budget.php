<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités : budget (spécification § 2 corrections 1 et 2, § 4.2 000011, § 14.4 cache_requetes).
 *  - api_usage_cles_jour : appels par clé et par jour (le plafond d'une clé ne dépend plus des appels des autres clés) ;
 *    table à part plutôt qu'une colonne dans api_usage_daily : sa clé primaire (provider, day) reste intacte ;
 *  - api_keys : appels du mois et solde SerpApi lu au plus une fois par heure ;
 *  - usage_utilisateur_jour : appels payants par utilisateur et par jour (une personne ne vide pas le budget de tous) ;
 *  - cache_requetes : réponses SerpApi brutes compressées 24 h (deux chasses qui jouent la même formule ne paient qu'une fois).
 * Idempotente et additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('api_usage_cles_jour')) {
            Schema::create('api_usage_cles_jour', function (Blueprint $t) {
                $t->integer('api_key_id');
                $t->date('jour');
                $t->string('provider', 40);
                $t->integer('appels')->default(0);
                $t->integer('erreurs')->default(0);
                $t->primary(['api_key_id', 'jour']);
            });
        }
        if (Schema::hasTable('api_keys')) {
            foreach ([
                'solde_restant' => fn (Blueprint $t) => $t->integer('solde_restant')->nullable(),
                'solde_lu_le' => fn (Blueprint $t) => $t->dateTime('solde_lu_le')->nullable(),
                'mois_appels' => fn (Blueprint $t) => $t->integer('mois_appels')->default(0),
                'mois' => fn (Blueprint $t) => $t->char('mois', 7)->nullable(),
            ] as $col => $def) {
                if (! Schema::hasColumn('api_keys', $col)) {
                    Schema::table('api_keys', function (Blueprint $t) use ($def) {
                        $def($t);
                    });
                }
            }
        }
        if (! Schema::hasTable('usage_utilisateur_jour')) {
            Schema::create('usage_utilisateur_jour', function (Blueprint $t) {
                $t->integer('user_id');
                $t->date('jour');
                $t->integer('serp')->default(0);
                $t->integer('ia')->default(0);
                $t->integer('chasses')->default(0);
                $t->primary(['user_id', 'jour']);
            });
        }
        if (! Schema::hasTable('cache_requetes')) {
            Schema::create('cache_requetes', function (Blueprint $t) {
                $t->char('hash', 40)->primary();
                $t->mediumText('reponse');          // base64(gzcompress(json))
                $t->dateTime('expire_le')->index('idx_cache_req_expire');
            });
        }
    }

    public function down(): void
    {
    }
};
