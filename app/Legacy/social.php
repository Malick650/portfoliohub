<?php
// pages/utilisateur/social.php


// ══════════════════════════════════════════════════════════
// AUTH — Page accessible à TOUS (visiteurs + connectés)
// Le like nécessite un compte
// ══════════════════════════════════════════════════════════

$isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);

if ($isLoggedIn) {
    checkUserStillExists();
    if (isset($_SESSION['is_blocked']) && $_SESSION['is_blocked'] == 1) {
        ph_header('Location: ' . BASE_PATH . '/bloque');
        ph_exit();
    }
}

$user_id    = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;
$user_name  = $_SESSION['user_name']  ?? 'Visiteur';
$user_email = $_SESSION['user_email'] ?? '';

$user_avatar_url   = null;
$user_plan_id      = null;
$user_plan_name    = \App\Services\Billing\PlanService::nomDefaut();
$user_plan_display = mb_strtoupper($user_plan_name);
$plan_end_date     = null;
$jours_restants    = null;
$duree_jours       = null;
$premium_plan_id   = null;
$premium_plan_nom  = 'Premium';
$can_create_cv     = false;
$nb_notifs         = 0;
$nb_support_unread = 0;
$initials          = 'V';
$dynamicAppName    = APP_NAME;

try {
    $pdo = getDB();
    $dynamicAppName = getAppName($pdo);

    if ($isLoggedIn) {
        $stmtUser = $pdo->prepare("
            SELECT fullname, email, avatar_url, plan, plan_end_date, is_blocked
            FROM users WHERE id = ? LIMIT 1
        ");
        $stmtUser->execute([$user_id]);
        $dbUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if (!$dbUser) {
            // /logout n'accepte que POST : on déconnecte directement côté serveur puis on renvoie vers /login.
            \Illuminate\Support\Facades\Auth::logout();
            try {
                request()->session()->invalidate();
                request()->session()->regenerateToken();
            } catch (\Throwable $e) {}
            ph_header('Location: ' . BASE_PATH . '/login');
            ph_exit();
        }
        if ((int)($dbUser['is_blocked'] ?? 0) === 1) {
            ph_header('Location: ' . BASE_PATH . '/bloque');
            ph_exit();
        }

        $user_name       = $dbUser['fullname']      ?? $user_name;
        $user_email      = $dbUser['email']         ?? $user_email;
        $user_avatar_url = $dbUser['avatar_url']    ?? null;
        $user_plan_id    = $dbUser['plan']          ?? null;
        $plan_end_date   = $dbUser['plan_end_date'] ?? null;

        $stmtPlans = $pdo->query("SELECT id, nom, prix, duree_jours, nombre_portfolios_max FROM abonnements ORDER BY prix ASC");
        $allPlans  = $stmtPlans->fetchAll(PDO::FETCH_ASSOC);

        if (!empty($allPlans)) {
            $sortedByPrice = $allPlans;
            usort($sortedByPrice, fn($a, $b) => (float)$b['prix'] <=> (float)$a['prix']);
            $premium_plan_id  = $sortedByPrice[0]['id'];
            $premium_plan_nom = $sortedByPrice[0]['nom'];
        }

        if ($user_plan_id) {
            foreach ($allPlans as $plan) {
                if ($plan['id'] == $user_plan_id) {
                    $user_plan_name = \App\Services\Billing\PlanService::nomPour((int) $user_id);
                    $duree_jours    = (int)$plan['duree_jours'];
                    break;
                }
            }
        }

        $can_create_cv = ($user_plan_id !== null && $premium_plan_id !== null && (int)$user_plan_id === (int)$premium_plan_id);

        if ($plan_end_date && $duree_jours > 0) {
            $jours_restants = (int)ceil((strtotime($plan_end_date) - time()) / 86400);
            if ($jours_restants <= 0) {
                ph_header('Location: ' . BASE_PATH . '/utilisateur/abonnement?expired=1');
                ph_exit();
            }
        }

        $stmtN = $pdo->prepare("SELECT COUNT(*) FROM portfolio_notifications WHERE user_id = ? AND is_read = 0");
        $stmtN->execute([$user_id]);
        $nb_notifs = (int)$stmtN->fetchColumn();
        try {
            $stmtSup = $pdo->prepare("SELECT COUNT(*) FROM support_messages WHERE user_id = ? AND sender = 'admin' AND is_read = 0");
            $stmtSup->execute([$user_id]);
            $nb_support_unread = (int)$stmtSup->fetchColumn();
        } catch (Exception $e) {}

    } // end isLoggedIn

} catch (Exception $e) {
    // Continuer même si DB error pour un visiteur
}

$initials = '';
foreach (explode(' ', $user_name) as $p) {
    if (!empty($p)) $initials .= mb_strtoupper(mb_substr($p, 0, 1));
}
$initials = mb_substr($initials, 0, 2) ?: ($isLoggedIn ? 'U' : 'V');
$user_plan_display = strtoupper($user_plan_name);

// ══════════════════════════════════════════════════════════
// EXTRACTION COULEURS TEMPLATE
// ══════════════════════════════════════════════════════════
function social_extractTemplateColors(string $filePath): array
{
    $defaults = [
        'primary'   => '#667eea',
        'secondary' => '#764ba2',
        'heroBg'    => 'linear-gradient(135deg,#667eea,#764ba2)',
        'pillBg'    => 'rgba(102,126,234,.12)',
        'bodyBg'    => '#f4f3ff',
        'cardBg'    => '#ffffff',
    ];
    if (!$filePath || !file_exists($filePath)) return $defaults;
    $content = @file_get_contents($filePath);
    if (!$content) return $defaults;
    if (!preg_match('/:root\s*\{([^}]+)\}/s', $content, $m)) return $defaults;
    $rootBlock = $m[1];
    $colors    = $defaults;
    if (preg_match('/--primary\s*:\s*([^;]+);/',   $rootBlock, $m)) $colors['primary']   = trim($m[1]);
    if (preg_match('/--secondary\s*:\s*([^;]+);/', $rootBlock, $m)) $colors['secondary'] = trim($m[1]);
    if (preg_match('/--grad\s*:\s*([^;]+);/',      $rootBlock, $m)) $colors['heroBg']    = trim($m[1]);
    if (preg_match('/--bg\s*:\s*([^;]+);/',        $rootBlock, $m)) $colors['bodyBg']    = trim($m[1]);
    if (preg_match('/--card\s*:\s*([^;]+);/',      $rootBlock, $m)) $colors['cardBg']    = trim($m[1]);
    if (preg_match('/#([0-9a-fA-F]{6})/', $colors['primary'], $m)) {
        $r = hexdec(substr($m[1], 0, 2));
        $g = hexdec(substr($m[1], 2, 2));
        $b = hexdec(substr($m[1], 4, 2));
        $colors['pillBg'] = "rgba($r,$g,$b,.12)";
    }
    return $colors;
}

$templateColorCache = [];
function getTemplateColorsCached(string $fp, array &$cache): array
{
    if (!isset($cache[$fp])) $cache[$fp] = social_extractTemplateColors($fp);
    return $cache[$fp];
}

// ══════════════════════════════════════════════════════════
// PARAMÈTRES
// ══════════════════════════════════════════════════════════
$isAjax   = isset($_GET['ajax']) && $_GET['ajax'] == '1';
$search   = trim($_GET['q']     ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$tri      = in_array($_GET['tri'] ?? '', ['vues', 'recents'], true) ? $_GET['tri'] : 'aimes';
$per_page = 12;
$offset   = ($page - 1) * $per_page;

$portfolios  = [];
$total_count = 0;
$total_pages = 1;

// ── Fonction de récupération ──────────────────────────────
function fetchPortfolios(object $pdo, int $user_id, string $search, int $per_page, int $offset, array &$tplCache, string $tri = 'aimes'): array
{
    // Un portfolio est visible dans le fil social si est_publie = 1 ET :
    //   - il a un paiement success (plan gratuit), OU
    //   - son propriétaire a un plan payant (prix > 0) — publication directe sans paiement
    $baseWhere = "p.est_publie = 1 AND (
        (SELECT COUNT(*) FROM paiement pm2 WHERE pm2.portfolio_id = p.id AND pm2.statut = 'success') > 0
        OR
        EXISTS (SELECT 1 FROM users u JOIN abonnements a ON a.id = u.plan WHERE u.id = p.user_id AND COALESCE(a.prix, 0) > 0)
    )
    AND EXISTS (SELECT 1 FROM users ub WHERE ub.id = p.user_id AND ub.is_active = 1 AND ub.is_blocked = 0)
    AND NOT EXISTS (SELECT 1 FROM settings sx WHERE sx.setting_key = CONCAT('notif_prefs_', p.user_id) AND sx.setting_value LIKE '%\"explorer\":false%')" . adminDisabledSql($pdo, 'portfolios', 'p'); // exclut les portfolios désactivés par l'admin

    $params    = [$user_id, $user_id];
    $cntParams = [];

    if ($search !== '') {
        $s = '%' . $search . '%';
        $searchCond = " AND (
            CONCAT(p.prenom,' ',p.nom) COLLATE utf8mb4_general_ci LIKE ?
            OR p.titre                 COLLATE utf8mb4_general_ci LIKE ?
            OR p.localisation          COLLATE utf8mb4_general_ci LIKE ?
        )";
        $where     = $baseWhere . $searchCond;
        $cntWhere  = $baseWhere . $searchCond;
        $params    = [$user_id, $user_id, $s, $s, $s];
        $cntParams = [$s, $s, $s];
    } else {
        $where    = $baseWhere;
        $cntWhere = $baseWhere;
    }

    $ordre = ['vues' => 'nb_visites DESC', 'recents' => 'p.created_at DESC', 'aimes' => 'nb_likes DESC, nb_visites DESC'][$tri];

    // Note: $user_id may be 0 for visitors — CASE WHEN handles this
    $stmtCount = $pdo->prepare("SELECT COUNT(DISTINCT p.id) FROM portfolios p WHERE $cntWhere");
    $stmtCount->execute($cntParams);
    $total = (int)$stmtCount->fetchColumn();

    $sql = "
        SELECT
            p.id, p.slug, p.prenom, p.nom, p.titre, p.localisation,
            p.photo_path, (SELECT u.avatar_url FROM users u WHERE u.id = p.user_id) AS avatar_url, p.competences, p.created_at, p.user_id AS owner_id,
            t.file_path AS template_file,
            COALESCE((SELECT COUNT(*) FROM portfolio_visites  v WHERE v.portfolio_id = p.id), 0) AS nb_visites,
            COALESCE((SELECT COUNT(*) FROM portfolio_likes    l WHERE l.portfolio_id = p.id), 0) AS nb_likes,
            CASE WHEN ? > 0 THEN (SELECT COUNT(*) FROM portfolio_likes l2 WHERE l2.portfolio_id = p.id AND l2.user_id = ?) ELSE 0 END AS user_liked
        FROM portfolios p
        LEFT JOIN templates t ON t.id = p.template_id
        WHERE $where
        GROUP BY p.id
        ORDER BY $ordre, p.id DESC
        LIMIT $per_page OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$pf) {
        $pf['competences'] = json_decode($pf['competences'] ?? '[]', true) ?: [];
        // Les catégories (titres de regroupement) ne sont pas des compétences
        $pf['competences'] = array_values(array_filter($pf['competences'], fn($c) => !(is_array($c) && ($c['type'] ?? '') === 'titre')));
        $fp = !empty($pf['template_file']) ? resource_path('views/portfolio/templates/' . pathinfo($pf['template_file'], PATHINFO_FILENAME) . '.php') : '';
        $pf['_colors'] = getTemplateColorsCached($fp, $tplCache);
    }
    unset($pf);

    return ['rows' => $rows, 'total' => $total];
}

