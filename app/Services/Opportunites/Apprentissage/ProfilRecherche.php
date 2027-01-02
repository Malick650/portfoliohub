<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Apprentissage;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Noyau\Texte;
use App\Services\Opportunites\Sources\Normaliseur;
use App\Services\Opportunites\Sources\Repertoire;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profil de recherche d'un utilisateur inscrit (§ 11 « par utilisateur », § 9 bis). Jamais pour un compte visiteur.
 *  - Point de départ : CV et portfolios (JobSearchEngine::profile) ; chaque poste, compétence et ville reçoit le poids 1.
 *    Le profil est recalculé quand les CV changent (empreinte), sans effacer ce que les actions ont appris.
 *  - Chaque action ajuste les poids de ce que l'offre contient : vue +0,05, clic +0,1, sauvegarde +0,3, candidature +0,5,
 *    masquée −0,3, signalée −0,5 ; poids bornés entre 0 et 3, × 0,98 chaque semaine (opportunites:apprendre).
 *  - Une recherche tapée ajoute son métier au poids 0,5 ; une relance baisse de 0,1 les canaux des offres montrées sans clic.
 *  - L'utilisateur voit, corrige et peut vider son profil (« Ce que je cherche »).
 */
final class ProfilRecherche
{
    public const AXES = ['metiers', 'competences', 'villes', 'services', 'canaux', 'entreprises', 'sources'];

    public const PAS = ['vue' => 0.05, 'clic' => 0.1, 'sauvegarde' => 0.3, 'candidature' => 0.5, 'masque' => -0.3, 'signale' => -0.5];

    /** Bonus au rendement de la source d'une offre (§ 11) ; une offre signalée retire 10 points de fiabilité. */
    private const BONUS_SOURCE = ['clic' => 0.02, 'sauvegarde' => 0.05, 'candidature' => 0.1];

    public const MAX = 3.0;

    private const CORRIGES = ['metiers', 'competences', 'villes'];

    public static function pret(): bool
    {
        static $ok = false;   // seul « prêt » est retenu : la table peut apparaître pendant l'exécution (migration automatique)

        return $ok = $ok || (Schema::hasTable('profils_recherche') && Schema::hasColumn('profils_recherche', 'cv_empreinte'));
    }

    public static function estVisiteur(int $userId): bool
    {
        return Schema::hasColumn('users', 'is_guest') && (int) DB::table('users')->where('id', $userId)->value('is_guest') === 1;
    }

    /**
     * Profil de l'utilisateur, créé ou mis à jour depuis ses CV si besoin.
     *
     * @return array{pays:?string, pays_ouverts:list<string>, niveau:?string, poids:array<string,array<string,array{l:string,p:float}>>,
     *               derniere_visite_le:?string, visite_precedente_le:?string, suggestions_masquees:list<string>}|null
     */
    public static function charger(int $userId): ?array
    {
        if ($userId <= 0 || ! self::pret() || self::estVisiteur($userId)) {
            return null;
        }
        $row = DB::table('profils_recherche')->where('user_id', $userId)->first();
        $cv = JobSearchEngine::profile($userId);
        $empreinte = sha1(json_encode([array_values($cv['titres']), array_values($cv['competences_toutes'] ?? $cv['competences']), array_values($cv['villes']), $cv['pays'], array_keys($cv['loisirs'] ?? [])]));
        if (! $row) {
            $poids = self::vide();
            self::depuisCv($poids, $cv);
            DB::table('profils_recherche')->insertOrIgnore(['user_id' => $userId, 'pays' => $cv['pays'], 'poids' => json_encode($poids, JSON_UNESCAPED_UNICODE),
                'cv_empreinte' => $empreinte, 'maj_le' => now(), 'decroissance_le' => now()]);
            $row = DB::table('profils_recherche')->where('user_id', $userId)->first();
        } elseif ((string) $row->cv_empreinte !== $empreinte) {
            // un CV a changé : ses nouveaux postes, compétences et villes entrent au poids 1 (ce qui a été appris est gardé)
            $poids = self::poids($row->poids);
            $retires = self::retires($row->poids);
            self::depuisCv($poids, $cv, $retires);
            $poids['competences'] = array_diff_key($poids['competences'], $cv['loisirs'] ?? []);   // un loisir pris autrefois pour une compétence
            DB::table('profils_recherche')->where('id', $row->id)->update(['poids' => self::encoder($poids, $retires), 'cv_empreinte' => $empreinte,
                'pays' => $row->pays ?: $cv['pays'], 'maj_le' => now()]);
            $row = DB::table('profils_recherche')->where('id', $row->id)->first();
        }

        return $row ? self::versTableau($row) : null;
    }

