<?php $pfEditorMode = ((int) ($portfolioId ?? 0) > 0) || (string) request()->query('nouveau', '') !== ''; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= $portfolioId > 0 ? 'Modifier' : 'Créer' ?> un Portfolio – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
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
 --bg:#F4F3FF;--bg-card:#FFFFFF;--sidebar:#12112a;--sidebar-2:#1c1b38;
 --text:#1a1a2c;--text-2:#4a5568;--text-3:#94a3b8;
 --border:rgba(23,61,255,.15);--border-card:rgba(0,0,0,.07);
 --shadow:0 4px 24px rgba(23,61,255,.12);--shadow-lg:0 20px 60px rgba(23,61,255,.2);
 --radius:16px;--radius-sm:10px;--radius-lg:24px;
 --sidebar-w:270px;--header-h:60px;
 --font-display:'Instrument Serif',Georgia,serif;--font-body:'Nunito',sans-serif;
 --ease:cubic-bezier(.4,0,.2,1);--transition:all .25s var(--ease);
 --tpl-primary:#173dff;--tpl-secondary:#1230d6;
 --tpl-hero-bg:#173dff;
 --tpl-text:#1a1a2c;--tpl-bg:#f4f3ff;--tpl-card:#ffffff;
 --tpl-pill-bg:rgba(23,61,255,.1);--tpl-pill-color:#173dff;
}
html{height:100%;-webkit-text-size-adjust:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:inherit}
input,textarea,select{font-family:inherit;-webkit-appearance:none;appearance:none}
img{max-width:100%}
::-webkit-scrollbar{width:5px}
::-webkit-scrollbar-track{background:transparent}
::-webkit-scrollbar-thumb{background:rgba(23,61,255,.25);border-radius:10px}

/* FIXES RESPONSIFS GLOBAUX */
html,body{max-width:100%;overflow-x:hidden}
*,*::before,*::after{box-sizing:border-box}
.main{min-width:0;max-width:100%}
input,textarea,select,.form-input,.form-textarea,.form-select{max-width:100%;width:100%}

/* SIDEBAR */






































/* MAIN / TOPBAR */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;padding-top:var(--header-h);}
.topbar{height:var(--header-h);background:rgba(255,255,255,.95);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(23,61,255,.1);display:flex;align-items:center;justify-content:space-between;padding:0 24px;position:fixed;top:0;left:var(--sidebar-w);right:0;z-index:100;min-width:0}
.topbar-left{display:flex;align-items:center;gap:12px;min-width:0;flex:1}
.topbar-title{font-family:var(--font-display);font-size:1.15rem;font-weight:400;font-style:italic;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.topbar-breadcrumb{font-size:.7rem;color:var(--text-3);margin-top:1px;white-space:nowrap}
.topbar-right{display:flex;align-items:center;gap:6px;flex-shrink:0}
.topbar-btn{width:38px;height:38px;border-radius:11px;background:var(--bg);border:1px solid rgba(23,61,255,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);position:relative;text-decoration:none;flex-shrink:0}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--primary)}
.topbar-btn svg{width:18px;height:18px}
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:600;border-radius:8px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}

