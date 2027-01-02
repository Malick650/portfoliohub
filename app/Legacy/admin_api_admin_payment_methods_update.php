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

// POST /api/admin/payment_methods/update : modifie une passerelle (D-146). Un champ de clé laissé vide garde la clé en place.
$input = !empty($_POST) ? $_POST : (json_decode(file_get_contents('php://input'), true) ?? []);
requireCsrfToken($input['csrf_token'] ?? null);

try {
    $moyen = \Illuminate\Support\Facades\DB::table('moyens_paiements')->find((int) ($input['id'] ?? 0));
    if (!$moyen) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Moyen de paiement introuvable.']);
        ph_exit();
    }
    $r = \App\Services\Payment\MoyensAdmin::preparer($input, $moyen);
    if ($r['erreur'] !== null) {
        ph_status(422);
        echo json_encode(['success' => false, 'message' => $r['erreur']]);
        ph_exit();
    }
    \Illuminate\Support\Facades\DB::transaction(function () use ($r, $moyen) {
        if ($r['cols']['active'] === 1) {
            \Illuminate\Support\Facades\DB::table('moyens_paiements')->where('id', '!=', $moyen->id)->update(['active' => 0]);
        }
        \Illuminate\Support\Facades\DB::table('moyens_paiements')->where('id', $moyen->id)->update($r['cols']);
    });
    $cles = array_keys(array_diff_key($r['cols'], ['nom' => 1, 'mode' => 1, 'active' => 1]));
    \App\Services\JournalSecurite::noter('encaissement_change', 1, $r['cols']['nom'] . ' (' . $r['cols']['mode'] . ')' . ($r['cols']['active'] ? ', encaisse les paiements' : ', n’encaisse pas') . ($cles ? ', clé changée' : ''));
    echo json_encode(['success' => true, 'message' => 'Modifications enregistrées.']);
} catch (Exception $e) {
    if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) throw $e;
    error_log('[payment_methods/update] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => 'Une erreur est survenue.']);
}
