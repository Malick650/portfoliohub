<?php

use App\Models\Setting;
use App\Support\Legacy\LegacyExit;
use App\Support\Legacy\LegacyRedirect;
use App\Support\Legacy\Runtime;
use Illuminate\Support\Facades\DB;

/* Fonctions globales attendues par la logique serveur héritée (voir Runtime). */

if (! function_exists('getDB')) {
    function getDB(): PDO
    {
        return DB::connection()->getPdo();
    }
}
if (! function_exists('checkUserStillExists')) {
    function checkUserStillExists(): void
    {
        // Assuré par le middleware Laravel (compte supprimé / bloqué => déconnexion).
    }
}
if (! function_exists('ensureCollaborateursTable')) {
    function ensureCollaborateursTable($pdo = null): void
    {
        // La table est créée par les migrations idempotentes.
    }
}
if (! function_exists('getAppName')) {
    function getAppName($pdo = null): string
    {
        return Setting::platformName();
    }
}
if (! function_exists('adminDisabledColumnReady')) {
    function adminDisabledColumnReady($pdo = null, $table = ''): bool
    {
        return true;
    }
}
if (! function_exists('adminDisabledSql')) {
    function adminDisabledSql($pdo, string $table, string $alias): string
    {
        return preg_match('/^[a-z_]+$/i', $alias) ? " AND {$alias}.desactive_admin = 0" : '';
    }
}
if (! function_exists('ph_header')) {
    function ph_header(string $line): void
    {
        if (stripos($line, 'Location:') === 0) {
            throw new LegacyRedirect(trim(substr($line, 9)));
        }
        [$k, $v] = array_pad(explode(':', $line, 2), 2, '');
        Runtime::$headers[trim($k)] = trim($v);
    }
}
if (! function_exists('ph_exit')) {
    function ph_exit(): never
    {
        throw new LegacyExit();
    }
}
if (! function_exists('ph_status')) {
    function ph_status(int $code = 200): int
    {
        Runtime::$status = $code;

        return $code;
    }
}

