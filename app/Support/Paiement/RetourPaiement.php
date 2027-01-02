<?php

namespace App\Support\Paiement;

/**
 * D-059 — Page d'origine du client (« revenir là où j'étais » après un paiement).
 * Seule une adresse INTERNE au site est acceptée (chemin relatif, ou adresse complète de notre propre domaine) :
 * aucune redirection ouverte vers un autre site, aucune page de paiement, d'API ou de déconnexion.
 */
final class RetourPaiement
{
    private const INTERDITS = ['/utilisateur/paiement', '/utilisateur/payer', '/utilisateur/service/', '/api/', '/webhooks/', '/logout', '/login', '/register', '/verify-email'];

    public static function valider(?string $adresse, ?string $hoteSite = null): ?string
    {
        $a = trim((string) $adresse);
        if ($a === '' || strlen($a) > 500 || preg_match('/[\x00-\x1F\x7F\\\\]/', $a)) {
            return null;
        }
        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $a)) {           // adresse complète : seulement http(s) de notre domaine
            $p = parse_url($a);
            $hote = $hoteSite ?? parse_url((string) config('app.url'), PHP_URL_HOST);
            if (! is_array($p) || ! in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || isset($p['user']) || isset($p['pass'])
                || $hote === null || strcasecmp((string) ($p['host'] ?? ''), (string) $hote) !== 0) {
                return null;
            }
            $a = ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '');
        }
        if ($a[0] !== '/' || str_starts_with($a, '//') || str_contains($a, '/../') || str_contains($a, '/./')) {
            return null;
        }
        $a = preg_replace('/#.*$/', '', $a) ?? $a;
        $chemin = strtolower((string) parse_url($a, PHP_URL_PATH));
        foreach (self::INTERDITS as $x) {
            if (str_starts_with($chemin, $x)) {
                return null;
            }
        }

        return $a;
    }

    /** Page par défaut quand le client n'est arrivé de nulle part : son éditeur, ou le tableau de bord. */
    public static function parDefaut(string $kind, ?int $itemId): string
    {
        return match ($kind) {
            'cv' => $itemId ? '/utilisateur/cv/' . $itemId . '/edit' : '/utilisateur/cv',
            'portfolio' => $itemId ? '/utilisateur/portfolios?portfolio_id=' . $itemId : '/utilisateur/portfolios',
            default => '/utilisateur/dashboard',
        };
    }
}
