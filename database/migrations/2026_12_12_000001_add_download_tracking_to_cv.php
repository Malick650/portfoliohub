<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lot B (12/12/2026, DECISIONS.md D-036) : le CV s'enregistre tout seul ; les contrôles d'abonnement ont lieu au téléchargement.
 *  - cv.telecharge_le  : date du dernier téléchargement autorisé. Une « modification » n'est comptée que si le CV a changé depuis (updated_at > telecharge_le).
 *  - cv.modele_paye_id : modèle couvert par la publication / le paiement. La page publique l'affiche ; un autre modèle se paie au téléchargement.
 * Idempotent, additif : aucune donnée existante n'est modifiée (NULL = comportement d'avant : modèle actuel, premier téléchargement non compté).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cv')) {
            return;
        }
        if (! Schema::hasColumn('cv', 'telecharge_le')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->dateTime('telecharge_le')->nullable();
            });
        }
        if (! Schema::hasColumn('cv', 'modele_paye_id')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->unsignedInteger('modele_paye_id')->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
