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
        // nom d'une entreprise (D-132) : rien à traduire, aucun synonyme à inventer
        if (\App\Services\Opportunites\Recherche\Phrase::estEntreprise($q)) {
            return $c;
        }
        $syn = JobSearchEngine::synonyms($q, $c->pays, false);
        // palier 1 en français : les synonymes n'entrent pas dans les recherches ; l'IA n'est appelée qu'à la fin (TacheLectures), les premières offres n'attendent pas
        $attend = $c->palier <= 1 && $c->langue === 'fr';
        if ($syn === [] && ! $attend && Budget::reserverIa($chasseId)) {
            try {
                $syn = JobSearchEngine::synonyms($q, $c->pays, true);
            } catch (\Throwable) {
                $syn = [];
            }
        }
        // le même métier en anglais (des annonces en anglais existent partout) puis dans la langue du pays, avant les synonymes de l'IA
        array_unshift($syn, ...array_filter([Traduction::metier($q, $c->langue), Traduction::metier($q, 'en')]));
        $propres = [];
        $metierN = Texte::normaliser($c->metier);
        foreach ($syn as $s) {
            $v = Texte::valeurSure($s);
            if ($v !== null && Texte::normaliser($v) !== $metierN && ! in_array($v, $propres, true)) {
                $propres[] = $v;
            }
        }
        // métier absent du tableau de traduction, pays d'une autre langue : le premier intitulé donné par l'IA est celui des annonces du pays
        if ($c->langue !== 'fr' && Traduction::metier($q, $c->langue) === null && $propres !== []) {
            $c->metierLocal = $propres[0];
        }
        $c->synonymes = array_slice($propres, 0, 8);

        return $c;
    }
}
