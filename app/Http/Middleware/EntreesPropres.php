<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Première barrière du serveur, avant tout contrôleur (D-067) : texte illisible (UTF-8 invalide), champs emboîtés à l'infini
 * ou par milliers. Un navigateur n'envoie jamais cela ; un outil d'attaque, si. Chaque contrôleur vérifie ensuite ses propres champs.
 */
class EntreesPropres
{
    private const PROFONDEUR = 12;

    private const CHAMPS = 20000;

    private int $n = 0;

    public function handle(Request $request, Closure $next): Response
    {
        $this->n = 0;
        // Caractère nul : retiré, pas refusé (un texte copié depuis un PDF peut en contenir un sans que la personne le voie).
        foreach (array_filter([$request->query, $request->request, $request->isJson() ? $request->json() : null]) as $sac) {
            $tout = $sac->all();
            $vu = false;
            array_walk_recursive($tout, function (&$v) use (&$vu) {
                if (is_string($v) && str_contains($v, "\0")) {
                    $v = str_replace("\0", '', $v);
                    $vu = true;
                }
            });
            if ($vu) {
                $sac->replace($tout);
            }
        }
        $propre = $this->verifier($request->query->all(), 0) && $this->verifier($request->request->all(), 0);
        if ($propre && $request->isJson()) {
            $brut = $request->getContent();
            $propre = $brut === '' || (mb_check_encoding($brut, 'UTF-8') && $this->verifier($request->json()->all(), 0));
        }
        if (! $propre || ! $this->nombres($request)) {
            \App\Services\JournalSecurite::noter('entree_invalide', 2, 'données illisibles ou démesurées');

            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['success' => false, 'message' => 'Données non valides : rechargez la page puis réessayez.'], 422)
                : response('Données non valides.', 422)->header('Content-Type', 'text/plain; charset=utf-8');
        }

        return $next($request);
    }

    /**
     * Numéros et montants : PHP transforme une liste ou « vrai » en 1, et un texte en 0. Sans ce contrôle, supprimer « [x] » supprimait le compte n° 1.
     * Partout : jamais une liste ni vrai / faux. Administration : un nombre, et rien d'autre.
     */
    private function nombres(Request $request): bool
    {
        if ($request->isMethodSafe()) {
            return true;
        }
        $admin = $request->is('api/admin/*', 'admin/*');
        foreach ($request->all() as $k => $v) {
            if ($v === null || ! preg_match('/^(id|[a-z_]*_id|montant|amount|prix|prix_[a-z_]+|duree_jours|nombre_[a-z_]+|nb_tentatives_[a-z_]+)$/', (string) $k)) {
                continue;
            }
            if (is_array($v) || is_bool($v)) {
                return false;
            }
            if ($admin && preg_match('/^(id|(user|plan|abonnement|template|broadcast|cv|portfolio)_id|montant|prix.*|duree_jours|nombre_.*|nb_tentatives_.*)$/', (string) $k) && ! in_array(trim((string) $v), ['', 'null'], true)
                && (! preg_match('/^\s*-?\d{1,10}([.,]\d{1,2})?\s*$/', (string) $v) || (str_starts_with((string) $k, 'prix') && (float) $v < 0))) {
                return false;
            }
        }

        return true;
    }

    private function verifier(mixed $v, int $profondeur): bool
    {
        if (is_string($v)) {
            return mb_check_encoding($v, 'UTF-8');
        }
        if (! is_array($v)) {
            return true;
        }
        if ($profondeur >= self::PROFONDEUR) {
            return false;
        }
        foreach ($v as $k => $x) {
            if (++$this->n > self::CHAMPS || (is_string($k) && ! $this->verifier($k, 0)) || ! $this->verifier($x, $profondeur + 1)) {
                return false;
            }
        }

        return true;
    }
}
