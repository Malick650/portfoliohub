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

// pages/admin/payment_methods/toggle.php
// POST /api/admin/payment_methods/toggle
// Règle : 0 ou 1 moyen actif à la fois (jamais plus d'un).
// - Si le moyen est inactif  → désactiver tous les autres, activer celui-ci.
// - Si le moyen est déjà actif → le désactiver (aucun actif).


$input = json_decode(file_get_contents('php://input'), true);
$id    = isset($input['id']) ? (int)$input['id'] : 0;
requireCsrfToken($input['csrf_token'] ?? null);

if ($id <= 0) {
    ph_status(422);
    echo json_encode(['success' => false, 'message' => 'ID invalide.']);
    ph_exit();
}

try {
    $pdo = getDB();
    $pdo->beginTransaction();

    // Vérifier existence et état actuel
    $check = $pdo->prepare("SELECT * FROM moyens_paiements WHERE id = ?");
    $check->execute([$id]);
    $method = $check->fetch(PDO::FETCH_ASSOC);

    if (!$method) {
        $pdo->rollBack();
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Moyen de paiement introuvable.']);
        ph_exit();
    }

    // L'écran dit l'état voulu : deux administrateurs qui cliquent ensemble ne s'annulent pas.
    if (isset($input['actif']) && (int)$input['actif'] === (int)$method['active']) {
        $pdo->rollBack();
        echo json_encode(['success' => true, 'message' => 'C’est déjà fait.', 'active' => (int)$method['active']]);
        ph_exit();
    }

    if ((int)$method['active'] === 1) {
        // Déjà actif → désactiver
        $pdo->prepare("UPDATE moyens_paiements SET active = 0 WHERE id = ?")->execute([$id]);
        $pdo->commit();
        \App\Services\JournalSecurite::noter('encaissement_change', 1, $method['nom'] . ' (' . $method['mode'] . ') désactivé, n’encaisse plus');
        echo json_encode(['success' => true, 'action' => 'deactivated', 'message' => 'Moyen de paiement désactivé.', 'active' => 0]);
    } else {
        // Inactif → désactiver tous puis activer celui-ci
        $manque = \App\Services\Payment\MoyensAdmin::manque(\App\Services\Payment\Passerelles::duMoyen((object) $method), (string) $method['mode'], $method['mode'] === 'Live' ? $method['cle_live'] : $method['cle_sandbox']);
        if ($manque !== null) {
            $pdo->rollBack();
            ph_status(422);
            echo json_encode(['success' => false, 'message' => $manque]);
            ph_exit();
        }
        $pdo->exec("UPDATE moyens_paiements SET active = 0");
        $pdo->prepare("UPDATE moyens_paiements SET active = 1 WHERE id = ?")->execute([$id]);
        $pdo->commit();
        \App\Services\JournalSecurite::noter('encaissement_change', 1, $method['nom'] . ' (' . $method['mode'] . ') encaisse les paiements');
        echo json_encode(['success' => true, 'action' => 'activated', 'message' => 'Moyen de paiement activé.', 'active' => 1]);
    }

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('[payment_methods/toggle] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue.']);
}