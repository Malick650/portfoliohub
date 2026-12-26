<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Apprentissage;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Apprentissage sans appel externe (§ 11) :
 *  - par formule : succès / échecs (Thompson), rendement en moyenne mobile, désactivation si elle ne rapporte rien ;
 *  - par chercheur × pays × service : rendement qui guide le planificateur (ce qu'un utilisateur du Sénégal a fait trouver
 *    profite au suivant au Sénégal) ;
 *  - par source : voir Sources\Repertoire (table sources) et Sources\Recolte (sources observées), lot 2.
 */
final class Apprentissage
{
    /** Succès d'un appel = au moins une offre valide, nouvelle et notée 60 ou plus (§ 9.3). */
    public static function apresAppel(?int $formuleId, string $chercheur, string $pays, string $service, int $resultats, int $valides, int $bonnesNouvelles,
        int $nouvelles = 0, string $famille = ''): void
    {
        // une offre nouvelle mais moins bien notée (texte court d'un réseau) vaut une demi-réussite : le réseau n'est plus jugé « vide »
        $succes = $bonnesNouvelles > 0 ? 1.0 : ($nouvelles > 0 ? 0.5 : 0.0);
        $taux = $valides / max(1, $resultats);
        if ($formuleId) {
            $f = DB::table('formules')->where('id', $formuleId)->first(['rendement', 'offres_par_appel', 'utilisations', 'origine']);
            if ($f) {
                $rend = round(0.7 * (float) $f->rendement + 0.3 * $taux, 3);
                $opa = round(0.7 * (float) $f->offres_par_appel + 0.3 * $valides, 2);
                $util = (int) $f->utilisations + 1;
                DB::table('formules')->where('id', $formuleId)->update([
                    'utilisations' => $util, 'resultats' => DB::raw('resultats + ' . $resultats), 'offres_valides' => DB::raw('offres_valides + ' . $valides),
                    'succes' => DB::raw('succes + ' . $succes), 'echecs' => DB::raw('echecs + ' . (1 - $succes)),
                    'rendement' => $rend, 'offres_par_appel' => max(0.1, $opa), 'derniere_utilisation' => now(),
                    // sans résultat dans 3 pays différents : désactivée partout ; sinon seulement mise de côté dans le pays concerné (Planificateur)
                    'actif' => ! ($util >= 8 && $rend < 0.05 && self::paysSansResultat($formuleId) >= 3),
                ]);
                self::noterFormule($formuleId, $pays, '', $valides, $succes);
                if ($famille !== '') {
                    self::noterFormule($formuleId, $pays, $famille, $valides, $succes);
                }
            }
        }
        $w = ['chercheur' => $chercheur, 'pays' => $pays, 'service' => $service, 'famille' => ''];
        DB::table('stats_chercheurs')->insertOrIgnore($w + ['maj_le' => now()]);
        $st = DB::table('stats_chercheurs')->where($w)->first(['rendement']);
        DB::table('stats_chercheurs')->where($w)->update([
            'appels' => DB::raw('appels + 1'), 'resultats' => DB::raw('resultats + ' . $resultats), 'offres_valides' => DB::raw('offres_valides + ' . $valides),
            'succes' => DB::raw('succes + ' . $succes), 'echecs' => DB::raw('echecs + ' . (1 - $succes)),
            'rendement' => round(0.7 * (float) ($st->rendement ?? 0) + 0.3 * $succes, 3), 'maj_le' => now(),
        ]);
    }

