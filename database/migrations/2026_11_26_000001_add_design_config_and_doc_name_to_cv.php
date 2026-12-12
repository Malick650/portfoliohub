<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * v54 — « CV Studio » : personnalisation visuelle d'un CV et nom du document.
 *
 *  - cv.design_config : JSON des réglages de design (police, taille, espacements, couleurs, motif de fond,
 *                       inversion des colonnes, langue, format de date, format de page).
 *                       Seuls les ÉCARTS par rapport au modèle sont stockés : NULL = le CV s'affiche exactement
 *                       comme avant. Contrat complet : docs/CV_STUDIO.md et App\Support\Cv\CvDesign.
 *  - cv.doc_name      : nom du document (« Renommer »), distinct du prénom/nom affichés sur le CV.
 *
 * Idempotente (aucune donnée existante n'est touchée) ; down() volontairement vide, comme les autres migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cv')) {
            return;
        }
        if (! Schema::hasColumn('cv', 'design_config')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('design_config')->nullable();
            });
        }
        if (! Schema::hasColumn('cv', 'doc_name')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('doc_name', 120)->nullable();
            });
        }
    }

    public function down(): void
    {
    }
};
