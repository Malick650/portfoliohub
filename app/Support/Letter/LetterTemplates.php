<?php

namespace App\Support\Letter;

use Illuminate\Support\Facades\DB;
/**
 * Modèles de lettre et rendu HTML (aperçu, impression / PDF, miniatures).
 *
 * Un modèle = une clé + un nom + une couleur et une police par défaut + SA PAGE (resources/views/letter/templates/<clé>.php : feuille de style et balisage).
 * La coquille commune (police, feuille A4 ou Lettre, morceaux réutilisables, impression) est resources/views/letter/page.php.
 * Ajouter un modèle : une entrée dans TEMPLATES + un fichier dans letter/templates/.
 *
 * Le rendu ne touche jamais la base : il reçoit le contenu (déjà normalisé par LetterContent::normalize) et renvoie une page A4 complète.
 * Chaque valeur est échappée à l'affichage ; la couleur et la police viennent de listes blanches (jamais de CSS libre).
 */
final class LetterTemplates
{
    /**
     * Modèles. Chacun a SA PAGE : resources/views/letter/templates/<clé>.php (feuille de style + balisage complets).
     * Les clés `classique`, `moderne`, `elegant`, `minimal`, `bandeau` existaient déjà : les lettres enregistrées gardent leur modèle.
     *
     * @var array<string,array{name:string,hint:string,accent:string,font:string}>
     */
    public const TEMPLATES = [
        'chrono' => ['name' => 'Chrono', 'hint' => 'Bandeau gris, grand nom en couleur, photo ronde', 'accent' => '#173dff', 'font' => 'arial'],
        'professionnel' => ['name' => 'Professionnel', 'hint' => 'Bande de couleur pleine, photo ronde à gauche', 'accent' => '#173dff', 'font' => 'sans'],
        'elegant' => ['name' => 'Élégant', 'hint' => 'Empattements, bande verticale, encadré teinté', 'accent' => '#1f3a8a', 'font' => 'serif'],
        'circulaire' => ['name' => 'Circulaire', 'hint' => 'Colonne arrondie à gauche, photo ronde', 'accent' => '#173dff', 'font' => 'sans'],
        'moderne' => ['name' => 'Moderne', 'hint' => 'Barre de couleur à gauche, très grand nom', 'accent' => '#173dff', 'font' => 'sans'],
        'luxe' => ['name' => 'Luxe', 'hint' => 'En-tête centré, doubles filets, empattements', 'accent' => '#9a7b2f', 'font' => 'serif'],
        'classique' => ['name' => 'Classique', 'hint' => 'Sobre et lisible, filet de couleur', 'accent' => '#173dff', 'font' => 'sans'],
        'minimal' => ['name' => 'Minimal', 'hint' => "Beaucoup d'espace, très épuré", 'accent' => '#173dff', 'font' => 'sans'],
        'bandeau' => ['name' => 'Bandeau', 'hint' => 'En-tête plein format en couleur', 'accent' => '#0f2fcc', 'font' => 'humanist'],
        // Quatre modèles ajoutés le 20/12/2026 (mises en page inspirées de la gamme de cv.fr, dessin et code propres à PortfolioHub).
        'vertical' => ['name' => 'Vertical', 'hint' => 'Liseré de couleur, colonne teintée, coordonnées à gauche', 'accent' => '#9b2335', 'font' => 'arial'],
        'horizontal' => ['name' => 'Horizontal', 'hint' => 'Bandes de couleur en haut et en bas, fiche à gauche', 'accent' => '#12946b', 'font' => 'arial'],
        'informel' => ['name' => 'Informel', 'hint' => 'Colonne foncée, grand nom, fiche à libellés', 'accent' => '#2b4a7a', 'font' => 'arial'],
        'metro' => ['name' => 'Metro', 'hint' => 'Grand nom en capitales, filet épais, sans aplat', 'accent' => '#111318', 'font' => 'arial'],
    ];

