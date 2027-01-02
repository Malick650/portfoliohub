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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('subscriptions', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission subscriptions requise', 'code'=>403]); ph_exit();
    }
});

// pages/admin/subscriptions/create.php
// POST /api/admin/subscriptions/create

ob_start();
ph_header('Content-Type: application/json; charset=utf-8');

function jsonOut(array $data, int $code = 200): void {
    ob_end_clean();
    ph_status($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    ph_exit();
}

$raw   = file_get_contents('php://input');
$input = json_decode($raw, true);

if (!is_array($input)) {
    jsonOut(['success' => false, 'message' => 'Corps de requête JSON invalide.'], 400);
}

if ($refus = \App\Services\Billing\PlanDroits::valider($input)) jsonOut(['success' => false, 'message' => $refus], 422);

// Validation
$nom                      = trim($input['nom'] ?? '');
$description              = trim($input['description'] ?? '');
$prix                     = isset($input['prix']) ? (float)$input['prix'] : null;
$devise                   = 'XOF';   // les prix restent gardés en francs CFA (D-157)
$duree_jours              = isset($input['duree_jours']) ? (int)$input['duree_jours'] : null;
$nombre_portfolios_max    = isset($input['nombre_portfolios_max']) ? (int)$input['nombre_portfolios_max'] : null;
$nombre_cv_max            = isset($input['nombre_cv_max']) ? (int)$input['nombre_cv_max'] : 0;
$nb_tentatives_modification = isset($input['nb_tentatives_modification']) ? (int)$input['nb_tentatives_modification'] : 0;

if (empty($nom))                               jsonOut(['success' => false, 'message' => 'Le nom est requis.'], 422);
if ($prix === null || $prix < 0)               jsonOut(['success' => false, 'message' => 'Le prix est invalide.'], 422);
if ($duree_jours === null || $duree_jours < 0) jsonOut(['success' => false, 'message' => 'La durée est invalide.'], 422);
if ($nombre_portfolios_max === null || $nombre_portfolios_max < 0)
                                               jsonOut(['success' => false, 'message' => 'Le nombre de portfolios est invalide.'], 422);

// Appels de recherche du plan : obligatoires et jamais au-dessus des limites de la page « API »
if ($refus = \App\Services\Billing\QuotaRecherche::validerPlan($input)) jsonOut(['success' => false, 'message' => $refus], 422);

try {
    $pdo = getDB();

    // Vérifier doublon de nom
    $check = $pdo->prepare("SELECT id FROM abonnements WHERE nom = ?");
    $check->execute([$nom]);
    if ($check->fetch()) {
        jsonOut(['success' => false, 'message' => 'Un abonnement avec ce nom existe déjà.'], 409);
    }

    // Vérification cohérence devise : si des abonnements existent déjà,
    // forcer la devise existante (règle : une seule devise pour tous)
    $deviseLock = $pdo->query("SELECT devise FROM abonnements LIMIT 1")->fetchColumn();
    if ($deviseLock !== false && $deviseLock !== $devise) {
        // Forcer la devise existante silencieusement (le front l'a déjà fait, sécurité côté serveur)
        $devise = $deviseLock;
    }

    // D-157 : prix tapé dans la devise du site, gardé en francs CFA
    $saisi = $prix;
    $prix = \App\Support\Paiement\PrixSaisis::entree($saisi, null, $devise);

    // Le prix de création CV et le prix de création portfolio sont des réglages
    // globaux, uniformes sur tous les abonnements : on récupère ceux déjà en
    // vigueur sur un abonnement existant plutôt que de les prendre du formulaire.
    $prixCreationCvGlobal        = (float)($pdo->query("SELECT prix_creation_cv FROM abonnements LIMIT 1")->fetchColumn() ?: 0);
    $prix_creation_portfolio     = (float)($pdo->query("SELECT prix_creation_portfolio FROM abonnements LIMIT 1")->fetchColumn() ?: 0);

    $stmt = $pdo->prepare("
        INSERT INTO abonnements (nom, description, prix, devise, duree_jours, nombre_portfolios_max, nombre_cv_max, prix_creation_portfolio, prix_creation_cv, nb_tentatives_modification)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $nom,
        $description ?: null,
        $prix,
        $devise,
        $duree_jours,
        $nombre_portfolios_max,
        $nombre_cv_max,
        $prix_creation_portfolio,
        $prixCreationCvGlobal,
        max(0, $nb_tentatives_modification)
    ]);

    $nouvelId = (int)$pdo->lastInsertId();
    \App\Support\Paiement\PrixSaisis::noter('plan:' . $nouvelId, $saisi, $devise);
    \App\Services\Billing\PlanDroits::enregistrer($pdo, $nouvelId, $input);   // droits du plan (D-047)

    jsonOut([
        'success' => true,
        'message' => 'Abonnement créé avec succès.',
        'id'      => $nouvelId
    ], 201);

} catch (Exception $e) {
    jsonOut(['success' => false, 'message' => phErreur($e)], 500);
}