    public static function versTableau(object $row): array
    {
        return [
            'pays' => $row->pays ?: null,
            'pays_ouverts' => array_values(array_filter((array) (json_decode((string) $row->pays_ouverts, true) ?: []), 'is_string')),
            'niveau' => $row->niveau ?: null,
            'modifie' => (bool) $row->onboarding_fait,   // l'utilisateur a corrigé son profil lui-même
            'alertes_actives' => (bool) ($row->alertes_actives ?? true),
            'alertes_email' => (bool) ($row->alertes_email ?? false),
            'visible_recruteurs' => (bool) ($row->visible_recruteurs ?? true),
            'poids' => self::poids($row->poids),
            'derniere_visite_le' => $row->derniere_visite_le,
            'visite_precedente_le' => $row->visite_precedente_le,
            'suggestions_masquees' => array_values(array_filter((array) (json_decode((string) $row->suggestions_masquees, true) ?: []), 'is_string')),
        ];
    }

    /** @return array<string,array<string,array{l:string,p:float}>> */
    public static function poids(mixed $json): array
    {
        $p = is_array($json) ? $json : (json_decode((string) $json, true) ?: []);
        $out = self::vide();
        foreach (self::AXES as $axe) {
            foreach ((array) ($p[$axe] ?? []) as $k => $v) {
                if (is_array($v) && isset($v['l'], $v['p']) && is_string($k) && $k !== '') {
                    $out[$axe][$k] = ['l' => (string) $v['l'], 'p' => max(0.0, min(self::MAX, (float) $v['p']))];
                }
            }
        }

        return self::nettoyer($out);
    }

    /** Ce qu'une ancienne lecture des CV a mal rangé (D-179) : un pays parmi les villes, « domaine de la caisse » pour un métier, tout en majuscules. */
    private static function nettoyer(array $p): array
    {
        $n = ['metiers' => [], 'villes' => []];
        foreach (['metiers' => JobSearchEngine::metierDuTitre(...), 'villes' => JobSearchEngine::villeSeule(...)] as $axe => $lire) {
            foreach ($p[$axe] as $v) {
                $l = $lire($v['l']);
                $k = Texte::normaliser($l);
                if ($k !== '' && (! isset($n[$axe][$k]) || $n[$axe][$k]['p'] < $v['p'])) {
                    $n[$axe][$k] = ['l' => self::casse($l), 'p' => $v['p']];
                }
            }
        }

        return $n + $p;
    }

    private static function casse(string $l): string
    {
        if (mb_strlen($l) < 5 || mb_strtoupper($l) !== $l) {
            return $l;
        }
        $m = array_map(fn ($w) => preg_match('/^(RH|IT|BTP|SIG|HSE|QHSE|SEO|UX|UI|PHP|SQL|CM|RSE|ONG|TP|VTC|PL|VL)$/', $w) ? $w : mb_strtolower($w), explode(' ', $l));

        return mb_strtoupper(mb_substr($m[0], 0, 1)) . mb_substr(implode(' ', $m), 1);
    }

    private static function vide(): array
    {
        return array_fill_keys(self::AXES, []);
    }