    /** Modèle des nouvelles lettres. */
    public const DEFAULT_TEMPLATE = 'chrono';

    public const FONTS = [
        'sans' => ['name' => 'Moderne', 'stack' => "'Inter','Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif"],
        'serif' => ['name' => 'Classique (empattements)', 'stack' => "Georgia,'Times New Roman',Times,serif"],
        'humanist' => ['name' => 'Humaniste', 'stack' => "'Trebuchet MS','Segoe UI',Verdana,sans-serif"],
    ];

    /**
     * Polices proposées : les trois d'origine (lettres existantes, valeurs par défaut des modèles) puis celles des CV
     * (config/cv_studio.php « fonts » : même liste que l'éditeur de CV). `google` = famille à charger chez Google Fonts.
     *
     * @return array<string,array{name:string,stack:string,google:?string}>
     */
    public static function fonts(): array
    {
        $out = [];
        foreach (self::FONTS as $k => $f) {
            $out[$k] = $f + ['google' => null];
        }
        foreach (\App\Support\Cv\CvStudioConfig::fonts() as $k => $f) {
            if (! isset($out[$k]) && preg_match('/^[a-z0-9\-]{2,20}$/', (string) $k) === 1) {
                $out[$k] = ['name' => (string) $f['label'], 'stack' => (string) $f['stack'], 'google' => $f['google'] ?? null];
            }
        }

        return $out;
    }

    public const ACCENTS =['#173dff', '#0f766e', '#be185d', '#b45309', '#374151', '#1f3a8a', '#7c3aed', '#9a7b2f'];

    /** Hauteur de ligne (curseur « Hauteur de ligne »), marges de page, alignement du texte, format de page. */
    public const LH_MIN = 1.2;

    public const LH_MAX = 2.1;

    public const MARGINS = ['s' => 'S', 'm' => 'M', 'l' => 'L'];

    public const ALIGNS = ['left' => 'Aligné à gauche', 'justify' => 'Justifié'];

    public const PAGES = ['a4' => 'A4'];

    /**
     * Modèles affichés dans « Modèle » (+ celui de la lettre ouverte, s'il n'en fait pas partie).
     * Avec un compte : seulement ceux de sa formule, comme pour les CV.
     *
     * @return array<string,array>
     */
    public static function offered(?string $current = null, ?\App\Models\User $user = null): array
    {
        $keys = $user ? self::accessibles($user) : self::actifs();
        if ($current !== null && isset(self::TEMPLATES[$current]) && ! in_array($current, $keys, true)) {
            $keys[] = $current;
        }

        return array_intersect_key(self::tous(), array_flip($keys));
    }

    /** Réglages de l'administrateur (nom, description, formule), par modèle. @return array<string,array> */
    private static function reglages(): array
    {
        try {
            $v = json_decode((string) DB::table('settings')->where('setting_key', 'lettre_templates_reglages')->value('setting_value'), true);
        } catch (\Throwable) {
            $v = null;
        }

        return is_array($v) ? array_intersect_key($v, self::TEMPLATES) : [];
    }

    /** Tous les modèles, avec les réglages de l'administrateur ; `plan` : formule demandée (null = gratuit). @return array<string,array> */
    public static function tous(): array
    {
        $r = self::reglages();
        $prix = [];
        if (array_filter(array_column($r, 'plan'))) {
            try {
                $prix = DB::table('abonnements')->get(['id', 'nom', 'prix', 'devise'])->keyBy('id')->all();
            } catch (\Throwable) {
                $prix = [];
            }
        }
        $sortie = [];
        foreach (self::TEMPLATES as $k => $t) {
            $x = is_array($r[$k] ?? null) ? $r[$k] : [];
            $p = $prix[(int) ($x['plan'] ?? 0)] ?? null;   // formule supprimée : le modèle redevient gratuit
            $sortie[$k] = ['name' => (string) ($x['name'] ?? '') ?: $t['name'], 'hint' => (string) ($x['hint'] ?? '') ?: $t['hint'],
                'plan' => $p ? (int) $p->id : null, 'plan_nom' => $p ? (string) $p->nom : '', 'plan_prix' => $p ? (float) $p->prix : 0.0, 'plan_devise' => $p ? (string) $p->devise : ''] + $t;
        }

        return $sortie;
    }

