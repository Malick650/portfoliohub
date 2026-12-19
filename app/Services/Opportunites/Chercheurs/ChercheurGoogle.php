<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Requete;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Service;

/**
 * Chercheur qui passe par l'index de Google (R5 : réseaux sociaux seulement par Google, jamais connecté).
 * Chaque sous-classe dit quels liens de résultats elle garde.
 */
abstract class ChercheurGoogle implements Chercheur
{
    abstract protected function garde(string $url): bool;

    public function sait(Contexte $c): bool
    {
        return in_array($this->cle(), \App\Services\Opportunites\Services\Registre::get($c->service)->chercheursActifs(), true);
    }

    public function aPriori(): float
    {
        return 0.5;
    }

    public function requete(object $formule, Contexte $c, Service $s): ?Requete
    {
        $q = Formules::remplir((string) $formule->modele, $c, $s, $this->sitesConnus($c));

        return $q === null ? null : Requete::google($this->cle(), $q, $c, (int) $formule->id, (bool) $formule->exploration);
    }

    /** @return list<string> */
    protected function sitesConnus(Contexte $c): array
    {
        return [];
    }

    public function interpreter(array $reponse, Requete $r): array
    {
        $out = [];
        foreach ((array) ($reponse['organic_results'] ?? []) as $res) {
            if (! is_array($res)) {
                continue;
            }
            $url = Texte::urlPropre((string) ($res['link'] ?? ''));
            $titre = trim((string) ($res['title'] ?? ''));
            if ($url === '' || $titre === '' || ! $this->garde($url)) {
                continue;
            }
            $texte = trim((string) ($res['snippet'] ?? '') . ' ' . implode(' ', array_map('strval', (array) ($res['snippet_highlighted_words'] ?? []))));
            $structure = ['date' => (string) ($res['date'] ?? '')];
            [$titre, $structure] = $this->lireTitre($titre, $url, $structure);
            $out[] = new ResultatBrut($this->cle(), $this->cle(), $titre, $texte, $url, $structure, $r->formuleId,
                mb_substr((string) ($res['source'] ?? Texte::domaine($url)), 0, 120));
        }

        return $out;
    }

    /** Titre d'un résultat de réseau : auteur et lieu séparés (logique déjà éprouvée du moteur actuel). */
    protected function lireTitre(string $titre, string $url, array $structure): array
    {
        $net = match ($this->cle()) {
            'facebook' => 'Facebook',
            'linkedin' => 'LinkedIn',
            default => '',
        };
        if ($net !== '') {
            [$t, $e, $l] = JobSearchEngine::socialFields(['title' => $titre, 'link' => $url], $net);
            $titre = $t !== '' ? $t : $titre;
            $structure += array_filter(['employeur' => $e, 'lieu' => $l]);
        }

        return [$titre, $structure];
    }
}
