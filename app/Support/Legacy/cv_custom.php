<?php
// ============================================================
// config/cv_custom.php
// Personnalisation des sections d'un CV (titres + ordre), sur le même principe
// que les portfolios. Stockage : colonne cv.section_config (JSON) :
//   {"titles":{"experiences":"Parcours pro"},"order":["profil","formations",...]}
// Seuls les écarts par rapport au modèle sont enregistrés : un CV sans
// personnalisation s'affiche exactement comme avant.
// Appliqué pour l'instant au modèle « Classique ».
// ============================================================

/**
 * Dispositions des modèles : clé du modèle (nom de fichier sans .php) => sections dans l'ordre d'origine,
 * chacune avec son titre d'origine (propre au modèle) et sa zone d'affichage (col).
 * Zones : main (principale), side (latérale), left / right (colonnes gauche / droite),
 * top (en-tête pleine largeur), band (bandeau).
 */
function cvLayouts(): array
{
    return [
        'cvclassique' => [
            'profil' => ['label' => 'Profil professionnel', 'col' => 'main'],
            'experiences' => ['label' => 'Expériences professionnelles', 'col' => 'main'],
            'formations' => ['label' => 'Formations académiques', 'col' => 'main'],
            'certifications' => ['label' => 'Certifications', 'col' => 'main'],
            'competences' => ['label' => 'Compétences', 'col' => 'side'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'side'],
            'langues' => ['label' => 'Langues', 'col' => 'side'],
            'interets' => ['label' => 'Centres d\'intérêt', 'col' => 'side'],
            'references' => ['label' => 'Références professionnelles', 'col' => 'side'],
        ],
        'cvgray' => [
            'competences' => ['label' => 'Compétences', 'col' => 'side'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'side'],
            'langues' => ['label' => 'Langues', 'col' => 'side'],
            'interets' => ['label' => 'Centres d\'intérêt', 'col' => 'side'],
            'profil' => ['label' => 'Profil', 'col' => 'main'],
            'experiences' => ['label' => 'Expériences', 'col' => 'main'],
            'formations' => ['label' => 'Formation', 'col' => 'main'],
            'certifications' => ['label' => 'Certification', 'col' => 'main'],
            'references' => ['label' => 'Référence professionnelle', 'col' => 'main'],
        ],
        'cvgreen' => [
            'profil' => ['label' => 'Profil professionnel', 'col' => 'top'],
            'formations' => ['label' => 'Formations académiques', 'col' => 'left'],
            'langues' => ['label' => 'Langues', 'col' => 'left'],
            'references' => ['label' => 'Références professionnelles', 'col' => 'left'],
            'experiences' => ['label' => 'Expériences professionnelles', 'col' => 'right'],
            'competences' => ['label' => 'Compétences', 'col' => 'right'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'right'],
            'certifications' => ['label' => 'Certifications', 'col' => 'right'],
            'interets' => ['label' => 'Centres d\'intérêt', 'col' => 'right'],
        ],
        'cvmoderne' => [
            'competences' => ['label' => 'Compétences', 'col' => 'side'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'side'],
            'langues' => ['label' => 'Langues', 'col' => 'side'],
            'interets' => ['label' => 'Centres d\'intérêt', 'col' => 'side'],
            'profil' => ['label' => 'Profil professionnel', 'col' => 'main'],
            'experiences' => ['label' => 'Expériences professionnelles', 'col' => 'main'],
            'formations' => ['label' => 'Formations académiques', 'col' => 'main'],
            'competences_det' => ['label' => 'Compétences détaillées', 'col' => 'main'],
            'certifications' => ['label' => 'Certifications', 'col' => 'main'],
            'references' => ['label' => 'Références professionnelles', 'col' => 'main'],
        ],
        'cvnavy' => [
            'competences' => ['label' => 'Compétences', 'col' => 'side'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'side'],
            'langues' => ['label' => 'Langues', 'col' => 'side'],
            'interets' => ['label' => 'Centres d\'intérêt', 'col' => 'band'],
            'profil' => ['label' => 'À propos de moi', 'col' => 'main'],
            'formations' => ['label' => 'Formation', 'col' => 'main'],
            'experiences' => ['label' => 'Expérience professionnelle', 'col' => 'main'],
            'certifications' => ['label' => 'Certifications', 'col' => 'main'],
            'references' => ['label' => 'Références', 'col' => 'main'],
        ],
        'cvorange' => [
            'langues' => ['label' => 'Langues', 'col' => 'side'],
            'interets' => ['label' => 'Intérêts', 'col' => 'side'],
            'profil' => ['label' => 'Profil professionnel', 'col' => 'main'],
            'experiences' => ['label' => 'Expériences professionnelles', 'col' => 'main'],
            'formations' => ['label' => 'Formation', 'col' => 'main'],
            'competences' => ['label' => 'Compétences', 'col' => 'main'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'main'],
            'certifications' => ['label' => 'Certifications', 'col' => 'main'],
            'references' => ['label' => 'Références', 'col' => 'main'],
        ],
        'cvrouge' => [
            'profil' => ['label' => 'Profil', 'col' => 'top'],
            'competences' => ['label' => 'Compétences', 'col' => 'side'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'side'],
            'langues' => ['label' => 'Langues', 'col' => 'side'],
            'interets' => ['label' => 'Centres d\'intérêt', 'col' => 'side'],
            'references' => ['label' => 'Références', 'col' => 'side'],
            'experiences' => ['label' => 'Expériences professionnelles', 'col' => 'main'],
            'formations' => ['label' => 'Formation', 'col' => 'main'],
            'certifications' => ['label' => 'Certification', 'col' => 'main'],
        ],
        'cvteal' => [
            'competences' => ['label' => 'Compétences', 'col' => 'side'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'side'],
            'langues' => ['label' => 'Langues', 'col' => 'side'],
            'interets' => ['label' => 'Centres d\'intérêt', 'col' => 'side'],
            'profil' => ['label' => 'Profil', 'col' => 'main'],
            'formations' => ['label' => 'Éducation', 'col' => 'main'],
            'experiences' => ['label' => 'Expérience', 'col' => 'main'],
            'certifications' => ['label' => 'Certifications', 'col' => 'main'],
            'references' => ['label' => 'Références', 'col' => 'main'],
        ],
        'cvtwocol' => [
            'profil' => ['label' => 'Profil professionnel', 'col' => 'main'],
            'experiences' => ['label' => 'Expériences professionnelles', 'col' => 'main'],
            'formations' => ['label' => 'Formations académiques', 'col' => 'main'],
            'certifications' => ['label' => 'Certifications', 'col' => 'main'],
            'competences' => ['label' => 'Compétences', 'col' => 'side'],
            'logiciels' => ['label' => 'Logiciels', 'col' => 'side'],
            'langues' => ['label' => 'Langues', 'col' => 'side'],
            'interets' => ['label' => 'Centres d\'intérêt', 'col' => 'side'],
            'references' => ['label' => 'Références', 'col' => 'side'],
        ],
    ];
}

