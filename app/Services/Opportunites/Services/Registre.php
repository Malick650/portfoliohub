<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Services;

use App\Services\Opportunites\Services\Bourse\Bourse;
use App\Services\Opportunites\Services\Emploi\Emploi;
use App\Services\Opportunites\Services\Stage\Stage;

/**
 * Registre des services. « Tout » n'est pas un service : il répartit une recherche sur les trois (60 / 20 / 20).
 */
final class Registre
{
    public const TOUT = 'tout';

    /** Part du budget de chaque service quand l'utilisateur choisit « Tout ». */
    public const PARTS_TOUT = ['emploi' => 0.6, 'stage' => 0.2, 'bourse' => 0.2];

    /** @var array<string,Service>|null */
    private static ?array $services = null;

    /** @return array<string,Service> */
    public static function tous(): array
    {
        return self::$services ??= ['emploi' => new Emploi(), 'stage' => new Stage(), 'bourse' => new Bourse()];
    }

    public static function get(string $cle): Service
    {
        return self::tous()[$cle] ?? self::tous()['emploi'];
    }

    public static function cle(?string $saisie): string
    {
        $s = strtolower(trim((string) $saisie));

        return isset(self::tous()[$s]) || $s === self::TOUT ? $s : self::TOUT;
    }

    /**
     * Service d'une offre d'après son texte : stage ou bourse si leur signal domine, sinon emploi.
     * Le service attendu par la chasse sert d'arbitre en cas d'égalité.
     */
    public static function classer(string $titre, string $texte, string $attendu = 'emploi'): string
    {
        $scores = [];
        foreach (self::tous() as $cle => $s) {
            $scores[$cle] = $s->signal($titre, $texte);
        }
        arsort($scores);
        $meilleur = (string) array_key_first($scores);
        if (isset($scores[$attendu]) && $scores[$attendu] >= $scores[$meilleur]) {
            return $attendu;
        }

        return $scores[$meilleur] > 0 ? $meilleur : ($attendu !== self::TOUT ? $attendu : 'emploi');
    }

    /** Meilleur signal tous services confondus (pré-filtre : moins de 30 = rejet). */
    public static function signalMax(string $titre, string $texte): int
    {
        $max = 0;
        foreach (self::tous() as $s) {
            $max = max($max, $s->signal($titre, $texte));
        }

        return $max;
    }
}
