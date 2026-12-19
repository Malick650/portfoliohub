<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités : formules de recherche et rendement des chercheurs (spécification § 4.2, 000003 et 000006 ; § 9.3).
 *  - formules : modèles de requêtes par chercheur × service × pays (« * » = tous), jugés sur leur rendement ;
 *    succes / echecs = état de l'échantillonnage de Thompson (a_u, b_u sans a priori) ;
 *  - stats_chercheurs : rendement par chercheur × pays × service × famille (recalculé sans appel externe).
 * Les formules de base sont semées par App\Services\Opportunites\Chercheurs\FormulesBase (origine = 'base', jamais supprimées).
 * Idempotente et additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('formules')) {
            Schema::create('formules', function (Blueprint $t) {
                $t->increments('id');
                $t->string('code', 40);                         // ex. F1, L2, GJ1 : unique par chercheur × service × pays
                $t->string('chercheur', 20);
                $t->string('service', 10);
                $t->string('pays', 2)->default('*');
                $t->string('modele', 500);
                $t->boolean('exploration')->default(false);
                $t->string('origine', 12)->default('base');     // base | ia | admin | appris
                $t->boolean('actif')->default(true);
                $t->decimal('succes', 8, 3)->default(0);
                $t->decimal('echecs', 8, 3)->default(0);
                $t->integer('utilisations')->default(0);
                $t->integer('resultats')->default(0);
                $t->integer('offres_valides')->default(0);
                $t->decimal('rendement', 6, 3)->default(0);
                $t->decimal('offres_par_appel', 6, 2)->default(1);
                $t->dateTime('derniere_utilisation')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->unique(['chercheur', 'service', 'pays', 'code'], 'uq_formule');
                $t->index(['chercheur', 'pays', 'service', 'actif'], 'idx_formule');
            });
        }
        if (! Schema::hasTable('stats_chercheurs')) {
            Schema::create('stats_chercheurs', function (Blueprint $t) {
                $t->increments('id');
                $t->string('chercheur', 20);
                $t->char('pays', 2);
                $t->string('service', 10);
                $t->string('famille', 40)->default('');
                $t->integer('appels')->default(0);
                $t->integer('resultats')->default(0);
                $t->integer('offres_valides')->default(0);
                $t->decimal('succes', 8, 3)->default(0);
                $t->decimal('echecs', 8, 3)->default(0);
                $t->decimal('rendement', 6, 3)->default(0);
                $t->dateTime('maj_le')->nullable();
                $t->unique(['chercheur', 'pays', 'service', 'famille'], 'uq_stats_chercheur');
            });
        }
    }

    public function down(): void
    {
    }
};
