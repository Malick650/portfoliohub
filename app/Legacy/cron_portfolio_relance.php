<?php
// ============================================================
// cron_portfolio_relance.php
// Script CRON — Relance email toutes les heures
// pour les utilisateurs ayant sauvegardé un Portfolio sans payer
//
// CONFIGURATION CRON (AlwaysData ou autre hébergeur) :
//   0 * * * *  php /chemin/vers/cron_portfolio_relance.php >> /dev/null 2>&1
//
// Ce script envoie un email de rappel aux utilisateurs :
//   - Qui ont un Portfolio sauvegardé (enregistré dans la BDD)
//   - Sur un plan gratuit (prix = 0)
//   - Dont le Portfolio n'est pas encore publié (est_publie = 0)
//   - Et qui n'ont pas encore reçu de relance dans la dernière heure
// ============================================================

// Sécurité : n'autoriser que l'exécution en CLI ou depuis localhost
if (php_sapi_name() !== 'cli' && ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1') {
    ph_status(403);
    ph_exit();
}

define('CRON_START', microtime(true));


require_once base_path('vendor/autoload.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

// ── Récupérer le nom de l'application depuis les settings ──────────────────
function cron_getAppName(PDO $pdo): string {
    try {
        $r = $pdo->query("SELECT setting_value FROM settings WHERE setting_key='app_name' LIMIT 1")->fetch();
        return $r ? $r['setting_value'] : APP_NAME;
    } catch (Exception $e) {
        return APP_NAME;
    }
}

// ── Créer / vérifier la table de suivi des relances Portfolio ─────────────
function pf_ensureRelanceTable(PDO $pdo): void {
    // Table créée par les migrations Laravel.
}

// ── Construire et envoyer l'email de relance Portfolio ─────────────────────
function pf_sendRelanceEmail(PDO $pdo, string $appName, array $user, array $portfolio): bool {
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($user['email'], $user['fullname']);
        $mail->isHTML(true);
        $mail->Subject = '🌐 Votre Portfolio est prêt — Publiez-le maintenant ! – ' . $appName;

        $payUrl    = APP_URL . '/utilisateur/payer/' . urlencode($portfolio['slug'] ?? '');
        $firstname = explode(' ', trim($user['fullname']))[0] ?: $user['fullname'];
        $pfName    = trim(($portfolio['prenom'] ?? '') . ' ' . ($portfolio['nom'] ?? '')) ?: 'votre Portfolio';

        $mail->Body = '
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#F2F1EF;font-family:\'DM Sans\',Arial,sans-serif">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#F2F1EF;padding:40px 16px">
    <tr><td align="center">
      <table width="580" cellpadding="0" cellspacing="0" style="max-width:580px;width:100%;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,.09)">

        <!-- Header dégradé violet -->
        <tr>
          <td style="background:linear-gradient(135deg,#0ea5e9 0%,#173dff 60%,#3a5bff 100%);padding:36px 40px;text-align:center">
            <div>
              <span style="color:#fff;font-size:22px;font-weight:700;letter-spacing:-.3px">🌐 ' . htmlspecialchars($appName) . '</span>
            </div>
            <p style="color:rgba(255,255,255,.85);margin:10px 0 0;font-size:14px">Votre Portfolio professionnel est prêt à être publié</p>
          </td>
        </tr>

        <!-- Corps -->
        <tr>
          <td style="padding:36px 40px">
            <p style="font-size:16px;color:#1a1a2c;margin:0 0 16px">Bonjour <strong>' . htmlspecialchars($firstname) . '</strong> 👋</p>

            <p style="font-size:15px;color:#374151;margin:0 0 20px;line-height:1.6">
              Vous avez créé et sauvegardé <strong>' . htmlspecialchars($pfName) . '</strong> sur <strong>' . htmlspecialchars($appName) . '</strong>,
              mais il n\'est pas encore visible en ligne. Il ne vous reste qu\'une seule étape !
            </p>

            <!-- Bloc avantages -->
            <table width="100%" cellpadding="0" cellspacing="0" style="background:#eff6ff;border-radius:14px;padding:20px 24px;margin-bottom:24px">
              <tr><td>
                <p style="font-size:14px;font-weight:700;color:#0ea5e9;margin:0 0 12px">✨ Ce que vous obtenez en publiant :</p>
                <p style="font-size:14px;color:#374151;margin:0 0 8px">✅ &nbsp;Un portfolio en ligne avec votre propre lien unique</p>
                <p style="font-size:14px;color:#374151;margin:0 0 8px">✅ &nbsp;Visible par les recruteurs et clients du monde entier</p>
                <p style="font-size:14px;color:#374151;margin:0 0 8px">✅ &nbsp;Statistiques de visites et de clics en temps réel</p>
                <p style="font-size:14px;color:#374151;margin:0">✅ &nbsp;Prix unique et abordable — l\'offre ne durera pas longtemps !</p>
              </td></tr>
            </table>

            <!-- CTA principal -->
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px">
              <tr><td align="center">
                <a href="' . htmlspecialchars($payUrl) . '"
                   style="display:inline-block;background:linear-gradient(135deg,#0ea5e9,#173dff);color:#fff;font-size:16px;font-weight:700;padding:16px 40px;border-radius:12px;text-decoration:none;letter-spacing:-.2px">
                  🚀 Publier mon Portfolio maintenant
                </a>
              </td></tr>
            </table>

            <!-- Urgence -->
            <table width="100%" cellpadding="0" cellspacing="0" style="background:#fff7ed;border:1.5px solid #fed7aa;border-radius:12px;padding:16px 20px;margin-bottom:24px">
              <tr><td>
                <p style="font-size:13px;color:#92400e;margin:0;line-height:1.6">
                  ⏰ <strong>Ne laissez pas votre Portfolio en attente !</strong> Des recruteurs et clients cherchent activement des profils comme le vôtre.
                  Chaque heure compte. Le prix actuel est très abordable — agissez maintenant.
                </p>
              </td></tr>
            </table>

            <p style="font-size:13px;color:#9ca3af;margin:0">
              Si vous avez déjà effectué le paiement, ignorez cet email. Des questions ? Contactez notre
              <a href="' . APP_URL . '/utilisateur/support" style="color:#173dff">support</a>.
            </p>
          </td>
        </tr>

        <!-- Footer -->
        <tr>
          <td style="background:#f9fafb;padding:20px 40px;text-align:center;border-top:1px solid #e5e7eb">
            <p style="font-size:12px;color:#9ca3af;margin:0">
              © ' . date('Y') . ' ' . htmlspecialchars($appName) . ' · Vous recevez cet email car vous avez créé un Portfolio sur notre plateforme.
            </p>
          </td>
        </tr>

      </table>
    </td></tr>
  </table>
</body>
</html>';

        $mail->AltBody = 'Bonjour ' . $firstname . ', votre Portfolio est sauvegardé mais pas encore publié. '
            . 'Publiez-le maintenant : ' . $payUrl;

        $mail->send();
        return true;
    } catch (MailException $e) {
        error_log('[CRON PORTFOLIO RELANCE] Erreur email pour ' . $user['email'] . ' : ' . $e->getMessage());
        return false;
    }
}

