<?php

declare(strict_types=1);

namespace App\Support\Paiement;

/**
 * D-103 — Une seule règle pour l'argent en plusieurs monnaies, partagée par les soldes, les ventes, les historiques et les contrôles.
 *  - Monnaie de référence : le franc CFA. Les codes officiels (XOF, XAF) restent en base et dans les échanges avec Moneroo ; à l'écran on écrit « FCFA ».
 *  - Parités officielles et fixes seulement : 1 XOF = 1 XAF, 1 EUR = 655,957 FCFA.
 *  - Toute autre monnaie est convertie avec ce que Moneroo a réellement échangé pour CE paiement (montant payé contre montant crédité).
 *  - D-157 : la devise du site se choisit dans Administration › Paramètres et vaut partout (accueil, plans, services, administration). Les calculs et le
 *    paiement restent en francs CFA, seul le montant écrit est converti (parité fixe ou taux officiel du jour). Un paiement déjà fait garde sa monnaie chez le client.
 *  - Aucun taux inventé : si rien ne permet de convertir, la valeur est null, montrée à part et jamais additionnée.
 */
final class Devises
{
    private const PARITES = ['XOF' => 1.0, 'XAF' => 1.0, 'EUR' => 655.957];

    /** Devises proposées pour l'affichage. */
    public const CHOIX = ['XOF' => 'Franc CFA', 'EUR' => 'Euro', 'USD' => 'Dollar américain', 'GBP' => 'Livre sterling', 'CAD' => 'Dollar canadien', 'CHF' => 'Franc suisse'];

    /** Monnaies écrites à l'anglaise : symbole devant, virgule entre les milliers, point avant les centimes. */
    public const DEVANT = ['USD' => '$', 'GBP' => '£', 'CAD' => 'CA$'];

    private static ?string $affichage = null;

    private static ?string $site = null;

    /** null : selon l'adresse demandée (administration ou non). */
    public static ?bool $administration = null;

    public static function oublier(): void
    {
        self::$affichage = self::$site = null;
    }

    /** Devise choisie par l'administrateur ; franc CFA tant qu'aucun taux récent ne permet une conversion exacte. */
    public static function affichage(): string
    {
        if (! (self::$administration ?? rescue(fn () => request()->is('admin', 'admin/*', 'api/admin/*'), false, false))) {
            return 'XOF';
        }

        return self::$affichage ??= rescue(function () {
            $c = self::voulue();

            return isset(self::CHOIX[$c]) && self::unites($c) !== null ? $c : 'XOF';
        }, 'XOF', false);
    }

    /** Choix de l'administrateur ; avant le premier choix dans les Paramètres (D-157), l'ancienne devise de l'administration. */
    private static function voulue(): string
    {
        return self::code(\App\Models\Setting::value('devise_site', '') ?: \App\Models\Setting::value('devise_affichage', 'XOF'));
    }

    /** Devise des prix, pour tout le monde (D-157). Franc CFA tant que rien n'est choisi ou qu'aucun taux récent n'existe. */
    public static function site(): string
    {
        return self::$site ??= rescue(function () {
            $c = self::code(\App\Models\Setting::value('devise_site', 'XOF'));

            return isset(self::CHOIX[$c]) && self::unites($c) !== null ? $c : 'XOF';
        }, 'XOF', false);
    }

    /** Pour un prix gardé en $base : [monnaie écrite, combien de $base vaut une unité de cette monnaie]. @return array{0:string,1:float} */
    public static function cadre(mixed $base = 'XOF'): array
    {
        $b = self::code($base);
        $c = self::site();
        if ($c === $b || self::nom($c) === self::nom($b) || ($ub = self::unites($b)) === null) {
            return [$b, 1.0];
        }

        return [$c, (float) self::unites($c) / $ub];
    }

    /** Prix dans la devise du site, en nombre : ce que montre et attend un champ de saisie. */
    public static function valeur(mixed $v, mixed $base = 'XOF'): float
    {
        [$c, $r] = self::cadre($base);

        return $r === 1.0 ? (float) $v : round((float) $v / $r, self::nom($c) === 'FCFA' ? 0 : 2);
    }

    /** Prix écrit dans la devise du site : « 9 999 FCFA », « 15,24 € ». */
    public static function prix(mixed $v, mixed $base = 'XOF'): string
    {
        return self::montant(self::valeur($v, $base), self::cadre($base)[0]);
    }

    /** Le même, en deux morceaux pour les grands chiffres : [nombre, monnaie]. @return array{0:string,1:string} */
    public static function parts(mixed $v, mixed $base = 'XOF'): array
    {
        $c = self::cadre($base)[0];
        if (isset(self::DEVANT[self::code($c)])) {
            return [self::prix($v, $base), self::code($c)];   // « $15 » puis « USD »
        }
        $nom = self::nom($c);

        return [trim(substr(self::prix($v, $base), 0, -strlen($nom))), $nom];
    }

    /** Avant de payer : la somme exacte envoyée à la passerelle, quand elle n'est pas dans la monnaie affichée ; sinon vide. */
    public static function debite(mixed $v, mixed $base = 'XOF'): string
    {
        return self::cadre($base)[1] === 1.0 ? '' : 'Somme exacte demandée au paiement : ' . self::montant($v, $base);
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
        return self::ecrire(self::affiche($fcfa), self::affichage(), self::decimales());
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
        $voulue = rescue(fn () => self::voulue(), 'XOF', false);
        $note = match (true) {
            $c !== $voulue => 'Aucun taux officiel récent : montants laissés en francs CFA.',
            $c === 'XOF' => '',
            $c === 'EUR' => 'Taux fixe : 1 € = 655,957 FCFA',
            default => 'Taux officiel du ' . date('d/m/Y', (int) strtotime((string) (TauxChange::lire()['date'] ?? ''))) . ' : 1 ' . self::nom($c) . ' = ' . number_format((float) self::unites($c), 2, ',', "\u{00A0}") . ' FCFA',
        };

        return ['code' => $c, 'nom' => self::nom($c), 'devant' => self::DEVANT[$c] ?? '', 'par' => self::unites($c) ?? 1.0, 'dec' => self::decimales(), 'note' => $note, 'adresse' => (defined('BASE_PATH') ? BASE_PATH : '') . '/api/admin/devise'];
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

        return self::ecrire($v, $devise, $nom !== 'FCFA' && abs($v - round($v)) > 0.004 ? 2 : 0);
    }

    /**
     * Écriture propre à chaque monnaie (D-182) : « 12 500 000 FCFA », « 12 500,50 € », « $12,500.50 ».
     * Espace insécable de largeur normale entre les milliers : la fine (U+202F) ne se voyait presque pas.
     */
    public static function ecrire(float $v, mixed $devise, int $decimales = 0): string
    {
        $devant = self::DEVANT[self::code($devise)] ?? null;
        if ($devant === null) {
            return number_format($v, $decimales, ',', "\u{00A0}") . ' ' . self::nom($devise);
        }

        return ($v < 0 ? '-' : '') . $devant . number_format(abs($v), $decimales, '.', ',');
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
