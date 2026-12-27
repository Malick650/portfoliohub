<?php

/** Référencement et domaine principal (D-097). */
group('Référencement — pages, en-têtes, robots, domaine (D-097)', function () {
    $R = \App\Support\Seo\Referencement::class;
    $cache = \Illuminate\Support\Facades\Cache::get('ph.settings');
    \Illuminate\Support\Facades\Cache::put('ph.settings', (array) $cache, 600);   // la base en mémoire n'a pas de table de réglages
    $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
    $get = fn (string $u, array $s = []) => $kernel->handle(\Illuminate\Http\Request::create($u, 'GET', [], [], [], $s));
    $titres = $descs = [];
    foreach ($R::adresses() as [$c]) {
        if (! str_starts_with($c, 'portfolio/')) {
            $p = $R::page($c);
            ok($p !== null && mb_strlen($p['titre']) <= 75 && mb_strlen($p['desc']) >= 40 && mb_strlen($p['desc']) <= 175, "/$c : titre et description de bonne longueur");
            $titres[] = $p['titre'];
            $descs[] = $p['desc'];
        }
    }
    ok(count($titres) === count(array_unique($titres)) && count($descs) === count(array_unique($descs)), 'aucun titre ni aucune description en double');
    $h = $R::entete('<html><head><title>Vieux</title><meta name="description" content="x"></head><body></body></html>', 'creer-un-cv');
    ok(substr_count($h, '<title>') === 1 && substr_count($h, 'name="description"') === 1 && str_contains($h, 'rel="canonical"') && str_contains($h, 'og:image'), 'un seul titre, une seule description, adresse unique et image de partage');
    preg_match('#ld\+json">(.*?)</script>#s', $h, $m);
    ok(is_array(json_decode($m[1] ?? '', true)) && str_contains($m[1], 'FAQPage'), 'données structurées lisibles');
    foreach (['utilisateur/cv', 'admin/dashboard', 'cv/untel', 'verify-reset', 'accueil/demo/cv', 'portfolio-preview/x'] as $c) {
        ok(! $R::visible($c), "/$c : jamais dans un moteur");
    }
    ok(str_contains($R::robots(), 'Disallow: /utilisateur/') && str_contains($R::robots(), 'Sitemap: '), 'robots.txt : espace privé exclu, plan du site annoncé');
    ok(@simplexml_load_string($R::plan()) !== false, 'plan du site : XML valide');
    $r = $get('/exemple-cv/comptable');
    eq([$r->getStatusCode(), $r->headers->get('X-Robots-Tag'), (string) $r->headers->get('Location'), str_contains($r->getContent(), '<h1>Exemple de CV de comptable</h1>')], [200, null, '', true], 'page de métier affichée et ouverte aux moteurs');
    eq($get('/exemple-cv/inconnu')->getStatusCode(), 404, 'métier inconnu : page introuvable');

    $avant = \Illuminate\Support\Facades\Cache::get('ph.settings');
    \Illuminate\Support\Facades\Cache::put('ph.settings', ['domaine_principal' => 'exemple.test'] + (array) $avant, 60);
    try {
        $r = $get('http://ancien.alwaysdata.net/creer-un-cv?a=1', ['HTTPS' => 'on']);
        eq([$r->getStatusCode(), $r->headers->get('Location')], [301, 'https://exemple.test/creer-un-cv?a=1'], 'ancienne adresse : même page sur le nouveau domaine (301)');
        ok($get('https://exemple.test/creer-un-cv')->getStatusCode() === 200, 'nouveau domaine : pas de boucle');
        ok($get('https://ancien.alwaysdata.net/api/live/version')->getStatusCode() !== 301, 'appels techniques jamais déplacés');
        ok(str_contains($R::robots(), 'https://exemple.test/sitemap.xml'), 'plan du site sur le domaine principal');
    } finally {
        $avant === null ? \Illuminate\Support\Facades\Cache::forget('ph.settings') : \Illuminate\Support\Facades\Cache::put('ph.settings', $avant, 60);
    }
});
