<?php

declare(strict_types=1);

namespace App\Support\Paiement;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * D-157 — Prix tapés par l'administrateur dans la devise du site. La base garde la somme à payer, en francs CFA.
 * Un prix tapé dans une monnaie dont le taux bouge (dollar, livre…) est retenu : sa somme en francs CFA suit chaque nouveau taux officiel,
 * et « 15 $ » reste « 15 $ ». Les paiements déjà lancés gardent leur montant.
 */
final class PrixSaisis
{
    private const REGLAGE = 'prix_saisis';

    /** Montant à garder en base pour un prix tapé. Prix non touché (le champ montre la valeur convertie) : la base ne bouge pas. */
    public static function entree(float $saisi, ?float $avant, mixed $base = 'XOF'): float
    {
        if ($avant !== null && abs(Devises::valeur($avant, $base) - $saisi) < 0.005) {
            return $avant;
        }
        [, $r] = Devises::cadre($base);

        return $r === 1.0 ? round($saisi, 2) : round($saisi * $r, Devises::nom($base) === 'FCFA' ? 0 : 2);
    }

    /** $cle : « plan:3 », « creation_cv », « creation_portfolio » ou « service:lettre ». À appeler seulement quand le prix a changé. */
    public static function noter(string $cle, float $saisi, mixed $base = 'XOF'): void
    {
        $l = self::lire();
        $avant = $l;
        unset($l[$cle]);
        [$c] = Devises::cadre($base);
        if ($saisi > 0 && ! Devises::fixe($c) && $c !== Devises::code($base)) {
            $l[$cle] = ['m' => round($saisi, 2), 'd' => $c];
        }
        if ($l !== $avant) {
            Setting::put(self::REGLAGE, json_encode($l));
        }
    }

    /** @return array<string,array{m:float,d:string}> */
    public static function lire(): array
    {
        $l = json_decode((string) Setting::value(self::REGLAGE, ''), true);

        return is_array($l) ? $l : [];
    }

    /** Après chaque nouveau taux officiel : la somme en francs CFA de ces prix est recalculée. */
    public static function suivreLesTaux(): void
    {
        foreach (self::lire() as $cle => $p) {
            $table = str_starts_with($cle, 'service:') ? 'tarifs_services' : 'abonnements';
            $colonne = str_starts_with($cle, 'creation_') ? 'prix_' . $cle : 'prix';
            $base = Devises::code(DB::table('abonnements')->orderBy('prix')->value('devise'));
            $ub = Devises::fixe($base) ? Devises::parFcfa($base === 'XAF' ? 'XOF' : $base) : null;
            $uc = Devises::parFcfa((string) ($p['d'] ?? ''));
            if ($ub === null || $uc === null || ! is_numeric($p['m'] ?? null) || $p['m'] <= 0 || ! in_array($colonne, ['prix', 'prix_creation_cv', 'prix_creation_portfolio'], true)) {
                continue;
            }
            $q = DB::table($table);
            [$genre, $id] = array_pad(explode(':', $cle, 2), 2, '');
            match ($genre) {
                'plan' => $q->where('id', (int) $id),
                'service' => $q->where('code', $id),
                default => $q,
            };
            $q->update([$colonne => round($p['m'] * $uc / $ub, $base === 'EUR' ? 2 : 0)]);
        }
    }
}
