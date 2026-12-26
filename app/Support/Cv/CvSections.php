<?php

namespace App\Support\Cv;

/**
 * Styles et options des sections d'un CV (menu ⋮ de l'éditeur : « Style de section » + « Options de mise en page »)
 * et sections ajoutables (Stages, Activités extra-professionnelles, Cours, Qualités, Réalisations, Signature,
 * Bas de page, Rubriques personnalisées).
 *
 * ┌ Principe ─────────────────────────────────────────────────────────────────────────────────────────────────┐
 * │ • Tout est stocké dans cv.section_config (JSON) à côté de « titles » et « order », sous les clés            │
 * │   « opts » (styles/options), « added » (sections ajoutées), « extras » (leurs données), « sig », « info »,   │
 * │   « page_before » (saut de page avant la section), « place » (emplacement exact).   │
 * │ • sanitize() est la SEULE porte d'entrée : liste blanche stricte, longueurs bornées, aucune balise,         │
 * │   images de signature vérifiées (PNG en data-URI, taille bornée). Rien d'autre n'atteint la base ni le HTML.  │
 * │ • Un CV sans écart garde section_config = NULL et s'affiche EXACTEMENT comme le modèle d'origine : le style  │
 * │   « Classique » (ou « Complet » pour les références) est le rendu propre du modèle, jamais réécrit.          │
 * │ • Un style différent remplace seulement le CORPS de la section (le titre du modèle est conservé) par un     │
 * │   rendu neutre, coloré par les jetons du modèle (--cv-accent…) : voir restyle().                              │
 * └──────────────────────────────────────────────────────────────────────────────────────────────────────────────┘
 */
final class CvSections
{
    /** Sections dont le corps est une liste de « compétences » (nom + niveau). */
    public const SKILL_KEYS = ['competences', 'competences_det', 'logiciels', 'langues', 'interets'];

    public const SKILL_STYLES = ['classic', 'five', 'ten', 'bar', 'list', 'text', 'slider', 'ring', 'tags'];
    public const PLAIN_STYLES = ['classic', 'list', 'text', 'tags'];
    public const ENTRY_STYLES = ['classic', 'date_first', 'timeline', 'cards'];
    public const SCHOOL_STYLES = ['classic', 'date_first', 'timeline', 'cards'];
    public const REF_STYLES = ['full', 'compact', 'quotes', 'vline'];

    /** Styles autorisés par section (la première valeur = rendu d'origine du modèle). */
    public static function styles(): array
    {
        return [
            'competences' => self::SKILL_STYLES, 'competences_det' => self::SKILL_STYLES, 'logiciels' => self::SKILL_STYLES,
            'langues' => self::SKILL_STYLES, 'interets' => self::PLAIN_STYLES,
            'experiences' => self::ENTRY_STYLES, 'activites' => self::ENTRY_STYLES, 'stages' => self::ENTRY_STYLES,
            'formations' => self::SCHOOL_STYLES, 'certifications' => self::SCHOOL_STYLES, 'cours' => self::SCHOOL_STYLES,
            'references' => self::REF_STYLES,
        ];
    }

    /**
     * Options (interrupteurs) autorisées par section.
     *   side  placer la section dans l'autre colonne          group / logos  regroupement et logos (expériences, formations…)
     *   hide  masquer la section dans le CV (les données restent dans le formulaire)
     *   keep  ne pas couper la section entre deux pages
     * « Informations personnelles » n'a aucune option : elle est toujours affichée en tête.
     */
    public static function options(): array
    {
        $side = ['side'];
        $opts = [
            'profil' => $side, 'experiences' => ['side', 'group', 'logos'], 'formations' => ['side', 'group', 'logos'],
            'certifications' => $side, 'competences' => $side, 'competences_det' => $side, 'logiciels' => $side,
            'langues' => $side, 'interets' => $side, 'references' => $side, 'activites' => ['side', 'group'],
            'stages' => ['side'], 'cours' => ['side'], 'qualites' => $side, 'realisations' => $side,
            'signature' => $side, 'pied' => $side, 'custom' => $side,
        ];

        return array_map(static fn (array $names): array => array_merge($names, self::COMMON_OPTIONS), $opts);
    }

