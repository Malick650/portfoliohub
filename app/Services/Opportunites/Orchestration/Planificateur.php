<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Orchestration;

use App\Services\Opportunites\Chercheurs\Formules;
use App\Services\Opportunites\Chercheurs\Registre as Chercheurs;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Pays;
use App\Services\Opportunites\Noyau\Reglages;
use Illuminate\Support\Facades\DB;

/**
 * Répartition des requêtes payantes d'une chasse par échantillonnage de Thompson (§ 9.3).
 * Unité u = (chercheur, formule) pour le pays et le service du contexte.
 *  a_u = succès + a0, b_u = échecs + b0, avec a0 = mu_parent × 10 et b0 = (1 − mu_parent) × 10
 *  (mu_parent = rendement du chercheur dans ce pays × service, sinon a priori du chercheur).
 * Pour chaque requête : tirer theta_u ~ Beta(a_u, b_u), valeur = theta_u × offres attendues par appel,
 * donner la requête au meilleur u (une formule n'est pas jouée deux fois), et garantir une part d'exploration.
 */
final class Planificateur
{
    /** Poids de ce qui a été appris dans les autres pays. */
    private const AILLEURS = 0.25;

    /** Générateur aléatoire remplaçable par les tests (renvoie un réel dans ]0, 1[). */
    public static ?\Closure $alea = null;

    /**
     * @return array{plan: array<string, list<int>>, exploration: int}  chercheur => ids de formules dans l'ordre
     */
    public static function repartir(Contexte $c, int $budgetSerp): array
    {
        Formules::semer();
        $unites = self::unites($c);
        $plan = [];
        $explo = 0;
        if ($budgetSerp <= 0 || $unites === []) {
            return ['plan' => [], 'exploration' => 0];
        }
        $voulu = (int) round($budgetSerp * Reglages::decimal('exploration_part'));
        if ($budgetSerp >= 3) {
            $voulu = max(1, $voulu);
        }
        $restantes = $unites;
        // § 7.1 : les groupes appris sont visités en priorité (une formule « retour » par chasse, avant le tirage)
        foreach ($restantes as $k => $u) {
            if ($u['priorite'] && $budgetSerp >= 2) {
                $plan[$u['chercheur']][] = (int) $u['id'];
                unset($restantes[$k]);
                $budgetSerp--;
                break;
            }
        }
        // Facebook et Instagram sont fouillés par défaut (D-132) : leur meilleure formule, quand la recherche a au moins 3 et 5 requêtes
        foreach (['facebook' => 3, 'instagram' => 5] as $reseau => $mini) {
            $du = array_filter($restantes, fn ($u) => $u['chercheur'] === $reseau);
            if ($du === [] || isset($plan[$reseau]) || $budgetSerp < $mini) {
                continue;
            }
            uasort($du, fn ($x, $y) => $y['a'] / ($y['a'] + $y['b']) <=> $x['a'] / ($x['a'] + $x['b']));
            $k = array_key_first($du);
            $plan[$reseau][] = (int) $restantes[$k]['id'];
            unset($restantes[$k]);
            $budgetSerp--;
        }
        for ($i = 0; $i < $budgetSerp && $restantes !== []; $i++) {
            $dernier = $i === $budgetSerp - 1 || count($restantes) === 1;
            if ($dernier && ($explo < $voulu || $budgetSerp >= 3)) {
                // la dernière requête va au réseau le moins essayé DANS CE PAYS, puis à sa formule la moins essayée ; à égalité, au hasard
                $k = '';
                $min = null;
                foreach ($restantes as $id => $u) {
                    $rang = [$u['appels_reseau'] + 5 * count($plan[$u['chercheur']] ?? []), $u['essais'], self::u()];
                    if ($min === null || $rang < $min) {
                        $min = $rang;
                        $k = (string) $id;
                    }
                }
            } else {
                $best = null;
                $k = '';
                foreach ($restantes as $id => $u) {
                    // diversité : chaque formule de plus d'un même chercheur dans cette chasse vaut 30 % de moins
                    $deja = count($plan[$u['chercheur']] ?? []);
                    $v = self::beta($u['a'], $u['b']) * max(0.1, $u['attendu']) * (0.7 ** $deja);
                    if ($best === null || $v > $best) {
                        $best = $v;
                        $k = (string) $id;
                    }
                }
            }
            $u = $restantes[$k];
            $plan[$u['chercheur']][] = (int) $u['id'];
            if ($u['exploration'] || $u['essais'] < 3) {
                $explo++;
            }
            unset($restantes[$k]);
        }

        return ['plan' => $plan, 'exploration' => $explo];
    }

