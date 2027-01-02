<?php

declare(strict_types=1);

namespace App\Support\Seo;

use App\Models\Setting;
use App\Services\Seo\Guides;
use App\Services\Seo\Metiers;
use App\Services\Seo\PaysEmploi;
use App\Support\Ui\Plateforme;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Référencement du site (D-097) : un seul endroit décide quelles pages les moteurs lisent, et avec quels titre, description et adresse.
 * Le reste (espace personnel, administration, aperçus, CV partagés par lien) n'est jamais proposé aux moteurs.
 */
final class Referencement
{
    /** Date de la dernière réécriture des guides et des exemples : à changer seulement quand leur texte change vraiment. */
    public const MAJ = '2026-12-27';

    /** « JobEspace » s'écrit aussi en deux mots : évite que les moteurs le prennent pour une faute. @return list<string> */
    private static function autresNoms(string $n): array
    {
        return array_values(array_unique(array_filter([trim((string) preg_replace('/(?<=[a-z])(?=[A-Z])/', ' ', $n)), self::domaine()], fn ($x) => $x !== '' && $x !== $n)));
    }

    /** Page située juste au-dessus, pour le fil d'Ariane. @return array{0:string,1:string}|null */
    public static function parent(string $chemin, ?array $guide): ?array
    {
        if ($guide === null) {
            return str_starts_with($chemin, 'exemple-cv/') ? ['Modèles de CV', '/modeles-de-cv'] : null;
        }
        $p = ['cv' => ['creer-un-cv', 'Créer un CV'], 'lettre' => ['lettre-de-motivation', 'Lettre de motivation'], 'portfolio' => ['creer-un-portfolio', 'Créer un portfolio'], 'pays' => ['offres-d-emploi', 'Offres d’emploi']][$guide['groupe'] ?? ''] ?? null;

        return $p === null || $p[0] === $chemin ? null : [$p[1], '/' . $p[0]];
    }

    /** Domaine choisi dans Administration › Paramètres, sans https:// ; vide : l'adresse visitée. */
    public static function domaine(): string
    {
        return (string) rescue(fn () => trim((string) Setting::value('domaine_principal', '')), '', false);
    }

    public static function base(): string
    {
        $d = self::domaine();

        return $d !== '' ? 'https://' . $d : rtrim(request()->getSchemeAndHttpHost(), '/');
    }

    /**
     * Adresse à écrire dans un e-mail, un reçu ou une notification, y compris depuis une tâche planifiée qui ne connaît pas l'adresse du site :
     * domaine principal, sinon l'adresse par laquelle un administrateur a ouvert le site en https (jamais celle qu'un inconnu met dans sa requête).
     */
    public static function adresse(string $chemin = ''): string
    {
        $retenue = (string) rescue(fn () => Setting::value('adresse_site', ''), '', false);
        $config = rtrim((string) config('app.url'), '/');
        $b = self::domaine() !== '' ? self::base() : ($retenue !== '' ? $retenue : ($config !== '' && parse_url($config, PHP_URL_HOST) !== 'localhost' ? $config : rtrim(url('/'), '/')));

        return $b . ($chemin !== '' ? '/' . ltrim($chemin, '/') : '');
    }

    public static function retenirAdresse(\Illuminate\Http\Request $r): void
    {
        $h = strtolower($r->getHost());
        if ($r->isSecure() && str_contains($h, '.') && ! filter_var($h, FILTER_VALIDATE_IP) && Setting::value('adresse_site', '') !== 'https://' . $h) {
            Setting::put('adresse_site', 'https://' . $h);
        }
    }

