<?php

declare(strict_types=1);

namespace App\Jobs\Opportunites;

use App\Services\Opportunites\Chercheurs\SitesWeb\Ats;
use App\Services\Opportunites\Chercheurs\Telegram\LectureTelegram;
use App\Services\Opportunites\Chercheurs\SitesWeb\LectureDirecte;
use App\Services\Opportunites\Chercheurs\SitesWeb\OffresMonde;
use App\Services\Opportunites\Chercheurs\SitesWeb\ReliefWeb;
use App\Services\Opportunites\Chercheurs\SitesWeb\Taf4all;
use App\Services\Opportunites\Noyau\Contexte;
use App\Services\Opportunites\Noyau\Reglages;
use App\Services\Opportunites\Noyau\ResultatBrut;
use App\Services\Opportunites\Orchestration\Chasse;
use App\Services\Opportunites\Pipeline\Pipeline;
use App\Services\Opportunites\Sources\Recolte;
use App\Services\Opportunites\Sources\Repertoire;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Lectures gratuites d'une chasse (spécification § 7.3, § 7.5 modules 1 à 4) : chaînes Telegram publiques (t.me/s), sites lus directement,
 * ATS publics, ReliefWeb.
 * Aucun appel payant. Plus le répertoire grandit, plus une chasse trouve sans rien dépenser.
 * Chaque page lue nourrit la récolte des sources (§ 7.9) ; chaque source lue apprend (rendement, pause, motif des liens).
 */
