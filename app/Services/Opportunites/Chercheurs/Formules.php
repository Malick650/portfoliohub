<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Services\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Formules : modèles de requêtes avec des repères ({metier}, {pays_nom}…) remplacés au moment de la chasse.
 * Les formules de base (§ 7.0 à 7.6) sont semées une fois (origine = 'base') ; elles ne sont jamais supprimées,
 * seulement désactivées si elles ne rapportent rien (§ 11).
 */
final class Formules
{
    /** [chercheur, service, code, modele, exploration] */
    public const BASE = [
        ['google_jobs', 'emploi', 'GJ1', '{metier_or}', false],
        ['google_jobs', 'stage', 'GJ1', 'stage {metier}', false],
        ['google_jobs', 'stage', 'GJ2', 'internship {metier}', true],

        ['facebook', 'emploi', 'F1', 'site:facebook.com/groups ({declencheurs_or}) "{pays_nom}" {metier}', false],
        ['facebook', 'emploi', 'F2', 'site:facebook.com ({declencheurs_or}) "{ville_ou_pays}" {metier}', false],
        ['facebook', 'emploi', 'F3', '({groupes_or}) {metier}', false],
        ['facebook', 'stage', 'F3', '({groupes_or}) (stage OR stagiaire) {metier}', false],
        ['facebook', 'emploi', 'F4', 'site:facebook.com ({declencheurs_or}) "{pays_nom}" ({synonymes_or})', false],
        ['facebook', 'emploi', 'F5', 'site:facebook.com/groups ({declencheurs_or}) "{pays_nom}"', true],
        ['facebook', 'stage', 'FS1', 'site:facebook.com/groups ("offre de stage" OR "stagiaire" OR "stage professionnel") "{pays_nom}" {metier}', false],
        ['facebook', 'bourse', 'FB1', 'site:facebook.com ("bourse d\'études" OR "appel à candidatures" OR "entièrement financée") "{pays_nom}" {metier}', false],

        ['linkedin', 'emploi', 'L1', 'site:linkedin.com/jobs/view "{ville_ou_pays}" {metier}', false],
        ['linkedin', 'emploi', 'L2', 'site:linkedin.com/posts ({declencheurs_or} OR "#recrutement" OR "#emploi") "{pays_nom}" {metier}', false],
        ['linkedin', 'emploi', 'L3', 'site:linkedin.com/posts ("we\'re hiring" OR "#hiring") "{pays_nom_en}" {metier}', true],
        ['linkedin', 'emploi', 'L4', 'site:linkedin.com/company "{pays_nom}" {famille} (careers OR recrutement OR carrières)', true],
        ['linkedin', 'stage', 'LS1', 'site:linkedin.com/jobs/view (stage OR internship OR stagiaire) "{ville_ou_pays}" {metier}', false],
        ['linkedin', 'bourse', 'LB1', 'site:linkedin.com/posts ("fully funded" OR scholarship OR fellowship) ("{pays_nom_en}" OR Africa) {metier}', false],

        ['telegram', 'emploi', 'TG1', 'site:t.me ({declencheurs_or}) "{pays_nom}" {metier}', true],
        ['telegram', 'stage', 'TG1', 'site:t.me (stage OR stagiaire) "{pays_nom}" {metier}', true],
        ['telegram', 'bourse', 'TG1', 'site:t.me (bourse OR scholarship) ("{pays_nom}" OR Afrique)', true],

        ['x', 'emploi', 'X1', '(site:x.com OR site:twitter.com) ({declencheurs_or}) "{pays_nom}" {metier}', true],
        ['instagram', 'emploi', 'I1', 'site:instagram.com ({declencheurs_or}) "{pays_nom}" {metier}', true],
        ['tiktok', 'emploi', 'T1', 'site:tiktok.com ({declencheurs_or}) "{pays_nom}" {metier}', true],

        ['sites_web', 'emploi', 'S1', '({site_or}) {metier} {ville_ou_pays}', false],
        ['sites_web', 'emploi', 'S1C', '({site_or}) {metier} {ville_ou_pays}', true],
        ['sites_web', 'stage', 'S1C', '({site_or}) stage {metier}', true],
        ['sites_web', 'bourse', 'S1C', '({site_or}) bourse {metier}', true],
        ['sites_web', 'emploi', 'S2', '{metier} ({declencheurs_or}) "{pays_nom}" {exclusions}', true],
        ['sites_web', 'stage', 'S1', '({site_or}) stage {metier}', false],
        ['sites_web', 'stage', 'S2', '{metier} ("offre de stage" OR "stage académique") "{pays_nom}" {exclusions}', true],
        ['sites_web', 'bourse', 'S2', '("appel à candidatures" OR "bourse") {metier} "ressortissants" "{pays_nom}" {exclusions}', true],
        ['sites_web', 'bourse', 'S3', '("appel à candidatures" OR "call for applications") {metier} {annee}', false],
    ];