/* ───── Sécurité : équivalents Laravel des anciens helpers ───── */
if (! function_exists('csrfToken')) {
    function csrfToken(): string
    {
        return csrf_token();
    }
}
if (! function_exists('requireCsrfToken')) {
    function requireCsrfToken($provided = null): void
    {
        // Le jeton CSRF est exigé pour TOUTE écriture par le middleware Laravel (en-tête X-CSRF-TOKEN ou champ _token).
    }
}
if (! function_exists('phErreur')) {
    /** Message montré à l'écran : jamais le détail technique (requête SQL, chemins), qui part dans le journal du serveur (D-067). */
    function phErreur(\Throwable $e): string
    {
        if (get_class($e) === \Exception::class) {
            return $e->getMessage();   // message écrit par nos scripts, destiné à être lu
        }
        \Illuminate\Support\Facades\Log::error('[script hérité] ' . $e->getMessage(), ['fichier' => basename($e->getFile()) . ':' . $e->getLine()]);

        return 'Une erreur est survenue. Réessayez ; si cela continue, contactez le support.';
    }
}
if (! function_exists('adminProtegeCompte')) {
    /** Un sous-administrateur ne peut ni modifier, ni bloquer, ni supprimer le compte d'un administrateur. */
    function adminProtegeCompte(int $userId): void
    {
        $cible = \App\Models\User::find($userId);
        $moi = auth()->user();
        if ($cible?->isAdmin() && $cible->id !== $moi?->id && ! \App\Support\Admin\Droits::estSuper($moi)) {
            \App\Services\JournalSecurite::noter('admin_interdit', 3, 'action sur le compte administrateur n° ' . $userId);
            ph_status(403);
            echo json_encode(['success' => false, 'message' => 'Seul un super-administrateur peut modifier le compte d\'un administrateur.']);
            ph_exit();
        }
    }
}
if (! function_exists('motDePasseChange')) {
    /** Après un changement de mot de passe : toutes les autres connexions du compte sont coupées, celle-ci reste ouverte. */
    function motDePasseChange(int $userId): void
    {
        \Illuminate\Support\Facades\DB::table('users')->where('id', $userId)->update(['remember_token' => \Illuminate\Support\Str::random(60)]);
        if (auth()->id() === $userId) {
            $moi = auth()->user();
            $confirme = $moi->isAdmin() && \App\Services\DoubleAdmin::quand(request(), $moi) > 0;
            $moi->refresh();
            if ($confirme) { \App\Services\DoubleAdmin::confirmer(request(), $moi, 'mot de passe changé'); }   // D-188 : cet appareil reste ouvert, les autres se ferment
        }
        \App\Services\JournalSecurite::noter('mot_de_passe_change', 1, 'compte n° ' . $userId);
        $u = \Illuminate\Support\Facades\DB::table('users')->where('id', $userId)->first(['email', 'fullname']);
        if ($u) { \App\Services\Courriel::alerteCompte((string) $u->email, (string) $u->fullname, 'Votre mot de passe a été changé'); }
    }
}
if (! function_exists('decryptSecret')) {
    function decryptSecret(?string $value): ?string
    {
        return \App\Support\SecretVault::decrypt($value);
    }
}
if (! function_exists('encryptSecret')) {
    function encryptSecret(?string $plaintext): ?string
    {
        return \App\Support\SecretVault::encrypt($plaintext);
    }
}
if (! function_exists('getClientIp')) {
    function getClientIp(): string
    {
        return (string) request()->ip();
    }
}
// Anciennes fonctions de création de table/colonne à l'exécution : désormais gérées par les migrations, elles ne font plus rien.
// (Définies explicitement : plus aucun eval() dans le code.)
if (! function_exists('ensurePaiementModeColumn')) {
    function ensurePaiementModeColumn($pdo = null, $table = null) { return true; }
}
if (! function_exists('ensureRetraitsTable')) {
    function ensureRetraitsTable($pdo = null, $table = null) { return true; }
}
if (! function_exists('ensureSecurityRateLimitTable')) {
    function ensureSecurityRateLimitTable($pdo = null, $table = null) { return true; }
}


