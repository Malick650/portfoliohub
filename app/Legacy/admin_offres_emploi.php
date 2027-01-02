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
        'lien_source' => $o['lien_source'],
        'teletravail' => (int)$o['teletravail'], 'date_publication' => $o['date_publication'],
        'date_limite' => $o['date_limite'], 'statut' => $o['statut'] === 'masque' ? 'masque' : 'actif',
        // la description et la fiche complète sont lues à l'ouverture (offerRead) : la page passe de 3,4 Mo à quelques centaines de Ko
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
@media (min-width:861px){
}
@media (max-width:860px){
}

.card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;margin-bottom:1.5rem}
.card-header{padding:1rem 1.25rem;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:.625rem;flex-wrap:wrap}
.card-title{font-family:var(--font-display);font-size:1rem;font-style:italic;color:var(--text)}
.card-sub{font-size:.875rem;color:var(--text-3);margin-top:1px}
.card-body{padding:1.125rem 1.25rem}
.stats-row{grid-template-columns:repeat(4,1fr)}
.tabs{display:flex;gap:.375rem;margin-bottom:1.125rem;flex-wrap:wrap}
.tab-btn{padding:.625rem 1.125rem;border-radius:var(--radius-sm);border:1.5px solid var(--border);background:var(--surface);font-family:var(--font-body);font-size:.875rem;font-weight:600;color:var(--text-2);cursor:pointer}
.tab-btn.active{border-color:var(--accent);background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.tab-pane{display:none}.tab-pane.active{display:block}
.toolbar{display:flex;gap:.625rem;flex-wrap:wrap;align-items:center;margin-bottom:1rem}
.toolbar input[type=text],.toolbar select{padding:.5625rem .8125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);outline:none}
.toolbar input[type=text]{flex:1;min-width:11.25rem}
.btn-main{display:inline-flex;align-items:center;gap:.4375rem;padding:.625rem 1.125rem;background:var(--accent);color:#fff;border:none;border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer;box-shadow:0 1px 2px rgba(16,24,40,.08)}
.btn-main:hover{background:#3250d4}
.btn-main:disabled{opacity:.6;cursor:not-allowed}
.btn-main svg,.btn-ghost svg{width:.875rem;height:.875rem;stroke:currentColor;fill:none;stroke-width:2.4}
.btn-ghost{display:inline-flex;align-items:center;gap:.375rem;padding:.4375rem .75rem;background:var(--surface);color:var(--text-2);border:1.5px solid var(--border);border-radius:.5625rem;font-family:var(--font-body);font-size:.875rem;font-weight:600;cursor:pointer}
.btn-ghost:hover{border-color:var(--accent);color:var(--accent-texte, var(--accent))}
.btn-ghost.danger:hover{border-color:var(--danger);color:var(--danger)}
.job-row{display:flex;gap:.875rem;align-items:flex-start;padding:.875rem 1rem;border:1px solid var(--border);border-radius:var(--radius-sm);margin-bottom:.625rem;background:var(--surface)}
.job-row.off{opacity:.62}
#offList .job-row{content-visibility:auto;contain-intrinsic-size:auto 190px}
/* cartes identiques à la page des offres des utilisateurs (19/12/2026, D-048) */
#pane-offres>.card{overflow:visible}
/* Onglets fixés sous la barre du haut, comme sur la page API. « clip » (et non « hidden ») : sinon « sticky » ne marche pas. */
html body .main,html body .main .content{overflow:visible!important;overflow-x:clip!important}
html body .content>.tabs{position:sticky;top:var(--topbar-h);z-index:90;margin:0 0 .5rem!important;padding:.625rem 0;background:var(--bg,#f0f2f8);box-shadow:0 0 0 100vmax var(--bg,#f0f2f8);clip-path:inset(0 -100vmax)}
.ao-bar{position:sticky;top:calc(var(--topbar-h,4.25rem) + var(--ao-tabs-h,2.5625rem));z-index:30;margin:-1.125rem -1.25rem 1rem;padding:.875rem 1.25rem;background:var(--surface);border-bottom:1px solid var(--border);border-radius:0}
.ao-bar select{min-width:9.375rem}
.ao-card{gap:1rem;padding:1.125rem 1.25rem;border-radius:.625rem}
.ao-logo{flex:0 0 2.875rem;width:2.875rem;height:2.875rem;border-radius:.375rem;display:grid;place-items:center;color:#fff;font-weight:600;font-size:1.2rem}
.ao-card .job-title{margin:0;font-size:1rem;font-weight:600;line-height:1.35}
.ao-card{cursor:pointer;transition:background .15s,border-color .15s}.ao-card:hover,.ao-card:focus-visible{border-color:rgba(23,61,255,.35);background:rgba(23,61,255,.03);outline:none}
.ao-logo--img{background:#fff;border:1px solid var(--border);overflow:hidden}.ao-logo--img img{max-width:100%;max-height:100%;object-fit:contain}
.ao-ov{position:fixed;inset:0;z-index:1200;background:rgba(17,17,30,0);transition:background .2s}.ao-ov.open{background:rgba(17,17,30,.45)}
.ao-dr{position:absolute;top:0;right:0;bottom:0;width:min(35rem,100%);display:flex;flex-direction:column;background:var(--surface);box-shadow:-10px 0 40px rgba(0,0,0,.15);transform:translateX(100%);transition:transform .16s cubic-bezier(.2,.8,.2,1)}
.ao-ov.open .ao-dr{transform:none}
.ao-dr-head{display:flex;align-items:center;gap:.625rem;height:3.375rem;padding:0 .625rem 0 1.25rem;background:#1f2430;color:#fff;font-weight:600;font-size:.9rem}
.ao-dr-head span{flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ao-dr-x{width:2.25rem;height:2.25rem;border:0;border-radius:.5rem;background:transparent;color:#fff;font-size:1.5rem;line-height:1;cursor:pointer}.ao-dr-x:hover{background:rgba(255,255,255,.12)}
.ao-dr-b{flex:1;overflow-y:auto;padding:1.375rem 1.625rem}
.ao-dr-top{display:flex;gap:1rem;align-items:center;margin:0 0 1rem}.ao-dr-top h2{margin:0 0 .25rem;font-size:1.12rem;font-weight:600;color:var(--text);overflow-wrap:anywhere}.ao-dr-top p{margin:0;font-size:.9rem;font-weight:600;color:var(--text-2)}
.ao-facts{display:grid;grid-template-columns:1fr 1fr;gap:1px;margin:0 0 1.125rem;border:1px solid var(--border);border-radius:.5rem;overflow:hidden;background:var(--border)}
.ao-fact{background:var(--surface);padding:.5625rem .75rem;min-width:0}.ao-fact dt{font-size:.875rem;color:var(--text-3);margin:0 0 .125rem}.ao-fact dd{margin:0;font-size:.88rem;font-weight:500;color:var(--text);overflow-wrap:anywhere}
.ao-fact:last-child:nth-child(odd){grid-column:1/-1}
.ao-fact a{color:var(--accent-texte, #173dff);text-decoration:none}.ao-fact a:hover{text-decoration:underline}
.ao-dr-sub{margin:0 0 .5rem;font-size:.92rem;font-weight:600;color:var(--text)}
.ao-desc-full{overflow-wrap:anywhere;font-size:.92rem;line-height:1.65;color:var(--text)}.ao-desc-full p{margin:0 0 .7em}
.ao-dr-f{display:flex;flex-wrap:wrap;gap:.5rem;padding:.75rem 1.25rem;border-bottom:1px solid var(--border);background:var(--surface)}.ao-dr-f .sp{flex:1}
.ao-dr-f a.btn-main{text-decoration:none}
@media (max-width:480px){.ao-facts{grid-template-columns:1fr}.ao-dr-b{padding:1.125rem}}
.ao-emp{margin-top:.125rem;font-size:.88rem;font-weight:600;color:var(--text)}
.ao-desc{margin:.375rem 0 0;font-size:.875rem;line-height:1.5;color:var(--text-2);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.ao-card .job-meta{margin-top:.5rem;align-items:center}
.ao-lieu{display:inline-flex;align-items:center;gap:.25rem}.ao-lieu svg{width:.875rem;height:.875rem;fill:none;stroke:currentColor;stroke-width:1.8}
.ao-date{margin-left:auto;color:var(--text-3)}
.ao-card .job-actions.ao-acts{display:flex;flex-wrap:wrap;justify-content:flex-start;gap:.5rem;margin-top:.75rem;align-self:auto}
.ao-card a.btn-ghost{text-decoration:none}
@media (max-width:760px){.ao-card{flex-wrap:wrap;padding:.875rem}.ao-logo{flex-basis:2.5rem;width:2.5rem;height:2.5rem}.ao-card .job-main{flex:1 1 calc(100% - 3.75rem)}.ao-card .job-actions{flex:1 1 100%;justify-content:flex-start}
  .ao-bar{margin:-1.125rem -1.25rem .875rem;padding:.625rem .875rem}.ao-bar input[type=text]{flex:1 1 100%}.ao-bar select{flex:1 1 40%;min-width:0}.ao-bar .btn-main{flex:1 1 100%;justify-content:center}.ao-date{margin-left:0}}
.job-main{flex:1;min-width:0}
.job-title{font-size:.9062rem;font-weight:600;color:var(--text);word-break:break-word}
.job-meta{display:flex;flex-wrap:wrap;gap:.375rem .75rem;margin-top:.3125rem;font-size:.875rem;color:var(--text-2)}
.chip{display:inline-flex;align-items:center;padding:.125rem .5625rem;border-radius:.5rem;font-size:.875rem;font-weight:600;background:var(--accent-soft);color:var(--accent-texte, var(--accent))}
.chip.green{background:var(--success-soft);color:#059669}.chip.orange{background:var(--warning-soft);color:#c26a00}.chip.red{background:var(--danger-soft);color:var(--danger)}.chip.grey{background:rgba(0,0,0,.06);color:var(--text-2)}
.job-actions{display:flex;gap:.375rem;flex-wrap:wrap;justify-content:flex-end}
.empty{padding:2.125rem .75rem;text-align:center;color:var(--text-3);font-size:.875rem}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:.875rem}
.form-group{margin-bottom:.875rem}
.form-group.full{grid-column:1/-1}
.form-group label{display:block;font-size:.875rem;font-weight:600;color:var(--text-2);margin-bottom:.375rem}
.form-group input[type=text],.form-group input[type=url],.form-group input[type=number],.form-group input[type=date],.form-group select,.form-group textarea{width:100%;padding:.625rem .8125rem;border:1.5px solid var(--border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.875rem;color:var(--text);background:var(--surface);outline:none}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--accent)}
.form-group textarea{min-height:6.25rem;resize:vertical;line-height:1.55}
.form-hint{font-size:.875rem;color:var(--text-3);margin-top:.25rem}
.check-line{display:flex;align-items:center;gap:.5rem;font-size:.875rem;font-weight:600;color:var(--text-2);cursor:pointer}
.check-line input{width:1.0625rem;height:1.0625rem}
.fm-overlay{display:none;position:fixed;inset:0;background:rgba(26,31,54,.6);backdrop-filter:blur(5px);z-index:9998;align-items:flex-start;justify-content:center;padding:1.25rem .75rem;overflow-y:auto}
.fm-overlay.open{display:flex}
.fm-box{background:var(--bg-card);border-radius:1.125rem;width:100%;max-width:45rem;box-shadow:0 24px 80px rgba(0,0,0,.3);margin:auto}
.fm-head{display:flex;align-items:center;justify-content:space-between;padding:1.125rem 1.375rem;border-bottom:1px solid var(--border)}
.fm-head h3{font-family:var(--font-display);font-style:italic;font-size:1.1875rem;font-weight:400}
.fm-close{background:none;border:none;font-size:1.5rem;line-height:1;color:var(--text-3);cursor:pointer}
.fm-body{padding:1.25rem 1.375rem}
.fm-foot{display:flex;gap:.625rem;justify-content:flex-end;padding:.875rem 1.375rem 1.25rem;border-top:1px solid var(--border)}
.info-box{background:var(--info-soft);border:1px solid rgba(76,201,240,.35);border-radius:var(--radius-sm);padding:.75rem .875rem;font-size:.875rem;color:var(--text-2);line-height:1.6;margin-bottom:1rem}
@media(max-width:900px){.stats-row{grid-template-columns:repeat(2,1fr)}}
@media(max-width:640px){
  .content{padding:.875rem}
  .form-grid{grid-template-columns:1fr}
  .job-row{flex-direction:column}
  .job-actions{justify-content:flex-start}
  .fm-overlay{padding:0}.fm-box{border-radius:0;min-height:100vh}
}

/* ═══ Responsive complet (21/12/2026) : tous les formats d'écran, sans débordement horizontal ═══ */
*,*::before,*::after{box-sizing:border-box}
html,body{max-width:100%}
.main,.content,.tab-pane,.card,.card-body,#offList,#detBody,.job-row,.job-main,.toolbar>*{min-width:0;max-width:100%}
img,svg,video,canvas{max-width:100%}
.job-title,.ao-emp,.ao-lieu,.job-meta>*,.det-reg-aide,.wa-ligne>span,.card-sub,.card-title{overflow-wrap:anywhere}
.ao-dr{max-width:100vw}.fm-box{max-width:min(45rem,100%)}
.ao-dr-f .btn-main,.ao-dr-f .btn-ghost{max-width:100%}
/* tablette et en dessous : la page occupe 100 % de la largeur */
@media (max-width:1024px){
  .main{width:100%;max-width:100%;margin-left:0}
  .content{width:100%}
}
/* téléphone / petite tablette */
@media (max-width:760px){
  .content{padding:.625rem}
  #pane-offres>.card,#detBody .card,#pane-sources>.card{border-radius:.75rem;margin-bottom:.875rem}
  .card-header{padding:.75rem .875rem}
  .card-body{padding:.75rem}
  .ao-bar{margin:-.75rem -.75rem .75rem;padding:.625rem .75rem;gap:.5rem}
  .ao-bar input[type=text],.toolbar input[type=text]{min-width:0}
  .ao-bar select{flex:1 1 calc(50% - .25rem);min-width:0;width:auto}
  .tabs{gap:.375rem}.tab-btn{flex:1 1 auto;padding:.625rem .75rem;text-align:center}
  /* carte d'offre : logo + titre en haut, tout le reste sur TOUTE la largeur */
  .job-row.ao-card{display:grid;grid-template-columns:2.5rem minmax(0,1fr);column-gap:.75rem;row-gap:0;align-items:start;padding:.75rem}
  .ao-card .job-main{display:contents}
  .ao-card .ao-logo{grid-column:1;grid-row:1 / span 2}
  .ao-card .job-title,.ao-card .ao-emp{grid-column:2;min-width:0}
  .ao-card .ao-desc,.ao-card .job-meta,.ao-card .job-actions{grid-column:1 / -1;min-width:0}
  .ao-card .job-actions.ao-acts{margin-top:.625rem}
  .ao-card .job-actions .btn-ghost{flex:1 1 calc(50% - .25rem);justify-content:center}
  .job-row:not(.ao-card){flex-direction:column;align-items:stretch}
  .job-row:not(.ao-card) .job-actions{justify-content:flex-start}
  .stats-row{gap:.625rem}
  .ao-dr{width:100%}.ao-dr-head{padding-left:.875rem}.ao-dr-b{padding:1rem}.ao-dr-f{padding:.625rem .875rem}
  .ao-dr-f .btn-main,.ao-dr-f .btn-ghost{flex:1 1 calc(50% - .25rem);justify-content:center}.ao-dr-f .sp{display:none}
  .fm-head{padding:.875rem 1rem}.fm-body{padding:1rem}.fm-foot{padding:.75rem 1rem 1.125rem;flex-wrap:wrap}.fm-foot>*{flex:1 1 auto;justify-content:center}
}
/* très petits écrans (≤ 400 px) */
@media (max-width:400px){
  .stats-row,.stats-grid{grid-template-columns:minmax(0,1fr)!important}
  .ao-bar select{flex:1 1 100%}
  .ao-card .job-actions .btn-ghost{flex:1 1 100%}
  .ao-dr-f .btn-main,.ao-dr-f .btn-ghost{flex:1 1 100%}
  .card-title{font-size:.9375rem}
}
/* grands écrans : tout l'espace disponible est utilisé */
/* ═══ Affichage adaptatif (22/12/2026) : comme la page des offres des utilisateurs ═══ */
html body .content .ao-bar{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center}
html body .content .ao-bar :is(input,select,.btn-main){height:2.375rem;min-height:2.375rem;margin:0;border-radius:.5rem;font-size:.875rem;box-sizing:border-box}
html body .content .ao-bar .btn-main{justify-content:center;white-space:nowrap}
@media (max-width:860px){
}
@media (max-width:760px){
  html body .content [data-live="admStats"]{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:.5rem}
  html body .content [data-live="admStats"]>*{min-width:0;margin:0;padding:.625rem .75rem}
  html body .content .tabs{flex-wrap:nowrap}
  html body .content .tabs .tab-btn{flex:1 1 0;min-width:0}
  #pane-offres .card-header .card-sub{display:none}
  /* barre : recherche sur toute la largeur, puis statut, pays et « Ajouter » sur une ligne */
  html body .content #pane-offres .card-body{padding:.75rem}
  html body .content .ao-bar{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) auto;margin:-.75rem -.75rem .75rem;padding:.625rem .75rem}
  html body .content .ao-bar input[type=text]{grid-column:1/-1;width:100%;min-width:0}
  html body .content .ao-bar select{width:100%;min-width:0;padding:0 .5rem;font-size:.875rem;text-overflow:ellipsis}
  html body .content .ao-bar .btn-main{width:auto;padding:0 .75rem;font-size:.875rem}
  .ao-add-suite{display:none}
  /* boutons des annonces : deux par ligne, sur toute la largeur de la carte */
  html body .content .ao-card .ao-acts{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:.5rem;width:100%}
  html body .content .ao-card .ao-acts>*{width:100%;min-width:0;min-height:2.25rem;margin:0;justify-content:center;box-sizing:border-box}
  html body .ao-dr-f{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.5rem;padding:.625rem .75rem}
  html body .ao-dr-f>*{width:100%;min-width:0;margin:0;justify-content:center;box-sizing:border-box}
  html body .ao-dr-f .sp{display:none}
  /* formulaire « Ajouter / Modifier » : une colonne, titre et boutons toujours visibles */
  .fm-overlay{padding:0}
  .fm-box{border-radius:0;min-height:100dvh;margin:0;display:flex;flex-direction:column}
  .fm-box .fm-head{position:sticky;top:0;z-index:2;background:var(--bg-card);padding:.75rem 1rem}
  .fm-box .fm-body{flex:1;padding:1rem}
  .fm-box .form-grid{grid-template-columns:minmax(0,1fr)}
  .fm-box .fm-foot{position:sticky;bottom:0;z-index:2;background:var(--bg-card);border-top:1px solid var(--border);padding:.625rem 1rem calc(.625rem + env(safe-area-inset-bottom,0px));display:grid;grid-template-columns:1fr 1fr;gap:.5rem}
  .fm-box .fm-foot>*{justify-content:center;margin:0;min-height:2.5rem}
  html body .fm-box input:not([type=checkbox]),html body .fm-box select,html body .fm-box textarea{font-size:1rem}
}
@media (max-width:400px){
  html body .content .ao-bar{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}
  html body .content .ao-bar .btn-main{grid-column:1/-1;width:100%}
}
/* tableau qui ne tient pas dans la page (téléphone, ou beaucoup de colonnes) : une carte par ligne */
/* ordinateur / tablette : boutons de ligne empilés, la colonne d'actions ne cache plus les autres colonnes */
@media (min-width:761px){
}
@media (min-width:761px){
}
/* ═══ Boutons des offres (23/12/2026) ═══ */
.ao-ic{width:.9375rem;height:.9375rem;flex:0 0 auto;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
/* carte : tous les boutons sur une ligne, à parts égales (D-181) ; téléphone : deux par ligne, un dernier seul prend toute la largeur */
#offList .ao-card .ao-acts{display:flex!important;flex-wrap:wrap;align-items:stretch;gap:.5rem;width:100%;margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--border)}
#offList .ao-card .ao-acts>*{flex:1 1 0;min-width:0;display:inline-flex;align-items:center;justify-content:center;gap:.4375rem;width:auto;min-height:2.625rem;margin:0;padding:0 .5rem;border-radius:.5rem;font-size:.875rem;font-weight:600;box-sizing:border-box;white-space:nowrap}
#offList .ao-card .ao-acts>.danger{background:#dc2626!important;border-color:#dc2626!important;color:#fff!important}
/* fenêtre d'une offre : Modifier et Supprimer tout en bas, à parts égales */
#aoDrF:empty{display:none!important}
#aoDrF,#aoDrP{display:flex;flex-wrap:wrap;gap:.5rem}#aoDrF>*,#aoDrP>*{flex:1 1 0;justify-content:center}
#aoDrP{border-bottom:0;border-top:1px solid var(--border);padding-bottom:calc(.75rem + env(safe-area-inset-bottom,0px))}
#aoDrP>*{min-width:8.125rem;min-height:2.625rem;justify-content:center}
#aoDrP>[data-ao-act=delete]{margin-left:0;background:#dc2626!important;border-color:#dc2626!important;color:#fff!important}
@media (max-width:760px){
  #offList .ao-card .ao-acts>*{flex:1 1 calc(50% - .25rem)}
  #aoDrF,#aoDrP{display:flex!important;gap:.5rem}
  #aoDrF>*{flex:1 1 0;min-width:0;justify-content:center}
  #aoDrP>*{flex:1 1 0;min-width:0;width:auto}
}
/* Barre fixe : fond opaque sur toute la largeur. */
html body .content .ao-bar{background:var(--bg,#f0f2f8);box-shadow:0 0 0 100vmax var(--bg,#f0f2f8);clip-path:inset(0 -100vmax)}
</style>
<link rel="stylesheet" href="<?= BASE_PATH ?>/css/admin-detecteur.css?v=<?= (int) @filemtime(public_path('css/admin-detecteur.css')) ?>">
<link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-detecteur.css?v=<?= (int) @filemtime(public_path('css/ph-detecteur.css')) ?>">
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
    <div class="stat-mini ph-kpi ph-ok"><div><div class="stat-mini-val ph-v"><?= $stats['actives'] ?></div><div class="stat-mini-lbl ph-l">Offres actives</div></div></div>
    <div class="stat-mini ph-kpi ph-ok"><div><div class="stat-mini-val ph-v"><?= $stats['masquees'] + $stats['expirees'] ?></div><div class="stat-mini-lbl ph-l">Masquées / expirées</div></div></div>
    <div class="stat-mini ph-kpi ph-ok"><div><div class="stat-mini-val ph-v"><?= count($ojPaysPresents) ?></div><div class="stat-mini-lbl ph-l">Pays couverts</div></div></div>
    <div class="stat-mini ph-kpi ph-ok"><div><div class="stat-mini-val ph-v"><?= $stats['clics'] ?></div><div class="stat-mini-lbl ph-l">Clics « Postuler » · <?= $stats['enregistrees'] ?> enreg.</div></div></div>
</div>

<div class="tabs">
    <button type="button" class="tab-btn active" id="tabBtn-offres" onclick="switchTab('offres')">Offres</button>
    <button type="button" class="tab-btn" id="tabBtn-detecteur" onclick="switchTab('detecteur')">Détecteur</button>
</div>

<!-- ═════════ DÉTECTEUR (lot 6 : tableau de bord, à vérifier, WhatsApp) ═════════ -->
<div class="tab-pane" id="pane-detecteur"><div id="detBody"></div></div>

<!-- ═════════ OFFRES ═════════ -->
<div class="tab-pane active" id="pane-offres">
<div class="card">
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
            <button type="button" class="btn-main" onclick="openOffer(0)"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg><span>Ajouter<span class="ao-add-suite"> une offre</span></span></button>
        </div>
        <div id="offList" data-live="offList">
        <?php if (!$offers): ?>
            <div class="empty">Aucune offre pour l'instant. Cliquez sur « Ajouter une offre » pour publier la première.</div>
        <?php endif; ?>
        <?php foreach ($offers as $i => $o):
            if ($i === 40) { echo '<template data-reste>'; }   // la suite n'est affichée qu'à la demande : la page s'ouvre tout de suite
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
                    <?php if ($aoDate): ?><span class="ao-date"><?= htmlspecialchars(\App\Support\Heure::date('d/m/Y', strtotime((string) $aoDate))) ?></span><?php endif; ?>
                </div>
                <div class="job-actions ao-acts">   <!-- D-052 : boutons juste sous l'annonce -->
                    <?php if (!empty($o['lien_source'])): ?><a class="btn-ghost" href="<?= htmlspecialchars($o['lien_source']) ?>" target="_blank" rel="noopener noreferrer nofollow"><svg class="ao-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>Voir</a><?php endif; ?>
                    <button type="button" class="btn-ghost" onclick="openOffer(<?= (int)$o['id'] ?>)"><svg class="ao-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/></svg>Modifier</button>
                    <?php if ($st !== 'expire'): ?>
                    <button type="button" class="btn-ghost" onclick="toggleOfferStatus(<?= (int)$o['id'] ?>,'<?= $st === 'actif' ? 'masque' : 'actif' ?>')"><svg class="ao-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><?php if ($st === 'actif'): ?><path d="M4 4l16 16"/><?php endif; ?></svg><?= $st === 'actif' ? 'Masquer' : 'Afficher' ?></button>
                    <?php endif; ?>
                    <?php if ($st === 'actif'): ?><button type="button" class="btn-ghost" data-lien="/<?= htmlspecialchars(\App\Services\Seo\OffrePartagee::chemin((int) $o['id'], (string) $o['titre'])) ?>"><svg class="ao-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>Copier le lien</button><?php endif; ?>
                    <button type="button" class="btn-ghost danger" onclick="deleteOffer(<?= (int)$o['id'] ?>)"><svg class="ao-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg>Supprimer</button>
                </div>
            </div>
        </article>
        <?php endforeach; if (count($offers) > 40) { echo '</template>'; } ?>
        </div>
        <button type="button" class="btn-ghost" id="offPlus" onclick="suiteOffres(60)" style="margin:4px auto 0;display:<?= count($offers) > 40 ? 'flex' : 'none' ?>">Afficher plus d'offres</button>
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
                    <a href="<?= htmlspecialchars($s['url']) ?>" target="_blank" rel="noopener noreferrer" style="color:var(--accent-texte, var(--accent));word-break:break-all"><?= htmlspecialchars($s['url']) ?></a>
                </div>
                <div class="job-meta">
                    <span class="chip <?= $s['type'] === 'rss' ? '' : 'grey' ?>"><?= $s['type'] === 'rss' ? 'Lecture automatique' : 'Lien à consulter' ?></span>
                    <span class="chip <?= $s['actif'] ? 'green' : 'grey' ?>"><?= $s['actif'] ? 'Active' : 'Désactivée' ?></span>
                    <?php if ($s['type'] === 'rss'): ?>
                        <span>Toutes les <?= (int)$s['frequence_heures'] ?> h</span>
                        <?php if ($s['derniere_execution']): ?>
                            <span class="chip <?= $stCls ?>">Dernière vérification : <?= htmlspecialchars(\App\Support\Heure::date('d/m/Y H:i', \App\Support\Heure::base((string) $s['derniere_execution']))) ?> (<?= htmlspecialchars($s['dernier_statut'] ?: '—') ?>)</span>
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
        <div class="ao-dr-f" id="aoDrP"></div>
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
  async function open(id) {
    var o = await lireOffre(id); if (!o) { return; }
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
      + (o.etat !== 'expire' ? '<button type="button" class="btn-ghost" data-ao-act="toggle">' + (o.etat === 'actif' ? 'Masquer' : 'Afficher') + '</button>' : '')
      + (o.etat === 'actif' && v.partage ? '<button type="button" class="btn-ghost" data-lien="/' + esc(v.partage) + '">Copier le lien</button>' : '');
    document.getElementById('aoDrP').innerHTML = '<button type="button" class="btn-ghost" data-ao-act="edit">Modifier</button>'
      + '<button type="button" class="btn-ghost danger" data-ao-act="delete">Supprimer</button>';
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
  // lien public de l'offre (D-174), à envoyer à quelqu'un
  document.addEventListener('click', function (e) {
    var l = e.target.closest('[data-lien]'); if (!l) { return; }
    var u = location.origin + '<?= BASE_PATH ?>' + l.getAttribute('data-lien');
    (navigator.clipboard ? navigator.clipboard.writeText(u) : Promise.reject()).then(function () { showToast('Lien de l’offre copié. Collez-le où vous voulez.', 'success'); })
      .catch(function () { window.prompt('Copiez ce lien :', u); });
  });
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
        <div class="form-group full"><label for="of_desc">Annonce</label><textarea id="of_desc" rows="8" maxlength="8000" placeholder="Collez le texte de l'annonce : les champs se remplissent tout seuls."></textarea><div class="form-hint" id="of_lu" role="status" aria-live="polite">Un champ que vous modifiez n'est jamais remplacé.</div><div class="form-hint" id="of_alerte" role="alert" style="color:#b42318;font-weight:600"></div></div>
        <div class="form-group full"><label>Titre du poste *</label><input type="text" id="of_titre" maxlength="255" placeholder="Ex : Développeur web PHP"></div>
        <div class="form-group"><label>Employeur</label><input type="text" id="of_employeur" maxlength="255" placeholder="Ex : Société XYZ"></div>
        <div class="form-group"><label>Ville</label><input type="text" id="of_lieu" maxlength="255" placeholder="Ex : Cotonou"></div>
        <div class="form-group"><label>Pays *</label><select id="of_pays"><option value="">Choisir…</option><?php foreach (\App\Http\Controllers\DepotOffreController::pays() as $k => $v): ?><option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Type d'offre</label><select id="of_service"><option value="emploi">Emploi</option><option value="stage">Stage</option><option value="bourse">Bourse</option></select></div>
        <div class="form-group"><label>Type de contrat</label>
          <select id="of_contrat"><option value="">Non précisé</option><?php foreach (JOBS_CONTRATS as $c): ?><option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Domaine</label><input type="text" id="of_domaine" maxlength="120" placeholder="Ex : Informatique, Finance, Santé…"></div>
        <div class="form-group"><label>Niveau d'études demandé</label>
          <select id="of_niveau"><option value="">Non précisé</option><?php foreach (JOBS_NIVEAUX as $k => $v): ?><option value="<?= $k ?>"><?= htmlspecialchars($v) ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Expérience minimale (années)</label><input type="number" id="of_xp" min="0" max="40" placeholder="Vide = non précisé, 0 = débutant accepté"></div>
        <div class="form-group full"><label>Compétences demandées</label><input type="text" id="of_comp" placeholder="PHP, MySQL, Laravel"><div class="form-hint">Séparées par des virgules. Elles servent au calcul de correspondance avec les profils.</div></div>
        <div class="form-group full"><label>Langues exigées</label><input type="text" id="of_langues" placeholder="Français, Anglais"><div class="form-hint">Une offre qui exige une langue absente du profil n'est pas proposée à l'utilisateur.</div></div>
        <div class="form-group full"><label>Lien pour postuler (page officielle de l'offre)</label><input type="url" id="of_lien" placeholder="https://…"><div class="form-hint">L'utilisateur postule sur le site d'origine : ce lien s'ouvre dans un nouvel onglet.</div></div>
        <div class="form-group"><label>E-mail pour postuler</label><input type="email" id="of_mail" maxlength="190"></div>
        <div class="form-group"><label>Téléphone pour postuler</label><input type="tel" id="of_tel" maxlength="40"></div>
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
  <div class="fm-box" style="max-width:35rem">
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
  if (t === 'detecteur' && window.detCharger) detCharger();
}
if (location.hash === '#detecteur' || /[?&]onglet=detecteur/.test(location.search)) switchTab('detecteur');
// Hauteur réelle des onglets fixes : la barre de recherche et le sous-menu du détecteur se placent juste dessous.
(function(){
  var t = document.querySelector('.content>.tabs');
  if (!t) return;
  var poser = function(){ document.documentElement.style.setProperty('--ao-tabs-h', t.offsetHeight + 'px'); };
  poser();
  if (window.ResizeObserver) new ResizeObserver(poser).observe(t); else window.addEventListener('resize', poser);
})();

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
// Sort de la réserve les offres suivantes (toutes si nb est absent).
function suiteOffres(nb){
  const res = document.querySelector('#offList template[data-reste]');
  if (res) {
    const l = [...res.content.children];
    l.slice(0, nb || l.length).forEach(function(c){ res.before(c); });
    if (!res.content.children.length) res.remove();
  }
  document.getElementById('offPlus').style.display = document.querySelector('#offList template[data-reste]') ? 'flex' : 'none';
}
function filterOffers(){
  if (document.getElementById('offSearch').value.trim() || document.getElementById('offFilter').value || (document.getElementById('offPays') || {}).value) suiteOffres();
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
// Fiche complète d'une offre (description comprise), lue une seule fois.
async function lireOffre(id){
  const o = OFFERS.find(function(x){ return x.id===id; });
  if (!o || o.description !== undefined) return o;
  const j = await post('offerRead', {id:id});
  if (!j || !j.success) { showToast((j && j.message) || 'Offre illisible pour le moment.','error'); return null; }
  o.description = j.description || ''; Object.assign(o, j.rangement || {}); o.vue = j.vue || null;
  return o;
}
async function openOffer(id){
  const lue = id ? await lireOffre(id) : null;
  if (id && !lue) return;   // jamais de formulaire vide sur une offre existante : l'enregistrer effacerait sa description
  const o = lue || {id:0,titre:'',employeur:'',lieu:'',type_contrat:'',domaine:'',niveau_etudes:'',experience_min:'',competences:'',langues:'',description:'',lien_source:'',teletravail:0,date_publication:'',date_limite:'',statut:'actif'};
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
  document.getElementById('of_pays').value = o.pays||'';
  document.getElementById('of_service').value = o.service||'emploi';
  document.getElementById('of_mail').value = o.contact_email||'';
  document.getElementById('of_tel').value = o.contact_tel||'';
  document.getElementById('offerModal').classList.add('open');
  document.getElementById('of_alerte').textContent = '';
  lectureAnnonce(!id);
  setTimeout(function(){ document.getElementById(id ? 'of_titre' : 'of_desc').focus(); }, 60);
}
// Annonce collée : remplit les champs vides (même lecture que la page des recruteurs, D-089).
let lecteur = null;
function lectureAnnonce(neuve){
  const ids = {poste:'of_titre', employeur:'of_employeur', ville:'of_lieu', pays:'of_pays', service:'of_service', type_contrat:'of_contrat', niveau_etudes:'of_niveau', experience_min:'of_xp', competences:'of_comp', langues:'of_langues', contact_email:'of_mail', contact_tel:'of_tel', lien:'of_lien', date_limite:'of_dlim', teletravail:'of_tele'};
  if (!lecteur) lecteur = phAnnonce({
    texte: document.getElementById('of_desc'),
    champ: function(n){ return ids[n] ? document.getElementById(ids[n]) : null; },
    lire: function(t, c){ return post('offerLire', {texte:t, connu:JSON.stringify(c), id:document.getElementById('of_id').value}).then(function(j){ return j.success ? j : null; }); },
    fini: function(r, lus){
      const m = r.manques.map(function(x){ return x.texte; }).slice(0, 4).join(' ');
      document.getElementById('of_lu').textContent = (lus.length ? lus.length + (lus.length > 1 ? ' champs remplis. ' : ' champ rempli. ') : '') + m;
      document.getElementById('of_alerte').textContent = r.alerte || (r.doublon ? 'Offre déjà publiée : « ' + r.doublon.titre + ' ».' : '');
    }
  });
  lecteur.oublier();
  // offre existante : tout ce qui est déjà enregistré appartient à l'administrateur
  if (!neuve) Object.keys(ids).forEach(function(n){ document.getElementById(ids[n]).dataset.main = '1'; });
}
async function saveOffer(){
  const btn = document.getElementById('offerSaveBtn');
  const titre = document.getElementById('of_titre').value.trim();
  if(!titre){ showToast('Le titre est obligatoire.','error'); return; }
  if(!document.getElementById('of_pays').value){ showToast('Choisissez le pays : sans lui, l’offre n’apparaît dans aucune recherche.','error'); document.getElementById('of_pays').focus(); return; }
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
    pays: document.getElementById('of_pays').value,
    service: document.getElementById('of_service').value,
    contact_email: document.getElementById('of_mail').value,
    contact_tel: document.getElementById('of_tel').value,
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
  const b = document.querySelector('[onclick*="deleteOffer('+id+')"]'), remettre = phOter(b && b.closest('.job-row'));
  const j = await post('offerDelete', {id:id});
  if (!j.success) remettre();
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
  const b = document.querySelector('[onclick*="deleteSource('+id+')"]'), remettre = phOter(b && b.closest('.job-row'));
  const j = await post('sourceDelete', {id:id});
  if (!j.success) remettre();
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
<script src="<?= BASE_PATH ?>/js/ph-annonce.js?v=<?= (int) @filemtime(public_path('js/ph-annonce.js')) ?>"></script>
<script src="<?= BASE_PATH ?>/js/admin-detecteur.js?v=<?= (int) @filemtime(public_path('js/admin-detecteur.js')) ?>"></script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
