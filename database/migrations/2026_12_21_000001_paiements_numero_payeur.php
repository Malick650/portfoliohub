<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * D-060 — Numéro complet qui a payé (Mobile Money), affiché comme sur le tableau de bord Moneroo ; pour les retraits :
 * statut brut de Moneroo, erreur technique détaillée (administration) et date de la dernière vérification.
 * Idempotente : ajoute une colonne seulement si elle manque ; aucune donnée modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['paiements', 'paiement', 'paiement_cv'] as $t) {
            if (Schema::hasTable($t) && ! Schema::hasColumn($t, 'payeur_numero')) {
                Schema::table($t, function (Blueprint $b) {
                    $b->string('payeur_numero', 40)->nullable();
                });
            }
        }
        if (Schema::hasTable('retraits')) {
            foreach (['moneroo_statut' => fn (Blueprint $b) => $b->string('moneroo_statut', 30)->nullable(),
                'erreur_technique' => fn (Blueprint $b) => $b->text('erreur_technique')->nullable(),
                'verifie_le' => fn (Blueprint $b) => $b->dateTime('verifie_le')->nullable()] as $col => $def) {
                if (! Schema::hasColumn('retraits', $col)) {
                    Schema::table('retraits', $def);
                }
            }
        }
    }

    public function down(): void
    {
        // Rien : on ne supprime jamais de données (D-005).
    }
};
