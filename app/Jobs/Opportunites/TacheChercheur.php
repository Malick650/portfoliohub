<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Models\User;
use App\Services\Billing\QuotaRecherche;
use App\Services\Opportunites\Apprentissage\Apprentissage;
use App\Services\Opportunites\Apprentissage\Declencheurs;
use App\Services\Opportunites\Chercheurs\Registre as Chercheurs;
use App\Services\Opportunites\Clients\SerpApiClient;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Pipeline\ExtracteurIA;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Sources\Normaliseur;
use App\Services\Opportunites\Sources\Repertoire;
use App\Services\Opportunites\Services\Registre as Services;
use App\Services\Opportunites\Sources\Recolte;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Un chercheur dans une chasse (§ 9.2 point 6) : pour chaque formule du plan, budget → appel → pipeline → apprentissage.
 * S'arrête dès que la chasse est terminée (objectif, durée, budget). La dernière tâche finie termine la chasse.
 */
final class TacheChercheur implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public int $timeout = 50;

    /** @param  list<int>  $formules */
    public function __construct(public readonly int $chasseId, public readonly string $chercheur, public readonly array $formules)
    {
    }

    public function handle(): void
    {
        try {
            $this->chercher();
        } catch (\Throwable $e) {
            Log::error('Détecteur : chercheur ' . $this->chercheur . ' (chasse #' . $this->chasseId . ') : ' . $e->getMessage());
        } finally {
            Chasse::finTache($this->chasseId, $this->chercheur);
        }
    }

    private function chercher(): void
    {
        $ch = DB::table('chasses')->where('id', $this->chasseId)->first();
        $chercheur = Chercheurs::get($this->chercheur);
        if (! $ch || ! $chercheur) {
            return;
        }
        $c = Contexte::depuisTableau(json_decode((string) $ch->contexte, true) ?: []);
        $service = Services::get($c->service);
        $aVerifier = [];
        try {
            $this->formules($chercheur, $c, $service, $ch, $aVerifier);
        } finally {
            // sources revenues avec un signal : vérifiées gratuitement, 10 au plus par chasse (§ 7.9.4)
            foreach (array_chunk(Recolte::reserverVerifications($aVerifier, $this->chasseId), 5) as $lot) {
                TacheVerificationSources::dispatch($this->chasseId, $lot)->onConnection(Chasse::CONNEXION)->onQueue(Chasse::FILE);
            }
        }
    }

    private function formules(\App\Services\Opportunites\Chercheurs\Chercheur $chercheur, Contexte $c, \App\Services\Opportunites\Services\Service $service, object $ch, array &$aVerifier): void
    {
        foreach ($this->formules as $fid) {
            if (Chasse::doitSArreter($this->chasseId)) {
                return;
            }
            $f = DB::table('formules')->where('id', $fid)->first();
            $req = $f ? $chercheur->requete($f, $c, $service) : null;
            if ($req === null) {
                continue;
            }
            $rep = SerpApiClient::chercher($req, $this->chasseId, $ch->user_id ? (int) $ch->user_id : null);
            if ($rep['erreur'] === 'budget') {
                // budget payant épuisé : ce chercheur s'arrête, les lectures gratuites de la chasse continuent
                DB::table('chasses')->where('id', $this->chasseId)->whereIn('statut', ['attente', 'en_cours'])->update(['motif_fin' => $ch->user_id && QuotaRecherche::reste(User::find($ch->user_id)) <= 0 ? 'compte' : 'budget']);

                return;
            }
            if ($rep['reponse'] === null) {
                continue;
            }
            $resultats = $chercheur->interpreter($rep['reponse'], $req);
            // rien dans la ville demandée : le pays entier tout de suite, sans attendre un second clic (D-086)
            if ($resultats === [] && $this->chercheur === 'google_jobs' && $c->villeDuPalier() !== '') {
                $large = clone $c;
                $large->ville = '';
                $req2 = $chercheur->requete($f, $large, $service);
                $rep2 = $req2 ? SerpApiClient::chercher($req2, $this->chasseId, $ch->user_id ? (int) $ch->user_id : null) : ['reponse' => null];
                if ($rep2['reponse'] !== null) {
                    [$req, $rep] = [$req2, $rep2];
                    $resultats = $chercheur->interpreter($rep['reponse'], $req);
                }
            }
            // publications de réseaux sans poste ni employeur : un seul appel d'IA pour 10 textes au plus, si le budget le permet
            $resultats = ExtracteurIA::completer($resultats, $this->chasseId);
            if (method_exists($chercheur, 'apresReponse')) {
                $chercheur->apresReponse($rep['reponse'], $c);   // ex. Google Jobs : page suivante gardée pour le palier suivant
            }
            // récolte des sources vues dans la réponse (déjà payée ou lue dans le cache) : aucun appel de plus (§ 7.9)
            $aVerifier = array_merge($aVerifier, Recolte::depuisReponse($rep['reponse'], (string) ($req->params['engine'] ?? 'google'), $c, $this->chasseId));
            $valides = 0;
            $bonnes = 0;
            $nouvelles = 0;
            $trouvees = 0;
            $min = \App\Services\Opportunites\Noyau\Reglages::entier('note_minimale_affichage');
            $parSource = array_fill_keys($req->sources, [0, 0]);
            foreach ($resultats as $r) {
                $p = Pipeline::traiter($r, $c, $this->chasseId);
                Recolte::offre($r->url, $c, $p['valide'], $p['motif'] === 'arnaque' ? 100 : 0);
                if (in_array($this->chercheur, Declencheurs::RESEAUX, true)) {
                    Declencheurs::noter($service, $c, $r->titre, $r->texte, $p['valide']);
                }
                if ($parSource !== [] && ($src = Normaliseur::source($r->url)) && ($s = Repertoire::trouver($src['canal'], $src['identifiant'], $c->pays, $c->service))
                    && isset($parSource[(int) $s->id])) {
                    $parSource[(int) $s->id][0]++;
                    $parSource[(int) $s->id][1] += $p['valide'] ? 1 : 0;
                }
                if (! $p['valide']) {
                    continue;
                }
                // une offre trop mal notée n'est jamais montrée : elle ne compte pas comme une réussite pour apprendre (D-086)
                $montree = ! $p['nouvelle'] || $p['note'] >= $min;
                $valides += $montree ? 1 : 0;
                $trouvees++;
                $nouvelles += $p['nouvelle'] && $montree ? 1 : 0;
                if ($p['nouvelle'] && $p['note'] >= 60) {
                    $bonnes++;
                }
            }
            Chasse::compter($this->chasseId, $trouvees);
            // groupes visés par la requête (F3) : rendement appris, pause après 4 passages vides (§ 7.1)
            foreach ($parSource as $sid => [$vus, $bons]) {
                Repertoire::apresPassage((int) $sid, $vus, $bons);
            }
            if (! $rep['cache']) {
                Apprentissage::apresAppel($req->formuleId, $this->chercheur, $c->pays, $c->service, count($resultats), $valides, $bonnes, $nouvelles, $c->famille);
            }
        }
    }
}
