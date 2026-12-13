<?php
// ============================================================
// pages/utilisateur/parametres.php
// ============================================================

if (!isset($_SESSION["user_id"])) { ph_header("Location: " . BASE_PATH . "/login"); ph_exit(); }
checkUserStillExists();
if (isset($_SESSION['is_blocked']) && $_SESSION['is_blocked'] == 1) { ph_header('Location: ' . BASE_PATH . '/bloque'); ph_exit(); }

$user_id    = (int)$_SESSION['user_id'];
$user_name  = $_SESSION['user_name']  ?? 'Utilisateur';
$user_email = $_SESSION['user_email'] ?? '';

$user_data        = [];
$user_avatar_url  = null;
$user_plan_name   = 'Gratuit';
$user_plan_id     = null;
$premium_plan_id  = null;
$premium_plan_nom = 'Premium';
$can_create_cv = true;
$nb_notifs_unread = 0;
$nb_support_unread = 0;

try {
    $pdo = getDB();
    $dynamicAppName = getAppName($pdo);

    $stmt = $pdo->prepare("SELECT id, fullname, email, username, avatar_url, phone, country, auth_method, plan, plan_end_date, is_blocked, created_at FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user_data || (int)$user_data['is_blocked'] === 1) {
        ph_header('Location: ' . BASE_PATH . '/bloque'); ph_exit();
    }

    $user_name       = $user_data['fullname']   ?? $user_name;
    $user_email      = $user_data['email']       ?? $user_email;
    $user_avatar_url = $user_data['avatar_url']  ?? null;
    $user_plan_id    = $user_data['plan']        ?? null;

    $stmtPlans = $pdo->query("SELECT id, nom, prix FROM abonnements ORDER BY prix ASC");
    $allPlans  = $stmtPlans->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($allPlans)) {
        $sorted = $allPlans;
        usort($sorted, fn($a, $b) => (float)$b['prix'] <=> (float)$a['prix']);
        $premium_plan_id  = $sorted[0]['id'];
        $premium_plan_nom = $sorted[0]['nom'];
        foreach ($allPlans as $p) {
            if ($p['id'] == $user_plan_id) { $user_plan_name = $p['nom']; break; }
        }
    }
    // CV accessible à tous les plans
    // Compute can_create_cv based on actual user plan
    $can_create_cv = ($user_plan_id !== null && $premium_plan_id !== null && (int)$user_plan_id === (int)$premium_plan_id);

    $stmtNotif = $pdo->prepare("SELECT COUNT(*) FROM portfolio_notifications WHERE user_id = ? AND is_read = 0");
    $stmtNotif->execute([$user_id]);
    $nb_notifs_unread = (int)$stmtNotif->fetchColumn();
    // Comptage messages admin support non lus
    $nb_support_unread = 0;
    try {
        $stmtSup = $pdo->prepare("SELECT COUNT(*) FROM support_messages WHERE user_id = ? AND sender = 'admin' AND is_read = 0");
        $stmtSup->execute([$user_id]);
        $nb_support_unread = (int)$stmtSup->fetchColumn();
    } catch (Exception $e) {}


} catch (Exception $e) {}

$user_prenom   = explode(' ', $user_name)[0];
$user_initials = strtoupper(
    substr($user_prenom, 0, 1) .
    (strpos($user_name, ' ') !== false ? substr(strrchr($user_name, ' '), 1, 1) : '')
);

$member_since = !empty($user_data['created_at'])
    ? date('d/m/Y', strtotime($user_data['created_at']))
    : '—';

$is_oauth = in_array($user_data['auth_method'] ?? 'form', ['google', 'facebook']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paramètres – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg: #F4F3FF;
    --bg-card: #FFFFFF;
    --sidebar: #12112a;
    --sidebar-2: #1c1b38;
    --sidebar-border: rgba(255,255,255,.04);
    --text: #1a1a2c;
    --text-2: #4a5568;
    --text-3: #94a3b8;
    --accent: #667eea;
    --accent-2: #764ba2;
    --accent-glow: rgba(102,126,234,.22);
    --grad: #667eea;
    --grad-soft: rgba(102,126,234,.09);
    --grad-green: #11998e;
    --grad-orange: #f093fb;
    --grad-blue: #4facfe;
    --green: #059669;
    --red: #dc2626;
    --orange: #d97706;
    --border: rgba(102,126,234,.15);
    --border-card: rgba(0,0,0,.07);
    --shadow: 0 4px 24px rgba(102,126,234,.12);
    --shadow-lg: 0 20px 60px rgba(102,126,234,.2);
    --radius: 16px;
    --radius-sm: 10px;
    --radius-lg: 24px;
    --sidebar-w: 268px;
    --header-h: 68px;
    --font-display: 'Instrument Serif', Georgia, serif;
    --font-body: 'Nunito', sans-serif;
    --ease: cubic-bezier(.4,0,.2,1);
    --transition: all .25s var(--ease);
}

html { height: 100%; }
body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }
a { text-decoration: none; color: inherit; }
button { cursor: pointer; border: none; background: none; font-family: var(--font-body); }
::-webkit-scrollbar { width: 4px; }
::-webkit-scrollbar-thumb { background: rgba(102,126,234,.2); border-radius: 10px; }

