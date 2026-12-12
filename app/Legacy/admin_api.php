<?php
/*
 * Page « API » de l'administration : un onglet par service externe.
 *  - OpenRouter : clé de l'IA (suggestions de lettres, import de CV…) ; celle saisie ici passe avant celle du .env ;
 *  - SerpApi    : clés de recherche d'offres (Google Jobs / Google Search), plusieurs possibles, quota mensuel et plafond par jour ;
 *  - Moyens de paiement : état des clés Moneroo et autres, gérées dans la page dédiée.
 * Clés chiffrées en base (App\Services\ApiKeyStore) ; seule leur fin est affichée, jamais la clé entière.
 * Les actions passent par fetch (POST JSON sur cette même page) : aucune recharge (D-009).
 */

use App\Services\ApiKeyStore;

$pageTitle  = 'API';
$activePage = 'api';
require_once app_path('Legacy/admin_layout.php');
requireAdminPerm('settings');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ph_header('Content-Type: application/json');
    $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
    $act = (string) ($in['action'] ?? '');
    $id = (int) ($in['id'] ?? 0);
    $out = match ($act) {
        'add' => ApiKeyStore::add((string) ($in['provider'] ?? ''), (string) ($in['label'] ?? ''), (string) ($in['key'] ?? ''),
            isset($in['quota']) ? (int) $in['quota'] : null, isset($in['cap']) ? (int) $in['cap'] : null),
        'toggle' => ['success' => ApiKeyStore::toggle($id), 'message' => 'Statut modifié.'],
        'delete' => ['success' => ApiKeyStore::delete($id), 'message' => 'Clé supprimée.'],
        'test' => ApiKeyStore::test($id, (string) ($in['provider'] ?? '')),
        default => ['success' => false, 'message' => 'Action inconnue.'],
    };
    if ($out['success'] && in_array($act, ['add', 'toggle', 'delete'], true)) {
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
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$help = [
    'openrouter' => ['Clé OpenRouter', 'Utilisée par l\'IA du site : suggestions des lettres, lecture des CV importés. La première clé active est utilisée ; à défaut, celle du fichier .env' . ($envOpenRouter ? ' (présente).' : ' (absente).'), 'https://openrouter.ai/settings/keys', 'sk-or-v1-…'],
    'serpapi' => ['Clés SerpApi', 'Recherche d\'offres sur Google Jobs et Google Search. Plusieurs clés possibles : quand une clé n\'a plus de recherches, la suivante prend le relais. Le test ne consomme aucune recherche.', 'https://serpapi.com/manage-api-key', 'clé de 64 caractères'],
];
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
.api-tabs{display:flex;gap:6px;margin-bottom:18px;flex-wrap:wrap}
.api-tab{padding:10px 18px;border-radius:10px;border:1.5px solid var(--border-card,#e5e7eb);background:var(--surface,#fff);font:inherit;font-weight:600;font-size:.88rem;color:var(--text,#111827);cursor:pointer}
.api-tab.on{border-color:var(--accent,#4f46e5);background:var(--accent-soft,#eef2ff);color:var(--accent,#4f46e5)}
.api-pane[hidden]{display:none}
.api-payframe{display:block;width:100%;min-height:640px;border:0;background:transparent}
.api-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:18px;align-items:start}
@media (max-width:900px){.api-grid{grid-template-columns:minmax(0,1fr)}}
.api-card{background:var(--surface,#fff);border:1px solid var(--border-card,#e5e7eb);border-radius:14px;padding:18px}
.api-card h3{margin:0 0 4px;font-size:1rem;font-weight:600}
.api-card p.sub{margin:0 0 14px;color:var(--text-muted,#6b7280);font-size:.85rem;line-height:1.5}
.api-card p.sub a{color:var(--accent,#4f46e5)}
.api-row{display:flex;align-items:center;gap:10px;padding:12px 0;border-top:1px solid var(--border-card,#eef0f3);flex-wrap:wrap}
.api-row:first-of-type{border-top:0}
.api-row .nm{flex:1 1 160px;min-width:0}
.api-row .nm b{display:block;font-weight:600;font-size:.92rem}
.api-row .nm small{color:var(--text-muted,#6b7280);font-size:.78rem}
.api-badge{font-size:.72rem;font-weight:600;padding:3px 9px;border-radius:999px;background:#dcfce7;color:#166534}
.api-badge.off{background:#f3f4f6;color:#6b7280}
.api-btn{padding:7px 12px;border-radius:8px;border:1.5px solid var(--border-card,#e5e7eb);background:transparent;font:inherit;font-size:.8rem;font-weight:600;color:var(--text,#111827);cursor:pointer}
.api-btn:hover{background:var(--bg,#f9fafb)}
.api-btn.danger{color:#dc2626;border-color:#fecaca}
.api-btn.primary{background:var(--accent,#4f46e5);border-color:var(--accent,#4f46e5);color:#fff;width:100%;padding:11px}
.api-btn[disabled]{opacity:.6;cursor:progress}
.api-msg{flex-basis:100%;font-size:.8rem;margin:0;color:var(--text-muted,#6b7280)}
.api-msg.ok{color:#166534}.api-msg.err{color:#dc2626}
.api-f{display:flex;flex-direction:column;gap:6px;margin-bottom:12px}
.api-f label{font-size:.8rem;font-weight:600}
.api-f input{padding:10px 12px;border:1.5px solid var(--border-card,#e5e7eb);border-radius:9px;font:inherit;font-size:.88rem;background:var(--surface,#fff);color:var(--text,#111827)}
.api-f2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.api-empty{color:var(--text-muted,#6b7280);font-size:.88rem;padding:8px 0}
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

    <?php foreach ($help as $p => [$title, $sub, $link, $ph]): ?>
    <section class="api-pane" data-pane="<?= $p ?>"<?= $p === 'openrouter' ? '' : ' hidden' ?>>
        <div class="api-grid">
            <div class="api-card">
                <h3><?= $e($title) ?></h3>
                <p class="sub"><?= $e($sub) ?> <a href="<?= $e($link) ?>" target="_blank" rel="noopener noreferrer">Obtenir une clé</a></p>
                <div class="api-list" data-list="<?= $p ?>"></div>
            </div>
            <form class="api-card api-add" data-provider="<?= $p ?>" autocomplete="off">
                <h3>Ajouter une clé</h3>
                <p class="sub">La clé est chiffrée dès l'enregistrement ; elle ne sera plus jamais affichée en entier.</p>
                <div class="api-f"><label>Nom</label><input name="label" maxlength="80" placeholder="ex. Compte principal"></div>
                <div class="api-f"><label>Clé *</label><input name="key" type="password" required minlength="16" maxlength="300" placeholder="<?= $e($ph) ?>" spellcheck="false"></div>
                <?php if ($p === 'serpapi'): ?>
                <div class="api-f2">
                    <div class="api-f"><label>Recherches / mois</label><input name="quota" type="number" min="1" placeholder="250"></div>
                    <div class="api-f"><label>Plafond / jour</label><input name="cap" type="number" min="1" placeholder="facultatif"></div>
                </div>
                <?php endif; ?>
                <button type="submit" class="api-btn primary">Enregistrer la clé</button>
                <p class="api-msg" role="status"></p>
            </form>
        </div>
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
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function post(body) {
    return fetch(location.pathname, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return { success: false, message: 'Réponse invalide.' }; }); });
  }
  function render(p) {
    var box = document.querySelector('[data-list="' + p + '"]'), list = KEYS[p] || [];
    var envRow = ENV[p] ? '<div class="api-row" data-id="0"><div class="nm"><b>Clé du fichier .env</b><small>…' + esc(ENV[p]) + (list.some(function (k) { return k.active; }) ? ' · non utilisée (une clé ci-dessous est active)' : ' · utilisée tant qu’aucune clé n’est ajoutée ici') + '</small></div><button type="button" class="api-btn" data-act="test">Tester</button><p class="api-msg"></p></div>' : '';
    if (!list.length) { box.innerHTML = envRow || '<p class="api-empty">Aucune clé enregistrée.</p>'; return; }
    box.innerHTML = envRow + list.map(function (k) {
      var meta = '…' + esc(k.hint) + (k.monthly_quota ? ' · ' + k.monthly_quota + ' recherches/mois' : '') + (k.daily_cap ? ' · ' + k.daily_cap + '/jour' : '');
      return '<div class="api-row" data-id="' + k.id + '"><div class="nm"><b>' + esc(k.label) + '</b><small>' + meta + '</small></div>'
        + '<span class="api-badge' + (k.active ? '' : ' off') + '">' + (k.active ? 'Active' : 'Désactivée') + '</span>'
        + '<button type="button" class="api-btn" data-act="test">Tester</button>'
        + '<button type="button" class="api-btn" data-act="toggle">' + (k.active ? 'Désactiver' : 'Activer') + '</button>'
        + '<button type="button" class="api-btn danger" data-act="delete">Supprimer</button><p class="api-msg"></p></div>';
    }).join('');
  }
  Object.keys(KEYS).forEach(render);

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
    box.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-act]'); if (!btn) { return; }
      var row = btn.closest('[data-id]'), id = +row.getAttribute('data-id'), act = btn.getAttribute('data-act'), msg = row.querySelector('.api-msg');
      if (act === 'delete' && !confirm('Supprimer cette clé ? Cette action est définitive.')) { return; }
      btn.disabled = true; if (act === 'test') { msg.className = 'api-msg'; msg.textContent = 'Vérification…'; }
      post({ action: act, id: id, provider: p }).then(function (r) {
        if (r.keys) { KEYS[p] = r.keys; render(p); return; }
        msg.className = 'api-msg ' + (r.success ? 'ok' : 'err'); msg.textContent = r.message || '';
      }).then(function () { btn.disabled = false; });
    });
  });

  document.querySelectorAll('.api-add').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var p = f.getAttribute('data-provider'), msg = f.querySelector('.api-msg'), btn = f.querySelector('button[type=submit]');
      var body = { action: 'add', provider: p, label: f.label.value, key: f.key.value };
      if (f.quota && f.quota.value) { body.quota = +f.quota.value; }
      if (f.cap && f.cap.value) { body.cap = +f.cap.value; }
      btn.disabled = true;
      post(body).then(function (r) {
        msg.className = 'api-msg ' + (r.success ? 'ok' : 'err'); msg.textContent = r.message || '';
        if (r.success) { f.reset(); KEYS[p] = r.keys || []; render(p); }
      }).then(function () { btn.disabled = false; });
    });
  });
})();
</script>
<form id="ph-logout-form" method="POST" action="/logout" style="display:none"><?= csrf_field() ?></form>
</body>
</html>
