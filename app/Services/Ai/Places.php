<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Support\Facades\Cache;

/**
 * Lectures longues par l'IA faites en même temps (D-096). Chacune occupe un processus du serveur jusqu'à 45 secondes : au-delà
 * d'un petit nombre, toutes les autres pages attendraient. Quand tout est pris, l'appelant se sert de la lecture sans IA.
 */
final class Places
{
    /** @return \Illuminate\Contracts\Cache\Lock|null  place prise, à rendre avec release() ; null : tout est occupé */
    public static function prendre(string $quoi, int $nombre = 5, int $secondes = 100): ?object
    {
        for ($i = 0; $i < $nombre; $i++) {
            $v = Cache::lock("ia-place:$quoi:$i", $secondes);
            if ($v->get()) {
                return $v;
            }
        }

        return null;
    }
}
