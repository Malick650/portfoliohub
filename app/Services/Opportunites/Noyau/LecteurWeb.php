<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

use Illuminate\Support\Facades\Http;

/**
 * Lecture HTTP sûre des pages et des API publiques (spécification § 7.5 et § 14.2). Utilisée seulement depuis la file
 * d'une chasse déclenchée par un utilisateur (R1), jamais dans une requête web.
 *  - anti-SSRF : refuse les adresses IP privées, locales et réservées après résolution DNS, à CHAQUE redirection
 *    (3 au plus), et fixe l'adresse résolue pour la connexion (pas de changement d'adresse entre la vérification et l'appel) ;
 *  - ports 80 et 443 seulement, http(s) seulement, pas d'identifiants dans l'adresse ;
 *  - 2 Mo au plus, délai lecture_timeout_s, User-Agent générique « PortfolioHubBot/1.0 » ;
 *  - robots.txt respecté (règles gardées 24 h en base, partagées par tous les serveurs), sauf pour les API publiques ;
 *  - délai lecture_delai_ms entre deux lectures d'un même domaine ;
 *  - relecture conditionnelle (ETag / Last-Modified) : une réponse 304 ne coûte presque rien.
 */
final class LecteurWeb
{
    public const AGENT = 'PortfolioHubBot/1.0';

    /** Résolution DNS remplaçable par les tests (aucun réseau réel en test). @var (\Closure(string):list<string>)|null */
    public static ?\Closure $resolveur = null;

    /** @var array<string,float> dernière lecture par domaine (dans ce processus) */
    private static array $derniere = [];

    /**
     * @param  array{robots?:bool, delai?:int, etag?:string, modifie?:string, accepte?:string}  $options
     * @return array{code:int, url:string, corps:string, type:string, etag:string, modifie:string}|null  null si refusé ou injoignable
     */
    public static function lire(string $url, array $options = []): ?array
    {
        $courante = $url;
        for ($saut = 0; $saut <= 3; $saut++) {
            $cible = self::verifier($courante);
            if ($cible === null) {
                return null;
            }
            if (($options['robots'] ?? true) && ! self::autorise($courante)) {
                return null;
            }
            self::attendre($cible['hote']);
            $entetes = ['User-Agent' => self::AGENT, 'Accept' => $options['accepte'] ?? 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.5',
                'Accept-Language' => 'fr,en;q=0.8'];
            if ($saut === 0 && ($options['etag'] ?? '') !== '') {
                $entetes['If-None-Match'] = (string) $options['etag'];
            }
            if ($saut === 0 && ($options['modifie'] ?? '') !== '') {
                $entetes['If-Modified-Since'] = (string) $options['modifie'];
            }
            $max = max(10_000, Reglages::entier('lecture_taille_max'));
            try {
                $res = Http::withHeaders($entetes)
                    ->timeout(max(2, (int) ($options['delai'] ?? 0), Reglages::entier('lecture_timeout_s')))->connectTimeout(4)
                    ->withoutRedirecting()
                    ->withOptions([
                        'curl' => [CURLOPT_RESOLVE => [$cible['hote'] . ':' . $cible['port'] . ':' . $cible['ip']]],
                        'progress' => function ($total, $recu) use ($max) {
                            if ($recu > $max) {
                                throw new \RuntimeException('page trop grande');
                            }
                        },
                    ])
                    ->get($courante);
            } catch (\Throwable) {
                return null;
            }
            $code = $res->status();
            if ($code >= 300 && $code < 400 && $code !== 304) {
                $loc = trim((string) $res->header('Location'));
                if ($loc === '') {
                    return null;
                }
                $courante = self::absolue($loc, $courante);
                continue;
            }
            $corps = (string) $res->body();
            if (strlen($corps) > $max) {
                return null;
            }

            return ['code' => $code, 'url' => $courante, 'corps' => $code === 304 ? '' : self::utf8($corps), 'type' => (string) $res->header('Content-Type'),
                'etag' => (string) $res->header('ETag'), 'modifie' => (string) $res->header('Last-Modified')];
        }

        return null;
    }

