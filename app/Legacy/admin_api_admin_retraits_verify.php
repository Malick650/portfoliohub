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
            $GLOBALS['adminHasAllPerms'] = \App\Support\Admin\Droits::estSuper();
            $GLOBALS['adminPermissions'] = $rows;
            $GLOBALS['adminPermissionsLoaded'] = true;
        } catch(Exception $e) { $GLOBALS['adminHasAllPerms'] = false; }
    }
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('retrait', $GLOBALS['adminPermissions'] ?? [], true)) {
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
    if (in_array($retrait['statut'], ['success', 'failed'], true)) {
        echo json_encode(['success' => true, 'statut' => $retrait['statut'], 'ecran' => \App\Support\Paiement\RetraitSuivi::ecran($retrait)]);
        ph_exit();
    }

    if (empty($retrait['moneroo_payout_id'])) {
        // Réponse de Moneroo perdue à la création (D-096) : seul l'administrateur, après avoir regardé chez Moneroo, peut dire qu'il n'est pas parti.
        if (($input['pas_parti'] ?? false) === true) {
            // D-103 : pendant l'envoi, personne ne peut encore savoir. Deux minutes couvrent l'appel le plus long.
            if (strtotime((string)$pdo->query('SELECT CURRENT_TIMESTAMP')->fetchColumn()) - strtotime((string)$retrait['created_at']) < 120) {
                ph_status(422);
                echo json_encode(['success' => false, 'message' => 'Ce retrait vient d’être envoyé. Attendez deux minutes, puis regardez sur Moneroo avant de le déclarer non parti.']);
                ph_exit();
            }
            $n = $pdo->prepare("UPDATE retraits SET statut='failed', motif_echec='Pas parti : vérifié sur Moneroo par un administrateur.' WHERE id=? AND statut='pending' AND (moneroo_payout_id IS NULL OR moneroo_payout_id='')");
            $n->execute([$id]);
            \App\Services\JournalSecurite::noter('retrait_pas_parti', 2, 'retrait n° ' . $id);
            echo json_encode(['success' => true, 'statut' => $n->rowCount() ? 'failed' : 'pending']);
            ph_exit();
        }
        echo json_encode(['success' => true, 'statut' => $retrait['statut'], 'sans_reponse' => true]);
        ph_exit();
    }

    // ── Clé API du mode utilisé lors de la création du retrait ───────
    // Important : on utilise le mode ENREGISTRÉ sur ce retrait précis
    // (retrait.mode), pas le mode "actuel" du moyen de paiement actif, qui
    // peut avoir changé entre-temps (ex: un retrait initié en Sandbox doit
    // toujours être vérifié avec la clé Sandbox, même si le moyen de
    // paiement est repassé en Live depuis).
    $moyen = \App\Services\Payment\Passerelles::moyen('moneroo')?->getAttributes();   // jamais la clé d'une autre passerelle (D-146)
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

    // D-060 : GET /v1/payouts/{id}/verify (doc Moneroo) ; mise à jour commune avec le webhook payout.*.
    $res = \App\Support\Paiement\RetraitSuivi::verifier($retrait, $apiKey);
    $relu = (array) \Illuminate\Support\Facades\DB::table('retraits')->find($retrait['id']);
    echo json_encode($res + ['ecran' => \App\Support\Paiement\RetraitSuivi::ecran($relu)]);   // D-158 : ce que dit la passerelle, mot pour mot

} catch (Exception $e) {
    error_log('[Admin/Retrait/Verify] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => 'Erreur technique lors de la vérification.',
        'technique' => get_class($e) . ' : ' . mb_substr($e->getMessage(), 0, 500) . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')']);
}
