<?php

namespace App\Services\Billing;

use App\Models\Abonnement;
use App\Models\User;
use App\Services\Opportunites\Noyau\Reglages;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Limite STRICTE d'appels de recherche en direct par compte, par jour et par mois (23/12/2026).
 *  - capacité    : limites des clés actives de la page « API » (un plan ne peut jamais les dépasser) ;
 *  - limites     : valeurs du plan de l'utilisateur, ramenées à la capacité si l'API a été baissée depuis ;
 *  - reserver()  : compte un appel seulement s'il reste de la place (mise à jour conditionnelle en base,
 *                  donc deux recherches lancées en même temps ne peuvent pas dépasser la limite).
 */
final class QuotaRecherche
{
    public const DROIT = 'appels';

    /** @return array{jour:?int, mois:?int, cles_sans_limite:int} null = aucune limite réglée sur la page « API » */
    public static function capacite(): array
    {
        $jour = null;
        $mois = null;
        $sans = 0;
        if (Schema::hasTable('api_keys')) {
            foreach (DB::table('api_keys')->where('provider', 'serpapi')->where('is_active', 1)->get() as $k) {
                if ($k->daily_cap === null || $k->monthly_quota === null) {
                    $sans++;
                }
                if ($k->daily_cap !== null) {
                    $jour = (int) $jour + (int) $k->daily_cap;
                }
                if ($k->monthly_quota !== null) {
                    $mois = (int) $mois + (int) $k->monthly_quota;
                }
            }
        }
        // le budget global du jour (réglages du détecteur) limite aussi ce qu'un compte peut consommer
        $global = Reglages::entier('serp_global_jour');
        if ($jour !== null && $global > 0) {
            $jour = min($jour, $global);
        }

        return ['jour' => $jour, 'mois' => $mois, 'cles_sans_limite' => $sans];
    }

    /**
     * Contrôle des valeurs saisies pour un plan. Renvoie le message de refus, ou null si tout est bon.
     * Plan sans recherche en direct : aucun appel, donc rien à vérifier.
     */
    public static function validerPlan(array $entree): ?string
    {
        if (array_key_exists('offres_temps_reel', $entree) && empty($entree['offres_temps_reel'])) {
            return null;
        }
        $v = [];
        foreach (['appels_jour' => 'par jour', 'appels_mois' => 'par mois'] as $champ => $libelle) {
            $x = trim((string) ($entree[$champ] ?? ''));
            if (! ctype_digit($x) || (int) $x < 1) {
                return 'Indiquez le nombre d’appels de recherche ' . $libelle . ' (au moins 1). « Illimité » n’est pas permis.';
            }
            $v[$champ] = (int) $x;
        }
        if ($v['appels_jour'] > $v['appels_mois']) {
            return 'Les appels par jour ne peuvent pas dépasser les appels par mois.';
        }
        $cap = self::capacite();
        if ($cap['jour'] === null || $cap['mois'] === null) {
            return 'Réglez d’abord « Recherches / mois » et « Plafond / jour » d’une clé SerpApi active dans Administration › API.';
        }
        if ($v['appels_jour'] > $cap['jour']) {
            return 'Refusé : ' . $v['appels_jour'] . ' appels par jour, alors que la limite de l’API est de ' . $cap['jour'] . ' par jour.';
        }
        if ($v['appels_mois'] > $cap['mois']) {
            return 'Refusé : ' . $v['appels_mois'] . ' appels par mois, alors que la limite de l’API est de ' . $cap['mois'] . ' par mois.';
        }

        return null;
    }

    /** @return array{jour:int, mois:int} limites réellement appliquées à ce compte */
    public static function limites(?User $user, ?array $cap = null): array
    {
        $d = PlanDroits::pour($user);
        if (! $d['offres_temps_reel']) {
            return ['jour' => 0, 'mois' => 0];
        }

        return self::limitesDe($d['appels_jour'] ?? null, $d['appels_mois'] ?? null, $cap);
    }

    /** Limites d'un plan à partir de ses valeurs (null = pas encore réglé : valeur par défaut, jamais illimité). */
    public static function limitesDe(?int $jour, ?int $mois, ?array $cap = null): array
    {
        $cap ??= self::capacite();
        $jour ??= Reglages::entier('serp_par_utilisateur_jour');
        if ($cap['jour'] !== null) {
            $jour = min($jour, $cap['jour']);
        }
        $mois ??= $jour * 30;
        if ($cap['mois'] !== null) {
            $mois = min($mois, $cap['mois']);
        }

        return ['jour' => max(0, $jour), 'mois' => max(0, $mois)];
    }

    /** @return array{jour:int, mois:int} appels déjà faits */
    public static function utilise(int $userId): array
    {
        $jour = (int) DB::table('usage_utilisateur_jour')->where(['user_id' => $userId, 'jour' => date('Y-m-d')])->value('serp');
        $mois = null;
        if (Schema::hasTable('usage_plan')) {
            $mois = DB::table('usage_plan')->where(['user_id' => $userId, 'droit' => self::DROIT, 'periode' => date('Y-m')])->value('n');
        }

        return ['jour' => $jour, 'mois' => $mois === null ? self::moisDepuisLesJours($userId) : (int) $mois];
    }

    private static function moisDepuisLesJours(int $userId): int
    {
        return (int) DB::table('usage_utilisateur_jour')->where('user_id', $userId)
            ->where('jour', '>=', date('Y-m-01'))->where('jour', '<=', date('Y-m-t'))->sum('serp');
    }

