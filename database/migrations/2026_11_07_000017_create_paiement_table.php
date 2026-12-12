<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `paiement` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('paiement')) {
            Schema::create('paiement', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->integer('collab_user_id')->nullable();
            $table->unsignedInteger('portfolio_id');
            $table->string('portfolio_slug', 100);
            $table->decimal('montant', 12,2);
            $table->string('devise', 10)->default('XOF');
            $table->string('moneroo_payment_id', 200)->nullable();
            $table->string('moneroo_token', 500)->nullable();
            $table->string('checkout_url', 1000)->nullable();
            $table->enum('statut', ['pending', 'success', 'failed', 'cancelled'])->default('pending');
            $table->string('mode', 10)->default('Sandbox');
            $table->longText('metadata')->nullable();
            $table->string('ip_payeur', 45)->nullable();
            $table->string('reference', 100)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index(['mode'], 'idx_paiement_mode');
            });

            return;
        }

        if (! Schema::hasColumn('paiement', 'user_id')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
            });
        }

        if (! Schema::hasColumn('paiement', 'collab_user_id')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->integer('collab_user_id')->nullable();
            });
        }

        if (! Schema::hasColumn('paiement', 'portfolio_id')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->unsignedInteger('portfolio_id');
            });
        }

        if (! Schema::hasColumn('paiement', 'portfolio_slug')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->string('portfolio_slug', 100);
            });
        }

        if (! Schema::hasColumn('paiement', 'montant')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->decimal('montant', 12,2);
            });
        }

        if (! Schema::hasColumn('paiement', 'devise')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->string('devise', 10)->default('XOF');
            });
        }

        if (! Schema::hasColumn('paiement', 'moneroo_payment_id')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->string('moneroo_payment_id', 200)->nullable();
            });
        }

        if (! Schema::hasColumn('paiement', 'moneroo_token')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->string('moneroo_token', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('paiement', 'checkout_url')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->string('checkout_url', 1000)->nullable();
            });
        }

        if (! Schema::hasColumn('paiement', 'statut')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->enum('statut', ['pending', 'success', 'failed', 'cancelled'])->default('pending');
            });
        }

        if (! Schema::hasColumn('paiement', 'mode')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->string('mode', 10)->default('Sandbox');
            });
        }

        if (! Schema::hasColumn('paiement', 'metadata')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->longText('metadata')->nullable();
            });
        }

        if (! Schema::hasColumn('paiement', 'ip_payeur')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->string('ip_payeur', 45)->nullable();
            });
        }

        if (! Schema::hasColumn('paiement', 'reference')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->string('reference', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('paiement', 'created_at')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('paiement', 'updated_at')) {
            Schema::table('paiement', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
