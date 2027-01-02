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
$user_plan_name   = \App\Services\Billing\PlanService::nomDefaut();
$user_plan_id     = null;
$premium_plan_id  = null;
$premium_plan_nom = 'Premium';
$can_create_cv = true;
$paysCompte = '';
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

    if (trim((string) $user_data['country']) === '') {   // jamais saisi par la personne : lu d'après sa connexion (D-178)
        \App\Support\PaysInscription::remplir(auth()->user());
        $user_data['country'] = (string) (auth()->user()->country ?? '');
    }
    $paysCode   = \App\Services\Jobs\JobSearchEngine::resolveCountry((string) $user_data['country']);
    $paysCompte = $paysCode ? \App\Services\Jobs\JobSearchEngine::countryName($paysCode) : (string) $user_data['country'];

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
        $user_plan_name = \App\Services\Billing\PlanService::nomPour((int) $user_id);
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
$user_initials = mb_strtoupper(
    mb_substr($user_prenom, 0, 1) .
    (strpos($user_name, ' ') !== false ? mb_substr(strrchr($user_name, ' '), 1, 1) : '')
);

$member_since = !empty($user_data['created_at'])
    ? \App\Support\Heure::date('d/m/Y', strtotime($user_data['created_at']))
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
    --text-3: #64708a;
    --accent: #173dff;
    --accent-2: #1230d6;
    --accent-glow: rgba(23,61,255,.22);
    --grad: #173dff;
    --grad-soft: rgba(23,61,255,.09);
    --grad-green: #11998e;
    --grad-orange: #173dff;
    --grad-blue: #4facfe;
    --green: #059669;
    --red: #dc2626;
    --orange: #d97706;
    --border: rgba(23,61,255,.15);
    --border-card: rgba(0,0,0,.07);
    --shadow: 0 4px 24px rgba(23,61,255,.12);
    --shadow-lg: 0 20px 60px rgba(23,61,255,.2);
    --radius: 16px;
    --radius-sm: 10px;
    --radius-lg: 24px;
    --sidebar-w: 16.75rem;
    --header-h: 4.25rem;
    --font-display: 'Instrument Serif', Georgia, serif;
    --font-body: 'Nunito', sans-serif;
    --ease: cubic-bezier(.4,0,.2,1);
    --transition: all .25s var(--ease);
}

html { height: 100%; }
body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }
a { text-decoration: none; color: inherit; }
button { cursor: pointer; border: none; background: none; font-family: var(--font-body); }
::-webkit-scrollbar { width: .25rem; }
::-webkit-scrollbar-thumb { background: rgba(23,61,255,.2); border-radius: 10px; }

/* ═══════════════ SIDEBAR ═══════════════ */






































/* ═══════════════ MAIN ═══════════════ */
.main { margin-left: var(--sidebar-w); flex: 1; min-width: 0; display: flex; flex-direction: column; min-height: 100vh;  padding-top: var(--header-h);}
.topbar { height: var(--header-h); background: rgba(244,243,255,.94); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border-bottom: 1px solid rgba(23,61,255,.1); display: flex; align-items: center; justify-content: space-between; padding: 0 2rem; position: fixed; top: 0; left: var(--sidebar-w); right: 0; z-index: 100; }
.topbar-left { display: flex; align-items: center; gap: .875rem; }
.topbar-title { font-family: var(--font-display); font-size: 1.25rem; font-weight: 400; font-style: italic; color: var(--text); line-height: 1; }
.topbar-breadcrumb { font-size: .875rem; color: var(--text-3); margin-top: .1875rem; }
.topbar-right { display: flex; align-items: center; gap: .5rem; }
.topbar-btn { width: 2.5rem; height: 2.5rem; border-radius: .6875rem; background: var(--bg-card); border: 1px solid rgba(23,61,255,.12); display: flex; align-items: center; justify-content: center; color: var(--text-2); transition: var(--transition); position: relative; text-decoration: none; cursor: pointer; }
.topbar-btn:hover { background: var(--grad-soft); border-color: var(--border); color:var(--accent-texte, var(--accent)); }
.topbar-btn svg { width: 1.125rem; height: 1.125rem; }
.notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.5rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}


/* ═══════════════ CONTENT ═══════════════ */
.content { padding: 2rem; flex: 1; width: 100%; max-width: 67.5rem; min-width: 0; }
.page-header { margin-bottom: 1.5rem; }
.page-header h1 { font-family: var(--font-body); font-size: 1.6rem; font-weight: 700; color: var(--text); line-height: 1.2; letter-spacing: -.01em; }
.page-header p  { font-size: .9rem; color: var(--text-3); margin-top: .375rem; line-height: 1.5; }