    private static function depuisCv(array &$poids, array $cv, array $retires = []): void
    {
        foreach (['metiers' => $cv['titres'], 'competences' => $cv['competences_toutes'] ?? $cv['competences'], 'villes' => $cv['villes']] as $axe => $liste) {
            foreach ($liste as $libelle) {
                $k = Texte::normaliser((string) $libelle);
                if ($k !== '' && ! isset($poids[$axe][$k]) && ! isset($retires[$axe][$k])) {
                    $poids[$axe][$k] = ['l' => mb_substr((string) $libelle, 0, 80), 'p' => 1.0];
                }
            }
        }
    }

    private static function ecrire(int $userId, array $poids): void
    {
        $retires = self::retires(DB::table('profils_recherche')->where('user_id', $userId)->value('poids'));
        DB::table('profils_recherche')->where('user_id', $userId)->update(['poids' => self::encoder($poids, $retires), 'maj_le' => now()]);
    }

    /** Ce que la personne a retiré elle-même : jamais remis par un CV (D-168). Rangé à côté des poids. @return array<string,array<string,1>> */
    private static function retires(mixed $json): array
    {
        $out = [];
        foreach ((array) ((json_decode((string) $json, true) ?: [])['retires'] ?? []) as $axe => $liste) {
            if (in_array($axe, self::CORRIGES, true) && is_array($liste)) {
                $out[$axe] = array_fill_keys(array_slice(array_filter($liste, 'is_string'), -80), 1);
            }
        }

        return $out;
    }

    private static function encoder(array $poids, array $retires): string
    {
        foreach ($retires as $axe => $liste) {   // tapé ou cherché de nouveau : il n'est plus retiré
            $retires[$axe] = array_map('strval', array_keys(array_diff_key($liste, $poids[$axe] ?? [])));
        }
        $retires = array_filter($retires);

        return (string) json_encode($poids + ($retires ? ['retires' => $retires] : []), JSON_UNESCAPED_UNICODE);
    }

    /** Une recherche retirée de l'historique n'influence plus le choix des offres ; un métier venu d'un CV reste. */
    public static function oublier(int $userId, string $requete): void
    {
        $k = Texte::normaliser($requete);
        if ($k === '' || ($p = self::charger($userId)) === null || ! isset($p['poids']['metiers'][$k])) {
            return;
        }
        if (in_array($k, array_map(Texte::normaliser(...), JobSearchEngine::profile($userId)['titres']), true)) {
            return;
        }
        unset($p['poids']['metiers'][$k]);
        self::ecrire($userId, $p['poids']);
    }

