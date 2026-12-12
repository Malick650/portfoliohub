<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `templates` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('templates')) {
            Schema::create('templates', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nom', 150);
            $table->string('file_path', 300)->nullable();
            $table->unsignedTinyInteger('abonnement_id')->nullable();
            $table->unsignedInteger('nb_utilisations')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
            $table->integer('is_active');
            $table->unique(['nom'], 'uq_template_nom');
            $table->index(['abonnement_id'], 'fk_template_abonnement');
            });

            return;
        }

        if (! Schema::hasColumn('templates', 'nom')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->string('nom', 150);
            });
        }

        if (! Schema::hasColumn('templates', 'file_path')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->string('file_path', 300)->nullable();
            });
        }

        if (! Schema::hasColumn('templates', 'abonnement_id')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->unsignedTinyInteger('abonnement_id')->nullable();
            });
        }

        if (! Schema::hasColumn('templates', 'nb_utilisations')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->unsignedInteger('nb_utilisations')->default(0);
            });
        }

        if (! Schema::hasColumn('templates', 'created_at')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('templates', 'updated_at')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasColumn('templates', 'is_active')) {
            Schema::table('templates', function (Blueprint $table) {
                $table->integer('is_active');
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
