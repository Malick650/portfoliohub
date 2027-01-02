<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiTextService;
use App\Services\Portfolio\CvAiService;
use App\Support\Cv\CvI18n;
use App\Support\Cv\CvStudioConfig;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Assistant IA de l'éditeur de CV : traduction et suggestions de texte (voir CvAiService pour les garde-fous).
 * Aucune écriture en base : le résultat est appliqué au formulaire par le navigateur.
 */
class CvAiController extends Controller
{
    /** POST /api/utilisateur/cv/ai/adapt  { offre_id, cv:{…charge utile de l'éditeur…} } : textes adaptés à une offre publiée. */
    public function adapt(Request $request, \App\Services\Portfolio\CvAdaptService $service): JsonResponse
    {
        $data = $request->json()->all();
        $texte = mb_substr(trim(strip_tags((string) ($data['offre_texte'] ?? ''))), 0, 8000);
        if ($texte !== '') {
            if (mb_strlen($texte) < 60) {
                return response()->json(['success' => false, 'message' => 'L’offre est trop courte : collez l’annonce complète.'], 422);
            }
            // sans titre écrit par la personne, l'éditeur envoie la première ligne : souvent le nom de l'entreprise, pas le poste
            $titre = trim(mb_substr((string) ($data['offre_titre'] ?? ''), 0, 160));
            if ($titre === '' || str_starts_with($texte, $titre)) {
                $titre = \App\Services\Opportunites\Relation\AnalyseAnnonce::lire($texte)['champs']['poste'] ?: $titre;
            }
            $offre = ['titre' => $titre, 'annonce' => $texte];
        } else {
            $o = \App\Models\JobOffer::where(['id' => (int) ($data['offre_id'] ?? 0), 'statut' => 'actif'])->first();
            if (! $o) {
                return response()->json(['success' => false, 'message' => 'Cette offre n’est plus publiée. Choisissez-en une autre.'], 404);
            }
            $offre = ['titre' => (string) $o->titre, 'employeur' => (string) $o->employeur,
                'annonce' => mb_substr(trim(strip_tags((string) $o->description)), 0, 8000)];
        }
        $result = $service->adapt((array) ($data['cv'] ?? []), $offre);

        return response()->json($result, $result['success'] ? 200 : (int) $result['status']);
    }

    /** GET /api/utilisateur/cv/choix?offre= : CV de la personne, et ce que coûte l'adaptation, avant d'ouvrir le formulaire (D-173). */
    public function choix(Request $request): JsonResponse
    {
        if (! \App\Models\JobOffer::where(['id' => (int) $request->query('offre', 0), 'statut' => 'actif'])->exists()) {
            return response()->json(['success' => false, 'message' => 'Cette offre n’est plus publiée. Choisissez-en une autre.'], 404);
        }
        $offre = (int) $request->query('offre', 0);
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $base = \App\Models\Cv::where('user_id', $request->user()->id);
        $total = (clone $base)->count();
        foreach (array_slice(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5) as $mot) {   // chaque mot, dans le nom du document, le poste ou le nom
            $m = '%' . addcslashes($mot, '%_\\') . '%';
            $base->where(fn ($w) => $w->where('doc_name', 'like', $m)->orWhere('titre_poste', 'like', $m)->orWhere('prenom', 'like', $m)->orWhere('nom', 'like', $m));
        }
        $cols = ['id', 'doc_name', 'prenom', 'nom', 'titre_poste', 'updated_at', 'section_config'];
        $fait = fn ($c) => in_array($offre, \App\Services\Portfolio\CvService::offresAdaptees($c->section_config), true);
        // ceux déjà adaptés à cette offre d'abord, même anciens (D-180)
        $faits = (clone $base)->where('section_config', 'like', '%"offres":%' . $offre . '%')->orderByDesc('updated_at')->limit(40)->get($cols)->filter($fait);
        $cv = $faits->concat($base->orderByDesc('updated_at')->orderByDesc('id')->limit(40)->get($cols))->unique('id')->values()
            ->map(function ($c) use ($fait) {
                $poste = trim(strip_tags((string) $c->titre_poste));
                $nom = trim((string) $c->doc_name) ?: (trim($c->prenom . ' ' . $c->nom) ?: 'CV sans nom');

                return ['id' => (int) $c->id, 'nom' => $nom, 'poste' => $poste !== $nom ? $poste : '', 'date' => $c->updated_at ? 'modifié le ' . $c->updated_at->format('d/m/Y') : '',
                    'adapte' => $fait($c)];
            })->all();

        return response()->json(['success' => true, 'cv' => $cv, 'total' => $total, 'tarif' => self::tarifAdaptation($request->user()),
            'plein' => \App\Services\Billing\Brouillons::plein($request->user(), 'cv')])->header('Cache-Control', 'private, no-store');
    }

