<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Support\Paiement\Devises;
use App\Support\Paiement\ErreursPasserelle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ce que deviennent les inscrits : étapes atteintes, paiements commencés puis abandonnés, documents laissés en chemin (D-159). Lecture seule. */
final class Parcours
{
    private const PAIEMENTS = ['paiements' => 'Abonnement', 'paiement_cv' => 'CV', 'paiement' => 'Portfolio'];

    private const ATTENTE = 1800;   // un paiement ouvert depuis moins de 30 minutes est peut-être encore en cours

    private const PAGES = ['/utilisateur/dashboard' => 'Tableau de bord', '/utilisateur/cv' => 'Ses CV', '/utilisateur/portfolios' => 'Ses portfolios', '/utilisateur/lettres' => 'Ses lettres', '/utilisateur/offres-emploi' => 'Offres d’emploi',
        '/utilisateur/abonnement' => 'Abonnement', '/utilisateur/paiement' => 'Paiement', '/utilisateur/parametres' => 'Paramètres', '/utilisateur/support' => 'Support', '/utilisateur/stats' => 'Statistiques', '/utilisateur/transactions' => 'Transactions',
        '/utilisateur/notifications' => 'Notifications', '/utilisateur/social' => 'Communauté', '/modeles' => 'Modèles', '/login' => 'Connexion', '/register' => 'Inscription', '/' => 'Accueil'];

    /** @param array{du:int,au:int,nom:string} $per @return array<string,mixed> */
    public static function lire(array $per, string $mode): array
    {
        $a = date('Y-m-d H:i:s', $per['du']);
        $b = date('Y-m-d H:i:s', $per['au']);
        $inscrits = DB::table('users')->where('role', 1)->whereRaw('COALESCE(is_guest, 0) = 0')->where('created_at', '>=', $a)->where('created_at', '<', $b)
            ->orderByDesc('created_at')->limit(20000)->get(['id', 'fullname', 'email', 'created_at'])->keyBy('id');
        $ids = $inscrits->keys()->all();
        $docs = $finis = [];
        foreach (['cv' => '(est_publie = 1 OR telecharge_le IS NOT NULL)', 'portfolios' => 'est_publie = 1', 'lettres' => '1 = 1'] as $t => $fini) {
            if (! Schema::hasTable($t)) {
                continue;
            }
            foreach (self::parLots($ids, fn ($l) => DB::table($t)->whereIn('user_id', $l)->groupBy('user_id')->selectRaw("user_id, MAX(CASE WHEN $fini THEN 1 ELSE 0 END) AS fini")->get()) as $x) {
                $docs[(int) $x->user_id] = 1;
                if ((int) $x->fini === 1) {
                    $finis[(int) $x->user_id] = 1;
                }
            }
        }
        $essais = $payeurs = [];
        foreach (self::tentatives($mode, fn ($q) => $q, $ids) as $p) {
            $essais[$p['user_id']] = 1;
            if ($p['ok']) {
                $payeurs[$p['user_id']] = 1;
            }
        }
        $pages = [];
        foreach (self::parLots($ids, fn ($l) => DB::table('visites_site')->whereIn('user_id', $l)->orderBy('vu_le')->get(['user_id', 'pages', 'page'])) as $v) {
            $u = (int) $v->user_id;
            $pages[$u] = ['nb' => ($pages[$u]['nb'] ?? 0) + (int) $v->pages, 'derniere' => (string) $v->page];
        }
        $n = count($ids);
        $etape = static fn (int $u) => match (true) {
            isset($payeurs[$u]) => 'A payé', isset($essais[$u]) => 'A commencé un paiement', isset($finis[$u]) => 'A terminé un document', isset($docs[$u]) => 'A commencé un document', default => 'Inscrit, rien commencé',
        };
        $abandons = self::abandons($mode, $a, $b);
        $laisses = self::laisses($a, $b);

        return ['inscrits' => $n, 'pages' => $pages ? round(array_sum(array_column($pages, 'nb')) / count($pages), 1) : null,
            'etapes' => [['nom' => 'Se sont inscrits', 'nb' => $n], ['nom' => 'Ont commencé un document', 'nb' => count($docs)], ['nom' => 'Ont terminé un document', 'nb' => count($finis)], ['nom' => 'Ont commencé un paiement', 'nb' => count($essais)], ['nom' => 'Ont payé', 'nb' => count($payeurs)]],
            'abandons' => $abandons, 'laisses' => $laisses,
            'derniers' => $inscrits->take(40)->map(fn ($x) => ['id' => (int) $x->id, 'nom' => (string) ($x->fullname ?: $x->email), 'quand' => Outils::ilya((string) $x->created_at), 'etape' => $etape((int) $x->id),
                'pages' => $pages[(int) $x->id]['nb'] ?? 0, 'derniere' => self::page($pages[(int) $x->id]['derniere'] ?? '')])->values()->all()];
    }

