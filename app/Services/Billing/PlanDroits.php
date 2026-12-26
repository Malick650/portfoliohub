<?php

namespace App\Services\Billing;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Droits du plan d'abonnement d'un utilisateur (demande du 19/12/2026, D-047), réglés par plan dans /admin/subscriptions :
 *  - ia                  : l'IA (assistant du CV, import par IA, lettres générées, traductions) ; désactivée = boutons IA masqués et refusés ;
 *  - lettres_max         : nombre de lettres de motivation (null = illimité, dans la limite technique de LetterService) ;
 *  - lettres_ia_mois     : générations ou réécritures IA de lettres par mois (null = illimité) ;
 *  - traductions_mois    : traductions du CV par mois (null = illimité, 0 = aucune) ; prix_traduction = prix affiché d'une traduction en plus ;
 *  - offres_temps_reel   : chasses sur Internet (Google, réseaux, sites) ; sinon la recherche lit seulement la base ;
 *  - offres_alertes      : alertes des nouvelles offres.
 * Plan échu = plan gratuit. Sans les colonnes (avant la migration) : tout est permis, comme avant.
 */
final class PlanDroits
{
    public const DROITS_COMPTES = ['traduction' => 'traductions_mois', 'lettre_ia' => 'lettres_ia_mois'];

    /** @return array{ia:bool, lettres_max:?int, lettres_ia_mois:?int, traductions_mois:?int, prix_traduction:float, devise:string, offres_temps_reel:bool, offres_alertes:bool, plan:string, gratuit:bool} */
    public static function pour(?User $user): array
    {
        $tout = ['ia' => true, 'lettres_max' => null, 'lettres_ia_mois' => null, 'traductions_mois' => null, 'prix_traduction' => 0.0, 'devise' => 'XOF',
            'offres_temps_reel' => true, 'offres_alertes' => true, 'appels_jour' => null, 'appels_mois' => null, 'plan' => '', 'gratuit' => false];
        if (! $user || ! Schema::hasTable('abonnements') || ! Schema::hasColumn('abonnements', 'ia_active')) {
            return $tout;
        }
        $snap = app(PlanService::class)->forUser($user);
        $plan = $snap->plan;
        if ($snap->expired) {
            $plan = \App\Models\Abonnement::orderBy('prix')->get()->first(fn ($p) => (float) $p->prix === 0.0) ?? $plan;
        }
        if (! $plan) {
            return $tout;
        }
        $n = fn ($v) => $v === null ? null : max(0, (int) $v);

        return ['ia' => (bool) $plan->ia_active, 'lettres_max' => $n($plan->lettres_max), 'lettres_ia_mois' => $n($plan->lettres_ia_mois),
            'traductions_mois' => $n($plan->traductions_mois), 'prix_traduction' => (float) $plan->prix_traduction, 'devise' => (string) ($plan->devise ?? 'XOF'),
            'offres_temps_reel' => (bool) $plan->offres_temps_reel, 'offres_alertes' => (bool) $plan->offres_alertes,
            'appels_jour' => $n($plan->appels_jour), 'appels_mois' => $n($plan->appels_mois),
            'plan' => (string) $plan->nom, 'gratuit' => (float) $plan->prix <= 0];
    }

    /** @var array<int,bool> */
    private static array $alertes = [];

    /** Le plan de cet utilisateur permet-il les alertes ? (mémorisé le temps du traitement) */
    public static function alertesPermises(int $userId): bool
    {
        if (! array_key_exists($userId, self::$alertes)) {
            $u = User::find($userId);
            self::$alertes[$userId] = $u ? self::pour($u)['offres_alertes'] : false;
        }

        return self::$alertes[$userId];
    }

    public static function oublier(): void
    {
        self::$alertes = [];
    }

    public static function utilise(int $userId, string $droit): int
    {
        if (! Schema::hasTable('usage_plan')) {
            return 0;
        }

        return (int) DB::table('usage_plan')->where(['user_id' => $userId, 'droit' => $droit, 'periode' => date('Y-m')])->value('n');
    }

    /** Reste du mois pour un droit compté (null = illimité). */
    public static function reste(User $user, string $droit): ?int
    {
        $max = self::pour($user)[self::DROITS_COMPTES[$droit] ?? ''] ?? null;

        return $max === null ? null : max(0, $max - self::utilise((int) $user->id, $droit));
    }

