<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

use Illuminate\Support\Facades\DB;

/**
 * Réponses SerpApi brutes gardées 24 h en base (§ 14.4) : deux chasses différentes qui jouent la même formule
 * ne paient qu'une fois (test 24). En base plutôt que dans le cache local : partagé par tous les serveurs.
 */
final class CacheRequetes
{
    public static function cle(array $params): string
    {
        unset($params['api_key']);
        ksort($params);

        return sha1(json_encode($params, JSON_UNESCAPED_UNICODE) ?: '');
    }

    public static function lire(string $hash): ?array
    {
        $r = DB::table('cache_requetes')->where('hash', $hash)->where('expire_le', '>', now())->value('reponse');
        if (! is_string($r) || $r === '') {
            return null;
        }
        $json = @gzuncompress((string) base64_decode($r, true));
        $data = is_string($json) ? json_decode($json, true) : null;

        return is_array($data) ? $data : null;
    }

    public static function ecrire(string $hash, array $reponse, ?int $heures = null): void
    {
        // on ne garde que ce qui sert : résultats, pas les métadonnées de recherche (qui contiennent l'URL avec la clé)
        unset($reponse['search_metadata'], $reponse['search_parameters']);
        $z = gzcompress(json_encode($reponse, JSON_UNESCAPED_UNICODE) ?: '{}', 6);
        if ($z === false || strlen($z) > 12_000_000) {
            return;
        }
        $heures = max(1, $heures ?? Reglages::entier('cache_requetes_heures'));
        DB::table('cache_requetes')->upsert([['hash' => $hash, 'reponse' => base64_encode($z), 'expire_le' => now()->addHours($heures)]], ['hash'], ['reponse', 'expire_le']);
    }

    public static function purger(): int
    {
        return DB::table('cache_requetes')->where('expire_le', '<', now())->delete();
    }
}
