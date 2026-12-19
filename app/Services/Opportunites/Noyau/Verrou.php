<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Verrou partagé en base (table opportunites_verrous). Contrairement au cache « file » de Laravel, il tient sur
 * plusieurs serveurs derrière un répartiteur de charge : deux recherches identiques arrivées sur deux serveurs
 * ne créent qu'une chasse (test d'acceptation 2).
 */
final class Verrou
{
    /** Prend le verrou pour $secondes ; renvoie un jeton, ou null s'il est déjà pris. */
    public static function prendre(string $cle, int $secondes): ?string
    {
        $cle = mb_substr($cle, 0, 120);
        $jeton = Str::random(32);
        $now = now();
        try {
            DB::table('opportunites_verrous')->where('cle', $cle)->where('expire_le', '<', $now)->delete();
            DB::table('opportunites_verrous')->insert(['cle' => $cle, 'jeton' => $jeton, 'expire_le' => $now->copy()->addSeconds($secondes)]);

            return $jeton;
        } catch (\Illuminate\Database\QueryException) {
            return null;   // clé primaire déjà prise : un autre serveur tient le verrou
        }
    }

    public static function rendre(string $cle, ?string $jeton): void
    {
        if ($jeton !== null) {
            DB::table('opportunites_verrous')->where('cle', mb_substr($cle, 0, 120))->where('jeton', $jeton)->delete();
        }
    }

    /**
     * Exécute $fn sous le verrou ; attend jusqu'à $attente secondes qu'il se libère.
     *
     * @template T
     * @param  callable():T  $fn
     * @return T|null
     */
    public static function sous(string $cle, int $secondes, callable $fn, float $attente = 3.0): mixed
    {
        $fin = microtime(true) + $attente;
        do {
            $j = self::prendre($cle, $secondes);
            if ($j !== null) {
                try {
                    return $fn();
                } finally {
                    self::rendre($cle, $j);
                }
            }
            usleep(100_000);
        } while (microtime(true) < $fin);

        return null;
    }
}
