<?php

declare(strict_types=1);

namespace App\Support\Paiement;

/**
 * D-103 — Une seule règle pour l'argent en plusieurs monnaies, partagée par les soldes, les ventes, les historiques et les contrôles.
 *  - Monnaie de référence : le franc CFA. Les codes officiels (XOF, XAF) restent en base et dans les échanges avec Moneroo ; à l'écran on écrit « FCFA ».
 *  - Parités officielles et fixes seulement : 1 XOF = 1 XAF, 1 EUR = 655,957 FCFA.
 *  - Toute autre monnaie est convertie avec ce que Moneroo a réellement échangé pour CE paiement (montant payé contre montant crédité).
 *  - La devise d'affichage se choisit sur l'historique des paiements ou la page Retrait, et ne vaut que dans l'administration (les clients voient des francs CFA) : les calculs restent en francs CFA, seul le résultat est converti (parité fixe ou taux officiel du jour).
 *  - Aucun taux inventé : si rien ne permet de convertir, la valeur est null, montrée à part et jamais additionnée.
 */
final class Devises
{
    private const PARITES = ['XOF' => 1.0, 'XAF' => 1.0, 'EUR' => 655.957];

    /** Devises proposées pour l'affichage. */
    public const CHOIX = ['XOF' => 'Franc CFA', 'EUR' => 'Euro', 'USD' => 'Dollar américain', 'GBP' => 'Livre sterling', 'CAD' => 'Dollar canadien', 'CHF' => 'Franc suisse'];

    private static ?string $affichage = null;

    /** null : selon l'adresse demandée (administration ou non). */
    public static ?bool $administration = null;

    public static function oublier(): void
    {
        self::$affichage = null;
    }

    /** Devise choisie par l'administrateur ; franc CFA tant qu'aucun taux récent ne permet une conversion exacte. */
    public static function affichage(): string
    {
        if (! (self::$administration ?? rescue(fn () => request()->is('admin', 'admin/*', 'api/admin/*'), false, false))) {
            return 'XOF';
        }

        return self::$affichage ??= rescue(function () {
            $c = self::code(\App\Models\Setting::value('devise_affichage', 'XOF'));

            return isset(self::CHOIX[$c]) && self::unites($c) !== null ? $c : 'XOF';
        }, 'XOF', false);
    }

    /** Nombre de francs CFA pour une unité : parité fixe, sinon taux officiel du jour. Pour l'affichage seulement. */
    private static function unites(string $c): ?float
    {
        return self::PARITES[$c] ?? (($t = TauxChange::pour($c)) ? self::PARITES['EUR'] / $t : null);
    }

    /** Francs CFA → devise d'affichage, sans arrondi (on arrondit une seule fois, à l'écran). */
    public static function affiche(float $fcfa): float
    {
        return $fcfa / (self::unites(self::affichage()) ?? 1.0);
    }

    public static function decimales(): int
    {
        return self::affichage() === 'XOF' ? 0 : 2;
    }

    /** Total en francs CFA, écrit dans la devise d'affichage. */
    public static function total(float $fcfa): string
    {
        return number_format(self::affiche($fcfa), self::decimales(), ',', ' ') . ' ' . self::nom(self::affichage());
    }

    /** Nombre de francs CFA pour une unité de cette devise ; null si aucun taux officiel récent. */
    public static function parFcfa(string $code): ?float
    {
        return isset(self::CHOIX[self::code($code)]) ? self::unites(self::code($code)) : null;
    }

    /** Ce dont la page a besoin pour écrire et saisir des montants (public/js/ph-devise.js). @return array<string,mixed> */
    public static function pourJs(): array
    {
        $c = self::affichage();
        $voulue = self::code(rescue(fn () => \App\Models\Setting::value('devise_affichage', 'XOF'), 'XOF', false));
        $note = match (true) {
            $c !== $voulue => 'Aucun taux officiel récent : montants laissés en francs CFA.',
            $c === 'XOF' => '',
            $c === 'EUR' => 'Taux fixe : 1 € = 655,957 FCFA',
            default => 'Taux officiel du ' . date('d/m/Y', (int) strtotime((string) (TauxChange::lire()['date'] ?? ''))) . ' : 1 ' . self::nom($c) . ' = ' . number_format((float) self::unites($c), 2, ',', ' ') . ' FCFA',
        };

        return ['code' => $c, 'nom' => self::nom($c), 'par' => self::unites($c) ?? 1.0, 'dec' => self::decimales(), 'note' => $note, 'adresse' => (defined('BASE_PATH') ? BASE_PATH : '') . '/api/admin/devise'];
    }

