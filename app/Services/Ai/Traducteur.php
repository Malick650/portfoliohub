<?php

declare(strict_types=1);

namespace App\Services\Ai;

/**
 * Traduction des CV et des lettres (D-096) : tout ou rien, jamais un document à moitié traduit.
 *  - textes longs envoyés en plusieurs parties, pour que la réponse ne soit pas coupée ;
 *  - ce qui manque, ou revient mot pour mot, est redemandé une fois (l'IA gratuite oublie volontiers les mots courts) ;
 *  - s'il manque encore un texte, la traduction est refusée : le document reste comme il était et rien n'est décompté.
 */
final class Traducteur
{
    private const PARTIE = 3800;   // caractères envoyés par demande

    private const OUBLIS = ' IMPORTANT: a first pass left these values in the source language by mistake. Translate every one of them now, even single words '
        . '(job titles, nationalities, skills, hobbies). Return a value unchanged ONLY if it is a brand, a software, a person, a company or a place, or if the word is truly the same in both languages.';

    public function __construct(private AiTextService $ai) {}

    /**
     * @param  array<string,string>  $champs
     * @param  callable(string,string):string  $nettoyer  (clé, texte reçu) → texte sûr
     * @return array{success:true,translations:array<string,string>}|array{success:false,status:int,error:string}
     */
    public function traduire(array $champs, string $consigne, callable $nettoyer): array
    {
        @set_time_limit(240);
        $recu = [];
        for ($tour = 0; $tour < 2; $tour++) {
            $reste = array_filter($champs, fn ($v, $k) => ! isset($recu[$k]) || ($tour === 1 && self::oublie($v, $recu[$k])), ARRAY_FILTER_USE_BOTH);
            foreach (self::parties($reste) as $partie) {
                // clés courtes : le modèle ne peut pas les traduire ni les abîmer, et la réponse est plus rapide
                $noms = array_keys($partie);
                $envoi = array_combine(array_map(fn ($i) => 't' . $i, array_keys($noms)), array_values($partie));
                $r = $this->ai->complete($consigne . ($tour === 1 ? self::OUBLIS : ''), (string) json_encode($envoi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 4500, 0.1, 'cv_text');
                if (! $r['success']) {
                    if ($tour === 1 && array_diff_key($champs, $recu) === []) {
                        break;   // tout est déjà traduit : la seconde passe n'était qu'une amélioration
                    }

                    return $r;
                }
                foreach (AiTextService::extractJson($r['text']) ?? [] as $k => $v) {
                    $nom = preg_match('/^t(\d+)$/', (string) $k, $m) ? ($noms[(int) $m[1]] ?? null) : (array_key_exists($k, $partie) ? $k : null);
                    if ($nom !== null && is_string($v) && ($v = $nettoyer((string) $nom, $v)) !== '') {
                        $recu[$nom] = $v;
                    }
                }
            }
        }
        if (array_diff_key($champs, $recu) !== []) {
            return ['success' => false, 'status' => 502, 'error' => 'La traduction n’a pas abouti. Votre document n’a pas changé et rien n’a été décompté. Réessayez dans un instant.'];
        }

        return ['success' => true, 'translations' => array_replace($champs, $recu)];
    }

    /** Texte revenu mot pour mot : sans doute oublié. La seconde passe tranche (un logiciel ou un nom reste pareil). */
    private static function oublie(string $avant, string $apres): bool
    {
        return mb_strtolower(trim(strip_tags($avant))) === mb_strtolower(trim(strip_tags($apres)));
    }

    /** @return list<array<string,string>> */
    private static function parties(array $champs): array
    {
        $out = [];
        $n = $taille = 0;
        foreach ($champs as $k => $v) {
            $l = mb_strlen($v) + 12;
            if ($taille > 0 && $taille + $l > self::PARTIE) {
                $n++;
                $taille = 0;
            }
            $out[$n][$k] = $v;
            $taille += $l;
        }

        return array_values($out);
    }
}
