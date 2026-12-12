<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `job_offers` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_offers')) {
            Schema::create('job_offers', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('source_id')->nullable();
            $table->string('titre', 255);
            $table->string('employeur', 255)->nullable();
            $table->string('lieu', 255)->nullable();
            $table->string('type_contrat', 40)->nullable();
            $table->string('domaine', 120)->nullable();
            $table->tinyInteger('niveau_etudes')->nullable();
            $table->tinyInteger('experience_min')->nullable();
            $table->text('competences')->nullable();
            $table->text('langues')->nullable();
            $table->text('description')->nullable();
            $table->string('lien_source', 600)->nullable();
            $table->tinyInteger('teletravail')->default(0);
            $table->date('date_publication')->nullable();
            $table->date('date_limite')->nullable();
            $table->string('statut', 12)->default('actif');
            $table->char('empreinte', 40);
            $table->integer('created_by')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->unique(['empreinte'], 'uq_empreinte');
            $table->index(['statut'], 'idx_statut');
            $table->index(['date_limite'], 'idx_limite');
            $table->index(['source_id'], 'idx_source');
            });

            return;
        }

        if (! Schema::hasColumn('job_offers', 'source_id')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->integer('source_id')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'titre')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->string('titre', 255);
            });
        }

        if (! Schema::hasColumn('job_offers', 'employeur')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->string('employeur', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'lieu')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->string('lieu', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'type_contrat')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->string('type_contrat', 40)->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'domaine')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->string('domaine', 120)->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'niveau_etudes')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->tinyInteger('niveau_etudes')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'experience_min')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->tinyInteger('experience_min')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'competences')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->text('competences')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'langues')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->text('langues')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'description')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->text('description')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'lien_source')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->string('lien_source', 600)->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'teletravail')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->tinyInteger('teletravail')->default(0);
            });
        }

        if (! Schema::hasColumn('job_offers', 'date_publication')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->date('date_publication')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'date_limite')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->date('date_limite')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'statut')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->string('statut', 12)->default('actif');
            });
        }

        if (! Schema::hasColumn('job_offers', 'empreinte')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->char('empreinte', 40);
            });
        }

        if (! Schema::hasColumn('job_offers', 'created_by')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->integer('created_by')->nullable();
            });
        }

        if (! Schema::hasColumn('job_offers', 'created_at')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('job_offers', 'updated_at')) {
            Schema::table('job_offers', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
