<?php

namespace App\Support\Cv;

/**
 * Rendu des styles de section (menu ⋮) et des sections ajoutées (Stages, Activités, Cours, Qualités, Réalisations,
 * Signature, Bas de page, Rubriques personnalisées). Voir CvSections pour le stockage.
 *
 * • restyle()  : conserve le TITRE d'une section telle que la fabrique le modèle et remplace seulement son CORPS
 *                quand un style autre que celui d'origine est choisi ; sans écart, le HTML est renvoyé tel quel.
 * • extra()    : HTML d'une section ajoutée, avec la même balise/classe de titre que le modèle (rendu cohérent).
 * • css()      : feuille de style des rendus générés (préfixe « cvx- »), émise seulement si elle sert.
 *
 * SÉCURITÉ : tout texte issu de l'utilisateur passe par htmlspecialchars() ; les descriptions riches passent par
 * CvRichText (déjà nettoyé à l'enregistrement) ; l'image de signature est un data-URI PNG validé (CvSections).
 */
final class CvSectionRender
{
    private const VOID = ['br', 'hr', 'img', 'input', 'meta', 'link', 'source', 'wbr', 'col', 'area', 'base', 'embed', 'param', 'track'];

    /** Balise + classe du titre de section du modèle (capturées sur la première section rencontrée) : modèle inconnu de COLONNES. */
    private static ?array $titleStyle = null;
    /**
     * Habillage des colonnes de chaque modèle : [classe du titre, classe de l'enveloppe, colonne sombre]. Une section déplacée ou ajoutée prend
     * le titre, les marges et la couleur de texte de la colonne où elle s'affiche.
     */
    private const COLONNES = [
        'cvclassique' => ['main' => ['sec-t', '', false], 'side' => ['s-sec-t', '', false]],
        'cvgray' => ['main' => ['m-h', '', false], 'side' => ['s-h', '', false]],
        'cvgreen' => ['main' => ['', '', false]],
        'cvmoderne' => ['main' => ['', '', false], 'side' => ['s-lbl', '', true]],
        'cvnavy' => ['main' => ['sec-ttl', '', false], 'side' => ['box-ttl', 'box', true]],
        'cvorange' => ['main' => ['m-rb', '', false], 'side' => ['rb', '', true]],
        'cvrouge' => ['main' => ['sec-title', '', false], 'side' => ['s-lbl', 's-sec', false]],
        'cvteal' => ['main' => ['sec-hd', '', false], 'side' => ['sd-sec-title', 'sd-sec', true]],
        'cvtwocol' => ['main' => ['sec-t', '', false], 'side' => ['s-lbl', '', false]],
    ];
    private static bool $used = false;

    public static function reset(): void
    {
        self::$titleStyle = null;
        self::$used = false;
    }

    private static function e(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }

    /** @return array<int,array<string,mixed>> */
    private static function arr(string $field): array
    {
        $v = CvSections::cv()[$field] ?? [];
        $v = is_array($v) ? $v : (json_decode((string) $v, true) ?: []);

        return array_values(array_filter($v, 'is_array'));
    }

    /* ───────────────────────────── découpage « titre / corps » d'une section ───────────────────────────── */

