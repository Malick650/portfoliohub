<?php
/** D-111 — Vraie adresse du visiteur derrière Cloudflare. Chargé par run.php. */

use App\Http\Middleware\AdresseCloudflare as C;
use App\Services\Commande\Relais;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

group('D-111 — Vraie adresse du visiteur derrière Cloudflare', function () {
    $drapeau = Relais::drapeau();
    $avaitDrapeau = is_file($drapeau);
    $srv = $_SERVER['REMOTE_ADDR'] ?? null;
    /** Demande passée par les deux premiers traitements du site, réglés comme en ligne. */
    $voir = function (string $remote, array $entetes, bool $direct) use ($drapeau): Request {
        $direct ? file_put_contents($drapeau, 'essai') : @unlink($drapeau);
        $r = Request::create('/login', 'GET', server: ['REMOTE_ADDR' => $remote]);
        foreach ($entetes as $k => $v) {
            $r->headers->set($k, $v);
        }
        $sorti = null;
        Request::setTrustedProxies([$remote], $direct ? 0 : Request::HEADER_X_FORWARDED_FOR);
        (new C)->handle($r, function ($x) use (&$sorti) { $sorti = $x; });

        return $sorti;
    };
    $tp = Request::getTrustedProxies();
    $th = Request::getTrustedHeaderSet();
    try {
        ok(C::estCloudflare('104.16.1.1') && C::estCloudflare('2606:4700::1') && ! C::estCloudflare('185.31.40.30') && ! C::estCloudflare('n\'importe quoi') && ! C::estCloudflare(''), 'serveurs de Cloudflare reconnus, les autres non');
        eq($voir('104.16.1.1', ['CF-Connecting-IP' => '41.85.1.2', 'X-Forwarded-For' => '9.9.9.9, 41.85.1.2'], true)->ip(), '41.85.1.2', 'par Cloudflare (alwaysdata) : vraie adresse');
        eq($voir('10.0.0.1', ['CF-Connecting-IP' => '41.85.1.2', 'X-Forwarded-For' => '9.9.9.9, 41.85.1.2, 104.16.1.1'], false)->ip(), '41.85.1.2', 'par Cloudflare puis un relais d\'hébergeur : vraie adresse');
        eq($voir('104.16.1.1', ['CF-Connecting-IP' => '2a02:1::5'], true)->ip(), '2a02:1::5', 'adresse IPv6 acceptée');
        $r = $voir('41.85.9.9', ['CF-Connecting-IP' => '1.1.1.1', 'CF-IPCountry' => 'FR', 'X-Forwarded-For' => '104.16.1.1'], true);
        eq([$r->ip(), $r->header('CF-Connecting-IP'), $r->header('CF-IPCountry')], ['41.85.9.9', null, null], 'en-têtes inventés hors de Cloudflare : ignorés');
        eq($voir('10.0.0.1', ['CF-Connecting-IP' => '1.1.1.1', 'X-Forwarded-For' => '104.16.1.1, 41.85.9.9'], false)->ip(), '41.85.9.9', 'fausse adresse Cloudflare en tête de liste : ignorée');
        foreach (['127.0.0.1', '10.1.2.3', '', 'abc'] as $v) {
            eq($voir('104.16.1.1', ['CF-Connecting-IP' => $v], true)->ip(), '104.16.1.1', "adresse impossible « $v » : jamais prise");
        }
        eq($voir('104.16.1.1', ['CF-Connecting-IP' => '41.85.1.2', 'CF-IPCountry' => 'BJ'], true)->header('CF-IPCountry'), 'BJ', 'pays donné par Cloudflare gardé');
        $r = $voir('104.16.1.1', ['CF-Connecting-IP' => '41.85.1.2', 'X-Forwarded-For' => '192.0.2.1, 41.85.1.2'], true);
        eq($r->attributes->get('relais'), ['recu' => '192.0.2.1, 41.85.1.2', 'remote' => '104.16.1.1'], 'essai quotidien : reçoit ce qui est réellement arrivé');
        ok(Relais::ignorer('192.0.2.1, 41.85.1.2', '104.16.1.1'), 'essai quotidien par Cloudflare : le réglage protecteur reste');
        ok(! Relais::ignorer('192.0.2.1, 41.85.1.2, 104.16.1.1', '10.0.0.1'), 'essai quotidien, relais d\'hébergeur : réglage inchangé');
        foreach (['app/Http/Controllers/ImageController.php', 'public/mini/.htaccess', 'public/uploads/.htaccess'] as $f) {
            ok(str_contains((string) file_get_contents(base_path($f)), 'max-age=2592000, s-maxage=7200'), 'photo supprimée : absente des copies de Cloudflare en 2 heures au plus (' . $f . ')');
        }
        $g = (new ReflectionMethod(app(Illuminate\Contracts\Http\Kernel::class), 'getGlobalMiddleware'))->invoke(app(Illuminate\Contracts\Http\Kernel::class));
        $a = array_search(C::class, $g, true);
        $b = array_search(TrustProxies::class, $g, true);
        ok($a !== false && $b !== false && $a < $b, 'traité avant tout le reste, y compris les limites et les adresses bloquées');
    } finally {
        $avaitDrapeau ? file_put_contents($drapeau, 'essai') : @unlink($drapeau);
        Request::setTrustedProxies($tp, $th);
        if ($srv === null) {
            unset($_SERVER['REMOTE_ADDR']);
        } else {
            $_SERVER['REMOTE_ADDR'] = $srv;
        }
    }
});
