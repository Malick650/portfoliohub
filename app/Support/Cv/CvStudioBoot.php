<?php

namespace App\Support\Cv;

use App\Services\Portfolio\TemplateResolver;

/**
 * Données transmises par le serveur au JavaScript du CV Studio (window.CV_STUDIO_BOOT).
 *
 * Tout ce que le navigateur doit savoir pour fonctionner sans rien redéfinir de son côté : adresses de l'API,
 * options de design (polices, tailles, motifs, langues…), modèles et leurs couleurs d'origine, état du CV ouvert.
 * La configuration reste donc dans config/cv_studio*.php : le JavaScript ne la duplique pas.
 */
final class CvStudioBoot
{
    /**
     * @param  int         $cvId         identifiant du CV ouvert (0 = nouveau)
     * @param  array       $cv           ligne du CV (tableau) ; peut être vide
     * @param  array       $cvTemplates  modèles disponibles (lignes de cv_templates + abonnement)
     * @param  list<int>   $allowedIds   modèles inclus dans l'abonnement de l'utilisateur
     * @return array<string,mixed>
     */
    public static function build(int $cvId, array $cv, array $cvTemplates, array $allowedIds, string $base = ''): array
    {
        $base = rtrim($base, '/');

        return [
            'urls' => [
                'preview' => $base . '/api/utilisateur/cv/preview',
                'rename' => $base . '/api/utilisateur/cv/rename',
                'duplicate' => $base . '/api/utilisateur/cv/duplicate',
            'delete' => $base . '/api/utilisateur/cv/delete',
                'download' => $base . '/api/utilisateur/cv/download',   // lot B (D-036) : contrôles d'abonnement au téléchargement
                'aiTranslate' => $base . '/api/utilisateur/cv/ai/translate',
                'ui' => $base . '/api/utilisateur/cv/ui/{lang}',
                'aiSuggest' => $base . '/api/utilisateur/cv/ai/suggest',
                'aiExtract' => $base . '/api/ai/extract',
                'aiProgress' => $base . '/api/ai/extract/progress',
                'list' => $base . '/utilisateur/cv',
                'edit' => $base . '/utilisateur/cv/{id}/edit',
                'publicCv' => $base . '/cv/{slug}',
            ],
            'cv' => [
                'id' => $cvId,
                'slug' => (string) ($cv['slug'] ?? ''),
                'docName' => (string) ($cv['doc_name'] ?? ''),
                'fullName' => trim(($cv['prenom'] ?? '') . ' ' . ($cv['nom'] ?? '')),
                'templateId' => (int) ($cv['template_id'] ?? 0),
                // objet (et non tableau) même vide : en JSON, [] n'est pas {}
                'design' => (object) CvDesign::decode($cv['design_config'] ?? null),
            ],
            // L'assistant IA est proposé seulement s'il est configuré sur ce site (clé OpenRouter).
            'ai' => ['traduction' => app(\App\Services\Ai\AiTextService::class)->isConfigured() && \App\Services\Billing\PlanDroits::pourInterface(function_exists('auth') ? auth()->user() : null)['traduction'],
                'enabled' => app(\App\Services\Ai\AiTextService::class)->isConfigured()
                && \App\Services\Billing\PlanDroits::pour(function_exists('auth') ? auth()->user() : null)['ia']],   // plan sans IA (D-047) : assistant masqué
            'offre' => self::offre(),
            'templates' => self::templates($cvTemplates, $allowedIds, $base),
            'options' => self::options(),
        ];
    }

    /** Offre choisie sur la page des offres (« Adapter mon CV », D-173) : seulement si elle est encore publiée. @return array{id:int,titre:string}|null */
    private static function offre(): ?array
    {
        $id = (int) request()->query('offre', 0);
        $o = $id > 0 ? rescue(fn () => \App\Models\JobOffer::where(['id' => $id, 'statut' => 'actif'])->first(['id', 'titre']), null, false) : null;

        return $o ? ['id' => (int) $o->id, 'titre' => (string) $o->titre] : null;
    }

    /** @return list<array<string,mixed>> */
    private static function templates(array $rows, array $allowedIds, string $base): array
    {
        $out = [];
        foreach ($rows as $row) {
            $view = TemplateResolver::cvView($row['file_path'] ?? null, $row['slug'] ?? null);
            $key = $view ? preg_replace('/^cv\.templates\./', '', $view) : null;
            $meta = CvStudioConfig::template($key);
            $vignette = $key ? 'img/galerie/cv-' . substr($key, 2) . '.webp' : '';     // même image que la page « Modèles », plus nette (D-105)
            $thumb = $key && is_file(public_path($vignette)) ? "$base/$vignette?v=" . (int) filemtime(public_path($vignette)) : null;
            $out[] = [
                'id' => (int) $row['id'],
                'key' => $key,
                'name' => (string) ($row['nom'] ?? ''),
                'locked' => ! in_array((int) $row['id'], array_map('intval', $allowedIds), true),
                'planName' => (string) ($row['abonnement_nom'] ?? ''),
                'defaults' => $meta['defaults'] ?? null,
                'swap' => ! empty($meta['swap']),
                'header' => array_map('strval', (array) ($meta['header'] ?? [])),   // éléments du nom, du titre et des coordonnées : taille appliquée sans attendre le serveur
                'studio' => $meta !== null,     // modèle branché au studio (design personnalisable)
                'thumb' => $thumb,
            ];
        }

        return $out;
    }

    /** @return array<string,mixed> */
    private static function options(): array
    {
        $fonts = [];
        foreach (CvStudioConfig::fonts() as $key => $f) {
            $fonts[] = ['key' => $key, 'label' => $f['label'], 'stack' => $f['stack'], 'google' => $f['google']];
        }
        $sizes = [];
        foreach (CvStudioConfig::fontSizes() as $key => $factor) {
            $sizes[] = ['key' => $key, 'factor' => $factor];
        }
        $backgrounds = [];
        foreach (CvStudioConfig::backgrounds() as $id => $b) {
            $backgrounds[] = ['id' => $id, 'label' => $b['label'], 'thumb' => 'data:image/svg+xml,' . rawurlencode(CvBackgrounds::svg($id, '#475569') ?? '')];
        }
        $langs = [];
        foreach (CvStudioConfig::languages() as $code => $name) {
            $langs[] = ['code' => $code, 'name' => $name];
        }
        $spacing = [];
        foreach (CvStudioConfig::spacing() as $role => $levels) {
            $spacing[$role] = array_keys($levels);
        }

        return [
            'fonts' => $fonts,
            'fontSizes' => $sizes,
            'spacing' => $spacing,
            'lineHeight' => CvStudioConfig::lineHeight(),
            'headerSizes' => CvStudioConfig::headerSizes(),
            'palettes' => CvStudioConfig::palettes(),
            'backgrounds' => $backgrounds,
            'languages' => $langs,
            'pageSizes' => CvStudioConfig::pageSizes(),
            'dateFormats' => CvDesign::DATE_FORMATS,
            'defaultLanguage' => CvStudioConfig::defaultLanguage(),
        ];
    }
}
