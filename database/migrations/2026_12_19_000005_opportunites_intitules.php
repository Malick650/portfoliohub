<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités : référentiel des intitulés et métiers qui montent (spécification § 10 ter, correction du 19/12/2026).
 * Idempotente (D-005) : chaque table et chaque colonne n'est créée que si elle manque ; aucune donnée existante n'est modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('intitules')) {
            Schema::create('intitules', function (Blueprint $t) {
                $t->increments('id');
                $t->string('code', 60)->unique('uq_intitule_code');
                $t->string('famille', 40)->index('idx_intitule_famille');
                $t->string('libelle', 120);
                $t->text('variantes')->nullable();          // JSON : formes normalisées (fr, en)
                $t->string('origine', 10)->default('base');  // base, appris, admin
                $t->string('statut', 10)->default('actif');  // actif, candidat, rejete
                $t->integer('offres_total')->default(0);
                $t->dateTime('premiere_vue_le')->nullable();
            });
        }
        if (! Schema::hasTable('intitules_observes')) {
            Schema::create('intitules_observes', function (Blueprint $t) {
                $t->increments('id');
                $t->string('cle', 120);                       // mots du titre normalisés et triés (sans genre, lieu ni mots vides)
                $t->char('pays', 2);
                $t->string('exemple', 160);
                $t->string('famille', 40)->nullable();
                $t->integer('offres')->default(0);
                $t->text('employeurs')->nullable();           // JSON : empreintes courtes, 20 au plus
                $t->text('sources')->nullable();              // JSON : empreintes courtes, 20 au plus
                $t->string('statut', 10)->default('observe'); // observe, candidat (devenu intitulé), rejete
                $t->integer('intitule_id')->nullable();
                $t->dateTime('premiere_vue_le')->nullable();
                $t->dateTime('derniere_vue_le')->nullable();
                $t->unique(['cle', 'pays'], 'uq_intitule_observe');
            });
        }
        if (! Schema::hasTable('tendances')) {
            Schema::create('tendances', function (Blueprint $t) {
                $t->increments('id');
                $t->char('pays', 2);
                $t->integer('intitule_id');
                $t->char('semaine', 8);                       // 2026-W51
                $t->integer('offres')->default(0);            // offres nouvelles des 7 derniers jours
                $t->integer('actives')->default(0);
                $t->integer('recherches')->default(0);
                $t->decimal('score', 5, 3)->default(0);       // score_tendance 0-1
                $t->decimal('demande_non_servie', 8, 3)->default(0);
                $t->dateTime('calcule_le')->nullable();
                $t->unique(['pays', 'intitule_id', 'semaine'], 'uq_tendance');
            });
        }
        if (Schema::hasTable('job_offers') && ! Schema::hasColumn('job_offers', 'intitule_id')) {
            Schema::table('job_offers', function (Blueprint $t) {
                $t->integer('intitule_id')->nullable()->index('idx_offre_intitule');
            });
        }
    }

    public function down(): void
    {
        // rien : les données apprises ne sont jamais supprimées automatiquement
    }
};
