<?php

// pages/admin/dashboard.php

if (!isset($_SESSION['user_id'])) { ph_header('Location: ' . BASE_PATH . '/login'); ph_exit(); }

$admin_id    = (int)$_SESSION['user_id'];
$admin_name  = $_SESSION['user_name']  ?? 'Admin';
$admin_email = $_SESSION['user_email'] ?? '';

$dynamicAppName = APP_NAME;

// ── Permissions ─────────────────────────────────────────────
$GLOBALS['adminPermissions'] = [];
$GLOBALS['adminHasAllPerms'] = true;

if (!function_exists('adminCan')) {
    function adminCan(string $perm): bool {
        if ($GLOBALS['adminHasAllPerms'] ?? true) return true;
        return in_array($perm, $GLOBALS['adminPermissions'] ?? [], true);
    }
}

$admin_prenom   = explode(' ', $admin_name)[0];
$admin_initials = strtoupper(
    substr($admin_prenom, 0, 1) .
    (strpos($admin_name, ' ') !== false ? substr(strrchr($admin_name, ' '), 1, 1) : '')
);
$admin_avatar_url = null;

$totalUsers = $activeUsers = $inactiveUsers = $blockedUsers = $newToday = 0;
$totalPortfolios = $totalCVs = $totalRevenue = $totalTemplates = 0;
$recentUsers = $recentPayments = [];
$nb_notifs_support = $nb_notifs_payments = $nb_notifs_total = 0;
$modeStats = [
    'sandbox' => ['count' => 0, 'total' => 0.0],
    'live'    => ['count' => 0, 'total' => 0.0],
];

