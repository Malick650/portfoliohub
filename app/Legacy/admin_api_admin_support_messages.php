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
    if (!($GLOBALS['adminHasAllPerms'] ?? false) && !in_array('support', $GLOBALS['adminPermissions'] ?? [], true)) {
        ph_header('Content-Type: application/json'); ph_status(403);
        echo json_encode(['error'=>'Acces refuse - permission support requise', 'code'=>403]); ph_exit();
    }
});

ph_header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'messages'=>[],'error'=>'Non authentifié']);
    ph_exit();
}

$user_id = (int)($_GET['user_id'] ?? 0);
$liste = !empty($_GET['liste']) ? \App\Support\Chat\Discussions::liste() : null;   // discussions à jour (D-095)
if (!$user_id && $liste !== null) {
    echo json_encode(['success' => true, 'maintenant' => round(microtime(true), 3), 'discussions' => $liste, 'messages' => []]);
    ph_exit();
}
if (!$user_id) {
    echo json_encode(['success'=>false,'messages'=>[],'error'=>'user_id manquant']);
    ph_exit();
}

// La colonne `attachments` (pièces jointes) est ajoutée par la migration 2026_12_06_000001 ; tant qu'elle n'existe pas, la page
// continue de fonctionner en texte seul au lieu de planter.
function admin_hasAttachmentsColumn(PDO $pdo): bool {
    static $has = null;
    if ($has === null) {
        try { $has = (bool) $pdo->query("SHOW COLUMNS FROM support_messages LIKE 'attachments'")->fetch(); } catch (Exception $e) { $has = false; }
    }
    return $has;
}

function admin_timeAgo(string $dt): string {
    $diff = time() - strtotime($dt);
    if ($diff < 60)     return "À l'instant";
    if ($diff < 3600)   return 'Il y a ' . floor($diff/60) . ' min';
    if ($diff < 86400)  return 'Il y a ' . floor($diff/3600) . 'h';
    if ($diff < 172800) return 'Hier';
    return \App\Support\Heure::date('d/m/Y à H:i', strtotime($dt));
}

try {
    $pdo = getDB();

    // Créer la table si elle n'existe pas
    /* DDL gere par les migrations */

    // Migration : ajouter email_sent si absent
    try { /* DDL gere par les migrations */ } catch(Exception $e) {}

    // ── Vérifier si un message utilisateur non lu attend depuis 30 secondes → email admin ──
    \Illuminate\Support\defer(fn () => checkAndNotifyAdmin($pdo, $user_id));   // courriel éventuel après la réponse (D-054) : la conversation se met à jour sans attendre le SMTP

    // rien de nouveau depuis le dernier passage : réponse courte
    $apres = (int) ($_GET['apres'] ?? 0);
    if ($apres > 0) {
        $dernier = $pdo->prepare('SELECT MAX(id) FROM support_messages WHERE user_id = ?');
        $dernier->execute([$user_id]);
        if ((int) $dernier->fetchColumn() <= $apres) {
            echo json_encode(['success' => true, 'maintenant' => round(microtime(true), 3), 'inchange' => true, 'discussions' => $liste, 'messages' => []]);
            ph_exit();
        }
    }
    $withFiles = admin_hasAttachmentsColumn($pdo);
    $stmt = $pdo->prepare("SELECT id, sender, message, is_read, created_at" . ($withFiles ? ", attachments" : "") . " FROM support_messages WHERE user_id=? ORDER BY created_at ASC, id ASC");
    $stmt->execute([$user_id]);
    $msgs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $__base = defined('BASE_PATH') ? rtrim((string) BASE_PATH, '/') : '';
    foreach($msgs as &$m) {
        $m['time_ago'] = admin_timeAgo($m['created_at']);
        // Pièces jointes : adresses authentifiées (permission « support »), sans chemin disque ni nom stocké.
        $mid = (int) $m['id'];
        $m['attachments'] = \App\Support\Chat\SupportAttachments::forClient($m['attachments'] ?? null, fn (int $i) => $__base . '/admin/support/fichier/' . $mid . '/' . $i);
    }
    unset($m);

    // Marquer les messages utilisateur comme lus par l'admin
    $pdo->prepare("UPDATE support_messages SET is_read = 1 WHERE user_id = ? AND sender = 'user' AND is_read = 0")->execute([$user_id]);

    echo json_encode(['success' => true, 'maintenant' => round(microtime(true), 3), 'discussions' => $liste, 'messages' => $msgs]);

} catch(Exception $e) {
    echo json_encode(['success'=>false,'messages'=>[],'error'=>phErreur($e)]);
}

