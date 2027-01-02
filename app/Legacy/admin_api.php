<?php
/*
 * Page « API » de l'administration : un onglet par service externe.
 *  - OpenRouter : clé de l'IA (suggestions de lettres, import de CV…) ; celle saisie ici passe avant celle du .env ;
 *  - SerpApi    : clés de recherche d'offres (Google Jobs / Google Search), plusieurs possibles, quota mensuel et plafond par jour ;
 *  - Moyens de paiement : état des clés Moneroo et autres, gérées dans la page dédiée.
 * Clés chiffrées en base (App\Services\ApiKeyStore) ; seule leur fin est affichée, jamais la clé entière.
 *  - OpenRouter : chaque clé a un mode « Gratuit » (modèle gratuit pour tout) ou « Optimisé » (modèle payant le moins cher adapté à chaque service) ;
 * Les actions passent par fetch (POST JSON sur cette même page) : aucune recharge (D-009).
 */

use App\Services\ApiKeyStore;
use App\Services\Ai\AiModels;
use App\Services\SiteConfig;

$pageTitle  = 'API';
$activePage = 'api';
require_once app_path('Legacy/admin_layout.php');
requireAdminPerm('api');

/** Comptes qui ont fait des recherches en direct aujourd'hui : lignes du tableau du bas, redessinées en direct. */
$lignesComptes = static function (): string {
    $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $h = '';
    try {
        $conso = \Illuminate\Support\Facades\DB::table('usage_utilisateur_jour as j')->join('users as u', 'u.id', '=', 'j.user_id')
            ->where('j.jour', date('Y-m-d'))->where('j.serp', '>', 0)->orderByDesc('j.serp')->limit(20)->get(['u.id', 'u.fullname', 'u.email']);
        foreach ($conso as $c) {
            $l = \App\Services\Billing\QuotaRecherche::limites(\App\Models\User::find($c->id));
            $u = \App\Services\Billing\QuotaRecherche::utilise((int) $c->id);
            $h .= '<tr><td><span class="ak-name">' . $e($c->fullname) . '</span><span class="ak-hint">' . $e($c->email) . '</span></td><td>' . (int) $u['jour'] . ' / ' . (int) $l['jour'] . '</td><td>' . (int) $u['mois'] . ' / ' . (int) $l['mois'] . '</td></tr>';
        }
    } catch (\Throwable) {
        // tables absentes : la page s'affiche quand même
    }

    return $h !== '' ? $h : '<tr><td colspan="3" class="ak-vide">Aucun compte n’a encore lancé de recherche en direct aujourd’hui.</td></tr>';
};
/** Recherches du jour, tous comptes confondus, et budget du jour. */
$budgetJour = static function (): array {
    try {
        return ['used' => (int) \App\Services\Opportunites\Budget\ComptesCles::totalDuJour('serpapi'), 'max' => (int) \App\Services\Opportunites\Noyau\Reglages::entier('serp_global_jour')];
    } catch (\Throwable) {
        return ['used' => 0, 'max' => 0];   // budget illisible : la page s'affiche quand même
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ph_header('Content-Type: application/json');
    ph_header('Cache-Control: no-store');
    $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
    $act = (string) ($in['action'] ?? '');
    $id = (int) ($in['id'] ?? 0);
    // Consommation en direct (D-095) : chiffres relus chez le service (gratuit) au plus une fois par minute et par clé, puis tout l'état de la page
    if ($act === 'etat') {
        $svc = (string) ($in['provider'] ?? '');
        if (isset(ApiKeyStore::PROVIDERS[$svc])) {
            foreach (array_filter(ApiKeyStore::list($svc), fn ($k) => $k['active']) as $k) {
                ApiKeyStore::relire($k['id']);
            }
        }
        echo json_encode(['success' => true, 'keys' => array_map(fn ($p) => ApiKeyStore::list($p), array_combine(array_keys(ApiKeyStore::PROVIDERS), array_keys(ApiKeyStore::PROVIDERS))),
            'global' => $budgetJour(), 'comptes' => $lignesComptes()]);
        ph_exit();
    }
    // SerpApi : limites du mois et du jour obligatoires (les plans d'abonnement ne peuvent pas les dépasser)
    if (in_array($act, ['add', 'update'], true) && ($in['provider'] ?? '') === 'serpapi') {
        $q = (int) ($in['quota'] ?? 0);
        $c = (int) ($in['cap'] ?? 0);
        if ($q < 1 || $c < 1 || $c > $q) {
            ph_status(422);
            echo json_encode(['success' => false, 'message' => $q < 1 || $c < 1 ? 'Indiquez « Recherches / mois » et « Plafond / jour » : « illimité » n’est pas permis.' : 'Le plafond du jour ne peut pas dépasser les recherches du mois.']);
            ph_exit();
        }
    }
    $out = match ($act) {
        'add' => ApiKeyStore::add((string) ($in['provider'] ?? ''), (string) ($in['label'] ?? ''), (string) ($in['key'] ?? ''),
            isset($in['quota']) ? (int) $in['quota'] : null, isset($in['cap']) ? (int) $in['cap'] : null, (string) ($in['mode'] ?? 'free')),
        'mode' => ['success' => ApiKeyStore::setMode($id, (string) ($in['mode'] ?? '')), 'message' => 'Mode enregistré.'],
        'model' => isset(AiModels::SERVICES[(string) ($in['service'] ?? '')]) && preg_match('#^([a-z0-9._\-]+/[a-z0-9._:\-]+)?$#i', trim((string) ($in['model'] ?? '')))
            ? ['success' => SiteConfig::set('ai_model.' . $in['service'], trim((string) $in['model'])), 'message' => 'Modèle enregistré.']
            : ['success' => false, 'message' => 'Modèle invalide (format fournisseur/modèle).'],
        'update' => ApiKeyStore::update($id, (string) ($in['label'] ?? ''), (string) ($in['key'] ?? ''),
            isset($in['quota']) ? (int) $in['quota'] : null, isset($in['cap']) ? (int) $in['cap'] : null, (string) ($in['mode'] ?? 'free')),
        'details' => ApiKeyStore::details($id),   // jamais la clé en clair (correction 7)
        'toggle' => ['success' => ApiKeyStore::toggle($id), 'message' => 'Statut modifié.'],
        'delete' => ['success' => ApiKeyStore::delete($id), 'message' => 'Clé supprimée.'],
        'test' => ApiKeyStore::test($id, (string) ($in['provider'] ?? '')),
        default => ['success' => false, 'message' => 'Action inconnue.'],
    };
    if ($out['success'] && in_array($act, ['add', 'update', 'toggle', 'delete', 'mode', 'model'], true) && ($in['provider'] ?? 'openrouter') === 'openrouter') {
        $first = collect(ApiKeyStore::list('openrouter'))->firstWhere('active', true);   // mode de la clé active, relu après la modification
        config(['portfoliohub.openrouter.mode' => $first['mode'] ?? 'free']);
        $out['ai'] = ['mode' => AiModels::mode(), 'services' => AiModels::overview()];
    }
    if (($out['success'] || $act === 'test') && ($act === 'test' ? ($id > 0) : in_array($act, ['add', 'update', 'toggle', 'delete', 'mode'], true))) {
        $out['keys'] = ApiKeyStore::list((string) ($in['provider'] ?? ''));
    }
    if (! $out['success']) {
        ph_status(422);
    }
    echo json_encode($out);
    ph_exit();
}

// Les clés du fichier .env (OpenRouter, SerpApi) sont copiées en base, chiffrées, à la première visite : elles se gèrent ensuite ici comme les autres.
ApiKeyStore::importEnv();
$keys = [];
foreach (ApiKeyStore::PROVIDERS as $p => $label) {
    $keys[$p] = ApiKeyStore::list($p);
}
$envHints = [];
foreach (array_keys(ApiKeyStore::PROVIDERS) as $p) {
    $ek = ApiKeyStore::envKey($p);
    $envHints[$p] = $ek !== '' ? substr($ek, -4) : '';
    if ($envHints[$p] !== '' && in_array($envHints[$p], array_column($keys[$p], 'hint'), true)) {
        $envHints[$p] = '';   // déjà copiée en base : une seule ligne affichée
    }
}
$envOpenRouter = $envHints['openrouter'] !== '';
$serpGlobal = $budgetJour();
$aiData = ['mode' => AiModels::mode(), 'free' => AiModels::freeModel(), 'services' => AiModels::overview()];
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$help = [
    'openrouter' => ['title' => 'Clés OpenRouter', 'sub' => 'Intelligence artificielle du site', 'icon' => 'cpu',
        'text' => 'Lettres, rédaction et import des CV, offres d\'emploi. La première clé active est utilisée' . ($envOpenRouter ? ' ; à défaut, celle du fichier .env.' : '.'),
        'link' => 'https://openrouter.ai/settings/keys', 'ph' => 'sk-or-v1-…'],
    'serpapi' => ['title' => 'Clés SerpApi', 'sub' => 'Recherche d\'offres d\'emploi', 'icon' => 'search',
        'text' => 'Google Jobs et Google Search. Quand une clé n\'a plus de recherches, la suivante prend le relais. Le test ne consomme aucune recherche.',
        'link' => 'https://serpapi.com/manage-api-key', 'ph' => 'Clé de 64 caractères'],
];
$icons = [
    'cpu' => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
    'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'layers' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
];
$eye = '<button type="button" class="ak-eye" data-eye aria-label="Afficher la clé" title="Afficher / masquer"><svg viewBox="0 0 24 24"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button>';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta name="csrf-token" content="<?= csrf_token() ?>">
<script>(function(){var t=document.querySelector('meta[name=csrf-token]').content,f=window.fetch;window.fetch=function(u,o){o=o||{};var m=(o.method||'GET').toUpperCase();if(m!=='GET'&&m!=='HEAD'){var h=new Headers(o.headers||{});h.set('X-CSRF-TOKEN',t);h.set('X-Requested-With','XMLHttpRequest');o.headers=h;o.credentials=o.credentials||'same-origin';}return f.call(this,u,o);};})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>API — <?= $e($dynamicAppName ?? APP_NAME) ?></title>
<!-- Onglet actif posé AVANT l'affichage : adresse (#serpapi) puis dernier onglet vu ; aucun clignotement ni retour au premier onglet à l'actualisation -->
<script>(function(){var t='openrouter',re=/^(openrouter|serpapi|payments)$/;try{var h=(location.hash||'').slice(1);if(re.test(h)){t=h;}else{var s=localStorage.getItem('ph_api_tab');if(re.test(s||'')){t=s;}}}catch(e){}document.documentElement.setAttribute('data-tab',t);})();</script>
<link rel="stylesheet" href="<?= rtrim((string) BASE_PATH, '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
/* ═══ Page « API » : intégrations, clés, consommation et limites (refonte 21/12/2026) ═══ */
*,*::before,*::after{box-sizing:border-box}
.api-page{--ok:#067647;--ok-bg:rgba(6,118,71,.09);--ok-bd:rgba(6,118,71,.28);--warn:#b54708;--warn-bg:rgba(245,158,11,.12);--warn-bd:rgba(181,71,8,.32);--bad:#d92d20;--bad-bg:rgba(217,45,32,.08);--bad-bd:rgba(217,45,32,.38);min-width:0}
html[data-theme="dark"] .api-page{--ok:#47cd89;--warn:#fdb022;--bad:#f97066;--ok-bg:rgba(71,205,137,.12);--warn-bg:rgba(253,176,34,.12);--bad-bg:rgba(249,112,102,.12)}
.api-head{display:flex;align-items:flex-end;justify-content:space-between;gap:.75rem 1.25rem;flex-wrap:wrap;margin:0 0 1.125rem}
.api-head h1{margin:0;font-size:1.25rem;font-weight:600;color:var(--text,#111827);letter-spacing:-.005em}
.api-head p{margin:.25rem 0 0;font-size:.875rem;color:var(--text-3,#6b7280);max-width:62ch;line-height:1.5}
/* indicateurs */
.api-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.75rem;margin:0 0 1rem}
.api-kpi{background:var(--surface,#fff);border:1px solid var(--border,#e5e7eb);border-left:3px solid var(--border,#d1d5db);border-radius:.5rem;padding:.8125rem .9375rem;min-width:0}
.api-kpi.ok{border-left-color:var(--ok)}.api-kpi.warn{border-left-color:var(--warn)}.api-kpi.bad{border-left-color:var(--bad);background:var(--bad-bg)}
.api-kpi small{display:block;font-size:.875rem;color:var(--text-3,#6b7280);margin:0 0 .3125rem}
.api-kpi b{display:block;font-size:1.35rem;font-weight:600;line-height:1.15;color:var(--text,#111827);overflow-wrap:anywhere}
.api-kpi.bad b{color:var(--bad)}
.api-kpi span{display:block;font-size:.875rem;color:var(--text-3,#6b7280);margin-top:.25rem}
.api-kpi .ak-bar{margin-top:.5rem}
/* alertes */
.api-alerts{display:grid;gap:.5rem;margin:0 0 1rem}.api-alerts:empty{display:none}
.api-alert{display:flex;gap:.6875rem;align-items:flex-start;padding:.75rem .875rem;border-radius:.5rem;border:1px solid var(--bad-bd);background:var(--bad-bg);color:var(--text,#111827);font-size:.875rem;line-height:1.5}
.api-alert svg{flex:0 0 auto;width:1.125rem;height:1.125rem;margin-top:1px;stroke:var(--bad);fill:none;stroke-width:2}
.api-alert b{display:block;color:var(--bad);font-weight:600}
.api-alert.warn{border-color:var(--warn-bd);background:var(--warn-bg)}.api-alert.warn svg{stroke:var(--warn)}.api-alert.warn b{color:var(--warn)}
.api-alert a{margin-left:auto;flex:0 0 auto;align-self:center;font-weight:600;color:inherit;text-decoration:underline;cursor:pointer;white-space:nowrap;background:none;border:0;font:inherit}
/* onglets : même présentation sur tous les formats, défilables sur téléphone */
.api-tabs{display:flex;gap:.25rem;margin:0 0 1.125rem;border-bottom:1px solid var(--border,#e5e7eb);overflow-x:auto;overflow-y:hidden;scrollbar-width:none;-webkit-overflow-scrolling:touch;scroll-snap-type:x proximity}
.api-tabs::-webkit-scrollbar{display:none}
/* Les onglets restent fixés sous la barre du haut pendant le défilement. « clip » (et non « hidden ») : sinon « sticky » ne marche pas. */
html body .main,html body .main .content.api-page{overflow:visible!important;overflow-x:clip!important}
html body .api-page .api-tabs{position:sticky;top:var(--topbar-h);z-index:90;background:var(--bg,#f0f2f8);box-shadow:0 0 0 100vmax var(--bg,#f0f2f8);clip-path:inset(0 -100vmax)}
.api-tab{flex:0 0 auto;display:inline-flex;align-items:center;gap:.5rem;padding:.6875rem 1rem;border:0;border-bottom:2px solid transparent;margin-bottom:-1px;background:none;font:inherit;font-weight:600;font-size:.875rem;color:var(--text-2,#4b5563);cursor:pointer;white-space:nowrap;scroll-snap-align:start}
.api-tab:hover{color:var(--text,#111827);background:var(--bg,rgba(0,0,0,.03))}
.api-tab:focus-visible{outline:2px solid var(--accent,#173dff);outline-offset:-2px;border-radius:.375rem}
html[data-tab="openrouter"] .api-tab[data-tab="openrouter"],html[data-tab="serpapi"] .api-tab[data-tab="serpapi"],html[data-tab="payments"] .api-tab[data-tab="payments"]{color:var(--accent-texte, var(--accent,#173dff));border-bottom-color:var(--accent,#173dff)}
.api-dot{width:.5rem;height:.5rem;border-radius:50%;background:var(--border,#cbd5e1);flex:0 0 auto}
.api-dot.ok{background:var(--ok)}.api-dot.warn{background:var(--warn)}.api-dot.bad{background:var(--bad);box-shadow:0 0 0 3px var(--bad-bg)}
.api-pane{display:none}
html:not([data-tab]) .api-pane[data-pane="openrouter"]{display:block}
html[data-tab="openrouter"] .api-pane[data-pane="openrouter"],html[data-tab="serpapi"] .api-pane[data-pane="serpapi"],html[data-tab="payments"] .api-pane[data-pane="payments"]{display:block}
.pay-plein,.pay-plein body{overflow:hidden!important}
.pay-plein .api-payframe{position:fixed!important;inset:0;width:100vw!important;height:100dvh!important;min-height:0!important;border:0!important;border-radius:0!important;background:transparent!important;z-index:100000}
.api-payframe{display:block;width:100%;min-height:40rem;border:0;background:transparent}
.api-payload{padding:1.625rem 1.25rem;text-align:center;color:var(--text-3,#6b7280);font-size:.875rem}
/* cartes */
.ak-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:1.125rem;margin-bottom:1.125rem;align-items:start}
@media (min-width:1400px){.ak-grid{grid-template-columns:minmax(0,1.75fr) minmax(20rem,1fr)}}
.ak-card{background:var(--surface,#fff);border:1px solid var(--border,#e5e7eb);border-radius:.625rem;overflow:hidden;min-width:0}
.ak-head{padding:.9375rem 1.125rem;border-bottom:1px solid var(--border,#e5e7eb);display:flex;align-items:center;gap:.75rem;flex-wrap:wrap}
.ak-ico{width:2.25rem;height:2.25rem;border-radius:.5rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;background:var(--accent-soft,#eef2ff);color:var(--accent-texte, var(--accent,#173dff))}
.ak-ico.green{background:var(--ok-bg);color:var(--ok)}
.ak-ico svg{width:1.125rem;height:1.125rem;stroke:currentColor;fill:none;stroke-width:2}
.ak-ttl{min-width:0;flex:1 1 11.25rem}
.ak-title{font-size:.9062rem;font-weight:600;color:var(--text,#111827)}
.ak-sub{font-size:.875rem;color:var(--text-3,#6b7280);margin-top:.125rem}
.ak-head-act{margin-left:auto;display:flex;align-items:center;gap:.5rem;flex-wrap:nowrap}
.ak-note{font-size:.875rem;color:var(--text-3,#6b7280);line-height:1.55;margin:0;padding:.6875rem 1.125rem;border-bottom:1px solid var(--border,#e5e7eb);background:var(--bg,#f9fafb)}
.ak-body{padding:1rem 1.125rem}
/* boutons : texte + icône, toujours sur UNE ligne */
.ak-btn{display:inline-flex;align-items:center;justify-content:center;gap:.375rem;padding:.4375rem .75rem;min-height:2.125rem;border-radius:.5rem;font:inherit;font-size:.875rem;font-weight:600;border:1px solid var(--border,#d1d5db);background:var(--surface,#fff);color:var(--text-2,#374151);cursor:pointer;white-space:nowrap;text-decoration:none;line-height:1}
.ak-btn:hover{border-color:var(--accent,#173dff);color:var(--accent-texte, var(--accent,#173dff))}
.ak-btn svg{width:.875rem;height:.875rem;stroke:currentColor;fill:none;stroke-width:2;flex:0 0 auto}
.ak-btn[disabled]{opacity:.55;cursor:progress}
.ak-btn.edit{color:var(--accent-texte, var(--accent,#173dff))}
.ak-btn.danger{color:var(--bad);border-color:var(--bad-bd)}
.ak-btn.danger:hover{background:var(--bad);border-color:var(--bad);color:#fff}
.ak-btn.primary{background:var(--accent,#173dff);border-color:var(--accent,#173dff);color:#fff}.ak-btn.primary:hover{filter:brightness(.94);color:#fff}
.ak-actions{display:flex;gap:.375rem;flex-wrap:nowrap;align-items:center}
/* tableau des clés */
.ak-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
.ak-table{width:100%;border-collapse:collapse}
.ak-table th{padding:.625rem 1rem;text-align:left;font-size:.875rem;font-weight:600;color:var(--text-3,#6b7280);background:var(--bg,#f9fafb);border-bottom:1px solid var(--border,#e5e7eb);white-space:nowrap}
.ak-table td{padding:.8125rem 1rem;border-bottom:1px solid var(--border,#e5e7eb);font-size:.875rem;vertical-align:middle}
.ak-table tbody tr:last-child td{border-bottom:0}
.ak-table tbody tr:hover td{background:rgba(23,61,255,.025)}
.ak-table tr.is-limit td{background:var(--bad-bg)}
.ak-table tr.is-limit td:first-child{box-shadow:inset 3px 0 0 var(--bad)}
tr.is-editing td{background:var(--accent-soft,#eef2ff)!important}
.ak-name{font-weight:600;color:var(--text,#111827);overflow-wrap:anywhere}
.ak-hint{display:block;font-family:inherit;font-variant-numeric:tabular-nums;font-size:.875rem;color:var(--text-3,#6b7280);margin-top:.125rem}
.ak-state-wrap{display:flex;align-items:center;gap:.625rem;flex-wrap:wrap}
.ak-state{display:inline-flex;align-items:center;gap:.375rem;font-size:.875rem;font-weight:600;padding:.1875rem .5625rem;border-radius:999px;border:1px solid var(--border,#e5e7eb);background:var(--bg,#f3f4f6);color:var(--text-2,#4b5563);white-space:nowrap}
.ak-state i{width:.4375rem;height:.4375rem;border-radius:50%;background:currentColor}
.ak-state.ok{color:var(--ok);background:var(--ok-bg);border-color:var(--ok-bd)}
.ak-state.warn{color:var(--warn);background:var(--warn-bg);border-color:var(--warn-bd)}
.ak-state.limit{color:var(--bad);background:var(--bad-bg);border-color:var(--bad-bd)}
.ak-state.env{color:var(--warn);background:var(--warn-bg);border-color:var(--warn-bd)}
.ak-reason{display:block;margin-top:.3125rem;font-size:.875rem;font-weight:600;color:var(--bad)}
.ak-reason.warn{color:var(--warn)}
/* consommation */
.ak-use{min-width:9.375rem}.ak-use+.ak-use{margin-top:.5625rem}
.ak-use-row{display:flex;justify-content:space-between;gap:.75rem;font-size:.875rem;color:var(--text-3,#6b7280)}
.ak-use-row b{font-weight:600;color:var(--text,#111827);white-space:nowrap}
.ak-use-row b.warn{color:var(--warn)}.ak-use-row b.limit{color:var(--bad)}
.ak-bar{height:.375rem;border-radius:6.1875rem;background:var(--border,#e5e7eb);overflow:hidden;margin-top:.3125rem}
.ak-bar i{display:block;height:100%;border-radius:6.1875rem;background:var(--ok)}
.ak-bar.warn i{background:var(--warn)}.ak-bar.limit i{background:var(--bad)}
.ak-sel{padding:.4375rem .625rem;border:1px solid var(--border,#d1d5db);border-radius:.5rem;font:inherit;font-size:.875rem;background:var(--surface,#fff);color:var(--text,#111827);cursor:pointer;min-height:2.125rem}
.ak-msg{font-size:.875rem;margin:.375rem 0 0;color:var(--text-3,#6b7280)}.ak-msg:empty{display:none}
.ak-msg.ok{color:var(--ok)}.ak-msg.err{color:var(--bad)}
.ak-empty{text-align:center;padding:1.875rem 1.25rem;color:var(--text-3,#6b7280);font-size:.875rem}
/* interrupteur */
.ak-toggle{position:relative;display:inline-block;width:2.5rem;height:1.375rem;flex-shrink:0;vertical-align:middle}
.ak-toggle input{opacity:0;width:0;height:0;position:absolute}
.ak-toggle span{position:absolute;inset:0;background:var(--border,#cbd5e1);border-radius:1.375rem;cursor:pointer;transition:background .2s}
.ak-toggle span::before{content:"";position:absolute;width:1rem;height:1rem;left:.1875rem;top:.1875rem;background:#fff;border-radius:50%;transition:transform .2s;box-shadow:0 1px 2px rgba(16,24,40,.25)}
.ak-toggle input:checked+span{background:var(--accent,#173dff)}
.ak-toggle input:checked+span::before{transform:translateX(18px)}
.ak-toggle input:focus-visible+span{outline:2px solid var(--accent,#173dff);outline-offset:2px}
/* formulaire */
.ak-editing{display:flex;align-items:center;justify-content:space-between;gap:.625rem;margin:0 0 .875rem;padding:.5625rem .75rem;border-radius:.5rem;background:var(--accent-soft,#eef2ff);color:var(--accent-texte, var(--accent,#173dff));font-size:.875rem;font-weight:600}
.ak-editing[hidden]{display:none}.ak-editing button{border:0;background:none;color:inherit;font:inherit;text-decoration:underline;cursor:pointer}
.ak-f{margin-bottom:.9375rem}
.ak-f label{display:block;font-size:.875rem;font-weight:600;color:var(--text-2,#374151);margin-bottom:.375rem}
.ak-f input,.ak-f select{width:100%;padding:.625rem .75rem;min-height:2.5rem;border:1px solid var(--border,#d1d5db);border-radius:.5rem;font:inherit;font-size:.875rem;color:var(--text,#111827);background:var(--surface,#fff);outline:none}
.ak-f input:focus,.ak-f select:focus{border-color:var(--accent,#173dff);box-shadow:0 0 0 3px rgba(23,61,255,.12)}
.ak-f small{display:block;font-size:.875rem;color:var(--text-3,#6b7280);margin-top:.3125rem;line-height:1.45}
.ak-row{display:grid;grid-template-columns:1fr 1fr;gap:.875rem}
.ak-secret{position:relative}
.ak-secret input{padding-right:2.875rem;font-family:inherit;font-variant-numeric:tabular-nums}
.ak-eye{position:absolute;right:.25rem;top:50%;transform:translateY(-50%);width:2.25rem;height:2.125rem;display:flex;align-items:center;justify-content:center;border:0;border-radius:.375rem;background:none;color:var(--text-3,#6b7280);cursor:pointer}
.ak-eye:hover{color:var(--accent-texte, var(--accent,#173dff));background:var(--bg,#f3f4f6)}
.ak-eye svg{width:1.0625rem;height:1.0625rem;stroke:currentColor;fill:none;stroke-width:2}
.ak-eye.on svg{color:var(--accent-texte, var(--accent,#173dff))}
.ak-submit{display:inline-flex;align-items:center;justify-content:center;gap:.4375rem;width:100%;min-height:2.625rem;padding:.625rem 1.125rem;background:var(--accent,#173dff);color:#fff;border:0;border-radius:.5rem;font:inherit;font-size:.875rem;font-weight:600;cursor:pointer}
.ak-submit:hover{filter:brightness(.95)}
.ak-submit svg{width:.9375rem;height:.9375rem;stroke:currentColor;fill:none;stroke-width:2.5}
.ak-submit[disabled]{opacity:.6;cursor:progress}
/* modèles par service */
.ak-ai td code{font-family:inherit;font-variant-numeric:tabular-nums;font-size:.875rem;background:var(--bg,#f3f4f6);padding:.125rem .375rem;border-radius:.3125rem;color:var(--text,#111827);overflow-wrap:anywhere}
@media (min-width:761px){.ak-ai td code{white-space:nowrap}}
.ak-ai td small{display:block;color:var(--text-3,#6b7280);font-size:.875rem;margin-top:.25rem;line-height:1.45}
.ak-ai .ak-need{color:var(--text-2,#4b5563);font-size:.875rem}
.ak-ai .ak-md{display:flex;gap:.5rem;flex-wrap:wrap;align-items:center;margin-top:.5rem}
.ak-ai .ak-md input{flex:1 1 13.75rem;min-width:0;padding:.4375rem .625rem;min-height:2.125rem;border:1px solid var(--border,#d1d5db);border-radius:.5rem;font:inherit;font-size:.875rem;background:var(--surface,#fff);color:var(--text,#111827)}

/* ═══ Tablette ═══ */
@media (max-width:1100px){.api-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}

/* ═══ Téléphone : chaque clé devient une carte, les boutons restent alignés sur UNE ligne et pleine largeur ═══ */
@media (max-width:760px){
  .api-head{margin-bottom:.875rem}.api-head h1{font-size:1.1rem}
  .api-kpis{gap:.625rem}.api-kpi{padding:.6875rem .75rem}.api-kpi b{font-size:1.15rem}
  .api-tabs{margin:0 -.25rem .875rem;padding:0 .25rem}.api-tab{padding:.6875rem .8125rem;font-size:.875rem}
  .ak-head{padding:.8125rem .875rem}
  .ak-head-act{margin-left:0;flex:1 1 100%}.ak-head-act .ak-btn{flex:1 1 0}
  .ak-note{padding:.625rem .875rem}.ak-body{padding:.875rem}
  .ak-table-wrap{overflow:visible}
  .ak-table,.ak-table tbody,.ak-table tr,.ak-table td{display:block;width:100%}
  .ak-table thead{display:none}
  .ak-table tr{padding:.875rem;border-bottom:1px solid var(--border,#e5e7eb)}
  .ak-table tbody tr:last-child{border-bottom:0}
  .ak-table td{padding:.3125rem 0;border:0}
  .ak-table tr.is-limit td:first-child{box-shadow:none}
  .ak-table tr.is-limit{box-shadow:inset 3px 0 0 var(--bad);background:var(--bad-bg)}
  .ak-table tr.is-limit td,.ak-table tbody tr:hover td{background:transparent}
  .ak-table td[data-label]::before{content:attr(data-label);display:block;font-size:.875rem;font-weight:600;color:var(--text-3,#6b7280);margin:0 0 .25rem}
  .ak-table td.ak-first::before,.ak-table td.ak-acts::before{display:none}
  .ak-table td.ak-acts{padding-top:.625rem}
  .ak-actions{display:grid;grid-template-columns:repeat(auto-fit,minmax(0,1fr));gap:.5rem}
  .ak-actions .ak-btn{width:100%;padding:.5rem .375rem;min-height:2.5rem}
  .ak-use{min-width:0}
  .ak-row{grid-template-columns:1fr}
  .ak-ai .ak-need{display:none}
  .ak-ai .ak-md .ak-btn{flex:1 1 100%}
  .api-payframe{min-height:32.5rem;border-radius:.5rem}
}
@media (max-width:420px){
  .api-kpis{grid-template-columns:minmax(0,1fr)}
  .ak-actions .ak-btn svg{display:none}
  .api-alert{flex-wrap:wrap}.api-alert a{margin-left:1.8125rem}
}
/* ═══ Une clé = une carte sur toute la largeur : nom et clé à gauche, état et boutons à droite, chiffres en dessous ═══ */
[data-list] .ak-table,[data-list] .ak-table tbody{display:block;width:100%}
[data-list] .ak-table thead{display:none}
[data-list] .ak-table tbody tr{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;gap:1rem 1.25rem;padding:1.125rem;border-bottom:1px solid var(--border,#e5e7eb)}
[data-list] .ak-table tbody tr:last-child{border-bottom:0}
[data-list] .ak-table tbody td{display:block;width:auto;min-width:0;padding:0;border:0}
[data-list] .ak-table tbody td::before{display:none!important}
[data-list] .ak-table tbody tr.is-limit{background:var(--bad-bg);box-shadow:inset 3px 0 0 var(--bad)}
[data-list] .ak-table tbody tr.is-limit td,[data-list] .ak-table tbody tr:hover td{background:transparent;box-shadow:none}
[data-list] .ak-first .ak-name{display:block;font-size:1rem;line-height:1.35}
[data-list] .ak-first .ak-hint{margin-top:.1875rem;white-space:nowrap}
[data-list] .ak-table td.ak-etat{order:1}[data-list] .ak-table td.ak-acts{order:2;padding-top:0}
[data-list] .ak-table td.ak-chiffres{order:3;grid-column:1/-1;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,17rem),1fr));gap:.75rem 2rem;align-items:start}
[data-list] .ak-chiffres .ak-use{min-width:0;margin:0}
[data-list] .ak-chiffres .ak-use-row{align-items:baseline}
[data-list] .ak-chiffres .ak-use-row span{min-width:0}
[data-list] .ak-chiffres :is(.ak-lu,.ak-mode){grid-column:1/-1;margin:0}
.ak-mode{display:flex;align-items:center;gap:.625rem;flex-wrap:wrap;font-size:.875rem;color:var(--text-3,#6b7280)}
.ak-mode .ak-sel{width:auto;min-width:8.5rem}
[data-list] .ak-msg{text-align:right}
@media (max-width:1100px){
  [data-list] .ak-table tbody tr{grid-template-columns:minmax(0,1fr) auto}
  [data-list] .ak-table td.ak-chiffres{order:2}[data-list] .ak-table td.ak-acts{order:3;grid-column:1/-1}
  [data-list] .ak-msg{text-align:left}
}
@media (max-width:760px){
  [data-list] .ak-table tbody tr{padding:1rem .875rem;gap:.875rem .75rem;align-items:start}
  [data-list] .ak-table td.ak-chiffres{gap:.625rem}
}
@media (max-width:520px){
  [data-list] .ak-table td:is(.ak-first,.ak-etat){grid-column:1/-1}
  [data-list] .ak-etat .ak-state-wrap{flex-direction:row-reverse;justify-content:space-between;flex-wrap:nowrap}
}
/* ═══ Consommation en direct et tableaux du bas (D-095) : sur téléphone, un vrai tableau à trois colonnes au lieu d'une ligne par chiffre ═══ */
.ak-lu{margin-top:.375rem;font-size:.875rem;color:var(--text-3,#6b7280)}
.ak-mini td:nth-child(n+2),.ak-mini th:nth-child(n+2){text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums;width:104px}
.ak-mini .ak-hint{overflow-wrap:anywhere}.ak-mini .ak-vide{text-align:left!important;white-space:normal!important;color:var(--text-3,#6b7280)}
@media (max-width:760px){
  .ak-table.ak-mini{display:table;table-layout:fixed}.ak-mini thead{display:table-header-group!important}.ak-mini tbody{display:table-row-group!important}
  .ak-mini tr{display:table-row!important;padding:0!important}.ak-mini th,.ak-mini td{display:table-cell!important;width:auto!important;padding:11px 8px!important;border-bottom:1px solid var(--border,#e5e7eb)!important;vertical-align:top;font-size:.875rem}
  .ak-mini th{font-size:.875rem;text-align:left}.ak-mini th:first-child,.ak-mini td:first-child{padding-left:14px!important}.ak-mini th:last-child,.ak-mini td:last-child{padding-right:14px!important}
  .ak-mini th:nth-child(n+2),.ak-mini td:nth-child(n+2){width:86px!important;text-align:right}
  .ak-mini tbody tr:last-child td{border-bottom:0!important}.ak-mini td::before{display:none!important}
}
</style>
</head>
<body>
<?php adminSidebar($activePage, $navItems ?? [], $adminInitials, $adminAvatar, $adminName, $adminEmail, $adminId, $totalNotifs); ?>
<div class="main">
<?php adminTopbar('API', 'Administration &rsaquo; API', $totalNotifs, $adminInitials, $adminAvatar, $adminName); ?>
<div class="content api-page">

    <div class="api-kpis" id="apiKpis" aria-live="polite"></div>
    <div class="api-alerts" id="apiAlerts" role="alert"></div>

    <nav class="api-tabs" role="tablist" aria-label="Services">
        <button type="button" class="api-tab" role="tab" data-tab="openrouter">OpenRouter (IA)</button>
        <button type="button" class="api-tab" role="tab" data-tab="serpapi">SerpApi (offres d'emploi)</button>
        <button type="button" class="api-tab" role="tab" data-tab="payments">Moyens de paiement</button>
    </nav>

    <?php foreach ($help as $p => $h): ?>
    <section class="api-pane" data-pane="<?= $p ?>" role="tabpanel">
        <div class="ak-grid">
            <div class="ak-card">
                <div class="ak-head">
                    <div class="ak-ico"><svg viewBox="0 0 24 24"><?= $icons[$h['icon']] ?></svg></div>
                    <div class="ak-ttl"><div class="ak-title"><?= $e($h['title']) ?></div><div class="ak-sub" data-count="<?= $p ?>"></div></div>
                    <div class="ak-head-act">
                        <?php if ($p === 'serpapi'): ?><button type="button" class="ak-btn" data-testall="<?= $p ?>"><svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><path d="M20.5 15a9 9 0 11-2.1-9.4L23 10"/></svg><span>Actualiser les soldes</span></button><?php endif; ?>
                        <a class="ak-btn" href="<?= $e($h['link']) ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg><span>Obtenir une clé</span></a>
                    </div>
                </div>
                <p class="ak-note"><?= $e($h['text']) ?></p>
                <div class="ak-table-wrap" data-list="<?= $p ?>"></div>
            </div>

            <div class="ak-card" id="ak-form-card-<?= $p ?>">
                <div class="ak-head">
                    <div class="ak-ico green"><svg viewBox="0 0 24 24"><?= $icons['plus'] ?></svg></div>
                    <div class="ak-ttl"><div class="ak-title">Ajouter une clé</div><div class="ak-sub">Chiffrée dès l'enregistrement</div></div>
                </div>
                <form class="ak-body api-add" data-provider="<?= $p ?>" autocomplete="off">
                    <div class="ak-editing" hidden><span>Modification de la clé</span><button type="button" data-cancel>Annuler</button></div>
                    <div class="ak-f"><label for="ak-label-<?= $p ?>">Nom</label><input id="ak-label-<?= $p ?>" name="label" maxlength="80" placeholder="ex. Compte principal"></div>
                    <div class="ak-f"><label for="ak-key-<?= $p ?>">Clé *</label>
                        <div class="ak-secret"><input id="ak-key-<?= $p ?>" name="key" type="password" required minlength="16" maxlength="300" placeholder="<?= $e($h['ph']) ?>" data-ph="<?= $e($h['ph']) ?>" spellcheck="false" autocomplete="new-password"><?= $eye ?></div>
                        <small>Chiffrée en base ; la liste n'en montre que le début et la fin. Elle n'est jamais réaffichée : pour la modifier, saisissez la nouvelle clé (champ vide = clé inchangée).</small></div>
                    <?php if ($p === 'openrouter'): ?>
                    <div class="ak-f"><label for="ak-mode">Mode</label><select id="ak-mode" name="mode">
                        <option value="free">Gratuit</option>
                        <option value="optimized">Optimisé</option>
                    </select><small>Gratuit : le modèle gratuit (<?= $e($aiData['free']) ?>) pour tous les services. Optimisé : pour chaque service, le modèle payant le moins cher qui fait bien le travail.</small></div>
                    <?php endif; ?>
                    <?php if ($p === 'serpapi'): ?>
                    <div class="ak-row">
                        <div class="ak-f"><label for="ak-quota">Recherches / mois *</label><input id="ak-quota" name="quota" type="number" inputmode="numeric" min="1" required placeholder="250"></div>
                        <div class="ak-f"><label for="ak-cap">Plafond / jour *</label><input id="ak-cap" name="cap" type="number" inputmode="numeric" min="1" required placeholder="ex. 150"></div>
                    </div>
                    <?php endif; ?>
                    <button type="submit" class="ak-submit"><svg viewBox="0 0 24 24"><?= $icons['plus'] ?></svg>Enregistrer la clé</button>
                    <p class="ak-msg" role="status"></p>
                </form>
            </div>
        </div>

        <?php if ($p === 'serpapi'):
            $capApi = \App\Services\Billing\QuotaRecherche::capacite();
            $plans = \Illuminate\Support\Facades\DB::table('abonnements')->orderBy('prix')->get(); ?>
        <div class="ak-card" style="margin-bottom:1.125rem">
            <div class="ak-head"><div class="ak-ico"><svg viewBox="0 0 24 24"><?= $icons['layers'] ?></svg></div>
                <div class="ak-ttl"><div class="ak-title">Appels par compte, selon l’abonnement</div><div class="ak-sub">Limite de l’API : <?= $capApi['jour'] ?? '?' ?> par jour · <?= $capApi['mois'] ?? '?' ?> par mois</div></div>
                <div class="ak-head-act"><a class="ak-btn" href="<?= BASE_PATH ?>/admin/subscriptions"><span>Régler les abonnements</span></a></div></div>
            <?php if ($capApi['cles_sans_limite'] > 0): ?><p class="ak-note" style="color:var(--bad)"><?= (int) $capApi['cles_sans_limite'] ?> clé(s) active(s) sans limite complète : cliquez « Modifier » et indiquez les recherches par mois et le plafond par jour.</p><?php endif; ?>
            <p class="ak-note">La limite de l’API est partagée par tous les comptes. Chaque compte est en plus arrêté à la limite de son abonnement.</p>
            <div class="ak-table-wrap"><table class="ak-table ak-mini"><thead><tr><th>Abonnement</th><th>Par jour</th><th>Par mois</th></tr></thead><tbody>
                <?php foreach ($plans as $pl):
                    $direct = ! isset($pl->offres_temps_reel) || $pl->offres_temps_reel;
                    $j = isset($pl->appels_jour) ? (int) $pl->appels_jour : null;
                    $m = isset($pl->appels_mois) ? (int) $pl->appels_mois : null;
                    $lim = $direct ? \App\Services\Billing\QuotaRecherche::limitesDe($j, $m) : ['jour' => 0, 'mois' => 0];
                    $note = ! $direct ? '' : ($j === null || $m === null ? ' (à régler)' : ($j > $lim['jour'] || $m > $lim['mois'] ? ' (ramené à la limite API)' : '')); ?>
                <tr><td data-label="Abonnement"><span class="ak-name"><?= $e($pl->nom) ?></span><?= $e($note) ?></td><td data-label="Par jour"><?= (int) $lim['jour'] ?></td><td data-label="Par mois"><?= (int) $lim['mois'] ?></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
            <div class="ak-table-wrap"><table class="ak-table ak-mini"><thead><tr><th>Comptes actifs aujourd’hui</th><th>Aujourd’hui</th><th>Ce mois</th></tr></thead><tbody id="apiComptes"><?= $lignesComptes() ?></tbody></table></div>
        </div>
        <?php endif; ?>

        <?php if ($p === 'openrouter'): ?>
        <div class="ak-card ak-ai" id="apiAi">
            <div class="ak-head">
                <div class="ak-ico"><svg viewBox="0 0 24 24"><?= $icons['layers'] ?></svg></div>
                <div class="ak-ttl"><div class="ak-title">Modèle utilisé par chaque service</div><div class="ak-sub" id="apiAiMode"></div></div>
            </div>
            <p class="ak-note">Le mode se règle sur la clé active. En mode Optimisé, le site retient pour chaque service le modèle le moins cher parmi ceux qui font bien ce travail
               (prix lus sur OpenRouter) ; si ce modèle ne répond pas, il essaie le suivant, puis le modèle gratuit. Pour imposer un modèle, écrivez-le au format fournisseur/modèle ; laissez vide pour le choix automatique.</p>
            <div class="ak-table-wrap"><table class="ak-table"><thead><tr><th>Service</th><th class="ak-need">Ce qu'il fait</th><th>Modèle utilisé</th></tr></thead><tbody id="apiAiRows"></tbody></table></div>
        </div>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>

    <section class="api-pane" data-pane="payments" role="tabpanel">
        <!-- Même formulaire que la page « Moyens de paiement » (ajout, modification, mode live / sandbox, activation, suppression), affiché ici sans menu -->
        <div class="api-payload" id="apiPayLoad">Chargement des moyens de paiement…</div>
        <iframe class="api-payframe" id="apiPayFrame" title="Moyens de paiement" data-src="<?= BASE_PATH ?>/admin/payment-methods?embed=1" hidden></iframe>
    </section>
</div>
</div>
<script>
(function () {
  var KEYS = <?= json_encode($keys, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var ENV = <?= json_encode($envHints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var ENVM = <?= json_encode(array_map(fn ($p) => ApiKeyStore::mask(ApiKeyStore::envKey($p), (string) ($envHints[$p] ?? '')), array_combine(array_keys(ApiKeyStore::PROVIDERS), array_keys(ApiKeyStore::PROVIDERS))), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var AI = <?= json_encode($aiData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var GLOBAL = <?= json_encode($serpGlobal, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var TABS = ['openrouter', 'serpapi', 'payments'];
<?php $payRows = \Illuminate\Support\Facades\DB::table('moyens_paiements')->pluck('active'); ?>
var PAY = { active: <?= $payRows->filter()->count() ?>, total: <?= $payRows->count() ?> };
// le cadre « Moyens de paiement » annonce chaque ajout, activation ou suppression
window.addEventListener('message', function (e) {
  if (e.origin !== location.origin || !e.data) { return; }
  if (typeof e.data.phPayPlein === 'boolean') {
    // fenêtre ouverte dans le cadre : il couvre tout l'écran ; sa place reste gardée dans la page
    var fr = document.getElementById('apiPayFrame'); if (e.source !== fr.contentWindow) { return; }
    if (e.data.phPayPlein) { fr.parentNode.style.minHeight = fr.parentNode.offsetHeight + 'px'; }
    document.documentElement.classList.toggle('pay-plein', e.data.phPayPlein);
    if (!e.data.phPayPlein) { fr.parentNode.style.minHeight = ''; }
    return;
  }
  if (!e.data.phPay) { return; }
  PAY = e.data.phPay; summary();
});
  var SVG = {
    test: '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>',
    del: '<svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>',
    save: '<svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>',
    edit: '<svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>',
    warn: '<svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
  };
  var STATE = { ok: 'Opérationnelle', warn: 'Proche de la limite', limit: 'Limite atteinte', off: 'Désactivée' };
  function toast(m, ok) { if (typeof showToast === 'function' && m) { showToast(m, ok ? 'success' : 'error'); } }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function fmt(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0'); }
  function pct(a, b) { return b > 0 ? Math.min(100, Math.round(a * 100 / b)) : 0; }
  function level(p) { return p >= 100 ? 'limit' : (p >= 80 ? 'warn' : ''); }
  function post(body) {
    return fetch(location.pathname, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return { success: false, message: 'Réponse invalide.' }; }); });
  }

  /* ───────── Onglets : mémorisés (adresse + stockage local), sans clignotement ───────── */
  function currentTab() { var t = document.documentElement.getAttribute('data-tab'); return TABS.indexOf(t) > -1 ? t : 'openrouter'; }
  function setTab(t, fromHash) {
    if (TABS.indexOf(t) < 0) { t = 'openrouter'; }
    document.documentElement.setAttribute('data-tab', t);
    document.querySelectorAll('.api-tab').forEach(function (b) {
      var on = b.getAttribute('data-tab') === t;
      b.setAttribute('aria-selected', on ? 'true' : 'false'); b.tabIndex = on ? 0 : -1;
      if (on && b.scrollIntoView) { try { b.scrollIntoView({ inline: 'center', block: 'nearest' }); } catch (e) {} }
    });
    try { localStorage.setItem('ph_api_tab', t); } catch (e) {}
    if (!fromHash) { try { history.replaceState(null, '', location.pathname + location.search + '#' + t); } catch (e) {} }
    if (t === 'payments') { loadPay(); }
  }
  document.querySelectorAll('.api-tab').forEach(function (b) { b.addEventListener('click', function () { setTab(b.getAttribute('data-tab')); }); });
  window.addEventListener('hashchange', function () { var h = (location.hash || '').slice(1); if (TABS.indexOf(h) > -1) { setTab(h, true); } });
  document.querySelector('.api-tabs').addEventListener('keydown', function (e) {   // flèches gauche / droite entre onglets
    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') { return; }
    var i = TABS.indexOf(currentTab()) + (e.key === 'ArrowRight' ? 1 : -1);
    setTab(TABS[(i + TABS.length) % TABS.length]); var b = document.querySelector('.api-tab[data-tab="' + currentTab() + '"]'); if (b) { b.focus(); }
  });

  /* Moyens de paiement : chargé seulement quand l'onglet est ouvert ; hauteur suivant le contenu */
  function loadPay() {
    var fr = document.getElementById('apiPayFrame'), ld = document.getElementById('apiPayLoad');
    if (!fr || fr.getAttribute('src')) { return; }
    fr.addEventListener('load', function () {
      if (ld) { ld.hidden = true; } fr.hidden = false;
      var fit = function () { if (document.documentElement.classList.contains('pay-plein')) { return; } try { fr.style.height = Math.max(window.innerWidth < 760 ? 520 : 640, fr.contentDocument.documentElement.scrollHeight) + 'px'; } catch (e) {} };
      fit(); try { new ResizeObserver(fit).observe(fr.contentDocument.body); } catch (e) { setInterval(fit, 1000); }
    });
    fr.setAttribute('src', fr.getAttribute('data-src'));
  }

  /* Œil : afficher / masquer la clé saisie */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-eye]'); if (!b) { return; }
    var i = b.parentNode.querySelector('input'); if (!i) { return; }
    var show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    b.classList.toggle('on', show);
    b.setAttribute('aria-label', show ? 'Masquer la clé' : 'Afficher la clé');
    i.focus();
  });

  /* ───────── Consommation ───────── */
  function meter(label, used, max) {
    var p = pct(used, max), c = level(p);
    return '<div class="ak-use"><div class="ak-use-row"><span>' + label + '</span><b class="' + c + '">' + fmt(used) + ' / ' + fmt(max) + '</b></div><div class="ak-bar ' + c + '"><i style="width:' + p + '%"></i></div></div>';
  }
  function plain(label, val, c) { return '<div class="ak-use"><div class="ak-use-row"><span>' + label + '</span><b class="' + (c || '') + '">' + val + '</b></div></div>'; }
  function dateFr(d) { var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(d || ''); return m ? m[3] + '/' + m[2] + '/' + m[1] : ''; }
  function ilya(s) { return s < 5 ? 'à l\u2019instant' : (s < 60 ? 'il y a ' + s + ' s' : (s < 3600 ? 'il y a ' + Math.floor(s / 60) + ' min' : (s < 86400 ? 'il y a ' + Math.floor(s / 3600) + ' h' : 'il y a ' + Math.floor(s / 86400) + ' j'))); }
  function lu(k, nom) { return k.left_ago === null || k.left_ago === undefined ? '<div class="ak-lu">Pas encore lu chez ' + nom + '</div>' : '<div class="ak-lu">Lu chez ' + nom + ' <time data-lu="' + (Date.now() - k.left_ago * 1000) + '">' + ilya(k.left_ago) + '</time></div>'; }
  function dollars(n) { return n === null || n === undefined ? '–' : (n > 0 && n < 0.01 ? 'moins de 0,01 $' : n.toFixed(2).replace('.', ',') + ' $'); }
  /* Les chiffres du service passent en premier : la clé peut servir ailleurs que sur ce site. */
  function usageCell(k) {
    var s = k.service, h = '';
    if (s && s.quota && s.utilise !== null) {
      h += meter('Utilisées ce mois', s.utilise, s.quota) + plain('Restantes', fmt(s.reste === null ? Math.max(0, s.quota - s.utilise) : s.reste), s.reste !== null && s.reste <= 0 ? 'limit' : (s.reste !== null && s.reste <= 20 ? 'warn' : ''));
      if (s.renouvellement) { h += plain('Remise à zéro', dateFr(s.renouvellement)); }
      if (k.monthly_quota && k.monthly_quota !== s.quota) { h += plain('Votre limite du mois', fmt(k.monthly_quota), k.used_month >= k.monthly_quota ? 'limit' : ''); }
    } else {
      h += k.monthly_quota ? meter('Ce mois', k.used_month, k.monthly_quota) : plain('Ce mois', fmt(k.used_month) + ' appel' + (k.used_month > 1 ? 's' : ''));
      if (k.left !== null && k.left !== undefined) { h += plain('Solde du service', fmt(k.left) + ' restante' + (k.left > 1 ? 's' : ''), k.left <= 0 ? 'limit' : (k.left <= 20 ? 'warn' : '')); }
    }
    h += k.daily_cap ? meter('Aujourd\u2019hui, par le site', k.used_today, k.daily_cap) : plain('Aujourd\u2019hui, par le site', fmt(k.used_today));
    return h + lu(k, 'SerpApi');
  }
  function depenseIa(k) {
    var s = k.service; if (!s) { return lu(k, 'OpenRouter'); }
    return (s.gratuites_max ? meter('Demandes gratuites du jour', s.gratuites || 0, s.gratuites_max) + plain('Remise à zéro', 'chaque nuit à 0 h UTC') : '')
      + (typeof s.compte_achete === 'number' ? plain('Solde du compte', dollars(Math.max(0, s.compte_achete - (s.compte_depense || 0))) + ' sur ' + dollars(s.compte_achete) + ' achetés') : '')
      + plain('Dépensé aujourd\u2019hui', dollars(s.jour)) + plain('Dépensé ce mois', dollars(s.mois)) + (s.credit_reste !== null && s.credit_reste !== undefined ? plain('Crédit restant de la clé', dollars(s.credit_reste), s.credit_reste <= 0 ? 'limit' : '') : '')
      + plain('Offre', s.gratuit ? 'Gratuite' : 'Payante') + lu(k, 'OpenRouter');
  }

  /* Début de la clé, trois points, fin de la clé : assez pour la reconnaître, jamais la clé entière. */
  function cle(masque, fin) { var m = /^(.*?)•+(.*)$/.exec(masque || ''); return esc((m ? m[1] : '') + '…' + (m && m[2] ? m[2] : (fin || ''))); }

  function render(p) {
    var box = document.querySelector('[data-list="' + p + '"]'), list = KEYS[p] || [];
    var count = document.querySelector('[data-count="' + p + '"]');
    var on = list.filter(function (k) { return k.active; }).length, lim = list.filter(function (k) { return k.state === 'limit'; }).length;
    if (count) { count.textContent = list.length ? list.length + ' clé' + (list.length > 1 ? 's' : '') + ' · ' + on + ' active' + (on > 1 ? 's' : '') + (lim ? ' · ' + lim + ' en limite' : '') : 'Aucune clé enregistrée'; }
    var col2 = p === 'openrouter' ? 'Mode' : 'Utilisation';
    var rows = '';
    if (ENV[p]) {
      rows += '<tr data-id="0"><td class="ak-first"><span class="ak-name">Fichier .env</span><span class="ak-hint">' + cle(ENVM[p], ENV[p]) + '</span></td>'
        + '<td class="ak-chiffres" data-label="' + col2 + '"><span class="ak-hint" style="margin:0">Réglages du fichier .env</span></td>'
        + '<td class="ak-etat" data-label="État"><div class="ak-state-wrap"><span class="ak-state env"><i></i>' + (on ? 'Non utilisée' : 'Utilisée') + '</span></div></td>'
        + '<td class="ak-acts"><div class="ak-actions"><button type="button" class="ak-btn" data-act="test">' + SVG.test + '<span>Tester</span></button></div><p class="ak-msg"></p></td></tr>';
    }
    rows += list.map(function (k) {
      var c2 = p === 'openrouter'
        ? '<label class="ak-mode">Mode <select class="ak-sel" data-act="mode" aria-label="Mode de la clé"><option value="free"' + (k.mode === 'optimized' ? '' : ' selected') + '>Gratuit</option><option value="optimized"' + (k.mode === 'optimized' ? ' selected' : '') + '>Optimisé</option></select></label>' + depenseIa(k)
        : usageCell(k);
      var st = k.state || (k.active ? 'ok' : 'off');
      return '<tr data-id="' + k.id + '"' + (st === 'limit' ? ' class="is-limit"' : '') + '><td class="ak-first"><span class="ak-name">' + esc(k.label) + '</span><span class="ak-hint">' + cle(k.masked, k.hint) + '</span></td>'
        + '<td class="ak-chiffres" data-label="' + col2 + '">' + c2 + '</td>'
        + '<td class="ak-etat" data-label="État"><div class="ak-state-wrap"><label class="ak-toggle" title="' + (k.active ? 'Active : cliquer pour désactiver' : 'Désactivée : cliquer pour activer') + '"><input type="checkbox" data-act="toggle"' + (k.active ? ' checked' : '') + ' aria-label="Clé active"><span></span></label>'
        + '<span class="ak-state ' + st + '"><i></i>' + STATE[st] + '</span></div>'
        + (k.reason && k.reason !== STATE[st] && st !== 'ok' && st !== 'off' ? '<span class="ak-reason ' + (st === 'warn' ? 'warn' : '') + '">' + esc(k.reason) + '</span>' : '') + '</td>'
        + '<td class="ak-acts"><div class="ak-actions"><button type="button" class="ak-btn" data-act="test">' + SVG.test + '<span>Tester</span></button>'
        + '<button type="button" class="ak-btn edit" data-act="edit">' + SVG.edit + '<span>Modifier</span></button>'
        + '<button type="button" class="ak-btn danger" data-act="delete">' + SVG.del + '<span>Supprimer</span></button></div><p class="ak-msg"></p></td></tr>';
    }).join('');
    box.innerHTML = rows
      ? '<table class="ak-table"><thead><tr><th>Clé</th><th>' + col2 + '</th><th>État</th><th>Actions</th></tr></thead><tbody>' + rows + '</tbody></table>'
      : '<div class="ak-empty">Aucune clé enregistrée. Ajoutez-en une avec le formulaire.</div>';
    summary();
  }

  /* ───────── Tableau de bord, alertes rouges et pastilles des onglets ───────── */
  function summary() {
    var sk = KEYS.serpapi || [], ok = KEYS.openrouter || [];
    var act = sk.concat(ok).filter(function (k) { return k.active; }).length + PAY.active, tot = sk.length + ok.length + PAY.total;
    var limited = sk.filter(function (k) { return k.active && k.state === 'limit'; });
    var usableDb = sk.filter(function (k) { return k.active && k.state !== 'limit'; }).length;
    var serpUsable = usableDb > 0 || !!ENV.serpapi;
    var gp = pct(GLOBAL.used, GLOBAL.max), gOut = GLOBAL.max > 0 && GLOBAL.used >= GLOBAL.max;
    var alerts = [];
    if (!serpUsable) {
      alerts.push({ c: 'bad', t: 'Recherche d\u2019offres suspendue', m: sk.length ? 'Toutes les clés SerpApi ont atteint leur limite (plafond du jour, quota du mois ou solde épuisé) : plus aucune recherche n\u2019est possible. Ajoutez une clé, augmentez un quota ou attendez la remise à zéro.' : 'Aucune clé SerpApi n\u2019est enregistrée : le détecteur d\u2019offres ne peut pas chercher.', tab: 'serpapi' });
    } else if (limited.length) {
      alerts.push({ c: 'warn', t: limited.length + ' clé' + (limited.length > 1 ? 's' : '') + ' SerpApi en limite', m: 'La clé suivante prend le relais. Pensez à recharger ou à ajouter une clé avant la prochaine coupure.', tab: 'serpapi' });
    }
    if (gOut) { alerts.push({ c: 'bad', t: 'Budget du jour épuisé', m: 'Le budget global de recherches du jour est atteint (' + fmt(GLOBAL.used) + ' / ' + fmt(GLOBAL.max) + ') : les recherches reprennent demain.', tab: 'serpapi' }); }
    document.getElementById('apiAlerts').innerHTML = alerts.map(function (a) {
      return '<div class="api-alert ' + (a.c === 'warn' ? 'warn' : '') + '">' + SVG.warn + '<div><b>' + esc(a.t) + '</b>' + esc(a.m) + '</div><button type="button" data-goto="' + a.tab + '">Voir</button></div>';
    }).join('');
    var serpCls = (!serpUsable || gOut) ? 'bad' : (limited.length || gp >= 80 ? 'warn' : (sk.length || ENV.serpapi ? 'ok' : ''));
    var orCls = (ok.some(function (k) { return k.active; }) || ENV.openrouter) ? 'ok' : 'bad';
    setDot('serpapi', serpCls); setDot('openrouter', orCls); setDot('payments', PAY.active ? 'ok' : (PAY.total ? 'bad' : ''));
    var kpi = function (c, label, big, sub, extra) { return '<div class="api-kpi ' + c + '"><small>' + label + '</small><b>' + big + '</b>' + (sub ? '<span>' + sub + '</span>' : '') + (extra || '') + '</div>'; };
    document.getElementById('apiKpis').innerHTML =
      kpi(act ? 'ok' : 'warn', 'Clés actives', act + (tot ? ' / ' + tot : ''), 'OpenRouter, SerpApi et paiement')
      + (GLOBAL.max > 0 ? kpi(gOut ? 'bad' : (gp >= 80 ? 'warn' : 'ok'), 'Recherches du jour', fmt(GLOBAL.used) + ' / ' + fmt(GLOBAL.max), gOut ? 'Budget épuisé, reprise demain' : gp + ' % du budget global', '<div class="ak-bar ' + level(gp) + '"><i style="width:' + gp + '%"></i></div>')
                        : kpi('', 'Recherches du jour', fmt(GLOBAL.used), 'Aucun budget global défini'))
      + kpi(limited.length || !serpUsable ? 'bad' : 'ok', 'Clés SerpApi en limite', limited.length ? String(limited.length) : 'Aucune', serpUsable ? 'Recherche d\u2019offres opérationnelle' : 'Recherche d\u2019offres suspendue')
      + kpi('', 'Intelligence artificielle', AI.mode === 'optimized' ? 'Optimisé' : 'Gratuit', AI.mode === 'optimized' ? 'Modèle adapté à chaque service' : 'Modèle gratuit pour tout');
  }
  function setDot(t, c) { var d = document.querySelector('[data-dot="' + t + '"]'); if (d) { d.className = 'api-dot' + (c ? ' ' + c : ''); } }
  document.addEventListener('click', function (e) { var g = e.target.closest('[data-goto]'); if (g) { setTab(g.getAttribute('data-goto')); window.scrollTo({ top: 0, behavior: 'smooth' }); } });

  Object.keys(KEYS).forEach(render);

  /* ───────── En direct (D-095) : l'état revient toutes les 8 s tant que la page est regardée ───────── */
  var enCours = false;
  function occupee(p) {   // une clé en cours d'essai ou un menu ouvert ne sont pas redessinés sous le doigt
    var b = document.querySelector('[data-list="' + p + '"]');
    return !b || b.contains(document.activeElement) && /SELECT|INPUT/.test(document.activeElement.tagName) || !!b.querySelector('button[disabled],tr.is-editing');
  }
  function direct() {
    var t = currentTab();
    if (enCours || document.hidden || t === 'payments') { return; }
    enCours = true;
    post({ action: 'etat', provider: t }).then(function (r) {
      if (!r || !r.success) { return; }
      GLOBAL = r.global || GLOBAL;
      Object.keys(r.keys || {}).forEach(function (p) {
        if (occupee(p)) { return; }
        var sans = function (l) { return JSON.stringify((l || []).map(function (k) { var c = Object.assign({}, k); delete c.left_ago; return c; })); };
        var change = sans(r.keys[p]) !== sans(KEYS[p]); KEYS[p] = r.keys[p]; if (change) { render(p); }
      });
      var c = document.getElementById('apiComptes'); if (c && r.comptes && c.innerHTML !== r.comptes) { c.innerHTML = r.comptes; }
      summary();
    }).catch(function () {}).then(function () { enCours = false; });
  }
  setInterval(direct, 8000); setTimeout(direct, 400);
  document.addEventListener('visibilitychange', direct);
  document.querySelectorAll('.api-tab').forEach(function (b) { b.addEventListener('click', function () { setTimeout(direct, 50); }); });
  setInterval(function () { document.querySelectorAll('time[data-lu]').forEach(function (x) { x.textContent = ilya(Math.max(0, Math.round((Date.now() - x.getAttribute('data-lu')) / 1000))); }); }, 1000);

  /* ───────── Modèles par service (OpenRouter) ───────── */
  function renderAi() {
    var rows = document.getElementById('apiAiRows'); if (!rows) { return; }
    var opt = AI.mode === 'optimized';
    document.getElementById('apiAiMode').textContent = opt ? 'Mode Optimisé : un modèle adapté à chaque service' : 'Mode Gratuit : le même modèle gratuit pour tout';
    rows.innerHTML = AI.services.map(function (s) {
      var c = s.candidates.map(function (x) { return esc(x.id) + (x.per1000 != null ? ' (' + x.per1000 + ' $ / 1 000 appels)' : ''); }).join(' · ');
      return '<tr data-svc="' + esc(s.key) + '"><td class="ak-first"><span class="ak-name">' + esc(s.label) + '</span></td><td class="ak-need" data-label="Ce qu\u2019il fait">' + esc(s.need) + '</td><td data-label="Modèle utilisé">'
        + (opt ? '<code>' + esc(s.model) + '</code><small>Du moins cher au plus cher : ' + c + '</small>'
               + '<div class="ak-md"><input list="apiAiList_' + esc(s.key) + '" value="' + esc(s.forced) + '" placeholder="Choix automatique" aria-label="Modèle imposé">'
               + '<datalist id="apiAiList_' + esc(s.key) + '">' + s.candidates.map(function (x) { return '<option value="' + esc(x.id) + '">'; }).join('') + '</datalist>'
               + '<button type="button" class="ak-btn" data-act="model">' + SVG.save + '<span>Enregistrer</span></button></div><p class="ak-msg"></p>'
               : '<code>' + esc(AI.free) + '</code>')
        + '</td></tr>';
    }).join('');
    summary();
  }
  renderAi();
  function takeAi(r) { if (r && r.ai) { AI.mode = r.ai.mode; AI.services = r.ai.services; renderAi(); } }

  var aiRows = document.getElementById('apiAiRows');
  if (aiRows) {
    aiRows.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-act=model]'); if (!btn) { return; }
      var tr = btn.closest('tr'), msg = tr.querySelector('.ak-msg'), inp = tr.querySelector('input');
      btn.disabled = true;
      post({ action: 'model', provider: 'openrouter', service: tr.getAttribute('data-svc'), model: inp.value.trim() }).then(function (r) {
        if (r.ai) { takeAi(r); toast(inp.value.trim() ? 'Modèle enregistré : ' + inp.value.trim() : 'Choix automatique rétabli', true); return; }
        toast(r.message || 'Échec de l\u2019enregistrement.', false);
        msg.className = 'ak-msg err'; msg.textContent = r.message || '';
      }).then(function () { btn.disabled = false; });
    });
  }

  /* « Actualiser les soldes » : teste chaque clé SerpApi l'une après l'autre (aucune recherche consommée) */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-testall]'); if (!b) { return; }
    var p = b.getAttribute('data-testall'), ids = (KEYS[p] || []).map(function (k) { return k.id; });
    if (!ids.length) { toast('Aucune clé à vérifier.', false); return; }
    b.disabled = true; var done = 0, bad = 0;
    (function next() {
      if (!ids.length) { b.disabled = false; toast(bad ? bad + ' clé(s) refusée(s) sur ' + done : 'Soldes actualisés (' + done + ' clé' + (done > 1 ? 's' : '') + ')', !bad); return; }
      post({ action: 'test', id: ids.shift(), provider: p }).then(function (r) {
        done++; if (!r.success) { bad++; }
        if (r.keys) { KEYS[p] = r.keys; render(p); }
        next();
      });
    })();
  });

  document.querySelectorAll('[data-list]').forEach(function (box) {
    var p = box.getAttribute('data-list');
    function rowOf(el) { var row = el.closest('[data-id]'); return { row: row, id: +row.getAttribute('data-id'), msg: row.querySelector('.ak-msg') }; }
    box.addEventListener('change', function (e) {
      var el = e.target.closest('[data-act=mode], [data-act=toggle]'); if (!el) { return; }
      var r0 = rowOf(el), act = el.getAttribute('data-act');
      el.disabled = true;
      post(act === 'mode' ? { action: 'mode', id: r0.id, mode: el.value, provider: p } : { action: 'toggle', id: r0.id, provider: p }).then(function (r) {
        takeAi(r);
        if (r.keys) { KEYS[p] = r.keys; render(p); toast(act === 'mode' ? 'Mode ' + (el.value === 'optimized' ? 'Optimisé' : 'Gratuit') + ' enregistré' : (el.checked ? 'Clé activée' : 'Clé désactivée'), true); return; }
        toast(r.message || 'Échec.', false);
        el.disabled = false; r0.msg.className = 'ak-msg err'; r0.msg.textContent = r.message || 'Échec.';
      });
    });
    box.addEventListener('click', function (e) {
      var btn = e.target.closest('button[data-act]'); if (!btn) { return; }
      var r0 = rowOf(btn), act = btn.getAttribute('data-act');
      if (act === 'edit') { edit(p, r0.id, btn); return; }
      if (act === 'delete') {
        var ask = typeof customConfirm === 'function' ? customConfirm('Cette clé sera supprimée définitivement.', { title: 'Supprimer la clé ?', okText: 'Supprimer' }) : Promise.resolve(confirm('Supprimer cette clé ? Cette action est définitive.'));
        ask.then(function (yes) { if (yes) { run(); } });
        return;
      }
      run();
      function run() {
        btn.disabled = true; if (act === 'test') { r0.msg.className = 'ak-msg'; r0.msg.textContent = 'Vérification…'; }
        post({ action: act, id: r0.id, provider: p }).then(function (r) {
          takeAi(r);
          if (act === 'test') { toast(r.message || (r.success ? 'Clé valide' : 'Échec du test'), !!r.success); }
          if (r.keys) { KEYS[p] = r.keys; render(p); if (act === 'delete') { toast('Clé supprimée', true); } return; }
          if (act !== 'test') { toast(r.message || 'Échec.', false); }
          r0.msg.className = 'ak-msg ' + (r.success ? 'ok' : 'err'); r0.msg.textContent = r.message || '';
          btn.disabled = false;
        });
      }
    });
  });

  /* Modifier : le formulaire se remplit avec les réglages ; la clé n'est jamais réaffichée (champ vide = clé inchangée). */
  function formOf(p) { return document.querySelector('.api-add[data-provider="' + p + '"]'); }
  function endEdit(f) {
    f.removeAttribute('data-edit'); f.key.required = true; f.key.placeholder = f.key.getAttribute('data-ph') || f.key.placeholder; f.querySelector('.ak-editing').hidden = true;
    f.querySelector('.ak-submit').lastChild.textContent = 'Enregistrer la clé';
    var t = f.closest('.ak-card').querySelector('.ak-title'); if (t) { t.textContent = 'Ajouter une clé'; }
    document.querySelectorAll('tr.is-editing').forEach(function (r) { r.classList.remove('is-editing'); });
  }
  function edit(p, id, btn) {
    btn.disabled = true;
    post({ action: 'details', id: id, provider: p }).then(function (r) {
      btn.disabled = false;
      if (!r.success || !r.key) { toast(r.message || 'Clé illisible.', false); return; }
      var f = formOf(p), k = r.key; if (!f) { return; }
      f.reset(); f.setAttribute('data-edit', String(k.id));
      f.label.value = k.label || ''; f.key.value = ''; f.key.type = 'password'; f.key.required = false; f.key.placeholder = '•••• ' + (k.hint || '') + ' — laisser vide pour garder la clé actuelle';
      var eb = f.querySelector('[data-eye]'); if (eb) { eb.classList.remove('on'); eb.setAttribute('aria-label', 'Afficher la clé'); }
      if (f.mode) { f.mode.value = k.mode || 'free'; }
      if (f.quota) { f.quota.value = k.monthly_quota || ''; }
      if (f.cap) { f.cap.value = k.daily_cap || ''; }
      var bar = f.querySelector('.ak-editing'); bar.hidden = false; bar.firstChild.textContent = 'Modification de « ' + (k.label || 'clé') + ' »';
      f.querySelector('.ak-submit').lastChild.textContent = 'Enregistrer les modifications';
      var t = f.closest('.ak-card').querySelector('.ak-title'); if (t) { t.textContent = 'Modifier la clé'; }
      document.querySelectorAll('tr.is-editing').forEach(function (x) { x.classList.remove('is-editing'); });
      var row = btn.closest('tr'); if (row) { row.classList.add('is-editing'); }
      f.scrollIntoView({ behavior: 'smooth', block: 'center' }); f.label.focus({ preventScroll: true });
    });
  }
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-cancel]'); if (!c) { return; }
    var f = c.closest('.api-add'); endEdit(f); f.reset(); f.key.type = 'password';
  });
  document.querySelectorAll('.api-add').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var p = f.getAttribute('data-provider'), msg = f.querySelector('.ak-msg'), btn = f.querySelector('button[type=submit]');
      var eid = +(f.getAttribute('data-edit') || 0);
      var body = { action: eid ? 'update' : 'add', id: eid, provider: p, label: f.label.value, key: f.key.value };
      if (f.mode) { body.mode = f.mode.value; }
      if (f.quota && f.quota.value) { body.quota = +f.quota.value; }
      if (f.cap && f.cap.value) { body.cap = +f.cap.value; }
      btn.disabled = true;
      post(body).then(function (r) {
        msg.className = 'ak-msg ' + (r.success ? 'ok' : 'err'); msg.textContent = r.message || '';
        toast(r.message || (r.success ? 'Clé enregistrée' : 'Échec.'), !!r.success);
        takeAi(r);
        if (r.success) {
          endEdit(f); f.reset(); f.key.type = 'password';
          var eb = f.querySelector('[data-eye]'); if (eb) { eb.classList.remove('on'); eb.setAttribute('aria-label', 'Afficher la clé'); }
          KEYS[p] = r.keys || []; render(p);
        }
      }).then(function () { btn.disabled = false; });
    });
  });

  setTab(currentTab(), true);   // état initial (onglet déjà affiché par le CSS : on ne fait que synchroniser pastilles et chargement)
})();
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<?php adminFooterScripts(); ?>
</body>
</html>