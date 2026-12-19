<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités : ce que le système apprend de chaque utilisateur inscrit (spécification § 4.2 000007, 000008 ; § 11).
 *  - profils_recherche : métiers, villes, compétences, services et canaux pondérés (0 à 3), dernière visite ;
 *  - actions_journal : vue, clic, sauvegarde, candidature, masque, signale, relance (signaux d'apprentissage) ;
 *  - recherches_historique : chaque recherche tapée par un utilisateur inscrit (jamais par un compte visiteur).
 *    Sert de données pour améliorer la recherche : métiers ajoutés au profil, « Pour vous », recherches récentes,
 *    demande par pays (métiers cherchés sans offres). L'utilisateur peut vider son historique.
 * Idempotente et additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('profils_recherche')) {
            Schema::create('profils_recherche', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('user_id')->unique('uq_profil_user');
                $t->char('pays', 2)->nullable();
                $t->text('pays_ouverts')->nullable();       // JSON
                $t->text('poids')->nullable();              // JSON {metiers:{}, villes:{}, competences:{}, services:{}, canaux:{}, familles:{}}
                $t->string('niveau', 20)->nullable();
                $t->boolean('onboarding_fait')->default(false);
                $t->dateTime('derniere_visite_le')->nullable();
                $t->dateTime('maj_le')->nullable();
            });
        }
        if (! Schema::hasTable('actions_journal')) {
            Schema::create('actions_journal', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('user_id');
                $t->integer('offre_id')->nullable();
                $t->integer('chasse_id')->nullable();
                $t->string('type', 16);
                $t->dateTime('created_at')->nullable();
                $t->index(['user_id', 'created_at'], 'idx_actions_user');
                $t->index(['offre_id', 'type'], 'idx_actions_offre');
            });
        }
        if (! Schema::hasTable('recherches_historique')) {
            Schema::create('recherches_historique', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('user_id');
                $t->string('requete', 160);
                $t->string('requete_norm', 160);
                $t->char('pays', 3);
                $t->string('service', 10);
                $t->string('ville', 120)->default('');
                $t->integer('nb_resultats')->default(0);
                $t->tinyInteger('palier')->default(1);
                $t->integer('chasse_id')->nullable();
                $t->integer('clics')->default(0);
                $t->dateTime('created_at')->nullable();
                $t->index(['user_id', 'created_at'], 'idx_hist_user');
                $t->index(['pays', 'requete_norm'], 'idx_hist_pays');
            });
        }
    }

    public function down(): void
    {
    }
};
