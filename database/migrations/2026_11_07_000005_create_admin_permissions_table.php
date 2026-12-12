<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `admin_permissions` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_permissions')) {
            Schema::create('admin_permissions', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('admin_id');
            $table->string('permission', 50);
            $table->dateTime('created_at')->useCurrent();
            $table->unique(['admin_id', 'permission'], 'uq_admin_perm');
            $table->index(['admin_id'], 'idx_admin_id');
            });

            return;
        }

        if (! Schema::hasColumn('admin_permissions', 'admin_id')) {
            Schema::table('admin_permissions', function (Blueprint $table) {
                $table->integer('admin_id');
            });
        }

        if (! Schema::hasColumn('admin_permissions', 'permission')) {
            Schema::table('admin_permissions', function (Blueprint $table) {
                $table->string('permission', 50);
            });
        }

        if (! Schema::hasColumn('admin_permissions', 'created_at')) {
            Schema::table('admin_permissions', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
