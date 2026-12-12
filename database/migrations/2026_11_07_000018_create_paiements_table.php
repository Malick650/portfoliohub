<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table `paiements` — migration idempotente.
 *  - table absente  : elle est créée ;
 *  - table présente : seules les colonnes manquantes sont ajoutées (aucune donnée touchée).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('paiements')) {
            Schema::create('paiements', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('prenom', 30);
            $table->string('nom', 30);
            $table->unsignedInteger('abonnement_id');
            $table->unsignedInteger('moyen_paiement_id');
            $table->string('reference', 100);
            $table->decimal('montant', 12,2);
            $table->string('devise', 10)->default('XOF');
            $table->enum('mode', ['Sandbox', 'Live']);
            $table->enum('statut', ['en_attente', 'succes', 'echec', 'expire'])->default('en_attente');
            $table->longText('metadata')->nullable();
            $table->dateTime('date_paiement')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            });

            return;
        }

        if (! Schema::hasColumn('paiements', 'user_id')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->unsignedInteger('user_id');
            });
        }

        if (! Schema::hasColumn('paiements', 'prenom')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->string('prenom', 30);
            });
        }

        if (! Schema::hasColumn('paiements', 'nom')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->string('nom', 30);
            });
        }

        if (! Schema::hasColumn('paiements', 'abonnement_id')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->unsignedInteger('abonnement_id');
            });
        }

        if (! Schema::hasColumn('paiements', 'moyen_paiement_id')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->unsignedInteger('moyen_paiement_id');
            });
        }

        if (! Schema::hasColumn('paiements', 'reference')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->string('reference', 100);
            });
        }

        if (! Schema::hasColumn('paiements', 'montant')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->decimal('montant', 12,2);
            });
        }

        if (! Schema::hasColumn('paiements', 'devise')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->string('devise', 10)->default('XOF');
            });
        }

        if (! Schema::hasColumn('paiements', 'mode')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->enum('mode', ['Sandbox', 'Live']);
            });
        }

        if (! Schema::hasColumn('paiements', 'statut')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->enum('statut', ['en_attente', 'succes', 'echec', 'expire'])->default('en_attente');
            });
        }

        if (! Schema::hasColumn('paiements', 'metadata')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->longText('metadata')->nullable();
            });
        }

        if (! Schema::hasColumn('paiements', 'date_paiement')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->dateTime('date_paiement')->nullable();
            });
        }

        if (! Schema::hasColumn('paiements', 'created_at')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasColumn('paiements', 'updated_at')) {
            Schema::table('paiements', function (Blueprint $table) {
                $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime jamais de données de production.
    }
};