    /** À poser une fois par page d'administration, avant ses scripts : phArgent() et le choix de la devise. */
    public static function script(): string
    {
        $b = defined('BASE_PATH') ? BASE_PATH : '';

        return '<link rel="stylesheet" href="' . $b . '/css/ph-devise.css?v=' . (int) @filemtime(public_path('css/ph-devise.css')) . '"><script>window.PH_DEVISE = ' . json_encode(self::pourJs(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
            . ';</script><script src="' . $b . '/js/ph-devise.js?v=' . (int) @filemtime(public_path('js/ph-devise.js')) . '"></script>';
    }

    public static function code(mixed $devise): string
    {
        return strtoupper(trim(is_scalar($devise) ? (string) $devise : '')) ?: 'XOF';
    }

    /** Nom montré au public. */
    public static function nom(mixed $devise): string
    {
        $c = self::code($devise);

        return ['XOF' => 'FCFA', 'XAF' => 'FCFA', 'FCFA' => 'FCFA', 'EUR' => '€', 'USD' => '$ US', 'GBP' => '£', 'CAD' => '$ CA'][$c] ?? $c;
    }

    /** « 3 000 FCFA », « 4,57 € » : les centimes ne sont montrés que là où ils existent. */
    public static function montant(mixed $v, mixed $devise = 'XOF'): string
    {
        $v = (float) $v;
        $nom = self::nom($devise);

        return number_format($v, $nom !== 'FCFA' && abs($v - round($v)) > 0.004 ? 2 : 0, ',', ' ') . ' ' . $nom;
    }

    public static function fixe(mixed $devise): bool
    {
        return isset(self::PARITES[self::code($devise)]);
    }

    public static function versFcfa(float $v, mixed $devise): ?float
    {
        $p = self::PARITES[self::code($devise)] ?? null;

        return $p === null ? null : round($v * $p, 2);
    }

    /**
     * Valeur d'un paiement en francs CFA : « recu » est l'achat crédité, « paye » ce que le client a payé, « frais » ses frais. null = pas convertible.
     *
     * @return array{recu:?float, paye:?float, frais:?float}
     */
    public static function valeurs(array|object $p): array
    {
        $p = (array) $p;
        $n = static fn (string $c): ?float => isset($p[$c]) && is_numeric($p[$c]) ? (float) $p[$c] : null;
        $base = self::code($p['devise'] ?? '');
        $verifie = ! empty($p['verifie_le']);
        $recu = $verifie ? $n('montant_recu') : null;
        $devR = $recu === null ? $base : self::code(($p['devise_recue'] ?? '') ?: $base);
        $recu ??= (float) ($n('montant') ?? 0);
        $paye = $verifie ? $n('montant_paye') : null;
        $devP = $paye === null ? $devR : self::code(($p['devise_payee'] ?? '') ?: $base);
        $paye ??= $recu;
        $frais = $verifie ? (float) ($n('frais') ?? 0) : 0.0;

        // Ce qui a vraiment été échangé contre l'achat. Selon la passerelle, le montant payé contient les frais ou non : le taux de Moneroo départage.
        $echange = $paye;
        if ($frais > 0 && $frais < $paye && $devP !== $devR) {
            $taux = $n('taux_change');
            if (! $taux || $recu <= 0 || abs(($paye - $frais) / $recu - $taux) <= abs($paye / $recu - $taux)) {
                $echange = $paye - $frais;
            }
        }
        $fRecu = self::versFcfa($recu, $devR) ?? self::versFcfa($echange, $devP);
        $parUnite = self::PARITES[$devP] ?? ($fRecu !== null && $echange > 0 ? $fRecu / $echange : null);

        return ['recu' => $fRecu, 'paye' => $parUnite === null ? null : round($paye * $parUnite, 2), 'frais' => $parUnite === null ? null : round($frais * $parUnite, 2)];
    }
}