    /**
     * Une action sur une offre : poids du profil, journal des actions, rendement et fiabilité de la source de l'offre.
     */
    public static function action(int $userId, int $offreId, string $type): void
    {
        if (! isset(self::PAS[$type]) || $userId <= 0 || ! self::pret() || self::estVisiteur($userId)) {
            return;
        }
        $o = DB::table('job_offers')->where('id', $offreId)->first(['id', 'titre', 'employeur', 'lieu', 'description', 'service', 'canal', 'lien_source']);
        if (! $o) {
            return;
        }
        try {
            DB::table('actions_journal')->insert(['user_id' => $userId, 'offre_id' => $offreId, 'type' => $type, 'created_at' => now()]);
        } catch (\Throwable) {
        }
        $p = self::charger($userId);
        if ($p === null) {
            return;
        }
        $poids = $p['poids'];
        $pas = self::PAS[$type];
        $titre = ' ' . Texte::normaliser((string) $o->titre) . ' ';
        $texte = ' ' . Texte::normaliser($o->titre . ' ' . mb_substr((string) $o->description, 0, 3000)) . ' ';
        $lieu = ' ' . Texte::normaliser((string) $o->lieu) . ' ';
        $ajuster = function (string $axe, string $k, string $libelle) use (&$poids, $pas) {
            if ($k === '') {
                return;
            }
            $cur = $poids[$axe][$k]['p'] ?? null;
            if ($cur === null && $pas <= 0) {
                $cur = 1.0;   // une première action négative fait descendre sous le neutre
            }
            $poids[$axe][$k] = ['l' => mb_substr($poids[$axe][$k]['l'] ?? $libelle, 0, 80), 'p' => round(max(0.0, min(self::MAX, ($cur ?? 1.0) + $pas)), 3)];
        };
        foreach ($poids['metiers'] as $k => $v) {
            if (str_contains($titre, ' ' . $k . ' ')) {
                $ajuster('metiers', $k, $v['l']);
            }
        }
        foreach ($poids['competences'] as $k => $v) {
            if (str_contains($texte, ' ' . $k . ' ')) {
                $ajuster('competences', $k, $v['l']);
            }
        }
        foreach ($poids['villes'] as $k => $v) {
            if (str_contains($lieu, ' ' . $k . ' ')) {
                $ajuster('villes', $k, $v['l']);
            }
        }
        if ((string) $o->service !== '') {
            $ajuster('services', (string) $o->service, (string) $o->service);
        }
        if ((string) $o->canal !== '') {
            $ajuster('canaux', (string) $o->canal, (string) $o->canal);
        }
        if (trim((string) $o->employeur) !== '') {
            $ajuster('entreprises', Texte::normaliser((string) $o->employeur), trim((string) $o->employeur));
        }
        $src = (string) $o->lien_source !== '' ? Normaliseur::source((string) $o->lien_source) : null;
        if ($src) {
            $ajuster('sources', $src['canal'] . ':' . $src['identifiant'], $src['identifiant']);
        }
        self::ecrire($userId, $poids);
        self::apprendreSource($o, $type);
        Apprentissage::retour($userId, (int) $o->id, $type);
    }

    /** Les clics, sauvegardes et candidatures nourrissent le rendement de la source ; un signalement baisse sa fiabilité. */
    private static function apprendreSource(object $o, string $type): void
    {
        if (! Repertoire::disponible() || (string) $o->lien_source === '' || ! ($src = Normaliseur::source((string) $o->lien_source))) {
            return;
        }
        $q = DB::table('sources')->where(['canal' => $src['canal'], 'identifiant' => $src['identifiant']]);
        if (isset(self::BONUS_SOURCE[$type])) {
            $col = ['clic' => 'clics', 'sauvegarde' => 'sauvegardes', 'candidature' => 'candidatures'][$type];
            (clone $q)->update([$col => DB::raw($col . ' + 1'),
                'rendement' => DB::raw('CASE WHEN rendement + ' . self::BONUS_SOURCE[$type] . ' > 1 THEN 1 ELSE rendement + ' . self::BONUS_SOURCE[$type] . ' END')]);
        } elseif ($type === 'signale') {
            (clone $q)->update(['fiabilite' => DB::raw('CASE WHEN fiabilite < 10 THEN 0 ELSE fiabilite - 10 END')]);
        }
    }

    /**
     * Métier du profil auquel cette offre correspond : mêmes mots, ou même métier du référentiel (« Cheffe de projet digital » et
     * « Project manager », « Junior Full Stack Web Developer » et « Développeur web »), D-087. @return array{l:string,p:float}|null
     */
    public static function metierDe(array $poids, string $titre, ?int $intituleId = null): ?array
    {
        $t = ' ' . Texte::normaliser($titre) . ' ';
        $trouve = null;
        $codeOffre = false;
        foreach ($poids['metiers'] ?? [] as $k => $v) {
            if ($v['p'] <= ($trouve['p'] ?? 0.0)) {
                continue;
            }
            // un rang seul (« Manager ») n'est pas un métier : il ferait correspondre « Community Manager » à tout le monde (D-132)
            if (preg_match('/^(general |senior |junior )?(manager|responsable|directeur|directrice|chef|cheffe|assistante?|agent|consultante?|stagiaire|employe|cadre)$/', (string) $k)) {
                if (preg_replace('/ (h f|f h|hf)$/', '', trim($t)) !== (string) $k) {
                    continue;
                }
            }
            if (str_contains($t, ' ' . $k . ' ')) {
                $trouve = $v;

                continue;
            }
            self::$intitules[$k] ??= \App\Services\Opportunites\Classement\Intitules::trouver((string) $v['l']) ?? 0;
            if (self::$intitules[$k] === 0) {
                continue;
            }
            if ($codeOffre === false) {
                $codeOffre = $intituleId ?: (\App\Services\Opportunites\Classement\Intitules::trouver($titre) ?? 0);
            }
            if (self::$intitules[$k] === (int) $codeOffre) {
                $trouve = $v;
            }
        }

        return $trouve;
    }

