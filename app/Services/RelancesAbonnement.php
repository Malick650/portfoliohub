<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Services\Billing\PlanService;
use App\Support\Heure;
use App\Support\Paiement\Devises;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * E-mails liés à l'abonnement (D-143) : fin proche, fin atteinte, paiement abandonné, proposition de formule.
 *
 * Règles anti-gêne : envoi entre 8 h et 20 h (heure du Bénin) ; chaque message part une seule fois ; une personne ne reçoit jamais deux rappels
 * en moins de 48 heures, rappels de CV et de portfolio compris ; les rappels et propositions portent le lien de désinscription.
 * La fin d'un abonnement payé est une information due au client : elle part même s'il a coupé les rappels.
 * Mémoire des envois : réglage « relances_abo_<compte> » (aucune table ajoutée).
 */
final class RelancesAbonnement
{
    private const REUSSIS = ['succes', 'success'];

    private const ACHATS = [
        'abonnement' => ['paiements', 'abonnement_id'],
        'cv' => ['paiement_cv', 'cv_slug'],
        'portfolio' => ['paiement', 'portfolio_slug'],
    ];

    /** @return array{fin:int,abandon:int,offre:int,erreurs:int} */
    public static function envoyer(int $max = 40): array
    {
        $b = ['fin' => 0, 'abandon' => 0, 'offre' => 0, 'erreurs' => 0];
        $h = (int) Heure::date('G', now()->getTimestamp());
        if ($h < 8 || $h >= 20) {
            return $b;
        }
        foreach (['fin' => self::fins(), 'abandon' => self::abandons(), 'offre' => self::offres()] as $sorte => $messages) {
            if (! EnvoisAuto::actif($sorte)) {
                continue;   // arrêté par l'administrateur (D-145)
            }
            foreach ($messages as $m) {
                if (array_sum($b) >= $max || $b['erreurs'] >= 5) {
                    break 2;
                }
                try {
                    if (self::partir($m)) {
                        $b[$sorte]++;
                    }
                } catch (\Throwable $e) {
                    $b['erreurs']++;
                    Log::warning('[relances abonnement] ' . $e->getMessage());
                }
            }
        }

        return $b;
    }

    private static function comptes(): \Illuminate\Database\Query\Builder
    {
        return DB::table('users as u')->where('u.role', User::ROLE_USER)->where('u.is_active', 1)->where('u.is_blocked', 0)
            ->where('u.email', '<>', '')->whereRaw('COALESCE(u.is_guest, 0) = 0');
    }

    /** Abonnement qui se termine dans trois jours au plus, ou terminé depuis trois jours au plus. */
    private static function fins(): \Generator
    {
        $lignes = self::comptes()->join('abonnements as a', 'a.id', '=', 'u.plan')->where('a.duree_jours', '>', 0)
            ->whereBetween('u.plan_end_date', [now()->subDays(3), now()->addDays(3)])
            ->orderBy('u.plan_end_date')->limit(300)->get(['u.id', 'u.fullname', 'u.email', 'u.plan_end_date', 'a.id as plan_id', 'a.nom', 'a.prix']);
        foreach ($lignes as $l) {
            $payant = (float) $l->prix > 0;   // un plan à 0 limité dans le temps ne se renouvelle pas
            $finie = strtotime((string) $l->plan_end_date) <= time();
            $jour = Heure::date('d/m/Y', (string) $l->plan_end_date);
            yield self::message($l, ($finie ? 'fin:' : 'bientot:') . substr((string) $l->plan_end_date, 0, 10), '', $finie ? 'Votre abonnement ' . $l->nom . ' est terminé' : 'Votre abonnement ' . $l->nom . ' se termine le ' . $jour, [
                'titre' => $finie ? 'Votre abonnement est terminé' : 'Votre abonnement se termine bientôt',
                'champs' => ['Abonnement' => (string) $l->nom, $finie ? 'Terminé le' : 'Se termine le' => $jour],
                'texte' => $finie
                    ? "Vos CV, portfolios et lettres restent enregistrés : rien n’est effacé.\nPour retrouver tous vos avantages, " . ($payant ? 'renouvelez votre abonnement.' : 'choisissez un abonnement.')
                    : "Rien ne sera prélevé automatiquement." . ($payant ? "\nSi vous le renouvelez avant cette date, les jours restants s’ajoutent au nouveau." : ''),
                'bouton' => $payant ? ['Renouveler mon abonnement', Courriel::site('utilisateur/paiement/' . (int) $l->plan_id)] : ['Voir les abonnements', Courriel::site('utilisateur/abonnement')],
                'pourquoi' => 'Vous recevez cet e-mail parce que vous avez un abonnement sur le site.',
            ]);
        }
    }

