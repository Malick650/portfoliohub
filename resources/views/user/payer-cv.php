<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Publier mon CV — <?= htmlspecialchars(APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--primary:#667eea;--grad:linear-gradient(135deg,#667eea,#764ba2);--grad-green:linear-gradient(135deg,#11998e,#38ef7d);--bg:#F4F3FF;--surface:#fff;--sidebar-bg:#12112a;--text:#1a1a2c;--text-2:#4a5568;--text-3:#94a3b8;--border:rgba(0,0,0,.07);--success:#06d6a0;--danger:#ef233c;--radius:16px;--sidebar-w:270px;--header-h:60px;--font-display:'Instrument Serif',Georgia,serif;--font-body:'DM Sans',sans-serif}
html{height:100%}body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex}
a{text-decoration:none;color:inherit}button{cursor:pointer;border:none;background:none;font-family:inherit}
/* SIDEBAR */






















/* OVERLAY */


/* TOPBAR MOBILE */
.topbar-mobile{display:none;height:var(--header-h);background:rgba(244,243,255,.95);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(102,126,234,.1);align-items:center;justify-content:space-between;padding:0 16px;position:fixed;top:0;left:0;right:0;z-index:200}
.topbar-mobile-title{font-family:var(--font-display);font-size:.95rem;font-weight:400;color:var(--text)}


