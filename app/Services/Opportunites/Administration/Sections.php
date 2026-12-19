<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Administration;

use App\Services\ApiKeyStore;
use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Chercheurs\Registre as Chercheurs;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\SiteConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sous-onglets de l'onglet « Détecteur » de /admin/offres-emploi (spécification § 14.1, correction du 19/12/2026) :
 * Clés API, Réglages, Sources, Formules, Chercheurs, Chasses, Éclaireur, Catalogue.
 *
 * Chaque section renvoie un tableau neutre (colonnes, lignes, actions par ligne, formulaire d'ajout éventuel) que le navigateur
 * affiche en échappant tout. Aucune clé ni aucun secret n'en sort : les clés n'apparaissent que par leurs 4 derniers caractères.
 */
final class Sections
{
    public const NOMS = ['cles', 'reglages', 'sources', 'formules', 'chercheurs', 'chasses', 'eclaireur', 'catalogue'];

    /** Réglages modifiables ici : valeurs simples de config/opportunites.php (les listes et l'anti-arnaque restent dans le fichier). */
    public static function reglagesSimples(): array
    {
        return array_filter((array) config('opportunites', []), fn ($v) => is_int($v) || is_float($v) || is_string($v) || is_bool($v));
    }

    /** Chercheurs coupés : « cle » (partout) ou « cle:PAYS ». */
    public static function coupes(): array
    {
        $v = Reglages::get('chercheurs_coupes', []);

        return is_array($v) ? array_values(array_filter($v, 'is_string')) : [];
    }

    public static function coupe(string $chercheur, string $pays): bool
    {
        $c = self::coupes();

        return in_array($chercheur, $c, true) || in_array($chercheur . ':' . strtoupper($pays), $c, true);
    }

    /** @return array{titre:string, aide:string, colonnes:array, lignes:array, formulaire:?array, liens?:array} */
    public static function donnees(string $nom, array $f = []): array
    {
        return match ($nom) {
            'cles' => self::cles(),
            'reglages' => self::reglages(),
            'sources' => self::sources($f),
            'formules' => self::formules($f),
            'chercheurs' => self::chercheurs(),
            'chasses' => self::chasses(),
            'eclaireur' => self::eclaireur(),
            'catalogue' => self::catalogue(),
            default => ['titre' => '', 'aide' => '', 'colonnes' => [], 'lignes' => [], 'formulaire' => null],
        };
    }

    // ── Clés API : l'ajout et la modification restent sur la page « API » (saisie chiffrée), ici l'usage et l'activation ──
    private static function cles(): array
    {
        $lignes = [];
        if (Schema::hasTable('api_keys')) {
            $jour = Schema::hasTable('api_usage_cles_jour')
                ? DB::table('api_usage_cles_jour')->where('jour', date('Y-m-d'))->pluck('appels', 'api_key_id')->all() : [];
            foreach (DB::table('api_keys')->orderBy('provider')->orderBy('id')->get() as $k) {
                $mois = (($k->mois ?? null) === date('Y-m')) ? (int) ($k->mois_appels ?? 0) : 0;
                $lignes[] = ['provider' => (string) $k->provider, 'label' => (string) ($k->label ?? ''), 'fin' => '…' . mb_substr((string) ($k->key_hint ?? ''), -4),
                    'jour' => (int) ($jour[$k->id] ?? 0) . ($k->daily_cap !== null ? ' / ' . (int) $k->daily_cap : ''),
                    'mois' => $mois . ($k->monthly_quota !== null ? ' / ' . (int) $k->monthly_quota : ''),
                    'solde' => isset($k->solde_restant) && $k->solde_restant !== null ? (string) (int) $k->solde_restant : '—',
                    'etat' => (int) $k->is_active === 1 ? 'active' : 'désactivée',
                    '_actions' => [['action' => 'cleBasculer', 'libelle' => (int) $k->is_active === 1 ? 'Désactiver' : 'Activer', 'id' => (int) $k->id],
                        ['action' => 'cleTester', 'libelle' => 'Tester', 'id' => (int) $k->id]]];
            }
        }

        return ['titre' => 'Clés API', 'aide' => 'Appels du jour et du mois par clé. Les clés ne sont jamais réaffichées (4 derniers caractères seulement). « Tester » fait un appel, compté.',
            'colonnes' => [['provider', 'Service'], ['label', 'Libellé'], ['fin', 'Clé'], ['jour', 'Aujourd’hui'], ['mois', 'Ce mois'], ['solde', 'Solde lu'], ['etat', 'État']],
            'lignes' => $lignes, 'formulaire' => null, 'liens' => [['url' => '/admin/api', 'libelle' => 'Ajouter ou modifier une clé, choisir les modèles IA']]];
    }

    // ── Réglages : valeurs de config/opportunites.php remplacées dans site_config ──
    private static function reglages(): array
    {
        $lignes = [];
        foreach (self::reglagesSimples() as $cle => $defaut) {
            $val = Reglages::get($cle);
            $lignes[] = ['cle' => $cle, 'valeur' => is_bool($val) ? ($val ? 'oui' : 'non') : (string) $val,
                'defaut' => is_bool($defaut) ? ($defaut ? 'oui' : 'non') : (string) $defaut, '_modifiable' => true,
                '_actions' => $val !== $defaut ? [['action' => 'reglageDefaut', 'libelle' => 'Valeur par défaut', 'cle' => $cle]] : []];
        }

        return ['titre' => 'Réglages', 'aide' => 'Budgets, seuils et délais du détecteur. Une valeur modifiée ici remplace celle du fichier, sans redéploiement (prise en compte en moins d’une minute). Les secrets WhatsApp se règlent dans l’onglet WhatsApp, les clés dans « Clés API ».',
            'colonnes' => [['cle', 'Réglage'], ['valeur', 'Valeur'], ['defaut', 'Par défaut']], 'lignes' => $lignes, 'formulaire' => null];
    }

    // ── Sources du répertoire et sources découvertes automatiquement ──
    private static function sources(array $f): array
    {
        $lignes = [];
        if (Schema::hasTable('sources')) {
            $q = DB::table('sources')->orderByDesc('rendement')->orderByDesc('id')->limit(150);
            foreach (['canal', 'pays', 'service', 'statut'] as $c) {
                if (! empty($f[$c]) && is_string($f[$c])) {
                    $q->where($c, mb_substr($f[$c], 0, 16));
                }
            }
            foreach ($q->get() as $s) {
                $act = [];
                foreach (['actif' => 'Activer', 'pause' => 'Pause', 'rejete' => 'Rejeter'] as $st => $lib) {
                    if ($s->statut !== $st) {
                        $act[] = ['action' => 'sourceStatut', 'libelle' => $lib, 'id' => (int) $s->id, 'statut' => $st];
                    }
                }
                $lignes[] = ['canal' => $s->canal, 'identifiant' => mb_substr((string) $s->identifiant, 0, 80), 'pays' => $s->pays, 'service' => $s->service,
                    'origine' => $s->origine, 'statut' => $s->statut, 'rendement' => round((float) $s->rendement, 2), 'fiabilite' => round((float) $s->fiabilite),
                    'offres' => (int) $s->offres_valides, 'derniere' => $s->derniere_offre_le ? substr((string) $s->derniere_offre_le, 0, 10) : '—', '_actions' => $act];
            }
        }
        if (Schema::hasTable('sources_observees')) {
            foreach (DB::table('sources_observees')->where('statut', 'observee')->orderByDesc('score_candidat')->limit(40)->get() as $o) {
                $lignes[] = ['canal' => $o->canal, 'identifiant' => mb_substr((string) $o->identifiant, 0, 80), 'pays' => $o->pays, 'service' => $o->service,
                    'origine' => 'découverte (' . $o->vue_par . ')', 'statut' => 'observée', 'rendement' => round((float) $o->score_candidat, 2), 'fiabilite' => '—',
                    'offres' => (int) $o->offres_valides, 'derniere' => $o->derniere_vue_le ? substr((string) $o->derniere_vue_le, 0, 10) : '—',
                    '_actions' => [['action' => 'observeePromouvoir', 'libelle' => 'Promouvoir', 'id' => (int) $o->id], ['action' => 'observeeRejeter', 'libelle' => 'Rejeter', 'id' => (int) $o->id]]];
            }
        }

        return ['titre' => 'Sources du détecteur', 'aide' => 'Sources apprises (rendement, fiabilité, dernière offre) puis sources découvertes automatiquement en attente. Le choix de l’administrateur est gardé.',
            'colonnes' => [['canal', 'Canal'], ['identifiant', 'Source'], ['pays', 'Pays'], ['service', 'Service'], ['origine', 'Origine'], ['statut', 'Statut'],
                ['rendement', 'Rendement'], ['fiabilite', 'Fiabilité'], ['offres', 'Offres'], ['derniere', 'Dernière offre']],
            'lignes' => $lignes, 'filtres' => ['canal', 'pays', 'service', 'statut'],
            'formulaire' => ['action' => 'sourceAjouter', 'bouton' => 'Ajouter la source', 'champs' => [['url', 'Adresse (site, page de liste, chaîne t.me…)'], ['pays', 'Pays (code, ex. BJ)'], ['service', 'Service (emploi, stage, bourse)'], ['liste', 'Adresse de la page de liste (lecture directe, facultatif)']]]];
    }

    // ── Formules de recherche par chercheur et pays ──
    private static function formules(array $f): array
    {
        $lignes = [];
        if (Schema::hasTable('formules')) {
            $q = DB::table('formules')->orderBy('chercheur')->orderByDesc('rendement')->limit(200);
            foreach (['chercheur', 'pays', 'service'] as $c) {
                if (! empty($f[$c]) && is_string($f[$c])) {
                    $q->where($c, mb_substr($f[$c], 0, 20));
                }
            }
            foreach ($q->get() as $x) {
                $lignes[] = ['chercheur' => Chercheurs::libelle((string) $x->chercheur), 'service' => $x->service, 'pays' => $x->pays, 'modele' => mb_substr((string) $x->modele, 0, 140),
                    'origine' => $x->origine, 'utilisations' => (int) $x->utilisations, 'offres' => (int) $x->offres_valides, 'rendement' => round((float) $x->rendement, 2),
                    'etat' => $x->actif ? 'active' : 'désactivée',
                    '_actions' => [['action' => 'formuleBasculer', 'libelle' => $x->actif ? 'Désactiver' : 'Activer', 'id' => (int) $x->id]]];
            }
        }

        return ['titre' => 'Formules', 'aide' => 'Modèles de requête de chaque chercheur, jugés sur leur rendement. Variables : {metier}, {synonymes_or}, {pays_nom}, {ville}, {sites_or}, {groupes_or}.',
            'colonnes' => [['chercheur', 'Chercheur'], ['service', 'Service'], ['pays', 'Pays'], ['modele', 'Modèle'], ['origine', 'Origine'], ['utilisations', 'Utilisations'], ['offres', 'Offres'], ['rendement', 'Rendement'], ['etat', 'État']],
            'lignes' => $lignes, 'filtres' => ['chercheur', 'pays', 'service'],
            'formulaire' => ['action' => 'formuleAjouter', 'bouton' => 'Ajouter la formule', 'champs' => [['chercheur', 'Chercheur (' . implode(', ', array_keys(Chercheurs::tous())) . ')'], ['service', 'Service (emploi, stage, bourse)'], ['pays', 'Pays (code, ou * pour tous)'], ['modele', 'Modèle, ex. {metier} recrutement {pays_nom}']]]];
    }

    // ── Chercheurs × pays × service, avec interrupteur ──
    private static function chercheurs(): array
    {
        $lignes = [];
        $stats = Schema::hasTable('stats_chercheurs') ? DB::table('stats_chercheurs')->where('famille', '')->orderBy('chercheur')->orderBy('pays')->get()->groupBy('chercheur') : collect();
        foreach (Chercheurs::tous() as $cle => $ch) {
            $global = in_array($cle, self::coupes(), true);
            $lignes[] = ['chercheur' => $ch->libelle(), 'pays' => 'tous', 'service' => '', 'appels' => '', 'offres' => '', 'rendement' => '', 'etat' => $global ? 'coupé partout' : 'actif',
                '_actions' => [['action' => 'chercheurCouper', 'libelle' => $global ? 'Rétablir partout' : 'Couper partout', 'cle' => $cle, 'pays' => '']]];
            foreach ($stats[$cle] ?? [] as $s) {
                $local = in_array($cle . ':' . $s->pays, self::coupes(), true);
                $lignes[] = ['chercheur' => '↳ ' . $ch->libelle(), 'pays' => $s->pays, 'service' => $s->service, 'appels' => (int) $s->appels, 'offres' => (int) $s->offres_valides,
                    'rendement' => round((float) $s->rendement, 2), 'etat' => $global || $local ? 'coupé' : 'actif',
                    '_actions' => $global ? [] : [['action' => 'chercheurCouper', 'libelle' => $local ? 'Rétablir ce pays' : 'Couper ce pays', 'cle' => $cle, 'pays' => (string) $s->pays]]];
            }
        }

        return ['titre' => 'Chercheurs', 'aide' => 'Rendement de chaque chercheur par pays et service. Un chercheur coupé n’est plus utilisé par les chasses (partout ou pour un pays).',
            'colonnes' => [['chercheur', 'Chercheur'], ['pays', 'Pays'], ['service', 'Service'], ['appels', 'Appels'], ['offres', 'Offres valides'], ['rendement', 'Rendement'], ['etat', 'État']],
            'lignes' => $lignes, 'formulaire' => null];
    }

    // ── Journal des chasses, avec le détail par chercheur ──
    private static function chasses(): array
    {
        $lignes = [];
        if (Schema::hasTable('chasses')) {
            $liste = DB::table('chasses')->orderByDesc('id')->limit(60)->get();
            $detail = Schema::hasTable('chasse_offres') && $liste->count()
                ? DB::table('chasse_offres')->whereIn('chasse_id', $liste->pluck('id'))->selectRaw('chasse_id, chercheur, COUNT(*) as n, SUM(CASE WHEN nouvelle THEN 1 ELSE 0 END) as nv')
                    ->groupBy('chasse_id', 'chercheur')->get()->groupBy('chasse_id') : collect();
            foreach ($liste as $c) {
                $duree = $c->debut_le && $c->fin_le ? max(0, strtotime((string) $c->fin_le) - strtotime((string) $c->debut_le)) . ' s' : '—';
                $lignes[] = ['date' => substr((string) ($c->debut_le ?? ''), 0, 16), 'requete' => mb_substr((string) $c->requete, 0, 60) . ($c->ville ? ' · ' . $c->ville : ''),
                    'pays' => $c->pays, 'service' => $c->service, 'palier' => (int) $c->palier, 'statut' => $c->statut . ($c->motif_fin ? ' (' . $c->motif_fin . ')' : ''),
                    'appels' => (int) $c->appels_serp . ' Google · ' . (int) $c->appels_ia . ' IA', 'offres' => (int) $c->offres_trouvees . ' (' . (int) $c->offres_nouvelles . ' nouvelles)',
                    'duree' => $duree, 'detail' => collect($detail[$c->id] ?? [])->map(fn ($d) => Chercheurs::libelle((string) $d->chercheur) . ' ' . (int) $d->n . ' (' . (int) $d->nv . ' nv.)')->implode(' · '),
                    '_actions' => []];
            }
        }

        return ['titre' => 'Chasses', 'aide' => 'Les 60 dernières chasses : contexte, appels, offres trouvées et détail par chercheur.',
            'colonnes' => [['date', 'Début'], ['requete', 'Recherche'], ['pays', 'Pays'], ['service', 'Service'], ['palier', 'Palier'], ['statut', 'Statut'], ['appels', 'Appels'], ['offres', 'Offres'], ['duree', 'Durée'], ['detail', 'Par chercheur']],
            'lignes' => $lignes, 'formulaire' => null];
    }

    // ── Éclaireur IA : propositions et leur validation ──
    private static function eclaireur(): array
    {
        $lignes = [];
        if (Schema::hasTable('sources_observees')) {
            foreach (DB::table('sources_observees')->where('vue_par', 'eclaireur')->orderByDesc('premiere_vue_le')->limit(80)->get() as $o) {
                $lignes[] = ['date' => substr((string) ($o->premiere_vue_le ?? ''), 0, 10), 'pays' => $o->pays, 'service' => $o->service, 'proposition' => mb_substr((string) $o->identifiant, 0, 80),
                    'type' => 'source ' . $o->canal, 'resultat' => match ((string) $o->statut) { 'promue' => 'validée (promue)', 'rejetee' => 'rejetée' . ($o->motif_rejet ? ' : ' . $o->motif_rejet : ''), default => 'à vérifier' },
                    'offres' => (int) $o->offres_valides, '_actions' => []];
            }
        }
        if (Schema::hasTable('formules')) {
            foreach (DB::table('formules')->where('origine', 'ia')->orderByDesc('id')->limit(40)->get() as $x) {
                $lignes[] = ['date' => substr((string) ($x->created_at ?? ''), 0, 10), 'pays' => $x->pays, 'service' => $x->service, 'proposition' => mb_substr((string) $x->modele, 0, 80),
                    'type' => 'formule ' . Chercheurs::libelle((string) $x->chercheur), 'resultat' => $x->actif ? 'en service (rendement ' . round((float) $x->rendement, 2) . ')' : 'désactivée',
                    'offres' => (int) $x->offres_valides, '_actions' => []];
            }
        }
        usort($lignes, fn ($a, $b) => strcmp($b['date'], $a['date']));

        return ['titre' => 'Éclaireur IA', 'aide' => 'Sources et mots déclencheurs proposés par l’IA (au plus une fois par semaine et par pays × service), et le résultat de leur vérification gratuite.',
            'colonnes' => [['date', 'Date'], ['pays', 'Pays'], ['service', 'Service'], ['type', 'Proposition'], ['proposition', 'Contenu'], ['resultat', 'Résultat'], ['offres', 'Offres']],
            'lignes' => $lignes, 'formulaire' => null];
    }

    // ── Catalogue : répartition des offres actives et correction des offres mal classées ──
    private static function catalogue(): array
    {
        $lignes = [];
        $offres = DB::table('job_offers')->where('statut', 'actif')->orderByDesc('id')->limit(3000)
            ->get(['id', 'titre', 'employeur', 'description', 'pays', 'service', 'domaine', 'note']);
        $repart = [];
        $aClasser = [];
        foreach ($offres as $o) {
            $dom = self::domaineDe($o);
            $k = ($o->pays ?? '—') . '|' . ($o->service ?? 'emploi') . '|' . $dom;
            $repart[$k] = ($repart[$k] ?? 0) + 1;
            if (($dom === 'Autres' || ($o->note !== null && (int) $o->note < 45)) && count($aClasser) < 40) {
                $aClasser[] = [$o, $dom];
            }
        }
        arsort($repart);
        foreach (array_slice($repart, 0, 60, true) as $k => $n) {
            [$p, $s, $d] = explode('|', $k);
            $lignes[] = ['type' => 'répartition', 'pays' => $p, 'service' => $s, 'domaine' => $d, 'offre' => $n . ' offre(s)', 'employeur' => '', 'note' => '', '_actions' => []];
        }
        // nouveaux métiers détectés (§ 10 ter) : candidats appris, à valider, fusionner ou rejeter
        if (\App\Services\Opportunites\Classement\Intitules::pret()) {
            foreach (DB::table('intitules')->where('statut', 'candidat')->orderByDesc('offres_total')->limit(30)->get() as $i) {
                $lignes[] = ['type' => 'nouveau métier', 'pays' => '', 'service' => '', 'domaine' => '', 'offre' => (string) $i->libelle, 'employeur' => '', 'note' => (int) $i->offres_total . ' offre(s)',
                    '_actions' => [['action' => 'intituleDecider', 'libelle' => 'Valider', 'id' => (int) $i->id, 'decision' => 'valider'],
                        ['action' => 'intituleDecider', 'libelle' => 'Rejeter', 'id' => (int) $i->id, 'decision' => 'rejeter'],
                        ['action' => 'intituleDecider', 'libelle' => 'Fusionner', 'id' => (int) $i->id, 'decision' => 'fusionner', 'demande' => ['cible' => 'Code de l’intitulé existant (ex. comptable)']]]];
            }
            $t = \App\Services\Opportunites\Classement\Tendances::pourAdministration();
            foreach ($t['hausse'] as $h) {
                $lignes[] = ['type' => 'en hausse', 'pays' => $h->pays, 'service' => '', 'domaine' => '', 'offre' => $h->libelle, 'employeur' => '',
                    'note' => (int) $h->offres . ' cette semaine (score ' . round((float) $h->score, 2) . ')', '_actions' => []];
            }
            foreach ($t['non_servies'] as $h) {
                $lignes[] = ['type' => 'demande non servie', 'pays' => $h->pays, 'service' => '', 'domaine' => '', 'offre' => $h->libelle, 'employeur' => '',
                    'note' => (int) $h->recherches . ' recherches / ' . (int) $h->actives . ' offres', '_actions' => []];
            }
        }
        foreach ($aClasser as [$o, $dom]) {
            $lignes[] = ['type' => $dom === 'Autres' ? 'non classée' : 'faible confiance', 'pays' => (string) $o->pays, 'service' => (string) ($o->service ?? ''), 'domaine' => $dom,
                'offre' => mb_substr((string) $o->titre, 0, 90), 'employeur' => (string) ($o->employeur ?? ''), 'note' => $o->note === null ? '—' : (int) $o->note,
                '_actions' => [['action' => 'offreClasser', 'libelle' => 'Corriger', 'id' => (int) $o->id, 'demande' => ['domaine' => 'Domaine (' . implode(', ', array_keys(JobSearchEngine::DOMAINS)) . ')', 'employeur' => 'Entreprise']]]];
        }

        return ['titre' => 'Catalogue', 'aide' => 'Répartition des offres actives par pays, service et domaine, puis les offres non classées ou à faible confiance. Une correction est gardée sur l’offre et passe avant le calcul automatique ; « Reclasser » recalcule les autres avec les règles actuelles.',
            'colonnes' => [['type', 'Ligne'], ['pays', 'Pays'], ['service', 'Service'], ['domaine', 'Domaine'], ['offre', 'Offre'], ['employeur', 'Entreprise'], ['note', 'Note']],
            'lignes' => $lignes, 'formulaire' => ['action' => 'catalogueReclasser', 'bouton' => 'Reclasser', 'champs' => []]];
    }

    /** Domaine retenu : correction de l'administrateur (colonne domaine) sinon calcul sur l'intitulé. */
    public static function domaineDe(object $o): string
    {
        $d = trim((string) ($o->domaine ?? ''));

        return isset(JobSearchEngine::DOMAINS[$d]) || $d === 'Autres' ? $d : JobSearchEngine::domainOf((string) $o->titre, (string) ($o->description ?? ''));
    }

    // ── Actions ──

    /** @return array{ok:bool, message:string} */
    public static function agir(string $action, array $p): array
    {
        $id = (int) ($p['id'] ?? 0);
        $ok = fn (string $m) => ['ok' => true, 'message' => $m];
        $non = fn (string $m) => ['ok' => false, 'message' => $m];
        switch ($action) {
            case 'cleBasculer':
                return ApiKeyStore::toggle($id) ? $ok('Statut de la clé modifié.') : $non('Clé introuvable.');
            case 'cleTester':
                $r = ApiKeyStore::test($id);

                return ! empty($r['success']) ? $ok((string) ($r['message'] ?? 'Clé valide.')) : $non((string) ($r['message'] ?? 'La clé ne répond pas.'));
            case 'reglage':
                $cle = (string) ($p['cle'] ?? '');
                $base = self::reglagesSimples()[$cle] ?? null;
                if ($base === null) {
                    return $non('Réglage inconnu.');
                }
                $v = trim((string) ($p['valeur'] ?? ''));
                if (is_int($base) || is_float($base)) {
                    if (! is_numeric($v) || (float) $v < 0 || (float) $v > 100000000) {
                        return $non('Valeur numérique positive attendue.');
                    }
                    $v = is_int($base) ? (string) (int) $v : (string) (float) $v;
                } elseif (is_bool($base)) {
                    $v = in_array(mb_strtolower($v), ['1', 'oui', 'true', 'vrai'], true) ? 'true' : 'false';
                } elseif (mb_strlen($v) > 300 || preg_match('/[<>]/', $v)) {
                    return $non('Texte trop long ou caractères interdits.');
                }
                SiteConfig::set('opportunites.' . $cle, $v);
                Cache::forget('opp:reglage:' . $cle);

                return $ok('Réglage enregistré.');
            case 'reglageDefaut':
                $cle = (string) ($p['cle'] ?? '');
                if (! array_key_exists($cle, self::reglagesSimples())) {
                    return $non('Réglage inconnu.');
                }
                SiteConfig::set('opportunites.' . $cle, '');
                Cache::forget('opp:reglage:' . $cle);

                return $ok('Valeur par défaut rétablie.');
            case 'sourceStatut':
                $st = (string) ($p['statut'] ?? '');
                if (! in_array($st, ['actif', 'pause', 'rejete'], true)) {
                    return $non('Statut inconnu.');
                }

                return DB::table('sources')->where('id', $id)->update(['statut' => $st, 'origine' => DB::raw("CASE WHEN origine = 'decouverte' THEN 'admin_valide' ELSE origine END")]) ? $ok('Source mise à jour.') : $non('Source introuvable.');
            case 'sourceAjouter':
                return self::ajouterSource($p);
            case 'observeePromouvoir':
            case 'observeeRejeter':
                $o = DB::table('sources_observees')->where('id', $id)->first();
                if (! $o) {
                    return $non('Source introuvable.');
                }
                if ($action === 'observeeRejeter') {
                    DB::table('sources_observees')->where('id', $id)->update(['statut' => 'rejetee', 'motif_rejet' => 'administrateur', 'rejetee_le' => now()]);

                    return $ok('Source rejetée : elle ne sera plus proposée.');
                }

                return self::ajouterSource(['url' => (string) ($o->url_exemple ?: $o->identifiant), 'pays' => $o->pays, 'service' => $o->service, 'canal' => $o->canal, 'identifiant' => $o->identifiant], (int) $o->id);
            case 'formuleBasculer':
                $f = DB::table('formules')->where('id', $id)->first(['actif']);

                return $f && DB::table('formules')->where('id', $id)->update(['actif' => ! $f->actif]) ? $ok('Formule mise à jour.') : $non('Formule introuvable.');
            case 'formuleAjouter':
                $ch = (string) ($p['chercheur'] ?? '');
                $sv = (string) ($p['service'] ?? '');
                $pays = strtoupper(trim((string) ($p['pays'] ?? '*')));
                $modele = trim((string) ($p['modele'] ?? ''));
                if (Chercheurs::get($ch) === null || ! in_array($sv, ['emploi', 'stage', 'bourse'], true) || ! preg_match('/^(\*|[A-Z]{2})$/', $pays)
                    || mb_strlen($modele) < 5 || mb_strlen($modele) > 500 || preg_match('/[<>]/', $modele)) {
                    return $non('Chercheur, service, pays (code ou *) et modèle (5 à 500 caractères) sont requis.');
                }
                DB::table('formules')->insert(['code' => 'admin_' . substr(sha1($ch . $sv . $pays . $modele), 0, 12), 'chercheur' => $ch, 'service' => $sv, 'pays' => $pays,
                    'modele' => $modele, 'origine' => 'admin', 'actif' => true, 'created_at' => now()]);

                return $ok('Formule ajoutée : elle sera essayée par les prochaines chasses.');
            case 'chercheurCouper':
                $cle = (string) ($p['cle'] ?? '');
                $pays = strtoupper((string) ($p['pays'] ?? ''));
                if (Chercheurs::get($cle) === null || ($pays !== '' && ! preg_match('/^[A-Z]{2}$/', $pays))) {
                    return $non('Chercheur inconnu.');
                }
                $item = $pays === '' ? $cle : $cle . ':' . $pays;
                $liste = self::coupes();
                $liste = in_array($item, $liste, true) ? array_values(array_diff($liste, [$item])) : [...$liste, $item];
                SiteConfig::set('opportunites.chercheurs_coupes', json_encode($liste));
                Cache::forget('opp:reglage:chercheurs_coupes');

                return $ok(in_array($item, $liste, true) ? 'Chercheur coupé.' : 'Chercheur rétabli.');
            case 'offreClasser':
                $dom = trim((string) ($p['domaine'] ?? ''));
                $emp = trim((string) ($p['employeur'] ?? ''));
                $maj = ['updated_at' => now()];
                if ($dom !== '') {
                    $trouve = null;
                    foreach ([...array_keys(JobSearchEngine::DOMAINS), 'Autres'] as $d) {
                        if (mb_strtolower($d) === mb_strtolower($dom)) {
                            $trouve = $d;
                        }
                    }
                    if ($trouve === null) {
                        return $non('Domaine inconnu.');
                    }
                    $maj['domaine'] = $trouve;
                }
                if ($emp !== '') {
                    if (mb_strlen($emp) > 255 || preg_match('/[<>]/', $emp)) {
                        return $non('Nom d’entreprise invalide.');
                    }
                    $maj['employeur'] = $emp;
                }

                return count($maj) > 1 && DB::table('job_offers')->where('id', $id)->update($maj) ? $ok('Offre corrigée.') : $non('Rien à corriger.');
            case 'intituleDecider':
                $d = (string) ($p['decision'] ?? '');

                return in_array($d, ['valider', 'rejeter', 'fusionner'], true) && \App\Services\Opportunites\Classement\Intitules::decider($id, $d, trim((string) ($p['cible'] ?? '')))
                    ? $ok($d === 'valider' ? 'Métier validé.' : ($d === 'rejeter' ? 'Métier rejeté.' : 'Métier fusionné : il devient une variante.')) : $non('Décision impossible (intitulé ou code cible introuvable).');
            case 'catalogueReclasser':
                // aucune donnée effacée : les domaines non corrigés sont recalculés à l'affichage avec les règles du moment ; on compte les offres restant à classer
                $reste = 0;
                foreach (DB::table('job_offers')->where('statut', 'actif')->orderByDesc('id')->limit(3000)->get(['titre', 'description', 'domaine']) as $o) {
                    $reste += self::domaineDe($o) === 'Autres' ? 1 : 0;
                }

                return $ok('Catalogue reclassé avec les règles actuelles : ' . $reste . ' offre(s) encore non classée(s).');
        }

        return $non('Action inconnue.');
    }

    private static function ajouterSource(array $p, ?int $observeeId = null): array
    {
        $url = trim((string) ($p['url'] ?? ''));
        $pays = strtoupper(trim((string) ($p['pays'] ?? '')));
        $service = (string) ($p['service'] ?? 'emploi');
        if (! preg_match('/^[A-Z]{2}$/', $pays) || ! in_array($service, ['emploi', 'stage', 'bourse'], true)) {
            return ['ok' => false, 'message' => 'Pays (code à 2 lettres) et service (emploi, stage, bourse) requis.'];
        }
        $src = ! empty($p['canal']) ? ['canal' => (string) $p['canal'], 'identifiant' => (string) $p['identifiant']] : \App\Services\Opportunites\Sources\Normaliseur::source($url);
        if (! $src) {
            return ['ok' => false, 'message' => 'Adresse non reconnue (site web, page Facebook, chaîne t.me…).'];
        }
        $liste = trim((string) ($p['liste'] ?? ''));
        if ($liste !== '' && ! preg_match('#^https://[^\s<>"]{4,580}$#', $liste)) {
            return ['ok' => false, 'message' => 'La page de liste doit être une adresse https.'];
        }
        $existe = DB::table('sources')->where(['canal' => $src['canal'], 'identifiant' => $src['identifiant'], 'pays' => $pays, 'service' => $service])->value('id');
        $val = ['statut' => 'actif', 'origine' => 'admin', 'url' => mb_substr($url, 0, 600) ?: null];
        if ($liste !== '') {
            $val += ['lecture_directe' => true, 'config_lecture' => json_encode(['url_liste' => $liste])];
        }
        if ($existe) {
            DB::table('sources')->where('id', $existe)->update($val);
        } else {
            DB::table('sources')->insert($val + ['canal' => $src['canal'], 'identifiant' => mb_substr($src['identifiant'], 0, 255), 'pays' => $pays, 'service' => $service]);
        }
        if ($observeeId) {
            DB::table('sources_observees')->where('id', $observeeId)->update(['statut' => 'promue']);
        }

        return ['ok' => true, 'message' => $existe ? 'Source réactivée.' : 'Source ajoutée au répertoire.'];
    }
}