    /** JSON d'une API publique (ATS, ReliefWeb) : robots.txt non consulté, ces adresses sont faites pour être lues. */
    public static function json(string $url): ?array
    {
        $r = self::lire($url, ['robots' => false, 'accepte' => 'application/json']);
        if ($r === null || $r['code'] !== 200) {
            return null;
        }
        $d = json_decode($r['corps'], true);

        return is_array($d) ? $d : null;
    }

    /**
     * Adresse acceptable ? Renvoie l'hôte, le port et l'adresse IP publique à utiliser, sinon null.
     *
     * @return array{hote:string, port:int, ip:string}|null
     */
    public static function verifier(string $url): ?array
    {
        $p = parse_url($url);
        $schema = strtolower((string) ($p['scheme'] ?? ''));
        if (! $p || empty($p['host']) || ! in_array($schema, ['http', 'https'], true) || isset($p['user']) || isset($p['pass'])) {
            return null;
        }
        $port = (int) ($p['port'] ?? ($schema === 'https' ? 443 : 80));
        if (! in_array($port, [80, 443], true)) {
            return null;
        }
        $hote = strtolower(trim((string) $p['host'], '[]'));
        if ($hote === 'localhost' || str_ends_with($hote, '.localhost') || str_ends_with($hote, '.local') || str_ends_with($hote, '.internal')) {
            return null;
        }
        $ips = filter_var($hote, FILTER_VALIDATE_IP) ? [$hote] : self::resoudre($hote);
        if ($ips === []) {
            return null;
        }
        foreach ($ips as $ip) {
            // toutes les adresses doivent être publiques : un nom qui mène aussi vers un réseau interne est refusé
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return null;
            }
        }

