<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `cv` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cv')) {
            Schema::create('cv', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('template_id')->nullable();
            $table->unsignedInteger('portfolio_id')->nullable();
            $table->string('slug', 100);
            $table->string('prenom', 100)->nullable();
            $table->string('nom', 100)->nullable();
            $table->string('titre_poste', 255)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('telephone', 60)->nullable();
            $table->string('whatsapp', 60)->nullable();
            $table->string('localisation', 255)->nullable();
            $table->string('nationalite', 100)->nullable();
            $table->date('date_naissance')->nullable();
            $table->string('lieu_naissance', 200)->nullable();
            $table->string('genre', 20)->nullable();
            $table->string('situation_matrimoniale', 30)->nullable();
            $table->text('profil_resume')->nullable();
            $table->text('objectif_professionnel')->nullable();
            $table->string('linkedin', 255)->nullable();
            $table->string('github', 255)->nullable();
            $table->string('portfolio_url', 255)->nullable();
            $table->string('site_web', 255)->nullable();
            $table->longText('competences')->nullable();
            $table->longText('langues')->nullable();
            $table->longText('formations')->nullable();
            $table->longText('experiences')->nullable();
            $table->longText('projets')->nullable();
            $table->longText('certifications')->nullable();
            $table->longText('centres_interet')->nullable();
            $table->longText('references_pro')->nullable();
            $table->string('photo_path', 512)->nullable();
            $table->tinyInteger('est_publie')->default(0);
            $table->integer('nb_modifications')->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->tinyInteger('desactive_admin')->default(0);
            $table->unique(['slug'], 'uk_cv_slug');
            $table->index(['user_id'], 'idx_cv_user_id');
            $table->index(['est_publie'], 'idx_cv_est_publie');
            $table->index(['template_id'], 'idx_cv_template_id');
            });

            return;
        }

        if (! Schema::hasColumn('cv', 'user_id')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
            });
        }

        if (! Schema::hasColumn('cv', 'template_id')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->unsignedInteger('template_id')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'portfolio_id')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->unsignedInteger('portfolio_id')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'slug')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('slug', 100);
            });
        }

        if (! Schema::hasColumn('cv', 'prenom')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('prenom', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'nom')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('nom', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'titre_poste')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('titre_poste', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'email')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('email', 191)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'telephone')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('telephone', 60)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'whatsapp')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('whatsapp', 60)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'localisation')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('localisation', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'nationalite')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('nationalite', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'date_naissance')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->date('date_naissance')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'lieu_naissance')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('lieu_naissance', 200)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'genre')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('genre', 20)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'situation_matrimoniale')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('situation_matrimoniale', 30)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'profil_resume')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->text('profil_resume')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'objectif_professionnel')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->text('objectif_professionnel')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'linkedin')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('linkedin', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'github')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('github', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'portfolio_url')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('portfolio_url', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'site_web')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('site_web', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'competences')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('competences')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'langues')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('langues')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'formations')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('formations')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'experiences')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('experiences')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'projets')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('projets')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'certifications')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('certifications')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'centres_interet')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('centres_interet')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'references_pro')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->longText('references_pro')->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'photo_path')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->string('photo_path', 512)->nullable();
            });
        }

        if (! Schema::hasColumn('cv', 'est_publie')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->tinyInteger('est_publie')->default(0);
            });
        }

        if (! Schema::hasColumn('cv', 'nb_modifications')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->integer('nb_modifications')->default(0);
            });
        }

        if (! Schema::hasColumn('cv', 'created_at')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('cv', 'updated_at')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasColumn('cv', 'desactive_admin')) {
            Schema::table('cv', function (Blueprint $table) {
                $table->tinyInteger('desactive_admin')->default(0);
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