/* ═══════════════ SIDEBAR ═══════════════ */






































/* ═══════════════ MAIN ═══════════════ */
.main { margin-left: var(--sidebar-w); flex: 1; min-width: 0; display: flex; flex-direction: column; min-height: 100vh;  padding-top: var(--header-h);}
.topbar { height: var(--header-h); background: rgba(244,243,255,.94); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border-bottom: 1px solid rgba(102,126,234,.1); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; position: fixed; top: 0; left: var(--sidebar-w); right: 0; z-index: 100; }
.topbar-left { display: flex; align-items: center; gap: 14px; }
.topbar-title { font-family: var(--font-display); font-size: 1.25rem; font-weight: 400; font-style: italic; color: var(--text); line-height: 1; }
.topbar-breadcrumb { font-size: .72rem; color: var(--text-3); margin-top: 3px; }
.topbar-right { display: flex; align-items: center; gap: 8px; }
.topbar-btn { width: 40px; height: 40px; border-radius: 11px; background: var(--bg-card); border: 1px solid rgba(102,126,234,.12); display: flex; align-items: center; justify-content: center; color: var(--text-2); transition: var(--transition); position: relative; text-decoration: none; cursor: pointer; }
.topbar-btn:hover { background: var(--grad-soft); border-color: var(--border); color: var(--accent); }
.topbar-btn svg { width: 18px; height: 18px; }
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:700;border-radius:999px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}


/* ═══════════════ CONTENT ═══════════════ */
.content { padding: 32px; flex: 1; max-width: 900px; }

.page-header { margin-bottom: 28px; }
.page-header h1 { font-family: var(--font-display); font-size: 1.9rem; font-weight: 400; color: var(--text); line-height: 1.1; }
.page-header p  { font-size: .9rem; color: var(--text-3); margin-top: 6px; }

