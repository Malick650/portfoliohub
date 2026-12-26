<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Formules (D-074) : le portfolio et le CV peuvent être « non compris » (0 veut déjà dire « illimité » dans les nombres maximum).
 * Idempotente (D-005). Valeur par défaut : compris, donc rien ne change pour les formules existantes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('abonnements')) {
            return;
        }
        foreach (['portfolios_inclus', 'cv_inclus'] as $nom) {
            if (! Schema::hasColumn('abonnements', $nom)) {
                Schema::table('abonnements', fn (Blueprint $t) => $t->boolean($nom)->default(true));
            }
        }
    }

    public function down(): void
    {
        // rien : colonnes additives
    }
};
