<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Services\Ai\AiModels;
use App\Support\SecretVault;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Ce que le site mesure de lui-même (D-095) : IA, temps des pages, erreurs. Une mesure manquée ne gêne jamais le site. */
final class Mesures
{
    public const LENT = 1500;   // millisecondes de travail du serveur

    public const RAISONS = ['delai' => 'N’a pas répondu à temps', 'reseau' => 'Connexion impossible', 'cle' => 'Clé refusée', 'credit' => 'Crédit épuisé', 'limite' => 'Limite de demandes atteinte',
        'modele' => 'Modèle indisponible', 'vide' => 'Réponse vide', 'illisible' => 'Réponse illisible', 'autre' => 'Autre erreur'];

    private static function tranquille(callable $f): void
    {
        try {
            $f();
        } catch (\Throwable $e) {
            if (rescue(fn () => Cache::add('mesures:panne', 1, 3600), false, false)) {
                \Illuminate\Support\Facades\Log::notice('[mesures] ' . $e->getMessage());
            }
        }
    }

    // ───────────────────────────── IA ─────────────────────────────

    /** Une tentative auprès d'un modèle. $http = 0 quand la connexion a échoué ; $corps = réponse décodée. */
    public static function ia(string $service, string $modele, string $cle, float $debut, int $http, mixed $corps, bool $texte = true, string $panne = ''): void
    {
        self::tranquille(function () use ($service, $modele, $cle, $debut, $http, $corps, $texte, $panne) {
            $u = is_array($corps) ? ($corps['usage'] ?? []) : [];
            $ok = $http === 200 && $texte;
            $raison = $ok ? null : match (true) {
                $http === 0 => stripos($panne, 'timed out') !== false || stripos($panne, 'timeout') !== false ? 'delai' : 'reseau',
                $http === 401 || $http === 403 => 'cle', $http === 402 => 'credit', $http === 429 => 'limite', $http === 200 => 'vide', $http === 404 || $http >= 500 => 'modele', default => 'autre',
            };
            DB::table('mesures_ia')->insert(['user_id' => auth()->id(), 'service' => mb_substr($service ?: 'autre', 0, 40), 'modele' => mb_substr((string) (is_array($corps) && ! empty($corps['model']) ? $corps['model'] : $modele), 0, 120),
                'cle' => self::nomCle($cle), 'mode' => AiModels::mode() === 'optimized' ? 'optimise' : 'gratuit', 'ok' => $ok, 'raison' => $raison, 'duree_ms' => (int) round((microtime(true) - $debut) * 1000),
                'jetons' => (int) ($u['total_tokens'] ?? 0), 'cout' => (float) ($u['cost'] ?? 0), 'created_at' => now()]);
            if (Cache::add('mesures:menage-ia', 1, 86400)) {
                DB::table('mesures_ia')->where('created_at', '<', now()->subDays(180))->delete();
            }
        });
    }

    private static function nomService(string $s): string
    {
        return AiModels::SERVICES[$s][0] ?? ($s === 'autre' ? 'Autre usage' : ucfirst(str_replace('_', ' ', $s)));
    }

    /** Nom donné à la clé dans Administration › API. */
    private static function nomCle(string $cle): string
    {
        static $noms = null;
        if ($noms === null) {
            $noms = [];
            foreach (DB::table('api_keys')->where('provider', 'openrouter')->get(['label', 'key_enc']) as $k) {
                $noms[sha1((string) SecretVault::decrypt($k->key_enc))] = (string) $k->label;
            }
        }

        return mb_substr($noms[sha1($cle)] ?? 'Clé du serveur', 0, 60);
    }

    /**
     * Ce que la personne a vécu (D-163) : plusieurs modèles essayés à la suite pour la même demande ne font qu'une action, réussie si l'un a répondu.
     * Lignes attendues de la plus ancienne à la plus récente.
     *
     * @return list<array{nom:string,service:string,ok:bool,essais:int,ms:int,t:int}>
     */
    public static function actions(iterable $lignes): array
    {
        $out = $ouverte = [];
        foreach ($lignes as $x) {
            $k = ($x->user_id ?? 0) . '|' . $x->service;
            $fin = (int) strtotime((string) $x->created_at);
            $i = $ouverte[$k] ?? null;
            if ($i !== null && ! $out[$i]['ok'] && $fin - (int) round($x->duree_ms / 1000) - $out[$i]['t'] <= 20) {
                $out[$i] = ['ok' => (bool) $x->ok, 'essais' => $out[$i]['essais'] + 1, 'ms' => $out[$i]['ms'] + (int) $x->duree_ms, 't' => $fin] + $out[$i];

                continue;
            }
            $out[] = ['nom' => self::nomService((string) $x->service), 'service' => (string) $x->service, 'ok' => (bool) $x->ok, 'essais' => 1, 'ms' => (int) $x->duree_ms, 't' => $fin];
            $ouverte[$k] = count($out) - 1;
        }

        return $out;
    }

