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

    $montantBrut = $input['montant'] ?? 0;
    $montant     = (float)$montantBrut;
    $devise      = strtoupper(trim((string)($input['devise'] ?? 'XOF')));
    $modeInput   = strtolower(trim((string)($input['mode'] ?? '')));
    $methode     = strtolower(trim((string)($input['methode'] ?? '')));
    // D-060 : Moneroo attend le numéro au format international, chiffres seulement (« 22951345020 », sans « + » ni espaces).
    $msisdn      = preg_replace('/\D+/', '', (string)($input['msisdn'] ?? '')) ?? '';
    $nom         = trim((string)($input['nom'] ?? '')) ?: trim($adminInfo['fullname'] ?? 'Administrateur');
    $email       = trim((string)($input['email'] ?? '')) ?: trim($adminInfo['email'] ?? '');
    $description = mb_substr(trim((string)($input['description'] ?? '')) ?: 'Retrait administrateur', 0, 250);

    $refus = function (string $m) { ph_status(422); echo json_encode(['success' => false, 'message' => $m]); ph_exit(); };
    if ($montant <= 0 || floor($montant) != $montant) $refus('Montant invalide : Moneroo n\'accepte que des montants entiers, supérieurs à zéro.');
    if (!preg_match('/^[a-z0-9_]{2,40}$/', $methode)) $refus('La méthode de retrait est requise (ex : mtn_bj, orange_ci, wave_sn…).');
    if (!preg_match('/^[A-Z]{3}$/', $devise)) $refus('Devise invalide (code ISO à 3 lettres, ex : XOF).');
    if ($methode === 'moneroo_payout_demo') {
        if (strlen($msisdn) < 6) $refus('Numéro de compte de test invalide.');
    } else {
        if (strlen($msisdn) < 8 || strlen($msisdn) > 15) $refus('Numéro du destinataire invalide : format international attendu, avec l\'indicatif du pays (ex : 22997123456).');
        // L'indicatif doit correspondre au pays de la méthode (mtn_bj → 229…), sinon Moneroo refuse.
        $indicatifs = ['bj' => '229', 'sn' => '221', 'ci' => '225', 'tg' => '228', 'ml' => '223', 'bf' => '226', 'ne' => '227', 'gn' => '224', 'cm' => '237', 'gh' => '233', 'ng' => '234', 'ke' => '254', 'ug' => '256', 'tz' => '255', 'rw' => '250', 'cd' => '243', 'cg' => '242', 'ga' => '241', 'zm' => '260', 'mw' => '265'];
        $suffixe = preg_match('/_([a-z]{2})$/', $methode, $mm) ? $mm[1] : ($methode === 'togocel' ? 'tg' : '');
        if (isset($indicatifs[$suffixe]) && !str_starts_with($msisdn, $indicatifs[$suffixe])) {
            $refus('Le numéro doit commencer par l\'indicatif ' . $indicatifs[$suffixe] . ' pour la méthode ' . $methode . ' (ex : ' . $indicatifs[$suffixe] . '97123456).');
        }
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $refus('L\'e-mail du destinataire est requis et doit être valide.');
    if (!in_array($modeInput, ['sandbox', 'live'], true)) $refus('Le mode (sandbox ou live) est requis et doit être valide.');

    $nameParts = explode(' ', $nom ?: 'Beneficiaire', 2);
    $firstName = trim($nameParts[0] ?? 'Beneficiaire') ?: 'Beneficiaire';
    $lastName  = trim($nameParts[1] ?? '') ?: $firstName;

    // ── Clé du mode choisi (même source que les paiements : le moyen de paiement actif) ──
    $stmtMoyen = $pdo->query("SELECT * FROM moyens_paiements WHERE active = 1 LIMIT 1");
    $moyen     = $stmtMoyen ? $stmtMoyen->fetch(PDO::FETCH_ASSOC) : null;
    if (!$moyen) $refus('Aucun moyen de paiement actif : configurez Moneroo dans « Moyens de paiement ».');
    $mode   = $modeInput;
    $apiKey = decryptSecret(($mode === 'live') ? ($moyen['cle_live'] ?? '') : ($moyen['cle_sandbox'] ?? ''));
    if (empty($apiKey)) $refus('Clé API Moneroo non configurée (ou illisible) pour le mode ' . ucfirst($mode) . ' : renseignez-la dans « Moyens de paiement ».');

    // ── Solde retirable : calcul commun (D-060), paiements vérifiés auprès de Moneroo ──
    $soldeDisponible = \App\Support\Paiement\Soldes::retirable($mode);
    if ($montant > $soldeDisponible) {
        $refus('Solde retirable insuffisant en mode ' . ucfirst($mode) . ' : ' . number_format($soldeDisponible, 0, ',', ' ') . ' ' . $devise . ' (montants reçus moins retraits réussis et en cours).');
    }

    $ipAdmin    = getClientIp();
    $refInterne = 'RET-' . date('YmdHis') . '-' . random_int(1000, 9999);
    $adminNom   = trim($adminInfo['fullname'] ?? '') ?: ($_SESSION['user_name'] ?? 'Admin');

    // ── Verrou court : deux clics (ou deux onglets) ne créent pas deux retraits identiques ──
    $verrou = \Illuminate\Support\Facades\Cache::lock('retrait:' . (int)($_SESSION['user_id'] ?? 0), 30);
    if (!$verrou->get()) $refus('Un retrait est déjà en cours d\'envoi : patientez quelques secondes.');

    try {
        // Doc : https://docs.moneroo.io/payouts/initialize-payout — metadata : valeurs texte uniquement.
        $payload = [
            'amount'      => (int)$montant,
            'currency'    => $devise,
            'description' => $description,
            'method'      => $methode,
            'customer'    => ['email' => $email, 'first_name' => $firstName, 'last_name' => $lastName],
            'metadata'    => ['source' => 'admin_retrait', 'admin_id' => (string)($_SESSION['user_id'] ?? ''), 'reference' => $refInterne],
            'recipient'   => [($methode === 'moneroo_payout_demo' ? 'account_number' : 'msisdn') => $msisdn],
        ];
        $res = (new \App\Services\Payment\MonerooRetraits($apiKey))->initialiser($payload);

        $commun = [
            'montant' => $montant, 'devise' => $devise, 'mode' => $mode, 'methode' => $methode, 'dnom' => $nom ?: null, 'demail' => $email,
            'dmsisdn' => $msisdn, 'description' => $description, 'admin_id' => (int)($_SESSION['user_id'] ?? 0), 'admin_nom' => $adminNom, 'ip_admin' => $ipAdmin,
        ];
        $aErreurTech = \Illuminate\Support\Facades\Schema::hasColumn('retraits', 'erreur_technique');

        if ($res['ok']) {
            $pdo->prepare("
                INSERT INTO retraits (reference, montant, devise, mode, methode, destinataire_nom, destinataire_email, destinataire_msisdn,
                                      description, statut, moneroo_payout_id, metadata, admin_id, admin_nom, ip_admin)
                VALUES (:reference, :montant, :devise, :mode, :methode, :dnom, :demail, :dmsisdn,
                        :description, 'pending', :pid, :metadata, :admin_id, :admin_nom, :ip_admin)
            ")->execute($commun + ['reference' => $res['id'], 'pid' => $res['id'], 'metadata' => json_encode($res['brut']['data'] ?? [])]);
            $nouvelId = (int)$pdo->lastInsertId();
            clearRateLimit($pdo, 'retrait_init', $rlId);
            echo json_encode([
                'success' => true, 'id' => $nouvelId, 'payout_id' => $res['id'], 'statut' => 'pending',
                'message' => 'Retrait envoyé à Moneroo (HTTP ' . $res['http'] . '). Statut : en attente de l\'opérateur ; il se met à jour seul.',
            ]);
        } else {
            $failMsg = 'Moneroo a refusé le retrait : ' . $res['erreur'];
            $pdo->prepare("
                INSERT INTO retraits (reference, montant, devise, mode, methode, destinataire_nom, destinataire_email, destinataire_msisdn,
                                      description, statut, motif_echec, metadata, admin_id, admin_nom, ip_admin)
                VALUES (:reference, :montant, :devise, :mode, :methode, :dnom, :demail, :dmsisdn,
                        :description, 'failed', :motif, :metadata, :admin_id, :admin_nom, :ip_admin)
            ")->execute($commun + ['reference' => $refInterne, 'motif' => mb_substr($failMsg, 0, 250), 'metadata' => json_encode($res['brut']) ?: null]);
            if ($aErreurTech) {
                $pdo->prepare("UPDATE retraits SET erreur_technique = ? WHERE id = ?")->execute([$res['erreur'], (int)$pdo->lastInsertId()]);
            }
            error_log('[Admin/Retrait/Create] ' . $res['erreur']);
            ph_status(422);
            echo json_encode(['success' => false, 'message' => $failMsg, 'technique' => $res['erreur']]);
        }
    } finally {
        $verrou->release();
    }

} catch (Exception $e) {
    error_log('[Admin/Retrait/Create] ' . $e->getMessage());
    ph_status(500);
    // D-060 : l'administration voit l'erreur technique (fichier et ligne) pour savoir où corriger ; aucune clé n'y figure.
    echo json_encode(['success' => false, 'message' => "Erreur technique lors de l'initialisation du retrait.",
        'technique' => get_class($e) . ' : ' . mb_substr($e->getMessage(), 0, 500) . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')']);
}
