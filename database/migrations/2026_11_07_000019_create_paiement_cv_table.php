<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `paiement_cv` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('paiement_cv')) {
            Schema::create('paiement_cv', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->integer('collab_user_id')->nullable();
            $table->unsignedInteger('cv_id');
            $table->string('cv_slug', 120);
            $table->decimal('montant', 12,2)->default(0.00);
            $table->string('devise', 10)->default('XOF');
            $table->string('moneroo_payment_id', 177)->nullable();
            $table->text('moneroo_token')->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('reference', 99)->nullable();
            $table->enum('statut', ['pending', 'success', 'failed', 'cancelled', 'invalidated'])->default('pending');
            $table->string('mode', 10)->default('Sandbox');
            $table->longText('metadata')->nullable();
            $table->string('ip_payeur', 45)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->index(['mode'], 'idx_paiement_cv_mode');
            });

            return;
        }

        if (! Schema::hasColumn('paiement_cv', 'user_id')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'collab_user_id')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->integer('collab_user_id')->nullable();
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'cv_id')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->unsignedInteger('cv_id');
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'cv_slug')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->string('cv_slug', 120);
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'montant')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->decimal('montant', 12,2)->default(0.00);
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'devise')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->string('devise', 10)->default('XOF');
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'moneroo_payment_id')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->string('moneroo_payment_id', 177)->nullable();
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'moneroo_token')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->text('moneroo_token')->nullable();
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'checkout_url')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->text('checkout_url')->nullable();
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'reference')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->string('reference', 99)->nullable();
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'statut')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->enum('statut', ['pending', 'success', 'failed', 'cancelled', 'invalidated'])->default('pending');
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'mode')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->string('mode', 10)->default('Sandbox');
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'metadata')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->longText('metadata')->nullable();
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'ip_payeur')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->string('ip_payeur', 45)->nullable();
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'created_at')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('paiement_cv', 'updated_at')) {
            Schema::table('paiement_cv', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