    /** Réussite vue par les utilisateurs, service par service. @return list<array<string,mixed>> */
    private static function parAction(callable $q): array
    {
        $l = [];
        foreach (self::actions($q()->orderByDesc('id')->limit(20000)->get(['user_id', 'service', 'ok', 'duree_ms', 'created_at'])->reverse()) as $a) {
            $l[$a['service']] ??= ['nom' => $a['nom'], 'nb' => 0, 'ok' => 0, 'premier' => 0, 'ms' => 0];
            $l[$a['service']]['nb']++;
            $l[$a['service']]['ok'] += $a['ok'] ? 1 : 0;
            $l[$a['service']]['premier'] += $a['ok'] && $a['essais'] === 1 ? 1 : 0;
            $l[$a['service']]['ms'] += $a['ms'];
        }
        $l = array_map(fn ($x) => ['nom' => $x['nom'], 'nb' => $x['nb'], 'reussite' => (int) round(100 * $x['ok'] / $x['nb']), 'premier' => (int) round(100 * $x['premier'] / $x['nb']), 'ms' => (int) round($x['ms'] / $x['nb'])], array_values($l));
        usort($l, fn ($x, $y) => $y['nb'] <=> $x['nb']);

        return $l;
    }

    /** @return array<string,mixed> */
    public static function lectureIa(int $du, int $au): array
    {
        $q = fn () => DB::table('mesures_ia')->where('created_at', '>=', date('Y-m-d H:i:s', $du))->where('created_at', '<', date('Y-m-d H:i:s', $au));
        $t = $q()->selectRaw('COUNT(*) n, SUM(ok) ok, AVG(CASE WHEN ok = 1 THEN duree_ms END) ms, SUM(jetons) jetons, SUM(cout) cout, COUNT(DISTINCT user_id) gens')->first();
        $par = fn (string $c, int $max = 8) => $q()->selectRaw("$c AS nom, COUNT(*) n, SUM(ok) ok, AVG(CASE WHEN ok = 1 THEN duree_ms END) ms, SUM(cout) cout")->groupBy($c)->orderByRaw('COUNT(*) DESC')->limit($max)->get()
            ->map(fn ($x) => ['nom' => $c === 'service' ? (self::nomService((string) $x->nom)) : (string) $x->nom, 'nb' => (int) $x->n, 'reussite' => (int) round(100 * $x->ok / max(1, $x->n)), 'ms' => (int) $x->ms, 'cout' => (float) $x->cout])->all();
        $dernier = DB::table('mesures_ia as m')->leftJoin('users as u', 'u.id', '=', 'm.user_id')->orderByDesc('m.id')->limit(40)->get(['m.*', 'u.fullname', 'u.email', 'u.is_guest'])
            ->map(fn ($x) => ['qui' => $x->user_id === null ? 'Site' : ((int) $x->is_guest === 1 ? 'Visiteur sans compte' : (string) ($x->fullname ?: ($x->email ?: 'Compte supprimé'))), 'service' => self::nomService((string) $x->service),
                'modele' => (string) $x->modele, 'cle' => (string) $x->cle, 'mode' => (string) $x->mode, 'ok' => (bool) $x->ok, 'raison' => self::RAISONS[$x->raison] ?? '', 'ms' => (int) $x->duree_ms, 'jetons' => (int) $x->jetons, 'cout' => (float) $x->cout, 'ilya' => Outils::ilya((string) $x->created_at)])->all();

        return ['nb' => (int) $t->n, 'reussite' => $t->n ? (int) round(100 * $t->ok / $t->n) : null, 'ms' => (int) $t->ms, 'jetons' => (int) $t->jetons, 'cout' => (float) $t->cout, 'gens' => (int) $t->gens, 'mode' => AiModels::mode() === 'optimized' ? 'Optimisé' : 'Gratuit',
            'actions' => self::parAction($q), 'services' => $par('service'), 'modeles' => $par('modele'), 'cles' => $par('cle'),
            'raisons' => $q()->where('ok', 0)->selectRaw('raison, COUNT(*) n')->groupBy('raison')->orderByRaw('COUNT(*) DESC')->get()->map(fn ($x) => ['nom' => self::RAISONS[$x->raison] ?? 'Autre erreur', 'nb' => (int) $x->n])->all(),
            'gros' => DB::table('mesures_ia as m')->join('users as u', 'u.id', '=', 'm.user_id')->where('m.created_at', '>=', date('Y-m-d H:i:s', $du))->where('m.created_at', '<', date('Y-m-d H:i:s', $au))->selectRaw('u.fullname, u.email, COUNT(*) n')
                ->groupBy('u.fullname', 'u.email')->orderByRaw('COUNT(*) DESC')->limit(6)->get()->map(fn ($x) => ['nom' => (string) ($x->fullname ?: $x->email), 'nb' => (int) $x->n])->all(), 'dernier' => $dernier];
    }

