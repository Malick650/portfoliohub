<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Miniatures des vidéos des portfolios (D-128). YouTube, Instagram, TikTok, Facebook, Vimeo, Dailymotion et Drive ne laissent pas toujours
 * afficher leurs images ailleurs, et leurs adresses expirent : notre serveur en fait une copie WebP légère, une seule fois, dans public/mini/video/.
 * La page n'attend jamais : elle donne l'adresse signée, et la copie se fait quand le navigateur demande l'image.
 */
final class MiniatureVideo
{
    private const PLATEFORMES = ['youtube', 'vimeo', 'dailymotion', 'drive', 'tiktok', 'facebook', 'instagram'];

    private const COTE = 720;

    /** Adresse de la miniature, ou '' si la plateforme n'est pas connue. @param array<string,mixed>|null $info retour de pf_video_info() */
    public static function adresse(?array $info): string
    {
        $pf = (string) ($info['platform'] ?? '');
        $url = (string) ($info['url'] ?? '');
        if (! in_array($pf, self::PLATEFORMES, true) || ! preg_match('#^https?://#i', $url) || strlen($url) > 600) {
            return '';
        }
        $b = defined('BASE_PATH') ? (string) BASE_PATH : '';
        $cle = self::cle($url);
        if (is_file(self::fichier($cle))) {
            return "$b/mini/video/$cle.webp";
        }
        $v = rtrim(strtr(base64_encode($url), '+/', '-_'), '=');

        return "$b/miniature-video?v=$v&s=" . self::signer($v);
    }

    public static function signer(string $v): string
    {
        return substr(hash_hmac('sha256', 'miniature|' . $v, (string) config('app.key')), 0, 32);
    }

    private static function cle(string $url): string
    {
        return md5('v1|' . $url);
    }

    private static function fichier(string $cle): string
    {
        return public_path("mini/video/$cle.webp");
    }

    /** Fabrique la copie. @return string|null nom du fichier dans mini/video/ */
    public static function fabriquer(string $v): ?string
    {
        $url = (string) base64_decode(strtr($v, '-_', '+/'), true);
        $cle = self::cle($url);
        if (is_file(self::fichier($cle))) {
            return "$cle.webp";
        }
        require_once app_path('Support/Legacy/video_embed.php');
        $info = pf_video_info($url);
        if (! $info || ! in_array($info['platform'], self::PLATEFORMES, true)) {
            return null;
        }
        foreach (self::sources($info) as $source) {
            $octets = (string) pf_safe_fetch($source, 6, 6_000_000, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36')['body'];
            if ($octets !== '' && self::ecrire($octets, self::fichier($cle))) {
                return "$cle.webp";
            }
        }

        return null;
    }

    /** Adresses à essayer, la meilleure d'abord. @return iterable<string> */
    private static function sources(array $info): iterable
    {
        $url = (string) $info['url'];
        if ($info['platform'] === 'youtube') {
            preg_match('#/vi/([A-Za-z0-9_-]{11})/#', (string) $info['thumb'], $m);
            foreach (array_merge($info['vertical'] ? ['oardefault'] : [], ['hq720', 'mqdefault', 'hqdefault']) as $t) {
                yield "https://i.ytimg.com/vi/$m[1]/$t.jpg";
            }

            return;
        }
        if ($info['platform'] === 'instagram' && preg_match('#instagram\.com/[a-z]+/([A-Za-z0-9_-]+)#i', $url, $m)) {
            yield "https://www.instagram.com/p/$m[1]/media/?size=l";
        }
        if ((string) $info['thumb'] !== '') {
            yield (string) $info['thumb'];

            return;
        }
        if (($t = pf_video_thumb_source($info)) !== '') {
            yield $t;
        }
    }

    private static function ecrire(string $octets, string $cible): bool
    {
        $i = @getimagesizefromstring($octets);
        if (! $i || $i[0] < 200 || $i[1] < 100 || $i[0] * $i[1] > 12_000_000 || ! function_exists('imagewebp')) {   // l'image grise « introuvable » de YouTube fait 120 px
            return false;
        }
        $im = @imagecreatefromstring($octets);
        if (! $im) {
            return false;
        }
        $r = min(1, self::COTE / max($i[0], $i[1]));
        $l = max(1, (int) round($i[0] * $r));
        $h = max(1, (int) round($i[1] * $r));
        $out = imagecreatetruecolor($l, $h);
        imagecopyresampled($out, $im, 0, 0, 0, 0, $l, $h, $i[0], $i[1]);
        if (! is_dir(dirname($cible)) && ! @mkdir(dirname($cible), 0755, true) && ! is_dir(dirname($cible))) {
            return false;
        }
        $tmp = $cible . '.' . bin2hex(random_bytes(4));

        return imagewebp($out, $tmp, 76) && @rename($tmp, $cible);
    }
}