    /** Interrupteurs communs à toutes les sections (sauf « Informations personnelles »). */
    public const COMMON_OPTIONS = ['hide', 'keep'];

    /** Sections que l'on peut AJOUTER (bouton « + » sous le formulaire) → type de données. */
    public const ADDABLE = [
        'cours' => 'entry', 'stages' => 'entry', 'activites' => 'entry', 'qualites' => 'quality',
        'realisations' => 'rich', 'signature' => 'signature', 'pied' => 'rich',
    ];

    public const SIG_SIZES = ['s' => 90, 'm' => 130, 'l' => 180];

    /** Alignement du contenu d'une section ajoutée (« left » = rendu d'origine, jamais stocké). */
    public const ALIGNS = ['left', 'center', 'right'];
    /** Sections qui proposent l'option « Alignement » : celles que l'utilisateur ajoute (bouton « + »). */
    public const ALIGNABLE = ['cours', 'stages', 'activites', 'qualites', 'realisations', 'signature', 'pied', 'custom'];
    public const INFO_NAME = ['title', 'info', 'both'];
    public const INFO_STYLES = ['icons', 'labels', 'text'];
    public const MAX_CUSTOM = 6;
    public const MAX_ENTRIES = 30;
    public const MAX_SIGNATURE_BYTES = 150000;

    /* ───────────────────────────────────────── nettoyage ───────────────────────────────────────── */

    /**
     * Nettoie la partie « styles / sections ajoutées » d'une configuration reçue. Ne lève jamais d'exception.
     *
     * @return array<string,mixed> uniquement des écarts valides (tableau vide = rien à stocker)
     */
    public static function sanitize(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $out = [];

        $styles = self::styles();
        $options = self::options();
        $opts = [];
        if (isset($raw['opts']) && is_array($raw['opts'])) {
            foreach ($raw['opts'] as $key => $o) {
                if (! is_string($key) || ! is_array($o) || ! self::knownKey($key, $raw)) {
                    continue;
                }
                $base = self::baseKey($key);
                $clean = [];
                $st = $o['style'] ?? null;
                if (is_string($st) && isset($styles[$base]) && in_array($st, $styles[$base], true) && $st !== $styles[$base][0]) {
                    $clean['style'] = $st;
                }
                foreach ($options[$base] ?? [] as $name) {
                    if ($name === 'side') {
                        if (array_key_exists('side', $o) && ($o['side'] === true || $o['side'] === false || $o['side'] === 1 || $o['side'] === 0)) {
                            $clean['side'] = (bool) $o['side'];      // faux explicite : « retirer de la barre latérale »
                        }
                    } elseif (! empty($o[$name])) {
                        $clean[$name] = true;
                    }
                }
                if ($base === 'signature' && isset($o['size']) && isset(self::SIG_SIZES[$o['size']]) && $o['size'] !== 'm') {
                    $clean['size'] = $o['size'];
                }
                if (in_array($base, self::ALIGNABLE, true) && isset($o['align']) && is_string($o['align']) && in_array($o['align'], self::ALIGNS, true) && $o['align'] !== 'left') {
                    $clean['align'] = $o['align'];
                }
                if ($clean) {
                    $opts[$key] = $clean;
                }
            }
        }
        if ($opts) {
            $out['opts'] = $opts;
        }

        $nameIn = $raw['name_in'] ?? null;
        if (is_string($nameIn) && in_array($nameIn, self::INFO_NAME, true) && $nameIn !== 'both') {
            $out['name_in'] = $nameIn;
        }
        $infoStyle = $raw['info_style'] ?? null;
        if (is_string($infoStyle) && in_array($infoStyle, self::INFO_STYLES, true) && $infoStyle !== 'icons') {
            $out['info_style'] = $infoStyle;
        }

        // Sections ajoutées : types connus + rubriques personnalisées « custom1 »… « customN ».
        $added = [];
        if (isset($raw['added']) && is_array($raw['added'])) {
            foreach ($raw['added'] as $k) {
                if (is_string($k) && self::isAddable($k) && ! in_array($k, $added, true)) {
                    $added[] = $k;
                }
            }
        }
        $extras = [];
        $src = isset($raw['extras']) && is_array($raw['extras']) ? $raw['extras'] : [];
        foreach ($added as $k) {
            $data = self::cleanExtra($k, $src[$k] ?? null);
            $extras[$k] = $data;
        }
        if ($added) {
            $out['added'] = $added;
            $out['extras'] = $extras;
        }

        // Saut de page AVANT la section (toutes les sections, sauf Informations personnelles) : [clés].
        if (isset($raw['page_before']) && is_array($raw['page_before'])) {
            $pb = [];
            foreach (array_slice($raw['page_before'], 0, 40) as $k) {
                if (is_string($k) && $k !== 'identite' && self::knownKey($k, $raw + ['added' => $added]) && ! in_array($k, $pb, true)) {
                    $pb[] = $k;
                }
            }
            if ($pb) {
                $out['page_before'] = $pb;
            }
        }

        // Emplacement exact : { clé de section : clé de la section APRÈS laquelle elle se place ('' = tout en haut de sa colonne) }.
        // La colonne est celle de l'option « side » ; une ancre qui n'est pas dans cette colonne = fin de colonne (voir cvSectionsOfColumn).
        if (isset($raw['place']) && is_array($raw['place'])) {
            $pl = [];
            foreach (array_slice($raw['place'], 0, 40, true) as $k => $after) {
                if (! is_string($k) || $k === 'identite' || ! self::knownKey($k, $raw + ['added' => $added])) {
                    continue;
                }
                if ($after === '' || $after === null) {
                    $pl[$k] = '';
                } elseif (is_string($after) && $after !== $k && $after !== 'identite' && self::knownKey($after, $raw + ['added' => $added])) {
                    $pl[$k] = $after;
                }
            }
            if ($pl) {
                $out['place'] = $pl;
            }
        }

        // Sauts de page : { clé de section : [index d'entrée avant lequel couper] }
        if (isset($raw['breaks']) && is_array($raw['breaks'])) {
            $br = [];
            foreach ($raw['breaks'] as $key => $list) {
                if (is_string($key) && self::knownKey($key, $raw + ['added' => $added]) && is_array($list)) {
                    $idx = [];
                    foreach (array_slice($list, 0, self::MAX_ENTRIES) as $i) {
                        if (is_int($i) || (is_string($i) && ctype_digit($i))) {
                            $idx[(int) $i] = (int) $i;
                        }
                    }
                    if ($idx) {
                        $br[$key] = array_values($idx);
                    }
                }
            }
            if ($br) {
                $out['breaks'] = $br;
            }
        }

        return $out;
    }

