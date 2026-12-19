<?php

use App\Services\Jobs\JobSearchEngine;
use App\Services\Jobs\Sites\Repertoire;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Détecteur d'opportunités, lot 2 : répertoire des sources (spécification § 4.2 « 000002 » et § 7.9.3).
 *  - sources : sources de travail (sites web, ATS, groupes, chaînes…) par pays × service, avec leur rendement,
 *    leur fiabilité et, pour la lecture directe gratuite, leur configuration (page de liste, motif des liens, ATS, ETag) ;
 *  - sources_observees : tout ce qui a été VU dans les réponses déjà payées et les pages lues, avant vérification
 *    (la table sources reste propre : « plus de domaine inscrit parce qu'il a été vu ») ;
 *  - chasses.observations / chasses.verifications : plafonds par chasse (200 observations, 10 vérifications).
 * Les lignes de job_sites (ancien répertoire), les sites de départ et les pages de liste déjà connues sont recopiées
 * une fois (insertOrIgnore : rien n'est jamais écrasé ni supprimé). Idempotente et additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sources')) {
            Schema::create('sources', function (Blueprint $t) {
                $t->increments('id');
                $t->string('canal', 16)->index('idx_src_canal');   // web | facebook | linkedin | telegram | x | instagram | tiktok
                $t->string('identifiant', 255);                    // domaine, groupe, chaîne, entreprise, « greenhouse:acme »
                $t->string('url', 600)->nullable();
                $t->char('pays', 2)->index('idx_src_pays');
                $t->string('service', 10)->index('idx_src_service');
                $t->string('famille', 40)->nullable();
                $t->string('type', 16)->default('inconnu');        // job_board, carriere, ats, ong, universite, groupe, page, chaine, rss, institution
                $t->string('origine', 16)->default('decouverte');  // depart, decouverte, eclaireur, admin, linkedin
                $t->string('statut', 12)->default('candidat');     // candidat, actif, pause, rejete
                $t->boolean('lecture_directe')->default(false);
                $t->text('config_lecture')->nullable();            // JSON : url_liste, motif_lien, ats, etags
                $t->integer('requetes')->default(0);
                $t->integer('resultats')->default(0);
                $t->integer('offres_valides')->default(0);
                $t->integer('clics')->default(0);
                $t->integer('sauvegardes')->default(0);
                $t->integer('candidatures')->default(0);
                $t->decimal('rendement', 6, 3)->default(0);
                $t->decimal('fiabilite', 5, 2)->default(50);
                $t->integer('passages_vides')->default(0);
                $t->dateTime('derniere_offre_le')->nullable();
                $t->dateTime('derniere_visite_le')->nullable();
                $t->dateTime('prochain_reexamen_le')->nullable();
                $t->timestamps();
                $t->unique(['canal', 'identifiant', 'pays', 'service'], 'uq_source');
                $t->index(['pays', 'service', 'statut'], 'idx_src_pss');
            });
        }

        if (! Schema::hasTable('sources_observees')) {
            Schema::create('sources_observees', function (Blueprint $t) {
                $t->increments('id');
                $t->string('canal', 16);
                $t->string('identifiant', 255);
                $t->string('url_exemple', 600)->nullable();
                $t->char('pays', 2);
                $t->string('service', 10);
                $t->string('type', 16)->default('inconnu');
                $t->text('familles')->nullable();                  // JSON : {"btp": 3, "sante": 1}
                $t->string('vue_par', 16)->default('google');      // google_jobs, google, lecture, telegram, whatsapp, eclaireur
                $t->integer('apparitions')->default(0);
                $t->integer('apparitions_signal')->default(0);
                $t->integer('requetes_distinctes')->default(0);
                $t->integer('derniere_chasse_id')->nullable();
                $t->integer('offres_valides')->default(0);
                $t->decimal('score_candidat', 5, 3)->default(0);
                $t->dateTime('premiere_vue_le')->nullable();
                $t->dateTime('derniere_vue_le')->nullable();
                $t->string('statut', 16)->default('observee');     // observee, en_verification, promue, rejetee
                $t->string('motif_rejet', 60)->nullable();
                $t->dateTime('rejetee_le')->nullable();
                $t->unique(['canal', 'identifiant', 'pays', 'service'], 'uq_src_obs');
                $t->index(['pays', 'service', 'statut', 'score_candidat'], 'idx_src_obs_score');
            });
        }

        if (Schema::hasTable('chasses')) {
            foreach (['observations', 'verifications'] as $col) {
                if (! Schema::hasColumn('chasses', $col)) {
                    Schema::table('chasses', fn (Blueprint $t) => $t->integer($col)->default(0));
                }
            }
        }

        $this->recopier();
    }

    /** Ancien répertoire, sites de départ et pages de liste connues → sources (une fois, sans rien écraser). */
    private function recopier(): void
    {
        $lignes = [];
        $ajout = function (string $dom, string $pays, string $service, array $extra = []) use (&$lignes) {
            $dom = strtolower(preg_replace('/^www\./', '', trim($dom)) ?? '');
            if ($dom === '' || strlen($pays) !== 2) {
                return;
            }
            $cle = $dom . '|' . $pays . '|' . $service;
            $lignes[$cle] = array_merge($lignes[$cle] ?? [
                'canal' => 'web', 'identifiant' => mb_substr($dom, 0, 255), 'url' => 'https://' . $dom . '/', 'pays' => strtoupper($pays), 'service' => $service,
                'type' => 'job_board', 'origine' => 'depart', 'statut' => 'actif', 'lecture_directe' => false, 'config_lecture' => null,
                'created_at' => now(), 'updated_at' => now(),
            ], $extra);
        };
        if (Schema::hasTable('job_sites')) {
            $cat = Schema::hasColumn('job_sites', 'categorie');
            $path = Schema::hasColumn('job_sites', 'jobs_path');
            foreach (DB::table('job_sites')->get() as $s) {
                $service = $cat && in_array((string) ($s->categorie ?? ''), ['emploi', 'stage', 'bourse'], true) ? (string) $s->categorie : 'emploi';
                $ajout((string) $s->domain, (string) $s->pays, $service, [
                    'origine' => 'decouverte', 'statut' => in_array($s->statut, ['actif', 'candidat', 'pause'], true) ? $s->statut : 'candidat',
                    'requetes' => (int) $s->queries, 'offres_valides' => (int) $s->offers, 'passages_vides' => (int) $s->empty_runs,
                    'derniere_offre_le' => $s->last_seen, 'derniere_visite_le' => $s->last_query,
                    'config_lecture' => $path && ! empty($s->jobs_path) ? json_encode(['chemin_offres' => (string) $s->jobs_path]) : null,
                ]);
            }
        }
        $pays = array_keys(JobSearchEngine::LOCATIONS);
        foreach ($pays as $p) {
            foreach (['emploi', 'stage', 'bourse'] as $sv) {
                foreach (Repertoire::depart($p, $sv) as $d) {
                    $ajout($d, $p, $sv, ['origine' => 'depart', 'type' => $sv === 'bourse' ? 'institution' : 'job_board']);
                }
            }
        }
        foreach (JobSearchEngine::SEED_SITES as $p => $doms) {
            foreach ($doms as $d) {
                $ajout($d, $p, 'emploi', ['origine' => 'depart']);
            }
        }
        foreach (JobSearchEngine::LISTING_URLS as $p => $urls) {
            foreach ($urls as $u) {
                $d = (string) parse_url($u, PHP_URL_HOST);
                $ajout($d, $p, 'emploi', ['origine' => 'depart', 'statut' => 'actif', 'lecture_directe' => true, 'config_lecture' => json_encode(['url_liste' => $u])]);
            }
        }
        $agreg = (array) config('opportunites.agregateurs', []);
        $lignes = array_filter($lignes, function ($l) use ($agreg) {
            foreach ($agreg as $a) {
                if ($l['identifiant'] === $a || str_ends_with($l['identifiant'], '.' . $a)) {
                    return false;   // correction 4 : un agrégateur n'est jamais une source
                }
            }

            return true;
        });
        // colonnes identiques pour toutes les lignes d'un même insert
        $cols = ['requetes' => 0, 'offres_valides' => 0, 'passages_vides' => 0, 'derniere_offre_le' => null, 'derniere_visite_le' => null];
        foreach (array_chunk(array_values($lignes), 200) as $lot) {
            DB::table('sources')->insertOrIgnore(array_map(fn ($l) => $l + $cols, $lot));
        }
        // une page de liste connue rend la lecture directe possible même si le site existait déjà (sans écraser le reste)
        foreach (JobSearchEngine::LISTING_URLS as $p => $urls) {
            foreach ($urls as $u) {
                $d = strtolower(preg_replace('/^www\./', '', (string) parse_url($u, PHP_URL_HOST)) ?? '');
                DB::table('sources')->where(['canal' => 'web', 'identifiant' => $d, 'pays' => $p, 'service' => 'emploi'])->whereNull('config_lecture')
                    ->update(['lecture_directe' => true, 'config_lecture' => json_encode(['url_liste' => $u])]);
            }
        }
    }
};
