<?php

// pages/admin/dashboard.php

if (!isset($_SESSION['user_id'])) { ph_header('Location: ' . BASE_PATH . '/login'); ph_exit(); }

$admin_id    = (int)$_SESSION['user_id'];
$admin_name  = $_SESSION['user_name']  ?? 'Admin';
$admin_email = $_SESSION['user_email'] ?? '';

$dynamicAppName = APP_NAME;

// ── Permissions ─────────────────────────────────────────────
$GLOBALS['adminPermissions'] = auth()->check() ? \App\Support\Admin\Droits::de(auth()->user()) : [];
$GLOBALS['adminHasAllPerms'] = \App\Support\Admin\Droits::estSuper();

if (!function_exists('adminCan')) {
    function adminCan(string $perm): bool {
        if ($GLOBALS['adminHasAllPerms'] ?? false) return true;
        return in_array($perm, $GLOBALS['adminPermissions'] ?? [], true);
    }
}

$admin_prenom   = explode(' ', $admin_name)[0];
$admin_initials = mb_strtoupper(
    mb_substr($admin_prenom, 0, 1) .
    (strpos($admin_name, ' ') !== false ? mb_substr(strrchr($admin_name, ' '), 1, 1) : '')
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

    if (!adminCan('dashboard')) abort(403);   // déjà refusé par la route (can.admin)

    // Avatar admin
    $stmtAdmin = $pdo->prepare("SELECT fullname, email, avatar_url FROM users WHERE id = ? LIMIT 1");
    $stmtAdmin->execute([$admin_id]);
    $dbAdmin = $stmtAdmin->fetch(PDO::FETCH_ASSOC);
    if ($dbAdmin) {
        $admin_name       = $dbAdmin['fullname']  ?? $admin_name;
        $admin_email      = $dbAdmin['email']      ?? $admin_email;
        $admin_avatar_url = $dbAdmin['avatar_url'] ?? null;
        $admin_prenom     = explode(' ', $admin_name)[0];
        $admin_initials   = mb_strtoupper(
            mb_substr($admin_prenom, 0, 1) .
            (strpos($admin_name, ' ') !== false ? mb_substr(strrchr($admin_name, ' '), 1, 1) : '')
        );
    }

    // Stats utilisateurs
    $row = $pdo->query("
        SELECT
            COUNT(*)                                                           AS total,
            SUM(CASE WHEN is_active=1 AND is_blocked=0 THEN 1 ELSE 0 END)    AS actifs,
            SUM(CASE WHEN is_active=0 THEN 1 ELSE 0 END)                     AS inactifs,
            SUM(CASE WHEN is_blocked=1 THEN 1 ELSE 0 END)                    AS bloques,
            SUM(CASE WHEN created_at >= '" . date('Y-m-d H:i:s', \App\Support\Heure::temps('midnight')) . "' THEN 1 ELSE 0 END) AS new_today
        FROM users WHERE COALESCE(is_guest, 0) = 0
    ")->fetch(PDO::FETCH_ASSOC);
    $totalUsers    = (int)($row['total']     ?? 0);
    $activeUsers   = (int)($row['actifs']    ?? 0);
    $inactiveUsers = (int)($row['inactifs']  ?? 0);
    $blockedUsers  = (int)($row['bloques']   ?? 0);
    $newToday      = (int)($row['new_today'] ?? 0);

    // Portfolios/CV rattachés à un utilisateur existant uniquement : la
    // suppression d'un compte (avant ce correctif) pouvait laisser des lignes
    // orphelines qui gonflaient artificiellement ces totaux.
    $totalPortfolios = (int)$pdo->query("SELECT COUNT(*) FROM portfolios p INNER JOIN users u ON u.id = p.user_id WHERE COALESCE(u.is_guest, 0) = 0")->fetchColumn();
    try { $totalCVs = (int)$pdo->query("SELECT COUNT(*) FROM cv c INNER JOIN users u ON u.id = c.user_id WHERE COALESCE(u.is_guest, 0) = 0")->fetchColumn(); } catch(Exception $e){}
    $totalTemplates  = (int)$pdo->query("SELECT COUNT(*) FROM templates")->fetchColumn();

    // D-060 : revenus et soldes calculés comme sur la page Retraits (App\Support\Paiement\Soldes) : montants reçus des
    // paiements vérifiés auprès de Moneroo (hors frais payés par les clients), par environnement Sandbox / Live.
    $soldes = \App\Support\Paiement\Soldes::parMode();
    $modeStats = [];
    foreach (['sandbox', 'live'] as $m) {
        $modeStats[$m] = ['count' => $soldes[$m]['nb'], 'total' => $soldes[$m]['recu'], 'paye' => $soldes[$m]['paye'], 'frais' => $soldes[$m]['frais'],
            'retirable' => $soldes[$m]['retirable'], 'retire' => $soldes[$m]['retire'], 'en_cours' => $soldes[$m]['en_cours'], 'non_verifies' => $soldes[$m]['non_verifies']];
    }
    $totalRevenue = $soldes['live']['recu'];

    $nb_notifs_support = (int)$pdo->query("SELECT COUNT(*) FROM support_messages WHERE sender='user' AND is_read=0")->fetchColumn();

    try {
        /* DDL gere par les migrations */
        $nb_notifs_payments = (int)$pdo->query("SELECT COUNT(*) FROM admin_payment_notifications WHERE is_read=0")->fetchColumn();
    } catch(Exception $e){ $nb_notifs_payments = 0; }
    // Alerte décochée ou section fermée : rien n'est compté (D-152)
    if (! \App\Support\Admin\Droits::alerte('support')) $nb_notifs_support = 0;
    if (! \App\Support\Admin\Droits::alerte('paiements')) $nb_notifs_payments = 0;
    $nb_notifs_total = $nb_notifs_support + $nb_notifs_payments;

    $recentUsers = $pdo->query("
        SELECT id, fullname, email, auth_method, is_active, is_blocked, avatar_url, created_at
        FROM users WHERE COALESCE(is_guest, 0) = 0 ORDER BY created_at DESC LIMIT 6
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($recentUsers as &$u) {
        $u['initials'] = mb_strtoupper(mb_substr($u['fullname'] ?: $u['email'], 0, 1));
        $diff = time() - strtotime($u['created_at']);
        if ($diff < 3600)      $u['time_ago'] = 'Il y a ' . floor($diff/60) . ' min';
        elseif ($diff < 86400) $u['time_ago'] = 'Il y a ' . floor($diff/3600) . 'h';
        else                   $u['time_ago'] = \App\Support\Heure::date('d/m/Y', strtotime($u['created_at']));
    }
    unset($u);

    $recentPayments = [];
    try {
        $rp = [];
        try { $rows = $pdo->query("SELECT p.id,p.montant,p.devise,p.statut,'portfolio' as type,p.created_at,u.fullname,u.email,u.avatar_url AS u_avatar, " . \App\Support\Paiement\PaiementAffichage::select('paiement') . " FROM paiement p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC); foreach($rows as $r){$r['type_label']='Portfolio';$rp[]=$r;} } catch(Exception $e){}
        try { $rows = $pdo->query("SELECT p.id,p.montant,p.devise,p.statut,CASE WHEN p.cv_id = 0 THEN 'service' ELSE 'cv' END as type,p.created_at,u.fullname,u.email,u.avatar_url AS u_avatar, " . \App\Support\Paiement\PaiementAffichage::select('paiement_cv') . " FROM paiement_cv p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC); foreach($rows as $r){$r['type_label']='CV';$rp[]=$r;} } catch(Exception $e){}
        try { $rows = $pdo->query("SELECT p.id,p.montant,p.devise,CASE p.statut WHEN 'succes' THEN 'success' WHEN 'en_attente' THEN 'pending' WHEN 'echec' THEN 'failed' ELSE p.statut END as statut,'abonnement' as type,p.created_at,u.fullname,u.email,u.avatar_url AS u_avatar, " . \App\Support\Paiement\PaiementAffichage::select('paiements') . " FROM paiements p LEFT JOIN users u ON u.id=p.user_id ORDER BY p.created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC); foreach($rows as $r){$r['type_label']='Abonnement';$rp[]=$r;} } catch(Exception $e){}
        usort($rp, fn($a,$b) => strtotime($b['created_at']) - strtotime($a['created_at']));
        $recentPayments = array_slice($rp, 0, 6);
        foreach ($recentPayments as &$p) {
            $p['initials'] = mb_strtoupper(mb_substr($p['fullname'] ?: $p['email'] ?: '?', 0, 1));
            $p = \App\Support\Paiement\PaiementAffichage::completer($p);   // D-059 : montant payé, moyen réel, étape (initié, en cours…)
            $diff = time() - strtotime($p['created_at']);
            if ($diff < 3600)      $p['time_ago'] = 'Il y a ' . floor($diff/60) . ' min';
            elseif ($diff < 86400) $p['time_ago'] = 'Il y a ' . floor($diff/3600) . 'h';
            else                   $p['time_ago'] = \App\Support\Heure::date('d/m/Y', \App\Support\Paiement\PaiementAffichage::instant($p, $p['created_at']));
        }
        unset($p);
    } catch(Exception $e){ $recentPayments = []; }

} catch (Exception $e) {
    $nb_notifs_total = 0;
}

$activePct  = $totalUsers > 0 ? round($activeUsers  / $totalUsers * 100) : 0;
$blockedPct = $totalUsers > 0 ? round($blockedUsers  / $totalUsers * 100) : 0;

// Raccourcis locaux pour le template HTML
$isSuperAdmin = $GLOBALS['adminHasAllPerms'] ?? false;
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
    --text:#1a1f36;--text-2:#5a6282;--text-3:#64708a;
    --accent:#173dff;--accent-2:#3a0ca3;
    --grad:#173dff;
    --grad-soft:rgba(23,61,255,.09);
    --grad-green:#06d6a0;
    --grad-orange:#f8961e;
    --grad-blue:#4cc9f0;
    --grad-red:#ef233c;
    --success:#047857;--warning:#b45309;--danger:#ef233c;
    --border:rgba(23,61,255,.15);--border-card:rgba(0,0,0,.07);
    --shadow:0 4px 24px rgba(23,61,255,.12);--shadow-lg:0 20px 60px rgba(23,61,255,.18);
    --radius:16px;--radius-sm:10px;--radius-lg:22px;
    --sidebar-w:16.25rem;--header-h:4.25rem;
    --font-display:'Instrument Serif',Georgia,serif;
    --font-display-alt:'Syne',sans-serif;
    --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1);--transition:all .25s var(--ease);
}
html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:.25rem}
::-webkit-scrollbar-thumb{background:rgba(23,61,255,.2);border-radius:10px}

/* ── SIDEBAR ── */
.sidebar{width:var(--sidebar-w);min-width:var(--sidebar-w);background:var(--sidebar);height:100vh;height:100dvh;position:fixed;top:0;left:0;display:flex;flex-direction:column;z-index:200;transition:transform .3s ease;border-right:1px solid var(--sidebar-border)}
.sidebar::after{content:'';position:absolute;top:0;left:0;right:0;height:.1875rem;background:var(--grad)}
.sidebar-header{padding:1.25rem 1.125rem 1rem;border-bottom:1px solid rgba(255,255,255,.06);flex-shrink:0}
.sidebar-logo{display:flex;align-items:center;gap:.6875rem;font-family:var(--font-display);font-weight:600;font-size:1.05rem;color:#fff;text-decoration:none}
.logo-box{width:2.25rem;height:2.25rem;border-radius:.625rem;background:var(--grad);display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.logo-box svg{width:1.0625rem;height:1.0625rem;stroke:#fff;fill:none;stroke-width:2.5}
.logo-tagline{font-size:.875rem;font-weight:400;opacity:.38;display:block;margin-top:1px;font-family:var(--font-body)}
.logo-badge{display:inline-block;background:rgba(23,61,255,.3);color:#4cc9f0;font-size:.875rem;font-weight:600;letter-spacing:0;text-transform:none;padding:.125rem .4375rem;border-radius:.25rem;margin-top:.1875rem}
.sidebar-user{padding:.875rem 1.125rem;border-bottom:1px solid rgba(255,255,255,.05);display:flex;align-items:center;gap:.625rem;flex-shrink:0}
.s-user-avatar{width:2.5rem;height:2.5rem;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-weight:600;font-size:.875rem;color:#fff;flex-shrink:0;overflow:hidden;box-shadow:0 1px 2px rgba(16,24,40,.08);border:2px solid rgba(255,255,255,.12)}
.s-user-avatar img{width:100%;height:100%;object-fit:cover}
.s-user-info{flex:1;min-width:0}
.s-user-name{font-size:.875rem;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.3}
.s-user-email{font-size:.875rem;color:rgba(255,255,255,.35);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:.125rem}
.admin-badge-pill{display:inline-flex;align-items:center;gap:.25rem;background:rgba(23,61,255,.22);color:rgba(255,255,255,.65);font-size:.875rem;font-weight:600;padding:.125rem .4375rem;border-radius:.5rem;border:1px solid rgba(23,61,255,.3);margin-top:.25rem}
.s-online{width:.5625rem;height:.5625rem;border-radius:50%;background:#22c55e;flex-shrink:0;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.sidebar-scroll{flex:1;overflow-y:auto;display:flex;flex-direction:column;scrollbar-width:none;min-height:0}
.sidebar-scroll::-webkit-scrollbar{display:none}
.sidebar-nav{padding:.875rem .75rem .5rem}
.nav-section-label{font-size:.875rem;font-weight:600;letter-spacing:0;text-transform:none;color:rgba(255,255,255,.2);padding:.625rem .625rem .3125rem;display:block}
.nav-item{display:flex;align-items:center;gap:.625rem;padding:.5625rem .75rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;color:rgba(255,255,255,.45);transition:var(--transition);margin-bottom:.125rem;cursor:pointer;position:relative;text-decoration:none}
.nav-item:hover{background:rgba(255,255,255,.06);color:rgba(255,255,255,.85)}
.nav-item.active{background:rgba(23,61,255,.25);color:#fff}
.nav-item.active::before{content:'';position:absolute;left:0;top:18%;height:64%;width:.1875rem;background:var(--grad);border-radius:0 .25rem .25rem 0}
.nav-item svg{width:.9375rem;height:.9375rem;flex-shrink:0;stroke-width:1.8;fill:none;stroke:currentColor}
.nav-item-text{flex:1}
.nav-badge{margin-left:auto;background:var(--danger);color:#fff;font-size:.875rem;font-weight:600;padding:.125rem .4375rem;border-radius:.5rem;min-width:1.25rem;text-align:center}
.nav-item.danger:hover{background:rgba(239,35,60,.1);color:#f87171}
.sidebar-footer{padding:.625rem .75rem .875rem;border-top:1px solid rgba(255,255,255,.05);flex-shrink:0;background:var(--sidebar)}
.sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.6);z-index:199}
.sidebar-overlay.show{display:block}

/* ── MAIN ── */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;width:calc(100% - var(--sidebar-w));overflow-x:clip;padding-top:var(--header-h)}

/* ── TOPBAR ── */
.topbar{height:var(--header-h);background:rgba(240,242,248,.95);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(23,61,255,.1);display:flex;align-items:center;justify-content:space-between;padding:0 1.75rem;position:fixed;top:0;left:var(--sidebar-w);right:0;z-index:100;transition:left .3s ease}
.topbar-left{display:flex;align-items:center;gap:.875rem;min-width:0}
.topbar-title{font-family:var(--font-display);font-size:1.15rem;font-weight:600;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.875rem;color:var(--text-3);margin-top:.1875rem}
.topbar-right{display:flex;align-items:center;gap:.5rem;flex-shrink:0}
.topbar-btn{width:2.5rem;height:2.5rem;border-radius:.6875rem;background:var(--bg-card);border:1px solid rgba(23,61,255,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);position:relative;text-decoration:none;cursor:pointer;flex-shrink:0}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent-texte, var(--accent))}
.topbar-btn svg{width:1.125rem;height:1.125rem;stroke:currentColor;fill:none;stroke-width:2}
.notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.5rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
.admin-chip{display:flex;align-items:center;gap:.5rem;padding:.3125rem .75rem .3125rem .375rem;border-radius:.5rem;background:var(--bg-card);border:1px solid var(--border-card);cursor:default}
.chip-avatar{width:1.875rem;height:1.875rem;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:600;font-size:.875rem;color:#fff;overflow:hidden;flex-shrink:0;position:relative}
.chip-avatar img{width:100%;height:100%;object-fit:cover}
.chip-name{font-size:.875rem;font-weight:600;color:var(--text);line-height:1.2}
.chip-role{font-size:.875rem;color:var(--text-3);margin-top:1px}
.mobile-toggle{display:none;align-items:center;justify-content:center;width:2.5rem;height:2.5rem;border-radius:.6875rem;background:var(--bg-card);border:1px solid var(--border-card);color:var(--text-2);cursor:pointer;flex-shrink:0}
.mobile-toggle svg{width:1.25rem;height:1.25rem;stroke:currentColor;fill:none;stroke-width:2}

/* ── CONTENT ── */
.content{padding:1.75rem;flex:1;width:100%;max-width:100%;overflow-x:hidden}
.dash-welcome{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;margin-bottom:1.375rem}
.dash-welcome-text h1{font-family:var(--font-display);font-size:1.85rem;font-weight:400;font-style:italic;color:var(--text);line-height:1.1}
.dash-welcome-text h1 span{color:var(--accent-texte, var(--accent))}
.dash-welcome-text p{font-size:.88rem;color:var(--text-3);margin-top:.3125rem}
.welcome-date{display:flex;align-items:center;gap:.4375rem;font-size:.875rem;color:var(--text-3);background:var(--bg-card);border:1px solid var(--border-card);padding:.5rem 1rem;border-radius:.5rem;white-space:nowrap;flex-shrink:0}
.welcome-date svg{width:.8125rem;height:.8125rem;stroke:var(--accent);fill:none;stroke-width:2;flex-shrink:0}
@keyframes livePulse{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.4;transform:scale(1.5)}}
.live-dot{display:inline-block;width:.4375rem;height:.4375rem;border-radius:50%;background:#22c55e;animation:livePulse 2s infinite;margin-left:.3125rem;vertical-align:middle}
.alert-banner{display:flex;align-items:center;gap:.75rem;padding:.8125rem 1.125rem;border-radius:var(--radius);margin-bottom:.875rem;font-size:.875rem;font-weight:600}
.alert-banner.support{background:rgba(23,61,255,.08);border:1px solid rgba(23,61,255,.2);color:var(--accent-texte, var(--accent))}
.alert-banner.payments{background:rgba(6,214,160,.07);border:1px solid rgba(6,214,160,.25);color:#0a7a60}
.alert-banner svg{width:1.0625rem;height:1.0625rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.alert-banner a{margin-left:auto;font-size:.875rem;padding:.3125rem .75rem;border-radius:.5rem;border:1.5px solid currentColor;color:inherit;text-decoration:none;white-space:nowrap;transition:var(--transition);flex-shrink:0}
.alert-banner a:hover{background:currentColor;color:#fff}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.375rem}
.stat-trend{display:inline-flex;align-items:center;gap:.1875rem;font-size:.875rem;font-weight:600;padding:.125rem .4375rem;border-radius:.5rem;margin-top:.375rem}
.stat-trend.up{background:rgba(23,61,255,.12);color:var(--accent-texte, #173dff)}
.stat-bar{height:.1875rem;background:var(--bg);border-radius:.125rem;margin-top:1rem;overflow:hidden}
.stat-bar-fill{height:100%;border-radius:.125rem;transition:width 1.1s cubic-bezier(.4,0,.2,1);width:0;background:#1230d6}

.topbar-mode-switch{margin-right:.5rem}
.topbar-mode-btn{display:none;align-items:center;gap:.5625rem;height:2.5rem;padding:0 .875rem 0 .625rem;border:1px solid var(--border-card);border-radius:.625rem;background:var(--bg-card);color:var(--text-1,inherit);font:600 .875rem/1 'Inter',system-ui,sans-serif;cursor:pointer;white-space:nowrap}
.topbar-mode-btn.active{display:inline-flex}
.topbar-mode-btn i{position:relative;width:2.125rem;height:1.25rem;border-radius:1.25rem;background:#0a8f63;flex:none}
.topbar-mode-btn i::after{content:"";position:absolute;top:.1875rem;left:1.0625rem;width:.875rem;height:.875rem;border-radius:50%;background:#fff}
.topbar-mode-btn.sandbox i{background:#c2670a}.topbar-mode-btn.sandbox i::after{left:.1875rem}
@media(max-width:640px){.topbar-mode-switch{margin-right:0;flex:none}.topbar-mode-btn{padding:0 .5625rem 0 .4375rem;gap:.375rem;font-size:.875rem}.topbar-left>div{min-width:0}.topbar-title{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;line-height:1.3}}
.topbar-mode-btn:focus-visible{outline:3px solid #173dff;outline-offset:2px}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:1.125rem;margin-bottom:1.125rem}
.card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);overflow:hidden}
.card-header{padding:1rem 1.25rem;border-bottom:1px solid var(--border-card);display:flex;align-items:center;justify-content:space-between}
.card-title{font-family:var(--font-display);font-size:.95rem;font-weight:600;color:var(--text)}
.card-link{font-size:.875rem;color:var(--accent-texte, var(--accent));font-weight:600;text-decoration:none;display:flex;align-items:center;gap:.25rem;transition:gap .15s}
.card-link:hover{gap:.4375rem}
.card-body{padding:0}
.user-row{display:flex;align-items:center;gap:.6875rem;padding:.6875rem 1.25rem;border-bottom:1px solid rgba(0,0,0,.04);transition:background .15s}
.user-row:last-child{border-bottom:none}
.user-row:hover{background:rgba(23,61,255,.03)}
.mini-av{width:36px;height:36px;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:600;font-size:.875rem;color:#fff;flex-shrink:0;overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.user-info{flex:1;min-width:0}
.user-name{font-size:.875rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.user-email{font-size:.875rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.status-dot{width:.5rem;height:.5rem;border-radius:50%;flex-shrink:0}
.status-dot.active{background:#22c55e}.status-dot.blocked{background:#ef4444}.status-dot.inactive{background:var(--text-3)}
.user-time{font-size:.875rem;color:var(--text-3);flex-shrink:0;white-space:nowrap}
.pay-row{display:flex;align-items:center;gap:.6875rem;padding:.6875rem 1.25rem;border-bottom:1px solid rgba(0,0,0,.04);transition:background .15s}
.pay-row:last-child{border-bottom:none}
.pay-row:hover{background:rgba(23,61,255,.03)}
.pay-icon{width:2.25rem;height:2.25rem;border-radius:.625rem;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.pay-icon svg{width:1rem;height:1rem;stroke:currentColor;fill:none;stroke-width:2}
.pay-icon.success{background:rgba(23,61,255,.12);color:var(--accent-texte, #173dff)}
.pay-icon.pending{background:rgba(248,150,30,.12);color:#c2710c}
.pay-icon.failed{background:rgba(239,35,60,.12);color:#ef233c}
.pay-info{flex:1;min-width:0}
.pay-name{font-size:.875rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pay-detail{font-size:.875rem;color:var(--text-3);margin-top:1px}
.pay-amount{font-family:var(--font-display);font-size:.875rem;font-weight:600;color:var(--text);flex-shrink:0;white-space:nowrap}
.summary-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem}
.sum-item{background:var(--bg);border-radius:var(--radius-sm);padding:.875rem .75rem;text-align:center}
.sum-val{font-family:var(--font-display);font-size:1.6rem;font-weight:600;color:var(--text)}
.sum-lbl{font-size:.875rem;color:var(--text-3);font-weight:600;text-transform:none;letter-spacing:0;margin-top:.25rem}
.sum-item.active .sum-val{color:var(--accent-texte, #173dff)}.sum-item.inactive .sum-val{color:#c2710c}.sum-item.blocked .sum-val{color:var(--danger)}
.empty-state{text-align:center;padding:1.875rem 1.25rem;color:var(--text-3);font-size:.875rem}

/* Permission banner */
.perm-banner{display:flex;align-items:center;gap:.625rem;padding:.75rem 1.125rem;border-radius:var(--radius);background:rgba(23,61,255,.06);border:1px solid rgba(23,61,255,.18);color:var(--text-2);font-size:.875rem;margin-bottom:1.125rem}
.perm-banner svg{width:1rem;height:1rem;stroke:var(--accent);fill:none;stroke-width:2;flex-shrink:0}
.perm-tags{display:flex;flex-wrap:wrap;gap:.3125rem;margin-top:.375rem}
.perm-tag{font-size:.875rem;font-weight:600;padding:.125rem .5rem;border-radius:.5rem;background:rgba(23,61,255,.12);color:var(--accent-texte, var(--accent));text-transform:none;letter-spacing:0}

/* Modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:1.25rem;padding:2.25rem 1.75rem;max-width:25rem;width:calc(100% - 2rem);text-align:center;box-shadow:0 24px 80px rgba(0,0,0,.3);animation:popUp .25s ease}
@keyframes popUp{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
.modal-icon{width:3.625rem;height:3.625rem;border-radius:1rem;background:rgba(239,35,60,.1);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem}
.modal-icon svg{width:1.625rem;height:1.625rem;stroke:#ef4444;fill:none;stroke-width:2}
.modal-title-txt{font-family:var(--font-display);font-size:1.25rem;font-weight:600;color:var(--text);margin-bottom:.5rem}
.modal-sub{font-size:.875rem;color:var(--text-3);line-height:1.65;margin-bottom:1.375rem}
.modal-acts{display:flex;gap:.625rem}
.modal-acts .btn-sm{flex:1;padding:.6875rem;border-radius:.625rem;font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:var(--transition);text-decoration:none;border:none}
.modal-acts .btn-sm.outline{background:transparent;border:1.5px solid var(--border-card);color:var(--text)}
.modal-acts .btn-sm.outline:hover{background:var(--bg)}
.modal-acts .btn-sm.danger{background:#ef4444;color:#fff}
.modal-acts .btn-sm.danger:hover{background:#dc2626}

/* Responsive */
@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:1024px){
    .sidebar{transform:translateX(-100%)}.sidebar.open{transform:translateX(0)}
    .main{margin-left:0;width:100%}.topbar{left:0;right:0}
    .mobile-toggle{display:flex}.content{padding:1.25rem 1.125rem}.topbar{padding:0 1.125rem}
    .two-col{grid-template-columns:1fr}
}
@media(max-width:768px){
    .stats-grid{grid-template-columns:repeat(2,1fr);gap:.75rem}.stat-bar{margin-top:.75rem}
    .dash-welcome-text h1{font-size:1.5rem}.welcome-date{display:none}
}
@media(max-width:520px){
    .content{padding:.875rem}.topbar{padding:0 .875rem}.topbar-title{font-size:1rem}
    .stats-grid{grid-template-columns:repeat(2,1fr);gap:.625rem}
    .dash-welcome-text h1{font-size:1.3rem}.modal-box{padding:1.75rem 1.125rem}
    .chip-name,.chip-role{display:none}.admin-chip{padding:.3125rem .4375rem}
}
@media(max-width:380px){.stats-grid{gap:.5rem}.summary-grid{grid-template-columns:1fr}}
</style>
<?= \App\Support\Ui\Theme::head() ?>
<style>body{--k-ok:#173dff}html[data-theme="dark"] body{--k-ok:#6f86ff}</style>
</head>
<body>

<?php // Menu commun de l'administration (admin_layout.php) : une seule copie, mêmes entrées (API comprise) et même style sur toutes les pages.
require_once app_path('Legacy/admin_layout.php');
adminSidebar('dashboard', [], $admin_initials, $admin_avatar_url, $admin_name, $admin_email, $admin_id, (int) ($nb_notifs_total ?? 0)); ?>

<!-- MAIN -->
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <button class="mobile-toggle" onclick="toggleSidebar()">
                <svg viewBox="0 0 24 24"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div>
                <div class="topbar-title">Tableau de bord</div>
            </div>
        </div>
        <div class="topbar-right">
            <?php if (adminCan('payment-history')) { adminModeSwitch(); } ?>
            <?php adminOutils(); ?>
            <a href="<?= BASE_PATH ?>/admin/notifications" class="topbar-btn" id="adminNotifBtn" title="Notifications">
                <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <?php if ($nb_notifs_total > 0): ?><span class="notif-badge" id="adminNotifCount"><?= $nb_notifs_total > 99 ? '99+' : $nb_notifs_total ?></span><?php endif; ?>
            </a>
        </div>
    </header>
<?php bandeauMaintenance(); ?>

    <div class="content">

        <!-- Welcome -->
        <div class="dash-welcome">
            <div class="dash-welcome-text">
                <h1>Bonjour, <span><?= htmlspecialchars($admin_prenom) ?></span>
                </h1>
            </div>
        </div>

        <!-- Bandeau permissions pour admin non super -->
        <?php if (!$isSuperAdmin): ?>
        <div class="perm-banner">
            <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <div>
                <strong>Accès restreint</strong> — Vous avez accès aux sections suivantes uniquement :
                <div class="perm-tags" style="margin-top:.3125rem">
                    <?php foreach ($perms as $p): ?>
                    <span class="perm-tag"><?= htmlspecialchars(\App\Support\Admin\Droits::SECTIONS[$p][0] ?? $p) ?></span>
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
            <div class="stat-card ph-kpi ph-ok blue">
                <div class="stat-card-inner">
                    <div class="stat-content">
                        <div class="stat-value ph-v"><?= number_format((float) $totalUsers, 0, ",", "\u{00A0}") ?></div>
                        <div class="stat-label ph-l">Utilisateurs</div>
                        <?php if ($newToday > 0): ?><div class="stat-trend up">+<?= $newToday ?> aujourd'hui</div><?php endif; ?>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $activePct ?>%"></div></div>
            </div>
            <div class="stat-card ph-kpi ph-ok purple">
                <div class="stat-card-inner">
                    <div class="stat-content">
                        <div class="stat-value ph-v"><?= number_format((float) $totalPortfolios, 0, ",", "\u{00A0}") ?></div>
                        <div class="stat-label ph-l">Portfolios</div>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $totalPortfolios > 0 ? min(100, $totalPortfolios / 2) : 5 ?>%"></div></div>
            </div>
            <div class="stat-card ph-kpi ph-ok orange">
                <div class="stat-card-inner">
                    <div class="stat-content">
                        <div class="stat-value ph-v"><?= number_format((float) $totalCVs, 0, ",", "\u{00A0}") ?></div>
                        <div class="stat-label ph-l">CV créés</div>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $totalCVs > 0 ? min(100, $totalCVs * 5) : 5 ?>%"></div></div>
            </div>
            <?php if (adminCan('payment-history')): ?><div class="stat-card ph-kpi ph-ok green">
                <div class="stat-card-inner">
                    <div class="stat-content">
                        <div class="stat-value ph-v" id="revValue" style="font-size:1.55rem"><?= htmlspecialchars(\App\Support\Paiement\Devises::total($totalRevenue)) ?></div>
                        <div class="stat-label ph-l">Revenus reçus</div>
                    </div>
                </div>
                <div class="stat-bar"><div class="stat-bar-fill" data-width="<?= $totalRevenue > 0 ? '72%' : '5%' ?>"></div></div>
            </div><?php endif; ?>
        </div>

        <!-- 2 colonnes -->
        <div class="two-col">
            <?php if (adminCan('users')): ?><div class="card">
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
                                    <img src="<?= htmlspecialchars($u['avatar_url']) ?>" alt="" onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
                                    <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center"><?= $u['initials'] ?></span>
                                <?php else: ?><?= $u['initials'] ?><?php endif; ?>
                            </div>
                            <div class="user-info">
                                <div class="user-name"><?= htmlspecialchars($u['fullname'] ?: '—') ?></div>
                                <div class="user-email"><?= htmlspecialchars($u['email']) ?></div>
                            </div>
                            <div class="user-time"><?= $u['time_ago'] ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div><?php endif; ?>

            <?php if (adminCan('payment-history')): ?><div class="card">
                <div class="card-header">
                    <div class="card-title">Paiements récents</div>
                    <?php if(adminCan('payment-history')): ?><a href="<?= BASE_PATH ?>/admin/payment-history" class="card-link">Tous voir →</a><?php endif; ?>
                </div>
                <div class="card-body" id="phPaiementsRecents">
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
                                <div class="pay-detail"><?= htmlspecialchars(ucfirst($pay['type'] ?? '—')) ?> · <?= htmlspecialchars($pay['etape_libelle']) ?><?= $pay['moyen_libelle'] ? ' · ' . htmlspecialchars($pay['moyen_libelle']) : '' ?> · <?= $pay['time_ago'] ?></div>
                            </div>
                            <div class="pay-amount"><?= htmlspecialchars($pay['montant_lisible']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div><?php endif; ?>
        </div>

    </div><!-- /content -->
</div><!-- /main -->

<?= \App\Support\Paiement\Devises::script() ?>
<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebarOverlay').classList.toggle('show');}
function openLogoutModal(){document.getElementById('logoutModal').classList.add('open')}
function closeLogoutModal(){document.getElementById('logoutModal').classList.remove('open')}
document.getElementById('logoutModal').addEventListener('click',function(e){if(e.target===this)closeLogoutModal()});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeLogoutModal()});

// ── Interrupteur Sandbox / Live des revenus (partagé avec Historique paiements) ──
const REV_MODE_STATS = <?= json_encode(adminCan('payment-history') ? $modeStats : (object) [],   /* jamais un montant sans le droit (D-152) */ JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
const REV_MODE_STORAGE_KEY = 'ph_admin_rev_mode';

function applyRevMode(mode, save) {

    const valueEl  = document.getElementById('revValue');
    const switchEl = document.getElementById('revModeSwitch');
    if (!valueEl || !switchEl) return;
    const stats = REV_MODE_STATS[mode] || {count:0, total:0};
    valueEl.textContent = phArgent(stats.total);

    switchEl.querySelectorAll('.topbar-mode-btn').forEach(b => b.classList.toggle('active', b.dataset.mode === mode));
    if (save !== false) { try { localStorage.setItem(REV_MODE_STORAGE_KEY, mode); } catch(e){} }
}
function setRevMode(mode) { applyRevMode(mode, true); }

// Applique le mode déjà choisi (ex. depuis la page Historique paiements), sinon "live" par défaut
(function initRevMode(){
    let saved = phModeGarde();   // dernier choix fait sur cet appareil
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
/* D-059 : paiements récents en direct (initié, en cours, réussi, échoué) sans recharger le tableau de bord */
(function(){
    var dernier=null, zone=document.getElementById('phPaiementsRecents');
    if(!zone) return;
    function recharger(){
        fetch(location.pathname+location.search,{credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest','X-PH-Live':'1','Accept':'text/html'}})
            .then(function(r){ if(!r.ok) throw 0; return r.text(); })
            .then(function(html){
                var n=new DOMParser().parseFromString(html,'text/html').getElementById('phPaiementsRecents');
                if(n && n.innerHTML!==zone.innerHTML) zone.innerHTML=n.innerHTML;
            }).catch(function(){});
    }
    function verifier(){
        if(document.hidden) return;
        fetch('<?= BASE_PATH ?>/api/admin/paiements/version',{credentials:'same-origin',cache:'no-store',headers:{'X-Requested-With':'XMLHttpRequest'}})
            .then(function(r){ return r.ok ? r.json() : null; })
            .then(function(d){ if(!d||!d.success) return; if(dernier!==null && d.v!==dernier) recharger(); dernier=d.v; })
            .catch(function(){});
    }
    verifier(); setInterval(verifier,5000);
    document.addEventListener('visibilitychange',function(){ if(!document.hidden) verifier(); });
})();
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
