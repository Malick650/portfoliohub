<?php

namespace App\Services\Accueil;

use App\Services\Jobs\Categories\Categories;
use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Pays;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Données des démonstrations de la page d'accueil (D-057).
 *
 * Les démonstrations sont jouées dans la page (aucune vidéo) :
 *  - offres d'emploi : trois recherches tirées des VRAIES offres en base (un métier courant par pays, le Bénin d'abord) ;
 *  - CV, portfolio et lettre : voir App\Services\Accueil\Ecrans (vrais écrans isolés, D-058).
 * Tout est mis en cache : la page s'affiche sans attendre la base.
 */
final class Demonstrations
{
    /** Durée du cache (secondes). */
    private const CACHE = 1800;

    /** Métiers essayés dans l'ordre : motif (expression régulière sur l'intitulé) => libellé tapé dans la démonstration. */
    private const METIERS = [
        'vend' => 'Vendeuse en boutique',
        'commercia' => 'Commercial',
        'compta' => 'Comptable',
        'caiss' => 'Caissière',
        'chauffeur' => 'Chauffeur',
        'secr[ée]taire' => 'Secrétaire',
        'assistant' => 'Assistante',
        'd[ée]veloppeu' => 'Développeur',
        'enseign' => 'Enseignant',
        'infirmi' => 'Infirmier',
        'logisti' => 'Logistique',
        'marketing' => 'Marketing',
        'ing[ée]nieu' => 'Ingénieur',
        'technicien' => 'Technicien',
        'stag' => 'Stage',
        'gestionnaire' => 'Gestionnaire',
        'responsable' => 'Responsable',
    ];

    /** Texte ramassé sur une page (menus, boutons) : on ne l'affiche pas. */
    private const BRUIT = '/(Retour aux|Sauvegarder cette|Partager l|Se connecter|cookies|Mot de passe)/iu';

    /**
     * Offres de la démonstration.
     *
     * @return array{total:int, cas:list<array{q:string,pays:string,paysNom:string,total:int,offres:list<array<string,mixed>>}>, metiers:list<array{0:string,1:int}>}
     */
    public static function offres(): array
    {
        try {
            return Cache::remember('accueil.demos.offres.v7', self::CACHE, static fn (): array => self::calculerOffres());
        } catch (\Throwable $e) {
            try { return self::calculerOffres(); } catch (\Throwable $e2) { return ['total' => 0, 'cas' => [], 'metiers' => []]; }
        }
    }

    /** Offres encore ouvertes, tous pays. */
    public static function actives(): \Illuminate\Database\Query\Builder
    {
        return DB::table('job_offers')->where('statut', 'actif')->where(static function ($w): void {
            $w->where('date_limite', '>=', date('Y-m-d'))
                ->orWhere(static function ($x): void {
                    $x->whereNull('date_limite')->whereRaw('COALESCE(date_publication, DATE(created_at)) >= ?', [JobSearchEngine::limiteActualite()]);
                });
        });
    }

    /** Dernières vraies offres d'un pays, sans doublon de titre. @return list<array<string,mixed>> */
    public static function recentes(string $pays, int $combien): array
    {
        $vus = [];
        $liste = [];
        foreach (self::actives()->where('pays', $pays)->orderByRaw('COALESCE(date_publication, DATE(created_at)) DESC')->orderByDesc('id')->limit($combien * 6)
            ->get(['id', 'titre', 'employeur', 'lieu', 'type_contrat', 'domaine', 'description', 'lien_source', 'date_publication', 'created_at', 'categorie']) as $o) {
            $j = (array) $o;
            $cat = (string) ($j['categorie'] ?? '') ?: Categories::classer((string) $j['titre'], (string) ($j['type_contrat'] ?? ''));
            $cle = mb_strtolower(trim((string) $j['titre']));
            if (isset($vus[$cle]) || ! JobSearchEngine::clearlyAnOffer((string) $j['titre'], (string) ($j['type_contrat'] ?? ''), $cat)) { continue; }
            $vus[$cle] = true;
            $liste[] = self::carte($j);
            if (count($liste) === $combien) { break; }
        }

        return $liste;
    }

