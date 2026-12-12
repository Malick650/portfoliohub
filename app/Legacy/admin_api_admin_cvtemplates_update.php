<?php
// pages/admin/cvtemplates/update.php
// POST /api/admin/cvtemplates/update
// Body JSON : { "id": 1, "abonnement_id": 2 }

ph_header('Content-Type: application/json; charset=utf-8');

$input        = json_decode(file_get_contents('php://input'), true);
$id           = (int)($input['id'] ?? 0);
$abonnementId = array_key_exists('abonnement_id', $input) ? $input['abonnement_id'] : false;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide.']);
    ph_exit();
}

try {
    $pdo = getDB();

    // Vérifier que le template CV existe
    $exist = $pdo->prepare("SELECT id, nom FROM cv_templates WHERE id = ?");
    $exist->execute([$id]);
    $current = $exist->fetch(PDO::FETCH_ASSOC);

    if (!$current) {
        echo json_encode(['success' => false, 'message' => 'Template CV introuvable.']);
        ph_exit();
    }

    if ($abonnementId === false) {
        echo json_encode(['success' => false, 'message' => 'Aucune donnée à mettre à jour.']);
        ph_exit();
    }

    $aboVal = ($abonnementId === null || $abonnementId === '' || $abonnementId === 'null')
              ? null
              : (int)$abonnementId;

    $pdo->prepare("UPDATE cv_templates SET abonnement_id = ? WHERE id = ?")
        ->execute([$aboVal, $id]);

    echo json_encode(['success' => true, 'message' => 'Template CV mis à jour.']);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur base de données : ' . $e->getMessage()]);
}
