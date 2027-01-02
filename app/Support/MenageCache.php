<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Le cache en fichiers n'efface une entrée périmée que si on la relit : sans ménage, l'espace disque se remplit (D-172).
 * Seules les entrées dont la date est dépassée sont retirées ; rien d'autre n'est touché.
 */
final class MenageCache
{
    /** @return int nombre de fichiers retirés */
    public static function passer(?string $dossier = null, float $secondes = 20): int
    {
        $dossier ??= storage_path('framework/cache/data');
        if (! is_dir($dossier)) {
            return 0;
        }
        $fin = microtime(true) + $secondes;
        $n = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dossier, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD);
        foreach ($it as $f) {
            if (microtime(true) > $fin) {
                break;   // la suite demain
            }
            if (! $f->isFile() || $f->isLink() || ! preg_match('/^[0-9a-f]{40}$/', $f->getFilename())) {
                continue;
            }
            $date = (string) @file_get_contents($f->getPathname(), false, null, 0, 10);   // les 10 premiers caractères : date de fin
            if (preg_match('/^\d{10}$/', $date) && (int) $date < time() - 3600 && @unlink($f->getPathname())) {
                $n++;
            }
        }

        return $n;
    }
}
