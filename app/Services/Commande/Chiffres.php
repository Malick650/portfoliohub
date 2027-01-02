<?php

declare(strict_types=1);

namespace App\Services\Commande;

use Illuminate\Support\Facades\DB;

/** Tous les chiffres d'une période et ceux de la période d'avant, de même durée (D-095). */
final class Chiffres
{
    /** Courbes proposées : clé => [nom, unité]. */
    public const COURBES = ['ventes' => 'Chiffre d’affaires', 'visiteurs' => 'Visiteurs', 'inscriptions' => 'Inscriptions', 'documents' => 'Documents créés', 'attaques' => 'Tentatives suspectes'];

    /** Période demandée : raccourci (jour, 7j, 30j, 90j, 12m) ou dates choisies. @return array{du:int,au:int,nom:string} au = exclu */
    public static function periode(string $p, string $du = '', string $au = ''): array
    {
        $demain = \App\Support\Heure::temps('tomorrow');
        $ok = static fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4));
        if ($p === 'dates' && $ok($du) && $ok($au)) {
            [$a, $b] = [\App\Support\Heure::temps(min($du, $au) . ' midnight'), \App\Support\Heure::temps(max($du, $au) . ' midnight')];
            $b = min((int) strtotime('+1 day', $b), $demain);
            $a = max((int) $a, (int) strtotime('-5 years', $b));   // cinq ans au plus : la page reste rapide
            if ($a < $b) {
                return ['du' => $a, 'au' => $b, 'nom' => 'du ' . \App\Support\Heure::date('d/m/Y', $a) . ' au ' . \App\Support\Heure::date('d/m/Y', $b - 1)];
            }
        }
        $j = ['jour' => 1, '7j' => 7, '30j' => 30, '90j' => 90][$p] ?? null;
        if ($p === '12m') {
            return ['du' => \App\Support\Heure::temps('first day of -11 months midnight'), 'au' => $demain, 'nom' => '12 derniers mois'];
        }
        $j ??= 30;

        return ['du' => \App\Support\Heure::temps('-' . ($j - 1) . ' days midnight'), 'au' => $demain, 'nom' => $j === 1 ? 'aujourd’hui' : $j . ' derniers jours'];
    }

    /** Cases de la courbe : heures, jours ou mois selon la durée. @return array{pas:string,format:string,cles:array<string,int>} */
    private static function cases(int $du, int $au): array
    {
        $jours = ($au - $du) / 86400;
        [$pas, $f, $saut] = $jours <= 2 ? ['heure', 'Y-m-d H', '+1 hour'] : ($jours <= 92 ? ['jour', 'Y-m-d', '+1 day'] : ['mois', 'Y-m', 'first day of next month midnight']);
        $cles = [];
        for ($t = $du, $i = 0; $t < $au && $i < 400; $t = \App\Support\Heure::temps($saut, $t), $i++) {
            $cles[\App\Support\Heure::date($f, $t)] = $i;
        }

        return ['pas' => $pas, 'format' => $f, 'cles' => $cles];
    }

    public static function calculer(array $per, string $mode): array
    {
        ['du' => $du, 'au' => $au] = $per;
        $duree = $au - $du;
        $avant = self::brut($du - $duree, $du, $mode);
        $ici = self::brut($du, $au, $mode);
        $c = self::cases($du, $au);
        $cp = self::cases($du - $duree, $du);
        $courbes = [];
        foreach (self::COURBES as $k => $nom) {
            $courbes[$k] = ['nom' => $nom, 'valeurs' => self::ranger($ici['points'][$k], $c), 'avant' => array_slice(array_pad(self::ranger($avant['points'][$k], $cp), count($c['cles']), 0), 0, count($c['cles'])),
                'total' => $ici['totaux'][$k], 'total_avant' => $avant['totaux'][$k], 'evolution' => Outils::evolution($ici['totaux'][$k], $avant['totaux'][$k])];
        }
        $libelles = array_map(static fn ($k) => match ($c['pas']) {
            'heure' => substr($k, 11) . ' h', 'jour' => date('d/m', (int) strtotime($k)), default => date('m/Y', (int) strtotime($k . '-01')),
        }, array_keys($c['cles']));

        return ['periode' => ['nom' => $per['nom'], 'du' => \App\Support\Heure::date('Y-m-d', $du), 'au' => \App\Support\Heure::date('Y-m-d', $au - 1), 'pas' => $c['pas']], 'mode' => $mode, 'libelles' => $libelles, 'courbes' => $courbes,
            'ventes' => $ici['ventes'], 'ventes_avant' => $avant['ventes'], 'trafic' => $ici['trafic'], 'contenus' => $ici['contenus'], 'contenus_avant' => $avant['contenus'], 'abonnes' => Ventes::abonnes()];
    }

    /** @param list<array{0:int,1:float|int}> $points */
    private static function ranger(array $points, array $cases): array
    {
        $v = array_fill(0, count($cases['cles']), 0);
        foreach ($points as [$t, $n]) {
            $i = $cases['cles'][\App\Support\Heure::date($cases['format'], $t)] ?? null;
            if ($i !== null) {
                $v[$i] += $n;
            }
        }

        return $v;
    }

    private static function brut(int $du, int $au, string $mode): array
    {
        $a = date('Y-m-d H:i:s', $du);
        $b = date('Y-m-d H:i:s', $au);
        $lire = static function (callable $f, mixed $sinon) {
            try {
                return $f();
            } catch (\Throwable) {
                return $sinon;   // table absente : zéro, jamais une page en erreur
            }
        };
        $dates = static fn (string $table, ?callable $w = null) => $lire(function () use ($table, $w, $a, $b) {
            $q = DB::table($table)->where('created_at', '>=', $a)->where('created_at', '<', $b);

            return ($w ? $w($q) : $q)->limit(50000)->pluck('created_at')->map(fn ($d) => [(int) strtotime((string) $d), 1])->all();
        }, []);

        $lignes = Ventes::lignes($mode, $du, $au);
        $ok = array_values(array_filter($lignes, fn ($l) => $l['ok']));
        $ca = array_sum(array_column($ok, 'montant'));
        $parType = $parPlan = $parMoyen = [];
        $plans = $lire(fn () => DB::table('abonnements')->pluck('nom', 'id')->all(), []);
        foreach ($ok as $l) {
            $parType[$l['type']] = ($parType[$l['type']] ?? 0) + $l['montant'];
            if ($l['type'] === 'Abonnement') {
                $n = $plans[$l['plan']] ?? 'Formule supprimée';
                $parPlan[$n]['nb'] = ($parPlan[$n]['nb'] ?? 0) + 1;
                $parPlan[$n]['montant'] = ($parPlan[$n]['montant'] ?? 0) + $l['montant'];
            }
            if ($l['moyen'] !== '') {
                $parMoyen[$l['moyen']] = ($parMoyen[$l['moyen']] ?? 0) + $l['montant'];
            }
        }
        arsort($parType);
        arsort($parMoyen);
        uasort($parPlan, fn ($x, $y) => $y['montant'] <=> $x['montant']);

        $visites = $lire(fn () => DB::table('visites_site')->where('jour', '>=', \App\Support\Heure::date('Y-m-d', $du))->where('jour', '<', \App\Support\Heure::date('Y-m-d', $au))->where('appareil', '<>', 'robot')->limit(100000)
            ->get(['cle', 'debut', 'pages', 'pays', 'appareil', 'source', 'entree', 'user_id']), collect());
        $premier = $visites->sortBy('debut')->unique('cle');
        $top = static fn ($champ, $sinon, $n = 6) => $visites->countBy(fn ($v) => (string) ($v->{$champ} ?: $sinon))->sortDesc()->take($n)->map(fn ($nb, $nom) => ['nom' => (string) $nom, 'nb' => $nb])->values()->all();
        $inscr = $dates('users', fn ($q) => $q->whereRaw('COALESCE(is_guest, 0) = 0')->where('role', 1));
        $cv = $dates('cv');
        $lettres = $dates('lettres');
        $pf = $dates('portfolios');
        $suspects = $lire(fn () => DB::table('journal_securite')->where('gravite', '>=', 2)->where('created_at', '>=', $a)->where('created_at', '<', $b)->limit(50000)->get(['created_at', 'nb'])
            ->map(fn ($l) => [(int) strtotime((string) $l->created_at), (int) $l->nb])->all(), []);
        $payeurs = count(array_unique(array_column($ok, 'user_id')));
        $vues = ['portfolio' => $lire(fn () => (int) DB::table('portfolio_visites')->where('visited_at', '>=', $a)->where('visited_at', '<', $b)->count(), 0),
            'cv' => $lire(fn () => (int) DB::table('cv_visites')->where('visited_at', '>=', $a)->where('visited_at', '<', $b)->count(), 0)];

        return [
            'points' => ['ventes' => array_map(fn ($l) => [$l['date'], $l['montant']], $ok), 'visiteurs' => $premier->map(fn ($v) => [(int) strtotime((string) $v->debut), 1])->values()->all(),
                'inscriptions' => $inscr, 'documents' => array_merge($cv, $lettres, $pf), 'attaques' => $suspects],
            'totaux' => ['ventes' => round($ca, 2), 'visiteurs' => $premier->count(), 'inscriptions' => count($inscr), 'documents' => count($cv) + count($lettres) + count($pf), 'attaques' => array_sum(array_column($suspects, 1))],
            'ventes' => ['ca' => round($ca, 2), 'nb' => count($ok), 'essais' => count($lignes), 'reussite' => $lignes ? (int) round(count($ok) * 100 / count($lignes)) : null, 'panier' => $ok ? round($ca / count($ok), \App\Support\Paiement\Devises::decimales()) : 0,
                'payeurs' => $payeurs, 'frais' => round(array_sum(array_column($ok, 'frais')), 2), 'devise' => \App\Support\Paiement\Devises::nom(\App\Support\Paiement\Devises::affichage()), 'devant' => \App\Support\Paiement\Devises::DEVANT[\App\Support\Paiement\Devises::affichage()] ?? '', 'decimales' => \App\Support\Paiement\Devises::decimales(), 'non_convertis' => count(array_filter(array_column($ok, 'hors'))),
                'par_type' => array_map(fn ($n, $m) => ['nom' => $n, 'montant' => $m], array_keys($parType), $parType), 'par_plan' => array_map(fn ($n, $x) => ['nom' => $n] + $x, array_keys($parPlan), $parPlan),
                'par_moyen' => array_slice(array_map(fn ($n, $m) => ['nom' => (string) $n, 'montant' => $m], array_keys($parMoyen), $parMoyen), 0, 5)],
            'trafic' => ['pages' => (int) $visites->sum('pages'), 'par_visite' => $visites->count() ? round($visites->sum('pages') / $visites->count(), 1) : 0, 'pays' => $top('pays', 'Pays inconnu'), 'appareils' => $top('appareil', 'desktop'),
                'sources' => $top('source', 'Accès direct'), 'entrees' => $top('entree', '/'), 'vues_portfolio' => $vues['portfolio'], 'vues_cv' => $vues['cv'],
                'debut' => $lire(fn () => ($d = DB::table('visites_site')->min('jour')) ? date('d/m/Y', (int) strtotime((string) $d)) : null, null)],
            'contenus' => ['cv' => count($cv), 'lettres' => count($lettres), 'portfolios' => count($pf)],
        ];
    }
}
