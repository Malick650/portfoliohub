<?php
// ============================================================
// pages/bloque.php — Page affichée si l'utilisateur est bloqué
// ============================================================

// Si l'utilisateur n'est pas connecté, on le renvoie à l'accueil
if (!isset($_SESSION['user_id'])) {
    ph_header('Location: ' . BASE_PATH . '/');
    ph_exit();
}

// Si l'utilisateur est admin, il ne peut pas être bloqué → dashboard
if (isset($_SESSION['user_role']) && (int)$_SESSION['user_role'] === 0) {
    ph_header('Location: ' . BASE_PATH . '/admin/dashboard');
    ph_exit();
}

// Vérification DB : est-il vraiment bloqué ?

try {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT is_blocked, fullname FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // S'il n'est pas bloqué, on le renvoie à son dashboard
    if (!$user || (int)$user['is_blocked'] !== 1) {
        ph_header('Location: ' . BASE_PATH . '/utilisateur/dashboard');
        ph_exit();
    }
    $userName = htmlspecialchars($user['fullname'] ?? $_SESSION['user_name'] ?? 'Utilisateur');
} catch (Exception $e) {
    $userName = htmlspecialchars($_SESSION['user_name'] ?? 'Utilisateur');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compte suspendu — <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= rtrim((string) (defined('BASE_PATH') ? BASE_PATH : ''), '/') ?>/css/ph-typography.css?v=<?= (int) @filemtime(public_path('css/ph-typography.css')) ?>">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --bg: #F2F1EF;
            --dark: #0D0C0A;
            --accent: #6D28D9;
            --danger: #DC2626;
            --danger-soft: rgba(220, 38, 38, .08);
            --text: #1A1916;
            --text-muted: #6B6860;
            --border: rgba(0,0,0,.08);
            --font-display: 'Instrument Serif', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
        }

        body {
            font-family: var(--font-body);
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        /* ── Logo ── */
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 1.05rem;
            margin-bottom: 48px;
            text-decoration: none;
            color: var(--text);
        }
        .logo-icon {
            width: 36px; height: 36px;
            background: var(--accent);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
        }
        .logo-icon svg { width: 18px; height: 18px; stroke: #fff; fill: none; stroke-width: 2.5; }

        /* ── Card ── */
        .card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 28px;
            padding: 56px 48px;
            text-align: center;
            max-width: 520px;
            width: 100%;
            box-shadow: 0 16px 64px rgba(0,0,0,.07);
            position: relative;
            overflow: hidden;
        }
        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: var(--danger);
        }

        /* ── Icon ── */
        .block-icon {
            width: 80px; height: 80px;
            background: var(--danger-soft);
            border: 2px solid rgba(220,38,38,.15);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 28px;
        }
        .block-icon svg { width: 36px; height: 36px; stroke: var(--danger); fill: none; stroke-width: 1.8; }

        /* ── Textes ── */
        h1 {
            font-family: var(--font-display);
            font-size: 2rem;
            line-height: 1.15;
            color: var(--text);
            margin-bottom: 14px;
        }
        h1 em { font-style: italic; color: var(--danger); }

        .subtitle {
            font-size: .95rem;
            color: var(--text-muted);
            line-height: 1.75;
            margin-bottom: 32px;
        }
        .subtitle strong { color: var(--text); font-weight: 600; }

        /* ── Info box ── */
        .info-box {
            background: var(--danger-soft);
            border: 1px solid rgba(220,38,38,.2);
            border-radius: 14px;
            padding: 18px 20px;
            margin-bottom: 32px;
            text-align: left;
            display: flex;
            gap: 14px;
            align-items: flex-start;
        }
        .info-box svg { width: 20px; height: 20px; stroke: var(--danger); fill: none; stroke-width: 2; flex-shrink: 0; margin-top: 2px; }
        .info-box p { font-size: .875rem; color: #7f1d1d; line-height: 1.6; }
        .info-box p strong { font-weight: 600; }

        /* ── Actions ── */
        .actions { display: flex; flex-direction: column; gap: 10px; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 13px 24px; border-radius: 50px;
            font-family: var(--font-body); font-size: .92rem; font-weight: 500;
            text-decoration: none; transition: all .25s; cursor: pointer; border: none;
        }
        .btn-support {
            background: var(--dark); color: #fff;
        }
        .btn-support:hover { background: #2a2825; transform: translateY(-1px); }
        .btn-support svg { width: 16px; height: 16px; stroke: currentColor; fill: none; stroke-width: 2; }

        .btn-logout {
            background: transparent; color: var(--text-muted);
            border: 1.5px solid var(--border);
        }
        .btn-logout:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-soft); }
        .btn-logout svg { width: 16px; height: 16px; stroke: currentColor; fill: none; stroke-width: 2; }

        /* ── Footer note ── */
        .footer-note {
            margin-top: 32px;
            font-size: .75rem;
            color: var(--text-muted);
        }

* ── Responsive ── */
        @media (max-width: 600px) {
            body { padding: 16px; }
            .logo { margin-bottom: 32px; }
            .card {
                padding: 36px 24px;
                border-radius: 20px;
            }
            .card-icon {
                width: 72px; height: 72px;
                border-radius: 20px;
                margin-bottom: 24px;
            }
            .card-icon svg { width: 32px; height: 32px; }
            .card-title { font-size: 1.5rem; }
            .card-sub { font-size: .9rem; }
            .info-box { padding: 14px 16px; font-size: .82rem; }
            .action-link { padding: 14px 20px; font-size: .9rem; }
        }
        @media (max-width: 380px) {
            .card { padding: 28px 16px; }
            .card-title { font-size: 1.3rem; }
        }
    </style>
</head>
<body>

    <a href="<?= BASE_PATH ?>/" class="logo">
        <div class="logo-icon">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        </div>
        <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>
    </a>

    <div class="card">

        <div class="block-icon">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
            </svg>
        </div>

        <h1>Compte <em>suspendu</em></h1>
        <p class="subtitle">
            Bonjour <strong><?= $userName ?></strong>,<br>
            votre compte a été temporairement suspendu par notre équipe d'administration.
        </p>

        <div class="info-box">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <p>
                Si vous pensez qu'il s'agit d'une erreur ou souhaitez en savoir plus sur la raison de cette suspension,
                <strong>contactez notre support</strong>. Nous examinerons votre situation dans les plus brefs délais.
            </p>
        </div>

        <div class="actions">
            <a href="<?= BASE_PATH ?>/support" class="btn btn-support">
                <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                Contacter le support
            </a>
            <form method="POST" action="<?= BASE_PATH ?>/logout" style="display:contents">
                <?php try { echo csrf_field(); } catch (\Throwable $e) {} ?>
                <button type="submit" class="btn btn-logout">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Se déconnecter
                </button>
            </form>
        </div>

        <p class="footer-note">© <?= date('Y') ?> <?= htmlspecialchars($dynamicAppName ?? APP_NAME) ?>. Tous droits réservés.</p>
    </div>

</body>
</html>