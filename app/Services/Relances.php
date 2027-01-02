<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Rappel par e-mail d'un CV ou d'un portfolio enregistré mais pas encore en ligne (D-096).
 * Avant : un message TOUTES LES HEURES pendant 30 jours, ce qui faisait classer le site en indésirable. Maintenant : trois au plus par
 * document (après 1 jour, puis 3, puis 7), jamais deux dans les mêmes 48 heures pour une personne, et plus aucun si elle se désinscrit.
 */
final class Relances
{
    private const JOURS = [1, 3, 7];

    private const SORTES = [
        'cv' => ['cv', 'cv_relance_log', 'cv_id', '/utilisateur/payer_cv/', 'Votre CV', 'CV'],
        'portfolio' => ['portfolios', 'portfolio_relance_log', 'portfolio_id', '/utilisateur/payer/', 'Votre portfolio', 'portfolio'],
    ];

    /** @return array{envoyes:int,erreurs:int} */
    public static function envoyer(string $sorte, int $max = 60): array
    {
        if (! EnvoisAuto::actif($sorte)) {
            return ['envoyes' => 0, 'erreurs' => 0];   // arrêté par l'administrateur (D-145)
        }
        [$table, $journal, $cle, $lien, $quoi, $mot] = self::SORTES[$sorte];
        $lignes = DB::table($table . ' as d')->join('users as u', 'u.id', '=', 'd.user_id')->leftJoin('abonnements as a', 'a.id', '=', 'u.plan')
            ->where('d.est_publie', 0)->where(fn ($q) => $q->whereNull('a.prix')->orWhere('a.prix', 0))
            ->where('u.is_active', 1)->where('u.is_blocked', 0)->where('u.email', '<>', '')
            ->whereRaw('COALESCE(u.is_guest, 0) = 0')   // comptes visiteurs (D-040) : adresse fictive, pas de relance
            ->whereBetween('d.updated_at', [now()->subDays(30), now()->subDays(self::JOURS[0])])
            ->orderByDesc('d.updated_at')->limit(400)->get(['u.id as uid', 'u.fullname', 'u.email', 'd.id', 'd.slug']);
        $envoyes = $erreurs = 0;
        $vus = [];
        foreach ($lignes as $l) {
            if ($envoyes >= $max || $erreurs >= 5) {
                break;
            }
            $uid = (int) $l->uid;
            if (isset($vus[$uid]) || ! self::moment($uid, $journal, $cle, (int) $l->id)) {
                continue;
            }
            $vus[$uid] = true;
            $n = DB::table($journal)->where([$cle => $l->id, 'user_id' => $uid])->count();
            try {
                $parti = Courriel::envoyer((string) $l->email, (string) $l->fullname, $n === 0 ? "$quoi est enregistré, il reste à le mettre en ligne" : "$quoi vous attend toujours", [
                    'titre' => $quoi . ' est prêt à être mis en ligne',
                    'intro' => 'Bonjour ' . Courriel::prenom((string) $l->fullname) . ', tout ce que vous avez écrit est bien enregistré.',
                    'texte' => $sorte === 'cv' ? 'Une fois en ligne, il a son propre lien à envoyer aux recruteurs, vous pouvez le télécharger, et vous voyez combien de fois il est consulté.'
                        : 'Une fois en ligne, il a sa propre adresse à partager, et vous voyez combien de personnes le visitent.',
                    'bouton' => ["Mettre mon $mot en ligne", Courriel::site($lien . rawurlencode((string) $l->slug))],
                    'note' => 'Une question ? Le support vous répond depuis votre espace.',
                ], 'rappels', $uid);
                if ($parti) {
                    DB::table($journal)->insert(['user_id' => $uid, $cle => $l->id, 'sent_at' => now()]);
                    $envoyes++;
                }
            } catch (\Throwable $e) {
                $erreurs++;
                Log::warning('[relances] ' . $e->getMessage());
            }
        }

        return ['envoyes' => $envoyes, 'erreurs' => $erreurs];
    }

    private static function moment(int $uid, string $journal, string $cle, int $id): bool
    {
        if (RelancesAbonnement::recemment($uid)) {
            return false;   // un e-mail d'abonnement compte aussi (D-143)
        }
        foreach (self::SORTES as [, $j]) {   // un rappel de CV compte aussi pour le portfolio : jamais deux messages coup sur coup
            if (DB::table($j)->where('user_id', $uid)->where('sent_at', '>', now()->subHours(48))->exists()) {
                return false;
            }
        }
        $deja = DB::table($journal)->where([$cle => $id, 'user_id' => $uid])->selectRaw('COUNT(*) as n, MAX(sent_at) as m')->first();
        $n = (int) $deja->n;

        return $n < count(self::JOURS) && ($n === 0 || strtotime((string) $deja->m) <= now()->subDays(self::JOURS[$n])->getTimestamp());
    }
}
