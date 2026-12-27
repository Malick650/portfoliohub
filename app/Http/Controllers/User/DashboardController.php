<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use BuildsShell;

    public function __invoke(Request $request)
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');   // un administrateur a son propre tableau de bord
        }
        $shell = $this->shell($user);

        if ($shell['planInfo']->expired) {
            return redirect('/utilisateur/abonnement?expired=1');
        }

        $portfolios = DB::table('portfolios as p')->leftJoin('templates as t', 't.id', '=', 'p.template_id')
            ->where('p.user_id', $user->id)->orderByDesc('p.created_at')
            ->get(['p.id', 'p.slug', 'p.prenom', 'p.nom', 'p.titre', 'p.localisation', 'p.photo_path', 'p.est_publie', 'p.created_at', 'p.updated_at', 't.nom as template_nom',
                DB::raw('COALESCE((SELECT COUNT(*) FROM portfolio_visites v WHERE v.portfolio_id = p.id), 0) AS nb_visites'),
                DB::raw('(SELECT statut FROM paiement WHERE portfolio_id = p.id ORDER BY created_at DESC LIMIT 1) AS paiement_statut')])
            ->map(fn ($r) => (array) $r)->all();

        $cvList = DB::table('cv')->where('user_id', $user->id)->orderByDesc('updated_at')
            ->get(['id', 'slug', 'prenom', 'nom', 'doc_name', 'titre_poste', 'photo_path', 'est_publie', 'created_at', 'updated_at'])->map(fn ($r) => (array) $r)->all();

        $lettres = DB::table('lettres')->where('user_id', $user->id)->orderByDesc('updated_at')->limit(8)
            ->get(['id', 'doc_name', 'updated_at'])->map(fn ($r) => (array) $r)->all();

        $nbLettres = DB::table('lettres')->where('user_id', $user->id)->count();   // total réel ($lettres est limité à 8)

        $sharedPf = DB::table('collaborateurs')->where(['item_type' => 'portfolio', 'user_id' => $user->id])->count();
        $sharedCv = DB::table('collaborateurs')->where(['item_type' => 'cv', 'user_id' => $user->id])->count();

        $totalVues = DB::table('portfolio_visites as v')->join('portfolios as p', 'p.id', '=', 'v.portfolio_id')->where('p.user_id', $user->id)->count();
        $totalCvVues = DB::table('cv_visites as v')->join('cv as c', 'c.id', '=', 'v.cv_id')->where('c.user_id', $user->id)->count();
        $totalPays = (int) DB::table('portfolio_visites as v')->join('portfolios as p', 'p.id', '=', 'v.portfolio_id')
            ->where('p.user_id', $user->id)->whereNotNull('v.pays_code')->distinct()->count('v.pays_code');

        $acts = DB::table('portfolio_visites as v')->join('portfolios as p', 'p.id', '=', 'v.portfolio_id')->where('p.user_id', $user->id)
            ->orderByDesc(DB::raw('COALESCE(v.visited_at, v.visite_date)'))->limit(5)
            ->get(['v.pays_nom', 'v.ville', 'v.device_type', DB::raw('COALESCE(v.visited_at, v.visite_date) AS created_at'), 'p.slug', 'p.prenom', 'p.nom', DB::raw("'portfolio' AS source_type")])
            ->map(fn ($r) => (array) $r)->all();
        $cvActs = DB::table('cv_visites as v')->join('cv as c', 'c.id', '=', 'v.cv_id')->where('c.user_id', $user->id)
            ->orderByDesc('v.visited_at')->limit(5)
            ->get([DB::raw('NULL AS pays_nom'), DB::raw('NULL AS ville'), DB::raw("'desktop' AS device_type"), 'v.visited_at as created_at', 'c.slug', 'c.prenom', 'c.nom', DB::raw("'cv' AS source_type")])
            ->map(fn ($r) => (array) $r)->all();
        $activites = array_merge($acts, $cvActs);
        usort($activites, fn ($a, $b) => strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0'));
        $activites = array_slice($activites, 0, 5);

        $nbPortfolios = count($portfolios);
        $nbPayes = count(array_filter($portfolios, fn ($p) => ($p['paiement_statut'] ?? null) === 'success'));

        return response()->view('user.dashboard', $shell + [
            'user_initials' => $shell['initials'],
            'plan_end_date' => $user->plan_end_date?->toDateTimeString(),
            'can_create_cv' => $shell['planInfo']->isPremium,
            'premium_plan_id' => DB::table('abonnements')->orderByDesc('prix')->value('id'),
            'portfolios' => $portfolios, 'cvList' => $cvList, 'lettres' => $lettres,
            'nb_portfolios' => $nbPortfolios, 'nb_portfolios_partages' => $sharedPf, 'nb_portfolios_total' => $nbPortfolios + $sharedPf,
            'nb_cvs' => count($cvList), 'nb_cvs_partages' => $sharedCv, 'nb_cvs_total' => count($cvList) + $sharedCv,
            'nb_lettres_total' => $nbLettres,
            'total_vues' => $totalVues, 'total_cv_vues' => $totalCvVues, 'total_pays' => $totalPays,
            'activites' => $activites, 'nb_payes' => $nbPayes,
            'pct_payes' => $nbPortfolios > 0 ? round($nbPayes / $nbPortfolios * 100) : 0,
        ]);
    }
}
