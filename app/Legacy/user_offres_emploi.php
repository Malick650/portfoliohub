<?php
// pages/utilisateur/offres_emploi.php — Offres d'emploi adaptées au profil (CV + portfolios)

if (empty($_SESSION['user_id'])) { ph_header('Location: ' . BASE_PATH . '/login'); ph_exit(); }
checkUserStillExists();

$user_id    = (int)$_SESSION['user_id'];
$user_name  = $_SESSION['user_name']  ?? 'Utilisateur';
$user_email = $_SESSION['user_email'] ?? '';

$user_avatar_url   = null;
$user_plan_name    = \App\Services\Billing\PlanService::nomDefaut();
$user_plan_id      = null;
$premium_plan_id   = null;
$premium_plan_nom  = 'Premium';
$nb_notifs_unread  = 0;
$nb_support_unread = 0;
$offers = []; $ojDefaultQ = ''; $ojDefaultPays = 'ALL'; $ojHasProfil = false;
$loadError = '';
$ojSansCv = false;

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
    $user_initials = mb_strtoupper(mb_substr($nameParts[0] ?? 'U', 0, 1) . mb_substr($nameParts[1] ?? '', 0, 1)) ?: 'U';

    if ($user_plan_id) {
        $user_plan_name = \App\Services\Billing\PlanService::nomPour((int) $user_id);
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

    // Aucun CV : la popup d'invitation s'affiche à chaque visite.
    $stmtCv = $pdo->prepare("SELECT COUNT(*) FROM cv WHERE user_id = ?");
    $stmtCv->execute([$user_id]);
    $ojSansCv = (int) $stmtCv->fetchColumn() === 0;

    // ── Recherche d'offres (13/12/2026) : profil tiré de TOUS les CV et portfolios (postes visés, compétences, pays) ──
    //  - champ de recherche vide à l'arrivée : l'onglet « Pour vous » s'ouvre avec les offres qui correspondent au profil ;
    //  - pays par défaut : celui du profil, sinon celui d'où l'utilisateur visite le site, sinon « Tous les pays ».
    $ojProfil = \App\Services\Jobs\JobSearchEngine::profile((int) $user_id);
    $ojDefaultQ = (string) (reset($ojProfil['titres']) ?: '');
    $ojDefaultPays = (empty($ojGuest) ? \App\Services\Opportunites\Classement\LangueOffres::reference((int) $user_id) : null) ?? $ojProfil['pays'] ?? (\App\Services\Jobs\JobSearchEngine::visitorCountry(request()) ?? 'ALL');
    $ojHasProfil = (bool) ($ojProfil['titres'] || $ojProfil['competences']);
    if (!$ojHasProfil) {   // profil de recherche (« Ce que je cherche », recherches, actions) : « Pour vous » s'ouvre aussi
        $ojPr = \App\Services\Opportunites\Apprentissage\ProfilRecherche::charger((int) $user_id);
        $ojHasProfil = $ojPr !== null && count(array_filter($ojPr['poids']['metiers'], fn ($v) => $v['p'] >= 0.5)) > 0;
    }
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
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-adapter-cv.css?v=<?= (int) @filemtime(public_path('css/ph-adapter-cv.css')) ?>">
<script defer src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-adapter-cv.js?v=<?= (int) @filemtime(public_path('js/ph-adapter-cv.js')) ?>"></script>
<script defer src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-partager-offre.js?v=<?= (int) @filemtime(public_path('js/ph-partager-offre.js')) ?>"></script>
<style>
:root {
    --bg:#F4F3FF; --bg-card:#FFFFFF; --sidebar:#12112a; --sidebar-border:rgba(255,255,255,.04);
    --text:#1a1a2c; --text-2:#4a5568; --text-3:#64708a;
    --accent:#173dff; --accent-2:#1230d6;
    --grad:#173dff;
    --grad-soft:rgba(23,61,255,.09);
    --border:rgba(23,61,255,.15); --border-card:rgba(0,0,0,.07);
    --shadow:0 4px 24px rgba(23,61,255,.12); --shadow-lg:0 20px 60px rgba(23,61,255,.2);
    --radius:16px; --radius-sm:10px; --radius-lg:24px;
    --sidebar-w:16.75rem; --header-h:4.25rem;
    --font-display:'Instrument Serif',Georgia,serif; --font-body:'Nunito',sans-serif;
    --ease:cubic-bezier(.4,0,.2,1); --transition:all .25s var(--ease);
    --success:#047857; --success-soft:rgba(34,197,94,.1);
    --warning:#b45309; --warning-soft:rgba(245,158,11,.1);
    --danger:#dc2626;  --danger-soft:rgba(239,68,68,.1);
    --info:#0891b2;    --info-soft:rgba(8,145,178,.1);
    --surface:var(--bg-card);
}
html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:.25rem}
::-webkit-scrollbar-thumb{background:rgba(23,61,255,.2);border-radius:10px}

/* FIXES RESPONSIFS GLOBAUX */
html,body{max-width:100%;overflow-x:hidden}
*,*::before,*::after{box-sizing:border-box}
.main{min-width:0;max-width:100%}

/* ── SIDEBAR ─────────────────────────────────── */





































/* ── MAIN ────────────────────────────────────── */
.main{margin-left:var(--sidebar-w);flex:1;min-height:100vh;display:flex;flex-direction:column;min-width:0;overflow-x:hidden;padding-top:var(--header-h)}
.topbar{height:var(--header-h);background:rgba(244,243,255,.94);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(23,61,255,.1);display:flex;align-items:center;justify-content:space-between;padding:0 2rem;position:fixed;top:0;left:var(--sidebar-w);right:0;z-index:100}
.topbar-left{display:flex;align-items:center;gap:.875rem;min-width:0}
.topbar-title{font-family:var(--font-display);font-size:1.25rem;font-weight:400;font-style:italic;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.875rem;color:var(--text-3);margin-top:.125rem}
.topbar-right{display:flex;align-items:center;gap:.5rem;flex-shrink:0}
.topbar-btn{position:relative;width:2.5rem;height:2.5rem;border-radius:.6875rem;display:flex;align-items:center;justify-content:center;background:var(--bg-card);border:1px solid rgba(23,61,255,.12);color:var(--text-2);transition:var(--transition);text-decoration:none;cursor:pointer}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent-texte, var(--accent))}
.topbar-btn svg{width:1.125rem;height:1.125rem;stroke-width:2;fill:none;stroke:currentColor}
.notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.5rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}

.content{flex:1;padding:1.75rem;max-width:72.5rem;width:100%;box-sizing:border-box;overflow-x:hidden}
.page-header{margin-bottom:1.5rem}
.page-header h1{font-family:var(--font-display);font-size:2rem;font-weight:400;font-style:italic;line-height:1.2;margin-bottom:.375rem}
.page-header h1 span{background:var(--grad);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.page-header p{color:var(--text-3);font-size:.9rem}

/* ── TABS ────────────────────────────────────── */
.tabs-wrap{display:flex;align-items:center;gap:.3125rem;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:.3125rem;margin-bottom:1.25rem;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none}
.tabs-wrap::-webkit-scrollbar{display:none}
.tab-btn{display:flex;align-items:center;gap:.4375rem;padding:.5625rem 1rem;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;color:var(--text-3);transition:all .2s;cursor:pointer;white-space:nowrap;background:transparent;flex-shrink:0;border:none}
.tab-btn svg{width:.875rem;height:.875rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.tab-btn:hover{color:var(--text-2);background:var(--bg)}
.tab-btn.active{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.tab-count{display:inline-flex;background:rgba(255,255,255,.25);color:inherit;font-size:.875rem;font-weight:600;padding:1px .375rem;border-radius:3.125rem;margin-left:1px}
.tab-btn:not(.active) .tab-count{background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent))}

/* ── STATS ───────────────────────────────────── */
.stats-row{display:grid;grid-template-columns:repeat(5,1fr);gap:.875rem;margin-bottom:1.25rem}/* Couleurs distinctes par carte */

/* ── TOOLBAR ─────────────────────────────────── */
.toolbar{display:flex;gap:.625rem;margin-bottom:1rem;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:11.25rem}
.search-wrap svg{position:absolute;left:.6875rem;top:50%;transform:translateY(-50%);width:.9375rem;height:.9375rem;stroke:var(--text-3);fill:none;stroke-width:2;pointer-events:none}
.search-inp{width:100%;padding:.5625rem .75rem .5625rem 2.125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--bg-card);outline:none;transition:border-color .18s}
.search-inp:focus{border-color:var(--accent)}
.fsel{padding:.5625rem .75rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--bg-card);cursor:pointer;outline:none;flex-shrink:0}
.tx-count{font-size:.875rem;color:var(--text-3);font-weight:600;margin-left:auto;white-space:nowrap}

/* ── TABLE desktop ───────────────────────────── */
.table-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;box-shadow:var(--shadow)}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table.tx-table{width:100%;border-collapse:collapse;min-width:42.5rem}
.tx-table th{padding:.625rem .875rem;text-align:left;font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
.tx-table td{padding:.6875rem .875rem;border-bottom:1px solid var(--border);font-size:.875rem;color:var(--text);vertical-align:middle}
.tx-table tr:last-child td{border-bottom:none}
.tx-table tr:hover td{background:rgba(23,61,255,.02)}
.amount{font-family:var(--font-display);font-size:.9375rem;font-weight:400;color:var(--text);white-space:nowrap}
/* Pills de statut avec couleurs distinctes */
.statut-pill{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:600;padding:.1875rem .625rem;border-radius:.5rem}
.statut-pill.success{background:var(--success-soft);color:var(--success)}
.statut-pill.pending{background:var(--warning-soft);color:var(--warning)}
.statut-pill.failed,.statut-pill.cancelled{background:var(--danger-soft);color:var(--danger)}
/* Badges de type */
.type-badge{font-size:.875rem;font-weight:600;padding:.125rem .5625rem;border-radius:.5rem;white-space:nowrap}
.type-badge.cv{background:rgba(8,145,178,.1);color:#0891b2}
.type-badge.portfolio{background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent))}
.type-badge.abonnement{background:rgba(5,150,105,.1);color:#059669}
.empty-tx{text-align:center;padding:2.5rem;color:var(--text-3);font-size:.875rem}
.btn-detail{display:inline-flex;align-items:center;justify-content:center;gap:.3125rem;padding:.3125rem .75rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s;white-space:nowrap}
.btn-detail:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:rgba(23,61,255,.08)}
.btn-detail svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}

/* ── MOBILE CARDS ────────────────────────────── */
.mobile-list{display:none;flex-direction:column;gap:.625rem}
.m-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);padding:.875rem;transition:transform .15s}
.m-card:active{transform:scale(.99)}
.m-card-top{display:flex;align-items:center;gap:.625rem;margin-bottom:.625rem}
.m-card-info{flex:1;min-width:0}
.m-card-type{font-weight:600;font-size:.875rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.m-card-ref{font-size:.875rem;color:var(--text-3);font-family:inherit;font-variant-numeric:tabular-nums;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.m-card-mid{display:flex;align-items:center;justify-content:space-between;margin-bottom:.625rem}
.m-card-amount{font-family:var(--font-display);font-size:1.4rem;font-weight:400;color:var(--text)}
.m-card-foot{display:flex;align-items:center;justify-content:space-between;padding-top:.625rem;border-top:1px solid var(--border)}
.m-card-date{font-size:.875rem;color:var(--text-3);font-weight:600}
.m-card-btn{display:inline-flex;align-items:center;gap:.3125rem;padding:.375rem .875rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s}
.m-card-btn:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.m-card-btn svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2}

/* ── DETAIL MODAL ────────────────────────────── */
.detail-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(6px);z-index:9000;align-items:flex-end;justify-content:center;padding:0}
.detail-overlay.open{display:flex;animation:fadeInM .2s ease}
@keyframes fadeInM{from{opacity:0}to{opacity:1}}
.detail-modal{background:var(--bg-card);width:100%;max-width:32.5rem;border-radius:1.375rem 1.375rem 0 0;max-height:92vh;overflow-y:auto;box-shadow:0 -8px 60px rgba(0,0,0,.25);animation:slideUp .3s cubic-bezier(.4,0,.2,1)}
@keyframes slideUp{from{transform:translateY(100%)}to{transform:translateY(0)}}
.detail-handle{width:2.5rem;height:.25rem;background:var(--border);border-radius:.25rem;margin:.75rem auto 0}
.detail-header{padding:1rem 1.25rem .875rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between}
.detail-title{font-family:var(--font-display);font-size:1.0625rem;font-weight:400;color:var(--text)}
.detail-close{width:2.125rem;height:2.125rem;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s;flex-shrink:0}
.detail-close:hover{background:var(--danger-soft);color:var(--danger)}
.detail-close svg{width:1rem;height:1rem;stroke:currentColor;fill:none;stroke-width:2.5}
.detail-body{padding:1.25rem}
/* Amount hero — couleur selon statut */
.detail-amount-hero{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.25rem;background:var(--bg);border:1px solid var(--border);border-radius:var(--radius);margin-bottom:1rem}
.detail-amount-hero.s-success{background:rgba(5,150,105,.06);border-color:rgba(5,150,105,.2)}
.detail-amount-hero.s-pending{background:rgba(217,119,6,.06);border-color:rgba(217,119,6,.2)}
.detail-amount-hero.s-failed{background:rgba(220,38,38,.06);border-color:rgba(220,38,38,.2)}
.detail-amount-val{font-family:var(--font-display);font-size:2rem;font-weight:400;color:var(--text);line-height:1}
.detail-amount-devise{font-size:.875rem;color:var(--text-3);font-weight:600;margin-top:.25rem}
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:.625rem;margin-bottom:1rem}
.detail-item{background:var(--bg);border-radius:var(--radius-sm);padding:.75rem .875rem}
.detail-item.full{grid-column:1/-1}
.detail-lbl{font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;margin-bottom:.3125rem}
.detail-val{font-size:.875rem;font-weight:600;color:var(--text);word-break:break-all}
.detail-val.mono{font-family:inherit;font-variant-numeric:tabular-nums;font-size:.875rem;color:var(--text-2);word-break:break-all}
.detail-val.muted{color:var(--text-3);font-weight:600}

/* ── LOGOUT MODAL ────────────────────────────── */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeInLM .2s ease}
@keyframes fadeInLM{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:var(--radius-lg);padding:2.25rem 2rem;max-width:25rem;width:calc(100% - 2rem);text-align:center;box-shadow:var(--shadow-lg);animation:popUpLM .25s ease}
@keyframes popUpLM{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-icon{width:3.75rem;height:3.75rem;border-radius:1.125rem;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 1.125rem}
.modal-icon svg{width:1.625rem;height:1.625rem;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.4rem;font-weight:600;color:var(--text);margin-bottom:.5rem}
.modal-sub{font-size:.88rem;color:var(--text-3);line-height:1.65;margin-bottom:1.5rem}
.modal-actions{display:flex;gap:.625rem}
.modal-actions .btn-sm{flex:1;justify-content:center}
.btn-sm{display:inline-flex;align-items:center;gap:.375rem;padding:.5rem 1rem;border-radius:.5rem;font-size:.875rem;font-weight:600;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;white-space:nowrap}
.btn-sm.outline{background:var(--bg-card);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(23,61,255,.3);color:var(--accent-texte, var(--accent))}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c;transform:none}
.btn-sm svg{width:.8125rem;height:.8125rem}

