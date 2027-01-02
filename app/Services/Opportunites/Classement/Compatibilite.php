<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Classement;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Administration\Sections;
use App\Services\Opportunites\Apprentissage\ProfilRecherche;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Relation\AnalyseAnnonce;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Compatibilité d'une offre avec les CV de la personne (D-176) : une note sur 100 et, pour chaque point, oui ou non avec la raison.
 * Seul ce que l'annonce dit vraiment est jugé : un point absent de l'annonce ou du CV ne compte ni pour ni contre, et n'est jamais inventé.
 */
final class Compatibilite
{
    private const POIDS = ['metier' => 40, 'competences' => 25, 'experience' => 12, 'niveau' => 8, 'langues' => 8, 'lieu' => 7];

    private const LANGUES = ['Français' => 'francais|french', 'Anglais' => 'anglais|english', 'Espagnol' => 'espagnol|spanish', 'Allemand' => 'allemand|german|deutsch',
        'Portugais' => 'portugais|portuguese', 'Arabe' => 'arabe|arabic', 'Chinois' => 'chinois|mandarin|chinese', 'Italien' => 'italien|italian'];

    /** Ce que disent les CV de la personne ; null : visiteur, ou aucun CV enregistré. @return array<string,mixed>|null */
    public static function personne(int $userId): ?array
    {
        if (ProfilRecherche::estVisiteur($userId) || ! Schema::hasTable('cv')) {
            return null;
        }
        $cols = array_values(array_filter(['experiences', 'formations', 'langues'], fn ($c) => Schema::hasColumn('cv', $c)));
        $cv = DB::table('cv')->where('user_id', $userId)->orderByDesc('updated_at')->limit(10)->get(['id', ...$cols]);
        $p = $cv->isEmpty() ? null : ProfilRecherche::charger($userId);
        if ($p === null) {
            return null;
        }
        $mois = 0;
        $niveau = 0;
        $langues = [];
        foreach ($cv as $c) {
            $mois = max($mois, self::mois(self::liste($c->experiences ?? null)));
            foreach (self::liste($c->formations ?? null) as $f) {
                $niveau = max($niveau, (int) AnalyseAnnonce::niveauDe((string) ($f['diplome'] ?? '')));
            }
            foreach (self::liste($c->langues ?? null) as $l) {
                $n = Texte::normaliser((string) ($l['langue'] ?? $l['nom'] ?? ''));
                foreach (self::LANGUES as $nom => $re) {
                    if (preg_match('/\b(' . $re . ')\b/', $n)) {
                        $langues[$nom] = true;
                    }
                }
            }
        }

        return ['poids' => $p['poids'], 'pays' => $p['pays'], 'annees' => intdiv($mois, 12), 'mois' => $mois, 'niveau' => $niveau, 'langues' => array_keys($langues)];
    }