/* Disposition : navigation à gauche (texte seul), sections à droite */
.set-layout { display: grid; grid-template-columns: 13.125rem minmax(0, 1fr); gap: 2rem; align-items: start; }
.set-main { min-width: 0; }
.settings-tabs { display: flex; margin-bottom: 1.125rem; }
html body .set-layout { display: block; }
.tab-btn { display: block; width: 100%; text-align: left; padding: .625rem .875rem; border: 0; border-left: 3px solid transparent; border-radius: 0 .5rem .5rem 0; background: none; color: var(--text-2); font-size: .9rem; font-weight: 600; line-height: 1.3; transition: var(--transition); }
.tab-btn:hover { color:var(--accent-texte, var(--accent)); background: rgba(23,61,255,.06); }
.tab-btn.active { color:var(--accent-texte, var(--accent)); background: var(--grad-soft); border-left-color: var(--accent); }
.tab-btn.is-danger.active { color: var(--red); background: rgba(220,38,38,.07); border-left-color: var(--red); }
.tab-btn:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }

.tab-panel { display: none; }
.tab-panel.active { display: block; }

/* Sections : en-tête, lignes « libellé | champ », pied avec le bouton */
.set-card { background: var(--bg-card); border: 1px solid var(--border-card); border-radius: .75rem; margin-bottom: 1.25rem; overflow: hidden; }
.set-card-head { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-card); }
.set-card-title { font-size: 1.05rem; font-weight: 700; color: var(--text); line-height: 1.3; }
.set-card-sub { font-size: .875rem; color: var(--text-3); line-height: 1.55; margin-top: .25rem; }
.set-row { display: grid; grid-template-columns: minmax(0, 15.625rem) minmax(0, 1fr); gap: .5rem 2rem; align-items: start; padding: 1.125rem 1.5rem; border-bottom: 1px solid var(--border-card); }
.set-row:last-child { border-bottom: 0; }
.set-row[hidden] { display: none; }
.set-label { min-width: 0; }
.set-label .form-label { display: block; }
.set-help { font-size: .875rem; color: var(--text-3); line-height: 1.5; margin-top: .1875rem; }
.set-pays { margin: 0; line-height: 1.5; } .set-pays b { font-weight: 600; } .set-pays small { display: block; font-size: .875rem; color: var(--text-2); }
.set-field { min-width: 0; max-width: 28.75rem; display: flex; flex-direction: column; gap: .4375rem; }
.set-value { font-size: .92rem; font-weight: 600; color: var(--text); overflow-wrap: anywhere; line-height: 1.5; padding-top: .125rem; }
.set-value.is-ok { color: var(--green); }
.set-card-foot { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: .625rem; padding: .875rem 1.5rem; background: var(--bg); border-top: 1px solid var(--border-card); }
.set-card--danger { border-color: rgba(220,38,38,.3); }
.set-card--danger .set-card-head { border-bottom-color: rgba(220,38,38,.15); }
.set-card--danger .set-card-title { color: var(--red); }

/* Photo de profil */
.avatar-section { display: flex; align-items: center; gap: 1.125rem; min-width: 0; }
.avatar-preview { position: relative; width: 76px; height: 76px; border-radius: 50%; background: var(--grad); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.4rem; color: #fff; flex-shrink: 0; overflow: hidden; cursor: pointer; }
.avatar-preview img { width: 100%; height: 100%; object-fit: cover; }
.avatar-actions { display: flex; flex-direction: column; gap: .5rem; min-width: 0; }
.avatar-btn-row { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
.avatar-actions p { font-size: .875rem; color: var(--text-3); line-height: 1.5; }

/* Champs */
.form-label { font-size: .875rem; font-weight: 600; color: var(--text); display: flex; align-items: center; flex-wrap: wrap; gap: .375rem; line-height: 1.4; }
.form-label .badge-oauth { font-size: .875rem; font-weight: 600; background: rgba(23,61,255,.1); color:var(--accent-texte, var(--accent)); padding: .125rem .4375rem; border-radius: .5rem; border: 1px solid rgba(23,61,255,.2); }
.form-label .opt { font-weight: 400; color: var(--text-3); font-size: .875rem; }
.input-wrap { position: relative; width: 100%; }
.form-input { display: block; width: 100%; min-width: 0; height: 2.75rem; padding: 0 .875rem; background: var(--bg); border: 1.5px solid var(--border-card); border-radius: .5rem; font-family: var(--font-body); font-size: .9rem; color: var(--text); outline: none; transition: border-color .15s, box-shadow .15s, background-color .15s; }
.form-input.has-toggle { padding-right: 5.75rem; }
.form-input::placeholder { color: var(--text-3); }
.form-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); background: var(--bg-card); }
.form-input:disabled { opacity: .55; cursor: not-allowed; background: rgba(0,0,0,.03); }
.form-input.success { border-color: var(--green); box-shadow: 0 0 0 3px rgba(5,150,105,.1); }
.form-input.error   { border-color: var(--red);   box-shadow: 0 0 0 3px rgba(220,38,38,.1); }
.form-hint { font-size: .875rem; color: var(--text-3); line-height: 1.5; }
.form-hint.error   { color: var(--red); }
.form-hint.success { color: var(--green); }