/** Clé de disposition d'un modèle à partir de son slug ou de son fichier (cv-classique, cvclassique.php…). */
function cvLayoutKey($slugOrFile): string
{
    $k = strtolower(preg_replace('/[^a-z0-9]/i', '', preg_replace('/\.php$/i', '', basename((string)$slugOrFile))));
    return isset(cvLayouts()[$k]) ? $k : '';
}

/** Sections d'un modèle : clé => ['label','col'] (modèle Classique par défaut). */
function cvSectionDefs(string $tpl = 'cvclassique'): array
{
    return cvLayouts()[$tpl] ?? cvLayouts()['cvclassique'];
}

/** Toutes les clés de section connues (tous modèles confondus). */
function cvAllSectionKeys(): array
{
    $keys = [];
    foreach (cvLayouts() as $lay) foreach (array_keys($lay) as $k) $keys[$k] = true;
    return array_keys($keys);
}

function cvCleanText($v, int $max): string
{
    if (!is_string($v)) return '';
    $v = strip_tags(str_replace("\0", '', $v));
    $v = trim(preg_replace('/\s+/u', ' ', $v));
    return function_exists('mb_substr') ? trim(mb_substr($v, 0, $max, 'UTF-8')) : trim(substr($v, 0, $max));
}

/** Nettoie la configuration reçue (tableau ou JSON) ; renvoie ['titles'=>[], 'order'=>[]] (vides = valeurs d'origine du modèle). */
function cvSanitizeSectionConfig($raw): array
{
    if (is_string($raw)) $raw = json_decode($raw, true);
    $out = ['titles' => [], 'order' => []];
    if (!is_array($raw)) return $out;
    $valid = cvAllSectionKeys();
    $ext = \App\Support\Cv\CvSections::sanitize($raw);          // styles, options, sections ajoutées…
    $orderValid = array_merge($valid, $ext['added'] ?? []);
    if (isset($raw['titles']) && is_array($raw['titles'])) {
        foreach ($valid as $k) {
            $t = cvCleanText($raw['titles'][$k] ?? '', 60);
            if ($t !== '') $out['titles'][$k] = $t;
        }
    }
    if (isset($raw['order']) && is_array($raw['order'])) {
        foreach ($raw['order'] as $k) {
            if (is_string($k) && in_array($k, $orderValid, true) && !in_array($k, $out['order'], true)) $out['order'][] = $k;
        }
    }
    return $out + $ext;
}

