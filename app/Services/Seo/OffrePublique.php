<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Relation\DepotOffre;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Page publique d'une offre déposée par un recruteur (D-126), lisible par Google Emploi.
 *  - jamais une annonce copiée d'un autre site : canal « depot » seulement ;
 *  - jamais sans relecture : un administrateur ouvre la page (depots_offres.statut = « page »), le dépôt seul ne suffit pas ;
 *  - jamais une offre finie : date limite, 30 jours du dépôt, ou retrait par le recruteur.
 */
final class OffrePublique
{
    /** Avant cette date, les recruteurs n'étaient pas prévenus : pas de page pour leurs offres. */
    public const DEPUIS = '2026-12-28 12:00:00';

    private const COLONNES = ['o.id', 'o.titre', 'o.employeur', 'o.lieu', 'o.ville', 'o.pays', 'o.type_contrat', 'o.niveau_etudes', 'o.experience_min', 'o.competences', 'o.description', 'o.teletravail',
        'o.lien_source', 'o.date_limite', 'd.contact_email', 'd.contact_tel', 'd.expire_le', 'd.created_at', 'd.statut as statut_depot'];

    private static function requete(): \Illuminate\Database\Query\Builder
    {
        return DB::table('job_offers as o')->join('depots_offres as d', 'd.offre_id', '=', 'o.id')->where('o.canal', 'depot')->where('o.statut', 'actif')->whereNotNull('o.pays')
            ->where('d.created_at', '>=', self::DEPUIS)->where('d.expire_le', '>', now())->where(fn ($q) => $q->whereNull('o.date_limite')->orWhere('o.date_limite', '>=', date('Y-m-d')));
    }

    public static function trouver(int $id): ?object
    {
        if (! DepotOffre::pret()) {
            return null;
        }
        $o = self::requete()->where('d.statut', 'page')->where('o.id', $id)->orderByDesc('d.id')->first(self::COLONNES);
        if ($o !== null) {
            $o->texte = trim((string) preg_split('/\n\nCandidatures : /u', (string) $o->description)[0]);
            $o->competences = array_values(array_filter((array) json_decode((string) $o->competences, true), 'is_string'));
        }

        return $o;
    }

    public static function chemin(int $id, string $titre): string
    {
        return 'offre/' . $id . '-' . (mb_substr(Str::slug($titre), 0, 70) ?: 'emploi');
    }

    /** Offres ouvertes au public. @return list<array{id:int,titre:string,employeur:string,ville:string,pays:string,chemin:string,le:string}> */
    public static function liste(?string $pays = null): array
    {
        $l = (array) rescue(fn () => Cache::remember('seo.offres.publiques', 600, fn () => ! DepotOffre::pret() ? [] : self::requete()->where('d.statut', 'page')->orderByDesc('d.id')->limit(500)
            ->get(['o.id', 'o.titre', 'o.employeur', 'o.ville', 'o.pays', 'd.created_at'])->unique('id')->map(fn ($o) => ['id' => (int) $o->id, 'titre' => (string) $o->titre, 'employeur' => (string) $o->employeur,
                'ville' => (string) $o->ville, 'pays' => (string) $o->pays, 'chemin' => self::chemin((int) $o->id, (string) $o->titre), 'le' => substr((string) $o->created_at, 0, 10)])->values()->all()), [], false);

        return $pays === null ? $l : array_values(array_filter($l, fn ($o) => $o['pays'] === $pays));
    }

    /** Dépôts que l'administrateur peut ouvrir au public ou retirer. @return list<array<string,mixed>> */
    public static function aDecider(): array
    {
        if (! DepotOffre::pret()) {
            return [];
        }

        return self::requete()->whereIn('d.statut', ['publie', 'page'])->orderByDesc('d.id')->limit(50)->get(self::COLONNES)->unique('id')
            ->map(fn ($o) => ['id' => (int) $o->id, 'titre' => $o->titre, 'employeur' => $o->employeur, 'lieu' => $o->lieu, 'pays' => $o->pays, 'extrait' => mb_substr((string) $o->description, 0, 1500),
                'lien' => (string) $o->lien_source, 'ouverte' => $o->statut_depot === 'page', 'chemin' => '/' . self::chemin((int) $o->id, (string) $o->titre)])->values()->all();
    }

    public static function decider(int $id, bool $ouvrir): bool
    {
        $fait = DepotOffre::pret() && self::requete()->where('o.id', $id)->where('d.statut', $ouvrir ? 'publie' : 'page')->exists()
            && DB::table('depots_offres')->where('offre_id', $id)->where('statut', $ouvrir ? 'publie' : 'page')->update(['statut' => $ouvrir ? 'page' : 'publie']) > 0;
        Cache::forget('seo.offres.publiques');

        return $fait;
    }

    /** Le recruteur a trouvé : l'offre disparaît tout de suite de la recherche et sa page n'existe plus. */
    public static function retirer(object $depot): bool
    {
        $fait = DB::table('job_offers')->where('id', $depot->offre_id)->where('canal', 'depot')->whereIn('statut', ['actif', 'a_verifier'])->update(['statut' => 'expire', 'updated_at' => now()]) > 0;
        Cache::forget('seo.offres.publiques');

        return $fait;
    }

    /** @return array{titre:string,desc:string} */
    public static function entete(object $o, string $site): array
    {
        $ou = $o->ville ?: JobSearchEngine::countryName((string) $o->pays);
        $debut = trim((string) preg_replace('/\s+/u', ' ', $o->texte));

        return ['titre' => Str::limit($o->titre . ', ' . $ou, 58, '…') . " – $site", 'desc' => Str::limit((str_starts_with(mb_strtolower($debut), mb_strtolower((string) $o->employeur)) ? '' : $o->employeur . ' recrute ' . ($o->ville ? 'à ' . $o->ville : PaysEmploi::ou((string) $o->pays)) . ' : ') . $debut, 160, '…')];
    }

    /** Offre au sens de Google Emploi : seulement ce que la page montre. @return array<string,mixed> */
    public static function donnees(object $o, string $url, string $site): array
    {
        $contrat = ['Stage' => 'INTERN', 'CDD' => 'TEMPORARY', 'Freelance' => 'CONTRACTOR', 'Consultance' => 'CONTRACTOR'][$o->type_contrat] ?? null;
        $html = implode('', array_map(fn ($p) => '<p>' . nl2br(htmlspecialchars(trim($p), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false) . '</p>', preg_split('/\n{2,}/', $o->texte) ?: []));

        return array_filter(['@type' => 'JobPosting', 'title' => (string) $o->titre, 'description' => $html, 'identifier' => ['@type' => 'PropertyValue', 'name' => $site, 'value' => (string) $o->id],
            'datePosted' => substr((string) $o->created_at, 0, 10), 'validThrough' => ($o->date_limite ? substr((string) $o->date_limite, 0, 10) . 'T23:59:59' : str_replace(' ', 'T', substr((string) $o->expire_le, 0, 19))) . '+00:00', 'employmentType' => $contrat,
            'hiringOrganization' => ['@type' => 'Organization', 'name' => (string) $o->employeur], 'url' => $url,
            'jobLocation' => ['@type' => 'Place', 'address' => array_filter(['@type' => 'PostalAddress', 'addressLocality' => (string) $o->ville, 'addressCountry' => (string) $o->pays])]]);
    }
}
