<?php

declare(strict_types=1);

namespace App\Services\Commande;

/** Petites mises en forme communes au centre de commandement (D-095). */
final class Outils
{
    public static function ilya(?string $date): string
    {
        $s = max(0, time() - (int) strtotime((string) $date));

        return match (true) {
            $s < 60 => 'à l’instant',
            $s < 3600 => 'il y a ' . intdiv($s, 60) . ' min',
            $s < 86400 => 'il y a ' . intdiv($s, 3600) . ' h',
            $s < 604800 => 'il y a ' . intdiv($s, 86400) . ' j',
            default => \App\Support\Heure::date('d/m/Y', (int) strtotime((string) $date)),
        };
    }

    public static function nombre(float|int $n, int $decimales = 0): string
    {
        return number_format((float) $n, $decimales, ',', "\u{00A0}");
    }

    /** Évolution en pourcentage par rapport à la période d'avant ; null quand il n'y a rien à comparer. */
    public static function evolution(float|int $maintenant, float|int $avant): ?int
    {
        return $avant > 0 ? (int) round(($maintenant - $avant) * 100 / $avant) : null;
    }
}
