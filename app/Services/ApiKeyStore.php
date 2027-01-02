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

        $jour = date('Y-m-d');
        $mois = date('Y-m');
        try {
            $parCle = Schema::hasTable('api_usage_cles_jour')
                ? DB::table('api_usage_cles_jour')->where('jour', $jour)->pluck('appels', 'api_key_id')->all() : [];
        } catch (\Throwable) {
            $parCle = [];
        }

        return DB::table('api_keys')->where('provider', $provider)->orderBy('id')->get()
            ->map(function ($r) use ($parCle, $mois) {
                $active = (int) $r->is_active === 1;
                $quota = $r->monthly_quota === null ? null : (int) $r->monthly_quota;
                $cap = $r->daily_cap === null ? null : (int) $r->daily_cap;
                $today = (int) ($parCle[$r->id] ?? 0);
                $month = (($r->mois ?? null) === $mois) ? (int) ($r->mois_appels ?? 0) : 0;
                $left = (isset($r->solde_restant) && $r->solde_restant !== null) ? (int) $r->solde_restant : null;
                // État affiché en administration : « limite » = la clé ne sert plus (plafond du jour, quota du mois ou solde épuisé)
                $state = $active ? 'ok' : 'off';
                $reason = '';
                if ($active) {
                    if ($cap !== null && $today >= $cap) {
                        $state = 'limit';
                        $reason = 'Plafond du jour atteint (reprise demain)';
                    } elseif ($quota !== null && $month >= $quota) {
                        $state = 'limit';
                        $reason = 'Quota du mois atteint';
                    } elseif ($left !== null && $left <= 0) {
                        $state = 'limit';
                        $reason = 'Solde du service épuisé';
                    } elseif (($cap !== null && $cap > 0 && $today / $cap >= 0.8) || ($quota !== null && $quota > 0 && $month / $quota >= 0.8)
                        || ($left !== null && $left <= 20)) {
                        $state = 'warn';
                        $reason = 'Proche de la limite';
                    }
                }

                return ['id' => (int) $r->id, 'label' => (string) $r->label, 'hint' => (string) $r->key_hint,
                    'masked' => self::mask((string) SecretVault::decrypt($r->key_enc), (string) $r->key_hint),
                    'monthly_quota' => $quota, 'daily_cap' => $cap,
                    'active' => $active, 'created_at' => (string) $r->created_at,
                    'mode' => ($r->mode ?? 'free') === 'optimized' ? 'optimized' : 'free',
                    'used_today' => $today, 'used_month' => $month, 'left' => $left,
                    'left_at' => isset($r->solde_lu_le) && $r->solde_lu_le !== null ? (string) $r->solde_lu_le : null,
                    'left_ago' => isset($r->solde_lu_le) && $r->solde_lu_le !== null ? max(0, time() - (int) strtotime((string) $r->solde_lu_le)) : null,
                    'service' => isset($r->service_infos) ? (json_decode((string) $r->service_infos, true) ?: null) : null,
                    'state' => $state, 'reason' => $reason];
            })->all();
    }

    /** Clé affichable : quelques caractères du début et de la fin, le reste masqué. */
    public static function mask(string $key, string $hint = ''): string
    {
        return strlen($key) < 16 ? '••••••••'.$hint : substr($key, 0, 12).'••••••••••'.substr($key, -4);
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
     * Réglages d'une clé pour le formulaire « Modifier » : libellé, plafonds, mode et 4 derniers caractères.
     * La clé elle-même n'est JAMAIS renvoyée au navigateur (détecteur d'opportunités, correction 7) : champ vide = clé inchangée.
     */
    public static function details(int $id): array
    {
        $row = self::ready() ? DB::table('api_keys')->where('id', $id)->first() : null;
        if (! $row) {
            return ['success' => false, 'message' => 'Clé introuvable.'];
        }

        return ['success' => true, 'message' => '', 'key' => ['id' => (int) $row->id, 'provider' => (string) $row->provider, 'label' => (string) $row->label, 'hint' => (string) $row->key_hint,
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

    /**
     * Clés IA à essayer dans l'ordre, relues en base à CHAQUE demande : une clé désactivée n'est plus jamais appelée, même par une tâche
     * commencée avant (D-165). La clé du .env ne sert que si aucune clé n'est enregistrée, ou si celle qui est active est illisible.
     *
     * @return list<string>
     */
    public static function clesIa(): array
    {
        $env = (string) config('portfoliohub.openrouter.key');
        $l = [$env];
        try {
            $lignes = self::ready() ? DB::table('api_keys')->where('provider', 'openrouter')->orderBy('id')->get(['key_enc', 'is_active']) : collect();
            if ($lignes->isNotEmpty()) {
                [$actives, $arretees] = $lignes->partition(fn ($k) => (int) $k->is_active === 1)->map(fn ($g) => $g->map(fn ($k) => (string) SecretVault::decrypt($k->key_enc))->filter()->all())->all();
                $l = $actives ?: ($lignes->contains(fn ($k) => (int) $k->is_active === 1) && ! in_array($env, $arretees, true) ? [$env] : []);
            }
        } catch (\Throwable) {
            // base indisponible : la clé en service suffit
        }

        return array_values(array_unique(array_filter($l, fn ($k) => $k !== '' && $k !== 'VOTRE_CLE_OPENROUTER_ICI')));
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
            [$infos, $statut] = self::interroger((string) $row->provider, $key, 15);
            $nom = self::PROVIDERS[$row->provider] ?? 'le service';
            if ($infos === null) {
                return ['success' => false, 'message' => 'Refusée par ' . $nom . ' (' . $statut . ').'];
            }
            if ($id > 0) {
                self::enregistrerInfos($id, $infos);   // les chiffres de la page se mettent à jour
            }
            if ($row->provider === 'serpapi') {
                return ['success' => true, 'message' => 'Valide — plan ' . ($infos['plan'] ?? '?') . ', recherches restantes ce mois : ' . ($infos['reste'] ?? '?') . '.'];
            }

            return ['success' => true, 'message' => 'Valide' . (! empty($infos['gratuit']) ? ' — offre gratuite' : '') . (($infos['credit_reste'] ?? null) !== null ? ', crédit restant : ' . $infos['credit_reste'] : '') . '.'];
        } catch (\Throwable) {
            return ['success' => false, 'message' => 'Service injoignable, réessayez.'];
        }
    }

    /**
     * Chiffres réels donnés par le service (lecture gratuite, aucune recherche consommée).
     *
     * @return array{0:?array<string,mixed>,1:int} chiffres (null = refus), code de réponse
     */
    private static function interroger(string $provider, string $cle, int $delai): array
    {
        $n = static fn ($v) => is_numeric($v) ? $v + 0 : null;
        if ($provider === 'serpapi') {
            $r = \Illuminate\Support\Facades\Http::timeout($delai)->get('https://serpapi.com/account.json', ['api_key' => $cle]);
            $d = $r->ok() ? (array) $r->json() : [];

            return [$r->ok() ? ['plan' => mb_substr((string) ($d['plan_name'] ?? ''), 0, 60) ?: null, 'quota' => $n($d['searches_per_month'] ?? null), 'utilise' => $n($d['this_month_usage'] ?? null),
                'reste' => $n($d['total_searches_left'] ?? $d['plan_searches_left'] ?? null), 'heure' => $n($d['this_hour_searches'] ?? null), 'max_heure' => $n($d['account_rate_limit_per_hour'] ?? null),
                'renouvellement' => preg_match('/^\d{4}-\d{2}-\d{2}/', (string) ($d['plan_renewal_date'] ?? ''), $m) ? $m[0] : null] : null, $r->status()];
        }
        $r = \Illuminate\Support\Facades\Http::timeout($delai)->withToken($cle)->get('https://openrouter.ai/api/v1/key');
        $d = $r->ok() ? (array) ($r->json('data') ?? []) : [];

        // crédit acheté et dépensé sur tout le compte : une seconde adresse, facultative
        $c = $r->ok() ? rescue(fn () => (array) \Illuminate\Support\Facades\Http::timeout($delai)->withToken($cle)->get('https://openrouter.ai/api/v1/credits')->json('data'), [], false) : [];
        $g = (array) ($d['free_model_daily_requests'] ?? []);

        return [$r->ok() ? ['gratuit' => ! empty($d['is_free_tier']), 'jour' => $n($d['usage_daily'] ?? null), 'semaine' => $n($d['usage_weekly'] ?? null), 'mois' => $n($d['usage_monthly'] ?? null), 'total' => $n($d['usage'] ?? null),
            'credit' => $n($d['limit'] ?? null), 'credit_reste' => $n($d['limit_remaining'] ?? null),
            'gratuites' => $n($g['used'] ?? null), 'gratuites_max' => $n($g['limit'] ?? null), 'compte_achete' => $n($c['total_credits'] ?? null), 'compte_depense' => $n($c['total_usage'] ?? null)] : null, $r->status()];
    }

    /** Garde les chiffres du service et recale notre compteur du mois dessus : la même clé peut servir ailleurs que sur ce site. */
    private static function enregistrerInfos(int $id, array $infos): void
    {
        if (! Schema::hasColumn('api_keys', 'solde_lu_le')) {
            return;
        }
        $maj = ['solde_lu_le' => now()];
        if (array_key_exists('reste', $infos)) {
            $maj['solde_restant'] = $infos['reste'] === null ? null : (int) $infos['reste'];
            if ($infos['utilise'] !== null) {
                $maj += ['mois' => date('Y-m'), 'mois_appels' => (int) $infos['utilise']];
            }
        }
        if (Schema::hasColumn('api_keys', 'service_infos')) {
            $maj['service_infos'] = json_encode($infos, JSON_UNESCAPED_UNICODE);
        }
        DB::table('api_keys')->where('id', $id)->update($maj);
    }

    /** Relit une clé chez le service si la dernière lecture est plus vieille que $age secondes. Service muet : les derniers chiffres restent, avec leur heure. */
    public static function relire(int $id, int $age = 60, int $delai = 4): bool
    {
        if (! self::ready() || ! Schema::hasColumn('api_keys', 'solde_lu_le')) {
            return false;
        }
        $k = DB::table('api_keys')->where('id', $id)->first();
        if (! $k || (int) $k->is_active !== 1 || ($k->solde_lu_le !== null && strtotime((string) $k->solde_lu_le) > time() - $age)
            || ! \Illuminate\Support\Facades\Cache::add('api:lecture:' . $id, 1, max(10, min($age, 60)))) {
            return false;   // lu récemment, ou lecture déjà en cours dans un autre onglet
        }
        $cle = SecretVault::decrypt($k->key_enc);
        if (! is_string($cle) || $cle === '') {
            return false;
        }
        try {
            [$infos] = self::interroger((string) $k->provider, $cle, $delai);
            if ($infos !== null) {
                self::enregistrerInfos($id, $infos);
            }

            return $infos !== null;
        } catch (\Throwable) {
            return false;
        }
    }
}
