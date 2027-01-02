<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\BuildsShell;
use App\Services\Letter\LetterService;
use App\Support\Letter\LetterContent;
use App\Support\Letter\LetterTemplates;
use Illuminate\Http\Request;

/**
 * Pages « Lettres de motivation » de l'espace utilisateur :
 *   GET /utilisateur/lettres               liste (cartes / grille / lignes) + création
 *   GET /utilisateur/lettres/{id}/edit     éditeur (formulaire à gauche, feuille A4 à droite ; vue user/lettre-editor.php + partials/letter-editor.php)
 *   GET /utilisateur/lettres/{id}/preview  la lettre seule (aperçu plein écran, fenêtre « Aperçu » de la liste)
 *   GET /utilisateur/lettres/{id}/print    la lettre seule + ouverture de la boîte d'impression (« Télécharger » → Enregistrer en PDF)
 *   GET /utilisateur/lettres/{id}/preview?thumb=1   vignette de la liste (la vraie lettre, sans repères grisés)
 *   GET /utilisateur/lettres/modele/{clé}  vignette d'un modèle avec une lettre d'exemple (sélecteur de modèle de l'éditeur ; ?accent=#rrggbb)
 * Les actions (créer, enregistrer, renommer…) sont dans LetterApiController. Droits : propriétaire, ou collaborateur (lecture / modification).
 */
class LetterController extends Controller
{
    use BuildsShell;

