<?php
/**
 * API utilisateur — Offres d'emploi
 * POST /api/utilisateur/offres-emploi/{action}
 *   save     : enregistre / retire des favoris (toggle)
 *   ignore   : masque l'offre pour cet utilisateur (toggle)
 *   click    : compte un clic sur « Postuler » (retourne le lien d'origine)
 */

ph_header('Content-Type: application/json; charset=utf-8');

function uOut(bool $ok, string $msg, array $extra = []): void {
    echo json_encode(array_merge(['success' => $ok, 'message' => $msg], $extra), JSON_UNESCAPED_UNICODE);
    ph_exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') uOut(false, 'Méthode non autorisée.');
$userId = (int)($_SESSION['user_id'] ?? 0);
if (!$userId) uOut(false, 'Connexion requise.');

$action  = (string)($_GET['action'] ?? '');
$offerId = (int)($_POST['offer_id'] ?? 0);
if (!$offerId) uOut(false, 'Offre invalide.');

try {
    $pdo = getDB();
    jobsEnsureTables($pdo);

    $st = $pdo->prepare("SELECT id, lien_source FROM job_offers WHERE id = ? AND statut = 'actif' LIMIT 1");
    $st->execute([$offerId]);
    $offer = $st->fetch(PDO::FETCH_ASSOC);
    if (!$offer) uOut(false, 'Cette offre n\'est plus disponible.');

    $cur = $pdo->prepare("SELECT statut FROM job_user_actions WHERE user_id = ? AND offer_id = ? LIMIT 1");
    $cur->execute([$userId, $offerId]);
    $row = $cur->fetch(PDO::FETCH_ASSOC);
    $current = $row ? $row['statut'] : null;

    switch ($action) {
        case 'save':
        case 'ignore': {
            $target = $action === 'save' ? 'enregistre' : 'ignore';
            $new = ($current === $target) ? null : $target;
            $pdo->prepare("INSERT INTO job_user_actions (user_id, offer_id, statut, derniere_action) VALUES (?,?,?,NOW())
                           ON DUPLICATE KEY UPDATE statut = VALUES(statut), derniere_action = NOW()")
                ->execute([$userId, $offerId, $new]);
            try {   // profil de recherche et rendement de la source (§ 11)
                if ($new !== null) { \App\Services\Opportunites\Apprentissage\ProfilRecherche::action((int) $userId, (int) $offerId, $new === 'enregistre' ? 'sauvegarde' : 'masque'); }
            } catch (\Throwable $e) {}
            $msg = $new === 'enregistre' ? 'Offre enregistrée.' : ($new === 'ignore' ? 'Offre masquée de ta liste.' : 'Offre remise dans ta liste.');
            uOut(true, $msg, ['statut' => $new]);
        }
        case 'click': {
            $pdo->prepare("INSERT INTO job_user_actions (user_id, offer_id, statut, nb_clics, derniere_action) VALUES (?,?,NULL,1,NOW())
                           ON DUPLICATE KEY UPDATE nb_clics = nb_clics + 1, derniere_action = NOW()")
                ->execute([$userId, $offerId]);
            try { \App\Services\Opportunites\Apprentissage\ProfilRecherche::action((int) $userId, (int) $offerId, 'clic'); } catch (\Throwable $e) {}
            uOut(true, 'OK', ['lien' => $offer['lien_source']]);
        }
        default:
            uOut(false, 'Action inconnue.');
    }
} catch (Exception $e) {
    uOut(false, 'Une erreur est survenue. Réessaie dans un instant.');
}
