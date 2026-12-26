<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?= $cvId > 0 ? 'Modifier' : 'Créer' ?> un CV – <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; min-width: 0; }

:root {
 --bg: #f3f6ff;
 --bg-card: #FFFFFF;
 --sidebar: #12112a;
 --sidebar-border: rgba(255,255,255,.04);
 --text: #1a1a2c;
 --text-2: #4a5568;
 --text-3: #94a3b8;
 --accent: #173dff;
 --accent-2: #173dff;
 --accent-glow: rgba(23,61,255,.22);
 --grad: #3a5bff;
 --grad-soft: rgba(23,61,255,.09);
 --grad-green: #11998e;
 --grad-orange: #173dff;
 --grad-blue: #4facfe;
 --green: #059669;
 --orange: #d97706;
 --border: rgba(23,61,255,.15);
 --border-card: rgba(0,0,0,.07);
 --shadow: 0 4px 24px rgba(23,61,255,.12);
 --shadow-lg: 0 20px 60px rgba(23,61,255,.2);
 --radius: 16px;
 --radius-sm: 10px;
 --radius-lg: 24px;
 --sidebar-w: 268px;
 --header-h: 68px;
 --font-display: 'Instrument Serif', Georgia, serif;
 --font-body: 'Nunito', sans-serif;
 --ease: cubic-bezier(.4,0,.2,1);
 --transition: all .25s var(--ease);
}

html{height:100%;-webkit-text-size-adjust:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%;}
button,a{touch-action:manipulation;-webkit-tap-highlight-color:transparent;}
button,a{touch-action:manipulation;-webkit-tap-highlight-color:transparent;}
a { text-decoration: none; color: inherit; }
button { cursor: pointer; border: none; background: none; font-family: var(--font-body); }
input, textarea, select { font-family: inherit; -webkit-appearance: none; appearance: none; max-width:100%; }
img { max-width: 100%; }
::-webkit-scrollbar { width: 4px; }
::-webkit-scrollbar-thumb { background: rgba(23,61,255,.2); border-radius:10px; }

/* 
 SIDEBAR (identique dashboard)
 */











































/* 
 MAIN
 */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;padding-top:var(--header-h);}

.topbar {
 height: var(--header-h);
 background: rgba(244,243,255,.94);
 backdrop-filter: blur(16px);
 -webkit-backdrop-filter: blur(16px);
 border-bottom: 1px solid rgba(23,61,255,.1);
 display: flex;
 align-items: center;
 justify-content: space-between;
 padding: 0 32px;
 position: fixed; top: 0; left: var(--sidebar-w); right: 0;
 z-index: 100;
}
.topbar-left { display: flex; align-items: center; gap: 14px; min-width: 0; }
.topbar-title { font-family: var(--font-display); font-size: 1.25rem; font-weight: 400; font-style: normal; color: var(--text); line-height: 1; }
.topbar-breadcrumb { font-size: .72rem; color: var(--text-3); margin-top: 3px; }
.topbar-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
.topbar-btn {
 width: 40px; height: 40px; border-radius:11px;
 background: var(--bg-card); border: 1px solid rgba(23,61,255,.12);
 display: flex; align-items: center; justify-content: center;
 color: var(--text-2); transition: var(--transition);
 position: relative; text-decoration: none; cursor: pointer;
}
.topbar-btn:hover { background: var(--grad-soft); border-color: var(--border); color: var(--accent); }
.topbar-btn svg { width: 18px; height: 18px; }
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:600;border-radius:6px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
.btn-save-topbar {
 display: inline-flex; align-items: center; gap: 7px;
 padding: 10px 20px; border-radius:6px;
 background: var(--grad); color: #fff;
 font-weight: 600; font-size: .85rem;
 transition: var(--transition); box-shadow:0 1px 2px rgba(16,24,40,.08);
 text-decoration: none; white-space: nowrap; cursor: pointer; border: none; touch-action: manipulation;
}
.btn-save-topbar:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-save-topbar svg { width: 14px; height: 14px; }
/* Lot B (D-036) : le CV s'enregistre tout seul : plus de bouton « Enregistrer » (barre du haut, téléphone, bas du formulaire). */
#btnSaveTop, #btnSaveTopIcon, .form-actions .btn-save { display: none !important; }
.btn-save-topbar-icon {
 display: none; width: 40px; height: 40px; border-radius:50%;
 background: var(--grad); color: #fff;
 align-items: center; justify-content: center;
 box-shadow:0 1px 2px rgba(16,24,40,.08); cursor: pointer;
 flex-shrink: 0; transition: var(--transition); border: none; touch-action: manipulation;
}
.btn-save-topbar-icon:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-save-topbar-icon svg { width: 18px; height: 18px; }


.content{padding:24px 28px;flex:1}

/* 
 WELCOME HEADER
 */
.dash-welcome {
 display: flex; align-items: center; justify-content: space-between;
 flex-wrap: wrap; gap: 14px; margin-bottom: 26px;
}
.dash-welcome-text h1 { font-family: var(--font-display); font-size: 1.6rem; font-weight: 400; color: var(--text); line-height: 1.1; }
.dash-welcome-text h1 span { color: var(--accent); }
.dash-welcome-text p { font-size: .9rem; color: var(--text-3); margin-top: 5px; }


/* 
 PLAN ALERT
 */
.plan-alert {
 display: flex; align-items: center; gap: 12px;
 background: rgba(245,158,11,.07); border: 1px solid rgba(245,158,11,.2);
 border-radius:var(--radius); padding: 14px 18px; margin-bottom: 22px;
 font-size: .875rem; color: #92400e;
}
.plan-alert svg { width: 18px; height: 18px; flex-shrink: 0; color: var(--orange); }
.plan-alert a { color: var(--orange); font-weight: 600; text-decoration: underline; margin-left: 2px; }

