<?php
// ============================================================
// config/portfolio_custom.php
// Personnalisation des portfolios :
//   1) Titres de sections modifiables ("Qui sommes-nous ?" au lieu de
//      "À propos", etc.) + libellé de menu optionnel.
//   2) Titres / textes de groupe insérés DANS une liste (ex : "Vidéo IA"
//      au milieu des projets).
//
// PRINCIPE DE SÉCURITÉ (important) : rien ici ne modifie les modèles de
// portfolio. Tout est appliqué APRÈS leur rendu, de façon tolérante :
//   - si un élément n'est pas trouvé, on ne touche à rien ;
//   - si une erreur survient, on renvoie le HTML d'origine inchangé.
// Un portfolio sans personnalisation s'affiche donc exactement comme avant.
// ============================================================

/** Définition des sections personnalisables. */
function pfSectionDefs(): array
{
    return [
        'about'       => ['ids' => ['about'],                                   'label' => 'À propos',            'menu' => true],
        'competences' => ['ids' => ['competences', 'skills'],                   'label' => 'Compétences',         'menu' => true],
        'langues'     => ['ids' => ['langues'],                                 'label' => 'Langues',             'menu' => true],
        'why'         => ['ids' => ['why'],                                     'label' => 'Pourquoi me choisir', 'menu' => true],
        'parcours'    => ['ids' => ['parcours'],                                'label' => 'Parcours',            'menu' => true],
        'projets'     => ['ids' => ['projets', 'projects'],                     'label' => 'Réalisations',        'menu' => true],
        'services'    => ['ids' => ['services'],                                'label' => 'Services',            'menu' => true],
        'offres'      => ['ids' => ['formations', 'formations-proposees', 'courses'], 'label' => 'Offres & Formations', 'menu' => true],
        'temoignages' => ['ids' => ['temoignages'],                             'label' => 'Témoignages',         'menu' => true],
        'faq'         => ['ids' => ['faq'],                                     'label' => 'FAQ',                 'menu' => true],
        'contact'     => ['ids' => ['contact'],                                 'label' => 'Contact',             'menu' => false],
    ];
}

/**
 * Listes pouvant contenir des "catégories" (titres de regroupement) :
 * clé interne => champ du portfolio. Toutes les listes du formulaire où l'on
 * peut ajouter plusieurs éléments sont concernées.
 */
function pfGroupableLists(): array
{
    return [
        'projets'     => 'projets',
        'services'    => 'services',
        'offres'      => 'formations_proposees',
        'why'         => 'pourquoi_moi',
        'formations'  => 'formations',
        'experiences' => 'experiences',
        'temoignages' => 'temoignages',
        'faq'         => 'faq',
        'competences' => 'competences',
        'langues'     => 'langues',
    ];
}

/** Ids HTML de la section du modèle qui affiche chaque liste. */
function pfGroupSectionIds(string $gk): array
{
    $defs = pfSectionDefs();
    $map = [
        'formations'  => ['parcours'],   // formations et expériences partagent la section "parcours"
        'experiences' => ['parcours'],
    ];
    if (isset($map[$gk])) return $map[$gk];
    return isset($defs[$gk]) ? $defs[$gk]['ids'] : [];
}

/** Texte principal affiché par le modèle pour un élément (sert à retrouver sa place dans le HTML). */
function pfItemMainText(string $gk, $it): string
{
    if (is_string($it)) return $it;
    if (!is_array($it)) return '';
    $key = [
        'why' => 'titre', 'formations' => 'filiere', 'experiences' => 'lieu',
        'temoignages' => 'nom', 'faq' => 'question', 'competences' => 'nom', 'langues' => 'nom',
    ][$gk] ?? 'titre';
    return (string)($it[$key] ?? ($it['nom'] ?? ($it['titre'] ?? '')));
}

/** Texte brut sûr : pas de balises, espaces normalisés, longueur limitée. */
function pfCleanText($v, int $max, bool $multiline = false): string
{
    if (!is_string($v)) return '';
    $v = strip_tags($v);
    $v = str_replace("\0", '', $v);
    if ($multiline) {
        $v = preg_replace("/\r\n?/", "\n", $v);
        $v = preg_replace("/[ \t]+/", ' ', $v);
        $v = preg_replace("/\n{3,}/", "\n\n", $v);
    } else {
        $v = preg_replace('/\s+/u', ' ', $v);
    }
    $v = trim($v);
    if (function_exists('mb_substr')) $v = mb_substr($v, 0, $max, 'UTF-8');
    else $v = substr($v, 0, $max);
    return trim($v);
}

// ------------------------------------------------------------
// Stockage des titres de sections (colonne portfolios.section_titles)
// ------------------------------------------------------------

