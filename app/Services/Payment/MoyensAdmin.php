<?php

namespace App\Services\Payment;

use App\Models\Setting;
use App\Support\SecretVault;
use Illuminate\Support\Facades\Schema;

/**
 * Réglage des passerelles par l'administrateur (D-146) : contrôle des champs, chiffrement des clés, et refus d'encaisser avec une
 * passerelle qui n'a pas la clé du mode choisi. Une clé entière n'est jamais renvoyée à l'écran : seulement son début et sa fin (D-151).
 */
final class MoyensAdmin
{
    /** État d'un moyen pour l'écran : présence des clés, début et fin des clés de paiement. */
    public static function etat(object $m): array
    {
        return ['id' => (int) $m->id, 'nom' => (string) $m->nom, 'mode' => (string) $m->mode, 'active' => (int) $m->active, 'passerelle' => Passerelles::duMoyen($m),
            'cles' => array_map(fn ($c) => (string) ($m->$c ?? '') !== '', ['live' => 'cle_live', 'sandbox' => 'cle_sandbox', 'signature_live' => 'signature_live', 'signature_sandbox' => 'signature_sandbox']),
            'masques' => ['live' => self::masque($m->cle_live ?? null), 'sandbox' => self::masque($m->cle_sandbox ?? null)]];
    }

    /** Début et fin d'une clé, pour la reconnaître. Trop courte ou illisible : rien. */
    private static function masque(?string $gardee): string
    {
        $c = $gardee ? (string) SecretVault::decrypt($gardee) : '';

        return strlen($c) < 20 ? '' : substr($c, 0, 8) . '…' . substr($c, -4);
    }

    /** @return array{erreur:?string, cols:array<string,mixed>} */
    public static function preparer(array $in, ?object $existant = null): array
    {
        $t = static fn (string $c): string => is_scalar($in[$c] ?? null) ? trim((string) $in[$c]) : '';
        $non = static fn (string $m): array => ['erreur' => $m, 'cols' => []];
        $passerelle = $existant ? Passerelles::duMoyen($existant) : $t('passerelle');
        if (! isset(Passerelles::NOMS[$passerelle])) {
            return $non('Choisissez la passerelle : Moneroo ou FedaPay.');
        }
        if ($passerelle !== 'moneroo' && ! Schema::hasColumn('moyens_paiements', 'passerelle')) {
            return $non('La base se met à jour. Réessayez dans une minute.');
        }
        if (! $existant && Passerelles::moyen($passerelle)) {
            return $non(Passerelles::NOMS[$passerelle] . ' est déjà dans la liste : utilisez « Modifier ».');
        }
        $mode = $t('mode');
        if (! in_array($mode, ['Sandbox', 'Live'], true)) {
            return $non('Choisissez le mode : réel ou essai.');
        }
        $nom = $t('nom') !== '' ? $t('nom') : ($existant->nom ?? Passerelles::NOMS[$passerelle]);
        if (mb_strlen($nom) > 100) {
            return $non('Ce nom est trop long (100 caractères au plus).');
        }
        $cols = ['nom' => $nom, 'mode' => $mode, 'active' => $t('active') === '1' ? 1 : 0];

        foreach (['live' => 'réelle', 'sandbox' => 'd’essai'] as $m => $mot) {
            $cle = $t('cle_' . $m);
            if ($cle === '') {
                // Clé FedaPay déjà donnée sur la page Retrait (solde) : reprise, pour ne pas la demander deux fois.
                if ($passerelle === 'fedapay' && (string) ($existant->{'cle_' . $m} ?? '') === '' && ($deja = SecretVault::decrypt((string) Setting::value('solde_cle_fedapay_' . $m, '')))) {
                    $cols['cle_' . $m] = SecretVault::encrypt($deja);
                }

                continue;
            }
            if (strlen($cle) < 10 || strlen($cle) > 3000 || ! preg_match('/^[\x21-\x7E]+$/D', $cle)) {
                return $non('La clé ' . $mot . ' n’est pas complète. Copiez-la en entier, sans espace.');
            }
            if ($passerelle === 'fedapay') {
                $r = SoldesPasserelles::enregistrerCle('fedapay', $m, $cle);   // essayée chez FedaPay avant d'être gardée ; sert aussi au solde
                if (! $r['success']) {
                    return $non('Clé ' . $mot . ' : ' . $r['message']);
                }
            }
            $cols['cle_' . $m] = SecretVault::encrypt($cle);
        }
        if ($passerelle === 'fedapay') {
            foreach (['live' => 'réel', 'sandbox' => 'd’essai'] as $m => $mot) {
                $s = $t('signature_' . $m);
                if ($s === '') {
                    continue;
                }
                if (strlen($s) < 10 || strlen($s) > 500 || ! preg_match('/^[\x21-\x7E]+$/D', $s) || preg_match('/^[sp]k_/', $s)) {
                    return $non('La clé de signature du mode ' . $mot . ' n’est pas la bonne. Elle est donnée par FedaPay après l’ajout de l’adresse du site, dans « Webhooks ».');
                }
                $cols['signature_' . $m] = SecretVault::encrypt($s);
            }
        }
        if ($cols['active'] === 1 && ($m = self::manque($passerelle, $mode, (string) ($cols['cle_' . strtolower($mode)] ?? $existant->{'cle_' . strtolower($mode)} ?? '')))) {
            return $non($m);
        }
        if (! $existant) {
            $cols += $passerelle === 'moneroo' ? [] : ['passerelle' => $passerelle];
        }

        return ['erreur' => null, 'cols' => $cols];
    }

    /** Raison pour laquelle cette passerelle ne peut pas encaisser, sinon null. */
    public static function manque(string $passerelle, string $mode, ?string $cleGardee): ?string
    {
        return SecretVault::decrypt((string) $cleGardee) ? null
            : Passerelles::NOMS[$passerelle] . ' ne peut pas encaisser : il manque la clé ' . ($mode === 'Live' ? 'réelle' : 'd’essai') . '. Ajoutez-la d’abord.';
    }
}
