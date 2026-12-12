<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `job_user_actions` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_user_actions')) {
            Schema::create('job_user_actions', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('offer_id');
            $table->string('statut', 12)->nullable();
            $table->integer('nb_clics')->default(0);
            $table->dateTime('derniere_action')->useCurrent();
            $table->unique(['user_id', 'offer_id'], 'uq_user_offer');
            $table->index(['user_id'], 'idx_user');
            });

            return;
        }

        if (! Schema::hasColumn('job_user_actions', 'user_id')) {
            Schema::table('job_user_actions', function (Blueprint $table) {
                $table->integer('user_id');
            });
        }

        if (! Schema::hasColumn('job_user_actions', 'offer_id')) {
            Schema::table('job_user_actions', function (Blueprint $table) {
                $table->integer('offer_id');
            });
        }

        if (! Schema::hasColumn('job_user_actions', 'statut')) {
            Schema::table('job_user_actions', function (Blueprint $table) {
                $table->string('statut', 12)->nullable();
            });
        }

        if (! Schema::hasColumn('job_user_actions', 'nb_clics')) {
            Schema::table('job_user_actions', function (Blueprint $table) {
                $table->integer('nb_clics')->default(0);
            });
        }

        if (! Schema::hasColumn('job_user_actions', 'derniere_action')) {
            Schema::table('job_user_actions', function (Blueprint $table) {
                $table->dateTime('derniere_action')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
