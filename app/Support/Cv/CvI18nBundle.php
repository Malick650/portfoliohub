<?php

namespace App\Support\Cv;

/**
 * Traductions LIVRÉES avec l'application (fichiers de resources/cv-i18n/) : l'interface de l'éditeur, les libellés fixes
 * des modèles et les mois abrégés pour les langues qui n'ont pas de bloc écrit à la main dans config/.
 *
 * Pourquoi : la traduction par l'IA (CvI18n::generate) dépend d'une clé d'API, du réseau et d'un dossier inscriptible ;
 * quand l'un d'eux manque, le formulaire restait en français. Ces fichiers rendent chaque langue disponible tout de suite,
 * sans appel externe. L'IA ne sert plus que de complément pour un texte ajouté depuis (cache storage/app/cv-i18n/).
 *
 * FORMAT (un fichier PHP = une matrice « texte français → une traduction par langue ») :
 *
 *     return [
 *         'columns' => ['es', 'de', 'pt'],                 // langues des colonnes, dans l'ordre
 *         'rows' => [
 *             'Ajouter' => 'Añadir|Hinzufügen|Adicionar',   // une valeur par colonne, séparées par « | »
 *         ],
 *     ];
 *
 *   • resources/cv-i18n/ui/*.php      textes de l'interface (clés = celles de config/cv_studio_ui.php → 'en')
 *   • resources/cv-i18n/labels/*.php  libellés fixes des modèles (clés = celles de config/cv_studio_labels.php → 'words.en')
 *   • resources/cv-i18n/months.php    mois abrégés des langues sans liste dans config/ : 'rows' => ['nl' => '12 valeurs séparées par |', …]
 *
 * Ajouter un texte : une ligne dans le dernier fichier de ui/ (ou un nouveau fichier), TOUTES les colonnes remplies
 * (tests/cv-studio/run.php vérifie l'exhaustivité et la cohérence des espaces réservés {0}). Ajouter une langue : une
 * nouvelle colonne dans de NOUVEAUX fichiers (ne jamais décaler les colonnes existantes).
 *
 * Sécurité : ces fichiers appartiennent au code ; chaque valeur est de toute façon nettoyée (balises retirées, longueur bornée)
 * avant d'être servie au navigateur, qui l'insère en texte brut (jamais en HTML).
 */
final class CvI18nBundle
{
    private const MAX_LEN = 300;

    /** @var array<string,array<string,array<string,string>>> */
    private static array $memo = [];

    /** Traductions de l'interface pour `$lang` : français → traduction (vide si la langue n'est pas livrée). @return array<string,string> */
    public static function ui(string $lang): array
    {
        return self::load('ui', $lang) + self::monthStrings($lang);
    }

    /** Libellés fixes des modèles pour `$lang`. @return array<string,string> */
    public static function labels(string $lang): array
    {
        return self::load('labels', $lang);
    }

    /** Mois abrégés (12 valeurs) ou null. @return list<string>|null */
    public static function months(string $lang): ?array
    {
        $all = self::allMonths();

        return $all[$lang] ?? null;
    }

    /**
     * Toutes les listes de mois connues (code de langue → 12 mois) : celles de config/cv_studio_labels.php (fr, en, es, de, pt, it)
     * puis celles de resources/cv-i18n/months.php (une ligne par langue : 'nl' => '12 valeurs séparées par |').
     * Sert à afficher une date dans la langue du CV et à reconnaître un mois saisi.
     *
     * @return array<string,list<string>>
     */
    public static function allMonths(): array
    {
        if (isset(self::$memo['months']['*'])) {
            return self::$memo['months']['*'];
        }
        $out = [];
        foreach ((array) config('cv_studio_labels.months', []) as $code => $list) {
            if (is_array($list) && count($list) === 12) {
                $out[(string) $code] = array_values(array_map('strval', $list));
            }
        }
        $file = self::dir() . '/months.php';
        $def = is_file($file) ? require $file : [];
        foreach ((array) ($def['rows'] ?? []) as $code => $row) {
            $vals = self::split((string) $row, 12);
            if ($vals !== null && is_string($code) && preg_match('/^[a-z]{2}$/', $code) === 1 && ! isset($out[$code])) {
                $out[$code] = $vals;
            }
        }

        return self::$memo['months']['*'] = $out;
    }

