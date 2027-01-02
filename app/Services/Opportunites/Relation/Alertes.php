<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Relation;

use App\Services\Courriel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Alertes « De l'offre vers les candidats » (§ 12.1). Travaille sur la base uniquement (aucune API de recherche).
 *  - une seule alerte par utilisateur et par offre (alertes_envoyees, clé unique) ;
 *  - au plus un message groupé par utilisateur toutes les 6 heures (« 3 nouvelles offres correspondent à ton profil ») :
 *    les alertes en attente sont regroupées dès que le dernier message date de plus de 6 h (ici ou dans opportunites:apprendre) ;
 *  - canal : notification dans la plateforme (page des offres), e-mail si l'utilisateur l'a choisi.
 *    WhatsApp : seulement par la passerelle officielle et avec consentement (pas encore proposé).
 */
final class Alertes
{
    public const INTERVALLE_H = 6;

    public static function pret(): bool
    {
        return Schema::hasTable('alertes_envoyees') && Schema::hasTable('alertes_groupes');
    }

    /**
     * Nouvelles offres (d'une chasse, d'un dépôt, d'un message WhatsApp) : alertes des profils qui correspondent.
     *
     * @param  list<int>  $offreIds
     * @return int nombre d'alertes créées
     */
    public static function pourOffres(array $offreIds): int
    {
        if (! self::pret()) {
            return 0;
        }
        $n = 0;
        $users = [];
        foreach (array_slice(array_unique(array_map('intval', $offreIds)), 0, 200) as $id) {
            $o = DB::table('job_offers')->where('id', $id)->first();
            if ($o && \App\Services\Jobs\JobSearchEngine::pasUneOffre($o)) {
                continue;   // jamais de notification pour un article ou un CV (D-132)
            }
            foreach (Correspondance::pourOffre($id, 'alertes') as $m) {
                if (! \App\Services\Billing\PlanDroits::alertesPermises((int) $m['user_id'])) {
                    continue;   // plan sans alertes (D-047)
                }
                $n += DB::table('alertes_envoyees')->insertOrIgnore(['user_id' => $m['user_id'], 'offre_id' => $id, 'note' => $m['note'], 'created_at' => now()]);
                $users[$m['user_id']] = true;
            }
        }
        foreach (array_keys($users) as $uid) {
            self::regrouper($uid);
        }

        return $n;
    }

    /** Met les alertes de ces offres dans la file (après une chasse, un dépôt, un message WhatsApp). */
    public static function planifier(array $offreIds): void
    {
        $offreIds = array_values(array_filter(array_map('intval', $offreIds)));
        if ($offreIds === [] || ! self::pret()) {
            return;
        }
        try {
            \App\Jobs\Opportunites\TacheAlertes::dispatch($offreIds)->onConnection(\App\Services\Opportunites\Orchestration\Chasse::CONNEXION)
                ->onQueue(\App\Services\Opportunites\Orchestration\Chasse::FILE);
        } catch (\Throwable $e) {
            Log::notice('[alertes] ' . $e->getMessage());
        }
    }

    /** Regroupe les alertes en attente d'un utilisateur si son dernier message date de plus de 6 h. Renvoie l'id du groupe créé. */
    public static function regrouper(int $userId): ?int
    {
        $dernier = DB::table('alertes_groupes')->where('user_id', $userId)->max('created_at');
        if ($dernier && strtotime((string) $dernier) > time() - self::INTERVALLE_H * 3600) {
            return null;
        }
        $attente = DB::table('alertes_envoyees')->where('user_id', $userId)->whereNull('groupe_id')->orderByDesc('note')->pluck('offre_id')->map(fn ($i) => (int) $i)->all();
        if ($attente === []) {
            return null;
        }
        $gid = (int) DB::table('alertes_groupes')->insertGetId(['user_id' => $userId, 'nb' => count($attente), 'offres' => json_encode($attente), 'lu' => false, 'created_at' => now()]);
        DB::table('alertes_envoyees')->where('user_id', $userId)->whereNull('groupe_id')->whereIn('offre_id', $attente)->update(['groupe_id' => $gid]);
        self::courriel($userId, $gid, $attente);
        try {
            \App\Services\PushService::pour($userId);   // sur le téléphone tout de suite, application fermée (D-087)
        } catch (\Throwable $e) {
            Log::notice('[alertes] notification : ' . $e->getMessage());
        }

        return $gid;
    }

