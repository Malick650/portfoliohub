<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `settings` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('setting_key', 100);
            $table->text('setting_value')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['setting_key'], 'setting_key');
            $table->index(['setting_key'], 'idx_key');
            });

            return;
        }

        if (! Schema::hasColumn('settings', 'setting_key')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('setting_key', 100);
            });
        }

        if (! Schema::hasColumn('settings', 'setting_value')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->text('setting_value')->nullable();
            });
        }

        if (! Schema::hasColumn('settings', 'created_at')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('settings', 'updated_at')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
