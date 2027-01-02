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

// POST /api/admin/payment_methods/create : ajoute Moneroo ou FedaPay (D-146). Contrôles et chiffrement : App\Services\Payment\MoyensAdmin.
$input = !empty($_POST) ? $_POST : (json_decode(file_get_contents('php://input'), true) ?? []);
requireCsrfToken($input['csrf_token'] ?? null);

try {
    $r = \App\Services\Payment\MoyensAdmin::preparer($input);
    if ($r['erreur'] !== null) {
        ph_status(422);
        echo json_encode(['success' => false, 'message' => $r['erreur']]);
        ph_exit();
    }
    $newId = \Illuminate\Support\Facades\DB::transaction(function () use ($r) {
        if ($r['cols']['active'] === 1) {   // une seule passerelle encaisse à la fois
            \Illuminate\Support\Facades\DB::table('moyens_paiements')->update(['active' => 0]);
        }

        return \Illuminate\Support\Facades\DB::table('moyens_paiements')->insertGetId($r['cols']);
    });
    \App\Services\JournalSecurite::noter('encaissement_change', 1, $r['cols']['nom'] . ' ajouté (' . $r['cols']['mode'] . ')' . ($r['cols']['active'] ? ', encaisse les paiements' : ''));
    echo json_encode(['success' => true, 'message' => $r['cols']['nom'] . ' est ajouté.', 'id' => $newId]);
} catch (Exception $e) {
    if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) throw $e;
    error_log('[payment_methods/create] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue.']);
}
