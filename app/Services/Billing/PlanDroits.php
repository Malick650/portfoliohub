<?php

namespace App\Services\Billing;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Droits du plan d'abonnement d'un utilisateur (demande du 19/12/2026, D-047), réglés par plan dans /admin/subscriptions :
 *  - ia                  : l'IA (assistant du CV, import par IA, lettres générées, traductions) ; désactivée = boutons IA masqués et refusés ;
 *  - extraction          : lecture de documents par l'IA (CV, photo, annonce) pour remplir un formulaire (D-144) ;
 *  - lettres_max         : nombre de lettres de motivation (null = illimité, dans la limite technique de LetterService) ;
 *  - lettres_ia_mois     : générations ou réécritures IA de lettres par mois (null = illimité) ;
 *  - traductions_mois    : traductions du CV par mois (null = illimité, 0 = aucune) ; en plus : achat à l'unité (Tarifs, D-144) ;
 *  - imports_ia_mois, adaptations_mois, textes_ia_mois : autres usages de l'IA par mois (D-096, null = illimité) ;
 *  - recherches_jour     : recherches d'offres différentes par jour (D-096, null = illimité), comptées par QuotaRecherche ;
 *  - offres_temps_reel   : chasses sur Internet (Google, réseaux, sites) ; sinon la recherche lit seulement la base ;
 *  - offres_alertes      : alertes des nouvelles offres.
 * Plan échu = plan gratuit. Sans les colonnes (avant la migration) : tout est permis, comme avant.
 */
final class PlanDroits
{
    public const DROITS_COMPTES = ['traduction' => 'traductions_mois', 'lettre_ia' => 'lettres_ia_mois', 'import_ia' => 'imports_ia_mois',
        'adaptation' => 'adaptations_mois', 'texte_ia' => 'textes_ia_mois'];

    /** Droit compté => ce que lit la personne (« vos … de ce mois »). */
    private const NOMS = ['traduction' => 'traductions', 'lettre_ia' => 'modifications IA de lettres', 'import_ia' => 'lectures de documents par l’IA',
        'adaptation' => 'adaptations de CV à une offre', 'texte_ia' => 'suggestions de texte par l’IA'];

