<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Recherche;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Noyau\Villes;
use App\Services\Opportunites\Pipeline\Qualite;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Comprend une recherche écrite comme on parle (D-132) : « je cherche des offres dans la comptabilité aux environs de Cotonou, Calavi »
 * devient métier = comptabilité, villes = Cotonou et Abomey-Calavi. Sans IA : la réponse est immédiate et toujours la même.
 * Une entreprise (« chez SUNU », « entreprise MTN ») est gardée en mémoire : elle sert aussi aux recherches des autres.
 */
final class Phrase
{
    /** Débuts de phrase et mots de liaison retirés du métier. */
    private const VIDE = '/\b(bonjour|bonsoir|svp|s il vous plait|stp|je (suis|veux|voudrais|souhaite\w*|cherche|recherche)|j aimerais|nous cherchons|on cherche|trouve[rz]?( moi)?|cherche[rz]?( moi)?|recherche[rz]?|montre[rz]?( moi)?|donne[rz]?( moi)?|a la recherche'
        . '|(des |les |une? |l )?(offres?|annonces?|opportunites?|postes?|places?)( d| de)?( emplois?| travail| recrutements?)?|(un |du |des |d )?(emplois?|travail|boulot|job|jobs)|travailler|dans (le |la |l )?(domaines?|secteurs?|metiers?|milieux?)( de| du| des| d)?|(le |la |les )?(domaines?|secteurs?)( de| du| des| d)?'
        . '|(comme|en tant que|en qualite de)|aux? (environs?|alentours)( de| d)?|pres( de| d)|autour( de| d)|vers|proche( de| d)?|cote de|zone( de)?|region( de)?|ville( de)?|recents?|recentes?|urgents?|en ce moment|actuellement|disponibles?|moi|merci)\b/u';

    /** Façons de parler sans métier (D-171) ; retirées seulement dans une phrase. */
    private const PAROLES = [
        '/\b(i am|i m|im) (looking|searching) for\b|\b(looking|searching) for\b|\bi (want|need|would like)( to (work|find|get))?( as)?\b/u',
        '/\bquelque chose\b|\bn importe (quel|quoi)\w*|\b(j ai |j aurais |nous avons )?besoin( d(e|u)?)?\b|\bque (puis je|peux je|je peux|je puis) faire\b|\bpuis je\b|\bs il y a\b|\b(est ce qu il y a|y a t il)\b/u',
        '/\b(j ai|je possede|titulaire d|avec|ayant) (une? )?(licence|master|bts|dut|bac( \d)?|doctorat|diplome|formation|cap|bepc)( professionnelle?)?( (en|de|d))?\b/u',
        '/\b(avec )?(au moins |plus de )?\d+ an(nee)?s?( d)?( experience)?\b/u',
        '/^(avis de )?recrutements?( d| de| en)? (?=\S)/u',
    ];

    /** Précisions qui ne sont pas un métier : retirées, sauf quand la personne n'a rien écrit d'autre. */
    private const PRECISIONS = '/\b((tres )?bien (paye|remunere)\w*|sans (diplome|experience|qualification)s?|(pour )?(debutant|junior accepte)e?s?|(a|en) temps (partiel|plein)|a mi temps|serieu(x|se)s?|rapidement|vite|maintenant|aujourd hui)\b/u';

    /** Quartiers et communes que les gens écrivent à la place de la ville (D-171). */
    private const QUARTIERS = [
        'BJ' => ['Abomey-Calavi' => 'godomey|akassato|togoudo|zogbadje|tankpe|arconville|cococodji|cocotomey|glo djigbe|ouedo|hevie|zinvie', 'Cotonou' => 'akpakpa|fidjrosse|cadjehoun|gbegamey|menontin|zogbo|dantokpa|vedoko|fifadji|agontikon|haie vive|sainte rita|kouhounou|ganhi',
            'Porto-Novo' => 'ouando|djegan kpevi', 'Sèmè-Kpodji' => 'ekpe|krake|agblangandan|seme podji'],
        'TG' => ['Lomé' => 'agoe|agoe nyive|adidogome|tokoin|hedzranawoe|nyekonakpoe|baguida|avepozo'],
        'CI' => ['Abidjan' => 'cocody|yopougon|marcory|abobo|adjame|treichville|koumassi|port bouet|attecoube|riviera palmeraie|angre'],
        'SN' => ['Dakar' => 'almadies|ouakam|parcelles assainies|grand yoff|yoff|liberte 6|sacre coeur|ngor'],
        'CM' => ['Douala' => 'bonanjo|bonaberi|bonamoussadi|akwa|deido', 'Yaoundé' => 'bastos|mvan|biyem assi|nlongkak'],
        'BF' => ['Ouagadougou' => 'ouaga 2000|ouaga|tampouy|pissy|gounghin'],
    ];

