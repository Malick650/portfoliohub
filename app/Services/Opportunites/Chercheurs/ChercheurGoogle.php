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
            if (self::lienDOffre($url)) {
                $structure['lien_offre'] = true;   // l'adresse prouve l'offre : aucun mot « recrute » exigé dans le titre (D-086)
            }
            [$titre, $structure] = $this->lireTitre($titre, $url, $structure);
            [$titre, $structure] = \App\Services\Opportunites\Pipeline\LectureReseaux::affiner($titre, $structure, $res, $url, $this->cle());
            if ($titre === '') {
                continue;
            }
            $out[] = new ResultatBrut($this->cle(), $this->cle(), $titre, $texte, $url, $structure, $r->formuleId,
                mb_substr((string) ($res['source'] ?? Texte::domaine($url)), 0, 120));
        }

        return $out;
    }

    /** Adresse d'une annonce précise : LinkedIn Jobs, ou page d'offre numérotée d'un site d'emploi ; jamais un CV ni une page de liste. */
    public static function lienDOffre(string $url): bool
    {
        if (preg_match('#linkedin\.com/jobs/view/#i', $url)) {
            return true;
        }
        $chemin = (string) parse_url($url, PHP_URL_PATH);

        return ! preg_match('#(facebook|instagram|tiktok|twitter|x|t)\.(com|me)/#i', $url) && ! preg_match('#[/-](cv|cvs|candidats?|profils?|profile|blog|actualites?|news|conseils?)([/-]|$)#i', $chemin)
            && preg_match('#(offres?|jobs?|emplois?|recrutement|vacanc|stellen|vagas?|empleos?|lavoro|vacatures?|careers?|positions?)#i', $chemin)
            && preg_match('#(\d{4,}|[a-z0-9]+(-[a-z0-9]+){3,})[^/]*/?$#i', $chemin);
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
