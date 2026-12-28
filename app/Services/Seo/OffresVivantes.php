<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Services\Accueil\Demonstrations;
use App\Services\Jobs\JobSearchEngine;
use Illuminate\Support\Facades\Cache;

/**
 * Ce que disent les offres ouvertes du moment (D-125) : villes et domaines qui recrutent dans un pays, annonces récentes d'un métier.
 * Une seule lecture de la base par heure pour toutes les pages. Des comptages réels, jamais une estimation.
 */
final class OffresVivantes
{
    /** clé du métier => expression cherchée dans l'intitulé normalisé (sans accents, en minuscules) */
    private const MOTIFS = [
        'comptable' => 'comptab', 'commercial' => 'commercia|sales|vente terrain', 'assistant-administratif' => 'assistant\w* (administrati|de direction|de gestion|polyvalent)|agent administratif',
        'infirmier' => 'infirmi', 'enseignant' => 'enseignant|professeur|instituteur|formateur|repetiteur', 'developpeur-web' => 'developpeu|developer|full ?stack|programmeur',
        'chauffeur' => 'chauffeur|conducteur|livreur|driver', 'vendeur' => 'vendeu|conseiller\w* (en vente|de vente|clientele)', 'serveur' => 'serveu', 'electricien' => 'electricien|electricit',
        'agent-de-securite' => 'agent\w* de securite|vigile|gardien', 'secretaire' => 'secretaire', 'caissier' => 'caissi', 'receptionniste' => 'receptionnist|hote\w* d ?accueil',
        'magasinier' => 'magasini|gestionnaire de stock', 'logisticien' => 'logisti|supply chain', 'ressources-humaines' => 'ressources humaines|\brh\b|human resources|charge\w* de recrutement',
        'ingenieur-genie-civil' => 'genie civil|ingenieur\w* (btp|travaux|civil)|conducteur\w* de travaux', 'macon' => '\bmacon', 'couturier' => 'couturi|tailleur|styliste', 'graphiste' => 'graphis|infographi|designer',
        'community-manager' => 'community|reseaux sociaux|social media', 'cuisinier' => 'cuisini|\bchef de cuisine|patissi', 'aide-soignant' => 'aide\w* soignant|auxiliaire de vie|garde malade',
        'technicien-de-maintenance' => 'maintenance|frigoriste|mecanicien', 'menuisier' => 'menuisi|ebenist', 'stage' => '\bstag', 'sans-experience' => 'sans experience|debutant',
    ];

    private const ORTHOGRAPHES = ['calavi' => 'abomey calavi', 'godomey' => 'abomey calavi', 'fidjrosse' => 'cotonou', 'akpakpa' => 'cotonou', 'cocody' => 'abidjan', 'marcory' => 'abidjan', 'yopougon' => 'abidjan', 'plateau' => 'abidjan'];

    /** @return array{pays:array<string,array<string,mixed>>,metiers:array<string,array<string,mixed>>} */
    public static function tout(): array
    {
        return (array) rescue(fn () => Cache::remember('seo.vivantes.v1', 3600, fn () => self::calculer()), ['pays' => [], 'metiers' => []], false);
    }

    /** @return array{total:int,stages:int,villes:array<string,int>,domaines:array<string,int>,metiers:array<string,int>}|null */
    public static function pays(string $code): ?array
    {
        return self::tout()['pays'][$code] ?? null;
    }

    /** @return array{total:int,offres:list<array<string,string>>} */
    public static function metier(string $cle): array
    {
        return self::tout()['metiers'][$cle] ?? ['total' => 0, 'offres' => []];
    }

    /** L'annonce parle-t-elle clairement d'un autre pays que celui où elle est rangée ? */
    public static function ailleurs(string $code, string $lieu): bool
    {
        $c = JobSearchEngine::resolveCountry($lieu);

        return $c !== null && $c !== $code;
    }

