<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `admin_payment_notifications` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admin_payment_notifications')) {
            Schema::create('admin_payment_notifications', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('type', 50)->default('portfolio');
            $table->integer('user_id');
            $table->decimal('montant', 10,2)->nullable()->default(0.00);
            $table->string('devise', 10)->nullable()->default('XOF');
            $table->string('reference', 255)->nullable()->default('');
            $table->tinyInteger('is_read')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->index(['is_read'], 'idx_is_read');
            $table->index(['created_at'], 'idx_created');
            });

            return;
        }

        if (! Schema::hasColumn('admin_payment_notifications', 'type')) {
            Schema::table('admin_payment_notifications', function (Blueprint $table) {
                $table->string('type', 50)->default('portfolio');
            });
        }

        if (! Schema::hasColumn('admin_payment_notifications', 'user_id')) {
            Schema::table('admin_payment_notifications', function (Blueprint $table) {
                $table->integer('user_id');
            });
        }

        if (! Schema::hasColumn('admin_payment_notifications', 'montant')) {
            Schema::table('admin_payment_notifications', function (Blueprint $table) {
                $table->decimal('montant', 10,2)->nullable()->default(0.00);
            });
        }

        if (! Schema::hasColumn('admin_payment_notifications', 'devise')) {
            Schema::table('admin_payment_notifications', function (Blueprint $table) {
                $table->string('devise', 10)->nullable()->default('XOF');
            });
        }

        if (! Schema::hasColumn('admin_payment_notifications', 'reference')) {
            Schema::table('admin_payment_notifications', function (Blueprint $table) {
                $table->string('reference', 255)->nullable()->default('');
            });
        }

        if (! Schema::hasColumn('admin_payment_notifications', 'is_read')) {
            Schema::table('admin_payment_notifications', function (Blueprint $table) {
                $table->tinyInteger('is_read')->default(0);
            });
        }

        if (! Schema::hasColumn('admin_payment_notifications', 'created_at')) {
            Schema::table('admin_payment_notifications', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
