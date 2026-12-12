<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `portfolios` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('portfolios')) {
            Schema::create('portfolios', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('template_id');
            $table->string('slug', 100);
            $table->string('prenom', 100)->default('');
            $table->string('nom', 30)->default('');
            $table->string('titre', 200)->default('');
            $table->string('localisation', 150)->nullable();
            $table->text('bio')->nullable();
            $table->string('photo_path', 500)->nullable();
            $table->unsignedSmallInteger('nb_projets')->nullable()->default(0);
            $table->unsignedSmallInteger('nb_clients')->nullable()->default(0);
            $table->unsignedSmallInteger('nb_annees')->nullable()->default(0);
            $table->string('stat_custom', 100)->nullable();
            $table->longText('competences')->nullable();
            $table->longText('langues')->nullable();
            $table->string('email', 191)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('telephone', 30)->nullable();
            $table->string('facebook', 255)->nullable();
            $table->string('instagram', 255)->nullable();
            $table->string('linkedin', 255)->nullable();
            $table->longText('pourquoi_moi')->nullable();
            $table->longText('formations')->nullable();
            $table->longText('experiences')->nullable();
            $table->longText('projets')->nullable();
            $table->longText('services')->nullable();
            $table->longText('formations_proposees')->nullable();
            $table->tinyInteger('est_publie')->default(0);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->integer('nb_modifications')->default(0);
            $table->longText('temoignages')->nullable()->comment('JSON array of client testimonials (premium plan only)');
            $table->longText('faq')->nullable()->comment('JSON array of FAQ items (premium plan only)');
            $table->tinyInteger('desactive_admin')->default(0);
            $table->longText('section_titles')->nullable();
            $table->longText('section_order')->nullable();

            });

            return;
        }

        if (! Schema::hasColumn('portfolios', 'user_id')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
            });
        }

        if (! Schema::hasColumn('portfolios', 'template_id')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->unsignedInteger('template_id');
            });
        }

        if (! Schema::hasColumn('portfolios', 'slug')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('slug', 100);
            });
        }

        if (! Schema::hasColumn('portfolios', 'prenom')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('prenom', 100)->default('');
            });
        }

        if (! Schema::hasColumn('portfolios', 'nom')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('nom', 30)->default('');
            });
        }

        if (! Schema::hasColumn('portfolios', 'titre')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('titre', 200)->default('');
            });
        }

        if (! Schema::hasColumn('portfolios', 'localisation')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('localisation', 150)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'bio')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->text('bio')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'photo_path')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('photo_path', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'nb_projets')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->unsignedSmallInteger('nb_projets')->nullable()->default(0);
            });
        }

        if (! Schema::hasColumn('portfolios', 'nb_clients')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->unsignedSmallInteger('nb_clients')->nullable()->default(0);
            });
        }

        if (! Schema::hasColumn('portfolios', 'nb_annees')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->unsignedSmallInteger('nb_annees')->nullable()->default(0);
            });
        }

        if (! Schema::hasColumn('portfolios', 'stat_custom')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('stat_custom', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'competences')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('competences')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'langues')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('langues')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'email')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('email', 191)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'whatsapp')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('whatsapp', 30)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'telephone')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('telephone', 30)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'facebook')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('facebook', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'instagram')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('instagram', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'linkedin')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->string('linkedin', 255)->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'pourquoi_moi')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('pourquoi_moi')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'formations')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('formations')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'experiences')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('experiences')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'projets')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('projets')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'services')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('services')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'formations_proposees')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('formations_proposees')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'est_publie')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->tinyInteger('est_publie')->default(0);
            });
        }

        if (! Schema::hasColumn('portfolios', 'created_at')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('portfolios', 'updated_at')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasColumn('portfolios', 'nb_modifications')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->integer('nb_modifications')->default(0);
            });
        }

        if (! Schema::hasColumn('portfolios', 'temoignages')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('temoignages')->nullable()->comment('JSON array of client testimonials (premium plan only)');
            });
        }

        if (! Schema::hasColumn('portfolios', 'faq')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('faq')->nullable()->comment('JSON array of FAQ items (premium plan only)');
            });
        }

        if (! Schema::hasColumn('portfolios', 'desactive_admin')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->tinyInteger('desactive_admin')->default(0);
            });
        }

        if (! Schema::hasColumn('portfolios', 'section_titles')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('section_titles')->nullable();
            });
        }

        if (! Schema::hasColumn('portfolios', 'section_order')) {
            Schema::table('portfolios', function (Blueprint $table) {
                $table->longText('section_order')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