try {
    $pdo = getDB();

    // Nom appli
    try {
        $nr = $pdo->query("SELECT setting_value FROM settings WHERE setting_key='app_name' LIMIT 1")->fetch();
        if ($nr && !empty($nr['setting_value'])) $dynamicAppName = $nr['setting_value'];
    } catch(Exception $e){}

    // ── Permissions depuis la DB ──────────────────────────────
    try {
        $permStmt = $pdo->prepare("SELECT permission FROM admin_permissions WHERE admin_id=?");
        $permStmt->execute([$admin_id]);
        $permRows = $permStmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($permRows)) {
            $GLOBALS['adminHasAllPerms'] = false;
            $GLOBALS['adminPermissions'] = $permRows;
        }
    } catch(Exception $e){}

    // ── Bloquer l'accès si pas de permission 'dashboard' ─────
    if (!adminCan('dashboard')) {
        // Rediriger vers la première page autorisée
        $redirectMap = [
            'users'           => BASE_PATH . '/admin/users',
            'portfolios'      => BASE_PATH . '/admin/portfolios',
            'templates'       => BASE_PATH . '/admin/templates',
            'cv-templates'    => BASE_PATH . '/admin/cv-templates',
            'payment-methods' => BASE_PATH . '/admin/payment-methods',
            'payment-history' => BASE_PATH . '/admin/payment-history',
            'subscriptions'   => BASE_PATH . '/admin/subscriptions',
            'diffusion'       => BASE_PATH . '/admin/diffusion',
            'offres-emploi'   => BASE_PATH . '/admin/offres-emploi',
            'support'         => BASE_PATH . '/admin/support',
            'settings'        => BASE_PATH . '/admin/settings',
        ];
        foreach ($redirectMap as $perm => $url) {
            if (adminCan($perm)) {
                ph_header('Location: ' . $url);
                ph_exit();
            }
        }
        // Aucune permission → settings (changement de mot de passe)
        ph_header('Location: ' . BASE_PATH . '/admin/settings');
        ph_exit();
    }

    // Avatar admin
    $stmtAdmin = $pdo->prepare("SELECT fullname, email, avatar_url FROM users WHERE id = ? LIMIT 1");
    $stmtAdmin->execute([$admin_id]);
    $dbAdmin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);
    if ($dbAdmin) {
        $admin_name       = $dbAdmin['fullname']  ?? $admin_name;
        $admin_email      = $dbAdmin['email']      ?? $admin_email;
        $admin_avatar_url = $dbAdmin['avatar_url'] ?? null;
        $admin_prenom     = explode(' ', $admin_name)[0];
        $admin_initials   = strtoupper(
            substr($admin_prenom, 0, 1) .
            (strpos($admin_name, ' ') !== false ? substr(strrchr($admin_name, ' '), 1, 1) : '')
        );
    }

    // Stats utilisateurs
    $row = $pdo->query("
        SELECT
            COUNT(*)                                                           AS total,
            SUM(CASE WHEN is_active=1 AND is_blocked=0 THEN 1 ELSE 0 END)    AS actifs,
            SUM(CASE WHEN is_active=0 THEN 1 ELSE 0 END)                     AS inactifs,
            SUM(CASE WHEN is_blocked=1 THEN 1 ELSE 0 END)                    AS bloques,
            SUM(CASE WHEN DATE(created_at)=CURDATE() THEN 1 ELSE 0 END)      AS new_today
        FROM users
    ")->fetch(PDO::FETCH_ASSOC);
    $totalUsers    = (int)($row['total']     ?? 0);
    $activeUsers   = (int)($row['actifs']    ?? 0);
    $inactiveUsers = (int)($row['inactifs']  ?? 0);
    $blockedUsers  = (int)($row['bloques']   ?? 0);
    $newToday      = (int)($row['new_today'] ?? 0);

    // Portfolios/CV rattachés à un utilisateur existant uniquement : la
    // suppression d'un compte (avant ce correctif) pouvait laisser des lignes
    // orphelines qui gonflaient artificiellement ces totaux.
    $totalPortfolios = (int)$pdo->query("SELECT COUNT(*) FROM portfolios p INNER JOIN users u ON u.id = p.user_id")->fetchColumn();
    try { $totalCVs = (int)$pdo->query("SELECT COUNT(*) FROM cv c INNER JOIN users u ON u.id = c.user_id")->fetchColumn(); } catch(Exception $e){}
    $totalTemplates  = (int)$pdo->query("SELECT COUNT(*) FROM templates")->fetchColumn();

    try { $rev1 = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiement WHERE statut='success'")->fetchColumn(); } catch(Exception $e){ $rev1=0; }
    try { $rev2 = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiement_cv WHERE statut='success'")->fetchColumn(); } catch(Exception $e){ $rev2=0; }
    try { $rev3 = (float)$pdo->query("SELECT COALESCE(SUM(montant),0) FROM paiements WHERE statut='succes'")->fetchColumn(); } catch(Exception $e){ $rev3=0; }
    $totalRevenue = $rev1 + $rev2 + $rev3;

    // ── Répartition des paiements réussis par mode (Sandbox / Live) ───────
    // Agrège les 3 tables de paiement (portfolio, CV, abonnement). Les
    // anciens paiements portfolio/CV enregistrés avant l'ajout de la
    // colonne "mode" n'ont pas de mode connu et ne sont comptés dans
    // aucune des deux catégories (plutôt que d'être classés à tort).
    $modeStats = [
        'sandbox' => ['count' => 0, 'total' => 0.0],
        'live'    => ['count' => 0, 'total' => 0.0],
    ];
    $modeSources = [
        ['table' => 'paiement',    'statut' => 'success'],
        ['table' => 'paiement_cv', 'statut' => 'success'],
        ['table' => 'paiements',   'statut' => 'succes'],
    ];
    foreach ($modeSources as $src) {
        try {
            $stmtMode = $pdo->prepare("SELECT mode, COUNT(*) AS cnt, COALESCE(SUM(montant),0) AS tot FROM `{$src['table']}` WHERE statut = ? GROUP BY mode");
            $stmtMode->execute([$src['statut']]);
            foreach ($stmtMode->fetchAll(PDO::FETCH_ASSOC) as $mRow) {
                $mKey = strtolower(trim((string)($mRow['mode'] ?? '')));
                if ($mKey === 'sandbox' || $mKey === 'live') {
                    $modeStats[$mKey]['count'] += (int)$mRow['cnt'];
                    $modeStats[$mKey]['total'] += (float)$mRow['tot'];
                }
            }
        } catch (Exception $e) {
            // Table ou colonne "mode" indisponible : on ignore cette source.
        }
    }

    $nb_notifs_support = (int)$pdo->query("SELECT COUNT(*) FROM support_messages WHERE sender='user' AND is_read=0")->fetchColumn();

    try {
        /* DDL gere par les migrations */
        $nb_notifs_payments = (int)$pdo->query("SELECT COUNT(*) FROM admin_payment_notifications WHERE is_read=0")->fetchColumn();
    } catch(Exception $e){ $nb_notifs_payments = 0; }
    $nb_notifs_total = $nb_notifs_support + $nb_notifs_payments;

    $recentUsers = $pdo->query("
        SELECT id, fullname, email, auth_method, is_active, is_blocked, avatar_url, created_at
        FROM users ORDER BY created_at DESC LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($recentUsers as &$u) {
        $u['initials'] = strtoupper(substr($u['fullname'] ?: $u['email'], 0, 1));
        $diff = time() - strtotime($u['created_at']);
        if ($diff < 3600)      $u['time_ago'] = 'Il y a ' . floor($diff/60) . ' min';
        elseif ($diff < 86400) $u['time_ago'] = 'Il y a ' . floor($diff/3600) . 'h';
        else                   $u['time_ago'] = date('d/m/Y', strtotime($u['created_at']));
    }
    unset($u);

    $recentPayments = [];
    try {
        $rp = [];
        try { $rows = $pdo->query("SELECT p.id,p.montant,p.statut,'portfolio' as type,p.created_at,u.fullname,u.email,u.avatar_url AS u_avatar FROM paiement p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC); foreach($rows as $r){$r['type_label']='Portfolio';$rp[]=$r;} } catch(Exception $e){}
        try { $rows = $pdo->query("SELECT p.id,p.montant,p.statut,'cv' as type,p.created_at,u.fullname,u.email,u.avatar_url AS u_avatar FROM paiement_cv p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC); foreach($rows as $r){$r['type_label']='CV';$rp[]=$r;} } catch(Exception $e){}
        try { $rows = $pdo->query("SELECT p.id,p.montant,CASE p.statut WHEN 'succes' THEN 'success' ELSE p.statut END as statut,'abonnement' as type,p.created_at,u.fullname,u.email,u.avatar_url AS u_avatar FROM paiements p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC); foreach($rows as $r){$r['type_label']='Abonnement';$rp[]=$r;} } catch(Exception $e){}
        usort($rp, fn($a,$b) => strtotime($b['created_at']) - strtotime($a['created_at']));
        $recentPayments = array_slice($rp, 0, 6);
        foreach ($recentPayments as &$p) {
            $p['initials'] = strtoupper(substr($p['fullname'] ?: $p['email'] ?: '?', 0, 1));
            $diff = time() - strtotime($p['created_at']);
            if ($diff < 3600)      $p['time_ago'] = 'Il y a ' . floor($diff/60) . ' min';
            elseif ($diff < 86400) $p['time_ago'] = 'Il y a ' . floor($diff/3600) . 'h';
            else                   $p['time_ago'] = date('d/m/Y', strtotime($p['created_at']));
        }
        unset($p);
    } catch(Exception $e){ $recentPayments = []; }

} catch (Exception $e) {
    $nb_notifs_total = 0;
}

$activePct  = $totalUsers > 0 ? round($activeUsers  / $totalUsers * 100) : 0;
$blockedPct = $totalUsers > 0 ? round($blockedUsers  / $totalUsers * 100) : 0;

// Raccourcis locaux pour le template HTML
$isSuperAdmin = $GLOBALS['adminHasAllPerms'] ?? true;
$perms        = $GLOBALS['adminPermissions'] ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, viewport-fit=cover">
<title>Tableau de bord Admin — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
    --bg:#F0F2F8;--bg-card:#FFFFFF;
    --sidebar:#1a1f36;--sidebar-2:#252d4a;--sidebar-active:#2e3a5e;
    --sidebar-border:rgba(255,255,255,.05);
    --text:#1a1f36;--text-2:#5a6282;--text-3:#9ba3bf;
    --accent:#4361ee;--accent-2:#3a0ca3;
    --grad:linear-gradient(135deg,#4361ee 0%,#3a0ca3 100%);
    --grad-soft:linear-gradient(135deg,rgba(67,97,238,.09) 0%,rgba(58,12,163,.09) 100%);
    --grad-green:linear-gradient(135deg,#06d6a0,#059669);
    --grad-orange:linear-gradient(135deg,#f8961e,#f3722c);
    --grad-blue:linear-gradient(135deg,#4cc9f0,#4361ee);
    --grad-red:linear-gradient(135deg,#ef233c,#c9202e);
    --success:#06d6a0;--warning:#f8961e;--danger:#ef233c;
    --border:rgba(67,97,238,.15);--border-card:rgba(0,0,0,.07);
    --shadow:0 4px 24px rgba(67,97,238,.12);--shadow-lg:0 20px 60px rgba(67,97,238,.18);
    --radius:16px;--radius-sm:10px;--radius-lg:22px;
    --sidebar-w:260px;--header-h:68px;
    --font-display:'Instrument Serif',Georgia,serif;
    --font-display-alt:'Syne',sans-serif;
    --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1);--transition:all .25s var(--ease);
}
html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:4px}
::-webkit-scrollbar-thumb{background:rgba(67,97,238,.2);border-radius:10px}

/* ── SIDEBAR ── */
.sidebar{width:var(--sidebar-w);min-width:var(--sidebar-w);background:var(--sidebar);height:100vh;height:100dvh;position:fixed;top:0;left:0;display:flex;flex-direction:column;z-index:200;transition:transform .3s ease;border-right:1px solid var(--sidebar-border)}
.sidebar::after{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--grad)}
.sidebar-header{padding:20px 18px 16px;border-bottom:1px solid rgba(255,255,255,.06);flex-shrink:0}
.sidebar-logo{display:flex;align-items:center;gap:11px;font-family:var(--font-display);font-weight:800;font-size:1.05rem;color:#fff;text-decoration:none}
.logo-box{width:36px;height:36px;border-radius:10px;background:var(--grad);display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 6px 20px rgba(67,97,238,.45)}
.logo-box svg{width:17px;height:17px;stroke:#fff;fill:none;stroke-width:2.5}
.logo-tagline{font-size:.6rem;font-weight:400;opacity:.38;display:block;margin-top:1px;font-family:var(--font-body)}
.logo-badge{display:inline-block;background:rgba(67,97,238,.3);color:#4cc9f0;font-size:.58rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:2px 7px;border-radius:4px;margin-top:3px}
.sidebar-user{padding:14px 18px;border-bottom:1px solid rgba(255,255,255,.05);display:flex;align-items:center;gap:10px;flex-shrink:0}
.s-user-avatar{width:40px;height:40px;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.84rem;color:#fff;flex-shrink:0;overflow:hidden;box-shadow:0 4px 12px rgba(67,97,238,.4);border:2px solid rgba(255,255,255,.12)}
.s-user-avatar img{width:100%;height:100%;object-fit:cover}
.s-user-info{flex:1;min-width:0}
.s-user-name{font-size:.84rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.3}
.s-user-email{font-size:.68rem;color:rgba(255,255,255,.35);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px}
.admin-badge-pill{display:inline-flex;align-items:center;gap:4px;background:rgba(67,97,238,.22);color:rgba(255,255,255,.65);font-size:.58rem;font-weight:700;padding:2px 7px;border-radius:50px;border:1px solid rgba(67,97,238,.3);margin-top:4px}
.s-online{width:9px;height:9px;border-radius:50%;background:#22c55e;flex-shrink:0;box-shadow:0 0 8px rgba(34,197,94,.7)}
.sidebar-scroll{flex:1;overflow-y:auto;display:flex;flex-direction:column;scrollbar-width:none;min-height:0}
.sidebar-scroll::-webkit-scrollbar{display:none}
.sidebar-nav{padding:14px 12px 8px}
.nav-section-label{font-size:.58rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.2);padding:10px 10px 5px;display:block}
.nav-item{display:flex;align-items:center;gap:10px;padding:9px 12px;border-radius:var(--radius-sm);font-size:.84rem;font-weight:600;color:rgba(255,255,255,.45);transition:var(--transition);margin-bottom:2px;cursor:pointer;position:relative;text-decoration:none}
.nav-item:hover{background:rgba(255,255,255,.06);color:rgba(255,255,255,.85)}
.nav-item.active{background:linear-gradient(135deg,rgba(67,97,238,.25),rgba(58,12,163,.15));color:#fff}
.nav-item.active::before{content:'';position:absolute;left:0;top:18%;height:64%;width:3px;background:var(--grad);border-radius:0 4px 4px 0}
.nav-item svg{width:15px;height:15px;flex-shrink:0;stroke-width:1.8;fill:none;stroke:currentColor}
.nav-item-text{flex:1}
.nav-badge{margin-left:auto;background:var(--danger);color:#fff;font-size:.62rem;font-weight:700;padding:2px 7px;border-radius:50px;min-width:20px;text-align:center}
.nav-item.danger:hover{background:rgba(239,35,60,.1);color:#f87171}
.sidebar-footer{padding:10px 12px 14px;border-top:1px solid rgba(255,255,255,.05);flex-shrink:0;background:var(--sidebar)}
.sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.6);z-index:199}
.sidebar-overlay.show{display:block}

/* ── MAIN ── */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;width:calc(100% - var(--sidebar-w));overflow-x:hidden;padding-top:var(--header-h)}

/* ── TOPBAR ── */
.topbar{height:var(--header-h);background:rgba(240,242,248,.95);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(67,97,238,.1);display:flex;align-items:center;justify-content:space-between;padding:0 28px;position:fixed;top:0;left:var(--sidebar-w);right:0;z-index:100;transition:left .3s ease}
.topbar-left{display:flex;align-items:center;gap:14px;min-width:0}
.topbar-title{font-family:var(--font-display);font-size:1.15rem;font-weight:800;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.7rem;color:var(--text-3);margin-top:3px}
.topbar-right{display:flex;align-items:center;gap:8px;flex-shrink:0}
.topbar-btn{width:40px;height:40px;border-radius:11px;background:var(--bg-card);border:1px solid rgba(67,97,238,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);position:relative;text-decoration:none;cursor:pointer;flex-shrink:0}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent)}
.topbar-btn svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:2}
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:700;border-radius:999px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
.admin-chip{display:flex;align-items:center;gap:8px;padding:5px 12px 5px 6px;border-radius:50px;background:var(--bg-card);border:1px solid var(--border-card);cursor:default}
.chip-avatar{width:30px;height:30px;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:800;font-size:11px;color:#fff;overflow:hidden;flex-shrink:0;position:relative}
.chip-avatar img{width:100%;height:100%;object-fit:cover}
.chip-avatar::after{content:'';position:absolute;bottom:-1px;right:-1px;width:9px;height:9px;border-radius:50%;background:#22c55e;border:2px solid var(--bg-card)}
.chip-name{font-size:12px;font-weight:700;color:var(--text);line-height:1.2}
.chip-role{font-size:10px;color:var(--text-3);margin-top:1px}
.mobile-toggle{display:none;align-items:center;justify-content:center;width:40px;height:40px;border-radius:11px;background:var(--bg-card);border:1px solid var(--border-card);color:var(--text-2);cursor:pointer;flex-shrink:0}
.mobile-toggle svg{width:20px;height:20px;stroke:currentColor;fill:none;stroke-width:2}

/* ── CONTENT ── */
.content{padding:28px;flex:1;width:100%;max-width:100%;overflow-x:hidden}
.dash-welcome{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:22px}
.dash-welcome-text h1{font-family:var(--font-display);font-size:1.85rem;font-weight:400;font-style:italic;color:var(--text);line-height:1.1}
.dash-welcome-text h1 span{color:var(--accent)}
.dash-welcome-text p{font-size:.88rem;color:var(--text-3);margin-top:5px}
.welcome-date{display:flex;align-items:center;gap:7px;font-size:.78rem;color:var(--text-3);background:var(--bg-card);border:1px solid var(--border-card);padding:8px 16px;border-radius:50px;white-space:nowrap;flex-shrink:0}
.welcome-date svg{width:13px;height:13px;stroke:var(--accent);fill:none;stroke-width:2;flex-shrink:0}
@keyframes livePulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.4;transform:scale(1.5)}}
.live-dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:#22c55e;animation:livePulse 2s infinite;margin-left:5px;vertical-align:middle}
.alert-banner{display:flex;align-items:center;gap:12px;padding:13px 18px;border-radius:var(--radius);margin-bottom:14px;font-size:.875rem;font-weight:600}
.alert-banner.support{background:rgba(67,97,238,.08);border:1px solid rgba(67,97,238,.2);color:var(--accent)}
.alert-banner.payments{background:rgba(6,214,160,.07);border:1px solid rgba(6,214,160,.25);color:#0a7a60}
.alert-banner svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.alert-banner a{margin-left:auto;font-size:.78rem;padding:5px 12px;border-radius:50px;border:1.5px solid currentColor;color:inherit;text-decoration:none;white-space:nowrap;transition:var(--transition);flex-shrink:0}
.alert-banner a:hover{background:currentColor;color:#fff}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:22px}
.stat-card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius-lg);padding:20px;transition:var(--transition);overflow:hidden;cursor:default}
.stat-card:hover{transform:translateY(-2px);box-shadow:var(--shadow)}
.stat-card-inner{display:flex;align-items:flex-start;gap:14px}
.stat-icon{width:48px;height:48px;border-radius:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0;background:linear-gradient(135deg,#6D28D9,#7C3AED);box-shadow:0 6px 16px rgba(109,40,217,.3)}
.stat-icon svg{width:22px;height:22px;stroke:#fff;fill:none;stroke-width:2}
.stat-content{flex:1;min-width:0}
.stat-value{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);line-height:1}
.stat-label{font-size:.72rem;color:var(--text-3);font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-top:5px}
.stat-trend{display:inline-flex;align-items:center;gap:3px;font-size:.7rem;font-weight:700;padding:2px 7px;border-radius:50px;margin-top:6px}
.stat-trend.up{background:rgba(6,214,160,.12);color:#059669}
.stat-bar{height:3px;background:var(--bg);border-radius:2px;margin-top:16px;overflow:hidden}
.stat-bar-fill{height:100%;border-radius:2px;transition:width 1.1s cubic-bezier(.4,0,.2,1);width:0;background:linear-gradient(135deg,#6D28D9,#7C3AED)}

/* Interrupteur Sandbox / Live — en-tête (partagé avec l'historique des paiements) */
.topbar-mode-switch{display:flex;align-items:center;gap:2px;padding:3px;border-radius:50px;background:var(--bg);border:1.5px solid var(--border-card);margin-right:8px}
.topbar-mode-btn{padding:6px 13px;border-radius:50px;font-size:.72rem;font-weight:800;cursor:pointer;border:none;background:transparent;color:var(--text-3);transition:all .18s;font-family:var(--font-body);display:inline-flex;align-items:center;gap:5px;white-space:nowrap}
.topbar-mode-btn svg{width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.topbar-mode-btn.active.sandbox{background:rgba(248,150,30,.14);color:#c2670a}
.topbar-mode-btn.active.live{background:rgba(6,214,160,.14);color:#059669}
@media(max-width:640px){.topbar-mode-btn span.txt{display:none}.topbar-mode-btn{padding:6px 9px}}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px}
.card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);overflow:hidden}
.card-header{padding:16px 20px;border-bottom:1px solid var(--border-card);display:flex;align-items:center;justify-content:space-between}
.card-title{font-family:var(--font-display);font-size:.95rem;font-weight:800;color:var(--text)}
.card-link{font-size:.75rem;color:var(--accent);font-weight:700;text-decoration:none;display:flex;align-items:center;gap:4px;transition:gap .15s}
.card-link:hover{gap:7px}
.card-body{padding:0}
.user-row{display:flex;align-items:center;gap:11px;padding:11px 20px;border-bottom:1px solid rgba(0,0,0,.04);transition:background .15s}
.user-row:last-child{border-bottom:none}
.user-row:hover{background:rgba(67,97,238,.03)}
.mini-av{width:36px;height:36px;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:800;font-size:12px;color:#fff;flex-shrink:0;overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.user-info{flex:1;min-width:0}
.user-name{font-size:.82rem;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.user-email{font-size:.7rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.status-dot{width:8px;height:8px;border-radius:50%;flex-shrink:0}
.status-dot.active{background:#22c55e}.status-dot.blocked{background:#ef4444}.status-dot.inactive{background:var(--text-3)}
.user-time{font-size:.68rem;color:var(--text-3);flex-shrink:0;white-space:nowrap}
.pay-row{display:flex;align-items:center;gap:11px;padding:11px 20px;border-bottom:1px solid rgba(0,0,0,.04);transition:background .15s}
.pay-row:last-child{border-bottom:none}
.pay-row:hover{background:rgba(67,97,238,.03)}
.pay-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.pay-icon svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2}
.pay-icon.success{background:rgba(6,214,160,.12);color:#059669}
.pay-icon.pending{background:rgba(248,150,30,.12);color:#c2710c}
.pay-icon.failed{background:rgba(239,35,60,.12);color:#ef233c}
.pay-info{flex:1;min-width:0}
.pay-name{font-size:.82rem;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pay-detail{font-size:.7rem;color:var(--text-3);margin-top:1px}
.pay-amount{font-family:var(--font-display);font-size:.82rem;font-weight:800;color:var(--text);flex-shrink:0;white-space:nowrap}
.summary-card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);padding:18px 20px;margin-bottom:18px}
.summary-card-title{font-family:var(--font-display);font-size:.9rem;font-weight:800;color:var(--text);margin-bottom:14px}
.summary-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.sum-item{background:var(--bg);border-radius:var(--radius-sm);padding:14px 12px;text-align:center}
.sum-val{font-family:var(--font-display);font-size:1.6rem;font-weight:800;color:var(--text)}
.sum-lbl{font-size:.7rem;color:var(--text-3);font-weight:700;text-transform:uppercase;letter-spacing:.04em;margin-top:4px}
.sum-item.active .sum-val{color:#059669}.sum-item.inactive .sum-val{color:#c2710c}.sum-item.blocked .sum-val{color:var(--danger)}
.empty-state{text-align:center;padding:30px 20px;color:var(--text-3);font-size:.82rem}

/* Permission banner */
.perm-banner{display:flex;align-items:center;gap:10px;padding:12px 18px;border-radius:var(--radius);background:rgba(67,97,238,.06);border:1px solid rgba(67,97,238,.18);color:var(--text-2);font-size:.82rem;margin-bottom:18px}
.perm-banner svg{width:16px;height:16px;stroke:var(--accent);fill:none;stroke-width:2;flex-shrink:0}
.perm-tags{display:flex;flex-wrap:wrap;gap:5px;margin-top:6px}
.perm-tag{font-size:.65rem;font-weight:700;padding:2px 8px;border-radius:50px;background:rgba(67,97,238,.12);color:var(--accent);text-transform:uppercase;letter-spacing:.05em}

/* Modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:20px;padding:36px 28px;max-width:400px;width:calc(100% - 32px);text-align:center;box-shadow:0 24px 80px rgba(0,0,0,.3);animation:popUp .25s ease}
@keyframes popUp{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
.modal-icon{width:58px;height:58px;border-radius:16px;background:rgba(239,35,60,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.modal-icon svg{width:26px;height:26px;stroke:#ef4444;fill:none;stroke-width:2}
.modal-title-txt{font-family:var(--font-display);font-size:1.25rem;font-weight:800;color:var(--text);margin-bottom:8px}
.modal-sub{font-size:.86rem;color:var(--text-3);line-height:1.65;margin-bottom:22px}
.modal-acts{display:flex;gap:10px}
.modal-acts .btn-sm{flex:1;padding:11px;border-radius:10px;font-family:var(--font-body);font-size:.87rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:var(--transition);text-decoration:none;border:none}
.modal-acts .btn-sm.outline{background:transparent;border:1.5px solid var(--border-card);color:var(--text)}
.modal-acts .btn-sm.outline:hover{background:var(--bg)}
.modal-acts .btn-sm.danger{background:#ef4444;color:#fff}
.modal-acts .btn-sm.danger:hover{background:#dc2626}

/* Responsive */
@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:1024px){
    .sidebar{transform:translateX(-260px)}.sidebar.open{transform:translateX(0)}
    .main{margin-left:0;width:100%}.topbar{left:0;right:0}
    .mobile-toggle{display:flex}.content{padding:20px 18px}.topbar{padding:0 18px}
    .two-col{grid-template-columns:1fr}
}
@media(max-width:768px){
    .stats-grid{grid-template-columns:repeat(2,1fr);gap:12px}
    .stat-card{padding:16px 14px}.stat-card-inner{flex-direction:column;gap:10px}
    .stat-icon{width:42px;height:42px}.stat-icon svg{width:18px;height:18px}
    .stat-value{font-size:1.7rem}.stat-bar{margin-top:12px}
    .dash-welcome-text h1{font-size:1.5rem}.welcome-date{display:none}
}
@media(max-width:520px){
    .content{padding:14px}.topbar{padding:0 14px}.topbar-title{font-size:1rem}
    .stats-grid{grid-template-columns:repeat(2,1fr);gap:10px}
    .stat-card{padding:13px 11px}.stat-card-inner{flex-direction:column;gap:8px}
    .stat-icon{width:38px;height:38px;border-radius:11px}.stat-icon svg{width:16px;height:16px}
    .stat-value{font-size:1.45rem}.stat-label{font-size:.62rem}
    .dash-welcome-text h1{font-size:1.3rem}.modal-box{padding:28px 18px}
    .chip-name,.chip-role{display:none}.admin-chip{padding:5px 7px}
}
@media(max-width:380px){.stats-grid{gap:8px}.stat-card{padding:11px 9px}.stat-value{font-size:1.25rem}.summary-grid{grid-template-columns:1fr}}
</style>
</head>
<body>

<div class="modal-overlay" id="logoutModal">
    <div class="modal-box">
        <div class="modal-icon"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div>
        <div class="modal-title-txt">Se déconnecter ?</div>
        <div class="modal-sub">Vous allez quitter l'administration. Toutes les modifications ont été sauvegardées.</div>
        <div class="modal-acts">
            <button class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button>
            <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a>
        </div>
    </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?= BASE_PATH ?>/admin/dashboard" class="sidebar-logo">
            <div class="logo-box"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg></div>
            <div>
                <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>
                <span class="logo-tagline">Espace Administration</span>
                <span class="logo-badge"><?= $isSuperAdmin ? 'Super Admin' : 'Admin' ?></span>
            </div>
        </a>
    </div>

    <div class="sidebar-user">
        <div class="s-user-avatar">
            <?php if (!empty($admin_avatar_url)): ?>
                <img src="<?= htmlspecialchars($admin_avatar_url) ?>" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center;font-weight:800"><?= htmlspecialchars($admin_initials) ?></span>
            <?php else: ?>
                <?= htmlspecialchars($admin_initials) ?>
            <?php endif; ?>
        </div>
        <div class="s-user-info">
            <div class="s-user-name"><?= htmlspecialchars($admin_name) ?></div>
            <div class="s-user-email"><?= htmlspecialchars($admin_email) ?></div>
            <div class="admin-badge-pill"><?= $isSuperAdmin ? '👑 Super-Admin' : '🛡️ Administrateur' ?></div>
        </div>
        <div class="s-online" title="En ligne"></div>
    </div>

    <div class="sidebar-scroll">
        <nav class="sidebar-nav">
            <div class="nav-section-label">Principal</div>
            <a href="<?= BASE_PATH ?>/admin/dashboard" class="nav-item active">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span class="nav-item-text">Tableau de bord</span>
            </a>

            <?php if(adminCan('users') || adminCan('portfolios')): ?>
            <div class="nav-section-label" style="margin-top:8px">Gestion</div>
            <?php endif; ?>
            <?php if(adminCan('users')): ?>
            <a href="<?= BASE_PATH ?>/admin/users" class="nav-item">
                <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                <span class="nav-item-text">Utilisateurs</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('portfolios')): ?>
            <a href="<?= BASE_PATH ?>/admin/ocean-portfolio" class="nav-item">
                <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><path d="M8 21h8M12 17v4"/></svg>
                <span class="nav-item-text">CV & Portfolios</span>
            </a>
            <?php endif; ?>

            <?php if(adminCan('offres-emploi')): ?>
            <a href="<?= BASE_PATH ?>/admin/offres-emploi" class="nav-item ">
                <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
                <span class="nav-item-text">Offres d'emploi</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('payment-methods') || adminCan('payment-history') || adminCan('retrait') || adminCan('subscriptions')): ?>
            <div class="nav-section-label" style="margin-top:8px">Paiements</div>
            <?php endif; ?>
            <?php if(adminCan('payment-methods')): ?>
            <a href="<?= BASE_PATH ?>/admin/payment-methods" class="nav-item">
                <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                <span class="nav-item-text">Moyens de paiement</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('payment-history')): ?>
            <a href="<?= BASE_PATH ?>/admin/payment-history" class="nav-item">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span class="nav-item-text">Historique paiements</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('retrait')): ?>
            <a href="<?= BASE_PATH ?>/admin/retrait" class="nav-item">
                <svg viewBox="0 0 24 24"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/><line x1="5" y1="21" x2="19" y2="21"/></svg>
                <span class="nav-item-text">Retrait</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('subscriptions')): ?>
            <a href="<?= BASE_PATH ?>/admin/subscriptions" class="nav-item">
                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span class="nav-item-text">Abonnements</span>
            </a>
            <?php endif; ?>

            <?php if(adminCan('templates')): ?>
            <div class="nav-section-label" style="margin-top:8px">Contenu</div>
            <a href="<?= BASE_PATH ?>/admin/templates" class="nav-item">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
                <span class="nav-item-text">Templates</span>
            </a>
            <?php endif; ?>

            <?php if(adminCan('diffusion') || adminCan('support') || adminCan('settings')): ?>
            <div class="nav-section-label" style="margin-top:8px">Système</div>
            <?php endif; ?>
            <?php if(adminCan('diffusion')): ?>
            <a href="<?= BASE_PATH ?>/admin/diffusion" class="nav-item">
                <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.64a19.79 19.79 0 01-3.07-8.67A2 2 0 012 .85h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0120 16h2.92z"/></svg>
                <span class="nav-item-text">Diffusion</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('support')): ?>
            <a href="<?= BASE_PATH ?>/admin/support" class="nav-item">
                <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                <span class="nav-item-text">Support</span>
                <?php if ($nb_notifs_support > 0): ?><span class="nav-badge" id="sidebarSupportBadge"><?= $nb_notifs_support > 99 ? '99+' : $nb_notifs_support ?></span><?php else: ?><span class="nav-badge" id="sidebarSupportBadge" style="display:none">0</span><?php endif; ?>
            </a>
            <?php endif; ?>
            <?php if(adminCan('settings')): ?>
            <a href="<?= BASE_PATH ?>/admin/settings" class="nav-item">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
                <span class="nav-item-text">Paramètres</span>
            </a>
            <?php endif; ?>
        </nav>
    </div>

    <div class="sidebar-footer">
        <button class="nav-item danger" onclick="openLogoutModal()" style="width:100%;text-align:left;">
            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span class="nav-item-text">Déconnexion</span>
        </button>
    </div>
</aside>

<!-- MAIN -->
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <button class="mobile-toggle" onclick="toggleSidebar()">
                <svg viewBox="0 0 24 24"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div>
                <div class="topbar-title">Tableau de bord</div>
                <div class="topbar-breadcrumb">Administration &rsaquo; Tableau de bord</div>
            </div>
        </div>
        <div class="topbar-right">
            <div class="topbar-mode-switch" id="revModeSwitch" title="Afficher les revenus en mode Sandbox ou Live">
                <button type="button" class="topbar-mode-btn sandbox" data-mode="sandbox" onclick="setRevMode('sandbox')"><svg viewBox="0 0 24 24"><path d="M9 3h6M10 3v6.5L4.5 18a2 2 0 001.7 3h11.6a2 2 0 001.7-3L14 9.5V3"/></svg><span class="txt">Sandbox</span></button>
                <button type="button" class="topbar-mode-btn live" data-mode="live" onclick="setRevMode('live')"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="2"/><path d="M16.24 7.76a6 6 0 010 8.49M7.76 16.24a6 6 0 010-8.49M19.07 4.93a10 10 0 010 14.14M4.93 4.93a10 10 0 000 14.14"/></svg><span class="txt">Live</span></button>
            </div>
            <a href="<?= BASE_PATH ?>/admin/notifications" class="topbar-btn" id="adminNotifBtn" title="Notifications">
                <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <?php if ($nb_notifs_total > 0): ?><span class="notif-badge" id="adminNotifCount"><?= $nb_notifs_total > 99 ? '99+' : $nb_notifs_total ?></span><?php endif; ?>
            </a>
            <div class="admin-chip">
                <div class="chip-avatar">
                    <?php if (!empty($admin_avatar_url)): ?>
                        <img src="<?= htmlspecialchars($admin_avatar_url) ?>" alt="" onerror="this.style.display='none'">
                    <?php else: ?>
                        <?= htmlspecialchars($admin_initials) ?>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="chip-name"><?= htmlspecialchars($admin_prenom) ?></div>
                    <div class="chip-role"><?= $isSuperAdmin ? 'Super Admin' : 'Admin' ?></div>
                </div>
            </div>
        </div>
    </header>

    <div class="content">

        <!-- Welcome -->
        <div class="dash-welcome">
            <div class="dash-welcome-text">
                <h1>Bonjour, <span><?= htmlspecialchars($admin_prenom) ?></span>
                    <span style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;background:linear-gradient(135deg,#6D28D9,#7C3AED);border-radius:10px;margin-left:8px;vertical-align:middle;box-shadow:0 4px 12px rgba(109,40,217,.3);">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#fff" stroke-width="2"><path d="M14 14.76V3.5a2.5 2.5 0 00-5 0V14.76a4.5 4.5 0 105 0z"/></svg>
                    </span>
                </h1>
                <p>Bienvenue dans l'administration de <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?> <span class="live-dot"></span></p>
            </div>
            <div class="welcome-date">
                <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                <span id="todayDate"></span>
            </div>
        </div>

        <!-- Bandeau permissions pour admin non super -->
        <?php if (!$isSuperAdmin): ?>
        <div class="perm-banner">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <div>
                <strong>Accès restreint</strong> — Vous avez accès aux sections suivantes uniquement :
                <div class="perm-tags" style="margin-top:5px">
                    <?php foreach ($perms as $p): ?>
                    <span class="perm-tag"><?= htmlspecialchars($p) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Alertes -->
        <?php if ($nb_notifs_support > 0 && adminCan('support')): ?>
        <div class="alert-banner support">
            <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
            <span><strong><?= $nb_notifs_support ?> message<?= $nb_notifs_support > 1 ? 's' : '' ?></strong> de support en attente de réponse</span>
            <a href="<?= BASE_PATH ?>/admin/support">Répondre →</a>
        </div>
        <?php endif; ?>

        <?php if ($nb_notifs_payments > 0 && adminCan('payment-history')): ?>
        <div class="alert-banner payments">
            <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            <span><strong><?= $nb_notifs_payments ?> nouveau<?= $nb_notifs_payments > 1 ? 'x' : '' ?> paiement<?= $nb_notifs_payments > 1 ? 's' : '' ?></strong> réussi<?= $nb_notifs_payments > 1 ? 's' : '' ?> dans les dernières 24h</span>
            <a href="<?= BASE_PATH ?>/admin/payment-history">Voir →</a>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-card-inner">
                    <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div>
                    <div class="stat-content">
                        <div class="stat-value"><?= number_format($totalUsers) ?></div>
                        <div class="stat-label">Utilisateurs</div>
                        <?php if ($newToday > 0): ?><div class="stat-trend up">+<?= $newToday ?> aujourd'hui</div><?php endif; ?>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $activePct ?>%"></div></div>
            </div>
            <div class="stat-card purple">
                <div class="stat-card-inner">
                    <div class="stat-icon"><svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></div>
                    <div class="stat-content">
                        <div class="stat-value"><?= number_format($totalPortfolios) ?></div>
                        <div class="stat-label">Portfolios</div>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $totalPortfolios > 0 ? min(100, $totalPortfolios / 2) : 5 ?>%"></div></div>
            </div>
            <div class="stat-card orange">
                <div class="stat-card-inner">
                    <div class="stat-icon"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></div>
                    <div class="stat-content">
                        <div class="stat-value"><?= number_format($totalCVs) ?></div>
                        <div class="stat-label">CV créés</div>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $totalCVs > 0 ? min(100, $totalCVs * 5) : 5 ?>%"></div></div>
            </div>
            <div class="stat-card green">
                <div class="stat-card-inner">
                    <div class="stat-icon"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg></div>
                    <div class="stat-content">
                        <div class="stat-value" id="revValue" style="font-size:1.55rem"><?= number_format($totalRevenue, 0, ',', ' ') ?> <span style="font-size:.75rem;font-weight:600;color:var(--text-3);font-family:var(--font-body)">XOF</span></div>
                        <div class="stat-label">Revenus</div>

                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $totalRevenue > 0 ? '72%' : '5%' ?>"></div></div>
            </div>
        </div>

        <!-- 2 colonnes -->
        <div class="two-col">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Nouveaux utilisateurs</div>
                    <?php if(adminCan('users')): ?><a href="<?= BASE_PATH ?>/admin/users" class="card-link">Tous voir →</a><?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($recentUsers)): ?>
                        <div class="empty-state">Aucun utilisateur</div>
                    <?php else: ?>
                        <?php foreach ($recentUsers as $u): ?>
                        <div class="user-row">
                            <div class="mini-av">
                                <?php if (!empty($u['avatar_url'])): ?>
                                    <img src="<?= htmlspecialchars($u['avatar_url']) ?>" alt="" onerror="this.style.display='none';this.nextSibling.style.display='flex'">
                                    <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center"><?= $u['initials'] ?></span>
                                <?php else: ?><?= $u['initials'] ?><?php endif; ?>
                            </div>
                            <div class="user-info">
                                <div class="user-name"><?= htmlspecialchars($u['fullname'] ?: '—') ?></div>
                                <div class="user-email"><?= htmlspecialchars($u['email']) ?></div>
                            </div>
                            <div class="status-dot <?= $u['is_blocked'] ? 'blocked' : ($u['is_active'] ? 'active' : 'inactive') ?>"></div>
                            <div class="user-time"><?= $u['time_ago'] ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div class="card-title">Paiements récents</div>
                    <?php if(adminCan('payment-history')): ?><a href="<?= BASE_PATH ?>/admin/payment-history" class="card-link">Tous voir →</a><?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (empty($recentPayments)): ?>
                        <div class="empty-state">Aucun paiement</div>
                    <?php else: ?>
                        <?php foreach ($recentPayments as $pay): ?>
                        <div class="pay-row">
                            <div class="pay-icon <?= htmlspecialchars($pay['statut']) ?>">
                                <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            </div>
                            <div class="pay-info">
                                <div class="pay-name"><?= htmlspecialchars($pay['fullname'] ?: 'Utilisateur') ?></div>
                                <div class="pay-detail"><?= htmlspecialchars(ucfirst($pay['type'] ?? '—')) ?> · <?= $pay['time_ago'] ?></div>
                            </div>
                            <div class="pay-amount"><?= number_format((float)$pay['montant'], 0, ',', ' ') ?> <span style="font-size:.72rem;font-weight:600;color:var(--text-3);font-family:var(--font-body)">XOF</span></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Synthèse -->
        <div class="summary-card">
            <div class="summary-card-title">Synthèse des comptes</div>
            <div class="summary-grid">
                <div class="sum-item active"><div class="sum-val"><?= $activeUsers ?></div><div class="sum-lbl">Actifs</div></div>
                <div class="sum-item inactive"><div class="sum-val"><?= $inactiveUsers ?></div><div class="sum-lbl">Inactifs</div></div>
                <div class="sum-item blocked"><div class="sum-val"><?= $blockedUsers ?></div><div class="sum-lbl">Bloqués</div></div>
            </div>
        </div>

    </div><!-- /content -->
</div><!-- /main -->

<script>
(function(){
    const D=['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
    const M=['Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
    const d=new Date(),el=document.getElementById('todayDate');
    if(el) el.textContent=D[d.getDay()]+' '+d.getDate()+' '+M[d.getMonth()]+' '+d.getFullYear();
})();
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show');}
function openLogoutModal(){document.getElementById('logoutModal').classList.add('open')}
function closeLogoutModal(){document.getElementById('logoutModal').classList.remove('open')}
document.getElementById('logoutModal').addEventListener('click',function(e){if(e.target===this)closeLogoutModal()});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeLogoutModal()});

// ── Interrupteur Sandbox / Live des revenus (partagé avec Historique paiements) ──
const REV_MODE_STATS = <?= json_encode($modeStats, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const REV_TOTAL_ALL = <?= (float)$totalRevenue ?>;
const REV_MODE_STORAGE_KEY = 'ph_admin_rev_mode';

function applyRevMode(mode, save) {

    const valueEl  = document.getElementById('revValue');
    const switchEl = document.getElementById('revModeSwitch');
    const stats = REV_MODE_STATS[mode] || {count:0, total:0};
    valueEl.innerHTML = Math.round(stats.total).toLocaleString('fr-FR') + ' <span style="font-size:.75rem;font-weight:600;color:var(--text-3);font-family:var(--font-body)">XOF</span>';

    switchEl.querySelectorAll('.topbar-mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === mode));
    if (save !== false) { try { localStorage.setItem(REV_MODE_STORAGE_KEY, mode); } catch(e){} }
}
function setRevMode(mode) { applyRevMode(mode, true); }

// Applique le mode déjà choisi (ex. depuis la page Historique paiements), sinon "live" par défaut
(function initRevMode(){
    let saved = 'live';
    try { saved = localStorage.getItem(REV_MODE_STORAGE_KEY) || 'live'; } catch(e){}
    applyRevMode(saved, false);
})();

setTimeout(function(){
    document.querySelectorAll('.stat-bar-fill[data-width]').forEach(function(b){b.style.width=b.getAttribute('data-width');});
},350);
(function pollAdminNotifs(){
    async function check(){
        try{
            const r=await fetch('<?= BASE_PATH ?>/api/admin/notifications/count',{cache:'no-store'});
            if(!r.ok)return;
            const d=await r.json();
            // Topbar badge
            const btn=document.getElementById('adminNotifBtn');
            if(btn){
                let badge=document.getElementById('adminNotifCount');
                if(d.total>0){if(!badge){badge=document.createElement('span');badge.id='adminNotifCount';badge.className='notif-badge';btn.appendChild(badge);}badge.textContent=d.total>99?'99+':d.total;}
                else if(badge)badge.remove();
            }
            // Sidebar Support badge
            const sb=document.getElementById('sidebarSupportBadge');
            if(sb){
                if(d.support>0){sb.textContent=d.support>99?'99+':d.support;sb.style.display='inline-block';}
                else{sb.style.display='none';}
            }
        }catch(e){}
    }
    check();setInterval(check,30000);
})();
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
