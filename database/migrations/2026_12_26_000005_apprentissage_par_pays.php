<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Apprentissage du détecteur par pays et par famille de métiers (D-085). Additive et idempotente (D-005). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('formules_stats')) {
            Schema::create('formules_stats', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('formule_id');
                $t->char('pays', 2);
                $t->string('famille', 40)->default('');   // '' = tous métiers confondus
                $t->integer('appels')->default(0);
                $t->integer('offres_valides')->default(0);
                $t->decimal('succes', 9, 3)->default(0);
                $t->decimal('echecs', 9, 3)->default(0);
                $t->decimal('offres_par_appel', 6, 2)->default(1);
                $t->dateTime('maj_le')->nullable();
                $t->unique(['formule_id', 'pays', 'famille'], 'formules_stats_unique');
            });
        }
        if (Schema::hasTable('chasse_offres') && ! Schema::hasColumn('chasse_offres', 'formule_id')) {
            Schema::table('chasse_offres', fn (Blueprint $t) => $t->unsignedInteger('formule_id')->nullable());
        }
    }

    public function down(): void
    {
        // rien : ajouts seulement
    }
};
