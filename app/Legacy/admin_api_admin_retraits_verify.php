<?php
// pages/admin/retraits/verify.php
// POST /api/admin/retraits/verify
// Body JSON: { id } (id interne de la table retraits)
// Interroge l'API Moneroo — GET /v1/payouts/{payoutId} — pour rafraîchir
// le statut d'un retrait en attente, et met à jour la table `retraits`.
// Doc officielle : https://docs.moneroo.io/payouts/retrieve-payout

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
            $GLOBALS['adminHasAllPerms'] = empty($rows);
            $GLOBALS['adminPermissions'] = $rows;
            $GLOBALS['adminPermissionsLoaded'] = true;
        } catch(Exception $e) { $GLOBALS['adminHasAllPerms'] = true; }
    }
    if (!($GLOBALS['adminHasAllPerms'] ?? true) && !in_array('retrait', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission retrait requise', 'code'=>403]); ph_exit();
    }
});

ph_header('Content-Type: application/json');




try {
    $pdo = getDB();
    ensureRetraitsTable($pdo);

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    requireCsrfToken($input['csrf_token'] ?? null);
    $id    = (int)($input['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID de retrait invalide.']);
        ph_exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM retraits WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $retrait = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$retrait) {
        ph_status(404);
        echo json_encode(['success' => false, 'message' => 'Retrait introuvable.']);
        ph_exit();
    }

    // Déjà dans un état final → pas besoin d'interroger Moneroo
    if (in_array($retrait['statut'], ['success', 'failed'])) {
        echo json_encode(['success' => true, 'statut' => $retrait['statut']]);
        ph_exit();
    }

    if (empty($retrait['moneroo_payout_id'])) {
        echo json_encode(['success' => true, 'statut' => $retrait['statut']]);
        ph_exit();
    }

    // ── Clé API du mode utilisé lors de la création du retrait ───────
    // Important : on utilise le mode ENREGISTRÉ sur ce retrait précis
    // (retrait.mode), pas le mode "actuel" du moyen de paiement actif, qui
    // peut avoir changé entre-temps (ex: un retrait initié en Sandbox doit
    // toujours être vérifié avec la clé Sandbox, même si le moyen de
    // paiement est repassé en Live depuis).
    $stmtMoyen = $pdo->query("SELECT * FROM moyens_paiements WHERE active = 1 LIMIT 1");
    $moyen     = $stmtMoyen ? $stmtMoyen->fetch(PDO::FETCH_ASSOC) : null;
    if (!$moyen) {
        throw new Exception('Aucun moyen de paiement actif pour la vérification.');
    }
    $retraitMode = strtolower(trim($retrait['mode'] ?? '')) ?: strtolower($moyen['mode'] ?? 'sandbox');
    $apiKey = decryptSecret(($retraitMode === 'live')
            ? ($moyen['cle_live']    ?? '')
            : ($moyen['cle_sandbox'] ?? ''));
    if (empty($apiKey)) {
        throw new Exception('Clé API introuvable pour la vérification.');
    }

    $ch = curl_init('https://api.moneroo.io/v1/payouts/' . urlencode($retrait['moneroo_payout_id']));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $apiKey,
            'Accept: application/json',
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr)          throw new Exception('Erreur réseau : ' . $curlErr);
    if ($httpCode !== 200) throw new Exception('Erreur Moneroo (' . $httpCode . ') : ' . $response);

    $data       = json_decode($response, true);
    $rawStatus  = $data['data']['status'] ?? 'pending';
    $now        = date('Y-m-d H:i:s');

    if ($rawStatus === 'success') {
        $stmtUp = $pdo->prepare("UPDATE retraits SET statut='success', metadata=:meta, processed_at=:now, updated_at=:now WHERE id=:id");
        $stmtUp->execute(['meta' => json_encode($data['data']), 'now' => $now, 'id' => $id]);
        echo json_encode(['success' => true, 'statut' => 'success']);
    } elseif (in_array($rawStatus, ['pending', 'initiated', 'processing'])) {
        echo json_encode(['success' => true, 'statut' => 'pending']);
    } else {
        $failMsg = $data['data']['failure_message'] ?? ('Retrait ' . $rawStatus);
        $stmtUp = $pdo->prepare("UPDATE retraits SET statut='failed', motif_echec=:motif, metadata=:meta, processed_at=:now, updated_at=:now WHERE id=:id");
        $stmtUp->execute(['motif' => $failMsg, 'meta' => json_encode($data['data']), 'now' => $now, 'id' => $id]);
        echo json_encode(['success' => true, 'statut' => 'failed', 'message' => $failMsg]);
    }

} catch (Exception $e) {
    error_log('[Admin/Retrait/Verify] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => "Une erreur est survenue lors de la vérification. Veuillez réessayer."]);
}