.btn-publish{padding:9px 18px;border-radius:8px;background:var(--grad);color:#fff;font-weight:600;font-size:.85rem;display:flex;align-items:center;gap:7px;transition:var(--transition);box-shadow:0 1px 2px rgba(16,24,40,.08);cursor:pointer;flex-shrink:0}
.btn-publish:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-publish .btn-publish-text{display:inline}
.btn-publish-icon{display:none;width:38px;height:38px;border-radius:50%;background:var(--grad);color:#fff;align-items:center;justify-content:center;box-shadow:0 1px 2px rgba(16,24,40,.08);cursor:pointer;flex-shrink:0;transition:var(--transition)}
.btn-publish-icon:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-publish-icon svg{width:18px;height:18px}
.btn-preview-page{padding:8px 14px;border-radius:8px;background:rgba(23,61,255,.1);border:1.5px solid rgba(23,61,255,.25);color:var(--primary);font-weight:600;font-size:.78rem;display:flex;align-items:center;gap:6px;transition:var(--transition);cursor:pointer;flex-shrink:0;text-decoration:none}
.btn-preview-page:hover{background:var(--grad-soft);border-color:var(--primary)}
.btn-preview-page .preview-text{display:inline}


/* CONTENU */
.content{padding:24px 28px;flex:1;min-width:0;max-width:100%}
.dash-grid{display:grid;grid-template-columns:1fr;gap:20px;align-items:start;min-width:0;max-width:100%}
.dash-grid>*{min-width:0;max-width:100%;overflow:hidden}

/* ALERTE ABONNEMENT */
.plan-alert{display:flex;align-items:center;gap:12px;background:rgba(245,158,11,.07);border:1px solid rgba(245,158,11,.2);border-radius:var(--radius);padding:12px 16px;margin-bottom:18px;font-size:.85rem;color:#92400e;flex-wrap:wrap;max-width:100%;overflow:hidden;word-break:break-word}
.plan-alert svg{width:18px;height:18px;flex-shrink:0;color:#d97706}
.plan-alert a{color:#d97706;font-weight:600;text-decoration:underline;margin-left:2px}
.limit-hero{display:flex;gap:18px;align-items:flex-start;background:rgba(220,38,38,.08);border:1px solid rgba(220,38,38,.22);border-radius:var(--radius,14px);padding:22px 24px;margin-bottom:22px;max-width:100%;box-sizing:border-box;overflow:hidden}
.limit-hero-icon{flex-shrink:0;width:44px;height:44px;border-radius:50%;background:rgba(220,38,38,.12);display:flex;align-items:center;justify-content:center;color:#dc2626}
.limit-hero-icon svg{width:22px;height:22px}
.limit-hero-body{min-width:0;flex:1}
.limit-hero-title{margin:0 0 6px;font-size:1.05rem;font-weight:600;color:#7f1d1d}
.limit-hero-text{margin:0 0 8px;font-size:.85rem;line-height:1.5;color:#4a1414;word-break:break-word}
.limit-hero-sub{color:#7f1d1d;opacity:.85}
.limit-hero-cta{display:inline-block;margin-top:6px;background:#dc2626;color:#fff !important;font-weight:600;font-size:.82rem;padding:10px 18px;border-radius:8px;text-decoration:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.limit-hero-cta:hover{box-shadow:0 1px 2px rgba(16,24,40,.08)}
.limit-hero-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:10px}
.limit-hero-actions .limit-hero-cta{margin-top:0}
.limit-hero-cta-outline{display:inline-block;background:transparent;color:#dc2626 !important;font-weight:600;font-size:.82rem;padding:10px 18px;border-radius:8px;text-decoration:none;border:1.5px solid rgba(220,38,38,.4)}
.limit-hero-cta-outline:hover{background:rgba(220,38,38,.06)}
.limit-hero.warn{background:rgba(245,158,11,.09);border-color:rgba(245,158,11,.28)}
.limit-hero.warn .limit-hero-icon{background:rgba(245,158,11,.15);color:#b45309}
.limit-hero.warn .limit-hero-title{color:#92400e}
.limit-hero.warn .limit-hero-text{color:#6b3d0a}
.limit-hero.warn .limit-hero-cta{background:#d97706;box-shadow:0 4px 14px rgba(217,119,6,.3)}
@media(max-width:600px){.limit-hero{flex-direction:column;padding:18px 16px;gap:12px}.limit-hero-icon{width:38px;height:38px}.limit-hero-cta,.limit-hero-cta-outline{width:100%;text-align:center;box-sizing:border-box}.limit-hero-actions{flex-direction:column}}

/* Alerte changement de template */
.template-change-alert{display:none;align-items:center;gap:10px;background:rgba(245,158,11,.08);border:1.5px solid rgba(245,158,11,.3);border-radius:var(--radius-sm);padding:10px 14px;margin-top:12px;font-size:.8rem;color:#92400e;animation:fadeIn .3s ease}
.template-change-alert.show{display:flex}
.template-change-alert svg{width:16px;height:16px;flex-shrink:0;color:#d97706}
@keyframes fadeIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}

/* PANELS */
.panel{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius-lg);padding:24px;min-width:0;max-width:100%;overflow:hidden}
.panel-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:20px}
.panel-title{font-family:var(--font-display);font-size:1.05rem;font-weight:400;color:var(--text);margin-bottom:3px}
.panel-sub{font-size:.78rem;color:var(--text-3)}
.panel-divider{height:1px;background:var(--border-card);margin:20px 0}
.section-block-title{display:flex;align-items:center;gap:8px;font-family:var(--font-display);font-size:.95rem;font-weight:600;color:var(--text);margin-bottom:4px;flex-wrap:wrap}
.section-block-title svg{width:18px;height:18px;color:var(--primary);flex-shrink:0}
.section-block-sub{font-size:.75rem;color:var(--text-3);margin-bottom:16px}

/* Ring */
.completion-ring{width:56px;height:56px;flex-shrink:0;position:relative}
.ring-svg{transform:rotate(-90deg)}
.ring-bg{fill:none;stroke:#f0efff;stroke-width:5}
.ring-fg{fill:none;stroke:url(#ringGrad);stroke-width:5;stroke-linecap:round;transition:stroke-dashoffset .8s ease}
.ring-text{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-size:.68rem;font-weight:400;color:var(--primary);font-family:var(--font-display)}

/* Formulaire */
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;min-width:0;max-width:100%}
.form-group{margin-bottom:14px;min-width:0;max-width:100%}
.form-label{display:flex;align-items:center;gap:6px;font-size:.77rem;font-weight:600;color:var(--text-2);margin-bottom:6px}
.form-label svg{width:13px;height:13px;color:var(--primary)}
.form-label .req{color:#f87171;margin-left:2px}
.form-input,.form-textarea,.form-select{width:100%;padding:11px 14px;background:var(--bg);border:1.5px solid rgba(0,0,0,.08);border-radius:var(--radius-sm);font-size:.875rem;color:var(--text);outline:none;transition:var(--transition)}
.slug-check-spinner{display:inline-block;width:9px;height:9px;border:2px solid rgba(23,61,255,.25);border-top-color:var(--primary);border-radius:50%;animation:slugSpin .6s linear infinite;vertical-align:middle}
@keyframes slugSpin{to{transform:rotate(360deg)}}
.form-input::placeholder,.form-textarea::placeholder{color:var(--text-3)}
.form-input:focus,.form-textarea:focus,.form-select:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(23,61,255,.1);background:#fff}
.form-textarea{resize:vertical;min-height:90px;line-height:1.6}
.input-group{position:relative}
.input-icon{position:absolute;left:13px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:var(--text-3);pointer-events:none}
.input-group .form-input{padding-left:40px}
.char-counter{text-align:right;font-size:.68rem;color:var(--text-3);margin-top:4px}
.char-counter span{color:var(--primary);font-weight:600}

/* Photo upload */
.photo-upload-area{display:flex;align-items:center;gap:18px;padding:16px;background:var(--bg);border-radius:var(--radius);border:2px dashed var(--border);margin-bottom:20px;transition:var(--transition);cursor:pointer}
.photo-upload-area:hover{border-color:var(--primary);background:var(--grad-soft)}
.photo-preview{width:66px;height:66px;border-radius:50%;background:var(--grad);display:flex;align-items:center;justify-content:center;font-size:1.3rem;font-weight:600;color:#fff;flex-shrink:0;overflow:hidden;position:relative;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.photo-preview img{width:100%;height:100%;object-fit:cover}
.photo-edit-overlay{position:absolute;inset:0;background:rgba(0,0,0,.45);border-radius:50%;display:flex;align-items:center;justify-content:center;opacity:0;transition:opacity .2s}
.photo-upload-area:hover .photo-edit-overlay{opacity:1}
.photo-edit-overlay svg{width:20px;height:20px;stroke:#fff;fill:none}
.photo-info h4{font-size:.88rem;font-weight:600;color:var(--text);margin-bottom:3px}
.photo-info p{font-size:.72rem;color:var(--text-3)}
.btn-change{display:inline-flex;align-items:center;gap:5px;background:var(--grad);color:#fff;padding:7px 14px;border-radius:8px;font-size:.73rem;font-weight:600;margin-top:8px;transition:var(--transition);cursor:pointer}
.btn-change:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}

/* Tags */
.skills-input-wrap{display:flex;flex-wrap:wrap;gap:7px;align-items:center;padding:10px 12px;background:var(--bg);border:1.5px solid rgba(0,0,0,.08);border-radius:var(--radius-sm);min-height:48px;cursor:text;transition:var(--transition)}
.skills-input-wrap:focus-within{border-color:var(--primary);box-shadow:0 0 0 3px rgba(23,61,255,.1);background:#fff}
.skills-input-wrap input[type="text"]{border:none;background:transparent;outline:none;font-size:.875rem;color:var(--text);flex:1;min-width:120px;-webkit-appearance:none;}
.skill-tag{background:var(--grad);color:#fff;font-size:.7rem;font-weight:600;padding:5px 11px;border-radius:8px;display:flex;align-items:center;gap:5px;box-shadow:0 1px 2px rgba(16,24,40,.08);animation:tagIn .2s ease}
@keyframes tagIn{from{transform:scale(.8);opacity:0}to{transform:scale(1);opacity:1}}
.skill-tag button{display:flex;background:rgba(255,255,255,.25);border-radius:50%;width:15px;height:15px;align-items:center;justify-content:center;font-size:.65rem;color:#fff;transition:.15s}
.skill-tag button:hover{background:rgba(255,255,255,.45)}
.lang-tag{background:var(--grad-blue);color:#fff;font-size:.7rem;font-weight:600;padding:5px 11px;border-radius:8px;display:flex;align-items:center;gap:5px;box-shadow:0 2px 8px rgba(79,172,254,.25);animation:tagIn .2s ease}
.lang-tag button{display:flex;background:rgba(255,255,255,.25);border-radius:50%;width:15px;height:15px;align-items:center;justify-content:center;font-size:.65rem;color:#fff;transition:.15s}
.lang-tag button:hover{background:rgba(255,255,255,.45)}

/* Sections dynamiques */
.dynamic-section{margin-bottom:8px}
.dyn-item{background:var(--bg);border:1px solid var(--border-card);border-radius:var(--radius);padding:16px;margin-bottom:10px;position:relative;transition:var(--transition)}
.dyn-item:hover{border-color:rgba(23,61,255,.2);background:#fefefe}
.dyn-item-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
.dyn-item-title{font-size:.82rem;font-weight:600;color:var(--text-2);display:flex;align-items:center;gap:7px}
.dyn-item-num{width:22px;height:22px;border-radius:50%;background:var(--grad);color:#fff;font-size:.65rem;font-weight:600;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.dyn-item-actions{display:flex;gap:6px}
.btn-dyn-remove{width:28px;height:28px;border-radius:7px;background:rgba(239,68,68,.06);display:flex;align-items:center;justify-content:center;color:#ef4444;transition:var(--transition)}
.btn-dyn-remove:hover{background:rgba(239,68,68,.12)}
.btn-dyn-remove svg{width:13px;height:13px}
.dyn-drag-handle{width:28px;height:28px;border-radius:7px;background:rgba(23,61,255,.06);display:flex;align-items:center;justify-content:center;color:var(--text-3);cursor:grab;transition:var(--transition);flex-shrink:0;touch-action:none}
.dyn-drag-handle:hover{background:rgba(23,61,255,.14);color:var(--primary)}
.dyn-drag-handle:active{cursor:grabbing}
.dyn-drag-handle svg{width:14px;height:14px;pointer-events:none}
.dyn-move-btn{width:24px;height:24px;border-radius:7px;background:var(--primary);border:none;display:flex;align-items:center;justify-content:center;color:#fff;cursor:pointer;transition:var(--transition);flex-shrink:0;padding:0;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.dyn-move-btn:hover{background:var(--primary-dark, #4f46e5);transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.dyn-move-btn:active{transform:scale(.92)}
.dyn-move-btn svg{pointer-events:none;stroke:#fff}
.dyn-move-btn:disabled{opacity:.3;cursor:not-allowed;box-shadow:none}
.dyn-item[draggable=true]{cursor:grabbing!important}
.dyn-item[draggable=true] *{cursor:grabbing!important}
.dyn-item.dyn-dragging{opacity:.15;transform:scale(.97) rotate(-.3deg);border-style:dashed;border-color:var(--primary)!important;background:rgba(23,61,255,.03)!important;transition:none;box-shadow:0 1px 2px rgba(16,24,40,.08) !important}
.dyn-item.dyn-drag-over{border-color:var(--primary)!important;background:rgba(23,61,255,.07)!important;box-shadow:0 0 0 2px rgba(23,61,255,.25);transform:translateY(-2px)}
.dyn-item.dyn-drag-over-below{border-bottom:5px solid var(--primary)!important;transform:translateY(10px) scale(1.01);transition:transform .18s cubic-bezier(.34,1.56,.64,1),box-shadow .18s;box-shadow:0 1px 2px rgba(16,24,40,.08) !important;background:rgba(23,61,255,.06)!important;z-index:2;position:relative}
.dyn-item.dyn-drag-over-above{border-top:5px solid var(--primary)!important;transform:translateY(-10px) scale(1.01);transition:transform .18s cubic-bezier(.34,1.56,.64,1),box-shadow .18s;box-shadow:0 1px 2px rgba(16,24,40,.08) !important;background:rgba(23,61,255,.06)!important;z-index:2;position:relative}
.dyn-drop-placeholder{height:72px;border:2.5px dashed var(--primary);border-radius:var(--radius);background:rgba(23,61,255,.1);margin-bottom:10px;display:flex;align-items:center;justify-content:center;gap:10px;color:var(--primary);font-size:.85rem;font-weight:600;pointer-events:none;animation:placeholder-pulse .55s ease-in-out infinite alternate;box-shadow:0 0 0 5px rgba(23,61,255,.12),0 8px 24px rgba(23,61,255,.15);letter-spacing:.04em;transition:none}
.dyn-drag-over-above{border-top:5px solid var(--primary)!important;box-shadow:0 1px 2px rgba(16,24,40,.08) !important;transform:translateY(-10px) scale(1.01);transition:transform .18s cubic-bezier(.34,1.56,.64,1),box-shadow .18s ease}
.dyn-drag-over-below{border-bottom:5px solid var(--primary)!important;box-shadow:0 1px 2px rgba(16,24,40,.08) !important;transform:translateY(10px) scale(1.01);transition:transform .18s cubic-bezier(.34,1.56,.64,1),box-shadow .18s ease}
@keyframes swapHighlight{0%{background:rgba(23,61,255,.08)}50%{background:rgba(23,61,255,.22)}100%{background:rgba(23,61,255,.08)}}
.dyn-item{transition:transform .18s cubic-bezier(.34,1.56,.64,1),box-shadow .18s ease}
.dyn-drop-placeholder::before{content:"";display:none}
@keyframes placeholder-pulse{from{background:rgba(23,61,255,.08);box-shadow:0 0 0 3px rgba(23,61,255,.1)}to{background:rgba(23,61,255,.16);box-shadow:0 0 0 6px rgba(23,61,255,.18),0 8px 28px rgba(23,61,255,.18)}}
@keyframes placeholder-pulse{from{background:rgba(23,61,255,.06)}to{background:rgba(23,61,255,.13)}}
#dyn-drag-ghost .dyn-item-header{background:rgba(23,61,255,.12)}
#dyn-drag-ghost .dyn-drag-handle{background:rgba(23,61,255,.2);color:var(--primary)}
@keyframes placeholder-pulse{from{background:rgba(23,61,255,.05);border-color:rgba(23,61,255,.4)}to{background:rgba(23,61,255,.13);border-color:rgba(23,61,255,.75)}}
.dyn-sort-hint{font-size:.65rem;color:var(--text-3);text-align:center;padding:6px 0 2px;letter-spacing:.06em;display:none}
.dyn-sect-has-items .dyn-sort-hint{display:block}
.btn-add-dyn{display:flex;align-items:center;gap:6px;padding:9px 16px;border-radius:8px;border:2px dashed rgba(23,61,255,.3);color:var(--primary);font-size:.8rem;font-weight:600;background:transparent;transition:var(--transition);width:100%;justify-content:center;margin-top:6px;cursor:pointer}
.btn-add-dyn:hover{border-color:var(--primary);background:var(--grad-soft)}
.btn-add-dyn svg{width:14px;height:14px}

/* Media upload */
.media-upload-zone{border:2px dashed rgba(23,61,255,.3);border-radius:var(--radius);padding:14px;background:var(--bg);transition:var(--transition);cursor:pointer;margin-top:8px}
.media-upload-zone:hover{border-color:var(--primary);background:var(--grad-soft)}
.media-upload-label{display:flex;align-items:center;gap:8px;font-size:.78rem;font-weight:600;color:var(--primary);pointer-events:none}
.media-upload-label svg{width:16px;height:16px;flex-shrink:0}
.media-upload-sub{font-size:.68rem;color:var(--text-3);margin-top:3px;pointer-events:none}
.media-preview-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(76px,1fr));gap:8px;margin-top:12px}
.media-preview-grid:empty{display:none}
.media-thumb{position:relative;border-radius:9px;overflow:hidden;background:#e9e8f5;border:2px solid var(--border-card);aspect-ratio:1/1;transition:var(--transition)}
.media-thumb:hover{transform:scale(1.03);box-shadow:0 1px 2px rgba(16,24,40,.08);border-color:var(--primary)}
.media-thumb img{width:100%;height:100%;object-fit:cover;display:block}
.media-type-badge{position:absolute;bottom:4px;left:4px;background:rgba(18,17,42,.72);color:#fff;font-size:.55rem;font-weight:600;padding:2px 5px;border-radius:3px;text-transform:none;pointer-events:none}
.media-thumb-remove{position:absolute;top:4px;right:4px;width:20px;height:20px;border-radius:50%;background:rgba(239,68,68,.9);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.7rem;cursor:pointer;border:none;transition:var(--transition);z-index:3;box-shadow:0 1px 2px rgba(16,24,40,.08);line-height:1}
.media-thumb-remove:hover{background:#ef4444;transform:scale(1.15)}
.media-uploading-dot{position:absolute;bottom:4px;left:50%;transform:translateX(-50%);width:8px;height:8px;border-radius:50%;background:var(--primary);box-shadow:0 0 0 0 rgba(23,61,255,.5);animation:uploadPulse 1s infinite}
.vp-uploading-dot{position:absolute;top:10px;right:10px;width:10px;height:10px;border-radius:50%;background:#f59e0b;box-shadow:0 0 0 0 rgba(245,158,11,.5);animation:uploadPulse 1s infinite;z-index:10}
@keyframes uploadPulse{0%{box-shadow:0 0 0 0 rgba(23,61,255,.6)}70%{box-shadow:0 0 0 8px rgba(23,61,255,0)}100%{box-shadow:0 0 0 0 rgba(23,61,255,0)}}
.media-thumb.uploading img{opacity:.6}
.media-upload-progress{position:absolute;inset:0;background:rgba(10,9,30,.66);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;z-index:6;border-radius:inherit;padding:6px}
.media-upload-progress-pct{color:#fff;font-size:.82rem;font-weight:600;letter-spacing:.02em;text-shadow:0 1px 3px rgba(0,0,0,.5)}
.media-upload-progress-track{width:78%;height:5px;background:rgba(255,255,255,.28);border-radius:99px;overflow:hidden}
.media-upload-progress-fill{height:100%;width:0%;background:#818cf8;border-radius:99px;transition:width .12s linear}
.vp-upload-progress{position:absolute;inset:0;background:rgba(10,9,30,.72);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;z-index:11;border-radius:inherit}
.vp-upload-progress-label{color:rgba(255,255,255,.8);font-size:.62rem;font-weight:600;text-transform:none;letter-spacing:0}
.vp-upload-progress-pct{color:#fff;font-size:1.05rem;font-weight:600}
.vp-upload-progress-track{width:70%;height:6px;background:rgba(255,255,255,.28);border-radius:99px;overflow:hidden}
.vp-upload-progress-fill{height:100%;width:0%;background:#818cf8;border-radius:99px;transition:width .12s linear}

/* Video player */
.video-player-wrap{position:relative;border-radius:12px;overflow:hidden;background:#0d0c20;margin-top:10px;box-shadow:0 6px 24px rgba(0,0,0,.2);border:1px solid rgba(255,255,255,.06)}
.video-player-wrap video{width:100%;display:block;max-height:200px;object-fit:contain;background:#0d0c20}
.vp-controls{position:absolute;bottom:0;left:0;right:0;background:linear-gradient(transparent,rgba(13,12,32,.9));padding:18px 10px 8px;display:flex;flex-direction:column;gap:6px;opacity:0;transition:opacity .25s ease}
.video-player-wrap:hover .vp-controls,.video-player-wrap.paused .vp-controls{opacity:1}
.vp-progress{width:100%;height:4px;background:rgba(255,255,255,.2);border-radius:2px;cursor:pointer}
.vp-progress-fill{height:100%;border-radius:2px;background:var(--grad);pointer-events:none;width:0%}
.vp-bottom{display:flex;align-items:center;gap:8px}
.vp-btn{width:28px;height:28px;border-radius:7px;background:rgba(255,255,255,.12);color:#fff;display:flex;align-items:center;justify-content:center;transition:var(--transition);flex-shrink:0;border:1px solid rgba(255,255,255,.1)}
.vp-btn:hover{background:rgba(23,61,255,.5)}
.vp-btn svg{width:13px;height:13px}
.vp-time{font-size:.65rem;color:rgba(255,255,255,.7);margin-left:2px;white-space:nowrap}
.vp-play-overlay{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;pointer-events:none}
.vp-play-big{width:46px;height:46px;border-radius:50%;background:rgba(255,255,255,.15);backdrop-filter:blur(8px);border:2px solid rgba(255,255,255,.3);display:flex;align-items:center;justify-content:center;transition:var(--transition)}
.vp-play-big svg{width:18px;height:18px;color:#fff}
.video-player-wrap.playing .vp-play-big{opacity:0}
.video-player-wrap:hover .vp-play-big{opacity:1}
.vp-remove{position:absolute;top:8px;right:8px;width:26px;height:26px;border-radius:50%;background:rgba(239,68,68,.85);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.8rem;cursor:pointer;border:none;transition:var(--transition);z-index:5}
.vp-remove:hover{background:#ef4444;transform:scale(1.1)}

/* TEMPLATES — nouveau design identique à la page CV */
.template-row {
 display: flex;
 flex-direction: row;
 flex-wrap: nowrap;
 gap: 12px;
 margin-top: 16px;
 overflow-x: auto;
 overflow-y: visible;
 padding-bottom: 10px;
 scroll-snap-type: x mandatory;
 -webkit-overflow-scrolling: touch;
 scrollbar-width: thin;
 scrollbar-color: rgba(23,61,255,.25) transparent;
 align-items: stretch;
}
.template-row::-webkit-scrollbar { height: 4px; }
.template-row::-webkit-scrollbar-thumb { background: rgba(23,61,255,.25); border-radius: 4px; }
.template-item {
 border-radius: var(--radius-sm);
 overflow: hidden;
 border: 2.5px solid var(--border-card);
 cursor: pointer;
 transition: var(--transition);
 position: relative;
 background: var(--bg-card);
 flex: 0 0 140px;
 width: 140px;
 min-width: 140px;
 scroll-snap-align: start;
}
.template-item:hover { border-color: var(--primary); transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.template-item.selected { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(23,61,255,.25); }
.template-item.locked { opacity: .8; }
/* THUMB */
.template-thumb {
 height: 130px;
 position: relative;
 overflow: hidden;
 display: flex;
 align-items: stretch;
}
/* MAQUETTE MINI PORTFOLIO */
.tpl-mockup {
 width: 100%;
 display: flex;
 flex-direction: column;
 background: #fff;
 border-radius: 4px;
 overflow: hidden;
 margin: 10px;
 box-shadow: 0 4px 14px rgba(0,0,0,.18);
 flex-shrink: 0;
}
.tpl-mock-hero {
 display: flex;
 align-items: center;
 gap: 6px;
 padding: 8px;
 flex-shrink: 0;
}
.tpl-mock-avatar {
 width: 20px;
 height: 20px;
 border-radius: 50%;
 background: rgba(255,255,255,.35);
 flex-shrink: 0;
}
.tpl-mock-info { flex: 1; display: flex; flex-direction: column; gap: 3px; }
.tpl-mock-line {
 height: 3px;
 border-radius: 2px;
 background: rgba(0,0,0,.1);
}
.tpl-mock-line.wide { width: 80%; }
.tpl-mock-line.med { width: 55%; }
.tpl-mock-line.full { width: 100%; }
.tpl-mock-body { flex: 1; padding: 6px 8px; display: flex; flex-direction: column; gap: 6px; }
.tpl-mock-section { display: flex; flex-direction: column; gap: 4px; }
.tpl-mock-stitle {
 height: 2.5px;
 width: 45%;
 border-radius: 2px;
 margin-bottom: 2px;
 opacity: .7;
}
/* BADGES */
.tpl-badges {
 position: absolute;
 top: 8px;
 left: 8px;
 display: flex;
 flex-direction: column;
 gap: 4px;
}
.tpl-badge {
 display: inline-flex;
 align-items: center;
 gap: 4px;
 padding: 2px 8px;
 border-radius:8px;
 font-size: .58rem;
 font-weight: 600;
 backdrop-filter: blur(8px);
 white-space: nowrap;
}
.tpl-badge svg { width: 8px; height: 8px; flex-shrink: 0; }
.tpl-locked-badge { background: rgba(23,61,255,.25); color: #fff; border: 1px solid rgba(23,61,255,.4); text-shadow: 0 1px 3px rgba(0,0,0,.3); }
.tpl-free-badge { background: rgba(6,214,160,.2); color: #06d6a0; border: 1px solid rgba(6,214,160,.35); }
/* HOVER OVERLAY avec boutons */
.tpl-hover-overlay {
 display: none;
 position: absolute;
 inset: 0;
 align-items: center;
 justify-content: center;
 gap: 5px;
 padding: 6px 8px;
 background: rgba(10,9,30,.6);
 flex-wrap: wrap;
}
.tpl-preview-btn, .tpl-select-btn {
 display: flex;
 align-items: center;
 gap: 5px;
 padding: 6px 12px;
 border-radius:8px;
 font-size: .72rem;
 font-weight: 600;
 border: none;
 cursor: pointer;
 transition: var(--transition);
 font-family: var(--font-body);
}
.tpl-preview-btn { background: rgba(23,61,255,.08); color: var(--primary); border: 1px solid rgba(23,61,255,.2) !important; }
.tpl-preview-btn:hover { background: rgba(23,61,255,.16); }
.tpl-select-btn { background: var(--grad); color: #fff; }
.tpl-select-btn:hover { opacity: .88; }
.tpl-preview-btn svg, .tpl-select-btn svg { width: 11px; height: 11px; stroke: currentColor; fill: none; }
.tpl-hover-hint {
 display: flex; align-items: center; gap: 6px; color: #fff;
 font-size: .8rem; font-weight: 600; background: rgba(23,61,255,.85);
 padding: 8px 16px; border-radius:8px; backdrop-filter: blur(4px);
 pointer-events: none;
}
/* ── INLINE PREVIEW MODAL ── */
.inline-preview-overlay {
 display: none;
 position: fixed;
 top: 0; left: 0; right: 0; bottom: 0;
 width: 100%; height: 100%;
 background: rgba(10,9,30,.95);
 z-index: 10002;
 flex-direction: column;
 backdrop-filter: blur(10px);
 overflow: hidden;
}
.inline-preview-overlay.open { display: flex; animation: tplFadeIn .2s ease both; }
.inline-preview-topbar {
 position: sticky;
 top: 0; left: 0; right: 0;
 z-index: 2;
 display: flex; align-items: center; justify-content: space-between;
 padding: 10px 18px;
 min-height: 56px;
 box-sizing: border-box;
 background: #fff;
 border-bottom: 1px solid #e5e7eb;
 flex-shrink: 0;
 gap: 10px;
 padding-top: max(10px, env(safe-area-inset-top, 10px));
}
.inline-preview-title {
 font-family: var(--font-display, sans-serif); font-size: .92rem; font-weight: 600;
 color: var(--text, #1a1a2e); display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0;
}
.inline-preview-title svg { width: 15px; height: 15px; stroke: var(--primary,#173dff); fill: none; stroke-width: 2; flex-shrink: 0; }
.inline-preview-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
.btn-inline-newtab {
 display: flex; align-items: center; gap: 6px; padding: 8px 14px;
 border-radius:8px; background: #173dff; color: #fff; font-weight: 600;
 font-size: .8rem; border: none; cursor: pointer; text-decoration: none;
 transition: all .2s; white-space: nowrap;
}
.btn-inline-newtab:hover { opacity: .88; }
.btn-inline-newtab svg { width: 13px; height: 13px; stroke: #fff; fill: none; flex-shrink: 0; }
.btn-inline-close {
 width: 36px; height: 36px; border-radius: 50%; background: rgba(94,110,140,.15);
 display: flex; align-items: center; justify-content: center; border: none;
 cursor: pointer; transition: all .2s; color: #444; flex-shrink: 0;
 touch-action: manipulation;
}
.btn-inline-close:hover, .btn-inline-close:active { background: rgba(239,68,68,.18); color: #ef4444; }
.btn-inline-close svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 2.5; }
.inline-preview-frame {
 flex: 1;
 border: none;
 display: block;
 width: 100%;
 min-height: 0;
 -webkit-overflow-scrolling: touch;
}

/* MARQUE SÉLECTION */
.tpl-selected-mark {
 position: absolute;
 top: 6px;
 right: 6px;
 width: 22px;
 height: 22px;
 border-radius: 50%;
 background: var(--grad);
 display: flex;
 align-items: center;
 justify-content: center;
 box-shadow:0 1px 2px rgba(16,24,40,.08);
 z-index: 5;
}
.tpl-selected-mark svg { width: 12px; height: 12px; stroke: #fff; }
/* FOOTER */
.tpl-item-footer {
 padding: 8px 10px;
 background: var(--bg-card);
 border-top: 1px solid var(--border-card);
 display: flex;
 align-items: center;
 justify-content: space-between;
 gap: 4px;
}
.tpl-item-name {
 font-size: .68rem;
 font-weight: 600;
 color: var(--text-2);
 white-space: nowrap;
 overflow: hidden;
 text-overflow: ellipsis;
 flex: 1;
}
.template-item.selected .tpl-item-name { color: var(--primary); }
.tpl-chosen-tag {
 font-size: .58rem;
 font-weight: 600;
 color: var(--primary);
 background: rgba(23,61,255,.12);
 padding: 2px 7px;
 border-radius:8px;
 white-space: nowrap;
 border: 1px solid rgba(23,61,255,.2);
 flex-shrink: 0;
}
.tpl-empty{padding:24px 16px;text-align:center;color:var(--text-3);font-size:.82rem;border:2px dashed rgba(23,61,255,.2);border-radius:var(--radius);margin-top:14px}
.tpl-empty svg{width:36px;height:36px;margin-bottom:8px;opacity:.4;stroke:var(--primary);display:block;margin-left:auto;margin-right:auto}

/* Boutons actions */
.btn-save{padding:12px 24px;border-radius:8px;background:var(--grad);color:#fff;font-weight:600;font-size:.88rem;display:inline-flex;align-items:center;gap:8px;transition:var(--transition);box-shadow:0 1px 2px rgba(16,24,40,.08);cursor:pointer;border:none}
.btn-save:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-save svg{width:16px;height:16px}
.btn-secondary{padding:12px 20px;border-radius:8px;background:var(--bg);border:1.5px solid var(--border-card);color:var(--text-2);font-weight:600;font-size:.85rem;transition:var(--transition);cursor:pointer}
.btn-secondary:hover{border-color:var(--primary);color:var(--primary);background:var(--grad-soft)}
.form-actions{display:flex;align-items:center;gap:10px;margin-top:6px;flex-wrap:wrap}

/* MODAL UPGRADE TEMPLATE */
.upgrade-tpl-overlay{display:none;position:fixed;inset:0;background:rgba(10,9,30,.78);z-index:10003;align-items:flex-end;justify-content:center;padding:0;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);overscroll-behavior:contain}
.upgrade-tpl-overlay.show{display:flex;animation:smFadeIn .3s ease both}
.upgrade-tpl-modal{background:#fff;border-radius:24px 24px 0 0;width:100%;max-width:100%;padding:28px 20px 36px;text-align:center;box-shadow:0 -20px 60px rgba(10,9,30,.3);animation:smUp .4s cubic-bezier(.22,1,.36,1) both;max-height:92vh;overflow-y:auto}
.upgrade-tpl-modal::before{content:'';display:block;width:40px;height:4px;background:rgba(0,0,0,.12);border-radius:2px;margin:0 auto 20px}
.upgrade-tpl-icon{width:64px;height:64px;border-radius:50%;background:#173dff;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.upgrade-tpl-icon svg{width:28px;height:28px;stroke:#fff;fill:none;stroke-width:2.5}
.upgrade-tpl-title{font-family:var(--font-display);font-size:1.2rem;font-weight:400;color:var(--text);margin-bottom:8px}
.upgrade-tpl-sub{font-size:.85rem;color:var(--text-3);line-height:1.6;margin-bottom:20px}
.upgrade-tpl-plan-name{display:inline-flex;align-items:center;gap:6px;background:rgba(23,61,255,.1);border:1px solid rgba(23,61,255,.3);border-radius:8px;padding:6px 14px;font-size:.8rem;font-weight:600;color:#173dff;margin-bottom:20px}
.upgrade-tpl-actions{display:flex;flex-direction:column;gap:10px}
.btn-upgrade-now{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px 20px;border-radius:8px;background:#173dff;color:#fff;font-weight:600;font-size:.92rem;transition:var(--transition);box-shadow:0 1px 2px rgba(16,24,40,.08);text-decoration:none;cursor:pointer;border:none}
.btn-upgrade-now:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-choose-other{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px 20px;border-radius:8px;background:var(--bg);border:1.5px solid rgba(23,61,255,.2);color:var(--primary);font-weight:600;font-size:.85rem;transition:var(--transition);cursor:pointer;border:none}
.btn-choose-other:hover{background:var(--grad-soft);border-color:var(--primary)}
.btn-close-sm{background:none;border:none;color:var(--text-3);font-size:.82rem;margin-top:8px;cursor:pointer;text-decoration:underline;padding:8px}
.btn-close-sm:hover{color:var(--text)}

/* Modal template */
.tpl-modal-overlay{display:none;position:fixed;inset:0;background:rgba(10,9,30,.92);z-index:9999;align-items:center;justify-content:center;padding:0;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);overscroll-behavior:contain}
.tpl-modal-overlay.show{display:flex;animation:tplFadeIn .25s ease both}
@keyframes tplFadeIn{from{opacity:0}to{opacity:1}}
.tpl-modal{background:#fff;border-radius:0;width:100%;max-width:100%;height:100vh;max-height:100vh;overflow:hidden;display:flex;flex-direction:column;box-shadow:none;animation:tplModalUp .35s cubic-bezier(.22,1,.36,1) both}
@keyframes tplModalUp{from{transform:translateY(40px);opacity:0}to{transform:translateY(0);opacity:1}}
.tpl-modal-header{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:12px 16px;border-bottom:1px solid rgba(0,0,0,.08);flex-shrink:0;background:#f8f7ff;flex-wrap:wrap}
.tpl-modal-title{font-family:var(--font-display);font-size:.95rem;font-weight:600;color:var(--text);display:flex;align-items:center;gap:8px;flex:1;min-width:0;overflow:hidden}
.tpl-modal-title svg{flex-shrink:0}
.tpl-modal-title span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tpl-modal-actions{display:flex;align-items:center;gap:6px;flex-shrink:0}
.btn-tpl-close{width:34px;height:34px;border-radius:10px;background:var(--bg);border:1px solid var(--border-card);display:flex;align-items:center;justify-content:center;color:var(--text-2);font-size:1rem;font-weight:600;transition:var(--transition);cursor:pointer;flex-shrink:0;touch-action:manipulation}.btn-tpl-close svg{width:16px;height:16px;stroke:currentColor;fill:none;}
.btn-tpl-close:hover,.btn-tpl-close:active{background:#fee2e2;color:#ef4444;border-color:#fca5a5}
.btn-tpl-select{padding:8px 16px;border-radius:8px;background:var(--grad);color:#fff;font-weight:600;font-size:.8rem;transition:var(--transition);border:none;cursor:pointer;display:flex;align-items:center;gap:5px;box-shadow:0 1px 2px rgba(16,24,40,.08);touch-action:manipulation;white-space:nowrap}
.btn-tpl-select:hover,.btn-tpl-select:active{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-tpl-select.locked-plan{background:#173dff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-tpl-select.locked-plan:hover{box-shadow:0 1px 2px rgba(16,24,40,.08)}
.tpl-device-wrap{display:flex;gap:2px;background:var(--bg);border:1px solid rgba(23,61,255,.18);border-radius:10px;padding:3px}
.tpl-dev-btn{width:30px;height:30px;border-radius:7px;display:flex;align-items:center;justify-content:center;color:var(--text-3);background:none;border:none;cursor:pointer;transition:var(--transition);touch-action:manipulation}
.tpl-dev-btn:hover,.tpl-dev-btn:active{color:var(--primary);background:rgba(23,61,255,.08)}
.tpl-dev-btn.active{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.tpl-dev-btn svg{width:14px;height:14px}
.tpl-modal-urlbar{display:flex;align-items:center;gap:8px;padding:7px 16px;background:#f4f3ff;border-bottom:1px solid rgba(23,61,255,.12);flex-shrink:0}
.tpl-urlbar-dots{display:flex;gap:4px;flex-shrink:0}
.tpl-urlbar-dot{width:10px;height:10px;border-radius:50%}
.tpl-urlbar-dot:nth-child(1){background:#ff5f57}
.tpl-urlbar-dot:nth-child(2){background:#febc2e}
.tpl-urlbar-dot:nth-child(3){background:#28c840}
.tpl-urlbar-inner{flex:1;min-width:0;background:#fff;border:1px solid rgba(23,61,255,.2);border-radius:8px;padding:4px 12px;font-size:.7rem;color:var(--text-2);display:flex;align-items:center;gap:6px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;max-width:100%}
.tpl-urlbar-lock{flex-shrink:0;color:#22c55e}
.tpl-urlbar-lock svg{width:10px;height:10px;display:block}
.tpl-modal-body{flex:1;overflow:hidden;position:relative;background:#e8e7f8;display:flex;align-items:center;justify-content:center;transition:background .3s;min-height:0}
.tpl-device-frame{position:relative;background:#fff;border-radius:0;overflow:hidden;transition:all .4s cubic-bezier(.22,1,.36,1);box-shadow:0 8px 40px rgba(10,9,30,.25);width:100%;height:100%;max-width:100%;max-height:100%}
.tpl-modal-body.device-tablet .tpl-device-frame{width:min(768px,100%);height:100%;border-radius:12px;border:6px solid #1e1c3a;margin:8px 0}
.tpl-modal-body.device-mobile .tpl-device-frame{width:min(390px,calc(100% - 20px));height:min(calc(100% - 20px),760px);border-radius:32px;border:8px solid #1e1c3a;margin:10px 0}
.tpl-device-notch{display:none;position:absolute;top:0;left:50%;transform:translateX(-50%);width:100px;height:22px;background:#1e1c3a;border-radius:0 0 16px 16px;z-index:10;pointer-events:none}
.tpl-modal-body.device-mobile .tpl-device-notch{display:block}
.tpl-device-home{display:none;position:absolute;bottom:6px;left:50%;transform:translateX(-50%);width:80px;height:3px;background:rgba(255,255,255,.3);border-radius:2px;pointer-events:none;z-index:10}
.tpl-modal-body.device-mobile .tpl-device-home,.tpl-modal-body.device-tablet .tpl-device-home{display:block}
.tpl-device-frame iframe{width:100%;height:100%;border:none;display:block;transition:opacity .3s;opacity:0}
.tpl-device-frame iframe.loaded{opacity:1}
.tpl-modal-loading{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:#f4f3ff;z-index:5;transition:opacity .3s;border-radius:inherit}
.tpl-modal-loading.hidden{opacity:0;pointer-events:none}
.tpl-spinner{width:40px;height:40px;border:3px solid rgba(23,61,255,.15);border-top-color:var(--primary);border-radius:50%;animation:tplSpin .75s linear infinite}
@keyframes tplSpin{to{transform:rotate(360deg)}}
.tpl-loading-text{font-size:.8rem;font-weight:600;color:var(--text-3)}
.tpl-modal-bar{padding:8px 16px;background:var(--sidebar);font-size:.68rem;color:rgba(255,255,255,.4);display:flex;align-items:center;justify-content:space-between;gap:8px;flex-shrink:0;flex-wrap:wrap}
.tpl-modal-bar-left{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.tpl-modal-bar svg{width:11px;height:11px;color:var(--primary);flex-shrink:0}
.tpl-modal-bar strong{color:rgba(255,255,255,.7)}
.tpl-live-dot{width:6px;height:6px;border-radius:50%;background:#22c55e;box-shadow:0 1px 2px rgba(16,24,40,.08);flex-shrink:0}
.tpl-bar-badge{background:rgba(23,61,255,.25);color:rgba(255,255,255,.6);font-size:.6rem;font-weight:600;padding:2px 7px;border-radius:8px;border:1px solid rgba(23,61,255,.3)}
.tpl-locked-banner{background:rgba(23,61,255,.12);border:1px solid rgba(23,61,255,.3);padding:8px 16px;display:none;align-items:center;gap:8px;font-size:.78rem;color:#173dff;font-weight:600;flex-shrink:0}
.tpl-locked-banner.visible{display:flex}
.tpl-locked-banner svg{width:14px;height:14px;flex-shrink:0}

/* Modal succès */
.save-modal-overlay{display:none;position:fixed;inset:0;background:rgba(10,9,30,.78);z-index:10001;align-items:flex-end;justify-content:center;padding:0;backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);overscroll-behavior:contain}
.save-modal-overlay.show{display:flex;animation:smFadeIn .3s ease both}
@keyframes smFadeIn{from{opacity:0}to{opacity:1}}
.save-modal{background:#fff;border-radius:24px 24px 0 0;width:100%;max-width:100%;padding:28px 20px 36px;text-align:center;box-shadow:0 -20px 60px rgba(10,9,30,.3);animation:smUp .4s cubic-bezier(.22,1,.36,1) both;max-height:92vh;overflow-y:auto}
@keyframes smUp{from{transform:translateY(40px);opacity:0}to{transform:translateY(0);opacity:1}}
.save-modal::before{content:'';display:block;width:40px;height:4px;background:rgba(0,0,0,.12);border-radius:2px;margin:0 auto 20px;flex-shrink:0}
.save-modal-icon{width:68px;height:68px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.save-modal-icon.success{background:#22c55e;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.save-modal-icon.paid{background:#173dff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.save-modal-icon.warning{background:#f59e0b;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.save-modal-icon svg{width:32px;height:32px;stroke:#fff;fill:none;stroke-width:2.5}
.save-modal-title{font-family:var(--font-display);font-size:1.25rem;font-weight:400;color:var(--text);margin-bottom:8px}
.save-modal-sub{font-size:.85rem;color:var(--text-3);line-height:1.6;margin-bottom:20px}
.save-modal-slug{display:inline-flex;align-items:center;gap:6px;background:var(--grad-soft);border:1px solid rgba(23,61,255,.2);border-radius:8px;padding:6px 14px;font-size:.76rem;font-weight:600;color:var(--primary);margin-bottom:20px;word-break:break-all;max-width:100%;flex-wrap:wrap;justify-content:center}
.save-modal-actions{display:flex;flex-direction:column;gap:10px}
/* Ordinateur (13/12/2026) : fenêtre centrée et boutons sur une seule ligne, au lieu d'une feuille pleine largeur aux boutons empilés */
@media (min-width:641px){.upgrade-tpl-modal,.save-modal{max-width:560px;border-radius:16px;margin:auto;padding:30px 28px}.upgrade-tpl-modal::before,.save-modal::before{display:none}.upgrade-tpl-actions,.save-modal-actions{flex-direction:row;flex-wrap:nowrap;align-items:center}.upgrade-tpl-modal .upgrade-tpl-actions>*,.save-modal .save-modal-actions>*{flex:1 1 auto;width:auto;min-width:0;white-space:nowrap;margin:0!important}}

.btn-get-link{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px 20px;border-radius:8px;background:var(--grad);color:#fff;font-weight:600;font-size:.92rem;transition:var(--transition);box-shadow:0 1px 2px rgba(16,24,40,.08);text-decoration:none;cursor:pointer;border:none;touch-action:manipulation}
.btn-get-link:hover,.btn-get-link:active{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-get-link svg{width:18px;height:18px}
.btn-pay-link{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px 20px;border-radius:8px;background:#22c55e;color:#fff;font-weight:600;font-size:.92rem;transition:var(--transition);box-shadow:0 1px 2px rgba(16,24,40,.08);text-decoration:none;cursor:pointer;border:none;touch-action:manipulation}
.btn-pay-link:hover,.btn-pay-link:active{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-pay-link svg{width:18px;height:18px}
.btn-preview-link{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:12px 20px;border-radius:8px;background:var(--bg);border:1.5px solid rgba(23,61,255,.2);color:var(--primary);font-weight:600;font-size:.85rem;transition:var(--transition);text-decoration:none;touch-action:manipulation}
.btn-preview-link:hover,.btn-preview-link:active{background:var(--grad-soft);border-color:var(--primary)}
.btn-preview-link svg{width:16px;height:16px}

/* APERÇU EN TEMPS RÉEL - IFRAME */
.preview-panel{display:none}
.tpl-selected-summary{display:flex;align-items:center;gap:9px;margin-top:16px;padding:11px 16px;border-radius:var(--radius-lg);background:rgba(6,214,160,.08);border:1px solid rgba(6,214,160,.3);color:#059669;font-size:.82rem}
.tpl-selected-summary svg{width:17px;height:17px;flex-shrink:0;stroke:#059669}
.tpl-selected-summary strong{color:#047857}
.preview-header{padding:12px 16px;border-bottom:1px solid var(--border-card);display:flex;align-items:center;justify-content:space-between;flex-shrink:0;background:#f8f7ff}
.preview-title{font-family:var(--font-display);font-size:.85rem;font-weight:600;color:var(--text);display:flex;align-items:center;gap:8px}
.live-badge{width:8px;height:8px;border-radius:50%;background:#22c55e;box-shadow:0 0 0 3px rgba(34,197,94,.2);animation:livePulse 2s ease-in-out infinite}
@keyframes livePulse{0%,100%{box-shadow:0 0 0 3px rgba(34,197,94,.2)}50%{box-shadow:0 0 0 7px rgba(34,197,94,.06)}}
.preview-body{flex:1;overflow:hidden;display:flex;flex-direction:column;background:#e8e7f8;position:relative}
/* Live preview scroll container - indépendant du formulaire */
.prev-live-scroll{flex:1;overflow-y:auto;padding:10px 10px 14px;display:flex;flex-direction:column;gap:0;scrollbar-width:thin;scrollbar-color:rgba(23,61,255,.2) transparent}
.prev-live-scroll::-webkit-scrollbar{width:4px}
.prev-live-scroll::-webkit-scrollbar-thumb{background:rgba(23,61,255,.25);border-radius:4px}
.preview-no-tpl{display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;gap:12px;padding:24px;text-align:center;min-height:200px}
.preview-no-tpl svg{width:40px;height:40px;stroke:var(--primary);fill:none;opacity:.3}
.preview-no-tpl p{font-size:.78rem;color:var(--text-3);line-height:1.6}
.preview-url-bar{padding:7px 12px;background:var(--sidebar);display:flex;align-items:center;gap:6px;font-size:.62rem;color:rgba(255,255,255,.4);flex-shrink:0}
.preview-url-bar svg{width:10px;height:10px;color:var(--primary)}
/* CAROUSEL PORTFOLIOS */
.pf-carousel-section{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius-lg);padding:20px 20px 16px;margin-bottom:20px;max-width:100%;overflow:hidden}
.pf-carousel-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px}
.pf-carousel-title{font-family:var(--font-display);font-size:1rem;font-weight:600;color:var(--text);display:flex;align-items:center;gap:8px}
.pf-carousel-sub{font-size:.74rem;color:var(--text-3);margin-top:2px}
.pf-carousel-track{display:flex;gap:12px;overflow-x:auto;padding-bottom:6px;scrollbar-width:thin;scrollbar-color:rgba(23,61,255,.2) transparent}
.pf-carousel-track::-webkit-scrollbar{height:3px}
.pf-carousel-track::-webkit-scrollbar-thumb{background:rgba(23,61,255,.2);border-radius:3px}
.pf-card-mini{min-width:180px;max-width:180px;background:var(--bg);border:1.5px solid var(--border-card);border-radius:var(--radius);overflow:hidden;transition:var(--transition);flex-shrink:0;position:relative}
.pf-card-mini:hover{border-color:var(--primary);transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.pf-card-mini.editing{border-color:var(--primary);box-shadow:0 0 0 2px rgba(23,61,255,.2)}
.pf-card-mini-hero{height:52px;background:var(--grad);position:relative;overflow:hidden}
.pf-card-mini-body{padding:10px 12px 12px}
.pf-card-mini-name{font-size:.78rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pf-card-mini-titre{font-size:.65rem;color:var(--text-3);margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pf-card-mini-status{display:inline-flex;align-items:center;gap:4px;font-size:.58rem;font-weight:600;padding:2px 7px;border-radius:8px;margin-top:6px}
.pf-card-mini-status.publie{background:rgba(34,197,94,.1);color:#16a34a}
.pf-card-mini-status.brouillon{background:rgba(245,158,11,.1);color:#92400e}
.pf-card-mini-actions{display:flex;gap:5px;margin-top:8px}
.pf-card-mini-payband{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;padding:9px 8px;background:#f87171;color:#fff;font-size:.66rem;font-weight:600;text-align:center;text-decoration:none;letter-spacing:.01em;transition:filter .2s}
.pf-card-mini-payband:hover{filter:brightness(1.08)}
.btn-mini{flex:1;padding:5px 8px;border-radius:8px;font-size:.62rem;font-weight:600;text-align:center;transition:var(--transition);text-decoration:none;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:3px;min-width:0;white-space:nowrap;overflow:hidden}
.btn-mini.share{flex:0 0 auto;width:26px;padding:5px;}
.btn-mini.share span{display:none}
.btn-mini.edit{background:var(--grad);color:#fff;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-mini.view{background:var(--bg-card);border:1.5px solid rgba(23,61,255,.25);color:var(--primary);font-size:.65rem;gap:4px}
.btn-mini.view:hover{border-color:var(--primary);color:var(--primary);background:var(--grad-soft)}
.pf-card-mini-new{min-width:140px;max-width:140px;background:transparent;border:2px dashed rgba(23,61,255,.25);border-radius:var(--radius);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;padding:16px 12px;cursor:pointer;transition:var(--transition);flex-shrink:0;text-decoration:none;color:var(--primary)}
.pf-card-mini-new:hover{border-color:var(--primary);background:var(--grad-soft)}
.pf-card-mini-new svg{width:22px;height:22px;opacity:.6}
/* « Mes portfolios » comme « Mes CV » (19/12/2026) : page liste (grille de cartes + « Créer ») puis formulaire, l'import en tête du formulaire */
body.pf-list-mode .dash-grid,body.pf-list-mode .btn-preview-page,body.pf-list-mode .btn-publish,body.pf-list-mode .btn-publish-icon,body.pf-list-mode #pfModifAlertZone{display:none!important}
body.pf-editor-mode .pf-carousel-section{display:none}
body.pf-list-mode .pf-carousel-section{padding:22px 22px 20px;overflow:visible}
body.pf-list-mode .pf-carousel-title{font-family:inherit;font-size:1.05rem}
body.pf-list-mode .pf-carousel-track{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;overflow:visible;padding:0}
body.pf-list-mode .pf-card-mini{min-width:0;max-width:none}
body.pf-list-mode .pf-card-mini-new{order:-1;min-width:0;max-width:none;min-height:200px;gap:8px}
body.pf-list-mode .pf-card-mini-new svg{width:28px;height:28px}
body.pf-list-mode .pf-card-mini-new span{font-size:.88rem}
body.pf-list-mode .pf-carousel-track>div[style*="text-align:center"]{grid-column:1/-1;order:1}
@media(max-width:600px){body.pf-list-mode .pf-carousel-track{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}body.pf-list-mode .pf-card-mini-new{min-height:150px}}
.pf-card-mini-new span{font-size:.72rem;font-weight:600;text-align:center}
.preview-card{background:var(--tpl-card);border-radius:14px;box-shadow:0 4px 20px rgba(0,0,0,.12);overflow:hidden;transition:background .4s}
.prev-hero{background:var(--tpl-hero-bg);padding:22px 16px;text-align:center;position:relative;overflow:hidden;transition:background .4s}
.prev-hero::before{content:'';position:absolute;top:-40px;right:-40px;width:100px;height:100px;border-radius:50%;background:rgba(255,255,255,.07)}
.prev-avatar{width:58px;height:58px;border-radius:50%;border:3px solid rgba(255,255,255,.45);background:rgba(255,255,255,.2);margin:0 auto 10px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;font-weight:600;color:#fff;overflow:hidden;position:relative;z-index:1}
.prev-avatar img{width:100%;height:100%;object-fit:cover}
.prev-name{font-family:var(--font-display);font-size:.92rem;font-weight:400;color:#fff;margin-bottom:3px;position:relative;z-index:1}
.prev-title-p{font-size:.68rem;color:rgba(255,255,255,.75);margin-bottom:8px;position:relative;z-index:1}
.prev-tags{display:flex;gap:5px;justify-content:center;flex-wrap:wrap;position:relative;z-index:1}
.prev-tag{font-size:.6rem;background:rgba(255,255,255,.18);color:#fff;padding:3px 8px;border-radius:8px}
.prev-body{padding:12px;background:var(--tpl-bg);transition:background .4s}
.prev-section-label{font-size:.6rem;font-weight:600;letter-spacing:0;text-transform:none;color:var(--tpl-primary);margin-bottom:7px;display:flex;align-items:center;gap:5px;opacity:.7;transition:color .4s}
.prev-section-label::after{content:'';flex:1;height:1px;background:var(--border-card)}
.prev-bio{font-size:.7rem;color:var(--tpl-text);line-height:1.7;margin-bottom:12px;transition:color .4s}
.prev-stat-row{display:flex;gap:5px;margin-bottom:12px}
.prev-stat-item{flex:1;background:var(--tpl-pill-bg);border-radius:8px;padding:7px 4px;text-align:center;transition:background .4s}
.prev-stat-val{font-size:.82rem;font-weight:400;color:var(--tpl-primary);font-family:var(--font-display);transition:color .4s}
.prev-stat-lbl{font-size:.54rem;color:var(--text-3);font-weight:600;margin-top:2px}
.prev-contact-row{display:flex;flex-direction:column;gap:5px;margin-bottom:12px}
.prev-contact-item{display:flex;align-items:center;gap:7px;font-size:.68rem;color:var(--tpl-text);transition:color .4s;text-decoration:none}
.prev-contact-item:hover{color:var(--tpl-primary)}
.prev-contact-item svg{width:12px;height:12px;color:var(--tpl-primary);flex-shrink:0}
.prev-skills-wrap{display:flex;flex-wrap:wrap;gap:4px;margin-bottom:12px}
.prev-skill-pill{font-size:.58rem;background:var(--tpl-pill-bg);color:var(--tpl-primary);padding:3px 7px;border-radius:8px;font-weight:600;border:1px solid rgba(23,61,255,.12);transition:background .4s,color .4s}
.prev-url-bar{padding:7px 12px;background:#f4f3ff;border-top:1px solid var(--border-card);display:flex;align-items:center;gap:6px;font-size:.64rem;color:var(--text-3)}
.prev-url-bar svg{width:10px;height:10px;color:var(--primary)}
.prev-dyn-item{background:var(--tpl-pill-bg);border-radius:8px;padding:8px 10px;margin-bottom:6px;transition:background .4s}
.prev-dyn-title{font-size:.68rem;font-weight:600;color:var(--tpl-primary);margin-bottom:2px;transition:color .4s}
.prev-dyn-sub{font-size:.62rem;color:var(--text-3);line-height:1.5}
.prev-media-row{display:flex;gap:4px;flex-wrap:wrap;margin-top:5px}
.prev-media-thumb{width:34px;height:34px;border-radius:5px;object-fit:cover;border:1px solid rgba(0,0,0,.08)}

/* Toast */
#toast{position:fixed;bottom:20px;left:16px;right:16px;margin:0 auto;max-width:520px;background:#fff;color:#1a1916;padding:14px 18px;border-radius:12px;font-size:.87rem;font-weight:600;box-shadow:0 8px 24px rgba(26,31,54,.14);display:flex;align-items:center;gap:10px;z-index:10002;border:1.5px solid rgba(0,0,0,.08);transition:transform .35s cubic-bezier(.22,1,.36,1),opacity .3s;opacity:0;pointer-events:none;transform:translateY(70px)}
#toast.show{transform:translateY(0);opacity:1;pointer-events:auto}
#toast.success{border-color:#06d6a0}
#toast.success svg{stroke:#06d6a0 !important}
#toast.error{border-color:#ef233c}
#toast.error svg{stroke:#ef233c !important}
#toast svg{width:18px;height:18px;flex-shrink:0}

/* Logout modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,12,10,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center;padding:20px}
.modal-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:var(--radius-lg);padding:36px 32px;max-width:400px;width:calc(100% - 32px);text-align:center;box-shadow:var(--shadow-lg);animation:popUp .25s ease}
@keyframes popUp{from{transform:translateY(20px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-box::before{display:none}
.modal-icon{width:60px;height:60px;border-radius:18px;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.modal-icon svg{width:26px;height:26px;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.4rem;font-weight:400;font-style:italic;color:var(--text);margin-bottom:8px}
.modal-sub{font-size:.88rem;color:var(--text-3);line-height:1.65;margin-bottom:24px}
.modal-actions{display:flex;gap:10px}
.collab-modal-overlay{display:none;position:fixed;inset:0;background:rgba(13,12,10,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center;padding:16px}
.collab-modal-overlay.open{display:flex;animation:fadeIn .2s ease}
.collab-modal{background:var(--bg-card);border-radius:var(--radius-lg);width:100%;max-width:460px;max-height:88vh;overflow-y:auto;box-shadow:var(--shadow-lg);animation:popUp .25s ease}
.collab-modal-head{display:flex;align-items:center;justify-content:space-between;padding:20px 22px 4px}
.collab-modal-title{font-family:var(--font-display);font-size:1.1rem;font-weight:600;color:var(--text)}
.collab-modal-title span{display:block;font-size:.72rem;font-weight:600;color:var(--text-3);margin-top:2px}
.collab-modal-close{width:30px;height:30px;border-radius:50%;border:none;background:var(--bg);color:var(--text-3);display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0}
.collab-modal-close svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2.3}
.collab-modal-body{padding:14px 22px 22px}
.collab-add-row{display:flex;flex-direction:column;gap:8px;margin-bottom:16px}
.collab-add-row textarea{width:100%;min-height:56px;resize:vertical;border:1.5px solid var(--border-card);border-radius:var(--radius-sm);padding:9px 11px;font-family:inherit;font-size:.82rem;background:var(--bg);color:var(--text)}
.collab-add-row textarea:focus{outline:none;border-color:var(--accent)}
.collab-add-controls{display:flex;gap:8px;align-items:center}
.collab-add-controls select{flex:1;border:1.5px solid var(--border-card);border-radius:8px;padding:8px 12px;font-size:.78rem;font-weight:600;background:var(--bg);color:var(--text)}
.btn-collab-add{background:var(--grad);color:#fff;border:none;padding:8px 16px;border-radius:8px;font-size:.78rem;font-weight:600;cursor:pointer;white-space:nowrap;display:flex;align-items:center;gap:5px}
.btn-collab-add:disabled{opacity:.6;cursor:default}
.collab-errors{margin-top:8px;display:flex;flex-direction:column;gap:4px}
.collab-error-item{font-size:.72rem;color:#dc2626;background:rgba(220,38,38,.07);padding:5px 10px;border-radius:8px}
.collab-list-label{font-size:.68rem;font-weight:600;text-transform:none;letter-spacing:0;color:var(--text-3);margin-bottom:8px}
.collab-item{display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid var(--border-card)}
.collab-item:last-child{border-bottom:none}
.collab-av{width:34px;height:34px;border-radius:50%;background:var(--grad-soft);color:var(--accent);font-size:.72rem;font-weight:600;display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden}
.collab-av img{width:100%;height:100%;object-fit:cover}
.collab-info{flex:1;min-width:0}
.collab-name{font-size:.8rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.collab-email{font-size:.68rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.collab-badge{font-size:.62rem;font-weight:600;padding:2px 9px;border-radius:8px;background:var(--bg);color:var(--text-3);border:1px solid var(--border-card);white-space:nowrap}
.collab-remove{width:26px;height:26px;border-radius:50%;border:none;background:rgba(220,38,38,.08);color:#dc2626;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0}
.collab-remove svg{width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2.3}
.collab-edit{width:26px;height:26px;border-radius:50%;border:none;background:rgba(23,61,255,.1);color:var(--primary);display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0}
.collab-edit svg{width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2.3}
.collab-save{width:26px;height:26px;border-radius:50%;border:none;background:rgba(16,185,129,.12);color:#059669;display:flex;align-items:center;justify-content:center;cursor:pointer;flex-shrink:0}
.collab-save svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2.6}
.collab-save:disabled{opacity:.6;cursor:default}
.collab-edit-select{font-size:.7rem;font-weight:600;padding:4px 8px;border-radius:8px;border:1.5px solid var(--border-card);background:var(--bg);color:var(--text)}
.collab-empty{font-size:.78rem;color:var(--text-3);text-align:center;padding:18px 0}
.btn-mini.share{background:rgba(23,61,255,.1);color:#173dff;border:1px solid rgba(23,61,255,.2)}
.btn-mini.share:hover{background:rgba(23,61,255,.18)}
.pf-card-mini-top{display:flex;align-items:center;gap:10px;padding:14px 14px 10px}
.pf-card-mini-avatar{width:38px;height:38px;border-radius:50%;background:var(--grad-soft);color:var(--accent);font-size:.85rem;font-weight:600;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.pf-card-mini-info{min-width:0}
.pf-card-mini-info .pf-card-mini-name{font-size:.82rem;font-weight:600;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pf-card-mini-meta{font-size:.65rem;color:var(--text-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:2px}
.btn-sm{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:13px 18px;border-radius:8px;font-size:.86rem;font-weight:600;transition:var(--transition);text-decoration:none;cursor:pointer;border:none;white-space:nowrap;flex:1;touch-action:manipulation}
.btn-sm.outline{background:var(--bg);border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:rgba(23,61,255,.3);color:var(--primary)}
.btn-sm.danger{background:#dc2626;color:#fff}
.btn-sm.danger:hover{background:#b91c1c}



/* Responsive */
@media(max-width:1280px){.dash-grid{grid-template-columns:1fr}.preview-panel{display:none}}
@media(max-width:768px){.pf-carousel-section{padding:14px 14px 12px;overflow:hidden}.pf-card-mini{min-width:160px;max-width:160px}.pf-card-mini-new{min-width:120px;max-width:120px}.panel{max-width:100%;overflow:hidden}.form-row{grid-template-columns:1fr}.form-input,.form-textarea{max-width:100%;width:100%}}
@media(max-width:1024px){.topbar{left:0!important;right:0!important;}.main{margin-left:0}.content{padding:16px}.topbar{padding:0 14px}}
@media(max-width:768px){.form-row{grid-template-columns:1fr}.template-item{flex:0 0 120px;width:120px;min-width:120px}.template-thumb{height:110px}.topbar{height:56px}.btn-preview-page .preview-text{display:none}.btn-preview-page{padding:0;width:38px;height:38px;justify-content:center;border-radius:11px;background:var(--bg);border:1px solid rgba(23,61,255,.12);color:var(--text-2)}.btn-publish{padding:8px 14px;font-size:.8rem;gap:5px}}
@media(max-width:600px){:root{--header-h:56px}.content{padding:12px 10px;overflow-x:hidden}.topbar{padding:0 10px;gap:6px;overflow:hidden}.topbar-left{gap:8px;flex:1;min-width:0;overflow:hidden}.topbar-title{font-size:.9rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.topbar-right{flex-shrink:0;gap:4px}.topbar-breadcrumb{display:none}.btn-publish{display:none}.btn-publish-icon{display:flex}.btn-preview-page .preview-text{display:none}.btn-preview-page{padding:0;width:38px;height:38px;justify-content:center;border-radius:11px;background:var(--bg);border:1px solid rgba(23,61,255,.12);color:var(--text-2);gap:0}.panel{padding:16px 12px;overflow:hidden;width:100%;max-width:100%}.form-row{grid-template-columns:1fr;width:100%}.form-input,.form-textarea,.form-select{width:100%;max-width:100%}.template-item{flex:0 0 110px;width:110px;min-width:110px}.template-thumb{height:95px}.tpl-mockup{margin:7px}.photo-upload-area{flex-direction:column;text-align:center;gap:12px;padding:14px 12px}.form-actions{flex-direction:column;width:100%}.form-actions .btn-save,.form-actions .btn-secondary{width:100%;justify-content:center}.tpl-modal{border-radius:20px 20px 0 0;height:94vh}.tpl-modal-header{padding:10px 12px;gap:6px}.tpl-modal-title{font-size:.85rem}.tpl-dev-btn[data-device="tablet"]{display:none}.tpl-urlbar-dots{display:none}.tpl-urlbar-inner{font-size:.65rem}.tpl-modal-body.device-mobile .tpl-device-frame,.tpl-modal-body.device-tablet .tpl-device-frame{width:100%;height:100%;border-radius:0;border:none;margin:0}.tpl-device-notch,.tpl-device-home{display:none!important}.save-modal{padding:24px 16px 32px}.save-modal-title{font-size:1.1rem}.modal-box{padding:24px 16px 32px}.pf-carousel-section{padding:12px;overflow:hidden}.input-group .form-input{padding-left:38px;max-width:100%;width:100%}.skills-input-wrap{max-width:100%;overflow:hidden}.dyn-item{max-width:100%;overflow:hidden}}
@media(max-width:420px){.template-item{flex:0 0 90px!important;width:90px!important;min-width:90px!important}.template-thumb{height:80px}.topbar-title{font-size:.82rem}.tpl-bar-badge:last-child{display:none}}






</style>
<!-- D-060 : champs qui s'agrandissent quand le texte dépasse la largeur -->
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-champ-auto.css?v=<?= (int) @filemtime(public_path('css/ph-champ-auto.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-champ-auto.js?v=<?= (int) @filemtime(public_path('js/ph-champ-auto.js')) ?>" defer></script>
<?php if ($pfEditorMode): ?><style>
body.pf-editor-mode .preview-panel{display:none}
/* Rien n'apparaît avant la mise en page finale : un indicateur de chargement, puis le formulaire d'un seul coup */
body.pf-editor-mode:not(.pfs-ready) .main{visibility:hidden;animation:pfsSecours 0s 12s forwards}
body.pf-editor-mode:not(.pfs-ready)::after{content:"";position:fixed;left:50%;top:50%;width:38px;height:38px;margin:-19px;border:4px solid rgba(23,61,255,.2);border-top-color:#173dff;border-radius:50%;animation:pfsTourne .8s linear infinite,pfsCache 0s 12s forwards}
@keyframes pfsTourne{to{transform:rotate(360deg)}}
@keyframes pfsCache{to{visibility:hidden}}
@keyframes pfsSecours{to{visibility:visible}}
</style><?php endif; ?>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-popups.css?v=<?= @filemtime(public_path('css/ph-popups.css')) ?>">
</head>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-buttons.css?v=<?= @filemtime(public_path('css/ph-buttons.css')) ?>">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/cv-list.css?v=<?= @filemtime(public_path('css/cv-list.css')) ?>">
<body class="<?= $pfEditorMode ? 'pf-editor-mode' : 'pf-list-mode' ?>"> <!-- LOGOUT MODAL -->

<script>
// Fonctions sidebar/logout définies plus bas dans le script principal
</script>
<div class="modal-overlay" id="logoutModal"> <div class="modal-box"> <div class="modal-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div> <div class="modal-title">Se déconnecter ?</div> <div class="modal-sub">Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.</div> <div class="modal-actions"> <button class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button> <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a> </div> </div></div>

<!-- MODAL COLLABORATEURS (partage portfolio) -->
<div class="collab-modal-overlay" id="collabModalOverlay" onclick="if(event.target===this)closeCollabModal()">
    <div class="collab-modal">
        <div class="collab-modal-head">
            <div class="collab-modal-title">Partager
                <span id="collabItemName">—</span>
            </div>
            <button type="button" class="collab-modal-close" onclick="closeCollabModal()">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="collab-modal-body">
            <div class="collab-add-row">
                <textarea id="collabEmailsInput" placeholder="Entrez un ou plusieurs emails (séparés par une virgule ou une nouvelle ligne)"></textarea>
                <div class="collab-add-controls">
                    <select id="collabAccessLevel">
                        <option value="view">Voir uniquement</option>
                        <option value="edit">Voir + modifier</option>
                    </select>
                    <button type="button" class="btn-collab-add" id="collabAddBtn" onclick="submitCollabAdd()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="12" height="12"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Ajouter
                    </button>
                </div>
                <div class="collab-errors" id="collabErrors"></div>
            </div>
            <div class="collab-list-label">Personnes ayant accès</div>
            <div id="collabList"><div class="collab-empty">Chargement…</div></div>
        </div>
    </div>
</div>
</div><!-- SIDEBAR -->
<?php $ph_nav_hide_mobile = false; include resource_path('views/user/partials/sidebar.php'); ?> <!-- MAIN -->
<div class="main"> <header class="topbar"> <?php if ($pfEditorMode): ?><a href="<?= BASE_PATH ?>/utilisateur/portfolios" class="pf-tb-back" title="Retour à mes portfolios"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> <span>Portfolio</span> </a><div class="pf-tb-center"><span id="pfTbName"><?= trim(($pfPrenom ?? '') . ' ' . ($pfNom ?? '')) ?: 'Portfolio sans titre' ?><?php /* déjà échappés par PortfolioController */ ?></span></div><?php endif; ?> <div class="topbar-left"><div style="min-width:0"> <div class="topbar-title"><?= $portfolioId > 0 ? 'Modifier Portfolio' : ($pfEditorMode ? 'Nouveau portfolio' : 'Mes portfolios') ?></div> <div class="topbar-breadcrumb">Accueil › <?= $portfolioId > 0 ? 'Modifier' : ($pfEditorMode ? 'Nouveau' : 'Mes portfolios') ?></div> </div> </div> <div class="topbar-right"> <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg> <?php $total_notif = ($nb_notifs_unread ?? 0) + ($nb_support_unread ?? 0); if ($total_notif > 0): ?> <span class="notif-badge" id="notifBadge"><?= $total_notif > 99 ? '99+' : $total_notif ?></span> <?php else: ?> <span class="notif-badge" id="notifBadge" style="display:none">0</span> <?php endif; ?> </a> <button class="btn-preview-page" id="btnPreviewTop" title="Prévisualiser mon portfolio" onclick="voirLePortfolio()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="15" height="15"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> <span class="preview-text">Prévisualiser</span> </button> <?php if (!$pfFormFrozen): ?> <button class="btn-publish" onclick="saveProfile()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v13a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> <span class="btn-publish-text">Enregistrer</span> </button> <button class="btn-publish-icon" onclick="saveProfile()" title="Enregistrer" aria-label="Enregistrer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v13a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> </button> <?php endif; ?> </div> </header> <div class="content"> <?php if ($pfCreationLimitReached): ?>
<div class="limit-hero">
  <div class="limit-hero-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
  </div>
  <div class="limit-hero-body">
    <h2 class="limit-hero-title">Limite de portfolios atteinte</h2>
    <p class="limit-hero-text">
      Votre plan <strong><?= htmlspecialchars($user_plan_name) ?></strong> autorise au maximum <strong><?= $nb_portfolios_max ?> portfolio<?= $nb_portfolios_max > 1 ? 's' : '' ?></strong>, et vous en avez déjà créé <strong><?= $nb_portfolios ?></strong>. C'est pour ça que vous ne trouvez pas le formulaire de création plus bas : il n'est pas caché, il est simplement verrouillé tant que vous êtes sur ce plan.
    </p>
    <p class="limit-hero-text limit-hero-sub">
      Vous pouvez toujours consulter et gérer vos portfolios existants ci-dessous. Pour en créer un nouveau, passez à un plan supérieur.
    </p>
    <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="limit-hero-cta">Voir les plans disponibles →</a>
  </div>
</div>
<?php endif; ?>
<?php if ($pfIsReadOnly): ?> <div class="plan-alert" style="background:rgba(23,61,255,.08);border-color:rgba(23,61,255,.25);color:#1230d6;"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg> <span>Mode lecture seule — ce portfolio a été partagé avec vous, vous ne pouvez pas le modifier.</span> </div> <?php endif; ?> <?php if ($jours_restants !== null && $jours_restants <= 7 && $jours_restants > 0): ?> <div class="plan-alert"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Votre abonnement <strong><?= htmlspecialchars($user_plan_name) ?></strong> expire dans
 <strong><?= $jours_restants ?> jour<?= $jours_restants > 1 ? 's' : '' ?></strong>.
 <a href="<?= BASE_PATH ?>/utilisateur/abonnement">Renouveler maintenant →</a> </div> <?php endif; ?> <?php if ($portfolioId > 0 && $nb_portfolios_max > 0 && $nb_portfolios >= $nb_portfolios_max): ?> <div class="plan-alert" style="background:rgba(220,38,38,.07);border-color:rgba(220,38,38,.2);color:#7f1d1d;"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:#dc2626;flex-shrink:0;width:18px;height:18px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> <span> Vous avez atteint la limite de <strong><?= $nb_portfolios_max ?> portfolio<?= $nb_portfolios_max > 1 ? 's' : '' ?></strong> pour votre plan <strong><?= htmlspecialchars($user_plan_name) ?></strong>. Vous pouvez continuer à modifier ce portfolio, mais vous ne pourrez pas en créer de nouveau tant que vous n'aurez pas mis à niveau votre plan.
 <a href="<?= BASE_PATH ?>/utilisateur/abonnement" style="color:#dc2626">Améliorez votre abonnement pour en créer davantage →</a> </span> </div> <?php elseif ($nb_portfolios_max > 0 && ($nb_portfolios_max - $nb_portfolios) <= 1 && !$pfCreationLimitReached): ?> <div class="plan-alert"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> <span> Attention : il vous reste <strong><?= $nb_portfolios_max - $nb_portfolios ?> portfolio<?= ($nb_portfolios_max - $nb_portfolios) > 1 ? 's' : '' ?> à créer</strong> sur votre plan <strong><?= htmlspecialchars($user_plan_name) ?></strong>.
 <a href="<?= BASE_PATH ?>/utilisateur/abonnement">Améliorez votre abonnement →</a> </span> </div> <?php endif; ?> <div id="pfModifAlertZone" data-live="pfLimitZone"><?php if ($portfolioId > 0 && $modif_limit_reached_pf): ?>
<div class="limit-hero">
  <div class="limit-hero-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
  </div>
  <div class="limit-hero-body">
    <h2 class="limit-hero-title">Modifications de ce portfolio verrouillées</h2>
    <p class="limit-hero-text">
      Votre plan <strong><?= htmlspecialchars($user_plan_name) ?></strong> autorise <strong><?= $nb_tentatives_modification ?> modification(s)</strong> par portfolio, et vous les avez toutes utilisées sur celui-ci. C'est pour ça que le formulaire ci-dessous est en lecture seule : vous pouvez toujours consulter vos informations, mais plus les enregistrer.
    </p>
    <p class="limit-hero-text limit-hero-sub">Deux options pour continuer :</p>
    <div class="limit-hero-actions">
      <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="limit-hero-cta">Passer à un plan payant →</a>
      <?php if (!empty($pfSlug)): ?>
      <a href="<?= BASE_PATH ?>/utilisateur/payer/<?= $pfSlug ?>" class="limit-hero-cta-outline">Payer <?= number_format($prix_creation_portfolio,0,',',' ') ?> <?= htmlspecialchars($devise_pf) ?> pour réinitialiser ce portfolio →</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php elseif ($portfolioId > 0 && $nb_tentatives_modification > 0 && $modifs_restantes_pf >= 0 && $modifs_restantes_pf <= 2): ?>
<div class="limit-hero warn">
  <div class="limit-hero-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
  </div>
  <div class="limit-hero-body">
    <h2 class="limit-hero-title">Il vous reste <?= $modifs_restantes_pf ?> modification(s) sur ce portfolio</h2>
    <p class="limit-hero-text">Votre plan <strong><?= htmlspecialchars($user_plan_name) ?></strong> limite le nombre de modifications par portfolio. Une fois ce quota épuisé, le formulaire passera en lecture seule.</p>
    <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="limit-hero-cta">Passer à un plan payant →</a>
  </div>
</div>
<?php elseif ($portfolioId > 0 && $nb_tentatives_modification > 0 && !$modif_limit_reached_pf): ?> <div class="plan-alert" style="background:rgba(23,61,255,.06);border-color:rgba(23,61,255,.2);color:#1a1a2c;"> <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" style="flex-shrink:0;width:18px;height:18px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg> <span> Plan gratuit : vous avez <strong><?= $modifs_restantes_pf ?> modification(s)</strong> restante(s) sur <?= $nb_tentatives_modification ?> pour ce portfolio.
 </span> </div> <?php endif; ?> </div> <!-- MES PORTFOLIOS — liste comme « Mes CV » (D-051) : resources/views/user/partials/portfolio-list.php, public/css/cv-list.css, public/js/portfolio-list.js -->
<?php if (! $pfEditorMode) { include resource_path('views/user/partials/portfolio-list.php'); } ?>

<div class="dash-grid" <?= $pfFormFrozen ? 'style="pointer-events:none;opacity:.6;user-select:none;"' : '' ?>> <!-- FORMULAIRE --> <div> <!-- --> <!-- BLOC IA — IMPORT & EXTRACTION AUTOMATIQUE (OpenRouter) --> <!-- --> <div class="panel" id="ai-import-panel" style="border:2px solid rgba(23,61,255,.35);background:rgba(23,61,255,.05);margin-bottom:20px;"> <div class="panel-header" style="cursor:pointer;user-select:none;" onclick="toggleAiPanel()"> <div style="display:flex;align-items:center;gap:10px;"> <span style="width:36px;height:36px;background:#173dff;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"> <svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" width="18" height="18"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg> </span> <div> <div class="panel-title" style="color:#173dff;"> Pré-remplissage automatique par IA</div> <div class="panel-sub">Importez un fichier ou collez votre texte — nous extrayons vos infos en 1 clic</div> </div> </div> <span id="ai-panel-chevron" style="transition:.3s;font-size:1.2rem;color:#173dff;"></span> </div> <div id="ai-import-body" style="padding-top:16px;"> <!-- Onglets --> <div class="ph-fix"> <div class="ph-tabs" style="display:flex;margin-bottom:16px;"> <button type="button" class="btn-ai-tab active" id="tab-btn-file" onclick="switchAiTab('file')"> Importer un fichier
 </button> <button type="button" class="btn-ai-tab" id="tab-btn-text" onclick="switchAiTab('text')"> Coller du texte
 </button> </div> </div> <!-- Onglet fichier --> <div id="ai-tab-file"> <div id="ai-drop-zone" style="border:2px dashed rgba(23,61,255,.4);border-radius:12px;padding:28px 20px;text-align:center;cursor:pointer;transition:.2s;background:rgba(23,61,255,.03);"
 onclick="document.getElementById('ai-file-input').click()"
 ondragover="event.preventDefault();this.style.borderColor='#173dff';this.style.background='rgba(23,61,255,.08)'"
 ondragleave="this.style.borderColor='rgba(23,61,255,.4)';this.style.background='rgba(23,61,255,.03)'"
 ondrop="handleAiDrop(event)"> <div style="font-size:2.2rem;margin-bottom:8px;"></div> <div style="font-weight:600;color:var(--text);margin-bottom:4px;font-size:.95rem;">Glissez vos fichiers ici</div> <div style="font-size:.8rem;color:var(--text-3);">ou cliquez pour parcourir</div> <div style="font-size:.72rem;color:var(--text-3);margin-top:8px;line-height:1.5;"> PDF &nbsp;·&nbsp; DOCX &nbsp;·&nbsp; Images JPG/PNG (plusieurs acceptées) &nbsp;·&nbsp; TXT<br> <span style="color:rgba(23,61,255,.7);font-weight:600;">Vous pouvez envoyer plusieurs images à la fois</span> </div> </div> <input type="file" id="ai-file-input" accept=".pdf,.docx,.jpg,.jpeg,.png,.webp,.txt,.md" multiple style="display:none" onchange="handleAiFileSelect(this)"> <div style="display:flex;align-items:center;gap:10px;margin-top:12px;flex-wrap:wrap;"> <button type="button" onclick="document.getElementById('ai-camera-input').click()" style="display:flex;align-items:center;gap:7px;background:white;border:1.5px solid rgba(23,61,255,.4);color:#173dff;padding:9px 16px;border-radius:9px;font-size:.82rem;font-weight:600;cursor:pointer;transition:.2s;"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg> Prendre une photo </button> <span style="font-size:.72rem;color:var(--text-3);line-height:1.4;"> Pas de fichier sous la main ? Prenez en photo vos documents (CV papier, diplômes, attestations...) — vous pouvez appuyer plusieurs fois pour ajouter plusieurs photos, puis lancez l'analyse. </span> </div> <input type="file" id="ai-camera-input" accept="image/*" capture="environment" style="display:none" onchange="handleAiFileSelect(this)"> <div id="ai-file-list" style="display:none;margin-top:10px;" onclick="event.stopPropagation()"></div> </div> <!-- Onglet texte --> <div id="ai-tab-text" style="display:none;"> <textarea id="ai-text-input" class="form-textarea" placeholder="Collez ici votre CV, biographie, profil LinkedIn, liste de projets... Nous nous chargeons d'extraire et structurer toutes vos informations." style="min-height:160px;resize:vertical;font-size:.9rem;"></textarea> </div> <!-- Bouton lancer --> <div style="margin-top:16px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;"> <button type="button" id="btn-ai-extract" onclick="launchAiExtraction('portfolio')" style="background:#173dff;color:white;border:none;padding:12px 26px;border-radius:10px;font-size:.9rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px;transition:.2s;box-shadow:0 4px 14px rgba(23,61,255,.3);"> <span id="ai-btn-icon"></span> <span id="ai-btn-text">Analyser & Pré-remplir automatiquement</span> </button> <span style="font-size:.75rem;color:var(--text-3);"> Analyse sécurisée · Données non stockées</span> </div> <!-- Zone de résultat --> <div id="ai-result-box" style="display:none;margin-top:14px;padding:14px;border-radius:10px;font-size:.85rem;"></div> </div> </div> <style> .btn-ai-tab{background:none;border:1px solid rgba(23,61,255,.3);border-radius:8px;padding:7px 14px;cursor:pointer;font-size:.82rem;font-weight:600;color:var(--text-2);transition:.2s;}
 .btn-ai-tab.active{background:#173dff;color:white;border-color:transparent;}
 .btn-ai-tab:hover:not(.active){background:rgba(23,61,255,.08);}
 #btn-ai-extract:hover{transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08);}
 #btn-ai-extract:disabled{opacity:.6;cursor:not-allowed;transform:none;box-shadow:none;}
 .ai-file-chip{display:flex;align-items:center;gap:8px;padding:10px 12px;background:#fff;border:1.5px solid #e0e4f0;border-radius:10px;font-size:.85rem;color:var(--text);margin-bottom:8px;box-shadow:0 1px 4px rgba(0,0,0,.06);box-sizing:border-box;width:100%;overflow:hidden;}
 #ai-file-list{width:100%;box-sizing:border-box;overflow:visible;}.ai-chip-remove{flex-shrink:0!important;background:#ef4444!important;border:none!important;cursor:pointer!important;color:#fff!important;width:28px!important;height:28px!important;min-width:28px!important;border-radius:6px!important;font-size:0!important;padding:0!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;box-sizing:border-box!important;visibility:visible!important;opacity:1!important;pointer-events:all!important;}.ai-chip-remove:hover,.ai-chip-remove:active{background:#dc2626!important;}
 </style> <div class="panel"> <div class="panel-header"> <div> <div class="panel-title">Mon Profil</div> <div class="panel-sub">Ces informations apparaîtront sur votre portfolio</div> </div> <div class="completion-ring" title="Complétion du profil"> <svg width="56" height="56" class="ring-svg" viewBox="0 0 60 60"> <defs><linearGradient id="ringGrad" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" style="stop-color:#173dff"/><stop offset="100%" style="stop-color:#1230d6"/></linearGradient></defs> <circle class="ring-bg" cx="30" cy="30" r="26"/> <circle class="ring-fg" id="ringFg" cx="30" cy="30" r="26" stroke-dasharray="163.4" stroke-dashoffset="163.4"/> </svg> <div class="ring-text" id="ringPct">0%</div> </div> </div> <!-- Photo --> <div class="pfp"> <span class="form-label">Photo</span> <div class="pfp-box"> <label for="photoInput" class="pfp-add" title="Ajouter ou changer la photo" aria-label="Ajouter ou changer la photo"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg></label> <div id="photoPreview"><?php if ($pfPhotoUrl): ?><img src="<?= htmlspecialchars($pfPhotoUrl) ?>" alt=""><?php endif; ?></div> <button type="button" class="pfp-del" title="Retirer la photo" aria-label="Retirer la photo" onclick="retirerPhoto()">×</button> </div> <input type="file" id="photoInput" accept="image/*" style="display:none" onchange="handlePhotoUpload(this)"> </div>
<style>
.pfp{margin-bottom:20px}.pfp-box{position:relative;width:128px;height:124px;border-radius:4px;background:#f1f1f1;overflow:hidden}
.pfp-add{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#8b8b95;cursor:pointer;z-index:1}
.pfp-box #photoPreview img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center 25%}
.pfp-box:has(img) .pfp-add{opacity:0}.pfp-del{position:absolute;right:6px;top:6px;z-index:2;width:28px;height:28px;border:0;border-radius:50%;background:rgba(26,26,44,.72);color:#fff;font-size:18px;line-height:1;cursor:pointer;display:none}
.pfp-box:has(img) .pfp-del{display:block}
@media(max-width:520px){.pfp-box{width:100%;height:150px}}
html[data-theme="dark"] .pfp-box{background:#23233a}
</style> <!-- INFOS PERSONNELLES --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Informations personnelles
 </div> <div class="section-block-sub">Nom complet, titre, localisation</div> <div class="form-row"> <div class="form-group"> <label class="form-label">Prénom(s) <span class="req">*</span></label> <input type="text" class="form-input" placeholder="Ex: Malick" id="inp-firstname" value="<?= $pfPrenom ?>" oninput="autoGenerateSlug();updatePreview()"> </div> <div class="form-group"> <label class="form-label">Nom <span class="req">*</span></label> <input type="text" class="form-input" placeholder="Ex: CHECK" id="inp-lastname" value="<?= $pfNom ?>" oninput="autoGenerateSlug();updatePreview()"> </div> </div> <div class="form-group"> <label class="form-label">Titre / Poste <span class="req">*</span></label> <input type="text" class="form-input" placeholder="Ex: Coach Sportif · Développeur Web · E-commerçant · Consultant" id="inp-title" value="<?= $pfTitre ?>" oninput="updatePreview()"> </div> <div class="form-row"> <div class="form-group"> <label class="form-label">Localisation</label> <input type="text" class="form-input" placeholder="Ex: Cotonou, Bénin" id="inp-location" value="<?= $pfLocalisation ?>" oninput="updatePreview()"> </div> <div class="form-group"> <label class="form-label">Adresse de votre site <span class="req">*</span></label> <input type="text" class="form-input" placeholder="Ex: malickcheck" id="inp-slug" value="<?= $pfSlug ?>" oninput="sanitizeSlug(this);updatePreview()"
 <?= $portfolioId > 0 ? 'style="background:#f4f3ff;color:var(--primary);font-weight:600"' : '' ?>> <div class="pff-aide" style="word-break:break-all">Votre lien : <strong id="slugPreviewUrl" style="color:var(--primary)"><?= htmlspecialchars($publicBaseUrl) ?>/portfolio/<?= $pfSlug ?: 'votreSlug' ?></strong> </div> <div id="slugAvailability" style="font-size:.7rem;margin-top:5px;font-weight:600;display:none;align-items:center;gap:5px"></div> </div> </div> <div class="form-group"> <label class="form-label">Biographie <span style="color:var(--text-3);font-weight:400;font-size:.7rem">(max 300 car.)</span></label> <textarea class="form-textarea" id="inp-bio" placeholder="Décrivez votre parcours..." maxlength="300" oninput="updateBioCounter();updatePreview()"><?= $pfBio ?></textarea> <div class="char-counter"><span id="bioCounter"><?= strlen($pfBio) ?></span>/300</div> </div> <div class="form-row"> <div class="form-group"> <label class="form-label"> Réalisations / Projets</label> <input type="number" class="form-input" placeholder="5" id="inp-projects" value="<?= $pfNbProjets ?>" oninput="updatePreview()"> </div> <div class="form-group"> <label class="form-label"> Clients / Participants satisfaits</label> <input type="number" class="form-input" placeholder="20" id="inp-clients" value="<?= $pfNbClients ?>" oninput="updatePreview()"> </div> </div> <div class="form-row"> <div class="form-group"> <label class="form-label"> Années d'expérience</label> <input type="number" class="form-input" placeholder="3" id="inp-years" value="<?= $pfNbAnnees ?>" oninput="updatePreview()"> </div> <div class="form-group"> <label class="form-label">Une mention de votre choix</label> <input type="text" class="form-input" placeholder="Ex: 24h/7j disponible, 100% en ligne, Certifié RNCP…" id="inp-custom" value="<?= $pfStatCustom ?>" oninput="updatePreview()"> </div> </div> <div class="panel-divider"></div> <!-- COMPÉTENCES & LANGUES --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg> Ce que vous savez faire &amp; Langues
 </div> <div class="section-block-sub">Ajoutez vos compétences et les langues que vous parlez, avec votre niveau de maîtrise pour chacune.</div> <div class="form-group"><label class="form-label">Vos compétences &amp; savoir-faire <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— ex : coaching, vente en ligne, développement web, design, comptabilité…</span></label> <div class="dynamic-section" id="competenceSect"></div> <p class="dyn-sort-hint" id="competenceSect-hint">Glisser pour réordonner</p> <button class="btn-add-dyn" type="button" onclick="addDynItem('competence')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une compétence</button> </div> <div class="form-group"><label class="form-label">Langues parlées <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— ex : Français, Anglais, Fon…</span></label> <div class="dynamic-section" id="langueSect"></div> <p class="dyn-sort-hint" id="langueSect-hint">Glisser pour réordonner</p> <button class="btn-add-dyn" type="button" onclick="addDynItem('langue')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une langue</button> </div> <div class="panel-divider"></div> <!-- CONTACT --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg> Coordonnées de contact
 </div> <div class="section-block-sub">Ces liens seront cliquables sur votre portfolio</div> <div class="form-row"> <div class="form-group"> <label class="form-label">Email <span class="req">*</span></label> <div class="input-group"> <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg> <input type="email" class="form-input" placeholder="Ex: votre.nom@gmail.com" id="inp-email" value="<?= $pfEmail ?>" oninput="updatePreview()"> </div> <div class="pff-aide">Cette adresse s'ouvrira automatiquement dans la messagerie du visiteur qui clique dessus.</div> </div> <div class="form-group"> <label class="form-label">Numéro WhatsApp</label> <div class="input-group"> <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg> <input type="tel" class="form-input" placeholder="Ex: +229 97 12 34 56" id="inp-whatsapp" value="<?= $pfWhatsapp ?>" oninput="updatePreview()"> </div> <div class="pff-aide">Toujours avec l'indicatif du pays (ex: <strong>+229</strong> pour le Bénin), sinon le bouton WhatsApp ne pourra pas s'ouvrir correctement.</div> </div> </div> <div class="form-row"> <div class="form-group"> <label class="form-label">Téléphone (appel)</label> <div class="input-group"> <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg> <input type="tel" class="form-input" placeholder="Ex: +229 97 12 34 56" id="inp-phone" value="<?= $pfTelephone ?>" oninput="updatePreview()"> </div> <div class="pff-aide">Avec l'indicatif du pays (ex: <strong>+229</strong>) pour que le bouton d'appel fonctionne sur mobile.</div> </div> <div class="form-group"> <label class="form-label">Facebook</label> <div class="input-group"> <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 2h-3a5 5 0 00-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 011-1h3z"/></svg> <input type="text" class="form-input" placeholder="Ex: https://facebook.com/votre.nom" id="inp-facebook" value="<?= $pfFacebook ?>" oninput="updatePreview()"> </div> <div class="pff-aide">Collez le lien complet de votre profil (ex: https://facebook.com/votre.nom).</div> </div> </div> <div class="form-row"> <div class="form-group"> <label class="form-label">Instagram</label> <div class="input-group"> <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg> <input type="text" class="form-input" placeholder="Ex: https://instagram.com/votre_compte" id="inp-instagram" value="<?= $pfInstagram ?>" oninput="updatePreview()"> </div> <div class="pff-aide">Lien complet de votre profil (ex: https://instagram.com/votre_compte), ou à défaut votre identifiant seul (ex: votre_compte).</div> </div> <div class="form-group"> <label class="form-label">LinkedIn</label> <div class="input-group"> <svg class="input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-2-2 2 2 0 00-2 2v7h-4v-7a6 6 0 016-6z"/><rect x="2" y="9" width="4" height="12"/><circle cx="4" cy="4" r="2"/></svg> <input type="text" class="form-input" placeholder="Ex: https://linkedin.com/in/votre-nom" id="inp-linkedin" value="<?= $pfLinkedin ?>" oninput="updatePreview()"> </div> <div class="pff-aide">Lien complet de votre profil (ex: https://linkedin.com/in/votre-nom).</div> </div> </div> <div class="panel-divider"></div> <!-- POURQUOI ME CHOISIR --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Pourquoi me choisir ?
 </div> <div class="section-block-sub">Ce qui vous distingue — vos points forts, votre façon de travailler, votre engagement. Ex : <em>"Je livre en 48h"</em>, <em>"Je reste disponible après la vente"</em>…</div> <div class="dynamic-section" id="whySect"></div> <p class="dyn-sort-hint" id="whySect-hint">Glisser pour réordonner</p> <button class="btn-add-dyn" onclick="addDynItem('why')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter un point fort</button> <div class="panel-divider"></div> <!-- FORMATION --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg> Votre parcours scolaire / académique
 </div> <div class="section-block-sub">Vos études, diplômes obtenus, certifications. Même une formation courte compte ! Ex : BTS, Licence, CAP, certificat professionnel…</div> <div class="dynamic-section" id="formationSect"></div> <p class="dyn-sort-hint" id="formationSect-hint">Glisser pour réordonner</p> <button class="btn-add-dyn" onclick="addDynItem('formation')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une formation / diplôme</button> <div class="panel-divider"></div> <!-- EXPÉRIENCE --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg> Vos expériences professionnelles
 </div> <div class="section-block-sub">Les entreprises, boutiques, chantiers ou projets où vous avez travaillé. La durée sera calculée automatiquement.</div> <div class="dynamic-section" id="experienceSect"></div> <p class="dyn-sort-hint" id="experienceSect-hint">Glisser pour réordonner</p> <button class="btn-add-dyn" onclick="addDynItem('experience')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une expérience</button> <div class="panel-divider"></div> <!-- PROJETS --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg> Vos réalisations / projets
 </div> <div class="section-block-sub">Montrez votre travail concret : chantiers terminés, sites créés, produits vendus, missions accomplies. Ajoutez des photos pour convaincre.</div> <div class="dynamic-section" id="projetSect"></div> <p class="dyn-sort-hint" id="projetSect-hint">Glisser pour réordonner</p> <button class="btn-add-dyn" onclick="addDynItem('projet')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une réalisation / projet</button> <div class="panel-divider"></div> <!-- SERVICES --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg> Ce que vous proposez à vos clients
 </div> <div class="section-block-sub">Listez vos services ou prestations. Ex : <em>Plomberie, Réparation fuite</em> — <em>Cuisine traiteur, buffets événements</em> — <em>Comptabilité PME</em>…</div> <div class="dynamic-section" id="serviceSect"></div> <p class="dyn-sort-hint" id="serviceSect-hint">Glisser pour réordonner</p> <button class="btn-add-dyn" onclick="addDynItem('service')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter un service</button> <div class="panel-divider"></div> <!-- FORMATIONS PROPOSÉES --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/></svg> Offres &amp; Formations proposées
 </div> <div class="section-block-sub">Ajoutez ici vos produits, formations, ateliers ou offres à vendre. Indiquez le titre, une photo, le prix et un lien pour commander ou s'inscrire.</div> <div class="dynamic-section" id="formationPropoSect"></div> <p class="dyn-sort-hint" id="formationPropoSect-hint">Glisser pour réordonner</p> <button class="btn-add-dyn" onclick="addDynItem('formationPropo')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une offre / produit / formation</button> <div class="panel-divider"></div>

<?php
// Sections Témoignages & FAQ — réservées au plan le plus élevé
$is_premium_user = ($premium_plan_id !== null && $user_plan_id !== null && (int)$user_plan_id === (int)$premium_plan_id);
?>

<!-- ════════════════════ TÉMOIGNAGES CLIENTS (PREMIUM) ════════════════════ -->
<?php if ($is_premium_user): ?>
 <div class="section-block-title">
   <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
   Témoignages clients
 </div>
 <div class="section-block-sub">Ajoutez les avis de vos clients. Vous pouvez inclure une photo et le lien d’une vidéo (YouTube, Vimeo, Facebook, Instagram, Google Drive). Section réservée au plan <strong><?= htmlspecialchars($premium_plan_nom) ?></strong>.</div>
 <div class="dynamic-section" id="temoignageSect"></div>
 <p class="dyn-sort-hint" id="temoignageSect-hint">Glisser pour réordonner</p>
 <button class="btn-add-dyn" onclick="addDynItem('temoignage')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter un témoignage</button>
 <div class="panel-divider"></div>

 <!-- ════════════════════ FAQ (PREMIUM) ════════════════════ -->
 <div class="section-block-title">
   <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
   Questions fréquentes (FAQ)
 </div>
 <div class="section-block-sub">Ajoutez les questions que vos visiteurs posent souvent. Section réservée au plan <strong><?= htmlspecialchars($premium_plan_nom) ?></strong>.</div>
 <div class="dynamic-section" id="faqSect"></div>
 <p class="dyn-sort-hint" id="faqSect-hint">Glisser pour réordonner</p>
 <button class="btn-add-dyn" onclick="addDynItem('faq')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une question / réponse</button>
 <div class="panel-divider"></div>
<?php else: ?>
 <!-- Aperçu verrouillé témoignages & FAQ -->
 <div style="background:rgba(23,61,255,.06);border:2px dashed rgba(23,61,255,.35);border-radius:var(--radius);padding:20px 18px;margin-bottom:16px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
   <div style="width:44px;height:44px;border-radius:50%;background:#173dff;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
     <svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" width="20" height="20"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
   </div>
   <div style="flex:1;min-width:200px;">
     <div style="font-weight:600;font-size:.9rem;color:var(--text);margin-bottom:3px;">Témoignages clients & FAQ</div>
     <div style="font-size:.78rem;color:var(--text-3);line-height:1.5;">Ces sections sont réservées au plan <strong style="color:#173dff"><?= htmlspecialchars($premium_plan_nom) ?></strong>. Passez à ce plan pour ajouter des avis clients et une FAQ à votre portfolio.</div>
   </div>
   <a href="<?= BASE_PATH ?>/utilisateur/abonnement" style="display:inline-flex;align-items:center;gap:6px;background:#173dff;color:#fff;padding:9px 18px;border-radius:50px;font-size:.78rem;font-weight:600;text-decoration:none;flex-shrink:0;">
     <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
     Passer au <?= htmlspecialchars($premium_plan_nom) ?>
   </a>
 </div>
 <div class="panel-divider"></div>
<?php endif; ?>

<!-- MODÈLE DE PORTFOLIO --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg> Choisir un modèle de portfolio
 </div> <div class="section-block-sub"> Les modèles <strong style="color:var(--primary)">disponibles</strong> pour votre plan <strong style="color:var(--primary)"><?= htmlspecialchars($user_plan_name) ?></strong> (<?= $user_plan_prix > 0 ? number_format($user_plan_prix, 0, ',', ' ') . ' FCFA' : 'Gratuit' ?>) sont accessibles directement.
 Les modèles nécessitant un abonnement plus cher sont verrouillés.
 </div> <?php if ($pfIsPublished && $user_plan_prix == 0): ?> <!-- Alerte visible uniquement pour plan gratuit avec portfolio déjà publié --> <div class="template-change-alert" id="templateChangeAlert"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> <span> Votre portfolio est déjà publié. Changer de modèle nécessitera un <strong>nouveau paiement</strong> pour republier.</span> </div> <?php endif; ?> <input type="hidden" id="selectedTemplateId" value="<?= $pfTemplateId ?>"> <!-- Personnalisation (D-065) : champ texte masqué pour être suivi par l'aperçu, l'enregistrement et « Annuler » --> <input type="text" id="pfDesign" hidden aria-hidden="true" tabindex="-1" autocomplete="off" value="<?= htmlspecialchars((string) \App\Support\Portfolio\PortfolioDesign::encode($portfolio['design_config'] ?? null)) ?>"> <!-- Template d'origine (pour détecter les changements) --> <input type="hidden" id="originalTemplateId" value="<?= $pfCurrentTemplateId ?>"> <?php if (empty($templates)): ?> <div class="tpl-empty"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg> <p>Aucun modèle disponible pour le moment.</p> <p style="margin-top:6px;font-size:.75rem"><a href="<?= BASE_PATH ?>/utilisateur/abonnement" style="color:var(--primary);font-weight:600">Améliorez votre abonnement</a> pour accéder aux modèles.</p> </div> <?php else: ?> <div class="template-row" id="templateGrid"> <?php foreach ($templates as $idx => $tpl):
 $tplFilePath = resource_path('views/portfolio/templates/' . pathinfo((string) $tpl['file_path'], PATHINFO_FILENAME) . '.php');
 $palette = extractTemplateColors($tplFilePath);
 $slug_tpl = extractSlug($tpl['file_path']);
 $tplId = (int)$tpl['id'];
 $tplName = htmlspecialchars($tpl['nom']);
 $tplPrix = (float)($tpl['abonnement_prix'] ?? 0);
 $isUserPlan = in_array($tplId, $userTemplateIds);
 $planBadge = !$isUserPlan ? htmlspecialchars($tpl['abonnement_nom'] ?? 'Premium') : '';
 $isSelected = ($pfTemplateId > 0) ? ($tplId === $pfTemplateId) : ($idx === 0 && $isUserPlan);
 $jsData = json_encode([
 'id' => $tplId,
 'name' => $tpl['nom'],
 'slug' => $slug_tpl,
 'primary' => $palette['primary'],
 'secondary' => $palette['secondary'],
 'heroBg' => $palette['heroBg'],
 'pillBg' => $palette['pillBg'],
 'bodyBg' => $palette['bodyBg'],
 'cardBg' => $palette['cardBg'],
 'userPlan' => $isUserPlan,
 'planName' => $tpl['abonnement_nom'] ?? '',
 'planPrix' => $tplPrix,
 ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
 ?> <div class="template-item<?= $isSelected ? ' selected' : '' ?><?= !$isUserPlan ? ' locked' : '' ?>"
 id="tpl-btn-<?= $tplId ?>"
 data-tpl='<?= $jsData ?>'
 onclick="previewTemplate(this)"
 title="<?= $tplName ?><?= !$isUserPlan ? ' — Nécessite le plan ' . htmlspecialchars($tpl['abonnement_nom'] ?? 'Premium') : '' ?>"> <div class="template-thumb" style="background:<?= htmlspecialchars($palette['heroBg']) ?>"> <div class="tpl-mockup"> <div class="tpl-mock-hero" style="background:<?= htmlspecialchars($palette['heroBg']) ?>"> <div class="tpl-mock-avatar"></div> <div class="tpl-mock-info"> <div class="tpl-mock-line wide" style="background:rgba(255,255,255,.9)"></div> <div class="tpl-mock-line med" style="background:rgba(255,255,255,.55)"></div> </div> </div> <div class="tpl-mock-body"> <div class="tpl-mock-section"> <div class="tpl-mock-stitle" style="background:<?= htmlspecialchars($palette['primary']) ?>"></div> <div class="tpl-mock-line full"></div> <div class="tpl-mock-line wide"></div> </div> <div class="tpl-mock-section"> <div class="tpl-mock-stitle" style="background:<?= htmlspecialchars($palette['primary']) ?>"></div> <div class="tpl-mock-line full"></div> <div class="tpl-mock-line med"></div> </div> </div> </div> <div class="tpl-badges"> <?php if (!$isUserPlan): ?> <span class="tpl-badge tpl-locked-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><?= $planBadge ?></span> <?php else: ?> <span class="tpl-badge tpl-free-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Disponible</span> <?php endif; ?> </div> <?php if ($isSelected): ?><div class="tpl-selected-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></div><?php endif; ?> </div> <div class="tpl-item-footer"> <span class="tpl-item-name"><?= $tplName ?></span> <?php if ($isSelected): ?><span class="tpl-chosen-tag">Sél.</span><?php endif; ?> </div> <div class="tpl-hover-overlay"><span class="tpl-hover-hint"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Voir l'aperçu</span></div> </div> <?php endforeach; ?> </div> <?php endif; ?> <div class="tpl-selected-summary" id="pfSelectedTplSummary" style="<?= $pfTemplateId ? '' : 'display:none' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
      <span>Modèle sélectionné : <strong id="pfSelectedTplName"><?php
        $__pfDefTplName = '';
        foreach ($templates as $__t) { if ((int)$__t['id'] === $pfTemplateId) { $__pfDefTplName = $__t['nom']; break; } }
        echo htmlspecialchars($__pfDefTplName);
      ?></strong></span>
    </div> <div class="form-actions" style="margin-top:24px"> <button class="btn-save" id="btnSaveMain" onclick="saveProfile()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Enregistrer les modifications
 </button> <a href="<?= BASE_PATH ?>/utilisateur/portfolios" class="btn-secondary" style="text-decoration:none;display:inline-flex;align-items:center;">Annuler</a> </div> </div> </div> <!-- APERÇU EN TEMPS RÉEL (HTML LIVE) --> <div class="preview-panel"> <div class="preview-url-bar"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg> <?= htmlspecialchars($publicBaseUrl) ?>/portfolio/<span id="prev-slug-bar"><?= $pfSlug ?: 'votreSlug' ?></span> </div> </div> </div> </div>
</div>

<!-- INLINE PREVIEW MODAL (Voir en ligne / Prévisualiser) -->
<div class="inline-preview-overlay" id="inlinePreviewModal">
 <div class="inline-preview-topbar">
  <div class="inline-preview-title">
   <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
   <span id="inlinePreviewTitle">Aperçu</span>
  </div>
  <div class="inline-preview-actions">
   <a class="btn-inline-newtab" id="inlinePreviewNewTab" href="#" target="_blank" rel="noopener" style="text-decoration:none">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
    Ouvrir dans un nouvel onglet
   </a>
   <button class="btn-inline-close" onclick="closeInlinePreview()" aria-label="Fermer">
    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
   </button>
  </div>
 </div>
 <iframe class="inline-preview-frame" id="inlinePreviewFrame" src="" title="Aperçu"></iframe>
</div>
<!-- MODAL TEMPLATE -->
<div class="tpl-modal-overlay" id="tplModal" role="dialog" aria-modal="true"> <div class="tpl-modal"> <div class="tpl-modal-header"> <div class="tpl-modal-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" style="flex-shrink:0"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg> <span>Aperçu&nbsp;: <strong id="tplModalName">Modèle</strong></span> </div> <div class="tpl-modal-actions"> <button class="btn-tpl-select" id="btnTplApply" onclick="applyTemplate()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="20 6 9 17 4 12"/></svg> <span id="btnTplApplyText">Utiliser ceci</span> </button> <button class="btn-tpl-close" onclick="closeTemplateModal()" aria-label="Fermer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button> </div> </div> <div class="tpl-locked-banner" id="tplLockedBanner"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg> <span id="tplLockedBannerText">Ce modèle nécessite le plan <strong>Premium</strong></span> <a href="<?= BASE_PATH ?>/utilisateur/abonnement" style="margin-left:auto;color:#173dff;font-weight:600;text-decoration:underline;white-space:nowrap">Changer d'abonnement →</a> </div> <div class="tpl-modal-urlbar"> <div class="tpl-urlbar-inner"> <span class="tpl-urlbar-lock"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg></span> <span id="tplModalUrl"><?= htmlspecialchars($publicBaseUrl) ?>/portfolio/votre-slug</span> </div> </div> <div class="tpl-modal-body" id="tplModalBody"> <div class="tpl-device-notch"></div> <div class="tpl-device-home"></div> <div class="tpl-device-frame" id="tplDeviceFrame"> <div class="tpl-modal-loading" id="tplLoading"> <div class="tpl-spinner"></div> <div class="tpl-loading-text">Chargement de l'aperçu…</div> </div> <iframe id="tplPreviewFrame" name="tplPreviewFrame" src="" title="Aperçu du template" loading="lazy" sandbox="allow-same-origin allow-scripts"></iframe> </div> </div> <div class="tpl-modal-bar"> <div class="tpl-modal-bar-left"> <div class="tpl-live-dot"></div> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg> Aperçu visiteurs &nbsp;·&nbsp; <strong id="tplModalModeLabel">Mode démo</strong> </div> <div style="display:flex;align-items:center;gap:6px"> <span class="tpl-bar-badge" id="tplDeviceBadge"> Bureau</span> <span class="tpl-bar-badge"><?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></span> </div> </div> </div>
</div> <!-- MODAL UPGRADE TEMPLATE -->
<div class="upgrade-tpl-overlay" id="upgradeTplModal" role="dialog" aria-modal="true"> <div class="upgrade-tpl-modal"> <div class="upgrade-tpl-icon"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg> </div> <div class="upgrade-tpl-title">Modèle non disponible </div> <div class="upgrade-tpl-sub"> Le modèle <strong id="upgradeTplName">sélectionné</strong> n'est pas inclus dans votre abonnement actuel.<br> Pour l'utiliser, passez à un abonnement dont le prix est supérieur ou égal au prix requis.
 </div> <div class="upgrade-tpl-plan-name"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Plan requis : <strong id="upgradeTplPlanName">Premium</strong> </div> <div class="upgrade-tpl-actions"> <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="btn-upgrade-now"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Améliorer mon abonnement
 </a> <button class="btn-choose-other" onclick="closeUpgradeTplModal()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="15 18 9 12 15 6"/></svg> Choisir un autre modèle
 </button> <button class="btn-close-sm" onclick="closeUpgradeTplModal()">Non, merci</button> </div> </div>
</div> <!-- MODAL SUCCÈS SAUVEGARDE -->
<div class="save-modal-overlay" id="saveModal" role="dialog" aria-modal="true"> <div class="save-modal"> <div class="save-modal-icon" id="saveModalIcon"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> </div> <div class="save-modal-title" id="saveModalTitle">Portfolio enregistré ! </div> <div class="save-modal-sub" id="saveModalSub">Votre portfolio a été sauvegardé avec succès.</div> <div class="save-modal-slug"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg> <span id="saveModalSlugText">votreSlug</span> </div> <div class="save-modal-actions" id="saveModalActions"> <!-- Boutons injectés dynamiquement --> </div> </div>
</div> <!-- TOAST -->
<div id="toast" role="status" aria-live="polite"> <svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> <span id="toastMsg">Modifications enregistrées !</span>
</div>
<!-- ── Popup de confirmation personnalisée (remplace confirm()) ── -->
<style>
.cconfirm-overlay{display:none;position:fixed;inset:0;z-index:100000;background:rgba(10,14,36,.65);backdrop-filter:blur(5px);align-items:center;justify-content:center;padding:16px}
.cconfirm-overlay.active{display:flex;animation:cconfirmFade .18s ease}
@keyframes cconfirmFade{from{opacity:0}to{opacity:1}}
.cconfirm-box{background:#fff;border-radius:16px;max-width:420px;width:100%;padding:28px 26px 22px;box-shadow:0 20px 60px rgba(0,0,0,.3);text-align:center;animation:cconfirmPop .2s ease}
@keyframes cconfirmPop{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
.cconfirm-icon{width:52px;height:52px;border-radius:50%;background:#fef2f2;color:#dc2626;display:flex;align-items:center;justify-content:center;margin:0 auto 16px}
.cconfirm-icon svg{width:26px;height:26px}
.cconfirm-title{font-size:1.05rem;font-weight:600;color:#111827;margin-bottom:8px}
.cconfirm-msg{font-size:.9rem;color:#6b7280;line-height:1.55;margin-bottom:22px;white-space:pre-line}
.cconfirm-actions{display:flex;gap:10px;justify-content:center}
.cconfirm-btn{flex:1;padding:11px 18px;border-radius:10px;font-size:.88rem;font-weight:600;border:none;cursor:pointer;transition:.15s}
.cconfirm-btn.cancel{background:#f3f4f6;color:#374151}
.cconfirm-btn.cancel:hover{background:#e5e7eb}
.cconfirm-btn.ok{background:#dc2626;color:#fff}
.cconfirm-btn.ok:hover{background:#b91c1c}
.cconfirm-btn.ok.safe{background:#2563eb}
.cconfirm-btn.ok.safe:hover{background:#1d4ed8}
</style>
<div class="cconfirm-overlay" id="cconfirmOverlay">
    <div class="cconfirm-box">
        <div class="cconfirm-icon" id="cconfirmIcon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg></div>
        <div class="cconfirm-title" id="cconfirmTitle">Confirmation</div>
        <div class="cconfirm-msg" id="cconfirmMsg"></div>
        <div class="cconfirm-actions">
            <button type="button" class="cconfirm-btn cancel" id="cconfirmCancelBtn">Annuler</button>
            <button type="button" class="cconfirm-btn ok" id="cconfirmOkBtn">Confirmer</button>
        </div>
    </div>
</div>
<script>
function customConfirm(message, opts = {}) {
    return new Promise(resolve => {
        const overlay = document.getElementById('cconfirmOverlay');
        const titleEl = document.getElementById('cconfirmTitle');
        const msgEl = document.getElementById('cconfirmMsg');
        const okBtn = document.getElementById('cconfirmOkBtn');
        const cancelBtn = document.getElementById('cconfirmCancelBtn');

        titleEl.textContent = opts.title || 'Confirmation';
        msgEl.textContent = message || '';
        okBtn.textContent = opts.okText || 'Confirmer';
        cancelBtn.textContent = opts.cancelText || 'Annuler';
        okBtn.className = 'cconfirm-btn ok' + (opts.danger === false ? ' safe' : '');

        overlay.classList.add('active');

        function cleanup(result) {
            overlay.classList.remove('active');
            okBtn.removeEventListener('click', onOk);
            cancelBtn.removeEventListener('click', onCancel);
            overlay.removeEventListener('click', onOverlay);
            document.removeEventListener('keydown', onKey);
            resolve(result);
        }
        function onOk() { cleanup(true); }
        function onCancel() { cleanup(false); }
        function onOverlay(e) { if (e.target === overlay) cleanup(false); }
        function onKey(e) { if (e.key === 'Escape') cleanup(false); }

        okBtn.addEventListener('click', onOk);
        cancelBtn.addEventListener('click', onCancel);
        overlay.addEventListener('click', onOverlay);
        document.addEventListener('keydown', onKey);
    });
}
</script>
<script>
// CONFIG PHP → JS
const BASE_PATH = '<?= BASE_PATH ?>';
let PORTFOLIO_ID = <?= $portfolioId ?: 0 ?>;
let PF_EST_PUBLIE_JS = <?= $pfIsPublished ? 'true' : 'false' ?>;
let PF_SLUG_JS = '<?= addslashes($pfSlug) ?>';
const MEDIA_BASE = '<?= rtrim($mediaBaseUrl, '/') ?>/';
const APP_NAME_JS = '<?= addslashes(APP_NAME) ?>';
const PUBLIC_BASE_URL_JS = '<?= addslashes($publicBaseUrl) ?>';
// Vraie URL de base HTTPS, calculée dynamiquement à partir de l'hôte courant
// (jamais figée : si le domaine change, ce code n'a pas besoin d'être touché).
const SITE_BASE_URL = window.location.origin + BASE_PATH;
const USER_PLAN_PRIX = <?= (float)$user_plan_prix ?>;
const NB_PORTFOLIOS_MAX = <?= (int)$nb_portfolios_max ?>;
const NB_PORTFOLIOS_CURRENT = <?= (int)$nb_portfolios ?>;
const NB_TENTATIVES_MAX = <?= (int)$nb_tentatives_modification ?>;
let NB_MODIFS_RESTANTES = <?= (int)$modifs_restantes_pf ?>;
let MODIF_LIMIT_REACHED = <?= $modif_limit_reached_pf ? 'true' : 'false' ?>;
// Lot C (12/12/2026) : la zone des bandeaux se met à jour en direct (abonnement ou paiement faits ailleurs) ; l'état de blocage suit,
// sans recharger la page (bandeau « verrouillé » = .limit-hero sans .warn). Le serveur reste juge à l'enregistrement.
document.addEventListener('live:updated', function (e) {
 if (!e.detail || e.detail.id !== 'pfLimitZone') return;
 var z = document.getElementById('pfModifAlertZone');
 MODIF_LIMIT_REACHED = !!(z && z.querySelector('.limit-hero:not(.warn)'));
});
const USER_TEMPLATE_IDS = <?= json_encode(array_values($userTemplateIds)) ?: '[]' ?>;
const PRIX_CREATION_PF_JS = <?= (float)($prix_creation_portfolio ?? 0) ?>;
const DEVISE_PF_JS = '<?= addslashes($devise_pf ?? 'XOF') ?>';
const USER_PLAN_NAME_PF_JS = '<?= addslashes(htmlspecialchars($user_plan_name ?? '', ENT_QUOTES)) ?>';

// Reconstruit dynamiquement l'alerte de quota de modifications (plan gratuit)
// juste après un enregistrement, sans attendre un rechargement de page —
// même correction que pour les CV (le bandeau ne se mettait à jour
// qu'après être sorti puis revenu en mode édition).
function updatePfModifAlertZone(nbRestantes) {
 if (nbRestantes === null || nbRestantes === undefined) return;
 NB_MODIFS_RESTANTES = nbRestantes;
 MODIF_LIMIT_REACHED = (nbRestantes <= 0);
 const zone = document.getElementById('pfModifAlertZone');
 if (!zone) return;
 const abonnementUrl = BASE_PATH + '/utilisateur/abonnement';
 const payerUrl = BASE_PATH + '/utilisateur/payer/' + encodeURIComponent(PF_SLUG_JS || '');
 const prixFmt = Math.round(PRIX_CREATION_PF_JS).toLocaleString('fr-FR');
 const lockIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>';
 const warnIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
 if (MODIF_LIMIT_REACHED) {
 zone.innerHTML = `<div class="limit-hero"><div class="limit-hero-icon">${lockIcon}</div><div class="limit-hero-body"><h2 class="limit-hero-title">Modifications de ce portfolio verrouillées</h2><p class="limit-hero-text">Votre plan <strong>${USER_PLAN_NAME_PF_JS}</strong> autorise <strong>${NB_TENTATIVES_MAX} modification(s)</strong> par portfolio, et vous les avez toutes utilisées sur celui-ci. C'est pour ça que le formulaire ci-dessous est en lecture seule : vous pouvez toujours consulter vos informations, mais plus les enregistrer.</p><p class="limit-hero-text limit-hero-sub">Deux options pour continuer :</p><div class="limit-hero-actions"><a href="${abonnementUrl}" class="limit-hero-cta">Passer à un plan payant →</a>${PF_SLUG_JS ? `<a href="${payerUrl}" class="limit-hero-cta-outline">Payer ${prixFmt} ${DEVISE_PF_JS} pour réinitialiser ce portfolio →</a>` : ''}</div></div></div>`;
 } else if (nbRestantes <= 2) {
 zone.innerHTML = `<div class="limit-hero warn"><div class="limit-hero-icon">${warnIcon}</div><div class="limit-hero-body"><h2 class="limit-hero-title">Il vous reste ${nbRestantes} modification(s) sur ce portfolio</h2><p class="limit-hero-text">Votre plan <strong>${USER_PLAN_NAME_PF_JS}</strong> limite le nombre de modifications par portfolio. Une fois ce quota épuisé, le formulaire passera en lecture seule.</p><a href="${abonnementUrl}" class="limit-hero-cta">Passer à un plan payant →</a></div></div>`;
 } else {
 zone.innerHTML = `<div class="plan-alert" style="background:rgba(23,61,255,.06);border-color:rgba(23,61,255,.2);color:#1a1a2c;"><svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" style="flex-shrink:0;width:18px;height:18px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg><span>Plan gratuit : vous avez <strong>${nbRestantes} modification(s)</strong> restante(s) sur ${NB_TENTATIVES_MAX} pour ce portfolio.</span></div>`;
 }
}
// Indique si l'utilisateur est sur le plan le plus cher (premium) — active les sections témoignages & FAQ
const IS_PREMIUM_PLAN = <?= ($premium_plan_id !== null && $user_plan_id !== null && (int)$user_plan_id === (int)$premium_plan_id) ? 'true' : 'false' ?>;

// Statut de publication du portfolio courant
const PF_IS_PUBLISHED = <?= $pfIsPublished ? 'true' : 'false' ?>;
const PF_SLUG_INITIAL = '<?= addslashes($pfSlug) ?>';
// Template d'origine pour détecter les changements (plan gratuit uniquement)
const PF_ORIGINAL_TEMPLATE_ID = <?= (int)$pfCurrentTemplateId ?>;

const initSectionTitles = <?= $pfSectionTitlesJson ?>;
const initSectionOrder = <?= $pfSectionOrderJson ?>;
const initSections = {
 pourquoi_moi : <?= $pfPourquoiMoi ?>,
 formations : <?= $pfFormations ?>,
 experiences : <?= $pfExperiences ?>,
 projets : <?= $pfProjets ?>,
 services : <?= $pfServices ?>,
 formations_proposees : <?= $pfFormationsProposees ?>,
 temoignages : <?= $pfTemoignages ?>,
 faq : <?= $pfFaq ?>,
 competences : <?= $pfCompetences ?>,
 langues : <?= $pfLangues ?>
};

// SIDEBAR & LOGOUT

function openLogoutModal() { document.getElementById('logoutModal').classList.add('open'); document.body.style.overflow='hidden'; }
function closeLogoutModal() { document.getElementById('logoutModal').classList.remove('open'); document.body.style.overflow=''; }
document.getElementById('logoutModal').addEventListener('click', function(e){ if(e.target===this) closeLogoutModal(); });

// ── COLLABORATEURS (partage portfolio) ───────────────────────
let _collabItemType = null;
let _collabItemId = null;

function openCollabModal(itemType, itemId, itemName) {
    _collabItemType = itemType;
    _collabItemId = itemId;
    document.getElementById('collabItemName').textContent = '« ' + itemName + ' »';
    document.getElementById('collabEmailsInput').value = '';
    document.getElementById('collabErrors').innerHTML = '';
    document.getElementById('collabList').innerHTML = '<div class="collab-empty">Chargement…</div>';
    document.getElementById('collabModalOverlay').classList.add('open');
    loadCollabList();
}

function closeCollabModal() {
    document.getElementById('collabModalOverlay').classList.remove('open');
    _collabItemType = null;
    _collabItemId = null;
}

function collabEscHtml(s) {
    if (!s && s !== 0) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function loadCollabList() {
    if (!_collabItemType || !_collabItemId) return;
    fetch(`<?= BASE_PATH ?>/api/utilisateur/collaborateurs/list?item_type=${_collabItemType}&item_id=${_collabItemId}`)
    .then(r => r.json())
    .then(data => {
        const listEl = document.getElementById('collabList');
        if (!data.success) {
            listEl.innerHTML = '<div class="collab-empty">' + collabEscHtml(data.message || 'Erreur de chargement') + '</div>';
            return;
        }
        if (!data.collaborateurs || data.collaborateurs.length === 0) {
            listEl.innerHTML = '<div class="collab-empty">Personne n\'a encore été ajouté.</div>';
            return;
        }
        listEl.innerHTML = data.collaborateurs.map(c => {
            const initials = (c.fullname || c.email || '?').trim().charAt(0).toUpperCase();
            const avatar = c.avatar_url
                ? `<img src="${collabEscHtml(c.avatar_url)}" alt="">`
                : `<span>${collabEscHtml(initials)}</span>`;
            const accessLabel = c.access_level === 'edit' ? 'Modifie' : 'Voit';
            return `
                <div class="collab-item">
                    <div class="collab-av">${avatar}</div>
                    <div class="collab-info">
                        <div class="collab-name">${collabEscHtml(c.fullname || 'Utilisateur')}</div>
                        <div class="collab-email">${collabEscHtml(c.email)}</div>
                    </div>
                    <span class="collab-badge" id="collabBadge${c.id}">${accessLabel}</span>
                    <select class="collab-edit-select" id="collabSelect${c.id}" style="display:none">
                        <option value="view" ${c.access_level === 'view' ? 'selected' : ''}>Voit</option>
                        <option value="edit" ${c.access_level === 'edit' ? 'selected' : ''}>Modifie</option>
                    </select>
                    <button type="button" class="collab-edit" id="collabEditBtn${c.id}" onclick="toggleCollabEdit(${c.id})" title="Modifier la permission">
                        <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    </button>
                    <button type="button" class="collab-save" id="collabSaveBtn${c.id}" style="display:none" onclick="saveCollabAccess(${c.id})" title="Enregistrer">
                        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                    </button>
                    <button type="button" class="collab-remove" onclick="removeCollab(${c.id})" title="Retirer">
                        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            `;
        }).join('');
    })
    .catch(() => {
        document.getElementById('collabList').innerHTML = '<div class="collab-empty">Erreur de connexion au serveur</div>';
    });
}

function submitCollabAdd() {
    if (!_collabItemType || !_collabItemId) return;
    const raw = document.getElementById('collabEmailsInput').value;
    const emails = raw.split(/[,;\n]+/).map(e => e.trim()).filter(Boolean);
    const errBox = document.getElementById('collabErrors');
    errBox.innerHTML = '';

    if (emails.length === 0) {
        errBox.innerHTML = '<div class="collab-error-item">Veuillez entrer au moins un email.</div>';
        return;
    }

    const btn = document.getElementById('collabAddBtn');
    btn.disabled = true;

    fetch(`<?= BASE_PATH ?>/api/utilisateur/collaborateurs/add`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            item_type: _collabItemType,
            item_id: _collabItemId,
            emails: emails,
            access_level: document.getElementById('collabAccessLevel').value
        })
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (!data.success) {
            errBox.innerHTML = `<div class="collab-error-item">${collabEscHtml(data.message || 'Erreur')}</div>`;
            return;
        }
        if (data.errors && data.errors.length) {
            errBox.innerHTML = data.errors.map(e => `<div class="collab-error-item">${collabEscHtml(e.email)} — ${collabEscHtml(e.message)}</div>`).join('');
        }
        if (data.added && data.added.length) {
            document.getElementById('collabEmailsInput').value = '';
            showToast(data.added.length + ' personne(s) ajoutée(s)', 'success');
            loadCollabList();
        }
    })
    .catch(() => {
        btn.disabled = false;
        errBox.innerHTML = '<div class="collab-error-item">Erreur de connexion au serveur</div>';
    });
}

function toggleCollabEdit(id) {
    const badge = document.getElementById('collabBadge' + id);
    const editBtn = document.getElementById('collabEditBtn' + id);
    const select = document.getElementById('collabSelect' + id);
    const saveBtn = document.getElementById('collabSaveBtn' + id);
    if (!badge || !editBtn || !select || !saveBtn) return;
    badge.style.display = 'none';
    editBtn.style.display = 'none';
    select.style.display = 'inline-block';
    saveBtn.style.display = 'flex';
}

function saveCollabAccess(id) {
    const select = document.getElementById('collabSelect' + id);
    const saveBtn = document.getElementById('collabSaveBtn' + id);
    if (!select || !saveBtn) return;
    const newAccess = select.value;
    saveBtn.disabled = true;

    fetch(`<?= BASE_PATH ?>/api/utilisateur/collaborateurs/update`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, access_level: newAccess })
    })
    .then(r => r.json())
    .then(data => {
        saveBtn.disabled = false;
        if (data.success) {
            showToast('Permission mise à jour', 'success');
            loadCollabList();
        } else {
            showToast(data.message || 'Erreur', 'error');
        }
    })
    .catch(() => {
        saveBtn.disabled = false;
        showToast('Erreur de connexion au serveur', 'error');
    });
}

async function removeCollab(id) {
    const ok = await customConfirm('Retirer cette personne ?', {title: 'Confirmation', okText: 'Retirer'});
    if (!ok) return;
    fetch(`<?= BASE_PATH ?>/api/utilisateur/collaborateurs/remove`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Personne retirée', 'success');
            loadCollabList();
        } else {
            showToast(data.message || 'Erreur', 'error');
        }
    })
    .catch(() => showToast('Erreur de connexion au serveur', 'error'));
}

document.addEventListener('keydown', function(e){
 if(e.key==='Escape'){ closeLogoutModal(); closeTemplateModal(); closeSaveModal(); closeUpgradeTplModal(); }
});

function addSwipeClose(el, closeFn) {
 let startY = 0;
 el.addEventListener('touchstart', e => { startY = e.touches[0].clientY; }, { passive: true });
 el.addEventListener('touchend', e => { if (e.changedTouches[0].clientY - startY > 80) closeFn(); }, { passive: true });
}
addSwipeClose(document.getElementById('logoutModal'), closeLogoutModal);

// SLUG
// Sur un portfolio existant on ne touche jamais au slug automatiquement (il est déjà défini et publié).
// Sur une création, tant que l'utilisateur n'a pas modifié le slug lui-même, on le génère depuis prénom+nom.
let slugManuallyEdited = <?= $portfolioId > 0 ? 'true' : 'false' ?>;

function removeAccentsSlug(str){
 return str.normalize('NFD').replace(/[\u0300-\u036f]/g,'');
}

function refreshSlugUrlDisplay(val){
 const display = val || 'votreSlug';
 const slugUrlEl = document.getElementById('slugPreviewUrl');
 if(slugUrlEl) slugUrlEl.textContent = SITE_BASE_URL+'/portfolio/'+display;
 const slugBar = document.getElementById('prev-slug-bar');
 if(slugBar) slugBar.textContent = display;
 checkSlugAvailability(val);
}

// VÉRIFICATION DE DISPONIBILITÉ DU SLUG (arrière-plan, avec debounce)
let _slugCheckTimer = null;
let _slugCheckSeq = 0;
function checkSlugAvailability(slug){
 const box = document.getElementById('slugAvailability');
 if (!box) return;
 clearTimeout(_slugCheckTimer);
 slug = (slug || '').trim();
 if (!slug || slug.length < 2) { box.style.display = 'none'; return; }
 const mySeq = ++_slugCheckSeq;
 box.style.display = 'flex';
 box.style.color = 'var(--text-3)';
 box.innerHTML = '<span class="slug-check-spinner"></span> Vérification de la disponibilité...';
 _slugCheckTimer = setTimeout(() => {
 fetch(`${BASE_PATH}/api/utilisateur/portfolio/check-slug?slug=${encodeURIComponent(slug)}&portfolio_id=${PORTFOLIO_ID}`, { credentials: 'same-origin' })
 .then(r => r.json())
 .then(data => {
 if (mySeq !== _slugCheckSeq) return; // réponse obsolète
 if (!data || data.success !== true) { box.style.display = 'none'; return; }
 if (data.available) {
 box.style.color = '#16a34a';
 box.innerHTML = '✓ Cette adresse est disponible';
 } else {
 box.style.color = '#dc2626';
 box.innerHTML = '✗ Ce lien est déjà pris — modifiez juste le champ « Slug » ci-dessus (par ex. en ajoutant un chiffre ou un mot), pas besoin de changer votre nom.';
 }
 })
 .catch(() => { if (mySeq === _slugCheckSeq) box.style.display = 'none'; });
 }, 450);
}

function autoGenerateSlug(){
 if(slugManuallyEdited) return; // l'utilisateur a déjà personnalisé son slug, on n'écrase plus rien
 const slugInput = document.getElementById('inp-slug');
 if(!slugInput) return;
 const fn = v('inp-firstname'), ln = v('inp-lastname');
 const base = removeAccentsSlug((fn+ln)).toLowerCase().replace(/[^a-z0-9]/g,'');
 slugInput.value = base;
 refreshSlugUrlDisplay(base);
}

function sanitizeSlug(input){
 slugManuallyEdited = true; // dès que l'utilisateur touche au champ slug, on arrête la génération auto
 let val=input.value.toLowerCase().replace(/[\s\-]+/g,'').replace(/[^a-z0-9]/g,'');
 input.value=val;
 refreshSlugUrlDisplay(val);
}

// COMPÉTENCES & LANGUES — aperçu live (pills), basé sur les sections dynamiques
function renderCompLangPreview() {
 updatePreview();
}
function normalizeCompLangData(d) {
 // Compatibilité avec les anciennes données enregistrées comme simples chaînes
 if (typeof d === 'string') return { nom: d, niveau: '' };
 return { nom: d?.nom || '', niveau: d?.niveau || '' };
}

// PHOTO
let photoDataUrl = null;
let PF_REMOVE_PHOTO = false;
function retirerPhoto(){
 photoDataUrl = null; PF_REMOVE_PHOTO = true;
 document.getElementById('photoPreview').innerHTML = '';
 document.getElementById('photoInput').value = '';
 const av = document.getElementById('sidebarAvatar'); if(av) av.textContent = '';
 calcCompletion(); updatePreview();
}
function handlePhotoUpload(input){
 const file = input.files[0]; if(!file) return;
 if(file.size > 5*1024*1024){ showToast(' Fichier trop volumineux (max 5 MB)','error'); return; }
 const reader = new FileReader();
 reader.onload = e => {
 photoDataUrl = e.target.result;
 PF_REMOVE_PHOTO = false;
 document.getElementById('sidebarAvatar').innerHTML = `<img src="${photoDataUrl}" alt="">`;
 document.getElementById('photoPreview').innerHTML = `<img src="${photoDataUrl}" alt="">`;
 calcCompletion();
 updatePreview();
 };
 reader.readAsDataURL(file);
}

function updateBioCounter(){ document.getElementById('bioCounter').textContent = document.getElementById('inp-bio').value.length; }

// LIVE PREVIEW - mise à jour HTML en temps réel
function v(id){ return (document.getElementById(id)||{}).value||''; }
function el(id){ return document.getElementById(id); }

// Thème du template actuellement sélectionné (mémorisé pour réapplication en temps réel)
let currentTplTheme = null;

function updatePreview(){
 const fn=v('inp-firstname'),ln=v('inp-lastname'),title=v('inp-title');
 const slug=v('inp-slug')||'votreSlug';
 const fullname=(fn+' '+ln).trim()||'Votre nom complet';
 const bio=v('inp-bio')||'';
 const location=v('inp-location')||'';
 const email=v('inp-email')||'';
 const whatsapp=v('inp-whatsapp')||'';
 const phone=v('inp-phone')||'';
 const nbProj=v('inp-projects')||'';
 const nbClients=v('inp-clients')||'';
 const nbAnnees=v('inp-years')||'';
 const statCustom=v('inp-custom')||'';

 // URL bar
 const slugUrl=el('slugPreviewUrl'); if(slugUrl) slugUrl.textContent=SITE_BASE_URL+'/portfolio/'+slug;
 const slugBar=el('prev-slug-bar'); if(slugBar) slugBar.textContent=slug;
 calcCompletion();

 const tplId=el('selectedTemplateId')?.value||'';
 const noTpl=el('previewNoTpl');
 const liveCard=el('prevLiveCard');
 if(!liveCard) return;

 // Masquer/afficher la carte live
 if(!tplId||tplId==='0'){
 if(noTpl) noTpl.style.display='flex';
 liveCard.style.display='none';
 return;
 }
 if(noTpl) noTpl.style.display='none';
 liveCard.style.display='block';

 // Réappliquer le thème du template actif sur la preview card 
 // (indispensable : updatePreview() est appelée à chaque frappe,
 // il faut que les couleurs du template soient toujours en phase)
 if(currentTplTheme){
 _applyThemeToCard(liveCard, currentTplTheme);
 } else {
 // Fallback : lire le thème depuis le bouton .selected dans la grille
 const selBtn = document.querySelector('.template-item.selected');
 if(selBtn && selBtn.dataset.tpl){
 try{
 const d = JSON.parse(selBtn.dataset.tpl);
 currentTplTheme = d;
 _applyThemeToCard(liveCard, d);
 }catch(e){}
 }
 }

 // Avatar 
 const photoImg=document.querySelector('#photoPreview img');
 const photoSrc=photoDataUrl||(photoImg?photoImg.src:null);
 const prevAvatar=el('prevAvatar');
 if(prevAvatar){
 if(photoSrc){prevAvatar.innerHTML=`<img src="${photoSrc}" alt="">`;}
 else{const i1=fn?fn[0].toUpperCase():'';const i2=ln?ln[0].toUpperCase():'';prevAvatar.textContent=(i1+i2)||'U';}
 }

 // Nom & Titre 
 const prevName=el('prevName'); if(prevName) prevName.textContent=fullname;
 const prevTitleEl=el('prevTitleEl'); if(prevTitleEl) prevTitleEl.textContent=title||'Votre titre / poste';

 // Localisation 
 const prevLoc=el('prevLocation');
 if(prevLoc){if(location){prevLoc.textContent=' '+location;prevLoc.style.display='block';}else prevLoc.style.display='none';}

 // Tags compétences dans le hero (5 max) 
 const prevHeroSkills=el('prevHeroSkills');
 if(prevHeroSkills) prevHeroSkills.innerHTML=collectDynSection('competence').filter(x=>x.type!=='titre').slice(0,5).map(s=>`<span class="prev-tag">${s.nom}</span>`).join('');

 // Bio 
 const prevBioWrap=el('prevBioWrap'), prevBio=el('prevBio');
 if(prevBioWrap&&prevBio){
 if(bio){prevBio.textContent=bio.substring(0,220)+(bio.length>220?'…':'');prevBioWrap.style.display='block';}
 else prevBioWrap.style.display='none';
 }

 // Stats 
 const hasStats=nbProj||nbClients||nbAnnees||statCustom;
 const prevStats=el('prevStats'); if(prevStats) prevStats.style.display=hasStats?'flex':'none';
 if(el('prevStatProj')) el('prevStatProj').textContent=nbProj||'—';
 if(el('prevStatClients')) el('prevStatClients').textContent=nbClients||'—';
 if(el('prevStatAnnees')) el('prevStatAnnees').textContent=nbAnnees||'—';
 const scw=el('prevStatCustomWrap'),scl=el('prevStatCustomLbl');
 if(scw&&scl){if(statCustom){scl.textContent=statCustom.substring(0,18);scw.style.display='block';}else scw.style.display='none';}

 // Contact 
 const prevContactWrap=el('prevContactWrap'), prevContactRow=el('prevContactRow');
 if(prevContactWrap&&prevContactRow){
 const contacts=[];
 const icEmail=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>`;
 const icWa=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg>`;
 const icPh=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="11" height="11"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>`;
 if(email) contacts.push(`<span class="prev-contact-item">${icEmail}${email}</span>`);
 if(whatsapp) contacts.push(`<span class="prev-contact-item">${icWa}${whatsapp}</span>`);
 if(phone) contacts.push(`<span class="prev-contact-item">${icPh}${phone}</span>`);
 prevContactRow.innerHTML=contacts.join('');
 prevContactWrap.style.display=contacts.length?'block':'none';
 }

 // Compétences 
 const prevSkillsWrap=el('prevSkillsWrap'), prevSkillsPills=el('prevSkillsPills');
 const _compList = collectDynSection('competence').filter(x=>x.type!=='titre');
 if(prevSkillsWrap&&prevSkillsPills){
 if(_compList.length){prevSkillsPills.innerHTML=_compList.map(s=>`<span class="prev-skill-pill">${s.nom}</span>`).join('');prevSkillsWrap.style.display='block';}
 else prevSkillsWrap.style.display='none';
 }

 // Langues 
 const prevLangsWrap=el('prevLangsWrap'), prevLangsPills=el('prevLangsPills');
 const _langList = collectDynSection('langue').filter(x=>x.type!=='titre');
 if(prevLangsWrap&&prevLangsPills){
 if(_langList.length){prevLangsPills.innerHTML=_langList.map(s=>`<span class="prev-skill-pill" style="background:rgba(79,172,254,.1);color:#4facfe;border-color:rgba(79,172,254,.2)">${s.nom}</span>`).join('');prevLangsWrap.style.display='block';}
 else prevLangsWrap.style.display='none';
 }

 // Les sections dynamiques (why/formation/experience/projet/service) sont gérées par renderDynPreview()

 // Réappliquer les couleurs inline sur tous les éléments recréés 
 // (nécessaire car innerHTML recrée les nœuds DOM à chaque frappe)
 if(currentTplTheme){
 const lc = el('prevLiveCard');
 if(lc){
 lc.querySelectorAll('.prev-section-label').forEach(e=>{e.style.color=currentTplTheme.primary;});
 lc.querySelectorAll('.prev-stat-val').forEach(e=>{e.style.color=currentTplTheme.primary;});
 lc.querySelectorAll('.prev-stat-item').forEach(e=>{e.style.background=currentTplTheme.pillBg;});
 lc.querySelectorAll('.prev-skill-pill').forEach(e=>{
 e.style.background=currentTplTheme.pillBg;
 e.style.color=currentTplTheme.primary;
 e.style.borderColor=currentTplTheme.pillBg;
 });
 lc.querySelectorAll('.prev-contact-item').forEach(e=>{e.style.color=currentTplTheme.primary;});
 lc.querySelectorAll('.prev-contact-item svg').forEach(e=>{e.style.color=currentTplTheme.primary;});
 lc.querySelectorAll('.prev-dyn-item').forEach(e=>{e.style.background=currentTplTheme.pillBg;});
 lc.querySelectorAll('.prev-dyn-title').forEach(e=>{e.style.color=currentTplTheme.primary;});
 }
 }
}

// SECTIONS DYNAMIQUES
const dynCounters = {why:0,formation:0,experience:0,projet:0,service:0,formationPropo:0,temoignage:0,faq:0,competence:0,langue:0};
const sectMapping = {why:'whySect',formation:'formationSect',experience:'experienceSect',projet:'projetSect',service:'serviceSect',formationPropo:'formationPropoSect',temoignage:'temoignageSect',faq:'faqSect',competence:'competenceSect',langue:'langueSect'};
const prevMapping = {
 why:{container:'prev-why',label:'prevWhyLabel'},formation:{container:'prev-formation',label:'prevFormLabel'},
 experience:{container:'prev-experience',label:'prevExpLabel'},projet:{container:'prev-projets',label:'prevProjLabel'},
 service:{container:'prev-services',label:'prevSrvLabel'},
 formationPropo:{container:'prev-formations-propo',label:'prevFormPropoLabel'},
 temoignage:{container:'prev-temoignages',label:'prevTemoLabel'},
 faq:{container:'prev-faq',label:'prevFaqLabel'}
};

const dynConfig = {
 why:{label:'Point fort',fields:()=>`<div class="form-group"><label class="form-label">Titre du point fort <span class="req">*</span></label><input type="text" class="form-input" placeholder="Ex: Livraison rapide, Disponible 7j/7, Résultats garantis…" oninput="renderDynPreview('why')"></div><div class="form-group"><label class="form-label">Explication <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— facultatif, mais recommandé</span></label><textarea class="form-textarea" style="min-height:60px" placeholder="Décrivez en quelques mots ce que ça veut dire pour le client…" oninput="renderDynPreview('why')"></textarea></div>`,previewRender:(item)=>{const title=item.querySelector('input')?.value||'';const desc=item.querySelector('textarea')?.value||'';if(!title)return'';return`<div class="prev-dyn-item"><div class="prev-dyn-title"> ${title}</div>${desc?`<div class="prev-dyn-sub">${desc}</div>`:''}</div>`;}},
 formation:{label:'Formation',fields:(idx)=>`<div class="form-row"><div class="form-group"><label class="form-label">Filière <span class="req">*</span></label><input type="text" class="form-input" placeholder="Ex: Développement Web" oninput="renderDynPreview('formation')"></div><div class="form-group"><label class="form-label">École / Université</label><input type="text" class="form-input" placeholder="Ex: UNSTIM" oninput="renderDynPreview('formation')"></div></div><div class="form-row"><div class="form-group"><label class="form-label">Année académique</label><input type="text" class="form-input" placeholder="Ex: 2020–2023" oninput="renderDynPreview('formation')"></div><div class="form-group"><label class="form-label">Diplôme obtenu</label><input type="text" class="form-input" placeholder="Ex: Licence, BTS..." oninput="renderDynPreview('formation')"></div></div><div class="form-group"><label class="form-label">Image du diplôme</label><label class="media-upload-zone" for="diplome-img-${idx}" style="display:block"><div class="media-upload-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>Ajouter une image du diplôme</div><div class="media-preview-grid" id="diplome-preview-${idx}"></div><input type="file" id="diplome-img-${idx}" accept="image/*" style="display:none" onchange="handleSingleMediaUpload(this,'diplome-preview-${idx}','formation')"></label></div>`,previewRender:(item)=>{const inputs=item.querySelectorAll('input[type=text]');const filiere=inputs[0]?.value||'',ecole=inputs[1]?.value||'',annee=inputs[2]?.value||'',diplome=inputs[3]?.value||'';if(!filiere)return'';return`<div class="prev-dyn-item"><div class="prev-dyn-title">${filiere}</div><div class="prev-dyn-sub">${[ecole,annee,diplome].filter(Boolean).join(' · ')}</div></div>`;}},
 experience:{label:'Expérience',fields:(idx)=>`<div class="form-group"><label class="form-label">Lieu / Entreprise <span class="req">*</span></label><input type="text" class="form-input" placeholder="Ex: Agence XYZ" oninput="renderDynPreview('experience')"></div><div class="form-row"><div class="form-group"><label class="form-label">Date de début</label><input type="date" class="form-input date-debut" onchange="calcDuree(this);renderDynPreview('experience')"></div><div class="form-group"><label class="form-label">Date de fin</label><input type="date" class="form-input date-fin" onchange="calcDuree(this);renderDynPreview('experience')"></div></div><div class="form-row"><div class="form-group"><label class="form-label">Durée <span style="color:var(--text-3);font-size:.7rem">(auto)</span></label><input type="text" class="form-input duree-field" placeholder="Calculée auto" readonly style="background:#f4f3ff;color:var(--primary);font-weight:600"></div><div class="form-group"><label class="form-label">Attestation obtenue</label><select class="form-select attest-select" onchange="toggleAttestUpload(this,'exp-attest-${idx}');renderDynPreview('experience')"><option value="">— Sélectionner —</option><option value="Oui">Oui</option><option value="Non">Non</option><option value="En attente">En attente</option></select></div></div><div id="exp-attest-${idx}" style="display:none"><label class="form-label">Joindre l'attestation</label><label class="media-upload-zone" for="attest-file-${idx}" style="display:block"><div class="media-upload-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>Ajouter une image de l'attestation</div><div class="media-preview-grid" id="attest-preview-${idx}"></div><input type="file" id="attest-file-${idx}" accept="image/*" style="display:none" onchange="handleSingleMediaUpload(this,'attest-preview-${idx}','experience')"></label></div>`,previewRender:(item)=>{const lieu=item.querySelector('input[type=text]')?.value||'';const duree=item.querySelector('.duree-field')?.value||'';const attest=item.querySelector('.attest-select')?.value||'';if(!lieu)return'';return`<div class="prev-dyn-item"><div class="prev-dyn-title">${lieu}</div><div class="prev-dyn-sub">${[duree,attest?'Attestation: '+attest:''].filter(Boolean).join(' · ')}</div></div>`;}},
 projet:{label:'Réalisation',fields:(idx)=>`<div class="form-group"><label class="form-label">Intitulé de la réalisation <span class="req">*</span></label><input type="text" class="form-input" placeholder="Ex: Site e-commerce, Séance coaching, Vente record, Chantier livré..." oninput="renderDynPreview('projet')"></div><div class="form-group"><label class="form-label">Description / Résultats obtenus</label><textarea class="form-textarea" style="min-height:60px" placeholder="Ex: Détails, résultats, technologies utilisées, impact obtenu..." oninput="renderDynPreview('projet')"></textarea></div><div class="form-group"><label class="form-label"> Visuels / Photos de la réalisation <span class="req">*</span></label><label class="media-upload-zone" for="proj-photos-${idx}" style="display:block"><div class="media-upload-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg>Ajouter des photos</div><div class="media-upload-sub">JPG, PNG, WebP · ${USER_PLAN_PRIX>0?'Plusieurs fichiers acceptés':'Max 2 photos avec votre plan actuel'}</div><input type="file" id="proj-photos-${idx}" accept="image/*" multiple style="display:none" onchange="handleMediaUpload(this,'proj-photos-preview-${idx}','projet')"></label><div class="media-preview-grid" id="proj-photos-preview-${idx}"></div></div><div id="proj-video-player-${idx}"></div><div class="form-group" id="proj-video-link-wrap-${idx}"><label class="form-label">Lien vidéo <span style="">— YouTube, Facebook, Instagram, Google Drive ou Vimeo</span></label><input type="url" class="form-input proj-video-link" placeholder="https://youtube.com/..."></div><div class="form-group"><label class="form-label">Lien en ligne <span style="">— boutique, site, profil, fiche…</span></label><input type="url" class="form-input proj-lien-projet" placeholder="https://..."></div>`,previewRender:(item)=>{const title=item.querySelector('input[type=text]')?.value||'';const desc=item.querySelector('textarea')?.value||'';const grid=item.querySelector('[id^="proj-photos-preview-"]');const imgs=[...(grid?.querySelectorAll('.media-thumb img')||[])];const videoLink=item.querySelector('.proj-video-link')?.value||'';const vpWrap=item.querySelector('.video-player-wrap');const hasVideo=!!(videoLink||(vpWrap&&(vpWrap.dataset.videoPath||vpWrap.querySelector('video')?.src)));if(!title)return'';let mHtml='';if(imgs.length>0)mHtml=`<div class="prev-media-row">${imgs.slice(0,4).map(img=>`<img class="prev-media-thumb" src="${img.src}" alt="">`).join('')}</div>`;const vidBadge=hasVideo?`<span style="display:inline-flex;align-items:center;gap:3px;font-size:.62rem;font-weight:600;color:#173dff;background:#f5f3ff;border:1px solid #ddd6fe;border-radius:100px;padding:2px 8px;margin-left:6px;">▶ Vidéo</span>`:'';return`<div class="prev-dyn-item"><div class="prev-dyn-title">${title}${vidBadge}</div>${desc?`<div class="prev-dyn-sub">${desc.substring(0,70)}${desc.length>70?'...':''}</div>`:''}${mHtml}</div>`;}},
 service:{label:'Service',fields:()=>`<div class="form-group"><label class="form-label">Nom du service <span class="req">*</span></label><input type="text" class="form-input" placeholder="Ex: Coaching individuel, Vente en ligne, Audit SEO, Développement web, Prestation traiteur…" oninput="renderDynPreview('service')"></div><div class="form-group"><label class="form-label">Description <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— ce que le client reçoit concrètement</span></label><textarea class="form-textarea" style="min-height:60px" placeholder="Décrivez la prestation, le programme, le produit ou la mission, et à qui elle s'adresse…" oninput="renderDynPreview('service')"></textarea></div>`,previewRender:(item)=>{const title=item.querySelector('input')?.value||'';const desc=item.querySelector('textarea')?.value||'';if(!title)return'';return`<div class="prev-dyn-item"><div class="prev-dyn-title">${title}</div>${desc?`<div class="prev-dyn-sub">${desc.substring(0,70)}${desc.length>70?'...':''}</div>`:''}</div>`;}},
 formationPropo:{label:'Offre / Formation',fields:(idx)=>`<div class="form-group"><label class="form-label">Titre de l'offre ou formation <span class="req">*</span></label><input type="text" class="form-input" placeholder="Ex: Robe sur mesure, Formation couture, Comptabilité PME…" oninput="renderDynPreview('formationPropo')"></div><div class="form-group"><label class="form-label">Photo ou affiche <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— JPG ou PNG recommandé</span></label><label class="media-upload-zone" for="fp-img-${idx}" style="display:block"><div class="media-upload-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg>Choisir une image</div><div class="media-upload-sub">Cliquez ici pour sélectionner une photo depuis votre appareil</div><input type="file" id="fp-img-${idx}" accept="image/*" style="display:none" onchange="handleSingleMediaUpload(this,'fp-img-preview-${idx}','formationPropo')"></label><div class="media-preview-grid" id="fp-img-preview-${idx}"></div></div><div class="form-group"><label class="form-label">Description <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— détails, contenu, dimensions, avantages…</span></label><textarea class="form-textarea" style="min-height:70px" placeholder="Décrivez votre offre : ce que le client reçoit, les bénéfices, les détails importants…" oninput="renderDynPreview('formationPropo')"></textarea></div><div class="form-row"><div class="form-group"><label class="form-label">Prix <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— laissez vide si sur devis</span></label><input type="text" class="form-input" placeholder="Ex: 15 000 FCFA, À partir de 5 000…" oninput="renderDynPreview('formationPropo')"></div><div class="form-group"><label class="form-label">Lien pour commander / s'inscrire <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— facultatif</span></label><input type="url" class="form-input" placeholder="https://wa.me/votre-numero ou lien formulaire"></div></div>`,previewRender:(item)=>{const inputs=item.querySelectorAll('input[type=text]');const title=inputs[0]?.value||'';const prix=inputs[1]?.value||'';const grid=item.querySelector('[id^="fp-img-preview-"]');const img=grid?.querySelector('.media-thumb img');if(!title)return'';return`<div class="prev-dyn-item">${img?`<img class="prev-media-thumb" src="${img.src}" alt="" style="width:60px;height:40px;object-fit:cover;border-radius:4px;margin-bottom:6px;">`:''}<div class="prev-dyn-title">${title}</div>${prix?`<div class="prev-dyn-sub">${prix}</div>`:''}</div>`;} },
 temoignage:{label:'Témoignage',fields:(idx)=>`
  <div class="form-group"><label class="form-label">Nom du client <span class="req">*</span></label><input type="text" class="form-input temo-nom" placeholder="Ex: Jean Dupont" oninput="renderDynPreview('temoignage')"></div>
  <div class="form-group"><label class="form-label">Note <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— 1 à 5</span></label>
    <select class="form-select temo-note" onchange="renderDynPreview('temoignage')">
      <option value="">Choisir une note</option>
      <option value="5">5 étoiles sur 5</option>
      <option value="4">4 étoiles sur 5</option>
      <option value="3">3 étoiles sur 5</option>
      <option value="2">2 étoiles sur 5</option>
      <option value="1">1 étoile sur 5</option>
    </select>
  </div>
  <div class="form-group"><label class="form-label">Témoignage <span class="req">*</span></label><textarea class="form-textarea temo-texte" style="min-height:80px" placeholder="Ce que le client a dit de votre travail…" oninput="renderDynPreview('temoignage')"></textarea></div>
  <div class="form-group"><label class="form-label">Photo du client <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— optionnel</span></label>
    <label class="media-upload-zone" for="temo-photo-${idx}" style="display:block">
      <div class="media-upload-label"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15"><path d="M23 19a2 2 0 01-2 2H3a2 2 0 01-2-2V8a2 2 0 012-2h4l2-3h6l2 3h4a2 2 0 012 2z"/><circle cx="12" cy="13" r="4"/></svg>Photo du client</div>
      <div class="media-upload-sub">JPG, PNG · recommandé carré</div>
      <input type="file" id="temo-photo-${idx}" accept="image/*" style="display:none" onchange="handleSingleMediaUpload(this,'temo-photo-preview-${idx}','temoignage')">
    </label>
    <div class="media-preview-grid" id="temo-photo-preview-${idx}"></div>
  </div>
  <div class="form-group"><label class="form-label">Vidéo du témoignage <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— lien YouTube, Vimeo, Facebook, Instagram ou Google Drive</span></label>
    <input type="url" class="form-input temo-video-link" placeholder="https://youtube.com/..." oninput="renderDynPreview('temoignage')">
  </div>
  <div id="temo-video-player-${idx}"></div>
 `,previewRender:(item)=>{
  const nom=item.querySelector('.temo-nom')?.value||'';
  const poste=item.querySelector('.temo-poste')?.value||'';
  const note=parseInt(item.querySelector('.temo-note')?.value||'0');
  const texte=item.querySelector('.temo-texte')?.value||'';
  const photoGrid=item.querySelector('[id^="temo-photo-preview-"]');
  const photoImg=photoGrid?.querySelector('.media-thumb img');
  const stars=note>0?'★'.repeat(note)+'☆'.repeat(5-note):'';
  if(!nom&&!texte)return'';
  return`<div class="prev-dyn-item" style="display:flex;gap:10px;align-items:flex-start;">
   ${photoImg?`<img src="${photoImg.src}" style="width:36px;height:36px;border-radius:50%;object-fit:cover;flex-shrink:0;" alt="">` :'<div style="width:36px;height:36px;border-radius:50%;background:var(--tpl-pill-bg,#f0efff);flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:.8rem;font-weight:600;color:var(--tpl-primary,#173dff);">${nom?nom[0].toUpperCase():\'C\'}</div>'}
   <div style="flex:1;min-width:0;">
     ${stars?`<div style="font-size:.72rem;color:#f59e0b;margin-bottom:2px;">${stars}</div>`:''}
     ${texte?`<div class="prev-dyn-sub" style="font-style:italic;">"${texte.substring(0,80)}${texte.length>80?'…':''}"</div>`:''}
     <div class="prev-dyn-title" style="font-size:.72rem;margin-top:4px;">${nom}${poste?` · <span style="font-weight:400;opacity:.7;">${poste}</span>`:''}</div>
   </div>
  </div>`;
 }},
 faq:{label:'Question',fields:()=>`
  <div class="form-group"><label class="form-label">Question <span class="req">*</span></label><input type="text" class="form-input faq-question" placeholder="Ex: Quels sont vos délais de livraison ?" oninput="renderDynPreview('faq')"></div>
  <div class="form-group"><label class="form-label">Réponse <span class="req">*</span></label><textarea class="form-textarea faq-reponse" style="min-height:80px" placeholder="Donnez une réponse claire et complète…" oninput="renderDynPreview('faq')"></textarea></div>
 `,previewRender:(item)=>{
  const q=item.querySelector('.faq-question')?.value||'';
  const r=item.querySelector('.faq-reponse')?.value||'';
  if(!q)return'';
  return`<div class="prev-dyn-item"><div class="prev-dyn-title">❓ ${q}</div>${r?`<div class="prev-dyn-sub">${r.substring(0,80)}${r.length>80?'…':''}</div>`:''}</div>`;
 }},
 competence:{label:'Compétence',fields:(idx)=>`<div class="form-group"><label class="form-label">Compétence <span class="req">*</span></label><input type="text" class="form-input comp-nom" placeholder="Ex: Photoshop, Négociation, Plomberie, Excel…" oninput="renderCompLangPreview()"></div>`,
  previewRender:(item)=>{const nom=item.querySelector('.comp-nom')?.value||'';if(!nom)return'';return`<div class="prev-dyn-item"><div class="prev-dyn-title">${nom}</div></div>`;}},
 langue:{label:'Langue',fields:(idx)=>`<div class="form-group"><label class="form-label">Langue <span class="req">*</span></label><input type="text" class="form-input lang-nom" placeholder="Français, Anglais, Fon…" oninput="renderCompLangPreview()"></div>`,
  previewRender:(item)=>{const nom=item.querySelector('.lang-nom')?.value||'';if(!nom)return'';return`<div class="prev-dyn-item"><div class="prev-dyn-title">${nom}</div></div>`;}}
};

function addDynItem(type, prefill=null){
 dynCounters[type]++;
 const idx = dynCounters[type];
 const sect = document.getElementById(sectMapping[type]);
 const conf = dynConfig[type];
 const div = document.createElement('div');
 div.className = 'dyn-item';
 div.id = `dyn-${type}-${idx}`;
 div.setAttribute('draggable','true');
 div.innerHTML = `<div class="dyn-item-header"><button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="movePfDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="movePfDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button><div class="dyn-item-title"><span class="dyn-item-num">${idx}</span>${conf.label} ${idx}</div><div class="dyn-item-actions"><button class="btn-dyn-remove" onclick="removeDynItem('${type}',${idx})" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg></button></div></div>${conf.fields(idx)}`;
 sect.appendChild(div);
 if(prefill) prefillItem(div, type, idx, prefill);
 renderDynPreview(type);
 updateSortHint(type);
}

function updateSortHint(type) {
 const sectId = sectMapping[type];
 const sect = document.getElementById(sectId);
 const hint = document.getElementById(sectId + '-hint');
 if (!hint || !sect) return;
 const count = sect.querySelectorAll('.dyn-item').length;
 hint.style.display = count >= 2 ? 'block' : 'none';
}

function prefillItem(div, type, idx, data){
 if(!data) return;
 if(type==='why'){const inputs=div.querySelectorAll('input,textarea');if(inputs[0])inputs[0].value=data.titre||'';if(inputs[1])inputs[1].value=data.description||'';}
 else if(type==='formation'){const txts=div.querySelectorAll('input[type=text]');if(txts[0])txts[0].value=data.filiere||'';if(txts[1])txts[1].value=data.ecole||'';if(txts[2])txts[2].value=data.annee||'';if(txts[3])txts[3].value=data.diplome||'';if(data.diplome_image)addSavedMediaThumb(`diplome-preview-${idx}`,data.diplome_image,'formation','DOC');}
 else if(type==='experience'){const lieu=div.querySelector('input[type=text]');if(lieu)lieu.value=data.lieu||'';const dates=div.querySelectorAll('input[type=date]');if(dates[0])dates[0].value=data.date_debut||'';if(dates[1])dates[1].value=data.date_fin||'';const dureeField=div.querySelector('.duree-field');if(dureeField)dureeField.value=data.duree||'';const attestSel=div.querySelector('.attest-select');if(attestSel){attestSel.value=data.attestation||'';toggleAttestUpload(attestSel,`exp-attest-${idx}`);}if(data.attestation_image)addSavedMediaThumb(`attest-preview-${idx}`,data.attestation_image,'experience','DOC');}
 else if(type==='projet'){const titleInput=div.querySelector('input[type=text]');if(titleInput)titleInput.value=data.titre||'';const desc=div.querySelector('textarea');if(desc)desc.value=data.description||'';const videoLink=div.querySelector('.proj-video-link');if(videoLink)videoLink.value=data.lien_video||'';const lienProjet=div.querySelector('.proj-lien-projet');if(lienProjet)lienProjet.value=data.lien_projet||'';(data.photos||[]).forEach(path=>{if(path)addSavedMediaThumb(`proj-photos-preview-${idx}`,path,'projet','IMG');});
 // Restaurer la vidéo uploadée (video_path)
 if(data.video_path){
  const vpContainerId=`proj-video-player-${idx}`;
  const linkWrapId=`proj-video-link-wrap-${idx}`;
  const container=div.querySelector(`#${vpContainerId}`);
  if(container){
   const vpId='vp-saved-'+idx+'-'+Date.now();
   const videoUrl='/'+data.video_path;
   container.innerHTML=`<div class="video-player-wrap paused" id="${vpId}" data-video-path="${data.video_path}"><video src="${videoUrl}" preload="metadata" playsinline></video><div class="vp-play-overlay"><div class="vp-play-big"><svg viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg></div></div><div class="vp-controls"><div class="vp-progress" id="${vpId}-prog" onclick="vpSeek(event,'${vpId}')"><div class="vp-progress-fill" id="${vpId}-fill"></div></div><div class="vp-bottom"><button class="vp-btn" onclick="vpToggle('${vpId}')" type="button"><svg viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg></button><span class="vp-time" id="${vpId}-time">0:00 / 0:00</span></div></div><button class="vp-remove" onclick="vpRemove('${vpId}','${linkWrapId}')" type="button" title="Retirer la vidéo" aria-label="Retirer la vidéo"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>`;
   const wrap=div.querySelector(`#${vpId}`);
   const video=wrap?.querySelector('video');
   if(video){video.addEventListener('timeupdate',()=>vpUpdateProgress(vpId,video));video.addEventListener('click',()=>vpToggle(vpId));}
  }
 }}
 else if(type==='service'){const inputs=div.querySelectorAll('input,textarea');if(inputs[0])inputs[0].value=data.titre||'';if(inputs[1])inputs[1].value=data.description||'';}
 else if(type==='formationPropo'){const txts=div.querySelectorAll('input[type=text]');if(txts[0])txts[0].value=data.titre||'';const desc=div.querySelector('textarea');if(desc)desc.value=data.description||'';if(txts[1])txts[1].value=data.prix||'';const urlInput=div.querySelector('input[type=url]');if(urlInput)urlInput.value=data.lien||data.lien_inscription||'';if(data.image_path||data.image_data)addSavedMediaThumb(`fp-img-preview-${idx}`,data.image_path||data.image_data,'formationPropo','IMG');}
 else if(type==='temoignage'){
  const nomEl=div.querySelector('.temo-nom'); if(nomEl) nomEl.value=data.nom||'';
  const posteEl=div.querySelector('.temo-poste'); if(posteEl) posteEl.value=data.poste||'';
  const noteEl=div.querySelector('.temo-note'); if(noteEl) noteEl.value=data.note||'';
  const texteEl=div.querySelector('.temo-texte'); if(texteEl) texteEl.value=data.texte||'';
  const videoLinkEl=div.querySelector('.temo-video-link'); if(videoLinkEl) videoLinkEl.value=data.lien_video||'';
  if(data.photo||data.photo_path) addSavedMediaThumb(`temo-photo-preview-${idx}`,data.photo||data.photo_path,'temoignage','IMG');
 }
 else if(type==='faq'){
  const qEl=div.querySelector('.faq-question'); if(qEl) qEl.value=data.question||'';
  const rEl=div.querySelector('.faq-reponse'); if(rEl) rEl.value=data.reponse||'';
 }
 else if(type==='competence'){
  const nomEl=div.querySelector('.comp-nom'); if(nomEl) nomEl.value=data.nom||'';
 }
 else if(type==='langue'){
  const nomEl=div.querySelector('.lang-nom'); if(nomEl) nomEl.value=data.nom||'';
 }
}

function addSavedMediaThumb(gridId, savedPath, dynType, typeLabel){
 const grid=document.getElementById(gridId); if(!grid||!savedPath) return;
 const uid='saved-'+Date.now()+'-'+Math.random().toString(36).substr(2,5);
 const thumb=document.createElement('div'); thumb.className='media-thumb'; thumb.id=uid;
 const imgSrc=MEDIA_BASE+String(savedPath).replace(/^\/+/,'');   // un chemin enregistré avec « / » initial ne doit pas devenir « //uploads/… »
 thumb.innerHTML=`<img src="${imgSrc}" data-path="${savedPath}" alt=""><button class="media-thumb-remove" onclick="removeMedia('${uid}','${dynType}')" type="button" title="Retirer l’image" aria-label="Retirer l’image"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button><span class="media-type-badge">${typeLabel}</span>`;
 grid.appendChild(thumb);
}

// Nom de l'élément à retirer (premier champ texte rempli : « Photoshop », « Développeur web »…) : la confirmation dit CE qu'on supprime.
function dynItemName(el){
 const f=el.querySelectorAll('input[type="text"], input:not([type]), textarea');
 for(let i=0;i<f.length;i++){const v=(f[i].value||'').replace(/\s+/g,' ').trim();if(v)return v.length>48?v.slice(0,47)+'…':v;}
 return '';
}
// Confirmation avant toute suppression d'un élément (on ne supprime jamais d'un seul toucher). Texte posé en textContent par customConfirm : jamais du HTML.
function confirmItemRemoval(el){
 const name=dynItemName(el);
 return customConfirm('Cet élément sera retiré de votre portfolio.',{title:name?'Supprimer « '+name+' » ?':'Supprimer cet élément ?',okText:'Supprimer'});
}
async function removeDynItem(type,idx){
 const el=document.getElementById(`dyn-${type}-${idx}`);
 if(!el)return;
 if(!(await confirmItemRemoval(el))||!el.isConnected)return;
 el.style.opacity='0';el.style.transform='translateX(-10px)';el.style.transition='.25s';setTimeout(()=>{el.remove();renderDynPreview(type);updateSortHint(type);},250);
}

// 
// DRAG & DROP REORDER ENGINE — tous les blocs dyn
// 
// ── Drag & Drop robuste avec effet fantôme flottant ──
let _dragSrc = null;
let _dragType = null;
let _dropPlaceholder = null;
let _dragGhost = null; // fantôme flottant desktop

function _getOrCreatePlaceholder() {
 if (!_dropPlaceholder) {
  _dropPlaceholder = document.createElement('div');
  _dropPlaceholder.className = 'dyn-drop-placeholder';
  _dropPlaceholder.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="18" height="18" style="opacity:.8"><polyline points="5 9 2 12 5 15"/><polyline points="19 9 22 12 19 15"/><line x1="2" y1="12" x2="22" y2="12"/></svg><span>Déposer ici</span>';
 }
 return _dropPlaceholder;
}

function _removePlaceholder() {
 if (_dropPlaceholder && _dropPlaceholder.parentNode) {
  _dropPlaceholder.parentNode.removeChild(_dropPlaceholder);
 }
 _dropPlaceholder = null;
}

function _removeGhost() {
 if (_dragGhost) { _dragGhost.remove(); _dragGhost = null; }
}

function _createGhost(item) {
 _removeGhost();
 const rect = item.getBoundingClientRect();
 const ghost = item.cloneNode(true);
 ghost.id = 'dyn-drag-ghost';
 ghost.style.cssText = [
  'position:fixed', 'z-index:99999', 'pointer-events:none',
  `width:${rect.width}px`,
  'opacity:.92', 'transform:scale(1.03) rotate(.6deg)',
  'box-shadow:0 32px 80px rgba(23,61,255,.45),0 8px 24px rgba(0,0,0,.15)',
  'border-radius:16px', 'transition:none',
  'left:-9999px', 'top:-9999px',
  'background:#fff',
  'border:2px solid rgba(23,61,255,.6)',
  'filter:brightness(1.02)'
 ].join(';');
 // Ajouter un badge "déplacement" sur le ghost
 const badge = document.createElement('div');
 badge.style.cssText = 'position:absolute;top:10px;right:10px;background:var(--primary,#173dff);color:#fff;font-size:.65rem;font-weight:600;padding:3px 9px;border-radius:100px;letter-spacing:.05em;z-index:1;pointer-events:none';
 badge.textContent = '↕ Déplacer';
 ghost.appendChild(badge);
 document.body.appendChild(ghost);
 _dragGhost = ghost;
 return ghost;
}

function _moveGhost(clientX, clientY, offsetX, offsetY) {
 if (!_dragGhost) return;
 _dragGhost.style.left = (clientX - offsetX) + 'px';
 _dragGhost.style.top  = (clientY - offsetY) + 'px';
}

// Trouver le .dyn-item ancêtre DIRECT du conteneur sect
// (remonte même si e.target est profondément imbriqué)
function _findDirectDynItem(el, sect) {
 let cur = el;
 while (cur && cur !== sect && cur !== document.body) {
  if (cur.classList && cur.classList.contains('dyn-item') && cur.parentElement === sect) return cur;
  cur = cur.parentElement;
 }
 return null;
}

// Activer le drag depuis la poignée
function initDragFromHandle(e, handle) {
 const item = handle.closest('.dyn-item');
 if (!item) return;
 item.setAttribute('draggable', 'true');
}

// Attacher les événements drag sur chaque conteneur de section dyn
function initDragSection(type) {
 const sectId = sectMapping[type];
 const sect = document.getElementById(sectId);
 if (!sect) return;

 let _ghostOffX = 0, _ghostOffY = 0;
 let _lastDragY  = 0; // position Y précédente pour détecter la direction
 let _dirY       = 0; // direction : <0 = monte, >0 = descend

 sect.addEventListener('dragstart', (e) => {
  const item = e.target.closest('.dyn-item');
  if (!item || !item.getAttribute('draggable')) return;
  _dragSrc = item;
  _dragType = type;
  _lastDragY = e.clientY;
  _dirY = 0;
  e.dataTransfer.effectAllowed = 'move';
  e.dataTransfer.setData('text/plain', item.id || '');
  const rect = item.getBoundingClientRect();
  _ghostOffX = e.clientX - rect.left;
  _ghostOffY = e.clientY - rect.top;
  const blankImg = new Image();
  blankImg.src = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
  e.dataTransfer.setDragImage(blankImg, 0, 0);
  setTimeout(() => {
   item.classList.add('dyn-dragging');
   item.querySelectorAll('input,textarea,select,button,label,video,iframe').forEach(el => {
    el.dataset._peOld = el.style.pointerEvents;
    el.style.pointerEvents = 'none';
   });
   _createGhost(item);
   _moveGhost(e.clientX, e.clientY, _ghostOffX, _ghostOffY);
  }, 0);
 });

 document.addEventListener('dragover', (e) => {
  if (_dragGhost && _dragSrc) {
   _dirY = e.clientY - _lastDragY;
   _lastDragY = e.clientY;
   _moveGhost(e.clientX, e.clientY, _ghostOffX, _ghostOffY);
  }
 });

 sect.addEventListener('dragend', () => {
  if (_dragSrc) {
   _dragSrc.classList.remove('dyn-dragging');
   _dragSrc.removeAttribute('draggable');
   _dragSrc.querySelectorAll('input,textarea,select,button,label,video,iframe').forEach(el => {
    el.style.pointerEvents = el.dataset._peOld || '';
    delete el.dataset._peOld;
   });
  }
  _removeGhost();
  _removePlaceholder();
  sect.querySelectorAll('.dyn-item').forEach(i =>
   i.classList.remove('dyn-drag-over', 'dyn-drag-over-above', 'dyn-drag-over-below'));
  _dragSrc = null;
  renumberDynItems(type);
  renderDynPreview(type);
 });

 sect.addEventListener('dragover', (e) => {
  e.preventDefault();
  e.dataTransfer.dropEffect = 'move';
  if (!_dragSrc) return;

  // Tracker la direction
  _dirY = e.clientY - _lastDragY;
  _lastDragY = e.clientY;

  const target = e.target !== sect
    ? (e.target.closest ? e.target.closest('.dyn-item') : _findDirectDynItem(e.target, sect))
    : null;
  if (!target || target === _dragSrc || target === _dropPlaceholder || target.parentElement !== sect) return;

  sect.querySelectorAll('.dyn-item').forEach(i =>
   i.classList.remove('dyn-drag-over-above', 'dyn-drag-over-below'));

  const ph = _getOrCreatePlaceholder();

  // Direction du curseur : monte -> avant, descend -> après
  // Si direction nulle, fallback position curseur vs milieu cible
  let before;
  if (_dirY < 0)      before = true;
  else if (_dirY > 0) before = false;
  else                before = e.clientY < target.getBoundingClientRect().top + target.getBoundingClientRect().height * 0.5;

  if (before) {
   target.classList.add('dyn-drag-over-above');
   if (target.previousElementSibling !== ph) sect.insertBefore(ph, target);
  } else {
   target.classList.add('dyn-drag-over-below');
   const next = target.nextElementSibling;
   if (next !== ph) { next ? sect.insertBefore(ph, next) : sect.appendChild(ph); }
  }
 });

 sect.addEventListener('dragleave', (e) => {
  if (!sect.contains(e.relatedTarget)) {
   _removePlaceholder();
   sect.querySelectorAll('.dyn-item').forEach(i =>
    i.classList.remove('dyn-drag-over-above', 'dyn-drag-over-below'));
  }
 });

 sect.addEventListener('drop', (e) => {
  e.preventDefault();
  if (!_dragSrc) return;
  const ph = _dropPlaceholder;
  if (ph && ph.parentNode === sect) {
   sect.insertBefore(_dragSrc, ph);
  } else {
   const target = _findDirectDynItem(e.target, sect);
   if (target && target !== _dragSrc) {
    const before = _dirY <= 0;
    if (before) sect.insertBefore(_dragSrc, target);
    else { const next = target.nextElementSibling; next ? sect.insertBefore(_dragSrc, next) : sect.appendChild(_dragSrc); }
   }
  }
  _removePlaceholder();
  _removeGhost();
  sect.querySelectorAll('.dyn-item').forEach(i =>
   i.classList.remove('dyn-drag-over', 'dyn-drag-over-above', 'dyn-drag-over-below', 'dyn-dragging'));
  if (_dragSrc) {
   _dragSrc.removeAttribute('draggable');
   _dragSrc.querySelectorAll('input,textarea,select,button,label,video,iframe').forEach(el => {
    el.style.pointerEvents = el.dataset._peOld || '';
    delete el.dataset._peOld;
   });
  }
  renumberDynItems(type);
  renderDynPreview(type);
 });

 enableTouchDrag(sect, type);
}

// Renuméroter les items après réordonnancement
function renumberDynItems(type) {
 const sectId = sectMapping[type];
 const sect = document.getElementById(sectId);
 if (!sect) return;
 const items = sect.querySelectorAll('.dyn-item');
 const conf = dynConfig[type];
 let n = 1;
 items.forEach(item => {
 if (item.dataset && item.dataset.sep === '1') return; // un titre de groupe n'est pas numéroté
 const numBadge = item.querySelector('.dyn-item-num');
 const titleEl = item.querySelector('.dyn-item-title');
 if (numBadge) numBadge.textContent = n;
 if (titleEl) {
 // Met à jour le texte du titre sans toucher au badge
 const childNodes = [...titleEl.childNodes];
 childNodes.forEach(node => {
 if (node.nodeType === Node.TEXT_NODE) node.remove();
 });
 titleEl.appendChild(document.createTextNode(' ' + conf.label + ' ' + n));
 }
 n++;
 });
}

// Déplacer une section (Formation, Expérience, etc.) vers le haut ou le bas via les flèches
window.movePfDynItem = function movePfDynItem(btn, dir) {
 const item = btn.closest('.dyn-item');
 if (!item) return;
 const sect = item.parentElement;
 if (!sect) return;
 if (dir === 'up') {
 const prev = item.previousElementSibling;
 if (prev) sect.insertBefore(item, prev);
 } else {
 const next = item.nextElementSibling;
 if (next) sect.insertBefore(next, item);
 }
 const sectId = sect.id;
 const type = Object.keys(sectMapping).find(k => sectMapping[k] === sectId);
 if (type) {
 renumberDynItems(type);
 updateSortHint(type);
 if (typeof renderDynPreview === 'function') { try { renderDynPreview(type); } catch(e) {} }
 }
}

// Support drag tactile (mobile) — swap dès le moindre chevauchement
function enableTouchDrag(sect, type) {
 let dragItem = null;
 let clone    = null;
 let offX = 0, offY = 0;
 let lpt      = null;
 let active   = false;
 let prevDirY = 0; // direction verticale du mouvement (positif=bas, negatif=haut)
 let prevTouchY = 0;

 function startDrag(item, cx, cy) {
   if (active) return;
   active   = true;
   dragItem = item;
   if (navigator.vibrate) navigator.vibrate(40);
   item.classList.add('dyn-dragging');
   const r = item.getBoundingClientRect();
   clone = item.cloneNode(true);
   clone.style.cssText = [
     'position:fixed','z-index:9999','pointer-events:none',
     'width:'+r.width+'px','opacity:.88',
     'transform:scale(1.03) rotate(.4deg)',
     'box-shadow:0 1px 2px rgba(16,24,40,.08)'].join(';');
   document.body.appendChild(clone);
 }

 /* Trouver la cible dès qu'il y a un chevauchement, même 1px */
 function findTarget() {
   if (!clone) return null;
   const cr = clone.getBoundingClientRect();
   let best = null, bestArea = 0;
   sect.querySelectorAll('.dyn-item').forEach(it => {
     if (it === dragItem) return;
     const ir = it.getBoundingClientRect();
     const w = Math.max(0, Math.min(cr.right, ir.right) - Math.max(cr.left, ir.left));
     const h = Math.max(0, Math.min(cr.bottom, ir.bottom) - Math.max(cr.top, ir.top));
     const area = w * h;
     if (area > bestArea) { bestArea = area; best = it; }
   });
   return bestArea > 0 ? best : null;
 }

 function applyFeedback() {
   sect.querySelectorAll('.dyn-item').forEach(i =>
     i.classList.remove('dyn-drag-over-above','dyn-drag-over-below'));

   const target = findTarget();
   if (!target) { _removePlaceholder(); return; }

   const cr = clone.getBoundingClientRect();
   const tr = target.getBoundingClientRect();

   /*
    * Décision avant/après basée sur la DIRECTION du mouvement :
    * - on monte (prevDirY < 0) -> on veut passer AVANT la cible
    * - on descend (prevDirY > 0) -> on veut passer APRES la cible
    * Si direction nulle, fallback sur position du bord du clone vs cible.
    */
   let before;
   if (prevDirY < 0) {
     before = true;  // on monte -> insérer avant
   } else if (prevDirY > 0) {
     before = false; // on descend -> insérer après
   } else {
     // fallback : bord entrant du clone vs centre de la cible
     before = cr.top < tr.top + tr.height * 0.5;
   }

   const ph = _getOrCreatePlaceholder();
   if (before) {
     target.classList.add('dyn-drag-over-above');
     if (target.previousElementSibling !== ph) sect.insertBefore(ph, target);
   } else {
     target.classList.add('dyn-drag-over-below');
     const nxt = target.nextElementSibling;
     if (nxt !== ph) { nxt ? sect.insertBefore(ph, nxt) : sect.appendChild(ph); }
   }
 }

 function cleanup() {
   if (clone)    { clone.remove(); clone = null; }
   if (dragItem) dragItem.classList.remove('dyn-dragging');
   _removePlaceholder();
   sect.querySelectorAll('.dyn-item').forEach(i =>
     i.classList.remove('dyn-drag-over-above','dyn-drag-over-below'));
   active = false; dragItem = null; prevDirY = 0;
 }

 sect.addEventListener('touchstart', e => {
   const handle = e.target.closest('.dyn-drag-handle');
   const item   = handle ? handle.closest('.dyn-item') : e.target.closest('.dyn-item');
   if (!item) return;
   const t = e.touches[0];
   const r = item.getBoundingClientRect();
   offX = t.clientX - r.left;
   offY = t.clientY - r.top;
   prevTouchY = t.clientY;
   prevDirY   = 0;
   if (handle) { startDrag(item, t.clientX, t.clientY); e.preventDefault(); }
   else { lpt = setTimeout(() => { lpt = null; startDrag(item, t.clientX, t.clientY); }, 380); }
 }, {passive: false});

 sect.addEventListener('touchmove', e => {
   if (lpt) { clearTimeout(lpt); lpt = null; }
   if (!active || !clone) return;
   e.preventDefault();
   const t = e.touches[0];
   // Calculer la direction verticale du mouvement
   prevDirY   = t.clientY - prevTouchY;
   prevTouchY = t.clientY;
   clone.style.left = (t.clientX - offX) + 'px';
   clone.style.top  = (t.clientY - offY) + 'px';
   applyFeedback();
 }, {passive: false});

 sect.addEventListener('touchend', e => {
   if (lpt) { clearTimeout(lpt); lpt = null; }
   if (!active) return;
   const ph = _dropPlaceholder;
   if (ph && ph.parentNode === sect) {
     sect.insertBefore(dragItem, ph);
   } else {
     const target = findTarget();
     if (target && target !== dragItem) {
       const before = prevDirY <= 0;
       if (before) sect.insertBefore(dragItem, target);
       else { const n = target.nextElementSibling; n ? sect.insertBefore(dragItem, n) : sect.appendChild(dragItem); }
     }
   }
   cleanup();
   renumberDynItems(type);
   renderDynPreview(type);
 }, {passive: true});

 sect.addEventListener('touchcancel', () => {
   if (lpt) { clearTimeout(lpt); lpt = null; }
   cleanup();
 }, {passive: true});
}

// Initialiser le drag sur toutes les sections au chargement
document.addEventListener('DOMContentLoaded', () => {
 Object.keys(sectMapping).forEach(type => {
 initDragSection(type);
 updateSortHint(type);
 });
});


function renderDynPreview(type){
 const mapping=prevMapping[type]; if(!mapping) return;
 const sect=document.getElementById(sectMapping[type]);
 const items=sect.querySelectorAll('.dyn-item');
 let html='';
 items.forEach(item=>{ if(item.dataset && item.dataset.sep==='1') return; html+=dynConfig[type].previewRender(item); });
 const cont=document.getElementById(mapping.container);
 if(cont) cont.innerHTML=html;
 const lbl=document.getElementById(mapping.label);
 if(lbl) lbl.style.display=html?'flex':'none';
 // S'assurer que la carte live est visible si un template est sélectionné
 const tplId=el('selectedTemplateId')?.value||'';
 if(tplId&&tplId!=='0'){
 const liveCard=el('prevLiveCard');
 if(liveCard) liveCard.style.display='block';
 const noTpl=el('previewNoTpl');
 if(noTpl) noTpl.style.display='none';
 }
 // Réappliquer couleurs du thème sur les nouveaux éléments créés par innerHTML
 if(currentTplTheme){
 const liveCard=el('prevLiveCard');
 if(liveCard){
 liveCard.querySelectorAll('.prev-dyn-item').forEach(e=>{e.style.background=currentTplTheme.pillBg;});
 liveCard.querySelectorAll('.prev-dyn-title').forEach(e=>{e.style.color=currentTplTheme.primary;});
 liveCard.querySelectorAll('.prev-section-label').forEach(e=>{e.style.color=currentTplTheme.primary;});
 }
 }
}

// UPLOAD MÉDIAS
// ── Pre-upload helper — évite les gros payloads base64 ──
function uploadMediaFile(file, type, prefix, onProgress){
 const slug = document.getElementById('inp-slug')?.value || '';
 return new Promise((resolve)=>{
  const xhr = new XMLHttpRequest();
  xhr.open('POST', BASE_PATH+'/api/utilisateur/portfolio/upload-media', true);
  if (xhr.upload && typeof onProgress === 'function') {
   xhr.upload.onprogress = function(e){
    if (e.lengthComputable) onProgress(Math.round((e.loaded / e.total) * 100));
   };
  }
  xhr.onload = function(){
   try {
    const d = JSON.parse(xhr.responseText);
    if (d && d.success) { resolve(d); return; }
   } catch(e){}
   resolve(null);
  };
  xhr.onerror = function(){ resolve(null); };
  const fd = new FormData();
  fd.append('file', file);
  fd.append('type', type);
  fd.append('slug', slug);
  fd.append('prefix', prefix);
  xhr.send(fd);
 });
}

// Plan gratuit (le plus bas) : maximum 2 photos dans les sections multi-photos (ex: réalisations)
const PF_FREE_PLAN_PHOTO_LIMIT = 2;
function handleMediaUpload(input, previewId, dynType){
 const grid=document.getElementById(previewId); if(!grid) return;
 let files=[...input.files];

 if (USER_PLAN_PRIX <= 0) {
  const existingCount = grid.querySelectorAll('.media-thumb').length;
  const remaining = Math.max(0, PF_FREE_PLAN_PHOTO_LIMIT - existingCount);
  if (remaining <= 0) {
   showToast(' Votre plan actuel est limité à ' + PF_FREE_PLAN_PHOTO_LIMIT + ' photos. Passez à un plan supérieur pour en ajouter davantage.', 'error');
   input.value = '';
   return;
  }
  if (files.length > remaining) {
   showToast(' Votre plan actuel est limité à ' + PF_FREE_PLAN_PHOTO_LIMIT + ' photos — seules les ' + remaining + ' première(s) ont été ajoutées. Passez à un plan supérieur pour en ajouter davantage.', 'error');
   files = files.slice(0, remaining);
  }
 }

 files.forEach(async (file,fi)=>{
  const uid='img-'+Date.now()+'-'+fi+'-'+Math.random().toString(36).substr(2,5);
  const localUrl=URL.createObjectURL(file);
  const thumb=document.createElement('div'); thumb.className='media-thumb'; thumb.id=uid;
  thumb.innerHTML=`<img src="${localUrl}" alt="" data-path=""><button class="media-thumb-remove" onclick="removeMedia('${uid}','${dynType}')" type="button" title="Retirer l’image" aria-label="Retirer l’image"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button><span class="media-type-badge">IMG</span><div class="media-upload-progress" id="${uid}-prog"><span class="media-upload-progress-pct" id="${uid}-pct">0%</span><div class="media-upload-progress-track"><div class="media-upload-progress-fill" id="${uid}-fill"></div></div></div>`;
  grid.appendChild(thumb);
  if(dynType) renderDynPreview(dynType);
  const typeMap={projet:'projets',formationPropo:'formations_proposees',formation:'formations',experience:'experiences'};
  const res=await uploadMediaFile(file,typeMap[dynType]||'misc','photo',(pct)=>{
   const fillEl=document.getElementById(uid+'-fill'); if(fillEl) fillEl.style.width=pct+'%';
   const pctEl=document.getElementById(uid+'-pct'); if(pctEl) pctEl.textContent=pct+'%';
  });
  const imgEl=thumb.querySelector('img');
  if(res&&imgEl){ imgEl.dataset.path=res.path; URL.revokeObjectURL(localUrl); imgEl.src='/'+res.path; }
  else if(imgEl && !imgEl.dataset.path){ thumb.title='Envoi échoué — réessayez'; thumb.style.outline='2px dashed #f59e0b'; }
  const progEl=document.getElementById(uid+'-prog'); if(progEl) progEl.remove();
 });
 input.value='';
}

function handleSingleMediaUpload(input, previewId, dynType){
 const grid=document.getElementById(previewId); if(!grid) return;
 grid.innerHTML='';
 const file=input.files[0]; if(!file) return;
 const localUrl=URL.createObjectURL(file);
 const uid='img-'+Date.now()+'-'+Math.random().toString(36).substr(2,5);
 const thumb=document.createElement('div'); thumb.className='media-thumb'; thumb.id=uid;
 const typeMap={formation:'formations',experience:'experiences',formationPropo:'formations_proposees',temoignage:'temoignages'};
 const prefixMap={formation:'diplome',experience:'attest',formationPropo:'fp_img',temoignage:'temoin'};
 const badge=(dynType==='formationPropo')?'IMG':'DOC';
 thumb.innerHTML=`<img src="${localUrl}" alt="" data-path=""><button class="media-thumb-remove" onclick="removeMedia('${uid}','${dynType}')" type="button" title="Retirer l’image" aria-label="Retirer l’image"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button><span class="media-type-badge">${badge}</span><div class="media-upload-progress" id="${uid}-prog"><span class="media-upload-progress-pct" id="${uid}-pct">0%</span><div class="media-upload-progress-track"><div class="media-upload-progress-fill" id="${uid}-fill"></div></div></div>`;
 grid.appendChild(thumb);
 if(dynType) renderDynPreview(dynType);
 (async()=>{
  const serverType=typeMap[dynType]||'misc';
  const prefix=prefixMap[dynType]||'doc';
  const onProg=(pct)=>{
   const fillEl=document.getElementById(uid+'-fill'); if(fillEl) fillEl.style.width=pct+'%';
   const pctEl=document.getElementById(uid+'-pct'); if(pctEl) pctEl.textContent=pct+'%';
  };
  let res=await uploadMediaFile(file,serverType,prefix,onProg);
  if(!res) res=await uploadMediaFile(file,serverType,prefix,onProg);
  const imgEl=thumb.querySelector('img');
  if(res&&imgEl){
    imgEl.dataset.path=res.path;
    URL.revokeObjectURL(localUrl);
    imgEl.src='/'+res.path;
  } else if(imgEl && !imgEl.dataset.path){
    thumb.title='Upload echoue - sauvegardez apres reconnexion';
    thumb.style.border='2px dashed #f59e0b';
  }
  const progEl=document.getElementById(uid+'-prog'); if(progEl) progEl.remove();
  if(dynType) renderDynPreview(dynType);
 })();
 input.value='';
}

function handleVideoUpload(input,playerId,linkWrapId,dynType){
 const file=input.files[0]; if(!file) return;
 const container=document.getElementById(playerId); if(!container) return;
 const lw=document.getElementById(linkWrapId);
 if(lw){const li=lw.querySelector('input[type=url]');if(li)li.value='';lw.style.opacity='.4';lw.style.pointerEvents='none';}
 const url=URL.createObjectURL(file);
 const vpId='vp-'+Date.now();
 container.innerHTML=`<div class="video-player-wrap paused" id="${vpId}" data-video-path=""><video src="${url}" preload="metadata" playsinline></video><div class="vp-play-overlay"><div class="vp-play-big"><svg viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg></div></div><div class="vp-controls"><div class="vp-progress" id="${vpId}-prog" onclick="vpSeek(event,'${vpId}')"><div class="vp-progress-fill" id="${vpId}-fill"></div></div><div class="vp-bottom"><button class="vp-btn" onclick="vpToggle('${vpId}')" type="button"><svg viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"/></svg></button><span class="vp-time" id="${vpId}-time">0:00 / 0:00</span></div></div><button class="vp-remove" onclick="vpRemove('${vpId}','${linkWrapId}')" type="button" title="Retirer la vidéo" aria-label="Retirer la vidéo"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button><div class="vp-upload-progress" id="${vpId}-uprog"><span class="vp-upload-progress-label">Envoi en cours</span><span class="vp-upload-progress-pct" id="${vpId}-upct">0%</span><div class="vp-upload-progress-track"><div class="vp-upload-progress-fill" id="${vpId}-ufill"></div></div></div></div>`;
 const wrap=document.getElementById(vpId);
 const video=wrap.querySelector('video');
 video.addEventListener('timeupdate',()=>vpUpdateProgress(vpId,video));
 video.addEventListener('click',()=>vpToggle(vpId));
 input.value='';
 (async()=>{
  let res = null;
  try { res = await uploadMediaFile(file,'projets','video',(pct)=>{
   const fillEl=document.getElementById(vpId+'-ufill'); if(fillEl) fillEl.style.width=pct+'%';
   const pctEl=document.getElementById(vpId+'-upct'); if(pctEl) pctEl.textContent=pct+'%';
  }); } catch(err){}

  /* Re-chercher le wrap par ID au moment du retour (l'utilisateur peut avoir scrollé etc.) */
  const dot  = document.getElementById(vpId + '-uprog');
  const wNow = document.getElementById(vpId);           /* null si supprimé entre-temps */
  if (dot) dot.remove();

  if (res && wNow) {
    wNow.dataset.videoPath = res.path;
    /* Mettre à jour aussi le src de la vidéo avec l'URL serveur */
    const vEl = wNow.querySelector('video');
    if (vEl) { URL.revokeObjectURL(vEl.src); vEl.src = '/' + res.path; }
  } else if (wNow && !res) {
    /* Upload échoué — badge visible */
    wNow.style.outline = '2px dashed #f59e0b';
    const errBadge = document.createElement('div');
    errBadge.style.cssText = 'position:absolute;bottom:8px;left:50%;transform:translateX(-50%);background:#fef3c7;color:#92400e;font-size:.68rem;font-weight:600;padding:3px 10px;border-radius:20px;white-space:nowrap;pointer-events:none;z-index:10;border:1px solid #fcd34d';
    errBadge.textContent = '⚠️ Upload échoué — vérifiez la taille (max 50 MB)';
    wNow.style.position = 'relative';
    wNow.appendChild(errBadge);
    showToast('⚠️ Upload vidéo échoué. Vérifiez la taille (max 50 MB) et réessayez.', 'error');
  }
 })();
}

function vpToggle(id){const wrap=document.getElementById(id);if(!wrap)return;const vv=wrap.querySelector('video');if(vv.paused){vv.play();wrap.classList.add('playing');wrap.classList.remove('paused');}else{vv.pause();wrap.classList.remove('playing');wrap.classList.add('paused');}}
function vpSeek(e,id){const bar=document.getElementById(id+'-prog');if(!bar)return;const rect=bar.getBoundingClientRect();const pct=Math.max(0,Math.min(1,(e.clientX-rect.left)/rect.width));const wrap=document.getElementById(id);if(!wrap)return;const vv=wrap.querySelector('video');if(vv.duration)vv.currentTime=pct*vv.duration;}
function vpUpdateProgress(id,video){const fill=document.getElementById(id+'-fill');const timeEl=document.getElementById(id+'-time');if(fill&&video.duration)fill.style.width=((video.currentTime/video.duration)*100)+'%';if(timeEl)timeEl.textContent=fmtTime(video.currentTime)+' / '+fmtTime(video.duration||0);}
function fmtTime(s){if(isNaN(s))return'0:00';const m=Math.floor(s/60),sec=Math.floor(s%60);return m+':'+(sec<10?'0':'')+sec;}
function vpRemove(id,linkWrapId){const wrap=document.getElementById(id);if(wrap){const vv=wrap.querySelector('video');if(vv){vv.pause();URL.revokeObjectURL(vv.src);}wrap.parentElement.innerHTML='';}const lw=document.getElementById(linkWrapId);if(lw){lw.style.opacity='1';lw.style.pointerEvents='auto';}}
function toggleVideoLinkField(input,fileWrapId){const fw=document.getElementById(fileWrapId);if(!fw)return;fw.style.opacity=input.value.trim()?'.4':'1';fw.style.pointerEvents=input.value.trim()?'none':'auto';}
function removeMedia(uid,dynType){const el=document.getElementById(uid);if(el){el.remove();if(dynType)renderDynPreview(dynType);}}
function toggleAttestUpload(select,wrapId){const wrap=document.getElementById(wrapId);if(!wrap)return;wrap.style.display=select.value==='Oui'?'block':'none';}

function calcDuree(input){
 const parent=input.closest('.dyn-item'); if(!parent) return;
 const d1=new Date(parent.querySelector('.date-debut')?.value);
 const d2=new Date(parent.querySelector('.date-fin')?.value);
 const field=parent.querySelector('.duree-field');
 if(!field||isNaN(d1)||isNaN(d2)||d2<d1){if(field)field.value='';return;}
 const ms=Math.round((d2-d1)/(1000*60*60*24*30.44));
 if(ms<1)field.value="Moins d'un mois";
 else if(ms<12)field.value=ms+' mois';
 else{const y=Math.floor(ms/12),m=ms%12;field.value=y+' an'+(y>1?'s':'')+(m?' '+m+' mois':'');}
}

// 
// TEMPLATE MODAL
// 
function pfUpdateSelectedSummary(name){
  const summary = document.getElementById('pfSelectedTplSummary');
  const summaryName = document.getElementById('pfSelectedTplName');
  if (summary && summaryName) {
    summaryName.textContent = name || '';
    summary.style.display = 'flex';
  }
}
let pendingTplData = null;
const deviceLabels = {desktop:'Bureau',tablet:'Tablette',mobile:'Mobile'};

function previewTemplate(btn){
 pendingTplData = JSON.parse(btn.dataset.tpl);

 // Prévisualiser IMMÉDIATEMENT le thème sur l'aperçu live 
 // Même avant d'ouvrir la modal, l'utilisateur voit les couleurs changer en direct
 document.querySelectorAll('.template-item').forEach(t=>t.classList.remove('selected'));
 btn.classList.add('selected');
 document.getElementById('selectedTemplateId').value = pendingTplData.id;
 pfUpdateSelectedSummary(pendingTplData.name);
 applyTemplateStyles(pendingTplData);

 document.getElementById('tplModalName').textContent = pendingTplData.name;
 const slug = pendingTplData.slug;
 const demoUrl = BASE_PATH+'/template/'+slug+'/demo';

 // Si l'utilisateur a déjà commencé à remplir son formulaire (au minimum le
 // prénom), on affiche l'aperçu avec SES PROPRES données (textes saisis +
 // images déjà uploadées : diplômes, attestations, photos de projets, photo
 // de profil…) au lieu des données de démonstration. Sinon (formulaire vide,
 // ex: tout premier choix de modèle), on garde l'aperçu de démonstration
 // pour permettre de découvrir le modèle.
 const hasFormData = v('inp-firstname').trim() !== '';
 const modeLabel = document.getElementById('tplModalModeLabel');
 if (modeLabel) modeLabel.textContent = hasFormData ? 'Aperçu de vos données' : 'Mode démo';
 const userSlug = (v('inp-slug')||'').trim();
 const displaySlug = userSlug || (pendingTplData.slug+'-demo');
 document.getElementById('tplModalUrl').textContent = PUBLIC_BASE_URL_JS+'/portfolio/'+displaySlug;

 const applyBtn = document.getElementById('btnTplApply');
 const applyText = document.getElementById('btnTplApplyText');
 const banner = document.getElementById('tplLockedBanner');
 const bannerTxt = document.getElementById('tplLockedBannerText');

 if (!pendingTplData.userPlan) {
 applyBtn.classList.add('locked-plan');
 applyText.textContent = ' Abonnement requis';
 banner.classList.add('visible');
 bannerTxt.innerHTML = `Ce modèle nécessite le plan <strong>${pendingTplData.planName || 'Premium'}</strong>`;
 } else {
 applyBtn.classList.remove('locked-plan');
 applyText.textContent = 'Utiliser ceci';
 banner.classList.remove('visible');
 }

 setModalDevice('desktop', document.querySelector('.tpl-dev-btn[data-device="desktop"]'));
 const iframe = document.getElementById('tplPreviewFrame');
 const loading = document.getElementById('tplLoading');
 iframe.classList.remove('loaded'); loading.classList.remove('hidden');
 iframe.onload = function(){ loading.classList.add('hidden'); iframe.classList.add('loaded'); };
 if (hasFormData) {
   loadLiveTemplatePreview(iframe, slug);
 } else {
   iframe.src = demoUrl;
 }
 const overlay = document.getElementById('tplModal');
 overlay.classList.add('show');
 document.body.style.overflow = 'hidden';
 addSwipeClose(overlay, closeTemplateModal);
}

// Rassemble les données actuellement saisies dans le formulaire, dans le
// même format que celui utilisé pour l'enregistrement réel (voir saveProfile).
function pfDesignConfig(){ try { return JSON.parse(v('pfDesign') || '{}') || {}; } catch(e) { return {}; } }
function collectLivePreviewData(){
 const isPremium = (typeof IS_PREMIUM_PLAN !== 'undefined' && IS_PREMIUM_PLAN);
 const photoImg = document.querySelector('#photoPreview img');
 return {
  prenom: v('inp-firstname'),
  nom: v('inp-lastname'),
  titre: v('inp-title'),
  localisation: v('inp-location'),
  bio: v('inp-bio'),
  nb_projets: parseInt(v('inp-projects'))||0,
  nb_clients: parseInt(v('inp-clients'))||0,
  nb_annees: parseInt(v('inp-years'))||0,
  stat_custom: v('inp-custom'),
  competences: collectDynSection('competence'),
  langues: collectDynSection('langue'),
  email: v('inp-email'),
  whatsapp: v('inp-whatsapp'),
  telephone: v('inp-phone'),
  facebook: v('inp-facebook'),
  instagram: v('inp-instagram'),
  linkedin: v('inp-linkedin'),
  photo_data: photoDataUrl || (photoImg ? photoImg.getAttribute('src') : null),
  pourquoi_moi: collectDynSection('why'),
  formations: collectDynSection('formation'),
  experiences: collectDynSection('experience'),
  projets: collectDynSection('projet'),
  services: collectDynSection('service'),
  formations_proposees: collectDynSection('formationPropo'),
  section_titles: collectSectionTitles(),
  section_order: collectSectionOrder(),
  textes_riches: window.phPfRiches ? window.phPfRiches() : undefined,
  design_config: pfDesignConfig(),
  temoignages: isPremium ? collectDynSection('temoignage') : [],
  faq: isPremium ? collectDynSection('faq') : [],
 };
}

// Envoie les données du formulaire à l'iframe de prévisualisation via un
// formulaire caché POSTé directement dans l'iframe (même origine, pas de
// rechargement de la page principale).
function loadLiveTemplatePreview(iframe, slug){
 const payload = collectLivePreviewData();
 let form = document.getElementById('tplLivePreviewForm');
 if (form) form.remove();
 form = document.createElement('form');
 form.id = 'tplLivePreviewForm';
 form.method = 'POST';
 form.action = BASE_PATH+'/template/'+slug+'/live';
 form.target = 'tplPreviewFrame';
 form.style.display = 'none';
 const input = document.createElement('input');
 input.type = 'hidden';
 input.name = 'form_data';
 input.value = JSON.stringify(payload);
 form.appendChild(input);
 const csrf = document.createElement('input'); csrf.type='hidden'; csrf.name='_token'; csrf.value=document.querySelector('meta[name=csrf-token]').content; form.appendChild(csrf);
 document.body.appendChild(form);
 if (!iframe.name) iframe.name = 'tplPreviewFrame';
 form.submit();
}


function setModalDevice(device, btn){
 document.querySelectorAll('.tpl-dev-btn').forEach(b=>b.classList.remove('active'));
 if(btn) btn.classList.add('active');
 const body = document.getElementById('tplModalBody');
 body.className = 'tpl-modal-body';
 if(device !== 'desktop') body.classList.add('device-'+device);
 const badge = document.getElementById('tplDeviceBadge');
 if(badge) badge.textContent = deviceLabels[device]||device;
}

function closeTemplateModal(){
 const overlay = document.getElementById('tplModal');
 if(!overlay.classList.contains('show')) return;
 overlay.classList.remove('show');
 document.getElementById('tplPreviewFrame').src = '';
 document.getElementById('tplLoading').classList.remove('hidden');
 document.getElementById('tplPreviewFrame').classList.remove('loaded');
 document.body.style.overflow = '';
}

// Applique le thème du template directement sur la preview-card et tous ses sous-éléments
// Double approche: CSS vars scopées + inline styles forcés = 100% fiable tous navigateurs
function _applyThemeToCard(card, data){
 if(!card || !data) return;

 // 1. CSS vars scopées sur la card (héritage CSS)
 card.style.setProperty('--tpl-primary', data.primary);
 card.style.setProperty('--tpl-secondary', data.secondary);
 card.style.setProperty('--tpl-hero-bg', data.heroBg);
 card.style.setProperty('--tpl-pill-bg', data.pillBg);
 card.style.setProperty('--tpl-bg', data.bodyBg);
 card.style.setProperty('--tpl-card', data.cardBg);
 card.style.background = data.cardBg;

 // 2. Inline styles forcés sur chaque élément critique (garantie absolue)
 const hero = card.querySelector('.prev-hero');
 if(hero) hero.style.background = data.heroBg;

 const body = card.querySelector('.prev-body');
 if(body) body.style.background = data.bodyBg;

 // Stats pills
 card.querySelectorAll('.prev-stat-item').forEach(el=>{
 el.style.background = data.pillBg;
 });
 card.querySelectorAll('.prev-stat-val').forEach(el=>{
 el.style.color = data.primary;
 });

 // Section labels
 card.querySelectorAll('.prev-section-label').forEach(el=>{
 el.style.color = data.primary;
 });

 // Contact items & SVG
 card.querySelectorAll('.prev-contact-item').forEach(el=>{
 el.style.color = data.primary;
 });
 card.querySelectorAll('.prev-contact-item svg').forEach(el=>{
 el.style.color = data.primary;
 });

 // Skill pills
 card.querySelectorAll('.prev-skill-pill').forEach(el=>{
 el.style.background = data.pillBg;
 el.style.color = data.primary;
 });

 // Dyn items (sections dynamiques)
 card.querySelectorAll('.prev-dyn-item').forEach(el=>{
 el.style.background = data.pillBg;
 });
 card.querySelectorAll('.prev-dyn-title').forEach(el=>{
 el.style.color = data.primary;
 });
}

function applyTemplateStyles(data){
 // Mémoriser le thème pour réapplication à chaque updatePreview()
 currentTplTheme = data;

 // Appliquer sur :root (compatibilité CSS globale)
 const root = document.documentElement;
 root.style.setProperty('--tpl-primary', data.primary);
 root.style.setProperty('--tpl-secondary', data.secondary);
 root.style.setProperty('--tpl-hero-bg', data.heroBg);
 root.style.setProperty('--tpl-pill-bg', data.pillBg);
 root.style.setProperty('--tpl-bg', data.bodyBg);
 root.style.setProperty('--tpl-card', data.cardBg);

 // Appliquer immédiatement sur la preview card (scope direct, sans délai)
 const card = document.getElementById('prevLiveCard');
 if(card) _applyThemeToCard(card, data);

 // Mettre à jour le badge de nom du template dans l'aperçu
 const tplName = document.getElementById('prevTplName');
 if(tplName) tplName.textContent = data.name || data.slug || 'Modèle';

 // Rafraîchir l'aperçu live avec les couleurs du nouveau template
 updatePreview();
}

// Choisir directement un modèle sans ouvrir la modale d'aperçu
function chooseTplDirect(btn) {
 if (!btn) return;
 pendingTplData = JSON.parse(btn.dataset.tpl);
 if (!pendingTplData.userPlan) {
 // Ouvrir quand même la modale pour montrer l'upgrade
 previewTemplate(btn);
 return;
 }
 applyTemplateStyles(pendingTplData);
 document.querySelectorAll('.template-item').forEach(t => t.classList.remove('selected'));
 btn.classList.add('selected');
 document.getElementById('selectedTemplateId').value = pendingTplData.id;
 pfUpdateSelectedSummary(pendingTplData.name);
 const alert = document.getElementById('templateChangeAlert');
 if (alert && PF_IS_PUBLISHED && USER_PLAN_PRIX === 0) {
 if (pendingTplData.id !== PF_ORIGINAL_TEMPLATE_ID) {
 alert.classList.add('show');
 } else {
 alert.classList.remove('show');
 }
 }
}

function applyTemplate(){
 if(!pendingTplData) return;
 if(!pendingTplData.userPlan){
 closeTemplateModal();
 document.getElementById('upgradeTplName').textContent = '"'+pendingTplData.name+'"';
 document.getElementById('upgradeTplPlanName').textContent = pendingTplData.planName || 'Premium';
 document.getElementById('upgradeTplModal').classList.add('show');
 document.body.style.overflow = 'hidden';
 return;
 }
 applyTemplateStyles(pendingTplData);
 document.querySelectorAll('.template-item').forEach(t=>t.classList.remove('selected'));
 document.querySelectorAll('.tpl-chosen-tag').forEach(t=>t.remove());
 document.querySelectorAll('.tpl-selected-mark').forEach(m=>m.remove());
 const btn = document.getElementById('tpl-btn-'+pendingTplData.id);
 if(btn){
 btn.classList.add('selected');
 const footer = btn.querySelector('.tpl-item-footer');
 if (footer && !footer.querySelector('.tpl-chosen-tag')) {
 const tag = document.createElement('span');
 tag.className = 'tpl-chosen-tag';
 tag.textContent = 'Sél.';
 footer.appendChild(tag);
 }
 if (!btn.querySelector('.tpl-selected-mark')) {
 const mark = document.createElement('div');
 mark.className = 'tpl-selected-mark';
 mark.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
 btn.appendChild(mark);
 }
 }
 document.getElementById('selectedTemplateId').value = pendingTplData.id;
 pfUpdateSelectedSummary(pendingTplData.name);
 closeTemplateModal();

 // Afficher alerte changement de template si plan gratuit et portfolio publié
 const newTplId = pendingTplData.id;
 const alert = document.getElementById('templateChangeAlert');
 if(alert && PF_IS_PUBLISHED && USER_PLAN_PRIX === 0) {
 if(newTplId !== PF_ORIGINAL_TEMPLATE_ID) {
 alert.classList.add('show');
 } else {
 alert.classList.remove('show');
 }
 }

 showToast('Modèle "'+pendingTplData.name+'" appliqué ');
}

function closeUpgradeTplModal(){
 document.getElementById('upgradeTplModal').classList.remove('show');
 document.body.style.overflow = '';
}

document.getElementById('tplModal').addEventListener('click', function(e){ if(e.target===this) closeTemplateModal(); });
document.getElementById('upgradeTplModal').addEventListener('click', function(e){ if(e.target===this) closeUpgradeTplModal(); });
addSwipeClose(document.getElementById('upgradeTplModal'), closeUpgradeTplModal);

// COMPLETION RING
function calcCompletion(){
 const fields = [
 v('inp-firstname'), v('inp-lastname'), v('inp-title'), v('inp-slug'), v('inp-bio'),
 v('inp-email'), v('inp-phone')||v('inp-whatsapp'),
 collectDynSection('competence').filter(c=>c.type!=='titre').length > 0 ? 'yes' : '',
 photoDataUrl ? 'yes' : (document.querySelector('#photoPreview img') ? 'yes' : ''),
 v('inp-projects')
 ];
 const filled = fields.filter(f=>f&&f.trim()!=='').length;
 const pct = Math.round((filled/fields.length)*100);
 document.getElementById('ringFg').style.strokeDashoffset = 163.4-(163.4*pct/100);
 document.getElementById('ringPct').textContent = pct+'%';
}

// ══════════════════════════════════════════════════════════
// TITRES DE SECTIONS PERSONNALISABLES + TITRES DE GROUPE DANS LES LISTES
// ══════════════════════════════════════════════════════════
const PF_ST_DEFS = {
 about:{label:'À propos',menu:true}, competences:{label:'Compétences',menu:true}, langues:{label:'Langues',menu:true},
 why:{label:'Pourquoi me choisir',menu:true}, parcours:{label:'Parcours',menu:true}, projets:{label:'Réalisations',menu:true},
 services:{label:'Services',menu:true}, offres:{label:'Offres & Formations',menu:true}, temoignages:{label:'Témoignages',menu:true},
 faq:{label:'FAQ',menu:true}, contact:{label:'Contact',menu:false}
};
// Bloc du formulaire (début de son titre) -> sections du site concernées
const PF_ST_BLOCKS = [
 ['Informations personnelles',['about']],
 ['Ce que vous savez faire',['competences','langues']],
 ['Coordonnées de contact',['contact']],
 ['Pourquoi me choisir',['why']],
 ['Votre parcours scolaire',['parcours']],
 ['Vos réalisations',['projets']],
 ['Ce que vous proposez',['services']],
 ['Offres',['offres']],
 ['Témoignages clients',['temoignages']],
 ['Questions fréquentes',['faq']]
];
function pfStEsc(t){return String(t==null?'':t).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}

// Les champs sont pré-remplis avec le nom par défaut de la section. Si l'utilisateur
// ne l'a pas modifié (ou l'a effacé), on n'enregistre rien : le modèle garde alors
// exactement son titre / son menu d'origine.
function pfStSame(a,b){ return String(a||'').trim().toLowerCase() === String(b||'').trim().toLowerCase(); }
function collectSectionTitles(){
 const out = {};
 Object.keys(PF_ST_DEFS).forEach(k=>{
  let t = (document.getElementById('st-t-'+k)?.value||'').trim();
  let m = (document.getElementById('st-m-'+k)?.value||'').trim();
  if(pfStSame(t, PF_ST_DEFS[k].label)) t = '';
  if(pfStSame(m, PF_ST_DEFS[k].label)) m = '';
  if(t||m) out[k] = {t:t, m:m};
 });
 return out;
}

function pfInitSectionTitlesUI(){
 if(document.getElementById('pf-st-style')) return;
 const st = document.createElement('style'); st.id='pf-st-style';
 st.textContent = `
 .st-box{margin:8px 0 14px}
 .st-toggle{background:none;border:1.5px dashed var(--primary,#173dff);color:var(--primary,#173dff);border-radius:10px;padding:7px 12px;font-size:.78rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px}
 .st-toggle:hover{background:rgba(23,61,255,.06)}
 .st-panel{display:none;margin-top:10px;padding:12px 14px;border:1.5px solid var(--border,#e5e7eb);border-radius:12px;background:rgba(23,61,255,.03)}
 .st-box.open .st-panel{display:block}
 .st-row{margin-bottom:10px}
 .st-row:last-child{margin-bottom:0}
 .st-hint{font-size:.72rem;color:var(--text-3,#8b8fa8);margin-top:3px}
 .st-sub{font-size:.8rem;font-weight:600;margin:0 0 6px}
 .dyn-item.dyn-sep{border:2px dashed var(--primary,#173dff);background:rgba(23,61,255,.05)}
 .btn-add-sep{margin-top:8px;border-style:dashed;opacity:.9}
 `;
 document.head.appendChild(st);

 // 1) Champs "titre de la section" sous chaque bloc du formulaire
 document.querySelectorAll('.section-block-title').forEach(tEl=>{
  const txt = (tEl.textContent||'').replace(/\s+/g,' ').trim();
  const hit = PF_ST_BLOCKS.find(b=>txt.indexOf(b[0])===0);
  if(!hit || tEl.dataset.stDone) return;
  tEl.dataset.stDone='1';
  const keys = hit[1];
  let rows = '';
  keys.forEach(k=>{
   const d = PF_ST_DEFS[k], init = (initSectionTitles && initSectionTitles[k]) || {};
   rows += `<div class="st-row">${keys.length>1?`<div class="st-sub">${pfStEsc(d.label)}</div>`:''}
    <label class="form-label">Titre de la section <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— le grand titre affiché sur la page de votre site</span></label>
    <input type="text" class="form-input" id="st-t-${k}" maxlength="90" value="${pfStEsc(init.t||d.label)}" placeholder="Si vous effacez, le titre d'origine du modèle est utilisé">
    ${d.menu?`<label class="form-label" style="margin-top:8px">Nom dans le menu <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— le lien court en haut du site qui mène à cette section</span></label>
    <input type="text" class="form-input" id="st-m-${k}" maxlength="30" value="${pfStEsc(init.m||d.label)}" placeholder="Si vous effacez, le nom d'origine du menu est utilisé">`:''}
   </div>`;
  });
  const hasVal = keys.some(k=>{const i=(initSectionTitles&&initSectionTitles[k])||{};return i.t||i.m;});
  const box = document.createElement('div');
  box.className = 'st-box'+(hasVal?' open':'');
  box.innerHTML = `<button type="button" class="st-toggle" onclick="this.parentElement.classList.toggle('open')">✏️ Personnaliser le titre de cette section sur mon site</button>
   <div class="st-panel">${rows}<div class="st-hint">Ces champs sont déjà remplis avec le nom actuel : modifiez-les ou effacez-les pour écrire ce que vous voulez. Ex : « Qui sommes-nous ? » à la place de « À propos », pour un site d'entreprise. Si vous ne changez rien, le modèle garde ses propres titres. Selon le modèle choisi, certaines sections peuvent ne pas exister : le titre est alors simplement ignoré.</div></div>`;
  let anchor = tEl;
  const nx = tEl.nextElementSibling;
  if(nx && nx.classList && nx.classList.contains('section-block-sub')) anchor = nx;
  anchor.insertAdjacentElement('afterend', box);
 });

 // 2) Boutons "Ajouter une catégorie" à côté des boutons d'ajout de TOUTES les listes
 ['projet','service','formationPropo','why','formation','experience','temoignage','faq','competence','langue'].forEach(type=>{
  const label = 'Ajouter une catégorie';
  const addBtn = document.querySelector(`button.btn-add-dyn[onclick="addDynItem('${type}')"]`);
  if(!addBtn || addBtn.dataset.sepDone) return;
  addBtn.dataset.sepDone='1';
  const b = document.createElement('button');
  b.type='button'; b.className='btn-add-dyn btn-add-sep'; b.title='Une catégorie est un titre qui regroupe les éléments placés juste en dessous';
  b.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="14" y2="12"/><line x1="4" y1="17" x2="18" y2="17"/></svg>${label}`;
  b.onclick = ()=>addSepItem(type);
  addBtn.insertAdjacentElement('afterend', b);
 });
}

const sepCounters = {projet:0,service:0,formationPropo:0,why:0,formation:0,experience:0,temoignage:0,faq:0,competence:0,langue:0};
// Exemples affichés dans le champ « Nom de la catégorie », adaptés à chaque liste
const SEP_EXAMPLES = {
 projet:'Ex : Vidéo IA, Sites web, Logos…', service:'Ex : Dépannage, Installation, Entretien…', formationPropo:'Ex : Formations en ligne, Ateliers, Produits…',
 why:'Ex : Mes engagements, Ma méthode…', formation:'Ex : Diplômes, Certifications…', experience:'Ex : Expériences en entreprise, Missions freelance…',
 temoignage:'Ex : Clients particuliers, Entreprises…', faq:'Ex : Tarifs, Livraison, Paiement…', competence:'Ex : Techniques, Relationnelles…', langue:'Ex : Langues parlées, Langues écrites…'
};
function addSepItem(type, prefill=null){
 const sect = document.getElementById(sectMapping[type]); if(!sect) return;
 sepCounters[type] = (sepCounters[type]||0)+1;
 const n = sepCounters[type];
 const div = document.createElement('div');
 div.className = 'dyn-item dyn-sep';
 div.id = `dyn-sep-${type}-${n}`;
 div.dataset.sep = '1'; div.dataset.sepType = type;
 div.setAttribute('draggable','true');
 div.innerHTML = `<div class="dyn-item-header"><button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="movePfDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="movePfDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button><div class="dyn-item-title">Catégorie</div><div class="dyn-item-actions"><button class="btn-dyn-remove" onclick="removeSepItem(this)" type="button"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/></svg></button></div></div>
  <div class="form-group"><label class="form-label">Nom de la catégorie <span class="req">*</span></label><input type="text" class="form-input sep-titre" maxlength="120" placeholder="${pfStEsc(SEP_EXAMPLES[type]||'Ex : Vidéo IA, Sites web…')}"></div>
  <div class="form-group"><label class="form-label">Texte sous le titre <span style="color:var(--text-3);font-weight:400;font-size:.72rem">— facultatif</span></label><textarea class="form-textarea sep-texte" maxlength="600" style="min-height:60px" placeholder="Une courte phrase pour présenter ce groupe…"></textarea></div>
  <div class="st-hint" style="margin-top:-4px">Cette catégorie s'affiche sur votre site comme un titre, au-dessus des éléments placés juste en dessous, jusqu'à la prochaine catégorie. Déplacez-la (flèches ou glisser) pour choisir où elle commence.</div>`;
 sect.appendChild(div);
 if(prefill){
  const t = div.querySelector('.sep-titre'), x = div.querySelector('.sep-texte');
  if(t) t.value = prefill.titre || '';
  if(x) x.value = prefill.texte || '';
 }
 updateSortHint(type);
}
async function removeSepItem(btn){
 const el = btn.closest('.dyn-item'); if(!el) return;
 if(!(await confirmItemRemoval(el)) || !el.isConnected) return;
 const type = el.dataset.sepType;
 el.remove();
 if(type){ updateSortHint(type); try{ renderDynPreview(type); }catch(e){} }
}

// ══════════════════════════════════════════════════════════
// ORDRE DES SECTIONS : l'utilisateur monte / descend les blocs du formulaire
// et le site (modèle) suit exactement le même ordre.
// ══════════════════════════════════════════════════════════
// Blocs déplaçables : début du titre du bloc => clé. (« Informations personnelles »,
// « Coordonnées de contact » et « Choisir un modèle » restent à leur place.)
const PF_BLOCK_KEYS = [
 ['Ce que vous savez faire','competences'], ['Pourquoi me choisir','why'],
 ['Votre parcours scolaire','parcours'], ['Vos expériences professionnelles','parcours'],
 ['Vos réalisations','projets'], ['Ce que vous proposez','services'], ['Offres','offres'],
 ['Témoignages clients','temoignages'], ['Questions fréquentes','faq']
];
const PF_BLOCK_LABELS = {competences:'Compétences & langues',why:'Pourquoi me choisir',parcours:'Parcours (formation & expérience)',projets:'Réalisations',services:'Services',offres:'Offres & formations',temoignages:'Témoignages',faq:'FAQ'};
let pfBlockDefault = [];   // ordre d'origine du formulaire (sert à savoir si l'utilisateur a changé quelque chose)
let pfBlockParent = null;

function pfBlockKeyOfTitle(txt){
 txt = (txt||'').replace(/\s+/g,' ').trim();
 const hit = PF_BLOCK_KEYS.find(b=>txt.indexOf(b[0])===0);
 return hit ? hit[1] : null;
}
function pfMovableWrappers(){
 return pfBlockParent ? [...pfBlockParent.children].filter(w=>w.classList.contains('pf-block') && w.dataset.movable==='1') : [];
}
function collectSectionOrder(){
 if(!pfBlockParent) return [];
 const cur = pfMovableWrappers().map(w=>w.dataset.block);
 const def = pfBlockDefault.filter(k=>cur.indexOf(k)>-1);
 return JSON.stringify(cur)===JSON.stringify(def) ? [] : cur;   // vide = ordre d'origine du modèle
}
function pfApplyBlockOrder(order){
 const wr = pfMovableWrappers();
 if(wr.length<2) return;
 const byKey = {}; wr.forEach(w=>byKey[w.dataset.block]=w);
 const wanted = [];
 (order||[]).forEach(k=>{ if(byKey[k] && wanted.indexOf(k)<0) wanted.push(k); });
 wr.forEach(w=>{ if(wanted.indexOf(w.dataset.block)<0) wanted.push(w.dataset.block); });
 const marks = wr.map(w=>{ const m=document.createComment('pf'); w.before(m); return m; });
 marks.forEach((m,i)=>m.replaceWith(byKey[wanted[i]]));
 pfRefreshBlockControls();
}
function pfRefreshBlockControls(){
 const wr = pfMovableWrappers();
 wr.forEach((w,i)=>{
  const pos = w.querySelector('.pf-mv-pos'); if(pos) pos.textContent = 'Section '+(i+1)+' / '+wr.length;
  const up = w.querySelector('.pf-mv-up'), dn = w.querySelector('.pf-mv-down');
  if(up) up.disabled = (i===0);
  if(dn) dn.disabled = (i===wr.length-1);
 });
}
function pfMoveBlock(wrapper, dir){
 const wr = pfMovableWrappers();
 const i = wr.indexOf(wrapper), j = i+dir;
 if(i<0 || j<0 || j>=wr.length) return;
 const keys = wr.map(w=>w.dataset.block);
 [keys[i],keys[j]] = [keys[j],keys[i]];
 pfApplyBlockOrder(keys);
 try{ wrapper.scrollIntoView({behavior:'smooth',block:'start'}); }catch(e){}
 wrapper.classList.add('pf-block-moved'); setTimeout(()=>wrapper.classList.remove('pf-block-moved'),1200);
 try{ showToast('Section déplacée : "'+(PF_BLOCK_LABELS[wrapper.dataset.block]||'')+'" est maintenant en position '+(j+1)); }catch(e){}
 try{ updatePreview(); }catch(e){}
}
function pfResetBlockOrder(){
 pfApplyBlockOrder(pfBlockDefault);
 try{ showToast("Ordre d'origine rétabli"); }catch(e){}
 try{ updatePreview(); }catch(e){}
}

function pfInitBlockOrderUI(){
 if(pfBlockParent) return;
 const first = [...document.querySelectorAll('.section-block-title')].find(t=>(t.textContent||'').replace(/\s+/g,' ').trim().indexOf('Informations personnelles')===0);
 if(!first) return;
 const parent = first.parentElement;
 // 1) Découpe le formulaire en segments, un nouveau segment à chaque séparateur horizontal
 const segs = []; let cur = null;
 [...parent.childNodes].forEach(n=>{
  if(n.nodeType===1 && n.classList.contains('panel-divider')){ cur = {nodes:[n], key:null}; segs.push(cur); }
  else if(cur){ cur.nodes.push(n); }
 });
 segs.forEach(sg=>{
  const t = sg.nodes.find(n=>n.nodeType===1 && n.classList.contains('section-block-title'));
  if(t){
   const txt = (t.textContent||'').replace(/\s+/g,' ').trim();
   sg.key = pfBlockKeyOfTitle(txt);
   sg.fixed = sg.key ? null : (txt.indexOf('Coordonnées')===0 ? 'contact' : 'model');
  } else { sg.fixed = 'other'; }
 });
 // 2) Fusionne les segments consécutifs d'une même clé (formation + expérience = « parcours »)
 const groups = [];
 segs.forEach(sg=>{
  const last = groups[groups.length-1];
  if(sg.key && last && last.key===sg.key){ last.nodes = last.nodes.concat(sg.nodes); }
  else groups.push({key:sg.key, fixed:sg.fixed, nodes:sg.nodes.slice()});
 });
 if(!groups.some(g=>g.key)) return;
 pfBlockParent = parent;
 // 3) Enveloppe chaque groupe dans un conteneur (les champs et leurs id ne changent pas)
 groups.forEach(g=>{
  if(!g.key) return;   // blocs fixes (contact, modèle, aperçu verrouillé) : on n'y touche pas
  const w = document.createElement('div');
  w.className = 'pf-block';
  w.dataset.block = g.key;
  w.dataset.movable = '1';
  g.nodes[0].before(w);
  g.nodes.forEach(n=>w.appendChild(n));
  g.wrapper = w;
  {
   const title = [...w.children].find(n=>n.classList && n.classList.contains('section-block-title'));
   if(title){
    const box = document.createElement('span'); box.className = 'pf-mv';
    box.innerHTML = '<span class="pf-mv-pos"></span>'
     + '<button type="button" class="pf-mv-btn pf-mv-up" title="Monter cette section : elle s\'affichera plus haut sur votre site" aria-label="Monter cette section">▲ Monter</button>'
     + '<button type="button" class="pf-mv-btn pf-mv-down" title="Descendre cette section : elle s\'affichera plus bas sur votre site" aria-label="Descendre cette section">▼ Descendre</button>';
    box.querySelector('.pf-mv-up').onclick = ()=>pfMoveBlock(w,-1);
    box.querySelector('.pf-mv-down').onclick = ()=>pfMoveBlock(w,1);
    title.appendChild(box);
   }
  }
 });
 pfBlockDefault = pfMovableWrappers().map(w=>w.dataset.block);
 // 4) Style + encadré d'explication
 const st = document.createElement('style'); st.id='pf-order-style';
 st.textContent = `
  .pf-block{scroll-margin-top:84px;border-radius:12px;transition:box-shadow .3s,background .3s}
  .pf-block-moved{box-shadow:0 0 0 3px rgba(23,61,255,.35);background:rgba(23,61,255,.04)}
  .pf-mv{margin-left:auto;display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;font-family:inherit}
  .pf-mv-pos{font-size:.68rem;font-weight:600;color:var(--text-3,#8b8fa8);margin-right:2px}
  .pf-mv-btn{border:1.5px solid var(--border,#e5e7eb);background:var(--surface,#fff);color:var(--primary,#173dff);border-radius:8px;padding:4px 9px;font-size:.7rem;font-weight:600;cursor:pointer;font-family:inherit}
  .pf-mv-btn:hover:not([disabled]){border-color:var(--primary,#173dff);background:rgba(23,61,255,.07)}
  .pf-mv-btn[disabled]{opacity:.35;cursor:not-allowed}
  .pf-order-info{margin:14px 0 4px;padding:12px 14px;border:1.5px dashed var(--primary,#173dff);border-radius:12px;background:rgba(23,61,255,.05);font-size:.78rem;line-height:1.55;color:var(--text-2,#4b5069)}
  .pf-order-info b{color:var(--text,#1a1f36)}
  .pf-order-reset{margin-top:8px;border:1.5px solid var(--border,#e5e7eb);background:var(--surface,#fff);color:var(--text-2,#4b5069);border-radius:8px;padding:5px 11px;font-size:.72rem;font-weight:600;cursor:pointer;font-family:inherit}
  .pf-order-reset:hover{border-color:var(--primary,#173dff);color:var(--primary,#173dff)}
 `;
 document.head.appendChild(st);
 const info = document.createElement('div'); info.className='pf-order-info';
 info.innerHTML = '<b>L\'ordre des sections ici est celui de votre site.</b> Pour déplacer une section, ouvrez son menu ⋮ puis choisissez « Monter » ou « Descendre ».'
  + '<br><button type="button" class="pf-order-reset">↺ Rétablir l\'ordre d\'origine</button>';
 info.querySelector('.pf-order-reset').onclick = pfResetBlockOrder;
 pfMovableWrappers()[0].before(info);
 // 5) Applique l'ordre enregistré
 if(Array.isArray(initSectionOrder) && initSectionOrder.length) pfApplyBlockOrder(initSectionOrder);
 else pfRefreshBlockControls();
}

// COLLECTE SECTIONS DYNAMIQUES
function collectDynSection(type){
 const sect = document.getElementById(sectMapping[type]); if(!sect) return [];
 const items = sect.querySelectorAll('.dyn-item');
 const result = [];
 items.forEach(item=>{
 // Titre de groupe inséré dans la liste (conserve l'ordre avec les vrais éléments)
 if(item.dataset && item.dataset.sep==='1'){const tt=(item.querySelector('.sep-titre')?.value||'').trim();const tx=(item.querySelector('.sep-texte')?.value||'').trim();if(tt||tx)result.push({type:'titre',titre:tt,texte:tx});return;}
 if(type==='why'){const inputs=item.querySelectorAll('input,textarea');result.push({titre:inputs[0]?.value||'',description:inputs[1]?.value||''});}
 else if(type==='formation'){const txts=item.querySelectorAll('input[type=text]');const diplomeGrid=item.querySelector('[id^="diplome-preview-"]');const diplomeImg=diplomeGrid?.querySelector('.media-thumb img');const diplome_data=diplomeImg?(diplomeImg.dataset.path||diplomeImg.src):null;result.push({filiere:txts[0]?.value||'',ecole:txts[1]?.value||'',annee:txts[2]?.value||'',diplome:txts[3]?.value||'',diplome_data});}
 else if(type==='experience'){const lieu=item.querySelector('input[type=text]')?.value||'';const dates=item.querySelectorAll('input[type=date]');const duree=item.querySelector('.duree-field')?.value||'';const attest=item.querySelector('.attest-select')?.value||'';const attestGrid=item.querySelector('[id^="attest-preview-"]');const attestImg=attestGrid?.querySelector('.media-thumb img');const attestation_data=attestImg?(attestImg.dataset.path||attestImg.src):null;result.push({lieu,date_debut:dates[0]?.value||'',date_fin:dates[1]?.value||'',duree,attestation:attest,attestation_data});}
 else if(type==='projet'){const titleInput=item.querySelector('input[type=text]')?.value||'';const desc=item.querySelector('textarea')?.value||'';const photosGrid=item.querySelector('[id^="proj-photos-preview-"]');const photoImgs=[...(photosGrid?.querySelectorAll('.media-thumb img')||[])];const photos=photoImgs.map(img=>img.dataset.path||'').filter(Boolean);const videoLink=item.querySelector('.proj-video-link')?.value||'';const lienProjet=item.querySelector('.proj-lien-projet')?.value||'';const vpWrap=item.querySelector('.video-player-wrap');let videoPath=vpWrap?.dataset.videoPath||'';
 // Fallback : si dataset.videoPath est vide mais que le src de la video est déjà un chemin uploads/
 if(!videoPath && vpWrap){const vEl=vpWrap.querySelector('video');if(vEl&&vEl.src){const srcClean=vEl.src.replace(window.location.origin,'').replace(/^\//,'');if(srcClean.startsWith('uploads/'))videoPath=srcClean;}}
 result.push({titre:titleInput,description:desc,lien_video:videoLink,lien_projet:lienProjet,photos,video_path:videoPath});}
 else if(type==='service'){const inputs=item.querySelectorAll('input,textarea');result.push({titre:inputs[0]?.value||'',description:inputs[1]?.value||''});}
 else if(type==='formationPropo'){const txts=item.querySelectorAll('input[type=text]');const desc=item.querySelector('textarea')?.value||'';const urlInput=item.querySelector('input[type=url]');const imgGrid=item.querySelector('[id^="fp-img-preview-"]');const imgEl=imgGrid?.querySelector('.media-thumb img');const image_data=imgEl?(imgEl.dataset.path||imgEl.src):null;result.push({titre:txts[0]?.value||'',description:desc,prix:txts[1]?.value||'',lien:urlInput?.value||'',image_data});}
 else if(type==='temoignage'){
  const nom=item.querySelector('.temo-nom')?.value||'';
  const poste=item.querySelector('.temo-poste')?.value||'';
  const note=item.querySelector('.temo-note')?.value||'';
  const texte=item.querySelector('.temo-texte')?.value||'';
  const lienVideo=item.querySelector('.temo-video-link')?.value||'';
  const vpWrap=item.querySelector('.video-player-wrap');
  let videoPath=vpWrap?.dataset.videoPath||'';
  const photoGrid=item.querySelector('[id^="temo-photo-preview-"]');
  const photoEl=photoGrid?.querySelector('.media-thumb img');
  const photo=photoEl?(photoEl.dataset.path||''):'';
  result.push({nom,poste,note,texte,lien_video:lienVideo,video_path:videoPath,photo});
 }
 else if(type==='faq'){
  const question=item.querySelector('.faq-question')?.value||'';
  const reponse=item.querySelector('.faq-reponse')?.value||'';
  result.push({question,reponse});
 }
 else if(type==='competence'){
  const nom=item.querySelector('.comp-nom')?.value||'';
  if(nom.trim()) result.push({nom});
 }
 else if(type==='langue'){
  const nom=item.querySelector('.lang-nom')?.value||'';
  if(nom.trim()) result.push({nom});
 }
 });
 return result;
}

// 
// SAUVEGARDE
// 
async function saveProfile(previewAfter, opts){
 opts = opts || {};
 const silent = !!opts.silent;
 const showToast = silent ? function(){} : window.showToast;
 previewAfter = !!previewAfter;
 const slug = v('inp-slug').trim();
 if(!slug){ showToast('Choisissez l’adresse de votre site.','error'); return; }
 if(!v('inp-firstname')||!v('inp-lastname')){ showToast(' Prénom et Nom sont obligatoires !','error'); return; }

 // Vérifier la limite de portfolios côté client (nouveau portfolio uniquement)
 if(!PORTFOLIO_ID && NB_PORTFOLIOS_MAX > 0 && NB_PORTFOLIOS_CURRENT >= NB_PORTFOLIOS_MAX){
 showToast(' Limite de ' + NB_PORTFOLIOS_MAX + ' portfolio(s) atteinte. Améliorez votre abonnement.','error');
 return;
 }

 // Vérifier la limite de modifications (plan gratuit, portfolio existant)
 if(PORTFOLIO_ID && MODIF_LIMIT_REACHED){
 showToast(' Limite de ' + NB_TENTATIVES_MAX + ' modification(s) atteinte pour ce portfolio. Passez à un plan payant.','error');
 return;
 }

 let tplId = parseInt(document.getElementById('selectedTemplateId').value);
 if(silent && PF_SAVED_TPL && !USER_TEMPLATE_IDS.includes(tplId)) tplId = PF_SAVED_TPL;
 if(!tplId){ showToast(' Veuillez choisir un modèle de portfolio !','error'); return; }

 if(!USER_TEMPLATE_IDS.includes(tplId)){
 if(silent) return false;
 const selectedBtn = document.getElementById('tpl-btn-'+tplId);
 const tplData = selectedBtn ? JSON.parse(selectedBtn.dataset.tpl) : null;
 document.getElementById('upgradeTplName').textContent = tplData ? '"'+tplData.name+'"' : 'sélectionné';
 document.getElementById('upgradeTplPlanName').textContent = tplData?.planName || 'Premium';
 document.getElementById('upgradeTplModal').classList.add('show');
 document.body.style.overflow = 'hidden';
 return;
 }

 const payload = {
 portfolio_id : PORTFOLIO_ID||0,
 template_id : tplId,
 slug,
 prenom : v('inp-firstname'),
 nom : v('inp-lastname'),
 titre : v('inp-title'),
 localisation : v('inp-location'),
 bio : v('inp-bio'),
 nb_projets : parseInt(v('inp-projects'))||0,
 nb_clients : parseInt(v('inp-clients'))||0,
 nb_annees : parseInt(v('inp-years'))||0,
 stat_custom : v('inp-custom'),
 competences : collectDynSection('competence'),
 langues : collectDynSection('langue'),
 email : v('inp-email'),
 whatsapp : v('inp-whatsapp'),
 telephone : v('inp-phone'),
 facebook : v('inp-facebook'),
 instagram : v('inp-instagram'),
 linkedin : v('inp-linkedin'),
 photo_data : photoDataUrl||null,
 remove_photo : PF_REMOVE_PHOTO,
 pourquoi_moi : collectDynSection('why'),
 formations : collectDynSection('formation'),
 experiences : collectDynSection('experience'),
 projets : collectDynSection('projet'),
 services : collectDynSection('service'),
 formations_proposees : collectDynSection('formationPropo'),
 section_titles : collectSectionTitles(),
 section_order : collectSectionOrder(),
 textes_riches : window.phPfRiches ? window.phPfRiches() : undefined,
 design_config : pfDesignConfig(),
 temoignages : IS_PREMIUM_PLAN ? collectDynSection('temoignage') : [],
 faq : IS_PREMIUM_PLAN ? collectDynSection('faq') : [],
 };

 const sig = JSON.stringify(payload);
 if(opts.baseline){ PF_LAST = sig; PF_SENT_PHOTO = payload.photo_data; return true; }
 if(silent && sig === PF_LAST) return true;
 if(payload.photo_data === PF_SENT_PHOTO) payload.photo_data = null;
 payload.auto = true;

 // ── Vérifier qu'aucun upload n'est encore en cours ──
 // 1. Barres de progression encore visibles sur les thumbs d'images (hors vidéo-player)
 const imgDots = [...document.querySelectorAll('.media-upload-progress')]
   .filter(d => !d.closest('.video-player-wrap'));
 // 2. Vidéos dont le src est encore un blob (upload non terminé)
 const pendingVids = [...document.querySelectorAll('.video-player-wrap')]
   .filter(w => { const v=w.querySelector('video'); return v && v.src && v.src.startsWith('blob:') && !w.dataset.videoPath; });
 const pendingTotal = imgDots.length + pendingVids.length;
 if (pendingTotal > 0) {
   if(silent) pfSchedule();
   showToast(`⏳ ${pendingTotal} fichier(s) encore en cours d'envoi — patientez quelques secondes puis réessayez.`, 'error');
   return;
 }

 const savingIcon = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" style="animation:tplSpin .75s linear infinite"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>`;
 const btnPublish = document.querySelector('.btn-publish');
 const btnPublishIcon = document.querySelector('.btn-publish-icon');
 const btnSave = document.getElementById('btnSaveMain');
 if(btnPublish) { btnPublish.innerHTML = savingIcon+' <span class="btn-publish-text">Enregistrement...</span>'; btnPublish.disabled=true; btnPublish.style.opacity='.7'; btnPublish.style.cursor='wait'; btnPublish.style.pointerEvents='none'; }
 if(btnPublishIcon){ btnPublishIcon.innerHTML = savingIcon; btnPublishIcon.disabled=true; btnPublishIcon.style.opacity='.7'; btnPublishIcon.style.cursor='wait'; btnPublishIcon.style.pointerEvents='none'; }
 if(btnSave) { btnSave.innerHTML = savingIcon+' Enregistrement...'; btnSave.disabled=true; btnSave.style.opacity='.7'; btnSave.style.cursor='wait'; btnSave.style.pointerEvents='none'; }
 const btnPreviewTop = document.getElementById('btnPreviewTop');
 if(btnPreviewTop){ btnPreviewTop.style.opacity='.6'; btnPreviewTop.style.pointerEvents='none'; }

 try {
 const res = await fetch(BASE_PATH+'/api/utilisateur/portfolio/save',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)});
 const data = await res.json();

 if(silent && !data.success){ window.showToast(data.message || 'Modifications non enregistrées', 'error'); return false; }
 if(data.success){
 PF_LAST = sig; PF_SAVED_TPL = tplId;
 if (JSON.parse(sig).photo_data) PF_SENT_PHOTO = JSON.parse(sig).photo_data;
 if (!PORTFOLIO_ID && data.portfolio_id) {
  window.history.replaceState({}, '', BASE_PATH + '/utilisateur/portfolios?portfolio_id=' + data.portfolio_id);
  PORTFOLIO_ID = data.portfolio_id; // le portfolio vient d'être créé : les prochains clics doivent modifier, pas recréer
 }
 // Notifier des modifications restantes (plan gratuit) et mettre à jour
 // immédiatement le bandeau + l'état de blocage (sans reload)
 if(!silent && data.nb_modifs_restantes !== null && data.nb_modifs_restantes !== undefined){
 updatePfModifAlertZone(data.nb_modifs_restantes);
 if(data.nb_modifs_restantes === 0){
 showToast(' Vous avez utilisé toutes vos tentatives de modification. Passez à un plan payant.','error');
 } else if(data.nb_modifs_restantes <= 2){
 showToast(' Il vous reste ' + data.nb_modifs_restantes + ' modification(s) sur ce portfolio pour votre plan gratuit.','error');
 }
 }
 var _phOldSlug = PF_SLUG_JS;
 if (data.slug) PF_SLUG_JS = data.slug;
 // Met à jour, sans rechargement : la liste ici ET la page publique / aperçu ouverts dans d'autres onglets
 if (window.PH_LIVE) { PH_LIVE.refresh(); PH_LIVE.broadcast({kind:'portfolio', slug: data.slug || _phOldSlug, old: _phOldSlug}); }
 if (typeof data.plan_paid !== 'undefined') PF_EST_PUBLIE_JS = !!data.plan_paid;

 if (silent) { pfState('Enregistré'); return true; }
 if (previewAfter && !PF_EST_PUBLIE_JS) {
 showSaveModal(data.slug||slug, data.portfolio_id, data.plan_paid, data.template_changed||false);
 } else if (previewAfter) {
 const freshSlug = data.slug || PF_SLUG_JS || slug;
 let previewUrl;
 if (PF_EST_PUBLIE_JS && freshSlug) {
 // Portfolio déjà publié : on ouvre directement le vrai lien public
 previewUrl = BASE_PATH + '/portfolio/' + encodeURIComponent(freshSlug) + '?_=' + Date.now();
 } else {
 // Portfolio pas encore publié : aperçu privé réservé au propriétaire
 previewUrl = BASE_PATH + '/portfolio-preview/' + encodeURIComponent(freshSlug) + '?_=' + Date.now();
 }
 openInlinePreview(previewUrl, 'Voir mon portfolio');
 } else {
 showSaveModal(data.slug||slug, data.portfolio_id, data.plan_paid, data.template_changed||false);
 }
 } else if(data.template_mismatch){
 document.getElementById('upgradeTplName').textContent = '"'+data.template_name+'"';
 document.getElementById('upgradeTplPlanName').textContent = data.required_plan || 'Premium';
 document.getElementById('upgradeTplModal').classList.add('show');
 document.body.style.overflow = 'hidden';
 } else if(data.limit_reached){
 showToast(' '+data.message,'error');
 setTimeout(async ()=>{if(await customConfirm(data.message,{title:'Voulez-vous voir les abonnements disponibles ?',okText:'Voir les abonnements',danger:false})){window.location.href=BASE_PATH+'/utilisateur/abonnement';}},400);
 } else if(data.quota_exceeded){
 showToast(' '+data.message,'error');
 setTimeout(async ()=>{if(await customConfirm(data.message,{title:'Voulez-vous voir les abonnements disponibles ?',okText:'Voir les abonnements',danger:false})){window.location.href=BASE_PATH+'/utilisateur/abonnement';}},400);
 } else {
 showToast(' '+(data.message||'Erreur lors de la sauvegarde'),'error');
 }
 } catch(err){
 showToast(' Erreur réseau. Réessayez.','error');
 } finally {
 if(btnPublish) { btnPublish.disabled=false; btnPublish.style.opacity=''; btnPublish.style.cursor=''; btnPublish.style.pointerEvents=''; btnPublish.innerHTML=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v13a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg><span class="btn-publish-text">Enregistrer</span>`; }
 if(btnPublishIcon){ btnPublishIcon.disabled=false; btnPublishIcon.style.opacity=''; btnPublishIcon.style.cursor=''; btnPublishIcon.style.pointerEvents=''; btnPublishIcon.innerHTML=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v13a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>`; }
 if(btnSave) { btnSave.disabled=false; btnSave.style.opacity=''; btnSave.style.cursor=''; btnSave.style.pointerEvents=''; btnSave.innerHTML=`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Enregistrer les modifications`; }
 if(btnPreviewTop){ btnPreviewTop.style.opacity=''; btnPreviewTop.style.pointerEvents=''; }
 }
}

// Enregistrement automatique
let PF_LAST = '', PF_SENT_PHOTO = null, pfTimer = null, pfBusy = Promise.resolve();
let PF_SAVED_TPL = 0;
const PF_FREE_PLAN = <?= $user_plan_prix == 0 ? 'true' : 'false' ?>;
function pfState(t){ const n = document.getElementById('pfTbName'); if(n) n.parentNode.title = t; }
function pfSchedule(){ clearTimeout(pfTimer); pfTimer = setTimeout(pfRun, 2000); }
function pfRun(){
  clearTimeout(pfTimer); pfTimer = null;
  pfBusy = pfBusy.then(async function(){
    const sel = document.getElementById('selectedTemplateId'), id = parseInt(sel.value);
    if(PF_FREE_PLAN && PF_EST_PUBLIE_JS && PF_SAVED_TPL && id !== PF_SAVED_TPL && USER_TEMPLATE_IDS.includes(id)){
      const ok = await customConfirm('Changer de modèle annule le paiement de ce portfolio : il faudra payer à nouveau pour le publier. Continuer ?', {title:'Changer de modèle', okText:'Changer'});
      if(!ok){ sel.value = PF_SAVED_TPL; document.querySelectorAll('.template-item').forEach(function(t){ t.classList.toggle('selected', t.id === 'tpl-btn-' + PF_SAVED_TPL); }); }
    }
    return saveProfile(false, {silent:true});
  }).catch(function(){ return false; });
  return pfBusy;
}
window.addEventListener('load', function(){ setTimeout(function(){
  const form = document.querySelector('.dash-grid > :first-child'), sel = document.getElementById('selectedTemplateId');
  if(!form || !sel || !document.body.classList.contains('pf-editor-mode') || <?= $pfFormFrozen ? 'true' : 'false' ?>) return;
  PF_SAVED_TPL = PORTFOLIO_ID ? parseInt(sel.value) || 0 : 0;
  saveProfile(false, {silent:true, baseline:true});
  ['input','change','click','drop','touchend'].forEach(function(e){ form.addEventListener(e, pfSchedule); });
  new MutationObserver(pfSchedule).observe(form, {childList:true, subtree:true});
  document.addEventListener('click', function(e){ if(e.target.closest('.pfs-models, .pfs-tb-btn')) pfSchedule(); });
  document.addEventListener('visibilitychange', function(){ if(document.visibilityState === 'hidden' && pfTimer) pfRun(); });
  window.addEventListener('beforeunload', function(e){ if(pfTimer){ pfRun(); e.preventDefault(); e.returnValue = ''; } });
}, 800); });

// "Prévisualiser" (topbar) : enregistre automatiquement le formulaire en cours, puis ouvre l'aperçu
function voirLePortfolio(){
    // Si le quota de modifications gratuit est déjà épuisé, saveProfile(true)
    // échouerait systématiquement (limit_reached) et n'ouvrirait donc JAMAIS
    // l'aperçu — alors que le portfolio, lui, reste bel et bien publié et
    // accessible publiquement (la limite de modification ne dépublie rien).
    // On ouvre donc directement le vrai lien public existant dans ce cas,
    // sans tenter de re-sauvegarder au préalable.
    if (PORTFOLIO_ID && MODIF_LIMIT_REACHED && PF_EST_PUBLIE_JS && PF_SLUG_JS) {
        openInlinePreview(BASE_PATH + '/portfolio/' + encodeURIComponent(PF_SLUG_JS) + '?_=' + Date.now(), 'Voir mon portfolio');
        return;
    }
    clearTimeout(pfTimer); pfTimer = null;
    pfBusy = pfBusy.then(function(){ return saveProfile(true); }).catch(function(){ return false; }).then(function(ok){
        if (ok === false) return;   // le motif est déjà affiché
        if (!PORTFOLIO_ID || !PF_SLUG_JS) { window.showToast('Renseignez le prénom, le nom et le modèle pour voir le portfolio.', 'error'); return; }
        openInlinePreview(BASE_PATH + (PF_EST_PUBLIE_JS ? '/portfolio/' : '/portfolio-preview/') + encodeURIComponent(PF_SLUG_JS) + '?_=' + Date.now(), 'Voir mon portfolio');
    });
}

// 
// MODAL SUCCÈS
// Cas gérés :
// 1. Plan payant → publié directement
// 2. Plan gratuit, déjà publié,
// template NON changé → reste publié
// 3. Plan gratuit, déjà publié,
// template CHANGÉ → repaiement requis
// 4. Plan gratuit, pas encore publié → paiement initial requis
// 
function showSaveModal(slug, portfolioId, planPaid, templateChanged){
 const origin = window.location.origin;
 const portfolioUrl = origin + BASE_PATH + '/portfolio/' + slug;
 document.getElementById('saveModalSlugText').textContent = portfolioUrl;

 const icon = document.getElementById('saveModalIcon');
 const title = document.getElementById('saveModalTitle');
 const sub = document.getElementById('saveModalSub');
 const actions = document.getElementById('saveModalActions');
 const previewUrl = origin + BASE_PATH + '/portfolio-preview/' + slug;
 const payerUrl = BASE_PATH + '/utilisateur/payer/' + slug;

 if(planPaid){
 // CAS 1 & 2 : Publié (plan payant OU plan gratuit sans changement de template) 
 icon.className = 'save-modal-icon paid';
 title.textContent = 'Portfolio publié ! ';
 sub.textContent = 'Votre portfolio est en ligne et accessible à vos visiteurs. Partagez votre lien dès maintenant !';
 actions.innerHTML = `
 <button class="btn-get-link" onclick="openInlinePreview('${portfolioUrl}','Voir mon portfolio en ligne')"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Voir mon portfolio en ligne</button> <button class="btn-preview-link" onclick="navigator.clipboard&&navigator.clipboard.writeText('${portfolioUrl}').then(()=>showToast('Lien copié !'))"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg> Copier le lien
 </button> <button class="btn-close-sm" onclick="closeSaveModal()">Non, merci, continuer à éditer</button> `;
 } else if(!planPaid && templateChanged){
 // CAS 3 : Plan gratuit, template changé → repaiement requis 
 icon.className = 'save-modal-icon warning';
 icon.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>`;
 title.textContent = 'Modèle changé — Paiement requis ';
 sub.textContent = 'Votre portfolio a été mis à jour avec le nouveau modèle. Comme vous avez changé de template, un nouveau paiement est nécessaire pour republier votre portfolio.';
 actions.innerHTML = `
 <a href="${payerUrl}" class="btn-pay-link"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg> Payer mon portfolio
 </a> <button class="btn-preview-link" onclick="openInlinePreview('${previewUrl}','Prévisualiser avec le nouveau modèle')"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Prévisualiser avec le nouveau modèle</button> <button class="btn-close-sm" onclick="closeSaveModal()">Non, merci, continuer à éditer</button> `;
 } else {
 // CAS 4 : Plan gratuit, premier enregistrement sans publication 
 icon.className = 'save-modal-icon success';
 icon.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>`;
 title.textContent = 'Portfolio enregistré ! ';
 sub.textContent = 'Votre portfolio a été sauvegardé avec succès. Procédez au paiement pour le publier et le rendre accessible à vos visiteurs.';
 actions.innerHTML = `
 <a href="${payerUrl}" class="btn-get-link"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg> Payer mon portfolio
 </a> <button class="btn-preview-link" onclick="openInlinePreview('${previewUrl}','Prévisualiser mon portfolio')"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Prévisualiser mon portfolio</button> <button class="btn-close-sm" onclick="closeSaveModal()">Non, merci, continuer à éditer</button> `;
 }

 const overlay = document.getElementById('saveModal');
 overlay.classList.add('show');
 document.body.style.overflow = 'hidden';
 addSwipeClose(overlay, closeSaveModal);
}

function closeSaveModal(){
 document.getElementById('saveModal').classList.remove('show');
 document.body.style.overflow = '';
}
document.getElementById('saveModal').addEventListener('click', function(e){ if(e.target===this) closeSaveModal(); });

// TOAST
let toastTimer = null;
function showToast(msg, type='success'){
 const t = document.getElementById('toast');
 const icon = t.querySelector('svg');
 document.getElementById('toastMsg').textContent = msg;
 t.classList.remove('success', 'error');
 t.classList.add(type === 'error' ? 'error' : 'success');
 t.classList.add('show');
 clearTimeout(toastTimer);
 toastTimer = setTimeout(()=>t.classList.remove('show'), 3500);
}

// INIT
document.addEventListener('DOMContentLoaded', function(){
 const firstSelected = document.querySelector('.template-item.selected');
 if(firstSelected){
 const data = JSON.parse(firstSelected.dataset.tpl);
 document.getElementById('selectedTemplateId').value = data.id;
 pfUpdateSelectedSummary(data.name);
 // Toujours appliquer le thème (même si plan verrouillé) pour que l'aperçu soit coloré
 applyTemplateStyles(data);
 } else {
 const firstUserTpl = document.querySelector('.template-item:not(.locked)');
 if(firstUserTpl){
 firstUserTpl.classList.add('selected');
 const data = JSON.parse(firstUserTpl.dataset.tpl);
 document.getElementById('selectedTemplateId').value = data.id;
 pfUpdateSelectedSummary(data.name);
 applyTemplateStyles(data);
 } else {
 // Aucun template libre : prendre le premier disponible pour l'aperçu
 const anyTpl = document.querySelector('.template-item');
 if(anyTpl){
 const data = JSON.parse(anyTpl.dataset.tpl);
 document.getElementById('selectedTemplateId').value = data.id;
 pfUpdateSelectedSummary(data.name);
 applyTemplateStyles(data);
 }
 }
 }

 (initSections.pourquoi_moi ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('why',d):addDynItem('why',d));
 (initSections.formations ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('formation',d):addDynItem('formation',d));
 (initSections.experiences ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('experience',d):addDynItem('experience',d));
 (initSections.projets ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('projet',d):addDynItem('projet',d));
 (initSections.services ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('service',d):addDynItem('service',d));
 (initSections.formations_proposees ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('formationPropo',d):addDynItem('formationPropo',d));
 (initSections.competences ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('competence',d):addDynItem('competence',normalizeCompLangData(d)));
 (initSections.langues ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('langue',d):addDynItem('langue',normalizeCompLangData(d)));
 if(IS_PREMIUM_PLAN){
   (initSections.temoignages ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('temoignage',d):addDynItem('temoignage',d));
   (initSections.faq ||[]).forEach(d=>(d&&d.type==='titre')?addSepItem('faq',d):addDynItem('faq',d));
 }
 // Refresh sort hints after all items loaded
 setTimeout(()=>Object.keys(sectMapping).forEach(t=>updateSortHint(t)), 100);
 // Champs de titres de sections + boutons « titre de groupe » (ne doit jamais bloquer le reste du formulaire)
 try{ pfInitSectionTitlesUI(); }catch(e){ console.warn('titres de sections :', e); }
 try{ pfInitBlockOrderUI(); }catch(e){ console.warn('ordre des sections :', e); }

 // Re-render les sections dynamiques dans l'aperçu après le pré-remplissage
 ['why','formation','experience','projet','service','formationPropo'].forEach(t=>renderDynPreview(t));

 calcCompletion();
 updatePreview();
});

// 
// IA OpenRouter — Fonctions de pré-remplissage formulaire Portfolio
// 

function toggleAiPanel() {
 const body = document.getElementById('ai-import-body');
 const chev = document.getElementById('ai-panel-chevron');
 const visible = body.style.display !== 'none';
 body.style.display = visible ? 'none' : '';
 chev.textContent = visible ? '' : '';
}

function switchAiTab(tab) {
 document.getElementById('ai-tab-file').style.display = tab === 'file' ? '' : 'none';
 document.getElementById('ai-tab-text').style.display = tab === 'text' ? '' : 'none';
 document.getElementById('tab-btn-file').classList.toggle('active', tab === 'file');
 document.getElementById('tab-btn-text').classList.toggle('active', tab === 'text');
}

// Gestion multi-fichiers IA 
let aiSelectedFiles = [];

function renderAiFileList() {
  var list = document.getElementById('ai-file-list');
  if (!aiSelectedFiles.length) { list.style.display = 'none'; list.innerHTML = ''; return; }
  list.style.display = 'block';
  var icons = { pdf:'\ud83d\udcc4', docx:'\ud83d\udcdd', doc:'\ud83d\udcdd', jpg:'\ud83d\uddbc', jpeg:'\ud83d\uddbc', png:'\ud83d\uddbc', webp:'\ud83d\uddbc', txt:'\ud83d\udccb', md:'\ud83d\udccb' };
  list.innerHTML = aiSelectedFiles.map(function(f, i) {
    var ext = f.name.split('.').pop().toLowerCase();
    var ico = icons[ext] || '\ud83d\udcc1';
    var sz = f.size > 1048576 ? (f.size/1048576).toFixed(1)+' Mo' : (f.size/1024).toFixed(0)+' Ko';
    var btnStyle = 'flex-shrink:0;background:#ef4444;border:none;cursor:pointer;color:#fff;width:28px;height:28px;min-width:28px;border-radius:6px;padding:0;display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;';
    return '<div class="ai-file-chip">'
      + '<span style="font-size:1rem;flex-shrink:0;line-height:1;">' + ico + '</span>'
      + '<span style="font-weight:600;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + f.name + '</span>'
      + '<span style="color:#94a3b8;font-size:.75rem;flex-shrink:0;">' + sz + '</span>'
      + '<button type="button" class="ai-chip-remove" style="'+btnStyle+'" title="Retirer ce fichier" '
      + 'onclick="event.stopPropagation();event.preventDefault();window.removeAiFile(' + i + ');return false;">'
      + '<svg viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round" width="14" height="14"><line x1=\"18\" y1=\"6\" x2=\"6\" y2=\"18\"/><line x1=\"6\" y1=\"6\" x2=\"18\" y2=\"18\"/></svg></button>'
      + '</div>';
  }).join('');
}

window.removeAiFile = function(idx) {
 aiSelectedFiles.splice(idx, 1);
 renderAiFileList();
};

function handleAiFileSelect(input) {
 const files = Array.from(input.files || []);
 if (!files.length) return;
 files.forEach(f => {
 const dup = aiSelectedFiles.some(x => x.name === f.name && x.size === f.size);
 if (!dup) aiSelectedFiles.push(f);
 });
 input.value = '';
 renderAiFileList();
}

function handleAiDrop(e) {
 e.preventDefault();
 const zone = document.getElementById('ai-drop-zone');
 zone.style.borderColor = 'rgba(23,61,255,.4)';
 zone.style.background = 'rgba(23,61,255,.03)';
 const files = Array.from(e.dataTransfer.files);
 if (!files.length) return;
 const inp = document.getElementById('ai-file-input');
 const dt = new DataTransfer();
 files.forEach(f => dt.items.add(f));
 inp.files = dt.files;
 handleAiFileSelect(inp);
}

function clearAiFile() {
 aiSelectedFiles = [];
 document.getElementById('ai-file-input').value = '';
 renderAiFileList();
}

function showAiResult(msg, type) {
 const box = document.getElementById('ai-result-box');
 box.style.display = '';
 const colors = { success:'rgba(34,197,94,.12)', error:'rgba(239,68,68,.1)', info:'rgba(23,61,255,.1)' };
 const borders = { success:'rgba(34,197,94,.4)', error:'rgba(239,68,68,.3)', info:'rgba(23,61,255,.3)' };
 box.style.background = colors[type] || colors.info;
 box.style.border = '1px solid ' + (borders[type] || borders.info);
 box.style.borderRadius = '10px';
 box.style.padding = '14px';
 box.innerHTML = msg;
}

window.PF_DEFAULT_TEMPLATE_ID = <?= (int)$mackTemplateId ?>;
async function launchAiExtraction(formType) {
 const btn = document.getElementById('btn-ai-extract');
 const btnIcon = document.getElementById('ai-btn-icon');
 const btnText = document.getElementById('ai-btn-text');

 const activeTab = document.getElementById('ai-tab-text').style.display !== 'none' ? 'text' : 'file';
 const textInput = document.getElementById('ai-text-input').value.trim();

 if (activeTab === 'text' && !textInput) {
 showAiResult(' Veuillez coller du texte dans le champ.', 'error'); return;
 }
 if (activeTab === 'file' && !aiSelectedFiles.length) {
 showAiResult(' Veuillez sélectionner au moins un fichier.', 'error'); return;
 }

 btn.disabled = true;
 btnIcon.textContent = '';
 btnText.textContent = 'Analyse en cours…';
 const nb = aiSelectedFiles.length;
 showAiResult(' Nous analysons ' + (activeTab === 'file' ? (nb > 1 ? nb + ' fichiers' : 'votre fichier') : 'votre texte') + ', veuillez patienter…', 'info');

 try {
 const fd = new FormData();
 fd.append('form_type', formType);
 if (activeTab === 'text') {
 fd.append('text_input', textInput);
 } else {
 aiSelectedFiles.forEach(f => fd.append('files[]', f));
 }

 const AI_ERROR_FALLBACK_MSG = 'Une erreur est survenue lors de l\'analyse. Veuillez cliquer sur le bouton pour réessayer ou remplissez le formulaire manuellement.';

 const resp = await fetch('<?= BASE_PATH ?>/api/ai/extract', { method: 'POST', body: fd });
 if (resp.status === 429) { showAiResult(' Trop de demandes : patientez quelques minutes puis réessayez.', 'error'); return; }
 const rawText = await resp.text();
 let json;
 try { json = JSON.parse(rawText); } catch (parseErr) {
 console.error('[AI Extract] Réponse serveur invalide (HTTP '+resp.status+') :', rawText);
 showAiResult(' ' + AI_ERROR_FALLBACK_MSG, 'error');
 return;
 }

 if (!json.success) {
 console.error('[AI Extract] Échec de l\'extraction :', json.error || 'Erreur inconnue');
 // On affiche le message d'erreur précis renvoyé par le serveur (il explique
 // souvent la vraie cause : fichier illisible, quota IA, etc.) plutôt que
 // d'écraser systématiquement avec le message générique, qui masquait le
 // vrai problème et donnait l'impression que TOUTES les erreurs étaient
 // identiques.
 showAiResult(' ' + (json.error || AI_ERROR_FALLBACK_MSG), 'error');
 return;
 }

 fillPortfolioForm(json.data);
 const modelInfo = json.model_used ? ' <span style="font-size:.75rem;opacity:.7;">(via '+json.model_used.split('/').pop()+')</span>' : '';
 showAiResult('<strong>Formulaire pré-rempli avec succès !</strong>'+modelInfo+' Vérifiez et complétez si nécessaire.', 'success');

 // Après le pré-remplissage automatique, si aucun modèle n'est encore
 // choisi, on utilise le modèle Mack par défaut, puis on lance la
 // prévisualisation (elle échoue silencieusement — avec un message — si
 // un champ obligatoire manque encore).
 setTimeout(function() {
  const tplField = document.getElementById('selectedTemplateId');
  if (tplField && !parseInt(tplField.value || '0') && window.PF_DEFAULT_TEMPLATE_ID) {
   tplField.value = window.PF_DEFAULT_TEMPLATE_ID;
  }
  if (typeof voirLePortfolio === 'function') voirLePortfolio();
 }, 200);

 } catch (err) {
 console.error('[AI Extract] Erreur réseau :', err);
 showAiResult(' ' + AI_ERROR_FALLBACK_MSG, 'error');
 } finally {
 btn.disabled = false;
 btnIcon.textContent = '';
 btnText.textContent = 'Analyser & Pré-remplir automatiquement';
 }
}

function pSetVal(id, val) {
 const el = document.getElementById(id);
 if (el && val) {
 el.value = val;
 el.dispatchEvent(new Event('input', { bubbles: true }));
 }
}

function pfFormatDateForInput(raw) {
 if (!raw) return '';
 raw = String(raw).trim();
 if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;
 const dmy = raw.match(/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/);
 if (dmy) return `${dmy[3]}-${String(dmy[2]).padStart(2,'0')}-${String(dmy[1]).padStart(2,'0')}`;
 const ymd = raw.match(/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})$/);
 if (ymd) return `${ymd[1]}-${String(ymd[2]).padStart(2,'0')}-${String(ymd[3]).padStart(2,'0')}`;
 if (/^\d{4}-\d{2}$/.test(raw)) return `${raw}-01`;
 if (/^\d{4}$/.test(raw)) return `${raw}-01-01`;
 return ''; // format non reconnu — laisser vide plutôt que de casser le champ date
}

function fillPortfolioForm(d) {
 // Normaliser les variantes de noms de champs renvoyés par l'IA
 d.prenom = d.prenom || d.first_name || d.firstName || d.prénom || '';
 d.nom = d.nom || d.last_name || d.lastName || d.surname || d.family_name || '';
 d.titre = d.titre || d.title || d.poste || d.job_title || d.position || '';
 d.localisation = d.localisation || d.location || d.adresse || d.address || d.ville || d.city || '';
 d.bio = d.bio || d.profil || d.profil_resume || d.summary || d.resume || d.about || d.presentation || '';
 d.email = d.email || d.mail || d.courriel || '';
 d.telephone = d.telephone || d.phone || d.tel || d.mobile || d.téléphone || '';
 d.whatsapp = d.whatsapp || d.whatsApp || '';
 d.facebook = d.facebook || (d.reseaux && d.reseaux.facebook) || '';
 d.linkedin = d.linkedin || (d.reseaux && d.reseaux.linkedin) || '';
 d.instagram = d.instagram || (d.reseaux && d.reseaux.instagram) || '';

 if (!Array.isArray(d.experiences) || d.experiences.length === 0) {
 d.experiences = d.experience || d.work_experience || d.professional_experience || d.emplois || [];
 }
 if (!Array.isArray(d.projets) || d.projets.length === 0) {
 d.projets = d.projects || d.projet || [];
 }
 if (!Array.isArray(d.competences) || d.competences.length === 0) {
 d.competences = d.skills || d.competence || d.compétences || [];
 }
 if (!Array.isArray(d.langues) || d.langues.length === 0) {
 d.langues = d.languages || d.langue || [];
 }

 pSetVal('inp-firstname', d.prenom || '');
 pSetVal('inp-lastname', d.nom || '');
 pSetVal('inp-title', d.titre || '');
 pSetVal('inp-location', d.localisation || '');
 pSetVal('inp-bio', d.bio || '');
 pSetVal('inp-email', d.email || '');
 pSetVal('inp-whatsapp', d.whatsapp || '');
 pSetVal('inp-phone', d.telephone || '');
 pSetVal('inp-facebook', d.facebook || '');
 pSetVal('inp-linkedin', d.linkedin || '');
 pSetVal('inp-instagram', d.instagram || '');

 // Compétences — utiliser addDynItem
 if (Array.isArray(d.competences) && d.competences.length > 0) {
 d.competences.forEach(comp => {
 const nom = typeof comp === 'string' ? comp : (comp.nom || '');
 const niveau = typeof comp === 'string' ? '' : (comp.niveau || '');
 if (nom) addDynItem('competence', { nom, niveau });
 });
 updatePreview();
 }

 // Langues — utiliser addDynItem
 if (Array.isArray(d.langues) && d.langues.length > 0) {
 d.langues.forEach(lang => {
 const nom = typeof lang === 'string' ? lang : (lang.nom || '');
 const niveau = typeof lang === 'string' ? '' : (lang.niveau || '');
 if (nom) addDynItem('langue', { nom, niveau });
 });
 updatePreview();
 }

 // Projets — utiliser addDynItem si disponible
 if (Array.isArray(d.projets) && d.projets.length > 0) {
 const list = document.getElementById('projets-list');
 if (list) {
 list.innerHTML = '';
 d.projets.forEach(proj => {
 if (proj.titre || proj.description) {
 addDynItem('projet', {
 titre: proj.titre || '',
 description: proj.description || '',
 lien: proj.lien || '',
 technologies: proj.technologies || ''
 });
 }
 });
 }
 }

 // Expériences — utiliser addDynItem
 if (Array.isArray(d.experiences) && d.experiences.length > 0) {
 const expSect = document.getElementById('experienceSect');
 if (expSect) {
 expSect.innerHTML = '';
 // Réinitialiser le compteur pour ce type
 if (typeof dynCounters !== 'undefined') dynCounters.experience = 0;
 d.experiences.forEach(exp => {
 if (exp.lieu || exp.date_debut) {
 addDynItem('experience', {
 lieu: exp.lieu || exp.entreprise || exp.company || exp.poste || '',
 date_debut: pfFormatDateForInput(exp.date_debut || exp.start || ''),
 date_fin: pfFormatDateForInput(exp.date_fin || exp.end || ''),
 duree: exp.duree || '',
 attestation: exp.attestation || ''
 });
 }
 });
 if (typeof renderDynPreview === 'function') renderDynPreview('experience');
 }
 }

 // Regénérer l'aperçu
 if (typeof calcCompletion === 'function') calcCompletion();
 if (typeof updatePreview === 'function') updatePreview();
 ['projet','competence','langue','experience'].forEach(t => {
 if (typeof renderDynPreview === 'function') renderDynPreview(t);
 });

 // Scroll vers le début du formulaire
 const el = document.getElementById('inp-firstname');
 if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
</script>
<script>
// Polling notifications (toutes les 3s) 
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

// ── INLINE PREVIEW MODAL ─────────────────────────────────────
function openInlinePreview(url, title) {
  var overlay = document.getElementById('inlinePreviewModal');
  var frame   = document.getElementById('inlinePreviewFrame');
  var tabBtn  = document.getElementById('inlinePreviewNewTab');
  var titleEl = document.getElementById('inlinePreviewTitle');
  if (!overlay || !frame) return;
  if (titleEl) titleEl.textContent = title || 'Aperçu';
  if (tabBtn)  tabBtn.href = url;
  // Force toujours un rechargement complet de l'iframe (même si l'URL est
  // identique à la précédente) afin de ne jamais afficher un contenu périmé.
  frame.src = 'about:blank';
  requestAnimationFrame(() => { frame.src = url; });
  overlay.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeInlinePreview() {
  var overlay = document.getElementById('inlinePreviewModal');
  var frame   = document.getElementById('inlinePreviewFrame');
  if (overlay) overlay.classList.remove('open');
  if (frame)   frame.src = '';
  document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') { closeInlinePreview(); closeTemplateModal(); }
});
var _ip = document.getElementById('inlinePreviewModal');
if (_ip) _ip.addEventListener('click', function(e){ if (e.target === this) closeInlinePreview(); });


</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<!-- IMPORT (D-051) : comme l'éditeur de CV, une carte « Gagnez du temps » et un bouton ; le formulaire d'import d'origine
     (#ai-import-body, ses onglets, l'analyse) est déplacé tel quel dans une fenêtre : ses identifiants et ses fonctions ne changent pas. -->
<style>
#ai-import-panel.pfi-card{border:0!important;background:none!important;padding:0!important}
.pfi-pick{display:flex;align-items:center;gap:10px;width:100%;min-height:56px;padding:8px 40px 8px 12px;position:relative;border:1.5px solid #173dff;border-radius:10px;background:#fff;color:#1230d6;font:inherit;font-size:.9rem;font-weight:600;text-align:left;cursor:pointer;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.pfi-pick>svg{width:34px;height:34px;padding:7px;box-sizing:border-box;border-radius:8px;background:rgba(23,61,255,.1);color:#173dff;flex:0 0 34px}
.pfi-pick::after{content:"";position:absolute;right:14px;top:50%;width:9px;height:9px;margin-top:-6px;border:solid #173dff;border-width:0 2px 2px 0;transform:rotate(-45deg)}
.pfi-pick:hover{background:#eef2ff}
html[data-theme="dark"] .pfi-pick{background:#000;color:#e5e7eb;border-color:rgba(255,255,255,.14)}
#ai-import-panel.pfi-card>.panel-header{display:none!important}
.pfi-top{display:flex;gap:12px;align-items:flex-start}
.pfi-ic{width:36px;height:36px;border-radius:10px;background:#173dff;color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.pfi-t{font-size:1rem;font-weight:600;color:var(--text,#111);margin:0 0 2px}
.pfi-s{font-size:.86rem;color:var(--text-2,#555);margin:0;line-height:1.5}
.pfi-box{margin-top:14px;border:1px dashed rgba(23,61,255,.35);border-radius:12px;padding:12px 14px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.pfi-box-tx{flex:1;min-width:200px;font-size:.86rem;color:var(--text-2,#555)}.pfi-box-tx b{display:block;color:var(--text,#111);font-weight:600;margin-bottom:2px}
.pfi-btn{display:inline-flex;align-items:center;gap:8px;background:#173dff;color:#fff;border:0;border-radius:8px;padding:10px 16px;font:inherit;font-size:.9rem;font-weight:600;cursor:pointer}
.pfi-btn:hover{filter:brightness(1.07)}
.pfi-ov{position:fixed;inset:0;z-index:9000;background:rgba(10,12,20,.55);display:flex;align-items:center;justify-content:center;padding:16px}
.pfi-ov[hidden]{display:none}
.pfi-dlg{width:min(680px,100%);max-height:calc(100vh - 32px);overflow:auto;background:var(--surface,#fff);border:1px solid var(--border-card,#e5e7eb);border-radius:14px;padding:20px 22px;box-shadow:0 20px 50px rgba(0,0,0,.3)}
.pfi-dlg-h{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:6px}
.pfi-dlg-h h2{font-size:1.05rem;font-weight:600;margin:0;color:var(--text,#111)}
.pfi-x{width:34px;height:34px;border-radius:8px;border:1px solid var(--border-card,#e5e7eb);background:transparent;color:var(--text,#111);font-size:1.2rem;cursor:pointer;line-height:1}
.pfi-dlg #ai-import-body{display:block!important;padding-top:10px!important}
</style>
<script>
(function () {
  function poser() {
    var panel = document.getElementById('ai-import-panel'), body = document.getElementById('ai-import-body');
    if (!panel || !body || panel.classList.contains('pfi-card')) return;
    panel.classList.add('pfi-card');
    var carte = document.createElement('div');
    carte.innerHTML = '<button type="button" class="pfi-pick" data-pfi-open aria-haspopup="dialog"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg><span>Importer mes documents</span></button>';
    panel.appendChild(carte);
    var ov = document.createElement('div');
    ov.className = 'pfi-ov'; ov.hidden = true;
    ov.innerHTML = '<div class="pfi-dlg" role="dialog" aria-modal="true" aria-labelledby="pfiT"><div class="pfi-dlg-h"><h2 id="pfiT">Remplir mon portfolio à partir de mes documents</h2><button type="button" class="pfi-x" data-pfi-close aria-label="Fermer">×</button></div></div>';
    ov.firstChild.appendChild(body);                 // le formulaire d'import d'origine, avec ses identifiants et ses écouteurs
    document.body.appendChild(ov);
    function ouvrir() { ov.hidden = false; var b = ov.querySelector('button, input, textarea'); if (b) b.focus(); }
    function fermer() { ov.hidden = true; }
    carte.querySelector('[data-pfi-open]').addEventListener('click', ouvrir);
    ov.addEventListener('click', function (e) { if (e.target === ov || e.target.closest('[data-pfi-close]')) fermer(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !ov.hidden) fermer(); });
    // formulaire pré-rempli : la fenêtre se ferme d'elle-même (message de réussite affiché par showAiResult)
    if (typeof window.showAiResult === 'function') {
      var orig = window.showAiResult;
      window.showAiResult = function (html, type) { var r = orig.apply(this, arguments); if (type === 'success') setTimeout(fermer, 1200); return r; };
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', poser); else poser();
})();
</script>
<?php
// Comme dans l'éditeur de CV : l'IA est proposée seulement si elle est configurée ET incluse dans le plan.
$pfIaActive = app(\App\Services\Ai\AiTextService::class)->isConfigured()
    && \App\Services\Billing\PlanDroits::pour(auth()->user())['ia'];
?>
<script>window.PH_PF_IA = <?= $pfIaActive ? 'true' : 'false' ?>;</script>
<?php if (! $pfIaActive): ?><style>#ai-import-panel,#ai-import-body{display:none!important}</style><?php endif; ?>
<?php if (! $pfEditorMode): ?><script>window.PH_PFL = { base: <?= json_encode(rtrim((string) BASE_PATH, '/')) ?>, csrf: <?= json_encode(csrf_token()) ?> };</script>
<script src="<?= BASE_PATH ?>/js/portfolio-list.js?v=<?= @filemtime(public_path('js/portfolio-list.js')) ?>"></script><?php endif; ?>
<?php if ($pfEditorMode): ?>
<!-- D-052 : éditeur de portfolio disposé comme l'éditeur de CV (menus ⋮ des sections, aperçu en direct à droite) -->
<style>
/* comme l'éditeur de CV : sans barre latérale, flèche « Portfolios » en haut à gauche (ordinateur) */
/* Barre du haut de l'éditeur du portfolio : Annuler / Rétablir et langue (21/12/2026, D-055) */
.pfs-tb-group{display:inline-flex;border:1px solid var(--border-card,#e5e7eb);border-radius:8px;overflow:hidden}
.pfs-tb-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;min-width:38px;padding:0 10px;border:0;background:transparent;color:var(--text,#1a1a2c);font:inherit;font-size:.85rem;font-weight:600;cursor:pointer}
.pfs-tb-group .pfs-tb-btn+.pfs-tb-btn{border-left:1px solid var(--border-card,#e5e7eb)}
.pfs-tb-btn svg{width:18px;height:18px}
.pfs-tb-group{border-color:rgba(23,61,255,.3);border-radius:9px}
.pfs-tb-group .pfs-tb-btn{width:40px;height:38px;min-width:0;padding:0}
.pfs-tb-group .pfs-tb-btn+.pfs-tb-btn{border-left-color:rgba(23,61,255,.3)!important}
.pfs-tb-group .pfs-tb-btn:hover:not(:disabled){background:#eef2ff;color:#173dff}
@media(max-width:1024px){.pfs-tb-group .pfs-tb-btn{width:32px;height:36px}.pfs-tb-group .pfs-tb-btn svg{width:17px;height:17px}}
.pfs-tb-btn:hover:not(:disabled){background:rgba(127,127,127,.1)}
.pfs-tb-btn:disabled{opacity:.35;cursor:default}
.pfs-lang{position:relative}
.pfs-lang-btn{border:1px solid var(--border-card,#e5e7eb);border-radius:8px}
.pfs-lang-menu{position:absolute;top:calc(100% + 6px);right:0;z-index:300;width:220px;padding:6px;border:1px solid var(--border-card,#e5e7eb);border-radius:10px;background:var(--bg-card,#fff);box-shadow:0 12px 32px rgba(0,0,0,.18)}
.pfs-lang-note{padding:6px 8px 8px;font-size:.76rem;color:var(--text-2,#6b7280);border-bottom:1px solid var(--border-card,#e5e7eb);margin-bottom:4px}
.pfs-lang-item{display:flex;align-items:center;gap:10px;padding:7px 8px;border-radius:6px;font-size:.86rem;color:var(--text-2,#6b7280)}
.pfs-lang-item b{width:24px;font-size:.74rem;color:var(--text-2,#6b7280)}
.pfs-lang-item.is-on{color:var(--text,#1a1a2c);background:rgba(23,61,255,.08)}
.pfs-lang-item.is-on b{color:#173dff}
.pf-tb-back,.pf-tb-center{display:none}
@media(min-width:1025px){
 body.pf-editor-mode .phs,body.pf-editor-mode .phs-bar,body.pf-editor-mode .phs-sheet,body.pf-editor-mode .phs-scrim,body.pf-editor-mode .phs-fab,body.pf-editor-mode .sidebar{display:none!important}
 body.pf-editor-mode .main{margin-left:0!important}
 body.pf-editor-mode .topbar{left:0!important;right:0!important;width:auto;gap:14px;justify-content:flex-start}
 body.pf-editor-mode .topbar-right{margin-left:auto}
 body.pf-editor-mode .topbar-left{display:none}   /* comme le CV : flèche « Portfolio » à gauche, nom du portfolio au centre */
 body.pf-editor-mode .pf-tb-center{position:absolute;left:50%;transform:translateX(-50%);max-width:40%;display:flex;align-items:center;font-weight:600;font-size:.95rem;color:var(--text,#1a1a2c)}
 body.pf-editor-mode .pf-tb-center span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
 body.pf-editor-mode .pf-tb-back{display:inline-flex;align-items:center;gap:10px;height:38px;padding:0 14px;border:1px solid rgba(23,61,255,.3);border-radius:9px;color:var(--text,#1a1a2c);font-weight:600;font-size:.9rem;text-decoration:none;flex:0 0 auto}
 body.pf-editor-mode .pf-tb-back:hover{background:rgba(23,61,255,.08);color:#173dff}
 body.pf-editor-mode .pf-tb-back svg{width:18px;height:18px}
 /* Barre du haut comme le CV (21/12/2026, D-055) : plus de « Prévisualiser » (l'aperçu est en direct), Annuler / Rétablir, langue */
 body.pf-editor-mode #btnPreviewTop,body.pf-editor-mode #notifBtn{display:none!important}
}
.pfs-title{flex-wrap:nowrap}
/* titre de section FIXE en haut jusqu'à la fin de la section (comme le CV) ; overflow:clip ne casse pas position:sticky */
body.pf-editor-mode .panel{overflow:clip}
@supports not (overflow:clip){body.pf-editor-mode .panel{overflow:visible}}
body.pf-editor-mode .section-block-title.pfs-title{position:sticky;top:var(--header-h,64px);z-index:6;margin-left:-24px;margin-right:-24px;padding:10px 24px;background:var(--bg-card);border-bottom:1px solid transparent;transition:border-color .15s,box-shadow .15s}
body.pf-editor-mode .section-block-title.pfs-title.is-stuck{border-bottom-color:var(--border-card,#e5e7eb);box-shadow:0 6px 14px -8px rgba(15,23,42,.35)}
@media(min-width:1100px){body.pfs-split .section-block-title.pfs-title{top:-22px}}
.pfs-sentinel{display:block;height:0}.pfs-title .pf-mv{display:none!important}
.st-box>.st-toggle{display:none}.st-box{margin:0}.st-box.pfs-open .st-panel,.st-box.open .st-panel{margin-bottom:14px}
.pfs-tools{margin-left:auto;display:inline-flex;align-items:center;gap:6px;flex:0 0 auto}
.pfs-btn{width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;border:1px solid var(--border-card,#e5e7eb);border-radius:8px;background:transparent;color:var(--text,#111);cursor:pointer}
.pfs-btn:hover{border-color:var(--primary,#173dff);color:var(--primary,#173dff)}
.pfs-btn:focus-visible{outline:2px solid var(--primary,#173dff);outline-offset:2px}
.pfs-fold svg{transition:transform .15s}.pfs-closed .pfs-fold svg{transform:rotate(180deg)}
.pfs-hidden{display:none!important}
.pfs-menu{position:fixed;z-index:10050;min-width:230px;padding:6px;border:1px solid var(--border-card,#e5e7eb);border-radius:10px;background:var(--bg-card,#fff);box-shadow:0 18px 44px rgba(0,0,0,.25)}
.pfs-menu[hidden]{display:none}
.pfs-mi{display:flex;align-items:center;width:100%;height:40px;padding:0 12px;border:0;border-radius:8px;background:transparent;color:var(--text,#111);font:inherit;font-size:.9rem;font-weight:500;text-align:left;cursor:pointer}
.pfs-mi:hover:not([disabled]),.pfs-mi:focus-visible{outline:none;background:rgba(23,61,255,.1)}
.pfs-mi[disabled]{opacity:.45;cursor:default}
.pfs-sep{height:1px;margin:4px 6px;background:var(--border-card,#e5e7eb)}
/* comme l'éditeur de CV (cv-studio.css) : la page ne défile pas ; barre du haut et aperçu fixes, seul le formulaire défile dans sa colonne */
@media(min-width:1100px){
 /* La page elle-même ne défile pas : seul le formulaire défile, comme sur le CV */
 html:has(body.pfs-split),body.pfs-split{height:100%;min-height:0;overflow:hidden}
 body.pfs-split .main{box-sizing:border-box;height:100vh;height:100dvh;min-height:0;overflow:hidden;overflow:clip}
 body.pfs-split .dash-grid{grid-template-rows:minmax(0,1fr)}
 body.pfs-split .content{padding:0;flex:1;min-height:0;display:flex;flex-direction:column;overflow:hidden}
 body.pfs-split .content>:not(.dash-grid){flex:0 0 auto}
 body.pfs-split .content>:not(.dash-grid):not(:empty){margin:12px 28px 0}
 body.pfs-split .dash-grid{flex:1;min-height:0;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:0;align-items:stretch;margin:0}
 body.pfs-split .dash-grid>:first-child{height:100%;min-height:0;overflow-y:auto;overscroll-behavior:contain;padding:22px 28px 48px}
 .pfs-pane{position:relative;height:100%;min-height:0;display:flex;flex-direction:column;overflow:hidden;background:var(--bg-card,#fff);border-left:1px solid var(--border-card,#e5e7eb)}
}
.pfs-pane-h{display:flex;align-items:center;gap:8px;padding:10px 12px 10px 16px;border-bottom:1px solid var(--border-card,#e5e7eb);font-size:.9rem}
.pfs-pane-s{font-size:.78rem;color:var(--text-3,#8b8fa8);margin-right:auto}
/* plus de boutons en bas du formulaire : « Prévisualiser » et « Enregistrer » sont en haut, comme pour le CV */
body.pf-editor-mode .form-actions{display:none!important}
.pfs-off{display:none!important}
/* barre sous l'aperçu (comme le CV) : « Modèles » + modèle choisi + adresse du site */
.pfs-bar{display:flex;align-items:center;gap:10px;padding:8px 12px;border-top:1px solid var(--border-card,#e5e7eb);background:var(--bg-card,#fff);flex:0 0 auto}
.pfs-models-btn{display:inline-flex;align-items:center;gap:8px;height:36px;padding:0 14px;border:1px solid rgba(23,61,255,.3);border-radius:9px;background:transparent;color:var(--text,#1a1a2c);font:inherit;font-size:.86rem;font-weight:600;cursor:pointer}
.pfs-models-btn:hover,.pfs-models-btn[aria-expanded="true"]{background:rgba(23,61,255,.08);color:#173dff}
.pfs-models-cur{font-size:.8rem;color:var(--text-2,#6b7280);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pfs-bar .pfs-url{margin-left:auto;background:transparent;padding:0;min-width:0;overflow:hidden;white-space:nowrap}
.pfs-models{position:absolute;left:12px;right:12px;bottom:60px;z-index:20;padding:14px;border:1px solid var(--border-card,#e5e7eb);border-radius:12px;background:var(--bg-card,#fff);box-shadow:0 18px 44px rgba(0,0,0,.28)}
.pfs-models[hidden]{display:none}
.pfs-models-h{display:flex;align-items:baseline;gap:10px;margin-bottom:10px;font-size:.92rem}
.pfs-models-h span{font-size:.78rem;color:var(--text-3,#8b8fa8)}
.pfs-models-list{display:flex;gap:12px;overflow-x:auto;padding:4px 2px 8px;scroll-snap-type:x proximity}
.pfs-models-list .template-item{flex:0 0 150px;scroll-snap-align:start}
.pfs-models-list .template-item:focus-visible{outline:2px solid #173dff;outline-offset:2px}
.pfs-stage{position:relative;flex:1;overflow:hidden;background:#e9ebef}
.pfs-stage iframe{position:absolute;top:0;left:0;border:0;transform-origin:0 0;background:#fff;visibility:hidden}
.pfs-stage iframe.is-front{visibility:visible}
.pfs-stage.is-empty iframe{visibility:hidden}
.pfs-stage.is-loading::after{content:"";position:absolute;top:10px;right:10px;width:16px;height:16px;border-radius:50%;border:2px solid rgba(23,61,255,.25);border-top-color:#173dff;animation:pfsSpin .8s linear infinite}
@keyframes pfsSpin{to{transform:rotate(360deg)}}
.pfs-empty{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;padding:24px;text-align:center;font-size:.9rem;color:#5b6070}
.pfs-empty[hidden]{display:none}
.pfs-stage.is-mobile iframe{border-radius:18px;box-shadow:0 10px 30px rgba(0,0,0,.25)}
.pfs-dev{display:inline-flex;gap:2px;padding:2px;border:1px solid var(--border-card,#e5e7eb);border-radius:8px}
.pfs-dev button{height:28px;padding:0 10px;border:0;border-radius:6px;background:transparent;color:var(--text-2,#6b7280);font:inherit;font-size:.78rem;font-weight:600;cursor:pointer}
.pfs-dev button[aria-pressed="true"]{background:#173dff;color:#fff}
</style>
<style>
body.pf-editor-mode #btnPreviewTop,body.pf-editor-mode .btn-publish,body.pf-editor-mode .btn-publish-icon{display:none!important}
.pfs-view-btn{height:36px;padding:0 14px;border:0;border-radius:9px;background:#173dff;color:#fff;font:inherit;font-size:.86rem;font-weight:600;cursor:pointer;white-space:nowrap}
.pfs-dock{position:fixed;right:12px;bottom:calc(12px + env(safe-area-inset-bottom,0px));z-index:60}
.pfs-dock .pfs-bar{border:0;padding:0;background:none;gap:8px}
.pfs-dock .pfs-models-cur,.pfs-dock .pfs-url{display:none}
.pfs-dock .pfs-models-btn,.pfs-dock .pfs-view-btn{height:44px;min-width:120px;justify-content:center;background:#173dff;color:#fff}
.pfs-dock .pfs-models{position:fixed;left:8px;right:8px;bottom:calc(68px + env(safe-area-inset-bottom,0px));max-height:60vh;overflow-y:auto}
/* Téléphone et tablette, comme le CV : « Modèles » en bas à gauche, « Voir le portfolio » en bas à droite */
.pfs-dock{left:12px;z-index:900}
.pfs-dock .pfs-bar{justify-content:space-between}
.pfs-dock .pfs-models-btn svg{display:none}
html.phs-typing .pfs-dock{display:none}
/* Écran « Aperçu » sur téléphone et tablette */
body.pfs-mob .pfs-pane{display:none}
body.pfs-mob.pfs-mob-open{overflow:hidden}
body.pfs-mob.pfs-mob-open .pfs-pane{display:flex;flex-direction:column;position:fixed;inset:0;z-index:1500;height:100vh;height:100dvh;background:var(--bg-card,#fff)}
body.pfs-mob-open .pfs-dock,body.pfs-mob-open .phs-bar,body.pfs-mob-open .phs-fab{display:none!important}
.pfs-mhead{display:flex;align-items:center;gap:10px;flex:0 0 auto;padding:calc(8px + env(safe-area-inset-top,0px)) 10px 8px;border-bottom:1px solid var(--border-card,#e5e7eb)}
.pfs-mhead b{flex:1}
.pfs-mback,.pfs-msave{height:38px;min-width:38px;padding:0 12px;border:1px solid var(--border-card,#e5e7eb);border-radius:10px;background:transparent;color:var(--text,#111827);font:inherit;font-weight:600;cursor:pointer}
.pfs-msave{border:0;background:#173dff;color:#fff}
body.pfs-mob .pfs-pane-h b,body.pfs-mob .pfs-pane-s,body.pfs-mob .pfs-full,body.pfs-mob .pfs-pane .pfs-url,body.pfs-mob .pfs-pane .pfs-models-cur{display:none}
body.pfs-mob .pfs-pane-h{justify-content:center}
body.pfs-mob .pfs-pane>.pfs-bar{justify-content:center;padding-bottom:calc(8px + env(safe-area-inset-bottom,0px))}
body.pfs-mob .pfs-pane>.pfs-bar .pfs-models-btn{flex:1;justify-content:center;height:44px}
body.pfs-mob .pfs-models,body.pfs-mob .pfs-secs{bottom:calc(64px + env(safe-area-inset-bottom,0px));max-height:60%;overflow-y:auto}
.pfs-secs{position:absolute;left:12px;right:12px;z-index:20;padding:14px;border:1px solid var(--border-card,#e5e7eb);border-radius:12px;background:var(--bg-card,#fff);box-shadow:0 18px 44px rgba(0,0,0,.28)}
.pfs-secs[hidden]{display:none}
.pfs-sl{display:flex;align-items:center;gap:6px;padding:6px 0;border-bottom:1px solid var(--border-card,#e5e7eb)}
.pfs-sl span{flex:1;min-width:0;font-size:.9rem}
.pfs-sl button{width:38px;height:38px;border:1px solid var(--border-card,#e5e7eb);border-radius:8px;background:transparent;color:var(--text,#111827);cursor:pointer}
.pfs-sl button:disabled{opacity:.35}
@media(max-width:1024px){
 body.pf-editor-mode .phs-fab{display:none!important}
 body.pf-editor-mode .topbar{left:0!important;right:0!important;width:auto;gap:8px}
 body.pf-editor-mode .topbar-left,body.pf-editor-mode #notifBtn{display:none!important}
 body.pf-editor-mode .pf-tb-back{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;flex:0 0 auto;border:1px solid rgba(23,61,255,.3);border-radius:9px;color:var(--text,#1a1a2c)}
 body.pf-editor-mode .pf-tb-back svg{width:18px;height:18px}
 body.pf-editor-mode .pf-tb-back span{display:none}
 body.pf-editor-mode .topbar-right{margin-left:auto}
}
@media(max-width:1099px){body.pf-editor-mode .content{padding-bottom:84px}}
@media(max-width:768px){body.pf-editor-mode{--header-h:56px}}
@media(max-width:600px){body.pf-editor-mode .section-block-title.pfs-title{margin-left:-12px;margin-right:-12px;padding-left:12px;padding-right:12px}}
/* Téléphone : « Retour » écrit sous la flèche du formulaire, comme le CV */
@media (max-width:1024px){
 html body.pf-editor-mode .topbar a.pf-tb-back{display:inline-flex;flex-direction:column;justify-content:center;align-items:center;gap:2px;flex:0 0 auto;width:auto;min-width:40px;height:44px;padding:0 3px;text-decoration:none}
 html body.pf-editor-mode .topbar a.pf-tb-back::after{content:"Retour";font-size:.6rem;font-weight:600;line-height:1;white-space:nowrap}
}
@media (max-width:359px){html body.pf-editor-mode .topbar a.pf-tb-back{min-width:34px;padding:0 2px}html body.pf-editor-mode .topbar a.pf-tb-back::after{font-size:.52rem}}
</style>
<style>
@media (min-width:1100px){
 html:has(body.pfs-split), html body.pfs-split{height:100%!important;min-height:0!important;overflow:hidden!important}
 html body.pfs-split .main{position:fixed!important;top:0;right:0;bottom:0;left:0;margin:0!important;height:auto!important;min-height:0!important;overflow:hidden!important;overflow:clip!important}
 html body.pfs-split .content, html body.pfs-split .dash-grid{overflow:hidden!important;overflow:clip!important}
}
</style>
<style>
/* Croix de suppression toujours visible sur les images et les videos */
body .media-thumb-remove,body .vp-remove{width:26px;height:26px;padding:0;background:#dc2626;color:#fff;border:2px solid #fff;opacity:1}
</style>
<style>
@media (min-width:1100px){
 body .pfs-undo,body .pfs-redo,body .pfs-lang-btn{width:auto!important;min-width:0;display:inline-flex!important;align-items:center;gap:6px;padding-left:12px!important;padding-right:12px!important;white-space:nowrap}
 body .pfs-undo::after{content:"Annuler"}
 body .pfs-redo::after{content:"Rétablir"}
 body .pfs-lang-btn::after{content:"Traduction";order:1}
 body .pfs-lang-btn>:not(svg:first-child){order:2}
 body .pfs-undo::after,body .pfs-redo::after,body .pfs-lang-btn::after{font-size:.84rem;font-weight:600;line-height:1}
}
</style>
<style>
@media (max-width:1099px){
 body .pfs-undo,body .pfs-redo{width:auto!important;min-width:48px!important;height:44px!important;padding:0 2px!important;display:inline-flex!important;flex-direction:column;align-items:center;justify-content:center;gap:2px}
 body .pfs-lang-btn{width:auto!important;min-width:58px!important;height:44px!important;padding:0 4px!important;display:inline-grid!important;grid-template-columns:auto auto;align-content:center;justify-content:center;align-items:center;column-gap:3px;row-gap:2px}
 body .pfs-undo::after{content:"Annuler"}
 body .pfs-redo::after{content:"Rétablir"}
 body .pfs-lang-btn::after{content:"Traduction";grid-column:1 / -1;text-align:center}
 body .pfs-lang-btn>svg:not(:first-child){display:none!important}
 body .pfs-undo::after,body .pfs-redo::after,body .pfs-lang-btn::after{font-size:.6rem;font-weight:600;line-height:1;white-space:nowrap}
}
</style>
<script>window.PH_PFS = { base: <?= json_encode(rtrim((string) BASE_PATH, '/')) ?> };</script>
<style>
/* Fenêtres sur téléphone : hauteur réelle de l'écran (dvh, barres du navigateur comprises) pour que les boutons du bas restent visibles */
.tpl-modal{height:100vh;height:100dvh;max-height:100vh;max-height:100dvh}
.tpl-modal-bar{padding-bottom:calc(8px + env(safe-area-inset-bottom,0px))}
.save-modal,.upgrade-tpl-modal{box-sizing:border-box;max-height:calc(100vh - 16px);max-height:calc(100dvh - 16px);overflow-y:auto;-webkit-overflow-scrolling:touch}
@media(max-width:640px){
 .save-modal,.upgrade-tpl-modal{padding-bottom:calc(24px + env(safe-area-inset-bottom,0px))}
}
@media(max-width:600px){
 .tpl-modal{height:94vh;height:94dvh;max-height:94dvh;align-self:flex-end}
}
</style>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-portfolio-texte.css?v=<?= @filemtime(public_path('css/ph-portfolio-texte.css')) ?>">
<script>window.PH_PF_RICHES = <?= json_encode(pfRichesNettoyer($portfolio['textes_riches'] ?? null), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= BASE_PATH ?>/js/ph-portfolio-texte.js?v=<?= @filemtime(public_path('js/ph-portfolio-texte.js')) ?>" defer></script>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/portfolio-editor-design.css?v=<?= @filemtime(public_path('css/portfolio-editor-design.css')) ?>">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/portfolio-editor-formulaire.css?v=<?= @filemtime(public_path('css/portfolio-editor-formulaire.css')) ?>">
<script>window.PH_PF_DESIGN = <?= json_encode(\App\Support\Portfolio\PortfolioDesign::editorConfig(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= BASE_PATH ?>/js/portfolio-editor-studio.js?v=<?= @filemtime(public_path('js/portfolio-editor-studio.js')) ?>" defer></script>
<script src="<?= BASE_PATH ?>/js/portfolio-editor-design.js?v=<?= @filemtime(public_path('js/portfolio-editor-design.js')) ?>" defer></script>
<script src="<?= BASE_PATH ?>/js/portfolio-editor-formulaire.js?v=<?= @filemtime(public_path('js/portfolio-editor-formulaire.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html><style>
/* Téléphone : pas de trou après la flèche de retour */
@media (max-width:1099px){
 body.pf-editor-mode .topbar .topbar-right{flex:1 1 0;min-width:0;justify-content:space-between;margin-left:6px}
}
</style>
<style>
/* Aperçu sur téléphone : « Retour » sous la flèche */
.pfs-mhead .pfs-mback{display:inline-flex;flex-direction:column;align-items:center;justify-content:center;height:44px;min-width:48px;padding:0 6px;line-height:1;font-size:1.1rem}
.pfs-mhead .pfs-mback::after{content:"Retour";font-size:.6rem;font-weight:600;line-height:1;white-space:nowrap}
html body .pfs-mhead button.pfs-mback{display:inline-flex;flex-direction:column;justify-content:center;align-items:center;gap:2px;flex:0 0 auto;width:auto;min-width:40px;height:44px;padding:0 3px;border-radius:9px;border:1px solid rgba(23,61,255,.3)}
html body .pfs-mhead button.pfs-mback svg{width:18px;height:18px}
@media (max-width:359px){html body .pfs-mhead button.pfs-mback{min-width:34px;padding:0 2px}html body .pfs-mhead button.pfs-mback::after{font-size:.52rem}}
</style>
