<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

/**
 * Outils de texte du détecteur : normalisation (clés, comparaisons), mots isolés, échappement LIKE, nettoyage d'URL.
 * Un texte venu de l'extérieur (Google, une page, une IA) n'est jamais une instruction : seulement des données.
 */
final class Texte
{
    public const MOTS_VIDES = ['les', 'des', 'une', 'pour', 'avec', 'dans', 'sur', 'par', 'and', 'the', 'for', 'with', 'job', 'jobs',
        'emploi', 'offre', 'offres', 'poste', 'postes', 'recherche', 'cherche', 'h/f', 'f/h', 'aux', 'est', 'qui', 'que', 'mon', 'ton', 'son'];

    /** minuscules, accents retirés, ponctuation → espace, espaces réduits */
    public static function normaliser(string $s): string
    {
        $s = mb_strtolower(trim(self::lettresSimples($s)));
        $s = strtr($s, ['œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss']);
        if (class_exists(\Normalizer::class)) {
            $s = (string) \Normalizer::normalize($s, \Normalizer::FORM_D);
            $s = (string) preg_replace('/\p{Mn}+/u', '', $s);
        } else {
            $s = (string) (iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s);
        }
        $s = (string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);

        return trim((string) preg_replace('/\s+/', ' ', $s));
    }

    /** Lettres décoratives des publications (« 𝙧𝙚𝙘𝙧𝙪𝙩𝙚 ») remises en lettres ordinaires, pour être lues et cherchées (D-086). */
    public static function lettresSimples(string $s): string
    {
        if (! preg_match('/[\x{1D400}-\x{1D7FF}]/u', $s)) {
            return $s;
        }

        return (string) preg_replace_callback('/[\x{1D400}-\x{1D7FF}]/u', function ($m) {
            $c = mb_ord($m[0]);
            if ($c >= 0x1D7CE) {
                return (string) (($c - 0x1D7CE) % 10);
            }
            if ($c >= 0x1D6A4) {
                return $m[0];   // lettres grecques
            }
            $i = ($c - 0x1D400) % 52;

            return chr($i < 26 ? 65 + $i : 71 + $i);
        }, $s);
    }

    /** Mots de 3 lettres et plus, hors mots vides, sans doublon. @return list<string> */
    public static function motsIsoles(string $s, int $max = 8): array
    {
        $out = [];
        foreach (explode(' ', self::normaliser($s)) as $m) {
            if (mb_strlen($m) >= 3 && ! in_array($m, self::MOTS_VIDES, true) && ! in_array($m, $out, true)) {
                $out[] = $m;
            }
        }

        return array_slice($out, 0, $max);
    }

    /** Échappe % et _ pour un LIKE (règle de la spécification § 0). */
    public static function like(string $s): string
    {
        return '%' . addcslashes($s, '%_\\') . '%';
    }

    /** Une valeur courte venue d'une IA ou d'une page : 2 à 60 caractères, sans URL ni balise. */
    public static function valeurSure(mixed $v, int $min = 2, int $max = 60): ?string
    {
        if (! is_string($v)) {
            return null;
        }
        $v = trim(preg_replace('/\s+/u', ' ', $v) ?? '');
        if (mb_strlen($v) < $min || mb_strlen($v) > $max || preg_match('#https?://|www\.|<|>|\{|\}#i', $v)) {
            return null;
        }

        return $v;
    }

    /** URL canonique : http(s) seulement, sans fragment ni paramètres de suivi (utm_*, fbclid, gclid, ref…). */
    public static function urlPropre(string $url): string
    {
        $url = trim($url);
        if (! preg_match('#^https?://#i', $url)) {
            return '';
        }
        $p = parse_url($url);
        if (! $p || empty($p['host'])) {
            return '';
        }
        $q = [];
        parse_str((string) ($p['query'] ?? ''), $q);
        foreach (array_keys($q) as $k) {
            if (preg_match('/^(utm_|fbclid|gclid|mc_|ref$|refid|trk|trackingid|si$|igshid)/i', (string) $k)) {
                unset($q[$k]);
            }
        }
        $host = strtolower((string) $p['host']);

        return strtolower((string) $p['scheme']) . '://' . $host . (isset($p['port']) ? ':' . $p['port'] : '')
            . ($p['path'] ?? '/') . ($q ? '?' . http_build_query($q) : '');
    }

    /** Domaine sans www. / m. / amp. */
    public static function domaine(string $url): string
    {
        $h = strtolower((string) parse_url($url, PHP_URL_HOST));

        return (string) preg_replace('/^(www\d?|m|amp|mobile)\./', '', $h);
    }

    /** Titre en casse normale si tout est en majuscules. */
    public static function casse(string $t): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', self::lettresSimples($t)) ?? '');
        $lettres = preg_replace('/[^\p{L}]/u', '', $t) ?? '';
        if ($lettres !== '' && mb_strtoupper($lettres) === $lettres && mb_strlen($lettres) > 6) {
            $t = mb_convert_case(mb_strtolower($t), MB_CASE_TITLE);
        }

        return $t;
    }

    /** Part des lettres en majuscules (0 à 1). */
    public static function partMajuscules(string $t): float
    {
        $l = preg_replace('/[^\p{L}]/u', '', $t) ?? '';
        if (mb_strlen($l) < 20) {
            return 0.0;
        }
        $maj = preg_replace('/[^\p{Lu}]/u', '', $l) ?? '';

        return mb_strlen($maj) / mb_strlen($l);
    }
}
