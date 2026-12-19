<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Droits de chaque plan d'abonnement (demande du 19/12/2026, D-047) : IA, lettres, traductions, offres d'emploi.
 * Idempotente (D-005). Valeurs « null » = illimité. Seules les colonnes AJOUTÉES ici reçoivent une valeur pour les plans existants :
 * un plan gratuit (prix 0) n'a ni recherche en temps réel ni alertes, comme demandé ; tout le reste garde le comportement actuel.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('abonnements')) {
            $nouvelles = [];
            $colonnes = [
                'ia_active' => fn (Blueprint $t) => $t->boolean('ia_active')->default(true),
                'lettres_max' => fn (Blueprint $t) => $t->integer('lettres_max')->nullable(),
                'lettres_ia_mois' => fn (Blueprint $t) => $t->integer('lettres_ia_mois')->nullable(),
                'traductions_mois' => fn (Blueprint $t) => $t->integer('traductions_mois')->nullable(),
                'prix_traduction' => fn (Blueprint $t) => $t->decimal('prix_traduction', 10, 2)->default(0),
                'offres_temps_reel' => fn (Blueprint $t) => $t->boolean('offres_temps_reel')->default(true),
                'offres_alertes' => fn (Blueprint $t) => $t->boolean('offres_alertes')->default(true),
            ];
            foreach ($colonnes as $nom => $def) {
                if (! Schema::hasColumn('abonnements', $nom)) {
                    Schema::table('abonnements', $def);
                    $nouvelles[] = $nom;
                }
            }
            foreach (['offres_temps_reel', 'offres_alertes'] as $nom) {
                if (in_array($nom, $nouvelles, true)) {
                    DB::table('abonnements')->where('prix', '<=', 0)->update([$nom => false]);
                }
            }
        }
        if (! Schema::hasTable('usage_plan')) {
            Schema::create('usage_plan', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('user_id');
                $t->string('droit', 20);       // traduction, lettre_ia
                $t->char('periode', 7);        // AAAA-MM
                $t->integer('n')->default(0);
                $t->unique(['user_id', 'droit', 'periode'], 'uq_usage_plan');
            });
        }
    }

    public function down(): void
    {
        // rien : colonnes additives
    }
};
