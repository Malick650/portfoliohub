<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `collaborateurs` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('collaborateurs')) {
            Schema::create('collaborateurs', function (Blueprint $table) {
            $table->integer('id', true);
            $table->enum('item_type', ['cv', 'portfolio']);
            $table->integer('item_id');
            $table->integer('owner_id');
            $table->integer('user_id');
            $table->enum('access_level', ['view', 'edit'])->default('view');
            $table->dateTime('created_at')->useCurrent();
            $table->integer('nb_modifications')->default(0);
            $table->unique(['item_type', 'item_id', 'user_id'], 'uniq_item_user');
            $table->index(['owner_id'], 'idx_owner');
            $table->index(['user_id'], 'idx_user');
            });

            return;
        }

        if (! Schema::hasColumn('collaborateurs', 'item_type')) {
            Schema::table('collaborateurs', function (Blueprint $table) {
                $table->enum('item_type', ['cv', 'portfolio']);
            });
        }

        if (! Schema::hasColumn('collaborateurs', 'item_id')) {
            Schema::table('collaborateurs', function (Blueprint $table) {
                $table->integer('item_id');
            });
        }

        if (! Schema::hasColumn('collaborateurs', 'owner_id')) {
            Schema::table('collaborateurs', function (Blueprint $table) {
                $table->integer('owner_id');
            });
        }

        if (! Schema::hasColumn('collaborateurs', 'user_id')) {
            Schema::table('collaborateurs', function (Blueprint $table) {
                $table->integer('user_id');
            });
        }

        if (! Schema::hasColumn('collaborateurs', 'access_level')) {
            Schema::table('collaborateurs', function (Blueprint $table) {
                $table->enum('access_level', ['view', 'edit'])->default('view');
            });
        }

        if (! Schema::hasColumn('collaborateurs', 'created_at')) {
            Schema::table('collaborateurs', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('collaborateurs', 'nb_modifications')) {
            Schema::table('collaborateurs', function (Blueprint $table) {
                $table->integer('nb_modifications')->default(0);
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
