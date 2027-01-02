<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\DoubleAdmin;
use App\Support\OtpInput;
use App\Support\RedirectionApresConnexion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Écran de la deuxième vérification (D-188) : entrer, activer, gérer ses appareils. Réservé aux administrateurs. */
class DoubleAdminController extends Controller
{
    private function moi(Request $r): \App\Models\User
    {
        abort_unless($r->user()?->isAdmin() === true, 404);

        return $r->user();
    }

    public function page(Request $r)
    {
        $u = $this->moi($r);
        abort_unless(DoubleAdmin::table(), 404);
        $active = DoubleAdmin::active($u);
        $ouverte = $active && DoubleAdmin::quand($r, $u) > 0;
        $cadre = $r->boolean('cadre');

        return view('auth.double-admin', ['active' => $active, 'gestion' => $ouverte && ! $cadre && ! $r->boolean('confirmer'), 'cadre' => $cadre, 'cles' => DoubleAdmin::cles($u), 'secours' => DoubleAdmin::secoursRestants($u),
            'email' => OtpInput::maskEmail((string) $u->email), 'suite' => route('admin.dashboard')]);
    }

    private function non(string $message, int $code = 422): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $code);
    }

    private function oui(Request $r, array $plus = []): JsonResponse
    {
        return response()->json($plus + ['success' => true, 'suite' => RedirectionApresConnexion::pour($r, $r->user())]);
    }

    private function gerer(Request $r): \App\Models\User
    {
        $u = $this->moi($r);
        abort_unless(DoubleAdmin::active($u) && DoubleAdmin::recente($r, $u), response()->json(['success' => false, 'double' => 'geste', 'message' => 'Confirmez que c’est bien vous, puis recommencez.'], 423));

        return $u;
    }

    public function envoyer(Request $r): JsonResponse
    {
        $e = DoubleAdmin::envoyerCode($r, $this->moi($r));

        return $e === '' ? response()->json(['success' => true, 'message' => 'Code envoyé. Regardez aussi les courriers indésirables.']) : $this->non($e, 429);
    }

    public function entrer(Request $r): JsonResponse
    {
        $u = $this->moi($r);
        if (DoubleAdmin::essaisEpuises($u) && $r->input('moyen') !== 'cle') {   // une signature ne se devine pas : l'appareil du titulaire passe toujours
            return $this->non('Trop d’essais. Attendez trente minutes, puis recommencez.', 429);
        }
        $premiere = ! DoubleAdmin::active($u);
        $texte = static fn (string $k): string => is_string($v = $r->input($k)) ? trim($v) : '';
        [$ok, $message] = match ($texte('moyen')) {
            'cle' => [DoubleAdmin::verifierCle($r, $u, (array) $r->input('reponse')), 'Cet appareil n’a pas été reconnu. Essayez un autre moyen.'],
            'secours' => [DoubleAdmin::verifierSecours($r, $u, $texte('code')), 'Code de secours inconnu ou déjà utilisé.'],
            'code' => [DoubleAdmin::verifierCode($r, $u, (string) preg_replace('/\D/', '', $texte('code'))), 'Code faux ou expiré.'],
            default => [false, 'Choisissez un moyen.'],
        };

        return $ok ? ($premiere ? response()->json(['success' => true, 'suite' => '/admin-verification?bienvenue=1']) : $this->oui($r)) : $this->non($message);
    }

    public function defi(Request $r): JsonResponse
    {
        $ajouter = $r->boolean('ajouter');
        $u = $ajouter ? $this->gerer($r) : $this->moi($r);

        return response()->json(['success' => true, 'options' => DoubleAdmin::defi($r, $u, $ajouter)]);
    }

    public function ajouter(Request $r): JsonResponse
    {
        $u = $this->gerer($r);

        return DoubleAdmin::ajouterCle($r, $u, (array) $r->input('reponse'), is_string($n = $r->input('nom')) ? $n : '') ? response()->json(['success' => true]) : $this->non('Cet appareil n’a pas pu être ajouté. Recommencez.');
    }

    public function retirer(Request $r): JsonResponse
    {
        return DoubleAdmin::retirerCle($this->gerer($r), (int) $r->input('id')) ? response()->json(['success' => true]) : $this->non('Appareil introuvable.', 404);
    }

    public function secours(Request $r): JsonResponse
    {
        return response()->json(['success' => true, 'codes' => DoubleAdmin::nouveauxSecours($this->gerer($r))]);
    }

    public function plusTard(Request $r): JsonResponse
    {
        if (DoubleAdmin::active($this->moi($r))) {
            return $this->non('La deuxième vérification est déjà activée.');
        }
        $r->session()->put('double_plus_tard', true);

        return $this->oui($r);
    }
}
