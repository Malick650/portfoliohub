<?php

namespace App\Services\Portfolio;

use Illuminate\Support\Facades\View;

/**
 * Convertit le chemin stocké en base (ex. « pages/utilisateur/templates/doree.php ») en nom de vue.
 * Seuls [a-z0-9_] sont acceptés : aucun chemin fourni par la base ne peut sortir du dossier des vues.
 */
class TemplateResolver
{
    public static function portfolioView(?string $filePath, ?string $name = null): string
    {
        foreach ([$filePath, $name] as $candidate) {
            $slug = self::slug($candidate);
            if ($slug !== '' && View::exists("portfolio.templates.$slug")) {
                return "portfolio.templates.$slug";
            }
        }

        return 'portfolio.templates.marron';
    }

    /** Noms de modèles que l'admin peut avoir saisis (slug) → nom du fichier de vue. */
    private const CV_ALIASES = [
        'gris' => 'cvgray', 'gray' => 'cvgray', 'grey' => 'cvgray',
        'vert' => 'cvgreen', 'green' => 'cvgreen',
        'rouge' => 'cvrouge', 'red' => 'cvrouge',
        'bleu' => 'cvnavy', 'navy' => 'cvnavy',
        'moderne' => 'cvmoderne', 'modern' => 'cvmoderne',
        'classique' => 'cvclassique', 'classic' => 'cvclassique',
        'orange' => 'cvorange', 'teal' => 'cvteal',
        '2colonnes' => 'cvtwocol', 'deuxcolonnes' => 'cvtwocol', 'twocolumns' => 'cvtwocol', 'twocol' => 'cvtwocol',
    ];

    public static function cvView(?string $filePath, ?string $slug = null): ?string
    {
        foreach ([$filePath, $slug] as $candidate) {
            $s = self::slug($candidate);
            if ($s === '') {
                continue;
            }
            $compact = str_replace(['-', '_'], '', $s);
            $variants = [$s, $compact, self::CV_ALIASES[$compact] ?? null];
            if (! str_starts_with($compact, 'cv')) {
                $variants[] = 'cv' . $compact;
                $variants[] = self::CV_ALIASES['cv' . $compact] ?? null;
            } else {
                $variants[] = self::CV_ALIASES[substr($compact, 2)] ?? null;
            }
            foreach (array_unique(array_filter($variants)) as $v) {
                if (View::exists("cv.templates.$v")) {
                    return "cv.templates.$v";
                }
            }
        }

        return null;
    }

    private static function slug(?string $value): string
    {
        $base = strtolower(pathinfo((string) $value, PATHINFO_FILENAME));

        return preg_match('/^[a-z0-9_\-]+$/', $base) ? $base : '';
    }
}
