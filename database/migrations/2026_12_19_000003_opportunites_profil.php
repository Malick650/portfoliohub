<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités, lot 5 : profil de recherche et classement personnel (spécification § 9 bis, § 9 ter, § 10 quater, § 11).
 *  - profils_recherche : empreinte des CV (profil recalculé quand un CV change), visite précédente (« Nouveau depuis ta dernière visite »),
 *    dernière décroissance hebdomadaire des poids (× 0,98), suggestions masquées ;
 *  - impressions : offres montrées à un utilisateur (30 premières), avec les composantes du score, regroupées par jour
 *    (nouveauté pour l'utilisateur, popularité corrigée, réglage des poids à partir des clics réels).
 * Idempotente et additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('profils_recherche')) {
            $cols = [
                'cv_empreinte' => fn (Blueprint $t) => $t->char('cv_empreinte', 40)->nullable(),
                'visite_precedente_le' => fn (Blueprint $t) => $t->dateTime('visite_precedente_le')->nullable(),
                'decroissance_le' => fn (Blueprint $t) => $t->dateTime('decroissance_le')->nullable(),
                'suggestions_masquees' => fn (Blueprint $t) => $t->text('suggestions_masquees')->nullable(),
            ];
            foreach ($cols as $col => $def) {
                if (! Schema::hasColumn('profils_recherche', $col)) {
                    Schema::table('profils_recherche', function (Blueprint $t) use ($def) {
                        $def($t);
                    });
                }
            }
        }
        if (! Schema::hasTable('impressions')) {
            Schema::create('impressions', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('user_id');
                $t->integer('offre_id');
                $t->tinyInteger('position')->default(0);
                $t->text('composantes')->nullable();   // JSON : N, A, P, V, E, T, penalites, score
                $t->date('jour');
                $t->unique(['user_id', 'offre_id', 'jour'], 'uq_impr');
                $t->index(['offre_id'], 'idx_impr_offre');
            });
        }
    }

    public function down(): void
    {
        // additive : rien n'est supprimé (D-005)
    }
};
