<?php
// pages/admin/retraits/create.php
// POST /api/admin/retraits/create
// Body JSON: { montant, devise, methode, msisdn, nom, email, description }
// Initialise un retrait (payout) via l'API Moneroo — POST /v1/payouts/initialize
// Doc officielle : https://docs.moneroo.io/payouts/initialize-payout
// Insère une ligne dans la table `retraits` avec le statut retourné.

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
    ensurePaiementModeColumn($pdo, 'paiement');
    ensurePaiementModeColumn($pdo, 'paiement_cv');

    // ── Anti-abus : limite le nombre de retraits initiés (chaque appel
    // déclenche une requête sortante vers Moneroo) ────────────────────
    ensureSecurityRateLimitTable($pdo);
    $rlId = 'admin:' . (int)($_SESSION['user_id'] ?? 0);
    $rl = isRateLimited($pdo, 'retrait_init', $rlId);
    if ($rl['blocked']) {
        ph_status(429);
        echo json_encode(['success' => false, 'message' => 'Trop de tentatives. Réessayez dans ' . ceil($rl['retry_after']/60) . ' min.']);
        ph_exit();
    }
    recordFailedAttempt($pdo, 'retrait_init', $rlId, 10, 300, 300);

    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    requireCsrfToken($input['csrf_token'] ?? null);

    // ── Infos de l'admin connecté (utilisées comme valeurs par défaut
    // pour le nom / email du destinataire, afin de ne plus avoir à les
    // saisir dans le formulaire : par défaut, l'admin retire vers son
    // propre nom / email). ─────────────────────────────────────────
    $adminInfoStmt = $pdo->prepare("SELECT fullname, email, phone FROM users WHERE id=? LIMIT 1");
    $adminInfoStmt->execute([(int)($_SESSION['user_id'] ?? 0)]);
    $adminInfo = $adminInfoStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $montant     = (float)($input['montant'] ?? 0);
    $devise      = strtoupper(trim($input['devise'] ?? 'XOF'));
    $modeInput   = strtolower(trim($input['mode'] ?? ''));
    $methode     = trim($input['methode'] ?? '');
    $msisdn      = trim($input['msisdn'] ?? '');
    $nom         = trim($input['nom'] ?? '') ?: trim($adminInfo['fullname'] ?? 'Administrateur');
    $email       = trim($input['email'] ?? '') ?: trim($adminInfo['email'] ?? '');
    $description = trim($input['description'] ?? '') ?: 'Retrait administrateur';

    if ($montant <= 0) {
        echo json_encode(['success' => false, 'message' => 'Montant invalide.']);
        ph_exit();
    }
    if (empty($methode)) {
        echo json_encode(['success' => false, 'message' => 'La méthode de retrait est requise (ex: mtn_bj, orange_ci, wave_sn...).']);
        ph_exit();
    }
    if (empty($msisdn)) {
        echo json_encode(['success' => false, 'message' => 'Le numéro du destinataire (msisdn) est requis.']);
        ph_exit();
    }
    if (empty($email)) {
        echo json_encode(['success' => false, 'message' => 'L\'email du destinataire est requis.']);
        ph_exit();
    }
    if (!in_array($modeInput, ['sandbox', 'live'], true)) {
        echo json_encode(['success' => false, 'message' => 'Le mode (sandbox ou live) est requis et doit être valide.']);
        ph_exit();
    }

    $nameParts = explode(' ', $nom ?: 'Beneficiaire', 2);
    $firstName = trim($nameParts[0] ?? 'Beneficiaire');
    $lastName  = trim($nameParts[1] ?? '');
    if (empty($lastName)) $lastName = $firstName;

    // ── Vérifier le solde disponible avant d'envoyer la demande ──────
    // Chiffre d'affaires total (transactions réussies, tous modes confondus)
    // moins les retraits déjà effectués ou en attente, pour ce même mode.
    $stmtMoyen = $pdo->query("SELECT * FROM moyens_paiements WHERE active = 1 LIMIT 1");
    $moyen     = $stmtMoyen ? $stmtMoyen->fetch(PDO::FETCH_ASSOC) : null;

    if (!$moyen) {
        echo json_encode(['success' => false, 'message' => 'Aucun moyen de paiement actif.']);
        ph_exit();
    }

    // ── Mode : on utilise le mode choisi par l'administrateur dans le
    // formulaire (Sandbox/Live), et non le mode "par défaut" configuré sur
    // le moyen de paiement. Le moyen de paiement actif stocke une clé pour
    // chacun des deux modes (cle_sandbox / cle_live) ; on sélectionne ici
    // la clé correspondant au mode réellement demandé pour ce retrait.
    $mode    = $modeInput; // 'sandbox' | 'live'
    $apiKey  = decryptSecret(($mode === 'live') ? ($moyen['cle_live'] ?? '') : ($moyen['cle_sandbox'] ?? ''));

    if (empty($apiKey)) {
        echo json_encode(['success' => false, 'message' => 'Clé API non configurée pour le mode ' . ucfirst($mode) . '.']);
        ph_exit();
    }

    // ── Chiffre d'affaires total (transactions réussies) pour ce mode ──
    $revenue = 0.0;
    $revSources = [
        ['table' => 'paiement',    'statut' => 'success'],
        ['table' => 'paiement_cv', 'statut' => 'success'],
        ['table' => 'paiements',   'statut' => 'succes'],
    ];
    foreach ($revSources as $src) {
        try {
            $stmtR = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM `{$src['table']}` WHERE statut = ? AND LOWER(COALESCE(mode,'')) = ?");
            $stmtR->execute([$src['statut'], $mode]);
            $revenue += (float)$stmtR->fetchColumn();
        } catch (Exception $e) {}
    }

    // ── Retraits déjà effectués ou en attente, pour ce mode ───────────
    $stmtW = $pdo->prepare("SELECT COALESCE(SUM(montant),0) FROM retraits WHERE mode = ? AND statut IN ('success','pending','processing')");
    $stmtW->execute([$mode]);
    $dejaRetire = (float)$stmtW->fetchColumn();

    $soldeDisponible = $revenue - $dejaRetire;

    if ($montant > $soldeDisponible) {
        echo json_encode([
            'success' => false,
            'message' => 'Solde disponible insuffisant. Solde retirable en mode ' . ucfirst($mode) . ' : ' . number_format($soldeDisponible, 0, ',', ' ') . ' ' . $devise . '.',
        ]);
        ph_exit();
    }

    // ── IP de l'admin ──────────────────────────────────────────────
    $ipAdmin = getClientIp();

    // ── Référence interne (utilisée tant que Moneroo n'a pas répondu) ─
    $refInterne = 'RET-' . date('YmdHis') . '-' . random_int(1000, 9999);

    // ── Payload Moneroo ────────────────────────────────────────────
    // Doc: https://docs.moneroo.io/payouts/initialize-payout
    $payload = [
        'amount'      => (int)$montant,
        'currency'    => $devise,
        'description' => $description,
        'method'      => $methode,
        'customer'    => [
            'email'      => $email,
            'first_name' => $firstName,
            'last_name'  => $lastName,
        ],
        'metadata'    => [
            'source'   => 'admin_retrait',
            'admin_id' => (string)($_SESSION['user_id'] ?? ''),
            'reference'=> $refInterne,
        ],
        'recipient'   => [
            'msisdn' => $msisdn,
        ],
    ];

    $ch = curl_init('https://api.moneroo.io/v1/payouts/initialize');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
            'Accept: application/json',
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_TIMEOUT        => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        throw new Exception('Erreur réseau : ' . $curlErr);
    }

    $resp = json_decode($response, true);

    // ── Insertion en base, quel que soit le résultat (traçabilité) ───
    $adminNom = trim($adminInfo['fullname'] ?? '') ?: ($_SESSION['user_name'] ?? 'Admin');

    if ($httpCode === 201 && !empty($resp['success']) && isset($resp['data']['id'])) {
        $monerooPayoutId = $resp['data']['id'];

        $stmtIns = $pdo->prepare("
            INSERT INTO retraits
                (reference, montant, devise, mode, methode,
                 destinataire_nom, destinataire_email, destinataire_msisdn,
                 description, statut, moneroo_payout_id, metadata,
                 admin_id, admin_nom, ip_admin)
            VALUES
                (:reference, :montant, :devise, :mode, :methode,
                 :dnom, :demail, :dmsisdn,
                 :description, 'pending', :moneroo_payout_id, :metadata,
                 :admin_id, :admin_nom, :ip_admin)
        ");
        $stmtIns->execute([
            'reference'          => $monerooPayoutId,
            'montant'            => $montant,
            'devise'             => $devise,
            'mode'               => $mode,
            'methode'            => $methode,
            'dnom'               => $nom ?: null,
            'demail'             => $email,
            'dmsisdn'            => $msisdn,
            'description'        => $description,
            'moneroo_payout_id'  => $monerooPayoutId,
            'metadata'           => json_encode($resp['data']),
            'admin_id'           => (int)($_SESSION['user_id'] ?? 0),
            'admin_nom'          => $adminNom,
            'ip_admin'           => $ipAdmin,
        ]);

        clearRateLimit($pdo, 'retrait_init', $rlId);

        echo json_encode([
            'success'    => true,
            'message'    => 'Retrait initié avec succès. Statut : en attente de traitement.',
            'payout_id'  => $monerooPayoutId,
            'statut'     => 'pending',
        ]);
    } else {
        // Échec côté Moneroo : on trace quand même la tentative
        $failMsg = $resp['message'] ?? ('Moneroo a retourné une erreur (' . $httpCode . ').');

        $stmtInsFail = $pdo->prepare("
            INSERT INTO retraits
                (reference, montant, devise, mode, methode,
                 destinataire_nom, destinataire_email, destinataire_msisdn,
                 description, statut, motif_echec, metadata,
                 admin_id, admin_nom, ip_admin)
            VALUES
                (:reference, :montant, :devise, :mode, :methode,
                 :dnom, :demail, :dmsisdn,
                 :description, 'failed', :motif, :metadata,
                 :admin_id, :admin_nom, :ip_admin)
        ");
        $stmtInsFail->execute([
            'reference'   => $refInterne,
            'montant'     => $montant,
            'devise'      => $devise,
            'mode'        => $mode,
            'methode'     => $methode,
            'dnom'        => $nom ?: null,
            'demail'      => $email,
            'dmsisdn'     => $msisdn,
            'description' => $description,
            'motif'       => $failMsg,
            'metadata'    => $response ?: null,
            'admin_id'    => (int)($_SESSION['user_id'] ?? 0),
            'admin_nom'   => $adminNom,
            'ip_admin'    => $ipAdmin,
        ]);

        ph_status(422);
        echo json_encode(['success' => false, 'message' => $failMsg]);
    }

} catch (Exception $e) {
    error_log('[Admin/Retrait/Create] ' . $e->getMessage());
    ph_status(500);
    echo json_encode(['success' => false, 'message' => "Une erreur est survenue lors de l'initialisation du retrait. Veuillez réessayer."]);
}
