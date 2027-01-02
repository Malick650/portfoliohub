<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use App\Models\Collaborateur;
use App\Models\Cv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CvController extends Controller
{
    use BuildsShell;

    private const JSON_FIELDS = ['competences', 'langues', 'formations', 'experiences', 'projets', 'certifications', 'centres_interet', 'references_pro'];

    public function index(Request $request, ?int $id = null)
    {
        $user = $request->user();
        $shell = $this->shell($user);
        $plan = $shell['planInfo'];
        $cvId = $id ?? (int) $request->query('cv_id', 0);

        $list = DB::table('cv')->where('user_id', $user->id)->orderByDesc('updated_at')
            ->get(['id', 'slug', 'doc_name', 'prenom', 'nom', 'titre_poste', 'est_publie', 'photo_path', 'updated_at', 'created_at', 'nb_modifications', 'template_id'])
            ->map(fn ($r) => (array) $r)->all();

        $shared = DB::table('collaborateurs as col')->join('cv as c', 'c.id', '=', 'col.item_id')->join('users as u', 'u.id', '=', 'col.owner_id')
            ->where(['col.item_type' => 'cv', 'col.user_id' => $user->id])->orderByDesc('col.created_at')
            ->get(['c.id', 'c.slug', 'c.doc_name', 'c.prenom', 'c.nom', 'c.titre_poste', 'c.est_publie', 'c.photo_path', 'c.updated_at', 'col.access_level', 'col.nb_modifications as collab_nb_modifications', 'u.fullname as owner_fullname'])
            ->map(fn ($r) => (array) $r)->all();

        $templates = DB::table('cv_templates as t')->leftJoin('abonnements as a', 'a.id', '=', 't.abonnement_id')
            ->where('t.is_active', 1)->orderBy('a.prix')->orderBy('t.nom')
            ->get(['t.id', 't.nom', 't.slug', 't.description', 't.file_path', 't.abonnement_id', DB::raw("COALESCE(a.nom,'') AS abonnement_nom"), DB::raw('COALESCE(a.prix,0) AS abonnement_prix')])
            ->map(fn ($r) => (array) $r)->all();

        $allowed = [];
        $classique = 0;
        foreach ($templates as $t) {
            if ($t['abonnement_id'] === null || (float) $t['abonnement_prix'] <= $plan->price) {
                $allowed[] = (int) $t['id'];
            }
            if (! $classique && stripos((string) $t['file_path'], 'cvclassique.php') !== false) {
                $classique = (int) $t['id'];
            }
        }

        // Portfolios de l'utilisateur proposés comme source de données du CV
        $portfolios = DB::table('portfolios')->where('user_id', $user->id)->orderByDesc('updated_at')
            ->get(['id', 'slug', 'prenom', 'nom', 'titre', 'email', 'telephone', 'whatsapp', 'localisation', 'facebook', 'instagram', 'linkedin', 'competences', 'langues', 'formations', 'experiences', 'projets', 'bio', 'photo_path'])
            ->map(fn ($r) => (array) $r)->all();
        foreach ($portfolios as &$pfo) {
            foreach (['competences', 'langues', 'formations', 'experiences', 'projets'] as $f) {
                $d = is_string($pfo[$f] ?? null) ? json_decode($pfo[$f], true) : null;
                $pfo[$f] = is_array($d) ? pfWithoutSeparators($d) : [];
            }
            $pfo['photo_url'] = ! empty($pfo['photo_path']) ? '/' . ltrim($pfo['photo_path'], '/') : '';
            unset($pfo['photo_path']);
        }
        unset($pfo);

        $cv = null;
        $access = 'owner';
        $collabEditor = false;
        $collabMods = 0;
        if ($cvId > 0) {
            $row = Cv::where(['id' => $cvId, 'user_id' => $user->id])->first();
            if (! $row) {
                $collab = Collaborateur::where(['item_type' => 'cv', 'item_id' => $cvId, 'user_id' => $user->id])->first();
                if (! $collab) {
                    return redirect('/utilisateur/cv');
                }
                $row = Cv::find($cvId);
                $access = $collab->access_level;
                $collabEditor = $access === 'edit';
                $collabMods = (int) $collab->nb_modifications;
            }
            $cv = $row?->getAttributes();
            unset($cv['version_payee']);   // usage interne (D-150)
            foreach (self::JSON_FIELDS as $f) {
                if (isset($cv[$f]) && is_string($cv[$f])) {
                    $cv[$f] = json_decode($cv[$f], true) ?: [];
                }
            }
        }

        $limit = $plan->cvModificationLimit;
        $done = $cv ? ($collabEditor ? $collabMods : (int) ($cv['nb_modifications'] ?? 0)) : 0;
        $limitReached = $limit > 0 && $cv && $done >= $limit;
        $count = count($list);
        $brouillon = $access === 'owner' && (int) ($cv['est_publie'] ?? 0) !== 1 && \App\Services\Billing\Brouillons::horsFormule($user, 'cv', $cvId);   // D-074
        $readOnly = $access === 'view';

        $pf = $cv ?: [];
        $h = fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE;
        $j = fn ($k) => json_encode($pf[$k] ?? [], $flags) ?: '[]';

        $photoRel = '';
        if (! empty($pf['photo_path']) && is_file(public_path($pf['photo_path']))) {
            $photoRel = ltrim($pf['photo_path'], '/');
        }

        return response()->view('user.cv-editor', ['nb_tentatives_modification' => $limit] + $shell + [
            'user_initials' => $shell['initials'],
            'cvId' => $cvId, 'cv' => $cv, 'pf' => $pf,
            'userCvList' => $list, 'sharedCvList' => $shared, 'nb_cvs_total' => $count + count($shared),
            'cvTemplates' => $templates, 'userCvTemplateIds' => $allowed, 'classiqueTemplateId' => $classique,
            'userPortfolios' => $portfolios,
            'portfoliosJson' => json_encode($portfolios, $flags) ?: '[]',
            'premium_plan_id' => DB::table('abonnements')->orderByDesc('prix')->value('id'),
            'prix_creation_cv' => $plan->cvCreationPrice, 'devise_cv' => $plan->currency,
            'nombre_cv_max' => $plan->cvMax, 'cv_count' => $count, 'cv_limit_reached' => \App\Services\Billing\Brouillons::plein($user, 'cv'),
            'cvBrouillon' => $brouillon, 'bpCompris' => \App\Services\Billing\Brouillons::compris($user, 'cv'),
            'modif_limit_reached' => $limitReached, 'modifs_restantes' => $limit > 0 ? max(0, $limit - $done) : -1,
            // D-036 : le formulaire n'est plus jamais gelé par une limite (l'enregistrement est libre) ; seuls les partages en lecture seule le sont.
            'cvIsReadOnly' => $readOnly, 'cvFormFrozen' => $readOnly,
            'cvAccessLevel' => $access,
            'pfPrenom' => $h($pf['prenom'] ?? ''), 'pfNom' => $h($pf['nom'] ?? ''), 'pfTitre' => $h($pf['titre_poste'] ?? ''),
            'pfEmail' => $h(\App\Support\Visiteur::emailPublic($pf['email'] ?? $user->email)), 'pfTelephone' => $h($pf['telephone'] ?? ''), 'pfWhatsapp' => $h($pf['whatsapp'] ?? ''),
            'pfLocalisation' => $h($pf['localisation'] ?? ''), 'pfNationalite' => $h($pf['nationalite'] ?? ''),
            'pfSituationMatrimoniale' => $h($pf['situation_matrimoniale'] ?? ''), 'pfDdn' => $h($pf['date_naissance'] ?? ''),
            'pfLieuNaissance' => $h($pf['lieu_naissance'] ?? ''), 'pfProfil' => $h($pf['profil_resume'] ?? ''),
            'pfObjectif' => $h($pf['objectif_professionnel'] ?? ''), 'pfLinkedin' => $h($pf['linkedin'] ?? ''),
            'pfGithub' => $h($pf['github'] ?? ''), 'pfPortfolioUrl' => $h($pf['portfolio_url'] ?? ''),
            'pfTemplateId' => (int) ($pf['template_id'] ?? 0), 'pfSlug' => $h($pf['slug'] ?? ''),
            'pfPortfolioId' => (int) ($pf['portfolio_id'] ?? 0),
            'pfPhotoRelPath' => $photoRel, 'pfPhotoUrl' => $photoRel ? '/' . $photoRel : '',
            'pfEstPublie' => (int) ($pf['est_publie'] ?? 0),
            'pfCompetences' => $j('competences'), 'pfLangues' => $j('langues'), 'pfFormations' => $j('formations'),
            'pfExperiences' => $j('experiences'), 'pfProjets' => $j('projets'), 'pfCertifications' => $j('certifications'),
            'pfCentresInteret' => $j('centres_interet'), 'pfReferencesPro' => $j('references_pro'),
        ]);
    }
}
