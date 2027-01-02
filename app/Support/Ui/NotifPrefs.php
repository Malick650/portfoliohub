<?php

namespace App\Support\Ui;

use App\Services\Billing\PlanDroits;
use App\Support\Paiement\PaiementNotifs;
use Illuminate\Support\Facades\DB;

/** Préférences de notification d'un utilisateur (table settings, tout activé par défaut). */
class NotifPrefs
{
    public const GROUPES = [
        'Alertes' => ['push' => 'Notifications sur l’appareil (application fermée)', 'son' => 'Son', 'vibration' => 'Vibration sur téléphone', 'message' => 'Message à l’écran'],
        'Activité' => ['support' => 'Réponses du support', 'likes' => 'Nouveaux « j’aime »', 'visites_portfolio' => 'Visites de mes portfolios', 'visites_cv' => 'Visites de mes CV'],
        'Compte et offres' => ['paiements' => 'Mes paiements (réussis ou non)', 'offres' => 'Nouvelles offres d’emploi (selon le plan)', 'annonces' => 'Annonces de la plateforme'],
        'E-mails' => ['mail_offres' => 'Offres d’emploi pour vous', 'mail_annonces' => 'Annonces de la plateforme', 'mail_likes' => '« J’aime » reçus sur mes portfolios', 'mail_rappels' => 'CV ou portfolio à terminer'],
        'Page Explorer' => ['explorer' => 'Montrer mes portfolios publiés sur la page Portfolios, visible par tous'],
        'Rappels' => ['rappel_cv' => 'Créer mon premier CV', 'rappel_portfolio' => 'Créer mon premier portfolio', 'rappel_lettre' => 'Créer ma première lettre de motivation'],
    ];

    public static function lire(int $uid): array
    {
        $defaut = [];
        foreach (self::GROUPES as $options) {
            $defaut += array_fill_keys(array_keys($options), true);
        }
        $v = json_decode((string) DB::table('settings')->where('setting_key', 'notif_prefs_' . $uid)->value('setting_value'), true);

        return array_map('boolval', array_intersect_key((array) $v, $defaut)) + $defaut;
    }

    public static function changer(int $uid, string $cle, bool $actif): bool
    {
        $p = self::lire($uid);
        if (! array_key_exists($cle, $p)) {
            return false;
        }
        $p[$cle] = $actif;
        DB::table('settings')->updateOrInsert(['setting_key' => 'notif_prefs_' . $uid], ['setting_value' => json_encode($p)]);

        return true;
    }

    /** Données lues par la cloche : compteur filtré, nouveautés et rappels. */
    public static function etat($user): array
    {
        $uid = (int) $user->id;
        $p = self::lire($uid);
        $types = array_keys(array_filter(['like' => $p['likes'], 'visit' => $p['visites_portfolio'], 'cv_visit' => $p['visites_cv']]));
        $n = DB::table('portfolio_notifications')->where(['user_id' => $uid, 'is_read' => 0])->whereIn('type', $types)->count();
        $s = $p['support'] ? DB::table('support_messages')->where(['user_id' => $uid, 'sender' => 'admin', 'is_read' => 0])->count() : 0;

        $ev = [];
        $paiement = null;
        $alerte = null;
        if ($p['paiements']) {
            $paiement = PaiementNotifs::liste($uid)[0] ?? null;
            $ev['paiements'] = (int) ($paiement['maj'] ?? 0);
            $n += PaiementNotifs::nonLues($uid);
        }
        if ($p['offres'] && PlanDroits::pour($user)['offres_alertes']) {
            // ses offres à lui (CV, recherches), plus « de nouvelles offres sont disponibles » pour tout le monde (D-087)
            $alerte = \App\Services\Opportunites\Relation\Alertes::dernier($uid);
            $ev['offres'] = $alerte['id'];
        }
        if ($p['annonces']) {
            $ev['annonces'] = (int) DB::table('broadcast_recipients')->where('user_id', $uid)->max('id');
        }

        $rappels = [];
        $nouveau = $user->created_at !== null && $user->created_at->gt(now()->subDay());   // jamais de rappel le jour de l'inscription (D-143)
        foreach ($nouveau ? [] : [['rappel_cv', 'cv', 'Votre CV n’est pas encore créé.'], ['rappel_portfolio', 'portfolios', 'Vous n’avez pas encore de portfolio.'], ['rappel_lettre', 'lettres', 'Créez votre première lettre de motivation.']] as [$cle, $table, $texte]) {
            if ($p[$cle] && ! DB::table($table)->where('user_id', $uid)->exists()) {
                $rappels[] = $texte;
            }
        }

        return ['success' => true, 'uid' => $uid, 'count' => $n + $s, 'notif' => $n, 'support' => min(1, $s), 'prefs' => $p, 'ev' => $ev, 'paiement' => $paiement, 'offre' => $alerte, 'veille' => PlanDroits::pour($user)['offres_alertes'] && PlanDroits::pour($user)['offres_temps_reel'], 'rappels' => $rappels];
    }
}
