<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Clients;

use App\Services\Opportunites\Budget\Budget;
use App\Services\Opportunites\Budget\ComptesCles;
use App\Services\Opportunites\Noyau\CacheRequetes;
use App\Services\Opportunites\Noyau\Requete;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Seul point d'appel à SerpApi du détecteur. Appelé uniquement depuis les tâches de la file (jamais dans une requête web).
 *  1. réponse en cache (24 h) : rendue sans rien payer ;
 *  2. sinon réservation dans le budget (chasse, utilisateur, global, clé) puis appel ;
 *  3. « Google n'a rien trouvé » est une réponse normale (vide), pas une erreur de clé (correction 3).
 * Les erreurs du fournisseur sont journalisées côté serveur, jamais renvoyées au navigateur.
 */
final class SerpApiClient
{
    public const URL = 'https://serpapi.com/search.json';

    /**
     * @return array{reponse:?array,cache:bool,erreur:string}
     */
    public static function chercher(Requete $r, int $chasseId, ?int $userId): array
    {
        $hash = CacheRequetes::cle($r->params);
        $cache = CacheRequetes::lire($hash);
        if ($cache !== null) {
            return ['reponse' => $cache, 'cache' => true, 'erreur' => ''];
        }
        $cle = Budget::reserverSerp($chasseId, $userId);
        if ($cle === null) {
            return ['reponse' => null, 'cache' => false, 'erreur' => 'budget'];
        }
        try {
            $params = $r->params;
            $res = Http::timeout(25)->get(self::URL, $params + ['api_key' => $cle['cle']]);
            // ville ou pays que Google ne sait pas placer (réponse refusée, non facturée) : le pays seul, puis sans position (gl suffit)
            for ($i = 0; $i < 2 && isset($params['location']) && preg_match('/location/i', (string) ($res->json('error') ?? '')); $i++) {
                $pays = trim((string) strrchr(',' . $params['location'], ','), ', ');
                if ($i === 0 && $pays !== $params['location']) {
                    $params['location'] = $pays;
                } else {
                    unset($params['location']);
                }
                $res = Http::timeout(25)->get(self::URL, $params + ['api_key' => $cle['cle']]);
            }
            // clé retirée, épuisée ou trop sollicitée : la suivante répond à la même demande (D-095)
            for ($i = 0; $i < 3 && self::cleRefusee($res); $i++) {
                ComptesCles::erreur(Budget::SERP, $cle['id']);
                $suivante = ComptesCles::releve(Budget::SERP, $cle['id']);
                if ($suivante === null) {
                    return ['reponse' => null, 'cache' => false, 'erreur' => 'refus'];
                }
                $cle = $suivante;
                $res = Http::timeout(25)->get(self::URL, $params + ['api_key' => $cle['cle']]);
            }
        } catch (\Throwable $e) {
            ComptesCles::erreur(Budget::SERP, $cle['id']);
            Log::warning('Détecteur : service de recherche injoignable (' . $r->chercheur . ').');

            return ['reponse' => null, 'cache' => false, 'erreur' => 'injoignable'];
        }
        $err = (string) ($res->json('error') ?? '');
        $vide = $res->ok() && $err !== '' && preg_match('/hasn.t returned any results|no results/i', $err);
        if (! $res->ok() || ($err !== '' && ! $vide)) {
            ComptesCles::erreur(Budget::SERP, $cle['id']);
        }
        if ($vide) {
            CacheRequetes::ecrire($hash, []);

            return ['reponse' => [], 'cache' => false, 'erreur' => ''];
        }
        if (! $res->ok() || $err !== '') {
            Log::warning('Détecteur : réponse refusée (' . $res->status() . ') pour ' . $r->chercheur . ' : ' . mb_substr($err, 0, 120));

            return ['reponse' => null, 'cache' => false, 'erreur' => 'refus'];
        }
        $json = (array) $res->json();
        CacheRequetes::ecrire($hash, $json);

        return ['reponse' => $json, 'cache' => false, 'erreur' => ''];
    }

    private static function cleRefusee(\Illuminate\Http\Client\Response $r): bool
    {
        return in_array($r->status(), [401, 403, 429], true) || preg_match('/run out of searches|invalid api key/i', (string) ($r->json('error') ?? '')) === 1;
    }
}
