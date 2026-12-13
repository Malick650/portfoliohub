<?php

namespace App\Services;

use App\Support\SecretVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Clés d'API des services externes (OpenRouter, SerpApi…), saisies dans l'administration (page « API »).
 * Table `api_keys` (schéma de la spécification du moteur d'offres) : clé CHIFFRÉE (SecretVault, APP_KEY hors base),
 * seuls les 4 derniers caractères sont affichés. Plusieurs clés par service : la première active est utilisée.
 */
class ApiKeyStore
{
    public const PROVIDERS = ['openrouter' => 'OpenRouter', 'serpapi' => 'SerpApi'];

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('api_keys');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function list(string $provider): array
    {
        if (! self::ready()) {
            return [];
        }

        return DB::table('api_keys')->where('provider', $provider)->orderBy('id')->get()
            ->map(fn ($r) => ['id' => (int) $r->id, 'label' => (string) $r->label, 'hint' => (string) $r->key_hint,
                'monthly_quota' => $r->monthly_quota === null ? null : (int) $r->monthly_quota,
                'daily_cap' => $r->daily_cap === null ? null : (int) $r->daily_cap,
                'active' => (int) $r->is_active === 1, 'created_at' => (string) $r->created_at,
                'mode' => ($r->mode ?? 'free') === 'optimized' ? 'optimized' : 'free'])->all();
    }

    /** @return array{success:bool,message:string} */
    public static function add(string $provider, string $label, string $key, ?int $quota = null, ?int $cap = null, string $mode = 'free'): array
    {
        $key = trim($key);
        $label = trim(mb_substr(strip_tags($label), 0, 80));
        if (! isset(self::PROVIDERS[$provider])) {
            return ['success' => false, 'message' => 'Service inconnu.'];
        }
        if (strlen($key) < 16 || strlen($key) > 300 || preg_match('/\s/', $key)) {
            return ['success' => false, 'message' => 'Clé invalide (au moins 16 caractères, sans espace).'];
        }
        if (! self::ready()) {
            return ['success' => false, 'message' => 'Table des clés absente : rechargez la page dans un instant.'];
        }
        DB::table('api_keys')->insert([
            'provider' => $provider, 'label' => $label !== '' ? $label : self::PROVIDERS[$provider],
            'key_enc' => (string) SecretVault::encrypt($key), 'key_hint' => substr($key, -4),
            'monthly_quota' => $quota && $quota > 0 ? $quota : null, 'daily_cap' => $cap && $cap > 0 ? $cap : null,
            'is_active' => 1, 'created_at' => now(),
        ] + ($provider === 'openrouter' && Schema::hasColumn('api_keys', 'mode') ? ['mode' => $mode === 'optimized' ? 'optimized' : 'free'] : []));

        return ['success' => true, 'message' => 'Clé enregistrée.'];
    }

    /**
     * Modifie une clé (bouton « Modifier » de l'administration, 13/12/2026) : nom, quotas, mode ; la clé elle-même
     * n'est remplacée que si une nouvelle valeur est saisie.
     *
     * @return array{success:bool,message:string}
     */
    public static function update(int $id, string $label, string $key, ?int $quota = null, ?int $cap = null, string $mode = 'free'): array
    {
        if (! self::ready()) {
            return ['success' => false, 'message' => 'Table des clés absente.'];
        }
        $row = DB::table('api_keys')->where('id', $id)->first();
        if (! $row) {
            return ['success' => false, 'message' => 'Clé introuvable.'];
        }
        $label = trim(mb_substr(strip_tags($label), 0, 80));
        $data = ['label' => $label !== '' ? $label : (self::PROVIDERS[$row->provider] ?? 'Clé'),
            'monthly_quota' => $quota && $quota > 0 ? $quota : null, 'daily_cap' => $cap && $cap > 0 ? $cap : null];
        $key = trim($key);
        if ($key !== '' && $key !== (string) SecretVault::decrypt($row->key_enc)) {
            if (strlen($key) < 16 || strlen($key) > 300 || preg_match('/\s/', $key)) {
                return ['success' => false, 'message' => 'Clé invalide (au moins 16 caractères, sans espace).'];
            }
            $data += ['key_enc' => (string) SecretVault::encrypt($key), 'key_hint' => substr($key, -4)];
        }
        if ($row->provider === 'openrouter' && Schema::hasColumn('api_keys', 'mode')) {
            $data['mode'] = $mode === 'optimized' ? 'optimized' : 'free';
        }
        DB::table('api_keys')->where('id', $id)->update($data);

        return ['success' => true, 'message' => 'Clé modifiée.'];
    }

    /**
     * Clé en clair pour le formulaire « Modifier » de l'administration (accès réservé : permission « settings »,
     * requête POST avec jeton CSRF, réponse non mise en cache). Affichée masquée ; l'œil la montre.
     *
     * @return array{success:bool,message:string,key?:array<string,mixed>}
     */
    public static function reveal(int $id): array
    {
        $row = self::ready() ? DB::table('api_keys')->where('id', $id)->first() : null;
        $key = $row ? SecretVault::decrypt($row->key_enc) : null;
        if (! $row || ! is_string($key)) {
            return ['success' => false, 'message' => 'Clé illisible ou introuvable.'];
        }

        return ['success' => true, 'message' => '', 'key' => ['id' => (int) $row->id, 'provider' => (string) $row->provider, 'label' => (string) $row->label, 'secret' => $key,
            'monthly_quota' => $row->monthly_quota === null ? null : (int) $row->monthly_quota, 'daily_cap' => $row->daily_cap === null ? null : (int) $row->daily_cap,
            'mode' => ($row->mode ?? 'free') === 'optimized' ? 'optimized' : 'free']];
    }

    /** Mode d'une clé OpenRouter : 'free' (modèle gratuit pour tout) ou 'optimized' (modèle payant adapté à chaque service). */
    public static function setMode(int $id, string $mode): bool
    {
        if (! self::ready() || ! Schema::hasColumn('api_keys', 'mode') || ! in_array($mode, ['free', 'optimized'], true)) {
            return false;
        }

        return DB::table('api_keys')->where('id', $id)->where('provider', 'openrouter')->update(['mode' => $mode]) >= 0
            && DB::table('api_keys')->where('id', $id)->exists();
    }

    public static function toggle(int $id): bool
    {
        return self::ready() && DB::table('api_keys')->where('id', $id)->update(['is_active' => DB::raw('1 - is_active')]) > 0;
    }

    public static function delete(int $id): bool
    {
        return self::ready() && DB::table('api_keys')->where('id', $id)->delete() > 0;
    }

    /** Clé en clair d'une ligne (test de connexion côté serveur uniquement, jamais renvoyée au navigateur). */
    public static function secret(int $id): ?string
    {
        if (! self::ready()) {
            return null;
        }
        $row = DB::table('api_keys')->where('id', $id)->first();

        return $row ? SecretVault::decrypt($row->key_enc) : null;
    }

    /** Clé du fichier .env pour ce service (OPENROUTER_API_KEY, SERPAPI_API_KEY) : utilisée tant qu'aucune clé n'est saisie dans l'administration. */
    public static function envKey(string $provider): string
    {
        $v = match ($provider) {
            'openrouter' => env('OPENROUTER_API_KEY') ?: \App\Support\LegacyBridge::get('OPENROUTER_API_KEY'),
            'serpapi' => env('SERPAPI_API_KEY') ?: (env('SERPAPI_KEY') ?: env('SERP_API_KEY')),
            default => '',
        };

        return is_string($v) ? trim($v) : '';
    }

    /**
     * Copie en base (chiffrée) la clé du fichier .env de chaque service qui n'a encore aucune clé enregistrée.
     * Appelée à l'ouverture de la page Administration › API. @return list<string> services importés
     */
    public static function importEnv(): array
    {
        $done = [];
        if (! self::ready()) {
            return $done;
        }
        foreach (array_keys(self::PROVIDERS) as $p) {
            $k = self::envKey($p);
            if ($k !== '' && ! DB::table('api_keys')->where('provider', $p)->exists() && self::add($p, 'Clé du fichier .env', $k)['success']) {
                $done[] = $p;
            }
        }

        return $done;
    }
    /** Première clé active et lisible du service, ou null. */
    public static function active(string $provider): ?string
    {
        if (! self::ready()) {
            return null;
        }
        foreach (DB::table('api_keys')->where('provider', $provider)->where('is_active', 1)->orderBy('id')->pluck('key_enc') as $enc) {
            $k = SecretVault::decrypt($enc);
            if (is_string($k) && $k !== '') {
                return $k;
            }
        }

        return null;
    }

    /**
     * Vérifie une clé auprès du service, sans consommer de recherche : SerpApi /account.json, OpenRouter /api/v1/key.
     *
     * @return array{success:bool,message:string}
     */
    public static function test(int $id, string $provider = ''): array
    {
        if ($id === 0) {   // clé du fichier .env
            $row = (object) ['provider' => $provider];
            $key = self::envKey($provider);
            if ($key === '') {
                return ['success' => false, 'message' => 'Aucune clé dans le fichier .env.'];
            }
        } else {
            if (! self::ready()) {
                return ['success' => false, 'message' => 'Table absente.'];
            }
            $row = DB::table('api_keys')->where('id', $id)->first();
            $key = $row ? SecretVault::decrypt($row->key_enc) : null;
            if (! $row || ! $key) {
                return ['success' => false, 'message' => 'Clé illisible ou introuvable.'];
            }
        }
        try {
            if ($row->provider === 'serpapi') {
                $r = \Illuminate\Support\Facades\Http::timeout(15)->get('https://serpapi.com/account.json', ['api_key' => $key]);
                if (! $r->ok()) {
                    return ['success' => false, 'message' => 'Refusée par SerpApi (' . $r->status() . ').'];
                }
                $d = $r->json();

                return ['success' => true, 'message' => 'Valide — plan ' . ($d['plan_name'] ?? '?') . ', recherches restantes ce mois : ' . ($d['total_searches_left'] ?? $d['plan_searches_left'] ?? '?') . '.'];
            }
            $r = \Illuminate\Support\Facades\Http::timeout(15)->withToken($key)->get('https://openrouter.ai/api/v1/key');
            if (! $r->ok()) {
                return ['success' => false, 'message' => 'Refusée par OpenRouter (' . $r->status() . ').'];
            }
            $d = (array) ($r->json('data') ?? []);
            $left = $d['limit_remaining'] ?? null;

            return ['success' => true, 'message' => 'Valide' . (! empty($d['is_free_tier']) ? ' — offre gratuite' : '') . ($left !== null ? ', crédit restant : ' . $left : '') . '.'];
        } catch (\Throwable) {
            return ['success' => false, 'message' => 'Service injoignable, réessayez.'];
        }
    }
}