/* Tabs */
.settings-tabs { display: flex; gap: 4px; background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius); padding: 5px; margin-bottom: 24px; width: fit-content; }
.tab-btn { padding: 9px 20px; border-radius: var(--radius-sm); font-size: .84rem; font-weight: 700; color: var(--text-3); transition: var(--transition); cursor: pointer; border: none; background: none; display: flex; align-items: center; gap: 7px; white-space: nowrap; }
.tab-btn svg { width: 15px; height: 15px; }
.tab-btn:hover { color: var(--accent); background: rgba(102,126,234,.06); }
.tab-btn.active { background: var(--grad); color: #fff; box-shadow: 0 4px 14px rgba(102,126,234,.3); }

/* Tab panels */
.tab-panel { display: none; }
.tab-panel.active { display: block; }

/* Cards */
.settings-card { background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 28px; margin-bottom: 20px; }
.card-header { margin-bottom: 22px; padding-bottom: 16px; border-bottom: 1px solid var(--border-card); }
.card-title { font-family: var(--font-display); font-size: 1.1rem; font-weight: 700; color: var(--text); margin-bottom: 4px; display: flex; align-items: center; gap: 8px; }
.card-title svg { width: 18px; height: 18px; color: var(--accent); }
.card-sub { font-size: .8rem; color: var(--text-3); line-height: 1.55; }

/* Avatar upload */
.avatar-section { display: flex; align-items: center; gap: 24px; margin-bottom: 24px; }
.avatar-preview { width: 90px; height: 90px; border-radius: 50%; background: var(--grad); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.6rem; color: #fff; flex-shrink: 0; overflow: hidden; box-shadow: 0 8px 24px rgba(102,126,234,.3); border: 3px solid rgba(255,255,255,.8); position: relative; }
.avatar-preview img { width: 100%; height: 100%; object-fit: cover; }
.avatar-overlay { position: absolute; inset: 0; background: rgba(0,0,0,.5); border-radius: 50%; display: flex; align-items: center; justify-content: center; opacity: 0; transition: var(--transition); cursor: pointer; }
.avatar-preview:hover .avatar-overlay { opacity: 1; }
.avatar-overlay svg { width: 22px; height: 22px; stroke: #fff; fill: none; }
.avatar-actions { display: flex; flex-direction: column; gap: 10px; }
.avatar-btn-row { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.avatar-actions p { font-size: .78rem; color: var(--text-3); line-height: 1.5; }
.form-footer { margin-top: 22px; display: flex; justify-content: flex-end; }

/* Form */
.form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
.form-group { display: flex; flex-direction: column; gap: 7px; }
.form-group.full { grid-column: 1 / -1; }
.form-label { font-size: .82rem; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 6px; }
.form-label .badge-oauth { font-size: .65rem; font-weight: 600; background: rgba(102,126,234,.1); color: var(--accent); padding: 2px 7px; border-radius: 50px; border: 1px solid rgba(102,126,234,.2); }
.input-wrap { position: relative; }
.input-icon { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--text-3); pointer-events: none; }
.form-input { width: 100%; padding: 11px 14px 11px 40px; background: var(--bg); border: 1.5px solid var(--border-card); border-radius: var(--radius-sm); font-family: var(--font-body); font-size: .87rem; color: var(--text); outline: none; transition: var(--transition); }
.form-input::placeholder { color: var(--text-3); }
.form-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); background: var(--bg-card); }
.form-input:disabled { opacity: .5; cursor: not-allowed; background: rgba(0,0,0,.03); }
.form-input.success { border-color: var(--green); box-shadow: 0 0 0 3px rgba(5,150,105,.1); }
.form-input.error   { border-color: var(--red);   box-shadow: 0 0 0 3px rgba(220,38,38,.1); }
.form-hint { font-size: .73rem; color: var(--text-3); line-height: 1.5; }
.form-hint.error   { color: var(--red); }
.form-hint.success { color: var(--green); }

/* Password strength */
.pw-strength-bar { display: flex; gap: 4px; margin-top: 8px; margin-bottom: 4px; }
.pw-seg { flex: 1; height: 3px; border-radius: 2px; background: var(--border-card); transition: background .3s; }
.pw-seg.weak   { background: #ef4444; }
.pw-seg.medium { background: #f59e0b; }
.pw-seg.strong { background: var(--green); }
.pw-strength-label { font-size: .7rem; color: var(--text-3); }

.pw-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--text-3); display: flex; align-items: center; padding: 2px; transition: var(--transition); }
.pw-toggle:hover { color: var(--text); }
.pw-toggle svg { width: 15px; height: 15px; }

/* Buttons */
.btn { display: inline-flex; align-items: center; gap: 8px; padding: 11px 22px; border-radius: 50px; font-family: var(--font-body); font-size: .875rem; font-weight: 700; cursor: pointer; border: none; transition: var(--transition); white-space: nowrap; }
.btn-primary { background: var(--grad); color: #fff; box-shadow: 0 4px 14px rgba(102,126,234,.3); }
.btn-primary:hover { transform: translateY(-1px); box-shadow: 0 8px 22px rgba(102,126,234,.4); }
.btn-primary:disabled { opacity: .6; transform: none; cursor: not-allowed; }
.btn-outline { background: var(--bg); border: 1.5px solid var(--border-card); color: var(--text-2); }
.btn-outline:hover { border-color: rgba(102,126,234,.3); color: var(--accent); }
.btn-danger { background: rgba(220,38,38,.08); border: 1.5px solid rgba(220,38,38,.2); color: var(--red); }
.btn-danger:hover { background: rgba(220,38,38,.14); }
.btn svg { width: 15px; height: 15px; }
.btn.loading .btn-text { opacity: 0; }
.btn .spinner { display: none; width: 16px; height: 16px; border: 2px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; position: absolute; }
.btn.loading .spinner { display: block; }
@keyframes spin { to { transform: rotate(360deg); } }

/* Alert toast */
.toast { position: fixed; bottom: 24px; right: 24px; z-index: 9999; display: flex; align-items: center; gap: 10px; padding: 14px 20px; border-radius: var(--radius); background: var(--bg-card); border: 1px solid var(--border-card); box-shadow: var(--shadow-lg); font-size: .875rem; font-weight: 600; color: var(--text); opacity: 0; transform: translateY(16px); transition: opacity .3s ease, transform .3s ease; pointer-events: none; max-width: 360px; }
.toast.show { opacity: 1; transform: translateY(0); pointer-events: auto; }
.toast.success { border-color: rgba(5,150,105,.25); background: rgba(5,150,105,.06); color: #065f46; }
.toast.error   { border-color: rgba(220,38,38,.25);  background: rgba(220,38,38,.06);  color: #991b1b; }
.toast-icon { width: 20px; height: 20px; flex-shrink: 0; }

/* Inline alert */
.alert { display: flex; align-items: flex-start; gap: 10px; padding: 13px 16px; border-radius: var(--radius-sm); font-size: .84rem; margin-bottom: 18px; }
.alert-info    { background: rgba(102,126,234,.07); border: 1px solid rgba(102,126,234,.2); color: #3730a3; }
.alert-warning { background: rgba(245,158,11,.07);  border: 1px solid rgba(245,158,11,.2);  color: #92400e; }
.alert svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }

/* Section: compte info */
.account-meta { display: flex; flex-wrap: wrap; gap: 12px; padding: 16px; background: var(--bg); border-radius: var(--radius-sm); border: 1px solid var(--border-card); margin-bottom: 22px; }
.account-meta-item { display: flex; align-items: center; gap: 7px; font-size: .8rem; color: var(--text-2); }
.account-meta-item svg { width: 13px; height: 13px; color: var(--accent); flex-shrink: 0; }
.account-meta-item strong { font-weight: 700; color: var(--text); }
.account-meta-sep { width: 1px; height: 18px; background: var(--border-card); flex-shrink: 0; }

/* Danger zone */
.danger-zone { border: 1.5px solid rgba(220,38,38,.2); border-radius: var(--radius-lg); padding: 22px 28px; }
.danger-zone .card-title { color: var(--red); }
.danger-zone .card-title svg { color: var(--red); }
.danger-zone .card-sub { margin-bottom: 16px; }

/* Modal */
.modal-overlay { display: none; position: fixed; inset: 0; background: rgba(18,17,42,.6); backdrop-filter: blur(5px); z-index: 9999; align-items: center; justify-content: center; }
.modal-overlay.open { display: flex; animation: fadeIn .2s ease; }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }
.modal-box { background: var(--bg-card); border-radius: var(--radius-lg); padding: 36px 32px; max-width: 420px; width: calc(100% - 32px); text-align: center; box-shadow: var(--shadow-lg); animation: popUp .25s ease; }
@keyframes popUp { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
.modal-icon { width: 60px; height: 60px; border-radius: 18px; background: rgba(220,38,38,.08); display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; }
.modal-icon svg { width: 26px; height: 26px; stroke: #dc2626; fill: none; }
.btn-sm { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 50px; font-size: .8rem; font-weight: 700; transition: var(--transition); text-decoration: none; cursor: pointer; border: none; white-space: nowrap; }
.btn-sm.outline { background: var(--bg-card); border: 1.5px solid var(--border-card); color: var(--text-2); }
.btn-sm.outline:hover { border-color: rgba(102,126,234,.3); color: var(--accent); }
.btn-sm.danger { background: #dc2626; color: #fff; }
.btn-sm.danger:hover { background: #b91c1c; transform: translateY(-1px); }
.btn-sm svg { width: 13px; height: 13px; }
.modal-title { font-family: var(--font-display); font-size: 1.35rem; font-weight: 700; color: var(--text); margin-bottom: 8px; }
.modal-sub { font-size: .875rem; color: var(--text-3); line-height: 1.65; margin-bottom: 24px; }
.modal-actions { display: flex; gap: 10px; }
.modal-actions .btn { flex: 1; justify-content: center; }
.modal-actions .btn-sm { flex: 1; justify-content: center; }

/* Sidebar overlay */



/* Responsive */
@media (max-width: 1024px) {
    .topbar { left: 0; right: 0; }
    
    
    .main { margin-left: 0; }
    
    .content { padding: 22px 18px; }
    .topbar { padding: 0 18px; }
}
@media (max-width: 768px) {
    .form-grid { grid-template-columns: 1fr; }
    .form-group.full { grid-column: auto; }
    .settings-tabs { flex-wrap: nowrap; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .tab-btn { flex-shrink: 0; }
    .avatar-section { flex-wrap: wrap; align-items: center; }
    .content { max-width: 100%; }
    .form-footer { justify-content: stretch; }
    .form-footer .btn { width: 100%; justify-content: center; }
}
@media (max-width: 520px) {
    .content { padding: 14px; }
    .topbar { padding: 0 14px; }
    .settings-card { padding: 18px; }
    .modal-box { padding: 24px 18px; }
    .modal-actions { flex-direction: column; }
}






</style>
</head>
<body>

<script>

function openLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.add("open");}
function closeLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.remove("open");}
</script>
<!-- ═══════════ LOGOUT MODAL ═══════════ -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal-box">
        <div class="modal-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </div>
        <div class="modal-title">Se déconnecter ?</div>
        <div class="modal-sub">Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.</div>
        <div class="modal-actions">
            <button class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button>
            <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a>
        </div>
    </div>
</div>

<!-- ═══════════ DELETE ACCOUNT MODAL ═══════════ -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box">
        <div class="modal-icon" style="background:rgba(220,38,38,.08)">
            <svg viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" width="26" height="26">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/>
                <path d="M10 11v6M14 11v6"/>
                <path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
            </svg>
        </div>
        <div class="modal-title">Supprimer le compte ?</div>
        <div class="modal-sub">Cette action est <strong>irréversible</strong>. Tous vos portfolios, données et abonnements seront définitivement supprimés.</div>
        <div id="deleteConfirmWrap" style="margin-bottom:18px">
            <input type="text" id="deleteConfirmInput" class="form-input" placeholder='Tapez "SUPPRIMER" pour confirmer' style="text-align:center;padding-left:14px">
        </div>
        <div class="modal-actions">
            <button class="btn btn-outline" onclick="closeModal('deleteModal')">Annuler</button>
            <button class="btn btn-danger" id="deleteConfirmBtn" onclick="deleteAccount()" disabled>
                <span class="btn-text">Supprimer définitivement</span>
                <div class="spinner" style="border-top-color:#dc2626;border-color:rgba(220,38,38,.2)"></div>
            </button>
        </div>
    </div>
</div>


<!-- ═══════════ TOAST ═══════════ -->
<div class="toast" id="toast">
    <svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="toastIcon">
        <polyline points="20 6 9 17 4 12"/>
    </svg>
    <span id="toastMsg"></span>
</div>

<!-- ═══════════ SIDEBAR ═══════════ -->
<?php include resource_path('views/user/partials/sidebar.php'); ?>

<!-- ═══════════ MAIN ═══════════ -->
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <div>
                <div class="topbar-title">Paramètres</div>
                <div class="topbar-breadcrumb">Accueil &rsaquo; Paramètres</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 01-3.46 0"/>
                </svg>
                <?php if ($nb_notifs_unread > 0): ?>
                    <span class="notif-badge" id="notifBadge"><?= $nb_notifs_unread > 99 ? '99+' : $nb_notifs_unread ?></span>

                    <?php else: ?>
                    <span class="notif-badge" style="display:none" id="notifBadge"><?= $nb_notifs_unread > 99 ? '99+' : $nb_notifs_unread ?></span>
                <?php endif; ?>
            </a>
        </div>
    </header>

    <div class="content">

        <div class="page-header">
            <h1>Paramètres du compte</h1>
            <p>Gérez vos informations personnelles et la sécurité de votre compte.</p>
        </div>

        <!-- TABS -->
        <div class="settings-tabs">
            <button class="tab-btn active" onclick="switchTab('profile',this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                Profil
            </button>
            <button class="tab-btn" onclick="switchTab('security',this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                Sécurité
            </button>
            <button class="tab-btn" onclick="switchTab('danger',this)">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                Zone de danger
            </button>
        </div>

        <!-- ══════════════════════════
             TAB: PROFIL
        ══════════════════════════ -->
        <div class="tab-panel active" id="tab-profile">

            <!-- Informations du compte -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        Informations personnelles
                    </div>
                    <div class="card-sub">Ces informations sont affichées sur votre profil et vos portfolios.</div>
                </div>

                <!-- Meta compte -->
                <div class="account-meta">
                    <div class="account-meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        Membre depuis : <strong><?= $member_since ?></strong>
                    </div>
                    <div class="account-meta-sep"></div>
                    <div class="account-meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        Plan : <strong><?= htmlspecialchars($user_plan_name) ?></strong>
                    </div>
                    <div class="account-meta-sep"></div>
                    <div class="account-meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20"/></svg>
                        Connexion via :
                        <strong><?= match($user_data['auth_method'] ?? 'form') {
                            'google'   => '🔵 Google',
                            'facebook' => '🔷 Facebook',
                            default    => '📧 Email / Mot de passe',
                        } ?></strong>
                    </div>
                </div>

                <!-- Avatar -->
                <div class="avatar-section">
                    <div class="avatar-preview" id="avatarPreview" onclick="document.getElementById('avatarInput').click()" title="Changer la photo">
                        <?php if (!empty($user_avatar_url)): ?>
                            <img src="<?= htmlspecialchars($user_avatar_url) ?>" alt="Avatar" id="avatarImg">
                        <?php else: ?>
                            <span id="avatarInitials"><?= htmlspecialchars($user_initials) ?></span>
                        <?php endif; ?>
                        <div class="avatar-overlay">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22">
                                <path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/>
                                <circle cx="12" cy="13" r="4"/>
                            </svg>
                        </div>
                    </div>
                    <input type="file" id="avatarInput" accept="image/*" style="display:none" onchange="uploadAvatar(this)">
                    <div class="avatar-actions">
                        <div class="avatar-btn-row">
                        <button class="btn btn-outline" onclick="document.getElementById('avatarInput').click()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Changer la photo
                        </button>
                        <?php if (!empty($user_avatar_url) && $is_oauth === false): ?>
                        <button class="btn btn-danger" onclick="removeAvatar()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>
                            Supprimer
                        </button>
                        <?php endif; ?>
                        </div>
                        <p>JPG, PNG ou GIF · max 2 Mo</p>
                    </div>
                </div>

                <!-- Formulaire profil -->
                <form id="profileForm" onsubmit="saveProfile(event)">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="fullname">Nom complet</label>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                <input class="form-input" type="text" id="fullname" name="fullname"
                                       value="<?= htmlspecialchars($user_data['fullname'] ?? '') ?>"
                                       placeholder="Jean Dupont" required maxlength="100">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="username">Nom d'utilisateur</label>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20"/></svg>
                                <input class="form-input" type="text" id="username" name="username"
                                       value="<?= htmlspecialchars($user_data['username'] ?? '') ?>"
                                       placeholder="votre-nom" pattern="[a-z0-9_\-]{3,20}" maxlength="20" required>
                            </div>
                            <span class="form-hint">3 à 20 caractères (lettres, chiffres, _ ou -)</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="email">
                                Adresse e-mail
                                <?php if ($is_oauth): ?>
                                    <span class="badge-oauth">via <?= ucfirst($user_data['auth_method']) ?></span>
                                <?php endif; ?>
                            </label>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                <input class="form-input" type="email" id="email" name="email"
                                       value="<?= htmlspecialchars($user_data['email'] ?? '') ?>"
                                       placeholder="vous@exemple.com" <?= $is_oauth ? 'disabled' : 'required' ?>>
                            </div>
                            <?php if ($is_oauth): ?>
                                <span class="form-hint">L'email est géré par <?= ucfirst($user_data['auth_method']) ?> et ne peut pas être modifié ici.</span>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="phone">Téléphone <span style="font-weight:400;color:var(--text-3);font-size:.73rem">(optionnel)</span></label>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 10.8 19.79 19.79 0 01.1 2.21 2 2 0 012.07 0h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L6.2 7.36a16 16 0 006.45 6.45l1.72-1.12a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 14.92z"/></svg>
                                <input class="form-input" type="tel" id="phone" name="phone"
                                       value="<?= htmlspecialchars($user_data['phone'] ?? '') ?>"
                                       placeholder="+33 6 00 00 00 00" maxlength="30">
                            </div>
                        </div>

                        <div class="form-group full">
                            <label class="form-label" for="country">Pays <span style="font-weight:400;color:var(--text-3);font-size:.73rem">(optionnel)</span></label>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg>
                                <input class="form-input" type="text" id="country" name="country"
                                       value="<?= htmlspecialchars($user_data['country'] ?? '') ?>"
                                       placeholder="France, Côte d'Ivoire, Sénégal…" maxlength="100">
                            </div>
                        </div>
                    </div>

                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary" id="saveProfileBtn" style="position:relative">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="15" height="15"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            <span class="btn-text">Enregistrer les modifications</span>
                            <div class="spinner"></div>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Thème (Système par défaut ; s'applique aussi au panneau d'administration) -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/></svg>
                        Thème
                    </div>
                    <div class="card-sub">Apparence de votre espace. « Système » suit le réglage clair ou sombre de votre appareil.</div>
                </div>
                <?= \App\Support\Ui\Theme::picker() ?>
            </div>

        </div><!-- /#tab-profile -->
        <!-- ══════════════════════════
             TAB: SÉCURITÉ
        ══════════════════════════ -->
        <div class="tab-panel" id="tab-security">

            <?php if ($is_oauth): ?>
            <div class="alert alert-info" style="margin-bottom:20px">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <div>Votre compte est connecté via <strong><?= ucfirst($user_data['auth_method']) ?></strong>. La gestion du mot de passe se fait depuis votre compte <?= ucfirst($user_data['auth_method']) ?>.</div>
            </div>
            <?php else: ?>

            <div class="settings-card">
                <div class="card-header">
                    <div class="card-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                        Changer le mot de passe
                    </div>
                    <div class="card-sub">Choisissez un mot de passe fort d'au moins 8 caractères avec majuscules, chiffres et symboles.</div>
                </div>

                <form id="passwordForm" onsubmit="changePassword(event)">
                    <div class="form-grid">
                        <div class="form-group full">
                            <label class="form-label" for="current_password">Mot de passe actuel</label>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                                <input class="form-input" type="password" id="current_password" name="current_password"
                                       placeholder="Votre mot de passe actuel" required autocomplete="current-password">
                                <button type="button" class="pw-toggle" onclick="togglePw('current_password',this)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <span class="form-hint" id="currentPwHint"></span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="new_password">Nouveau mot de passe</label>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                                <input class="form-input" type="password" id="new_password" name="new_password"
                                       placeholder="8 caractères minimum" required
                                       oninput="updateStrength(this.value)"
                                       autocomplete="new-password">
                                <button type="button" class="pw-toggle" onclick="togglePw('new_password',this)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <div class="pw-strength-bar">
                                <div class="pw-seg" id="ps1"></div>
                                <div class="pw-seg" id="ps2"></div>
                                <div class="pw-seg" id="ps3"></div>
                                <div class="pw-seg" id="ps4"></div>
                            </div>
                            <span class="pw-strength-label" id="pwStrengthLabel">Entrez un mot de passe</span>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirmer le nouveau mot de passe</label>
                            <div class="input-wrap">
                                <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                                <input class="form-input" type="password" id="confirm_password" name="confirm_password"
                                       placeholder="Répétez le nouveau mot de passe" required
                                       oninput="checkConfirmPw(this.value)"
                                       autocomplete="new-password">
                                <button type="button" class="pw-toggle" onclick="togglePw('confirm_password',this)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <span class="form-hint" id="confirmPwHint"></span>
                        </div>
                    </div>

                    <div class="form-footer">
                        <button type="submit" class="btn btn-primary" id="savePwBtn" style="position:relative">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="15" height="15"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                            <span class="btn-text">Mettre à jour le mot de passe</span>
                            <div class="spinner"></div>
                        </button>
                    </div>
                </form>
            </div>

            <?php endif; ?>

            <!-- Sessions info -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                        Session en cours
                    </div>
                    <div class="card-sub">Informations sur votre connexion active.</div>
                </div>
                <div class="account-meta">
                    <div class="account-meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        Session démarrée : <strong id="sessionTime">—</strong>
                    </div>
                    <div class="account-meta-sep"></div>
                    <div class="account-meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20"/></svg>
                        Statut : <strong style="color:var(--green)">&#9679; Connecté</strong>
                    </div>
                </div>
                <button class="btn btn-outline" onclick="openLogoutModal()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Se déconnecter
                </button>
            </div>

        </div><!-- /#tab-security -->

        <!-- ══════════════════════════
             TAB: DANGER ZONE
        ══════════════════════════ -->
        <div class="tab-panel" id="tab-danger">
            <div class="danger-zone">
                <div class="card-header" style="border-bottom-color:rgba(220,38,38,.15)">
                    <div class="card-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        Supprimer mon compte
                    </div>
                    <div class="card-sub">
                        La suppression de votre compte est <strong>permanente et irréversible</strong>.
                        Tous vos portfolios, données analytiques, transactions et paramètres seront définitivement effacés.
                        Cette action ne peut pas être annulée.
                    </div>
                </div>

                <div class="alert alert-warning" style="margin-bottom:20px">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <div>
                        <strong>Attention !</strong> Avant de supprimer votre compte, nous vous recommandons de télécharger vos données ou de noter les informations importantes de vos portfolios.
                    </div>
                </div>

                <button class="btn btn-danger" onclick="openModal('deleteModal')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
                    Supprimer définitivement mon compte
                </button>
            </div>
        </div><!-- /#tab-danger -->

    </div><!-- /.content -->
</div><!-- /.main -->

<script>
// ── Tabs ──────────────────────────────────────────────────────
function switchTab(name, btn) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
}

// ── Modals ────────────────────────────────────────────────────
function openModal(id)  { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); });
});
document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open')); });

// ── Sidebar ───────────────────────────────────────────────────


// ── Toast ─────────────────────────────────────────────────────
let toastTimer = null;
function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    const icon = document.getElementById('toastIcon');
    t.className = 'toast ' + type;
    document.getElementById('toastMsg').textContent = msg;
    if (type === 'success') {
        icon.innerHTML = '<polyline points="20 6 9 17 4 12"/>';
    } else {
        icon.innerHTML = '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>';
    }
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 3500);
}

