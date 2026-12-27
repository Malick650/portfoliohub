<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Annonce de l'administration (D-096) : elle apparaît tout de suite chez chaque destinataire (cloche, appareil), puis les e-mails partent.
 * Jusqu'à dix personnes, l'administrateur attend le résultat exact ; au-delà, l'envoi continue après la réponse et la page ne reste pas bloquée.
 */
final class Diffusion
{
    private const DIRECT = 10;

    /** @param list<array{id:int|string,fullname:?string,email:?string}> $personnes @return array{sent:int,failed:int,message:string} */
    public static function envoyer(int $id, array $personnes): array
    {
        $d = DB::table('broadcasts')->find($id);
        if (! $d || $personnes === []) {
            return ['sent' => 0, 'failed' => 0, 'message' => 'Aucun destinataire.'];
        }
        foreach (array_chunk($personnes, 500) as $lot) {
            DB::table('broadcast_recipients')->upsert(array_map(fn ($p) => ['broadcast_id' => $id, 'user_id' => (int) $p['id'], 'sent_at' => now()], $lot), ['broadcast_id', 'user_id'], ['sent_at']);
        }
        $n = count($personnes);
        $publiee = 'Annonce publiée pour ' . $n . ($n > 1 ? ' personnes.' : ' personne.');
        if ($n > self::DIRECT) {
            \Illuminate\Support\defer(fn () => self::courriels($d, $personnes));

            return ['sent' => $n, 'failed' => 0, 'message' => $publiee . ' Les e-mails partent en ce moment.'];
        }
        [$envoyes, $refus, $echecs] = self::courriels($d, $personnes);

        return ['sent' => $n, 'failed' => $echecs, 'message' => $publiee . ' E-mails envoyés : ' . $envoyes . '.' . ($refus ? ' Sans e-mail à leur demande : ' . $refus . '.' : '') . ($echecs ? ' En échec : ' . $echecs . '.' : '')];
    }

    /** @return array{0:int,1:int,2:int} envoyés, désinscrits, échecs */
    private static function courriels(object $d, array $personnes): array
    {
        @set_time_limit(0);
        ignore_user_abort(true);
        $r = [0, 0, 0];
        $suite = 0;
        foreach ($personnes as $p) {
            try {
                $ok = Courriel::envoyer((string) $p['email'], (string) $p['fullname'], (string) $d->title, ['titre' => (string) $d->title, 'texte' => (string) $d->message,
                    'image' => $d->image_path ? Courriel::site((string) $d->image_path) : '', 'bouton' => ['Ouvrir mon espace', Courriel::site('utilisateur/dashboard')]], 'annonces', (int) $p['id']);
                $r[$ok ? 0 : 1]++;
                $suite = 0;
            } catch (\Throwable $e) {
                $r[2]++;
                Log::warning('[diffusion] ' . $e->getMessage());
                if (++$suite >= 5) {   // serveur d'e-mail en panne : inutile d'insister sur les centaines suivantes
                    $r[2] += max(0, count($personnes) - array_sum($r));
                    break;
                }
            }
        }
        if ($r[2] > 0) {
            Log::error('Annonce ' . $d->id . ' : ' . $r[2] . ' e-mail(s) non envoyé(s) sur ' . count($personnes) . '.');
        }

        return $r;
    }
}
