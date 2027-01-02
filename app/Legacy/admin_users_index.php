<?php

$pageTitle  = 'Utilisateurs';
$activePage = 'users';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('users');

try {
    $pdo = getDB();
    $stmt = $pdo->query("
        SELECT u.id, u.fullname, u.email, u.username, u.role, u.plan, u.auth_method, u.is_active, u.avatar_url, u.created_at, u.is_blocked, u.phone, u.country,
               a.nom AS plan_nom
        FROM users u
        LEFT JOIN abonnements a ON a.id = u.plan
        WHERE COALESCE(u.is_guest, 0) = 0   -- comptes visiteurs (D-040) : pas des utilisateurs inscrits
        ORDER BY u.created_at DESC LIMIT 200
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($users as &$u) {
        $u['initials'] = mb_strtoupper(mb_substr($u['fullname']?:$u['email'],0,1));
        $u['created_at_formatted'] = \App\Support\Heure::date('d/m/Y à H:i', strtotime($u['created_at']));
        // Nom réel du plan (et non son identifiant numérique)
        $u['plan_label'] = $u['plan_nom'] !== null && $u['plan_nom'] !== '' ? $u['plan_nom'] : \App\Services\Billing\PlanService::nomDefaut();
    }
    unset($u);
    $totalUsersCount = count($users);
    $activeCount  = count(array_filter($users, fn($u)=>$u['is_active']==1));
    $blockedCount = count(array_filter($users, fn($u)=>$u['is_blocked']==1));
} catch (Exception $e) {
    $users = []; $totalUsersCount=$activeCount=$blockedCount=0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title><?= $pageTitle ?> — <?= APP_NAME ?></title>
<?php adminCSS(); ?>
<style>
.page-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:.875rem;margin-bottom:1.25rem}

.toolbar{display:flex;gap:.625rem;margin-bottom:1.125rem;flex-wrap:wrap;align-items:center}
.search-wrap{position:relative;flex:1;min-width:12.5rem}
.search-wrap svg{position:absolute;left:.6875rem;top:50%;transform:translateY(-50%);width:1rem;height:1rem;stroke:var(--text-3);fill:none;stroke-width:2}
.search-input{width:100%;padding:.5625rem .75rem .5625rem 2.25rem;border:1px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);transition:border-color .18s;outline:none}
.search-input:focus{border-color:var(--accent)}
select.filter-sel{padding:.5625rem .75rem;border:1px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);cursor:pointer;outline:none;transition:border-color .18s}
select.filter-sel:focus{border-color:var(--accent)}

