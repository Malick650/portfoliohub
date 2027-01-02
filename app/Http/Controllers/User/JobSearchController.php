<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Billing\QuotaRecherche;
use App\Services\Jobs\JobSearchEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\Opportunites\Apprentissage\Historique;
use App\Services\Opportunites\Apprentissage\ProfilRecherche;
use App\Services\Opportunites\Classement\ClassementPersonnel;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Recherche\Lancement;
use App\Services\Opportunites\Recherche\Phrase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Recherche d'offres de la page « Offres d'emploi » :
 *  GET  /api/utilisateur/offres/recherche?q=&lieu=&pays=&cat=&page=  → base locale, réponse immédiate (+ stale : collecte utile)
 *       cat = tout (défaut) | emploi | stage | bourse (app/Services/Jobs/Categories/)
 *  POST /api/utilisateur/offres/collecte  { q, lieu, pays, cat } → déclenche les chasses du détecteur (file d'attente), réponse immédiate
 *  GET  /api/utilisateur/offres/enregistrees                     → offres marquées d'une étoile
 *  GET  /api/utilisateur/offres/recommandees?pays=               → offres qui correspondent aux métiers des CV de l'utilisateur
 */
class JobSearchController extends Controller
{
    /** Ce que la plateforme a compris d'une phrase, montré à la personne ; null si la recherche est prise telle quelle. */
    private ?array $compris = null;

    private function args(Request $r): array
    {
        // recherche écrite comme on parle (D-132) : « comptabilité aux environs de Cotonou et Calavi », « chauffeur chez MTN au Togo »
        $p = Phrase::lire(mb_substr(trim((string) $r->input('q', '')), 0, 120), mb_substr(trim((string) $r->input('lieu', '')), 0, 80),
            JobSearchEngine::country((string) $r->input('pays', 'ALL'), true),   // « ALL » = tous les pays
            \App\Services\Jobs\Categories\Categories::cle((string) $r->input('cat', 'tout')));
        $this->compris = $p['change'] ? ['metier' => $p['q'], 'ville' => $p['lieu'], 'pays' => $p['pays'], 'cat' => $p['cat'], 'entreprise' => $p['entreprise']] : null;

        return [$p['q'], $p['lieu'], $p['pays'], $p['cat']];
    }

    public function search(Request $request): JsonResponse
    {
        [$q, $lieu, $pays, $cat] = $this->args($request);
        $page = max(1, min(50, (int) $request->input('page', 1)));
        $user = $request->user();
        $visiteur = (int) ($user->is_guest ?? 0) === 1;
        // Visiteur sans compte : recherche dans la base seulement, limitée par adresse IP et par jour (correction 8)
        if ($visiteur && $page === 1) {
            $cle = 'opp-visiteur:' . sha1((string) $request->ip());
            if (RateLimiter::tooManyAttempts($cle, max(1, Reglages::entier('visiteur_recherches_ip_jour')))) {
                return response()->json(['success' => false, 'erreur' => 'limite', 'need_account' => true,
                    'message' => 'Créez votre compte pour continuer à chercher : la plateforme cherchera aussi pour vous.'], 429);
            }
            RateLimiter::hit($cle, 86400);
        }
        if (! $visiteur && ! QuotaRecherche::compterRecherche($user, $q, $lieu, $pays, $cat)) {
            return $this->limite($user);
        }
        // ville d'un autre pays (« Togo » + « Cotonou ») : on le dit au lieu de mélanger les pays (D-048)
        $paysVille = trim($lieu) !== '' ? \App\Services\Opportunites\Noyau\Villes::pays(trim(explode(',', $lieu)[0])) : null;
        $paysCode = JobSearchEngine::country($pays, true);
        if ($paysVille !== null && $paysCode !== JobSearchEngine::ALL && $paysVille !== $paysCode) {
            return response()->json(['success' => true, 'offers' => [], 'total' => 0, 'stale' => false, 'villes' => \App\Services\Opportunites\Noyau\Villes::duPays($paysCode),
                'lieu_hors_pays' => ['ville' => trim($lieu), 'pays' => $paysVille, 'pays_nom' => \App\Services\Opportunites\Noyau\Pays::nom($paysVille), 'pays_choisi' => \App\Services\Opportunites\Noyau\Pays::nom($paysCode)]]);
        }
        $res = JobSearchEngine::search($q, $lieu, $pays, $page, (int) $user->id, $cat);
        // Historique des recherches (utilisateurs inscrits seulement) : données pour améliorer « Pour vous » et la recherche
        // h=1 : recherche demandée par la personne (bouton, Entrée, pays choisi, recherche récente) ; sans métier, elle est gardée aussi (D-051)
        // seules les recherches demandées par la personne vont dans « Vos recherches » (D-052) : jamais « Pour vous », l'ouverture de la page ou un onglet
        if (! $visiteur && $page === 1 && $request->boolean('h') && ($q !== '' || $pays !== JobSearchEngine::ALL)) {
            Historique::enregistrer((int) $user->id, $q, $pays, $cat, $lieu, (int) ($res['total'] ?? 0));
        }
        if (! $visiteur && $page === 1 && $q !== '') {
            ProfilRecherche::recherche((int) $user->id, $q, $lieu);   // § 11 : le métier tapé entre dans le profil au poids 0,5
        }
        // recherche tapée classée pour la personne (§ 10 quater) : la 1re page est triée par le classement personnel, sans appel externe
        if (! $visiteur && $page === 1 && $q !== '' && count($res['offers'] ?? []) > 1 && \Illuminate\Support\Facades\Schema::hasTable('profils_recherche')) {
            $res['offers'] = ClassementPersonnel::classer((int) $user->id, $res['offers'], false);
        }
        // « Métiers qui recrutent le plus en ce moment » dans le pays (§ 10 ter), lu dans la base seulement
        if ($page === 1) {
            $res['metiers_qui_recrutent'] = \App\Services\Opportunites\Classement\Tendances::quiRecrutent($pays === JobSearchEngine::ALL ? '' : $pays);
        }
        // aucune offre en base pour cette recherche : la plateforme part chercher tout de suite (la chasse rejoint une chasse récente identique s'il y en a une), D-048
        if (! $visiteur && $page === 1 && (int) ($res['total'] ?? 0) === 0 && $pays !== JobSearchEngine::ALL) {
            $res['stale'] = true;
        }
        if ($visiteur) {
            $res['stale'] = false;   // aucune chasse pour un visiteur (R1) : invitation à créer un compte
            $res['invitation'] = 'Crée ton compte pour que la plateforme cherche pour toi sur Facebook, LinkedIn, Telegram et les sites locaux.';
        } elseif (! \App\Services\Billing\PlanDroits::pour($user)['offres_temps_reel']) {
            // plan sans recherche en direct (D-047) : résultats de la base seulement, pas de chasse ; invitation à passer à un plan payant
            $res['stale'] = false;
            $res['plan_limite'] = true;
            $res['invitation'] = 'Résultats de la base de la plateforme. Avec un abonnement payant, la plateforme cherche aussi en direct pour toi sur Internet, Facebook, Telegram et les sites locaux.';
            $res['quota'] = QuotaRecherche::etat($user);
        } else {
            $res['quota'] = QuotaRecherche::etat($user);
            if ($res['quota']['motif'] !== null) {
                $res['stale'] = false;   // limite atteinte : résultats déjà enregistrés seulement
            }
        }

        return response()->json(['success' => true, 'compris' => $this->compris] + $res);
    }

    /**
     * Ancienne « collecte » : ne fait plus aucun appel externe pendant la requête (correction 9).
     * Elle déclenche (ou rejoint) les chasses dans la file et répond tout de suite ; la page suit leur avancement
     * par GET /api/utilisateur/opportunites/chasse/{id}.
     */
    public function collect(Request $request): JsonResponse
    {
        [$q, $lieu, $pays, $cat] = $this->args($request);
        $uid = (int) $request->user()->id;
        if (! QuotaRecherche::compterRecherche($request->user(), $q, $lieu, $pays, $cat)) {
            return $this->limite($request->user());
        }
        // recherche refaite : palier suivant au lieu de rejouer la même chasse (19/12/2026)
        $palier = Lancement::palierSuivant($q, $lieu, $pays, $cat);
        $chasses = Lancement::chasses($uid, $q, $lieu, $pays, $cat, $palier);
        if ($q !== '' && $chasses !== [] && $request->boolean('h')) {   // mise à jour de la recherche demandée (même ligne, 30 min) : palier et chasse
            Historique::enregistrer($uid, $q, $pays, $cat, $lieu, 0, (int) DB::table('chasses')->where('ulid', $chasses[0]['id'])->value('id'), $palier);
        }
        $nouvelle = false;
        foreach ($chasses as $ch) {
            $nouvelle = $nouvelle || ! in_array($ch['statut'] ?? '', ['terminee'], true);
        }

        return response()->json(['success' => true, 'chasses' => $chasses, 'palier' => $palier, 'deja_fouille' => ! $nouvelle && $chasses !== [],
            'quota' => QuotaRecherche::etat($request->user())]
            + JobSearchEngine::search($q, $lieu, $pays, 1, $uid, $cat));
    }

    /** Limite de recherches du jour du plan atteinte (D-096) : rien n'est cherché, la page l'explique. */
    private function limite(\App\Models\User $user): JsonResponse
    {
        return response()->json(['success' => true, 'offers' => [], 'total' => 0, 'stale' => false, 'chasses' => [], 'limite_recherches' => true, 'quota' => ['motif' => 'recherches'] + QuotaRecherche::recherches($user)]);
    }

    /** Détail d'une offre, avec la description complète lue sur la page d'origine si seul un extrait est connu. */
    public function detail(Request $request, int $id): JsonResponse
    {
        $o = JobSearchEngine::detail($id, (int) $request->user()->id);

        return $o ? response()->json(['success' => true, 'offer' => $o]) : response()->json(['success' => false], 404);
    }

    /** Compatibilité de l'offre avec les CV de la personne (D-176). */
    public function compatibilite(Request $request, int $id): JsonResponse
    {
        return response()->json(['success' => true] + \App\Services\Opportunites\Classement\Compatibilite::pourOffre((int) $request->user()->id, $id))->header('Cache-Control', 'private, no-store');
    }

    /**
     * « Pour vous » : offres des métiers du profil (CV, portfolios, recherches, actions), classées pour cet utilisateur
     * (§ 10 quater : note, affinité apprise, popularité, nouveauté, échéance ; diversité et raisons), avec le nombre d'offres
     * nouvelles depuis la visite précédente et une suggestion pour compléter le profil (§ 9 ter).
     */
    public function recommended(Request $request): JsonResponse
    {
        $uid = (int) $request->user()->id;
        $res = JobSearchEngine::recommended($uid, JobSearchEngine::country((string) $request->input('pays', 'ALL'), true));
        $profil = ProfilRecherche::charger($uid);
        if ($profil !== null) {
            $res['offers'] = ClassementPersonnel::classer($uid, $res['offers']);
            $res['offers'] = \App\Services\Opportunites\Classement\Compatibilite::noterListe($uid, $res['offers']);
            $depuis = ProfilRecherche::visite($uid);
            $res['nouvelles'] = ClassementPersonnel::nouvellesDepuis($res['offers'], $depuis);
            $res['suggestion'] = ProfilRecherche::suggestion($profil);
        }

        return response()->json(['success' => true] + $res)->header('Cache-Control', 'private, no-store');
    }

    public function saved(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'offers' => JobSearchEngine::saved((int) $request->user()->id)]);
    }

    /** Enregistre, une fois, l'acceptation de l'avis de vigilance. */
    public function accepterAlerte(): JsonResponse
    {
        \Illuminate\Support\Facades\DB::table('consentements_alerte')->insertOrIgnore(['user_id' => (int) auth()->id()]);
        $r = response()->json(['success' => true]);

        // Sans compte : gardé aussi sur l'appareil, même si le compte visiteur change.
        return \App\Support\Visiteur::is(auth()->user()) ? $r->cookie('ph_avis_offres', '1', 60 * 24 * 365) : $r;
    }
}
