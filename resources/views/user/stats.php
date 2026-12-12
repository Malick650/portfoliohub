<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Statistiques &mdash; <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-sidebar.css?v=<?= (int) @filemtime(public_path('css/ph-sidebar.css')) ?>">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#F4F3FF;--bg-card:#FFFFFF;--sidebar:#12112a;--sidebar-2:#1c1b38;
  --sidebar-border:rgba(255,255,255,.04);--text:#1a1a2c;--text-2:#4a5568;--text-3:#94a3b8;
  --accent:#667eea;--accent-2:#764ba2;--accent-glow:rgba(102,126,234,.22);
  --grad:linear-gradient(135deg,#667eea 0%,#764ba2 100%);
  --grad-soft:linear-gradient(135deg,rgba(102,126,234,.09) 0%,rgba(118,75,162,.09) 100%);
  --grad-green:linear-gradient(135deg,#11998e,#38ef7d);
  --grad-orange:linear-gradient(135deg,#f093fb,#f5576c);
  --grad-blue:linear-gradient(135deg,#4facfe,#00f2fe);
  --grad-teal:linear-gradient(135deg,#43e97b,#38f9d7);
  --green:#059669;--orange:#d97706;
  --border:rgba(102,126,234,.15);--border-card:rgba(0,0,0,.07);
  --shadow:0 4px 24px rgba(102,126,234,.12);--shadow-lg:0 20px 60px rgba(102,126,234,.2);
  --radius:16px;--radius-sm:10px;--radius-lg:24px;
  --sidebar-w:268px;--header-h:68px;
  --font-display:'Instrument Serif',Georgia,serif;--font-body:'Nunito',sans-serif;
  --ease:cubic-bezier(.4,0,.2,1);--transition:all .25s var(--ease);
}
html{height:100%}
body{font-family:var(--font-body);background:var(--bg);color:var(--text);min-height:100vh;display:flex;overflow-x:hidden;width:100%}
a{text-decoration:none;color:inherit}
button{cursor:pointer;border:none;background:none;font-family:var(--font-body)}
::-webkit-scrollbar{width:4px}
::-webkit-scrollbar-thumb{background:rgba(102,126,234,.2);border-radius:10px}

/* SIDEBAR */






































/* MAIN */
.main{margin-left:var(--sidebar-w);flex:1;min-width:0;display:flex;flex-direction:column;min-height:100vh;width:calc(100% - var(--sidebar-w));overflow-x:hidden;padding-top:var(--header-h);}
.topbar{height:var(--header-h);background:rgba(244,243,255,.94);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px);border-bottom:1px solid rgba(102,126,234,.1);display:flex;align-items:center;justify-content:space-between;padding:0 32px;position: fixed; top: 0; left: var(--sidebar-w); right: 0;z-index:100;width:100%}
.topbar-left{display:flex;align-items:center;gap:14px;min-width:0}
.topbar-title{font-family:var(--font-display);font-size:1.2rem;font-weight:400;color:var(--text);line-height:1}
.topbar-breadcrumb{font-size:.72rem;color:var(--text-3);margin-top:3px}
.topbar-right{display:flex;align-items:center;gap:8px;flex-shrink:0}
.topbar-btn{width:40px;height:40px;border-radius:11px;background:var(--bg-card);border:1px solid rgba(102,126,234,.12);display:flex;align-items:center;justify-content:center;color:var(--text-2);transition:var(--transition);position:relative;text-decoration:none;cursor:pointer}
.topbar-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent)}
.topbar-btn svg{width:18px;height:18px}
.notif-badge{position:absolute;top:-6px;right:-6px;min-width:18px;height:18px;background:#ef4444;color:#fff;font-size:.62rem;font-weight:700;border-radius:999px;padding:0 4px;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg);line-height:1;box-sizing:border-box;white-space:nowrap;pointer-events:none}
.btn-new-pf{display:inline-flex;align-items:center;gap:7px;padding:10px 20px;border-radius:50px;background:var(--grad);color:#fff;font-weight:700;font-size:.85rem;transition:var(--transition);box-shadow:0 4px 14px rgba(102,126,234,.3);text-decoration:none;white-space:nowrap}
.btn-new-pf:hover{transform:translateY(-1px);box-shadow:0 8px 22px rgba(102,126,234,.4)}
.btn-new-pf svg{width:14px;height:14px}

.content{padding:28px 32px;flex:1;width:100%;max-width:100%;overflow-x:hidden}

/* PAGE HEADER */
.page-header{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px;margin-bottom:28px}
.page-header h1{font-family:var(--font-display);font-size:1.9rem;font-weight:400;font-style:italic;color:var(--text);line-height:1.1}
.page-header h1 span{color:var(--accent)}
.page-header p{font-size:.88rem;color:var(--text-3);margin-top:5px}

/* GLOBAL STATS */
.global-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px}
.gstat-card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);padding:20px 18px;display:flex;align-items:center;gap:14px;transition:var(--transition);box-shadow:0 2px 12px rgba(102,126,234,.06)}
.gstat-card:hover{box-shadow:var(--shadow);transform:translateY(-2px)}
.gstat-icon{width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.gstat-icon svg{width:20px;height:20px;stroke:#fff;fill:none;stroke-width:2}
.gstat-icon.purple { background: linear-gradient(135deg,#6D28D9,#7C3AED); box-shadow: 0 6px 16px rgba(109,40,217,.3); }
.gstat-icon.blue { background: linear-gradient(135deg,#6D28D9,#7C3AED); box-shadow: 0 6px 16px rgba(109,40,217,.3); }
.gstat-icon.orange { background: linear-gradient(135deg,#6D28D9,#7C3AED); box-shadow: 0 6px 16px rgba(109,40,217,.3); }
.gstat-icon.green { background: linear-gradient(135deg,#6D28D9,#7C3AED); box-shadow: 0 6px 16px rgba(109,40,217,.3); }
.gstat-val{font-family:var(--font-display);font-size:1.9rem;font-weight:400;color:var(--text);line-height:1}
.gstat-label{font-size:.75rem;color:var(--text-3);margin-top:4px;font-weight:600}

/* TABS */
.tabs-bar{display:flex;align-items:center;gap:6px;margin-bottom:22px;background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);padding:6px;width:fit-content}
.tab-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 22px;border-radius:11px;font-size:.875rem;font-weight:700;color:var(--text-2);transition:var(--transition);cursor:pointer;border:none;background:none;font-family:var(--font-body)}
.tab-btn:hover{background:var(--grad-soft);color:var(--accent)}
.tab-btn.active{background:var(--grad);color:#fff;box-shadow:0 4px 14px rgba(102,126,234,.3)}
.tab-btn svg{width:16px;height:16px;flex-shrink:0}
.tab-btn .tab-count{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 6px;border-radius:50px;font-size:.65rem;font-weight:800}
.tab-btn.active .tab-count{background:rgba(255,255,255,.25);color:#fff}
.tab-btn:not(.active) .tab-count{background:rgba(102,126,234,.12);color:var(--accent)}

/* TOAST - meme style que les pages creer un CV / portfolio : fond blanc, bordure verte/rouge */
.toast{position:fixed;bottom:20px;left:16px;right:16px;margin:0 auto;max-width:520px;background:#fff;color:#1a1916;padding:14px 18px;border-radius:12px;font-size:.87rem;font-weight:600;box-shadow:0 8px 24px rgba(26,31,54,.14);display:flex;align-items:center;gap:10px;z-index:9999;border:1.5px solid rgba(0,0,0,.08);transition:transform .35s cubic-bezier(.22,1,.36,1),opacity .3s;opacity:0;pointer-events:none;transform:translateY(70px)}
.toast.show{transform:translateY(0);opacity:1;pointer-events:auto}
.toast.success{border-color:#06d6a0}
.toast.success svg{stroke:#06d6a0 !important}
.toast.error{border-color:#ef233c}
.toast.error svg{stroke:#ef233c !important}
.toast svg{width:18px;height:18px;flex-shrink:0}

/* SORT BAR */
.section-hdr{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:14px}
.section-title{font-family:var(--font-display);font-size:1rem;font-weight:700;color:var(--text);display:flex;align-items:center;gap:8px}
.section-title svg{width:18px;height:18px;stroke:var(--accent);fill:none}
.sort-bar{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.sort-bar-label{font-size:.75rem;font-weight:700;color:var(--text-3);margin-right:2px}
.sort-btn{display:inline-flex;align-items:center;gap:5px;padding:7px 14px;border-radius:50px;font-size:.76rem;font-weight:700;border:1px solid var(--border-card);background:var(--bg-card);color:var(--text-2);transition:var(--transition);text-decoration:none}
.sort-btn:hover{background:var(--grad-soft);border-color:var(--border);color:var(--accent)}
.sort-btn.active{background:var(--grad);color:#fff;border-color:transparent;box-shadow:0 4px 12px rgba(102,126,234,.28)}
.sort-btn svg{width:12px;height:12px}

/* LAYOUT */
.stats-layout{display:grid;grid-template-columns:290px 1fr;gap:20px;align-items:start}

/* PORTFOLIO LIST */
.pf-list{display:flex;flex-direction:column;gap:10px}
.pf-list-card{background:var(--bg-card);border:1.5px solid var(--border-card);border-radius:var(--radius);padding:14px 15px;cursor:pointer;transition:var(--transition);display:flex;align-items:center;gap:11px;text-decoration:none;color:inherit;box-shadow:0 2px 8px rgba(102,126,234,.04);position:relative}
.pf-list-card:hover{border-color:var(--accent);box-shadow:var(--shadow);transform:translateX(3px)}
.pf-list-card.selected{border-color:var(--accent);background:var(--grad-soft);box-shadow:0 0 0 3px var(--accent-glow)}
.pf-thumb{width:44px;height:44px;border-radius:11px;background:var(--grad);flex-shrink:0;display:flex;align-items:center;justify-content:center;overflow:hidden;border:1px solid var(--border-card);font-weight:800;font-size:.9rem;color:#fff}
.pf-thumb img{width:100%;height:100%;object-fit:cover}
.pf-thumb svg{width:20px;height:20px;stroke:#fff;fill:none}
.pf-list-info{flex:1;min-width:0}
.pf-list-name{font-weight:700;font-size:.875rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pf-list-tpl{font-size:.68rem;color:var(--text-3);margin-top:1px}
.pf-list-stats{display:flex;gap:10px;margin-top:5px}
.pf-stat{display:flex;align-items:center;gap:3px;font-size:.7rem;font-weight:700}
.pf-stat.v{color:var(--accent)}
.pf-stat.l{color:#e11d48}
.pf-stat svg{width:11px;height:11px}
.badge-pub{background:rgba(5,150,105,.12);color:#059669;font-size:.6rem;font-weight:700;padding:3px 8px;border-radius:50px;white-space:nowrap}
.badge-brouillon{background:rgba(217,119,6,.1);color:#d97706;font-size:.6rem;font-weight:700;padding:3px 8px;border-radius:50px;white-space:nowrap}

/* DELETE BTN */
.btn-delete{display:inline-flex;align-items:center;gap:5px;padding:6px 12px;border-radius:50px;font-size:.72rem;font-weight:700;background:rgba(220,38,38,.07);border:1px solid rgba(220,38,38,.15);color:#dc2626;transition:var(--transition);cursor:pointer;font-family:var(--font-body)}
.btn-delete:hover{background:rgba(220,38,38,.14);border-color:rgba(220,38,38,.3)}
.btn-delete svg{width:12px;height:12px;flex-shrink:0}

/* CV LIST */
.cv-list{display:flex;flex-direction:column;gap:10px}
.cv-list-card{background:var(--bg-card);border:1.5px solid var(--border-card);border-radius:var(--radius);padding:14px 15px;transition:var(--transition);display:flex;align-items:flex-start;gap:11px;color:inherit;box-shadow:0 2px 8px rgba(79,172,254,.04)}
.cv-list-card:hover{border-color:#4facfe;box-shadow:0 4px 20px rgba(79,172,254,.14)}
.cv-thumb{width:44px;height:44px;border-radius:11px;background:var(--grad-blue);flex-shrink:0;display:flex;align-items:center;justify-content:center;overflow:hidden;font-weight:800;font-size:.9rem;color:#fff}
.cv-thumb svg{width:20px;height:20px;stroke:#fff;fill:none}
.cv-thumb img{width:100%;height:100%;object-fit:cover}
.cv-list-info{flex:1;min-width:0}
.cv-list-name{font-weight:700;font-size:.875rem;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cv-list-job{font-size:.68rem;color:var(--text-3);margin-top:1px}
.cv-list-status-row{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:6px}
.cv-list-actions{display:flex;gap:6px;margin-top:10px;flex-wrap:wrap}
.cv-action-btn{display:inline-flex;align-items:center;justify-content:center;gap:4px;padding:6px 12px;border-radius:50px;font-size:.7rem;font-weight:700;border:1px solid var(--border-card);background:var(--bg);color:var(--text-2);transition:var(--transition);text-decoration:none;cursor:pointer;font-family:var(--font-body);flex:1 1 auto}
.cv-action-btn:hover{border-color:#4facfe;color:#4facfe;background:rgba(79,172,254,.06)}
.cv-action-btn svg{width:11px;height:11px;flex-shrink:0}
.cv-list-actions .btn-delete{flex:1 1 auto;justify-content:center}
.list-icon-row{display:flex;gap:5px;flex-shrink:0}
.icon-btn{display:inline-flex;align-items:center;justify-content:center;width:27px;height:27px;border-radius:8px;border:1px solid var(--border-card);background:var(--bg);color:var(--text-2);flex-shrink:0;transition:var(--transition);cursor:pointer;text-decoration:none;padding:0}
.icon-btn svg{width:12px;height:12px;flex-shrink:0}
.icon-btn.view:hover{border-color:#4facfe;color:#4facfe;background:rgba(79,172,254,.08)}
.icon-btn.edit:hover{border-color:#667eea;color:#667eea;background:rgba(102,126,234,.08)}
.icon-btn.delete{border-color:rgba(220,38,38,.15);color:#dc2626;background:rgba(220,38,38,.07)}
.icon-btn.delete:hover{background:rgba(220,38,38,.14);border-color:rgba(220,38,38,.3)}
.pf-list-badge-row{display:flex;align-items:center;gap:6px;margin-top:4px}
.cv-date{font-size:.67rem;color:var(--text-3);white-space:nowrap;flex-shrink:0}

/* DETAIL PANEL */
.detail-panel{display:flex;flex-direction:column;gap:18px}

/* DETAIL HEADER */
.detail-header{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius-lg);padding:22px 24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;box-shadow:var(--shadow)}
.detail-header-left{display:flex;align-items:center;gap:14px}
.detail-avatar{width:58px;height:58px;border-radius:15px;background:var(--grad);overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;border:1.5px solid var(--border);font-weight:800;font-size:1rem;color:#fff}
.detail-avatar img{width:100%;height:100%;object-fit:cover}
.detail-name{font-family:var(--font-display);font-size:1.25rem;font-weight:400;color:var(--text)}
.detail-meta{display:flex;align-items:center;gap:10px;margin-top:5px;flex-wrap:wrap}
.dmeta{display:flex;align-items:center;gap:4px;font-size:.72rem;color:var(--text-3);font-weight:600}
.dmeta svg{width:12px;height:12px}
.dmeta.link{color:var(--accent)}
.detail-header-right{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.stat-pill{display:flex;align-items:center;gap:10px;background:var(--bg);border:1px solid var(--border-card);padding:10px 15px;border-radius:50px}
.stat-pill-icon{width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.stat-pill-icon svg{width:13px;height:13px;stroke:#fff;fill:none;stroke-width:2}
.stat-pill-icon.blue{background:linear-gradient(135deg,#6D28D9,#7C3AED)}
.stat-pill-icon.pink{background:linear-gradient(135deg,#6D28D9,#7C3AED)}
.stat-pill-icon.green{background:linear-gradient(135deg,#6D28D9,#7C3AED)}
.stat-pill-val{font-family:var(--font-display);font-weight:400;font-size:1.15rem;color:var(--text);line-height:1}
.stat-pill-lbl{font-size:.65rem;color:var(--text-3);font-weight:600;margin-top:2px}

/* DATE FILTER */
.date-filter-bar{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);padding:15px 20px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;box-shadow:0 2px 8px rgba(102,126,234,.04)}
.date-filter-label{font-size:.75rem;font-weight:700;color:var(--text-3);white-space:nowrap}
.preset-btns{display:flex;gap:5px;flex-wrap:wrap}
.preset-btn{padding:6px 13px;border-radius:50px;font-size:.74rem;font-weight:700;border:1px solid var(--border-card);background:var(--bg);color:var(--text-2);cursor:pointer;transition:var(--transition);text-decoration:none}
.preset-btn:hover{background:var(--grad-soft);color:var(--accent);border-color:var(--border)}
.preset-btn.active{background:var(--grad);color:#fff;border-color:transparent;box-shadow:0 3px 10px rgba(102,126,234,.25)}
.date-sep{color:var(--text-3);font-size:.75rem;font-weight:700;white-space:nowrap}
.date-inputs{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
.date-input{padding:7px 11px;border-radius:10px;border:1px solid var(--border-card);background:var(--bg);color:var(--text);font-size:.76rem;font-family:var(--font-body);font-weight:600;outline:none;transition:var(--transition)}
.date-input:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-glow)}
.btn-apply{display:inline-flex;align-items:center;gap:6px;padding:8px 17px;border-radius:50px;background:var(--grad);color:#fff;font-size:.76rem;font-weight:700;transition:var(--transition);box-shadow:0 4px 12px rgba(102,126,234,.25);border:none;cursor:pointer;font-family:var(--font-body)}
.btn-apply:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(102,126,234,.35)}
.btn-apply svg{width:13px;height:13px}

/* CHART CARD */
.chart-card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius-lg);padding:22px 24px;box-shadow:var(--shadow)}
.chart-card-header{display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px}
.chart-title{font-family:var(--font-display);font-size:1rem;font-weight:700;color:var(--text)}
.chart-subtitle{font-size:.72rem;color:var(--text-3);margin-top:3px}
.chart-summary{display:flex;gap:18px}
.csumm-val{font-family:var(--font-display);font-size:1.5rem;font-weight:400;color:var(--accent);line-height:1}
.csumm-lbl{font-size:.64rem;color:var(--text-3);font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-top:3px}
.chart-wrap{position:relative;height:210px}
.no-data{text-align:center;padding:30px 20px;color:var(--text-3);font-size:.86rem}
.no-data svg{width:30px;height:30px;stroke:var(--text-3);fill:none;display:block;margin:0 auto 10px}

/* DETAIL GRID */
.detail-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}
.dcard{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius);padding:18px 20px;box-shadow:0 2px 8px rgba(102,126,234,.04)}
.dcard-title{font-size:.72rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.08em;margin-bottom:14px;display:flex;align-items:center;gap:7px}
.dcard-title svg{width:13px;height:13px}
.bar-row{display:flex;align-items:center;gap:8px;margin-bottom:9px}
.bar-label{font-size:.77rem;font-weight:600;color:var(--text-2);min-width:88px;display:flex;align-items:center;gap:5px;overflow:hidden}
.bar-label span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.bar-wrap{flex:1;height:7px;background:var(--bg);border-radius:50px;overflow:hidden}
.bar-fill{height:100%;border-radius:50px;background:var(--grad);transition:width .6s var(--ease)}
.bar-fill.gr{background:var(--grad-green)}
.bar-fill.bl{background:var(--grad-blue)}
.bar-fill.or{background:var(--grad-orange)}
.bar-fill.tl{background:var(--grad-teal)}
.bar-count{font-size:.73rem;font-weight:700;color:var(--text-3);min-width:28px;text-align:right}
.dev-icon{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:5px;background:var(--grad-soft);flex-shrink:0}
.dev-icon svg{width:11px;height:11px;stroke:var(--accent);fill:none;stroke-width:2}

/* RANKING LIKES */
.rank-likes-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:10px;margin-top:0}
.rank-card{background:var(--bg);border:1px solid var(--border-card);border-radius:var(--radius-sm);padding:12px 13px;display:flex;align-items:center;gap:10px;text-decoration:none;color:inherit;transition:var(--transition)}
.rank-card:hover{border-color:var(--accent);background:var(--grad-soft)}
.rank-card.current{border-color:var(--accent);background:var(--grad-soft)}
.rank-num{font-family:var(--font-display);font-size:1.1rem;font-weight:400;min-width:28px}
.rank-info{flex:1;min-width:0}
.rank-name{font-size:.82rem;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.rank-tpl{font-size:.68rem;color:var(--text-3);margin-top:1px}
.rank-score{text-align:right;flex-shrink:0}
.rank-score-val{font-family:var(--font-display);font-weight:400;font-size:1rem;color:#e11d48}
.rank-score-lbl{font-size:.63rem;color:var(--text-3)}

/* VISITS TABLE */
.visits-card{background:var(--bg-card);border:1px solid var(--border-card);border-radius:var(--radius-lg);padding:22px 24px;box-shadow:var(--shadow)}
.vtable-wrap{overflow-x:auto;margin-top:14px}
.vtable{width:100%;border-collapse:collapse;font-size:.79rem}
.vtable th{padding:9px 12px;text-align:left;font-size:.67rem;font-weight:700;color:var(--text-3);text-transform:uppercase;letter-spacing:.07em;border-bottom:1px solid var(--border-card);white-space:nowrap}
.vtable td{padding:10px 12px;border-bottom:1px solid rgba(0,0,0,.04);vertical-align:middle}
.vtable tr:last-child td{border-bottom:none}
.vtable tr:hover td{background:rgba(244,243,255,.7)}
.v-flag{display:inline-flex;align-items:center;gap:6px;font-weight:600;color:var(--text)}
.v-dev{display:inline-flex;align-items:center;gap:5px;color:var(--text-2)}
.src-badge{display:inline-block;padding:3px 9px;border-radius:50px;font-size:.65rem;font-weight:700}
.src-direct{background:rgba(102,126,234,.1);color:var(--accent)}
.src-google{background:rgba(66,133,244,.1);color:#4285f4}
.src-facebook{background:rgba(24,119,242,.1);color:#1877f2}
.src-linkedin{background:rgba(10,102,194,.1);color:#0a66c2}
.src-twitter{background:rgba(29,161,242,.1);color:#1da1f2}
.src-whatsapp{background:rgba(37,211,102,.1);color:#25d366}
.src-tiktok{background:rgba(0,0,0,.07);color:#333}
.src-referral{background:rgba(217,119,6,.1);color:#d97706}
.v-time{color:var(--text-3);font-size:.71rem;white-space:nowrap}

/* EMPTY */
.empty-state{background:var(--bg-card);border:1.5px dashed var(--border);border-radius:var(--radius-lg);padding:56px 32px;text-align:center}
.empty-icon{width:78px;height:78px;border-radius:50%;background:var(--grad-soft);display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.empty-icon svg{width:34px;height:34px;stroke:var(--accent);fill:none}
.empty-title{font-family:var(--font-display);font-size:1.2rem;font-weight:700;color:var(--text);margin-bottom:8px}
.empty-sub{font-size:.86rem;color:var(--text-3);max-width:340px;margin:0 auto 20px;line-height:1.65}
.btn-cta{display:inline-flex;align-items:center;gap:7px;padding:11px 22px;border-radius:50px;background:var(--grad);color:#fff;font-weight:700;font-size:.86rem;transition:var(--transition);box-shadow:0 4px 14px rgba(102,126,234,.3);text-decoration:none}
.btn-cta:hover{transform:translateY(-2px);box-shadow:0 8px 22px rgba(102,126,234,.4)}

/* MODAL */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.6);backdrop-filter:blur(5px);z-index:9999;align-items:center;justify-content:center}
.modal-overlay.open{display:flex;animation:fadeIn .2s ease}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.modal-box{background:var(--bg-card);border-radius:var(--radius-lg);padding:36px 32px;max-width:420px;width:calc(100% - 32px);text-align:center;box-shadow:var(--shadow-lg);animation:popUp .25s ease}
@keyframes popUp{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.modal-icon{width:60px;height:60px;border-radius:18px;background:rgba(220,38,38,.08);display:flex;align-items:center;justify-content:center;margin:0 auto 18px}
.modal-icon svg{width:26px;height:26px;stroke:#dc2626;fill:none}
.modal-title{font-family:var(--font-display);font-size:1.3rem;font-weight:700;color:var(--text);margin-bottom:8px}
.modal-sub{font-size:.88rem;color:var(--text-3);line-height:1.65;margin-bottom:24px}
.modal-actions{display:flex;gap:10px}
.modal-actions .btn-sm{flex:1;justify-content:center}
.btn-sm{display:inline-flex;align-items:center;gap:6px;padding:11px 20px;border-radius:50px;font-size:.84rem;font-weight:700;transition:var(--transition);cursor:pointer;border:none;font-family:var(--font-body)}
.btn-sm.outline{background:none;border:1.5px solid var(--border-card);color:var(--text-2)}
.btn-sm.outline:hover{border-color:var(--accent);color:var(--accent)}
.btn-sm.danger{background:#dc2626;color:#fff;border:none;box-shadow:0 4px 14px rgba(220,38,38,.3)}
.btn-sm.danger:hover{background:#b91c1c}



/* RESPONSIVE */
@media(max-width:1400px){.detail-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:1200px){.global-stats{grid-template-columns:repeat(2,1fr)}.stats-layout{grid-template-columns:240px 1fr;gap:15px}}
@media(max-width:1024px){.topbar{left:0;right:0;}
  
  .main{margin-left:0;width:100%}
  .content{padding:22px 18px}.topbar{padding:0 18px}
  .stats-layout{grid-template-columns:1fr}
  .pf-list{display:grid;grid-template-columns:repeat(2,1fr)}
  .cv-list{display:grid;grid-template-columns:repeat(2,1fr)}
}
@media(max-width:768px){
  .global-stats{grid-template-columns:repeat(2,1fr);gap:12px}
  .gstat-val{font-size:1.45rem}
  .detail-grid{grid-template-columns:1fr}
  .pf-list{grid-template-columns:1fr}
  .cv-list{grid-template-columns:1fr}
  .detail-header{flex-direction:column;align-items:flex-start}
  .detail-header-right{width:100%}
  .stat-pill{flex:1}
  .date-filter-bar{flex-direction:column;align-items:flex-start}
  .chart-card-header{flex-direction:column;align-items:flex-start}
  .vtable th:nth-child(5),.vtable td:nth-child(5){display:none}
  .vtable th:nth-child(4),.vtable td:nth-child(4){display:none}
  .page-header h1{font-size:1.5rem}
  .tabs-bar{width:100%}.tab-btn{flex:1;justify-content:center}
}
@media(max-width:520px){
  .content{padding:14px}.topbar{padding:0 14px}
  .global-stats{gap:10px}.gstat-card{padding:13px 11px;gap:10px}
  .gstat-icon{width:40px;height:40px;border-radius:11px}.gstat-icon svg{width:16px;height:16px}
  .gstat-val{font-size:1.25rem}
  .chart-wrap{height:175px}
  .modal-box{padding:28px 20px}
  .vtable th:nth-child(3),.vtable td:nth-child(3){display:none}
  .btn-new-pf span{display:none}
  .tab-btn{padding:9px 14px;font-size:.8rem}
}
@media(max-width:380px){.global-stats{gap:8px}.gstat-card{padding:11px 9px}.gstat-val{font-size:1.1rem}
  .cv-action-btn,.cv-list-actions .btn-delete{padding:6px 6px;font-size:.65rem;gap:3px}
  .cv-action-btn svg,.cv-list-actions .btn-delete svg{width:10px;height:10px}
}

/* ── PREVIEW MODAL ── */
.preview-modal-overlay{display:none;position:fixed;inset:0;background:rgba(18,17,42,.75);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);z-index:10000;align-items:center;justify-content:center;padding:16px}
.preview-modal-overlay.open{display:flex;animation:fadeInPv .2s ease}
@keyframes fadeInPv{from{opacity:0}to{opacity:1}}
.preview-modal-box{background:#fff;border-radius:20px;width:100%;max-width:1100px;height:90vh;max-height:90vh;display:flex;flex-direction:column;box-shadow:0 40px 100px rgba(0,0,0,.4);animation:popUpPv .25s ease;overflow:hidden}
@keyframes popUpPv{from{transform:translateY(16px);opacity:0}to{transform:translateY(0);opacity:1}}
.preview-modal-header{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid rgba(0,0,0,.07);gap:10px;flex-shrink:0;position:sticky;top:0;z-index:10;background:#fff;}
.preview-modal-title{display:flex;align-items:center;gap:8px;font-size:.9rem;font-weight:700;color:#1a1a2c}
.preview-modal-title svg{width:16px;height:16px;color:#667eea}
.preview-modal-actions{display:flex;align-items:center;gap:8px;flex-shrink:0}
.preview-modal-newtab{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:50px;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;font-size:.78rem;font-weight:700;text-decoration:none;transition:all .25s;box-shadow:0 3px 10px rgba(102,126,234,.3)}
.preview-modal-newtab:hover{transform:translateY(-1px);box-shadow:0 6px 18px rgba(102,126,234,.4)}
.preview-modal-printbtn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:50px;background:rgba(34,197,94,.12);color:#16a34a;border:1px solid rgba(34,197,94,.25);font-size:.78rem;font-weight:700;cursor:pointer;text-decoration:none;transition:all .25s}
.preview-modal-printbtn:hover{background:rgba(34,197,94,.22);transform:translateY(-1px)}
.preview-modal-printbtn svg{width:13px;height:13px}
.preview-modal-printbtn.hidden{display:none}
.preview-modal-newtab svg{width:13px;height:13px}
.preview-modal-close{width:34px;height:34px;border-radius:50%;background:rgba(239,68,68,.08);border:none;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#ef4444;transition:all .25s;flex-shrink:0}
.preview-modal-close:hover{background:rgba(239,68,68,.15)}
.preview-modal-close svg{width:16px;height:16px}
.preview-modal-urlbar{display:flex;align-items:center;gap:8px;padding:8px 14px;background:#F4F3FF;border-bottom:1px solid rgba(0,0,0,.07);flex-shrink:0}
.preview-modal-urlbar-dots{display:flex;gap:5px;flex-shrink:0}
.preview-modal-urlbar-dots span{width:10px;height:10px;border-radius:50%;background:rgba(100,116,139,.25);display:inline-block}
.preview-modal-url{flex:1;background:#fff;border:1px solid rgba(0,0,0,.07);border-radius:50px;padding:5px 14px;font-size:.72rem;color:#4a5568;display:flex;align-items:center;gap:6px;overflow:hidden}
.preview-modal-url svg{width:11px;height:11px;color:#22c55e;flex-shrink:0}
.preview-modal-url span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.preview-modal-body{flex:1;position:relative;min-height:0}
.preview-modal-loading{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:#fff;z-index:2;transition:opacity .3s}
.preview-modal-loading.hidden{opacity:0;pointer-events:none}
.preview-modal-spinner{width:40px;height:40px;border:3px solid rgba(102,126,234,.15);border-top-color:#667eea;border-radius:50%;animation:spinPv 0.8s linear infinite}
@keyframes spinPv{to{transform:rotate(360deg)}}
.preview-modal-loading p{font-size:.84rem;color:#94a3b8;font-weight:600}
.preview-modal-iframe{width:100%;height:100%;border:none;display:block}
@media(max-width:768px){
  .preview-modal-overlay{padding:0;align-items:stretch;justify-content:stretch}
  .preview-modal-box{height:100%;max-height:100%;border-radius:0;width:100%;max-width:100%}
  .preview-modal-header{padding:max(10px,env(safe-area-inset-top,10px)) 12px 10px;flex-wrap:nowrap;gap:6px;min-height:54px;}
  .preview-modal-title{font-size:.8rem;flex:1;min-width:0;overflow:hidden;}
  .preview-modal-title span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;}
  .preview-modal-actions{gap:5px;flex-shrink:0;}
  .preview-modal-urlbar{display:none}
  .preview-modal-newtab span{display:none}
  .preview-modal-newtab{padding:7px 10px;font-size:.72rem;}
  .preview-modal-printbtn span{display:none}
  .preview-modal-printbtn{padding:7px 10px;}
  .preview-modal-close{width:32px;height:32px;flex-shrink:0;background:rgba(239,68,68,.12);border-radius:50%;display:flex!important;align-items:center;justify-content:center;color:#ef4444;}
}






</style>
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-stats.css?v=<?= (int) @filemtime(public_path('css/ph-stats.css')) ?>">
<script src="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/js/ph-stats-live.js?v=<?= (int) @filemtime(public_path('js/ph-stats-live.js')) ?>" defer></script>
</head>
<body>

<script>

function openLogoutModal(){var m=document.getElementById('logoutModal');if(m)m.classList.add('open');}
function closeLogoutModal(){var m=document.getElementById('logoutModal');if(m)m.classList.remove('open');}
</script>

<!-- TOAST -->
<div class="toast" id="toastMsg" role="status" aria-live="polite">
  <svg viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
  <span id="toastText"></span>
</div>

<!-- LOGOUT MODAL -->
<div class="modal-overlay" id="logoutModal">
  <div class="modal-box">
    <div class="modal-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
    </div>
    <div class="modal-title">Se déconnecter ?</div>
    <div class="modal-sub">Vous allez quitter votre espace. Toutes vos données sont sauvegardées automatiquement.</div>
    <div class="modal-actions">
      <button class="btn-sm outline" onclick="closeLogoutModal()">Annuler</button>
      <a href="#" onclick="document.getElementById('ph-logout-form').submit();return false" class="btn-sm danger">Se déconnecter</a>
    </div>
  </div>
</div>

<!-- DELETE CONFIRM MODAL -->
<div class="modal-overlay" id="deleteModal">
  <div class="modal-box">
    <div class="modal-icon">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/></svg>
    </div>
    <div class="modal-title" id="deleteModalTitle">Supprimer ?</div>
    <div class="modal-sub" id="deleteModalSub">Cette action est irr&eacute;versible.</div>
    <div class="modal-actions">
      <button class="btn-sm outline" onclick="closeModal('deleteModal')">Annuler</button>
      <button class="btn-sm danger" id="deleteConfirmBtn" onclick="confirmDelete()">Supprimer</button>
    </div>
  </div>
</div>

<!-- PREVIEW MODAL -->
<div class="preview-modal-overlay" id="previewModal">
  <div class="preview-modal-box">
    <div class="preview-modal-header">
      <div class="preview-modal-title">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        <span id="previewModalTitle">Aperçu</span>
      </div>
      <div class="preview-modal-actions">
        <a href="#" id="previewModalNewTab" target="_blank" rel="noopener" class="preview-modal-newtab">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
          Ouvrir dans un onglet
        </a>
        <button class="preview-modal-close" onclick="closePreviewModal()" aria-label="Fermer">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>
    </div>
    <div class="preview-modal-urlbar">
      <div class="preview-modal-urlbar-dots"><span></span><span></span><span></span></div>
      <div class="preview-modal-url">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
        <span id="previewModalUrl"></span>
      </div>
    </div>
    <div class="preview-modal-body">
      <div class="preview-modal-loading" id="previewModalLoading">
        <div class="preview-modal-spinner"></div>
        <p>Chargement de l'aperçu…</p>
      </div>
      <iframe class="preview-modal-iframe" id="previewModalIframe" src="" title="Aperçu" sandbox="allow-same-origin allow-scripts allow-forms allow-popups allow-popups-to-escape-sandbox allow-downloads"></iframe>
    </div>
  </div>
</div>


<!-- SIDEBAR -->
<?php include resource_path('views/user/partials/sidebar.php'); ?>

<!-- MAIN -->
<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <div>
        <div class="topbar-title">Statistiques</div>
        <div class="topbar-breadcrumb">Tableau de bord &rsaquo; Statistiques</div>
      </div>
    </div>
    <div class="topbar-right">
      <a href="<?= BASE_PATH ?>/utilisateur/notifications" class="topbar-btn" id="notifBtn" title="Notifications">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
        <?php $total_notif = ($nb_notifs_unread ?? 0) + ($nb_support_unread ?? 0); if ($total_notif > 0): ?><span class="notif-badge" id="notifBadge"><?= $total_notif > 99 ? '99+' : $total_notif ?></span><?php else: ?><span class="notif-badge" id="notifBadge" style="display:none">0</span><?php endif; ?>
      </a>
      <a href="<?= BASE_PATH ?>/utilisateur/portfolios" class="btn-new-pf">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        <span>Nouveau portfolio</span>
      </a>
    </div>
  </header>

  <div class="content">

    <!-- PAGE HEADER -->
    <div class="page-header">
      <div>
        <h1>Analytics <span>&amp; Statistiques</span></h1>
        <p>Suivez les performances de vos portfolios et CV en temps r&eacute;el</p>
      </div>
    </div>

    <!-- GLOBAL STATS -->
    <div class="global-stats">
      <div class="gstat-card">
        <div class="gstat-icon purple"><svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></div>
        <div><div class="gstat-val"><?= $global_portfolios ?></div><div class="gstat-label">Portfolios cr&eacute;&eacute;s</div></div>
      </div>
      <div class="gstat-card">
        <div class="gstat-icon blue"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div>
        <div><div class="gstat-val"><?= number_format($global_vues,0,',',' ') ?></div><div class="gstat-label">Vues totales</div></div>
      </div>
      <div class="gstat-card">
        <div class="gstat-icon orange"><svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg></div>
        <div><div class="gstat-val"><?= number_format($global_likes,0,',',' ') ?></div><div class="gstat-label">Likes totaux</div></div>
      </div>
      <div class="gstat-card">
        <div class="gstat-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg></div>
        <div><div class="gstat-val"><?= $global_pays ?></div><div class="gstat-label">Pays visiteurs</div></div>
      </div>
    </div>

    <?php if (empty($portfolios) && empty($cvList)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
      <div class="empty-title">Aucun contenu encore</div>
      <div class="empty-sub">Cr&eacute;ez votre premier portfolio pour commencer &agrave; suivre vos statistiques.</div>
      <a href="<?= BASE_PATH ?>/utilisateur/portfolios" class="btn-cta">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="15" height="15"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Cr&eacute;er un portfolio
      </a>
    </div>
    <?php else: ?>

    <!-- TABS -->
    <div class="tabs-bar">
      <button type="button" class="tab-btn <?= $active_tab==='portfolios'?'active':'' ?>" onclick="switchStatsTab('portfolios')" id="tabBtnPortfolios">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
        Portfolios
        <span class="tab-count"><?= $global_portfolios ?></span>
      </button>
      <button type="button" class="tab-btn <?= $active_tab==='cv'?'active':'' ?>" onclick="switchStatsTab('cv')" id="tabBtnCv">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        Mes CV
        <span class="tab-count"><?= $global_cvs ?></span>
      </button>
    </div>

    <!-- ==================== TAB PORTFOLIOS ==================== -->
    <?php if ($active_tab === 'portfolios'): ?>

    <!-- SORT BAR -->
    <div class="section-hdr">
      <div class="section-title">
        <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
        Mes portfolios
      </div>
      <div class="sort-bar">
        <span class="sort-bar-label">Trier par :</span>
        <button type="button" onclick="applySortFilter('vues')" class="sort-btn <?= $sort==='vues'?'active':'' ?>" id="sortVues">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Vues
        </button>
        <button type="button" onclick="applySortFilter('likes')" class="sort-btn <?= $sort==='likes'?'active':'' ?>" id="sortLikes">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg> Likes
        </button>
        <button type="button" onclick="applySortFilter('date')" class="sort-btn <?= $sort==='date'?'active':'' ?>" id="sortDate">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg> Date
        </button>
      </div>
    </div>

    <?php if (empty($portfolios)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg></div>
      <div class="empty-title">Aucun portfolio</div>
      <div class="empty-sub">Cr&eacute;ez votre premier portfolio.</div>
      <a href="<?= BASE_PATH ?>/utilisateur/portfolios" class="btn-cta">Cr&eacute;er un portfolio</a>
    </div>
    <?php else: ?>

    <div class="stats-layout">
      <!-- LEFT: PORTFOLIO LIST -->
      <div class="pf-list">
        <?php foreach ($portfolios as $pf):
          $isSel = (int)$pf['id'] === $selected_pf_id;
          // Initials for fallback
          $pfInitials = strtoupper(substr($pf['prenom']??'P',0,1).substr($pf['nom']??'',0,1));
          // Photo path check — same logic as dashboard
          $photoSrc = '';
          if (!empty($pf['photo_path'])) {
              $absPath = ph_public_file(ltrim($pf['photo_path'], '/'));
              if (file_exists($absPath)) {
                  $photoSrc = BASE_PATH . '/' . ltrim($pf['photo_path'], '/');
              }
          }
        ?>
        <a href="javascript:void(0)" onclick="selectPortfolio(<?= $pf['id'] ?>)" class="pf-list-card <?= $isSel?'selected':'' ?>" data-pfid="<?= $pf['id'] ?>">
          <div class="pf-thumb">
            <?php if ($photoSrc): ?><img src="<?= htmlspecialchars($photoSrc) ?>" alt=""><?php else: ?><?= htmlspecialchars($pfInitials) ?><?php endif; ?>
          </div>
          <div class="pf-list-info">
            <div class="pf-list-name"><?= htmlspecialchars($pf['nom'].' '.$pf['prenom']) ?></div>
            <div class="pf-list-tpl"><?= htmlspecialchars($pf['template_nom']??'Template') ?></div>
            <div class="pf-list-stats">
              <span class="pf-stat v">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <?= number_format((int)$pf['nb_visites'],0,',',' ') ?>
              </span>
              <span class="pf-stat l">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg>
                <?= (int)$pf['nb_likes'] ?>
              </span>
            </div>
            <div class="pf-list-badge-row">
              <?php if ($pf['est_publie']): ?><span class="badge-pub">Publi&eacute;</span><?php else: ?><span class="badge-brouillon">Brouillon</span><?php endif; ?>
            </div>
          </div>
          <div class="list-icon-row">
            <a href="<?= BASE_PATH ?>/utilisateur/portfolios/<?= (int)$pf['id'] ?>/edit" onclick="event.stopPropagation()" class="icon-btn edit" title="Modifier">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </a>
            <a href="#" onclick="event.stopPropagation();openPreviewModal('<?= BASE_PATH ?>/portfolio<?= $pf['est_publie'] ? '' : '-preview' ?>/<?= rawurlencode($pf['slug']) ?>', 'Portfolio — <?= htmlspecialchars(addslashes($pf['nom'].' '.$pf['prenom']), ENT_QUOTES) ?>', '<?= BASE_PATH ?>/portfolio<?= $pf['est_publie'] ? '' : '-preview' ?>/<?= rawurlencode($pf['slug']) ?>'); return false;" class="icon-btn view" title="Voir">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </a>
            <?php if ($can_delete): ?>
            <button class="icon-btn delete" title="Supprimer" onclick="askDeletePortfolio(event, <?= (int)$pf['id'] ?>, '<?= htmlspecialchars(addslashes($pf['nom'].' '.$pf['prenom']), ENT_QUOTES) ?>')">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
            </button>
            <?php endif; ?>
          </div>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- RIGHT: DETAIL PANEL -->
      <?php if ($selected_portfolio):
        $selPhotoSrc = '';
        if (!empty($selected_portfolio['photo_path'])) {
            $absPath = ph_public_file(ltrim($selected_portfolio['photo_path'], '/'));
            if (file_exists($absPath)) {
                $selPhotoSrc = BASE_PATH . '/' . ltrim($selected_portfolio['photo_path'], '/');
            }
        }
        $selInitials = strtoupper(substr($selected_portfolio['prenom']??'P',0,1).substr($selected_portfolio['nom']??'',0,1));
      ?>
      <div class="detail-panel">

        <!-- DETAIL HEADER -->
        <div class="detail-header">
          <div class="detail-header-left">
            <div class="detail-avatar">
              <?php if ($selPhotoSrc): ?><img src="<?= htmlspecialchars($selPhotoSrc) ?>" alt=""><?php else: ?><?= htmlspecialchars($selInitials) ?><?php endif; ?>
            </div>
            <div>
              <div class="detail-name"><?= htmlspecialchars($selected_portfolio['nom'].' '.$selected_portfolio['prenom']) ?></div>
              <div class="detail-meta">
                <span class="dmeta">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                  <?= htmlspecialchars($selected_portfolio['template_nom']??'-') ?>
                </span>
                <span class="dmeta">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                  Cr&eacute;&eacute; le <?= date('d/m/Y', strtotime($selected_portfolio['created_at'])) ?>
                </span>
                <?php if (!empty($selected_portfolio['slug'])): ?>
                <a href="#" onclick="openPreviewModal('<?= BASE_PATH ?>/portfolio/<?= rawurlencode($selected_portfolio['slug']) ?>', 'Portfolio — <?= htmlspecialchars(addslashes(trim($selected_portfolio['nom'].' '.$selected_portfolio['prenom'])), ENT_QUOTES) ?>', '<?= BASE_PATH ?>/portfolio/<?= rawurlencode($selected_portfolio['slug']) ?>'); return false;" class="dmeta link">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                  Voir le portfolio
                </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="detail-header-right">
            <div class="stat-pill">
              <div class="stat-pill-icon blue"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div>
              <div><div class="stat-pill-val"><?= number_format($total_vues_sel,0,',',' ') ?></div><div class="stat-pill-lbl">Vues totales</div></div>
            </div>
            <div class="stat-pill">
              <div class="stat-pill-icon pink"><svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg></div>
              <div><div class="stat-pill-val"><?= number_format($total_likes_sel,0,',',' ') ?></div><div class="stat-pill-lbl">Likes</div></div>
            </div>
            <div class="stat-pill">
              <div class="stat-pill-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg></div>
              <div><div class="stat-pill-val"><?= $total_pays_sel ?></div><div class="stat-pill-lbl">Pays</div></div>
            </div>
          </div>
        </div>

        <!-- DATE FILTER -->
        <div class="date-filter-bar">
          <span class="date-filter-label">P&eacute;riode :</span>
          <div class="preset-btns" id="presetBtns">
            <?php
            $presets=['7'=>'7 jours','30'=>'30 jours','90'=>'3 mois','180'=>'6 mois','365'=>'1 an'];
            foreach ($presets as $days => $label):
              $pF=date('Y-m-d',strtotime("-$days days")); $pT=date('Y-m-d');
              $isA=($date_from===$pF&&$date_to===$pT);
            ?>
            <button type="button" class="preset-btn <?= $isA?'active':'' ?>" onclick="applyPreset('<?= $pF ?>','<?= $pT ?>')"><?= $label ?></button>
            <?php endforeach; ?>
          </div>
          <span class="date-sep">ou personnalis&eacute;</span>
          <div class="date-inputs">
            <input type="date" id="dateFrom" value="<?= htmlspecialchars($date_from) ?>" class="date-input">
            <span style="color:var(--text-3)">&#8594;</span>
            <input type="date" id="dateTo" value="<?= htmlspecialchars($date_to) ?>" class="date-input">
            <button type="button" class="btn-apply" onclick="applyDateFilter()">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
              Appliquer
            </button>
          </div>
        </div>

        <!-- CHART -->
        <div id="chartStatsArea">
        <div class="chart-card">
          <div class="chart-card-header">
            <div>
              <div class="chart-title">&#128200; &Eacute;volution des vues</div>
              <div class="chart-subtitle">Du <?= date('d/m/Y',strtotime($date_from)) ?> au <?= date('d/m/Y',strtotime($date_to)) ?></div>
            </div>
            <div class="chart-summary">
              <div>
                <div class="csumm-val"><?= number_format($vues_periode,0,',',' ') ?></div>
                <div class="csumm-lbl">Vues p&eacute;riode</div>
              </div>
              <?php
              $maxDay=0; $maxDayLbl='-';
              if (!empty($chart_data)){$mx=array_search(max($chart_data),$chart_data);$maxDay=$chart_data[$mx];$maxDayLbl=$chart_labels[$mx]??'-';}
              ?>
              <div>
                <div class="csumm-val"><?= $maxDay ?></div>
                <div class="csumm-lbl">Pic (<?= $maxDayLbl ?>)</div>
              </div>
            </div>
          </div>
          <?php if ($vues_periode > 0): ?>
          <div class="chart-wrap"><canvas id="viewsChart"></canvas></div>
          <?php else: ?>
          <div class="no-data">
            <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Aucune visite sur cette p&eacute;riode
          </div>
          <?php endif; ?>
        </div>

        <!-- DETAIL GRID (6 cards) -->
        <div class="detail-grid">

          <!-- TOP PAYS -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg> Top Pays</div>
            <?php if (!empty($top_pays)):
              $mx=max(array_column($top_pays,'nb'));
              $bC=['','gr','bl','or','tl','','gr','bl'];
              foreach ($top_pays as $i=>$p):$pct=$mx>0?round($p['nb']/$mx*100):0; ?>
            <div class="bar-row">
              <span class="bar-label" style="min-width:115px;max-width:115px;">
                <?php if(!empty($p['pays_code'])): ?><img src="https://flagcdn.com/16x12/<?= strtolower($p['pays_code']) ?>.png" alt="" style="flex-shrink:0" onerror="this.style.display='none'"><?php endif; ?>
                <span><?= htmlspecialchars($p['pays_nom']??'Inconnu') ?></span>
              </span>
              <div class="bar-wrap"><div class="bar-fill <?= $bC[$i]??'' ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $p['nb'] ?></span>
            </div>
            <?php endforeach; else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- APPAREILS -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg> Appareils</div>
            <?php if (!empty($top_devices)):
              $devI=['desktop'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>','mobile'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>','tablet'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>','bot'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>'];
              $dC=['bl','or','tl','gr'];
              $mx=max(array_column($top_devices,'nb'));
              foreach ($top_devices as $i=>$d):$pct=$mx>0?round($d['nb']/$mx*100):0;$k=strtolower($d['device_type']??'desktop');$ic=$devI[$k]??$devI['desktop']; ?>
            <div class="bar-row">
              <span class="bar-label" style="gap:7px;min-width:105px;max-width:105px;">
                <span class="dev-icon"><?= $ic ?></span>
                <span><?= htmlspecialchars(ucfirst($d['device_type']??'Inconnu')) ?></span>
              </span>
              <div class="bar-wrap"><div class="bar-fill <?= $dC[$i%4] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $d['nb'] ?></span>
            </div>
            <?php endforeach; ?>
            <div style="margin-top:14px;display:flex;justify-content:center"><canvas id="deviceDonut" width="160" height="80"></canvas></div>
            <?php else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- SOURCES TRAFIC -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg> Sources de trafic</div>
            <?php if (!empty($top_sources)):
              $sC=['','bl','gr','or','tl',''];
              $sL=['direct'=>'Direct','google'=>'Google','facebook'=>'Facebook','linkedin'=>'LinkedIn','twitter'=>'Twitter/X','whatsapp'=>'WhatsApp','tiktok'=>'TikTok','referral'=>'R&eacute;f&eacute;rence'];
              $srcIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>';
              $mx=max(array_column($top_sources,'nb'));
              foreach ($top_sources as $i=>$s):$pct=$mx>0?round($s['nb']/$mx*100):0;$sl=$sL[$s['source']]??ucfirst($s['source']); ?>
            <div class="bar-row">
              <span class="bar-label" style="gap:7px;min-width:110px;max-width:110px;"><span class="dev-icon"><?= $srcIcon ?></span><span><?= $sl ?></span></span>
              <div class="bar-wrap"><div class="bar-fill <?= $sC[$i%6] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $s['nb'] ?></span>
            </div>
            <?php endforeach; else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- NAVIGATEURS -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg> Navigateurs</div>
            <?php if (!empty($top_browsers)):
              $bCl=['','bl','gr','or','tl'];
              $navIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg>';
              $mx=max(array_column($top_browsers,'nb'));
              foreach ($top_browsers as $i=>$b):$pct=$mx>0?round($b['nb']/$mx*100):0; ?>
            <div class="bar-row">
              <span class="bar-label" style="gap:7px;min-width:100px;max-width:100px;"><span class="dev-icon"><?= $navIcon ?></span><span><?= htmlspecialchars($b['nav']) ?></span></span>
              <div class="bar-wrap"><div class="bar-fill <?= $bCl[$i%5] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $b['nb'] ?></span>
            </div>
            <?php endforeach; else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- SYSTEMES OS -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg> Syst&egrave;mes OS</div>
            <?php if (!empty($top_os)):
              $osCl=['','bl','gr','or','tl'];
              $osIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>';
              $mx=max(array_column($top_os,'nb'));
              foreach ($top_os as $i=>$o):$pct=$mx>0?round($o['nb']/$mx*100):0; ?>
            <div class="bar-row">
              <span class="bar-label" style="gap:7px;min-width:100px;max-width:100px;"><span class="dev-icon"><?= $osIcon ?></span><span><?= htmlspecialchars($o['os_name']) ?></span></span>
              <div class="bar-wrap"><div class="bar-fill <?= $osCl[$i%5] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $o['nb'] ?></span>
            </div>
            <?php endforeach; else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- CLASSEMENT VUES -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 20 22 16 18 12"/><line x1="2" y1="16" x2="22" y2="16"/><polyline points="6 4 2 8 6 12"/><line x1="22" y1="8" x2="2" y2="8"/></svg> Classement — Vues</div>
            <?php
            $pfV=$portfolios; usort($pfV,fn($a,$b)=>(int)$b['nb_visites']<=>(int)$a['nb_visites']);
            $mxV=max(1,(int)($pfV[0]['nb_visites']??1));
            $rC=['','gr','bl','or','tl'];
            foreach (array_slice($pfV,0,5) as $rk=>$pf):
              $pct=round((int)$pf['nb_visites']/$mxV*100);
              $isCur=((int)$pf['id']===$selected_pf_id);
            ?>
            <div class="bar-row" style="<?= $isCur?'background:var(--grad-soft);border-radius:8px;padding:2px 6px;margin-left:-6px;margin-right:-6px;':'' ?>">
              <span style="font-size:.68rem;font-weight:800;color:var(--text-3);min-width:18px;flex-shrink:0;">#<?= $rk+1 ?></span>
              <span class="bar-label" style="min-width:72px;max-width:72px;"><span><?= htmlspecialchars($pf['nom'].' '.$pf['prenom']) ?></span></span>
              <div class="bar-wrap"><div class="bar-fill <?= $rC[$rk%5] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= number_format((int)$pf['nb_visites'],0,',',' ') ?></span>
            </div>
            <?php endforeach; ?>
          </div>

        </div><!-- /detail-grid -->

        <!-- CLASSEMENT LIKES -->
        <div class="dcard" style="margin-top:0">
          <div class="dcard-title" style="margin-bottom:14px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 000-7.78z"/></svg> Classement — Plus de likes</div>
          <?php
          $pfL=$portfolios; usort($pfL,fn($a,$b)=>(int)$b['nb_likes']<=>(int)$a['nb_likes']);
          $rnkColors=['#f59e0b','#94a3b8','#cd7c3e','#94a3b8','#94a3b8','#94a3b8'];
          ?>
          <div class="rank-likes-grid">
            <?php foreach (array_slice($pfL,0,6) as $rk=>$pf):
              $isCur=((int)$pf['id']===$selected_pf_id);
            ?>
            <a href="javascript:void(0)" onclick="selectPortfolio(<?= $pf['id'] ?>)" class="rank-card <?= $isCur?'current':'' ?>" data-pfid="<?= $pf['id'] ?>">
              <span class="rank-num" style="color:<?= $rnkColors[$rk]??'var(--text-3)' ?>">#<?= $rk+1 ?></span>
              <div class="rank-info">
                <div class="rank-name"><?= htmlspecialchars($pf['nom'].' '.$pf['prenom']) ?></div>
                <div class="rank-tpl"><?= htmlspecialchars($pf['template_nom']??'-') ?></div>
              </div>
              <div class="rank-score">
                <div class="rank-score-val"><?= (int)$pf['nb_likes'] ?></div>
                <div class="rank-score-lbl">likes</div>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- VISITES RECENTES -->
        <div class="visits-card">
          <div class="section-hdr">
            <div class="section-title"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Visites r&eacute;centes</div>
            <span style="font-size:.74rem;color:var(--text-3);font-weight:600;">15 derni&egrave;res</span>
          </div>
          <?php if (!empty($recent_visits)): ?>
          <div class="vtable-wrap">
            <table class="vtable">
              <thead>
                <tr>
                  <th>Localisation</th>
                  <th>Appareil</th>
                  <th>Navigateur / OS</th>
                  <th>Source</th>
                  <th>Mod&egrave;le</th>
                  <th>Heure</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recent_visits as $v):
                  $src=$v['traffic_source']??'direct';
                  $srcN=['direct'=>'Direct','google'=>'Google','facebook'=>'Facebook','linkedin'=>'LinkedIn','twitter'=>'Twitter/X','whatsapp'=>'WhatsApp','tiktok'=>'TikTok','referral'=>'R&eacute;f&eacute;rence'];
                  $snm=$srcN[$src]??ucfirst($src);
                  $dv=strtolower($v['device_type']??'desktop');
                  $diSvg=['desktop'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>','mobile'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>','tablet'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>','bot'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>'];
                  $de=$diSvg[$dv]??$diSvg['desktop'];
                  $vt=$v['visited_at']??$v['visite_date']??null;
                ?>
                <tr>
                  <td>
                    <span class="v-flag">
                      <?php if(!empty($v['pays_code'])): ?><img src="https://flagcdn.com/16x12/<?= strtolower($v['pays_code']) ?>.png" alt="" onerror="this.style.display='none'" style="flex-shrink:0"><?php endif; ?>
                      <span><?= htmlspecialchars($v['pays_nom']??'Inconnu') ?><?php if(!empty($v['ville'])): ?><small style="color:var(--text-3);font-size:.7rem">, <?= htmlspecialchars($v['ville']) ?></small><?php endif; ?></span>
                    </span>
                  </td>
                  <td><span class="v-dev"><?= $de ?>&nbsp;<?= htmlspecialchars(ucfirst($v['device_type']??'-')) ?></span></td>
                  <td><span style="font-size:.77rem;color:var(--text-2)"><?= htmlspecialchars(($v['navigateur']??'?').($v['browser_version']?' '.$v['browser_version']:'')) ?><?php if(!empty($v['os'])): ?><small style="color:var(--text-3)"> / <?= htmlspecialchars($v['os']) ?></small><?php endif; ?></span></td>
                  <td><span class="src-badge src-<?= $src ?>"><?= $snm ?></span></td>
                  <td style="font-size:.74rem;color:var(--text-2)"><?= htmlspecialchars($v['phone_model']??'-') ?></td>
                  <td class="v-time"><?= $vt ? taS($vt) : '-' ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="no-data">
            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            Aucune visite enregistr&eacute;e pour ce portfolio
          </div>
          <?php endif; ?>
        </div>

      </div><!-- /detail-panel -->
      <?php else: ?>
      <div class="empty-state">
        <div class="empty-icon"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
        <div class="empty-title">S&eacute;lectionnez un portfolio</div>
        <div class="empty-sub">Cliquez sur un portfolio dans la liste pour voir ses statistiques d&eacute;taill&eacute;es.</div>
      </div>
      <?php endif; ?>

    </div><!-- /stats-layout -->

    <script>
    <?php if (!empty($chart_data) && $vues_periode > 0): ?>
    (function(){
      var labels=<?= json_encode($chart_labels) ?>;
      var data=<?= json_encode($chart_data) ?>;
      var displayLabels=labels.map(function(l,i){
        if(labels.length>60)return i%7===0?l:'';
        if(labels.length>30)return i%3===0?l:'';
        return l;
      });
      var ctx=document.getElementById('viewsChart');
      if(!ctx)return;
      var g=ctx.getContext('2d').createLinearGradient(0,0,0,210);
      g.addColorStop(0,'rgba(102,126,234,0.26)');
      g.addColorStop(1,'rgba(118,75,162,0.02)');
      new Chart(ctx,{
        type:'line',
        data:{labels:displayLabels,datasets:[{label:'Vues',data:data,borderColor:'#667eea',backgroundColor:g,borderWidth:2.5,fill:true,tension:0.38,pointRadius:labels.length>60?0:labels.length>30?2:4,pointHoverRadius:6,pointBackgroundColor:'#667eea',pointBorderColor:'#fff',pointBorderWidth:2}]},
        options:{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},
          plugins:{legend:{display:false},tooltip:{backgroundColor:'rgba(18,17,42,.9)',titleColor:'#fff',bodyColor:'rgba(255,255,255,.7)',borderColor:'rgba(102,126,234,.3)',borderWidth:1,padding:12,cornerRadius:10,callbacks:{title:function(it){return labels[it[0].dataIndex]||''},label:function(it){return ' '+it.raw+' vue'+(it.raw>1?'s':'')}}}},
          scales:{x:{grid:{display:false},border:{display:false},ticks:{color:'#94a3b8',font:{size:11,family:"'Nunito',sans-serif",weight:'600'},maxRotation:0}},y:{grid:{color:'rgba(102,126,234,.08)',lineWidth:1},border:{display:false},ticks:{color:'#94a3b8',font:{size:11,family:"'Nunito',sans-serif",weight:'600'},stepSize:1,callback:function(v){return Number.isInteger(v)?v:''}},beginAtZero:true}}}
      });
    })();
    <?php endif; ?>

    <?php if (!empty($top_devices)): ?>
    (function(){
      var ctx=document.getElementById('deviceDonut');
      if(!ctx)return;
      var labels=<?= json_encode(array_map(fn($d)=>ucfirst($d['device_type']??'Inconnu'),$top_devices)) ?>;
      var values=<?= json_encode(array_column($top_devices,'nb')) ?>;
      var colors=['#667eea','#4facfe','#38ef7d','#f093fb'];
      new Chart(ctx.getContext('2d'),{
        type:'doughnut',
        data:{labels:labels,datasets:[{data:values,backgroundColor:colors,borderWidth:0,hoverOffset:4}]},
        options:{responsive:false,plugins:{legend:{position:'right',labels:{color:'#4a5568',font:{size:11,family:"'Nunito',sans-serif",weight:'600'},padding:8,boxWidth:10,boxHeight:10,usePointStyle:true,pointStyle:'circle'}},tooltip:{backgroundColor:'rgba(18,17,42,.9)',titleColor:'#fff',bodyColor:'rgba(255,255,255,.7)',cornerRadius:8,padding:10,callbacks:{label:function(it){var t=it.dataset.data.reduce(function(a,b){return a+b},0);var p=t>0?Math.round(it.raw/t*100):0;return ' '+it.raw+' ('+p+'%)'}}}},cutout:'65%'}
      });
    })();
    <?php endif; ?>
    </script>

    </div><!-- /chartStatsArea -->
    <?php endif; // end if !empty($portfolios) ?>

    <!-- ==================== TAB CV ==================== -->
    <?php elseif ($active_tab === 'cv'): ?>

    <div class="section-hdr">
      <div class="section-title">
        <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        Mes CV
      </div>
      <a href="<?= BASE_PATH ?>/utilisateur/cv?nouveau=1" style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:50px;background:var(--grad);color:#fff;font-size:.8rem;font-weight:700;box-shadow:0 4px 14px rgba(102,126,234,.3);">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="13" height="13"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Cr&eacute;er un CV
      </a>
    </div>

    <?php if (empty($cvList)): ?>
    <div class="empty-state">
      <div class="empty-icon"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>
      <div class="empty-title">Aucun CV cr&eacute;&eacute;</div>
      <div class="empty-sub">Cr&eacute;ez votre premier CV professionnel et d&eacute;marquez-vous.</div>
      <a href="<?= BASE_PATH ?>/utilisateur/cv?nouveau=1" class="btn-cta">Cr&eacute;er mon premier CV</a>
    </div>
    <?php else: ?>

    <div class="stats-layout">
      <!-- LEFT: CV LIST (cliquable — même logique que la liste des portfolios) -->
      <div class="pf-list">
        <?php foreach ($cvList as $cv):
          $isSelCv    = (int)$cv['id'] === $selected_cv_id;
          $isPublie   = !empty($cv['est_publie']);
          $cvFullname = trim(($cv['nom'] ?? '') . ' ' . ($cv['prenom'] ?? ''));
          $cvInitials = strtoupper(substr($cv['prenom'] ?? 'C', 0, 1) . substr($cv['nom'] ?? 'V', 0, 1));
          $cvPhotoSrc = '';
          if (!empty($cv['photo_path'])) {
              $absPathCv = ph_public_file(ltrim($cv['photo_path'], '/'));
              if (file_exists($absPathCv)) {
                  $cvPhotoSrc = BASE_PATH . '/' . ltrim($cv['photo_path'], '/');
              }
          }
        ?>
        <a href="javascript:void(0)" onclick="selectCv(<?= (int)$cv['id'] ?>)" class="pf-list-card <?= $isSelCv?'selected':'' ?>" data-cvid="<?= (int)$cv['id'] ?>">
          <div class="cv-thumb"><?php if ($cvPhotoSrc): ?><img src="<?= htmlspecialchars($cvPhotoSrc) ?>" alt=""><?php else: ?><?= htmlspecialchars($cvInitials) ?><?php endif; ?></div>
          <div class="pf-list-info">
            <div class="pf-list-name"><?= htmlspecialchars($cvFullname ?: 'CV sans nom') ?></div>
            <div class="pf-list-tpl"><?= htmlspecialchars($cv['titre_poste'] ?? 'CV') ?></div>
            <div class="pf-list-stats">
              <span class="pf-stat v">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                <?= number_format((int)$cv['nb_visites'],0,',',' ') ?>
              </span>
            </div>
            <div class="pf-list-badge-row">
              <?php if ($isPublie): ?><span class="badge-pub">Publi&eacute;</span><?php else: ?><span class="badge-brouillon">Brouillon</span><?php endif; ?>
            </div>
          </div>
          <div class="list-icon-row">
            <a href="<?= BASE_PATH ?>/utilisateur/cv/<?= (int)$cv['id'] ?>/edit" onclick="event.stopPropagation()" class="icon-btn edit" title="Modifier">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </a>
            <?php if ($isPublie && !empty($cv['slug'])): ?>
            <a href="#" onclick="event.stopPropagation();openPreviewModal('<?= BASE_PATH ?>/cv/<?= rawurlencode($cv['slug']) ?>', 'CV — <?= htmlspecialchars(addslashes($cvFullname ?: 'Aper&ccedil;u'), ENT_QUOTES) ?>', '<?= BASE_PATH ?>/cv/<?= rawurlencode($cv['slug']) ?>'); return false;" class="icon-btn view" title="Voir">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </a>
            <?php else: ?>
            <a href="#" onclick="event.stopPropagation();openPreviewModal('<?= BASE_PATH ?>/utilisateur/cv/<?= (int)$cv['id'] ?>/preview', 'CV — <?= htmlspecialchars(addslashes($cvFullname ?: 'Aper&ccedil;u'), ENT_QUOTES) ?>', '<?= BASE_PATH ?>/utilisateur/cv/<?= (int)$cv['id'] ?>/preview'); return false;" class="icon-btn view" title="Voir">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <button class="icon-btn delete" title="Supprimer" onclick="askDeleteCv(event, <?= (int)$cv['id'] ?>, '<?= htmlspecialchars(addslashes($cvFullname ?: 'CV'), ENT_QUOTES) ?>')">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
            </button>
            <?php endif; ?>
          </div>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- RIGHT: CV DETAIL PANEL — miroir exact du panneau portfolio -->
      <?php if ($selected_cv):
        $selCvPhotoSrc = '';
        if (!empty($selected_cv['photo_path'])) {
            $absPathSelCv = ph_public_file(ltrim($selected_cv['photo_path'], '/'));
            if (file_exists($absPathSelCv)) {
                $selCvPhotoSrc = BASE_PATH . '/' . ltrim($selected_cv['photo_path'], '/');
            }
        }
        $selCvInitials = strtoupper(substr($selected_cv['prenom']??'C',0,1).substr($selected_cv['nom']??'V',0,1));
        $selCvFullname = trim(($selected_cv['nom'] ?? '') . ' ' . ($selected_cv['prenom'] ?? ''));
        $selCvIsPublie = !empty($selected_cv['est_publie']);
      ?>
      <div class="detail-panel">

        <!-- DETAIL HEADER -->
        <div class="detail-header">
          <div class="detail-header-left">
            <div class="detail-avatar">
              <?php if ($selCvPhotoSrc): ?><img src="<?= htmlspecialchars($selCvPhotoSrc) ?>" alt=""><?php else: ?><?= htmlspecialchars($selCvInitials) ?><?php endif; ?>
            </div>
            <div>
              <div class="detail-name"><?= htmlspecialchars($selCvFullname ?: 'CV sans nom') ?></div>
              <div class="detail-meta">
                <span class="dmeta">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                  <?= htmlspecialchars($selected_cv['titre_poste'] ?? '-') ?>
                </span>
                <span class="dmeta">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                  Cr&eacute;&eacute; le <?= date('d/m/Y', strtotime($selected_cv['created_at'])) ?>
                </span>
                <?php if ($selCvIsPublie && !empty($selected_cv['slug'])): ?>
                <a href="#" onclick="openPreviewModal('<?= BASE_PATH ?>/cv/<?= rawurlencode($selected_cv['slug']) ?>', 'CV — <?= htmlspecialchars(addslashes($selCvFullname), ENT_QUOTES) ?>', '<?= BASE_PATH ?>/cv/<?= rawurlencode($selected_cv['slug']) ?>'); return false;" class="dmeta link">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                  Voir le CV
                </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <div class="detail-header-right">
            <div class="stat-pill">
              <div class="stat-pill-icon blue"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div>
              <div><div class="stat-pill-val"><?= number_format($total_vues_sel_cv,0,',',' ') ?></div><div class="stat-pill-lbl">Vues totales</div></div>
            </div>
            <div class="stat-pill">
              <div class="stat-pill-icon green"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg></div>
              <div><div class="stat-pill-val"><?= $total_pays_sel_cv ?></div><div class="stat-pill-lbl">Pays</div></div>
            </div>
          </div>
        </div>

        <!-- DATE FILTER -->
        <div class="date-filter-bar">
          <span class="date-filter-label">P&eacute;riode :</span>
          <div class="preset-btns">
            <?php
            $presetsCv=['7'=>'7 jours','30'=>'30 jours','90'=>'3 mois','180'=>'6 mois','365'=>'1 an'];
            foreach ($presetsCv as $days => $label):
              $pF=date('Y-m-d',strtotime("-$days days")); $pT=date('Y-m-d');
              $isA=($date_from===$pF&&$date_to===$pT);
            ?>
            <button type="button" class="preset-btn <?= $isA?'active':'' ?>" onclick="applyPreset('<?= $pF ?>','<?= $pT ?>')"><?= $label ?></button>
            <?php endforeach; ?>
          </div>
          <span class="date-sep">ou personnalis&eacute;</span>
          <div class="date-inputs">
            <input type="date" id="dateFrom" value="<?= htmlspecialchars($date_from) ?>" class="date-input">
            <span style="color:var(--text-3)">&#8594;</span>
            <input type="date" id="dateTo" value="<?= htmlspecialchars($date_to) ?>" class="date-input">
            <button type="button" class="btn-apply" onclick="applyDateFilter()">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
              Appliquer
            </button>
          </div>
        </div>

        <!-- CHART -->
        <div class="chart-card">
          <div class="chart-card-header">
            <div>
              <div class="chart-title">&#128200; &Eacute;volution des vues</div>
              <div class="chart-subtitle">Du <?= date('d/m/Y',strtotime($date_from)) ?> au <?= date('d/m/Y',strtotime($date_to)) ?></div>
            </div>
            <div class="chart-summary">
              <div>
                <div class="csumm-val"><?= number_format($vues_periode_cv,0,',',' ') ?></div>
                <div class="csumm-lbl">Vues p&eacute;riode</div>
              </div>
              <?php
              $maxDayCv=0; $maxDayLblCv='-';
              if (!empty($chart_data_cv)){$mxCv=array_search(max($chart_data_cv),$chart_data_cv);$maxDayCv=$chart_data_cv[$mxCv];$maxDayLblCv=$chart_labels_cv[$mxCv]??'-';}
              ?>
              <div>
                <div class="csumm-val"><?= $maxDayCv ?></div>
                <div class="csumm-lbl">Pic (<?= $maxDayLblCv ?>)</div>
              </div>
            </div>
          </div>
          <?php if ($vues_periode_cv > 0): ?>
          <div class="chart-wrap"><canvas id="viewsChartCv"></canvas></div>
          <?php else: ?>
          <div class="no-data">
            <svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Aucune visite sur cette p&eacute;riode
          </div>
          <?php endif; ?>
        </div>

        <!-- DETAIL GRID -->
        <div class="detail-grid">

          <!-- TOP PAYS -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg> Top Pays</div>
            <?php if (!empty($top_pays_cv)):
              $mxPC=max(array_column($top_pays_cv,'nb'));
              $bCPC=['','gr','bl','or','tl','','gr','bl'];
              foreach ($top_pays_cv as $i=>$p):$pct=$mxPC>0?round($p['nb']/$mxPC*100):0; ?>
            <div class="bar-row">
              <span class="bar-label" style="min-width:115px;max-width:115px;">
                <?php if(!empty($p['pays_code'])): ?><img src="https://flagcdn.com/16x12/<?= strtolower($p['pays_code']) ?>.png" alt="" style="flex-shrink:0" onerror="this.style.display='none'"><?php endif; ?>
                <span><?= htmlspecialchars($p['pays_nom']??'Inconnu') ?></span>
              </span>
              <div class="bar-wrap"><div class="bar-fill <?= $bCPC[$i]??'' ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $p['nb'] ?></span>
            </div>
            <?php endforeach; else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- APPAREILS -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg> Appareils</div>
            <?php if (!empty($top_devices_cv)):
              $devICv=['desktop'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>','mobile'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>','tablet'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>','bot'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>'];
              $dCCv=['bl','or','tl','gr'];
              $mxDCv=max(array_column($top_devices_cv,'nb'));
              foreach ($top_devices_cv as $i=>$d):$pct=$mxDCv>0?round($d['nb']/$mxDCv*100):0;$k=strtolower($d['device_type']??'desktop');$ic=$devICv[$k]??$devICv['desktop']; ?>
            <div class="bar-row">
              <span class="bar-label" style="gap:7px;min-width:105px;max-width:105px;">
                <span class="dev-icon"><?= $ic ?></span>
                <span><?= htmlspecialchars(ucfirst($d['device_type']??'Inconnu')) ?></span>
              </span>
              <div class="bar-wrap"><div class="bar-fill <?= $dCCv[$i%4] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $d['nb'] ?></span>
            </div>
            <?php endforeach; ?>
            <div style="margin-top:14px;display:flex;justify-content:center"><canvas id="deviceDonutCv" width="160" height="80"></canvas></div>
            <?php else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- SOURCES TRAFIC -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg> Sources de trafic</div>
            <?php if (!empty($top_sources_cv)):
              $sCCv=['','bl','gr','or','tl',''];
              $sLCv=['direct'=>'Direct','search'=>'Recherche','social'=>'R&eacute;seaux sociaux','referral'=>'R&eacute;f&eacute;rence'];
              $srcIconCv = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><path d="M10 13a5 5 0 007.54.54l3-3a5 5 0 00-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 00-7.54-.54l-3 3a5 5 0 007.07 7.07l1.71-1.71"/></svg>';
              $mxSCv=max(array_column($top_sources_cv,'nb'));
              foreach ($top_sources_cv as $i=>$s):$pct=$mxSCv>0?round($s['nb']/$mxSCv*100):0;$sl=$sLCv[$s['source']]??ucfirst($s['source']); ?>
            <div class="bar-row">
              <span class="bar-label" style="gap:7px;min-width:110px;max-width:110px;"><span class="dev-icon"><?= $srcIconCv ?></span><span><?= $sl ?></span></span>
              <div class="bar-wrap"><div class="bar-fill <?= $sCCv[$i%6] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $s['nb'] ?></span>
            </div>
            <?php endforeach; else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- NAVIGATEURS -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg> Navigateurs</div>
            <?php if (!empty($top_browsers_cv)):
              $bClCv=['','bl','gr','or','tl'];
              $navIconCv = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 010 20M12 2a15.3 15.3 0 000 20"/></svg>';
              $mxBCv=max(array_column($top_browsers_cv,'nb'));
              foreach ($top_browsers_cv as $i=>$b):$pct=$mxBCv>0?round($b['nb']/$mxBCv*100):0; ?>
            <div class="bar-row">
              <span class="bar-label" style="gap:7px;min-width:100px;max-width:100px;"><span class="dev-icon"><?= $navIconCv ?></span><span><?= htmlspecialchars($b['nav']) ?></span></span>
              <div class="bar-wrap"><div class="bar-fill <?= $bClCv[$i%5] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $b['nb'] ?></span>
            </div>
            <?php endforeach; else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- SYSTEMES OS -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg> Syst&egrave;mes OS</div>
            <?php if (!empty($top_os_cv)):
              $osClCv=['','bl','gr','or','tl'];
              $osIconCv = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>';
              $mxOCv=max(array_column($top_os_cv,'nb'));
              foreach ($top_os_cv as $i=>$o):$pct=$mxOCv>0?round($o['nb']/$mxOCv*100):0; ?>
            <div class="bar-row">
              <span class="bar-label" style="gap:7px;min-width:100px;max-width:100px;"><span class="dev-icon"><?= $osIconCv ?></span><span><?= htmlspecialchars($o['os_name']) ?></span></span>
              <div class="bar-wrap"><div class="bar-fill <?= $osClCv[$i%5] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= $o['nb'] ?></span>
            </div>
            <?php endforeach; else: ?>
            <div class="no-data" style="padding:12px 0">Aucune donn&eacute;e</div>
            <?php endif; ?>
          </div>

          <!-- CLASSEMENT VUES -->
          <div class="dcard">
            <div class="dcard-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="18 20 22 16 18 12"/><line x1="2" y1="16" x2="22" y2="16"/><polyline points="6 4 2 8 6 12"/><line x1="22" y1="8" x2="2" y2="8"/></svg> Classement — Vues</div>
            <?php
            $cvV=$cvList; usort($cvV,fn($a,$b)=>(int)$b['nb_visites']<=>(int)$a['nb_visites']);
            $mxVCv=max(1,(int)($cvV[0]['nb_visites']??1));
            $rCCv=['','gr','bl','or','tl'];
            foreach (array_slice($cvV,0,5) as $rk=>$cv):
              $pct=round((int)$cv['nb_visites']/$mxVCv*100);
              $isCurCv=((int)$cv['id']===$selected_cv_id);
              $cvRankName = trim(($cv['nom'] ?? '').' '.($cv['prenom'] ?? '')) ?: 'CV';
            ?>
            <div class="bar-row" style="<?= $isCurCv?'background:var(--grad-soft);border-radius:8px;padding:2px 6px;margin-left:-6px;margin-right:-6px;':'' ?>">
              <span style="font-size:.68rem;font-weight:800;color:var(--text-3);min-width:18px;flex-shrink:0;">#<?= $rk+1 ?></span>
              <span class="bar-label" style="min-width:72px;max-width:72px;"><span><?= htmlspecialchars($cvRankName) ?></span></span>
              <div class="bar-wrap"><div class="bar-fill <?= $rCCv[$rk%5] ?>" style="width:<?= $pct ?>%"></div></div>
              <span class="bar-count"><?= number_format((int)$cv['nb_visites'],0,',',' ') ?></span>
            </div>
            <?php endforeach; ?>
          </div>

        </div><!-- /detail-grid -->

        <!-- VISITES RECENTES -->
        <div class="visits-card">
          <div class="section-hdr">
            <div class="section-title"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Visites r&eacute;centes</div>
            <span style="font-size:.74rem;color:var(--text-3);font-weight:600;">15 derni&egrave;res</span>
          </div>
          <?php if (!empty($recent_visits_cv)): ?>
          <div class="vtable-wrap">
            <table class="vtable">
              <thead>
                <tr>
                  <th>Localisation</th>
                  <th>Appareil</th>
                  <th>Navigateur / OS</th>
                  <th>Source</th>
                  <th>Mod&egrave;le</th>
                  <th>Heure</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($recent_visits_cv as $v):
                  $srcCv2=$v['traffic_source']??'direct';
                  $snCv=['direct'=>'Direct','search'=>'Recherche','social'=>'R&eacute;seaux sociaux','referral'=>'R&eacute;f&eacute;rence'];
                  $snmCv=$snCv[$srcCv2]??ucfirst($srcCv2);
                  $dvCv=strtolower($v['device_type']??'desktop');
                  $diCvSvg=['desktop'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/></svg>','mobile'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>','tablet'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>','bot'=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="13" height="13"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>'];
                  $deCv=$diCvSvg[$dvCv]??$diCvSvg['desktop'];
                  $vtCv=$v['visited_at']??$v['visite_date']??null;
                ?>
                <tr>
                  <td>
                    <span class="v-flag">
                      <?php if(!empty($v['pays_code'])): ?><img src="https://flagcdn.com/16x12/<?= strtolower($v['pays_code']) ?>.png" alt="" onerror="this.style.display='none'" style="flex-shrink:0"><?php endif; ?>
                      <span><?= htmlspecialchars($v['pays_nom']??'Inconnu') ?><?php if(!empty($v['ville'])): ?><small style="color:var(--text-3);font-size:.7rem">, <?= htmlspecialchars($v['ville']) ?></small><?php endif; ?></span>
                    </span>
                  </td>
                  <td><span class="v-dev"><?= $deCv ?>&nbsp;<?= htmlspecialchars(ucfirst($v['device_type']??'-')) ?></span></td>
                  <td><span style="font-size:.77rem;color:var(--text-2)"><?= htmlspecialchars(($v['navigateur']??'?').($v['browser_version']?' '.$v['browser_version']:'')) ?><?php if(!empty($v['os'])): ?><small style="color:var(--text-3)"> / <?= htmlspecialchars($v['os']) ?></small><?php endif; ?></span></td>
                  <td><span class="src-badge"><?= $snmCv ?></span></td>
                  <td style="font-size:.74rem;color:var(--text-2)"><?= htmlspecialchars($v['phone_model']??'-') ?></td>
                  <td class="v-time"><?= $vtCv ? taS($vtCv) : '-' ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="no-data">
            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            Aucune visite enregistr&eacute;e pour ce CV
          </div>
          <?php endif; ?>
        </div>

      </div><!-- /detail-panel -->

      <script>
      <?php if (!empty($chart_data_cv) && $vues_periode_cv > 0): ?>
      (function(){
        var labels=<?= json_encode($chart_labels_cv) ?>;
        var data=<?= json_encode($chart_data_cv) ?>;
        var displayLabels=labels.map(function(l,i){
          if(labels.length>60)return i%7===0?l:'';
          if(labels.length>30)return i%3===0?l:'';
          return l;
        });
        var ctx=document.getElementById('viewsChartCv');
        if(!ctx)return;
        var g=ctx.getContext('2d').createLinearGradient(0,0,0,210);
        g.addColorStop(0,'rgba(79,172,254,0.26)');
        g.addColorStop(1,'rgba(0,242,254,0.02)');
        new Chart(ctx,{
          type:'line',
          data:{labels:displayLabels,datasets:[{label:'Vues',data:data,borderColor:'#4facfe',backgroundColor:g,borderWidth:2.5,fill:true,tension:0.38,pointRadius:labels.length>60?0:labels.length>30?2:4,pointHoverRadius:6,pointBackgroundColor:'#4facfe',pointBorderColor:'#fff',pointBorderWidth:2}]},
          options:{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},
            plugins:{legend:{display:false},tooltip:{backgroundColor:'rgba(18,17,42,.9)',titleColor:'#fff',bodyColor:'rgba(255,255,255,.7)',borderColor:'rgba(79,172,254,.3)',borderWidth:1,padding:12,cornerRadius:10,callbacks:{title:function(it){return labels[it[0].dataIndex]||''},label:function(it){return ' '+it.raw+' vue'+(it.raw>1?'s':'')}}}},
            scales:{x:{grid:{display:false},border:{display:false},ticks:{color:'#94a3b8',font:{size:11,family:"'Nunito',sans-serif",weight:'600'},maxRotation:0}},y:{grid:{color:'rgba(79,172,254,.08)',lineWidth:1},border:{display:false},ticks:{color:'#94a3b8',font:{size:11,family:"'Nunito',sans-serif",weight:'600'},stepSize:1,callback:function(v){return Number.isInteger(v)?v:''}},beginAtZero:true}}}
        });
      })();
      <?php endif; ?>

      <?php if (!empty($top_devices_cv)): ?>
      (function(){
        var ctx=document.getElementById('deviceDonutCv');
        if(!ctx)return;
        var labels=<?= json_encode(array_map(fn($d)=>ucfirst($d['device_type']??'Inconnu'),$top_devices_cv)) ?>;
        var values=<?= json_encode(array_column($top_devices_cv,'nb')) ?>;
        var colors=['#4facfe','#667eea','#38ef7d','#f093fb'];
        new Chart(ctx.getContext('2d'),{
          type:'doughnut',
          data:{labels:labels,datasets:[{data:values,backgroundColor:colors,borderWidth:0,hoverOffset:4}]},
          options:{responsive:false,plugins:{legend:{position:'right',labels:{color:'#4a5568',font:{size:11,family:"'Nunito',sans-serif",weight:'600'},padding:8,boxWidth:10,boxHeight:10,usePointStyle:true,pointStyle:'circle'}},tooltip:{backgroundColor:'rgba(18,17,42,.9)',titleColor:'#fff',bodyColor:'rgba(255,255,255,.7)',cornerRadius:8,padding:10,callbacks:{label:function(it){var t=it.dataset.data.reduce(function(a,b){return a+b},0);var p=t>0?Math.round(it.raw/t*100):0;return ' '+it.raw+' ('+p+'%)'}}}},cutout:'65%'}
        });
      })();
      <?php endif; ?>
      </script>

      <?php else: ?>
      <div class="empty-state">
        <div class="empty-icon"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
        <div class="empty-title">S&eacute;lectionnez un CV</div>
        <div class="empty-sub">Cliquez sur un CV dans la liste pour voir ses statistiques d&eacute;taill&eacute;es.</div>
      </div>
      <?php endif; ?>

    </div><!-- /stats-layout -->

    <?php endif; // end if empty($cvList) ?>
    <?php endif; // end tab check ?>

    <?php endif; // end if empty portfolios && cvList ?>

  </div><!-- /content -->
</div><!-- /main -->

<!-- Hidden delete form -->
<form id="deleteForm" method="POST" data-ph-ajax data-ph-scripts data-ph-regions=".content" action="?tab=<?= $active_tab ?>&pf=<?= $selected_pf_id ?>&cv=<?= $selected_cv_id ?>&from=<?= $date_from ?>&to=<?= $date_to ?>&sort=<?= $sort ?>" style="display:none"><?= csrf_field() ?>
  <input type="hidden" name="action" id="deleteAction" value="">
  <input type="hidden" name="portfolio_id" id="deletePortfolioId" value="">
  <input type="hidden" name="cv_id" id="deleteCvId" value="">
</form>

<script data-ph-rerun>
// ── STATE (synced with PHP initial values) ──────────────────
var _statsState = {
  tab:  '<?= $active_tab ?>',
  pf:   <?= $selected_pf_id ?>,
  cv:   <?= $selected_cv_id ?>,
  from: '<?= $date_from ?>',
  to:   '<?= $date_to ?>',
  sort: '<?= $sort ?>'
};

// ── TAB SWITCH (AJAX reload) ────────────────────────────────
function switchStatsTab(tab) {
  if (_statsState.tab === tab) return;
  _statsState.tab = tab;
  document.getElementById('tabBtnPortfolios').classList.toggle('active', tab === 'portfolios');
  document.getElementById('tabBtnCv').classList.toggle('active', tab === 'cv');
  reloadStatsSection();
}

// ── PORTFOLIO SELECT (no reload) ───────────────────────────
function selectPortfolio(pfId) {
  _statsState.pf = pfId;
  // Update selected visual
  document.querySelectorAll('.pf-list-card').forEach(function(el){
    el.classList.toggle('selected', parseInt(el.dataset.pfid) === pfId);
  });
  document.querySelectorAll('.rank-card').forEach(function(el){
    el.classList.toggle('current', parseInt(el.dataset.pfid) === pfId);
  });
  reloadStatsSection();
}

// ── CV SELECT (miroir de selectPortfolio) ──────────────────
function selectCv(cvId) {
  _statsState.cv = cvId;
  document.querySelectorAll('[data-cvid]').forEach(function(el){
    el.classList.toggle('selected', parseInt(el.dataset.cvid) === cvId);
  });
  reloadStatsSection();
}

// ── SORT (no reload) ───────────────────────────────────────
function applySortFilter(sort) {
  _statsState.sort = sort;
  ['vues','likes','date'].forEach(function(s){
    var btn = document.getElementById('sort'+s.charAt(0).toUpperCase()+s.slice(1));
    if(btn) btn.classList.toggle('active', s === sort);
  });
  reloadStatsSection();
}

// ── PRESET DATE (no reload) ────────────────────────────────
function applyPreset(from, to) {
  _statsState.from = from;
  _statsState.to   = to;
  document.getElementById('dateFrom').value = from;
  document.getElementById('dateTo').value   = to;
  // Update active preset button
  document.querySelectorAll('.preset-btn').forEach(function(btn){
    btn.classList.toggle('active', btn.getAttribute('onclick').includes("'"+from+"'"));
  });
  reloadStatsSection();
}

// ── CUSTOM DATE (no reload) ────────────────────────────────
function applyDateFilter() {
  var from = document.getElementById('dateFrom').value;
  var to   = document.getElementById('dateTo').value;
  if (!from || !to) return;
  if (from > to) { showToast('La date de début doit être avant la date de fin.', 'error'); return; }
  _statsState.from = from;
  _statsState.to   = to;
  // Deactivate preset buttons
  document.querySelectorAll('.preset-btn').forEach(function(btn){ btn.classList.remove('active'); });
  reloadStatsSection();
}

// ── URL BUILDER ────────────────────────────────────────────
function buildUrl() {
  return '?tab='+_statsState.tab+'&pf='+_statsState.pf+'&cv='+_statsState.cv+'&from='+_statsState.from+'&to='+_statsState.to+'&sort='+_statsState.sort;
}

// ── NAVIGATION (rechargement complet, graphe toujours visible) ──
function reloadStatsSection() {
  // Navigation douce : la période, l'onglet ou la sélection changent sans recharger la page.
  if (window.PH_LIVE && PH_LIVE.softNav) { return PH_LIVE.softNav(buildUrl(), {regions: ['.content']}); }
  window.location.href = buildUrl();
}
window.addEventListener('popstate', function () { if (window.PH_LIVE && PH_LIVE.softNav) PH_LIVE.softNav(location.search || '?', {regions: ['.content'], push: false}); });

// ── Utils ──────────────────────────────────────────────────
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }
document.addEventListener('keydown', function(e){ if(e.key==='Escape'){closeLogoutModal();closeModal('deleteModal');closePreviewModal();} });
document.getElementById('deleteModal').addEventListener('click', function(e){ if(e.target===this) closeModal('deleteModal'); });
document.getElementById('logoutModal').addEventListener('click', function(e){ if(e.target===this) closeLogoutModal(); });

// ── Preview Modal ─────────────────────────────────────────────
function openPreviewModal(url, title, newTabUrl) {
  var overlay  = document.getElementById('previewModal');
  var iframe   = document.getElementById('previewModalIframe');
  var loading  = document.getElementById('previewModalLoading');
  var titleEl  = document.getElementById('previewModalTitle');
  var urlEl    = document.getElementById('previewModalUrl');
  var newTabEl = document.getElementById('previewModalNewTab');
  titleEl.textContent = title || 'Aperçu';
  urlEl.textContent   = (newTabUrl || url).replace(/^https?:\/\//, '');
  newTabEl.href       = newTabUrl || url;
  loading.classList.remove('hidden');
  iframe.src = '';
  iframe.onload = function() { loading.classList.add('hidden'); };
  iframe.src = url;
  overlay.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closePreviewModal() {
  var overlay = document.getElementById('previewModal');
  var iframe  = document.getElementById('previewModalIframe');
  overlay.classList.remove('open');
  iframe.src = '';
  document.body.style.overflow = '';
}
document.getElementById('previewModal').addEventListener('click', function(e){ if(e.target===this) closePreviewModal(); });

// ── Sidebar ────────────────────────────────────────────────


// ── Toast ──────────────────────────────────────────────────
function showToast(msg, type='success'){
  var t=document.getElementById('toastMsg');
  document.getElementById('toastText').textContent=msg;
  t.className='toast '+(type==='success'?'success':'error')+' show';
  setTimeout(function(){ t.classList.remove('show'); }, 3500);
}

<?php if (!empty($_GET['msg'])): ?>
var msgCode = <?= json_encode($_GET['msg']) ?>;
if (msgCode === 'portfolio_deleted') showToast('Portfolio supprimé avec succès.');
else if (msgCode === 'cv_deleted') showToast('CV supprimé avec succès.');
else if (msgCode === 'portfolio_delete_blocked_shared') showToast('Impossible de supprimer : retirez d\'abord toutes les personnes avec qui ce portfolio est partagé.', 'error');
else if (msgCode === 'cv_delete_blocked_shared') showToast('Impossible de supprimer : retirez d\'abord toutes les personnes avec qui ce CV est partagé.', 'error');
<?php endif; ?>

// ── Delete helpers ─────────────────────────────────────────
var pendingDeleteAction = null;
var pendingDeleteId = null;

function askDeletePortfolio(e, id, name) {
  e.preventDefault(); e.stopPropagation();
  pendingDeleteAction = 'portfolio';
  pendingDeleteId = id;
  document.getElementById('deleteModalTitle').textContent = 'Supprimer ce portfolio ?';
  document.getElementById('deleteModalSub').innerHTML = 'Le portfolio <strong>' + name + '</strong> et toutes ses statistiques seront définitivement supprimés. Cette action est irréversible.';
  openModal('deleteModal');
}

function askDeleteCv(e, id, name) {
  e.preventDefault(); e.stopPropagation();
  pendingDeleteAction = 'cv';
  pendingDeleteId = id;
  document.getElementById('deleteModalTitle').textContent = 'Supprimer ce CV ?';
  document.getElementById('deleteModalSub').innerHTML = 'Le CV <strong>' + name + '</strong> sera définitivement supprimé. Cette action est irréversible.';
  openModal('deleteModal');
}

function confirmDelete() {
  if (!pendingDeleteAction || !pendingDeleteId) return;
  var form = document.getElementById('deleteForm');
  if (pendingDeleteAction === 'portfolio') {
    document.getElementById('deleteAction').value = 'delete_portfolio';
    document.getElementById('deletePortfolioId').value = pendingDeleteId;
    document.getElementById('deleteCvId').value = '';
  } else {
    document.getElementById('deleteAction').value = 'delete_cv';
    document.getElementById('deleteCvId').value = pendingDeleteId;
    document.getElementById('deletePortfolioId').value = '';
  }
  closeModal('deleteModal');
  // Envoi sur place (data-ph-ajax) : requestSubmit() déclenche l'événement « submit », contrairement à submit().
  if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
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