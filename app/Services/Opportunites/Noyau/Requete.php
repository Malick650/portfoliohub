<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Noyau;

/**
 * Une requête qu'un chercheur veut faire : payante (SerpApi) ou gratuite (lecture directe).
 * La formule d'origine sert à l'apprentissage (succès / échec de l'échantillonnage de Thompson).
 */
final class Requete
{
    /** @param  array<string,string|int>  $params  paramètres SerpApi (engine, q, gl, hl, location, tbs, num…) */
    public function __construct(
        public readonly string $chercheur,
        public readonly array $params,
        public readonly bool $payante = true,
        public readonly ?int $formuleId = null,
        public readonly bool $exploration = false,
        public readonly string $url = '',
        /** @var list<int> sources du répertoire visées par cette requête (F3 : groupes appris), pour noter leur passage */
        public readonly array $sources = [],
    ) {
    }

    /** Requête Google : 32 mots au plus (limite de Google). */
    public static function google(string $chercheur, string $q, Contexte $c, ?int $formuleId = null, bool $exploration = false, array $extra = [], array $sources = []): self
    {
        $mots = preg_split('/\s+/', trim($q)) ?: [];
        $q = implode(' ', array_slice($mots, 0, 32));
        $params = ['engine' => 'google', 'q' => $q, 'gl' => strtolower($c->pays), 'hl' => $c->langue, 'num' => 20, 'tbs' => $c->tbs()] + $extra;

        return new self($chercheur, $params, true, $formuleId, $exploration, '', $sources);
    }
}