    public static function isAddable(string $key): bool
    {
        return isset(self::ADDABLE[$key]) || (bool) preg_match('/^custom([1-9])$/', $key, $m) && (int) $m[1] <= self::MAX_CUSTOM;
    }

    /** « custom3 » → « custom » (les styles des rubriques personnalisées sont ceux des entrées). */
    private static function baseKey(string $key): string
    {
        return str_starts_with($key, 'custom') ? 'custom' : $key;
    }

    private static function knownKey(string $key, array $raw): bool
    {
        if (isset(self::styles()[$key]) || isset(self::options()[$key]) || in_array($key, ['identite', 'profil'], true)) {
            return true;
        }
        return str_starts_with($key, 'custom') && self::isAddable($key);
    }

    private static function text(mixed $v, int $max): string
    {
        return function_exists('cvCleanText') ? cvCleanText($v, $max) : trim(mb_substr(strip_tags((string) $v), 0, $max));
    }

    /** @return array<string,mixed> */
    private static function cleanExtra(string $key, mixed $data): array
    {
        $data = is_array($data) ? $data : [];
        $type = self::ADDABLE[$key] ?? 'custom';
        if (str_starts_with($key, 'custom')) {
            $kind = $data['kind'] ?? 'text';
            $kind = in_array($kind, ['text', 'entry', 'skills', 'list'], true) ? $kind : 'text';
            $base = ['kind' => $kind, 'title' => self::text($data['title'] ?? '', 60)];
            return $base + self::cleanBody($kind === 'entry' ? 'entry' : ($kind === 'text' ? 'rich' : 'quality'), $data);
        }
        $title = self::text($data['title'] ?? '', 60);
        if ($type === 'signature') {
            $sig = ['city' => self::text($data['city'] ?? '', 60), 'date' => self::cleanDate($data['date'] ?? '')];
            $img = self::cleanSignature($data['image'] ?? null);
            if ($img !== null) {
                $sig['image'] = $img;
            }
            return $sig;
        }

        return ($title !== '' ? ['title' => $title] : []) + self::cleanBody($type, $data);
    }