    /** Titre et description des pages du site. null : page inconnue ici (portfolio, erreur, espace privé). @return array{titre:string,desc:string}|null */
    public static function page(string $chemin): ?array
    {
        $n = Setting::platformName();
        $fixes = [
            '' => ["$n : créer un CV, une lettre, un portfolio, un site", "$n : créez en ligne votre CV, votre lettre de motivation, votre portfolio ou votre site personnel, et trouvez des offres d’emploi. Sans inscription pour commencer."],
            'modeles' => ["Modèles de CV, lettres et portfolios – $n", "Tous les modèles de CV, de lettre de motivation et de portfolio, montrés en grand. Choisissez-en un, remplissez-le en ligne et téléchargez votre PDF."],
            'portfolios' => ["Exemples de portfolios en ligne publiés par nos membres – $n", "Des portfolios réels publiés par les membres de $n : parcours, projets, compétences. Cherchez par métier, par nom ou par ville, sans créer de compte."],
            'guide' => ["Guide d’utilisation illustré – $n", "Comment utiliser $n, écran par écran : faire son CV, écrire une lettre, créer un portfolio, chercher une offre, payer. Chaque bouton est encerclé et expliqué."],
            'guides' => ["Guides et exemples : CV, lettre, portfolio, emploi – $n", "Tous nos guides : créer un CV, écrire une lettre de motivation, faire un portfolio ou un site personnel, trouver une offre d’emploi, avec des exemples par métier."],
            'login' => ["Connexion – $n", "Connectez-vous à $n pour retrouver vos CV, vos lettres, votre portfolio et vos offres d’emploi enregistrées."],
            'register' => ["Créer un compte – $n", "Ouvrez votre compte $n en une minute : CV, lettre de motivation, portfolio en ligne et alertes d’emploi réunis au même endroit."],
            'forgot-password' => ["Mot de passe oublié – $n", "Recevez un code par e-mail et choisissez un nouveau mot de passe pour votre compte $n."],
            'publier-une-offre' => ["Publier une offre d’emploi – $n", "Recruteurs : publiez votre offre d’emploi ou de stage sans créer de compte. Elle est vérifiée puis proposée aux candidats dont le profil correspond."],
            'cgu' => ["Conditions d’utilisation – $n", "Les règles d’utilisation de $n, vos droits et l’alerte aux arnaques au recrutement."],
            'confidentialite' => ["Politique de confidentialité – $n", "Les données que $n collecte, pourquoi, et comment les corriger ou les supprimer."],
            'mentions-legales' => ["Mentions légales – $n", "Éditeur, hébergement et contact de $n."],
        ];
        if (isset($fixes[$chemin])) {
            return ['titre' => $fixes[$chemin][0], 'desc' => $fixes[$chemin][1]];
        }
        if ($g = Guides::un($chemin)) {
            return ['titre' => $g['seo'] . (empty($g['sansMarque']) ? " – $n" : ''), 'desc' => $g['desc']];
        }
        if (preg_match('#^exemple-cv/([a-z-]+)$#', $chemin, $m) && ($e = Metiers::tous()[$m[1]] ?? null)) {
            return ['titre' => self::titreMetier($e) . " – $n", 'desc' => 'Exemple de CV ' . $e['ce'] . ' complet et gratuit, à télécharger en Word : accroche, expériences, phrases qui convainquent, erreurs à éviter et lettre.'];
        }

        if ($o = self::offre($chemin)) {
            return \App\Services\Seo\OffrePublique::entete($o, $n);
        }

        return null;
    }

    /** Offre ouverte au public pour ce chemin, ou null. */
    private static function offre(string $chemin): ?object
    {
        return preg_match('#^offre/(\d{1,9})-[a-z0-9-]*$#', $chemin, $m) === 1 ? rescue(fn () => \App\Services\Seo\OffrePublique::trouver((int) $m[1]), null, false) : null;
    }

    public static function titreMetier(array $e): string
    {
        return 'Exemple de CV ' . $e['ce'] . ', modèle Word';
    }

    /** Pages réécrites depuis la date commune : date de leur dernière vraie modification (jamais une date « rafraîchie »). */
    private const MAJ_PAGES = ['modele-cv-word' => '2026-12-28', 'a-propos' => '2026-12-28', 'creer-un-cv' => '2026-12-28', 'modeles-de-cv' => '2026-12-28', 'lettre-de-motivation' => '2026-12-28',
        'creer-un-portfolio' => '2026-12-28', 'creer-un-site-web' => '2026-12-28', 'offres-d-emploi' => '2026-12-28'];

    public static function maj(string $chemin): string
    {
        return self::MAJ_PAGES[$chemin] ?? (str_starts_with($chemin, 'exemple-cv/') || str_starts_with($chemin, 'offres-d-emploi/') ? '2026-12-28' : self::MAJ);
    }

    /** La page peut-elle paraître dans un moteur de recherche ? */
    public static function visible(string $chemin): bool
    {
        return self::page($chemin) !== null || preg_match('#^portfolio/[A-Za-z0-9_-]+$#', $chemin) === 1;
    }