    public function __construct(private readonly LetterService $letters)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return response()->view('user.lettres', $this->shell($user) + [
            'userLetters' => $lettres = $this->letters->listOwn($user),
            'lettresBrouillon' => ($n = \App\Services\Billing\Brouillons::compris($user, 'lettre')) === null ? [] : array_slice(collect($lettres)->pluck('id')->sort()->values()->all(), $n),
            'sharedLetters' => $this->letters->listShared($user),
            'letterMax' => LetterService::MAX_PER_USER,
            'cvChoices' => $this->letters->cvChoices($user),
            'letterTemplates' => LetterTemplates::offered(null, $user),
            'letterLangs' => LetterContent::LANGS,
            'limitReached' => count($this->letters->listOwn($user)) >= LetterService::MAX_PER_USER,
        ]);
    }

    public function edit(Request $request, int $id)
    {
        $user = $request->user();
        $acc = $this->letters->access($user, $id);
        if (! $acc) {
            return redirect('/utilisateur/lettres');
        }
        $lettre = $acc['lettre'];
        $hors = $this->letters->horsFormule($lettre);
        $filigrane = $hors || $this->letters->filigrane((int) $lettre->user_id);
        $letter = [
            'id' => (int) $lettre->id,
            'doc_name' => $this->letters->summary($lettre)['doc_name'],
            'template' => LetterTemplates::key($lettre->template),
            'langue' => LetterContent::lang($lettre->langue),
            'cv_id' => (int) $lettre->cv_id,
            'content' => $this->letters->content($lettre),
            'design' => LetterTemplates::design($this->letters->design($lettre), (string) $lettre->template),
        ];

        return response()->view('user.lettre-editor', $this->shell($user) + [
            'letter' => $letter,
            // Premier aperçu rendu côté serveur : la feuille est visible dès l'ouverture, sans attendre le JavaScript.
            'previewHtml' => LetterTemplates::render($letter['content'], $letter['template'], $letter['design'], $letter['langue'], ['preview' => true, 'filigrane' => $filigrane]),
            'letterTexts' => array_map(static fn (string $code) => LetterContent::texts($code), array_combine(array_keys(LetterContent::LANGS), array_keys(LetterContent::LANGS))),
            'letterAccess' => $acc['access'],
            'filigrane' => $filigrane,
            'brouillon' => $hors, 'bpCompris' => \App\Services\Billing\Brouillons::compris(\App\Models\User::find($lettre->user_id), 'lettre'),
            'readOnly' => ! $this->letters->canEdit($acc),
            'cvChoices' => $this->letters->cvChoices($user),
            'letterTemplates' => LetterTemplates::offered($letter['template'], $proprio = \App\Models\User::find($lettre->user_id) ?? $user),
            'letterPlus' => LetterTemplates::superieurs($proprio, $letter['template']),
            'letterFonts' => LetterTemplates::fonts(),
            'letterAccents' => LetterTemplates::ACCENTS,
            'letterLangs' => LetterContent::LANGS,
            'signatureFonts' => LetterContent::SIGNATURE_FONTS,
            'maxBody' => LetterContent::MAX_BODY,
            'maxAnnonce' => LetterContent::MAX_ANNONCE,
        ]);
    }

    public function preview(Request $request, int $id)
    {
        return $this->page($request, $id, false, $request->boolean('thumb'));
    }

    /** Vignette d'un modèle (lettre d'exemple fictive) : ne lit ni ne montre aucune donnée de l'utilisateur. */
    public function template(Request $request, string $key)
    {
        if (! isset(LetterTemplates::TEMPLATES[$key])) {
            abort(404);
        }
        $design = [];
        $accent = (string) $request->query('accent', '');
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $accent) === 1) {
            $design['accent'] = $accent;
        }
        $html = LetterTemplates::render(LetterTemplates::sample('fr'), $key, $design, 'fr', ['thumb' => true, 'title' => LetterTemplates::TEMPLATES[$key]['name']]);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function print(Request $request, int $id)
    {
        return $this->page($request, $id, true);
    }

    private function page(Request $request, int $id, bool $print, bool $thumb = false)
    {
        $acc = $this->letters->access($request->user(), $id);
        if (! $acc) {
            abort(404);
        }
        $l = $acc['lettre'];
        $hors = $this->letters->horsFormule($l);
        if ($print && $hors) {
            abort(403, 'Cette lettre est un brouillon privé : choisissez une formule pour la télécharger.');
        }
        $html = LetterTemplates::render($this->letters->content($l), (string) $l->template, $this->letters->design($l), (string) $l->langue, [
            'print' => $print,
            'thumb' => $thumb,
            'filigrane' => $hors || $this->letters->filigrane((int) $l->user_id),
            'title' => $this->letters->summary($l)['doc_name'],
        ]);
        if (! $print && ! $thumb && ! $hors) {
            $html = str_replace('</body></html>', $this->boutonTelecharger($id) . '</body></html>', $html);
        }

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Lettre ouverte seule dans un onglet : bouton « Télécharger » (D-142). Absent d'un cadre (éditeur, liste, fabrication du PDF) et de l'impression. */
    private function boutonTelecharger(int $id): string
    {
        $pdf = json_encode('/utilisateur/lettres/' . $id . '/print');
        $js = json_encode('/js/ph-pdf.js?v=' . (int) @filemtime(public_path('js/ph-pdf.js')), JSON_UNESCAPED_SLASHES);

        return <<<HTML
<script>(function(){if(window.top!==window.self)return;
var s=document.createElement('style');s.textContent='#ltDl{position:fixed;right:16px;bottom:16px;z-index:900;height:48px;padding:0 20px;border:0;border-radius:10px;background:#173dff;color:#fff;font:600 16px/1 Inter,system-ui,sans-serif;cursor:pointer;box-shadow:0 6px 20px rgba(23,61,255,.35)}#ltDl:focus-visible{outline:3px solid #9db1ff;outline-offset:2px}#ltDl[disabled]{opacity:.7;cursor:wait}@media print{#ltDl{display:none}}';document.head.appendChild(s);
var b=document.createElement('button');b.type='button';b.id='ltDl';b.textContent='Télécharger';
/* hors du corps de la page : la feuille est réduite sur téléphone, pas le bouton */
document.documentElement.appendChild(b);
function outil(){return window.phPdf?Promise.resolve():new Promise(function(ok,non){var x=document.createElement('script');x.src={$js};x.onload=ok;x.onerror=non;document.head.appendChild(x)})}
b.addEventListener('click',function(){b.disabled=true;b.textContent='Préparation…';outil().then(function(){return window.phPdf.telecharger({$pdf})}).then(function(){b.textContent='Téléchargée'},function(){b.textContent='Échec, réessayez'}).finally(function(){b.disabled=false;setTimeout(function(){b.textContent='Télécharger'},2500)})});
})();</script>
HTML;
    }
}
