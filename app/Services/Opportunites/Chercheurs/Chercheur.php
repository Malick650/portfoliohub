<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Requete;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Services\Service;

/**
 * Un chercheur par canal (spécification § 5 et § 7) : il sait construire ses requêtes à partir des formules
 * et lire les réponses de son canal. Il ne lève jamais d'exception : une réponse illisible donne une liste vide.
 */
interface Chercheur
{
    public function cle(): string;

    /** Libellé montré à l'utilisateur (« Je cherche sur Facebook, LinkedIn… ») ; jamais le nom d'un fournisseur. */
    public function libelle(): string;

    public function sait(Contexte $c): bool;

    /** A priori de rendement quand il n'y a pas encore de données (0,5 ; 0,1 pour X, Instagram, TikTok). */
    public function aPriori(): float;

    /** Requête construite depuis une formule ; null si la formule ne s'applique pas (ex. aucun site connu). */
    public function requete(object $formule, Contexte $c, Service $s): ?Requete;

    /** @return list<ResultatBrut> */
    public function interpreter(array $reponse, Requete $r): array;
}
