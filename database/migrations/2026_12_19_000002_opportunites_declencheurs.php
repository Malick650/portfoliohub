<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités, lot 3 : mots déclencheurs appris par pays × service (spécification § 7.1 :
 * « il apprend aussi quels mots déclencheurs rapportent par pays », ex. « avis de recrutement » au Bénin,
 * « on recrute » en Côte d'Ivoire). {declencheurs_or} prend les 3 mots qui rapportent le plus.
 * Idempotente et additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('declencheurs_stats')) {
            Schema::create('declencheurs_stats', function (Blueprint $t) {
                $t->increments('id');
                $t->char('pays', 2);
                $t->string('service', 10);
                $t->string('mot', 80);
                $t->integer('essais')->default(0);    // résultats de réseaux qui contenaient ce mot
                $t->integer('valides')->default(0);   // dont offres valides
                $t->timestamp('updated_at')->nullable();
                $t->unique(['pays', 'service', 'mot'], 'uniq_decl');
            });
        }
    }

    public function down(): void
    {
        // additive : rien n'est supprimé (D-005)
    }
};
