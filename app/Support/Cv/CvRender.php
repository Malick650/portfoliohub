<?php

namespace App\Support\Cv;

/**
 * Aides au RENDU d'un CV par un modèle (resources/views/cv/templates/*.php).
 *
 * Les modèles les appellent via les fonctions globales de app/Support/Cv/helpers.php (cvSec, cvMark, cvHead,
 * cvPhoto, cvRich) — jamais directement, pour que les modèles restent lisibles.
 *
 * Mode « studio » : activé uniquement par l'aperçu en direct de l'éditeur. Il ajoute au HTML des repères
 * (data-cv-section) permettant de retrouver, au clic dans l'aperçu, la partie du formulaire correspondante.
 * Hors studio (page publique, impression, aperçu classique), le HTML produit est STRICTEMENT celui d'origine.
 */
final class CvRender
{
    /** Jeton remplaçant la photo non encore enregistrée ; le navigateur le remplace par l'image locale. */
    public const PHOTO_PLACEHOLDER = '__CV_PHOTO__';

    private static bool $studio = false;
    private static string $lang = 'fr';
    private static ?string $dateFormat = null;

    /**
     * À appeler en TOUT DÉBUT d'un modèle (avant la fabrication des sections) : mémorise la langue et le format de
     * date choisis pour ce CV, que cvT(), cvDate() et cvBirthDate() utilisent ensuite. Réinitialisé à chaque rendu.
     *
     * @param  array|object  $cv
     */
    public static function begin(array|object $cv): void
    {
        $stored = is_array($cv) ? ($cv['design_config'] ?? null) : ($cv->design_config ?? null);
        $design = CvDesign::decode($stored);
        self::$lang = CvDesign::language($design);
        self::$dateFormat = $design['date_format'] ?? null;
        CvSections::begin($cv);
        CvSectionRender::reset();
    }

    /** Types d'expérience proposés dans l'éditeur (« emploi » = valeur par défaut, rien n'est affiché). */
    public const EXPERIENCE_TYPES = ['stage' => 'Stage', 'alternance' => 'Alternance', 'freelance' => 'Freelance', 'benevolat' => 'Bénévolat'];

    /**
     * Ajoute le type au poste (« Développeur web · Stage ») : tous les modèles l'affichent sans être modifiés.
     * Accepte la liste en JSON (comme en base) ou en tableau, et la rend sous la même forme.
     */
    public static function typedExperiences(mixed $experiences): mixed
    {
        $json = is_string($experiences);
        $list = $json ? json_decode($experiences, true) : $experiences;
        if (! is_array($list)) {
            return $experiences;
        }
        foreach ($list as $i => $e) {
            $label = is_array($e) ? (self::EXPERIENCE_TYPES[(string) ($e['type'] ?? '')] ?? null) : null;
            if ($label === null || ! empty($e['_typed'])) {
                continue;
            }
            $label = CvLabels::translate($label, self::$lang);
            $poste = trim((string) ($e['poste'] ?? ''));
            $list[$i]['poste'] = $poste !== '' ? $poste . ' · ' . $label : $label;
            $list[$i]['_typed'] = true;
        }

        return $json ? (json_encode($list, CvContent::JSON_FLAGS) ?: $experiences) : $list;
    }

    public static function language(): string
    {
        return self::$lang;
    }

    public static function dateFormat(): ?string
    {
        return self::$dateFormat;
    }

    public static function setStudio(bool $on): void
    {
        self::$studio = $on;
    }

    public static function isStudio(): bool
    {
        return self::$studio;
    }