/* MAIN */
.main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;padding:40px 24px;min-height:100vh;padding-top:40px}
/* CV CARD */
.pay-card{width:100%;max-width:520px;background:var(--surface);border-radius:var(--radius);box-shadow:0 8px 40px rgba(102,126,234,.12);overflow:hidden}
.pay-card-header{background:var(--grad);padding:28px;text-align:center}
.pay-icon{width:64px;height:64px;background:rgba(255,255,255,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 14px}
.pay-icon svg{width:32px;height:32px;stroke:#fff;fill:none;stroke-width:2}
.pay-title{font-family:var(--font-display);font-size:1.2rem;font-weight:400;color:#fff;margin-bottom:4px}
.pay-sub{font-size:.82rem;color:rgba(255,255,255,.7)}
.pay-card-body{padding:28px}
.pay-detail{display:flex;align-items:flex-start;gap:12px;padding:14px;background:rgba(102,126,234,.05);border:1px solid rgba(102,126,234,.12);border-radius:12px;margin-bottom:20px}
.pay-detail svg{width:20px;height:20px;stroke:var(--primary);fill:none;stroke-width:2;flex-shrink:0;margin-top:2px}
.pay-detail-text .label{font-size:.72rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.08em;margin-bottom:2px}
.pay-detail-text .value{font-size:.9rem;font-weight:700;color:var(--text)}
.price-big{text-align:center;margin:20px 0}
.price-amount{font-family:var(--font-display);font-size:2.8rem;font-weight:400;color:var(--primary)}
.price-devise{font-size:1rem;font-weight:600;color:var(--text-3)}
.price-desc{font-size:.78rem;color:var(--text-2);margin-top:4px}
.btn-pay{width:100%;padding:16px;border-radius:12px;background:var(--grad);color:#fff;font-size:1rem;font-weight:400;font-family:var(--font-display);cursor:pointer;border:none;display:flex;align-items:center;justify-content:center;gap:10px;box-shadow:0 6px 20px rgba(102,126,234,.4);transition:all .25s;margin-bottom:12px}
.btn-pay:hover{transform:translateY(-2px);box-shadow:0 10px 30px rgba(102,126,234,.5)}
.btn-pay:disabled{opacity:.6;pointer-events:none}
.btn-pay svg{width:20px;height:20px;stroke:#fff;fill:none;stroke-width:2.5}
.btn-back{width:100%;padding:12px;border-radius:12px;background:transparent;color:var(--text-2);font-size:.85rem;font-weight:600;cursor:pointer;border:1.5px solid var(--border);text-align:center;display:block;transition:all .2s}
.btn-back:hover{background:rgba(102,126,234,.05);color:var(--primary)}
/* STATUS */
.status-box{text-align:center;padding:30px 20px}
.status-icon{width:72px;height:72px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.status-icon.success{background:linear-gradient(135deg,rgba(6,214,160,.15),rgba(56,239,125,.15))}
.status-icon.pending{background:rgba(248,150,30,.12)}
.status-icon.error{background:rgba(239,35,60,.1)}
.status-icon svg{width:36px;height:36px;stroke-width:2}
.status-icon.success svg{stroke:#06d6a0}.status-icon.pending svg{stroke:#f8961e}.status-icon.error svg{stroke:var(--danger)}
.status-title{font-family:var(--font-display);font-size:1.2rem;font-weight:400;margin-bottom:8px}
.status-msg{font-size:.85rem;color:var(--text-2);line-height:1.6;margin-bottom:20px}
.btn-solid{display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:10px;font-size:.88rem;font-weight:700;cursor:pointer;border:none;font-family:inherit;text-decoration:none}
.btn-solid.green{background:var(--grad-green);color:#fff;box-shadow:0 6px 20px rgba(6,214,160,.3)}
.btn-solid.primary{background:var(--grad);color:#fff;box-shadow:0 6px 20px rgba(102,126,234,.35)}
/* MODAL LOGOUT */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeInLM .2s ease}
@keyframes fadeInLM{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--surface);border-radius:var(--radius);padding:36px 32px;max-width:400px;width:calc(100% - 32px);text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.3);animation:popUpLM .25s ease}
@keyframes popUpLM{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-icon{width:60px;height:60px;border-radius:18px;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.modal-icon svg{width:26px;height:26px;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.4rem;font-weight:700;color:var(--text);margin-bottom:8px}
.modal-sub{font-size:.88rem;color:var(--text-2);line-height:1.65;margin-bottom:24px}
.modal-actions{display:flex;gap:10px}
.modal-actions .btn-sm{flex:1;justify-content:center}
.btn-sm{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:50px;font-size:.8rem;font-weight:700;transition:.2s;text-decoration:none;cursor:pointer;border:none;white-space:nowrap}
.btn-sm.outline{background:transparent;border:1.5px solid var(--border);color:var(--text-2)}
.btn-sm.outline:hover{border-color:var(--primary);color:var(--primary)}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c;transform:translateY(-1px)}
.btn-sm svg{width:13px;height:13px}
/* Spinner */
@keyframes spin{to{transform:rotate(360deg)}}
.spinner{width:18px;height:18px;border:2.5px solid rgba(255,255,255,.3);border-top-color:#fff;border-radius:50%;animation:spin .7s linear infinite}
.spin{width:18px;height:18px;border-radius:50%;border:3px solid rgba(255,255,255,.35);border-top-color:#fff;animation:spin .65s linear infinite;display:inline-block;flex-shrink:0}
.spin-dark{width:36px;height:36px;border-radius:50%;border:4px solid rgba(102,126,234,.2);border-top-color:var(--primary);animation:spin .65s linear infinite;display:block;margin:0 auto}
/* MODAL IFRAME */
.modal-bg{position:fixed;inset:0;background:rgba(15,20,40,.6);backdrop-filter:blur(5px);z-index:500;display:none;align-items:center;justify-content:center;padding:20px}
.modal-bg.open{display:flex}
.modal-frame{background:var(--surface);border-radius:var(--radius);width:100%;max-width:540px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.3);display:flex;flex-direction:column}
@keyframes popUp{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:translateY(0)}}
.modal-frame{animation:popUp .22s ease}
.modal-frame-header{padding:16px 22px;background:var(--grad);display:flex;align-items:center;justify-content:space-between;flex-shrink:0}
.modal-frame-title{font-family:var(--font-display);font-size:.95rem;font-weight:700;color:#fff;display:flex;align-items:center;gap:8px}
.modal-frame-title svg{width:16px;height:16px;stroke:#fff;fill:none;stroke-width:2.5}
.modal-frame-close{width:30px;height:30px;border-radius:7px;background:rgba(255,255,255,.15);border:none;cursor:pointer;color:#fff;font-size:1.1rem;display:flex;align-items:center;justify-content:center;transition:background .18s}
.modal-frame-close:hover{background:rgba(255,255,255,.3)}
/* MODAL PAIEMENT — fenêtre externe (pas d'iframe : le 3-D Secure carte bancaire
   refuse de s'afficher dans une iframe) */
.pay-wait{padding:40px 30px;display:flex;flex-direction:column;align-items:center;text-align:center;gap:14px}
.pay-wait-spinner{width:46px;height:46px;border-radius:50%;border:4px solid var(--border);border-top-color:var(--accent,#4361ee);animation:payspin .8s linear infinite}
@keyframes payspin{to{transform:rotate(360deg)}}
.pay-wait-title{font-family:var(--font-display);font-size:1.02rem;font-weight:700;color:var(--text)}
.pay-wait-sub{font-size:.85rem;color:var(--text-3, var(--text-2));max-width:380px;line-height:1.5}
.pay-wait-actions{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:6px}
.pay-wait-actions .btn-sm{padding:9px 16px;border-radius:8px;font-size:.82rem;font-weight:700;cursor:pointer;border:1.5px solid var(--border);background:var(--bg);color:var(--text-2)}
.pay-wait-actions .btn-sm.primary{background:var(--accent,#4361ee);border-color:transparent;color:#fff}
.pay-wait-fallback{font-size:.8rem;color:var(--text-3, var(--text-2));margin-top:4px}
.pay-wait-fallback a{color:var(--accent,#4361ee);font-weight:700}
/* MODAL RÉSULTAT */
.result-box{background:var(--surface);border-radius:var(--radius);width:100%;max-width:420px;padding:38px 32px;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.3);animation:popUp .22s ease}
.result-icon-wrap{width:68px;height:68px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.result-icon-wrap.success{background:rgba(6,214,160,.12)}
.result-icon-wrap.error{background:rgba(239,35,60,.1)}
.result-icon-wrap.pending{background:rgba(248,150,30,.1)}
.result-icon-wrap svg{width:30px;height:30px;stroke:currentColor;fill:none;stroke-width:2.5}
.result-icon-wrap.success svg{stroke:#06d6a0}
.result-icon-wrap.error svg{stroke:var(--danger)}
.result-icon-wrap.pending svg{stroke:#f8961e}
.result-title{font-family:var(--font-display);font-size:1.45rem;font-weight:400;color:var(--text);margin-bottom:10px}
.result-text{font-size:.88rem;color:var(--text-2);line-height:1.65;margin-bottom:26px}
.result-actions{display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.btn-res{display:inline-flex;align-items:center;gap:7px;padding:11px 24px;border-radius:50px;font-family:var(--font-display);font-size:.85rem;font-weight:700;cursor:pointer;transition:.2s;text-decoration:none;border:none}
.btn-res.primary{background:var(--grad);color:#fff;box-shadow:0 6px 18px rgba(102,126,234,.32)}
.btn-res.primary:hover{transform:translateY(-1px)}
.btn-res.secondary{background:var(--bg);border:1.5px solid var(--border);color:var(--text-2)}
.btn-res.secondary:hover{border-color:var(--primary);color:var(--primary)}
.btn-res.success-btn{background:var(--grad-green);color:#fff;box-shadow:0 6px 18px rgba(6,214,160,.3)}
.btn-res svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2.5}
.result-link-box{background:rgba(102,126,234,.06);border:1px solid rgba(102,126,234,.2);border-radius:10px;padding:10px 14px;display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:18px}
.result-link-url{font-size:.75rem;color:var(--primary);font-weight:700;word-break:break-all;text-align:left;flex:1}
.btn-copy{padding:6px 12px;border-radius:6px;background:var(--primary);color:#fff;font-size:.72rem;font-weight:700;border:none;cursor:pointer;flex-shrink:0;transition:.2s}
.btn-copy:hover{opacity:.9}
/* Responsive */
@media(max-width:1024px){
  
  
  .topbar-mobile{display:flex}
  .main{margin-left:0;padding-top:calc(var(--header-h) + 24px)}
}
@media(max-width:600px){
  .pay-card-header{padding:22px 18px}
  .pay-card-body{padding:20px 16px}
  .result-box{padding:28px 18px;border-radius:var(--radius)}
  .result-title{font-size:1.15rem}
  .result-text{font-size:.82rem}
  .result-actions{flex-direction:column;align-items:stretch}
  .btn-res{justify-content:center;padding:12px 18px;font-size:.82rem}
  .result-link-box{flex-direction:column;gap:8px}
  .result-link-url{word-break:break-all}
  .btn-copy{width:100%;text-align:center}
  .price-amount{font-size:2.2rem}
  .btn-pay{font-size:.9rem;padding:14px}
  .modal-bg{padding:12px}
  .modal-frame{max-width:100%;border-radius:12px}
}






</style>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-checkout.css?v=<?= (int) @filemtime(public_path('css/ph-checkout.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-checkout.js?v=<?= (int) @filemtime(public_path('js/ph-checkout.js')) ?>" defer></script>
</head>
<body>

<script>

function openLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.add("open");}
function closeLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.remove("open");}
</script>


<header class="topbar-mobile">
  <span class="topbar-mobile-title"><?= htmlspecialchars(APP_NAME) ?></span>
  <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications" style="width:40px;height:40px;border-radius:11px;background:transparent;border:none;display:flex;align-items:center;justify-content:center;color:var(--text-2);position:relative;text-decoration:none;">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="18" height="18">
      <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
      <path d="M13.73 21a2 2 0 01-3.46 0"/>
    </svg>
    <?php $total_notif = ($nb_notifs_unread ?? 0) + ($nb_support_unread ?? 0); if ($total_notif > 0): ?>
      <span id="notifBadge" style="position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:700;border-radius:999px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none;"><?= $total_notif > 99 ? '99+' : $total_notif ?></span>
    <?php else: ?>
      <span id="notifBadge" style="display:none;position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:700;border-radius:999px;padding:0 4px;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none;">0</span>
    <?php endif; ?>
  </a>
</header>

<?php include resource_path('views/user/partials/sidebar.php'); ?>

<main class="main">

<?php if ($alreadyPaid): ?>
<!-- ═══ RIEN À PAYER ═══ -->
<div class="pay-card">
  <div class="pay-card-header">
    <div class="pay-icon"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
    <div class="pay-title"><?= $isOwnerCv ? 'CV déjà publié !' : 'Rien à payer pour le moment' ?></div>
    <div class="pay-sub"><?= htmlspecialchars($cvNom) ?></div>
  </div>
  <div class="pay-card-body">
    <div class="status-box">
      <div class="status-icon success"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
      <div class="status-title"><?= $isOwnerCv ? 'Déjà publié' : 'Limite non atteinte' ?></div>
      <div class="status-msg"><?= $isOwnerCv
        ? 'Votre CV est en ligne. Vous pouvez le modifier ou le consulter à tout moment.'
        : "Vous n'avez pas encore atteint votre limite de modifications sur ce CV partagé. Vous pouvez continuer à le modifier normalement." ?></div>
      <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a href="<?= BASE_PATH ?>/cv/<?= htmlspecialchars($slug) ?>" target="_blank" class="btn-solid green">
          <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          Voir mon CV
        </a>
        <a href="<?= BASE_PATH ?>/utilisateur/cv/<?= $cvId ?>/edit" class="btn-solid primary">Modifier le CV</a>
      </div>
    </div>
  </div>
</div>

<?php elseif ($paymentReturn && $transactionRef): ?>
<!-- ═══ RETOUR PAIEMENT ═══ -->
<div class="pay-card" id="returnCard">
  <div class="pay-card-header">
    <div class="pay-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg></div>
    <div class="pay-title">Vérification du paiement…</div>
    <div class="pay-sub">Merci de patienter quelques instants</div>
  </div>
  <div class="pay-card-body">
    <div class="status-box" id="returnStatus">
      <div class="status-icon pending"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>
      <div class="status-title">Vérification en cours…</div>
      <div class="status-msg">Nous contactons notre partenaire de paiement.</div>
    </div>
  </div>
</div>
<script>
(async function verifyOnLoad() {
  const ref    = '<?= htmlspecialchars($transactionRef) ?>';
  const cvId   = <?= $cvId ?>;
  const cvSlug = '<?= htmlspecialchars($slug) ?>';
  const box    = document.getElementById('returnStatus');
  // Clean URL
  history.replaceState(null, '', '<?= BASE_PATH ?>/utilisateur/payer_cv/<?= htmlspecialchars($slug) ?>');
  let attempts = 0; const maxAttempts = 12;

  async function check() {
    attempts++;
    try {
      const res  = await fetch('<?= BASE_PATH ?>/api/utilisateur/payer_cv/verify', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ transaction_ref: ref, cv_id: cvId, cv_slug: cvSlug })
      });
      const data = await res.json();

      if (!data.success) { showErr(data.message || 'Erreur de vérification'); return; }

      if (data.payment_status === 'success') {
        box.innerHTML = `<div class="status-icon success"><svg viewBox="0 0 24 24" style="width:36px;height:36px;stroke:#06d6a0;fill:none;stroke-width:2"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
          <div class="status-title">Paiement confirmé !</div>
          <div class="status-msg">Votre CV est maintenant publié. Redirection vers votre CV…</div>`;
        setTimeout(() => { window.location.href = '<?= BASE_PATH ?>/cv/<?= addslashes($slug) ?>'; }, 2000);
      } else if (data.payment_status === 'pending' && attempts < maxAttempts) {
        setTimeout(check, 3000);
      } else if (data.payment_status === 'failed') {
        showErr(data.message || 'Paiement échoué ou annulé.');
      } else {
        if (attempts < maxAttempts) setTimeout(check, 4000);
        else showErr('Impossible de confirmer votre paiement. Contactez le support.');
      }
    } catch(e) {
      if (attempts < maxAttempts) setTimeout(check, 4000);
      else showErr('Erreur réseau. Veuillez réessayer.');
    }
  }

  function showErr(msg) {
    box.innerHTML = `<div class="status-icon error"><svg viewBox="0 0 24 24" style="width:36px;height:36px;stroke:#ef233c;fill:none;stroke-width:2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
      <div class="status-title">Paiement non confirmé</div>
      <div class="status-msg">${msg}</div>
      <a href="<?= BASE_PATH ?>/utilisateur/payer_cv/<?= htmlspecialchars($slug) ?>" class="btn-solid primary" style="margin:0 auto">Réessayer</a>`;
  }

  setTimeout(check, 1500);
})();
</script>

<?php else: ?>
<!-- ═══ FORMULAIRE DE PAIEMENT ═══ -->
<div class="pay-card">
  <div class="pay-card-header">
    <div class="pay-icon"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></div>
    <div class="pay-title">Publier mon CV</div>
    <div class="pay-sub"><?= htmlspecialchars($cvNom) ?> — <?= htmlspecialchars($cvTitre) ?></div>
  </div>
  <div class="pay-card-body">
    <!-- Informations utilisateur -->
    <div style="background:rgba(102,126,234,.05);border:1.5px solid rgba(102,126,234,.12);border-radius:12px;padding:16px 18px;margin-bottom:18px;">
      <div style="font-size:.78rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px;display:flex;align-items:center;gap:6px;">
        <svg viewBox="0 0 24 24" style="width:13px;height:13px;stroke:var(--primary);fill:none;stroke-width:2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        Informations du payeur
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;">
        <div>
          <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-3);margin-bottom:2px;">Prénom</div>
          <div style="font-size:.88rem;font-weight:600;color:var(--text);"><?= !empty($firstName) ? htmlspecialchars($firstName) : '<em style="color:var(--text-3);font-weight:400;">Non renseigné</em>' ?></div>
        </div>
        <div>
          <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-3);margin-bottom:2px;">Nom</div>
          <div style="font-size:.88rem;font-weight:600;color:var(--text);"><?= !empty($lastName) ? htmlspecialchars($lastName) : '<em style="color:var(--text-3);font-weight:400;">Non renseigné</em>' ?></div>
        </div>
        <div style="grid-column:1/-1;">
          <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-3);margin-bottom:2px;">Adresse e-mail</div>
          <div style="font-size:.88rem;font-weight:600;color:var(--text);"><?= !empty($email) ? htmlspecialchars($email) : '<em style="color:var(--text-3);font-weight:400;">Non renseigné</em>' ?></div>
        </div>
      </div>
    </div>

    <div class="pay-detail">
      <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <div class="pay-detail-text">
        <div class="label">CV à publier</div>
        <div class="value"><?= htmlspecialchars($cvNom) ?></div>
      </div>
    </div>

    <?php if($activeMoyen): ?>
    <div class="pay-detail">
      <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
      <div class="pay-detail-text">
        <div class="label">Moyen de paiement</div>
        <div class="value"><?= htmlspecialchars($activeMoyen['nom'] ?? 'Moneroo') ?></div>
      </div>
    </div>
    <?php endif; ?>

    <div class="price-big">
      <div class="price-amount"><?= number_format($prixCv, 0, ',', ' ') ?></div>
      <div class="price-devise"><?= htmlspecialchars($devise) ?></div>
      <div class="price-desc">Paiement unique — CV publié définitivement</div>
    </div>

    <?php if(!$activeMoyen): ?>
    <div style="text-align:center;color:#ef4444;font-size:.85rem;font-weight:600;padding:12px;background:rgba(239,35,60,.06);border-radius:10px;margin-bottom:16px">
      Aucun moyen de paiement actif. Contactez l'administrateur.
    </div>
    <?php endif; ?>

    <button class="btn-pay" id="btnPay" onclick="initPayment()" <?= !$activeMoyen ? 'disabled' : '' ?>>
      <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
      Payer et publier mon CV
    </button>

    <a href="<?= BASE_PATH ?>/utilisateur/cv/<?= $cvId ?>/edit" class="btn-back">
      ← Retour à l'édition du CV
    </a>
  </div>
</div>

<!-- ── MODAL IFRAME PAIEMENT ── -->
<div class="modal-bg" id="payModal" onclick="handleBgClick(event)">
  <div class="modal-frame">
    <div class="modal-frame-header">
      <div class="modal-frame-title">
        <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        Paiement sécurisé — Publication CV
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

<!-- ── MODAL RÉSULTAT ── -->
<div class="modal-bg" id="resultModal">
  <div class="result-box" id="resultBox"></div>
</div>

<script>
const BASE     = '<?= BASE_PATH ?>';
const CV_ID    = <?= $cvId ?>;
const CV_SLUG  = '<?= addslashes(htmlspecialchars($slug)) ?>';

let transactionRef  = null;
let pollingTimer    = null;
let pollingAttempts = 0;
const MAX_ATTEMPTS  = 36;
let paymentWindow    = null;
let checkoutUrl      = null;
let popupWatchTimer  = null;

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

/* ── Ouverture popup paiement ── */

/* ── Ouvrir la popup paiement ── */
async function initPayment() {
  const btn = document.getElementById('btnPay');
  btn.disabled = true;
  btn.innerHTML = '<span class="spin"></span> Initialisation…';

  try {
    const res  = await fetch(BASE + '/api/utilisateur/payer_cv/init', {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify({ cv_id: CV_ID, cv_slug: CV_SLUG })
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

/* ── Ouvre / rouvre la fenêtre de paiement externe ── */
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

/* ── Vérification manuelle déclenchée par l'utilisateur ── */
async function manualCheckPayment() {
  const status = await callVerify();
  if (status === 'success' || status === 'failed') {
    stopPolling();
    clearInterval(popupWatchTimer);
    popupWatchTimer = null;
    if (paymentWindow && !paymentWindow.closed) paymentWindow.close();
    document.getElementById('payModal').classList.remove('open');
    if (status === 'success') showResultSuccess();
    else showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
  }
}

function resetPayBtn() {
  const btn = document.getElementById('btnPay');
  if (!btn) return;
  btn.disabled = false;
  btn.innerHTML = '<svg viewBox="0 0 24 24" style="width:20px;height:20px;stroke:#fff;fill:none;stroke-width:2.5"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg> Payer et publier mon CV';
}

/* ── Fermer le modal de paiement ── */
async function closePayModal() {
  stopPolling();
  clearInterval(popupWatchTimer);
  popupWatchTimer = null;
  document.getElementById('payModal').classList.remove('open');
  if (paymentWindow && !paymentWindow.closed) paymentWindow.close();
  if (!transactionRef) return;
  const status = await callVerify();
  if (status === 'success')     showResultSuccess();
  else if (status === 'failed') showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
  else                          showResultPending();
}

function handleBgClick(e) {
  if (e.target === document.getElementById('payModal')) closePayModal();
}

/* ── Polling ── */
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
  pollingTimer = null;
  pollingAttempts = 0;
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

/* ── Appel API verify ── */
async function callVerify() {
  if (!transactionRef) return null;
  try {
    const res  = await fetch(BASE + '/api/utilisateur/payer_cv/verify', {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify({ transaction_ref: transactionRef, cv_id: CV_ID, cv_slug: CV_SLUG })
    });
    const data = await res.json();
    if (!data.success) return null;
    return data.payment_status;
  } catch { return null; }
}

/* ── Succès ── */
function showResultSuccess() {
  const cvPublicUrl = window.location.origin + BASE + '/cv/' + encodeURIComponent(CV_SLUG) + '?print=1';
  const cvViewUrl   = window.location.origin + BASE + '/cv/' + encodeURIComponent(CV_SLUG);
  document.getElementById('resultBox').innerHTML = `
    <div class="result-icon-wrap success">
      <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
    </div>
    <div class="result-title">CV publié !</div>
    <p class="result-text">Votre CV est maintenant accessible publiquement.<br>Cliquez ci-dessous pour l'imprimer en PDF ou le partager.</p>
    <div class="result-link-box">
      <span class="result-link-url">${cvViewUrl}</span>
      <button class="btn-copy" onclick="copyLink('${cvViewUrl}',this)">Copier</button>
    </div>
    <div class="result-actions">
      <a href="${cvPublicUrl}" class="btn-res success-btn">
        <svg viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Imprimer / PDF
      </a>
      <a href="${cvViewUrl}" target="_blank" rel="noopener" class="btn-res primary">
        <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        Voir mon CV
      </a>
      <a href="${BASE}/utilisateur/cv" class="btn-res secondary">
        <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        Mes CV
      </a>
    </div>`;
  document.getElementById('resultModal').classList.add('open');
}

/* ── Erreur ── */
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
      <a href="${BASE}/utilisateur/cv" class="btn-res secondary">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        Retour
      </a>
    </div>`;
  document.getElementById('resultModal').classList.add('open');
}

/* ── En attente ── */
function showResultPending() {
  document.getElementById('resultBox').innerHTML = `
    <div class="result-icon-wrap pending">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
    </div>
    <div class="result-title">Paiement en cours</div>
    <p class="result-text">Votre paiement est en cours de traitement. Si vous avez complété le paiement, veuillez patienter quelques instants ou cliquer sur "Vérifier à nouveau".</p>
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
      <p style="margin-top:16px;color:#94a3b8;font-size:.88rem">Vérification en cours…</p>
    </div>`;
  const status = await callVerify();
  if (status === 'success')     showResultSuccess();
  else if (status === 'failed') showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
  else                          showResultPending();
}

function closeResultModal() {
  document.getElementById('resultModal').classList.remove('open');
  transactionRef = null;
  resetPayBtn();
}

function copyLink(url, btn) {
  navigator.clipboard && navigator.clipboard.writeText(url).then(() => {
    btn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" width="12" height="12" style="vertical-align:-1px;margin-right:4px"><polyline points="20 6 9 17 4 12"/></svg>Copié !';
    setTimeout(() => { btn.textContent = 'Copier'; }, 2000);
  });
}

/* ── Focus : vérification silencieuse ── */
window.addEventListener('focus', async () => {
  if (!transactionRef) return;
  if (document.getElementById('resultModal').classList.contains('open')) return;
  if (document.getElementById('payModal').classList.contains('open')) return;
  const status = await callVerify();
  if (status === 'success') showResultSuccess();
  else if (status === 'failed') showResultError("Le paiement n'a pas abouti. Vous pouvez réessayer.");
});

/* ── Clavier ── */
document.addEventListener('keydown', e => {
  if (e.key !== 'Escape') return;
  closePayModal();
  closeResultModal();
});

/* ── Sidebar mobile toggle ── */


function openLogoutModal() { document.getElementById('logoutModal').classList.add('open'); }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('open'); }
document.addEventListener('DOMContentLoaded', function() {
  var lm = document.getElementById('logoutModal');
  if (lm) lm.addEventListener('click', function(e){ if(e.target===this) closeLogoutModal(); });
});
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeLogoutModal(); });
</script>

<?php endif; ?>
</main>

<!-- Modal déconnexion -->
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