    // ───────────────────────────── Pages ─────────────────────────────

    /** Nom stable d'une page : l'adresse sans les numéros ni les noms propres à chacun. */
    private static function nomPage(Request $r): ?string
    {
        $u = $r->route()?->uri();

        return $u === null ? null : mb_substr($u === '/' ? '/' : '/' . ltrim($u, '/'), 0, 150);
    }

    public static function page(Request $r, Response $rep): void
    {
        self::tranquille(function () use ($r, $rep) {
            $p = self::nomPage($r);
            if ($p === null || str_starts_with($p, '/admin/commande') || $p === '/api/mesure') {
                return;
            }
            $debut = (float) $r->server('REQUEST_TIME_FLOAT', 0);
            $ms = $debut > 0 ? (int) min(300000, max(0, (microtime(true) - $debut) * 1000)) : 0;
            $err = $rep->getStatusCode() >= 500 ? 1 : 0;
            self::ajouter($p, ['nb' => 1, 'ms' => $ms, 'lentes' => $ms > self::LENT ? 1 : 0, 'erreurs' => $err], ['ms_max' => $ms]);
            if (Cache::add('mesures:menage', 1, 86400)) {
                DB::table('mesures_pages')->where('heure', '<', now()->subDays(100))->delete();
                DB::table('erreurs_site')->where('derniere', '<', now()->subDays(100))->delete();
            }
        });
    }

    /** Temps réel d'affichage envoyé par le navigateur d'un visiteur, avec ses erreurs. */
    public static function navigateur(Request $r): void
    {
        self::tranquille(function () use ($r) {
            $chemin = (string) $r->input('p', '');
            if (! str_starts_with($chemin, '/') || strlen($chemin) > 300) {
                return;
            }
            $faux = Request::create($chemin);
            $faux->setRouteResolver(fn () => rescue(fn () => app('router')->getRoutes()->match($faux), null, false));
            $p = self::nomPage($faux);
            if ($p === null) {
                return;
            }
            if ($r->boolean('v')) {
                Trafic::preparee($r, $chemin);     // page préparée avant le clic (D-118), maintenant vraiment ouverte
            }
            $ms = (int) $r->input('ms', 0);
            if ($ms > 50 && $ms < 120000) {
                self::ajouter($p, ['nb_vu' => 1, 'ms_vu' => $ms], ['ms_vu_max' => $ms]);
            }
            $e = $r->input('e');
            if (is_string($e) && trim($e) !== '') {
                self::erreur('navigateur', $e, (string) $r->input('l', ''), $p);
            }
        });
    }

    private static function ajouter(string $page, array $plus, array $max): void
    {
        $cle = ['heure' => date('Y-m-d H:00:00'), 'page' => $page];
        $maj = [];
        foreach ($plus as $c => $v) {
            $maj[$c] = DB::raw("$c + " . (int) $v);
        }
        foreach ($max as $c => $v) {
            $maj[$c] = DB::raw("CASE WHEN $c < " . (int) $v . ' THEN ' . (int) $v . " ELSE $c END");
        }
        if (DB::table('mesures_pages')->where($cle)->update($maj) === 0 && DB::table('mesures_pages')->insertOrIgnore($cle + $plus + $max) === 0) {
            DB::table('mesures_pages')->where($cle)->update($maj);   // créée au même instant par une autre visite
        }
    }

