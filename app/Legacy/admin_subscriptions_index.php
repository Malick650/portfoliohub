<?php

// pages/admin/subscriptions/index.php

$pageTitle  = 'Abonnements';
$activePage = 'subscriptions';
require_once app_path('Legacy/admin_layout.php');

// ── Vérification accès ──────────────────────────────────────
requireAdminPerm('subscriptions');

try {
    $pdo = getDB();

    $stmt = $pdo->query("SELECT * FROM abonnements ORDER BY prix ASC");
    $abonnements = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $error = $e->getMessage();
    $abonnements = [];
}

// Comptes dont l'offre est en cours, par offre (hors administrateurs et visiteurs sans compte)
$comptes = [];
if (isset($pdo)) {
    $base = "SELECT plan, COUNT(*) AS nb FROM users WHERE role = 1 AND (plan_end_date IS NULL OR plan_end_date >= ?)";
    foreach ([$base . " AND COALESCE(is_guest,0) = 0 GROUP BY plan", $base . " GROUP BY plan"] as $sql) {
        try {
            $q = $pdo->prepare($sql);
            $q->execute([date('Y-m-d H:i:s')]);
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) { $comptes[(int) $r['plan']] = (int) $r['nb']; }
            break;
        } catch (Exception $e) {}
    }
}
// Seules les offres qui existent comptent dans le total
$totalComptes = array_sum(array_map(fn ($a) => $comptes[(int) $a['id']] ?? 0, $abonnements));