try {
    $result      = fetchPortfolios($pdo, $user_id, $search, $per_page, $offset, $templateColorCache, $tri);
    $portfolios  = $result['rows'];
    $total_count = $result['total'];
    $total_pages = max(1, (int)ceil($total_count / $per_page));
} catch (Exception $e) {
    if ($isAjax) {
        ph_header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'DB error']);
        ph_exit();
    }
}

// ── Réponse JSON pour live search ────────────────────────
if ($isAjax) {
    ph_header('Content-Type: application/json; charset=utf-8');
    $cards = [];
    foreach ($portfolios as $pf) {
        $fullname  = trim($pf['prenom'] . ' ' . $pf['nom']);
        $initials2 = mb_strtoupper(mb_substr($pf['prenom'] ?? 'P', 0, 1) . mb_substr($pf['nom'] ?? 'H', 0, 1));
        $c         = $pf['_colors'];
        $photoUrl  = html_entity_decode(social_photo($pf));   // JSON : adresse brute, échappée par buildCard()
        $skills = array_slice($pf['competences'], 0, 3);
        $more   = max(0, count($pf['competences']) - 3);
        $cards[] = [
            'id'      => $pf['id'],
            'slug'    => $pf['slug'],
            'fullname'=> $fullname,
            'initials'=> $initials2,
            'titre'   => $pf['titre'] ?: 'Portfolio professionnel',
            'loc'     => $pf['localisation'] ?? '',
            'skills'  => $skills,
            'more'    => $more,
            'views'   => (int)$pf['nb_visites'],
            'likes'   => (int)$pf['nb_likes'],
            'liked'   => (int)$pf['user_liked'] > 0,
            'own'     => ($pf['owner_id'] == $user_id),
            'photo'   => $photoUrl,
            'heroBg'  => $c['heroBg'],
            'primary' => $c['primary'],
            'pillBg'  => $c['pillBg'],
        ];
    }
    echo json_encode([
        'success'     => true,
        'cards'       => $cards,
        'total'       => $total_count,
        'total_pages' => $total_pages,
        'page'        => $page,
    ]);
    ph_exit();
}