// ─────────────────────────────────────────────────────────────
// Envoie un email aux admins support si un message utilisateur
// n'a pas été lu depuis >= 22 secondes (strictement)
// ─────────────────────────────────────────────────────────────
function checkAndNotifyAdmin(PDO $pdo, int $userId): void {
    try {
        // Dernier message admin pour cet utilisateur
        $lastAdminTime = $pdo->prepare(
            "SELECT MAX(created_at) FROM support_messages WHERE user_id=? AND sender='admin'"
        );
        $lastAdminTime->execute([$userId]);
        $lastAdminAt = $lastAdminTime->fetchColumn();

        // Messages utilisateur : non lus (is_read=0), sans email envoyé,
        // âgés de >= 30 secondes EXACTEMENT, postérieurs à la dernière réponse admin
        $sql = "SELECT sm.id, sm.message, " . (admin_hasAttachmentsColumn($pdo) ? "sm.attachments, " : "") . "sm.created_at, u.email AS user_email, u.fullname AS user_name
                FROM support_messages sm
                JOIN users u ON u.id = sm.user_id
                WHERE sm.user_id = ?
                  AND sm.sender = 'user'
                  AND sm.is_read = 0
                  AND sm.email_sent = 0
                  AND TIMESTAMPDIFF(SECOND, sm.created_at, UTC_TIMESTAMP()) >= 22";

        if ($lastAdminAt) {
            $stmt = $pdo->prepare($sql . " AND sm.created_at > ? ORDER BY sm.created_at ASC LIMIT 5");
            $stmt->execute([$userId, $lastAdminAt]);
        } else {
            $stmt = $pdo->prepare($sql . " ORDER BY sm.created_at ASC LIMIT 5");
            $stmt->execute([$userId]);
        }
        $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($pending)) return;

        // Récupérer tous les admins ayant la permission 'support'
        $adminEmails = getAdminSupportEmails($pdo);
        if (empty($adminEmails)) return;

        $userName  = $pending[0]['user_name']  ?? 'Utilisateur';
        $userEmail = $pending[0]['user_email'] ?? '';
        $ids = [];
        $cites = [];
        foreach ($pending as $msg) {
            $ids[] = (int)$msg['id'];
            $cites[] = [\App\Support\Heure::date('d/m/Y à H:i', strtotime($msg['created_at'])), \App\Support\Chat\SupportAttachments::emailText($msg['message'], $msg['attachments'] ?? null)];
        }
        foreach ($adminEmails as $admin) {
            rescue(fn () => \App\Services\Courriel::envoyer((string) $admin['email'], (string) ($admin['name'] ?? ''), 'Message au support : ' . $userName, [
                'titre' => 'Un message attend une réponse', 'intro' => $userName . ' (' . $userEmail . ') attend une réponse.', 'cites' => $cites,
                'bouton' => ['Répondre', \App\Services\Courriel::site('admin/support?user_id=' . $userId)], 'pourquoi' => 'Vous recevez cet e-mail parce que vous répondez au support.',
            ]), null, true);
        }

        // Marquer comme email envoyé
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("UPDATE support_messages SET email_sent=1 WHERE id IN ({$placeholders})")->execute($ids);

    } catch(Exception $e) { /* Silencieux */ }
}

// ─────────────────────────────────────────────────────────────
// Récupère tous les admins ayant la permission 'support'
// Fallback 1 : super-admins sans restriction de permission
// Fallback 2 : tous les admins (role=0)
// N'utilise JAMAIS MAIL_FROM comme destinataire
// ─────────────────────────────────────────────────────────────
function getAdminSupportEmails(PDO $pdo): array {
    // 1. Admins avec permission 'support' explicite
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT u.email, u.fullname AS name
            FROM users u
            INNER JOIN admin_permissions ap ON ap.admin_id = u.id
            WHERE u.role = 0
              AND ap.permission = 'support'
              AND u.email IS NOT NULL
              AND u.email != ''
        ");
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($admins)) return $admins;
    } catch(Exception $e) {}

    // 2. Super-admins sans aucune restriction (accès total implicite)
    try {
        $stmt = $pdo->prepare("
            SELECT u.email, u.fullname AS name
            FROM users u
            WHERE u.role = 0
              AND u.email IS NOT NULL
              AND u.email != ''
              AND u.id IN (" . (implode(',', \App\Support\Admin\Droits::supers()) ?: '0') . ")
        ");
        $stmt->execute();
        $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($admins)) return $admins;
    } catch(Exception $e) {}

    // 3. Fallback ultime : tous les admins role=0
    try {
        $stmt = $pdo->prepare("
            SELECT email, fullname AS name
            FROM users
            WHERE role = 0
              AND email IS NOT NULL
              AND email != ''
            ORDER BY id ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e) {}

    return [];
}
