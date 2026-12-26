<?php

namespace App\Support;

use App\Services\VisitTracker;
use Illuminate\Support\Facades\Log;

/** Enregistre automatiquement le pays du compte (inscription par e-mail, Google / Facebook, puis connexion si encore vide). */
class PaysInscription
{
    public static function remplir($user): void
    {
        try {
            if (! $user || trim((string) $user->country) !== '' || (int) ($user->is_guest ?? 0) === 1) {
                return;
            }
            $geo = app(VisitTracker::class)->geo((string) request()->ip(), true);
            $pays = (string) ($geo['country'] ?? '');
            // Secours : en-tête de pays posé par Cloudflare, si le site passe par ce service.
            $code = strtoupper((string) request()->header('CF-IPCountry', ''));
            if ($pays === '' && preg_match('/^[A-Z]{2}$/', $code) && $code !== 'XX') {
                $pays = class_exists(\Locale::class) ? \Locale::getDisplayRegion('-' . $code, 'fr') : $code;
            }
            if ($pays !== '') {
                $user->forceFill(['country' => mb_substr($pays, 0, 100)])->saveQuietly();
            }
        } catch (\Throwable $e) {
            Log::warning('Pays non enregistré : ' . $e->getMessage());
        }
    }
}