/* ── RESPONSIVE ──────────────────────────────── */
@media(min-width:640px){
    .detail-overlay{align-items:center;padding:1rem}
    .detail-modal{border-radius:1.25rem;max-height:88vh}
    @keyframes slideUp{from{transform:scale(.94);opacity:0}to{transform:scale(1);opacity:1}}
    .detail-handle{display:none}
}
@media(max-width:1200px){.stats-row{grid-template-columns:repeat(3,1fr)}}
@media(max-width:900px){.toolbar{flex-direction:column;align-items:stretch}.search-wrap{max-width:none}.fsel{width:100%}.tx-count{margin-left:0}.stats-row{grid-template-columns:repeat(3,1fr)}}
/* Sidebar responsive — doit être avant le masquage de la table */
@media(max-width:1024px){
    
    
    .main{margin-left:0}
    .topbar{left:0!important;right:0!important;padding:0 1.125rem;}
    
}
@media(max-width:768px){
    
    
    .main{margin-left:0}
    .topbar{left:0!important;right:0!important;padding:0 .875rem;}
    
    .content{padding:1rem}
    /* Masquer la table et afficher les cards mobiles dès 768px */
    .table-card{display:none}
    .mobile-list{display:flex}
    .stats-row{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:480px){
    .stats-row{grid-template-columns:1fr 1fr}
    .detail-grid{grid-template-columns:1fr}
    .content{padding:.75rem}
    .page-header h1{font-size:1.5rem}
    .m-card{padding:.75rem}
}







/* ── OFFRES D'EMPLOI ── */
.oj-t-court{display:none}
@media(max-width:768px){.oj-t-long{display:none}.oj-t-court{display:inline}}
.oj-content{max-width:100%!important}
.btn-sm.primary{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-sm.ghost{background:transparent;color:var(--text-3);border:1.5px solid transparent}
.btn-sm.ghost:hover{color:var(--danger)}
.oj-alert.err{background:var(--danger-soft);color:var(--danger);padding:.75rem 1rem;border-radius:var(--radius-sm);margin-bottom:1rem;font-weight:600;font-size:.88rem}
.oj-banner{display:flex;gap:1rem;align-items:center;justify-content:space-between;flex-wrap:wrap;background:var(--grad-soft);border:1px solid var(--border);border-radius:var(--radius);padding:1rem 1.125rem;margin-bottom:1.125rem;font-size:.92rem}
.oj-banner-sub{color:var(--text-2);font-size:.875rem;margin-top:.25rem;line-height:1.5}
.oj-banner-actions{display:flex;gap:.5rem;flex-wrap:wrap}
.oj-summary{display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.875rem}
.oj-pill{display:inline-flex;align-items:center;padding:.375rem .8125rem;border-radius:.5rem;background:var(--bg-card);border:1px solid var(--border-card);font-size:.875rem;font-weight:600;color:var(--text-2)}
.oj-pill.link{color:var(--accent-texte, var(--accent));border-color:var(--border)}
.oj-tabs{display:flex;gap:.375rem;flex-wrap:wrap;margin-bottom:.75rem}
.oj-tab{padding:.5625rem 1rem;border-radius:.5rem;background:var(--bg-card);border:1.5px solid var(--border-card);font-size:.875rem;font-weight:600;color:var(--text-2)}
.oj-tab b{margin-left:.3125rem;font-weight:600;color:var(--text-3)}
.oj-tab.active{background:var(--grad);color:#fff;border-color:transparent}
.oj-tab.active b{color:rgba(255,255,255,.85)}
.oj-toolbar{display:flex;gap:.625rem;flex-wrap:wrap;margin-bottom:1rem}
.oj-toolbar input,.oj-toolbar select{padding:.625rem .875rem;border:1.5px solid var(--border-card);border-radius:var(--radius-sm);background:var(--bg-card);font-family:var(--font-body);font-size:.875rem;color:var(--text);outline:none}
.oj-toolbar input{flex:1;min-width:12.5rem}
.oj-toolbar input:focus,.oj-toolbar select:focus{border-color:var(--accent)}
.oj-card{display:flex;gap:1rem;align-items:flex-start;background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);padding:1rem 1.125rem;margin-bottom:.75rem;width:100%}
.oj-card.elim{opacity:.7}
.oj-ring{--c:#173dff;flex:0 0 3.625rem;width:3.625rem;height:3.625rem;border-radius:50%;background:conic-gradient(var(--c) calc(var(--p)*1%),#ececf6 0);display:flex;align-items:center;justify-content:center;position:relative}
.oj-ring::before{content:'';position:absolute;inset:.375rem;border-radius:50%;background:var(--bg-card)}
.oj-ring span{position:relative;font-size:.875rem;font-weight:600;color:var(--text)}
.oj-ring.good{--c:#16a34a}.oj-ring.mid{--c:#173dff}.oj-ring.low{--c:#f59e0b}
.oj-ring.none{background:var(--grad-soft);color:var(--accent-texte, var(--accent))}.oj-ring.none::before{display:none}.oj-ring.none svg{width:1.5rem;height:1.5rem;position:relative}
.oj-body{flex:1;min-width:0}
.oj-title{font-size:1.02rem;font-weight:600;line-height:1.35;word-break:break-word}
.oj-meta{display:flex;flex-wrap:wrap;gap:.375rem .75rem;margin-top:.375rem;font-size:.875rem;color:var(--text-2);align-items:center}
.oj-src{color:var(--text-3);font-size:.875rem}
.oj-chip{display:inline-flex;align-items:center;padding:.1875rem .625rem;border-radius:.5rem;font-size:.875rem;font-weight:600;background:rgba(23,61,255,.1);color:var(--accent-texte, var(--accent));line-height:1.35}
.oj-chip.green{background:var(--success-soft);color:var(--success)}
.oj-chip.orange{background:var(--warning-soft);color:var(--warning)}
.oj-chip.red{background:var(--danger-soft);color:var(--danger)}
.oj-chip.grey{background:rgba(0,0,0,.05);color:var(--text-2)}
.oj-why{display:flex;flex-wrap:wrap;gap:.375rem;margin-top:.625rem;align-items:center}
.oj-note{font-size:.875rem;color:var(--text-3);line-height:1.5}
.oj-more{margin-top:.625rem}
.oj-more summary{cursor:pointer;font-size:.875rem;font-weight:600;color:var(--accent-texte, var(--accent));list-style:none}
.oj-more summary::-webkit-details-marker{display:none}
.oj-desc{margin:.625rem 0;font-size:.875rem;color:var(--text-2);line-height:1.6}
.oj-crit{margin-top:.625rem;display:grid;gap:.4375rem}
.oj-crit-row{display:grid;grid-template-columns:minmax(7.5rem,13.125rem) 1fr auto;gap:.625rem;align-items:center;font-size:.875rem;color:var(--text-2)}
.oj-bar{height:.4375rem;background:#ececf6;border-radius:.5rem;overflow:hidden}
.oj-bar i{display:block;height:100%;background:var(--grad);border-radius:.5rem}
.oj-pts{font-weight:600;color:var(--text);font-size:.875rem;min-width:2.75rem;text-align:right}
.oj-na{grid-column:2/4;color:var(--text-3);font-size:.875rem}
.oj-actions{display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.875rem}
.oj-empty{text-align:center;color:var(--text-3);padding:2.25rem .75rem;font-size:.92rem;line-height:1.6;background:var(--bg-card);border:1px dashed var(--border);border-radius:var(--radius)}
.oj-section{margin-top:1.875rem}
.oj-section h2{font-family:var(--font-display);font-style:italic;font-weight:400;font-size:1.5rem}
.oj-section-sub{color:var(--text-3);font-size:.875rem;margin:.25rem 0 .875rem}
.oj-advice{display:grid;gap:.625rem}
.oj-adv{display:flex;gap:.875rem;align-items:center;justify-content:space-between;flex-wrap:wrap;background:var(--bg-card);border:1px solid var(--border-card);border-left:4px solid var(--warning);border-radius:var(--radius-sm);padding:.875rem 1rem}
.oj-adv.skill{border-left-color:var(--accent)}
.oj-adv-title{font-weight:600;font-size:.92rem}
.oj-adv-text{font-size:.875rem;color:var(--text-2);line-height:1.55;margin-top:.1875rem}
.oj-sources{display:flex;gap:.5rem;flex-wrap:wrap}
.oj-source{padding:.5625rem .9375rem;border-radius:.5rem;background:var(--bg-card);border:1.5px solid var(--border);font-size:.875rem;font-weight:600;color:var(--accent-texte, var(--accent))}
@media(max-width:640px){
  .oj-content{padding:.875rem .75rem!important}
  .oj-card{flex-direction:column;gap:.625rem;padding:.875rem .75rem}
  .oj-ring{flex-basis:auto}
  .oj-crit-row{grid-template-columns:1fr auto}
  .oj-bar{grid-column:1/-1;order:3}
  .oj-actions .btn-sm{flex:1;justify-content:center}
}
/* ── Mobile & lisibilité (v44) ── */
body{margin:0}
.oj-snippet{margin-top:.5rem;font-size:.875rem;color:var(--text-2);line-height:1.55;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word}
.oj-more summary{display:flex;align-items:center;justify-content:center;gap:.5rem;margin-top:.75rem;padding:.6875rem .875rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);background:var(--grad-soft);font-size:.875rem;font-weight:600;color:var(--accent-texte, var(--accent));cursor:pointer}
.oj-more summary::after{content:'\25BE';font-size:.9rem}
.oj-more[open] summary::after{content:'\25B4'}
.oj-desc{white-space:normal;word-break:break-word}
.oj-tabs::-webkit-scrollbar{display:none}
@media(max-width:640px){
  .oj-tabs{flex-wrap:nowrap;overflow-x:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none;margin:0 -.75rem .75rem;padding:.125rem .75rem .375rem}
  .oj-tab{flex:0 0 auto;white-space:nowrap;padding:.5625rem .875rem}
  .oj-toolbar input,.oj-toolbar select{flex:1 1 100%;min-width:0;width:100%}
  .page-header{margin-bottom:1rem}
  .page-header h1{font-size:1.6rem}
  .page-header p{font-size:.875rem}
  .oj-card{display:grid;grid-template-columns:3rem minmax(0,1fr);column-gap:.75rem;row-gap:0;align-items:start;padding:.875rem .75rem}
  .oj-body{display:contents}
  .oj-ring{width:3rem;height:3rem;flex-basis:3rem}
  .oj-ring::before{inset:.3125rem}
  .oj-ring span{font-size:.875rem}
  .oj-title{font-size:.98rem;align-self:center}
  .oj-meta,.oj-why,.oj-snippet,.oj-more,.oj-actions{grid-column:1/-1}
  .oj-meta{margin-top:.625rem}
  .oj-actions .btn-sm.primary{flex:1 1 100%;justify-content:center;padding:.75rem .875rem}
  .oj-actions .btn-sm{flex:1 1 calc(50% - .25rem);justify-content:center}
  .oj-crit-row{grid-template-columns:1fr auto;gap:.375rem .625rem}
  .oj-crit-row > span:first-child{grid-column:1/-1;font-weight:600}
  .oj-bar{grid-column:1;order:0}
}
</style>
<style>
/* ── Recherche d'offres ── */
.oj-content{max-width:67.5rem}
.js-form{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr) auto;gap:.875rem;align-items:end;margin:0 0 .875rem}
/* Formulaire collant : il vient se coller sous la barre du haut quand on fait défiler la page (13/12/2026).
   overflow-x:clip (au lieu de hidden) sur les conteneurs : « hidden » empêche position:sticky de fonctionner. */
@supports (overflow:clip){.main,.content.oj-content{overflow-x:clip}body{overflow:visible;overflow-x:clip}}   /* body en « auto » devenait sa propre zone de défilement : plus rien ne collait */
.js-form{position:sticky;top:var(--header-h,4.25rem);z-index:60;margin:0 -1.75rem .875rem;padding:.75rem 1.75rem;background:var(--bg,#f4f3ff);transition:box-shadow .15s}
.js-form.is-stuck{box-shadow:0 1px 0 rgba(16,24,40,.08),0 6px 12px -8px rgba(16,24,40,.18)}
html[data-theme="dark"] .js-form{background:#000}
html[data-theme="dark"] .js-form.is-stuck{box-shadow:0 1px 0 rgba(255,255,255,.08)}
.js-cats{display:inline-flex;gap:.125rem;margin:0 0 .25rem;padding:.1875rem;border:1px solid #e3e3ea;border-radius:.5rem;background:#fff}
.js-cats button{padding:.4375rem 1rem;border:0;border-radius:.375rem;background:transparent;font:inherit;font-size:.88rem;font-weight:600;color:#4b5563;cursor:pointer}
.js-cats button:hover{color:#1f2430;background:#f3f4f6}
.js-cats button.on{background:#173dff;color:#fff}
.js-cats button:focus-visible{outline:2px solid #173dff;outline-offset:2px}
html[data-theme="dark"] .js-cats{background:#0b0b0d;border-color:rgba(255,255,255,.14)}
html[data-theme="dark"] .js-cats button{color:#a1a1aa}html[data-theme="dark"] .js-cats button:hover{color:#fff;background:rgba(255,255,255,.06)}
html[data-theme="dark"] .js-cats button.on{background:#173dff;color:#fff}
.js-f{display:flex;flex-direction:column;gap:.4375rem;font-size:.875rem;font-weight:600;color:var(--text,#1f2430)}
.js-f input{height:2.75rem;padding:0 .8125rem;border:1px solid #e3e3ea;border-radius:.375rem;background:#fff;font:inherit;font-size:.92rem;font-weight:400;color:#1f2430;outline:none}
.js-f input:focus{border-color:#1f4fff;box-shadow:0 0 0 3px rgba(31,79,255,.12)}
.js-go{height:2.75rem;padding:0 2.125rem;border:0;border-radius:.375rem;background:#1f4fff;color:#fff;font:inherit;font-weight:600;font-size:.92rem;cursor:pointer}
.js-go:hover{background:#1a43dd}
.js-filters{display:flex;flex-wrap:wrap;gap:.375rem 1.125rem;align-items:center;margin:0 0 .875rem}
.js-chip[hidden]{display:none!important}.js-chip{position:relative;display:inline-flex;align-items:center;gap:.375rem;padding:.25rem .125rem;border:0;background:none;font:inherit;font-size:.875rem;font-weight:600;color:#1f2430;cursor:pointer}
.js-chip svg{width:1rem;height:1rem;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round;flex:0 0 auto}
.js-chip select{appearance:none;-webkit-appearance:none;border:0;background:transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231f2430' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E") no-repeat right center/14px;padding:0 1.25rem 0 0;font:inherit;font-weight:600;color:inherit;cursor:pointer;outline:none}
.js-paystxt{width:11.5em;min-width:0;border:0;border-bottom:1px dashed currentColor;background:transparent;padding:1px 0;font:inherit;font-weight:600;color:inherit;outline:none;cursor:text}
.js-paystxt:focus{border-bottom-style:solid;border-bottom-color:#1f4fff}.js-paystxt.is-bad{border-bottom-color:#dc2626;color:#dc2626}
.js-tabs{display:flex;gap:.375rem;margin:0 0 .75rem}.js-tabs button{padding:.4375rem .875rem;border:1px solid var(--border-card,#e5e7eb);border-radius:.5rem;background:transparent;font:inherit;font-size:.875rem;font-weight:600;color:inherit;cursor:pointer}
.js-tabs button.on{background:#1f4fff;border-color:#1f4fff;color:#fff}
.js-match{margin:.1875rem 0 0;font-size:.875rem;font-weight:600;color:#1f4fff}html[data-theme="dark"] .js-match{color:#8ea2ff}
.js-sugg{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;margin:.625rem 0 0;font-size:.875rem}.js-sugg button{padding:.375rem .75rem;border:1px solid #1f4fff;border-radius:.5rem;background:transparent;color:#1f4fff;font:inherit;font-weight:600;cursor:pointer}.js-sugg button:hover{background:#1f4fff;color:#fff}
html[data-theme="dark"] .js-sugg button{border-color:#8ea2ff;color:#8ea2ff}
.js-top{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;margin:.5rem 0 .25rem;font-size:.875rem;color:var(--text-2,#555)}.js-top[hidden]{display:none}.js-top button{padding:.3125rem .6875rem;border:1px solid var(--border,#ddd);border-radius:.625rem;background:transparent;color:inherit;font:inherit;cursor:pointer}.js-top button small{opacity:.7;margin-left:.1875rem}.js-top button:hover{border-color:#1f4fff;color:#1f4fff}
.js-plan{margin:.5rem 0 .25rem;padding:.625rem .875rem;border:1px solid rgba(31,79,255,.25);border-radius:.625rem;background:rgba(31,79,255,.06);font-size:.875rem;color:var(--text,#1a1a2e)}.js-plan[hidden]{display:none}.js-plan a{color:#1f4fff;font-weight:600;text-decoration:none;margin-left:.25rem}html[data-theme="dark"] .js-plan{background:rgba(125,147,255,.08);border-color:rgba(125,147,255,.3);color:#e9e9ee}html[data-theme="dark"] .js-plan a{color:#9fb0ff}
.js-match b{font-weight:600}
/* ═══ En-tête de la recherche (19/12/2026, D-048) : un seul bloc collant, une seule couleur d'accent (bleu), filtres sur une ligne ═══ */
.js-form{position:static;margin:0;padding:0;background:none;box-shadow:none!important;grid-template-columns:minmax(0,1.35fr) minmax(0,1fr) minmax(0,1fr) auto;gap:.75rem}
.js-head{position:sticky;top:var(--header-h,4.25rem);z-index:60;margin:0 -1.75rem 1rem;padding:.875rem 1.75rem .875rem;background:var(--bg,#f4f3ff);display:flex;flex-direction:column;gap:.75rem;transition:box-shadow .15s}
.js-head.is-stuck{box-shadow:0 1px 0 rgba(16,24,40,.08),0 6px 12px -8px rgba(16,24,40,.18)}
html[data-theme="dark"] .js-head{background:#000}html[data-theme="dark"] .js-head.is-stuck{box-shadow:0 1px 0 rgba(255,255,255,.08)}
.js-cats{align-self:flex-start;margin:0}
.js-f>span small{font-size:.875rem;font-weight:400;opacity:.85}
.js-compris{margin:0 0 .5rem;font-size:.875rem;color:var(--text-2,#4b5563)}
.js-f>span{font-size:.875rem;font-weight:600;color:var(--text-2,#4b5563)}
html[data-theme="dark"] .js-f>span{color:#a1a1aa}
.js-combo{position:relative}
.js-f .js-paystxt,.js-paystxt{width:100%;height:2.75rem;padding:0 2.125rem 0 .8125rem;border:1px solid #e3e3ea;border-radius:.375rem;background:#fff;font:inherit;font-size:.92rem;font-weight:400;color:#1f2430;cursor:pointer}
.js-paystxt:focus{border-color:#1f4fff;border-bottom-style:solid;box-shadow:0 0 0 3px rgba(31,79,255,.12);cursor:text}
.js-paystxt.is-bad{border-color:#dc2626;color:inherit}
.js-combo-ch{position:absolute;right:.6875rem;top:50%;width:1rem;height:1rem;margin-top:-.5rem;fill:none;stroke:#6b7280;stroke-width:2;pointer-events:none}
.js-combo-pop{position:absolute;left:0;right:0;top:calc(100% + .25rem);z-index:80;max-height:18.75rem;overflow-y:auto;margin:0;padding:.25rem;list-style:none;border:1px solid #e3e3ea;border-radius:.5rem;background:#fff;box-shadow:0 12px 32px rgba(16,24,40,.14)}
.js-combo-pop[hidden]{display:none}
.js-combo-pop li{padding:.5rem .625rem;border-radius:.375rem;font-size:.9rem;cursor:pointer;color:#1f2430}
.js-combo-pop li.is-act,.js-combo-pop li:hover{background:#eef1ff;color:#1f4fff}
.js-combo-pop li[aria-selected="true"]{font-weight:600;color:#1f4fff}
.js-combo-pop .js-combo-sep{padding:.5rem .625rem .25rem;font-size:.875rem;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#9ca3af;cursor:default;background:none!important}
.js-combo-pop .js-combo-vide{color:#6b7280;cursor:default;background:none!important}
html[data-theme="dark"] .js-paystxt{background:#0b0b0d;border-color:rgba(255,255,255,.14);color:#f4f4f5}
html[data-theme="dark"] .js-combo-pop{background:#17171c;border-color:rgba(255,255,255,.12);box-shadow:0 12px 32px rgba(0,0,0,.6)}
html[data-theme="dark"] .js-combo-pop li{color:#e4e4e7}html[data-theme="dark"] .js-combo-pop li.is-act,html[data-theme="dark"] .js-combo-pop li:hover{background:rgba(125,147,255,.12);color:#c7d0ff}
html[data-theme="dark"] .js-combo-pop li[aria-selected="true"]{color:#9fb0ff}
.js-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.625rem 1.125rem;margin:0 0 .625rem}
.js-bar .js-tabs{margin:0}.js-bar .js-tabs .js-tab-pr{margin-left:0}
.js-bar .js-filters{margin:0;gap:.25rem 1rem}
.js-bar .js-savedbtn{margin-left:0}
.js-sugrow{display:flex;align-items:center;gap:.375rem .875rem;margin:0 0 .75rem;overflow-x:auto;scrollbar-width:none;white-space:nowrap}
.js-sugrow::-webkit-scrollbar{display:none}
.js-sugrow:empty,.js-sugrow:not(:has(> :not([hidden]))){display:none}
.js-sugrow{flex-wrap:wrap}.js-sugrow .js-recent{flex:1 1 100%;min-width:0;white-space:normal;flex-wrap:wrap;margin:0;font-size:.875rem;color:var(--text-2,#6b7280)}.js-sugrow .js-recent button{max-width:none}
.js-sugrow .js-top{flex-wrap:nowrap;margin:0;font-size:.875rem;color:var(--text-2,#6b7280)}
.js-sugrow .js-top button,.js-sugrow .js-recent button{padding:.25rem .625rem;border:1px solid #e3e3ea;border-radius:.375rem;background:transparent;color:inherit;font-size:.875rem}
.js-sugrow .js-top button:hover,.js-sugrow .js-recent button:hover{border-color:#1f4fff;color:#1f4fff}
.js-sugrow .js-top button small{color:#1f4fff;opacity:1}
html[data-theme="dark"] .js-sugrow .js-top button,html[data-theme="dark"] .js-sugrow .js-recent button{border-color:#3a3f4b}
html[data-theme="dark"] .js-sugrow .js-top button small{color:#9fb0ff}
.js-horspays{display:flex;flex-wrap:wrap;align-items:center;gap:.625rem;padding:.875rem 1rem;border:1px solid rgba(31,79,255,.25);border-radius:.625rem;background:rgba(31,79,255,.05);font-size:.9rem}
.js-ailleurs{margin:1.125rem 0 .5rem;font-size:.875rem;font-weight:600;color:var(--ph-text-2,#475569)}html[data-theme="dark"] .js-ailleurs{color:#b8c0d9}
.js-horspays button{padding:.4375rem .875rem;border:0;border-radius:.375rem;background:#1f4fff;color:#fff;font:inherit;font-weight:600;cursor:pointer}
html[data-theme="dark"] .js-horspays{background:rgba(125,147,255,.08);border-color:rgba(125,147,255,.3)}
@media (max-width:1100px){.js-form{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.js-form .js-go{grid-column:1/-1}}
@media (max-width:640px){.js-head{margin:0 -1rem .875rem;padding:.625rem 1rem;gap:.625rem}.js-cats{align-self:stretch;display:flex}.js-cats button{flex:1;padding:.4375rem .375rem}
  .js-bar{flex-direction:column;align-items:stretch}.js-bar .js-tabs{overflow-x:auto;scrollbar-width:none}.js-bar .js-tabs button{flex:0 0 auto;white-space:nowrap;padding:.4375rem .6875rem}.js-bar .js-filters{overflow-x:auto;flex-wrap:nowrap;white-space:nowrap;scrollbar-width:none}}
.js-savedbtn{margin-left:auto}
.js-savedbtn.on{color:#1f4fff}.js-savedbtn.on svg{fill:currentColor}
.js-recent{display:flex;flex-wrap:wrap;align-items:center;gap:.375rem;margin:0 0 .625rem;font-size:.875rem;color:#6b7280}.js-recent button{padding:.25rem .625rem;border:1px solid #e3e3ea;border-radius:.625rem;background:#fff;font:inherit;color:#1f2430;cursor:pointer;max-width:13.75rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.js-recent button:hover{border-color:#1f4fff;color:#1f4fff}.js-recent .js-recent-x{border:0;background:transparent;color:#6b7280;text-decoration:underline}
html[data-theme="dark"] .js-recent button{background:transparent;border-color:#3a3f4b;color:inherit}
/* « Ce que je cherche » (profil de recherche modifiable), « Nouveau depuis ta dernière visite », suggestion (lot 5) */
.js-tabs .js-tab-pr{margin-left:auto;font-weight:500}
/* « Ce que je cherche » (D-051) : une ligne par réglage, libellé + explication à gauche, champ à droite */
.js-pr{border:1px solid var(--border-card,#e5e7eb);border-radius:.75rem;margin:0 0 .875rem;background:var(--bg-card,#fff);font-size:.875rem;overflow:hidden}
.js-pr:not([hidden])~*,:has(>.js-pr:not([hidden]))>.js-sugrow{display:none!important}
.js-pr-h{padding:1rem 1.125rem .875rem;border-bottom:1px solid var(--border-card,#e5e7eb)}
.js-pr h3{margin:0 0 .25rem;font-size:1rem;font-weight:600}.js-pr-h p{margin:0;font-size:.875rem;line-height:1.5;color:#6b7280}
.js-pr-load{margin:0;padding:1.125rem;font-size:.875rem;color:#6b7280}
.js-pr-l{display:grid;grid-template-columns:minmax(10rem,14.375rem) 1fr;gap:.375rem 1.5rem;align-items:start;padding:.875rem 1.125rem;border-bottom:1px solid var(--border-card,#eef0f4)}
.js-pr-k b{display:block;font-size:.875rem;font-weight:600}.js-pr-k small{display:block;margin-top:.125rem;font-size:.875rem;line-height:1.4;color:#6b7280}
.js-pr-c{min-width:0;display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;min-height:2.125rem}
.js-pr-chip{display:inline-flex;align-items:center;gap:.375rem;height:2rem;padding:0 .375rem 0 .75rem;border-radius:.5rem;background:#eef2ff;color:#1f2a5a;font-size:.875rem;font-weight:500}
.js-pr-chip button{width:1.25rem;height:1.25rem;border:0;border-radius:.375rem;background:transparent;color:inherit;cursor:pointer;font-size:1rem;line-height:1;padding:0}
.js-pr-chip button:hover{background:rgba(31,79,255,.14)}
.js-pr-c input[type=text]{height:2rem;border:1px dashed #c9cdd8;border-radius:.5rem;padding:0 .75rem;font:inherit;font-size:.875rem;min-width:11.875rem;flex:0 1 15rem;background:transparent;color:inherit}
.js-pr-c input[type=text]:focus{outline:none;border-style:solid;border-color:#1f4fff;box-shadow:0 0 0 3px rgba(31,79,255,.15)}
.js-pr-pill{position:relative;display:inline-flex;cursor:pointer}
.js-pr-pill input{position:absolute;opacity:0;width:1px;height:1px}
.js-pr-pill span{display:inline-flex;align-items:center;height:2rem;padding:0 .875rem;border:1px solid #d6d9e3;border-radius:.5rem;font-size:.875rem;font-weight:500}
.js-pr-pill input:checked+span{background:#1f4fff;border-color:#1f4fff;color:#fff}
.js-pr-pill input:focus-visible+span{outline:2px solid #1f4fff;outline-offset:2px}
.js-pr-o{display:flex;flex-direction:column;gap:.625rem}
.js-pr-sw{position:relative;display:flex;align-items:flex-start;gap:.625rem;cursor:pointer;font-size:.875rem;line-height:1.4}
.js-pr-sw input{position:absolute;opacity:0;width:1px;height:1px}
.js-pr-sw i{flex:0 0 auto;position:relative;width:2.125rem;height:1.25rem;margin-top:0;border-radius:999px;background:#cfd3dc;transition:background .15s}
.js-pr-sw i::after{content:"";position:absolute;top:.125rem;left:.125rem;width:1rem;height:1rem;border-radius:50%;background:#fff;transition:transform .15s}
.js-pr-sw input:checked+i{background:#1f4fff}.js-pr-sw input:checked+i::after{transform:translateX(14px)}
.js-pr-sw input:focus-visible+i{outline:2px solid #1f4fff;outline-offset:2px}
.js-pr-a{display:flex;gap:.5rem;justify-content:flex-end;align-items:center;flex-wrap:wrap;padding:.75rem 1.125rem;background:rgba(127,127,140,.06)}
.js-pr-a button{height:2.25rem;padding:0 1rem;border-radius:.5rem;font:inherit;font-size:.875rem;font-weight:600;cursor:pointer;border:1px solid #1f4fff;background:#1f4fff;color:#fff}
.js-pr-a button.js-pr-v{background:transparent;color:inherit;border-color:#d6d9e3}.js-pr-m{margin-right:auto;font-size:.875rem;color:#16a34a}
@media(max-width:700px){.js-pr-l{grid-template-columns:1fr}.js-pr-c input[type=text]{flex:1 1 100%}}
html[data-theme="dark"] .js-pr-h,html[data-theme="dark"] .js-pr-l{border-color:#2d313b}html[data-theme="dark"] .js-pr-chip{background:#26304d;color:#dbe3ff}
html[data-theme="dark"] .js-pr-pill span,html[data-theme="dark"] .js-pr-a button.js-pr-v{border-color:#3a3f4b}html[data-theme="dark"] .js-pr-c input[type=text]{border-color:#4a4f5c}html[data-theme="dark"] .js-pr-sw i{background:#4a4f5c}
.js-hr{display:inline-flex;align-items:stretch;flex:0 0 auto;max-width:100%;border:1px solid var(--border-card,#e3e3ea);border-radius:.5rem;overflow:hidden}
html body .js-sugrow .js-recent .js-recent-l .js-hr button,.js-pr .js-hr button{flex:0 1 auto;min-width:0;min-height:2.125rem;margin:0;border:0;border-radius:0;background:transparent;color:inherit;font:inherit;font-size:.875rem;cursor:pointer;padding:.25rem .25rem .25rem .75rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;text-align:left}
html body .js-sugrow .js-recent .js-recent-l .js-hr button[data-hx],.js-pr .js-hr button[data-hx]{flex:0 0 2.25rem;padding:0;text-align:center;font-size:1.125rem;line-height:1;opacity:.7}
html body .js-sugrow .js-recent .js-recent-l .js-hr button:hover,.js-pr .js-hr button:hover{background:rgba(31,79,255,.08);color:#1f4fff;opacity:1}
.js-pr-vide{color:var(--text-2,#6b7280)}html[data-theme="dark"] .js-hr{border-color:#3a3f4b}
.js-inv{margin:auto;border:1px solid var(--border-card,#e5e7eb);border-radius:1rem;padding:1.375rem;width:calc(100% - 2rem);max-width:26rem;max-height:calc(100dvh - 2rem);overflow:auto;background:var(--bg-card,#fff);color:var(--text-1,inherit);font-size:.9375rem;line-height:1.5}
.js-inv::backdrop{background:rgba(0,0,0,.6)}.js-inv h2{margin:0 0 .5rem;font-size:1.1875rem;font-weight:600;color:inherit}.js-inv p{margin:0 0 .75rem}
.js-inv ul{list-style:none;margin:0 0 .875rem;padding:0}.js-inv li{padding:.625rem 0;border-top:1px solid var(--border-card,#e5e7eb)}.js-inv li b,.js-inv li span{display:block}.js-inv li b{font-weight:600}.js-inv li span{color:var(--text-2,#5b6170);font-size:.875rem}
.js-inv button{display:block;width:100%;min-height:2.875rem;border:0;border-radius:.625rem;font:inherit;font-weight:600;cursor:pointer}.js-inv [data-oui]{background:#1f4fff;color:#fff}.js-inv [data-non]{margin-top:.375rem;background:none;color:var(--text-2,#5b6170);font-weight:500}
html[data-theme="dark"] .js-inv{border-color:#2d313b}html[data-theme="dark"] .js-inv li{border-color:#2d313b}
.js-nouv,.js-sug{display:flex;align-items:center;gap:.625rem;margin:0 0 .625rem;padding:.5rem .75rem;border-radius:.625rem;font-size:.875rem}
.js-legal{margin:1.125rem 0 .375rem;font-size:.875rem;line-height:1.5;color:#6b7280;text-align:center}.js-legal a{color:inherit;text-decoration:underline}
.js-pr[hidden],.js-nouv[hidden],.js-sug[hidden],.js-al[hidden],.js-rel[hidden]{display:none}
/* lot 6 : alertes (§ 12.1) et demandes de mise en relation des recruteurs (§ 12.4) */
.js-al{display:flex;align-items:center;gap:.625rem;margin:0 0 .625rem;padding:.5625rem .75rem;border-radius:.625rem;background:#eef2ff;color:#1f2a5a;font-size:.875rem}
.js-al button{margin-left:auto;border:0;border-radius:.5rem;background:#1f4fff;color:#fff;font:inherit;font-size:.875rem;font-weight:600;padding:.3125rem .75rem;cursor:pointer}
.js-rel{margin:0 0 .625rem;padding:.625rem .75rem;border-radius:.625rem;border:1px solid var(--border-card,#e5e7eb);font-size:.875rem}
.js-rel p{margin:0 0 .5rem}.js-rel-i{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;padding:.375rem 0;border-top:1px solid var(--border-card,#eef0f4)}
.js-rel-i span{flex:1;min-width:12.5rem}.js-rel-i button{border:1px solid #1f4fff;border-radius:.5rem;background:#1f4fff;color:#fff;font:inherit;font-size:.875rem;padding:.25rem .625rem;cursor:pointer}
.js-rel-i button.js-rel-n{background:transparent;color:#6b7280;border-color:#e3e3ea}
html[data-theme="dark"] .js-al{background:#1d2440;color:#dbe3ff}html[data-theme="dark"] .js-rel{border-color:#3a3f4b}
.js-nouv{background:#ecfdf5;color:#065f46}.js-sug{background:#f5f7ff;color:#1f2a5a}.js-sug button{margin-left:auto;border:0;background:transparent;color:inherit;text-decoration:underline;cursor:pointer;font:inherit;font-size:.875rem}
html[data-theme="dark"] .js-pr{background:transparent;border-color:#3a3f4b}
html[data-theme="dark"] .js-nouv{background:#0f2e25;color:#a7f3d0}html[data-theme="dark"] .js-sug{background:#1d2440;color:#dbe3ff}
.js-invite{margin:0 0 .625rem;padding:.625rem .75rem;border:1px solid #dbe3ff;border-radius:.5rem;background:#f5f7ff;font-size:.875rem;color:#1f2430}.js-invite a{color:#1f4fff;font-weight:600}html[data-theme="dark"] .js-invite{background:transparent;border-color:#3a3f4b;color:inherit}
.js-fouille{margin:.5rem 0 0;font-size:.875rem;color:#6b7280}
.js-status{display:flex;align-items:center;gap:.5rem;margin:0 0 .625rem;font-size:.875rem;color:#6b7280;min-height:1px}
.js-status:empty{display:none}
.js-spin{width:.875rem;height:.875rem;border:2px solid #c7d2fe;border-top-color:#1f4fff;border-radius:50%;animation:jsspin .8s linear infinite}
@keyframes jsspin{to{transform:rotate(360deg)}}
.js-list{background:#fff;border:1px solid #e9e9ef;border-radius:.375rem;overflow:hidden}
.js-list:empty{display:none}
.js-card{position:relative;display:flex;gap:1.125rem;padding:1.375rem 1.375rem 1.125rem;border-top:1px solid var(--border);cursor:pointer;outline:none;transition:background .15s}
.js-card:first-child{border-top:0}
.js-card:hover,.js-card:focus-visible{background:#fafaff}
.js-logo{flex:0 0 2.875rem;width:2.875rem;height:2.875rem;border-radius:.375rem;display:grid;place-items:center;overflow:hidden;background:#fff}
.js-logo img{max-width:100%;max-height:100%;object-fit:contain}
.js-logo--l{color:#fff;font-weight:600;font-size:1.25rem}
.js-c{flex:1 1 auto;min-width:0;padding-right:1.75rem}
.js-c h3{margin:0 0 .25rem;font-size:.98rem;font-weight:600;color:#1f2430;line-height:1.35}
.js-emp{margin:0 0 .625rem;font-size:.9rem;color:#1f2430}
.js-res{margin:0 0 .75rem;font-size:.9rem;line-height:1.6;color:#6b7280;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.js-meta{display:flex;flex-wrap:wrap;align-items:center;gap:.375rem 1.375rem;font-size:.875rem;color:#4b5563}
.js-meta span{display:inline-flex;align-items:center;gap:.375rem}
.js-meta svg,.js-dr-meta svg{width:1rem;height:1rem;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}
.js-ago{margin-left:auto}
.js-star{position:absolute;top:1.125rem;right:1.125rem;width:1.875rem;height:1.875rem;display:grid;place-items:center;border:0;background:none;color:#9ca3af;cursor:pointer;border-radius:.375rem}
.js-star svg{width:1.1875rem;height:1.1875rem;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linejoin:round}
.js-star:hover{color:#1f4fff;background:#eef2ff}
.js-star.on{color:#f5a623}.js-star.on svg{fill:currentColor}
.js-empty{padding:2.5rem 1.5rem;text-align:center;color:#6b7280;font-size:.92rem;background:#fff}
/* Thème sombre (21/12/2026) : la liste et le message d'attente restaient blancs. */
html[data-theme="dark"] .js-list{background:#0b0b0d;border-color:rgba(255,255,255,.12)}
html[data-theme="dark"] .js-empty{background:#0b0b0d;color:#a1a1aa}
.js-skel{height:8rem;border-top:1px solid var(--border);background:#f6f6fa;background-size:400% 100%;animation:jssk 1.3s ease infinite}
html[data-theme="dark"] .js-skel{background:var(--bg-card)}
@keyframes jssk{0%{background-position:100% 50%}100%{background-position:0 50%}}
.js-more[hidden]{display:none}
.js-more{display:block;margin:1rem auto 0;padding:.6875rem 1.625rem;border:1px solid #e3e3ea;border-radius:.375rem;background:#fff;font:inherit;font-weight:600;font-size:.88rem;color:#1f2430;cursor:pointer}
.js-ov{position:fixed;inset:0;z-index:1200;background:rgba(17,17,30,0);transition:background .2s}
.js-ov.open{background:rgba(17,17,30,.45)}
.js-dr{position:absolute;top:0;right:0;bottom:0;width:min(35rem,100%);display:flex;flex-direction:column;background:#fff;box-shadow:-10px 0 40px rgba(0,0,0,.15);transform:translateX(100%);transition:transform .16s cubic-bezier(.2,.8,.2,1);will-change:transform}
.js-ov.open .js-dr{transform:none}
.js-dr-h{display:flex;align-items:center;gap:.625rem;height:3.375rem;padding:0 .875rem 0 1.25rem;background:#1f2430;color:#fff;font-weight:600;font-size:.9rem}
.js-dr-h span{flex:1;min-width:0;text-align:center;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.js-x{width:2rem;height:2rem;border:1px solid rgba(255,255,255,.3);border-radius:.375rem;background:none;color:#fff;font-size:1.3rem;line-height:1;cursor:pointer}
.js-dr-b{flex:1;overflow-y:auto;padding:1.375rem 1.625rem}
.js-dr-top{display:flex;gap:1rem;align-items:center;margin:0 0 1rem}
.js-dr-top h2{margin:0 0 .25rem;font-size:1.12rem;font-weight:600;color:#1f2430}
.js-dr-top .js-emp{margin:0}
.js-dr-meta{list-style:none;margin:0 0 1.125rem;padding:0;display:flex;flex-direction:column;gap:.375rem;font-size:.88rem;color:#4b5563}
.js-dr-meta li{display:flex;align-items:center;gap:.5rem}
.js-desc p{margin:0 0 .7em}.js-desc p:last-child{margin:0}
.js-desc{overflow-wrap:anywhere;font-size:.92rem;line-height:1.65;color:#1f2430}
.js-desc-load{margin:.75rem 0 0;font-size:.875rem;color:#6b7280}
.js-facts{display:grid;grid-template-columns:1fr 1fr;gap:1px;margin:0 0 1.125rem;border:1px solid #e5e7eb;border-radius:.5rem;overflow:hidden;background:#e5e7eb}
.js-fact{background:#fff;padding:.5625rem .75rem;min-width:0}
.js-fact dt{font-size:.875rem;color:#6b7280;margin:0 0 .125rem}
.js-fact dd{margin:0;font-size:.88rem;font-weight:500;color:#1f2430;overflow-wrap:anywhere}
.js-fact:last-child:nth-child(odd){grid-column:1/-1}
.js-fact a{color:var(--accent-texte, #173dff);text-decoration:none}.js-fact a:hover{text-decoration:underline}
.js-dr-sub{margin:0 0 .5rem;font-size:.92rem;font-weight:600;color:#1f2430}
.js-dr-note{margin:.875rem 0 0;padding:.625rem .75rem;border-left:3px solid #173dff;background:#f5f7ff;font-size:.875rem;line-height:1.5;color:#374151}
html[data-theme="dark"] .js-facts{border-color:#2a2f3a;background:#2a2f3a}
html[data-theme="dark"] .js-fact{background:#161a22}
html[data-theme="dark"] .js-fact dd,html[data-theme="dark"] .js-dr-sub{color:#e5e7eb}
html[data-theme="dark"] .js-fact a{color:#7d93ff}
html[data-theme="dark"] .js-dr-note{background:rgba(23,61,255,.12);color:#cbd5e1}
@media (max-width:480px){.js-facts{grid-template-columns:1fr}}
.js-dr-top h2{overflow-wrap:anywhere}
.js-dr-f{display:flex;justify-content:space-between;gap:.75rem;padding:.875rem 1.25rem;border-top:1px solid var(--border)}
.js-save2{display:inline-flex;align-items:center;gap:.5rem;padding:.625rem 1rem;border:1px solid #e3e3ea;border-radius:.375rem;background:#fff;font:inherit;font-weight:600;font-size:.875rem;color:#1f2430;cursor:pointer}
.js-save2 svg{width:1.0625rem;height:1.0625rem;fill:none;stroke:currentColor;stroke-width:1.6}
.js-save2.on{color:#f5a623;border-color:#fde3b0}.js-save2.on svg{fill:currentColor}
.js-voir{display:inline-flex;align-items:center;padding:.625rem 1.375rem;border-radius:.375rem;background:#1f4fff;color:#fff;font-weight:600;font-size:.88rem;text-decoration:none}
.js-voir[hidden]{display:none}
@media (max-width:760px){
  /* téléphone : mot-clé sur toute la largeur, ville et pays côte à côte, bouton dessous : le bloc collé reste bas (D-048) */
  .js-form{grid-template-columns:minmax(0,1fr);gap:.625rem}   /* un champ par ligne (D-096) */
  .js-form .js-f-q,.js-form .js-go{grid-column:1/-1}
  .js-form .js-f:not(.js-f-pays)>span{display:none}
  .js-go{padding:0 1.125rem;height:2.625rem}
  .js-cats{display:flex;width:100%}.js-cats button{flex:1 1 0;padding:.5rem .375rem}
  .js-savedbtn{margin-left:0}
  .js-card{gap:.75rem;padding:1rem .875rem .875rem}
  .js-logo{flex-basis:2.5rem;width:2.5rem;height:2.5rem}
  .js-ago{margin-left:0}
  .js-dr-b{padding:1.125rem}
}

/* ═══ Responsive complet (21/12/2026) : les marges négatives suivent le padding réel de la page ═══ */
*,*::before,*::after{box-sizing:border-box}
.js-list,.js-card,.js-form,.js-head,.oj-content{min-width:0;max-width:100%}
.js-head{max-width:none}   /* sinon les marges négatives laissent un vide à droite */
@media (max-width:640px){ html body .js-bar .js-tabs,html body .js-bar .js-filters{flex-wrap:wrap;overflow:visible;white-space:normal} html body .js-bar .js-tabs button{flex:1 1 auto} html body .js-bar .js-filters{gap:.375rem 1rem} }
.js-card>*{min-width:0}
.js-meta,.js-meta span,.js-card h3,.js-card h2{overflow-wrap:anywhere}
img,svg,video{max-width:100%}
/* Téléphone : les trois onglets tiennent sur une seule ligne, dès 320 px */
@media (max-width:640px){
  html body .js-bar .js-tabs{flex-wrap:nowrap;gap:.375rem;width:100%}
  html body .js-bar .js-tabs button{flex:1 1 auto;min-width:0;margin:0;padding:.5rem .375rem;white-space:nowrap;font-size:clamp(.8125rem,3.6vw,.85rem)}
}
@media (min-width:641px) and (max-width:768px){.js-head{margin:0 -1rem 1rem;padding:.75rem 1rem}}
@media (max-width:640px){
  .js-head{margin:0 -.75rem .75rem;padding:.625rem .75rem}
  .js-card{padding:.875rem .75rem .75rem}
  .js-form{margin:0}
  .js-dr-f{flex-wrap:wrap;padding:.75rem .875rem}.js-dr-f>*{flex:1 1 auto;justify-content:center}
}
@media (max-width:400px){.js-card{gap:.625rem;padding:.75rem .625rem}.js-voir,.js-save2{padding:.625rem .75rem}}
/* ═══ Correctifs du 22/12/2026 ═══ */
/* champs de recherche, ville, pays, type d'offre et bouton : même hauteur partout */
html body #jsForm input:not([type=hidden]),html body #jsForm .js-go{height:2.375rem;min-height:2.375rem;border-radius:.5rem;font-size:.875rem;box-sizing:border-box;margin:0}
html body #jsForm input:not([type=hidden]){-webkit-appearance:none;appearance:none;background-color:#fff;border:1px solid #e3e3ea;font-weight:400;line-height:normal}
html body #jsForm input:not([type=hidden]):focus{border-color:#1f4fff}
html[data-theme="dark"] body #jsForm input:not([type=hidden]){background-color:#0b0b0d;border-color:rgba(255,255,255,.14);color:#f4f4f5}
html body .js-head .js-form .js-cat-f{gap:.4375rem}
/* onglets à gauche, date et offres sauvegardées à droite, sur la même ligne */
html body .js-bar{gap:.625rem 1rem}
html body .js-bar .js-tabs button{height:2.375rem}
html body .js-bar .js-filters{display:flex;flex-wrap:nowrap;align-items:center;gap:.5rem;margin:0 0 0 auto;width:auto;overflow:visible}
html body .js-bar .js-filters .js-chip{height:2.375rem;margin:0;padding:0 .625rem;gap:.375rem;border:1px solid var(--border-card,#e5e7eb);border-radius:.5rem;background:var(--bg-card,#fff);color:var(--text-2,#4b5563);font-size:.875rem;white-space:nowrap;box-sizing:border-box}
html body .js-bar .js-filters select{height:2.25rem;min-width:0;font-size:.875rem;color:inherit}
html body .js-bar .js-filters .js-savedbtn.on{color:#1f4fff;border-color:#1f4fff}
html[data-theme="dark"] body .js-bar .js-filters select{color-scheme:dark}
@media (max-width:640px){
  html body .js-bar .js-filters{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);width:100%;margin:0;gap:.5rem}
  html body .js-bar .js-filters .js-chip{width:100%;min-width:0;justify-content:center;font-size:clamp(.8125rem,3.3vw,.8125rem);padding:0 .5rem;gap:.3125rem}
  html body .js-bar .js-filters select{flex:1 1 0;width:100%;font-size:inherit;text-overflow:ellipsis}
}
@media (max-width:359px){html body .js-bar .js-filters label.js-chip>svg{display:none}.js-saved-o{display:none}.js-saved-s{text-transform:capitalize}}
/* « Vos recherches » : une seule ligne à faire glisser ; « Voir tout » déplie une liste à hauteur limitée */
html body .js-sugrow .js-recent{display:block;flex:1 1 100%;min-width:0;max-width:100%}
html body .js-sugrow .js-recent[hidden]{display:none}
.js-recent-h{display:flex;align-items:center;gap:.875rem;margin:0 0 .375rem}
.js-recent-h>span{margin-right:auto;font-weight:600}
html body .js-sugrow .js-recent .js-recent-h .js-recent-x{border:0;padding:.25rem 0;background:none;color:#1f4fff;font-weight:600;text-decoration:none}
html body .js-sugrow .js-recent .js-recent-h [data-hclear]{color:var(--text-2,#6b7280);font-weight:500}
html body .js-sugrow .js-recent .js-recent-x[hidden]{display:none}
html[data-theme="dark"] body .js-sugrow .js-recent .js-recent-h [data-hall]{color:#9fb0ff}
.js-recent-l{display:flex;gap:.375rem;overflow-x:auto;scrollbar-width:none;-webkit-overflow-scrolling:touch}
.js-recent-l::-webkit-scrollbar{display:none}
html body .js-sugrow .js-recent .js-recent-l button{flex:0 0 auto;max-width:min(16.25rem,80vw)}
.js-recent.is-open .js-recent-l{flex-wrap:wrap;max-height:13.75rem;overflow-x:hidden;overflow-y:auto;scrollbar-width:thin}
@media (max-width:640px){
  .js-recent.is-open .js-recent-l{flex-direction:column;flex-wrap:nowrap}
  html body .js-sugrow .js-recent.is-open .js-recent-l button{max-width:100%;min-height:2.25rem;text-align:left}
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
                <div class="topbar-title"><span class="oj-t-long">Offres d'emploi</span><span class="oj-t-court">Offres</span></div>
                <div class="topbar-breadcrumb">Accueil &rsaquo; <span class="oj-t-long">Offres d'emploi</span><span class="oj-t-court">Offres</span></div>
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
        <!-- Recherche d'offres (mise en page inspirée des moteurs d'offres : formulaire, filtres, liste de cartes, détail en panneau latéral) -->
        <!-- Catégories (13/12/2026) : « Tout » par défaut (emploi + stages + bourses) ; chacune a son moteur optimisé (app/Services/Jobs/Categories/) -->
        <!-- En-tête collant (19/12/2026, D-048) : catégories + formulaire restent visibles pendant le défilement ; le pays est DANS le formulaire, à côté de la ville -->
        <style>
.js-head .js-cat-f{display:none}
.js-head.is-compact .js-cats{display:none}
.js-head.is-compact .js-cat-f{display:flex;flex-direction:column;gap:.25rem}
@media (min-width:1101px){.js-head.is-compact .js-form{grid-template-columns:9.375rem minmax(0,1.35fr) minmax(0,1fr) minmax(0,1fr) auto}}
@media (max-width:640px){
 .js-head.is-compact .js-form{grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem}
 .js-head.is-compact .js-form .js-cat-f{grid-column:auto;order:1}
 .js-head.is-compact .js-form label.js-f:nth-of-type(1){grid-column:1/-1;order:0}
 .js-head.is-compact .js-form>:not(.js-cat-f):not(:has(#jsQ)){order:2}
 .js-head.is-compact .js-form .js-cat-f>span{display:none}
 .js-head.is-compact .js-paystxt{padding-left:.5625rem;padding-right:1.75rem}
}
</style>
<div class="js-head" id="jsHead">
        <div class="js-cats" role="radiogroup" aria-label="Que recherchez-vous ?">
            <button type="button" role="radio" data-cat="tout" aria-checked="true" class="on">Tout</button>
            <button type="button" role="radio" data-cat="emploi" aria-checked="false">Emploi</button>
            <button type="button" role="radio" data-cat="stage" aria-checked="false">Stage</button>
            <button type="button" role="radio" data-cat="bourse" aria-checked="false">Bourse</button>
        </div>
        <!-- Formulaire collé sous la barre du haut pendant le défilement (champ de recherche, ville, bouton) -->
        <?php $ojGuest = (int) (auth()->user()->is_guest ?? 0) === 1; ?>
        <form class="js-form" id="jsForm" role="search" autocomplete="off" data-default-q="<?= htmlspecialchars($ojDefaultQ) ?>" data-guest="<?= $ojGuest ? '1' : '0' ?>">
            <div class="js-f js-cat-f"><span id="jsCatLab">Type d'offre</span><div class="js-combo">
                <input type="text" id="jsCatTxt" class="js-paystxt" role="combobox" aria-labelledby="jsCatLab" aria-autocomplete="list" aria-expanded="false" aria-controls="jsCatPop" autocomplete="off" spellcheck="false" placeholder="Choisir ou taper" value="Tout">
                <svg class="js-combo-ch" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                <ul class="js-combo-pop" id="jsCatPop" role="listbox" aria-label="Type d'offre" hidden></ul>
            </div></div>
            <label class="js-f js-f-q"><span id="jsQLab">Que recherchez-vous ?</span><input type="search" id="jsQ" maxlength="120" placeholder="<?= htmlspecialchars($ojDefaultQ !== '' ? 'Ex. ' . $ojDefaultQ . ', ou une entreprise' : 'Métier, entreprise ou phrase') ?>" value=""></label>
            <label class="js-f"><span>Ville</span><input type="search" id="jsLieu" maxlength="80" placeholder="Ville" aria-label="Ville" list="jsVillesList"><datalist id="jsVillesList"></datalist></label>
            <div class="js-f js-f-pays">
                <span id="jsPaysLab">Pays <small>écrivez ou choisissez</small></span>
                <?php
                // Pays : liste proposée (Afrique francophone d'abord) + TOUS les pays du monde ; l'utilisateur peut aussi taper le sien (13/12/2026).
                $ojPaysNoms = ['ALL' => 'Tous les pays'];
                foreach (\App\Services\Jobs\JobSearchEngine::COUNTRIES as $code => $nom) { $ojPaysNoms[$code] = $nom; }
                $ojMonde = \App\Services\Jobs\JobSearchEngine::world();
                uasort($ojMonde, fn ($a, $b) => strcmp(\App\Services\Jobs\JobSearchEngine::norm($a[0]), \App\Services\Jobs\JobSearchEngine::norm($b[0])));
                foreach ($ojMonde as $code => $n) { $ojPaysNoms[$code] ??= $n[0]; }
                $ojPaysEn = array_map(fn ($n) => $n[1], \App\Services\Jobs\JobSearchEngine::world());
                ?>
                <div class="js-combo">
                    <input type="hidden" id="jsPays" value="<?= htmlspecialchars($ojDefaultPays) ?>">
                    <input type="text" id="jsPaysTxt" class="js-paystxt" role="combobox" aria-labelledby="jsPaysLab" aria-autocomplete="list" aria-expanded="false" aria-controls="jsPaysPop"
                           autocomplete="off" spellcheck="false" placeholder="Écrivez votre pays" value="<?= htmlspecialchars($ojPaysNoms[$ojDefaultPays] ?? 'Tous les pays') ?>">
                    <svg class="js-combo-ch" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    <ul class="js-combo-pop" id="jsPaysPop" role="listbox" aria-label="Pays" hidden></ul>
                </div>
                <script>window.PH_JOBS_PROFIL = <?= $ojHasProfil ? 'true' : 'false' ?>; window.PH_JOBS_PAYS = <?= json_encode(['fr' => $ojPaysNoms, 'en' => $ojPaysEn], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP) ?>; window.PH_JOBS_PROCHES = <?= json_encode(array_fill_keys(array_keys(\App\Services\Jobs\JobSearchEngine::COUNTRIES), 1)) ?>;</script>
            </div>
            <button type="submit" class="js-go">Rechercher</button>
        </form>
        </div>
        <?php if ($ojGuest): ?><p class="js-invite">Créez votre compte : la plateforme cherche pour vous sur Facebook, LinkedIn, Telegram et les sites locaux. <a href="#" data-ph-guest-login>Créer mon compte</a></p><?php endif; ?>
        <div class="js-bar">
        <div class="js-tabs" role="tablist" aria-label="Offres"><button type="button" role="tab" id="jsTabAll" class="on" aria-selected="true">Tout</button><button type="button" role="tab" id="jsTabReco" aria-selected="false">Pour vous</button><?php if (!$ojGuest): ?><button type="button" class="js-tab-pr" id="jsTabPr" role="tab" aria-selected="false" aria-controls="jsPr">Ce que je cherche</button><?php endif; ?></div>
        <div class="js-filters">
            <label class="js-chip" title="Date de publication">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <select id="jsDate" aria-label="Publié"><option value="0">Toutes les dates</option><option value="1">Dernières 24 h</option><option value="7">7 derniers jours</option><option value="30">30 derniers jours</option></select>
            </label>
            <button type="button" class="js-chip js-savedbtn" id="jsSavedBtn" aria-pressed="false"><svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg><span><span class="js-saved-o">Offres </span><span class="js-saved-s">sauvegardées</span></span></button>
        </div>
        </div>
        <div class="js-sugrow"><div class="js-recent" id="jsRecent" hidden></div><div class="js-top" id="jsTop" hidden></div></div>
        <?php if (!$ojGuest): ?><div class="js-pr" id="jsPr" hidden></div><?php endif; ?>
        <div class="js-plan" id="jsPlan" hidden></div>
        <?php if (!$ojGuest): ?><div class="js-al" id="jsAl" hidden></div><div class="js-rel" id="jsRel" hidden></div><?php endif; ?>
        <div class="js-nouv" id="jsNouv" hidden></div><div class="js-sug" id="jsSug" hidden></div>
        <p class="js-compris" id="jsCompris" role="status" hidden></p>
        <p class="js-status" id="jsStatus" role="status" aria-live="polite"></p>
        <div class="js-list" id="jsList"></div>
        <button type="button" class="js-more" id="jsMore" hidden>Voir plus d'offres</button>
        <button type="button" class="js-more js-plus" id="jsPlus" hidden>Chercher plus loin</button>
        <p class="js-legal">Ces offres sont recherchées sur Internet (sites d’emploi, pages publiques) ou déposées par des recruteurs. Nous ne sommes pas l’employeur : vérifiez toujours l’offre auprès de sa source, et ne payez jamais pour postuler. <a href="<?= BASE_PATH ?>/cgu" target="_blank" rel="noopener">Conditions d’utilisation</a></p>   <!-- D-052 -->
    </div>

    <!-- Détail d'une offre : panneau latéral -->
    <div class="js-ov" id="jsOv" hidden>
        <aside class="js-dr" role="dialog" aria-modal="true" aria-labelledby="jsDrT">
            <div class="js-dr-h"><span id="jsDrT"></span><button type="button" class="js-x" data-close aria-label="Fermer">&times;</button></div>
            <div class="js-dr-b" id="jsDrB"></div>
            <div class="js-dr-f"><button type="button" class="js-save2" id="jsDrSave"></button><div class="js-dr-duo"><button type="button" class="js-adapter" id="jsDrAdapter"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v5M14 3v4h4M6 3v18h5M9 11h5M9 15h3"/><path d="M14 20l6-6 2 2-6 6h-2z"/></svg><span>Adapter mon CV<span class="js-long"> à l’offre d’emploi</span></span></button><button type="button" class="js-adapter js-partager" id="jsDrPartager"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.9l7.6-3.8M8.2 13.1l7.6 3.8"/></svg>Partager</button></div><a class="js-voir" id="jsDrVoir" href="#" target="_blank" rel="noopener noreferrer nofollow">Ouvrir le site</a></div>
        </aside>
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




// ── OFFRES D'EMPLOI : moteur de recherche ──
// 1) la base locale répond tout de suite ; 2) si la recherche n'a pas été faite récemment, une chasse du détecteur tourne sur le serveur
// en arrière-plan et la liste se complète sans recharger la page (D-009).
(function () {
  var API = BASE + '/api/utilisateur/offres/', SAVE = BASE + '/api/utilisateur/offres-emploi/save';
  var form = document.getElementById('jsForm'), qIn = document.getElementById('jsQ'), lieuIn = document.getElementById('jsLieu');
  var paysIn = document.getElementById('jsPays'), dateIn = document.getElementById('jsDate');
  var list = document.getElementById('jsList'), status = document.getElementById('jsStatus'), more = document.getElementById('jsMore'), savedBtn = document.getElementById('jsSavedBtn');
  var ov = document.getElementById('jsOv'), drT = document.getElementById('jsDrT'), drB = document.getElementById('jsDrB'), drSave = document.getElementById('jsDrSave'), drVoir = document.getElementById('jsDrVoir');
  var S = { offers: [], total: 0, page: 1, seq: 0, savedMode: false, current: null, cat: 'tout' };
  // Catégorie (tout | emploi | stage | bourse) : libellé et exemple du champ adaptés ; choix gardé pour la visite suivante
  var cats = document.querySelector('.js-cats'), qLab = document.getElementById('jsQLab');
  var CAT_TXT = { tout: ['Que recherchez-vous ?', 'Métier, entreprise ou phrase'], emploi: ['Emploi recherché', 'Ex. comptable, développeur web, infirmier'],
    stage: ['Stage recherché', 'Ex. stage en marketing, stage comptable'], bourse: ['Bourse recherchée', 'Ex. master en informatique, bourse doctorale, licence'] };
  function setCat(c, silent) {
    if (!CAT_TXT[c]) { c = 'tout'; }
    S.cat = c;
    Array.prototype.forEach.call(cats.querySelectorAll('[data-cat]'), function (b) { var on = b.getAttribute('data-cat') === c; b.classList.toggle('on', on); b.setAttribute('aria-checked', String(on)); });
    qLab.textContent = CAT_TXT[c][0];
    var dq = form.getAttribute('data-default-q'); qIn.placeholder = c === 'tout' && dq ? 'Ex. ' + dq : CAT_TXT[c][1];
    try { localStorage.setItem('ph_jobs_cat', c); } catch (e) {}
    document.getElementById('jsCatTxt').value = cats.querySelector('[data-cat="' + c + '"]').textContent;
    if (!silent) { run(); }
  }
  // en-tête collé : les boutons deviennent un filtre à liste (comme le pays) ; on choisit ou on tape
  var catTxt = document.getElementById('jsCatTxt'), catPop = document.getElementById('jsCatPop'), catAct = -1;
  function catOpen(all) {
    var k = all ? '' : catTxt.value.trim().toLowerCase(), html = '';
    Array.prototype.forEach.call(cats.querySelectorAll('[data-cat]'), function (b) {
      var c = b.getAttribute('data-cat'), n = b.textContent;
      if (n.toLowerCase().indexOf(k) > -1) { html += '<li role="option" data-code="' + c + '" aria-selected="' + (c === S.cat) + '">' + n + '</li>'; }
    });
    catPop.innerHTML = html || '<li class="js-combo-vide" role="presentation">Aucun type ne correspond</li>';
    catPop.hidden = false; catAct = -1; catTxt.setAttribute('aria-expanded', 'true');
  }
  function catClose() { catPop.hidden = true; catTxt.setAttribute('aria-expanded', 'false'); catTxt.value = cats.querySelector('.on').textContent; }
  function catPick(c) { if (c !== S.cat) { setCat(c); } catClose(); }
  catTxt.addEventListener('click', function () { catTxt.select(); catOpen(true); });
  catTxt.addEventListener('input', function () { catOpen(false); });
  catTxt.addEventListener('blur', function () { setTimeout(catClose, 120); });
  catTxt.addEventListener('keydown', function (e) {
    var it = catPop.querySelectorAll('[data-code]');
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault(); if (catPop.hidden) { catOpen(true); it = catPop.querySelectorAll('[data-code]'); }
      catAct = Math.max(0, Math.min(it.length - 1, catAct + (e.key === 'ArrowDown' ? 1 : -1)));
      Array.prototype.forEach.call(it, function (li, i) { li.classList.toggle('is-act', i === catAct); });
    } else if (e.key === 'Enter') { e.preventDefault(); var li = it[Math.max(0, catAct)]; if (li && !catPop.hidden) { catPick(li.getAttribute('data-code')); } }
    else if (e.key === 'Escape') { catClose(); }
  });
  catPop.addEventListener('mousedown', function (e) { e.preventDefault(); });
  catPop.addEventListener('click', function (e) { var li = e.target.closest('[data-code]'); if (li) { catPick(li.getAttribute('data-code')); } });
  // la place libérée est rendue en marge : la liste ne saute pas et l'en-tête ne clignote pas
  function compacter(oui) {
    var h = document.getElementById('jsHead'); if (oui === h.classList.contains('is-compact')) { return; }
    h.style.marginBottom = ''; var avant = h.offsetHeight;
    h.classList.toggle('is-compact', oui);
    if (oui) { h.style.marginBottom = (parseFloat(getComputedStyle(h).marginBottom) + Math.max(0, avant - h.offsetHeight)) + 'px'; }
  }
  try { var lc = localStorage.getItem('ph_jobs_cat'); if (lc && lc !== 'tout') { setCat(lc, true); } } catch (e) {}
  cats.addEventListener('click', function (e) { var b = e.target.closest('[data-cat]'); if (b && (b.getAttribute('data-cat') !== S.cat || profilOuvert())) { setCat(b.getAttribute('data-cat')); } });   // « Tout » déjà choisi : ferme aussi « Ce que je cherche »
  // Ombre sous le formulaire quand il est collé sous la barre du haut
  if ('IntersectionObserver' in window) {
    var head = document.getElementById('jsHead') || form, sentinel = document.createElement('div'); sentinel.style.height = '1px'; head.parentNode.insertBefore(sentinel, head);
    new IntersectionObserver(function (en) { head.classList.toggle('is-stuck', !en[0].isIntersecting); compacter(!en[0].isIntersecting && en[0].boundingClientRect.top < 200); }, { rootMargin: '-' + (Math.round(parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header-h')) * parseFloat(getComputedStyle(document.documentElement).fontSize)) || 68) + 'px 0px 0px 0px' }).observe(sentinel);
  }
  var paysTxt = document.getElementById('jsPaysTxt'), PAYS = window.PH_JOBS_PAYS || { fr: {}, en: {} };

  function esc(s) { return (s == null ? '' : String(s)).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;'); }
  function norm(s) { return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
  /** Pays tapé → code (nom français ou anglais, code à 2 lettres, début de nom sans ambiguïté). Le serveur refait la même résolution. */
  function paysCode(txt) {
    var k = norm(txt).replace(/[^a-z0-9]/g, ''), hits = {}, code;
    if (!k) { return null; }
    if (k === 'touslespays' || k === 'tous' || k === 'all') { return 'ALL'; }
    if (k.length === 2 && PAYS.fr[k.toUpperCase()]) { return k.toUpperCase(); }
    var keys = function (c) { return [PAYS.fr[c], PAYS.en[c]].filter(Boolean).map(function (n) { return norm(n).replace(/[^a-z0-9]/g, ''); }); };
    for (code in PAYS.fr) { if (keys(code).indexOf(k) >= 0) { return code; } }
    if (k.length >= 4) { for (code in PAYS.fr) { if (keys(code).some(function (n) { return n.indexOf(k) === 0; })) { hits[code] = 1; } } }
    var h = Object.keys(hits); return h.length === 1 ? h[0] : null;
  }
  function setPays(code) { paysIn.value = code; paysTxt.value = PAYS.fr[code] || code; paysTxt.classList.remove('is-bad'); paysTxt.title = ''; }
  try { var lp = localStorage.getItem('ph_jobs_pays'); if (lp && PAYS.fr[lp]) { setPays(lp); } } catch (e) {}
  // pays inconnu côté serveur (ni profil ni géolocalisation) : région de la langue du navigateur (« fr-BJ » → Bénin)
  if (paysIn.value === 'ALL' && !lp) { (navigator.languages || [navigator.language || '']).some(function (l) { var r = (String(l).split('-')[1] || '').toUpperCase(); if (r.length === 2 && PAYS.fr[r]) { setPays(r); return true; } return false; }); }
  function ago(d) {
    if (!d) { return ''; }
    var days = Math.floor((Date.now() - new Date(d + 'T12:00:00').getTime()) / 864e5);
    if (days <= 0) { return 'aujourd’hui'; } if (days === 1) { return 'il y a un jour'; } if (days < 30) { return 'il y a ' + days + ' jours'; }
    var m = Math.floor(days / 30); return m <= 1 ? 'il y a un mois' : 'il y a ' + m + ' mois';
  }
  function params(extra) {
    var p = 'q=' + encodeURIComponent(qIn.value.trim()) + '&lieu=' + encodeURIComponent(lieuIn.value.trim()) + '&pays=' + encodeURIComponent(paysIn.value) + '&cat=' + encodeURIComponent(S.cat);
    return extra ? p + '&' + extra : p;
  }
  function visible(o) {
    var days = +dateIn.value;
    if (days && o.publie && (Date.now() - new Date(o.publie + 'T00:00:00').getTime()) / 864e5 > days) { return false; }
    return true;
  }
  var COLORS = ['#1f4fff', '#2f5bd8', '#173dff', '#3b6cf6', '#1e40af', '#2563eb', '#1d4ed8', '#3451b2'];   // une seule teinte (bleu), dosée (19/12/2026)
  function logo(o) {
    var name = (o.employeur || o.titre || '?').trim(), col = COLORS[(name.charCodeAt(0) || 0) % COLORS.length];
    var ch = esc(name.charAt(0).toUpperCase());
    if (!o.logo || !/^https:\/\//i.test(o.logo)) { return '<span class="js-logo js-logo--l" style="background:' + col + '">' + ch + '</span>'; }
    // logo introuvable : la pastille de couleur avec l'initiale le remplace
    return '<span class="js-logo" data-l="' + ch + '" data-c="' + col + '"><img src="' + esc(o.logo) + '" alt="" loading="lazy" referrerpolicy="no-referrer"'
      + ' onerror="var p=this.parentNode;p.className=\'js-logo js-logo--l\';p.style.background=p.getAttribute(\'data-c\');p.textContent=p.getAttribute(\'data-l\')"></span>';
  }
  var STAR = '<svg viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>';
  var PIN = '<svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
  var DOC = '<svg viewBox="0 0 24 24"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>';
  var CLOCK = '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
  var VENUE = /[?&]offre=(\d{1,9})\b/.exec(location.search);   // arrivée par le lien d'une offre
  var PARTAGER = '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.9l7.6-3.8M8.2 13.1l7.6 3.8"/></svg>';   // lien public de l'offre (D-174)
  var OEIL = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  function partager(o) { if (window.PHPartagerOffre && o.partage) { window.PHPartagerOffre.ouvrir(o, BASE); } }
  var ADAPTER = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h8l4 4v5M14 3v4h4M6 3v18h5M9 11h5M9 15h3"/><path d="M14 20l6-6 2 2-6 6h-2z"/></svg>';   // l'offre arrive déjà choisie dans le formulaire du CV (D-173)
  function adapter(o) { if (window.PHAdapterCv) { window.PHAdapterCv.ouvrir({ id: o.id, titre: o.titre, employeur: o.employeur }, BASE, prefetch(o)); } }
  function card(o) {
    return '<article class="js-card" data-id="' + o.id + '" tabindex="0">' + logo(o)
      + '<div class="js-c"><h3 dir="auto">' + esc(o.titre) + '</h3><p class="js-emp" dir="auto">' + esc(o.employeur) + '</p>' + (o.match ? '<p class="js-match">' + (o.score ? '<b>' + o.score + ' %</b> · ' : '') + esc(o.match) + '</p>' : '')
      + (o.resume ? '<p class="js-res" dir="auto">' + esc(o.resume) + (o.resume.length >= 255 ? '…' : '') + '</p>' : '')
      + '<div class="js-meta">' + (o.lieu ? '<span>' + PIN + esc(o.lieu) + '</span>' : '') + (o.contrat ? '<span>' + DOC + esc(o.contrat) + '</span>' : '')
      + (o.teletravail ? '<span>Télétravail</span>' : '') + (paysIn.value === 'ALL' && o.pays ? '<span class="js-pays">' + esc(o.pays) + '</span>' : '') + '<span class="js-ago">' + CLOCK + esc(o.date_sure === false ? 'repérée ' + ago(o.publie) : ago(o.publie)) + '</span></div></div>'
      + '<button type="button" class="js-star' + (o.saved ? ' on' : '') + '" data-star aria-pressed="' + (o.saved ? 'true' : 'false') + '" aria-label="Sauvegarder l’offre">' + STAR + '</button><div class="js-acts"><button type="button" class="js-adapter" data-adapter>' + ADAPTER + '<span>Adapter mon CV<span class="js-long"> à l’offre d’emploi</span></span></button><button type="button" class="js-adapter js-partager" data-voir>' + OEIL + 'Voir l’annonce</button></div></article>';
  }
  // « Métiers qui recrutent le plus en ce moment » (§ 10 ter) : un clic lance la recherche de ce métier
  function recrutent(l) {
    var el = document.getElementById('jsTop'); if (!el) { return; }
    el.hidden = !l.length;
    el.innerHTML = l.length ? '<span>Métiers qui recrutent le plus en ce moment :</span>' + l.map(function (m) {
      return '<button type="button" data-top="' + esc(m.intitule) + '">' + esc(m.intitule) + ' <small>' + m.offres + (m.en_hausse ? ' · en hausse' : '') + '</small></button>'; }).join('') : '';
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-top]'); if (!b) { return; }
    var qi = document.querySelector('#jsForm input[type=search]');
    if (qi) { qi.value = b.getAttribute('data-top'); var f = qi.form; if (f && f.requestSubmit) { f.requestSubmit(); } else if (f) { f.dispatchEvent(new Event('submit', { cancelable: true })); } }
  });
  function render() {
    var shown = S.offers.filter(visible), loin = !S.savedMode && !S.recoMode && S.page === 1 ? (S.ailleurs || []).filter(visible) : [];
    list.innerHTML = shown.map(card).join('');
    if (!shown.length && !status.textContent) {
      list.innerHTML = '<div class="js-empty">' + (S.savedMode ? 'Aucune offre sauvegardée pour l’instant.' : S.collecting ? ({ stage: 'Recherche des stages sur Internet (Google, sites de stages et d’emploi, organisations internationales, LinkedIn, Facebook)…', bourse: 'Recherche des bourses sur Internet (sites de bourses du monde et du pays, LinkedIn, Facebook)…' }[S.cat] || 'Recherche des offres sur Internet (Google, sites d’emploi du pays, LinkedIn, Facebook)…') + ' Les résultats arrivent dans quelques secondes.' : fouilleTxt()) + '</div>'
        + (!S.savedMode && !S.recoMode && !S.collecting && (S.sugg || []).length ? '<div class="js-sugg"><span>Essayez plutôt :</span>' + S.sugg.map(function (s) { return '<button type="button" data-sugg="' + esc(s) + '">' + esc(s) + '</button>'; }).join('') + '</div>' : '');
    }
    // ville précisée : ses offres d'abord, puis celles du reste du pays, annoncées comme telles (D-086)
    if (loin.length && (shown.length || !S.collecting)) {
      list.insertAdjacentHTML('beforeend', '<div class="js-ailleurs">' + esc(!lieuIn.value.trim() ? 'Autres bourses ouvertes, toutes filières' : shown.length ? 'Ailleurs dans le pays et à distance' : 'Rien de récent à ' + lieuIn.value.trim() + '. Le plus proche : ailleurs dans le pays et à distance') + '</div>' + loin.map(card).join(''));
    }
    more.hidden = S.savedMode || S.offers.length >= S.total;
    // Les 3 premières offres : texte complet chargé d'avance, la fenêtre l'affiche sans attendre
    var idle = window.requestIdleCallback || function (f) { return setTimeout(f, 400); };
    idle(function () { shown.slice(0, 3).forEach(function (o) { prefetch(o); }); });
  }
  // Offre ajoutée ou retirée ailleurs (D-082) : première page relue sans effacer la liste, jamais pendant une lecture.
  window.phOffresMaj = function () {
    if (S.savedMode || S.page !== 1 || document.querySelector('[role="dialog"]:not([hidden])') && S.current) { return; }
    S.silence = true; load(1);
  };
  function load(page, then) {
    var my = ++S.seq;
    S.savedMode = false; savedBtn.setAttribute('aria-pressed', 'false'); savedBtn.classList.remove('on');
    var silence = S.silence; S.silence = false;
    if (page === 1 && !silence) { list.innerHTML = '<div class="js-skel"></div><div class="js-skel"></div><div class="js-skel"></div>'; }
    var demande = page === 1 && S.demande; S.demande = false;   // h=1 : recherche demandée, gardée dans « Vos recherches » même sans métier (D-051)
    return fetch(API + 'recherche?' + params('page=' + page + (demande ? '&h=1' : '')), { headers: { Accept: 'application/json' } }).then(function (r) { if (!r.ok) { var e = new Error('http'); e.trop = r.status === 429; throw e; } return r.json(); }).then(function (d) {
      if (demande) { recentes(); }   // la recherche vient d'être gardée : « Vos recherches » à jour
      if (my !== S.seq) { return; }
      if (page === 1) { S.ailleurs = d.ailleurs || []; } S.page = page; S.total = d.total || 0; S.offers = page === 1 ? (d.offers || []) : S.offers.concat(d.offers || []); S.sugg = d.suggestions || [];
      if (d.limite_recherches) { limiteJour(d.quota); return; }
      if (page === 1) { recrutent(d.metiers_qui_recrutent || []); villes(d.villes); }
      if (d.lieu_hors_pays) {
        // « Togo » + « Cotonou » : on ne mélange pas les pays, on propose de chercher dans le bon (D-048)
        var h = d.lieu_hors_pays; S.offers = []; S.total = 0; status.textContent = ''; plusBtn.hidden = true;
        list.innerHTML = '<div class="js-horspays"><span>' + esc(h.ville) + ' se trouve au ' + esc(h.pays_nom) + ', pas au ' + esc(h.pays_choisi) + '.</span>'
          + '<button type="button" data-horspays="' + esc(h.pays) + '">Chercher au ' + esc(h.pays_nom) + '</button><span>ou choisissez une ville du ' + esc(h.pays_choisi) + '.</span></div>';
        return;
      }
      status.textContent = '';
      if (page === 1) { comprendre(d.compris); }
      render();
      if (then) { then(d); }
    }).catch(function (e) { if (my === S.seq && !silence) { list.innerHTML = '<div class="js-empty">' + (e && e.trop ? 'Beaucoup de recherches en peu de temps. Patientez une minute, puis relancez.' : 'Impossible de charger les offres. Vérifiez votre connexion.') + '</div>'; } });
  }
  // Détecteur d'opportunités : la base répond tout de suite ; les chasses tournent sur le serveur (file d'attente, aucun appel
  // externe pendant la requête). La page interroge leur état toutes les 3 s (10 s après une minute) et recharge la liste
  // dès que des offres nouvelles arrivent, sans recharger la page (D-009). Un visiteur ne lance aucune chasse (R1).
  // plan sans recherche en direct (D-047) : comme un visiteur pour les chasses (base seulement), avec invitation à passer au payant
  var BASEONLY = !!(window.PH_PLAN && window.PH_PLAN.offres_temps_reel === false);
  var GUEST = form.getAttribute('data-guest') === '1', OPP = BASE + '/api/utilisateur/opportunites/', plusBtn = document.getElementById('jsPlus');
  function postJson(url, body) { return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) }).then(function (r) { return r.json(); }); }
  function args(q) { return { q: q != null ? q : qIn.value.trim(), lieu: lieuIn.value.trim(), pays: paysIn.value, cat: S.cat }; }
  /** Ce que la plateforme a compris quand la personne écrit une phrase (D-132). */
  function comprendre(c) {
    var el = document.getElementById('jsCompris'); if (!el) { return; }
    el.hidden = !c; if (!c) { return; }
    var p = [c.metier || 'toutes les offres', c.ville, c.pays !== paysIn.value ? (PAYS.fr[c.pays] || '') : '', c.cat !== S.cat ? ({ stage: 'Stage', bourse: 'Bourse' })[c.cat] : ''].filter(Boolean);
    el.textContent = 'Recherche comprise : ' + p.join(', ');
  }
  var lastCollect = { cle: '', t: 0 };
  /** Recherches du jour épuisées (D-096) : dit dans la liste, avec la fenêtre d'explication. */
  function limiteJour(q) {
    S.quota = q || null; S.collecting = false; status.textContent = ''; plusBtn.hidden = true;
    list.innerHTML = '<div class="js-empty">Vous avez fait toutes vos recherches du jour. Elles reviennent demain.' + (q && q.superieur ? ' <a href="' + BASE + '/utilisateur/abonnement">Voir les abonnements</a>' : '') + '</div>';
    if (window.phQuota) { window.phQuota(q, true); }
  }
  /** Limite d'appels du plan atteinte : fenêtre d'invitation (popup-quota.php). */
  function quota(q, demandee) { if ((demandee || !S.offers.length && !VENUE) && window.phQuota) { window.phQuota(q, demandee); } }
  function collect(q, demande) {
    if (GUEST || paysIn.value === 'ALL') { return; }
    // la même recherche demandée deux fois de suite (pays tapé puis « Rechercher », double clic) ne part qu'une fois : sinon le serveur
    // refuse les suivantes (trop de demandes) et la vraie recherche ne partait jamais (19/12/2026)
    var a = args(q), cle = JSON.stringify(a);
    if (cle === lastCollect.cle && Date.now() - lastCollect.t < 20000) { return; }
    lastCollect = { cle: cle, t: Date.now() };
    if (demande) { a.h = 1; }   // recherche demandée : sa chasse est rattachée à « Vos recherches » (D-052)
    var my = S.seq; S.collecting = true; S.fouille = null; plusBtn.hidden = true; if (!S.offers.length) { render(); }
    status.innerHTML = '<span class="js-spin"></span> Je lance la recherche…';
    fetch(API + 'collecte', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(a) }).then(function (r) {
      if (r.status === 429) { var e = new Error('trop'); e.trop = true; throw e; }
      return r.json();
    }).then(function (d) {
      if (my !== S.seq) { return; }
      if (d && d.limite_recherches) { limiteJour(d.quota); return; }
      if (d && d.offers && !S.recoMode) { S.page = 1; S.total = d.total || 0; S.offers = d.offers; S.sugg = d.suggestions || []; render(); }
      if (d && d.palier > 1 && !d.deja_fouille) { status.innerHTML = '<span class="js-spin"></span> Je cherche plus loin que la dernière fois : synonymes, pays entier, autres réseaux…'; }
      S.dejaFouille = !!(d && d.deja_fouille);
      S.quota = (d && d.quota) || null;
      if (d && d.quota && d.quota.motif && !(d.chasses || []).length) {   // limite atteinte : rien n'est lancé
        quota(d.quota, demande); S.collecting = false; status.textContent = ''; plusBtn.hidden = true; render(); return;
      }
      suivre(my, (d && d.chasses) || []);
    }).catch(function (e) {
      S.collecting = false; lastCollect = { cle: '', t: 0 };
      if (my === S.seq) { status.textContent = e && e.trop ? 'Beaucoup de recherches en peu de temps : patientez une minute, puis relancez la recherche.' : ''; render(); }
    });
  }
  function suivre(my, chasses) {
    var ids = [], vus = {}, t0 = Date.now();
    chasses.forEach(function (c) { if (c && c.id) { ids.push(c.id); vus[c.id] = c.offres_nouvelles || 0; } });
    if (!ids.length) { fin(my, chasses); return; }
    // la page fait avancer la recherche sur le serveur, sans attendre une tâche planifiée (D-086) : deux demandes à la fois
    var arret = false, moteur = '';
    chasses.forEach(function (c) { if (c && c.avancer) { moteur = c.avancer; } });
    function pousser() {
      if (arret || !moteur || my !== S.seq || Date.now() - t0 > 150000) { return; }
      var d = Date.now();
      var suite = function () { setTimeout(pousser, Math.max(400, 3000 - (Date.now() - d))); };
      fetch(BASE + moteur, { method: 'POST', headers: { Accept: 'application/json' } }).then(suite, suite);
    }
    pousser(); setTimeout(pousser, 1500);
    (function tour() {
      if (my !== S.seq) { return; }
      Promise.all(ids.map(function (id) {
        return fetch(OPP + 'chasse/' + encodeURIComponent(id), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (x) { if (x && x.quota) { S.quota = x.quota; } return x && x.chasse; }, function () { return null; });
      })).then(function (etats) {
        if (my !== S.seq) { return; }
        etats = etats.filter(Boolean);
        var canaux = [], neuf = false, fini = etats.length > 0;
        etats.forEach(function (e) {
          (e.canaux_en_cours || []).forEach(function (c) { if (canaux.indexOf(c) < 0) { canaux.push(c); } });
          if ((e.offres_nouvelles || 0) > (vus[e.id] || 0)) { neuf = true; vus[e.id] = e.offres_nouvelles; }
          if (!e.termine) { fini = false; }
        });
        if (fini || Date.now() - t0 > 150000) { arret = true; fin(my, etats); return; }
        status.innerHTML = '<span class="js-spin"></span> ' + esc('Je cherche pour vous' + (canaux.length ? ' sur ' + canaux.join(', ') : '') + '…');
        var next = function () { setTimeout(tour, Date.now() - t0 > 60000 ? 10000 : Date.now() - t0 < 15000 ? 1500 : 3000); };
        if (neuf) { rafraichir(my).then(next, next); } else { next(); }
      });
    })();
  }
  /** Recharge la liste en place (sans squelette), pour insérer les offres nouvelles trouvées par la chasse. */
  function rafraichir(my) {
    var url = S.recoMode ? API + 'recommandees?pays=' + encodeURIComponent(paysIn.value) : API + 'recherche?' + params('page=1');
    return fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (my !== S.seq || !d || !d.offers) { return; }
      S.ailleurs = S.recoMode ? [] : d.ailleurs || []; S.page = 1; S.offers = d.offers; S.total = S.recoMode ? d.offers.length : (d.total || 0); if (!S.recoMode) { S.sugg = d.suggestions || []; }
      render();
    });
  }
  function fin(my, etats) {
    if (my !== S.seq) { return; }
    S.collecting = false; S.fouille = etats || [];
    var limite = !!(S.quota && S.quota.motif);
    if (limite && !S.offers.length) { quota(S.quota, false); }
    var epuise = (etats || []).some(function (e) { return e && e.budget_epuise; });
    var done = function () { if (my !== S.seq) { return; } status.textContent = S.dejaFouille ? 'Cette recherche a déjà été faite à fond il y a peu : voici tout ce qui a été trouvé. Les nouvelles offres s\'ajoutent ici dès qu\'elles sont publiées.' : ''; S.dejaFouille = false; plusBtn.hidden = GUEST || BASEONLY || limite || epuise || paysIn.value === 'ALL' || S.savedMode; render();
      // moins de 5 offres : le site va plus loin tout seul, une fois par recherche, sans attendre un clic (D-164)
      var cle = JSON.stringify(args());
      if (!plusBtn.hidden && !S.recoMode && qIn.value.trim() && (etats || []).length && S.total < 5 && S.etendue !== cle) { plusLoin(true); } };
    rafraichir(my).then(done, done);
  }
  /** Ce qui a été fouillé, et quoi faire ensuite : jamais un simple « aucune offre disponible ». */
  function fouilleTxt() {
    var f = S.fouille, canaux = [];
    if (!f || !f.length) { return 'Aucune offre ne correspond pour le moment. Essayez un autre intitulé, retirez le lieu ou changez de pays.'; }
    var epuise = false;
    f.forEach(function (e) { epuise = epuise || e.budget_epuise; (e.canaux_fouilles || []).forEach(function (c) { if (canaux.indexOf(c) < 0) { canaux.push(c); } }); });
    return esc('Aucune offre trouvée pour le moment.' + (canaux.length ? ' J’ai fouillé : ' + canaux.join(', ') + ' (7 derniers jours).' : '')
      + (BASEONLY ? '' : epuise ? ' Je reprends la recherche approfondie demain.' : ' Je peux chercher plus loin : synonymes, pays entier, autres réseaux.'))
      + '<span class="js-sugg">' + (epuise || BASEONLY ? '' : '<button type="button" data-plus>Chercher plus loin</button>') + (lieuIn.value.trim() ? '<button type="button" data-sansville>Sans la ville</button>' : '') + '</span>';
  }
  function plusLoin(auto) {
    auto = auto === true;
    S.etendue = JSON.stringify(args());
    if (GUEST || BASEONLY) { return; }
    var my = ++S.seq; S.collecting = true; plusBtn.hidden = true;
    status.innerHTML = '<span class="js-spin"></span> ' + (auto ? 'Peu d’offres pour l’instant : je continue avec les métiers proches, tout le pays et d’autres réseaux…' : 'Je cherche plus loin : synonymes, pays entier, autres réseaux…');
    var corps = args(); if (auto) { corps.auto = 1; }
    postJson(OPP + 'plus', corps).then(function (d) {
      if (my !== S.seq) { return; }
      if (d && d.quota) { S.quota = d.quota; if (d.quota.motif && !(d.chasses || []).length) { quota(d.quota, true); S.collecting = false; status.textContent = ''; render(); return; } }
      suivre(my, (d && d.chasses) || []);
    })
      .catch(function () { S.collecting = false; if (my === S.seq) { status.textContent = ''; render(); } });
  }
  plusBtn.addEventListener('click', plusLoin);
  // Recherches récentes (historique des utilisateurs inscrits) : un clic relance la recherche
  var recent = document.getElementById('jsRecent');
  function recentes() {
    if (GUEST || !recent) { return; }
    return fetch(OPP + 'historique', { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      var l = (d && d.recherches) || [];
      recent.hidden = !l.length;
      recent.innerHTML = l.length ? '<div class="js-recent-h"><span>Vos recherches (' + l.length + ')</span>'
        + '<button type="button" class="js-recent-x" data-hall aria-expanded="false" hidden>Voir tout</button>'
        + '<button type="button" class="js-recent-x" data-hclear>Effacer</button></div><div class="js-recent-l">' + l.map(function (h) {
        // D-051 : la recherche entière, pas seulement le métier : « comptable · Lomé · Togo · Emploi »
        var parts = [h.requete || 'Toutes les offres'];
        if (h.ville) { parts.push(h.ville); }
        if (h.pays && h.pays !== 'ALL') { parts.push(PAYS.fr[h.pays] || h.pays); }
        var SV = { emploi: 'Emploi', stage: 'Stage', bourse: 'Bourse' }; if (SV[h.service]) { parts.push(SV[h.service]); }
        var lib = parts.join(' · ');
        return '<span class="js-hr"><button type="button" data-hq="' + esc(h.requete) + '" data-hv="' + esc(h.ville || '') + '" data-hp="' + esc(h.pays) + '" data-hc="' + esc(h.service) + '" title="Relancer : ' + esc(lib) + '">' + esc(lib) + '</button><button type="button" data-hx aria-label="Retirer la recherche ' + esc(lib) + '" title="Retirer">×</button></span>';
      }).join('') + '</div>' : '';
      recentVoirTout();
      var copie = document.getElementById('jsPrRech');   // la même liste dans « Ce que je cherche »
      if (copie) { copie.innerHTML = l.length ? recent.querySelector('.js-recent-l').innerHTML : '<span class="js-pr-vide">Aucune recherche gardée.</span>'; }
    }).catch(function () {});
  }
  /** « Voir tout » n'apparaît que si la liste dépasse la ligne (ou pour la replier). */
  function recentVoirTout() {
    var l = recent.querySelector('.js-recent-l'), b = recent.querySelector('[data-hall]');
    if (!l || !b) { return; }
    var ouvert = recent.classList.contains('is-open');
    b.hidden = !ouvert && l.scrollWidth <= l.clientWidth + 1;
    b.textContent = ouvert ? 'Réduire' : 'Voir tout';
    b.setAttribute('aria-expanded', String(ouvert));
  }
  if (recent) {
    window.addEventListener('resize', recentVoirTout);
    recent.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) { return; }
      if (b.hasAttribute('data-hx')) { retirerRecherche(b); return; }
      if (b.hasAttribute('data-hall')) { recent.classList.toggle('is-open'); recentVoirTout(); return; }
      if (b.hasAttribute('data-hclear')) { fetch(OPP + 'historique', { method: 'DELETE', headers: { Accept: 'application/json' } }).then(function () { recentes(); }); return; }
      relancer(b);
    });
  }
  function relancer(b) {
      qIn.value = b.getAttribute('data-hq') || ''; lieuIn.value = b.getAttribute('data-hv') || ''; var hp = b.getAttribute('data-hp'); if (hp && PAYS.fr[hp]) { setPays(hp); }
      var hc = b.getAttribute('data-hc'); if (hc && CAT_TXT[hc] && hc !== S.cat) { setCat(hc, true); }
      run(true);
  }
  /** Retire une seule recherche : elle disparaît tout de suite et ne sert plus à choisir les offres. */
  function retirerRecherche(x) {
    var b = x.previousElementSibling, bloc = x.parentNode; bloc.style.opacity = '.45'; x.disabled = true;
    fetch(OPP + 'historique', { method: 'DELETE', headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ requete: b.getAttribute('data-hq') || '', ville: b.getAttribute('data-hv') || '', pays: b.getAttribute('data-hp') || '', service: b.getAttribute('data-hc') || '' }) })
      .then(function (r) { if (!r.ok) { throw 0; } return recentes(); })
      .catch(function () { bloc.style.opacity = ''; x.disabled = false; if (window.showToast) { window.showToast('Impossible de retirer cette recherche. Réessayez.', 'error'); } });
  }
  recentes();
  // explicit = l'utilisateur a demandé la recherche (bouton, Entrée, pays, recherche récente, suggestion) : la plateforme repart
  // chercher à chaque fois, un palier plus loin si la même recherche vient d'être faite (19/12/2026) ; sinon (ouverture de la page,
  // onglet) seulement quand la base n'a rien.
  function run(explicit) {
    profil(false); if (S.recoMode) { tabs(false); }
    S.demande = !!explicit;
    try { localStorage.setItem('ph_jobs_pays', paysIn.value); } catch (e) {}
    S.fouille = null; plusBtn.hidden = true;
    load(1, function (d) {
      var pl = document.getElementById('jsPlan');
      if (pl) { pl.hidden = !(d.plan_limite && d.invitation); if (!pl.hidden) { pl.innerHTML = esc(d.invitation) + ' <a href="' + BASE + '/utilisateur/abonnement">Voir les abonnements</a>'; } }
      S.quota = d.quota || S.quota;
      var limite = !!(d.quota && d.quota.motif);
      if (limite) { S.collecting = false; }   // en limite : la recherche reste dans la base, rien n'est lancé sur Internet
      if (explicit && limite) { quota(d.quota, true); }   // limite atteinte : toujours expliquée, même avec des offres enregistrées (D-132)
      if ((d.stale || explicit) && !BASEONLY && !limite) { collect(undefined, explicit); } if (explicit) { setTimeout(recentes, 400); } });   // même sans mot-clé : offres de tout métier du pays
  }
  form.addEventListener('submit', function (e) { e.preventDefault(); run(true); });
  // pays : choisi dans la liste OU tapé (n'importe quel pays) ; validé au choix, à Entrée ou en quittant le champ
  function paysPick(strict) {
    var c = paysCode(paysTxt.value);
    if (!c) { if (strict) { paysTxt.classList.add('is-bad'); paysTxt.title = 'Pays non reconnu : choisissez-le dans la liste.'; } return; }
    var changed = c !== paysIn.value; setPays(c); if (changed) { if (S.recoMode) { reco(false); } else { run(!!qIn.value.trim()); } }
  }
  paysTxt.addEventListener('input', function () { paysTxt.classList.remove('is-bad'); if (PAYS.fr[paysCode(paysTxt.value)] === paysTxt.value) { paysPick(false); } });
  paysTxt.addEventListener('change', function () { paysPick(true); });
  paysTxt.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); paysPick(true); } });
  // Liste déroulante des pays (D-048) : s'ouvre au clic, se filtre en tapant (nom français ou anglais), flèches + Entrée
  var pop = document.getElementById('jsPaysPop'), popAct = -1;
  function popItems() { return pop ? Array.prototype.slice.call(pop.querySelectorAll('li[data-code]')) : []; }
  function popOpen(all) {
    if (!pop) { return; }
    var k = all ? '' : norm(paysTxt.value).replace(/[^a-z0-9]/g, ''), html = all ? '<li class="js-combo-vide" role="presentation">Écrivez le nom de votre pays, ou choisissez</li>' : '', n = 0, sep = false, codes = Object.keys(PAYS.fr);
    codes.forEach(function (code, i) {
      var fr = PAYS.fr[code], en = PAYS.en[code] || '';
      if (k && norm(fr).replace(/[^a-z0-9]/g, '').indexOf(k) < 0 && norm(en).replace(/[^a-z0-9]/g, '').indexOf(k) < 0 && code.toLowerCase() !== k) { return; }
      if (!k && !sep && i > 0 && code !== 'ALL' && !(code in (window.PH_JOBS_PROCHES || {}))) { html += '<li class="js-combo-sep" role="presentation">Tous les pays du monde</li>'; sep = true; }
      html += '<li role="option" data-code="' + esc(code) + '" aria-selected="' + (code === paysIn.value) + '">' + esc(fr) + '</li>'; n++;
    });
    pop.innerHTML = n ? html : '<li class="js-combo-vide" role="presentation">Aucun pays ne correspond</li>';
    pop.hidden = false; paysTxt.setAttribute('aria-expanded', 'true'); popAct = -1;
    var sel = pop.querySelector('[aria-selected="true"]'); if (sel && all) { sel.scrollIntoView({ block: 'nearest' }); }
  }
  function popClose() { if (pop) { pop.hidden = true; } paysTxt.setAttribute('aria-expanded', 'false'); }
  function popChoisir(code) { popClose(); var changed = code !== paysIn.value; setPays(code); if (changed) { lieuIn.value = ''; if (S.recoMode) { reco(false); } else { run(!!qIn.value.trim()); } } }
  if (pop) {
    pop.addEventListener('mousedown', function (e) { var li = e.target.closest('li[data-code]'); if (li) { e.preventDefault(); popChoisir(li.getAttribute('data-code')); } });
    paysTxt.addEventListener('click', function () { if (pop.hidden) { paysTxt.select(); popOpen(true); } });
    paysTxt.addEventListener('input', function () { popOpen(false); });
    paysTxt.addEventListener('keydown', function (e) {
      var it = popItems();
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (pop.hidden) { popOpen(true); it = popItems(); } popAct = Math.max(0, Math.min(it.length - 1, popAct + (e.key === 'ArrowDown' ? 1 : -1))); it.forEach(function (li, i) { li.classList.toggle('is-act', i === popAct); }); if (it[popAct]) { it[popAct].scrollIntoView({ block: 'nearest' }); } }
      else if (e.key === 'Enter' && !pop.hidden && it[popAct >= 0 ? popAct : 0] && (popAct >= 0 || it.length === 1)) { e.preventDefault(); e.stopImmediatePropagation(); popChoisir(it[popAct >= 0 ? popAct : 0].getAttribute('data-code')); }
      else if (e.key === 'Escape') { popClose(); setPays(paysIn.value); }
    });
    paysTxt.addEventListener('blur', function () { setTimeout(function () { popClose(); if (!paysCode(paysTxt.value)) { setPays(paysIn.value); } }, 120); });
  }
  // villes du pays choisi (proposées dans le champ « Ville »), renvoyées par le serveur avec chaque recherche
  var villesList = document.getElementById('jsVillesList');
  function villes(l) { if (villesList && l) { villesList.innerHTML = l.map(function (v) { return '<option value="' + esc(v) + '"></option>'; }).join(''); } }
  dateIn.addEventListener('change', render);
  more.addEventListener('click', function () { load(S.page + 1); });
  // « Recommandées pour vous » (modèle simoon-cv) : offres qui correspondent aux métiers et à la ville de vos CV
  var tabAll = document.getElementById('jsTabAll'), tabReco = document.getElementById('jsTabReco');
  // « Ce que je cherche » est un vrai onglet : ouvert, il remplace la liste ; un autre onglet ou une recherche le referme (D-160)
  function profilOuvert() { var p = document.getElementById('jsPr'); return !!p && !p.hidden; }
  function profil(ouvrir) {
    var p = document.getElementById('jsPr'), b = document.getElementById('jsTabPr'); if (!p || !b) { return; }
    p.hidden = !ouvrir; b.classList.toggle('on', ouvrir); b.setAttribute('aria-selected', String(ouvrir)); tabs(S.recoMode);
  }
  function tabs(reco) { S.recoMode = reco; var pr = profilOuvert(), a = !reco && !pr, r = reco && !pr; tabAll.classList.toggle('on', a); tabReco.classList.toggle('on', r); tabAll.setAttribute('aria-selected', String(a)); tabReco.setAttribute('aria-selected', String(r));
    if (!reco) { ['jsNouv', 'jsSug'].forEach(function (id) { var el = document.getElementById(id); if (el) { el.hidden = true; } }); } }
  function reco(collected) {
    var my = ++S.seq; tabs(true); S.savedMode = false; savedBtn.classList.remove('on'); savedBtn.setAttribute('aria-pressed', 'false');
    if (!collected) { list.innerHTML = '<div class="js-skel"></div><div class="js-skel"></div>'; }
    return fetch(API + 'recommandees?pays=' + encodeURIComponent(paysIn.value), { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (my !== S.seq) { return; }
      S.offers = d.offers || []; S.total = S.offers.length; status.textContent = '';
      bandeaux(d);
      if (!(d.titres || []).length && !(d.competences || []).length) { list.innerHTML = '<div class="js-empty">Créez un CV ou un portfolio (poste visé, compétences) : les offres qui correspondent à votre profil et à votre ville apparaîtront ici. En attendant, ouvrez « Tout ».</div>'; more.hidden = true; return; }
      render();
      if (!collected && (d.stale || []).length) {   // métier jamais cherché récemment : collecte en arrière-plan, puis mise à jour
        collect(d.stale[0]);
      }
    }).catch(function () { if (my === S.seq) { list.innerHTML = '<div class="js-empty">Impossible de charger les offres. Vérifiez votre connexion.</div>'; } });
  }
  // « Nouveau depuis ta dernière visite » et une suggestion à la fois pour compléter le profil (§ 9 ter) ; rien d'alarmant
  var nouvEl = document.getElementById('jsNouv'), sugEl = document.getElementById('jsSug');
  function bandeaux(d) {
    var n = (d && d.nouvelles) || 0;
    nouvEl.hidden = !(S.recoMode && n > 0);
    nouvEl.textContent = n > 0 ? 'Nouveau depuis votre dernière visite : ' + n + ' offre' + (n > 1 ? 's' : '') + '.' : '';
    var s = d && d.suggestion;
    sugEl.hidden = !(S.recoMode && s);
    sugEl.innerHTML = s ? '<span>' + esc(s.texte) + '</span><button type="button" data-sug="' + esc(s.cle) + '">Ne plus afficher</button>' : '';
  }
  sugEl.addEventListener('click', function (e) {
    var b = e.target.closest('[data-sug]'); if (!b) { return; }
    sugEl.hidden = true; postJson(OPP + 'suggestion/masquer', { cle: b.getAttribute('data-sug') }).catch(function () {});
  });
  // « Ce que je cherche » : profil de recherche visible et modifiable (§ 11), sans rechargement de la page
  var prBtn = document.getElementById('jsTabPr'), prEl = document.getElementById('jsPr'), PR = null;
  var PR_AXES = [['metiers', 'Métiers', 'Ajouter un métier'], ['villes', 'Villes', 'Ajouter une ville'], ['competences', 'Compétences', 'Ajouter une compétence']];
  var PR_AIDE = { metiers: 'Les postes que vous visez. Ils servent à choisir les offres.', villes: 'Où vous voulez travailler. Vide : tout le pays choisi.', competences: 'Ce que vous savez faire, pas vos loisirs. Elles servent à classer les offres.' };
  function prPeindre(msg) {
    // D-051 : une ligne par réglage (libellé et explication à gauche, champ à droite), puces, cases en pastilles, interrupteurs
    var h = '<div class="js-pr-h"><h3>Ce que je cherche</h3><p>La plateforme choisit et classe les offres d’après ces réglages. Ils se complètent tout seuls avec vos CV et vos recherches ; vous pouvez les corriger ici.</p></div>';
    PR_AXES.forEach(function (a) {
      h += '<div class="js-pr-l"><div class="js-pr-k"><b>' + a[1] + '</b><small>' + PR_AIDE[a[0]] + '</small></div><div class="js-pr-c">' + (PR[a[0]] || []).map(function (x, i) {
        return '<span class="js-pr-chip">' + esc(x.libelle) + '<button type="button" data-prx="' + a[0] + '" data-pri="' + i + '" aria-label="Retirer ' + esc(x.libelle) + '">×</button></span>';
      }).join('') + '<input type="text" maxlength="60" data-pra="' + a[0] + '" placeholder="+ ' + a[2] + '" aria-label="' + a[2] + '"></div></div>';
    });
    h += '<div class="js-pr-l"><div class="js-pr-k"><b>Vos recherches</b><small>Elles aident aussi à choisir vos offres. Touchez une recherche pour la relancer, × pour la retirer.</small></div><div class="js-pr-c js-pr-rech" id="jsPrRech">'
      + ((recent && recent.querySelector('.js-recent-l')) ? recent.querySelector('.js-recent-l').innerHTML : '<span class="js-pr-vide">Aucune recherche gardée.</span>') + '</div></div>';
    var sv = (PR.services || []).map(function (x) { return x.libelle; });
    h += '<div class="js-pr-l"><div class="js-pr-k"><b>Types d’offres</b><small>Aucun coché : tous les types.</small></div><div class="js-pr-c">' + [['emploi', 'Emploi'], ['stage', 'Stage'], ['bourse', 'Bourse']].map(function (s) {
      return '<label class="js-pr-pill"><input type="checkbox" data-prs="' + s[0] + '"' + (sv.indexOf(s[0]) >= 0 ? ' checked' : '') + '><span>' + s[1] + '</span></label>';
    }).join('') + '</div></div>';
    h += '<div class="js-pr-l"><div class="js-pr-k"><b>Alertes et recruteurs</b><small>Vous pouvez changer d’avis à tout moment.</small></div><div class="js-pr-o">'
      + '<label class="js-pr-sw"><input type="checkbox" data-pro="alertes_actives"' + (PR.alertes_actives !== false ? ' checked' : '') + '><i aria-hidden="true"></i><span>Me prévenir quand une nouvelle offre correspond</span></label>'
      + '<label class="js-pr-sw"><input type="checkbox" data-pro="alertes_email"' + (PR.alertes_email ? ' checked' : '') + '><i aria-hidden="true"></i><span>Aussi par e-mail (un message toutes les 6 heures au plus)</span></label>'
      + '<label class="js-pr-sw"><input type="checkbox" data-pro="visible_recruteurs"' + (PR.visible_recruteurs !== false ? ' checked' : '') + '><i aria-hidden="true"></i><span>Les recruteurs peuvent voir ma fiche anonyme (sans nom ni contact) et me proposer un échange</span></label></div></div>';
    h += '<div class="js-pr-a">' + (msg ? '<span class="js-pr-m">' + esc(msg) + '</span>' : '') + '<button type="button" class="js-pr-v" data-prvide>Vider</button><button type="button" data-prok>Enregistrer</button></div>';
    prEl.innerHTML = h;
  }
  function prAjouterSaisies() {
    prEl.querySelectorAll('[data-pra]').forEach(function (inp) {
      var v = inp.value.trim(), axe = inp.getAttribute('data-pra');
      if (v && !(PR[axe] || []).some(function (x) { return x.libelle.toLowerCase() === v.toLowerCase(); })) { (PR[axe] = PR[axe] || []).push({ libelle: v, poids: 1 }); }
    });
  }
  function prCharger() {
    return fetch(OPP + 'profil', { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (d && d.success) { PR = d.profil; prPeindre(''); } else { prEl.innerHTML = '<p>' + esc((d && d.message) || 'Profil indisponible.') + '</p>'; }
    });
  }
  if (prBtn && prEl) {
    prBtn.addEventListener('click', function () {
      if (profilOuvert()) { return; }
      profil(true); { prEl.innerHTML = '<p class="js-pr-load">Chargement de vos réglages…</p>'; prCharger().catch(function () { prEl.innerHTML = '<p>Impossible de charger le profil.</p>'; }); }
    });
    prEl.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && e.target.hasAttribute('data-pra')) { e.preventDefault(); prAjouterSaisies(); prPeindre(''); var n = prEl.querySelector('[data-pra="' + e.target.getAttribute('data-pra') + '"]'); if (n) { n.focus(); } }
    });
    prEl.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b || !PR) { return; }
      if (b.hasAttribute('data-hx')) { retirerRecherche(b); return; }
      if (b.hasAttribute('data-hq')) { relancer(b); return; }
      if (b.hasAttribute('data-prx')) { prAjouterSaisies(); PR[b.getAttribute('data-prx')].splice(+b.getAttribute('data-pri'), 1); prPeindre(''); return; }
      if (b.hasAttribute('data-prok')) {
        prAjouterSaisies();
        var corps = { services: [] };
        PR_AXES.forEach(function (a) { corps[a[0]] = (PR[a[0]] || []).map(function (x) { return x.libelle; }); });
        prEl.querySelectorAll('[data-prs]').forEach(function (c) { if (c.checked) { corps.services.push(c.getAttribute('data-prs')); } });
        prEl.querySelectorAll('[data-pro]').forEach(function (c) { corps[c.getAttribute('data-pro')] = c.checked; });
        b.disabled = true;
        fetch(OPP + 'profil', { method: 'PUT', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(corps) })
          .then(function (r) { return r.json(); }).then(function (d) { if (d && d.success) { PR = d.profil; prPeindre('Profil enregistré.'); if (S.recoMode) { reco(true); } } else { b.disabled = false; } })
          .catch(function () { b.disabled = false; });
        return;
      }
      if (b.hasAttribute('data-prvide')) {
        fetch(OPP + 'profil', { method: 'DELETE', headers: { Accept: 'application/json' } }).then(function () { return prCharger(); }).then(function () { prPeindre('Profil vidé : il repart de vos CV.'); if (S.recoMode) { reco(true); } });
      }
    });
  }
  // Réglages incomplets : une fenêtre explique ce qui manque et ce que cela change, une fois tous les 4 jours au plus (D-168)
  var INVITE = { metiers: ['Le métier que vous visez', 'Sans lui, la plateforme ne sait pas quelles offres choisir pour vous.'],
    villes: ['Votre ville', 'Les offres proches de chez vous passent devant les autres.'],
    competences: ['Vos compétences (trois au moins)', 'Une offre qui demande ce que vous savez faire monte en haut de la liste.'] };
  function inviter() {
    if (GUEST || !prBtn || !prEl || profilOuvert() || VENUE) { return; }
    try { if (+localStorage.getItem('ph_profil_non') > Date.now()) { return; } } catch (e) {}
    if ([].some.call(document.querySelectorAll('dialog[open],[aria-modal=true]'), function (x) { return x.getClientRects().length && getComputedStyle(x).visibility !== 'hidden'; }) || document.querySelector('.phv-p')) { return; }
    fetch(OPP + 'profil', { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      var m = (d && d.success && d.profil.manque) || [], f = document.createElement('dialog');
      if (!m.length || !f.showModal || profilOuvert()) { return; }
      f.className = 'js-inv'; f.setAttribute('aria-labelledby', 'jsInvT');
      f.innerHTML = '<h2 id="jsInvT">De meilleures offres en une minute</h2><p>Il manque ' + (m.length > 1 ? 'quelques informations' : 'une information') + ' pour trouver les offres qui vous conviennent :</p><ul>'
        + m.map(function (k) { return '<li><b>' + INVITE[k][0] + '</b><span>' + INVITE[k][1] + '</span></li>'; }).join('')
        + '</ul><p>Vous pourrez changer ces réglages quand vous voulez.</p><button type="button" data-oui>Compléter maintenant</button><button type="button" data-non>Plus tard</button>';
      function fermer() { try { localStorage.setItem('ph_profil_non', Date.now() + 4 * 864e5); } catch (e) {} f.close(); f.remove(); }
      f.querySelector('[data-non]').onclick = fermer;
      f.querySelector('[data-oui]').onclick = function () {
        fermer(); prBtn.click();
        var n = 0, t = setInterval(function () { var c = prEl.querySelector('[data-pra="' + m[0] + '"]'); if (c || ++n > 40) { clearInterval(t); if (c) { c.scrollIntoView({ block: 'center' }); c.focus(); } } }, 100);
      };
      f.addEventListener('cancel', function (e) { e.preventDefault(); fermer(); });
      document.body.appendChild(f); f.showModal();
    }).catch(function () {});
  }
  setTimeout(inviter, 4000);
  // Alertes (§ 12.1) : « N nouvelles offres correspondent à ton profil » ; demandes des recruteurs (§ 12.4) : accepter ou refuser
  var alEl = document.getElementById('jsAl'), relEl = document.getElementById('jsRel');
  function alertes() {
    if (!alEl) { return; }
    fetch(OPP + 'alertes', { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      var n = (d && d.nb) || 0; alEl.hidden = !n;
      alEl.innerHTML = n ? '<span>' + n + (n > 1 ? ' nouvelles offres correspondent' : ' nouvelle offre correspond') + ' à votre profil.</span><button type="button" data-alvoir>Voir</button>' : '';
    }).catch(function () {});
  }
  if (alEl) {
    alEl.addEventListener('click', function (e) {
      if (!e.target.closest('[data-alvoir]')) { return; }
      alEl.hidden = true; postJson(OPP + 'alertes/lues', {}).catch(function () {}); profil(false); reco(false);
    });
  }
  function relations() {
    if (!relEl) { return; }
    fetch(OPP + 'relations', { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      var l = ((d && d.demandes) || []).filter(function (x) { return x.statut === 'demandee' || x.statut === 'acceptee'; });
      relEl.hidden = !l.length;
      relEl.innerHTML = l.length ? '<p><b>Des recruteurs s’intéressent à votre profil.</b> Vos coordonnées ne sont transmises que si vous acceptez.</p>' + l.map(function (x) {
        var quoi = esc(x.titre) + (x.employeur ? ' · ' + esc(x.employeur) : '') + (x.lieu ? ' · ' + esc(x.lieu) : '');
        if (x.statut === 'acceptee') {
          var c = x.contact || {};
          return '<div class="js-rel-i"><span>' + quoi + ' — accepté. Contact : ' + esc([c.email, c.tel].filter(Boolean).join(' · ')) + '</span></div>';
        }
        return '<div class="js-rel-i"><span>' + quoi + '</span><button type="button" data-rel="' + x.id + '" data-rep="accepter">Accepter</button><button type="button" class="js-rel-n" data-rel="' + x.id + '" data-rep="refuser">Refuser</button></div>';
      }).join('') : '';
    }).catch(function () {});
  }
  if (relEl) {
    relEl.addEventListener('click', function (e) {
      var b = e.target.closest('[data-rel]'); if (!b) { return; }
      b.disabled = true; postJson(OPP + 'relations/' + b.getAttribute('data-rel'), { reponse: b.getAttribute('data-rep') }).then(relations, relations);
    });
  }
  if (!GUEST) { alertes(); relations(); }
  tabReco.addEventListener('click', function () { profil(false); reco(false); });
  tabAll.addEventListener('click', function () { tabs(false); run(); });
  savedBtn.addEventListener('click', function () {
    profil(false);
    if (S.savedMode) { if (S.recoMode) { reco(false); } else { run(); } return; }
    var my = ++S.seq; S.savedMode = true; savedBtn.setAttribute('aria-pressed', 'true'); savedBtn.classList.add('on'); status.textContent = '';
    fetch(API + 'enregistrees', { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (my !== S.seq) { return; } S.offers = d.offers || []; S.total = S.offers.length; render();
    });
  });

  function find(id) { return S.offers.concat(S.ailleurs || []).filter(function (o) { return o.id === id; })[0] || null; }
  function toggleSave(o) {
    var fd = new FormData(); fd.append('offer_id', o.id);
    return fetch(SAVE, { method: 'POST', body: fd, headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (d && d.success) { o.saved = d.statut === 'enregistre'; render(); paintDrawer(); }
    });
  }
  function paintDrawer() {
    var o = S.current; if (!o) { return; }
    drSave.innerHTML = STAR + (o.saved ? 'Sauvegardée' : 'Sauvegarder'); drSave.classList.toggle('on', o.saved);
  }
  // Paragraphes séparés par une ligne vide → <p> à marge courte ; retours à la ligne simples → <br>.
  function descHtml(t) { return String(t).split(/\n{2,}/).map(function (p) { return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>'; }).join(''); }
  // Fiche de l'offre : source, entreprise ou auteur, lieu, pays, contrat, date, date limite, salaire, contacts repérés dans le texte
  function facts(o) {
    var f = o.infos || {}, rows = [];
    function row(k, v) { if (v) { rows.push('<div class="js-fact"><dt>' + k + '</dt><dd>' + v + '</dd></div>'); } }
    row('Source', o.source ? '<a href="' + esc(o.lien) + '" target="_blank" rel="noopener">' + esc(o.source) + '</a>' : esc(o.reseau || hostOf(o.lien)));
    row(o.reseau ? 'Publié par' : 'Entreprise', esc(o.employeur && o.employeur !== o.reseau ? o.employeur : ''));
    row('Lieu', esc([o.lieu, o.pays].filter(function (x, i, a) { return x && a.indexOf(x) === i && !(i && a[0].indexOf(x) >= 0); }).join(', ')));
    row('Contrat', esc(o.contrat || f.contrat || ''));
    row('Publiée', esc(ago(o.publie)));
    row('Date limite', esc(f.limite || ''));
    row('Salaire', esc(f.salaire || ''));
    row('E-mail', (f.emails || []).map(function (m) { return '<a href="mailto:' + esc(m) + '">' + esc(m) + '</a>'; }).join('<br>'));
    row('Téléphone', (f.tels || []).map(function (t) { return '<a href="tel:' + esc(t.replace(/[^\d+]/g, '')) + '">' + esc(t) + '</a>'; }).join('<br>'));
    if (o.domaine) { row('Domaine', esc(o.domaine)); }
    return '<dl class="js-facts">' + rows.join('') + '</dl>';
  }
  function hostOf(u) { try { return new URL(u).hostname.replace(/^www\./, ''); } catch (e) { return ''; } }
  // Compatibilité avec les CV de la personne (D-176) : chaque point dit oui ou non, et pourquoi
  var OUI = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>', NON = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  function compat(o) {
    function poser(h) { var z = document.getElementById('jsCompat'); if (z && S.current === o) { z.innerHTML = h; } }
    function peindre(d) {
      if (d.etat === 'sans_cv') { poser('<p class="js-cp-non">Enregistrez votre CV pour voir si cette annonce vous convient. <a href="' + BASE + '/utilisateur/cv">Créer mon CV</a></p>'); return; }
      if (d.etat !== 'ok') { poser('<p class="js-cp-non">L’annonce ou votre CV ne dit pas assez de choses pour calculer la compatibilité.</p>'); return; }
      poser('<details class="js-cp" open><summary><span>Compatibilité avec votre profil : <b data-n="' + (d.note >= 65 ? 'bon' : d.note >= 40 ? 'moyen' : 'bas') + '">' + d.note + '/100</b></span></summary><ul>'
        + d.points.map(function (p) { return '<li class="' + (p.ok ? 'oui' : 'non') + '">' + (p.ok ? OUI : NON) + '<span>' + esc(p.texte) + '</span></li>'; }).join('') + (d.court ? '<li class="js-cp-c">L’annonce ou votre CV donne peu de détails : la note reste prudente.</li>' : '') + '</ul></details>');
    }
    if (GUEST) { peindre({ etat: 'sans_cv' }); return; }
    if (o._cp) { peindre(o._cp); return; }
    poser('<p class="js-cp-non">Compatibilité avec votre profil…</p>');
    fetch(API + 'compatibilite/' + o.id, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) { if (!d || !d.success) { throw new Error(); } o._cp = d; peindre(d); }).catch(function () { poser(''); });
  }
  function openDrawer(o) {
    S.current = o;
    drT.textContent = o.titre;
    drB.innerHTML = '<div class="js-dr-top">' + logo(o) + '<div><h2>' + esc(o.titre) + '</h2><p class="js-emp">' + esc(o.employeur) + '</p></div></div>'
      + '<div id="jsCompat" aria-live="polite"></div>' + facts(o)
      + '<h3 class="js-dr-sub">' + (o.reseau ? 'Texte de la publication' : 'Description') + '</h3>'
      + '<div class="js-desc" id="jsDesc" dir="auto">' + descHtml(o.description || o.resume || 'Description complète sur le site d’origine.') + '</div>'
      + (o.reseau ? '<p class="js-dr-note">Publication ' + esc(o.reseau) + ' : le texte complet, les commentaires et la façon de postuler se trouvent sur la publication (« Ouvrir le site »). Les coordonnées repérées dans le texte sont reprises ci-dessus.</p>' : '')
      + '<p class="js-desc-load" id="jsDescLoad" hidden>Chargement de la description complète…</p>';
    if (o.lien) { drVoir.href = o.lien; drVoir.hidden = false; } else { drVoir.hidden = true; }
    // Seul un extrait est connu (Google, flux RSS) : le serveur lit la page d'origine et renvoie le texte complet.
    // La fenêtre s'ouvre tout de suite avec l'extrait ; le texte complet arrive ensuite (souvent déjà préchargé au survol).
    paintDrawer(); compat(o);
    ov.hidden = false; document.body.style.overflow = 'hidden';
    void ov.offsetWidth; ov.classList.add('open');   // ouverture immédiate (la transition CSS part de l'état fermé)
    if (!o.full && (o.description || '').length < 700 && !SOCIAL.test(o.lien || '')) {
      var ld = document.getElementById('jsDescLoad'); ld.hidden = false;
      prefetch(o).then(function () {
        if (S.current === o) { document.getElementById('jsDesc').innerHTML = descHtml(o.description || o.resume || 'Description complète sur le site d’origine.'); document.getElementById('jsDescLoad').hidden = true; }
      });
    }
  }
  // Préchargement du texte complet : au survol / à l'appui sur une offre, et pour les 3 premières de la liste.
  var SOCIAL = /^https?:\/\/([a-z0-9-]+\.)*(linkedin\.com|facebook\.com|fb\.com)\//i;
  function prefetch(o) {
    if (o.full || (o.description || '').length >= 700 || SOCIAL.test(o.lien || '')) { o.full = true; return Promise.resolve(); }
    if (!o._p) {
      o._p = fetch(API + 'detail/' + o.id, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
        o.full = true;
        if (d && d.offer && (d.offer.description || '').length > (o.description || '').length) { o.description = d.offer.description; }
      }).catch(function () { o.full = true; });
    }
    return o._p;
  }
  function warm(e) { var c = e.target.closest && e.target.closest('.js-card'); if (c) { var o = find(+c.getAttribute('data-id')); if (o) { prefetch(o); } } }
  list.addEventListener('pointerenter', warm, true);
  list.addEventListener('touchstart', warm, { passive: true, capture: true });
  list.addEventListener('focusin', warm);
  function closeDrawer() { ov.classList.remove('open'); document.body.style.overflow = ''; setTimeout(function () { ov.hidden = true; }, 200); S.current = null; }
  list.addEventListener('click', function (e) {
    var sg = e.target.closest('[data-sugg]'); if (sg) { qIn.value = sg.getAttribute('data-sugg'); run(true); return; }
    if (e.target.closest('[data-plus]')) { plusLoin(); return; }
    var hp = e.target.closest('[data-horspays]'); if (hp) { setPays(hp.getAttribute('data-horspays')); run(true); return; }
    if (e.target.closest('[data-sansville]')) { lieuIn.value = ''; run(true); return; }
    var c = e.target.closest('.js-card'); if (!c) { return; }
    var o = find(+c.getAttribute('data-id')); if (!o) { return; }
    if (e.target.closest('[data-star]')) { toggleSave(o); return; }
    if (e.target.closest('[data-adapter]')) { adapter(o); return; }
    openDrawer(o);
  });
  list.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.classList.contains('js-card')) { var o = find(+e.target.getAttribute('data-id')); if (o) { openDrawer(o); } } });
  document.getElementById('jsDrPartager').addEventListener('click', function () { if (S.current) { partager(S.current); } });
  document.getElementById('jsDrAdapter').addEventListener('click', function () { var o = S.current; if (o) { closeDrawer(); adapter(o); } });
  drSave.addEventListener('click', function () { if (S.current) { toggleSave(S.current); } });
  drVoir.addEventListener('click', function () { if (S.current) { var fd = new FormData(); fd.append('offer_id', S.current.id); fetch(BASE + '/api/utilisateur/offres-emploi/click', { method: 'POST', body: fd }); } });
  ov.addEventListener('click', function (e) { if (e.target === ov || e.target.closest('[data-close]')) { closeDrawer(); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !ov.hidden) { closeDrawer(); } });

  // arrivée : profil connu (CV / portfolio) → « Pour vous » ; sinon toutes les offres du pays
  if (window.PH_JOBS_PROFIL) { reco(false); } else { run(); }
  // arrivée par le lien partagé d'une offre : elle s'ouvre tout de suite, la liste se charge derrière
  if (VENUE) {
    var puis = /[?&]adapter=1\b/.test(location.search);
    history.replaceState(null, '', location.pathname);
    fetch(API + 'detail/' + VENUE[1], { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d || !d.offer) { status.textContent = 'Cette offre n’est plus disponible. En voici d’autres.'; return; }
      d.offer.full = true;
      if (puis && window.PHAdapterCv && !document.documentElement.classList.contains('ph-sans-adaptation')) { adapter(d.offer); } else { openDrawer(d.offer); }
    }).catch(function () { /* la liste reste utilisable */ });
  }
})();
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<?php if (! request()->query('offre')) { include resource_path('views/user/partials/popup-alerte.php'); } /* venue pour une offre précise : rien par-dessus (D-174) */ ?>
<?php if ($ojSansCv && ! request()->query('offre')) { include resource_path('views/user/partials/popup-cv.php'); } ?>
<?php if (!$ojGuest) { include resource_path('views/user/partials/popup-quota.php'); } ?>
</body>
</html>
