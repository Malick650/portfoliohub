<?php
/**
 * GET /api/live/version?k=portfolio|cv&s=<slug>      (lien public — visiteurs compris)
 *     /api/live/version?k=cv&i=<id>                  (aperçu du propriétaire / administrateur)
 *     /api/live/version?k=lettre&i=<id>              (aperçu d'une lettre : propriétaire et personnes avec qui elle est partagée)
 *
 * Renvoie une empreinte du contenu : elle change dès que le portfolio / CV, son modèle, son propriétaire
 * (nom, e-mail, photo, abonnement) ou sa visibilité (publié, désactivé par l'administration) change.
 * La page publique ouverte chez un visiteur se met alors à jour toute seule, sans rechargement.
 *
 * Aucune donnée du contenu n'est renvoyée : seulement une empreinte (md5) et l'indicateur « blocked »,
 * que la page elle-même révèle déjà (page « indisponible »). Une page non visible pour le demandeur
 * ne donne qu'une empreinte fixe, pour ne rien laisser deviner de son contenu.
 */

ph_header('Content-Type: application/json; charset=utf-8');
ph_header('Cache-Control: no-store');

$uid = (int)($_SESSION['user_id'] ?? 0);
$isAdm = $uid > 0 && \App\Support\Admin\Droits::peut('portfolios');
session_write_close();

$k    = (string)($_GET['k'] ?? '');
$slug = substr((string)($_GET['s'] ?? ''), 0, 190);
$id   = (int)($_GET['i'] ?? 0);

// L'aperçu par identifiant reste réservé aux utilisateurs connectés.
if ($slug === '' && !$uid) { ph_status(401); echo json_encode(['success' => false]); ph_exit(); }

try {
    $pdo = getDB();
    $row = null;
    $blocked = false;

    if ($k === 'portfolio' && $slug !== '') {
        $st = $pdo->prepare("SELECT p.*, t.nom AS _tnom, t.file_path AS _tpl, u.fullname AS _un, u.email AS _ue, u.avatar_url AS _av,
                                    u.plan AS _plan, u.plan_end_date AS _pe
                             FROM portfolios p JOIN templates t ON t.id = p.template_id JOIN users u ON u.id = p.user_id
                             WHERE p.slug = ? LIMIT 1");
        $st->execute([$slug]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $full = $isAdm || ($uid && (int)$row['user_id'] === $uid);
            if ($uid && !$full) {
                $cs = $pdo->prepare("SELECT 1 FROM collaborateurs WHERE item_type = 'portfolio' AND item_id = ? AND user_id = ? LIMIT 1");
                $cs->execute([(int)$row['id'], $uid]);
                $full = (bool)$cs->fetchColumn();
            }
            // Mêmes règles que PublicPortfolioController.
            $blocked = ((int)$row['desactive_admin'] === 1 && !$isAdm) || ((int)$row['est_publie'] !== 1 && !$full);
        }
    } elseif ($k === 'cv' && ($slug !== '' || $id > 0)) {
        $sql = "SELECT c.*, t.nom AS _tnom, t.file_path AS _tpl, t.slug AS _tslug, u.fullname AS _un, u.avatar_url AS _av
                FROM cv c JOIN cv_templates t ON t.id = c.template_id JOIN users u ON u.id = c.user_id WHERE ";
        if ($slug !== '') { $st = $pdo->prepare($sql . "c.slug = ? LIMIT 1"); $st->execute([$slug]); }
        else              { $st = $pdo->prepare($sql . "c.id = ? LIMIT 1");   $st->execute([$id]); }
        $row = $st->fetch(PDO::FETCH_ASSOC);
        // aperçu par identifiant : propriétaire ou administrateur uniquement
        if ($row && $slug === '' && (int)$row['user_id'] !== $uid && !$isAdm) $row = null;
        // Mêmes règles que PublicCvController (le CV non payé reste visible, filigrané).
        if ($row) $blocked = ((int)$row['desactive_admin'] === 1 && !$isAdm);
    }

    if ($k === 'lettre' && $id > 0) {
        $st = $pdo->prepare("SELECT l.*, u.fullname AS _un, u.avatar_url AS _av FROM lettres l JOIN users u ON u.id = l.user_id WHERE l.id = ?
                             AND (l.user_id = ? OR EXISTS (SELECT 1 FROM collaborateurs c WHERE c.item_type = 'lettre' AND c.item_id = l.id AND c.user_id = ?)) LIMIT 1");
        $st->execute([$id, $uid, $uid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
    }

    if (!$row) {
        $out = ['success' => true, 'v' => md5('gone'), 'blocked' => true, 'gone' => true];
    } elseif ($blocked) {
        $out = ['success' => true, 'v' => md5('blocked:' . $k), 'blocked' => true];
    } else {
        // Le plan du propriétaire (fonctions « premium » des modèles) fait partie de l'empreinte.
        $extra = '';
        if (isset($row['_plan'])) {
            $ps = $pdo->prepare("SELECT * FROM abonnements WHERE id = ? LIMIT 1");
            $ps->execute([(int)$row['_plan']]);
            $extra = serialize($ps->fetch(PDO::FETCH_ASSOC));
        }
        $an = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'app_name' LIMIT 1");
        $out = ['success' => true, 'v' => md5(serialize($row) . $extra . ($an ? (string)$an->fetchColumn() : '')), 'blocked' => false,
            'm' => substr(md5($k . ':' . ($row['template_id'] ?? $row['template'] ?? '')), 0, 8)];   // modèle affiché : s'il change, la page entière est remplacée (D-120)
    }
} catch (Throwable $e) {
    $out = ['success' => false];
}
// Une seule réponse JSON, émise hors du try (ph_exit() lève une exception interne qu'un catch ne doit pas intercepter).
echo json_encode($out);
