<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\JobOffer;
use App\Services\Letter\LetterAiService;
use App\Services\Letter\LetterService;
use App\Services\MediaStore;
use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Actions JSON des lettres de motivation (toutes derrière l'authentification ; les droits sont revérifiés dans LetterService).
 * Les corps de requête sont des JSON bornés en taille (LimitRequestSize dans routes/web.php) ; le contenu est normalisé côté serveur.
 */
class LetterApiController extends Controller
{
    public function __construct(private readonly LetterService $letters)
    {
    }

    /** POST /api/utilisateur/lettres/create  { source: blank|cv|offre, cv_id?, offre_id?, lang?, template? } */
    public function create(Request $request): JsonResponse
    {
        $r = $this->letters->create($request->user(), (array) $request->json()->all());

        return response()->json($r + ($r['success'] ? ['edit_url' => '/utilisateur/lettres/' . $r['id'] . '/edit'] : []), $r['success'] ? 200 : (empty($r['limit_reached']) ? 422 : 409));
    }

    /** POST /api/utilisateur/lettres/{id}/save  { content, template, design, langue, cv_id? } */
    public function save(Request $request, int $id): JsonResponse
    {
        $r = $this->letters->save($request->user(), $id, (array) $request->json()->all());

        return response()->json($r, $r['success'] ? 200 : 403);
    }

    /** POST /api/utilisateur/lettres/{id}/rename  { name } */
    public function rename(Request $request, int $id): JsonResponse
    {
        $r = $this->letters->rename($request->user(), $id, (string) $request->json('name', ''));

        return response()->json($r, $r['success'] ? 200 : 403);
    }

    public function duplicate(Request $request, int $id): JsonResponse
    {
        $r = $this->letters->duplicate($request->user(), $id);

        return response()->json($r, $r['success'] ? 200 : (empty($r['limit_reached']) ? 404 : 409));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $r = $this->letters->delete($request->user(), $id);

        return response()->json($r, $r['success'] ? 200 : 404);
    }

    /**
     * POST /api/utilisateur/lettres/preview  { content, template, design, langue }
     * HTML de la lettre rendu avec les données NON enregistrées de l'éditeur (aucune écriture). Même rendu que l'aperçu et l'impression.
     */
    public function preview(Request $request)
    {
        $d = (array) $request->json()->all();
        $lang = LetterContent::lang($d['langue'] ?? 'fr');
        // Lettre partagée : la formule du propriétaire décide ; adresse sans lettre accessible → formule de la personne connectée.
        $acc = $this->letters->access($request->user(), (int) ($d['id'] ?? 0));
        $filigrane = $this->letters->filigrane((int) ($acc['lettre']->user_id ?? $request->user()->id)) || (! empty($acc['lettre']) && $this->letters->horsFormule($acc['lettre']));
        $html = LetterTemplates::render(LetterContent::normalize($d['content'] ?? [], $lang), (string) ($d['template'] ?? ''), $d['design'] ?? [], $lang, ['preview' => true, 'filigrane' => $filigrane]);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** POST /api/utilisateur/lettres/ai/generate  { content, langue, tone, cv_id? } → { options:[texte, texte] } */
    public function generate(Request $request, LetterAiService $ai): JsonResponse
    {
        $d = (array) $request->json()->all();
        $cvId = (int) ($d['cv_id'] ?? 0);
        $r = $ai->generate($request->user(), (array) ($d['content'] ?? []), (string) ($d['langue'] ?? 'fr'), (string) ($d['tone'] ?? ''), $cvId > 0 ? $cvId : null);

        return response()->json($r, $r['success'] ? 200 : (int) $r['status']);
    }

    /** POST /api/utilisateur/lettres/ai/translate  { lang, fields:{…} } → { success, translations } (même quota que la traduction du CV) */
    public function translate(Request $request, LetterAiService $ai): JsonResponse
    {
        $d = (array) $request->json()->all();
        $r = $ai->translate((array) ($d['fields'] ?? []), (string) ($d['lang'] ?? ''));

        return response()->json($r, $r['success'] ? 200 : (int) $r['status']);
    }

    /** POST /api/utilisateur/lettres/ai/rewrite  { text, action, langue, poste? } → { success, text } (menu « Personnaliser avec l'IA ») */
    public function rewrite(Request $request, LetterAiService $ai): JsonResponse
    {
        $d = (array) $request->json()->all();
        $r = $ai->rewrite((string) ($d['text'] ?? ''), (string) ($d['action'] ?? ''), (string) ($d['langue'] ?? 'fr'), (string) ($d['poste'] ?? ''));

        return response()->json($r, $r['success'] ? 200 : (int) $r['status']);
    }

    /**
     * POST /api/utilisateur/lettres/cv-import (multipart, champ « file » : PDF, DOCX ou TXT, 5 Mo) → { success, name, text }
     * Onglet « Importer un CV » : le fichier est lu puis oublié (rien n'est enregistré sur le disque) ; le texte revient à l'éditeur.
     */
    public function cvImport(Request $request): JsonResponse
    {
        // { texte } : texte déjà lu par l'appareil (photo, PDF aux lettres dessinées), dont on ne veut que les coordonnées
        $texte = $request->input('texte');
        $r = is_string($texte) && trim($texte) !== '' ? ['success' => true, 'text' => mb_substr($texte, 0, 8000)] : \App\Support\Letter\CvFileText::extract($request->file('file'));
        if ($r['success']) {
            $cv = \App\Support\Cv\CvTexteBrut::lire($r['text']);
            $r['profil'] = ['prenom' => $cv['prenom'], 'nom' => $cv['nom'], 'email' => $cv['email'], 'telephone' => $cv['telephone'], 'ville' => $cv['localisation'], 'poste' => $cv['titre']];
        }

        return response()->json($r, $r['success'] ? 200 : 422);
    }

    /**
     * POST /api/utilisateur/lettres/photo { image: "data:image/jpeg;base64,…" } → { success, path }
     * Photo de la lettre téléversée depuis l'éditeur. L'image est décodée puis RÉENCODÉE en JPEG carré (≤ 640 px) : un fichier
     * qui n'est pas une vraie image est refusé, et rien d'autre que des pixels n'est conservé (pas de code caché, pas d'EXIF).
     * Rangée dans uploads/cv/{id}/ : le dossier de l'utilisateur, le seul que MediaStore::isOwnedPath() reconnaît comme sien.
     */
    public function photo(Request $request, MediaStore $media): JsonResponse
    {
        $uid = (int) $request->user()->id;
        $this->letters->pruneUploadedPhotos($request->user());
        $uri = (string) (((array) $request->json()->all())['image'] ?? '');
        $clean = $this->cleanPhoto($uri);
        $path = $clean === null ? null : $media->saveDataUri($clean, $uid, 'cv/' . $uid, 'photo_lettre');
        if ($path === null) {
            return response()->json(['success' => false, 'message' => 'Image non valide : choisissez une photo JPG, PNG ou WebP.'], 422);
        }

        return response()->json(['success' => true, 'path' => $path]);
    }

    /** Décode l'image, la recadre au centre en carré (≤ 640 px) et la renvoie en JPEG (data-URI) ; null si ce n'est pas une image lisible. */
    private function cleanPhoto(string $uri): ?string
    {
        if (! preg_match('#^data:image/(?:jpe?g|png|webp|gif);base64,([A-Za-z0-9+/=\s]+)$#', $uri, $m) || ! function_exists('imagecreatefromstring')) {
            return null;
        }
        $bytes = base64_decode($m[1], true);
        $info = $bytes === false || strlen($bytes) > 6 * 1024 * 1024 ? false : @getimagesizefromstring($bytes);
        if (! $info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40_000_000) {
            return null;
        }
        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $size = min(640, $side);
        $dst = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);
        ob_start();
        imagejpeg($dst, null, 86);
        $jpeg = (string) ob_get_clean();

        return $jpeg === '' ? null : 'data:image/jpeg;base64,' . base64_encode($jpeg);
    }

    /** GET /api/utilisateur/lettres/offres?q=… → offres actives (titre, employeur, lieu). */
    public function offers(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'offres' => $this->letters->searchOffers((string) $request->query('q', ''))]);
    }

    /** GET /api/utilisateur/lettres/cv/{id}?langue=fr → coordonnées et poste d'un de SES CV (bouton « Reprendre depuis ce CV » de l'éditeur). */
    public function cv(Request $request, int $id): JsonResponse
    {
        $p = $this->letters->cvProfile($request->user(), $id, (string) $request->query('langue', 'fr'));

        return $p === null
            ? response()->json(['success' => false, 'message' => 'CV introuvable : choisissez un de vos CV.'], 404)
            : response()->json(['success' => true, 'profil' => $p]);
    }

    /** GET /api/utilisateur/lettres/offres/{id} → { titre, employeur, lieu, annonce } pour préremplir la lettre. */
    public function offer(int $id): JsonResponse
    {
        $o = JobOffer::where(['id' => $id, 'statut' => 'actif'])->first();
        if (! $o) {
            return response()->json(['success' => false, 'message' => "Offre introuvable : elle n'est peut-être plus publiée."], 404);
        }

        return response()->json(['success' => true, 'offre' => [
            'titre' => LetterContent::line($o->titre, 160),
            'employeur' => LetterContent::line($o->employeur, 140),
            'lieu' => LetterContent::line($o->lieu, 100),
            'annonce' => LetterContent::paragraphs($o->description, LetterContent::MAX_ANNONCE),
        ]]);
    }
}