    private static bool $semees = false;

    /** Sème les formules de base (idempotent). */
    public static function semer(): void
    {
        if (self::$semees || ! Schema::hasTable('formules')) {
            return;
        }
        $rows = [];
        foreach (self::BASE as [$ch, $sv, $code, $modele, $explo]) {
            $rows[] = ['code' => $code, 'chercheur' => $ch, 'service' => $sv, 'pays' => '*', 'modele' => $modele, 'exploration' => $explo,
                'origine' => 'base', 'actif' => true, 'created_at' => now()];
        }
        DB::table('formules')->insertOrIgnore($rows);
        self::$semees = true;
    }

    public static function oublier(): void
    {
        self::$semees = false;
    }

    /** Mots français écrits dans les formules, remplacés hors des pays francophones (D-086). */
    private static function localiser(string $modele, string $langue): string
    {
        if ($langue === 'fr') {
            return $modele;
        }
        $stage = ['de' => 'Praktikum', 'es' => 'prácticas', 'pt' => 'estágio', 'it' => 'tirocinio', 'nl' => 'stage'][$langue] ?? 'internship';
        $bourse = ['de' => 'Stipendium', 'es' => 'beca', 'pt' => 'bolsa', 'it' => 'borsa di studio', 'nl' => 'studiebeurs'][$langue] ?? 'scholarship';

        return strtr($modele, [
            '("offre de stage" OR "stagiaire" OR "stage professionnel")' => '({declencheurs_or})',
            '("offre de stage" OR "stage académique")' => '({declencheurs_or})',
            '(stage OR stagiaire)' => '({declencheurs_or})',
            '(stage OR internship OR stagiaire)' => '(internship OR ' . $stage . ')',
            '("bourse d\'études" OR "appel à candidatures" OR "entièrement financée")' => '({declencheurs_or})',
            '("appel à candidatures" OR "bourse") {metier} "ressortissants"' => '({declencheurs_or}) {metier}',
            '(bourse OR scholarship) ("{pays_nom}" OR Afrique)' => '(' . $bourse . ' OR scholarship) "{pays_nom}"',
            '"#recrutement" OR "#emploi"' => '"#hiring" OR "#jobs"',
            '(careers OR recrutement OR carrières)' => 'careers',
            ' stage {metier}' => ' ' . $stage . ' {metier}',
            ' bourse {metier}' => ' ' . $bourse . ' {metier}',
        ] + ($modele === 'stage {metier}' ? ['stage {metier}' => $stage . ' {metier}'] : []));
    }

    /** Remplace les repères ; null si un repère obligatoire n'a pas de valeur (ex. {site_or} sans site connu). */
    public static function remplir(string $modele, Contexte $c, Service $s, array $sitesConnus = []): ?string
    {
        $syn = $c->synonymesDuPalier();
        $metier = trim($c->metierLocal);
        $modele = self::localiser($modele, $c->langue);
        $metierOr = $metier === '' ? '' : ($syn ? '("' . $metier . '" OR "' . implode('" OR "', $syn) . '")' : $metier);
        if (str_contains($modele, '{synonymes_or}') && $syn === []) {
            return null;
        }
        if (str_contains($modele, '{site_or}') && $sitesConnus === []) {
            return null;
        }
        // découverte : 8 sources connues au plus et les 4 premiers agrégateurs (requête sous la limite de 32 mots de Google)
        $exclus = array_values(array_unique(array_merge(array_slice($sitesConnus, 0, 8), array_slice((array) Reglages::get('agregateurs', []), 0, 4))));
        $ville = $c->villeDuPalier();
        $q = strtr($modele, [
            '{declencheurs_or}' => \App\Services\Opportunites\Apprentissage\Declencheurs::or($s, $c),
            '{pays_nom}' => Pays::nomLocal($c->pays, $c->langue),
            '{pays_nom_en}' => Pays::localisation($c->pays),
            '{ville_ou_pays}' => $ville !== '' ? $ville : Pays::nomLocal($c->pays, $c->langue),
            '{metier_or}' => $metierOr !== '' ? $metierOr : $s->libelle(),
            '{metier}' => $metierOr,
            '{synonymes_or}' => '"' . implode('" OR "', $syn) . '"',
            '{famille}' => $c->famille !== '' ? str_replace('_', ' ', $c->famille) : $metier,
            '{site_or}' => implode(' OR ', array_map(fn ($d) => 'site:' . $d, array_slice($sitesConnus, 0, 6))),
            '{exclusions}' => implode(' ', array_map(fn ($d) => '-site:' . $d, $exclus)),
            '{annee}' => date('Y') . ' OR ' . (date('Y') + 1),
        ]);
        $q = trim((string) preg_replace('/\s+/', ' ', $q));

        return $q !== '' ? $q : null;
    }
}
