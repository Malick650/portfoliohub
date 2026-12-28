<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Relation\DepotOffre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Recruteurs, sans compte (§ 12.2, § 12.4) :
 *  GET  /publier-une-offre                  formulaire (jeton CSRF, champ piège anti-robot)
 *  POST /publier-une-offre                  dépôt : 5 par adresse IP et par jour ; pipeline complet (anti-arnaque compris)
 *  POST /publier-une-offre/analyser         lecture de l'annonce collée (D-089)
 *  GET  /recruteur/{jeton}                  lien privé : profils qui correspondent, fiches anonymes, demandes de mise en relation
 *  POST /recruteur/{jeton}/relation         demander une mise en relation avec une fiche anonyme
 */
final class DepotOffreController extends Controller
{
    public const MAX_PAR_JOUR = 5;

    public function formulaire()
    {
        return response()->view('opportunites.publier', ['pays' => self::pays(), 'erreurs' => [], 'ancien' => [], 'resultat' => null]);
    }

    public function deposer(Request $request)
    {
        // un champ envoyé en liste ne casse ni la lecture ni l'affichage
        $request->merge(array_map(fn ($v) => is_scalar($v) || $v === null ? $v : '', $request->all()));
        $ancien = $request->only(['poste', 'employeur', 'pays', 'ville', 'service', 'description', 'contact_email', 'contact_tel', 'date_limite', 'type_contrat', 'niveau_etudes', 'experience_min', 'competences', 'salaire', 'lien', 'teletravail']);
        if (trim((string) $request->input('site_web', '')) !== '') {   // champ piège : un robot le remplit, un humain ne le voit pas
            return redirect('/publier-une-offre');
        }
        if (! DepotOffre::pret()) {
            return $this->vue($ancien, [], ['ok' => false, 'message' => 'Le dépôt d\'offres sera disponible dans quelques instants.']);
        }
        // Double clic ou réseau qui renvoie : le même lien privé est redonné, sinon la première réponse serait perdue avec lui.
        $meme = 'depot-meme:' . hash('sha256', $request->ip() . '|' . json_encode($ancien, JSON_INVALID_UTF8_SUBSTITUTE));
        $verrou = Cache::lock($meme . ':v', 30);
        rescue(fn () => $verrou->block(15), null, false);
        try {
            return $this->enregistrer($request, $ancien, $meme);
        } finally {
            rescue(fn () => $verrou->release(), null, false);
        }
    }

    private function enregistrer(Request $request, array $ancien, string $meme)
    {
        $deja = rescue(fn () => json_decode(Crypt::decryptString((string) Cache::get($meme, '')), true), null, false);
        if (is_array($deja)) {
            return $this->vue([], [], $deja);
        }
        $cle = 'depot-offre:' . sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($cle, self::MAX_PAR_JOUR)) {
            return $this->vue($ancien, [], ['ok' => false, 'message' => 'Vous avez déjà déposé 5 offres aujourd\'hui. Revenez demain.'], 429);
        }
        $r = DepotOffre::deposer($request->all(), (string) $request->ip());
        if ($r['ok']) {
            RateLimiter::hit($cle, 86400);
            $r['lien'] = url('/recruteur/' . $r['jeton']);
            unset($r['jeton']);
            Cache::put($meme, Crypt::encryptString((string) json_encode($r)), 120);
        }

        return $this->vue($r['ok'] ? [] : $ancien, $r['erreurs'] ?? [], $r, $r['ok'] ? 200 : 422);
    }

    /** Annonce collée : champs lus et points manquants. Rien n'est enregistré, aucun appel extérieur. */
    public function analyser(Request $request)
    {
        $connu = array_map(fn ($v) => mb_substr((string) $v, 0, 600), array_filter((array) $request->input('connu', []), 'is_scalar'));
        $texte = $request->input('texte', '');
        $r = \App\Services\Opportunites\Relation\AnalyseAnnonce::lire(is_string($texte) ? $texte : '', $connu);
        unset($r['doublon']['id']);

        return response()->json($r)->header('Cache-Control', 'no-store');
    }

    /** Annonce en PDF, Word, texte ou photo : le texte seul est rendu, le fichier n'est pas gardé (D-096). Sans compte, donc sans IA. */
    public function fichier(Request $request)
    {
        $f = $request->file('file');
        $r = \App\Support\Letter\CvFileText::extract(is_array($f) ? null : $f, false);

        return response()->json($r, $r['success'] ? 200 : 422)->header('Cache-Control', 'no-store');
    }

    public function recruteur(string $jeton)
    {
        $depot = DepotOffre::parJeton($jeton);
        if (! $depot) {
            return response()->view('opportunites.recruteur', ['depot' => null, 'tableau' => null, 'jeton' => ''], 404)->header('X-Robots-Tag', 'noindex');
        }

        return response()->view('opportunites.recruteur', ['depot' => $depot, 'tableau' => DepotOffre::tableau($depot), 'jeton' => $jeton])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function demander(Request $request, string $jeton)
    {
        $depot = DepotOffre::parJeton($jeton);
        if (! $depot) {
            abort(404);
        }
        $ok = DepotOffre::demander($depot, (string) $request->input('ref', ''));

        return redirect('/recruteur/' . $jeton)->with('status', $ok ? 'Demande envoyée : le candidat choisira d\'accepter ou non. Ses coordonnées apparaîtront ici s\'il accepte.'
            : 'Ce profil n\'est plus disponible.');
    }

    /** Poste pourvu : l'offre quitte la recherche et sa page publique disparaît (D-126). */
    public function retirer(string $jeton)
    {
        $depot = DepotOffre::parJeton($jeton);
        abort_if(! $depot, 404);
        $ok = \App\Services\Seo\OffrePublique::retirer($depot);

        return redirect('/recruteur/' . $jeton)->with('status', $ok ? 'Votre offre est retirée. Les candidats ne la voient plus.' : 'Cette offre n\'était déjà plus en ligne.');
    }

    private function vue(array $ancien, array $erreurs, ?array $resultat, int $code = 200)
    {
        return response()->view('opportunites.publier', ['pays' => self::pays(), 'erreurs' => $erreurs, 'ancien' => $ancien, 'resultat' => $resultat], $code)
            ->header('X-Robots-Tag', 'noindex');
    }

    /** @return array<string,string> */
    public static function pays(): array
    {
        $l = JobSearchEngine::COUNTRIES;
        foreach (JobSearchEngine::world() as $code => $n) {
            $l[$code] ??= $n[0];
        }
        unset($l[JobSearchEngine::ALL]);

        return $l;
    }
}