/** Crée la colonne si besoin. Renvoie false si impossible (alors : fonction ignorée, rien ne casse). */
function pfSectionTitlesColumnReady($pdo = null): bool
{
    return true; // colonne créée par les migrations Laravel (plus d'ALTER TABLE à l'exécution)
}

/** Nettoie / valide les titres reçus : ['about' => ['t' => '...', 'm' => '...'], ...] */
function pfSanitizeSectionTitles($raw): array
{
    if (is_string($raw)) $raw = json_decode($raw, true);
    if (!is_array($raw)) return [];
    $defs = pfSectionDefs();
    $out = [];
    foreach ($defs as $key => $def) {
        if (!isset($raw[$key]) || !is_array($raw[$key])) continue;
        $t = pfCleanText($raw[$key]['t'] ?? '', 90);
        $m = $def['menu'] ? pfCleanText($raw[$key]['m'] ?? '', 30) : '';
        if ($t === '' && $m === '') continue;
        $out[$key] = ['t' => $t, 'm' => $m];
    }
    return $out;
}

/** Enregistre les titres (UPDATE séparé : ne touche pas à la requête de sauvegarde principale). */
function pfSaveSectionTitles(PDO $pdo, int $portfolioId, $rawTitles): void
{
    if ($portfolioId <= 0) return;
    try {
        if (!pfSectionTitlesColumnReady($pdo)) return;
        $clean = pfSanitizeSectionTitles($rawTitles);
        $json  = $clean ? json_encode($clean, JSON_UNESCAPED_UNICODE) : null;
        $pdo->prepare("UPDATE portfolios SET section_titles = ? WHERE id = ?")->execute([$json, $portfolioId]);
    } catch (Exception $e) {
        error_log('[pfSaveSectionTitles] ' . $e->getMessage());
    }
}

/** Titres à appliquer : colonne DB, sinon données "live" du formulaire. */
function pfLoadSectionTitles(array $portfolio, array $data = []): array
{
    foreach ([$portfolio['section_titles'] ?? null, $data['section_titles'] ?? null] as $src) {
        if ($src === null || $src === '' || $src === []) continue;
        $c = pfSanitizeSectionTitles($src);
        if ($c) return $c;
    }
    return [];
}

// ------------------------------------------------------------
// Ordre des sections (blocs déplaçables du formulaire)
// ------------------------------------------------------------
// L'utilisateur peut monter / descendre les blocs du formulaire (ex : mettre la
// FAQ en premier). L'ordre choisi est stocké dans portfolios.section_order
// (JSON : ["faq","competences",...]) et appliqué sur le HTML rendu du modèle :
// les <section> et les liens de menu sont simplement remis dans cet ordre.
// Le bloc "Informations personnelles" (en-tête + À propos), le bloc Contact et le
// choix du modèle ne sont pas déplaçables. Aucun fichier de modèle n'est modifié.

/** Blocs déplaçables, dans l'ordre par défaut du formulaire => sections du modèle concernées. */
function pfOrderBlocks(): array
{
    return [
        'competences' => ['competences', 'langues'],  // un seul bloc de formulaire : compétences + langues
        'why'         => ['why'],
        'parcours'    => ['parcours'],                // formation + expérience = une seule section du site
        'projets'     => ['projets'],
        'services'    => ['services'],
        'offres'      => ['offres'],
        'temoignages' => ['temoignages'],
        'faq'         => ['faq'],
    ];
}

/** Ids HTML des sections d'un bloc (le bloc "parcours" n'est pas dans pfSectionDefs : id fixe). */
function pfOrderBlockIds(string $block): array
{
    $defs = pfSectionDefs();
    $ids = [];
    foreach ((pfOrderBlocks()[$block] ?? []) as $sk) {
        if ($sk === 'parcours') { $ids[] = ['parcours']; continue; }
        if (isset($defs[$sk])) $ids[] = $defs[$sk]['ids'];
    }
    return $ids; // liste de listes d'ids (une entrée par section)
}

function pfSectionOrderColumnReady($pdo = null): bool
{
    return true; // colonne créée par les migrations Laravel (plus d'ALTER TABLE à l'exécution)
}

/** Ne garde que des clés de blocs valides, sans doublon. Vide = ordre d'origine du modèle. */
function pfSanitizeSectionOrder($raw): array
{
    if (is_string($raw)) $raw = json_decode($raw, true);
    if (!is_array($raw)) return [];
    $valid = array_keys(pfOrderBlocks());
    $out = [];
    foreach ($raw as $k) {
        if (is_string($k) && in_array($k, $valid, true) && !in_array($k, $out, true)) $out[] = $k;
    }
    return $out;
}

