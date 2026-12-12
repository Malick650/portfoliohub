<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Journaux des relances automatiques (créés à l'exécution par l'ancien site, désormais par migration). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cv_relance_log')) {
            Schema::create('cv_relance_log', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id');
                $table->integer('cv_id');
                $table->dateTime('sent_at')->useCurrent();
                $table->index(['user_id', 'cv_id'], 'idx_user_cv');
                $table->index('sent_at', 'idx_sent_at');
            });
        }
        if (! Schema::hasTable('portfolio_relance_log')) {
            Schema::create('portfolio_relance_log', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id');
                $table->integer('portfolio_id');
                $table->dateTime('sent_at')->useCurrent();
                $table->index(['user_id', 'portfolio_id'], 'idx_user_portfolio');
                $table->index('sent_at', 'idx_sent_at');
            });
        }
    }

    public function down(): void
    {
    }
};