    /** Complète l'en-tête d'une page publique : titre, description, adresse unique, aperçu de partage, données structurées. */
    public static function entete(string $html, string $chemin): string
    {
        $fin = stripos($html, '</head>');
        if ($fin === false) {
            return $html;
        }
        $tete = substr($html, 0, $fin);
        $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $base = self::base();
        $url = $base . '/' . $chemin;
        if ($p = self::page($chemin)) {
            $tete = (string) preg_replace('#<title>.*?</title>#is', '', $tete);
            $tete = (string) preg_replace('#<meta\s+name="(?:description|robots)"[^>]*>#i', '', $tete);
            $plus = '<title>' . $e($p['titre']) . '</title><meta name="description" content="' . $e($p['desc']) . '">';
        } else {
            $p = ['titre' => trim(html_entity_decode(strip_tags(preg_match('#<title>(.*?)</title>#is', $tete, $m) ? $m[1] : ''))), 'desc' => ''];
            $plus = '';
            if (preg_match('#<meta\s+name="description"\s+content="([^"]*)"#i', $tete, $m)) {
                $p['desc'] = html_entity_decode($m[1]);
            } else {
                $p['desc'] = $p['titre'] . ' : parcours, projets, compétences et contact.';
                $plus = '<meta name="description" content="' . $e($p['desc']) . '">';
            }
        }
        $plus .= '<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">';
        if (stripos($tete, 'rel="canonical"') === false) {
            $plus .= '<link rel="canonical" href="' . $e($url) . '">';
        }
        if (stripos($tete, 'property="og:title"') === false) {
            $plus .= '<meta property="og:type" content="website"><meta property="og:locale" content="fr_FR"><meta property="og:site_name" content="' . $e(Setting::platformName()) . '">'
                . '<meta property="og:title" content="' . $e($p['titre']) . '"><meta property="og:description" content="' . $e($p['desc']) . '"><meta property="og:url" content="' . $e($url) . '">'
                . (stripos($tete, 'property="og:image"') === false ? '<meta property="og:image" content="' . $e($base . \App\Services\Marque::url('partage.jpg')) . '"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">' : '')
                . '<meta name="twitter:card" content="summary_large_image">';
        }
        foreach (['google' => 'google-site-verification', 'bing' => 'msvalidate.01'] as $cle => $nom) {
            if ($chemin === '' && ($v = (string) Setting::value('verification_' . $cle, '')) !== '') {
                $plus .= '<meta name="' . $nom . '" content="' . $e($v) . '">';
            }
        }
        if ($d = self::donnees($chemin, $p, $base, $url)) {
            $plus .= '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $d], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) . '</script>';
        }

        return $tete . $plus . substr($html, $fin);
    }