    /** @return array<string,mixed> */
    public static function lecturePages(int $du, int $au): array
    {
        $q = fn () => DB::table('mesures_pages')->where('heure', '>=', date('Y-m-d H:i:s', $du))->where('heure', '<', date('Y-m-d H:i:s', $au));
        $t = $q()->selectRaw('SUM(nb) n, SUM(ms) ms, SUM(lentes) lentes, SUM(erreurs) erreurs, SUM(nb_vu) nv, SUM(ms_vu) mv')->first();
        $liste = $q()->selectRaw('page, SUM(nb) n, SUM(ms) ms, MAX(ms_max) mx, SUM(lentes) lentes, SUM(erreurs) erreurs, SUM(nb_vu) nv, SUM(ms_vu) mv, MAX(ms_vu_max) mvx')->groupBy('page')->get()
            ->map(fn ($x) => ['page' => (string) $x->page, 'nb' => (int) $x->n, 'ms' => $x->n ? (int) round($x->ms / $x->n) : null, 'max' => (int) $x->mx, 'lentes' => (int) $x->lentes, 'erreurs' => (int) $x->erreurs,
                'vu' => $x->nv ? (int) round($x->mv / $x->nv) : null, 'api' => str_contains((string) $x->page, '/api/')]);

        return ['nb' => (int) $t->n, 'ms' => $t->n ? (int) round($t->ms / $t->n) : null, 'vu' => $t->nv ? (int) round($t->mv / $t->nv) : null, 'lentes' => (int) $t->lentes, 'erreurs' => (int) $t->erreurs,
            'pages' => $liste->where('nb', '>', 0)->sortByDesc(fn ($x) => max((int) $x['ms'], (int) $x['vu'] / 3))->take(30)->values()->all(),
            'debut' => ($d = DB::table('mesures_pages')->min('heure')) ? \App\Support\Heure::date('d/m/Y', (int) strtotime((string) $d)) : null,
            'fautes' => DB::table('erreurs_site')->whereNull('corrigee_le')->orderByDesc('derniere')->limit(30)->get()->map(fn ($x) => ['id' => (int) $x->id, 'origine' => $x->origine === 'serveur' ? 'Site' : 'Navigateur d’un visiteur', 'message' => (string) $x->message,
                'lieu' => (string) $x->lieu, 'page' => (string) $x->page, 'nb' => (int) $x->nb, 'ilya' => Outils::ilya((string) $x->derniere)])->all()];
    }

    // ───────────────────────────── Erreurs ─────────────────────────────

    /** Une erreur du site, regroupée avec les mêmes. Une erreur marquée corrigée qui revient réapparaît. */
    public static function erreur(string $origine, string $message, string $lieu, ?string $page): void
    {
        self::tranquille(function () use ($origine, $message, $lieu, $page) {
            // ni adresse e-mail, ni longue suite de chiffres, ni texte entre guillemets longs : seulement de quoi corriger
            $m = (string) preg_replace(['/[\w.+-]+@[\w.-]+/', '/\d{6,}/', '/\s+/'], ['[e-mail]', '[nombre]', ' '], $message);
            $m = mb_substr(trim((string) preg_replace('/ \((?:Connection|SQL):.*$/s', '', $m)), 0, 300);
            $lieu = mb_substr((string) preg_replace('/\?.*?(?=:|$)/', '', str_replace([base_path() . DIRECTORY_SEPARATOR, '\\'], ['', '/'], $lieu)), 0, 200);
            $cle = sha1($origine . '|' . preg_replace('/\d+/', '#', $m) . '|' . $lieu);
            if (DB::table('erreurs_site')->where('cle', $cle)->update(['nb' => DB::raw('nb + 1'), 'derniere' => now(), 'page' => $page, 'corrigee_le' => null]) === 0 && DB::table('erreurs_site')->count() < 2000) {
                DB::table('erreurs_site')->insertOrIgnore(['cle' => $cle, 'origine' => $origine, 'message' => $m, 'lieu' => $lieu, 'page' => $page, 'nb' => 1, 'premiere' => now(), 'derniere' => now()]);
            }
        });
    }

    public static function exception(\Throwable $e): void
    {
        $r = app()->bound('request') ? request() : null;
        self::erreur('serveur', ($e instanceof \Illuminate\Database\QueryException && $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage()) ?: get_class($e), self::lieu($e), $r && ! app()->runningInConsole() ? self::nomPage($r) : 'Tâche du site');
    }

    /** Première ligne de NOTRE code dans la trace : là où corriger. */
    private static function lieu(\Throwable $e): string
    {
        foreach (array_merge([['file' => $e->getFile(), 'line' => $e->getLine()]], $e->getTrace()) as $t) {
            if (! empty($t['file']) && ! str_contains(str_replace('\\', '/', $t['file']), '/vendor/')) {
                return $t['file'] . ':' . ($t['line'] ?? 0);
            }
        }

        return $e->getFile() . ':' . $e->getLine();
    }
}
