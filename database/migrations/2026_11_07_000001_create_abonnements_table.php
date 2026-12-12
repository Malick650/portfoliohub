<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `abonnements` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('abonnements')) {
            Schema::create('abonnements', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('nom', 100);
            $table->text('description')->nullable();
            $table->decimal('prix', 10,2);
            $table->string('devise', 3)->default('XOF');
            $table->unsignedInteger('duree_jours')->comment('Durée de validité en jours (0 pour illimité)');
            $table->unsignedInteger('nombre_portfolios_max')->comment('0 pour illimité');
            $table->decimal('prix_creation_portfolio', 10,2)->default(0.00);
            $table->decimal('prix_creation_cv', 10,2)->default(500.00);
            $table->integer('nombre_cv_max')->default(0)->comment('0 = illimité');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
            $table->integer('nb_tentatives_modification')->default(0);

            });

            return;
        }

        if (! Schema::hasColumn('abonnements', 'nom')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->string('nom', 100);
            });
        }

        if (! Schema::hasColumn('abonnements', 'description')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->text('description')->nullable();
            });
        }

        if (! Schema::hasColumn('abonnements', 'prix')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->decimal('prix', 10,2);
            });
        }

        if (! Schema::hasColumn('abonnements', 'devise')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->string('devise', 3)->default('XOF');
            });
        }

        if (! Schema::hasColumn('abonnements', 'duree_jours')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->unsignedInteger('duree_jours')->comment('Durée de validité en jours (0 pour illimité)');
            });
        }

        if (! Schema::hasColumn('abonnements', 'nombre_portfolios_max')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->unsignedInteger('nombre_portfolios_max')->comment('0 pour illimité');
            });
        }

        if (! Schema::hasColumn('abonnements', 'prix_creation_portfolio')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->decimal('prix_creation_portfolio', 10,2)->default(0.00);
            });
        }

        if (! Schema::hasColumn('abonnements', 'prix_creation_cv')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->decimal('prix_creation_cv', 10,2)->default(500.00);
            });
        }

        if (! Schema::hasColumn('abonnements', 'nombre_cv_max')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->integer('nombre_cv_max')->default(0)->comment('0 = illimité');
            });
        }

        if (! Schema::hasColumn('abonnements', 'created_at')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('abonnements', 'updated_at')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();
            });
        }

        if (! Schema::hasColumn('abonnements', 'nb_tentatives_modification')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->integer('nb_tentatives_modification')->default(0);
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
