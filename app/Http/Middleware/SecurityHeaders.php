<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** En-têtes de sécurité appliqués à toutes les réponses. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Services externes réellement utilisés par les pages (inventaire du code) : graphiques (jsDelivr), icônes (cdnjs, Lordicon),
        // animations (unpkg, LottieFiles), PDF (cdnjs), polices Google, vidéos intégrées (YouTube, Vimeo, TikTok, Dailymotion, Facebook, Instagram, Drive).
        $csp = implode('; ', [
            "default-src 'self'",
            // accounts.google.com et connect.facebook.net retirés (D-063) : la connexion Google / Facebook est une redirection côté serveur, aucun de leurs scripts n'est chargé,
            // et ces deux domaines hébergent des points d'entrée connus pour contourner une politique de scripts.
            // 'unsafe-inline' reste nécessaire tant que les modèles de portfolio/CV contiennent du JS/CSS inline.
            "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://unpkg.com https://cdn.lordicon.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob: https:",
            "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.tiktok.com https://www.dailymotion.com https://www.facebook.com https://www.instagram.com https://drive.google.com https://checkout.moneroo.io",
            "connect-src 'self' https://cdn.lordicon.com https://assets2.lottiefiles.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com",
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' https://accounts.google.com https://www.facebook.com",
            "frame-ancestors 'self'",
        ]);
        if ($request->isSecure()) {
            $csp .= '; upgrade-insecure-requests';   // tout contenu http:// d'une page https:// est automatiquement chargé en https://
        }

        $headers = [
            'Content-Security-Policy' => $csp,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=(), payment=(), usb=(), bluetooth=(), serial=(), hid=(), accelerometer=(), gyroscope=(), magnetometer=(), interest-cohort=()',
            'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
            'X-Permitted-Cross-Domain-Policies' => 'none',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }
        $response->headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');   // ajouté par PHP lui-même (expose_php) : la version de PHP n'est jamais annoncée (D-060)
        }

        // Pages privées : jamais mises en cache par un proxy ou le navigateur après déconnexion.
        if ($request->user()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
