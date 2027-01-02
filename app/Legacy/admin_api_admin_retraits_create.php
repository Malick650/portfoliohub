<?php
// pages/admin/retraits/create.php
// POST /api/admin/retraits/create
// Body JSON: { montant, mode, mot_de_passe, numero_id } ou { montant, mode, mot_de_passe, methode, msisdn, enregistrer }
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
    $modeInput   = strtolower(trim((string)($input['mode'] ?? '')));
    $methode     = strtolower(trim((string)($input['methode'] ?? '')));
    $adminId     = (int)($_SESSION['user_id'] ?? 0);
    // D-095 : numéro enregistré (choisi par son identifiant : c'est le serveur qui relit le numéro scellé) ou nouveau numéro.
    $choisi      = !empty($input['numero_id']) ? \App\Services\Payment\NumerosRetrait::lire($adminId, (int)$input['numero_id']) : null;
    if ($choisi) $methode = $choisi['methode'];
    // D-060 : Moneroo attend le numéro au format international, chiffres seulement (« 22951345020 », sans « + » ni espaces).
    $msisdn      = $choisi['msisdn'] ?? preg_replace('/\D+/', '', (string)($input['msisdn'] ?? '')) ?? '';
    $nom         = trim((string)($input['nom'] ?? '')) ?: ($choisi['nom'] ?? '') ?: trim($adminInfo['fullname'] ?? 'Administrateur');
    $email       = trim((string)($input['email'] ?? '')) ?: trim($adminInfo['email'] ?? '');
    $description = mb_substr(trim((string)($input['description'] ?? '')) ?: 'Retrait administrateur', 0, 250);

    $refus = function (string $m) { ph_status(422); echo json_encode(['success' => false, 'message' => $m]); ph_exit(); };
    // D-156 : passerelle choisie dans la fenêtre ; jamais envoyé par une autre que celle affichée.
    if (!in_array($input['passerelle'] ?? 'moneroo', \App\Services\Payment\SoldesPasserelles::RETRAITS, true)) $refus('Les retraits par cette passerelle ne sont pas encore disponibles ici.');
    if ($montant <= 0 || floor($montant) != $montant) $refus('Montant invalide : Moneroo n\'accepte que des montants entiers, supérieurs à zéro.');
    // D-103 : montant tapé dans une autre devise. Le serveur refait la conversion avec son propre taux : ce qui part est ce qui était écrit sur le bouton.
    $devSaisie = strtoupper(trim(is_string($input['devise_saisie'] ?? null) ? $input['devise_saisie'] : ''));
    if ($devSaisie !== '' && $devSaisie !== 'XOF') {
        $saisi = is_int($input['saisi'] ?? null) || is_float($input['saisi'] ?? null) ? (float)$input['saisi'] : 0.0;
        $par = \App\Support\Paiement\Devises::parFcfa($devSaisie);
        if ($par === null || $saisi <= 0) $refus('Cette devise ne peut pas être convertie pour le moment. Choisissez le franc CFA.');
        if (abs($saisi * $par - $montant) > $par * 0.01 + 1) $refus('Le taux de change vient de changer. Rouvrez la fenêtre de retrait pour voir le montant exact.');
        $description = mb_substr($description . ' (demandé : ' . \App\Support\Paiement\Devises::montant($saisi, $devSaisie) . ')', 0, 250);
    }
    if (!empty($input['numero_id']) && !$choisi) $refus('Ce numéro enregistré n\'existe plus ou a été modifié : saisissez-le de nouveau.');
    // Devise et indicatif viennent du réseau, jamais du navigateur.
    if ($methode === \App\Support\Paiement\ReseauxRetrait::ESSAI) {
        if ($modeInput !== 'sandbox') $refus('Le moyen de test Moneroo ne sert qu\'en mode essai.');
        $devise = 'USD';
        if (strlen($msisdn) < 6 || strlen($msisdn) > 15) $refus('Numéro de compte de test invalide.');
    } else {
        $reseau = \App\Support\Paiement\ReseauxRetrait::trouver($methode);
        if (!$reseau) $refus('Choisissez le réseau qui reçoit l\'argent (MTN, Moov, Orange…).');
        $devise = $reseau['devise'];
        $msisdn = \App\Support\Paiement\ReseauxRetrait::numero($methode, $msisdn);
        if ($msisdn === null) $refus('Ce numéro n\'est pas un numéro ' . $reseau['nom'] . ' du pays choisi (' . $reseau['nom_pays'] . '). Exemple : ' . $reseau['exemple'] . '.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $refus('L\'e-mail du destinataire est requis et doit être valide.');
    if ($modeInput === 'live' && in_array($msisdn, array_merge(...array_values(\App\Support\Paiement\ReseauxRetrait::ESSAIS)), true)) $refus('C\'est un numéro d\'essai : il ne reçoit pas d\'argent réel. Passez en mode Essai ou changez de numéro.');
    if (!in_array($modeInput, ['sandbox', 'live'], true)) $refus('Le mode (sandbox ou live) est requis et doit être valide.');

    // D-153 : le mot de passe de l'administrateur est demandé à CHAQUE retrait, même vers un numéro enregistré : une session volée ne suffit jamais.
    $empreinteMdp = (string)$pdo->query('SELECT password FROM users WHERE id=' . $adminId)->fetchColumn();
    if ($empreinteMdp === '') $refus('Définissez d\'abord un mot de passe dans Paramètres : il est demandé pour chaque retrait.');
    if (!is_string($input['mot_de_passe'] ?? null) || !password_verify($input['mot_de_passe'], $empreinteMdp)) {
        \App\Services\JournalSecurite::noter('retrait_mdp_refuse', 2, 'mot de passe refusé pour un retrait');
        ph_status(422);
        echo json_encode(['success' => false, 'champ' => 'mot_de_passe', 'message' => 'Mot de passe incorrect.']);
        ph_exit();
    }
    $numeroId = $choisi ? (int)$input['numero_id'] : ($methode === \App\Support\Paiement\ReseauxRetrait::ESSAI ? 0 : \App\Services\Payment\NumerosRetrait::connu($adminId, $methode, $msisdn));

    $nameParts = explode(' ', $nom ?: 'Beneficiaire', 2);
    $firstName = trim($nameParts[0] ?? 'Beneficiaire') ?: 'Beneficiaire';
    $lastName  = trim($nameParts[1] ?? '') ?: $firstName;

    // ── Clé du mode choisi (celle de Moneroo, même quand une autre passerelle encaisse) ──
    $moyen = \App\Services\Payment\Passerelles::moyen('moneroo')?->getAttributes();   // jamais la clé d'une autre passerelle (D-146)
    if (!$moyen) $refus('Moneroo n’est pas configuré : ajoutez-le dans « Moyens de paiement ».');
    $mode   = $modeInput;
    $apiKey = decryptSecret(($mode === 'live') ? ($moyen['cle_live'] ?? '') : ($moyen['cle_sandbox'] ?? ''));
    if (empty($apiKey)) $refus('Clé API Moneroo non configurée (ou illisible) pour le mode ' . ucfirst($mode) . ' : renseignez-la dans « Moyens de paiement ».');

    $ipAdmin    = getClientIp();
    $refInterne = 'RET-' . date('YmdHis') . '-' . random_int(1000, 9999);
    $adminNom   = trim($adminInfo['fullname'] ?? '') ?: ($_SESSION['user_name'] ?? 'Admin');

    // ── Un seul retrait à la fois pour TOUTE la plateforme, solde relu sous ce verrou (D-096). Avant, le solde était lu avant un verrou propre
    //    à chaque administrateur : deux retraits lancés ensemble pouvaient dépasser le solde. 90 s : plus long que l'appel à Moneroo (38 s au plus).
    $verrou = \Illuminate\Support\Facades\Cache::lock('retrait:plateforme', 90);
    if (!$verrou->get()) $refus('Un retrait est déjà en cours d\'envoi : patientez quelques secondes.');

    try {
        // ── Solde retirable : calcul commun (D-060), paiements vérifiés auprès de Moneroo ──
        $soldeDisponible = \App\Support\Paiement\Soldes::retirable($mode);
        if ($montant > $soldeDisponible) {
            $refus('Solde retirable insuffisant en mode ' . ucfirst($mode) . ' : ' . number_format(max(0, floor($soldeDisponible)), 0, ',', ' ') . ' FCFA (montants reçus moins retraits réussis et en cours).');
        }

        // Doc : https://docs.moneroo.io/payouts/initialize-payout — metadata : valeurs texte uniquement.
        $payload = [
            'amount'      => (int)$montant,
            'currency'    => $devise,
            'description' => $description,
            'method'      => $methode,
            'customer'    => ['email' => $email, 'first_name' => $firstName, 'last_name' => $lastName],
            'metadata'    => ['source' => 'admin_retrait', 'admin_id' => (string)($_SESSION['user_id'] ?? ''), 'reference' => $refInterne],
            'recipient'   => [$methode === 'moneroo_payout_demo' ? 'account_number' : 'msisdn' => $methode === 'moneroo_payout_demo' ? (int)$msisdn : $msisdn /* compte d'essai : un nombre (doc Moneroo) */],
        ];
        // D-103 : le retrait est écrit et réservé AVANT l'appel. Si le serveur tombe pendant l'envoi, la ligne reste : l'argent n'est jamais parti sans trace,
        // et le montant reste retiré du solde. Le webhook retrouve la ligne par cette référence interne (RetraitSuivi::rattacher).
        ignore_user_abort(true);   // page fermée pendant l'envoi : la réponse de Moneroo est quand même enregistrée
        $pdo->prepare("
            INSERT INTO retraits (reference, montant, devise, mode, methode, destinataire_nom, destinataire_email, destinataire_msisdn,
                                  description, statut, motif_echec, admin_id, admin_nom, ip_admin)
            VALUES (:reference, :montant, :devise, :mode, :methode, :dnom, :demail, :dmsisdn,
                    :description, 'pending', :motif, :admin_id, :admin_nom, :ip_admin)
        ")->execute(['reference' => $refInterne, 'motif' => 'Envoi non confirmé : vérifiez sur Moneroo si ce retrait est parti.',
            'montant' => $montant, 'devise' => $devise, 'mode' => $mode, 'methode' => $methode, 'dnom' => $nom ?: null, 'demail' => $email,
            'dmsisdn' => $msisdn, 'description' => $description, 'admin_id' => (int)($_SESSION['user_id'] ?? 0), 'admin_nom' => $adminNom, 'ip_admin' => $ipAdmin]);
        $nouvelId = (int)$pdo->lastInsertId();
        $noter = fn (string $sql, array $v) => $pdo->prepare("UPDATE retraits SET $sql WHERE id = ? AND statut = 'pending'")->execute([...$v, $nouvelId]);

        $res = (new \App\Services\Payment\MonerooRetraits($apiKey))->initialiser($payload);
        $aErreurTech = \Illuminate\Support\Facades\Schema::hasColumn('retraits', 'erreur_technique');

        if ($res['ok']) {
            $noter('moneroo_payout_id = ?, metadata = ?, motif_echec = NULL', [$res['id'], json_encode($res['brut']['data'] ?? [])]);
            \App\Services\JournalSecurite::noter('retrait_envoye', 1, 'retrait ' . $refInterne . ' (' . $mode . ')');
            $enregistre = $mode === 'live' && $numeroId === null && !empty($input['enregistrer']) && \App\Services\Payment\NumerosRetrait::enregistrer($adminId, $methode, $msisdn, $nom);
            if ($numeroId) \App\Services\Payment\NumerosRetrait::servi($adminId, $numeroId);
            echo json_encode([
                'success' => true, 'id' => $nouvelId, 'payout_id' => $res['id'], 'statut' => 'pending', 'enregistre' => $enregistre, 'numeros' => \App\Services\Payment\NumerosRetrait::liste($adminId),
                'message' => 'Demande reçue par Moneroo. Réponse de la passerelle en attente.',
            ]);
        } elseif (!empty($res['incertain'])) {
            // Réponse de Moneroo perdue : l'argent est peut-être parti. Le montant reste réservé tant qu'on ne sait pas, sinon un second essai paierait deux fois.
            $noter('motif_echec = ?', ['Moneroo n’a pas répondu : vérifiez sur Moneroo si ce retrait est parti.']);
            \App\Services\JournalSecurite::noter('retrait_incertain', 3, 'retrait ' . $refInterne);
            ph_status(202);
            echo json_encode(['success' => false, 'incertain' => true, 'technique' => $res['erreur'],
                'message' => 'Moneroo n’a pas répondu à temps. Le retrait est peut-être parti : ne le refaites pas. Regardez sur Moneroo, puis appuyez sur « Vérifier » dans la liste.']);
        } else {
            $failMsg = \App\Support\Paiement\ErreursPasserelle::phrase((string)$res['erreur']);
            if ($aErreurTech) $noter('erreur_technique = ?', [$res['erreur']]);
            $noter("statut = 'failed', motif_echec = ?, metadata = ?", [mb_substr('Moneroo a refusé le retrait : ' . $res['erreur'], 0, 250), json_encode($res['brut']) ?: null]);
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
