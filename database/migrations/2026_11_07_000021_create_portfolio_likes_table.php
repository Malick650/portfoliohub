<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `portfolio_likes` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portfolio_likes')) {
            Schema::create('portfolio_likes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('portfolio_id');
            $table->unsignedInteger('user_id');
            $table->dateTime('created_at')->useCurrent();
            $table->unique(['portfolio_id', 'user_id'], 'unique_like');
            $table->index(['portfolio_id'], 'idx_portfolio');
            $table->index(['user_id'], 'idx_user');
            });

            return;
        }

        if (! Schema::hasColumn('portfolio_likes', 'portfolio_id')) {
            Schema::table('portfolio_likes', function (Blueprint $table) {
                $table->unsignedInteger('portfolio_id');
            });
        }

        if (! Schema::hasColumn('portfolio_likes', 'user_id')) {
            Schema::table('portfolio_likes', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
            });
        }

        if (! Schema::hasColumn('portfolio_likes', 'created_at')) {
            Schema::table('portfolio_likes', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
