<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `portfolio_notifications` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portfolio_notifications')) {
            Schema::create('portfolio_notifications', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->enum('type', ['like', 'visit'])->default('visit');
            $table->unsignedInteger('portfolio_id');
            $table->unsignedInteger('from_user_id')->nullable();
            $table->longText('meta')->nullable();
            $table->tinyInteger('is_read')->default(0);
            $table->dateTime('created_at')->useCurrent();

            });

            return;
        }

        if (! Schema::hasColumn('portfolio_notifications', 'user_id')) {
            Schema::table('portfolio_notifications', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
            });
        }

        if (! Schema::hasColumn('portfolio_notifications', 'type')) {
            Schema::table('portfolio_notifications', function (Blueprint $table) {
                $table->enum('type', ['like', 'visit'])->default('visit');
            });
        }

        if (! Schema::hasColumn('portfolio_notifications', 'portfolio_id')) {
            Schema::table('portfolio_notifications', function (Blueprint $table) {
                $table->unsignedInteger('portfolio_id');
            });
        }

        if (! Schema::hasColumn('portfolio_notifications', 'from_user_id')) {
            Schema::table('portfolio_notifications', function (Blueprint $table) {
                $table->unsignedInteger('from_user_id')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_notifications', 'meta')) {
            Schema::table('portfolio_notifications', function (Blueprint $table) {
                $table->longText('meta')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolio_notifications', 'is_read')) {
            Schema::table('portfolio_notifications', function (Blueprint $table) {
                $table->tinyInteger('is_read')->default(0);
            });
        }

        if (! Schema::hasColumn('portfolio_notifications', 'created_at')) {
            Schema::table('portfolio_notifications', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