function pfSaveSectionOrder(PDO $pdo, int $portfolioId, $rawOrder): void
{
    if ($portfolioId <= 0) return;
    try {
        if (!pfSectionOrderColumnReady($pdo)) return;
        $clean = pfSanitizeSectionOrder($rawOrder);
        $json  = $clean ? json_encode($clean) : null;
        $pdo->prepare("UPDATE portfolios SET section_order = ? WHERE id = ?")->execute([$json, $portfolioId]);
    } catch (Exception $e) {
        error_log('[pfSaveSectionOrder] ' . $e->getMessage());
    }
}

/** Ordre à appliquer : colonne DB, sinon données "live" du formulaire (aperçu). */
function pfLoadSectionOrder(array $portfolio, array $data = []): array
{
    foreach ([$portfolio['section_order'] ?? null, $data['section_order'] ?? null] as $src) {
        if ($src === null || $src === '' || $src === []) continue;
        $c = pfSanitizeSectionOrder($src);
        if ($c) return $c;
    }
    return [];
}

/** Ordre complet : l'ordre choisi, puis les blocs manquants dans l'ordre par défaut. */
function pfFullOrder(array $order): array
{
    $full = $order;
    foreach (array_keys(pfOrderBlocks()) as $k) if (!in_array($k, $full, true)) $full[] = $k;
    return $full;
}

/** Remet les <section> du modèle dans l'ordre choisi (permutation à l'intérieur des emplacements existants). */
function pfApplySectionOrder(string $html, array $order): string
{
    if (!$order) return $html;
    $rank = array_flip(pfFullOrder($order));
    $items = [];
    foreach (pfOrderBlocks() as $block => $_) {
        foreach (pfOrderBlockIds($block) as $idsOfSection) {
            $r = pfFindSectionRange($html, $idsOfSection);
            if ($r) $items[] = ['block' => $block, 's' => $r[0], 'e' => $r[1]];
        }
    }
    if (count($items) < 2) return $html;
    usort($items, fn($a, $b) => $a['s'] <=> $b['s']);
    // Écarte les doublons et les sections imbriquées (on ne déplace que des sections de même niveau)
    $slots = []; $lastEnd = -1;
    foreach ($items as $it) {
        if ($it['s'] < $lastEnd) continue;
        $slots[] = $it; $lastEnd = $it['e'];
    }
    if (count($slots) < 2) return $html;
    $wanted = $slots;
    usort($wanted, function ($a, $b) use ($rank) {
        $ra = $rank[$a['block']] ?? 99; $rb = $rank[$b['block']] ?? 99;
        return $ra === $rb ? $a['s'] <=> $b['s'] : $ra <=> $rb;
    });
    $out = ''; $pos = 0;
    foreach ($slots as $i => $slot) {
        $out .= substr($html, $pos, $slot['s'] - $pos);
        $out .= substr($html, $wanted[$i]['s'], $wanted[$i]['e'] - $wanted[$i]['s']);
        $pos = $slot['e'];
    }
    $out .= substr($html, $pos);
    return $out;
}

