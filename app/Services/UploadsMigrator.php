<?php

namespace App\Services;

use App\Support\LegacyBridge;
use Illuminate\Support\Facades\Log;

/**
 * Reprise automatique des fichiers envoyés par vos utilisateurs (avatars, photos et vidéos de portfolios, diplômes, etc.).
 *
 * L'ancien site les range dans « uploads/ » (chemins déjà enregistrés en base : « uploads/portfolios/… », « uploads/avatars/… »).
 * Le nouveau site utilise le même chemin relatif dans public/uploads : il suffit donc de COPIER les fichiers manquants.
 *  - L'ancien dossier est retrouvé automatiquement (voir LegacyBridge::legacyRoots) ou donné par LEGACY_UPLOADS_PATH ;
 *  - seuls les fichiers médias sont copiés (jamais de .php, .htaccess…), les fichiers existants ne sont jamais écrasés ;
 *  - la copie est reprise là où elle s'est arrêtée (budget de temps par requête) jusqu'à la fin, puis un marqueur est écrit.
 */
class UploadsMigrator
{
    private const ALLOWED = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'mp4', 'mov', 'webm', 'avi', 'pdf', 'ico'];
    private const FLAG = 'app/.uploads_migrated';

    public function isDone(): bool
    {
        return is_file(storage_path(self::FLAG));
    }

    /** @return string|null dossier source trouvé */
    public function source(): ?string
    {
        $dest = realpath(public_path('uploads'));
        $cands = [];
        if ($p = env('LEGACY_UPLOADS_PATH')) {
            $cands[] = $p;
        }
        foreach (LegacyBridge::legacyRoots() as $root) {
            // Uniquement un dossier reconnu comme l'ancien site PortfolioHub (jamais les images d'un autre site du même compte).
            if (is_file($root . '/config/secrets.local.php') || is_file($root . '/config/secrets.php') || is_dir($root . '/pages/utilisateur')) {
                $cands[] = $root . '/uploads';
            }
        }
        foreach ($cands as $c) {
            $real = realpath((string) $c);
            if ($real && is_dir($real) && $real !== $dest && $this->looksLikeLegacyUploads($real)) {
                return $real;
            }
        }

        return null;
    }

    /** @return array{copied:int,skipped:int,done:bool,source:?string} */
    public function run(int $budgetSeconds = 15): array
    {
        $result = ['copied' => 0, 'skipped' => 0, 'done' => false, 'source' => null];
        if ($this->isDone()) {
            return $result + ['done' => true];
        }
        $src = $this->source();
        $result['source'] = $src;
        if (! $src) {
            return $result; // rien à reprendre pour l'instant (sera retenté)
        }

        $dest = public_path('uploads');
        @mkdir($dest, 0775, true);
        $deadline = microtime(true) + $budgetSeconds;
        $finished = true;

        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
        foreach ($it as $item) {
            if (microtime(true) > $deadline) {
                $finished = false;
                break;
            }
            $rel = ltrim(substr($item->getPathname(), strlen($src)), '/');
            if ($rel === '' || str_contains($rel, '..')) {
                continue;
            }
            $target = $dest . '/' . $rel;
            if ($item->isDir()) {
                if (! is_dir($target)) {
                    @mkdir($target, 0775, true);
                }
                continue;
            }
            $ext = strtolower($item->getExtension());
            if (! in_array($ext, self::ALLOWED, true) || is_link($item->getPathname())) {
                $result['skipped']++;
                continue;
            }
            if (is_file($target)) {
                continue; // jamais d'écrasement
            }
            if (@copy($item->getPathname(), $target)) {
                $result['copied']++;
            } else {
                $result['skipped']++;
            }
        }

        if ($finished) {
            @file_put_contents(storage_path(self::FLAG), date('c') . ' ' . $src . "\n");
            $result['done'] = true;
            Log::info('[uploads] Reprise terminée depuis ' . $src . ' (' . $result['copied'] . ' fichier(s) copié(s) dans cette passe).');
        }

        return $result;
    }

    /** Dossier plausible : contient au moins un sous-dossier connu (avatars, portfolios…) ou des images du site. */
    private function looksLikeLegacyUploads(string $dir): bool
    {
        foreach (['portfolios', 'avatars', 'cv', 'diffusion'] as $sub) {
            if (is_dir($dir . '/' . $sub)) {
                return true;
            }
        }
        foreach ((array) @scandir($dir) as $f) {
            if (preg_match('/\.(jpe?g|png|webp|gif)$/i', (string) $f)) {
                return true;
            }
        }

        return false;
    }
}
