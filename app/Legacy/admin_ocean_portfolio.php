<?php

$pageTitle  = 'CV & Portfolios';
$activePage = 'ocean-portfolio';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('portfolios');

// Selected user
$selectedUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
$viewType = $_GET['type'] ?? ''; // 'portfolio' or 'cv'

// Load users who have portfolios or CVs
$usersWithContent = [];
try {
    $pdo = getDB();
    $usersWithContent = $pdo->query("
        SELECT u.id, u.fullname, u.email, u.avatar_url,
            (SELECT COUNT(*) FROM portfolios p WHERE p.user_id=u.id) as nb_portfolios,
            (SELECT COUNT(*) FROM cv c WHERE c.user_id=u.id) as nb_cv
        FROM users u
        WHERE EXISTS(SELECT 1 FROM portfolios p WHERE p.user_id=u.id)
           OR EXISTS(SELECT 1 FROM cv c WHERE c.user_id=u.id)
        ORDER BY u.fullname ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    foreach($usersWithContent as &$u) {
        $u['initials'] = mb_strtoupper(mb_substr($u['fullname']?:$u['email'],0,1));
    }
    unset($u);
} catch(Exception $e){}

// Load content for selected user
$portfolios = $cvs = [];
$selectedUser = null;
if ($selectedUserId) {
    try {
        $selectedUser = $pdo->prepare("SELECT id, fullname, email, avatar_url FROM users WHERE id=? LIMIT 1");
        $selectedUser->execute([$selectedUserId]);
        $selectedUser = $selectedUser->fetch(PDO::FETCH_ASSOC);
        if ($selectedUser) $selectedUser['initials'] = mb_strtoupper(mb_substr($selectedUser['fullname']?:$selectedUser['email'],0,1));

        // Colonne de désactivation (modération) : créée si absente ; si elle ne peut
        // pas l'être, on retombe sur 0 pour ne rien casser à l'affichage existant.
        $offExprP = adminDisabledColumnReady($pdo, 'portfolios') ? 'p.desactive_admin' : '0';
        $offExprC = adminDisabledColumnReady($pdo, 'cv')         ? 'desactive_admin'   : '0';

        // Toujours charger portfolios ET CVs pour afficher les bons compteurs dans les onglets
        $stmt = $pdo->prepare("
            SELECT p.id, p.slug, p.prenom, p.nom, p.titre, p.localisation, p.photo_path,
                   p.est_publie, p.created_at, p.updated_at,
                   {$offExprP} AS desactive_admin,
                   t.nom as template_nom,
                   COALESCE((SELECT COUNT(*) FROM portfolio_visites v WHERE v.portfolio_id=p.id),0) as nb_visites,
                   (SELECT statut FROM paiement WHERE portfolio_id=p.id ORDER BY created_at DESC LIMIT 1) as paiement_statut
            FROM portfolios p
            LEFT JOIN templates t ON t.id=p.template_id
            WHERE p.user_id=?
            ORDER BY p.created_at DESC
        ");
        $stmt->execute([$selectedUserId]);
        $portfolios = $stmt->fetchAll(PDO::FETCH_ASSOC);

        try {
            $stmt = $pdo->prepare("SELECT id, slug, prenom, nom, titre_poste, photo_path, est_publie, created_at, updated_at, {$offExprC} AS desactive_admin FROM cv WHERE user_id=? ORDER BY updated_at DESC");
            $stmt->execute([$selectedUserId]);
            $cvs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch(Exception $e){ $cvs=[]; }
    } catch(Exception $e){}
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<?php if ($viewType !== 'cv' && $viewType !== 'portfolio') $viewType = (empty($portfolios) && !empty($cvs)) ? 'cv' : 'portfolio'; ?>
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>CV &amp; Portfolios — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<?php adminCSS(); ?>
<style>
.op-layout{display:grid;grid-template-columns:17.5rem 1fr;gap:0;height:calc(100vh - var(--topbar-h) - 3.5rem);border:1px solid var(--border);border-radius:var(--radius);background:var(--surface);overflow:hidden}
.user-panel{border-right:1px solid var(--border);display:flex;flex-direction:column;height:100%;overflow:hidden}
.up-header{padding:.875rem;border-bottom:1px solid var(--border);flex-shrink:0;position:sticky;top:0;background:var(--surface)}
.up-header h3{font-family:var(--font-body);font-size:.875rem;font-weight:700;color:var(--text);margin-bottom:.625rem}
.up-header h3 .count-num{font-family:var(--font-display);font-size:.9375rem;font-weight:400;color:var(--accent-texte, var(--accent))}
.up-search{position:relative}
.up-search svg{position:absolute;left:.5625rem;top:50%;transform:translateY(-50%);width:.875rem;height:.875rem;stroke:var(--text-3);fill:none;stroke-width:2}
.up-search input{width:100%;padding:.4375rem .625rem .4375rem 1.875rem;border:1px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);outline:none;background:var(--bg);transition:border-color .18s}
.up-search input:focus{border-color:var(--accent)}
.user-list{flex:1;overflow-y:auto;min-height:0}
.user-item{display:flex;align-items:center;gap:.5625rem;padding:.625rem .875rem;cursor:pointer;border-bottom:1px solid rgba(0,0,0,.04);transition:background .15s;text-decoration:none}
.user-item:hover{background:var(--bg)}
.user-item.active{background:var(--accent-soft)}
.u-av{width:2.25rem;height:2.25rem;border-radius:50%;background:linear-gradient(135deg,var(--accent),#3a0ca3);display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:400;font-size:.875rem;color:#fff;flex-shrink:0;overflow:hidden}
.u-av img{width:100%;height:100%;object-fit:cover}
.u-info{flex:1;min-width:0}
.u-name{font-family:var(--font-display);font-size:.875rem;font-weight:400;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.u-email{font-size:.875rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px}
.u-counts{display:flex;gap:.3125rem;margin-top:.1875rem}
.u-count{font-family:var(--font-display);font-size:.875rem;font-weight:400;padding:1px .375rem;border-radius:3.125rem}
.u-count.pf{background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.u-count.cv{background:var(--info-soft);color:var(--info)}
.empty-panel{text-align:center;padding:1.875rem 1rem;color:var(--text-3);font-size:.875rem}

/* Content panel */
.content-panel{display:flex;flex-direction:column;height:100%;overflow:hidden}
.cp-header{padding:.875rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.75rem;flex-shrink:0;flex-wrap:wrap}
.cp-user-info{flex:1;min-width:0}
.cp-user-name{font-family:var(--font-display);font-size:1.125rem;font-weight:400;font-style:italic;color:var(--text)}
.cp-user-email{font-size:.875rem;color:var(--text-3);margin-top:1px}
.op-bar{display:flex;align-items:stretch;flex-shrink:0;background:var(--surface);border-bottom:1px solid var(--border)}
.op-bar .type-tabs{flex:1;min-width:0;border-bottom:0!important;padding:0 .75rem!important}
.op-pane[hidden]{display:none}
.content-panel.is-loading{opacity:.55;pointer-events:none}
.type-tabs{display:flex;gap:.375rem}
.type-tab{display:inline-flex;align-items:center;gap:.375rem;padding:.4375rem .875rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:700;cursor:pointer;border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);text-decoration:none;transition:all .18s}
.type-tab:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.type-tab.active{background:var(--accent);color:#fff;border-color:var(--accent)}
.type-tab svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2}
.cp-body{flex:1;overflow-y:auto;padding:1rem 1.25rem;min-height:0}
.cp-placeholder{display:flex;align-items:center;justify-content:center;height:100%;min-height:18.75rem;text-align:center;color:var(--text-3);font-size:.875rem}

/* Items grid */
.items-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(16.25rem,1fr));gap:1rem}
.pf-item,.cv-item{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;transition:transform .2s,box-shadow .2s}
.pf-item:hover,.cv-item:hover{transform:translateY(-2px);box-shadow:var(--shadow-md)}
.pf-photo{width:100%;height:8.75rem;background:var(--bg);position:relative;overflow:hidden}
.pf-photo img{width:100%;height:100%;object-fit:cover}
.pf-photo-placeholder{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,rgba(67,97,238,.08),rgba(76,201,240,.08))}
.pf-photo-placeholder svg{width:2.5rem;height:2.5rem;stroke:rgba(67,97,238,.25);fill:none;stroke-width:1.5}
.pf-body,.cv-body{padding:.875rem}
.pf-name,.cv-name{font-family:var(--font-display);font-size:1rem;font-weight:400;font-style:italic;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pf-title,.cv-title{font-size:.875rem;color:var(--text-3);margin-top:.1875rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pf-meta{display:flex;align-items:center;gap:.5rem;margin-top:.625rem;flex-wrap:wrap}
.pf-meta-item{display:flex;align-items:center;gap:.25rem;font-size:.875rem;color:var(--text-3)}
.pf-meta-item svg{width:.6875rem;height:.6875rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.status-badge{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:700;padding:.1875rem .5rem;border-radius:3.125rem;margin-top:.5rem}
.status-badge.pub{background:var(--success-soft);color:var(--success)}
.status-badge.unpub{background:var(--warning-soft);color:var(--warning)}
.status-badge.paid{background:var(--success-soft);color:var(--success)}
.pf-actions{display:flex;gap:.4375rem;margin-top:.625rem;padding-top:.625rem;border-top:1px solid var(--border)}
.pf-action-btn{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:.3125rem;padding:.4375rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:700;border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);cursor:pointer;text-decoration:none;transition:all .18s}
.pf-action-btn:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent));background:var(--accent-soft)}
.pf-action-btn svg{width:.75rem;height:.75rem;stroke:currentColor;fill:none;stroke-width:2}
/* Modération : désactivation + affectation */
.status-badge.off{background:var(--danger-soft);color:var(--danger)}
.pf-item.is-off,.cv-item.is-off{border-color:rgba(239,35,60,.35)}
.pf-item.is-off .pf-photo,.cv-item.is-off .pf-photo{opacity:.45;filter:grayscale(.6)}
.pf-actions.pf-actions-2{margin-top:.4375rem;padding-top:0;border-top:0}
.pf-action-btn.danger{color:var(--danger);border-color:rgba(239,35,60,.3)}
.pf-action-btn.danger:hover{background:var(--danger-soft);border-color:var(--danger);color:var(--danger)}
.pf-action-btn.ok{color:var(--success);border-color:rgba(6,214,160,.4)}
.pf-action-btn.ok:hover{background:var(--success-soft);border-color:var(--success);color:var(--success)}
.pf-action-btn[disabled]{opacity:.55;pointer-events:none}
.asg-overlay{display:none;position:fixed;inset:0;z-index:100000;background:rgba(10,14,36,.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:1rem}
.asg-overlay.open{display:flex}
.asg-box{background:var(--surface,#fff);border-radius:var(--radius);width:100%;max-width:27.5rem;max-height:86vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.25)}
.asg-head{padding:1rem 1.125rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.625rem}
.asg-head h3{flex:1;font-size:.9375rem;font-weight:700;margin:0}
.asg-close{border:0;background:transparent;font-size:1.25rem;line-height:1;cursor:pointer;color:var(--text-2);padding:.125rem .375rem}
.asg-body{padding:.875rem 1.125rem;overflow:auto}
.asg-sub{font-size:.875rem;color:var(--text-3);margin-bottom:.625rem}
.asg-input{width:100%;padding:.625rem .75rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-size:.875rem;background:var(--bg);color:var(--text);outline:none}
.asg-input:focus{border-color:var(--accent)}
.asg-list{margin-top:.625rem;display:flex;flex-direction:column;gap:.375rem}
.asg-user{display:flex;align-items:center;gap:.625rem;padding:.5625rem .625rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;background:var(--bg)}
.asg-user:hover{border-color:var(--accent)}
.asg-user.sel{border-color:var(--accent);background:var(--accent-soft)}
.asg-user .u-av{width:1.875rem;height:1.875rem;font-size:.875rem;flex-shrink:0}
.asg-user-n{font-size:.875rem;font-weight:700}
.asg-user-e{font-size:.875rem;color:var(--text-3)}

/* Popups personnalisés (remplacent confirm()/alert() du navigateur) */
.phd-overlay{display:none;position:fixed;inset:0;z-index:100010;background:rgba(10,14,36,.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;padding:1rem}
.phd-overlay.open{display:flex}
.phd-box{background:var(--surface,#fff);border-radius:var(--radius);width:100%;max-width:26.25rem;box-shadow:0 20px 60px rgba(0,0,0,.28);overflow:hidden;animation:phdIn .18s ease-out}
@keyframes phdIn{from{transform:translateY(8px) scale(.97);opacity:0}to{transform:none;opacity:1}}
.phd-body{padding:1.375rem 1.375rem .5rem;text-align:center}
.phd-icon{width:2.875rem;height:2.875rem;border-radius:50%;margin:0 auto .75rem;display:flex;align-items:center;justify-content:center;font-size:1.375rem;background:var(--accent-soft);}
.phd-icon.danger{background:var(--danger-soft)}
.phd-icon.ok{background:var(--success-soft)}
.phd-title{font-size:.9688rem;font-weight:700;color:var(--text);margin:0 0 .375rem}
.phd-msg{font-size:.875rem;color:var(--text-2);line-height:1.55;white-space:pre-line}
.phd-foot{padding:.875rem 1.25rem 1.125rem;display:flex;gap:.5rem;justify-content:center}
.phd-foot .asg-btn{min-width:6.875rem}
.asg-btn.danger{background:var(--danger,#ef233c);border-color:var(--danger,#ef233c);color:#fff}
.asg-btn.success{background:var(--success,#06d6a0);border-color:var(--success,#06d6a0);color:#fff}
/* Choix de mode (Déplacer / Partager, Bloquer partiel / total) */
.mode-choices{display:flex;flex-direction:column;gap:.5rem;margin-bottom:.75rem}
.mode-choice{display:flex;gap:.625rem;align-items:flex-start;padding:.625rem .75rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);background:var(--bg);cursor:pointer;text-align:left}
.mode-choice:hover{border-color:var(--accent)}
.mode-choice.sel{border-color:var(--accent);background:var(--accent-soft)}
.mode-choice.sel.danger{border-color:var(--danger);background:var(--danger-soft)}
.mode-choice .mc-ico{font-size:1.125rem;line-height:1.2}
.mode-choice .mc-t{font-size:.875rem;font-weight:700;color:var(--text)}
.mode-choice .mc-d{font-size:.875rem;color:var(--text-2);margin-top:.125rem;line-height:1.45}
.asg-user .asg-check{margin-left:auto;width:1.125rem;height:1.125rem;border-radius:.3125rem;border:1.5px solid var(--border);display:none;align-items:center;justify-content:center;font-size:.875rem;color:#fff;flex-shrink:0}
.asg-multi .asg-user .asg-check{display:flex}
.asg-multi .asg-user.sel .asg-check{background:var(--accent);border-color:var(--accent)}
.asg-access{display:none;margin-top:.625rem;font-size:.875rem;color:var(--text-2)}
.asg-access.show{display:block}
.asg-access select{margin-left:.375rem;padding:.375rem .5rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);background:var(--bg);color:var(--text);font-size:.875rem}
.asg-picked{font-size:.875rem;color:var(--text-3);margin-top:.5rem}
.asg-empty{font-size:.875rem;color:var(--text-3);padding:.625rem .125rem}
.asg-foot{padding:.75rem 1.125rem;border-top:1px solid var(--border);display:flex;gap:.5rem;justify-content:flex-end}
.asg-btn{padding:.5625rem 1rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:700;border:1.5px solid var(--border);background:var(--bg);color:var(--text-2);cursor:pointer}
.asg-btn.primary{background:var(--accent);border-color:var(--accent);color:#fff}
.asg-btn[disabled]{opacity:.5;pointer-events:none}
.asg-toast{position:fixed;bottom:1.375rem;left:50%;transform:translateX(-50%);background:#1a1f36;color:#fff;padding:.625rem 1.125rem;border-radius:3.125rem;font-size:.875rem;font-weight:600;z-index:100001;display:none}
.asg-toast.err{background:#b91c1c}

/* Back button */
.back-to-list{display:none;align-items:center;gap:.5rem;padding:.5rem .875rem;font-size:.875rem;font-weight:700;color:var(--text-2);background:var(--bg);border:1px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;margin:.3125rem 0 .3125rem .5rem;flex-shrink:0;transition:color .18s,border-color .18s}
.back-to-list:hover{color:var(--accent-texte, var(--accent));border-color:var(--accent)}
.back-to-list svg{width:.875rem;height:.875rem;stroke:currentColor;fill:none;stroke-width:2.5}

@media(max-width:1000px){.op-layout{grid-template-columns:13.75rem 1fr}}
@media(max-width:768px){
    .op-layout{grid-template-columns:1fr;height:auto}
    /* Default: show user panel, hide content panel */
    .user-panel{max-height:none;border-right:none;border-bottom:1px solid var(--border);height:auto}
    .content-panel{display:none}
    /* When user selected: hide user panel, show content panel */
    .op-layout.user-selected .user-panel{display:none}
    .op-layout.user-selected .content-panel{display:flex}
    .op-layout.user-selected .back-to-list{display:flex}
    .items-grid{grid-template-columns:1fr 1fr}
    /* La page défile : la barre « Retour / Portfolios / CV » reste collée sous la barre du haut.
       « sticky » exige qu'aucun parent ne soit une zone de défilement (overflow hidden). */
    html body .main,html body .main .content{overflow:visible!important}
    html body .op-layout{overflow:visible;display:block}
    html body .op-layout .user-panel,html body .op-layout .user-list{overflow:visible}
    html body .op-layout .content-panel{overflow:visible!important;height:auto}
    html body .op-layout.user-selected .content-panel{display:flex}
    html body .op-layout .cp-body{overflow:visible}
    .op-bar{position:sticky;top:var(--topbar-h);z-index:50;border-radius:var(--radius) var(--radius) 0 0;box-shadow:0 6px 10px -8px rgba(16,24,40,.3)}
    .op-layout:not(.user-selected) .user-panel{display:flex}
}
@media(max-width:480px){.items-grid{grid-template-columns:1fr}}

/* Override content padding for this page */
.content{padding:1rem 1.25rem}
</style>
</head>
<body>
<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>
<div class="main">
<?php adminTopbar('CV &amp; Portfolios','Administration &rsaquo; CV &amp; Portfolios',$totalNotifs,$adminInitials,$adminAvatar,$adminName); ?>
<div class="content">
    <div class="op-layout">
        <!-- User list panel -->
        <div class="user-panel">
            <div class="up-header">
                <h3>Utilisateurs <span class="count-num">(<?= count($usersWithContent) ?>)</span></h3>
                <div class="up-search">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="userSearch" placeholder="Rechercher...">
                </div>
            </div>
            <div class="user-list" id="userList">
                <?php if(empty($usersWithContent)): ?>
                    <div class="empty-panel">Aucun utilisateur avec du contenu</div>
                <?php else: ?>
                    <?php foreach($usersWithContent as $u): ?>
                    <a href="<?= BASE_PATH ?>/admin/ocean-portfolio?user_id=<?= $u['id'] ?>"
                       class="user-item<?= $selectedUserId==$u['id']?' active':'' ?>"
                       data-name="<?= htmlspecialchars($u['fullname']?:$u['email']) ?>"
                       onclick="handleUserClick(event, this)">
                        <div class="u-av">
                            <?php if($u['avatar_url']): ?><img src="<?= htmlspecialchars($u['avatar_url']) ?>" alt=""><?php else: ?><?= $u['initials'] ?><?php endif; ?>
                        </div>
                        <div class="u-info">
                            <div class="u-name"><?= htmlspecialchars($u['fullname']?:'—') ?></div>
                            <div class="u-email"><?= htmlspecialchars($u['email']) ?></div>
                            <div class="u-counts">
                                <?php if($u['nb_portfolios']>0): ?><span class="u-count pf"><?= $u['nb_portfolios'] ?> PF</span><?php endif; ?>
                                <?php if($u['nb_cv']>0): ?><span class="u-count cv"><?= $u['nb_cv'] ?> CV</span><?php endif; ?>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Content panel -->
        <div class="content-panel">
            <div class="op-bar">
                <button type="button" class="back-to-list" onclick="backToList()" aria-label="Retour à la liste">
                    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                    Retour
                </button>
                <?php if($selectedUserId && $selectedUser): ?>
                <nav class="type-tabs" aria-label="Type de documents">
                    <a href="?user_id=<?= $selectedUserId ?>&type=portfolio" data-type="portfolio" class="type-tab<?= $viewType==='portfolio'?' active':'' ?>">Portfolios (<?= count($portfolios) ?>)</a>
                    <a href="?user_id=<?= $selectedUserId ?>&type=cv" data-type="cv" class="type-tab<?= $viewType==='cv'?' active':'' ?>">CV (<?= count($cvs) ?>)</a>
                </nav>
                <?php endif; ?>
            </div>
            <?php if(!$selectedUserId || !$selectedUser): ?>
            <div class="cp-placeholder">
                <div>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="48" height="48" style="margin-bottom:.75rem;opacity:.3"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                    <div style="font-size:.875rem;font-weight:600">Sélectionnez un utilisateur</div>
                    <div style="font-size:.875rem;margin-top:.25rem;color:var(--text-3)">pour voir ses CV et portfolios</div>
                </div>
            </div>
            <?php else: ?>
            <div class="cp-header">
                <div class="u-av" style="width:2.5rem;height:2.5rem;font-size:.875rem">
                    <?php if($selectedUser['avatar_url']): ?><img src="<?= htmlspecialchars($selectedUser['avatar_url']) ?>" alt=""><?php else: ?><?= $selectedUser['initials'] ?><?php endif; ?>
                </div>
                <div class="cp-user-info">
                    <div class="cp-user-name"><?= htmlspecialchars($selectedUser['fullname']?:'—') ?></div>
                    <div class="cp-user-email"><?= htmlspecialchars($selectedUser['email']) ?></div>
                </div>
            </div>
            <div class="cp-body">
                <div class="op-pane" data-pane="portfolio"<?= $viewType==='portfolio'?'':' hidden' ?>>
                    <?php if(empty($portfolios)): ?>
                        <div class="cp-placeholder"><div>Aucun portfolio créé par cet utilisateur</div></div>
                    <?php else: ?>
                        <div class="items-grid">
                        <?php foreach($portfolios as $pf): ?>
                            <div class="pf-item<?= !empty($pf['desactive_admin']) ? ' is-off' : '' ?>">
                                <div class="pf-photo">
                                    <?php
                                    $photoSrc = '';
                                    if (!empty($pf['photo_path'])) {
                                        // Try absolute path check, else use as-is with BASE_PATH prefix
                                        $absCheck = ph_public_file(ltrim($pf['photo_path'], '/'));
                                        if (file_exists($absCheck)) {
                                            $photoSrc = BASE_PATH . '/' . ltrim($pf['photo_path'], '/');
                                        } elseif (str_starts_with($pf['photo_path'], 'http')) {
                                            $photoSrc = $pf['photo_path'];
                                        } else {
                                            $photoSrc = BASE_PATH . '/' . ltrim($pf['photo_path'], '/');
                                        }
                                    }
                                    ?>
                                    <?php if($photoSrc): ?>
                                        <img src="<?= htmlspecialchars($photoSrc) ?>" alt="" loading="lazy" decoding="async" onerror="this.parentElement.innerHTML='<div class=\'pf-photo-placeholder\'><svg viewBox=\'0 0 24 24\'><rect x=\'2\' y=\'3\' width=\'20\' height=\'14\' rx=\'2\'/><path d=\'M8 21h8M12 17v4\'/></svg></div>'">
                                    <?php else: ?>
                                        <div class="pf-photo-placeholder">
                                            <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="pf-body">
                                    <div class="pf-name"><?= htmlspecialchars(trim(($pf['prenom']??'').' '.($pf['nom']??''))) ?: 'Sans nom' ?></div>
                                    <div class="pf-title"><?= htmlspecialchars($pf['titre']?:'—') ?></div>
                                    <div class="pf-meta">
                                        <?php if($pf['template_nom']): ?>
                                        <span class="pf-meta-item">
                                            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/></svg>
                                            <?= htmlspecialchars($pf['template_nom']) ?>
                                        </span>
                                        <?php endif; ?>
                                        <span class="pf-meta-item">
                                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <?= (int)$pf['nb_visites'] ?> vues
                                        </span>
                                    </div>
                                    <div>
                                        <span class="status-badge <?= $pf['est_publie']?'pub':'unpub' ?>"><?= $pf['est_publie']?'Publié':'Brouillon' ?></span>
                                        <?php if($pf['paiement_statut']==='success'): ?>
                                        <span class="status-badge paid">Payé</span>
                                        <?php endif; ?>
                                        <?php if(!empty($pf['desactive_admin'])): ?>
                                        <span class="status-badge off"><?= (int)$pf['desactive_admin'] === 2 ? ico('masque') . ' Masqué accueil &amp; communauté' : ico('interdit') . ' Bloqué' ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="pf-actions">
                                        <button class="pf-action-btn" data-preview-type="portfolio" data-preview-slug="<?= htmlspecialchars($pf['slug'], ENT_QUOTES) ?>" data-preview-title="<?= htmlspecialchars(trim(($pf['prenom']??'').' '.($pf['nom']??'')) ?: 'Portfolio', ENT_QUOTES) ?>" onclick="openPreviewFromData(this)">
                                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            Voir
                                        </button>
                                        <span class="pf-action-btn" style="cursor:default;color:var(--text-3);font-size:.875rem">
                                            <?= \App\Support\Heure::date('d/m/Y', strtotime($pf['created_at'])) ?>
                                        </span>
                                    </div>
                                    <div class="pf-actions pf-actions-2">
                                        <button type="button" class="pf-action-btn" onclick="openAssignModal(this)" data-type="portfolio" data-id="<?= (int)$pf['id'] ?>" data-name="<?= htmlspecialchars(trim(($pf['prenom']??'').' '.($pf['nom']??'')) ?: 'Portfolio', ENT_QUOTES) ?>" title="Déplacer ou partager avec d'autres comptes">
                                            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                                            Affecter
                                        </button>
                                        <?php if(!empty($pf['desactive_admin'])): ?>
                                        <button type="button" class="pf-action-btn ok" onclick="toggleActive(this)" data-type="portfolio" data-id="<?= (int)$pf['id'] ?>" data-off="1" title="Réactiver : remet ce portfolio en ligne normalement">
                                            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                                            Réactiver
                                        </button>
                                        <?php else: ?>
                                        <button type="button" class="pf-action-btn danger" onclick="toggleActive(this)" data-type="portfolio" data-id="<?= (int)$pf['id'] ?>" data-off="0" title="Bloquer : retirer de l'accueil / communauté, avec ou sans blocage du site">
                                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="4.9" y1="4.9" x2="19.1" y2="19.1"/></svg>
                                            Bloquer
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="op-pane" data-pane="cv"<?= $viewType==='cv'?'':' hidden' ?>>
                    <?php if(empty($cvs)): ?>
                        <div class="cp-placeholder"><div>Aucun CV créé par cet utilisateur</div></div>
                    <?php else: ?>
                        <div class="items-grid">
                        <?php foreach($cvs as $cv): ?>
                            <div class="cv-item<?= !empty($cv['desactive_admin']) ? ' is-off' : '' ?>">
                                <div class="pf-photo" style="height:8.75rem;background:linear-gradient(135deg,rgba(76,201,240,.1),rgba(67,97,238,.1))">
                                    <?php
                                    $cvPhotoSrc = '';
                                    if (!empty($cv['photo_path'])) {
                                        $absCheck = ph_public_file(ltrim($cv['photo_path'], '/'));
                                        if (file_exists($absCheck)) {
                                            $cvPhotoSrc = BASE_PATH . '/' . ltrim($cv['photo_path'], '/');
                                        } elseif (str_starts_with($cv['photo_path'], 'http')) {
                                            $cvPhotoSrc = $cv['photo_path'];
                                        } else {
                                            $cvPhotoSrc = BASE_PATH . '/' . ltrim($cv['photo_path'], '/');
                                        }
                                    }
                                    ?>
                                    <?php if($cvPhotoSrc): ?>
                                        <img src="<?= htmlspecialchars($cvPhotoSrc) ?>" alt="" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover" onerror="this.parentElement.innerHTML='<div class=\'pf-photo-placeholder\'><svg viewBox=\'0 0 24 24\' style=\'width:40px;height:40px;stroke:rgba(67,97,238,.25);fill:none;stroke-width:1.5\'><path d=\'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z\'/><polyline points=\'14 2 14 8 20 8\'/></svg></div>'">
                                    <?php else: ?>
                                        <div class="pf-photo-placeholder">
                                            <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="cv-body">
                                    <div class="cv-name"><?= htmlspecialchars(trim(($cv['prenom']??'').' '.($cv['nom']??''))) ?: 'Sans nom' ?></div>
                                    <div class="cv-title"><?= htmlspecialchars($cv['titre_poste']?:'—') ?></div>
                                    <span class="status-badge <?= $cv['est_publie']?'pub':'unpub' ?>"><?= $cv['est_publie']?'Publié':'Brouillon' ?></span>
                                    <?php if(!empty($cv['desactive_admin'])): ?><span class="status-badge off"><?= (int)$cv['desactive_admin'] === 2 ? ico('masque') . ' Masqué accueil &amp; communauté' : ico('interdit') . ' Bloqué' ?></span><?php endif; ?>
                                    <div class="pf-actions">
                                        <button class="pf-action-btn" data-preview-type="cv" data-preview-slug="<?= htmlspecialchars($cv['slug'], ENT_QUOTES) ?>" data-preview-title="<?= htmlspecialchars(trim(($cv['prenom']??'').' '.($cv['nom']??'')) ?: 'CV', ENT_QUOTES) ?>" onclick="openPreviewFromData(this)">
                                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            Voir
                                        </button>
                                        <span class="pf-action-btn" style="cursor:default;color:var(--text-3);font-size:.875rem">
                                            <?= \App\Support\Heure::date('d/m/Y', strtotime($cv['created_at'])) ?>
                                        </span>
                                    </div>
                                    <div class="pf-actions pf-actions-2">
                                        <button type="button" class="pf-action-btn" onclick="openAssignModal(this)" data-type="cv" data-id="<?= (int)$cv['id'] ?>" data-name="<?= htmlspecialchars(trim(($cv['prenom']??'').' '.($cv['nom']??'')) ?: 'CV', ENT_QUOTES) ?>" title="Déplacer ou partager avec d'autres comptes">
                                            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                                            Affecter
                                        </button>
                                        <?php if(!empty($cv['desactive_admin'])): ?>
                                        <button type="button" class="pf-action-btn ok" onclick="toggleActive(this)" data-type="cv" data-id="<?= (int)$cv['id'] ?>" data-off="1" title="Réactiver : remet ce CV en ligne normalement">
                                            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                                            Réactiver
                                        </button>
                                        <?php else: ?>
                                        <button type="button" class="pf-action-btn danger" onclick="toggleActive(this)" data-type="cv" data-id="<?= (int)$cv['id'] ?>" data-off="0" title="Bloquer : retirer de l'accueil / communauté, avec ou sans blocage du site">
                                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="4.9" y1="4.9" x2="19.1" y2="19.1"/></svg>
                                            Bloquer
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>
</div>
<?php adminFooterScripts(); ?>

<!-- ── Modale "Affecter" : déplacer OU partager ── -->
<div class="asg-overlay" id="asgModal">
    <div class="asg-box" id="asgBox">
        <div class="asg-head">
            <h3>Affecter</h3>
            <button type="button" class="asg-close" onclick="closeAssignModal()" aria-label="Fermer">&times;</button>
        </div>
        <div class="asg-body">
            <div class="asg-sub" id="asgSub"></div>
            <div class="mode-choices">
                <div class="mode-choice sel" data-mode="move">
                    <div class="mc-ico"><?= ico('carton') ?></div>
                    <div><div class="mc-t">Déplacer vers un compte</div><div class="mc-d">L'élément change de propriétaire : il passe sur le compte choisi et disparaît de l'ancien compte.</div></div>
                </div>
                <div class="mode-choice" data-mode="share">
                    <div class="mc-ico"><?= ico('personnes') ?></div>
                    <div><div class="mc-t">Partager avec d'autres comptes</div><div class="mc-d">Le propriétaire reste le même. Les comptes choisis (un ou plusieurs) peuvent aussi voir ou modifier l'élément.</div></div>
                </div>
            </div>
            <input type="text" class="asg-input" id="asgSearch" placeholder="Rechercher par nom ou email…" autocomplete="off">
            <div class="asg-list" id="asgList"></div>
            <div class="asg-picked" id="asgPicked"></div>
            <div class="asg-access" id="asgAccess">Droit des comptes choisis :
                <select id="asgAccessLevel"><option value="view">Lecture seule</option><option value="edit">Peut modifier</option></select>
            </div>
        </div>
        <div class="asg-foot">
            <button type="button" class="asg-btn" onclick="closeAssignModal()">Annuler</button>
            <button type="button" class="asg-btn primary" id="asgConfirm" disabled onclick="confirmAssign()">Déplacer</button>
        </div>
    </div>
</div>

<!-- ── Modale "Bloquer" : deux niveaux de blocage ── -->
<div class="asg-overlay" id="blkModal">
    <div class="asg-box">
        <div class="asg-head">
            <h3>Bloquer</h3>
            <button type="button" class="asg-close" onclick="closeBlockModal()" aria-label="Fermer">&times;</button>
        </div>
        <div class="asg-body">
            <div class="asg-sub" id="blkSub"></div>
            <div class="mode-choices">
                <div class="mode-choice sel danger" data-bmode="home">
                    <div class="mc-ico"><?= ico('masque') ?></div>
                    <div><div class="mc-t">Retirer de l'accueil et de la communauté</div><div class="mc-d">N'apparaît plus sur la page d'accueil ni sur la page sociale. Le contenu du site reste affiché pour ceux qui ont le lien.</div></div>
                </div>
                <div class="mode-choice danger" data-bmode="full">
                    <div class="mc-ico"><?= ico('interdit') ?></div>
                    <div><div class="mc-t">Retirer partout et bloquer le site</div><div class="mc-d">N'apparaît ni sur l'accueil ni sur la page sociale, et le contenu du site n'est plus affiché (page « indisponible »).</div></div>
                </div>
            </div>
        </div>
        <div class="asg-foot">
            <button type="button" class="asg-btn" onclick="closeBlockModal()">Annuler</button>
            <button type="button" class="asg-btn danger" id="blkConfirm" onclick="confirmBlock()">Bloquer</button>
        </div>
    </div>
</div>

<!-- ── Popup de confirmation personnalisé (remplace confirm()) ── -->
<div class="phd-overlay" id="phdModal">
    <div class="phd-box">
        <div class="phd-body">
            <div class="phd-icon" id="phdIcon"><?= ico('question') ?></div>
            <h3 class="phd-title" id="phdTitle"></h3>
            <div class="phd-msg" id="phdMsg"></div>
        </div>
        <div class="phd-foot">
            <button type="button" class="asg-btn" id="phdCancel">Annuler</button>
            <button type="button" class="asg-btn primary" id="phdOk">Confirmer</button>
        </div>
    </div>
</div>
<div class="asg-toast" id="asgToast"></div>

<script>
(function(){
    const BASE = <?= json_encode((string) (BASE_PATH), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
    const CSRF = <?= json_encode(csrfToken(), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>;
    const CURRENT_OWNER = <?= (int)($selectedUserId ?? 0) ?>;
    const $ = id => document.getElementById(id);
    let asg = { type:null, id:null, mode:'move', picked:new Map(), timer:null, name:'' };
    let blk = { type:null, id:null, mode:'home', btn:null, name:'' };

    function toast(msg, isErr){
        const t = $('asgToast');
        t.textContent = msg; t.className = 'asg-toast' + (isErr ? ' err' : ''); t.style.display = 'block';
        clearTimeout(t._h); t._h = setTimeout(()=>{ t.style.display='none'; }, 3200);
    }
    function esc(v){ const d=document.createElement('div'); d.textContent = v==null?'':String(v); return d.innerHTML; }

    async function postJson(url, payload){
        const r = await fetch(BASE + url, {
            method:'POST', credentials:'same-origin',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify(Object.assign({csrf_token: CSRF}, payload))
        });
        let j = null; try { j = await r.json(); } catch(e) {}
        return j || {success:false, message:'Réponse invalide du serveur'};
    }

    // ── Popup JavaScript personnalisé (remplace confirm / alert) ──
    // phConfirm({title, message, icon, okText, okClass}) → Promise<boolean>
    let phdResolve = null;
    const PH_ICO = <?= json_encode(array_combine($n = ['question', 'ok', 'interdit', 'masque', 'personnes', 'carton'], array_map('ico', $n)), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    function phConfirm(o){
        return new Promise(resolve => {
            phdResolve = resolve;
            $('phdIcon').innerHTML = PH_ICO[o.icon] || PH_ICO.question;
            $('phdIcon').className = 'phd-icon' + (o.iconClass ? ' ' + o.iconClass : '');
            $('phdTitle').textContent = o.title || '';
            $('phdMsg').textContent = o.message || '';
            const ok = $('phdOk');
            ok.textContent = o.okText || 'Confirmer';
            ok.className = 'asg-btn ' + (o.okClass || 'primary');
            $('phdModal').classList.add('open');
            setTimeout(()=>ok.focus(), 30);
        });
    }
    function phClose(v){
        $('phdModal').classList.remove('open');
        if (phdResolve) { const r = phdResolve; phdResolve = null; r(v); }
    }
    $('phdOk').addEventListener('click', ()=>phClose(true));
    $('phdCancel').addEventListener('click', ()=>phClose(false));
    $('phdModal').addEventListener('click', function(e){ if (e.target === this) phClose(false); });

    // ── Bloquer / Réactiver ──
    window.toggleActive = async function(btn){
        const type = btn.dataset.type, id = parseInt(btn.dataset.id, 10);
        const isOff = btn.dataset.off === '1';
        const label = type === 'cv' ? 'ce CV' : 'ce portfolio';
        if (isOff) {
            // Réactiver : simple confirmation personnalisée
            const ok = await phConfirm({
                icon:'ok', iconClass:'ok', title:'Réactiver ' + label + ' ?',
                message:'Il redevient normal : son site est consultable et, s\'il est publié, il réapparaît sur l\'accueil et la page communauté.',
                okText:'Réactiver', okClass:'success'
            });
            if (!ok) return;
            btn.setAttribute('disabled','disabled');
            const j = await postJson('/api/admin/portfolios/toggle-active', {type:type, id:id, mode:'off'});
            if (j.success) { phOceanRefresh(); }
            else { btn.removeAttribute('disabled'); toast(j.message || 'Erreur', true); }
            return;
        }
        // Bloquer : on ouvre la modale de choix du niveau de blocage
        blk = { type:type, id:id, mode:'home', btn:btn, name:(btn.closest('.pf-item,.cv-item')?.querySelector('.pf-name,.cv-name')?.textContent||'').trim() };
        $('blkSub').textContent = (type === 'cv' ? 'CV' : 'Portfolio') + (blk.name ? ' : ' + blk.name : '') + ' — que voulez-vous bloquer ?';
        setBlockMode('home');
        $('blkModal').classList.add('open');
    };
    function setBlockMode(m){
        blk.mode = m;
        document.querySelectorAll('#blkModal .mode-choice').forEach(el => el.classList.toggle('sel', el.dataset.bmode === m));
    }
    document.querySelectorAll('#blkModal .mode-choice').forEach(el => el.addEventListener('click', ()=>setBlockMode(el.dataset.bmode)));
    window.closeBlockModal = function(){ $('blkModal').classList.remove('open'); };
    window.confirmBlock = async function(){
        const label = blk.type === 'cv' ? 'ce CV' : 'ce portfolio';
        const full = blk.mode === 'full';
        const ok = await phConfirm({
            icon: full ? 'interdit' : 'masque', iconClass:'danger',
            title: 'Bloquer ' + label + ' ?',
            message: full
                ? 'Il disparaît de l\'accueil et de la page communauté, et le contenu de son site ne sera plus affiché.'
                : 'Il disparaît de l\'accueil et de la page communauté. Le contenu de son site reste affiché.',
            okText:'Bloquer', okClass:'danger'
        });
        if (!ok) return;
        const b = $('blkConfirm'); b.setAttribute('disabled','disabled');
        const j = await postJson('/api/admin/portfolios/toggle-active', {type:blk.type, id:blk.id, mode:blk.mode});
        if (j.success) { phOceanRefresh(); }
        else { b.removeAttribute('disabled'); toast(j.message || 'Erreur', true); }
    };

    // ── Affecter : Déplacer OU Partager ──
    function refreshAssignUI(){
        const share = asg.mode === 'share';
        document.querySelectorAll('#asgModal .mode-choice').forEach(el => el.classList.toggle('sel', el.dataset.mode === asg.mode));
        $('asgList').classList.toggle('asg-multi', share);
        $('asgAccess').classList.toggle('show', share);
        const n = asg.picked.size;
        $('asgConfirm').textContent = share ? 'Partager' + (n > 1 ? ' (' + n + ')' : '') : 'Déplacer';
        $('asgConfirm').disabled = n === 0;
        $('asgPicked').textContent = share
            ? (n ? n + ' compte(s) sélectionné(s) : ' + [...asg.picked.values()].join(', ') : 'Cochez un ou plusieurs comptes.')
            : '';
        $('asgList').querySelectorAll('.asg-user').forEach(el => el.classList.toggle('sel', asg.picked.has(parseInt(el.dataset.uid,10))));
    }
    function setAssignMode(m){
        asg.mode = m;
        asg.picked = new Map(); // on repart d'une sélection vide quand on change de mode
        refreshAssignUI();
    }
    document.querySelectorAll('#asgModal .mode-choice').forEach(el => el.addEventListener('click', ()=>setAssignMode(el.dataset.mode)));

    window.openAssignModal = function(btn){
        asg = { type:btn.dataset.type, id:parseInt(btn.dataset.id,10), mode:'move', picked:new Map(), timer:null, name:(btn.dataset.name||'') };
        $('asgSub').textContent = (asg.type === 'cv' ? 'CV' : 'Portfolio') + ' : ' + asg.name + ' — que voulez-vous faire ?';
        $('asgSearch').value = '';
        $('asgAccessLevel').value = 'view';
        refreshAssignUI();
        $('asgModal').classList.add('open');
        searchUsers('');
        setTimeout(()=>$('asgSearch').focus(), 50);
    };
    window.closeAssignModal = function(){ $('asgModal').classList.remove('open'); };

    async function searchUsers(q){
        const list = $('asgList');
        list.innerHTML = '<div class="asg-empty">Recherche…</div>';
        try {
            const r = await fetch(BASE + '/api/admin/portfolios/search-users?q=' + encodeURIComponent(q) + '&exclude=' + CURRENT_OWNER, {credentials:'same-origin'});
            const j = await r.json();
            if (!j.success || !j.users || !j.users.length) { list.innerHTML = '<div class="asg-empty">Aucun utilisateur trouvé.</div>'; return; }
            list.innerHTML = j.users.map(u => {
                const ini = esc(((u.fullname||u.email||'?').charAt(0)).toUpperCase());
                return '<div class="asg-user" data-uid="'+ (parseInt(u.id,10)||0) +'" data-label="'+ esc(u.fullname||u.email) +'">' +
                    '<div class="u-av">'+ ini +'</div><div><div class="asg-user-n">'+ esc(u.fullname||'—') +'</div><div class="asg-user-e">'+ esc(u.email) +'</div></div><span class="asg-check">✓</span></div>';
            }).join('');
            list.querySelectorAll('.asg-user').forEach(el => el.addEventListener('click', () => {
                const uid = parseInt(el.dataset.uid,10);
                if (asg.mode === 'share') {
                    if (asg.picked.has(uid)) asg.picked.delete(uid); else asg.picked.set(uid, el.dataset.label);
                } else {
                    asg.picked = new Map([[uid, el.dataset.label]]);
                }
                refreshAssignUI();
            }));
            refreshAssignUI();
        } catch(e) { list.innerHTML = '<div class="asg-empty">Erreur de chargement.</div>'; }
    }
    $('asgSearch').addEventListener('input', function(){
        clearTimeout(asg.timer);
        const v = this.value.trim();
        asg.timer = setTimeout(()=>searchUsers(v), 250);
    });

    window.confirmAssign = async function(){
        if (!asg.picked.size) return;
        const what = asg.type === 'cv' ? 'ce CV' : 'ce portfolio';
        const names = [...asg.picked.values()].join(', ');
        const share = asg.mode === 'share';
        const access = $('asgAccessLevel').value;
        const ok = await phConfirm(share ? {
            icon:'personnes', title:'Partager ' + what + ' ?',
            message:'Il sera partagé avec : ' + names + '.\nDroit accordé : ' + (access === 'edit' ? 'peut modifier' : 'lecture seule') + '.\nLe propriétaire actuel ne change pas.',
            okText:'Partager', okClass:'primary'
        } : {
            icon:'carton', title:'Déplacer ' + what + ' ?',
            message:'Il sera déplacé vers « ' + names + ' ».\nL\'ancien propriétaire en perdra la gestion.',
            okText:'Déplacer', okClass:'primary'
        });
        if (!ok) return;
        const b = $('asgConfirm'); b.disabled = true;
        const payload = {type:asg.type, id:asg.id, mode:asg.mode};
        if (share) { payload.user_ids = [...asg.picked.keys()]; payload.access_level = access; }
        else { payload.user_id = [...asg.picked.keys()][0]; }
        const j = await postJson('/api/admin/portfolios/assign', payload);
        if (j.success) { toast(j.message || 'Terminé'); closeAssignModal(); phOceanRefresh(); }
        else { b.disabled = false; toast(j.message || 'Erreur', true); }
    };

    ['asgModal','blkModal'].forEach(id => $(id).addEventListener('click', function(e){
        if (e.target === this) this.classList.remove('open');
    }));
    document.addEventListener('keydown', function(e){
        if (e.key !== 'Escape') return;
        if ($('phdModal').classList.contains('open')) phClose(false);
        else { closeAssignModal(); closeBlockModal(); }
    });
})();
</script>

<!-- ── Preview Modal (CV & Portfolio) ── -->
<style>
.op-preview-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(10,14,36,.80);
    backdrop-filter: blur(6px);
    align-items: stretch;
    justify-content: stretch;
    padding: 0;
    animation: fadeInPM .2s ease;
    box-sizing: border-box;
}
.op-preview-overlay.open { display: flex; }
.op-preview-box {
    position: relative;
    width: 100%;
    max-width: 100%;
    height: 100%;
    max-height: 100%;
    background: var(--surface, #fff);
    border-radius: 0;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: none;
    animation: popUpPM .25s ease;
}
.op-preview-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px 20px;
    border-bottom: 1px solid var(--border, #e2e8f0);
    flex-shrink: 0;
    background: var(--surface, #fff);
    position: sticky;
    top: 0;
    z-index: 10;
}
.op-preview-title {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    min-width: 0;
    font-family: var(--font-display);
    font-size: .9375rem;
    font-weight: 400;
    font-style: italic;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.op-preview-title svg { width:16px;height:16px;stroke:var(--accent,#4361ee);fill:none;stroke-width:2;flex-shrink:0; }
.op-preview-newtab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 8px;
    border: 1.5px solid var(--border, #e2e8f0);
    background: var(--bg, #f8fafc);
    color: var(--text-2, #64748b);
    font-size: .875rem;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: all .18s;
    flex-shrink: 0;
}
.op-preview-newtab:hover { border-color: var(--accent,#4361ee); color:var(--accent-texte, var(--accent,#4361ee)); background: var(--accent-soft,#eef2ff); }
.op-preview-newtab svg { width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2.5; }
.op-preview-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: 1.5px solid var(--border, #e2e8f0);
    background: var(--bg, #f8fafc);
    color: var(--text-2, #64748b);
    cursor: pointer;
    transition: all .18s;
    flex-shrink: 0;
}
.op-preview-close:hover { border-color: #ef4444; color: #ef4444; background: rgba(239,68,68,.08); }
.op-preview-close svg { width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round; }
.op-preview-loader {
    position: absolute;
    inset: 56px 0 0 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 14px;
    background: var(--bg, #f8fafc);
    z-index: 2;
}
.op-preview-spinner { width:40px;height:40px;border:3px solid var(--border,#e2e8f0);border-top-color:var(--accent,#4361ee);border-radius:50%;animation:spinPM .7s linear infinite; }
.op-preview-loader p { font-size:.875rem;color:var(--text-3,#94a3b8);margin:0; }
.op-preview-iframe { flex:1;width:100%;border:none;display:block; }
@keyframes fadeInPM { from{opacity:0} to{opacity:1} }
@keyframes popUpPM  { from{opacity:0;transform:scale(.95) translateY(8px)} to{opacity:1;transform:scale(1) translateY(0)} }
@keyframes spinPM   { to{transform:rotate(360deg)} }
@media(max-width:768px){
    .op-preview-header { padding:max(10px,env(safe-area-inset-top,10px)) 12px 10px; flex-wrap:nowrap; gap:6px; min-height:54px; }
    .op-preview-title { font-size:.875rem; flex:1; min-width:0; overflow:hidden; }
    .op-preview-close { width:32px; height:32px; flex-shrink:0; display:flex!important; }
    .op-preview-newtab-label { display:none; }
    .op-preview-newtab { padding:7px 10px; }
}
</style>
<div class="op-preview-overlay" id="previewModal">
    <div class="op-preview-box">
        <div class="op-preview-header">
            <div class="op-preview-title">
                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <span id="previewModalTitle"></span>
            </div>
            <a id="previewModalOpenBtn" href="#" target="_blank" class="op-preview-newtab">
                <svg viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                <span class="op-preview-newtab-label">Ouvrir dans un nouvel onglet</span>
            </a>
            <button onclick="closePreviewModal()" class="op-preview-close">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="op-preview-loader" id="previewModalLoader">
            <div class="op-preview-spinner"></div>
            <p>Chargement en cours…</p>
        </div>
        <iframe class="op-preview-iframe" id="previewModalIframe" src="about:blank" onload="document.getElementById('previewModalLoader').style.display='none';"></iframe>
    </div>
</div>

<script>
// Ouvre la modal depuis data-attributes (slug encodé proprement)
function openPreviewFromData(btn) {
    const basePath = <?= json_encode((string) (BASE_PATH), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
    const type     = btn.getAttribute('data-preview-type');   // 'portfolio' ou 'cv'
    const slug     = btn.getAttribute('data-preview-slug');   // slug brut (peut contenir tirets, accents)
    const title    = btn.getAttribute('data-preview-title') || (type === 'cv' ? 'CV' : 'Portfolio');
    // Encoder chaque segment du slug séparément
    const encodedSlug = slug.split('/').map(s => encodeURIComponent(s)).join('/');
    const url = basePath + '/' + type + '/' + encodedSlug;
    openPreviewModal(url, title);
}

function openPreviewModal(url, title) {
    const modal  = document.getElementById('previewModal');
    const iframe = document.getElementById('previewModalIframe');
    const loader = document.getElementById('previewModalLoader');
    const titleEl = document.getElementById('previewModalTitle');
    const openBtn = document.getElementById('previewModalOpenBtn');

    titleEl.textContent = title || '';
    openBtn.href = url;
    iframe.src = 'about:blank';
    loader.style.display = 'flex';
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    // Small delay so loader shows before iframe starts loading
    setTimeout(() => { iframe.src = url; }, 50);
}

function closePreviewModal() {
    const modal  = document.getElementById('previewModal');
    const iframe = document.getElementById('previewModalIframe');
    modal.classList.remove('open');
    iframe.src = 'about:blank';
    document.body.style.overflow = '';
}

// Close on backdrop click
document.getElementById('previewModal').addEventListener('click', function(e) {
    if (e.target === this) closePreviewModal();
});

// Close on Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && document.getElementById('previewModal').classList.contains('open')) {
        closePreviewModal();
    }
});
</script>

<script>
document.getElementById('userSearch').addEventListener('input', function(){
    const q = this.value.toLowerCase();
    document.querySelectorAll('.user-item[data-name]').forEach(item => {
        item.style.display = item.getAttribute('data-name').toLowerCase().includes(q) ? '' : 'none';
    });
});

// Mise à jour sur place de la liste des utilisateurs et du contenu affiché (sans rechargement).
function phOceanRefresh(url) {
    // Sans le script de mise à jour en direct, on charge la page normalement (jamais de clic sans effet).
    if (typeof window.phLiveSwap !== 'function') { location.href = url || location.href; return Promise.resolve(); }
    var panel = document.querySelector('.content-panel');
    if (url && panel) panel.classList.add('is-loading');
    return window.phLiveSwap(['#userList', '.content-panel', '.count-num'], url ? {url: url} : {}).then(function () {
        if (panel) panel.classList.remove('is-loading');
        var si = document.getElementById('userSearch');
        if (si && si.value) si.dispatchEvent(new Event('input'));
    });
}
// Onglets Portfolios / CV : les deux listes sont déjà dans la page, le changement est immédiat.
function phShowType(type) {
    var panel = document.querySelector('.content-panel');
    panel.querySelectorAll('.type-tab').forEach(function (t) { t.classList.toggle('active', t.dataset.type === type); });
    panel.querySelectorAll('.op-pane').forEach(function (p) { p.hidden = p.dataset.pane !== type; });
    var body = panel.querySelector('.cp-body');
    if (body) body.scrollTop = 0;
    // Téléphone : si la page est déjà descendue, on revient au début de la liste choisie.
    var bar = panel.querySelector('.op-bar');
    if (bar && window.innerWidth <= 768) {
        var haut = panel.getBoundingClientRect().top + window.scrollY - bar.getBoundingClientRect().top;
        if (panel.getBoundingClientRect().top < bar.getBoundingClientRect().top - 1) window.scrollTo(0, Math.max(0, haut));
    }
}
document.addEventListener('click', function (e) {
    var a = e.target.closest('a.user-item[href*="user_id"], a.type-tab[href*="user_id"]');
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
    e.preventDefault();
    if (a.classList.contains('type-tab')) {
        history.replaceState({}, '', a.href);
        phShowType(a.dataset.type);
        return;
    }
    var layout = document.querySelector('.op-layout');
    if (layout && window.innerWidth <= 768) { layout.classList.add('user-selected'); window.scrollTo(0, 0); }
    history.pushState({}, '', a.href);
    phOceanRefresh(a.href);
});
window.addEventListener('popstate', function () {
    var layout = document.querySelector('.op-layout');
    if (layout) layout.classList.toggle('user-selected', /[?&]user_id=/.test(location.search));
    phOceanRefresh(location.href);
});

// Mobile: click user -> show content panel
function handleUserClick(e, el) {
    if (window.innerWidth <= 768) {
        // Let the href navigate (page reload with user_id) but also add class for animation
        const layout = document.querySelector('.op-layout');
        if (layout) layout.classList.add('user-selected');
    }
}

function backToList() {
    const layout = document.querySelector('.op-layout');
    if (layout) layout.classList.remove('user-selected');
    window.scrollTo(0, 0);
    // On mobile, go back to user list
    if (window.innerWidth <= 768) {
        window.history.pushState({}, '', '<?= BASE_PATH ?>/admin/ocean-portfolio');
        phOceanRefresh('<?= BASE_PATH ?>/admin/ocean-portfolio');
    }
}

// On load: if a user is selected, show content panel on mobile
(function(){
    const selectedUser = <?= $selectedUserId ? 'true' : 'false' ?>;
    if (selectedUser && window.innerWidth <= 768) {
        const layout = document.querySelector('.op-layout');
        if (layout) layout.classList.add('user-selected');
    }
})();
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