    /** Modèles actifs compris dans la formule du compte (même règle que les CV : prix du modèle ≤ prix de la formule). @return list<string> */
    public static function accessibles(\App\Models\User $user): array
    {
        $actifs = self::actifs();
        $tous = self::tous();
        if (! array_filter($actifs, fn ($k) => $tous[$k]['plan_prix'] > 0)) {
            return $actifs;
        }
        $prix = app(\App\Services\Billing\PlanService::class)->forUser($user)->price;

        return array_values(array_filter($actifs, fn ($k) => $tous[$k]['plan_prix'] <= $prix));
    }

    /** Modèles d'une formule supérieure, montrés avec un cadenas. @return array<string,array> */
    public static function superieurs(\App\Models\User $user, ?string $current = null): array
    {
        return array_intersect_key(self::tous(), array_flip(array_diff(self::actifs(), self::accessibles($user), [(string) $current])));
    }

    /** Modèles activés par l'administrateur (page Templates) ; sans réglage enregistré : tous les modèles. */
    public static function actifs(): array
    {
        try {
            $v = json_decode((string) DB::table('settings')->where('setting_key', 'lettre_templates_actifs')->value('setting_value'), true);
        } catch (\Throwable) {
            $v = null;
        }
        $v = is_array($v) ? array_values(array_intersect(array_keys(self::TEMPLATES), $v)) : [];

        return $v ?: array_keys(self::TEMPLATES);
    }

    /** Active ou désactive un modèle ; au moins un modèle gratuit reste actif. */
    public static function activer(string $cle, bool $actif): bool
    {
        $liste = array_values(array_diff(self::actifs(), [$cle]));
        if ($actif) {
            $liste[] = $cle;
        }
        if (! isset(self::TEMPLATES[$cle]) || ! self::gratuitParmi($liste, self::tous())) {
            return false;
        }
        DB::table('settings')->updateOrInsert(['setting_key' => 'lettre_templates_actifs'], ['setting_value' => json_encode($liste)]);

        return true;
    }

