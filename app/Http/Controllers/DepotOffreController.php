<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Jobs\JobSearchEngine;
use App\Services\Opportunites\Relation\DepotOffre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Recruteurs, sans compte (§ 12.2, § 12.4) :
 *  GET  /publier-une-offre                  formulaire (jeton CSRF, champ piège anti-robot)
 *  POST /publier-une-offre                  dépôt : 5 par adresse IP et par jour ; pipeline complet (anti-arnaque compris)
 *  GET  /recruteur/{jeton}                  lien privé : profils qui correspondent, fiches anonymes, demandes de mise en relation
 *  POST /recruteur/{jeton}/relation         demander une mise en relation avec une fiche anonyme
 */
final class DepotOffreController extends Controller
{
    public const MAX_PAR_JOUR = 5;

    public function formulaire()
    {
        return response()->view('opportunites.publier', ['pays' => self::pays(), 'erreurs' => [], 'ancien' => [], 'resultat' => null])
            ->header('X-Robots-Tag', 'noindex');
    }

    public function deposer(Request $request)
    {
        $ancien = $request->only(['poste', 'employeur', 'pays', 'ville', 'service', 'description', 'contact_email', 'contact_tel', 'date_limite']);
        if (trim((string) $request->input('site_web', '')) !== '') {   // champ piège : un robot le remplit, un humain ne le voit pas
            return redirect('/publier-une-offre');
        }
        if (! DepotOffre::pret()) {
            return $this->vue($ancien, [], ['ok' => false, 'message' => 'Le dépôt d\'offres sera disponible dans quelques instants.']);
        }
        $cle = 'depot-offre:' . sha1((string) $request->ip());
        if (RateLimiter::tooManyAttempts($cle, self::MAX_PAR_JOUR)) {
            return $this->vue($ancien, [], ['ok' => false, 'message' => 'Tu as déjà déposé 5 offres aujourd\'hui. Reviens demain.'], 429);
        }
        $r = DepotOffre::deposer($request->all(), (string) $request->ip());
        if ($r['ok']) {
            RateLimiter::hit($cle, 86400);
            $r['lien'] = url('/recruteur/' . $r['jeton']);
            unset($r['jeton']);
        }

        return $this->vue($r['ok'] ? [] : $ancien, $r['erreurs'] ?? [], $r, $r['ok'] ? 200 : 422);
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

    private function vue(array $ancien, array $erreurs, ?array $resultat, int $code = 200)
    {
        return response()->view('opportunites.publier', ['pays' => self::pays(), 'erreurs' => $erreurs, 'ancien' => $ancien, 'resultat' => $resultat], $code)
            ->header('X-Robots-Tag', 'noindex');
    }

    /** @return array<string,string> */
    private static function pays(): array
    {
        $l = JobSearchEngine::COUNTRIES;
        foreach (JobSearchEngine::world() as $code => $n) {
            $l[$code] ??= $n[0];
        }
        unset($l[JobSearchEngine::ALL]);

        return $l;
    }
}
