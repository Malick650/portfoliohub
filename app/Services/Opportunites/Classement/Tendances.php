<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Classement;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Métiers qui recrutent et métiers qui montent (spécification § 10 ter, correction du 19/12/2026), sans appel externe.
 *
 * Par pays et par intitulé, calculé par opportunites:apprendre :
 *   offres_7j = offres valides nouvelles des 7 derniers jours ; moyenne_4s = moyenne hebdomadaire des 4 semaines précédentes ;
 *   croissance = (offres_7j + 1) / (moyenne_4s + 1) ; score = min(1, max(0, (croissance − 1) / 2)) si offres_7j ≥ 5, sinon 0 ;
 *   demande_non_servie = recherches_7j / (offres actives + 1). « En hausse » : score ≥ 0,5.
 */
final class Tendances
{
    public static function pret(): bool
    {
        return Intitules::pret() && Schema::hasTable('tendances') && Schema::hasColumn('job_offers', 'intitule_id');
    }

    public static function semaine(): string
    {
        return date('o-\WW');
    }

    /** Recalcule la semaine en cours pour tous les pays qui ont des offres classées. Renvoie le nombre de lignes écrites. */
    public static function calculer(): int
    {
        if (! self::pret()) {
            return 0;
        }
        $j7 = now()->subDays(7);
        $j35 = now()->subDays(35);
        $recent = DB::table('job_offers')->whereNotNull('intitule_id')->whereNotNull('pays')->where('created_at', '>=', $j7)
            ->whereIn('statut', ['actif', 'expire'])->selectRaw('pays, intitule_id, COUNT(*) as n')->groupBy('pays', 'intitule_id')->get();
        $avant = DB::table('job_offers')->whereNotNull('intitule_id')->whereNotNull('pays')->where('created_at', '>=', $j35)->where('created_at', '<', $j7)
            ->selectRaw('pays, intitule_id, COUNT(*) as n')->groupBy('pays', 'intitule_id')->get()->keyBy(fn ($r) => $r->pays . '|' . $r->intitule_id);
        $actives = DB::table('job_offers')->whereNotNull('intitule_id')->whereNotNull('pays')->where('statut', 'actif')
            ->selectRaw('pays, intitule_id, COUNT(*) as n')->groupBy('pays', 'intitule_id')->get()->keyBy(fn ($r) => $r->pays . '|' . $r->intitule_id);
        // recherches des 7 derniers jours rattachées à un intitulé (la phrase tapée passe par le même référentiel)
        $recherches = [];
        if (Schema::hasTable('recherches_historique')) {
            foreach (DB::table('recherches_historique')->where('created_at', '>=', $j7)->selectRaw('requete, pays, COUNT(*) as n')->groupBy('requete', 'pays')->limit(2000)->get() as $r) {
                if (($id = Intitules::trouver((string) $r->requete)) !== null) {
                    $k = $r->pays . '|' . $id;
                    $recherches[$k] = ($recherches[$k] ?? 0) + (int) $r->n;
                }
            }
        }
        $cles = [];
        foreach ($recent as $r) {
            $cles[$r->pays . '|' . $r->intitule_id] = (int) $r->n;
        }
        foreach (array_keys($recherches + $actives->all()) as $k) {
            $cles[$k] ??= 0;
        }
        $semaine = self::semaine();
        $n = 0;
        foreach ($cles as $k => $offres7) {
            [$pays, $id] = explode('|', (string) $k);
            if (! preg_match('/^[A-Z]{2}$/', $pays)) {
                continue;
            }
            $moy = (int) ($avant[$k]->n ?? 0) / 4;
            $croissance = ($offres7 + 1) / ($moy + 1);
            $score = $offres7 >= 5 ? min(1, max(0, ($croissance - 1) / 2)) : 0;
            $act = (int) ($actives[$k]->n ?? 0);
            $rech = (int) ($recherches[$k] ?? 0);
            DB::table('tendances')->updateOrInsert(['pays' => $pays, 'intitule_id' => (int) $id, 'semaine' => $semaine],
                ['offres' => $offres7, 'actives' => $act, 'recherches' => $rech, 'score' => round($score, 3),
                    'demande_non_servie' => round($rech / ($act + 1), 3), 'calcule_le' => now()]);
            $n++;
        }

        return $n;
    }

    /**
     * « Métiers qui recrutent le plus en ce moment » dans un pays : intitulés aux offres actives les plus nombreuses,
     * avec le signe « en hausse ». Lit la base seulement (cache 10 minutes).
     *
     * @return list<array{intitule:string, offres:int, en_hausse:bool}>
     */
    public static function quiRecrutent(string $pays, int $max = 5): array
    {
        if (! self::pret() || ! preg_match('/^[A-Z]{2}$/', $pays)) {
            return [];
        }

        return Cache::remember('opp:tendances:' . $pays . ':' . $max, 600, function () use ($pays, $max) {
            $scores = DB::table('tendances')->where(['pays' => $pays, 'semaine' => self::semaine()])->pluck('score', 'intitule_id')->all();
            $rows = DB::table('job_offers as o')->join('intitules as i', 'i.id', '=', 'o.intitule_id')->where('o.pays', $pays)->where('o.statut', 'actif')
                ->where('i.statut', '!=', 'rejete')->where('i.code', '!=', 'stagiaire')
                ->selectRaw('i.id, i.libelle, COUNT(*) as n')->groupBy('i.id', 'i.libelle')->orderByDesc('n')->limit($max)->get();

            return $rows->map(fn ($r) => ['intitule' => (string) $r->libelle, 'offres' => (int) $r->n, 'en_hausse' => (float) ($scores[$r->id] ?? 0) >= 0.5])->all();
        });
    }

    /** Intitulés en hausse d'un pays (id => score), pour le petit poids du classement personnel. */
    public static function enHausse(string $pays): array
    {
        if (! self::pret()) {
            return [];
        }

        return DB::table('tendances')->where(['pays' => $pays, 'semaine' => self::semaine()])->where('score', '>=', 0.5)->pluck('score', 'intitule_id')
            ->map(fn ($s) => (float) $s)->all();
    }

    /** Tableau de bord : intitulés en hausse et demandes non servies, tous pays. @return array{hausse:list, non_servies:list} */
    public static function pourAdministration(): array
    {
        if (! self::pret()) {
            return ['hausse' => [], 'non_servies' => []];
        }
        $base = fn () => DB::table('tendances as t')->join('intitules as i', 'i.id', '=', 't.intitule_id')->where('t.semaine', self::semaine())
            ->select('t.pays', 'i.libelle', 't.offres', 't.actives', 't.recherches', 't.score', 't.demande_non_servie');

        return ['hausse' => $base()->where('t.score', '>=', 0.5)->orderByDesc('t.score')->limit(15)->get()->all(),
            'non_servies' => $base()->where('t.recherches', '>=', 3)->orderByDesc('t.demande_non_servie')->limit(15)->get()->all()];
    }
}
