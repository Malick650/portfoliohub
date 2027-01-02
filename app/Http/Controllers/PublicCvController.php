<?php

namespace App\Http\Controllers;

use App\Models\Cv;
use App\Services\Portfolio\TemplateResolver;
use App\Services\VisitTracker;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicCvController extends Controller
{
    private const JSON_FIELDS = ['competences', 'langues', 'formations', 'experiences', 'projets', 'certifications', 'centres_interet', 'references_pro'];

    public function show(Request $request, string $slug, VisitTracker $tracker)
    {
        $row = DB::table('cv as c')
            // D-036 : la page publique affiche le modèle PAYÉ (modele_paye_id) ; un autre modèle essayé dans l'éditeur se paie au téléchargement.
            // NULL (CV d'avant le lot B, ou formule payante) = modèle actuel.
            ->join('cv_templates as t', 't.id', '=', DB::raw('COALESCE(c.modele_paye_id, c.template_id)'))
            ->join('users as u', 'u.id', '=', 'c.user_id')
            ->where('c.slug', $slug)
            ->first(['c.id', 't.file_path as template_file', 't.slug as template_slug', 't.nom as template_nom', 'u.fullname as owner_name', 'u.avatar_url as owner_avatar']);

        abort_if(! $row, 404);

        $cv = Cv::findOrFail($row->id);
        $viewer = $request->user();
        $isOwner = $viewer && (int) $viewer->id === (int) $cv->user_id;
        $isAdminViewer = \App\Support\Admin\Droits::peut('portfolios', $viewer);   // D-108
        $isAdminDisabled = (int) $cv->desactive_admin === 1;
        $isPaid = (int) $cv->est_publie === 1;

        if ($isAdminDisabled && ! $isAdminViewer) {
            return response()->view('portfolio.unavailable', ['reason' => 'admin', 'label' => 'CV'], 403);
        }

        // D-074 : un CV non publié n'est visible que par son auteur, les personnes avec qui il l'a partagé et l'administration.
        if (! $isPaid && ! $isOwner && ! $isAdminViewer
            && ! ($viewer && \App\Models\Collaborateur::where(['item_type' => 'cv', 'item_id' => $cv->id, 'user_id' => $viewer->id])->exists())) {
            return response()->view('portfolio.unavailable', ['reason' => 'unpaid', 'label' => 'CV'], 403);
        }

        $affiche = \App\Services\Portfolio\VersionPayee::affichee($cv);   // D-150 : version actuelle, ou dernière version autorisée
        $modele = (int) ($affiche['modele_paye_id'] ?? 0);
        if ($modele > 0 && $modele !== (int) $cv->modele_paye_id && ($t = DB::table('cv_templates')->where('id', $modele)->first(['file_path', 'slug', 'nom']))) {
            [$row->template_file, $row->template_slug, $row->template_nom] = [$t->file_path, $t->slug, $t->nom];
        }

        $templateView = TemplateResolver::cvView($row->template_file, $row->template_slug);
        abort_if($templateView === null, 404);

        if (! $isAdminViewer && ! $request->headers->has('X-PH-Live') && ! $request->has('direct')) {   // direct : même visiteur, page remplacée (D-120)
            $tracker->trackCv($request, $cv, (bool) $isOwner);
        }

        $cvRow = array_merge($affiche, (array) $row);
        foreach (self::JSON_FIELDS as $f) {
            if (isset($cvRow[$f]) && is_string($cvRow[$f])) {
                $cvRow[$f] = json_decode($cvRow[$f], true) ?: [];
            }
        }

        $cvRow = \App\Support\LienSur::nettoyer($cvRow);   // données enregistrées avant D-067

        // Filigrane « BROUILLON » tant que le CV n'est pas publié (payé).
        $wmDataUri = $isPaid ? '' : \App\Support\Filigrane::image();

        $photo = ! empty($cvRow['photo_path']) ? url('/' . ltrim($cvRow['photo_path'], '/')) : '';

        return response()->view('cv.public', [
            'cvRow' => $cvRow,
            'templateView' => $templateView,
            'slug' => $slug,
            'isOwner' => (bool) $isOwner,
            'isPaid' => $isPaid,
            'isAdminViewer' => $isAdminViewer,
            'isAdminDisabled' => $isAdminDisabled,
            'autoPrint' => $request->query('print') === '1' && $isPaid,
            'appDisplayName' => Setting::platformName(),
            'appTagline' => trim((string) Setting::value('app_tagline', (string) config('portfoliohub.tagline'))),
            'metaTitle' => e(trim(($cvRow['prenom'] ?? '') . ' ' . ($cvRow['nom'] ?? '')) . ' – CV en ligne'),
            'metaDescription' => e(mb_substr((string) ($cvRow['profil_resume'] ?? ($cvRow['titre_poste'] ?? 'Consultez mon CV en ligne')), 0, 160)),
            'metaUrl' => e(url('/cv/' . $slug)),
            'cvPhotoFull' => $photo,
            'wmDataUri' => $wmDataUri,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
