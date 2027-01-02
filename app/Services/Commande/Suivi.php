<?php

declare(strict_types=1);

namespace App\Services\Commande;

use App\Models\User;
use App\Services\Billing\PlanService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Suivre une personne pas à pas (D-163) : pages ouvertes, recherches, analyses, documents, paiements, dans l'ordre. Lecture seule.
 * Les pages viennent d'un fil gardé 30 jours dans le cache (200 dernières), jamais dans la base : adresse et temps de réponse, aucun contenu.
 */
final class Suivi
{
    private const MAX = 200;

    public static function noter(int $userId, string $chemin, ?int $ms): void
    {
        $cle = 'suivi:piste:' . $userId;
        $l = Cache::get($cle, []);
        $l = is_array($l) ? $l : [];
        $d = end($l);
        if (is_array($d) && $d[1] === $chemin && time() - $d[0] < 5) {
            return;   // page rouverte aussitôt : une seule ligne
        }
        $l[] = [time(), mb_substr($chemin, 0, 90), $ms];
        Cache::put($cle, array_slice($l, -self::MAX), 30 * 86400);
    }

    /** @return list<array{id:int,nom:string,email:string}> */
    public static function chercher(string $q): array
    {
        $q = trim(mb_substr($q, 0, 80));
        if (mb_strlen($q) < 2) {
            return [];
        }
        $m = '%' . addcslashes($q, '%_\\') . '%';

        return DB::table('users')->whereRaw('COALESCE(is_guest, 0) = 0')->where(fn ($w) => $w->where('fullname', 'like', $m)->orWhere('email', 'like', $m))->orderByDesc('id')->limit(8)
            ->get(['id', 'fullname', 'email'])->map(fn ($x) => ['id' => (int) $x->id, 'nom' => (string) ($x->fullname ?: $x->email), 'email' => (string) $x->email])->all();
    }

    /** @return array<string,mixed>|null */
    public static function lire(int $id, string $mode): ?array
    {
        $u = User::find($id);
        if ($u === null) {
            return null;
        }
        $pas = [];
        $pages = [];
        $ms = [];
        foreach ((array) Cache::get('suivi:piste:' . $id, []) as [$t, $p, $d]) {
            $nom = Parcours::page((string) $p);
            $pas[] = ['t' => (int) $t, 'genre' => 'page', 'titre' => $nom, 'texte' => $d !== null ? 'réponse en ' . ($d >= 1000 ? number_format($d / 1000, 1, ',', '') . ' s' : $d . ' ms') : '', 'ton' => $d !== null && $d > 3000 ? 'attention' : ''];
            $pages[$nom] = ($pages[$nom] ?? 0) + 1;
            if ($d !== null) {
                $ms[] = (int) $d;
            }
        }
        $lire = static function (string $table, callable $f) use (&$pas): void {
            if (Schema::hasTable($table)) {
                array_push($pas, ...$f(DB::table($table)));
            }
        };
        $ia = ['nb' => 0, 'ok' => 0];
        $lire('mesures_ia', static function ($q) use ($id, &$ia) {
            $a = Mesures::actions($q->where('user_id', $id)->orderByDesc('id')->limit(400)->get(['user_id', 'service', 'ok', 'duree_ms', 'created_at'])->reverse());
            $ia = ['nb' => count($a), 'ok' => count(array_filter($a, fn ($x) => $x['ok']))];

            return array_map(fn ($x) => ['t' => $x['t'], 'genre' => 'ia', 'titre' => $x['nom'], 'texte' => ($x['ok'] ? 'réussi' : 'échec') . ($x['essais'] > 1 ? ' après ' . $x['essais'] . ' essais' : '') . ', ' . number_format($x['ms'] / 1000, 1, ',', '') . ' s', 'ton' => $x['ok'] ? 'bon' : 'grave'], $a);
        });
        $rech = 0;
        $lire('recherches_historique', static function ($q) use ($id, &$rech) {
            $l = $q->where('user_id', $id)->orderByDesc('id')->limit(100)->get();
            $rech = $l->count();

            return $l->map(fn ($x) => ['t' => (int) strtotime((string) $x->created_at), 'genre' => 'recherche', 'titre' => 'Recherche « ' . ((string) $x->requete !== '' ? $x->requete : 'tous métiers') . ' »',
                'texte' => $x->nb_resultats === null ? '' : (int) $x->nb_resultats . ' résultat' . ((int) $x->nb_resultats > 1 ? 's' : ''), 'ton' => $x->nb_resultats !== null && (int) $x->nb_resultats === 0 ? 'attention' : ''])->all();
        });
        foreach (['cv' => 'CV commencé', 'portfolios' => 'Portfolio commencé', 'lettres' => 'Lettre commencée'] as $t => $titre) {
            $lire($t, static fn ($q) => $q->where('user_id', $id)->orderByDesc('id')->limit(40)->get(['created_at'])->map(fn ($x) => ['t' => (int) strtotime((string) $x->created_at), 'genre' => 'document', 'titre' => $titre, 'texte' => '', 'ton' => ''])->all());
        }
        foreach (Parcours::paiementsDe($id, $mode) as $p) {
            $pas[] = ['t' => $p['t'], 'genre' => 'paiement', 'titre' => 'Paiement : ' . $p['type'], 'texte' => $p['ok'] ? 'réussi' : ($p['refuse'] ? 'refusé' . ($p['motif'] !== '' ? ' : ' . $p['motif'] : '') : 'pas terminé'), 'ton' => $p['ok'] ? 'bon' : 'grave'];
        }
        $pas = array_values(array_filter($pas, fn ($x) => $x['t'] > 0));
        usort($pas, fn ($a, $b) => $b['t'] <=> $a['t']);
        arsort($pages);
        $vu = DB::table('visites_site')->where('user_id', $id)->max('vu_le');
        $enLigne = $vu !== null && strtotime((string) $vu) >= time() - Trafic::EN_LIGNE;

        return ['id' => $id, 'nom' => (string) ($u->fullname ?: $u->email), 'email' => (string) $u->email, 'plan' => PlanService::nomPour($id), 'inscrit' => \App\Support\Heure::date('d/m/Y', (int) strtotime((string) $u->created_at)),
            'vu' => $vu === null ? 'jamais' : ($enLigne ? 'en ligne' : Outils::ilya((string) $vu)), 'en_ligne' => $enLigne,
            'pages' => array_sum($pages), 'ms' => $ms ? (int) round(array_sum($ms) / count($ms)) : null, 'ia' => $ia, 'recherches' => $rech,
            'preferees' => array_map(fn ($n, $v) => ['nom' => $n, 'nb' => $v], array_keys(array_slice($pages, 0, 6, true)), array_slice($pages, 0, 6)),
            'pas' => array_map(fn ($x) => ['jour' => \App\Support\Heure::date('d/m/Y', $x['t']), 'heure' => \App\Support\Heure::date('H:i', $x['t'])] + array_diff_key($x, ['t' => 1]), array_slice($pas, 0, 150))];
    }
}
