<?php
// ── Garde sécurité permission ────────────────────────────────
call_user_func(function() {

    if (!isset($_SESSION['user_id'])) {
        ph_header('Content-Type: application/json'); ph_status(401);
        echo json_encode(['error'=>'Non authentifie']); ph_exit();
    }
    if (!isset($GLOBALS['adminPermissionsLoaded'])) {
        try {
            if (!function_exists('getDB')) require_once __DIR__ . '/../../../config/database.php';
            $pdo_ = getDB();
            $ps = $pdo_->prepare("SELECT permission FROM admin_permissions WHERE admin_id=?");
            $ps->execute([(int)$_SESSION['user_id']]);
            $rows = $ps->fetchAll(PDO::FETCH_COLUMN);
            $GLOBALS['adminHasAllPerms'] = \App\Support\Admin\Droits::estSuper();
            $GLOBALS['adminPermissions'] = $rows;
            $GLOBALS['adminPermissionsLoaded'] = true;
        } catch(Exception $e) { $GLOBALS['adminHasAllPerms'] = false; }
    }
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('portfolios', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission portfolios requise', 'code'=>403]); ph_exit();
    }
});

// ============================================================
// POST /api/admin/portfolios/toggle-active
// Active / désactive (modération) un portfolio ou un CV.
// Corps JSON : { type: 'portfolio'|'cv', id: int, disabled: 0|1, csrf_token }
// Trois états (colonne desactive_admin) :
//   0 = normal
//   2 = "home"  : retiré de l'accueil et de la page communauté, MAIS le contenu
//                 du site reste affiché sur son lien public
//   1 = "full"  : retiré de l'accueil ET de la communauté, et le contenu du site
//                 n'est plus affiché (page "indisponible")
// Corps JSON : { type, id, mode: 'off'|'home'|'full', csrf_token }
// (ancien format { disabled: 0|1 } toujours accepté : 1 = full, 0 = off)
// ============================================================

ph_header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ph_status(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']); ph_exit();
}
$input = json_decode(file_get_contents('php://input'), true) ?: [];
requireCsrfToken($input['csrf_token'] ?? null);

$type     = $input['type'] ?? '';
$id       = (int)($input['id'] ?? 0);
$modeIn   = $input['mode'] ?? null;
if ($modeIn === 'home')      $disabled = 2;
elseif ($modeIn === 'full')  $disabled = 1;
elseif ($modeIn === 'off')   $disabled = 0;
else                         $disabled = !empty($input['disabled']) ? 1 : 0; // compat ancien format
$table    = $type === 'cv' ? 'cv' : ($type === 'portfolio' ? 'portfolios' : '');
if ($table === '' || $id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']); ph_exit();
}

try {
    $pdo = getDB();
    if (!adminDisabledColumnReady($pdo, $table)) {
        echo json_encode(['success' => false, 'message' => "Impossible d'ajouter la colonne de désactivation en base (droits ALTER TABLE manquants)."]); ph_exit();
    }
    $chk = $pdo->prepare("SELECT id FROM `$table` WHERE id = ? LIMIT 1");
    $chk->execute([$id]);
    if (!$chk->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Élément introuvable']); ph_exit();
    }
    $pdo->prepare("UPDATE `$table` SET desactive_admin = ? WHERE id = ?")->execute([$disabled, $id]);
    echo json_encode(['success' => true, 'disabled' => $disabled]);
} catch (Exception $e) {
    error_log('[admin toggle-active] ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
}
