<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Explorer les portfolios – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --primary:#173dff;--primary-dark:#5a6fd8;--secondary:#1230d6;
  --grad:#173dff;
  --grad-soft:rgba(23,61,255,.09);
  --grad-green:#11998e;
  --grad-orange:#173dff;
  --grad-blue:#4facfe;
  --grad-pink:#f472b6;
  --bg:#F4F3FF;--bg-card:#fff;--sidebar:#12112a;
  --text:#1a1a2c;--text-2:#4a5568;--text-3:#64708a;
  --border:rgba(23,61,255,.15);--border-card:rgba(0,0,0,.07);
  --radius:16px;--radius-sm:10px;--radius-lg:24px;
  --sidebar-w:16.875rem;--header-h:3.75rem;
  --font-display:'Instrument Serif',Georgia,serif;--font-body:'Nunito',sans-serif;
  --ease:cubic-bezier(.4,0,.2,1);--transition:all .25s var(--ease);
}
html{height:100%;-webkit-text-size-adjust:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:inherit}
img{max-width:100%}
::-webkit-scrollbar{width:.3125rem}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:rgba(23,61,255,.25);border-radius:10px}

/* ── SIDEBAR ── */







































/* Logout modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,12,10,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center;padding:1rem}
.modal-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:1.25rem;padding:2.25rem 2rem;max-width:25rem;width:100%;text-align:center;box-shadow:0 20px 60px rgba(10,9,30,.35);animation:popUp .25s ease}
@keyframes popUp{from{transform:translateY(16px) scale(.97);opacity:0}to{transform:translateY(0) scale(1);opacity:1}}
.modal-icon{width:3.75rem;height:3.75rem;border-radius:1.125rem;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 1.125rem}
.modal-icon svg{width:1.625rem;height:1.625rem;stroke:#dc2626;fill:none}
.modal-title{font-size:1.35rem;font-weight:600;color:var(--text);margin-bottom:.5rem}
.modal-sub{font-size:.875rem;color:var(--text-3);line-height:1.65;margin-bottom:1.5rem}
.modal-actions{display:flex;gap:.625rem;flex-direction:row}
.btn-sm{display:inline-flex;align-items:center;justify-content:center;gap:.375rem;padding:.8125rem 1.125rem;border-radius:.5rem;font-size:.875rem;font-weight:600;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;flex:1}
.btn-sm.outline{background:var(--bg);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(23,61,255,.3);color:var(--accent-texte, var(--primary))}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c}

/* ── MAIN ── */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;padding-top:var(--header-h);}
.topbar{height:var(--header-h);background:rgba(255,255,255,.95);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(23,61,255,.1);display:flex;align-items:center;justify-content:space-between;padding:0 1.5rem;position: fixed; top: 0; left: var(--sidebar-w); right: 0;z-index:100}
.topbar-left{display:flex;align-items:center;gap:.75rem;min-width:0;flex:1}
.topbar-title{font-family:var(--font-display);font-size:1.05rem;font-weight:400;color:var(--text);white-space:nowrap}
.topbar-breadcrumb{font-size:.875rem;color:var(--text-3);margin-top:1px}
.topbar-right{display:flex;align-items:center;gap:.5rem;flex-shrink:0}
.topbar-btn{width:2.375rem;height:2.375rem;border-radius:.6875rem;background:var(--bg);border:1px solid rgba(23,61,255,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);position:relative;text-decoration:none;flex-shrink:0}
.topbar-btn:hover{background:var(--grad-soft);color:var(--accent-texte, var(--primary))}
.topbar-btn svg{width:1.125rem;height:1.125rem}
.notif-badge{position:absolute;top:-.375rem;right:-.375rem;min-width:1.125rem;height:1.125rem;background:#ef4444;color:#fff;font-size:.875rem;font-weight:600;border-radius:.5rem;padding:0 .25rem;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}

.content{padding:1.5rem 1.75rem;flex:1;min-width:0}

/* ── PLAN ALERT ── */
.plan-alert{display:flex;align-items:center;gap:.75rem;background:rgba(245,158,11,.07);border:1px solid rgba(245,158,11,.2);border-radius:var(--radius);padding:.75rem 1rem;margin-bottom:1.125rem;font-size:.875rem;color:#92400e;flex-wrap:wrap}
.plan-alert svg{width:1.125rem;height:1.125rem;flex-shrink:0;color:#d97706}
.plan-alert a{color:#d97706;font-weight:600;text-decoration:underline;margin-left:.125rem}

/* ── HERO ── */
.social-hero{background:var(--sidebar);border-radius:var(--radius-lg);padding:1.75rem 2rem;margin-bottom:1.5rem;position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem}
.social-hero::before{content:'';position:absolute;top:-3.75rem;left:-3.75rem;width:16.25rem;height:16.25rem;background:radial-gradient(circle,rgba(23,61,255,.35) 0%,transparent 70%);pointer-events:none}
.social-hero::after{content:'';position:absolute;bottom:-2.5rem;right:-2.5rem;width:11.25rem;height:11.25rem;background:radial-gradient(circle,rgba(23,61,255,.22) 0%,transparent 70%);pointer-events:none}
.hero-text{position:relative;z-index:1;flex:1;min-width:12.5rem}
.hero-text h1{font-family:var(--font-display);font-size:1.45rem;font-weight:400;color:#fff;margin-bottom:.3125rem;line-height:1.2}
.hero-text h1 span{background:var(--grad-pink);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.hero-text p{font-size:.875rem;color:rgba(255,255,255,.45);line-height:1.6}
.hero-stats{display:flex;gap:1.25rem;position:relative;z-index:1;flex-shrink:0}

/* ── SEARCH ── */
.search-wrap{margin-bottom:1.25rem}
.search-inner{display:flex;align-items:center;gap:.625rem;background:var(--bg-card);border:1.5px solid var(--border-card);border-radius:.5rem;padding:.3125rem .375rem .3125rem 1.125rem;transition:var(--transition);box-shadow:0 1px 2px rgba(16,24,40,.08)}
.search-inner:focus-within{border-color:var(--primary);box-shadow:0 0 0 3px rgba(23,61,255,.1)}
.search-icon-el{width:1.0625rem;height:1.0625rem;color:var(--text-3);flex-shrink:0}
#searchInput{flex:1;border:none;background:transparent;font-family:var(--font-body);font-size:.875rem;color:var(--text);outline:none;padding:.5rem 0;min-width:0}
#searchInput::placeholder{color:var(--text-3)}
.search-clear{display:none;width:1.875rem;height:1.875rem;border-radius:50%;background:var(--bg);border:1px solid var(--border-card);color:var(--text-3);align-items:center;justify-content:center;flex-shrink:0;transition:var(--transition);cursor:pointer}
.search-clear.visible{display:flex}
.search-clear:hover{background:rgba(239,68,68,.08);color:#ef4444;border-color:#fca5a5}
.search-clear svg{width:.75rem;height:.75rem}
.search-status{font-size:.875rem;color:var(--text-3);margin-top:.5rem;min-height:1.25rem;display:none;align-items:center;gap:.4375rem}
.search-status.show{display:flex}
.search-spinner{width:.8125rem;height:.8125rem;border:2px solid rgba(23,61,255,.2);border-top-color:var(--primary);border-radius:50%;animation:spin .65s linear infinite;flex-shrink:0}
@keyframes spin{to{transform:rotate(360deg)}}

/* ── RESULTS BAR ── */
.results-bar{display:flex;align-items:center;justify-content:space-between;margin-bottom:1.125rem;flex-wrap:wrap;gap:.5rem}
.results-count{font-size:.875rem;color:var(--text-3)}
.results-count strong{color:var(--accent-texte, var(--primary));font-size:.88rem}
.sort-lbl{font-size:.875rem;color:var(--text-2);display:flex;align-items:center;gap:.5rem}
.sort-lbl select{min-height:2.5rem;padding:0 .625rem;border:1px solid var(--border);border-radius:.5rem;background:var(--bg-card);color:var(--text);font:inherit;font-size:.875rem}

/* ── GRID ── */
.social-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(17.5rem,1fr));gap:1.125rem;margin-bottom:2rem;transition:opacity .2s ease}
.social-grid.loading{opacity:.45;pointer-events:none}

/* ── CARD ── */
.pf-card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:1.375rem;overflow:hidden;transition:transform .28s var(--ease),box-shadow .28s var(--ease),border-color .2s;position:relative;display:flex;flex-direction:column;animation:cardIn .3s ease both}
@keyframes cardIn{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
.pf-card:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08);border-color:rgba(23,61,255,.22)}

.pf-card-hero{height:17.5rem;position:relative;overflow:hidden;flex-shrink:0}
.pf-card-hero::before{content:'';position:absolute;top:-1.875rem;right:-1.875rem;width:6.875rem;height:6.875rem;border-radius:50%;background:rgba(255,255,255,.1);pointer-events:none;z-index:2}
.pf-card-hero::after{content:'';position:absolute;bottom:0;left:0;right:0;height:70%;background:linear-gradient(to top,rgba(0,0,0,.68) 0%,rgba(0,0,0,.32) 38%,transparent 100%);pointer-events:none;z-index:2}

.pf-card-avatar-wrap{position:absolute;inset:0;z-index:1}
.pf-card-avatar{width:100%;height:100%;border-radius:0;border:none;display:flex;align-items:center;justify-content:center;font-family:var(--font-display);font-weight:400;font-size:4.2rem;color:#fff;overflow:hidden;box-shadow:none}
.pf-card-avatar img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block;transition:transform .45s var(--ease)}
.pf-card:hover .pf-card-avatar img{transform:scale(1.06)}

/* Nom / titre / localisation superposés sur la photo, en bas du hero, pour une lecture immédiate */
.pf-card-overlay-info{position:absolute;left:0;right:0;bottom:0;z-index:3;padding:.875rem 1rem .75rem;text-align:left}
.pf-card-overlay-info .pf-card-name{color:#fff;text-align:left;text-shadow:0 2px 8px rgba(0,0,0,.4);font-size:1.05rem;margin-bottom:.125rem}
.pf-card-overlay-info .pf-card-titre{color:#fff !important;opacity:.95;text-align:left;text-shadow:0 1px 6px rgba(0,0,0,.4);font-size:.875rem}
.pf-card-overlay-info .pf-card-loc{color:rgba(255,255,255,.85);justify-content:flex-start;margin-bottom:0}

/* Bouton like : positionné en haut-droit du hero, au-dessus de la photo */
.pf-card-like-btn{
  position:absolute;top:.75rem;right:.75rem;z-index:5;
  width:2.375rem;height:2.375rem;border-radius:50%;
  background:rgba(255,255,255,.22);
  backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);
  border:1.5px solid rgba(255,255,255,.4);
  display:flex;align-items:center;justify-content:center;
  transition:var(--transition);cursor:pointer;flex-shrink:0;
  padding:0
}
.pf-card-like-btn:hover:not(:disabled){background:rgba(255,255,255,.38);transform:scale(1.12)}
.pf-card-like-btn:active:not(:disabled){transform:scale(.95)}
.pf-card-like-btn:disabled{cursor:not-allowed;opacity:.4}
.pf-card-like-btn svg{width:1rem;height:1rem;display:block;transition:var(--transition);pointer-events:none}

.pf-card-body{padding:.875rem 1rem 1.125rem;text-align:center;flex:1;display:flex;flex-direction:column;align-items:center}
.pf-card-name{font-family:var(--font-display);font-size:.93rem;font-weight:400;color:var(--text);margin-bottom:.1875rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;width:100%}
.pf-card-titre{font-size:.875rem;font-weight:600;margin-bottom:.3125rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;width:100%}
.pf-card-loc{font-size:.875rem;color:var(--text-3);display:flex;align-items:center;justify-content:center;gap:.1875rem;margin-bottom:.75rem}
.pf-card-loc svg{width:.625rem;height:.625rem;flex-shrink:0}

.pf-card-skills{display:flex;gap:.25rem;flex-wrap:wrap;justify-content:center;margin-bottom:.875rem;min-height:1.375rem;width:100%}
.sk-pill{font-size:.875rem;font-weight:600;padding:.1875rem .5625rem;border-radius:.5rem;white-space:nowrap;max-width:7.5rem;overflow:hidden;text-overflow:ellipsis}
.sk-more{font-size:.875rem;font-weight:600;padding:.1875rem .5rem;border-radius:.5rem;background:var(--bg);color:var(--text-3);border:1px solid var(--border-card)}

.pf-card-stats{display:flex;justify-content:center;width:100%;border-top:1px solid var(--border-card);border-bottom:1px solid var(--border-card);margin-bottom:.875rem}
.pf-stat{flex:1;padding:.5625rem .25rem;text-align:center;border-right:1px solid var(--border-card)}
.pf-stat:last-child{border-right:none}
.pf-stat-val{font-family:var(--font-display);font-size:.9rem;font-weight:400;color:var(--text);line-height:1}
.pf-stat-lbl{font-size:.875rem;color:var(--text-3);font-weight:600;text-transform:none;letter-spacing:0;margin-top:.1875rem}

.pf-card-actions{display:flex;align-items:center;width:100%;margin-top:auto}
.btn-visit{flex:1;padding:.625rem .875rem;border-radius:.5rem;color:#fff;font-weight:600;font-size:.875rem;text-align:center;transition:var(--transition);text-decoration:none;display:flex;align-items:center;justify-content:center;gap:.3125rem;border:none;cursor:pointer;white-space:nowrap}
.btn-visit:hover{filter:brightness(1.1);transform:none}
.btn-visit svg{width:.75rem;height:.75rem;flex-shrink:0}

/* ── EMPTY ── */
.social-empty{grid-column:1/-1;text-align:center;padding:3.75rem 1.5rem;background:var(--bg-card);border-radius:var(--radius-lg);border:2px dashed rgba(23,61,255,.18)}
.social-empty svg{width:3.25rem;height:3.25rem;stroke:var(--primary);fill:none;opacity:.35;margin:0 auto .875rem;display:block}
.social-empty h3{font-family:var(--font-display);font-size:1.1rem;font-weight:400;color:var(--text);margin-bottom:.375rem}
.social-empty p{font-size:.875rem;color:var(--text-3)}

/* ── PAGINATION ── */
.pagination{display:flex;align-items:center;justify-content:center;gap:.5rem;margin-top:.5rem;flex-wrap:wrap}
.page-btn{min-width:2.375rem;height:2.375rem;padding:0 .625rem;border-radius:.625rem;display:flex;align-items:center;justify-content:center;font-size:.875rem;font-weight:600;color:var(--text-2);background:var(--bg-card);border:1px solid var(--border-card);transition:var(--transition);text-decoration:none;cursor:pointer}
.page-btn:hover:not(.disabled){border-color:var(--primary);color:var(--accent-texte, var(--primary));background:var(--grad-soft)}
.page-btn.active{background:var(--grad);color:#fff;border-color:transparent;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.page-btn.disabled{opacity:.38;pointer-events:none}
.page-dots{color:var(--text-3);padding:0 .125rem;line-height:2.375rem;font-size:.875rem}

/* ── TOAST ── */
#toast{position:fixed;bottom:1.25rem;left:50%;transform:translateX(-50%) translateY(70px);background:var(--sidebar);color:#fff;padding:.6875rem 1.125rem;border-radius:var(--radius-sm);font-size:.875rem;font-weight:600;box-shadow:0 10px 30px rgba(18,17,42,.35);display:flex;align-items:center;gap:.625rem;z-index:10002;min-width:12.5rem;max-width:calc(100vw - 2.5rem);border:1px solid rgba(255,255,255,.08);transition:transform .35s cubic-bezier(.22,1,.36,1),opacity .3s;opacity:0;pointer-events:none}
#toast.show{transform:translateX(-50%) translateY(0);opacity:1;pointer-events:auto}
#toast svg{width:1.125rem;height:1.125rem;flex-shrink:0}



/* ══ RESPONSIVE ══════════════════════════ */
@media(max-width:1024px){.topbar{left:0;right:0;}
  
  
  .main{margin-left:0}
  
  .content{padding:1rem}
  .topbar{padding:0 .875rem}
}
@media(max-width:900px){
  .social-grid{grid-template-columns:repeat(2,1fr);gap:.875rem}
}
@media(max-width:768px){
  .social-hero{padding:1.25rem 1.125rem}
  .hero-text h1{font-size:1.2rem}
}
/* Mobile : 2 colonnes obligatoires */
@media(max-width:600px){
  :root{--header-h:3.5rem}
  .content{padding:.75rem .625rem}
  .topbar{padding:0 .625rem}
  .topbar-title{font-size:.88rem}
  .topbar-breadcrumb{display:none}
  .social-grid{grid-template-columns:repeat(2,1fr);gap:.625rem}
  .pf-card-hero{height:11.875rem}
  .pf-card-avatar{font-size:2.8rem}
  .pf-card-overlay-info{padding:.625rem .625rem .5625rem}
  .pf-card-overlay-info .pf-card-name{font-size:.875rem}
  .pf-card-overlay-info .pf-card-titre{font-size:.875rem}
  .pf-card-body{padding:.625rem .625rem .875rem}
  .pf-card-loc{font-size:.875rem;margin-bottom:.5rem}
  .pf-card-skills{gap:.1875rem;margin-bottom:.625rem}
  .sk-pill,.sk-more{font-size:.875rem;padding:.125rem .4375rem}
  .pf-stat{padding:.4375rem .125rem}
  .pf-stat-val{font-size:.875rem}
  .pf-stat-lbl{font-size:.875rem}
  .btn-visit{font-size:.875rem;padding:.5rem .625rem}
  .btn-visit svg{width:.625rem;height:.625rem}
  .pf-card-like-btn{width:1.875rem;height:1.875rem;top:.4375rem;right:.4375rem}
  .pf-card-like-btn svg{width:.8125rem;height:.8125rem}
  .social-hero{padding:1rem .875rem}
  .hero-text h1{font-size:1rem}
  .hero-text p{font-size:.875rem}
}
@media(max-width:380px){
  .social-grid{gap:.5rem}
  .pf-card-hero{height:10.625rem}
  .pf-card-body{padding:.5rem .5rem .75rem}
  .hero-stats{gap:.75rem}
}






/* ── Page sobre (20/12/2026, D-054) : en-tête simple, galerie de cartes à vignette (façon Dribbble), compteurs discrets ── */
.social-hero{background:none!important;border:0!important;box-shadow:none!important;padding:.25rem 0 1.125rem!important;border-radius:0!important}
.social-hero::before,.social-hero::after{display:none!important}
.social-hero h1{background:none!important;-webkit-text-fill-color:currentColor!important;color:var(--text)!important}
.social-hero p{color:var(--text-2,#6b7280)!important;font-size:.9rem!important;max-width:60ch}
.social-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(15.625rem,1fr));gap:1.25rem}
.sc-card{display:flex;flex-direction:column;min-width:0;border:1px solid var(--border-card,#e5e7eb);border-radius:.875rem;background:var(--bg-card,#fff);overflow:hidden;padding:0!important;transition:border-color .15s}
.sc-card:hover{border-color:color-mix(in srgb,var(--sc-accent,#173dff) 55%,var(--border-card,#e5e7eb))}
.sc-shot{position:relative;display:block;width:100%;aspect-ratio:1/1;max-height:18.75rem;padding:0;border:0;overflow:hidden;cursor:pointer;background:color-mix(in srgb,var(--sc-accent,#173dff) 14%,var(--bg-card,#fff));color:var(--text)}
.sc-shot img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:50% 12%;display:block}
.sc-mono{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:3rem;font-weight:600;color:color-mix(in srgb,var(--sc-accent,#173dff) 60%,var(--text,#111827))}
.sc-shot:focus-visible{outline:2px solid #173dff;outline-offset:-2px}
.sc-info{display:flex;flex-direction:column;flex:1;gap:.25rem;min-width:0;padding:.875rem 1rem .75rem}
.sc-info p{margin:0}
.sc-who{display:flex;align-items:center;gap:.5rem;min-width:0}
.sc-who b{font-size:1rem;font-weight:600;line-height:1.3;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sc-vous{flex:0 0 auto;font-size:.875rem;font-weight:600;padding:1px .5rem;border-radius:999px;background:var(--border-card,#e5e7eb);color:var(--text)}
.sc-role{font-size:.875rem;line-height:1.4;color:var(--text-2,#4b5563);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}
.sc-loc{display:flex;align-items:center;gap:.3125rem;min-width:0;font-size:.875rem;color:var(--text-2,#6b7280)}
.sc-loc span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sc-loc svg{flex:0 0 auto;width:.8125rem;height:.8125rem;fill:none;stroke:currentColor;stroke-width:2}
.sc-skills{display:flex;gap:.375rem;min-width:0;margin-top:.375rem}
.sc-skills:empty{display:none}
.sc-skills span{min-width:0;font-size:.875rem;line-height:1.3;padding:.25rem .5625rem;border-radius:.4375rem;background:color-mix(in srgb,var(--sc-accent,#173dff) 9%,transparent);color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sc-stats{display:flex;align-items:center;gap:.375rem;padding:.5rem .625rem .625rem;border-top:1px solid var(--border-card,#e5e7eb);font-size:.875rem;font-weight:500;color:var(--text-2,#4b5563)}
.sc-like,.sc-views{display:inline-flex;align-items:center;gap:.375rem;font:inherit;color:inherit;min-height:2.5rem;padding:0 .625rem}
.sc-like{border:0;border-radius:.625rem;background:none;cursor:pointer;transition:background-color .15s,color .15s}
.sc-like:hover:not([disabled]){color:#e11d48;background:rgba(225,29,72,.1)}
.sc-like:focus-visible{outline:2px solid #e11d48;outline-offset:1px}
.sc-like[disabled]{cursor:default;opacity:1}
.sc-like svg,.sc-views svg{width:1.125rem;height:1.125rem;fill:none;stroke:currentColor;stroke-width:2;stroke-linejoin:round}
.sc-like.liked{color:#e11d48}.sc-like.liked svg{fill:currentColor;animation:sc-coeur .28s ease-out}
html[data-theme="dark"] .sc-like.liked,html[data-theme="dark"] .sc-like:hover:not([disabled]){color:#fb7185}
@keyframes sc-coeur{0%{transform:scale(.7)}60%{transform:scale(1.18)}100%{transform:none}}
@media(prefers-reduced-motion:reduce){.sc-like.liked svg{animation:none}}
/* Recherche fixe en haut au défilement, comme la page des offres (21/12/2026, D-055) */
.search-wrap{position:sticky;top:var(--header-h,4rem);z-index:40;margin-left:-1.75rem;margin-right:-1.75rem;padding:.625rem 1.75rem;background:var(--bg,#f4f3ff);transition:box-shadow .15s}
.search-wrap.is-stuck{box-shadow:0 1px 0 rgba(16,24,40,.08),0 6px 12px -8px rgba(16,24,40,.18)}
html[data-theme="dark"] .search-wrap{background:#000}
html[data-theme="dark"] .search-wrap.is-stuck{box-shadow:0 1px 0 rgba(255,255,255,.08)}
@media(max-width:768px){.search-wrap{margin-left:-1rem;margin-right:-1rem;padding:.5rem 1rem}}
@media(max-width:600px){.search-wrap{margin-left:calc(-1 * var(--content-pad,.625rem));margin-right:calc(-1 * var(--content-pad,.625rem));padding-left:var(--content-pad,.625rem);padding-right:var(--content-pad,.625rem)}}
</style>
</head>
<body>

<script>

function openLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.add("open");}
function closeLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.remove("open");}
</script>
<!-- LOGOUT MODAL -->
<div class="modal-overlay" id="logoutModal">
  <div class="modal-box">
    <div class="modal-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/>
        <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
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


<!-- SIDEBAR -->
<?php include resource_path('views/user/partials/sidebar.php'); ?>

<!-- MAIN -->
<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <div style="min-width:0">
        <div class="topbar-title">Explorer les portfolios</div>
        <div class="topbar-breadcrumb">Communauté › Réseau social</div>
      </div>
    </div>
    <div class="topbar-right">
      <?php if ($isLoggedIn): ?>
      <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 01-3.46 0"/>
        </svg>
        <?php $total_notif = ($nb_notifs ?? 0) + ($nb_support_unread ?? 0); if ($total_notif > 0): ?>
          <span class="notif-badge" id="notifBadge"><?= $total_notif > 99 ? '99+' : $total_notif ?></span>
        <?php else: ?>
          <span class="notif-badge" id="notifBadge" style="display:none">0</span>
        <?php endif; ?>
      </a>
      <?php else: ?>
      <a href="<?= BASE_PATH ?>/login" style="display:flex;align-items:center;gap:.375rem;padding:.5rem .875rem;border-radius:3.125rem;background:rgba(23,61,255,.1);border:1.5px solid rgba(23,61,255,.2);color:var(--accent-texte, var(--primary));font-size:.875rem;font-weight:600;text-decoration:none;transition:all .25s">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
        Connexion
      </a>
      <a href="<?= BASE_PATH ?>/register" style="display:flex;align-items:center;gap:.375rem;padding:.5rem .875rem;border-radius:3.125rem;background:var(--grad);color:#fff;font-size:.875rem;font-weight:600;text-decoration:none;box-shadow:0 4px 12px rgba(23,61,255,.3);transition:all .25s">
        Inscription
      </a>
      <?php endif; ?>
    </div>
  </header>

  <div class="content">

    <?php if ($jours_restants !== null && $jours_restants <= 7 && $jours_restants > 0): ?>
    <div class="plan-alert">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
      </svg>
      Votre abonnement <strong><?= htmlspecialchars($user_plan_name) ?></strong> expire dans
      <strong><?= $jours_restants ?> jour<?= $jours_restants > 1 ? 's' : '' ?></strong>.
      <a href="<?= BASE_PATH ?>/utilisateur/abonnement">Renouveler maintenant →</a>
    </div>
    <?php endif; ?>

    <!-- Recherche live -->
    <div class="search-wrap">
      <div class="search-inner">
        <svg class="search-icon-el" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <input
          type="text"
          id="searchInput"
          placeholder="Rechercher par nom, titre, ville…"
          value="<?= htmlspecialchars($search) ?>"
          autocomplete="off"
          spellcheck="false"
        >
        <button class="search-clear <?= $search ? 'visible' : '' ?>" id="searchClear" onclick="clearSearch()" aria-label="Effacer la recherche">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
        </button>
      </div>
      <div class="search-status" id="searchStatus"></div>
    </div>

    <!-- Barre résultats -->
    <div class="results-bar">
      <div class="results-count" id="resultsCount">
        <strong><?= $total_count ?></strong> portfolio<?= $total_count > 1 ? 's' : '' ?> publiés
      </div>
      <label class="sort-lbl">Trier
        <select id="socTri" onchange="doSearch(currentQuery || '', 1)">
          <?php foreach (['aimes' => 'Les plus aimés', 'vues' => 'Les plus vus', 'recents' => 'Les plus récents'] as $k => $l): ?><option value="<?= $k ?>"<?= $tri === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>

    <!-- Grille -->
    <div class="social-grid" id="socialGrid">
      <?php if (empty($portfolios)): ?>
      <div class="social-empty">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
        </svg>
        <h3>Aucun portfolio publié</h3>
        <p>Aucun portfolio disponible pour le moment.</p>
      </div>
      <?php else: ?>
        <?php foreach ($portfolios as $pf):
          $photoSrc = social_photo($pf);
          $c        = $pf['_colors'];
          echo renderCard([
            'id'      => $pf['id'],
            'slug'    => $pf['slug'],
            'fullname'=> trim($pf['nom'] . ' ' . $pf['prenom']),
            'initials'=> mb_strtoupper(mb_substr($pf['nom'] ?? 'H', 0, 1) . mb_substr($pf['prenom'] ?? 'P', 0, 1)),
            'titre'   => $pf['titre'] ?: 'Portfolio professionnel',
            'loc'     => $pf['localisation'] ?? '',
            'skills'  => array_slice($pf['competences'], 0, 3),
            'more'    => max(0, count($pf['competences']) - 3),
            'views'   => (int)$pf['nb_visites'],
            'likes'   => (int)$pf['nb_likes'],
            'liked'   => (int)$pf['user_liked'] > 0,
            'own'     => ($pf['owner_id'] == $user_id),
            'photo'   => $photoSrc,
            'heroBg'  => $c['heroBg'],
            'primary' => $c['primary'],
            'pillBg'  => $c['pillBg'],
          ]);
        endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Pagination -->
    <div id="paginationWrap">
      <?= renderPagination($page, $total_pages, $search) ?>
    </div>

  </div>
</div>

<!-- MODAL CONNEXION REQUISE (visiteurs) -->
<div id="loginModal" style="display:none;position:fixed;inset:0;background:rgba(10,9,30,.78);z-index:10003;align-items:flex-end;justify-content:center;padding:0;backdrop-filter:blur(10px)">
  <div style="background:#fff;border-radius:1.5rem 1.5rem 0 0;width:100%;padding:1.75rem 1.25rem 2.25rem;text-align:center;box-shadow:0 -20px 60px rgba(10,9,30,.3);animation:smUp .4s cubic-bezier(.22,1,.36,1) both">
    <div style="width:2.5rem;height:.25rem;background:rgba(0,0,0,.12);border-radius:.125rem;margin:0 auto 1.25rem"></div>
    <div style="width:4rem;height:4rem;border-radius:50%;background:#173dff;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;box-shadow:0 12px 30px rgba(23,61,255,.35)">
      <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" width="28" height="28"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
    </div>
    <div style="font-family:var(--font-display);font-size:1.2rem;color:var(--text);margin-bottom:.5rem">Connexion requise</div>
    <div style="font-size:.875rem;color:var(--text-3);line-height:1.6;margin-bottom:1.25rem">Pour liker un portfolio et soutenir ses créateurs,<br>créez un compte ou connectez-vous !</div>
    <div style="display:flex;flex-direction:column;gap:.625rem">
      <a href="<?= BASE_PATH ?>/register" style="display:flex;align-items:center;justify-content:center;gap:.5rem;width:100%;padding:.875rem 1.25rem;border-radius:3.125rem;background:#173dff;color:#fff;font-weight:600;font-size:.92rem;box-shadow:0 6px 20px rgba(23,61,255,.35);text-decoration:none">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
        Créer un compte
      </a>
      <a href="<?= BASE_PATH ?>/login" style="display:flex;align-items:center;justify-content:center;gap:.5rem;width:100%;padding:.75rem 1.25rem;border-radius:3.125rem;background:#f4f3ff;border:1.5px solid rgba(23,61,255,.2);color:#173dff;font-weight:600;font-size:.875rem;text-decoration:none">
        J'ai déjà un compte — Me connecter
      </a>
      <button onclick="closeLoginModal()" style="background:none;border:none;color:#94a3b8;font-size:.875rem;margin-top:.25rem;cursor:pointer;text-decoration:underline;padding:.5rem;font-family:inherit">Continuer sans compte</button>
    </div>
  </div>
</div>

<!-- ══ PORTFOLIO PREVIEW MODAL ══ -->
<div id="portfolioPreviewModal" style="display:none;position:fixed;inset:0;z-index:10000;background:rgba(10,10,30,.82);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);align-items:center;justify-content:center;padding:.75rem;">
  <div style="background:#fff;border-radius:1.25rem;width:100%;max-width:75rem;height:92vh;max-height:92vh;display:flex;flex-direction:column;box-shadow:0 40px 100px rgba(0,0,0,.45);overflow:hidden;animation:pfPopUp .25s ease;">
    <!-- Header -->
    <div style="display:flex;align-items:center;justify-content:space-between;padding:.875rem 1.125rem;border-bottom:1px solid rgba(0,0,0,.07);flex-shrink:0;gap:.75rem;background:#fafafa;">
      <div style="display:flex;align-items:center;gap:.5rem;font-size:.9rem;font-weight:600;color:#1a1a2c;min-width:0;">
        <svg viewBox="0 0 24 24" fill="none" stroke="#173dff" stroke-width="2" style="width:1rem;height:1rem;flex-shrink:0"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        <span id="pfPreviewTitle" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Portfolio</span>
      </div>
      <div style="display:flex;align-items:center;gap:.5rem;flex-shrink:0;">
        <a id="pfPreviewNewTab" href="#" target="_blank" rel="noopener"
           style="display:inline-flex;align-items:center;gap:.375rem;padding:.5rem .875rem;border-radius:.625rem;background:#173dff;color:#fff;font-size:.875rem;font-weight:600;text-decoration:none;box-shadow:0 3px 10px rgba(23,61,255,.3);transition:all .25s;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:.8125rem;height:.8125rem;"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
          Ouvrir dans un onglet
        </a>
        <button onclick="closePortfolioPreview()" aria-label="Fermer"
           style="width:2.125rem;height:2.125rem;border-radius:50%;background:rgba(239,68,68,.08);border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#ef4444;flex-shrink:0;transition:all .25s;">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:1rem;height:1rem;"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
    </div>
    <!-- URL bar -->
    <div style="display:none;align-items:center;gap:.5rem;padding:.4375rem 1rem;background:#F4F3FF;border-bottom:1px solid rgba(0,0,0,.06);flex-shrink:0;">
      <div style="display:flex;gap:.3125rem;flex-shrink:0;"><span style="width:.625rem;height:.625rem;border-radius:50%;background:rgba(100,116,139,.25);display:inline-block;"></span><span style="width:.625rem;height:.625rem;border-radius:50%;background:rgba(100,116,139,.25);display:inline-block;"></span><span style="width:.625rem;height:.625rem;border-radius:50%;background:rgba(100,116,139,.25);display:inline-block;"></span></div>
      <div style="flex:1;background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:3.125rem;padding:.3125rem .875rem;font-size:.875rem;color:#4a5568;display:flex;align-items:center;gap:.375rem;overflow:hidden;">
        <svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" style="width:.6875rem;height:.6875rem;flex-shrink:0;"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
        <span id="pfPreviewUrl" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
      </div>
    </div>
    <!-- Body -->
    <div style="flex:1;position:relative;min-height:0;">
      <div id="pfPreviewLoading" style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.875rem;background:#fff;z-index:2;transition:opacity .3s;">
        <div style="width:2.5rem;height:2.5rem;border:3px solid rgba(23,61,255,.15);border-top-color:#173dff;border-radius:50%;animation:pfSpin .8s linear infinite;"></div>
        <p style="font-size:.875rem;color:var(--text-3);font-weight:600;margin:0;">Chargement du portfolio…</p>
      </div>
      <iframe id="pfPreviewIframe" src="" title="Aperçu portfolio" style="width:100%;height:100%;border:none;display:block;" sandbox="allow-same-origin allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox"></iframe>
    </div>
  </div>
</div>
<style>
@keyframes pfPopUp { from { opacity:0; transform:scale(.96) translateY(12px); } to { opacity:1; transform:none; } }
@keyframes pfSpin  { to { transform:rotate(360deg); } }
.sc-open{margin-left:auto;min-height:2.5rem;padding:0 1.125rem;border:0;border-radius:.625rem;background:#173dff;color:#fff;font-family:inherit;font-size:.875rem;font-weight:600;cursor:pointer;transition:background-color .15s}
.sc-open:hover{background:#0f2fd0}
.sc-open:focus-visible{outline:2px solid #173dff;outline-offset:2px}
/* Aperçu : la fenêtre couvre l'écran (petite marge sur ordinateur, plein écran sur téléphone) */
#portfolioPreviewModal>div{max-width:none!important;height:100%!important;max-height:100%!important}
@media(max-width:768px){#portfolioPreviewModal{padding:0!important}#portfolioPreviewModal>div{border-radius:0!important;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}}
@media(max-width:600px){ #portfolioPreviewModal > div { height:97vh; border-radius:12px; } }
</style>

<div id="toast" role="status" aria-live="polite">
  <svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
  <span id="toastMsg"></span>
</div>

<script>
const BASE_PATH   = '<?= BASE_PATH ?>';
const IS_LOGGED_IN = <?= $isLoggedIn ? 'true' : 'false' ?>;
let currentPage   = <?= $page ?>;
let totalPages    = <?= $total_pages ?>;
let currentQuery  = <?= json_encode($search, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
let searchTimer   = null;
let abortCtrl     = null;

// ── SIDEBAR / MODALS ─────────────────────────

function openLogoutModal()  { document.getElementById('logoutModal').classList.add('open'); document.body.style.overflow='hidden'; }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('open'); document.body.style.overflow=''; }

// ── Portfolio Preview Modal ────────────────────────
function openPortfolioPreview(url, slug) {
  const modal   = document.getElementById('portfolioPreviewModal');
  const iframe  = document.getElementById('pfPreviewIframe');
  const loading = document.getElementById('pfPreviewLoading');
  const title   = document.getElementById('pfPreviewTitle');
  const urlBar  = document.getElementById('pfPreviewUrl');
  const newTab  = document.getElementById('pfPreviewNewTab');
  title.textContent = slug ? decodeURIComponent(slug) : 'Portfolio';
  urlBar.textContent = url.replace(/^https?:\/\//, '');
  newTab.href = url;
  loading.style.opacity = '1';
  loading.style.pointerEvents = 'auto';
  iframe.src = '';
  iframe.onload = function() {
    loading.style.opacity = '0';
    loading.style.pointerEvents = 'none';
  };
  iframe.src = url;
  modal.style.display = 'flex';
  document.body.style.overflow = 'hidden';
}
function closePortfolioPreview() {
  const modal  = document.getElementById('portfolioPreviewModal');
  const iframe = document.getElementById('pfPreviewIframe');
  modal.style.display = 'none';
  iframe.src = '';
  document.body.style.overflow = '';
}
document.getElementById('portfolioPreviewModal').addEventListener('click', function(e) {
  if (e.target === this) closePortfolioPreview();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') { closeLogoutModal(); closePortfolioPreview(); }
});
function openLoginModal()  { const m=document.getElementById('loginModal'); m.style.display='flex'; document.body.style.overflow='hidden'; }
function closeLoginModal() { const m=document.getElementById('loginModal'); m.style.display='none'; document.body.style.overflow=''; }
document.getElementById('loginModal').addEventListener('click', e => { if(e.target===e.currentTarget) closeLoginModal(); });
document.getElementById('logoutModal').addEventListener('click', e => { if (e.target === e.currentTarget) closeLogoutModal(); });
// Escape key handled above

// ── LIVE SEARCH ───────────────────────────────
const searchInput  = document.getElementById('searchInput');
const searchClear  = document.getElementById('searchClear');
const searchStatus = document.getElementById('searchStatus');
const socialGrid   = document.getElementById('socialGrid');
const resultsCount = document.getElementById('resultsCount');
const paginWrap    = document.getElementById('paginationWrap');

searchInput.addEventListener('input', () => {
  const val = searchInput.value; // garder les espaces pour l'affichage
  searchClear.classList.toggle('visible', val.trim().length > 0);
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => doSearch(val.trim(), 1), 280);
});
searchInput.addEventListener('keydown', e => { if (e.key === 'Enter') e.preventDefault(); });

function clearSearch() {
  searchInput.value = '';
  searchClear.classList.remove('visible');
  doSearch('', 1);
  searchInput.focus();
}

// Publication, retrait ou « J'aime » fait ailleurs (D-082) : même page, même recherche, relue sans effacer la grille.
window.phSocialMaj = async function () {
  if (document.querySelector('#pfPreviewModal.open, .search-spinner') || searchInput.value.trim() !== (currentQuery || '')) return;
  try {
    const url = new URL(window.location.pathname, window.location.origin);
    url.searchParams.set('ajax', '1'); url.searchParams.set('tri', document.getElementById('socTri').value); url.searchParams.set('q', currentQuery || ''); url.searchParams.set('page', String(currentPage || 1));
    const d = await (await fetch(url.toString())).json();
    if (!d.success) return;
    renderGrid(d.cards); updateResultsBar(d.total, currentQuery || ''); renderPaginJS(d.total_pages, currentPage || 1, currentQuery || ''); totalPages = d.total_pages;
  } catch (e) { /* prochaine fois */ }
};

async function doSearch(query, page) {
  currentQuery = query;
  currentPage  = page;

  // Spinner
  searchStatus.innerHTML = '<div class="search-spinner"></div> Recherche en cours…';
  searchStatus.classList.add('show');
  searchStatus.style.color = '';
  socialGrid.classList.add('loading');

  if (abortCtrl) abortCtrl.abort();
  abortCtrl = new AbortController();

  try {
    const url = new URL(window.location.pathname, window.location.origin);
    url.searchParams.set('ajax', '1');
    url.searchParams.set('tri', document.getElementById('socTri').value);
    url.searchParams.set('q', query);
    url.searchParams.set('page', String(page));

    const res  = await fetch(url.toString(), { signal: abortCtrl.signal });
    const data = await res.json();

    if (!data.success) throw new Error(data.message || 'Erreur serveur');

    renderGrid(data.cards);
    updateResultsBar(data.total, query);
    renderPaginJS(data.total_pages, page, query);
    totalPages = data.total_pages;

    // Mettre à jour l'URL proprement
    const newUrl = new URL(window.location.href);
    query ? newUrl.searchParams.set('q', query) : newUrl.searchParams.delete('q');
    const triUrl = document.getElementById('socTri').value;
    triUrl !== 'aimes' ? newUrl.searchParams.set('tri', triUrl) : newUrl.searchParams.delete('tri');
    page > 1 ? newUrl.searchParams.set('page', String(page)) : newUrl.searchParams.delete('page');
    history.replaceState({}, '', newUrl.toString());

    searchStatus.classList.remove('show');

  } catch (err) {
    if (err.name === 'AbortError') return;
    searchStatus.innerHTML = 'Erreur lors de la recherche.';
    searchStatus.style.color = '#f87171';
  } finally {
    socialGrid.classList.remove('loading');
  }
}

function renderGrid(cards) {
  if (!cards || cards.length === 0) {
    socialGrid.innerHTML = `
      <div class="social-empty">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
          <path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/>
        </svg>
        <h3>Aucun résultat</h3>
        <p>Essayez d'autres mots-clés ou vérifiez l'orthographe.</p>
      </div>`;
    return;
  }
  socialGrid.innerHTML = cards.map((c, i) => buildCard(c, i * 35)).join('');
}

// recherche fixe : ombre quand elle est collée en haut (D-055)
(function () {
  const w = document.querySelector('.search-wrap'); if (!w) return;
  let raf = 0;
  const maj = () => { raf = 0; const top = parseFloat(getComputedStyle(w).top) || 0; w.classList.toggle('is-stuck', w.getBoundingClientRect().top <= top + 0.5 && window.scrollY > 0); };
  window.addEventListener('scroll', () => { if (!raf) raf = requestAnimationFrame(maj); }, { passive: true });
  maj();
})();

function buildCard(c, delay) {
  // même balisage que renderCard() (app/Legacy/social.php) — carte sobre, D-054
  const shot = `<span class="sc-mono">${esc(c.initials)}</span>` + (c.photo ? `<img src="${esc(c.photo)}" alt="" loading="lazy" onerror="this.remove()">` : '');
  const noms = [];
  (c.skills || []).forEach(s => {
    const lab = String((s && typeof s === 'object') ? (s.nom || '') : (s || '')).replace(/^[^\p{L}\p{N}]+/u, '').replace(/\s*[\(\[].*$/u, '').trim();
    if (lab && noms.length < 3 && !noms.includes(lab)) noms.push(lab);
  });
  const tags = noms.slice(0, 2).map(n => `<span>${esc(n)}</span>`).join('');
  const lieu = c.loc ? `<p class="sc-loc"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><span>${esc(c.loc)}</span></p>` : '';
  const lkOnClick = c.own ? '' : `onclick="toggleLike(${c.id})"`;
  const lkDisable = c.own ? 'disabled title="Votre portfolio"' : `title="${c.liked ? 'Retirer le j’aime' : 'J’aime'}"`;
  const views = Number(c.views).toLocaleString('fr-FR').replace(/\u202f/g, '\u00a0');
  const url = BASE_PATH + '/portfolio/' + encodeURIComponent(c.slug);
  return `
<article class="sc-card" id="card-${c.id}" style="--sc-accent:${esc(c.primary || '#173dff')}">
  <button type="button" class="sc-shot" onclick="openPortfolioPreview('${url}', '${esc(c.slug)}')" aria-label="Voir le portfolio de ${esc(c.fullname || 'Profil')}">${shot}</button>
  <div class="sc-info">
    <div class="sc-who"><b>${esc(c.fullname || 'Profil')}</b>${c.own ? '<span class="sc-vous">Vous</span>' : ''}</div>
    <p class="sc-role">${esc(c.titre)}</p>
    ${lieu}
    <div class="sc-skills">${tags}</div>
  </div>
  <div class="sc-stats">
    <button type="button" class="sc-like ${c.liked ? 'liked' : ''}" id="like-btn-${c.id}" ${lkOnClick} ${lkDisable} aria-label="J’aime" aria-pressed="${c.liked ? 'true' : 'false'}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg><span class="like-val-${c.id}">${c.likes}</span></button>
    <span class="sc-views" title="Vues"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>${views}</span>
    <button type="button" class="sc-open" onclick="openPortfolioPreview('${url}', '${esc(c.slug)}')">Voir</button>
  </div>
</article>`;
}
function updateResultsBar(total, query) {
  resultsCount.innerHTML = query
    ? `<strong>${total}</strong> résultat${total > 1 ? 's' : ''} pour « ${esc(query)} »`
    : `<strong>${total}</strong> portfolio${total > 1 ? 's' : ''} publiés`;
}


function renderPaginJS(tp, pg, query) {
  if (tp <= 1) { paginWrap.innerHTML = ''; return; }
  const q = query ? '&q=' + encodeURIComponent(query) : '';
  let html = '<div class="pagination">';
  html += paginBtn('‹', pg - 1, pg <= 1, q);
  for (let i = 1; i <= tp; i++) {
    if (i === 1 || i === tp || Math.abs(i - pg) <= 1) {
      html += `<a class="page-btn ${i === pg ? 'active' : ''}" data-page="${i}" href="?page=${i}${q}">${i}</a>`;
    } else if (Math.abs(i - pg) === 2) {
      html += '<span class="page-dots">…</span>';
    }
  }
  html += paginBtn('›', pg + 1, pg >= tp, q);
  html += '</div>';
  paginWrap.innerHTML = html;
  paginWrap.querySelectorAll('.page-btn:not(.disabled)').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      const p = parseInt(btn.dataset.page);
      if (!isNaN(p)) { doSearch(currentQuery, p); window.scrollTo({top:0,behavior:'smooth'}); }
    });
  });
}

function paginBtn(label, p, disabled, q) {
  const cls = disabled ? 'disabled' : '';
  const svg = label === '‹'
    ? `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="15 18 9 12 15 6"/></svg>`
    : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="9 18 15 12 9 6"/></svg>`;
  return `<a class="page-btn ${cls}" data-page="${p}" href="?page=${p}${q}">${svg}</a>`;
}

// Relier la pagination PHP initiale
document.querySelectorAll('#paginationWrap .page-btn:not(.disabled)').forEach(btn => {
  btn.addEventListener('click', e => {
    e.preventDefault();
    const p = parseInt(btn.dataset.page);
    if (!isNaN(p)) { doSearch(currentQuery, p); window.scrollTo({top:0,behavior:'smooth'}); }
  });
});

// ── LIKE ──────────────────────────────────────
async function toggleLike(portfolioId) {
  if (!IS_LOGGED_IN) {
    openLoginModal();
    return;
  }
  const btn = document.getElementById('like-btn-' + portfolioId);
  if (!btn || btn.disabled || btn.dataset.enCours) return;
  btn.dataset.enCours = '1';
  // le cœur répond tout de suite ; en cas d'échec, il revient à son état d'avant
  const valEl = document.querySelector('.like-val-' + portfolioId);
  const etat = (aime, n) => {
    btn.classList.toggle('liked', aime);
    btn.setAttribute('aria-pressed', aime ? 'true' : 'false');
    btn.title = aime ? 'Retirer le j’aime' : 'J’aime';
    if (valEl) valEl.textContent = n;
  };
  const avant = btn.classList.contains('liked'), nAvant = parseInt(valEl ? valEl.textContent : '0', 10) || 0;
  etat(!avant, Math.max(0, nAvant + (avant ? -1 : 1)));

  try {
    const res  = await fetch(BASE_PATH + '/api/utilisateur/portfolio/like', {
      method : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body   : JSON.stringify({ portfolio_id: portfolioId })
    });
    const data = await res.json();

    if (data.success) {
      const liked = data.liked;
      const count = data.count;

      etat(liked, count);
      showToast(liked ? 'Ajouté à vos j’aime' : 'J’aime retiré', liked ? 'success' : 'info');
    } else {
      etat(avant, nAvant);
      showToast(data.message || 'Le j’aime n’a pas pu être enregistré.', 'error');
    }
  } catch (e) {
    etat(avant, nAvant);
    showToast('Connexion perdue, réessayez.', 'error');
  }
  delete btn.dataset.enCours;
}

// ── TOAST ─────────────────────────────────────
let toastTimer = null;
function showToast(msg, type = 'success') {
  const t   = document.getElementById('toast');
  const svg = t.querySelector('svg');
  document.getElementById('toastMsg').textContent = msg;
  svg.setAttribute('stroke', type === 'error' ? '#f87171' : type === 'info' ? '#94a3b8' : '#22c55e');
  t.classList.add('show');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
}

// ── ESCAPE HTML ───────────────────────────────
function esc(str) {
  if (!str) return '';
  return String(str)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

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