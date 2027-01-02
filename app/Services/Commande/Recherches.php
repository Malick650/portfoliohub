<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Services\Opportunites\Chercheurs\Registre;
use Illuminate\Support\Facades\DB;

/** Qualité de la recherche d'offres (D-163) : ce que les gens obtiennent, réseau par réseau, et le travail de la tâche planifiée. Lecture seule. */
final class Recherches
{
    /** @return array<string,mixed> */
    public static function lire(int $du, int $au): array
    {
        [$a, $b] = [date('Y-m-d H:i:s', $du), date('Y-m-d H:i:s', $au)];
        $h = DB::table('recherches_historique')->where('created_at', '>=', $a)->where('created_at', '<', $b)->orderBy('id')->limit(20000)->get(['user_id', 'requete', 'requete_norm', 'pays', 'service', 'nb_resultats', 'clics', 'created_at']);
        $avec = $h->whereNotNull('nb_resultats');
        // même recherche relancée dans la journée : la personne n'a pas trouvé son compte
        $vues = $sujets = [];
        $relances = 0;
        foreach ($h as $x) {
            $k = $x->user_id . '|' . $x->requete_norm . '|' . $x->pays . '|' . $x->service;
            $t = (int) strtotime((string) $x->created_at);
            $encore = isset($vues[$k]) && $t - $vues[$k] < 86400;
            $relances += $encore ? 1 : 0;
            $vues[$k] = $t;
            $s = $x->requete_norm . '|' . $x->pays;
            $sujets[$s] ??= ['nom' => (trim((string) $x->requete) !== '' ? (string) $x->requete : 'Tous métiers') . ', ' . ($x->pays === 'ALL' ? 'tous pays' : $x->pays), 'nb' => 0, 'vides' => 0, 'relances' => 0];
            $sujets[$s]['nb']++;
            $sujets[$s]['relances'] += $encore ? 1 : 0;
            $sujets[$s]['vides'] += $x->nb_resultats !== null && (int) $x->nb_resultats === 0 ? 1 : 0;
        }
        $faibles = array_values(array_filter($sujets, fn ($x) => $x['vides'] + $x['relances'] > 0));
        usort($faibles, fn ($x, $y) => ($y['vides'] * 2 + $y['relances']) <=> ($x['vides'] * 2 + $x['relances']));

        $ch = DB::table('chasses')->where('created_at', '>=', $a)->where('created_at', '<', $b)->orderByDesc('id')->limit(5000)->get(['id', 'user_id', 'statut', 'offres_trouvees', 'offres_nouvelles', 'debut_le', 'fin_le', 'requete', 'pays', 'motif_fin', 'created_at']);
        $bilan = static function ($l): array {
            $d = $l->filter(fn ($x) => $x->debut_le && $x->fin_le)->map(fn ($x) => max(0, strtotime((string) $x->fin_le) - strtotime((string) $x->debut_le)))->sort()->values();

            return ['nb' => $l->count(), 'offres' => (int) $l->sum('offres_trouvees'), 'nouvelles' => (int) $l->sum('offres_nouvelles'), 'vides' => $l->filter(fn ($x) => $x->fin_le && (int) $x->offres_trouvees === 0)->count(),
                'inacheves' => $l->filter(fn ($x) => ! $x->fin_le && strtotime((string) $x->created_at) < time() - 900)->count(), 'duree' => $d->isEmpty() ? null : (int) $d[intdiv($d->count(), 2)]];
        };
        $nb = max(1, $ch->filter(fn ($x) => (bool) $x->fin_le)->count());
        $reseaux = DB::table('chasse_offres as o')->join('chasses as c', 'c.id', '=', 'o.chasse_id')->where('c.created_at', '>=', $a)->where('c.created_at', '<', $b)
            ->groupBy('o.chercheur')->selectRaw('o.chercheur, COUNT(*) n, SUM(CASE WHEN o.nouvelle = 1 THEN 1 ELSE 0 END) nv, COUNT(DISTINCT o.chasse_id) utiles')->orderByRaw('COUNT(*) DESC')->get()->keyBy('chercheur');
        $connus = DB::table('stats_chercheurs')->groupBy('chercheur')->selectRaw('chercheur, SUM(appels) appels, SUM(resultats) resultats, SUM(offres_valides) valides, MAX(maj_le) maj')->get()->keyBy('chercheur');

        return ['recherches' => ['nb' => $h->count(), 'personnes' => $h->pluck('user_id')->filter()->unique()->count(), 'moyenne' => $avec->isEmpty() ? null : round((float) $avec->avg('nb_resultats'), 1),
            'vides' => $avec->filter(fn ($x) => (int) $x->nb_resultats === 0)->count(), 'mesurees' => $avec->count(), 'relances' => $relances, 'ouvertes' => $h->filter(fn ($x) => (int) $x->clics > 0)->count()],
            'site' => $bilan($ch->whereNotNull('user_id')), 'cron' => $bilan($ch->whereNull('user_id')),
            'reseaux' => $connus->keys()->merge($reseaux->keys())->unique()->map(fn ($k) => ['nom' => Registre::libelle((string) $k), 'nb' => (int) ($reseaux[$k]->n ?? 0), 'nouvelles' => (int) ($reseaux[$k]->nv ?? 0),
                'utile' => (int) round(100 * (int) ($reseaux[$k]->utiles ?? 0) / $nb), 'appels' => (int) ($connus[$k]->appels ?? 0), 'valides' => (int) ($connus[$k]->valides ?? 0)])->sortByDesc('nb')->values()->all(),
            'faibles' => array_slice($faibles, 0, 15),
            'derniers' => $ch->whereNull('user_id')->take(15)->map(fn ($x) => ['quoi' => (trim((string) $x->requete) ?: 'Veille') . ', ' . $x->pays, 'quand' => Outils::ilya((string) $x->created_at), 'offres' => (int) $x->offres_trouvees, 'nouvelles' => (int) $x->offres_nouvelles, 'fin' => $x->fin_le ? '' : (string) $x->statut])->values()->all()];
    }
}
