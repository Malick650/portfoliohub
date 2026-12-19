<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Budget\Budget;

/**
 * Compréhension de la recherche (§ 8.1) : métier, synonymes (8 au plus), mots isolés.
 *  1. cache job_synonyms (sans IA) ; 2. sinon un seul appel d'IA, seulement si le budget d'IA de la chasse le permet ;
 *  3. repli sans IA : mots isolés de la phrase. Les valeurs renvoyées par l'IA sont validées une à une (pas d'URL, pas de balise).
 * Appelée seulement dans une tâche de la file (jamais dans une requête web).
 */
final class Comprehension
{
    public static function completer(Contexte $c, ?int $chasseId): Contexte
    {
        $q = trim($c->requeteBrute);
        if ($q === '') {
            return $c;
        }
        $syn = JobSearchEngine::synonyms($q, $c->pays, false);
        if ($syn === [] && Budget::reserverIa($chasseId)) {
            try {
                $syn = JobSearchEngine::synonyms($q, $c->pays, true);
            } catch (\Throwable) {
                $syn = [];
            }
        }
        $propres = [];
        $metierN = Texte::normaliser($c->metier);
        foreach ($syn as $s) {
            $v = Texte::valeurSure($s);
            if ($v !== null && Texte::normaliser($v) !== $metierN && ! in_array($v, $propres, true)) {
                $propres[] = $v;
            }
        }
        $c->synonymes = array_slice($propres, 0, 8);

        return $c;
    }
}
