<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `admin_notifications_seen` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_notifications_seen')) {
            Schema::create('admin_notifications_seen', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('type', 50);
            $table->dateTime('seen_at');
            $table->index(['type'], 'idx_type');
            });

            return;
        }

        if (! Schema::hasColumn('admin_notifications_seen', 'type')) {
            Schema::table('admin_notifications_seen', function (Blueprint $table) {
                $table->string('type', 50);
            });
        }

        if (! Schema::hasColumn('admin_notifications_seen', 'seen_at')) {
            Schema::table('admin_notifications_seen', function (Blueprint $table) {
                $table->dateTime('seen_at');
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
