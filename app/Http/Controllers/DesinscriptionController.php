<?php

namespace App\Http\Controllers;

use App\Services\Courriel;
use App\Support\Ui\NotifPrefs;
use Illuminate\Http\Request;

/** Arrêter (ou reprendre) un type d'e-mail depuis le lien reçu, sans se connecter. Un simple affichage ne change rien : les robots ouvrent les liens. */
class DesinscriptionController extends Controller
{
    public function page(Request $request, string $jeton)
    {
        $j = Courriel::lireJeton($jeton);
        $fait = null;
        if ($j !== null && $request->isMethod('POST')) {
            $fait = $request->input('choix') === 'reprendre' ? 'repris' : 'arrete';
            NotifPrefs::changer($j[0], Courriel::TYPES[$j[1]][0], $fait === 'repris');
        }

        return response()->view('public.desinscription', ['quoi' => $j ? Courriel::TYPES[$j[1]][1] : null, 'fait' => $fait], $j ? 200 : 404)
            ->withHeaders(['X-Robots-Tag' => 'noindex', 'Cache-Control' => 'private, no-store']);
    }
}