    /** Mémoire par pays et par famille de métiers (D-085) : un échec en Allemagne ne pénalise plus le Togo. */
    private static function noterFormule(int $formuleId, string $pays, string $famille, int $valides, float $succes): void
    {
        if (! self::parPays()) {
            return;
        }
        $w = ['formule_id' => $formuleId, 'pays' => $pays, 'famille' => mb_substr($famille, 0, 40)];
        DB::table('formules_stats')->insertOrIgnore($w + ['maj_le' => now()]);
        DB::table('formules_stats')->where($w)->update(['appels' => DB::raw('appels + 1'), 'offres_valides' => DB::raw('offres_valides + ' . $valides),
            'succes' => DB::raw('succes + ' . $succes), 'echecs' => DB::raw('echecs + ' . (1 - $succes)),
            'offres_par_appel' => DB::raw('0.7 * offres_par_appel + ' . round(0.3 * $valides, 2)), 'maj_le' => now()]);
    }

    public static function parPays(): bool
    {
        return Schema::hasTable('formules_stats');
    }

    private static function paysSansResultat(int $formuleId): int
    {
        return self::parPays() ? DB::table('formules_stats')->where(['formule_id' => $formuleId, 'famille' => '', 'offres_valides' => 0])->where('appels', '>=', 2)->count() : 3;
    }

    /** Poids d'une action de l'utilisateur : [réussite, échec]. */
    private const RETOURS = ['clic' => [0.3, 0], 'sauvegarde' => [0.7, 0], 'candidature' => [1.5, 0], 'masque' => [0, 0.3], 'signale' => [0, 1.5]];

    /**
     * Ce que les gens font des offres apprend au moteur où chercher (D-085) : le réseau et la formule qui ont trouvé l'offre gagnent
     * quand elle est ouverte ou gardée, perdent quand elle est masquée ou signalée. Une fois par personne, offre et action.
     */
    public static function retour(int $userId, int $offreId, string $type): void
    {
        if (! isset(self::RETOURS[$type]) || ! self::parPays() || ! \Illuminate\Support\Facades\Cache::add("retour:$userId:$offreId:$type", 1, now()->addDays(60))) {
            return;
        }
        $o = DB::table('chasse_offres as co')->join('chasses as c', 'c.id', '=', 'co.chasse_id')->where('co.offre_id', $offreId)
            ->orderByDesc('co.nouvelle')->orderBy('co.id')->first(['co.chercheur', 'co.formule_id', 'c.pays', 'c.service']);
        if (! $o) {
            return;
        }
        [$plus, $moins] = self::RETOURS[$type];
        $maj = ['succes' => DB::raw('succes + ' . $plus), 'echecs' => DB::raw('echecs + ' . $moins), 'maj_le' => now()];
        DB::table('stats_chercheurs')->where(['chercheur' => $o->chercheur, 'pays' => $o->pays, 'service' => $o->service, 'famille' => ''])->update($maj);
        if ($o->formule_id) {
            DB::table('formules_stats')->where(['formule_id' => $o->formule_id, 'pays' => $o->pays, 'famille' => ''])->update($maj);
        }
    }

    /** Fin de chasse : rien d'externe ; l'historique de la recherche reçoit son nombre de résultats. */
    public static function apresChasse(int $chasseId): void
    {
        $n = (int) DB::table('chasse_offres')->where('chasse_id', $chasseId)->count();
        if (Schema::hasTable('recherches_historique')) {
            DB::table('recherches_historique')->where('chasse_id', $chasseId)->where('nb_resultats', '<', $n)->update(['nb_resultats' => $n]);
        }
    }

    /** Oubli (chaque nuit) : une formule qui rapportait il y a trois mois n'est plus garantie. */
    public static function oublier(float $facteur = 0.97): void
    {
        DB::table('formules')->update(['succes' => DB::raw('succes * ' . $facteur), 'echecs' => DB::raw('echecs * ' . $facteur)]);
        if (self::parPays()) {
            DB::table('formules_stats')->update(['succes' => DB::raw('succes * ' . $facteur), 'echecs' => DB::raw('echecs * ' . $facteur)]);
        }
        DB::table('stats_chercheurs')->update(['succes' => DB::raw('succes * ' . $facteur), 'echecs' => DB::raw('echecs * ' . $facteur)]);
    }
}