final class TacheLectures implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const CLE = 'lectures';

    public int $tries = 1;

    public int $timeout = 50;

    public function __construct(public readonly int $chasseId)
    {
    }

    /** Y a-t-il quelque chose à lire gratuitement pour ce contexte ? */
    public static function aFaire(Contexte $c): bool
    {
        return Repertoire::telegram($c, 1) !== [] || Repertoire::aLire($c, 1) !== [] || Repertoire::ats($c, 1) !== [] || ReliefWeb::disponible($c) || OffresMonde::disponible($c) || Taf4all::disponible($c)
            || \App\Services\Opportunites\Sources\PagesListe::aDecouvrir($c, 1) !== [];   // D-048 : sites connus sans page de liste
    }

    public function handle(): void
    {
        try {
            $this->lire();
            $this->apprendreSynonymes();
        } catch (\Throwable $e) {
            Log::error('Détecteur : lectures gratuites (chasse #' . $this->chasseId . ') : ' . $e->getMessage());
        } finally {
            Chasse::finTache($this->chasseId, self::CLE);
        }
    }

    /** Synonymes du métier demandés après les premières offres (D-132) : ils servent aux recherches suivantes, pour tout le monde. */
    private function apprendreSynonymes(): void
    {
        $ch = DB::table('chasses')->where('id', $this->chasseId)->first();
        $q = trim((string) ($ch->requete ?? ''));
        if (! $ch || $q === '' || (int) $ch->palier > 1 || \App\Services\Opportunites\Recherche\Phrase::estEntreprise($q)
            || \App\Services\Jobs\JobSearchEngine::synonyms($q, (string) $ch->pays, false) !== [] || ! \App\Services\Opportunites\Budget\Budget::reserverIa($this->chasseId)) {
            return;
        }
        \App\Services\Jobs\JobSearchEngine::synonyms($q, (string) $ch->pays, true);
    }

    private function lire(): void
    {
        $ch = DB::table('chasses')->where('id', $this->chasseId)->first();
        if (! $ch || Chasse::doitSArreter($this->chasseId)) {
            return;
        }
        $c = Contexte::depuisTableau(json_decode((string) $ch->contexte, true) ?: []);
        $fin = microtime(true) + max(5, Reglages::entier('lecture_duree_max_s'));
        $aVerifier = [];

        // 27 pays d'Afrique : jusqu'à 100 offres propres par lecture, avec l'accord du site (D-087)
        if (Taf4all::disponible($c)) {
            $this->traiter(Taf4all::lire($c), $c);
        }

        // offres à distance ouvertes à ce pays : une seule lecture gratuite, de vraies offres pour n'importe quel pays (D-086)
        if (OffresMonde::disponible($c)) {
            $this->traiter(OffresMonde::lire($c) ?? [], $c);
        }

        // 0. chaînes Telegram publiques (t.me/s/<nom>) : les actives d'abord, puis les candidates (actives après 2 offres valides)
        foreach (Repertoire::telegram($c, Reglages::entier('telegram_max_canaux')) as $s) {
            if (microtime(true) > $fin || Chasse::doitSArreter($this->chasseId)) {
                break;
            }
            $lu = LectureTelegram::lire((string) $s->identifiant, $c);
            if ($lu === null || ! empty($lu['bloque'])) {
                Repertoire::apresPassage((int) $s->id, 0, 0);
                continue;
            }
            $aVerifier = array_merge($aVerifier, Recolte::depuisPage(LectureTelegram::url((string) $s->identifiant), $lu['liens'], $c, $this->chasseId));
            [$valides, , $arnaque] = $this->traiter($lu['resultats'], $c);
            Repertoire::apresPassage((int) $s->id, count($lu['resultats']), $valides, $arnaque);
        }

        // 0 bis. sites connus du pays sans page de liste : on la cherche (gratuit), ils sont lus juste après (D-048)
        $finDecouverte = microtime(true) + ($fin - microtime(true)) / 2;
        foreach (\App\Services\Opportunites\Sources\PagesListe::aDecouvrir($c, Reglages::entier('liste_decouverte_max')) as $s) {
            if (microtime(true) > $finDecouverte || Chasse::doitSArreter($this->chasseId)) {
                break;
            }
            \App\Services\Opportunites\Sources\PagesListe::decouvrir($s, $c, $finDecouverte);
        }
        if (\App\Services\Opportunites\Sources\PagesListe::aDecouvrir($c, 1) !== []) {
            TacheDecouverteListes::lancer($this->chasseId);   // il reste des sites : examinés à part, sans retarder la chasse
        }

        // 1. sites lus directement
        foreach (Repertoire::aLire($c, Reglages::entier('lecture_directe_max')) as $s) {
            if (microtime(true) > $fin || Chasse::doitSArreter($this->chasseId)) {
                break;
            }
            $lu = LectureDirecte::lire($s, $c, Reglages::entier('lecture_offres_par_source'), $fin);
            if ($lu === null) {
                Repertoire::apresPassage((int) $s->id, 0, 0);   // ne répond pas : compte comme un passage vide
                continue;
            }
            if (! empty($lu['bloque'])) {
                Repertoire::bloquerLecture((int) $s->id);
                continue;
            }
            if ($lu['inchange']) {
                DB::table('sources')->where('id', $s->id)->update(['derniere_visite_le' => now()]);
                continue;
            }
            $aVerifier = array_merge($aVerifier, Recolte::depuisPage((string) (Repertoire::config($s->config_lecture)['url_liste'] ?? ''), $lu['liens'], $c, $this->chasseId));
            [$valides, $urls, $arnaque] = $this->traiter($lu['resultats'], $c);
            Repertoire::apresPassage((int) $s->id, count($lu['resultats']), $valides, $arnaque);
            if ($urls !== []) {
                LectureDirecte::apprendreMotif((int) $s->id, $urls);
            }
        }

        // 2. ATS publics
        foreach (Repertoire::ats($c, Reglages::entier('ats_max_par_chasse')) as $s) {
            if (microtime(true) > $fin || Chasse::doitSArreter($this->chasseId)) {
                break;
            }
            $ats = (array) (Repertoire::config($s->config_lecture)['ats'] ?? []);
            $res = Ats::lire((string) ($ats['type'] ?? ''), (string) ($ats['entreprise'] ?? ''), $c);
            if ($res === null) {
                Repertoire::apresPassage((int) $s->id, 0, 0);
                continue;
            }
            [$valides, , $arnaque] = $this->traiter($res, $c);
            Repertoire::apresPassage((int) $s->id, count($res), $valides, $arnaque);
        }

        // 3. ReliefWeb (ONG, ONU)
        if (ReliefWeb::disponible($c) && microtime(true) < $fin && ! Chasse::doitSArreter($this->chasseId)) {
            $this->traiter(ReliefWeb::lire($c) ?? [], $c);
        }

        foreach (array_chunk(Recolte::reserverVerifications($aVerifier, $this->chasseId), 5) as $lot) {
            TacheVerificationSources::dispatch($this->chasseId, $lot)->onConnection(Chasse::CONNEXION)->onQueue(Chasse::FILE);
        }
    }

    /**
     * @param  list<ResultatBrut>  $resultats
     * @return array{0:int, 1:list<string>, 2:int}  offres valides, adresses des offres valides, arnaque moyenne
     */
    private function traiter(array $resultats, Contexte $c): array
    {
        $valides = 0;
        $urls = [];
        $arnaque = 0;
        $trouvees = 0;
        foreach ($resultats as $r) {
            if (Chasse::doitSArreter($this->chasseId)) {
                break;
            }
            $p = Pipeline::traiter($r, $c, $this->chasseId);
            $arnaque += $p['motif'] === 'arnaque' ? 100 : 0;
            if (! $p['valide']) {
                continue;
            }
            $valides++;
            $trouvees++;
            $urls[] = $r->url;
        }
        Chasse::compter($this->chasseId, $trouvees);

        return [$valides, $urls, $resultats === [] ? 0 : (int) round($arnaque / count($resultats))];
    }
}
