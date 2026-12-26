<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Où envoyer une personne qui vient de se connecter ou de s'inscrire (D-063).
 *
 * Laravel mémorise la dernière page protégée demandée dans la session (« url.intended ») et y renvoie la PROCHAINE personne qui se connecte
 * dans ce navigateur, sans regarder qui elle est ni ce que c'est. Résultat observé : un utilisateur envoyé vers l'administration (404),
 * un administrateur envoyé vers une page utilisateur, ou quelqu'un renvoyé sur une adresse technique (notifications, API) qu'un appel de fond
 * avait demandée quand la session a expiré.
 *
 * Règle unique, appliquée à la connexion, à l'inscription et à Google / Facebook :
 *  - l'adresse mémorisée n'est reprise que si c'est une vraie PAGE du même site (ni API, ni appel de fond, ni page de connexion, ni fichier) ;
 *  - un administrateur n'est renvoyé que vers une page d'administration, tout autre compte jamais vers l'administration ;
 *  - sinon, tableau de bord de son rôle. L'adresse mémorisée est toujours effacée (jamais gardée pour plus tard).
 */
final class RedirectionApresConnexion
{
    /** Débuts d'adresse qui ne sont pas des pages à ouvrir après une connexion. */
    private const REFUSES = [
        '/api/', '/webhooks/', '/interne/', '/auth/', '/login', '/register', '/logout', '/verify-', '/forgot-', '/reset-', '/blocked',
        '/utilisateur/notifications', '/utilisateur/stats-chart-data', '/utilisateur/stats-ajax',
        '/manifest.webmanifest', '/sw.js', '/up', '/js/', '/css/', '/img/', '/uploads/', '/storage/', '/build/',
    ];

    public static function pour(Request $request, User $user): string
    {
        $defaut = $user->isAdmin() ? route('admin.dashboard') : route('dashboard');
        $voulu = $request->session()->pull('url.intended');
        $page = self::page($voulu, $request);
        if ($page === null) {
            return $defaut;
        }
        $versAdmin = (bool) preg_match('#^/admin(/|\?|$)#', $page);
        if ($user->isAdmin() !== $versAdmin) {
            return $defaut;
        }

        return $request->getSchemeAndHttpHost() . $page;
    }

    /** Chemin + paramètres d'une adresse mémorisée, ou null si ce n'est pas une page de ce site à rouvrir. */
    public static function page(mixed $url, Request $request): ?string
    {
        if (! is_string($url) || $url === '' || strlen($url) > 2000) {
            return null;
        }
        $p = parse_url($url);
        if ($p === false || isset($p['user']) || isset($p['pass'])) {
            return null;
        }
        if (isset($p['host']) && strcasecmp($p['host'], $request->getHost()) !== 0) {
            return null;   // autre site : jamais
        }
        $chemin = (string) ($p['path'] ?? '/');
        if ($chemin === '' || $chemin[0] !== '/' || str_starts_with($chemin, '//') || str_contains($chemin, '\\') || preg_match('/[\x00-\x1f]/', $url)) {
            return null;
        }
        if ($chemin === '/' || preg_match('/\.[A-Za-z0-9]{1,5}$/', $chemin)) {
            return null;   // accueil (le tableau de bord est plus utile) ou fichier (image, script, JSON…)
        }
        $bas = strtolower($chemin);
        foreach (self::REFUSES as $debut) {
            if (str_starts_with($bas, $debut)) {
                return null;
            }
        }

        return $chemin . (isset($p['query']) && $p['query'] !== '' ? '?' . $p['query'] : '');
    }
}
