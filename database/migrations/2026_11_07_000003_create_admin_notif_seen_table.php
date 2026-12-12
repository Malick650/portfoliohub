<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `admin_notif_seen` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_notif_seen')) {
            Schema::create('admin_notif_seen', function (Blueprint $table) {
            $table->integer('id')->default(1)->primary();
            $table->dateTime('last_seen_at');

            });

            return;
        }

        if (! Schema::hasColumn('admin_notif_seen', 'id')) {
            Schema::table('admin_notif_seen', function (Blueprint $table) {
                $table->integer('id')->default(1)->primary();
            });
        }

        if (! Schema::hasColumn('admin_notif_seen', 'last_seen_at')) {
            Schema::table('admin_notif_seen', function (Blueprint $table) {
                $table->dateTime('last_seen_at');
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