    /** Nom, description et formule d'un modèle (page Templates). */
    public static function regler(string $cle, string $nom, string $description, ?int $plan): bool
    {
        $nom = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($nom)) ?? ''), 0, 60);
        if (! isset(self::TEMPLATES[$cle]) || $nom === '' || ($plan && ! DB::table('abonnements')->where('id', $plan)->exists())) {
            return false;
        }
        $tous = self::tous();
        $tous[$cle]['plan_prix'] = $plan ? (float) DB::table('abonnements')->where('id', $plan)->value('prix') : 0.0;
        if (! self::gratuitParmi(self::actifs(), $tous)) {
            return false;
        }
        $r = self::reglages();
        $r[$cle] = ['name' => $nom, 'hint' => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($description)) ?? ''), 0, 160), 'plan' => $plan ?: null];
        DB::table('settings')->updateOrInsert(['setting_key' => 'lettre_templates_reglages'], ['setting_value' => json_encode($r, JSON_UNESCAPED_UNICODE)]);

        return true;
    }

    private static function gratuitParmi(array $cles, array $tous): bool
    {
        return (bool) array_filter($cles, fn ($k) => $tous[$k]['plan_prix'] <= 0);
    }

    /** Lettres enregistrées par modèle (même compte que les CV : documents existants). @return array<string,int> */
    public static function utilisations(): array
    {
        $n = [];
        try {
            foreach (DB::table('lettres')->selectRaw('template, COUNT(*) AS n')->groupBy('template')->pluck('n', 'template') as $k => $v) {
                $n[self::key($k)] = ($n[self::key($k)] ?? 0) + (int) $v;   // ancien nom de modèle : compté avec le modèle qui l'affiche
            }
        } catch (\Throwable) {
            return [];
        }

        return $n;
    }

    public static function defaut(?\App\Models\User $user = null): string
    {
        $a = $user ? self::accessibles($user) : self::actifs();

        return in_array(self::DEFAULT_TEMPLATE, $a, true) ? self::DEFAULT_TEMPLATE : ($a[0] ?? self::DEFAULT_TEMPLATE);
    }

    public static function key(mixed $k): string
    {
        return isset(self::TEMPLATES[(string) $k]) ? (string) $k : self::DEFAULT_TEMPLATE;
    }

    /**
     * Réglages de design valides pour le modèle (valeur inconnue → valeur par défaut) : couleur (#rrggbb), police, hauteur de ligne, marges, alignement, format.
     *
     * @return array{accent:string,font:string,lh:float,margin:string,align:string,page:string}
     */
    public static function design(mixed $in, string $template): array
    {
        $tpl = self::TEMPLATES[self::key($template)];
        $in = is_array($in) ? $in : [];
        $accent = strtolower((string) ($in['accent'] ?? ''));
        $font = (string) ($in['font'] ?? '');
        $lh = is_numeric($in['lh'] ?? null) ? (float) $in['lh'] : 1.5;
        $margin = (string) ($in['margin'] ?? 'm');
        $align = (string) ($in['align'] ?? '');
        $page = (string) ($in['page'] ?? '');

        return [
            'accent' => preg_match('/^#[0-9a-f]{6}$/', $accent) === 1 ? $accent : $tpl['accent'],
            'font' => isset(self::fonts()[$font]) ? $font : $tpl['font'],
            'lh' => round(min(self::LH_MAX, max(self::LH_MIN, $lh)) * 100) / 100,
            'margin' => isset(self::MARGINS[$margin]) ? $margin : 'm',
            'align' => isset(self::ALIGNS[$align]) ? $align : ($template === 'classique' || $template === 'elegant' ? 'justify' : 'left'),
            'page' => isset(self::PAGES[$page]) ? $page : 'a4',
            // Comme la barre du CV : taille de police (pt), espacement des paragraphes (mm), des blocs (coefficient), couleur du texte et du fond.
            'fs' => self::level($in['fs'] ?? null, \App\Support\Cv\CvStudioConfig::fontSizes()),
            'gp' => self::level($in['gp'] ?? null, \App\Support\Cv\CvStudioConfig::spacing()['paragraph']),
            'gs' => self::level($in['gs'] ?? null, \App\Support\Cv\CvStudioConfig::spacing()['section']),
            'bg' => is_string($in['bg'] ?? null) && \App\Support\Cv\CvBackgrounds::exists($in['bg']) ? $in['bg'] : '',
            'ink' => preg_match('/^#[0-9a-f]{6}$/', strtolower((string) ($in['ink'] ?? ''))) === 1 ? strtolower((string) $in['ink']) : '#1f2430',
            'paper' => preg_match('/^#[0-9a-f]{6}$/', strtolower((string) ($in['paper'] ?? ''))) === 1 ? strtolower((string) $in['paper']) : '#ffffff',
        ];
    }

    /** Niveau de la barre du CV (xs…xl ; s, m, l) : clé connue, sinon « m » (valeur d'origine). */
    private static function level(mixed $v, array $levels): string
    {
        return is_string($v) && isset($levels[$v]) ? $v : 'm';
    }

    /**
     * Lettre d'exemple (identité fictive) pour les vignettes du sélecteur de modèle : aucune donnée de l'utilisateur, aucune photo.
     *
     * @return array<string,mixed>
     */
    public static function sample(string $lang = 'fr'): array
    {
        $lang = LetterContent::lang($lang);
        $t = LetterContent::texts($lang);
        $c = LetterContent::defaults($lang);
        $c['sender'] = ['prenom' => 'Camille', 'nom' => 'Laurent', 'poste' => 'Chargée de projet', 'poste_titre' => '1', 'photo' => '', 'adresse' => '12 rue des Lilas', 'cp' => '75011', 'ville' => 'Paris', 'email' => 'camille.laurent@exemple.com', 'telephone' => '06 12 34 56 78'];
        $c['recipient'] = ['entreprise' => 'Atelier Horizon', 'nom' => 'Mme Martin', 'fonction' => '', 'adresse' => '8 avenue du Parc', 'cp' => '69002', 'ville' => 'Lyon'];
        $c['lieu'] = 'Paris';
        $c['date'] = '2026-01-15';
        $c['objet'] = $t['apply'] . 'chargée de projet';
        $c['body'] = "Votre annonce a retenu toute mon attention : elle correspond à mon parcours et à mes envies.\n\nPendant cinq ans, j'ai coordonné des équipes et mené à bien des projets variés, dans le respect des délais et des budgets.\n\nJe serais ravie de vous rencontrer pour vous présenter ma motivation.";
        $c['signature'] = ['mode' => 'texte', 'image' => '', 'text' => 'Camille Laurent', 'font' => 'dancing'];

        return $c;
    }

    /** Mélange une couleur #rrggbb avec du blanc (`$t` > 0 : 0.9 = très clair) ou du noir (`$t` < 0 : -0.35 = plus foncé). */
    public static function shade(string $hex, float $t): string
    {
        if (preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $hex, $m) !== 1) {
            return '#173dff';
        }
        $out = '#';
        for ($i = 1; $i <= 3; $i++) {
            $v = hexdec($m[$i]);
            $v = $t >= 0 ? $v + (255 - $v) * $t : $v * (1 + $t);
            $out .= str_pad(dechex((int) round(max(0, min(255, $v)))), 2, '0', STR_PAD_LEFT);
        }

        return $out;
    }

    /**
     * Page HTML complète d'une lettre.
     *
     * @param array $content  contenu normalisé (LetterContent::normalize)
     * @param array $opts     preview (bool : indications grisées pour les champs vides, jamais imprimées) · print (bool : lance l'impression à l'ouverture)
     *                        thumb (bool : vignette de la liste, sans repères grisés ni ajustement à l'écran) · filigrane (bool : formule non payée, D-069) · title (titre de l'onglet) · base (préfixe d'URL du site, pour les polices)
     */
    public static function render(array $content, string $template, mixed $design, string $lang, array $opts = []): string
    {
        $template = self::key($template);
        $lang = LetterContent::lang($lang);
        $c = LetterContent::normalize($content, $lang);
        $dz = self::design($design, $template);
        $preview = ! empty($opts['preview']) && empty($opts['thumb']);
        $print = ! empty($opts['print']);
        $thumb = ! empty($opts['thumb']);
        $filigrane = ! empty($opts['filigrane']);
        $title = LetterContent::line($opts['title'] ?? 'Lettre de motivation', 120);
        $base = rtrim((string) ($opts['base'] ?? (defined('BASE_PATH') ? BASE_PATH : '')), '/');
        $T = LetterContent::texts($lang);
        $fontStack = self::fonts()[$dz['font']]['stack'];
        $fontGoogle = self::fonts()[$dz['font']]['google'];
        $accent = $dz['accent'];
        $tint = self::shade($accent, 0.9);
        $dark = self::shade($accent, -0.35);
        $sigFont = LetterContent::SIGNATURE_FONTS[$c['signature']['font']];
        $dateText = LetterContent::formatDate($c['date'], $lang);

        ob_start();
        include resource_path('views/letter/page.php');

        return (string) ob_get_clean();
    }
}