    /** @var array<string,int> métier du profil => intitulé du référentiel (0 : inconnu) */
    private static array $intitules = [];

    /** Une recherche tapée : son métier entre dans le profil au poids 0,5 s'il n'y est pas. */
    public static function recherche(int $userId, string $metier, string $ville = ''): void
    {
        $k = Texte::normaliser($metier);
        if ($k === '' || mb_strlen($k) > 80 || ! preg_match('/^\p{L}[\p{L}\d ]*$/u', $k) || ($p = self::charger($userId)) === null) {
            return;
        }
        $avant = $p['poids'];
        // chaque recherche du même métier le renforce un peu : ce qu'une personne cherche souvent compte autant que son CV (D-087)
        // (une fois par jour et par métier au plus)
        $neuf = \Illuminate\Support\Facades\Cache::add('profil:recherche:' . $userId . ':' . sha1($k), 1, 86400);
        if (! isset($p['poids']['metiers'][$k])) {
            $p['poids']['metiers'][$k] = ['l' => mb_substr(trim($metier), 0, 80), 'p' => 0.5];
        } elseif ($neuf) {
            $p['poids']['metiers'][$k]['p'] = round(min(self::MAX, max($p['poids']['metiers'][$k]['p'], 0.5) + 0.1), 3);
        }
        $v = Texte::normaliser($ville);
        if ($v !== '' && mb_strlen($v) <= 60 && ! isset($p['poids']['villes'][$v])) {
            $p['poids']['villes'][$v] = ['l' => mb_substr(trim($ville), 0, 60), 'p' => 0.5];
        }
        if ($p['poids'] !== $avant) {
            self::ecrire($userId, $p['poids']);
        }
    }

    /** Relance (« Chercher plus loin ») : les canaux des offres montrées aujourd'hui sans clic perdent 0,1. */
    public static function relance(int $userId): void
    {
        if (($p = self::charger($userId)) === null || ! Schema::hasTable('impressions')) {
            return;
        }
        $canaux = DB::table('impressions as i')->join('job_offers as o', 'o.id', '=', 'i.offre_id')
            ->leftJoin('job_user_actions as a', fn ($j) => $j->on('a.offer_id', '=', 'i.offre_id')->where('a.user_id', '=', $userId))
            ->where('i.user_id', $userId)->where('i.jour', date('Y-m-d'))->where(fn ($w) => $w->whereNull('a.nb_clics')->orWhere('a.nb_clics', 0))
            ->whereNotNull('o.canal')->distinct()->pluck('o.canal')->all();
        foreach ($canaux as $c) {
            $cur = $p['poids']['canaux'][$c]['p'] ?? 1.0;
            $p['poids']['canaux'][$c] = ['l' => $c, 'p' => round(max(0.0, $cur - 0.1), 3)];
        }
        if ($canaux !== []) {
            self::ecrire($userId, $p['poids']);
        }
    }

