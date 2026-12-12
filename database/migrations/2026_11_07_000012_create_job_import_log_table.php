<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `job_import_log` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_import_log')) {
            Schema::create('job_import_log', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('source_id');
            $table->dateTime('date_exec')->useCurrent();
            $table->integer('nb_trouvees')->default(0);
            $table->integer('nb_nouvelles')->default(0);
            $table->string('statut', 20);
            $table->string('message', 500)->nullable();
            $table->index(['source_id'], 'idx_source');
            });

            return;
        }

        if (! Schema::hasColumn('job_import_log', 'source_id')) {
            Schema::table('job_import_log', function (Blueprint $table) {
                $table->integer('source_id');
            });
        }

        if (! Schema::hasColumn('job_import_log', 'date_exec')) {
            Schema::table('job_import_log', function (Blueprint $table) {
                $table->dateTime('date_exec')->useCurrent();
            });
        }

        if (! Schema::hasColumn('job_import_log', 'nb_trouvees')) {
            Schema::table('job_import_log', function (Blueprint $table) {
                $table->integer('nb_trouvees')->default(0);
            });
        }

        if (! Schema::hasColumn('job_import_log', 'nb_nouvelles')) {
            Schema::table('job_import_log', function (Blueprint $table) {
                $table->integer('nb_nouvelles')->default(0);
            });
        }

        if (! Schema::hasColumn('job_import_log', 'statut')) {
            Schema::table('job_import_log', function (Blueprint $table) {
                $table->string('statut', 20);
            });
        }

        if (! Schema::hasColumn('job_import_log', 'message')) {
            Schema::table('job_import_log', function (Blueprint $table) {
                $table->string('message', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
