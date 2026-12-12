<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `security_rate_limit` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('security_rate_limit')) {
            Schema::create('security_rate_limit', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('action', 50);
            $table->string('identifier', 191);
            $table->integer('attempts')->default(1);
            $table->dateTime('first_attempt_at')->useCurrent();
            $table->dateTime('last_attempt_at')->useCurrent();
            $table->dateTime('blocked_until')->nullable();
            $table->unique(['action', 'identifier'], 'uq_action_identifier');
            $table->index(['blocked_until'], 'idx_blocked_until');
            });

            return;
        }

        if (! Schema::hasColumn('security_rate_limit', 'action')) {
            Schema::table('security_rate_limit', function (Blueprint $table) {
                $table->string('action', 50);
            });
        }

        if (! Schema::hasColumn('security_rate_limit', 'identifier')) {
            Schema::table('security_rate_limit', function (Blueprint $table) {
                $table->string('identifier', 191);
            });
        }

        if (! Schema::hasColumn('security_rate_limit', 'attempts')) {
            Schema::table('security_rate_limit', function (Blueprint $table) {
                $table->integer('attempts')->default(1);
            });
        }

        if (! Schema::hasColumn('security_rate_limit', 'first_attempt_at')) {
            Schema::table('security_rate_limit', function (Blueprint $table) {
                $table->dateTime('first_attempt_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('security_rate_limit', 'last_attempt_at')) {
            Schema::table('security_rate_limit', function (Blueprint $table) {
                $table->dateTime('last_attempt_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('security_rate_limit', 'blocked_until')) {
            Schema::table('security_rate_limit', function (Blueprint $table) {
                $table->dateTime('blocked_until')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
