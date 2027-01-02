<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use App\Models\Collaborateur;
use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PortfolioController extends Controller
{
    use BuildsShell;

    private const JSON_FIELDS = ['competences', 'langues', 'pourquoi_moi', 'formations', 'experiences', 'projets', 'services', 'formations_proposees', 'temoignages', 'faq'];

    public function index(Request $request, ?int $id = null)
    {
        $user = $request->user();
        $shell = $this->shell($user);
        $plan = $shell['planInfo'];

        if ($plan->expired) {
            return redirect('/utilisateur/abonnement?expired=1');
        }

        $portfolioId = $id ?? (int) $request->query('portfolio_id', 0);

        $list = DB::table('portfolios as p')->leftJoin('templates as t', 't.id', '=', 'p.template_id')
            ->where('p.user_id', $user->id)->orderByDesc('p.updated_at')
            ->get(['p.id', 'p.slug', 'p.prenom', 'p.nom', 'p.titre', 'p.est_publie', 'p.updated_at', 'p.created_at', 'p.template_id', 'p.photo_path', 'p.nb_modifications', 't.nom as template_nom',
                \Illuminate\Support\Facades\Schema::hasColumn('portfolios', 'doc_name') ? 'p.doc_name' : DB::raw('NULL as doc_name'),
                DB::raw("(SELECT statut FROM paiement WHERE portfolio_id = p.id AND statut = 'success' LIMIT 1) AS paiement_statut")])
            ->map(fn ($r) => (array) $r)->all();

        $shared = DB::table('collaborateurs as col')
            ->join('portfolios as p', 'p.id', '=', 'col.item_id')
            ->join('users as u', 'u.id', '=', 'col.owner_id')
            ->where(['col.item_type' => 'portfolio', 'col.user_id' => $user->id])->orderByDesc('col.created_at')
            ->get(['p.id', 'p.slug', 'p.prenom', 'p.nom', 'p.titre', 'p.est_publie', 'p.updated_at', 'p.photo_path', 'col.access_level', 'col.nb_modifications as collab_nb_modifications', 'u.fullname as owner_fullname'])
            ->map(fn ($r) => (array) $r)->all();

        $templates = DB::table('templates as t')->leftJoin('abonnements as a', 'a.id', '=', 't.abonnement_id')
            ->where('t.is_active', 1)->orderBy('a.prix')->orderBy('t.nom')
            ->get(['t.id', 't.nom', 't.file_path', 't.abonnement_id', 'a.nom as abonnement_nom', DB::raw('COALESCE(a.prix,0) as abonnement_prix')])
            ->map(fn ($r) => (array) $r)->all();

        $userTemplateIds = [];
        $mackTemplateId = 0;
        foreach ($templates as $tpl) {
            if ($tpl['abonnement_id'] === null || (float) $tpl['abonnement_prix'] <= $plan->price) {
                $userTemplateIds[] = (int) $tpl['id'];
            }
            if ($mackTemplateId === 0 && stripos((string) $tpl['file_path'], 'mack.php') !== false) {
                $mackTemplateId = (int) $tpl['id'];
            }
        }

        // ── Portfolio édité (propriétaire ou collaborateur)
        $portfolio = null;
        $access = 'owner';
        $collabEditor = false;
        $collabMods = 0;
        if ($portfolioId > 0) {
            $row = Portfolio::where(['id' => $portfolioId, 'user_id' => $user->id])->first();
            if (! $row) {
                $collab = Collaborateur::where(['item_type' => 'portfolio', 'item_id' => $portfolioId, 'user_id' => $user->id])->first();
                if (! $collab) {
                    return redirect('/utilisateur/portfolios');
                }
                $row = Portfolio::find($portfolioId);
                $access = $collab->access_level;
                $collabEditor = $access === 'edit';
                $collabMods = (int) $collab->nb_modifications;
            }
            $portfolio = $row?->getAttributes();
            foreach (self::JSON_FIELDS as $f) {
                if (isset($portfolio[$f]) && is_string($portfolio[$f])) {
                    $portfolio[$f] = json_decode($portfolio[$f], true) ?: [];
                }
            }
        }

        $limit = $plan->portfolioModificationLimit;
        $done = $portfolio ? ($collabEditor ? $collabMods : (int) ($portfolio['nb_modifications'] ?? 0)) : 0;
        $limitReached = $limit > 0 && $portfolio && $done >= $limit;
        $nbPortfolios = count($list);
        // D-074 : au-delà de la formule, le formulaire reste ouvert et le portfolio est un brouillon privé.
        $brouillon = $access === 'owner' && (int) ($portfolio['est_publie'] ?? 0) !== 1 && \App\Services\Billing\Brouillons::horsFormule($user, 'portfolio', $portfolioId);
        $creationLimitReached = $portfolioId === 0 && \App\Services\Billing\Brouillons::plein($user, 'portfolio');
        $readOnly = $access === 'view';

        $pf = $portfolio ?: [];
        $h = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $j = fn ($k) => $this->jsonForScript($pf[$k] ?? []);

        return response()->view('user.portfolio-editor', ['nb_tentatives_modification' => $limit] + $shell + [
            'portfolioId' => $portfolioId, 'portfolio' => $portfolio,
            'userPortfolioList' => $list, 'sharedPfList' => $shared,
            'nb_portfolios' => $nbPortfolios, 'nb_portfolios_total' => $nbPortfolios + count($shared),
            'templates' => $templates, 'userTemplateIds' => $userTemplateIds, 'mackTemplateId' => $mackTemplateId,
            'premium_plan_id' => $plan->isPremium ? $plan->planId : DB::table('abonnements')->orderByDesc('prix')->value('id'),
            'modif_limit_reached_pf' => $limitReached,
            'modifs_restantes_pf' => $limit > 0 && $portfolio ? max(0, $limit - $done) : -1,
            'pfIsReadOnly' => $readOnly, 'pfCreationLimitReached' => $creationLimitReached, 'pfBrouillon' => $brouillon, 'bpCompris' => \App\Services\Billing\Brouillons::compris($user, 'portfolio'),
            'pfFormFrozen' => $readOnly || $creationLimitReached || ($portfolioId > 0 && $limitReached),
            'pfAccessLevel' => $access,
            'pfSlug' => $h($pf['slug'] ?? ''), 'pfPrenom' => $h($pf['prenom'] ?? ''), 'pfNom' => $h($pf['nom'] ?? ''),
            'pfTitre' => $h($pf['titre'] ?? ''), 'pfLocalisation' => $h($pf['localisation'] ?? ''), 'pfBio' => $h($pf['bio'] ?? ''),
            'pfEmail' => $h(\App\Support\Visiteur::emailPublic($pf['email'] ?? $user->email)), 'pfWhatsapp' => $h($pf['whatsapp'] ?? ''), 'pfTelephone' => $h($pf['telephone'] ?? ''),
            'pfFacebook' => $h($pf['facebook'] ?? ''), 'pfInstagram' => $h($pf['instagram'] ?? ''), 'pfLinkedin' => $h($pf['linkedin'] ?? ''),
            'pfNbProjets' => $h($pf['nb_projets'] ?? ''), 'pfNbClients' => $h($pf['nb_clients'] ?? ''), 'pfNbAnnees' => $h($pf['nb_annees'] ?? ''),
            'pfStatCustom' => $h($pf['stat_custom'] ?? ''), 'pfTemplateId' => (int) ($pf['template_id'] ?? 0),
            'pfCurrentTemplateId' => (int) ($pf['template_id'] ?? 0),
            'pfIsPublished' => (int) ($pf['est_publie'] ?? 0) === 1,
            'pfPhotoUrl' => ! empty($pf['photo_path']) ? '/' . ltrim($pf['photo_path'], '/') : '',
            'pfCompetences' => $j('competences'), 'pfLangues' => $j('langues'), 'pfPourquoiMoi' => $j('pourquoi_moi'),
            'pfFormations' => $j('formations'), 'pfExperiences' => $j('experiences'), 'pfProjets' => $j('projets'),
            'pfServices' => $j('services'), 'pfFormationsProposees' => $j('formations_proposees'),
            'pfTemoignages' => $j('temoignages'), 'pfFaq' => $j('faq'),
            'pfSectionTitlesJson' => $this->jsonForScript($portfolio ? pfLoadSectionTitles($pf) : [], true),
            'pfSectionOrderJson' => $this->jsonForScript($portfolio ? array_values(pfLoadSectionOrder($pf)) : []),
        ]);
    }
}