    /** @return array{ia:bool, lettres_max:?int, lettres_ia_mois:?int, traductions_mois:?int, prix_traduction:float, devise:string, offres_temps_reel:bool, offres_alertes:bool, plan:string, gratuit:bool} */
    public static function pour(?User $user): array
    {
        $tout = ['ia' => true, 'extraction' => true, 'lettres_max' => null, 'lettres_ia_mois' => null, 'traductions_mois' => null, 'prix_traduction' => 0.0, 'devise' => 'XOF',
            'offres_temps_reel' => true, 'offres_alertes' => true, 'appels_jour' => null, 'appels_mois' => null, 'recherches_jour' => null,
            'imports_ia_mois' => null, 'adaptations_mois' => null, 'textes_ia_mois' => null, 'plan' => '', 'gratuit' => false];
        if (! $user || ! Schema::hasTable('abonnements') || ! Schema::hasColumn('abonnements', 'ia_active')) {
            return $tout;
        }
        $snap = app(PlanService::class)->forUser($user);
        $plan = $snap->plan;
        if ($snap->expired) {
            $plan = PlanService::secours();   // échue et aucune formule à 0 : aucun droit payant
        }
        if (! $plan) {
            // Compte sans plan reconnu : les droits du plan gratuit ; aucun plan gratuit non plus : aucun droit payant (jamais « tout permis »).
            $plan = PlanService::secours();
        }
        if (! $plan) {
            return ['ia' => false, 'extraction' => false, 'imports_ia_mois' => 0, 'adaptations_mois' => 0, 'textes_ia_mois' => 0, 'lettres_max' => 1, 'lettres_ia_mois' => 0, 'traductions_mois' => 0, 'offres_temps_reel' => false, 'offres_alertes' => false,
                'appels_jour' => 0, 'appels_mois' => 0, 'gratuit' => true] + $tout;
        }
        $n = fn ($v) => $v === null ? null : max(0, (int) $v);

        return ['ia' => (bool) $plan->ia_active, 'extraction' => (bool) ($plan->extraction_active ?? $plan->ia_active), 'lettres_max' => $n($plan->lettres_max), 'lettres_ia_mois' => $n($plan->lettres_ia_mois),
            'traductions_mois' => $n($plan->traductions_mois), 'prix_traduction' => (float) $plan->prix_traduction, 'devise' => (string) ($plan->devise ?? 'XOF'),
            'offres_temps_reel' => (bool) $plan->offres_temps_reel, 'offres_alertes' => (bool) $plan->offres_alertes,
            'appels_jour' => $n($plan->appels_jour), 'appels_mois' => $n($plan->appels_mois),
            'recherches_jour' => $n($plan->recherches_jour), 'imports_ia_mois' => $n($plan->imports_ia_mois),
            'adaptations_mois' => $n($plan->adaptations_mois), 'textes_ia_mois' => $n($plan->textes_ia_mois),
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

    /**
     * Compte UNE utilisation AVANT l'action, seulement s'il en reste : mise à jour conditionnelle en base, donc plusieurs demandes
     * envoyées en même temps ne peuvent pas dépasser la limite. rendre() la restitue si l'action échoue.
     */
    public static function reserver(User $user, string $droit): bool
    {
        $max = self::pour($user)[self::DROITS_COMPTES[$droit] ?? ''] ?? null;
        if (! Schema::hasTable('usage_plan')) {
            return true;
        }
        $cle = ['user_id' => (int) $user->id, 'droit' => $droit, 'periode' => date('Y-m')];
        DB::table('usage_plan')->insertOrIgnore($cle + ['n' => 0]);
        $q = DB::table('usage_plan')->where($cle);
        if ($max !== null) {
            $q->where('n', '<', $max);
        }

        return $q->update(['n' => DB::raw('n + 1')]) === 1;
    }

    public static function rendre(int $userId, string $droit, string $periode): void
    {
        if (Schema::hasTable('usage_plan')) {
            DB::table('usage_plan')->where(['user_id' => $userId, 'droit' => $droit, 'periode' => $periode])->where('n', '>', 0)->update(['n' => DB::raw('n - 1')]);
        }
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
     * Droit absent ou épuisé mais vendu à l'unité (D-144) : permis si la personne en a acheté (« credit »), sinon « achat » dit quoi payer.
     *
     * @return array{ok:bool, message:string, credit?:string, achat?:array}
     */
    public static function verifier(User $user, string $droit): array
    {
        $d = self::pour($user);
        $offre = $d['plan'] !== '' ? ' Votre plan « ' . $d['plan'] . ' » ne le permet pas : passez à un plan supérieur.' : '';
        $non = fn (string $m) => ['ok' => false, 'message' => $m];
        if (in_array($droit, ['extraction', 'import_ia'], true) && ! $d['extraction']) {
            return $non('La lecture de vos documents n’est pas comprise dans votre abonnement.' . $offre);
        }
        $vendu = isset(self::DROITS_COMPTES[$droit]) && self::reste($user, $droit) === 0 ? Tarifs::pourDroit($droit) : null;
        if ($vendu !== null) {
            if (Tarifs::disponible((int) $user->id, $vendu['code'])) {
                return ['ok' => true, 'message' => '', 'credit' => $vendu['code']];
            }
        }
        if ($vendu !== null && $vendu['en_vente']) {
            return $non(($d[self::DROITS_COMPTES[$droit]] === 0 ? 'Votre abonnement ne comprend pas les ' . self::NOMS[$droit] . '.' : 'Vous avez utilisé toutes vos ' . self::NOMS[$droit] . ' de ce mois.'))
                + ['achat' => self::achat($vendu)];
        }
        if (in_array($droit, ['ia', 'texte_ia'], true) && ! $d['ia']) {
            return $non('Les fonctions IA ne sont pas incluses dans votre abonnement.' . $offre);
        }
        if (isset(self::DROITS_COMPTES[$droit]) && self::reste($user, $droit) === 0) {
            $quoi = self::NOMS[$droit];
            return $d[self::DROITS_COMPTES[$droit]] === 0
                ? $non('Votre abonnement ne comprend pas les ' . $quoi . '.' . ($d['plan'] !== '' ? ' Passez à un plan supérieur pour en profiter.' : ''))
                : $non('Vous avez utilisé toutes vos ' . $quoi . ' de ce mois.' . ($d['plan'] !== '' ? ' Un plan supérieur vous en donne davantage.' : ''));
        }
        if ($droit === 'lettre_creation' && $d['lettres_max'] !== null && Schema::hasTable('lettres')
            && DB::table('lettres')->where('user_id', $user->id)->count() >= $d['lettres_max'] + Tarifs::lettresAchetees((int) $user->id)) {
            $lettre = Tarifs::un('lettre');

            return ($lettre && $lettre['en_vente'] ? ['achat' => self::achat($lettre)] : []) + $non('Vous avez atteint le nombre de lettres de votre abonnement (' . $d['lettres_max'] . ').' . $offre);
        }
        if ($droit === 'offres_temps_reel' && ! $d['offres_temps_reel']) {
            return $non('La recherche en direct sur Internet est réservée aux abonnements payants : les résultats viennent de la base de la plateforme.');
        }
        if ($droit === 'offres_alertes' && ! $d['offres_alertes']) {
            return $non('Les alertes de nouvelles offres sont réservées aux abonnements payants.');
        }

        return ['ok' => true, 'message' => ''];
    }

    /** Ce que la fenêtre « Payer ce service » affiche. */
    public static function achat(array $t): array
    {
        return ['code' => $t['code'], 'nom' => $t['nom'], 'prix' => \App\Support\Paiement\Devises::montant($t['prix'], $t['devise']), 'contenu' => Tarifs::contenu($t), 'url' => '/utilisateur/service/' . $t['code']];
    }

    /** Colonnes de droits réglables dans /admin/subscriptions : nom => type (bool, int ou null = illimité, prix). */
    public const COLONNES = ['telechargement_bloque' => 'bool', 'portfolios_inclus' => 'bool', 'cv_inclus' => 'bool', 'ia_active' => 'bool', 'extraction_active' => 'bool', 'lettres_max' => 'max', 'lettres_ia_mois' => 'max', 'traductions_mois' => 'max',
        'prix_traduction' => 'prix', 'offres_temps_reel' => 'bool', 'offres_alertes' => 'bool',
        'appels_jour' => 'max', 'appels_mois' => 'max', 'recherches_jour' => 'max', 'imports_ia_mois' => 'max', 'adaptations_mois' => 'max', 'textes_ia_mois' => 'max'];

    /** Contrôle du formulaire d'un plan : un nombre mal écrit ne devient jamais « 0 » ou « gratuit » en silence. Message de refus, ou null. */
    public static function valider(array $e): ?string
    {
        if (mb_strlen(trim((string) ($e['nom'] ?? ''))) > 100) {
            return 'Le nom du plan est trop long (100 caractères au plus).';
        }
        foreach (['prix' => 'prix', 'prix_traduction' => 'prix d’une traduction'] as $c => $lib) {
            if (isset($e[$c]) && $e[$c] !== '' && (! is_numeric($e[$c]) || (float) $e[$c] < 0 || (float) $e[$c] > 99999999)) {
                return 'Le ' . $lib . ' doit être un nombre positif.';
            }
        }
        $entiers = array_keys(array_filter(self::COLONNES, fn ($t) => $t === 'max'));
        foreach ([...$entiers, 'duree_jours', 'nombre_portfolios_max', 'nombre_cv_max', 'nb_tentatives_modification'] as $c) {
            $v = $e[$c] ?? '';
            if ($v !== '' && (! is_scalar($v) || ! ctype_digit((string) $v) || (int) $v > 1000000)) {
                return 'Vérifiez les limites du plan : écrivez seulement des nombres entiers positifs, ou laissez vide.';
            }
        }

        return null;
    }

    /**
     * Ce que la personne a consommé, pour la page Abonnement : [libellé, utilisé, maximum (null = illimité), période].
     *
     * @return list<array{0:string,1:int,2:?int,3:string}>
     */
    public static function consommation(User $user): array
    {
        $d = self::pour($user);
        $id = (int) $user->id;
        $out = [];
        $r = QuotaRecherche::recherches($user);
        $out[] = ['Recherches d’offres', $r['utilise'], $r['max'], 'aujourd’hui'];
        if ($d['offres_temps_reel']) {
            $l = QuotaRecherche::limites($user);
            $u = QuotaRecherche::utilise($id);
            $out[] = ['Recherches en direct sur Internet', min($u['jour'], $l['jour']), $l['jour'], 'aujourd’hui'];
            $out[] = ['Recherches en direct sur Internet', min($u['mois'], $l['mois']), $l['mois'], 'ce mois-ci'];
        }
        if (Schema::hasTable('lettres')) {
            $out[] = ['Lettres de motivation', DB::table('lettres')->where('user_id', $id)->count(), $d['lettres_max'], 'en tout'];
        }
        if ($d['extraction']) {
            $out[] = ['Documents lus par l’IA', self::utilise($id, 'import_ia'), $d['imports_ia_mois'], 'ce mois-ci'];
        }
        foreach (['texte_ia' => 'Suggestions de texte', 'adaptation' => 'CV adaptés à une offre', 'lettre_ia' => 'Lettres écrites par l’IA', 'traduction' => 'Traductions'] as $k => $lib) {
            if ($k === 'texte_ia' ? $d['ia'] : $d[self::DROITS_COMPTES[$k]] !== 0) {
                $out[] = [$lib, self::utilise($id, $k), $d[self::DROITS_COMPTES[$k]], 'ce mois-ci'];
            }
        }

        return $out;
    }

    /** Enregistre les droits envoyés par le formulaire (champs absents : inchangés ; vide = illimité). */
    public static function enregistrer(\PDO $pdo, int $planId, array $entree): void
    {
        $sets = [];
        $vals = [];
        foreach (self::COLONNES as $col => $type) {
            if (! array_key_exists($col, $entree)) {
                continue;
            }
            if ($col === 'telechargement_bloque' && ! Schema::hasColumn('abonnements', $col)) {
                continue;   // colonne créée au prochain chargement : les autres droits s'enregistrent quand même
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

        // Traduction, adaptation, lettre : montrées si le plan les comprend, si elles sont en vente ou déjà achetées (D-144).
        $tarifs = $user && array_filter([$d['traductions_mois'], $d['adaptations_mois'], $d['lettres_ia_mois']], fn ($n) => $n === 0) ? Tarifs::tous() : [];
        $acces = fn (string $droit, string $code) => $d[self::DROITS_COMPTES[$droit]] !== 0 || ($tarifs[$code]['en_vente'] ?? false) || ($user && Tarifs::disponible((int) $user->id, $code));

        return ['ia' => $d['ia'], 'extraction' => $d['extraction'], 'traduction' => $acces('traduction', 'traduction'), 'adaptation' => $acces('adaptation', 'adaptation'), 'lettre' => $acces('lettre_ia', 'lettre'), 'offres_temps_reel' => $d['offres_temps_reel'], 'offres_alertes' => $d['offres_alertes'],
            'traductions_reste' => $user ? self::reste($user, 'traduction') : null, 'lettres_ia_reste' => $user ? self::reste($user, 'lettre_ia') : null];
    }
}