.limit-hero{display:flex;gap:18px;align-items:flex-start;background:#fff;border:1px solid #e5e7eb;border-left:3px solid #dc2626;border-radius:8px;padding:22px 24px;margin-bottom:22px;max-width:100%;box-sizing:border-box;overflow:hidden}
.limit-hero-icon{flex-shrink:0;width:44px;height:44px;border-radius:50%;background:#fef2f2;display:flex;align-items:center;justify-content:center;color:#dc2626}
.limit-hero-icon svg{width:22px;height:22px}
.limit-hero-body{min-width:0;flex:1}
.limit-hero-title{margin:0 0 6px;font-size:1.05rem;font-weight:600;color:#111827}
.limit-hero-text{margin:0 0 8px;font-size:.85rem;line-height:1.5;color:#374151;word-break:break-word}
.limit-hero-sub{color:#6b7280}
.limit-hero-cta{display:inline-block;margin-top:6px;background:#dc2626;color:#fff !important;font-weight:600;font-size:.82rem;padding:10px 18px;border-radius:6px;text-decoration:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.limit-hero-cta:hover{box-shadow:0 1px 2px rgba(16,24,40,.08)}
.limit-hero-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:10px}
.limit-hero-actions .limit-hero-cta{margin-top:0}
.limit-hero-cta-outline{display:inline-block;background:transparent;color:#dc2626 !important;font-weight:600;font-size:.82rem;padding:10px 18px;border-radius:6px;text-decoration:none;border:1.5px solid rgba(220,38,38,.4)}
.limit-hero-cta-outline:hover{background:rgba(220,38,38,.06)}
.limit-hero.warn{background:rgba(245,158,11,.09);border-color:rgba(245,158,11,.28)}
.limit-hero.warn .limit-hero-icon{background:rgba(245,158,11,.15);color:#b45309}
.limit-hero.warn .limit-hero-title{color:#92400e}
.limit-hero.warn .limit-hero-text{color:#6b3d0a}
.limit-hero.warn .limit-hero-cta{background:#d97706;box-shadow:0 1px 2px rgba(16,24,40,.08)}
@media(max-width:600px){.limit-hero{flex-direction:column;padding:18px 16px;gap:12px}.limit-hero-icon{width:38px;height:38px}.limit-hero-cta,.limit-hero-cta-outline{width:100%;text-align:center;box-sizing:border-box}.limit-hero-actions{flex-direction:column}}

.pub-banner {
 display: flex; align-items: center; gap: 12px;
 background: rgba(17,153,142,.1);
 border: 1.5px solid rgba(17,153,142,.2);
 border-radius:var(--radius); padding: 16px 20px; margin-bottom: 22px;
}
.pub-banner svg { width: 22px; height: 22px; stroke: #11998e; fill: none; stroke-width: 2; flex-shrink: 0; }
.pub-banner-text { flex: 1; font-size: .88rem; color: var(--text); font-weight: 600; }
/* Bandeau « Votre CV est publié ! » : resources/views/user/partials/cv-published-banner.php, styles dans public/css/cv-studio.css § 19 (celui-ci ne sert plus qu'au bandeau « lecture seule »). */

/* 
 SECTION HEADER
 */
.section-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 16px; }
.section-title { font-family: var(--font-display); font-size: 1.3rem; font-weight: 400; color: var(--text); }
.section-sub { font-size: .78rem; color: var(--text-3); margin-top: 3px; }

.btn-sm {
 display: inline-flex; align-items: center; gap: 6px;
 padding: 8px 16px; border-radius:6px;
 font-size: .8rem; font-weight: 600;
 transition: var(--transition); text-decoration: none; cursor: pointer; border: none; white-space: nowrap;
}
.btn-sm.primary { background: var(--grad); color: #fff; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-sm.primary:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-sm.outline { background: var(--bg-card); border: 1.5px solid var(--border-card); color: var(--text-2); }
.btn-sm.outline:hover { border-color: rgba(23,61,255,.3); color: var(--accent); }
.btn-sm.danger { background: #dc2626; color: #fff; }
.btn-sm.danger:hover { background: #b91c1c; transform:none; }
.btn-sm svg { width: 13px; height: 13px; }

/* Liste « Mes CV » et fenêtre « Partager » : public/css/cv-list.css (composant resources/views/user/partials/cv-list.php). */


/* 
 PANEL FORMULAIRE
 */
.panel {
 background: var(--bg-card); border: 1px solid var(--border-card);
 border-radius:var(--radius-lg); padding: 24px; margin-bottom: 20px;
 max-width: 100%; overflow-x: hidden; box-sizing: border-box; width: 100%;
}
.panel-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 20px; }
.panel-title { font-family: var(--font-display); font-size: 1.05rem; font-weight: 600; color: var(--text); margin-bottom: 3px; }
.panel-sub { font-size: .78rem; color: var(--text-3); }
.panel-divider { height: 1px; background: var(--border-card); margin: 20px 0; }
.section-block-title {
 display: flex; align-items: center; gap: 8px;
 font-family: var(--font-display); font-size: .95rem; font-weight: 600; color: var(--text); margin-bottom: 4px;
}
.section-block-title svg { width: 18px; height: 18px; color: var(--accent); flex-shrink: 0; }
.section-block-sub { font-size: .75rem; color: var(--text-3); margin-bottom: 16px; }

/* 
 FORM
 */
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; width: 100%; min-width: 0; }
/* Champs facultatifs repliés en boutons « + Libellé » (comme cv.fr) : public/js/cv-optional-fields.js */
[data-cvopt][hidden]{display:none!important}
#cvPrevTplName[hidden]{display:none!important}  /* nom du modèle retiré au-dessus de l'aperçu */
.form-row:not(:has(> .form-group:not([hidden]))){display:none}
.cvopt-chips{display:flex;flex-wrap:wrap;gap:8px;margin:4px 0 6px}.cvopt-chips:empty{display:none}
.cvopt-chip{border:1px solid var(--border,#e5e7eb);background:var(--surface,#fff);color:var(--text-2,#374151);border-radius:6px;padding:6px 10px;font:500 .8rem/1.2 inherit;cursor:pointer}
.cvopt-chip:hover{border-color:var(--primary,#2563eb);color:var(--primary,#2563eb)}
.form-group { margin-bottom: 14px; min-width: 0; width: 100%; }
.form-label { display: flex; align-items: center; gap: 6px; font-size: .77rem; font-weight: 600; color: var(--text-2); margin-bottom: 6px; }
.form-label svg { width: 13px; height: 13px; color: var(--accent); }
.req {
  color: #b91c1c; margin-left: 6px; font-size: .62rem; font-weight: 600;
  text-transform:none; letter-spacing: .04em;
  background: rgba(248,113,113,.12); border: 1px solid rgba(248,113,113,.3);
  border-radius:4px; padding: 1px 6px; vertical-align: middle;
}
.form-input, .form-textarea, .form-select {
 width: 100%; padding: 11px 14px;
 background: var(--bg); border: 1.5px solid rgba(0,0,0,.08);
 border-radius:var(--radius-sm); font-size: .875rem; color: var(--text);
 outline: none; transition: var(--transition); font-family: var(--font-body);
 max-width: 100%; box-sizing: border-box; min-width: 0;
}
.form-input::placeholder, .form-textarea::placeholder { color: var(--text-3); }
.form-input:focus, .form-textarea:focus, .form-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(23,61,255,.1); background: #fff; }
.form-input:disabled, .form-textarea:disabled, .form-select:disabled { background: var(--bg-2, #f3f4f6); color: var(--text-3); cursor: not-allowed; opacity: .7; }
.form-textarea { resize: vertical; min-height: 90px; line-height: 1.6; }
.form-select { cursor: pointer; }
.input-hint { font-size: .7rem; color: var(--text-3); margin-top: 4px; }

/* PHOTO : le champ « Photo » (bloc .cvp-id) est stylé dans public/css/cv-studio.css, section 14. */

/* SECTIONS DYNAMIQUES */
.dynamic-section { margin-bottom: 8px; }
.dyn-item {
 background: var(--bg); border: 1px solid var(--border-card);
 border-radius:var(--radius); padding: 16px; margin-bottom: 10px;
 position: relative; transition: var(--transition);
 max-width: 100%; width: 100%; box-sizing: border-box; overflow-x: hidden;
}
.dyn-item:hover { border-color: rgba(23,61,255,.2); background: #fefefe; }
.dyn-item-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
.dyn-item-title { font-size: .82rem; font-weight: 600; color: var(--text-2); display: flex; align-items: center; gap: 7px; }
/* Pastille numérotée masquée (lot A, 12/12/2026) : le titre « Expérience 2 » porte déjà le numéro, la pastille le répétait. */
.dyn-item-num { display: none !important; }
.btn-dyn-remove {
 width: 34px; height: 34px; flex: 0 0 auto; border-radius:9px; background: rgba(239,68,68,.08);
 display: flex; align-items: center; justify-content: center; color: #dc2626;
 transition: var(--transition); cursor: pointer; border: none;
}
.btn-dyn-remove:hover { background: rgba(239,68,68,.16); }
.btn-dyn-remove:focus-visible { outline: 2px solid #dc2626; outline-offset: 2px; }
.btn-dyn-remove svg { width: 17px; height: 17px; }
@media (max-width: 768px) { .btn-dyn-remove { width: 40px; height: 40px; } .btn-dyn-remove svg { width: 19px; height: 19px; } }
.btn-add-dyn {
 display: flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius:6px;
 border: 2px dashed rgba(23,61,255,.3); color: var(--accent);
 font-size: .8rem; font-weight: 600; background: transparent; transition: var(--transition);
 width: 100%; justify-content: center; margin-top: 6px; cursor: pointer;
 touch-action: manipulation; -webkit-tap-highlight-color: transparent;
}
.btn-add-dyn:hover { border-color: var(--accent); background: var(--grad-soft); }
.btn-add-dyn svg { width: 14px; height: 14px; }

/* DRAG & DROP */
.dyn-drag-handle{width:28px;height:28px;border-radius:7px;background:rgba(23,61,255,.06);display:flex;align-items:center;justify-content:center;color:var(--text-3);cursor:grab;transition:var(--transition);flex-shrink:0;touch-action:none}
.dyn-drag-handle:hover{background:rgba(23,61,255,.14);color:var(--primary)}
.dyn-drag-handle:active{cursor:grabbing}
.dyn-drag-handle svg{width:14px;height:14px;pointer-events:none}
.dyn-move-btn{width:24px;height:24px;border-radius:7px;background:var(--accent);border:none;display:flex;align-items:center;justify-content:center;color:#fff;cursor:pointer;transition:var(--transition);flex-shrink:0;padding:0;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.dyn-move-btn:hover{background:var(--accent-2);transform:none;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.dyn-move-btn:active{transform:scale(.92)}
.dyn-move-btn svg{pointer-events:none;stroke:#fff}
.dyn-move-btn:disabled{opacity:.3;cursor:not-allowed;box-shadow:none}
.dyn-item[draggable=true]{cursor:default}
.dyn-item.dyn-dragging{opacity:.3;transform:scale(.98);border-style:dashed;border-color:var(--primary)!important;background:rgba(23,61,255,.04)!important;transition:none}
.dyn-item.dyn-drag-over-above{border-top:3px solid var(--primary)!important}
.dyn-item.dyn-drag-over-below{border-bottom:3px solid var(--primary)!important}
.dyn-drop-placeholder{height:52px;border:2px dashed rgba(23,61,255,.55);border-radius:var(--radius);background:rgba(23,61,255,.07);margin-bottom:10px;display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:.75rem;font-weight:600;pointer-events:none}
.dyn-sort-hint{font-size:.65rem;color:var(--text-3);text-align:center;padding:6px 0 2px;letter-spacing:.06em;display:none}
.dyn-sect-has-items .dyn-sort-hint{display:block}

/* LEVEL SELECTOR */
/* Niveau — compétences et logiciels : jauge à 5 segments (1 clic = 1 niveau) + le mot et la note en clair dessous.
   Langues : pastilles (Débutant … Natif). Le balisage est produit par phLevelHtml() / addLangue() ; .level-btn[data-val] et
   .level-btn.active restent le « contrat » lu par la collecte des données (voir collectDynItem). */
.level-group { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 4px; }
.level-btn {
 padding: 4px 11px; border-radius:6px; font-size: .72rem; font-weight: 600;
 border: 1.5px solid var(--border); background: var(--bg); color: var(--text-2);
 cursor: pointer; transition: var(--transition);
}
.level-btn.active { background: var(--grad); color: #fff; border-color: transparent; }
.lvl { display: flex; flex-direction: column; gap: 8px; width: 100%; margin-top: 2px; }
.lvl .level-group.lvl-track { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 6px; margin-top: 0; }
.lvl-track .level-btn {
 height: 42px; padding: 0; border-radius:10px; font-size: .92rem; font-weight: 600; line-height: 1;
 display: flex; align-items: center; justify-content: center; color: var(--text-3);
 font-variant-numeric: tabular-nums; -webkit-tap-highlight-color: transparent; touch-action: manipulation;
}
.lvl-track .level-btn:hover { border-color: var(--accent); color: var(--accent); }
.lvl-track .level-btn.is-on { background: rgba(23,61,255,.13); border-color: rgba(23,61,255,.4); color: var(--accent); }
.lvl-track .level-btn.active { background: var(--grad); border-color: transparent; color: #fff; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.lvl-track .level-btn:focus-visible, .lvl-chip:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
.lvl-cap { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; font-size: .8rem; color: var(--text-2); min-height: 1.2em; }
.lvl-word { font-weight: 600; color: var(--text); }
.lvl-num { font-weight: 600; color: var(--accent); font-variant-numeric: tabular-nums; white-space: nowrap; }
.lvl-chips { display: flex; flex-wrap: wrap; gap: 6px; width: 100%; }
/* Curseur de niveau (13/12/2026) : un curseur à 5 paliers nommés remplace les boutons 1 à 5 ; les boutons et pastilles d'origine
   restent dans le DOM (masqués) pour la collecte des données. Langues : paliers du Cadre européen ; seule « Autre : je l'écris » reste visible. */
.lvl--slider { gap: 4px; }
.lvl--slider .level-group.lvl-track { display: none !important; }
.lvl .lvl-range { -webkit-appearance: auto; appearance: auto; width: 100%; height: 26px; margin: 4px 0 0; padding: 0; border: 0; border-radius: 0; background: transparent; box-shadow: none; accent-color: var(--accent); cursor: pointer; }
.lvl-range:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; border-radius: 6px; }
.lvl-ticks { position: relative; height: 30px; margin: 0 10px; }
.lvl-tick { position: absolute; top: 0; transform: translateX(-50%); font-size: .72rem; line-height: 1.2; color: var(--text-3); white-space: nowrap; cursor: pointer; text-align: center; }
.lvl-tick::before { content: ""; display: block; width: 2px; height: 6px; margin: 0 auto 4px; background: currentColor; opacity: .45; }
.lvl-tick:first-child { transform: translateX(-10px); text-align: left; }
.lvl-tick:first-child::before { margin-left: 9px; }
.lvl-tick:last-child { transform: translateX(calc(-100% + 10px)); text-align: right; }
.lvl-tick:last-child::before { margin-right: 9px; margin-left: auto; }
.lvl-tick.on { color: var(--accent); font-weight: 600; }
.lvl--slider .lvl-cap { justify-content: flex-start; }
.lvl--slider .lvl-num { display: none; }
.lvl--slider:not(.lvl--lang) .lvl-cap { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }   /* le palier surligné suffit à l'écran ; annoncé aux lecteurs d'écran */
.lvl--lang .lvl-chip:not([data-lang-level="personnalise"]) { display: none; }
.lvl--lang .lvl-chips { margin-top: 2px; }
.lvl--lang .lvl-chip[data-lang-level="personnalise"] { flex: 0 0 auto; min-height: 34px; }
.lvl--custom .lvl-range, .lvl--custom .lvl-ticks { opacity: .45; }
@media (max-width: 420px) { .lvl--slider:not(.lvl--lang) .lvl-tick { font-size: 0; } .lvl--slider:not(.lvl--lang) .lvl-tick.on { font-size: .7rem; } }
.lvl-chip {
 flex: 1 1 auto; min-height: 40px; padding: 0 14px; border-radius:6px; font: inherit; font-size: .8rem; font-weight: 600;
 border: 1.5px solid var(--border); background: var(--bg); color: var(--text-2); cursor: pointer; transition: var(--transition);
 -webkit-tap-highlight-color: transparent; touch-action: manipulation;
}
.lvl-chip:hover { border-color: var(--accent); color: var(--accent); }
.lvl-chip.active { background: var(--grad); border-color: transparent; color: #fff; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.lvl-select { display: none !important; }
@media (max-width: 600px) { .lvl-track .level-btn { height: 46px; } .lvl-chip { min-height: 44px; } }
@media (prefers-reduced-motion: reduce) { .level-btn, .lvl-chip { transition: none; } }

/* 
 TEMPLATE GRID (style portfolio)
 */
.template-row { display: grid; grid-template-columns: repeat(auto-fill,minmax(110px,1fr)); gap: 10px; margin-top: 14px; }
.template-item {
 border-radius:var(--radius-sm); overflow: hidden; border: 2px solid var(--border-card);
 cursor: pointer; transition: var(--transition); position: relative;
 touch-action: manipulation; user-select: none; -webkit-tap-highlight-color: transparent;
}
.template-item:hover { border-color: var(--accent); transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.template-item.selected { border-color: var(--accent); box-shadow:0 1px 2px rgba(16,24,40,.08); }
.template-item.selected::after {
 content: ''; position: absolute; top: 5px; right: 5px;
 width: 18px; height: 18px; border-radius:50%; background: var(--grad); color: #fff;
 display: flex; align-items: center; justify-content: center;
 font-size: .6rem; font-weight: 600; line-height: 18px; text-align: center; z-index: 3;
}
.template-item.locked { opacity: .85; }
.template-item.locked .template-thumb::after { content: ''; position: absolute; inset: 0; background: rgba(10,9,30,.35); z-index: 1; }
.tpl-plan-badge {
 position: absolute; top: 5px; left: 5px;
 background: #173dff; color: #fff;
 font-size: .52rem; font-weight: 600; padding: 2px 6px; border-radius:4px;
 z-index: 4; white-space: nowrap; line-height: 1.4; pointer-events: none;
 box-shadow:0 1px 2px rgba(16,24,40,.08); max-width: 90%; overflow: hidden; text-overflow: ellipsis;
}
.tpl-lock-icon { position: absolute; top: 50%; left: 50%; transform: translate(-50%,-60%); z-index: 2; pointer-events: none; }
.tpl-lock-icon svg { width: 22px; height: 22px; stroke: #fff; fill: none; stroke-width: 2; filter: drop-shadow(0 2px 4px rgba(0,0,0,.5)); }
.template-thumb { height: 82px; position: relative; overflow: hidden; display: flex; align-items: flex-end; padding: 8px; }
.template-label { font-size: .65rem; font-weight: 600; color: var(--text-2); text-align: center; padding: 6px 4px; background: #fff; border-top: 1px solid var(--border-card); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.template-item.selected .template-label { color: var(--accent); }
.template-item.locked .template-label { color: var(--text-3); }
.tpl-lines { width: 100%; }
.tpl-line { height: 3px; border-radius:2px; margin-bottom: 4px; background: rgba(255,255,255,.3); }
.tpl-line.ac { background: rgba(255,255,255,.8); width: 60%; }
.tpl-dot { width: 18px; height: 18px; border-radius:50%; background: rgba(255,255,255,.3); margin: 0 auto 6px; }

/* 
 TEMPLATE CV — GRILLE STYLE PORTFOLIO
 */
.cv-tpl-cards-grid {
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
 /* Empêche le shrink des cartes */
 align-items: stretch;
}
.cv-tpl-cards-grid::-webkit-scrollbar { height: 4px; }
.cv-tpl-cards-grid::-webkit-scrollbar-thumb { background: rgba(23,61,255,.25); border-radius:4px; }
.cv-tpl-card {
 border-radius:var(--radius-sm);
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
.cv-tpl-card:hover .cv-tpl-hover-overlay { display: flex; }
.cv-tpl-card:hover {
 border-color: var(--accent);
 transform:none;
 box-shadow:0 1px 2px rgba(16,24,40,.08);
}
.cv-tpl-card.cv-tpl-selected {
 border-color: var(--accent);
 box-shadow: 0 0 0 3px rgba(23,61,255,.25);
}
.cv-tpl-card.cv-tpl-locked { opacity: .8; }

/* THUMB */
.cv-tpl-thumb {
 height: 130px;
 position: relative;
 overflow: hidden;
 display: flex;
 align-items: stretch;
}
/* MAQUETTE MINI CV */
.cv-tpl-mockup {
 width: 100%;
 display: flex;
 flex-direction: column;
 background: #fff;
 border-radius:4px;
 overflow: hidden;
 margin: 10px;
 box-shadow: 0 4px 14px rgba(0,0,0,.18);
 flex-shrink: 0;
}
.cv-tpl-mock-header {
 display: flex;
 align-items: center;
 gap: 6px;
 padding: 8px;
 flex-shrink: 0;
}
.cv-tpl-mock-avatar {
 width: 20px;
 height: 20px;
 border-radius:50%;
 background: rgba(255,255,255,.35);
 flex-shrink: 0;
}
.cv-tpl-mock-info { flex: 1; display: flex; flex-direction: column; gap: 3px; }
.cv-tpl-mock-line {
 height: 3px;
 border-radius:2px;
 background: rgba(0,0,0,.1);
}
.cv-tpl-mock-line.wide { width: 80%; }
.cv-tpl-mock-line.med { width: 55%; }
.cv-tpl-mock-line.full { width: 100%; }
.cv-tpl-mock-body { flex: 1; padding: 6px 8px; display: flex; flex-direction: column; gap: 6px; }
.cv-tpl-mock-section { display: flex; flex-direction: column; gap: 4px; }
.cv-tpl-mock-stitle {
 height: 2.5px;
 width: 45%;
 border-radius:2px;
 margin-bottom: 2px;
 opacity: .7;
}

/* BADGES & OVERLAY */
.cv-tpl-badges {
 position: absolute;
 top: 8px;
 left: 8px;
 display: flex;
 flex-direction: column;
 gap: 4px;
}
.cv-tpl-badge {
 display: inline-flex;
 align-items: center;
 gap: 4px;
 padding: 2px 8px;
 border-radius:6px;
 font-size: .58rem;
 font-weight: 600;
 backdrop-filter: blur(8px);
 white-space: nowrap;
}
.cv-tpl-badge svg { width: 8px; height: 8px; flex-shrink: 0; }
.cv-tpl-locked-badge {
 background: rgba(23,61,255,.25);
 color: #fff;
 border: 1px solid rgba(23,61,255,.4);
 text-shadow: 0 1px 3px rgba(0,0,0,.3);
}
.cv-tpl-free-badge {
 background: rgba(6,214,160,.2);
 color: #06d6a0;
 border: 1px solid rgba(6,214,160,.35);
}
.cv-tpl-hover-overlay {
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
.cv-tpl-preview-btn, .cv-tpl-select-btn {
 display: flex;
 align-items: center;
 gap: 5px;
 padding: 6px 12px;
 border-radius:6px;
 font-size: .72rem;
 font-weight: 600;
 border: none;
 cursor: pointer;
 transition: var(--transition);
 font-family: var(--font-body);
}
.cv-tpl-preview-btn {
 background: rgba(23,61,255,.08);
 color: var(--accent);
 border: 1px solid rgba(23,61,255,.2) !important;
}
.cv-tpl-preview-btn:hover { background: rgba(23,61,255,.16); }
.cv-tpl-select-btn {
 background: var(--grad);
 color: #fff;
}
.cv-tpl-select-btn:hover { opacity: .88; }
.cv-tpl-preview-btn svg, .cv-tpl-select-btn svg { width: 11px; height: 11px; stroke: currentColor; fill: none; }
.cv-tpl-hover-hint {
 display: flex; align-items: center; gap: 6px; color: #fff;
 font-size: .8rem; font-weight: 600; background: rgba(23,61,255,.85);
 padding: 8px 16px; border-radius:6px; backdrop-filter: blur(4px);
 pointer-events: none;
}


/* MARQUE SÉLECTION */
.cv-tpl-selected-mark {
 position: absolute;
 top: 6px;
 right: 6px;
 width: 22px;
 height: 22px;
 border-radius:50%;
 background: var(--grad);
 display: flex;
 align-items: center;
 justify-content: center;
 box-shadow:0 1px 2px rgba(16,24,40,.08);
 z-index: 5;
}
.cv-tpl-selected-mark svg { width: 12px; height: 12px; stroke: #fff; }

/* FOOTER */
.cv-tpl-footer {
 padding: 8px 10px;
 background: var(--bg-card);
 border-top: 1px solid var(--border-card);
 display: flex;
 align-items: center;
 justify-content: space-between;
 gap: 4px;
}
.cv-tpl-name {
 font-size: .68rem;
 font-weight: 600;
 color: var(--text-2);
 white-space: nowrap;
 overflow: hidden;
 text-overflow: ellipsis;
 flex: 1;
}
.cv-tpl-card.cv-tpl-selected .cv-tpl-name { color: var(--accent); }
.cv-tpl-chosen-tag {
 font-size: .58rem;
 font-weight: 600;
 color: var(--accent);
 background: rgba(23,61,255,.12);
 padding: 2px 7px;
 border-radius:6px;
 white-space: nowrap;
 border: 1px solid rgba(23,61,255,.2);
 flex-shrink: 0;
}
.cv-tpl-selected-summary {
 display: flex;
 align-items: center;
 gap: 9px;
 margin-top: 16px;
 padding: 11px 16px;
 border-radius:var(--radius-sm);
 background: rgba(6,214,160,.08);
 border: 1px solid rgba(6,214,160,.3);
 color: #059669;
 font-size: .82rem;
}
.cv-tpl-selected-summary svg { width: 17px; height: 17px; flex-shrink: 0; stroke: #059669; }
.cv-tpl-selected-summary strong { color: #047857; }

/* MODAL APERÇU TEMPLATE CV */
.cv-tpl-modal-overlay {
 display: none;
 position: fixed;
 inset: 0;
 background: rgba(10,9,30,.92);
 z-index: 9998;
 align-items: center;
 justify-content: center;
 padding: 0;
 backdrop-filter: blur(8px);
}
.cv-tpl-modal-overlay.open { display: flex; animation: fadeInUp .3s ease; }
@keyframes fadeInUp { from { opacity: 0; transform: translateY(40px); } to { opacity: 1; transform: none; } }
.cv-tpl-modal {
 background: var(--bg-card);
 border-radius:8px 8px 0 0;
 width: 100%;
 max-width: 100%;
 height: 100vh; height: 100dvh; max-height: 96vh;
 display: flex;
 flex-direction: column;
 overflow: hidden;
 box-shadow: 0 -20px 60px rgba(10,9,30,.4);
 position: relative;
 animation: tplModalUp .35s cubic-bezier(.22,1,.36,1) both;
}
.cv-tpl-modal-handle {
 display: block;
 width: 40px; height: 4px; border-radius:2px;
 background: rgba(0,0,0,.12); margin: 10px auto 0; flex-shrink: 0;
}
.cv-tpl-modal-header {
 display: flex;
 align-items: center;
 justify-content: space-between;
 padding: 14px 20px;
 border-bottom: 1px solid var(--border-card);
 flex-shrink: 0;
 gap: 10px;
 background: rgba(23,61,255,.04);
}
.cv-tpl-modal-title {
 font-family: var(--font-display);
 font-size: .95rem;
 font-weight: 600;
 color: var(--text);
 display: flex;
 align-items: center;
 gap: 8px;
 flex: 1;
 min-width: 0;
 overflow: hidden;
}
.cv-tpl-modal-title span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.cv-tpl-modal-title svg { width: 16px; height: 16px; stroke: var(--accent); fill: none; stroke-width: 2; flex-shrink: 0; }
.cv-tpl-modal-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
.cv-tpl-modal-body { flex: 1; position: relative; overflow: hidden; display: flex; align-items: flex-start; justify-content: flex-start; }
.cv-tpl-modal-loading {
 position: absolute;
 inset: 0;
 display: flex;
 flex-direction: column;
 align-items: center;
 justify-content: center;
 gap: 12px;
 color: var(--text-3);
 font-size: .85rem;
 font-weight: 600;
 z-index: 2;
 background: var(--bg-card);
}
.cv-tpl-modal-spinner {
 width: 36px;
 height: 36px;
 border: 3px solid var(--border-card);
 border-top-color: var(--accent);
 border-radius:50%;
 animation: spin .7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.cv-tpl-modal-iframe {
 position: absolute;
 top: 0;
 left: 0;
 width: 100%;
 height: 100%;
 border: none;
 display: block;
 transform-origin: top left;
}
.btn-cv-tpl-select {
 display: flex;
 align-items: center;
 gap: 7px;
 padding: 9px 18px;
 border-radius:6px;
 background: var(--grad);
 color: #fff;
 font-weight: 600;
 font-size: .82rem;
 border: none;
 cursor: pointer;
 transition: var(--transition);
 font-family: var(--font-body);
}
.btn-cv-tpl-select:hover { opacity: .88; transform:none; }
.btn-cv-tpl-select svg { width: 14px; height: 14px; stroke: #fff; fill: none; }
.btn-cv-tpl-close {
 width: 34px;
 height: 34px;
 border-radius:50%;
 background: rgba(94,110,140,.08);
 display: flex;
 align-items: center;
 justify-content: center;
 border: none;
 cursor: pointer;
 transition: var(--transition);
 color: var(--text-2);
}
.btn-cv-tpl-close:hover { background: rgba(239,68,68,.1); color: #ef4444; }
.btn-cv-tpl-close svg { width: 16px; height: 16px; stroke: currentColor; fill: none; }
/* ── INLINE PREVIEW MODAL (voir en ligne / prévisualiser) ── */
.inline-preview-overlay {
 display: none;
 position: fixed;
 top: 0; left: 0; right: 0; bottom: 0;
 width: 100%; height: 100%;
 background: rgba(10,9,30,.95);
 z-index: 10002;
 flex-direction: column;
 backdrop-filter: blur(10px);
 /* Empêche tout scroll sur l'overlay lui-même */
 overflow: hidden;
}
.inline-preview-overlay.open { display: flex; animation: fadeIn .2s ease; }
.inline-preview-topbar {
 /* Ancré en haut — ne bouge jamais, même quand l'iframe scrolle */
 position: fixed;
 top: 0;
 left: 0;
 right: 0;
 z-index: 10003;
 display: flex; align-items: center; justify-content: space-between;
 padding: 10px 18px;
 /* Hauteur fixe explicite pour que le calcul de l'iframe soit stable */
 min-height: 56px;
 box-sizing: border-box;
 background: var(--bg-card);
 border-bottom: 1px solid var(--border-card);
 flex-shrink: 0;
 gap: 10px;
 /* Sécurité mobile : safe-area-inset-top pour les encoches */
 padding-top: max(10px, env(safe-area-inset-top, 10px));
}
.inline-preview-title {
 font-family: var(--font-display); font-size: .92rem; font-weight: 600;
 color: var(--text); display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0;
}
.inline-preview-title svg { width: 15px; height: 15px; stroke: var(--accent); fill: none; stroke-width: 2; flex-shrink: 0; }
.inline-preview-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
.btn-inline-newtab {
 display: flex; align-items: center; gap: 6px; padding: 8px 14px;
 border-radius:6px; background: var(--grad); color: #fff; font-weight: 600;
 font-size: .8rem; border: none; cursor: pointer; text-decoration: none;
 transition: var(--transition); font-family: var(--font-body); white-space: nowrap;
}
.btn-inline-newtab:hover { opacity: .88; }
.btn-inline-newtab svg { width: 13px; height: 13px; stroke: #fff; fill: none; flex-shrink: 0; }
.btn-inline-close {
 width: 36px; height: 36px; border-radius:50%; background: rgba(94,110,140,.15);
 display: flex; align-items: center; justify-content: center; border: none;
 cursor: pointer; transition: var(--transition); color: var(--text-2); flex-shrink: 0;
 /* Zone de tap plus grande sur mobile */
 touch-action: manipulation;
}
.btn-inline-close:hover, .btn-inline-close:active { background: rgba(239,68,68,.18); color: #ef4444; }
.btn-inline-close svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 2.5; }
.inline-preview-frame {
 /* Prend tout l'espace restant sous la topbar fixe */
 flex: 1;
 border: none;
 display: block;
 width: 100%;
 /* Empêche l'iframe de déborder */
 min-height: 0;
 /* Décalage pour la topbar fixe (min-height:56px + safe-area) */
 margin-top: max(56px, calc(46px + env(safe-area-inset-top, 10px)));
 height: calc(100% - max(56px, calc(46px + env(safe-area-inset-top, 10px))));
 /* Sur iOS : l'iframe scrolle en interne, pas la page */
 -webkit-overflow-scrolling: touch;
}


@media(max-width:768px){
 .cv-tpl-card { flex: 0 0 120px; width: 120px; min-width: 120px; }
 .cv-tpl-thumb { height: 110px; }
}
@media(max-width:480px){
 .cv-tpl-card { flex: 0 0 110px; width: 110px; min-width: 110px; }
 .cv-tpl-thumb { height: 95px; }
 .cv-tpl-mockup { margin: 7px; }
}

/* FORM ACTIONS */
.form-actions { display: flex; align-items: center; gap: 10px; margin-top: 6px; flex-wrap: wrap; }
.btn-save {
 padding: 12px 24px; border-radius:6px; background: var(--grad); color: #fff;
 font-weight: 600; font-size: .88rem; display: inline-flex; align-items: center; gap: 8px;
 transition: var(--transition); box-shadow:0 1px 2px rgba(16,24,40,.08); cursor: pointer; border: none; touch-action: manipulation;
}
.btn-save:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-save svg { width: 16px; height: 16px; }
.btn-secondary {
 padding: 12px 20px; border-radius:6px; background: var(--bg);
 border: 1.5px solid var(--border-card); color: var(--text-2);
 font-weight: 600; font-size: .85rem; transition: var(--transition); cursor: pointer; font-family: var(--font-body);
}
.btn-secondary:hover { border-color: var(--accent); color: var(--accent); background: var(--grad-soft); }

/* 
 MODAL TEMPLATE CV (identique portfolio)
 */
.tpl-modal-overlay {
 display: none; position: fixed; inset: 0; background: rgba(10,9,30,.92);
 z-index: 9999; align-items: center; justify-content: center; padding: 0;
 backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px); overscroll-behavior: contain;
}
.tpl-modal-overlay.show { display: flex; animation: tplFadeIn .25s ease both; }
@keyframes tplFadeIn { from{opacity:0} to{opacity:1} }
.tpl-modal {
 background: #fff; border-radius:8px 8px 0 0; width: 100%; max-width: 100%;
 height: 100vh; max-height: 96vh; overflow: hidden; display: flex; flex-direction: column;
 box-shadow: 0 -20px 60px rgba(10,9,30,.4); animation: tplModalUp .35s cubic-bezier(.22,1,.36,1) both;
}
@keyframes tplModalUp { from{transform:translateY(40px);opacity:0} to{transform:translateY(0);opacity:1} }
.tpl-modal-handle-bar {
 width: 40px; height: 4px; border-radius:2px;
 background: rgba(0,0,0,.12); margin: 10px auto 0; flex-shrink: 0;
}
.tpl-modal-header {
 display: flex; align-items: center; justify-content: space-between; gap: 8px;
 padding: 12px 16px; border-bottom: 1px solid rgba(23,61,255,.1);
 flex-shrink: 0; background: #f3f6ff;
 min-height: 56px;
}
.tpl-modal-title {
 font-family: var(--font-display); font-size: .95rem; font-weight: 600; color: var(--text);
 display: flex; align-items: center; gap: 8px; flex: 1; min-width: 0; overflow: hidden;
}
.tpl-modal-title svg { flex-shrink: 0; }
.tpl-modal-title span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.tpl-modal-actions { display: flex; align-items: center; gap: 6px; flex-shrink: 0; }
.btn-tpl-close {
 width: 34px; height: 34px; border-radius:10px; background: var(--bg);
 border: 1px solid var(--border-card); display: flex; align-items: center; justify-content: center;
 color: var(--text-2); font-size: 1rem; font-weight: 600; transition: var(--transition);
 cursor: pointer; flex-shrink: 0; touch-action: manipulation;
}
.btn-tpl-close:hover, .btn-tpl-close:active { background: #fee2e2; color: #ef4444; border-color: #fca5a5; }
.btn-tpl-close svg { width: 16px; height: 16px; stroke: currentColor; fill: none; }
.btn-tpl-select {
 padding: 8px 16px; border-radius:6px; background: var(--grad); color: #fff;
 font-weight: 600; font-size: .8rem; transition: var(--transition); border: none;
 cursor: pointer; display: flex; align-items: center; gap: 5px;
 box-shadow:0 1px 2px rgba(16,24,40,.08); touch-action: manipulation; white-space: nowrap;
}
.btn-tpl-select:hover, .btn-tpl-select:active { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-tpl-select.locked-plan { background: #173dff; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-tpl-select.locked-plan:hover { box-shadow:0 1px 2px rgba(16,24,40,.08); }
.tpl-device-wrap {
 display: flex; gap: 2px; background: var(--bg);
 border: 1px solid rgba(23,61,255,.18); border-radius:10px; padding: 3px;
}
.tpl-dev-btn {
 width: 30px; height: 30px; border-radius:7px; display: flex; align-items: center; justify-content: center;
 color: var(--text-3); background: none; border: none; cursor: pointer; transition: var(--transition); touch-action: manipulation;
}
.tpl-dev-btn:hover, .tpl-dev-btn:active { color: var(--accent); background: rgba(23,61,255,.08); }
.tpl-dev-btn.active { background: var(--grad); color: #fff; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.tpl-dev-btn svg { width: 14px; height: 14px; }
.tpl-modal-urlbar {
 display: flex; align-items: center; gap: 8px; padding: 7px 16px;
 background: #f3f6ff; border-bottom: 1px solid rgba(23,61,255,.12); flex-shrink: 0;
}
.tpl-urlbar-dots { display: flex; gap: 4px; flex-shrink: 0; }
.tpl-urlbar-dot { width: 10px; height: 10px; border-radius:50%; }
.tpl-urlbar-dot:nth-child(1){background:#ff5f57}
.tpl-urlbar-dot:nth-child(2){background:#febc2e}
.tpl-urlbar-dot:nth-child(3){background:#28c840}
.tpl-urlbar-inner {
 flex: 1; min-width: 0; background: #fff; border: 1px solid rgba(23,61,255,.2);
 border-radius:6px; padding: 4px 12px; font-size: .7rem; color: var(--text-2);
 display: flex; align-items: center; gap: 6px;
 overflow: hidden; white-space: nowrap; text-overflow: ellipsis;
}
.tpl-urlbar-lock { flex-shrink: 0; color: #22c55e; }
.tpl-urlbar-lock svg { width: 10px; height: 10px; display: block; }
.tpl-modal-body {
 flex: 1; overflow: hidden; position: relative; background: #e6ebfb;
 display: flex; align-items: center; justify-content: center; transition: background .3s; min-height: 0;
}
.tpl-device-frame {
 position: relative; background: #fff; border-radius:0; overflow: hidden;
 transition: all .4s cubic-bezier(.22,1,.36,1); box-shadow: 0 8px 40px rgba(10,9,30,.25);
 width: 100%; height: 100%; max-width: 100%; max-height: 100%;
}
.tpl-modal-body.device-tablet .tpl-device-frame { width: min(768px,100%); height: 100%; border-radius:8px; border: 6px solid #1e1c3a; margin: 8px 0; }
.tpl-modal-body.device-mobile .tpl-device-frame { width: min(390px,calc(100% - 20px)); height: min(calc(100% - 20px),760px); border-radius:32px; border: 8px solid #1e1c3a; margin: 10px 0; }
.tpl-device-notch { display: none; position: absolute; top: 0; left: 50%; transform: translateX(-50%); width: 100px; height: 22px; background: #1e1c3a; border-radius:0 0 8px 8px; z-index: 10; pointer-events: none; }
.tpl-modal-body.device-mobile .tpl-device-notch { display: block; }
.tpl-device-home { display: none; position: absolute; bottom: 6px; left: 50%; transform: translateX(-50%); width: 80px; height: 3px; background: rgba(255,255,255,.3); border-radius:2px; pointer-events: none; z-index: 10; }
.tpl-modal-body.device-mobile .tpl-device-home, .tpl-modal-body.device-tablet .tpl-device-home { display: block; }
.tpl-device-frame iframe { width: 100%; height: 100%; border: none; display: block; transition: opacity .3s; opacity: 0; }
.tpl-device-frame iframe.loaded { opacity: 1; }
/* Mode device (tablette/mobile) : le CV est rendu en largeur document et scalé */
.tpl-device-frame iframe.cv-scaled { position: absolute; top: 0; left: 0; }
.tpl-modal-loading {
 position: absolute; inset: 0; display: flex; flex-direction: column;
 align-items: center; justify-content: center; gap: 14px; background: #f3f6ff;
 z-index: 5; transition: opacity .3s; border-radius:inherit;
}
.tpl-modal-loading.hidden { opacity: 0; pointer-events: none; }
.tpl-spinner { width: 40px; height: 40px; border: 3px solid rgba(23,61,255,.15); border-top-color: var(--accent); border-radius:50%; animation: tplSpin .75s linear infinite; }
@keyframes tplSpin { to{transform:rotate(360deg)} }
.tpl-loading-text { font-size: .8rem; font-weight: 600; color: var(--text-3); }
.tpl-modal-bar {
 padding: 8px 16px; background: var(--sidebar); font-size: .68rem; color: rgba(255,255,255,.4);
 display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-shrink: 0; flex-wrap: wrap;
}
.tpl-modal-bar-left { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.tpl-modal-bar svg { width: 11px; height: 11px; color: var(--accent); flex-shrink: 0; }
.tpl-modal-bar strong { color: rgba(255,255,255,.7); }
.tpl-live-dot { width: 6px; height: 6px; border-radius:50%; background: #22c55e; box-shadow:0 1px 2px rgba(16,24,40,.08); flex-shrink: 0; }
.tpl-bar-badge { background: rgba(23,61,255,.25); color: rgba(255,255,255,.6); font-size: .6rem; font-weight: 600; padding: 2px 7px; border-radius:6px; border: 1px solid rgba(23,61,255,.3); }
.tpl-locked-banner {
 background: rgba(23,61,255,.12);
 border: 1px solid rgba(23,61,255,.3); padding: 8px 16px;
 display: none; align-items: center; gap: 8px; font-size: .78rem; color: #173dff; font-weight: 600; flex-shrink: 0;
}
.tpl-locked-banner.visible { display: flex; }
.tpl-locked-banner svg { width: 14px; height: 14px; flex-shrink: 0; }

/* MODAL UPGRADE TEMPLATE */
.upgrade-tpl-overlay {
 display: none; position: fixed; inset: 0; background: rgba(10,9,30,.78);
 z-index: 10003; align-items: flex-end; justify-content: center; padding: 0;
 backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); overscroll-behavior: contain;
}
.upgrade-tpl-overlay.show { display: flex; animation: smFadeIn .3s ease both; }
@keyframes smFadeIn { from{opacity:0} to{opacity:1} }
.upgrade-tpl-modal {
 background: #fff; border-radius:8px 8px 0 0; width: 100%; max-width: 100%;
 padding: 28px 20px 36px; text-align: center;
 box-shadow: 0 -20px 60px rgba(10,9,30,.3); animation: smUp .4s cubic-bezier(.22,1,.36,1) both;
 max-height: 92vh; overflow-y: auto;
}
@keyframes smUp { from{transform:translateY(40px);opacity:0} to{transform:translateY(0);opacity:1} }
.upgrade-tpl-modal::before { content: ''; display: block; width: 40px; height: 4px; background: rgba(0,0,0,.12); border-radius:2px; margin: 0 auto 20px; }
.upgrade-tpl-icon {
 width: 64px; height: 64px; border-radius:50%;
 background: #173dff;
 display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;
 box-shadow:0 1px 2px rgba(16,24,40,.08);
}
.upgrade-tpl-icon svg { width: 28px; height: 28px; stroke: #fff; fill: none; stroke-width: 2.5; }
.upgrade-tpl-title { font-family: var(--font-display); font-size: 1.2rem; font-weight: 400; color: var(--text); margin-bottom: 8px; }
.upgrade-tpl-sub { font-size: .85rem; color: var(--text-3); line-height: 1.6; margin-bottom: 20px; }
.upgrade-tpl-plan-name {
 display: inline-flex; align-items: center; gap: 6px;
 background: rgba(23,61,255,.1);
 border: 1px solid rgba(23,61,255,.3); border-radius:6px; padding: 6px 14px;
 font-size: .8rem; font-weight: 600; color: #173dff; margin-bottom: 20px;
}
.upgrade-tpl-actions { display: flex; flex-direction: column; gap: 10px; }
/* Ordinateur (13/12/2026) : fenêtre centrée et boutons sur une seule ligne, au lieu d'une feuille pleine largeur aux boutons empilés */
@media (min-width:641px){.upgrade-tpl-modal,.save-modal{max-width:560px;border-radius:16px;margin:auto;padding:30px 28px}.upgrade-tpl-modal::before,.save-modal::before{display:none}.upgrade-tpl-actions,.save-modal-actions{flex-direction:row;flex-wrap:nowrap;align-items:center}.upgrade-tpl-modal .upgrade-tpl-actions>*,.save-modal .save-modal-actions>*{flex:1 1 auto;width:auto;min-width:0;white-space:nowrap;margin:0!important}}

.btn-upgrade-now {
 display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%;
 padding: 14px 20px; border-radius:6px; background: #173dff;
 color: #fff; font-weight: 600; font-size: .92rem; transition: var(--transition);
 box-shadow:0 1px 2px rgba(16,24,40,.08); text-decoration: none; cursor: pointer; border: none;
}
.btn-upgrade-now:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-choose-other {
 display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%;
 padding: 12px 20px; border-radius:6px; background: var(--bg);
 border: 1.5px solid rgba(23,61,255,.2); color: var(--accent);
 font-weight: 600; font-size: .85rem; transition: var(--transition); cursor: pointer; font-family: var(--font-body);
}
/* 
 CV FORM GRID + LIVE PREVIEW PANEL
 Identique au dash-grid de portfolios.php :
 - Scroll naturel sur la colonne formulaire
 - Preview sticky bloquée au topbar lors du scroll
 */
.cv-form-grid {
 display: grid;
 grid-template-columns: 1fr;
 gap: 20px;
 align-items: start;
}
.cv-form-col {
 min-width: 0;
}
.cv-preview-panel {
 display: none;
}
.cv-prev-header {
 padding: 12px 16px;
 border-bottom: 1px solid var(--border-card);
 display: flex;
 align-items: center;
 justify-content: space-between;
 flex-shrink: 0;
 background: #f5f7ff;
}
.cv-prev-body{flex:1;overflow:hidden;display:flex;flex-direction:column;background:#e6ebfb;position:relative}
/* Scroll interne du preview — indépendant du formulaire, identique à .prev-live-scroll de portfolios.php */
.cv-prev-scroll{flex:1;overflow-y:auto;padding:10px 10px 14px;display:flex;flex-direction:column;gap:0;scrollbar-width:thin;scrollbar-color:rgba(23,61,255,.2) transparent}
.cv-prev-scroll::-webkit-scrollbar{width:4px}
.cv-prev-scroll::-webkit-scrollbar-thumb{background:rgba(23,61,255,.25);border-radius:4px}
/* DOCUMENT CV PREVIEW */
.cv-doc {
 background: #fff;
 border-radius:8px;
 box-shadow: 0 4px 20px rgba(0,0,0,.18);
 overflow: hidden;
 font-family: 'Nunito', sans-serif;
 font-size: 11px;
 color: #1a1a2c;
}
.cv-doc-header {
 background: var(--cv-grad, #3a5bff);
 padding: 16px 14px 14px;
 display: flex;
 align-items: center;
 gap: 12px;
 transition: background .4s;
}
.cv-doc-avatar {
 width: 46px; height: 46px;
 border-radius:50%;
 border: 2px solid rgba(255,255,255,.45);
 background: rgba(255,255,255,.2);
 flex-shrink: 0;
 display: flex;
 align-items: center;
 justify-content: center;
 font-weight: 600;
 font-size: 13px;
 color: #fff;
 overflow: hidden;
}
.cv-doc-avatar img { width: 100%; height: 100%; object-fit: cover; }
.cv-doc-head-info { flex: 1; min-width: 0; }
.cv-doc-name {
 font-family: var(--font-display);
 font-size: 13px;
 font-weight: 400;
 color: #fff;
 white-space: nowrap;
 overflow: hidden;
 text-overflow: ellipsis;
}
.cv-doc-poste {
 font-size: 9px;
 color: rgba(255,255,255,.75);
 margin-top: 2px;
 white-space: nowrap;
 overflow: hidden;
 text-overflow: ellipsis;
}
.cv-doc-contacts {
 display: flex;
 flex-wrap: wrap;
 gap: 4px;
 margin-top: 4px;
}
.cv-doc-contact {
 display: flex;
 align-items: center;
 gap: 3px;
 font-size: 8px;
 color: rgba(255,255,255,.65);
}
.cv-doc-contact svg { width: 8px; height: 8px; flex-shrink: 0; }
.cv-doc-body { padding: 12px 14px; }
.cv-doc-section { margin-bottom: 10px; }
.cv-doc-sec-title {
 font-size: 8px;
 font-weight: 600;
 letter-spacing: .1em;
 text-transform:none;
 color: var(--cv-primary, #173dff);
 border-bottom: 1.5px solid var(--cv-primary, #173dff);
 padding-bottom: 3px;
 margin-bottom: 7px;
 transition: color .4s, border-color .4s;
}
.cv-doc-profil {
 font-size: 9px;
 color: #4a5568;
 line-height: 1.6;
}
.cv-doc-item {
 padding: 5px 0;
 border-bottom: 1px solid rgba(0,0,0,.05);
}
.cv-doc-item:last-child { border-bottom: none; }
.cv-doc-item-title { font-size: 9.5px; font-weight: 600; color: #1a1a2c; }
.cv-doc-item-sub { font-size: 8.5px; color: var(--cv-primary, #173dff); margin-top: 1px; transition: color .4s; }
.cv-doc-item-date { font-size: 8px; color: #94a3b8; margin-top: 1px; }
.cv-doc-skills {
 display: flex;
 flex-wrap: wrap;
 gap: 4px;
}
.cv-doc-skill-pill {
 background: var(--cv-pill-bg, rgba(23,61,255,.1));
 color: var(--cv-primary, #173dff);
 font-size: 8px;
 font-weight: 600;
 padding: 2px 7px;
 border-radius:6px;
 border: 1px solid rgba(23,61,255,.12);
 transition: background .4s, color .4s;
}
.cv-doc-empty {
 font-size: 8.5px;
 color: #94a3b8;
 font-style: normal;
}
.cv-prev-url {
 padding: 6px 14px;
 background: var(--sidebar);
 display: flex;
 align-items: center;
 gap: 6px;
 font-size: .6rem;
 color: rgba(255,255,255,.4);
 flex-shrink: 0;
}
.cv-prev-url svg { width: 9px; height: 9px; color: var(--accent); }
/* Responsive — identique à portfolios.php */
@media(max-width:1280px){.cv-form-grid{grid-template-columns:1fr}.cv-preview-panel{display:none}}
.btn-choose-other:hover { background: var(--grad-soft); border-color: var(--accent); }
.btn-close-sm { background: none; border: none; color: var(--text-3); font-size: .82rem; margin-top: 8px; cursor: pointer; text-decoration: underline; padding: 8px; }
.btn-close-sm:hover { color: var(--text); }
/* Fenêtres d'abonnement : réglages téléphone */
@media (max-width: 480px) {
 .btn-get-link, .btn-pay-link { padding: 13px 16px; font-size: .85rem; gap: 6px; }
 .btn-get-link svg, .btn-pay-link svg { width: 16px !important; height: 16px !important; min-width: 16px; }
 .btn-preview-link { padding: 10px 16px; font-size: .8rem; }
}

/* Fenêtre « CV enregistré » : composant du CV Studio (studio.savedialog.js, public/css/cv-studio.css § 14). */
.btn-get-link {
 display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%;
 padding: 14px 20px; border-radius:6px; background: var(--grad); color: #fff;
 font-weight: 600; font-size: .92rem; transition: var(--transition);
 box-shadow:0 1px 2px rgba(16,24,40,.08); text-decoration: none; cursor: pointer; border: none; touch-action: manipulation;
}
.btn-get-link:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-pay-link {
 display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%;
 padding: 14px 20px; border-radius:6px; background: #22c55e; color: #fff;
 font-weight: 600; font-size: .92rem; transition: var(--transition);
 box-shadow:0 1px 2px rgba(16,24,40,.08); text-decoration: none; cursor: pointer; border: none; touch-action: manipulation;
}
.btn-pay-link:hover { transform:none; box-shadow:0 1px 2px rgba(16,24,40,.08); }
.btn-pay-link svg, .btn-get-link svg { width: 18px !important; height: 18px !important; min-width: 18px; min-height: 18px; flex-shrink: 0; }
.btn-preview-link {
 display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%;
 padding: 12px 20px; border-radius:6px; background: var(--bg);
 border: 1.5px solid rgba(23,61,255,.2); color: var(--accent);
 font-weight: 600; font-size: .85rem; transition: var(--transition); text-decoration: none; touch-action: manipulation;
}
.btn-preview-link:hover { background: var(--grad-soft); border-color: var(--accent); }
.btn-preview-link svg { width: 16px; height: 16px; }

/* 
 MODAL LOGOUT
 */
.modal-overlay { display: none; position: fixed; inset: 0; background: rgba(18,17,42,.6); backdrop-filter: blur(5px); z-index: 9999; align-items: center; justify-content: center; }
.modal-overlay.open { display: flex; animation: fadeIn .2s ease; }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }
.modal-box { background: var(--bg-card); border-radius:var(--radius-lg); padding: 36px 32px; max-width: 400px; width: calc(100% - 32px); text-align: center; box-shadow: var(--shadow-lg); animation: popUp .25s ease; }
@keyframes popUp { from{transform:translateY(16px);opacity:0} to{transform:translateY(0);opacity:1} }
.modal-icon { width: 60px; height: 60px; border-radius:8px; background: rgba(220,38,38,.08); display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; }
.modal-icon svg { width: 26px; height: 26px; stroke: #dc2626; fill: none; }
.modal-title { font-family: var(--font-display); font-size: 1.4rem; font-weight: 600; color: var(--text); margin-bottom: 8px; }
.modal-sub { font-size: .88rem; color: var(--text-3); line-height: 1.65; margin-bottom: 24px; }
.modal-actions { display: flex; gap: 10px; }
.modal-actions .btn-sm { flex: 1; justify-content: center; }





/* TOAST — même style que la notification du panneau admin
   (fond clair, bordure + icône colorées selon le type), en pleine largeur */
#toast {
 position: fixed; bottom: 20px; left: 16px; right: 16px; margin: 0 auto;
 max-width: 520px;
 background: #fff; color: #1a1916; padding: 14px 18px; border-radius:8px;
 font-size: .87rem; font-weight: 600; box-shadow: 0 8px 24px rgba(26,31,54,.14);
 display: flex; align-items: center; gap: 10px; z-index: 10002;
 border: 1.5px solid rgba(0,0,0,.08);
 transition: transform .35s cubic-bezier(.22,1,.36,1), opacity .3s; opacity: 0; pointer-events: none;
 transform: translateY(70px);
}
#toast.show { transform: translateY(0); opacity: 1; pointer-events: auto; }
#toast.success { border-color: #06d6a0; }
#toast.success svg { stroke: #06d6a0 !important; }
#toast.error { border-color: #ef233c; }
#toast.error svg { stroke: #ef233c !important; }
#toast svg { width: 18px; height: 18px; flex-shrink: 0; }

/* 
 RESPONSIVE
 */
@media(max-width:1024px){.topbar{left:0;right:0;}.main{margin-left:0;}.content{padding:16px;}.topbar{padding:0 14px;}}

@media(max-width:768px){.form-row{grid-template-columns:1fr;}.dash-welcome-text h1{font-size:1.3rem;}.topbar{height:56px;}.template-row{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;scroll-snap-type:x mandatory;gap:8px!important;padding-bottom:8px;grid-template-columns:unset!important;touch-action:pan-x;}.template-item{flex:0 0 calc(25% - 6px)!important;min-width:calc(25% - 6px)!important;scroll-snap-align:start;touch-action:manipulation!important;}.btn-save-topbar span{display:none;}.btn-save-topbar{padding:10px 14px;font-size:.8rem;gap:5px;}.form-actions{flex-direction:column;}.form-actions .btn-save,.form-actions .btn-secondary{width:100%;justify-content:center;}.btn-inline-newtab span{display:none;}.btn-inline-newtab{padding:8px 12px;}.inline-preview-topbar{padding:8px 12px;gap:8px;}}

@media(max-width:600px){:root{--header-h:56px;}.content{padding:12px 10px;max-width:100%;box-sizing:border-box;overflow-x:hidden;}.topbar{padding:0 10px;gap:6px;}.topbar-left{gap:8px;flex:1;min-width:0;}.topbar-title{font-size:.9rem;}.topbar-breadcrumb{display:none;}.btn-save-topbar{display:none;}.btn-save-topbar-icon{display:flex;}.panel{padding:16px 12px;max-width:100%;box-sizing:border-box;}.form-row{grid-template-columns:1fr;}.template-row{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;scroll-snap-type:x mandatory;gap:8px!important;padding-bottom:10px;grid-template-columns:unset!important;touch-action:pan-x;}.template-item{flex:0 0 calc(25% - 6px)!important;min-width:calc(25% - 6px)!important;scroll-snap-align:start;touch-action:manipulation!important;}.template-thumb{height:72px;}.modal-box{padding:24px 16px 32px;}
/* tpl-modal responsive */
.tpl-modal{border-radius:8px 8px 0 0;height:94vh;}.tpl-modal-header{padding:10px 12px;gap:6px;min-height:52px;}.tpl-modal-title{font-size:.82rem;}.tpl-modal-title span strong{display:none;}.tpl-dev-btn[data-device="tablet"]{display:none;}.tpl-urlbar-dots{display:none;}.tpl-urlbar-inner{font-size:.65rem;}.tpl-modal-body.device-mobile .tpl-device-frame,.tpl-modal-body.device-tablet .tpl-device-frame{width:100%;height:100%;border-radius:0;border:none;margin:0;}.tpl-device-notch,.tpl-device-home{display:none!important;}.tpl-modal-body:not(.device-mobile):not(.device-tablet){overflow-x:auto;align-items:flex-start;justify-content:flex-start;}.tpl-modal-body:not(.device-mobile):not(.device-tablet) .tpl-device-frame{min-width:960px;width:960px;height:100%;}.tpl-device-wrap{padding:2px;}.tpl-dev-btn{width:26px;height:26px;}
/* btn-tpl-select responsive */
.btn-tpl-select{padding:7px 12px;font-size:.72rem;}
/* cv-tpl-modal responsive */
.cv-tpl-modal{height:94vh;height:94dvh;}.cv-tpl-modal-header{padding:10px 12px;}.cv-tpl-modal-title{font-size:.82rem;}.btn-cv-tpl-select{padding:7px 12px;font-size:.72rem;}
.upgrade-tpl-modal{padding:24px 16px 32px;}.form-actions{flex-direction:column;}.form-actions .btn-save,.form-actions .btn-secondary{width:100%;justify-content:center;}.inline-preview-topbar{padding:8px 12px;gap:6px;}.inline-preview-title{font-size:.82rem;}.btn-inline-newtab{padding:7px 10px;font-size:.75rem;}.btn-inline-newtab span,.btn-inline-newtab svg + *{display:none;}.cv-tpl-card{flex:0 0 110px;width:110px;min-width:110px;}.cv-tpl-thumb{height:95px;}}

@media(max-width:420px){.template-item{flex:0 0 80px!important;min-width:80px!important;max-width:80px!important;touch-action:manipulation!important;}.template-thumb{height:68px;}.topbar-title{font-size:.82rem;}.tpl-bar-badge:last-child{display:none;}.btn-save-topbar-icon{display:flex;}.tpl-modal-header{padding:8px 10px;}.tpl-dev-btn{width:24px;height:24px;}.btn-tpl-close{width:30px;height:30px;font-size:.85rem;}.cv-tpl-modal-header{padding:8px 10px;}.btn-cv-tpl-close{width:30px;height:30px;}}







</style>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/cv-studio.css?v=<?= @filemtime(public_path('css/cv-studio.css')) ?>">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-uniform.css?v=<?= @filemtime(public_path('css/ph-uniform.css')) ?>">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/ph-buttons.css?v=<?= @filemtime(public_path('css/ph-buttons.css')) ?>">
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/cv-list.css?v=<?= @filemtime(public_path('css/cv-list.css')) ?>">
<!-- D-060 : champs qui s'agrandissent quand le texte dépasse la largeur -->
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-champ-auto.css?v=<?= (int) @filemtime(public_path('css/ph-champ-auto.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-champ-auto.js?v=<?= (int) @filemtime(public_path('js/ph-champ-auto.js')) ?>" defer></script>
<style>
/* L'ancien aperçu par défaut (bleu) n'apparaît plus jamais */
.cv-preview-panel #cvPrevBody,.cv-preview-panel .cv-prev-header{display:none!important}
/* Rien n'apparaît avant la mise en page finale : indicateur de chargement, puis tout d'un coup */
body.cv-editor-mode:not(.cvs-ready) .main{visibility:hidden;animation:cvsSecours 0s 12s forwards}
body.cv-editor-mode:not(.cvs-ready)::after{content:"";position:fixed;left:50%;top:50%;width:38px;height:38px;margin:-19px;border:4px solid rgba(23,61,255,.2);border-top-color:#173dff;border-radius:50%;animation:cvsTourne .8s linear infinite,cvsCache 0s 12s forwards}
@keyframes cvsSecours{to{visibility:visible}}
@keyframes cvsTourne{to{transform:rotate(360deg)}}
@keyframes cvsCache{to{visibility:hidden}}
</style>
</head>
<?php $cvEditorMode = ((int)($cvId ?? 0) > 0) || (string) request()->query('nouveau', '') !== ''; ?>
<body class="cv-page <?= $cvEditorMode ? 'cv-editor-mode' : 'cv-list-mode' ?>" data-phb-theme="blue"> <!-- LOGOUT MODAL -->

<script>

function openLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.add("open");}
function closeLogoutModal(){var m=document.getElementById("logoutModal");if(m)m.classList.remove("open");}
</script>
<div class="modal-overlay" id="logoutModal"> <div class="modal-box"> <div class="modal-icon"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"> <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/> <polyline points="16 17 21 12 16 7"/> <line x1="21" y1="12" x2="9" y2="12"/> </svg> </div> <div class="modal-title">Se déconnecter ?</div> <div class="modal-sub">Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.</div> <div class="modal-actions"> <button type="button" class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button> <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a> </div> </div></div>

<?php include resource_path('views/user/partials/share-modal.php'); ?>
</div><!-- SIDEBAR -->
<?php $ph_nav_hide_mobile = false; include resource_path('views/user/partials/sidebar.php'); ?> <!-- MAIN -->
<div class="main"> <header class="topbar"> <a href="<?= BASE_PATH ?>/utilisateur/cv" class="cv-tb-back" title="Retour à mes CV"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> <span>CV</span> </a> <div class="cv-tb-center"> <span id="cvTbName"><?= htmlspecialchars(trim(($pfPrenom ?? '') . ' ' . ($pfNom ?? '')) ?: 'CV sans titre') ?></span> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" title="Enregistré"><path d="M18 10h-1.26A8 8 0 109 20h9a5 5 0 000-10z"/></svg> </div> <div class="topbar-left"><div> <div class="topbar-title"><span class="t-edit"><?= $cvId > 0 ? 'Modifier mon CV' : 'Créer un CV' ?></span><span class="t-list">Mes CV</span></div> <div class="topbar-breadcrumb">Accueil &rsaquo; <span class="t-edit"><?= $cvId > 0 ? 'Modifier mon CV' : 'Créer un CV' ?></span><span class="t-list">Mes CV</span></div> </div> </div> <div class="topbar-right"> <div class="cv-tb-tools"> <div class="cv-tb-undo"> <button type="button" class="cv-tb-ico" data-studio-action="undo" disabled title="Annuler"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 00-4-4H4"/></svg> </button> <button type="button" class="cv-tb-ico" data-studio-action="redo" disabled title="Rétablir"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 14 20 9 15 4"/><path d="M4 20v-7a4 4 0 014-4h12"/></svg> </button> </div> <div class="cv-tb-langwrap"> <button type="button" class="cv-tb-lang" data-studio-action="lang" title="Langue, date et format de page" aria-haspopup="listbox" aria-expanded="false"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8l6 6"/><path d="M4 14l6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="M22 22l-5-10-5 10"/><path d="M14 18h6"/></svg> <b>FR</b> <svg class="cv-tb-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg> </button> </div> <div class="cv-tb-menu-wrap"> <button type="button" class="cv-tb-ico" id="cvTbMenuBtn" data-studio-action="menu" title="Plus d'actions" aria-haspopup="true" aria-expanded="false"> <svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg> </button> <div class="cv-tb-menu" id="cvTbMenu" role="menu"> <button type="button" role="menuitem" data-studio-action="rename"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg> Renommer </button> <button type="button" role="menuitem" data-studio-action="share"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg> Partager </button> <button type="button" role="menuitem" data-studio-action="duplicate"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/></svg> Dupliquer </button> </div> </div> </div> <?php if (!$cvFormFrozen): ?> <button type="button" class="btn-save-topbar" onclick="saveCV()" id="btnSaveTop"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"> <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v13a2 2 0 01-2 2z"/> <polyline points="17 21 17 13 7 13 7 21"/> <polyline points="7 3 7 8 15 8"/> </svg> <span>Enregistrer</span> </button> <button type="button" class="btn-save-topbar-icon" onclick="saveCV()" id="btnSaveTopIcon" title="Enregistrer" aria-label="Enregistrer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"> <path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v13a2 2 0 01-2 2z"/> <polyline points="17 21 17 13 7 13 7 21"/> <polyline points="7 3 7 8 15 8"/> </svg> </button> <?php endif; ?> <button type="button" class="cv-tb-dl" data-studio-action="download" id="btnDownloadTop"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> <span>Télécharger</span> </button> </div> </header> <div class="content"> <?php if ($cv_limit_reached && $cvId === 0): ?>
<div class="limit-hero">
  <div class="limit-hero-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
  </div>
  <div class="limit-hero-body">
    <h2 class="limit-hero-title">Limite de CV atteinte</h2>
    <p class="limit-hero-text">
      Votre plan <strong><?= htmlspecialchars($user_plan_name) ?></strong> autorise au maximum <strong><?= $nombre_cv_max ?> CV<?= $nombre_cv_max > 1 ? 's' : '' ?></strong>, et vous en avez déjà créé <strong><?= $cv_count ?></strong>. C'est pour ça que vous ne trouvez pas le formulaire de création plus bas : il n'est pas caché, il est simplement verrouillé tant que vous êtes sur ce plan.
    </p>
    <p class="limit-hero-text limit-hero-sub">
      Vous pouvez toujours consulter et gérer vos CV existants ci-dessous. Pour en créer un nouveau, passez à un plan supérieur.
    </p>
    <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="limit-hero-cta">Voir les plans disponibles →</a>
  </div>
</div>
<?php endif; ?>
<?php if ($cvIsReadOnly): ?> <div class="pub-banner" style="background:rgba(23,61,255,.08);border-color:rgba(23,61,255,.25);color:#173dff;"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg> <div class="pub-banner-text"> Mode lecture seule — ce CV a été partagé avec vous, vous ne pouvez pas le modifier.</div> </div> <?php endif; ?> <!-- WELCOME --> <div class="dash-welcome"> <div class="dash-welcome-text"> <h1><em class="t-edit"><?= $cvId > 0 ? 'Modifier mon' : 'Créer un' ?> </em><em class="t-list">Mes </em><span>CV</span> </h1> <p>Construisez un CV professionnel et démarquez-vous</p> </div> </div> <?php /* Bandeau « Votre CV est publié ! » retiré à la demande (13/12/2026) : le lien public reste dans « Partager » et le menu ⋮. Composant gardé : partials/cv-published-banner.php */ ?> <div id="cvModifAlertZone" data-live="cvLimitZone"><?php if ($modif_limit_reached): ?>
<div class="limit-hero">
  <div class="limit-hero-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
  </div>
  <div class="limit-hero-body">
    <h2 class="limit-hero-title">Nouvelles versions de ce CV : téléchargement à débloquer</h2>
    <p class="limit-hero-text">
      Votre plan <strong><?= htmlspecialchars($user_plan_name) ?></strong> autorise <strong><?= $nb_tentatives_modification ?> modification(s)</strong> par CV, et vous les avez toutes téléchargées. Vous pouvez continuer à modifier ce CV : tout est enregistré automatiquement. Pour télécharger la nouvelle version, débloquez-la.
    </p>
    <p class="limit-hero-text limit-hero-sub">Deux options pour continuer :</p>
    <div class="limit-hero-actions">
      <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="limit-hero-cta">Passer à un plan payant →</a>
      <?php if (!empty($pfSlug)): ?>
      <a href="<?= BASE_PATH ?>/utilisateur/payer_cv/<?= $pfSlug ?>" class="limit-hero-cta-outline">Débloquer pour <?= number_format($prix_creation_cv,0,',',' ') ?> <?= htmlspecialchars($devise_cv) ?> →</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php elseif ($nb_tentatives_modification > 0 && $cvId > 0 && $modifs_restantes <= 2): ?>
<div class="limit-hero warn">
  <div class="limit-hero-icon">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
  </div>
  <div class="limit-hero-body">
    <h2 class="limit-hero-title">Il vous reste <?= $modifs_restantes ?> version(s) modifiée(s) à télécharger</h2>
    <p class="limit-hero-text">Votre plan <strong><?= htmlspecialchars($user_plan_name) ?></strong> limite le nombre de versions modifiées que vous pouvez télécharger. Vos modifications, elles, sont toujours enregistrées.</p>
    <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="limit-hero-cta">Passer à un plan payant →</a>
  </div>
</div>
<?php endif; ?> </div> <!-- 
 FORMULAIRE + PREVIEW GRID
 (carousel, prefill et formulaire dans la colonne gauche)
 --> <div class="cv-form-grid"> <!-- COLONNE FORMULAIRE --> <div class="cv-form-col"> <!-- 
 MES CV — liste (3 présentations) : resources/views/user/partials/cv-list.php, public/css/cv-list.css, public/js/cv-studio/studio.list.js
 --> <?php include resource_path('views/user/partials/cv-list.php'); ?>

<div <?= $cvFormFrozen ? 'style="pointer-events:none;opacity:.6;user-select:none;"' : '' ?>>
<!-- INFOS PERSONNELLES --> <div class="panel"> <div class="panel-header"> <div> <div class="panel-title">Informations personnelles</div> <div class="panel-sub">Ces informations apparaîtront sur votre CV</div> </div> </div> <!-- Identité : colonne « Photo » (128 px) à gauche, Nom/Prénom et Titre/Slug à droite (même disposition que cv.fr). Le ⋮ de la photo est ajouté dans .cvf-lbl par studio.photo.js ; #photoPreview reste l'ancre des anciens scripts. --> <div class="cvp-id"> <div class="cvp-photo-col"> <div class="cvf-lbl" id="cvpPhotoLbl"><span class="form-label">Photo</span></div> <label class="photo-upload-area" for="photoInput" title="Photo du CV"> <div class="photo-preview" id="photoPreview"><?php if ($pfPhotoUrl): ?><img src="<?= htmlspecialchars($pfPhotoUrl) ?>" alt=""><?php else: ?><span class="cvp-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h2l1.5-2H13"/><circle cx="12" cy="13" r="3.5"/><path d="M18 2.5v6M15 5.5h6"/></svg></span><?php endif; ?></div> <input type="file" id="photoInput" accept="image/*" style="display:none" onchange="handlePhotoUpload(this)"> </label> <template id="photoPlaceholderTpl"><span class="cvp-ph"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h2l1.5-2H13"/><circle cx="12" cy="13" r="3.5"/><path d="M18 2.5v6M15 5.5h6"/></svg></span></template> </div> <div class="cvp-id-fields"> <div class="form-row"> <div class="form-group"> <label class="form-label" for="inp-prenom">Prénom</label> <input type="text" class="form-input" placeholder="Ex: Jean" id="inp-prenom" value="<?= $pfPrenom ?>"> </div> <div class="form-group"> <label class="form-label" for="inp-nom">Nom de famille</label> <input type="text" class="form-input" placeholder="Ex: Dupont" id="inp-nom" value="<?= $pfNom ?>"> </div> </div> <div class="form-row"> <div class="form-group" style="grid-column:1/-1"> <label class="form-label">Titre / Poste visé</label> <input type="text" class="form-input" placeholder="Ex: Développeur Full Stack Senior" id="inp-titre" value="<?= $pfTitre ?>"> </div> </div> </div> </div> <div class="form-row"> <div class="form-group" data-cvopt="Date de naissance" data-cvopt-zone="perso"> <label class="form-label">Date de naissance</label> <input type="date" class="form-input" id="inp-ddn" value="<?= $pfDdn ?>"> </div> <div class="form-group" data-cvopt="Lieu de naissance" data-cvopt-zone="perso"> <label class="form-label">Lieu de naissance</label> <input type="text" class="form-input" placeholder="Ex: Bamako, Mali" id="inp-lieu-naissance" value="<?= $pfLieuNaissance ?>"> </div> </div> <div class="form-row"> <div class="form-group" data-cvopt="Nationalité" data-cvopt-zone="perso"> <label class="form-label">Nationalité</label> <input type="text" class="form-input" placeholder="Ex: Béninoise" id="inp-nationalite" value="<?= $pfNationalite ?>"> </div> </div> <div class="form-row"> <div class="form-group" data-cvopt="Genre" data-cvopt-zone="perso"> <label class="form-label">Genre</label> <select class="form-select" id="inp-genre"> <option value="">— Non précisé —</option> <option value="homme" <?= ($pf['genre']??'')==='homme'?'selected':'' ?>>Homme</option> <option value="femme" <?= ($pf['genre']??'')==='femme'?'selected':'' ?>>Femme</option> <option value="autre" <?= ($pf['genre']??'')==='autre'?'selected':'' ?>>Autre</option> </select> </div> <div class="form-group" data-cvopt="Situation matrimoniale" data-cvopt-zone="perso"> <label class="form-label">Situation matrimoniale</label> <?php $__smKnown = ['celibataire','celibataire_sans_enfant','celibataire_avec_enfant','marie','divorce','veuf','concubinage','pacse']; $__smCustom = ($pfSituationMatrimoniale !== '' && !in_array($pfSituationMatrimoniale, $__smKnown, true)); ?><select class="form-select" id="inp-situation-matrimoniale"> <option value="">— Non précisé —</option> <option value="celibataire" <?= $pfSituationMatrimoniale==='celibataire'?'selected':'' ?>>Célibataire</option> <option value="celibataire_sans_enfant" <?= $pfSituationMatrimoniale==='celibataire_sans_enfant'?'selected':'' ?>>Célibataire sans enfant</option> <option value="celibataire_avec_enfant" <?= $pfSituationMatrimoniale==='celibataire_avec_enfant'?'selected':'' ?>>Célibataire avec enfant</option> <option value="marie" <?= $pfSituationMatrimoniale==='marie'?'selected':'' ?>>Marié(e)</option> <option value="divorce" <?= $pfSituationMatrimoniale==='divorce'?'selected':'' ?>>Divorcé(e)</option> <option value="veuf" <?= $pfSituationMatrimoniale==='veuf'?'selected':'' ?>>Veuf / Veuve</option> <option value="concubinage" <?= $pfSituationMatrimoniale==='concubinage'?'selected':'' ?>>En concubinage</option> <option value="pacse" <?= $pfSituationMatrimoniale==='pacse'?'selected':'' ?>>Pacsé(e)</option> <option value="__autre" <?= $__smCustom?'selected':'' ?>>Autre (je précise)</option> </select> </div> </div> <div class="form-group sm-custom-wrap" id="smCustomWrap" <?= $__smCustom?'':'style="display:none"' ?>> <label class="form-label" for="inp-situation-matrimoniale-custom">Précisez votre situation</label> <input type="text" class="form-input" id="inp-situation-matrimoniale-custom" maxlength="30" autocomplete="off" placeholder="Ex : Union libre, Séparé(e)…" value="<?= $__smCustom ? $pfSituationMatrimoniale : '' ?>"> </div> <div class="form-group"> <label class="form-label">Localisation</label> <input type="text" class="form-input" placeholder="Cotonou, Bénin" id="inp-localisation" value="<?= $pfLocalisation ?>"> </div> <div class="cvopt-chips" data-cvopt-zone="perso" aria-label="Champs facultatifs"></div> <div class="panel-divider"></div> <!-- CONTACT --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg> Coordonnées
 </div> <div class="section-block-sub">Vos contacts professionnels</div> <div class="form-row"> <div class="form-group"> <label class="form-label">Email</label> <input type="email" class="form-input" placeholder="votre@email.com" id="inp-email" value="<?= $pfEmail ?>"> </div> <div class="form-group"> <label class="form-label">Téléphone</label> <input type="tel" class="form-input" placeholder="+229 XX XX XX" id="inp-telephone" value="<?= $pfTelephone ?>"> </div> </div> <div class="form-row"> <div class="form-group" data-cvopt="WhatsApp" data-cvopt-zone="contact"> <label class="form-label">WhatsApp</label> <input type="tel" class="form-input" placeholder="+229 XX XX XX" id="inp-whatsapp" value="<?= $pfWhatsapp ?>"> <div class="input-hint">Exemple : +229 90 00 00 00 (avec l'indicatif du pays)</div> </div> <div class="form-group" data-cvopt="LinkedIn" data-cvopt-zone="contact"> <label class="form-label">LinkedIn</label> <input type="url" class="form-input" placeholder="https://linkedin.com/in/..." id="inp-linkedin" value="<?= $pfLinkedin ?>"> <div class="input-hint">Exemple : linkedin.com/in/jean-dupont</div> </div> </div> <div class="form-row"> <div class="form-group" data-cvopt="GitHub" data-cvopt-zone="contact"> <label class="form-label">GitHub</label> <input type="url" class="form-input" placeholder="https://github.com/..." id="inp-github" value="<?= $pfGithub ?>"> <div class="input-hint">Exemple : github.com/jeandupont</div> </div> <div class="form-group" data-cvopt="Site internet" data-cvopt-zone="contact"> <label class="form-label">Site internet</label> <input type="url" class="form-input" placeholder="https://..." id="inp-portfolio-url" value="<?= $pfPortfolioUrl ?>"> <div class="input-hint">Exemple : jeandupont.dev (le lien s'ouvrira correctement même sans "https://")</div> </div> </div> <div class="cvopt-chips" data-cvopt-zone="contact" aria-label="Liens facultatifs"></div> <div class="panel-divider"></div> <!-- PROFIL --> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg> Profil professionnel
 </div> <div class="section-block-sub">Résumé et objectif de carrière</div> <div class="form-group"> <label class="form-label">Résumé professionnel</label> <textarea class="form-textarea" id="inp-profil" placeholder="Décrivez votre profil en quelques lignes..." style="min-height:110px"><?= $pfProfil ?></textarea> </div> <div class="form-group"> <label class="form-label">Objectif professionnel</label> <textarea class="form-textarea" id="inp-objectif" placeholder="Quel est votre objectif de carrière ?"><?= $pfObjectif ?></textarea> </div> </div> <!-- EXPÉRIENCES --> <div class="panel"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg> Expériences professionnelles
 </div> <div class="section-block-sub">Vos postes et missions</div> <div class="dynamic-section" id="experienceSect"></div> <p class="dyn-sort-hint" id="experienceSect-hint">Glisser pour réordonner</p> <button type="button" class="btn-add-dyn" onclick="addExperience()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Ajouter une expérience
 </button> </div> <!-- FORMATIONS --> <div class="panel"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg> Formations académiques
 </div> <div class="section-block-sub">Diplômes et établissements</div> <div class="dynamic-section" id="formationSect"></div> <p class="dyn-sort-hint" id="formationSect-hint">Glisser pour réordonner</p> <button type="button" class="btn-add-dyn" onclick="addFormation()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Ajouter une formation
 </button> </div> <!-- COMPÉTENCES --> <div class="panel"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg> Compétences
 </div> <div class="section-block-sub">Vos savoir-faire techniques et soft skills</div> <div class="dynamic-section" id="competenceSect"></div> <p class="dyn-sort-hint" id="competenceSect-hint">Glisser pour réordonner</p> <button type="button" class="btn-add-dyn" onclick="addCompetence()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Ajouter une compétence
 </button> </div> <!-- PROJETS --> <div class="panel"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg> Logiciels
 </div> <div class="section-block-sub">Les logiciels que vous maîtrisez</div> <div class="dynamic-section" id="projetSect"></div> <p class="dyn-sort-hint" id="projetSect-hint">Glisser pour réordonner</p> <button type="button" class="btn-add-dyn" onclick="addProjet()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Ajouter un logiciel
 </button> </div> <!-- LANGUES --> <div class="panel"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 014 10 15.3 15.3 0 01-4 10 15.3 15.3 0 01-4-10 15.3 15.3 0 014-10z"/></svg> Langues parlées
 </div> <div class="section-block-sub">Niveau maîtrise par langue</div> <div class="dynamic-section" id="langueSect"></div> <p class="dyn-sort-hint" id="langueSect-hint">Glisser pour réordonner</p> <button type="button" class="btn-add-dyn" onclick="addLangue()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Ajouter une langue
 </button> </div> <!-- CERTIFICATIONS --> <div class="panel"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg> Certifications
 </div> <div class="section-block-sub">Diplômes et certifications professionnelles</div> <div class="dynamic-section" id="certifSect"></div> <p class="dyn-sort-hint" id="certifSect-hint">Glisser pour réordonner</p> <button type="button" class="btn-add-dyn" onclick="addCertification()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Ajouter une certification
 </button> </div> <!-- INTÉRÊTS --> <div class="panel"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg> Centres d'intérêt
 </div> <div class="section-block-sub">Ce que vous aimez faire en dehors du travail</div> <div class="dynamic-section" id="interetSect"></div> <p class="dyn-sort-hint" id="interetSect-hint">Glisser pour réordonner</p> <button type="button" class="btn-add-dyn" onclick="addInteret()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Ajouter un intérêt
 </button> </div> <!-- RÉFÉRENCES --> <div class="panel"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg> Références professionnelles
 </div> <div class="dynamic-section" id="refSect"></div> <p class="dyn-sort-hint" id="refSect-hint">Glisser pour réordonner</p> <button type="button" class="btn-add-dyn" onclick="addReference()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Ajouter une référence
 </button> </div> <!-- SECTIONS DU CV (titres + ordre) --> <div class="panel cv-panel-sections" id="cvSectionsPanel"> <style>
 .cvs-note{font-size:.76rem;color:var(--text-3);margin:2px 0 12px}
 .cvs-group{font-size:.78rem;font-weight:600;margin:14px 0 8px;color:var(--text-2,var(--text))}
 .cvs-row{display:flex;align-items:center;gap:8px;margin-bottom:8px}
 .cvs-row .form-input{flex:1;min-width:0}
 .cvs-mv{border:1.5px solid var(--border,#e5e7eb);background:var(--surface,#fff);color:inherit;border-radius:8px;width:34px;height:34px;cursor:pointer;font-size:.8rem;line-height:1;flex-shrink:0}
 .cvs-mv:disabled{opacity:.35;cursor:default}
 .cvs-reset{background:none;border:1.5px dashed var(--accent,#173dff);color:var(--accent,#173dff);border-radius:10px;padding:7px 12px;font-size:.78rem;font-weight:600;cursor:pointer;margin-top:6px}
 </style> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg> Sections du CV </div> <div class="section-block-sub">Renommez les sections et changez leur ordre d'affichage</div> <div class="cvs-note">La liste dépend du modèle choisi. Une section sans contenu n'apparaît pas sur le CV. Si vous effacez un titre, le titre d'origine du modèle est utilisé.</div> <?php
 $cvsTplMap = [];
 foreach ($cvTemplates as $cvsT) { $cvsTplMap[(int)$cvsT['id']] = cvLayoutKey(($cvsT['file_path'] ?? '') ?: ($cvsT['slug'] ?? '')); }
 $cvsLayouts = [];
 foreach (cvLayouts() as $cvsK => $cvsL) { $cvsLayouts[$cvsK] = []; foreach ($cvsL as $cvsKey => $cvsD) $cvsLayouts[$cvsK][] = ['key' => $cvsKey, 'label' => $cvsD['label'], 'col' => $cvsD['col']]; }
 $cvsSaved = cvLoadSectionConfig(isset($pf) && is_array($pf) ? $pf : []);
 ?> <div id="cvsBody"></div> <button type="button" class="cvs-reset" onclick="cvsReset()">Rétablir les titres et l'ordre d'origine</button> </div> <!-- MODÈLE DE CV --> <div class="panel cv-panel-models"> <div class="section-block-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg> Choisir un modèle de CV
 </div> <div class="section-block-sub"> Les modèles <strong style="color:var(--accent)">disponibles</strong> pour votre plan <strong style="color:var(--accent)"><?= htmlspecialchars($user_plan_name) ?></strong> sont accessibles directement. Les modèles verrouillés nécessitent un abonnement supérieur.
 </div> <?php
 // Pré-sélection du modèle Classique par défaut si aucun template assigné
 // (fallback sur le premier template accessible seulement si Classique est indisponible)
 $defaultTemplateId = $pfTemplateId;
 if ($defaultTemplateId === 0 && !empty($classiqueTemplateId) && in_array($classiqueTemplateId, $userCvTemplateIds, true)) {
 $defaultTemplateId = $classiqueTemplateId;
 } elseif ($defaultTemplateId === 0 && !empty($userCvTemplateIds)) {
 $defaultTemplateId = $userCvTemplateIds[0];
 }
 ?> <input type="hidden" id="selectedTemplateId" value="<?= $defaultTemplateId ?>"> <?php if (empty($cvTemplates)): ?> <div style="padding:24px 16px;text-align:center;color:var(--text-3);font-size:.82rem;border:2px dashed rgba(23,61,255,.2);border-radius:var(--radius);margin-top:14px"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:36px;height:36px;margin:0 auto 8px;display:block;opacity:.4;stroke:var(--accent)"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg> <p>Aucun modèle disponible pour le moment.</p> </div> <?php else: ?> <div class="cv-tpl-cards-grid" id="cvTemplateGrid"> <?php foreach ($cvTemplates as $idx => $tpl):
 $tplId = (int)$tpl['id'];
 $tplName = htmlspecialchars($tpl['nom']);
 $tplSlug = htmlspecialchars($tpl['slug']);
 $tplPrix = (float)($tpl['abonnement_prix'] ?? 0);
 $isUserPlan = in_array($tplId, $userCvTemplateIds);
 $planBadge = !$isUserPlan ? htmlspecialchars($tpl['abonnement_nom'] ?? 'Premium') : '';
 $isSelected = ($defaultTemplateId > 0) ? ($tplId === $defaultTemplateId) : ($idx === 0 && $isUserPlan);
 $palette = extractCvTemplateColors($tpl['slug']);
 $jsData = json_encode([
 'id' => $tplId,
 'name' => $tpl['nom'],
 'slug' => $tpl['slug'],
 'userPlan' => $isUserPlan,
 'planName' => $tpl['abonnement_nom'] ?? '',
 'planPrix' => $tplPrix,
 'primary' => $palette['primary'],
 'secondary'=> $palette['secondary'],
 'heroBg' => $palette['heroBg'],
 'pillBg' => $palette['pillBg'],
 'bodyBg' => $palette['bodyBg'],
 'cardBg' => $palette['cardBg'],
 ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
 ?> <div class="cv-tpl-card<?= $isSelected ? ' cv-tpl-selected' : '' ?><?= !$isUserPlan ? ' cv-tpl-locked' : '' ?>"
 id="cv-tpl-btn-<?= $tplId ?>"
 data-tpl='<?= $jsData ?>'
 onclick="selectCvTplCard(this)"
 title="<?= $tplName ?><?= !$isUserPlan ? ' — Nécessite le plan ' . htmlspecialchars($tpl['abonnement_nom'] ?? 'Premium') : '' ?>"> <div class="cv-tpl-thumb" style="background:<?= htmlspecialchars($palette['heroBg']) ?>"> <div class="cv-tpl-mockup"> <div class="cv-tpl-mock-header" style="background:<?= htmlspecialchars($palette['heroBg']) ?>"> <div class="cv-tpl-mock-avatar"></div> <div class="cv-tpl-mock-info"> <div class="cv-tpl-mock-line wide" style="background:rgba(255,255,255,.9)"></div> <div class="cv-tpl-mock-line med" style="background:rgba(255,255,255,.55)"></div> </div> </div> <div class="cv-tpl-mock-body"> <div class="cv-tpl-mock-section"> <div class="cv-tpl-mock-stitle" style="background:<?= htmlspecialchars($palette['primary']) ?>"></div> <div class="cv-tpl-mock-line full"></div> <div class="cv-tpl-mock-line wide"></div> </div> <div class="cv-tpl-mock-section"> <div class="cv-tpl-mock-stitle" style="background:<?= htmlspecialchars($palette['primary']) ?>"></div> <div class="cv-tpl-mock-line full"></div> <div class="cv-tpl-mock-line med"></div> </div> </div> </div> <div class="cv-tpl-badges"> <?php if (!$isUserPlan): ?> <span class="cv-tpl-badge cv-tpl-locked-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg><?= $planBadge ?></span> <?php else: ?> <span class="cv-tpl-badge cv-tpl-free-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>Disponible</span> <?php endif; ?> </div> <?php if ($isSelected): ?><div class="cv-tpl-selected-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg></div><?php endif; ?> </div> <div class="cv-tpl-footer"> <span class="cv-tpl-name"><?= $tplName ?></span> <?php if ($isSelected): ?><span class="cv-tpl-chosen-tag">Sél.</span><?php endif; ?> </div> <div class="cv-tpl-hover-overlay"><span class="cv-tpl-hover-hint" onclick="event.stopPropagation(); openCvTplPreview(JSON.parse(this.closest('.cv-tpl-card').dataset.tpl))" style="pointer-events:auto;cursor:pointer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Voir l'aperçu</span></div> </div> <?php endforeach; ?> </div> <?php endif; ?> <div class="cv-tpl-selected-summary" id="cvSelectedTplSummary" style="<?= $defaultTemplateId ? '' : 'display:none' ?>">
 <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
 <span>Modèle sélectionné : <strong id="cvSelectedTplName"><?php
   $__defTplName = '';
   foreach ($cvTemplates as $__t) { if ((int)$__t['id'] === $defaultTemplateId) { $__defTplName = $__t['nom']; break; } }
   echo htmlspecialchars($__defTplName);
 ?></strong></span>
 </div> <div class="form-actions" style="margin-top:24px"> <button type="button" class="btn-save" onclick="saveCV()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> Enregistrer le CV
 </button> <a href="<?= BASE_PATH ?>/utilisateur/cv" class="btn-secondary" style="text-decoration:none;display:inline-flex;align-items:center;">Annuler</a> </div> </div> </div><!-- /freeze-wrap --> </div><!-- /.cv-form-col --> <!-- COLONNE APERÇU LIVE --> <div class="cv-preview-panel"><div class="cv-prev-toolbar"> <button type="button" class="cv-pt-btn" data-studio="models" title="Modèles"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="16" y2="17"/></svg> <span>Modèles</span> <svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg> </button> <span class="cv-pt-spacer"></span> <button type="button" class="cv-pt-btn" data-studio="font" title="Police"> <b class="cv-pt-aa">Aa</b> <span>Arial</span> <svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg> </button> <button type="button" class="cv-pt-btn" data-studio="spacing" title="Espacement"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="8 7 4 11 8 15"/><path d="M4 11h4"/><line x1="12" y1="6" x2="21" y2="6"/><line x1="12" y1="12" x2="21" y2="12"/><line x1="12" y1="18" x2="21" y2="18"/></svg> <span>Espacement</span> <svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg> </button> <button type="button" class="cv-pt-btn" data-studio="layout" title="Mise en page"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="12" y1="3" x2="12" y2="21"/><line x1="3" y1="12" x2="12" y2="12"/></svg> <span>Mise en page</span> <svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg> </button> <button type="button" class="cv-pt-btn" data-studio="colors" title="Couleurs"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 11l-8-8-8.6 8.6a2 2 0 000 2.8l5.2 5.2a2 2 0 002.8 0L19 11z"/><path d="M5 2l5 5"/><path d="M21 15s2 2.2 2 3.5a2 2 0 01-4 0c0-1.3 2-3.5 2-3.5z"/></svg> <span>Couleurs</span> <svg class="cv-pt-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg> </button> <span class="cv-pt-spacer"></span> <button type="button" class="cv-pt-btn cv-pt-full" data-studio="full" title="Plein écran de l'aperçu"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/></svg> </button> </div>  <div class="cv-prev-header"> <span id="cvPrevTplName" hidden style="font-size:.66rem;background:rgba(23,61,255,.1);color:var(--accent);padding:2px 9px;border-radius:6px;font-weight:600;border:1px solid rgba(23,61,255,.2)">Format document</span> </div> <div class="cv-prev-body" id="cvPrevBody"> <div class="cv-prev-scroll" id="cvPrevScroll"> <div class="cv-doc" id="cvDoc"> <!-- HEADER / HERO --> <div class="cv-doc-header" id="cvDocHeader"> <div class="cv-doc-avatar" id="cvDocAvatar"><?= htmlspecialchars($user_initials) ?></div> <div class="cv-doc-head-info"> <div class="cv-doc-name" id="cvDocName"><?= $pfNom ? htmlspecialchars($pfNom.' '.$pfPrenom) : 'Votre nom complet' ?></div> <div class="cv-doc-poste" id="cvDocPoste"><?= $pfTitre ?: 'Votre titre / poste' ?></div> <div class="cv-doc-contacts" id="cvDocContacts"> <?php if ($pfEmail): ?><div class="cv-doc-contact"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?= htmlspecialchars($pfEmail) ?></div><?php endif; ?> <?php if ($pfLocalisation): ?><div class="cv-doc-contact"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg><?= htmlspecialchars($pfLocalisation) ?></div><?php endif; ?> </div> </div> </div> <!-- CORPS --> <div class="cv-doc-body"> <!-- Profil --> <div class="cv-doc-section" id="cvDocProfilSect" style="<?= $pfProfil ? '' : 'display:none' ?>"> <div class="cv-doc-sec-title">Profil</div> <div class="cv-doc-profil" id="cvDocProfil"><?= htmlspecialchars(mb_substr($pfProfil,0,200)) ?></div> </div> <!-- Expériences --> <div class="cv-doc-section" id="cvDocExpSect" style="<?= !empty($pf['experiences']) ? '' : 'display:none' ?>"> <div class="cv-doc-sec-title">Expériences</div> <div id="cvDocExpList"> <?php foreach (($pf['experiences'] ?? []) as $exp): ?> <div class="cv-doc-item"> <div class="cv-doc-item-title"><?= htmlspecialchars($exp['poste'] ?? $exp['lieu'] ?? '') ?></div> <div class="cv-doc-item-sub"><?= htmlspecialchars($exp['entreprise'] ?? $exp['lieu'] ?? '') ?></div> <div class="cv-doc-item-date"><?= htmlspecialchars(($exp['date_debut'] ?? '') . ($exp['date_fin'] ? ' – '.$exp['date_fin'] : '')) ?></div> </div> <?php endforeach; ?> </div> </div> <!-- Formations --> <div class="cv-doc-section" id="cvDocFormSect" style="<?= !empty($pf['formations']) ? '' : 'display:none' ?>"> <div class="cv-doc-sec-title">Formation</div> <div id="cvDocFormList"> <?php foreach (($pf['formations'] ?? []) as $form): ?> <div class="cv-doc-item"> <div class="cv-doc-item-title"><?= htmlspecialchars($form['diplome'] ?? $form['filiere'] ?? '') ?></div> <div class="cv-doc-item-sub"><?= htmlspecialchars($form['ecole'] ?? $form['etablissement'] ?? '') ?></div> <div class="cv-doc-item-date"><?= htmlspecialchars($form['annee'] ?? '') ?></div> </div> <?php endforeach; ?> </div> </div> <!-- Compétences --> <div class="cv-doc-section"> <div class="cv-doc-sec-title">Compétences</div> <div class="cv-doc-skills" id="cvDocSkills"> <?php if (!empty($pf['competences'])): foreach ($pf['competences'] as $sk): ?><span class="cv-doc-skill-pill"><?= htmlspecialchars(is_array($sk) ? ($sk['nom'] ?? '') : (string)$sk) ?></span><?php endforeach; else: ?><span class="cv-doc-empty">Vos compétences...</span><?php endif; ?> </div> </div> <!-- Langues --> <div class="cv-doc-section" id="cvDocLangSect"> <div class="cv-doc-sec-title">Langues</div> <div class="cv-doc-skills" id="cvDocLangs"> <?php if (!empty($pf['langues'])): foreach ($pf['langues'] as $lg): ?><span class="cv-doc-skill-pill"><?= htmlspecialchars(is_array($lg) ? ($lg['langue'] ?? '') : (string)$lg) ?></span><?php endforeach; else: ?><span class="cv-doc-empty">Langues parlées...</span><?php endif; ?> </div> </div> </div> </div> </div><!-- /.cv-prev-scroll --> </div> <div class="cv-prev-url"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg> <?= htmlspecialchars($publicBaseUrl) ?>/cv/<span id="cvPrevSlug"><?= $pfSlug ?: 'votreSlug' ?></span> </div> </div><!-- /.cv-preview-panel --> </div><!-- /.cv-form-grid --> </div><!-- /.content -->
</div><!-- /.main --> <!-- MODAL APERÇU MODÈLE CV (cards style portfolio) -->
<div class="cv-tpl-modal-overlay" id="cvTplPreviewModal" onclick="if(event.target===this)closeCvTplPreview()"> <div class="cv-tpl-modal"> <div class="cv-tpl-modal-handle"></div> <div class="cv-tpl-modal-header"> <div class="cv-tpl-modal-title"> <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> <span id="cvTplPreviewName">Aperçu du modèle</span> </div> <div class="cv-tpl-modal-actions"> <button type="button" class="btn-cv-tpl-select" id="btnSelectFromPreview" onclick="confirmSelectFromPreview()"> <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg> <span class="cv-select-label">Choisir ce modèle</span> </button> <button type="button" class="btn-cv-tpl-close" onclick="closeCvTplPreview()"> <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> </button> </div> </div> <div class="cv-tpl-modal-body"> <div class="cv-tpl-modal-loading" id="cvTplModalLoading"> <div class="cv-tpl-modal-spinner"></div> Chargement de l'aperçu…
 </div> <iframe class="cv-tpl-modal-iframe" id="cvTplPreviewIframe" src="" title="Aperçu du modèle CV" onload="window.onCvTplIframeLoad && onCvTplIframeLoad()"></iframe> </div> </div>
</div> <!-- MODAL TEMPLATE CV (identique portfolio) -->
<div class="tpl-modal-overlay" id="tplModal" role="dialog" aria-modal="true"> <div class="tpl-modal"> <div class="tpl-modal-handle-bar"></div> <div class="tpl-modal-header"> <div class="tpl-modal-title"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" style="flex-shrink:0"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg> <span>Aperçu&nbsp;: <strong id="tplModalName">Modèle</strong></span> </div> <div class="tpl-modal-actions"> <button type="button" class="btn-tpl-select" id="btnTplApply" onclick="applyTemplate()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="20 6 9 17 4 12"/></svg> <span id="btnTplApplyText">Utiliser ceci</span> </button> <button type="button" class="btn-tpl-close" onclick="closeTemplateModal()" aria-label="Fermer"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button> </div> </div> <div class="tpl-locked-banner" id="tplLockedBanner"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg> <span id="tplLockedBannerText">Ce modèle nécessite le plan <strong>Premium</strong></span> <a href="<?= BASE_PATH ?>/utilisateur/abonnement" style="margin-left:auto;color:#173dff;font-weight:600;text-decoration:underline;white-space:nowrap">Changer d'abonnement →</a> </div> <div class="tpl-modal-urlbar"> <div class="tpl-urlbar-inner"> <span class="tpl-urlbar-lock"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg></span> <span id="tplModalUrl"><?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>/cv/apercu</span> </div> </div> <div class="tpl-modal-body" id="tplModalBody"> <div class="tpl-device-notch"></div> <div class="tpl-device-home"></div> <div class="tpl-device-frame" id="tplDeviceFrame"> <div class="tpl-modal-loading" id="tplLoading"> <div class="tpl-spinner"></div> <div class="tpl-loading-text">Chargement de l'aperçu…</div> </div> <iframe id="tplPreviewFrame" src="" title="Aperçu du modèle CV" loading="lazy" sandbox="allow-same-origin allow-scripts"></iframe> </div> </div> <div class="tpl-modal-bar"> <div class="tpl-modal-bar-left"> <div class="tpl-live-dot"></div> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg> Aperçu visiteurs &nbsp;·&nbsp; <strong>Mode démo</strong> </div> <div style="display:flex;align-items:center;gap:6px"> <span class="tpl-bar-badge" id="tplDeviceBadge"> Bureau</span> <span class="tpl-bar-badge"><?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></span> </div> </div> </div>
</div> <!-- MODAL UPGRADE TEMPLATE -->
<div class="upgrade-tpl-overlay" id="upgradeTplModal" role="dialog" aria-modal="true"> <div class="upgrade-tpl-modal"> <div class="upgrade-tpl-icon"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg> </div> <div class="upgrade-tpl-title">Modèle non disponible </div> <div class="upgrade-tpl-sub"> Le modèle <strong id="upgradeTplName">sélectionné</strong> n'est pas inclus dans votre abonnement actuel.<br> Passez à un abonnement supérieur pour l'utiliser.
 </div> <div class="upgrade-tpl-plan-name"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Plan requis : <strong id="upgradeTplPlanName">Premium</strong> </div> <div class="upgrade-tpl-actions"> <a href="<?= BASE_PATH ?>/utilisateur/abonnement" class="btn-upgrade-now"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="16" height="16"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Améliorer mon abonnement
 </a> <button type="button" class="btn-choose-other" onclick="closeUpgradeTplModal()"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="14" height="14"><polyline points="15 18 9 12 15 6"/></svg> Choisir un autre modèle
 </button> <button type="button" class="btn-close-sm" onclick="closeUpgradeTplModal()">Non, merci</button> </div> </div>
</div> <!-- MODAL SUCCÈS SAUVEGARDE CV -->
<!-- INLINE PREVIEW MODAL (Voir en ligne / Prévisualiser) -->
<div class="inline-preview-overlay" id="inlinePreviewModal">
 <div class="inline-preview-topbar">
  <div class="inline-preview-title">
   <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
   <span id="inlinePreviewTitle">Aperçu</span>
  </div>
  <div class="inline-preview-actions">
   <a class="btn-inline-newtab" id="inlinePreviewNewTab" href="#" target="_blank" rel="noopener" style="text-decoration:none">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
    Onglet
   </a>
   <button class="btn-inline-close" onclick="closeInlinePreview()" aria-label="Fermer">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
   </button>
  </div>
 </div>
 <iframe class="inline-preview-frame" id="inlinePreviewFrame" src="" title="Aperçu"></iframe>
</div>

</div> <!-- TOAST -->
<div id="toast" role="status" aria-live="polite"> <svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg> <span id="toastMsg">Message</span>
</div>
<!-- ── Popup de confirmation personnalisée (remplace confirm()) ── -->
<style>
.cconfirm-overlay{display:none;position:fixed;inset:0;z-index:100000;background:rgba(10,14,36,.65);backdrop-filter:blur(5px);align-items:center;justify-content:center;padding:16px}
.cconfirm-overlay.active{display:flex;animation:cconfirmFade .18s ease}
@keyframes cconfirmFade{from{opacity:0}to{opacity:1}}
.cconfirm-box{background:#fff;border-radius:8px;max-width:420px;width:100%;padding:28px 26px 22px;box-shadow:0 20px 60px rgba(0,0,0,.3);text-align:center;animation:cconfirmPop .2s ease}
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
<!-- PANNEAU DE DÉBOGAGE -->
<div id="cv-debug-panel" style="display:none;position:fixed;bottom:0;left:0;right:0;z-index:99999;background:#1e1e2e;color:#cdd6f4;font-family:monospace;font-size:12px;max-height:50vh;overflow-y:auto;border-top:3px solid #f38ba8;box-shadow:0 -4px 24px rgba(0,0,0,0.5);"> <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 14px;background:#181825;border-bottom:1px solid #313244;position:sticky;top:0;z-index:1;"> <span style="color:#f38ba8;font-weight:600;font-size:13px;"> Panneau de Débogage CV</span> <div style="display:flex;gap:8px;"> <button onclick="document.getElementById('cv-debug-log').innerHTML=''" style="background:#313244;color:#cdd6f4;border:none;padding:3px 10px;border-radius:4px;cursor:pointer;font-size:11px;">Vider</button> <button onclick="document.getElementById('cv-debug-panel').style.display='none'" style="background:#f38ba8;color:#1e1e2e;border:none;padding:3px 10px;border-radius:4px;cursor:pointer;font-weight:600;font-size:11px;"> Fermer</button> </div> </div> <div id="cv-debug-log" style="padding:10px 14px;line-height:1.7;"></div>
</div>
<button id="cv-debug-toggle" onclick="var p=document.getElementById('cv-debug-panel');p.style.display=p.style.display==='none'?'block':'none';" style="position:fixed;bottom:14px;right:14px;z-index:99998;background:#f38ba8;color:#1e1e2e;border:none;padding:7px 14px;border-radius:8px;cursor:pointer;font-weight:600;font-size:12px;box-shadow:0 2px 10px rgba(0,0,0,0.3);display:none;"> Debug</button> <script id="cv-php-data" type="application/json">
<?php
$_cvInitData = [
 'portfolios' => $userPortfolios,
 'photoPath' => $pfPhotoRelPath,
 'portfolioId' => $pfPortfolioId,
 'experiences' => $pf['experiences'] ?? [],
 'formations' => $pf['formations'] ?? [],
 'competences' => $pf['competences'] ?? [],
 'langues' => $pf['langues'] ?? [],
 'projets' => $pf['projets'] ?? [],
 'certifications' => $pf['certifications'] ?? [],
 'centresInteret' => $pf['centres_interet'] ?? [],
 'referencesPro' => $pf['references_pro'] ?? [],
];
// IMPORTANT : JSON_UNESCAPED_UNICODE est volontairement ABSENT ici.
// Sur AlwaysData, mbstring.encoding_translation peut corrompre les octets UTF-8 bruts dans le flux HTML,
// rendant ce JSON illisible par JSON.parse → sections vides. Les séquences \uXXXX sont ASCII-pures et
// résistent à toute conversion d'encodage. JSON.parse les décode parfaitement côté navigateur.
echo json_encode($_cvInitData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
?>
</script>
<script>
// CONFIG 
const BASE_PATH = '<?= BASE_PATH ?>';
let CV_ID = <?= $cvId ?: 0 ?>;
const APP_NAME_JS = '<?= addslashes(APP_NAME) ?>';
// Vraie URL de base HTTPS, calculée dynamiquement à partir de l'hôte courant
// (jamais figée : si le domaine change, ce code n'a pas besoin d'être touché).
const USER_PLAN_PRIX = <?= (float)$user_plan_prix ?>;
const USER_CV_TPL_IDS = <?= json_encode(array_values($userCvTemplateIds)) ?>;
const CV_LIMIT_REACHED = <?= $cv_limit_reached ? 'true' : 'false' ?>;
let MODIF_LIMIT_REACHED = <?= $modif_limit_reached ? 'true' : 'false' ?>;
const CV_EST_PUBLIE = <?= ($pfEstPublie ?? false) ? 'true' : 'false' ?>;
let CV_SLUG_JS = '<?= addslashes(htmlspecialchars($pfSlug ?? '', ENT_QUOTES)) ?>';
const NB_TENTATIVES_MAX = <?= (int)$nb_tentatives_modification ?>;
let NB_MODIFS_RESTANTES = <?= (int)$modifs_restantes ?>;
const PRIX_CREATION_CV_JS = <?= (float)($prix_creation_cv ?? 0) ?>;
const DEVISE_CV_JS = '<?= addslashes($devise_cv ?? 'XOF') ?>';
const USER_PLAN_NAME_CV_JS = '<?= addslashes(htmlspecialchars($user_plan_name ?? '', ENT_QUOTES)) ?>';

// Reconstruit dynamiquement l'alerte de quota de modifications (plan gratuit)
// juste après un enregistrement, sans attendre un rechargement de page :
// avant, seul le rendu PHP au chargement affichait ce bandeau, donc le
// compteur semblait ne "commencer à compter" qu'après être sorti et
// revenu en mode édition.
function updateCvModifAlertZone(nbRestantes) {
 if (nbRestantes === null || nbRestantes === undefined) return;
 NB_MODIFS_RESTANTES = nbRestantes;
 MODIF_LIMIT_REACHED = (nbRestantes <= 0);
 const zone = document.getElementById('cvModifAlertZone');
 if (!zone) return;
 const abonnementUrl = BASE_PATH + '/utilisateur/abonnement';
 const payerUrl = BASE_PATH + '/utilisateur/payer_cv/' + encodeURIComponent(CV_SLUG_JS || '');
 const prixFmt = Math.round(PRIX_CREATION_CV_JS).toLocaleString('fr-FR');
 const lockIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>';
 const warnIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
 if (MODIF_LIMIT_REACHED) {
 zone.innerHTML = `<div class="limit-hero"><div class="limit-hero-icon">${lockIcon}</div><div class="limit-hero-body"><h2 class="limit-hero-title">Nouvelles versions de ce CV : téléchargement à débloquer</h2><p class="limit-hero-text">Votre plan <strong>${USER_PLAN_NAME_CV_JS}</strong> autorise <strong>${NB_TENTATIVES_MAX} modification(s)</strong> par CV, et vous les avez toutes téléchargées. Vous pouvez continuer à modifier ce CV : tout est enregistré automatiquement. Pour télécharger la nouvelle version, débloquez-la.</p><p class="limit-hero-text limit-hero-sub">Deux options pour continuer :</p><div class="limit-hero-actions"><a href="${abonnementUrl}" class="limit-hero-cta">Passer à un plan payant →</a>${CV_SLUG_JS ? `<a href="${payerUrl}" class="limit-hero-cta-outline">Payer ${prixFmt} ${DEVISE_CV_JS} pour réinitialiser ce CV →</a>` : ''}</div></div></div>`;
 } else if (nbRestantes <= 2) {
 zone.innerHTML = `<div class="limit-hero warn"><div class="limit-hero-icon">${warnIcon}</div><div class="limit-hero-body"><h2 class="limit-hero-title">Il vous reste ${nbRestantes} modification(s) sur ce CV</h2><p class="limit-hero-text">Votre plan <strong>${USER_PLAN_NAME_CV_JS}</strong> limite le nombre de versions modifiées que vous pouvez télécharger. Vos modifications, elles, sont toujours enregistrées.</p><a href="${abonnementUrl}" class="limit-hero-cta">Passer à un plan payant →</a></div></div>`;
 } else {
 zone.innerHTML = '';
 }
}
</script>
<script>
(function() {
'use strict';

// Gestionnaire d'erreurs global — intercepte toute erreur JS 
window.addEventListener('error', function(e) {
 console.error('[CV-ERROR]', e.message, 'at', e.filename, 'line', e.lineno);
});

// CONFIG 
// Données PHP injectées via <script type="application/json"> pour éviter toute erreur de syntaxe JS
const _D = (function() {
 try {
 var el = document.getElementById('cv-php-data');
 if (!el) throw new Error('cv-php-data introuvable');
 return JSON.parse(el.textContent);
 } catch(e) {
 console.error('[CV] Impossible de lire cv-php-data :', e);
 return { portfolios:[], photoPath:'', portfolioId:0, experiences:[], formations:[], competences:[], langues:[], projets:[], certifications:[], centresInteret:[], referencesPro:[] };
 }
})();
const PORTFOLIOS_DATA = _D.portfolios || [];
const CV_EXISTING_PHOTO_PATH = _D.photoPath || '';

// cvDebug stub (no-op en production, remplaçable par un vrai logger) 
window.cvDebug = window.cvDebug || {
 log: function(){},
 info: function(){},
 warn: function(){},
 error: function(msg, data){ console.error('[CV]', msg, data||''); },
 ok: function(){},
 data: function(){},
 dump: function(){ return []; }
};

// INIT DATA — lues depuis cv-php-data (aucun PHP dans le JS) 
let experiences = Array.isArray(_D.experiences) ? _D.experiences : [];
let formations = Array.isArray(_D.formations) ? _D.formations : [];
let competences = Array.isArray(_D.competences) ? _D.competences : [];
let langues = Array.isArray(_D.langues) ? _D.langues : [];
let projets = Array.isArray(_D.projets) ? _D.projets : [];
let certifications = Array.isArray(_D.certifications) ? _D.certifications : [];
let centresInteret = Array.isArray(_D.centresInteret) ? _D.centresInteret : [];
let referencesPro = Array.isArray(_D.referencesPro) ? _D.referencesPro : [];
let photoDataUrl = null;
let existingPhotoPath = CV_EXISTING_PHOTO_PATH || null;
let photoRemoved = false; // photo retirée par l'utilisateur : le serveur ne la supprime qu'à l'enregistrement (remove_photo)
const USER_INITIALS = <?= json_encode((string) ($user_initials ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
let currentPortfolioId = (_D.portfolioId > 0) ? _D.portfolioId : null;

// Sections counters
const dynCounters = { experience:0, formation:0, competence:0, langue:0, projet:0, certif:0, interet:0, ref:0 };

// SIDEBAR 

window.openLogoutModal = function openLogoutModal() { var m=document.getElementById('logoutModal'); if(m) m.classList.add('open'); }
window.closeLogoutModal = function closeLogoutModal() { var m=document.getElementById('logoutModal'); if(m) m.classList.remove('open'); }

// ── COLLABORATEURS (partage CV) : fenêtre « Partager » = partial user/partials/share-modal.php + public/js/share-modal.js (chargé en fin de page).

document.getElementById('logoutModal')?.addEventListener('click', function(e) { if (e.target === this) closeLogoutModal(); });

// PHOTO — affichage dans le champ « Photo » du formulaire
// paintPhotoBox(src) : met l'image (ou, si src est vide, le placeholder « appareil photo + » du <template id="photoPlaceholderTpl">)
// dans #photoPreview. Seul point d'écriture de cette zone : handlePhotoUpload, prefillFromPortfolio et CvEditorState.setPhoto l'utilisent.
function paintPhotoBox(src) {
 const box = document.getElementById('photoPreview'); if (!box) return;
 box.textContent = '';
 if (src) { const im = document.createElement('img'); im.src = src; im.alt = ''; box.appendChild(im); }
 else { const tpl = document.getElementById('photoPlaceholderTpl'); if (tpl) box.appendChild(tpl.content.cloneNode(true)); }
 document.dispatchEvent(new CustomEvent('cv:photo-painted', { detail: { has: !!src } }));
}

// PHOTO 
// On n'effectue plus aucun recadrage/rognage côté client : l'image est conservée
// telle quelle, à sa pleine résolution et intégralité (rien n'est coupé). C'est le
// gabarit d'affichage du modèle de CV qui s'adapte à la forme de la photo envoyée
// (rectangle si la photo est rectangulaire, carré si elle est carrée) — jamais
// l'inverse — afin de préserver la netteté et l'intégralité de l'image.
window.handlePhotoUpload = function handlePhotoUpload(input) {
 const file = input.files[0]; if (!file) return;
 const reader = new FileReader();
 reader.onload = e => {
 photoDataUrl = e.target.result;
 existingPhotoPath = null; // annuler le chemin existant car on a une nouvelle photo
 photoRemoved = false;
 paintPhotoBox(photoDataUrl);
 const docAv = document.getElementById('cvDocAvatar');
 if (docAv) docAv.innerHTML = `<img src="${photoDataUrl}" alt="">`;
 updateCvPreview();
 };
 reader.readAsDataURL(file);
}

// PREFILL FROM PORTFOLIO 
// Appelée par la fenêtre d'import du haut (studio.importer.js) avec l'identifiant du portfolio choisi.
window.prefillFromPortfolio = function prefillFromPortfolio(portfolioId) {
 const id = parseInt(portfolioId, 10); if (!id) return;
 const pf = PORTFOLIOS_DATA.find(p => p.id == id); if (!pf) return;

 // Champs de base
 document.getElementById('inp-prenom').value = pf.prenom || '';
 document.getElementById('inp-nom').value = pf.nom || '';
 document.getElementById('inp-titre').value = pf.titre || '';
 document.getElementById('inp-email').value = pf.email || '';
 document.getElementById('inp-telephone').value = pf.telephone || '';
 document.getElementById('inp-whatsapp').value = pf.whatsapp || '';
 document.getElementById('inp-localisation').value = pf.localisation || '';
 document.getElementById('inp-linkedin').value = pf.linkedin || '';
 document.getElementById('inp-profil').value = pf.bio || '';
 currentPortfolioId = pf.id;

 // Photo de profil
 if (pf.photo_url) {
 fetch(pf.photo_url)
 .then(function(r) { return r.blob(); })
 .then(function(blob) {
 const reader = new FileReader();
 reader.onload = function(e) {
 photoDataUrl = e.target.result;
 existingPhotoPath = null;
 photoRemoved = false;
 paintPhotoBox(photoDataUrl);
 updateCvPreview();
 };
 reader.readAsDataURL(blob);
 })
 .catch(function() {
 paintPhotoBox(pf.photo_url);
 photoDataUrl = pf.photo_url.replace(BASE_PATH + '/', '');
 existingPhotoPath = null;
 updateCvPreview();
 });
 }

 // Compétences
 if (Array.isArray(pf.competences) && pf.competences.length) {
 competences = pf.competences.map(c => ({ nom: c.nom||c, niveau: c.niveau||'3', categorie: c.categorie||'' }));
 renderCompetences();
 }
 // Langues
 if (Array.isArray(pf.langues) && pf.langues.length) {
 langues = pf.langues.map(l => ({ langue: l.langue||l, niveau: l.niveau||'intermediaire', niveau_mode: l.niveau_mode||'' }));
 renderLangues();
 }
 // Formations
 if (Array.isArray(pf.formations) && pf.formations.length) {
 formations = pf.formations.map(f => ({ diplome: f.diplome||'', etablissement: f.ecole||f.etablissement||'', ville:'', pays:'', annee_debut: f.annee||'', annee_fin:'', description:'' }));
 renderFormations();
 }
 // Expériences
 if (Array.isArray(pf.experiences) && pf.experiences.length) {
 experiences = pf.experiences.map(e => ({ poste: e.poste||'', entreprise: e.lieu||e.entreprise||'', ville: e.ville||'', pays: e.pays||'', date_debut: e.date_debut||'', date_fin: e.date_fin||'', en_cours: e.en_cours||false, description: e.description||'' }));
 renderExperiences();
 }
 // Logiciels (issus du champ "projets" du portfolio)
 if (Array.isArray(pf.projets) && pf.projets.length) {
 projets = pf.projets.map(p => ({
 nom: p.titre || p.nom || '',
 niveau: p.niveau ? String(p.niveau) : '3'
 }));
 renderProjets();
 }

 updateCvPreview();
 showToast('Portfolio importé avec succès !');
}

// Liste simple (id + libellé) des portfolios de l'utilisateur, pour la fenêtre d'import du haut.
window.cvPortfolioChoices = function cvPortfolioChoices() {
 return PORTFOLIOS_DATA.map(p => ({
 id: p.id,
 label: ((p.prenom || '') + ' ' + (p.nom || '')).trim() + (p.slug ? ' (' + p.slug + ')' : '')
 }));
}

// HELPERS 
window.esc = function esc(s) {
 // Échappe toutes les entités HTML + backtick + dollar pour sécuriser
 // les template literals ET les attributs value="" ET les textareas
 return String(s||'')
 .replace(/&/g,'&amp;')
 .replace(/"/g,'&quot;')
 .replace(/</g,'&lt;')
 .replace(/>/g,'&gt;')
 .replace(/`/g,'&#96;')
 .replace(/\$/g,'&#36;');
}
// Échappe uniquement pour affichage textContent (pas besoin d'entités HTML complètes)
window.escAttr = function escAttr(s) {
 return String(s||'')
 .replace(/&/g,'&amp;')
 .replace(/"/g,'&quot;')
 .replace(/'/g,'&#39;')
 .replace(/</g,'&lt;')
 .replace(/>/g,'&gt;')
 .replace(/`/g,'&#96;')
 .replace(/\$/g,'&#36;');
}

// SECTIONS DYNAMIQUES 

// EXPÉRIENCES
window.addExperience = function addExperience(data={}) {
 dynCounters.experience++;
 const idx = dynCounters.experience;
 const sect = document.getElementById('experienceSect');
 const div = document.createElement('div'); div.className = 'dyn-item'; div.id = 'exp-' + idx;
 const expObj = { type: data.type||'', poste: data.poste||'', entreprise: data.entreprise||'', ville: data.ville||'', pays: data.pays||'', date_debut: data.date_debut||'', date_fin: data.date_fin||'', en_cours: data.en_cours||false, description: data.description||'' };
 experiences.push(expObj);
 const eIdx = experiences.length - 1;
 // Utiliser innerHTML uniquement pour la structure statique, puis setAttribute pour les valeurs utilisateur
 div.innerHTML = `
 <div class="dyn-item-header"> <button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="moveDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="moveDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button> <div class="dyn-item-title"><span class="dyn-item-num">${idx}</span>Expérience ${idx}</div> <button class="btn-dyn-remove" data-sect="experienceSect" data-id="exp-${idx}" type="button" title="Supprimer" aria-label="Supprimer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg> </button> </div> <div class="form-group"><label class="form-label">Type</label><select class="form-input" data-arr="experiences" data-idx="${eIdx}" data-key="type"><option value="">Emploi</option><option value="stage">Stage</option><option value="alternance">Alternance</option><option value="freelance">Freelance</option><option value="benevolat">Bénévolat</option></select></div> <div class="form-row"> <div class="form-group"><label class="form-label">Poste</label><input type="text" class="form-input" data-arr="experiences" data-idx="${eIdx}" data-key="poste" placeholder="Développeur Web"></div> <div class="form-group"><label class="form-label">Entreprise</label><input type="text" class="form-input" data-arr="experiences" data-idx="${eIdx}" data-key="entreprise" placeholder="Nom de l'entreprise"></div> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Ville</label><input type="text" class="form-input" data-arr="experiences" data-idx="${eIdx}" data-key="ville" placeholder="Cotonou"></div> <div class="form-group"><label class="form-label">Pays</label><input type="text" class="form-input" data-arr="experiences" data-idx="${eIdx}" data-key="pays" placeholder="Bénin"></div> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Date début</label><input type="text" class="form-input" data-arr="experiences" data-idx="${eIdx}" data-key="date_debut" placeholder="Jan 2022"></div> <div class="form-group"><label class="form-label">Date fin</label><input type="text" class="form-input" data-arr="experiences" data-idx="${eIdx}" data-key="date_fin" placeholder="2025"></div> </div> <div class="form-group"><label class="form-label">Description / Missions</label><textarea class="form-textarea" data-arr="experiences" data-idx="${eIdx}" data-key="description" placeholder="Décrivez vos missions..."></textarea></div> `;
 // Remplir les valeurs via DOM API (sécurise tout caractère spécial sans exception)
 const inputs = div.querySelectorAll('input[data-key], textarea[data-key], select[data-key]');
 inputs.forEach(function(el) {
 const key = el.dataset.key;
 if (el.type === 'checkbox') {
 el.checked = !!data[key];
 } else {
 el.value = data[key] || '';
 }
 });
 sect.appendChild(div);
}
window.renderExperiences = function renderExperiences() { document.getElementById('experienceSect').innerHTML = ''; dynCounters.experience = 0; const tmp=[...experiences]; experiences=[]; tmp.forEach(e => addExperience(e)); updateCvPreview(); }

// FORMATIONS
window.addFormation = function addFormation(data={}) {
 dynCounters.formation++;
 const idx = dynCounters.formation;
 const sect = document.getElementById('formationSect');
 const div = document.createElement('div'); div.className = 'dyn-item'; div.id = 'form-' + idx;
 const formObj = { diplome: data.diplome||'', etablissement: data.etablissement||'', ville: data.ville||'', pays: data.pays||'', annee_debut: data.annee_debut||'', annee_fin: data.annee_fin||'', description: data.description||'' };
 formations.push(formObj);
 const fIdx = formations.length - 1;
 div.innerHTML = `
 <div class="dyn-item-header"> <button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="moveDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="moveDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button> <div class="dyn-item-title"><span class="dyn-item-num">${idx}</span>Formation ${idx}</div> <button class="btn-dyn-remove" data-sect="formationSect" data-id="form-${idx}" type="button" title="Supprimer" aria-label="Supprimer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg> </button> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Diplôme / Titre</label><input type="text" class="form-input" data-arr="formations" data-idx="${fIdx}" data-key="diplome" placeholder="Licence en Informatique"></div> <div class="form-group"><label class="form-label">Établissement</label><input type="text" class="form-input" data-arr="formations" data-idx="${fIdx}" data-key="etablissement" placeholder="Université d'Abomey-Calavi"></div> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Ville</label><input type="text" class="form-input" data-arr="formations" data-idx="${fIdx}" data-key="ville" placeholder="Abomey-Calavi"></div> <div class="form-group"><label class="form-label">Pays</label><input type="text" class="form-input" data-arr="formations" data-idx="${fIdx}" data-key="pays" placeholder="Bénin"></div> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Année début</label><input type="text" class="form-input" data-arr="formations" data-idx="${fIdx}" data-key="annee_debut" placeholder="2018"></div> <div class="form-group"><label class="form-label">Année fin</label><input type="text" class="form-input" data-arr="formations" data-idx="${fIdx}" data-key="annee_fin" placeholder="2021"></div> </div> <div class="form-group"><label class="form-label">Description</label><textarea class="form-textarea" data-arr="formations" data-idx="${fIdx}" data-key="description" placeholder="Spécialité, mention..."></textarea></div> `;
 div.querySelectorAll('input[data-key], textarea[data-key]').forEach(function(el) {
 el.value = data[el.dataset.key] || '';
 });
 sect.appendChild(div);
}
window.renderFormations = function renderFormations() { document.getElementById('formationSect').innerHTML = ''; dynCounters.formation = 0; const tmp=[...formations]; formations=[]; tmp.forEach(f => addFormation(f)); updateCvPreview(); }

// ═══ SÉLECTEURS DE NIVEAU ═══════════════════════════════════════════════════════════════════════════════════════
// Compétences et logiciels : jauge de 5 segments. Un clic sur le segment n = niveau n ; les segments d'avant s'allument aussi,
// et le mot (Notions … Expert) + la note (n/5) s'affichent dessous : on comprend le niveau sans connaître l'échelle.
// Langues : pastilles (voir addLangue), appuyées sur le <select> d'origine qui reste la source de la valeur.
const LVL_WORDS = { 1: 'Notions', 2: 'Débutant', 3: 'Intermédiaire', 4: 'Avancé', 5: 'Expert' };
function phLevelClamp(v) { const n = parseInt(v, 10); return n >= 1 && n <= 5 ? n : 3; }
/** Balisage de la jauge. handler = nom de la fonction globale appelée au clic (setCompLevel / setProjLevel). */
window.phLevelHtml = function phLevelHtml(arr, idx, cur, handler) {
 const c = phLevelClamp(cur);
 const btns = [1,2,3,4,5].map(n => `<button type="button" class="level-btn${n <= c ? ' is-on' : ''}${n === c ? ' active' : ''}" role="radio" aria-checked="${n === c}" aria-label="Niveau ${n} sur 5 : ${LVL_WORDS[n]}" title="${LVL_WORDS[n]}" data-arr="${arr}" data-idx="${idx}" data-key="niveau" data-val="${n}" onclick="${handler}(${idx},${n},this)">${n}</button>`).join('');
 // Curseur à 5 paliers nommés (demande du 13/12/2026) ; les 5 boutons restent dans le DOM, masqués : ils portent la valeur (contrat de collecte) et le clavier.
 const ticks = [1,2,3,4,5].map(n => `<span class="lvl-tick${n === c ? ' on' : ''}" style="left:${(n - 1) * 25}%" data-val="${n}" onclick="phLevelTick(this)">${LVL_WORDS[n]}</span>`).join('');
 return `<div class="lvl lvl--slider"><input type="range" class="lvl-range" min="1" max="5" step="1" value="${c}" aria-label="Niveau" aria-valuetext="${LVL_WORDS[c]}" oninput="phLevelSlide(this)"><div class="lvl-ticks" aria-hidden="true">${ticks}</div><div class="level-group lvl-track" role="radiogroup" aria-label="Niveau de 1 à 5">${btns}</div><div class="lvl-cap" aria-live="polite"><strong class="lvl-word">${LVL_WORDS[c]}</strong><span class="lvl-num">${c}/5</span></div></div>`;
}
/** Met la jauge à jour après un clic (segments allumés, segment actif, mot et note). */
window.phLevelPaint = function phLevelPaint(group, val) {
 if (!group) return;
 const v = phLevelClamp(val);
 group.querySelectorAll('.level-btn').forEach(b => {
  const n = parseInt(b.dataset.val, 10);
  b.classList.toggle('is-on', n <= v);
  b.classList.toggle('active', n === v);
  b.setAttribute('aria-checked', n === v ? 'true' : 'false');
 });
 const cap = group.parentNode.querySelector('.lvl-cap');
 if (cap) { cap.querySelector('.lvl-word').textContent = LVL_WORDS[v]; cap.querySelector('.lvl-num').textContent = v + '/5'; }
 const range = group.parentNode.querySelector('.lvl-range');
 if (range) { range.value = String(v); range.setAttribute('aria-valuetext', LVL_WORDS[v]); }
 group.parentNode.querySelectorAll('.lvl-tick').forEach(t => t.classList.toggle('on', parseInt(t.dataset.val, 10) === v));
}
/** Curseur déplacé, ou palier cliqué : même effet qu'un clic sur le bouton (masqué) du niveau choisi. */
window.phLevelSlide = function phLevelSlide(el) {
 const box = el.closest('.lvl');
 const btn = box && box.querySelector('.level-btn[data-val="' + (el.value || el.dataset.val) + '"]');
 if (btn && !btn.classList.contains('active')) btn.click();
}
window.phLevelTick = function phLevelTick(t) { phLevelSlide(t); }
/** Avertit le CV Studio d'une modification sans événement de saisie (clic sur un segment) : l'aperçu en direct, l'historique et « non enregistré » suivent. */
window.phNotifyStudio = function phNotifyStudio(source) {
 if (window.PHCvStudio && PHCvStudio.form && typeof PHCvStudio.form.notify === 'function') { PHCvStudio.form.notify(source); }
}
// Clavier : flèches = niveau précédent / suivant (comportement attendu d'un groupe de boutons radio).
document.addEventListener('keydown', function(e) {
 const btn = e.target.closest && e.target.closest('.lvl-track .level-btn');
 if (!btn) return;
 const d = (e.key === 'ArrowRight' || e.key === 'ArrowUp') ? 1 : (e.key === 'ArrowLeft' || e.key === 'ArrowDown') ? -1 : 0;
 if (!d) return;
 const next = btn.parentNode.querySelector('.level-btn[data-val="' + (parseInt(btn.dataset.val, 10) + d) + '"]');
 if (next) { e.preventDefault(); next.click(); next.focus(); }
});

// COMPÉTENCES
window.addCompetence = function addCompetence(data={}) {
 dynCounters.competence++;
 const idx = dynCounters.competence;
 const sect = document.getElementById('competenceSect');
 const cur = data.niveau || '3';
 const div = document.createElement('div'); div.className = 'dyn-item'; div.id = 'comp-' + idx;
 const compObj = { nom: data.nom||'', niveau: String(cur), categorie: data.categorie||'' };
 competences.push(compObj);
 const cIdx = competences.length - 1;
 div.innerHTML = `
 <div class="dyn-item-header"> <button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="moveDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="moveDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button> <div class="dyn-item-title"><span class="dyn-item-num">${idx}</span>Compétence ${idx}</div> <button class="btn-dyn-remove" data-sect="competenceSect" data-id="comp-${idx}" type="button" title="Supprimer" aria-label="Supprimer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg> </button> </div> <div class="form-group"><label class="form-label">Nom</label><input type="text" class="form-input" data-arr="competences" data-idx="${cIdx}" data-key="nom" placeholder="JavaScript, Photoshop..."></div> <div class="form-group"> <label class="form-label" id="comp-lvl-lbl-${cIdx}">Niveau</label> ${phLevelHtml('competences', cIdx, cur, 'setCompLevel')} </div> `;
 div.querySelectorAll('input[data-key]').forEach(function(el) {
 el.value = data[el.dataset.key] || '';
 });
 sect.appendChild(div);
}
window.renderCompetences = function renderCompetences() { document.getElementById('competenceSect').innerHTML = ''; dynCounters.competence = 0; const tmp=[...competences]; competences=[]; tmp.forEach(c => addCompetence(c)); updateCvPreview(); }
window.setCompLevel = function setCompLevel(arrIdx, val, btn) {
 if (competences[arrIdx] !== undefined) competences[arrIdx].niveau = String(val);
 phLevelPaint(btn.closest('.level-group'), val);
 updateCvPreview();
 phNotifyStudio('level');
}

// LANGUES
window.addLangue = function addLangue(data={}) {
 dynCounters.langue++;
 const idx = dynCounters.langue;
 const sect = document.getElementById('langueSect');
 const niveaux = ['debutant','intermediaire','avance','bilingue','natif','personnalise'];
 const niveauxLabel = {debutant:'Débutant',intermediaire:'Intermédiaire',avance:'Avancé',bilingue:'Bilingue',natif:'Natif',personnalise:'Personnalisé (je saisis moi-même)'};
 const niveauxChip = {debutant:'Débutant',intermediaire:'Intermédiaire',avance:'Avancé',bilingue:'Bilingue',natif:'Natif',personnalise:'Autre : je l\'écris'};
 const isCustom = data.niveau_mode === 'custom' || data.niveau === 'personnalise';
 const customText = isCustom ? String(data.niveau_mode === 'custom' ? (data.niveau || '') : (data.niveau_texte || '')) : '';
 const cur = isCustom ? 'personnalise' : (data.niveau || 'intermediaire');
 data = Object.assign({}, data, { niveau_texte: customText });
 const div = document.createElement('div'); div.className = 'dyn-item'; div.id = 'lang-' + idx;
 const langObj = { langue: data.langue||'', niveau: cur, niveau_texte: customText };
 langues.push(langObj);
 const lIdx = langues.length - 1;
 div.innerHTML = `
 <div class="dyn-item-header"> <button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="moveDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="moveDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button> <div class="dyn-item-title"><span class="dyn-item-num">${idx}</span>Langue ${idx}</div> <button class="btn-dyn-remove" data-sect="langueSect" data-id="lang-${idx}" type="button" title="Supprimer" aria-label="Supprimer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg> </button> </div> <div class="form-group"><label class="form-label">Langue</label><input type="text" class="form-input" data-arr="langues" data-idx="${lIdx}" data-key="langue" placeholder="Français, Anglais..."></div> <div class="form-group"><label class="form-label">Niveau</label> <div class="lvl lvl--slider lvl--lang${isCustom ? ' lvl--custom' : ''}"> <input type="range" class="lvl-range" min="1" max="5" step="1" value="${(LANG_STEPS.indexOf(cur) + 1) || 2}" aria-label="Niveau de langue" aria-valuetext="${LANG_CAP[cur]}" oninput="phLangSlide(this)"> <div class="lvl-ticks" aria-hidden="true">${LANG_STEPS.map((n, i) => `<span class="lvl-tick${n === cur ? ' on' : ''}" style="left:${i * 25}%" data-val="${i + 1}" onclick="phLangSlide(this)">${LANG_NORM[n]}</span>`).join('')}</div> <div class="lvl-cap" aria-live="polite"><strong class="lvl-word">${LANG_CAP[cur]}</strong></div> <div class="lvl-chips" role="radiogroup" aria-label="Niveau de langue"> ${niveaux.map(n=>`<button type="button" class="lvl-chip${n===cur?' active':''}" role="radio" aria-checked="${n===cur}" data-lang-level="${n}" onclick="setLangLevel(this)">${niveauxChip[n]}</button>`).join('')} </div>
 <select class="form-select lvl-select" tabindex="-1" aria-hidden="true" data-arr="langues" data-idx="${lIdx}" data-key="niveau" onchange="toggleLangCustom(this)"> ${niveaux.map(n=>`<option value="${n}" ${n===cur?'selected':''}>${niveauxLabel[n]}</option>`).join('')}
 </select> </div> </div> <div class="form-group lang-custom-wrap" style="${isCustom?'':'display:none'}"><label class="form-label">Texte affiché à côté de la langue</label><input type="text" class="form-input" data-arr="langues" data-idx="${lIdx}" data-key="niveau_texte" maxlength="40" placeholder="Ex : Courant, Lu/écrit/parlé, Notions… (laisser vide = rien d'affiché)"></div> `;
 div.querySelectorAll('input[data-key]').forEach(function(el) {
 el.value = data[el.dataset.key] || '';
 });
 sect.appendChild(div);
}
// Curseur des langues : 5 paliers normés sur le Cadre européen (A1-A2, B1-B2, C1-C2), puis Bilingue et Langue maternelle.
// Mêmes valeurs qu'avant (debutant … natif) : les modèles de CV les affichent déjà ainsi. « Autre : je l'écris » reste une pastille.
const LANG_STEPS = ['debutant', 'intermediaire', 'avance', 'bilingue', 'natif'];
const LANG_NORM = { debutant: 'A1-A2', intermediaire: 'B1-B2', avance: 'C1-C2', bilingue: 'Bilingue', natif: 'Natif' };
const LANG_CAP = { debutant: 'Débutant (A1-A2)', intermediaire: 'Intermédiaire (B1-B2)', avance: 'Avancé (C1-C2)', bilingue: 'Bilingue', natif: 'Langue maternelle', personnalise: 'Texte libre (écrit par vous)' };
window.phLangSlide = function phLangSlide(el) {
 const item = el.closest('.dyn-item');
 const step = LANG_STEPS[(parseInt(el.value || el.dataset.val, 10) || 2) - 1];
 const chip = item && item.querySelector('.lvl-chip[data-lang-level="' + step + '"]');
 if (chip) setLangLevel(chip);
};
/** Pastille de langue cliquée : on renseigne le <select> d'origine (source de la valeur) et on le « change » comme si on l'avait choisi. */
window.setLangLevel = function setLangLevel(btn) {
 const item = btn.closest('.dyn-item');
 const sel = item && item.querySelector('select[data-key="niveau"]');
 if (!sel) return;
 sel.value = btn.dataset.langLevel;
 btn.parentNode.querySelectorAll('.lvl-chip').forEach(b => { b.classList.toggle('active', b === btn); b.setAttribute('aria-checked', b === btn ? 'true' : 'false'); });
 const box = item.querySelector('.lvl--lang'), lv = btn.dataset.langLevel, pos = LANG_STEPS.indexOf(lv);
 if (box) {   // curseur, paliers et légende suivent ; « Autre » grise le curseur sans le déplacer
  box.classList.toggle('lvl--custom', lv === 'personnalise');
  const r = box.querySelector('.lvl-range');
  if (r && pos >= 0) { r.value = String(pos + 1); }
  if (r) { r.setAttribute('aria-valuetext', LANG_CAP[lv] || ''); }
  box.querySelectorAll('.lvl-tick').forEach(t => t.classList.toggle('on', pos >= 0 && parseInt(t.dataset.val, 10) === pos + 1));
  const w = box.querySelector('.lvl-word'); if (w) { w.textContent = LANG_CAP[lv] || ''; }
 }
 sel.dispatchEvent(new Event('change', { bubbles: true }));
};
window.toggleLangCustom = function toggleLangCustom(sel) {
 const item = sel.closest('.dyn-item');
 const wrap = item && item.querySelector('.lang-custom-wrap');
 if (!wrap) return;
 wrap.style.display = (sel.value === 'personnalise') ? '' : 'none';
 if (sel.value === 'personnalise') { const i = wrap.querySelector('input'); if (i) i.focus(); }
};
window.renderLangues = function renderLangues() { document.getElementById('langueSect').innerHTML = ''; dynCounters.langue = 0; const tmp=[...langues]; langues=[]; tmp.forEach(l => addLangue(l)); updateCvPreview(); }

// LOGICIELS
window.addProjet = function addProjet(data={}) {
 dynCounters.projet++;
 const idx = dynCounters.projet;
 const sect = document.getElementById('projetSect');
 const cur = data.niveau || '3';
 const div = document.createElement('div'); div.className = 'dyn-item'; div.id = 'proj-' + idx;
 const projObj = { nom: data.nom||'', niveau: String(cur) };
 projets.push(projObj);
 const pIdx = projets.length - 1;
 div.innerHTML = `
 <div class="dyn-item-header"> <button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="moveDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="moveDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button> <div class="dyn-item-title"><span class="dyn-item-num">${idx}</span>Logiciel ${idx}</div> <button class="btn-dyn-remove" data-sect="projetSect" data-id="proj-${idx}" type="button" title="Supprimer" aria-label="Supprimer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg> </button> </div> <div class="form-group"><label class="form-label">Nom du logiciel</label><input type="text" class="form-input" data-arr="projets" data-idx="${pIdx}" data-key="nom" placeholder="Photoshop, Excel, AutoCAD..."></div> <div class="form-group"> <label class="form-label" id="proj-lvl-lbl-${pIdx}">Niveau de maîtrise</label> ${phLevelHtml('projets', pIdx, cur, 'setProjLevel')} </div> `;
 div.querySelectorAll('input[data-key]').forEach(function(el) {
 el.value = data[el.dataset.key] || '';
 });
 sect.appendChild(div);
}
window.renderProjets = function renderProjets() { document.getElementById('projetSect').innerHTML = ''; dynCounters.projet = 0; const tmp=[...projets]; projets=[]; tmp.forEach(p => addProjet(p)); }
window.setProjLevel = function setProjLevel(arrIdx, val, btn) {
 if (projets[arrIdx] !== undefined) projets[arrIdx].niveau = String(val);
 phLevelPaint(btn.closest('.level-group'), val);
 updateCvPreview();
 phNotifyStudio('level');
}

// CERTIFICATIONS
window.addCertification = function addCertification(data={}) {
 dynCounters.certif++;
 const idx = dynCounters.certif;
 const sect = document.getElementById('certifSect');
 const div = document.createElement('div'); div.className = 'dyn-item'; div.id = 'certif-' + idx;
 const certObj = { nom: data.nom||'', organisme: data.organisme||'', date: data.date||'', url: data.url||'' };
 certifications.push(certObj);
 const ctIdx = certifications.length - 1;
 div.innerHTML = `
 <div class="dyn-item-header"> <button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="moveDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="moveDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button> <div class="dyn-item-title"><span class="dyn-item-num">${idx}</span>Certification ${idx}</div> <button class="btn-dyn-remove" data-sect="certifSect" data-id="certif-${idx}" type="button" title="Supprimer" aria-label="Supprimer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg> </button> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Intitulé</label><input type="text" class="form-input" data-arr="certifications" data-idx="${ctIdx}" data-key="nom" placeholder="AWS Solutions Architect"></div> <div class="form-group"><label class="form-label">Organisme</label><input type="text" class="form-input" data-arr="certifications" data-idx="${ctIdx}" data-key="organisme" placeholder="Amazon Web Services"></div> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Date</label><input type="text" class="form-input" data-arr="certifications" data-idx="${ctIdx}" data-key="date" placeholder="Juin 2023"></div> <div class="form-group"><label class="form-label">URL</label><input type="url" class="form-input" data-arr="certifications" data-idx="${ctIdx}" data-key="url" placeholder="https://..."></div> </div> `;
 div.querySelectorAll('input[data-key]').forEach(function(el) {
 el.value = data[el.dataset.key] || '';
 });
 sect.appendChild(div);
}
window.renderCertifications = function renderCertifications() { document.getElementById('certifSect').innerHTML = ''; dynCounters.certif = 0; const tmp=[...certifications]; certifications=[]; tmp.forEach(c => addCertification(c)); }

// CENTRES D'INTÉRÊT
window.addInteret = function addInteret(data={}) {
 dynCounters.interet++;
 const idx = dynCounters.interet;
 const sect = document.getElementById('interetSect');
 const div = document.createElement('div'); div.className = 'dyn-item'; div.id = 'interet-' + idx;
 const intObj = { interet: data.interet || (typeof data==='string' ? data : '') };
 centresInteret.push(intObj);
 const iIdx = centresInteret.length - 1;
 div.style.padding = '10px 14px';
 div.innerHTML = `
 <div class="dyn-item-header" style="margin-bottom:8px"><div style="display:flex;align-items:center;gap:6px"> <button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="moveDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="moveDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button> <span class="dyn-item-num">${idx}</span></div> <button class="btn-dyn-remove" data-sect="interetSect" data-id="interet-${idx}" type="button" title="Supprimer" aria-label="Supprimer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg> </button> </div> <input type="text" class="form-input" data-arr="centresInteret" data-idx="${iIdx}" data-key="interet" placeholder="Lecture, Sport, Voyage..." style="width:100%"> `;
 div.querySelectorAll('input[data-key]').forEach(function(el) {
 el.value = intObj[el.dataset.key] || '';
 });
 sect.appendChild(div);
}
window.renderInterets = function renderInterets() { document.getElementById('interetSect').innerHTML = ''; dynCounters.interet = 0; const tmp=[...centresInteret]; centresInteret=[]; tmp.forEach(i => addInteret(i)); }

// RÉFÉRENCES
window.addReference = function addReference(data={}) {
 dynCounters.ref++;
 const idx = dynCounters.ref;
 const sect = document.getElementById('refSect');
 const div = document.createElement('div'); div.className = 'dyn-item'; div.id = 'ref-' + idx;
 const refObj = { nom: data.nom||'', poste: data.poste||'', entreprise: data.entreprise||'', telephone: data.telephone||'', email: data.email||'' };
 referencesPro.push(refObj);
 const rIdx = referencesPro.length - 1;
 div.innerHTML = `
 <div class="dyn-item-header"> <button class="dyn-drag-handle" type="button" title="Glisser pour réordonner" onmousedown="initDragFromHandle(event,this)" ontouchstart="initDragFromHandle(event,this)"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="5" r="1.2" fill="currentColor"/><circle cx="9" cy="12" r="1.2" fill="currentColor"/><circle cx="9" cy="19" r="1.2" fill="currentColor"/><circle cx="15" cy="5" r="1.2" fill="currentColor"/><circle cx="15" cy="12" r="1.2" fill="currentColor"/><circle cx="15" cy="19" r="1.2" fill="currentColor"/></svg></button><button class="dyn-move-btn" type="button" title="Monter" onclick="moveDynItem(this,'up')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="18 15 12 9 6 15"/></svg></button><button class="dyn-move-btn" type="button" title="Descendre" onclick="moveDynItem(this,'down')"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><polyline points="6 9 12 15 18 9"/></svg></button> <div class="dyn-item-title"><span class="dyn-item-num">${idx}</span>Référence ${idx}</div> <button class="btn-dyn-remove" data-sect="refSect" data-id="ref-${idx}" type="button" title="Supprimer" aria-label="Supprimer"> <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg> </button> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Nom complet</label><input type="text" class="form-input" data-arr="referencesPro" data-idx="${rIdx}" data-key="nom" placeholder="M. Jean Koua"></div> <div class="form-group"><label class="form-label">Poste</label><input type="text" class="form-input" data-arr="referencesPro" data-idx="${rIdx}" data-key="poste" placeholder="Directeur Technique"></div> </div> <div class="form-row"> <div class="form-group"><label class="form-label">Entreprise</label><input type="text" class="form-input" data-arr="referencesPro" data-idx="${rIdx}" data-key="entreprise" placeholder="ABC Corp"></div> <div class="form-group"><label class="form-label">Téléphone</label><input type="tel" class="form-input" data-arr="referencesPro" data-idx="${rIdx}" data-key="telephone" placeholder="+229..."></div> </div> <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-input" data-arr="referencesPro" data-idx="${rIdx}" data-key="email" placeholder="ref@email.com"></div> `;
 div.querySelectorAll('input[data-key]').forEach(function(el) {
 el.value = data[el.dataset.key] || '';
 });
 sect.appendChild(div);
}
window.renderReferences = function renderReferences() { document.getElementById('refSect').innerHTML = ''; dynCounters.ref = 0; const tmp=[...referencesPro]; referencesPro=[]; tmp.forEach(r => addReference(r)); }

// REMOVE – via data-attributes on the button
window.removeItem = function removeItem(sectId, elemId, arr, idx) {
 // Legacy call (kept for compatibility)
 const el = document.getElementById(elemId);
 if (el) { el.style.opacity = '0'; el.style.transform = 'translateX(-10px)'; el.style.transition = '.25s'; setTimeout(() => { el.remove(); updateCvPreview(); }, 250); }
 if (arr && idx >= 0 && idx < arr.length) arr.splice(idx, 1);
 updateCvPreview();
}

// Global delegation for data-arr bound inputs/selects/textareas
const arrMap = { experiences, formations, competences, langues, projets, certifications, centresInteret, referencesPro };
window.getArrByName = function getArrByName(name) {
 const m = { experiences, formations, competences, langues, projets, certifications, centresInteret, referencesPro };
 return m[name];
}

document.addEventListener('input', function(e) {
 const el = e.target;
 const key = el.dataset.key;
 if (!key) return;
 // Mettre à jour le preview si c'est un champ important
 if (['nom','poste','prenom','titre','langue','diplome'].includes(key)) updateCvPreview();
});
document.addEventListener('change', function(e) {
 const el = e.target;
 const arrName = el.dataset.arr;
 if (!arrName) return;
 const arr = getArrByName(arrName);
 if (!arr) return;
 const idx = parseInt(el.dataset.idx);
 const key = el.dataset.key;
 if (isNaN(idx) || !key || arr[idx] === undefined) return;
 if (el.type === 'checkbox') {
 arr[idx][key] = el.checked;
 } else {
 arr[idx][key] = el.value;
 }
 updateCvPreview();
});

// Global delegation for btn-dyn-remove
// Nom de l'élément à supprimer (premier champ texte rempli : « Photoshop », « Développeur web »…) pour que la confirmation dise CE qu'on retire.
function dynItemLabel(el) {
 const fields = el.querySelectorAll('input[type="text"], input:not([type]), textarea');
 for (let i = 0; i < fields.length; i++) {
  const v = (fields[i].value || '').replace(/\s+/g, ' ').trim();
  if (v) return v.length > 48 ? v.slice(0, 47) + '…' : v;
 }
 return '';
}
// Confirmation avant toute suppression d'un élément (compétence, expérience…) : fenêtre du Studio, sinon confirm() du navigateur (on ne supprime jamais sans demander).
function confirmDynDelete(el) {
 const S = window.PHCvStudio, D = S && S.dialog, tr = S && S.util && S.util.tr ? S.util.tr : function(t, a) { return a ? t.replace(/\{(\d+)\}/g, function(m, n) { return a[n]; }) : t; };
 const label = dynItemLabel(el);
 const title = label ? tr('Supprimer « {0} » ?', [label]) : tr('Supprimer cet élément ?');
 if (D && typeof D.confirm === 'function') {
  return D.confirm({ title: title, text: tr('Cet élément sera retiré de votre CV.'), ok: tr('Supprimer'), cancel: tr('Annuler') });
 }
 return Promise.resolve(window.confirm(title));
}
document.addEventListener('click', function(e) {
 const btn = e.target.closest('.btn-dyn-remove');
 if (!btn) return;
 e.stopPropagation();
 const sectId = btn.dataset.sect;
 const elemId = btn.dataset.id;
 if (!sectId || !elemId) return;
 const el = document.getElementById(elemId);
 if (!el) return;
 // « Effacer le contenu » (menu ⋮ de la rubrique) a déjà été demandé explicitement : il marque ses clics internes data-confirmed pour ne pas ouvrir une fenêtre par élément.
 const preConfirmed = btn.hasAttribute('data-confirmed');
 (preConfirmed ? Promise.resolve(true) : confirmDynDelete(el)).then(function(yes) {
  if (!yes || !el.isConnected) return;
  el.style.opacity = '0';
  el.style.transform = 'translateX(-10px)';
  el.style.transition = '.25s';
  setTimeout(() => {
   el.remove();
   // Rebuild the relevant array from remaining DOM elements
   syncArrFromDOM(sectId);
   updateCvPreview();
  }, 250);
 });
});

window.syncArrFromDOM = function syncArrFromDOM(sectId) {
 // Re-read remaining items from DOM inputs to sync array
 const sect = document.getElementById(sectId);
 if (!sect) return;
 const items = sect.querySelectorAll('[data-arr]');
 const seen = {}; // arrName -> idx -> obj
 items.forEach(el => {
 const arrName = el.dataset.arr;
 const idx = parseInt(el.dataset.idx);
 const key = el.dataset.key;
 if (!arrName || isNaN(idx) || !key) return;
 if (!seen[arrName]) seen[arrName] = {};
 if (!seen[arrName][idx]) seen[arrName][idx] = {};
 if (el.type === 'checkbox') seen[arrName][idx][key] = el.checked;
 else if (key === 'technologies_str') seen[arrName][idx].technologies = el.value.split(',').map(t=>t.trim()).filter(Boolean);
 else seen[arrName][idx][key] = el.value;
 });
 // Rebuild the arrays from the seen values
 for (const arrName in seen) {
 const arr = getArrByName(arrName);
 if (!arr) continue;
 const newItems = Object.values(seen[arrName]);
 arr.splice(0, arr.length, ...newItems);
 }
}

// CARROUSEL CV 
window.initCarousel = function initCarousel(carouselId, trackId, prevId, nextId, dotsId) {
 const carousel = document.getElementById(carouselId);
 const track = document.getElementById(trackId);
 const prevBtn = document.getElementById(prevId);
 const nextBtn = document.getElementById(nextId);
 const dotsCont = document.getElementById(dotsId);
 if (!carousel || !track) return;

 let slides = Array.from(track.children);
 let slidesPerView = window.innerWidth <= 768 ? 1 : 2;
 let currentIndex = 0;
 let autoScroll = null;
 let isDragging = false;
 let startX = 0, scrollLeft = 0;

 function updateDots() {
 if (!dotsCont) return;
 const totalPages = Math.ceil(slides.length / slidesPerView);
 dotsCont.innerHTML = '';
 for (let i = 0; i < totalPages; i++) {
 const dot = document.createElement('button');
 dot.className = 'carousel-dot';
 if (i === Math.floor(currentIndex / slidesPerView)) dot.classList.add('active');
 dot.addEventListener('click', () => { currentIndex = i * slidesPerView; updateCarousel(); });
 dotsCont.appendChild(dot);
 }
 }

 function updateCarousel() {
 const slideWidth = slides[0]?.offsetWidth || 0;
 carousel.scrollTo({ left: currentIndex * (slideWidth + 16), behavior: 'smooth' });
 if (dotsCont) {
 const curPage = Math.floor(currentIndex / slidesPerView);
 Array.from(dotsCont.children).forEach((d, i) => d.classList.toggle('active', i === curPage));
 }
 if (prevBtn) prevBtn.disabled = currentIndex === 0;
 if (nextBtn) nextBtn.disabled = currentIndex >= slides.length - slidesPerView;
 }

 carousel.addEventListener('mousedown', e => { isDragging = true; startX = e.pageX - carousel.offsetLeft; scrollLeft = carousel.scrollLeft; carousel.style.cursor = 'grabbing'; e.preventDefault(); });
 carousel.addEventListener('mouseleave', () => { isDragging = false; carousel.style.cursor = 'grab'; });
 carousel.addEventListener('mouseup', () => { isDragging = false; carousel.style.cursor = 'grab'; });
 carousel.addEventListener('mousemove', e => { if (!isDragging) return; e.preventDefault(); carousel.scrollLeft = scrollLeft - (e.pageX - carousel.offsetLeft - startX) * 1.5; });
 carousel.addEventListener('touchstart', e => { isDragging = true; startX = e.touches[0].pageX - carousel.offsetLeft; scrollLeft = carousel.scrollLeft; }, { passive: true });
 carousel.addEventListener('touchmove', e => { if (!isDragging) return; carousel.scrollLeft = scrollLeft - (e.touches[0].pageX - carousel.offsetLeft - startX) * 1.5; }, { passive: true });
 carousel.addEventListener('touchend', () => { isDragging = false; }, { passive: true });
 carousel.addEventListener('scroll', () => {
 const newIdx = Math.round(carousel.scrollLeft / ((slides[0]?.offsetWidth || 1) + 16));
 if (newIdx !== currentIndex && newIdx >= 0 && newIdx <= slides.length - slidesPerView) { currentIndex = newIdx; updateDots(); }
 });

 if (prevBtn) prevBtn.addEventListener('click', () => { currentIndex = Math.max(0, currentIndex - slidesPerView); updateCarousel(); });
 if (nextBtn) nextBtn.addEventListener('click', () => { currentIndex = Math.min(slides.length - slidesPerView, currentIndex + slidesPerView); updateCarousel(); });

 function startAuto() {
 if (autoScroll) clearInterval(autoScroll);
 autoScroll = setInterval(() => {
 if (!isDragging && slides.length > slidesPerView) {
 currentIndex = currentIndex + slidesPerView >= slides.length ? 0 : currentIndex + slidesPerView;
 updateCarousel();
 }
 }, 5000);
 }
 carousel.addEventListener('mouseenter', () => clearInterval(autoScroll));
 carousel.addEventListener('mouseleave', startAuto);
 carousel.addEventListener('touchstart', () => clearInterval(autoScroll), { passive: true });
 carousel.addEventListener('touchend', startAuto, { passive: true });

 window.addEventListener('resize', () => {
 slidesPerView = window.innerWidth <= 768 ? 1 : 2;
 currentIndex = Math.min(currentIndex, Math.max(0, slides.length - slidesPerView));
 updateDots(); updateCarousel();
 });

 carousel.style.cursor = 'grab';
 updateDots(); updateCarousel(); startAuto();
}

// NOUVEAU MODAL APERÇU MODÈLE CV (style portfolio) 
let _cvTplPreviewData = null;

window.onCvTplIframeLoad = function onCvTplIframeLoad() {
 const loading = document.getElementById('cvTplModalLoading');
 if (loading) loading.style.display = 'none';
}

// Sélection directe d'un template CV (sans ouvrir le modal portfolio) 
window.selectCvTplCard = function selectCvTplCard(btn) {
 let tplData;
 try { tplData = JSON.parse(btn.dataset.tpl); } catch(e) { return; }
 if (!tplData) return;

 // Vérifier les droits du plan
 if (!tplData.userPlan) {
 // Afficher le modal de mise à niveau
 const upgradeName = document.getElementById('upgradeTplName');
 const upgradePlan = document.getElementById('upgradeTplPlanName');
 if (upgradeName) upgradeName.textContent = '"' + (tplData.name || '') + '"';
 if (upgradePlan) upgradePlan.textContent = tplData.planName || 'Premium';
 document.getElementById('upgradeTplModal')?.classList.add('show');
 document.body.style.overflow = 'hidden';
 return;
 }

 // Désélectionner toutes les cartes CV
 document.querySelectorAll('.cv-tpl-card').forEach(c => c.classList.remove('cv-tpl-selected'));
 document.querySelectorAll('.cv-tpl-chosen-tag').forEach(t => t.remove());
 document.querySelectorAll('.cv-tpl-selected-mark').forEach(m => m.remove());

 // Sélectionner la carte cliquée
 btn.classList.add('cv-tpl-selected');
 const footer = btn.querySelector('.cv-tpl-footer');
 if (footer && !footer.querySelector('.cv-tpl-chosen-tag')) {
 const tag = document.createElement('span');
 tag.className = 'cv-tpl-chosen-tag';
 tag.textContent = 'Sél.';
 footer.appendChild(tag);
 }
 if (!btn.querySelector('.cv-tpl-selected-mark')) {
 const mark = document.createElement('div');
 mark.className = 'cv-tpl-selected-mark';
 mark.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>';
 btn.appendChild(mark);
 }

 // Mettre à jour le champ caché
 document.getElementById('selectedTemplateId').value = tplData.id; if (window.cvsRebuild) cvsRebuild();

 // Mettre à jour le résumé "Modèle sélectionné" en bas du formulaire
 const summary = document.getElementById('cvSelectedTplSummary');
 const summaryName = document.getElementById('cvSelectedTplName');
 if (summary && summaryName) {
 summaryName.textContent = tplData.name || '';
 summary.style.display = 'flex';
 }

 // Appliquer les couleurs dans l'aperçu live
 if (typeof applyCvTplColors === 'function') applyCvTplColors(tplData);

 // Toast de confirmation
 if (typeof showToast === 'function') showToast('Modèle "' + (tplData.name || '') + '" sélectionné ');
}

window.openCvTplPreview = function openCvTplPreview(tplData) {
 _cvTplPreviewData = tplData;
 const modal = document.getElementById('cvTplPreviewModal');
 const iframe = document.getElementById('cvTplPreviewIframe');
 const loading = document.getElementById('cvTplModalLoading');
 const title = document.getElementById('cvTplPreviewName');
 const btnSel = document.getElementById('btnSelectFromPreview');

 title.textContent = 'Aperçu — ' + (tplData.name || 'Modèle CV');
 loading.style.display = 'flex';
 // Réinitialiser l'iframe — largeur/hauteur naturelles pour que le CSS
 // responsive du modèle réagisse à la vraie largeur de l'écran
 iframe.style.width = '100%';
 iframe.style.height = '100%';
 iframe.style.transform = 'none';
 iframe.src = '';

 // Masquer le bouton "Choisir" si plan verrouillé
 if (tplData.userPlan) {
 btnSel.style.display = 'flex';
 } else {
 btnSel.style.display = 'none';
 }

 modal.classList.add('open');
 document.body.style.overflow = 'hidden';
 const previewUrl = BASE_PATH + '/utilisateur/cv/preview-template/' + encodeURIComponent(tplData.slug);
 setTimeout(() => { iframe.src = previewUrl;
  // Update new-tab button
  const newTabBtn = document.getElementById('btnCvTplNewTab');
  if (newTabBtn) newTabBtn.href = previewUrl; }, 80);
}

window.closeCvTplPreview = function closeCvTplPreview() {
 const modal = document.getElementById('cvTplPreviewModal');
 const iframe = document.getElementById('cvTplPreviewIframe');
 modal.classList.remove('open');
 iframe.src = '';
 iframe.style.width = '100%';
 iframe.style.height = '100%';
 iframe.style.transform = 'none';
 document.body.style.overflow = '';
}

window.confirmSelectFromPreview = function confirmSelectFromPreview() {
 if (!_cvTplPreviewData) return;
 selectCvTplDirect(_cvTplPreviewData.id);
 closeCvTplPreview();
}

window.selectCvTplDirect = function selectCvTplDirect(tplId) {
 // Trouver la carte par id et la sélectionner directement
 const btn = document.getElementById('cv-tpl-btn-' + tplId);
 if (btn) selectCvTplCard(btn);
}

// MODAL TEMPLATE 
let pendingTplData = null;
let currentModalDevice = 'desktop';
const deviceLabels = { desktop: 'Bureau', tablet: 'Tablette', mobile: 'Mobile' };
const CV_RENDER_WIDTH = 900; // Largeur de rendu document CV (px)

window.scalePreviewIframe = function scalePreviewIframe(device) {
 const frameEl = document.getElementById('tplDeviceFrame');
 const iframeEl = document.getElementById('tplPreviewFrame');
 if (!frameEl || !iframeEl) return;

 if (device === 'desktop') {
 // Mode bureau : iframe plein cadre, pas de scale
 iframeEl.classList.remove('cv-scaled');
 iframeEl.style.width = '100%';
 iframeEl.style.height = '100%';
 iframeEl.style.transform = 'none';
 iframeEl.style.transformOrigin = 'top left';
 iframeEl.style.position = '';
 iframeEl.style.top = '';
 iframeEl.style.left = '';
 } else {
 // Mode tablette/mobile : forcer la largeur document et scaler
 const borderPx = device === 'mobile' ? 16 : 12;
 const innerW = Math.max(100, frameEl.clientWidth - borderPx);
 const innerH = Math.max(200, frameEl.clientHeight - (device === 'mobile' ? 20 : 16));
 const scale = innerW / CV_RENDER_WIDTH;
 const scaledHeight = Math.round(innerH / scale);

 iframeEl.classList.add('cv-scaled');
 iframeEl.style.width = CV_RENDER_WIDTH + 'px';
 iframeEl.style.height = scaledHeight + 'px';
 iframeEl.style.transform = 'scale(' + scale + ')';
 iframeEl.style.transformOrigin = 'top left';
 iframeEl.style.position = 'absolute';
 iframeEl.style.top = '0';
 iframeEl.style.left = '0';
 }
}

window.previewTemplate = function previewTemplate(btn) {
 try { pendingTplData = JSON.parse(btn.dataset.tpl); } catch(e) { return; }
 if (!pendingTplData) return;
 const tplModal = document.getElementById('tplModal');
 if (!tplModal) return;
 document.getElementById('tplModalName').textContent = pendingTplData.name;
 document.getElementById('tplModalUrl').textContent = APP_NAME_JS + '/cv-template/' + pendingTplData.slug + '/demo';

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

 // Réinitialiser au mode bureau
 currentModalDevice = 'desktop';
 setModalDevice('desktop', document.querySelector('.tpl-dev-btn[data-device="desktop"]'));

 const iframe = document.getElementById('tplPreviewFrame');
 const loading = document.getElementById('tplLoading');
 iframe.classList.remove('loaded', 'cv-scaled');
 iframe.style.cssText = '';
 loading.classList.remove('hidden');
 iframe.onload = function() {
 loading.classList.add('hidden');
 iframe.classList.add('loaded');
 // Appliquer le scale après chargement
 requestAnimationFrame(() => scalePreviewIframe(currentModalDevice));
 };
 iframe.src = BASE_PATH + '/template/' + pendingTplData.slug + '/demo';

 document.getElementById('tplModal').classList.add('show');
 document.body.style.overflow = 'hidden';
}

window.setModalDevice = function setModalDevice(device, btn) {
 document.querySelectorAll('.tpl-dev-btn').forEach(b => b.classList.remove('active'));
 if (btn) btn.classList.add('active');
 const body = document.getElementById('tplModalBody');
 body.className = 'tpl-modal-body';
 if (device !== 'desktop') body.classList.add('device-' + device);
 const badge = document.getElementById('tplDeviceBadge');
 if (badge) badge.textContent = deviceLabels[device] || device;
 currentModalDevice = device;
 // Appliquer le scale après la transition CSS (400ms)
 setTimeout(() => scalePreviewIframe(device), 450);
}

window.closeTemplateModal = function closeTemplateModal() {
 const overlay = document.getElementById('tplModal');
 if (!overlay.classList.contains('show')) return;
 overlay.classList.remove('show');
 const iframeEl = document.getElementById('tplPreviewFrame');
 iframeEl.src = '';
 iframeEl.classList.remove('loaded', 'cv-scaled');
 iframeEl.style.cssText = '';
 document.getElementById('tplLoading').classList.remove('hidden');
 currentModalDevice = 'desktop';
 document.body.style.overflow = '';
}

// 
// LIVE CV PREVIEW — mise à jour en temps réel
// 
window.getV = function getV(id) { const el = document.getElementById(id); return el ? el.value.trim() : ''; }

window.updateCvPreview = function updateCvPreview() {
 const prenom = getV('inp-prenom');
 const nom = getV('inp-nom');
 const titre = getV('inp-titre');
 const email = getV('inp-email');
 const tel = getV('inp-telephone') || getV('inp-whatsapp');
 const loc = getV('inp-localisation');
 const profil = getV('inp-profil') || getV('inp-objectif');
 const fullname = (nom + ' ' + prenom).trim() || 'Votre nom complet';
 const initials = ((prenom[0]||'')+(nom[0]||'')).toUpperCase() || 'CV';

 // En-tête 
 const docName = document.getElementById('cvDocName');
 if (docName) docName.textContent = fullname;
 const docPoste = document.getElementById('cvDocPoste');
 if (docPoste) docPoste.textContent = titre || 'Votre titre / poste';

 // Avatar 
 const av = document.getElementById('cvDocAvatar');
 if (av) {
 // Priorité : nouvelle photo (base64) > photo existante (URL) > initiales
 const photoSrc = photoDataUrl || (existingPhotoPath ? (BASE_PATH + '/' + String(existingPhotoPath).replace(/^\/+/, '')) : null);
 if (photoSrc) {
 av.innerHTML = `<img src="${photoSrc}" alt="">`;
 } else if (!av.querySelector('img')) {
 av.textContent = initials;
 }
 }

 // Contacts 
 const contacts = document.getElementById('cvDocContacts');
 if (contacts) {
 let html = '';
 if (email) html += `<div class="cv-doc-contact"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>${email}</div>`;
 if (tel) html += `<div class="cv-doc-contact"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81A19.79 19.79 0 01.01 1.18 2 2 0 012 0h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.72 6.72l1.27-1.27a2 2 0 012.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/></svg>${tel}</div>`;
 if (loc) html += `<div class="cv-doc-contact"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>${loc}</div>`;
 contacts.innerHTML = html || '<div class="cv-doc-contact" style="opacity:.5;font-style:normal">Vos coordonnées...</div>';
 }

 // Profil 
 const profilSect = document.getElementById('cvDocProfilSect');
 const profilEl = document.getElementById('cvDocProfil');
 if (profilEl) { profilEl.textContent = profil.substring(0, 200); }
 if (profilSect) profilSect.style.display = profil ? '' : 'none';

 // Compétences 
 const skillsEl = document.getElementById('cvDocSkills');
 if (skillsEl) {
 const validComps = competences.filter(c => c && (c.nom || typeof c === 'string'));
 if (validComps.length > 0) {
 skillsEl.innerHTML = validComps.slice(0, 10).map(s => {
 const nom = typeof s === 'string' ? s : (s.nom || '');
 const niv = typeof s === 'object' && s.niveau ? ' (' + s.niveau + '/5)' : '';
 return nom ? `<span class="cv-doc-skill-pill">${esc(nom)}${niv}</span>` : '';
 }).filter(Boolean).join('');
 } else {
 skillsEl.innerHTML = '<span class="cv-doc-empty">Vos compétences...</span>';
 }
 }

 // Langues 
 const langsEl = document.getElementById('cvDocLangs');
 if (langsEl) {
 const validLangs = langues.filter(l => l && (l.langue || typeof l === 'string'));
 if (validLangs.length > 0) {
 langsEl.innerHTML = validLangs.slice(0, 8).map(l => {
 const nom = typeof l === 'string' ? l : (l.langue || '');
 return nom ? `<span class="cv-doc-skill-pill">${esc(nom)}</span>` : '';
 }).filter(Boolean).join('');
 } else {
 langsEl.innerHTML = '<span class="cv-doc-empty">Langues parlées...</span>';
 }
 }

 // Expériences — lire directement depuis le DOM (évite toute désynchronisation d'indice) 
 const expSect = document.getElementById('cvDocExpSect');
 const expList = document.getElementById('cvDocExpList');
 if (expList) {
 const liveExps = getDynFromDOM('experienceSect');
 if (liveExps.length > 0) {
 expList.innerHTML = liveExps.slice(0, 3).map(exp => `
 <div class="cv-doc-item"> <div class="cv-doc-item-title">${esc(exp.poste || '')}</div> <div class="cv-doc-item-sub">${esc(exp.entreprise || '')}</div> <div class="cv-doc-item-date">${esc((exp.date_debut||'') + (exp.date_fin ? ' – '+exp.date_fin : ''))}</div> </div>`).join('');
 if (expSect) expSect.style.display = '';
 } else {
 expList.innerHTML = '';
 if (expSect) expSect.style.display = 'none';
 }
 }

 // Formations — lire directement depuis le DOM 
 const formSect = document.getElementById('cvDocFormSect');
 const formList = document.getElementById('cvDocFormList');
 if (formList) {
 const liveForms = getDynFromDOM('formationSect');
 if (liveForms.length > 0) {
 formList.innerHTML = liveForms.slice(0, 3).map(f => `
 <div class="cv-doc-item"> <div class="cv-doc-item-title">${esc(f.diplome || '')}</div> <div class="cv-doc-item-sub">${esc(f.etablissement || '')}</div> <div class="cv-doc-item-date">${esc((f.annee_debut||'') + (f.annee_fin ? ' – ' + f.annee_fin : ''))}</div> </div>`).join('');
 if (formSect) formSect.style.display = '';
 } else {
 formList.innerHTML = '';
 if (formSect) formSect.style.display = 'none';
 }
 }

}

// Appliquer couleurs du template dans le preview CV
window.applyCvTplColors = function applyCvTplColors(data) {
 const root = document.documentElement;
 root.style.setProperty('--cv-grad', data.heroBg || data.gradient || '#3a5bff');
 root.style.setProperty('--cv-primary', data.primary || '#173dff');
 root.style.setProperty('--cv-pill-bg', data.pillBg || 'rgba(23,61,255,.1)');
 const tplNameEl = document.getElementById('cvPrevTplName');
 if (tplNameEl) tplNameEl.textContent = data.name || 'Format document';
}

window.applyTemplate = function applyTemplate() {
 if (!pendingTplData) return;
 if (!pendingTplData.userPlan) {
 closeTemplateModal();
 document.getElementById('upgradeTplName').textContent = '"' + pendingTplData.name + '"';
 document.getElementById('upgradeTplPlanName').textContent = pendingTplData.planName || 'Premium';
 document.getElementById('upgradeTplModal').classList.add('show');
 document.body.style.overflow = 'hidden';
 return;
 }
 document.querySelectorAll('.cv-tpl-card').forEach(t => t.classList.remove('cv-tpl-selected'));
 document.querySelectorAll('.cv-tpl-chosen-tag').forEach(t => t.remove());
 const btn = document.getElementById('cv-tpl-btn-' + pendingTplData.id);
 if (btn) {
 btn.classList.add('cv-tpl-selected');
 const footer = btn.querySelector('.cv-tpl-footer');
 if (footer) { const tag = document.createElement('span'); tag.className = 'cv-tpl-chosen-tag'; tag.textContent = 'Sél.'; footer.appendChild(tag); }
 }
 document.getElementById('selectedTemplateId').value = pendingTplData.id; if (window.cvsRebuild) cvsRebuild();
 // Mettre à jour les couleurs du preview CV 
 applyCvTplColors(pendingTplData);
 closeTemplateModal();
 showToast('Modèle "' + pendingTplData.name + '" appliqué ');
}

window.closeUpgradeTplModal = function closeUpgradeTplModal() {
 document.getElementById('upgradeTplModal').classList.remove('show');
 document.body.style.overflow = '';
}

document.getElementById('tplModal')?.addEventListener('click', function(e) { if (e.target === this) closeTemplateModal(); });
document.getElementById('upgradeTplModal')?.addEventListener('click', function(e) { if (e.target === this) closeUpgradeTplModal(); });

// Swipe to close
window.addSwipeClose = function addSwipeClose(el, closeFn) {
 if (!el) return;
 let sy = 0;
 el.addEventListener('touchstart', e => { sy = e.touches[0].clientY; }, { passive: true });
 el.addEventListener('touchend', e => { if (e.changedTouches[0].clientY - sy > 80) closeFn(); }, { passive: true });
}
addSwipeClose(document.getElementById('tplModal'), closeTemplateModal);
addSwipeClose(document.getElementById('upgradeTplModal'), closeUpgradeTplModal);

// FENÊTRE « CV ENREGISTRÉ » — l'affichage vit dans le CV Studio (public/js/cv-studio/studio.savedialog.js) ; ici, seulement
// les adresses, qui dépendent de BASE_PATH. Les valeurs sont encodées : le slug ne peut pas casser une adresse.
window.showSaveModal = function showSaveModal(slug, cvId, planPaid, templateChanged) {
 const s = encodeURIComponent(String(slug || ''));
 if (!window.PHCvStudio || !PHCvStudio.savedialog) { showToast(' CV enregistré.', 'success'); return; }
 PHCvStudio.savedialog.show({
  url: window.location.origin + BASE_PATH + '/cv/' + s,
  payUrl: BASE_PATH + '/utilisateur/payer_cv/' + s,
  published: !!planPaid,
  templateChanged: !!templateChanged
 });
}

// LECTURE DIRECTE DU DOM (robuste même après suppression/ajout d'items) 
// Inspiré du pattern portfolio.php — aucun risque d'indice désynchronisé
window.getDynFromDOM = function getDynFromDOM(sectId) {
 const sect = document.getElementById(sectId);
 if (!sect) return [];
 const items = [];
 sect.querySelectorAll('.dyn-item').forEach(function(item) {
 const obj = {};
 item.querySelectorAll('input, select, textarea').forEach(function(el) {
 const key = el.dataset.key;
 if (!key) return;
 if (el.type === 'checkbox') {
 obj[key] = el.checked;
 return; // ← ESSENTIEL : évite que el.value écrase el.checked
 } else if (key === 'technologies_str') {
 obj.technologies = el.value.split(',').map(function(t){ return t.trim(); }).filter(Boolean);
 } else {
 obj[key] = el.value;
 }
 });
 // Bouton de niveau actif (compétences)
 var activeBtn = item.querySelector('.level-btn.active');
 if (activeBtn && activeBtn.dataset.val) {
 obj.niveau = activeBtn.dataset.val;
 }
 // Photos des projets — collecter les src des miniatures (base64 ou chemin existant)
 var photosGrid = item.querySelector('[id^="proj-photos-preview-"]');
 if (photosGrid) {
 var photoSrcs = [];
 photosGrid.querySelectorAll('.media-thumb img').forEach(function(img) {
 if (img.src) {
 var src = img.src;
 if (src.indexOf(BASE_PATH + '/') === 0) { src = src.replace(BASE_PATH + '/', ''); }
 else if (src.indexOf(window.location.origin + '/') === 0) { src = src.replace(window.location.origin + '/', ''); }
 photoSrcs.push(src);
 }
 });
 if (photoSrcs.length > 0) obj.photos = photoSrcs;
 }
 // Image diplôme (formations)
 var diplomeGrid = item.querySelector('[id^="diplome-preview-"]');
 if (diplomeGrid) {
 var diplomeImg = diplomeGrid.querySelector('.media-thumb img');
 if (diplomeImg && diplomeImg.src) {
 var src = diplomeImg.src;
 if (src.indexOf(BASE_PATH + '/') === 0) src = src.replace(BASE_PATH + '/', '');
 obj.diplome_data = src;
 }
 }
 if (Object.keys(obj).length > 0) items.push(obj);
 });
 return items;
}

// SAUVEGARDE 
// "Voir le CV" : enregistre automatiquement le formulaire en cours, puis ouvre la prévisualisation
window.voirLeCV = function voirLeCV() {
    // Si le quota de modifications gratuit est déjà épuisé, saveCV(true)
    // échouerait systématiquement (limit_reached) et n'ouvrirait donc JAMAIS
    // la prévisualisation — alors que le CV, lui, reste bel et bien publié et
    // accessible publiquement (la limite de modification ne dépublie rien).
    // On ouvre donc directement le vrai lien public existant dans ce cas,
    // sans tenter de re-sauvegarder au préalable.
    if (CV_ID && MODIF_LIMIT_REACHED && CV_EST_PUBLIE && CV_SLUG_JS) {
        openInlinePreview(BASE_PATH + '/cv/' + encodeURIComponent(CV_SLUG_JS) + '?_=' + Date.now(), 'Voir mon CV');
        return;
    }
    saveCV(true);
}

const CV_SECTION_DEFAULT_ORDER = <?= json_encode(['main' => cvSectionsOfColumn(['order'=>[]], 'main'), 'side' => cvSectionsOfColumn(['order'=>[]], 'side')]) ?>;
// ── Sections du CV : titres + ordre (selon le modèle choisi) ──
const CV_LAYOUTS = <?= json_encode($cvsLayouts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const CV_TPL_LAYOUT = <?= json_encode($cvsTplMap) ?>;
const CVS_COL_LABELS = {main:'Colonne principale', side:'Colonne latérale', left:'Colonne gauche', right:'Colonne droite', top:'Pleine largeur (haut du CV)', band:'Bandeau'};
const cvsState = (function() {
 const sv = <?= json_encode($cvsSaved, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
 // Styles, options, sections ajoutées (Stages, Signature…) et sauts de page : déjà validés par le serveur.
 // Le module « secopts » du studio les reprend (window.cvsExtSaved) ; si le studio n'est pas actif (mobile…), ils sont renvoyés tels quels à l'enregistrement.
 const ext = {};
 ['opts', 'name_in', 'info_style', 'added', 'extras', 'breaks', 'place', 'page_before'].forEach(function(k) { if (sv[k] !== undefined) ext[k] = sv[k]; });
 window.cvsExtSaved = ext;
 return { titles: (sv.titles && !Array.isArray(sv.titles)) ? sv.titles : {}, order: Array.isArray(sv.order) ? sv.order.slice() : [] };
})();
function cvsLayout() {
 const f = document.getElementById('selectedTemplateId');
 const key = f ? CV_TPL_LAYOUT[parseInt(f.value || '0')] : '';
 return (key && CV_LAYOUTS[key]) ? CV_LAYOUTS[key] : null;
}
// Exposée : le module « secopts » (menu ⋮, bouton « Changer de colonne ») lit window.cvsLayout pour savoir si le modèle a deux colonnes.
window.cvsLayout = cvsLayout;
function cvsEsc(t) { return String(t == null ? '' : t).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
// Range dans cvsState ce qui est actuellement affiché dans le panneau
window.cvsSync = function cvsSync() {
 const rows = document.querySelectorAll('#cvsBody .cvs-row');
 if (!rows.length) return;
 const keys = [];
 rows.forEach(function(r) {
  const k = r.dataset.key, v = r.querySelector('.cvs-input').value.trim();
  keys.push(k);
  if (v && v.toLowerCase() !== r.dataset.default.toLowerCase()) cvsState.titles[k] = v; else delete cvsState.titles[k];
 });
 cvsState.order = keys.concat(cvsState.order.filter(function(k) { return keys.indexOf(k) < 0; }));
};
window.cvsRebuild = function cvsRebuild() {
 cvsSync();
 const box = document.getElementById('cvsBody'); if (!box) return;
 const lay = cvsLayout();
 if (!lay) { box.innerHTML = '<div class="cvs-note">La personnalisation des sections n\'est pas disponible pour ce modèle.</div>'; return; }
 const cols = [];
 lay.forEach(function(s) { if (cols.indexOf(s.col) < 0) cols.push(s.col); });
 let html = '';
 cols.forEach(function(col) {
  const items = lay.filter(function(s) { return s.col === col; });
  items.sort(function(a, b) {
   const ia = cvsState.order.indexOf(a.key), ib = cvsState.order.indexOf(b.key);
   return (ia < 0 ? 999 : ia) - (ib < 0 ? 999 : ib) || lay.indexOf(a) - lay.indexOf(b);
  });
  html += '<div class="cvs-group">' + cvsEsc(CVS_COL_LABELS[col] || col) + '</div><div class="cvs-list">';
  items.forEach(function(s) {
   html += '<div class="cvs-row" data-key="' + cvsEsc(s.key) + '" data-default="' + cvsEsc(s.label) + '">'
    + '<input type="text" class="form-input cvs-input" maxlength="60" value="' + cvsEsc(cvsState.titles[s.key] || s.label) + '" placeholder="' + cvsEsc(s.label) + '">'
    + (items.length > 1 ? '<button type="button" class="cvs-mv" title="Monter" onclick="cvsMove(this,-1)">▲</button><button type="button" class="cvs-mv" title="Descendre" onclick="cvsMove(this,1)">▼</button>' : '')
    + '</div>';
  });
  html += '</div>';
 });
 box.innerHTML = html;
 cvsRefresh();
};
window.cvsRefresh = function cvsRefresh() {
 document.querySelectorAll('#cvsBody .cvs-list').forEach(function(list) {
  const rows = list.querySelectorAll('.cvs-row');
  rows.forEach(function(r, i) {
   const b = r.querySelectorAll('.cvs-mv');
   if (b[0]) b[0].disabled = (i === 0);
   if (b[1]) b[1].disabled = (i === rows.length - 1);
  });
 });
};
window.cvsMove = function cvsMove(btn, dir) {
 const row = btn.closest('.cvs-row'); if (!row) return;
 const sib = dir < 0 ? row.previousElementSibling : row.nextElementSibling;
 if (!sib || !sib.classList.contains('cvs-row')) return;
 if (dir < 0) row.parentNode.insertBefore(row, sib); else row.parentNode.insertBefore(sib, row);
 cvsRefresh();
};
/**
 * API « sections » utilisée par le menu ⋮ de l'aperçu (public/js/cv-studio/studio.sectionmenu.js).
 * Elle s'appuie sur les lignes de #cvsBody (une par section du modèle) : les titres et l'ordre y sont lus par
 * collectCvSectionConfig() à l'enregistrement et à chaque rendu de l'aperçu. Rien d'autre n'est modifié.
 *   info(clé)            → { title, def, canUp, canDown } ou null si le modèle n'a pas cette section
 *   rename(clé, texte)   → change le titre (vide = titre d'origine)
 *   move(clé, ±1)        → monte / descend dans sa colonne
 */
window.cvsApi = (function() {
 function row(key) {
  const rows = document.querySelectorAll('#cvsBody .cvs-row');
  for (let i = 0; i < rows.length; i++) { if (rows[i].dataset.key === key) return rows[i]; }
  return null;
 }
 function notify(r) { const i = r.querySelector('.cvs-input'); if (i) i.dispatchEvent(new Event('input', { bubbles: true })); }
 return {
  info: function(key) {
   const r = row(key); if (!r) return null;
   return { title: r.querySelector('.cvs-input').value, def: r.dataset.default, canUp: !!(r.previousElementSibling && r.previousElementSibling.classList.contains('cvs-row')), canDown: !!(r.nextElementSibling && r.nextElementSibling.classList.contains('cvs-row')) };
  },
  rename: function(key, text) {
   const r = row(key); if (!r) return;
   r.querySelector('.cvs-input').value = String(text == null ? '' : text).slice(0, 60) || r.dataset.default;
   notify(r);
  },
  move: function(key, dir) {
   const r = row(key); if (!r) return;
   const sib = dir < 0 ? r.previousElementSibling : r.nextElementSibling;
   if (!sib || !sib.classList.contains('cvs-row')) return;
   if (dir < 0) r.parentNode.insertBefore(r, sib); else r.parentNode.insertBefore(sib, r);
   cvsRefresh(); notify(r);
  },
  // Clés des sections du modèle dans l'ordre actuel du panneau (utilisé par la fenêtre « Emplacement », studio.placement.js).
  order: function() {
   return Array.prototype.map.call(document.querySelectorAll('#cvsBody .cvs-row'), function(r) { return r.dataset.key; });
  }
 };
})();
window.cvsReset = function cvsReset() {
 const lay = cvsLayout(); if (!lay) return;
 const keys = lay.map(function(s) { return s.key; });
 keys.forEach(function(k) { delete cvsState.titles[k]; });
 cvsState.order = cvsState.order.filter(function(k) { return keys.indexOf(k) < 0; });
 document.querySelectorAll('#cvsBody .cvs-row').forEach(function(r) { r.remove(); });
 cvsRebuild();
};
// Ne renvoie que les écarts par rapport au modèle (titres modifiés, ordre changé).
window.collectCvSectionConfig = function collectCvSectionConfig() {
 cvsSync();
 const lay = cvsLayout();
 let order = cvsState.order.slice();
 if (lay) {
  const keys = lay.map(function(s) { return s.key; });
  const cur = order.filter(function(k) { return keys.indexOf(k) > -1; });
  const same = cols => cols.every(function(col) {
   const def = lay.filter(function(s) { return s.col === col; }).map(function(s) { return s.key; });
   return cur.filter(function(k) { return def.indexOf(k) > -1; }).join() === def.join();
  });
  const colsAll = []; lay.forEach(function(s) { if (colsAll.indexOf(s.col) < 0) colsAll.push(s.col); });
  if (same(colsAll)) order = order.filter(function(k) { return keys.indexOf(k) < 0; });
 }
 const cfg = { titles: Object.assign({}, cvsState.titles), order: order };
 // Styles / options / sections ajoutées / sauts de page : l'état vivant du studio, à défaut celui enregistré.
 const studio = window.PHCvStudio && window.PHCvStudio.secopts;
 const ext = studio && studio.toConfig ? studio.toConfig() : (window.cvsExtSaved || {});
 Object.keys(ext).forEach(function(k) { cfg[k] = ext[k]; });
 return cfg;
};
document.addEventListener('change', function(e) { if (e.target && e.target.id === 'selectedTemplateId') cvsRebuild(); });
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', cvsRebuild); else cvsRebuild();

/* Enregistrement du CV. Lot B (D-036) : appelée AUTOMATIQUEMENT par studio.autosave.js (opts.silent = pas de message à l'écran,
   l'état s'affiche dans la barre du haut). Plus aucun contrôle d'abonnement ici (modèle, nombre de CV, limite de modifications) :
   ils ont lieu au téléchargement (studio.download.js → /api/utilisateur/cv/download). Renvoie true si le CV est enregistré.
   window.cvSaveIssue : '' | 'needs-name' | 'invalid-email' | 'error' (raison du dernier échec, lue par studio.autosave.js). */
window.saveCV = async function saveCV(previewAfter, opts) {
 opts = opts || {};
 const silent = !!opts.silent;
 const prenom = document.getElementById('inp-prenom').value.trim();
 const nom = document.getElementById('inp-nom').value.trim();

 if (!nom || !prenom) { window.cvSaveIssue = 'needs-name'; if (!silent) showToast(' Ajoutez votre nom et votre prénom : le CV s\'enregistrera alors tout seul.', 'error'); return false; }

 // Seuls le nom et le prénom sont obligatoires ; tout le reste est facultatif.
 // L'email, s'il est renseigné, doit cependant être valide.
 const emailVal = (document.getElementById('inp-email') || {value:''}).value.trim();
 if (emailVal && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) { window.cvSaveIssue = 'invalid-email'; if (!silent) { showToast(' Adresse email invalide', 'error'); document.getElementById('inp-email').focus(); } return false; }

 const tplId = parseInt(document.getElementById('selectedTemplateId').value);
 if (!tplId) { window.cvSaveIssue = 'error'; if (!silent) showToast(' Veuillez choisir un modèle de CV !', 'error'); return false; }
 window.cvSaveIssue = '';

 const savingIcon = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" style="animation:tplSpin .75s linear infinite"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>`;
 ['btnSaveTop','btnSaveTopIcon'].forEach(id => {
 const b = document.getElementById(id); if (b) { b.innerHTML = savingIcon; b.disabled = true; }
 });

 // Debug : vérifier les éléments DOM avant de construire le payload 
 cvDebug.info('=== SAUVEGARDE CV ===');
 (function() {
 var sections = [
 { id: 'competenceSect', label: 'Compétences' },
 { id: 'langueSect', label: 'Langues' },
 { id: 'formationSect', label: 'Formations' },
 { id: 'experienceSect', label: 'Expériences' },
 { id: 'projetSect', label: 'Logiciels' },
 { id: 'certifSect', label: 'Certifications' },
 { id: 'interetSect', label: 'Centres d\'intérêt' },
 { id: 'refSect', label: 'Références' },
 ];
 sections.forEach(function(s) {
 var sect = document.getElementById(s.id);
 if (!sect) {
 cvDebug.error('Section DOM introuvable : #' + s.id + ' (' + s.label + ')');
 return;
 }
 var items = sect.querySelectorAll('.dyn-item');
 var domData = getDynFromDOM(s.id);
 if (items.length > 0) {
 cvDebug.data(s.label + ' : ' + items.length + ' item(s) DOM → ' + domData.length + ' item(s) collecté(s)', domData);
 // Vérifier champs vides
 domData.forEach(function(item, i) {
 var hasContent = Object.values(item).some(function(v) { return v && String(v).trim() !== '' && v !== false; });
 if (!hasContent) {
 cvDebug.warn(s.label + ' item #' + (i+1) + ' : tous les champs semblent vides', item);
 }
 });
 }
 });
 })();


 /* ═══ Situation matrimoniale : liste + saisie libre (« Autre (je précise) ») ═══════════════════════════
    Même idée que le niveau « personnalisé » des langues : l'utilisateur choisit dans la liste OU écrit lui-même.
    Le <select> garde son identifiant historique ; on enrichit sa propriété « value » :
      • lecture  → la clé de la liste, ou le texte saisi quand « Autre » est choisi ;
      • écriture → une clé de la liste la sélectionne, tout autre texte bascule sur « Autre » et remplit le champ.
    Ainsi l'enregistrement, l'aperçu, annuler/refaire, la traduction et l'import IA (qui font tous « select.value = … »)
    fonctionnent sans cas particulier. Le serveur limite le texte à 30 caractères (CvContent::situation). */
 (function() {
 var sel = document.getElementById('inp-situation-matrimoniale');
 var txt = document.getElementById('inp-situation-matrimoniale-custom');
 var wrap = document.getElementById('smCustomWrap');
 if (!sel || !txt || !wrap) return;
 var CUSTOM = '__autre', MAX = 30;
 var nativeValue = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
 function clean(v) { return String(v == null ? '' : v).replace(/\s+/g, ' ').trim().slice(0, MAX); }
 function show(on) { wrap.style.display = on ? '' : 'none'; }
 Object.defineProperty(sel, 'value', {
 configurable: true,
 get: function() { var v = nativeValue.get.call(this); return v === CUSTOM ? clean(txt.value) : v; },
 set: function(v) {
 v = v == null ? '' : String(v);
 nativeValue.set.call(this, v);
 if (v === '' || (v !== CUSTOM && nativeValue.get.call(this) === v)) { show(false); return; }   // clé de la liste (ou vide)
 nativeValue.set.call(this, CUSTOM);
 txt.value = v === CUSTOM ? '' : clean(v);
 show(true);
 }
 });
 // Choix de « Autre » par l'utilisateur : le champ apparaît et reçoit le curseur (pas lors d'une écriture programmatique).
 sel.addEventListener('change', function() {
 var on = nativeValue.get.call(sel) === CUSTOM;
 show(on);
 if (on && document.activeElement === sel) txt.focus();
 });
 })();

 // Vérification des éléments DOM requis pour le payload 
 (function() {
 var reqIds = ['inp-titre','inp-email','inp-telephone','inp-whatsapp','inp-localisation','inp-nationalite','inp-ddn','inp-lieu-naissance','inp-genre','inp-situation-matrimoniale','inp-profil','inp-objectif','inp-linkedin','inp-github','inp-portfolio-url'];
 reqIds.forEach(function(id) {
 if (!document.getElementById(id)) {
 cvDebug.warn('Champ DOM manquant : #' + id + ' (valeur sera null/vide)');
 }
 });
 })();

 // Charge utile : construite par le CV Studio (public/js/cv-studio/studio.form.js), PARTAGÉE avec l'aperçu en direct
 // — ce qui est enregistré est donc exactement ce qui s'affiche dans l'aperçu.
 const payload = PHCvStudio.form.collect({ photo: 'data' });
 payload.design = PHCvStudio.design.toPayload();                                   // réglages de design (écarts du modèle)
 if (PHCvStudio.topbar && PHCvStudio.topbar.docName) { payload.doc_name = PHCvStudio.topbar.docName(); }  // « Renommer »

 cvDebug.data('Payload envoyé au serveur', {
 cv_id: payload.cv_id,
 template_id: payload.template_id,
 prenom: payload.prenom,
 nom: payload.nom,
 competences_count: payload.competences.length,
 langues_count: payload.langues.length,
 formations_count: payload.formations.length,
 experiences_count: payload.experiences.length,
 projets_count: payload.projets.length,
 certifications_count: payload.certifications.length,
 centres_interet_count: payload.centres_interet.length,
 references_pro_count: payload.references_pro.length,
 });

 try {
 const body = JSON.stringify(payload);
 // keepalive (fermeture de l'onglet) : limité à ~64 Ko par les navigateurs, donc seulement pour un envoi léger (sans nouvelle photo).
 const res = await fetch(BASE_PATH + '/api/utilisateur/cv/save', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: !!opts.keepalive && body.length < 60000 });
 cvDebug.info('Réponse HTTP reçue : status=' + res.status);
 const rawText = await res.text();
 cvDebug.data('Réponse brute du serveur', rawText.substring(0, 500));
 let data;
 try {
 data = JSON.parse(rawText);
 } catch(parseErr) {
 cvDebug.error('Réponse serveur non-JSON ! Contenu : ' + rawText.substring(0, 300), { parseError: parseErr.message });
 showToast(' Réponse invalide du serveur. Voir le panneau Debug.', 'error');
 throw parseErr;
 }
 cvDebug.data('Réponse JSON parsée', data);

 // Afficher les infos de debug PHP si présentes
 if (data.debug_php) {
 cvDebug.error(' DEBUG PHP serveur : ' + (data.debug_php.type||'') + ' — ' + (data.debug_php.message||''), data.debug_php);
 }

 if (data.success) {
 if (!CV_ID && data.cv_id) {
  window.history.replaceState({}, '', BASE_PATH + '/utilisateur/cv/' + data.cv_id + '/edit');
  CV_ID = data.cv_id; // le CV vient d'être créé : les prochains clics sur "Enregistrer" doivent modifier, pas recréer
 }
 // Mettre à jour le chemin photo existant côté JS si le serveur renvoie un chemin
 if (data.photo_path) {
 existingPhotoPath = data.photo_path;
 photoDataUrl = null; // la photo est maintenant stockée, plus besoin du base64
 }
 photoRemoved = false; // la suppression éventuelle vient d'être enregistrée
 cvDebug.ok('Sauvegarde réussie ! cv_id=' + data.cv_id + ', slug=' + data.slug);
  if (window.PHCvStudio && PHCvStudio.form) { PHCvStudio.form.markSaved(); }
 // Met à jour, sans rechargement : la liste ici ET la page publique / aperçu ouverts dans d'autres onglets
 if (window.PH_LIVE) { PH_LIVE.refresh(); PH_LIVE.broadcast({kind:'cv', slug: data.slug, id: data.cv_id}); }
 // D-036 : l'enregistrement ne consomme plus de modification (comptées au téléchargement) : plus d'alerte ici.
 if (data.slug) CV_SLUG_JS = data.slug;   // lu par CvEditorState.slug (accesseur)
 if (previewAfter) {
 let previewUrl;
 const freshSlug = data.slug || CV_SLUG_JS;
 if (CV_EST_PUBLIE && freshSlug) {
 // CV déjà publié : on ouvre directement le vrai lien public (ce que voient les visiteurs)
 previewUrl = BASE_PATH + '/cv/' + encodeURIComponent(freshSlug) + '?_=' + Date.now();
 } else {
 // CV pas encore publié : aperçu privé réservé au propriétaire
 previewUrl = BASE_PATH + '/utilisateur/cv/' + data.cv_id + '/preview?_=' + Date.now();
 }
 openInlinePreview(previewUrl, 'Voir mon CV');
 }
 // D-036 : plus de fenêtre « CV enregistré » : l'enregistrement est automatique et silencieux (état dans la barre du haut).
 return true;
 } else if (data.limit_reached) {
 cvDebug.warn('Limite atteinte : ' + data.message);
 showToast(' ' + data.message, 'error');
 setTimeout(async () => {
 if (await customConfirm(data.message, {title: 'Voulez-vous voir les abonnements disponibles ?', okText: 'Voir les abonnements', danger: false})) {
 window.location.href = BASE_PATH + '/utilisateur/abonnement';
 }
 }, 400);
 } else if (data.template_mismatch) {
 cvDebug.warn('Template mismatch : ' + (data.template_name||''));
 document.getElementById('upgradeTplName').textContent = '"' + (data.template_name||'') + '"';
 document.getElementById('upgradeTplPlanName').textContent = data.required_plan || 'Premium';
 document.getElementById('upgradeTplModal').classList.add('show');
 document.body.style.overflow = 'hidden';
 } else {
 cvDebug.error('Erreur serveur lors de la sauvegarde : ' + (data.message || '(pas de message)'), data);
 window.cvSaveIssue = 'error';
 if (!silent) showToast(' ' + (data.message || 'Erreur lors de la sauvegarde'), 'error');
 }
 return false;
 } catch (err) {
 cvDebug.error('Exception lors de la sauvegarde : ' + err.message, { stack: err.stack });
 window.cvSaveIssue = 'error';
 if (!silent) showToast(' Erreur réseau ou JS. Voir panneau Debug.', 'error');
 return false;
 } finally {
 const svgSave = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:14px;height:14px"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v13a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>';
 const btnTop = document.getElementById('btnSaveTop');
 if (btnTop) { btnTop.innerHTML = svgSave + ' <span>Enregistrer</span>'; btnTop.disabled = false; }
 const btnIcon = document.getElementById('btnSaveTopIcon');
 if (btnIcon) { btnIcon.innerHTML = svgSave; btnIcon.disabled = false; }
 }
}

// TOAST 
let toastTimer = null;
window.showToast = function showToast(msg, type = 'success') {
 const t = document.getElementById('toast');
 const icon = t.querySelector('svg');
 document.getElementById('toastMsg').textContent = msg;
 t.classList.remove('success', 'error');
 t.classList.add(type === 'error' ? 'error' : 'success');
 t.classList.add('show');
 clearTimeout(toastTimer);
 toastTimer = setTimeout(() => t.classList.remove('show'), 3500);
}

// ESCAPE KEY 
document.addEventListener('keydown', function(e) {
 if (e.key === 'Escape') { closeLogoutModal(); closeTemplateModal(); closeUpgradeTplModal(); }
});

// INIT 
document.addEventListener('DOMContentLoaded', function() {
 // Diagnostic données chargées 
 cvDebug.info('=== INIT PAGE CV (CV_ID=' + CV_ID + ') ===');
 cvDebug.data('Données initiales', {
 experiences: experiences.length,
 formations: formations.length,
 competences: competences.length,
 langues: langues.length,
 projets: projets.length,
 certifications: certifications.length,
 centresInteret: centresInteret.length,
 referencesPro: referencesPro.length,
 });

 function safeRender(name, fn, data) {
 try {
 fn();
 var sect = document.getElementById(name + 'Sect');
 var count = sect ? sect.querySelectorAll('.dyn-item').length : 0;
 if (data && data.length > 0 && count === 0) {
 cvDebug.error('render' + name.charAt(0).toUpperCase() + name.slice(1) + ' : ' + data.length + ' élément(s) PHP mais 0 rendu dans le DOM !', data);
 } else if (data && data.length > 0) {
 cvDebug.ok('render' + name.charAt(0).toUpperCase() + name.slice(1) + ' : ' + count + ' élément(s) rendu(s) sur ' + data.length + ' attendu(s)');
 }
 } catch(e) {
 cvDebug.error('ERREUR render' + name.charAt(0).toUpperCase() + name.slice(1) + ' : ' + e.message, { stack: e.stack, data: data });
 // Afficher un message d'erreur inline dans la section
 var sect = document.getElementById(name + 'Sect');
 if (sect) {
 sect.innerHTML = '<div style="background:#f38ba8;color:#1e1e2e;padding:10px 14px;border-radius:8px;font-size:13px;font-weight:600;margin:8px 0;"> Erreur lors du chargement de cette section : ' + e.message + '<br><small style="font-weight:normal">Voir le panneau Debug en bas à droite pour plus de détails.</small></div>';
 }
 console.error('[CV] render' + name + ':', e);
 }
 }

 // Initialiser les sections dynamiques — chaque render est isolé
 // pour qu'une erreur sur une section ne bloque pas les autres
 var _expSnap = [...experiences];
 var _formSnap = [...formations];
 var _compSnap = [...competences];
 var _langSnap = [...langues];
 var _projSnap = [...projets];
 var _certSnap = [...certifications];
 var _interSnap = [...centresInteret];
 var _refSnap = [...referencesPro];

 safeRender('experience', renderExperiences, _expSnap);
 safeRender('formation', renderFormations, _formSnap);
 safeRender('competence', renderCompetences, _compSnap);
 safeRender('langue', renderLangues, _langSnap);
 safeRender('projet', renderProjets, _projSnap);
 safeRender('certif', renderCertifications, _certSnap);
 safeRender('interet', renderInterets, _interSnap);
 safeRender('ref', renderReferences, _refSnap);

 // Vérification post-render : comparer DOM avec données PHP
 setTimeout(function() {
 var sects = [
 { id:'experienceSect', arr:_expSnap, label:'Expériences' },
 { id:'formationSect', arr:_formSnap, label:'Formations' },
 { id:'competenceSect', arr:_compSnap, label:'Compétences' },
 { id:'langueSect', arr:_langSnap, label:'Langues' },
 { id:'projetSect', arr:_projSnap, label:'Logiciels' },
 { id:'certifSect', arr:_certSnap, label:'Certifications' },
 { id:'interetSect', arr:_interSnap, label:'Centres d\'intérêt' },
 { id:'refSect', arr:_refSnap, label:'Références' },
 ];
 var hasProblems = false;
 sects.forEach(function(s) {
 var sect = document.getElementById(s.id);
 var domCount = sect ? sect.querySelectorAll('.dyn-item').length : -1;
 if (s.arr.length > 0 && domCount !== s.arr.length) {
 cvDebug.warn(' Post-render ' + s.label + ' : DOM=' + domCount + ' items / PHP=' + s.arr.length + ' items — DÉSYNCHRONISATION !', s.arr);
 hasProblems = true;
 }
 });
 if (!hasProblems) {
 cvDebug.ok('Post-render OK : toutes les sections sont correctement rendues.');
 }
 cvDebug.info('=== FIN INIT ===');
 }, 500);

 // Wire inputs → updateCvPreview 
 const liveInputIds = ['inp-prenom','inp-nom','inp-titre','inp-email','inp-telephone','inp-whatsapp','inp-localisation','inp-profil','inp-objectif'];
 liveInputIds.forEach(id => {
 const el = document.getElementById(id);
 if (el) el.addEventListener('input', () => updateCvPreview());
 });

 // Sélectionner le premier template disponible si aucun sélectionné 
 // Vérification robuste : forcer sélection visuelle + valeur input hidden
 const autoSelectTemplate = () => {
 const currentId = parseInt(document.getElementById('selectedTemplateId').value || '0');
 let targetItem = null;

 // 1. Chercher le template correspondant à l'ID déjà défini (nouveau CV ou édition)
 if (currentId > 0) {
 targetItem = document.getElementById('cv-tpl-btn-' + currentId);
 }

 // 2. Si pas trouvé ou verrouillé, prendre le premier template accessible
 // Utiliser la vraie classe CSS des cartes : .cv-tpl-card (pas .template-item)
 // et la vraie classe de verrouillage : .cv-tpl-locked (pas .locked)
 if (!targetItem || targetItem.classList.contains('cv-tpl-locked')) {
 targetItem = document.querySelector('.cv-tpl-card:not(.cv-tpl-locked)');
 }

 // 3. Appliquer la sélection
 if (targetItem) {
 document.querySelectorAll('.cv-tpl-card').forEach(t => t.classList.remove('cv-tpl-selected'));
 targetItem.classList.add('cv-tpl-selected');
 try {
 const data = JSON.parse(targetItem.dataset.tpl || '{}');
 if (data.id) {
 document.getElementById('selectedTemplateId').value = data.id; if (window.cvsRebuild) cvsRebuild();
 if (typeof applyCvTplColors === 'function') applyCvTplColors(data);
 }
 } catch (e) { console.warn('autoSelectTemplate parse error:', e); }
 }
 };
 autoSelectTemplate();

 // Premier rendu preview 
 // Si une photo existante est définie (fichier présent sur disque), l'afficher dans l'avatar preview
 if (existingPhotoPath) {
 const docAv = document.getElementById('cvDocAvatar');
 if (docAv) docAv.innerHTML = `<img src="${BASE_PATH}/${String(existingPhotoPath).replace(/^\/+/, '')}" alt="">`;
 }
 updateCvPreview();

 // Toast après paiement
 const params = new URLSearchParams(window.location.search);
 if (params.get('paid') === '1') {
 history.replaceState(null, '', window.location.pathname);
 setTimeout(() => showToast(' CV enregistré avec succès !'), 400);
 }
});

// Gestion des clics template via onclick direct (mobile + desktop) 
// Le onclick="previewTemplate(this)" est géré directement sur chaque .template-item
// Voir portfolios.php pour le même pattern éprouvé

// Modèle par défaut (« Classique ») : utilisé par l'import du haut (studio.importer.js) quand aucun modèle n'est encore choisi.
window.CV_DEFAULT_TEMPLATE_ID = <?= (int)$classiqueTemplateId ?>;

window.setVal = function setVal(id, val) {
 const el = document.getElementById(id);
 if (el && val !== undefined && val !== null && val !== '') {
 el.value = val;
 el.dispatchEvent(new Event('input', { bubbles: true }));
 }
}

/**
 * Convertit une date quelconque vers le format YYYY-MM-DD requis par <input type="date"> * Gère : "15/08/2014", "15/8/2014", "2014-08-15", "15 août 2014", "août 2014", "2014"
 */
window.formatDateForInput = function formatDateForInput(raw) {
 if (!raw) return '';
 raw = String(raw).trim();

 // Déjà au bon format YYYY-MM-DD
 if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) return raw;

 // Format DD/MM/YYYY ou D/M/YYYY
 const dmy = raw.match(/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/);
 if (dmy) {
 const d = String(dmy[1]).padStart(2,'0');
 const m = String(dmy[2]).padStart(2,'0');
 return `${dmy[3]}-${m}-${d}`;
 }

 // Format YYYY/MM/DD ou YYYY-MM-DD (avec séparateur /)
 const ymd = raw.match(/^(\d{4})[\/\-\.](\d{1,2})[\/\-\.](\d{1,2})$/);
 if (ymd) {
 return `${ymd[1]}-${String(ymd[2]).padStart(2,'0')}-${String(ymd[3]).padStart(2,'0')}`;
 }

 // Format textuel : "15 août 2014", "15 Août 2014", "15 august 2014"
 const months = {
 'jan':1,'janv':1,'january':1,'février':2,'fevrier':2,'fev':2,'feb':2,'february':2,
 'mars':3,'mar':3,'march':3,'avril':4,'avr':4,'apr':4,'april':4,
 'mai':5,'may':5,'juin':6,'jun':6,'june':6,'juillet':7,'juil':7,'jul':7,'july':7,
 'août':8,'aout':8,'aug':8,'august':8,'septembre':9,'sept':9,'sep':9,'september':9,
 'octobre':10,'oct':10,'october':10,'novembre':11,'nov':11,'november':11,
 'décembre':12,'decembre':12,'dec':12,'december':12
 };
 const textDate = raw.match(/^(\d{1,2})\s+([a-zéûôâèùàäëïüç]+)\.?\s+(\d{4})$/i);
 if (textDate) {
 const monthKey = textDate[2].toLowerCase().replace(/é/g,'e').replace(/û/g,'u')
 .replace(/ô/g,'o').replace(/â/g,'a').replace(/è/g,'e')
 .replace(/ù/g,'u').replace(/à/g,'a');
 const mNum = months[monthKey] || months[textDate[2].toLowerCase()];
 if (mNum) {
 return `${textDate[3]}-${String(mNum).padStart(2,'0')}-${String(textDate[1]).padStart(2,'0')}`;
 }
 }

 // Année seule : "2014" → "2014-01-01"
 if (/^\d{4}$/.test(raw)) return `${raw}-01-01`;

 return ''; // format non reconnu, laisser vide
}

// Normalisation intelligente des données IA : gère les variantes de noms de champs
window.normalizeAiData = function normalizeAiData(d) {
 const n = Object.assign({}, d);

 // Normaliser les champs dont le nom peut varier selon les documents analysés
 n.prenom = n.prenom || n.first_name || n.firstName || n.prénom || '';
 n.nom = n.nom || n.last_name || n.lastName || n.surname || n.family_name || '';
 n.titre = n.titre || n.title || n.poste || n.job_title || n.position || '';
 n.localisation= n.localisation|| n.location || n.adresse || n.address || n.ville || n.city || '';
 n.nationalite = n.nationalite || n.nationality || n.nationalité || n.pays_naissance || '';

 // Normaliser situation matrimoniale et genre
 n.situation_matrimoniale = n.situation_matrimoniale || n.marital_status || n.statut_matrimonial || n.etat_civil || '';
 // Normaliser le genre : détecter M/F/Homme/Femme/Male/Female
 n.genre = n.genre || n.gender || n.sexe || '';
 if (n.genre) {
 const gLow = String(n.genre).toLowerCase().trim();
 if (['m','h','male','homme','masculin','man'].includes(gLow)) n.genre = 'homme';
 else if (['f','female','femme','féminin','woman','w'].includes(gLow)) n.genre = 'femme';
 else n.genre = '';
 }
 // Si genre non extrait mais déductible du prénom ou de la situation matrimoniale
 if (!n.genre) {
 const sm = (n.situation_matrimoniale || '').toLowerCase();
 if (sm === 'marié' || sm === 'veuf' || sm === 'marie') n.genre = 'homme';
 else if (sm === 'mariée' || sm === 'veuve') n.genre = 'femme';
 }

 // Normaliser date de naissance et lieu de naissance
 n.date_naissance = n.date_naissance || n.date_of_birth || n.birth_date || n.ddn || n.naissance || '';
 n.lieu_naissance = n.lieu_naissance || n.lieu_de_naissance || n.place_of_birth || n.birth_place || n.birth_city || '';
 n.email = n.email || n.mail || n.courriel || '';
 n.telephone = n.telephone || n.phone || n.tel || n.mobile || n.téléphone || '';
 n.whatsapp = n.whatsapp || n.whatsApp || '';
 n.profil = n.profil || n.profil_resume || n.summary || n.resume || n.about || n.presentation || n.à_propos || '';
 n.objectif = n.objectif || n.objective || n.objectif_professionnel || n.career_objective || '';

 // Normaliser les réseaux sociaux
 if (!n.reseaux) n.reseaux = {};
 n.reseaux.linkedin = n.reseaux.linkedin || n.linkedin || d.linkedin || '';
 n.reseaux.github = n.reseaux.github || n.github || d.github || '';
 n.reseaux.portfolio = n.reseaux.portfolio || n.portfolio || d.portfolio || d.portfolio_url || '';

 // Normaliser les expériences (plusieurs structures possibles)
 if (!Array.isArray(n.experiences) || n.experiences.length === 0) {
 n.experiences = n.experience || n.work_experience || n.professional_experience || n.emplois || [];
 }
 if (Array.isArray(n.experiences)) {
 n.experiences = n.experiences.map(e => ({
 poste: e.poste || e.title || e.position || e.job_title || e.fonction || '',
 entreprise: e.entreprise || e.company || e.employer || e.organization || e.lieu || '',
 ville: e.ville || e.city || e.town || '',
 pays: e.pays || e.country || '',
 date_debut: e.date_debut || e.start || e.start_date || e.début || e.from || '',
 date_fin: e.date_fin || e.end || e.end_date || e.fin || e.to || '',
 description:e.description|| e.missions || e.tasks || e.responsibilities || e.details || '',
 en_cours: e.en_cours || e.current || false,
 }));
 }

 // Normaliser les formations
 if (!Array.isArray(n.formations) || n.formations.length === 0) {
 n.formations = n.education || n.formation || n.études || n.studies || [];
 }
 if (Array.isArray(n.formations)) {
 n.formations = n.formations.map(f => ({
 diplome: f.diplome || f.degree || f.diploma || f.titre || f.qualification || '',
 etablissement: f.etablissement || f.school || f.university|| f.institution || f.établissement || '',
 ville: f.ville || f.city || f.town || '',
 pays: f.pays || f.country || '',
 annee_debut: f.annee_debut || f.start_year || f.start || f.début || '',
 annee_fin: f.annee_fin || f.end_year || f.end || f.fin || f.année || f.year || '',
 description: f.description || f.mention || f.details || '',
 }));
 }

 // Normaliser les compétences
 if (!Array.isArray(n.competences) || n.competences.length === 0) {
 n.competences = n.skills || n.competence || n.compétences || [];
 }

 // Normaliser les logiciels/outils
 if (!Array.isArray(n.logiciels) || n.logiciels.length === 0) {
 n.logiciels = n.logiciel || n.softwares || n.software || n.outils || n.tools || n.logiciels_maitrises || [];
 }

 // Normaliser les langues
 if (!Array.isArray(n.langues) || n.langues.length === 0) {
 n.langues = n.languages || n.langue || [];
 }
 if (Array.isArray(n.langues)) {
 n.langues = n.langues.map(l => {
 if (typeof l === 'string') return { nom: l, niveau: 'Courant' };
 return {
 nom: l.nom || l.name || l.langue || l.language || '',
 niveau: l.niveau || l.level || 'Courant',
 };
 });
 }

 // Normaliser les certifications
 if (!Array.isArray(n.certifications) || n.certifications.length === 0) {
 n.certifications = n.certifications || n.certificates || n.certifs || [];
 }
 if (Array.isArray(n.certifications)) {
 n.certifications = n.certifications.map(c => ({
 titre: c.titre || c.title || c.nom || '',
 organisme:c.organisme|| c.issuer || c.organization || c.provider || '',
 annee: c.annee || c.year || c.date || c.année || '',
 }));
 }

 // Normaliser les centres d'intérêt
 if (!Array.isArray(n.centres_interet) || n.centres_interet.length === 0) {
 n.centres_interet = n.hobbies || n.interests || n.loisirs || n.centres_intérêt || [];
 }

 // Normaliser les références professionnelles
 if (!Array.isArray(n.references_pro) || n.references_pro.length === 0) {
 n.references_pro = n.references_pro || n.references || n.reference || n.referrals ||
 n.professional_references || n.contacts_reference || n.personnes_a_contacter || [];
 }
 if (Array.isArray(n.references_pro)) {
 n.references_pro = n.references_pro.map(r => {
 if (typeof r === 'string') return { nom: r, poste:'', entreprise:'', telephone:'', email:'' };
 return {
 nom: r.nom || r.name || r.full_name || r.nom_complet || '',
 poste: r.poste || r.fonction || r.title || r.position || r.job_title || '',
 entreprise: r.entreprise || r.company || r.organisation || r.organization || '',
 telephone: r.telephone || r.phone || r.tel || r.téléphone || r.mobile || '',
 email: r.email || r.mail || r.courriel || '',
 };
 });
 }

 return n;
}

/* ═══ Pont vers le CV Studio (public/js/cv-studio/studio.form.js) ═══════════════════════════════════
   Les variables « let » ci-dessus ne sont pas des propriétés de window : on expose ici, explicitement et
   en un seul endroit, ce dont le studio a besoin. Toute modification de ces variables doit se refléter ici. */
window.CvEditorState = {
  get cvId() { return CV_ID; },
  /** Lien public du CV (généré par le serveur ; connu après le premier enregistrement). */
  get slug() { return CV_SLUG_JS; },
  get portfolioId() { return currentPortfolioId; },
  get photoDataUrl() { return photoDataUrl; },
  get existingPhotoPath() { return existingPhotoPath; },
  get photoRemoved() { return photoRemoved; },
  /**
   * Fixe la photo du CV depuis la fenêtre « Photo » du studio : data:image/(jpeg|png|webp);base64,… ou null (= retirer).
   * Même effet que l'ancien bouton de fichier : la photo n'est envoyée au serveur qu'à l'enregistrement.
   */
  setPhoto: function (dataUrl) {
    var av = document.getElementById('cvDocAvatar');
    if (dataUrl === null || dataUrl === undefined || dataUrl === '') {
      photoDataUrl = null; existingPhotoPath = null; photoRemoved = true;
      paintPhotoBox(null);
      if (av) { av.textContent = USER_INITIALS || 'CV'; }   // updateCvPreview() remet les initiales du nom saisi
    } else {
      if (!/^data:image\/(?:jpeg|png|webp);base64,[A-Za-z0-9+\/=]+$/.test(dataUrl)) { return false; }
      photoDataUrl = dataUrl; existingPhotoPath = null; photoRemoved = false;
      paintPhotoBox(dataUrl);
      if (av) { av.textContent = ''; var im2 = document.createElement('img'); im2.src = dataUrl; im2.alt = ''; av.appendChild(im2); }
    }
    if (typeof updateCvPreview === 'function') { updateCvPreview(); }
    return true;
  },
  /** Remplace un des tableaux de données de l'éditeur (nom = nom de la variable) ; le rendu est refait par renderXxx(). */
  setList: function (name, value) {
    var v = Array.isArray(value) ? value : [];
    switch (name) {
      case 'experiences': experiences = v; break;       case 'formations': formations = v; break;
      case 'competences': competences = v; break;       case 'langues': langues = v; break;
      case 'projets': projets = v; break;               case 'certifications': certifications = v; break;
      case 'centresInteret': centresInteret = v; break; case 'referencesPro': referencesPro = v; break;
    }
  },
};

window.fillCvForm = function fillCvForm(rawData) {
 // Normaliser intelligemment les données avant remplissage
 const d = normalizeAiData(rawData);

 // Champs texte simples 
 setVal('inp-nom', d.nom || '');
 setVal('inp-prenom', d.prenom || '');
 setVal('inp-titre', d.titre || '');
 setVal('inp-localisation',d.localisation || '');
 setVal('inp-nationalite', d.nationalite || '');
 setVal('inp-email', d.email || '');

 // Date et lieu de naissance 
 if (d.date_naissance) {
 const dateFormatted = formatDateForInput(d.date_naissance);
 if (dateFormatted) setVal('inp-ddn', dateFormatted);
 }
 setVal('inp-lieu-naissance', d.lieu_naissance || '');
 setVal('inp-telephone', d.telephone || '');

 // Genre (déduction IA) 
 if (d.genre) {
 const genreEl = document.getElementById('inp-genre');
 if (genreEl) { genreEl.value = d.genre; genreEl.dispatchEvent(new Event('change')); }
 }

 // Situation matrimoniale 
 if (d.situation_matrimoniale) {
 const smEl = document.getElementById('inp-situation-matrimoniale');
 if (smEl) {
 // Mapping des valeurs textuelles vers les clés du select
 const smMap = {
 'célibataire':'celibataire','celibataire':'celibataire','single':'celibataire',
 'célibataire sans enfant':'celibataire_sans_enfant','celibataire sans enfant':'celibataire_sans_enfant','single without children':'celibataire_sans_enfant','single, no children':'celibataire_sans_enfant',
 'célibataire avec enfant':'celibataire_avec_enfant','célibataire avec enfants':'celibataire_avec_enfant','celibataire avec enfant':'celibataire_avec_enfant','celibataire avec enfants':'celibataire_avec_enfant','single with children':'celibataire_avec_enfant','single, with children':'celibataire_avec_enfant',
 'marié':'marie','mariée':'marie','married':'marie','marie':'marie',
 'divorcé':'divorce','divorcée':'divorce','divorced':'divorce','divorce':'divorce',
 'veuf':'veuf','veuve':'veuf','widowed':'veuf','widow':'veuf',
 'concubinage':'concubinage','en concubinage':'concubinage','cohabiting':'concubinage',
 'pacsé':'pacse','pacsée':'pacse','pacs':'pacse','pacse':'pacse',
 };
 const smKey = smMap[(d.situation_matrimoniale||'').toLowerCase().trim()] || '';
 // Clé de la liste si le texte est reconnu ; sinon le texte lui-même devient la saisie libre « Autre ».
 smEl.value = smKey || String(d.situation_matrimoniale).trim(); smEl.dispatchEvent(new Event('change'));
 }
 }
 setVal('inp-whatsapp', d.whatsapp || '');
 setVal('inp-profil', d.profil || '');
 setVal('inp-objectif', d.objectif || '');

 // Réseaux sociaux 
 if (d.reseaux) {
 setVal('inp-linkedin', d.reseaux.linkedin || '');
 setVal('inp-github', d.reseaux.github || '');
 setVal('inp-portfolio-url', d.reseaux.portfolio || '');
 }

 // Compétences — on réutilise addCompetence() natif 
 if (Array.isArray(d.competences) && d.competences.length > 0) {
 competences = [];
 document.getElementById('competenceSect').innerHTML = '';
 dynCounters.competence = 0;
 d.competences.forEach(comp => {
 const nom = typeof comp === 'string' ? comp : (comp.nom || comp.name || '');
 // Convertir niveau 0-100 vers 1-5 (interne)
 const rawNiv = typeof comp === 'object' ? parseInt(comp.niveau || 80) : 80;
 const niveau = String(Math.max(1, Math.min(5, Math.round(rawNiv / 20))));
 if (nom) addCompetence({ nom, niveau });
 });
 }

 // Logiciels — on réutilise addProjet() natif 
 if (Array.isArray(d.logiciels) && d.logiciels.length > 0) {
 projets = [];
 document.getElementById('projetSect').innerHTML = '';
 dynCounters.projet = 0;
 d.logiciels.forEach(log => {
 const nom = typeof log === 'string' ? log : (log.nom || log.name || '');
 // Convertir niveau 0-100 vers 1-5 (interne)
 const rawNiv = typeof log === 'object' ? parseInt(log.niveau || 80) : 80;
 const niveau = String(Math.max(1, Math.min(5, Math.round(rawNiv / 20))));
 if (nom) addProjet({ nom, niveau });
 });
 }

 // Langues — on réutilise addLangue() natif 
 if (Array.isArray(d.langues) && d.langues.length > 0) {
 langues = [];
 document.getElementById('langueSect').innerHTML = '';
 dynCounters.langue = 0;
 // Mapping des niveaux du prompt IA vers les valeurs internes
 const langNiveauMap = {
 'débutant': 'debutant', 'debutant': 'debutant', 'beginner': 'debutant',
 'intermédiaire': 'intermediaire', 'intermediaire': 'intermediaire', 'intermediate': 'intermediaire',
 'courant': 'avance', 'avancé': 'avance', 'avance': 'avance', 'fluent': 'avance', 'advanced': 'avance',
 'bilingue': 'bilingue', 'bilingual': 'bilingue',
 'langue maternelle': 'natif', 'natif': 'natif', 'native': 'natif', 'maternel': 'natif',
 };
 d.langues.forEach(lang => {
 const nom = lang.nom || '';
 const rawNiv = (lang.niveau || 'intermédiaire').toLowerCase().trim();
 const niveau = langNiveauMap[rawNiv] || 'intermediaire';
 if (nom) addLangue({ langue: nom, niveau });
 });
 }

 // Expériences — on réutilise addExperience() natif 
 if (Array.isArray(d.experiences) && d.experiences.length > 0) {
 experiences = [];
 document.getElementById('experienceSect').innerHTML = '';
 dynCounters.experience = 0;
 d.experiences.forEach(exp => {
 if (exp.poste || exp.entreprise) addExperience(exp);
 });
 }

 // Formations — on réutilise addFormation() natif 
 if (Array.isArray(d.formations) && d.formations.length > 0) {
 formations = [];
 document.getElementById('formationSect').innerHTML = '';
 dynCounters.formation = 0;
 d.formations.forEach(form => {
 if (form.diplome || form.etablissement) addFormation(form);
 });
 }

 // Certifications — on réutilise addCertification() natif 
 if (Array.isArray(d.certifications) && d.certifications.length > 0) {
 certifications = [];
 document.getElementById('certifSect').innerHTML = '';
 dynCounters.certif = 0;
 d.certifications.forEach(cert => {
 const nom = cert.titre || cert.nom || cert.name || '';
 if (nom) addCertification({
 nom,
 organisme: cert.organisme || cert.issuer || '',
 date: cert.annee || cert.date || cert.year || '',
 url: cert.url || '',
 });
 });
 }

 // Centres d'intérêt — on réutilise addInteret() natif 
 if (Array.isArray(d.centres_interet) && d.centres_interet.length > 0) {
 centresInteret = [];
 document.getElementById('interetSect').innerHTML = '';
 dynCounters.interet = 0;
 d.centres_interet.forEach(interet => {
 const val = typeof interet === 'string' ? interet : (interet.nom || interet.name || interet.interet || '');
 if (val) addInteret({ interet: val });
 });
 }

 // Références professionnelles — on réutilise addReference() natif 
 if (Array.isArray(d.references_pro) && d.references_pro.length > 0) {
 referencesPro = [];
 document.getElementById('refSect').innerHTML = '';
 dynCounters.ref = 0;
 d.references_pro.forEach(ref => {
 if (ref.nom || ref.entreprise) addReference(ref);
 });
 }

 if (typeof updateCvPreview === 'function') updateCvPreview();

 // Scroll vers le formulaire
 document.getElementById('inp-nom').scrollIntoView({ behavior: 'smooth', block: 'center' });
}

// Helper pour vider une section de liste dynamique (gardé pour compatibilité)
window.clearSection = function clearSection(listId) {
 const el = document.getElementById(listId);
 if (el) el.innerHTML = '';
}

// Supprime une miniature média (photo projet, image diplôme…)
window.removeMedia = function removeMedia(uid, type) {
 const el = document.getElementById(uid);
 if (el) {
 el.style.opacity = '0';
 el.style.transform = 'scale(.85)';
 el.style.transition = '.2s';
 setTimeout(() => el.remove(), 200);
 }
};

window.escHtml = function escHtml(str) {
 if (!str) return '';
 return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// 
// DRAG & DROP REORDER ENGINE — sections dynamiques du CV
// 
const cvSectMapping = {
 experience: 'experienceSect',
 formation: 'formationSect',
 competence: 'competenceSect',
 langue: 'langueSect',
 projet: 'projetSect',
 certif: 'certifSect',
 interet: 'interetSect',
 ref: 'refSect'
};
const cvSectMappingRev = Object.fromEntries(Object.entries(cvSectMapping).map(([k,v]) => [v,k]));

// Déplacer une section (Expérience, Formation, etc.) vers le haut ou le bas via les flèches
window.moveDynItem = function moveDynItem(btn, dir) {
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
 const type = cvSectMappingRev[sect.id];
 if (type) { cvRenumberItems(type); cvUpdateSortHint(type); }
 if (typeof updateCvPreview === 'function') { try { updateCvPreview(); } catch(e) {} }
}

let _cvDragSrc = null;
let _cvDropPh = null;

function _cvGetPh() {
 if (!_cvDropPh) {
 _cvDropPh = document.createElement('div');
 _cvDropPh.className = 'dyn-drop-placeholder';
 _cvDropPh.textContent = 'Déposer ici';
 }
 return _cvDropPh;
}
function _cvRemovePh() {
 if (_cvDropPh && _cvDropPh.parentNode) _cvDropPh.parentNode.removeChild(_cvDropPh);
}

window.initDragFromHandle = function initDragFromHandle(e, handle) {
 const item = handle.closest('.dyn-item');
 if (!item) return;
 item.setAttribute('draggable', 'true');
}

function cvUpdateSortHint(type) {
 const sectId = cvSectMapping[type];
 const sect = document.getElementById(sectId);
 const hint = document.getElementById(sectId + '-hint');
 if (!hint || !sect) return;
 hint.style.display = sect.querySelectorAll('.dyn-item').length >= 2 ? 'block' : 'none';
}

function cvRenumberItems(type) {
 const sect = document.getElementById(cvSectMapping[type]);
 if (!sect) return;
 const typeLabel = { experience:'Expérience', formation:'Formation', competence:'Compétence',
 langue:'Langue', projet:'Logiciel', certif:'Certification', interet:'Intérêt', ref:'Référence' };
 let n = 1;
 sect.querySelectorAll('.dyn-item').forEach(item => {
 const badge = item.querySelector('.dyn-item-num');
 const title = item.querySelector('.dyn-item-title');
 if (badge) badge.textContent = n;
 if (title) {
 [...title.childNodes].forEach(node => { if (node.nodeType === Node.TEXT_NODE) node.remove(); });
 title.appendChild(document.createTextNode(' ' + (typeLabel[type]||type) + ' ' + n));
 }
 n++;
 });
}

function initCvDragSection(type) {
 const sectId = cvSectMapping[type];
 const sect = document.getElementById(sectId);
 if (!sect) return;

 sect.addEventListener('dragstart', e => {
 const item = e.target.closest('.dyn-item');
 if (!item) return;
 _cvDragSrc = item;
 e.dataTransfer.effectAllowed = 'move';
 e.dataTransfer.setData('text/plain', item.id || '');
 setTimeout(() => item.classList.add('dyn-dragging'), 0);
 });

 sect.addEventListener('dragend', e => {
 const item = e.target.closest('.dyn-item');
 if (item) { item.classList.remove('dyn-dragging'); item.removeAttribute('draggable'); }
 _cvRemovePh();
 sect.querySelectorAll('.dyn-item').forEach(i => i.classList.remove('dyn-drag-over-above','dyn-drag-over-below'));
 _cvDragSrc = null;
 cvRenumberItems(type);
 cvUpdateSortHint(type);
 });

 sect.addEventListener('dragover', e => {
 e.preventDefault();
 e.dataTransfer.dropEffect = 'move';
 const target = e.target.closest('.dyn-item');
 if (!target || target === _cvDragSrc) return;
 sect.querySelectorAll('.dyn-item').forEach(i => i.classList.remove('dyn-drag-over-above','dyn-drag-over-below'));
 const rect = target.getBoundingClientRect();
 const ph = _cvGetPh();
 if (e.clientY < rect.top + rect.height / 2) {
 target.classList.add('dyn-drag-over-above');
 if (target.previousElementSibling !== ph) sect.insertBefore(ph, target);
 } else {
 target.classList.add('dyn-drag-over-below');
 const next = target.nextElementSibling;
 if (next !== ph) { next ? sect.insertBefore(ph, next) : sect.appendChild(ph); }
 }
 });

 sect.addEventListener('dragleave', e => {
 if (!sect.contains(e.relatedTarget)) {
 _cvRemovePh();
 sect.querySelectorAll('.dyn-item').forEach(i => i.classList.remove('dyn-drag-over-above','dyn-drag-over-below'));
 }
 });

 sect.addEventListener('drop', e => {
 e.preventDefault();
 if (!_cvDragSrc) return;
 const ph = _cvDropPh;
 if (ph && ph.parentNode === sect) {
 sect.insertBefore(_cvDragSrc, ph);
 } else {
 const target = e.target.closest('.dyn-item');
 if (target && target !== _cvDragSrc) {
 const rect = target.getBoundingClientRect();
 if (e.clientY < rect.top + rect.height / 2) sect.insertBefore(_cvDragSrc, target);
 else { const next = target.nextElementSibling; next ? sect.insertBefore(_cvDragSrc, next) : sect.appendChild(_cvDragSrc); }
 }
 }
 _cvRemovePh();
 sect.querySelectorAll('.dyn-item').forEach(i => i.classList.remove('dyn-drag-over-above','dyn-drag-over-below','dyn-dragging'));
 if (_cvDragSrc) _cvDragSrc.removeAttribute('draggable');
 cvRenumberItems(type);
 cvUpdateSortHint(type);
 });

 // Touch drag (mobile)
 let _touchItem = null, _touchClone = null, _touchOffX = 0, _touchOffY = 0, _touchLpt = null;
 function _cvStartTouchDrag(item, touch) {
 _touchItem = item;
 const rect = item.getBoundingClientRect();
 _touchOffX = touch.clientX - rect.left; _touchOffY = touch.clientY - rect.top;
 _touchClone = item.cloneNode(true);
 _touchClone.style.cssText = `position:fixed;z-index:9999;opacity:.85;pointer-events:none;width:${rect.width}px;transform:scale(1.03);box-shadow:0 20px 50px rgba(0,0,0,.25);border-radius:8px;left:${touch.clientX-_touchOffX}px;top:${touch.clientY-_touchOffY}px;`;
 document.body.appendChild(_touchClone);
 item.classList.add('dyn-dragging');
 }
 sect.addEventListener('touchstart', e => {
 const handle = e.target.closest('.dyn-drag-handle');
 const item = handle ? handle.closest('.dyn-item') : e.target.closest('.dyn-item');
 if (!item) return;
 const touch = e.touches[0];
 if (handle) {
 _cvStartTouchDrag(item, touch);
 e.preventDefault();
 } else {
 _touchLpt = setTimeout(() => { _touchLpt = null; _cvStartTouchDrag(item, touch); }, 380);
 }
 }, {passive:false});

 sect.addEventListener('touchmove', e => {
 if (_touchLpt) { clearTimeout(_touchLpt); _touchLpt = null; }
 if (!_touchItem || !_touchClone) return;
 const touch = e.touches[0];
 _touchClone.style.left = (touch.clientX - _touchOffX) + 'px';
 _touchClone.style.top = (touch.clientY - _touchOffY) + 'px';
 _touchClone.style.display = 'none';
 const el = document.elementFromPoint(touch.clientX, touch.clientY);
 _touchClone.style.display = '';
 const target = el?.closest('.dyn-item');
 sect.querySelectorAll('.dyn-item').forEach(i => i.classList.remove('dyn-drag-over-above','dyn-drag-over-below'));
 if (target && target !== _touchItem) {
 const rect = target.getBoundingClientRect();
 const ph = _cvGetPh();
 if (touch.clientY < rect.top + rect.height / 2) {
 target.classList.add('dyn-drag-over-above');
 if (target.previousElementSibling !== ph) sect.insertBefore(ph, target);
 } else {
 target.classList.add('dyn-drag-over-below');
 const next = target.nextElementSibling;
 if (next !== ph) { next ? sect.insertBefore(ph, next) : sect.appendChild(ph); }
 }
 }
 e.preventDefault();
 }, {passive:false});

 sect.addEventListener('touchend', e => {
 if (_touchLpt) { clearTimeout(_touchLpt); _touchLpt = null; }
 if (!_touchItem) return;
 if (_touchClone) { _touchClone.remove(); _touchClone = null; }
 _touchItem.classList.remove('dyn-dragging');
 const touch = e.changedTouches[0];
 const ph = _cvDropPh;
 if (ph && ph.parentNode === sect) {
 sect.insertBefore(_touchItem, ph);
 } else {
 const el = document.elementFromPoint(touch.clientX, touch.clientY);
 const target = el?.closest('.dyn-item');
 if (target && target !== _touchItem) {
 const rect = target.getBoundingClientRect();
 if (touch.clientY < rect.top + rect.height / 2) sect.insertBefore(_touchItem, target);
 else { const next = target.nextElementSibling; next ? sect.insertBefore(_touchItem, next) : sect.appendChild(_touchItem); }
 }
 }
 _cvRemovePh();
 sect.querySelectorAll('.dyn-item').forEach(i => i.classList.remove('dyn-drag-over-above','dyn-drag-over-below'));
 cvRenumberItems(type);
 cvUpdateSortHint(type);
 _touchItem = null;
 });

 sect.addEventListener('touchcancel', () => {
 if (_touchLpt) { clearTimeout(_touchLpt); _touchLpt = null; }
 if (_touchClone) { _touchClone.remove(); _touchClone = null; }
 if (_touchItem) { _touchItem.classList.remove('dyn-dragging'); _touchItem = null; }
 _cvRemovePh();
 sect.querySelectorAll('.dyn-item').forEach(i => i.classList.remove('dyn-drag-over-above','dyn-drag-over-below'));
 });
}

// Init au chargement
document.addEventListener('DOMContentLoaded', () => {
 Object.keys(cvSectMapping).forEach(type => {
 initCvDragSection(type);
 cvUpdateSortHint(type);
 });
});


})();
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
  const overlay = document.getElementById('inlinePreviewModal');
  const frame   = document.getElementById('inlinePreviewFrame');
  const tabBtn  = document.getElementById('inlinePreviewNewTab');
  const titleEl = document.getElementById('inlinePreviewTitle');
  if (!overlay || !frame) return;
  if (titleEl) titleEl.textContent = title || 'Aperçu';
  if (tabBtn)  tabBtn.href = url;
  // Force toujours un rechargement complet de l'iframe (même si l'URL est
  // identique à la précédente, ex. deux clics sur "Prévisualiser" sans avoir
  // fermé la pop-up entre-temps) afin de ne jamais afficher un contenu périmé.
  frame.src = 'about:blank';
  requestAnimationFrame(() => { frame.src = url; });
  overlay.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeInlinePreview() {
  const overlay = document.getElementById('inlinePreviewModal');
  const frame   = document.getElementById('inlinePreviewFrame');
  if (overlay) overlay.classList.remove('open');
  if (frame)   frame.src = '';
  document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    closeInlinePreview();
    closeCvTplPreview();
  }
});
document.getElementById('inlinePreviewModal').addEventListener('click', function(e) {
  if (e.target === this) closeInlinePreview();
});


</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>

<script src="<?= BASE_PATH ?>/js/cv-optional-fields.js?v=<?= (int) @filemtime(public_path('js/cv-optional-fields.js')) ?>" defer></script>
<script src="<?= BASE_PATH ?>/js/share-modal.js?v=<?= (int) @filemtime(public_path('js/share-modal.js')) ?>"></script>
<?php include resource_path('views/user/partials/cv-studio-assets.php'); ?>
<script>
/* Après tous les modules du studio (exécutés à DOMContentLoaded), on affiche la page finale. */
document.addEventListener('DOMContentLoaded', function () { setTimeout(function () { document.body.classList.add('cvs-ready'); window.dispatchEvent(new Event('resize')); }, 0); });
</script>
</body>
</html>