    /** Annonce présentable en public : un vrai intitulé, entier, d'un employeur de ce pays. Les autres restent dans la recherche. */
    public static function presentable(string $code, string $titre, string $employeur, string $lieu): bool
    {
        $t = self::norme($titre);
        if (self::ailleurs($code, $lieu) || str_word_count($t) < 1 || preg_match('/\b(s post|recrutements? en cours|voici les?|offres du jour|groupe d emploi|plusieurs structures|post de)\b/', $t) === 1) {
            return false;
        }
        // intitulé coupé par la source : « … responsable projet à », « … pourvoir dix (10 »
        if (preg_match('/ (a|de|du|des|la|le|les|un|une|et|en|au|aux|pour|dans|l|d|ses|partenaires evoluant)$/', $t) === 1 || substr_count($titre, '(') > substr_count($titre, ')')) {
            return false;
        }
        foreach (JobSearchEngine::COUNTRIES as $c => $nom) {   // « RH-GUINEE » rangé au Bénin
            if ($c !== $code && ($n = self::norme($nom)) !== '' && str_contains(' ' . self::norme($employeur) . ' ', " $n ")) {
                return false;
            }
        }

        return true;
    }

    private static function norme(string $v): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower(\Illuminate\Support\Str::ascii($v))));
    }

    /** @return array{pays:array<string,array<string,mixed>>,metiers:array<string,array<string,mixed>>} */
    private static function calculer(): array
    {
        $villes = [];
        foreach (PaysEmploi::villes() as $code => $liste) {
            foreach ($liste as $v) {
                $villes[$code][self::norme($v)] = $v;
            }
        }
        $pays = $metiers = [];
        $etrangers = [];
        $lignes = Demonstrations::actives()->whereIn('pays', array_keys($villes))->orderByRaw('COALESCE(date_publication, DATE(created_at)) DESC')->orderByDesc('id')
            ->limit(20000)->get(['titre', 'employeur', 'lieu', 'pays', 'type_contrat', 'categorie']);
        foreach ($lignes as $o) {
            $code = (string) $o->pays;
            $lieu = trim((string) $o->lieu);
            if ($lieu !== '' && ($etrangers[$code . $lieu] ??= self::ailleurs($code, $lieu))) {
                continue;
            }
            $titre = self::norme((string) $o->titre);
            $p = &$pays[$code];
            $p ??= ['total' => 0, 'stages' => 0, 'villes' => [], 'domaines' => [], 'metiers' => []];
            $p['total']++;
            $p['stages'] += preg_match('/\bstag/', $titre . ' ' . self::norme((string) $o->type_contrat)) === 1 ? 1 : 0;
            $l = ' ' . self::norme($lieu) . ' ';
            foreach (self::ORTHOGRAPHES as $quartier => $ville) {
                if (str_contains($l, " $quartier ") && isset($villes[$code][$ville])) {
                    $l = " $ville ";
                }
            }
            $ville = '';
            foreach ($villes[$code] as $n => $v) {
                if (str_contains($l, " $n ")) {
                    $ville = $v;
                    $p['villes'][$v] = ($p['villes'][$v] ?? 0) + 1;
                    break;
                }
            }
            if (($d = JobSearchEngine::domainOf((string) $o->titre)) !== 'Autres') {
                $p['domaines'][$d] = ($p['domaines'][$d] ?? 0) + 1;
            }
            foreach (self::MOTIFS as $cle => $re) {
                if (preg_match('/\b(' . $re . ')/', $titre) !== 1) {
                    continue;
                }
                $p['metiers'][$cle] = ($p['metiers'][$cle] ?? 0) + 1;
                $m = &$metiers[$cle];
                $m ??= ['total' => 0, 'offres' => [], 'vus' => []];
                $m['total']++;
                if (count($m['offres']) < 6 && ! isset($m['vus'][$titre]) && mb_strlen((string) $o->titre) <= 110 && self::presentable($code, (string) $o->titre, (string) $o->employeur, $lieu)) {
                    $m['vus'][$titre] = true;
                    $m['offres'][] = ['titre' => (string) $o->titre, 'employeur' => Demonstrations::employeur((string) $o->employeur), 'ville' => $ville, 'pays' => $code];
                }
                unset($m);
            }
            unset($p);
        }
        foreach ($pays as &$p) {
            foreach (['villes', 'domaines', 'metiers'] as $k) {
                arsort($p[$k]);
            }
        }
        unset($p);
        foreach ($metiers as &$m) {
            unset($m['vus']);
        }
        unset($m);

        return ['pays' => $pays, 'metiers' => $metiers];
    }
}