    /** @return array<string,mixed> */
    private static function cleanBody(string $type, array $data): array
    {
        if ($type === 'rich') {
            return ['html' => CvRichText::sanitize(is_string($data['html'] ?? null) ? mb_substr((string) $data['html'], 0, 6000) : '')];
        }
        $items = [];
        foreach (array_slice(is_array($data['items'] ?? null) ? $data['items'] : [], 0, self::MAX_ENTRIES) as $it) {
            if (! is_array($it)) {
                continue;
            }
            if ($type === 'quality') {
                $n = self::text($it['nom'] ?? '', 80);
                if ($n !== '') {
                    $items[] = ['nom' => $n];
                }
                continue;
            }
            $row = [
                'poste' => self::text($it['poste'] ?? '', 120), 'employeur' => self::text($it['employeur'] ?? '', 120),
                'ville' => self::text($it['ville'] ?? '', 80), 'debut' => self::text($it['debut'] ?? '', 20),
                'fin' => self::text($it['fin'] ?? '', 20), 'en_cours' => ! empty($it['en_cours']),
                'description' => CvRichText::sanitize(is_string($it['description'] ?? null) ? mb_substr((string) $it['description'], 0, 4000) : ''),
            ];
            if ($row['poste'] !== '' || $row['employeur'] !== '' || $row['description'] !== '') {
                $items[] = $row;
            }
        }

        return ['items' => $items];
    }

