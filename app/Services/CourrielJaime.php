<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Heure;
use App\Support\Ui\NotifPrefs;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * « Quelqu'un aime votre portfolio » (D-183) : un e-mail au propriétaire, pour qu'il revienne voir son espace.
 *
 * Un « j'aime » attend dix minutes (retiré entre-temps : rien ne part), et plusieurs se regroupent : un e-mail par jour au plus et par personne,
 * entre 8 h et 20 h. Rien si la notification est déjà lue, si la personne a coupé ces e-mails, ou si l'administrateur les a arrêtés.
 * Mémoire : réglage « courriel_jaime_<compte> » (aucune table ajoutée).
 */
final class CourrielJaime
{
    private const JOUR = 86400;

    /** @return array{envoyes:int,erreurs:int} */
    public static function envoyer(int $max = 40): array
    {
        $b = ['envoyes' => 0, 'erreurs' => 0];
        $h = (int) Heure::date('G', now()->getTimestamp());
        if ($h < 8 || $h >= 20 || ! EnvoisAuto::actif('jaime')) {
            return $b;
        }
        $lignes = DB::table('portfolio_notifications as n')->join('portfolio_likes as l', fn ($j) => $j->on('l.portfolio_id', '=', 'n.portfolio_id')->on('l.user_id', '=', 'n.from_user_id'))
            ->join('portfolios as p', 'p.id', '=', 'n.portfolio_id')->join('users as u', 'u.id', '=', 'n.user_id')->join('users as f', 'f.id', '=', 'n.from_user_id')
            ->where('n.type', 'like')->where('n.is_read', 0)->whereColumn('p.user_id', 'n.user_id')->whereColumn('n.user_id', '<>', 'n.from_user_id')
            ->whereBetween('n.created_at', [now()->subDays(2), now()->subMinutes(10)])->where('p.est_publie', 1)
            ->where('u.is_active', 1)->where('u.is_blocked', 0)->where('f.is_blocked', 0)->where('u.email', '<>', '')->whereRaw('COALESCE(u.is_guest, 0) = 0')
            ->orderByDesc('n.created_at')->limit(2000)
            ->get(['n.user_id', 'n.from_user_id', 'n.portfolio_id', 'n.created_at', 'p.titre', 'u.email', 'u.fullname', 'f.fullname as de'])->groupBy('user_id');
        foreach ($lignes as $uid => $l) {
            if ($b['envoyes'] >= $max || $b['erreurs'] >= 5) {
                break;
            }
            try {
                $b['envoyes'] += self::un((int) $uid, $l) ? 1 : 0;
            } catch (\Throwable $e) {
                $b['erreurs']++;
                Log::warning('[courriel j’aime] ' . $e->getMessage());
            }
        }

        return $b;
    }

    private static function un(int $uid, \Illuminate\Support\Collection $l): bool
    {
        $cle = 'courriel_jaime_' . $uid;
        $avant = DB::table('settings')->where('setting_key', $cle)->value('setting_value');
        $m = (array) json_decode((string) $avant, true) + ['t' => 0, 'vus' => []];
        // un même compte qui retire puis remet son « j'aime » ne fait pas repartir un e-mail
        $neufs = $l->filter(fn ($x) => ! in_array($x->portfolio_id . ':' . $x->from_user_id, $m['vus'], true));
        if ($neufs->isEmpty() || $m['t'] > now()->getTimestamp() - self::JOUR || ! NotifPrefs::lire($uid)['likes']) {
            return false;
        }
        $p = $neufs->first();
        $gens = $neufs->unique('from_user_id')->values();
        $n = $gens->count();
        $qui = self::prenom((string) $gens[0]->de);
        $sujet = $n === 1 ? ($qui ?? 'Une personne') . ' aime votre portfolio' : $n . ' personnes aiment votre portfolio';
        $total = DB::table('portfolio_likes')->where('portfolio_id', $p->portfolio_id)->count();
        $vues = (int) rescue(fn () => DB::table('portfolio_visites')->where('portfolio_id', $p->portfolio_id)->count(), 0, false);
        // inscrit AVANT l'envoi : une panne fait perdre un message, jamais envoyer deux fois le même
        $vus = array_slice(array_merge($m['vus'], $neufs->map(fn ($x) => $x->portfolio_id . ':' . $x->from_user_id)->all()), -200);
        DB::table('settings')->updateOrInsert(['setting_key' => $cle], ['setting_value' => json_encode(['t' => now()->getTimestamp(), 'vus' => $vus])]);
        try {
            return Courriel::envoyer((string) $p->email, (string) $p->fullname, $sujet, [
                'titre' => $sujet,
                'intro' => 'Bonjour ' . Courriel::prenom((string) $p->fullname) . ', votre travail a été remarqué sur la page Portfolios de ' . \App\Models\Setting::platformName() . '.',
                'champs' => array_filter(['Portfolio' => mb_substr(trim((string) $p->titre), 0, 80), '« J’aime » reçus' => (string) $total, 'Visites' => $vues > 1 ? number_format($vues, 0, ',', "\u{00A0}") : '']),
                'texte' => 'Profitez-en pour le tenir à jour : un nouveau projet, une expérience récente ou une meilleure photo, et les prochains visiteurs verront votre meilleur travail.',
                'bouton' => ['Voir qui aime mon portfolio', Courriel::site('utilisateur/notifications')],
                'note' => 'Un seul e-mail de ce type par jour au plus.',
                'pourquoi' => 'Vous recevez cet e-mail parce que votre portfolio est visible sur la page Portfolios.',
            ], 'jaime', $uid);
        } catch (\Throwable $e) {
            DB::table('settings')->where('setting_key', $cle)->update(['setting_value' => $avant ?? '{}']);   // refusé par le serveur d'envoi : nouvel essai plus tard
            throw $e;
        }
    }

    /** Prénom de la personne, seulement s'il ressemble à un prénom : jamais un lien ou une publicité glissés dans un nom de compte. */
    public static function prenom(string $nom): ?string
    {
        $p = Courriel::prenom($nom);

        return preg_match('/^\p{L}[\p{L}\'’-]{1,24}$/u', $p) ? mb_convert_case($p, MB_CASE_TITLE) : null;
    }
}
