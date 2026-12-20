<?php

namespace App\Support\Paiement;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * D-060 — Soldes de l'administration, par environnement Moneroo (sandbox / live), calculés de la même façon partout
 * (tableau de bord, page Retraits, contrôle avant un retrait) :
 *  - payé par les clients : ce que Moneroo a débité (frais compris) quand le paiement a été vérifié, sinon le prix ;
 *  - frais : frais Moneroo payés par les clients ;
 *  - reçu : montant de l'achat crédité au compte (montant_recu vérifié, sinon le prix) ;
 *  - retirable = reçu − retraits réussis − retraits en cours.
 * L'environnement d'un paiement est celui que Moneroo a renvoyé (moneroo_env), à défaut le mode enregistré au paiement.
 * Moneroo ne publie pas d'API de solde : c'est le solde calculé à partir des paiements vérifiés, à comparer au tableau de bord Moneroo.
 */
final class Soldes
{
    private const SOURCES = ['paiement' => ['success'], 'paiement_cv' => ['success'], 'paiements' => ['succes', 'success']];

    /** @return array{sandbox:array, live:array, inconnu:array} */
    public static function parMode(): array
    {
        $vide = ['nb' => 0, 'paye' => 0.0, 'frais' => 0.0, 'recu' => 0.0, 'non_verifies' => 0, 'retire' => 0.0, 'en_cours' => 0.0, 'nb_en_cours' => 0, 'retirable' => 0.0];
        $s = ['sandbox' => $vide, 'live' => $vide, 'inconnu' => $vide];

        foreach (self::SOURCES as $table => $statuts) {
            try {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $cols = array_flip(Schema::getColumnListing($table));
                $env = isset($cols['moneroo_env']) ? "COALESCE(NULLIF(moneroo_env,''), LOWER(COALESCE(mode,'')))" : (isset($cols['mode']) ? "LOWER(COALESCE(mode,''))" : "''");
                $verif = isset($cols['verifie_le']) ? 'verifie_le IS NOT NULL' : '0=1';
                $paye = isset($cols['montant_paye']) ? "CASE WHEN $verif AND montant_paye IS NOT NULL THEN montant_paye ELSE montant END" : 'montant';
                $recu = isset($cols['montant_recu']) ? "CASE WHEN $verif AND montant_recu IS NOT NULL THEN montant_recu ELSE montant END" : 'montant';
                $frais = isset($cols['frais']) ? "CASE WHEN $verif THEN COALESCE(frais,0) ELSE 0 END" : '0';
                $lignes = DB::table($table)->whereIn('statut', $statuts)
                    ->selectRaw("$env AS env, COUNT(*) AS nb, COALESCE(SUM($paye),0) AS paye, COALESCE(SUM($frais),0) AS frais, COALESCE(SUM($recu),0) AS recu, SUM(CASE WHEN $verif THEN 0 ELSE 1 END) AS nv")
                    ->groupBy('env')->get();
                foreach ($lignes as $l) {
                    $m = in_array((string) $l->env, ['sandbox', 'live'], true) ? (string) $l->env : 'inconnu';
                    $s[$m]['nb'] += (int) $l->nb;
                    $s[$m]['paye'] += (float) $l->paye;
                    $s[$m]['frais'] += (float) $l->frais;
                    $s[$m]['recu'] += (float) $l->recu;
                    $s[$m]['non_verifies'] += (int) $l->nv;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        try {
            if (Schema::hasTable('retraits')) {
                foreach (DB::table('retraits')->selectRaw("LOWER(mode) AS m, statut, COUNT(*) AS nb, COALESCE(SUM(montant),0) AS t")->groupBy('m', 'statut')->get() as $r) {
                    $m = in_array((string) $r->m, ['sandbox', 'live'], true) ? (string) $r->m : 'inconnu';
                    if ($r->statut === 'success') {
                        $s[$m]['retire'] += (float) $r->t;
                    } elseif (in_array($r->statut, ['pending', 'processing', 'initiated'], true)) {
                        $s[$m]['en_cours'] += (float) $r->t;
                        $s[$m]['nb_en_cours'] += (int) $r->nb;
                    }
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        foreach ($s as $m => $v) {
            $s[$m]['retirable'] = round($v['recu'] - $v['retire'] - $v['en_cours'], 2);
        }

        return $s;
    }

    public static function retirable(string $mode): float
    {
        return (float) (self::parMode()[$mode]['retirable'] ?? 0.0);
    }
}