    /**
     * Visite de l'espace : renvoie la date de la visite précédente (« Nouveau depuis ta dernière visite »).
     * Une visite compte comme nouvelle après 6 h sans passage ; sinon la date de référence reste celle de la visite d'avant.
     */
    public static function visite(int $userId): ?string
    {
        if (($p = self::charger($userId)) === null) {
            return null;
        }
        $derniere = $p['derniere_visite_le'];
        if ($derniere === null || strtotime((string) $derniere) < strtotime('-6 hours')) {
            DB::table('profils_recherche')->where('user_id', $userId)->update(['visite_precedente_le' => $derniere, 'derniere_visite_le' => now()]);

            return $derniere;
        }
        DB::table('profils_recherche')->where('user_id', $userId)->update(['derniere_visite_le' => now()]);

        return $p['visite_precedente_le'];
    }

    /**
     * « Ce que je cherche » : l'utilisateur corrige son profil. Les listes reçues remplacent les métiers, compétences, villes,
     * services et canaux (un élément gardé conserve son poids, un élément nouveau entre au poids 1).
     */
    public static function modifier(int $userId, array $d): ?array
    {
        if (($p = self::charger($userId)) === null) {
            return null;
        }
        $poids = $p['poids'];
        $retires = self::retires(DB::table('profils_recherche')->where('user_id', $userId)->value('poids'));
        $listes = ['metiers' => 20, 'competences' => 60, 'villes' => 12, 'services' => 3, 'canaux' => 8];
        foreach ($listes as $axe => $max) {
            if (! array_key_exists($axe, $d) || ! is_array($d[$axe])) {
                continue;
            }
            $nouveau = [];
            foreach (array_slice($d[$axe], 0, $max) as $libelle) {
                $v = Texte::valeurSure($libelle, 2, 80);
                if ($axe === 'services' && ! in_array($v, ['emploi', 'stage', 'bourse'], true)) {
                    continue;
                }
                $k = in_array($axe, ['services', 'canaux'], true) ? (string) $v : Texte::normaliser((string) $v);
                if ($v !== null && $k !== '') {
                    $nouveau[$k] = $poids[$axe][$k] ?? ['l' => $v, 'p' => 1.0];
                }
            }
            if (in_array($axe, self::CORRIGES, true)) {
                $retires[$axe] = ($retires[$axe] ?? []) + array_fill_keys(array_keys(array_diff_key($poids[$axe], $nouveau)), 1);
            }
            $poids[$axe] = $nouveau;
        }
        $maj = ['poids' => self::encoder($poids, $retires), 'onboarding_fait' => true, 'maj_le' => now()];
        if (array_key_exists('pays', $d)) {
            $maj['pays'] = JobSearchEngine::resolveCountry((string) $d['pays']);
        }
        if (array_key_exists('pays_ouverts', $d) && is_array($d['pays_ouverts'])) {
            $ouverts = [];
            foreach ($d['pays_ouverts'] as $code) {
                $c = JobSearchEngine::resolveCountry((string) $code);
                if ($c && $c !== ($maj['pays'] ?? $p['pays']) && ! in_array($c, $ouverts, true) && count($ouverts) < 3) {
                    $ouverts[] = $c;
                }
            }
            $maj['pays_ouverts'] = json_encode($ouverts);
        }
        foreach (['alertes_actives', 'alertes_email', 'visible_recruteurs'] as $k) {   // lot 6 (§ 12.1, § 12.4)
            if (array_key_exists($k, $d) && Schema::hasColumn('profils_recherche', $k)) {
                $maj[$k] = (bool) $d[$k];
            }
        }
        if (array_key_exists('niveau', $d)) {
            $maj['niveau'] = in_array($d['niveau'], ['debutant', 'confirme', 'senior', 'etudiant'], true) ? $d['niveau'] : null;
        }
        DB::table('profils_recherche')->where('user_id', $userId)->update($maj);

        return self::charger($userId);
    }