    /** La langue a-t-elle une interface livrée ? */
    public static function hasUi(string $lang): bool
    {
        return self::load('ui', $lang) !== [];
    }

    /** Codes de langue disponibles dans l'interface livrée. @return list<string> */
    public static function languages(): array
    {
        $langs = [];
        foreach (self::files('ui') as $file) {
            foreach ((array) (require $file)['columns'] ?? [] as $c) {
                if (is_string($c)) {
                    $langs[$c] = true;
                }
            }
        }

        return array_keys($langs);
    }

    /** Contrôle d'un fichier de matrice : lignes à la mauvaise taille, valeurs vides… Sert aux tests. @return list<string> */
    public static function problems(string $kind): array
    {
        $out = [];
        foreach (self::files($kind) as $file) {
            $def = require $file;
            $n = count((array) ($def['columns'] ?? []));
            foreach ((array) ($def['rows'] ?? []) as $fr => $row) {
                $vals = explode('|', (string) $row);
                if (count($vals) !== $n) {
                    $out[] = basename($file) . ' : « ' . $fr . ' » a ' . count($vals) . ' valeurs au lieu de ' . $n;
                    continue;
                }
                foreach ($vals as $i => $v) {
                    if (trim($v) === '') {
                        $out[] = basename($file) . ' : « ' . $fr . ' » : valeur vide (' . ($def['columns'][$i] ?? '?') . ')';
                    }
                }
            }
        }

        return $out;
    }

    /** Vide la mémoire (tests). */
    public static function flush(): void
    {
        self::$memo = [];
    }

    /* ─────────────────────────────── interne ─────────────────────────────── */

    private static function dir(): string
    {
        return function_exists('resource_path') ? resource_path('cv-i18n') : dirname(__DIR__, 3) . '/resources/cv-i18n';
    }

    /** @return list<string> */
    private static function files(string $kind): array
    {
        $list = glob(self::dir() . '/' . $kind . '/*.php') ?: [];
        sort($list);

        return $list;
    }

    /** @return list<string>|null  les valeurs si leur nombre est exact, sinon null */
    private static function split(string $row, int $count): ?array
    {
        $vals = array_map('trim', explode('|', $row));

        return count($vals) === $count && ! in_array('', $vals, true) ? $vals : null;
    }

    /** @return array<string,string> */
    private static function load(string $kind, string $lang): array
    {
        if (preg_match('/^[a-z]{2}$/', $lang) !== 1) {
            return [];
        }
        if (isset(self::$memo[$kind][$lang])) {
            return self::$memo[$kind][$lang];
        }
        $out = [];
        foreach (self::files($kind) as $file) {
            $def = require $file;
            $col = array_search($lang, (array) ($def['columns'] ?? []), true);
            if ($col === false) {
                continue;
            }
            $n = count($def['columns']);
            foreach ((array) ($def['rows'] ?? []) as $fr => $row) {
                $vals = explode('|', (string) $row);
                if (count($vals) !== $n) {
                    continue;   // ligne mal formée : ignorée (le test la signale), jamais de décalage de colonnes
                }
                $v = trim(strip_tags($vals[$col]));
                if ($v !== '' && mb_strlen($v) <= self::MAX_LEN) {
                    $out[CvI18n::key((string) $fr)] = $v;
                }
            }
        }

        return self::$memo[$kind][$lang] = $out;
    }

    /** Les 12 mois français abrégés (clés de l'interface) → mois de la langue. @return array<string,string> */
    private static function monthStrings(string $lang): array
    {
        $all = self::allMonths();
        if (! isset($all['fr'], $all[$lang])) {
            return [];
        }
        $out = [];
        foreach ($all['fr'] as $i => $fr) {
            $out[CvI18n::key($fr)] = $all[$lang][$i];
        }

        return $out;
    }
}
