<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Orchestration;

use App\Jobs\Opportunites\TacheChasse;
use App\Services\Opportunites\Apprentissage\Apprentissage;
use App\Services\Opportunites\Budget\Budget;
use App\Services\Opportunites\Chercheurs\Registre as Chercheurs;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Verrou;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Une chasse (§ 9.1, 9.2) : déclenchée seulement par un utilisateur inscrit (R1), partagée par tous (R4).
 *  declencher() ne fait AUCUN appel externe (correction 9) : il crée la ligne et pousse TacheChasse dans la file
 *  « opportunites » (base de données, partagée par tous les serveurs).
 */
final class Chasse
{
    public const FILE = 'opportunites';
    public const CONNEXION = 'database';

    /**
     * @return array{id:int, ulid:string, statut:string, reprise:bool}
     */
    public static function declencher(Contexte $c, ?int $budget = null): array
    {
        $cle = $c->cle();
        $res = Verrou::sous('chasse:' . $cle, 30, function () use ($c, $cle, $budget) {
            $max = Reglages::entier('chasse_duree_max_s');
            // 1. une chasse identique en cours : on la rejoint
            $enCours = DB::table('chasses')->where('cle', $cle)->whereIn('statut', ['attente', 'en_cours'])
                ->where('created_at', '>=', now()->subSeconds($max + 120))->orderByDesc('id')->first(['id', 'ulid', 'statut']);
            if ($enCours) {
                return ['id' => (int) $enCours->id, 'ulid' => (string) $enCours->ulid, 'statut' => (string) $enCours->statut, 'reprise' => true];
            }
            // 2. terminée il y a moins de cache_heures ET elle a trouvé quelque chose (correction 3 : un résultat vide ne bloque pas 12 h)
            $recente = DB::table('chasses')->where('cle', $cle)->where('statut', 'terminee')->where('offres_trouvees', '>', 0)
                ->where(fn ($q) => $q->whereNull('motif_fin')->orWhere('motif_fin', '<>', 'compte'))   // coupée par la limite d'un compte : incomplète
                ->where('fin_le', '>=', now()->subHours(max(1, Reglages::entier('cache_heures'))))->orderByDesc('id')->first(['id', 'ulid', 'statut']);
            if ($recente) {
                return ['id' => (int) $recente->id, 'ulid' => (string) $recente->ulid, 'statut' => 'terminee', 'reprise' => true];
            }
            // 3. nouvelle chasse
            $ulid = (string) Str::ulid();
            $id = (int) DB::table('chasses')->insertGetId([
                'ulid' => $ulid, 'cle' => $cle, 'user_id' => $c->userId, 'pays' => $c->pays, 'service' => $c->service,
                'requete' => mb_substr($c->requeteBrute, 0, 160), 'ville' => mb_substr($c->ville, 0, 120), 'palier' => $c->palier,
                'statut' => 'attente', 'contexte' => json_encode($c->versTableau(), JSON_UNESCAPED_UNICODE),
                'budget_serp' => $budget ?? Budget::ouvrirChasse($c->palier), 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($c->userId) {
                Budget::ajouterUsage($c->userId, 'chasses');
            }

            return ['id' => $id, 'ulid' => $ulid, 'statut' => 'attente', 'reprise' => false];
        });
        if ($res === null) {
            // verrou tenu ailleurs plus de 3 s : la chasse est en train d'être créée par un autre serveur
            $autre = DB::table('chasses')->where('cle', $cle)->orderByDesc('id')->first(['id', 'ulid', 'statut']);
            $res = $autre ? ['id' => (int) $autre->id, 'ulid' => (string) $autre->ulid, 'statut' => (string) $autre->statut, 'reprise' => true]
                : ['id' => 0, 'ulid' => '', 'statut' => 'erreur', 'reprise' => false];
        }
        if (! $res['reprise'] && $res['id'] > 0) {
            TacheChasse::dispatch($res['id'])->onConnection(self::CONNEXION)->onQueue(self::FILE);
            self::traiterApresReponse();
        }

        return $res;
    }

    /**
     * Après l'envoi de la réponse (PHP-FPM), traite la file 25 s au plus pour qu'une chasse n'attende pas le cron.
     * Sans fastcgi_finish_request, rien n'est fait ici : le cron (schedule:run, chaque minute) prend la file.
     */
    public static function traiterApresReponse(): void
    {
        static $fait = false;
        if ($fait || app()->runningInConsole() || ! (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'))) {
            return;
        }
        $fait = true;
        app()->terminating(function () {
            try {
                \Illuminate\Support\Facades\Artisan::call('queue:work', ['connection' => self::CONNEXION, '--queue' => self::FILE,
                    '--stop-when-empty' => true, '--max-time' => 25, '--tries' => 2, '--timeout' => 50]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Détecteur : traitement après réponse impossible : ' . $e->getMessage());
            }
        });
    }

    /**
     * Fait avancer la file pendant $secondes au plus, à la demande de la page des offres (D-086). La recherche ne dépend plus de la tâche
     * planifiée de l'hébergeur : tant que quelqu'un attend des résultats, sa page fait travailler le serveur. $PLACES traitements au plus
     * en même temps pour tout le site. Renvoie vrai si une place était libre.
     */
    public static function avancer(int $secondes = 15): bool
    {
        for ($i = 0; $i < self::PLACES; $i++) {
            $place = \Illuminate\Support\Facades\Cache::lock('opp:travail:' . $i, 100);
            if (! $place->get()) {
                continue;
            }
            @set_time_limit(100);
            ignore_user_abort(true);
            try {
                \Illuminate\Support\Facades\Artisan::call('queue:work', ['connection' => self::CONNEXION, '--queue' => self::FILE,
                    '--stop-when-empty' => true, '--max-time' => $secondes, '--tries' => 2, '--timeout' => 50]);
                // entretien habituellement confié à la tâche planifiée : une fois par heure et une fois par jour, quand le travail est fini
                foreach (['opportunites:apprendre' => 3600, 'opportunites:expirer' => 86400, 'opportunites:veille' => 72000] as $commande => $duree) {
                    if ($commande === 'opportunites:veille' && (int) date('G') < 20) {
                        continue;   // recherche du soir : ce qui reste des appels du jour, jamais avant 20 h
                    }
                    if (\Illuminate\Support\Facades\Cache::add('opp:entretien:' . $commande, 1, $duree)) {
                        \Illuminate\Support\Facades\Artisan::call($commande);
                    }
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Détecteur : avancement de la file impossible : ' . $e->getMessage());
            } finally {
                $place->release();
            }

            return true;
        }

        return false;
    }

    private const PLACES = 4;

    /** Adresse signée (10 minutes) que la page appelle pour faire avancer la file ; sans session, elle ne bloque aucune autre page. */
    private static function adresseAvancer(): string
    {
        return \Illuminate\Support\Facades\Route::has('opportunites.avancer')
            ? \Illuminate\Support\Facades\URL::temporarySignedRoute('opportunites.avancer', now()->addMinutes(10), [], false) : '';
    }

    /** État pour le navigateur : aucun nom de fournisseur, aucune formule, aucun coût (§ 13.0). */
    public static function etat(string $ulid, ?string $depuis = null): ?array
    {
        $ch = DB::table('chasses')->where('ulid', $ulid)->first();
        if (! $ch) {
            return null;
        }
        $max = Reglages::entier('chasse_duree_max_s');
        if (in_array($ch->statut, ['attente', 'en_cours'], true) && strtotime((string) $ch->created_at) < time() - $max - 180) {
            self::terminer((int) $ch->id, 'delai');   // tâche perdue (serveur arrêté) : la chasse ne reste pas « en cours » pour toujours
            $ch = DB::table('chasses')->where('id', $ch->id)->first();
        }
        $canaux = json_decode((string) ($ch->canaux ?? ''), true) ?: [];
        $q = DB::table('chasse_offres')->where('chasse_id', $ch->id);
        if ($depuis !== null && strtotime($depuis)) {
            $q->where('created_at', '>', date('Y-m-d H:i:s', strtotime($depuis)));
        }

        return [
            'id' => (string) $ch->ulid,
            'statut' => (string) $ch->statut,
            'termine' => in_array($ch->statut, ['terminee', 'erreur'], true),
            'palier' => (int) $ch->palier,
            'canaux_en_cours' => array_values(array_map(fn ($k) => Chercheurs::libelle((string) $k), (array) ($canaux['en_cours'] ?? []))),
            // un canal n'est « fouillé » que si la chasse a vraiment pu chercher (pas quand le budget du jour était déjà épuisé)
            'canaux_fouilles' => in_array($ch->motif_fin, ['budget', 'compte'], true) && (int) $ch->appels_serp === 0 ? []
                : array_values(array_map(fn ($k) => Chercheurs::libelle((string) $k), (array) ($canaux['finis'] ?? []))),
            'offres_trouvees' => (int) $ch->offres_trouvees,
            'offres_nouvelles' => (int) $ch->offres_nouvelles,
            'nouvelles_depuis' => (clone $q)->where('nouvelle', true)->count(),
            'budget_epuise' => $ch->motif_fin === 'budget' || Budget::epuiseAujourdhui(),
            'avancer' => in_array($ch->statut, ['terminee', 'erreur'], true) ? '' : self::adresseAvancer(),
            'maintenant' => now()->format('Y-m-d H:i:s'),
        ];
    }

    public static function terminer(int $id, string $motif): void
    {
        // un budget épuisé pendant la chasse reste le motif affiché (« je reprends demain »), même si la chasse finit normalement
        $avant = (string) DB::table('chasses')->where('id', $id)->value('motif_fin');
        $fait = DB::table('chasses')->where('id', $id)->whereIn('statut', ['attente', 'en_cours'])
            ->update(['statut' => 'terminee', 'motif_fin' => $avant === 'compte' || ($avant === 'budget' && $motif === 'fini') ? $avant : $motif, 'fin_le' => now(), 'updated_at' => now()]);
        if ($fait === 1) {
            Apprentissage::apresChasse($id);
            // § 12.1 : les offres nouvelles de la chasse alertent les profils qui correspondent (tâche à part, sans appel externe)
            $nouvelles = DB::table('chasse_offres')->where('chasse_id', $id)->where('nouvelle', true)->pluck('offre_id')->map(fn ($i) => (int) $i)->all();
            \App\Services\Opportunites\Relation\Alertes::planifier($nouvelles);
        }
    }

    /** La chasse doit-elle s'arrêter ? (objectif atteint ou durée dépassée) */
    public static function doitSArreter(int $id): bool
    {
        $ch = DB::table('chasses')->where('id', $id)->first(['statut', 'debut_le']);
        if (! $ch || $ch->statut !== 'en_cours') {
            return true;
        }
        if ($ch->debut_le && strtotime((string) $ch->debut_le) < time() - Reglages::entier('chasse_duree_max_s')) {
            self::terminer($id, 'duree');

            return true;
        }
        $bonnes = DB::table('chasse_offres')->where('chasse_id', $id)->where('nouvelle', true)->where('note', '>=', 60)->count();
        if ($bonnes >= Reglages::entier('chasse_objectif_offres')) {
            self::terminer($id, 'objectif');

            return true;
        }

        return false;
    }

    /** Offres trouvées par une tâche : compteurs de la chasse (lus par la page toutes les 3 s). */
    public static function compter(int $id, int $trouvees): void
    {
        $nouvelles = (int) DB::table('chasse_offres')->where('chasse_id', $id)->where('nouvelle', true)->count();
        DB::table('chasses')->where('id', $id)->update([
            'offres_trouvees' => DB::raw('offres_trouvees + ' . max(0, $trouvees)), 'offres_nouvelles' => $nouvelles, 'updated_at' => now(),
        ]);
    }

    /** Une tâche de la chasse est finie : canal marqué « fouillé » ; la dernière tâche termine la chasse. */
    public static function finTache(int $id, string $chercheur): void
    {
        self::canal($id, $chercheur, true);
        DB::table('chasses')->where('id', $id)->where('taches_restantes', '>', 0)->update(['taches_restantes' => DB::raw('taches_restantes - 1')]);
        if ((int) DB::table('chasses')->where('id', $id)->value('taches_restantes') <= 0) {
            self::terminer($id, 'fini');
        }
    }

    /** Met à jour la liste des canaux en cours / finis (pour « Je cherche sur… »). */
    public static function canal(int $id, string $chercheur, bool $fini): void
    {
        DB::transaction(function () use ($id, $chercheur, $fini) {
            $c = json_decode((string) DB::table('chasses')->where('id', $id)->lockForUpdate()->value('canaux'), true) ?: ['en_cours' => [], 'finis' => []];
            $c['en_cours'] = array_values(array_diff((array) ($c['en_cours'] ?? []), [$chercheur]));
            if ($fini) {
                $c['finis'] = array_values(array_unique(array_merge((array) ($c['finis'] ?? []), [$chercheur])));
            } else {
                $c['en_cours'][] = $chercheur;
            }
            DB::table('chasses')->where('id', $id)->update(['canaux' => json_encode($c), 'updated_at' => now()]);
        });
    }
}
