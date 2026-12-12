<?php

namespace App\Support;

/** Codes à usage unique à 6 chiffres : jamais stockés en clair (HMAC avec la clé applicative). */
final class Otp
{
    public static function generate(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    public static function check(string $code, ?string $hash): bool
    {
        return $hash !== null && ctype_digit($code) && strlen($code) === 6 && hash_equals($hash, self::hash($code));
    }
}
