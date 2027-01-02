<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publier mon portfolio — <?= htmlspecialchars(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
    <style>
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
            --text-3: #64708a;
            --border: rgba(0,0,0,.07);
            --success: #047857;
            --success-soft: rgba(6,214,160,.12);
            --danger: #ef233c;
            --danger-soft: rgba(239,35,60,.10);
            --warning: #b45309;
            --warning-soft: rgba(248,150,30,.12);
            --pending: #173dff;
            --pending-soft: rgba(23,61,255,.12);
            --shadow: 0 4px 24px rgba(23,61,255,.11);
            --shadow-lg: 0 20px 60px rgba(23,61,255,.18);
            --radius: 18px;
            --radius-sm: 11px;
            --sidebar-w: 16.75rem;
            --header-h: 4.25rem;
            --font-display: 'Instrument Serif', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
            --ease: cubic-bezier(.4,0,.2,1);
            --transition: all .25s var(--ease);
        }

        body { font-family: var(--font-body); background: var(--bg); color: var(--text); min-height: 100vh; display: flex; overflow-x: hidden; }
        a { text-decoration: none; color: inherit; }
        button { cursor: pointer; border: none; background: none; font-family: var(--font-body); }
        ::-webkit-scrollbar { width: .25rem; }
        ::-webkit-scrollbar-thumb { background: rgba(23,61,255,.2); border-radius: 10px; }

        /* ── SIDEBAR ── */
        
        
        
        
        
        

        
        
        
        
        
        
        
        

        
        
        
        
        
        
        
        

        
        
        
        

        /* ── MAIN ── */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh;  padding-top: var(--header-h);}
        .topbar { height: var(--header-h); background: rgba(244,243,255,.94); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px); border-bottom: 1px solid rgba(23,61,255,.1); display: flex; align-items: center; justify-content: space-between; padding: 0 2rem; position: fixed; top: 0; left: var(--sidebar-w); right: 0; z-index: 100; }
        .topbar-left { display: flex; align-items: center; gap: .875rem; }
        .topbar-right { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
        .topbar-btn { width: 2.5rem; height: 2.5rem; border-radius: .6875rem; background: var(--bg-card); border: 1px solid rgba(23,61,255,.12); display: flex; align-items: center; justify-content: center; color: var(--text-2); transition: var(--transition); position: relative; text-decoration: none; cursor: pointer; }
        .topbar-btn:hover { background: var(--grad-soft); border-color: var(--border); color:var(--accent-texte, var(--accent)); }
        .topbar-btn svg { width: 1.125rem; height: 1.125rem; }
        .notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.5rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
        .topbar-title { font-family: var(--font-display); font-size: 1.25rem; font-weight: 400; color: var(--text); line-height: 1; }
        .topbar-breadcrumb { font-size: .875rem; color: var(--text-3); margin-top: .1875rem; }
        .btn-back { display: inline-flex; align-items: center; gap: .4375rem; padding: .5625rem 1.125rem; border-radius:.5rem; background: var(--surface); border: 1.5px solid var(--border); font-size: .875rem; font-weight: 600; color: var(--text-2); transition: var(--transition); }
        .btn-back:hover { border-color: var(--primary); color:var(--accent-texte, var(--primary)); }
        .btn-back svg { width: .875rem; height: .875rem; stroke: currentColor; fill: none; stroke-width: 2.5; }
        
        

        /* ── CONTENT ── */
        .content { padding: 2rem; flex: 1; }
        .page-inner { max-width: 51.25rem; margin: 0 auto; }

        /* PORTFOLIO CARD */
        .portfolio-card { background: var(--surface); border-radius: var(--radius); border: 1.5px solid var(--border); padding: 1.625rem 1.75rem; box-shadow: var(--shadow); display: flex; align-items: center; gap: 1.25rem; margin-bottom: 1.5rem; }
        .pf-icon { width: 3.625rem; height: 3.625rem; border-radius: .9375rem; background: var(--grad); display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .pf-icon svg { width: 1.625rem; height: 1.625rem; stroke: #fff; fill: none; stroke-width: 2; }
        .pf-name { font-family: var(--font-display); font-size: 1.3rem; font-weight: 400; color: var(--text); }
        .pf-role { font-size: .875rem; color: var(--text-3); margin-top: .25rem; }
        .pf-slug { font-size: .875rem; color:var(--accent-texte, var(--primary)); font-weight: 600; margin-top: .375rem; display: flex; align-items: center; gap: .3125rem; word-break: break-all; }
        .pf-slug svg { width: .75rem; height: .75rem; stroke: currentColor; fill: none; stroke-width: 2; flex-shrink: 0; }
        .pf-price { font-size: 1.75rem; font-weight: 600; color:var(--accent-texte, var(--primary)); margin-top: .5rem; }
        .pf-price small { font-size: .88rem; font-weight: 500; color: var(--text-3); }

        /* ALREADY PAID */
        .already-paid-banner { display: flex; align-items: flex-start; gap: .875rem; background: var(--success-soft); border: 1.5px solid var(--success); border-radius: var(--radius-sm); padding: 1.25rem 1.375rem; margin-bottom: 1.5rem; }
        .already-paid-banner svg { width: 1.375rem; height: 1.375rem; stroke: var(--success); fill: none; stroke-width: 2; flex-shrink: 0; margin-top: .125rem; }
        .ap-strong { color: #065f46; display: block; font-family: var(--font-display); font-size: .95rem; font-weight: 600; margin-bottom: .25rem; }
        .ap-text { font-size: .875rem; color: #065f46; line-height: 1.6; }
        .btn-view-portfolio { display: inline-flex; align-items: center; gap: .4375rem; padding: .5625rem 1.25rem; border-radius:.5rem; background: var(--success); color: #fff; font-size: .875rem; font-weight: 600; text-decoration: none; margin-top: .75rem; transition: var(--transition); box-shadow: 0 4px 14px rgba(6,214,160,.3); }
        .btn-view-portfolio:hover { transform:none; box-shadow: 0 8px 20px rgba(6,214,160,.4); }
        .btn-view-portfolio svg { width: .875rem; height: .875rem; stroke: currentColor; fill: none; stroke-width: 2; }

        /* BILLING INFO */
        .user-info-card { background: var(--surface); border-radius: var(--radius); border: 1.5px solid var(--border); padding: 1.25rem 1.5rem; box-shadow: var(--shadow); margin-bottom: 1.5rem; }
        .user-info-title { font-family: var(--font-display); font-size: .95rem; font-weight: 400; color: var(--text); margin-bottom: .875rem; display: flex; align-items: center; gap: .5rem; }
        .user-info-title svg { width: 1rem; height: 1rem; stroke: var(--primary); fill: none; stroke-width: 2; }
        .user-info-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(12.5rem, 1fr)); gap: .75rem; }
        .user-info-item { display: flex; flex-direction: column; gap: .1875rem; }
        .user-info-label { font-size: .875rem; font-weight: 600; text-transform:none; letter-spacing:0; color: var(--text-3); }
        .user-info-value { font-size: .88rem; font-weight: 600; color: var(--text-2); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-info-value.empty { color: var(--text-3); font-weight: 400; }

        /* PAY BOX */
        .pay-box { background: var(--surface); border-radius: var(--radius); border: 1.5px solid var(--border); padding: 1.75rem; box-shadow: var(--shadow); }
        .box-title { font-family: var(--font-display); font-size: 1.05rem; font-weight: 400; color: var(--text); margin-bottom: .375rem; display: flex; align-items: center; gap: .5625rem; }
        .box-title svg { width: 1.125rem; height: 1.125rem; fill: none; stroke: var(--primary); stroke-width: 2; }
        .box-sub { font-size: .875rem; color: var(--text-3); margin-bottom: 1.375rem; line-height: 1.65; }

        .price-summary { background: var(--grad-soft); border: 1px solid rgba(23,61,255,.2); border-radius: var(--radius-sm); padding: 1rem 1.25rem; margin-bottom: 1.375rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; }
        .price-summary-label { font-size: .875rem; color: var(--text-2); font-weight: 600; }
        .price-summary-amount { font-family: var(--font-display); font-size: 1.4rem; font-weight: 400; color:var(--accent-texte, var(--primary)); }
        .price-summary-amount small { font-size: .875rem; font-weight: 500; color: var(--text-3); }

        .info-banner { display: flex; align-items: center; gap: .625rem; border-radius: var(--radius-sm); padding: .75rem 1rem; font-size: .875rem; margin-bottom: 1.375rem; }
        .info-banner.purple { background: var(--grad-soft); border: 1px solid rgba(23,61,255,.2); color: var(--text-2); }
        .info-banner svg { width: 1rem; height: 1rem; fill: none; stroke-width: 2; flex-shrink: 0; stroke: var(--primary); }

        .mode-badge-sandbox { display: inline-flex; background: var(--warning-soft); color: var(--warning); font-size: .875rem; font-weight: 600; padding: .125rem .5625rem; border-radius: .375rem; text-transform:none; letter-spacing:0; }
        .mode-badge-live { display: inline-flex; background: var(--success-soft); color: var(--success); font-size: .875rem; font-weight: 600; padding: .125rem .5625rem; border-radius: .375rem; text-transform:none; letter-spacing:0; }

        .no-pay-alert { display: flex; align-items: flex-start; gap: .75rem; background: var(--warning-soft); border: 1px solid var(--warning); border-radius: var(--radius-sm); padding: 1rem 1.125rem; font-size: .88rem; color: #7a5200; }
        .no-pay-alert svg { width: 1.25rem; height: 1.25rem; stroke: var(--warning); fill: none; stroke-width: 2; flex-shrink: 0; margin-top: 1px; }

        .btn-pay { display: inline-flex; align-items: center; justify-content: center; gap: .625rem; background: var(--grad); color: #fff; border: none; padding: .9375rem 2.625rem; border-radius:.5rem; font-family: var(--font-display); font-size: 1rem; font-weight: 600; cursor: pointer; transition: var(--transition); box-shadow:0 1px 2px rgba(16,24,40,.08); min-width: 13.75rem; }
        .btn-pay:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .btn-pay:disabled { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-pay svg { width: 1.125rem; height: 1.125rem; stroke: currentColor; fill: none; stroke-width: 2.5; }

        .action-center { display: flex; flex-direction: column; align-items: center; gap: .625rem; margin-top: .25rem; }
        .secure-note { display: flex; align-items: center; gap: .375rem; font-size: .875rem; color: var(--text-3); }
        .secure-note svg { width: .8125rem; height: .8125rem; stroke: currentColor; fill: none; stroke-width: 2; }
        .status-msg { font-size: .875rem; color: var(--text-3); min-height: 1rem; text-align: center; }

        /* MODAL IFRAME */
        .modal-bg { position: fixed; inset: 0; background: rgba(15,20,40,.6); backdrop-filter: blur(5px); z-index: 500; display: none; align-items: center; justify-content: center; padding: 1.25rem; }
        .modal-bg.open { display: flex; }
        .modal-frame { background: var(--surface); border-radius: var(--radius); width: 100%; max-width: 33.75rem; overflow: hidden; box-shadow: var(--shadow-lg); animation: popUp .22s ease; display: flex; flex-direction: column; }
        @keyframes popUp { from { opacity: 0; transform: translateY(22px); } to { opacity: 1; transform: translateY(0); } }
        .modal-frame-header { padding: 1rem 1.375rem; background: var(--grad); display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
        .modal-frame-title { font-family: var(--font-display); font-size: .95rem; font-weight: 600; color: #fff; display: flex; align-items: center; gap: .5rem; }
        .modal-frame-title svg { width: 1rem; height: 1rem; stroke: #fff; fill: none; stroke-width: 2.5; }
        .modal-frame-close { width: 1.875rem; height: 1.875rem; border-radius: .4375rem; background: rgba(255,255,255,.15); border: none; cursor: pointer; color: #fff; font-size: 1.1rem; display: flex; align-items: center; justify-content: center; transition: background .18s; }
        .modal-frame-close:hover { background: rgba(255,255,255,.3); }
        /* MODAL PAIEMENT — fenêtre externe (pas d'iframe : le 3-D Secure carte bancaire
           refuse de s'afficher dans une iframe) */
        .pay-wait { padding: 2.5rem 1.875rem; display: flex; flex-direction: column; align-items: center; text-align: center; gap: .875rem; }
        .pay-wait-spinner { width: 2.875rem; height: 2.875rem; border-radius: 50%; border: 4px solid var(--border); border-top-color: var(--accent, #173dff); animation: payspin .8s linear infinite; }
        @keyframes payspin { to { transform: rotate(360deg); } }
        .pay-wait-title { font-family: var(--font-display); font-size: 1.02rem; font-weight: 600; color: var(--text); }
        .pay-wait-sub { font-size: .875rem; color: var(--text-3); max-width: 23.75rem; line-height: 1.5; }
        .pay-wait-fallback { font-size: .875rem; color: var(--text-3); margin-top: .25rem; }
        .pay-wait-fallback a { color:var(--accent-texte, var(--accent, #173dff)); font-weight: 600; }

        /* MODAL RÉSULTAT */
        .result-box { background: var(--surface); border-radius: var(--radius); width: 100%; max-width: 26.25rem; padding: 2.375rem 2rem; text-align: center; box-shadow: var(--shadow-lg); animation: popUp .22s ease; }
        .result-icon-wrap { width: 4.25rem; height: 4.25rem; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.125rem; }
        .result-icon-wrap.success { background: var(--success-soft); }
        .result-icon-wrap.error { background: var(--danger-soft); }
        .result-icon-wrap.pending { background: var(--pending-soft); }
        .result-icon-wrap svg { width: 1.875rem; height: 1.875rem; stroke: currentColor; fill: none; stroke-width: 2.5; }
        .result-icon-wrap.success svg { stroke: var(--success); }
        .result-icon-wrap.error svg { stroke: var(--danger); }
        .result-icon-wrap.pending svg { stroke: var(--pending); }
        .result-title { font-family: var(--font-display); font-size: 1.45rem; font-weight: 400; color: var(--text); margin-bottom: .625rem; }
        .result-text { font-size: .88rem; color: var(--text-2); line-height: 1.65; margin-bottom: 1.625rem; }
        .result-actions { display: flex; gap: .625rem; justify-content: center; flex-wrap: wrap; }
        .btn-res { display: inline-flex; align-items: center; gap: .4375rem; padding: .6875rem 1.5rem; border-radius:.5rem; font-family: var(--font-display); font-size: .875rem; font-weight: 600; cursor: pointer; transition: var(--transition); text-decoration: none; border: none; }
        .btn-res.primary { background: var(--grad); color: #fff; box-shadow:0 1px 2px rgba(16,24,40,.08); }
        .btn-res.primary:hover { transform:none; }
        .btn-res.secondary { background: var(--bg); border: 1.5px solid var(--border); color: var(--text-2); }
        .btn-res.secondary:hover { border-color: var(--primary); color:var(--accent-texte, var(--primary)); }
        .btn-res svg { width: .875rem; height: .875rem; stroke: currentColor; fill: none; stroke-width: 2.5; }
        .btn-res.success-btn { background: var(--grad-green); color: #fff; box-shadow: 0 6px 18px rgba(6,214,160,.3); }

        /* ── LOGOUT MODAL (uniforme sur tout le site) ── */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(18,17,42,.6); backdrop-filter: blur(5px); z-index: 9999; align-items: center; justify-content: center; }
        .modal-overlay.open { display: flex; animation: fadeInLM .2s ease; }
        @keyframes fadeInLM { from{opacity:0} to{opacity:1} }
        .modal-box { background: var(--bg-card, var(--surface)); border-radius: var(--radius-lg, var(--radius)); padding: 2.25rem 2rem; max-width: 25rem; width: calc(100% - 2rem); text-align: center; box-shadow: var(--shadow-lg); animation: popUpLM .25s ease; }
        @keyframes popUpLM { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
        .modal-icon { width: 3.75rem; height: 3.75rem; border-radius: 1.125rem; background: rgba(220,38,38,.08); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.125rem; }
        .modal-icon svg { width: 1.625rem; height: 1.625rem; stroke: #dc2626; fill: none; }
        .modal-title { font-family: var(--font-display); font-size: 1.4rem; font-weight: 600; color: var(--text); margin-bottom: .5rem; }
        .modal-sub { font-size: .88rem; color: var(--text-2); line-height: 1.65; margin-bottom: 1.5rem; }
        .modal-actions { display: flex; gap: .625rem; }
        .modal-actions .btn-sm { flex: 1; justify-content: center; }
        .btn-sm { display: inline-flex; align-items: center; gap: .375rem; padding: .5rem 1rem; border-radius:.5rem; font-size: .875rem; font-weight: 600; transition: var(--transition); text-decoration: none; cursor: pointer; border: none; white-space: nowrap; }
        .btn-sm.outline { background: var(--bg); border: 1.5px solid var(--border); color: var(--text-2); }
        .btn-sm.outline:hover { border-color: var(--primary); color:var(--accent-texte, var(--primary)); }
        .btn-sm.danger { background: #dc2626; color: #fff; }
        .btn-sm.danger:hover { background: #b91c1c; transform:none; }
        .btn-sm svg { width: .8125rem; height: .8125rem; }
        .result-link-box { background: var(--grad-soft); border: 1px solid rgba(23,61,255,.2); border-radius: var(--radius-sm); padding: .625rem .875rem; display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: 1.125rem; }
        .result-link-url { font-size: .875rem; color:var(--accent-texte, var(--primary)); font-weight: 600; word-break: break-all; text-align: left; flex: 1; }
        .btn-copy { padding: .375rem .75rem; border-radius: .375rem; background: var(--primary); color: #fff; font-size: .875rem; font-weight: 600; border: none; cursor: pointer; flex-shrink: 0; transition: var(--transition); }
        .btn-copy:hover { opacity: .9; }

        /* SPINNERS */
        .spin { width: 1.125rem; height: 1.125rem; border-radius: 50%; border: 3px solid rgba(255,255,255,.35); border-top-color: #fff; animation: rotate .65s linear infinite; display: inline-block; flex-shrink: 0; }
        .spin-dark { width: 2.25rem; height: 2.25rem; border-radius: 50%; border: 4px solid rgba(23,61,255,.2); border-top-color: var(--primary); animation: rotate .65s linear infinite; display: block; margin: 0 auto; }
        @keyframes rotate { to { transform: rotate(360deg); } }

        /* MODAL LOGOUT */
        .modal-bg-sm { position: fixed; inset: 0; background: rgba(15,20,40,.6); backdrop-filter: blur(5px); z-index: 600; display: none; align-items: center; justify-content: center; padding: 1.25rem; }
        .modal-bg-sm.open { display: flex; }

        /* SIDEBAR OVERLAY MOBILE */
        
        

        /* ── RESPONSIVE ── */
        @media (max-width: 1024px) {
    .topbar { left: 0; right: 0; }
            
            
            .main { margin-left: 0; }
            
            .content { padding: 1.375rem 1.125rem; }
            .topbar { padding: 0 1.125rem; }
        }
        @media (max-width: 768px) {
            .portfolio-card { flex-direction: column; align-items: flex-start; gap: .875rem; padding: 1.25rem; }
            .pf-icon { width: 3rem; height: 3rem; }
            .pf-price { font-size: 1.5rem; }
            .user-info-grid { grid-template-columns: 1fr 1fr; }
            .pay-box { padding: 1.25rem; }
            .result-box { padding: 1.75rem 1.25rem; }
        }
        @media (max-width: 560px) {
            .content { padding: .875rem; }
            .topbar { padding: 0 .875rem; }
            .topbar-title { font-size: 1.05rem; }
            .btn-back span { display: none; }
            .user-info-grid { grid-template-columns: 1fr; }
            .pay-box { padding: 1rem; }
            .btn-pay { padding: .8125rem 1.75rem; font-size: .92rem; min-width: 11.25rem; }
            .result-title { font-size: 1.2rem; }
            .price-summary { flex-direction: column; gap: .25rem; }
        }
        @media (max-width: 380px) {
            .pf-name { font-size: 1.1rem; }
            .btn-pay { width: 100%; }
            .result-actions { flex-direction: column; }
            .btn-res { justify-content: center; }
        }
    





</style>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-checkout.css?v=<?= (int) @filemtime(public_path('css/ph-checkout.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-checkout.js?v=<?= (int) @filemtime(public_path('js/ph-checkout.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-paiement.css?v=<?= (int) @filemtime(public_path('css/ph-paiement.css')) ?>">
<?php if (! empty($conseil)): /* D-098 : plan conseillé avant de payer à l'unité */ ?>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-conseil.css?v=<?= (int) @filemtime(public_path('css/ph-conseil.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-conseil.js?v=<?= (int) @filemtime(public_path('js/ph-conseil.js')) ?>"></script>
<?php endif; ?>
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-facture.js?v=<?= (int) @filemtime(public_path('js/ph-facture.js')) ?>"></script>
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-paiement.js?v=<?= (int) @filemtime(public_path('js/ph-paiement.js')) ?>"></script>
</head>
<body>


<!-- ── SIDEBAR ── -->
<?php include resource_path('views/user/partials/sidebar.php'); ?>

<!-- ── MAIN ── -->
<div class="main">
    <header class="topbar">
        <div class="topbar-left">
            <div>
                <div class="topbar-title">Publier mon portfolio</div>
                <div class="topbar-breadcrumb">Accueil &rsaquo; Portfolios &rsaquo; Publication</div>
            </div>
        </div>
        <div class="topbar-right">
            <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" hidden style="display:none!important" title="Notifications">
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
            <a class="btn-back" href="<?= BASE_PATH ?>/utilisateur/portfolios">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                <span>Retour</span>
            </a>
        </div>
    </header>

    <div class="content">
        <div class="page-inner">

            <!-- Récapitulatif de la commande -->
            <div class="recap">
                <div class="recap-head">
                    <div>
                        <div class="recap-kicker">Publication du portfolio</div>
                        <div class="recap-nom"><?= htmlspecialchars(($portfolio['prenom'] ?? '') . ' ' . ($portfolio['nom'] ?? '')) ?></div>
                        <?php if (!empty($portfolio['titre'])): ?><div class="recap-sous"><?= htmlspecialchars($portfolio['titre']) ?></div><?php endif; ?>
                        <div class="recap-sous"><?= htmlspecialchars(APP_NAME) ?>/portfolio/<?= htmlspecialchars($slug) ?></div>
                        <div class="recap-sous">Paiement unique<?php $__m = \App\Services\Billing\Tarifs::un('creation_portfolio'); if ($__m): ?>, <?= htmlspecialchars(\App\Services\Billing\Tarifs::contenu($__m)) ?><?php endif; ?></div>
                    </div>
                </div>
                <?php if (!$alreadyPaid): ?>
                <div class="recap-total">
                    <span>Total à payer</span>
                    <strong><?= htmlspecialchars(\App\Support\Paiement\Devises::prix($prixPortfolio, $devise)) ?></strong>
                </div>
                <?php if ($__x = \App\Support\Paiement\Devises::debite($prixPortfolio, $devise)): ?><p style="margin:.5rem 0 0;font-size:.875rem;line-height:1.45;color:var(--text-2)"><?= htmlspecialchars($__x) ?></p><?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Informations de facturation -->
            <div class="user-info-card">
                <div class="user-info-title">
                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Informations de facturation
                </div>
                <div class="user-info-grid">
                    <div class="user-info-item">
                        <span class="user-info-label">Prénom</span>
                        <span class="user-info-value <?= empty($firstName) ? 'empty' : '' ?>"><?= !empty($firstName) ? htmlspecialchars($firstName) : 'Non renseigné' ?></span>
                    </div>
                    <div class="user-info-item">
                        <span class="user-info-label">Nom</span>
                        <span class="user-info-value <?= empty($lastName) ? 'empty' : '' ?>"><?= !empty($lastName) ? htmlspecialchars($lastName) : 'Non renseigné' ?></span>
                    </div>
                    <div class="user-info-item">
                        <span class="user-info-label">Adresse e-mail</span>
                        <span class="user-info-value <?= empty($email) ? 'empty' : '' ?>"><?= !empty($email) ? htmlspecialchars($email) : 'Non renseigné' ?></span>
                    </div>
                </div>
            </div>

            <?php if ($alreadyPaid): ?>
            <!-- Déjà payé / rien à payer -->
            <div class="already-paid-banner">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                <div>
                    <?php if ($isOwnerPf): ?>
                    <span class="ap-strong">Ce portfolio est déjà publié !</span>
                    <p class="ap-text">Le paiement pour ce portfolio a déjà été effectué avec succès. Votre portfolio est accessible publiquement.</p>
                    <?php else: ?>
                    <span class="ap-strong">Rien à payer pour le moment</span>
                    <p class="ap-text">Vous n'avez pas encore atteint votre limite de modifications sur ce portfolio partagé. Vous pouvez continuer à le modifier normalement.</p>
                    <?php endif; ?>
                    <a href="<?= BASE_PATH ?>/portfolio/<?= htmlspecialchars($slug) ?>" target="_blank" class="btn-view-portfolio">
                        <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        Voir mon portfolio
                    </a>
                </div>
            </div>

            <?php else: ?>
            <!-- Zone de paiement -->
            <div class="pay-box">
                <?php if (!$activeMoyen): ?>
                    <div class="no-pay-alert">
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <div>
                            <strong>Paiement temporairement indisponible</strong><br>
                            Aucun moyen de paiement n'est actif pour le moment. Veuillez réessayer ultérieurement ou contacter le support.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="box-title">
                        <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                        Débloquer la publication
                    </div>
                    <p class="box-sub">
                        En cliquant ci-dessous, une fenêtre sécurisée s'ouvrira pour effectuer votre paiement.
                        Votre portfolio <strong><?= htmlspecialchars(($portfolio['prenom'] ?? '') . ' ' . ($portfolio['nom'] ?? '')) ?></strong> sera
                        accessible publiquement dès confirmation du paiement.
                    </p>

                    <div class="action-center">
                        <button class="btn-pay" id="btnPay" onclick="openPaymentPopup()">
                            <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                            Payer mon portfolio
                        </button>
                        <div class="status-msg" id="pollMsg"></div>
                        <div class="secure-note">
                            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                            Paiement 100 % sécurisé
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- ── MODAL IFRAME PAIEMENT ── -->
<div class="modal-bg" id="payModal" onclick="handleBgClick(event)">
    <div class="modal-frame">
        <div class="modal-frame-header">
            <div class="modal-frame-title">
                Paiement sécurisé
            </div>
            <button class="modal-frame-close" onclick="closePayModal()" title="Fermer et annuler le paiement"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
        </div>
        <div class="pay-wait" id="payWait">
            <div class="pay-wait-spinner"></div>
            <div class="pay-wait-title">Fenêtre de paiement ouverte</div>
            <div class="pay-wait-sub">Terminez votre paiement (carte bancaire, Mobile Money…) dans la nouvelle fenêtre. Cette page se met à jour automatiquement dès la confirmation.</div>
            <div class="pay-wait-fallback" id="payWaitFallback" style="display:none"></div>
        </div>
    </div>
</div>

<!-- ── MODAL RÉSULTAT ── -->
<div class="modal-bg" id="resultModal">
    <div class="result-box" id="resultBox"></div>
</div>

<!-- ── MODAL LOGOUT ── -->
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
const BASE           = '<?= BASE_PATH ?>';
const PORTFOLIO_ID   = <?= (int)$portfolioId ?>;
const PORTFOLIO_SLUG = <?= json_encode((string) (htmlspecialchars($slug)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const APP_NAME_JS    = <?= json_encode((string) (htmlspecialchars(APP_NAME)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;

const IS_PAYMENT_RETURN = <?= $paymentReturn ? 'true' : 'false' ?>;
const RETURN_REF        = <?= json_encode((string) (htmlspecialchars($transactionRef)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
const DIRECT_STATUS     = <?= json_encode((string) (htmlspecialchars($directPaymentStatus)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;

let transactionRef  = null;
let pollingTimer    = null;
let pollingAttempts = 0;
const MAX_ATTEMPTS  = 36; // 36 × 5 s = 3 min
let paymentWindow    = null;
let checkoutUrl      = null;
let popupWatchTimer  = null;

/* ── Sidebar ── */



/* ── Logout modal ── */
function openLogoutModal()  { document.getElementById('logoutModal').classList.add('open'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('open'); }
document.getElementById('logoutModal').addEventListener('click', function(e){ if(e.target===this) closeLogoutModal(); });
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeLogoutModal(); });

/* ── Reset bouton paiement ── */
function resetPayBtn() {
    const btn = document.getElementById('btnPay');
    if (!btn) return;
    btn.disabled = false;
    btn.innerHTML = `
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:1.125rem;height:1.125rem">
            <rect x="1" y="4" width="22" height="16" rx="2"/>
            <line x1="1" y1="10" x2="23" y2="10"/>
        </svg>
        Payer mon portfolio`;
}


/* ── Parcours de paiement commun (D-059) : public/js/ph-paiement.js ──────────
   Lancer ou REPRENDRE le même paiement, fenêtre ouverte dès le clic, croix ≠ échec (paiement conservé, « Reprendre »),
   suivi en direct par le serveur (qui interroge Moneroo), retour à la page d'origine après la confirmation. */
const PAY = PHPaiement.creer({
    resultat: () => ({ titre: 'Portfolio publié !', texte: 'Votre portfolio est maintenant accessible publiquement.' }),
    base: BASE,
    initUrl: '/api/utilisateur/payer/init',
    verifyUrl: '/api/utilisateur/payer/verify',
    initBody: () => ({ portfolio_id: PORTFOLIO_ID, portfolio_slug: PORTFOLIO_SLUG }),
    verifyBody: ref => ({ transaction_ref: ref, portfolio_id: PORTFOLIO_ID, portfolio_slug: PORTFOLIO_SLUG }),
    boutonPreparation: actif => {
        const b = document.getElementById('btnPay');
        if (!b) return;
        if (actif) { b.disabled = true; b.innerHTML = '<span class="spin"></span> Préparation du paiement…'; }
        else { resetPayBtn(); }
    },
    succes: () => showResultSuccess(),
    echec: msg => showResultError(msg),
    attente: () => showResultPending(),
});
function closePayModal() { if (document.getElementById('payModal').classList.contains('open')) PAY.masquer(); }
function handleBgClick(e) { /* un clic à côté n'annule pas le paiement : seule la croix le fait */ }
const CONSEIL = <?= json_encode($conseil ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: 'null' ?>;
function openPaymentPopup() { if (CONSEIL && window.PHConseil) { PHConseil(CONSEIL, () => PAY.lancer()); } else { PAY.lancer(); } }

/* ── Affichage résultat succès ── */
function showResultSuccess() {
    document.getElementById('resultBox').innerHTML = `
        <div class="result-icon-wrap success">
            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <div class="result-title">Portfolio publié !</div>
        <p class="result-text">
            Votre portfolio est maintenant accessible publiquement.
        </p>
        <div class="result-actions">
          <button type="button" onclick="closeResultModal()" class="btn-res secondary">Fermer</button>
        </div>`;
    document.getElementById('resultModal').classList.add('open');
}

/* ── Affichage résultat erreur ── */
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
            <a href="${BASE}/utilisateur/portfolios" class="btn-res secondary">
                <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
                Retour
            </a>
        </div>`;
    document.getElementById('resultModal').classList.add('open');
}

/* ── Affichage résultat en attente ── */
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
        <div style="padding:1.875rem 1.25rem;text-align:center">
            <span class="spin-dark"></span>
            <p style="margin-top:1rem;color:var(--text-3);font-size:.88rem">Vérification en cours…</p>
        </div>`;
    const s = await PAY.verifierMaintenant(true);   // réussi / échoué : affiché par le parcours commun
    if (s === 'cancelled') closeResultModal();
    else if (s !== 'success' && s !== 'failed') showResultPending();
}
function closeResultModal() {
    document.getElementById('resultModal').classList.remove('open');
    transactionRef = null;
    resetPayBtn();
}

/* ── Copier le lien ── */
function copyLink(url, btn) {
    navigator.clipboard && navigator.clipboard.writeText(url).then(() => {
        btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" width="12" height="12" style="vertical-align:-1px;margin-right:.25rem"><polyline points="20 6 9 17 4 12"/></svg>Copié !';
        setTimeout(() => { btn.textContent = 'Copier'; }, 2000);
    });
}

/* ── Retour depuis Moneroo (téléphone, ou fenêtre sans page de départ) : vérification serveur ── */
document.addEventListener('DOMContentLoaded', () => {
    if (IS_PAYMENT_RETURN && RETURN_REF) PAY.retourMoneroo(RETURN_REF, BASE + '/utilisateur/payer/' + encodeURIComponent(PORTFOLIO_SLUG));
});

/* ── Fermeture au clavier ── */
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