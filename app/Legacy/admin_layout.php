<?php
/**
 * pages/admin/_layout.php
 * Layout unifié admin — identique au dashboard
 */

if (!defined('APP_NAME')) {

}
if (!function_exists('getDB')) {

}

// ── Admin info ────────────────────────────────────────────────
$adminName    = $_SESSION['user_name']  ?? 'Admin';
$adminEmail   = $_SESSION['user_email'] ?? '';
$adminId      = (int)($_SESSION['user_id'] ?? 0);
$adminInitials = mb_strtoupper(
    mb_substr($adminName, 0, 1) .
    (strpos($adminName,' ')!==false ? mb_substr(strrchr($adminName,' '),1,1) : '')
);
$adminAvatar = null;

try {
    if (!isset($pdo)) $pdo = getDB();
    $r = $pdo->prepare("SELECT fullname, email, avatar_url FROM users WHERE id=? LIMIT 1");
    $r->execute([$adminId]);
    $dbA = $r->fetch(PDO::FETCH_ASSOC);
    if ($dbA) {
        $adminName    = $dbA['fullname']   ?? $adminName;
        $adminEmail   = $dbA['email']      ?? $adminEmail;
        $adminAvatar  = $dbA['avatar_url'] ?? null;
        $adminInitials = mb_strtoupper(
            mb_substr($adminName,0,1) .
            (strpos($adminName,' ')!==false ? mb_substr(strrchr($adminName,' '),1,1) : '')
        );
    }
} catch(Exception $e){}

// ── Chargement dynamique du nom de l'application ──────────────
$dynamicAppName = APP_NAME;
try {
    if (!isset($pdo)) $pdo = getDB();
    $nameRow = $pdo->query("SELECT setting_value FROM settings WHERE setting_key='app_name' LIMIT 1")->fetch();
    if ($nameRow && !empty($nameRow['setting_value'])) {
        $dynamicAppName = $nameRow['setting_value'];
    }
} catch(Exception $e) {}

// ── Permissions de l'admin connecté ───────────────────────────
// Super administrateur ou sections cochées, jamais autre chose (D-108)
$GLOBALS['adminPermissions'] = [];
$GLOBALS['adminHasAllPerms'] = \App\Support\Admin\Droits::estSuper();
$GLOBALS['adminPermissions'] = auth()->check() ? \App\Support\Admin\Droits::de(auth()->user()) : [];

if (!function_exists('adminCan')) {
    function adminCan(string $perm): bool {
        if ($GLOBALS['adminHasAllPerms'] ?? false) return true;
        return in_array($perm, $GLOBALS['adminPermissions'] ?? [], true);
    }
}

if (!function_exists('requireAdminPerm')) {
    function requireAdminPerm(string $perm): void {
        if (adminCan($perm)) return;
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
        if ($isAjax || (defined('ADMIN_API_PAGE') && ADMIN_API_PAGE)) {
            ph_header('Content-Type: application/json');
            ph_status(403);
            echo json_encode(['error' => 'Acces refuse. Permission insuffisante.', 'code' => 403]);
            ph_exit();
        }
        abort(403);
    }
}

// ── Support count (badge dans la sidebar) ────────────────────
$nb_unread_support = 0;
$nb_support_convs = 0; // discussions non lues (une par utilisateur), pour la pastille « Support »
$nb_notifs_payments = 0;
$totalNotifs = 0;
$navItems = []; // Variable requise par adminSidebar() — toujours initialisée ici
try {
    if (!isset($pdo)) $pdo = getDB();
    $nb_unread_support = (int)$pdo->query("SELECT COUNT(*) FROM support_messages WHERE sender='user' AND is_read=0")->fetchColumn();
    $nb_support_convs = (int)$pdo->query("SELECT COUNT(DISTINCT sm.user_id) FROM support_messages sm JOIN users u ON u.id=sm.user_id WHERE sm.sender='user' AND sm.is_read=0")->fetchColumn();
    // Paiements non vus via la nouvelle table dédiée
    $nb_notifs_payments = 0;
    try {
        /* DDL gere par les migrations */
        $nb_notifs_payments = (int)$pdo->query("SELECT COUNT(*) FROM admin_payment_notifications WHERE is_read=0")->fetchColumn();
    } catch(Exception $e){}
    // Pas de compteur pour une section non cochée
    if (! adminCan('support')) $nb_unread_support = $nb_support_convs = 0;
    if (! adminCan('payment-history')) $nb_notifs_payments = 0;
    if (! \App\Support\Admin\Droits::alerte('support')) $nb_unread_support = 0;   // alerte décochée : plus de cloche, la section garde son compteur (D-152)
    if (! \App\Support\Admin\Droits::alerte('paiements')) $nb_notifs_payments = 0;
    $totalNotifs = $nb_unread_support + $nb_notifs_payments;
} catch(Exception $e){}

// ── CSS global identique au dashboard ────────────────────────
function adminCSS() { echo \App\Support\Ui\Theme::head(); ?>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
    --bg:#F0F2F8;--bg-card:#FFFFFF;
    --sidebar:#1a1f36;--sidebar-2:#252d4a;--sidebar-active:#2e3a5e;
    --text:#1a1f36;--text-2:#5a6282;--text-3:#64708a;
    --accent:#173dff;--accent-2:#3a0ca3;
    --grad:#173dff;
    --grad-soft:rgba(23,61,255,.09);
    --grad-green:#06d6a0;
    --grad-orange:#f8961e;
    --grad-blue:#4cc9f0;
    --grad-red:#ef233c;
    --success:#047857;--success-soft:rgba(6,214,160,.10);
    --warning:#b45309;--warning-soft:rgba(248,150,30,.10);
    --danger:#ef233c;--danger-soft:rgba(239,35,60,.10);
    --info:#4cc9f0;--info-soft:rgba(76,201,240,.10);
    --border:rgba(23,61,255,.15);--border-card:rgba(0,0,0,.07);
    --accent-soft:rgba(23,61,255,.10);
    --shadow:0 4px 24px rgba(23,61,255,.12);
    --shadow-lg:0 20px 60px rgba(23,61,255,.18);
    --shadow-sm:0 2px 8px rgba(26,31,54,.07);
    --shadow-md:0 8px 24px rgba(26,31,54,.10);
    --radius:16px;--radius-sm:10px;--radius-lg:22px;
    --sidebar-w:16.25rem;--topbar-h:4.25rem;
    --surface:#fff;
    --font-display:'Instrument Serif',Georgia,serif;
    --font-display-alt:'Syne',sans-serif;
    --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1);
    --transition:all .25s var(--ease);
}
html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:.25rem;height:.25rem}
::-webkit-scrollbar-thumb{background:rgba(23,61,255,.2);border-radius:10px}

