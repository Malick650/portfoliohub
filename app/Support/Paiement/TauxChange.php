<?php

declare(strict_types=1);

namespace App\Support\Paiement;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/**
 * D-103 — Taux officiels du jour (Banque centrale européenne, unités pour 1 euro), utilisés seulement pour AFFICHER un total dans une autre devise.
 * Le franc CFA étant lié à l'euro par une parité fixe, le taux obtenu est exact, sans intermédiaire. Jamais utilisé pour décider d'un paiement ou d'un retrait.
 */
final class TauxChange
{
    public const SOURCE = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';
    public const DEVISES = ['USD', 'GBP', 'CAD', 'CHF'];
    /** Au-delà, le taux est trop vieux pour être montré : l'affichage revient au franc CFA. (Pas de publication les week-ends et jours fériés.) */
    private const JOURS = 10;

    /** @return array{date:string, taux:array<string,float>}|null */
    public static function lire(): ?array
    {
        $t = json_decode((string) Setting::value('taux_change', ''), true);

        return is_array($t) && isset($t['date'], $t['taux']) && is_array($t['taux']) && self::frais((string) $t['date']) ? $t : null;
    }

    public static function pour(string $code): ?float
    {
        $v = self::lire()['taux'][$code] ?? null;

        return is_numeric($v) && $v > 0 ? (float) $v : null;
    }

    /** Relit les taux du jour. En cas d'échec ou de valeur anormale, les derniers taux bons sont gardés. */
    public static function actualiser(): bool
    {
        try {
            $r = Http::connectTimeout(5)->timeout(12)->get(self::SOURCE);
            $x = $r->successful() ? $r->body() : '';
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
        if (! preg_match('/time=[\'"](\d{4}-\d{2}-\d{2})[\'"]/', $x, $d) || ! self::frais($d[1])) {
            return false;
        }
        $avant = json_decode((string) Setting::value('taux_change', ''), true)['taux'] ?? [];
        $taux = [];
        foreach (self::DEVISES as $c) {
            if (! preg_match('/currency=[\'"]' . $c . '[\'"]\s+rate=[\'"](\d+(?:\.\d+)?)[\'"]/', $x, $m) || (float) $m[1] <= 0) {
                return false;
            }
            $taux[$c] = (float) $m[1];
            // Aucune de ces monnaies ne varie d'un quart en un jour : une telle valeur est une erreur de lecture.
            if (! empty($avant[$c]) && abs($taux[$c] / (float) $avant[$c] - 1) > 0.25) {
                return false;
            }
        }
        Setting::put('taux_change', json_encode(['date' => $d[1], 'taux' => $taux, 'lu' => time()]));
        Devises::oublier();
        rescue(fn () => PrixSaisis::suivreLesTaux());   // D-157

        return true;
    }

    /** Taux déjà relu depuis moins de douze heures ? */
    public static function duJourLu(): bool
    {
        return self::lire() !== null && (int) (json_decode((string) Setting::value('taux_change', ''), true)['lu'] ?? 0) > time() - 43200;
    }

    /** Lancé chaque jour ; aucun appel quand aucune devise choisie ni aucun prix tapé ne dépend d'un taux. */
    public static function duJour(): void
    {
        if (array_intersect([Setting::value('devise_site', ''), Setting::value('devise_affichage', 'XOF')], self::DEVISES) !== [] || PrixSaisis::lire() !== []) {
            self::actualiser();
        }
    }

    private static function frais(string $date): bool
    {
        $t = strtotime($date . ' 12:00:00 UTC');

        return $t !== false && $t <= time() + 86400 && $t >= time() - self::JOURS * 86400;
    }
}