    /** Vider le profil : tout ce qui a été appris est effacé ; au prochain chargement, il repart des CV et portfolios. */
    public static function vider(int $userId): bool
    {
        if (self::charger($userId) === null) {
            return false;
        }
        DB::table('profils_recherche')->where('user_id', $userId)->update(['poids' => json_encode(self::vide()), 'pays_ouverts' => null, 'niveau' => null,
            'suggestions_masquees' => null, 'onboarding_fait' => false, 'cv_empreinte' => null, 'maj_le' => now()]);

        return true;
    }

    public static function masquerSuggestion(int $userId, string $cle): void
    {
        if (($p = self::charger($userId)) === null || ! preg_match('/^[a-z_]{3,20}$/', $cle)) {
            return;
        }
        $m = array_values(array_unique(array_merge($p['suggestions_masquees'], [$cle])));
        DB::table('profils_recherche')->where('user_id', $userId)->update(['suggestions_masquees' => json_encode($m)]);
    }

    /**
     * Une suggestion à la fois pour un profil plus complet (§ 9 ter), masquable définitivement.
     *
     * @return array{cle:string, texte:string}|null
     */
    public static function suggestion(array $p): ?array
    {
        $choix = [
            'metier' => [$p['poids']['metiers'] === [], 'Indiquez le métier visé dans « Ce que je cherche » : les offres seront choisies pour vous.'],
            'ville' => [$p['poids']['villes'] === [], 'Ajoutez votre ville pour voir les offres près de chez vous.'],
            'competences' => [$p['poids']['competences'] === [], 'Votre profil n’a pas de compétences : les offres seront moins précises.'],
        ];
        foreach ($choix as $cle => [$manque, $texte]) {
            if ($manque && ! in_array($cle, $p['suggestions_masquees'], true)) {
                return ['cle' => $cle, 'texte' => $texte];
            }
        }

        return null;
    }

    /** Décroissance hebdomadaire (× 0,98) des poids appris, pour suivre l'évolution de l'utilisateur. Renvoie le nombre de profils. */
    public static function decroitre(): int
    {
        if (! self::pret()) {
            return 0;
        }
        $n = 0;
        foreach (DB::table('profils_recherche')->where(fn ($w) => $w->whereNull('decroissance_le')->orWhere('decroissance_le', '<', now()->subDays(7)))
            ->limit(2000)->get(['id', 'poids']) as $row) {
            $poids = self::poids($row->poids);
            foreach ($poids as $axe => $liste) {
                foreach ($liste as $k => $v) {
                    $poids[$axe][$k]['p'] = round($v['p'] * 0.98, 3);
                }
            }
            DB::table('profils_recherche')->where('id', $row->id)->update(['poids' => self::encoder($poids, self::retires($row->poids)), 'decroissance_le' => now()]);
            $n++;
        }

        return $n;
    }

    /** Pour l'interface : listes lisibles, du plus fort au plus faible. */
    public static function pourAffichage(array $p): array
    {
        $out = ['pays' => $p['pays'], 'pays_ouverts' => $p['pays_ouverts'], 'niveau' => $p['niveau'],
            'alertes_actives' => $p['alertes_actives'] ?? true, 'alertes_email' => $p['alertes_email'] ?? false, 'visible_recruteurs' => $p['visible_recruteurs'] ?? true];
        foreach (['metiers', 'competences', 'villes', 'services', 'canaux'] as $axe) {
            $l = $p['poids'][$axe];
            uasort($l, fn ($a, $b) => $b['p'] <=> $a['p']);
            $out[$axe] = array_values(array_map(fn ($v) => ['libelle' => $v['l'], 'poids' => round($v['p'], 2)], $l));
        }

        // ce qui manque pour trouver les bonnes offres (fenêtre « Complétez vos réglages »)
        $out['manque'] = array_keys(array_filter(['metiers' => ! $out['metiers'], 'villes' => ! $out['villes'], 'competences' => count($out['competences']) < 3]));

        return $out;
    }
}
