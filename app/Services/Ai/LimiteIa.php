<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Services\ApiKeyStore;
use Illuminate\Support\Facades\Cache;

/**
 * Limite quotidienne du compte d'IA gratuit (D-090) : 50 demandes par jour pour TOUT le site, partagées entre les utilisateurs et le
 * moteur d'offres. Quand elle est atteinte, le site le sait jusqu'à l'heure de remise à zéro donnée par le service : il répond tout de
 * suite et passe au secours sans IA, au lieu de faire attendre chaque personne pour un refus.
 */
final class LimiteIa
{
    public const MESSAGE = "L'assistant IA a atteint sa limite d'aujourd'hui. Il revient demain.";

    /** Le mode gratuit n'a pas d'autre modèle vers lequel se tourner. */
    public static function gratuit(): bool
    {
        return AiModels::mode() !== 'optimized';
    }

    public static function epuisee(): bool
    {
        return self::gratuit() && (int) Cache::get(self::cle(), 0) > time();
    }

    /** Réponse 429 du service : retenue seulement si c'est la limite du JOUR (une limite par minute passe d'elle-même). */
    public static function noter(mixed $corps): bool
    {
        $e = is_array($corps) ? (array) ($corps['error'] ?? []) : [];
        $meta = (array) ($e['metadata'] ?? []);
        if (! str_contains((string) ($e['message'] ?? ''), 'per-day') && ! str_contains((string) ($meta['limit_source'] ?? ''), 'daily')) {
            return false;
        }
        $h = (array) ($meta['headers'] ?? []);
        $fin = (int) floor((float) ($h['X-RateLimit-Reset'] ?? 0) / 1000);
        if ($fin <= time() || $fin > time() + 172800) {
            $fin = (int) strtotime('tomorrow 00:00 UTC');
        }
        Cache::put(self::cle(), $fin, max(60, $fin - time()));

        return true;
    }

    /** Une nouvelle clé (ou un compte rechargé puis réenregistré) repart de zéro. */
    private static function cle(): string
    {
        return 'ia:limite:' . substr(sha1(implode('|', ApiKeyStore::clesIa() ?: [(string) config('portfoliohub.openrouter.key')])), 0, 16);
    }
}
