<?php

namespace App\Support\Paiement;

use Illuminate\Support\Facades\Schema;

/**
 * D-059 — Ce que l'historique affiche d'un paiement (espace utilisateur et administration) : ce que Moneroo a réellement
 * encaissé quand le paiement a été vérifié côté serveur, sinon le prix enregistré, signalé comme « non vérifié ».
 * Jamais le nom du moyen configuré dans l'administration présenté comme le moyen utilisé.
 */
final class PaiementAffichage
{
    public const COLONNES = ['montant_paye', 'devise_payee', 'frais', 'montant_recu', 'devise_recue', 'taux_change', 'moyen_code', 'moyen_libelle',
        'moyen_type', 'payeur_masque', 'passerelle', 'passerelle_ref', 'moneroo_id', 'moneroo_statut', 'moneroo_env', 'motif_echec', 'initie_le', 'paye_le', 'verifie_le'];

    /** Morceau de SELECT avec les colonnes D-059 présentes (NULL pour celles qui manquent encore) — utilisable sans migration. */
    public static function select(string $table, string $alias = 'p'): string
    {
        static $cache = [];
        $cache[$table] ??= Schema::hasTable($table) ? array_flip(Schema::getColumnListing($table)) : [];

        return implode(', ', array_map(fn ($c) => isset($cache[$table][$c]) ? "$alias.$c" : "NULL AS $c", self::COLONNES));
    }

    /** Ajoute à une ligne d'historique les champs d'affichage (montant affiché, frais, moyen réel, numéro masqué…). */
    public static function completer(array $tx): array
    {
        $verifie = ! empty($tx['verifie_le']) && ! empty($tx['moneroo_statut']);
        $prix = (float) ($tx['montant'] ?? 0);
        $paye = isset($tx['montant_paye']) && $tx['montant_paye'] !== null && $tx['montant_paye'] !== '' ? (float) $tx['montant_paye'] : null;
        $deviseBase = (string) ($tx['devise'] ?? 'XOF') ?: 'XOF';

        $tx['verifie'] = $verifie;
        $tx['prix'] = $prix;
        $tx['montant_affiche'] = $paye ?? $prix;
        $tx['devise_affichee'] = (string) ($paye !== null ? ($tx['devise_payee'] ?: $deviseBase) : $deviseBase);
        $tx['frais'] = isset($tx['frais']) && $tx['frais'] !== null && $tx['frais'] !== '' ? (float) $tx['frais'] : null;
        $tx['montant_recu'] = isset($tx['montant_recu']) && $tx['montant_recu'] !== null && $tx['montant_recu'] !== '' ? (float) $tx['montant_recu'] : null;
        $tx['moyen_affiche'] = self::moyen($tx);
        $tx['moyen_type_libelle'] = match ($tx['moyen_type'] ?? null) {
            'mobile_money' => 'Mobile Money', 'carte' => 'Carte bancaire', 'virement' => 'Virement', 'crypto' => 'Crypto-monnaie', 'test' => 'Paiement de test', 'autre' => 'Autre moyen', default => '',
        };
        foreach (['payeur_masque', 'passerelle', 'passerelle_ref', 'moneroo_id', 'motif_echec', 'moyen_code', 'devise_recue'] as $k) {
            $tx[$k] = (string) ($tx[$k] ?? '');
        }
        $tx['etape_libelle'] = self::etape((string) ($tx['statut'] ?? ''), (string) ($tx['moneroo_statut'] ?? ''));
        $tx['paye_le_fmt'] = ! empty($tx['paye_le']) ? date('d/m/Y H:i', strtotime((string) $tx['paye_le'])) : '';
        $tx['verifie_le_fmt'] = ! empty($tx['verifie_le']) ? date('d/m/Y H:i', strtotime((string) $tx['verifie_le'])) : '';

        return $tx;
    }

    /** Étape lisible : Initié, En cours (validation chez l'opérateur), Réussi, Échoué, Annulé. */
    public static function etape(string $statut, string $moneroo): string
    {
        $s = strtolower($statut);

        return match (true) {
            in_array($s, ['success', 'succes'], true) => 'Réussi',
            in_array($s, ['failed', 'echec', 'cancelled', 'invalidated', 'expire'], true) => ($moneroo === 'cancelled' || $s === 'cancelled') ? 'Annulé' : 'Échoué',
            $moneroo === 'pending' => 'En cours',
            $moneroo === 'initiated' => 'Initié',
            default => 'En attente',   // ancien paiement jamais vérifié auprès de Moneroo
        };
    }

    public static function moyen(array $tx): string
    {
        if (! empty($tx['moyen_libelle'])) {
            return (string) $tx['moyen_libelle'];
        }
        if (in_array((string) ($tx['moneroo_statut'] ?? ''), ['initiated', 'pending'], true)) {
            return 'Pas encore choisi';   // le client n'a pas encore payé : rien à montrer
        }
        if (in_array((string) ($tx['moneroo_statut'] ?? ''), ['cancelled'], true) && empty($tx['moyen_code'])) {
            return 'Aucun (abandonné)';
        }
        if (! empty($tx['verifie_le']) && ! empty($tx['moneroo_statut'])) {
            return 'Moyen non communiqué par Moneroo';
        }

        return 'Non vérifié auprès de Moneroo';
    }

    /** Données envoyées au JavaScript de la fenêtre « Détails » (aucune donnée personnelle en clair). */
    public static function json(array $tx): array
    {
        return [
            'verifie' => (bool) $tx['verifie'], 'prix' => $tx['prix'], 'montant_affiche' => $tx['montant_affiche'], 'devise_affichee' => $tx['devise_affichee'],
            'frais' => $tx['frais'], 'montant_recu' => $tx['montant_recu'], 'devise_recue' => $tx['devise_recue'], 'moyen' => $tx['moyen_affiche'],
            'moyen_type' => $tx['moyen_type_libelle'], 'moyen_code' => $tx['moyen_code'], 'payeur' => $tx['payeur_masque'],
            'passerelle' => $tx['passerelle'], 'passerelle_ref' => $tx['passerelle_ref'], 'moneroo_id' => $tx['moneroo_id'],
            'motif_echec' => $tx['motif_echec'], 'paye_le' => $tx['paye_le_fmt'], 'verifie_le' => $tx['verifie_le_fmt'], 'etape' => $tx['etape_libelle'],
        ];
    }
}