// ── Password toggle ───────────────────────────────────────────
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    const isHidden = inp.type === 'password';
    inp.type = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden
        ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`
        : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
}

// ── Password strength ─────────────────────────────────────────
function updateStrength(val) {
    const segs = [1,2,3,4].map(i => document.getElementById('ps' + i));
    const lbl  = document.getElementById('pwStrengthLabel');
    segs.forEach(s => s.className = 'pw-seg');
    if (!val) { lbl.textContent = 'Entrez un mot de passe'; lbl.style.color = ''; return; }
    let score = 0;
    if (val.length >= 8)          score++;
    if (/[A-Z]/.test(val))        score++;
    if (/[0-9]/.test(val))        score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const cls    = ['weak','weak','medium','strong'];
    const labels = ['Très faible','Faible','Moyen','Fort'];
    const colors = ['#ef4444','#ef4444','#f59e0b','#059669'];
    for (let i = 0; i < score; i++) segs[i].classList.add(cls[score-1]);
    lbl.textContent = labels[score-1] || '';
    lbl.style.color = colors[score-1] || '';
}

function checkConfirmPw(val) {
    const pw  = document.getElementById('new_password').value;
    const el  = document.getElementById('confirm_password');
    const hint = document.getElementById('confirmPwHint');
    el.classList.remove('success','error');
    hint.className = 'form-hint';
    hint.textContent = '';
    if (val.length > 0) {
        if (val === pw) { el.classList.add('success'); hint.classList.add('success'); hint.textContent = '✓ Les mots de passe correspondent'; }
        else            { el.classList.add('error');   hint.classList.add('error');   hint.textContent = '✗ Les mots de passe ne correspondent pas'; }
    }
}

// ── Avatar upload ─────────────────────────────────────────────
function uploadAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    if (file.size > 2 * 1024 * 1024) { showToast('Image trop volumineuse (max 2 Mo)', 'error'); return; }

    const reader = new FileReader();
    reader.onload = e => {
        const preview = document.getElementById('avatarPreview');
        const existing = preview.querySelector('img');
        const initials = document.getElementById('avatarInitials');
        if (existing) { existing.src = e.target.result; }
        else {
            const img = document.createElement('img');
            img.src = e.target.result; img.alt = 'Avatar'; img.id = 'avatarImg';
            if (initials) initials.replaceWith(img);
            else preview.insertBefore(img, preview.querySelector('.avatar-overlay'));
        }
    };
    reader.readAsDataURL(file);

    const fd = new FormData();
    fd.append('avatar', file);
    fetch('<?= BASE_PATH ?>/api/utilisateur/parametres/upload-avatar', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(d => {
            if (d.success) showToast('Photo de profil mise à jour !');
            else showToast(d.message || 'Erreur lors de l\'upload', 'error');
        })
        .catch(() => showToast('Erreur réseau', 'error'));
}

function removeAvatar() {
    fetch('<?= BASE_PATH ?>/api/utilisateur/parametres/remove-avatar', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' } })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                const preview = document.getElementById('avatarPreview');
                const img     = preview.querySelector('img');
                if (img) {
                    const span = document.createElement('span');
                    span.id = 'avatarInitials';
                    span.textContent = '<?= htmlspecialchars($user_initials) ?>';
                    img.replaceWith(span);
                }
                showToast('Photo supprimée');
            } else { showToast(d.message || 'Erreur', 'error'); }
        })
        .catch(() => showToast('Erreur réseau', 'error'));
}

// ── Save profile ──────────────────────────────────────────────
function saveProfile(e) {
    e.preventDefault();
    const btn = document.getElementById('saveProfileBtn');
    btn.classList.add('loading'); btn.disabled = true;

    const data = {
        fullname: document.getElementById('fullname').value.trim(),
        username: document.getElementById('username').value.trim().toLowerCase(),
        email:    document.getElementById('email').value.trim(),
        phone:    document.getElementById('phone').value.trim(),
        country:  document.getElementById('country').value.trim(),
    };

    fetch('<?= BASE_PATH ?>/api/utilisateur/parametres/update-profile', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showToast('Profil mis à jour avec succès !');
            // Mettre à jour l'affichage sidebar
            if (window.phsSetUser) window.phsSetUser({ name: data.fullname, email: data.email });   // composant partagé : public/js/ph-sidebar.js
        } else { showToast(d.message || 'Erreur lors de la mise à jour', 'error'); }
    })
    .catch(() => showToast('Erreur réseau', 'error'))
    .finally(() => { btn.classList.remove('loading'); btn.disabled = false; });
}

// ── Change password ───────────────────────────────────────────
function changePassword(e) {
    e.preventDefault();
    const current = document.getElementById('current_password').value;
    const newPw   = document.getElementById('new_password').value;
    const confirm = document.getElementById('confirm_password').value;
    const hint    = document.getElementById('currentPwHint');

    hint.textContent = ''; hint.className = 'form-hint';
    document.getElementById('current_password').classList.remove('error','success');

    if (newPw !== confirm) {
        showToast('Les mots de passe ne correspondent pas', 'error'); return;
    }
    if (newPw.length < 8) {
        showToast('Le mot de passe doit contenir au moins 8 caractères', 'error'); return;
    }

    const btn = document.getElementById('savePwBtn');
    btn.classList.add('loading'); btn.disabled = true;

    fetch('<?= BASE_PATH ?>/api/utilisateur/parametres/update-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ current_password: current, new_password: newPw, confirm_password: confirm })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showToast('Mot de passe mis à jour avec succès !');
            document.getElementById('passwordForm').reset();
            [1,2,3,4].forEach(i => { document.getElementById('ps'+i).className = 'pw-seg'; });
            document.getElementById('pwStrengthLabel').textContent = 'Entrez un mot de passe';
            document.getElementById('pwStrengthLabel').style.color = '';
            document.getElementById('confirmPwHint').textContent = '';
        } else {
            if (d.field === 'current_password') {
                document.getElementById('current_password').classList.add('error');
                hint.classList.add('error'); hint.textContent = d.message;
            } else { showToast(d.message || 'Erreur lors du changement', 'error'); }
        }
    })
    .catch(() => showToast('Erreur réseau', 'error'))
    .finally(() => { btn.classList.remove('loading'); btn.disabled = false; });
}

// ── Delete account ────────────────────────────────────────────
document.getElementById('deleteConfirmInput')?.addEventListener('input', function() {
    document.getElementById('deleteConfirmBtn').disabled = this.value !== 'SUPPRIMER';
});

function deleteAccount() {
    const btn = document.getElementById('deleteConfirmBtn');
    btn.classList.add('loading'); btn.disabled = true;

    fetch('<?= BASE_PATH ?>/api/utilisateur/parametres/delete-account', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ confirm: 'SUPPRIMER' })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showToast('Compte supprimé. Redirection…');
            setTimeout(() => { window.location.href = '<?= BASE_PATH ?>/'; }, 1500);
        } else { showToast(d.message || 'Erreur lors de la suppression', 'error'); btn.classList.remove('loading'); btn.disabled = false; }
    })
    .catch(() => { showToast('Erreur réseau', 'error'); btn.classList.remove('loading'); btn.disabled = false; });
}

// ── Session time ──────────────────────────────────────────────
(function() {
    const d = new Date();
    const pad = n => String(n).padStart(2,'0');
    document.getElementById('sessionTime').textContent =
        "aujourd'hui à " + pad(d.getHours()) + ':' + pad(d.getMinutes());
})();

// ── Check URL for tab ─────────────────────────────────────────
(function() {
    const hash = window.location.hash;
    if (hash === '#security') { document.querySelectorAll('.tab-btn')[1].click(); }
    else if (hash === '#danger') { document.querySelectorAll('.tab-btn')[2].click(); }
})();
</script>
<script>
// ── Polling notifications (toutes les 3s) ─────────────────
(function() {
function refreshNotifBadge() {
    fetch('<?= BASE_PATH ?>/api/utilisateur/notifications/count', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        var total = (d.count || 0);
        var badge = document.getElementById('notifBadge');
        if (badge) { badge.textContent = total > 99 ? '99+' : total; badge.style.display = total > 0 ? 'flex' : 'none'; }
        var sBadge = document.getElementById('supportBadgeSidebar');
        if (sBadge) { var sc = d.support||0; sBadge.textContent = sc>9?'9+':sc; sBadge.style.display = sc>0?'flex':'none'; }
    })
    .catch(function() {});
}
(function(){var f=refreshNotifBadge,t=setInterval(function(){if(!document.hidden)f();},15000);document.addEventListener('visibilitychange',function(){if(!document.hidden)f();});})();
})();


</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>