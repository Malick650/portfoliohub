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

// pages/admin/payment_methods/create.php
// POST /api/admin/payment_methods/create



$raw = file_get_contents('php://input');
$input = !empty($_POST) ? $_POST : (json_decode($raw, true) ?? []);
requireCsrfToken($input['csrf_token'] ?? null);

$nom        = trim($input['nom'] ?? '');
$mode       = trim($input['mode'] ?? '');
$cle_api    = trim($input['cle_api'] ?? '');
$cle_secret = trim($input['cle_secret'] ?? '');
$active     = isset($input['active']) ? (int)$input['active'] : 0;

// Validation
if (empty($nom)) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'Le nom est requis.']);
    ph_exit();
}

$modesAutorisés = ['Sandbox', 'Live'];
if (!in_array($mode, $modesAutorisés)) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'Mode invalide. Choisir Sandbox ou Live.']);
    ph_exit();
}

if (empty($cle_api)) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'La clé publique est requise.']);
    ph_exit();
}

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    // Vérifier doublon de nom
    $check = $pdo->prepare("SELECT id FROM moyens_paiements WHERE nom = ?");
    $check->execute([$nom]);
    if ($check->fetch()) {
        $pdo->rollBack();
        ph_status(409);
        echo json_encode(['success' => false, 'message' => 'Un moyen de paiement avec ce nom existe déjà.']);
        ph_exit();
    }

    // Si on active ce moyen, désactiver tous les autres
    if ($active === 1) {
        $pdo->exec("UPDATE moyens_paiements SET active = 0");
    }

    $stmt = $pdo->prepare("
        INSERT INTO moyens_paiements (nom, mode, cle_live, cle_sandbox, active)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $nom,
        $mode,
        encryptSecret($cle_api),
        $cle_secret ? encryptSecret($cle_secret) : null,
        $active
    ]);

    $newId = $pdo->lastInsertId();
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Moyen de paiement créé avec succès.',
        'id'      => $newId
    ]);

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[payment_methods/create] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue.']);
}