    /**
     * Repère, dans le HTML d'une section, l'élément TITRE (premier élément portant du texte) et son CORPS (ce qui suit
     * dans le même parent). Aucune analyse DOM : un DOMDocument abîme les SVG (viewBox → viewbox).
     *
     * @return array{title:array{0:int,1:int},body:array{0:int,1:int},tag:string,class:string,children:list<int>}|null
     */
    private static function split(string $html): ?array
    {
        if (! preg_match_all('/<(\/?)([a-zA-Z][a-zA-Z0-9]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*?)(\/?)>|([^<]+)/', $html, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $stack = [];
        $ti = null; $tStart = 0; $tTag = ''; $tClass = '';
        $titleEnd = null; $bodyEnd = null; $children = []; $decor = true;
        foreach ($m as $t) {
            $off = $t[0][1];
            $len = strlen($t[0][0]);
            if (($t[5][1] ?? -1) >= 0 && ($t[5][0] ?? '') !== '') {
                if ($ti === null && trim(html_entity_decode($t[5][0], ENT_QUOTES, 'UTF-8')) !== '' && $stack) {
                    $ti = count($stack) - 1;
                    $tStart = $stack[$ti][1];
                    $tTag = $stack[$ti][0];
                    $tClass = $stack[$ti][2];
                }
                continue;
            }
            $closing = $t[1][0] === '/';
            $tag = strtolower($t[2][0]);
            $selfClose = $t[4][0] === '/' || in_array($tag, self::VOID, true);
            if (! $closing) {
                if ($titleEnd !== null && count($stack) === $ti) {
                    $children[] = $off;                       // enfant direct du parent du titre = une entrée
                    $decor = $decor && $tag === 'svg';
                }
                if (! $selfClose) {
                    $cls = preg_match('/\sclass\s*=\s*"([^"]*)"/i', $t[3][0], $c) ? $c[1] : '';
                    $stack[] = [$tag, $off, $cls];
                }
            } else {
                array_pop($stack);
                if ($ti !== null && $titleEnd === null && count($stack) === $ti) {
                    $titleEnd = $off + $len;
                } elseif ($titleEnd !== null && count($stack) < $ti && $children && $decor && $ti > 1) {
                    $ti--;                                     // titre entouré d'un simple décor (vague du modèle Teal) : le corps vient APRÈS ce cadre
                    $titleEnd = $off + $len;
                    $children = [];
                } elseif ($titleEnd !== null && count($stack) < $ti) {
                    $bodyEnd = $off;
                    break;
                }
            }
        }
        if ($ti === null || $titleEnd === null) {
            return null;
        }

        return [
            'title' => [$tStart, $titleEnd], 'body' => [$titleEnd, $bodyEnd ?? strlen($html)],
            'tag' => $tTag, 'class' => $tClass, 'children' => $children,
        ];
    }

    /* ─────────────────────────────────────── restyle ─────────────────────────────────────── */

    /**
     * Applique style / regroupement / sauts de page à une section native du modèle. Renvoie $html inchangé quand
     * aucun écart n'est choisi (le rendu d'origine du modèle n'est donc jamais modifié).
     */
    public static function restyle(string $key, string $html): string
    {
        $cfg = CvSections::config();
        if ($cfg === [] || trim($html) === '') {
            return $html;
        }
        $o = $cfg['opts'][$key] ?? [];
        $breaks = $cfg['breaks'][$key] ?? [];
        $style = $o['style'] ?? null;
        $needsBody = $style !== null || ! empty($o['group']) || ! empty($o['logos']);
        if (! $needsBody && ! $breaks && empty($cfg['added'])) {
            return $html;
        }
        $parts = self::split($html);
        if ($parts === null) {
            return $html;
        }
        if (self::$titleStyle === null) {
            self::$titleStyle = ['tag' => preg_match('/^(h[1-6]|div|p|span)$/', $parts['tag']) ? $parts['tag'] : 'div', 'class' => preg_replace('/[^A-Za-z0-9_\- ]/', '', $parts['class'])];
        }
        if (! $needsBody && ! $breaks) {
            return $html;
        }
        [$bs, $be] = $parts['body'];
        $body = substr($html, $bs, $be - $bs);
        if ($needsBody) {
            $gen = self::generate($key, $style, $o);
            if ($gen !== null) {
                self::$used = true;
                $side = in_array(CvSections::columnOf($key), ['side', 'left'], true);
                $sombre = $side && (self::COLONNES[CvSections::template()]['side'][2] ?? false);
                $body = $side && $gen !== '' ? '<div class="cvx-cote' . ($sombre ? ' cvx-nuit' : '') . '">' . $gen . '</div>' : $gen;
            }
        } elseif ($breaks && $parts['children']) {
            $body = self::insertBreaks($html, $parts, $breaks);
        }

        return substr($html, 0, $bs) . $body . substr($html, $be);
    }

    /** Insère un saut de page avant les entrées (enfants directs du corps) dont l'index est demandé. */
    private static function insertBreaks(string $html, array $parts, array $breaks): string
    {
        [$bs, $be] = $parts['body'];
        $out = '';
        $cursor = $bs;
        foreach ($parts['children'] as $i => $off) {
            if (in_array($i, $breaks, true)) {
                $out .= substr($html, $cursor, $off - $cursor) . '<div class="cvx-break" aria-hidden="true"></div>';
                $cursor = $off;
            }
        }
        self::$used = true;
        $tail = substr($html, $cursor, $be - $cursor);
        if (in_array(count($parts['children']), $breaks, true)) {      // saut de page APRÈS la dernière entrée
            $tail .= '<div class="cvx-break" aria-hidden="true"></div>';
        }

        return $out . $tail;
    }

    /* ─────────────────────────────── corps générés selon la section ─────────────────────────────── */

    private static function generate(string $key, ?string $style, array $o): ?string
    {
        if (in_array($key, CvSections::SKILL_KEYS, true)) {
            return self::skills($key, $style ?? 'classic');
        }
        $breaks = CvSections::config()['breaks'][$key] ?? [];
        if ($key === 'experiences') {
            return self::entries(self::expItems(), $style ?? 'classic', $o, $breaks, 'employeur');
        }
        if ($key === 'formations') {
            return self::entries(self::formItems(), $style ?? 'classic', $o, $breaks, 'etablissement');
        }
        if ($key === 'certifications') {
            return self::entries(self::certItems(), $style ?? 'classic', $o, $breaks, 'organisme');
        }
        if ($key === 'references') {
            return self::references($style ?? 'full');
        }

        return null;
    }

    private static function date(string $text): string
    {
        return CvLabels::periodDate($text, CvRender::language(), CvRender::dateFormat());
    }

    /** @return list<array<string,string>> */
    private static function expItems(): array
    {
        $out = [];
        foreach (self::arr('experiences') as $e) {
            $end = ! empty($e['en_cours']) ? CvLabels::translate('Présent', CvRender::language()) : self::date((string) ($e['date_fin'] ?? ''));
            $loc = implode(', ', array_filter([(string) ($e['ville'] ?? ''), (string) ($e['pays'] ?? '')]));
            $out[] = ['title' => (string) ($e['poste'] ?? ''), 'sub' => (string) ($e['entreprise'] ?? ''), 'loc' => $loc,
                'date' => trim(self::date((string) ($e['date_debut'] ?? '')) . ($end !== '' ? ' — ' . $end : '')),
                'desc' => CvRichText::render((string) ($e['description'] ?? '')), 'group' => (string) ($e['entreprise'] ?? '')];
        }

        return $out;
    }

    /** @return list<array<string,string>> */
    private static function formItems(): array
    {
        $out = [];
        foreach (self::arr('formations') as $f) {
            $a = self::date((string) ($f['annee_debut'] ?? ''));
            $b = self::date((string) ($f['annee_fin'] ?? ''));
            $loc = implode(', ', array_filter([(string) ($f['ville'] ?? ''), (string) ($f['pays'] ?? '')]));
            $out[] = ['title' => (string) ($f['diplome'] ?? ''), 'sub' => (string) ($f['etablissement'] ?? ''), 'loc' => $loc,
                'date' => $b !== '' ? ($a !== '' ? $a . ' — ' . $b : $b) : $a,
                'desc' => CvRichText::render((string) ($f['description'] ?? '')), 'group' => (string) ($f['etablissement'] ?? '')];
        }

        return $out;
    }

    /** @return list<array<string,string>> */
    private static function certItems(): array
    {
        $out = [];
        foreach (self::arr('certifications') as $c) {
            $out[] = ['title' => (string) ($c['nom'] ?? ''), 'sub' => (string) ($c['organisme'] ?? ''), 'loc' => '',
                'date' => self::date((string) ($c['date'] ?? '')), 'desc' => CvRichText::render((string) ($c['description'] ?? '')) . self::lien((string) ($c['url'] ?? '')),
                'group' => (string) ($c['organisme'] ?? '')];
        }

        return $out;
    }

    /** Lien d'une certification (adresse http(s) seulement). */
    private static function lien(string $url): string
    {
        return preg_match('#^https?://#i', $url) ? '<a class="cvx-u" href="' . self::e($url) . '" target="_blank" rel="noopener noreferrer">' . self::e($url) . '</a>' : '';
    }

    /** Niveau → 1…5 (valeurs numériques, ou libellés usuels des formulaires). */
    private static function level(mixed $v): int
    {
        if (is_numeric($v)) {
            return max(1, min(5, (int) round((float) $v)));
        }
        $map = ['debutant' => 1, 'notions' => 1, 'basique' => 2, 'intermediaire' => 3, 'bon' => 3, 'avance' => 4, 'tres bon' => 4,
            'excellent' => 5, 'expert' => 5, 'bilingue' => 5, 'natif' => 5, 'courant' => 4];
        $k = strtolower(strtr(trim((string) $v), ['é' => 'e', 'è' => 'e', 'É' => 'e']));

        return $map[$k] ?? 3;
    }

    /** @return list<array{label:string,level:int,text:string}> */
    private static function skillItems(string $key): array
    {
        $lang = CvRender::language();
        $out = [];
        if ($key === 'langues') {
            $labels = ['debutant' => 'A1-A2', 'intermediaire' => 'B1-B2', 'avance' => 'C1-C2', 'bilingue' => CvLabels::translate('Bilingue', $lang), 'natif' => CvLabels::translate('Langue maternelle', $lang)];
            foreach (self::arr('langues') as $l) {
                $n = (string) ($l['niveau'] ?? '');
                $out[] = ['label' => (string) ($l['langue'] ?? ''), 'level' => self::level($n === 'natif' || $n === 'bilingue' ? 5 : $n), 'text' => $labels[$n] ?? $n];
            }
        } elseif ($key === 'interets') {
            $raw = CvSections::cv()['centres_interet'] ?? [];
            $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
            foreach ($raw as $i) {
                $out[] = ['label' => (string) (is_array($i) ? ($i['interet'] ?? '') : $i), 'level' => 3, 'text' => ''];
            }
        } else {
            foreach (self::arr($key === 'logiciels' ? 'projets' : 'competences') as $c) {
                $n = $c['niveau'] ?? '';
                $out[] = ['label' => (string) ($c['nom'] ?? ''), 'level' => self::level($n), 'text' => is_numeric($n) ? '' : (string) $n];
            }
        }

        return array_values(array_filter($out, static fn ($i) => $i['label'] !== ''));
    }

    private static function skills(string $key, string $style): string
    {
        $items = self::skillItems($key);
        if (! $items) {
            return '';
        }
        $h = '<div class="cvx cvx-sk cvx-sk-' . self::e($style) . '">';
        foreach ($items as $it) {
            $lbl = '<span class="cvx-l">' . self::e($it['label']) . '</span>';
            if ($key === 'langues' && $it['text'] !== '' && $style !== 'text') {      // le niveau écrit (« C1-C2 », « Lu et parlé ») reste toujours visible
                $lbl = '<span>' . $lbl . ' <span class="cvx-m">' . self::e($it['text']) . '</span></span>';
            }
            $lv = $it['level'];
            switch ($style) {
                case 'five':
                case 'ten':
                    $n = $style === 'five' ? 5 : 10;
                    $on = (int) round($lv / 5 * $n);
                    $dots = '';
                    for ($i = 1; $i <= $n; $i++) {
                        $dots .= '<i class="cvx-dot' . ($i <= $on ? ' on' : '') . '"></i>';
                    }
                    $h .= '<div class="cvx-row">' . $lbl . '<span class="cvx-dots">' . $dots . '</span></div>';
                    break;
                case 'bar':
                    $h .= '<div class="cvx-row cvx-col">' . $lbl . '<span class="cvx-track"><b style="width:' . ($lv * 20) . '%"></b></span></div>';
                    break;
                case 'slider':
                    $h .= '<div class="cvx-row cvx-col">' . $lbl . '<span class="cvx-track cvx-sl"><b style="width:' . ($lv * 20) . '%"></b><i style="left:' . ($lv * 20) . '%"></i></span></div>';
                    break;
                case 'list':
                    $h .= '<div class="cvx-li">' . $lbl . '</div>';
                    break;
                case 'text':
                    $h .= '<div class="cvx-row">' . $lbl . ($it['text'] !== '' ? '<span class="cvx-m">' . self::e($it['text']) . '</span>' : '') . '</div>';
                    break;
                case 'ring':
                    $h .= '<div class="cvx-ringbox"><svg class="cvx-ring" viewBox="0 0 36 36" width="34" height="34" fill="none" stroke="currentColor" stroke-width="5" aria-hidden="true"><circle cx="18" cy="18" r="15" stroke="#808080" stroke-opacity=".28"/>'
                        . ($lv > 0 ? '<circle cx="18" cy="18" r="15" stroke-dasharray="' . round($lv * 18.85, 2) . ' 94.25" transform="rotate(-90 18 18)"/>' : '') . '</svg>' . $lbl . '</div>';
                    break;
                case 'tags':
                    $h .= '<span class="cvx-tag">' . self::e($it['label'] . ($key === 'langues' && $it['text'] !== '' ? ' (' . $it['text'] . ')' : '')) . '</span>';
                    break;
                default:   // classic (cas d'une option sans style) : étiquettes sobres
                    $h .= '<span class="cvx-tag cvx-tag-soft">' . self::e($it['label']) . '</span>';
            }
        }

        return $h . '</div>';
    }

    /**
     * Entrées (expériences, formations…) selon le style : classic, date_first, timeline, cards ; avec regroupement
     * (option « group ») et pastille d'initiale (option « logos »).
     *
     * @param  list<array<string,string>>  $items
     * @param  list<int>  $breaks
     */
    private static function entries(array $items, string $style, array $o, array $breaks, string $groupField): string
    {
        $items = array_values(array_filter($items, static fn ($i) => $i['title'] !== '' || $i['sub'] !== ''));
        if (! $items) {
            return '';
        }
        $group = ! empty($o['group']);
        $logos = ! empty($o['logos']);
        $h = '<div class="cvx cvx-en cvx-en-' . self::e($style) . '">';
        $last = null;
        foreach ($items as $i => $it) {
            if (in_array($i, $breaks, true)) {
                $h .= '<div class="cvx-break" aria-hidden="true"></div>';
            }
            if ($group && $it['group'] !== '' && $it['group'] !== $last) {
                $h .= '<div class="cvx-grp">' . ($logos ? self::badge($it['group']) : '') . '<span>' . self::e($it['group']) . '</span></div>';
                $last = $it['group'];
            }
            $subShown = $group && $it['group'] !== '' ? '' : $it['sub'];
            $head = '<div class="cvx-t">' . (! $group && $logos ? self::badge($it['sub'] ?: $it['title']) : '') . '<b>' . self::e($it['title']) . '</b>' . '</div>';
            $meta = ($subShown !== '' ? '<div class="cvx-s">' . self::e($subShown) . ($it['loc'] !== '' ? ' · ' . self::e($it['loc']) : '') . '</div>'
                : ($it['loc'] !== '' ? '<div class="cvx-s">' . self::e($it['loc']) . '</div>' : ''));
            $date = $it['date'] !== '' ? '<div class="cvx-d">' . self::e($it['date']) . '</div>' : '';
            $desc = $it['desc'] !== '' ? '<div class="cvx-x">' . $it['desc'] . '</div>' : '';
            if ($style === 'date_first' || $style === 'timeline') {
                $h .= '<div class="cvx-e">' . $date . '<div class="cvx-c">' . $head . $meta . $desc . '</div></div>';
            } else {
                $h .= '<div class="cvx-e">' . '<div class="cvx-hd">' . $head . $date . '</div>' . $meta . $desc . '</div>';
            }
        }
        if (in_array(count($items), $breaks, true)) {                  // saut de page APRÈS la dernière entrée
            $h .= '<div class="cvx-break" aria-hidden="true"></div>';
        }

        return $h . '</div>';
    }

    private static function badge(string $text): string
    {
        $t = trim($text);
        $ch = $t !== '' ? mb_strtoupper(mb_substr($t, 0, 1)) : '•';

        return '<span class="cvx-logo" aria-hidden="true">' . self::e($ch) . '</span>';
    }

    private static function references(string $style): string
    {
        $refs = self::arr('references_pro');
        $refs = array_values(array_filter($refs, static fn ($r) => trim((string) ($r['nom'] ?? '')) !== ''));
        if (! $refs) {
            return '';
        }
        $h = '<div class="cvx cvx-rf cvx-rf-' . self::e($style) . '">';
        foreach ($refs as $r) {
            $role = implode(', ', array_filter([(string) ($r['poste'] ?? ''), (string) ($r['entreprise'] ?? '')]));
            $contact = implode(' · ', array_filter([(string) ($r['telephone'] ?? ''), (string) ($r['email'] ?? '')]));
            $name = '<b>' . self::e($r['nom']) . '</b>';
            $h .= '<div class="cvx-r">' . ($style === 'quotes' ? '<span class="cvx-q" aria-hidden="true">“</span>' : '') . $name
                . ($role !== '' ? '<div class="cvx-s">' . self::e($role) . '</div>' : '')
                . ($style !== 'compact' && $contact !== '' ? '<div class="cvx-m">' . self::e($contact) . '</div>' : '') . '</div>';
        }

        return $h . '</div>';
    }

    /* ───────────────────────────────────── sections ajoutées ───────────────────────────────────── */

    /** Titres par défaut (français ; traduits dans la langue du CV). */
    public const TITLES = [
        'cours' => 'Cours', 'stages' => 'Stages', 'activites' => 'Activités extra-professionnelles', 'qualites' => 'Qualités',
        'realisations' => 'Réalisations', 'signature' => 'Signature', 'pied' => 'Bas de page',
    ];

    /** HTML d'une section ajoutée (déjà enveloppée du repère d'aperçu), ou '' si elle est vide. */
    public static function extra(string $key): string
    {
        if (str_starts_with($key, 'mv:')) {                 // emplacement d'une section native déplacée
            $k = substr($key, 3);
            return self::moved($k);
        }
        $cfg = CvSections::config();
        if (! in_array($key, $cfg['added'] ?? [], true)) {
            return '';
        }
        $data = $cfg['extras'][$key] ?? [];
        $o = $cfg['opts'][$key] ?? [];
        $custom = str_starts_with($key, 'custom');
        $own = (string) ($data['title'] ?? '');
        $title = $own !== '' ? $own : ($custom ? '' : CvLabels::translate(self::TITLES[$key] ?? '', CvRender::language()));
        $kind = $custom ? ($data['kind'] ?? 'text') : (CvSections::ADDABLE[$key] ?? 'entry');
        $body = '';
        $wrap = '';
        if ($key === 'signature') {
            $wrap = self::signature($data, $o);
            $title = '';
        } elseif ($key === 'pied' || $kind === 'rich' || $kind === 'text') {
            $body = trim((string) ($data['html'] ?? '')) !== '' ? '<div class="cvx cvx-rich">' . CvRichText::render((string) $data['html']) . '</div>' : '';
            if ($key === 'pied') {
                $body = $body !== '' ? '<div class="cvx cvx-foot">' . CvRichText::render((string) $data['html']) . '</div>' : '';
                $title = '';
            }
        } elseif ($kind === 'quality' || $kind === 'skills' || $kind === 'list') {
            $names = array_values(array_filter(array_map(static fn ($i) => (string) ($i['nom'] ?? ''), $data['items'] ?? [])));
            $style = $o['style'] ?? 'classic';
            $body = $names ? '<div class="cvx cvx-sk cvx-sk-' . self::e($kind === 'list' || $style === 'list' ? 'list' : 'tags') . '">'
                . implode('', array_map(static fn ($n) => ($kind === 'list' || ($o['style'] ?? '') === 'list') ? '<div class="cvx-li"><span class="cvx-l">' . self::e($n) . '</span></div>' : '<span class="cvx-tag">' . self::e($n) . '</span>', $names)) . '</div>' : '';
        } else {
            $items = [];
            foreach ($data['items'] ?? [] as $it) {
                $a = self::ym((string) ($it['debut'] ?? ''));
                $b = ! empty($it['en_cours']) ? CvLabels::translate('Présent', CvRender::language()) : self::ym((string) ($it['fin'] ?? ''));
                $items[] = ['title' => (string) ($it['poste'] ?? ''), 'sub' => (string) ($it['employeur'] ?? ''), 'loc' => (string) ($it['ville'] ?? ''),
                    'date' => $b !== '' ? ($a !== '' ? $a . ' — ' . $b : $b) : $a, 'desc' => CvRichText::render((string) ($it['description'] ?? '')),
                    'group' => (string) ($it['employeur'] ?? '')];
            }
            $body = self::entries($items, $o['style'] ?? 'classic', $o, $cfg['breaks'][$key] ?? [], 'employeur');
        }
        if ($wrap === '' && $body === '') {
            return '';
        }
        self::$used = true;
        $align = in_array($o['align'] ?? '', ['center', 'right'], true) ? ' cvx-al-' . $o['align'] : '';

        return CvRender::section($key, self::box($key, $wrap === '' ? $title : '', $wrap . $body, $align));
    }

    /** Cadre d'une section déplacée ou ajoutée, habillé comme les autres sections de SA colonne. */
    private static function box(string $key, string $title, string $body, string $class = ''): string
    {
        $side = in_array(CvSections::columnOf($key), ['side', 'left'], true);
        [$cls, $cadre, $sombre] = self::COLONNES[CvSections::template()][$side ? 'side' : 'main'] ?? ['', '', false];
        $tag = 'div';
        if ($cls === '') {
            $tag = self::$titleStyle['tag'] ?? 'div';
            $cls = self::$titleStyle['class'] ?? '';
        }
        $h = $title === '' ? '' : '<' . $tag . ($cls !== '' ? ' class="' . self::e($cls) . '"' : ' style="font-weight:700;margin:14px 0 6px"') . '>' . self::e($title) . '</' . $tag . '>';

        return '<div class="cvx-sec' . ($cadre !== '' ? ' ' . $cadre : '') . ($side ? ' cvx-cote' : '') . ($sombre ? ' cvx-nuit' : '') . $class . '">' . $h . $body . '</div>';
    }

    /** Section native affichée dans l'autre colonne : refaite à partir des données, avec l'habillage de la colonne d'arrivée. */
    private static function moved(string $key): string
    {
        if (CvSections::movedTo($key) === null) {
            return '';
        }
        $o = CvSections::config()['opts'][$key] ?? [];
        if ($key === 'profil') {
            $body = '';
            foreach (['profil_resume', 'objectif_professionnel'] as $champ) {
                $t = trim((string) (CvSections::cv()[$champ] ?? ''));
                $body .= $t !== '' ? '<div class="cvx cvx-rich">' . CvRichText::render($t) . '</div>' : '';
            }
        } else {
            $body = (string) self::generate($key, $o['style'] ?? ($key === 'langues' ? 'text' : null), $o);
        }
        if ($body === '') {
            return '';
        }
        self::$used = true;

        return CvRender::section($key, self::box($key, CvSections::titleOf($key), $body), true);
    }

    private static function ym(string $v): string
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $v, $m)) {
            return self::e($v) === '' ? '' : $v;
        }
        $mo = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'][$m[2]] ?? '';

