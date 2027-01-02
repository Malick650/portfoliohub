<?php

namespace App\Services\Billing;

use App\Models\Abonnement;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Conseil d'abonnement avant un paiement à l'unité (D-098) : une personne sans plan payant qui va payer UN CV ou UN portfolio
 * voit d'abord le plan le moins cher qui couvre vraiment ce document. Tout vient des plans réglés dans l'administration :
 * « Payez moins » n'est écrit que si c'est vrai, et la durée du plan est toujours donnée.
 */
final class ConseilAbonnement
{
    public const CHOIX = ['accepte', 'ignore', 'ferme'];

    /** Après « Ignorer », rien n'est reproposé pour le même document pendant ce nombre d'heures. */
    private const SILENCE_HEURES = 24;

    /** Un abonnement payé dans ce délai après « Prendre le plan » est compté comme venant de la fenêtre. */
    private const JOURS_ACHAT = 7;

    /** @return array<string,mixed>|null null = rien à conseiller, le paiement à l'unité s'ouvre directement */
    public static function pour(User $user, string $type, Model $item, float $prixUnite, string $devise, int $modifications = 0): ?array
    {
        if ($prixUnite <= 0 || self::ignoreRecemment((int) $user->id, $type, (int) $item->id)) {
            return null;
        }
        $plan = self::plan($user, $type, $item, $modifications);
        if (! $plan) {
            return null;
        }
        $nom = self::nom((string) $plan->nom);
        $prix = (float) $plan->prix;
        $devisePlan = (string) ($plan->devise ?: 'XOF');
        $moins = $devisePlan === $devise && $prix < $prixUnite;
        $jours = (int) $plan->duree_jours;

        return [
            'titre' => $moins ? 'Payez ' . self::montant($prixUnite - $prix, $devise) . ' de moins avec le plan ' . $nom
                : self::contenu($plan) . ' pour ' . self::montant($prix, $devisePlan),
            'unite' => ['nom' => $type === 'cv' ? 'Ce CV seul' : 'Ce portfolio seul', 'prix' => self::montant($prixUnite, $devise), 'detail' => 'Paiement unique'],
            'plan' => ['nom' => 'Plan ' . $nom, 'prix' => self::montant($prix, $devisePlan), 'detail' => $jours > 0 ? 'Pour ' . $jours . ' jours' : 'Sans limite de durée'],
            'avantages' => [$moins ? self::contenu($plan) . ', sans payer à l’unité' : 'Aucun paiement à l’unité' . ($jours > 0 ? ' pendant ' . $jours . ' jours' : ''), ...self::avantages($plan, self::gratuit())],
            'note' => $jours > 0 ? 'Le plan ne se renouvelle pas tout seul. Après ' . $jours . ' jours, ' . (($g = self::gratuit()) ? 'les limites du plan ' . self::nom((string) $g->nom) . ' reviennent.' : 'il faut le renouveler pour garder ses avantages.') : '',
            'accepter' => 'Prendre le plan ' . $nom,
            'ignorer' => 'Ignorer et continuer à ' . self::montant($prixUnite, $devise),
            'url' => '/utilisateur/paiement/' . (int) $plan->id . '?retour=' . rawurlencode('/utilisateur/apres-abonnement/' . $type . '/' . (int) $item->id),
            'type' => $type,
            'id' => (int) $item->id,
        ];
    }

    /** Le plan payant le moins cher qui couvre ce document : son rang, son modèle et ses modifications déjà faites. */
    public static function plan(User $user, string $type, Model $item, int $modifications = 0): ?Abonnement
    {
        if (app(PlanService::class)->forUser($user)->price > 0) {
            return null;
        }
        $proprietaire = (int) $item->user_id === (int) $user->id;
        $rang = $proprietaire ? $item->newQuery()->where('user_id', $user->id)->where('id', '<=', $item->id)->count() : 0;
        $tpl = $proprietaire && $item->template_id
            ? DB::table($type === 'cv' ? 'cv_templates' : 'templates')->where('id', $item->template_id)->value('abonnement_id') : null;
        $prixModele = $tpl ? (float) DB::table('abonnements')->where('id', $tpl)->value('prix') : 0.0;

        return Abonnement::where('prix', '>', 0)->orderBy('prix')->orderBy('id')->get()->first(function ($p) use ($type, $rang, $prixModele, $modifications) {
            [$inclus, $max] = $type === 'cv' ? [$p->cv_inclus, (int) $p->nombre_cv_max] : [$p->portfolios_inclus, (int) $p->nombre_portfolios_max];
            $modifs = (int) $p->nb_tentatives_modification;

            return (bool) ($inclus ?? true) && ($max === 0 || $rang <= $max) && $prixModele <= (float) $p->prix && ($modifs === 0 || $modifications < $modifs);
        });
    }

    /** Note l'affichage (choix null) ou la réponse. Une même personne compte une fois par document et par jour. */
    public static function noter(User $user, string $type, Model $item, ?string $choix, int $modifications = 0): void
    {
        if (! Schema::hasTable('conseils_abonnement') || ($choix !== null && ! in_array($choix, self::CHOIX, true))) {
            return;
        }
        $plan = self::plan($user, $type, $item, $modifications);
        if (! $plan) {
            return;
        }
        $cle = ['user_id' => (int) $user->id, 'type' => $type, 'item_id' => (int) $item->id, 'jour' => now()->toDateString()];
        DB::table('conseils_abonnement')->insertOrIgnore($cle + ['plan_id' => (int) $plan->id]);
        if ($choix !== null) {
            DB::table('conseils_abonnement')->where($cle)->update(['choix' => $choix, 'choix_le' => now(), 'plan_id' => (int) $plan->id]);
        }
    }

