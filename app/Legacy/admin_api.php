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
requireAdminPerm('settings');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ph_header('Content-Type: application/json');
    ph_header('Cache-Control: no-store');
    $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
    $act = (string) ($in['action'] ?? '');
    $id = (int) ($in['id'] ?? 0);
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
    if ($out['success'] && in_array($act, ['add', 'update', 'toggle', 'delete', 'mode'], true)) {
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
<link rel="stylesheet" href="<?= rtrim((string) BASE_PATH, '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
<?php adminCSS(); ?>
<style>
/* Même présentation que la page « Moyens de paiement » (cartes à en-tête, tableau, interrupteur, boutons à icône), en version sobre :
   pas de majuscules, pas de pastilles arrondies, pas d'ombre colorée ni d'effet de soulèvement. */
.api-tabs{display:flex;gap:6px;margin-bottom:18px;flex-wrap:wrap;border-bottom:1px solid var(--border,#e5e7eb)}
.api-tab{padding:10px 14px;border:0;border-bottom:2px solid transparent;margin-bottom:-1px;background:none;font:inherit;font-weight:600;font-size:13.5px;color:var(--text-2,#4b5563);cursor:pointer}
.api-tab:hover{color:var(--text,#111827)}
.api-tab.on{border-bottom-color:var(--accent,#173dff);color:var(--accent,#173dff)}
.api-pane[hidden]{display:none}
.api-payframe{display:block;width:100%;min-height:640px;border:0;background:transparent}
.ak-grid{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(0,1fr);gap:20px;margin-bottom:20px;align-items:start}
.ak-card{background:var(--surface,#fff);border:1px solid var(--border,#e5e7eb);border-radius:var(--radius,10px);overflow:hidden}
.ak-head{padding:16px 20px;border-bottom:1px solid var(--border,#e5e7eb);display:flex;align-items:center;gap:10px}
.ak-ico{width:34px;height:34px;border-radius:var(--radius-sm,8px);display:flex;align-items:center;justify-content:center;flex-shrink:0;background:var(--accent-soft,#eef2ff);color:var(--accent,#173dff)}
.ak-ico.green{background:var(--success-soft,#dcfce7);color:var(--success,#16a34a)}
.ak-ico svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2}
.ak-title{font-size:14px;font-weight:600;color:var(--text,#111827)}
.ak-sub{font-size:12px;color:var(--text-3,#6b7280);margin-top:1px}
.ak-head .ak-link{margin-left:auto;font-size:12.5px;font-weight:600;color:var(--accent,#173dff);text-decoration:none;white-space:nowrap}
.ak-head .ak-link:hover{text-decoration:underline}
.ak-body{padding:16px 20px}
.ak-note{font-size:12.5px;color:var(--text-3,#6b7280);line-height:1.5;margin:0;padding:12px 20px;border-bottom:1px solid var(--border,#e5e7eb);background:var(--bg,#f9fafb)}
.ak-table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch}
.ak-table{width:100%;border-collapse:collapse}
.ak-table th{padding:10px 14px;text-align:left;font-size:12px;font-weight:600;color:var(--text-3,#6b7280);background:var(--bg,#f9fafb);border-bottom:1px solid var(--border,#e5e7eb);white-space:nowrap}
.ak-table td{padding:11px 14px;border-bottom:1px solid var(--border,#e5e7eb);font-size:13px;vertical-align:middle}
.ak-table tr:last-child td{border-bottom:0}
.ak-name{font-weight:600;color:var(--text,#111827)}
.ak-hint{display:block;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:var(--text-3,#6b7280);margin-top:2px}
.ak-badge{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;font-weight:600;padding:3px 8px;border-radius:6px;background:var(--bg,#f3f4f6);color:var(--text-2,#4b5563);white-space:nowrap}
.ak-badge.env{background:var(--warning-soft,#fef3c7);color:#92400e}
.ak-sel{padding:6px 8px;border:1.5px solid var(--border,#e5e7eb);border-radius:var(--radius-sm,8px);font:inherit;font-size:12.5px;background:var(--surface,#fff);color:var(--text,#111827);cursor:pointer}
.ak-actions{display:flex;gap:6px;flex-wrap:wrap}
.ak-btn{display:inline-flex;align-items:center;gap:5px;padding:6px 11px;border-radius:var(--radius-sm,8px);font:inherit;font-size:12px;font-weight:600;border:1.5px solid var(--border,#e5e7eb);background:var(--surface,#fff);color:var(--text-2,#4b5563);cursor:pointer;white-space:nowrap}
.ak-btn:hover{border-color:var(--accent,#173dff);color:var(--accent,#173dff)}
.ak-btn.danger{color:#dc2626;border-color:rgba(220,38,38,.35)}
.ak-btn.danger:hover{border-color:#dc2626;color:#fff;background:#dc2626}
html[data-theme="dark"] .ak-btn.danger{color:#f87171;border-color:rgba(248,113,113,.55);background:rgba(239,68,68,.12)}
html[data-theme="dark"] .ak-btn.danger:hover{color:#fff;background:#dc2626;border-color:#dc2626}
.ak-btn.edit{color:var(--accent,#173dff)}
.ak-editing{display:flex;align-items:center;justify-content:space-between;gap:10px;margin:0 0 14px;padding:9px 12px;border-radius:var(--radius-sm,8px);background:var(--accent-soft,#eef2ff);color:var(--accent,#173dff);font-size:12.5px;font-weight:600}
.ak-editing[hidden]{display:none}.ak-editing button{border:0;background:none;color:inherit;font:inherit;text-decoration:underline;cursor:pointer}
tr.is-editing td{background:var(--accent-soft,#eef2ff)}
.ak-btn svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2}
.ak-btn[disabled]{opacity:.55;cursor:progress}
.ak-msg{font-size:12px;margin:6px 0 0;color:var(--text-3,#6b7280)}
.ak-msg:empty{display:none}
.ak-msg.ok{color:var(--success,#16a34a)}.ak-msg.err{color:var(--danger,#dc2626)}
.ak-empty{text-align:center;padding:30px 20px;color:var(--text-3,#6b7280);font-size:13px}
/* interrupteur Actif (même rendu que la page Moyens de paiement) */
.ak-toggle{position:relative;display:inline-block;width:38px;height:22px;flex-shrink:0;vertical-align:middle}
.ak-toggle input{opacity:0;width:0;height:0;position:absolute}
.ak-toggle span{position:absolute;inset:0;background:var(--border,#d1d5db);border-radius:22px;cursor:pointer;transition:background .2s}
.ak-toggle span::before{content:"";position:absolute;width:16px;height:16px;left:3px;top:3px;background:#fff;border-radius:50%;transition:transform .2s;box-shadow:0 1px 2px rgba(16,24,40,.2)}
.ak-toggle input:checked+span{background:var(--accent,#173dff)}
.ak-toggle input:checked+span::before{transform:translateX(16px)}
.ak-toggle input:focus-visible+span{outline:2px solid var(--accent,#173dff);outline-offset:2px}
/* formulaire */
.ak-f{margin-bottom:16px}
.ak-f label{display:block;font-size:12.5px;font-weight:600;color:var(--text-2,#4b5563);margin-bottom:6px}
.ak-f input,.ak-f select{width:100%;padding:9px 12px;border:1.5px solid var(--border,#e5e7eb);border-radius:var(--radius-sm,8px);font:inherit;font-size:13px;color:var(--text,#111827);background:var(--surface,#fff);outline:none}
.ak-f input:focus,.ak-f select:focus{border-color:var(--accent,#173dff)}
.ak-f small{display:block;font-size:11.5px;color:var(--text-3,#6b7280);margin-top:5px;line-height:1.4}
.ak-row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.ak-secret{position:relative}
.ak-secret input{padding-right:42px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace}
.ak-eye{position:absolute;right:4px;top:50%;transform:translateY(-50%);width:34px;height:32px;display:flex;align-items:center;justify-content:center;border:0;border-radius:6px;background:none;color:var(--text-3,#6b7280);cursor:pointer}
.ak-eye:hover{color:var(--accent,#173dff);background:var(--bg,#f3f4f6)}
.ak-eye svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2}
.ak-eye.on svg{color:var(--accent,#173dff)}
.ak-submit{display:inline-flex;align-items:center;justify-content:center;gap:7px;width:100%;padding:10px 18px;background:var(--accent,#173dff);color:#fff;border:0;border-radius:var(--radius-sm,8px);font:inherit;font-size:13px;font-weight:600;cursor:pointer}
.ak-submit:hover{filter:brightness(.95)}
.ak-submit svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2.5}
.ak-submit[disabled]{opacity:.6;cursor:progress}
/* modèles par service */
.ak-ai td code{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;background:var(--bg,#f3f4f6);padding:2px 6px;border-radius:5px;color:var(--text,#111827)}
.ak-ai td small{display:block;color:var(--text-3,#6b7280);font-size:11.5px;margin-top:4px;line-height:1.45}
.ak-ai .ak-need{color:var(--text-2,#4b5563);font-size:12.5px}
.ak-ai .ak-md{display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-top:8px}
.ak-ai .ak-md input{flex:1 1 200px;min-width:0;padding:6px 9px;border:1.5px solid var(--border,#e5e7eb);border-radius:var(--radius-sm,8px);font:inherit;font-size:12.5px}
@media (max-width:900px){.ak-grid{grid-template-columns:minmax(0,1fr)}}
@media (max-width:600px){
    .ak-row{grid-template-columns:1fr}
    .ak-table th,.ak-table td{padding:9px 10px}
    .ak-btn span{display:none}
    .ak-ai .ak-need{display:none}
    .ak-head{flex-wrap:wrap}
}
</style>
</head>
<body>
<?php adminSidebar($activePage, $navItems ?? [], $adminInitials, $adminAvatar, $adminName, $adminEmail, $adminId, $totalNotifs); ?>
<div class="main">
<?php adminTopbar('API', 'Administration &rsaquo; API', $totalNotifs, $adminInitials, $adminAvatar, $adminName); ?>
<div class="content">
    <div class="api-tabs" role="tablist">
        <button type="button" class="api-tab on" role="tab" data-tab="openrouter">OpenRouter (IA)</button>
        <button type="button" class="api-tab" role="tab" data-tab="serpapi">SerpApi (offres d'emploi)</button>
        <button type="button" class="api-tab" role="tab" data-tab="payments">Moyens de paiement</button>
    </div>

    <?php foreach ($help as $p => $h): ?>
    <section class="api-pane" data-pane="<?= $p ?>"<?= $p === 'openrouter' ? '' : ' hidden' ?>>
        <div class="ak-grid">
            <div class="ak-card">
                <div class="ak-head">
                    <div class="ak-ico"><svg viewBox="0 0 24 24"><?= $icons[$h['icon']] ?></svg></div>
                    <div><div class="ak-title"><?= $e($h['title']) ?></div><div class="ak-sub" data-count="<?= $p ?>"></div></div>
                    <a class="ak-link" href="<?= $e($h['link']) ?>" target="_blank" rel="noopener noreferrer">Obtenir une clé</a>
                </div>
                <p class="ak-note"><?= $e($h['text']) ?></p>
                <div class="ak-table-wrap" data-list="<?= $p ?>"></div>
            </div>

            <div class="ak-card">
                <div class="ak-head">
                    <div class="ak-ico green"><svg viewBox="0 0 24 24"><?= $icons['plus'] ?></svg></div>
                    <div><div class="ak-title">Ajouter une clé</div><div class="ak-sub">Chiffrée dès l'enregistrement</div></div>
                </div>
                <form class="ak-body api-add" data-provider="<?= $p ?>" autocomplete="off">
                    <div class="ak-editing" hidden><span>Modification de la clé</span><button type="button" data-cancel>Annuler</button></div>
                    <div class="ak-f"><label for="ak-label-<?= $p ?>">Nom</label><input id="ak-label-<?= $p ?>" name="label" maxlength="80" placeholder="ex. Compte principal"></div>
                    <div class="ak-f"><label for="ak-key-<?= $p ?>">Clé *</label>
                        <div class="ak-secret"><input id="ak-key-<?= $p ?>" name="key" type="password" required minlength="16" maxlength="300" placeholder="<?= $e($h['ph']) ?>" data-ph="<?= $e($h['ph']) ?>" spellcheck="false" autocomplete="new-password"><?= $eye ?></div>
                        <small>Chiffrée en base ; la liste n'en montre que les 4 derniers caractères. Elle n'est jamais réaffichée : pour la modifier, saisissez la nouvelle clé (champ vide = clé inchangée).</small></div>
                    <?php if ($p === 'openrouter'): ?>
                    <div class="ak-f"><label for="ak-mode">Mode</label><select id="ak-mode" name="mode">
                        <option value="free">Gratuit</option>
                        <option value="optimized">Optimisé</option>
                    </select><small>Gratuit : le modèle gratuit (<?= $e($aiData['free']) ?>) pour tous les services. Optimisé : pour chaque service, le modèle payant le moins cher qui fait bien le travail.</small></div>
                    <?php endif; ?>
                    <?php if ($p === 'serpapi'): ?>
                    <div class="ak-row">
                        <div class="ak-f"><label for="ak-quota">Recherches / mois</label><input id="ak-quota" name="quota" type="number" min="1" placeholder="250"></div>
                        <div class="ak-f"><label for="ak-cap">Plafond / jour</label><input id="ak-cap" name="cap" type="number" min="1" placeholder="Facultatif"></div>
                    </div>
                    <?php endif; ?>
                    <button type="submit" class="ak-submit"><svg viewBox="0 0 24 24"><?= $icons['plus'] ?></svg>Enregistrer la clé</button>
                    <p class="ak-msg" role="status"></p>
                </form>
            </div>
        </div>

        <?php if ($p === 'openrouter'): ?>
        <div class="ak-card ak-ai" id="apiAi">
            <div class="ak-head">
                <div class="ak-ico"><svg viewBox="0 0 24 24"><?= $icons['layers'] ?></svg></div>
                <div><div class="ak-title">Modèle utilisé par chaque service</div><div class="ak-sub" id="apiAiMode"></div></div>
            </div>
            <p class="ak-note">Le mode se règle sur la clé active. En mode Optimisé, le site retient pour chaque service le modèle le moins cher parmi ceux qui font bien ce travail
               (prix lus sur OpenRouter) ; si ce modèle ne répond pas, il essaie le suivant, puis le modèle gratuit. Pour imposer un modèle, écrivez-le au format fournisseur/modèle ; laissez vide pour le choix automatique.</p>
            <div class="ak-table-wrap"><table class="ak-table"><thead><tr><th>Service</th><th class="ak-need">Ce qu'il fait</th><th>Modèle utilisé</th></tr></thead><tbody id="apiAiRows"></tbody></table></div>
        </div>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>

    <section class="api-pane" data-pane="payments" hidden>
        <!-- Même formulaire que la page « Moyens de paiement » (ajout, modification, mode live / sandbox, activation, suppression), affiché ici sans menu -->
        <iframe class="api-payframe" id="apiPayFrame" title="Moyens de paiement" data-src="<?= BASE_PATH ?>/admin/payment-methods?embed=1" loading="lazy"></iframe>
    </section>
</div>
</div>
<script>
(function () {
  var KEYS = <?= json_encode($keys, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var ENV = <?= json_encode($envHints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var AI = <?= json_encode($aiData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  var SVG = {
    test: '<svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>',
    del: '<svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>',
    save: '<svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/></svg>',
    edit: '<svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/></svg>'
  };
  function toast(m, ok) { if (typeof showToast === 'function' && m) { showToast(m, ok ? 'success' : 'error'); } }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function post(body) {
    return fetch(location.pathname, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return { success: false, message: 'Réponse invalide.' }; }); });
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

  function render(p) {
    var box = document.querySelector('[data-list="' + p + '"]'), list = KEYS[p] || [];
    var count = document.querySelector('[data-count="' + p + '"]');
    var on = list.filter(function (k) { return k.active; }).length;
    if (count) { count.textContent = list.length ? list.length + ' clé' + (list.length > 1 ? 's' : '') + ' · ' + on + ' active' + (on > 1 ? 's' : '') : 'Aucune clé enregistrée'; }
    var col3 = p === 'openrouter' ? 'Mode' : 'Quota';
    var rows = '';
    if (ENV[p]) {
      rows += '<tr data-id="0"><td><span class="ak-name">Fichier .env</span><span class="ak-hint">…' + esc(ENV[p]) + '</span></td>'
        + '<td><span class="ak-badge env">' + (on ? 'Non utilisée' : 'Utilisée') + '</span></td><td></td>'
        + '<td><div class="ak-actions"><button type="button" class="ak-btn" data-act="test">' + SVG.test + '<span>Tester</span></button></div><p class="ak-msg"></p></td></tr>';
    }
    rows += list.map(function (k) {
      var c3 = p === 'openrouter'
        ? '<select class="ak-sel" data-act="mode" aria-label="Mode de la clé"><option value="free"' + (k.mode === 'optimized' ? '' : ' selected') + '>Gratuit</option><option value="optimized"' + (k.mode === 'optimized' ? ' selected' : '') + '>Optimisé</option></select>'
        : '<span class="ak-badge">' + (k.monthly_quota ? k.monthly_quota + ' / mois' : 'Non défini') + (k.daily_cap ? ' · ' + k.daily_cap + ' / jour' : '') + '</span>';
      return '<tr data-id="' + k.id + '"><td><span class="ak-name">' + esc(k.label) + '</span><span class="ak-hint">…' + esc(k.hint) + '</span></td>'
        + '<td>' + c3 + '</td>'
        + '<td><label class="ak-toggle" title="' + (k.active ? 'Active' : 'Désactivée') + '"><input type="checkbox" data-act="toggle"' + (k.active ? ' checked' : '') + ' aria-label="Clé active"><span></span></label></td>'
        + '<td><div class="ak-actions"><button type="button" class="ak-btn" data-act="test">' + SVG.test + '<span>Tester</span></button>'
        + '<button type="button" class="ak-btn edit" data-act="edit" title="Modifier" aria-label="Modifier">' + SVG.edit + '<span>Modifier</span></button>'
        + '<button type="button" class="ak-btn danger" data-act="delete" title="Supprimer" aria-label="Supprimer">' + SVG.del + '</button></div><p class="ak-msg"></p></td></tr>';
    }).join('');
    box.innerHTML = rows
      ? '<table class="ak-table"><thead><tr><th>Nom</th><th>' + col3 + '</th><th>Active</th><th>Actions</th></tr></thead><tbody>' + rows + '</tbody></table>'
      : '<div class="ak-empty">Aucune clé enregistrée. Ajoutez-en une avec le formulaire.</div>';
  }
  Object.keys(KEYS).forEach(render);

  function renderAi() {
    var rows = document.getElementById('apiAiRows'); if (!rows) { return; }
    var opt = AI.mode === 'optimized';
    document.getElementById('apiAiMode').textContent = opt ? 'Mode Optimisé : un modèle adapté à chaque service' : 'Mode Gratuit : le même modèle gratuit pour tout';
    rows.innerHTML = AI.services.map(function (s) {
      var c = s.candidates.map(function (x) { return esc(x.id) + (x.per1000 != null ? ' (' + x.per1000 + ' $ / 1 000 appels)' : ''); }).join(' · ');
      return '<tr data-svc="' + esc(s.key) + '"><td><span class="ak-name">' + esc(s.label) + '</span></td><td class="ak-need">' + esc(s.need) + '</td><td>'
        + (opt ? '<code>' + esc(s.model) + '</code><small>Du moins cher au plus cher : ' + c + '</small>'
               + '<div class="ak-md"><input list="apiAiList_' + esc(s.key) + '" value="' + esc(s.forced) + '" placeholder="Choix automatique" aria-label="Modèle imposé">'
               + '<datalist id="apiAiList_' + esc(s.key) + '">' + s.candidates.map(function (x) { return '<option value="' + esc(x.id) + '">'; }).join('') + '</datalist>'
               + '<button type="button" class="ak-btn" data-act="model">' + SVG.save + '<span>Enregistrer</span></button></div><p class="ak-msg"></p>'
               : '<code>' + esc(AI.free) + '</code>')
        + '</td></tr>';
    }).join('');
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
        toast(r.message || 'Échec de l\'enregistrement.', false);
        msg.className = 'ak-msg err'; msg.textContent = r.message || '';
      }).then(function () { btn.disabled = false; });
    });
  }

  document.querySelectorAll('.api-tab').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = b.getAttribute('data-tab');
      document.querySelectorAll('.api-tab').forEach(function (x) { x.classList.toggle('on', x === b); });
      document.querySelectorAll('.api-pane').forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== t; });
      var fr = document.getElementById('apiPayFrame');
      if (t === 'payments' && fr && !fr.getAttribute('src')) {
        fr.addEventListener('load', function () {   // hauteur suivant le contenu (même site) : pas de seconde barre de défilement
          var fit = function () { try { fr.style.height = Math.max(640, fr.contentDocument.documentElement.scrollHeight) + 'px'; } catch (e) {} };
          fit(); try { new ResizeObserver(fit).observe(fr.contentDocument.body); } catch (e) { setInterval(fit, 1000); }
        });
        fr.setAttribute('src', fr.getAttribute('data-src'));
      }
    });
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
      f.scrollIntoView({ behavior: 'smooth', block: 'center' }); f.label.focus();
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
})();
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
<?php adminFooterScripts(); ?>
</body>
</html>