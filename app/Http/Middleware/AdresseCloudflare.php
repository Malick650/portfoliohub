<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Site derrière Cloudflare (D-111) : la vraie adresse du visiteur est dans CF-Connecting-IP. Elle n'est crue que si la demande arrive réellement
 * d'un serveur de Cloudflare ; sinon n'importe qui pourrait changer d'adresse et échapper aux limites d'essais. Premier traitement de chaque demande.
 */
final class AdresseCloudflare
{
    /** Serveurs de Cloudflare : https://www.cloudflare.com/ips/ (relevé le 27/12/2026). */
    public const PLAGES = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public static function estCloudflare(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false && IpUtils::checkIp($ip, self::PLAGES);
    }

    /** Dernière adresse de X-Forwarded-For : celle qu'a vue le relais le plus proche du site. */
    public static function derniere(string $recu): string
    {
        $l = array_values(array_filter(array_map('trim', explode(',', $recu)), 'strlen'));

        return $l === [] ? '' : (string) end($l);
    }

    public function handle(Request $request, Closure $next)
    {
        $remote = (string) $request->server('REMOTE_ADDR', '');
        $recu = (string) $request->headers->get('X-Forwarded-For', '');
        // L'essai quotidien de Relais (D-096) a besoin de ce qui est réellement arrivé.
        $request->attributes->set('relais', ['recu' => $recu, 'remote' => $remote]);
        // Selon l'hébergeur, Cloudflare est dans REMOTE_ADDR, ou à la fin de X-Forwarded-For (ajouté par le relais de l'hébergeur).
        $passe = self::estCloudflare($remote) || (! is_file(\App\Services\Commande\Relais::drapeau()) && self::estCloudflare(self::derniere($recu)));
        $vraie = trim((string) $request->headers->get('CF-Connecting-IP', ''));
        if ($passe && filter_var($vraie, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
            $request->server->set('REMOTE_ADDR', $vraie);
            $_SERVER['REMOTE_ADDR'] = $vraie;
            $request->headers->remove('X-Forwarded-For');
            $request->server->remove('HTTP_X_FORWARDED_FOR');
        } elseif (! $passe) {
            foreach (['CF-Connecting-IP', 'CF-IPCountry'] as $h) {   // inventés par le visiteur
                $request->headers->remove($h);
                $request->server->remove('HTTP_' . strtoupper(str_replace('-', '_', $h)));
            }
        }

        return $next($request);
    }
}
