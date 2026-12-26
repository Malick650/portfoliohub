<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Services;

use App\Services\Opportunites\Noyau\Texte;

/**
 * Un service (Emploi, Stage, Bourse) : son vocabulaire, ses exclusions et ses chercheurs (spécification § 6).
 * Chaque service est un dossier à part : aucun service n'importe le vocabulaire d'un autre.
 */
abstract class Service
{
    abstract public function cle(): string;

    abstract public function libelle(): string;

    /** Mots déclencheurs par langue (normalisés à la comparaison). @return list<string> */
    abstract public function motsDeclencheurs(string $langue): array;

    /** Mots qui signalent que ce n'est pas une offre de ce service. @return list<string> */
    abstract public function motsExclusion(): array;

    /** Chercheurs utiles à ce service. @return list<string> */
    abstract public function chercheursActifs(): array;

    /** Champs propres au service lus dans le texte (ex. ouvert_a pour une bourse). @return array<string,mixed> */
    public function champs(string $titre, string $texte): array
    {
        return [];
    }

    /** Les 3 mots déclencheurs à utiliser dans une formule, entre guillemets, séparés par OR. */
    public function declencheursOr(string $langue, int $n = 3): string
    {
        $mots = array_slice($this->motsDeclencheurs($langue), 0, $n);

        return implode(' OR ', array_map(fn ($m) => '"' . $m . '"', $mots));
    }

    /**
     * Signal 0-100 : ce texte parle-t-il d'une opportunité de ce service ? Le titre compte double.
     * Moins de 30 pour les trois services : rejeté au pré-filtre ; 50 ou plus : signal net (sources observées).
     */
    public function signal(string $titre, string $texte): int
    {
        $t = ' ' . Texte::normaliser($titre) . ' ';
        $x = ' ' . Texte::normaliser(mb_substr($texte, 0, 2000)) . ' ';
        $score = 0;
        $vus = [];
        foreach (['fr', 'en', 'pt', 'ar', 'de', 'es', 'it', 'nl', 'tr', 'pl', 'ro', 'ru', 'id'] as $l) {
            foreach ($this->motsDeclencheurs($l) as $mot) {
                $m = ' ' . Texte::normaliser($mot) . ' ';
                if ($m === '  ' || isset($vus[$m])) {
                    continue;
                }
                $vus[$m] = true;
                if (str_contains($t, $m)) {
                    $score += 40;
                } elseif (str_contains($x, $m)) {
                    $score += 20;
                }
            }
        }
        foreach ($this->motsExclusion() as $mot) {
            $m = ' ' . Texte::normaliser($mot) . ' ';
            if (str_contains($t, $m)) {
                $score -= 45;
            } elseif (str_contains($x, $m)) {
                $score -= 15;
            }
        }

        return max(0, min(100, $score));
    }
}