    /**
     * Comptes qui ont un plan payant sans date de fin et sans aucun paiement réussi (ancien défaut de l'inscription) : ils gardent leur accès $jours jours
     * et sont prévenus (D-145). Relancer est sans effet sur un compte déjà traité ; un envoi en panne laisse le compte intact pour le passage suivant.
     *
     * @return array{concernes:int,dates:int,envoyes:int,erreurs:int}
     */
    public static function finNonPayes(int $jours, int $max, bool $appliquer): array
    {
        $lignes = self::comptes()->join('abonnements as a', 'a.id', '=', 'u.plan')->where('a.prix', '>', 0)->where('a.duree_jours', '>', 0)->whereNull('u.plan_end_date')
            ->whereNotExists(fn ($q) => $q->from('paiements as p')->whereColumn('p.user_id', 'u.id')->whereIn('p.statut', self::REUSSIS))
            ->orderBy('u.id')->get(['u.id', 'u.fullname', 'u.email', 'a.id as plan_id', 'a.nom']);
        $b = ['concernes' => count($lignes), 'dates' => 0, 'envoyes' => 0, 'erreurs' => 0];
        if (! $appliquer) {
            return $b;
        }
        $fin = now()->addDays($jours)->endOfDay()->startOfSecond();
        $jour = Heure::date('d/m/Y', $fin->toDateTimeString());
        foreach ($lignes->take($max) as $l) {
            if ($b['erreurs'] >= 5) {
                break;
            }
            try {
                if (EnvoisAuto::actif('depart') && self::partir(self::message($l, 'depart', '', 'Votre abonnement ' . $l->nom . ' reste ouvert jusqu’au ' . $jour, [
                    'titre' => 'Votre abonnement a maintenant une date de fin',
                    'champs' => ['Abonnement' => (string) $l->nom, 'Ouvert jusqu’au' => $jour],
                    'texte' => "Depuis votre inscription, vous utilisez cet abonnement sans l’avoir payé. Il reste ouvert jusqu’à cette date, et vous n’avez rien à payer pour cette période.\n"
                        . "Rien ne sera prélevé. Après cette date, vos CV, portfolios et lettres restent enregistrés.\nPour continuer ensuite, choisissez un abonnement ou payez seulement ce que vous utilisez.",
                    'bouton' => ['Voir les abonnements', Courriel::site('utilisateur/abonnement')],
                    'pourquoi' => 'Vous recevez cet e-mail parce que votre compte a cet abonnement.',
                ]))) {
                    $b['envoyes']++;
                }
            } catch (\Throwable $e) {
                $b['erreurs']++;
                Log::warning('[fin non payés] ' . $e->getMessage());

                continue;
            }
            $b['dates'] += DB::table('users')->where('id', $l->id)->where('plan', $l->plan_id)->whereNull('plan_end_date')->update(['plan_end_date' => $fin]);
            \App\Services\Payment\IntegritePaiements::scellerFormule((int) $l->id);
        }

        return $b;
    }

    /** Paiement réel commencé il y a 3 heures à 3 jours, jamais terminé, sans achat réussi depuis. */
    private static function abandons(): \Generator
    {
        foreach (self::ACHATS as $sorte => [$table, $objet]) {
            $vus = [];
            $lignes = DB::table($table)->where('mode', 'Live')->whereNotIn('statut', self::REUSSIS)
                ->whereBetween('created_at', [now()->subDays(3), now()->subHours(3)])->orderByDesc('id')->limit(300)->get();
            foreach ($lignes as $p) {
                $uid = (int) (($p->collab_user_id ?? null) ?: $p->user_id);
                $cible = (string) $p->$objet;
                if ($cible === '' || isset($vus["$uid:$cible"])) {
                    continue;
                }
                $vus["$uid:$cible"] = true;
                if (DB::table($table)->where('user_id', $p->user_id)->where($objet, $p->$objet)->whereIn('statut', self::REUSSIS)->where('created_at', '>=', $p->created_at)->exists()) {
                    continue;
                }
                $u = self::comptes()->leftJoin('abonnements as a', 'a.id', '=', 'u.plan')->where('u.id', $uid)->first(['u.id', 'u.fullname', 'u.email', 'u.plan_end_date', 'a.prix']);
                // Abonné entre-temps : le document est compris dans sa formule, il n'y a plus rien à payer.
                if (! $u || ((float) $u->prix > 0 && (! $u->plan_end_date || strtotime((string) $u->plan_end_date) > time()))) {
                    continue;
                }
                [$quoi, $lien] = ($p->service ?? null) ? ['le service « ' . \App\Services\Billing\Tarifs::nom((string) $p->service) . ' »', 'utilisateur/service/' . $p->service] : match ($sorte) {
                    'abonnement' => ['votre abonnement ' . DB::table('abonnements')->where('id', $p->abonnement_id)->value('nom'), 'utilisateur/paiement/' . (int) $p->abonnement_id],
                    'cv' => ['votre CV', 'utilisateur/payer_cv/' . rawurlencode($cible)],
                    default => ['votre portfolio', 'utilisateur/payer/' . rawurlencode($cible)],
                };
                yield self::message($u, "abandon:$sorte:$cible", 'rappels', 'Votre paiement n’est pas terminé', [
                    'titre' => 'Votre paiement n’est pas terminé',
                    'champs' => ['Achat' => ucfirst(trim($quoi)), 'Montant' => Devises::montant($p->montant, $p->devise)],
                    'texte' => "Le paiement commencé pour $quoi n’a pas abouti. Vous pouvez le reprendre en un clic, avec le même moyen de paiement ou un autre.",
                    'bouton' => ['Reprendre le paiement', Courriel::site($lien)],
                    'note' => 'Si votre compte a déjà été débité, ne payez pas une deuxième fois : écrivez au support, nous vérifions avec vous.',
                ]);
            }
        }
    }

