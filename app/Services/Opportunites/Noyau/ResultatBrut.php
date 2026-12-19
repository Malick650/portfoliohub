<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

/**
 * Un résultat tel qu'un chercheur le rapporte, avant le pipeline (§ 10).
 * structure : champs déjà fournis par la source (Google Jobs, JSON-LD, ATS) ; sinon l'extracteur les lit dans le texte.
 */
final class ResultatBrut
{
    /** @param  array<string,mixed>  $structure */
    public function __construct(
        public readonly string $chercheur,
        public readonly string $canal,
        public string $titre,
        public string $texte,
        public string $url,
        public array $structure = [],
        public ?int $formuleId = null,
        public string $source = '',
    ) {
    }
}