if (! function_exists('recordFailedAttempt')) {
function recordFailedAttempt(PDO $pdo, string $action, string $identifier, int $maxAttempts = 5, int $windowSeconds = 900, int $lockoutSeconds = 900): void
{
    try {
        $stmt = $pdo->prepare("SELECT * FROM security_rate_limit WHERE action = ? AND identifier = ? LIMIT 1");
        $stmt->execute([$action, $identifier]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $now = time();

        if (!$row || (strtotime($row['first_attempt_at']) < ($now - $windowSeconds))) {
            // Pas de ligne, ou fenêtre précédente expirée → on repart de zéro
            $stmt = $pdo->prepare(
                "INSERT INTO security_rate_limit (action, identifier, attempts, first_attempt_at, last_attempt_at, blocked_until)
                 VALUES (?, ?, 1, NOW(), NOW(), NULL)
                 ON DUPLICATE KEY UPDATE attempts = 1, first_attempt_at = NOW(), last_attempt_at = NOW(), blocked_until = NULL"
            );
            $stmt->execute([$action, $identifier]);
            return;
        }

        $attempts = (int)$row['attempts'] + 1;
        $blockedUntil = null;
        if ($attempts >= $maxAttempts) {
            $blockedUntil = date('Y-m-d H:i:s', $now + $lockoutSeconds);
        }
        $stmt = $pdo->prepare(
            "UPDATE security_rate_limit SET attempts = ?, last_attempt_at = NOW(), blocked_until = ? WHERE action = ? AND identifier = ?"
        );
        $stmt->execute([$attempts, $blockedUntil, $action, $identifier]);
    } catch (Throwable $e) {
        // Fail-open : une erreur ici ne doit jamais empêcher le fonctionnement normal du site.
    }
}
}

if (! function_exists('clearRateLimit')) {
function clearRateLimit(PDO $pdo, string $action, string $identifier): void
{
    try {
        $pdo->prepare("DELETE FROM security_rate_limit WHERE action = ? AND identifier = ?")
            ->execute([$action, $identifier]);
    } catch (Throwable $e) {}
}
}

if (! function_exists('isRateLimited')) {
function isRateLimited(PDO $pdo, string $action, string $identifier): array
{
    try {
        $stmt = $pdo->prepare(
            "SELECT blocked_until FROM security_rate_limit WHERE action = ? AND identifier = ? LIMIT 1"
        );
        $stmt->execute([$action, $identifier]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && $row['blocked_until'] !== null) {
            $remaining = strtotime($row['blocked_until']) - time();
            if ($remaining > 0) {
                return ['blocked' => true, 'retry_after' => $remaining];
            }
        }
    } catch (Throwable $e) {
        // En cas d'erreur (table absente, etc.), on n'empêche jamais l'accès
        // (fail-open) : mieux vaut un site fonctionnel qu'un site bloqué.
    }
    return ['blocked' => false, 'retry_after' => 0];
}
}

if (! function_exists('requireAdmin')) {
    function requireAdmin(): void
    {
        // Contrôlé par les middlewares « auth » + « admin » + « can.admin » de Laravel.
    }
}
if (! function_exists('requireLogin')) {
    function requireLogin(): void
    {
    }
}
if (! function_exists('isAdmin')) {
    function isAdmin(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }
}
if (! function_exists('isLoggedIn')) {
    function isLoggedIn(): bool
    {
        return auth()->check();
    }
}

/* Images de carrousel (accueil / inscription) : fichiers « <préfixe><n>.jpg|png|webp » dans public/uploads. */
/* Réglages « premier CV / premier portfolio gratuit » (table settings). */
if (! function_exists('getFirstFreeSettings')) {
    function getFirstFreeSettings($pdo = null): array
    {
        return [
            'cv' => \App\Models\Setting::value('premier_cv_gratuit') === '1',
            'portfolio' => \App\Models\Setting::value('premier_portfolio_gratuit') === '1',
        ];
    }
}
if (! function_exists('firstFreeAnnounceHtml')) {
    function firstFreeAnnounceHtml($pdo = null): string
    {
        try {
            $s = getFirstFreeSettings();
        } catch (\Throwable) {
            return '';   // réglages illisibles : la page publique s'affiche sans le bandeau
        }
        if ($s['cv'] && $s['portfolio']) {
            return ico('cadeau') . ' Créez votre premier CV <strong>et</strong> votre premier portfolio <strong>gratuitement</strong>';
        }
        if ($s['cv']) {
            return ico('cadeau') . ' Créez votre premier CV <strong>gratuitement</strong>';
        }
        if ($s['portfolio']) {
            return ico('cadeau') . ' Créez votre premier portfolio <strong>gratuitement</strong>';
        }

        return '';
    }
}

/** Chemin disque d'un fichier « uploads/... » : refuse tout ce qui sort de public/uploads. */
if (! function_exists('ph_public_file')) {
    function ph_public_file(?string $relative): string
    {
        $rel = ltrim(str_replace(['\\', BASE_PATH . '/'], ['/', ''], (string) $relative), '/');
        if ($rel === '' || str_contains($rel, '..') || ! str_starts_with($rel, 'uploads/')) {
            return public_path('uploads/.__invalid__');
        }

        return public_path($rel);
    }
}
if (! function_exists('ph_val')) {
    /** Valeur JavaScript déjà encodée, propre à la page, au milieu d'un gros script fixe (D-122). */
    function ph_val(string|int|float $js): string
    {
        return \App\Support\Ui\BlocsFixes::valeur($js);
    }
}

if (! function_exists('ico')) {
    /** Icône au trait, couleur et taille du texte. Remplace les emojis partout (D-109). */
    function ico(string $nom, string $taille = '1.15em'): string
    {
        $t = [
            'lieu' => 'M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0zM12 13a3 3 0 100-6 3 3 0 000 6',
            'carte' => 'M3 4h18a2 2 0 012 2v12a2 2 0 01-2 2H3a2 2 0 01-2-2V6a2 2 0 012-2M1 10h22',
            'ok' => 'M20 6L9 17l-5-5',
            'telephone' => 'M7 2h10a2 2 0 012 2v16a2 2 0 01-2 2H7a2 2 0 01-2-2V4a2 2 0 012-2M11 18h2',
            'tablette' => 'M5 2h14a2 2 0 012 2v16a2 2 0 01-2 2H5a2 2 0 01-2-2V4a2 2 0 012-2M11 18h2',
            'ordinateur' => 'M4 3h16a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V5a2 2 0 012-2M8 21h8M12 17v4',
            'monde' => 'M12 22a10 10 0 100-20 10 10 0 000 20M2 12h20M12 2a15 15 0 014 10 15 15 0 01-4 10 15 15 0 01-4-10 15 15 0 014-10',
            'recherche' => 'M11 19a8 8 0 100-16 8 8 0 000 16M21 21l-4.3-4.3',
            'partage' => 'M18 8a3 3 0 100-6 3 3 0 000 6M6 15a3 3 0 100-6 3 3 0 000 6M18 22a3 3 0 100-6 3 3 0 000 6M8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
            'lien' => 'M10 13a5 5 0 007.5.5l3-3a5 5 0 00-7-7l-1.7 1.7M14 11a5 5 0 00-7.5-.5l-3 3a5 5 0 007 7l1.7-1.7',
            'entreprise' => 'M5 2h14a1 1 0 011 1v19H4V3a1 1 0 011-1M9 6h.01M15 6h.01M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 22v-4h4v4',
            'document' => 'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M8 13h8M8 17h5',
            'cadenas' => 'M5 11h14a2 2 0 012 2v7a2 2 0 01-2 2H5a2 2 0 01-2-2v-7a2 2 0 012-2M7 11V7a5 5 0 0110 0v4',
            'interdit' => 'M12 22a10 10 0 100-20 10 10 0 000 20M4.9 4.9l14.2 14.2',
            'masque' => 'M17.9 17.9A10 10 0 0112 20C5 20 1 12 1 12a18 18 0 015.1-5.9M9.9 4.2A9 9 0 0112 4c7 0 11 8 11 8a18 18 0 01-2.2 3.2M14.1 14.1a3 3 0 11-4.2-4.2M1 1l22 22',
            'carton' => 'M21 16V8a2 2 0 00-1-1.7l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.7l7 4a2 2 0 002 0l7-4a2 2 0 001-1.7zM3.3 7L12 12l8.7-5M12 22V12',
            'personnes' => 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M23 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8',
            'question' => 'M12 22a10 10 0 100-20 10 10 0 000 20M9.1 9a3 3 0 015.8 1c0 2-3 3-3 3M12 17h.01',
            'cadeau' => 'M20 12v10H4V12M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 110-5C11 2 12 7 12 7M12 7h4.5a2.5 2.5 0 100-5C13 2 12 7 12 7',
            'alerte' => 'M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0M12 9v4M12 17h.01',
            'crayon' => 'M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z',
            'etoile' => 'M12 2l3 6.3 7 1-5 4.9 1.2 6.9L12 17.8l-6.2 3.3L7 14.2 2 9.3l7-1z',
        ][$nom] ?? 'M12 22a10 10 0 100-20 10 10 0 000 20';

        return '<svg class="ph-ico" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:' . $taille . ';height:' . $taille . ';flex:0 0 auto;vertical-align:-.2em">'
            . '<path d="' . $t . '"/></svg>';
    }
}