// ── Photo d'une carte (21/12/2026, D-055) : chemin avec ou sans « / » en tête (avant : « //uploads/… », image cassée),
//    adresse complète acceptée, repli sur la photo du compte. Renvoie une adresse déjà échappée, ou ''.
function social_photo(array $pf): string {
        foreach ([$pf['photo_path'] ?? '', $pf['avatar_url'] ?? ''] as $p) {
            $p = trim((string) $p);
            if ($p === '') { continue; }
            // même règle que la page publique du portfolio : on fait confiance au chemin enregistré (forme canonique « uploads/… »),
            // sans exiger que le fichier soit sur ce serveur ; si l'image ne se charge pas, la carte affiche les initiales (onerror).
            $n = \App\Services\MediaStore::normalize($p);
            if ($n !== null) { return htmlspecialchars(BASE_PATH . '/' . $n); }
            if (preg_match('#^https?://#i', $p)) { return htmlspecialchars($p); }
            $rel = ltrim($p, '/');
            if ($rel !== '' && !str_contains($rel, '..')) { return htmlspecialchars(BASE_PATH . '/' . $rel); }
        }
        return '';
}

// ── Fonctions de rendu HTML (PHP) ────────────────────────
function renderCard(array $d): string
{
    $bp      = defined('BASE_PATH') ? BASE_PATH : '';
    $id      = (int)$d['id'];
    $slug    = htmlspecialchars($d['slug']);
    $name    = htmlspecialchars($d['fullname'] ?: 'Profil');
    $init    = htmlspecialchars($d['initials']);
    $titre   = htmlspecialchars($d['titre']);
    $loc     = htmlspecialchars($d['loc']);
    $heroBg  = $d['heroBg'];
    $primary = $d['primary'];
    $pillBg  = $d['pillBg'];
    $liked   = $d['liked']  ? 'liked' : '';
    $isOwn   = $d['own'];
    $views   = number_format((int)$d['views'], 0, ',', '\u{202F}');
    $likes   = (int)$d['likes'];
    $photo   = $d['photo'];

    $avatar = $photo
        ? "<img src=\"{$photo}\" alt=\"\" loading=\"lazy\">"
        : $init;

    $skillsHtml = '';
    foreach ($d['skills'] as $sk) {
        $skLabel = is_array($sk) ? ($sk['nom'] ?? '') : $sk;
        if ($skLabel === '' || $skLabel === null) continue;
        $s = htmlspecialchars((string)$skLabel);
        $skillsHtml .= "<span class=\"sk-pill\" style=\"background:{$pillBg};color:{$primary};border:1px solid {$primary}22\">{$s}</span>";
    }
    if ($d['more'] > 0) $skillsHtml .= "<span class=\"sk-more\">+{$d['more']}</span>";
    if (!$skillsHtml)   $skillsHtml  = '<span style="font-size:.875rem;color:var(--text-3);font-style:italic">Aucune compétence</span>';

    $locHtml = $loc ? "<div class=\"pf-card-loc\"><svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\"><path d=\"M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z\"/><circle cx=\"12\" cy=\"10\" r=\"3\"/></svg>{$loc}</div>" : '';

    $likeOnClick = $isOwn ? '' : "onclick=\"toggleLike({$id})\"";
    $likeDisable = $isOwn ? 'disabled title="Votre propre portfolio"' : "title=\"" . ($liked ? 'Retirer le j’aime' : 'J’aime') . "\"";
    // Compétences (21/12/2026, D-055) : une ligne discrète « A · B · C », noms courts (sans émoji ni précisions entre parenthèses)
    $noms = [];
    foreach ($d['skills'] as $sk) {
        $lab = is_array($sk) ? ($sk['nom'] ?? '') : $sk;
        $lab = trim(preg_replace(['/^[^\p{L}\p{N}]+/u', '/\s*[\(\[].*$/u'], '', (string) $lab));
        if ($lab !== '' && !in_array($lab, $noms, true)) { $noms[] = $lab; }
        if (count($noms) >= 3) { break; }
    }
    $tags = implode('', array_map(fn ($n) => '<span>' . htmlspecialchars($n) . '</span>', array_slice($noms, 0, 2)));
    $shot = "<span class=\"sc-mono\">{$init}</span>" . ($photo ? "<img src=\"{$photo}\" alt=\"\" loading=\"lazy\" onerror=\"this.remove()\">" : '');
    $lieu = $loc ? "<p class=\"sc-loc\"><svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z\"/><circle cx=\"12\" cy=\"10\" r=\"3\"/></svg><span>{$loc}</span></p>" : '';
    $vous = $isOwn ? '<span class="sc-vous">Vous</span>' : '';

    // Carte (D-095) : photo cadrée sur le visage, identité, puis une seule ligne d'actions ; le même balisage est produit par buildCard() (vue social.php).
    return "
<article class=\"sc-card\" id=\"card-{$id}\" style=\"--sc-accent:{$primary}\">
  <button type=\"button\" class=\"sc-shot\" onclick=\"openPortfolioPreview('{$bp}/portfolio/{$slug}', '{$slug}')\" aria-label=\"Voir le portfolio de {$name}\">{$shot}</button>
  <div class=\"sc-info\">
    <div class=\"sc-who\"><b>{$name}</b>{$vous}</div>
    <p class=\"sc-role\">{$titre}</p>
    {$lieu}
    <div class=\"sc-skills\">{$tags}</div>
  </div>
  <div class=\"sc-stats\">
    <button type=\"button\" class=\"sc-like {$liked}\" id=\"like-btn-{$id}\" {$likeOnClick} {$likeDisable} aria-label=\"J’aime\" aria-pressed=\"" . ($liked ? 'true' : 'false') . "\"><svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z\"/></svg><span class=\"like-val-{$id}\">{$likes}</span></button>
    <span class=\"sc-views\" title=\"Vues\"><svg viewBox=\"0 0 24 24\" aria-hidden=\"true\"><path d=\"M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z\"/><circle cx=\"12\" cy=\"12\" r=\"3\"/></svg>{$views}</span>
    <button type=\"button\" class=\"sc-open\" onclick=\"openPortfolioPreview('{$bp}/portfolio/{$slug}', '{$slug}')\">Voir</button>
  </div>
</article>";
}

