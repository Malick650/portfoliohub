<?php

namespace App\Http\Controllers;

use App\Models\Collaborateur;
use App\Models\Portfolio;
use App\Services\Portfolio\PortfolioRenderer;
use App\Services\VisitTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicPortfolioController extends Controller
{
    public function show(Request $request, string $slug, PortfolioRenderer $renderer, VisitTracker $tracker)
    {
        $joined = DB::table('portfolios as p')
            ->join('templates as t', 't.id', '=', 'p.template_id')
            ->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.slug', $slug)
            ->first([
                'p.id', 't.nom as template_nom', 't.file_path as template_file', 'u.fullname as user_name',
                'u.email as user_email', 'u.avatar_url as user_avatar', 'u.plan as user_plan', 'u.plan_end_date as user_plan_end_date',
            ]);

        abort_if(! $joined, 404);

        $portfolio = Portfolio::findOrFail($joined->id);
        $viewer = $request->user();

        $isOwner = $viewer && (int) $viewer->id === (int) $portfolio->user_id;
        $isAdminViewer = \App\Support\Admin\Droits::peut('portfolios', $viewer);   // D-108
        $isCollaborator = ! $isOwner && $viewer && Collaborateur::where([
            'item_type' => 'portfolio', 'item_id' => $portfolio->id, 'user_id' => $viewer->id,
        ])->exists();
        $hasFullAccess = $isOwner || $isCollaborator || $isAdminViewer;
        $isPublic = (int) $portfolio->est_publie === 1;

        if ((int) $portfolio->desactive_admin === 1 && ! $isAdminViewer) {
            return response()->view('portfolio.unavailable', ['reason' => 'admin', 'label' => 'Portfolio'], 403);
        }

        if (! $isPublic && ! $hasFullAccess) {
            return response()->view('portfolio.unavailable', ['reason' => 'unpaid', 'label' => 'Portfolio'], 403);
        }

        // Pas de comptage pour les admins, ni pour l'aperçu « live » de l'éditeur.
        if (! $isAdminViewer && ! $request->headers->has('X-PH-Live') && ! $request->has('direct')) {   // direct : même visiteur, page remplacée (D-120)
            $tracker->track($request, $portfolio, (bool) $isOwner);
        }

        $html = $renderer->render($portfolio, (array) $joined, (bool) $isOwner, $isPublic);

        if (! $isPublic) {
            $html = \App\Support\Filigrane::poser($html);   // D-149 : brouillon privé
        }

        $banner = '';
        if ($isOwner && ! $isPublic) {
            $banner = $this->banner('linear-gradient(135deg,#1a1a2c,#2d2b52)',
                '&#128065; Aperçu privé — ce portfolio n’est pas encore publié.',
                [['Publier', route('dashboard'), 'linear-gradient(135deg,#f59e0b,#dc2626)']]);
        }
        if ($isAdminViewer && (int) $portfolio->desactive_admin === 1) {
            $banner = $this->banner('#7f1d1d', '&#9940; Portfolio désactivé par l’administration — visible uniquement par les administrateurs.');
        }
        if ($banner !== '') {
            $html = $renderer->injectBanner($html, $banner);
        }

        return response($html)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('X-Robots-Tag', $isPublic ? 'index, follow' : 'noindex, nofollow');
    }

    private function banner(string $background, string $text, array $links = []): string
    {
        $a = '';
        foreach ($links as [$label, $url, $bg]) {
            $a .= '<a href="' . e($url) . '" style="background:' . $bg . ';color:#fff;padding:7px 16px;border-radius:50px;font-weight:700;text-decoration:none">' . e($label) . '</a>';
        }

        return '<div id="ph-gate-bar" style="width:100%;box-sizing:border-box;background:' . $background
            . ';color:#fff;padding:12px 16px;display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;font:14px system-ui,sans-serif"><span>' . $text . '</span>' . $a . '</div>';
    }
}
