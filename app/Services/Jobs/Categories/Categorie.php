<?php

namespace App\Services\Jobs\Categories;

/**
 * Catégorie de recherche du moteur d'offres (13/12/2026) : Emploi, Stage, Bourse.
 * Chaque catégorie dit COMMENT chercher (mots des requêtes dans la langue du pays, sources utilisées, signal qui reconnaît
 * une annonce) et OÙ chercher (sites de départ, app/Services/Jobs/Sites/). Le moteur (JobSearchEngine) reste unique :
 * il applique la catégorie choisie, ou toutes (« Tout ») quand l'utilisateur ne précise rien.
 * Langues : fr, en, es, pt, ar (JobSearchEngine::lang).
 */
abstract class Categorie
{
    /** Clé courte : emploi | stage | bourse (enregistrée dans job_offers.categorie et job_sites.categorie). */
    abstract public function cle(): string;

    abstract public function libelle(): string;

    /** Requête Google Jobs à partir des mots tapés ; null = Google Jobs ne sert pas pour cette catégorie. */
    abstract public function requeteJobs(string $q, string $lang): ?string;

    /** Mot de recherche quand l'utilisateur n'a rien tapé (offres récentes de la catégorie). */
    abstract public function requeteVide(string $lang): string;

    /** Mots ajoutés à la recherche Google qui découvre de nouveaux sites. */
    abstract public function motsDecouverte(string $lang): string;

    /** Mots des recherches LinkedIn / Facebook (publications). @return list<string> */
    abstract public function motsReseaux(string $lang): array;

    /** Signal (texte normalisé : minuscules, sans accents) qui montre qu'un résultat est une annonce de la catégorie. */
    abstract public function signal(): string;

    /** Les pages de listes des sites d'emploi du pays (lecture directe, sans Google) servent-elles ? */
    public function lectureDirecte(): bool
    {
        return false;
    }

    /** Pays dont le répertoire de sites est interrogé : le pays choisi, et « XX » (sites valables pour le monde entier). @return list<string> */
    public function paysSites(string $pays): array
    {
        return [$pays, 'XX'];
    }

    /** Catégories de sites du répertoire utilisées (un stage se trouve aussi sur un site d'emploi). @return list<string> */
    public function categoriesSites(): array
    {
        return [$this->cle()];
    }

    /** Mots d'une liste, entre parenthèses et séparés par OR (syntaxe Google). */
    protected static function ou(array $mots): string
    {
        return '(' . implode(' OR ', $mots) . ')';
    }
}