/* Force du mot de passe */
.pw-strength-bar { display: flex; gap: .25rem; margin-top: .125rem; }
.pw-seg { flex: 1; height: .25rem; border-radius: .125rem; background: var(--border-card); transition: background .3s; }
.pw-seg.weak   { background: #ef4444; }
.pw-seg.medium { background: #f59e0b; }
.pw-seg.strong { background: var(--green); }
.pw-strength-label { font-size: .875rem; color: var(--text-3); }
.pw-toggle { position: absolute; right: .375rem; top: 50%; transform: translateY(-50%); height: 2rem; padding: 0 .625rem; border: 0; border-radius: .375rem; background: none; color:var(--accent-texte, var(--accent)); font-size: .875rem; font-weight: 600; transition: var(--transition); }
.pw-toggle:hover { background: var(--grad-soft); }

/* Boutons */
.btn { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.625rem; padding: 0 1.25rem; border-radius: .5rem; font-family: var(--font-body); font-size: .875rem; font-weight: 600; cursor: pointer; border: none; transition: var(--transition); white-space: nowrap; }
.btn-primary { background: var(--grad); color: #fff; box-shadow: 0 1px 2px rgba(16,24,40,.08); }
.btn-primary:hover { filter: brightness(.94); }
.btn-primary:disabled { opacity: .6; cursor: not-allowed; }
.btn-outline { background: var(--bg-card); border: 1.5px solid var(--border-card); color: var(--text-2); }
.btn-outline:hover { border-color: rgba(23,61,255,.3); color:var(--accent-texte, var(--accent)); }
.btn-danger { background: rgba(220,38,38,.08); border: 1.5px solid rgba(220,38,38,.2); color: var(--red); }
.btn-danger:hover { background: rgba(220,38,38,.14); }
.btn-danger:disabled { opacity: .5; cursor: not-allowed; }
.btn.loading .btn-text { opacity: 0; }
.btn .spinner { display: none; width: 1rem; height: 1rem; border: 2px solid rgba(255,255,255,.3); border-top-color: #fff; border-radius: 50%; animation: spin .7s linear infinite; position: absolute; }
.btn.loading .spinner { display: block; }
@keyframes spin { to { transform: rotate(360deg); } }
.btn-sm { display: inline-flex; align-items: center; justify-content: center; gap: .375rem; min-height: 2.5rem; padding: 0 1rem; border-radius: .5rem; font-size: .875rem; font-weight: 600; transition: var(--transition); text-decoration: none; cursor: pointer; border: none; white-space: nowrap; }
.btn-sm.outline { background: var(--bg-card); border: 1.5px solid var(--border-card); color: var(--text-2); }
.btn-sm.outline:hover { border-color: rgba(23,61,255,.3); color:var(--accent-texte, var(--accent)); }
.btn-sm.danger { background: #dc2626; color: #fff; }
.btn-sm.danger:hover { background: #b91c1c; }

/* Notification */
.toast { position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 9999; max-width: calc(100vw - 2rem); padding: .875rem 1.25rem; border-radius: .625rem; background: var(--bg-card); border: 1px solid var(--border-card); box-shadow: var(--shadow); font-size: .875rem; font-weight: 600; line-height: 1.4; opacity: 0; transform: translateY(12px); pointer-events: none; transition: opacity .25s, transform .25s; }
.toast.show { opacity: 1; transform: translateY(0); pointer-events: auto; }
.toast.success { border-color: rgba(5,150,105,.3); background: #ecfdf5; color: #065f46; }
.toast.error   { border-color: rgba(220,38,38,.3);  background: #fef2f2; color: #991b1b; }

/* Encadré d'information */
.alert { padding: .8125rem 1rem; border-radius: .5rem; font-size: .875rem; line-height: 1.55; margin: 0 0 1.25rem; }
.alert-info    { background: rgba(23,61,255,.07); border: 1px solid rgba(23,61,255,.2); color: #3730a3; }
.alert-warning { background: rgba(245,158,11,.08);  border: 1px solid rgba(245,158,11,.25);  color: #92400e; }
.set-card .alert { margin: 1.125rem 1.5rem 0; }

/* Fenêtres */
.modal-overlay { display: none; position: fixed; inset: 0; background: rgba(18,17,42,.6); backdrop-filter: blur(5px); z-index: 9999; align-items: center; justify-content: center; padding: 1rem; }
.modal-overlay.open { display: flex; animation: fadeIn .2s ease; }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }
.modal-box { background: var(--bg-card); border-radius: .875rem; padding: 1.75rem; max-width: 27.5rem; width: 100%; max-height: calc(100vh - 2rem); max-height: calc(100dvh - 2rem); overflow-y: auto; text-align: left; box-shadow: var(--shadow-lg); animation: popUp .25s ease; }
@keyframes popUp { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
.modal-title { font-size: 1.2rem; font-weight: 700; color: var(--text); margin-bottom: .5rem; }
.modal-sub { font-size: .875rem; color: var(--text-3); line-height: 1.65; margin-bottom: 1.25rem; }
.modal-actions { display: flex; justify-content: flex-end; gap: .625rem; }
.modal-actions .btn, .modal-actions .btn-sm { flex: 0 1 auto; }

/* Responsive */
@media (max-width: 1024px) {
    .topbar { left: 0; right: 0; padding: 0 1.125rem; }
    .main { margin-left: 0; }
    .content { padding: 1.375rem 1.125rem; max-width: 100%; }
}
@media (max-width: 860px) {
    .set-layout { grid-template-columns: minmax(0, 1fr); gap: 1.125rem; }
    .settings-tabs { position: static; flex-direction: row; gap: .25rem; padding: .25rem; overflow-x: auto; -webkit-overflow-scrolling: touch; scrollbar-width: none; background: var(--bg-card); border: 1px solid var(--border-card); border-radius: .625rem; }
    .settings-tabs::-webkit-scrollbar { display: none; }
    .tab-btn { flex: 1 0 auto; width: auto; text-align: center; white-space: nowrap; border-left: 0; border-radius: .5rem; padding: .625rem 1rem; }
    .tab-btn.active { background: var(--accent); color: #fff; }
    .tab-btn.is-danger.active { background: var(--red); color: #fff; }
}
@media (max-width: 720px) {
    .set-row { grid-template-columns: minmax(0, 1fr); gap: .5rem; padding: 1rem; }
    .set-field { max-width: none; }
    .set-card-head { padding: 1rem; }
    .set-card-foot { padding: .875rem 1rem; }
    .set-card-foot .btn { width: 100%; }
    .set-card .alert { margin: 1rem 1rem 0; }
    .form-input { font-size: 1rem; }   /* 16 px : pas de zoom automatique sur iPhone */
}
@media (max-width: 520px) {
    .content { padding: .875rem .75rem; }
    .topbar { padding: 0 .75rem; }
    .page-header h1 { font-size: 1.35rem; }
    .avatar-section { align-items: flex-start; }
    .avatar-preview { width: 64px; height: 64px; font-size: 1.2rem; }
    .modal-box { padding: 1.375rem 1rem; }
    .modal-actions { flex-direction: column-reverse; }
    .modal-actions .btn, .modal-actions .btn-sm { width: 100%; }
    .toast { left: .75rem; right: .75rem; bottom: 1rem; }
}

/* photo : même disposition que le CV (cadre, puis les boutons dessous) */
.avatar-section{flex-direction:column;align-items:flex-start;gap:.625rem}
.avatar-preview,.avatar-section .avatar-preview{width:128px;height:128px;border-radius:12px;font-size:2rem}
.avatar-btn-row{flex-wrap:nowrap}
.avatar-btn-row .btn{padding:0 .875rem}
@media (max-width:720px){.avatar-section{align-items:stretch}.avatar-section .avatar-preview{width:100%;height:150px}.avatar-preview img{object-position:center 25%}.avatar-actions{width:100%}.avatar-btn-row .btn{flex:1 1 0;min-width:0}}

</style>
<style>
/* Onglets : ils restent fixés sous la barre du haut pendant le défilement. */
html body nav.settings-tabs{position:sticky;top:var(--header-h);z-index:40;align-self:flex-start;width:100%;background:var(--bg)!important}
.set-lien{color:var(--accent-texte, var(--accent));font-size:.875rem;font-weight:600;width:fit-content}
.set-lien:hover{text-decoration:underline}
@media (max-width:860px){html body nav.settings-tabs{overflow-x:auto;scrollbar-width:none}html body nav.settings-tabs .tab-btn{flex:1 0 auto;white-space:nowrap}}
</style>
</head>
<body>

<script>

function openLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.add("open");}
function closeLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.remove("open");}
</script>
<!-- ═══════════ LOGOUT MODAL ═══════════ -->
<div class="modal-overlay" id="logoutModal">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="logoutTitle">
        <div class="modal-title" id="logoutTitle">Se déconnecter ?</div>
        <div class="modal-sub">Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.</div>
        <div class="modal-actions">
            <button class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button>
            <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a>
        </div>
    </div>
</div>

<!-- ═══════════ DELETE ACCOUNT MODAL ═══════════ -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="deleteTitle">
        <div class="modal-title" id="deleteTitle">Supprimer le compte ?</div>
        <div class="modal-sub">Cette action est <strong>irréversible</strong>. Tous vos portfolios, données et abonnements seront définitivement supprimés.</div>
        <div id="deleteConfirmWrap" style="margin-bottom:1.25rem">
            <input type="text" id="deleteConfirmInput" class="form-input" placeholder='Tapez "SUPPRIMER" pour confirmer' autocomplete="off">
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
<div class="toast" id="toast" role="status" aria-live="polite"><span id="toastMsg"></span></div>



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
            <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" hidden style="display:none!important" title="Notifications">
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


        <div class="set-layout">

        <!-- NAVIGATION (texte seul) -->
        <nav class="settings-tabs" aria-label="Sections des paramètres">
            <button type="button" class="tab-btn active" data-onglet="profile" onclick="switchTab('profile',this)">Profil</button>
            <button type="button" class="tab-btn" data-onglet="securite" onclick="switchTab('securite',this)">Sécurité</button>
            <button type="button" class="tab-btn" data-onglet="apparence" onclick="switchTab('apparence',this)">Apparence</button>
            <button type="button" class="tab-btn" data-onglet="notifs" onclick="switchTab('notifs',this)">Notifications</button>
            <button type="button" class="tab-btn" data-onglet="compte" onclick="switchTab('compte',this)">Compte</button>
        </nav>

        <div class="set-main">

        <!-- ══════════ PROFIL ══════════ -->
        <div class="tab-panel active" id="tab-profile">

            <!-- Profil -->
            <section class="set-card">
                <div class="set-card-head">
                    <div class="set-card-title">Profil</div>
                    <div class="set-card-sub">Ces informations sont affichées sur votre profil et vos portfolios.</div>
                </div>

                <div class="set-row">
                    <div class="set-label">
                        <span class="form-label">Photo de profil</span>
                        <p class="set-help">JPG, PNG, WebP ou GIF. Les photos lourdes sont allégées automatiquement.</p>
                    </div>
                    <div class="set-field">
                        <div class="avatar-section">
                            <div class="avatar-preview" id="avatarPreview" onclick="document.getElementById('avatarInput').click()" title="Changer la photo">
                                <?php if (!empty($user_avatar_url)): ?>
                                    <img src="<?= htmlspecialchars($user_avatar_url) ?>" alt="Avatar" id="avatarImg">
                                <?php else: ?>
                                    <span id="avatarInitials"><?= htmlspecialchars($user_initials) ?></span>
                                <?php endif; ?>
                            </div>
                            <input type="file" id="avatarInput" accept="image/*" style="display:none" onchange="uploadAvatar(this)">
                            <div class="avatar-actions">
                                <div class="avatar-btn-row">
                                    <button type="button" class="btn btn-outline" onclick="document.getElementById('avatarInput').click()">Changer la photo</button>
                                    <?php if (!empty($user_avatar_url) && $is_oauth === false): ?>
                                    <button type="button" class="btn btn-danger" onclick="removeAvatar()">Supprimer</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <form id="profileForm" onsubmit="saveProfile(event)">
                    <div class="set-row">
                        <div class="set-label"><label class="form-label" for="fullname">Nom complet</label></div>
                        <div class="set-field">
                            <input class="form-input" type="text" id="fullname" name="fullname"
                                   value="<?= htmlspecialchars($user_data['fullname'] ?? '') ?>"
                                   placeholder="Jean Dupont" required maxlength="100" autocomplete="name">
                        </div>
                    </div>

                    <div class="set-row">
                        <div class="set-label"><label class="form-label" for="username">Nom d'utilisateur</label></div>
                        <div class="set-field">
                            <input class="form-input" type="text" id="username" name="username"
                                   value="<?= htmlspecialchars($user_data['username'] ?? '') ?>"
                                   placeholder="votre-nom" pattern="[a-z0-9_\-]{3,20}" maxlength="20" required autocomplete="username">
                            <span class="form-hint">3 à 20 caractères (lettres, chiffres, _ ou -)</span>
                        </div>
                    </div>

                    <div class="set-row">
                        <div class="set-label">
                            <label class="form-label" for="email">
                                Adresse e-mail
                                <?php if ($is_oauth): ?>
                                    <span class="badge-oauth">via <?= ucfirst($user_data['auth_method']) ?></span>
                                <?php endif; ?>
                            </label>
                        </div>
                        <div class="set-field">
                            <input class="form-input" type="email" id="email" name="email"
                                   value="<?= htmlspecialchars($user_data['email'] ?? '') ?>"
                                   placeholder="vous@exemple.com" autocomplete="email" <?= $is_oauth ? 'disabled' : 'required' ?>>
                            <?php if ($is_oauth): ?>
                                <span class="form-hint">L'e-mail est géré par <?= ucfirst($user_data['auth_method']) ?> et ne peut pas être modifié ici.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (! $is_oauth): ?>
                    <div class="set-row" id="profilMdpLigne" hidden>
                        <div class="set-label"><label class="form-label" for="profil_mot_de_passe">Votre mot de passe</label></div>
                        <div class="set-field">
                            <input class="form-input" type="password" id="profil_mot_de_passe" autocomplete="current-password" maxlength="255">
                            <span class="form-hint">Demandé pour changer d'adresse e-mail.</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="set-row">
                        <div class="set-label"><label class="form-label" for="phone">Téléphone <span class="opt">(optionnel)</span></label></div>
                        <div class="set-field">
                            <input class="form-input" type="tel" id="phone" name="phone"
                                   value="<?= htmlspecialchars($user_data['phone'] ?? '') ?>"
                                   placeholder="+33 6 00 00 00 00" maxlength="30" autocomplete="tel" inputmode="tel">
                        </div>
                    </div>

                    <div class="set-row">
                        <div class="set-label"><span class="form-label" id="paysLabel">Pays</span></div>
                        <div class="set-field">
                            <p class="set-pays" aria-labelledby="paysLabel"><b><?= htmlspecialchars($paysCompte !== '' ? $paysCompte : 'Pas encore connu') ?></b>
                                <small><?= $paysCompte !== '' ? 'Renseigné automatiquement à l’inscription, il sert à choisir vos offres d’emploi. Une erreur ? Écrivez au support.' : 'Il sera renseigné automatiquement à votre prochaine connexion.' ?></small></p>
                        </div>
                    </div>

                    <div class="set-card-foot">
                        <button type="submit" class="btn btn-primary" id="saveProfileBtn">
                            <span class="btn-text">Enregistrer les modifications</span>
                            <div class="spinner"></div>
                        </button>
                    </div>
                </form>
            </section>

        </div><!-- /#tab-profile -->

        <!-- ══════════ SÉCURITÉ ══════════ -->
        <div class="tab-panel" id="tab-securite" role="tabpanel">

            <?php if ($is_oauth): ?>
            <div class="alert alert-info">
                Votre compte est connecté via <strong><?= ucfirst($user_data['auth_method']) ?></strong>. La gestion du mot de passe se fait depuis votre compte <?= ucfirst($user_data['auth_method']) ?>.
            </div>
            <?php else: ?>

            <section class="set-card">
                <div class="set-card-head">
                    <div class="set-card-title">Mot de passe</div>
                    <div class="set-card-sub">Choisissez un mot de passe fort d'au moins 10 caractères, avec des lettres et des chiffres.</div>
                </div>

                <form id="passwordForm" onsubmit="changePassword(event)">
                    <div class="set-row">
                        <div class="set-label"><label class="form-label" for="current_password">Mot de passe actuel</label></div>
                        <div class="set-field">
                            <div class="input-wrap">
                                <input class="form-input has-toggle" type="password" id="current_password" name="current_password"
                                       placeholder="Votre mot de passe actuel" required autocomplete="current-password">
                                <button type="button" class="pw-toggle" onclick="togglePw('current_password',this)" aria-label="Afficher ou masquer le mot de passe">Afficher</button>
                            </div>
                            <span class="form-hint" id="currentPwHint"></span>
                        </div>
                    </div>

                    <div class="set-row">
                        <div class="set-label"><label class="form-label" for="new_password">Nouveau mot de passe</label></div>
                        <div class="set-field">
                            <div class="input-wrap">
                                <input class="form-input has-toggle" type="password" id="new_password" name="new_password"
                                       placeholder="10 caractères, lettres et chiffres" minlength="10" required
                                       oninput="updateStrength(this.value)" autocomplete="new-password">
                                <button type="button" class="pw-toggle" onclick="togglePw('new_password',this)" aria-label="Afficher ou masquer le mot de passe">Afficher</button>
                            </div>
                            <div class="pw-strength-bar">
                                <div class="pw-seg" id="ps1"></div>
                                <div class="pw-seg" id="ps2"></div>
                                <div class="pw-seg" id="ps3"></div>
                                <div class="pw-seg" id="ps4"></div>
                            </div>
                            <span class="pw-strength-label" id="pwStrengthLabel">Entrez un mot de passe</span>
                        </div>
                    </div>

                    <div class="set-row">
                        <div class="set-label"><label class="form-label" for="confirm_password">Confirmer le mot de passe</label></div>
                        <div class="set-field">
                            <div class="input-wrap">
                                <input class="form-input has-toggle" type="password" id="confirm_password" name="confirm_password"
                                       placeholder="Répétez le nouveau mot de passe" required
                                       oninput="checkConfirmPw(this.value)" autocomplete="new-password">
                                <button type="button" class="pw-toggle" onclick="togglePw('confirm_password',this)" aria-label="Afficher ou masquer le mot de passe">Afficher</button>
                            </div>
                            <span class="form-hint" id="confirmPwHint"></span>
                        </div>
                    </div>

                    <div class="set-card-foot">
                        <button type="submit" class="btn btn-primary" id="savePwBtn">
                            <span class="btn-text">Mettre à jour le mot de passe</span>
                            <div class="spinner"></div>
                        </button>
                    </div>
                </form>
            </section>

            <?php endif; ?>

            <!-- Session -->
            <section class="set-card">
                <div class="set-card-head">
                    <div class="set-card-title">Session en cours</div>
                    <div class="set-card-sub">Informations sur votre connexion active.</div>
                </div>
                <div class="set-row">
                    <div class="set-label"><span class="form-label">Session démarrée</span></div>
                    <div class="set-field"><div class="set-value" id="sessionTime">—</div></div>
                </div>
                <div class="set-row">
                    <div class="set-label"><span class="form-label">Statut</span></div>
                    <div class="set-field"><div class="set-value is-ok">Connecté</div></div>
                </div>
                <div class="set-card-foot">
                    <button type="button" class="btn btn-danger" onclick="openLogoutModal()">Se déconnecter</button>
                </div>
            </section>

        </div><!-- /#tab-securite -->

        <!-- ══════════ APPARENCE ══════════ -->
        <div class="tab-panel" id="tab-apparence" role="tabpanel">

            <!-- Thème (Système par défaut ; s'applique aussi au panneau d'administration) -->
            <section class="set-card">
                <div class="set-card-head">
                    <div class="set-card-title">Thème</div>
                    <div class="set-card-sub">Apparence de votre espace. « Système » suit le réglage clair ou sombre de votre appareil.</div>
                </div>
                <div class="set-row"><div class="set-field" style="max-width:none;grid-column:1/-1"><?= \App\Support\Ui\Theme::picker(false) ?></div></div>
            </section>


        </div><!-- /#tab-apparence -->

        <!-- ══════════ NOTIFICATIONS ══════════ -->
        <div class="tab-panel" id="tab-notifs">
            <?php $np = \App\Support\Ui\NotifPrefs::lire((int) auth()->id()); ?>
            <style>.np{background:var(--bg-card,#fff);border:1px solid rgba(23,61,255,.14);border-radius:.875rem;margin-bottom:.875rem;overflow:hidden}.np h3{margin:0;padding:.75rem 1.125rem;font-size:.875rem;color:var(--accent-texte, #173dff)}.np label{display:flex;justify-content:space-between;align-items:center;gap:.875rem;padding:.8125rem 1.125rem;border-top:1px solid rgba(23,61,255,.1);font-size:.9rem;cursor:pointer}.np span{min-width:0}.np input[type=checkbox]{-webkit-appearance:none;appearance:none;position:relative;flex:none;width:2.875rem;height:1.625rem;margin:0;padding:0;border:0;border-radius:999px;background:#cbd0da;cursor:pointer;transition:background .2s}.np input[type=checkbox]::after{content:"";position:absolute;top:.1875rem;left:.1875rem;width:1.25rem;height:1.25rem;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3);transition:transform .2s}.np input[type=checkbox]:checked{background:#173dff}.np input[type=checkbox]:checked::after{transform:translateX(20px)}.np input[type=checkbox]:focus-visible{outline:2px solid #173dff;outline-offset:2px}html[data-theme="dark"] .np input[type=checkbox]:not(:checked){background:#3f3f46}#npEtat{min-height:1.4em;font-size:.875rem}</style>
            <div class="np" id="npAppareil" hidden><h3>Cet appareil</h3>
                <div class="np-a"><span id="npAppTexte"></span><button type="button" id="npAppBtn">Activer et essayer</button></div></div>
            <style>.np-a{display:flex;align-items:center;justify-content:space-between;gap:.875rem;padding:.8125rem 1.125rem;border-top:1px solid rgba(23,61,255,.1);font-size:.9rem;line-height:1.5}.np-a button{flex:none;min-height:2.5rem;padding:0 1rem;border:0;border-radius:.5rem;background:#173dff;color:#fff;font:inherit;font-weight:600;cursor:pointer}.np-a button[hidden]{display:none}.np-a button:disabled{opacity:.6}@media(max-width:600px){.np-a{flex-wrap:wrap}.np-a button{width:100%}}</style>
            <script>
            (function () {
                var boite = document.getElementById('npAppareil'), t = document.getElementById('npAppTexte'), b = document.getElementById('npAppBtn'), n = 0;
                var T = { actif: 'Les notifications sont activées ici, même quand l’application est fermée.', inactif: 'Les notifications ne sont pas encore activées sur cet appareil.',
                    bloque: 'Votre navigateur bloque les notifications. Touchez le cadenas à côté de l’adresse du site, puis autorisez « Notifications ».',
                    iphone: 'Sur iPhone, touchez Partager, puis « Sur l’écran d’accueil ». Ouvrez ensuite l’application et revenez ici.',
                    impossible: 'Ce navigateur ne reçoit pas de notifications. Essayez avec Chrome, Edge, Firefox ou Safari.' };
                function peindre() {
                    var e = window.phNotifs.etat(); boite.hidden = false; t.textContent = T[e];
                    b.hidden = e !== 'actif' && e !== 'inactif'; b.textContent = e === 'actif' ? 'Envoyer un essai' : 'Activer et essayer';
                }
                var i = setInterval(function () { if (window.phNotifs) { clearInterval(i); peindre(); } else if (++n > 50) { clearInterval(i); } }, 200);
                b.addEventListener('click', function () {
                    b.disabled = true; t.textContent = 'Envoi de l’essai…';
                    window.phNotifs.essai().then(function () { peindre(); t.textContent = 'Essai envoyé : la notification arrive dans quelques secondes. Si vous ne la voyez pas, vérifiez le mode « Ne pas déranger » du téléphone.'; })
                        .catch(function () { peindre(); if (window.phNotifs.etat() === 'actif') { t.textContent = 'L’essai n’est pas parti. Vérifiez votre connexion, puis réessayez.'; } })
                        .then(function () { b.disabled = false; });
                });
            })();
            </script>
            <p id="npEtat" role="status"></p>
            <?php foreach (\App\Support\Ui\NotifPrefs::GROUPES as $titre => $options): ?>
            <div class="np">
                <h3><?= e($titre) ?></h3>
                <?php foreach ($options as $cle => $libelle): ?>
                <label><span><?= e($libelle) ?></span><input type="checkbox" role="switch" data-np="<?= e($cle) ?>" <?= $np[$cle] ? 'checked' : '' ?>></label>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
            <script>
            document.querySelectorAll('[data-np]').forEach(function (c) {
                c.addEventListener('change', function () {
                    var etat = document.getElementById('npEtat');
                    fetch('/api/utilisateur/notifications/preferences', { method: 'POST', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': <?= json_encode(csrf_token()) ?> },
                        body: JSON.stringify({ cle: c.dataset.np, actif: c.checked }) })
                    .then(function (r) { if (!r.ok) throw 0; etat.textContent = 'Préférence enregistrée.'; })
                    .catch(function () { c.checked = !c.checked; etat.textContent = 'Échec de l’enregistrement. Réessayez.'; });
                });
            });
            </script>
        </div>

        <!-- ══════════ COMPTE ══════════ -->
        <div class="tab-panel" id="tab-compte" role="tabpanel">

            <!-- Compte -->
            <section class="set-card">
                <div class="set-card-head">
                    <div class="set-card-title">Informations du compte</div>
                    <div class="set-card-sub">Votre abonnement et la façon dont vous vous connectez.</div>
                </div>
                <div class="set-row">
                    <div class="set-label"><span class="form-label">Membre depuis</span></div>
                    <div class="set-field"><div class="set-value"><?= $member_since ?></div></div>
                </div>
                <div class="set-row">
                    <div class="set-label"><span class="form-label">Abonnement</span></div>
                    <div class="set-field"><div class="set-value"><?= htmlspecialchars($user_plan_name) ?></div><a class="set-lien" href="<?= BASE_PATH ?>/utilisateur/abonnement">Voir ou changer mon abonnement</a></div>
                </div>
                <div class="set-row">
                    <div class="set-label"><span class="form-label">Méthode de connexion</span></div>
                    <div class="set-field"><div class="set-value"><?= match($user_data['auth_method'] ?? 'form') {
                        'google'   => 'Google',
                        'facebook' => 'Facebook',
                        default    => 'E-mail et mot de passe',
                    } ?></div></div>
                </div>
            </section>

            <section class="set-card set-card--danger">
                <div class="set-card-head">
                    <div class="set-card-title">Supprimer mon compte</div>
                    <div class="set-card-sub">
                        La suppression de votre compte est <strong>permanente et irréversible</strong>.
                        Tous vos portfolios, données analytiques, transactions et paramètres seront définitivement effacés.
                        Cette action ne peut pas être annulée.
                    </div>
                </div>
                <div class="alert alert-warning">
                    <strong>Attention.</strong> Avant de supprimer votre compte, nous vous recommandons de télécharger vos données ou de noter les informations importantes de vos portfolios.
                </div>
                <div class="set-card-foot" style="margin-top:1.25rem;justify-content:flex-start">
                    <button type="button" class="btn btn-danger" onclick="openModal('deleteModal')">Supprimer définitivement mon compte</button>
                </div>
            </section>
        </div><!-- /#tab-compte -->


        </div><!-- /.set-main -->
        </div><!-- /.set-layout -->

    </div><!-- /.content -->
</div><!-- /.main -->

<script>
// ── Tabs ──────────────────────────────────────────────────────
function switchTab(name, btn) {
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-' + name).classList.add('active');
    btn.classList.add('active');
    btn.scrollIntoView({ block: 'nearest', inline: 'center' });
    if (history.replaceState) history.replaceState(null, '', '#' + name);   // un lien ou un rechargement rouvre le même onglet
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
    t.className = 'toast ' + type;
    document.getElementById('toastMsg').textContent = msg;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 3500);
}

// ── Password toggle ───────────────────────────────────────────
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    const isHidden = inp.type === 'password';
    inp.type = isHidden ? 'text' : 'password';
    btn.textContent = isHidden ? 'Masquer' : 'Afficher';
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
        if (val === pw) { el.classList.add('success'); hint.classList.add('success'); hint.textContent = 'Les mots de passe correspondent'; }
        else            { el.classList.add('error');   hint.classList.add('error');   hint.textContent = 'Les mots de passe ne correspondent pas'; }
    }
}

// ── Avatar upload ─────────────────────────────────────────────
function uploadAvatar(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    if (file.size > 10 * 1024 * 1024) { showToast('Cette photo est trop lourde. Essayez-en une autre.', 'error'); return; }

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
// Le mot de passe n'est demandé que si l'adresse e-mail change.
function profilEmailChange() {
    const l = document.getElementById('profilMdpLigne'), e = document.getElementById('email');
    if (l) l.hidden = e.value.trim().toLowerCase() === e.defaultValue.trim().toLowerCase();
}
document.getElementById('email').addEventListener('input', profilEmailChange);

function saveProfile(e) {
    e.preventDefault();
    const btn = document.getElementById('saveProfileBtn');
    btn.classList.add('loading'); btn.disabled = true;

    const data = {
        fullname: document.getElementById('fullname').value.trim(),
        username: document.getElementById('username').value.trim().toLowerCase(),
        email:    document.getElementById('email').value.trim(),
        phone:    document.getElementById('phone').value.trim(),
    };
    const mdp = document.getElementById('profil_mot_de_passe');
    if (mdp && mdp.value) data.current_password = mdp.value;

    fetch('<?= BASE_PATH ?>/api/utilisateur/parametres/update-profile', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showToast('Profil mis à jour avec succès !');
            if (mdp) { document.getElementById('email').defaultValue = data.email; mdp.value = ''; profilEmailChange(); }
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
    if (newPw.length < 10) {
        showToast('Le mot de passe doit contenir au moins 10 caractères', 'error'); return;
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
    const alias = { security: 'securite', danger: 'compte', theme: 'apparence', profil: 'profile', notifications: 'notifs' };   // anciens liens
    const nom = window.location.hash.slice(1), btn = document.querySelector('.tab-btn[data-onglet="' + CSS.escape(alias[nom] || nom) + '"]');
    if (btn) btn.click();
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