    public static function reste(?User $user): int
    {
        if (! $user) {
            return 0;
        }
        $l = self::limites($user);
        $u = self::utilise((int) $user->id);

        return max(0, min($l['jour'] - $u['jour'], $l['mois'] - $u['mois']));
    }

    /** Compte UN appel pour ce compte, seulement s'il reste de la place aujourd'hui ET ce mois-ci. */
    public static function reserver(int $userId): bool
    {
        $user = User::find($userId);
        if (! $user) {
            return false;
        }
        $l = self::limites($user);
        if ($l['jour'] <= 0 || $l['mois'] <= 0) {
            return false;
        }
        $j = ['user_id' => $userId, 'jour' => date('Y-m-d')];
        $m = ['user_id' => $userId, 'droit' => self::DROIT, 'periode' => date('Y-m')];
        $avecMois = Schema::hasTable('usage_plan');
        $deja = self::moisDepuisLesJours($userId);   // lu AVANT de compter cet appel
        DB::table('usage_utilisateur_jour')->insertOrIgnore($j + ['serp' => 0, 'ia' => 0, 'chasses' => 0]);
        if ($avecMois) {
            DB::table('usage_plan')->insertOrIgnore($m + ['n' => $deja]);
        } elseif ($deja >= $l['mois']) {
            return false;
        }
        if (DB::table('usage_utilisateur_jour')->where($j)->where('serp', '<', $l['jour'])->update(['serp' => DB::raw('serp + 1')]) !== 1) {
            return false;
        }
        if ($avecMois && DB::table('usage_plan')->where($m)->where('n', '<', $l['mois'])->update(['n' => DB::raw('n + 1')]) !== 1) {
            DB::table('usage_utilisateur_jour')->where($j)->update(['serp' => DB::raw('serp - 1')]);

            return false;
        }

        return true;
    }

    /**
     * État montré à l'utilisateur. motif : null (il reste des recherches), 'plan' (pas de recherche en direct), 'jour' ou 'mois'.
     *
     * @return array{motif:?string, superieur:bool, plan:string}
     */
    public static function etat(User $user): array
    {
        $d = PlanDroits::pour($user);
        $cap = self::capacite();
        $l = self::limites($user, $cap);
        $u = self::utilise((int) $user->id);
        $motif = ! $d['offres_temps_reel'] ? 'plan' : ($u['mois'] >= $l['mois'] ? 'mois' : ($u['jour'] >= $l['jour'] ? 'jour' : null));
        // existe-t-il un abonnement qui donne plus de recherches ?
        $superieur = false;
        foreach (Abonnement::orderBy('prix')->get() as $p) {
            if (isset($p->offres_temps_reel) && ! $p->offres_temps_reel) {
                continue;
            }
            $x = self::limitesDe(isset($p->appels_jour) ? (int) $p->appels_jour : null, isset($p->appels_mois) ? (int) $p->appels_mois : null, $cap);
            if ($x['jour'] > $l['jour'] || $x['mois'] > $l['mois']) {
                $superieur = true;
                break;
            }
        }

        return ['motif' => $motif, 'superieur' => $superieur, 'plan' => $d['plan']];
    }

    /** Recherches d'offres du jour : faites, permises par le plan (null = illimité), et s'il existe un plan qui en donne plus. */
    public static function recherches(User $user): array
    {
        $d = PlanDroits::pour($user);
        $max = $d['recherches_jour'];
        $superieur = $max !== null && Abonnement::where('prix', '>', 0)->get()->contains(fn ($p) => $p->recherches_jour === null || (int) $p->recherches_jour > $max);
        $n = Schema::hasColumn('usage_utilisateur_jour', 'recherches')
            ? (int) DB::table('usage_utilisateur_jour')->where(['user_id' => (int) $user->id, 'jour' => date('Y-m-d')])->value('recherches') : 0;

        return ['utilise' => $n, 'max' => $max, 'superieur' => $superieur, 'plan' => $d['plan']];
    }

    /**
     * Compte une recherche d'offres. Refaire la même (page suivante, retour, rafraîchissement) ne compte pas une seconde fois ; feuilleter
     * les offres sans rien taper non plus. Mise à jour conditionnelle : des demandes simultanées ne dépassent pas la limite.
     */
    public static function compterRecherche(User $user, string $q, string $lieu, string $pays, string $cat): bool
    {
        if (trim($q) === '' || ! Schema::hasColumn('usage_utilisateur_jour', 'recherches')) {
            return true;
        }
        $jour = date('Y-m-d');
        $vue = 'rech:' . $user->id . ':' . $jour . ':' . sha1(mb_strtolower($q . '|' . $lieu . '|' . $pays . '|' . $cat));
        if (Cache::has($vue)) {
            return true;
        }
        $max = PlanDroits::pour($user)['recherches_jour'];
        $cle = ['user_id' => (int) $user->id, 'jour' => $jour];
        DB::table('usage_utilisateur_jour')->insertOrIgnore($cle + ['serp' => 0, 'ia' => 0, 'chasses' => 0]);
        $l = DB::table('usage_utilisateur_jour')->where($cle);
        if ($max !== null) {
            $l->where('recherches', '<', $max);
        }
        if ($l->update(['recherches' => DB::raw('recherches + 1')]) !== 1) {
            return false;
        }
        Cache::put($vue, 1, 86400);

        return true;
    }
}