    private static function calculerOffres(): array
    {
        $actives = static fn () => self::actives();

        $total = (int) $actives()->count();
        $pays = $actives()->whereNotNull('pays')->where('pays', '<>', '')
            ->selectRaw('pays, COUNT(*) AS n')->groupBy('pays')->orderByRaw("CASE WHEN pays = 'BJ' THEN 0 ELSE 1 END")->orderByDesc('n')->limit(8)->get();

        $pris = [];
        $paysPris = [];
        $cas = [];
        $metiers = [];
        foreach ($pays as $p) {
            $offres = $actives()->where('pays', $p->pays)
                ->orderByRaw('COALESCE(date_publication, DATE(created_at)) DESC')->orderByDesc('id')->limit(250)
                ->get(['id', 'titre', 'employeur', 'lieu', 'type_contrat', 'domaine', 'description', 'lien_source', 'date_publication', 'created_at', 'categorie'])
                ->map(static fn ($o): array => (array) $o)
                ->filter(static function (array $j): bool {
                    $cat = (string) ($j['categorie'] ?? '') ?: Categories::classer((string) $j['titre'], (string) ($j['type_contrat'] ?? ''));
                    return JobSearchEngine::clearlyAnOffer((string) $j['titre'], (string) ($j['type_contrat'] ?? ''), $cat);
                })->values()->all();

            foreach (self::METIERS as $motif => $libelle) {
                $trouve = array_values(array_filter($offres, static fn (array $j): bool => (bool) preg_match('/' . $motif . '/iu', (string) $j['titre'])));
                if (count($trouve) < 3) { continue; }
                // les offres qui ont un texte d'abord : c'est l'une d'elles que la démonstration ouvre
                usort($trouve, static fn (array $x, array $y): int => (int) (mb_strlen(self::texte($y)) > 80) <=> (int) (mb_strlen(self::texte($x)) > 80));
                $metiers[$libelle] = ($metiers[$libelle] ?? 0) + count($trouve);
                if (isset($pris[$libelle]) || isset($paysPris[$p->pays]) || count($cas) === 3) { continue; }   // un pays et un métier différents par recherche
                $pris[$libelle] = true;
                $paysPris[$p->pays] = true;
                $cas[] = [
                    'q' => $libelle,
                    'pays' => (string) $p->pays,
                    'paysNom' => Pays::nom((string) $p->pays),
                    'total' => count($trouve),
                    'offres' => array_map([self::class, 'carte'], array_slice($trouve, 0, 5)),
                ];
            }
        }
        arsort($metiers);
        $liste = [];
        foreach (array_slice($metiers, 0, 4, true) as $l => $n) { $liste[] = [$l, $n]; }

        return ['total' => $total, 'cas' => $cas, 'metiers' => $liste];
    }

    /** Texte de l'offre, sans balises ; vide quand c'est du texte ramassé sur une page (menus, boutons). */
    private static function texte(array $j): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($j['description'] ?? ''))) ?? '');

        return preg_match(self::BRUIT, mb_substr($t, 0, 300)) ? '' : $t;
    }

    /** Une offre au format de la vraie page des offres (carte de la liste et fenêtre de détail, voir user_offres_emploi.php). */
    /** Nom d'employeur à montrer : les mentions passe-partout des sites d'annonces ne sont pas un employeur. */
    public static function employeur(string $v): string
    {
        $v = trim($v);

        return preg_match('/^(du même annonceur|non (spécifié|précisé|renseigné)e?|confidentiel|anonyme|n\/?a|-+)$/iu', $v) === 1 ? '' : $v;
    }

    private static function carte(array $j): array
    {
        $emp = self::employeur((string) $j['employeur']);
        $texte = self::texte($j);
        $t = strtotime((string) ($j['date_publication'] ?: $j['created_at']));
        $d = $t ? (int) floor((time() - $t) / 86400) : -1;
        $hote = strtolower((string) parse_url((string) ($j['lien_source'] ?? ''), PHP_URL_HOST));
        $hote = preg_replace('/^(www|m|fr)\./', '', $hote) ?? '';
        $source = str_contains($hote, 'facebook') ? 'Facebook' : (str_contains($hote, 'linkedin') ? 'LinkedIn' : $hote);

        return [
            'titre' => (string) $j['titre'],
            'employeur' => $emp,
            'lieu' => (string) ($j['lieu'] ?? ''),
            'contrat' => (string) ($j['type_contrat'] ?? ''),
            'domaine' => (string) ($j['domaine'] ?? '') ?: JobSearchEngine::domainOf((string) $j['titre'], $texte),
            'reseau' => in_array($source, ['Facebook', 'LinkedIn'], true) ? $source : '',
            'source' => $source,
            'quand' => $d < 0 ? '' : ($d === 0 ? "aujourd'hui" : ($d === 1 ? 'hier' : ($d < 30 ? 'il y a ' . $d . ' jours' : date('d/m/Y', $t)))),
            'resume' => mb_substr($texte, 0, 255),
            'description' => mb_strlen($texte) > 1600 ? rtrim(mb_substr($texte, 0, 1600)) . '…' : $texte,
        ];
    }
}