    /** @return array<string, array{id:int,chercheur:string,a:float,b:float,attendu:float,exploration:bool,essais:float,appels_reseau:int,priorite:bool}> */
    public static function unites(Contexte $c): array
    {
        // chercheurs coupés en administration (partout ou pour ce pays) : jamais planifiés
        $chercheurs = array_filter(Chercheurs::tous(), fn ($ch) => $ch->sait($c) && ! \App\Services\Opportunites\Administration\Sections::coupe($ch->cle(), $c->pays));
        if ($chercheurs === []) {
            return [];
        }
        $formules = DB::table('formules')->whereIn('chercheur', array_keys($chercheurs))->where('service', $c->service)
            ->whereIn('pays', ['*', $c->pays])->where('actif', true)->get();
        $stats = DB::table('stats_chercheurs')->where('pays', $c->pays)->where('service', $c->service)->where('famille', '')
            ->get()->keyBy('chercheur');
        $region = DB::table('stats_chercheurs')->whereIn('pays', self::paysDeLaRegion($c->pays))->where('service', $c->service)
            ->selectRaw('chercheur, SUM(appels) as appels, AVG(rendement) as rendement')->groupBy('chercheur')->get()->keyBy('chercheur');
        // mémoire par pays (D-085) : ce qui a marché ici, pour ce métier d'abord ; les autres pays ne servent que d'indice
        $locales = [];
        if (\App\Services\Opportunites\Apprentissage\Apprentissage::parPays()) {
            foreach (DB::table('formules_stats')->where('pays', $c->pays)->whereIn('famille', array_unique(['', $c->famille]))->get() as $l) {
                $locales[(int) $l->formule_id][$l->famille === '' ? 'pays' : 'metier'] = $l;
            }
        }
        $out = [];
        $service = \App\Services\Opportunites\Services\Registre::get($c->service);
        foreach ($formules as $f) {
            $ch = $chercheurs[$f->chercheur];
            if ($ch->requete($f, $c, $service) === null) {
                continue;   // formule inapplicable ici (aucun site connu, aucun synonyme) : elle ne prend pas de place dans le plan
            }
            $st = $stats[$f->chercheur] ?? null;
            $rg = $region[$f->chercheur] ?? null;
            $mu = match (true) {
                $st !== null && (int) $st->appels >= 5 => (float) $st->rendement,
                $rg !== null && (int) $rg->appels >= 5 => (float) $rg->rendement,
                default => $ch->aPriori(),
            };
            $mu = min(0.95, max(0.02, $mu));
            $ici = $locales[(int) $f->id]['pays'] ?? null;
            $metier = $locales[(int) $f->id]['metier'] ?? null;
            // sans aucune offre valide après 8 essais dans ce pays : mise de côté ici pendant 30 jours, puis réessayée
            if ($ici && (int) $ici->appels >= 8 && (int) $ici->offres_valides === 0 && strtotime((string) $ici->maj_le) > strtotime('-30 days')) {
                continue;
            }
            $essaisIci = $ici ? (float) $ici->succes + (float) $ici->echecs : 0.0;
            $succes = ($ici ? (float) $ici->succes : 0) + ($metier ? (float) $metier->succes : 0) + self::AILLEURS * max(0, (float) $f->succes - ($ici ? (float) $ici->succes : 0));
            $echecs = ($ici ? (float) $ici->echecs : 0) + ($metier ? (float) $metier->echecs : 0) + self::AILLEURS * max(0, (float) $f->echecs - ($ici ? (float) $ici->echecs : 0));
            $out[(string) $f->id] = [
                'id' => (int) $f->id, 'chercheur' => (string) $f->chercheur,
                'a' => $succes + $mu * 10, 'b' => $echecs + (1 - $mu) * 10,
                'attendu' => (float) ($ici && (int) $ici->appels >= 3 ? $ici->offres_par_appel : $f->offres_par_appel), 'exploration' => (bool) $f->exploration, 'essais' => $essaisIci,
                'appels_reseau' => (int) ($st->appels ?? 0),
                'priorite' => str_contains((string) $f->modele, '{groupes_or}'),
            ];
        }

        return $out;
    }

    /** @return list<string> */
    private static function paysDeLaRegion(string $pays): array
    {
        $r = Pays::region($pays);
        $tous = DB::table('stats_chercheurs')->distinct()->pluck('pays')->all();

        return array_values(array_filter($tous, fn ($p) => Pays::region((string) $p) === $r));
    }

    /** Tirage Beta(a, b) par deux tirages Gamma (Marsaglia et Tsang). */
    public static function beta(float $a, float $b): float
    {
        $x = self::gamma(max(0.01, $a));
        $y = self::gamma(max(0.01, $b));

        return $x + $y > 0 ? $x / ($x + $y) : 0.5;
    }

    private static function gamma(float $k): float
    {
        if ($k < 1) {
            return self::gamma($k + 1) * self::u() ** (1 / $k);
        }
        $d = $k - 1 / 3;
        $c = 1 / sqrt(9 * $d);
        while (true) {
            do {
                $x = self::normale();
                $v = 1 + $c * $x;
            } while ($v <= 0);
            $v = $v ** 3;
            $u = self::u();
            if ($u < 1 - 0.0331 * $x ** 4 || log($u) < 0.5 * $x * $x + $d * (1 - $v + log($v))) {
                return $d * $v;
            }
        }
    }

    private static function normale(): float
    {
        return sqrt(-2 * log(self::u())) * cos(2 * M_PI * self::u());
    }

    private static function u(): float
    {
        $f = self::$alea;
        $v = $f ? (float) $f() : mt_rand(1, mt_getrandmax() - 1) / mt_getrandmax();

        return min(1 - 1e-12, max(1e-12, $v));
    }
}