// Devise unique : on prend la devise du premier abonnement existant, sinon XOF
$deviseGlobale = 'XOF';
if (!empty($abonnements)) {
    $deviseGlobale = $abonnements[0]['devise'];
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>Abonnements — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
        /* ── MODAL ── */
        .modal-overlay {
            position: fixed; inset: 0; background: rgba(15,20,40,.55);
            backdrop-filter: blur(4px); z-index: 200;
            display: none; align-items: center; justify-content: center; padding: 1.25rem;
        }
        .modal-overlay.open { display: flex; }

        .modal {
            background: var(--surface); border-radius: var(--radius);
            width: 100%; max-width: 33.75rem;
            box-shadow: 0 24px 64px rgba(15,20,40,.25);
            animation: slideUp .22s ease;
            max-height: 90vh; overflow-y: auto;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            padding: 1.375rem 1.625rem 1.125rem; border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between;
        }
        .modal-title {
            font-family: var(--font-display); font-size: 1rem; font-weight: 600; color: var(--text);
            display: flex; align-items: center; gap: .5625rem;
        }
        .modal-title svg { width: 1.125rem; height: 1.125rem; stroke: var(--accent); fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .modal-close {
            width: 2.125rem; height: 2.125rem; border-radius: .5rem; background: var(--bg); border: 1px solid var(--border);
            cursor: pointer; display: flex; align-items: center; justify-content: center; color: var(--text-3);
            transition: all .18s;
        }
        .modal-close:hover { background: var(--danger-soft); border-color: var(--danger); color: var(--danger); }
        .modal-close svg { width: 1rem; height: 1rem; stroke: currentColor; fill: none; stroke-width: 2.5; stroke-linecap: round; }

        .modal-body { padding: 1.375rem 1.625rem; }

        /* Séparateur section dans le modal */
        .form-section-sep {
            border: none; border-top: 1.5px dashed var(--border);
            margin: .375rem 0 1.125rem;
        }
        .form-section-title {
            font-size: .875rem; font-weight: 600; letter-spacing:0;
            text-transform:none; color: var(--text-3);
            margin-bottom: .875rem; display: flex; align-items: center; gap: .4375rem;
        }
        .form-section-title svg { width: .8125rem; height: .8125rem; stroke: var(--warning); fill: none; stroke-width: 2.5; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-group { margin-bottom: 1.125rem; }
        .form-group.full { grid-column: 1 / -1; }
        .form-label {
            display: block; font-size: .875rem; font-weight: 600;
            color: var(--text-2); text-transform:none; letter-spacing:0; margin-bottom: .4375rem;
        }
        .form-label span { color: var(--danger); margin-left: .125rem; }
        .form-control {
            width: 100%; padding: .625rem .875rem;
            border: 1.5px solid var(--border); border-radius: var(--radius-sm);
            font-family: var(--font-body); font-size: .875rem; color: var(--text);
            background: var(--bg); transition: all .18s; outline: none;
        }
        .form-control:focus { border-color: var(--accent); background: var(--surface); box-shadow: 0 0 0 3px rgba(23,61,255,.12); }
        .form-control.warning-focus:focus { border-color: var(--warning); box-shadow: 0 0 0 3px rgba(248,150,30,.12); }
        textarea.form-control { resize: vertical; min-height: 5rem; }
        .form-hint { font-size: .875rem; color: var(--text-3); margin-top: .3125rem; }

        /* Alerte devise unique dans le modal */
        .devise-lock-info {
            display: flex; align-items: flex-start; gap: .5625rem;
            background: var(--warning-soft); border: 1px solid rgba(248,150,30,.3);
            border-radius: var(--radius-sm); padding: .625rem .8125rem;
            margin-bottom: 1.125rem; font-size: .875rem; color: var(--text-2); line-height: 1.5;
        }
        .devise-lock-info svg { width: .9375rem; height: .9375rem; stroke: var(--warning); fill: none; stroke-width: 2; flex-shrink: 0; margin-top: 1px; }
        .devise-lock-info strong { color: var(--warning); }

        .modal-footer {
            padding: 1rem 1.625rem; border-top: 1px solid var(--border);
            display: flex; align-items: center; justify-content: flex-end; gap: .625rem;
        }
        .btn-cancel {
            padding: .625rem 1.25rem; border-radius: var(--radius-sm); border: 1.5px solid var(--border);
            background: var(--bg); color: var(--text-2); font-family: var(--font-body);
            font-size: .875rem; font-weight: 600; cursor: pointer; transition: all .18s;
        }
        .btn-cancel:hover { border-color: var(--accent); color:var(--accent-texte, var(--accent)); }
        .btn-save {
            padding: .625rem 1.5rem; border-radius: var(--radius-sm); border: none;
            background: #1230d6; color: #fff;
            font-family: var(--font-body); font-size: .875rem; font-weight: 600;
            cursor: pointer; transition: all .2s; box-shadow:0 1px 2px rgba(16,24,40,.08);
            display: flex; align-items: center; gap: .4375rem;
        }
        .btn-save:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .btn-save:disabled { opacity: .6; cursor: not-allowed; transform: none; }
        .btn-save svg { width: .9375rem; height: .9375rem; stroke: currentColor; fill: none; stroke-width: 2.5; stroke-linecap: round; }

        /* ── CONFIRM MODAL ── */
        .confirm-modal {
            background: var(--surface); border-radius: var(--radius);
            width: 100%; max-width: 25rem;
            box-shadow: 0 24px 64px rgba(15,20,40,.25);
            animation: slideUp .22s ease;
        }
        .confirm-modal-header { padding: 1.375rem 1.5rem 1rem; }
        .confirm-icon {
            width: 3.125rem; height: 3.125rem; border-radius: .875rem;
            background: var(--danger-soft); display: flex; align-items: center; justify-content: center; margin-bottom: .875rem;
        }
        .confirm-icon svg { width: 1.5rem; height: 1.5rem; stroke: var(--danger); fill: none; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .confirm-title { font-family: var(--font-display); font-size: 1.0625rem; font-weight: 600; color: var(--text); margin-bottom: .4375rem; }
        .confirm-text { font-size: .875rem; color: var(--text-2); line-height: 1.6; }
        .confirm-footer {
            padding: 0 1.5rem 1.375rem;
            display: flex; gap: .625rem;
        }
        .btn-confirm-delete {
            flex: 1; padding: .6875rem; border-radius: var(--radius-sm); border: none;
            background: var(--danger); color: #fff; font-family: var(--font-body);
            font-size: .875rem; font-weight: 600; cursor: pointer; transition: all .18s;
        }
        .btn-confirm-delete:hover { background: #c81029; }
        .btn-confirm-cancel {
            flex: 1; padding: .6875rem; border-radius: var(--radius-sm); border: 1.5px solid var(--border);
            background: var(--bg); color: var(--text-2); font-family: var(--font-body);
            font-size: .875rem; font-weight: 600; cursor: pointer; transition: all .18s;
        }
        .btn-confirm-cancel:hover { border-color: var(--text-2); color: var(--text); }

        /* ── TOAST ── */
        .toast {
            position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 10050;
            display: flex; align-items: center; gap: .75rem;
            padding: .875rem 1.125rem; border-radius: var(--radius-sm);
            background: var(--surface); border: 1px solid var(--border);
            box-shadow: var(--shadow-md); font-size: .875rem; font-weight: 600;
            transform: translateY(80px); opacity: 0; transition: all .3s ease;
            max-width: 21.25rem;
        }
        .toast.show { transform: translateY(0); opacity: 1; }
        .toast.success { border-color: var(--success); }
        .toast.success .toast-icon { color: var(--success); }
        .toast.error { border-color: var(--danger); }
        .toast.error .toast-icon { color: var(--danger); }
        .toast-icon svg { width: 1.125rem; height: 1.125rem; stroke: currentColor; fill: none; stroke-width: 2.5; stroke-linecap: round; }

        /* ── RESPONSIVE ── */
        @media (max-width: 640px) {
            .datetime-chip { display: none; }
            .form-row { grid-template-columns: 1fr; }
            .ppb-form { width: 100%; }
            .ppb-input { width: 100%; }
        }

        /* ── Mobile toggle ── */
        .mobile-toggle { display:none; align-items:center; justify-content:center; width:2.375rem; height:2.375rem; border-radius:.625rem; background:var(--surface); border:1px solid var(--border); color:var(--text); cursor:pointer; flex-shrink:0; }
        .mobile-toggle svg { width:1.25rem; height:1.25rem; stroke:currentColor; fill:none; stroke-width:2; }
        /* ── Sidebar overlay ── */
        .sidebar-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:99; }
        .sidebar-overlay.show { display:block; }
        /* ── Logout modal ── */
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(10,14,36,.65); backdrop-filter:blur(5px); z-index:9999; align-items:center; justify-content:center; }
        .modal-overlay.open { display:flex; animation:fadeInM .2s ease; }
        @keyframes fadeInM { from{opacity:0} to{opacity:1} }
        .modal-box { background:var(--surface); border-radius:1.125rem; padding:2.25rem 2rem; max-width:25rem; width:calc(100% - 2rem); text-align:center; box-shadow:0 24px 80px rgba(0,0,0,.35); animation:popUpM .25s ease; }
        @keyframes popUpM { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
        .modal-icon { width:3.75rem; height:3.75rem; border-radius:1.125rem; background:rgba(220,38,38,.1); display:flex; align-items:center; justify-content:center; margin:0 auto 1.125rem; }
        .modal-icon svg { width:1.625rem; height:1.625rem; stroke:#ef4444; fill:none; stroke-width:2; }
        .modal-title { font-family:var(--font-display); font-size:1.35rem; font-weight:600; color:var(--text); margin-bottom:.5rem; }
        .modal-sub { font-size:.88rem; color:var(--text-3,#8892b3); line-height:1.65; margin-bottom:1.5rem; }
        .modal-actions { display:flex; gap:.625rem; }
        .modal-actions .btn-sm-m { flex:1; justify-content:center; padding:.6875rem 1rem; border-radius:.625rem; font-weight:600; font-size:.875rem; cursor:pointer; border:none; text-decoration:none; display:inline-flex; align-items:center; transition:all .18s; }
        .modal-actions .btn-sm-m.outline { background:transparent; border:1.5px solid var(--border); color:var(--text); }
        .modal-actions .btn-sm-m.outline:hover { background:rgba(255,255,255,.05); }
        .modal-actions .btn-sm-m.danger { background:#ef4444; color:#fff; }
        .modal-actions .btn-sm-m.danger:hover { background:#dc2626; }
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-260px); transition: transform .25s ease; z-index: 200; position: fixed; }
            .sidebar.open { transform: translateX(0); }
            .main { margin-left: 0 !important; }
            .mobile-toggle { display: flex; }
            .content { padding: 1.125rem 1rem; }
            .topbar { padding: 0 1rem; }
        }
        @media (max-width: 768px) {
            .topbar { padding: 0 .75rem; height: 3.5rem; }
            .datetime-chip { display: none; }
            .status-indicator { display: none; }
            .content { padding: .875rem .75rem; }
        }
        @media (max-width: 480px) {
            .modal-box { padding: 1.75rem 1.25rem; }
        }
    
/* Override old sidebar styles - layout now handled by _layout.php */
.main { margin-left: var(--sidebar-w) !important; width: calc(100% - var(--sidebar-w)) !important; }
@media(max-width:1024px){ .main { margin-left:0 !important; width:100% !important; } }
@media(max-width:768px){
    .content { padding: 1rem !important; }
    .stats-row { grid-template-columns: repeat(2,1fr) !important; }
    .cards-grid { grid-template-columns: 1fr !important; }
    .banner-row { flex-direction: column; align-items:flex-start; }
}
@media(max-width:520px){
    .content { padding: .75rem !important; }
    .stats-row { grid-template-columns: 1fr 1fr !important; }
    .form-row-2 { grid-template-columns: 1fr !important; }
}
/* ── Abonnements : grille de comparaison + tarifs ── */
.am-head{display:flex;align-items:flex-end;justify-content:space-between;gap:.75rem;flex-wrap:wrap;margin-bottom:1.125rem}
html body .am-head h1{font-size:1.5rem;font-weight:600;letter-spacing:-.02em;color:var(--text)}
.am-head p{font-size:.88rem;color:var(--text-3);margin-top:.25rem}
.am-new{display:inline-flex;align-items:center;gap:.5rem;min-height:2.5rem;padding:0 1.125rem;border-radius:.625rem;background:#173dff;color:#fff;font-size:.88rem;font-weight:600}
.am-new:hover{background:#1230d6}.am-new svg{width:.9375rem;height:.9375rem;fill:none;stroke:currentColor;stroke-width:2.5}
.am-cmp{margin-bottom:1.375rem}
.am-offres{display:grid;grid-template-columns:repeat(auto-fit,minmax(13.75rem,1fr));gap:1rem;margin-bottom:1rem}
.am-offre{display:flex;flex-direction:column;min-width:0;padding:1.25rem;background:var(--surface);border:1px solid var(--border-card);border-radius:1rem}
.am-offre .am-part{margin-top:auto;padding-top:.875rem}
.am-vide,.am-tableau,.am-tarifs{background:var(--surface);border:1px solid var(--border-card);border-radius:1rem;margin-bottom:1.375rem}
.am-vide{padding:2.5rem 1.25rem;text-align:center;color:var(--text-3)}
.am-scroll{overflow-x:auto}
html body table.am{width:100%;min-width:calc(14.375rem + var(--n) * 11.875rem);border-collapse:collapse;table-layout:fixed}
html body table.am th,html body table.am td{text-align:left;white-space:normal!important;background:transparent!important;padding:.6875rem 1.125rem!important;border-bottom:1px solid var(--border-card);border-left:1px solid var(--border-card);vertical-align:middle}
html body table.am tr>*:first-child{border-left:0}
html body table.am thead th{vertical-align:middle;padding:.875rem 1.125rem!important;font-weight:600;color:var(--text)!important;overflow-wrap:anywhere}
html body table.am th.am-lbl{width:14.375rem;font-weight:500!important;color:var(--text-2)!important}
html body table.am td{font-weight:600;color:var(--text)}
html body table.am tbody tr:last-child>*{border-bottom:0}
html body table.am tbody tr:not(.am-groupe):hover>*{background:rgba(23,61,255,.04)!important}
html body table.am .am-groupe th{background:var(--bg)!important;font-size:.875rem!important;color:var(--text-3)!important;padding:.5rem 1.125rem!important;border-left:0}
.am-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
.am-nom{font-size:.95rem;font-weight:600;color:var(--text-2);overflow-wrap:anywhere}
.am-prix{font-size:1.9rem;font-weight:600;letter-spacing:-.03em;line-height:1.2;margin-top:.125rem}
.am-prix small{font-size:.875rem;font-weight:600;color:var(--text-3)}
.am-desc{font-size:.875rem;font-weight:400;color:var(--text-3);line-height:1.45;margin-top:.25rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.am-part{font-size:.875rem;font-weight:400;color:var(--text-2);margin-top:.875rem}.am-part b{font-size:.95rem;color:var(--text)}
.am-jauge{height:.375rem;border-radius:.375rem;background:rgba(23,61,255,.12);overflow:hidden;margin-top:.375rem}.am-jauge i{display:block;height:100%;background:#173dff}
.am-actions{display:flex;gap:.5rem;margin-top:.875rem}
html body .am-actions .action-btn{width:auto;height:2.25rem;min-width:2.25rem;padding:0 .875rem;border:1px solid var(--border-card);border-radius:.5rem;background:var(--surface);color:var(--text);font-size:.875rem;font-weight:600}
html body .am-actions .action-btn.edit{flex:1}
html body .am-actions .action-btn.edit:hover{border-color:#173dff;color:var(--accent-texte, #173dff)}
html body .am-actions .action-btn.delete{padding:0;width:2.25rem;color:var(--text-3)}
html body .am-actions .action-btn.delete:hover{border-color:#dc2626;color:#dc2626;background:rgba(220,38,38,.07)}
html body .am-actions .action-btn svg{width:.9375rem;height:.9375rem;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.am-oui{display:inline-flex;align-items:center;gap:.375rem;color:var(--accent-texte, #173dff)}.am-oui svg{width:.9375rem;height:.9375rem;fill:none;stroke:currentColor;stroke-width:2.6}
.am-non{color:var(--text-3);font-weight:400}
.am-tabs{display:none;gap:.375rem;padding:.625rem;overflow-x:auto;border-bottom:1px solid var(--border-card)}
.am-tabs button{flex:1 0 auto;padding:.5625rem .875rem;border-radius:.5625rem;font-size:.875rem;font-weight:600;color:var(--text-2)}
.am-conseil{display:grid;grid-template-columns:repeat(auto-fit,minmax(9.375rem,1fr));gap:1rem;margin:0;padding:1rem 1.25rem 1.125rem}
.am-conseil dt{font-size:.875rem;color:var(--text-3)}
.am-conseil dd{margin:.125rem 0 0;font-size:1.15rem;font-weight:600;color:var(--text);font-variant-numeric:tabular-nums}
.am-tarifs header{padding:1.125rem 1.25rem .875rem;border-bottom:1px solid var(--border-card)}
.am-tarifs h2{font-size:1.05rem;font-weight:600;color:var(--text)}
.am-tarifs header p,.am-note{font-size:.875rem;color:var(--text-3);margin-top:.25rem}
.am-tarif{display:grid;grid-template-columns:minmax(10rem,1fr) 11.25rem auto minmax(13.75rem,auto);align-items:center;gap:.75rem 1rem;padding:.875rem 1.25rem;border-bottom:1px solid var(--border-card)}
.am-tarif-nom{font-weight:600;font-size:.9rem;color:var(--text)}
.am-saisie{position:relative}.am-saisie span{position:absolute;right:.6875rem;top:50%;transform:translateY(-50%);font-size:.875rem;font-weight:600;color:var(--text-3);pointer-events:none}
.am-saisie input{width:100%;height:2.5rem;padding:0 3rem 0 .75rem;border:1px solid var(--border-card);border-radius:.5rem;background:var(--bg);color:var(--text);font:inherit;font-weight:600}
.am-saisie input:focus{outline:2px solid #173dff;outline-offset:1px}
.am-appliquer{display:inline-flex;align-items:center;justify-content:center;gap:.4375rem;height:2.5rem;padding:0 1rem;border-radius:.5rem;border:1px solid #173dff;color:var(--accent-texte, #173dff);font-size:.875rem;font-weight:600}
.am-appliquer:hover{background:#173dff;color:#fff}.am-appliquer:disabled{opacity:.6;cursor:wait}
.am-inter{display:flex;align-items:center;gap:.625rem;justify-self:end;font-size:.875rem;font-weight:500;color:var(--text);cursor:pointer}
.am-inter input{position:absolute;opacity:0;width:1px;height:1px}
.am-inter i{width:2.5rem;height:1.375rem;flex:0 0 auto;border-radius:1.375rem;background:#c3c8d4;position:relative;transition:background .15s}
.am-inter i::after{content:'';position:absolute;top:.1875rem;left:.1875rem;width:1rem;height:1rem;border-radius:50%;background:#fff;transition:transform .15s}
.am-inter input:checked+i{background:#173dff}.am-inter input:checked+i::after{transform:translateX(18px)}
.am-inter input:focus-visible+i{outline:2px solid #173dff;outline-offset:2px}
.am-note{padding:.75rem 1.25rem 1rem;margin:0}
@media(max-width:1100px){.am-tarif{grid-template-columns:1fr 1fr}.am-inter{justify-self:start;grid-column:1/-1}}
@media(max-width:760px){
  .am-tabs{display:flex}
  html body table.am{min-width:0;table-layout:auto}
  html body table.am .am-col{display:none;width:54%}
  html body table.am th.am-lbl{width:46%}
  html body table.am th,html body table.am td{padding:.6875rem .75rem!important}
  .am-offres{grid-template-columns:1fr}
}
@media(max-width:480px){.am-tarif{grid-template-columns:1fr}.am-new{width:100%;justify-content:center}}
/* Offres enregistrées : barre fixée sous la barre du haut pendant le défilement */
.am-fixe{position:fixed;z-index:90;display:flex;overflow-x:auto;scrollbar-width:none;background:var(--surface);border:1px solid var(--border-card);border-top:0;border-radius:0 0 .875rem .875rem;box-shadow:0 8px 18px -10px rgba(16,24,40,.25)}
.am-fixe[hidden]{display:none}.am-fixe::-webkit-scrollbar{display:none}
.am-fx{flex:0 0 auto;box-sizing:border-box;min-width:0;display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:.625rem 1.125rem;border-left:1px solid var(--border-card)}
.am-fx:first-child{border-left:0;font-size:.875rem;font-weight:600;color:var(--text-2)}
.am-fx-t{display:flex;flex-direction:column;min-width:0;padding:0;border:0;background:none;text-align:left;font:inherit;color:var(--text)}
.am-fx-t b,.am-fx-t span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.am-fx-t b{font-size:.875rem;font-weight:600}.am-fx-t span{font-size:.875rem;color:var(--text-3)}
.am-fx-m{flex:0 0 auto;height:2rem;padding:0 .75rem;border:1px solid var(--border-card);border-radius:.5rem;background:var(--surface);color:var(--text);font:inherit;font-size:.875rem;font-weight:600;cursor:pointer}
.am-fx-m:hover{border-color:#173dff;color:var(--accent-texte, #173dff)}
@media(max-width:760px){
  .am-fixe{gap:.5rem;padding:.5rem}
  .am-fx{flex:1 0 6.75rem;flex-direction:column;align-items:stretch;gap:.375rem;padding:.5rem .625rem;border:1px solid var(--border-card);border-radius:.625rem}
  .am-fx:first-child{display:none}
  .am-fx.on{border-color:#173dff;background:rgba(23,61,255,.07)}
}
/* ── Boutons des offres : icône + texte sur téléphone ── */
.am-ico-edit,.am-del-txt,#formModal .am-x-txt{display:none}
@media(max-width:760px){
  html body .am-actions .action-btn{display:inline-flex;align-items:center;justify-content:center;gap:.4375rem}
  html body .am-actions .action-btn.edit,html body .am-actions .action-btn.delete{flex:1 1 0;width:auto;height:2.5rem;padding:0 .625rem}
  .am-actions .action-btn .am-ico-edit{display:block}
  .am-del-txt{display:inline}
  .am-fx-m{display:inline-flex;align-items:center;justify-content:center;gap:.375rem}
  .am-fx-m .am-ico-edit{display:block;width:.8125rem;height:.8125rem;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
}
/* ── Fenêtre Ajouter / Modifier : en-tête et boutons fixes, formulaire seul à défiler ── */
html body #formModal .modal{display:flex;flex-direction:column;overflow:hidden!important}
html body #formModal .modal *{font-family:var(--ph-font,Inter,system-ui,sans-serif)!important;font-style:normal!important;letter-spacing:normal}
html body #formModal .modal-header{flex:0 0 auto;min-height:3.375rem;gap:.75rem;padding:.625rem .875rem .625rem 1.25rem;background:#1f2430;border-bottom:0}
html body #formModal .modal-title{color:#fff;font-size:1rem!important;margin:0;min-width:0}
html body #formModal .modal-title svg{flex:0 0 auto;stroke:#fff!important}
html body #formModal .modal-close{flex:0 0 auto;background:none;color:#fff;border-color:rgba(255,255,255,.3)}
html body #formModal .modal-body{flex:1 1 auto;min-height:0;overflow-y:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch}
html body #formModal .modal-footer{flex:0 0 auto;margin:0;padding:.75rem 1.25rem calc(.75rem + env(safe-area-inset-bottom,0px));background:var(--surface);border-top:1px solid var(--border)}
html body #formModal :is(.form-label,.pd-check b){font-size:.875rem;font-weight:600}
html body #formModal :is(.form-hint,.pd-check small,.devise-lock-info){font-size:.875rem;font-weight:400}
html body #formModal .form-control{font-size:.875rem;font-weight:500}
/* interrupteurs « pilule », comme « Premier CV gratuit » */
html body #formModal .pd-check{gap:.75rem}
html body #formModal .pd-check input[type=checkbox]{-webkit-appearance:none;appearance:none;flex:0 0 2.5rem;width:2.5rem!important;height:1.375rem!important;min-width:2.5rem;min-height:0!important;margin:1px 0 0;padding:0;border:0;border-radius:1.375rem;background:#c3c8d4;position:relative;cursor:pointer;transition:background .15s}
html body #formModal .pd-check input[type=checkbox]::after{content:'';position:absolute;top:.1875rem;left:.1875rem;width:1rem;height:1rem;border-radius:50%;background:#fff;transition:transform .15s}
html body #formModal .pd-check input[type=checkbox]:checked{background:#173dff}
html body #formModal .pd-check input[type=checkbox]:checked::after{transform:translateX(18px)}
html body #formModal .pd-check input[type=checkbox]:focus-visible{outline:2px solid #173dff;outline-offset:2px}
@media(max-width:768px){
  html body #formModal{padding:0!important;align-items:stretch!important}
  html body #formModal .modal{width:100%;max-width:100%!important;height:100vh;height:100dvh;max-height:none!important;margin:0!important;border-radius:0!important}
  html body #formModal .modal-header{padding:calc(.625rem + env(safe-area-inset-top,0px)) .75rem .625rem 1rem}
  html body #formModal .modal-close{width:auto;display:inline-flex;gap:.375rem;padding:0 .625rem}
  html body #formModal .am-x-txt{display:inline;font-size:.875rem;font-weight:600}
  html body #formModal .modal-body{padding:1.125rem 1rem}
  html body #formModal :is(.form-row,.pd-grid){grid-template-columns:minmax(0,1fr);gap:0}
  html body #formModal .form-control{font-size:1rem;min-height:2.75rem}
  html body #formModal .modal-footer{padding-left:1rem;padding-right:1rem}
}
</style>
</head>
<body>
<?php adminSidebar($activePage,$navItems ?? [],$adminInitials,$adminAvatar,$adminName,$adminEmail,$adminId,$totalNotifs); ?>
<div class="main">
<?php adminTopbar('Abonnements','Administration &rsaquo; Abonnements',$totalNotifs,$adminInitials,$adminAvatar,$adminName); ?>
<div class="content">
<div class="am-head">
    <div id="amResume"></div>
    <button type="button" class="am-new" onclick="openCreateModal()">
        <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Nouvel abonnement
    </button>
</div>

<?php if (isset($error)): ?><div class="error-message"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<?php
    $oui = '<span class="am-oui"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Oui</span>';
    $non = '<span class="am-non">Non</span>';
    $droit = fn (array $p, string $k) => array_key_exists($k, $p) && ! (int) $p[$k] ? $non : $oui;
    $quota = fn (array $p, string $k) => isset($p[$k]) ? (string) (int) $p[$k] : 'Illimité';
    $limite = fn ($v) => (int) $v === 0 ? 'Illimité' : (string) (int) $v;
    $capApi = \App\Services\Billing\QuotaRecherche::capacite();
    // Valeur réellement appliquée ; « à régler » tant que le plan n'a pas été enregistré avec ses appels
    $appels = function (array $p, string $k) {
        if (array_key_exists('offres_temps_reel', $p) && ! (int) $p['offres_temps_reel']) {
            return '0';
        }
        $v = isset($p['appels_' . $k]) ? (int) $p['appels_' . $k] : null;
        $l = \App\Services\Billing\QuotaRecherche::limitesDe(isset($p['appels_jour']) ? (int) $p['appels_jour'] : null, isset($p['appels_mois']) ? (int) $p['appels_mois'] : null)[$k];

        return $v === null ? $l . ' <span class="am-non">(à régler)</span>' : ($v > $l ? $l . ' <span class="am-non">(réglé à ' . $v . ', ramené à la limite API)</span>' : (string) $v);
    };
    // Lignes de la grille : libellé => valeur (HTML sûr) pour une offre
    $grille = [
        'Limites' => [
            'Durée' => fn ($p) => (int) $p['duree_jours'] === 0 ? 'Illimitée' : (int) $p['duree_jours'] . ' jours',
            'Portfolios' => fn ($p) => isset($p['portfolios_inclus']) && ! (int) $p['portfolios_inclus'] ? '<span class="am-non">Non compris</span>' : $limite($p['nombre_portfolios_max']),
            'CV' => fn ($p) => isset($p['cv_inclus']) && ! (int) $p['cv_inclus'] ? '<span class="am-non">Non compris</span>' : $limite($p['nombre_cv_max'] ?? 0),
            'Modifications par document' => fn ($p) => $limite($p['nb_tentatives_modification'] ?? 0),
            'Téléchargement après ces modifications' => fn ($p) => (int) ($p['telechargement_bloque'] ?? 0) === 1 && (int) ($p['nb_tentatives_modification'] ?? 0) > 0 ? 'Bloqué' : 'Toujours permis',
            'Recherches d’offres par jour' => fn ($p) => $quota($p, 'recherches_jour'),
            'Recherches sur Internet par jour' => fn ($p) => $appels($p, 'jour'),
            'Recherches sur Internet par mois' => fn ($p) => $appels($p, 'mois'),
            'Lettres enregistrées' => fn ($p) => $quota($p, 'lettres_max'),
            'Lettres par IA, chaque mois' => fn ($p) => $quota($p, 'lettres_ia_mois'),
            'Documents lus par l’IA, chaque mois' => fn ($p) => $quota($p, 'imports_ia_mois'),
            'CV adaptés à une offre, chaque mois' => fn ($p) => $quota($p, 'adaptations_mois'),
            'Suggestions de texte, chaque mois' => fn ($p) => $quota($p, 'textes_ia_mois'),
            'Traductions, chaque mois' => fn ($p) => $quota($p, 'traductions_mois'),
        ],
        'Fonctions' => [
            'Suggestions et analyse par l’IA' => fn ($p) => $droit($p, 'ia_active'),
            'Lecture de documents par l’IA' => fn ($p) => $droit($p, 'extraction_active'),
            'Offres d’emploi en direct' => fn ($p) => $droit($p, 'offres_temps_reel'),
            'Alertes de nouvelles offres' => fn ($p) => $droit($p, 'offres_alertes'),
        ],
    ];
?>

<section class="am-cmp" id="cardsGrid" data-col="0" aria-label="Comparaison des offres">
<?php if (empty($abonnements)): ?>
    <p class="am-vide">Aucune offre pour le moment. Créez la première avec « Nouvel abonnement ».</p>
<?php else: ?>
    <div class="am-offres">
        <?php foreach ($abonnements as $plan):
            $nb = $comptes[(int) $plan['id']] ?? 0;
            $part = $totalComptes > 0 ? (int) round($nb * 100 / $totalComptes) : 0; ?>
        <article class="am-offre">
            <div class="am-nom"><?= htmlspecialchars($plan['nom']) ?></div>
            <div class="am-prix"><?= number_format((float) $plan['prix'], 0, ',', ' ') ?> <small><?= htmlspecialchars(\App\Support\Paiement\Devises::nom($plan['devise'])) ?></small></div>
            <?php if (! empty($plan['description'])): ?><div class="am-desc"><?= htmlspecialchars($plan['description']) ?></div><?php endif; ?>
            <div class="am-part"><b><?= $nb ?></b> compte<?= $nb > 1 ? 's' : '' ?> · <?= $part ?> %</div>
            <div class="am-jauge" aria-hidden="true"><i style="width:<?= $part ?>%"></i></div>
            <div class="am-actions">
                <button type="button" class="action-btn edit" onclick="editPlanById(<?= (int) $plan['id'] ?>)" data-plan="<?= htmlspecialchars(json_encode($plan), ENT_QUOTES) ?>"><svg class="am-ico-edit" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>Modifier</button>
                <button type="button" class="action-btn delete" onclick="confirmDelete(<?= (int) $plan['id'] ?>, '<?= htmlspecialchars(addslashes($plan['nom']), ENT_QUOTES) ?>')" aria-label="Supprimer <?= htmlspecialchars($plan['nom']) ?>" title="Supprimer"><svg viewBox="0 0 24 24"><path d="M3 6h18M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg><span class="am-del-txt">Supprimer</span></button>
            </div>
        </article>
        <?php endforeach; ?>
    </div>

    <div class="am-tableau">
    <div class="am-tabs">
        <?php foreach ($abonnements as $i => $plan): ?>
        <button type="button" onclick="document.getElementById('cardsGrid').dataset.col='<?= $i ?>'"><?= htmlspecialchars($plan['nom']) ?></button>
        <?php endforeach; ?>
    </div>
    <style><?php foreach ($abonnements as $i => $plan): ?>html body .am-cmp[data-col="<?= $i ?>"] .am-tabs>button:nth-child(<?= $i + 1 ?>):nth-child(n){color:var(--accent-texte, #173dff)!important;border-bottom-color:#173dff!important}@media(max-width:760px){.am-cmp[data-col="<?= $i ?>"] .am-c<?= $i ?>{display:table-cell!important}}<?php endforeach; ?></style>
    <div class="am-scroll">
    <table class="am" style="--n:<?= count($abonnements) ?>">
        <thead>
            <tr>
                <th class="am-lbl" scope="col">Comparatif</th>
                <?php foreach ($abonnements as $i => $plan): ?>
                <th class="am-col am-c<?= $i ?>" scope="col"><?= htmlspecialchars($plan['nom']) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($grille as $groupe => $lignes): ?>
            <tr class="am-groupe"><th colspan="<?= count($abonnements) + 1 ?>" scope="colgroup"><?= $groupe ?></th></tr>
            <?php foreach ($lignes as $libelle => $valeur): ?>
            <tr>
                <th class="am-lbl" scope="row"><?= $libelle ?></th>
                <?php foreach ($abonnements as $i => $plan): ?><td class="am-col am-c<?= $i ?>"><?= $valeur($plan) ?></td><?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    </div>
<?php endif; ?>
</section>

<?php
    $__pg = []; try { foreach (getDB()->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('premier_cv_gratuit','premier_portfolio_gratuit')") as $__r) { $__pg[$__r['setting_key']] = $__r['setting_value']; } } catch (Exception $e) {}
    $__pgOn = fn ($k) => ($__pg[$k] ?? '1') === '1';
?>
<?php $__c = rescue(fn () => \App\Services\Billing\ConseilAbonnement::bilan(30), null, false); if ($__c !== null): ?>
<section class="am-tarifs" aria-labelledby="amConseil">
    <header>
        <h2 id="amConseil">Plan conseillé avant de payer à l’unité</h2>
        <p>30 derniers jours. La fenêtre s’ouvre quand une personne sans plan payant va payer un CV ou un portfolio.</p>
    </header>
    <dl class="am-conseil">
        <?php foreach (['Fenêtres vues' => $__c['vues'], '« Prendre le plan »' => $__c['acceptes'], '« Ignorer et continuer »' => $__c['ignores'], 'Abonnements payés ensuite' => $__c['payes'],
            'Montant de ces abonnements' => number_format($__c['montant'], 0, ',', ' ') . ' ' . htmlspecialchars(\App\Support\Paiement\Devises::nom($deviseGlobale))] as $__l => $__v): ?>
        <div><dt><?= $__l ?></dt><dd><?= $__v ?></dd></div>
        <?php endforeach; ?>
    </dl>
</section>
<?php endif; ?>

<?php include app_path('Legacy/admin__services_unite.php'); ?>
<?php include app_path('Legacy/admin__envois_auto.php'); ?>

    </div>
</div><!-- /main -->

<!-- ══ MODAL CRÉER / MODIFIER ══ -->
<div class="modal-overlay" id="formModal" onclick="handleOverlayClick(event)">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title" id="modalTitle">
                <svg viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                Nouvel abonnement
            </div>
            <button type="button" class="modal-close" onclick="closeModal()" aria-label="Fermer">
                <span class="am-x-txt">Fermer</span>
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <input type="hidden" id="planId">

            <!-- Alerte devise unique (affichée si abonnements existent déjà) -->
            <div class="devise-lock-info" id="deviseLockInfo" style="display:none">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>La devise est verrouillée sur <strong id="deviseLockLabel">FCFA</strong> car des abonnements existent déjà. Tous les abonnements partagent la même devise.</span>
            </div>

            <?php
            // Un nombre et sa case « Sans limite » (D-144) : plus de code à connaître (0, vide…). data-vide = valeur gardée en base quand c'est sans limite.
            $nombre = function (string $id, string $question, string $aide, string $vide = '', string $sans = 'Sans limite') { ?>
                <div class="form-group"><label class="form-label" for="<?= $id ?>"><?= $question ?></label>
                    <div class="pd-duo"><input type="number" class="form-control" id="<?= $id ?>" min="<?= $vide === '0' ? 1 : 0 ?>" step="1" inputmode="numeric" data-vide="<?= $vide ?>"><label class="pd-sl"><input type="checkbox" data-sl="<?= $id ?>"><?= $sans ?></label></div>
                    <?php if ($aide !== ''): ?><div class="form-hint"><?= $aide ?></div><?php endif; ?></div>
            <?php };
            $oui = function (string $id, string $titre, string $aide) { ?>
                <label class="pd-check"><input type="checkbox" role="switch" id="<?= $id ?>" checked> <span><b><?= $titre ?></b><small><?= $aide ?></small></span></label>
            <?php }; ?>
            <fieldset class="pd-bloc pd-premier"><legend>Le plan</legend><div class="pd-grid">
                <div class="form-group"><label class="form-label" for="planNom">Nom du plan</label><input type="text" class="form-control" id="planNom" placeholder="Premium" maxlength="100"></div>
                <div class="form-group"><label class="form-label" for="planDevise">Monnaie</label>
                    <select class="form-control" id="planDevise">
                        <option value="XOF">Franc CFA (FCFA)</option>
                        <option value="EUR">Euro</option>
                        <option value="USD">Dollar</option>
                        <option value="GNF">Franc guinéen</option>
                        <option value="MAD">Dirham</option>
                        <option value="NGN">Naira</option>
                    </select></div>
                <div class="form-group"><label class="form-label" for="planPrix">Prix du plan</label><input type="number" class="form-control" id="planPrix" min="0" step="1" inputmode="numeric"><div class="form-hint">Un plan à 0 est donné à l’inscription, sans paiement.</div></div>
                <?php $nombre('planDuree', 'Combien de jours dure le plan ?', '30 pour un mois, 365 pour un an. Un plan à 0 avec une durée ne se prend qu’une fois par client.', '0'); ?>
                <div class="form-group pd-large"><label class="form-label" for="planDesc">Description montrée au client</label><textarea class="form-control" id="planDesc" placeholder="Ce que ce plan apporte, en une ou deux phrases"></textarea></div>
            </div></fieldset>

            <fieldset class="pd-bloc"><legend>CV, portfolios et lettres</legend>
                <?php $oui('planCvInclus', 'Les CV sont compris', 'Si vous désactivez : le client remplit son CV, mais doit payer pour le télécharger ou le partager.'); ?>
                <?php $oui('planPfInclus', 'Les portfolios sont compris', 'Si vous désactivez : le client remplit son portfolio, mais doit payer pour le mettre en ligne.'); ?>
                <div class="pd-grid">
                <?php $nombre('planCvMax', 'Combien de CV ?', '', '0'); ?>
                <?php $nombre('planPortfolios', 'Combien de portfolios ?', '', '0'); ?>
                <?php $nombre('planLettresMax', 'Combien de lettres de motivation ?', 'Lettres gardées dans son espace.'); ?>
                <div id="tentativesGroup"><?php $nombre('planTentatives', 'Combien de modifications par document ?', 'Pour chaque CV et chaque portfolio.', '0'); ?></div>
                </div>
                <div id="pdBloqueZone"><?php $oui('planBloque', 'Bloquer le téléchargement quand les modifications sont épuisées', 'Désactivé : le client télécharge toujours son CV. Activé : il doit payer ou changer de plan pour télécharger une nouvelle version, et son lien public garde la dernière version téléchargée.'); ?></div>
            </fieldset>

            <fieldset class="pd-bloc"><legend>Aide de l’intelligence artificielle</legend>
                <?php $oui('planIa', 'Suggestions et analyse', 'L’IA propose des textes et analyse le CV.'); ?>
                <?php $oui('planExtraction', 'Lecture de documents', 'L’IA lit un ancien CV, une photo ou une annonce et remplit le formulaire.'); ?>
                <p class="pd-aide">Écrivez 0 si le service n’est pas compris. Le client pourra alors le payer à l’unité, si vous le vendez.</p>
                <div class="pd-grid">
                <?php $nombre('planTextes', 'Combien de suggestions par mois ?', ''); ?>
                <?php $nombre('planImports', 'Combien de documents lus par mois ?', ''); ?>
                <?php $nombre('planTraductions', 'Combien de traductions par mois ?', 'CV et lettres.'); ?>
                <?php $nombre('planAdaptations', 'Combien de CV adaptés à une offre par mois ?', ''); ?>
                <?php $nombre('planLettresIa', 'Combien de lettres écrites par l’IA par mois ?', 'Réécrire un passage compte aussi.'); ?>
            </div></fieldset>

            <fieldset class="pd-bloc"><legend>Offres d’emploi</legend>
                <?php $oui('planTempsReel', 'Recherche en direct sur Internet', 'Si vous désactivez : le client voit seulement les offres déjà trouvées par le site.'); ?>
                <?php $oui('planAlertes', 'Alertes de nouvelles offres', 'Le client est prévenu quand une offre correspond à son profil.'); ?>
                <div class="pd-grid">
                <?php $nombre('planRecherches', 'Combien de recherches par jour ?', 'Toutes les recherches d’offres du client.'); ?>
                <div></div>
                <?php foreach (['Jour' => 'jour', 'Mois' => 'mois'] as $Lib => $cle): $max = $capApi[$cle]; ?>
                <div class="form-group"><label class="form-label" for="planAppels<?= $Lib ?>">Combien de recherches sur Internet par <?= $cle ?> ?</label><input type="number" class="form-control" id="planAppels<?= $Lib ?>" min="1" step="1" inputmode="numeric"<?= $max !== null ? ' max="' . (int) $max . '"' : '' ?>><div class="form-hint"><?= $max !== null ? (int) $max . ' au plus, selon votre contrat de recherche.' : 'Réglez d’abord les limites dans la page API.' ?></div></div>
                <?php endforeach; ?>
            </div></fieldset>
            <style>
            .pd-check{display:flex;gap:.625rem;align-items:flex-start;padding:.5rem 0;cursor:pointer}
                        .pd-check span{display:flex;flex-direction:column}.pd-check b{font-size:.875rem;font-weight:600}.pd-check small{font-size:.875rem;color:var(--text-3);line-height:1.4}
            .pd-duo{display:flex;align-items:center;gap:.75rem}.pd-duo .form-control{flex:1 1 auto;min-width:0}.pd-duo .form-control:disabled{opacity:.5}
            .pd-sl{display:inline-flex;align-items:center;gap:.5rem;min-height:2.75rem;white-space:nowrap;font-size:.875rem;font-weight:500;color:var(--text);cursor:pointer}.pd-sl input{width:1.25rem;height:1.25rem;margin:0;accent-color:#173dff}
            .pd-large{grid-column:1/-1}.pd-aide{margin:.375rem 0 .875rem;font-size:.875rem;line-height:1.5;color:var(--text-3)}html body #formModal .pd-bloc .form-group{margin-bottom:1rem}html body #formModal .pd-premier{border-top:0;padding-top:0;margin-top:0!important}html body #formModal .pd-bloc legend{font-size:1rem}html body #formModal [hidden]{display:none!important}
            .pd-grid{display:grid;grid-template-columns:1fr 1fr;gap:0 .875rem;align-items:start}
            .pd-bloc{border:0;border-top:1px solid var(--border);margin:.5rem 0 0;padding:.875rem 0 0;min-width:0}.pd-bloc legend{float:left;width:100%;margin-bottom:.75rem;padding:0;font-size:.875rem;font-weight:600;color:var(--text)}.pd-bloc legend+.pd-grid{clear:both}
            @media(max-width:640px){.pd-grid{grid-template-columns:minmax(0,1fr)}}
            </style>

        </div>
        <div class="modal-footer">
            <button class="btn-cancel" onclick="closeModal()">Annuler</button>
            <button class="btn-save" id="saveBtn" onclick="savePlan()">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                Enregistrer
            </button>
        </div>
    </div>
</div>

<!-- ══ MODAL CONFIRMATION SUPPRESSION ══ -->
<div class="modal-overlay" id="confirmModal" onclick="handleConfirmOverlay(event)">
    <div class="confirm-modal">
        <div class="confirm-modal-header">
            <div class="confirm-icon">
                <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
            </div>
            <div class="confirm-title">Supprimer l'abonnement ?</div>
            <div class="confirm-text" id="confirmText">Cette action est irréversible.</div>
        </div>
        <div class="confirm-footer">
            <button class="btn-confirm-cancel" onclick="closeConfirm()">Annuler</button>
            <button class="btn-confirm-delete" onclick="deletePlan()">Supprimer</button>
        </div>
    </div>
</div>

<!-- ══ TOAST ══ -->
<div class="toast" id="toast">
    <div class="toast-icon" id="toastIcon">
        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
    </div>
    <span id="toastMsg"></span>
</div>

<script>
    const API           = '<?= BASE_PATH ?>/api/admin/subscriptions';
    // Devise globale courante (depuis PHP)
    let deviseGlobale   = '<?= htmlspecialchars($deviseGlobale) ?>';
    // Y a-t-il déjà des abonnements ? (pour verrouiller la devise)
    const hasAbonnements = <?= !empty($abonnements) ? 'true' : 'false' ?>;

    let deleteId = null;

    // ── Toast ──
    function showToast(msg, type = 'success') {
        const t = document.getElementById('toast');
        const icon = document.getElementById('toastIcon');
        document.getElementById('toastMsg').textContent = msg;
        t.className = 'toast ' + type;
        icon.innerHTML = type === 'success'
            ? '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>'
            : '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>';
        t.classList.add('show');
        setTimeout(() => t.classList.remove('show'), 3500);
    }

    // ── Devise — toujours éditable ──
    function applyDeviseLock() {
        const select = document.getElementById('planDevise');
        const lockInfo = document.getElementById('deviseLockInfo');
        // Devise is always editable; lock info hidden
        select.disabled = false;
        if (lockInfo) lockInfo.style.display = 'none';
    }

    // ── Modals ──

    function openCreateModal() {
        document.getElementById('planId').value = '';
        document.getElementById('planNom').value = '';
        document.getElementById('planDesc').value = '';
        document.getElementById('planPrix').value = '';
        document.getElementById('planDevise').value = deviseGlobale;
        document.getElementById('planDuree').value = '';
        document.getElementById('planPortfolios').value = '';
        // Pré-remplir le prix portfolio avec la valeur actuelle
        document.getElementById('planCvMax').value = '';
        document.getElementById('planTentatives').value = '';
        pdRemplir({}, true);
        document.getElementById('modalTitle').innerHTML = `
            <svg viewBox="0 0 24 24" style="width:1.125rem;height:1.125rem;stroke:var(--accent);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Nouvel abonnement`;
        applyDeviseLock();
        document.getElementById('formModal').classList.add('open');
        document.querySelector('#formModal .modal-body').scrollTop = 0;
    }

    // editPlanById: looks up plan data from button's data-plan attribute (safe with special chars)
    function editPlanById(id) {
        const btn = document.querySelector(`.action-btn.edit[onclick="editPlanById(${id})"]`);
        if (!btn) return;
        let plan;
        try { plan = JSON.parse(btn.getAttribute('data-plan')); } catch(e) { return; }
        editPlan(plan);
    }

    function editPlan(plan) {
        document.getElementById('planId').value = plan.id;
        document.getElementById('planNom').value = plan.nom;
        document.getElementById('planDesc').value = plan.description || '';
        document.getElementById('planPrix').value = parseFloat(plan.prix);
        document.getElementById('planDevise').value = plan.devise;
        document.getElementById('planDuree').value = plan.duree_jours;
        document.getElementById('planPortfolios').value = plan.nombre_portfolios_max;
        document.getElementById('planCvMax').value = plan.nombre_cv_max ?? 0;
        document.getElementById('planTentatives').value = plan.nb_tentatives_modification ?? 0;
        pdRemplir(plan);
        document.getElementById('modalTitle').innerHTML = `
            <svg viewBox="0 0 24 24" style="width:1.125rem;height:1.125rem;stroke:var(--accent);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            Modifier l'abonnement`;
        applyDeviseLock();
        document.getElementById('formModal').classList.add('open');
        document.querySelector('#formModal .modal-body').scrollTop = 0;
    }

    // Droits du plan (D-047, D-144) : la case « Sans limite » remplace les codes de la base (0 ou vide).
    const pdCases = () => Array.from(document.querySelectorAll('#formModal [data-sl]'));
    const pdChamp = (c) => document.getElementById(c.getAttribute('data-sl'));
    pdCases().forEach((c) => c.addEventListener('change', () => { const n = pdChamp(c); n.disabled = c.checked; if (c.checked) { n.value = ''; } else { n.focus(); } pdBloque(); }));
    /** Sans limite de modifications, il n'y a rien à bloquer : le réglage est caché. */
    function pdBloque() { document.getElementById('pdBloqueZone').hidden = document.querySelector('#formModal [data-sl="planTentatives"]').checked; }
    // Un droit désactivé cache son nombre : il ne sert plus à rien.
    const PD_LIES = { planCvInclus: ['planCvMax'], planPfInclus: ['planPortfolios'], planIa: ['planTextes'], planExtraction: ['planImports'], planTempsReel: ['planAppelsJour', 'planAppelsMois'] };
    function pdLier() { Object.keys(PD_LIES).forEach((k) => PD_LIES[k].forEach((n) => { document.getElementById(n).closest('.form-group').hidden = !document.getElementById(k).checked; })); }
    Object.keys(PD_LIES).forEach((k) => document.getElementById(k).addEventListener('change', pdLier));
    /** Valeur à garder en base, ou null avec un message si le champ visible est vide. */
    function pdValeur(id) {
        const n = document.getElementById(id), c = document.querySelector(`#formModal [data-sl="${id}"]`), vide = n.getAttribute('data-vide');
        if (c.checked || n.closest('.form-group').hidden) { return vide; }
        const v = n.value.trim();
        if (/^\d+$/.test(v) && !(vide === '0' && Number(v) === 0)) { return v; }
        showToast(n.closest('.form-group').querySelector('.form-label').textContent + ' Écrivez un nombre' + (vide === '0' ? ' (1 au moins)' : '') + ' ou cochez « Sans limite ».', 'error');
        n.focus();
        return null;
    }
    function pdRemplir(p, nouveau) {
        const b = (v) => v === undefined || v === null ? true : (v === true || v === 1 || v === '1');
        const n = (v) => v === undefined || v === null ? '' : String(v);
        document.getElementById('planPfInclus').checked = b(p.portfolios_inclus);
        document.getElementById('planCvInclus').checked = b(p.cv_inclus);
        document.getElementById('planBloque').checked = Number(p.telechargement_bloque || 0) === 1;   // désactivé par défaut (D-150)
        document.getElementById('planIa').checked = b(p.ia_active);
        document.getElementById('planExtraction').checked = b(p.extraction_active);
        document.getElementById('planTempsReel').checked = b(p.offres_temps_reel);
        document.getElementById('planAlertes').checked = b(p.offres_alertes);
        document.getElementById('planAppelsJour').value = n(p.appels_jour);
        document.getElementById('planAppelsMois').value = n(p.appels_mois);
        document.getElementById('planRecherches').value = n(p.recherches_jour);
        document.getElementById('planImports').value = n(p.imports_ia_mois);
        document.getElementById('planAdaptations').value = n(p.adaptations_mois);
        document.getElementById('planTextes').value = n(p.textes_ia_mois);
        document.getElementById('planLettresMax').value = n(p.lettres_max);
        document.getElementById('planLettresIa').value = n(p.lettres_ia_mois);
        document.getElementById('planTraductions').value = n(p.traductions_mois);
        pdCases().forEach((c) => {
            const el = pdChamp(c), sans = !nouveau && el.value === el.getAttribute('data-vide');
            c.checked = sans; el.disabled = sans; if (sans) { el.value = ''; }
        });
        pdLier(); pdBloque();
    }

    function closeModal() {
        document.getElementById('formModal').classList.remove('open');
    }

    function handleOverlayClick(e) {
        if (e.target === document.getElementById('formModal')) closeModal();
    }

    // ── Save abonnement ──
    async function savePlan() {
        const id             = document.getElementById('planId').value;
        const nom            = document.getElementById('planNom').value.trim();
        const prix           = document.getElementById('planPrix').value;

        if (!nom)             { showToast('Le nom est requis.', 'error'); return; }
        if (prix === '')      { showToast('Le prix est requis.', 'error'); return; }
        const lim = {};
        for (const c of pdCases()) { const k = c.getAttribute('data-sl'); lim[k] = pdValeur(k); if (lim[k] === null) { return; } }
        const duree = lim.planDuree, portfolios = lim.planPortfolios, cvMax = lim.planCvMax, tentatives = lim.planTentatives;

        // Appels de recherche : obligatoires si la recherche en direct est activée, jamais au-dessus de l'API
        if (document.getElementById('planTempsReel').checked) {
            for (const [champ, libelle] of [['planAppelsJour', 'par jour'], ['planAppelsMois', 'par mois']]) {
                const el = document.getElementById(champ);
                if (!(Number(el.value) >= 1)) { showToast('Indiquez les appels de recherche ' + libelle + '.', 'error'); el.focus(); return; }
                if (el.max && Number(el.value) > Number(el.max)) { showToast('Refusé : la limite de l’API est de ' + el.max + ' appels ' + libelle + '.', 'error'); el.focus(); return; }
            }
        }

        const btn = document.getElementById('saveBtn');
        btn.disabled = true;
        btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2;animation:spin .7s linear infinite"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 11-2.12-9.36L23 10"/></svg> Enregistrement…';

        // Devise : si verrouillée, on force la valeur globale
        const devise = hasAbonnements ? deviseGlobale : document.getElementById('planDevise').value;

        const payload = {
            nom,
            description: document.getElementById('planDesc').value.trim(),
            prix: parseFloat(prix),
            devise,
            duree_jours: parseInt(duree),
            nombre_portfolios_max: parseInt(portfolios),
            nombre_cv_max: parseInt(cvMax),
            nb_tentatives_modification: Math.max(0, parseInt(tentatives || 0) || 0),
            portfolios_inclus: document.getElementById('planPfInclus').checked,
            cv_inclus: document.getElementById('planCvInclus').checked,
            ia_active: document.getElementById('planIa').checked,
            extraction_active: document.getElementById('planExtraction').checked,
            telechargement_bloque: document.getElementById('planBloque').checked && Number(tentatives) > 0,
            offres_temps_reel: document.getElementById('planTempsReel').checked,
            offres_alertes: document.getElementById('planAlertes').checked,
            appels_jour: document.getElementById('planAppelsJour').value,
            appels_mois: document.getElementById('planAppelsMois').value,
            recherches_jour: lim.planRecherches,
            imports_ia_mois: lim.planImports,
            adaptations_mois: lim.planAdaptations,
            textes_ia_mois: lim.planTextes,
            lettres_max: lim.planLettresMax,
            lettres_ia_mois: lim.planLettresIa,
            traductions_mois: lim.planTraductions
        };

        const url = id ? `${API}/update` : `${API}/create`;
        if (id) payload.id = parseInt(id);

        try {
            const res     = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const rawText = await res.text();
            let data;
            try {
                data = JSON.parse(rawText);
            } catch (_) {
                console.error('Réponse non-JSON :', rawText);
                showToast('Erreur serveur — réponse invalide. Voir console.', 'error');
                return;
            }

            if (data.success) {
                showToast(id ? 'Abonnement mis à jour !' : 'Abonnement créé !', 'success');
                closeModal();
                phLiveSwap(['#cardsGrid', '#amResume']);
            } else {
                showToast(data.message || 'Une erreur est survenue.', 'error');
            }
        } catch (e) {
            showToast('Erreur réseau : ' + e.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round"><polyline points="20 6 9 17 4 12"/></svg> Enregistrer';
        }
    }

    // ── Gratuité du premier CV / portfolio : enregistrée dès le clic ──
    document.querySelectorAll('[data-pg]').forEach(function (cb) {
        cb.addEventListener('change', async function () {
            const k = cb.getAttribute('data-pg'), body = { premiers_gratuits: {} }; body.premiers_gratuits[k] = cb.checked;
            try {
                const r = await fetch(`${API}/update-cv-price`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
                const d = await r.json();
                if (d.success) { showToast('Réglage enregistré.', 'success'); } else { cb.checked = !cb.checked; showToast(d.message || 'Erreur.', 'error'); }
            } catch (e) { cb.checked = !cb.checked; showToast('Erreur réseau.', 'error'); }
        });
    });

    // ── Delete ──
    function confirmDelete(id, nom) {
        deleteId = id;
        document.getElementById('confirmText').textContent = `Voulez-vous vraiment supprimer le plan « ${nom} » ? Cette action est irréversible.`;
        document.getElementById('confirmModal').classList.add('open');
    }

    function closeConfirm() {
        document.getElementById('confirmModal').classList.remove('open');
        deleteId = null;
    }

    function handleConfirmOverlay(e) {
        if (e.target === document.getElementById('confirmModal')) closeConfirm();
    }

    async function deletePlan() {
        if (!deleteId) return;
        const id = deleteId;
        closeConfirm();
        try {
            const res  = await fetch(`${API}/delete`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            if (data.success) {
                phLiveSwap(['#cardsGrid', '#amResume']);
                showToast('Abonnement supprimé.', 'success');
            } else {
                showToast(data.message || 'Erreur lors de la suppression.', 'error');
            }
        } catch (e) {
            showToast('Erreur réseau.', 'error');
        }
    }

    // Spin anim
    const style = document.createElement('style');
    style.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(style);
</script>
</div>
<?php adminFooterScripts(); ?>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<script>
/* Offres enregistrées : quand les cartes sortent de l'écran, un résumé reste fixé sous la barre du haut. */
(function () {
    var sec = document.getElementById('cardsGrid'), grille = sec && sec.querySelector('.am-offres');
    if (!grille) { return; }
    var barre = document.createElement('div');
    barre.className = 'am-fixe'; barre.hidden = true; barre.setAttribute('aria-label', 'Offres enregistrées');
    var titre = document.createElement('div'); titre.className = 'am-fx'; titre.textContent = 'Offres'; barre.appendChild(titre);
    Array.prototype.forEach.call(grille.querySelectorAll('.am-offre'), function (carte, i) {
        var c = document.createElement('div'); c.className = 'am-fx';
        var t = document.createElement('button'); t.type = 'button'; t.className = 'am-fx-t';
        var n = document.createElement('b'); n.textContent = carte.querySelector('.am-nom').textContent.trim();
        var x = document.createElement('span'); x.textContent = carte.querySelector('.am-prix').textContent.replace(/\s+/g, ' ').trim();
        t.appendChild(n); t.appendChild(x);
        t.addEventListener('click', function () { sec.dataset.col = i; maj(); });
        var m = document.createElement('button'); m.type = 'button'; m.className = 'am-fx-m'; m.innerHTML = '<svg class="am-ico-edit" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>Modifier';
        m.addEventListener('click', function () { carte.querySelector('.action-btn.edit').click(); });
        c.appendChild(t); c.appendChild(m); barre.appendChild(c);
    });
    document.body.appendChild(barre);
    var scroll = sec.querySelector('.am-scroll'), prevu = false;
    function maj() {
        prevu = false;
        var top = document.querySelector('.topbar'), haut = top ? Math.max(0, top.getBoundingClientRect().bottom) : 0;
        var r = sec.getBoundingClientRect(), voir = grille.getBoundingClientRect().bottom < haut && r.bottom > haut + 140;
        barre.hidden = !voir;
        if (!voir) { return; }
        barre.style.top = haut + 'px'; barre.style.left = r.left + 'px'; barre.style.width = r.width + 'px';
        var mobile = window.matchMedia('(max-width:760px)').matches;
        var th = sec.querySelectorAll('table.am thead th');
        Array.prototype.forEach.call(barre.children, function (c, i) {
            c.style.width = !mobile && th[i] ? th[i].getBoundingClientRect().width + 'px' : '';
            c.classList.toggle('on', i - 1 === Number(sec.dataset.col));
        });
        if (!mobile && scroll) { barre.scrollLeft = scroll.scrollLeft; }
    }
    function demander() { if (!prevu) { prevu = true; requestAnimationFrame(maj); } }
    window.addEventListener('scroll', demander, { passive: true });
    window.addEventListener('resize', demander);
    if (scroll) { scroll.addEventListener('scroll', demander, { passive: true }); }
    sec.addEventListener('click', demander);
    demander();
})();
</script>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-plan-form.css?v=<?= (int) @filemtime(public_path('css/ph-plan-form.css')) ?>">
</body>
</html>