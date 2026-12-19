<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\DB;

/**
 * X, Instagram, TikTok (§ 7.4) : texte indexé seulement, rendement de départ bas (0,2) : le planificateur ne les essaie qu'en exploration.
 * Après 10 requêtes sans aucune offre valide dans un pays × service, sait() renvoie false pour ce pays pendant 30 jours.
 */
abstract class ReseauSecondaire extends ChercheurGoogle
{
    public function aPriori(): float
    {
        return 0.2;
    }

    public function sait(Contexte $c): bool
    {
        if (! parent::sait($c)) {
            return false;
        }
        $st = DB::table('stats_chercheurs')->where(['chercheur' => $this->cle(), 'pays' => $c->pays, 'service' => $c->service, 'famille' => ''])->first();

        return ! ($st && (int) $st->appels >= 10 && (int) $st->offres_valides === 0 && $st->maj_le && strtotime((string) $st->maj_le) > strtotime('-30 days'));
    }
}
