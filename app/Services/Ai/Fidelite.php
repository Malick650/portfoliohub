<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Services\Opportunites\Noyau\Texte;

/**
 * Un texte écrit par l'IA ne garde que ce que la personne a réellement fourni (D-136) : la phrase ou la puce qui contient un nombre inconnu,
 * ou qui s'attribue une exigence signalée comme absente du CV, est retirée ; le reste du texte est gardé.
 */
final class Fidelite
{
    /** Ce qu'une IA ajoute le plus souvent pour plaire au recruteur : accepté seulement si le CV le dit. */
    private const FLATTEURS = 'encadr|supervis|manag|dirig|pilot|leadership|bilingue|certifi|expert|form(?:e|er|ation) (?:et accompagn|des? (?:collegues|equipe|assistant|collaborateur))|optimis|mentor|supervise|led a team';

    private const LETTRES = ['un' => 1, 'une' => 1, 'deux' => 2, 'trois' => 3, 'quatre' => 4, 'cinq' => 5, 'six' => 6, 'sept' => 7, 'huit' => 8, 'neuf' => 9, 'dix' => 10, 'douze' => 12, 'quinze' => 15, 'vingt' => 20,
        'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10];

    /**
     * @param  list<string>  $absents  exigences de l'offre que le CV ne contient pas
     * @param  ?string  $cv  le CV seul, quand $source contient aussi l'annonce (lettre) : une phrase sur soi est alors comparée au CV
     */
    public static function garder(string $texte, string $source, array $absents = [], ?string $cv = null): string
    {
        $connus = array_flip(self::nombres($source));
        $src = ' ' . Texte::normaliser($cv ?? $source) . ' ';
        $refuses = [];
        foreach ($absents as $a) {
            $n = Texte::normaliser((string) $a);
            if (mb_strlen($n) >= 3 && substr_count($n, ' ') < 4 && ! str_contains($src, ' ' . $n . ' ')) {
                $refuses[] = ' ' . $n . ' ';
            }
        }
        $bon = function (string $bout) use ($connus, $refuses, $src, $cv): bool {
            $b = ' ' . Texte::normaliser(strip_tags(str_replace('<', ' <', $bout))) . ' ';
            foreach (self::nombres($bout) as $n) {
                if (! isset($connus[$n])) {
                    return false;
                }
            }
            // dans une lettre, « vous cherchez à encadrer… » parle de l'offre : seules les phrases sur soi sont vérifiées
            if ($cv !== null && preg_match('/ (?:j|je|m|me|mon|ma|mes|i|my|me) /', $b) !== 1) {
                return true;
            }
            foreach ($refuses as $r) {
                if (str_contains($b, $r)) {
                    return false;
                }
            }
            preg_match_all('/ (' . self::FLATTEURS . ')/', $b, $f);
            foreach ($f[1] as $mot) {
                if (! str_contains($src, ' ' . $mot)) {
                    return false;
                }
            }
            if ($cv === null) {   // CV : au moins la moitié des mots utiles viennent du CV, sinon la tâche est imaginée
                $mots = array_filter(explode(' ', trim($b)), fn ($m) => strlen($m) > 4);
                $vus = count(array_filter($mots, fn ($m) => str_contains($src, ' ' . substr($m, 0, max(4, strlen($m) - 4)))));

                return count($mots) < 3 || $vus / count($mots) >= .5;
            }

            return true;
        };
        if (stripos($texte, '<li') !== false) {
            $net = (string) preg_replace_callback('~<li\b[^>]*>.*?</li>~isu', fn ($m) => $bon($m[0]) ? $m[0] : '', $texte);

            return stripos($net, '<li') !== false ? trim($net) : '';
        }
        $paras = [];
        foreach (preg_split('/\R{2,}/u', $texte) ?: [] as $p) {
            $phrases = array_filter(preg_split('/(?<=[.!?…])\s+(?=[\p{Lu}«"“])/u', $p) ?: [], $bon);
            if ($phrases !== []) {
                $paras[] = implode(' ', $phrases);
            }
        }

        return trim(implode("\n\n", $paras));
    }

    /** Le texte réécrit dit-il encore l'essentiel de l'original ? Tous ses chiffres et la plupart de ses mots utiles. */
    public static function complet(string $nouveau, string $original): bool
    {
        if (array_diff(self::nombres($original), self::nombres($nouveau)) !== []) {
            return false;
        }
        $n = ' ' . Texte::normaliser(strip_tags(str_replace('<', ' <', $nouveau))) . ' ';
        $mots = array_unique(array_filter(explode(' ', Texte::normaliser(strip_tags(str_replace('<', ' <', $original)))), fn ($m) => strlen($m) > 4));
        $vus = count(array_filter($mots, fn ($m) => str_contains($n, ' ' . substr($m, 0, max(4, strlen($m) - 3)))));

        return $mots === [] || $vus / count($mots) >= .6;
    }

    /** Durée d'un poste calculée depuis ses dates (« 5 ans », « 8 mois ») ; vide si les dates ne suffisent pas. */
    public static function duree(mixed $debut, mixed $fin, bool $enCours = false): string
    {
        $mois = function (mixed $d): ?int {
            $d = (string) (is_scalar($d) ? $d : '');
            if (preg_match('~^\s*(?:\d{1,2}/)?(\d{1,2})/((?:19|20)\d{2})\s*$~', $d, $m)) {
                return (int) $m[2] * 12 + (int) $m[1];
            }

            return preg_match('~^\s*((?:19|20)\d{2})-(\d{1,2})~', $d, $m) ? (int) $m[1] * 12 + (int) $m[2] : null;
        };
        $a = $mois($debut);
        $b = $enCours ? (int) date('Y') * 12 + (int) date('n') : $mois($fin);
        if ($a === null || $b === null || $b < $a || $b - $a > 600) {
            return '';
        }
        $n = $b - $a + 1;

        return $n < 12 ? $n . ' mois' : intdiv($n, 12) . (intdiv($n, 12) > 1 ? ' ans' : ' an');
    }

    /** « 1 500 000 » et « 1500000 » sont le même nombre. @return list<string> */
    private static function nombres(string $t): array
    {
        $t = (string) preg_replace('/(?<=\d)[ \x{00A0}\x{202F}.,](?=\d{3}(?!\d))/u', '', html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5));
        // « cinq ans » est un chiffre comme « 5 ans »
        $t = (string) preg_replace_callback('/\b(' . implode('|', array_keys(self::LETTRES)) . ')(?=\s+(?:ans?|ann[ée]es?|mois|years?|months?)\b)/iu', fn ($m) => (string) self::LETTRES[mb_strtolower($m[1])], $t);
        preg_match_all('/\d+/', $t, $m);

        return array_map(fn ($n) => ltrim($n, '0') ?: '0', $m[0]);
    }
}