        return $mo === '' ? $m[1] : self::date($mo . ' ' . $m[1]);
    }

    private static function signature(array $d, array $o): string
    {
        $px = CvSections::SIG_SIZES[$o['size'] ?? 'm'] ?? CvSections::SIG_SIZES['m'];
        $city = (string) ($d['city'] ?? '');
        $date = '';
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) ($d['date'] ?? ''), $m)) {
            $ts = gmmktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]);
            $date = $ts ? gmdate('d/m/Y', $ts) : '';
        }
        $line = implode(', ', array_filter([$city, $date]));
        $img = isset($d['image']) && CvSections::cleanSignature($d['image']) !== null
            ? '<img class="cvx-sig" alt="" src="' . self::e($d['image']) . '" style="max-height:' . $px . 'px;max-width:' . (int) ($px * 2) . 'px">' : '';
        if ($line === '' && $img === '') {
            return '';
        }

        return '<div class="cvx cvx-sign">' . ($line !== '' ? '<div class="cvx-s">' . self::e($line) . '</div>' : '') . $img . '</div>';
    }

    /* ───────────────────────────────────────── feuille de style ───────────────────────────────────────── */

    /** Bloc <style> des rendus générés (vide si aucun n'est utilisé : le HTML des CV non personnalisés ne change pas). */
    public static function css(): string
    {
        if (! self::$used && CvSections::config() === []) {
            return '';
        }

        return '<style id="cv-sections">'
            . '.cvx{font-size:.92em;line-height:1.45;color:inherit}.cvx *{box-sizing:border-box}.cvx-sec{margin-top:calc(14px*var(--cv-gs,1))}'
            . '.cvx-u{color:inherit;word-break:break-all;font-size:.92em}.cvx-rich+.cvx-rich{margin-top:8px}'
            // Dans la colonne latérale : une seule colonne de texte ; sur fond sombre : texte clair, signature sur fond blanc.
            . '.cvx-cote{min-width:0;overflow-wrap:anywhere}.cvx-cote .cvx-e{grid-template-columns:minmax(0,1fr)!important;gap:3px!important}.cvx-cote .cvx-hd{flex-wrap:wrap;gap:2px 10px}.cvx-cote .cvx-sig{max-width:100%!important}'
            . '.cvx-nuit{color:#fff}.cvx-nuit .cvx-tag{background:rgba(255,255,255,.18)}.cvx-nuit .cvx-sig{background:#fff;border-radius:6px;padding:5px}'
            . '.box.cvx-cote>div:first-child{letter-spacing:.05em}.sd-sec .cvx{margin-left:22px;margin-right:22px}.sec-hd+.cvx{margin-top:12px}'   // modèles Navy et Teal
            . '.cvx-row{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:5px 0}.cvx-col{display:block}.cvx-l{font-weight:600}.cvx-m{opacity:.7;font-size:.9em}'
            . '.cvx-dots{display:inline-flex;gap:3px;flex:none}.cvx-dot{width:8px;height:8px;border-radius:50%;border:1.5px solid currentColor;opacity:.4}.cvx-dot.on{background:currentColor;opacity:1}'
            . '.cvx-track{display:block;height:6px;border-radius:99px;background:rgba(128,128,128,.28);margin-top:4px;position:relative}.cvx-track b{display:block;height:100%;border-radius:99px;background:currentColor}'
            . '.cvx-sl{height:3px;margin:9px 0 7px;overflow:visible}.cvx-sl i{position:absolute;top:50%;width:11px;height:11px;margin:-5.5px 0 0 -5.5px;border-radius:50%;background:currentColor}'
            . '.cvx-li{margin:3px 0;padding-left:12px;position:relative}.cvx-li:before{content:"";position:absolute;left:0;top:.62em;width:5px;height:5px;border-radius:50%;background:currentColor}'
            . '.cvx-sk-ten .cvx-row{flex-wrap:wrap;gap:4px 10px}.cvx-sk-ring{display:flex;flex-wrap:wrap;gap:12px}.cvx-ringbox{display:flex;flex-direction:column;align-items:center;gap:5px;min-width:74px;max-width:130px;text-align:center;font-size:.85em}'
            . '.cvx-ring{width:34px;height:34px;flex:none}'
            . '.cvx-sk-tags,.cvx-sk-classic{display:flex;flex-wrap:wrap;gap:6px}.cvx-tag{display:inline-block;padding:3px 9px;border-radius:3px;background:var(--cv-accent,#334155);color:#fff;font-weight:600;font-size:.88em}'
            . '.cvx-tag-soft{background:rgba(128,128,128,.2);color:inherit}'
            . '.cvx-e{margin:0 0 calc(10px*var(--cv-gp,1))}.cvx-hd{display:flex;justify-content:space-between;gap:12px;align-items:baseline}.cvx-d{font-weight:600;white-space:nowrap;opacity:.85}.cvx-s{opacity:.75}.cvx-x{margin-top:3px}'
            . '.cvx-en-date_first .cvx-e,.cvx-en-timeline .cvx-e{display:grid;grid-template-columns:96px 1fr;gap:12px}.cvx-en-date_first .cvx-d,.cvx-en-timeline .cvx-d{white-space:normal;font-size:.9em}'
            . '.cvx-en-timeline .cvx-e{position:relative}.cvx-en-timeline .cvx-c{border-left:2px solid rgba(128,128,128,.4);padding-left:14px;position:relative}.cvx-en-timeline .cvx-c:before{content:"";position:absolute;left:-6px;top:.3em;width:10px;height:10px;border-radius:50%;background:var(--cv-accent,currentColor)}'
            . '.cvx-en-cards .cvx-e{border:1px solid rgba(128,128,128,.35);border-radius:8px;padding:9px 12px;background:rgba(128,128,128,.07)}'
            . '.cvx-grp{display:flex;align-items:center;gap:8px;font-weight:700;margin:12px 0 5px}.cvx-logo{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:5px;background:var(--cv-accent,#334155);color:#fff;font-size:.78em;font-weight:700;margin-right:6px;flex:none}'
            . '.cvx-t{display:flex;align-items:center}.cvx-rf-compact .cvx-r{display:inline-block;margin:0 14px 4px 0}.cvx-rf-quotes .cvx-r{font-style:italic;position:relative;padding-left:22px;margin-bottom:8px}.cvx-q{position:absolute;left:0;top:-.15em;font-size:2em;line-height:1;opacity:.45}'
            . '.cvx-rf-vline .cvx-r{border-left:3px solid var(--cv-accent,currentColor);padding-left:10px;margin-bottom:8px}.cvx-r{margin-bottom:8px}'
            . '.cvx-foot{font-size:.82em;opacity:.8;margin-top:18px}.cvx-sig{display:block;margin-top:6px}.cvx-sign{margin-top:14px}'
            . '.cvx-break{break-before:page;page-break-before:always;height:0}'
            . '@media print{.cvx-break{height:10mm}}'   // marge du haut de la page qui suit un saut (l'impression est à @page margin:0)
            // Alignement choisi pour une section ajoutée (menu ⋮ › Alignement) : le texte, les images et les rangées suivent.
            . '.cvx-al-center{text-align:center}.cvx-al-right{text-align:right}'
            . '.cvx-al-center .cvx-sig{margin-left:auto;margin-right:auto}.cvx-al-right .cvx-sig{margin-left:auto;margin-right:0}'
            . '.cvx-al-center .cvx-sk-tags,.cvx-al-center .cvx-sk-classic{justify-content:center}.cvx-al-right .cvx-sk-tags,.cvx-al-right .cvx-sk-classic{justify-content:flex-end}'
            . '.cvx-al-center .cvx-hd{justify-content:center;flex-wrap:wrap}.cvx-al-right .cvx-hd{justify-content:flex-end;flex-wrap:wrap}'
            . '.cvx-al-center .cvx-li,.cvx-al-right .cvx-li{padding-left:0}.cvx-al-center .cvx-li:before,.cvx-al-right .cvx-li:before{position:static;display:inline-block;margin-right:7px;vertical-align:middle}'
            . "</style>\n";
    }
}