    /** Résultats pour l'administration. @return array{vues:int, acceptes:int, ignores:int, payes:int, montant:float} */
    public static function bilan(int $jours = 30): array
    {
        $r = ['vues' => 0, 'acceptes' => 0, 'ignores' => 0, 'payes' => 0, 'montant' => 0.0];
        if (! Schema::hasTable('conseils_abonnement')) {
            return $r;
        }
        $q = fn () => DB::table('conseils_abonnement')->where('jour', '>=', now()->subDays($jours - 1)->toDateString());
        $r['vues'] = $q()->count();
        $r['ignores'] = $q()->where('choix', 'ignore')->count();
        $acceptes = $q()->where('choix', 'accepte')->get(['user_id', 'plan_id', 'choix_le']);
        $r['acceptes'] = $acceptes->count();
        $payes = [];
        foreach ($acceptes->chunk(500) as $lot) {
            $paiements = DB::table('paiements')->where('statut', 'succes')->whereIn('user_id', $lot->pluck('user_id')->unique()->all())
                ->where('created_at', '>=', $lot->min('choix_le'))->get(['id', 'user_id', 'abonnement_id', 'montant', 'created_at']);
            foreach ($lot as $a) {
                $fin = \Illuminate\Support\Carbon::parse($a->choix_le)->addDays(self::JOURS_ACHAT)->toDateTimeString();
                foreach ($paiements as $p) {
                    if ((int) $p->user_id === (int) $a->user_id && (int) $p->abonnement_id === (int) $a->plan_id && $p->created_at >= $a->choix_le && $p->created_at <= $fin) {
                        $payes[(int) $p->id] = (float) $p->montant;
                    }
                }
            }
        }
        $r['payes'] = count($payes);
        $r['montant'] = array_sum($payes);

        return $r;
    }

    private static function ignoreRecemment(int $userId, string $type, int $itemId): bool
    {
        return Schema::hasTable('conseils_abonnement') && DB::table('conseils_abonnement')
            ->where(['user_id' => $userId, 'type' => $type, 'item_id' => $itemId, 'choix' => 'ignore'])
            ->where('choix_le', '>', now()->subHours(self::SILENCE_HEURES))->exists();
    }

    private static function gratuit(): ?Abonnement
    {
        return Abonnement::orderBy('prix')->get()->first(fn ($p) => (float) $p->prix === 0.0);
    }

    /** « Jusqu'à 5 CV et 5 portfolios ». */
    private static function contenu(Abonnement $p): string
    {
        $cv = (bool) ($p->cv_inclus ?? true) ? (int) $p->nombre_cv_max : null;
        $pf = (bool) ($p->portfolios_inclus ?? true) ? (int) $p->nombre_portfolios_max : null;
        $s = fn (int $n) => $n > 1 ? 's' : '';
        if ($cv === 0 && $pf === 0) {
            return 'CV et portfolios illimités';
        }
        $l = array_filter([
            $cv === null ? null : ($cv === 0 ? 'CV illimités' : $cv . ' CV'),
            $pf === null ? null : ($pf === 0 ? 'portfolios illimités' : $pf . ' portfolio' . $s($pf)),
        ]);

        return ($cv === 0 || ($cv === null && $pf === 0) ? '' : 'Jusqu’à ') . implode(' et ', $l);
    }

    /** Seulement ce que le plan apporte vraiment de plus que le plan gratuit. @return list<string> */
    private static function avantages(Abonnement $p, ?Abonnement $g): array
    {
        $l = [];
        $mieux = fn (string $c) => $g && $g->$c !== null && ($p->$c === null || (int) $p->$c > (int) $g->$c);   // droits : null = illimité
        $mp = (int) $p->nb_tentatives_modification;
        $mg = (int) ($g->nb_tentatives_modification ?? 0);
        if ($mg > 0 && ($mp === 0 || $mp > $mg)) {
            $l[] = $mp === 0 ? 'Modifications illimitées, au lieu de ' . $mg : $mp . ' modifications par document, au lieu de ' . $mg;
        }
        $direct = $p->offres_temps_reel && ! ($g->offres_temps_reel ?? true);
        $alertes = $p->offres_alertes && ! ($g->offres_alertes ?? true);
        if ($direct || $alertes) {
            $l[] = $direct && $alertes ? 'Offres d’emploi cherchées en direct, avec alertes' : ($direct ? 'Offres d’emploi cherchées en direct' : 'Alertes de nouvelles offres d’emploi');
        }
        if ($p->ia_active && ! ($g->ia_active ?? true)) {
            $l[] = 'Aide de l’IA pour vos textes';
        }
        foreach (['lettres_max' => 'lettres de motivation', 'traductions_mois' => 'traductions par mois', 'adaptations_mois' => 'CV adaptés à une offre par mois'] as $c => $nom) {
            if ($mieux($c)) {
                $l[] = $p->$c === null ? ucfirst(str_replace(' par mois', '', $nom)) . ' sans limite' : (int) $p->$c . ' ' . $nom . ', au lieu de ' . (int) $g->$c;
            }
        }

        return array_slice($l, 0, 4);
    }

    private static function montant(float $n, string $devise): string
    {
        return \App\Support\Paiement\Devises::montant($n, $devise);
    }

    /** « STANDARD » s'affiche « Standard ». */
    private static function nom(string $n): string
    {
        $n = trim($n);

        return mb_strlen($n) > 3 && $n === mb_strtoupper($n) ? mb_convert_case($n, MB_CASE_TITLE) : $n;
    }
}
