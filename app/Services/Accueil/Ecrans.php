<?php

namespace App\Services\Accueil;

use App\Support\Cv\CvDesign;
use App\Support\Cv\CvRender;
use App\Support\Cv\CvStudioConfig;
use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;
use App\Services\Portfolio\TemplateResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Écrans des démonstrations de la page d'accueil (D-058).
 *
 * Chaque démonstration est une page isolée (/accueil/demo/{écran}) montrée dans une iframe de la page d'accueil :
 *  - le balisage est celui du VRAI écran, relevé tel quel (resources/views/accueil/ecrans/*.html, sans lien ni script) ;
 *  - les styles sont les VRAIS : mêmes feuilles liées que l'écran, et les blocs <style> lus à chaque fois dans la vue de l'écran
 *    (une retouche de l'éditeur se retrouve donc dans la démonstration, sans rien recopier) ;
 *  - les aperçus sont les VRAIS rendus : modèle de CV en mode studio, lettre rendue par LetterTemplates, portfolio /template/{slug}/demo.
 * public/js/accueil-ecran.js joue ensuite la démonstration dans la page (curseur, saisie, panneaux).
 */
final class Ecrans
{
    public const LISTE = ['offres', 'cv', 'portfolio', 'lettre'];

    /** Durée du cache des rendus (secondes). */
    private const CACHE = 3600;

    /**
     * Définition d'un écran : feuilles liées, vues dont on reprend les <style>, classes de <body>, style de <html>.
     *
     * @return array{titre:string, css:list<string>, vues:list<string>, body:string, html:string}
     */
    public static function definition(string $ecran): array
    {
        return match ($ecran) {
            'cv' => [
                'titre' => 'Créateur de CV',
                'css' => ['ph-typography', 'ph-sidebar', 'cv-studio', 'ph-uniform', 'ph-buttons', 'cv-list', 'ph-theme'],
                'vues' => ['resources/views/user/cv-editor.php'],
                'body' => 'cv-page cv-editor-mode cvl-mode-cards',
                'html' => '--cv-grad: linear-gradient(135deg,#1a1f36,#2563eb); --cv-primary:#2563eb; --cv-pill-bg: rgba(37,99,235,.1)',
            ],
            'portfolio' => [
                'titre' => 'Créateur de portfolio',
                'css' => ['ph-typography', 'ph-sidebar', 'ph-buttons', 'cv-list', 'ph-theme'],
                'vues' => ['resources/views/user/portfolio-editor.php'],
                'body' => 'pf-editor-mode pfs-split',
                'html' => '',
            ],
            'lettre' => [
                'titre' => 'Lettre de motivation',
                'css' => ['ph-typography', 'ph-buttons', 'ph-toast', 'cv-list', 'letter-editor', 'signature-pad', 'letter-toolbar', 'ph-uniform', 'ph-theme'],
                'vues' => ['resources/views/user/lettre-editor.php', 'resources/views/user/partials/letter-editor.php'],
                'body' => 'cv-page lt-editor-page',
                'html' => '',
            ],
            default => [
                'titre' => "Offres d'emploi",
                'css' => ['ph-typography', 'ph-sidebar', 'ph-theme'],
                'vues' => ['app/Legacy/user_offres_emploi.php'],
                'body' => '',
                'html' => '',
            ],
        };
    }

    /** Films de l'écran, téléphone (D-117) et ordinateur (D-118) : attributs du cadre. Film absent : l'écran vivant reste montré. */
    public static function film(string $ecran): string
    {
        $h = '';
        foreach (['' => '', '-ordi' => '-ordi'] as $suffixe => $attribut) {
            $f = self::adresseFilm($ecran . $suffixe);
            $h .= $f === null ? '' : " data-film$attribut=\"$f[0]\" data-affiche$attribut=\"$f[1]\"";
        }

        return $h;
    }

    /** [film, première image] de public/img/demos, avec leur date ; null si l'un des deux manque. */
    public static function adresseFilm(string $nom): ?array
    {
        $f = "img/demos/$nom";
        if (! is_file(public_path("$f.mp4")) || ! is_file(public_path("$f.webp"))) { return null; }
        $u = static fn (string $x): string => (defined('BASE_PATH') ? BASE_PATH : '') . "/$f.$x?v=" . (int) @filemtime(public_path("$f.$x"));

        return [$u('mp4'), $u('webp')];
    }

    /** Balisage relevé du vrai écran. */
    public static function balisage(string $ecran): string
    {
        $f = resource_path('views/accueil/ecrans/' . $ecran . '.html');
        return is_file($f) ? str_replace(['{{HOTE}}', '{{NOM}}'], [request()->getSchemeAndHttpHost() . BASE_PATH, e(\App\Models\Setting::platformName())], (string) file_get_contents($f)) : '';
    }

    /**
     * Blocs <style> des vues de l'écran, sans ceux qui contiennent du PHP (valeurs calculées pour un utilisateur),
     * et styles que leurs scripts ajoutent à la page (createElement('style') … textContent = `…`), sans interpolation.
     *
     * @param  list<string>  $vues  chemins relatifs à la racine du projet
     */
    public static function styles(array $vues): string
    {
        $css = '';
        foreach ($vues as $v) {
            $f = base_path($v);
            if (! is_file($f)) { continue; }
            $source = (string) file_get_contents($f);
            preg_match_all('~<style[^>]*>(.*?)</style>~s', $source, $m);
            foreach ($m[1] as $bloc) {
                if (! str_contains($bloc, '<?')) { $css .= $bloc . "\n"; }
            }
            preg_match_all("~createElement\\('style'\\)[^`]{0,200}textContent\\s*=\\s*`([^`]*)`~s", $source, $m);
            foreach ($m[1] as $bloc) {
                if (! str_contains($bloc, '${') && ! str_contains($bloc, '<?')) { $css .= $bloc . "\n"; }
            }
        }
        return str_ireplace('</style', '<\/style', $css);
    }

    /* ─────────────────────────── CV ─────────────────────────── */

    /** Valeurs tapées dans la démonstration (identifiant du champ du vrai formulaire => valeur affichée par le modèle). */
    public const CV_TAPE = [
        'inp-prenom' => 'Jean', 'inp-nom' => 'Dupont', 'inp-titre' => 'Développeur Web Full Stack',
        'inp-localisation' => 'Cotonou, Bénin', 'inp-email' => 'jean.dupont@email.com', 'inp-telephone' => '+229 97 00 00 00',
    ];

    /** Champs remplis d'avance (comme après l'import d'un ancien CV) ; les champs facultatifs (date de naissance…) restent repliés, comme dans le vrai formulaire. */
    public const CV_PREREMPLI = [
        'inp-whatsapp' => '+229 61 00 00 00', 'inp-linkedin' => 'linkedin.com/in/jeandupont',
        'inp-github' => 'github.com/jeandupont', 'inp-portfolio-url' => 'jeandupont.dev',
        'inp-profil' => "Développeur passionné avec 5 ans d'expérience dans la création d'applications web modernes. Spécialisé en PHP, JavaScript et frameworks modernes.",
        'inp-objectif' => 'Intégrer une équipe dynamique pour contribuer à des projets innovants.',
    ];

    /**
     * CV fictif (mêmes données que l'aperçu public des modèles). Chaque valeur tapée n'apparaît qu'à un endroit du CV,
     * pour que la démonstration puisse la réécrire lettre par lettre sans toucher au reste.
     *
     * @return array<string,mixed>
     */
    public static function cvFictif(int $templateId): array
    {
        $t = self::CV_TAPE;
        $p = self::CV_PREREMPLI;

        return [
            'id' => 0, 'user_id' => 0, 'template_id' => $templateId, 'slug' => 'demo', 'est_publie' => 1,
            'prenom' => $t['inp-prenom'], 'nom' => $t['inp-nom'], 'titre_poste' => $t['inp-titre'],
            'email' => $t['inp-email'], 'telephone' => $t['inp-telephone'], 'whatsapp' => $p['inp-whatsapp'], 'localisation' => $t['inp-localisation'],
            'linkedin' => $p['inp-linkedin'], 'github' => $p['inp-github'], 'portfolio_url' => $p['inp-portfolio-url'], 'site_web' => $p['inp-portfolio-url'],
            'profil_resume' => $p['inp-profil'], 'objectif_professionnel' => $p['inp-objectif'],
            'photo_path' => 'uploads/demo/cv_demo_photo.svg',
            'competences' => [
                ['nom' => 'PHP / Laravel', 'niveau' => '5'], ['nom' => 'JavaScript / Vue.js', 'niveau' => '4'], ['nom' => 'MySQL / PostgreSQL', 'niveau' => '4'],
                ['nom' => 'HTML / CSS', 'niveau' => '5'], ['nom' => 'Git / DevOps', 'niveau' => '3'],
            ],
            'langues' => [['langue' => 'Français', 'niveau' => 'natif'], ['langue' => 'Anglais', 'niveau' => 'avance'], ['langue' => 'Espagnol', 'niveau' => 'intermediaire']],
            'formations' => [
                ['diplome' => 'Master Informatique', 'etablissement' => "Université d'Abomey-Calavi", 'ville' => 'Abomey-Calavi', 'pays' => 'Bénin', 'annee_debut' => '2017', 'annee_fin' => '2019', 'description' => 'Spécialisation en génie logiciel et architecture des systèmes.'],
                ['diplome' => 'Licence Sciences Informatiques', 'etablissement' => 'UAC', 'ville' => 'Abomey-Calavi', 'pays' => 'Bénin', 'annee_debut' => '2014', 'annee_fin' => '2017', 'description' => ''],
            ],
            'experiences' => [
                ['poste' => 'Lead Developer', 'entreprise' => 'TechStart Africa', 'ville' => 'Lomé', 'pays' => 'Togo', 'date_debut' => '2021', 'date_fin' => '', 'en_cours' => true, 'description' => "Conception et développement d'une plateforme SaaS de gestion pour les PME."],
                ['poste' => 'Développeur Full Stack', 'entreprise' => 'Digital Agency', 'ville' => 'Porto-Novo', 'pays' => 'Bénin', 'date_debut' => '2019', 'date_fin' => '2021', 'en_cours' => false, 'description' => "Développement de sites web et d'applications pour des clients locaux."],
            ],
            'projets' => [['nom' => 'Photoshop', 'niveau' => '4'], ['nom' => 'Microsoft Excel', 'niveau' => '5'], ['nom' => 'AutoCAD', 'niveau' => '3']],
            'certifications' => [['nom' => 'AWS Solutions Architect', 'organisme' => 'Amazon Web Services', 'date' => 'Juin 2022', 'url' => '']],
            'centres_interet' => [['interet' => 'Open Source'], ['interet' => 'IA'], ['interet' => 'Musique'], ['interet' => 'Voyage']],
            'references_pro' => [['nom' => 'Mme Awa Koné', 'poste' => 'Directrice technique', 'entreprise' => 'TechStart Africa', 'telephone' => '+229 96 00 00 00', 'email' => 'awa.kone@techstart.africa']],
            'section_config' => null, 'design_config' => null,
        ];
    }

    /** @return list<array{id:int,slug:string,nom:string,cle:string,header:array<string,string>}> modèles de CV actifs, dans l'ordre du vrai panneau « Modèles » */
    public static function modelesCv(): array
    {
        return self::memo('accueil.ecrans.cv.v2', static function (): array {
            return DB::table('cv_templates')->where('is_active', 1)->orderBy('nom')->get(['id', 'slug', 'nom', 'file_path'])
                ->map(static function ($t): array {
                    $vue = (string) (TemplateResolver::cvView((string) $t->file_path, (string) $t->slug) ?? '');
                    $cle = $vue === '' ? '' : (string) substr(strrchr('.' . $vue, '.'), 1);   // « cv.templates.cvclassique » → « cvclassique »
                    return ['id' => (int) $t->id, 'slug' => (string) $t->slug, 'nom' => (string) $t->nom, 'cle' => $cle,
                        'header' => (array) (CvStudioConfig::template($cle)['header'] ?? [])];
                })->filter(static fn (array $m): bool => $m['cle'] !== '')->values()->all();
        });
    }

    /** Rendu « studio » d'un modèle de CV avec le CV fictif (le même rendu que l'aperçu de l'éditeur). */
    public static function apercuCv(string $slug): ?string
    {
        $m = null;
        foreach (self::modelesCv() as $x) { if ($x['slug'] === $slug) { $m = $x; break; } }
        if (! $m) { return null; }
        return self::memoTexte('accueil.ecrans.cv.apercu.v2.' . $slug, static function () use ($m): string {
            $t = DB::table('cv_templates')->where('id', $m['id'])->first(['file_path', 'slug']);
            $vue = $t ? TemplateResolver::cvView((string) $t->file_path, (string) $t->slug) : null;
            if (! $vue) { return ''; }
            CvRender::setStudio(true);
            try {
                return view($vue, ['cv' => self::cvFictif($m['id'])])->render();
            } finally {
                CvRender::setStudio(false);
            }
        });
    }

    /**
     * Styles de mise en forme d'un modèle (taille et gras de l'en-tête, police, couleur) : exactement ceux de l'éditeur (CvDesign).
     *
     * @return array{css:string, google:?string}
     */
    public static function styleCv(string $cle, mixed $reglages): array
    {
        $config = CvDesign::decode(is_array($reglages) ? $reglages : []);
        $google = isset($config['font']) ? (CvStudioConfig::fonts()[$config['font']]['google'] ?? null) : null;

        return ['css' => CvDesign::css($config, $cle), 'google' => $google ? '/css/polices.css?v=1' : null];
    }

    /* ─────────────────────────── Lettre ─────────────────────────── */

    /** Paragraphes proposés par l'assistant dans la démonstration. */
    public const LETTRE_CORPS = [
        "Comptable rigoureuse, je suis titulaire d'une licence en comptabilité et j'accompagne depuis trois ans une quarantaine de clients du Cabinet Alpha Conseil dans leur tenue comptable et leurs déclarations fiscales.",
        'Votre offre de Comptable a retenu toute mon attention : la gestion de la paie, le suivi de la trésorerie et la préparation des bilans correspondent exactement à mon expérience et à ce que je souhaite approfondir chez vous.',
        "Je serais heureuse de vous présenter de vive voix ce que je peux apporter à votre équipe. Je vous prie d'agréer, Madame, Monsieur, l'expression de mes salutations distinguées.",
    ];

    /** Champs remplis par « Sélectionner un CV » puis « Sélectionner une offre » (identifiant du vrai champ => valeur). */
    public const LETTRE_CV = [
        'lf-sender-prenom' => 'Aïcha', 'lf-sender-nom' => 'Dossou', 'lf-sender-poste' => 'Comptable', 'lf-sender-email' => 'aicha.dossou@email.com',
        'lf-sender-telephone' => '+229 96 12 34 56', 'lf-sender-adresse' => 'Rue 12.045, Akpakpa', 'lf-sender-ville' => 'Cotonou',
    ];
    public const LETTRE_OFFRE = [
        'lf-recipient-entreprise' => 'Cabinet Lumière Audit', 'lf-recipient-nom' => 'Mme Grâce Houngbo', 'lf-recipient-fonction' => 'Directrice administrative',
        'lf-recipient-adresse' => 'Boulevard de la Marina', 'lf-recipient-ville' => 'Porto-Novo', 'lf-objet' => 'Candidature au poste de Comptable',
    ];

    /**
     * Rendu de la lettre fictive (même rendu que l'aperçu de l'éditeur), à une étape de la démonstration :
     * 0 vide, 1 avec le CV choisi, 2 avec l'offre choisie, 3 avec le texte rédigé.
     */
    public static function apercuLettre(int $etape, string $accent, string $police): string
    {
        $etape = max(0, min(3, $etape));
        $design = LetterTemplates::design(['accent' => $accent, 'font' => $police], 'chrono');
        $cle = 'accueil.ecrans.lettre.v1.' . $etape . '.' . md5(json_encode($design));

        return self::memoTexte($cle, static function () use ($etape, $design): string {
            $s = self::LETTRE_CV;
            $r = self::LETTRE_OFFRE;
            $c = [];
            if ($etape >= 1) {
                $c['sender'] = ['prenom' => $s['lf-sender-prenom'], 'nom' => $s['lf-sender-nom'], 'poste' => $s['lf-sender-poste'], 'email' => $s['lf-sender-email'],
                    'telephone' => $s['lf-sender-telephone'], 'adresse' => $s['lf-sender-adresse'], 'ville' => $s['lf-sender-ville']];
                $c['lieu'] = 'Cotonou';
            }
            if ($etape >= 2) {
                $c['recipient'] = ['entreprise' => $r['lf-recipient-entreprise'], 'nom' => $r['lf-recipient-nom'], 'fonction' => $r['lf-recipient-fonction'],
                    'adresse' => $r['lf-recipient-adresse'], 'ville' => $r['lf-recipient-ville']];
                $c['objet'] = $r['lf-objet'];
            }
            if ($etape >= 3) { $c['body'] = implode("\n\n", self::LETTRE_CORPS); }

            return LetterTemplates::render(LetterContent::normalize($c, 'fr'), 'chrono', $design, 'fr', ['preview' => true]);
        });
    }

    /** Lettre d'exemple complète, dans n'importe quel modèle (page « Modèles », D-105). Adresses des images à partir de $base. */
    public static function lettreExemple(string $modele, string $base = ''): string
    {
        $t = LetterTemplates::TEMPLATES[$modele] ?? null;
        if ($t === null) { return ''; }
        $s = self::LETTRE_CV;
        $c = ['lieu' => 'Cotonou', 'objet' => self::LETTRE_OFFRE['lf-objet'], 'body' => implode("\n\n", self::LETTRE_CORPS), 'date' => date('Y-m-d'), 'sender' => [], 'recipient' => [],
            'signature' => ['mode' => 'texte', 'image' => '', 'text' => $s['lf-sender-prenom'] . ' ' . $s['lf-sender-nom'], 'font' => 'dancing']];
        foreach ($s as $k => $v) { if (str_starts_with($k, 'lf-sender-')) { $c['sender'][substr($k, 10)] = $v; } }
        foreach (self::LETTRE_OFFRE as $k => $v) { if (str_starts_with($k, 'lf-recipient-')) { $c['recipient'][substr($k, 13)] = $v; } }

        return LetterTemplates::render(LetterContent::normalize($c, 'fr'), $modele, ['accent' => $t['accent'], 'font' => $t['font']], 'fr', ['thumb' => true, 'base' => $base]);
    }

    /* ─────────────────────────── Portfolio ─────────────────────────── */

    /** Valeurs tapées (identifiant du vrai champ => valeur affichée par le modèle de démonstration). */
    public const PF_TAPE = [
        'inp-firstname' => 'Marie', 'inp-lastname' => 'Kouassi', 'inp-title' => 'Designer UI/UX & Développeuse Front-End', 'inp-location' => 'Cotonou, Bénin',
    ];

    /* ─────────────────────────── Données de la page ─────────────────────────── */

    /** Données données au script de la démonstration. */
    public static function donnees(string $ecran): array
    {
        $base = BASE_PATH;
        return match ($ecran) {
            'cv' => [
                'tape' => self::CV_TAPE, 'prerempli' => self::CV_PREREMPLI,
                'modeles' => array_map(static fn (array $m): array => $m + ['url' => $base . '/accueil/demo/cv/apercu/' . rawurlencode($m['slug'])], self::modelesCv()),
                'style' => $base . '/accueil/demo/cv/style/',
                'polices' => array_map(static fn (array $f, string $k): array => ['cle' => $k, 'nom' => (string) ($f['label'] ?? $k)], CvStudioConfig::fonts(), array_keys(CvStudioConfig::fonts())),
            ],
            'portfolio' => ['tape' => self::PF_TAPE, 'demo' => $base . '/template/'],
            'lettre' => ['cv' => self::LETTRE_CV, 'offre' => self::LETTRE_OFFRE, 'corps' => self::LETTRE_CORPS, 'apercu' => $base . '/accueil/demo/lettre/apercu'],
            default => Demonstrations::offres(),
        };
    }

    /** Mise en cache tolérante : sans cache ou sans table, on calcule (ou on se contente de rien). */
    private static function memo(string $cle, callable $calcul): array
    {
        try { return Cache::remember($cle, self::CACHE, $calcul); } catch (\Throwable $e) {
            try { return $calcul(); } catch (\Throwable $e2) { return []; }
        }
    }

    private static function memoTexte(string $cle, callable $calcul): string
    {
        try { return (string) Cache::remember($cle, self::CACHE, $calcul); } catch (\Throwable $e) {
            try { return (string) $calcul(); } catch (\Throwable $e2) { return ''; }
        }
    }
}
