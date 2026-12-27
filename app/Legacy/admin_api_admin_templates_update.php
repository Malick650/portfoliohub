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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('templates', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission templates requise', 'code'=>403]); ph_exit();
    }
});

// pages/admin/templates/update.php
// POST /api/admin/templates/update
// Body JSON : { "id": 1, "nom": "...", "abonnement_id": 2 }
// — nom          : optionnel (si absent, on ne le modifie pas)
// — abonnement_id: optionnel, null pour dissocier

$input        = json_decode(file_get_contents('php://input'), true);
$id           = (int)($input['id'] ?? 0);
$nom          = isset($input['nom']) ? trim($input['nom']) : null;
$abonnementId = array_key_exists('abonnement_id', $input) ? $input['abonnement_id'] : false;
$isActive     = array_key_exists('is_active', $input) ? (int)$input['is_active'] : false;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide.']);
    ph_exit();
}

if ($nom !== null && $nom !== '' && strlen($nom) > 150) {
    echo json_encode(['success' => false, 'message' => 'Le nom ne doit pas dépasser 150 caractères.']);
    ph_exit();
}

// ── Helper : nom → nom de fichier ────────────────────────────
function nomToFileName(string $nom): string {
    $f = strtolower(trim($nom));
    $f = \Illuminate\Support\Str::ascii($f);
    $f = preg_replace('/[^a-z0-9]+/', '-', $f);
    return trim($f, '-') . '.php';
}

