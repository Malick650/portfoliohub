<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Traduction des CV et des lettres (D-096) : tout ou rien, jamais un document à moitié traduit.
 *  - textes longs envoyés en plusieurs parties, pour que la réponse ne soit pas coupée ;
 *  - ce qui manque, ou revient mot pour mot, est redemandé une fois (l'IA gratuite oublie volontiers les mots courts) ;
 *  - ce qui a déjà été traduit pour la même personne est gardé 7 jours, chiffré : après une correction, seuls les textes changés partent à l'IA (D-172) ;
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
        $memoire = self::memoire($consigne);
        $recu = [];
        foreach ($champs as $k => $v) {   // déjà traduit : ni attente, ni coût
            if (($t = $memoire[self::cle((string) $k, $v)] ?? null) !== null && ($t = $nettoyer((string) $k, $t)) !== '') {
                $recu[$k] = $t;
            }
        }
        $connus = $recu;
        for ($tour = 0; $tour < 2; $tour++) {
            $reste = array_filter($champs, fn ($v, $k) => ! isset($recu[$k]) || ($tour === 1 && ! isset($connus[$k]) && self::oublie($v, $recu[$k])), ARRAY_FILTER_USE_BOTH);
            foreach (self::parties($reste) as $partie) {
                // clés courtes : le modèle ne peut pas les traduire ni les abîmer, et la réponse est plus rapide
                $noms = array_keys($partie);
                $envoi = array_combine(array_map(fn ($i) => 't' . $i, array_keys($noms)), array_values($partie));
                $r = $this->ai->complete($consigne . ($tour === 1 ? self::OUBLIS : ''), (string) json_encode($envoi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 4500, 0.1, 'cv_text');
                if (! $r['success']) {
                    if ($tour === 1 && array_diff_key($champs, $recu) === []) {
                        break;   // tout est déjà traduit : la seconde passe n'était qu'une amélioration
                    }
                    self::retenir($consigne, $memoire, $champs, $recu);   // panne au milieu : le prochain essai ne redemande que la suite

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
        self::retenir($consigne, $memoire, $champs, $recu);
        if (array_diff_key($champs, $recu) !== []) {
            return ['success' => false, 'status' => 502, 'error' => 'La traduction n’a pas abouti. Votre document n’a pas changé et rien n’a été décompté. Réessayez dans un instant.'];
        }

        return ['success' => true, 'translations' => array_replace($champs, $recu)];
    }

    private static function cle(string $champ, string $texte): string
    {
        return substr(sha1($champ . '|' . $texte), 0, 20);
    }

    /** Une mémoire par personne et par consigne (donc par langue) ; jamais partagée. */
    private static function place(string $consigne): ?string
    {
        $u = (int) auth()->id();

        return $u > 0 ? 'trad:' . $u . ':' . substr(sha1($consigne), 0, 20) : null;
    }

    /** @return array<string,string> */
    private static function memoire(string $consigne): array
    {
        $p = self::place($consigne);

        return $p === null ? [] : (array) rescue(fn () => ($v = Cache::get($p)) ? json_decode(Crypt::decryptString($v), true) : [], [], false);
    }

    private static function retenir(string $consigne, array $memoire, array $champs, array $recu): void
    {
        $p = self::place($consigne);
        $neuf = [];
        foreach ($p === null ? [] : $recu as $k => $t) {
            if (isset($champs[$k]) && ! self::oublie($champs[$k], $t)) {
                $neuf[self::cle((string) $k, $champs[$k])] = $t;
            }
        }
        if ($neuf !== []) {
            rescue(fn () => Cache::put($p, Crypt::encryptString((string) json_encode(array_slice($neuf + $memoire, 0, 300, true), JSON_UNESCAPED_UNICODE)), 7 * 86400), null, false);
        }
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
