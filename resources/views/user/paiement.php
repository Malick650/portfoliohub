<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
    <style>
        /* Vos styles existants (je les garde identiques) */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary: #173dff;
            --grad: #173dff;
            --grad-soft: rgba(23,61,255,.08);
            --grad-green: #11998e;
            --grad-orange: #173dff;
            --grad-blue: #4facfe;
            --bg: #F4F3FF;
            --surface: #ffffff;
            --sidebar-bg: #12112a;
            --sidebar-border: rgba(255,255,255,.05);
            --text: #1a1a2c;
            --text-2: #4a5568;
            --text-3: #94a3b8;
            --border: rgba(0,0,0,.07);
            --success: #06d6a0;
            --success-soft: rgba(6,214,160,.12);
            --danger: #ef233c;
            --danger-soft: rgba(239,35,60,.10);
            --warning: #f8961e;
            --warning-soft: rgba(248,150,30,.12);
            --pending: #173dff;
            --pending-soft: rgba(23,61,255,.12);
            --shadow: 0 4px 24px rgba(23,61,255,.11);
            --shadow-lg: 0 20px 60px rgba(23,61,255,.18);
            --radius: 18px;
            --radius-sm: 11px;
            --sidebar-w: 268px;
            --header-h: 68px;
            --font-display: 'Instrument Serif', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
            --ease: cubic-bezier(.4,0,.2,1);
            --transition: all .25s var(--ease);
        }

        body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; }
        button { cursor: pointer; border: none; background: none; font-family: var(--font-body); }
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-thumb { background: rgba(23,61,255,.2); border-radius: 10px; }

        /* ══════════════════════════════════
           SIDEBAR
        ══════════════════════════════════ */
        
        
        
        
        
        

        
        
        
        
        
        
        
        

        
        
        
        
        
        
        
        

        
        
        
        
        
        
        
        

        

        /* ══════════════════════════════════
           MAIN
        ══════════════════════════════════ */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh;  padding-top: var(--header-h);}
        .topbar { height: var(--header-h); background: rgba(244,243,255,.94); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border-bottom: 1px solid rgba(23,61,255,.1); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; position: fixed; top: 0; left: var(--sidebar-w); right: 0; z-index: 100; }
        .topbar-left { display: flex; align-items: center; gap: 14px; }
        .topbar-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
        .topbar-btn { width: 40px; height: 40px; border-radius: 11px; background: var(--bg-card); border: 1px solid rgba(23,61,255,.12); display: flex; align-items: center; justify-content: center; color: var(--text-2); transition: var(--transition); position: relative; text-decoration: none; cursor: pointer; }
        .topbar-btn:hover { background: var(--grad-soft); border-color: var(--border); color: var(--accent); }
        .topbar-btn svg { width: 18px; height: 18px; }
        .notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:600;border-radius:8px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
        .topbar-title { font-family: var(--font-display); font-size: 1.25rem; font-weight: 400; font-style: italic; color: var(--text); line-height: 1; }
        .topbar-breadcrumb { font-size: .72rem; color: var(--text-3); margin-top: 3px; }
        .btn-back { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; border-radius:8px; background: var(--surface); border: 1.5px solid var(--border); font-size: .82rem; font-weight: 600; color: var(--text-2); transition: var(--transition); }
        .btn-back:hover { border-color: var(--primary); color: var(--primary); }
        .btn-back svg { width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2.5; }
        
        

        /* ══════════════════════════════════
           CONTENT
        ══════════════════════════════════ */
        .content { padding: 32px; flex: 1; }
        .page-inner { max-width: 820px; margin: 0 auto; }

        /* RECAP PLAN */
        .plan-recap-card { background: var(--surface); border-radius: var(--radius); border: 1.5px solid var(--border); padding: 26px 28px; box-shadow: var(--shadow); display: flex; align-items: center; gap: 20px; margin-bottom: 24px; }
        .plan-recap-icon { width: 58px; height: 58px; border-radius: 15px; background: var(--grad); display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .plan-recap-icon svg { width: 26px; height: 26px; stroke: #fff; fill: none; stroke-width: 2; }
        .plan-recap-name { font-family: var(--font-display); font-size: 1.3rem; font-weight: 400; color: var(--text); }
        .plan-recap-price { font-size: 1.75rem; font-weight: 600; color: var(--primary); margin-top: 2px; }
        .plan-recap-price small { font-size: .88rem; font-weight: 500; color: var(--text-3); }
        .plan-recap-meta { font-size: .8rem; color: var(--text-3); margin-top: 4px; }
        .plan-feats { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        .feat-chip { display: inline-flex; align-items: center; gap: 5px; background: var(--grad-soft); border: 1px solid rgba(23,61,255,.2); border-radius:8px; padding: 4px 11px; font-size: .75rem; font-weight: 600; color: var(--primary); }
        .feat-chip svg { width: 12px; height: 12px; stroke: currentColor; fill: none; stroke-width: 2.5; }

        /* BLOC UTILISATEUR (résumé facturation) */
        .user-info-card { background: var(--surface); border-radius: var(--radius); border: 1.5px solid var(--border); padding: 20px 24px; box-shadow: var(--shadow); margin-bottom: 24px; }
        .user-info-title { font-family: var(--font-display); font-size: .95rem; font-weight: 400; color: var(--text); margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
        .user-info-title svg { width: 16px; height: 16px; stroke: var(--primary); fill: none; stroke-width: 2; }
        .user-info-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px; }
        .user-info-item { display: flex; flex-direction: column; gap: 3px; }
        .user-info-label { font-size: .68rem; font-weight: 600; text-transform:none; letter-spacing:0; color: var(--text-3); }
        .user-info-value { font-size: .88rem; font-weight: 600; color: var(--text-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-info-value.empty { color: var(--text-3); font-style: italic; font-weight: 400; }

        /* ACTION BOX */
        .action-box { background: var(--surface); border-radius: var(--radius); padding: 28px; box-shadow: var(--shadow); }
        .action-box.pay-box { border: 1.5px solid var(--border); }
        .action-box.error-box { border: 1.5px solid var(--danger); }
        .box-title { font-family: var(--font-display); font-size: 1.05rem; font-weight: 400; color: var(--text); margin-bottom: 6px; display: flex; align-items: center; gap: 9px; }
        .box-title svg { width: 18px; height: 18px; fill: none; stroke-width: 2; }
        .box-title.pay svg { stroke: var(--primary); }
        .box-title.err svg { stroke: var(--danger); }
        .box-sub { font-size: .85rem; color: var(--text-3); margin-bottom: 22px; line-height: 1.65; }

        .info-banner { display: flex; align-items: center; gap: 10px; border-radius: var(--radius-sm); padding: 12px 16px; font-size: .83rem; margin-bottom: 22px; }
        .info-banner.purple { background: var(--grad-soft); border: 1px solid rgba(23,61,255,.2); color: var(--text-2); }
        .info-banner.red { background: var(--danger-soft); border: 1px solid rgba(239,35,60,.25); color: #7a1020; }
        .info-banner svg { width: 16px; height: 16px; fill: none; stroke-width: 2; flex-shrink: 0; }
        .info-banner.purple svg { stroke: var(--primary); }
        .info-banner.red svg { stroke: var(--danger); }

        .mode-badge-sandbox { display: inline-flex; background: var(--warning-soft); color: var(--warning); font-size: .72rem; font-weight: 600; padding: 2px 9px; border-radius: 6px; text-transform:none; letter-spacing:0; }
        .mode-badge-live { display: inline-flex; background: var(--success-soft); color: var(--success); font-size: .72rem; font-weight: 600; padding: 2px 9px; border-radius: 6px; text-transform:none; letter-spacing:0; }

        .btn-pay { display: inline-flex; align-items: center; justify-content: center; gap: 10px; background: var(--grad); color: #fff; border: none; padding: 15px 42px; border-radius:8px; font-family: var(--font-display); font-size: 1rem; font-weight: 600; cursor: pointer; transition: var(--transition); box-shadow:0 1px 2px rgba(16,24,40,.08); min-width: 220px; }
        .btn-pay:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .btn-pay:disabled { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-pay svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 2.5; }

        .action-center { display: flex; flex-direction: column; align-items: center; gap: 10px; margin-top: 4px; }
        .secure-note { display: flex; align-items: center; gap: 6px; font-size: .73rem; color: var(--text-3); }
        .secure-note svg { width: 13px; height: 13px; stroke: currentColor; fill: none; stroke-width: 2; }
        .status-msg { font-size: .78rem; color: var(--text-3); min-height: 16px; text-align: center; }

        .no-pay-alert { display: flex; align-items: flex-start; gap: 12px; background: var(--warning-soft); border: 1px solid var(--warning); border-radius: var(--radius-sm); padding: 16px 18px; font-size: .88rem; color: #7a5200; }
        .no-pay-alert svg { width: 20px; height: 20px; stroke: var(--warning); fill: none; stroke-width: 2; flex-shrink: 0; margin-top: 1px; }

        /* MODAL IFRAME */
        .modal-bg { position: fixed; inset: 0; background: rgba(15,20,40,.6); backdrop-filter: blur(5px); z-index: 500; display: none; align-items: center; justify-content: center; padding: 20px; }
        .modal-bg.open { display: flex; }
        .modal-frame { background: var(--surface); border-radius: var(--radius); width: 100%; max-width: 540px; overflow: hidden; box-shadow: var(--shadow-lg); animation: popUp .22s ease; display: flex; flex-direction: column; }
        @keyframes popUp { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: translateY(0); } }
        .modal-frame-header { padding: 16px 22px; background: var(--grad); display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .modal-frame-title { font-family: var(--font-display); font-size: .95rem; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 8px; }
        .modal-frame-title svg { width: 16px; height: 16px; stroke: #fff; fill: none; stroke-width: 2.5; }
        .modal-frame-close { width: 30px; height: 30px; border-radius: 7px; background: rgba(255,255,255,.15); border: none; cursor: pointer; color: #fff; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; transition: background .18s; }
        .modal-frame-close:hover { background: rgba(255,255,255,.3); }
        /* MODAL PAIEMENT — fenêtre externe (pas d'iframe : le 3-D Secure carte bancaire
           refuse de s'afficher dans une iframe) */
        .pay-wait { padding: 40px 30px; display: flex; flex-direction: column; align-items: center; text-align: center; gap: 14px; }
        .pay-wait-spinner { width: 46px; height: 46px; border-radius: 50%; border: 4px solid var(--border); border-top-color: var(--accent, #173dff); animation: payspin .8s linear infinite; }
        @keyframes payspin { to { transform: rotate(360deg); } }
        .pay-wait-title { font-family: var(--font-display); font-size: 1.02rem; font-weight: 600; color: var(--text); }
        .pay-wait-sub { font-size: .85rem; color: var(--text-3); max-width: 380px; line-height: 1.5; }
        .pay-wait-actions { display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; margin-top: 6px; }
        .pay-wait-actions .btn-sm { padding: 9px 16px; border-radius: 8px; font-size: .82rem; font-weight: 600; cursor: pointer; border: 1.5px solid var(--border); background: var(--bg); color: var(--text-2); }
        .pay-wait-actions .btn-sm.primary { background: var(--accent, #173dff); border-color: transparent; color: #fff; }
        .pay-wait-fallback { font-size: .8rem; color: var(--text-3); margin-top: 4px; }
        .pay-wait-fallback a { color: var(--accent, #173dff); font-weight: 600; }

        /* MODAL RÉSULTAT */
        .result-box { background: var(--surface); border-radius: var(--radius); width: 100%; max-width: 420px; padding: 38px 32px; text-align: center; box-shadow: var(--shadow-lg); animation: popUp .22s ease; }
        .result-icon-wrap { width: 68px; height: 68px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; }
        .result-icon-wrap.success { background: var(--success-soft); }
        .result-icon-wrap.error { background: var(--danger-soft); }
        .result-icon-wrap.pending { background: var(--pending-soft); }
        .result-icon-wrap svg { width: 30px; height: 30px; stroke: currentColor; fill: none; stroke-width: 2.5; }
        .result-icon-wrap.success svg { stroke: var(--success); }
        .result-icon-wrap.error svg { stroke: var(--danger); }
        .result-icon-wrap.pending svg { stroke: var(--pending); }
        .result-title { font-family: var(--font-display); font-size: 1.45rem; font-weight: 400; color: var(--text); margin-bottom: 10px; }
        .result-text { font-size: .88rem; color: var(--text-2); line-height: 1.65; margin-bottom: 26px; }
        .result-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn-res { display: inline-flex; align-items: center; gap: 7px; padding: 11px 24px; border-radius:8px; font-family: var(--font-display); font-size: .85rem; font-weight: 600; cursor: pointer; transition: var(--transition); text-decoration: none; border: none; }
        .btn-res.primary { background: var(--grad); color: #fff; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .btn-res.primary:hover { transform:none; }
        .btn-res.secondary { background: var(--bg); border: 1.5px solid var(--border); color: var(--text-2); }
        .btn-res.secondary:hover { border-color: var(--primary); color: var(--primary); }
        .btn-res svg { width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2.5; }

        /* SPINNERS */
        .spin { width: 18px; height: 18px; border-radius: 50%; border: 3px solid rgba(255,255,255,.35); border-top-color: #fff; animation: rotate .65s linear infinite; display: inline-block; flex-shrink: 0; }
        .spin-dark { width: 36px; height: 36px; border-radius: 50%; border: 4px solid rgba(23,61,255,.2); border-top-color: var(--primary); animation: rotate .65s linear infinite; display: block; margin: 0 auto; }
        @keyframes rotate { to { transform: rotate(360deg); } }

        /* ── LOGOUT MODAL (uniforme sur tout le site) ── */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(18,17,42,.6); backdrop-filter: blur(5px); z-index: 9999; align-items: center; justify-content: center; }
        .modal-overlay.open { display: flex; animation: fadeInLM .2s ease; }
        @keyframes fadeInLM { from{opacity:0} to{opacity:1} }
        .modal-box { background: var(--surface); border-radius: var(--radius); padding: 36px 32px; max-width: 400px; width: calc(100% - 32px); text-align: center; box-shadow: var(--shadow-lg); animation: popUpLM .25s ease; }
        @keyframes popUpLM { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
        .modal-icon { width: 60px; height: 60px; border-radius: 18px; background: rgba(220,38,38,.08); display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; }
        .modal-icon svg { width: 26px; height: 26px; stroke: #dc2626; fill: none; }
        .modal-title { font-family: var(--font-display); font-size: 1.4rem; font-weight: 600; color: var(--text); margin-bottom: 8px; }
        .modal-sub { font-size: .88rem; color: var(--text-2); line-height: 1.65; margin-bottom: 24px; }
        .modal-actions { display: flex; gap: 10px; }
        .modal-actions .btn-sm { flex: 1; justify-content: center; }
        .btn-sm { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius:8px; font-size: .8rem; font-weight: 600; transition: var(--transition); text-decoration: none; cursor: pointer; border: none; white-space: nowrap; }
        .btn-sm.outline { background: var(--bg); border: 1.5px solid var(--border); color: var(--text-2); }
        .btn-sm.outline:hover { border-color: var(--primary); color: var(--primary); }
        .btn-sm.danger { background: #dc2626; color: #fff; }
        .btn-sm.danger:hover { background: #b91c1c; transform:none; }
        .btn-sm svg { width: 13px; height: 13px; }

        /* OVERLAY SIDEBAR MOBILE */
        
        

        /* ══════════════════════════════════
           RESPONSIVE
        ══════════════════════════════════ */
        @media (max-width: 1024px) {
    .topbar { left: 0; right: 0; }
            
            
            .main { margin-left: 0; }
            
            .content { padding: 22px 18px; }
            .topbar { padding: 0 18px; }
        }
        @media (max-width: 768px) {
            .plan-recap-card { flex-direction: column; align-items: flex-start; gap: 14px; padding: 20px; }
            .plan-recap-icon { width: 48px; height: 48px; }
            .plan-recap-price { font-size: 1.5rem; }
            .user-info-grid { grid-template-columns: 1fr 1fr; }
            .action-box { padding: 20px; }
        }
        @media (max-width: 560px) {
            .content { padding: 14px; }
            .topbar { padding: 0 14px; }
            .topbar-title { font-size: 1.05rem; }
            .btn-back span { display: none; }
            .plan-recap-card { padding: 16px; }
            .user-info-grid { grid-template-columns: 1fr; }
            .action-box { padding: 16px; }
            .btn-pay { padding: 13px 28px; font-size: .92rem; min-width: 180px; }
            .result-box { padding: 28px 18px; }
            .result-title { font-size: 1.2rem; }
        }
        @media (max-width: 380px) {
            .plan-recap-name { font-size: 1.1rem; }
            .btn-pay { width: 100%; }
            .result-actions { flex-direction: column; }
            .btn-res { justify-content: center; }
        }
    





        /* ── Récapitulatif sobre (D-035, comme le CV Studio) ── */
        .recap { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 22px 24px; margin-bottom: 20px; }
        .recap-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; }
        .recap-kicker { font-size: .78rem; font-weight: 500; color: var(--text-3); margin-bottom: 2px; }
        .recap-nom { font-size: 1.15rem; font-weight: 600; color: var(--text); }
        .recap-prix { text-align: right; display: flex; flex-direction: column; gap: 2px; }
        .recap-montant { font-size: 1.15rem; font-weight: 600; color: var(--text); font-variant-numeric: tabular-nums; }
        .recap-duree { font-size: .78rem; color: var(--text-3); }
        .recap-liste { list-style: none; margin: 16px 0 0; padding: 14px 0 0; border-top: 1px solid var(--border); display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 7px 20px; }
        .recap-liste li { position: relative; padding-left: 18px; font-size: .86rem; color: var(--text-2); line-height: 1.45; }
        .recap-liste li::before { content: ""; position: absolute; left: 2px; top: .38em; width: 8px; height: 4px; border-left: 1.5px solid var(--text-3); border-bottom: 1.5px solid var(--text-3); transform: rotate(-45deg); }
        .recap-total { display: flex; justify-content: space-between; align-items: baseline; margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border); font-size: .9rem; color: var(--text-2); }
        .recap-total strong { font-size: 1rem; font-weight: 600; color: var(--text); font-variant-numeric: tabular-nums; }
        .user-info-card, .action-box { border-width: 1px !important; border-radius: 12px; box-shadow: none !important; }
        .user-info-title, .box-title { font-family: inherit; font-weight: 600; font-size: .98rem; }
        .user-info-title svg, .box-title svg { display: none; }
        .user-info-label { font-size: .76rem; font-weight: 500; }
        .user-info-value { font-weight: 500; color: var(--text); }
        .btn-pay { background: var(--primary) !important; box-shadow: none !important; font-family: inherit; font-weight: 600; border-radius: 8px; }
        .btn-pay:hover { filter: brightness(1.06); }
        @media (max-width: 560px) { .recap { padding: 16px; } .recap-prix { text-align: left; } }
</style>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-checkout.css?v=<?= (int) @filemtime(public_path('css/ph-checkout.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-checkout.js?v=<?= (int) @filemtime(public_path('js/ph-checkout.js')) ?>" defer></script>
</head>
<body>


<!-- ════════════════════════════════════
     SIDEBAR
════════════════════════════════════ -->
<?php include resource_path('views/user/partials/sidebar.php'); ?>

<!-- ════════════════════════════════════
     MAIN
════════════════════════════════════ -->
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <div>
                <div class="topbar-title">Paiement</div>
                <div class="topbar-breadcrumb">Accueil &rsaquo; Abonnement &rsaquo; Paiement</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                    <path d="M13.73 21a2 2 0 01-3.46 0"/>
                </svg>
                <?php $total_notif = ($nb_notifs_unread ?? 0) + ($nb_support_unread ?? 0); if ($total_notif > 0): ?>
                    <span class="notif-badge" id="notifBadge"><?= $total_notif > 99 ? '99+' : $total_notif ?></span>
                <?php else: ?>
                    <span class="notif-badge" id="notifBadge" style="display:none">0</span>
                <?php endif; ?>
            </a>
            <a class="btn-back" href="<?= BASE_PATH ?>/utilisateur/abonnement">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                <span>Retour</span>
            </a>
        </div>
    </header>

    <div class="content">
        <div class="page-inner">

            <!-- ── Récapitulatif de la commande (sobre, D-035 : pas de majuscules forcées, pas de pastilles ni d'icône en dégradé) ── -->
            <?php
                $recapNom = mb_convert_case(mb_strtolower((string) $plan['nom'], 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
                $recapAvantages = [];
                foreach (preg_split('/\s*[;\n]\s*/u', (string) ($plan['description'] ?? '')) as $av) {
                    $av = trim($av, " \t.·-");
                    if ($av !== '') { $recapAvantages[] = mb_strtoupper(mb_substr($av, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($av, 1, null, 'UTF-8'); }
                }
                if (isset($plan['nombre_portfolios_max'])) {
                    array_unshift($recapAvantages, (int) $plan['nombre_portfolios_max'] === 0 ? 'Portfolios illimités' : (int) $plan['nombre_portfolios_max'] . ' portfolio' . ((int) $plan['nombre_portfolios_max'] > 1 ? 's' : ''));
                }
                if (!empty($plan['prix_creation_portfolio']) && (float) $plan['prix_creation_portfolio'] == 0) { $recapAvantages[] = 'Création gratuite'; }
                $recapDuree = !empty($plan['duree_jours']) ? 'pour ' . (int) $plan['duree_jours'] . ' jours' : 'sans limite de durée';
            ?>
            <div class="recap">
                <div class="recap-head">
                    <div>
                        <div class="recap-kicker">Abonnement</div>
                        <div class="recap-nom">Formule <?= htmlspecialchars($recapNom) ?></div>
                    </div>
                    <div class="recap-prix">
                        <span class="recap-montant"><?= number_format($planPrix, 0, ',', ' ') ?> <?= htmlspecialchars($plan['devise'] ?? 'FCFA') ?></span>
                        <span class="recap-duree"><?= $recapDuree ?></span>
                    </div>
                </div>
                <?php if ($recapAvantages): ?>
                <ul class="recap-liste">
                    <?php foreach ($recapAvantages as $av): ?>
                    <li><?= htmlspecialchars($av) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <div class="recap-total">
                    <span>Total à payer</span>
                    <strong><?= number_format($planPrix, 0, ',', ' ') ?> <?= htmlspecialchars($plan['devise'] ?? 'FCFA') ?></strong>
                </div>
            </div>

            <!-- ── Informations de facturation (données utilisateur) ── -->
            <div class="user-info-card">
                <div class="user-info-title">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                    Informations de facturation
                </div>
                <div class="user-info-grid">
                    <div class="user-info-item">
                        <span class="user-info-label">Prénom</span>
                        <span class="user-info-value <?= empty($firstName) ? 'empty' : '' ?>">
                            <?= !empty($firstName) ? htmlspecialchars($firstName) : 'Non renseigné' ?>
                        </span>
                    </div>
                    <div class="user-info-item">
                        <span class="user-info-label">Nom</span>
                        <span class="user-info-value <?= empty($lastName) ? 'empty' : '' ?>">
                            <?= !empty($lastName) ? htmlspecialchars($lastName) : 'Non renseigné' ?>
                        </span>
                    </div>
                    <div class="user-info-item">
                        <span class="user-info-label">Adresse e-mail</span>
                        <span class="user-info-value <?= empty($email) ? 'empty' : '' ?>">
                            <?= !empty($email) ? htmlspecialchars($email) : 'Non renseigné' ?>
                        </span>
                    </div>
                    <?php if (!empty($phone)): ?>
                    <div class="user-info-item">
                        <span class="user-info-label">Téléphone</span>
                        <span class="user-info-value"><?= htmlspecialchars($phone) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($country)): ?>
                    <div class="user-info-item">
                        <span class="user-info-label">Pays</span>
                        <span class="user-info-value"><?= htmlspecialchars($country) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ── Zone d'action ──────────────────────────────────── -->

            <?php if (isset($activationError)): ?>
            <!-- Erreur d'activation plan gratuit -->
            <div class="action-box error-box">
                <div class="box-title err">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="15" y1="9" x2="9" y2="15"/>
                        <line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                    Erreur d'activation
                </div>
                <div class="info-banner red">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="8" x2="12" y2="12"/>
                        <line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                    <span><?= $activationError ?></span>
                </div>
                <div class="action-center">
                    <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="btn-pay" style="text-decoration:none">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                            <polyline points="15 18 9 12 15 6"/>
                        </svg>
                        Retour aux abonnements
                    </a>
                </div>
            </div>

            <?php elseif (!$isFree): ?>
            <!-- Plan payant -->
            <div class="action-box pay-box">
                <?php if (!$activeMoyen): ?>
                    <div class="no-pay-alert">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <div>
                            <strong>Paiement temporairement indisponible</strong><br>
                            Aucun moyen de paiement n'est actif pour le moment. Veuillez réessayer ultérieurement ou contacter le support.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="box-title pay">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                            <rect x="1" y="4" width="22" height="16" rx="2"/>
                            <line x1="1" y1="10" x2="23" y2="10"/>
                        </svg>
                        Finaliser votre souscription
                    </div>
                    <p class="box-sub">
                        En cliquant ci-dessous, une fenêtre sécurisée s'ouvrira pour effectuer votre paiement.
                        La formule <strong><?= htmlspecialchars($recapNom ?? $plan['nom']) ?></strong> sera activée
                        automatiquement dès confirmation du paiement.
                    </p>
                    <div class="action-center">
                        <button class="btn-pay" id="btnPay" onclick="openPaymentPopup()">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <rect x="1" y="4" width="22" height="16" rx="2"/>
                                <line x1="1" y1="10" x2="23" y2="10"/>
                            </svg>
                            Passer au paiement
                        </button>
                        <div class="status-msg" id="pollMsg"></div>
                        <div class="secure-note">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <rect x="3" y="11" width="18" height="11" rx="2"/>
                                <path d="M7 11V7a5 5 0 0110 0v4"/>
                            </svg>
                            Paiement 100 % sécurisé
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div><!-- /.page-inner -->
    </div><!-- /.content -->
</div><!-- /.main -->

<!-- ════════════════════════════════════
     MODAL IFRAME PAIEMENT
════════════════════════════════════ -->
<div class="modal-bg" id="payModal" onclick="handleBgClick(event)">
    <div class="modal-frame">
        <div class="modal-frame-header">
            <div class="modal-frame-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <rect x="1" y="4" width="22" height="16" rx="2"/>
                    <line x1="1" y1="10" x2="23" y2="10"/>
                </svg>
                Paiement sécurisé — <?= htmlspecialchars($plan['nom']) ?>
            </div>
            <button class="modal-frame-close" onclick="closePayModal()" title="Fermer et vérifier le statut"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
        </div>
        <div class="pay-wait" id="payWait">
            <div class="pay-wait-spinner"></div>
            <div class="pay-wait-title">Fenêtre de paiement ouverte</div>
            <div class="pay-wait-sub">Terminez votre paiement (carte bancaire, Mobile Money…) dans la nouvelle fenêtre. Cette page se met à jour automatiquement dès la confirmation.</div>
            <div class="pay-wait-actions">
                <button type="button" class="btn-sm" onclick="reopenPaymentWindow()">Rouvrir la fenêtre</button>
                <button type="button" class="btn-sm primary" onclick="manualCheckPayment()">J'ai terminé mon paiement</button>
            </div>
            <div class="pay-wait-fallback" id="payWaitFallback" style="display:none"></div>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════
     MODAL RÉSULTAT
════════════════════════════════════ -->
<div class="modal-bg" id="resultModal">
    <div class="result-box" id="resultBox"></div>
</div>

<!-- ════════════════════════════════════
     MODAL LOGOUT
════════════════════════════════════ -->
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
            <button onclick="closeLogoutModal()" class="btn-sm outline">Annuler</button>
            <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a>
        </div>
    </div>
</div>

<script>
const BASE     = '<?= BASE_PATH ?>';
const PLAN_ID  = <?= (int)$planId ?>;
const PLAN_NOM = '<?= addslashes(htmlspecialchars($plan['nom'])) ?>';
const IS_PAYMENT_RETURN = <?= $paymentReturn ? 'true' : 'false' ?>;
const RETURN_REF        = '<?= addslashes(htmlspecialchars($transactionRef)) ?>';
const DIRECT_STATUS     = '<?= addslashes(htmlspecialchars($directPaymentStatus)) ?>';

let transactionRef  = null;
let pollingTimer    = null;
let pollingAttempts = 0;
let emailVerificationRequired = false;
const MAX_ATTEMPTS  = 36;
let paymentWindow    = null;
let checkoutUrl      = null;
let popupWatchTimer  = null;

/* ── Sidebar ──────────────────────────────────────────────── */



/* ── Logout modal ─────────────────────────────────────────── */
function openLogoutModal()  { document.getElementById('logoutModal').classList.add('open'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('open'); }
document.getElementById('logoutModal').addEventListener('click', function(e){ if(e.target===this) closeLogoutModal(); });
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeLogoutModal(); });

/* ── Réinitialiser bouton paiement ────────────────────────── */
function resetPayBtn() {
    const btn = document.getElementById('btnPay');
    if (!btn) return;
    btn.disabled = false;
    btn.innerHTML = `
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:18px;height:18px">
            <rect x="1" y="4" width="22" height="16" rx="2"/>
            <line x1="1" y1="10" x2="23" y2="10"/>
        </svg>
        Passer au paiement`;
}


/* ── Mobile : paiement dans le même onglet ────────────────────
   Sur téléphone, window.open() appelé après un await (donc hors du geste
   tactile) est bloqué ou ouvert en arrière-plan : le modal restait sur le
   spinner et le formulaire Moneroo n'apparaissait jamais. On redirige donc
   l'onglet courant ; Moneroo revient sur la route /retour déjà gérée. */
function isMobileCheckout() {
    const ua = navigator.userAgent || '';
    if (/Android|iPhone|iPad|iPod|Mobile|Opera Mini|IEMobile/i.test(ua)) return true;
    if (navigator.maxTouchPoints > 1 && /Macintosh/.test(ua)) return true; // iPadOS
    return !!(window.matchMedia && window.matchMedia('(max-width: 768px)').matches
           && window.matchMedia('(pointer: coarse)').matches);
}
window.addEventListener('pageshow', function (e) {
    // Retour arrière depuis la page de paiement (cache navigateur) : réactive le bouton
    if (e.persisted && typeof resetPayBtn === 'function') resetPayBtn();
});

/* ── Ouverture popup paiement ─────────────────────────────── */
async function openPaymentPopup() {
    const btn = document.getElementById('btnPay');
    btn.disabled = true;
    btn.innerHTML = '<span class="spin"></span> Initialisation…';

    try {
        const res  = await fetch(BASE + '/utilisateur/paiement/init', {
            method : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body   : JSON.stringify({ plan_id: PLAN_ID }),
        });
        const data = await res.json();

        if (!data.success) {
            showResultError(data.message || "Impossible d'initialiser le paiement.");
            resetPayBtn();
            return;
        }

        transactionRef = data.transaction_ref;
        checkoutUrl    = data.checkout_url;

        if (isMobileCheckout()) {
            window.location.href = checkoutUrl;
            return;
        }

        // ── Ouvre la page de paiement Moneroo dans une VRAIE fenêtre (pas une iframe) :
        // l'authentification 3-D Secure d'un paiement par carte bancaire est bloquée par
        // les banques quand elle est chargée dans une iframe (X-Frame-Options), ce qui
        // empêchait spécifiquement les paiements par carte d'aboutir. Le Mobile Money
        // n'a pas cette étape de redirection, d'où le fait qu'il semblait fonctionner.
        openCheckoutWindow(checkoutUrl);

        document.getElementById('payModal').classList.add('open');
        document.getElementById('payWaitFallback').style.display = 'none';

        setTimeout(startPolling, 10000);

    } catch (err) {
        showResultError('Erreur réseau. Veuillez réessayer.');
        resetPayBtn();
    }
}

/* ── Ouvre / rouvre la fenêtre de paiement externe ─────────── */
function openCheckoutWindow(url) {
    paymentWindow = window.open(url, 'monerooCheckout', 'width=480,height=760,noopener=0');
    const fallback = document.getElementById('payWaitFallback');
    if (!paymentWindow) {
        fallback.innerHTML = "Votre navigateur a bloqué la fenêtre de paiement. Autorisez les pop-ups pour ce site, ou <a href=\"" + url + "\" target=\"_blank\" rel=\"noopener\">cliquez ici pour payer</a>.";
        fallback.style.display = '';
        return;
    }
    fallback.style.display = 'none';
    clearInterval(popupWatchTimer);
    popupWatchTimer = setInterval(() => {
        if (paymentWindow && paymentWindow.closed) {
            clearInterval(popupWatchTimer);
            popupWatchTimer = null;
            manualCheckPayment();
        }
    }, 1000);
}
function reopenPaymentWindow() {
    if (!checkoutUrl) return;
    openCheckoutWindow(checkoutUrl);
}

/* ── Vérification manuelle déclenchée par l'utilisateur ────── */
async function manualCheckPayment() {
    const pollMsg = document.getElementById('pollMsg');
    if (pollMsg) pollMsg.textContent = 'Vérification de votre paiement…';
    const status = await callVerify();
    if (pollMsg) pollMsg.textContent = '';
    if (status === 'success' || status === 'failed') {
        stopPolling();
        clearInterval(popupWatchTimer);
        popupWatchTimer = null;
        if (paymentWindow && !paymentWindow.closed) paymentWindow.close();
        document.getElementById('payModal').classList.remove('open');
        if (status === 'success') showResultSuccess();
        else showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
    } else if (pollMsg) {
        pollMsg.textContent = 'Paiement en attente — terminez-le dans la fenêtre de paiement.';
    }
}

/* ── Fermer le modal de paiement ─────────────────────────── */
async function closePayModal() {
    stopPolling();
    clearInterval(popupWatchTimer);
    popupWatchTimer = null;
    document.getElementById('payModal').classList.remove('open');
    if (paymentWindow && !paymentWindow.closed) paymentWindow.close();
    if (!transactionRef) return;

    const pollMsg = document.getElementById('pollMsg');
    if (pollMsg) pollMsg.textContent = 'Vérification de votre paiement…';
    const status = await callVerify();
    if (pollMsg) pollMsg.textContent = '';

    if (status === 'success')     showResultSuccess();
    else if (status === 'failed') showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
    else                          showResultPending();
}

function handleBgClick(e) {
    if (e.target === document.getElementById('payModal')) closePayModal();
}

/* ── Polling ──────────────────────────────────────────────── */
function startPolling() {
    if (pollingTimer || !transactionRef) return;
    pollingAttempts = 0;
    pollingTimer = setInterval(async () => {
        pollingAttempts++;
        const status = await callVerify();
        handleVerifyResult(status);
        if (pollingAttempts >= MAX_ATTEMPTS) stopPolling();
    }, 5000);
}

function stopPolling() {
    clearInterval(pollingTimer);
    pollingTimer    = null;
    pollingAttempts = 0;
    const pollMsg = document.getElementById('pollMsg');
    if (pollMsg) pollMsg.textContent = '';
}

function handleVerifyResult(status) {
    if (status === 'success' || status === 'failed') {
        stopPolling();
        clearInterval(popupWatchTimer);
        popupWatchTimer = null;
        document.getElementById('payModal').classList.remove('open');
        if (paymentWindow && !paymentWindow.closed) paymentWindow.close();
        if (status === 'success') showResultSuccess();
        else showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
    }
}

/* ── Appel API verify ─────────────────────────────────────── */
async function callVerify() {
    if (!transactionRef) return null;
    try {
        const res  = await fetch(BASE + '/utilisateur/paiement/verify', {
            method : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body   : JSON.stringify({ transaction_ref: transactionRef, plan_id: PLAN_ID }),
        });
        const data = await res.json();
        if (!data.success) {
            console.warn('API verify returned error:', data.message);
            return null;
        }
        emailVerificationRequired = !!data.email_verification_required;
        return data.payment_status;
    } catch (err) {
        console.error('Erreur lors de la vérification:', err);
        return null;
    }
}

/* ── Affichage résultats ──────────────────────────────────── */
function showResultSuccess() {
    if (emailVerificationRequired) {
        // Le paiement est bien confirmé, mais l'email du compte (créé lors
        // de l'inscription avec ce plan payant) n'est pas encore vérifié :
        // un code a été envoyé, il faut le confirmer avant de continuer.
        document.getElementById('resultBox').innerHTML = `
            <div class="result-icon-wrap success">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <div class="result-title">Paiement confirmé !</div>
            <p class="result-text">
                Votre abonnement <strong>${PLAN_NOM}</strong> est désormais actif.<br>
                Dernière étape : un code de vérification vient d'être envoyé à votre email,
                confirmez-le pour accéder à votre tableau de bord.
            </p>
            <div class="result-actions">
                <a href="${BASE}/verify-email" class="btn-res primary">
                    <svg viewBox="0 0 24 24"><path d="M22 13V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h9"/><path d="m2 6 10 7 10-7"/></svg>
                    Vérifier mon email
                </a>
            </div>`;
        document.getElementById('resultModal').classList.add('open');
        setTimeout(() => { window.location.href = BASE + '/verify-email'; }, 2500);
        return;
    }

    document.getElementById('resultBox').innerHTML = `
        <div class="result-icon-wrap success">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div class="result-title">Paiement confirmé !</div>
        <p class="result-text">
            Votre abonnement <strong>${PLAN_NOM}</strong> est désormais actif.<br>
            Merci pour votre confiance.
        </p>
        <div class="result-actions">
            <a href="${BASE}/utilisateur/dashboard" class="btn-res primary">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                Tableau de bord
            </a>
            <a href="${BASE}/utilisateur/transactions" class="btn-res secondary">
                <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Mes transactions
            </a>
        </div>`;
    document.getElementById('resultModal').classList.add('open');
}

function showResultError(msg) {
    document.getElementById('resultBox').innerHTML = `
        <div class="result-icon-wrap error">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        </div>
        <div class="result-title">Paiement non abouti</div>
        <p class="result-text">${msg}</p>
        <div class="result-actions">
            <button onclick="closeResultModal()" class="btn-res primary">
                <svg viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-5"/></svg>
                Réessayer
            </button>
            <a href="${BASE}/utilisateur/abonnement" class="btn-res secondary">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                Retour
            </a>
        </div>`;
    document.getElementById('resultModal').classList.add('open');
}

function showResultPending() {
    document.getElementById('resultBox').innerHTML = `
        <div class="result-icon-wrap pending">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div class="result-title">Paiement en cours</div>
        <p class="result-text">
            Votre paiement est en cours de traitement. Si vous avez complété le paiement,
            veuillez patienter quelques instants ou cliquer sur "Vérifier à nouveau".<br><br>
            Vous pouvez également consulter votre <strong>historique de transactions</strong>.
        </p>
        <div class="result-actions">
            <button onclick="retryVerify()" class="btn-res primary">
                <svg viewBox="0 0 24 24"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-5"/></svg>
                Vérifier à nouveau
            </button>
            <a href="${BASE}/utilisateur/transactions" class="btn-res secondary">
                <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                Mes transactions
            </a>
        </div>`;
    document.getElementById('resultModal').classList.add('open');
}

async function retryVerify() {
    document.getElementById('resultBox').innerHTML = `
        <div style="padding:30px 20px;text-align:center">
            <span class="spin-dark"></span>
            <p style="margin-top:16px;color:var(--text-3);font-size:.88rem">Vérification en cours…</p>
        </div>`;
    const status = await callVerify();
    if (status === 'success')     showResultSuccess();
    else if (status === 'failed') showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
    else                          showResultPending();
}

function closeResultModal() {
    document.getElementById('resultModal').classList.remove('open');
    transactionRef = null;
}

/* ── Retour depuis Moneroo (supporte les deux formats) ─────── */
document.addEventListener('DOMContentLoaded', async () => {
    // Si on est en retour de paiement ET qu'on a une référence
    if (IS_PAYMENT_RETURN && RETURN_REF) {
        transactionRef = RETURN_REF;
        
        // Nettoyer l'URL pour éviter les rechargements intempestifs
        const cleanUrl = BASE + '/utilisateur/paiement/' + PLAN_ID;
        history.replaceState(null, '', cleanUrl);
        
        const pollMsg = document.getElementById('pollMsg');
        if (pollMsg) pollMsg.textContent = 'Vérification de votre paiement…';
        
        // Si le statut est déjà "success" dans l'URL, afficher un message optimiste
        if (DIRECT_STATUS === 'success') {
            if (pollMsg) pollMsg.textContent = 'Paiement reçu ! Vérification en cours…';
        }
        
        const status = await callVerify();
        if (pollMsg) pollMsg.textContent = '';
        
        if (status === 'success') {
            showResultSuccess();
        } else if (status === 'failed') {
            showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
        } else {
            // En cas de statut pending mais avec DIRECT_STATUS = success, on attend un peu
            if (DIRECT_STATUS === 'success') {
                showResultPending();
                // Relancer une vérification après 3 secondes
                setTimeout(async () => {
                    const retryStatus = await callVerify();
                    if (retryStatus === 'success') {
                        closeResultModal();
                        showResultSuccess();
                    }
                }, 3000);
            } else {
                showResultPending();
            }
        }
    }
});

/* ── Focus : vérification silencieuse ────────────────────── */
window.addEventListener('focus', async () => {
    if (!transactionRef) return;
    if (document.getElementById('resultModal').classList.contains('open')) return;
    if (document.getElementById('payModal').classList.contains('open')) return;
    const status = await callVerify();
    if (status === 'success') showResultSuccess();
});

/* ── Fermeture au clavier ─────────────────────────────────── */
document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    closePayModal();
    closeResultModal();
    closeLogoutModal();
});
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