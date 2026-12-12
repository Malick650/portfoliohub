<?php
// pages/utilisateur/offres_emploi.php — Offres d'emploi adaptées au profil (CV + portfolios)

if (empty($_SESSION['user_id'])) { ph_header('Location: ' . BASE_PATH . '/login'); ph_exit(); }
checkUserStillExists();

$user_id    = (int)$_SESSION['user_id'];
$user_name  = $_SESSION['user_name']  ?? 'Utilisateur';
$user_email = $_SESSION['user_email'] ?? '';

$user_avatar_url   = null;
$user_plan_name    = 'Gratuit';
$user_plan_id      = null;
$premium_plan_id   = null;
$premium_plan_nom  = 'Premium';
$nb_notifs_unread  = 0;
$nb_support_unread = 0;
$offers = []; $advice = []; $sources = []; $profile = null; $hasProfile = false;
$loadError = '';

try {
    $pdo = getDB();
    $dynamicAppName = getAppName($pdo);

    $stmtUser = $pdo->prepare("SELECT id, fullname, email, avatar_url, plan FROM users WHERE id = ? LIMIT 1");
    $stmtUser->execute([$user_id]);
    $dbUser = $stmtUser->fetch(PDO::FETCH_ASSOC);
    if ($dbUser) {
        $user_avatar_url = $dbUser['avatar_url'] ?? null;
        $user_plan_id    = $dbUser['plan'] ?? null;
        $user_name       = $dbUser['fullname'] ?? $user_name;
        $user_email      = $dbUser['email'] ?? $user_email;
    }
    $nameParts     = explode(' ', trim($user_name), 2);
    $user_initials = strtoupper(substr($nameParts[0] ?? 'U', 0, 1) . substr($nameParts[1] ?? '', 0, 1)) ?: 'U';

    if ($user_plan_id) {
        $stmtPlan = $pdo->prepare("SELECT nom FROM abonnements WHERE id = ? LIMIT 1");
        $stmtPlan->execute([$user_plan_id]);
        $planRow = $stmtPlan->fetch(PDO::FETCH_ASSOC);
        if ($planRow) $user_plan_name = $planRow['nom'];
    }
    try {
        $stmtPrem = $pdo->query("SELECT id, nom FROM abonnements ORDER BY prix DESC LIMIT 1");
        $premRow = $stmtPrem->fetch(PDO::FETCH_ASSOC);
        if ($premRow) { $premium_plan_id = $premRow['id']; $premium_plan_nom = $premRow['nom']; }
    } catch (Exception $e) {}

    $stmtN = $pdo->prepare("SELECT COUNT(*) FROM portfolio_notifications WHERE user_id = ? AND is_read = 0");
    $stmtN->execute([$user_id]);
    $nb_notifs_unread = (int)$stmtN->fetchColumn();
    try {
        $stmtSup = $pdo->prepare("SELECT COUNT(*) FROM support_messages WHERE user_id = ? AND sender = 'admin' AND is_read = 0");
        $stmtSup->execute([$user_id]);
        $nb_support_unread = (int)$stmtSup->fetchColumn();
    } catch (Exception $e) {}

    // ── Offres + correspondance + conseils ──
    jobsEnsureTables($pdo);
    $res        = jobsRankForUser($pdo, $user_id);
    $profile    = $res['profile'];
    $offers     = $res['offers'];
    $hasProfile = $res['has_profile'];
    $advice     = jobsAdvice($pdo, $profile, $offers);

    $sources = $pdo->query("SELECT nom, url FROM job_sources WHERE actif = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $loadError = 'Impossible de charger les offres pour le moment.';
    if (!isset($dynamicAppName)) $dynamicAppName = APP_NAME;
    if (!isset($user_initials)) $user_initials = 'U';
}

$total_notif_badge = $nb_notifs_unread + $nb_support_unread;

function ojSafeUrl(?string $u): string {
    $u = trim((string)$u);
    return preg_match('#^https?://[^\s]+$#i', $u) ? $u : '';
}
function ojDaysLeft(?string $d): ?int {
    if (!$d) return null;
    $t = strtotime($d . ' 23:59:59');
    return $t ? (int)floor(($t - time()) / 86400) : null;
}

// Répartition par onglet
$cnt = ['reco' => 0, 'toutes' => 0, 'enregistrees' => 0, 'masquees' => 0];
foreach ($offers as &$o) {
    $act = $o['action'];
    $o['_tabs'] = [];
    if ($act === 'ignore') { $o['_tabs'][] = 'masquees'; $cnt['masquees']++; }
    else {
        $o['_tabs'][] = 'toutes'; $cnt['toutes']++;
        if ($act === 'enregistre') { $o['_tabs'][] = 'enregistrees'; $cnt['enregistrees']++; }
        if ($hasProfile && !$o['eliminated'] && $o['score'] >= JOBS_MIN_SCORE_RECO) { $o['_tabs'][] = 'reco'; $cnt['reco']++; }
    }
}
unset($o);
$defaultTab = $hasProfile ? 'reco' : 'toutes';
if ($hasProfile && $cnt['reco'] === 0) $defaultTab = 'toutes';

$critLabels = ['poste' => 'Intitulé du poste', 'competences' => 'Compétences', 'preuves' => 'Preuves (projets, expériences)', 'lieu' => 'Lieu', 'etudes' => 'Études', 'experience' => 'Expérience', 'langues' => 'Langues'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Offres d'emploi — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<style>
:root {
    --bg:#F4F3FF; --bg-card:#FFFFFF; --sidebar:#12112a; --sidebar-border:rgba(255,255,255,.04);
    --text:#1a1a2c; --text-2:#4a5568; --text-3:#94a3b8;
    --accent:#667eea; --accent-2:#764ba2;
    --grad:linear-gradient(135deg,#667eea 0%,#764ba2 100%);
    --grad-soft:linear-gradient(135deg,rgba(102,126,234,.09) 0%,rgba(118,75,162,.09) 100%);
    --border:rgba(102,126,234,.15); --border-card:rgba(0,0,0,.07);
    --shadow:0 4px 24px rgba(102,126,234,.12); --shadow-lg:0 20px 60px rgba(102,126,234,.2);
    --radius:16px; --radius-sm:10px; --radius-lg:24px;
    --sidebar-w:268px; --header-h:68px;
    --font-display:'Instrument Serif',Georgia,serif; --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1); --transition:all .25s var(--ease);
    --success:#16a34a; --success-soft:rgba(34,197,94,.1);
    --warning:#d97706; --warning-soft:rgba(245,158,11,.1);
    --danger:#dc2626;  --danger-soft:rgba(239,68,68,.1);
    --info:#0891b2;    --info-soft:rgba(8,145,178,.1);
    --surface:var(--bg-card);
}
html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:4px}
::-webkit-scrollbar-thumb{background:rgba(102,126,234,.2);border-radius:10px}

/* FIXES RESPONSIFS GLOBAUX */
html,body{max-width:100%;overflow-x:hidden}
*,*::before,*::after{box-sizing:border-box}
.main{min-width:0;max-width:100%}

/* ── SIDEBAR ─────────────────────────────────── */





































/* ── MAIN ────────────────────────────────────── */
.main{margin-left:var(--sidebar-w);flex:1;min-height:100vh;display:flex;flex-direction:column;min-width:0;overflow-x:hidden;padding-top:var(--header-h)}
.topbar{height:var(--header-h);background:rgba(244,243,255,.94);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(102,126,234,.1);display:flex;align-items:center;justify-content:space-between;padding:0 32px;position:fixed;top:0;left:var(--sidebar-w);right:0;z-index:100}
.topbar-left{display:flex;align-items:center;gap:14px;min-width:0}
.topbar-title{font-family:var(--font-display);font-size:1.25rem;font-weight:400;font-style:italic;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.72rem;color:var(--text-3);margin-top:2px}
.topbar-right{display:flex;align-items:center;gap:8px;flex-shrink:0}
.topbar-btn{position:relative;width:40px;height:40px;border-radius:11px;display:flex;align-items:center;justify-content:center;background:var(--bg-card);border:1px solid rgba(102,126,234,.12);color:var(--text-2);transition:var(--transition);text-decoration:none;cursor:pointer}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent)}
.topbar-btn svg{width:18px;height:18px;stroke-width:2;fill:none;stroke:currentColor}
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:700;border-radius:999px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}