/** Remet aussi les liens de menu (ancres #id) dans le même ordre. Tolérant : en cas de doute, ne change rien. */
function pfApplyMenuOrder(string $html, array $order): string
{
    if (!$order) return $html;
    try {
        $rank = array_flip(pfFullOrder($order));
        $idToBlock = [];
        foreach (pfOrderBlocks() as $block => $_) {
            foreach (pfOrderBlockIds($block) as $ids) foreach ($ids as $id) $idToBlock[$id] = $block;
        }
        $re = '/<li\b[^>]*>\s*<a\b[^>]*\bhref=["\']#([\w-]+)["\'][^>]*>.*?<\/a>\s*<\/li>|<a\b[^>]*\bhref=["\']#([\w-]+)["\'][^>]*>.*?<\/a>/isu';
        if (!preg_match_all($re, $html, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) return $html;
        // Regroupe les liens consécutifs (séparés uniquement par des espaces) en "listes de menu"
        $runs = []; $cur = [];
        foreach ($m as $hit) {
            $id  = ($hit[1][1] ?? -1) >= 0 && $hit[1][0] !== '' ? $hit[1][0] : ($hit[2][0] ?? '');
            $txt = $hit[0][0]; $st = $hit[0][1]; $en = $st + strlen($txt);
            $isBtn = preg_match('/class\s*=\s*["\'][^"\']*(?:cta|btn|button)/i', $txt) === 1;
            $item = ['id' => $id, 's' => $st, 'e' => $en, 'btn' => $isBtn];
            if ($cur) {
                $last = end($cur);
                $gap = substr($html, $last['e'], $st - $last['e']);
                if (trim($gap) !== '' && !preg_match('/^(\s|<!--.*?-->)*$/s', $gap)) { $runs[] = $cur; $cur = []; }
            }
            $cur[] = $item;
        }
        if ($cur) $runs[] = $cur;

        $replacements = []; // [start, end, newText]
        foreach ($runs as $run) {
            $cand = [];
            foreach ($run as $i => $it) {
                if (!$it['btn'] && isset($idToBlock[$it['id']])) $cand[] = $i;
            }
            if (count($cand) < 2) continue;
            $sorted = $cand;
            usort($sorted, function ($a, $b) use ($run, $idToBlock, $rank) {
                $ra = $rank[$idToBlock[$run[$a]['id']]] ?? 99; $rb = $rank[$idToBlock[$run[$b]['id']]] ?? 99;
                return $ra === $rb ? $a <=> $b : $ra <=> $rb;
            });
            foreach ($cand as $k => $slotIdx) {
                $src = $run[$sorted[$k]];
                $dst = $run[$slotIdx];
                if ($src['s'] === $dst['s']) continue;
                $replacements[] = [$dst['s'], $dst['e'], substr($html, $src['s'], $src['e'] - $src['s'])];
            }
        }
        if (!$replacements) return $html;
        usort($replacements, fn($a, $b) => $a[0] <=> $b[0]);
        $out = ''; $pos = 0;
        foreach ($replacements as [$s0, $e0, $new]) {
            $out .= substr($html, $pos, $s0 - $pos) . $new;
            $pos = $e0;
        }
        $out .= substr($html, $pos);
        return $out;
    } catch (Throwable $e) {
        error_log('[pfApplyMenuOrder] ' . $e->getMessage());
        return $html;
    }
}

// ------------------------------------------------------------
// Titres de groupe dans les listes (type = 'titre')
// ------------------------------------------------------------

function pfIsSeparator($item): bool
{
    return is_array($item) && (($item['type'] ?? '') === 'titre');
}

/** À la sauvegarde : normalise les séparateurs, laisse les autres éléments intacts. */
function pfNormalizeSeparators($items): array
{
    if (!is_array($items)) return [];
    $out = [];
    foreach ($items as $it) {
        if (pfIsSeparator($it)) {
            $t = pfCleanText($it['titre'] ?? '', 120);
            $x = pfCleanText($it['texte'] ?? '', 600, true);
            if ($t === '' && $x === '') continue;
            $out[] = ['type' => 'titre', 'titre' => $t, 'texte' => $x];
        } else {
            $out[] = $it;
        }
    }
    return $out;
}

/** Retire les séparateurs (pour tout code qui ne doit voir que de vrais éléments : accueil, import CV…). */
function pfWithoutSeparators($items): array
{
    if (!is_array($items)) return [];
    return array_values(array_filter($items, fn($it) => !pfIsSeparator($it)));
}

/**
 * Sépare une liste en [éléments réels, séparateurs]. Chaque séparateur garde
 * l'index ('b') de l'élément réel AVANT lequel il doit apparaître.
 * Les séparateurs finaux (rien après) sont ignorés.
 */
function pfExtractSeparators($items): array
{
    $clean = []; $seps = [];
    if (!is_array($items)) return [[], []];
    foreach ($items as $it) {
        if (pfIsSeparator($it)) {
            $t = pfCleanText($it['titre'] ?? '', 120);
            $x = pfCleanText($it['texte'] ?? '', 600, true);
            if ($t === '' && $x === '') continue;
            $seps[] = ['b' => count($clean), 't' => $t, 'x' => $x];
        } else {
            $clean[] = $it;
        }
    }
    $n = count($clean);
    $seps = array_values(array_filter($seps, fn($s) => $s['b'] < $n));
    return [$clean, $seps];
}

/** Date du formulaire (AAAA-MM-JJ) en toutes lettres : « janv. 2017 » ; '' si elle n'est pas valide. */
function pfMois($v): string
{
    if (!is_string($v) || !preg_match('/^(\d{4})-(0[1-9]|1[0-2])/', $v, $m)) return '';
    return ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int)$m[2] - 1] . ' ' . $m[1];
}

