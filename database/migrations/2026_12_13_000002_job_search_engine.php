<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moteur de recherche d'offres (spécification du moteur d'offres, phase 1) :
 *  - job_offers : pays, logo, origine (manuel | serpapi | whatsapp), identifiant externe ;
 *  - job_searches : recherches déjà faites (mots + pays + lieu) pour ne pas repayer un appel tant que le cache est valide,
 *    et repartir de la page suivante (next_token) quand on la refait ;
 *  - api_usage_daily : nombre d'appels par service et par jour (plafonds de l'administration).
 * Idempotent, additif : aucune donnée existante n'est modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('job_offers')) {
            foreach ([
                'pays' => fn (Blueprint $t) => $t->char('pays', 2)->nullable(),
                'logo' => fn (Blueprint $t) => $t->string('logo', 600)->nullable(),
                'origine' => fn (Blueprint $t) => $t->string('origine', 20)->default('manuel'),
                'external_id' => fn (Blueprint $t) => $t->string('external_id', 191)->nullable(),
            ] as $col => $def) {
                if (! Schema::hasColumn('job_offers', $col)) {
                    Schema::table('job_offers', function (Blueprint $t) use ($def) {
                        $def($t);
                    });
                }
            }
        }
        if (! Schema::hasTable('job_searches')) {
            Schema::create('job_searches', function (Blueprint $t) {
                $t->increments('id');
                $t->string('q_norm', 160);
                $t->char('pays', 2);
                $t->string('lieu_norm', 120)->default('');
                $t->integer('runs')->default(0);
                $t->integer('results')->default(0);
                $t->text('next_token')->nullable();
                $t->dateTime('last_run')->nullable();
                $t->unique(['q_norm', 'pays', 'lieu_norm'], 'uq_job_search');
            });
        }
        // Répertoire de sites par pays : chaque domaine où une offre a été trouvée est gardé ; les sites qui rapportent sont
        // interrogés en priorité (site:), les autres sont exclus des recherches de découverte (-site:) pour en trouver de nouveaux.
        if (! Schema::hasTable('job_sites')) {
            Schema::create('job_sites', function (Blueprint $t) {
                $t->increments('id');
                $t->string('domain', 191);
                $t->char('pays', 2);
                $t->string('statut', 12)->default('candidat');   // candidat | actif | pause
                $t->integer('offers')->default(0);
                $t->integer('queries')->default(0);
                $t->integer('empty_runs')->default(0);
                $t->dateTime('last_seen')->nullable();
                $t->dateTime('last_query')->nullable();
                $t->unique(['domain', 'pays'], 'uq_job_site');
            });
        }
        if (! Schema::hasTable('api_usage_daily')) {
            Schema::create('api_usage_daily', function (Blueprint $t) {
                $t->string('provider', 40);
                $t->date('day');
                $t->integer('calls')->default(0);
                $t->integer('errors')->default(0);
                $t->primary(['provider', 'day']);
            });
        }
    }

    public function down(): void
    {
    }
};
