<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Services\Opportunites\Chercheurs\SitesWeb\Ats;
use App\Services\Opportunites\Chercheurs\SitesWeb\JsonLd;
use App\Services\Opportunites\Chercheurs\SitesWeb\LectureDirecte;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Pipeline\AntiArnaque;
use App\Services\Opportunites\Services\Registre as Services;
use App\Services\Opportunites\Sources\Recolte;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Vérification gratuite des sources observées (spécification § 7.9.4), lancée par une chasse en cours (R1),
 * 10 sources au plus par chasse. Lectures seulement, aucun appel payant :
 *  - web et Telegram : l'adresse répond, robots.txt le permet, et la page contient au moins 2 textes d'offre ;
 *    une page de liste est cherchée sur les chemins courants (/emplois, /offres, /jobs…) : si elle existe, la source
 *    pourra être lue directement dès sa première utilisation ;
 *  - ATS : l'API publique répond et a au moins une offre dans le pays.
 * Échec : la source est rejetée avec son motif (plus récoltée pendant 90 jours).
 */
final class TacheVerificationSources implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 50;

    /** @param list<int> $observations */
    public function __construct(public readonly int $chasseId, public readonly array $observations)
    {
    }

    public function handle(): void
    {
        $fin = microtime(true) + 40;
        foreach ($this->observations as $id) {
            if (microtime(true) > $fin) {
                DB::table('sources_observees')->where('id', $id)->where('statut', 'en_verification')->update(['statut' => 'observee']);
                continue;
            }
            try {
                $this->verifier((int) $id);
            } catch (\Throwable $e) {
                Log::warning('Détecteur : vérification de source #' . $id . ' : ' . $e->getMessage());
                DB::table('sources_observees')->where('id', $id)->where('statut', 'en_verification')->update(['statut' => 'observee']);
            }
        }
    }

    public function verifier(int $id): void
    {
        $o = DB::table('sources_observees')->where('id', $id)->first();
        if (! $o || $o->statut !== 'en_verification') {
            return;
        }
        $c = new Contexte((string) $o->pays, (string) $o->service, '');
        if ($o->type === 'ats') {
            [$type, $entreprise] = array_pad(explode(':', (string) $o->identifiant, 2), 2, '');
            $offres = Ats::lire($type, $entreprise, $c);
            if ($offres === null) {
                Recolte::rejeter($id, 'ne_repond_pas');
            } elseif ($offres === []) {
                Recolte::rejeter($id, 'aucune_offre_dans_le_pays');
            } else {
                Recolte::promouvoir($id, ['ats' => ['type' => $type, 'entreprise' => $entreprise]]);
            }

            return;
        }
        $url = $o->canal === 'telegram' ? 'https://t.me/s/' . $o->identifiant : 'https://' . $o->identifiant . '/';
        $page = LecteurWeb::lire($url);
        if ($page === null) {
            Recolte::rejeter($id, LecteurWeb::verifier($url) !== null && ! LecteurWeb::autorise($url) ? 'interdite_aux_robots' : 'ne_repond_pas');

            return;
        }
        if ($page['code'] !== 200) {
            Recolte::rejeter($id, in_array($page['code'], [401, 403, 429], true) ? 'interdite_aux_robots' : 'ne_repond_pas');

            return;
        }
        $service = Services::get($c->service);
        $liens = LectureDirecte::liens($page['corps'], $page['url']);
        $textes = array_merge(array_values($liens), array_map(fn ($j) => $j['titre'], JsonLd::extraire($page['corps'], $page['url'])));
        if ($o->canal === 'telegram' && preg_match_all('#<div class="tgme_widget_message_text[^"]*"[^>]*>(.*?)</div>#is', $page['corps'], $m)) {
            $textes = array_merge($textes, array_map(fn ($t) => mb_substr(trim(strip_tags($t)), 0, 400), $m[1]));
        }
        $offres = count(array_filter($textes, fn ($t) => $t !== '' && $service->signal((string) $t, '') >= 50));
        $arnaque = AntiArnaque::evaluer(mb_substr(strip_tags($page['corps']), 0, 6000), '', null, null)['score'];
        if ($arnaque >= Reglages::entier('arnaque_rejet')) {
            Recolte::rejeter($id, 'signaux_arnaque');

            return;
        }
        $config = [];
        if ($o->canal === 'web') {
            $config = $this->chercherListe($page['url'], $liens, $c);
            $ats = Ats::depuisLiens(array_keys($liens));
            if ($ats !== []) {
                // la page carrière renvoie vers un ATS : il sera lu gratuitement à la prochaine chasse
                Recolte::observer(['canal' => 'web', 'identifiant' => $ats[0]['type'] . ':' . $ats[0]['entreprise'],
                    'url' => Ats::urlListe($ats[0]['type'], $ats[0]['entreprise']), 'type' => 'ats'], $c, $this->chasseId, true, 'lecture');
            }
        }
        if ($offres < 2 && ! isset($config['url_liste'])) {
            Recolte::rejeter($id, 'aucun_texte_offre');

            return;
        }
        Recolte::promouvoir($id, $config);
    }

    /**
     * Page de liste d'offres : un lien de la page d'accueil vers un chemin courant, sinon un essai direct de ces chemins.
     *
     * @param  array<string,string>  $liens
     * @return array{url_liste?:string}
     */
    private function chercherListe(string $accueil, array $liens, Contexte $c): array
    {
        $chemins = array_map('strval', (array) Reglages::get('chemins_liste', []));
        $hote = (string) parse_url($accueil, PHP_URL_HOST);
        foreach ($liens as $url => $texte) {
            $p = parse_url($url);
            if (($p['host'] ?? '') === $hote && in_array(rtrim((string) ($p['path'] ?? ''), '/'), $chemins, true)) {
                return ['url_liste' => $url];
            }
        }
        $service = Services::get($c->service);
        foreach (array_slice($chemins, 0, 4) as $ch) {
            $url = rtrim($accueil, '/') . $ch;
            $page = LecteurWeb::lire($url);
            if ($page === null || $page['code'] !== 200) {
                continue;
            }
            $textes = array_values(LectureDirecte::liens($page['corps'], $page['url']));
            $n = count(array_filter($textes, fn ($t) => $service->signal((string) $t, '') >= 50)) + count(JsonLd::extraire($page['corps'], $page['url']));
            if ($n >= 2) {
                return ['url_liste' => $page['url']];
            }
        }

        return [];
    }
}
