<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Heure montrée aux gens : celle du Bénin (D-112). Les dates enregistrées restent en heure universelle ; seul l'affichage change.
 */
final class Heure
{
    public const ZONE = 'Africa/Porto-Novo';

    /** Comme date(), à l'heure du Bénin. Un texte est lu en heure universelle, comme le site l'enregistre. */
    public static function date(string $format, int|string|\DateTimeInterface|null $quand = null): string
    {
        $t = match (true) {
            $quand === null => time(),
            $quand instanceof \DateTimeInterface => $quand->getTimestamp(),
            is_int($quand) => $quand,
            default => (int) strtotime($quand),
        };

        return self::ici($t)->format($format);
    }

    /** Comme strtotime(), mais « minuit », « demain » et les dates sans heure sont ceux du Bénin. */
    public static function temps(string $expression, ?int $depuis = null): int
    {
        return self::ici($depuis ?? time())->modify($expression)->getTimestamp();
    }

    /** Date écrite par la base elle-même (NOW(), CURRENT_TIMESTAMP) : son horloge n'est pas celle du site. */
    public static function base(?string $date): int
    {
        if ($date === null || $date === '') {
            return 0;
        }
        try {
            return (new \DateTimeImmutable($date, self::horloge()))->getTimestamp();
        } catch (\Exception) {
            return 0;
        }
    }

    /** Horloge de la base : Paris chez alwaysdata (heure d'été comprise), sinon l'écart mesuré. */
    private static function horloge(): \DateTimeZone
    {
        static $zones = [];
        $c = DB::connection();

        return $zones[$c->getName()] ??= (static function () use ($c): \DateTimeZone {
            if (! in_array($c->getDriverName(), ['mysql', 'mariadb'], true)) {
                return new \DateTimeZone('UTC');
            }
            try {
                $s = (int) ($c->selectOne('SELECT TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), NOW()) AS s')->s ?? 0);
            } catch (\Throwable) {
                return new \DateTimeZone('UTC');
            }

            return self::zone($s);
        })();
    }

    public static function zone(int $ecart, ?int $maintenant = null): \DateTimeZone
    {
        $paris = new \DateTimeZone('Europe/Paris');
        $ecart = (int) round($ecart / 900) * 900;
        if ($paris->getOffset(new \DateTimeImmutable('@' . ($maintenant ?? time()))) === $ecart) {
            return $paris;
        }

        return new \DateTimeZone(sprintf('%s%02d:%02d', $ecart < 0 ? '-' : '+', intdiv(abs($ecart), 3600), intdiv(abs($ecart) % 3600, 60)));
    }

    private static function ici(int $t): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@' . $t))->setTimezone(new \DateTimeZone(self::ZONE));
    }
}
