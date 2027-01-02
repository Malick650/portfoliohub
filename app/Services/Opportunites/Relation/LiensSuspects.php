<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Relation;

/**
 * Liens d'une annonce déposée par un recruteur (D-185) : où ils mènent vraiment, et ce qui doit alerter avant de publier.
 * Aucun lien n'est ouvert : tout se lit dans l'adresse.
 */
final class LiensSuspects
{
    private const RACCOURCIS = ['bit.ly', 'tinyurl.com', 't.co', 'goo.gl', 'is.gd', 'ow.ly', 'cutt.ly', 'rb.gy', 'shorturl.at', 'rebrand.ly', 'tiny.cc', 's.id', 't.ly', 'v.gd', 'lc.cx', 'urlz.fr', 'linktr.ee', 'bl.ink', 'dub.sh'];

    private const MESSAGERIES = ['wa.me', 'whatsapp.com', 't.me', 'telegram.me', 'm.me', 'discord.gg', 'signal.me'];

    private const MARQUES = ['facebook', 'google', 'whatsapp', 'paypal', 'moneroo', 'fedapay', 'kkiapay', 'jobespace', 'linkedin', 'microsoft', 'apple', 'instagram'];

    /** @return list<array{lien:string,site:string,alertes:list<string>}> */
    public static function lire(string $texte, string $lien = ''): array
    {
        preg_match_all('#\b(?:https?://|www\.)[^\s<>"\'«»]+#iu', $texte . ' ' . $lien, $m);
        $f = [];
        foreach ($m[0] as $u) {
            $u = rtrim($u, '.,;:!?)…');
            $f[mb_strtolower($u)] ??= self::un(preg_match('#^https?://#i', $u) ? $u : 'http://' . $u, $u);
            if (count($f) >= 20) {
                break;
            }
        }

        return array_values($f);
    }

    private static function un(string $url, string $ecrit): array
    {
        $p = parse_url($url) ?: [];
        $hote = (string) preg_replace('/^www\./', '', mb_strtolower((string) ($p['host'] ?? '')));
        $dans = static fn (array $l): bool => array_filter($l, static fn (string $d): bool => $hote === $d || str_ends_with($hote, '.' . $d)) !== [];
        $a = [];
        if ($hote === '') {
            $a[] = 'adresse illisible';
        }
        if (isset($p['user']) || isset($p['pass'])) {
            $a[] = 'adresse trompeuse : le vrai site est ' . $hote;
        }
        if ($dans(self::RACCOURCIS)) {
            $a[] = 'lien raccourci : la vraie page est cachée';
        }
        if ($dans(self::MESSAGERIES)) {
            $a[] = 'mène vers une messagerie privée';
        }
        if (filter_var(trim($hote, '[]'), FILTER_VALIDATE_IP) || preg_match('/^(0x[0-9a-f]+|\d+)$/', $hote)) {
            $a[] = 'adresse en chiffres, sans nom de site';
        }
        if (str_contains($hote, 'xn--') || preg_match('/[^\x20-\x7e]/', $hote)) {
            $a[] = 'lettres qui imitent un autre site';
        }
        foreach (self::MARQUES as $x) {
            // « facebook-emploi.xyz » n'est pas Facebook ; « careers.google.com » l'est
            if (str_contains($hote, $x) && ! preg_match('/(^|\.)' . $x . '\.(com|[a-z]{2,3}|com?\.[a-z]{2})$/', $hote)) {
                $a[] = 'nom qui imite ' . ucfirst($x);
            }
        }
        if (preg_match('/\.(apk|exe|msi|bat|cmd|scr|js|vbs|jar|dmg|iso|zip|rar|7z)$/i', (string) ($p['path'] ?? ''))) {
            $a[] = 'fait télécharger un fichier';
        }
        if (preg_match('/\.(tk|ml|ga|cf|gq|xyz|top|click|icu|buzz|cam|rest|zip|mov)$/', $hote)) {
            $a[] = 'type de site souvent utilisé pour des pièges';
        }
        if (isset($p['port']) && ! in_array($p['port'], [80, 443], true)) {
            $a[] = 'adresse inhabituelle';
        }
        if (preg_match('#^http://#i', $ecrit)) {
            $a[] = 'connexion non protégée';
        }

        return ['lien' => mb_strimwidth($ecrit, 0, 300, '…'), 'site' => $hote, 'alertes' => $a];
    }
}
