<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Sources;

use App\Services\Opportunites\Chercheurs\SitesWeb\JsonLd;
use App\Services\Opportunites\Chercheurs\SitesWeb\LectureDirecte;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\LecteurWeb;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Registre as Services;
use Illuminate\Support\Facades\DB;

/**
 * Découverte gratuite de la page de liste d'offres d'un site connu (19/12/2026, D-048).
 *
 * Avant, seule une source trouvée par Google passait par la vérification qui cherche sa page de liste : les sites inscrits à la main
 * ou semés (ex. les 16 sites d'emploi du Togo) n'étaient jamais lus directement, donc rien sans budget Google.
 * Maintenant chaque chasse essaie, sans aucun appel payant, quelques sites du pays qui n'ont pas encore de page de liste :
 *  1. un lien de la page d'accueil vers un chemin courant (/emplois, /offres, /jobs…) ou dont le texte annonce les offres ;
 *  2. sinon la page d'accueil elle-même si elle montre déjà plusieurs offres (JSON-LD JobPosting ou liens d'offres) ;
 *  3. sinon un essai direct des chemins courants.
 * Trouvée : la source est lue directement dès cette chasse. Pas trouvée : réessai après `liste_reessai_jours`.
 * Un site qui refuse les robots (401, 403, 429, robots.txt) n'est jamais forcé.
 */
final class PagesListe
{
    private const TEXTES_LIEN = ['offres d emploi', 'offres', 'emplois', 'toutes les offres', 'voir les offres', 'nos offres', 'recrutement', 'recrutements',
        'carrieres', 'carriere', 'jobs', 'job offers', 'careers', 'vacancies', 'avis de recrutement', 'appels a candidatures', 'annonces', 'stages', 'bourses'];

    /** Sites web du pays × service sans page de liste, pas essayés récemment. @return list<object> */
    public static function aDecouvrir(Contexte $c, int $max): array
    {
        if (! Repertoire::disponible() || $max <= 0) {
            return [];
        }
        $limite = now()->subDays(max(1, Reglages::entier('liste_reessai_jours') ?: 14))->format('Y-m-d H:i:s');

        return DB::table('sources')->where(['pays' => $c->pays, 'service' => $c->service, 'canal' => 'web'])
            ->whereIn('statut', ['actif', 'candidat'])->where('type', '!=', 'ats')
            ->where(fn ($q) => $q->whereNull('config_lecture')->orWhere(fn ($x) => $x->where('config_lecture', 'not like', '%"url_liste"%')
                ->where('config_lecture', 'not like', '%"url_liste_bloquee"%')))
            ->get()
            ->filter(fn ($s) => (string) (Repertoire::config($s->config_lecture)['liste_essayee_le'] ?? '') < $limite)
            ->sortBy(fn ($s) => ($s->statut === 'actif' ? 0 : 1) . str_pad((string) (1000 - min(999, (int) $s->offres_valides)), 4, '0', STR_PAD_LEFT))
            ->take($max)->values()->all();
    }

    /**
     * Cherche et enregistre la page de liste d'une source. @return string|null  adresse trouvée
     */
    public static function decouvrir(object $s, Contexte $c, float $finAvant): ?string
    {
        $accueil = 'https://' . ltrim((string) $s->identifiant, '/') . '/';
        Repertoire::configurer((int) $s->id, ['liste_essayee_le' => now()->format('Y-m-d H:i:s')]);
        if (! LecteurWeb::autorise($accueil)) {
            return null;
        }
        $page = LecteurWeb::lire($accueil);
        if ($page !== null && in_array($page['code'], [401, 403, 429], true)) {
            Repertoire::bloquerLecture((int) $s->id);

            return null;
        }
        if ($page === null || $page['code'] !== 200) {
            return null;
        }
        $url = self::chercher($page['url'], $page['corps'], $c, $finAvant);
        if ($url === null) {
            return null;
        }
        Repertoire::configurer((int) $s->id, ['url_liste' => $url]);
        if ($s->statut === 'actif') {
            DB::table('sources')->where('id', $s->id)->update(['lecture_directe' => true, 'updated_at' => now()]);
        }

        return $url;
    }