/** Lit la configuration d'un CV (ligne SQL ou tableau) — toujours valide. */
function cvLoadSectionConfig($cv): array
{
    $raw = is_array($cv) ? ($cv['section_config'] ?? null) : null;
    return cvSanitizeSectionConfig($raw);
}

/** Titre à afficher pour une section (titre personnalisé, sinon celui d'origine du modèle). */
function cvSectionTitle(array $cfg, string $key, string $default = ''): string
{
    return $cfg['titles'][$key] ?? $default;
}

/**
 * Clés d'une zone dans l'ordre choisi. $keys = sections de la zone dans l'ordre d'origine du modèle
 * (par défaut : disposition du modèle Classique). Les sections absentes de l'ordre enregistré
 * gardent leur place d'origine, à la suite.
 */
function cvSectionsOfColumn(array $cfg, string $col, ?array $keys = null): array
{
    if ($keys === null) {
        $keys = [];
        foreach (cvSectionDefs() as $k => $d) if ($d['col'] === $col) $keys[] = $k;
    }
    // Option « Section dans la barre latérale » : les sections natives déplacées laissent un EMPLACEMENT (mv:clé) ici ;
    // le petit script cv-section-move.js y déplace la section (sans script, elle reste à sa place d'origine).
    foreach (\App\Support\Cv\CvSections::incoming($col) as $k) if (!in_array($k, $keys, true)) $keys[] = $k;
    $order = array_values(array_filter($cfg['order'] ?? [], fn($k) => in_array($k, $keys, true)));
    foreach ($keys as $k) if (!in_array($k, $order, true)) $order[] = $k;
    return cvApplyPlacement($order, $cfg['place'] ?? []);
}

/**
 * Emplacement exact des sections (config « place » : clé → clé de la section qui la PRÉCÈDE, '' = tout en haut).
 * S'applique après l'ordre enregistré ; une section déplacée vers cette colonne est repérée par son emplacement « mv:clé ».
 * Une ancre absente de la colonne place la section en fin de colonne (jamais d'erreur, jamais de section perdue).
 *
 * @param list<string>          $order liste des clés de la colonne, dans l'ordre courant
 * @param array<string,string>  $place
 * @return list<string>
 */
function cvApplyPlacement(array $order, array $place): array
{
    $slot = static function (array $list, string $k): ?string {
        return in_array($k, $list, true) ? $k : (in_array('mv:' . $k, $list, true) ? 'mv:' . $k : null);
    };
    foreach ($place as $key => $after) {
        $mine = $slot($order, (string) $key);
        if ($mine === null) continue;                                   // cette section n'est pas dans cette colonne
        $order = array_values(array_diff($order, [$mine]));
        if ($after === '') { array_unshift($order, $mine); continue; }
        $anchor = $slot($order, (string) $after);
        if ($anchor === null) { $order[] = $mine; continue; }
        array_splice($order, (int) array_search($anchor, $order, true) + 1, 0, [$mine]);
    }
    return $order;
}

/** La colonne cv.section_config est créée par les migrations Laravel (plus d'ALTER TABLE à l'exécution). */
function cvSectionConfigColumnReady($pdo = null): bool
{
    return true;
}

/** Enregistre la personnalisation des sections d'un CV (titres + ordre) ; ne fait rien si le CV n'existe pas. */
function cvSaveSectionConfig($pdo, int $cvId, $raw): void
{
    if ($cvId <= 0) return;
    try {
        $clean = cvSanitizeSectionConfig($raw);
        $json  = array_filter($clean) ? json_encode(array_filter($clean), JSON_UNESCAPED_UNICODE) : null;
        \Illuminate\Support\Facades\DB::table('cv')->where('id', $cvId)->update(['section_config' => $json]);
    } catch (\Throwable $e) {
        error_log('[cvSaveSectionConfig] ' . $e->getMessage());
    }
}

/**
 * Retire les entrées vides d'une liste (carte ajoutée mais laissée blanche).
 * $mainKeys : champs dont au moins un doit être renseigné pour garder l'entrée
 * (le niveau, les cases à cocher, etc. ne comptent pas).
 */
function cvCleanItems($items, array $mainKeys): array
{
    if (!is_array($items)) return [];
    $out = [];
    foreach ($items as $it) {
        if (is_string($it)) { if (trim($it) !== '') $out[] = $it; continue; }
        if (!is_array($it)) continue;
        foreach ($mainKeys as $k) {
            if (isset($it[$k]) && is_string($it[$k]) && trim($it[$k]) !== '') { $out[] = $it; break; }
        }
    }
    return $out;
}

require_once __DIR__ . "/../Cv/helpers.php";
