<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `cv_templates` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cv_templates')) {
            Schema::create('cv_templates', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nom', 20);
            $table->string('slug', 70);
            $table->string('file_path', 177);
            $table->string('preview_img', 44)->nullable();
            $table->string('description', 255)->nullable();
            $table->tinyInteger('is_active')->default(1);
            $table->integer('abonnement_id')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['slug'], 'slug');
            });

            return;
        }

        if (! Schema::hasColumn('cv_templates', 'nom')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->string('nom', 20);
            });
        }

        if (! Schema::hasColumn('cv_templates', 'slug')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->string('slug', 70);
            });
        }

        if (! Schema::hasColumn('cv_templates', 'file_path')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->string('file_path', 177);
            });
        }

        if (! Schema::hasColumn('cv_templates', 'preview_img')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->string('preview_img', 44)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_templates', 'description')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->string('description', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('cv_templates', 'is_active')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->tinyInteger('is_active')->default(1);
            });
        }

        if (! Schema::hasColumn('cv_templates', 'abonnement_id')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->integer('abonnement_id')->nullable();
            });
        }

        if (! Schema::hasColumn('cv_templates', 'created_at')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('cv_templates', 'updated_at')) {
            Schema::table('cv_templates', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
