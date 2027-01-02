<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Services vendus à l'unité (D-144) : prix, quantité et modifications comprises, réglés par l'administrateur.
 * Ajouts seulement, aucune donnée modifiée ; peut être relancée sans effet.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tarifs_services')) {
            Schema::create('tarifs_services', function (Blueprint $t) {
                $t->string('code', 20)->primary();
                $t->boolean('en_vente')->default(1);
                $t->decimal('prix', 10, 2)->default(0);          // creation_cv et creation_portfolio : le prix reste dans abonnements
                $t->unsignedInteger('quantite')->default(1);      // documents compris dans un achat
                $t->unsignedInteger('modifications')->nullable(); // par document acheté ; null = sans limite
                $t->dateTime('updated_at')->nullable();
            });
        }
        $traduction = Schema::hasTable('abonnements') && Schema::hasColumn('abonnements', 'prix_traduction') ? (float) DB::table('abonnements')->max('prix_traduction') : 0.0;
        foreach ([['creation_cv', 0, 5], ['creation_portfolio', 0, 10], ['traduction', $traduction > 0 ? $traduction : 499, 3], ['adaptation', 300, 3], ['lettre', 300, 3]] as [$code, $prix, $modifs]) {
            DB::table('tarifs_services')->insertOrIgnore(['code' => $code, 'en_vente' => 1, 'prix' => $prix, 'quantite' => 1, 'modifications' => $modifs, 'updated_at' => now()]);
        }
        if (Schema::hasTable('paiement_cv')) {
            foreach (['service' => fn (Blueprint $t) => $t->string('service', 20)->nullable(), 'quantite' => fn (Blueprint $t) => $t->unsignedInteger('quantite')->nullable(),
                'modifications' => fn (Blueprint $t) => $t->unsignedInteger('modifications')->nullable()] as $c => $ajout) {
                if (! Schema::hasColumn('paiement_cv', $c)) {
                    Schema::table('paiement_cv', $ajout);
                }
            }
        }
        if (! Schema::hasTable('usage_service')) {
            Schema::create('usage_service', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('paiement_id');
                $t->unsignedInteger('user_id')->index();
                $t->string('cle', 80);                 // document concerné
                $t->unsignedInteger('n')->default(0);  // 1 = service rendu, au-delà = modifications
                $t->dateTime('updated_at')->nullable();
                $t->unique(['paiement_id', 'cle']);
            });
        }
        if (Schema::hasTable('abonnements') && ! Schema::hasColumn('abonnements', 'extraction_active')) {
            Schema::table('abonnements', fn (Blueprint $t) => $t->boolean('extraction_active')->default(1));
            if (Schema::hasColumn('abonnements', 'ia_active')) {
                DB::table('abonnements')->update(['extraction_active' => DB::raw('ia_active')]);   // même droit qu'avant la séparation
                // « IA » ne commande plus que les suggestions et l'analyse : un plan sans IA garde ses autres services fermés, écrits en clair (0).
                foreach (['traductions_mois', 'adaptations_mois', 'lettres_ia_mois'] as $c) {
                    if (Schema::hasColumn('abonnements', $c)) {
                        DB::table('abonnements')->where('ia_active', 0)->whereNull($c)->update([$c => 0]);
                    }
                }
            }
        }
    }

    public function down(): void {}
};
