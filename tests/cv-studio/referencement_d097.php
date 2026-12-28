<?php

/** Référencement et domaine principal (D-097). */
group('Référencement — pages, en-têtes, robots, domaine (D-097)', function () {
    \Illuminate\Support\Facades\Cache::forget('seo.offres.publiques');   // offres ouvertes sur le site local : hors de cette base isolée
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

    // Guides, pays, marque (D-116)
    $G = \App\Services\Seo\Guides::class;
    $P = \App\Services\Seo\PaysEmploi::class;
    $tous = $G::tous();
    eq(array_keys($tous) == array_values($G::CLES) || array_diff(array_keys($tous), $G::CLES) === [] && array_diff($G::CLES, array_keys($tous)) === [], true, 'chaque guide a son adresse ouverte, et inversement');
    $mauvais = array_keys(array_filter($tous, fn ($g) => empty($g['reponse']) || mb_strlen($g['reponse']) > 420 || empty($g['faq']) || empty($g['blocs']) || empty($g['groupe'])));
    eq($mauvais, [], 'chaque guide : réponse directe, questions, contenu et rubrique');
    $faux = [];
    foreach ($tous as $c => $g) {
        foreach ($g['blocs'] as $b) {
            if ($b[1] === 'tableau' && count(array_unique(array_map('count', $b[2]))) !== 1) { $faux[] = $c; }
        }
    }
    eq($faux, [], 'tableaux : même nombre de colonnes sur chaque ligne');
    $h = $get('/a-propos')->getContent();
    ok(str_contains($h, 'BreadcrumbList') && str_contains($h, '/creer-un-site-web') && str_contains($h, '/offres-d-emploi'), 'à propos : fil de navigation et liens vers les cinq services');
    $comptes = \Illuminate\Support\Facades\Cache::get('seo.offres.comptes');
    \Illuminate\Support\Facades\Cache::put('seo.offres.comptes', ['BJ' => 0, 'CI' => 40], 60);
    $r = $get('/offres-d-emploi/benin');
    eq([$r->getStatusCode(), str_contains((string) $r->headers->get('X-Robots-Tag'), 'noindex')], [200, true], 'pays sans annonce : page ouverte au visiteur, jamais proposée aux moteurs');
    ok(! str_contains($R::plan(), '/offres-d-emploi/benin'), 'pays sans annonce : absent du plan du site');
    ok(str_contains($R::plan(), '/offres-d-emploi/cote-d-ivoire') && $get('/offres-d-emploi/cote-d-ivoire')->headers->get('X-Robots-Tag') === null, 'pays avec des annonces : proposé aux moteurs');
    $comptes === null ? \Illuminate\Support\Facades\Cache::forget('seo.offres.comptes') : \Illuminate\Support\Facades\Cache::put('seo.offres.comptes', $comptes, 60);
    eq($get('/offres-d-emploi/inconnu')->getStatusCode(), 404, 'pays inconnu : page introuvable');
    eq([$get('/guides')->getStatusCode(), $get('/creation-site')->getStatusCode(), substr((string) $get('/creation-site')->headers->get('Location'), -18)], [200, 301, '/creer-un-site-web'], 'sommaire ouvert ; mots proches renvoyés vers la bonne page');
    $cle = $get('/indexnow.txt')->getContent();
    ok(preg_match('/^[0-9a-f]{32}$/', $cle) === 1 && ! str_contains((string) config('app.key'), $cle), 'IndexNow : clé publique, sans rapport visible avec la clé de l’application');
    eq(\App\Services\Seo\IndexNow::envoyer(), 0, 'IndexNow : rien ne part hors du site en ligne');
    ok(str_contains($R::entete('<html><head><title>x</title></head></html>', ''), '"ItemList"'), 'accueil : les cinq services décrits aux moteurs');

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
