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
        'moyen_type', 'payeur_masque', 'payeur_numero', 'passerelle', 'passerelle_ref', 'moneroo_id', 'moneroo_statut', 'moneroo_env', 'motif_echec', 'initie_le', 'paye_le', 'verifie_le'];

    /** Morceau de SELECT avec les colonnes D-059 présentes (NULL pour celles qui manquent encore) — utilisable sans migration. */
    public static function select(string $table, string $alias = 'p'): string
    {
        static $cache = [];
        $cache[$table] ??= Schema::hasTable($table) ? array_flip(Schema::getColumnListing($table)) : [];

        return implode(', ', array_map(fn ($c) => isset($cache[$table][$c]) ? "$alias.$c" : "NULL AS $c", self::COLONNES));
    }

    /**
     * Moment exact d'une date de paiement (D-112). Jusqu'au 15/11/2026, l'ancien site enregistrait l'heure de Paris :
     * l'heure de début donnée par Moneroo (`initie_le`, heure universelle) montre l'écart, retiré ici. Rien n'est modifié en base.
     */
    public static function instant(array $tx, ?string $date): int
    {
        $t = (int) strtotime((string) $date);
        $cree = (string) ($tx['created_at'] ?? '');
        if ($t === 0 || empty($tx['initie_le']) || $cree === '' || $cree >= '2026-11-20') {
            return $t;
        }
        $heures = (int) round((strtotime($cree) - strtotime((string) $tx['initie_le'])) / 3600);

        return in_array($heures, [1, 2], true) ? $t - $heures * 3600 : $t;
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
        $tx['devise_affichee'] = (string) ($paye !== null ? (($tx['devise_payee'] ?? '') ?: $deviseBase) : $deviseBase);
        $tx['frais'] = isset($tx['frais']) && $tx['frais'] !== null && $tx['frais'] !== '' ? (float) $tx['frais'] : null;
        $tx['montant_recu'] = isset($tx['montant_recu']) && $tx['montant_recu'] !== null && $tx['montant_recu'] !== '' ? (float) $tx['montant_recu'] : null;
        // D-103 : valeur réelle en francs CFA, seule additionnée dans les totaux (null : pas convertible).
        $v = Devises::valeurs($tx);
        $tx['fcfa_paye'] = $v['paye'];
        $tx['fcfa_recu'] = $v['recu'];
        $reel = Devises::montant($tx['montant_affiche'], $tx['devise_affichee']);
        $tx['montant_lisible'] = $v['paye'] === null ? $reel : Devises::total($v['paye']);
        // Somme réellement payée, montrée à côté quand le client a payé dans une autre monnaie que celle affichée.
        $tx['montant_reel'] = $reel === $tx['montant_lisible'] ? '' : $reel;
        $tx['moyen_affiche'] = self::moyen($tx);
        $tx['moyen_type_libelle'] = match ($tx['moyen_type'] ?? null) {
            'mobile_money' => 'Mobile Money', 'carte' => 'Carte bancaire', 'virement' => 'Virement', 'crypto' => 'Crypto-monnaie', 'test' => 'Paiement de test', 'autre' => 'Autre moyen', default => '',
        };
        foreach (['payeur_masque', 'payeur_numero', 'passerelle', 'passerelle_ref', 'moneroo_id', 'motif_echec', 'moyen_code', 'devise_recue'] as $k) {
            $tx[$k] = (string) ($tx[$k] ?? '');
        }
        // D-060 : numéro complet quand il est connu (comme le tableau de bord Moneroo), sinon l'ancien numéro masqué.
        // Jamais de numéro pointillé : numéro complet, ou rien (pour une carte, ses 4 derniers chiffres).
        $tx['payeur_affiche'] = $tx['payeur_numero'];
        if ($tx['payeur_affiche'] === '' && ($tx['moyen_type'] ?? '') === 'carte' && preg_match('/(\d{4})$/', $tx['payeur_masque'], $m)) {
            $tx['payeur_affiche'] = 'Carte se terminant par ' . $m[1];
        }
        // Côté client : le moyen utilisé, sans mention technique (« non vérifié auprès de Moneroo »…).
        $tx['moyen_client'] = ! empty($tx['moyen_libelle']) ? (string) $tx['moyen_libelle']
            : (in_array((string) ($tx['moneroo_statut'] ?? ''), ['initiated', 'pending'], true) ? 'Pas encore choisi' : '—');
        $tx['etape_libelle'] = self::etape((string) ($tx['statut'] ?? ''), (string) ($tx['moneroo_statut'] ?? ''), (string) ($tx['motif_echec'] ?? ''));
        if (self::abandonne($tx) && empty($tx['moyen_libelle'])) {
            $tx['moyen_client'] = '—';
        }
        $tx['paye_le_fmt'] = ! empty($tx['paye_le']) ? \App\Support\Heure::date('d/m/Y H:i', self::instant($tx, (string) $tx['paye_le'])) : '';
        $tx['verifie_le_fmt'] = ! empty($tx['verifie_le']) ? \App\Support\Heure::date('d/m/Y H:i', strtotime((string) $tx['verifie_le'])) : '';

        return $tx;
    }

    /** Étape lisible : Initié, En cours (validation chez l'opérateur), Réussi, Échoué, Annulé. */
    public static function etape(string $statut, string $moneroo, string $motif = ''): string
    {
        $s = strtolower($statut);

        return match (true) {
            in_array($s, ['success', 'succes'], true) => 'Réussi',
            in_array($s, ['failed', 'echec', 'cancelled', 'invalidated', 'expire'], true) => ($moneroo === 'cancelled' || $s === 'cancelled'
                || str_starts_with($motif, \App\Services\Payment\PaymentService::MOTIF_ABANDON)) ? 'Annulé' : 'Échoué',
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
        if (self::abandonne($tx)) {
            return 'Aucun (abandonné)';
        }
        if (in_array((string) ($tx['moneroo_statut'] ?? ''), ['initiated', 'pending'], true)) {
            return 'Pas encore choisi';   // le client n'a pas encore payé : rien à montrer
        }
        if (in_array((string) ($tx['moneroo_statut'] ?? ''), ['cancelled'], true) && empty($tx['moyen_code'])) {
            return 'Aucun (abandonné)';
        }
        if (! empty($tx['verifie_le']) && ! empty($tx['moneroo_statut'])) {
            return 'Moyen non communiqué par ' . self::chez($tx);
        }

        return 'Non vérifié auprès de ' . self::chez($tx);
    }

    /** Nom de la passerelle qui a encaissé (administration seulement, D-050). */
    private static function chez(array $tx): string
    {
        return \App\Services\Payment\Passerelles::nom((string) (($tx['moneroo_id'] ?? '') ?: (($tx['payment_gateway_id'] ?? '') ?: ($tx['reference'] ?? ''))));
    }

    private static function abandonne(array $tx): bool
    {
        return str_starts_with((string) ($tx['motif_echec'] ?? ''), \App\Services\Payment\PaymentService::MOTIF_ABANDON);
    }

    /** Données envoyées au JavaScript de la fenêtre « Détails » (aucune donnée personnelle en clair). */
    public static function json(array $tx): array
    {
        return [
            'verifie' => (bool) $tx['verifie'], 'prix' => $tx['prix'], 'montant_affiche' => $tx['montant_affiche'], 'devise_affichee' => $tx['devise_affichee'],
            'frais' => $tx['frais'], 'montant_recu' => $tx['montant_recu'], 'devise_recue' => $tx['devise_recue'], 'moyen' => $tx['moyen_affiche'],
            'moyen_type' => $tx['moyen_type_libelle'], 'moyen_code' => $tx['moyen_code'], 'payeur' => $tx['payeur_affiche'],
            'passerelle' => $tx['passerelle'], 'passerelle_ref' => $tx['passerelle_ref'], 'moneroo_id' => $tx['moneroo_id'],
            'motif_echec' => $tx['motif_echec'], 'paye_le' => $tx['paye_le_fmt'], 'verifie_le' => $tx['verifie_le_fmt'], 'etape' => $tx['etape_libelle'],
        ];
    }

    /** Statut Moneroo dans ses propres termes, traduit (le code d'origine est gardé entre parenthèses). */
    public static function statutMoneroo(string $code, string $chez = 'Moneroo'): string
    {
        $l = match ($code) {
            'success' => 'Réussi', 'pending' => 'En attente de validation', 'initiated' => 'Initié', 'failed' => 'Échoué', 'cancelled' => 'Annulé', default => '',
        };

        return $l === '' ? ($code === '' ? 'Pas encore lu chez ' . $chez : $code) : $l . ' (' . $code . ')';
    }

    /**
     * D-060 — Contenu du volet « Détail de la transaction » (même structure pour l'utilisateur et l'administrateur) :
     * des sections de lignes « libellé → valeur », affichées par public/js/ph-tx-volet.js (texte seulement, jamais de HTML).
     * L'administrateur voit en plus le client, l'adresse IP et les références techniques.
     */
    public static function volet(array $tx, bool $admin = false): array
    {
        $chez = self::chez($tx);
        $n = static fn ($v, string $dev) => $v === null || $v === '' ? '' : Devises::montant($v, $dev);
        $devP = (string) ($tx['devise_affichee'] ?? 'XOF');
        $devR = (string) (($tx['devise_recue'] ?? '') ?: ($tx['devise'] ?? 'XOF'));
        $verifie = (bool) ($tx['verifie'] ?? false);
        $statut = (string) ($tx['statut'] ?? '');
        $ton = match (true) {
            in_array($statut, ['success', 'succes'], true) => 'ok',
            in_array($statut, ['failed', 'echec', 'cancelled', 'invalidated', 'expire'], true) => 'ko',
            default => 'attente',
        };
        $objet = trim((string) ($tx['item_nom'] ?? $tx['abonnement_nom'] ?? ''));
        if (! $admin) {
            return self::voletClient($tx, $ton, $objet, (string) ($tx['montant_lisible'] ?? $n($tx['montant_affiche'] ?? null, $devP)));
        }
        $carte = ($tx['moyen_type'] ?? '') === 'carte';
        $numero = (string) ($tx['payeur_affiche'] ?? $tx['payeur_numero'] ?? '');
        if ($numero === '' && $carte) {
            $numero = 'Non communiqué par ' . $chez . ' (carte)';
        }

        $paiement = [
            [$ton === 'ok' ? 'Montant payé par le client' : 'Montant demandé au client', $verifie && ($tx['montant_paye'] ?? null) !== null ? $n($tx['montant_paye'], $devP) . ($ton === 'ok' && ($tx['frais'] ?? null) !== null ? ' (frais compris)' : '') : '', false],
            ['Frais ' . $chez, $n($tx['frais'] ?? null, $devP), false],
            ['Montant de l’achat', $n($tx['montant_recu'] ?? null, $devR) ?: $n($tx['prix'] ?? null, (string) ($tx['devise'] ?? 'XOF')), false],
            ['Prix enregistré sur le site', $n($tx['prix'] ?? null, (string) ($tx['devise'] ?? 'XOF')), false],
            ['Valeur affichée', ($tx['montant_reel'] ?? '') !== '' ? (string) $tx['montant_lisible'] : '', false],
            ['Taux de change', ! empty($tx['taux_change']) && (float) $tx['taux_change'] != 1.0 ? rtrim(rtrim(number_format((float) $tx['taux_change'], 6, ',', ' '), '0'), ',') : '', false],
        ];
        if (! $verifie) {
            $paiement[] = ['Vérification', 'Pas encore vérifié auprès de ' . $chez . ' : seul le prix enregistré est connu.', false];
        }
        $moyen = [
            ['Moyen', (string) ($tx['moyen_affiche'] ?? ''), false],
            ['Type', (string) ($tx['moyen_type_libelle'] ?? ''), false],
            [$carte ? 'Carte' : 'Numéro du paiement', $numero, ! $carte, $carte ? '' : 'tel'],
            ['Opérateur / passerelle', (string) ($tx['passerelle'] ?? ''), false],
            ['Référence de l’opérateur', (string) ($tx['passerelle_ref'] ?? ''), true],
        ];
        $statuts = [
            ['Statut sur le site', (string) ($tx['etape_libelle'] ?? ''), false],
            ['Statut chez ' . $chez, self::statutMoneroo((string) ($tx['moneroo_statut'] ?? ''), $chez), false],
            ['Motif', (string) ($tx['motif_echec'] ?? ''), false],
            ['Explication', $ton === 'ko' ? ErreursPasserelle::phrase((string) ($tx['motif_echec'] ?? ''), 'paiement') : '', false],
            ['Environnement', match ((string) ($tx['moneroo_env'] ?? $tx['mode_paiement'] ?? '')) { 'live' => 'Live (réel)', 'sandbox' => 'Sandbox (test)', default => '' }, false],
        ];
        $dates = [
            ['Créé le', ! empty($tx['created_at']) ? \App\Support\Heure::date('d/m/Y H:i', self::instant($tx, (string) $tx['created_at'])) : '', false],
            ['Initié chez ' . $chez, ! empty($tx['initie_le']) ? \App\Support\Heure::date('d/m/Y H:i', strtotime((string) $tx['initie_le'])) : '', false],
            ['Payé le', (string) ($tx['paye_le_fmt'] ?? ''), false],
            ['Dernière vérification', (string) ($tx['verifie_le_fmt'] ?? ''), false],
        ];
        $refs = [
            ['Type', trim((string) ($tx['type_label'] ?? '') . ($objet !== '' ? ' · ' . $objet : '')), false],
            ['Référence ' . $chez, (string) (($tx['moneroo_id'] ?? '') ?: ($tx['payment_gateway_id'] ?? '')), true],
            ['Référence interne', (string) ($tx['reference'] ?? ''), true],
        ];
        $sections = [
            ['titre' => 'Montants', 'lignes' => $paiement],
            ['titre' => 'Moyen de paiement', 'lignes' => $moyen],
            ['titre' => 'Statut', 'lignes' => $statuts],
            ['titre' => 'Dates', 'lignes' => $dates],
            ['titre' => 'Références', 'lignes' => $refs],
        ];
        if ($admin) {
            array_unshift($sections, ['titre' => 'Client', 'lignes' => [
                ['Nom', (string) ($tx['user_fullname'] ?? ''), false],
                ['E-mail', (string) ($tx['user_email'] ?? ''), false],
                ['Téléphone du compte', (string) ($tx['user_phone'] ?? ''), false, 'tel'],
                ['Adresse IP', (string) ($tx['ip_payeur'] ?? ''), true],
            ]]);
        }
        foreach ($sections as &$sec) {
            $sec['lignes'] = array_values(array_filter($sec['lignes'], fn ($l) => trim((string) $l[1]) !== ''));
        }
        unset($sec);

        return [
            'titre' => trim((string) ($tx['type_label'] ?? 'Transaction')) . ($objet !== '' ? ' · ' . $objet : ''),
            'montant' => (string) ($tx['montant_lisible'] ?? $n($tx['montant_affiche'] ?? null, $devP)),
            'sous_montant' => ($tx['montant_reel'] ?? '') !== '' ? ($ton === 'ok' ? 'payé ' : 'soit ') . $tx['montant_reel'] : ($verifie && ($tx['frais'] ?? null) !== null ? 'dont ' . $n($tx['frais'], $devP) . ' de frais' : ($verifie ? '' : 'prix enregistré, non vérifié')),
            'statut' => (string) ($tx['etape_libelle'] ?? ''),
            'ton' => $ton,
            'copier' => (string) (($tx['moneroo_id'] ?? '') ?: ($tx['payment_gateway_id'] ?? '') ?: ($tx['reference'] ?? '')),
            'sections' => array_values(array_filter($sections, fn ($sec) => $sec['lignes'] !== [])),
        ];
    }

    /**
     * Volet de l'utilisateur (demande du 20/12/2026) : l'essentiel seulement — date, montant payé, moyen utilisé, référence.
     * Aucun détail technique (passerelle, statut Moneroo, environnement, frais…) : ceux-là restent dans l'administration.
     */
    private static function voletClient(array $tx, string $ton, string $objet, string $montant): array
    {
        $date = $ton === 'ok' && ! empty($tx['paye_le']) ? (string) $tx['paye_le'] : (string) ($tx['created_at'] ?? '');
        $moyen = trim((string) ($tx['moyen_libelle'] ?? ''));
        if ($moyen === '' && ! self::abandonne($tx) && in_array((string) ($tx['moneroo_statut'] ?? ''), ['initiated', 'pending'], true)) {
            $moyen = 'Pas encore choisi';
        }
        $ref = (string) (($tx['reference'] ?? '') ?: ($tx['moneroo_id'] ?? '') ?: ($tx['payment_gateway_id'] ?? ''));
        $lignes = array_values(array_filter([
            [$ton === 'ok' ? 'Date du paiement' : 'Date', $date !== '' ? \App\Support\Heure::date('d/m/Y à H:i', self::instant($tx, $date)) : '', false],
            [$ton === 'ok' ? 'Montant payé' : 'Montant', $montant, false],
            ['Payé en réalité', $ton === 'ok' ? (string) ($tx['montant_reel'] ?? '') : '', false],
            ['Moyen de paiement', $moyen, false],
            ['Référence', $ref, true],
        ], fn ($l) => trim((string) $l[1]) !== ''));

        return [
            'titre' => trim((string) ($tx['type_label'] ?? 'Paiement')) . ($objet !== '' ? ' · ' . $objet : ''),
            'montant' => $montant,
            'sous_montant' => '',
            'statut' => (string) ($tx['etape_libelle'] ?? ''),
            'ton' => $ton,
            'copier' => $ref,
            'sections' => $lignes === [] ? [] : [['titre' => 'Détail du paiement', 'lignes' => $lignes]],
        ];
    }
}