    /** Page de liste à partir de la page d'accueil (voir l'ordre en tête de classe). */
    public static function chercher(string $accueil, string $html, Contexte $c, float $finAvant = 0.0, bool $suivrePays = true): ?string
    {
        // 0. site de plusieurs pays (ex. novojob.com renvoie vers /benin/ selon l'adresse du visiteur) : on suit le lien du pays cherché
        if ($suivrePays && ($versPays = self::lienDuPays($accueil, $html, $c)) !== null) {
            $page = LecteurWeb::lire($versPays);
            if ($page !== null && $page['code'] === 200) {
                return self::chercher($page['url'], $page['corps'], $c, $finAvant, false) ?? $page['url'];
            }
        }
        $chemins = array_map(fn ($p) => rtrim((string) $p, '/'), (array) Reglages::get('chemins_liste', []));
        $hote = preg_replace('/^www\./', '', (string) parse_url($accueil, PHP_URL_HOST));
        $liens = LectureDirecte::liens($html, $accueil);
        $tous = self::tousLesLiens($html, $accueil);
        // 1. lien interne vers un chemin courant, ou dont le texte annonce les offres
        foreach ($tous as $url => $texte) {
            $p = parse_url($url);
            if (preg_replace('/^www\./', '', (string) ($p['host'] ?? '')) !== $hote) {
                continue;
            }
            $chemin = rtrim((string) ($p['path'] ?? ''), '/');
            if ($chemin !== '' && (in_array($chemin, $chemins, true) || in_array(Texte::normaliser($texte), self::TEXTES_LIEN, true))) {
                return $url;
            }
        }
        // 2. la page d'accueil liste déjà des offres
        if (self::compter($html, $accueil, $liens, $c) >= 3) {
            return $accueil;
        }
        // 3. essai direct des chemins courants
        foreach (array_slice($chemins, 0, 6) as $ch) {
            if ($finAvant > 0 && microtime(true) > $finAvant) {
                break;
            }
            $page = LecteurWeb::lire(rtrim($accueil, '/') . $ch);
            if ($page === null || $page['code'] !== 200) {
                continue;
            }
            if (self::compter($page['corps'], $page['url'], LectureDirecte::liens($page['corps'], $page['url']), $c) >= 2) {
                return $page['url'];
            }
        }

        return null;
    }

    /** Lien interne dont le texte est le nom du pays cherché (« Togo », « Côte d'Ivoire »), si la page actuelle n'est pas déjà celle de ce pays. */
    public static function lienDuPays(string $accueil, string $html, Contexte $c): ?string
    {
        $noms = array_filter(array_unique([Texte::normaliser(\App\Services\Opportunites\Noyau\Pays::nom($c->pays)),
            Texte::normaliser((string) (\App\Services\Jobs\JobSearchEngine::world()[$c->pays][1] ?? ''))]));
        $hote = preg_replace('/^www\./', '', (string) parse_url($accueil, PHP_URL_HOST));
        $cheminActuel = Texte::normaliser(str_replace(['-', '/'], ' ', (string) parse_url($accueil, PHP_URL_PATH)));
        foreach ($noms as $n) {
            if ($n !== '' && str_contains(' ' . $cheminActuel . ' ', ' ' . $n . ' ')) {
                return null;   // déjà sur la page du pays
            }
        }
        foreach (self::tousLesLiens($html, $accueil) as $url => $texte) {
            if (preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)) === $hote && in_array(Texte::normaliser($texte), $noms, true)
                && trim((string) parse_url($url, PHP_URL_PATH), '/') !== '') {
                return $url;
            }
        }
        // adresse avec le code d'un autre pays (emploi.africa/sn/fr) : même adresse avec le code du pays cherché (/tg/fr)
        $p = parse_url($accueil);
        $segments = explode('/', trim((string) ($p['path'] ?? ''), '/'));
        $monde = \App\Services\Jobs\JobSearchEngine::world();
        foreach ($segments as $i => $seg) {
            if (strlen($seg) === 2 && ctype_alpha($seg) && isset($monde[strtoupper($seg)]) && strtoupper($seg) !== $c->pays) {
                $segments[$i] = strtolower($c->pays);

                return ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . '/' . implode('/', $segments);
            }
        }

        return null;
    }

    /** Nombre d'offres visibles sur une page : JSON-LD JobPosting + liens dont le texte ressemble à une offre. */
    private static function compter(string $html, string $url, array $liens, Contexte $c): int
    {
        $service = Services::get($c->service);

        return count(JsonLd::extraire($html, $url)) + count(array_filter(array_values($liens), fn ($t) => $service->signal((string) $t, '') >= 50));
    }

    /** Tous les liens <a href> de la page (adresse absolue => texte), menus compris. @return array<string,string> */
    private static function tousLesLiens(string $html, string $base): array
    {
        $out = [];
        if (! preg_match_all('#<a\s[^>]*href=["\']([^"\'\#]+)["\'][^>]*>(.*?)</a>#is', $html, $m, PREG_SET_ORDER)) {
            return [];
        }
        $p = parse_url($base);
        $racine = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '');
        foreach (array_slice($m, 0, 600) as [, $href, $texte]) {
            $href = html_entity_decode(trim($href), ENT_QUOTES | ENT_HTML5);
            if (str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:') || str_starts_with($href, 'javascript:')) {
                continue;
            }
            $abs = preg_match('#^https?://#i', $href) ? $href : (str_starts_with($href, '//') ? 'https:' . $href : $racine . '/' . ltrim($href, '/'));
            $out[$abs] ??= trim(preg_replace('/\s+/', ' ', strip_tags($texte)));
        }

        return $out;
    }
}
