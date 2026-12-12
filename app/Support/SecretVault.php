<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Coffre pour les secrets stockés en base (clés API des moyens de paiement…).
 *
 *  - Nouvelles valeurs : chiffrées avec la clé Laravel (APP_KEY, AES-256-CBC + HMAC), préfixe « lv1: ».
 *  - Anciennes valeurs « enc:v1: » (AES-256-GCM, clé = sha256(ancien APP_SECRET)) : relues sans migration
 *    de données grâce à LEGACY_APP_SECRET, puis ré-écrites au nouveau format à la prochaine sauvegarde.
 *  - Valeur en clair héritée : renvoyée telle quelle (compatibilité), jamais loguée.
 */
final class SecretVault
{
    private const NEW_PREFIX = 'lv1:';
    private const LEGACY_PREFIX = 'enc:v1:';

    public static function encrypt(?string $plain): ?string
    {
        if ($plain === null || $plain === '') {
            return null;
        }

        return self::NEW_PREFIX . Crypt::encryptString($plain);
    }

    public static function decrypt(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return $stored;
        }

        if (str_starts_with($stored, self::NEW_PREFIX)) {
            try {
                return Crypt::decryptString(substr($stored, strlen(self::NEW_PREFIX)));
            } catch (DecryptException) {
                return null;
            }
        }

        if (str_starts_with($stored, self::LEGACY_PREFIX)) {
            return self::decryptLegacy($stored);
        }

        return $stored; // valeur ancienne en clair
    }

    public static function isEncrypted(?string $value): bool
    {
        return $value !== null
            && (str_starts_with($value, self::NEW_PREFIX) || str_starts_with($value, self::LEGACY_PREFIX));
    }

    /** Aperçu masqué pour l'affichage admin (jamais la clé complète). */
    public static function mask(?string $stored): string
    {
        $plain = self::decrypt($stored);
        if ($plain === null || $plain === '') {
            return '—';
        }

        return str_repeat('•', 8) . substr($plain, -4);
    }

    private static function decryptLegacy(string $stored): ?string
    {
        $secret = config('portfoliohub.legacy_app_secret');
        if (! $secret) {
            return null;
        }

        $raw = base64_decode(substr($stored, strlen(self::LEGACY_PREFIX)), true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }

        $plain = openssl_decrypt(
            substr($raw, 28),
            'aes-256-gcm',
            hash('sha256', $secret, true),
            OPENSSL_RAW_DATA,
            substr($raw, 0, 12),
            substr($raw, 12, 16)
        );

        return $plain === false ? null : $plain;
    }
}
