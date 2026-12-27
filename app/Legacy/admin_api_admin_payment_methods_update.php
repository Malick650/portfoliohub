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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('payment-methods', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission payment-methods requise', 'code'=>403]); ph_exit();
    }
});

// pages/admin/payment_methods/update.php
// POST /api/admin/payment_methods/update



$raw = file_get_contents('php://input');
$input = !empty($_POST) ? $_POST : (json_decode($raw, true) ?? []);
requireCsrfToken($input['csrf_token'] ?? null);

$id         = isset($input['id']) ? (int)$input['id'] : 0;
$nom        = trim($input['nom'] ?? '');
$mode       = trim($input['mode'] ?? '');
$cle_api    = trim($input['cle_api'] ?? '');
$cle_secret = trim($input['cle_secret'] ?? '');
$active     = isset($input['active']) ? (int)$input['active'] : 0;

if ($id <= 0) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'ID invalide.']);
    ph_exit();
}
if (empty($nom)) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'Le nom est requis.']);
    ph_exit();
}
$modesAutorisés = ['Sandbox', 'Live'];
if (!in_array($mode, $modesAutorisés)) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'Mode invalide.']);
    ph_exit();
}

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    // Vérifier existence
    $check = $pdo->prepare("SELECT id FROM moyens_paiements WHERE id = ?");
    $check->execute([$id]);
    if (!$check->fetch()) {
        $pdo->rollBack();
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Moyen de paiement introuvable.']);
        ph_exit();
    }

    // Vérifier doublon de nom
    $dup = $pdo->prepare("SELECT id FROM moyens_paiements WHERE nom = ? AND id != ?");
    $dup->execute([$nom, $id]);
    if ($dup->fetch()) {
        $pdo->rollBack();
        ph_status(409);
        echo json_encode(['success' => false, 'message' => 'Un autre moyen porte déjà ce nom.']);
        ph_exit();
    }

    // Si on active ce moyen, désactiver les autres
    if ($active === 1) {
        $deact = $pdo->prepare("UPDATE moyens_paiements SET active = 0 WHERE id != ?");
        $deact->execute([$id]);
    }

    // Construire la requête dynamiquement (ne pas écraser les clés si non fournies)
    $setClauses = ['nom = ?', 'mode = ?', 'active = ?'];
    $params     = [$nom, $mode, $active];

    if (!empty($cle_api)) {
        $setClauses[] = 'cle_live = ?';
        $params[]     = encryptSecret($cle_api);
    }
    if (!empty($cle_secret)) {
        $setClauses[] = 'cle_sandbox = ?';
        $params[]     = encryptSecret($cle_secret);
    }

    $params[] = $id;
    $sql = "UPDATE moyens_paiements SET " . implode(', ', $setClauses) . " WHERE id = ?";
    $pdo->prepare($sql)->execute($params);

    $pdo->commit();
    echo json_encode(['success' => true, 'message' => 'Moyen de paiement mis à jour avec succès.']);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[payment_methods/update] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue.']);
}