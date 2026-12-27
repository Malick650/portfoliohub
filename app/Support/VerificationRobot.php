<?php

namespace App\Support;

use App\Services\JournalSecurite;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Case « Je ne suis pas un robot » de Cloudflare Turnstile (D-100) : connexion, inscription, mot de passe oublié.
 * Sans les deux clés (TURNSTILE_SITE_KEY, TURNSTILE_SECRET_KEY), rien n'est affiché ni contrôlé.
 * La réponse de la case est toujours vérifiée par le serveur auprès de Cloudflare ; elle ne sert qu'une fois.
 * Cloudflare injoignable ou clé secrète refusée : la personne passe (les limites d'essais restent actives) et le défaut est noté.
 */
final class VerificationRobot
{
    /** Seule adresse extérieure autorisée à charger un script, et seulement sur PAGES. */
    public const HOTE = 'https://challenges.cloudflare.com';

    /** Pages (chemins) où la case est affichée. */
    public const PAGES = ['login', 'register', 'forgot-password'];

    public static function active(): bool
    {
        return trim((string) config('portfoliohub.turnstile.site_key')) !== '' && trim((string) config('portfoliohub.turnstile.secret_key')) !== '';
    }

    /** Case à placer dans le formulaire, juste avant son bouton. Vide si la vérification n'est pas configurée. */
    public static function case(string $action): string
    {
        if (! self::active()) {
            return '';
        }

        return '<div class="ph-robot" style="margin:' . ($action === 'inscription' ? '20px' : '0') . ' 0 16px;min-height:65px">'
            . '<div class="cf-turnstile" data-sitekey="' . e((string) config('portfoliohub.turnstile.site_key')) . '" data-action="' . e($action) . '" data-language="fr" data-theme="light" data-size="flexible"></div>'
            . '<p class="ph-robot-msg" role="status" hidden style="margin:8px 0 0;font-size:.85rem;color:#B45309">Vérification en cours. Patientez une seconde, puis réessayez.</p>'
            . '</div>'
            . '<script>(function(){var b=document.currentScript.previousElementSibling,f=b.closest("form");'
            // Envoi trop rapide : on attend la réponse de la case. Case jamais chargée (bloquée, panne) : le serveur décide.
            . 'f.addEventListener("submit",function(e){var r=f.querySelector("[name=cf-turnstile-response]");'
            . 'if(window.turnstile&&r&&!r.value){e.preventDefault();e.stopImmediatePropagation();b.lastElementChild.hidden=false}},true)})();</script>'
            . '<script src="' . self::HOTE . '/turnstile/v0/api.js" async defer></script>';
    }

    /** La réponse de la case est-elle acceptée ? */
    public static function accepte(mixed $reponse, ?string $ip): bool
    {
        if (! self::active()) {
            return true;
        }
        $reponse = is_string($reponse) && strlen($reponse) <= 2048 ? $reponse : '';
        try {
            // Réponse vide : Cloudflare est interrogé quand même, pour distinguer un robot d'une panne qui empêche la case de s'afficher.
            $r = Http::asForm()->connectTimeout(3)->timeout(5)->post(self::HOTE . '/turnstile/v0/siteverify', array_filter([
                'secret' => (string) config('portfoliohub.turnstile.secret_key'), 'response' => $reponse, 'remoteip' => $ip,
            ], static fn ($v) => $v !== null));
        } catch (\Throwable $e) {
            Log::warning('[robot] Cloudflare injoignable, vérification passée : ' . $e->getMessage());

            return true;
        }
        $json = $r->json();
        if ($r->serverError() || ! is_array($json) || ! array_key_exists('success', $json)) {
            Log::warning('[robot] Réponse de Cloudflare illisible (HTTP ' . $r->status() . '), vérification passée.');

            return true;
        }
        if ($json['success'] === true) {
            return true;
        }
        $codes = array_filter((array) ($json['error-codes'] ?? []), 'is_string');
        if (array_intersect($codes, ['missing-input-secret', 'invalid-input-secret', 'internal-error']) !== []) {
            Log::error('[robot] Vérification impossible (' . implode(', ', $codes) . ') : contrôlez TURNSTILE_SECRET_KEY.');

            return true;
        }
        JournalSecurite::noter('robot_refuse', JournalSecurite::SUSPECT, 'case Cloudflare absente ou refusée');

        return false;
    }
}
