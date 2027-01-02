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
 *  - tout est en francs CFA (D-103, App\Support\Paiement\Devises) ; un paiement impossible à convertir est compté dans « non_convertis », jamais additionné ;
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
        $vide = ['nb' => 0, 'paye' => 0.0, 'frais' => 0.0, 'recu' => 0.0, 'non_verifies' => 0, 'retire' => 0.0, 'en_cours' => 0.0, 'nb_en_cours' => 0, 'retirable' => 0.0, 'direct' => 0.0,
            'non_convertis' => 0, 'retraits_hors' => 0];
        $s = ['sandbox' => $vide, 'live' => $vide, 'inconnu' => $vide];

        foreach (self::SOURCES as $table => $statuts) {
            try {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $cols = array_flip(Schema::getColumnListing($table));
                $env = isset($cols['moneroo_env']) ? "COALESCE(NULLIF(moneroo_env,''), LOWER(COALESCE(mode,'')))" : (isset($cols['mode']) ? "LOWER(COALESCE(mode,''))" : "''");
                $verif = isset($cols['verifie_le']) ? 'verifie_le IS NOT NULL' : '0=1';
                $c = static fn (string $n, string $sinon = 'NULL') => isset($cols[$n]) ? $n : $sinon;
                $dev = "UPPER(COALESCE(NULLIF(" . $c('devise', "'XOF'") . ",''),'XOF'))";
                $dr = "CASE WHEN $verif AND " . $c('montant_recu') . " IS NOT NULL THEN UPPER(COALESCE(NULLIF(" . $c('devise_recue') . ",''),$dev)) ELSE $dev END";
                $dp = "CASE WHEN $verif AND " . $c('montant_paye') . " IS NOT NULL THEN UPPER(COALESCE(NULLIF(" . $c('devise_payee') . ",''),$dev)) ELSE $dr END";
                $recu = "CASE WHEN $verif THEN COALESCE(" . $c('montant_recu') . ',montant) ELSE montant END';
                $paye = "CASE WHEN $verif THEN COALESCE(" . $c('montant_paye') . ",$recu) ELSE montant END";
                $frais = "CASE WHEN $verif THEN COALESCE(" . $c('frais') . ',0) ELSE 0 END';
                $groupes = DB::table($table)->whereIn('statut', $statuts)
                    ->selectRaw("$env AS env, $dr AS dr, $dp AS dp, COUNT(*) AS nb, COALESCE(SUM($paye),0) AS paye, COALESCE(SUM($frais),0) AS frais, COALESCE(SUM($recu),0) AS recu, SUM(CASE WHEN $verif THEN 0 ELSE 1 END) AS nv")
                    ->groupBy('env', 'dr', 'dp')->get();
                // D-146 : encaissé directement par FedaPay (en francs CFA). Cet argent n'est pas chez Moneroo : il ne peut pas être retiré par Moneroo.
                if (isset($cols['reference'])) {
                    foreach (DB::table($table)->whereIn('statut', $statuts)->where('reference', 'like', 'fp%')->selectRaw("$env AS env, reference, $recu AS recu")->cursor() as $p) {
                        if (\App\Services\Payment\Passerelles::de($p->reference) === 'fedapay' && isset($s[$p->env])) {
                            $s[$p->env]['direct'] += (float) $p->recu;
                        }
                    }
                }
                foreach ($groupes as $l) {
                    $m = in_array((string) $l->env, ['sandbox', 'live'], true) ? (string) $l->env : 'inconnu';
                    $s[$m]['nb'] += (int) $l->nb;
                    $s[$m]['non_verifies'] += (int) $l->nv;
                    // D-103 : monnaies à parité fixe → la somme suffit ; les autres sont converties paiement par paiement, avec le taux réel de chacun.
                    if (Devises::fixe($l->dr) && Devises::fixe($l->dp)) {
                        $s[$m]['recu'] += (float) Devises::versFcfa((float) $l->recu, $l->dr);
                        $s[$m]['paye'] += (float) Devises::versFcfa((float) $l->paye, $l->dp);
                        $s[$m]['frais'] += (float) Devises::versFcfa((float) $l->frais, $l->dp);
                        continue;
                    }
                    foreach (DB::table($table)->whereIn('statut', $statuts)->whereRaw("$env = ? AND $dr = ? AND $dp = ?", [(string) $l->env, $l->dr, $l->dp])->cursor() as $p) {
                        $v = Devises::valeurs($p);
                        if ($v['recu'] === null) {
                            $s[$m]['non_convertis']++;

                            continue;
                        }
                        $s[$m]['recu'] += $v['recu'];
                        $s[$m]['paye'] += $v['paye'] ?? $v['recu'];
                        $s[$m]['frais'] += $v['frais'] ?? 0;
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        try {
            if (Schema::hasTable('retraits')) {
                $dev = Schema::hasColumn('retraits', 'devise') ? 'devise' : "'XOF'";
                foreach (DB::table('retraits')->selectRaw("LOWER(mode) AS m, statut, $dev AS dev, COUNT(*) AS nb, COALESCE(SUM(montant),0) AS t")->groupBy('m', 'statut', 'dev')->get() as $r) {
                    $m = in_array((string) $r->m, ['sandbox', 'live'], true) ? (string) $r->m : 'inconnu';
                    if ($r->statut === 'failed') {
                        continue;
                    }
                    $t = Devises::versFcfa((float) $r->t, $r->dev);
                    if ($t === null) {   // retrait d'essai Moneroo en dollars : jamais mélangé aux francs CFA
                        $s[$m]['retraits_hors'] += (int) $r->nb;

                        continue;
                    }
                    if ($r->statut === 'success') {
                        $s[$m]['retire'] += $t;
                    } else {   // tout ce qui n'est ni réussi ni échoué reste réservé, même un statut inconnu
                        $s[$m]['en_cours'] += $t;
                        $s[$m]['nb_en_cours'] += (int) $r->nb;
                    }
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        foreach ($s as $m => $v) {
            foreach (['recu', 'paye', 'frais', 'retire', 'en_cours', 'direct'] as $k) {
                $s[$m][$k] = round($v[$k], 2);
            }
            $s[$m]['retirable'] = round($v['recu'] - $v['direct'] - $v['retire'] - $v['en_cours'], 2);
        }
        // Un retrait réel dans une monnaie qu'on ne sait pas convertir ne devrait jamais exister : dans le doute, plus rien n'est retirable.
        if ($s['live']['retraits_hors'] > 0) {
            $s['live']['retirable'] = min(0.0, $s['live']['retirable']);
        }

        return $s;
    }

    /** Reçu par chaque passerelle d'après nos paiements vérifiés, en francs CFA. @return array{live:array<string,float>, sandbox:array<string,float>} */
    public static function parPasserelle(): array
    {
        $s = ['live' => [], 'sandbox' => []];
        foreach (self::SOURCES as $table => $statuts) {
            try {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'passerelle')) {
                    continue;
                }
                foreach (DB::table($table)->whereIn('statut', $statuts)->whereNotNull('verifie_le')->whereNotNull('passerelle')->cursor() as $p) {
                    $m = strtolower((string) ($p->moneroo_env ?: ($p->mode ?? '')));
                    $c = preg_match('/^(pawapay|fedapay|kkiapay|paydunya)/', strtolower(str_replace(' ', '', (string) $p->passerelle)), $x) ? $x[1] : '';
                    $v = $c !== '' && isset($s[$m]) ? Devises::valeurs($p)['recu'] : null;
                    if ($v !== null) {
                        $s[$m][$c] = round(($s[$m][$c] ?? 0) + $v, 2);
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $s;
    }

    public static function retirable(string $mode): float
    {
        return (float) (self::parMode()[$mode]['retirable'] ?? 0.0);
    }
}