    public static function consommer(int $userId, string $droit): void
    {
        if (! Schema::hasTable('usage_plan')) {
            return;
        }
        $p = date('Y-m');
        DB::table('usage_plan')->insertOrIgnore(['user_id' => $userId, 'droit' => $droit, 'periode' => $p, 'n' => 0]);
        DB::table('usage_plan')->where(['user_id' => $userId, 'droit' => $droit, 'periode' => $p])->increment('n');
    }

    /**
     * Contrôle d'un droit avant l'action. Droits : ia, traduction, lettre_ia, lettre_creation, offres_temps_reel, offres_alertes.
     *
     * @return array{ok:bool, message:string}
     */
    public static function verifier(User $user, string $droit): array
    {
        $d = self::pour($user);
        $offre = $d['plan'] !== '' ? ' Votre plan « ' . $d['plan'] . ' » ne le permet pas : passez à un plan supérieur.' : '';
        $non = fn (string $m) => ['ok' => false, 'message' => $m];
        if (in_array($droit, ['ia', 'traduction', 'lettre_ia'], true) && ! $d['ia']) {
            return $non('Les fonctions IA ne sont pas incluses dans votre abonnement.' . $offre);
        }
        if (isset(self::DROITS_COMPTES[$droit]) && self::reste($user, $droit) === 0) {
            $quoi = $droit === 'traduction' ? 'traductions' : 'modifications IA de lettres';
            $prix = $droit === 'traduction' && $d['prix_traduction'] > 0 ? ' Une traduction en plus coûte ' . number_format($d['prix_traduction'], 0, ',', ' ') . ' ' . $d['devise'] . '.' : '';

            return $non('Vous avez utilisé toutes vos ' . $quoi . ' de ce mois.' . $prix . $offre);
        }
        if ($droit === 'lettre_creation' && $d['lettres_max'] !== null && Schema::hasTable('lettres')
            && DB::table('lettres')->where('user_id', $user->id)->count() >= $d['lettres_max']) {
            return $non('Vous avez atteint le nombre de lettres de votre abonnement (' . $d['lettres_max'] . ').' . $offre);
        }
        if ($droit === 'offres_temps_reel' && ! $d['offres_temps_reel']) {
            return $non('La recherche en direct sur Internet est réservée aux abonnements payants : les résultats viennent de la base de la plateforme.');
        }
        if ($droit === 'offres_alertes' && ! $d['offres_alertes']) {
            return $non('Les alertes de nouvelles offres sont réservées aux abonnements payants.');
        }

        return ['ok' => true, 'message' => ''];
    }

    /** Colonnes de droits réglables dans /admin/subscriptions : nom => type (bool, int ou null = illimité, prix). */
    public const COLONNES = ['ia_active' => 'bool', 'lettres_max' => 'max', 'lettres_ia_mois' => 'max', 'traductions_mois' => 'max',
        'prix_traduction' => 'prix', 'offres_temps_reel' => 'bool', 'offres_alertes' => 'bool',
        'appels_jour' => 'max', 'appels_mois' => 'max'];

    /** Enregistre les droits envoyés par le formulaire (champs absents : inchangés ; vide = illimité). */
    public static function enregistrer(\PDO $pdo, int $planId, array $entree): void
    {
        $sets = [];
        $vals = [];
        foreach (self::COLONNES as $col => $type) {
            if (! array_key_exists($col, $entree)) {
                continue;
            }
            $v = $entree[$col];
            $sets[] = $col . ' = ?';
            $vals[] = match ($type) {
                'bool' => ! empty($v) ? 1 : 0,
                'prix' => max(0, round((float) $v, 2)),
                default => ($v === '' || $v === null) ? null : max(0, (int) $v),
            };
        }
        if ($sets === [] || $planId <= 0) {
            return;
        }
        try {
            $vals[] = $planId;
            $pdo->prepare('UPDATE abonnements SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
        } catch (\Throwable) {
            // colonnes pas encore créées (migration au prochain chargement) : rien à faire
        }
    }

    /** Données envoyées aux pages (aucun secret) : ce que l'interface doit montrer ou cacher. */
    public static function pourInterface(?User $user): array
    {
        $d = self::pour($user);

        return ['ia' => $d['ia'], 'offres_temps_reel' => $d['offres_temps_reel'], 'offres_alertes' => $d['offres_alertes'],
            'traductions_reste' => $user ? self::reste($user, 'traduction') : null, 'lettres_ia_reste' => $user ? self::reste($user, 'lettre_ia') : null];
    }
}
