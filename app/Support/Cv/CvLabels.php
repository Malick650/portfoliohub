<?php

namespace App\Support\Cv;

/**
 * Traduction des LIBELLÉS FIXES des modèles de CV et affichage des dates (config/cv_studio_labels.php).
 *
 * Règles :
 *  • le français est la langue source : le texte français du modèle sert de clé ;
 *  • un libellé sans traduction s'affiche en français (jamais vide, jamais d'erreur) ;
 *  • le texte saisi par l'utilisateur n'est JAMAIS traduit ici (voir le traducteur IA, Studio.translate).
 *
 * Les dates saisies librement (« Jan 2022 », « 01/2022 », « 2022-01 ») sont reformatées SEULEMENT si on sait les lire ;
 * sinon elles sont affichées telles quelles. Une année seule (« 2022 ») n'est jamais modifiée.
 */
final class CvLabels
{
    /** Traduit un libellé français ; renvoie le libellé inchangé si la langue est le français ou si la traduction manque. */
    public static function translate(string $fr, string $lang): string
    {
        if ($lang === '' || $lang === CvStudioConfig::defaultLanguage()) {
            return $fr;
        }
        $words = (array) (config('cv_studio_labels.words.' . $lang) ?? ((CvI18nBundle::labels($lang) + CvI18n::cachedLabels($lang)) ?: null));
        if ($words === []) {
            return $fr;
        }
        $key = str_replace('’', "'", $fr);

        // « Naissance : » → traduction de « Naissance » + deux-points collés (usage hors français).
        if (preg_match('/^(.*?)\s*:\s*$/u', $key, $m) && isset($words[$m[1]])) {
            return $words[$m[1]] . ':';
        }

        return $words[$key] ?? $fr;
    }

    /**
     * Date saisie librement → date dans le format choisi ('short' = « janv. 2022 », 'numeric' = « 01/2022 »).
     * Aucun format choisi, ou date non reconnue : texte inchangé.
     */
    public static function periodDate(string $text, string $lang, ?string $style): string
    {
        $text = trim($text);
        if (preg_match('/^(?:pr[ée]sent|aujourd[\'’ ]?hui|(?:à|a) ce jour|ce jour|en cours|actuel(?:lement)?|current|now)$/iu', $text)) {
            return self::translate('Présent', $lang);
        }
        if ($text === '' || ! in_array($style, CvDesign::DATE_FORMATS, true)) {
            return $text;
        }
        $month = $year = null;
        if (preg_match('#^(\d{1,2})\s*[/\-.]\s*(\d{4})$#', $text, $m)) {
            [$month, $year] = [(int) $m[1], (int) $m[2]];
        } elseif (preg_match('#^(\d{4})\s*[/\-.]\s*(\d{1,2})$#', $text, $m)) {
            [$year, $month] = [(int) $m[1], (int) $m[2]];
        } elseif (preg_match('/^([\p{L}.]+)\s+(\d{4})$/u', $text, $m)) {
            $month = self::monthFromName($m[1]);
            $year = (int) $m[2];
        }
        if (! $month || $month < 1 || $month > 12 || ! $year) {
            return $text;
        }

        return self::formatMonth($month, $year, $lang, $style);
    }

    /**
     * Date de naissance (AAAA-MM-JJ…) → texte. Sans format choisi (ou « numeric ») : « 08/07/1994 », EXACTEMENT comme avant.
     * 'short' : « 8 juil. 1994 » (mois dans la langue du CV).
     */
    public static function birthDate(?string $value, string $lang, ?string $style): string
    {
        if (! $value) {
            return '';
        }
        $t = strtotime($value);
        if (! $t) {
            return $value;
        }
        if ($style !== 'short') {
            return date('d/m/Y', $t);
        }

        return (int) date('j', $t) . ' ' . self::monthLabel((int) date('n', $t), $lang) . ' ' . date('Y', $t);
    }

    /* ─────────────────────────────── interne ─────────────────────────────── */

    private static function monthLabel(int $month, string $lang): string
    {
        $months = (array) (config("cv_studio_labels.months.$lang") ?? CvI18nBundle::months($lang) ?? CvI18n::cachedMonths($lang) ?? config('cv_studio_labels.months.en'));

        return (string) ($months[$month - 1] ?? '');
    }

    private static function formatMonth(int $month, int $year, string $lang, string $style): string
    {
        return $style === 'numeric'
            ? sprintf('%02d/%d', $month, $year)
            : self::monthLabel($month, $lang) . ' ' . $year;
    }

    /** « Janv. », « Août », « mär », « янв. » → n° du mois (casse, accents et point ignorés), ou null. */
    private static function monthFromName(string $name): ?int
    {
        $n = self::fold($name);
        $names = (array) config('cv_studio_labels.month_names', []);
        if (isset($names[$n])) {
            return (int) $names[$n];
        }
        // Mois abrégés des autres langues (resources/cv-i18n/months.php) : « sty » → 1, « янв » → 1…
        foreach (CvI18nBundle::allMonths() as $list) {
            foreach ($list as $i => $label) {
                if (self::fold($label) === $n) {
                    return $i + 1;
                }
            }
        }

        return null;
    }

    private static function fold(string $s): string
    {
        $s = mb_strtolower(trim($s, ". \t"), 'UTF-8');

        return strtr($s, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'û' => 'u', 'ô' => 'o', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ç' => 'c', 'ã' => 'a', 'à' => 'a', 'î' => 'i', 'ï' => 'i']);
    }
}
