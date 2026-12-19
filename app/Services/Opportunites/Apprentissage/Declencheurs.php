<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Apprentissage;

use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Services\Service;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mots déclencheurs appris par pays × service (§ 7.1) : chaque résultat d'un réseau qui contient un mot déclencheur
 * compte un essai pour ce mot, et une réussite s'il donne une offre valide. {declencheurs_or} prend les 3 meilleurs.
 * Sans données, l'ordre de la liste du service est gardé (a priori décroissant), donc rien ne change pour un pays nouveau.
 */
final class Declencheurs
{
    /** Chercheurs dont les résultats servent à apprendre (textes de publications). */
    public const RESEAUX = ['facebook', 'linkedin', 'telegram', 'x', 'instagram', 'tiktok', 'reseaux'];

    private const POIDS = 6.0;   // poids de l'a priori, en nombre d'essais

    /** @return list<string> les $n mots à utiliser, du plus rentable au moins rentable */
    public static function choisir(Service $s, Contexte $c, int $n = 3): array
    {
        $mots = array_values(array_unique($s->motsDeclencheurs($c->langue)));
        if (count($mots) <= $n || ! self::disponible()) {
            return array_slice($mots, 0, $n);
        }
        $stats = DB::table('declencheurs_stats')->where(['pays' => $c->pays, 'service' => $s->cle()])->whereIn('mot', $mots)->get()->keyBy('mot');
        $notes = [];
        foreach ($mots as $rang => $mot) {
            $prior = max(0.05, 0.4 - 0.03 * $rang);   // l'ordre de la liste du service sert d'a priori
            $st = $stats[$mot] ?? null;
            $essais = $st ? (int) $st->essais : 0;
            $valides = $st ? (int) $st->valides : 0;
            $notes[$mot] = ($valides + $prior * self::POIDS) / ($essais + self::POIDS) - $rang * 1e-6;
        }
        arsort($notes);

        return array_slice(array_keys($notes), 0, $n);
    }

    public static function or(Service $s, Contexte $c, int $n = 3): string
    {
        return implode(' OR ', array_map(fn ($m) => '"' . $m . '"', self::choisir($s, $c, $n)));
    }

    /** Un résultat d'un réseau vient de passer le pipeline : ses mots déclencheurs gagnent un essai (et une réussite s'il est valide). */
    public static function noter(Service $s, Contexte $c, string $titre, string $texte, bool $valide): void
    {
        if (! self::disponible()) {
            return;
        }
        $x = ' ' . Texte::normaliser($titre . ' ' . mb_substr($texte, 0, 1500)) . ' ';
        foreach (array_values(array_unique($s->motsDeclencheurs($c->langue))) as $mot) {
            $m = Texte::normaliser($mot);
            if ($m === '' || ! str_contains($x, ' ' . $m . ' ')) {
                continue;
            }
            $cle = ['pays' => $c->pays, 'service' => $s->cle(), 'mot' => mb_substr($mot, 0, 80)];
            DB::table('declencheurs_stats')->insertOrIgnore($cle + ['essais' => 0, 'valides' => 0, 'updated_at' => now()]);
            DB::table('declencheurs_stats')->where($cle)->update(['essais' => DB::raw('essais + 1'),
                'valides' => DB::raw('valides + ' . ($valide ? 1 : 0)), 'updated_at' => now()]);
        }
    }

    private static function disponible(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('declencheurs_stats');
    }
}
