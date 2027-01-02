<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Téléchargement d'un CV quand les modifications sont épuisées (D-150) : libre, sauf si l'administrateur coche le blocage.
 * Trois colonnes ajoutées, aucune donnée modifiée ; peut être relancée sans effet.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['abonnements', 'tarifs_services'] as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'telechargement_bloque')) {
                Schema::table($table, fn (Blueprint $t) => $t->boolean('telechargement_bloque')->default(0));
            }
        }
        if (Schema::hasTable('cv') && ! Schema::hasColumn('cv', 'version_payee')) {
            Schema::table('cv', fn (Blueprint $t) => $t->longText('version_payee')->nullable());   // dernière version autorisée, servie par la page publique
        }
    }

    public function down(): void
    {
        // Rien : une version déjà payée n'est jamais effacée par un retour en arrière.
    }
};
