<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Apprentissage;

use App\Services\Opportunites\Chercheurs\SitesWebChercheur;
use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Apprentissage sans appel externe (§ 11) :
 *  - par formule : succès / échecs (Thompson), rendement en moyenne mobile, désactivation si elle ne rapporte rien ;
 *  - par chercheur × pays × service : rendement qui guide le planificateur (ce qu'un utilisateur du Sénégal a fait trouver
 *    profite au suivant au Sénégal) ;
 *  - par site : un domaine n'entre au répertoire que s'il a donné une offre valide, jamais un agrégateur (correction 4).
 */
final class Apprentissage
{
    /** Succès d'un appel = au moins une offre valide, nouvelle et notée 60 ou plus (§ 9.3). */
    public static function apresAppel(?int $formuleId, string $chercheur, string $pays, string $service, int $resultats, int $valides, int $bonnesNouvelles): void
    {
        $succes = $bonnesNouvelles > 0;
        $taux = $valides / max(1, $resultats);
        if ($formuleId) {
            $f = DB::table('formules')->where('id', $formuleId)->first(['rendement', 'offres_par_appel', 'utilisations', 'origine']);
            if ($f) {
                $rend = round(0.7 * (float) $f->rendement + 0.3 * $taux, 3);
                $opa = round(0.7 * (float) $f->offres_par_appel + 0.3 * $valides, 2);
                $util = (int) $f->utilisations + 1;
                DB::table('formules')->where('id', $formuleId)->update([
                    'utilisations' => $util, 'resultats' => DB::raw('resultats + ' . $resultats), 'offres_valides' => DB::raw('offres_valides + ' . $valides),
                    'succes' => DB::raw('succes + ' . ($succes ? 1 : 0)), 'echecs' => DB::raw('echecs + ' . ($succes ? 0 : 1)),
                    'rendement' => $rend, 'offres_par_appel' => max(0.1, $opa), 'derniere_utilisation' => now(),
                    // une formule sous 0,05 après 8 utilisations est désactivée (jamais supprimée)
                    'actif' => ! ($util >= 8 && $rend < 0.05),
                ]);
            }
        }
        $w = ['chercheur' => $chercheur, 'pays' => $pays, 'service' => $service, 'famille' => ''];
        DB::table('stats_chercheurs')->insertOrIgnore($w + ['maj_le' => now()]);
        $st = DB::table('stats_chercheurs')->where($w)->first(['rendement']);
        DB::table('stats_chercheurs')->where($w)->update([
            'appels' => DB::raw('appels + 1'), 'resultats' => DB::raw('resultats + ' . $resultats), 'offres_valides' => DB::raw('offres_valides + ' . $valides),
            'succes' => DB::raw('succes + ' . ($succes ? 1 : 0)), 'echecs' => DB::raw('echecs + ' . ($succes ? 0 : 1)),
            'rendement' => round(0.7 * (float) ($st->rendement ?? 0) + 0.3 * ($succes ? 1 : 0), 3), 'maj_le' => now(),
        ]);
    }

    /** Un domaine qui a donné une offre valide entre au répertoire du pays (candidat, puis actif dès 2 offres). */
    public static function noterSite(string $url, string $pays): void
    {
        $d = Texte::domaine($url);
        if ($d === '' || SitesWebChercheur::estAgregateur($d) || ! Schema::hasTable('job_sites') || preg_match('/(facebook|linkedin|t\.me|twitter|x\.com|instagram|tiktok|google)/', $d)) {
            return;
        }
        $w = ['domain' => mb_substr($d, 0, 191), 'pays' => $pays];
        DB::table('job_sites')->insertOrIgnore($w + ['statut' => 'candidat', 'offers' => 0, 'queries' => 0, 'empty_runs' => 0]);
        DB::table('job_sites')->where($w)->update(['offers' => DB::raw('offers + 1'), 'empty_runs' => 0, 'last_seen' => now()]);
        DB::table('job_sites')->where($w)->where('statut', 'candidat')->where('offers', '>=', 2)->update(['statut' => 'actif']);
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
        DB::table('stats_chercheurs')->update(['succes' => DB::raw('succes * ' . $facteur), 'echecs' => DB::raw('echecs * ' . $facteur)]);
    }
}