    /** Une ligne par personne et par achat jamais abouti : essayer trois fois puis payer n'est pas un abandon. @return array{nb:int,personnes:int,total:string,liste:list<array<string,mixed>>} */
    private static function abandons(string $mode, string $a, string $b): array
    {
        $groupes = $payes = [];
        foreach (self::tentatives($mode, fn ($q) => $q->where('created_at', '>=', $a)) as $p) {
            $k = $p['user_id'] . '|' . $p['quoi'];
            if ($p['ok']) {
                $payes[$k] = max($payes[$k] ?? 0, $p['t']);
            } elseif ($p['t'] < strtotime($b) && ($p['refuse'] || $p['t'] < time() - self::ATTENTE)) {
                $groupes[$k][] = $p;
            }
        }
        $liste = [];
        $total = 0.0;
        foreach ($groupes as $k => $l) {
            usort($l, fn ($x, $y) => $y['t'] <=> $x['t']);
            $p = $l[0];
            if (($payes[$k] ?? 0) >= $p['t']) {
                continue;
            }
            $total += (float) $p['fcfa'];
            $liste[] = $p + ['essais' => count($l)];
        }
        usort($liste, fn ($x, $y) => $y['t'] <=> $x['t']);
        $plans = DB::table('abonnements')->pluck('nom', 'id')->all();
        $noms = self::noms(array_column(array_slice($liste, 0, 60), 'user_id'));

        return ['nb' => count($liste), 'personnes' => count(array_unique(array_column($liste, 'user_id'))), 'total' => Devises::total($total),
            'liste' => array_map(fn ($p) => ['id' => $p['user_id'], 'nom' => $noms[$p['user_id']] ?? 'Compte supprimé', 'quoi' => $p['type'] === 'Abonnement' ? 'Plan ' . ($plans[$p['plan']] ?? 'supprimé') : $p['type'],
                'montant' => Devises::total((float) $p['fcfa']), 'quand' => Outils::ilya(date('Y-m-d H:i:s', $p['t'])), 'essais' => $p['essais'], 'refuse' => $p['refuse'],
                'raison' => $p['refuse'] ? ($p['motif'] !== '' ? $p['motif'] : 'La passerelle n’a pas donné de raison.') : 'Page de paiement ouverte, puis laissée sans payer.',
                'explication' => $p['motif'] !== '' ? (ErreursPasserelle::expliquer($p['motif'], 'paiement')['cause'] ?? '') : ''], array_slice($liste, 0, 60))];
    }

    /** Paiements d'une seule personne (D-163). @return list<array<string,mixed>> */
    public static function paiementsDe(int $id, string $mode): array
    {
        return self::tentatives($mode, fn ($q) => $q, [$id]);
    }

    /** @return list<array<string,mixed>> */
    private static function tentatives(string $mode, callable $filtre, ?array $ids = null): array
    {
        $out = [];
        foreach (self::PAIEMENTS as $table => $type) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $c = array_flip(Schema::getColumnListing($table));
            $env = isset($c['moneroo_env']) ? "COALESCE(NULLIF(moneroo_env,''), LOWER(COALESCE(mode,'')))" : "LOWER(COALESCE(mode,''))";
            $base = fn () => $filtre(DB::table($table)->whereRaw("$env = ?", [$mode]))->orderByDesc('id')->limit(20000);
            foreach ($ids === null ? $base()->get() : self::parLots($ids, fn ($l) => $base()->whereIn('user_id', $l)->get()) as $l) {
                $st = strtolower((string) $l->statut);
                $service = (string) ($l->service ?? '');
                $out[] = ['user_id' => (int) $l->user_id, 'type' => $service !== '' ? 'Service : ' . $service : $type, 'quoi' => $table . '|' . ($l->portfolio_id ?? $l->cv_id ?? '') . '|' . $service, 'plan' => $l->abonnement_id ?? null,
                    'ok' => in_array($st, ['succes', 'success'], true), 'refuse' => in_array($st, ['echec', 'failed', 'cancelled', 'annule', 'invalidated'], true), 'motif' => trim((string) ($l->motif_echec ?? '')),
                    'fcfa' => Devises::versFcfa((float) $l->montant, $l->devise ?? 'XOF') ?? 0.0, 't' => (int) strtotime((string) $l->created_at)];
            }
        }