/* ── SIDEBAR ─────────────────────────────────── */
.sidebar{width:var(--sidebar-w);min-width:var(--sidebar-w);background:var(--sidebar);height:100vh;height:100dvh;position:fixed;top:0;left:0;display:flex;flex-direction:column;z-index:200;transition:transform .3s ease;border-right:1px solid rgba(255,255,255,.04);overflow:hidden}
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
.nav-badge.blue{background:var(--grad-blue)}
.nav-item.danger:hover{background:rgba(239,35,60,.1);color:#f87171}
.sidebar-footer{padding:.625rem .75rem .875rem;border-top:1px solid rgba(255,255,255,.05);flex-shrink:0;background:var(--sidebar)}
.sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.6);z-index:199}
.sidebar-overlay.show{display:block}

/* ── MAIN ─────────────────────────────────────── */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;width:calc(100% - var(--sidebar-w));overflow-x:clip;padding-top:var(--topbar-h)}

/* ── TOPBAR ──────────────────────────────────── */
.topbar{height:var(--topbar-h);background:rgba(240,242,248,.95);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(23,61,255,.1);display:flex;align-items:center;justify-content:space-between;padding:0 1.75rem;position:fixed;top:0;left:var(--sidebar-w);right:0;z-index:100;transition:left .3s ease}
.topbar-left{display:flex;align-items:center;gap:.875rem;min-width:0}
.topbar-title{font-family:var(--font-display);font-size:1.15rem;font-weight:600;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.875rem;color:var(--text-3);margin-top:.1875rem}
.topbar-right{display:flex;align-items:center;gap:.5rem;flex-shrink:0}
.topbar-btn{width:2.5rem;height:2.5rem;border-radius:.6875rem;background:var(--bg-card);border:1px solid rgba(23,61,255,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);position:relative;text-decoration:none;cursor:pointer;flex-shrink:0}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent-texte, var(--accent))}
.topbar-btn svg{width:1.125rem;height:1.125rem;stroke:currentColor;fill:none;stroke-width:2}
.notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.5rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
.notif-count{position:absolute;top:.3125rem;right:.3125rem;min-width:1rem;height:1rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:3.125rem;padding:0 .1875rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1}
.admin-chip{display:flex;align-items:center;gap:.5rem;padding:.3125rem .75rem .3125rem .375rem;border-radius:.5rem;background:var(--bg-card);border:1px solid var(--border-card);cursor:default}
.chip-avatar{width:1.875rem;height:1.875rem;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:600;font-size:.875rem;color:#fff;overflow:hidden;flex-shrink:0;position:relative}
.chip-avatar img{width:100%;height:100%;object-fit:cover}
.chip-name{font-size:.875rem;font-weight:600;color:var(--text);line-height:1.2}
.chip-role{font-size:.875rem;color:var(--text-3);margin-top:1px}
.mobile-toggle{display:none;align-items:center;justify-content:center;width:2.5rem;height:2.5rem;border-radius:.6875rem;background:var(--bg-card);border:1px solid var(--border-card);color:var(--text-2);cursor:pointer;flex-shrink:0}
.mobile-toggle svg{width:1.25rem;height:1.25rem;stroke:currentColor;fill:none;stroke-width:2}

/* ── CONTENT ─────────────────────────────────── */
.content{padding:1.75rem;flex:1;width:100%;max-width:100%;overflow-x:clip}

/* ── MODAL LOGOUT ────────────────────────────── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeInM .2s ease}
@keyframes fadeInM{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:1.25rem;padding:2.25rem 1.75rem;max-width:25rem;width:calc(100% - 2rem);text-align:center;box-shadow:0 24px 80px rgba(0,0,0,.3);animation:popUpM .25s ease}
@keyframes popUpM{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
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

/* ── STATS MINI ICONS ───────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:.875rem;margin-bottom:1.375rem}/* une seule couleur pour toutes les icônes de statistiques (21/12/2026, D-055 : palette sobre) */

/* ── NOTIFICATION BELL ───────────────────────── */
.topbar-btn{width:2.5rem;height:2.5rem;border-radius:.6875rem;background:var(--bg-card);border:1px solid rgba(23,61,255,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);position:relative;text-decoration:none;cursor:pointer;flex-shrink:0}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent-texte, var(--accent))}
.topbar-btn svg{width:1.125rem;height:1.125rem;stroke:currentColor;fill:none;stroke-width:2}

