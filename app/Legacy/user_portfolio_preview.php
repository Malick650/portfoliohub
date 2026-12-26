<?php

// pages/utilisateur/portfolio_preview.php
// Accessible à l'utilisateur connecté via /portfolio-preview/{slug}
// → Affiche le portfolio avec le template correspondant
// → Enregistre la visite si l'accès public est autorisé (paiement success)

if (isset($_SESSION['user_id'])) checkUserStillExists();

$slug    = rawurldecode($_GET['slug'] ?? '');
$userId  = (int)$_SESSION['user_id'];

if (empty($slug)) {
    ph_status(400);
    ph_exit();
}

try {
    $pdo = getDB();

    // Charger le portfolio
    $stmt = $pdo->prepare("
        SELECT p.*, t.nom AS template_nom, t.file_path AS template_file
        FROM portfolios p
        JOIN templates t ON t.id = p.template_id
        WHERE p.slug = ?
    ");
    $stmt->execute([$slug]);
    $portfolio = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$portfolio) {
        ph_status(404);
        abort(404);
        ph_exit();
    }

    // L'utilisateur est-il propriétaire ?
    $isOwner = ((int)$portfolio['user_id'] === $userId);

    // Vérifier le statut du paiement
    $stmtPay = $pdo->prepare("
        SELECT statut FROM paiement
        WHERE portfolio_slug = ? AND statut = 'success'
        LIMIT 1
    ");
    $stmtPay->execute([$slug]);
    $paidRow   = $stmtPay->fetch(PDO::FETCH_ASSOC);
    $isPaid    = (bool)$paidRow;

    // Accès : propriétaire OU paiement validé
    if (!$isOwner && !$isPaid) {
        // Rediriger vers la page de paiement
        ph_header('Location: ' . BASE_PATH . '/utilisateur/payer/' . urlencode($slug));
        ph_exit();
    }

    // ── Décoder les champs JSON ────────────────────────────
    foreach (['competences','langues','pourquoi_moi','formations','experiences','projets','services','formations_proposees'] as $field) {
        if (isset($portfolio[$field]) && is_string($portfolio[$field])) {
            $portfolio[$field] = json_decode($portfolio[$field], true) ?: [];
        }
    }

    // ── Enregistrer la visite (si paiement success, donc public) ──
    if ($isPaid && empty($_SERVER['HTTP_X_PH_LIVE'])) {
        $ip  = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ip  = trim(explode(',', $ip)[0]);
        $ua  = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $ref = $_SERVER['HTTP_REFERER'] ?? null;
        $today = date('Y-m-d');

        // Détection device basique
        $device = 'desktop';
        $uaLower = strtolower($ua);
        if (str_contains($uaLower, 'bot') || str_contains($uaLower, 'crawler') || str_contains($uaLower, 'spider')) {
            $device = 'bot';
        } elseif (str_contains($uaLower, 'mobile') || str_contains($uaLower, 'android') || str_contains($uaLower, 'iphone')) {
            $device = 'mobile';
        } elseif (str_contains($uaLower, 'tablet') || str_contains($uaLower, 'ipad')) {
            $device = 'tablet';
        }

        // Détection navigateur basique
        $browser = 'Autre';
        if (str_contains($uaLower, 'chrome'))       $browser = 'Chrome';
        elseif (str_contains($uaLower, 'firefox'))  $browser = 'Firefox';
        elseif (str_contains($uaLower, 'safari'))   $browser = 'Safari';
        elseif (str_contains($uaLower, 'edge'))     $browser = 'Edge';
        elseif (str_contains($uaLower, 'opera'))    $browser = 'Opera';

        // Détection OS basique
        $os = 'Autre';
        if (str_contains($uaLower, 'windows'))    $os = 'Windows';
        elseif (str_contains($uaLower, 'mac'))    $os = 'macOS';
        elseif (str_contains($uaLower, 'linux'))  $os = 'Linux';
        elseif (str_contains($uaLower, 'android'))$os = 'Android';
        elseif (str_contains($uaLower, 'ios') || str_contains($uaLower, 'iphone') || str_contains($uaLower, 'ipad')) $os = 'iOS';

        // Géolocalisation légère via ip-api.com (gratuit, sans clé)
        $paysCode = null; $paysNom = null; $ville = null;
        try {
            $geoUrl  = "http://ip-api.com/json/{$ip}?fields=status,country,countryCode,city&lang=fr";
            $ctx     = stream_context_create(['http' => ['timeout' => 2]]);
            $geoRaw  = @file_get_contents($geoUrl, false, $ctx);
            if ($geoRaw) {
                $geo = json_decode($geoRaw, true);
                if (!empty($geo['status']) && $geo['status'] === 'success') {
                    $paysCode = $geo['countryCode'] ?? null;
                    $paysNom  = $geo['country']     ?? null;
                    $ville    = $geo['city']         ?? null;
                }
            }
        } catch (Exception $e) { /* geo silencieuse */ }

        // Insérer la visite (ignorer les doublons IP+portfolio+date)
        try {
            $stmtV = $pdo->prepare("
                INSERT IGNORE INTO portfolio_visites
                    (portfolio_id, portfolio_slug, ip_address, pays_code, pays_nom, ville,
                     user_agent, referer, device_type, navigateur, os, visite_date)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmtV->execute([
                (int)$portfolio['id'], $slug, $ip, $paysCode, $paysNom, $ville,
                $ua, $ref, $device, $browser, $os, $today
            ]);
        } catch (Exception $e) { /* silencieux */ }

        // ── Notification de visite au propriétaire ─────────────────────
        if ($device !== 'bot') {
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS portfolio_notifications (
                    id           INT AUTO_INCREMENT PRIMARY KEY,
                    user_id      INT NOT NULL,
                    type         VARCHAR(50) NOT NULL DEFAULT 'visit',
                    portfolio_id INT DEFAULT NULL,
                    from_user_id INT DEFAULT NULL,
                    is_read      TINYINT(1) NOT NULL DEFAULT 0,
                    meta         TEXT DEFAULT NULL,
                    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_pn_uid (user_id),
                    INDEX idx_pn_read (is_read)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

                $metaNotif = json_encode([
                    'ip'     => $ip,
                    'device' => $device,
                    'ref'    => $ref,
                    'slug'   => $slug,
                    'pays'   => $paysNom,
                    'ville'  => $ville,
                ], JSON_UNESCAPED_UNICODE);

                $pdo->prepare("
                    INSERT INTO portfolio_notifications (user_id, type, portfolio_id, from_user_id, is_read, meta, created_at)
                    VALUES (?, 'visit', ?, NULL, 0, ?, NOW())
                ")->execute([(int)$portfolio['user_id'], (int)$portfolio['id'], $metaNotif]);
            } catch (Exception $eNotif) { /* silencieux */ }
        }
    }

    // ── Afficher le template ───────────────────────────────
    $templatePath = view()->getFinder()->find(\App\Services\Portfolio\TemplateResolver::portfolioView($portfolio['template_file'] ?? null, null));

    // Variables disponibles dans le template
    $mode       = $isOwner ? 'preview' : 'public';
    $isPaidBanner = $isOwner && !$isPaid; // Afficher la bannière "Paiement requis" si propriétaire non payé

    // ── Statut de la limite de modification (propriétaire) ─────────────
    $viewerModifLimitReachedPv = false;
    $viewerResetPrixPv   = 0;
    $viewerResetDevisePv = 'XOF';
    if ($isOwner) {
        try {
            $stmtOwnerPlanPfPv = $pdo->prepare("SELECT COALESCE(a.prix,0) AS prix, COALESCE(a.nb_tentatives_modification,0) AS nb_tent, COALESCE(a.prix_creation_portfolio,0) AS prix_reset, COALESCE(a.devise,'XOF') AS devise FROM users u LEFT JOIN abonnements a ON a.id=u.plan WHERE u.id=? LIMIT 1");
            $stmtOwnerPlanPfPv->execute([$userId]);
            $ownerPlanRowPfPv = $stmtOwnerPlanPfPv->fetch(PDO::FETCH_ASSOC);
            if ($ownerPlanRowPfPv) {
                $viewerModifLimitReachedPv = ((int)$ownerPlanRowPfPv['nb_tent'] > 0 && (int)($portfolio['nb_modifications'] ?? 0) >= (int)$ownerPlanRowPfPv['nb_tent']);
                $viewerResetPrixPv   = (float)$ownerPlanRowPfPv['prix_reset'];
                $viewerResetDevisePv = $ownerPlanRowPfPv['devise'];
            }
        } catch (Exception $ePlanPfPv) {}
    }

    // ── Capturer le rendu du template pour y injecter la bannière de paiement ──
    // (les templates génèrent chacun un document HTML complet ; on injecte donc
    // la bannière juste après <body> plutôt que de modifier chaque template)
    $pfDataPv = [];
    $pfCustom = pfPrepareCustom($portfolio, $pfDataPv);
    $pfCustom['modele'] = basename($templatePath, '.php');
    ob_start();
    require $templatePath;
    $templateHtml = pfApplyCustomization(ob_get_clean(), $pfCustom);

    if (!$isPaid) {
        $payUrl     = htmlspecialchars(BASE_PATH . '/utilisateur/payer/' . rawurlencode($slug));
        $upgradeUrl = htmlspecialchars(BASE_PATH . '/utilisateur/abonnement');
        $gateBar = '<div id="ph-gate-bar" style="width:100%;box-sizing:border-box;background:linear-gradient(135deg,#1a1a2c,#2d2b52);color:#fff;padding:12px 16px;display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;font-family:Nunito,Arial,sans-serif;font-size:13px;position:relative;z-index:999999">'
            . '<span style="opacity:.85">&#128065; Aperçu privé — ce portfolio n\'est pas encore publié.</span>'
            . '<a href="' . $payUrl . '" style="background:linear-gradient(135deg,#f59e0b,#dc2626);color:#fff;padding:7px 16px;border-radius:50px;font-weight:700;text-decoration:none;white-space:nowrap">Payer pour publier</a>'
            . '<a href="' . $upgradeUrl . '" style="background:linear-gradient(135deg,#7c3aed,#4338ca);color:#fff;padding:7px 16px;border-radius:50px;font-weight:700;text-decoration:none;white-space:nowrap">Plan supérieur</a>'
            . '</div>';
        $templateHtml = preg_replace('/(<body[^>]*>)/i', '$1' . $gateBar, $templateHtml, 1);
    }

    if ($isOwner && $viewerModifLimitReachedPv) {
        $payResetUrlPv = htmlspecialchars(BASE_PATH . '/utilisateur/payer/' . rawurlencode($slug));
        $upgradeUrlPv  = htmlspecialchars(BASE_PATH . '/utilisateur/abonnement');
        $prixLabelPv   = number_format($viewerResetPrixPv, 0, ',', ' ') . ' ' . htmlspecialchars($viewerResetDevisePv);
        $modifGateBarPv = '<style>'
            . '#ph-modiflimit-bar{width:100%;box-sizing:border-box;background:linear-gradient(135deg,#7f1d1d,#450a0a);color:#fff;padding:12px 16px;display:flex;align-items:center;justify-content:center;gap:14px;flex-wrap:wrap;font-family:Nunito,Arial,sans-serif;font-size:13px;position:relative;z-index:999999}'
            . '#ph-modiflimit-bar .ph-mlb-text{display:flex;align-items:center;gap:8px;flex:1 1 260px;min-width:0}'
            . '#ph-modiflimit-bar .ph-mlb-actions{display:flex;gap:10px;flex-wrap:wrap;flex:0 0 auto}'
            . '#ph-modiflimit-bar a{padding:7px 16px;border-radius:50px;font-weight:700;text-decoration:none;white-space:nowrap;color:#fff}'
            . '#ph-modiflimit-bar a.pay{background:linear-gradient(135deg,#f59e0b,#dc2626)}'
            . '#ph-modiflimit-bar a.upgrade{background:linear-gradient(135deg,#7c3aed,#4338ca)}'
            . '@media(max-width:640px){#ph-modiflimit-bar{padding:10px 14px}#ph-modiflimit-bar .ph-mlb-text{flex-basis:100%;justify-content:center;text-align:center;font-size:12px}#ph-modiflimit-bar .ph-mlb-actions{flex-basis:100%;justify-content:center}#ph-modiflimit-bar a{flex:1 1 auto;text-align:center}}'
            . '@media(max-width:380px){#ph-modiflimit-bar .ph-mlb-actions{flex-direction:column;width:100%}#ph-modiflimit-bar a{width:100%;box-sizing:border-box}}'
            . '@media print{#ph-modiflimit-bar{display:none!important}}'
            . '</style>'
            . '<div id="ph-modiflimit-bar">'
            . '<span class="ph-mlb-text">&#9888; Limite de modifications atteinte — payez pour continuer à modifier ce portfolio, ou passez à un plan supérieur.</span>'
            . '<span class="ph-mlb-actions">'
            . '<a href="' . $payResetUrlPv . '" class="pay">Payer ' . $prixLabelPv . ' pour continuer à modifier</a>'
            . '<a href="' . $upgradeUrlPv . '" class="upgrade">Passer à un plan supérieur</a>'
            . '</span>'
            . '</div>';
        $templateHtml = preg_replace('/(<body[^>]*>)/i', '$1' . $modifGateBarPv, $templateHtml, 1);
    }

    echo $templateHtml;

} catch (Exception $e) {
    // abort(404) lance une exception HTTP : on la laisse passer pour garder le vrai code (404), pas une erreur 500.
    if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
        throw $e;
    }
    // Jamais de détail technique au visiteur ; jamais d'exit() natif (il court-circuiterait Laravel) : voir docs/ETAT_ACTUEL.md, P-13.
    \Illuminate\Support\Facades\Log::error('[user_portfolio_preview] ' . $e->getMessage(), ['exception' => $e]);
    ph_status(500);
    echo 'Erreur : impossible d\'afficher l\'aperçu de ce portfolio pour le moment. Veuillez réessayer.';
    ph_exit();
}