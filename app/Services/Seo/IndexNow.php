<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Support\Seo\Referencement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * IndexNow (D-116) : prévient Bing, et donc Copilot et les moteurs qui s'appuient sur lui, quand une page publique est nouvelle ou modifiée.
 * Ne part que ce qui est déjà dans le plan du site : aucune adresse privée, aucune donnée personnelle, aucun secret.
 * La clé prouve seulement que le site est à nous : elle est publique par principe, et on ne peut pas en tirer la clé de l'application.
 */
final class IndexNow
{
    private const SERVICE = 'https://api.indexnow.org/indexnow';   // adresse fixe : jamais lue d'un réglage ni d'un formulaire

    public static function cle(): string
    {
        return substr(hash_hmac('sha256', 'indexnow', (string) config('app.key')), 0, 32);
    }

    /** Envoie les pages nouvelles ou modifiées depuis le dernier envoi réussi. @return int nombre d'adresses envoyées, -1 si refusé */
    public static function envoyer(): int
    {
        $domaine = Referencement::domaine();
        if ($domaine === '' || ! app()->environment('production')) {
            return 0;   // jamais depuis un poste de développement
        }
        $base = 'https://' . $domaine;
        $avant = (array) Cache::get('seo.indexnow', []);
        $tout = [];
        foreach (Referencement::adresses() as [$c, $date]) {
            $tout["$base/$c"] = (string) $date;
        }
        $neuf = array_slice(array_keys(array_diff_assoc($tout, $avant)), 0, 5000);
        if ($neuf === []) {
            return 0;
        }
        $r = Http::timeout(15)->connectTimeout(5)->withoutRedirecting()->asJson()
            ->post(self::SERVICE, ['host' => $domaine, 'key' => self::cle(), 'keyLocation' => $base . '/indexnow.txt', 'urlList' => $neuf]);
        if (! in_array($r->status(), [200, 202], true)) {
            return -1;
        }
        Cache::forever('seo.indexnow', array_intersect_key($tout, array_flip($neuf)) + $avant);

        return count($neuf);
    }
}