        return $out;
    }

    /** Documents commencés sur la période, jamais téléchargés ni publiés, et plus touchés depuis un jour. */
    private static function laisses(string $a, string $b): array
    {
        $nb = [];
        $lignes = [];
        foreach (['cv' => ['CV', ['prenom', 'titre_poste', 'email', 'profil_resume', 'experiences', 'formations', 'competences', 'langues']], 'portfolios' => ['Portfolio', ['prenom', 'titre', 'email', 'bio', 'photo_path', 'projets', 'competences', 'services']]] as $t => [$nom, $champs]) {
            $q = fn () => DB::table($t . ' as d')->join('users as u', 'u.id', '=', 'd.user_id')->where('u.role', 1)->whereRaw('COALESCE(u.is_guest, 0) = 0')
                ->where('d.created_at', '>=', $a)->where('d.created_at', '<', $b)->where('d.est_publie', 0)->where('d.updated_at', '<', date('Y-m-d H:i:s', time() - 86400))
                ->when($t === 'cv', fn ($x) => $x->whereNull('d.telecharge_le'));
            $nb[$t] = $q()->count();
            $plein = implode(' + ', array_map(fn ($c) => "CASE WHEN d.$c IS NULL OR d.$c IN ('', '[]', '{}', 'null') THEN 0 ELSE 1 END", $champs));
            foreach ($q()->orderByDesc('d.updated_at')->limit(30)->selectRaw("d.id, d.doc_name, d.updated_at, d.user_id, u.fullname, u.email AS courriel, ($plein) AS plein")->get() as $x) {
                $lignes[] = ['t' => (string) $x->updated_at, 'id' => (int) $x->user_id, 'nom' => (string) ($x->fullname ?: $x->courriel), 'quoi' => $nom . (trim((string) $x->doc_name) !== '' ? ' « ' . $x->doc_name . ' »' : ''),
                    'rempli' => (int) round((int) $x->plein * 100 / count($champs)), 'quand' => Outils::ilya((string) $x->updated_at)];
            }
        }
        usort($lignes, fn ($x, $y) => $y['t'] <=> $x['t']);

        return ['cv' => $nb['cv'] ?? 0, 'portfolios' => $nb['portfolios'] ?? 0, 'liste' => array_map(fn ($x) => array_diff_key($x, ['t' => 1]), array_slice($lignes, 0, 40))];
    }

    /** Nom lisible d'une page visitée. */
    public static function page(string $p): string
    {
        if ($p === '') {
            return '';
        }
        $p = '/' . trim($p, '/');

        return self::PAGES[$p] ?? match (true) {
            (bool) preg_match('#^/utilisateur/cv/\d+#', $p) => 'Éditeur de CV', (bool) preg_match('#^/utilisateur/portfolios/\d+#', $p) => 'Éditeur de portfolio', (bool) preg_match('#^/utilisateur/lettres/\d+#', $p) => 'Éditeur de lettre',
            str_starts_with($p, '/accueil/demo') => 'Essai sans compte', str_starts_with($p, '/guide') => 'Guide', str_starts_with($p, '/admin') => 'Administration', str_contains($p, 'paiement') || str_contains($p, 'payer') => 'Paiement', default => mb_substr($p, 0, 60),
        };
    }

    /** @param int[] $ids @return list<object> */
    private static function parLots(array $ids, callable $lire): array
    {
        $out = [];
        foreach (array_chunk($ids, 1000) as $lot) {
            array_push($out, ...$lire($lot)->all());
        }

        return $out;
    }

    /** @param int[] $ids @return array<int,string> */
    private static function noms(array $ids): array
    {
        return DB::table('users')->whereIn('id', array_unique($ids))->get(['id', 'fullname', 'email'])->mapWithKeys(fn ($x) => [(int) $x->id => (string) ($x->fullname ?: $x->email)])->all();
    }
}
