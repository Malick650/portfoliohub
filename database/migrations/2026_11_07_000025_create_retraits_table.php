<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `retraits` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('retraits')) {
            Schema::create('retraits', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('reference', 255);
            $table->decimal('montant', 12,2);
            $table->string('devise', 10)->default('XOF');
            $table->string('mode', 20)->default('sandbox');
            $table->string('methode', 50);
            $table->string('destinataire_nom', 255)->nullable();
            $table->string('destinataire_email', 255)->nullable();
            $table->string('destinataire_msisdn', 30)->nullable();
            $table->string('description', 255)->nullable();
            $table->string('statut', 20)->default('pending');
            $table->string('moneroo_payout_id', 255)->nullable();
            $table->string('moneroo_token', 255)->nullable();
            $table->text('metadata')->nullable();
            $table->string('motif_echec', 255)->nullable();
            $table->integer('admin_id')->nullable();
            $table->string('admin_nom', 255)->nullable();
            $table->string('ip_admin', 64)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->dateTime('processed_at')->nullable();
            $table->index(['statut'], 'idx_statut');
            $table->index(['mode'], 'idx_mode');
            $table->index(['created_at'], 'idx_created');
            $table->index(['moneroo_payout_id'], 'idx_moneroo_payout_id');
            });

            return;
        }

        if (! Schema::hasColumn('retraits', 'reference')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('reference', 255);
            });
        }

        if (! Schema::hasColumn('retraits', 'montant')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->decimal('montant', 12,2);
            });
        }

        if (! Schema::hasColumn('retraits', 'devise')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('devise', 10)->default('XOF');
            });
        }

        if (! Schema::hasColumn('retraits', 'mode')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('mode', 20)->default('sandbox');
            });
        }

        if (! Schema::hasColumn('retraits', 'methode')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('methode', 50);
            });
        }

        if (! Schema::hasColumn('retraits', 'destinataire_nom')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('destinataire_nom', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'destinataire_email')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('destinataire_email', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'destinataire_msisdn')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('destinataire_msisdn', 30)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'description')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('description', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'statut')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('statut', 20)->default('pending');
            });
        }

        if (! Schema::hasColumn('retraits', 'moneroo_payout_id')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('moneroo_payout_id', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'moneroo_token')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('moneroo_token', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'metadata')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->text('metadata')->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'motif_echec')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('motif_echec', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'admin_id')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->integer('admin_id')->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'admin_nom')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('admin_nom', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'ip_admin')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->string('ip_admin', 64)->nullable();
            });
        }

        if (! Schema::hasColumn('retraits', 'created_at')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('retraits', 'updated_at')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasColumn('retraits', 'processed_at')) {
            Schema::table('retraits', function (Blueprint $table) {
                $table->dateTime('processed_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