    /**
     * Enveloppe le HTML d'une section : en mode studio, un conteneur « display:contents » portant la clé de section
     * (il n'ajoute aucune boîte, donc ne modifie pas la mise en page du modèle) ; sinon le HTML tel quel.
     */
    public static function section(string $key, string $html): string
    {
        $cfg = CvSections::config();
        $o = $cfg['opts'][$key] ?? [];
        if (! empty($o['hide']) && $key !== 'identite') {   // option « Masquer la section » : rien n'est affiché (les données restent dans le formulaire)
            return '';
        }
        $html = CvSectionRender::restyle($key, $html);      // inchangé tant qu'aucun style/option n'est choisi
        if (trim($html) !== '') {
            if (! empty($o['keep'])) {                        // option « Garder la section sur une seule page »
                $html = '<div class="cvx-keep" style="break-inside:avoid;page-break-inside:avoid">' . $html . '</div>';
            }
            if (in_array($key, $cfg['page_before'] ?? [], true)) {   // option « Saut de page avant la section »
                $html = '<div class="cvx-break" aria-hidden="true"></div>' . $html;
            }
        }
        $to = CvSections::movedTo($key);
        $moved = $to !== null && trim($html) !== '';          // option « Section dans la barre latérale » / « Emplacement » : cv-section-move.js la déplace
        $mv = $moved ? ' data-cvmv="' . htmlspecialchars($key, ENT_QUOTES) . '"' : '';
        if (! self::$studio || trim($html) === '') {
            return $moved ? '<div' . $mv . ' style="display:contents">' . $html . '</div>' : $html;
        }

        // En mode studio, c'est le conteneur repéré (data-cv-section) qui se déplace : survol, clic et menu ⋮ de l'aperçu
        // continuent ainsi de désigner la section là où elle s'affiche.
        return '<div class="cv-sec" style="display:contents" data-cv-section="' . htmlspecialchars($key, ENT_QUOTES) . '"' . $mv . '>' . $html . '</div>';
    }

    /** Attribut de repère pour un élément fixe d'un modèle (ex. l'en-tête) ; vide hors mode studio. */
    public static function mark(string $key): string
    {
        return self::$studio ? ' data-cv-section="' . htmlspecialchars($key, ENT_QUOTES) . '"' : '';
    }

    /**
     * URL de la photo du CV. Les chemins enregistrés sont encodés ; le jeton de l'aperçu est laissé tel quel.
     *
     * @param  array|object  $cv
     */
    public static function photoUrl(array|object $cv): ?string
    {
        $path = is_array($cv) ? ($cv['photo_path'] ?? null) : ($cv->photo_path ?? null);
        if (empty($path)) {
            return null;
        }
        if ($path === self::PHOTO_PLACEHOLDER) {
            return $path;
        }
        $base = defined('BASE_PATH') ? rtrim((string) BASE_PATH, '/') : '';

        return $base . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim((string) $path, '/'))));
    }

    /**
     * Contenu à insérer juste avant </head> d'un modèle : réglages de design, style de base du texte enrichi et,
     * en mode studio, la feuille de style et le script de liaison avec l'éditeur.
     *
     * @param  array|object  $cv
     */
    public static function head(array|object $cv, ?string $templateKey = null): string
    {
        $html = CvDesign::head($cv, $templateKey) . CvRichText::styleBlock() . CvSectionRender::css();
        if (CvSections::hasMoves()) {
            $b = defined('BASE_PATH') ? rtrim((string) BASE_PATH, '/') : '';
            $html .= '<script src="' . $b . '/js/cv-section-move.js?v=' . (string) @filemtime(public_path('js/cv-section-move.js')) . '" defer></script>' . "\n";
        }
        if (self::$studio) {
            // INTÉGRÉS dans la page, pas en <link>/<script src> : l'aperçu est un iframe isolé (sandbox sans allow-same-origin),
            // d'origine « opaque » ; la règle CSP 'self' n'y reconnaît plus le site et bloquait la feuille et le script de liaison
            // (plus de survol, de menu ⋮ dans l'aperçu ni de section déplacée vers la barre latérale). Le CSS / JS en ligne reste autorisé.
            $read = static function (string $f): string {
                static $cache = [];

                return $cache[$f] ??= (string) @file_get_contents(public_path($f));
            };
            $html .= '<style id="cv-studio-preview-css">' . str_ireplace('</style', '<\/style', $read('css/cv-studio-preview.css')) . '</style>' . "\n"
                // lancé une fois le document lu (équivalent de l'ancien « defer ») : le script de liaison a besoin de <body>
                . '<script id="cv-studio-bridge-js">document.addEventListener(\'DOMContentLoaded\',function(){' . "\n"
                . str_ireplace('</script', '<\/script', $read('js/cv-studio/cv-fit.js') . $read('js/cv-studio/preview-bridge.js')) . "\n});</script>\n";
        }

        return $html;
    }
}
