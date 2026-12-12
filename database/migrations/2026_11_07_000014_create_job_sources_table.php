<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `job_sources` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_sources')) {
            Schema::create('job_sources', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('nom', 150);
            $table->string('url', 600);
            $table->string('type', 10)->default('lien');
            $table->tinyInteger('actif')->default(1);
            $table->integer('frequence_heures')->default(12);
            $table->dateTime('derniere_execution')->nullable();
            $table->string('dernier_statut', 20)->nullable();
            $table->string('derniere_erreur', 500)->nullable();
            $table->integer('nb_importees')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->index(['actif'], 'idx_actif');
            });

            return;
        }

        if (! Schema::hasColumn('job_sources', 'nom')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->string('nom', 150);
            });
        }

        if (! Schema::hasColumn('job_sources', 'url')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->string('url', 600);
            });
        }

        if (! Schema::hasColumn('job_sources', 'type')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->string('type', 10)->default('lien');
            });
        }

        if (! Schema::hasColumn('job_sources', 'actif')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->tinyInteger('actif')->default(1);
            });
        }

        if (! Schema::hasColumn('job_sources', 'frequence_heures')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->integer('frequence_heures')->default(12);
            });
        }

        if (! Schema::hasColumn('job_sources', 'derniere_execution')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->dateTime('derniere_execution')->nullable();
            });
        }

        if (! Schema::hasColumn('job_sources', 'dernier_statut')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->string('dernier_statut', 20)->nullable();
            });
        }

        if (! Schema::hasColumn('job_sources', 'derniere_erreur')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->string('derniere_erreur', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('job_sources', 'nb_importees')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->integer('nb_importees')->default(0);
            });
        }

        if (! Schema::hasColumn('job_sources', 'created_at')) {
            Schema::table('job_sources', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
