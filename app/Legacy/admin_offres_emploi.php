<?php

$pageTitle  = 'Offres d\'emploi';
$activePage = 'offres-emploi';
require_once app_path('Legacy/admin_layout.php');

requireAdminPerm('offres-emploi');

$pdo = getDB();
$offers = []; $sources = []; $ojPaysPresents = [];
$stats = ['actives' => 0, 'masquees' => 0, 'expirees' => 0, 'sources' => 0, 'clics' => 0, 'enregistrees' => 0];

try {
    jobsEnsureTables($pdo);
    jobsExpireOld($pdo);

    $offers = $pdo->query("SELECT o.*, s.nom AS source_nom,
                                  (SELECT COALESCE(SUM(a.nb_clics),0) FROM job_user_actions a WHERE a.offer_id = o.id) AS clics,
                                  (SELECT COUNT(*) FROM job_user_actions a WHERE a.offer_id = o.id AND a.statut = 'enregistre') AS enregistrements
                           FROM job_offers o LEFT JOIN job_sources s ON s.id = o.source_id
                           ORDER BY o.created_at DESC, o.id DESC LIMIT 500")->fetchAll(PDO::FETCH_ASSOC);
    $sources = $pdo->query("SELECT * FROM job_sources ORDER BY created_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($offers as $o) {
        if ($o['statut'] === 'actif') $stats['actives']++;
        elseif ($o['statut'] === 'masque') $stats['masquees']++;
        else $stats['expirees']++;
        $stats['clics'] += (int)$o['clics'];
        $stats['enregistrees'] += (int)$o['enregistrements'];
    }
    $stats['sources'] = count($sources);
    // pays des offres (nom complet, jamais le code) pour le filtre, D-048
    foreach ($offers as $o) { $p = strtoupper((string) ($o['pays'] ?? '')); if ($p !== '') { $ojPaysPresents[$p] = ($ojPaysPresents[$p] ?? 0) + 1; } }
    arsort($ojPaysPresents);
} catch (Exception $e) {
    $dbError = $e->getMessage();
}

function offJson($v): array { return jobsJson($v); }
$offersJs = array_map(function ($o) {
    return [
        'id' => (int)$o['id'], 'titre' => $o['titre'], 'employeur' => $o['employeur'], 'lieu' => $o['lieu'],
        'type_contrat' => $o['type_contrat'], 'domaine' => $o['domaine'],
        'niveau_etudes' => $o['niveau_etudes'] === null ? '' : (int)$o['niveau_etudes'],
        'experience_min' => $o['experience_min'] === null ? '' : (int)$o['experience_min'],
        'competences' => implode(', ', array_map('jobsLabelOf', offJson($o['competences']))),
        'langues' => implode(', ', array_map('jobsLabelOf', offJson($o['langues']))),
        'description' => $o['description'], 'lien_source' => $o['lien_source'],
        'teletravail' => (int)$o['teletravail'], 'date_publication' => $o['date_publication'],
        'date_limite' => $o['date_limite'], 'statut' => $o['statut'] === 'masque' ? 'masque' : 'actif',
        // fenêtre de l'offre, comme côté utilisateur (19/12/2026)
        'vue' => (function () use ($o) { try { return \App\Services\Jobs\JobSearchEngine::presenter((object) $o); } catch (\Throwable) { return null; } })(),
        'etat' => (string) $o['statut'], 'clics' => (int) $o['clics'], 'enreg' => (int) $o['enregistrements'],
    ];
}, $offers);
$sourcesJs = array_map(fn($s) => [
    'id' => (int)$s['id'], 'nom' => $s['nom'], 'url' => $s['url'], 'type' => $s['type'],
    'frequence_heures' => (int)$s['frequence_heures'], 'actif' => (int)$s['actif'],
], $sources);
$J = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR;
$offersJson  = json_encode($offersJs, $J);  if (!is_string($offersJson)  || $offersJson  === '') $offersJson  = '[]';
$sourcesJson = json_encode($sourcesJs, $J); if (!is_string($sourcesJson) || $sourcesJson === '') $sourcesJson = '[]';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Offres d'emploi &mdash; <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
<?php adminCSS(); ?>
<style>
/* sous-onglets du détecteur (§ 14.1) */
.det-nav{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 14px}
/* Onglet Détecteur (19/12/2026) : marges intérieures, champs alignés, valeurs en français, boutons compacts */
#detBody .card{padding-bottom:6px}
#detBody .card > :not(.card-header):not(.det-body){margin-left:20px;margin-right:20px}
#detBody .card > .stats-row{margin-top:16px}
#detBody .card > .card-sub:last-child{margin-bottom:14px}
.det-body{padding:14px 20px 10px}
.det-liens{margin:0 0 12px}.det-liens a{text-decoration:none}
.det-form{display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;margin:0 0 14px}
.det-ajout{padding:14px;border:1px dashed var(--border);border-radius:10px}
.det-champ{display:flex;flex-direction:column;gap:4px;min-width:140px;flex:1 1 140px;max-width:220px}
.det-champ--large{flex:2 1 240px;max-width:420px}
.det-champ span{font-size:12px;font-weight:600;color:var(--text-2)}
.det-form input,.det-form select,.det-table input,.wa-secret input{height:36px;background:var(--surface);color:var(--text);border:1px solid var(--border);border-radius:8px;padding:0 10px;font:inherit;font-size:13px;width:100%;box-sizing:border-box}
.det-form input:focus,.det-form select:focus,.det-table input:focus,.wa-secret input:focus{outline:none;border-color:var(--accent)}
.det-ok{height:36px}
.det-inline{display:flex;gap:6px;align-items:center}.det-inline input{width:auto;min-width:0;flex:1 1 90px;max-width:140px}
.det-act{white-space:nowrap;text-align:right;position:sticky;right:0;background:var(--surface);box-shadow:-8px 0 8px -8px rgba(0,0,0,.25)}.det-act:empty{box-shadow:none}.det-act .btn-ghost,.det-inline .btn-ghost{padding:5px 10px;font-size:12px}.det-act > * + *{margin-left:6px}.det-act .det-inline{display:inline-flex}
.wa-etat{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;font-size:14px;margin:0 0 10px}.wa-etat span{color:var(--text-2);font-size:13px}.wa-etat .btn-ghost{margin-left:auto}
.wa-pastille{width:10px;height:10px;border-radius:50%;background:#9ca3af;display:inline-block}.wa-pastille.ok{background:#16a34a}.wa-pastille.ko{background:#dc2626}
.wa-erreur{color:#dc2626;font-size:13px;margin:0 0 10px}.wa-qr{display:flex;gap:16px;align-items:center;margin:0 0 14px}.wa-qr img{background:#fff;padding:8px;border-radius:8px}
.wa-titre{font-size:13px;font-weight:600;color:var(--text);margin:18px 0 8px}
.wa-choix{display:flex;flex-wrap:wrap;gap:10px}.wa-opt{display:flex;gap:10px;align-items:flex-start;flex:1 1 240px;padding:12px 14px;border:1px solid var(--border);border-radius:10px;cursor:pointer}
.wa-opt:has(input:checked){border-color:var(--accent);background:rgba(23,61,255,.06)}.wa-opt input{margin-top:3px;accent-color:var(--accent)}.wa-opt span{display:flex;flex-direction:column;gap:2px;font-size:13px}.wa-opt small{color:var(--text-3);font-size:12px}
.wa-secrets{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px}.wa-secret label{display:block;font-size:12px;font-weight:600;color:var(--text-2);margin:0 0 4px}
.wa-secret em{font-style:normal;font-weight:500;color:var(--text-3);margin-left:4px}.wa-secret em.ok{color:#16a34a}.wa-secret .det-inline input{max-width:none;flex:1}
.wa-liste{border:1px solid var(--border);border-radius:10px;overflow:hidden;margin-top:8px}.wa-ligne{display:flex;align-items:center;gap:10px;padding:9px 12px;font-size:13px;border-top:1px solid var(--border)}.wa-ligne:first-child{border-top:0}.wa-ligne > span:first-child{flex:1;min-width:0}
.wa-etat-txt{color:var(--text-3);font-size:12px}.wa-ligne .btn-ghost{padding:5px 10px;font-size:12px}
.det-reg{font-weight:600;color:var(--text)}.det-reg-aide{font-size:12px;color:var(--text-3);margin-top:2px;white-space:normal;max-width:420px}.det-reg-aide code{font-size:11px;opacity:.75}
@media (max-width:760px){.det-champ,.det-champ--large{max-width:none;flex:1 1 100%}.det-body{padding:12px 14px}}
.det-table-wrap{overflow-x:auto;margin-top:8px}
.det-table{width:100%;border-collapse:collapse;font-size:13px}
.det-table th,.det-table td{text-align:left;padding:9px 8px;border-top:1px solid var(--border);vertical-align:middle}
.det-table th{font-weight:600;color:var(--text-2);white-space:nowrap}
.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:24px}
.card-header{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.card-title{font-family:var(--font-display);font-size:16px;font-style:italic;color:var(--text)}
.card-sub{font-size:12px;color:var(--text-3);margin-top:1px}
.card-body{padding:18px 20px}
.stats-row{grid-template-columns:repeat(4,1fr)}
.tabs{display:flex;gap:6px;margin-bottom:18px;flex-wrap:wrap}
.tab-btn{padding:10px 18px;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--surface);font-family:var(--font-body);font-size:13px;font-weight:600;color:var(--text-2);cursor:pointer}
.tab-btn.active{border-color:var(--accent);background:var(--accent-soft);color:var(--accent)}
.tab-pane{display:none}.tab-pane.active{display:block}
.toolbar{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-bottom:16px}
.toolbar input[type=text],.toolbar select{padding:9px 13px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;color:var(--text);background:var(--surface);outline:none}
.toolbar input[type=text]{flex:1;min-width:180px}
.btn-main{display:inline-flex;align-items:center;gap:7px;padding:10px 18px;background:var(--accent);color:#fff;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13px;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-main:hover{background:#3250d4}
.btn-main:disabled{opacity:.6;cursor:not-allowed}
.btn-main svg,.btn-ghost svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2.4}
.btn-ghost{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;background:var(--surface);color:var(--text-2);border:1.5px solid var(--border);border-radius:9px;font-family:var(--font-body);font-size:12px;font-weight:600;cursor:pointer}
.btn-ghost:hover{border-color:var(--accent);color:var(--accent)}
.btn-ghost.danger:hover{border-color:var(--danger);color:var(--danger)}
.job-row{display:flex;gap:14px;align-items:flex-start;padding:14px 16px;border:1px solid var(--border);border-radius:var(--radius-sm);margin-bottom:10px;background:var(--surface)}
.job-row.off{opacity:.62}
/* cartes identiques à la page des offres des utilisateurs (19/12/2026, D-048) */
#pane-offres>.card{overflow:visible}
@supports (overflow:clip){body,.main,.content{overflow:visible;overflow-x:clip}}   /* « hidden » empêche position:sticky */
.ao-bar{position:sticky;top:var(--ao-top,68px);z-index:30;margin:-18px -20px 16px;padding:14px 20px;background:var(--surface);border-bottom:1px solid var(--border);border-radius:0}
.ao-bar select{min-width:150px}
.ao-card{gap:16px;padding:18px 20px;border-radius:10px}
.ao-logo{flex:0 0 46px;width:46px;height:46px;border-radius:6px;display:grid;place-items:center;color:#fff;font-weight:600;font-size:1.2rem}
.ao-card .job-title{margin:0;font-size:1rem;font-weight:600;line-height:1.35}
.ao-card{cursor:pointer;transition:background .15s,border-color .15s}.ao-card:hover,.ao-card:focus-visible{border-color:rgba(23,61,255,.35);background:rgba(23,61,255,.03);outline:none}
.ao-logo--img{background:#fff;border:1px solid var(--border);overflow:hidden}.ao-logo--img img{max-width:100%;max-height:100%;object-fit:contain}
.ao-ov{position:fixed;inset:0;z-index:1200;background:rgba(17,17,30,0);transition:background .2s}.ao-ov.open{background:rgba(17,17,30,.45)}
.ao-dr{position:absolute;top:0;right:0;bottom:0;width:min(560px,100%);display:flex;flex-direction:column;background:var(--surface);box-shadow:-10px 0 40px rgba(0,0,0,.15);transform:translateX(100%);transition:transform .16s cubic-bezier(.2,.8,.2,1)}
.ao-ov.open .ao-dr{transform:none}
.ao-dr-head{display:flex;align-items:center;gap:10px;height:54px;padding:0 10px 0 20px;background:#1f2430;color:#fff;font-weight:600;font-size:.9rem}
.ao-dr-head span{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ao-dr-x{width:36px;height:36px;border:0;border-radius:8px;background:transparent;color:#fff;font-size:1.5rem;line-height:1;cursor:pointer}.ao-dr-x:hover{background:rgba(255,255,255,.12)}
.ao-dr-b{flex:1;overflow-y:auto;padding:22px 26px}
.ao-dr-top{display:flex;gap:16px;align-items:center;margin:0 0 16px}.ao-dr-top h2{margin:0 0 4px;font-size:1.12rem;font-weight:600;color:var(--text);overflow-wrap:anywhere}.ao-dr-top p{margin:0;font-size:.9rem;font-weight:600;color:var(--text-2)}
.ao-facts{display:grid;grid-template-columns:1fr 1fr;gap:1px;margin:0 0 18px;border:1px solid var(--border);border-radius:8px;overflow:hidden;background:var(--border)}
.ao-fact{background:var(--surface);padding:9px 12px;min-width:0}.ao-fact dt{font-size:.74rem;color:var(--text-3);margin:0 0 2px}.ao-fact dd{margin:0;font-size:.88rem;font-weight:500;color:var(--text);overflow-wrap:anywhere}
.ao-fact:last-child:nth-child(odd){grid-column:1/-1}
.ao-fact a{color:#173dff;text-decoration:none}.ao-fact a:hover{text-decoration:underline}
.ao-dr-sub{margin:0 0 8px;font-size:.92rem;font-weight:600;color:var(--text)}
.ao-desc-full{overflow-wrap:anywhere;font-size:.92rem;line-height:1.65;color:var(--text)}.ao-desc-full p{margin:0 0 .7em}
.ao-dr-f{display:flex;flex-wrap:wrap;gap:8px;padding:12px 20px;border-bottom:1px solid var(--border);background:var(--surface)}.ao-dr-f .sp{flex:1}
.ao-dr-f a.btn-main{text-decoration:none}
@media (max-width:480px){.ao-facts{grid-template-columns:1fr}.ao-dr-b{padding:18px}}
.ao-emp{margin-top:2px;font-size:.88rem;font-weight:600;color:var(--text)}
.ao-desc{margin:6px 0 0;font-size:.86rem;line-height:1.5;color:var(--text-2);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.ao-card .job-meta{margin-top:8px;align-items:center}
.ao-lieu{display:inline-flex;align-items:center;gap:4px}.ao-lieu svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:1.8}
.ao-date{margin-left:auto;color:var(--text-3)}
.ao-card .job-actions.ao-acts{display:flex;flex-wrap:wrap;justify-content:flex-start;gap:8px;margin-top:12px;align-self:auto}
.ao-card a.btn-ghost{text-decoration:none}
@media (max-width:760px){.ao-card{flex-wrap:wrap;padding:14px}.ao-logo{flex-basis:40px;width:40px;height:40px}.ao-card .job-main{flex:1 1 calc(100% - 60px)}.ao-card .job-actions{flex:1 1 100%;justify-content:flex-start}
  .ao-bar{margin:-18px -20px 14px;padding:10px 14px}.ao-bar input[type=text]{flex:1 1 100%}.ao-bar select{flex:1 1 40%;min-width:0}.ao-bar .btn-main{flex:1 1 100%;justify-content:center}.ao-date{margin-left:0}}
.job-main{flex:1;min-width:0}
.job-title{font-size:14.5px;font-weight:600;color:var(--text);word-break:break-word}
.job-meta{display:flex;flex-wrap:wrap;gap:6px 12px;margin-top:5px;font-size:12px;color:var(--text-2)}
.chip{display:inline-flex;align-items:center;padding:2px 9px;border-radius:8px;font-size:11px;font-weight:600;background:var(--accent-soft);color:var(--accent)}
.chip.green{background:var(--success-soft);color:#059669}.chip.orange{background:var(--warning-soft);color:#c26a00}.chip.red{background:var(--danger-soft);color:var(--danger)}.chip.grey{background:rgba(0,0,0,.06);color:var(--text-2)}
.job-actions{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
.empty{padding:34px 12px;text-align:center;color:var(--text-3);font-size:13.5px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.form-group{margin-bottom:14px}
.form-group.full{grid-column:1/-1}
.form-group label{display:block;font-size:12.5px;font-weight:600;color:var(--text-2);margin-bottom:6px}
.form-group input[type=text],.form-group input[type=url],.form-group input[type=number],.form-group input[type=date],.form-group select,.form-group textarea{width:100%;padding:10px 13px;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:13.5px;color:var(--text);background:var(--surface);outline:none}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--accent)}
.form-group textarea{min-height:100px;resize:vertical;line-height:1.55}
.form-hint{font-size:11.5px;color:var(--text-3);margin-top:4px}
.check-line{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--text-2);cursor:pointer}
.check-line input{width:17px;height:17px}
.fm-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.6);backdrop-filter:blur(5px);z-index:9998;align-items:flex-start;justify-content:center;padding:20px 12px;overflow-y:auto}
.fm-overlay.open{display:flex}
.fm-box{background:var(--bg-card);border-radius:18px;width:100%;max-width:720px;box-shadow:0 24px 80px rgba(0,0,0,.3);margin:auto}
.fm-head{display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px solid var(--border)}
.fm-head h3{font-family:var(--font-display);font-style:italic;font-size:19px;font-weight:400}
.fm-close{background:none;border:none;font-size:24px;line-height:1;color:var(--text-3);cursor:pointer}
.fm-body{padding:20px 22px}
.fm-foot{display:flex;gap:10px;justify-content:flex-end;padding:14px 22px 20px;border-top:1px solid var(--border)}
.info-box{background:var(--info-soft);border:1px solid rgba(76,201,240,.35);border-radius:var(--radius-sm);padding:12px 14px;font-size:12.5px;color:var(--text-2);line-height:1.6;margin-bottom:16px}
@media(max-width:900px){.stats-row{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){
  .content{padding:14px}
  .form-grid{grid-template-columns:1fr}
  .job-row{flex-direction:column}
  .job-actions{justify-content:flex-start}
  .fm-overlay{padding:0}.fm-box{border-radius:0;min-height:100vh}
}
</style>
</head>
<body>
<?php adminSidebar($activePage, $navItems ?? [], $adminInitials, $adminAvatar, $adminName, $adminEmail, $adminId, $totalNotifs); ?>
<div class="main">
<?php adminTopbar('Offres d\'emploi', 'Administration &rsaquo; Offres d\'emploi', $totalNotifs, $adminInitials, $adminAvatar, $adminName); ?>
<div class="content">

<?php if (!empty($dbError)): ?>
<div class="info-box" style="background:var(--danger-soft);border-color:rgba(239,35,60,.3)">Erreur base de données : <?= htmlspecialchars($dbError) ?></div>
<?php endif; ?>

<div class="stats-row" data-live="admStats">
    <div class="stat-mini"><div class="stat-mini-icon green"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v16"/></svg></div><div><div style="font-size:1.35rem;font-weight:600"><?= $stats['actives'] ?></div><div style="font-size:12px;color:var(--text-3)">Offres actives</div></div></div>
    <div class="stat-mini"><div class="stat-mini-icon orange"><svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><line x1="1" y1="1" x2="23" y2="23"/></svg></div><div><div style="font-size:1.35rem;font-weight:600"><?= $stats['masquees'] + $stats['expirees'] ?></div><div style="font-size:12px;color:var(--text-3)">Masquées / expirées</div></div></div>
    <div class="stat-mini"><div class="stat-mini-icon blue"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 010 20M12 2a15 15 0 000 20"/></svg></div><div><div style="font-size:1.35rem;font-weight:600"><?= count($ojPaysPresents) ?></div><div style="font-size:12px;color:var(--text-3)">Pays couverts</div></div></div>
    <div class="stat-mini"><div class="stat-mini-icon blue"><svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div><div><div style="font-size:1.35rem;font-weight:600"><?= $stats['clics'] ?></div><div style="font-size:12px;color:var(--text-3)">Clics « Postuler » · <?= $stats['enregistrees'] ?> enreg.</div></div></div>
</div>

<div class="tabs">
    <button type="button" class="tab-btn active" id="tabBtn-offres" onclick="switchTab('offres')">Offres (<span data-live="cntOffers"><?= count($offers) ?></span>)</button>
    <button type="button" class="tab-btn" id="tabBtn-detecteur" onclick="switchTab('detecteur')">Détecteur</button>
</div>

<!-- ═════════ DÉTECTEUR (lot 6 : tableau de bord, à vérifier, WhatsApp) ═════════ -->
<div class="tab-pane" id="pane-detecteur"><div id="detBody"><div class="card"><div class="card-sub">Chargement…</div></div></div></div>

<!-- ═════════ OFFRES ═════════ -->
<div class="tab-pane active" id="pane-offres">
<div class="card">
    <div class="card-header">
        <div><div class="card-title">Offres d'emploi</div><div class="card-sub">Toutes les offres publiées sur la plateforme, comme les voient les utilisateurs</div></div>
    </div>
    <div class="card-body">
        <div class="toolbar ao-bar">
            <input type="text" id="offSearch" placeholder="Rechercher un titre, un employeur, une ville…" oninput="filterOffers()">
            <select id="offFilter" onchange="filterOffers()">
                <option value="">Tous les statuts</option>
                <option value="actif">Actives</option>
                <option value="masque">Masquées</option>
                <option value="expire">Expirées</option>
            </select>
            <select id="offPays" onchange="filterOffers()" aria-label="Pays">
                <option value="">Tous les pays</option>
                <?php foreach ($ojPaysPresents as $pc => $pn): ?><option value="<?= htmlspecialchars($pc) ?>"><?= htmlspecialchars(\App\Services\Opportunites\Noyau\Pays::nom($pc)) ?> (<?= (int) $pn ?>)</option><?php endforeach; ?>
            </select>
            <button type="button" class="btn-main" onclick="openOffer(0)"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une offre</button>
        </div>
        <div id="offList" data-live="offList">
        <?php if (!$offers): ?>
            <div class="empty">Aucune offre pour l'instant. Cliquez sur « Ajouter une offre » pour publier la première.</div>
        <?php endif; ?>
        <?php foreach ($offers as $i => $o):
            $st = $o['statut'];
            $label = $st === 'actif' ? 'Active' : ($st === 'masque' ? 'Masquée' : 'Expirée');
            $cls = $st === 'actif' ? 'green' : ($st === 'masque' ? 'orange' : 'grey');
            $niv = $o['niveau_etudes'] !== null ? (JOBS_NIVEAUX[(int)$o['niveau_etudes']] ?? '') : '';
            $search = jobsNorm(($o['titre'] ?? '') . ' ' . ($o['employeur'] ?? '') . ' ' . ($o['lieu'] ?? ''));
        ?>
        <?php
            $aoNom = trim((string) ($o['employeur'] ?: $o['titre'])) ?: '?';
            $aoCols = ['#1f4fff', '#2f5bd8', '#173dff', '#3b6cf6', '#1e40af', '#2563eb', '#1d4ed8', '#3451b2'];
            $aoPays = strtoupper((string) ($o['pays'] ?? ''));
            $aoLieu = trim(implode(', ', array_filter([trim((string) $o['lieu']), $aoPays !== '' ? \App\Services\Opportunites\Noyau\Pays::nom($aoPays) : ''])), ', ');
            $aoDesc = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $o['description'])));
            $aoDate = $o['date_publication'] ?: $o['created_at'];
        ?>
        <article class="job-row ao-card <?= $st !== 'actif' ? 'off' : '' ?>" tabindex="0" data-ao-open="<?= (int)$o['id'] ?>" data-id="<?= (int)$o['id'] ?>" data-statut="<?= htmlspecialchars($st) ?>" data-pays="<?= htmlspecialchars($aoPays) ?>" data-search="<?= htmlspecialchars($search) ?>">
            <?php $aoCol = $aoCols[ord($aoNom[0]) % 8]; $aoIni = htmlspecialchars(mb_strtoupper(mb_substr($aoNom, 0, 1))); $aoLogo = preg_match('#^https://#', (string) ($o['logo'] ?? '')) ? (string) $o['logo'] : ''; ?>
            <?php if ($aoLogo !== ''): ?>
            <span class="ao-logo ao-logo--img" data-l="<?= $aoIni ?>" data-c="<?= $aoCol ?>"><img src="<?= htmlspecialchars($aoLogo) ?>" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="var p=this.parentNode;p.className='ao-logo';p.style.background=p.getAttribute('data-c');p.textContent=p.getAttribute('data-l')"></span>
            <?php else: ?>
            <span class="ao-logo" style="background:<?= $aoCol ?>"><?= $aoIni ?></span>
            <?php endif; ?>
            <div class="job-main">
                <h3 class="job-title"><?= htmlspecialchars($o['titre']) ?></h3>
                <?php if ($o['employeur']): ?><div class="ao-emp"><?= htmlspecialchars($o['employeur']) ?></div><?php endif; ?>
                <?php if ($aoDesc !== ''): ?><p class="ao-desc"><?= htmlspecialchars(mb_substr($aoDesc, 0, 220)) ?></p><?php endif; ?>
                <div class="job-meta">
                    <?php if ($aoLieu !== ''): ?><span class="ao-lieu"><svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg><?= htmlspecialchars($aoLieu) ?></span><?php endif; ?>
                    <?php if ($o['teletravail']): ?><span class="chip">Télétravail</span><?php endif; ?>
                    <?php if ($o['type_contrat']): ?><span class="chip grey"><?= htmlspecialchars($o['type_contrat']) ?></span><?php endif; ?>
                    <?php if ($niv): ?><span class="chip grey"><?= htmlspecialchars($niv) ?></span><?php endif; ?>
                    <span class="chip <?= $cls ?>"><?= $label ?></span>
                    <?php if ($o['date_limite']): ?><span>Limite : <?= htmlspecialchars(date('d/m/Y', strtotime($o['date_limite']))) ?></span><?php endif; ?>
                    <span><?= (int)$o['clics'] ?> clic(s) · <?= (int)$o['enregistrements'] ?> enreg.</span>
                    <?php if ($aoDate): ?><span class="ao-date"><?= htmlspecialchars(date('d/m/Y', strtotime((string) $aoDate))) ?></span><?php endif; ?>
                </div>
                <div class="job-actions ao-acts">   <!-- D-052 : boutons juste sous l'annonce -->
                    <?php if (!empty($o['lien_source'])): ?><a class="btn-ghost" href="<?= htmlspecialchars($o['lien_source']) ?>" target="_blank" rel="noopener noreferrer nofollow">Voir</a><?php endif; ?>
                    <button type="button" class="btn-ghost" onclick="openOffer(<?= (int)$o['id'] ?>)">Modifier</button>
                    <?php if ($st !== 'expire'): ?>
                    <button type="button" class="btn-ghost" onclick="toggleOfferStatus(<?= (int)$o['id'] ?>,'<?= $st === 'actif' ? 'masque' : 'actif' ?>')"><?= $st === 'actif' ? 'Masquer' : 'Afficher' ?></button>
                    <?php endif; ?>
                    <button type="button" class="btn-ghost danger" onclick="deleteOffer(<?= (int)$o['id'] ?>)">Supprimer</button>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
        </div>
        <div class="empty" id="offNoResult" style="display:none">Aucune offre ne correspond à votre recherche.</div>
    </div>
</div>
</div>

<!-- ═════════ SOURCES ═════════ -->
<div class="tab-pane" id="pane-sources" hidden>
<div class="card">
    <div class="card-header">
        <div style="flex:1"><div class="card-title">Sources d'offres</div><div class="card-sub">Ajoutez les sites à surveiller</div></div>
        <button type="button" class="btn-main" onclick="openSource(0)"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>Ajouter une source</button>
    </div>
    <div class="card-body">
        <div class="info-box">
            <strong>Deux types de sources :</strong><br>
            • <strong>Lien à consulter</strong> : le site est affiché aux utilisateurs comme source officielle (ANPE, gouv.bj, etc.). Rien n'est copié.<br>
            • <strong>Lecture automatique</strong> : colle l'adresse de la page des offres <em>ou</em> d'un flux RSS. La plateforme essaie dans l'ordre : les données structurées de la page, un flux RSS détecté, puis les liens d'offres de la page. Lecture à la demande (« Vérifier maintenant ») ou par la tâche planifiée <code>cron_job_import.php</code>. Seuls le titre, un court résumé et le lien vers l'offre d'origine sont enregistrés. Les pages chargées uniquement en JavaScript ne sont pas lisibles : dans ce cas, ajoute les offres à la main.<br>
            Vérifiez les conditions d'utilisation de chaque site avant d'ajouter son flux.
        </div>
        <div data-live="srcList">
        <?php if (!$sources): ?><div class="empty">Aucune source. Ajoutez par exemple la page des offres de l'ANPE Bénin ou du portail gouv.bj.</div><?php endif; ?>
        <?php foreach ($sources as $s):
            $stCls = $s['dernier_statut'] === 'ok' ? 'green' : ($s['dernier_statut'] ? 'red' : 'grey');
        ?>
        <div class="job-row <?= $s['actif'] ? '' : 'off' ?>">
            <div class="job-main">
                <div class="job-title"><?= htmlspecialchars($s['nom']) ?></div>
                <div class="job-meta">
                    <a href="<?= htmlspecialchars($s['url']) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--accent);word-break:break-all"><?= htmlspecialchars($s['url']) ?></a>
                </div>
                <div class="job-meta">
                    <span class="chip <?= $s['type'] === 'rss' ? '' : 'grey' ?>"><?= $s['type'] === 'rss' ? 'Lecture automatique' : 'Lien à consulter' ?></span>
                    <span class="chip <?= $s['actif'] ? 'green' : 'grey' ?>"><?= $s['actif'] ? 'Active' : 'Désactivée' ?></span>
                    <?php if ($s['type'] === 'rss'): ?>
                        <span>Toutes les <?= (int)$s['frequence_heures'] ?> h</span>
                        <?php if ($s['derniere_execution']): ?>
                            <span class="chip <?= $stCls ?>">Dernière vérification : <?= htmlspecialchars(date('d/m/Y H:i', strtotime($s['derniere_execution']))) ?> (<?= htmlspecialchars($s['dernier_statut'] ?: '—') ?>)</span>
                        <?php else: ?><span class="chip grey">Jamais vérifiée</span><?php endif; ?>
                        <span><?= (int)$s['nb_importees'] ?> offre(s) importée(s)</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($s['derniere_erreur'])): ?><div class="job-meta" style="color:var(--danger)"><?= htmlspecialchars($s['derniere_erreur']) ?></div><?php endif; ?>
            </div>
            <div class="job-actions">
                <?php if ($s['type'] === 'rss'): ?><button type="button" class="btn-ghost" id="imp-<?= (int)$s['id'] ?>" onclick="importSource(<?= (int)$s['id'] ?>)">Vérifier maintenant</button><?php endif; ?>
                <button type="button" class="btn-ghost" onclick="toggleSource(<?= (int)$s['id'] ?>)"><?= $s['actif'] ? 'Désactiver' : 'Activer' ?></button>
                <button type="button" class="btn-ghost" onclick="openSource(<?= (int)$s['id'] ?>)">Modifier</button>
                <button type="button" class="btn-ghost danger" onclick="deleteSource(<?= (int)$s['id'] ?>)">Supprimer</button>
            </div>
        </div>
        <?php endforeach; ?>
        </div><!-- /srcList -->
    </div>
</div>
</div>

<div data-live="liveData" hidden>
<div class="ao-ov" id="aoOv" hidden>
    <aside class="ao-dr" role="dialog" aria-modal="true" aria-labelledby="aoDrT">
        <div class="ao-dr-head"><span id="aoDrT"></span><button type="button" class="ao-dr-x" data-ao-close aria-label="Fermer">&times;</button></div>
        <div class="ao-dr-f" id="aoDrF"></div>   <!-- D-052 : actions en haut de la fenêtre, visibles sans défiler -->
        <div class="ao-dr-b" id="aoDrB"></div>
    </aside>
</div>
<script>
// Fenêtre de l'offre (19/12/2026) : même contenu que la page des offres des utilisateurs (logo, faits, description complète),
// avec les actions de l'administration. Délégation sur le document : la liste peut être rechargée en direct (D-009).
(function () {
  var ov = document.getElementById('aoOv'); document.body.appendChild(ov);   // hors du contenu : un parent transformé fausserait position:fixed
  var T = document.getElementById('aoDrT'), B = document.getElementById('aoDrB'), F = document.getElementById('aoDrF');
  var COLS = ['#1f4fff', '#2f5bd8', '#173dff', '#3b6cf6', '#1e40af', '#2563eb', '#1d4ed8', '#3451b2'];
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function data() { try { return JSON.parse(document.getElementById('offersJson').textContent || '[]'); } catch (e) { return []; } }
  function logo(v) {
    var name = (v.employeur || v.titre || '?').trim(), col = COLS[(name.charCodeAt(0) || 0) % COLS.length], ch = esc(name.charAt(0).toUpperCase());
    if (!v.logo) { return '<span class="ao-logo" style="background:' + col + '">' + ch + '</span>'; }
    return '<span class="ao-logo ao-logo--img" data-l="' + ch + '" data-c="' + col + '"><img src="' + esc(v.logo) + '" alt="" referrerpolicy="no-referrer" onerror="var p=this.parentNode;p.className=\'ao-logo\';p.style.background=p.getAttribute(\'data-c\');p.textContent=p.getAttribute(\'data-l\')"></span>';
  }
  function host(u) { try { return new URL(u).hostname.replace(/^www\./, ''); } catch (e) { return ''; } }
  function fr(d) { if (!d) { return ''; } var m = String(d).match(/^(\d{4})-(\d{2})-(\d{2})/); return m ? m[3] + '/' + m[2] + '/' + m[1] : String(d); }
  function desc(t) { return String(t).split(/\n{2,}/).map(function (p) { return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>'; }).join(''); }
  function open(id) {
    var o = data().filter(function (x) { return x.id === id; })[0]; if (!o) { return; }
    var v = o.vue || { titre: o.titre, employeur: o.employeur, lieu: o.lieu, description: o.description, lien: o.lien_source, infos: {} }, f = v.infos || {}, rows = [];
    function row(k, val) { if (val) { rows.push('<div class="ao-fact"><dt>' + k + '</dt><dd>' + val + '</dd></div>'); } }
    row('Source', esc(v.reseau || host(v.lien)));
    row(v.reseau ? 'Publié par' : 'Entreprise', esc(v.employeur && v.employeur !== v.reseau ? v.employeur : ''));
    row('Lieu', esc([v.lieu, v.pays].filter(function (x, i, a) { return x && a.indexOf(x) === i; }).join(', ')));
    row('Contrat', esc(v.contrat || f.contrat || ''));
    row('Publiée le', esc(fr(v.publie)));
    row('Date limite', esc(fr(o.date_limite) || f.limite || ''));
    row('Salaire', esc(f.salaire || ''));
    row('E-mail', (f.emails || []).map(function (m) { return '<a href="mailto:' + esc(m) + '">' + esc(m) + '</a>'; }).join('<br>'));
    row('Téléphone', (f.tels || []).map(function (t) { return '<a href="tel:' + esc(t.replace(/[^\d+]/g, '')) + '">' + esc(t) + '</a>'; }).join('<br>'));
    row('Domaine', esc(v.domaine || o.domaine || ''));
    row('État', o.etat === 'actif' ? 'Active' : (o.etat === 'masque' ? 'Masquée' : 'Expirée'));
    row('Intérêt', o.clics + ' clic(s) · ' + o.enreg + ' enregistrement(s)');
    T.textContent = v.titre || o.titre;
    B.innerHTML = '<div class="ao-dr-top">' + logo(v) + '<div><h2>' + esc(v.titre || o.titre) + '</h2><p>' + esc(v.employeur || '') + '</p></div></div>'
      + '<dl class="ao-facts">' + rows.join('') + '</dl><h3 class="ao-dr-sub">Description</h3>'
      + '<div class="ao-desc-full" id="aoDesc">' + desc(v.description || o.description || 'Pas de description enregistrée.') + '</div>';
    F.innerHTML = (v.lien ? '<a class="btn-main" href="' + esc(v.lien) + '" target="_blank" rel="noopener noreferrer nofollow">Voir l’offre</a>' : '')
      + '<button type="button" class="btn-ghost" data-ao-act="edit">Modifier</button>'
      + (o.etat !== 'expire' ? '<button type="button" class="btn-ghost" data-ao-act="toggle">' + (o.etat === 'actif' ? 'Masquer' : 'Afficher') + '</button>' : '')
      + '<span class="sp"></span><button type="button" class="btn-ghost danger" data-ao-act="delete">Supprimer</button>';
    F.setAttribute('data-id', String(o.id)); F.setAttribute('data-etat', o.etat);
    ov.hidden = false; document.body.style.overflow = 'hidden'; void ov.offsetWidth; ov.classList.add('open');
    // seul un extrait est connu : le texte complet est lu sur la page d'origine (même service que côté utilisateur)
    if ((v.description || '').length < 700 && v.lien && !/(linkedin|facebook)\.com/i.test(v.lien)) {
      fetch('/api/utilisateur/offres/detail/' + o.id, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
        var t = d && d.offer && d.offer.description; var el = document.getElementById('aoDesc');
        if (el && t && t.length > (v.description || '').length && F.getAttribute('data-id') === String(o.id)) { el.innerHTML = desc(t); }
      }).catch(function () {});
    }
  }
  function close() { ov.classList.remove('open'); document.body.style.overflow = ''; setTimeout(function () { if (!ov.classList.contains('open')) { ov.hidden = true; } }, 200); }
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-ao-close]') || e.target === ov) { close(); return; }
    var act = e.target.closest('[data-ao-act]');
    if (act) {
      var id = +F.getAttribute('data-id'), a = act.getAttribute('data-ao-act'); close();
      if (a === 'edit') { openOffer(id); } else if (a === 'toggle') { toggleOfferStatus(id, F.getAttribute('data-etat') === 'actif' ? 'masque' : 'actif'); } else if (a === 'delete') { deleteOffer(id); }
      return;
    }
    var card = e.target.closest('[data-ao-open]');
    if (card && !e.target.closest('a,button,input,select,label')) { open(+card.getAttribute('data-ao-open')); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !ov.hidden) { close(); return; }
    var card = e.target.closest && e.target.closest('[data-ao-open]');
    if (card && e.key === 'Enter' && e.target === card) { open(+card.getAttribute('data-ao-open')); }
  });
})();
</script>
<script type="application/json" id="offersJson"><?= $offersJson ?></script>
<script type="application/json" id="sourcesJson"><?= $sourcesJson ?></script>
</div>

</div><!-- /content -->
</div><!-- /main -->

<!-- ═════════ MODAL OFFRE ═════════ -->
<div class="fm-overlay" id="offerModal">
  <div class="fm-box">
    <div class="fm-head"><h3 id="offerModalTitle">Ajouter une offre</h3><button type="button" class="fm-close" onclick="closeFm('offerModal')" aria-label="Fermer">&times;</button></div>
    <div class="fm-body">
      <input type="hidden" id="of_id" value="0">
      <div class="form-grid">
        <div class="form-group full"><label>Titre du poste *</label><input type="text" id="of_titre" maxlength="255" placeholder="Ex : Développeur web PHP"></div>
        <div class="form-group"><label>Employeur</label><input type="text" id="of_employeur" maxlength="255" placeholder="Ex : Société XYZ"></div>
        <div class="form-group"><label>Lieu</label><input type="text" id="of_lieu" maxlength="255" placeholder="Ex : Cotonou"></div>
        <div class="form-group"><label>Type de contrat</label>
          <select id="of_contrat"><option value="">Non précisé</option><?php foreach (JOBS_CONTRATS as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Domaine</label><input type="text" id="of_domaine" maxlength="120" placeholder="Ex : Informatique, Finance, Santé…"></div>
        <div class="form-group"><label>Niveau d'études demandé</label>
          <select id="of_niveau"><option value="">Non précisé</option><?php foreach (JOBS_NIVEAUX as $k => $v): ?><option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Expérience minimale (années)</label><input type="number" id="of_xp" min="0" max="40" placeholder="Vide = non précisé, 0 = débutant accepté"></div>
        <div class="form-group full"><label>Compétences demandées</label><input type="text" id="of_comp" placeholder="PHP, MySQL, Laravel"><div class="form-hint">Séparées par des virgules. Elles servent au calcul de correspondance avec les profils.</div></div>
        <div class="form-group full"><label>Langues exigées</label><input type="text" id="of_langues" placeholder="Français, Anglais"><div class="form-hint">Une offre qui exige une langue absente du profil n'est pas proposée à l'utilisateur.</div></div>
        <div class="form-group full"><label>Description courte</label><textarea id="of_desc" maxlength="5000" placeholder="Missions principales, profil recherché…"></textarea></div>
        <div class="form-group full"><label>Lien pour postuler (page officielle de l'offre)</label><input type="url" id="of_lien" placeholder="https://…"><div class="form-hint">L'utilisateur postule sur le site d'origine : ce lien s'ouvre dans un nouvel onglet.</div></div>
        <div class="form-group"><label>Date de publication</label><input type="date" id="of_dpub"></div>
        <div class="form-group"><label>Date limite</label><input type="date" id="of_dlim"></div>
        <div class="form-group"><label class="check-line"><input type="checkbox" id="of_tele"> Télétravail possible</label></div>
        <div class="form-group"><label class="check-line"><input type="checkbox" id="of_masque"> Masquer cette offre</label></div>
      </div>
    </div>
    <div class="fm-foot">
      <button type="button" class="btn-ghost" onclick="closeFm('offerModal')">Annuler</button>
      <button type="button" class="btn-main" id="offerSaveBtn" onclick="saveOffer()">Enregistrer</button>
    </div>
  </div>
</div>

<!-- ═════════ MODAL SOURCE ═════════ -->
<div class="fm-overlay" id="sourceModal">
  <div class="fm-box" style="max-width:560px">
    <div class="fm-head"><h3 id="sourceModalTitle">Ajouter une source</h3><button type="button" class="fm-close" onclick="closeFm('sourceModal')" aria-label="Fermer">&times;</button></div>
    <div class="fm-body">
      <input type="hidden" id="sr_id" value="0">
      <div class="form-group"><label>Nom de la source *</label><input type="text" id="sr_nom" maxlength="150" placeholder="Ex : ANPE Bénin — offres"></div>
      <div class="form-group"><label>Adresse (URL) *</label><input type="url" id="sr_url" placeholder="https://…"><div class="form-hint">Pour la lecture automatique : l'adresse de la page qui liste les offres, ou celle d'un flux RSS.</div></div>
      <div class="form-group"><label>Type</label>
        <select id="sr_type" onchange="srTypeChange()">
          <option value="lien">Lien à consulter (affiché aux utilisateurs)</option>
          <option value="rss">Lecture automatique (flux RSS ou page web)</option>
        </select></div>
      <div class="form-group" id="sr_freq_wrap" style="display:none"><label>Vérifier toutes les (heures)</label><input type="number" id="sr_freq" min="1" max="168" value="12"></div>
      <div class="form-group"><label class="check-line"><input type="checkbox" id="sr_actif" checked> Source active</label></div>
    </div>
    <div class="fm-foot">
      <button type="button" class="btn-ghost" onclick="closeFm('sourceModal')">Annuler</button>
      <button type="button" class="btn-main" id="sourceSaveBtn" onclick="saveSource()">Enregistrer</button>
    </div>
  </div>
</div>

<?php adminFooterScripts(); ?>
<script>
function readJsonTag(id){ try { var v = JSON.parse(document.getElementById(id).textContent); return Array.isArray(v) ? v : []; } catch(e){ return []; } }
let OFFERS  = readJsonTag('offersJson');
let SOURCES = readJsonTag('sourcesJson');
const API = BASE_PATH + '/api/admin/offres-emploi/';

// Mise à jour en direct : plus de rechargement de page
function liveRefresh(){ if (window.PH_LIVE) { PH_LIVE.broadcast({kind:'offres'}); return PH_LIVE.refresh(); } location.reload(); }
document.addEventListener('live:updated', function(){
  OFFERS  = readJsonTag('offersJson');
  SOURCES = readJsonTag('sourcesJson');
  if (typeof filterOffers === 'function') filterOffers();
});
// Lecture automatique des sources à la bonne fréquence (sans cron, sans bouton) + actualisation de l'écran
if (window.PH_LIVE) PH_LIVE.watch({url: BASE_PATH + '/api/offres-emploi/live?admin=1', every: 8, importEvery: 60});

function switchTab(t){
  ['offres','detecteur'].forEach(function(k){
    document.getElementById('pane-'+k).classList.toggle('active', k===t);
    document.getElementById('tabBtn-'+k).classList.toggle('active', k===t);
  });
  try{ history.replaceState(null,'','#'+t); }catch(e){}
  if (t === 'detecteur') detCharger();
}
if (location.hash === '#detecteur') switchTab('detecteur');

// ── Onglet Détecteur (lot 6) : rendu côté navigateur, textes échappés, aucune valeur secrète reçue ──
function detEsc(s){ return (s == null ? '' : String(s)).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
const DET_ETATS = {deconnecte:'Déconnecté', qr:'En attente du scan du code QR', connecte:'Connecté', reconnexion:'Reconnexion…', bloque:'Bloqué par WhatsApp', erreur:'Erreur'};
const DET_SECRETS = {pont_secret:'Secret du pont (code QR)', cloud_jeton_verification:'Jeton de vérification du webhook Cloud', cloud_secret_app:'Secret de l\u2019application Meta (Cloud)', cloud_jeton_acces:'Jeton d\u2019acc\u00e8s Cloud (t\u00e9l\u00e9chargement des images et PDF)'};
// sous-onglets (§ 14.1) : « accueil » = tableau de bord, à vérifier et WhatsApp ; les autres sont rendus par detSection()
var DET_VUE = 'accueil', DET_FILTRES = {};
var DET_VUES = [['accueil','Tableau de bord'],['cles','Clés API'],['reglages','Réglages'],['sources','Sources'],['formules','Formules'],['chercheurs','Chercheurs'],['chasses','Chasses'],['eclaireur','Éclaireur'],['catalogue','Catalogue']];
function detNav(){
  return '<div class="det-nav" role="tablist" aria-label="Sections du détecteur">' + DET_VUES.map(function(v){
    return '<button type="button" role="tab" aria-selected="' + (v[0] === DET_VUE) + '" class="tab-btn' + (v[0] === DET_VUE ? ' active' : '') + '" onclick="detVue(\'' + v[0] + '\')">' + v[1] + '</button>';
  }).join('') + '</div>';
}
function detVue(v){ DET_VUE = v; DET_FILTRES = {}; detCharger(); }
async function detCharger(){
  if (!DET_VUE) { DET_VUE = 'accueil'; DET_FILTRES = {}; }   // page rouverte sur #detecteur : appelé avant la déclaration des variables (« Section inconnue »)
  if (DET_VUE !== 'accueil') return detSection();
  const j = await post('detecteur', {});
  const el = document.getElementById('detBody');
  if (!j || !j.success) { el.innerHTML = '<div class="card"><div class="card-sub">' + detEsc((j && j.message) || 'Chargement impossible.') + '</div></div>'; return; }
  const d = j.donnees, t = d.tableau, w = d.whatsapp;
  let h = '<div class="card"><div class="card-header"><div style="flex:1"><div class="card-title">Aujourd\u2019hui</div></div></div><div class="stats-row">'
    + [['Chasses', t.chasses_jour], ['Offres nouvelles', t.offres_nouvelles_jour], ['Alertes envoyées', t.alertes_jour], ['Offres déposées', t.depots_jour], ['À vérifier', t.a_verifier], ['Appels Google', t.serp_jour], ['Appels IA', t.ia_jour]]
      .map(function(x){ return '<div class="stat-mini"><div><div style="font-size:1.25rem;font-weight:600">' + detEsc(x[1]) + '</div><div style="font-size:12px;color:var(--text-3)">' + x[0] + '</div></div></div>'; }).join('')
    + '</div>' + (t.recherches.length ? '<div class="card-sub" style="margin-top:10px">Recherches les plus fréquentes (7 jours) : ' + t.recherches.map(function(r){ return detEsc(r.requete) + ' (' + detEsc(r.pays) + ', ' + r.n + ')'; }).join(' · ') + '</div>' : '') + '</div>';
  h += '<div class="card"><div class="card-header"><div style="flex:1"><div class="card-title">À vérifier (' + d.a_verifier.length + ')</div><div class="card-sub">Offres déposées par des recruteurs ou reçues par WhatsApp que l\u2019anti-arnaque ou le pays deviné envoient en relecture.</div></div></div>'
    + (d.a_verifier.length ? d.a_verifier.map(function(o){
        return '<div style="border-top:1px solid var(--border);padding:12px 0"><b>' + detEsc(o.titre) + '</b> · ' + detEsc(o.employeur || '') + ' · ' + detEsc(o.lieu || '') + ' ' + detEsc(o.pays || '')
          + ' <span style="font-size:12px;color:var(--text-3)">(' + detEsc(o.canal || '') + (o.arnaque != null ? ', risque ' + o.arnaque + '/100' : '') + ')</span>'
          + '<div style="font-size:13px;color:var(--text-2);white-space:pre-line;margin:6px 0">' + detEsc(o.extrait) + '</div>'
          + '<button type="button" class="btn-main" onclick="detDecider(' + o.id + ',\'publier\')">Publier</button> <button type="button" class="tab-btn" onclick="detDecider(' + o.id + ',\'rejeter\')">Rejeter</button></div>';
      }).join('') : '<div class="card-sub">Rien à vérifier.</div>') + '</div>';
  if (w.pret) {
    const etatCls = w.etat === 'connecte' ? 'ok' : (w.etat === 'bloque' || w.etat === 'erreur' ? 'ko' : '');
    h += '<div class="card"><div class="card-header"><div style="flex:1"><div class="card-title">WhatsApp de l\u2019administrateur</div><div class="card-sub">Un numéro dédié qui reçoit seulement les offres que vous y transférez : aucune réponse, aucun envoi, aucun groupe lu.</div></div></div><div class="det-body">'
      + '<div class="wa-etat"><span class="wa-pastille ' + etatCls + '"></span><b>' + detEsc(DET_ETATS[w.etat] || w.etat) + '</b>' + (w.numero ? '<span>' + detEsc(w.numero) + '</span>' : '') + (w.dernier_message_le ? '<span>dernier message ' + detEsc(detVal(w.dernier_message_le)) + '</span>' : '')
      + (w.etat !== 'deconnecte' ? '<button type="button" class="btn-ghost" onclick="detDeconnecter()">Déconnecter</button>' : '') + '</div>'
      + (w.erreur ? '<p class="wa-erreur">' + detEsc(w.erreur) + '</p>' : '')
      + (w.qr && /^data:image\/png;base64,[A-Za-z0-9+\/]+={0,2}$/.test(w.qr) ? '<div class="wa-qr"><img src="' + w.qr + '" alt="Code QR à scanner avec WhatsApp" width="220" height="220"><div class="card-sub">Sur le téléphone : WhatsApp → Appareils connectés → Connecter un appareil, puis scanner ce code (il change toutes les 20 s).</div></div>' : '')
      + '<div class="wa-titre">Passerelle</div><div class="wa-choix">'
      + '<label class="wa-opt"><input type="radio" name="detPas" value="qr"' + (w.passerelle === 'qr' ? ' checked' : '') + ' onchange="detPasserelle(this.value)"><span><b>Code QR</b><small>Pont <code>whatsapp-pont/</code> sur un serveur Node</small></span></label>'
      + '<label class="wa-opt"><input type="radio" name="detPas" value="cloud"' + (w.passerelle === 'cloud' ? ' checked' : '') + ' onchange="detPasserelle(this.value)"><span><b>API officielle WhatsApp Cloud</b><small>Compte Meta for Developers</small></span></label></div>'
      + (w.passerelle === 'cloud' ? '<p class="card-sub">Adresse du webhook à déclarer chez Meta : <code>' + detEsc(w.webhook) + '</code></p>' : '')
      + '<div class="wa-titre">Secrets</div><div class="wa-secrets">' + Object.keys(DET_SECRETS).map(function(k){
          return '<div class="wa-secret"><label for="detS-' + k + '">' + DET_SECRETS[k] + ' <em class="' + (w.secrets[k] ? 'ok' : '') + '">' + (w.secrets[k] ? 'défini' : 'non défini') + '</em></label>'
            + '<div class="det-inline"><input type="password" id="detS-' + k + '" autocomplete="new-password" placeholder="Nouvelle valeur"><button type="button" class="btn-ghost" onclick="detSecret(\'' + k + '\')">Enregistrer</button></div></div>'; }).join('') + '</div>'
      + '<div class="wa-titre">Expéditeurs autorisés</div><div class="card-sub">Seuls ces numéros sont lus ; les autres messages sont ignorés sans réponse. Les numéros sont stockés hachés.</div>'
      + (w.expediteurs.length ? '<div class="wa-liste">' + w.expediteurs.map(function(x){ return '<div class="wa-ligne"><span><b>' + detEsc(x.numero_masque) + '</b> ' + detEsc(x.libelle || '') + '</span><span class="wa-etat-txt">' + (x.actif ? 'actif' : 'désactivé') + '</span>'
          + '<button type="button" class="btn-ghost" onclick="detExpActif(' + x.id + ',' + (x.actif ? 0 : 1) + ')">' + (x.actif ? 'Désactiver' : 'Réactiver') + '</button></div>'; }).join('') + '</div>' : '')
      + '<div class="det-form" style="margin-top:10px"><label class="det-champ"><span>Numéro</span><input type="tel" id="detNum" placeholder="+229 …"></label><label class="det-champ"><span>Nom (facultatif)</span><input type="text" id="detLib" maxlength="80"></label><button type="button" class="btn-main det-ok" onclick="detExpAjouter()">Autoriser</button></div>'
      + '<div class="wa-titre">Messages reçus</div>'
      + (w.messages.length ? '<div class="wa-liste">' + w.messages.map(function(m){ return '<div class="wa-ligne"><span>' + detEsc(detVal(m.recu_le)) + ' · ' + detEsc(m.type) + ' · <b>' + detEsc(m.statut) + '</b>' + (m.motif ? ' (' + detEsc(m.motif) + ')' : '')
          + (m.statut === 'traite' ? ' · ' + m.offres_creees + ' créée(s), ' + m.offres_fusionnees + ' fusionnée(s), ' + m.offres_a_verifier + ' à vérifier' : '') + '</span></div>'; }).join('') + '</div>' : '<div class="card-sub">Aucun message reçu.</div>')
      + '</div></div>';
  }
  el.innerHTML = detNav() + h;
}
async function detSection(){
  const el = document.getElementById('detBody');
  const j = await post('detSection', {nom: DET_VUE, filtres: JSON.stringify(DET_FILTRES)});
  if (!j || !j.success) { el.innerHTML = detNav() + '<div class="card"><div class="card-sub">' + detEsc((j && j.message) || 'Chargement impossible.') + '</div></div>'; return; }
  const s = j.section;
  window.DET_LIGNES = s.lignes;
  let h = '<div class="card"><div class="card-header"><div style="flex:1"><div class="card-title">' + detEsc(s.titre) + '</div><div class="card-sub">' + detEsc(s.aide) + '</div></div></div><div class="det-body">';
  (s.liens || []).forEach(function(l){ h += '<p class="det-liens"><a class="btn-main" href="' + detEsc(BASE_PATH + l.url) + '">' + detEsc(l.libelle) + '</a></p>'; });
  // filtres : libellé en français, liste des valeurs connues (ou présentes dans le tableau), saisie libre pour le pays
  if (s.filtres) {
    h += '<div class="det-form det-filtres">' + s.filtres.map(function(k){
      const choix = detChoix(k, s.lignes), lib = DET_NOMS[k] || k, cur = DET_FILTRES[k] || '';
      if (choix.length) return '<label class="det-champ"><span>' + detEsc(lib) + '</span><select id="detF-' + k + '"><option value="">Tous</option>' + choix.map(function(v){ return '<option value="' + detEsc(v) + '"' + (v === cur ? ' selected' : '') + '>' + detEsc(detVal(v)) + '</option>'; }).join('') + '</select></label>';
      return '<label class="det-champ"><span>' + detEsc(lib) + '</span><input type="text" id="detF-' + k + '" placeholder="' + (k === 'pays' ? 'BJ, TG, SN…' : 'Tous') + '" value="' + detEsc(cur) + '" maxlength="20"></label>';
    }).join('') + '<button type="button" class="btn-ghost det-ok" onclick="detFiltrer()">Filtrer</button>' + (Object.keys(DET_FILTRES).length ? '<button type="button" class="btn-ghost det-ok" onclick="DET_FILTRES={};detSection()">Effacer</button>' : '') + '</div>';
  }
  // formulaire d'ajout : un champ à choix quand le libellé donne la liste « (a, b, c) »
  if (s.formulaire && s.formulaire.champs.length) {
    h += '<div class="det-form det-ajout">' + s.formulaire.champs.map(function(c){
      const m = /\(([^)]*)\)\s*$/.exec(c[1]), lib = c[1].replace(/\s*\([^)]*\)\s*$/, '');
      let liste = m ? m[1].split(',').map(function(x){ return x.trim(); }).filter(Boolean) : [];
      if (liste.length < 2 || !liste.every(function(x){ return /^[a-z0-9_]+$/.test(x); })) liste = [];   // seulement une vraie liste de valeurs (emploi, stage, bourse)
      if (liste.length) return '<label class="det-champ"><span>' + detEsc(lib) + '</span><select id="detA-' + c[0] + '">' + liste.map(function(v){ return '<option value="' + detEsc(v) + '">' + detEsc(detVal(v)) + '</option>'; }).join('') + '</select></label>';
      return '<label class="det-champ det-champ--large"><span>' + detEsc(lib) + '</span><input type="text" id="detA-' + c[0] + '" placeholder="' + detEsc(m ? m[1] : '') + '"></label>';
    }).join('') + '<button type="button" class="btn-main det-ok" onclick="detAjouter()">' + detEsc(s.formulaire.bouton) + '</button></div>';
  }
  h += '<div class="det-table-wrap"><table class="det-table"><thead><tr>' + s.colonnes.map(function(c){ return '<th>' + detEsc(c[1]) + '</th>'; }).join('') + '<th class="det-act-h"></th></tr></thead><tbody>';
  if (!s.lignes.length) h += '<tr><td colspan="' + (s.colonnes.length + 1) + '" class="card-sub">Rien à afficher pour le moment.</td></tr>';
  s.lignes.forEach(function(l, i){
    h += '<tr>' + s.colonnes.map(function(c){
      if (c[0] === 'valeur' && l._modifiable) return '<td><div class="det-inline"><input type="text" id="detR-' + i + '" value="' + detEsc(l.valeur) + '"><button type="button" class="btn-ghost" onclick="detReglage(' + i + ')">Enregistrer</button></div></td>';
      if (c[0] === 'cle' && DET_REGLAGES[l.cle]) return '<td><div class="det-reg">' + detEsc(DET_REGLAGES[l.cle][0]) + '</div><div class="det-reg-aide">' + detEsc(DET_REGLAGES[l.cle][1]) + ' <code>' + detEsc(l.cle) + '</code></div></td>';
      return '<td>' + detEsc(detVal(l[c[0]])) + '</td>';
    }).join('') + '<td class="det-act">' + (l._actions || []).map(function(a, k){
      if (a.demande) return '<div class="det-inline">' + Object.keys(a.demande).map(function(d){ return '<input type="text" id="detD-' + i + '-' + d + '" placeholder="' + detEsc(a.demande[d]) + '" title="' + detEsc(a.demande[d]) + '">'; }).join('') + '<button type="button" class="btn-ghost" onclick="detLigne(' + i + ',' + k + ')">' + detEsc(a.libelle) + '</button></div>';
      return '<button type="button" class="btn-ghost" onclick="detLigne(' + i + ',' + k + ')">' + detEsc(a.libelle) + '</button>';
    }).join('') + '</td></tr>';
  });
  el.innerHTML = detNav() + h + '</tbody></table></div></div></div>';
}
// Libellés en français des valeurs techniques (affichage seulement : la valeur envoyée au serveur ne change pas)
const DET_NOMS = {canal:'Canal', pays:'Pays', service:'Service', statut:'Statut', chercheur:'Chercheur', origine:'Origine'};
const DET_VALEURS = {decouverte:'Découverte', depart:'Liste de départ', admin:'Administrateur', eclaireur:'Éclaireur IA', candidat:'À vérifier', actif:'Active', active:'Active', pause:'En pause', rejete:'Rejetée', rejetee:'Rejetée', coupe:'Coupé',
  terminee:'Terminée', en_cours:'En cours', attente:'En attente', erreur:'Erreur', delai:'Délai dépassé', duree:'Durée maximale atteinte', fini:'Tout fouillé', objectif:'Objectif atteint', budget:'Budget épuisé', admin_valide:'Validée par l’administrateur', observee:'Observée', emploi:'Emploi', stage:'Stage', bourse:'Bourse', tout:'Tout', web:'Site web', facebook:'Facebook', telegram:'Telegram', linkedin:'LinkedIn',
  whatsapp:'WhatsApp', instagram:'Instagram', tiktok:'TikTok', x:'X', ats:'Page carrières', reliefweb:'ReliefWeb', google:'Google', inactive:'Inactive', oui:'Oui', non:'Non', base:'De base', apprise:'Apprise', google_jobs:'Google Jobs', google_web:'Google', sites:'Sites du pays', lecture:'Lecture directe', ia:'IA'};
function detVal(v){
  if (v == null) return ''; const k = String(v);
  if (Object.prototype.hasOwnProperty.call(DET_VALEURS, k)) return DET_VALEURS[k];
  let m = /^([a-z_]+) \(([a-z_]+)\)$/.exec(k);   // « terminee (duree) »
  if (m) return detVal(m[1]) + ' (' + detVal(m[2]).toLowerCase() + ')';
  m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}:\d{2})/.exec(k);   // date et heure : 19/12 19:03
  if (m) return m[3] + '/' + m[2] + ' ' + m[4];
  return k;
}
const DET_CHOIX = {statut:['actif','candidat','pause','rejete'], service:['emploi','stage','bourse']};
function detChoix(k, lignes){
  const vus = {}; (DET_CHOIX[k] || []).forEach(function(v){ vus[v] = 1; });
  if (k !== 'pays') (lignes || []).forEach(function(l){ if (l[k] != null && l[k] !== '' && String(l[k]).length <= 20) vus[String(l[k])] = 1; });
  return k === 'pays' ? [] : Object.keys(vus).sort();
}
const DET_REGLAGES = {
  cache_heures:['Réutiliser une chasse identique (heures)','Une même recherche ne relance pas les appels payants pendant ce délai ; refaite, elle va un palier plus loin.'],
  chasse_duree_max_s:['Durée maximale d’une chasse (secondes)',''], chasse_objectif_offres:['Offres visées par chasse','La chasse s’arrête quand ce nombre de bonnes offres est atteint.'],
  serp_par_chasse:['Appels Google par chasse',''], serp_par_palier_suivant:['Appels Google en plus par palier',''], serp_par_utilisateur_jour:['Appels Google par utilisateur et par jour',''],
  serp_global_jour:['Appels Google par jour (tout le site)','Plafond de sécurité des dépenses.'], ia_par_chasse:['Appels IA par chasse',''], ia_global_jour:['Appels IA par jour (tout le site)',''],
  exploration_part:['Part d’exploration','Part du budget gardée pour essayer de nouvelles sources (0,2 = 20 %).'], visiteur_recherches_ip_jour:['Recherches par jour d’un visiteur sans compte',''],
  paliers_max:['Paliers de recherche','Nombre de fois qu’une recherche peut aller plus loin (synonymes, pays entier, autres réseaux).'], note_minimale_affichage:['Note minimale pour afficher une offre','Sur 100.'],
  duree_vie_offre_jours:['Durée de vie d’une offre sans date limite (jours)',''], cache_requetes_heures:['Réutiliser une même requête Google (heures)',''], historique_max_par_utilisateur:['Recherches gardées par utilisateur',''],
  telegram_max_canaux:['Chaînes Telegram lues par chasse',''], lecture_directe_max:['Sites lus directement par chasse',''], liste_decouverte_max:['Pages de liste cherchées par chasse',''],
  liste_reessai_jours:['Nouvel essai de page de liste (jours)',''], lecture_offres_par_source:['Offres lues par source et par chasse',''], lecture_delai_ms:['Délai entre deux lectures d’un même site (ms)',''],
  lecture_timeout_s:['Attente maximale d’une page (secondes)',''], lecture_duree_max_s:['Temps de lecture gratuite par chasse (secondes)',''], ats_max_par_chasse:['Pages carrières lues par chasse',''],
  recolte_max_par_chasse:['Nouvelles sources notées par chasse',''], verification_max_par_chasse:['Sources vérifiées par chasse',''], rejet_jours:['Mise à l’écart d’une source rejetée (jours)',''],
  reexamen_jours:['Nouvel essai d’une source en pause (jours)',''], solde_relecture_minutes:['Relecture du solde de la clé Google (minutes)',''], whatsapp_pays_defaut:['Pays par défaut des offres WhatsApp','Code pays, ex. BJ.'],
  whatsapp_pont_ips:['Adresses autorisées du pont WhatsApp','Séparées par des virgules.'], reliefweb_appname:['Nom d’application ReliefWeb','Vide = ReliefWeb non lu.']
};
async function detAgir(quoi, params){ const j = await post('detAgir', {quoi: quoi, params: JSON.stringify(params)}); showToast(j.message, j.success ? 'success' : 'error'); detCharger(); }
function detLigne(i, k){
  const a = DET_LIGNES[i]._actions[k], p = Object.assign({}, a);
  delete p.action; delete p.libelle; delete p.demande;
  if (a.demande) Object.keys(a.demande).forEach(function(d){ p[d] = document.getElementById('detD-' + i + '-' + d).value; });
  detAgir(a.action, p);
}
function detReglage(i){ detAgir('reglage', {cle: DET_LIGNES[i].cle, valeur: document.getElementById('detR-' + i).value}); }
function detFiltrer(){ DET_FILTRES = {}; document.querySelectorAll('[id^="detF-"]').forEach(function(x){ if (x.value.trim()) DET_FILTRES[x.id.slice(5)] = x.value.trim(); }); detSection(); }
function detAjouter(){
  const p = {}; let action = '';
  document.querySelectorAll('[id^="detA-"]').forEach(function(x){ p[x.id.slice(5)] = x.value.trim(); });
  const actions = {sources:'sourceAjouter', formules:'formuleAjouter', catalogue:'catalogueReclasser'};
  action = actions[DET_VUE] || '';
  if (action) detAgir(action, p);
}
async function detAction(action, data){ const j = await post(action, data); showToast(j.message, j.success ? 'success' : 'error'); detCharger(); return j; }
function detDecider(id, decision){ detAction('aVerifier', {id:id, decision:decision}); }
function detPasserelle(p){ detAction('waPasserelle', {passerelle:p}); }
function detSecret(k){ const i = document.getElementById('detS-' + k); detAction('waSecret', {nom:k, valeur:i.value}); i.value = ''; }
function detDeconnecter(){ detAction('waDeconnecter', {}); }
function detExpActif(id, actif){ detAction('waExpediteurActif', {id:id, actif:actif}); }
function detExpAjouter(){ detAction('waExpediteur', {numero:document.getElementById('detNum').value, libelle:document.getElementById('detLib').value}); }

function closeFm(id){ document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.fm-overlay').forEach(function(m){
  m.addEventListener('mousedown', function(e){ if(e.target===m) m.classList.remove('open'); });
});
document.addEventListener('keydown', function(e){ if(e.key==='Escape') document.querySelectorAll('.fm-overlay.open').forEach(function(m){ m.classList.remove('open'); }); });

async function post(action, data){
  const fd = new FormData();
  Object.keys(data).forEach(function(k){ fd.append(k, data[k]); });
  let r;
  try { r = await fetch(API + action, { method:'POST', body: fd, credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'} }); }
  catch(e){ return {success:false, message:'Connexion impossible au serveur. Vérifiez votre réseau.'}; }
  let j; try { j = await r.json(); } catch(e){ j = null; }
  if (!j || typeof j.message !== 'string') {
    if (r.status === 419) return {success:false, message:'Session expirée : rechargez la page puis réessayez.'};
    if (r.status === 401 || r.status === 403) return {success:false, message:'Accès refusé (code ' + r.status + ').'};
    return {success:false, message:'Réponse invalide du serveur (code ' + r.status + ').'};
  }
  return j;
}

// ── Filtre offres ──
function normTxt(s){ return (s||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''); }
function filterOffers(){
  const q = normTxt(document.getElementById('offSearch').value.trim());
  const f = document.getElementById('offFilter').value;
  const p = (document.getElementById('offPays') || {}).value || '';
  let shown = 0;
  document.querySelectorAll('#offList .job-row').forEach(function(r){
    const ok = (!q || (r.dataset.search||'').indexOf(q) !== -1) && (!f || r.dataset.statut === f) && (!p || r.dataset.pays === p);
    r.style.display = ok ? '' : 'none';
    if (ok) shown++;
  });
  document.getElementById('offNoResult').style.display = (shown===0 && OFFERS.length) ? 'block' : 'none';
}

// ── Offres ──
function openOffer(id){
  const o = OFFERS.find(function(x){ return x.id===id; }) || {id:0,titre:'',employeur:'',lieu:'',type_contrat:'',domaine:'',niveau_etudes:'',experience_min:'',competences:'',langues:'',description:'',lien_source:'',teletravail:0,date_publication:'',date_limite:'',statut:'actif'};
  document.getElementById('offerModalTitle').textContent = id ? 'Modifier l\'offre' : 'Ajouter une offre';
  document.getElementById('of_id').value = o.id;
  document.getElementById('of_titre').value = o.titre||'';
  document.getElementById('of_employeur').value = o.employeur||'';
  document.getElementById('of_lieu').value = o.lieu||'';
  document.getElementById('of_contrat').value = o.type_contrat||'';
  document.getElementById('of_domaine').value = o.domaine||'';
  document.getElementById('of_niveau').value = (o.niveau_etudes===''||o.niveau_etudes===null)?'':String(o.niveau_etudes);
  document.getElementById('of_xp').value = (o.experience_min===''||o.experience_min===null)?'':o.experience_min;
  document.getElementById('of_comp').value = o.competences||'';
  document.getElementById('of_langues').value = o.langues||'';
  document.getElementById('of_desc').value = o.description||'';
  document.getElementById('of_lien').value = o.lien_source||'';
  document.getElementById('of_dpub').value = o.date_publication||'';
  document.getElementById('of_dlim').value = o.date_limite||'';
  document.getElementById('of_tele').checked = !!o.teletravail;
  document.getElementById('of_masque').checked = o.statut==='masque';
  document.getElementById('offerModal').classList.add('open');
  setTimeout(function(){ document.getElementById('of_titre').focus(); }, 60);
}
async function saveOffer(){
  const btn = document.getElementById('offerSaveBtn');
  const titre = document.getElementById('of_titre').value.trim();
  if(!titre){ showToast('Le titre est obligatoire.','error'); return; }
  btn.disabled = true;
  const j = await post('offerSave', {
    id: document.getElementById('of_id').value,
    titre: titre,
    employeur: document.getElementById('of_employeur').value,
    lieu: document.getElementById('of_lieu').value,
    type_contrat: document.getElementById('of_contrat').value,
    domaine: document.getElementById('of_domaine').value,
    niveau_etudes: document.getElementById('of_niveau').value,
    experience_min: document.getElementById('of_xp').value,
    competences: document.getElementById('of_comp').value,
    langues: document.getElementById('of_langues').value,
    description: document.getElementById('of_desc').value,
    lien_source: document.getElementById('of_lien').value,
    date_publication: document.getElementById('of_dpub').value,
    date_limite: document.getElementById('of_dlim').value,
    teletravail: document.getElementById('of_tele').checked ? 1 : 0,
    statut: document.getElementById('of_masque').checked ? 'masque' : 'actif'
  });
  btn.disabled = false;
  showToast(j.message, j.success ? 'success' : 'error');
  if (j.success) { closeFm('offerModal'); liveRefresh(); }
}
async function toggleOfferStatus(id, statut){
  const j = await post('offerStatus', {id:id, statut:statut});
  showToast(j.message, j.success ? 'success' : 'error');
  if (j.success) liveRefresh();
}
async function deleteOffer(id){
  const ok = await customConfirm('Cette offre sera supprimée définitivement, ainsi que les enregistrements des utilisateurs liés à elle.', {title:'Supprimer l\'offre ?', okText:'Supprimer'});
  if(!ok) return;
  const j = await post('offerDelete', {id:id});
  showToast(j.message, j.success ? 'success' : 'error');
  if (j.success) liveRefresh();
}

// ── Sources ──
function srTypeChange(){ document.getElementById('sr_freq_wrap').style.display = document.getElementById('sr_type').value==='rss' ? 'block' : 'none'; }
function openSource(id){
  const s = SOURCES.find(function(x){ return x.id===id; }) || {id:0,nom:'',url:'',type:'rss',frequence_heures:12,actif:1};
  document.getElementById('sourceModalTitle').textContent = id ? 'Modifier la source' : 'Ajouter une source';
  document.getElementById('sr_id').value = s.id;
  document.getElementById('sr_nom').value = s.nom;
  document.getElementById('sr_url').value = s.url;
  document.getElementById('sr_type').value = s.type;
  document.getElementById('sr_freq').value = s.frequence_heures;
  document.getElementById('sr_actif').checked = !!s.actif;
  srTypeChange();
  document.getElementById('sourceModal').classList.add('open');
  setTimeout(function(){ document.getElementById('sr_nom').focus(); }, 60);
}
async function saveSource(){
  const btn = document.getElementById('sourceSaveBtn');
  btn.disabled = true;
  const j = await post('sourceSave', {
    id: document.getElementById('sr_id').value,
    nom: document.getElementById('sr_nom').value,
    url: document.getElementById('sr_url').value,
    type: document.getElementById('sr_type').value,
    frequence_heures: document.getElementById('sr_freq').value,
    actif: document.getElementById('sr_actif').checked ? 1 : 0
  });
  btn.disabled = false;
  showToast(j.message, j.success ? 'success' : 'error');
  if (j.success) { closeFm('sourceModal'); liveRefresh(); }
}
async function toggleSource(id){
  const j = await post('sourceToggle', {id:id});
  showToast(j.message, j.success ? 'success' : 'error');
  if (j.success) liveRefresh();
}
async function deleteSource(id){
  const ok = await customConfirm('La source sera supprimée. Les offres déjà importées restent dans la liste.', {title:'Supprimer la source ?', okText:'Supprimer'});
  if(!ok) return;
  const j = await post('sourceDelete', {id:id});
  showToast(j.message, j.success ? 'success' : 'error');
  if (j.success) liveRefresh();
}
async function importSource(id){
  const btn = document.getElementById('imp-'+id);
  if (btn){ btn.disabled = true; btn.textContent = 'Vérification…'; }
  const j = await post('sourceImport', {id:id});
  showToast(j.message, j.success ? 'success' : 'error');
  liveRefresh();
}
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