try {
    $pdo = getDB();

    // ── Charger le template existant (nom + file_path actuels) ──
    $exist = $pdo->prepare("SELECT id, nom, file_path FROM templates WHERE id = ?");
    $exist->execute([$id]);
    $current = $exist->fetch(PDO::FETCH_ASSOC);

    if (!$current) {
        echo json_encode(['success' => false, 'message' => 'Template introuvable.']);
        ph_exit();
    }

    // ── Construire les colonnes à mettre à jour ───────────────
    $sets   = [];
    $params = [];

    // ── Gestion du renommage ──────────────────────────────────
    $newFilePath = null;

    if ($nom !== null && $nom !== '' && $nom !== $current['nom']) {

        // Unicité du nom (sauf soi-même)
        $ck = $pdo->prepare("SELECT id FROM templates WHERE nom = ? AND id != ?");
        $ck->execute([$nom, $id]);
        if ($ck->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Un autre template avec ce nom existe déjà.']);
            ph_exit();
        }

        // Nouveau nom de fichier
        $newFileName = nomToFileName($nom);
        $newFilePath = 'pages/utilisateur/templates/' . $newFileName;

        $tplDir     = resource_path('views/portfolio/templates');
        $newAbsPath = $tplDir . '/' . $newFileName;

        // Ancien fichier physique
        // Le fichier d'un modèle est toujours cherché dans le dossier des vues, d'après le seul nom de fichier (jamais un chemin libre).
        $oldBase = $current['file_path'] ? pathinfo($current['file_path'], PATHINFO_FILENAME) : '';
        $oldAbsPath = preg_match('/^[a-z0-9_\-]+$/i', $oldBase) ? $tplDir . '/' . $oldBase . '.php' : null;

        if (!is_dir($tplDir)) {
            mkdir($tplDir, 0755, true);
        }

        // Jamais par-dessus un autre modèle livré avec le site, ni vers un nom sans lettre ni chiffre.
        if ($newFileName === '.php' || (file_exists($newAbsPath) && $newAbsPath !== $oldAbsPath)) {
            echo json_encode(['success' => false, 'message' => 'Ce nom est déjà pris par un autre modèle. Choisissez un autre nom.']);
            ph_exit();
        }
        if ($oldAbsPath && file_exists($oldAbsPath)) {
            // Renommer l'ancien fichier vers le nouveau nom
            if (!rename($oldAbsPath, $newAbsPath)) {
                echo json_encode(['success' => false, 'message' => 'Impossible de renommer le fichier template.']);
                ph_exit();
            }
            chmod($newAbsPath, 0644);
        } elseif (!file_exists($newAbsPath)) {
            // Aucun fichier existant : créer un stub vide avec le nouveau nom
            // (le stub complet est géré par create.php ; ici on génère un minimum)
            $nomSafe = trim(preg_replace('/[^\\p{L}\\p{N} _.\\-]/u', '', (string)$nom));
            $stub = <<<PHP
<?php
/**
 * Template : {$nomSafe}
 * Renommé / créé automatiquement par PortfolioHub.
 *
 * Variables disponibles : \$portfolio (array), \$mode ('public'|'preview')
 * Personnalisez librement ce fichier.
 */
if (!isset(\$portfolio)) { ph_status(400); ph_exit(); }
foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees'] as \$f) {
    if (isset(\$portfolio[\$f]) && is_string(\$portfolio[\$f])) \$portfolio[\$f] = json_decode(\$portfolio[\$f], true) ?: [];
    if (!isset(\$portfolio[\$f])) \$portfolio[\$f] = [];
}
\$fullName = htmlspecialchars(trim((\$portfolio['prenom']??'').' '.(\$portfolio['nom']??'')));
?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= \$fullName ?> — Portfolio</title></head>
<body><h1><?= \$fullName ?></h1><p><?= htmlspecialchars(\$portfolio['titre']??'') ?></p>
<!-- TODO : personnaliser ce template ({$nomSafe}) --></body></html>
PHP;
            if (file_put_contents($newAbsPath, $stub) === false) {
                echo json_encode(['success' => false, 'message' => 'Impossible de créer le fichier template : ' . $newFilePath]);
                ph_exit();
            }
            chmod($newAbsPath, 0644);
        }

        $sets[]   = 'nom = ?';
        $params[] = $nom;
        $sets[]   = 'file_path = ?';
        $params[] = $newFilePath;

    } elseif ($nom !== null && $nom !== '') {
        // Nom inchangé mais explicitement envoyé : pas de renommage de fichier
        $sets[]   = 'nom = ?';
        $params[] = $nom;
    }

    // ── Abonnement ────────────────────────────────────────────
    if ($abonnementId !== false) {
        $aboVal   = ($abonnementId === null || $abonnementId === '' || $abonnementId === 'null')
                    ? null
                    : (int)$abonnementId;
        $sets[]   = 'abonnement_id = ?';
        $params[] = $aboVal;
    }

    // ── is_active ─────────────────────────────────────────────
    if ($isActive !== false) {
        // Empêcher la désactivation d'un template encore utilisé par des portfolios
        if ((int)$isActive === 0) {
            $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM portfolios WHERE template_id = ?");
            $stmtCount->execute([$id]);
            $nbPortfoliosUtilisant = (int)$stmtCount->fetchColumn();
            if ($nbPortfoliosUtilisant > 0) {
                $tplNomActuel = $current['nom'] ?? '';
                $msg = $tplNomActuel
                    ? "Impossible de désactiver le template « {$tplNomActuel} » : il est actuellement utilisé par {$nbPortfoliosUtilisant} portfolio(s). Les utilisateurs concernés doivent d'abord changer de template avant de pouvoir le désactiver."
                    : "Impossible de désactiver ce template : il est actuellement utilisé par {$nbPortfoliosUtilisant} portfolio(s).";
                echo json_encode(['success' => false, 'message' => $msg, 'in_use' => true, 'usage_count' => $nbPortfoliosUtilisant]);
                ph_exit();
            }
        }
        $sets[]   = 'is_active = ?';
        $params[] = $isActive ? 1 : 0;
    }

    if (empty($sets)) {
        echo json_encode(['success' => false, 'message' => 'Aucune donnée à mettre à jour.']);
        ph_exit();
    }

    $params[] = $id;
    $sql = "UPDATE templates SET " . implode(', ', $sets) . " WHERE id = ?";
    $pdo->prepare($sql)->execute($params);

    $response = [
        'success' => true,
        'message' => 'Template mis à jour.',
    ];
    if ($newFilePath) {
        $response['file_path'] = $newFilePath;
    }

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => phErreur($e)]);
}