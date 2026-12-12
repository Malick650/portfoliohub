<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `moyens_paiements` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('moyens_paiements')) {
            Schema::create('moyens_paiements', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('nom', 100);
            $table->enum('mode', ['Sandbox', 'Live']);
            $table->text('cle_live')->nullable();
            $table->text('cle_sandbox')->nullable();
            $table->tinyInteger('active')->nullable()->default(1);
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            });

            return;
        }

        if (! Schema::hasColumn('moyens_paiements', 'nom')) {
            Schema::table('moyens_paiements', function (Blueprint $table) {
                $table->string('nom', 100);
            });
        }

        if (! Schema::hasColumn('moyens_paiements', 'mode')) {
            Schema::table('moyens_paiements', function (Blueprint $table) {
                $table->enum('mode', ['Sandbox', 'Live']);
            });
        }

        if (! Schema::hasColumn('moyens_paiements', 'cle_live')) {
            Schema::table('moyens_paiements', function (Blueprint $table) {
                $table->text('cle_live')->nullable();
            });
        }

        if (! Schema::hasColumn('moyens_paiements', 'cle_sandbox')) {
            Schema::table('moyens_paiements', function (Blueprint $table) {
                $table->text('cle_sandbox')->nullable();
            });
        }

        if (! Schema::hasColumn('moyens_paiements', 'active')) {
            Schema::table('moyens_paiements', function (Blueprint $table) {
                $table->tinyInteger('active')->nullable()->default(1);
            });
        }

        if (! Schema::hasColumn('moyens_paiements', 'created_at')) {
            Schema::table('moyens_paiements', function (Blueprint $table) {
                $table->timestamp('created_at')->nullable()->useCurrent();
            });
        }

        if (! Schema::hasColumn('moyens_paiements', 'updated_at')) {
            Schema::table('moyens_paiements', function (Blueprint $table) {
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
