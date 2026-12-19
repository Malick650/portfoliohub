<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Chercheurs;

/** Registre des chercheurs (un par canal). */
final class Registre
{
    /** @var array<string,Chercheur>|null */
    private static ?array $chercheurs = null;

    /** @return array<string,Chercheur> */
    public static function tous(): array
    {
        if (self::$chercheurs === null) {
            self::$chercheurs = [];
            foreach ([new GoogleJobsChercheur(), new SitesWebChercheur(), new FacebookChercheur(), new LinkedInChercheur(),
                new TelegramChercheur(), new XChercheur(), new InstagramChercheur(), new TikTokChercheur()] as $c) {
                self::$chercheurs[$c->cle()] = $c;
            }
        }

        return self::$chercheurs;
    }

    public static function get(string $cle): ?Chercheur
    {
        return self::tous()[$cle] ?? null;
    }

    public static function libelle(string $cle): string
    {
        if ($cle === 'lectures') {
            return 'sites d\'emploi du pays';   // lectures gratuites : sites lus directement, ATS, ReliefWeb
        }

        return self::get($cle)?->libelle() ?? 'Internet';
    }
}
