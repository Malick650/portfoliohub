<?php

namespace App\Support\Cv;

use Illuminate\Support\Str;

/**
 * Lien public d'un CV (« /cv/{slug} ») — généré par le serveur, jamais saisi par l'utilisateur.
 *
 * Règles
 *   - À la CRÉATION : « prénom-nom » (accents retirés, minuscules, tirets). Si le lien est déjà pris, on ajoute « -2 », « -3 »…
 *   - À la MODIFICATION : le lien ne change jamais (une adresse partagée ou imprimée reste valable, même si on corrige son nom).
 *   - Unicité : garantie deux fois — par le choix d'un lien libre (next) ET par l'index unique « uk_cv_slug » de la base ;
 *     si deux créations simultanées choisissent le même lien, la seconde reprend avec un suffixe aléatoire (randomized).
 *
 * Cette classe ne touche pas à la base : elle reçoit la liste des liens déjà pris (voir CvService::newSlug).
 * Format garanti : ^[a-z0-9-]{2,100}$ (celui attendu par les routes publiques, l'impression et les statistiques).
 */
final class CvSlug
{
    /** Longueur maximale de la colonne cv.slug. */
    public const MAX_LENGTH = 100;

    /** Longueur maximale de la partie « prénom-nom » : laisse de la place au suffixe (« -2 », « -3f9a1 »…). */
    private const BASE_MAX = 80;

    /** Valeur de repli quand le nom ne contient aucune lettre ou chiffre exploitable (écriture non latine, symboles…). */
    private const FALLBACK = 'cv';

    /** « Jean-Pierre », « Dupont » → « jean-pierre-dupont ». Jamais vide, toujours au bon format. */
    public static function base(string $prenom, string $nom): string
    {
        $base = Str::slug(trim($prenom . ' ' . $nom), '-');
        $base = trim(mb_substr($base, 0, self::BASE_MAX), '-');

        return strlen($base) >= 2 ? $base : self::FALLBACK;
    }

    /**
     * Premier lien libre : « base », puis « base-2 », « base-3 »…
     *
     * @param  iterable<string>  $taken  liens déjà utilisés (au minimum ceux qui commencent par $base)
     */
    public static function next(string $base, iterable $taken): string
    {
        $used = [];
        foreach ($taken as $slug) {
            $used[strtolower((string) $slug)] = true;
        }
        if (! isset($used[$base])) {
            return $base;
        }
        for ($n = 2; ; $n++) {
            $candidate = $base . '-' . $n;
            if (! isset($used[$candidate])) {
                return $candidate;
            }
        }
    }

    /** Variante « imprévisible » pour sortir d'une collision entre deux créations simultanées. */
    public static function randomized(string $base): string
    {
        return $base . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
    }

    /** Vrai si la valeur respecte le format attendu des liens publics. */
    public static function isValid(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9\-]{2,' . self::MAX_LENGTH . '}$/', $slug);
    }
}