.table-wrap{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{width:100%;border-collapse:collapse;min-width:37.5rem}
th{padding:.6875rem 1rem;text-align:left;font-size:.875rem;font-weight:600;color:var(--text-3);text-transform:none;letter-spacing:0;background:var(--bg);border-bottom:1px solid var(--border);white-space:nowrap}
td{padding:.75rem 1rem;border-bottom:1px solid var(--border);font-size:.875rem;color:var(--text);vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:rgba(23,61,255,.03)}
.user-cell{display:flex;align-items:center;gap:.625rem}
.mini-av{width:34px;height:34px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-family:var(--font-display-alt);font-weight:600;font-size:.875rem;color:#fff;flex-shrink:0;overflow:hidden}
.mini-av img{width:100%;height:100%;object-fit:cover}
.u-name{font-weight:600;font-size:.875rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:14.375rem}
.u-email{font-size:.875rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:14.375rem}
.method-badge{display:inline-flex;align-items:center;gap:.25rem;font-size:.875rem;font-weight:600;padding:.1875rem .5625rem;border-radius:.5rem;text-transform:capitalize}
.method-badge.email{background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.method-badge.google{background:var(--danger-soft);color:var(--danger)}
.method-badge.facebook{background:rgba(24,119,242,.1);color:#1877f2}
.status-pill{display:inline-flex;align-items:center;gap:.3125rem;font-size:.875rem;font-weight:600;padding:.1875rem .625rem;border-radius:.5rem}
.status-pill.active{background:var(--success-soft);color:var(--success)}
.status-pill.inactive{background:var(--warning-soft);color:var(--warning)}
.status-pill.blocked{background:var(--danger-soft);color:var(--danger)}
.action-btn{display:inline-flex;align-items:center;gap:.375rem;padding:.4375rem .875rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;border:1.5px solid var(--border);background:var(--surface);color:var(--text-2);cursor:pointer;transition:all .18s}
.action-btn:hover{background:var(--accent-soft);color:var(--accent-texte, var(--accent));border-color:var(--accent)}
.action-btn svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2}
.empty-state{text-align:center;padding:2.5rem;color:var(--text-3);font-size:.875rem}

/* ── Mobile responsive users ──────────────────── */
@media(max-width:768px){
    .page-stats{grid-template-columns:1fr 1fr;gap:.625rem}
    .toolbar{flex-direction:column;align-items:stretch}
    .search-wrap{min-width:0}
    .table-wrap{border-radius:var(--radius-sm)}
    /* Mobile: only show Utilisateur + Action columns */
    th:nth-child(2), td:nth-child(2),
    th:nth-child(3), td:nth-child(3),
    th:nth-child(4), td:nth-child(4),
    th:nth-child(5), td:nth-child(5){ display:none }
    table{min-width:0}
    .u-name,.u-email{max-width:none}
}
.msg-box{padding:.75rem 1rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;margin-bottom:1rem;display:none}
.msg-box.success{background:var(--success-soft);color:var(--success);border:1px solid rgba(6,214,160,.3);display:block}
.msg-box.error{background:var(--danger-soft);color:var(--danger);border:1px solid rgba(239,35,60,.3);display:block}

/* USER DETAIL MODAL */
.umodal-overlay{display:none;position:fixed;inset:0;background:rgba(10,14,36,.65);backdrop-filter:blur(5px);z-index:9998;align-items:center;justify-content:center;padding:1rem}
.umodal-overlay.active{display:flex;animation:fadeInM .2s ease}
.umodal{background:var(--surface);border-radius:1.125rem;width:100%;max-width:32.5rem;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.25);animation:popUpM .25s ease}
.umodal-header{padding:1.25rem 1.5rem 1rem;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;background:var(--surface);z-index:1}
.umodal-title{font-family:var(--font-display-alt);font-size:1rem;font-weight:600;color:var(--text)}
.umodal-close{width:2.125rem;height:2.125rem;border-radius:var(--radius-sm);background:var(--bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-2);transition:all .18s}
.umodal-close:hover{background:var(--danger-soft);color:var(--danger);border-color:var(--danger)}
.umodal-close svg{width:1rem;height:1rem;stroke:currentColor;fill:none;stroke-width:2.5}
.umodal-body{padding:1.25rem 1.5rem}
.ud-header{display:flex;align-items:center;gap:1rem;margin-bottom:1.25rem;padding-bottom:1rem;border-bottom:1px solid var(--border)}
.ud-avatar{width:3.75rem;height:3.75rem;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-family:var(--font-display-alt);font-weight:600;font-size:1.25rem;color:#fff;flex-shrink:0;overflow:hidden}
.ud-avatar img{width:100%;height:100%;object-fit:cover}
.ud-name{font-family:var(--font-display-alt);font-size:1.125rem;font-weight:600;color:var(--text)}
.ud-email{font-size:.875rem;color:var(--text-3);margin-top:.125rem}
.ud-plan{font-size:.875rem;font-weight:600;color:var(--accent-texte, var(--accent));margin-top:.25rem}
.ud-section{margin-bottom:1rem}
.ud-section-label{font-size:.875rem;font-weight:600;letter-spacing:0;text-transform:none;color:var(--text-3);margin-bottom:.625rem;padding-bottom:.375rem;border-bottom:1px solid var(--border)}
.ud-field{display:flex;justify-content:space-between;align-items:center;padding:.4375rem 0;font-size:.875rem}
.ud-field-label{color:var(--text-3);font-size:.875rem}
.ud-field-val{font-weight:600;color:var(--text);text-align:right;max-width:65%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.umodal-actions{display:flex;gap:.625rem;padding:1rem 1.5rem;border-top:1px solid var(--border);background:var(--surface);position:sticky;bottom:0}
.ubtn{flex:1;padding:.6875rem;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;border:none;display:flex;align-items:center;justify-content:center;gap:.4375rem;transition:all .18s}
.ubtn svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.ubtn.outline{background:transparent;border:1.5px solid var(--border);color:var(--text)}
.ubtn.outline:hover{background:var(--bg)}
.ubtn.danger{background:var(--danger);color:#fff}
.ubtn.danger:hover{background:#c9202e}
.ubtn.success{background:var(--success);color:#fff}
.ubtn.success:hover{background:#05b888}
.ubtn.loading{opacity:.7;pointer-events:none}
.spinner{width:.875rem;height:.875rem;border:2px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}

@media(max-width:600px){
    .toolbar{gap:.5rem}
    th,td{padding:.5625rem .75rem}
    .u-name,.u-email{max-width:7.5rem}
}
@media(max-width:480px){
}
/* Recherche et filtres : restent fixés sous la barre du haut au défilement (overflow « clip » : « hidden » empêche le collage) */
html,body{overflow-x:clip!important}
body .main,body .content{overflow-x:clip!important;overflow-y:visible!important}
body .content>.toolbar{position:sticky;top:var(--topbar-h,4.25rem);z-index:90;background:var(--bg);padding:.625rem 0!important;margin-bottom:.5rem!important}
</style>
</head>
<body>

<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>

<div class="main">
<?php adminTopbar('<span>Utilisateurs</span>','Administration &rsaquo; Utilisateurs',$totalNotifs,$adminInitials,$adminAvatar,$adminName); ?>

<div class="content">
    <div id="msgContainer"></div>

    <div class="page-stats">
        <div class="pstat ph-kpi ph-ok">
            <div><div class="pstat-val ph-v"><?= $totalUsersCount ?></div><div class="pstat-lbl ph-l">Total</div></div>
        </div>
        <div class="pstat ph-kpi ph-ok">
            <div><div class="pstat-val ph-v"><?= $activeCount ?></div><div class="pstat-lbl ph-l">Actifs</div></div>
        </div>
        <div class="pstat ph-kpi ph-ok">
            <div><div class="pstat-val ph-v"><?= $blockedCount ?></div><div class="pstat-lbl ph-l">Bloqués</div></div>
        </div>
    </div>

    <div class="toolbar">
        <div class="search-wrap">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" class="search-input" id="searchInput" placeholder="Rechercher par nom, email, username…">
        </div>
        <select class="filter-sel" id="statusFilter">
            <option value="">Tous les statuts</option>
            <option value="active">Actifs</option>
            <option value="inactive">Inactifs</option>
        </select>
        <select class="filter-sel" id="blockedFilter">
            <option value="">Tous</option>
            <option value="not_blocked">Non bloqués</option>
            <option value="blocked">Bloqués</option>
        </select>
    </div>

    <div class="table-wrap">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Authentification</th>
                        <th>Pays</th>
                        <th>Statut</th>
                        <th>Inscription</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="userTableBody">
                <?php if(empty($users)): ?>
                    <tr><td colspan="6"><div class="empty-state">Aucun utilisateur trouvé.</div></td></tr>
                <?php else: ?>
                    <?php foreach($users as $u): ?>
                    <tr class="user-row" data-user-id="<?= $u['id'] ?>">
                        <td>
                            <div class="user-cell">
                                <div class="mini-av">
                                    <?php if(!empty($u['avatar_url'])): ?><img src="<?= htmlspecialchars($u['avatar_url']) ?>" alt=""><?php else: ?><?= $u['initials'] ?><?php endif; ?>
                                </div>
                                <div>
                                    <div class="u-name"><?= htmlspecialchars($u['fullname']?:'—') ?></div>
                                    <div class="u-email"><?= htmlspecialchars($u['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="method-badge <?= htmlspecialchars($u['auth_method']) ?>"><?= htmlspecialchars(ucfirst($u['auth_method'])) ?></span></td>
                        <td><?= htmlspecialchars($u['country'] ?: '—') ?></td>
                        <td>
                            <?php if($u['is_blocked']): ?>
                                <span class="status-pill blocked">Bloqué</span>
                            <?php elseif($u['is_active']): ?>
                                <span class="status-pill active">Actif</span>
                            <?php else: ?>
                                <span class="status-pill inactive">Inactif</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($u['created_at_formatted']) ?></td>
                        <td>
                            <button class="action-btn view-user-btn" data-user-id="<?= $u['id'] ?>">
                                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                Voir
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>

<!-- USER DETAIL MODAL -->
<style>
/* Fenêtre latérale, comme le détail d'une transaction */
.user-row{cursor:pointer}
#userModal{align-items:stretch!important;justify-content:flex-end!important;padding:0!important;backdrop-filter:none!important;background:rgba(17,17,30,.45)!important}
#userModal .umodal{width:min(32.5rem,100%)!important;max-width:32.5rem!important;max-height:none!important;height:100%;margin:0!important;border-radius:0!important;display:flex;flex-direction:column;overflow:hidden!important;animation:udIn .16s ease!important}
#userModal .umodal-header{background:#1f2430!important;min-height:3.375rem;padding:0 .875rem 0 1.25rem!important;flex-shrink:0}
#userModal .umodal-title{color:#fff;font-size:.9rem}
#userModal .umodal-close{background:none;color:#fff;border-color:rgba(255,255,255,.3)}
#userModal .umodal-body{flex:1;overflow-y:auto}
#userModal .umodal-actions{flex-shrink:0}
@keyframes udIn{from{transform:translateX(100%)}to{transform:none}}
</style>
<div class="umodal-overlay" id="userModal">
    <div class="umodal">
        <div class="umodal-header">
            <div class="umodal-title">Détails utilisateur</div>
            <button class="umodal-close" id="modalCloseBtn"><span class="um-x-txt">Fermer</span>
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="umodal-body" id="modalContent">
            <div style="text-align:center;padding:2.5rem;color:var(--text-3)">Chargement…</div>
        </div>
        <div class="umodal-actions" id="modalActions" style="display:none;flex-wrap:wrap">
            <button class="ubtn outline" id="modalCloseBtnAlt">Fermer</button>
            <button class="ubtn outline" id="resetModifBtn" style="flex-basis:100%"><svg viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg> Réinitialiser limite de modification</button>
            <button class="ubtn danger" id="toggleBlockBtn"><svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg> Bloquer</button>
            <button class="ubtn danger" id="deleteUserBtn" style="background:#7f1d1d;border-color:#7f1d1d"><svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6m5 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Supprimer</button>
        </div>
    </div>
</div>

<?php adminFooterScripts(); ?>
<script>
const ICON_LOCK   = '<svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>';
const ICON_UNLOCK = '<svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 019.9-1"/></svg>';
const ICON_TRASH  = '<svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6m5 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg>';

// All users from PHP — plan_label is always a safe string
const allUsers = <?= ph_val(json_encode(array_values($users), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP)) ?>;
let filteredUsers = [...allUsers];
let currentUserId = null;

const searchInput   = document.getElementById('searchInput');
const statusFilter  = document.getElementById('statusFilter');
const blockedFilter = document.getElementById('blockedFilter');
const userTableBody = document.getElementById('userTableBody');
const userModal     = document.getElementById('userModal');
const modalContent  = document.getElementById('modalContent');
const modalActions  = document.getElementById('modalActions');

function esc(str){ return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

// Compte ajouté, modifié ou supprimé ailleurs (D-082) : la liste suit, recherche et filtres gardés.
window.phMajUtilisateurs = function () {
    return fetch(location.href, {credentials: 'same-origin', cache: 'no-store', headers: {'X-Requested-With': 'XMLHttpRequest', 'X-PH-Live': '1', Accept: 'text/html'}})
        .then(r => r.text()).then(html => {
            const m = html.match(/const allUsers = (\[.*\]);\n/);
            if (m) { allUsers.splice(0, allUsers.length, ...JSON.parse(m[1])); filterUsers(); }
        });
};

function filterUsers() {
    const s = searchInput.value.toLowerCase().trim();
    const sv = statusFilter.value;
    const bv = blockedFilter.value;
    filteredUsers = allUsers.filter(u => {
        const ms = !s || (u.fullname||'').toLowerCase().includes(s) || (u.email||'').toLowerCase().includes(s) || (u.username||'').toLowerCase().includes(s);
        const mst = !sv || (sv==='active' && u.is_active==1 && u.is_blocked==0) || (sv==='inactive' && u.is_active==0);
        const mb  = !bv || (bv==='blocked' && u.is_blocked==1) || (bv==='not_blocked' && u.is_blocked==0);
        return ms && mst && mb;
    });
    renderTable();
}

function renderTable() {
    if (!filteredUsers.length) {
        userTableBody.innerHTML = '<tr><td colspan="6"><div class="empty-state">Aucun utilisateur ne correspond à votre recherche.</div></td></tr>';
        return;
    }
    userTableBody.innerHTML = filteredUsers.map(u => {
        const statusCls = u.is_blocked ? 'blocked' : (u.is_active ? 'active' : 'inactive');
        const statusLbl = u.is_blocked ? 'Bloqué' : (u.is_active ? 'Actif' : 'Inactif');
        const av = u.avatar_url ? `<img src="${esc(u.avatar_url)}" alt="">` : esc(u.initials||'?');
        return `<tr class="user-row" data-user-id="${u.id}">
            <td><div class="user-cell"><div class="mini-av">${av}</div><div><div class="u-name">${esc(u.fullname||'—')}</div><div class="u-email">${esc(u.email)}</div></div></div></td>
            <td><span class="method-badge ${esc(u.auth_method)}">${esc((u.auth_method||'').charAt(0).toUpperCase()+(u.auth_method||'').slice(1))}</span></td>
            <td>${esc(u.country||'—')}</td>
            <td><span class="status-pill ${statusCls}">${statusLbl}</span></td>
            <td>${esc(u.created_at_formatted)}</td>
            <td><button class="action-btn view-user-btn" data-user-id="${u.id}"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Voir</button></td>
        </tr>`;
    }).join('');
    attachListeners();
}

function attachListeners() {
    document.querySelectorAll('.view-user-btn').forEach(btn => {
        btn.addEventListener('click', () => showUserModal(parseInt(btn.getAttribute('data-user-id'))));
    });
}

function showUserModal(userId) {
    const u = allUsers.find(x => x.id == userId);
    if (!u) return;
    currentUserId = userId;

    const av = u.avatar_url ? `<img src="${esc(u.avatar_url)}" alt="">` : esc(u.initials||'?');
    const statusCls = u.is_blocked ? 'blocked' : (u.is_active ? 'active' : 'inactive');
    const statusLbl = u.is_blocked ? 'Bloqué' : (u.is_active ? 'Actif' : 'Inactif');
    const planStr = u.plan_label || u.plan || '—';

    modalContent.innerHTML = `
        <div class="ud-header">
            <div class="ud-avatar">${av}</div>
            <div>
                <div class="ud-name">${esc(u.fullname||'Utilisateur')}</div>
                <div class="ud-email">${esc(u.email)}</div>
                <div class="ud-plan">Plan : ${esc(planStr)}</div>
            </div>
        </div>
        <div class="ud-section">
            <div class="ud-section-label">Informations personnelles</div>
            <div class="ud-field"><span class="ud-field-label">Nom complet</span><span class="ud-field-val">${esc(u.fullname||'—')}</span></div>
            <div class="ud-field"><span class="ud-field-label">Nom d'utilisateur</span><span class="ud-field-val">${esc(u.username||'—')}</span></div>
            <div class="ud-field"><span class="ud-field-label">Email</span><span class="ud-field-val">${esc(u.email)}</span></div>
            <div class="ud-field"><span class="ud-field-label">Téléphone</span><span class="ud-field-val">${esc(u.phone||'—')}</span></div>
            <div class="ud-field"><span class="ud-field-label">Pays</span><span class="ud-field-val">${esc(u.country||'—')}</span></div>
            <div class="ud-field"><span class="ud-field-label">Rôle</span><span class="ud-field-val">${u.role==0?'Administrateur':'Utilisateur'}</span></div>
        </div>
        <div class="ud-section">
            <div class="ud-section-label">Statut & Sécurité</div>
            <div class="ud-field"><span class="ud-field-label">Statut</span><span class="ud-field-val"><span class="status-pill ${statusCls}">${statusLbl}</span></span></div>
            <div class="ud-field"><span class="ud-field-label">Authentification</span><span class="ud-field-val">${esc((u.auth_method||'').charAt(0).toUpperCase()+(u.auth_method||'').slice(1))}</span></div>
        </div>
        <div class="ud-section">
            <div class="ud-section-label">Abonnement</div>
            <div class="ud-field"><span class="ud-field-label">Plan actuel</span><span class="ud-field-val" id="udCurrentPlanVal">${esc(planStr)}</span></div>
            <div class="ud-field"><span class="ud-field-label">Date d'inscription</span><span class="ud-field-val">${esc(u.created_at_formatted)}</span></div>
            <div style="margin-top:.625rem;display:flex;gap:.5rem;align-items:center">
                <select id="planSelect" class="filter-sel" style="flex:1;min-width:0">
                    <option value="">Chargement des plans…</option>
                </select>
                <button class="ubtn outline" id="activatePlanBtn" style="flex:0 0 auto;padding:.5625rem 1rem" disabled>Activer</button>
            </div>
        </div>
        <div class="ud-section" id="udContentSection">
            <div class="ud-section-label">Contenu créé</div>
            <div style="padding:.875rem 0;color:var(--text-3);font-size:.875rem;text-align:center">Chargement…</div>
        </div>`;

    // Charge le nombre et le détail des CV / portfolios créés par cet utilisateur
    (async () => {
        const contentSection = document.getElementById('udContentSection');
        try {
            const [statsRes, contentRes] = await Promise.all([
                fetch(`<?= BASE_PATH ?>/api/admin/portfolios/user-stats?user_id=${userId}`).then(r => r.json()),
                fetch(`<?= BASE_PATH ?>/api/admin/portfolios/user-content?user_id=${userId}`).then(r => r.json())
            ]);
            if (!contentSection) return; // la modale a peut-être été fermée entre-temps
            const cvCount = statsRes.cv_count ?? (contentRes.cvs || []).length;
            const pfCount = statsRes.portfolio_count ?? (contentRes.portfolios || []).length;
            const cvRemaining = statsRes.cv_remaining;
            const pfRemaining = statsRes.portfolio_remaining;
            const cvRemainingStr = (cvRemaining === null || cvRemaining === undefined) ? 'Illimité' : cvRemaining;
            const pfRemainingStr = (pfRemaining === null || pfRemaining === undefined) ? 'Illimité' : pfRemaining;
            const cvs = contentRes.cvs || [];
            const pfs = contentRes.portfolios || [];

            const pfList = pfs.length ? pfs.map(p => {
                const nom = esc(`${p.prenom||''} ${p.nom||''}`.trim()) || esc(p.titre) || 'Sans titre';
                const link = p.slug ? `<?= BASE_PATH ?>/portfolio/${esc(p.slug)}` : null;
                const nomAttr = nom.replace(/'/g, "\\'");
                return `<div class="ud-field"><span class="ud-field-label">${nom}${p.template_nom ? ' <span style="color:var(--text-3);font-weight:400">(' + esc(p.template_nom) + ')</span>' : ''}</span><span class="ud-field-val">${link ? `<a href="#" onclick="openUcpPreviewModal('${link}', '${nomAttr}'); return false;" style="color:var(--accent-texte, var(--primary));cursor:pointer">Voir ↗</a>` : (p.est_publie ? 'Publié' : 'Brouillon')}</span></div>`;
            }).join('') : '<div style="color:var(--text-3);font-size:.875rem;padding:.25rem 0">Aucun portfolio créé.</div>';

            const cvList = cvs.length ? cvs.map(c => {
                const nom = esc(`${c.prenom||''} ${c.nom||''}`.trim()) || esc(c.titre_poste) || 'Sans titre';
                const link = c.slug ? `<?= BASE_PATH ?>/cv/${esc(c.slug)}` : null;
                const nomAttr = nom.replace(/'/g, "\\'");
                const nbModif = c.nb_modifications || 0;
                return `<div class="ud-field"><span class="ud-field-label">${nom}${c.titre_poste ? ' <span style="color:var(--text-3);font-weight:400">— ' + esc(c.titre_poste) + '</span>' : ''}<br><span style="color:var(--text-3);font-weight:400;font-size:.875rem">${nbModif} modification${nbModif>1?'s':''}</span></span><span class="ud-field-val">${link ? `<a href="#" onclick="openUcpPreviewModal('${link}', '${nomAttr}'); return false;" style="color:var(--accent-texte, var(--primary));cursor:pointer">Voir ↗</a>` : (c.est_publie ? 'Publié' : 'Brouillon')}</span></div>`;
            }).join('') : '<div style="color:var(--text-3);font-size:.875rem;padding:.25rem 0">Aucun CV créé.</div>';

            contentSection.innerHTML = `
                <div class="ud-section-label">Contenu créé</div>
                <div class="ud-field"><span class="ud-field-label">Portfolios créés</span><span class="ud-field-val">${pfCount}</span></div>
                <div class="ud-field"><span class="ud-field-label">Portfolios restants à créer</span><span class="ud-field-val">${pfRemainingStr}</span></div>
                ${pfList}
                <div class="ud-field" style="margin-top:.5rem"><span class="ud-field-label">CV créés</span><span class="ud-field-val">${cvCount}</span></div>
                <div class="ud-field"><span class="ud-field-label">CV restants à créer</span><span class="ud-field-val">${cvRemainingStr}</span></div>
                ${cvList}
            `;
        } catch (e) {
            if (contentSection) contentSection.innerHTML = '<div class="ud-section-label">Contenu créé</div><div style="color:var(--text-3);font-size:.875rem">Impossible de charger le contenu.</div>';
        }
    })();

    // Action buttons
    modalActions.style.display = 'flex';
    const toggleBtn = document.getElementById('toggleBlockBtn');
    toggleBtn.className = u.is_blocked ? 'ubtn success' : 'ubtn danger';
    toggleBtn.innerHTML = u.is_blocked ? (ICON_UNLOCK + ' Débloquer') : (ICON_LOCK + ' Bloquer');
    toggleBtn.onclick = () => toggleBlock(userId, !u.is_blocked);

    const deleteBtn = document.getElementById('deleteUserBtn');
    deleteBtn.onclick = () => deleteUser(userId, u.fullname || u.email || ('#' + userId));

    const resetBtn = document.getElementById('resetModifBtn');
    resetBtn.onclick = () => resetUserModifications(userId, resetBtn);

    loadPlansIntoSelect(u.plan);

    userModal.classList.add('active');
}

// ── Réinitialisation de la limite de modification ─────────────
async function resetUserModifications(userId, btn) {
    const ok = await customConfirm("Ses compteurs de modifications (portfolios, CV et éléments partagés) repasseront à zéro, comme s'il n'avait encore rien modifié sur son plan actuel.", {title: 'Réinitialiser la limite de modification de cet utilisateur ?', okText: 'Réinitialiser', danger: false});
    if (!ok) {
        return;
    }
    const originalHtml = btn.innerHTML;
    btn.classList.add('loading');
    btn.innerHTML = '<div class="spinner"></div> Réinitialisation…';

    fetch(`<?= BASE_PATH ?>/api/admin/users/reset-modifications`, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({user_id: userId})
    })
    .then(r => r.json())
    .then(data => {
        showToast(data.message || (data.success ? 'Limite réinitialisée' : 'Erreur'), data.success ? 'success' : 'error');
    })
    .catch(() => {
        showToast('Erreur de connexion au serveur', 'error');
    })
    .finally(() => {
        btn.classList.remove('loading');
        btn.innerHTML = originalHtml;
    });
}

// ── Activation manuelle d'un plan d'abonnement ─────────────────
let cachedPlans = null;

function loadPlansIntoSelect(currentPlanId) {
    const sel = document.getElementById('planSelect');
    const activateBtn = document.getElementById('activatePlanBtn');
    if (!sel || !activateBtn) return;

    const fill = (plans) => {
        if (!plans || !plans.length) {
            sel.innerHTML = '<option value="">Aucun plan disponible</option>';
            activateBtn.disabled = true;
            return;
        }
        sel.innerHTML = plans.map(p => {
            const label = `${p.nom} — ${Number(p.prix) > 0 ? Number(p.prix).toLocaleString('fr-FR') + ' ' + (({XOF:'FCFA',XAF:'FCFA'})[p.devise]||p.devise||'') : 'prix 0'}`;
            const selected = String(p.id) === String(currentPlanId) ? 'selected' : '';
            return `<option value="${p.id}" ${selected}>${esc(label)}</option>`;
        }).join('');
        activateBtn.disabled = false;
    };

    if (cachedPlans) { fill(cachedPlans); }
    else {
        sel.innerHTML = '<option value="">Chargement des plans…</option>';
        activateBtn.disabled = true;
        fetch(`<?= BASE_PATH ?>/api/admin/subscriptions`)
            .then(r => r.json())
            .then(data => {
                if (data.success) { cachedPlans = data.data || []; fill(cachedPlans); }
                else { sel.innerHTML = '<option value="">Impossible de charger les plans</option>'; }
            })
            .catch(() => { sel.innerHTML = '<option value="">Impossible de charger les plans</option>'; });
    }

    activateBtn.onclick = () => activateUserPlan(currentUserId, sel, activateBtn);
}

async function activateUserPlan(userId, sel, btn) {
    const planId = sel.value;
    if (!planId) return;
    const planLabel = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].textContent : '';
    const ok = await customConfirm('Cela remplace immédiatement son abonnement actuel, sans passer par un paiement.', {title: `Activer le plan « ${planLabel} » pour cet utilisateur ?`, okText: 'Activer', danger: false});
    if (!ok) {
        return;
    }

    const originalHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<div class="spinner"></div>';

    fetch(`<?= BASE_PATH ?>/api/admin/users/activate-plan`, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({user_id: userId, plan_id: planId})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const idx = allUsers.findIndex(u => u.id == userId);
            if (idx !== -1) { allUsers[idx].plan = planId; allUsers[idx].plan_label = data.plan_nom; allUsers[idx].plan_nom = data.plan_nom; }
            const planValEl = document.getElementById('udCurrentPlanVal');
            if (planValEl) planValEl.textContent = data.plan_nom || planLabel;
            showToast(data.message || 'Plan activé', 'success');
        } else {
            showToast(data.message || "Erreur lors de l'activation du plan", 'error');
        }
    })
    .catch(() => {
        showToast('Erreur de connexion au serveur', 'error');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
    });
}

function closeModal() {
    userModal.classList.remove('active');
    currentUserId = null;
}

document.addEventListener('click', e => {
    const row = e.target.closest('tr.user-row');
    if (row && !e.target.closest('a, button, input, select')) showUserModal(parseInt(row.dataset.userId));
});
document.getElementById('modalCloseBtn').addEventListener('click', closeModal);
document.getElementById('modalCloseBtnAlt').addEventListener('click', closeModal);
userModal.addEventListener('click', e => { if (e.target === userModal) closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

async function toggleBlock(userId, shouldBlock) {
    if (shouldBlock && typeof customConfirm === 'function' && !await customConfirm('Cette personne sera déconnectée et ne pourra plus entrer dans son compte. Ses documents sont conservés.', { title: 'Bloquer ce compte ?', okText: 'Bloquer' })) { return; }
    const btn = document.getElementById('toggleBlockBtn');
    btn.classList.add('loading');
    btn.innerHTML = '<div class="spinner"></div> En cours…';

    fetch(`<?= BASE_PATH ?>/api/admin/users/toggle-block`, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({user_id: userId, is_blocked: shouldBlock ? 1 : 0})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const idx = allUsers.findIndex(u => u.id == userId);
            if (idx !== -1) allUsers[idx].is_blocked = shouldBlock ? 1 : 0;
            filterUsers();
            showToast(data.message || (shouldBlock ? 'Utilisateur bloqué' : 'Utilisateur débloqué'), 'success');
            setTimeout(() => showUserModal(userId), 400);
        } else {
            showToast(data.message || 'Erreur lors de la mise à jour', 'error');
            btn.classList.remove('loading');
            const u = allUsers.find(x => x.id == userId);
            if (u) { btn.className = u.is_blocked ? 'ubtn success' : 'ubtn danger'; btn.innerHTML = u.is_blocked ? (ICON_UNLOCK + ' Débloquer') : (ICON_LOCK + ' Bloquer'); }
        }
    })
    .catch(() => {
        showToast('Erreur de connexion au serveur', 'error');
        btn.classList.remove('loading');
    });
}

searchInput.addEventListener('input', filterUsers);
statusFilter.addEventListener('change', filterUsers);
blockedFilter.addEventListener('change', filterUsers);
attachListeners();

async function deleteUser(userId, label) {
    const ok = await customConfirm(`Cette action est irréversible : son compte et toutes ses données seront supprimés.`, {title: `Êtes-vous sûr de vouloir supprimer définitivement l'utilisateur « ${label} » ?`, okText: 'Supprimer'});
    if (!ok) {
        return;
    }

    const btn = document.getElementById('deleteUserBtn');
    const retire = allUsers.find(u => u.id == userId), place = allUsers.indexOf(retire);
    closeModal();
    if (retire) { allUsers.splice(place, 1); filterUsers(); }   // disparaît au clic ; revient si le serveur refuse
    const remettre = () => { if (retire && !allUsers.includes(retire)) { allUsers.splice(place, 0, retire); filterUsers(); } };

    fetch(`<?= BASE_PATH ?>/api/admin/users/delete`, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({user_id: userId})
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast(data.message || 'Utilisateur supprimé', 'success');
            // Mise à jour sur place (sans rechargement) : retrait de la ligne et des compteurs (total, actifs, bloqués).
            (function () {
                const u = retire;
                if (u) {
                    const v = document.querySelectorAll('.page-stats .pstat-val');
                    const dec = el => { if (el) el.textContent = Math.max(0, (parseInt(el.textContent, 10) || 0) - 1); };
                    dec(v[0]);
                    if (u.is_blocked == 1) dec(v[2]); else if (u.is_active == 1) dec(v[1]);
                }
            })();
        } else {
            remettre();
            showToast(data.message || 'Erreur lors de la suppression', 'error');
            btn.classList.remove('loading');
            btn.disabled = false;
            btn.innerHTML = ICON_TRASH + ' Supprimer';
        }
    })
    .catch(() => {
        remettre();
        showToast('Erreur de connexion au serveur', 'error');
        btn.classList.remove('loading');
        btn.disabled = false;
        btn.innerHTML = ICON_TRASH + ' Supprimer';
    });
}

</script>
<!-- ── Preview Modal (CV & Portfolio) — même style que l'espace CV & Portfolios admin ── -->
<style>
.ucp-preview-overlay {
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
.ucp-preview-overlay.open { display: flex; }
.ucp-preview-box {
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
.ucp-preview-header {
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
.ucp-preview-title {
    display: flex;
    align-items: center;
    gap: 8px;
    flex: 1;
    min-width: 0;
    font-family: var(--font-display-alt, inherit);
    font-size: .9375rem;
    font-weight: 600;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ucp-preview-title svg { width:16px;height:16px;stroke:var(--primary,#173dff);fill:none;stroke-width:2;flex-shrink:0; }
.ucp-preview-newtab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 8px;
    border: 1.5px solid var(--border, #e2e8f0);
    background: var(--bg, #f8fafc);
    color: var(--text-2, #64748b);
    font-size: .875rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    transition: all .18s;
    flex-shrink: 0;
}
.ucp-preview-newtab:hover { border-color: var(--primary,#173dff); color: var(--primary,#173dff); }
.ucp-preview-newtab svg { width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2.5; }
.ucp-preview-close {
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
.ucp-preview-close:hover { border-color: #ef4444; color: #ef4444; background: rgba(239,68,68,.08); }
.ucp-preview-close svg { width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round; }
.ucp-preview-loader {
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
.ucp-preview-spinner { width:40px;height:40px;border:3px solid var(--border,#e2e8f0);border-top-color:var(--primary,#173dff);border-radius:50%;animation:spinPM .7s linear infinite; }
.ucp-preview-loader p { font-size:.875rem;color:var(--text-3,#94a3b8);margin:0; }
.ucp-preview-iframe { flex:1;width:100%;border:none;display:block; }
@keyframes fadeInPM { from{opacity:0} to{opacity:1} }
@keyframes popUpPM  { from{opacity:0;transform:scale(.95) translateY(8px)} to{opacity:1;transform:scale(1) translateY(0)} }
@keyframes spinPM   { to{transform:rotate(360deg)} }
@media(max-width:768px){
    .ucp-preview-header { padding:max(10px,env(safe-area-inset-top,10px)) 12px 10px; flex-wrap:nowrap; gap:6px; min-height:54px; }
    .ucp-preview-title { font-size:.875rem; flex:1; min-width:0; overflow:hidden; }
    .ucp-preview-close { width:32px; height:32px; flex-shrink:0; display:flex!important; }
    .ucp-preview-newtab-label { display:none; }
    .ucp-preview-newtab { padding:7px 10px; }
}
</style>
<div class="ucp-preview-overlay" id="ucpPreviewModal">
    <div class="ucp-preview-box">
        <div class="ucp-preview-header">
            <div class="ucp-preview-title">
                <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <span id="ucpPreviewModalTitle"></span>
            </div>
            <a id="ucpPreviewModalOpenBtn" href="#" target="_blank" class="ucp-preview-newtab">
                <svg viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                <span class="ucp-preview-newtab-label">Ouvrir dans un nouvel onglet</span>
            </a>
            <button onclick="closeUcpPreviewModal()" class="ucp-preview-close">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="ucp-preview-loader" id="ucpPreviewModalLoader">
            <div class="ucp-preview-spinner"></div>
            <p>Chargement en cours…</p>
        </div>
        <iframe class="ucp-preview-iframe" id="ucpPreviewModalIframe" src="about:blank" onload="document.getElementById('ucpPreviewModalLoader').style.display='none';"></iframe>
    </div>
</div>
<script>
function openUcpPreviewModal(url, title) {
    const modal   = document.getElementById('ucpPreviewModal');
    const iframe  = document.getElementById('ucpPreviewModalIframe');
    const loader  = document.getElementById('ucpPreviewModalLoader');
    const titleEl = document.getElementById('ucpPreviewModalTitle');
    const openBtn = document.getElementById('ucpPreviewModalOpenBtn');

    titleEl.textContent = title || '';
    openBtn.href = url;
    iframe.src = 'about:blank';
    loader.style.display = 'flex';
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    setTimeout(() => { iframe.src = url; }, 50);
}
function closeUcpPreviewModal() {
    const modal  = document.getElementById('ucpPreviewModal');
    const iframe = document.getElementById('ucpPreviewModalIframe');
    modal.classList.remove('open');
    iframe.src = 'about:blank';
    document.body.style.overflow = '';
}
document.getElementById('ucpPreviewModal').addEventListener('click', function(e) {
    if (e.target === this) closeUcpPreviewModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && document.getElementById('ucpPreviewModal').classList.contains('open')) closeUcpPreviewModal();
});
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
