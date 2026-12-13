<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catégories du moteur d'offres (13/12/2026) : Emploi, Stage, Bourse.
 *  - job_offers.categorie : catégorie de l'offre (vide pour les offres plus anciennes : la recherche les range alors
 *    d'après leur intitulé, sans réécrire aucune ligne) ;
 *  - job_sites.categorie : catégorie pour laquelle le site a été mémorisé (sites d'emploi, de stages, de bourses).
 * Idempotent, additif : aucune donnée existante n'est modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('job_offers') && ! Schema::hasColumn('job_offers', 'categorie')) {
            Schema::table('job_offers', function (Blueprint $t) {
                $t->string('categorie', 10)->nullable()->index('idx_job_offers_categorie');
            });
        }
        if (Schema::hasTable('job_sites') && ! Schema::hasColumn('job_sites', 'categorie')) {
            Schema::table('job_sites', function (Blueprint $t) {
                $t->string('categorie', 10)->default('emploi');
            });
        }
    }

    public function down(): void
    {
    }
};