    private const LIAISONS = ['a', 'au', 'aux', 'de', 'du', 'des', 'd', 'la', 'le', 'les', 'l', 'un', 'une', 'et', 'ou', 'en', 'dans', 'pour', 'sur', 'chez', 'par', 'avec', 'the', 'in', 'of', 'for'];

    /**
     * @return array{q:string, lieu:string, pays:string, cat:string, entreprise:string, change:bool}
     */
    public static function lire(string $q, string $lieu, string $pays, string $cat): array
    {
        $r = ['q' => trim($q), 'lieu' => trim($lieu), 'pays' => $pays, 'cat' => $cat, 'entreprise' => '', 'change' => false];
        $n = Texte::normaliser($q);
        if ($n === '') {
            return $r;
        }
        $avant = $r;
        $phrase = str_word_count($n) >= 4 || preg_match('/\b(chez|entreprise|societe|dans|domaine|secteur|cherche|environs|vers|a|au|en|ou|looking|searching|besoin)\b/', $n);

        // 1. entreprise : « chez SUNU », « l'entreprise Bénin Télécoms »
        if (preg_match('/\b(?:chez|(?:dans |de |pour )?l?[\x27’ ]?\s?(?:entreprise|soci[ée]t[ée]|compagnie|groupe|cabinet))\s+(?!de\b|du\b|d[\x27’])([\p{L}\p{N}][\p{L}\p{N}&.\x27’ -]{1,50}?)(?=\s+(?:[àa]|au|aux|en|dans|pour|comme|vers|pr[èe]s)\s|[,;.]|$)/iu', $q, $m)) {
            $r['entreprise'] = trim($m[1]);
            $n = trim((string) preg_replace('/\b(chez|(dans |de |pour )?(l )?(entreprise|societe|compagnie|groupe|cabinet)) ' . preg_quote(Texte::normaliser($m[1]), '/') . '\b/u', ' ', $n));
        }

        // phrase entière : les façons de parler s'en vont ; un quartier devient sa ville
        $dit = $n;
        if ($phrase || str_contains($n, 'recrutement')) {
            $court = self::net((string) preg_replace(self::PAROLES, ' ', $n));
            $sans = self::net((string) preg_replace(self::PRECISIONS, ' ', $court));
            $n = trim((string) preg_replace(self::VIDE, ' ', $sans)) !== '' ? $sans : $court;
        }
        foreach ($r['lieu'] === '' ? self::QUARTIERS : [] as $code => $villes) {
            if ($r['pays'] !== $code && $r['pays'] !== Pays::TOUS) {
                continue;
            }
            foreach ($villes as $ville => $noms) {
                $n = (string) preg_replace('/\b(' . $noms . ')\b/u', 'a ' . Texte::normaliser(str_replace('-', ' ', $ville)), $n);
            }
        }
        $phrase = $phrase || $n !== $dit;

        // 2. pays nommé : « au Togo », « en Côte d'Ivoire »
        if (preg_match_all('/\b(?:au|aux|en|du|in) (\p{L}+(?: \p{L}+){0,2})/u', $n, $mm)) {
            foreach ($mm[1] as $suite) {
                $mots = explode(' ', $suite);
                for ($k = count($mots); $k > 0; $k--) {
                    $nom = implode(' ', array_slice($mots, 0, $k));
                    $code = mb_strlen($nom) >= 4 ? JobSearchEngine::resolveCountry($nom) : null;
                    if ($code !== null) {
                        $r['pays'] = $code;
                        $n = trim((string) preg_replace('/\b(au|aux|en|du|in) ' . preg_quote($nom, '/') . '\b/u', ' ', $n));
                        break 2;
                    }
                }
            }
        }

        // pays cherché répété à la fin : « recrutement ONG Bénin »
        if ($phrase && $r['pays'] !== Pays::TOUS && preg_match('/^(.+) (\p{L}{4,}(?: \p{L}+){0,2})$/u', $n, $m) && JobSearchEngine::resolveCountry($m[2]) === $r['pays']) {
            $n = $m[1];
        }

        // 3. villes du pays cherché ; une ville d'ailleurs seulement si la phrase dit « à … », « vers … »
        if ($r['lieu'] === '') {
            $villes = [];
            foreach (Villes::toutes($n) as [$nom, $code, $cle]) {
                $dit = (bool) preg_match('/\b(a|vers|de|sur|pres de|environs de|autour de|in|near|around) ' . preg_quote($cle, '/') . '\b/u', $n);
                if ($r['pays'] === Pays::TOUS ? ! $dit : ($code !== $r['pays'] && ! ($dit && $villes === []))) {
                    continue;
                }
                if ($n === $cle && $r['pays'] === Pays::TOUS) {
                    continue;
                }
                if ($code !== $r['pays'] && $r['pays'] !== Pays::TOUS) {
                    $r['pays'] = $code;   // « à Lomé » en cherchant au Bénin : la personne a dit où elle veut travailler
                }
                $villes[$nom] = true;
                $n = trim((string) preg_replace('/\b' . preg_quote($cle, '/') . '\b/u', ' ', $n));
            }
            $r['lieu'] = implode(', ', array_slice(array_keys($villes), 0, 4));
        }

        // 4. type d'offre dit dans une phrase
        if ($phrase && $cat === 'tout' && preg_match('/\b(stages?|bourses?)\b/', $n, $m) && ! preg_match('/\bbourse de (valeurs|paris)\b/', $n)) {
            $r['cat'] = rtrim($m[1], 's') === 'stage' ? 'stage' : 'bourse';
            $n = trim((string) preg_replace('/\b(un |une |des |les )?(stages?|bourses?)( d etudes?| academiques?| professionnels?)?( en| de| d| dans)?\b/u', ' ', $n));
        }

        // 5. ce qui reste : le ou les métiers, séparés par « ou » ou une virgule (« web et mobile » reste un seul métier)
        if ($phrase || $r !== $avant) {
            $n = (string) preg_replace('/\s+/', ' ', (string) preg_replace(self::VIDE, ' ', $n));
            if ($r['cat'] === 'bourse') {
                $n = (string) preg_replace('/\b(etudier|etudes?)\b/u', ' ', $n);
            }
            $parts = [];
            foreach (preg_split('/\bou\b|,/u', $n) ?: [] as $p) {
                $mots = preg_split('/\s+/', trim($p), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                while ($mots !== [] && in_array($mots[0], self::LIAISONS, true)) {
                    array_shift($mots);
                }
                while ($mots !== [] && in_array(end($mots), self::LIAISONS, true)) {
                    array_pop($mots);
                }
                if ($mots !== [] && mb_strlen(implode('', $mots)) >= 2) {
                    $parts[] = implode(' ', $mots);
                }
            }
            $metier = self::rendre(implode(', ', array_slice(array_unique($parts), 0, 3)), $q);
            $metier = $metier === 'nuit' ? 'travail de nuit' : $metier;
            $r['q'] = trim($metier . ($r['entreprise'] !== '' ? ' ' . $r['entreprise'] : ''));
        }
        if ($r['entreprise'] !== '') {
            Cache::put('opp:entreprise:' . sha1(Texte::normaliser($r['entreprise'])), 1, 86400 * 90);
        }
        $r['change'] = $r['lieu'] !== $avant['lieu'] || $r['pays'] !== $avant['pays'] || $r['cat'] !== $avant['cat'] || Texte::normaliser($r['q']) !== Texte::normaliser($avant['q']);
        if (! $r['change']) {
            $r['q'] = $avant['q'];
        }

        return $r;
    }

    private static function net(string $t): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $t));
    }

    /** La recherche est-elle le nom d'une entreprise ? (dite par quelqu'un, ou déjà vue comme employeur) : ni synonymes, ni traduction. */
    public static function estEntreprise(string $q): bool
    {
        $n = Texte::normaliser($q);
        if (mb_strlen($n) < 3 || Qualite::nommeMetier($n)) {
            return false;
        }
        if (Cache::has('opp:entreprise:' . sha1($n))) {
            return true;
        }
        try {
            return DB::table('job_offers')->where('employeur', 'like', addcslashes(trim($q), '%_\\') . '%')->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /** Remet les accents et les majuscules tapés par la personne. */
    private static function rendre(string $metier, string $origine): string
    {
        $mots = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', $origine, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $m) {
            $mots[Texte::normaliser($m)] ??= $m;
        }

        return (string) preg_replace_callback('/[\p{L}\p{N}]+/u', fn ($m) => $mots[$m[0]] ?? $m[0], $metier);
    }
}
