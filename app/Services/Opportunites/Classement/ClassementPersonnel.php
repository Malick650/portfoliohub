<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Classement;

use App\Services\Opportunites\Apprentissage\ProfilRecherche;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Sources\Normaliseur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Classement des offres pour une personne, maintenant (§ 10 quater). Aucun appel externe, calculé à chaque affichage
 * sur 300 offres candidates au plus.
 *   score = 0,45 N (note recalculée avec le profil) + 0,20 A (affinité apprise) + 0,10 P (popularité corrigée, rang centile)
 *         + 0,10 V (nouveauté pour l'utilisateur) + 0,10 E (échéance) + 0,05 T (tendance) − pénalités
 * puis diversité des 30 premières places (même entreprise, même source, titres proches), une place sur dix pour la découverte,
 * et les raisons affichées (phrases fixes, aucune IA) à partir des composantes qui ont le plus compté.
 * Les 30 premières offres montrées sont enregistrées dans impressions avec leurs composantes.
 */
final class ClassementPersonnel
{
    public const MAX_CANDIDATS = 300;

    /** @var array<string, array<int,float>> intitulés en hausse par pays, lus une fois par classement */
    private static array $hausse = [];

    /**
     * @param  list<array<string,mixed>>  $offres  offres telles que l'interface les reçoit (id obligatoire)
     * @return list<array<string,mixed>>  les mêmes offres, triées, avec 'score' (0-100) et 'match' (raisons)
     */
    public static function classer(int $userId, array $offres, bool $decouverte = true, bool $noter = true): array
    {
        $offres = array_slice(array_values(array_filter($offres, fn ($o) => isset($o['id']))), 0, self::MAX_CANDIDATS);
        if ($offres === []) {
            return [];
        }
        $p = ProfilRecherche::charger($userId);
        $ids = array_map(fn ($o) => (int) $o['id'], $offres);
        $rows = DB::table('job_offers')->whereIn('id', $ids)->get(['id', 'titre', 'employeur', 'lieu', 'description', 'note', 'statut', 'canal', 'service',
            'lien_source', 'date_limite', 'date_publication', 'created_at', ...(Tendances::pret() ? ['pays', 'intitule_id'] : [])])->keyBy('id');
        self::$hausse = [];
        $actions = Schema::hasTable('job_user_actions') ? DB::table('job_user_actions')->whereIn('offer_id', $ids)
            ->selectRaw("offer_id, SUM(nb_clics) as clics, SUM(CASE WHEN statut = 'enregistre' THEN 1 ELSE 0 END) as sauv, "
                . "SUM(CASE WHEN statut = 'postule' THEN 1 ELSE 0 END) as cand")->groupBy('offer_id')->get()->keyBy('offer_id') : collect();
        $miennes = Schema::hasTable('job_user_actions') ? DB::table('job_user_actions')->where('user_id', $userId)->whereIn('offer_id', $ids)->get()->keyBy('offer_id') : collect();
        $impr = Schema::hasTable('impressions') ? DB::table('impressions')->whereIn('offre_id', $ids)->selectRaw('offre_id, COUNT(*) as n')->groupBy('offre_id')->pluck('n', 'offre_id') : collect();
        $vues = Schema::hasTable('impressions') ? DB::table('impressions')->where('user_id', $userId)->whereIn('offre_id', $ids)->distinct()->pluck('offre_id')->flip() : collect();
        $masquees = Schema::hasTable('job_user_actions') ? DB::table('job_user_actions as a')->join('job_offers as o', 'o.id', '=', 'a.offer_id')
            ->where('a.user_id', $userId)->where('a.statut', 'ignore')->whereNotNull('o.employeur')->get(['o.employeur', 'o.titre']) : collect();
        $masqueesCles = [];
        foreach ($masquees as $m) {
            $masqueesCles[Texte::normaliser((string) $m->employeur)] = true;
        }
        // série de relances (§ 9.4) : « Chercher plus loin » dans les 30 dernières minutes → les offres déjà montrées passent après
        $serie = Schema::hasTable('actions_journal') && DB::table('actions_journal')->where(['user_id' => $userId, 'type' => 'relance'])
            ->where('created_at', '>=', now()->subMinutes(30))->exists();
        $poidsC = (array) Reglages::get('classement_poids', []) + ['note' => 0.45, 'affinite' => 0.20, 'popularite' => 0.10, 'nouveaute' => 0.10, 'echeance' => 0.10, 'tendance' => 0.05];

        // popularité brute, puis rang centile parmi les candidates (une offre nouvelle n'est pas écrasée par une ancienne très vue)
        $brut = [];
        foreach ($ids as $id) {
            $a = $actions[$id] ?? null;
            $brut[$id] = (((int) ($a->clics ?? 0)) + 2 * (int) ($a->sauv ?? 0) + 5 * (int) ($a->cand ?? 0) + 1) / (((int) ($impr[$id] ?? 0)) + 20);
        }
        $tri = $brut;
        asort($tri);
        $rang = [];
        $n = count($tri);
        $i = 0;
        foreach ($tri as $id => $v) {
            $rang[$id] = $n > 1 ? $i / ($n - 1) : 0.5;
            $i++;
        }
        // égalités : même valeur, même rang (moyenne)
        $parValeur = [];
        foreach ($brut as $id => $v) {
            $parValeur[(string) $v][] = $rang[$id];
        }
        foreach ($brut as $id => $v) {
            $rang[$id] = array_sum($parValeur[(string) $v]) / count($parValeur[(string) $v]);
        }

        $calc = [];
        foreach ($offres as $o) {
            $id = (int) $o['id'];
            $r = $rows[$id] ?? null;
            if (! $r || (($miennes[$id]->statut ?? null) === 'ignore')) {
                continue;   // masquée par l'utilisateur : jamais montrée
            }
            [$c, $raisons] = self::composantes($r, $p, $rang[$id] ?? 0.5, isset($vues[$id]), (int) ($miennes[$id]->nb_clics ?? 0) > 0, $masqueesCles);
            if ($serie && isset($vues[$id])) {
                $c['penalites'] += 0.30;
            }
            $score = $poidsC['note'] * $c['N'] + $poidsC['affinite'] * $c['A'] + $poidsC['popularite'] * $c['P'] + $poidsC['nouveaute'] * $c['V']
                + $poidsC['echeance'] * $c['E'] + $poidsC['tendance'] * $c['T'] - $c['penalites'];
            $c['score'] = round($score, 4);
            $calc[] = ['o' => $o, 'r' => $r, 'c' => $c, 'raisons' => $raisons, 'score' => $score,
                'entreprise' => Texte::normaliser((string) $r->employeur), 'source' => self::source((string) $r->lien_source, (string) $r->canal),
                'mots' => array_values(array_filter(explode(' ', Texte::normaliser((string) $r->titre)), fn ($w) => mb_strlen($w) >= 3))];
        }
        usort($calc, fn ($x, $y) => $y['score'] <=> $x['score']);
        $calc = self::diversifier($calc, $decouverte && $p !== null, $p);

        $out = [];
        foreach ($calc as $pos => $x) {
            $o = $x['o'];
            $o['score'] = max(1, min(99, (int) round($x['score'] * 100)));
            $o['match'] = implode(' · ', $x['raisons']);
            $out[] = $o;
        }
        if ($noter) {
            self::noterImpressions($userId, array_slice($calc, 0, 30));
        }

        return $out;
    }

    /** @return array{0:array<string,float>, 1:list<string>} composantes et raisons (déjà triées par apport) */
    private static function composantes(object $r, ?array $p, float $popularite, bool $dejaVue, bool $cliquee, array $masqueesCles): array
    {
        $poids = $p['poids'] ?? null;
        $titre = ' ' . Texte::normaliser((string) $r->titre) . ' ';
        $texte = ' ' . Texte::normaliser($r->titre . ' ' . mb_substr((string) $r->description, 0, 3000)) . ' ';
        $lieu = ' ' . Texte::normaliser((string) $r->lieu) . ' ';
        $apports = [];

        // N : note de l'offre recalculée avec le profil (compétences retrouvées +10 au plus, ville du profil +5)
        $note = $r->note !== null ? (int) $r->note : 50;
        $comp = [];
        $metier = null;
        $ville = null;
        if ($poids) {
            foreach ($poids['competences'] as $k => $v) {
                if ($v['p'] > 0 && str_contains($texte, ' ' . $k . ' ')) {
                    $comp[] = $v['l'];
                }
            }
            $metier = ProfilRecherche::metierDe($poids, (string) $r->titre, isset($r->intitule_id) ? (int) $r->intitule_id : null)['l'] ?? null;
            foreach ($poids['villes'] as $k => $v) {
                if ($v['p'] > 0 && str_contains($lieu . $titre, ' ' . $k . ' ')) {
                    $ville = $v['l'];
                    break;
                }
            }
        }
        $bonus = min(10, 4 * count($comp)) + ($ville !== null ? 5 : 0);
        if ($metier !== null) {
            $note = max($note, 65);   // trouvée par la recherche de quelqu'un d'autre, mais c'est le métier de cette personne (D-087)
        }
        $N = max(0, min(100, $note + $bonus)) / 100;
        if ($metier !== null) {
            $apports[] = [0.45 * 0.35, 'Correspond à votre métier : ' . $metier];
        }
        if ($ville !== null) {
            $apports[] = [0.45 * 0.15, 'À ' . $ville];
        }
        if ($comp !== []) {
            $apports[] = [0.45 * 0.10 * min(1, count($comp) / 2), 'Tes compétences : ' . implode(', ', array_slice($comp, 0, 2))];
        }

        // A : affinité apprise (intitulé 0,4, service 0,25 à la place de la famille, entreprise 0,15, source 0,1, canal 0,1), poids / 3
        $A = 0.5;
        if ($poids && array_sum(array_map('count', $poids)) > 0) {
            $neutre = 1.0;
            $pm = $metier !== null ? max(array_map(fn ($v) => $v['p'], array_filter($poids['metiers'], fn ($v) => $v['l'] === $metier))) : 0.5;
            $ps = $poids['services'][(string) $r->service]['p'] ?? $neutre;
            $ent = Texte::normaliser((string) $r->employeur);
            $pe = $ent !== '' ? ($poids['entreprises'][$ent]['p'] ?? $neutre) : $neutre;
            $src = (string) $r->lien_source !== '' ? Normaliseur::source((string) $r->lien_source) : null;
            $pso = $src ? ($poids['sources'][$src['canal'] . ':' . $src['identifiant']]['p'] ?? $neutre) : $neutre;
            $pc = $poids['canaux'][(string) $r->canal]['p'] ?? $neutre;
            $A = (0.4 * $pm + 0.25 * $ps + 0.15 * $pe + 0.1 * $pso + 0.1 * $pc) / ProfilRecherche::MAX;
            if ($pe >= 1.3 && trim((string) $r->employeur) !== '') {
                $apports[] = [0.20 * 0.15 * $pe / 3, 'Tu as sauvegardé des offres de ' . trim((string) $r->employeur)];
            }
        }

        // P : popularité corrigée (rang centile)
        $P = $popularite;
        if ($P >= 0.85) {
            $apports[] = [0.10 * $P * 0.5, 'Source fiable, déjà utile à d\'autres'];
        }

        // V : nouveauté pour cet utilisateur
        $V = $cliquee ? 0.2 : ($dejaVue ? 0.4 : 1.0);
        $pub = $r->date_publication ?: $r->created_at;
        $age = $pub ? max(0, (int) floor((time() - strtotime((string) $pub)) / 86400)) : null;
        // les plus récentes d'abord : la nouveauté baisse avec l'âge de l'offre, jamais lue seulement comme une phrase (D-087)
        $V *= $age === null ? 0.5 : max(0.1, 1 - $age / 30);
        if ($age !== null && ! $cliquee && ! $dejaVue) {
            $apports[] = [0.10 * max(0, 1 - $age / 14), $age === 0 ? 'Publiée aujourd\'hui' : 'Publiée il y a ' . $age . ' jour' . ($age > 1 ? 's' : '')];
        }

        // E : échéance (moins de 2 jours : 0,5, pour laisser le temps de postuler sans tromper)
        $E = 0.2;
        if ($r->date_limite) {
            $j = (int) floor((strtotime((string) $r->date_limite) - strtotime(date('Y-m-d'))) / 86400);
            $E = match (true) {
                $j < 2 => 0.5,
                $j <= 7 => 1.0,
                $j <= 14 => 0.6,
                default => 0.3,
            };
            if ($j >= 0 && $j <= 14) {
                $apports[] = [0.10 * $E, $j === 0 ? 'Date limite aujourd\'hui' : 'Date limite dans ' . $j . ' jour' . ($j > 1 ? 's' : '')];
            }
        }

        // T : tendance de l'intitulé (§ 10 ter) : un métier en hausse dans le pays, seulement s'il correspond déjà au profil (jamais un métier sans rapport)
        $T = 0.0;
        if ($metier !== null && isset($r->intitule_id, $r->pays) && $r->intitule_id !== null) {
            $pays = (string) $r->pays;
            self::$hausse[$pays] ??= Tendances::enHausse($pays);
            $T = (float) (self::$hausse[$pays][(int) $r->intitule_id] ?? 0);
            if ($T >= 0.5) {
                $apports[] = [0.05 * $T, 'Métier qui recrute beaucoup en ce moment'];
            }
        }

        $pen = 0.0;
        if (! empty($r->teletravail) && (string) ($r->pays ?? '') === '') {
            $pen += 0.06;   // à distance depuis l'étranger : après les offres du pays (D-087)
        }
        if ((string) $r->statut === 'a_verifier') {
            $pen += 0.20;
        }
        if (isset($masqueesCles[Texte::normaliser((string) $r->employeur)]) && trim((string) $r->employeur) !== '') {
            $pen += 0.15;
        }
        usort($apports, fn ($x, $y) => $y[0] <=> $x[0]);

        return [['N' => round($N, 3), 'A' => round($A, 3), 'P' => round($P, 3), 'V' => $V, 'E' => $E, 'T' => $T, 'penalites' => $pen],
            array_slice(array_map(fn ($x) => $x[1], $apports), 0, 3)];
    }

    private static function source(string $url, string $canal): string
    {
        $s = $url !== '' ? Normaliseur::source($url) : null;

        return $s ? $s['canal'] . ':' . $s['identifiant'] : ($canal !== '' ? $canal : 'inconnue');
    }

    /**
     * Diversité des 30 premières places (choix glouton : 0,75 × score − 0,25 × similarité maximale avec les offres déjà placées ;
     * dans les 20 premières, 3 offres au plus par entreprise et 5 par source), puis découverte aux places 10, 20 et 30.
     */
    private static function diversifier(array $calc, bool $decouverte, ?array $p): array
    {
        $tete = [];
        $reste = $calc;
        $parEnt = [];
        $parSrc = [];
        while (count($tete) < 30 && $reste !== []) {
            $best = null;
            $bestV = null;
            foreach ($reste as $k => $x) {
                if (count($tete) < 20 && (($x['entreprise'] !== '' && ($parEnt[$x['entreprise']] ?? 0) >= 3) || ($parSrc[$x['source']] ?? 0) >= 5)) {
                    continue;
                }
                $sim = 0.0;
                foreach ($tete as $y) {
                    $sim = max($sim, self::similarite($x, $y));
                }
                $v = 0.75 * $x['score'] - 0.25 * $sim;
                if ($bestV === null || $v > $bestV) {
                    $bestV = $v;
                    $best = $k;
                }
            }
            if ($best === null) {
                break;   // seules restent des offres d'entreprises ou de sources déjà très présentes : elles passent après
            }
            $x = $reste[$best];
            unset($reste[$best]);
            $tete[] = $x;
            if ($x['entreprise'] !== '') {
                $parEnt[$x['entreprise']] = ($parEnt[$x['entreprise']] ?? 0) + 1;
            }
            $parSrc[$x['source']] = ($parSrc[$x['source']] ?? 0) + 1;
        }
        if ($decouverte) {
            // places 10, 20, 30 : la meilleure offre (note ≥ 60) d'un canal que l'utilisateur n'a jamais utilisé
            $connus = array_keys(array_filter($p['poids']['canaux'] ?? [], fn ($v) => true));
            foreach ([9, 19, 29] as $place) {
                if (! isset($tete[$place])) {
                    break;
                }
                foreach ($reste as $k => $x) {
                    if ((int) ($x['r']->note ?? 0) >= 60 && (string) $x['r']->canal !== '' && ! in_array((string) $x['r']->canal, $connus, true)) {
                        $x['raisons'] = array_merge(['À découvrir'], array_slice($x['raisons'], 0, 2));
                        array_splice($tete, $place, 0, [$x]);
                        unset($reste[$k]);
                        $connus[] = (string) $x['r']->canal;
                        break;
                    }
                }
            }
        }

        return array_merge($tete, array_values($reste));
    }

    private static function similarite(array $x, array $y): float
    {
        $inter = count(array_intersect($x['mots'], $y['mots']));
        $union = count(array_unique(array_merge($x['mots'], $y['mots'])));

        return 0.5 * ($x['entreprise'] !== '' && $x['entreprise'] === $y['entreprise'] ? 1 : 0)
            + 0.3 * ($x['source'] === $y['source'] ? 1 : 0) + 0.2 * ($union > 0 ? $inter / $union : 0);
    }

    private static function noterImpressions(int $userId, array $tete): void
    {
        if (! Schema::hasTable('impressions') || $userId <= 0 || ProfilRecherche::estVisiteur($userId)) {
            return;
        }
        $jour = date('Y-m-d');
        $lignes = [];
        foreach ($tete as $pos => $x) {
            $lignes[] = ['user_id' => $userId, 'offre_id' => (int) $x['o']['id'], 'position' => $pos + 1,
                'composantes' => json_encode($x['c']), 'jour' => $jour];
        }
        try {
            DB::table('impressions')->insertOrIgnore($lignes);
        } catch (\Throwable) {
        }
    }

    /** Offres de la liste créées après la visite précédente : « Nouveau depuis ta dernière visite ». */
    public static function nouvellesDepuis(array $offres, ?string $depuis): int
    {
        if ($depuis === null || $offres === []) {
            return 0;
        }

        return DB::table('job_offers')->whereIn('id', array_map(fn ($o) => (int) $o['id'], $offres))->where('created_at', '>', $depuis)->count();
    }
}
