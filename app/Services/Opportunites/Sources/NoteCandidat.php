<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Sources;

use App\Services\Opportunites\Noyau\Pays;
use Illuminate\Support\Facades\DB;

/**
 * Note d'une source observée (spécification § 7.9.5), recalculée à chaque apparition, sans appel externe.
 * Elle décide quelles sources sont vérifiées et essayées d'abord.
 */
final class NoteCandidat
{
    public static function calculer(object $o): float
    {
        $apparitions = max(1, (int) $o->apparitions);
        $jours = $o->derniere_vue_le ? (time() - strtotime((string) $o->derniere_vue_le)) / 86400 : 999;
        $fraicheur = $jours <= 7 ? 1.0 : ($jours >= 60 ? 0.0 : (60 - $jours) / 53);
        $score = 0.30 * ((int) $o->apparitions_signal / $apparitions)
            + 0.20 * min(1, (int) $o->requetes_distinctes / 4)
            + 0.20 * min(1, (int) $o->offres_valides / 3)
            + 0.10 * ($o->canal === 'web' && Pays::domaineNational((string) $o->identifiant, (string) $o->pays) ? 1 : 0)
            + 0.10 * (Normaliseur::estSpecialise((string) $o->identifiant) ? 1 : 0)
            + 0.10 * $fraicheur
            - 0.30 * (self::recopie($o) ? 1 : 0);

        return round(max(0.0, min(1.0, $score)), 3);
    }

    /** Ressemble à un agrégateur ou à un site de recopie : vu dans plus de 5 pays différents. */
    private static function recopie(object $o): bool
    {
        return (int) DB::table('sources_observees')->where('canal', $o->canal)->where('identifiant', $o->identifiant)->distinct()->count('pays') > 5;
    }
}