    /** Toutes les heures (opportunites:apprendre) : les alertes restées en attente partent quand les 6 h sont écoulées. */
    public static function regrouperTout(): int
    {
        if (! self::pret()) {
            return 0;
        }
        $n = 0;
        foreach (DB::table('alertes_envoyees')->whereNull('groupe_id')->distinct()->limit(5000)->pluck('user_id') as $uid) {
            $n += self::regrouper((int) $uid) !== null ? 1 : 0;
        }

        return $n;
    }

    private static function courriel(int $userId, int $gid, array $offres): void
    {
        $p = DB::table('profils_recherche')->where('user_id', $userId)->first(['alertes_email']);
        if (! $p || ! (bool) $p->alertes_email) {
            return;
        }
        $u = DB::table('users')->where('id', $userId)->first();
        $n = count($offres);
        $liste = DB::table('job_offers')->whereIn('id', array_slice($offres, 0, 5))->get(['titre', 'employeur', 'lieu'])
            ->map(fn ($o) => $o->titre . ($o->employeur ? ', ' . $o->employeur : '') . ($o->lieu ? ' (' . $o->lieu . ')' : ''))->all();
        try {
            if (! $u || ! Courriel::envoyer((string) $u->email, (string) ($u->fullname ?? ''), $n > 1 ? $n . ' nouvelles offres pour vous' : 'Une nouvelle offre pour vous : ' . ($liste[0] ?? ''), [
                'titre' => $n > 1 ? $n . ' nouvelles offres correspondent à votre profil' : 'Une nouvelle offre correspond à votre profil', 'liste' => $liste,
                'texte' => 'Ouvrez l’annonce pour lire tous les détails et postuler.', 'bouton' => [$n > 1 ? 'Voir les offres' : 'Voir l’offre', Courriel::site('utilisateur/offres-emploi')],
                'pourquoi' => 'Vous recevez cet e-mail parce que vous avez demandé à être prévenu des nouvelles offres.',
            ], 'offres', $userId)) {
                return;
            }
            DB::table('alertes_groupes')->where('id', $gid)->update(['email_envoye' => true]);
        } catch (\Throwable $e) {
            Log::notice('[alertes] ' . $e->getMessage());
        }
    }

    /** Dernier message d'alertes : numéro et texte de la notification (« 3 offres pour vous : Comptable à Lomé, … »). @return array{id:int,texte:string} */
    public static function dernier(int $userId): array
    {
        $g = self::pret() ? DB::table('alertes_groupes')->where('user_id', $userId)->orderByDesc('id')->first(['id', 'offres']) : null;
        if (! $g) {
            return ['id' => 0, 'texte' => ''];
        }
        $ids = array_map('intval', (array) json_decode((string) $g->offres, true));
        $o = DB::table('job_offers')->whereIn('id', array_slice($ids, 0, 3))->where('statut', 'actif')->get(['id', 'titre', 'lieu'])->sortBy(fn ($x) => array_search((int) $x->id, $ids, true))
            ->map(fn ($x) => mb_strimwidth((string) $x->titre, 0, 48, '…') . ((string) $x->lieu !== '' ? ' (' . mb_strimwidth((string) $x->lieu, 0, 24, '…') . ')' : ''))->take(2)->implode(', ');
        $n = count($ids);

        return ['id' => (int) $g->id, 'texte' => ($n > 1 ? $n . ' nouvelles offres pour vous' : 'Une nouvelle offre pour vous') . ($o !== '' ? ' : ' . $o : '') . '.'];
    }

    /** Messages non lus de l'utilisateur, pour la page des offres. */
    public static function nonLues(int $userId): array
    {
        if (! self::pret()) {
            return ['nb' => 0, 'offres' => []];
        }
        $ids = [];
        foreach (DB::table('alertes_groupes')->where(['user_id' => $userId, 'lu' => false])->orderByDesc('id')->limit(10)->pluck('offres') as $json) {
            foreach ((array) json_decode((string) $json, true) as $id) {
                $ids[(int) $id] = true;
            }
        }
        $actives = $ids ? DB::table('job_offers')->whereIn('id', array_keys($ids))->where('statut', 'actif')->pluck('id')->map(fn ($i) => (int) $i)->all() : [];

        return ['nb' => count($actives), 'offres' => $actives];
    }

    public static function marquerLues(int $userId): void
    {
        if (self::pret()) {
            DB::table('alertes_groupes')->where(['user_id' => $userId, 'lu' => false])->update(['lu' => true]);
        }
    }
}
