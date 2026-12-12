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
            $GLOBALS['adminHasAllPerms'] = empty($rows);
            $GLOBALS['adminPermissions'] = $rows;
            $GLOBALS['adminPermissionsLoaded'] = true;
        } catch(Exception $e) { $GLOBALS['adminHasAllPerms'] = true; }
    }
    if (!($GLOBALS['adminHasAllPerms'] ?? true) && !in_array('templates', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission templates requise', 'code'=>403]); ph_exit();
    }
});

// PUT /api/admin/cv_templates/{id} — Mise à jour complète d'un template CV
ph_header('Content-Type: application/json; charset=utf-8');

$id    = (int)($_GET['id'] ?? 0);
$input = json_decode(file_get_contents('php://input'), true) ?: [];

// Support ancien format (POST avec id dans body)
if (!$id) $id = (int)($input['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide.']); ph_exit();
}

try {
    $pdo = getDB();

    // Vérifier que le template CV existe
    $exist = $pdo->prepare("SELECT id, nom FROM cv_templates WHERE id = ?");
    $exist->execute([$id]);
    $current = $exist->fetch(PDO::FETCH_ASSOC);
    if (!$current) {
        echo json_encode(['success' => false, 'message' => 'Template CV introuvable.']); ph_exit();
    }

    // Construire la mise à jour dynamiquement selon les champs fournis
    $sets  = [];
    $vals  = [];

    if (isset($input['nom'])) {
        $nom = trim($input['nom']);
        if ($nom === '') { echo json_encode(['success'=>false,'message'=>'Le nom est obligatoire.']); ph_exit(); }
        $sets[] = 'nom = ?'; $vals[] = $nom;
    }
    if (isset($input['slug'])) {
        $slug = trim($input['slug']);
        if ($slug === '') { echo json_encode(['success'=>false,'message'=>'Le slug est obligatoire.']); ph_exit(); }
        // Vérifier unicité du slug (sauf pour le template courant)
        $slugCheck = $pdo->prepare("SELECT id FROM cv_templates WHERE slug = ? AND id != ?");
        $slugCheck->execute([$slug, $id]);
        if ($slugCheck->fetch()) { echo json_encode(['success'=>false,'message'=>'Ce slug est déjà utilisé.']); ph_exit(); }
        $sets[] = 'slug = ?'; $vals[] = $slug;
    }
    if (isset($input['file_path'])) {
        $sets[] = 'file_path = ?'; $vals[] = trim($input['file_path']);
    }
    if (isset($input['description'])) {
        $sets[] = 'description = ?'; $vals[] = trim($input['description']) ?: null;
    }
    if (isset($input['preview_img'])) {
        $sets[] = 'preview_img = ?'; $vals[] = trim($input['preview_img']) ?: null;
    }
    if (array_key_exists('abonnement_id', $input)) {
        $aboVal = ($input['abonnement_id'] === null || $input['abonnement_id'] === '' || $input['abonnement_id'] === 'null')
                  ? null : (int)$input['abonnement_id'];
        $sets[] = 'abonnement_id = ?'; $vals[] = $aboVal;
    }
    if (isset($input['is_active'])) {
        $newActive = (int)$input['is_active'];
        // Empêcher la désactivation d'un template encore utilisé par des CV
        if ($newActive === 0) {
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM cv WHERE template_id = ?");
            $stmtCount->execute([$id]);
            $nbCvUtilisant = (int)$stmtCount->fetchColumn();
            if ($nbCvUtilisant > 0) {
                $tplNomActuel = $current['nom'] ?? '';
                $msg = $tplNomActuel
                    ? "Impossible de désactiver le template « {$tplNomActuel} » : il est actuellement utilisé par {$nbCvUtilisant} CV. Les utilisateurs concernés doivent d'abord changer de template avant de pouvoir le désactiver."
                    : "Impossible de désactiver ce template : il est actuellement utilisé par {$nbCvUtilisant} CV.";
                echo json_encode(['success' => false, 'message' => $msg, 'in_use' => true, 'usage_count' => $nbCvUtilisant]);
                ph_exit();
            }
        }
        $sets[] = 'is_active = ?'; $vals[] = $newActive;
    }

    if (empty($sets)) {
        echo json_encode(['success' => false, 'message' => 'Aucune donnée à mettre à jour.']); ph_exit();
    }

    $sets[]  = 'updated_at = NOW()';
    $vals[]  = $id;
    $pdo->prepare("UPDATE cv_templates SET " . implode(', ', $sets) . " WHERE id = ?")
        ->execute($vals);

    echo json_encode(['success' => true, 'message' => 'Template CV mis à jour.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur base de données : ' . $e->getMessage()]);
}
