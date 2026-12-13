<?php

namespace App\Support\Cv;

use App\Services\Ai\AiTextService;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Traductions de l'INTERFACE de l'éditeur (formulaire) et des libellés fixes des modèles, pour toutes les langues
 * proposées dans config/cv_studio.php → 'languages'.
 *
 * Sources, par ordre de priorité :
 *   1. fichiers de config écrits à la main (config/cv_studio_ui.php, config/cv_studio_labels.php) ;
 *   2. traductions LIVRÉES avec l'application (resources/cv-i18n/, voir CvI18nBundle) : toutes les langues, sans appel externe ;
 *   3. cache JSON  storage/app/cv-i18n/<langue>.json, produit par l'IA pour les textes ajoutés depuis (jamais requis) ;
 *   4. français (jamais de texte vide ni d'erreur).
 *
 * Sécurité :
 *   • le code de langue est validé contre la liste blanche de la config (aucun chemin construit depuis l'entrée brute) ;
 *   • à l'IA, on n'envoie QUE des textes fixes de l'application (jamais de donnée utilisateur) ;
 *   • la réponse est validée : seules les clés demandées sont gardées, les valeurs sont du texte brut borné (balises retirées) ;
 *   • la génération est protégée par un verrou de fichier (une seule à la fois par langue) ;
 *   • le rendu des CV ne déclenche JAMAIS d'appel IA : il lit seulement le cache.
 */
final class CvI18n
{
    private const CHUNK = 60;
    private const MAX_LEN = 300;

    /** Code de langue valide et connu, sinon null. */
    public static function normalize(string $lang): ?string
    {
        $lang = strtolower(trim($lang));

        return preg_match('/^[a-z]{2}$/', $lang) === 1 && isset(CvStudioConfig::languages()[$lang]) ? $lang : null;
    }

    /** Clé de recherche : apostrophes typographiques et espaces normalisés. */
    public static function key(string $s): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', str_replace(['’', '‘'], "'", $s)));
    }

    /** Textes français de l'interface (clés de config/cv_studio_ui.php → 'en'). @return list<string> */
    public static function sourceStrings(): array
    {
        return array_keys((array) config('cv_studio_ui.en', []));
    }

    /** Libellés fixes des modèles (source : bloc 'en'). @return list<string> */
    public static function sourceLabels(): array
    {
        return array_keys((array) config('cv_studio_labels.words.en', []));
    }

    /**
     * Dictionnaire de l'interface : français → traduction. Vide pour le français.
     *
     * @return array<string,string>
     */
    public static function ui(string $lang): array
    {
        $lang = self::normalize($lang);
        if ($lang === null || $lang === CvStudioConfig::defaultLanguage()) {
            return [];
        }
        if ($lang === 'en') {
            return (array) config('cv_studio_ui.en', []);
        }

        return (array) config("cv_studio_ui.$lang", []) + CvI18nBundle::ui($lang) + (array) (self::cache($lang)['ui'] ?? []);
    }

    /** Libellés fixes des modèles ajoutés par le cache (langues sans bloc écrit à la main). @return array<string,string> */
    public static function cachedLabels(string $lang): array
    {
        $lang = self::normalize($lang);

        return $lang === null ? [] : (array) (self::cache($lang)['labels'] ?? []);
    }

    /** Mois abrégés mis en cache (12 valeurs) ou null. @return list<string>|null */
    public static function cachedMonths(string $lang): ?array
    {
        $m = self::normalize($lang) === null ? null : (self::cache($lang)['months'] ?? null);

        return is_array($m) && count($m) === 12 ? array_values(array_map('strval', $m)) : null;
    }

    /** La langue est-elle déjà disponible (texte écrit à la main ou cache) ? */
    public static function isReady(string $lang): bool
    {
        $lang = self::normalize($lang);
        if ($lang === null) {
            return false;
        }

        return $lang === CvStudioConfig::defaultLanguage() || config("cv_studio_ui.$lang") !== null || CvI18nBundle::hasUi($lang) || self::cache($lang) !== [];
    }

    /**
     * Produit (une fois) les traductions d'une langue via l'IA et les met en cache.
     *
     * @return array{success:bool,status?:int,error?:string}
     */
    public static function generate(string $lang, AiTextService $ai): array
    {
        $lang = self::normalize($lang);
        if ($lang === null) {
            return ['success' => false, 'status' => 422, 'error' => 'Langue inconnue.'];
        }
        if (self::isReady($lang)) {
            return ['success' => true];
        }
        if (! $ai->isConfigured()) {
            return ['success' => false, 'status' => 503, 'error' => "La traduction automatique n'est pas configurée."];
        }

        File::ensureDirectoryExists(self::dir(), 0750);
        $lock = @fopen(self::dir() . "/$lang.lock", 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return ['success' => false, 'status' => 429, 'error' => 'Traduction en cours, réessayez dans un instant.'];
        }

        try {
            $name = (string) (config("cv_studio.language_english.$lang") ?? $lang);
            $ui = [];
            foreach (array_chunk(self::sourceStrings(), self::CHUNK) as $chunk) {
                $part = self::translateChunk($ai, $name, $chunk);
                if ($part === null) {
                    return ['success' => false, 'status' => 502, 'error' => "La traduction n'a pas pu être produite. Réessayez."];
                }
                $ui += $part;
            }
            $labels = self::translateChunk($ai, $name, self::sourceLabels()) ?? [];
            $months = self::translateMonths($ai, $name);

            self::store($lang, ['ui' => $ui, 'labels' => $labels, 'months' => $months, 'at' => time()]);

            return ['success' => true];
        } catch (Throwable $e) {
            return ['success' => false, 'status' => 502, 'error' => "La traduction n'a pas pu être produite."];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @param list<string> $keys @return array<string,string>|null */
    private static function translateChunk(AiTextService $ai, string $language, array $keys): ?array
    {
        $system = "You are a professional UI translator. Translate each JSON value from French into {$language}. "
            . 'Keep the keys EXACTLY as given. Keep the meaning short and natural for a CV-builder interface. '
            . 'Keep placeholders, punctuation such as "…", "→", "—", "Ex:" style prefixes and proper nouns. '
            . 'Output ONLY a valid JSON object, no comments, no markdown.';
        $payload = [];
        foreach ($keys as $k) {
            $payload[$k] = $k;
        }
        $res = $ai->complete($system, json_encode($payload, JSON_UNESCAPED_UNICODE), 6000, 0.1, 'i18n');
        if (! $res['success']) {
            return null;
        }
        $data = AiTextService::extractJson($res['text']);
        if ($data === null) {
            return null;
        }
        $out = [];
        foreach ($keys as $k) {
            $v = $data[$k] ?? null;
            if (is_string($v)) {
                $v = trim(strip_tags($v));
                if ($v !== '' && mb_strlen($v) <= self::MAX_LEN) {
                    $out[$k] = $v;
                }
            }
        }

        return $out;
    }

    /** @return list<string>|null */
    private static function translateMonths(AiTextService $ai, string $language): ?array
    {
        $res = $ai->complete(
            "Return ONLY a JSON array of the 12 abbreviated month names (January to December) in {$language}, as used on a CV (e.g. \"Jan\", \"Feb\"…). No other text.",
            'Months',
            300,
            0.0,
            'i18n'
        );
        if (! $res['success']) {
            return null;
        }
        $t = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($res['text'])));
        $arr = json_decode($t, true);
        if (! is_array($arr) || count($arr) !== 12) {
            return null;
        }
        $out = [];
        foreach ($arr as $m) {
            $m = is_string($m) ? trim(strip_tags($m)) : '';
            if ($m === '' || mb_strlen($m) > 12) {
                return null;
            }
            $out[] = $m;
        }

        return $out;
    }

    /* ─────────────────────────────── cache ─────────────────────────────── */

    private static array $memo = [];

    private static function dir(): string
    {
        return storage_path('app/cv-i18n');
    }

    /** @return array<string,mixed> */
    private static function cache(string $lang): array
    {
        if (isset(self::$memo[$lang])) {
            return self::$memo[$lang];
        }
        $file = self::dir() . "/$lang.json";
        $data = is_file($file) ? json_decode((string) @file_get_contents($file), true) : null;

        return self::$memo[$lang] = is_array($data) ? $data : [];
    }

    /** @param array<string,mixed> $data */
    private static function store(string $lang, array $data): void
    {
        $file = self::dir() . "/$lang.json";
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE));
        rename($tmp, $file);   // écriture atomique : un lecteur ne voit jamais un fichier à moitié écrit
        self::$memo[$lang] = $data;
    }

    /** Pour les tests. */
    public static function flushMemo(): void
    {
        self::$memo = [];
    }
}
