<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Limites ajoutées aux plans (D-096) : recherches par jour, imports, adaptations et textes de l'IA par mois. Vide = illimité, comme avant. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['recherches_jour', 'imports_ia_mois', 'adaptations_mois', 'textes_ia_mois'] as $c) {
            if (Schema::hasTable('abonnements') && ! Schema::hasColumn('abonnements', $c)) {
                Schema::table('abonnements', fn (Blueprint $t) => $t->integer($c)->nullable());
            }
        }
        if (Schema::hasTable('usage_utilisateur_jour') && ! Schema::hasColumn('usage_utilisateur_jour', 'recherches')) {
            Schema::table('usage_utilisateur_jour', fn (Blueprint $t) => $t->integer('recherches')->default(0));
        }
    }

    public function down(): void {}
};