/* ── TOAST ───────────────────────────────────── */
.toast{position:fixed;bottom:1.5rem;right:1.5rem;display:flex;align-items:center;gap:.625rem;padding:.75rem 1.125rem;border-radius:.75rem;background:var(--text);color:#fff;font-size:.875rem;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,.25);z-index:10050;transform:translateY(20px);opacity:0;pointer-events:none;transition:all .3s ease;max-width:21.25rem}
.toast.show{transform:translateY(0);opacity:1}
.toast.success{background:#0f9b6e}
.toast.error{background:#c92335}
.toast-icon{width:1.125rem;height:1.125rem;flex-shrink:0;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round}

/* ── RESPONSIVE ──────────────────────────────── */
@media(max-width:1024px){
    .sidebar{transform:translateX(-100%)}
    .sidebar.open{transform:translateX(0)}
    .main{margin-left:0;width:100%}
    .topbar{left:0;right:0}
    .mobile-toggle{display:flex}
    .content{padding:1.25rem 1.125rem}
    .topbar{padding:0 1.125rem}
}
@media(max-width:768px){
    .content{padding:1rem}
    .topbar{padding:0 1rem}
    .stats-row,.stats-grid{grid-template-columns:repeat(2,1fr)!important}
    .forms-row,.two-col{grid-template-columns:1fr!important}
    .pm-grid{grid-template-columns:1fr!important}
}
@media(max-width:520px){
    .content{padding:.75rem}
    .topbar{padding:0 .75rem}
    .topbar-title{font-size:.95rem}
    .chip-name,.chip-role{display:none}
    .admin-chip{padding:.3125rem .4375rem}
    .topbar-breadcrumb{display:none}
}
/* Interrupteur Sandbox / Live — en-tête (partagé entre Tableau de bord et Historique paiements) */
.topbar-mode-switch{margin-right:.5rem}
.topbar-mode-btn{display:none;align-items:center;gap:.5625rem;height:2.5rem;padding:0 .875rem 0 .625rem;border:1px solid var(--border-card);border-radius:.625rem;background:var(--bg-card);color:var(--text-1,inherit);font:600 .875rem/1 'Inter',system-ui,sans-serif;cursor:pointer;white-space:nowrap}
.topbar-mode-btn.active{display:inline-flex}
.topbar-mode-btn i{position:relative;width:2.125rem;height:1.25rem;border-radius:1.25rem;background:#0a8f63;flex:none}
.topbar-mode-btn i::after{content:"";position:absolute;top:.1875rem;left:1.0625rem;width:.875rem;height:.875rem;border-radius:50%;background:#fff}
.topbar-mode-btn.sandbox i{background:#c2670a}.topbar-mode-btn.sandbox i::after{left:.1875rem}
@media(max-width:640px){.topbar-mode-switch{margin-right:0;flex:none}.topbar-mode-btn{padding:0 .5625rem 0 .4375rem;gap:.375rem;font-size:.875rem}.topbar-left>div{min-width:0}.topbar-title{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;line-height:1.3}}
.topbar-mode-btn:focus-visible{outline:3px solid #173dff;outline-offset:2px}
/* Au doigt : aucun bouton de l'administration sous 40 px (les styles des pages viennent après : !important). */
@media(max-width:768px){
  .topbar-mode-btn,.action-btn,.tpl-overlay-btn,.m-card-btn,.sn-copy,.content .btn-ghost{min-height:2.5rem!important;min-width:2.5rem;justify-content:center}
  .pm-eye{width:2.5rem!important;height:2.5rem!important}
}
</style>
<?php }

// ── adminSidebar ──────────────────────────────────────────────
function adminSidebar($activePage, $navItems=[], $adminInitials='A', $adminAvatar=null, $adminName='Admin', $adminEmail='', $adminId=0, $totalNotifs=0) {
    global $nb_support_convs, $dynamicAppName;
    $isSuperAdmin = ! empty($GLOBALS['adminHasAllPerms']);
    $nb_support = $nb_support_convs ?? 0;
    $appName    = $dynamicAppName ?? APP_NAME;
    echo \App\Support\Ui\Theme::head();
    ?>
<style>
/* Menu de l'administration : mêmes couleurs, police et tailles que le menu de l'espace utilisateur (public/css/ph-sidebar.css, variables --phs-*).
   Placé ici (après les styles de la page) pour s'appliquer à toutes les pages, Tableau de bord compris ; le thème sombre change les variables. */
.sidebar{background:var(--phs-bg,#f4f7fa);border-right:1px solid var(--phs-border,#dbdee2);font-family:var(--ph-font,'Inter',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif);font-size:.875rem;color:var(--phs-text,#1f2430)}
.sidebar::after{display:none}
.sidebar-header{padding:1rem 1rem .875rem;border-bottom:1px solid var(--phs-border,#dbdee2)}
.sidebar-logo{font-family:inherit;font-weight:600;font-size:.875rem;color:var(--phs-text,#1f2430)}
.sidebar .logo-box{width:2rem;height:2rem;border-radius:.5625rem;background:var(--phs-accent,#173dff);box-shadow:0 1px 2px rgba(16,24,40,.08)}
.sidebar .logo-box svg{width:1rem;height:1rem;stroke-width:2.2}
.sidebar .logo-tagline{opacity:1;color:var(--phs-muted,#6b7280);font-size:.875rem;font-family:inherit}
.sidebar .logo-badge{background:var(--phs-active-bg,rgba(23,61,255,.14));color:var(--phs-active-ink,#2f3a8c);letter-spacing:0;text-transform:none;font-size:.875rem;font-weight:600;border-radius:.375rem;padding:1px .4375rem}
.sidebar-user{padding:.75rem 1rem;border-bottom:1px solid var(--phs-border,#dbdee2)}
.sidebar .s-user-avatar{width:2.25rem;height:2.25rem;background:var(--phs-accent,#173dff);box-shadow:none;border:0;font-size:.875rem}
.sidebar .s-user-name{color:var(--phs-text,#1f2430);font-weight:600;font-size:.875rem}
.sidebar .s-user-email{color:var(--phs-muted,#6b7280);font-size:.875rem}
.sidebar .admin-badge-pill{background:var(--phs-active-bg,rgba(23,61,255,.14));color:var(--phs-active-ink,#2f3a8c);border:0;border-radius:.375rem;font-size:.875rem;font-weight:600}
.sidebar .s-online{box-shadow:none}
.sidebar-nav{padding:.625rem .5rem .5rem}
.sidebar .nav-section-label{color:var(--phs-muted,#6b7280);text-transform:none;letter-spacing:0;font-size:.875rem;font-weight:500;padding:.75rem .625rem .25rem}
.sidebar .nav-item{min-height:var(--phs-item-h,2rem);padding:.375rem .625rem;border-radius:.5rem;font-size:.875rem;font-weight:500;color:var(--phs-text-2,#2b3040);margin-bottom:1px}
.sidebar .nav-item:hover{background:var(--phs-hover,rgba(15,23,42,.05));color:var(--phs-text,#1f2430)}
.sidebar .nav-item.active{background:var(--phs-active-bg,rgba(23,61,255,.14));color:var(--phs-active-ink,#2f3a8c);font-weight:600}
.sidebar .nav-item.active::before{display:none}
.sidebar .nav-item svg{width:1rem;height:1rem;stroke-width:1.75}
.sidebar .nav-badge{border-radius:.375rem}
.sidebar .nav-item.danger{color:var(--phs-danger,#dc2626)}
.sidebar .nav-item.danger:hover{background:rgba(220,38,38,.08);color:var(--phs-danger,#dc2626)}
.sidebar-footer{background:var(--phs-bg,#f4f7fa);border-top:1px solid var(--phs-border,#dbdee2);padding:.5rem .5rem .75rem}
.sidebar-footer{position:relative}
.am-user{display:flex;align-items:center;gap:.625rem;width:100%;padding:.5rem;border:0;border-radius:.625rem;background:none;color:var(--phs-text,#1f2430);font:inherit;text-align:left;cursor:pointer}
.am-user:hover,.am-user[aria-expanded="true"]{background:var(--phs-hover,rgba(15,23,42,.05))}
.am-avatar{width:2rem;height:2rem;flex:0 0 2rem;border-radius:50%;overflow:hidden;display:grid;place-items:center;background:var(--phs-accent,#173dff);color:#fff;font-size:.875rem;font-weight:600}
.am-avatar img{width:100%;height:100%;object-fit:cover}
.am-mail{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.875rem}
.am-menu{position:absolute;left:.5rem;right:.5rem;bottom:calc(100% + .25rem);max-height:calc(100vh - 5.625rem);overflow-y:auto;padding:.375rem;border-radius:.5rem;background:var(--bg-card,#fff);border:1px solid var(--phs-border,#dbdee2);box-shadow:0 12px 32px rgba(15,23,42,.14);z-index:5}
.am-menu[hidden],.am-sub[hidden]{display:none}
.am-item{display:flex;align-items:center;gap:.625rem;width:100%;min-height:2.125rem;padding:0 .5rem;border:0;border-radius:.5rem;background:none;color:var(--phs-text-2,#2b3040);font:inherit;font-size:.875rem;font-weight:500;text-align:left;text-decoration:none;cursor:pointer}
.am-item:hover,.am-item.active{background:var(--phs-hover,rgba(15,23,42,.05))}
.am-item svg,.am-user svg{width:1rem;height:1rem;flex:0 0 auto;fill:none;stroke:currentColor;stroke-width:1.75;stroke-linecap:round;stroke-linejoin:round}
.am-item .am-chev,.am-end{margin-left:auto}
.am-item[aria-expanded="true"] .am-chev{transform:rotate(90deg)}
.am-sub .am-item{padding-left:2.125rem;cursor:default}
.am-soon{opacity:.6}
.am-sep{height:1px;margin:.3125rem .125rem;background:var(--phs-border,#dbdee2)}
.am-danger{color:var(--phs-danger,#dc2626)}
</style>

<!-- LOGOUT MODAL -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal-box">
        <div class="modal-icon"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div>
        <div class="modal-title-txt">Se déconnecter ?</div>
        <div class="modal-sub">Vous allez quitter l'administration. Toutes les modifications ont été sauvegardées.</div>
        <div class="modal-acts">
            <button class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button>
            <form id="ph-logout-form-admin" method="POST" action="<?= BASE_PATH ?>/logout" style="display:none"><?= csrf_field() ?></form>
            <a href="#" onclick="document.getElementById('ph-logout-form-admin').submit();return false" class="btn-sm danger">Se déconnecter</a>
        </div>
    </div>
</div>
<?php include resource_path('views/user/partials/popups-assets.php'); ?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?= BASE_PATH ?>/admin/dashboard" class="sidebar-logo">
            <div class="logo-box"><?= \App\Support\Ui\Plateforme::symbole() ?></div>
            <div><?= htmlspecialchars($appName) ?><span class="logo-tagline">Espace Administration</span><span class="logo-badge"><?= ! empty($isSuperAdmin) ? 'Super Admin' : 'Admin' ?></span></div>
        </a>
    </div>
    <div class="sidebar-scroll">
        <nav class="sidebar-nav">
            <div class="nav-section-label">Principal</div>
            <?php if(adminCan('dashboard')): ?>
            <a href="<?= BASE_PATH ?>/admin/dashboard" class="nav-item <?= $activePage==='dashboard'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span class="nav-item-text">Tableau de bord</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('users')): ?>
            <div class="nav-section-label" style="margin-top:.5rem">Gestion</div>
            <?php endif; ?>
            <?php if(adminCan('users')): ?>
            <a href="<?= BASE_PATH ?>/admin/users" class="nav-item <?= $activePage==='users'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                <span class="nav-item-text">Utilisateurs</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('portfolios')): ?>
            <a href="<?= BASE_PATH ?>/admin/ocean-portfolio" class="nav-item <?= $activePage==='ocean-portfolio'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/><path d="M8 21h8M12 17v4"/></svg>
                <span class="nav-item-text">CV & Portfolios</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('offres-emploi')): ?>
            <a href="<?= BASE_PATH ?>/admin/offres-emploi" class="nav-item <?= $activePage==='offres-emploi'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg>
                <span class="nav-item-text">Offres d'emploi</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('api') || adminCan('payment-methods')): ?>
            <a href="<?= BASE_PATH ?><?= adminCan('api') ? '/admin/api' : '/admin/payment-methods' ?>" class="nav-item <?= in_array($activePage, ['api', 'payment-methods'], true)?'active':'' ?>">
                <svg viewBox="0 0 24 24"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 11-7.778 7.778 5.5 5.5 0 017.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                <span class="nav-item-text">API</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('payment-history') || adminCan('retrait') || adminCan('subscriptions')): ?>
            <div class="nav-section-label" style="margin-top:.5rem">Paiements</div>
            <?php endif; ?>
            <?php /* « Moyens de paiement » : géré dans Administration › API (onglet « Moyens de paiement »), plus d'entrée dans la barre (13/12/2026) */ ?>
            <?php if(adminCan('payment-history')): ?>
            <a href="<?= BASE_PATH ?>/admin/payment-history" class="nav-item <?= $activePage==='payment-history'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span class="nav-item-text">Historique paiements</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('retrait')): ?>
            <a href="<?= BASE_PATH ?>/admin/retrait" class="nav-item <?= $activePage==='retrait'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/><line x1="5" y1="21" x2="19" y2="21"/></svg>
                <span class="nav-item-text">Retrait</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('subscriptions')): ?>
            <a href="<?= BASE_PATH ?>/admin/subscriptions" class="nav-item <?= $activePage==='subscriptions'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span class="nav-item-text">Abonnements</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('templates')): ?>
            <div class="nav-section-label" style="margin-top:.5rem">Contenu</div>
            <a href="<?= BASE_PATH ?>/admin/templates" class="nav-item <?= ($activePage==='templates'||$activePage==='cv-templates')?'active':'' ?>">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
                <span class="nav-item-text">Templates</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('diffusion') || adminCan('support')): ?>
            <div class="nav-section-label" style="margin-top:.5rem">Système</div>
            <?php endif; ?>
            <?php if(adminCan('diffusion')): ?>
            <a href="<?= BASE_PATH ?>/admin/diffusion" class="nav-item <?= $activePage==='diffusion'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.64a19.79 19.79 0 01-3.07-8.67A2 2 0 012 .85h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0120 16h2.92z"/></svg>
                <span class="nav-item-text">Diffusion</span>
            </a>
            <?php endif; ?>
            <?php if(adminCan('support')): ?>
            <a href="<?= BASE_PATH ?>/admin/support" class="nav-item <?= $activePage==='support'?'active':'' ?>">
                <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                <span class="nav-item-text">Support</span>
                <span class="nav-badge" id="sidebarSupportBadge" style="display:<?= $nb_support>0?'inline-block':'none' ?>"><?= $nb_support>99?'99+':$nb_support ?></span>
            </a>
            <?php endif; ?>
        </nav>
    </div>
    <div class="sidebar-footer">
        <?php $amEmail = (string) ($adminEmail !== '' ? $adminEmail : ($_SESSION['user_email'] ?? $adminName)); ?>
        <div class="am-menu" id="amMenu" hidden>
            <?php if(adminCan('settings')): ?>
            <a class="am-item<?= $activePage==='settings'?' active':'' ?>" href="<?= BASE_PATH ?>/admin/settings"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>Paramètres</a>
            <?php endif; ?>
            <button type="button" class="am-item" data-am-sub="amTheme" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>Thème<svg class="am-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
            <div class="am-sub" id="amTheme" hidden><button type="button" class="am-item" role="menuitemradio" data-fly-theme="system">Système<span class="am-end ph-fly-check">✓</span></button><button type="button" class="am-item" role="menuitemradio" data-fly-theme="light">Clair<span class="am-end ph-fly-check">✓</span></button><button type="button" class="am-item" role="menuitemradio" data-fly-theme="dark">Sombre<span class="am-end ph-fly-check">✓</span></button></div>
            <button type="button" class="am-item" data-am-sub="amLang" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 010 20 15 15 0 010-20z"/></svg>Langue<svg class="am-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg></button>
            <div class="am-sub" id="amLang" hidden>
                <div class="am-item" aria-current="true">Français<span class="am-end">✓</span></div>
                <div class="am-item am-soon">English<span class="am-end">Bientôt</span></div>
            </div>
            <?php if(adminCan('support')): ?>
            <a class="am-item" href="<?= BASE_PATH ?>/admin/support"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 015.8 1c0 2-3 3-3 3M12 17h.01"/></svg>Aide et support</a>
            <?php endif; ?>
            <div class="am-sep"></div>
            <a class="am-item" href="#installer" data-ph-installer><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2.5"/><path d="M12 7v7M9 11l3 3 3-3M10 18h4"/></svg>Installer l'application</a>
            <div class="am-sep"></div>
            <button type="button" class="am-item am-danger" onclick="openLogoutModal()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>Se déconnecter</button>
        </div>
        <button type="button" class="am-user" id="amBtn" aria-expanded="false" aria-controls="amMenu">
            <span class="am-avatar"><?php if($adminAvatar): ?><img src="<?= htmlspecialchars($adminAvatar) ?>" alt="" onerror="this.remove()"><?php else: ?><?= htmlspecialchars($adminInitials) ?><?php endif; ?></span>
            <span class="am-mail"><?= htmlspecialchars($amEmail) ?></span>
            <svg class="am-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
        </button>
    </div>
</aside>
<script>
(function () {
    var b = document.getElementById('amBtn'), m = document.getElementById('amMenu');
    if (!b || !m) return;
    function set(o) { m.hidden = !o; b.setAttribute('aria-expanded', o ? 'true' : 'false'); }
    b.addEventListener('click', function (e) { e.stopPropagation(); set(m.hidden); });
    document.addEventListener('click', function (e) { if (!m.contains(e.target) && !b.contains(e.target)) set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
    m.addEventListener('ph:choix', function () { set(false); });
    document.addEventListener('DOMContentLoaded', function () { if (window.phFly) window.phFly(m, 'data-am-sub'); });
})();
</script>
<?php }

// ── adminTopbar ───────────────────────────────────────────────
/** Rappel tant que le site est fermé aux utilisateurs : à appeler sous l'en-tête de chaque page. */
function bandeauMaintenance() { ?>
<?php if (\App\Models\Setting::value('maintenance_mode') === '1'): ?>
<div role="status" style="margin:1rem 1.75rem 0;padding:.625rem .875rem;border-radius:.625rem;border:1px solid var(--warning,#f59e0b);color:var(--text);font-size:.875rem">Le site est en maintenance : seuls les administrateurs y ont accès. <a href="<?= BASE_PATH ?>/admin/settings" style="color:var(--accent-texte, var(--accent,#173dff));font-weight:600">Réouvrir le site</a></div>
<?php endif; ?>
<?php }

/** Bouton « Mes outils » de la barre du haut (D-095) : tout ce qui sert à piloter le site, avec une pastille quand quelque chose demande une action. */
function adminOutils() {
    $super = adminCan('commande');
    $l = array_filter([
        $super ? ['/admin/commande', 'Centre de commandement', 'Le site en direct : personnes, attaques, ventes', 'M3 12h4l3 8 4-16 3 8h4'] : null,
        $super ? ['/admin/commande#ventes', 'Ventes', 'Argent encaissé, formules, moyens de paiement', 'M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6'] : null,
        $super ? ['/admin/commande#visiteurs', 'Visiteurs', 'D’où ils viennent, ce qu’ils ouvrent', 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M23 21v-2a4 4 0 00-3-3.900M16 3.100a4 4 0 010 7.800'] : null,
        $super ? ['/admin/commande#performances', 'Performances et erreurs', 'Pages lentes, erreurs à corriger', 'M12 6v6l4 2M12 22a10 10 0 100-20 10 10 0 000 20'] : null,
        $super ? ['/admin/commande#ia', 'Analyses de l’IA', 'Qui, quel modèle, réussites et échecs', 'M18 20V10M12 20V4M6 20v-6'] : null,
        $super ? ['/admin/commande#securite', 'Tentatives d’intrusion', 'Adresses suspectes, connexions, blocage', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z'] : null,
        $super ? ['/admin/commande#controles', 'Contrôle anti-fraude', 'Paiements, abonnements et accès vérifiés', 'M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11'] : null,
        $super ? ['/admin/commande#etat', 'État du site', 'Base, tâches de nuit, services, erreurs', 'M22 12h-6l-2 3h-4l-2-3H2M5.5 5.1L2 12v6a2 2 0 002 2h16a2 2 0 002-2v-6l-3.500-6.900A2 2 0 0016.800 4H7.200a2 2 0 00-1.700 1.100z'] : null,
    ]);
    if ($l === []) { return; } ?>
<div class="ao" id="adminOutils">
    <button type="button" class="ao-btn" aria-haspopup="menu" aria-expanded="false" aria-controls="aoMenu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z"/></svg><span>Mes outils</span><i id="aoPastille" hidden></i></button>
    <div class="ao-menu" id="aoMenu" role="menu" aria-label="Mes outils" hidden>
        <a class="ao-alerte" id="aoAlerte" role="menuitem" href="<?= BASE_PATH ?>/admin/commande" hidden></a>
        <?php foreach ($l as [$u, $n, $d, $i]): ?>
        <a role="menuitem" href="<?= BASE_PATH . $u ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $i ?>"/></svg><span><b><?= $n ?></b><small><?= $d ?></small></span></a>
        <?php endforeach; ?>
    </div>
</div>
<style>
.ao{position:relative}.ao-btn{position:relative;display:inline-flex;align-items:center;gap:.5rem;height:2.5rem;padding:0 .875rem;border:1px solid var(--border-card,rgba(0,0,0,.1));border-radius:.625rem;background:var(--bg-card,#fff);color:var(--text,#1f2430);font:600 .875rem 'Inter',system-ui,sans-serif;cursor:pointer}
.ao-btn:hover,.ao-btn[aria-expanded="true"]{border-color:#173dff}.ao svg{width:1.0625rem;height:1.0625rem;flex:0 0 auto;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.ao-btn i{position:absolute;top:-.3125rem;right:-.3125rem;min-width:1.125rem;height:1.125rem;padding:0 .3125rem;border-radius:.5625rem;background:#dc2626;color:#fff;font:600 .875rem/18px 'Inter',system-ui,sans-serif;text-align:center}.ao-btn i[hidden]{display:none}
.ao-menu{position:absolute;top:calc(100% + .5rem);right:0;z-index:1200;width:21.25rem;max-width:calc(100vw - 1.5rem);max-height:calc(100dvh - 5.625rem);overflow-y:auto;padding:.5rem;border:1px solid var(--border-card,rgba(0,0,0,.1));border-radius:.875rem;background:var(--bg-card,#fff);box-shadow:0 18px 48px rgba(15,23,42,.18)}.ao-menu[hidden]{display:none}
.ao-menu a{display:flex;align-items:center;gap:.75rem;min-height:3rem;padding:.4375rem .625rem;border-radius:.625rem;color:var(--text,#1f2430);text-decoration:none;font-family:'Inter',system-ui,sans-serif}.ao-menu a:hover,.ao-menu a:focus-visible{background:rgba(23,61,255,.09)}
.ao-menu a>svg{color:var(--accent-texte,#173dff)}.ao-menu b{display:block;font-size:.875rem;font-weight:600}.ao-menu small{display:block;font-size:.875rem;color:var(--text-3,#6b7280)}
.ao-menu .ao-alerte{display:block;margin-bottom:.375rem;padding:.625rem .75rem;border:1px solid #dc2626;color:#c81e1e;font-size:.875rem;font-weight:600}.ao-menu .ao-alerte[hidden]{display:none}html[data-theme="dark"] .ao-menu .ao-alerte{color:#f87171}
@media (max-width:768px){.ao-btn{width:2.5rem;padding:0;justify-content:center}.ao-btn span{display:none}.ao-menu{position:fixed;top:calc(var(--topbar-h,4.25rem) + .25rem);left:.75rem;right:.75rem;width:auto}}
</style>
<script>
(function () {
  var r = document.getElementById('adminOutils'), b = r.querySelector('.ao-btn'), m = document.getElementById('aoMenu');
  function f(o) { m.hidden = !o; b.setAttribute('aria-expanded', o ? 'true' : 'false'); }
  b.addEventListener('click', function () { f(m.hidden); });
  document.addEventListener('click', function (e) { if (!r.contains(e.target) || e.target.closest('.ao-menu a')) { f(false); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !m.hidden) { f(false); b.focus(); } });
  <?php if ($super): ?>
  // une alerte se voit depuis n'importe quelle page de l'administration
  var p = document.getElementById('aoPastille'), a = document.getElementById('aoAlerte'), deja = null;
  function pouls() {
    if (document.hidden) { return; }
    fetch('<?= BASE_PATH ?>/admin/commande', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': '<?= csrf_token() ?>', 'X-Requested-With': 'XMLHttpRequest' }, body: '{"action":"pouls"}' })
      .then(function (x) { return x.json(); }).then(function (d) {
        var l = d.alertes || [], g = l.filter(function (x) { return x.niveau === 'grave'; }); p.hidden = !l.length; p.textContent = l.length; b.setAttribute('aria-label', 'Mes outils' + (l.length ? ', ' + l.length + ' à regarder' : ''));
        a.hidden = !l.length; if (l.length) { a.textContent = l[0].titre; }
        var c = g.map(function (x) { return x.titre; }).join('|');
        if (deja !== null && c && c !== deja && !/\/admin\/commande$/.test(location.pathname) && typeof window.showToast === 'function') { window.showToast(g[0].titre + '. Ouvrez « Mes outils ».', 'error'); }
        deja = c;
      }).catch(function () {});
  }
  setTimeout(pouls, 1500); setInterval(pouls, 30000);
  <?php endif; ?>
})();
</script>
<?php }

/**
 * Interrupteur Sandbox / Live de la barre du haut : un seul bouton, qui écrit le mode affiché. Il choisit ce que montrent les pages d'argent
 * (tableau de bord, historique, retraits), seules pages où il est affiché ; il ne change jamais le mode des paiements des clients. Choix gardé sur l'appareil.
 */
function adminModeSwitch() { ?>
        <div class="topbar-mode-switch" id="revModeSwitch">
            <button type="button" class="topbar-mode-btn live active" data-mode="live" aria-label="Paiements affichés : Live. Passer à Sandbox" title="Vrais paiements affichés. Cliquer pour voir les essais" onclick="phBasculeMode('sandbox')"><i aria-hidden="true"></i>Live</button>
            <button type="button" class="topbar-mode-btn sandbox" data-mode="sandbox" aria-label="Paiements affichés : Sandbox. Passer à Live" title="Paiements d'essai affichés. Cliquer pour voir les vrais" onclick="phBasculeMode('live')"><i aria-hidden="true"></i>Sandbox</button>
        </div>
        <script>
        function phModeGarde() { try { return localStorage.getItem('ph_admin_rev_mode') === 'sandbox' ? 'sandbox' : 'live'; } catch (e) { return 'live'; } }
        function phBasculeMode(m) {
            if (typeof setRevMode === 'function') { setRevMode(m); } else {
                try { localStorage.setItem('ph_admin_rev_mode', m); } catch (e) {}
                phMontreMode(m);
                if (typeof showToast === 'function') { showToast(m === 'sandbox' ? 'Les pages de paiement montrent maintenant les essais (Sandbox).' : 'Les pages de paiement montrent maintenant les vrais paiements (Live).', 'success'); }
            }
            var b = document.querySelector('#revModeSwitch .active'); if (b) { b.focus(); }
        }
        function phMontreMode(m) { document.querySelectorAll('#revModeSwitch .topbar-mode-btn').forEach(function (b) { b.classList.toggle('active', b.dataset.mode === m); }); }
        phMontreMode(phModeGarde());
        </script>
<?php }

function adminTopbar($pageTitle, $breadcrumb, $totalNotifs, $adminInitials, $adminAvatar, $adminName, $showRevModeSwitch = false) {
    global $nb_unread_support, $nb_notifs_payments, $dynamicAppName;
    // Use totalNotifs param which includes both support + payment notifs
    // If $totalNotifs passed is 0 but there are support messages, use global
    $total = max((int)($totalNotifs ?? 0), (int)($nb_unread_support ?? 0) + (int)($nb_notifs_payments ?? 0));
    ?>
<header class="topbar">
    <div class="topbar-left">
        <button class="mobile-toggle" onclick="toggleSidebar()">
            <svg viewBox="0 0 24 24"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div>
            <div class="topbar-title"><?= $pageTitle ?></div>
        </div>
    </div>
    <div class="topbar-right">
        <?php if ($showRevModeSwitch) { adminModeSwitch(); }   // pages d'argent seulement ?>
        <?php adminOutils(); ?>
        <a href="<?= BASE_PATH ?>/admin/notifications" class="topbar-btn" id="adminNotifBtn" title="Notifications" onclick="markNotifSeen()">
            <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
            <?php if($total > 0): ?><span class="notif-badge" id="adminNotifCount"><?= $total > 99 ? '99+' : $total ?></span><?php endif; ?>
        </a>
    </div>
</header>
<?php bandeauMaintenance(); ?>
<?php }

// ── adminFooterScripts ────────────────────────────────────────
function adminFooterScripts() { ?>
<script src="<?= BASE_PATH ?>/js/ph-double.js?v=<?= (int) @filemtime(public_path('js/ph-double.js')) ?>"></script>
<script src="<?= BASE_PATH ?>/js/ph-volets.js?v=<?= (int) @filemtime(public_path('js/ph-volets.js')) ?>" defer></script>
<div id="adminToast" class="toast">
    <svg class="toast-icon" id="adminToastIcon" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
    <span id="adminToastMsg"></span>
</div>
<!-- ── Popup de confirmation personnalisée (remplace confirm()) ── -->
<style>
.cconfirm-overlay{display:none;position:fixed;inset:0;z-index:100000;background:rgba(10,14,36,.65);backdrop-filter:blur(5px);align-items:center;justify-content:center;padding:1rem}
.cconfirm-overlay.active{display:flex;animation:cconfirmFade .18s ease}
@keyframes cconfirmFade{from{opacity:0}to{opacity:1}}
.cconfirm-box{background:#fff;border-radius:1rem;max-width:26.25rem;width:100%;padding:1.75rem 1.625rem 1.375rem;box-shadow:0 20px 60px rgba(0,0,0,.3);text-align:center;animation:cconfirmPop .2s ease}
@keyframes cconfirmPop{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
.cconfirm-icon{width:3.25rem;height:3.25rem;border-radius:50%;background:#fef2f2;color:#dc2626;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem}
.cconfirm-icon svg{width:1.625rem;height:1.625rem}
.cconfirm-title{font-size:1.05rem;font-weight:600;color:#111827;margin-bottom:.5rem}
.cconfirm-msg{font-size:.9rem;color:#6b7280;line-height:1.55;margin-bottom:1.375rem;white-space:pre-line}
.cconfirm-actions{display:flex;gap:.625rem;justify-content:center}
.cconfirm-btn{flex:1;padding:.6875rem 1.125rem;border-radius:.625rem;font-size:.88rem;font-weight:600;border:none;cursor:pointer;transition:.15s}
.cconfirm-btn.cancel{background:#f3f4f6;color:#374151}
.cconfirm-btn.cancel:hover{background:#e5e7eb}
.cconfirm-btn.ok{background:#dc2626;color:#fff}
.cconfirm-btn.ok:hover{background:#b91c1c}
.cconfirm-btn.ok.safe{background:#2563eb}
.cconfirm-btn.ok.safe:hover{background:#1d4ed8}
</style>
<div class="cconfirm-overlay" id="cconfirmOverlay">
    <div class="cconfirm-box">
        <div class="cconfirm-icon" id="cconfirmIcon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg></div>
        <div class="cconfirm-title" id="cconfirmTitle">Confirmation</div>
        <div class="cconfirm-msg" id="cconfirmMsg"></div>
        <div class="cconfirm-actions">
            <button type="button" class="cconfirm-btn cancel" id="cconfirmCancelBtn">Annuler</button>
            <button type="button" class="cconfirm-btn ok" id="cconfirmOkBtn">Confirmer</button>
        </div>
    </div>
</div>
<script>
function customConfirm(message, opts = {}) {
    return new Promise(resolve => {
        const overlay = document.getElementById('cconfirmOverlay');
        const titleEl = document.getElementById('cconfirmTitle');
        const msgEl = document.getElementById('cconfirmMsg');
        const okBtn = document.getElementById('cconfirmOkBtn');
        const cancelBtn = document.getElementById('cconfirmCancelBtn');

        titleEl.textContent = opts.title || 'Confirmation';
        msgEl.textContent = message || '';
        okBtn.textContent = opts.okText || 'Confirmer';
        cancelBtn.textContent = opts.cancelText || 'Annuler';
        okBtn.className = 'cconfirm-btn ok' + (opts.danger === false ? ' safe' : '');

        overlay.classList.add('active');

        function cleanup(result) {
            overlay.classList.remove('active');
            okBtn.removeEventListener('click', onOk);
            cancelBtn.removeEventListener('click', onCancel);
            overlay.removeEventListener('click', onOverlay);
            document.removeEventListener('keydown', onKey);
            resolve(result);
        }
        function onOk() { cleanup(true); }
        function onCancel() { cleanup(false); }
        function onOverlay(e) { if (e.target === overlay) cleanup(false); }
        function onKey(e) { if (e.key === 'Escape') cleanup(false); }

        okBtn.addEventListener('click', onOk);
        cancelBtn.addEventListener('click', onCancel);
        overlay.addEventListener('click', onOverlay);
        document.addEventListener('keydown', onKey);
    });
}
</script>
<script>
function toggleSidebar(){
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
function openLogoutModal(){document.getElementById('logoutModal').classList.add('open')}
function closeLogoutModal(){document.getElementById('logoutModal').classList.remove('open')}
document.getElementById('logoutModal')?.addEventListener('click',function(e){if(e.target===this)closeLogoutModal()});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeLogoutModal()});

// Notification + Support badge polling (toutes les 2 s, onglet visible)
function markNotifSeen(){}
(function pollAdminNotifs(){
    let enCours=false; // jamais deux requêtes en même temps
    async function check(){
        if(enCours)return; enCours=true;
        try{
            const r=await fetch(BASE_PATH+'/api/admin/notifications/count',{cache:'no-store'});
            if(!r.ok)return;
            const d=await r.json();
            // Topbar badge
            const btn=document.getElementById('adminNotifBtn');
            if(btn){
                let badge=document.getElementById('adminNotifCount');
                if(d.total>0){
                    if(!badge){badge=document.createElement('span');badge.id='adminNotifCount';badge.className='notif-badge';btn.appendChild(badge);}
                    badge.textContent=d.total>99?'99+':d.total;
                } else { if(badge)badge.remove(); }
            }
            // Sidebar Support badge
            const sb=document.getElementById('sidebarSupportBadge');
            if(sb){
                if(d.support>0){sb.textContent=d.support>99?'99+':d.support;sb.style.display='inline-block';}
                else{sb.style.display='none';}
            }
        }catch(e){}
        finally{enCours=false;}
    }
    check();
    // 2 s quand l'onglet est visible (et tout de suite au retour).
    setInterval(function(){ if(!document.hidden) check(); },2000);
    document.addEventListener('visibilitychange',function(){ if(!document.hidden) check(); });
})();

// BASE_PATH for JS
const BASE_PATH = '<?= BASE_PATH ?>';

function showToast(msg,type='success'){
    const t=document.getElementById('adminToast');
    const icon=document.getElementById('adminToastIcon');
    document.getElementById('adminToastMsg').textContent=msg;
    t.className='toast '+type;
    icon.innerHTML=type==='success'?'<polyline points="20 6 9 17 4 12"/>':'<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>';
    t.classList.add('show');
    // D-060 : une erreur (souvent technique et détaillée) reste affichée le temps d'être lue.
    clearTimeout(window.__phToastT);
    window.__phToastT=setTimeout(()=>t.classList.remove('show'),type==='error'?Math.min(15000,4000+String(msg).length*45):3500);
}

// Afficher une notification si accès refusé
(function(){
    const p = new URLSearchParams(window.location.search);
    if (p.get('error') === 'access_denied') {
        showToast('Accès refusé — vous n\'avez pas la permission d\'accéder à cette page.', 'error');
        // Nettoyer l'URL sans recharger
        const url = new URL(window.location.href);
        url.searchParams.delete('error');
        history.replaceState(null, '', url.toString());
    }
})();

</script>
<?php }