    /** Données structurées : seulement ce qui est visible sur la page, jamais une note ou un avis inventé. @return list<array<string,mixed>> */
    private static function donnees(string $chemin, array $p, string $base, string $url): array
    {
        $n = Setting::platformName();
        if ($chemin === '') {
            $liens = array_values(array_filter(array_map(fn ($r) => is_array($r) ? (string) ($r['url'] ?? $r[1] ?? '') : '', (array) rescue(fn () => Plateforme::reseaux(), [], false)), fn ($u) => str_starts_with($u, 'http')));

            return [
                array_filter(['@type' => 'Organization', '@id' => "$base/#organisation", 'name' => $n, 'alternateName' => self::autresNoms($n), 'description' => $p['desc'], 'knowsAbout' => ['CV', 'Lettre de motivation', 'Portfolio', 'Site personnel', 'Offres d’emploi'], 'founder' => \App\Services\Seo\Auteur::donnees($base), 'url' => "$base/", 'logo' => $base . \App\Services\Marque::url('icone-512.png'), 'email' => rescue(fn () => Plateforme::email(), null, false), 'sameAs' => $liens]),
                ['@type' => 'WebSite', '@id' => "$base/#site", 'name' => $n, 'alternateName' => self::autresNoms($n), 'url' => "$base/", 'inLanguage' => 'fr', 'publisher' => ['@id' => "$base/#organisation"]],
                ['@type' => 'ItemList', 'name' => "Services de $n", 'itemListElement' => array_map(fn ($i, $c, $s) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $s[0], 'description' => $s[1], 'url' => "$base/$c"],
                    array_keys(array_values($s = \App\Services\Seo\GuidesMarque::services())), array_keys($s), array_values($s))],
                ['@type' => 'WebApplication', 'name' => $n, 'url' => "$base/", 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Android, iOS, Windows, macOS', 'description' => $p['desc'],
                    'featureList' => ['Création de CV', 'Lettre de motivation', 'Portfolio en ligne', "Recherche d'offres d'emploi", "Adaptation du CV à une offre"]],
            ];
        }
        if (preg_match('#^portfolio/([A-Za-z0-9_-]+)$#', $chemin, $m)) {
            // Seulement ce que la page montre déjà à tout le monde : ni téléphone ni e-mail ici.
            $x = rescue(fn () => DB::table('portfolios')->where('slug', $m[1])->where('est_publie', 1)->first(['prenom', 'nom']), null, false);
            $qui = trim(($x->prenom ?? '') . ' ' . ($x->nom ?? ''));

            return $qui === '' ? [] : [['@type' => 'ProfilePage', '@id' => $url, 'url' => $url, 'name' => $p['titre'], 'description' => $p['desc'], 'isPartOf' => ['@id' => "$base/#site", '@type' => 'WebSite', 'name' => $n, 'url' => "$base/"],
                'mainEntity' => ['@type' => 'Person', 'name' => $qui, 'url' => $url]]];
        }
        if ($o = self::offre($chemin)) {
            return [\App\Services\Seo\OffrePublique::donnees($o, $url, $n)];
        }
        $guide = Guides::un($chemin);
        $noms = ['modeles' => 'Modèles', 'portfolios' => 'Portfolios', 'publier-une-offre' => 'Publier une offre'];
        if (isset($noms[$chemin])) {
            $guide = ['menu' => $noms[$chemin], 'groupe' => 'marque'];
        }
        if ($chemin === 'guides') {
            $guide = ['menu' => 'Guides', 'groupe' => 'marque'];
        }
        if ($guide === null && ! str_starts_with($chemin, 'exemple-cv/')) {
            return [];
        }
        $fil = [['Accueil', "$base/"]];
        if ($parent = self::parent($chemin, $guide)) {
            $fil[] = [$parent[0], $base . $parent[1]];
        }
        $fil[] = [$guide['menu'] ?? $p['titre'], $url];
        $d = [
            ['@type' => 'WebPage', '@id' => $url, 'url' => $url, 'name' => $p['titre'], 'description' => $p['desc'], 'inLanguage' => 'fr', 'dateModified' => self::maj($chemin), 'author' => \App\Services\Seo\Auteur::donnees($base), 'isPartOf' => ['@id' => "$base/#site", '@type' => 'WebSite', 'name' => $n, 'url' => "$base/"], 'publisher' => ['@type' => 'Organization', '@id' => "$base/#organisation", 'name' => $n]],
            ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn ($i, $f) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $f[0], 'item' => $f[1]], array_keys($fil), $fil)],
        ];
        if (preg_match('#^exemple-cv/([a-z-]+)$#', $chemin, $m)) {
            $guide['faq'] = \App\Services\Seo\MetiersDetail::un($m[1])['faq'] ?? [];
        }
        if (! empty($guide['faq'])) {
            $d[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $guide['faq'])];
        }

        return $d;
    }

    /** @return list<array{0:string,1:?string}>  [chemin, date de modification] */
    public static function adresses(): array
    {
        $a = [['', null]];
        foreach (array_keys(Guides::tous()) as $g) {
            $a[] = [$g, self::maj($g)];
        }
        foreach (array_keys(Metiers::tous()) as $m) {
            $a[] = ["exemple-cv/$m", self::maj("exemple-cv/$m")];
        }
        foreach (PaysEmploi::cles() as $c) {
            if (PaysEmploi::annoncee($c)) {
                $a[] = ["offres-d-emploi/$c", date('Y-m-d')];   // les annonces changent chaque jour
            }
        }
        foreach (\App\Services\Seo\OffrePublique::liste() as $o) {
            $a[] = [$o['chemin'], $o['le']];
        }
        foreach (['modeles', 'portfolios', 'guide', 'guides', 'publier-une-offre', 'cgu', 'confidentialite', 'mentions-legales'] as $c) {
            $a[] = [$c, null];
        }
        $pf = rescue(fn () => Cache::remember('seo.portfolios.v2', 1800, fn () => DB::table('portfolios as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.est_publie', 1)->where(fn ($q) => $q->whereNull('p.desactive_admin')->orWhere('p.desactive_admin', 0))
            ->where(fn ($q) => $q->whereNull('u.is_blocked')->orWhere('u.is_blocked', 0))->where('p.slug', '<>', '')->whereRaw("LENGTH(COALESCE(p.bio, '')) >= 40")   // une page presque vide n'est pas proposée aux moteurs
            ->orderByDesc('p.updated_at')->limit(20000)->get(['p.slug', 'p.updated_at'])->map(fn ($x) => [$x->slug, substr((string) $x->updated_at, 0, 10)])->all()), [], false);   // base indisponible : les pages du site restent annoncées
        foreach ($pf as [$s, $date]) {
            if (preg_match('/^[A-Za-z0-9_-]+$/', $s)) {
                $a[] = ["portfolio/$s", $date ?: null];
            }
        }

        return $a;
    }

    public static function plan(): string
    {
        $base = self::base();
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (self::adresses() as [$c, $date]) {
            $x .= '<url><loc>' . htmlspecialchars("$base/$c", ENT_XML1) . '</loc>' . ($date ? "<lastmod>$date</lastmod>" : '') . "</url>\n";
        }

        return $x . '</urlset>';
    }

    public static function robots(): string
    {
        $interdits = "Allow: /\nDisallow: /utilisateur/\nDisallow: /admin/\nDisallow: /api/\nDisallow: /webhooks/\nDisallow: /interne/\nDisallow: /telecharger/\nDisallow: /accueil/demo/\nDisallow: /portfolio-preview/\n";
        // Assistants IA : nommés pour qu'il n'y ait aucun doute, avec les mêmes règles que les autres.
        $ia = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot', 'Applebot-Extended',
            'Meta-ExternalAgent', 'Amazonbot', 'DuckAssistBot', 'MistralAI-User', 'cohere-ai', 'YouBot', 'CCBot'];

        return "User-agent: *\n$interdits\n" . implode('', array_map(fn ($b) => "User-agent: $b\n", $ia)) . $interdits . "\nSitemap: " . self::base() . "/sitemap.xml\n";
    }

    /** Présentation du site pour les assistants IA (convention llms.txt). */
    public static function llms(): string
    {
        $b = self::base();
        $n = Setting::platformName();
        $t = "# $n\n\n> " . self::page('')['desc'] . "\n\n$n ($b) est un site en français, utilisable sur téléphone et ordinateur. Il n’a aucun lien avec Jobescape, un site d’apprentissage de l’IA. On peut commencer sans compte. Les candidats ne paient jamais pour postuler.\n\n## Outils\n\n";
        foreach (Guides::tous() as $c => $g) {
            $t .= "- [{$g['menu']}]($b/$c) : " . ($g['reponse'] ?? $g['desc']) . "\n";
        }
        $t .= "- [Tous les guides]($b/guides)\n";
        $t .= "- [Tous les modèles]($b/modeles) : " . self::page('modeles')['desc'] . "\n";
        $t .= "- [Portfolios publiés]($b/portfolios) : " . self::page('portfolios')['desc'] . "\n";
        $t .= "- [Publier une offre]($b/publier-une-offre) : " . self::page('publier-une-offre')['desc'] . "\n\n## Exemples de CV par métier\n\n";
        foreach (Metiers::tous() as $c => $m) {
            $t .= "- [" . self::titreMetier($m) . "]($b/exemple-cv/$c)\n";
        }

        $t .= "\n## Offres d’emploi par pays\n\n";
        foreach (PaysEmploi::cles() as $c) {
            if (PaysEmploi::annoncee($c)) {
                $t .= '- [' . PaysEmploi::guide($c)['titre'] . "]($b/offres-d-emploi/$c)\n";
            }
        }

        return $t . "\n## Questions fréquentes\n\n" . implode('', array_map(fn ($g) => implode('', array_map(fn ($q) => "**{$q[0]}** {$q[1]}\n\n", $g['faq'])), Guides::tous()));
    }
}
