<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Comme l'ancien site : injecte le moteur « PH_LIVE » (mise à jour des zones sans rechargement de page,
 * synchronisation entre onglets, portfolio/CV ouverts à jour) dans les pages HTML, et empêche leur mise en cache.
 */
class InjectLiveScript
{
    private static ?string $script = null;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $response->getStatusCode() >= 500) {
            return $response;
        }
        // Vrais modèles des cartes (D-105) : contenu d'exemple, sans script, gardé par le navigateur du visiteur.
        if ($response->getStatusCode() === 200 && $request->is('modeles/vrai/*')) {
            return $response;
        }
        $type = (string) $response->headers->get('Content-Type');
        if (stripos($type, 'text/html') === false || ! method_exists($response, 'getContent')) {
            return $response;
        }

        // Pages toujours à jour : jamais servies depuis le cache du navigateur (retour arrière après enregistrement).
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');

        if (preg_match('#^/?(api|uploads|webhooks)/#', ltrim($request->path(), '/') . '/')) {
            return $response;
        }
        $body = (string) $response->getContent();
        $pos = strripos($body, '</body>');
        if (strlen($body) < 200 || $pos === false) {
            return $response;
        }

        self::$script ??= (string) file_get_contents(app_path('Support/Legacy/ph_live.js'));
        $snippet = '<script>window.__PH_AUTH=' . ($request->user() ? '1' : '0') . ';</script>' . \App\Support\Ui\BlocsFixes::appliquer('<script>' . self::$script . '</script>');

        // Scripts secondaires : chargés APRÈS l'affichage de la page, qu'ils retardaient de 1 à 2 secondes.
        $apres = [];
        // Résultat d'un paiement, affiché sur la page d'où il a été lancé (quelle qu'elle soit).
        if ($request->user() && is_file($r = public_path('js/ph-resultat.js'))) {
            $snippet .= '<script>window.__PH_CSRF=' . json_encode(csrf_token()) . ';</script>';
            $apres[] = '/js/ph-resultat.js?v=' . filemtime($r);
        }
        // Couche React « temps réel » : pages de l'espace utilisateur (hors aperçus / impression).
        $p = ltrim($request->path(), '/');
        if ($request->user() && preg_match('#^utilisateur/#', $p) && ! preg_match('#^utilisateur/(cv/(\d+/(preview|print)|preview-template)|lettres/\d+/(preview|print))#', $p)) {
            $f = public_path('js/ph-react.js');
            if (is_file($f)) {
                $apres[] = '/js/ph-react.js?v=' . filemtime($f);
            }
        }
        // Application installable (PWA) : bouton « Installer l'application » sur tout le site, sauf aperçus,
        // impressions et démonstrations (cadres).
        $tete = '';
        if (self::avecInstallation($p)) {
            $f = public_path('js/ph-installer.js');
            if (is_file($f)) {
                $apres[] = '/js/ph-installer.js?v=' . filemtime($f);
                // L'événement d'installation du navigateur peut arriver avant le script : il est gardé pour lui.
                $snippet .= "<script>addEventListener('beforeinstallprompt',function(e){if(!window.__phInstaller){e.preventDefault();window.__phBip=e}})</script>";
                if (! str_starts_with($p, 'utilisateur/')) {
                    $snippet .= '<script>window.__phSansPastille=1</script>';   // l'application se propose dans l'espace utilisateur, jamais sur l'accueil ni les pages publiques (D-131)
                }
            }
            if (stripos($body, 'rel="manifest"') === false) {
                $tete = '<link rel="manifest" href="/manifest.webmanifest"><meta name="theme-color" content="' . \App\Http\Controllers\ApplicationController::COULEUR . '">'
                    . (stripos($body, 'rel="icon"') === false ? '<link rel="icon" href="' . e(\App\Services\Marque::url('icone-192.png')) . '" type="image/png" sizes="192x192">' : '')
                    . '<link rel="apple-touch-icon" href="' . e(\App\Services\Marque::url('icone-180.png')) . '"><meta name="mobile-web-app-capable" content="yes">'
                    . '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="' . e(\App\Models\Setting::platformName()) . '">';
            }
        }
        // Annonce de l'administration, par exemple une maintenance prévue (D-094). Pages du site seulement, jamais les portfolios et CV publics.
        if (self::installable($p) && ! str_starts_with($p, 'admin/') && is_file($f = public_path('js/ph-avis.js'))) {
            $avis = (string) rescue(fn () => \App\Models\Setting::value('annonce_site', ''), '', false);     // base indisponible : la page s'affiche quand même
            if ($avis !== '' || $request->user()) {
                $snippet .= '<script>window.__PH_AVIS=' . json_encode($avis, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) . ';</script>';
                $apres[] = '/js/ph-avis.js?v=' . filemtime($f);
            }
        }
        // Administration en direct entre appareils (D-082).
        if ($request->user() && str_starts_with($p, 'admin/') && is_file($f = public_path('js/ph-admin-live.js'))) {
            $apres[] = '/js/ph-admin-live.js?v=' . filemtime($f);
        }
        // Import de documents : lecture d'une photo dans le navigateur quand l'IA n'est pas disponible (D-091).
        // Import dans un formulaire déjà rempli : garder, ajouter ou remplacer (D-092).
        foreach (preg_match('#^utilisateur/(cv|portfolio|lettre)#', $p) ? ['ph-lire-photo', 'ph-remplir', ...(str_starts_with($p, 'utilisateur/lettre') ? [] : ['ph-suggestions'])] : [] as $n) {
            if (is_file($f = public_path("js/$n.js"))) {
                $apres[] = "/js/$n.js?v=" . filemtime($f);
            }
        }
        // Visites guidées propres à chaque page (D-084).
        if (str_starts_with($p, 'utilisateur/') && self::installable($p) && is_file($f = public_path('js/ph-visite.js'))) {
            $apres[] = '/js/ph-visite.js?v=' . filemtime($f);
        }
        // Photos lourdes acceptées et allégées sur l'appareil avant l'envoi (D-081), dans tous les formulaires.
        if ($request->user() && self::installable($p) && is_file($f = public_path('js/ph-photo.js'))) {
            $apres[] = '/js/ph-photo.js?v=' . filemtime($f);
        }
        // Cloche de notification avec son : espace utilisateur et administration, sauf éditeurs et aperçus ; jamais l'accueil ni les pages du site (D-131).
        if ($request->user() && preg_match('#^(utilisateur|admin)/#', $p) && self::installable($p) && ! self::editeur($p) && is_file($c = public_path('js/ph-cloche.js'))) {
            $apres[] = '/js/ph-cloche.js?v=' . filemtime($c);
        }
        $snippet .= self::avance($p, $request->user());
        if ($apres) {
            $snippet .= '<script>(function(l){function g(){requestAnimationFrame(function(){setTimeout(function(){l.forEach(function(u){var s=document.createElement("script");s.src=u;s.async=false;document.body.appendChild(s)})},0)})}'
                . 'document.readyState==="loading"?document.addEventListener("DOMContentLoaded",g):g()})(' . json_encode($apres, JSON_UNESCAPED_SLASHES) . ')</script>';
        }
        $body = substr($body, 0, $pos) . $snippet . substr($body, $pos);
        $h = $tete !== '' ? stripos($body, '</head>') : false;
        if ($h !== false) {
            $body = substr($body, 0, $h) . $tete . substr($body, $h);
        }
        // Anti « ancien affichage » : la page reste masquée tant que toutes les feuilles de style et les scripts
        // de mise en forme ne sont pas appliqués. Une connexion lente ne la garde pas blanche (D-118) : une fois le contenu et les styles là,
        // les scripts ont 350 ms ; 4 s au maximum dans tous les cas.
        if (str_contains($body, 'ph-theme.css') && preg_match('#<head\b[^>]*>#i', $body, $m, PREG_OFFSET_CAPTURE)) {
            $voile = <<<'HTML'
<style id="ph-voile">html{opacity:0!important}</style><noscript><style>html{opacity:1!important}</style></noscript><script>(function(){var d=document;function voir(){var v=d.getElementById('ph-voile');if(v)v.remove();}setTimeout(voir,4000);function attendre(){var l=[].slice.call(d.querySelectorAll('link[rel="stylesheet"]'));if(l.some(function(x){return !x.sheet&&!x.disabled;}))return setTimeout(attendre,30);setTimeout(voir,0);}d.addEventListener('DOMContentLoaded',attendre);d.addEventListener('readystatechange',function(){if(d.readyState==='interactive')setTimeout(attendre,350);});})();</script>
HTML;
            $body = substr_replace($body, $voile, $m[0][1] + strlen($m[0][0]), 0);
        }
        // Pages d'un compte : gros scripts et styles fixes servis en fichiers gardés par le navigateur (D-122). Aperçus et impressions : jamais.
        if ($request->user() && self::installable($p) && preg_match('#^(utilisateur|admin)/#', $p)) {
            $body = \App\Support\Ui\BlocsFixes::appliquer($body);
        }
        $response->setContent(self::avecInstallation($p) ? self::imagesDifferees($body) : $body);

        return $response;
    }

    /**
     * Pages demandées avant le clic (D-118) : dès que la souris s'arrête sur un lien ou que le doigt se pose, le navigateur va chercher la page
     * suivante ; elle est souvent là quand la personne lâche. Liste fermée : seulement des pages qui ne font qu'afficher. Jamais une page qui
     * marque « lu », envoie un e-mail, compte une visite de portfolio, ouvre un compte visiteur, paie ou déconnecte. Navigateur trop ancien : sans effet.
     */
    public static function avance(string $p, ?\App\Models\User $u): string
    {
        $p = ltrim($p, '/');
        if (! self::installable($p) && $p !== 'modeles') {
            return '';
        }
        $l = ['/', '/modeles', '/portfolios', '/login', '/register'];
        foreach (\App\Services\Seo\Guides::CLES as $c) {
            $l[] = '/' . $c;
        }
        if ($u && $u->isAdmin()) {
            array_push($l, '/admin/dashboard', '/admin/ocean-portfolio', '/admin/offres-emploi', '/admin/retrait', '/admin/subscriptions', '/admin/templates', '/admin/users');
        } elseif ($u) {
            array_push($l, '/utilisateur/dashboard', '/utilisateur/cv', '/utilisateur/portfolios', '/utilisateur/lettres', '/utilisateur/offres-emploi', '/utilisateur/stats', '/utilisateur/abonnement', '/utilisateur/parametres');
        }

        return '<script type="speculationrules">' . json_encode(['prefetch' => [['where' => ['and' => [['href_matches' => $l], ['not' => ['selector_matches' => '[download],[data-grand]']]]], 'eagerness' => 'moderate']]], JSON_UNESCAPED_SLASHES) . '</script>';
    }

    /**
     * Images chargées au fil du défilement (D-081) : les 3 premières tout de suite, les autres à l'approche.
     * Le contenu des scripts n'est jamais touché ; une image qui a déjà son réglage le garde.
     */
    public static function imagesDifferees(string $html): string
    {
        $morceaux = preg_split('#(<(script|template|textarea|noscript)\b.*?</\2>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($morceaux === false) {
            return $html;
        }
        $n = 0;
        $sortie = '';
        for ($i = 0, $nb = count($morceaux); $i < $nb; $i += 3) {
            $sortie .= preg_replace_callback('#<img\b(?![^>]*\bloading\s*=)#i', function () use (&$n) {
                return ++$n <= 3 ? ($n === 1 ? '<img fetchpriority="high" decoding="async"' : '<img decoding="async"') : '<img loading="lazy" decoding="async"';
            }, $morceaux[$i]) ?? $morceaux[$i];
            $sortie .= $morceaux[$i + 1] ?? '';
        }

        return $sortie;
    }

    /** Après la réponse : envoi des notifications (au plus toutes les 30 s), en complément de la tâche planifiée. */
    public function terminate(Request $request, Response $response): void
    {
        try {
            if (\Illuminate\Support\Facades\Cache::add('push-balayage', 1, 30)) {
                \App\Services\PushService::balayer();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Pages qui affichent le bouton d'installation : tout le site, y compris les portfolios et CV publics. */
    public static function avecInstallation(string $p): bool
    {
        $p = ltrim($p, '/');

        return ! preg_match('#^(portfolio-preview|accueil/demo)(/|$)#', $p)
            && ! preg_match('#^utilisateur/(cv/preview-template|lettres/modele/)#', $p)
            && ! preg_match('#(^|/)(preview|print|apercu)(/|$)#', $p);
    }

    /** Pages qui proposent l'application : le site et l'espace utilisateur ; jamais les pages publiques des utilisateurs ni les aperçus. */
    public static function installable(string $p): bool
    {
        $p = ltrim($p, '/');

        return ! preg_match('#^(portfolio|portfolio-preview|cv|template|modeles|accueil/demo|recruteur|publier-une-offre)(/|$)#', $p)
            && ! preg_match('#^utilisateur/(cv/(\d+/(preview|print)|preview-template)|lettres/(\d+/(preview|print)|modele/)|portfolios/\d+/preview)#', $p)
            && ! preg_match('#(^|/)(preview|print|apercu)(/|$)#', $p);
    }

    /** Éditeurs plein écran : application proposée par le lien du menu seulement (pas de pastille par-dessus les boutons du bas). */
    public static function editeur(string $p): bool
    {
        return preg_match('#^utilisateur/(cv|lettres|portfolios)/\d+/edit$#', ltrim($p, '/')) === 1;
    }
}
