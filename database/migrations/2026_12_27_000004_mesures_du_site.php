<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Mesures du centre de commandement (D-095) : appels à l'IA, temps de chaque page, erreurs regroupées. Aucun contenu d'utilisateur. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mesures_ia')) {
            Schema::create('mesures_ia', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('service', 40);
                $t->string('modele', 120);
                $t->string('cle', 60)->nullable();                 // nom de la clé dans Administration › API, jamais la clé
                $t->string('mode', 12)->default('gratuit');        // gratuit, optimise
                $t->boolean('ok');
                $t->string('raison', 40)->nullable();
                $t->unsignedInteger('duree_ms')->default(0);
                $t->unsignedInteger('jetons')->default(0);
                $t->decimal('cout', 12, 6)->default(0);
                $t->dateTime('created_at')->index();
            });
        }
        if (! Schema::hasTable('mesures_pages')) {
            Schema::create('mesures_pages', function (Blueprint $t) {
                $t->id();
                $t->dateTime('heure');
                $t->string('page', 150);
                $t->unsignedInteger('nb')->default(0);
                $t->unsignedBigInteger('ms')->default(0);          // temps du serveur, cumulé
                $t->unsignedInteger('ms_max')->default(0);
                $t->unsignedInteger('lentes')->default(0);
                $t->unsignedInteger('erreurs')->default(0);
                $t->unsignedInteger('nb_vu')->default(0);          // chargements complets mesurés chez les visiteurs
                $t->unsignedBigInteger('ms_vu')->default(0);
                $t->unsignedInteger('ms_vu_max')->default(0);
                $t->unique(['heure', 'page']);
            });
        }
        if (! Schema::hasTable('erreurs_site')) {
            Schema::create('erreurs_site', function (Blueprint $t) {
                $t->id();
                $t->char('cle', 40)->unique();
                $t->string('origine', 12)->default('serveur');     // serveur, navigateur
                $t->string('message', 300);
                $t->string('lieu', 200)->nullable();
                $t->string('page', 190)->nullable();
                $t->unsignedInteger('nb')->default(1);
                $t->dateTime('premiere');
                $t->dateTime('derniere')->index();
                $t->dateTime('corrigee_le')->nullable();
            });
        }
    }

    public function down(): void {}
};
