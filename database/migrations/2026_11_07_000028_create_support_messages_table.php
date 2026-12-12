<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `support_messages` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_messages')) {
            Schema::create('support_messages', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->enum('sender', ['user', 'admin'])->default('user');
            $table->text('message');
            $table->tinyInteger('is_read')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->tinyInteger('email_sent')->default(0);
            $table->index(['user_id'], 'idx_user_id');
            $table->index(['is_read'], 'idx_is_read');
            $table->index(['created_at'], 'idx_created_at');
            });

            return;
        }

        if (! Schema::hasColumn('support_messages', 'user_id')) {
            Schema::table('support_messages', function (Blueprint $table) {
                $table->integer('user_id');
            });
        }

        if (! Schema::hasColumn('support_messages', 'sender')) {
            Schema::table('support_messages', function (Blueprint $table) {
                $table->enum('sender', ['user', 'admin'])->default('user');
            });
        }

        if (! Schema::hasColumn('support_messages', 'message')) {
            Schema::table('support_messages', function (Blueprint $table) {
                $table->text('message');
            });
        }

        if (! Schema::hasColumn('support_messages', 'is_read')) {
            Schema::table('support_messages', function (Blueprint $table) {
                $table->tinyInteger('is_read')->default(0);
            });
        }

        if (! Schema::hasColumn('support_messages', 'created_at')) {
            Schema::table('support_messages', function (Blueprint $table) {
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('support_messages', 'email_sent')) {
            Schema::table('support_messages', function (Blueprint $table) {
                $table->tinyInteger('email_sent')->default(0);
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
