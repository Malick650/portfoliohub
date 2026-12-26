<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Budget;

use App\Services\ApiKeyStore;
use App\Services\Opportunites\Noyau\Reglages;
use App\Support\SecretVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Comptes des clés API (corrections 1 et 2) :
 *  - plafond du jour PAR CLÉ (api_usage_cles_jour), et non plus le total du service comparé au plafond de chaque clé ;
 *  - quota du mois par clé (api_keys.mois_appels, remis à zéro au changement de mois) ;
 *  - solde SerpApi lu sur l'API de compte au plus une fois par heure et par clé, seulement dans une tâche de la file.
 * Aucune clé n'est jamais écrite dans un journal ni renvoyée au navigateur.
 */
final class ComptesCles
{
    /** Clés utilisables, dans l'ordre. @return list<array{id:int,cle:string}> */
    public static function utilisables(string $provider): array
    {
        $out = [];
        if (Schema::hasTable('api_keys')) {
            $jour = date('Y-m-d');
            $mois = date('Y-m');
            $parCle = Schema::hasTable('api_usage_cles_jour')
                ? DB::table('api_usage_cles_jour')->where('jour', $jour)->pluck('appels', 'api_key_id')->all() : [];
            foreach (DB::table('api_keys')->where('provider', $provider)->where('is_active', 1)->orderBy('id')->get() as $k) {
                $aujourdhui = (int) ($parCle[$k->id] ?? 0);
                if ($k->daily_cap !== null && $aujourdhui >= (int) $k->daily_cap) {
                    continue;
                }
                $moisAppels = (($k->mois ?? null) === $mois) ? (int) ($k->mois_appels ?? 0) : 0;
                if ($k->monthly_quota !== null && $moisAppels >= (int) $k->monthly_quota) {
                    continue;
                }
                if (isset($k->solde_restant) && $k->solde_restant !== null && (int) $k->solde_restant <= 0
                    && $k->solde_lu_le !== null && strtotime((string) $k->solde_lu_le) > time() - 3600 * 6) {
                    continue;   // solde épuisé lu il y a moins de 6 h
                }
                $plain = SecretVault::decrypt((string) $k->key_enc);
                if (is_string($plain) && $plain !== '') {
                    $out[] = ['id' => (int) $k->id, 'cle' => $plain];
                }
            }
        }
        // repli sur le .env seulement si AUCUNE clé n'est enregistrée : des clés arrêtées à leur limite (ou désactivées) ne se contournent pas
        $aucune = ! Schema::hasTable('api_keys') || ! DB::table('api_keys')->where('provider', $provider)->exists();
        if ($out === [] && $aucune && ApiKeyStore::envKey($provider) !== '') {
            $out[] = ['id' => 0, 'cle' => ApiKeyStore::envKey($provider)];   // aucune clé saisie : celle du .env
        }

        return $out;
    }

    /** Compte un appel : par clé et par jour, par clé et par mois, total du service (api_usage_daily). */
    public static function compter(string $provider, int $cleId, bool $erreur): void
    {
        $jour = date('Y-m-d');
        if (Schema::hasTable('api_usage_cles_jour')) {
            $w = ['api_key_id' => $cleId, 'jour' => $jour];
            DB::table('api_usage_cles_jour')->insertOrIgnore($w + ['provider' => $provider, 'appels' => 0, 'erreurs' => 0]);
            DB::table('api_usage_cles_jour')->where($w)->update(['appels' => DB::raw('appels + 1'), 'erreurs' => DB::raw('erreurs + ' . ($erreur ? 1 : 0))]);
        }
        if (Schema::hasTable('api_usage_daily')) {
            $w = ['provider' => $provider, 'day' => $jour];
            DB::table('api_usage_daily')->insertOrIgnore($w + ['calls' => 0, 'errors' => 0]);
            DB::table('api_usage_daily')->where($w)->update(['calls' => DB::raw('calls + 1'), 'errors' => DB::raw('errors + ' . ($erreur ? 1 : 0))]);
        }
        if ($cleId > 0 && Schema::hasColumn('api_keys', 'mois')) {
            $mois = date('Y-m');
            DB::table('api_keys')->where('id', $cleId)->where(fn ($q) => $q->whereNull('mois')->orWhere('mois', '<>', $mois))
                ->update(['mois' => $mois, 'mois_appels' => 0]);
            DB::table('api_keys')->where('id', $cleId)->update(['mois_appels' => DB::raw('mois_appels + 1')]);
            DB::table('api_keys')->where('id', $cleId)->whereNotNull('solde_restant')->where('solde_restant', '>', 0)
                ->update(['solde_restant' => DB::raw('solde_restant - 1')]);
        }
    }

    /** L'appel, déjà compté à la réservation, a échoué : seule l'erreur est ajoutée. */
    public static function erreur(string $provider, int $cleId): void
    {
        $jour = date('Y-m-d');
        if (Schema::hasTable('api_usage_cles_jour')) {
            DB::table('api_usage_cles_jour')->where(['api_key_id' => $cleId, 'jour' => $jour])->update(['erreurs' => DB::raw('erreurs + 1')]);
        }
        if (Schema::hasTable('api_usage_daily')) {
            DB::table('api_usage_daily')->where(['provider' => $provider, 'day' => $jour])->update(['errors' => DB::raw('errors + 1')]);
        }
    }

    /** Appels du service aujourd'hui (toutes clés). */
    public static function totalDuJour(string $provider): int
    {
        return Schema::hasTable('api_usage_daily')
            ? (int) DB::table('api_usage_daily')->where(['provider' => $provider, 'day' => date('Y-m-d')])->value('calls') : 0;
    }

    /**
     * Solde SerpApi (API de compte, gratuite) relu au plus une fois par heure. Appelée seulement depuis une tâche de la file
     * (correction 9 : aucun appel externe pendant une requête web). Renvoie false si la clé n'a plus de crédit.
     */
    public static function verifierSolde(int $cleId, string $cle): bool
    {
        if ($cleId <= 0 || ! Schema::hasColumn('api_keys', 'solde_lu_le')) {
            return true;
        }
        $k = DB::table('api_keys')->where('id', $cleId)->first(['solde_restant', 'solde_lu_le']);
        $delai = max(5, Reglages::entier('solde_relecture_minutes')) * 60;
        if ($k && $k->solde_lu_le !== null && strtotime((string) $k->solde_lu_le) > time() - $delai) {
            return $k->solde_restant === null || (int) $k->solde_restant > 0;
        }
        try {
            $r = Http::timeout(8)->get('https://serpapi.com/account.json', ['api_key' => $cle]);
            $reste = $r->ok() ? ($r->json('total_searches_left') ?? $r->json('plan_searches_left')) : null;
        } catch (\Throwable $e) {
            Log::info('Solde SerpApi illisible pour la clé #' . $cleId);
            $reste = null;
        }
        DB::table('api_keys')->where('id', $cleId)->update(['solde_lu_le' => now(), 'solde_restant' => is_numeric($reste) ? (int) $reste : null]);

        return ! is_numeric($reste) || (int) $reste > 0;
    }
}
