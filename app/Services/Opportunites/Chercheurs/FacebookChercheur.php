<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Requete;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Service;
use App\Services\Opportunites\Sources\Repertoire;

/**
 * Chercheurs des réseaux, tous par l'index de Google (§ 7.1 à 7.4). Pas de connexion, pas de contournement (R5).
 * Telegram : la lecture directe de t.me/s/<chaîne> (gratuite) arrive à l'étape 4 ; ici, la découverte par Google.
 */
final class FacebookChercheur extends ChercheurGoogle
{
    public function cle(): string
    {
        return 'facebook';
    }

    public function libelle(): string
    {
        return 'Facebook';
    }

    /**
     * F3 (§ 7.1) : jusqu'à 3 groupes appris (actifs dans ce pays × service) dans une même requête, pour économiser.
     * Sans groupe actif, la formule ne s'applique pas (elle ne prend pas de place dans le plan).
     */
    public function requete(object $formule, Contexte $c, Service $s): ?Requete
    {
        if (! str_contains((string) $formule->modele, '{groupes_or}')) {
            return parent::requete($formule, $c, $s);
        }
        $groupes = Repertoire::groupes($c, 3);
        if ($groupes === []) {
            return null;
        }
        $or = implode(' OR ', array_map(fn ($g) => 'site:facebook.com/' . $g, array_keys($groupes)));
        $q = Formules::remplir(str_replace('{groupes_or}', $or, (string) $formule->modele), $c, $s);

        return $q === null ? null : Requete::google($this->cle(), $q, $c, (int) $formule->id, (bool) $formule->exploration, [], array_values($groupes));
    }

    protected function garde(string $url): bool
    {
        return str_ends_with(Texte::domaine($url), 'facebook.com')
            && ! preg_match('#facebook\.com/(watch|events|marketplace|login|share|hashtag|help|policies)#i', $url);
    }
}
