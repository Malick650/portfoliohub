<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FedaPay en direct (D-146) : qui encaisse, et la clé qui signe ses messages (chiffrée, une par mode).
 * Trois colonnes ajoutées, aucune donnée modifiée ; les lignes existantes restent « moneroo ». Peut être relancée sans effet.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('moyens_paiements')) {
            return;
        }
        foreach (['passerelle' => fn (Blueprint $t) => $t->string('passerelle', 20)->default('moneroo'), 'signature_live' => fn (Blueprint $t) => $t->text('signature_live')->nullable(),
            'signature_sandbox' => fn (Blueprint $t) => $t->text('signature_sandbox')->nullable()] as $c => $ajout) {
            if (! Schema::hasColumn('moyens_paiements', $c)) {
                Schema::table('moyens_paiements', $ajout);
            }
        }
    }

    public function down(): void
    {
        // Rien : les clés enregistrées ne sont jamais effacées par un retour en arrière.
    }
};
