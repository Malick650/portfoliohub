<?php

namespace App\Http\Middleware;

use App\Services\JournalSecurite;
use Closure;
use Illuminate\Http\Request;

/**
 * Garde-fou unique des redirections (D-072), pour tout le site : connexion, inscription, paiement, application, administration.
 *  - à la SORTIE : le navigateur n'est envoyé que sur ce site ou sur une adresse de `portfoliohub.redirections` (Google, Facebook).
 *    Toute autre destination est remplacée par l'accueil et notée dans le journal de sécurité ;
 *  - à l'ENTRÉE : un paramètre de redirection qui désigne un autre site (?redirect=https://…) est retiré et noté.
 */
class RedirectionsSures
{
    private const PARAMETRES = ['redirect', 'redirect_url', 'redirect_uri', 'redirect_to', 'next', 'return', 'return_url', 'return_to', 'returnto', 'retour',
        'continue', 'dest', 'destination', 'goto', 'forward', 'target_url', 'url', 'callback_url'];

    public function handle(Request $request, Closure $next)
    {
        foreach ($request->query->all() as $cle => $valeur) {
            if (is_string($valeur) && in_array(strtolower((string) $cle), self::PARAMETRES, true) && self::ailleurs($valeur) && ! self::permise($valeur, $request)) {
                $request->query->remove($cle);
                JournalSecurite::noter('redirection_tentee', JournalSecurite::SUSPECT, 'paramètre « ' . mb_substr((string) $cle, 0, 40) . ' » vers un autre site');
            }
        }

        $reponse = $next($request);
        $lieu = $reponse->headers->get('Location');
        if ($lieu !== null && $reponse->isRedirection() && ! self::permise($lieu, $request)) {
            JournalSecurite::noter('redirection_refusee', JournalSecurite::GRAVE, 'destination non prévue : ' . mb_substr((string) (parse_url($lieu, PHP_URL_HOST) ?: 'adresse invalide'), 0, 120));

            return redirect('/')->withHeaders(['Cache-Control' => 'no-store']);
        }

        return $reponse;
    }

    /** La valeur désigne-t-elle une adresse complète (et non un simple mot ou un chemin du site) ? */
    private static function ailleurs(string $v): bool
    {
        return preg_match('#^[\s\x00-\x1f]*([a-z][a-z0-9+.\-]*:|[/\\\\]{2}|[/\\\\]\s*[/\\\\])#i', rawurldecode($v)) === 1;
    }

    /** Chemin de ce site, même hôte, ou hôte de la liste (https seulement). */
    public static function permise(string $url, Request $request): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url) === 1) {
            return false;
        }
        if (! self::ailleurs($url)) {
            return true;
        }
        $p = parse_url($url);
        if (! is_array($p) || isset($p['user']) || isset($p['pass']) || empty($p['host']) || ! in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }
        $hote = strtolower($p['host']);
        if ($hote === strtolower($request->getHost())) {
            return true;
        }

        return strtolower($p['scheme']) === 'https' && (in_array($hote, (array) config('portfoliohub.redirections', []), true)
            || $hote === \App\Support\Seo\Referencement::domaine());   // domaine principal choisi par l'administrateur (D-097)
    }
}