    private static function cleanDate(mixed $v): string
    {
        $v = is_string($v) ? trim($v) : '';
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) === 1 ? $v : '';
    }

    /** Image de signature : PNG en data-URI, 150 Ko maximum, réellement décodable ; sinon null. */
    public static function cleanSignature(mixed $v): ?string
    {
        if (! is_string($v) || ! str_starts_with($v, 'data:image/png;base64,') || strlen($v) > self::MAX_SIGNATURE_BYTES * 1.4) {
            return null;
        }
        $bin = base64_decode(substr($v, 22), true);
        if ($bin === false || strlen($bin) > self::MAX_SIGNATURE_BYTES || strlen($bin) < 40) {
            return null;
        }
        $info = @getimagesizefromstring($bin);
        if (! $info || $info[2] !== IMAGETYPE_PNG || $info[0] > 1200 || $info[1] > 600) {
            return null;
        }

        return 'data:image/png;base64,' . base64_encode($bin);
    }

    /* ─────────────────────────────────── lecture côté modèle ─────────────────────────────────── */

    /** Config étendue du CV en cours de rendu (positionnée par CvRender::begin). */
    private static array $cfg = [];
    private static array $cv = [];
    private static string $tpl = '';

    /** Mémorise le modèle en cours de rendu (clé de cvLayouts) — déduit du fichier appelant cvBegin(). */
    public static function setTemplate(string $file): void
    {
        self::$tpl = function_exists('cvLayoutKey') ? cvLayoutKey($file) : '';
    }

    public static function template(): string
    {
        return self::$tpl;
    }

    public static function begin(array|object $cv): void
    {
        $arr = is_array($cv) ? $cv : (array) $cv;
        $raw = $arr['section_config'] ?? null;
        $raw = is_string($raw) ? json_decode($raw, true) : $raw;
        self::$cfg = self::sanitize($raw);
        self::$cv = $arr;
    }

    /** Ligne du CV en cours de rendu. */
    public static function cv(): array
    {
        return self::$cv;
    }

    public static function config(): array
    {
        return self::$cfg;
    }

    public static function opt(string $key, string $name): mixed
    {
        return self::$cfg['opts'][$key][$name] ?? null;
    }

    /** Clés ajoutées, dans l'ordre. */
    public static function added(): array
    {
        return self::$cfg['added'] ?? [];
    }

    /* ─────────────────────────────── emplacement des sections (colonnes) ─────────────────────────────── */

    private const SIDE_COLS = ['side', 'left'];
    private const MAIN_COLS = ['main', 'right'];

    /** Zones où le modèle place ses sections d'origine : clé → colonne (vide si le modèle est inconnu). */
    private static function nativeCols(): array
    {
        $lay = function_exists('cvLayouts') ? (cvLayouts()[self::$tpl] ?? []) : [];

        return array_map(static fn ($d) => $d['col'], $lay);
    }

    /** Colonne dans laquelle une section native doit s'afficher compte tenu de l'option « barre latérale ». */
    public static function placement(string $key, string $native): string
    {
        $side = self::$cfg['opts'][$key]['side'] ?? null;
        if ($side === null) {
            return $native;
        }
        $cols = array_values(array_unique(array_values(self::nativeCols())));
        // Les bandeaux (profil en pleine largeur du modèle Rouge, centres d'intérêt du modèle Navy) se déplacent aussi, des deux côtés.
        if ($side === true && ! in_array($native, self::SIDE_COLS, true)) {
            foreach (self::SIDE_COLS as $c) {
                if (in_array($c, $cols, true)) {
                    return $c;
                }
            }
        }
        if ($side === false && ! in_array($native, self::MAIN_COLS, true)) {
            foreach (self::MAIN_COLS as $c) {
                if (in_array($c, $cols, true)) {
                    return $c;
                }
            }
        }

        return $native;
    }

    /** Colonne où s'affiche une section (native ou ajoutée) : 'side', 'main' ou celle du modèle. */
    public static function columnOf(string $key): string
    {
        $native = self::nativeCols()[$key] ?? null;
        if ($native !== null) {
            return self::placement($key, $native);
        }

        return ! empty(self::$cfg['opts'][$key]['side']) && array_intersect(self::SIDE_COLS, self::nativeCols()) ? 'side' : 'main';
    }

    /** Titre affiché d'une section native : celui choisi par l'utilisateur, sinon celui du modèle (dans la langue du CV). */
    public static function titleOf(string $key): string
    {
        $raw = self::$cv['section_config'] ?? null;
        $raw = is_string($raw) ? json_decode($raw, true) : $raw;
        $own = is_array($raw) && is_string($raw['titles'][$key] ?? null) ? self::text($raw['titles'][$key], 60) : '';
        $lay = function_exists('cvLayouts') ? (cvLayouts()[self::$tpl] ?? []) : [];

        return $own !== '' ? $own : CvLabels::translate((string) ($lay[$key]['label'] ?? ''), CvRender::language());
    }

    /** Colonne de destination d'une section native DÉPLACÉE (option barre latérale), sinon null. */
    public static function movedTo(string $key): ?string
    {
        $native = self::nativeCols()[$key] ?? null;
        if ($native === null) {
            return null;
        }
        $to = self::placement($key, $native);

        return $to !== $native ? $to : null;
    }

    /**
     * Sections supplémentaires d'une colonne : sections natives d'une autre colonne déplacées ici + sections ajoutées.
     *
     * @return list<string>
     */
    public static function incoming(string $col): array
    {
        if (self::$cfg === [] || ! in_array($col, array_merge(self::SIDE_COLS, self::MAIN_COLS), true)) {
            return [];
        }
        $cols = array_values(array_unique(array_values(self::nativeCols())));
        $out = [];
        foreach (self::nativeCols() as $key => $native) {
            if ($native !== $col && self::placement($key, $native) === $col) {
                $out[] = 'mv:' . $key;            // la section native est écrite ici (CvSectionRender::extra), et non à sa place d'origine
            }
        }
        // Sections ajoutées : colonne principale du modèle (ou latérale si l'option est cochée).
        $main = in_array('main', $cols, true) ? 'main' : (in_array('right', $cols, true) ? 'right' : null);
        $side = in_array('side', $cols, true) ? 'side' : (in_array('left', $cols, true) ? 'left' : null);
        $foot = [];
        foreach (self::added() as $key) {
            $target = (self::$cfg['opts'][$key]['side'] ?? false) ? ($side ?? $main) : ($main ?? $side);
            if ($target === $col) {
                if ($key === 'pied') {
                    $foot[] = $key;
                } else {
                    $out[] = $key;
                }
            }
        }

        return array_merge($out, $foot);
    }
}
