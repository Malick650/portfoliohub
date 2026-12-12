<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `portfolio_visites` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portfolio_visites')) {
            Schema::create('portfolio_visites', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('portfolio_id');
            $table->string('portfolio_slug', 100);
            $table->string('ip_address', 45);
            $table->string('pays_code', 2)->nullable();
            $table->string('pays_nom', 100)->nullable();
            $table->string('ville', 100)->nullable();
            $table->string('region', 100)->nullable();
            $table->decimal('latitude_geo', 10,6)->nullable();
            $table->decimal('longitude_geo', 10,6)->nullable();
            $table->string('isp', 150)->nullable();
            $table->string('connection_type', 50)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('referer', 1000)->nullable();
            $table->enum('device_type', ['desktop', 'mobile', 'tablet', 'bot', 'unknown'])->default('unknown');
            $table->string('navigateur', 100)->nullable();
            $table->string('navigateur_version', 20)->nullable();
            $table->string('os', 100)->nullable();
            $table->string('os_version', 30)->nullable();
            $table->string('phone_brand', 80)->nullable();
            $table->string('phone_model', 120)->nullable();
            $table->string('langue_navigateur', 10)->nullable();
            $table->string('screen_resolution', 15)->nullable();
            $table->string('timezone_client', 60)->nullable();
            $table->string('traffic_source', 100)->nullable();
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            $table->string('session_id', 64)->nullable();
            $table->tinyInteger('is_new_session')->nullable()->default(0);
            $table->unsignedSmallInteger('duree_secondes')->nullable();
            $table->date('visite_date');
            $table->dateTime('visite_datetime')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->string('browser_version', 20)->nullable();
            $table->string('timezone', 60)->nullable();
            $table->string('organisation', 120)->nullable();
            $table->decimal('latitude', 9,6)->nullable();
            $table->decimal('longitude', 9,6)->nullable();
            $table->string('visitor_uid', 40)->nullable();
            $table->dateTime('visited_at')->nullable();
            $table->index(['portfolio_id'], 'idx_portfolio_id');
            $table->index(['portfolio_slug'], 'idx_portfolio_slug');
            $table->index(['ip_address'], 'idx_ip');
            $table->index(['pays_code'], 'idx_pays');
            $table->index(['visite_date'], 'idx_visite_date');
            $table->index(['device_type'], 'idx_device');
            });

            return;
        }

        if (! Schema::hasColumn('portfolio_visites', 'portfolio_id')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->unsignedInteger('portfolio_id');
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'portfolio_slug')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('portfolio_slug', 100);
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'ip_address')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('ip_address', 45);
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'pays_code')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('pays_code', 2)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'pays_nom')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('pays_nom', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'ville')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('ville', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'region')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('region', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'latitude_geo')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->decimal('latitude_geo', 10,6)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'longitude_geo')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->decimal('longitude_geo', 10,6)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'isp')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('isp', 150)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'connection_type')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('connection_type', 50)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'user_agent')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->text('user_agent')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'referer')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('referer', 1000)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'device_type')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->enum('device_type', ['desktop', 'mobile', 'tablet', 'bot', 'unknown'])->default('unknown');
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'navigateur')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('navigateur', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'navigateur_version')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('navigateur_version', 20)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'os')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('os', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'os_version')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('os_version', 30)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'phone_brand')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('phone_brand', 80)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'phone_model')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('phone_model', 120)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'langue_navigateur')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('langue_navigateur', 10)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'screen_resolution')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('screen_resolution', 15)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'timezone_client')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('timezone_client', 60)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'traffic_source')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('traffic_source', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'utm_source')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('utm_source', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'utm_medium')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('utm_medium', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'utm_campaign')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('utm_campaign', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'session_id')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('session_id', 64)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'is_new_session')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->tinyInteger('is_new_session')->nullable()->default(0);
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'duree_secondes')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->unsignedSmallInteger('duree_secondes')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'visite_date')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->date('visite_date');
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'visite_datetime')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->dateTime('visite_datetime')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'created_at')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'browser_version')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('browser_version', 20)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'timezone')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('timezone', 60)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'organisation')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('organisation', 120)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'latitude')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->decimal('latitude', 9,6)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'longitude')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->decimal('longitude', 9,6)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'visitor_uid')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->string('visitor_uid', 40)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_visites', 'visited_at')) {
            Schema::table('portfolio_visites', function (Blueprint $table) {
                $table->dateTime('visited_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
