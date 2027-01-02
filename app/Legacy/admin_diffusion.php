<?php

$pageTitle  = 'Diffusion';
$activePage = 'diffusion';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('diffusion');

$pdo = getDB();

// ── Création des tables si nécessaire ────────────────────────
try {
    /* DDL gere par les migrations */
    /* DDL gere par les migrations */
} catch(Exception $e) {}

// ── Créer le dossier uploads/diffusion ──────────────────────
$uploadDir = public_path('uploads/diffusion') . '/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// ── Charger tous les utilisateurs (non-admin) ────────────────
$allUsers = [];
try {
    $allUsers = $pdo->query("SELECT id, fullname, email FROM users WHERE role=1 AND is_active=1 AND COALESCE(is_guest, 0) = 0 ORDER BY fullname ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {}

// ── Charger la liste des diffusions envoyées ─────────────────
$broadcasts = [];
try {
    $broadcasts = $pdo->query("
        SELECT b.*, u.fullname AS author_name,
               (SELECT COUNT(*) FROM broadcast_recipients br WHERE br.broadcast_id=b.id) AS recipient_count
        FROM broadcasts b
        LEFT JOIN users u ON u.id=b.created_by
        ORDER BY b.created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Diffusion &mdash; <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<?php adminCSS(); ?>
<style>
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:1.5rem}
.card-header{padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.625rem}
.card-icon{width:2.375rem;height:2.375rem;border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.card-icon svg{width:1.125rem;height:1.125rem;stroke:currentColor;fill:none;stroke-width:2}
.card-icon.blue{background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.card-icon.green{background:var(--success-soft);color:var(--success)}
.card-title{font-family:var(--font-display);font-size:1rem;font-weight:400;font-style:italic;color:var(--text)}
.card-sub{font-size:.875rem;color:var(--text-3);margin-top:1px}
.card-body{padding:1.375rem}
.form-group{margin-bottom:1.125rem}
.form-group label{display:block;font-size:.875rem;font-weight:600;color:var(--text-2);margin-bottom:.4375rem}
.form-group input[type=text],.form-group textarea{width:100%;padding:.625rem .875rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);outline:none;transition:border-color .18s;resize:vertical}
.form-group input[type=text]:focus,.form-group textarea:focus{border-color:var(--accent)}
.form-group textarea{min-height:8.75rem;line-height:1.65}
.form-hint{font-size:.875rem;color:var(--text-3);margin-top:.3125rem}
.file-upload-zone{border:2px dashed var(--border);border-radius:var(--radius-sm);padding:1.25rem;text-align:center;cursor:pointer;transition:all .2s;position:relative}
.file-upload-zone:hover,.file-upload-zone.drag{border-color:var(--accent);background:var(--accent-soft)}
.file-upload-zone input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.file-upload-zone svg{width:1.75rem;height:1.75rem;stroke:var(--text-3);fill:none;stroke-width:1.5;margin-bottom:.5rem}
.file-upload-zone .fuz-label{font-size:.875rem;color:var(--text-2);font-weight:600}
.file-upload-zone .fuz-sub{font-size:.875rem;color:var(--text-3);margin-top:.1875rem}
#filePreview{margin-top:10px;display:none}
#filePreview img{max-width:100%;max-height:160px;border-radius:var(--radius-sm);object-fit:contain}
/* Recipient selection */
.recipient-toggle{display:flex;gap:.625rem;margin-bottom:.875rem;flex-wrap:wrap}
.rt-btn{display:inline-flex;align-items:center;gap:.4375rem;padding:.5625rem 1.125rem;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;background:var(--surface);color:var(--text-2);transition:all .18s}
.rt-btn.active{border-color:var(--accent);background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.rt-btn svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2}
.user-select-wrap{display:none}
.user-select-wrap.show{display:block}
.user-search{width:100%;padding:.5625rem .8125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);outline:none;margin-bottom:.625rem;transition:border-color .18s}
.user-search:focus{border-color:var(--accent)}
.user-list{max-height:16.25rem;overflow-y:auto;border:1.5px solid var(--border);border-radius:var(--radius-sm)}
.user-item{display:flex;align-items:center;gap:.625rem;padding:.625rem .875rem;border-bottom:1px solid var(--border);cursor:pointer;transition:background .15s;user-select:none}
.user-item:last-child{border-bottom:none}
.user-item:hover{background:var(--bg)}
.user-item.selected{background:var(--accent-soft)}
.user-item input[type=checkbox]{display:none}
.ui-av{width:1.875rem;height:1.875rem;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-size:.875rem;font-weight:600;color:#fff;flex-shrink:0;font-family:var(--font-display-alt)}
.ui-info{flex:1;min-width:0}
.ui-name{font-size:.875rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ui-email{font-size:.875rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
/* Destinataires : interrupteur en forme de pilule */
.ui-check{position:relative;width:2.875rem;height:1.625rem;border-radius:999px;background:#cbd0da;flex-shrink:0;transition:background .2s}
.ui-check::after{content:'';position:absolute;top:.1875rem;left:.1875rem;width:1.25rem;height:1.25rem;border-radius:50%;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3);transition:transform .2s}
.user-item.selected .ui-check{background:var(--accent)}
.user-item.selected .ui-check::after{transform:translateX(20px)}
.ui-check svg{display:none}
html[data-theme="dark"] .user-item:not(.selected) .ui-check{background:#3f3f46}
.select-counter{font-size:.875rem;color:var(--text-3);margin-top:.5rem;font-weight:600}
/* Send button */
.btn-send{display:inline-flex;align-items:center;gap:.5rem;padding:.75rem 1.75rem;background:var(--accent);color:#fff;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .2s;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-send:hover{background:#3250d4;transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-send:disabled{opacity:.6;cursor:not-allowed;transform:none}
.btn-send svg{width:1rem;height:1rem;stroke:currentColor;fill:none;stroke-width:2.5}
/* Broadcast list */
.broadcast-item{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1rem 1.125rem;margin-bottom:.75rem;display:flex;align-items:flex-start;gap:.875rem;transition:box-shadow .18s;overflow:hidden;max-width:100%}
.broadcast-item:hover{box-shadow:0 1px 2px rgba(16,24,40,.08)}
.bi-icon{width:2.5rem;height:2.5rem;border-radius:.625rem;background:var(--accent-soft);display:flex;align-items:center;justify-content:center;flex-shrink:0;margin-top:.125rem}
.bi-icon svg{width:1.125rem;height:1.125rem;stroke:var(--accent);fill:none;stroke-width:2}
.bi-body{flex:1;min-width:0;overflow:hidden}
.bi-title{font-family:var(--font-display);font-size:.9375rem;font-weight:400;font-style:italic;color:var(--text);margin-bottom:.25rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bi-msg{font-size:.875rem;color:var(--text-3);line-height:1.55;margin-bottom:.5rem;word-break:break-word;overflow-wrap:break-word;white-space:pre-wrap}
.bi-msg.collapsed{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
#lireModal .modal-box.lire-box{max-width:42.5rem;text-align:left}
.lire-tete{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}
.lire-tete .modal-title{font-style:normal;font-weight:600;overflow-wrap:anywhere}
.lire-x{flex:0 0 2.5rem;width:2.5rem;height:2.5rem;display:grid;place-items:center;border:1px solid var(--border);border-radius:.625rem;background:var(--surface);color:var(--text);cursor:pointer}
.lire-x svg{width:1.125rem;height:1.125rem;fill:none;stroke:currentColor;stroke-width:2}
#lireImage{max-width:100%;max-height:20rem;border-radius:.625rem;margin-bottom:.875rem;display:block}#lireImage[hidden]{display:none}
#lireCorps{white-space:pre-wrap;overflow-wrap:anywhere;font-size:.9375rem;line-height:1.65;color:var(--text)}
#lireCorps iframe{display:block;width:100%;min-height:120px;border:1px solid var(--border);border-radius:10px;background:#fff}
.bi-meta{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap}
.bi-badge{display:inline-flex;align-items:center;gap:.3125rem;font-size:.875rem;font-weight:600;color:var(--text-3)}
.bi-badge svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2}
.bi-img{width:3.75rem;height:3.75rem;border-radius:var(--radius-sm);object-fit:cover;flex-shrink:0;border:1px solid var(--border)}
.bi-actions{display:flex;gap:.375rem;flex-shrink:0;flex-wrap:wrap;align-items:flex-start;margin-top:.125rem}
.ba-btn{display:inline-flex;align-items:center;gap:.3125rem;padding:.4375rem .75rem;border-radius:.5rem;font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;border:1.5px solid;transition:all .18s}
.ba-btn.view{border-color:var(--border);color:var(--text-2);background:var(--bg)}.ba-btn.view:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.ba-btn.resend{border-color:rgba(6,214,160,.3);color:var(--success);background:var(--success-soft)}.ba-btn.resend:hover{background:rgba(6,214,160,.2)}
.ba-btn.delete{border-color:rgba(239,35,60,.25);color:var(--danger);background:var(--danger-soft)}.ba-btn.delete:hover{background:rgba(239,35,60,.18)}
.ba-btn svg{width:.8125rem;height:.8125rem;stroke:currentColor;fill:none;stroke-width:2}
.no-data{text-align:center;padding:2.5rem 1.25rem;color:var(--text-3)}
.no-data svg{width:2.75rem;height:2.75rem;stroke:var(--border);fill:none;stroke-width:1.5;margin:0 auto .75rem;display:block}
.no-data p{font-size:.875rem;font-weight:600}
/* Modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.55);backdrop-filter:blur(4px);z-index:5000;align-items:center;justify-content:center;padding:1.25rem}
.modal-overlay.open{display:flex}
.modal-box{background:var(--surface);border-radius:var(--radius);padding:1.75rem;max-width:35rem;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 24px 80px rgba(0,0,0,.25)}
.modal-title{font-family:var(--font-display);font-size:1.125rem;font-weight:400;font-style:italic;color:var(--text);margin-bottom:.375rem}
.modal-sub{font-size:.875rem;color:var(--text-3);margin-bottom:1.25rem;line-height:1.55}
.modal-acts{display:flex;gap:.625rem;margin-top:1.25rem;flex-wrap:wrap}
.mbtn{flex:1;padding:.6875rem;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;transition:all .18s;border:none;display:flex;align-items:center;justify-content:center;gap:.4375rem}
.mbtn.outline{background:transparent;border:1.5px solid var(--border);color:var(--text)}.mbtn.outline:hover{background:var(--bg)}
.mbtn.primary{background:var(--accent);color:#fff}.mbtn.primary:hover{background:#3250d4}
.mbtn.danger{background:var(--danger);color:#fff}.mbtn.danger:hover{background:#c92335}
.mbtn svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2}
.modal-option{display:flex;align-items:flex-start;gap:.75rem;padding:.875rem;border:2px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;margin-bottom:.625rem;transition:all .18s}
.modal-option:hover,.modal-option.selected{border-color:var(--accent);background:var(--accent-soft)}
.modal-option-icon{width:2.25rem;height:2.25rem;border-radius:.5rem;background:var(--accent-soft);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.modal-option-icon svg{width:1rem;height:1rem;stroke:var(--accent);fill:none;stroke-width:2}
.modal-option-info .mo-title{font-size:.875rem;font-weight:600;color:var(--text)}
.modal-option-info .mo-desc{font-size:.875rem;color:var(--text-3);margin-top:.1875rem}
/* Recipients modal */
.recip-item{display:flex;align-items:center;gap:.625rem;padding:.5625rem 0;border-bottom:1px solid var(--border)}
.recip-item:last-child{border-bottom:none}
.ri-av{width:1.875rem;height:1.875rem;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-size:.875rem;font-weight:600;color:#fff;flex-shrink:0}
.ri-info{flex:1;min-width:0}
.ri-name{font-size:.875rem;font-weight:600;color:var(--text)}
.ri-email{font-size:.875rem;color:var(--text-3);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ri-date{font-size:.875rem;color:var(--text-3);white-space:nowrap;flex-shrink:0}
.alert{padding:.75rem 1rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;margin-bottom:1.125rem;display:flex;align-items:center;gap:.625rem}
.alert svg{width:1.0625rem;height:1.0625rem;stroke:currentColor;fill:none;stroke-width:2;flex-shrink:0}
.alert.success{background:var(--success-soft);color:var(--success);border:1px solid rgba(6,214,160,.3)}
.alert.error{background:var(--danger-soft);color:var(--danger);border:1px solid rgba(239,35,60,.3)}
/* ── TOAST (comme page abonnements) ── */
.toast-notif{position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;display:flex;align-items:center;gap:.75rem;padding:.875rem 1.125rem;border-radius:var(--radius-sm);background:var(--surface);border:1px solid var(--border);box-shadow:0 8px 32px rgba(0,0,0,.15);font-size:.875rem;font-weight:600;transform:translateY(80px);opacity:0;transition:all .3s ease;max-width:22.5rem;font-family:var(--font-body)}
.toast-notif.show{transform:translateY(0);opacity:1}
.toast-notif.success{border-color:var(--success)}
.toast-notif.success .toast-notif-icon{color:var(--success)}
.toast-notif.error{border-color:var(--danger)}
.toast-notif.error .toast-notif-icon{color:var(--danger)}
.toast-notif-icon svg{width:1.125rem;height:1.125rem;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round;display:block}

/* ── RESPONSIVE MOBILE ── */
@media(max-width:1024px){
    .card-body{padding:1.125rem}
}
@media(max-width:768px){
    /* Broadcast items: stack vertically */
    .broadcast-item{flex-direction:column;gap:.75rem;padding:.875rem}
    .bi-actions{width:100%;display:flex;flex-wrap:wrap;gap:.5rem;margin-top:0}
    .ba-btn{flex:1;justify-content:center;min-width:5rem;padding:.5625rem .625rem}
    .bi-img{width:100%;height:10rem;object-fit:cover;border-radius:var(--radius-sm)}
    .bi-icon{display:none}
    /* Recipient toggle buttons: full width on mobile */
    .recipient-toggle{flex-direction:column;gap:.5rem}
    .rt-btn{width:100%;justify-content:center}
    /* Send button: full width */
    .btn-send{width:100%;justify-content:center}
    /* Card header */
    .card-header{padding:.875rem 1rem}
    .card-body{padding:.875rem}
    /* Modal */
    .modal-box{padding:1.25rem 1rem;border-radius:var(--radius)}
    .modal-acts{flex-direction:column}
    .mbtn{width:100%}
    /* Toast: full width at bottom */
    .toast-notif{left:.75rem;right:.75rem;bottom:1rem;max-width:none}
}
@media(max-width:520px){
    .card{border-radius:var(--radius-sm);margin-bottom:1rem}
    .card-title{font-size:.875rem}
    .card-sub{font-size:.875rem}
    /* Broadcast list: compact */
    .bi-title{font-size:.875rem;white-space:normal;word-break:break-word}
    .bi-msg{font-size:.875rem;word-break:break-word;overflow-wrap:break-word}
    .bi-meta{gap:.5rem;flex-wrap:wrap}
    .bi-badge{font-size:.875rem}
    .ba-btn{font-size:.875rem;padding:.5rem .5rem}
    /* Form */
    .form-group label{font-size:.875rem}
    .form-group input[type=text],.form-group textarea{font-size:.875rem;padding:.5625rem .75rem;width:100%;max-width:100%}
    .form-group textarea{min-height:6.875rem}
    /* File upload */
    .file-upload-zone{padding:1rem}
    .file-upload-zone svg{width:1.375rem;height:1.375rem}
    .file-upload-zone .fuz-label{font-size:.875rem}
    /* User list */
    .user-list{max-height:12.5rem}
    .ui-name{font-size:.875rem;word-break:break-word}
    .ui-email{font-size:.875rem;word-break:break-word}
    /* Modals */
    .modal-title{font-size:.9375rem}
    .modal-sub{font-size:.875rem}
    .modal-option{padding:.6875rem}
    .modal-option-info .mo-title{font-size:.875rem}
    .modal-option-info .mo-desc{font-size:.875rem}
    /* Recipients list in modal */
    .ri-date{display:none}
    .ri-email{font-size:.875rem}
    /* Card: full width, pas de débordement */
    .card{overflow:hidden;max-width:100%}
    .bi-body{max-width:100%;overflow:hidden}
}
</style>
</head>
<body>
<?php adminSidebar($activePage, $navItems ?? [], $adminInitials, $adminAvatar, $adminName, $adminEmail, $adminId, $totalNotifs); ?>
<div class="main">
<?php adminTopbar('Diffusion', 'Administration &rsaquo; Diffusion', $totalNotifs, $adminInitials, $adminAvatar, $adminName); ?>
<div class="content">

<div id="pageAlert" style="display:none;visibility:hidden;height:0;margin:0;padding:0;overflow:hidden"></div>

<!-- ══════════════════════════════════════════ -->
<!-- FORMULAIRE DE DIFFUSION                    -->
<!-- ══════════════════════════════════════════ -->
<div class="card">
    <div class="card-header">
        <div class="card-icon blue">
            <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.64a19.79 19.79 0 01-3.07-8.67A2 2 0 012 .85h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0120 16h2.92z"/></svg>
        </div>
        <div>
            <div class="card-title">Nouveau message de diffusion</div>
            <div class="card-sub">Rédigez et envoyez un message par email à vos utilisateurs</div>
        </div>
    </div>
    <div class="card-body">
        <div class="form-group">
            <label>Titre du message *</label>
            <input type="text" id="msgTitle" placeholder="Ex : Mise à jour importante">
        </div>
        <div class="form-group">
            <label>Contenu du message *</label>
            <textarea id="msgBody" placeholder="Rédigez votre message ici...&#10;&#10;Vous pouvez utiliser du texte simple ou HTML."></textarea>
        </div>
        <div class="form-group">
            <label>Image en pièce jointe <span style="font-weight:400;color:var(--text-3)">(optionnel)</span></label>
            <div class="file-upload-zone" id="dropZone">
                <input type="file" id="msgImage" accept="image/*" onchange="previewImage(this)">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                <div class="fuz-label">Cliquez ou glissez une image ici</div>
                <div class="fuz-sub">PNG, JPG, WebP. Les images lourdes sont allégées automatiquement.</div>
            </div>
            <div id="filePreview">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.375rem">
                    <span style="font-size:.875rem;font-weight:600;color:var(--text-2)" id="fileName"></span>
                    <button type="button" onclick="removeImage()" style="font-size:.875rem;color:var(--danger);background:none;border:none;cursor:pointer;font-weight:600">Supprimer</button>
                </div>
                <img id="imgPreviewEl" src="" alt="">
            </div>
        </div>
        <div class="form-group">
            <label>Destinataires *</label>
            <div class="recipient-toggle">
                <button type="button" class="rt-btn active" id="btnAll" onclick="setMode('all')">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
                    Tous les utilisateurs (<?= count($allUsers) ?>)
                </button>
                <button type="button" class="rt-btn" id="btnSelect" onclick="setMode('select')">
                    <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
                    Sélectionner des utilisateurs
                </button>
            </div>
            <div class="user-select-wrap" id="userSelectWrap">
                <input type="text" class="user-search" placeholder="Rechercher un utilisateur..." oninput="filterUsers(this.value)">
                <div class="user-list" id="userList">
                    <?php foreach ($allUsers as $u): ?>
                    <div class="user-item" data-id="<?= $u['id'] ?>" data-name="<?= htmlspecialchars(mb_strtolower($u['fullname'])) ?>" data-email="<?= htmlspecialchars(strtolower($u['email'])) ?>" onclick="toggleUser(this)">
                        <input type="checkbox" value="<?= $u['id'] ?>">
                        <div class="ui-av"><?= mb_strtoupper(mb_substr($u['fullname']?:$u['email'],0,1)) ?></div>
                        <div class="ui-info">
                            <div class="ui-name"><?= htmlspecialchars($u['fullname']?:'—') ?></div>
                            <div class="ui-email"><?= htmlspecialchars($u['email']) ?></div>
                        </div>
                        <div class="ui-check"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($allUsers)): ?>
                    <div style="text-align:center;padding:1.25rem;color:var(--text-3);font-size:.875rem">Aucun utilisateur disponible</div>
                    <?php endif; ?>
                </div>
                <div class="select-counter" id="selectCounter">0 utilisateur(s) sélectionné(s)</div>
            </div>
        </div>
        <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
            <button type="button" class="btn-send" id="btnSend" onclick="sendBroadcast()">
                <svg viewBox="0 0 24 24"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                Envoyer le message
            </button>
            <span id="sendStatus" style="font-size:.875rem;color:var(--text-3)"></span>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════ -->
<!-- LISTE DES DIFFUSIONS ENVOYEES              -->
<!-- ══════════════════════════════════════════ -->
<div class="card" id="bcHistory">
    <div class="card-header">
        <div class="card-icon green">
            <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        </div>
        <div>
            <div class="card-title">Historique des diffusions</div>
            <div class="card-sub"><?= count($broadcasts) ?> message(s) envoyé(s)</div>
        </div>
    </div>
    <div class="card-body" style="padding:1rem">
        <?php if (empty($broadcasts)): ?>
        <div class="no-data">
            <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            <p>Aucun message de diffusion envoyé pour l'instant</p>
        </div>
        <?php else: ?>
        <div id="broadcastList">
        <?php foreach ($broadcasts as $b): ?>
        <div class="broadcast-item" id="bc-<?= $b['id'] ?>">
            <div class="bi-icon"><svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.64a19.79 19.79 0 01-3.07-8.67A2 2 0 012 .85h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.09 8.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0120 16h2.92z"/></svg></div>
            <div class="bi-body">
                <div class="bi-title"><?= htmlspecialchars($b['title']) ?></div>
                <div class="bi-msg collapsed" id="bimsg-<?= $b['id'] ?>"><?= htmlspecialchars(trim(html_entity_decode(strip_tags((string) $b['message']), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?></div>
                <script type="application/json" id="bijson-<?= $b['id'] ?>"><?= json_encode(['titre' => $b['title'], 'texte' => $b['message'], 'date' => \App\Support\Heure::date('d/m/Y à H:i', \App\Support\Heure::base((string) $b['created_at'])), 'n' => (int) $b['recipient_count'], 'auteur' => (string) $b['author_name'],
                    'image' => $b['image_path'] && file_exists(ph_public_file($b['image_path'])) ? BASE_PATH . '/' . $b['image_path'] : ''], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
                <div class="bi-meta">
                    <span class="bi-badge"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><?= (int)$b['recipient_count'] ?> destinataire(s)</span>
                    <span class="bi-badge"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg><?= \App\Support\Heure::date('d/m/Y H:i', \App\Support\Heure::base((string) $b['created_at'])) ?></span>
                    <?php if ($b['author_name']): ?><span class="bi-badge">Par <?= htmlspecialchars($b['author_name']) ?></span><?php endif; ?>
                </div>
            </div>
            <?php if ($b['image_path'] && file_exists(ph_public_file($b['image_path']))): ?>
            <img class="bi-img" loading="lazy" src="<?= BASE_PATH ?>/<?= htmlspecialchars($b['image_path']) ?>" alt="">
            <?php endif; ?>
            <div class="bi-actions">
                <button type="button" class="ba-btn view" onclick="lireDiffusion(<?= $b['id'] ?>)">
                    <svg viewBox="0 0 24 24"><path d="M4 4h16v16H4z"/><line x1="8" y1="9" x2="16" y2="9"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="12" y2="17"/></svg>
                    Lire
                </button>
                <button type="button" class="ba-btn view" onclick="viewRecipients(<?= $b['id'] ?>, '<?= htmlspecialchars(addslashes($b['title'])) ?>')">
                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    Destinataires
                </button>
                <button class="ba-btn resend" onclick="openResendModal(<?= $b['id'] ?>, '<?= htmlspecialchars(addslashes($b['title'])) ?>')">
                    <svg viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg>
                    Renvoyer
                </button>
                <button class="ba-btn delete" onclick="confirmDelete(<?= $b['id'] ?>, '<?= htmlspecialchars(addslashes($b['title'])) ?>')">
                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                    Supprimer
                </button>
            </div>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal-overlay" id="lireModal" role="dialog" aria-modal="true" aria-labelledby="lireTitre" onclick="if(event.target===this)fermerLecture()">
    <div class="modal-box lire-box">
        <div class="lire-tete"><div class="modal-title" id="lireTitre"></div><button type="button" id="lireFermer" class="lire-x" onclick="fermerLecture()" aria-label="Fermer"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button></div>
        <div class="modal-sub" id="lireInfos"></div>
        <img id="lireImage" alt="Image jointe au message" hidden>
        <div id="lireCorps"></div>
    </div>
</div>
</div><!-- .content -->
</div><!-- .main -->

<!-- ── MODAL RENVOYER ── -->
<div class="modal-overlay" id="resendModal">
    <div class="modal-box">
        <div class="modal-title" id="resendModalTitle">Renvoyer le message</div>
        <div class="modal-sub">Comment souhaitez-vous renvoyer ce message de diffusion ?</div>
        <div class="modal-option selected" id="optSame" onclick="selectResendOption('same')">
            <div class="modal-option-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></div>
            <div class="modal-option-info">
                <div class="mo-title">Memes destinataires</div>
                <div class="mo-desc">Renvoyer aux memes personnes sans creer un nouveau message en base</div>
            </div>
        </div>
        <div class="modal-option" id="optNew" onclick="selectResendOption('new')">
            <div class="modal-option-icon"><svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg></div>
            <div class="modal-option-info">
                <div class="mo-title">Redefinir les destinataires</div>
                <div class="mo-desc">Choisir de nouveaux destinataires &mdash; un nouveau message sera cree</div>
            </div>
        </div>
        <!-- Selection de nouveaux destinataires -->
        <div id="newRecipientsWrap" style="display:none;margin-top:.875rem">
            <div style="font-size:.875rem;font-weight:600;color:var(--text-2);margin-bottom:.5rem">Selectionner les destinataires</div>
            <div class="recipient-toggle" style="margin-bottom:.625rem">
                <button type="button" class="rt-btn active" id="rResendBtnAll" onclick="setResendMode('all')">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    Tous (<?= count($allUsers) ?>)
                </button>
                <button type="button" class="rt-btn" id="rResendBtnSelect" onclick="setResendMode('select')">
                    <svg viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
                    Selectionner
                </button>
            </div>
            <div id="resendUserListWrap" style="display:none">
                <input type="text" class="user-search" placeholder="Rechercher..." oninput="filterResendUsers(this.value)" style="margin-bottom:.5rem">
                <div class="user-list" id="resendUserList">
                    <?php foreach ($allUsers as $u): ?>
                    <div class="user-item" data-id="<?= $u['id'] ?>" data-name="<?= htmlspecialchars(mb_strtolower($u['fullname'])) ?>" data-email="<?= htmlspecialchars(strtolower($u['email'])) ?>" onclick="toggleResendUser(this)">
                        <div class="ui-av"><?= mb_strtoupper(mb_substr($u['fullname']?:$u['email'],0,1)) ?></div>
                        <div class="ui-info"><div class="ui-name"><?= htmlspecialchars($u['fullname']?:'—') ?></div><div class="ui-email"><?= htmlspecialchars($u['email']) ?></div></div>
                        <div class="ui-check"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="select-counter" id="resendCounter">0 sélectionné(s)</div>
            </div>
        </div>
        <div class="modal-acts">
            <button class="mbtn outline" onclick="closeModal('resendModal')">Annuler</button>
            <button class="mbtn primary" onclick="doResend()">
                <svg viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 102.13-9.36L1 10"/></svg>
                Renvoyer
            </button>
        </div>
    </div>
</div>

<!-- ── MODAL DESTINATAIRES ── -->
<div class="modal-overlay" id="recipientsModal">
    <div class="modal-box">
        <div class="modal-title" id="recipientsModalTitle">Destinataires</div>
        <div class="modal-sub" id="recipientsModalSub"></div>
        <div id="recipientsList" style="max-height:20rem;overflow-y:auto;border:1px solid var(--border);border-radius:var(--radius-sm);padding:0 .875rem">
            <div style="text-align:center;padding:1.25rem;color:var(--text-3)">Chargement...</div>
        </div>
        <div class="modal-acts">
            <button class="mbtn outline" onclick="closeModal('recipientsModal')">Fermer</button>
        </div>
    </div>
</div>

<!-- ── MODAL SUPPRESSION ── -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal-box">
        <div style="text-align:center;margin-bottom:1.125rem">
            <div style="width:3.25rem;height:3.25rem;border-radius:.875rem;background:var(--danger-soft);display:flex;align-items:center;justify-content:center;margin:0 auto .875rem">
                <svg viewBox="0 0 24 24" style="width:1.5rem;height:1.5rem;stroke:var(--danger);fill:none;stroke-width:2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            </div>
            <div class="modal-title" id="deleteModalTitle">Supprimer ce message ?</div>
            <div class="modal-sub">Cette action est irreversible. Le message et la liste de ses destinataires seront definitivement supprimes.</div>
        </div>
        <div class="modal-acts">
            <button class="mbtn outline" onclick="closeModal('deleteModal')">Annuler</button>
            <button class="mbtn danger" onclick="doDelete()">
                <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg>
                Supprimer
            </button>
        </div>
    </div>
</div>

<?php adminFooterScripts(); ?>
<script>
// ── État global ────────────────────────────────────────────────
let recipientMode = 'all';   // 'all' | 'select'

// ── Lire un message envoyé, en entier (D-095) ─────────────────
function lireDiffusion(id) {
    const j = document.getElementById('bijson-' + id);
    if (!j) return;
    const d = JSON.parse(j.textContent), m = document.getElementById('lireModal'), corps = document.getElementById('lireCorps');
    document.getElementById('lireTitre').textContent = d.titre;
    document.getElementById('lireInfos').textContent = 'Envoyé le ' + d.date + ' à ' + d.n + ' personne' + (d.n > 1 ? 's' : '') + (d.auteur ? ', par ' + d.auteur : '');
    const img = document.getElementById('lireImage');
    img.hidden = !d.image; if (d.image) { img.src = d.image; } else { img.removeAttribute('src'); }
    corps.textContent = '';
    if (/<[a-z][^>]*>/i.test(d.texte)) {
        // message écrit en HTML : montré comme dans le courriel, dans un cadre où aucun script ne peut s'exécuter
        const f = document.createElement('iframe');
        f.setAttribute('sandbox', 'allow-same-origin'); f.title = 'Message envoyé';
        f.addEventListener('load', () => { try { f.style.height = f.contentDocument.documentElement.scrollHeight + 4 + 'px'; } catch (e) {} });
        f.srcdoc = '<meta charset="utf-8"><style>body{margin:0;padding:.875rem;font:.9375rem/1.6 Inter,system-ui,sans-serif;color:#1f2430;background:#fff;overflow-wrap:anywhere}img{max-width:100%}</style>' + (/<(p|br|div|table|li|h\d)\b/i.test(d.texte) ? d.texte : d.texte.replace(/\n/g, '<br>'));
        corps.appendChild(f);
    } else { corps.textContent = d.texte; }
    m.classList.add('open');
    document.getElementById('lireFermer').focus();
}
function fermerLecture() { document.getElementById('lireModal').classList.remove('open'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') fermerLecture(); });
let resendMode    = 'all';
let currentResendId  = null;
let currentDeleteId  = null;
let resendOption  = 'same';  // 'same' | 'new'

// ── Mode destinataires (formulaire principal) ──────────────────
function setMode(mode) {
    recipientMode = mode;
    document.getElementById('btnAll').classList.toggle('active', mode==='all');
    document.getElementById('btnSelect').classList.toggle('active', mode==='select');
    document.getElementById('userSelectWrap').classList.toggle('show', mode==='select');
}

function toggleUser(el) {
    el.classList.toggle('selected');
    const cb = el.querySelector('input');
    if (cb) cb.checked = el.classList.contains('selected');
    updateCounter();
}

function updateCounter() {
    const n = document.querySelectorAll('#userList .user-item.selected').length;
    document.getElementById('selectCounter').textContent = n + ' utilisateur(s) sélectionné(s)';
}

function filterUsers(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#userList .user-item').forEach(el => {
        const match = el.dataset.name.includes(q) || el.dataset.email.includes(q);
        el.style.display = match ? '' : 'none';
    });
}

// ── Aperçu image ──────────────────────────────────────────────
function previewImage(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    document.getElementById('fileName').textContent = file.name;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('imgPreviewEl').src = e.target.result;
        document.getElementById('filePreview').style.display = 'block';
    };
    reader.readAsDataURL(file);
}

function removeImage() {
    document.getElementById('msgImage').value = '';
    document.getElementById('filePreview').style.display = 'none';
    document.getElementById('imgPreviewEl').src = '';
}

// ── Envoi ─────────────────────────────────────────────────────
async function sendBroadcast() {
    const title = document.getElementById('msgTitle').value.trim();
    const body  = document.getElementById('msgBody').value.trim();
    if (!title || !body) { showAlert('Veuillez remplir le titre et le message.','error'); return; }

    let userIds = [];
    if (recipientMode === 'all') {
        userIds = <?= json_encode(array_column($allUsers,'id')) ?>;
    } else {
        document.querySelectorAll('#userList .user-item.selected').forEach(el => userIds.push(parseInt(el.dataset.id)));
        if (userIds.length === 0) { showAlert('Veuillez selectionner au moins un destinataire.','error'); return; }
    }

    const btn = document.getElementById('btnSend');
    btn.disabled = true;
    document.getElementById('sendStatus').textContent = 'Envoi en cours...';

    const fd = new FormData();
    fd.append('title', title);
    fd.append('message', body);
    fd.append('user_ids', JSON.stringify(userIds));
    const imgFile = document.getElementById('msgImage').files[0];
    if (imgFile) fd.append('image', imgFile);

    try {
        const r = await fetch(BASE_PATH+'/api/admin/diffusion/send', {method:'POST', body:fd});
        const d = await r.json();
        if (d.success) {
            showAlert(d.message || 'Message envoye avec succes.','success');
            document.getElementById('msgTitle').value = '';
            document.getElementById('msgBody').value = '';
            removeImage();
            phLiveSwap(['#bcHistory']);
        } else {
            showAlert(d.message || 'Erreur lors de l\'envoi.','error');
        }
    } catch(e) { showAlert('Erreur reseau.','error'); }

    btn.disabled = false;
    document.getElementById('sendStatus').textContent = '';
}

// ── Voir les destinataires ────────────────────────────────────
async function viewRecipients(id, title) {
    document.getElementById('recipientsModalTitle').textContent = 'Destinataires : ' + title;
    document.getElementById('recipientsList').innerHTML = '<div style="text-align:center;padding:1.25rem;color:var(--text-3)">Chargement...</div>';
    document.getElementById('recipientsModal').classList.add('open');
    try {
        const r = await fetch(BASE_PATH+'/api/admin/diffusion/recipients?id='+id);
        const d = await r.json();
        const list = document.getElementById('recipientsList');
        if (!d.recipients || d.recipients.length===0) {
            list.innerHTML = '<div style="text-align:center;padding:1.25rem;color:var(--text-3);font-size:.875rem">Aucun destinataire enregistre</div>';
            document.getElementById('recipientsModalSub').textContent = '0 destinataire';
            return;
        }
        document.getElementById('recipientsModalSub').textContent = d.recipients.length + ' destinataire(s)';
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));   // noms saisis par les utilisateurs
        list.innerHTML = d.recipients.map(r2 => `
            <div class="recip-item">
                <div class="ri-av">${esc(r2.initial)}</div>
                <div class="ri-info"><div class="ri-name">${esc(r2.fullname||'—')}</div><div class="ri-email">${esc(r2.email)}</div></div>
                <div class="ri-date">${esc(r2.sent_at)}</div>
            </div>
        `).join('');
    } catch(e) { document.getElementById('recipientsList').innerHTML = '<div style="padding:1.25rem;color:var(--danger)">Erreur de chargement</div>'; }
}

// ── Renvoyer ─────────────────────────────────────────────────
function openResendModal(id, title) {
    currentResendId = id;
    document.getElementById('resendModalTitle').textContent = 'Renvoyer : ' + title;
    selectResendOption('same');
    setResendMode('all');
    document.querySelectorAll('#resendUserList .user-item').forEach(el=>el.classList.remove('selected'));
    document.getElementById('resendModal').classList.add('open');
}

function selectResendOption(opt) {
    resendOption = opt;
    document.getElementById('optSame').classList.toggle('selected', opt==='same');
    document.getElementById('optNew').classList.toggle('selected', opt==='new');
    document.getElementById('newRecipientsWrap').style.display = opt==='new' ? 'block' : 'none';
}

function setResendMode(mode) {
    resendMode = mode;
    document.getElementById('rResendBtnAll').classList.toggle('active', mode==='all');
    document.getElementById('rResendBtnSelect').classList.toggle('active', mode==='select');
    document.getElementById('resendUserListWrap').style.display = mode==='select' ? 'block' : 'none';
}

function toggleResendUser(el) {
    el.classList.toggle('selected');
    const n = document.querySelectorAll('#resendUserList .user-item.selected').length;
    document.getElementById('resendCounter').textContent = n + ' sélectionné(s)';
}

function filterResendUsers(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#resendUserList .user-item').forEach(el => {
        el.style.display = (el.dataset.name.includes(q)||el.dataset.email.includes(q)) ? '' : 'none';
    });
}

async function doResend() {
    let userIds = null;
    if (resendOption === 'new') {
        if (resendMode === 'all') {
            userIds = <?= json_encode(array_column($allUsers,'id')) ?>;
        } else {
            userIds = [];
            document.querySelectorAll('#resendUserList .user-item.selected').forEach(el=>userIds.push(parseInt(el.dataset.id)));
            if (userIds.length===0) { showAlert('Selectionnez au moins un destinataire.','error'); return; }
        }
    }
    const fd = new FormData();
    fd.append('broadcast_id', currentResendId);
    fd.append('option', resendOption);
    if (userIds !== null) fd.append('user_ids', JSON.stringify(userIds));

    closeModal('resendModal');
    document.getElementById('sendStatus').textContent = 'Renvoi en cours...';
    try {
        const r = await fetch(BASE_PATH+'/api/admin/diffusion/resend', {method:'POST',body:fd});
        const d = await r.json();
        showAlert(d.message || (d.success?'Renvoye avec succes.':'Erreur.'),'success');
        phLiveSwap(['#bcHistory']);
    } catch(e) { showAlert('Erreur reseau.','error'); }
    document.getElementById('sendStatus').textContent = '';
}

// ── Supprimer ─────────────────────────────────────────────────
function confirmDelete(id, title) {
    currentDeleteId = id;
    document.getElementById('deleteModalTitle').textContent = 'Supprimer "' + title + '" ?';
    document.getElementById('deleteModal').classList.add('open');
}

async function doDelete() {
    closeModal('deleteModal');
    const el = document.getElementById('bc-'+currentDeleteId), remettre = phOter(el);
    try {
        const fd = new FormData(); fd.append('broadcast_id', currentDeleteId);
        const r = await fetch(BASE_PATH+'/api/admin/diffusion/delete', {method:'POST',body:fd});
        const d = await r.json();
        if (d.success) {
            if (el) el.remove();
            showAlert('Message supprimé.','success');
        } else { remettre(); showAlert(d.message||'Erreur.','error'); }
    } catch(e) { remettre(); showAlert('Erreur réseau.','error'); }
}

// ── Utilitaires ───────────────────────────────────────────────
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
function showAlert(msg, type) {
    const t = document.getElementById('diffusion-toast');
    const icon = document.getElementById('diffusion-toast-icon');
    document.getElementById('diffusion-toast-msg').textContent = msg;
    t.className = 'toast-notif ' + type;
    icon.innerHTML = type === 'success'
        ? '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>'
        : '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
    t.classList.add('show');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.remove('show'), 4500);
}

// Fermer les modals en cliquant en dehors
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', function(e){ if(e.target===this) this.classList.remove('open'); });
});
</script>

<!-- Toast notification (bas-droite, comme page abonnements) -->
<div class="toast-notif" id="diffusion-toast">
    <div class="toast-notif-icon" id="diffusion-toast-icon"></div>
    <span id="diffusion-toast-msg"></span>
</div>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-diffusion.css?v=<?= (int) @filemtime(public_path('css/ph-diffusion.css')) ?>">
<script src="<?= BASE_PATH ?>/js/ph-diffusion.js?v=<?= (int) @filemtime(public_path('js/ph-diffusion.js')) ?>" defer></script>
</body>
</html>
