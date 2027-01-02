<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

/**
 * Ce qu'une chasse cherche (spécification § 5) : pays, service, phrase tapée et ce que la compréhension en a tiré.
 * cle() identifie une chasse partagée par tous les utilisateurs (R4) : elle ne dépend pas de l'utilisateur.
 */
final class Contexte
{
    /**
     * @param  list<string>  $synonymes  8 au plus
     * @param  list<string>  $motsIsoles
     */
    public function __construct(
        public readonly string $pays,
        public readonly string $service,
        public readonly string $requeteBrute,
        public string $metier = '',
        public array $synonymes = [],
        public array $motsIsoles = [],
        public string $famille = '',
        public string $ville = '',
        public string $langue = '',   // vide = langue des annonces du pays (jamais « fr » d'office : le Nigeria était cherché en français)
        public int $palier = 1,
        public ?int $userId = null,
        public string $metierLocal = '',   // métier dans la langue des annonces du pays (D-086)
    ) {
        if ($this->metier === '') {
            $this->metier = trim($requeteBrute);
        }
        if ($this->motsIsoles === []) {
            $this->motsIsoles = Texte::motsIsoles($requeteBrute);
        }
        // plusieurs villes (« Cotonou, Abomey-Calavi ») : les recherches sur Internet partent de la première, la liste affiche toutes les villes
        $this->ville = trim(explode(',', $this->ville)[0]);
        $this->synonymes = array_slice(array_values($this->synonymes), 0, 8);
        $this->langue = $langue !== '' ? $langue : Pays::langue($pays);
        if ($this->metierLocal === '') {
            $this->metierLocal = Traduction::metier($this->metier, $this->langue) ?? $this->metier;
        }
    }

    public function cle(): string
    {
        return sha1(implode('|', [$this->pays, $this->service, Texte::normaliser($this->requeteBrute), Texte::normaliser($this->ville), $this->palier]));
    }

    /** Synonymes utilisés selon le palier : aucun au palier 1, 2 au palier 2, tous ensuite (§ 8.1). @return list<string> */
    public function synonymesDuPalier(): array
    {
        return match (true) {
            $this->palier <= 1 => [],
            $this->palier === 2 => array_slice($this->synonymes, 0, 2),
            default => $this->synonymes,
        };
    }

    /** Ville retirée à partir du palier 2 (pays entier). */
    public function villeDuPalier(): string
    {
        return $this->palier <= 1 && trim($this->ville) !== '' ? Villes::ecritures($this->ville)[0] : '';
    }

    /** Fraîcheur Google : semaine aux paliers 1-2, mois à partir du palier 3. */
    public function tbs(): string
    {
        return $this->palier >= 3 ? 'qdr:m' : 'qdr:w';
    }

    public function versTableau(): array
    {
        return ['pays' => $this->pays, 'service' => $this->service, 'requete' => $this->requeteBrute, 'metier' => $this->metier,
            'synonymes' => $this->synonymes, 'mots_isoles' => $this->motsIsoles, 'famille' => $this->famille, 'ville' => $this->ville,
            'langue' => $this->langue, 'metier_local' => $this->metierLocal, 'palier' => $this->palier, 'user_id' => $this->userId];
    }

    public static function depuisTableau(array $a): self
    {
        return new self((string) ($a['pays'] ?? 'BJ'), (string) ($a['service'] ?? 'emploi'), (string) ($a['requete'] ?? ''),
            (string) ($a['metier'] ?? ''), array_values(array_filter((array) ($a['synonymes'] ?? []), 'is_string')),
            array_values(array_filter((array) ($a['mots_isoles'] ?? []), 'is_string')), (string) ($a['famille'] ?? ''),
            (string) ($a['ville'] ?? ''), (string) ($a['langue'] ?? ''), (int) ($a['palier'] ?? 1),
            isset($a['user_id']) ? (int) $a['user_id'] : null, (string) ($a['metier_local'] ?? ''));
    }

    public function avecService(string $service): self
    {
        $c = self::depuisTableau(['service' => $service] + $this->versTableau());

        return $c;
    }
}