    /**
     * @param  array<string,mixed>  $q  résultat de personne()
     * @return array{note:int, points:list<array{ok:bool,texte:string}>, court:bool}|null  null : l'offre ne dit pas assez de choses
     */
    public static function calculer(array $q, object $o): ?array
    {
        $texte = Texte::normaliser($o->titre . ' ' . mb_substr(strip_tags((string) $o->description), 0, 6000));
        $plat = ' ' . $texte . ' ';
        $long = mb_strlen((string) $o->description) >= 200;
        $v = [];      // critère => [valeur 0-1, phrase]
        $metiers = array_filter($q['poids']['metiers'] ?? [], fn ($m) => $m['p'] > 0);

        if ($metiers !== []) {
            $domaine = Sections::domaineDe((object) ['titre' => (string) $o->titre, 'description' => (string) $o->description, 'domaine' => $o->domaine ?? null]);
            $m = ProfilRecherche::metierDe($q['poids'], (string) $o->titre, isset($o->intitule_id) ? (int) $o->intitule_id : null);
            $miens = array_unique(array_map(fn ($x) => JobSearchEngine::domainOf($x['l']), $metiers));
            $v['metier'] = match (true) {
                $m !== null => [1.0, 'Ce poste correspond à votre métier (' . $m['l'] . ')'],
                $domaine !== 'Autres' && in_array($domaine, $miens, true) => [0.6, 'Même domaine que le vôtre (' . $domaine . ')'],
                $domaine !== 'Autres' => [0.0, 'Domaine différent du vôtre (' . $domaine . ')'],
                default => [0.0, 'Ce n’est pas l’un de vos métiers'],
            };
        }

        $comp = array_filter($q['poids']['competences'] ?? [], fn ($c) => $c['p'] > 0);
        if ($comp !== [] && $long) {
            $l = array_values(array_map(fn ($c) => $c['l'], array_filter($comp, fn ($k) => str_contains($plat, ' ' . $k . ' '), ARRAY_FILTER_USE_KEY)));
            $v['competences'] = $l !== [] ? [min(1.0, 0.4 + 0.2 * count($l)), 'L’annonce cite ' . (count($l) > 1 ? count($l) . ' de vos compétences' : 'une de vos compétences') . ' : ' . implode(', ', array_slice($l, 0, 4))]
                : [0.0, 'L’annonce ne cite aucune de vos compétences'];
        }

        $x = AnalyseAnnonce::exigences($texte);
        $an = isset($o->experience_min) ? (int) $o->experience_min : $x['annees'];
        $ans = fn (int $n) => $n . ' an' . ($n > 1 ? 's' : '');
        if ($an === 0) {
            $v['experience'] = [1.0, 'Ouverte aux débutants'];
        } elseif ($an !== null && $q['mois'] > 0) {
            $eu = $q['annees'] > 0 ? $ans($q['annees']) : $q['mois'] . ' mois';
            $v['experience'] = $q['annees'] >= $an ? [1.0, 'Votre expérience (' . $eu . ') suffit : ' . $ans($an) . ' demandé' . ($an > 1 ? 's' : '')]
                : [0.6 * $q['mois'] / (12 * $an), 'Expérience demandée : ' . $ans($an) . '. Votre CV en montre ' . $eu];
        }

        $nv = isset($o->niveau_etudes) ? (int) $o->niveau_etudes : $x['niveau'];
        $noms = [1 => 'BEPC ou CAP', 2 => 'bac', 3 => 'bac + 2', 4 => 'licence', 5 => 'master', 6 => 'doctorat'];
        if ($nv !== null && $nv > 0 && $q['niveau'] > 0 && isset($noms[$nv])) {
            $v['niveau'] = $q['niveau'] >= $nv ? [1.0, 'Vous avez le niveau d’études demandé (' . $noms[$nv] . ')'] : [0.0, 'Niveau d’études demandé : ' . $noms[$nv]];
        }

        // une langue n'est « demandée » que si l'annonce le dit, pas dès qu'elle est nommée
        $dem = [];
        foreach (self::LANGUES as $nom => $re) {
            if (preg_match('/\b(courant|couramment|bilingue|maitrise|fluent|fluency|native|proficien\w*|parler|parle|exige|obligatoire|required)( \w+){0,4} (' . $re . ')\b|\b(' . $re . ')( \w+){0,3} (courant|couramment|exige|obligatoire|required|professionnel|fluent|bilingue|speak\w*|native)\b/', $texte)) {
                $dem[] = $nom;
            }
        }
        if ($dem !== [] && $q['langues'] !== []) {
            $manque = array_diff($dem, $q['langues']);
            $v['langues'] = $manque === [] ? [1.0, 'Vous parlez ' . (count($dem) > 1 ? 'les langues demandées' : 'la langue demandée') . ' (' . mb_strtolower(implode(', ', $dem)) . ')']
                : [1 - count($manque) / count($dem), 'Langue demandée, absente de votre CV : ' . mb_strtolower(implode(', ', $manque))];
        }

        $lieu = ' ' . Texte::normaliser((string) $o->lieu) . ' ';
        $ville = null;
        foreach ($q['poids']['villes'] ?? [] as $k => $w) {
            if ($w['p'] > 0 && str_contains($lieu, ' ' . $k . ' ')) {
                $ville = $w['l'];
                break;
            }
        }
        $pays = (string) ($o->pays ?? '');
        $distance = (int) ($o->teletravail ?? 0) === 1;
        if ($ville !== null || $distance || ($pays !== '' && $q['pays'])) {
            $v['lieu'] = match (true) {
                $ville !== null => [1.0, 'Dans votre ville (' . $ville . ')'],
                $distance => [0.9, 'Le travail peut se faire à distance'],
                $pays === $q['pays'] => [0.7, 'Dans votre pays (' . JobSearchEngine::countryName($pays) . ')'],
                default => [0.0, 'Dans un autre pays (' . JobSearchEngine::countryName($pays) . ')'],
            };
        }
        if (! isset($v['metier']) && ! isset($v['competences'])) {
            return null;   // sans métier ni compétence, une note ne voudrait rien dire
        }
        $total = 0;
        $somme = 0.0;
        $points = [];
        foreach (self::POIDS as $k => $w) {
            if (isset($v[$k])) {
                $total += $w;
                $somme += $w * $v[$k][0];
                $points[] = ['ok' => $v[$k][0] >= 0.5, 'texte' => $v[$k][1]];
            }
        }

        // ce que l'annonce ne dit pas reste un doute : il rapproche la note du milieu, pour qu'un seul point ne donne jamais 99
        $doute = (array_sum(self::POIDS) - $total) / 2;

        return ['note' => max(1, min(99, (int) round(100 * ($somme + $doute / 2) / ($total + $doute)))), 'points' => $points, 'court' => count($points) < 3];
    }