function renderPagination(int $page, int $total_pages, string $search): string
{
    if ($total_pages <= 1) return '';
    $qStr = ($search !== '' ? '&q=' . urlencode($search) : '') . (in_array($_GET['tri'] ?? '', ['vues', 'recents'], true) ? '&tri=' . $_GET['tri'] : '');
    $html = '<div class="pagination">';
    $html .= "<a href=\"?page=" . ($page-1) . $qStr . "\" class=\"page-btn " . ($page <= 1 ? 'disabled' : '') . "\" data-page=\"" . ($page-1) . "\">
        <svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2.5\" width=\"14\" height=\"14\"><polyline points=\"15 18 9 12 15 6\"/></svg></a>";
    for ($i = 1; $i <= $total_pages; $i++) {
        if ($i === 1 || $i === $total_pages || abs($i - $page) <= 1) {
            $html .= "<a href=\"?page={$i}{$qStr}\" class=\"page-btn " . ($i == $page ? 'active' : '') . "\" data-page=\"{$i}\">{$i}</a>";
        } elseif (abs($i - $page) === 2) {
            $html .= '<span class="page-dots">…</span>';
        }
    }
    $html .= "<a href=\"?page=" . ($page+1) . $qStr . "\" class=\"page-btn " . ($page >= $total_pages ? 'disabled' : '') . "\" data-page=\"" . ($page+1) . "\">
        <svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2.5\" width=\"14\" height=\"14\"><polyline points=\"9 18 15 12 9 6\"/></svg></a>";
    $html .= '</div>';
    return $html;
}

return get_defined_vars();