// ── MAIN ───────────────────────────────────────────────────────────────────
try {
    $pdo = getDB();
    pf_ensureRelanceTable($pdo);
    $appName = cron_getAppName($pdo);

    // Récupérer tous les Portfolios non publiés d'utilisateurs sur plan gratuit
    // qui n'ont pas reçu de relance dans la dernière heure
    $stmt = $pdo->query("
        SELECT
            u.id          AS user_id,
            u.fullname,
            u.email,
            p.id          AS portfolio_id,
            p.slug,
            p.nom,
            p.prenom,
            p.updated_at
        FROM portfolios p
        JOIN users u ON u.id = p.user_id
        LEFT JOIN abonnements a ON a.id = u.plan
        WHERE p.est_publie = 0
          AND (a.prix IS NULL OR a.prix = 0)
          AND u.email IS NOT NULL
          AND u.email != ''
          AND COALESCE(u.is_guest, 0) = 0   -- comptes visiteurs (D-040) : adresse fictive, pas de relance
          AND p.updated_at IS NOT NULL
          AND p.updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
          AND p.updated_at <= DATE_SUB(NOW(), INTERVAL 1 HOUR)
          AND NOT EXISTS (
              SELECT 1 FROM portfolio_relance_log rl
              WHERE rl.user_id      = u.id
                AND rl.portfolio_id = p.id
                AND rl.sent_at      >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
          )
        ORDER BY p.updated_at DESC
        LIMIT 100
    ");

    $rows   = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $sent   = 0;
    $errors = 0;

    foreach ($rows as $row) {
        $user      = ['email' => $row['email'], 'fullname' => $row['fullname']];
        $portfolio = ['slug' => $row['slug'], 'nom' => $row['nom'], 'prenom' => $row['prenom']];

        $ok = pf_sendRelanceEmail($pdo, $appName, $user, $portfolio);

        if ($ok) {
            $pdo->prepare("INSERT INTO portfolio_relance_log (user_id, portfolio_id, sent_at) VALUES (?, ?, NOW())")
                ->execute([$row['user_id'], $row['portfolio_id']]);
            $sent++;
            echo '[' . date('Y-m-d H:i:s') . '] Email envoyé à ' . $row['email']
                . ' (Portfolio #' . $row['portfolio_id'] . ')' . PHP_EOL;
        } else {
            $errors++;
        }
    }

    $elapsed = round(microtime(true) - CRON_START, 2);
    echo '[' . date('Y-m-d H:i:s') . '] DONE — ' . $sent . ' email(s) envoyé(s), '
        . $errors . ' erreur(s), ' . $elapsed . 's' . PHP_EOL;

} catch (Exception $e) {
    error_log('[CRON PORTFOLIO RELANCE] Exception : ' . $e->getMessage());
    echo 'ERREUR : ' . $e->getMessage() . PHP_EOL;
    ph_exit();
}