    /** Pour la fenêtre d'une offre. @return array{etat:string, note?:int, points?:list<array{ok:bool,texte:string}>, court?:bool}  etat : ok, sans_cv, incomplet */
    public static function pourOffre(int $userId, int $offreId): array
    {
        $q = self::personne($userId);
        if ($q === null) {
            return ['etat' => 'sans_cv'];
        }
        $o = DB::table('job_offers')->where('id', $offreId)->whereIn('statut', ['actif', 'expire'])->first();
        $c = $o ? self::calculer($q, $o) : null;

        return $c ? ['etat' => 'ok'] + $c : ['etat' => 'incomplet'];
    }

    /** Même note dans la liste « Pour vous » que dans la fenêtre. @param list<array<string,mixed>> $offres */
    public static function noterListe(int $userId, array $offres): array
    {
        $q = $offres === [] ? null : self::personne($userId);
        if ($q === null) {
            return $offres;
        }
        $rows = DB::table('job_offers')->whereIn('id', array_column($offres, 'id'))->get()->keyBy('id');
        foreach ($offres as &$o) {
            $c = isset($rows[$o['id']]) ? self::calculer($q, $rows[$o['id']]) : null;
            $o['score'] = $c['note'] ?? null;
        }

        return $offres;
    }

    /** @return list<array<string,mixed>> */
    private static function liste(mixed $json): array
    {
        $l = is_string($json) ? json_decode($json, true) : $json;

        return is_array($l) ? array_values(array_filter($l, 'is_array')) : [];
    }

    /** Mois d'expérience, sans compter deux fois les périodes qui se chevauchent. Une date illisible ne compte pas. */
    private static function mois(array $experiences): int
    {
        $vus = [];
        $auj = (int) date('Y') * 12 + (int) date('n') - 1;
        foreach ($experiences as $e) {
            $debut = self::date((string) ($e['date_debut'] ?? ''), false);
            $brut = Texte::normaliser((string) ($e['date_fin'] ?? ''));
            $fin = ! empty($e['en_cours']) || preg_match('/present|actuel|aujourd|ce jour|en cours|now|current/', $brut) ? $auj : self::date((string) ($e['date_fin'] ?? ''), true);
            if ($debut === null || $fin === null || $fin < $debut || $fin - $debut > 720) {
                continue;
            }
            for ($m = $debut; $m <= min($fin, $auj); $m++) {
                $vus[$m] = true;
            }
        }

        return count($vus);
    }

    private static function date(string $d, bool $fin): ?int
    {
        if (preg_match('#\b(\d{1,2})[/.-]((?:19|20)\d{2})\b#', $d, $m)) {
            return (int) $m[2] * 12 + max(1, min(12, (int) $m[1])) - 1;
        }
        if (preg_match('#\b((?:19|20)\d{2})-(\d{2})\b#', $d, $m)) {
            return (int) $m[1] * 12 + max(1, min(12, (int) $m[2])) - 1;
        }

        return preg_match('/\b((?:19|20)\d{2})\b/', $d, $m) ? (int) $m[1] * 12 + ($fin ? -1 : 0) : null;   // « 2017 – 2019 » : deux ans
    }
}