/** Expériences : la période affichée par tous les modèles réunit les dates et la durée saisies (« janv. 2017 – janv. 2019 · 2 ans »). */
function pfPeriodes(array &$portfolio): void
{
    $l = $portfolio['experiences'] ?? null;
    if (is_string($l)) $l = json_decode($l, true);
    if (!is_array($l)) return;
    foreach ($l as &$x) {
        if (!is_array($x) || !empty($x['_periode'])) continue;
        $a = pfMois($x['date_debut'] ?? ''); $b = pfMois($x['date_fin'] ?? '');
        $p = $a !== '' && $b !== '' ? ($a === $b ? $a : "$a – $b") : ($a !== '' ? "Depuis $a" : ($b !== '' ? "Jusqu’à $b" : ''));
        $x['duree'] = implode(' · ', array_filter([$p, trim((string)($x['duree'] ?? ''))], 'strlen'));
        $x['_periode'] = true;
    }
    unset($x);
    $portfolio['experiences'] = $l;
}

/**
 * À appeler juste AVANT d'inclure le modèle. Retire les séparateurs des listes
 * (les modèles ne voient donc que de vrais éléments : numérotation, galeries et
 * scripts restent exactement comme avant) et prépare la personnalisation.
 * Les tableaux passés peuvent être plusieurs (ex : $portfolio, $data...).
 */
function pfPrepareCustom(array &$portfolio, array &$data, ?array &$extra1 = null, ?array &$extra2 = null): array
{
    $custom = ['titles' => [], 'groups' => [], 'order' => []];
    foreach ([&$portfolio, &$data, &$extra1, &$extra2] as &$arrX) {
        if (is_array($arrX)) pfPeriodes($arrX);
    }
    unset($arrX);
    try {
        // Aperçu en direct : les textes mis en forme arrivent dans le formulaire envoyé (form_data)
        $envoi = isset($_POST['form_data']) && is_string($_POST['form_data']) ? json_decode($_POST['form_data'], true) : null;
        $custom['riches'] = pfRichesNettoyer(is_array($envoi) && array_key_exists('textes_riches', $envoi)
            ? $envoi['textes_riches']
            : ($portfolio['textes_riches'] ?? $data['textes_riches'] ?? null));
        // Réglages de design (D-065) : ceux du formulaire envoyé pour l'aperçu en direct, sinon ceux enregistrés
        $custom['design'] = \App\Support\Portfolio\PortfolioDesign::sanitize(is_array($envoi) ? ($envoi['design_config'] ?? null) : ($portfolio['design_config'] ?? $data['design_config'] ?? null));
        $custom['titles'] = pfLoadSectionTitles($portfolio, $data);
        $custom['order']  = pfLoadSectionOrder($portfolio, $data);
        foreach (pfGroupableLists() as $gk => $field) {
            // Certains champs (témoignages, FAQ...) arrivent encore en JSON texte : on les décode
            foreach ([&$portfolio, &$data, &$extra1, &$extra2] as &$arr0) {
                if (is_array($arr0) && isset($arr0[$field]) && is_string($arr0[$field]) && ltrim($arr0[$field]) !== '' && ltrim($arr0[$field])[0] === '[') {
                    $dec = json_decode($arr0[$field], true);
                    if (is_array($dec)) $arr0[$field] = $dec;
                }
            }
            unset($arr0);
            $source = null;
            if (isset($portfolio[$field]) && is_array($portfolio[$field])) $source = $portfolio[$field];
            elseif (isset($data[$field]) && is_array($data[$field]))       $source = $data[$field];
            if ($source === null) continue;
            [$clean, $seps] = pfExtractSeparators($source);
            if (count($clean) !== count($source) || $seps) {
                $fields = [$field];
                if ($field === 'competences') $fields[] = 'expertises'; // alias utilisé par certains modèles
                foreach ($fields as $fld) {
                    foreach ([&$portfolio, &$data, &$extra1, &$extra2] as &$arr) {
                        if (is_array($arr) && isset($arr[$fld]) && is_array($arr[$fld])) $arr[$fld] = $clean;
                    }
                    unset($arr);
                }
            }
            if ($seps) {
                $titles = [];
                foreach ($clean as $it) $titles[] = pfItemMainText($gk, $it);
                $custom['groups'][$gk] = ['titles' => $titles, 'seps' => $seps];
            }
        }
        // Repères des textes mis en forme (après le retrait des séparateurs : mêmes rangs que dans le formulaire)
        if (!empty($custom['riches'])) {
            foreach ([&$portfolio, &$data, &$extra1, &$extra2] as &$arr1) {
                if (is_array($arr1)) pfRichesMarquer($arr1, $custom['riches']);
            }
            unset($arr1);
        }
    } catch (Throwable $e) {
        error_log('[pfPrepareCustom] ' . $e->getMessage());
    }
    return $custom;
}

// ------------------------------------------------------------
// Application sur le HTML rendu
// ------------------------------------------------------------

