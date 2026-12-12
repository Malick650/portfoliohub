<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `broadcast_recipients` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('broadcast_recipients')) {
            Schema::create('broadcast_recipients', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('broadcast_id');
            $table->integer('user_id');
            $table->dateTime('sent_at')->useCurrent();
            $table->unique(['broadcast_id', 'user_id'], 'uq_broadcast_user');
            $table->index(['broadcast_id'], 'idx_broadcast_id');
            $table->index(['user_id'], 'idx_user_id');
            });

            return;
        }

        if (! Schema::hasColumn('broadcast_recipients', 'broadcast_id')) {
            Schema::table('broadcast_recipients', function (Blueprint $table) {
                $table->integer('broadcast_id');
            });
        }

        if (! Schema::hasColumn('broadcast_recipients', 'user_id')) {
            Schema::table('broadcast_recipients', function (Blueprint $table) {
                $table->integer('user_id');
            });
        }

        if (! Schema::hasColumn('broadcast_recipients', 'sent_at')) {
            Schema::table('broadcast_recipients', function (Blueprint $table) {
                $table->dateTime('sent_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
