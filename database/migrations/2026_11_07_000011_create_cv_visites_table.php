<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `cv_visites` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cv_visites')) {
            Schema::create('cv_visites', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('cv_id');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('referer', 500)->nullable();
            $table->dateTime('visited_at')->useCurrent();
            $table->string('cv_slug', 100)->default('');
            $table->enum('device_type', ['desktop', 'mobile', 'tablet', 'bot', 'unknown'])->default('unknown');
            $table->date('visite_date')->nullable();
            $table->string('pays_nom', 100)->nullable();
            $table->string('pays_code', 5)->nullable();
            $table->string('ville', 100)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('navigateur', 100)->nullable();
            $table->string('browser_version', 20)->nullable();
            $table->string('os', 100)->nullable();
            $table->string('os_version', 30)->nullable();
            $table->string('phone_model', 100)->nullable();
            $table->string('traffic_source', 100)->nullable();
            $table->string('isp', 150)->nullable();
            $table->string('langue_navigateur', 10)->nullable();
            $table->index(['cv_id'], 'idx_cv');
            $table->index(['visited_at'], 'idx_va');
            });

            return;
        }

        if (! Schema::hasColumn('cv_visites', 'cv_id')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->integer('cv_id');
            });
        }

        if (! Schema::hasColumn('cv_visites', 'ip')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('ip', 45)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'user_agent')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('user_agent', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'referer')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('referer', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'visited_at')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->dateTime('visited_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'cv_slug')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('cv_slug', 100)->default('');
            });
        }

        if (! Schema::hasColumn('cv_visites', 'device_type')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->enum('device_type', ['desktop', 'mobile', 'tablet', 'bot', 'unknown'])->default('unknown');
            });
        }

        if (! Schema::hasColumn('cv_visites', 'visite_date')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->date('visite_date')->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'pays_nom')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('pays_nom', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'pays_code')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('pays_code', 5)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'ville')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('ville', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'region')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('region', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'navigateur')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('navigateur', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'browser_version')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('browser_version', 20)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'os')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('os', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'os_version')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('os_version', 30)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'phone_model')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('phone_model', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'traffic_source')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('traffic_source', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'isp')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('isp', 150)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_visites', 'langue_navigateur')) {
            Schema::table('cv_visites', function (Blueprint $table) {
                $table->string('langue_navigateur', 10)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
