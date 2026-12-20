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
 *  - CV et portfolio : les vrais modèles, affichés avec leurs données fictives publiques (/modeles/cv/apercu/…, /template/…/demo).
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
            return Cache::remember('accueil.demos.offres.v4', self::CACHE, static fn (): array => self::calculerOffres());
        } catch (\Throwable $e) {
            try { return self::calculerOffres(); } catch (\Throwable $e2) { return ['total' => 0, 'cas' => [], 'metiers' => []]; }
        }
    }

    /** @return list<array{slug:string,nom:string,url:string}> modèles de CV actifs, dans l'ordre de la vitrine */
    public static function modelesCv(int $n = 3): array
    {
        return self::memo('accueil.demos.cv.v1', static function () use ($n): array {
            return DB::table('cv_templates')->where('is_active', 1)->orderBy('id')->limit($n)->get(['slug', 'nom'])
                ->map(static fn ($t): array => ['slug' => (string) $t->slug, 'nom' => (string) $t->nom, 'url' => BASE_PATH . '/modeles/cv/apercu/' . rawurlencode((string) $t->slug)])
                ->all();
        });
    }

    /** @return list<array{slug:string,nom:string,url:string}> modèles de portfolio actifs */
    public static function modelesPortfolio(int $n = 3): array
    {
        return self::memo('accueil.demos.pf.v1', static function () use ($n): array {
            $q = DB::table('templates');
            if (\Illuminate\Support\Facades\Schema::hasColumn('templates', 'is_active')) { $q->where('is_active', 1); }
            return $q->orderBy('nom')->limit($n)->get(['nom', 'file_path'])
                ->map(static function ($t): array {
                    $slug = basename((string) $t->file_path, '.php') ?: 'marron';
                    return ['slug' => $slug, 'nom' => (string) $t->nom, 'url' => BASE_PATH . '/template/' . rawurlencode($slug) . '/demo'];
                })->all();
        });
    }

    /** Mise en cache tolérante : sans cache ou sans table, la démonstration se contente de ce qu'elle a. */
    private static function memo(string $cle, callable $calcul): array
    {
        try {
            return Cache::remember($cle, self::CACHE, $calcul);
        } catch (\Throwable $e) {
            try { return $calcul(); } catch (\Throwable $e2) { return []; }
        }
    }

    private static function calculerOffres(): array
    {
        $actives = static function () {
            return DB::table('job_offers')->where('statut', 'actif')->where(static function ($w): void {
                $w->where('date_limite', '>=', date('Y-m-d'))
                    ->orWhere(static function ($x): void {
                        $x->whereNull('date_limite')->whereRaw('COALESCE(date_publication, DATE(created_at)) >= ?', [JobSearchEngine::limiteActualite()]);
                    });
            });
        };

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
                if (count($trouve) < 2) { continue; }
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

    /** Une offre telle que la démonstration l'affiche (carte de la liste et fenêtre de détail). */
    private static function carte(array $j): array
    {
        $emp = trim((string) $j['employeur']);
        $texte = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($j['description'] ?? ''))) ?? '');
        if (preg_match(self::BRUIT, mb_substr($texte, 0, 300))) { $texte = ''; }
        $t = strtotime((string) ($j['date_publication'] ?: $j['created_at']));
        $d = $t ? (int) floor((time() - $t) / 86400) : -1;
        $hote = strtolower((string) parse_url((string) ($j['lien_source'] ?? ''), PHP_URL_HOST));
        $hote = preg_replace('/^(www|m|fr)\./', '', $hote) ?? '';
        $source = str_contains($hote, 'facebook') ? 'Facebook' : (str_contains($hote, 'linkedin') ? 'LinkedIn' : $hote);

        return [
            'titre' => (string) $j['titre'],
            'emp' => ($emp !== '' && preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/i', $emp) ? 'via ' : '') . $emp,
            'lieu' => (string) ($j['lieu'] ?? ''),
            'contrat' => (string) ($j['type_contrat'] ?? ''),
            'domaine' => (string) ($j['domaine'] ?? '') ?: JobSearchEngine::domainOf((string) $j['titre'], $texte),
            'source' => $source,
            'quand' => $d < 0 ? '' : ($d === 0 ? "aujourd'hui" : ($d === 1 ? 'hier' : ($d < 30 ? 'il y a ' . $d . ' jours' : date('d/m/Y', $t)))),
            'extrait' => mb_strlen($texte) > 230 ? rtrim(mb_substr($texte, 0, 230)) . '…' : $texte,
            'texte' => mb_strlen($texte) > 1600 ? rtrim(mb_substr($texte, 0, 1600)) . '…' : $texte,
        ];
    }
}