    /** Compte sans abonnement payant : ce qu'une formule apporte, deux fois au plus (5 jours puis 21 jours après l'inscription). */
    private static function offres(): \Generator
    {
        $plan = DB::table('abonnements')->where('prix', '>', 0)->orderBy('prix')->first();
        if (! $plan) {
            return;
        }
        $lignes = self::comptes()->leftJoin('abonnements as a', 'a.id', '=', 'u.plan')->where(fn ($q) => $q->whereNull('a.prix')->orWhere('a.prix', 0))
            ->whereBetween('u.created_at', [now()->subDays(45), now()->subDays(5)])->orderByDesc('u.id')->limit(300)->get(['u.id', 'u.fullname', 'u.email', 'u.created_at']);
        foreach ($lignes as $l) {
            $n = strtotime((string) $l->created_at) <= time() - 21 * 86400 ? 2 : 1;
            yield self::message($l, 'offre:' . $n, 'annonces', $n === 1 ? 'Ce que l’abonnement ' . $plan->nom . ' vous apporte' : 'Allez plus loin avec l’abonnement ' . $plan->nom, [
                'titre' => 'L’abonnement ' . $plan->nom,
                'texte' => 'Il coûte ' . Devises::prix($plan->prix, $plan->devise ?? 'XOF') . ((int) $plan->duree_jours > 0 ? ' pour ' . (int) $plan->duree_jours . ' jours' : ', sans limite de durée')
                    . '. Rien n’est prélevé automatiquement à la fin.',
                'liste' => PlanService::avantages($plan),
                'bouton' => ['Voir les abonnements', Courriel::site('utilisateur/abonnement')],
            ]);
        }
    }

    /** @return array{u:object,cle:string,type:string,sujet:string,c:array} */
    private static function message(object $u, string $cle, string $type, string $sujet, array $c): array
    {
        return ['u' => $u, 'cle' => $cle, 'type' => $type, 'sujet' => $sujet, 'c' => $c + ['intro' => 'Bonjour ' . Courriel::prenom((string) $u->fullname) . ',']];
    }

    private static function partir(array $m): bool
    {
        $uid = (int) $m['u']->id;
        $reglage = 'relances_abo_' . $uid;
        $envois = (array) json_decode((string) DB::table('settings')->where('setting_key', $reglage)->value('setting_value'), true);
        if (isset($envois[$m['cle']]) || ($m['type'] !== '' && self::recent($uid, $envois))) {
            return false;
        }
        // Inscrit AVANT l'envoi : une panne au mauvais moment fait perdre un rappel, jamais envoyer deux fois le même.
        $envois[$m['cle']] = time();
        self::memoriser($reglage, $envois);
        try {
            $parti = Courriel::envoyer((string) $m['u']->email, (string) $m['u']->fullname, $m['sujet'], $m['c'], $m['type'], $uid);
        } catch (\Throwable $e) {
            unset($envois[$m['cle']]);   // le serveur d'envoi a refusé : nouvel essai au prochain passage
            self::memoriser($reglage, $envois);
            throw $e;
        }

        return $parti;
    }

    private static function memoriser(string $reglage, array $envois): void
    {
        DB::table('settings')->updateOrInsert(['setting_key' => $reglage], ['setting_value' => json_encode(array_slice($envois, -60, null, true))]);
    }

    private static function recent(int $uid, array $envois): bool
    {
        if ($envois && max($envois) > time() - 48 * 3600) {
            return true;
        }
        foreach (['cv_relance_log', 'portfolio_relance_log'] as $j) {
            if (DB::table($j)->where('user_id', $uid)->where('sent_at', '>', now()->subHours(48))->exists()) {
                return true;
            }
        }

        return false;
    }

    /** Un e-mail d'abonnement est-il parti il y a moins de 48 heures ? Lu par les rappels de CV et de portfolio. */
    public static function recemment(int $uid): bool
    {
        $envois = (array) json_decode((string) DB::table('settings')->where('setting_key', 'relances_abo_' . $uid)->value('setting_value'), true);

        return $envois && max($envois) > time() - 48 * 3600;
    }
}