        return ['hote' => $hote, 'port' => $port, 'ip' => $ips[0]];
    }

    /** @return list<string> */
    private static function resoudre(string $hote): array
    {
        if (self::$resolveur !== null) {
            return array_values((self::$resolveur)($hote));
        }
        $ips = (array) @gethostbynamel($hote);
        if (function_exists('dns_get_record')) {
            foreach ((array) @dns_get_record($hote, DNS_AAAA) as $r) {
                if (! empty($r['ipv6'])) {
                    $ips[] = (string) $r['ipv6'];
                }
            }
        }

        return array_values(array_unique(array_filter(array_map('strval', $ips))));
    }

    /** robots.txt du domaine (règles gardées 24 h en base) : le chemin est-il permis à notre robot ? */
    public static function autorise(string $url): bool
    {
        $p = parse_url($url);
        $hote = strtolower((string) ($p['host'] ?? ''));
        if ($hote === '') {
            return false;
        }
        $base = strtolower((string) ($p['scheme'] ?? 'https')) . '://' . $hote;
        $cle = CacheRequetes::cle(['robots' => $base]);
        $regles = CacheRequetes::lire($cle);
        if ($regles === null) {
            $r = self::lire($base . '/robots.txt', ['robots' => false, 'accepte' => 'text/plain']);
            $regles = match (true) {
                $r === null => ['interdit' => ['/'], 'permis' => []],                 // injoignable : on s'abstient
                $r['code'] >= 500 => ['interdit' => ['/'], 'permis' => []],
                $r['code'] !== 200 => ['interdit' => [], 'permis' => []],             // pas de robots.txt : tout est permis
                default => self::regles($r['corps']),
            };
            CacheRequetes::ecrire($cle, $regles);
        }
        $chemin = (string) ($p['path'] ?? '/');
        $chemin = $chemin === '' ? '/' : $chemin;
        if (isset($p['query'])) {
            $chemin .= '?' . $p['query'];
        }
        $meilleur = -1;
        $permis = true;
        foreach (['interdit' => false, 'permis' => true] as $type => $valeur) {
            foreach ((array) ($regles[$type] ?? []) as $prefixe) {
                $prefixe = (string) $prefixe;
                if ($prefixe !== '' && self::correspond($chemin, $prefixe) && strlen($prefixe) >= $meilleur) {
                    // la règle la plus longue l'emporte ; à longueur égale, « Allow » gagne
                    if (strlen($prefixe) > $meilleur || $valeur) {
                        $permis = $valeur;
                    }
                    $meilleur = strlen($prefixe);
                }
            }
        }

        return $permis;
    }

    /** Règles qui nous concernent (groupe « PortfolioHubBot » s'il existe, sinon « * »). @return array{interdit:list<string>,permis:list<string>} */
    public static function regles(string $texte): array
    {
        $groupes = [];
        $agents = [];
        $dansRegles = false;
        foreach (preg_split('/\r\n|\r|\n/', $texte) ?: [] as $ligne) {
            $ligne = trim((string) preg_replace('/#.*/', '', $ligne));
            if (! str_contains($ligne, ':')) {
                continue;
            }
            [$k, $v] = array_map('trim', explode(':', $ligne, 2));
            $k = strtolower($k);
            if ($k === 'user-agent') {
                if ($dansRegles) {
                    $agents = [];
                    $dansRegles = false;
                }
                $agents[] = strtolower($v);
                foreach ($agents as $a) {
                    $groupes[$a] ??= ['interdit' => [], 'permis' => []];
                }
            } elseif (in_array($k, ['disallow', 'allow'], true)) {
                $dansRegles = true;
                foreach ($agents as $a) {
                    if ($v !== '') {
                        $groupes[$a][$k === 'allow' ? 'permis' : 'interdit'][] = $v;
                    }
                }
            }
        }
        foreach ($groupes as $a => $g) {
            if ($a !== '*' && str_contains(strtolower(self::AGENT), explode('/', $a)[0])) {
                return $g;
            }
        }

        return $groupes['*'] ?? ['interdit' => [], 'permis' => []];
    }

    /** Préfixe robots.txt avec « * » et « $ » (sans expression régulière construite à partir du texte du site). */
    private static function correspond(string $chemin, string $motif): bool
    {
        $fin = str_ends_with($motif, '$');
        $motif = rtrim($motif, '$');
        $morceaux = explode('*', $motif);
        $pos = 0;
        foreach ($morceaux as $i => $m) {
            if ($m === '') {
                continue;
            }
            $trouve = $i === 0 ? (str_starts_with($chemin, $m) ? 0 : false) : strpos($chemin, $m, $pos);
            if ($trouve === false) {
                return false;
            }
            $pos = $trouve + strlen($m);
        }

        return ! $fin || $pos === strlen($chemin) || end($morceaux) === '';
    }

    private static function attendre(string $hote): void
    {
        $delai = Reglages::entier('lecture_delai_ms') / 1000;
        $avant = self::$derniere[$hote] ?? 0.0;
        $reste = $avant + $delai - microtime(true);
        if ($delai > 0 && $reste > 0) {
            usleep((int) min(3_000_000, $reste * 1_000_000));
        }
        self::$derniere[$hote] = microtime(true);
    }

    public static function absolue(string $href, string $base): string
    {
        $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($href === '' || preg_match('/^(#|mailto:|tel:|javascript:|data:)/i', $href)) {
            return '';
        }
        if (preg_match('#^https?://#i', $href)) {
            return $href;
        }
        $p = parse_url($base);
        if (empty($p['host'])) {
            return '';
        }
        $schema = $p['scheme'] ?? 'https';
        $origine = $schema . '://' . $p['host'];
        if (str_starts_with($href, '//')) {
            return $schema . ':' . $href;
        }
        if ($href[0] === '/') {
            return $origine . $href;
        }
        $dossier = preg_replace('#/[^/]*$#', '/', (string) ($p['path'] ?? '/')) ?: '/';

        return $origine . $dossier . $href;
    }

    public static function utf8(string $corps): string
    {
        if (mb_check_encoding($corps, 'UTF-8')) {
            return $corps;
        }
        $cs = 'ISO-8859-1';
        if (preg_match('/charset\s*=\s*["\']?([A-Za-z0-9_\-]+)/i', substr($corps, 0, 2000), $m)) {
            $cs = $m[1];
        }
        $c = @mb_convert_encoding($corps, 'UTF-8', $cs);

        return is_string($c) ? $c : (string) mb_convert_encoding($corps, 'UTF-8', 'ISO-8859-1');
    }

    /** Tests : oublie les délais par domaine. */
    public static function oublier(): void
    {
        self::$derniere = [];
    }
}