/** Plage [début, fin] de la <section id="..."> ; null si absente. */
function pfFindSectionRange(string $html, array $ids): ?array
{
    foreach ($ids as $id) {
        if (!preg_match('/<section\b[^>]*\bid=["\']' . preg_quote($id, '/') . '["\'][^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)) continue;
        $start = $m[0][1];
        $depth = 0;
        if (!preg_match_all('/<(\/?)section\b/i', $html, $tags, PREG_OFFSET_CAPTURE | PREG_SET_ORDER, $start)) continue;
        foreach ($tags as $t) {
            $depth += ($t[1][0] === '/') ? -1 : 1;
            if ($depth === 0) {
                $close = strpos($html, '>', $t[0][1]);
                return [$start, $close === false ? strlen($html) : $close + 1, 'section'];
            }
        }
    }
    return null;
}

/** Fenêtre autour d'un élément quelconque portant l'id (ex : bloc contact qui n'est pas une <section>). */
function pfFindWindowRange(string $html, array $ids, int $len = 5000): ?array
{
    foreach ($ids as $id) {
        if (preg_match('/<(?!a\b)[a-z0-9]+\b[^>]*\bid=["\']' . preg_quote($id, '/') . '["\'][^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
            return [$m[0][1], min(strlen($html), $m[0][1] + $len), 'window'];
        }
    }
    return null;
}

/** Position [début, fin] du CONTENU du titre principal dans [from, to). */
function pfFindHeadingInner(string $html, int $from, int $to): ?array
{
    $seg = substr($html, $from, $to - $from);
    if (!preg_match_all('/<(h[1-4]|div)\b([^>]*)>/i', $seg, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) return null;
    foreach ($m as $hit) {
        $tag   = strtolower($hit[1][0]);
        $attrs = $hit[2][0];
        if (!preg_match('/\bclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $attrs, $cm)) continue;
        $cls = ($cm[1] !== '' ? $cm[1] : ($cm[2] ?? ''));
        if ($tag[0] === 'h') {
            if (!preg_match('/title|head/i', $cls)) continue;
        } else {
            if (!preg_match('/(?:^|[\s-])(?:sec|section|s)-title(?:-[a-z])?(?:\s|$)|faq-side-title|contact-info-title/i', $cls)) continue;
        }
        $innerStart = $from + $hit[0][1] + strlen($hit[0][0]);
        $closeTag   = '</' . $tag . '>';
        $closePos   = stripos($html, $closeTag, $innerStart);
        if ($closePos === false || $closePos - $innerStart > 600) continue;
        $inner = substr($html, $innerStart, $closePos - $innerStart);
        if (preg_match('/<(?:div|section|h[1-6]|p|ul|li|form|button)\b/i', $inner)) continue;
        if (trim(strip_tags($inner)) === '') continue;
        return [$innerStart, $closePos];
    }
    return null;
}

/** Applique titres de sections + libellés de menu. */
function pfApplySectionTitles(string $html, array $titles): string
{
    $defs = pfSectionDefs();
    foreach ($titles as $key => $tt) {
        if (!isset($defs[$key])) continue;
        $def = $defs[$key];

        // 1) Titre principal de la section
        if (($tt['t'] ?? '') !== '') {
            $range = pfFindSectionRange($html, $def['ids']);
            if (!$range && $key === 'contact') $range = pfFindWindowRange($html, $def['ids']);
            if ($range) {
                $pos = pfFindHeadingInner($html, $range[0], $range[1]);
                if ($pos) {
                    $html = substr($html, 0, $pos[0])
                          . htmlspecialchars($tt['t'], ENT_QUOTES, 'UTF-8')
                          . substr($html, $pos[1]);
                }
            }
        }

        // 2) Libellé dans le menu (liens ancres simples uniquement, jamais les boutons)
        if (!empty($def['menu']) && ($tt['m'] ?? '') !== '') {
            $alt = implode('|', array_map(fn($i) => preg_quote($i, '/'), $def['ids']));
            $label = htmlspecialchars($tt['m'], ENT_QUOTES, 'UTF-8');
            $res = @preg_replace_callback(
                '/(<a\b[^>]*\bhref=["\']#(?:' . $alt . ')["\'][^>]*>)([^<]{1,60})(<\/a>)/iu',
                function ($mm) use ($label) {
                    if (preg_match('/class\s*=\s*["\'][^"\']*(?:cta|btn|button)/i', $mm[1])) return $mm[0];
                    $prefix = '';
                    if (preg_match('/^([^\p{L}\p{N}]+)/u', $mm[2], $pm)) $prefix = $pm[1]; // ex : "// "
                    return $mm[1] . $prefix . $label . $mm[3];
                },
                $html
            );
            if (is_string($res)) $html = $res;
        }
    }
    return $html;
}

/** Script (JS) qui insère les titres de groupe dans les listes. */
function pfGroupsScript(array $groups): string
{
    $cfg = [];
    foreach ($groups as $gk => $g) {
        $ids = pfGroupSectionIds((string)$gk);
        if (!$ids) continue;
        $cfg[$gk] = ['ids' => $ids, 'titles' => $g['titles'], 'seps' => $g['seps']];
    }
    if (!$cfg) return '';
    $json = json_encode(['groups' => $cfg], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if ($json === false) return '';
    $js = <<<'JS'
(function(){
try{
var el=document.getElementById('ph-groups-data'); if(!el) return;
var cfg=JSON.parse(el.textContent||'{}'), groups=cfg.groups||{};
function norm(s){return (s||'').replace(/\s+/g,' ').trim();}
function findSection(ids){for(var i=0;i<ids.length;i++){var s=document.getElementById(ids[i]);if(s&&s.tagName==='SECTION')return s;}return null;}
function nativeHeading(sec){
  var list=sec.querySelectorAll('h1,h2,h3,h4,div');
  for(var i=0;i<list.length;i++){
    var e=list[i], c=e.className; if(typeof c!=='string'||!c) continue;
    var ok=/^H[1-4]$/.test(e.tagName)?/title|head/i.test(c):/(^|[\s-])(sec|section|s)-title(-[a-z])?(\s|$)|faq-side-title/i.test(c);
    if(ok && !e.querySelector('div,p,ul,li')) return e;
  }
  return null;
}
function findTitleEl(sec, heading, t, after){
  if(!t) return null;
  var w=document.createTreeWalker(sec,NodeFilter.SHOW_TEXT,null,false);
  if(after) w.currentNode=after;
  var n;
  while((n=w.nextNode())){
    if(heading&&heading.contains(n)) continue;
    if(norm(n.nodeValue)===t && n.parentElement) return {el:n.parentElement,node:n};
  }
  return null;
}
function cardOf(tEl, otherEl, sec){
  var a=tEl;
  while(a&&a.parentElement&&a!==sec){
    if(a.parentElement.contains(otherEl)) return (a===sec)?null:a;
    a=a.parentElement;
  }
  return null;
}
function flowSafe(parent){
  var cs=window.getComputedStyle(parent), d=cs.display;
  if(d==='grid'||d==='block'||d==='flow-root') return true;
  if(d.indexOf('flex')>-1){
    if(cs.flexDirection.indexOf('column')===0) return true;
    if(cs.flexWrap!=='nowrap'){
      return !((cs.overflowX==='auto'||cs.overflowX==='scroll'||cs.overflowX==='hidden') && parent.scrollWidth>parent.clientWidth+2);
    }
    return false; /* ligne flex sans retour : carrousel */
  }
  return false;
}
function makeHeading(heading, sep){
  var wrap=document.createElement('div');
  wrap.className='ph-group-head'; wrap.setAttribute('data-ph-group','1');
  wrap.style.cssText='grid-column:1/-1;flex:0 0 100%;width:100%;max-width:100%;box-sizing:border-box;margin:40px 0 20px;text-align:inherit;position:relative;z-index:1';
  if(sep.t){
    var h=document.createElement(heading?heading.tagName:'h2');
    if(heading) h.className=heading.className.replace(/\breveal[\w-]*/g,'').replace(/\s+/g,' ').trim();
    h.textContent=sep.t; h.style.marginBottom=sep.x?'10px':'0'; h.style.marginTop='0';
    wrap.appendChild(h);
  }
  if(sep.x){
    var p=document.createElement('p');
    p.textContent=sep.x;
    p.style.cssText='margin:0;opacity:.85;line-height:1.7;max-width:72ch;white-space:pre-line;font-size:1rem;color:inherit';
    wrap.appendChild(p);
  }
  return wrap;
}
function makeBadge(sep){
  var b=document.createElement('div');
  b.className='ph-group-badge'; b.setAttribute('data-ph-group','1');
  b.textContent=sep.t||sep.x;
  b.style.cssText='display:inline-block;margin:0 0 8px;padding:3px 11px;border-radius:999px;font-size:.68rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;background:rgba(127,127,127,.2);color:inherit';
  return b;
}
function doGroup(g){
  var sec=findSection(g.ids); if(!sec) return;
  var heading=nativeHeading(sec);
  var els=[], nodes=[], last=null;
  for(var j=0;j<g.titles.length;j++){
    var r=findTitleEl(sec,heading,norm(g.titles[j]),last);
    if(r){els.push(r.el);nodes.push(r.node);last=r.node;} else {els.push(null);nodes.push(null);}
  }
  g.seps.forEach(function(sep){
    var j=sep.b, k=j;
    while(k<els.length && !els[k]) k++;            /* 1er élément réellement affiché à partir de j */
    if(k>=els.length) return;
    var ref=null;
    for(var a=k-1;a>=0;a--){ if(els[a]){ref=els[a];break;} }
    if(!ref){ for(var c=k+1;c<els.length;c++){ if(els[c]){ref=els[c];break;} } }
    var card=ref?cardOf(els[k],ref,sec):null;
    var seul=!ref&&heading;                          /* un seul élément dans la liste : le titre se place au-dessus d'elle */
    if(seul) card=cardOf(els[k],heading,sec);
    if(card && card.parentElement && (seul || card.parentElement!==sec) && flowSafe(card.parentElement)){
      card.parentElement.insertBefore(makeHeading(heading,sep),card);
    } else if(els[k] && els[k].parentElement){
      els[k].parentElement.insertBefore(makeBadge(sep),els[k]);   /* repli sûr : simple étiquette */
    }
  });
}
function run(){ Object.keys(groups).forEach(function(k){ try{doGroup(groups[k]);}catch(e){} }); }
if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',run); else run();
}catch(e){}
})();
JS;
    return '<script id="ph-groups-data" type="application/json">' . $json . '</script><script>' . $js . '</script>';
}

/**
 * Point d'entrée : applique la personnalisation sur le HTML rendu d'un modèle.
 * En cas de moindre problème, renvoie le HTML d'origine inchangé.
 */
require_once __DIR__ . '/portfolio_riche.php';

function pfApplyCustomization(string $html, array $custom): string
{
    if (!empty($custom['design']) && !empty($custom['modele'])) {
        try {
            $html = \App\Support\Portfolio\PortfolioDesign::apply($html, $custom['design'], (string)$custom['modele']);
        } catch (Throwable $e) {
            error_log('[PortfolioDesign] ' . $e->getMessage()); // le site s'affiche alors sans réglage
        }
    }
    $html = pfMotsLongs($html);
    $out = pfApplyCustomizationMarquee($html, $custom);
    return empty($custom['riches']) ? $out : pfRichesDemarquer($out);
}

/**
 * Un mot plus long que l'écran (24 lettres et plus) élargissait toute la page sur téléphone. Le style n'est ajouté que si un tel mot existe :
 * les autres portfolios restent exactement comme leur modèle les dessine.
 */
function pfMotsLongs(string $html): string
{
    if (!preg_match('/>[^<>]*\p{L}{24}/u', (string)preg_replace('~<(script|style)\b.*?</\1>~is', '', $html))) return $html;
    $style = '<style>:where(h1,h2,h3,h4,h5,p,li,blockquote,dd,dt,summary,button,a,span,strong,b){overflow-wrap:anywhere;min-width:0}'
        . 'body{overflow-wrap:anywhere}h1,h2,h3,h4{max-width:100%}.pj-c h3{font-size:clamp(20px,2.6vw,34px)!important}.pj-c>*,.pj>*{min-width:0;max-width:100%}@media(max-width:899px){.pj,.pj-s:not(.fixe) .pj-c{grid-template-columns:minmax(0,1fr)!important}}</style>';
    $p = stripos($html, '</head>');
    return $p === false ? $style . $html : substr($html, 0, $p) . $style . substr($html, $p);
}

function pfApplyCustomizationMarquee(string $html, array $custom): string
{
    // Mise en forme des textes (en dernier effet visible : elle ne dépend ni de l'ordre ni des titres)
    $html = pfRichesAppliquer($html, $custom['riches'] ?? []);
    if (empty($custom['titles']) && empty($custom['groups']) && empty($custom['order'])) return $html;
    try {
        $out = $html;
        // Ordre des sections et du menu : en premier (avant que les titres ne changent le texte des liens)
        if (!empty($custom['order'])) {
            $out = pfApplySectionOrder($out, $custom['order']);
            $out = pfApplyMenuOrder($out, $custom['order']);
        }
        if (!empty($custom['titles'])) $out = pfApplySectionTitles($out, $custom['titles']);
        if (!empty($custom['groups'])) {
            $script = pfGroupsScript($custom['groups']);
            if ($script !== '') {
                $p = strripos($out, '</body>');
                $out = ($p === false) ? $out . $script : substr($out, 0, $p) . $script . substr($out, $p);
            }
        }
        return (is_string($out) && $out !== '') ? $out : $html;
    } catch (Throwable $e) {
        error_log('[pfApplyCustomization] ' . $e->getMessage());
        return $html;
    }
}
