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
        if ($cible?->isAdmin() && $cible->id !== $moi?->id && $moi?->permissions()->exists()) {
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
            auth()->user()->refresh();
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
if (! function_exists('findCarouselImages')) {
    function findCarouselImages(string $prefix): array
    {
        $dir = public_path('uploads');
        if (! is_dir($dir)) {
            return [];
        }
        $matches = [];
        foreach (scandir($dir) as $file) {
            if (is_file($dir . '/' . $file) && preg_match('/^' . preg_quote($prefix, '/') . '[_\-]?(\d+)?\.(jpe?g|png|webp)$/i', $file, $m)) {
                $matches[] = ['num' => isset($m[1]) && $m[1] !== '' ? (int) $m[1] : 0, 'file' => $file];
            }
        }
        usort($matches, fn ($a, $b) => $a['num'] <=> $b['num']);

        return array_map(fn ($m) => 'uploads/' . $m['file'], $matches);
    }
}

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
        $s = getFirstFreeSettings();
        if ($s['cv'] && $s['portfolio']) {
            return '🎁 Créez votre premier CV <strong>et</strong> votre premier portfolio <strong>gratuitement</strong>';
        }
        if ($s['cv']) {
            return '🎁 Créez votre premier CV <strong>gratuitement</strong>';
        }
        if ($s['portfolio']) {
            return '🎁 Créez votre premier portfolio <strong>gratuitement</strong>';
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