.content{flex:1;padding:28px;max-width:1160px;width:100%;box-sizing:border-box;overflow-x:hidden}
.page-header{margin-bottom:24px}
.page-header h1{font-family:var(--font-display);font-size:2rem;font-weight:400;font-style:italic;line-height:1.2;margin-bottom:6px}
.page-header h1 span{background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.page-header p{color:var(--text-3);font-size:.9rem}

/* ── TABS ────────────────────────────────────── */
.tabs-wrap{display:flex;align-items:center;gap:5px;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:5px;margin-bottom:20px;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none}
.tabs-wrap::-webkit-scrollbar{display:none}
.tab-btn{display:flex;align-items:center;gap:7px;padding:9px 16px;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.82rem;font-weight:700;color:var(--text-3);transition:all .2s;cursor:pointer;white-space:nowrap;background:transparent;flex-shrink:0;border:none}
.tab-btn svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.tab-btn:hover{color:var(--text-2);background:var(--bg)}
.tab-btn.active{background:var(--grad);color:#fff;box-shadow:0 4px 14px rgba(102,126,234,.3)}
.tab-count{display:inline-flex;background:rgba(255,255,255,.25);color:inherit;font-size:.64rem;font-weight:700;padding:1px 6px;border-radius:50px;margin-left:1px}
.tab-btn:not(.active) .tab-count{background:rgba(102,126,234,.1);color:var(--accent)}

/* ── STATS ───────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:20px}
.scard{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:18px;display:flex;align-items:center;gap:14px;box-shadow:var(--shadow)}
.scard-icon{width:48px;height:48px;border-radius:13px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.scard-icon svg{width:22px;height:22px;stroke:#fff;fill:none;stroke-width:2}
/* Couleurs distinctes par carte */
.scard-icon.ic-total{background:var(--grad);box-shadow:0 6px 16px rgba(102,126,234,.3)}
.scard-icon.ic-success{background:linear-gradient(135deg,#059669,#16a34a);box-shadow:0 6px 16px rgba(5,150,105,.3)}
.scard-icon.ic-pending{background:linear-gradient(135deg,#d97706,#f59e0b);box-shadow:0 6px 16px rgba(217,119,6,.3)}
.scard-icon.ic-failed{background:linear-gradient(135deg,#dc2626,#ef4444);box-shadow:0 6px 16px rgba(220,38,38,.3)}
.scard-icon.ic-money{background:linear-gradient(135deg,#0891b2,#0ea5e9);box-shadow:0 6px 16px rgba(8,145,178,.3)}
.scard-content{flex:1;min-width:0}
.scard-val{font-family:var(--font-display);font-size:1.9rem;font-weight:400;color:var(--text);line-height:1}
.scard-lbl{font-size:10px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.8px;margin-top:5px}

/* ── TOOLBAR ─────────────────────────────────── */
.toolbar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:180px}
.search-wrap svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:15px;height:15px;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:9px 12px 9px 34px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--bg-card);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:9px 12px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--bg-card);cursor:pointer;outline:none;flex-shrink:0}
.tx-count{font-size:12px;color:var(--text-3);font-weight:600;margin-left:auto;white-space:nowrap}

/* ── TABLE desktop ───────────────────────────── */
.table-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse;min-width:680px}
.tx-table th{padding:10px 14px;text-align:left;font-size:10.5px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.8px;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:11px 14px;border-bottom:1px solid var(--border);font-size:13px;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(102,126,234,.02)}
.amount{font-family:var(--font-display);font-size:15px;font-weight:400;color:var(--text);white-space:nowrap}
/* Pills de statut avec couleurs distinctes */
.statut-pill{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:700;padding:3px 10px;border-radius:50px}
.statut-pill::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed,.statut-pill.cancelled{background:var(--danger-soft);color:var(--danger)}
/* Badges de type */
.type-badge{font-size:11px;font-weight:700;padding:2px 9px;border-radius:50px;white-space:nowrap}
.type-badge.cv{background:rgba(8,145,178,.1);color:#0891b2}
.type-badge.portfolio{background:rgba(102,126,234,.1);color:var(--accent)}
.type-badge.abonnement{background:rgba(5,150,105,.1);color:#059669}
.empty-tx{text-align:center;padding:40px;color:var(--text-3);font-size:13px}
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:5px;padding:5px 12px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:12px;font-weight:700;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent);background:rgba(102,126,234,.08)}
.btn-detail svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}

/* ── MOBILE CARDS ────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:10px}
.m-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:14px;transition:transform .15s}
.m-card:active{transform:scale(.99)}
.m-card-top{display:flex;align-items:center;gap:10px;margin-bottom:10px}
.m-card-info{flex:1;min-width:0}
.m-card-type{font-weight:700;font-size:13.5px;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.m-card-ref{font-size:11px;color:var(--text-3);font-family:monospace;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.m-card-mid{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
.m-card-amount{font-family:var(--font-display);font-size:1.4rem;font-weight:400;color:var(--text)}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid var(--border)}
.m-card-date{font-size:11px;color:var(--text-3);font-weight:600}
.m-card-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 14px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:12px;font-weight:700;cursor:pointer;transition:all .18s}
.m-card-btn:hover{border-color:var(--accent);color:var(--accent)}
.m-card-btn svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2}

/* ── DETAIL MODAL ────────────────────────────── */
.detail-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(6px);z-index:9000;align-items:flex-end;justify-content:center;padding:0}
.detail-overlay.open{display:flex;animation:fadeInM .2s ease}
@keyframes fadeInM{from{opacity:0}to{opacity:1}}
.detail-modal{background:var(--bg-card);width:100%;max-width:520px;border-radius:22px 22px 0 0;max-height:92vh;overflow-y:auto;box-shadow:0 -8px 60px rgba(0,0,0,.25);animation:slideUp .3s cubic-bezier(.4,0,.2,1)}
@keyframes slideUp{from{transform:translateY(100%)}to{transform:translateY(0)}}
.detail-handle{width:40px;height:4px;background:var(--border);border-radius:4px;margin:12px auto 0}
.detail-header{padding:16px 20px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.detail-title{font-family:var(--font-display);font-size:17px;font-weight:400;color:var(--text)}
.detail-close{width:34px;height:34px;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s;flex-shrink:0}
.detail-close:hover{background:var(--danger-soft);color:var(--danger)}
.detail-close svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5}
.detail-body{padding:20px}
/* Amount hero — couleur selon statut */
.detail-amount-hero{display:flex;align-items:center;justify-content:space-between;padding:16px 20px;background:var(--bg);border:1px solid var(--border);border-radius:var(--radius);margin-bottom:16px}
.detail-amount-hero.s-success{background:rgba(5,150,105,.06);border-color:rgba(5,150,105,.2)}
.detail-amount-hero.s-pending{background:rgba(217,119,6,.06);border-color:rgba(217,119,6,.2)}
.detail-amount-hero.s-failed{background:rgba(220,38,38,.06);border-color:rgba(220,38,38,.2)}
.detail-amount-val{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);line-height:1}
.detail-amount-devise{font-size:13px;color:var(--text-3);font-weight:600;margin-top:4px}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px}
.detail-item{background:var(--bg);border-radius:var(--radius-sm);padding:12px 14px}
.detail-item.full{grid-column:1/-1}
.detail-lbl{font-size:10.5px;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.7px;margin-bottom:5px}
.detail-val{font-size:13px;font-weight:700;color:var(--text);word-break:break-all}
.detail-val.mono{font-family:'Courier New',monospace;font-size:11.5px;color:var(--text-2);word-break:break-all}
.detail-val.muted{color:var(--text-3);font-weight:600}

/* ── LOGOUT MODAL ────────────────────────────── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeInLM .2s ease}
@keyframes fadeInLM{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:var(--radius-lg);padding:36px 32px;max-width:400px;width:calc(100% - 32px);text-align:center;box-shadow:var(--shadow-lg);animation:popUpLM .25s ease}
@keyframes popUpLM{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-icon{width:60px;height:60px;border-radius:18px;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.modal-icon svg{width:26px;height:26px;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.4rem;font-weight:700;color:var(--text);margin-bottom:8px}
.modal-sub{font-size:.88rem;color:var(--text-3);line-height:1.65;margin-bottom:24px}
.modal-actions{display:flex;gap:10px}
.modal-actions .btn-sm{flex:1;justify-content:center}
.btn-sm{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:50px;font-size:.8rem;font-weight:700;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;white-space:nowrap}
.btn-sm.outline{background:var(--bg-card);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(102,126,234,.3);color:var(--accent)}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c;transform:translateY(-1px)}
.btn-sm svg{width:13px;height:13px}

/* ── RESPONSIVE ──────────────────────────────── */
@media(min-width:640px){
    .detail-overlay{align-items:center;padding:16px}
    .detail-modal{border-radius:20px;max-height:88vh}
    @keyframes slideUp{from{transform:scale(.94);opacity:0}to{transform:scale(1);opacity:1}}
    .detail-handle{display:none}
}
@media(max-width:1200px){.stats-row{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){.toolbar{flex-direction:column;align-items:stretch}.search-wrap{max-width:none}.fsel{width:100%}.tx-count{margin-left:0}.stats-row{grid-template-columns:repeat(3,1fr)}}
/* Sidebar responsive — doit être avant le masquage de la table */
@media(max-width:1024px){
    
    
    .main{margin-left:0}
    .topbar{left:0!important;right:0!important;padding:0 18px;}
    
}
@media(max-width:768px){
    
    
    .main{margin-left:0}
    .topbar{left:0!important;right:0!important;padding:0 14px;}
    
    .content{padding:16px}
    /* Masquer la table et afficher les cards mobiles dès 768px */
    .table-card{display:none}
    .mobile-list{display:flex}
    .stats-row{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:480px){
    .stats-row{grid-template-columns:1fr 1fr}
    .detail-grid{grid-template-columns:1fr}
    .content{padding:12px}
    .page-header h1{font-size:1.5rem}
    .m-card{padding:12px}
}







/* ── OFFRES D'EMPLOI ── */
.oj-content{max-width:100%!important}
.btn-sm.primary{background:var(--grad);color:#fff;box-shadow:0 4px 14px rgba(102,126,234,.3)}
.btn-sm.ghost{background:transparent;color:var(--text-3);border:1.5px solid transparent}
.btn-sm.ghost:hover{color:var(--danger)}
.oj-alert.err{background:var(--danger-soft);color:var(--danger);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:16px;font-weight:700;font-size:.88rem}
.oj-banner{display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap;background:var(--grad-soft);border:1px solid var(--border);border-radius:var(--radius);padding:16px 18px;margin-bottom:18px;font-size:.92rem}
.oj-banner-sub{color:var(--text-2);font-size:.82rem;margin-top:4px;line-height:1.5}
.oj-banner-actions{display:flex;gap:8px;flex-wrap:wrap}
.oj-summary{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.oj-pill{display:inline-flex;align-items:center;padding:6px 13px;border-radius:50px;background:var(--bg-card);border:1px solid var(--border-card);font-size:.76rem;font-weight:700;color:var(--text-2)}
.oj-pill.link{color:var(--accent);border-color:var(--border)}
.oj-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.oj-tab{padding:9px 16px;border-radius:50px;background:var(--bg-card);border:1.5px solid var(--border-card);font-size:.82rem;font-weight:700;color:var(--text-2)}
.oj-tab b{margin-left:5px;font-weight:800;color:var(--text-3)}
.oj-tab.active{background:var(--grad);color:#fff;border-color:transparent}
.oj-tab.active b{color:rgba(255,255,255,.85)}
.oj-toolbar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
.oj-toolbar input,.oj-toolbar select{padding:10px 14px;border:1.5px solid var(--border-card);border-radius:var(--radius-sm);background:var(--bg-card);font-family:var(--font-body);font-size:.86rem;color:var(--text);outline:none}
.oj-toolbar input{flex:1;min-width:200px}
.oj-toolbar input:focus,.oj-toolbar select:focus{border-color:var(--accent)}
.oj-card{display:flex;gap:16px;align-items:flex-start;background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);padding:16px 18px;margin-bottom:12px;width:100%}
.oj-card.elim{opacity:.7}
.oj-ring{--c:#667eea;flex:0 0 58px;width:58px;height:58px;border-radius:50%;background:conic-gradient(var(--c) calc(var(--p)*1%),#ececf6 0);display:flex;align-items:center;justify-content:center;position:relative}
.oj-ring::before{content:'';position:absolute;inset:6px;border-radius:50%;background:var(--bg-card)}
.oj-ring span{position:relative;font-size:.8rem;font-weight:800;color:var(--text)}
.oj-ring.good{--c:#16a34a}.oj-ring.mid{--c:#667eea}.oj-ring.low{--c:#f59e0b}
.oj-ring.none{background:var(--grad-soft);color:var(--accent)}.oj-ring.none::before{display:none}.oj-ring.none svg{width:24px;height:24px;position:relative}
.oj-body{flex:1;min-width:0}
.oj-title{font-size:1.02rem;font-weight:800;line-height:1.35;word-break:break-word}
.oj-meta{display:flex;flex-wrap:wrap;gap:6px 12px;margin-top:6px;font-size:.82rem;color:var(--text-2);align-items:center}
.oj-src{color:var(--text-3);font-size:.76rem}
.oj-chip{display:inline-flex;align-items:center;padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700;background:rgba(102,126,234,.1);color:var(--accent);line-height:1.35}
.oj-chip.green{background:var(--success-soft);color:var(--success)}
.oj-chip.orange{background:var(--warning-soft);color:var(--warning)}
.oj-chip.red{background:var(--danger-soft);color:var(--danger)}
.oj-chip.grey{background:rgba(0,0,0,.05);color:var(--text-2)}
.oj-why{display:flex;flex-wrap:wrap;gap:6px;margin-top:10px;align-items:center}
.oj-note{font-size:.76rem;color:var(--text-3);line-height:1.5}
.oj-more{margin-top:10px}
.oj-more summary{cursor:pointer;font-size:.8rem;font-weight:700;color:var(--accent);list-style:none}
.oj-more summary::-webkit-details-marker{display:none}
.oj-desc{margin:10px 0;font-size:.86rem;color:var(--text-2);line-height:1.6}
.oj-crit{margin-top:10px;display:grid;gap:7px}
.oj-crit-row{display:grid;grid-template-columns:minmax(120px,210px) 1fr auto;gap:10px;align-items:center;font-size:.8rem;color:var(--text-2)}
.oj-bar{height:7px;background:#ececf6;border-radius:50px;overflow:hidden}
.oj-bar i{display:block;height:100%;background:var(--grad);border-radius:50px}
.oj-pts{font-weight:800;color:var(--text);font-size:.78rem;min-width:44px;text-align:right}
.oj-na{grid-column:2/4;color:var(--text-3);font-size:.76rem}
.oj-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}
.oj-empty{text-align:center;color:var(--text-3);padding:36px 12px;font-size:.92rem;line-height:1.6;background:var(--bg-card);border:1px dashed var(--border);border-radius:var(--radius)}
.oj-section{margin-top:30px}
.oj-section h2{font-family:var(--font-display);font-style:italic;font-weight:400;font-size:1.5rem}
.oj-section-sub{color:var(--text-3);font-size:.84rem;margin:4px 0 14px}
.oj-advice{display:grid;gap:10px}
.oj-adv{display:flex;gap:14px;align-items:center;justify-content:space-between;flex-wrap:wrap;background:var(--bg-card);border:1px solid var(--border-card);border-left:4px solid var(--warning);border-radius:var(--radius-sm);padding:14px 16px}
.oj-adv.skill{border-left-color:var(--accent)}
.oj-adv-title{font-weight:800;font-size:.92rem}
.oj-adv-text{font-size:.84rem;color:var(--text-2);line-height:1.55;margin-top:3px}
.oj-sources{display:flex;gap:8px;flex-wrap:wrap}
.oj-source{padding:9px 15px;border-radius:50px;background:var(--bg-card);border:1.5px solid var(--border);font-size:.82rem;font-weight:700;color:var(--accent)}
@media(max-width:640px){
  .oj-content{padding:14px 12px!important}
  .oj-card{flex-direction:column;gap:10px;padding:14px 12px}
  .oj-ring{flex-basis:auto}
  .oj-crit-row{grid-template-columns:1fr auto}
  .oj-bar{grid-column:1/-1;order:3}
  .oj-actions .btn-sm{flex:1;justify-content:center}
}
/* ── Mobile & lisibilité (v44) ── */
body{margin:0}
.oj-snippet{margin-top:8px;font-size:.86rem;color:var(--text-2);line-height:1.55;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word}
.oj-more summary{display:flex;align-items:center;justify-content:center;gap:8px;margin-top:12px;padding:11px 14px;border:1.5px solid var(--border);border-radius:var(--radius-sm);background:var(--grad-soft);font-size:.84rem;font-weight:800;color:var(--accent);cursor:pointer}
.oj-more summary::after{content:'\25BE';font-size:.9rem}
.oj-more[open] summary::after{content:'\25B4'}
.oj-desc{white-space:normal;word-break:break-word}
.oj-tabs::-webkit-scrollbar{display:none}
@media(max-width:640px){
  .oj-tabs{flex-wrap:nowrap;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none;margin:0 -12px 12px;padding:2px 12px 6px}
  .oj-tab{flex:0 0 auto;white-space:nowrap;padding:9px 14px}
  .oj-toolbar input,.oj-toolbar select{flex:1 1 100%;min-width:0;width:100%}
  .page-header{margin-bottom:16px}
  .page-header h1{font-size:1.6rem}
  .page-header p{font-size:.84rem}
  .oj-card{display:grid;grid-template-columns:48px minmax(0,1fr);column-gap:12px;row-gap:0;align-items:start;padding:14px 12px}
  .oj-body{display:contents}
  .oj-ring{width:48px;height:48px;flex-basis:48px}
  .oj-ring::before{inset:5px}
  .oj-ring span{font-size:.72rem}
  .oj-title{font-size:.98rem;align-self:center}
  .oj-meta,.oj-why,.oj-snippet,.oj-more,.oj-actions{grid-column:1/-1}
  .oj-meta{margin-top:10px}
  .oj-actions .btn-sm.primary{flex:1 1 100%;justify-content:center;padding:12px 14px}
  .oj-actions .btn-sm{flex:1 1 calc(50% - 4px);justify-content:center}
  .oj-crit-row{grid-template-columns:1fr auto;gap:6px 10px}
  .oj-crit-row > span:first-child{grid-column:1/-1;font-weight:700}
  .oj-bar{grid-column:1;order:0}
}
</style>
</head>
<body>

<script>

function openLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.add("open");}
function closeLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.remove("open");}
</script>

<?php include resource_path('views/user/partials/sidebar.php'); ?>

<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <div>
                <div class="topbar-title">Offres d'emploi</div>
                <div class="topbar-breadcrumb">Accueil &rsaquo; Offres d'emploi</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" title="Notifications">
                <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                <?php if ($total_notif_badge > 0): ?><span class="notif-badge" id="notifBadge"><?= $total_notif_badge > 99 ? '99+' : $total_notif_badge ?></span><?php else: ?><span class="notif-badge" id="notifBadge" style="display:none">0</span><?php endif; ?>
            </a>
        </div>
    </header>

    <div class="content oj-content">
        <div class="page-header">
            <h1>Offres <span>d'emploi</span></h1>
            <p>Des offres choisies d'après ton CV et tes portfolios, avec ce qui correspond et ce qui te manque.</p>
        </div>

        <?php if ($loadError): ?>
            <div class="oj-alert err"><?= htmlspecialchars($loadError) ?></div>
        <?php endif; ?>

        <?php if (!$hasProfile && !$loadError): ?>
        <div class="oj-banner">
            <div>
                <strong>Crée ton CV ou ton portfolio pour voir tes offres recommandées.</strong>
                <div class="oj-banner-sub">En attendant, voici les dernières offres publiées. Le pourcentage de correspondance apparaît dès que ton profil est rempli.</div>
            </div>
            <div class="oj-banner-actions">
                <a href="<?= BASE_PATH ?>/utilisateur/cv?nouveau=1" class="btn-sm primary">Créer un CV</a>
                <a href="<?= BASE_PATH ?>/utilisateur/portfolios" class="btn-sm outline">Créer un portfolio</a>
            </div>
        </div>
        <?php elseif ($hasProfile): ?>
        <div class="oj-summary">
            <span class="oj-pill">Calculé à partir de <?= (int)$profile['nb_cv'] ?> CV et <?= (int)$profile['nb_pf'] ?> portfolio<?= $profile['nb_pf'] > 1 ? 's' : '' ?></span>
            <?php if (!empty($advice)): ?><a href="#oj-conseils" class="oj-pill link">Conseils pour améliorer mon profil (<?= count($advice) ?>)</a><?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="oj-tabs" id="ojTabs">
            <?php if ($hasProfile): ?><button type="button" class="oj-tab" data-tab="reco" onclick="ojTab('reco')">Pour moi <b data-live="cnt-reco"><?= $cnt['reco'] ?></b></button><?php endif; ?>
            <button type="button" class="oj-tab" data-tab="toutes" onclick="ojTab('toutes')">Toutes <b data-live="cnt-toutes"><?= $cnt['toutes'] ?></b></button>
            <button type="button" class="oj-tab" data-tab="enregistrees" onclick="ojTab('enregistrees')">Enregistrées <b id="cnt-enregistrees" data-live="cnt-enregistrees"><?= $cnt['enregistrees'] ?></b></button>
            <button type="button" class="oj-tab" data-tab="masquees" onclick="ojTab('masquees')">Masquées <b id="cnt-masquees" data-live="cnt-masquees"><?= $cnt['masquees'] ?></b></button>
        </div>

        <div class="oj-toolbar">
            <input type="text" id="ojSearch" placeholder="Rechercher un poste, un employeur, une ville…" oninput="ojFilter()">
            <select id="ojContrat" onchange="ojFilter()">
                <option value="">Tous les contrats</option>
                <?php foreach (JOBS_CONTRATS as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option><?php endforeach; ?>
            </select>
        </div>

        <div id="ojList" data-live="ojList">
        <?php foreach ($offers as $o):
            $url   = ojSafeUrl($o['lien_source']);
            $score = $o['score'];
            $m     = $o['match'];
            $left  = ojDaysLeft($o['date_limite']);
            $niv   = $o['niveau_etudes'] !== null ? (JOBS_NIVEAUX[(int)$o['niveau_etudes']] ?? '') : '';
            $ringCls = $score === null ? '' : ($o['eliminated'] ? 'low' : ($score >= JOBS_GOOD_SCORE ? 'good' : ($score >= 50 ? 'mid' : 'low')));
            $search = jobsNorm(($o['titre'] ?? '') . ' ' . ($o['employeur'] ?? '') . ' ' . ($o['lieu'] ?? '') . ' ' . ($o['domaine'] ?? ''));
            $isReco = $hasProfile && !$o['eliminated'] && $score !== null && $score >= JOBS_MIN_SCORE_RECO;
        ?>
        <article class="oj-card<?= $o['eliminated'] ? ' elim' : '' ?>" id="oj-<?= (int)$o['id'] ?>"
                 data-id="<?= (int)$o['id'] ?>" data-tabs="<?= htmlspecialchars(implode(' ', $o['_tabs'])) ?>"
                 data-contrat="<?= htmlspecialchars((string)$o['type_contrat']) ?>" data-search="<?= htmlspecialchars($search) ?>"
                 data-lien="<?= htmlspecialchars($url) ?>" data-reco="<?= $isReco ? 1 : 0 ?>" data-action="<?= htmlspecialchars((string)$o['action']) ?>">
            <?php if ($score !== null): ?>
            <div class="oj-ring <?= $ringCls ?>" style="--p:<?= (int)$score ?>"><span><?= (int)$score ?>%</span></div>
            <?php else: ?>
            <div class="oj-ring none"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg></div>
            <?php endif; ?>

            <div class="oj-body">
                <h3 class="oj-title"><?= htmlspecialchars($o['titre']) ?></h3>
                <div class="oj-meta">
                    <?php if ($o['employeur']): ?><span><?= htmlspecialchars($o['employeur']) ?></span><?php endif; ?>
                    <?php if ($o['lieu']): ?><span>📍 <?= htmlspecialchars($o['lieu']) ?></span><?php endif; ?>
                    <?php if ($o['teletravail']): ?><span class="oj-chip">Télétravail</span><?php endif; ?>
                    <?php if ($o['type_contrat']): ?><span class="oj-chip grey"><?= htmlspecialchars($o['type_contrat']) ?></span><?php endif; ?>
                    <?php if ($niv && (int)$o['niveau_etudes'] > 0): ?><span class="oj-chip grey"><?= htmlspecialchars($niv) ?></span><?php endif; ?>
                    <?php if ($left !== null): ?>
                        <span class="oj-chip <?= $left <= 3 ? 'orange' : 'grey' ?>"><?= $left <= 0 ? 'Dernier jour' : ($left . ' jour' . ($left > 1 ? 's' : '') . ' restant' . ($left > 1 ? 's' : '')) ?></span>
                    <?php endif; ?>
                    <?php if ($o['source_nom']): ?><span class="oj-src">Source : <?= htmlspecialchars($o['source_nom']) ?></span><?php endif; ?>
                </div>

                <?php if ($o['eliminated'] && $m): ?>
                    <div class="oj-why"><span class="oj-chip red">Non compatible</span> <span class="oj-note"><?= htmlspecialchars($m['raison_elim']) ?></span></div>
                <?php elseif ($m): ?>
                    <?php if ($m['raisons'] || $m['manquantes']): ?>
                    <div class="oj-why">
                        <?php foreach (array_slice($m['raisons'], 0, 3) as $r): ?><span class="oj-chip green">✓ <?= htmlspecialchars($r) ?></span><?php endforeach; ?>
                        <?php foreach (array_slice($m['manquantes'], 0, 3) as $r): ?><span class="oj-chip orange">À renforcer : <?= htmlspecialchars($r) ?></span><?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (!empty($o['description'])):
                    $snip = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$o['description']))); ?>
                <p class="oj-snippet"><?= htmlspecialchars(mb_substr($snip, 0, 260)) . (mb_strlen($snip) > 260 ? '…' : '') ?></p>
                <?php endif; ?>

                <?php if ($o['description'] || $m): ?>
                <details class="oj-more">
                    <summary>Voir tous les détails<?= $m ? ' et le calcul' : '' ?></summary>
                    <?php if ($o['description']): ?><p class="oj-desc"><?= nl2br(htmlspecialchars($o['description'])) ?></p><?php endif; ?>
                    <?php if ($m): ?>
                    <div class="oj-crit">
                        <?php foreach ($critLabels as $k => $lab): $c = $m['criteres'][$k]; ?>
                        <div class="oj-crit-row">
                            <span><?= $lab ?></span>
                            <?php if ($c['dispo']): ?>
                                <span class="oj-bar"><i style="width:<?= $c['max'] > 0 ? (int)round($c['pts'] / $c['max'] * 100) : 0 ?>%"></i></span>
                                <span class="oj-pts"><?= rtrim(rtrim(number_format($c['pts'], 1, ',', ''), '0'), ',') ?>/<?= (int)$c['max'] ?></span>
                            <?php else: ?>
                                <span class="oj-na">non comparé (information absente)</span>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                        <div class="oj-note">Fiabilité du calcul : <?= htmlspecialchars($m['confiance']) ?>. Les critères sans information ne font pas baisser le score.</div>
                    </div>
                    <?php endif; ?>
                </details>
                <?php endif; ?>

                <div class="oj-actions">
                    <?php if ($url): ?><button type="button" class="btn-sm primary" onclick="ojApply(<?= (int)$o['id'] ?>)">Postuler sur le site d'origine ↗</button><?php endif; ?>
                    <button type="button" class="btn-sm outline" id="save-<?= (int)$o['id'] ?>" onclick="ojAct(<?= (int)$o['id'] ?>,'save')"><?= $o['action'] === 'enregistre' ? '★ Enregistrée' : '☆ Enregistrer' ?></button>
                    <button type="button" class="btn-sm ghost" id="ign-<?= (int)$o['id'] ?>" onclick="ojAct(<?= (int)$o['id'] ?>,'ignore')"><?= $o['action'] === 'ignore' ? 'Remettre dans ma liste' : 'Masquer' ?></button>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
        </div>

        <div class="oj-empty" id="ojEmpty" style="display:none"></div>

        <?php if ($hasProfile && !empty($advice)): ?>
        <section class="oj-section" id="oj-conseils">
            <h2>Pour améliorer ton profil</h2>
            <p class="oj-section-sub">Ces conseils viennent de ton CV, de tes portfolios et des offres actuellement disponibles.</p>
            <div class="oj-advice">
                <?php foreach ($advice as $a): ?>
                <div class="oj-adv <?= $a['type'] === 'competence' ? 'skill' : '' ?>">
                    <div>
                        <div class="oj-adv-title"><?= htmlspecialchars($a['titre']) ?></div>
                        <div class="oj-adv-text"><?= htmlspecialchars($a['texte']) ?></div>
                    </div>
                    <?php if (!empty($a['lien'])): ?><a class="btn-sm outline" href="<?= BASE_PATH . htmlspecialchars($a['lien']) ?>"><?= $a['lien'] === '/utilisateur/portfolios' ? 'Modifier mon portfolio' : 'Modifier mon CV' ?></a><?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <?php if (!empty($sources)): ?>
        <section class="oj-section">
            <h2>Sites à consulter</h2>
            <p class="oj-section-sub">Sources d'offres suivies par la plateforme. Chaque lien s'ouvre sur le site d'origine.</p>
            <div class="oj-sources">
                <?php foreach ($sources as $s): $su = ojSafeUrl($s['url']); if (!$su) continue; ?>
                <a class="oj-source" href="<?= htmlspecialchars($su) ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($s['nom']) ?> ↗</a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>

</div>

<!-- LOGOUT MODAL -->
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

<script>
const BASE = '<?= BASE_PATH ?>';

function openLogoutModal(){document.getElementById('logoutModal').classList.add('open');}
function closeLogoutModal(){document.getElementById('logoutModal').classList.remove('open');}
document.getElementById('logoutModal').addEventListener('click',function(e){if(e.target===this)closeLogoutModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeLogoutModal();});

(function(){
function refreshNotifBadge(){
    fetch(BASE+'/api/utilisateur/notifications/count',{headers:{'X-Requested-With':'XMLHttpRequest'}})
    .then(function(r){return r.json();})
    .then(function(d){
        var total=d.count||0;
        var badge=document.getElementById('notifBadge');
        if(badge){badge.textContent=total>99?'99+':total;badge.style.display=total>0?'flex':'none';}
        var sb=document.getElementById('supportBadgeSidebar');
        if(sb){var sc=d.support||0;sb.textContent=sc>9?'9+':sc;sb.style.display=sc>0?'flex':'none';}
    }).catch(function(){});
}
(function(){var f=refreshNotifBadge,t=setInterval(function(){if(!document.hidden)f();},15000);document.addEventListener('visibilitychange',function(){if(!document.hidden)f();});})();
})();




// ── OFFRES D'EMPLOI ──
const OJ_API = BASE + '/api/utilisateur/offres-emploi/';
const OJ_DEFAULT_TAB = '<?= $defaultTab ?>';
const OJ_HAS_PROFILE = <?= $hasProfile ? 'true' : 'false' ?>;
let ojCurrentTab = OJ_DEFAULT_TAB;
// Actualisation automatique : nouvelles offres sans recharger la page
if (window.PH_LIVE) {
  PH_LIVE.watch({url: BASE + '/api/offres-emploi/live', every: 8, importEvery: 60});
  document.addEventListener('live:updated', function(){ if (typeof ojFilter === 'function') ojFilter(); });
}

function ojNorm(s){ return (s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''); }

function ojTab(t){
  ojCurrentTab = t;
  document.querySelectorAll('.oj-tab').forEach(function(b){ b.classList.toggle('active', b.dataset.tab === t); });
  ojFilter();
}

function ojFilter(){
  const q = ojNorm(document.getElementById('ojSearch').value.trim());
  const c = document.getElementById('ojContrat').value;
  let shown = 0;
  document.querySelectorAll('#ojList .oj-card').forEach(function(card){
    const tabs = (card.dataset.tabs || '').split(' ');
    const ok = tabs.indexOf(ojCurrentTab) !== -1
      && (!q || (card.dataset.search || '').indexOf(q) !== -1)
      && (!c || card.dataset.contrat === c);
    card.style.display = ok ? '' : 'none';
    if (ok) shown++;
  });
  const empty = document.getElementById('ojEmpty');
  if (shown === 0) {
    let msg = 'Aucune offre ne correspond à ta recherche.';
    if (!q && !c) {
      if (ojCurrentTab === 'reco') msg = 'Aucune offre ne correspond encore assez à ton profil. Consulte l\'onglet « Toutes » ou complète ton CV et ton portfolio avec les conseils ci-dessous.';
      else if (ojCurrentTab === 'enregistrees') msg = 'Tu n\'as enregistré aucune offre pour l\'instant.';
      else if (ojCurrentTab === 'masquees') msg = 'Aucune offre masquée.';
      else msg = 'Aucune offre disponible pour le moment. Reviens bientôt.';
    }
    empty.textContent = msg; empty.style.display = 'block';
  } else empty.style.display = 'none';
}

async function ojPost(action, id){
  const fd = new FormData(); fd.append('offer_id', id);
  const r = await fetch(OJ_API + action, { method:'POST', body: fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} });
  try { return await r.json(); } catch(e){ return {success:false, message:'Réponse invalide.'}; }
}

function ojApply(id){
  const card = document.getElementById('oj-' + id);
  const url = card ? card.dataset.lien : '';
  if (!url) return;
  window.open(url, '_blank', 'noopener');      // ouverture immédiate (évite le blocage des pop-ups)
  ojPost('click', id);                          // comptage du clic, sans attendre
}

function ojUpdateCounts(){
  ['enregistrees','masquees'].forEach(function(t){
    const n = document.querySelectorAll('#ojList .oj-card[data-tabs~="' + t + '"]').length;
    const el = document.getElementById('cnt-' + t); if (el) el.textContent = n;
  });
}

async function ojAct(id, action){
  const j = await ojPost(action, id);
  if (!j.success) { alert(j.message || 'Action impossible.'); return; }
  const card = document.getElementById('oj-' + id);
  const st = j.statut || '';
  card.dataset.action = st;
  const tabs = new Set((card.dataset.tabs || '').split(' ').filter(Boolean));
  tabs.delete('enregistrees'); tabs.delete('masquees');
  if (st === 'ignore') { tabs.delete('toutes'); tabs.delete('reco'); tabs.add('masquees'); }
  else {
    tabs.add('toutes');
    if (st === 'enregistre') tabs.add('enregistrees');
    if (card.dataset.reco === '1') tabs.add('reco');
  }
  card.dataset.tabs = Array.from(tabs).join(' ');
  document.getElementById('save-' + id).textContent = st === 'enregistre' ? '★ Enregistrée' : '☆ Enregistrer';
  document.getElementById('ign-' + id).textContent = st === 'ignore' ? 'Remettre dans ma liste' : 'Masquer';
  ojUpdateCounts();
  ojFilter();
}

ojTab(OJ_DEFAULT_TAB);
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
