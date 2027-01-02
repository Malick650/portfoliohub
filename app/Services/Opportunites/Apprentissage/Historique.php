<?php

declare(strict_types=1);

namespace App\Services\Opportunites\Apprentissage;

use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\Texte;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des recherches des utilisateurs inscrits (demande du 19/12/2026). Jamais pour un compte visiteur.
 * Données d'apprentissage :
 *  - métiers cherchés pondérés (récence, répétition, clics) → « Pour vous » et chasses à l'ouverture de la page ;
 *  - recherches récentes proposées sous le formulaire ;
 *  - demande par pays (métiers très cherchés, peu d'offres) → signal pour l'éclaireur et le tableau de bord.
 * L'utilisateur peut vider son historique (§ 14.2, données personnelles).
 */
final class Historique
{
    public static function pret(): bool
    {
        return Schema::hasTable('recherches_historique');
    }

    /** Enregistre une recherche ; la même dans les 30 minutes met seulement la ligne à jour. Renvoie l'id. */
    public static function enregistrer(int $userId, string $requete, string $pays, string $service, string $ville = '', int $nbResultats = 0, ?int $chasseId = null, int $palier = 1): ?int
    {
        $requete = trim(mb_substr($requete, 0, 160));
        $norm = mb_substr(Texte::normaliser($requete), 0, 160);
        // une recherche sans métier (pays seul, éventuellement ville et type) est gardée aussi (D-051) ; « tous les pays » sans métier, non
        if ($userId <= 0 || ($norm === '' && ($pays === '' || $pays === 'ALL')) || ! self::pret() || self::estVisiteur($userId)) {
            return null;
        }
        $w = ['user_id' => $userId, 'requete_norm' => $norm, 'pays' => mb_substr($pays, 0, 3), 'service' => mb_substr($service, 0, 10), 'ville' => mb_substr(trim($ville), 0, 120)];
        $recente = DB::table('recherches_historique')->where($w)->where('created_at', '>=', now()->subMinutes(30))->orderByDesc('id')->first(['id', 'palier']);
        if ($recente) {
            $maj = ['nb_resultats' => DB::raw('CASE WHEN nb_resultats < ' . $nbResultats . ' THEN ' . $nbResultats . ' ELSE nb_resultats END'), 'palier' => max($palier, (int) $recente->palier)];
            if ($chasseId) {
                $maj['chasse_id'] = $chasseId;
            }
            DB::table('recherches_historique')->where('id', $recente->id)->update($maj);

            return (int) $recente->id;
        }
        $id = (int) DB::table('recherches_historique')->insertGetId($w + ['requete' => $requete,
            'nb_resultats' => $nbResultats, 'palier' => $palier, 'chasse_id' => $chasseId, 'created_at' => now()]);
        $max = max(20, Reglages::entier('historique_max_par_utilisateur'));
        $seuil = DB::table('recherches_historique')->where('user_id', $userId)->orderByDesc('id')->skip($max)->value('id');
        if ($seuil) {
            DB::table('recherches_historique')->where('user_id', $userId)->where('id', '<=', $seuil)->delete();
        }

        return $id;
    }

    /** Un clic sur une offre après une recherche : la recherche « a servi » (poids plus fort). */
    public static function clic(int $userId): void
    {
        if (self::pret()) {
            $id = DB::table('recherches_historique')->where('user_id', $userId)->where('created_at', '>=', now()->subHours(2))->orderByDesc('id')->value('id');
            if ($id) {
                DB::table('recherches_historique')->where('id', $id)->update(['clics' => DB::raw('clics + 1')]);
            }
        }
    }

    /** Recherches récentes, sans doublon (pour les proposer sous le formulaire). @return list<array{requete:string,pays:string,service:string,ville:string}> */
    public static function recentes(int $userId, int $n = 8): array
    {
        if (! self::pret()) {
            return [];
        }
        $out = [];
        foreach (DB::table('recherches_historique')->where('user_id', $userId)->orderByDesc('id')->limit(60)->get(['requete', 'requete_norm', 'pays', 'service', 'ville']) as $r) {
            // même métier, même pays, même ville, même type = la même recherche (D-051 : « comptable » au Togo et au Bénin sont deux recherches)
            $k = $r->requete_norm . '|' . $r->pays . '|' . mb_strtolower(trim((string) $r->ville)) . '|' . $r->service;
            if (! isset($out[$k])) {
                $out[$k] = ['requete' => (string) $r->requete, 'pays' => (string) $r->pays, 'service' => (string) $r->service, 'ville' => (string) $r->ville];
            }
            if (count($out) >= $n) {
                break;
            }
        }

        return array_values($out);
    }

    /**
     * Métiers cherchés, pondérés : chaque recherche vaut 0,5, divisé par deux tous les 30 jours ; +0,3 par clic qui a suivi.
     * Un métier cherché plusieurs fois récemment pèse donc plus qu'un métier cherché une fois il y a trois mois.
     *
     * @return array<string, array{libelle:string, poids:float}>  clé = requête normalisée
     */
    public static function metiersPonderes(int $userId, ?string $pays = null, int $n = 6): array
    {
        if (! self::pret()) {
            return [];
        }
        $q = DB::table('recherches_historique')->where('user_id', $userId)->where('requete_norm', '<>', '')->where('created_at', '>=', now()->subDays(180));
        if ($pays !== null && $pays !== '' && $pays !== 'ALL') {
            $q->where('pays', $pays);
        }
        $out = [];
        foreach ($q->orderByDesc('id')->limit(200)->get(['requete', 'requete_norm', 'clics', 'created_at']) as $r) {
            $age = max(0, (time() - strtotime((string) $r->created_at)) / 86400);
            $w = 0.5 * (0.5 ** ($age / 30)) + 0.3 * (int) $r->clics;
            $k = (string) $r->requete_norm;
            $out[$k] ??= ['libelle' => (string) $r->requete, 'poids' => 0.0];
            $out[$k]['poids'] = min(3.0, $out[$k]['poids'] + $w);
        }
        uasort($out, fn ($a, $b) => $b['poids'] <=> $a['poids']);

        return array_slice($out, 0, $n, true);
    }

    /** Retire une seule recherche de l'historique (toutes ses répétitions), et ce qu'elle avait appris au profil. */
    public static function retirer(int $userId, string $requete, string $pays, string $service, string $ville): int
    {
        if (! self::pret() || $userId <= 0) {
            return 0;
        }
        $norm = mb_substr(Texte::normaliser(mb_substr(trim($requete), 0, 160)), 0, 160);
        $n = DB::table('recherches_historique')->where(['user_id' => $userId, 'requete_norm' => $norm, 'pays' => mb_substr($pays, 0, 3),
            'service' => mb_substr($service, 0, 10)])->whereRaw('LOWER(TRIM(ville)) = ?', [mb_strtolower(trim(mb_substr($ville, 0, 120)))])->delete();
        if ($n && ! DB::table('recherches_historique')->where(['user_id' => $userId, 'requete_norm' => $norm])->exists()) {
            ProfilRecherche::oublier($userId, $requete);
        }

        return $n;
    }

    public static function vider(int $userId): int
    {
        return self::pret() ? DB::table('recherches_historique')->where('user_id', $userId)->delete() : 0;
    }

    /** Demande non servie par pays : métiers très cherchés (utilisateurs distincts) avec peu de résultats. */
    public static function demandeNonServie(string $pays, int $n = 10): array
    {
        if (! self::pret()) {
            return [];
        }

        return DB::table('recherches_historique')->where('pays', $pays)->where('requete_norm', '<>', '')->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('requete_norm, MAX(requete) as requete, COUNT(DISTINCT user_id) as personnes, AVG(nb_resultats) as resultats')
            ->groupBy('requete_norm')->orderByDesc('personnes')->limit($n)->get()
            ->map(fn ($r) => ['requete' => (string) $r->requete, 'personnes' => (int) $r->personnes, 'resultats' => round((float) $r->resultats, 1)])->all();
    }

    private static function estVisiteur(int $userId): bool
    {
        return Schema::hasColumn('users', 'is_guest') && (int) DB::table('users')->where('id', $userId)->value('is_guest') === 1;
    }
}
