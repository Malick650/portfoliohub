<?php

namespace App\Services;

use App\Support\SecretVault;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Petits réglages enregistrés en base (table `site_config`), modifiables dans l'administration.
 * Usage actuel : modèle OpenRouter imposé pour un service (« ai_model.<service> », Administration › API › OpenRouter).
 * Les paramètres du site (Google, Facebook, SMTP, webhook Moneroo…) restent dans le fichier .env (décision du 13/12/2026).
 * Valeurs chiffrées (SecretVault).
 */
class SiteConfig
{
    public static function ready(): bool
    {
        try {
            return Schema::hasTable('site_config');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function get(string $name, ?string $default = null): ?string
    {
        if (! self::ready()) {
            return $default;
        }
        $enc = DB::table('site_config')->where('name', $name)->value('value_enc');
        $v = $enc === null ? null : SecretVault::decrypt($enc);

        return is_string($v) ? $v : $default;
    }

    public static function set(string $name, ?string $value): bool
    {
        if (! self::ready() || ! preg_match('/^[A-Za-z0-9_.\-]{2,80}$/', $name)) {
            return false;
        }
        $value = $value === null ? null : trim($value);
        DB::table('site_config')->updateOrInsert(['name' => $name], [
            'value_enc' => $value === null || $value === '' ? null : SecretVault::encrypt($value),
            'is_secret' => false,
            'updated_at' => now(),
        ]);

        return true;
    }
}
