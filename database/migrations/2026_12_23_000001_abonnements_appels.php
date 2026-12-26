<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Appels de recherche en direct par compte, réglés par plan (23/12/2026). Idempotente et additive.
 * null = pas encore réglé : la limite par défaut s'applique (jamais « illimité »), voir QuotaRecherche.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('abonnements')) {
            return;
        }
        foreach (['appels_jour', 'appels_mois'] as $nom) {
            if (! Schema::hasColumn('abonnements', $nom)) {
                Schema::table('abonnements', fn (Blueprint $t) => $t->integer($nom)->nullable());
            }
        }
    }

    public function down(): void
    {
        // rien : colonnes additives
    }
};