    /** Une phrase : compris dans l'abonnement, déjà acheté, ou le prix. Rien n'est compté ici. */
    private static function tarifAdaptation(\App\Models\User $u): string
    {
        $reste = \App\Services\Billing\PlanDroits::reste($u, 'adaptation');
        if ($reste === null) {
            return 'L’adaptation est comprise dans votre abonnement.';
        }
        if ($reste > 0) {
            return 'Comprise dans votre abonnement : encore ' . $reste . ' ce mois-ci.';
        }
        if (\App\Services\Billing\Tarifs::disponible((int) $u->id, 'adaptation')) {
            return 'Vous avez déjà acheté cette adaptation : rien de plus à payer.';
        }
        $t = \App\Services\Billing\Tarifs::un('adaptation');

        return $t && $t['en_vente'] ? 'L’adaptation coûte ' . \App\Support\Paiement\Devises::prix($t['prix'], $t['devise']) . '. Vous payez seulement au moment d’adapter.' : 'Votre abonnement ne comprend plus d’adaptation ce mois-ci.';
    }

    /** GET /api/utilisateur/cv/offres?onglet=enregistrees|autres&q= : offres publiées, enregistrées par l'utilisateur ou les autres. */
    public function offres(Request $request): JsonResponse
    {
        $mes = \App\Models\JobUserAction::where('user_id', $request->user()->id)->where('statut', 'enregistre')->pluck('offer_id')->all();
        $query = \App\Models\JobOffer::where('statut', 'actif');
        $request->query('onglet') === 'autres' ? $query->whereNotIn('id', $mes) : $query->whereIn('id', $mes);
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $query->where(fn ($w) => $w->where('titre', 'like', $like)->orWhere('employeur', 'like', $like));
        }
        $offres = $query->orderByDesc('date_publication')->orderByDesc('id')->limit(30)->get(['id', 'titre', 'employeur', 'lieu'])
            ->map(fn ($o) => ['id' => (int) $o->id, 'titre' => (string) $o->titre, 'employeur' => (string) $o->employeur, 'lieu' => (string) $o->lieu])->all();

        return response()->json(['success' => true, 'offres' => $offres]);
    }

    /** POST /api/utilisateur/cv/offre-import (file) : texte d'une offre lue dans un PDF, un Word, un fichier texte ou une photo. Rien n'est conservé. */
    public function offreImport(Request $request): JsonResponse
    {
        // « texte » : annonce collée, ou photo déjà lue par le navigateur ; seuls le poste et l'employeur restent à trouver (D-091)
        $texte = trim(strip_tags((string) $request->input('texte', '')));
        $r = $texte !== '' ? ['success' => true, 'text' => mb_substr($texte, 0, 8000)] : \App\Support\Letter\CvFileText::extract($request->file('file'));
        $lu = $r['success'] ? \App\Services\Opportunites\Relation\AnalyseAnnonce::lire($r['text'])['champs'] : [];

        return $r['success'] ? response()->json(['success' => true, 'texte' => $r['text'], 'titre' => $lu['poste'] ?? '', 'employeur' => $lu['employeur'] ?? '', 'lieu' => $lu['ville'] ?? '', 'offre' => \App\Support\Cv\OffreImportee::est($r['text'])])
            : response()->json(['success' => false, 'message' => $r['error']] + (isset($r['pages']) ? ['pages' => $r['pages']] : []), 422);
    }

    /** POST /api/utilisateur/cv/ai/translate  { lang, cv:{…charge utile de l'éditeur…} } */
    public function translate(Request $request, CvAiService $ai): JsonResponse
    {
        $data = $request->json()->all();
        $result = $ai->translate((array) ($data['cv'] ?? []), (string) ($data['lang'] ?? ''));

        return response()->json($result, $result['success'] ? 200 : (int) $result['status']);
    }

    /** POST /api/utilisateur/cv/ai/suggest  { field, lang, cv:{…}, item?:{…} } */
    public function suggest(Request $request, CvAiService $ai): JsonResponse
    {
        $data = $request->json()->all();
        $result = $ai->suggest((string) ($data['field'] ?? ''), (array) ($data['cv'] ?? []), (string) ($data['lang'] ?? 'fr'), (array) ($data['item'] ?? []));

        return response()->json($result, $result['success'] ? 200 : (int) $result['status']);
    }

    /**
     * GET /api/utilisateur/cv/ui/{lang} — textes de l'INTERFACE du formulaire dans la langue choisie.
     * Réponse : { success, lang, dict:{ français : traduction }, fallback? }.
     * Une langue jamais demandée est produite une fois par l'IA puis mise en cache (CvI18n) ; si cela échoue,
     * on renvoie l'anglais avec « fallback: "en" » (le formulaire n'est jamais vide ni cassé).
     */
    public function ui(Request $request, AiTextService $ai, string $lang): JsonResponse
    {
        $code = CvI18n::normalize($lang);
        if ($code === null) {
            return response()->json(['success' => false, 'error' => 'Langue inconnue.'], 422);
        }
        if ($code === CvStudioConfig::defaultLanguage()) {
            return response()->json(['success' => true, 'lang' => $code, 'dict' => new \stdClass()]);
        }
        $fallback = null;
        if (! CvI18n::isReady($code)) {
            @set_time_limit(240);
            $gen = CvI18n::generate($code, $ai);
            if (! $gen['success']) {
                $fallback = 'en';
            }
        }

        return response()->json(array_filter([
            'success' => true,
            'lang' => $code,
            'dict' => CvI18n::ui($fallback ?? $code) ?: new \stdClass(),
            'fallback' => $fallback,
        ], static fn ($v) => $v !== null));
    }
}
